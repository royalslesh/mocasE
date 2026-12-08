<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Matiere;
use App\Models\PedagogicalSheet;
use App\Models\School;
use App\Models\StudentSkillProfile;
use App\Models\VirtualLogbook;
use App\Services\EducationCycleService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MaitresseController extends Controller
{
    private function getActiveSchoolId(Request $request): ?int
    {
        if ($request->user()->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return $request->user()->school_id ? (int) $request->user()->school_id : null;
    }

    private function isDirectorRole(string $role): bool
    {
        return in_array($role, ['super_admin', 'proviseur', 'vice_principal', 'censeur'], true);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $schoolId = $this->getActiveSchoolId($request);
        $school = $schoolId ? School::find($schoolId) : null;
        $cycle = EducationCycleService::detectCycle(null, $school);
        if ($cycle === EducationCycleService::CYCLE_SECONDAIRE) {
            return redirect()->route('dashboard')->with('error', "L'Espace Maîtresse est réservé aux établissements Primaires et Maternels.");
        }
        $isDirector = $this->isDirectorRole($user->role);

        $classesQuery = Classe::where('school_id', $schoolId)
            ->with('professeurPrincipal:id,name')
            ->orderBy('nom');

        if (!$isDirector) {
            $classesQuery->where(function ($q) use ($user) {
                $q->where('principal_teacher_id', $user->id)
                  ->orWhereHas('enseignants', fn($eq) => $eq->where('user_id', $user->id));
            });
        }

        $classes = $classesQuery->get();
        if ($classes->isEmpty() && !$isDirector) {
            $classes = Classe::where('school_id', $schoolId)->with('professeurPrincipal:id,name')->orderBy('nom')->get();
        }

        $selectedClasseId = (int) ($request->query('classe_id') ?: ($classes->first()?->id ?? 0));
        $selectedClasse = $classes->firstWhere('id', $selectedClasseId) ?? $classes->first();

        $matieres = Matiere::where('school_id', $schoolId)->orderBy('nom')->get();
        $eleves = $selectedClasse
            ? Eleve::where('classe_id', $selectedClasse->id)->orderBy('nom')->orderBy('prenom')->get()
            : collect();

        $profiles = $selectedClasse
            ? StudentSkillProfile::where('classe_id', $selectedClasse->id)
                ->with(['eleve:id,nom,prenom,MATRICULE', 'matiere:id,nom'])
                ->latest()
                ->get()
            : collect();

        $sheets = PedagogicalSheet::where('school_id', $schoolId)
            ->when($selectedClasse && !$isDirector, fn($q) => $q->where(function ($sq) use ($selectedClasse) {
                $sq->where('classe_id', $selectedClasse->id)->orWhereNull('classe_id');
            }))
            ->with(['classe:id,nom', 'matiere:id,nom', 'teacher:id,name'])
            ->latest()
            ->take(40)
            ->get();

        $logbooks = VirtualLogbook::where('school_id', $schoolId)
            ->when($selectedClasse && $request->query('classe_id'), fn($q) => $q->where('classe_id', $selectedClasse->id))
            ->when(!$isDirector, fn($q) => $q->where('teacher_id', $user->id))
            ->with(['classe:id,nom', 'matiere:id,nom', 'teacher:id,name', 'reviewer:id,name'])
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->take(50)
            ->get();

        return Inertia::render('Maitresse/Workspace', [
            'school'           => $school,
            'isDirector'       => $isDirector,
            'classes'          => $classes,
            'selectedClasseId' => $selectedClasse?->id,
            'matieres'         => $matieres,
            'eleves'           => $eleves,
            'profiles'         => $profiles,
            'sheets'           => $sheets,
            'logbooks'         => $logbooks,
            'cycle'            => EducationCycleService::detectCycle($selectedClasse?->nom, $school),
        ]);
    }

    public function storeSkillProfile(Request $request)
    {
        $request->validate([
            'eleve_id'        => 'required|exists:eleves,id',
            'classe_id'       => 'required|exists:classes,id',
            'matiere_id'      => 'nullable|exists:matieres,id',
            'period'          => 'required|string|max:50',
            'mastery_level'   => 'required|in:A,ECA,NA',
            'strengths'       => 'nullable|string|max:2000',
            'weaknesses'      => 'nullable|string|max:2000',
            'recommendations' => 'nullable|string|max:2000',
        ]);

        $schoolId = $this->getActiveSchoolId($request);

        StudentSkillProfile::updateOrCreate(
            [
                'school_id'  => $schoolId,
                'eleve_id'   => $request->eleve_id,
                'classe_id'  => $request->classe_id,
                'matiere_id' => $request->matiere_id,
                'period'     => $request->period,
            ],
            [
                'teacher_id'      => $request->user()->id,
                'mastery_level'   => $request->mastery_level,
                'strengths'       => $request->strengths,
                'weaknesses'      => $request->weaknesses,
                'recommendations' => $request->recommendations,
            ]
        );

        return back()->with('success', 'Profil de compétences de l\'élève enregistré.');
    }

    public function storeSheet(Request $request)
    {
        $request->validate([
            'classe_id'          => 'nullable|exists:classes,id',
            'matiere_id'         => 'nullable|exists:matieres,id',
            'type'               => 'required|in:coloriage,observation,texte_lecture,comptine,recit,dictee,methode',
            'category'           => 'required|in:animal,objet,lieu,personne,famille,ecole,autre',
            'theme_subject'      => 'required|string|max:120',
            'title'              => 'nullable|string|max:200',
            'target_level'       => 'nullable|string|max:80',
            'content'            => 'nullable|string',
            'instructions'       => 'nullable|string',
            'pedagogical_method' => 'nullable|string',
        ]);

        $schoolId = $this->getActiveSchoolId($request);
        $subject = trim($request->theme_subject);
        $type = $request->type;
        $category = $request->category;
        $level = $request->target_level ?: 'Maternelle / Primaire';

        $generated = $this->buildPedagogicalTemplate($type, $category, $subject, $level);

        PedagogicalSheet::create([
            'school_id'          => $schoolId,
            'classe_id'          => $request->classe_id,
            'matiere_id'         => $request->matiere_id,
            'teacher_id'         => $request->user()->id,
            'type'               => $type,
            'category'           => $category,
            'theme_subject'      => $subject,
            'title'              => $request->title ?: $generated['title'],
            'target_level'       => $level,
            'content'            => $request->content ?: $generated['content'],
            'instructions'       => $request->instructions ?: $generated['instructions'],
            'pedagogical_method' => $request->pedagogical_method ?: $generated['method'],
            'svg_illustration'   => in_array($type, ['coloriage', 'observation'], true)
                ? $this->generateOutlineSvg($category, $subject)
                : null,
        ]);

        return back()->with('success', 'Fiche pédagogique créée et prête à imprimer en PDF.');
    }

    public function downloadSheetPdf(Request $request, $id)
    {
        $schoolId = $this->getActiveSchoolId($request);
        $sheet = PedagogicalSheet::where('school_id', $schoolId)
            ->with(['school', 'classe', 'matiere', 'teacher'])
            ->findOrFail($id);

        $cycle = EducationCycleService::detectCycle($sheet->classe?->nom ?: $sheet->target_level, $sheet->school);

        if ($request->query('format') !== 'html' && app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.pedagogical_sheet', ['sheet' => $sheet, 'school' => $sheet->school, 'cycle' => $cycle]);
            $pdf->setPaper('A4', 'portrait');
            return $pdf->download('fiche_pedagogique_' . $sheet->id . '.pdf');
        }

        return view('pdf.pedagogical_sheet', ['sheet' => $sheet, 'school' => $sheet->school, 'cycle' => $cycle]);
    }

    public function storeLogbook(Request $request)
    {
        $request->validate([
            'classe_id'           => 'required|exists:classes,id',
            'matiere_id'          => 'nullable|exists:matieres,id',
            'log_date'            => 'required|date',
            'activities_done'     => 'required|string|max:4000',
            'progression_percent' => 'required|integer|min:0|max:100',
            'remarks'             => 'nullable|string|max:2000',
            'needs_or_requests'   => 'nullable|string|max:2000',
        ]);

        VirtualLogbook::create([
            'school_id'           => $this->getActiveSchoolId($request),
            'classe_id'           => $request->classe_id,
            'teacher_id'          => $request->user()->id,
            'matiere_id'          => $request->matiere_id,
            'log_date'            => $request->log_date,
            'activities_done'     => $request->activities_done,
            'progression_percent' => $request->progression_percent,
            'remarks'             => $request->remarks,
            'needs_or_requests'   => $request->needs_or_requests,
            'status'              => 'soumis',
        ]);

        return back()->with('success', 'Activité enregistrée dans le cahier de texte virtuel.');
    }

    public function reviewLogbook(Request $request, $id)
    {
        $user = $request->user();
        if (!$this->isDirectorRole($user->role)) {
            abort(403, 'Seule la Direction (Directrice / Directeur / Censeur) peut viser le cahier de texte.');
        }

        $request->validate([
            'director_feedback' => 'nullable|string|max:2000',
        ]);

        $schoolId = $this->getActiveSchoolId($request);
        $logbook = VirtualLogbook::where('school_id', $schoolId)->findOrFail($id);

        $logbook->update([
            'status'            => 'vu_directeur',
            'director_feedback' => $request->director_feedback ?: 'Vu et validé par la Direction.',
            'reviewed_by'       => $user->id,
            'reviewed_at'       => now(),
        ]);

        return back()->with('success', 'Cahier de texte visé par la Direction.');
    }

    private function buildPedagogicalTemplate(string $type, string $category, string $subject, string $level): array
    {
        $catLabels = [
            'animal'   => 'Animal',
            'objet'    => 'Objet',
            'lieu'     => 'Lieu',
            'personne' => 'Personne / Métier',
            'famille'  => 'Famille',
            'ecole'    => 'École',
            'autre'    => 'Thème',
        ];
        $catLabel = $catLabels[$category] ?? 'Thème';

        return match ($type) {
            'coloriage' => [
                'title'        => "Fiche de Coloriage & Motricité : {$subject}",
                'instructions' => "1. Observe attentivement le dessin de « {$subject} » ({$catLabel}).\n2. Colorie proprement sans dépasser les contours.\n3. Écris ou recopie le mot : " . mb_strtoupper($subject, 'UTF-8') . ".",
                'content'      => "Thème : {$subject} ({$catLabel}) — Niveau : {$level}\nMot à tracer : . . . . . . . . . . . . . . . . . . . . . . . . .",
                'method'       => "Méthode active : observation guidée de l'image, verbalisation du vocabulaire, tenue du crayon puis coloriage.",
            ],
            'observation' => [
                'title'        => "Fiche d'Observation & Langage : {$subject}",
                'instructions' => "Observe l'image puis réponds aux questions :\n• Que vois-tu sur l'image ?\n• Où trouve-t-on « {$subject} » ?\n• Complète la phrase : C'est un(e) ....................",
                'content'      => "Questions d'éveil ({$level}) :\n1. Nomme 2 éléments visibles autour de « {$subject} ».\n2. À quoi sert / que fait « {$subject} » ?",
                'method'       => "Démarche d'éveil scientifique et langage oral : questionnement ouvert, reformulation par l'élève, trace écrite.",
            ],
            'comptine' => [
                'title'        => "Comptine Éducative : {$subject}",
                'instructions' => "Écoute la maîtresse, répète en rythme et mime les gestes.",
                'content'      => "Petit(e) {$subject} du matin,\nDit bonjour sur le chemin !\nUn, deux, trois, nous chantons,\nEnsemble nous apprenons !\n\n(À adapter ou enrichir avec la classe pour le thème : {$subject})",
                'method'       => "Mémorisation par répétition rythmée, gestuelle et jeux de voix (adapté {$level}).",
            ],
            'recit' => [
                'title'        => "Récit Célèbre Adapté ({$level}) : {$subject}",
                'instructions' => "Lis attentivement l'histoire puis entoure les personnages et résume la morale.",
                'content'      => "Il était une fois, au cœur d'un beau village, une histoire autour de « {$subject} ». Grâce à la solidarité, au respect et au courage, chacun comprit qu'ensemble on va plus loin.\n\nMorale : Le travail, le respect et l'entraide mènent toujours à la réussite.",
                'method'       => "Lecture expressive par l'enseignant(e), compréhension orale, identification du héros et de la morale.",
            ],
            'dictee' => [
                'title'        => "Dictée Préparée ({$level}) : {$subject}",
                'instructions' => "Prépare les mots clés avant la dictée. Relis attentivement les accords.",
                'content'      => "Mots à retenir : {$subject}, école, élève, cahier, propre, ensemble.\n\nTexte de dictée :\nAujourd'hui en classe, nous observons {$subject}. Les élèves écrivent proprement dans leurs cahiers.",
                'method'       => "Observation orthographique préalable (sons, majuscules, pluriels), dictée lente par groupes de souffle, auto-correction.",
            ],
            'methode' => [
                'title'        => "Fiche Méthode Pédagogique : {$subject}",
                'instructions' => "Déroulement structuré de la séance pour l'enseignant(e).",
                'content'      => "1. Mise en train / Révision (5 min)\n2. Découverte du thème « {$subject} » (10 min)\n3. Manipulation / Exercices guidés (15 min)\n4. Évaluation formative & Remédiation (10 min)",
                'method'       => "Approche Par les Compétences (APC MINEDUB) : partir du vécu de l'enfant vers la conceptualisation.",
            ],
            default => [
                'title'        => "Texte de Lecture ({$level}) : {$subject}",
                'instructions' => "Lis le texte à haute voix en respectant la ponctuation, puis réponds aux questions.",
                'content'      => "Découvrons aujourd'hui « {$subject} ». Chaque élève observe, écoute et partage ce qu'il connaît déjà sur ce thème.\n\nQuestions :\n1. De quoi parle le texte ?\n2. Relève deux mots nouveaux.",
                'method'       => "Lecture silencieuse suivie de lecture magistrale et lecture individuelle expressive.",
            ],
        };
    }

    /**
     * Génère une illustration SVG noir & blanc nette (prête à colorier / imprimer en PDF).
     */
    private function generateOutlineSvg(string $category, string $subject): string
    {
        $label = htmlspecialchars(mb_strtoupper($subject, 'UTF-8'), ENT_QUOTES, 'UTF-8');

        $shape = match ($category) {
            'animal' => '<ellipse cx="160" cy="115" rx="68" ry="42" fill="none" stroke="#111" stroke-width="3"/>'
                . '<circle cx="235" cy="95" r="28" fill="none" stroke="#111" stroke-width="3"/>'
                . '<polygon points="220,72 230,45 242,68" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<polygon points="242,68 258,48 260,76" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<circle cx="243" cy="90" r="3.5" fill="#111"/>'
                . '<path d="M92,110 Q60,75 78,60" fill="none" stroke="#111" stroke-width="3"/>'
                . '<line x1="120" y1="152" x2="120" y2="185" stroke="#111" stroke-width="4"/>'
                . '<line x1="145" y1="155" x2="145" y2="185" stroke="#111" stroke-width="4"/>'
                . '<line x1="185" y1="155" x2="185" y2="185" stroke="#111" stroke-width="4"/>'
                . '<line x1="208" y1="150" x2="208" y2="185" stroke="#111" stroke-width="4"/>',
            'ecole', 'lieu' => '<rect x="75" y="85" width="170" height="95" fill="none" stroke="#111" stroke-width="3"/>'
                . '<polygon points="65,85 160,35 255,85" fill="none" stroke="#111" stroke-width="3"/>'
                . '<rect x="142" y="130" width="36" height="50" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<rect x="92" y="105" width="32" height="28" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<rect x="196" y="105" width="32" height="28" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<line x1="160" y1="35" x2="160" y2="12" stroke="#111" stroke-width="2.5"/>'
                . '<rect x="160" y="12" width="26" height="15" fill="none" stroke="#111" stroke-width="2"/>',
            'personne', 'famille' => '<circle cx="115" cy="70" r="22" fill="none" stroke="#111" stroke-width="3"/>'
                . '<path d="M85,155 Q85,105 115,105 Q145,105 145,155 Z" fill="none" stroke="#111" stroke-width="3"/>'
                . '<circle cx="205" cy="75" r="20" fill="none" stroke="#111" stroke-width="3"/>'
                . '<path d="M178,155 Q178,108 205,108 Q232,108 232,155 Z" fill="none" stroke="#111" stroke-width="3"/>'
                . '<circle cx="160" cy="105" r="14" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<path d="M142,165 Q142,128 160,128 Q178,128 178,165 Z" fill="none" stroke="#111" stroke-width="2.5"/>',
            default => '<circle cx="160" cy="105" r="55" fill="none" stroke="#111" stroke-width="3"/>'
                . '<rect x="125" y="75" width="70" height="60" rx="10" fill="none" stroke="#111" stroke-width="2.5"/>'
                . '<line x1="125" y1="105" x2="195" y2="105" stroke="#111" stroke-width="2"/>'
                . '<line x1="160" y1="75" x2="160" y2="135" stroke="#111" stroke-width="2"/>',
        };

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 215" width="320" height="215">'
            . '<rect x="5" y="5" width="310" height="205" rx="12" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.5" stroke-dasharray="6,4"/>'
            . $shape
            . '<text x="160" y="203" text-anchor="middle" font-family="DejaVu Sans, Arial, sans-serif" font-size="11" font-weight="bold" fill="#334155">' . $label . '</text>'
            . '</svg>';
    }
}
