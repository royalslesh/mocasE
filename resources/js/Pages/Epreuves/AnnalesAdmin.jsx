import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function AnnalesAdmin({ auth, epreuves, schools, filters }) {

    const handleFilter = (key, value) => {
        router.get(route('epreuves.annales.admin'), { ...filters, [key]: value }, { preserveState: true });
    };

    const sequenceLabel = (seq) => ['', 'Séq. 1', 'Séq. 2', 'Séq. 3', 'Séq. 4', 'Séq. 5', 'Séq. 6'][seq] || `Séq. ${seq}`;

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1 flex-wrap">
                            <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300">
                                👑 Super Admin
                            </span>
                            <span className="text-xs text-gray-500 font-medium">· Annales globales</span>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Annales — Tous les établissements
                        </h2>
                        <p className="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                            {epreuves.total} épreuve(s) validée(s) au total
                        </p>
                    </div>
                </div>
            }
        >
            <Head title="Annales Globales — Super Admin" />

            <div className="py-6 sm:py-8">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

                    {/* Filtres */}
                    <div className="bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 sm:p-5">
                        <div className="flex flex-wrap gap-3 items-end">
                            <div className="flex-1 min-w-[180px]">
                                <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Établissement</label>
                                <select
                                    value={filters?.school_id || ''}
                                    onChange={(e) => handleFilter('school_id', e.target.value)}
                                    className="w-full text-sm rounded-lg border border-gray-200 dark:border-white/15 bg-gray-50 dark:bg-white/5 text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-rose-400"
                                >
                                    <option value="">Tous les établissements</option>
                                    {schools.map((s) => (
                                        <option key={s.id} value={s.id}>{s.name}</option>
                                    ))}
                                </select>
                            </div>
                            <div className="min-w-[120px]">
                                <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Séquence</label>
                                <select
                                    value={filters?.sequence || ''}
                                    onChange={(e) => handleFilter('sequence', e.target.value)}
                                    className="w-full text-sm rounded-lg border border-gray-200 dark:border-white/15 bg-gray-50 dark:bg-white/5 text-gray-900 dark:text-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-rose-400"
                                >
                                    <option value="">Toutes</option>
                                    {[1,2,3,4,5,6].map((s) => (
                                        <option key={s} value={s}>{sequenceLabel(s)}</option>
                                    ))}
                                </select>
                            </div>
                            {(filters?.school_id || filters?.sequence) && (
                                <button
                                    onClick={() => router.get(route('epreuves.annales.admin'))}
                                    className="px-4 py-2 text-xs font-bold rounded-lg bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/20 transition-all"
                                >
                                    ✕ Réinitialiser
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Tableau */}
                    {epreuves.data.length === 0 ? (
                        <div className="text-center py-16">
                            <div className="text-5xl mb-4">📭</div>
                            <p className="text-gray-500 dark:text-gray-400 text-sm">Aucune épreuve validée.</p>
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto rounded-2xl border border-gray-200 dark:border-white/10">
                                <table className="w-full min-w-[700px] text-sm">
                                    <thead>
                                        <tr className="bg-gray-50 dark:bg-white/5 border-b border-gray-200 dark:border-white/10">
                                            <th className="text-left px-4 py-3 font-black text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Établissement</th>
                                            <th className="text-left px-4 py-3 font-black text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Épreuve</th>
                                            <th className="text-left px-4 py-3 font-black text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Classe</th>
                                            <th className="text-left px-4 py-3 font-black text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Matière</th>
                                            <th className="text-left px-4 py-3 font-black text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider">Séq.</th>
                                            <th className="px-4 py-3 font-black text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wider text-center">PDF</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100 dark:divide-white/5 bg-white dark:bg-transparent">
                                        {epreuves.data.map((ep) => (
                                            <tr key={ep.id} className="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                                                <td className="px-4 py-3 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap font-semibold">{ep.school?.name}</td>
                                                <td className="px-4 py-3">
                                                    <span className="text-sm font-semibold text-gray-900 dark:text-white line-clamp-1">{ep.titre}</span>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">{ep.classe?.nom}</td>
                                                <td className="px-4 py-3 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">{ep.matiere?.nom}</td>
                                                <td className="px-4 py-3 whitespace-nowrap">
                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                                        {sequenceLabel(ep.sequence)}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-center">
                                                    <div className="flex items-center justify-center gap-2">
                                                        <a
                                                            href={route('epreuves.pdf', { id: ep.id, mode: 'sujet' })}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-100 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 text-xs font-bold hover:bg-blue-200 transition-all"
                                                        >
                                                            📄 Sujet
                                                        </a>
                                                        <a
                                                            href={route('epreuves.pdf', { id: ep.id, mode: 'corrige' })}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold hover:bg-emerald-200 transition-all"
                                                        >
                                                            ✅ Corrigé
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* Pagination */}
                            {epreuves.last_page > 1 && (
                                <div className="flex justify-center gap-2 flex-wrap">
                                    {epreuves.links.map((link, i) => (
                                        link.url ? (
                                            <button key={i}
                                                onClick={() => router.get(link.url, filters, { preserveState: true })}
                                                className={`px-3 py-1.5 rounded-lg text-xs font-bold transition-all ${link.active ? 'bg-rose-600 text-white' : 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-white/20'}`}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ) : (
                                            <span key={i} className="px-3 py-1.5 text-xs font-bold text-gray-300 dark:text-gray-600"
                                                dangerouslySetInnerHTML={{ __html: link.label }} />
                                        )
                                    ))}
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
