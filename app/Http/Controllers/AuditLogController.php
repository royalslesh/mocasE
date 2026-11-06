<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\School;
use App\Services\AuditLogger;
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
        $user = Auth::user();

        // Règle stricte : les enseignants n'ont AUCUN accès à l'historique
        if ($user->role === 'enseignant' || !in_array($user->role, ['proviseur', 'vice_principal', 'censeur', 'comptable', 'super_admin'])) {
            AuditLogger::logSecurityAlert('historique.consultation', "Tentative d'accès au journal d'audit par [{$user->role}]");
            abort(403, 'Accès refusé. Vous n\'êtes pas habilité à consulter le journal d\'audit.');
        }

        $schoolId = $this->getSchoolId();
        $school   = School::find($schoolId);

        $category = $request->query('category');
        $periode  = $request->query('periode', 'tous'); // aujourd_hui, 7_jours, 30_jours, tous
        $search   = trim((string) $request->query('search', ''));

        $query = AuditLog::where('school_id', $schoolId)
            ->with('user:id,name,role,email')
            ->orderByDesc('created_at');

        // CLOISONNEMENT PAR RÔLE
        if ($user->role === 'comptable') {
            // Le comptable voit uniquement ses actions & les finances
            $query->where('category', 'finance');
            $allowedCategories = ['finance'];
        } elseif ($user->role === 'censeur') {
            // Le censeur voit uniquement les notes et les inscriptions
            $query->whereIn('category', ['notes', 'inscriptions']);
            $allowedCategories = ['notes', 'inscriptions'];
        } else {
            // Proviseur, Vice-Principal & Super-Admin ont accès total
            $allowedCategories = ['finance', 'notes', 'inscriptions', 'securite', 'configuration'];
        }

        // Filtre spécifique de catégorie demandé par l'utilisateur
        if ($category && in_array($category, $allowedCategories)) {
            $query->where('category', $category);
        }

        // Filtres de période temporelle
        if ($periode === 'aujourd_hui') {
            $query->whereDate('created_at', now()->toDateString());
        } elseif ($periode === '7_jours') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($periode === '30_jours') {
            $query->where('created_at', '>=', now()->subDays(30));
        }

        // Recherche par mot-clé
        if (strlen($search) >= 2) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'LIKE', "%{$search}%")
                  ->orWhere('user_name', 'LIKE', "%{$search}%")
                  ->orWhere('target_label', 'LIKE', "%{$search}%")
                  ->orWhere('action', 'LIKE', "%{$search}%");
            });
        }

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
}
