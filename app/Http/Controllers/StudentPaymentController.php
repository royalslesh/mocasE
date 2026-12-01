<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\School;
use App\Models\SchoolFeeConfig;
use App\Models\StudentPayment;
use App\Services\AuditLogger;
use App\Services\DocumentExcelExporter;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentPaymentController extends Controller
{
    /**
     * Détermine le school_id actif selon le rôle
     */
    private function getSchoolId(): int
    {
        $user = Auth::user();
        if ($user->role === 'super_admin' && session('active_school_id')) {
            return (int) session('active_school_id');
        }
        return (int) $user->school_id;
    }

    /**
     * Page guichet de caisse (Comptable / Proviseur / Vice-Principal)
     */
    public function index(Request $request)
    {
        $schoolId = $this->getSchoolId();
        $school   = School::find($schoolId);
        $user     = Auth::user();

        // Paiements du jour
        $today = now()->toDateString();
        $todayPayments = StudentPayment::where('school_id', $schoolId)
            ->whereDate('payment_date', $today)
            ->with(['eleve', 'classe', 'user'])
            ->orderByDesc('payment_date')
            ->get()
            ->map(fn($p) => [
                'id'                 => $p->id,
                'receipt_number'     => $p->receipt_number,
                'eleve_id'           => $p->eleve_id,
                'eleve_nom'          => $p->eleve ? ($p->eleve->nom . ' ' . $p->eleve->prenom) : 'Inconnu',
                'eleve_matricule'    => $p->eleve?->MATRICULE,
                'classe_nom'         => $p->classe?->nom,
                'rubrique'           => $p->rubrique,
                'montant'            => $p->montant,
                'mode_paiement'      => $p->mode_paiement,
                'reference_paiement' => $p->reference_paiement,
                'observations'       => $p->observations,
                'payment_date'       => $p->payment_date?->format('H:i'),
                'payment_datetime'   => $p->payment_date?->format('Y-m-d\TH:i'),
                'somme_deja_versee'  => $p->somme_deja_versee,
                'somme_restante'     => $p->somme_restante,
                'total_exigible'     => $p->total_exigible,
                'encaisse_par'       => $p->user?->name,
            ]);

        // Total du jour
        $totalJour = StudentPayment::where('school_id', $schoolId)
            ->whereDate('payment_date', $today)
            ->sum('montant');

        return Inertia::render('Comptable/Caisse/Index', [
            'school'         => $school ? [
                'name'          => $school->name,
                'academic_year' => $school->academic_year ?? '2025/2026',
            ] : null,
            'today_payments' => $todayPayments,
            'total_jour'     => (int) $totalJour,
            'userRole'       => $user->role,
            'userName'       => $user->name,
        ]);
    }

    /**
     * Recherche d'élèves pour le guichet (AJAX)
     */
    public function searchStudents(Request $request)
    {
        $schoolId = $this->getSchoolId();
        $q = trim($request->query('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $eleves = Eleve::whereHas('classe', fn($qc) => $qc->where('school_id', $schoolId))
            ->where(function ($query) use ($q) {
                $query->where('nom', 'LIKE', "%{$q}%")
                    ->orWhere('prenom', 'LIKE', "%{$q}%")
                    ->orWhere('MATRICULE', 'LIKE', "%{$q}%");
            })
            ->with('classe')
            ->limit(12)
            ->get()
            ->map(function ($eleve) use ($schoolId) {
                $feeConfig = SchoolFeeConfig::where('school_id', $schoolId)
                    ->where('classe_id', $eleve->classe_id)
                    ->first();

                $totalExigible = $feeConfig ? (int) $feeConfig->total_exigible : 0;

                return [
                    'id'               => $eleve->id,
                    'nom'              => $eleve->nom,
                    'prenom'           => $eleve->prenom,
                    'MATRICULE'        => $eleve->MATRICULE,
                    'classe_id'        => $eleve->classe_id,
                    'classe_nom'       => $eleve->classe?->nom,
                    'financial_status' => $eleve->financial_status ?? 'non_inscrit',
                    'total_paye'       => (int) $eleve->total_paye,
                    'reste_a_payer'    => (int) $eleve->reste_a_payer,
                    'total_exigible'   => $totalExigible,
                    'fee_config'       => $feeConfig ? [
                        'frais_inscription'  => $feeConfig->frais_inscription,
                        'frais_scolarite_t1' => $feeConfig->frais_scolarite_t1,
                        'frais_scolarite_t2' => $feeConfig->frais_scolarite_t2,
                        'frais_scolarite_t3' => $feeConfig->frais_scolarite_t3,
                        'frais_apee'         => $feeConfig->frais_apee,
                        'frais_annexes'      => $feeConfig->frais_annexes,
                        'total_exigible'     => $feeConfig->total_exigible,
                    ] : null,
                ];
            });

        return response()->json($eleves);
    }

    /**
     * Encaissement : crée le paiement, trace l'action et met à jour l'élève
     */
    public function store(Request $request)
    {
        $schoolId = $this->getSchoolId();
        $user     = Auth::user();

        // Contrôle de non-répudiation et de rôle
        if (!in_array($user->role, ['proviseur', 'vice_principal', 'comptable', 'super_admin'])) {
            AuditLogger::logSecurityAlert('paiement.creation', 'Rôle non autorisé : ' . $user->role);
            abort(403, 'Action non autorisée. Votre profil n\'est pas habilité pour les encaissements.');
        }

        $validated = $request->validate([
            'eleve_id'           => 'required|exists:eleves,id',
            'rubrique'           => 'required|string|max:100',
            'montant'            => 'required|integer|min:1',
            'mode_paiement'      => 'required|string|in:especes,mtn_momo,orange_money,bordereau',
            'reference_paiement' => 'nullable|string|max:100',
            'observations'       => 'nullable|string|max:500',
            'payment_date'       => 'nullable|date',
        ]);

        $eleve = Eleve::findOrFail($validated['eleve_id']);

        // Vérifier que l'élève appartient à l'école
        $classeIds = Classe::where('school_id', $schoolId)->pluck('id');
        if (!$classeIds->contains($eleve->classe_id)) {
            AuditLogger::logSecurityAlert('paiement.creation', "Élève ID {$eleve->id} non rattaché à l'école {$schoolId}");
            return back()->withErrors(['eleve_id' => 'Élève non trouvé dans cet établissement.']);
        }

        $feeConfig = SchoolFeeConfig::where('school_id', $schoolId)
            ->where('classe_id', $eleve->classe_id)
            ->first();

        $totalExigible   = $feeConfig ? (int) $feeConfig->total_exigible : 0;
        $sommeDejaPaye   = (int) $eleve->total_paye;
        $montant         = (int) $validated['montant'];
        $sommeDejaPayee  = $sommeDejaPaye;
        $newTotalPaye    = $sommeDejaPaye + $montant;
        $sommeRestante   = max(0, $totalExigible - $newTotalPaye);

        $paymentId = null;
        $receiptNumber = null;

        DB::transaction(function () use (
            $validated, $eleve, $schoolId, $user,
            $sommeDejaPayee, $montant, $newTotalPaye, $sommeRestante, $totalExigible, $feeConfig,
            &$paymentId, &$receiptNumber
        ) {
            $receiptNumber = StudentPayment::generateReceiptNumber($schoolId);

            $payment = StudentPayment::create([
                'receipt_number'     => $receiptNumber,
                'school_id'          => $schoolId,
                'eleve_id'           => $eleve->id,
                'classe_id'          => $eleve->classe_id,
                'user_id'            => $user->id,
                'rubrique'           => $validated['rubrique'],
                'montant'            => $montant,
                'somme_deja_versee'  => $sommeDejaPayee,
                'somme_restante'     => $sommeRestante,
                'total_exigible'     => $totalExigible,
                'mode_paiement'      => $validated['mode_paiement'],
                'reference_paiement' => $validated['reference_paiement'] ?? null,
                'observations'       => $validated['observations'] ?? null,
                'payment_date'       => $validated['payment_date'] ?? now(),
            ]);

            $paymentId = $payment->id;

            // Recalculer le statut financier de l'élève
            $eleve->total_paye = $newTotalPaye;
            $eleve->reste_a_payer = $sommeRestante;

            $seuilInscription = $feeConfig
                ? ((int) $feeConfig->frais_inscription + (int) $feeConfig->frais_scolarite_t1)
                : 0;

            if ($newTotalPaye <= 0) {
                $eleve->financial_status = 'non_inscrit';
            } elseif ($totalExigible > 0 && $newTotalPaye >= $totalExigible) {
                $eleve->financial_status = 'solde';
            } elseif ($seuilInscription > 0 && $newTotalPaye >= $seuilInscription) {
                $eleve->financial_status = 'inscrit';
            } else {
                $eleve->financial_status = 'partiel';
            }

            $eleve->save();

            // Journalisation stricte d'audit
            AuditLogger::log(
                action: 'paiement_cree',
                category: 'finance',
                description: "Encaissement de " . number_format($montant, 0, ',', ' ') . " FCFA ({$validated['rubrique']}) pour l'élève {$eleve->nom} {$eleve->prenom} [{$eleve->MATRICULE}] - Reçu {$receiptNumber}",
                targetLabel: "Reçu {$receiptNumber}",
                targetType: 'StudentPayment',
                targetId: $payment->id,
                oldValues: null,
                newValues: [
                    'receipt_number' => $receiptNumber,
                    'montant'        => $montant,
                    'rubrique'       => $validated['rubrique'],
                    'mode'           => $validated['mode_paiement'],
                    'nouveau_total'  => $newTotalPaye,
                    'nouveau_reste'  => $sommeRestante,
                    'nouveau_statut' => $eleve->financial_status,
                ],
                schoolId: $schoolId
            );
        });

        // Redirection avec identifiant du reçu pour auto-impression immédiate
        return redirect()->route('caisse.index')
            ->with('success', "Encaissement validé avec succès. Reçu {$receiptNumber}.")
            ->with('auto_print_receipt_id', $paymentId);
    }

    /**
     * Rectification d'un paiement existant (Comptable / Proviseur / Vice-Principal)
     * Traçabilité complète des modifications antérieures et recalcul immédiat
     */
    public function updatePayment(Request $request, int $id)
    {
        $schoolId = $this->getSchoolId();
        $user     = Auth::user();

        if (!in_array($user->role, ['proviseur', 'vice_principal', 'comptable', 'super_admin'])) {
            AuditLogger::logSecurityAlert('paiement.rectification', 'Rôle non autorisé : ' . $user->role);
            abort(403, 'Action non autorisée. Votre profil n\'est pas habilité pour la rectification.');
        }

        $payment = StudentPayment::where('school_id', $schoolId)->findOrFail($id);
        $eleve   = Eleve::findOrFail($payment->eleve_id);

        $validated = $request->validate([
            'montant'             => 'required|integer|min:1',
            'rubrique'            => 'required|string|max:100',
            'mode_paiement'       => 'required|string|in:especes,mtn_momo,orange_money,bordereau',
            'reference_paiement'  => 'nullable|string|max:100',
            'observations'        => 'nullable|string|max:500',
            'motif_rectification' => 'required|string|min:5|max:500',
        ]);

        $oldSnapshot = [
            'montant'            => $payment->montant,
            'rubrique'           => $payment->rubrique,
            'mode_paiement'      => $payment->mode_paiement,
            'reference_paiement' => $payment->reference_paiement,
            'observations'       => $payment->observations,
        ];

        DB::transaction(function () use ($payment, $eleve, $validated, $oldSnapshot, $schoolId) {
            $payment->update([
                'montant'            => $validated['montant'],
                'rubrique'           => $validated['rubrique'],
                'mode_paiement'      => $validated['mode_paiement'],
                'reference_paiement' => $validated['reference_paiement'] ?? null,
                'observations'       => ($payment->observations ? $payment->observations . "\n" : "") .
                    "[Rectifié par " . Auth::user()->name . " le " . date('d/m/Y H:i') . "] Motif: " . $validated['motif_rectification'],
            ]);

            // Recalcul strict et complet du statut financier de l'élève
            $eleve->refreshFinancialStatus();

            // Journalisation de l'audit
            AuditLogger::log(
                action: 'paiement_rectifie',
                category: 'finance',
                description: "Rectification du reçu {$payment->receipt_number} ({$eleve->nom} {$eleve->prenom}) : Montant passé de " . number_format($oldSnapshot['montant'], 0, ',', ' ') . " à " . number_format($validated['montant'], 0, ',', ' ') . " FCFA. Motif: {$validated['motif_rectification']}",
                targetLabel: "Reçu {$payment->receipt_number}",
                targetType: 'StudentPayment',
                targetId: $payment->id,
                oldValues: $oldSnapshot,
                newValues: [
                    'montant'             => $validated['montant'],
                    'rubrique'            => $validated['rubrique'],
                    'mode_paiement'       => $validated['mode_paiement'],
                    'reference_paiement'  => $validated['reference_paiement'] ?? null,
                    'motif_rectification' => $validated['motif_rectification'],
                ],
                schoolId: $schoolId
            );
        });

        return back()->with('success', "Paiement {$payment->receipt_number} rectifié avec succès. Données recalculées.");
    }

    /**
     * Affiche / imprime le reçu officiel (vue Blade A5)
     */
    public function printReceipt(int $id)
    {
        $user     = Auth::user();
        $schoolId = $this->getSchoolId();

        $payment = StudentPayment::with(['eleve', 'classe', 'school', 'user'])
            ->where('school_id', $schoolId)
            ->findOrFail($id);

        $school  = School::find($schoolId);

        return view('exports.receipt', [
            'payment'  => $payment,
            'school'   => $school,
            'caissier' => $user->name,
        ]);
    }

    /**
     * État financier des élèves : filtrage complet (tous, non_acquitte, avance, solde)
     */
    public function etatFinancier(Request $request)
    {
        $schoolId = $this->getSchoolId();
        $school   = School::find($schoolId);
        $user     = Auth::user();

        $classeId = $request->query('classe_id');
        $statut   = $request->query('statut', 'tous'); // tous | non_acquitte | avance | solde

        $classes = Classe::where('school_id', $schoolId)->orderBy('nom')->get(['id', 'nom', 'section']);

        $query = Eleve::whereHas('classe', fn($q) => $q->where('school_id', $schoolId))
            ->with(['classe']);

        if ($classeId) {
            $query->where('classe_id', $classeId);
        }

        // Filtres par statut financier
        if ($statut === 'non_acquitte') {
            $query->where(function ($q) {
                $q->where('total_paye', 0)
                  ->orWhereNull('total_paye')
                  ->orWhere('financial_status', 'non_inscrit');
            });
        } elseif ($statut === 'avance') {
            $query->where('total_paye', '>', 0)
                  ->where('reste_a_payer', '>', 0);
        } elseif ($statut === 'solde') {
            $query->where('total_paye', '>', 0)
                  ->where('reste_a_payer', 0);
        }

        $eleves = $query->orderBy('nom')->get()->map(function ($e) use ($schoolId) {
            $feeConfig = SchoolFeeConfig::where('school_id', $schoolId)
                ->where('classe_id', $e->classe_id)
                ->first();

            $totalExigible = $feeConfig ? (int) $feeConfig->total_exigible : 0;
            $totalPaye     = (int) $e->total_paye;
            $reste         = max(0, $totalExigible - $totalPaye);

            return [
                'id'               => $e->id,
                'matricule'        => $e->MATRICULE,
                'nom'              => $e->nom,
                'prenom'           => $e->prenom,
                'classe'           => $e->classe?->nom ?? '—',
                'classe_id'        => $e->classe_id,
                'total_exigible'   => $totalExigible,
                'total_paye'       => $totalPaye,
                'reste_a_payer'    => $reste,
                'financial_status' => $e->financial_status ?? 'non_inscrit',
            ];
        });

        // Totaux pour la vue
        $totalAttendu  = $eleves->sum('total_exigible');
        $totalRecouvre = $eleves->sum('total_paye');
        $resteTotal    = $eleves->sum('reste_a_payer');
        $tauxGlobal    = $totalAttendu > 0 ? round(($totalRecouvre / $totalAttendu) * 100, 1) : 0;

        return Inertia::render('Comptable/EtatFinancier/Index', [
            'school'         => $school,
            'classes'        => $classes,
            'eleves'         => $eleves,
            'filters'        => [
                'classe_id' => $classeId,
                'statut'    => $statut,
            ],
            'kpis'           => [
                'total_attendu'  => $totalAttendu,
                'total_recouvre' => $totalRecouvre,
                'reste_total'    => $resteTotal,
                'taux_global'    => $tauxGlobal,
                'nb_eleves'      => $eleves->count(),
            ],
            'userRole'       => $user->role,
        ]);
    }

    /**
     * Impression officielle de l'état financier avec signature physique de l'économe
     */
    public function printEtatFinancier(Request $request)
    {
        $schoolId = $this->getSchoolId();
        $school   = School::find($schoolId);
        $user     = Auth::user();

        $classeId = $request->query('classe_id');
        $statut   = $request->query('statut', 'tous');

        $query = Eleve::whereHas('classe', fn($q) => $q->where('school_id', $schoolId))
            ->with(['classe']);

        if ($classeId) {
            $query->where('classe_id', $classeId);
        }

        if ($statut === 'non_acquitte') {
            $query->where(function ($q) {
                $q->where('total_paye', 0)->orWhereNull('total_paye')->orWhere('financial_status', 'non_inscrit');
            });
        } elseif ($statut === 'avance') {
            $query->where('total_paye', '>', 0)->where('reste_a_payer', '>', 0);
        } elseif ($statut === 'solde') {
            $query->where('total_paye', '>', 0)->where('reste_a_payer', 0);
        }

        $eleves = $query->orderBy('nom')->get()->map(function ($e) use ($schoolId) {
            $feeConfig = SchoolFeeConfig::where('school_id', $schoolId)->where('classe_id', $e->classe_id)->first();
            $totalExigible = $feeConfig ? (int) $feeConfig->total_exigible : 0;
            $totalPaye = (int) $e->total_paye;
            return (object) [
                'matricule'      => $e->MATRICULE,
                'nom'            => $e->nom,
                'prenom'         => $e->prenom,
                'classe'         => $e->classe?->nom ?? '—',
                'total_exigible' => $totalExigible,
                'total_paye'     => $totalPaye,
                'reste_a_payer'  => max(0, $totalExigible - $totalPaye),
                'statut'         => $e->financial_status ?? 'non_inscrit',
            ];
        });

        $classe = $classeId ? Classe::find($classeId) : null;

        if ($request->query('format') === 'excel' || $request->routeIs('finances.etat_financier.excel')) {
            $sheets = DocumentExcelExporter::buildEtatFinancierSheets($school, $eleves, $classe, $statut);
            return app(ExcelExportService::class)->download('etat_financier_' . date('Y-m-d') . '.xlsx', $sheets);
        }

        return view('exports.etat-financier', [
            'school'   => $school,
            'eleves'   => $eleves,
            'classe'   => $classe,
            'statut'   => $statut,
            'caissier' => $user->name,
        ]);
    }
}
