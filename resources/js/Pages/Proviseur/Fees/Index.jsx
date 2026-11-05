import { useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const formatFCFA = (n) =>
    new Intl.NumberFormat('fr-FR').format(n || 0) + ' FCFA';

const RUBRIQUES = [
    { key: 'frais_inscription', label: 'Inscription' },
    { key: 'frais_scolarite_t1', label: 'Scolarité T1' },
    { key: 'frais_scolarite_t2', label: 'Scolarité T2' },
    { key: 'frais_scolarite_t3', label: 'Scolarité T3' },
    { key: 'frais_apee', label: 'APEE' },
    { key: 'frais_annexes', label: 'Frais Annexes' },
];

function ClasseRow({ classe, onSaved }) {
    const cfg = classe.fee_config;
    const [editing, setEditing] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        classe_id:           classe.id,
        frais_inscription:   cfg?.frais_inscription ?? 0,
        frais_scolarite_t1:  cfg?.frais_scolarite_t1 ?? 0,
        frais_scolarite_t2:  cfg?.frais_scolarite_t2 ?? 0,
        frais_scolarite_t3:  cfg?.frais_scolarite_t3 ?? 0,
        frais_apee:          cfg?.frais_apee ?? 0,
        frais_annexes:       cfg?.frais_annexes ?? 0,
        date_limite_t1:      cfg?.date_limite_t1 ?? '',
        date_limite_t2:      cfg?.date_limite_t2 ?? '',
        date_limite_t3:      cfg?.date_limite_t3 ?? '',
    });

    const total = RUBRIQUES.reduce((s, r) => s + parseInt(data[r.key] || 0, 10), 0);

    const handleSave = (e) => {
        e.preventDefault();
        post(route('fees.tarifs.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setEditing(false);
                onSaved?.();
            },
        });
    };

    return (
        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden mb-4">
            {/* En-tête classe */}
            <div
                className="flex items-center justify-between px-5 py-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors"
                onClick={() => setEditing(!editing)}
            >
                <div className="flex items-center gap-3">
                    <div className="w-8 h-8 rounded-lg flex items-center justify-center text-white text-xs font-bold"
                         style={{ backgroundColor: 'var(--primary-color)' }}>
                        {classe.nom.substring(0, 2).toUpperCase()}
                    </div>
                    <div>
                        <div className="font-bold text-gray-800 dark:text-gray-100">{classe.nom}</div>
                        <div className="text-xs text-gray-500">{classe.section || '—'}</div>
                    </div>
                </div>
                <div className="flex items-center gap-4">
                    {cfg ? (
                        <div className="text-right">
                            <div className="text-xs text-gray-400">Total exigible</div>
                            <div className="font-black text-sm" style={{ color: 'var(--primary-color)' }}>
                                {formatFCFA(cfg.total_exigible)}
                            </div>
                        </div>
                    ) : (
                        <span className="text-xs bg-orange-100 text-orange-700 px-3 py-1 rounded-full font-semibold">
                            Non configuré
                        </span>
                    )}
                    <svg className={`w-5 h-5 text-gray-400 transition-transform ${editing ? 'rotate-180' : ''}`}
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </div>
            </div>

            {/* Formulaire de saisie */}
            {editing && (
                <form onSubmit={handleSave} className="border-t border-gray-200 dark:border-gray-700 p-5">
                    <div className="grid grid-cols-2 md:grid-cols-3 gap-4 mb-4">
                        {RUBRIQUES.map((r) => (
                            <div key={r.key}>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    {r.label}
                                </label>
                                <div className="relative">
                                    <input
                                        type="number"
                                        min="0"
                                        value={data[r.key]}
                                        onChange={(e) => setData(r.key, parseInt(e.target.value, 10) || 0)}
                                        className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-3 py-2 pr-16 text-sm focus:outline-none focus:ring-2 dark:bg-gray-700 dark:text-white"
                                        style={{ '--tw-ring-color': 'var(--primary-color)' }}
                                    />
                                    <span className="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 font-semibold">
                                        FCFA
                                    </span>
                                </div>
                                {errors[r.key] && (
                                    <p className="text-red-500 text-xs mt-1">{errors[r.key]}</p>
                                )}
                            </div>
                        ))}
                    </div>

                    {/* Dates limites */}
                    <div className="grid grid-cols-3 gap-4 mb-4">
                        {['t1', 't2', 't3'].map((t) => (
                            <div key={t}>
                                <label className="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">
                                    Date limite T{t.slice(-1)}
                                </label>
                                <input
                                    type="date"
                                    value={data[`date_limite_${t}`]}
                                    onChange={(e) => setData(`date_limite_${t}`, e.target.value)}
                                    className="w-full border border-gray-300 dark:border-gray-600 rounded-xl px-3 py-2 text-sm focus:outline-none dark:bg-gray-700 dark:text-white"
                                />
                            </div>
                        ))}
                    </div>

                    {/* Total auto-calculé */}
                    <div className="flex items-center justify-between bg-gray-50 dark:bg-gray-700 rounded-xl px-4 py-3 mb-4">
                        <span className="text-sm font-bold text-gray-600 dark:text-gray-300">
                            Total exigible (calculé automatiquement)
                        </span>
                        <span className="text-lg font-black" style={{ color: 'var(--primary-color)' }}>
                            {formatFCFA(total)}
                        </span>
                    </div>

                    <div className="flex gap-3 justify-end">
                        <button type="button" onClick={() => { reset(); setEditing(false); }}
                                className="px-5 py-2 text-xs font-bold border border-gray-300 dark:border-gray-600 rounded-xl text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" disabled={processing}
                                className="px-6 py-2 text-xs font-black uppercase tracking-widest text-white rounded-xl transition-all hover:opacity-90 disabled:opacity-50"
                                style={{ backgroundColor: 'var(--primary-color)' }}>
                            {processing ? 'Enregistrement...' : 'Enregistrer'}
                        </button>
                    </div>
                </form>
            )}
        </div>
    );
}

