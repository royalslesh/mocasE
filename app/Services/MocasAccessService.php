<?php

namespace App\Services;

use App\Models\School;
use App\Models\User;
use Carbon\Carbon;

/**
 * MocasAccessService
 * 
 * Centralise la logique d'accès à MOCAS par établissement.
 * Toutes les vérifications sont effectuées côté serveur.
 * Le paiement ou l'essai actif n'accordent JAMAIS les droits individuels de l'utilisateur :
 * les permissions de chaque utilisateur restent applicables séparément.
 */
class MocasAccessService
{
    /**
     * Résoudre le mode d'accès MOCAS effectif pour un utilisateur et son école.
     * Valide l'expiration de l'essai en temps réel.
     *
     * @return array{mode: string, expires_at: string|null, days_remaining: int|null, can_use_advanced: bool}
     */
    public function resolveAccess(?User $user, ?School $school): array
    {
        // Utilisateur non authentifié → mode public (visiteur)
        if (!$user) {
            return $this->makeAccessData('public', null);
        }

        // Le super_admin a toujours accès avancé
        if ($user->role === 'super_admin') {
            return $this->makeAccessData('active', null);
        }

        // Pas d'école associée → restreint
        if (!$school) {
            return $this->makeAccessData('restricted', null);
        }

        $mode = $school->mocas_mode ?? 'restricted';

        // Si désactivé explicitement
        if ($mode === 'disabled') {
            return $this->makeAccessData('disabled', null);
        }

        // Vérifier expiration de l'essai
        if ($mode === 'trial') {
            $trialEnds = $school->mocas_trial_ends_at ? Carbon::parse($school->mocas_trial_ends_at) : null;
            if ($trialEnds && $trialEnds->isPast()) {
                // Essai expiré : passer automatiquement en restreint côté logique
                // (ne pas écrire en DB ici pour éviter des écritures à chaque requête)
                return $this->makeAccessData('restricted', null, 0);
            }
            $daysRemaining = $trialEnds ? max(0, (int) now()->diffInDays($trialEnds, false)) : null;
            return $this->makeAccessData('trial', $trialEnds?->toISOString(), $daysRemaining);
        }

        // Vérifier expiration de l'accès payant
        if ($mode === 'active') {
            $expiresAt = $school->mocas_expires_at ? Carbon::parse($school->mocas_expires_at) : null;
            if ($expiresAt && $expiresAt->isPast()) {
                return $this->makeAccessData('restricted', null, 0);
            }
            $daysRemaining = $expiresAt ? max(0, (int) now()->diffInDays($expiresAt, false)) : null;
            return $this->makeAccessData('active', $expiresAt?->toISOString(), $daysRemaining);
        }

        return $this->makeAccessData($mode, null);
    }

    /**
     * Vérifier si un utilisateur peut utiliser les fonctionnalités avancées de MOCAS.
     */
    public function canUseAdvanced(?User $user, ?School $school): bool
    {
        $access = $this->resolveAccess($user, $school);
        return $access['can_use_advanced'];
    }

    /**
     * Vérifier si MOCAS est disponible (au moins en mode restreint).
     */
    public function isAvailable(?User $user, ?School $school): bool
    {
        $access = $this->resolveAccess($user, $school);
        return !in_array($access['mode'], ['disabled']);
    }

    /**
     * Activer l'essai gratuit d'un mois pour un établissement.
     */
    public function startTrial(School $school, User $activatedBy): void
    {
        $now = now();
        $trialEnd = $now->copy()->addMonth(); // 1 mois calendaire exact

        $school->update([
            'mocas_mode'             => 'trial',
            'mocas_trial_starts_at'  => $now,
            'mocas_trial_ends_at'    => $trialEnd,
            'mocas_activated_at'     => $now,
            'mocas_activated_by'     => $activatedBy->id,
        ]);
    }

    /**
     * Activer l'accès payant pour un établissement.
     */
    public function activatePaid(School $school, User $activatedBy, Carbon $expiresAt): void
    {
        $school->update([
            'mocas_mode'         => 'active',
            'mocas_activated_at' => now(),
            'mocas_activated_by' => $activatedBy->id,
            'mocas_expires_at'   => $expiresAt,
        ]);
    }

    /**
     * Révoquer/restreindre l'accès MOCAS d'un établissement.
     */
    public function restrict(School $school): void
    {
        $school->update(['mocas_mode' => 'restricted']);
    }

    /**
     * Désactiver complètement MOCAS pour un établissement.
     */
    public function disable(School $school): void
    {
        $school->update(['mocas_mode' => 'disabled']);
    }

    /**
     * Incrémenter le compteur de requêtes de l'école.
     */
    public function incrementQueryCount(School $school): void
    {
        $school->increment('mocas_total_queries');
    }

    /**
     * Vérifier si l'école a atteint sa limite mensuelle de requêtes.
     */
    public function hasReachedLimit(School $school): bool
    {
        $limit = $school->mocas_monthly_limit ?? 500;
        return $school->mocas_total_queries >= $limit;
    }

    private function makeAccessData(string $mode, ?string $expiresAt, ?int $daysRemaining = null): array
    {
        return [
            'mode'             => $mode,
            'expires_at'       => $expiresAt,
            'days_remaining'   => $daysRemaining,
            'can_use_advanced' => in_array($mode, ['active', 'trial']),
            'is_available'     => !in_array($mode, ['disabled']),
        ];
    }
}
