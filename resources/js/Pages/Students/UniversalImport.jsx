import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import axios from 'axios';

export default function UniversalImport({ auth, classes = [] }) {
    const [file, setFile] = useState(null);
    const [analyzing, setAnalyzing] = useState(false);
    const [analysisResult, setAnalysisResult] = useState(null);
    const [mapping, setMapping] = useState({});
    const [selectedClasseId, setSelectedClasseId] = useState('');
    const [importing, setImporting] = useState(false);
    const [importSuccess, setImportSuccess] = useState(null);
    const [errorMessage, setErrorMessage] = useState(null);

    // Champs cibles disponibles dans MOCAS
    const targetFields = [
        { key: 'ignore', label: '— Ignorer cette colonne —', color: 'text-gray-400' },
        { key: 'nom', label: 'Nom de famille', required: true, color: 'text-emerald-600 font-bold' },
        { key: 'prenom', label: 'Prénom(s)', color: 'text-emerald-600' },
        { key: 'nom_complet', label: 'Nom complet (Nom + Prénom réunis)', color: 'text-sky-600 font-bold' },
        { key: 'matricule', label: 'Matricule / Identifiant', color: 'text-purple-600 font-mono' },
        { key: 'sexe', label: 'Sexe (M / F)', color: 'text-amber-600' },
        { key: 'date_naissance', label: 'Date de naissance', color: 'text-indigo-600' },
        { key: 'lieu_naissance', label: 'Lieu de naissance', color: 'text-indigo-600' },
        { key: 'classe', label: 'Classe (ex: 6è, 5è A...)', color: 'text-rose-600 font-bold' },
        { key: 'parent_phone', label: 'Téléphone du parent / tuteur', color: 'text-teal-600' },
        { key: 'parent_name', label: 'Nom du parent / tuteur', color: 'text-teal-600' },
        { key: 'adresse', label: 'Adresse / Quartier', color: 'text-gray-600' },
        { key: 'statut', label: 'Statut (Nouveau / Redoublant)', color: 'text-gray-600' },
    ];

    const handleFileChange = (e) => {
        const selected = e.target.files[0];
        if (selected) {
            setFile(selected);
            setAnalysisResult(null);
            setImportSuccess(null);
            setErrorMessage(null);
        }
    };

    // Étape 1 : Analyse intelligente du fichier
    const handleAnalyze = async (e) => {
        e.preventDefault();
        if (!file) return;

        setAnalyzing(true);
        setErrorMessage(null);

        const formData = new FormData();
        formData.append('file', file);

        try {
            const res = await axios.post(route('students.universal_import.analyze'), formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });

            if (res.data.success) {
                setAnalysisResult(res.data);

                // Initialiser le mapping avec la proposition automatique
                const initialMap = {};
                res.data.headers.forEach((header) => {
                    // Trouver si une détection auto a ciblé cette colonne
                    let matchedKey = 'ignore';
                    for (const [targetKey, sourceCol] of Object.entries(res.data.mapping)) {
                        if (sourceCol === header) {
                            matchedKey = targetKey;
                            break;
                        }
                    }
                    initialMap[header] = matchedKey;
                });
                setMapping(initialMap);
            }
        } catch (err) {
            setErrorMessage(err.response?.data?.message || "Erreur lors de l'analyse du fichier.");
        } finally {
            setAnalyzing(false);
        }
    };

    // Modification d'un champ de mapping par l'utilisateur
    const handleFieldChange = (header, targetKey) => {
        setMapping(prev => ({
            ...prev,
            [header]: targetKey
        }));
    };

    // Étape 2 : Lancement de l'importation finale
    const handleExecuteImport = async () => {
        setImporting(true);
        setErrorMessage(null);

        // Inverser la map pour le backend : { target_key: header_name }
        const formattedMap = {};
        for (const [header, targetKey] of Object.entries(mapping)) {
            if (targetKey !== 'ignore') {
                formattedMap[targetKey] = header;
            }
        }

        try {
            const res = await axios.post(route('students.universal_import.execute'), {
                mapping: formattedMap,
                classe_id: selectedClasseId || null
            });

            if (res.data.success) {
                setImportSuccess(res.data);
                setAnalysisResult(null);
                setFile(null);
            }
        } catch (err) {
            setErrorMessage(err.response?.data?.message || "Erreur lors de l'exécution de l'importation.");
        } finally {
            setImporting(false);
        }
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-[0.2em] mb-1" style={{ color: 'var(--primary-color)' }}>
                            Module Intelligent d'Importation
                        </p>
                        <h2 className="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white leading-tight">
                            Importation Universelle (SQL, Excel, CSV)
                        </h2>
                    </div>

                    <Link
                        href={route('students.index')}
                        className="px-4 py-2 rounded-2xl text-xs font-bold bg-gray-100 dark:bg-white/5 text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-all flex items-center gap-2"
                    >
                        ← Retour aux Élèves
                    </Link>
                </div>
            }
        >
            <Head title="Importation Universelle de Données" />

            <div className="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">

                {/* MESSAGE D'ERREUR */}
                {errorMessage && (
                    <div className="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-500/20 text-rose-700 dark:text-rose-300 text-xs font-bold">
                        ⚠️ {errorMessage}
                    </div>
                )}

                {/* SUCCÈS DE L'IMPORTATION */}
                {importSuccess && (
                    <div className="p-6 rounded-3xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-200 space-y-3">
                        <div className="flex items-center gap-3">
                            <span className="text-2xl">🎉</span>
                            <div>
                                <h3 className="font-black text-lg">{importSuccess.message}</h3>
                                <p className="text-xs opacity-80">Les données ont été insérées avec succès et sont immédiatement consultables.</p>
                            </div>
                        </div>

                        <div className="flex gap-4 pt-2">
                            <Link
                                href={route('students.index')}
                                className="px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs uppercase tracking-wider shadow-md transition-all"
                            >
                                Voir les Élèves Inscrits
                            </Link>
                            <button
                                onClick={() => setImportSuccess(null)}
                                className="px-4 py-2.5 rounded-2xl border border-emerald-400 text-emerald-800 dark:text-emerald-300 text-xs font-bold"
                            >
                                Importer un autre fichier
                            </button>
                        </div>
                    </div>
                )}

                {/* ── ZONE 1 : CHARGEMENT DU FICHIER (SQL OU EXCEL) ── */}
                {!analysisResult && !importSuccess && (
                    <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 p-8 shadow-sm space-y-6">
                        <div className="max-w-2xl">
                            <h3 className="text-lg font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                1. Choisissez votre fichier de base de données ou tableur
                            </h3>
                            <p className="text-xs text-gray-500 mt-1">
                                Accepte tous les formats : script SQL d'une ancienne BD (<code>.sql</code>), fichiers Microsoft Excel (<code>.xlsx</code>, <code>.xls</code>) ou exports tableurs (<code>.csv</code>).
                            </p>
                        </div>

                        <form onSubmit={handleAnalyze} className="space-y-6">
                            <div className="border-2 border-dashed border-gray-200 dark:border-white/10 rounded-3xl p-8 text-center hover:border-emerald-500 transition-colors">
                                <span className="text-4xl block mb-2">📁</span>
                                <input
                                    type="file"
                                    id="fileUpload"
                                    accept=".sql,.xlsx,.xls,.csv"
                                    onChange={handleFileChange}
                                    className="hidden"
                                />
                                <label
                                    htmlFor="fileUpload"
                                    className="cursor-pointer inline-block px-6 py-3 rounded-2xl bg-gray-900 dark:bg-white text-white dark:text-gray-900 font-black text-xs uppercase tracking-wider shadow-md hover:opacity-90 active:scale-95 transition-all"
                                >
                                    {file ? file.name : "Parcourir vos fichiers (SQL, Excel, CSV)"}
                                </label>
                                {file && (
                                    <p className="text-xs text-emerald-600 font-bold mt-2">
                                        Fichier sélectionné : {file.name} ({(file.size / 1024).toFixed(1)} Ko)
                                    </p>
                                )}
                            </div>

                            <button
                                type="submit"
                                disabled={!file || analyzing}
                                className="w-full py-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-emerald-600/20 disabled:opacity-50 transition-all flex items-center justify-center gap-2"
                            >
                                {analyzing ? "Analyse & Détection Automatique en cours…" : "Analyser & Faire Correspondre les Données →"}
                            </button>
                        </form>
                    </div>
                )}

                {/* ── ZONE 2 : ASSISTANT DE CORRESPONDANCE ET VALIDATION PAR L'UTILISATEUR ── */}
                {analysisResult && (
                    <div className="space-y-6">
                        {/* RECAP DE L'ANALYSE */}
                        <div className="p-6 rounded-3xl bg-white dark:bg-[var(--dark-bg)] border border-gray-100 dark:border-white/5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                            <div>
                                <span className="px-3 py-1 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-700">
                                    Format détecté : {analysisResult.format.toUpperCase()}
                                </span>
                                <h3 className="text-xl font-black text-gray-900 dark:text-white mt-2">
                                    {analysisResult.total_rows} enregistrement(s) trouvé(s)
                                </h3>
                                <p className="text-xs text-gray-400">
                                    Vérifiez et confirmez ci-dessous la correspondance de chaque colonne de votre fichier.
                                </p>
                            </div>

                            {/* Choix d'une classe par défaut */}
                            <div className="sm:w-72">
                                <label className="block text-[10px] font-black uppercase text-gray-400 mb-1">
                                    Classe de destination (si non indiquée par ligne)
                                </label>
                                <select
                                    value={selectedClasseId}
                                    onChange={e => setSelectedClasseId(e.target.value)}
                                    className="w-full rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 px-4 py-2.5 text-xs font-bold text-gray-900 dark:text-white"
                                >
                                    <option value="">Détecter automatiquement via colonne</option>
                                    {classes.map(c => (
                                        <option key={c.id} value={c.id}>{c.nom} ({c.section || 'Général'})</option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        {/* TABLEAU DE CORRESPONDANCE COLONNE PAR COLONNE */}
                        <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2.5rem] border border-gray-100 dark:border-white/5 p-6 sm:p-8 shadow-sm space-y-6">
                            <h4 className="text-base font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                2. Faites correspondre chaque colonne de votre fichier avec MOCAS
                            </h4>

                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                {analysisResult.headers.map((header) => {
                                    const currentSelected = mapping[header] || 'ignore';
                                    const sampleValues = analysisResult.preview_rows
                                        .map(r => r[header])
                                        .filter(Boolean)
                                        .slice(0, 2);

                                    return (
                                        <div
                                            key={header}
                                            className={`p-4 rounded-2xl border-2 transition-all ${
                                                currentSelected !== 'ignore'
                                                    ? 'border-emerald-500 bg-emerald-50/20 dark:bg-emerald-950/10'
                                                    : 'border-gray-100 dark:border-white/5 bg-gray-50 dark:bg-white/5 opacity-70'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between mb-1.5">
                                                <span className="text-xs font-black text-gray-900 dark:text-white truncate font-mono">
                                                    Col: « {header} »
                                                </span>
                                                {currentSelected !== 'ignore' && (
                                                    <span className="w-2 h-2 rounded-full bg-emerald-500"></span>
                                                )}
                                            </div>

                                            {/* EXEMPLES DE VALEURS */}
                                            <div className="text-[10px] text-gray-400 truncate mb-3 italic">
                                                Exemples : {sampleValues.length > 0 ? sampleValues.join(' | ') : '— vide —'}
                                            </div>

                                            {/* MENU DÉROULANT DE CHOIX DE CORRESPONDANCE */}
                                            <label className="block text-[9px] font-black uppercase tracking-wider text-gray-400 mb-1">
                                                Correspond dans MOCAS à :
                                            </label>
                                            <select
                                                value={currentSelected}
                                                onChange={e => handleFieldChange(header, e.target.value)}
                                                className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500"
                                            >
                                                {targetFields.map(f => (
                                                    <option key={f.key} value={f.key}>
                                                        {f.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    );
                                })}
                            </div>

                            {/* BOUTONS D'ACTION */}
                            <div className="flex flex-col sm:flex-row gap-4 pt-4 border-t border-gray-100 dark:border-white/5">
                                <button
                                    type="button"
                                    onClick={() => setAnalysisResult(null)}
                                    className="py-3.5 px-6 rounded-2xl border border-gray-200 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 transition-colors"
                                >
                                    Annuler et choisir un autre fichier
                                </button>

                                <button
                                    type="button"
                                    onClick={handleExecuteImport}
                                    disabled={importing}
                                    className="flex-1 py-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-emerald-600/20 disabled:opacity-50 transition-all flex items-center justify-center gap-2"
                                >
                                    {importing ? "Importation et injection dans la base en cours…" : "Confirmer la Correspondance & Importer les Données →"}
                                </button>
                            </div>
                        </div>
                    </div>
                )}

            </div>
        </AuthenticatedLayout>
    );
}
