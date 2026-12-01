import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function Index({ auth, epreuves, classes, matieres, filters, isTeacher }) {
    const [deletingId, setDeletingId] = useState(null);

    const handleFilterChange = (key, value) => {
        router.get(route('epreuves.index'), {
            ...filters,
            [key]: value,
        }, { preserveState: true });
    };

    const handleDelete = (epreuve) => {
        if (!confirm(`Supprimer définitivement l'épreuve "${epreuve.titre}" ? Cette action est irréversible.`)) return;
        setDeletingId(epreuve.id);
        router.delete(route('epreuves.destroy', epreuve.id), {
            onFinish: () => setDeletingId(null),
        });
    };

    const getStatutBadge = (statut) => {
        switch (statut) {
            case 'valide':
                return (
                    <span className="px-2.5 py-1 text-[11px] font-black rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                        Validée
                    </span>
                );
            case 'en_attente':
                return (
                    <span className="px-2.5 py-1 text-[11px] font-black rounded-full bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                        En attente
                    </span>
                );
            default:
                return (
                    <span className="px-2.5 py-1 text-[11px] font-black rounded-full bg-gray-100 text-gray-800 dark:bg-white/10 dark:text-gray-300">
                        Brouillon
                    </span>
                );
        }
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300">
                                Pédagogie & Évaluations
                            </span>
                            <span className="text-gray-400 text-xs">•</span>
                            <span className="text-xs text-gray-500 font-medium">Banque d'Épreuves APC</span>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Gestion des Épreuves & Examens
                        </h2>
                    </div>

                    <Link
                        href={route('epreuves.create')}
                        className="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all self-start sm:self-auto"
                    >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 4v16m8-8H4" />
                        </svg>
                        + Composer une Épreuve
                    </Link>
                </div>
            }
        >
            <Head title="Banque des Épreuves" />

            <div className="max-w-7xl mx-auto space-y-6 pb-12">
                {/* ── FILTRES ── */}
                <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-4 shadow-sm flex flex-wrap items-center gap-4 text-xs">
                    <div>
                        <label className="text-[10px] font-black uppercase tracking-wider text-gray-400 block mb-1">Classe</label>
                        <select
                            value={filters?.classe_id || ''}
                            onChange={(e) => handleFilterChange('classe_id', e.target.value)}
                            className="text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white py-1.5 px-3"
                        >
                            <option value="">Toutes les classes</option>
                            {classes.map(c => (
                                <option key={c.id} value={c.id}>{c.nom}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="text-[10px] font-black uppercase tracking-wider text-gray-400 block mb-1">Matière</label>
                        <select
                            value={filters?.matiere_id || ''}
                            onChange={(e) => handleFilterChange('matiere_id', e.target.value)}
                            className="text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white py-1.5 px-3"
                        >
                            <option value="">Toutes les matières</option>
                            {matieres.map(m => (
                                <option key={m.id} value={m.id}>{m.nom}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="text-[10px] font-black uppercase tracking-wider text-gray-400 block mb-1">Statut</label>
                        <select
                            value={filters?.statut || ''}
                            onChange={(e) => handleFilterChange('statut', e.target.value)}
                            className="text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white py-1.5 px-3"
                        >
                            <option value="">Tous les statuts</option>
                            <option value="brouillon">Brouillon</option>
                            <option value="en_attente">En attente de validation</option>
                            <option value="valide">Validée</option>
                        </select>
                    </div>
                </div>

                {/* ── LISTE DES ÉPREUVES ── */}
                {epreuves.data.length === 0 ? (
                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-12 text-center">
                        <div className="w-16 h-16 rounded-2xl bg-purple-500/10 text-purple-600 flex items-center justify-center mx-auto mb-4">
                            <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 className="text-lg font-black text-gray-900 dark:text-white mb-2">
                            Aucune épreuve trouvée
                        </h3>
                        <p className="text-xs text-gray-500 max-w-md mx-auto mb-6">
                            Commencez par composer votre première épreuve d'évaluation avec notre éditeur dynamique de sujets et de corrigés.
                        </p>
                        <Link
                            href={route('epreuves.create')}
                            className="px-5 py-2.5 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 inline-block"
                        >
                            + Composer une Épreuve
                        </Link>
                    </div>
                ) : (
                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl overflow-hidden shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b border-gray-100 dark:border-white/5 text-[10px] uppercase font-black text-gray-400 tracking-wider bg-gray-50/50 dark:bg-slate-800/40">
                                        <th className="py-3 px-5">Épreuve / Discipline</th>
                                        <th className="py-3 px-5">Classe & Séquence</th>
                                        <th className="py-3 px-5">Enseignant</th>
                                        <th className="py-3 px-5">Durée / Coef</th>
                                        <th className="py-3 px-5 text-center">Statut</th>
                                        <th className="py-3 px-5 text-center">Corrigé</th>
                                        <th className="py-3 px-5 text-right">Téléchargements & Actions</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100 dark:divide-white/5">
                                    {epreuves.data.map((epreuve) => (
                                        <tr key={epreuve.id} className="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                            {/* Titre & Matière */}
                                            <td className="py-4 px-5">
                                                <div className="font-extrabold text-gray-900 dark:text-white text-sm">
                                                    {epreuve.titre}
                                                </div>
                                                <div className="text-emerald-600 dark:text-emerald-400 font-bold text-xs">
                                                    {epreuve.matiere?.nom || '—'}
                                                </div>
                                            </td>

                                            {/* Classe & Séquence */}
                                            <td className="py-4 px-5">
                                                <div className="font-bold text-gray-900 dark:text-white">
                                                    {epreuve.classe?.nom || '—'}
                                                </div>
                                                <div className="text-gray-400 text-[11px]">
                                                    Séquence {epreuve.sequence} (Trim {epreuve.trimestre})
                                                </div>
                                            </td>

                                            {/* Enseignant */}
                                            <td className="py-4 px-5 font-semibold text-gray-700 dark:text-gray-300">
                                                {epreuve.teacher?.name || '—'}
                                            </td>

                                            {/* Durée & Coef */}
                                            <td className="py-4 px-5">
                                                <div className="font-bold text-gray-800 dark:text-gray-200">
                                                    {epreuve.duree}
                                                </div>
                                                <div className="text-gray-400 text-[11px]">
                                                    Coef : {epreuve.coefficient}
                                                </div>
                                            </td>

                                            {/* Statut */}
                                            <td className="py-4 px-5 text-center">
                                                {getStatutBadge(epreuve.statut)}
                                            </td>

                                            {/* Corrigé complet ? */}
                                            <td className="py-4 px-5 text-center">
                                                {epreuve.corrige_complet ? (
                                                    <span className="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                                        Saisi
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 text-[11px] font-bold text-amber-500">
                                                        Incomplet
                                                    </span>
                                                )}
                                            </td>

                                            {/* Actions */}
                                            <td className="py-4 px-5 text-right">
                                                <div className="flex items-center justify-end gap-2">
                                                    {/* Téléchargement PDF Sujet */}
                                                    <a
                                                        href={route('epreuves.pdf', { id: epreuve.id, mode: 'sujet' })}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-white/10 dark:hover:bg-white/20 text-gray-800 dark:text-gray-200 transition-colors"
                                                        title="Télécharger l'épreuve élève en PDF"
                                                    >
                                                        PDF Sujet
                                                    </a>

                                                    {/* Téléchargement PDF Corrigé */}
                                                    <a
                                                        href={route('epreuves.pdf', { id: epreuve.id, mode: 'corrige' })}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 transition-colors"
                                                        title="Télécharger le guide du correcteur en PDF"
                                                    >
                                                        PDF Corrigé
                                                    </a>

                                                    {/* Bouton Éditer */}
                                                    <Link
                                                        href={route('epreuves.edit', epreuve.id)}
                                                        className="px-3 py-1 text-[11px] font-black rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm"
                                                    >
                                                        Éditer
                                                    </Link>

                                                    {/* Bouton Supprimer — uniquement si brouillon ou par admin */}
                                                    {(epreuve.statut === 'brouillon' || auth.user?.role === 'super_admin') && (
                                                        <button
                                                            onClick={() => handleDelete(epreuve)}
                                                            disabled={deletingId === epreuve.id}
                                                            className="p-1 text-gray-400 hover:text-red-500 rounded-lg transition-colors disabled:opacity-50"
                                                            title="Supprimer cette épreuve"
                                                        >
                                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                            </svg>
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* ── PAGINATION ── */}
                {epreuves.last_page > 1 && (
                    <div className="flex items-center justify-between mt-4 px-1">
                        <p className="text-xs text-gray-500 font-medium">
                            {epreuves.from}–{epreuves.to} sur <strong>{epreuves.total}</strong> épreuve(s)
                        </p>
                        <div className="flex items-center gap-1">
                            {epreuves.links.map((link, i) => (
                                link.url ? (
                                    <Link
                                        key={i}
                                        href={link.url}
                                        preserveState
                                        className={`px-3 py-1 text-xs font-bold rounded-lg transition-colors ${
                                            link.active
                                                ? 'bg-emerald-600 text-white shadow-sm'
                                                : 'bg-white dark:bg-slate-800 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/10'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ) : (
                                    <span
                                        key={i}
                                        className="px-3 py-1 text-xs font-bold text-gray-300 dark:text-gray-600"
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                )
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
