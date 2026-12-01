import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const formatFCFA = (n) => new Intl.NumberFormat('fr-FR').format(n || 0) + ' FCFA';

export default function EtatFinancierIndex({ school, classes = [], eleves = [], filters = {}, kpis = {}, userRole }) {
    const [selectedClasse, setSelectedClasse] = useState(filters.classe_id || '');
    const [selectedStatut, setSelectedStatut] = useState(filters.statut || 'tous');
    const [searchQuery, setSearchQuery] = useState('');

    const handleFilterChange = (newClasse, newStatut) => {
        setSelectedClasse(newClasse);
        setSelectedStatut(newStatut);
        router.get(
            route('finances.etat_financier'),
            {
                classe_id: newClasse || undefined,
                statut: newStatut !== 'tous' ? newStatut : undefined,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handlePrint = () => {
        const params = new URLSearchParams();
        if (selectedClasse) params.append('classe_id', selectedClasse);
        if (selectedStatut && selectedStatut !== 'tous') params.append('statut', selectedStatut);
        window.open(`${route('finances.etat_financier.print')}?${params.toString()}`, '_blank');
    };

    const handleExportExcel = () => {
        const params = new URLSearchParams();
        if (selectedClasse) params.append('classe_id', selectedClasse);
        if (selectedStatut && selectedStatut !== 'tous') params.append('statut', selectedStatut);
        window.location.href = `${route('finances.etat_financier.excel')}?${params.toString()}`;
    };

    // Filtrage local en temps réel sur la recherche textuelle
    const filteredEleves = eleves.filter((e) => {
        if (!searchQuery) return true;
        const q = searchQuery.toLowerCase();
        return (
            (e.nom && e.nom.toLowerCase().includes(q)) ||
            (e.prenom && e.prenom.toLowerCase().includes(q)) ||
            (e.matricule && e.matricule.toLowerCase().includes(q)) ||
            (e.classe && e.classe.toLowerCase().includes(q))
        );
    });

    const getStatusBadge = (e) => {
        if (e.total_paye > 0 && e.reste_a_payer === 0) {
            return (
                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    Soldé
                </span>
            );
        }
        if (e.total_paye > 0) {
            return (
                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                    Avance
                </span>
            );
        }
        return (
            <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                Non Acquitté
            </span>
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">
                            État Financier & Recouvrement
                        </h2>
                        <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            {school?.name} · Année Académique {school?.academic_year || '2025/2026'}
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2.5">
                        <button
                            onClick={handleExportExcel}
                            className="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs font-black uppercase tracking-widest rounded-xl border-2 border-emerald-500 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 transition-all active:scale-95"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Exporter Excel (.xlsx)
                        </button>
                        <button
                            onClick={handlePrint}
                            className="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs font-black uppercase tracking-widest text-white rounded-xl shadow-md transition-all hover:opacity-90 active:scale-95 bg-emerald-600 hover:bg-emerald-700"
                        >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Imprimer l'État Officiel
                        </button>
                    </div>
                </div>
            }
        >
            <Head title="État Financier des Élèves" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

                {/* KPI CARDS */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-200 dark:border-gray-700 shadow-sm">
                        <div className="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Exigible</div>
                        <div className="text-xl font-black text-gray-900 dark:text-white mt-2">
                            {formatFCFA(kpis.total_attendu)}
                        </div>
                        <div className="text-xs text-gray-500 mt-1">{kpis.nb_eleves} élèves répertoriés</div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-200 dark:border-gray-700 shadow-sm">
                        <div className="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Total Recouvré</div>
                        <div className="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-2">
                            {formatFCFA(kpis.total_recouvre)}
                        </div>
                        <div className="text-xs text-gray-500 mt-1">Montant déjà encaissé</div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-200 dark:border-gray-700 shadow-sm">
                        <div className="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wider">Reste à Recouvrer</div>
                        <div className="text-xl font-black text-rose-600 dark:text-rose-400 mt-2">
                            {formatFCFA(kpis.reste_total)}
                        </div>
                        <div className="text-xs text-gray-500 mt-1">Impayés globaux</div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-200 dark:border-gray-700 shadow-sm">
                        <div className="text-xs font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider">Taux de Recouvrement</div>
                        <div className="text-xl font-black text-blue-600 dark:text-blue-400 mt-2">
                            {kpis.taux_global || 0} %
                        </div>
                        <div className="w-full bg-gray-100 dark:bg-gray-700 h-1.5 rounded-full mt-2 overflow-hidden">
                            <div className="bg-blue-600 h-full rounded-full" style={{ width: `${Math.min(100, kpis.taux_global || 0)}%` }} />
                        </div>
                    </div>
                </div>

                {/* BARRE DE FILTRES */}
                <div className="bg-white dark:bg-gray-800 rounded-2xl p-5 border border-gray-200 dark:border-gray-700 shadow-sm space-y-4">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {/* Classe */}
                        <div>
                            <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Classe
                            </label>
                            <select
                                value={selectedClasse}
                                onChange={(e) => handleFilterChange(e.target.value, selectedStatut)}
                                className="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            >
                                <option value="">Toutes les classes</option>
                                {classes.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.nom} {c.section ? `(${c.section})` : ''}
                                    </option>
                                ))}
                            </select>
                        </div>

                        {/* Statut financier */}
                        <div>
                            <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Situation financière
                            </label>
                            <select
                                value={selectedStatut}
                                onChange={(e) => handleFilterChange(selectedClasse, e.target.value)}
                                className="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            >
                                <option value="tous">Tous les élèves</option>
                                <option value="non_acquitte">Non acquittés (0 FCFA versé)</option>
                                <option value="avance">Avance (Paiement partiel)</option>
                                <option value="solde">Soldés (100% réglé)</option>
                            </select>
                        </div>

                        {/* Recherche directe */}
                        <div>
                            <label className="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1.5">
                                Recherche rapide
                            </label>
                            <div className="relative">
                                <input
                                    type="text"
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    placeholder="Nom, prénom, matricule..."
                                    className="w-full rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white pl-10 pr-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                                />
                                <svg className="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {/* TABLEAU DES ÉLÈVES */}
                <div className="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                    <div className="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                        <div className="font-bold text-sm text-gray-800 dark:text-gray-100">
                            Liste des élèves ({filteredEleves.length})
                        </div>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-750 text-xs text-gray-500 uppercase font-bold tracking-wider">
                                    <th className="px-5 py-3">Matricule</th>
                                    <th className="px-5 py-3">Nom & Prénom(s)</th>
                                    <th className="px-5 py-3">Classe</th>
                                    <th className="px-5 py-3 text-right">Total Exigible</th>
                                    <th className="px-5 py-3 text-right">Somme Versée</th>
                                    <th className="px-5 py-3 text-right">Reste à Payer</th>
                                    <th className="px-5 py-3 text-center">Statut</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                                {filteredEleves.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="px-5 py-12 text-center text-gray-400">
                                            Aucun élève trouvé pour ces critères.
                                        </td>
                                    </tr>
                                ) : (
                                    filteredEleves.map((e) => (
                                        <tr key={e.id} className="hover:bg-gray-50 dark:hover:bg-gray-750/50 transition-colors">
                                            <td className="px-5 py-3.5 font-bold text-gray-500 text-xs">
                                                {e.matricule || '—'}
                                            </td>
                                            <td className="px-5 py-3.5 font-bold text-gray-900 dark:text-white">
                                                {e.nom.toUpperCase()} {e.prenom}
                                            </td>
                                            <td className="px-5 py-3.5 text-gray-600 dark:text-gray-300">
                                                {e.classe}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-medium text-gray-600 dark:text-gray-300">
                                                {formatFCFA(e.total_exigible)}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-bold text-emerald-600 dark:text-emerald-400">
                                                {formatFCFA(e.total_paye)}
                                            </td>
                                            <td className="px-5 py-3.5 text-right font-bold">
                                                <span className={e.reste_a_payer > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'}>
                                                    {formatFCFA(e.reste_a_payer)}
                                                </span>
                                            </td>
                                            <td className="px-5 py-3.5 text-center">
                                                {getStatusBadge(e)}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </AuthenticatedLayout>
    );
}
