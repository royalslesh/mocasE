import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const CATEGORY_THEMES = {
    finance: {
        label: 'Finances & Caisse',
        badge: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800',
        dot: 'bg-emerald-500',
        icon: (
            <svg className="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        ),
    },
    notes: {
        label: 'Notes & Bulletins',
        badge: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800',
        dot: 'bg-amber-500',
        icon: (
            <svg className="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
        ),
    },
    inscriptions: {
        label: 'Inscriptions & Élèves',
        badge: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-800',
        dot: 'bg-blue-500',
        icon: (
            <svg className="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197" />
            </svg>
        ),
    },
    securite: {
        label: 'Sécurité & Accès',
        badge: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-800',
        dot: 'bg-rose-500',
        icon: (
            <svg className="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 17c-.77 1.333.192 3 1.732 3z" />
            </svg>
        ),
    },
    configuration: {
        label: 'Configuration & Tarifs',
        badge: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-400 dark:border-indigo-800',
        dot: 'bg-indigo-500',
        icon: (
            <svg className="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            </svg>
        ),
    },
};

export default function AuditLogsIndex({ school, logs, stats = {}, allowedCategories = [], filters = {}, userRole }) {
    const [selectedCategory, setSelectedCategory] = useState(filters.category || '');
    const [selectedPeriode, setSelectedPeriode] = useState(filters.periode || 'tous');
    const [search, setSearch] = useState(filters.search || '');
    const [activeDetailLog, setActiveDetailLog] = useState(null);

    const applyFilters = (newCategory, newPeriode, newSearch) => {
        router.get(
            route('audit.index'),
            {
                category: newCategory || undefined,
                periode: newPeriode !== 'tous' ? newPeriode : undefined,
                search: newSearch || undefined,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleCategoryClick = (cat) => {
        const nextCat = selectedCategory === cat ? '' : cat;
        setSelectedCategory(nextCat);
        applyFilters(nextCat, selectedPeriode, search);
    };

    const handlePeriodeChange = (p) => {
        setSelectedPeriode(p);
        applyFilters(selectedCategory, p, search);
    };

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        applyFilters(selectedCategory, selectedPeriode, search);
    };

    const getRoleBadge = (role) => {
        const map = {
            super_admin: 'Super Admin',
            proviseur: 'Proviseur',
            vice_principal: 'Vice-Principal',
            censeur: 'Censeur',
            comptable: 'Comptable',
            surveillant: 'Surveillant',
        };
        return map[role] || role;
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">
                            Journal d'Audit & Non-Répudiation
                        </h2>
                        <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            {school?.name} · Traçabilité horodatée et infalsifiable des opérations sensibles
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <a
                            href={route('audit.excel', {
                                category: selectedCategory || undefined,
                                periode: selectedPeriode !== 'tous' ? selectedPeriode : undefined,
                                search: search || undefined,
                            })}
                            className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700 hover:bg-emerald-100 transition-all"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Exporter Excel (.xlsx)
                        </a>
                        <div className="text-xs font-mono text-gray-500 bg-gray-100 dark:bg-gray-800 px-3.5 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700">
                            Profil actif : <strong className="text-gray-800 dark:text-gray-200">{getRoleBadge(userRole)}</strong>
                        </div>
                    </div>
                </div>
            }
        >
            <Head title="Journal d'Audit & Traçabilité" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

                {/* ONGLETS DES CATÉGORIES (CLOISONNÉES SELON RÔLE) */}
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        onClick={() => handleCategoryClick('')}
                        className={`px-4 py-2 text-xs font-bold rounded-xl border transition-all ${
                            !selectedCategory
                                ? 'bg-gray-900 text-white border-gray-900 dark:bg-white dark:text-gray-900 dark:border-white shadow-sm'
                                : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-50'
                        }`}
                    >
                        Toutes les actions ({stats.total || 0})
                    </button>

                    {allowedCategories.map((catKey) => {
                        const theme = CATEGORY_THEMES[catKey];
                        if (!theme) return null;
                        const count = stats[catKey] || 0;
                        const isSelected = selectedCategory === catKey;

                        return (
                            <button
                                key={catKey}
                                onClick={() => handleCategoryClick(catKey)}
                                className={`inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-xl border transition-all ${
                                    isSelected
                                        ? `${theme.badge} shadow-sm ring-2 ring-current`
                                        : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-50'
                                }`}
                            >
                                {theme.icon}
                                <span>{theme.label}</span>
                                <span className="text-[11px] opacity-75 font-mono">({count})</span>
                            </button>
                        );
                    })}
                </div>

                {/* BARRE DE RECHERCHE ET PÉRIODE */}
                <div className="bg-white dark:bg-gray-800 rounded-2xl p-4 border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    {/* Filtre Période */}
                    <div className="flex items-center gap-1.5 bg-gray-100 dark:bg-gray-750 p-1 rounded-xl">
                        {[
                            { value: 'aujourd_hui', label: "Aujourd'hui" },
                            { value: '7_jours', label: '7 derniers jours' },
                            { value: '30_jours', label: '30 derniers jours' },
                            { value: 'tous', label: 'Tout l\'historique' },
                        ].map((p) => (
                            <button
                                key={p.value}
                                onClick={() => handlePeriodeChange(p.value)}
                                className={`px-3 py-1.5 text-xs font-bold rounded-lg transition-all ${
                                    selectedPeriode === p.value
                                        ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-sm'
                                        : 'text-gray-500 hover:text-gray-900 dark:hover:text-white'
                                }`}
                            >
                                {p.label}
                            </button>
                        ))}
                    </div>

                    {/* Recherche par mot clé */}
                    <form onSubmit={handleSearchSubmit} className="relative w-full sm:w-80">
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Rechercher par auteur, matricule, reçu..."
                            className="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white pl-9 pr-4 py-2 text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        />
                        <svg className="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </form>
                </div>

                {/* LISTE DES LOGS D'AUDIT */}
                <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-750 text-xs text-gray-500 uppercase font-bold tracking-wider">
                                    <th className="px-5 py-3 w-44">Date & Heure</th>
                                    <th className="px-5 py-3 w-40">Catégorie</th>
                                    <th className="px-5 py-3 w-52">Auteur / Habilitation</th>
                                    <th className="px-5 py-3">Description & Détails de l'Action</th>
                                    <th className="px-5 py-3 w-32 text-right">Adresse IP</th>
                                    <th className="px-5 py-3 w-24 text-center">Données</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                                {logs.data.length === 0 ? (
                                    <tr>
                                        <td colSpan="6" className="px-5 py-12 text-center text-gray-400">
                                            Aucun enregistrement d'audit pour les critères sélectionnés.
                                        </td>
                                    </tr>
                                ) : (
                                    logs.data.map((l) => {
                                        const theme = CATEGORY_THEMES[l.category] || CATEGORY_THEMES.finance;
                                        return (
                                            <tr key={l.id} className="hover:bg-gray-50 dark:hover:bg-gray-750/50 transition-colors">
                                                {/* Date & Heure précise */}
                                                <td className="px-5 py-3.5 text-xs font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                                    {l.created_at}
                                                </td>

                                                {/* Catégorie */}
                                                <td className="px-5 py-3.5">
                                                    <span className={`inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border ${theme.badge}`}>
                                                        <span className={`w-1.5 h-1.5 rounded-full ${theme.dot}`} />
                                                        {theme.label}
                                                    </span>
                                                </td>

                                                {/* Auteur & Rôle */}
                                                <td className="px-5 py-3.5">
                                                    <div className="font-bold text-gray-900 dark:text-white text-xs">
                                                        {l.user_name}
                                                    </div>
                                                    <div className="text-[11px] text-gray-400">
                                                        {getRoleBadge(l.user_role)}
                                                    </div>
                                                </td>

                                                {/* Description */}
                                                <td className="px-5 py-3.5 text-xs text-gray-800 dark:text-gray-200">
                                                    <div className="font-medium">{l.description}</div>
                                                    {l.target_label && (
                                                        <span className="inline-block mt-1 font-mono text-[11px] text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded">
                                                            Cible : {l.target_label}
                                                        </span>
                                                    )}
                                                </td>

                                                {/* IP */}
                                                <td className="px-5 py-3.5 text-right font-mono text-[11px] text-gray-400 whitespace-nowrap">
                                                    {l.ip_address || '—'}
                                                </td>

                                                {/* Détail / Snapshot Diff */}
                                                <td className="px-5 py-3.5 text-center">
                                                    {(l.old_values || l.new_values) ? (
                                                        <button
                                                            onClick={() => setActiveDetailLog(l)}
                                                            className="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:underline"
                                                        >
                                                            Inspecter
                                                        </button>
                                                    ) : (
                                                        <span className="text-gray-300 text-xs">—</span>
                                                    )}
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {logs.links && logs.links.length > 3 && (
                        <div className="px-5 py-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
                            <div className="text-xs text-gray-400">
                                Affichage de {logs.from || 0} à {logs.to || 0} sur {logs.total || 0} entrées
                            </div>
                            <div className="flex items-center gap-1">
                                {logs.links.map((link, idx) => (
                                    <button
                                        key={idx}
                                        onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                                        disabled={!link.url}
                                        className={`px-3 py-1 text-xs rounded-lg font-bold transition-all ${
                                            link.active
                                                ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900'
                                                : link.url
                                                ? 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'
                                                : 'text-gray-300 dark:text-gray-600 cursor-not-allowed'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>

            </div>

            {/* MODAL INSPECTION DES DONNÉES / VALEURS DIFF */}
            {activeDetailLog && (
                <div className="fixed inset-0 overflow-y-auto z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
                    <div className="bg-white dark:bg-gray-800 rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-gray-200 dark:border-gray-700 space-y-4">
                        <div className="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                            <div>
                                <h3 className="font-black text-sm uppercase tracking-wider text-gray-900 dark:text-white">
                                    Détails de l'Action & Snapshot des Données
                                </h3>
                                <p className="text-xs text-gray-400 font-mono mt-0.5">
                                    Enregistré le {activeDetailLog.created_at} par {activeDetailLog.user_name}
                                </p>
                            </div>
                            <button
                                onClick={() => setActiveDetailLog(null)}
                                className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                            >
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div className="space-y-3 text-xs">
                            <div className="p-3 bg-gray-50 dark:bg-gray-750 rounded-xl">
                                <div className="font-bold text-gray-500 uppercase tracking-wider mb-1">Description</div>
                                <div className="text-gray-800 dark:text-gray-200">{activeDetailLog.description}</div>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                                {activeDetailLog.old_values && (
                                    <div className="p-3 bg-rose-50/50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/50 rounded-xl">
                                        <div className="font-bold text-rose-700 dark:text-rose-400 uppercase tracking-wider mb-2">
                                            Valeurs Précédentes (Avant)
                                        </div>
                                        <pre className="font-mono text-[11px] overflow-x-auto text-gray-700 dark:text-gray-300">
                                            {JSON.stringify(activeDetailLog.old_values, null, 2)}
                                        </pre>
                                    </div>
                                )}

                                {activeDetailLog.new_values && (
                                    <div className="p-3 bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/50 rounded-xl">
                                        <div className="font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider mb-2">
                                            Nouvelles Valeurs (Après)
                                        </div>
                                        <pre className="font-mono text-[11px] overflow-x-auto text-gray-700 dark:text-gray-300">
                                            {JSON.stringify(activeDetailLog.new_values, null, 2)}
                                        </pre>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="flex justify-end pt-3">
                            <button
                                onClick={() => setActiveDetailLog(null)}
                                className="px-5 py-2 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl"
                            >
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
