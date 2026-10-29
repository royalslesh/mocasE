<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

/**
 * MocasConversationStateService
 * 
 * Maintient la machine à états conversationnelle pour le suivi des commandes
 * administratives multi-tours (slot filling, collecte des champs obligatoires,
 * attente de confirmation explicite).
 * 
 * Utilise le Cache applicatif indexé par ID utilisateur (avec repli sur Session)
 * pour garantir la continuité des échanges conversationnels même lors de requêtes
 * API ou tests sans session HTTP persistante.
 */
class MocasConversationStateService
{
    public const STATE_CONVERSATION           = 'CONVERSATION';
    public const STATE_COLLECTING_INFORMATION = 'COLLECTING_INFORMATION';
    public const STATE_VALIDATING             = 'VALIDATING';
    public const STATE_AWAITING_CONFIRMATION  = 'AWAITING_CONFIRMATION';
    public const STATE_EXECUTING              = 'EXECUTING';
    public const STATE_COMPLETED              = 'COMPLETED';
    public const STATE_REJECTED               = 'REJECTED';
    public const STATE_FAILED                 = 'FAILED';

    private const SESSION_KEY = 'mocas_conversation_state';
    private const TTL_SECONDS = 900; // 15 minutes d'inactivité max

    /**
     * Récupère l'état actuel de la conversation.
     * Priorité : Session (plus fiable dans les tests Feature) → Cache.
     */
    public function getState(?User $user): array
    {
        $default = [
            'status'         => self::STATE_CONVERSATION,
            'action'         => null,
            'command_key'    => null,
            'data'           => [],
            'missing_fields' => [],
            'confirmation'   => null,
            'timestamp'      => time(),
        ];

        if (!$user) {
            return $default;
        }

        // 1. Session par user_id (persiste entre requêtes HTTP dans les tests Feature)
        $sessionData = Session::get($this->getSessionKey($user));
        if (is_array($sessionData) && isset($sessionData['status'])) {
            return array_merge($default, $sessionData);
        }

        // 2. Repli sur Cache indexé par user id
        $cached = Cache::get($this->getCacheKey($user));
        if (is_array($cached)) {
            return array_merge($default, $cached);
        }

        return $default;
    }

    /**
     * Enregistre un nouvel état dans Cache ET Session.
     */
    public function setState(?User $user, array $state): void
    {
        if (!$user) return;
        $state['timestamp'] = time();

        Cache::put($this->getCacheKey($user), $state, self::TTL_SECONDS);
        Session::put($this->getSessionKey($user), $state);
    }

    /**
     * Réinitialise l'état vers CONVERSATION pur.
     */
    public function clearState(?User $user): void
    {
        if (!$user) return;
        Cache::forget($this->getCacheKey($user));
        Session::forget($this->getSessionKey($user));
    }

    /**
     * Démarre une nouvelle commande en attente d'informations.
     */
    public function startCollecting(
        User $user,
        string $commandKey,
        string $action,
        array $initialData,
        array $missingFields
    ): void {
        $this->setState($user, [
            'status'         => self::STATE_COLLECTING_INFORMATION,
            'command_key'    => $commandKey,
            'action'         => $action,
            'data'           => $initialData,
            'missing_fields' => $missingFields,
            'confirmation'   => null,
        ]);
    }

    /**
     * Met à jour les données déjà collectées sans répéter les questions passées.
     */
    public function mergeData(User $user, array $newData, array $remainingMissing): void
    {
        $current = $this->getState($user);
        $mergedData = array_merge($current['data'] ?? [], $newData);

        $status = empty($remainingMissing) ? self::STATE_VALIDATING : self::STATE_COLLECTING_INFORMATION;

        $this->setState($user, [
            'status'         => $status,
            'command_key'    => $current['command_key'],
            'action'         => $current['action'],
            'data'           => $mergedData,
            'missing_fields' => $remainingMissing,
            'confirmation'   => null,
        ]);
    }

    /**
     * Place la commande en attente de confirmation explicite (MOT-CLÉ : CONFIRMER).
     */
    public function requireConfirmation(
        User $user,
        string $commandKey,
        string $action,
        array $data,
        string $promptDescription
    ): void {
        $this->setState($user, [
            'status'         => self::STATE_AWAITING_CONFIRMATION,
            'command_key'    => $commandKey,
            'action'         => $action,
            'data'           => $data,
            'missing_fields' => [],
            'confirmation'   => [
                'target'      => $promptDescription,
                'required_key'=> 'CONFIRMER',
                'created_at'  => time(),
            ],
        ]);
    }

    /**
     * Indique si une commande est activement en cours de collecte ou de confirmation.
     */
    public function hasActiveCommand(?User $user): bool
    {
        $state = $this->getState($user);
        return in_array($state['status'], [
            self::STATE_COLLECTING_INFORMATION,
            self::STATE_VALIDATING,
            self::STATE_AWAITING_CONFIRMATION,
        ]);
    }

    private function getCacheKey(User $user): string
    {
        return "mocas_conv_state_user_{$user->id}";
    }

    private function getSessionKey(User $user): string
    {
        return self::SESSION_KEY . '_user_' . $user->id;
    }
}

