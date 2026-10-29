<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SubscriptionPaymentController extends Controller
{
    private function getSchool(): School
    {
        $user = Auth::user();
        $schoolId = ($user->role === 'super_admin' && session('active_school_id'))
            ? session('active_school_id')
            : $user->school_id;

        $school = School::findOrFail($schoolId);

        // Initialisation automatique des dates d'échéances si non définies
        if (!$school->registered_at) {
            $school->registered_at = $school->created_at ? $school->created_at->toDateString() : now()->toDateString();
            $school->deadline_tranche_1 = Carbon::parse($school->registered_at)->addMonths(6)->toDateString();
            $school->deadline_tranche_2 = Carbon::parse($school->deadline_tranche_1)->addMonths(3)->toDateString();
            $school->annual_fee = 200000.00;
            $school->save();
        }

        return $school;
    }

    /**
     * Page d'abonnement & règlement pour le Proviseur / Fondateur
     */
    public function index()
    {
        $school = $this->getSchool();
        $user = Auth::user();

        $payments = SchoolPayment::where('school_id', $school->id)
            ->with('submitter:id,name')
            ->latest()
            ->get();

        $now = now();
        $d1 = Carbon::parse($school->deadline_tranche_1);
        $d2 = Carbon::parse($school->deadline_tranche_2);

        // Calcul du statut de licence
        $annualFee = (float) ($school->annual_fee ?? 200000.00);
        $totalPaid = (float) ($school->total_paid ?? 0.00);
        $remaining = max(0, $annualFee - $totalPaid);

        $quartFee = 50000.00;
        $isSolded = $remaining <= 0;
        $isTranche1Ok = $totalPaid >= $quartFee;

        // Détection de retard
        $isLateTranche1 = !$isTranche1Ok && $now->isAfter($d1);
        $isLateTranche2 = !$isSolded && $now->isAfter($d2);

        $isLocked = $school->is_locked_payment || ($isLateTranche1 || $isLateTranche2);

        // Exception si déblocage manuel de grâce actif
        if ($school->manual_unlocked_until && Carbon::parse($school->manual_unlocked_until)->isAfter($now)) {
            $isLocked = false;
        }

        return Inertia::render('Proviseur/Subscription/Index', [
            'school' => [
                'id'                   => $school->id,
                'name'                 => $school->name,
                'annual_fee'           => $annualFee,
                'total_paid'           => $totalPaid,
                'remaining'            => $remaining,
                'registered_at'        => $school->registered_at,
                'deadline_tranche_1'   => $school->deadline_tranche_1,
                'deadline_tranche_2'   => $school->deadline_tranche_2,
                'is_locked'            => $isLocked,
                'is_solded'            => $isSolded,
                'is_tranche_1_ok'      => $isTranche1Ok,
                'days_left_tranche_1'  => max(0, $now->diffInDays($d1, false)),
                'days_left_tranche_2'  => max(0, $now->diffInDays($d2, false)),
            ],
            'payments'      => $payments,
            'officialMtn'   => '679 543 584',
            'officialName'  => 'MOCAS ÉDUCATION TECH',
            'userRole'      => $user->role,
        ]);
    }

    /**
     * Déclaration d'un versement MTN MoMo par le Proviseur
     * Blindage strict : unicité du code de transaction (anti-fraude & anti-vol)
     */
    public function submitPayment(Request $request)
    {
        $school = $this->getSchool();
        $user = Auth::user();

        $validated = $request->validate([
            'amount'         => 'required|numeric|min:10000|max:200000',
            'tranche'        => 'required|string|in:tranche_1_quart,tranche_1_moitie,tranche_2_solde,totalite',
            'phone_number'   => 'required|string|max:25',
            'transaction_id' => [
                'required',
                'string',
                'min:5',
                'max:100',
                'unique:school_payments,transaction_id', // Interdit formellement de réutiliser le même ID MTN
            ],
            'proof'          => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:4096',
        ], [
            'transaction_id.unique' => 'Cet identifiant de transaction MTN a déjà été enregistré pour un autre règlement.',
            'transaction_id.min'    => 'L\'identifiant de transaction MTN est invalide ou trop court.',
        ]);

        $cleanTxId = strtoupper(trim(preg_replace('/[^A-Za-z0-9]/', '', $validated['transaction_id'])));

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('payment_proofs', 'public');
        }

        SchoolPayment::create([
            'school_id'      => $school->id,
            'submitted_by'   => $user->id,
            'amount'         => $validated['amount'],
            'tranche'        => $validated['tranche'],
            'payment_method' => 'mtn_momo',
            'phone_number'   => $validated['phone_number'],
            'transaction_id' => $cleanTxId,
            'proof_path'     => $proofPath,
            'status'         => 'pending',
        ]);

        return redirect()->back()->with('success', 'Votre déclaration de paiement MTN a été enregistrée en toute sécurité. Elle sera créditée dès vérification de la réception.');
    }
}
