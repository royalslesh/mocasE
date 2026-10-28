import React, { useState, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function Import({ auth, classes = [], preselectedClassId = null }) {
    const { flash } = usePage().props;
    const fileInputRef = useRef(null);
    const [dragActive, setDragActive] = useState(false);
    const [selectedFileMeta, setSelectedFileMeta] = useState(null);

    const { data, setData, post, processing, errors, reset } = useForm({
        classe_id: preselectedClassId || (classes.length > 0 ? String(classes[0].id) : ''),
        file: null,
    });

    const handleFileSelect = (file) => {
        if (!file) return;
        const ext = file.name.split('.').pop().toLowerCase();
        if (!['xlsx', 'xls', 'csv'].includes(ext)) {
            alert('Format non pris en charge. Veuillez choisir un fichier Excel (.xlsx, .xls) ou CSV (.csv).');
            return;
        }
        setData('file', file);
        setSelectedFileMeta({
            name: file.name,
            size: (file.size / 1024).toFixed(1) + ' Ko',
            ext: ext.toUpperCase(),
        });
    };

    const handleDrop = (e) => {
        e.preventDefault();
        setDragActive(false);
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            handleFileSelect(e.dataTransfer.files[0]);
        }
    };

    const handleClearFile = (e) => {
        e.stopPropagation();
        setData('file', null);
        setSelectedFileMeta(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!data.classe_id) {
            alert('Veuillez sélectionner une classe de destination.');
            return;
        }
        if (!data.file) {
            alert('Veuillez sélectionner un fichier Excel ou CSV.');
            return;
        }

        post(route('students.import.process'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('file');
                setSelectedFileMeta(null);
                if (fileInputRef.current) {
                    fileInputRef.current.value = '';
                }
            },
        });
    };

    const selectedClasseObj = classes.find(c => String(c.id) === String(data.classe_id));

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Link
                            href={route('students.index')}
                            className="p-2 rounded-xl border border-gray-200 dark:border-white/10 hover:bg-gray-100 dark:hover:bg-white/5 transition-colors text-gray-500 dark:text-gray-400"
                            title="Retour au registre des élèves"
                        >
                            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <h2 className="text-xl font-black text-gray-900 dark:text-white tracking-tight">
                                Importation en Masse par Classe
                            </h2>
                            <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Inscrivez rapidement une cohorte d'élèves à partir d'un fichier Excel (.xlsx) ou CSV
                            </p>
                        </div>
                    </div>

                    <a
                        href={route('students.import.template')}
                        className="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-black uppercase tracking-widest rounded-xl border-2 border-emerald-600 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-all shadow-sm"
                    >
                        <svg className="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Télécharger le modèle Excel / CSV
                    </a>
                </div>
            }
        >
            <Head title="Importation d'élèves par classe" />

            <div className="py-6 px-4 sm:px-6 max-w-4xl mx-auto space-y-6">

                {/* Messages Flash */}
                {flash?.error && (
                    <div className="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 flex items-start gap-3">
                        <svg className="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <h4 className="text-xs font-black text-rose-900 dark:text-rose-200 uppercase tracking-wider">Erreur d'importation</h4>
                            <p className="text-xs text-rose-700 dark:text-rose-300 mt-0.5 font-medium">{flash.error}</p>
                        </div>
                    </div>
                )}

                {flash?.import_warnings && flash.import_warnings.length > 0 && (
                    <div className="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900">
                        <div className="flex items-center gap-2 mb-2">
                            <svg className="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 17c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <h4 className="text-xs font-black text-amber-900 dark:text-amber-200 uppercase tracking-wider">Remarques lors de l'import</h4>
                        </div>
                        <ul className="text-xs text-amber-800 dark:text-amber-300 space-y-1 pl-4 list-disc">
                            {flash.import_warnings.map((w, idx) => (
                                <li key={idx}>{w}</li>
                            ))}
                        </ul>
                    </div>
                )}

                {/* Formulaire d'importation */}
                <form onSubmit={handleSubmit} className="bg-white dark:bg-white/[0.03] border border-gray-200 dark:border-white/10 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

                    {/* Étape 1 : Choix de la classe */}
                    <div>
                        <div className="flex items-center justify-between mb-2">
                            <label className="block text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-200">
                                1. Sélectionner la Classe de Destination <span className="text-rose-500">*</span>
                            </label>
                            {selectedClasseObj && (
                                <span className="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                    Section : {selectedClasseObj.section || 'Francophone'}
                                </span>
                            )}
                        </div>
                        <p className="text-xs text-gray-500 dark:text-gray-400 mb-3">
                            Tous les élèves contenus dans le fichier seront automatiquement rattachés à cette classe.
                        </p>
                        <select
                            value={data.classe_id}
                            onChange={(e) => setData('classe_id', e.target.value)}
                            disabled={processing}
                            className="w-full rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 text-gray-900 dark:text-white px-4 py-3.5 text-sm font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none transition-all"
                        >
                            <option value="">-- Sélectionnez une classe --</option>
                            {classes.map((classe) => (
                                <option key={classe.id} value={classe.id}>
                                    {classe.nom} {classe.level ? `(${classe.level.nom})` : ''}
                                </option>
                            ))}
                        </select>
                        {errors.classe_id && (
                            <p className="text-xs text-rose-500 mt-1.5 font-bold">{errors.classe_id}</p>
                        )}
                    </div>

                    {/* Étape 2 : Dépôt du fichier */}
                    <div>
                        <label className="block text-xs font-black uppercase tracking-wider text-gray-700 dark:text-gray-200 mb-2">
                            2. Fichier Excel ou CSV à Importer <span className="text-rose-500">*</span>
                        </label>

                        <div
                            onDragOver={(e) => { e.preventDefault(); setDragActive(true); }}
                            onDragLeave={() => setDragActive(false)}
                            onDrop={handleDrop}
                            onClick={() => fileInputRef.current?.click()}
                            className={`relative cursor-pointer rounded-2xl border-2 border-dashed p-8 sm:p-10 text-center transition-all ${
                                dragActive
                                    ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/30'
                                    : selectedFileMeta
                                    ? 'border-emerald-500 bg-emerald-50/20 dark:bg-emerald-950/10'
                                    : 'border-gray-300 dark:border-white/10 hover:border-emerald-400 hover:bg-gray-50 dark:hover:bg-white/[0.02]'
                            }`}
                        >
                            <input
                                ref={fileInputRef}
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                className="hidden"
                                onChange={(e) => {
                                    if (e.target.files && e.target.files[0]) {
                                        handleFileSelect(e.target.files[0]);
                                    }
                                }}
                            />

                            {selectedFileMeta ? (
                                <div className="flex flex-col items-center justify-center space-y-3">
                                    <div className="w-14 h-14 rounded-2xl bg-emerald-100 dark:bg-emerald-900/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400 font-black text-sm shadow-sm">
                                        {selectedFileMeta.ext}
                                    </div>
                                    <div>
                                        <p className="text-sm font-black text-gray-900 dark:text-white truncate max-w-sm">
                                            {selectedFileMeta.name}
                                        </p>
                                        <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                            Taille : {selectedFileMeta.size}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={handleClearFile}
                                        className="text-xs font-bold text-rose-500 hover:text-rose-600 underline pt-1"
                                    >
                                        Changer de fichier
                                    </button>
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    <div className="w-12 h-12 mx-auto rounded-2xl bg-gray-100 dark:bg-white/5 flex items-center justify-center text-gray-400">
                                        <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p className="text-sm font-bold text-gray-900 dark:text-white">
                                            Glissez votre fichier ici ou <span className="text-emerald-600 dark:text-emerald-400 underline">parcourez votre ordinateur</span>
                                        </p>
                                        <p className="text-xs text-gray-400 mt-1 font-medium">
                                            Formats acceptés : Microsoft Excel (.xlsx, .xls) ou CSV (.csv) — Max 10 Mo
                                        </p>
                                    </div>
                                </div>
                            )}
                        </div>
                        {errors.file && (
                            <p className="text-xs text-rose-500 mt-1.5 font-bold">{errors.file}</p>
                        )}
                    </div>

                    {/* Encadré d'assistance : Valeurs par défaut & colonnes */}
                    <div className="rounded-2xl bg-gray-50 dark:bg-white/[0.02] border border-gray-200 dark:border-white/5 p-4 sm:p-5 space-y-3">
                        <div className="flex items-center gap-2">
                            <svg className="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span className="text-xs font-black uppercase tracking-wider text-gray-800 dark:text-gray-200">
                                Gestion automatique des colonnes manquantes
                            </span>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">NOM :</span> Obligatoire (seule colonne indispensable)
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">MATRICULE :</span> Si vide, auto-généré au format officiel
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">PRENOM :</span> Si absent, laissé vide
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">SEXE :</span> Si absent, valeur par défaut « M »
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">DATE NAISSANCE :</span> JJ/MM/AAAA ou AAAA-MM-JJ
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">LIEU / CONTACT :</span> « Non renseigné » par défaut
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">STATUT :</span> « nouveau » par défaut (ou « redoublant »)
                            </div>
                            <div>
                                <span className="font-bold text-gray-900 dark:text-white">CLASSE & SECTION :</span> Assignées depuis la classe sélectionnée
                            </div>
                        </div>
                    </div>

                    {/* Bouton de validation */}
                    <div className="pt-2 flex items-center justify-end gap-3">
                        <Link
                            href={route('students.index')}
                            className="px-5 py-3 text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5 rounded-2xl transition-all"
                        >
                            Annuler
                        </Link>
                        <button
                            type="submit"
                            disabled={processing || !data.classe_id || !data.file}
                            className="inline-flex items-center justify-center gap-2 px-6 py-3.5 text-xs font-black uppercase tracking-widest text-white rounded-2xl shadow-lg transition-all hover:opacity-95 active:scale-95 disabled:opacity-50 disabled:pointer-events-none"
                            style={{ backgroundColor: 'var(--primary-color, #059669)' }}
                        >
                            {processing ? (
                                <>
                                    <svg className="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                    Importation en cours...
                                </>
                            ) : (
                                <>
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    Lancer l'importation dans la classe
                                </>
                            )}
                        </button>
                    </div>

                </form>
            </div>
        </AuthenticatedLayout>
    );
}
