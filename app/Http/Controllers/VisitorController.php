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
use App\Models\Epreuve;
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
    public function showBulletin(string $matricule, Request $request)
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

        $reqSeq = $request->query('seq');
        $currentSeq = $reqSeq ? (int) $reqSeq : ($sequences->last() ?? 1);

        $reportController = app(\App\Http\Controllers\ReportController::class);
        $data = $reportController->buildReportData($eleve, $currentSeq);

        $photoUrl = null;
        if ($eleve->photo_path) {
            $photoUrl = str_starts_with($eleve->photo_path, 'http')
                ? $eleve->photo_path
                : asset('storage/' . $eleve->photo_path);
        }

        return Inertia::render('Visitor/Bulletin', [
            'eleve'          => array_merge($eleve->toArray(), ['photo_url' => $photoUrl]),
            'school'         => $school,
            'notes'          => $data['notes'],
            'groupes'        => $data['groupes'],
            'sequences'      => $sequences->values(),
            'currentSeq'     => $currentSeq,
            'moyenneEleve'   => $data['moyenne_eleve'],
            'rang'           => $data['rang'],
            'effectif'       => $data['effectif_total'],
            'moyenneClasse'  => $data['moyenne_classe'],
            'mention'        => $data['mention'],
            'tableauHonneur' => $data['tableau_honneur'],
            'discipline'     => $data['discipline'],
            'classe'         => $data['classe_info'],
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

        $reportController = app(\App\Http\Controllers\ReportController::class);
        $type = $request->query('type', 'sequence');

        if ($type === 'trimestre') {
            $trimestre = max(1, min(3, (int) $request->query('trim', 1)));
            $viewData = $reportController->buildTrimData($eleve, $trimestre);
            $viewData['student'] = $eleve;
            $viewName = 'pdf.bulletin_trimestre';
            $baseName = 'bulletin_' . str_replace([' ', "'"], '_', strtolower($eleve->nom)) . '_trim' . $trimestre;
        } else {
            $sequence = max(1, (int) $request->query('seq', 1));
            $viewData = $reportController->buildReportData($eleve, $sequence);
            $viewData['student'] = $eleve;
            $viewName = 'pdf.bulletin';
            $baseName = 'bulletin_' . str_replace([' ', "'"], '_', strtolower($eleve->nom)) . '_seq' . $sequence;
        }

        if ($request->query('format') === 'excel' || $request->routeIs('visitor.bulletin.excel')) {
            $sheet = \App\Services\DocumentExcelExporter::buildStudentBulletinSheet($viewData, $eleve);
            return app(\App\Services\ExcelExportService::class)->download($baseName . '.xlsx', [$sheet]);
        }

        $filename = $baseName . '.pdf';

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView($viewName, $viewData);
            $pdf->setPaper('A4', 'portrait');
            return $pdf->download($filename);
        }

        return view($viewName, $viewData);
    }

    /**
     * Annales publiques par matricule élève
     * Le visiteur accède aux épreuves validées de la classe de l'élève
     */
    public function showAnnales(string $matricule, Request $request)
    {
        $eleve = Eleve::where('MATRICULE', strtoupper(trim($matricule)))
            ->with('classe')
            ->first();

        if (!$eleve) {
            return Inertia::render('Visitor/Annales', [
                'eleve'     => null,
                'epreuves'  => [],
                'classe'    => null,
                'school'    => null,
                'error'     => 'Aucun élève trouvé avec le matricule « ' . strtoupper($matricule) . ' ».',
                'searched'  => strtoupper($matricule),
            ]);
        }

        $school = School::find($eleve->school_id);
        $classe = $eleve->classe;

        // Récupérer toutes les épreuves VALIDÉES de la classe de l'élève
        $epreuves = Epreuve::with(['matiere:id,nom,coef', 'teacher:id,name'])
            ->where('school_id', $eleve->school_id)
            ->where('classe_id', $eleve->classe_id)
            ->where('statut', 'valide')
            ->orderBy('sequence')
            ->orderBy('matiere_id')
            ->get(['id', 'matiere_id', 'teacher_id', 'titre', 'sequence', 'trimestre', 'duree', 'coefficient', 'total_points', 'created_at']);

        // Regrouper par matière
        $parMatiere = $epreuves->groupBy('matiere_id')->map(function ($items) {
            $matiere = $items->first()->matiere;
            return [
                'matiere'  => $matiere,
                'epreuves' => $items->values(),
            ];
        })->values();

        return Inertia::render('Visitor/Annales', [
            'eleve'      => $eleve->only(['id', 'nom', 'prenom', 'MATRICULE', 'classe_id', 'school_id']),
            'epreuves'   => $parMatiere,
            'classe'     => $classe ? $classe->only(['id', 'nom', 'niveau']) : null,
            'school'     => $school ? $school->only(['id', 'name', 'logo', 'city', 'region']) : null,
            'error'      => null,
            'searched'   => strtoupper($matricule),
        ]);
    }

    /**
     * Téléchargement public du PDF sujet d'une épreuve annale (sans corrigé)
     */
    public function downloadAnnalePdf(int $epreuveId, string $matricule)
    {
        $eleve = Eleve::where('MATRICULE', strtoupper(trim($matricule)))->first();
        if (!$eleve) abort(404, 'Matricule introuvable.');

        $epreuve = Epreuve::with(['classe', 'matiere', 'teacher', 'parties.elements.questions'])
            ->where('school_id', $eleve->school_id)
            ->where('classe_id', $eleve->classe_id)
            ->where('statut', 'valide')
            ->findOrFail($epreuveId);

        $school = School::find($eleve->school_id);

        $viewData = [
            'epreuve'   => $epreuve,
            'school'    => $school,
            'isCorrige' => false, // JAMAIS le corrigé aux visiteurs
        ];

        if (app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('pdf.epreuve', $viewData);
            $pdf->setPaper('A4', 'portrait');
            $filename = 'EPREUVE_'
                . str_replace([' ', "'"], '_', strtolower($epreuve->matiere->nom ?? 'matiere'))
                . '_' . str_replace([' ', "'"], '_', strtolower($epreuve->classe->nom ?? 'classe'))
                . '_seq' . $epreuve->sequence . '.pdf';
            return $pdf->download($filename);
        }

        return view('pdf.epreuve', $viewData);
    }
}
