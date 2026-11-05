import { useState, useEffect, useRef, useCallback } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const formatFCFA = (n) => new Intl.NumberFormat('fr-FR').format(n || 0) + ' FCFA';

const STATUS_BADGES = {
    non_inscrit: { label: 'Non Inscrit', cls: 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400' },
    partiel:     { label: 'Partiel',     cls: 'bg-orange-100 text-orange-700 dark:bg-orange-950/40 dark:text-orange-400' },
    inscrit:     { label: 'Inscrit',     cls: 'bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400' },
    solde:       { label: 'Soldé',       cls: 'bg-green-100 text-green-700 dark:bg-green-950/40 dark:text-green-400' },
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
            className="w-full text-left bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl px-4 py-3 hover:border-green-400 dark:hover:border-green-600 transition-all shadow-sm"
        >
            <div className="flex items-center justify-between">
                <div>
                    <div className="font-black text-gray-800 dark:text-gray-100 text-sm">
                        {eleve.nom.toUpperCase()} {eleve.prenom}
                    </div>
                    <div className="text-xs text-gray-500 mt-0.5">
                        {eleve.MATRICULE} · {eleve.classe_nom}
                    </div>
                </div>
                <span className={`text-xs font-bold px-3 py-1 rounded-full ${badge.cls}`}>
                    {badge.label}
                </span>
            </div>
            {eleve.total_exigible > 0 && (
                <div className="mt-2 grid grid-cols-3 gap-2 text-xs">
                    <div>
                        <div className="text-gray-400">Exigible</div>
                        <div className="font-bold text-gray-700 dark:text-gray-300">{formatFCFA(eleve.total_exigible)}</div>
                    </div>
                    <div>
                        <div className="text-gray-400">Déjà versé</div>
                        <div className="font-bold text-blue-600">{formatFCFA(eleve.total_paye)}</div>
                    </div>
                    <div>
                        <div className="text-gray-400">Reste</div>
                        <div className={`font-bold ${eleve.reste_a_payer > 0 ? 'text-red-600' : 'text-green-600'}`}>
                            {formatFCFA(eleve.reste_a_payer)}
                        </div>
                    </div>
                </div>
            )}
        </button>
    );
}

