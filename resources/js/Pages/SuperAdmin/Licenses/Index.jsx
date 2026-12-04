import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const formatFcfa = (val) => new Intl.NumberFormat('fr-FR').format(val ?? 0) + ' F';

function StatusBadge({ school }) {
    if (school.is_solded)   return <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">✓ Soldé</span>;
    if (school.is_grace)    return <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-sky-100 text-sky-700 dark:bg-sky-950/40 dark:text-sky-400">⏳ Délai accordé</span>;
    if (school.is_locked)   return <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400">🔒 Suspendu</span>;
    if (school.is_late)     return <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-orange-100 text-orange-700 dark:bg-orange-950/40 dark:text-orange-400">⚠ Retard</span>;
    return <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400">◑ Partiel</span>;
}

function ActionModal({ school, onClose }) {
    const { data, setData, post, processing, errors } = useForm({
        action: 'grace',           // grace | approve | lock | unlock | set_fee
        amount_approved: '',
        grace_until: '',
        annual_fee: school.annual_fee,
        note: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('superadmin.licenses.action', school.id), {
            onSuccess: () => onClose(),
        });
    };

    return (
        <div className="fixed inset-0 overflow-y-auto z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
            <div className="bg-white dark:bg-gray-900 rounded-3xl shadow-2xl w-full max-w-lg p-6 space-y-5">
                <div className="flex items-start justify-between">
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-widest text-gray-400">Gestion Licence</p>
                        <h3 className="text-lg font-black text-gray-900 dark:text-white">{school.name}</h3>
                        <p className="text-xs text-gray-400 mt-0.5">
                            Payé : <strong className="text-emerald-600">{formatFcfa(school.total_paid)}</strong>
                            {' / '}Dû : <strong className="text-rose-600">{formatFcfa(school.annual_fee)}</strong>
                        </p>
                    </div>
                    <button onClick={onClose} className="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-white/10 text-gray-400 transition-colors">✕</button>
                </div>

                <form onSubmit={submit} className="space-y-4">
                    {/* Choix de l'action */}
                    <div className="grid grid-cols-2 gap-2">
                        {[
                            { val: 'approve', label: '✓ Valider un versement', color: 'emerald' },
                            { val: 'grace',   label: '⏳ Accorder un délai',   color: 'sky' },
                            { val: 'lock',    label: '🔒 Suspendre maintenant', color: 'rose' },
                            { val: 'unlock',  label: '🔓 Débloquer manuellement', color: 'amber' },
                            { val: 'set_fee', label: '⚙ Modifier le tarif annuel', color: 'gray' },
                        ].map(({ val, label, color }) => (
                            <button
                                key={val}
                                type="button"
                                onClick={() => setData('action', val)}
                                className={`p-3 rounded-2xl border-2 text-left text-xs font-bold transition-all ${
                                    data.action === val
                                        ? `border-${color}-500 bg-${color}-50 dark:bg-${color}-950/20 text-${color}-700`
                                        : 'border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300 hover:border-gray-300'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>

                    {/* Champs selon l'action */}
                    {data.action === 'approve' && (
                        <div>
                            <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Montant versé à valider (FCFA)</label>
                            <input
                                type="number" min="1000" max="500000"
                                value={data.amount_approved}
                                onChange={e => setData('amount_approved', e.target.value)}
                                placeholder="Ex : 50000"
                                className="w-full rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-4 py-2.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500"
                                required
                            />
                            {errors.amount_approved && <p className="text-rose-500 text-xs mt-1">{errors.amount_approved}</p>}
                        </div>
                    )}

                    {data.action === 'grace' && (
                        <div>
                            <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Accès débloqué jusqu'au</label>
                            <input
                                type="date"
                                value={data.grace_until}
                                onChange={e => setData('grace_until', e.target.value)}
                                min={new Date().toISOString().split('T')[0]}
                                className="w-full rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-4 py-2.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-sky-500"
                                required
                            />
                            {errors.grace_until && <p className="text-rose-500 text-xs mt-1">{errors.grace_until}</p>}
                        </div>
                    )}

                    {data.action === 'set_fee' && (
                        <div>
                            <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Nouveau tarif annuel (FCFA)</label>
                            <input
                                type="number" min="10000"
                                value={data.annual_fee}
                                onChange={e => setData('annual_fee', e.target.value)}
                                className="w-full rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-4 py-2.5 text-sm font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-gray-500"
                                required
                            />
                        </div>
                    )}

                    {/* Note interne */}
                    <div>
                        <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Note interne (optionnel)</label>
                        <textarea
                            value={data.note}
                            onChange={e => setData('note', e.target.value)}
                            rows={2}
                            placeholder="Raison, référence, accord verbal…"
                            className="w-full rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-4 py-2.5 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-gray-400 resize-none"
                        />
                    </div>

                    <div className="flex gap-3 pt-2">
                        <button type="button" onClick={onClose}
                            className="flex-1 py-3 rounded-2xl border border-gray-200 dark:border-white/10 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" disabled={processing}
                            className="flex-1 py-3 rounded-2xl bg-gray-900 dark:bg-white text-white dark:text-gray-900 text-xs font-black uppercase tracking-wider hover:opacity-90 active:scale-95 transition-all disabled:opacity-50">
                            {processing ? 'Enregistrement…' : 'Confirmer l\'action'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

export default function LicensesIndex({ auth, schools = [], stats = {} }) {
    const [selected, setSelected] = useState(null);
    const [filter, setFilter] = useState('all');

    const filtered = schools.filter(s => {
        if (filter === 'solded')    return s.is_solded;
        if (filter === 'late')      return s.is_late && !s.is_solded;
        if (filter === 'locked')    return s.is_locked;
        if (filter === 'grace')     return s.is_grace;
        if (filter === 'partial')   return !s.is_solded && !s.is_locked && !s.is_late;
        return true;
    });

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-[0.2em] mb-1 text-gray-400">Super Administration</p>
                        <h2 className="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white leading-tight">
                            Gestion Licences & Droits d'Accès
                        </h2>
                    </div>
                </div>
            }
        >
            <Head title="Licences MOCAS" />

            <div className="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">

                {/* KPI GLOBAUX */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    {[
                        { label: 'Total encaissé',       val: formatFcfa(stats.total_paid),     color: 'emerald', icon: '💰' },
                        { label: 'Reste à percevoir',    val: formatFcfa(stats.total_remaining), color: 'rose',    icon: '📋' },
                        { label: 'Établissements soldés',val: stats.count_solded + ' / ' + stats.count_total, color: 'sky', icon: '✅' },
                        { label: 'En retard / Suspendus',val: stats.count_late,                  color: 'orange',  icon: '⚠' },
                    ].map(({ label, val, color, icon }) => (
                        <div key={label} className="bg-white dark:bg-gray-900 rounded-3xl border border-gray-100 dark:border-white/5 p-5 shadow-sm">
                            <span className="text-2xl block mb-2">{icon}</span>
                            <span className={`block text-xl font-black text-${color}-600`}>{val}</span>
                            <span className="block text-[10px] font-bold uppercase text-gray-400 mt-0.5">{label}</span>
                        </div>
                    ))}
                </div>

                {/* FILTRES */}
                <div className="flex flex-wrap gap-2">
                    {[
                        { key: 'all',     label: 'Tous (' + schools.length + ')' },
                        { key: 'solded',  label: '✓ Soldés' },
                        { key: 'partial', label: '◑ Partiels' },
                        { key: 'grace',   label: '⏳ Délai accordé' },
                        { key: 'late',    label: '⚠ Retard' },
                        { key: 'locked',  label: '🔒 Suspendus' },
                    ].map(({ key, label }) => (
                        <button key={key} onClick={() => setFilter(key)}
                            className={`px-4 py-1.5 rounded-full text-xs font-black uppercase transition-all ${
                                filter === key
                                    ? 'bg-gray-900 dark:bg-white text-white dark:text-gray-900'
                                    : 'bg-white dark:bg-white/5 text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-white/10 hover:border-gray-400'
                            }`}>
                            {label}
                        </button>
                    ))}
                </div>

                {/* TABLEAU */}
                <div className="bg-white dark:bg-gray-900 rounded-3xl border border-gray-100 dark:border-white/5 shadow-sm overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-xs">
                            <thead>
                                <tr className="border-b border-gray-100 dark:border-white/5 bg-gray-50 dark:bg-white/5">
                                    <th className="text-left px-4 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Établissement</th>
                                    <th className="text-center px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Statut</th>
                                    <th className="text-right px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Tarif annuel</th>
                                    <th className="text-right px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Versé</th>
                                    <th className="text-right px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Reste</th>
                                    <th className="text-center px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Échéance 1</th>
                                    <th className="text-center px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Délai accordé</th>
                                    <th className="text-center px-3 py-3 font-black uppercase text-gray-400 text-[10px] tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-50 dark:divide-white/5">
                                {filtered.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="text-center py-10 text-gray-400 text-xs">Aucun établissement dans ce filtre.</td>
                                    </tr>
                                ) : filtered.map(school => (
                                    <tr key={school.id} className={`hover:bg-gray-50 dark:hover:bg-white/5 transition-colors ${school.is_locked ? 'bg-rose-50/40 dark:bg-rose-950/10' : ''}`}>
                                        <td className="px-4 py-3">
                                            <span className="font-bold text-gray-900 dark:text-white block">{school.name}</span>
                                            <span className="text-gray-400 text-[10px]">{school.city || '—'} • {school.proviseur_name || '—'}</span>
                                        </td>
                                        <td className="px-3 py-3 text-center"><StatusBadge school={school} /></td>
                                        <td className="px-3 py-3 text-right font-bold text-gray-700 dark:text-gray-300">{formatFcfa(school.annual_fee)}</td>
                                        <td className="px-3 py-3 text-right font-black text-emerald-600">{formatFcfa(school.total_paid)}</td>
                                        <td className={`px-3 py-3 text-right font-black ${school.remaining > 0 ? 'text-rose-600' : 'text-gray-300'}`}>
                                            {school.remaining > 0 ? formatFcfa(school.remaining) : '—'}
                                        </td>
                                        <td className={`px-3 py-3 text-center font-mono text-[10px] ${school.is_late ? 'text-rose-600 font-black' : 'text-gray-500'}`}>
                                            {school.deadline_tranche_1 || '—'}
                                        </td>
                                        <td className="px-3 py-3 text-center text-sky-600 font-mono text-[10px]">
                                            {school.manual_unlocked_until || '—'}
                                        </td>
                                        <td className="px-3 py-3 text-center">
                                            <button
                                                onClick={() => setSelected(school)}
                                                className="px-3 py-1.5 rounded-xl bg-gray-900 dark:bg-white text-white dark:text-gray-900 text-[10px] font-black uppercase tracking-wider hover:opacity-80 active:scale-95 transition-all"
                                            >
                                                Gérer
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* NOTE SUSPENSION AUTOMATIQUE */}
                <div className="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-500/20 text-xs text-amber-800 dark:text-amber-300 space-y-1">
                    <p className="font-black uppercase">⚡ Suspension automatique active</p>
                    <p>Lorsqu'une école dépasse son échéance sans paiement, le système <strong>bloque automatiquement</strong> tous les accès
                    (Censeur, Proviseur, Comptable…) à l'exception des <strong>Enseignants</strong> et <strong>Visiteurs</strong>.
                    Seul le Super Admin peut débloquer manuellement via le bouton "Gérer".</p>
                </div>

            </div>

            {/* MODALE ACTION */}
            {selected && <ActionModal school={selected} onClose={() => setSelected(null)} />}
        </AuthenticatedLayout>
    );
}
