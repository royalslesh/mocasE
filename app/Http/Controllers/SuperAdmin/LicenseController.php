<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LicenseController extends Controller
{
    /**
     * Tableau de bord global des licences — Super Admin uniquement
     */
    public function index()
    {
        $schools = School::with('proviseur:id,name')
            ->get()
            ->map(function (School $school) {
                $now = now();
                $annualFee  = (float) ($school->annual_fee  ?? 200000);
                $totalPaid  = (float) ($school->total_paid  ?? 0);
                $remaining  = max(0, $annualFee - $totalPaid);
                $quartFee   = $annualFee * 0.25;

                $d1 = $school->deadline_tranche_1 ? Carbon::parse($school->deadline_tranche_1) : null;
                $d2 = $school->deadline_tranche_2 ? Carbon::parse($school->deadline_tranche_2) : null;

                $isSolded   = $remaining <= 0;
                $isTranche1 = $totalPaid >= $quartFee;
                $isLate     = (!$isTranche1 && $d1 && $now->isAfter($d1))
                           || (!$isSolded  && $d2 && $now->isAfter($d2));
                $isLocked   = $school->is_locked_payment || $isLate;

                // Délai de grâce accordé manuellement
                $isGrace = false;
                if ($school->manual_unlocked_until && Carbon::parse($school->manual_unlocked_until)->isAfter($now)) {
                    $isGrace   = true;
                    $isLocked  = false;
                }

                return [
                    'id'                   => $school->id,
                    'name'                 => $school->name,
                    'city'                 => $school->city,
                    'proviseur_name'       => optional($school->proviseur)->name,
                    'annual_fee'           => $annualFee,
                    'total_paid'           => $totalPaid,
                    'remaining'            => $remaining,
                    'deadline_tranche_1'   => $school->deadline_tranche_1,
                    'deadline_tranche_2'   => $school->deadline_tranche_2,
                    'manual_unlocked_until'=> $school->manual_unlocked_until,
                    'is_solded'            => $isSolded,
                    'is_late'              => $isLate,
                    'is_locked'            => $isLocked,
                    'is_grace'             => $isGrace,
                ];
            });

        $stats = [
            'total_paid'      => $schools->sum('total_paid'),
            'total_remaining' => $schools->sum('remaining'),
            'count_total'     => $schools->count(),
            'count_solded'    => $schools->where('is_solded', true)->count(),
            'count_late'      => $schools->where('is_late', true)->count(),
            'count_locked'    => $schools->where('is_locked', true)->count(),
        ];

        return Inertia::render('SuperAdmin/Licenses/Index', [
            'schools' => $schools->values(),
            'stats'   => $stats,
        ]);
    }

    /**
     * Actions sur une licence : approve, grace, lock, unlock, set_fee
     */
    public function action(Request $request, School $school)
    {
        $validated = $request->validate([
            'action'          => 'required|in:approve,grace,lock,unlock,set_fee',
            'amount_approved' => 'required_if:action,approve|nullable|numeric|min:1000|max:500000',
            'grace_until'     => 'required_if:action,grace|nullable|date|after:today',
            'annual_fee'      => 'required_if:action,set_fee|nullable|numeric|min:10000',
            'note'            => 'nullable|string|max:500',
        ]);

        switch ($validated['action']) {

            // ── Valider un versement manuellement ──────────────────────────
            case 'approve':
                $amount = (float) $validated['amount_approved'];
                $school->total_paid = min(
                    $school->annual_fee ?? 200000,
                    ((float) $school->total_paid) + $amount
                );
                // Si entièrement soldé, déverrouiller
                if ($school->total_paid >= ($school->annual_fee ?? 200000)) {
                    $school->is_locked_payment    = false;
                    $school->manual_unlocked_until = null;
                }
                $school->save();

                // Enregistrement dans school_payments
                SchoolPayment::create([
                    'school_id'      => $school->id,
                    'submitted_by'   => auth()->id(),
                    'amount'         => $amount,
                    'tranche'        => 'admin_manual',
                    'payment_method' => 'admin_validation',
                    'transaction_id' => 'ADM-' . strtoupper(uniqid()),
                    'status'         => 'approved',
                    'approved_at'    => now(),
                    'admin_notes'    => $validated['note'] ?? 'Validation manuelle Super Admin',
                ]);
                break;

            // ── Accorder un délai de grâce ─────────────────────────────────
            case 'grace':
                $school->manual_unlocked_until = $validated['grace_until'];
                $school->is_locked_payment     = false;
                $school->save();
                break;

            // ── Suspension manuelle immédiate ──────────────────────────────
            case 'lock':
                $school->is_locked_payment     = true;
                $school->manual_unlocked_until = null;
                $school->save();
                break;

            // ── Déblocage manuel sans délai précis ─────────────────────────
            case 'unlock':
                $school->is_locked_payment     = false;
                $school->manual_unlocked_until = Carbon::now()->addDays(30)->toDateString();
                $school->save();
                break;

            // ── Modifier le tarif annuel ───────────────────────────────────
            case 'set_fee':
                $school->annual_fee = (float) $validated['annual_fee'];
                $school->save();
                break;
        }

        return redirect()->back()->with('success', 'Action effectuée avec succès.');
    }
}