export default function CaisseIndex({ school, today_payments, total_jour, userRole, userName, flash }) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState([]);
    const [searching, setSearching] = useState(false);
    const [selectedEleve, setSelectedEleve] = useState(null);
    const searchRef = useRef(null);
    const debounceRef = useRef(null);

    const { data, setData, post, processing, errors, reset } = useForm({
        eleve_id:            '',
        rubrique:            '',
        montant:             '',
        mode_paiement:       'especes',
        reference_paiement:  '',
        observations:        '',
        payment_date:        new Date().toISOString().slice(0, 16),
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
        setData({ eleve_id: '', rubrique: '', montant: '', mode_paiement: 'especes', reference_paiement: '', observations: '', payment_date: new Date().toISOString().slice(0, 16) });
        setTimeout(() => searchRef.current?.focus(), 100);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('caisse.store'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-black text-gray-800 dark:text-gray-200">
                        Guichet de Caisse
                    </h2>
                    <p className="text-xs text-gray-500 mt-1">
                        {school?.name} · {school?.academic_year} · Caissier : {userName}
                    </p>
                </div>
            }
        >
            <Head title="Guichet de Caisse" />

            <div className="max-w-6xl mx-auto px-4 py-6 grid grid-cols-1 lg:grid-cols-2 gap-6">

                {/* ===== COLONNE GAUCHE : Recherche + Saisie ===== */}
                <div className="space-y-5">

                    {/* Flash */}
                    {flash?.success && (
                        <div className="bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 rounded-2xl px-5 py-3 text-sm text-green-700 dark:text-green-400 font-semibold">
                            ✅ {flash.success}
                        </div>
                    )}

                    {/* Recherche élève */}
                    {!selectedEleve && (
                        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                            <h3 className="font-black text-gray-700 dark:text-gray-200 mb-3 text-sm uppercase tracking-widest">
                                🔍 Rechercher un Élève
                            </h3>
                            <input
                                ref={searchRef}
                                type="text"
                                autoFocus
                                placeholder="Nom, prénom ou matricule..."
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 dark:bg-gray-700 dark:text-white"
                            />
                            {searching && (
                                <p className="text-xs text-gray-400 mt-2 animate-pulse">Recherche...</p>
                            )}
                            {results.length > 0 && (
                                <div className="mt-3 space-y-2 max-h-72 overflow-y-auto">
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

                    {/* Fiche élève sélectionné */}
                    {selectedEleve && (
                        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                            <div className="flex items-center justify-between mb-3">
                                <h3 className="font-black text-sm uppercase tracking-widest text-gray-700 dark:text-gray-200">
                                    Élève sélectionné
                                </h3>
                                <button onClick={clearEleve}
                                        className="text-xs text-gray-400 hover:text-red-500 transition-colors font-semibold">
                                    ✕ Changer
                                </button>
                            </div>

                            <StudentCard eleve={selectedEleve} onSelect={() => {}} />

                            {!selectedEleve.fee_config && (
                                <div className="mt-3 bg-orange-50 dark:bg-orange-950/20 border border-orange-200 dark:border-orange-800 rounded-xl px-4 py-2 text-xs text-orange-700 dark:text-orange-400 font-semibold">
                                    ⚠️ Aucun tarif configuré pour la classe {selectedEleve.classe_nom}.
                                    Demandez au Proviseur de configurer les frais scolaires.
                                </div>
                            )}
                        </div>
                    )}

                    {/* Formulaire de paiement */}
                    {selectedEleve && (
                        <form onSubmit={handleSubmit}
                              className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-5 space-y-4">
                            <h3 className="font-black text-sm uppercase tracking-widest text-gray-700 dark:text-gray-200">
                                💳 Encaissement
                            </h3>

                            {/* Rubrique */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    Objet du paiement *
                                </label>
                                <select
                                    value={data.rubrique}
                                    onChange={(e) => setData('rubrique', e.target.value)}
                                    required
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:outline-none dark:bg-gray-700 dark:text-white"
                                >
                                    <option value="">-- Choisir une rubrique --</option>
                                    {RUBRIQUES.map((r) => (
                                        <option key={r} value={r}>{r}</option>
                                    ))}
                                </select>
                                {errors.rubrique && <p className="text-red-500 text-xs mt-1">{errors.rubrique}</p>}
                            </div>

                            {/* Montant */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    Montant versé (FCFA) *
                                </label>
                                <input
                                    type="number"
                                    min="1"
                                    value={data.montant}
                                    onChange={(e) => setData('montant', e.target.value)}
                                    required
                                    placeholder="Ex : 50000"
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:outline-none dark:bg-gray-700 dark:text-white font-bold"
                                />
                                {data.montant && (
                                    <p className="text-xs text-gray-400 mt-1 italic">
                                        = {formatFCFA(parseInt(data.montant, 10))}
                                    </p>
                                )}
                                {errors.montant && <p className="text-red-500 text-xs mt-1">{errors.montant}</p>}
                            </div>

                            {/* Mode de paiement */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    Mode de paiement *
                                </label>
                                <div className="grid grid-cols-2 gap-2">
                                    {MODES.map((m) => (
                                        <button
                                            key={m.value}
                                            type="button"
                                            onClick={() => setData('mode_paiement', m.value)}
                                            className={`text-xs font-bold py-2 px-3 rounded-xl border-2 transition-all ${
                                                data.mode_paiement === m.value
                                                    ? 'bg-emerald-600 border-emerald-600 text-white'
                                                    : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 bg-transparent'
                                            }`}
                                        >
                                            {m.label}
                                        </button>
                                    ))}
                                </div>
                                {errors.mode_paiement && <p className="text-red-500 text-xs mt-1">{errors.mode_paiement}</p>}
                            </div>

                            {/* Référence (si non espèces) */}
                            {data.mode_paiement !== 'especes' && (
                                <div>
                                    <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                        Référence / N° de transaction
                                    </label>
                                    <input
                                        type="text"
                                        value={data.reference_paiement}
                                        onChange={(e) => setData('reference_paiement', e.target.value)}
                                        placeholder="Ex : TXN123456 ou N° Bordereau"
                                        className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:outline-none dark:bg-gray-700 dark:text-white"
                                    />
                                </div>
                            )}

                            {/* Date */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    Date et heure du paiement
                                </label>
                                <input
                                    type="datetime-local"
                                    value={data.payment_date}
                                    onChange={(e) => setData('payment_date', e.target.value)}
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:outline-none dark:bg-gray-700 dark:text-white"
                                />
                            </div>

                            {/* Observations */}
                            <div>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    Observations (optionnel)
                                </label>
                                <textarea
                                    value={data.observations}
                                    onChange={(e) => setData('observations', e.target.value)}
                                    rows={2}
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-4 py-2.5 text-sm focus:outline-none dark:bg-gray-700 dark:text-white resize-none"
                                />
                            </div>

                            {/* Bouton */}
                            <button
                                type="submit"
                                disabled={processing || !data.rubrique || !data.montant}
                                className="w-full py-3.5 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-lg transition-all hover:opacity-90 active:scale-95 disabled:opacity-40 bg-emerald-600 hover:bg-emerald-700"
                            >
                                {processing ? 'Enregistrement...' : '💾 Enregistrer & Imprimer le Reçu'}
                            </button>
                        </form>
                    )}
                </div>

                {/* ===== COLONNE DROITE : Encaissements du jour ===== */}
                <div>
                    <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <div className="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                            <h3 className="font-black text-sm uppercase tracking-widest text-gray-700 dark:text-gray-200">
                                📋 Encaissements du Jour
                            </h3>
                            <div className="text-right">
                                <div className="text-xs text-gray-400">Total</div>
                                <div className="font-black text-sm text-emerald-600 dark:text-emerald-400">
                                    {formatFCFA(total_jour)}
                                </div>
                            </div>
                        </div>

                        {today_payments?.length === 0 ? (
                            <div className="px-5 py-10 text-center text-gray-400 text-sm">
                                Aucun encaissement aujourd'hui.
                            </div>
                        ) : (
                            <div className="divide-y divide-gray-100 dark:divide-gray-700 max-h-[600px] overflow-y-auto">
                                {today_payments?.map((p) => (
                                    <div key={p.id} className="px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors">
                                        <div className="flex items-center justify-between">
                                            <div>
                                                <div className="font-bold text-gray-800 dark:text-gray-100 text-sm">
                                                    {p.eleve_nom}
                                                </div>
                                                <div className="text-xs text-gray-400">
                                                    {p.eleve_matricule} · {p.classe_nom}
                                                </div>
                                                <div className="text-xs text-gray-500 mt-0.5">
                                                    {p.rubrique} · {p.payment_date}
                                                </div>
                                            </div>
                                            <div className="text-right flex flex-col items-end gap-1">
                                                <div className="font-black text-sm text-emerald-600 dark:text-emerald-400">
                                                    {formatFCFA(p.montant)}
                                                </div>
                                                <a
                                                    href={route('caisse.receipt', p.id)}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 underline font-semibold"
                                                >
                                                    🖨️ Reçu {p.receipt_number}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
