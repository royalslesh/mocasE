import { useState, useEffect, useRef, useCallback } from 'react';
import { Head, useForm, router, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const formatFCFA = (n) => new Intl.NumberFormat('fr-FR').format(n || 0) + ' FCFA';

const STATUS_BADGES = {
    non_inscrit: { label: 'Non Inscrit', cls: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900' },
    partiel:     { label: 'Avance (Partiel)', cls: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-900' },
    inscrit:     { label: 'Inscrit',     cls: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900' },
    solde:       { label: 'Soldé',       cls: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900' },
};

const RUBRIQUES = [
    'Inscription',
    'Scolarité T1',
    'Scolarité T2',
    'Scolarité T3',
    'Solde Total',
    'APEE',
    'Frais Annexes',
    'Autre',
];

const MODES = [
    { value: 'especes',       label: 'Espèces' },
    { value: 'mtn_momo',      label: 'MTN Mobile Money' },
    { value: 'orange_money',  label: 'Orange Money' },
    { value: 'bordereau',     label: 'Bordereau Bancaire' },
];

function StudentCard({ eleve, onSelect }) {
    const badge = STATUS_BADGES[eleve.financial_status] || STATUS_BADGES.non_inscrit;
    return (
        <button
            onClick={() => onSelect(eleve)}
            className="w-full text-left bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-4 py-3 hover:border-emerald-500 dark:hover:border-emerald-500 transition-all shadow-sm"
        >
            <div className="flex items-center justify-between">
                <div>
                    <div className="font-black text-gray-900 dark:text-gray-100 text-sm">
                        {eleve.nom.toUpperCase()} {eleve.prenom}
                    </div>
                    <div className="text-xs text-gray-500 mt-0.5">
                        Matricule : {eleve.MATRICULE} · Classe : {eleve.classe_nom}
                    </div>
                </div>
                <span className={`text-xs font-bold px-3 py-1 rounded-full border ${badge.cls}`}>
                    {badge.label}
                </span>
            </div>
            {eleve.total_exigible > 0 && (
                <div className="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs pt-2 border-t border-gray-100 dark:border-gray-700">
                    <div>
                        <div className="text-gray-400">Total Exigible</div>
                        <div className="font-bold text-gray-800 dark:text-gray-200">{formatFCFA(eleve.total_exigible)}</div>
                    </div>
                    <div>
                        <div className="text-gray-400">Déjà versé</div>
                        <div className="font-bold text-emerald-600 dark:text-emerald-400">{formatFCFA(eleve.total_paye)}</div>
                    </div>
                    <div>
                        <div className="text-gray-400">Reste à payer</div>
                        <div className={`font-bold ${eleve.reste_a_payer > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600'}`}>
                            {formatFCFA(eleve.reste_a_payer)}
                        </div>
                    </div>
                </div>
            )}
        </button>
    );
}

export default function CaisseIndex({ school, today_payments = [], total_jour = 0, userRole, userName, flash }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [searching, setSearching] = useState(false);
    const [selectedEleve, setSelectedEleve] = useState(null);
    const [rectifyingPayment, setRectifyingPayment] = useState(null);

    const searchRef = useRef(null);
    const debounceRef = useRef(null);

    // Auto-impression si reçu tout juste validé
    useEffect(() => {
        if (flash?.auto_print_receipt_id) {
            window.open(route('caisse.receipt', flash.auto_print_receipt_id), '_blank');
        }
    }, [flash]);

    // Formulaire d'encaissement principal
    const { data, setData, post, processing, errors, reset } = useForm({
        eleve_id:            '',
        rubrique:            '',
        montant:             '',
        mode_paiement:       'especes',
        reference_paiement:  '',
        observations:        '',
        payment_date:        new Date().toISOString().slice(0, 16),
    });

    // Formulaire de rectification
    const rectifyForm = useForm({
        montant:             '',
        rubrique:            '',
        mode_paiement:       'especes',
        reference_paiement:  '',
        observations:        '',
        motif_rectification: '',
    });

    const doSearch = useCallback((q) => {
        if (q.length < 2) { setResults([]); return; }
        setSearching(true);
        fetch(`${route('caisse.search')}?q=${encodeURIComponent(q)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        })
            .then((r) => r.json())
            .then((data) => { setResults(data); setSearching(false); })
            .catch(() => setSearching(false));
    }, []);

    useEffect(() => {
        clearTimeout(debounceRef.current);
        debounceRef.current = setTimeout(() => doSearch(query), 350);
        return () => clearTimeout(debounceRef.current);
    }, [query, doSearch]);

    const selectEleve = (eleve) => {
        setSelectedEleve(eleve);
        setData('eleve_id', eleve.id);
        setResults([]);
        setQuery('');
    };

    const clearEleve = () => {
        setSelectedEleve(null);
        reset();
        setTimeout(() => searchRef.current?.focus(), 100);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('caisse.store'), {
            preserveScroll: true,
            onSuccess: () => {
                clearEleve();
            },
        });
    };

    const openRectifyModal = (p) => {
        setRectifyingPayment(p);
        rectifyForm.setData({
            montant:             p.montant,
            rubrique:            p.rubrique,
            mode_paiement:       p.mode_paiement,
            reference_paiement:  p.reference_paiement || '',
            observations:        p.observations || '',
            motif_rectification: '',
        });
    };

    const handleRectifySubmit = (e) => {
        e.preventDefault();
        rectifyForm.put(route('caisse.payment.update', rectifyingPayment.id), {
            preserveScroll: true,
            onSuccess: () => {
                setRectifyingPayment(null);
                rectifyForm.reset();
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">
                            Guichet de Caisse
                        </h2>
                        <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            {school?.name} · Année Académique {school?.academic_year || '2025/2026'} · Responsable : {userName}
                        </p>
                    </div>

                    <Link
                        href={route('finances.etat_financier')}
                        className="inline-flex items-center gap-2 px-4 py-2 text-xs font-black uppercase tracking-widest text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-xl hover:bg-emerald-100 transition-all"
                    >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Consulter l'État Financier
                    </Link>
                </div>
            }
        >
            <Head title="Guichet de Caisse" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6">

                {/* ===== COLONNE GAUCHE (7 cols) : Recherche + Saisie ===== */}
                <div className="lg:col-span-7 space-y-5">

                    {/* Alerte Flash Success */}
                    {flash?.success && (
                        <div className="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-2xl px-5 py-3 text-sm text-emerald-700 dark:text-emerald-400 font-semibold flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <svg className="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>{flash.success}</span>
                            </div>
                        </div>
                    )}

                    {/* Bloc Recherche élève */}
                    {!selectedEleve && (
                        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                            <div className="flex items-center gap-2 mb-3">
                                <svg className="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <h3 className="font-black text-gray-800 dark:text-gray-200 text-xs uppercase tracking-widest">
                                    Rechercher un Élève
                                </h3>
                            </div>

                            <input
                                ref={searchRef}
                                type="text"
                                autoFocus
                                placeholder="Tapez le nom, prénom ou matricule de l'élève..."
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 dark:bg-gray-700 dark:text-white"
                            />

                            {searching && (
                                <p className="text-xs text-gray-400 mt-2 animate-pulse">Recherche en cours...</p>
                            )}

                            {results.length > 0 && (
                                <div className="mt-3 space-y-2 max-h-80 overflow-y-auto">
                                    <div className="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">
                                        Sélectionnez l'élève concerné :
                                    </div>
                                    {results.map((e) => (
                                        <StudentCard key={e.id} eleve={e} onSelect={selectEleve} />
                                    ))}
                                </div>
                            )}

                            {query.length >= 2 && !searching && results.length === 0 && (
                                <p className="text-xs text-gray-400 mt-2">Aucun élève trouvé pour « {query} »</p>
                            )}
                        </div>
                    )}

                    {/* Bloc Fiche élève sélectionné */}
                    {selectedEleve && (
                        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                            <div className="flex items-center justify-between mb-3">
                                <h3 className="font-black text-xs uppercase tracking-widest text-gray-700 dark:text-gray-300">
                                    Élève Sélectionné
                                </h3>
                                <button
                                    onClick={clearEleve}
                                    className="text-xs text-rose-600 dark:text-rose-400 hover:underline font-bold"
                                >
                                    Changer d'élève
                                </button>
                            </div>

                            <StudentCard eleve={selectedEleve} onSelect={() => {}} />

                            {!selectedEleve.fee_config && (
                                <div className="mt-3 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 rounded-xl px-4 py-2 text-xs text-amber-700 dark:text-amber-400 font-semibold">
                                    Attention : Aucun tarif configuré pour la classe {selectedEleve.classe_nom}.
                                    Le Proviseur doit d'abord renseigner les frais exigibles.
                                </div>
                            )}
                        </div>
                    )}

                    {/* Formulaire d'encaissement */}
                    {selectedEleve && (
                        <form onSubmit={handleSubmit}
                              className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                            <div className="flex items-center gap-2 pb-3 border-b border-gray-100 dark:border-gray-700">
                                <svg className="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <h3 className="font-black text-sm uppercase tracking-widest text-gray-900 dark:text-white">
                                    Formulaire d'Encaissement
                                </h3>
                            </div>

                            {/* Rubrique */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                                    Objet / Rubrique du Paiement *
                                </label>
                                <select
                                    value={data.rubrique}
                                    onChange={(e) => setData('rubrique', e.target.value)}
                                    required
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-gray-700 dark:text-white"
                                >
                                    <option value="">-- Sélectionner la rubrique --</option>
                                    {RUBRIQUES.map((r) => (
                                        <option key={r} value={r}>{r}</option>
                                    ))}
                                </select>
                                {errors.rubrique && <p className="text-rose-500 text-xs mt-1">{errors.rubrique}</p>}
                            </div>

                            {/* Montant versé */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                                    Montant versé aujourd'hui (FCFA) *
                                </label>
                                <input
                                    type="number"
                                    min="1"
                                    value={data.montant}
                                    onChange={(e) => setData('montant', e.target.value)}
                                    required
                                    placeholder="Ex : 50000"
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-3 text-base focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-gray-700 dark:text-white font-black"
                                />
                                {data.montant && (
                                    <div className="flex items-center justify-between mt-1 text-xs">
                                        <span className="text-gray-400 italic">
                                            {formatFCFA(parseInt(data.montant, 10))}
                                        </span>
                                        {selectedEleve.total_exigible > 0 && (
                                            <span className="font-bold text-gray-600 dark:text-gray-300">
                                                Nouveau reste après encaissement : {formatFCFA(Math.max(0, selectedEleve.reste_a_payer - (parseInt(data.montant, 10) || 0)))}
                                            </span>
                                        )}
                                    </div>
                                )}
                                {errors.montant && <p className="text-rose-500 text-xs mt-1">{errors.montant}</p>}
                            </div>

                            {/* Mode de règlement */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                                    Mode de règlement *
                                </label>
                                <div className="grid grid-cols-2 gap-2">
                                    {MODES.map((m) => (
                                        <button
                                            key={m.value}
                                            type="button"
                                            onClick={() => setData('mode_paiement', m.value)}
                                            className={`text-xs font-bold py-2.5 px-3 rounded-xl border-2 transition-all ${
                                                data.mode_paiement === m.value
                                                    ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm'
                                                    : 'border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-750'
                                            }`}
                                        >
                                            {m.label}
                                        </button>
                                    ))}
                                </div>
                                {errors.mode_paiement && <p className="text-rose-500 text-xs mt-1">{errors.mode_paiement}</p>}
                            </div>

                            {/* Référence */}
                            {data.mode_paiement !== 'especes' && (
                                <div>
                                    <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                                        Référence / N° Bordereau / TxID
                                    </label>
                                    <input
                                        type="text"
                                        value={data.reference_paiement}
                                        onChange={(e) => setData('reference_paiement', e.target.value)}
                                        placeholder="Ex : TXN12345678 ou N° Bordereau Bancaire"
                                        className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-gray-700 dark:text-white"
                                    />
                                </div>
                            )}

                            {/* Date */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                                    Date et heure du versement
                                </label>
                                <input
                                    type="datetime-local"
                                    value={data.payment_date}
                                    onChange={(e) => setData('payment_date', e.target.value)}
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-gray-700 dark:text-white"
                                />
                            </div>

                            {/* Observations */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1.5">
                                    Observations
                                </label>
                                <textarea
                                    value={data.observations}
                                    onChange={(e) => setData('observations', e.target.value)}
                                    rows={2}
                                    placeholder="Ex : Paiement partiel de la tranche 1 par le tuteur..."
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none dark:bg-gray-700 dark:text-white resize-none"
                                />
                            </div>

                            {/* Bouton de validation */}
                            <button
                                type="submit"
                                disabled={processing || !data.rubrique || !data.montant}
                                className="w-full py-4 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-lg transition-all hover:opacity-95 active:scale-95 disabled:opacity-40 bg-emerald-600 hover:bg-emerald-700 flex items-center justify-center gap-2"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                {processing ? 'Validation en cours...' : 'Valider & Imprimer le Reçu'}
                            </button>
                        </form>
                    )}
                </div>

                {/* ===== COLONNE DROITE (5 cols) : Encaissements du jour & Rectifications ===== */}
                <div className="lg:col-span-5">
                    <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden sticky top-6">
                        <div className="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                            <div>
                                <h3 className="font-black text-xs uppercase tracking-widest text-gray-800 dark:text-gray-100">
                                    Encaissements du Jour
                                </h3>
                                <div className="text-xs text-gray-400 mt-0.5">{today_payments.length} quittance(s) émise(s)</div>
                            </div>
                            <div className="text-right">
                                <div className="text-xs text-gray-400">Total Encaissé</div>
                                <div className="font-black text-sm text-emerald-600 dark:text-emerald-400">
                                    {formatFCFA(total_jour)}
                                </div>
                            </div>
                        </div>

                        {today_payments.length === 0 ? (
                            <div className="px-5 py-12 text-center text-gray-400 text-sm">
                                Aucun encaissement enregistré aujourd'hui.
                            </div>
                        ) : (
                            <div className="divide-y divide-gray-100 dark:divide-gray-700 max-h-[620px] overflow-y-auto">
                                {today_payments.map((p) => (
                                    <div key={p.id} className="p-4 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                                        <div className="flex items-start justify-between">
                                            <div>
                                                <div className="font-bold text-gray-900 dark:text-white text-sm">
                                                    {p.eleve_nom}
                                                </div>
                                                <div className="text-xs text-gray-500 mt-0.5">
                                                    {p.eleve_matricule} · {p.classe_nom}
                                                </div>
                                                <div className="text-xs text-gray-400 mt-0.5">
                                                    {p.rubrique} · {p.payment_date} ({p.mode_paiement})
                                                </div>
                                            </div>
                                            <div className="text-right">
                                                <div className="font-black text-sm text-emerald-600 dark:text-emerald-400">
                                                    {formatFCFA(p.montant)}
                                                </div>
                                                <div className="text-xs font-mono text-gray-400 mt-0.5">
                                                    {p.receipt_number}
                                                </div>
                                            </div>
                                        </div>

                                        {/* Actions : Réimpression + Rectification */}
                                        <div className="mt-3 flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                                            <button
                                                onClick={() => openRectifyModal(p)}
                                                className="text-xs font-bold text-amber-600 hover:text-amber-700 dark:text-amber-400 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors"
                                            >
                                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Rectifier
                                            </button>

                                            <a
                                                href={route('caisse.receipt', p.id)}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="text-xs font-bold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors"
                                            >
                                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                </svg>
                                                Réimprimer
                                            </a>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

            </div>

            {/* ===== MODAL DE RECTIFICATION D'UN VERSEMENT ===== */}
            {rectifyingPayment && (
                <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
                    <div className="bg-white dark:bg-gray-800 rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-gray-200 dark:border-gray-700 space-y-4">
                        <div className="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                            <div>
                                <h3 className="font-black text-sm uppercase tracking-wider text-gray-900 dark:text-white">
                                    Rectification du Versement
                                </h3>
                                <p className="text-xs text-gray-400">
                                    Reçu N° {rectifyingPayment.receipt_number} · {rectifyingPayment.eleve_nom}
                                </p>
                            </div>
                            <button
                                onClick={() => setRectifyingPayment(null)}
                                className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                            >
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <form onSubmit={handleRectifySubmit} className="space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                                    Montant corrigé (FCFA) *
                                </label>
                                <input
                                    type="number"
                                    min="1"
                                    value={rectifyForm.data.montant}
                                    onChange={(e) => rectifyForm.setData('montant', e.target.value)}
                                    required
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm font-bold dark:bg-gray-700 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                                    Rubrique *
                                </label>
                                <select
                                    value={rectifyForm.data.rubrique}
                                    onChange={(e) => rectifyForm.setData('rubrique', e.target.value)}
                                    required
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm dark:bg-gray-700 dark:text-white"
                                >
                                    {RUBRIQUES.map((r) => (
                                        <option key={r} value={r}>{r}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                                    Mode de règlement *
                                </label>
                                <select
                                    value={rectifyForm.data.mode_paiement}
                                    onChange={(e) => rectifyForm.setData('mode_paiement', e.target.value)}
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm dark:bg-gray-700 dark:text-white"
                                >
                                    {MODES.map((m) => (
                                        <option key={m.value} value={m.value}>{m.label}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-gray-500 uppercase tracking-wide mb-1">
                                    Motif obligatoire de rectification * (Traçabilité audit)
                                </label>
                                <textarea
                                    value={rectifyForm.data.motif_rectification}
                                    onChange={(e) => rectifyForm.setData('motif_rectification', e.target.value)}
                                    required
                                    rows={2}
                                    placeholder="Ex : Erreur de saisie du montant par le comptable, montant réel 45000 FCFA..."
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm dark:bg-gray-700 dark:text-white resize-none"
                                />
                                {rectifyForm.errors.motif_rectification && (
                                    <p className="text-rose-500 text-xs mt-1">{rectifyForm.errors.motif_rectification}</p>
                                )}
                            </div>

                            <div className="flex items-center justify-end gap-3 pt-3">
                                <button
                                    type="button"
                                    onClick={() => setRectifyingPayment(null)}
                                    className="px-4 py-2 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    disabled={rectifyForm.processing || !rectifyForm.data.motif_rectification}
                                    className="px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition-all disabled:opacity-40"
                                >
                                    {rectifyForm.processing ? 'Enregistrement...' : 'Confirmer la Rectification'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
