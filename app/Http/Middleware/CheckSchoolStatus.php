<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSchoolStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // 1. Le Super-Admin est toujours exempté de tout blocage
        if ($user && $user->role === 'super_admin') {
            return $next($request);
        }

        // 2. Vérification du compte personnel
        if ($user && $user->status === 'blocked') {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Votre compte a été bloqué par la direction.');
        }

        // 3. Vérification de l'établissement
        if ($user && $user->school_id) {
            $school = \App\Models\School::find($user->school_id);
            if (!$school) {
                return $next($request);
            }

            // Suspension manuelle par le Super Admin
            if (!$school->is_active) {
                auth()->logout();
                return redirect()->route('login')->with('error', 'Votre établissement est temporairement suspendu. Contactez le support.');
            }

            // Vérification de l'échéancier financier (200 000 FCFA : 6 mois quart/moitié, 9 mois solde)
            $now = now();
            $d1 = $school->deadline_tranche_1 ? Carbon::parse($school->deadline_tranche_1) : null;
            $d2 = $school->deadline_tranche_2 ? Carbon::parse($school->deadline_tranche_2) : null;

            $annualFee = (float) ($school->annual_fee ?? 200000.00);
            $totalPaid = (float) ($school->total_paid ?? 0.00);
            $remaining = max(0, $annualFee - $totalPaid);
            $quartFee = 50000.00;

            $isTranche1Ok = $totalPaid >= $quartFee;
            $isSolded = $remaining <= 0;

            $isLateTranche1 = $d1 && !$isTranche1Ok && $now->isAfter($d1);
            $isLateTranche2 = $d2 && !$isSolded && $now->isAfter($d2);

            $isFinancialBlocked = $school->is_locked_payment || $isLateTranche1 || $isLateTranche2;

            // Déblocage de grâce temporaire accordé par le Super-Admin
            if ($school->manual_unlocked_until && Carbon::parse($school->manual_unlocked_until)->isAfter($now)) {
                $isFinancialBlocked = false;
            }

            // Si l'école est en retard financier, on autorise EXCLUSIVEMENT la page de paiement
            if ($isFinancialBlocked) {
                $currentRoute = $request->route() ? $request->route()->getName() : '';
                $allowedPaymentRoutes = [
                    'school.subscription.index',
                    'school.subscription.submit',
                    'logout',
                    'profile.edit',
                ];

                if (!in_array($currentRoute, $allowedPaymentRoutes)) {
                    // Les enseignants et le personnel sont informés
                    if ($user->role !== 'proviseur') {
                        auth()->logout();
                        return redirect()->route('login')->with('error', 'Accès suspendu : L\'échéance financière de votre établissement est arrivée à terme. Veuillez contacter votre Proviseur.');
                    }

                    // Le Proviseur est redirigé directement sur la page de règlement MTN MoMo
                    return redirect()->route('school.subscription.index')->with('error', 'Échéance dépassée : Veuillez régulariser la tranche due via MTN Mobile Money (679 543 584) pour débloquer l\'ensemble des accès.');
                }
            }
        }

        return $next($request);
    }
}
