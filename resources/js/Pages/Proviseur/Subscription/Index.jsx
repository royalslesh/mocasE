import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

export default function SubscriptionIndex({ auth, school, payments = [], officialMtn, officialName }) {
    const [selectedAmount, setSelectedAmount] = useState('50000');
    const [selectedTranche, setSelectedTranche] = useState('tranche_1_quart');
    const [senderPhone, setSenderPhone] = useState('');
    const [transactionId, setTransactionId] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const handleSelectOption = (amount, tranche) => {
        setSelectedAmount(amount);
        setSelectedTranche(tranche);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        setSubmitting(true);

        router.post(route('school.subscription.submit'), {
            amount: selectedAmount,
            tranche: selectedTranche,
            phone_number: senderPhone,
            transaction_id: transactionId,
        }, {
            onFinish: () => setSubmitting(false),
            onSuccess: () => {
                setSenderPhone('');
                setTransactionId('');
            }
        });
    };

    const formatFcfa = (val) => new Intl.NumberFormat('fr-FR').format(val) + ' FCFA';

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-[0.2em] mb-1" style={{ color: 'var(--primary-color)' }}>
                            Direction Générale &amp; Gestion Financière
                        </p>
                        <h2 className="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white leading-tight tracking-tight">
                            Licence Annuelle &amp; Paiement MTN MoMo
                        </h2>
                    </div>

                    <div className="flex items-center gap-2">
                        <span className={`px-4 py-2 rounded-2xl text-xs font-black uppercase tracking-wider flex items-center gap-2 border ${
                            school.is_solded
                                ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 border-emerald-500/30'
                                : school.is_locked
                                ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 border-rose-500/30'
                                : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 border-amber-500/30'
                        }`}>
                            <span className={`w-2 h-2 rounded-full ${school.is_solded ? 'bg-emerald-500' : school.is_locked ? 'bg-rose-500' : 'bg-amber-500'}`} />
                            {school.is_solded ? 'Licence Soldée' : school.is_locked ? 'Échéance Dépassée' : 'Accès Actif (En cours)'}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title="Abonnement & Licence MOCAS" />

            <div className="max-w-7xl mx-auto py-8 sm:py-12 px-4 sm:px-6 lg:px-8 space-y-8">

                {/* ── ALERTE D'ÉCHÉANCE ET STATUT ───────────────────────────────── */}
                <div className="p-6 rounded-[2rem] bg-white dark:bg-[var(--dark-bg)] border border-gray-100 dark:border-white/5 shadow-sm">
                    <div className="grid grid-cols-1 md:grid-cols-4 gap-6 text-center md:text-left divide-y md:divide-y-0 md:divide-x divide-gray-100 dark:divide-white/5">
                        <div className="space-y-1">
                            <span className="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Tarif Annuel Homologué</span>
                            <span className="text-2xl font-black text-gray-900 dark:text-white">{formatFcfa(school.annual_fee)}</span>
                            <span className="text-xs text-gray-400 block">Accès illimité sans aucune restriction</span>
                        </div>

                        <div className="md:pl-6 space-y-1 pt-4 md:pt-0">
                            <span className="text-[10px] font-black uppercase tracking-widest text-emerald-600 block">Déjà Versé</span>
                            <span className="text-2xl font-black text-emerald-600">{formatFcfa(school.total_paid)}</span>
                            <span className="text-xs text-emerald-700/80 dark:text-emerald-400 block font-bold">
                                {school.is_tranche_1_ok ? '✓ 1ère tranche validée' : 'En attente 1ère tranche'}
                            </span>
                        </div>

                        <div className="md:pl-6 space-y-1 pt-4 md:pt-0">
                            <span className="text-[10px] font-black uppercase tracking-widest text-rose-600 block">Reste à Payer</span>
                            <span className="text-2xl font-black text-rose-600">{formatFcfa(school.remaining)}</span>
                            <span className="text-xs text-gray-400 block">Solde dû au plus tard à 9 mois</span>
                        </div>

                        <div className="md:pl-6 space-y-1 pt-4 md:pt-0">
                            <span className="text-[10px] font-black uppercase tracking-widest text-sky-500 block">Dates Limites Réglementaires</span>
                            <div className="text-xs font-bold text-gray-700 dark:text-gray-300 space-y-0.5">
                                <p>• 1ère tranche : <strong className="text-gray-900 dark:text-white">{school.deadline_tranche_1}</strong></p>
                                <p>• Solde final : <strong className="text-gray-900 dark:text-white">{school.deadline_tranche_2}</strong></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">

                    {/* ── COLONNE GAUCHE : FORMULAIRE DE RÈGLEMENT MTN ───────────── */}
                    <div className="lg:col-span-7 space-y-6">
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 p-6 sm:p-8 shadow-xl space-y-6">
                            <div className="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-white/5">
                                <div className="w-12 h-12 rounded-2xl bg-amber-400 text-black flex items-center justify-center font-black text-lg shadow-md">
                                    MoMo
                                </div>
                                <div>
                                    <h3 className="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">Règlement via MTN Mobile Money</h3>
                                    <p className="text-xs text-gray-400">Paiement flexible en 1, 2 ou 4 versements</p>
                                </div>
                            </div>

                            {/* ÉTAPE 1 : CHOIX DU MONTANT DE LA TRANCHE */}
                            <div className="space-y-3">
                                <label className="block text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    1. Choisissez la tranche à régler :
                                </label>

                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <button
                                        type="button"
                                        onClick={() => handleSelectOption('50000', 'tranche_1_quart')}
                                        className={`p-4 rounded-2xl border-2 text-left transition-all ${
                                            selectedAmount === '50000'
                                                ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/20 shadow-md'
                                                : 'border-gray-200 dark:border-white/10 hover:border-gray-300'
                                        }`}
                                    >
                                        <span className="block text-[10px] font-black uppercase text-amber-600">Option Quart</span>
                                        <span className="block text-xl font-black text-gray-900 dark:text-white mt-1">50 000 F</span>
                                        <span className="block text-[10px] text-gray-400 mt-1">Délai : 6 mois accordés</span>
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => handleSelectOption('100000', 'tranche_1_moitie')}
                                        className={`p-4 rounded-2xl border-2 text-left transition-all ${
                                            selectedAmount === '100000'
                                                ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/20 shadow-md'
                                                : 'border-gray-200 dark:border-white/10 hover:border-gray-300'
                                        }`}
                                    >
                                        <span className="block text-[10px] font-black uppercase text-emerald-600">Option Moitié</span>
                                        <span className="block text-xl font-black text-gray-900 dark:text-white mt-1">100 000 F</span>
                                        <span className="block text-[10px] text-gray-400 mt-1">Délai : 6 mois accordés</span>
                                    </button>

                                    <button
                                        type="button"
                                        onClick={() => handleSelectOption('200000', 'totalite')}
                                        className={`p-4 rounded-2xl border-2 text-left transition-all ${
                                            selectedAmount === '200000'
                                                ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/20 shadow-md'
                                                : 'border-gray-200 dark:border-white/10 hover:border-gray-300'
                                        }`}
                                    >
                                        <span className="block text-[10px] font-black uppercase text-sky-500">Totalité Année</span>
                                        <span className="block text-xl font-black text-gray-900 dark:text-white mt-1">200 000 F</span>
                                        <span className="block text-[10px] text-gray-400 mt-1">Tranquillité absolue</span>
                                    </button>
                                </div>
                            </div>

                            {/* ÉTAPE 2 : INSTRUCTIONS DU TRANSFERT */}
                            <div className="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-500/20 space-y-2">
                                <span className="text-[10px] font-black uppercase tracking-wider text-amber-800 dark:text-amber-300 block">
                                    2. Effectuez le transfert MTN MoMo :
                                </span>
                                <div className="flex items-center justify-between text-sm font-bold text-gray-900 dark:text-white">
                                    <span>Numéro officiel de versement :</span>
                                    <span className="px-3 py-1 rounded-xl bg-amber-400 text-black font-mono font-black text-base tracking-widest">
                                        {officialMtn}
                                    </span>
                                </div>
                                <p className="text-[11px] text-gray-500 dark:text-gray-400">
                                    Bénéficiaire : <strong>{officialName}</strong> • Tapez le code <code>*126#</code> sur votre mobile pour envoyer <strong>{formatFcfa(selectedAmount)}</strong>.
                                </p>
                            </div>

                            {/* ÉTAPE 3 : CONFIRMATION DU TRANSFERT */}
                            <form onSubmit={handleSubmit} className="space-y-4 pt-2">
                                <label className="block text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                    3. Confirmez votre versement pour validation immédiate :
                                </label>

                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block text-[10px] font-bold text-gray-400 uppercase mb-1">Votre Numéro Expéditeur MTN</label>
                                        <input
                                            type="text"
                                            required
                                            value={senderPhone}
                                            onChange={(e) => setSenderPhone(e.target.value)}
                                            placeholder="Ex : 67X XX XX XX"
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-4 py-2.5 text-xs font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500"
                                        />
                                    </div>

                                    <div>
                                        <label className="block text-[10px] font-bold text-gray-400 uppercase mb-1">ID de Transaction MTN (SMS Reçu)</label>
                                        <input
                                            type="text"
                                            required
                                            value={transactionId}
                                            onChange={(e) => setTransactionId(e.target.value)}
                                            placeholder="Ex : 1234567890"
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl px-4 py-2.5 text-xs font-bold text-gray-900 dark:text-white font-mono uppercase focus:ring-2 focus:ring-amber-500"
                                        />
                                    </div>
                                </div>

                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="w-full py-4 rounded-2xl bg-amber-500 hover:bg-amber-600 active:scale-95 text-black font-black text-xs uppercase tracking-wider shadow-lg shadow-amber-500/20 transition-all disabled:opacity-50 flex items-center justify-center gap-2"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>{submitting ? 'Validation en cours…' : `Transmettre la Déclaration de ${formatFcfa(selectedAmount)}`}</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    {/* ── COLONNE DROITE : HISTORIQUE DES RÈGLEMENTS & GARANTIE ────── */}
                    <div className="lg:col-span-5 space-y-6">
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 p-6 sm:p-8 shadow-xl space-y-5">
                            <h3 className="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                Historique des Versements
                            </h3>

                            {payments.length > 0 ? (
                                <div className="space-y-3">
                                    {payments.map((p) => (
                                        <div key={p.id} className="p-4 rounded-2xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5 flex items-center justify-between">
                                            <div>
                                                <span className="block text-sm font-black text-gray-900 dark:text-white">{formatFcfa(p.amount)}</span>
                                                <span className="block text-[10px] text-gray-400 font-mono">ID : {p.transaction_id}</span>
                                                <span className="block text-[9px] text-gray-400">{new Date(p.created_at).toLocaleDateString('fr-FR')}</span>
                                            </div>

                                            <span className={`px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider ${
                                                p.status === 'approved'
                                                    ? 'bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700'
                                                    : p.status === 'rejected'
                                                    ? 'bg-rose-100 dark:bg-rose-950/40 text-rose-700'
                                                    : 'bg-amber-100 dark:bg-amber-950/40 text-amber-700'
                                            }`}>
                                                {p.status === 'approved' ? 'Validé' : p.status === 'rejected' ? 'Rejeté' : 'En Vérification'}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <div className="text-center py-8 text-gray-400 text-xs">
                                    Aucun versement déclaré pour le moment.
                                </div>
                            )}

                            <div className="p-4 rounded-2xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5 text-[11px] text-gray-500 dark:text-gray-400 space-y-1">
                                <p className="font-bold text-gray-900 dark:text-white uppercase">Engagement de Service MOCAS :</p>
                                <p>• Zéro coupure imprévue : notifications d'échéances 30 jours à l'avance.</p>
                                <p>• Validation manuelle ou automatique sous 2 heures ouvrées.</p>
                                <p>• Service client direct WhatsApp / Appel au <strong>679 543 584</strong>.</p>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </AuthenticatedLayout>
    );
}
