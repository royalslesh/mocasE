import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

export default function Structure({
    auth,
    classes = [],
    selectedClasseId,
    selectedClasse,
    groups = [],
    unassignedSubjects = [],
    availableSchoolSubjects = [],
}) {
    // État pour modal nouveau groupe
    const [isGroupModalOpen, setIsGroupModalOpen] = useState(false);
    const [newGroupName, setNewGroupName] = useState('');

    // État pour modal édition de groupe
    const [editingGroup, setEditingGroup] = useState(null);
    const [editGroupName, setEditGroupName] = useState('');

    // État pour modal ajout matière à la classe
    const [isAddSubjectModalOpen, setIsAddSubjectModalOpen] = useState(false);
    const [selectedMatiereId, setSelectedMatiereId] = useState('');
    const [selectedGroupIdForNew, setSelectedGroupIdForNew] = useState('');
    const [subjectCoef, setSubjectCoef] = useState('2');

    // État pour modal duplication
    const [isDuplicateModalOpen, setIsDuplicateModalOpen] = useState(false);
    const [targetClassIds, setTargetClassIds] = useState([]);

    // Changement de classe
    const handleClassChange = (classeId) => {
        router.get(route('bulletin.structure.index'), { classe_id: classeId }, { preserveState: false });
    };

    // Créer un groupe
    const handleCreateGroup = (e) => {
        e.preventDefault();
        if (!newGroupName.trim() || !selectedClasseId) return;

        router.post(route('bulletin.structure.group.store'), {
            classe_id: selectedClasseId,
            nom: newGroupName.trim(),
        }, {
            onSuccess: () => {
                setNewGroupName('');
                setIsGroupModalOpen(false);
            }
        });
    };

    // Mettre à jour nom d'un groupe
    const handleUpdateGroup = (e) => {
        e.preventDefault();
        if (!editingGroup || !editGroupName.trim()) return;

        router.put(route('bulletin.structure.group.update', editingGroup.id), {
            nom: editGroupName.trim(),
        }, {
            onSuccess: () => {
                setEditingGroup(null);
                setEditGroupName('');
            }
        });
    };

    // Supprimer un groupe
    const handleDeleteGroup = (group) => {
        if (!confirm(`Supprimer le « ${group.nom} » ? Les matières qu'il contient ne seront pas supprimées mais resteront dans la classe.`)) return;

        router.delete(route('bulletin.structure.group.delete', group.id));
    };

    // Déplacer un groupe vers le haut ou le bas
    const handleMoveGroup = (groupIndex, direction) => {
        const newGroups = [...groups];
        const targetIndex = direction === 'up' ? groupIndex - 1 : groupIndex + 1;
        if (targetIndex < 0 || targetIndex >= newGroups.length) return;

        const temp = newGroups[groupIndex];
        newGroups[groupIndex] = newGroups[targetIndex];
        newGroups[targetIndex] = temp;

        router.post(route('bulletin.structure.group.reorder'), {
            classe_id: selectedClasseId,
            group_ids: newGroups.map(g => g.id),
        }, { preserveScroll: true });
    };

    // Déplacer une matière dans un groupe (Monter / Descendre)
    const handleMoveSubject = (group, subjectIndex, direction) => {
        const mats = [...group.matieres];
        const targetIndex = direction === 'up' ? subjectIndex - 1 : subjectIndex + 1;
        if (targetIndex < 0 || targetIndex >= mats.length) return;

        // Permuter
        const temp = mats[subjectIndex];
        mats[subjectIndex] = mats[targetIndex];
        mats[targetIndex] = temp;

        // Mettre à jour l'ordre de chaque matière du groupe
        const items = mats.map((m, idx) => ({
            matiere_id: m.id,
            subject_group_id: group.id,
            ordre: idx + 1,
            coefficient: m.coefficient,
        }));

        router.post(route('bulletin.structure.subject.batch_update'), {
            classe_id: selectedClasseId,
            items: items,
        }, { preserveScroll: true });
    };

    // Changer le groupe d'une matière
    const handleChangeSubjectGroup = (matiere, targetGroupId) => {
        router.post(route('bulletin.structure.subject.update'), {
            classe_id: selectedClasseId,
            matiere_id: matiere.id,
            subject_group_id: targetGroupId ? parseInt(targetGroupId) : null,
            ordre: 999, // Placé à la fin du nouveau groupe
            coefficient: matiere.coefficient,
        }, { preserveScroll: true });
    };

    // Changer le coefficient d'une matière
    const handleQuickChangeCoef = (matiere, newCoef) => {
        const val = parseFloat(newCoef);
        if (isNaN(val) || val <= 0) return;

        router.post(route('bulletin.structure.subject.update'), {
            classe_id: selectedClasseId,
            matiere_id: matiere.id,
            coefficient: val,
        }, { preserveScroll: true });
    };

    // Retirer une matière de la classe
    const handleDetachSubject = (matiere) => {
        if (!confirm(`Retirer ${matiere.nom} de cette classe ? Les notes déjà saisies resteront en base de données.`)) return;

        router.post(route('bulletin.structure.subject.detach'), {
            classe_id: selectedClasseId,
            matiere_id: matiere.id,
        }, { preserveScroll: true });
    };

    // Ajouter une matière de l'école à la classe
    const handleAddSubjectToClass = (e) => {
        e.preventDefault();
        if (!selectedMatiereId || !selectedClasseId) return;

        router.post(route('bulletin.structure.subject.attach'), {
            classe_id: selectedClasseId,
            matiere_id: parseInt(selectedMatiereId),
            subject_group_id: selectedGroupIdForNew ? parseInt(selectedGroupIdForNew) : null,
            coefficient: parseFloat(subjectCoef) || 1,
        }, {
            onSuccess: () => {
                setSelectedMatiereId('');
                setIsAddSubjectModalOpen(false);
            }
        });
    };

    // Initialisation automatique standard APC
    const handleAutoInit = () => {
        if (!confirm("Voulez-vous initialiser automatiquement les 3 groupes officiels camerounais (Sciences, Littéraire, Divers) et y ranger les matières existantes ?")) return;

        router.post(route('bulletin.structure.auto_init'), {
            classe_id: selectedClasseId,
        });
    };

    // Duplication de la structure
    const handleDuplicate = (e) => {
        e.preventDefault();
        if (targetClassIds.length === 0) {
            alert('Veuillez sélectionner au moins une classe cible.');
            return;
        }

        router.post(route('bulletin.structure.duplicate'), {
            source_classe_id: selectedClasseId,
            target_classe_ids: targetClassIds,
        }, {
            onSuccess: () => {
                setIsDuplicateModalOpen(false);
                setTargetClassIds([]);
            }
        });
    };

    const toggleTargetClass = (id) => {
        if (targetClassIds.includes(id)) {
            setTargetClassIds(targetClassIds.filter(i => i !== id));
        } else {
            setTargetClassIds([...targetClassIds, id]);
        }
    };

    const selectAllTargets = () => {
        const others = classes.filter(c => c.id !== selectedClasseId).map(c => c.id);
        if (targetClassIds.length === others.length) {
            setTargetClassIds([]);
        } else {
            setTargetClassIds(others);
        }
    };

    // Calculs globaux
    const totalClasseCoef = groups.reduce((acc, g) => acc + (g.total_coef || 0), 0) +
        unassignedSubjects.reduce((acc, s) => acc + (parseFloat(s.coefficient) || 0), 0);

    const totalSubjectsCount = groups.reduce((acc, g) => acc + (g.matieres?.length || 0), 0) + unassignedSubjects.length;

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                Pédagogie & Direction
                            </span>
                            <span className="text-gray-400 text-xs">•</span>
                            <span className="text-xs text-gray-500 font-medium">Conforme au modèle officiel</span>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Structure & Groupes des Bulletins
                        </h2>
                    </div>

                    {selectedClasse && (
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                onClick={handleAutoInit}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20 border border-amber-500/20 transition-all"
                                title="Créer automatiquement Groupe 1, 2, 3 et classer les matières"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                Initialiser Standard APC
                            </button>

                            <button
                                onClick={() => setIsDuplicateModalOpen(true)}
                                className="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 hover:bg-blue-500/20 border border-blue-500/20 transition-all"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                                </svg>
                                Dupliquer vers d'autres classes
                            </button>

                            <button
                                onClick={() => setIsGroupModalOpen(true)}
                                className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 4v16m8-8H4" />
                                </svg>
                                Nouveau Groupe
                            </button>
                        </div>
                    )}
                </div>
            }
        >
            <Head title="Structure des Bulletins" />

            <div className="max-w-7xl mx-auto space-y-6 pb-12">
                {/* ── BARRE DE SÉLECTION DE LA CLASSE ── */}
                <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-600">
                            <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        <div>
                            <label className="text-[10px] font-black uppercase tracking-wider text-gray-400 block">
                                Classe active
                            </label>
                            <select
                                value={selectedClasseId || ''}
                                onChange={(e) => handleClassChange(e.target.value)}
                                className="font-extrabold text-base bg-transparent border-0 p-0 pr-6 text-gray-900 dark:text-white focus:ring-0 cursor-pointer"
                            >
                                {classes.map((c) => (
                                    <option key={c.id} value={c.id} className="dark:bg-slate-900 text-gray-900 dark:text-white font-bold">
                                        {c.nom} {c.niveau ? `(${c.niveau})` : ''}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {/* Stats récapitulatives */}
                    <div className="flex items-center gap-6 divide-x divide-gray-100 dark:divide-white/10 text-xs">
                        <div className="px-3 text-center">
                            <span className="block text-gray-400 text-[10px] uppercase font-bold">Groupes</span>
                            <span className="font-black text-sm text-gray-900 dark:text-white">{groups.length}</span>
                        </div>
                        <div className="px-3 text-center">
                            <span className="block text-gray-400 text-[10px] uppercase font-bold">Matières</span>
                            <span className="font-black text-sm text-gray-900 dark:text-white">{totalSubjectsCount}</span>
                        </div>
                        <div className="px-3 text-center">
                            <span className="block text-gray-400 text-[10px] uppercase font-bold">Total Coef</span>
                            <span className="font-black text-sm text-emerald-600 dark:text-emerald-400">{totalClasseCoef}</span>
                        </div>
                        <div className="pl-3">
                            <button
                                onClick={() => setIsAddSubjectModalOpen(true)}
                                className="px-3 py-1.5 text-xs font-bold rounded-lg bg-gray-100 dark:bg-white/10 hover:bg-gray-200 text-gray-800 dark:text-gray-200 transition-colors"
                            >
                                + Matière à la classe
                            </button>
                        </div>
                    </div>
                </div>

                {/* ── ALERTE SI MATIÈRES SANS GROUPE ── */}
                {unassignedSubjects.length > 0 && (
                    <div className="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-2xl p-4">
                        <div className="flex items-start gap-3">
                            <div className="p-1 rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5">
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div className="flex-1">
                                <h4 className="font-bold text-sm text-amber-900 dark:text-amber-200 mb-1">
                                    {unassignedSubjects.length} matière(s) non assignée(s) à un groupe
                                </h4>
                                <p className="text-xs text-amber-700 dark:text-amber-300 mb-3">
                                    Ces matières apparaîtront dans la section « Autres matières » du bulletin. Assignez-les à un groupe ci-dessous :
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {unassignedSubjects.map((s) => (
                                        <div key={s.id} className="flex items-center gap-2 bg-white dark:bg-slate-900 px-3 py-1.5 rounded-xl border border-amber-200 dark:border-amber-700/50 text-xs">
                                            <span className="font-bold text-gray-800 dark:text-gray-200">{s.nom}</span>
                                            <span className="text-[10px] text-gray-400">(Coef {s.coefficient})</span>
                                            <select
                                                onChange={(e) => handleChangeSubjectGroup(s, e.target.value)}
                                                defaultValue=""
                                                className="text-[11px] font-bold py-0.5 px-2 rounded bg-amber-100/60 dark:bg-amber-900/60 text-amber-900 dark:text-amber-200 border-0 focus:ring-1 focus:ring-amber-500 cursor-pointer"
                                            >
                                                <option value="" disabled>Attribuer au groupe...</option>
                                                {groups.map((g) => (
                                                    <option key={g.id} value={g.id}>{g.nom}</option>
                                                ))}
                                            </select>
                                            <button
                                                onClick={() => handleDetachSubject(s)}
                                                className="text-red-400 hover:text-red-600 ml-1"
                                                title="Retirer de la classe"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>
                )}

                {/* ── LISTE DES GROUPES ── */}
                {groups.length === 0 ? (
                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-12 text-center">
                        <div className="w-16 h-16 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center mx-auto mb-4">
                            <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 className="text-lg font-black text-gray-900 dark:text-white mb-2">
                            Aucun groupe configuré pour {selectedClasse?.nom}
                        </h3>
                        <p className="text-xs text-gray-500 max-w-md mx-auto mb-6">
                            Pour organiser le bulletin officiel, créez vos groupes (ex: Groupe 1 Scientifique, Groupe 2 Littéraire) ou cliquez sur le bouton ci-dessous pour initialiser automatiquement les groupes officiels.
                        </p>
                        <div className="flex items-center justify-center gap-3">
                            <button
                                onClick={handleAutoInit}
                                className="px-5 py-2.5 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20"
                            >
                                ⚡ Initialiser les groupes officiels APC
                            </button>
                            <button
                                onClick={() => setIsGroupModalOpen(true)}
                                className="px-5 py-2.5 text-xs font-bold rounded-xl bg-gray-100 dark:bg-white/10 hover:bg-gray-200 text-gray-800 dark:text-gray-200"
                            >
                                + Créer un groupe manuellement
                            </button>
                        </div>
                    </div>
                ) : (
                    <div className="space-y-6">
                        {groups.map((group, groupIndex) => (
                            <div
                                key={group.id}
                                className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl overflow-hidden shadow-sm"
                            >
                                {/* En-tête du groupe */}
                                <div className="bg-gray-50/80 dark:bg-slate-800/50 px-6 py-4 border-b border-gray-200 dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div className="flex items-center gap-3">
                                        {/* Boutons réordonner le groupe */}
                                        <div className="flex flex-col gap-0.5">
                                            <button
                                                onClick={() => handleMoveGroup(groupIndex, 'up')}
                                                disabled={groupIndex === 0}
                                                className="p-1 rounded hover:bg-gray-200 dark:hover:bg-white/10 disabled:opacity-20 text-gray-500"
                                                title="Monter ce groupe"
                                            >
                                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 15l7-7 7 7" />
                                                </svg>
                                            </button>
                                            <button
                                                onClick={() => handleMoveGroup(groupIndex, 'down')}
                                                disabled={groupIndex === groups.length - 1}
                                                className="p-1 rounded hover:bg-gray-200 dark:hover:bg-white/10 disabled:opacity-20 text-gray-500"
                                                title="Descendre ce groupe"
                                            >
                                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </div>

                                        <span className="w-7 h-7 rounded-lg bg-emerald-600 text-white font-black text-xs flex items-center justify-center">
                                            #{groupIndex + 1}
                                        </span>

                                        <div>
                                            <div className="flex items-center gap-2">
                                                <h3 className="font-black text-base text-gray-900 dark:text-white uppercase tracking-tight">
                                                    {group.nom}
                                                </h3>
                                                <button
                                                    onClick={() => {
                                                        setEditingGroup(group);
                                                        setEditGroupName(group.nom);
                                                    }}
                                                    className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-xs"
                                                    title="Renommer le groupe"
                                                >
                                                    ✎
                                                </button>
                                            </div>
                                            <p className="text-[11px] text-gray-400 font-medium">
                                                {group.matieres.length} matière(s) • Total Coef du groupe : <span className="font-bold text-emerald-600 dark:text-emerald-400">{group.total_coef}</span>
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <button
                                            onClick={() => handleDeleteGroup(group)}
                                            className="px-3 py-1.5 text-xs font-bold rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-red-950/40 transition-colors"
                                        >
                                            Supprimer le groupe
                                        </button>
                                    </div>
                                </div>

                                {/* Tableau des matières du groupe */}
                                {group.matieres.length === 0 ? (
                                    <div className="p-8 text-center text-xs text-gray-400">
                                        Ce groupe est vide. Déplacez-y des matières depuis un autre groupe ou ajoutez une matière à la classe.
                                    </div>
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-xs">
                                            <thead>
                                                <tr className="border-b border-gray-100 dark:border-white/5 text-[10px] uppercase font-black text-gray-400 tracking-wider">
                                                    <th className="py-2.5 px-4 w-16 text-center">Rang</th>
                                                    <th className="py-2.5 px-4">Discipline / Matière</th>
                                                    <th className="py-2.5 px-4 w-28 text-center">Coefficient</th>
                                                    <th className="py-2.5 px-4 w-52">Changer de groupe</th>
                                                    <th className="py-2.5 px-4 w-20 text-center">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-100 dark:divide-white/5">
                                                {group.matieres.map((matiere, subjectIndex) => (
                                                    <tr key={matiere.id} className="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                                        {/* Rang & Flèches Haut/Bas */}
                                                        <td className="py-3 px-4">
                                                            <div className="flex items-center justify-center gap-1">
                                                                <span className="font-black text-gray-400 w-4 text-center">
                                                                    {subjectIndex + 1}
                                                                </span>
                                                                <div className="flex flex-col">
                                                                    <button
                                                                        onClick={() => handleMoveSubject(group, subjectIndex, 'up')}
                                                                        disabled={subjectIndex === 0}
                                                                        className="text-gray-400 hover:text-emerald-600 disabled:opacity-20"
                                                                        title="Monter"
                                                                    >
                                                                        ▲
                                                                    </button>
                                                                    <button
                                                                        onClick={() => handleMoveSubject(group, subjectIndex, 'down')}
                                                                        disabled={subjectIndex === group.matieres.length - 1}
                                                                        className="text-gray-400 hover:text-emerald-600 disabled:opacity-20"
                                                                        title="Descendre"
                                                                    >
                                                                        ▼
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </td>

                                                        {/* Nom matière */}
                                                        <td className="py-3 px-4">
                                                            <div className="font-bold text-gray-900 dark:text-white text-sm">
                                                                {matiere.nom}
                                                            </div>
                                                            {matiere.attribut && (
                                                                <span className="text-[10px] text-gray-400">
                                                                    {matiere.attribut}
                                                                </span>
                                                            )}
                                                        </td>

                                                        {/* Coef rapide */}
                                                        <td className="py-3 px-4 text-center">
                                                            <input
                                                                type="number"
                                                                step="0.5"
                                                                min="0.5"
                                                                max="15"
                                                                defaultValue={matiere.coefficient}
                                                                onBlur={(e) => handleQuickChangeCoef(matiere, e.target.value)}
                                                                className="w-16 text-center font-black text-xs py-1 px-1 rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white focus:ring-emerald-500"
                                                            />
                                                        </td>

                                                        {/* Déplacer vers un autre groupe */}
                                                        <td className="py-3 px-4">
                                                            <select
                                                                value={group.id}
                                                                onChange={(e) => handleChangeSubjectGroup(matiere, e.target.value)}
                                                                className="w-full text-xs font-semibold py-1 px-2 rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-800 dark:text-gray-200 focus:ring-emerald-500 cursor-pointer"
                                                            >
                                                                {groups.map((g) => (
                                                                    <option key={g.id} value={g.id}>
                                                                        {g.nom}
                                                                    </option>
                                                                ))}
                                                                <option value="">— Retirer du groupe —</option>
                                                            </select>
                                                        </td>

                                                        {/* Retirer */}
                                                        <td className="py-3 px-4 text-center">
                                                            <button
                                                                onClick={() => handleDetachSubject(matiere)}
                                                                className="text-gray-300 hover:text-red-500 transition-colors"
                                                                title="Retirer cette matière de la classe"
                                                            >
                                                                <svg className="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                                </svg>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}

                                {/* Ligne de sous-total du groupe comme sur le bulletin */}
                                <div className="bg-gray-50/50 dark:bg-slate-800/30 px-6 py-2.5 border-t border-gray-100 dark:border-white/5 flex items-center justify-between text-xs font-bold text-gray-600 dark:text-gray-300">
                                    <span>Sous-total {group.nom}</span>
                                    <div className="flex items-center gap-6">
                                        <span>Total Coef : <span className="font-black text-gray-900 dark:text-white">{group.total_coef}</span></span>
                                        <span className="text-emerald-600 dark:text-emerald-400 font-semibold italic text-[11px]">
                                            (Sur le bulletin : affiche automatiquement la Moyenne du groupe sur 20)
                                        </span>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {/* ── MODALE : CRÉER UN GROUPE ── */}
            {isGroupModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white dark:bg-slate-900 rounded-3xl p-6 max-w-md w-full shadow-2xl border border-gray-200 dark:border-white/10">
                        <h3 className="text-lg font-black text-gray-900 dark:text-white mb-2">
                            Nouveau Groupe de Matières
                        </h3>
                        <p className="text-xs text-gray-500 mb-4">
                            Ce groupe apparaîtra sur le bulletin officiel avec ses matières et calculera sa propre moyenne.
                        </p>
                        <form onSubmit={handleCreateGroup} className="space-y-4">
                            <div>
                                <label className="block text-[11px] font-black uppercase tracking-wider text-gray-400 mb-1">
                                    Nom du groupe
                                </label>
                                <input
                                    type="text"
                                    required
                                    autoFocus
                                    placeholder="Ex: GROUPE 1 : MATIÈRES SCIENTIFIQUES"
                                    value={newGroupName}
                                    onChange={(e) => setNewGroupName(e.target.value)}
                                    className="w-full text-sm rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold"
                                />
                            </div>
                            <div className="flex items-center justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setIsGroupModalOpen(false)}
                                    className="px-4 py-2 text-xs font-bold rounded-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20"
                                >
                                    Créer le groupe
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ── MODALE : RENOMMER UN GROUPE ── */}
            {editingGroup && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white dark:bg-slate-900 rounded-3xl p-6 max-w-md w-full shadow-2xl border border-gray-200 dark:border-white/10">
                        <h3 className="text-lg font-black text-gray-900 dark:text-white mb-2">
                            Renommer le groupe
                        </h3>
                        <form onSubmit={handleUpdateGroup} className="space-y-4">
                            <div>
                                <label className="block text-[11px] font-black uppercase tracking-wider text-gray-400 mb-1">
                                    Nom du groupe
                                </label>
                                <input
                                    type="text"
                                    required
                                    autoFocus
                                    value={editGroupName}
                                    onChange={(e) => setEditGroupName(e.target.value)}
                                    className="w-full text-sm rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold"
                                />
                            </div>
                            <div className="flex items-center justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setEditingGroup(null)}
                                    className="px-4 py-2 text-xs font-bold rounded-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
                                >
                                    Enregistrer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ── MODALE : AJOUTER UNE MATIÈRE À LA CLASSE ── */}
            {isAddSubjectModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white dark:bg-slate-900 rounded-3xl p-6 max-w-md w-full shadow-2xl border border-gray-200 dark:border-white/10">
                        <h3 className="text-lg font-black text-gray-900 dark:text-white mb-2">
                            Ajouter une matière à {selectedClasse?.nom}
                        </h3>
                        <p className="text-xs text-gray-500 mb-4">
                            Sélectionnez une discipline enregistrée dans l'établissement.
                        </p>
                        <form onSubmit={handleAddSubjectToClass} className="space-y-4">
                            <div>
                                <label className="block text-[11px] font-black uppercase tracking-wider text-gray-400 mb-1">
                                    Discipline
                                </label>
                                <select
                                    required
                                    value={selectedMatiereId}
                                    onChange={(e) => setSelectedMatiereId(e.target.value)}
                                    className="w-full text-sm rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold"
                                >
                                    <option value="" disabled>Sélectionner une matière...</option>
                                    {availableSchoolSubjects.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.nom} {s.attribut ? `(${s.attribut})` : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-[11px] font-black uppercase tracking-wider text-gray-400 mb-1">
                                    Groupe d'affectation
                                </label>
                                <select
                                    value={selectedGroupIdForNew}
                                    onChange={(e) => setSelectedGroupIdForNew(e.target.value)}
                                    className="w-full text-sm rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold"
                                >
                                    <option value="">— Sans groupe (temporaire) —</option>
                                    {groups.map((g) => (
                                        <option key={g.id} value={g.id}>{g.nom}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-[11px] font-black uppercase tracking-wider text-gray-400 mb-1">
                                    Coefficient
                                </label>
                                <input
                                    type="number"
                                    step="0.5"
                                    min="0.5"
                                    max="15"
                                    required
                                    value={subjectCoef}
                                    onChange={(e) => setSubjectCoef(e.target.value)}
                                    className="w-full text-sm rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold"
                                />
                            </div>

                            <div className="flex items-center justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setIsAddSubjectModalOpen(false)}
                                    className="px-4 py-2 text-xs font-bold rounded-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
                                >
                                    Ajouter la matière
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* ── MODALE : DUPLIQUER LA STRUCTURE ── */}
            {isDuplicateModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white dark:bg-slate-900 rounded-3xl p-6 max-w-lg w-full shadow-2xl border border-gray-200 dark:border-white/10">
                        <h3 className="text-lg font-black text-gray-900 dark:text-white mb-1">
                            Dupliquer la structure de {selectedClasse?.nom}
                        </h3>
                        <p className="text-xs text-gray-500 mb-4">
                            Copie l'intégralité des groupes, matières, coefficients et ordre vers les classes cibles.
                        </p>

                        <form onSubmit={handleDuplicate} className="space-y-4">
                            <div className="flex items-center justify-between">
                                <label className="text-[11px] font-black uppercase tracking-wider text-gray-400">
                                    Classes cibles ({targetClassIds.length} sélectionnée(s))
                                </label>
                                <button
                                    type="button"
                                    onClick={selectAllTargets}
                                    className="text-xs text-emerald-600 hover:underline font-bold"
                                >
                                    Tout cocher / décocher
                                </button>
                            </div>

                            <div className="max-h-60 overflow-y-auto space-y-2 border border-gray-100 dark:border-white/5 p-3 rounded-2xl">
                                {classes.filter(c => c.id !== selectedClasseId).map((c) => (
                                    <label
                                        key={c.id}
                                        className="flex items-center gap-3 p-2 rounded-xl hover:bg-gray-50 dark:hover:bg-white/5 cursor-pointer text-xs"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={targetClassIds.includes(c.id)}
                                            onChange={() => toggleTargetClass(c.id)}
                                            className="rounded text-emerald-600 focus:ring-emerald-500"
                                        />
                                        <span className="font-bold text-gray-800 dark:text-gray-200">{c.nom}</span>
                                        {c.niveau && <span className="text-gray-400 text-[10px]">({c.niveau})</span>}
                                    </label>
                                ))}
                            </div>

                            <div className="flex items-center justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setIsDuplicateModalOpen(false)}
                                    className="px-4 py-2 text-xs font-bold rounded-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    className="px-5 py-2 text-xs font-black rounded-xl bg-blue-600 text-white hover:bg-blue-700 shadow-md shadow-blue-600/20"
                                >
                                    Dupliquer la structure
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
