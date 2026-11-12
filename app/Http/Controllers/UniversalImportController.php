<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Services\UniversalDataImportService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UniversalImportController extends Controller
{
    protected UniversalDataImportService $importService;

    public function __construct(UniversalDataImportService $importService)
    {
        $this->importService = $importService;
    }

    private function getActiveSchoolId(Request $request): int
    {
        if ($request->user()->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return (int) $request->user()->school_id;
    }

    /**
     * Page principale de l'importateur intelligent
     */
    public function index(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);
        $classes = Classe::where('school_id', $schoolId)->orderBy('nom')->get();

        return Inertia::render('Students/UniversalImport', [
            'classes' => $classes,
        ]);
    }

    /**
     * Étape 1 : Analyse intelligente du fichier (SQL, Excel, CSV) & Mapping automatique
     */
    public function analyze(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:20480', // 20 MB max
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();

        try {
            $analysis = $this->importService->analyzeFile($file->getRealPath(), $extension);

            // Mettre en cache temporaire de session pour confirmation
            session(['pending_import_data' => $analysis['raw_data']]);

            return response()->json([
                'success' => true,
                'type' => $analysis['type'],
                'format' => $analysis['format'],
                'total_rows' => $analysis['total_rows'],
                'headers' => $analysis['headers'],
                'mapping' => $analysis['mapping'],
                'preview_rows' => $analysis['preview_rows'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Étape 2 : Exécution de l'importation après validation de la correspondance
     */
    public function execute(Request $request)
    {
        $schoolId = $this->getActiveSchoolId($request);

        $request->validate([
            'mapping' => 'required|array',
            'classe_id' => 'nullable|exists:classes,id',
        ]);

        $rows = session('pending_import_data');
        if (empty($rows)) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune donnée en attente. Veuillez recharger le fichier.',
            ], 422);
        }

        try {
            $result = $this->importService->executeImport(
                $schoolId,
                $rows,
                $request->mapping,
                $request->classe_id ? (int)$request->classe_id : null
            );

            // Nettoyage de la session
            session()->forget('pending_import_data');

            return response()->json([
                'success' => true,
                'message' => "Importation réussie : {$result['inserted']} nouveau(x) élève(s) inséré(s), {$result['updated']} mis à jour !",
                'stats' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'importation : ' . $e->getMessage(),
            ], 500);
        }
    }
}
