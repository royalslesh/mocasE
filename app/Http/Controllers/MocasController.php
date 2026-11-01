<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Services\MocasAccessService;
use App\Services\MocasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class MocasController extends Controller
{
    public function __construct(
        private readonly MocasService $mocasService,
        private readonly MocasAccessService $mocasAccessService,
    ) {}

    /**
     * Traiter un message utilisateur et retourner la réponse MOCAS.
     * Accessible aux utilisateurs authentifiés et aux visiteurs publics.
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message'  => 'required|string|max:2000',
            'history'  => 'nullable|array|max:12',
            'history.*.role'    => 'required|in:user,model,assistant',
            'history.*.content' => 'required|string|max:1000',
        ]);

        $user   = Auth::user();
        $school = null;

        // Rate limiting : 20 requêtes/minute par IP, 100/heure par utilisateur
        $rateLimitKey = $user ? "mocas_user_{$user->id}" : "mocas_ip_{$request->ip()}";
        if (RateLimiter::tooManyAttempts($rateLimitKey, $user ? 20 : 10)) {
            return response()->json([
                'text'  => "Vous avez effectué trop de requêtes en peu de temps. Veuillez patienter quelques instants.",
                'mode'  => 'restricted',
                'error' => true,
            ], 429);
        }
        RateLimiter::hit($rateLimitKey, 60);

        // Résolution de l'établissement
        if ($user && $user->role !== 'super_admin') {
            $schoolId = $user->school_id ?? session('active_school_id');
            if ($schoolId) {
                $school = School::find($schoolId);
            }
        } elseif ($user && $user->role === 'super_admin') {
            $schoolId = session('active_school_id') ?? $user->school_id;
            if ($schoolId) {
                $school = School::find($schoolId);
            }
            if (!$school) {
                $school = School::first();
            }
        }

        // Résolution du mode d'accès
        $access = $this->mocasAccessService->resolveAccess($user, $school);
        $mode   = $access['mode'];

        // Vérifier limite de requêtes de l'établissement
        if ($school && in_array($mode, ['trial', 'active'])) {
            if ($this->mocasAccessService->hasReachedLimit($school)) {
                return response()->json([
                    'text'  => "L'établissement a atteint sa limite mensuelle de requêtes MOCAS. Contactez l'administrateur de la plateforme pour renouveler l'accès.",
                    'mode'  => 'restricted',
                    'error' => false,
                ]);
            }
        }

        // Traitement du message
        $result = $this->mocasService->chat(
            userMessage:        $request->string('message')->trim()->toString(),
            user:               $user,
            school:             $school,
            mocasMode:          $mode,
            conversationHistory: $request->input('history', []),
        );

        // Incrémenter le compteur si traitement avancé réussi
        if ($school && !$result['error'] && in_array($mode, ['trial', 'active'])) {
            $this->mocasAccessService->incrementQueryCount($school);
        }

        $jsonResponse = [
            'text'        => $result['text'],
            'mode'        => $mode,
            'used_tool'   => $result['used_tool'],
            'tokens_used' => $result['tokens_used'],
            'actions'     => $result['actions'] ?? [],
            'error'       => $result['error'],
        ];

        // Propager le pending_action si l'agent en a détecté un
        if (!empty($result['pending_action'])) {
            $jsonResponse['pending_action'] = $result['pending_action'];
        }

        return response()->json($jsonResponse);
    }

    /**
     * Obtenir l'état d'accès MOCAS de l'utilisateur courant.
     */
    public function status(Request $request): JsonResponse
    {
        $user   = Auth::user();
        $school = null;

        if ($user && $user->school_id) {
            $school = School::find($user->school_id);
        }

        $access = $this->mocasAccessService->resolveAccess($user, $school);

        return response()->json($access);
    }

    /**
     * [SuperAdmin] Activer l'essai gratuit MOCAS pour un établissement.
     */
    public function startTrial(Request $request, School $school): JsonResponse
    {
        if (!Auth::user() || Auth::user()->role !== 'super_admin') {
            return response()->json(['error' => 'Non autorisé.'], 403);
        }

        $this->mocasAccessService->startTrial($school, Auth::user());

        return response()->json([
            'success' => true,
            'message' => "Essai gratuit MOCAS activé pour {$school->name}. Expiration dans 1 mois.",
            'mode'    => 'trial',
        ]);
    }

    /**
     * [SuperAdmin] Activer l'accès payant MOCAS pour un établissement.
     */
    public function activatePaid(Request $request, School $school): JsonResponse
    {
        if (!Auth::user() || Auth::user()->role !== 'super_admin') {
            return response()->json(['error' => 'Non autorisé.'], 403);
        }

        $request->validate([
            'months' => 'required|integer|min:1|max:24',
        ]);

        $expiresAt = now()->addMonths((int) $request->input('months'));
        $this->mocasAccessService->activatePaid($school, Auth::user(), $expiresAt);

        return response()->json([
            'success'    => true,
            'message'    => "Accès MOCAS avancé activé pour {$school->name} jusqu'au " . $expiresAt->format('d/m/Y') . '.',
            'mode'       => 'active',
            'expires_at' => $expiresAt->toISOString(),
        ]);
    }

    /**
     * [SuperAdmin] Révoquer l'accès avancé MOCAS d'un établissement.
     */
    public function restrict(Request $request, School $school): JsonResponse
    {
        if (!Auth::user() || Auth::user()->role !== 'super_admin') {
            return response()->json(['error' => 'Non autorisé.'], 403);
        }

        $this->mocasAccessService->restrict($school);

        return response()->json([
            'success' => true,
            'message' => "Accès MOCAS restreint pour {$school->name}.",
        ]);
    }
}
