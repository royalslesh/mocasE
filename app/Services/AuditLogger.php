<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * Enregistre une action d'audit avec horodatage strict et données de non-répudiation
     */
    public static function log(
        string $action,
        string $category,
        string $description,
        ?string $targetLabel = null,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $schoolId = null
    ): ?AuditLog {
        try {
            $user = Auth::user();

            if ($schoolId === null && $user) {
                if ($user->role === 'super_admin' && session('active_school_id')) {
                    $schoolId = (int) session('active_school_id');
                } else {
                    $schoolId = $user->school_id ? (int) $user->school_id : null;
                }
            }

            return AuditLog::create([
                'school_id'    => $schoolId,
                'user_id'      => $user?->id,
                'user_name'    => $user ? $user->name : 'Système Automatique',
                'user_role'    => $user ? $user->role : 'system',
                'action'       => $action,
                'category'     => $category,
                'target_type'  => $targetType,
                'target_id'    => $targetId,
                'target_label' => $targetLabel,
                'description'  => $description,
                'old_values'   => $oldValues,
                'new_values'   => $newValues,
                'ip_address'   => Request::ip(),
                'user_agent'   => substr((string) Request::userAgent(), 0, 500),
                'created_at'   => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('AuditLogger error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Enregistre un accès ou une tentative non autorisée
     */
    public static function logSecurityAlert(string $attemptedAction, string $reason): void
    {
        self::log(
            action: 'acces_refuse',
            category: 'securite',
            description: "Tentative d'action non autorisée [{$attemptedAction}] : {$reason}",
            targetLabel: 'Alerte Sécurité'
        );
    }
}
