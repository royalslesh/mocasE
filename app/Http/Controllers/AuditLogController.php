<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\School;
use App\Services\AuditLogger;
use App\Services\DocumentExcelExporter;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuditLogController extends Controller
{
    private function getSchoolId(): int
    {
        $user = Auth::user();
        if ($user->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return (int) $user->school_id;
    }

    /**
     * Journal d'audit et historique de non-répudiation cloisonné par profil
     */
    public function index(Request $request)
    {
        [$schoolId, $school, $user, $allowedCategories, $category, $periode, $search, $query] = $this->buildFilteredQuery($request);

        $logs = $query->paginate(25)->withQueryString()->through(function ($log) {
            return [
                'id'           => $log->id,
                'user_name'    => $log->user_name ?? ($log->user ? $log->user->name : 'Système'),
                'user_role'    => $log->user_role ?? ($log->user ? $log->user->role : '—'),
                'action'       => $log->action,
                'category'     => $log->category,
                'target_label' => $log->target_label,
                'description'  => $log->description,
                'old_values'   => $log->old_values,
                'new_values'   => $log->new_values,
                'ip_address'   => $log->ip_address,
                'created_at'   => $log->created_at ? $log->created_at->format('d/m/Y à H:i:s') : '—',
            ];
        });

        // Totaux par catégorie pour l'école
        $stats = [
            'total'        => AuditLog::where('school_id', $schoolId)->whereIn('category', $allowedCategories)->count(),
            'finance'      => AuditLog::where('school_id', $schoolId)->where('category', 'finance')->count(),
            'notes'        => AuditLog::where('school_id', $schoolId)->where('category', 'notes')->count(),
            'inscriptions' => AuditLog::where('school_id', $schoolId)->where('category', 'inscriptions')->count(),
            'securite'     => AuditLog::where('school_id', $schoolId)->where('category', 'securite')->count(),
        ];

        return Inertia::render('AuditLogs/Index', [
            'school'            => $school,
            'logs'              => $logs,
            'stats'             => $stats,
            'allowedCategories' => $allowedCategories,
            'filters'           => [
                'category' => $category,
                'periode'  => $periode,
                'search'   => $search,
            ],
            'userRole'          => $user->role,
        ]);
    }

    /**
     * Export Excel (.xlsx) du journal d'audit selon le périmètre et les filtres actifs
     */
    public function exportExcel(Request $request)
    {
        [, $school, , , , , , $query] = $this->buildFilteredQuery($request);
        $logs = $query->limit(2000)->get();
        $sheets = DocumentExcelExporter::buildAuditLogsSheets($school, $logs);

        return app(ExcelExportService::class)->download('journal_audit_' . date('Y-m-d') . '.xlsx', $sheets);
    }

    private function buildFilteredQuery(Request $request): array
    {
        $user = Auth::user();

        // Règle stricte : les enseignants n'ont AUCUN accès à l'historique
        if ($user->role === 'enseignant' || !in_array($user->role, ['proviseur', 'vice_principal', 'censeur', 'comptable', 'super_admin'])) {
            AuditLogger::logSecurityAlert('historique.consultation', "Tentative d'accès au journal d'audit par [{$user->role}]");
            abort(403, 'Accès refusé. Vous n\'êtes pas habilité à consulter le journal d\'audit.');
        }

        $schoolId = $this->getSchoolId();
        $school   = School::find($schoolId);

        $category = $request->query('category');
        $periode  = $request->query('periode', 'tous');
        $search   = trim((string) $request->query('search', ''));

        $query = AuditLog::where('school_id', $schoolId)
            ->with('user:id,name,role,email')
            ->orderByDesc('created_at');

        // CLOISONNEMENT PAR RÔLE
        if ($user->role === 'comptable') {
            $query->where('category', 'finance');
            $allowedCategories = ['finance'];
        } elseif ($user->role === 'censeur') {
            $query->whereIn('category', ['notes', 'inscriptions']);
            $allowedCategories = ['notes', 'inscriptions'];
        } else {
            $allowedCategories = ['finance', 'notes', 'inscriptions', 'securite', 'configuration'];
        }

        if ($category && in_array($category, $allowedCategories)) {
            $query->where('category', $category);
        }

        if ($periode === 'aujourd_hui') {
            $query->whereDate('created_at', now()->toDateString());
        } elseif ($periode === '7_jours') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($periode === '30_jours') {
            $query->where('created_at', '>=', now()->subDays(30));
        }

        if (strlen($search) >= 2) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'LIKE', "%{$search}%")
                  ->orWhere('user_name', 'LIKE', "%{$search}%")
                  ->orWhere('target_label', 'LIKE', "%{$search}%")
                  ->orWhere('action', 'LIKE', "%{$search}%");
            });
        }

        return [$schoolId, $school, $user, $allowedCategories, $category, $periode, $search, $query];
    }
}