export default function FeesIndex({ classes, school, flash }) {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-black text-gray-800 dark:text-gray-200">
                        Tarifs Scolaires
                    </h2>
                    <p className="text-xs text-gray-500 mt-1">
                        {school?.name} — {school?.academic_year}
                    </p>
                </div>
            }
        >
            <Head title="Tarifs Scolaires" />

            <div className="max-w-4xl mx-auto px-4 py-6">

                {/* Alerte flash */}
                {flash?.success && (
                    <div className="mb-6 bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800 rounded-2xl px-5 py-3 text-sm text-green-700 dark:text-green-400 font-semibold">
                        ✅ {flash.success}
                    </div>
                )}

                {/* Notice */}
                <div className="mb-6 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-2xl px-5 py-4">
                    <p className="text-sm text-blue-800 dark:text-blue-300 font-semibold">
                        ℹ️ Seul le Proviseur peut définir ou modifier les frais scolaires.
                        Cliquez sur une classe pour saisir ses tarifs.
                    </p>
                </div>

                {/* Stats rapides */}
                <div className="grid grid-cols-3 gap-4 mb-6">
                    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 px-4 py-3 text-center shadow-sm">
                        <div className="text-2xl font-black text-gray-800 dark:text-gray-100">{classes?.length ?? 0}</div>
                        <div className="text-xs text-gray-500 mt-1">Classes au total</div>
                    </div>
                    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 px-4 py-3 text-center shadow-sm">
                        <div className="text-2xl font-black" style={{ color: 'var(--primary-color)' }}>
                            {classes?.filter(c => c.fee_config).length ?? 0}
                        </div>
                        <div className="text-xs text-gray-500 mt-1">Classes configurées</div>
                    </div>
                    <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 px-4 py-3 text-center shadow-sm">
                        <div className="text-2xl font-black text-orange-500">
                            {classes?.filter(c => !c.fee_config).length ?? 0}
                        </div>
                        <div className="text-xs text-gray-500 mt-1">Non configurées</div>
                    </div>
                </div>

                {/* Liste des classes */}
                {classes?.length === 0 ? (
                    <div className="text-center py-16 text-gray-400">
                        <p className="text-lg font-bold">Aucune classe trouvée</p>
                        <p className="text-sm mt-1">Créez des classes pour configurer les tarifs.</p>
                    </div>
                ) : (
                    classes?.map((classe) => (
                        <ClasseRow
                            key={classe.id}
                            classe={classe}
                            onSaved={() => router.reload({ only: ['classes'] })}
                        />
                    ))
                )}
            </div>
        </AuthenticatedLayout>
    );
}
