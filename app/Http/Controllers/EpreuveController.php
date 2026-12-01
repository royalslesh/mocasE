<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Epreuve;
use App\Models\EpreuveElement;
use App\Models\EpreuvePartie;
use App\Models\EpreuveQuestion;
use App\Models\Matiere;
use App\Models\School;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EpreuveController extends Controller
{
    /**
     * Liste des épreuves
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;
        $isTeacher = $user->role === 'enseignant';

        $query = Epreuve::with(['classe', 'matiere', 'teacher'])
            ->where('school_id', $schoolId);

        if ($isTeacher) {
            $query->where('teacher_id', $user->id);
        }

        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        $epreuves = $query->latest()->paginate(15)->withQueryString();

        $classes = Classe::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom']);
        $matieres = Matiere::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom']);

        return Inertia::render('Epreuves/Index', [
            'epreuves'  => $epreuves,
            'classes'   => $classes,
            'matieres'  => $matieres,
            'filters'   => $request->only(['classe_id', 'matiere_id', 'statut']),
            'isTeacher' => $isTeacher,
        ]);
    }

    /**
     * Page de création (En-tête de départ)
     */
    public function create(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        if ($user->role === 'enseignant') {
            // Uniquement les classes et matières attribuées à cet enseignant
            $assignments = TeacherAssignment::where('user_id', $user->id)->get();
            $assignedClassIds = $assignments->pluck('classe_id')->filter()->unique();
            $assignedSubjectIds = $assignments->pluck('subject_id')->filter()->unique();

            if ($assignments->isNotEmpty()) {
                $classesQuery = Classe::where('school_id', $schoolId);
                if ($assignedClassIds->isNotEmpty() && !$assignments->contains('classe_id', null)) {
                    $classesQuery->whereIn('id', $assignedClassIds);
                }
                $classes = $classesQuery->orderBy('nom')->get(['id', 'nom']);

                $matieresQuery = Matiere::where('school_id', $schoolId);
                if ($assignedSubjectIds->isNotEmpty()) {
                    $matieresQuery->whereIn('id', $assignedSubjectIds);
                }
                $matieres = $matieresQuery->orderBy('nom')->get(['id', 'nom', 'coef']);
            } else {
                // Pas d'affectations spécifiques enregistrées -> accès à toutes les classes et matières de l'école
                $classes = Classe::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom']);
                $matieres = Matiere::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom', 'coef']);
            }
        } else {
            $classes = Classe::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom']);
            $matieres = Matiere::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom', 'coef']);
        }

        return Inertia::render('Epreuves/Create', [
            'classes'  => $classes,
            'matieres' => $matieres,
        ]);
    }

    /**
     * Initialise l'épreuve et redirige vers l'éditeur de blocs
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'classe_id'           => 'required|exists:classes,id',
            'matiere_id'          => 'required|exists:matieres,id',
            'titre'               => 'required|string|max:180',
            'sequence'            => 'required|integer|between:1,6',
            'duree'               => 'required|string|max:30',
            'coefficient'         => 'required|numeric|min:0.5',
            'consignes_generales' => 'nullable|string',
        ]);

        $trimestre = (int) ceil($validated['sequence'] / 2);

        $epreuve = Epreuve::create([
            'school_id'           => $user->school_id,
            'teacher_id'          => $user->id,
            'classe_id'           => $validated['classe_id'],
            'matiere_id'          => $validated['matiere_id'],
            'titre'               => $validated['titre'],
            'sequence'            => $validated['sequence'],
            'trimestre'           => $trimestre,
            'duree'               => $validated['duree'],
            'coefficient'         => $validated['coefficient'],
            'total_points'        => 20.00,
            'consignes_generales' => $validated['consignes_generales'] ?? 'Toutes les réponses doivent être soignées et lisibles.',
            'statut'              => 'brouillon',
        ]);

        // Créer par défaut les deux parties officielles APC
        EpreuvePartie::create([
            'epreuve_id' => $epreuve->id,
            'titre'      => 'PARTIE I : ÉVALUATION DES RESSOURCES',
            'points'     => 10.00,
            'ordre'      => 1,
        ]);

        EpreuvePartie::create([
            'epreuve_id' => $epreuve->id,
            'titre'      => 'PARTIE II : ÉVALUATION DES COMPÉTENCES',
            'points'     => 10.00,
            'ordre'      => 2,
        ]);

        return redirect()->route('epreuves.edit', $epreuve->id)
            ->with('success', 'Épreuve créée. Vous pouvez maintenant composer vos parties et questions.');
    }

    /**
     * Upload d'une image pour un bloc d'épreuve (schéma, document, illustration)
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,svg,gif|max:5120',
        ]);

        $path = $request->file('image')->store('epreuves/images', 'public');
        $url = asset('storage/' . $path);

        return response()->json([
            'success' => true,
            'url'     => $url,
            'path'    => $path,
        ]);
    }

    /**
     * Éditeur dynamique de l'épreuve (Le Constructeur par Blocs)
     */
    public function edit(Request $request, $id)
    {
        $user = $request->user();

        $epreuve = Epreuve::with([
            'classe',
            'matiere',
            'teacher',
            'parties' => function ($q) {
                $q->orderBy('ordre')->with([
                    'elements' => function ($qe) {
                        $qe->orderBy('ordre')->with([
                            'questions' => function ($qq) {
                                $qq->orderBy('ordre');
                            }
                        ]);
                    }
                ]);
            }
        ])->where('school_id', $user->school_id)
          ->findOrFail($id);

        // Si l'utilisateur est un simple enseignant, il ne peut éditer que ses propres épreuves
        if ($user->role === 'enseignant' && $epreuve->teacher_id !== $user->id) {
            abort(403, 'Accès non autorisé à cette épreuve.');
        }

        $school = School::find($user->school_id);

        return Inertia::render('Epreuves/Builder', [
            'epreuve'   => $epreuve,
            'school'    => $school,
            'canReview' => in_array($user->role, ['super_admin', 'proviseur', 'vice_principal', 'censeur']),
        ]);
    }

    /**
     * Sauvegarde atomique complète de toute la structure de l'épreuve
     */
    public function saveStructure(Request $request, $id)
    {
        $user = $request->user();
        $epreuve = Epreuve::where('school_id', $user->school_id)->findOrFail($id);

        if ($user->role === 'enseignant' && $epreuve->teacher_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'titre'               => 'required|string|max:180',
            'duree'               => 'required|string|max:30',
            'coefficient'         => 'required|numeric',
            'consignes_generales' => 'nullable|string',
            'parties'             => 'required|array',
        ]);

        DB::transaction(function () use ($epreuve, $validated) {
            $epreuve->update([
                'titre'               => $validated['titre'],
                'duree'               => $validated['duree'],
                'coefficient'         => $validated['coefficient'],
                'consignes_generales' => $validated['consignes_generales'],
            ]);

            $totalEpreuvePoints = 0;
            $allCorrigesFilled = true;
            $hasAnyAnswerSpace = false;

            // Supprimer anciennes parties (cascade gérée ou recréation propre)
            $epreuve->parties()->delete();

            foreach ($validated['parties'] as $pIdx => $partieData) {
                $partie = EpreuvePartie::create([
                    'epreuve_id' => $epreuve->id,
                    'titre'      => $partieData['titre'] ?? "Partie " . ($pIdx + 1),
                    'sous_titre' => $partieData['sous_titre'] ?? null,
                    'points'     => floatval($partieData['points'] ?? 0),
                    'ordre'      => $pIdx + 1,
                ]);

                if (!empty($partieData['elements'])) {
                    foreach ($partieData['elements'] as $eIdx => $elemData) {
                        $element = EpreuveElement::create([
                            'epreuve_partie_id' => $partie->id,
                            'type'              => $elemData['type'] ?? 'question_simple',
                            'titre'             => $elemData['titre'] ?? null,
                            'contexte'          => $elemData['contexte'] ?? null,
                            'data'              => $elemData['data'] ?? null,
                            'ordre'             => $eIdx + 1,
                        ]);

                        if (!empty($elemData['questions'])) {
                            foreach ($elemData['questions'] as $qIdx => $qData) {
                                $qPoints = floatval($qData['points'] ?? 1);
                                $totalEpreuvePoints += $qPoints;

                                $hasSpace = !empty($qData['has_answer_space']);
                                if ($hasSpace) $hasAnyAnswerSpace = true;

                                $reponse = trim($qData['reponse_attendue'] ?? '');
                                if (empty($reponse)) {
                                    $allCorrigesFilled = false;
                                }

                                EpreuveQuestion::create([
                                    'epreuve_element_id' => $element->id,
                                    'numero'             => $qData['numero'] ?? ($qIdx + 1) . '.',
                                    'texte'              => $qData['texte'] ?? '',
                                    'points'             => $qPoints,
                                    'has_answer_space'   => $hasSpace,
                                    'lines_count'        => intval($qData['lines_count'] ?? 3),
                                    'reponse_attendue'   => $reponse ?: null,
                                    'criteres_notation'  => $qData['criteres_notation'] ?? null,
                                    'ordre'              => $qIdx + 1,
                                ]);
                            }
                        }
                    }
                }
            }

            $epreuve->update([
                'total_points'      => $totalEpreuvePoints,
                'has_answer_spaces' => $hasAnyAnswerSpace,
                'corrige_complet'   => $allCorrigesFilled && $totalEpreuvePoints > 0,
            ]);
        });

        return redirect()->back()->with('success', 'Épreuve enregistrée avec succès.');
    }

    /**
     * Soumet l'épreuve à la validation du Censeur
     */
    public function submit(Request $request, $id)
    {
        $user = $request->user();
        $epreuve = Epreuve::where('school_id', $user->school_id)->findOrFail($id);

        if ($user->role === 'enseignant' && $epreuve->teacher_id !== $user->id) {
            abort(403);
        }

        if (round($epreuve->total_points, 1) != 20.0) {
            return redirect()->back()->with('error', "Le total des points de l'épreuve doit être exactement de 20.00 pts (Actuel: {$epreuve->total_points} pts).");
        }

        if (!$epreuve->corrige_complet) {
            return redirect()->back()->with('error', "Le corrigé-type est obligatoire ! Veuillez remplir toutes les réponses attendues dans l'onglet Corrigé avant de soumettre.");
        }

        $epreuve->update([
            'statut' => 'en_attente',
        ]);

        return redirect()->back()->with('success', "Épreuve soumise au Censeur pour validation.");
    }

    /**
     * Validation ou renvoi par le Censeur/Proviseur
     */
    public function review(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array($user->role, ['super_admin', 'proviseur', 'vice_principal', 'censeur'])) {
            abort(403, 'Seule la direction pédagogique peut valider une épreuve.');
        }

        $epreuve = Epreuve::where('school_id', $user->school_id)->findOrFail($id);

        $action = $request->input('action'); // 'valider' ou 'rejeter'
        $notes = $request->input('censeur_notes');

        if ($action === 'valider') {
            $epreuve->update([
                'statut'        => 'valide',
                'censeur_notes' => $notes,
            ]);
            $msg = "Épreuve validée avec succès. Elle est désormais prête pour l'impression officielle.";
        } else {
            $epreuve->update([
                'statut'        => 'brouillon',
                'censeur_notes' => $notes,
            ]);
            $msg = "Épreuve renvoyée à l'enseignant pour révision.";
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Téléchargement du PDF officiel : Sujet d'examen OU Corrigé-Type
     */
    public function downloadPdf(Request $request, $id, $mode = 'sujet')
    {
        $user = $request->user();
        $epreuve = Epreuve::with([
            'classe',
            'matiere',
            'teacher',
            'parties.elements.questions'
        ])->where('school_id', $user->school_id)
          ->findOrFail($id);

        $school = School::find($user->school_id);
        $isCorrige = ($mode === 'corrige');

        $viewData = [
            'epreuve'   => $epreuve,
            'school'    => $school,
            'isCorrige' => $isCorrige,
        ];

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.epreuve', $viewData);
            $pdf->setPaper('A4', 'portrait');

            $prefix = $isCorrige ? 'CORRIGE_' : 'EPREUVE_';
            $filename = $prefix . str_replace([' ', "'"], '_', strtolower($epreuve->matiere->nom ?? 'matiere'))
                . '_' . str_replace([' ', "'"], '_', strtolower($epreuve->classe->nom ?? 'classe'))
                . '_seq' . $epreuve->sequence . '.pdf';

            return $pdf->download($filename);
        }

        return view('pdf.epreuve', $viewData);
    }

    /**
     * Suppression d'une épreuve
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $epreuve = Epreuve::where('school_id', $user->school_id)->findOrFail($id);

        if ($user->role === 'enseignant' && $epreuve->teacher_id !== $user->id) {
            abort(403);
        }

        $epreuve->delete();

        return redirect()->route('epreuves.index')->with('success', 'Épreuve supprimée.');
    }

    /**
     * Annales de l'établissement — toutes épreuves validées (personnel authentifié)
     */
    public function annales(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        $query = Epreuve::with(['classe:id,nom', 'matiere:id,nom', 'teacher:id,name'])
            ->where('school_id', $schoolId)
            ->where('statut', 'valide');

        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        if ($request->filled('sequence')) {
            $query->where('sequence', $request->sequence);
        }

        $epreuves = $query->orderBy('sequence')->orderBy('classe_id')->orderBy('matiere_id')->paginate(20)->withQueryString();

        $classes  = Classe::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom']);
        $matieres = Matiere::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom']);

        return Inertia::render('Epreuves/Annales', [
            'epreuves' => $epreuves,
            'classes'  => $classes,
            'matieres' => $matieres,
            'filters'  => $request->only(['classe_id', 'matiere_id', 'sequence']),
        ]);
    }

    /**
     * Annales SUPER ADMIN — toutes les épreuves validées de tous les établissements
     */
    public function annalesAdmin(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'super_admin') abort(403);

        $query = Epreuve::with(['school:id,name', 'classe:id,nom', 'matiere:id,nom', 'teacher:id,name'])
            ->where('statut', 'valide');

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }
        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }
        if ($request->filled('matiere_id')) {
            $query->where('matiere_id', $request->matiere_id);
        }
        if ($request->filled('sequence')) {
            $query->where('sequence', $request->sequence);
        }

        $epreuves = $query->orderBy('school_id')->orderBy('sequence')->paginate(25)->withQueryString();
        $schools  = School::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Epreuves/AnnalesAdmin', [
            'epreuves' => $epreuves,
            'schools'  => $schools,
            'filters'  => $request->only(['school_id', 'classe_id', 'matiere_id', 'sequence']),
        ]);
    }
}
