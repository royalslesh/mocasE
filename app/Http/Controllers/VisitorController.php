<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\School;
use App\Models\User;
use App\Models\Level;
use App\Models\Eleve;
use App\Models\Bulletin;
use App\Models\Classe;
use App\Models\Matiere;
use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;

class VisitorController extends Controller
{
    public function welcome()
    {
        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
        ]);
    }

    public function schools()
    {
        return Inertia::render('Visitor/Schools', [
            'schools' => School::where('is_active', true)
                ->withCount(['classes', 'eleves'])
                ->orderBy('name')
                ->get()
        ]);
    }

    public function schoolDetails(School $school)
    {
        // On récupère les niveaux qui ont des classes dans cette école
        $levels = Level::whereHas('classes', function ($query) use ($school) {
            $query->where('school_id', $school->id);
        })->with([
            'classes' => function ($query) use ($school) {
                $query->where('school_id', $school->id)
                    ->withCount('eleves')
                    ->with([
                        'professeurPrincipal:id,name,email',
                        'matieres:id,nom,groupe',
                        'eleves' => function ($q) {
                            $q->select('id', 'classe_id', 'nom', 'prenom', 'sexe', 'moy1')
                              ->orderByDesc('moy1')
                              ->take(3);
                        }
                    ]);
            }
        ])->get();

        // Calcul du taux de réussite global (Moyenne >= 10 sur moy1)
        $totalEleves = Eleve::where('school_id', $school->id)->count();
        $elevesReussis = Eleve::where('school_id', $school->id)
            ->where('moy1', '>=', 10)
            ->count();

        $successRate = $totalEleves > 0 ? round(($elevesReussis / $totalEleves) * 100, 1) : 0;

        // Matières de l'école
        $matieres = Matiere::where('school_id', $school->id)->get();

        // Store school context for global theme persistence
        session([
            'active_school_name' => $school->name,
            'active_school_id' => $school->id
        ]);

        $teacherCount = User::where('school_id', $school->id)->where('role', 'enseignant')->count();

        return Inertia::render('Visitor/SchoolDetails', [
            'school' => $school,
            'levels' => $levels,
            'matieres' => $matieres,
            'academic_histories' => $school->histories()->get(),
            'stats' => [
                'student_count' => $totalEleves,
                'success_rate' => $successRate,
                'class_count' => Classe::where('school_id', $school->id)->count(),
                'subject_count' => $matieres->count(),
                'teacher_count' => $teacherCount,
            ]
        ]);
    }

    /**
     * Affichage du bulletin d'un élève pour les parents / visiteurs (accès par matricule, public).
     */
    public function showBulletin(string $matricule)
    {
        $eleve = \App\Models\Eleve::where('MATRICULE', strtoupper(trim($matricule)))
            ->with('classe')
            ->first();

        if (!$eleve) {
            return Inertia::render('Visitor/Bulletin', [
                'eleve'    => null,
                'error'    => "Aucun élève trouvé avec le matricule « " . strtoupper($matricule) . " ».",
                'searched' => strtoupper($matricule),
            ]);
        }

        $school = School::find($eleve->school_id);

        if ($school && !$school->is_report_cards_visible) {
            return Inertia::render('Visitor/Bulletin', [
                'eleve'    => null,
                'error'    => 'Les bulletins ne sont pas encore disponibles pour cet établissement.',
                'searched' => strtoupper($matricule),
            ]);
        }

        $sequences = \App\Models\Note::where('eleve_id', $eleve->id)
            ->where('classe_id', $eleve->classe_id)
            ->select('sequence')->distinct()->orderBy('sequence')->pluck('sequence');

        $currentSeq = $sequences->last() ?? 1;

        $classe = \App\Models\Classe::with(['matieres'])->find($eleve->classe_id);
        $notes  = \App\Models\Note::where('eleve_id', $eleve->id)
            ->where('sequence', $currentSeq)
            ->get();

        $matieres = $classe ? $classe->matieres()->get() : collect();
        $notesFormatees = $matieres->map(function ($matiere) use ($notes) {
            $note    = $notes->firstWhere('matiere_id', $matiere->id);
            $coef    = $matiere->pivot->coefficient ?? $matiere->coef ?? 1;
            $noteVal = $note ? floatval($note->note) : null;
            $appreciation = null;
            if ($noteVal !== null) {
                if ($noteVal >= 18)      $appreciation = 'Très Bien';
                elseif ($noteVal >= 16)  $appreciation = 'Bien';
                elseif ($noteVal >= 14)  $appreciation = 'Assez Bien';
                elseif ($noteVal >= 12)  $appreciation = 'Passable';
                elseif ($noteVal >= 10)  $appreciation = 'Insuffisant';
                else                     $appreciation = 'Très Insuffisant';
            }
            return [
                'matiere_id'   => $matiere->id,
                'nom'          => $matiere->nom,
                'groupe'       => $matiere->groupe ?? 'Matières',
                'coef'         => $coef,
                'note'         => $noteVal,
                'note_coef'    => $noteVal !== null ? round($noteVal * $coef, 2) : null,
                'appreciation' => $appreciation,
                'critique'     => $noteVal !== null && $noteVal < 8,
            ];
        });

        $notesAvecVal  = $notesFormatees->filter(fn($n) => $n['note'] !== null);
        $totalCoef     = $notesAvecVal->sum('coef');
        $moyenneEleve  = $totalCoef > 0
            ? round($notesAvecVal->sum('note_coef') / $totalCoef, 2)
            : null;

        $photoUrl = null;
        if ($eleve->photo_path) {
            $photoUrl = str_starts_with($eleve->photo_path, 'http')
                ? $eleve->photo_path
                : asset('storage/' . $eleve->photo_path);
        }

        return Inertia::render('Visitor/Bulletin', [
            'eleve'        => array_merge($eleve->toArray(), ['photo_url' => $photoUrl]),
            'school'       => $school,
            'notes'        => $notesFormatees->values(),
            'sequences'    => $sequences->values(),
            'currentSeq'   => $currentSeq,
            'moyenneEleve' => $moyenneEleve,
            'classe'       => $classe ? ['nom' => $classe->nom, 'section' => $classe->section] : null,
        ]);
    }

    /**
     * Téléchargement PDF public du bulletin d'un élève (accès parent sans auth)
     */
    public function downloadBulletinPdf(string $matricule, Request $request)
    {
        $eleve = \App\Models\Eleve::where('MATRICULE', strtoupper(trim($matricule)))
            ->with('classe')
            ->first();

        if (!$eleve) {
            abort(404, "Aucun élève trouvé avec le matricule « {$matricule} ».");
        }

        $school = School::find($eleve->school_id);

        if ($school && !$school->is_report_cards_visible) {
            abort(403, 'Les bulletins ne sont pas encore disponibles pour cet établissement.');
        }

        $sequence = max(1, (int) $request->query('seq', 1));
        $classeId = $eleve->classe_id;
        $classe   = Classe::with(['professeurPrincipal', 'school', 'level'])->find($classeId);
        $matieres = $classe ? $classe->matieres()->get() : collect();

        $notesEleve = \App\Models\Note::with('matiere')
            ->where('eleve_id', $eleve->id)
            ->where('sequence', $sequence)
            ->where('classe_id', $classeId)
            ->get();

        $notesFormatees = $matieres->map(function ($matiere) use ($notesEleve) {
            $note     = $notesEleve->firstWhere('matiere_id', $matiere->id);
            $coef     = $matiere->pivot->coefficient ?? $matiere->coef ?? 1;
            $noteVal  = $note ? floatval($note->note) : null;
            $noteCoef = $noteVal !== null ? round($noteVal * $coef, 2) : null;
            $appreciation = null;
            if ($noteVal !== null) {
                if ($noteVal >= 18)      $appreciation = 'Très Bien';
                elseif ($noteVal >= 16)  $appreciation = 'Bien';
                elseif ($noteVal >= 14)  $appreciation = 'Assez Bien';
                elseif ($noteVal >= 12)  $appreciation = 'Passable';
                elseif ($noteVal >= 10)  $appreciation = 'Insuffisant';
                else                     $appreciation = 'Très Insuffisant';
            }
            return [
                'matiere_id'   => $matiere->id,
                'nom'          => $matiere->nom,
                'attribut'     => $matiere->attribut ?? '',
                'coef'         => $coef,
                'note'         => $noteVal,
                'note_coef'    => $noteCoef,
                'appreciation' => $appreciation,
                'critique'     => $noteVal !== null && $noteVal < 10,
                'groupe'       => $matiere->groupe ?? ($matiere->categori ?? 'Matières'),
                'categori'     => $matiere->categori ?? 'Général',
            ];
        });

        $notesAvecVal  = $notesFormatees->filter(fn($n) => $n['note'] !== null);
        $totalCoef     = $notesAvecVal->sum('coef');
        $moyenneEleve  = $totalCoef > 0 ? round($notesAvecVal->sum('note_coef') / $totalCoef, 2) : null;

        // Stats de la classe (rang, moyennes)
        $classmates    = Eleve::where('classe_id', $classeId)->where('school_id', $eleve->school_id)->get();
        $moyennesClasse = [];
        foreach ($classmates as $cm) {
            $cmNotes     = \App\Models\Note::where('eleve_id', $cm->id)->where('sequence', $sequence)->where('classe_id', $classeId)->get();
            $cmTotalCoef = 0;
            $cmTotalNote = 0;
            foreach ($matieres as $m) {
                $n    = $cmNotes->firstWhere('matiere_id', $m->id);
                $coef = $m->pivot->coefficient ?? $m->coef ?? 1;
                if ($n) { $cmTotalCoef += $coef; $cmTotalNote += floatval($n->note) * $coef; }
            }
            if ($cmTotalCoef > 0) {
                $moyennesClasse[$cm->id] = round($cmTotalNote / $cmTotalCoef, 2);
            }
        }
        arsort($moyennesClasse);
        $rang            = array_search($eleve->id, array_keys($moyennesClasse));
        $rang            = $rang !== false ? $rang + 1 : null;
        $moyenneValues   = array_values($moyennesClasse);
        $moyennePremier  = count($moyenneValues) > 0 ? $moyenneValues[0] : null;
        $moyenneDernier  = count($moyenneValues) > 0 ? end($moyenneValues) : null;
        $moyenneClasse   = count($moyenneValues) > 0 ? round(array_sum($moyenneValues) / count($moyenneValues), 2) : null;
        $effectifTotal   = count($moyennesClasse);
        $nbReussi        = count(array_filter($moyenneValues, fn($m) => $m >= 10));
        $tauxReussite    = $effectifTotal > 0 ? round($nbReussi / $effectifTotal * 100, 1) : 0;

        // Discipline
        $disciplineRecords = \App\Models\DisciplineRecord::where('eleve_id', $eleve->id)->where('sequence', $sequence)->get();
        $heuresAbsence     = $disciplineRecords->where('type', 'absence')->sum('valeur');
        $nombreRetards     = $disciplineRecords->where('type', 'retard')->sum('valeur') ?: $disciplineRecords->where('type', 'retard')->count();
        $avertissements    = $disciplineRecords->where('type', 'avertissement')->count();
        $blames            = $disciplineRecords->where('type', 'blame')->count();
        $exclusionsJours   = $disciplineRecords->where('type', 'exclusion')->sum('valeur');
        $conduite = 'Bonne';
        if ($exclusionsJours > 0 || $blames > 0)           $conduite = 'Mauvaise';
        elseif ($avertissements > 0 || $heuresAbsence > 10) $conduite = 'Passable';
        elseif ($heuresAbsence === 0 && $nombreRetards === 0) $conduite = 'Exemplaire';

        $disciplineData = [
            'absences'       => $heuresAbsence,
            'retards'        => $nombreRetards,
            'avertissements' => $avertissements,
            'blames'         => $blames,
            'exclusions'     => $exclusionsJours,
            'conduite'       => $conduite,
            'records'        => $disciplineRecords->map(fn($r) => [
                'type'          => $r->type,
                'valeur'        => $r->valeur,
                'motif'         => $r->motif,
                'date_incident' => $r->date_incident ? $r->date_incident->format('d/m/Y') : null,
            ])->values(),
        ];

        $viewData = [
            'student'            => $eleve,
            'sequence'           => $sequence,
            'trimestre'          => (int) ceil($sequence / 2),
            'notes'              => $notesFormatees->values(),
            'matieres_critiques' => $notesFormatees->where('critique', true)->values(),
            'discipline'         => $disciplineData,
            'moyenne_eleve'      => $moyenneEleve,
            'rang'               => $rang,
            'effectif_total'     => $effectifTotal,
            'moyenne_classe'     => $moyenneClasse,
            'moyenne_premier'    => $moyennePremier,
            'moyenne_dernier'    => $moyenneDernier,
            'taux_reussite'      => $tauxReussite,
            'prof_principal'     => $classe?->professeurPrincipal ? [
                'id'   => $classe->professeurPrincipal->id,
                'name' => $classe->professeurPrincipal->name,
            ] : null,
            'classe_info' => [
                'id'               => $classe?->id,
                'nom'              => $classe?->nom,
                'annee_academique' => $classe?->annee_academique ?? (date('Y') . '-' . (date('Y') + 1)),
                'section'          => $classe?->section,
            ],
            'school' => $school ? [
                'name'          => $school->name,
                'city'          => $school->city,
                'contacts'      => $school->contacts,
                'logo_path'     => $school->logo_path,
                'academic_year' => $school->academic_year ?? '2025/2026',
                'theme_color'   => $school->theme_color ?? 'emerald',
            ] : null,
        ];

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.bulletin', $viewData);
            $pdf->setPaper('A4', 'portrait');
            $filename = 'bulletin_' . str_replace([' ', "'"], '_', strtolower($eleve->nom))
                . '_seq' . $sequence . '.pdf';
            return $pdf->download($filename);
        }

        return view('pdf.bulletin', $viewData);
    }
}
