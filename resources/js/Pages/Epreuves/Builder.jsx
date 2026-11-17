import React, { useState, useMemo } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

export default function Builder({ auth, epreuve, school, canReview }) {
    const [activeTab, setActiveTab] = useState('sujet'); // 'sujet', 'corrige', 'apercu'

    // Formulaire d'en-tête
    const [headerData, setHeaderData] = useState({
        titre: epreuve.titre || '',
        duree: epreuve.duree || '',
        coefficient: epreuve.coefficient || 2,
        consignes_generales: epreuve.consignes_generales || '',
    });

    // Structure des parties et questions
    const [parties, setParties] = useState(
        (epreuve.parties && epreuve.parties.length > 0)
            ? epreuve.parties.map(p => ({
                id: p.id,
                titre: p.titre,
                sous_titre: p.sous_titre || '',
                points: parseFloat(p.points) || 10,
                elements: (p.elements || []).map(e => ({
                    id: e.id,
                    type: e.type || 'question_simple',
                    titre: e.titre || '',
                    contexte: e.contexte || '',
                    data: e.data || {},
                    questions: (e.questions || []).map(q => ({
                        id: q.id,
                        numero: q.numero || '1.',
                        texte: q.texte || '',
                        points: parseFloat(q.points) || 1,
                        has_answer_space: !!q.has_answer_space,
                        lines_count: parseInt(q.lines_count) || 3,
                        reponse_attendue: q.reponse_attendue || '',
                        criteres_notation: q.criteres_notation || '',
                    })),
                })),
            }))
            : [
                {
                    titre: 'PARTIE I : ÉVALUATION DES RESSOURCES',
                    sous_titre: '',
                    points: 10,
                    elements: [],
                },
                {
                    titre: 'PARTIE II : ÉVALUATION DES COMPÉTENCES',
                    sous_titre: '',
                    points: 10,
                    elements: [],
                }
            ]
    );

    // Calcul du barème en temps réel
    const totalCalculatedPoints = useMemo(() => {
        let sum = 0;
        parties.forEach(p => {
            (p.elements || []).forEach(e => {
                (e.questions || []).forEach(q => {
                    sum += parseFloat(q.points) || 0;
                });
            });
        });
        return Math.round(sum * 100) / 100;
    }, [parties]);

    // Vérification du corrigé
    const { totalQuestionsCount, missingCorrigesCount } = useMemo(() => {
        let totalQ = 0;
        let missing = 0;
        parties.forEach(p => {
            (p.elements || []).forEach(e => {
                (e.questions || []).forEach(q => {
                    totalQ++;
                    if (!q.reponse_attendue || !q.reponse_attendue.trim()) {
                        missing++;
                    }
                });
            });
        });
        return { totalQuestionsCount: totalQ, missingCorrigesCount: missing };
    }, [parties]);

    // ── GESTION DES PARTIES ──
    const addPartie = () => {
        setParties([
            ...parties,
            {
                titre: `PARTIE ${parties.length + 1} : NOUVELLE PARTIE`,
                sous_titre: '',
                points: 10,
                elements: [],
            }
        ]);
    };

    const removePartie = (partieIndex) => {
        if (!confirm('Supprimer cette partie et toutes ses questions ?')) return;
        setParties(parties.filter((_, idx) => idx !== partieIndex));
    };

    const updatePartie = (partieIndex, field, value) => {
        const next = [...parties];
        next[partieIndex][field] = value;
        setParties(next);
    };

    // ── GESTION DES ÉLÉMENTS (BLOCS) ──
    const addElement = (partieIndex, type) => {
        const next = [...parties];
        let defaultTitre = 'Exercice';
        let defaultContexte = '';
        let defaultData = {};

        if (type === 'texte_questions') {
            defaultTitre = 'Texte d\'étude';
            defaultContexte = 'Entrez ici le texte support de compréhension ou d\'analyse...';
        } else if (type === 'situation_probleme') {
            defaultTitre = 'Situation-Problème';
            defaultContexte = 'Décrivez le contexte de la vie courante ou la situation à résoudre...';
            defaultData = { documents: [{ titre: 'Document 1', contenu: 'Texte ou données du document...' }] };
        } else if (type === 'tableau') {
            defaultTitre = 'Tableau d\'analyse';
            defaultData = {
                table: {
                    headers: ['Élément A', 'Élément B', 'Observation'],
                    rows: [
                        ['Expérience 1', 'Donnée 1', 'Résultat attendu'],
                        ['Expérience 2', 'Donnée 2', 'Résultat attendu'],
                    ]
                }
            };
        }

        next[partieIndex].elements.push({
            type,
            titre: defaultTitre,
            contexte: defaultContexte,
            data: defaultData,
            questions: [
                {
                    numero: '1.',
                    texte: 'Libellé de la première question...',
                    points: 2,
                    has_answer_space: false,
                    lines_count: 3,
                    reponse_attendue: '',
                    criteres_notation: '',
                }
            ],
        });
        setParties(next);
    };

    const removeElement = (partieIndex, elemIndex) => {
        const next = [...parties];
        next[partieIndex].elements.splice(elemIndex, 1);
        setParties(next);
    };

    const updateElement = (partieIndex, elemIndex, field, value) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex][field] = value;
        setParties(next);
    };

    // ── GESTION DES QUESTIONS ──
    const addQuestion = (partieIndex, elemIndex) => {
        const next = [...parties];
        const currentQuestions = next[partieIndex].elements[elemIndex].questions;
        next[partieIndex].elements[elemIndex].questions.push({
            numero: `${currentQuestions.length + 1}.`,
            texte: '',
            points: 1,
            has_answer_space: false,
            lines_count: 3,
            reponse_attendue: '',
            criteres_notation: '',
        });
        setParties(next);
    };

    const removeQuestion = (partieIndex, elemIndex, qIndex) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex].questions.splice(qIndex, 1);
        setParties(next);
    };

    const updateQuestion = (partieIndex, elemIndex, qIndex, field, value) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex].questions[qIndex][field] = value;
        setParties(next);
    };

    // ── SAUVEGARDE & SOUMISSION ──
    const handleSave = (e) => {
        if (e) e.preventDefault();

        router.post(route('epreuves.save_structure', epreuve.id), {
            ...headerData,
            parties: parties,
        }, {
            preserveScroll: true,
            onSuccess: () => alert('Épreuve enregistrée avec succès !'),
        });
    };

    const handleSubmitForReview = () => {
        if (totalCalculatedPoints !== 20) {
            alert(`Attention : Le barème total doit faire exactement 20.00 pts (actuel : ${totalCalculatedPoints} pts).`);
            return;
        }
        if (missingCorrigesCount > 0) {
            alert(`Attention : Il reste ${missingCorrigesCount} question(s) sans corrigé ! L'onglet Corrigé-Type doit être complet avant la soumission.`);
            setActiveTab('corrige');
            return;
        }

        // Sauvegarder d'abord, puis soumettre
        router.post(route('epreuves.save_structure', epreuve.id), {
            ...headerData,
            parties: parties,
        }, {
            onSuccess: () => {
                router.post(route('epreuves.submit', epreuve.id));
            }
        });
    };

    // ── VALIDATION CENSEUR ──
    const handleCenseurReview = (action) => {
        const notes = prompt(action === 'valider' ? 'Commentaire de validation (optionnel) :' : 'Motif du renvoi à l\'enseignant :');
        if (action === 'rejeter' && !notes) return;

        router.post(route('epreuves.review', epreuve.id), {
            action,
            censeur_notes: notes || '',
        });
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <Link href={route('epreuves.index')} className="text-xs text-emerald-600 hover:underline font-bold">
                                ← Banque d'épreuves
                            </Link>
                            <span className="text-gray-400 text-xs">•</span>
                            <span className="text-xs text-gray-500 font-bold uppercase">{epreuve.classe?.nom} • {epreuve.matiere?.nom}</span>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Atelier de Conception d'Épreuve
                        </h2>
                    </div>

                    {/* Jauge Barème en direct */}
                    <div className="flex flex-wrap items-center gap-3">
                        <div className={`px-4 py-2 rounded-2xl border flex items-center gap-3 shadow-sm ${
                            totalCalculatedPoints === 20
                                ? 'bg-emerald-50 border-emerald-300 dark:bg-emerald-950/60 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200'
                                : totalCalculatedPoints < 20
                                    ? 'bg-amber-50 border-amber-300 dark:bg-amber-950/60 dark:border-amber-700 text-amber-800 dark:text-amber-200'
                                    : 'bg-red-50 border-red-300 dark:bg-red-950/60 dark:border-red-700 text-red-800 dark:text-red-200'
                        }`}>
                            <div>
                                <span className="block text-[9px] font-black uppercase tracking-wider">Barème Total</span>
                                <span className="text-lg font-black">{totalCalculatedPoints.toFixed(2)} / 20.00 pts</span>
                            </div>
                            <span className="text-xl">
                                {totalCalculatedPoints === 20 ? '✅' : totalCalculatedPoints < 20 ? '⚠️' : '🚨'}
                            </span>
                        </div>

                        <button
                            onClick={handleSave}
                            className="px-4 py-2.5 text-xs font-black rounded-xl bg-gray-900 text-white dark:bg-white dark:text-gray-900 hover:opacity-90 shadow-md transition-all"
                        >
                            💾 Enregistrer
                        </button>

                        {epreuve.statut !== 'valide' && (
                            <button
                                onClick={handleSubmitForReview}
                                className="px-5 py-2.5 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all"
                            >
                                🚀 Soumettre au Censeur
                            </button>
                        )}

                        {canReview && epreuve.statut === 'en_attente' && (
                            <div className="flex items-center gap-2">
                                <button
                                    onClick={() => handleCenseurReview('valider')}
                                    className="px-4 py-2 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
                                >
                                    ✔ Valider l'épreuve
                                </button>
                                <button
                                    onClick={() => handleCenseurReview('rejeter')}
                                    className="px-4 py-2 text-xs font-black rounded-xl bg-red-600 text-white hover:bg-red-700"
                                >
                                    ✕ Renvoyer
                                </button>
                            </div>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`Éditeur — ${epreuve.titre}`} />

            <div className="max-w-7xl mx-auto space-y-6 pb-16">
                {/* ── ONGLETS : SUJET / CORRIGÉ / APERÇU ── */}
                <div className="flex items-center justify-between border-b border-gray-200 dark:border-white/10">
                    <div className="flex gap-2">
                        <button
                            onClick={() => setActiveTab('sujet')}
                            className={`px-5 py-3 text-xs font-black border-b-2 transition-all flex items-center gap-2 ${
                                activeTab === 'sujet'
                                    ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-white'
                            }`}
                        >
                            <span>📝</span>
                            1. Le Sujet & Questions
                        </button>

                        <button
                            onClick={() => setActiveTab('corrige')}
                            className={`px-5 py-3 text-xs font-black border-b-2 transition-all flex items-center gap-2 ${
                                activeTab === 'corrige'
                                    ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-white'
                            }`}
                        >
                            <span>✔</span>
                            2. Corrigé-Type Obligatoire
                            {missingCorrigesCount > 0 ? (
                                <span className="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                    {missingCorrigesCount} manquant(s)
                                </span>
                            ) : (
                                <span className="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                                    Complet
                                </span>
                            )}
                        </button>
                    </div>

                    <div className="flex items-center gap-2 pb-2">
                        <a
                            href={route('epreuves.pdf', { id: epreuve.id, mode: 'sujet' })}
                            target="_blank"
                            rel="noreferrer"
                            className="px-3.5 py-1.5 text-xs font-bold rounded-lg bg-gray-100 dark:bg-white/10 hover:bg-gray-200 text-gray-800 dark:text-gray-200"
                        >
                            📄 PDF Sujet
                        </a>
                        <a
                            href={route('epreuves.pdf', { id: epreuve.id, mode: 'corrige' })}
                            target="_blank"
                            rel="noreferrer"
                            className="px-3.5 py-1.5 text-xs font-bold rounded-lg bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300"
                        >
                            ✔ PDF Corrigé
                        </a>
                    </div>
                </div>

                {/* ══════════════════════════════════════════════════════════════ */}
                {/* ONGLET 1 : LE SUJET D'ÉPREUVE                                 */}
                {/* ══════════════════════════════════════════════════════════════ */}
                {activeTab === 'sujet' && (
                    <div className="space-y-6">
                        {/* Paramètres de l'en-tête (repliable/compact) */}
                        <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
                            <h4 className="text-xs font-black uppercase tracking-wider text-gray-400 mb-3">
                                En-tête de l'épreuve
                            </h4>
                            <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
                                <div className="sm:col-span-2">
                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">Titre de l'épreuve</label>
                                    <input
                                        type="text"
                                        value={headerData.titre}
                                        onChange={(e) => setHeaderData({ ...headerData, titre: e.target.value })}
                                        className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-2.5"
                                    />
                                </div>
                                <div>
                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">Durée</label>
                                    <input
                                        type="text"
                                        value={headerData.duree}
                                        onChange={(e) => setHeaderData({ ...headerData, duree: e.target.value })}
                                        className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-2.5"
                                    />
                                </div>
                                <div>
                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">Coefficient</label>
                                    <input
                                        type="number"
                                        step="0.5"
                                        value={headerData.coefficient}
                                        onChange={(e) => setHeaderData({ ...headerData, coefficient: parseFloat(e.target.value) || 1 })}
                                        className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-2.5"
                                    />
                                </div>
                            </div>
                        </div>

                        {/* Les Parties */}
                        {parties.map((partie, pIdx) => (
                            <div key={pIdx} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 shadow-sm space-y-5">
                                {/* Titre de la partie */}
                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-white/5">
                                    <div className="flex-1 flex items-center gap-3">
                                        <span className="w-8 h-8 rounded-xl bg-gray-900 text-white dark:bg-white dark:text-gray-900 font-black text-xs flex items-center justify-center shrink-0">
                                            P{pIdx + 1}
                                        </span>
                                        <input
                                            type="text"
                                            value={partie.titre}
                                            onChange={(e) => updatePartie(pIdx, 'titre', e.target.value)}
                                            className="font-black text-base uppercase bg-transparent border-0 p-0 text-gray-900 dark:text-white focus:ring-0 flex-1"
                                            placeholder="Ex: PARTIE I : ÉVALUATION DES RESSOURCES"
                                        />
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            onClick={() => removePartie(pIdx)}
                                            className="text-xs text-red-500 hover:underline font-bold"
                                        >
                                            Supprimer la partie
                                        </button>
                                    </div>
                                </div>

                                {/* Éléments / Blocs dans la partie */}
                                <div className="space-y-4">
                                    {partie.elements.map((elem, eIdx) => (
                                        <div key={eIdx} className="bg-gray-50/70 dark:bg-slate-800/40 border border-gray-200/80 dark:border-white/5 rounded-2xl p-4 space-y-4">
                                            {/* En-tête de bloc */}
                                            <div className="flex items-center justify-between">
                                                <div className="flex items-center gap-2">
                                                    <span className="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                                        {elem.type === 'question_simple' && 'Question Simple / Définition'}
                                                        {elem.type === 'texte_questions' && 'Texte d\'étude avec questions'}
                                                        {elem.type === 'situation_probleme' && 'Situation-Problème (APC)'}
                                                        {elem.type === 'tableau' && 'Tableau de données'}
                                                    </span>
                                                    <input
                                                        type="text"
                                                        value={elem.titre}
                                                        onChange={(e) => updateElement(pIdx, eIdx, 'titre', e.target.value)}
                                                        className="font-bold text-xs bg-transparent border-0 p-0 text-gray-700 dark:text-gray-300 focus:ring-0"
                                                        placeholder="Titre de l'exercice..."
                                                    />
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() => removeElement(pIdx, eIdx)}
                                                    className="text-gray-400 hover:text-red-500 text-xs font-bold"
                                                >
                                                    ✕ Retirer le bloc
                                                </button>
                                            </div>

                                            {/* Contexte textuel ou situation problème */}
                                            {(elem.type === 'texte_questions' || elem.type === 'situation_probleme') && (
                                                <div>
                                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">
                                                        {elem.type === 'situation_probleme' ? 'Contexte / Préambule :' : 'Texte support :'}
                                                    </label>
                                                    <textarea
                                                        rows="3"
                                                        value={elem.contexte}
                                                        onChange={(e) => updateElement(pIdx, eIdx, 'contexte', e.target.value)}
                                                        className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2.5"
                                                        placeholder="Saisissez ici le texte ou le récit de la situation problème..."
                                                    />
                                                </div>
                                            )}

                                            {/* Les Questions du bloc */}
                                            <div className="space-y-3 pt-1">
                                                {elem.questions.map((q, qIdx) => (
                                                    <div key={qIdx} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-xl p-3 space-y-2">
                                                        <div className="flex items-start gap-2">
                                                            <input
                                                                type="text"
                                                                value={q.numero}
                                                                onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'numero', e.target.value)}
                                                                className="w-12 text-center text-xs font-black rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5"
                                                            />
                                                            <textarea
                                                                rows="2"
                                                                value={q.texte}
                                                                onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'texte', e.target.value)}
                                                                className="flex-1 text-xs font-medium rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                placeholder="Énoncé de la question ou consigne de l'élève..."
                                                            />
                                                            <div className="flex flex-col items-end gap-1 shrink-0">
                                                                <div className="flex items-center gap-1">
                                                                    <input
                                                                        type="number"
                                                                        step="0.25"
                                                                        min="0.25"
                                                                        max="20"
                                                                        value={q.points}
                                                                        onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'points', parseFloat(e.target.value) || 0)}
                                                                        className="w-14 text-center text-xs font-black rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5"
                                                                    />
                                                                    <span className="text-[10px] font-bold text-gray-400">pts</span>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => removeQuestion(pIdx, eIdx, qIdx)}
                                                                    className="text-gray-300 hover:text-red-500 text-[10px]"
                                                                >
                                                                    Supprimer
                                                                </button>
                                                            </div>
                                                        </div>

                                                        {/* Option : Espace de réponse directement sur l'épreuve */}
                                                        <div className="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-white/5 text-[11px]">
                                                            <label className="flex items-center gap-2 cursor-pointer font-bold text-gray-600 dark:text-gray-300">
                                                                <input
                                                                    type="checkbox"
                                                                    checked={q.has_answer_space}
                                                                    onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'has_answer_space', e.target.checked)}
                                                                    className="rounded text-emerald-600 focus:ring-emerald-500"
                                                                />
                                                                <span>Espace de réponse pour l'élève (lignes de pointillés)</span>
                                                            </label>

                                                            {q.has_answer_space && (
                                                                <div className="flex items-center gap-2">
                                                                    <span className="text-[10px] text-gray-400 font-bold">Lignes :</span>
                                                                    <select
                                                                        value={q.lines_count}
                                                                        onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'lines_count', parseInt(e.target.value))}
                                                                        className="text-[11px] font-bold py-0.5 px-2 rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800"
                                                                    >
                                                                        <option value={2}>2 lignes</option>
                                                                        <option value={3}>3 lignes</option>
                                                                        <option value={4}>4 lignes</option>
                                                                        <option value={6}>6 lignes</option>
                                                                        <option value={8}>8 lignes</option>
                                                                    </select>
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>
                                                ))}

                                                <button
                                                    type="button"
                                                    onClick={() => addQuestion(pIdx, eIdx)}
                                                    className="w-full py-2 border-2 border-dashed border-gray-200 dark:border-white/10 rounded-xl text-xs font-bold text-gray-500 hover:text-emerald-600 hover:border-emerald-500 transition-all text-center"
                                                >
                                                    + Ajouter une question à cet exercice
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>

                                {/* Menu d'ajout de bloc */}
                                <div className="pt-2">
                                    <span className="text-[10px] font-black uppercase tracking-wider text-gray-400 block mb-2">
                                        + Insérer un bloc dans cette partie :
                                    </span>
                                    <div className="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            onClick={() => addElement(pIdx, 'question_simple')}
                                            className="px-3 py-1.5 text-xs font-bold rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-white/10 dark:hover:bg-white/20 text-gray-800 dark:text-gray-200"
                                        >
                                            ❓ Question Simple / Définition
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => addElement(pIdx, 'texte_questions')}
                                            className="px-3 py-1.5 text-xs font-bold rounded-xl bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300"
                                        >
                                            📖 Texte avec Questions
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => addElement(pIdx, 'situation_probleme')}
                                            className="px-3 py-1.5 text-xs font-bold rounded-xl bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300"
                                        >
                                            🎯 Situation-Problème (APC)
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => addElement(pIdx, 'tableau')}
                                            className="px-3 py-1.5 text-xs font-bold rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300"
                                        >
                                            📊 Tableau de Données
                                        </button>
                                    </div>
                                </div>
                            </div>
                        ))}

                        <button
                            type="button"
                            onClick={addPartie}
                            className="w-full py-4 border-2 border-dashed border-gray-300 dark:border-white/20 rounded-3xl text-sm font-black text-gray-600 dark:text-gray-300 hover:text-emerald-600 hover:border-emerald-500 transition-all text-center"
                        >
                            + Ajouter une Grande Partie à l'Épreuve
                        </button>
                    </div>
                )}

                {/* ══════════════════════════════════════════════════════════════ */}
                {/* ONGLET 2 : LE CORRIGÉ-TYPE OBLIGATOIRE                        */}
                {/* ══════════════════════════════════════════════════════════════ */}
                {activeTab === 'corrige' && (
                    <div className="space-y-6">
                        <div className="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-2xl p-4 flex items-center justify-between">
                            <div>
                                <h4 className="font-black text-sm text-emerald-900 dark:text-emerald-200">
                                    Grille de Correction & Barème Détaillé
                                </h4>
                                <p className="text-xs text-emerald-700 dark:text-emerald-300">
                                    Remplissez la solution attendue pour chaque question. Le Censeur consultera ce corrigé lors de la validation.
                                </p>
                            </div>
                            <span className="text-xs font-black px-3 py-1 rounded-full bg-emerald-600 text-white">
                                {totalQuestionsCount - missingCorrigesCount} / {totalQuestionsCount} corrigés saisis
                            </span>
                        </div>

                        {parties.map((partie, pIdx) => (
                            <div key={pIdx} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 shadow-sm space-y-4">
                                <h3 className="font-black text-sm uppercase text-gray-900 dark:text-white border-b pb-2">
                                    {partie.titre}
                                </h3>

                                {partie.elements.map((elem, eIdx) => (
                                    <div key={eIdx} className="space-y-4">
                                        {elem.questions.map((q, qIdx) => (
                                            <div key={qIdx} className={`p-4 rounded-2xl border transition-all ${
                                                q.reponse_attendue && q.reponse_attendue.trim()
                                                    ? 'bg-gray-50/50 dark:bg-slate-800/30 border-gray-200 dark:border-white/10'
                                                    : 'bg-red-50/40 dark:bg-red-950/20 border-red-200 dark:border-red-900/60'
                                            }`}>
                                                <div className="flex items-start justify-between gap-3 mb-2">
                                                    <div className="font-bold text-xs text-gray-800 dark:text-gray-200">
                                                        <span className="font-black mr-2">{q.numero}</span>
                                                        {q.texte || <span className="italic text-gray-400">Question sans énoncé</span>}
                                                    </div>
                                                    <span className="font-black text-xs text-emerald-600 shrink-0">
                                                        {q.points} pt(s)
                                                    </span>
                                                </div>

                                                <div className="space-y-2 pt-2">
                                                    <label className="text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-400 block">
                                                        ✔ Réponse attendue / Éléments de solution :
                                                    </label>
                                                    <textarea
                                                        rows="3"
                                                        value={q.reponse_attendue}
                                                        onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'reponse_attendue', e.target.value)}
                                                        className="w-full text-xs font-semibold rounded-xl border border-emerald-300 dark:border-emerald-800 dark:bg-slate-800 p-2.5 text-gray-900 dark:text-white"
                                                        placeholder="Saisissez la réponse complète attendue de l'élève..."
                                                    />

                                                    <input
                                                        type="text"
                                                        value={q.criteres_notation}
                                                        onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'criteres_notation', e.target.value)}
                                                        className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2 text-gray-600 dark:text-gray-300"
                                                        placeholder="Détail du barème (ex: 0.5 pt formule + 0.5 pt résultat + 0.5 pt unité)..."
                                                    />
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ))}
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
