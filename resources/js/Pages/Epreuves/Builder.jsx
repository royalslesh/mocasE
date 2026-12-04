import React, { useState, useMemo, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

// ── ICÔNES SVG PROFESSIONNELLES ──
const Icons = {
    Save: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
        </svg>
    ),
    Send: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
        </svg>
    ),
    Check: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
        </svg>
    ),
    X: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    ),
    Trash: () => (
        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
        </svg>
    ),
    Plus: () => (
        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 4v16m8-8H4" />
        </svg>
    ),
    Photo: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
    ),
    Table: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        </svg>
    ),
    ArrowsExchange: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
        </svg>
    ),
    DocumentText: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
    ),
    Question: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
    ),
    Target: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
        </svg>
    ),
    Pencil: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
        </svg>
    ),
    Upload: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
        </svg>
    ),
    Search: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
    ),
    Pdf: () => (
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
        </svg>
    )
};

export default function Builder({ auth, epreuve, school, canReview }) {
    const [activeTab, setActiveTab] = useState('sujet'); // 'sujet', 'corrige'
    const [isSaving, setIsSaving] = useState(false);
    const [uploadingImage, setUploadingImage] = useState(false);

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
                titre: p.titre || '',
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
                        numero: q.numero || '',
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

    // Somme des points alloués aux parties
    const totalPartiesAllocated = useMemo(() => {
        let sum = 0;
        parties.forEach(p => {
            sum += parseFloat(p.points) || 0;
        });
        return Math.round(sum * 100) / 100;
    }, [parties]);

    // Calcul du barème total des questions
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

    // Somme des questions par partie
    const getPartieQuestionsPoints = (partie) => {
        let sum = 0;
        (partie.elements || []).forEach(e => {
            (e.questions || []).forEach(q => {
                sum += parseFloat(q.points) || 0;
            });
        });
        return Math.round(sum * 100) / 100;
    };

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
                points: 5,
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
        let defaultTitre = '';
        let defaultContexte = '';
        let defaultData = {};
        let defaultQuestions = [];

        if (type === 'question_simple') {
            defaultTitre = 'Questions de cours & Définitions';
            defaultQuestions = [
                {
                    numero: '1.',
                    texte: '',
                    points: 1,
                    has_answer_space: false,
                    lines_count: 3,
                    reponse_attendue: '',
                    criteres_notation: '',
                }
            ];
        } else if (type === 'tableau_correspondance') {
            defaultTitre = 'Exercice d\'Appariement / Correspondance';
            defaultContexte = 'Faites correspondre chaque élément de la Colonne A à son correspondant de la Colonne B :';
            defaultData = {
                table_mode: 'correspondance',
                col_a_label: 'Colonne A (Notions)',
                col_b_label: 'Colonne B (Définitions / Rôles)',
                pairs: [
                    { left_code: '1.', left_text: '', right_code: 'a.', right_text: '' },
                    { left_code: '2.', left_text: '', right_code: 'b.', right_text: '' },
                    { left_code: '3.', left_text: '', right_code: 'c.', right_text: '' },
                    { left_code: '4.', left_text: '', right_code: 'd.', right_text: '' },
                ]
            };
            defaultQuestions = [
                {
                    numero: '1.',
                    texte: 'Recopiez et complétez les couples de correspondances (Exemple : 1-b ; 2-a...) :',
                    points: 2,
                    has_answer_space: true,
                    lines_count: 2,
                    reponse_attendue: '',
                    criteres_notation: '0.5 pt par association exacte',
                }
            ];
        } else if (type === 'tableau_donnees') {
            defaultTitre = 'Tableau d\'analyse de données';
            defaultContexte = 'Le tableau ci-dessous présente les résultats de mesures expérimentales :';
            defaultData = {
                table_mode: 'donnees',
                table: {
                    headers: ['Paramètre', 'Échantillon A', 'Échantillon B', 'Valeur de référence'],
                    rows: [
                        ['Ligne 1', '', '', ''],
                        ['Ligne 2', '', '', ''],
                        ['Ligne 3', '', '', ''],
                    ]
                }
            };
            defaultQuestions = [
                {
                    numero: '1.',
                    texte: 'Analysez les variations observées dans le tableau :',
                    points: 2,
                    has_answer_space: false,
                    lines_count: 3,
                    reponse_attendue: '',
                    criteres_notation: '',
                }
            ];
        } else if (type === 'image_document') {
            defaultTitre = 'Document Iconographique / Schéma';
            defaultContexte = 'Observez attentivement le document ci-dessous :';
            defaultData = {
                image_url: '',
                caption: 'Figure 1 : Schéma d\'étude',
                width_percent: 70,
            };
            defaultQuestions = [
                {
                    numero: '1.',
                    texte: 'Annotez les éléments indiqués sur le schéma :',
                    points: 2,
                    has_answer_space: false,
                    lines_count: 3,
                    reponse_attendue: '',
                    criteres_notation: '',
                }
            ];
        } else if (type === 'texte_questions') {
            defaultTitre = 'Texte d\'étude';
            defaultContexte = '';
            defaultData = {
                auteur: '',
                source: '',
            };
            defaultQuestions = [
                {
                    numero: '1.',
                    texte: '',
                    points: 2,
                    has_answer_space: false,
                    lines_count: 3,
                    reponse_attendue: '',
                    criteres_notation: '',
                }
            ];
        } else if (type === 'situation_probleme') {
            defaultTitre = 'Situation-Problème (APC)';
            defaultContexte = '';
            defaultData = {
                documents: [
                    { titre: 'Document 1 : Données contextuelles', contenu: '' }
                ]
            };
            defaultQuestions = [
                {
                    numero: 'Tâche 1 :',
                    texte: '',
                    points: 3,
                    has_answer_space: false,
                    lines_count: 4,
                    reponse_attendue: '',
                    criteres_notation: 'Pertinence: 1 pt | Utilisation outils: 1 pt | Cohérence: 1 pt',
                }
            ];
        } else if (type === 'dissertation') {
            defaultTitre = 'Sujet de Rédaction / Dissertation';
            defaultContexte = '';
            defaultData = {
                criteres: [
                    { nom: 'Compréhension du sujet & Problématisation', points: 4 },
                    { nom: 'Cohérence de l\'argumentation & Analyse', points: 8 },
                    { nom: 'Maîtrise de la langue & Vocabulaire', points: 6 },
                    { nom: 'Originalité & Présentation', points: 2 }
                ]
            };
            defaultQuestions = [
                {
                    numero: 'Sujet :',
                    texte: '',
                    points: 20,
                    has_answer_space: false,
                    lines_count: 6,
                    reponse_attendue: 'Plan détaillé et arguments attendus...',
                    criteres_notation: 'Selon la grille de critères ci-dessus',
                }
            ];
        }

        next[partieIndex].elements.push({
            type,
            titre: defaultTitre,
            contexte: defaultContexte,
            data: defaultData,
            questions: defaultQuestions,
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

    const updateElementData = (partieIndex, elemIndex, field, value) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex].data = {
            ...next[partieIndex].elements[elemIndex].data,
            [field]: value
        };
        setParties(next);
    };

    // ── GESTION DES TABLEAUX DE DONNÉES ──
    const addTableColumn = (partieIndex, elemIndex) => {
        const next = [...parties];
        const tbl = next[partieIndex].elements[elemIndex].data.table || { headers: [], rows: [] };
        const newColName = `Colonne ${tbl.headers.length + 1}`;
        tbl.headers.push(newColName);
        tbl.rows.forEach(r => r.push(''));
        next[partieIndex].elements[elemIndex].data.table = { ...tbl };
        setParties(next);
    };

    const removeTableColumn = (partieIndex, elemIndex, colIdx) => {
        const next = [...parties];
        const tbl = next[partieIndex].elements[elemIndex].data.table;
        if (!tbl || tbl.headers.length <= 1) return;
        tbl.headers.splice(colIdx, 1);
        tbl.rows.forEach(r => r.splice(colIdx, 1));
        next[partieIndex].elements[elemIndex].data.table = { ...tbl };
        setParties(next);
    };

    const addTableRow = (partieIndex, elemIndex) => {
        const next = [...parties];
        const tbl = next[partieIndex].elements[elemIndex].data.table || { headers: [], rows: [] };
        const newRow = new Array(tbl.headers.length).fill('');
        tbl.rows.push(newRow);
        next[partieIndex].elements[elemIndex].data.table = { ...tbl };
        setParties(next);
    };

    const removeTableRow = (partieIndex, elemIndex, rowIdx) => {
        const next = [...parties];
        const tbl = next[partieIndex].elements[elemIndex].data.table;
        if (!tbl || tbl.rows.length <= 1) return;
        tbl.rows.splice(rowIdx, 1);
        next[partieIndex].elements[elemIndex].data.table = { ...tbl };
        setParties(next);
    };

    const updateTableHeader = (partieIndex, elemIndex, colIdx, val) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex].data.table.headers[colIdx] = val;
        setParties(next);
    };

    const updateTableCell = (partieIndex, elemIndex, rowIdx, colIdx, val) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex].data.table.rows[rowIdx][colIdx] = val;
        setParties(next);
    };

    // ── GESTION DES TABLEAUX DE CORRESPONDANCE ──
    const addMatchingPair = (partieIndex, elemIndex) => {
        const next = [...parties];
        const pairs = next[partieIndex].elements[elemIndex].data.pairs || [];
        pairs.push({
            left_code: `${pairs.length + 1}.`,
            left_text: '',
            right_code: `${String.fromCharCode(97 + pairs.length)}.`,
            right_text: '',
        });
        next[partieIndex].elements[elemIndex].data.pairs = [...pairs];
        setParties(next);
    };

    const removeMatchingPair = (partieIndex, elemIndex, pairIdx) => {
        const next = [...parties];
        const pairs = next[partieIndex].elements[elemIndex].data.pairs || [];
        if (pairs.length <= 1) return;
        pairs.splice(pairIdx, 1);
        next[partieIndex].elements[elemIndex].data.pairs = [...pairs];
        setParties(next);
    };

    const updateMatchingPair = (partieIndex, elemIndex, pairIdx, field, val) => {
        const next = [...parties];
        next[partieIndex].elements[elemIndex].data.pairs[pairIdx][field] = val;
        setParties(next);
    };

    // ── UPLOAD D'IMAGE D'ÉPREUVE ──
    const handleImageUpload = (partieIndex, elemIndex, e) => {
        const file = e.target.files[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('image', file);

        setUploadingImage(true);
        fetch(route('epreuves.upload_image'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: formData,
        })
        .then(res => res.json())
        .then(data => {
            setUploadingImage(false);
            if (data.success && data.url) {
                updateElementData(partieIndex, elemIndex, 'image_url', data.url);
            } else {
                alert('Erreur lors du téléversement de l\'image.');
            }
        })
        .catch(err => {
            setUploadingImage(false);
            alert('Échec de l\'envoi de l\'image.');
        });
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
        setIsSaving(true);

        router.post(route('epreuves.save_structure', epreuve.id), {
            ...headerData,
            parties: parties,
        }, {
            preserveScroll: true,
            onFinish: () => setIsSaving(false),
            onSuccess: () => alert('Épreuve enregistrée avec succès.'),
        });
    };

    const handleSubmitForReview = () => {
        if (totalCalculatedPoints !== 20) {
            alert(`Attention : Le barème total de l'épreuve doit faire exactement 20.00 pts (actuel : ${totalCalculatedPoints} pts).`);
            return;
        }
        if (missingCorrigesCount > 0) {
            alert(`Attention : Il reste ${missingCorrigesCount} question(s) sans corrigé ! Veuillez remplir le corrigé-type avant de soumettre.`);
            setActiveTab('corrige');
            return;
        }

        router.post(route('epreuves.save_structure', epreuve.id), {
            ...headerData,
            parties: parties,
        }, {
            onSuccess: () => {
                router.post(route('epreuves.submit', epreuve.id));
            }
        });
    };

    const handleCenseurReview = (action) => {
        const notes = prompt(action === 'valider' ? 'Commentaire de validation (optionnel) :' : 'Motif du renvoi à l\'enseignant :');
        if (action === 'rejeter' && !notes) return;

        router.post(route('epreuves.review', epreuve.id), {
            action,
            censeur_notes: notes || '',
        });
    };

    const hasAnyElements = useMemo(() => parties.some(p => (p.elements || []).length > 0), [parties]);

    const applyQuickTemplate = (key) => {
        if (hasAnyElements && !confirm('Remplacer la structure actuelle par ce modèle pré-calibré sur 20 pts ?')) {
            return;
        }

        if (key === 'apc') {
            setParties([
                {
                    titre: 'PARTIE I : ÉVALUATION DES RESSOURCES',
                    sous_titre: 'Vérification des savoirs et savoir-faire essentiels',
                    points: 10,
                    elements: [
                        {
                            type: 'qcm',
                            titre: 'Exercice 1 : Questions à Choix Multiples (QCM)',
                            contexte: 'Choisissez la bonne réponse parmi les propositions suivantes.',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Question QCM 1...', points: 2, has_answer_space: false, lines_count: 1, reponse_attendue: 'Option A', criteres_notation: 'Exactitude' },
                                { numero: '2.', texte: 'Question QCM 2...', points: 2, has_answer_space: false, lines_count: 1, reponse_attendue: 'Option B', criteres_notation: 'Exactitude' },
                            ],
                        },
                        {
                            type: 'question_simple',
                            titre: 'Exercice 2 : Application directe du cours',
                            contexte: '',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Définir ou calculer...', points: 3, has_answer_space: true, lines_count: 3, reponse_attendue: '', criteres_notation: '' },
                                { numero: '2.', texte: 'Justifier la réponse...', points: 3, has_answer_space: true, lines_count: 3, reponse_attendue: '', criteres_notation: '' },
                            ],
                        },
                    ],
                },
                {
                    titre: 'PARTIE II : ÉVALUATION DES COMPÉTENCES',
                    sous_titre: 'Résolution d\'une situation-problème contextualisée',
                    points: 10,
                    elements: [
                        {
                            type: 'situation_probleme',
                            titre: 'Situation-Problème : Contexte de vie courante',
                            contexte: 'Décrivez ici la situation concrète rencontrée par l\'élève et les tâches à accomplir...',
                            data: {},
                            questions: [
                                { numero: 'Tâche 1 :', texte: 'Analyser le problème et proposer une démarche...', points: 5, has_answer_space: true, lines_count: 4, reponse_attendue: '', criteres_notation: 'Pertinence & Cohérence' },
                                { numero: 'Tâche 2 :', texte: 'Calculer / Conclure pour résoudre le problème...', points: 5, has_answer_space: true, lines_count: 4, reponse_attendue: '', criteres_notation: 'Justesse & Rédaction' },
                            ],
                        },
                    ],
                },
            ]);
        } else if (key === 'classique') {
            setParties([
                {
                    titre: 'ÉPREUVE CLASSIQUE — EXERCICES PROGRESSIFS',
                    sous_titre: 'Traitez tous les exercices dans l\'ordre de votre choix',
                    points: 20,
                    elements: [
                        {
                            type: 'question_simple',
                            titre: 'Exercice 1 : Connaissances fondamentales',
                            contexte: '',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Question 1...', points: 3, has_answer_space: true, lines_count: 3, reponse_attendue: '', criteres_notation: '' },
                                { numero: '2.', texte: 'Question 2...', points: 3, has_answer_space: true, lines_count: 3, reponse_attendue: '', criteres_notation: '' },
                            ],
                        },
                        {
                            type: 'question_simple',
                            titre: 'Exercice 2 : Exercice d\'application',
                            contexte: '',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Question 1...', points: 3.5, has_answer_space: true, lines_count: 4, reponse_attendue: '', criteres_notation: '' },
                                { numero: '2.', texte: 'Question 2...', points: 3.5, has_answer_space: true, lines_count: 4, reponse_attendue: '', criteres_notation: '' },
                            ],
                        },
                        {
                            type: 'question_simple',
                            titre: 'Exercice 3 : Problème de synthèse',
                            contexte: '',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Question 1...', points: 3.5, has_answer_space: true, lines_count: 4, reponse_attendue: '', criteres_notation: '' },
                                { numero: '2.', texte: 'Question 2...', points: 3.5, has_answer_space: true, lines_count: 4, reponse_attendue: '', criteres_notation: '' },
                            ],
                        },
                    ],
                },
            ]);
        } else if (key === 'qcm_vf') {
            setParties([
                {
                    titre: 'CONTRÔLE RAPIDE — QCM & VRAI/FAUX',
                    sous_titre: 'Répondez directement sur la fiche',
                    points: 20,
                    elements: [
                        {
                            type: 'qcm',
                            titre: 'Exercice 1 : Choix Multiples',
                            contexte: 'Cochez la bonne réponse.',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Question 1...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: '', criteres_notation: '' },
                                { numero: '2.', texte: 'Question 2...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: '', criteres_notation: '' },
                                { numero: '3.', texte: 'Question 3...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: '', criteres_notation: '' },
                                { numero: '4.', texte: 'Question 4...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: '', criteres_notation: '' },
                            ],
                        },
                        {
                            type: 'vrai_faux',
                            titre: 'Exercice 2 : Vrai ou Faux',
                            contexte: 'Indiquez si chaque affirmation est vraie ou fausse.',
                            data: {},
                            questions: [
                                { numero: '1.', texte: 'Affirmation 1...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: 'Vrai', criteres_notation: '' },
                                { numero: '2.', texte: 'Affirmation 2...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: 'Faux', criteres_notation: '' },
                                { numero: '3.', texte: 'Affirmation 3...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: 'Vrai', criteres_notation: '' },
                                { numero: '4.', texte: 'Affirmation 4...', points: 2.5, has_answer_space: false, lines_count: 1, reponse_attendue: 'Faux', criteres_notation: '' },
                            ],
                        },
                    ],
                },
            ]);
        } else if (key === 'dissertation') {
            setParties([
                {
                    titre: 'SUJET DE RÉDACTION / DISSERTATION',
                    sous_titre: 'Traitez le sujet de manière structurée (Introduction, Développement, Conclusion)',
                    points: 20,
                    elements: [
                        {
                            type: 'dissertation',
                            titre: 'Sujet unique',
                            contexte: 'Rédigez votre devoir en veillant à la clarté des idées et à l\'orthographe.',
                            data: {},
                            questions: [
                                { numero: 'Sujet :', texte: 'Énoncé du sujet de dissertation ou de commentaire...', points: 20, has_answer_space: false, lines_count: 12, reponse_attendue: 'Plan détaillé attendu...', criteres_notation: 'Compréhension (6 pts), Argumentation (8 pts), Expression (6 pts)' },
                            ],
                        },
                    ],
                },
            ]);
        }
    };

    const autoBalanceTo20 = () => {
        if (totalCalculatedPoints <= 0) return;
        const factor = 20 / totalCalculatedPoints;
        let running = 0;
        const flatRefs = [];
        const next = parties.map(p => ({
            ...p,
            elements: (p.elements || []).map(el => ({
                ...el,
                questions: (el.questions || []).map(q => {
                    const scaled = Math.max(0.25, Math.round((parseFloat(q.points) || 0) * factor * 4) / 4);
                    running += scaled;
                    const cloned = { ...q, points: scaled };
                    flatRefs.push(cloned);
                    return cloned;
                }),
            })),
        }));
        if (flatRefs.length > 0) {
            const diff = Math.round((20 - running) * 100) / 100;
            flatRefs[flatRefs.length - 1].points = Math.max(0.25, Math.round((flatRefs[flatRefs.length - 1].points + diff) * 100) / 100);
        }
        next.forEach(p => {
            p.points = Math.round(
                (p.elements || []).reduce((acc, el) => acc + (el.questions || []).reduce((s, q) => s + (parseFloat(q.points) || 0), 0), 0) * 100
            ) / 100;
        });
        setParties(next);
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <Link href={route('epreuves.index')} className="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-bold flex items-center gap-1">
                                <span>←</span> Banque des épreuves
                            </Link>
                            <span className="text-gray-300 dark:text-white/20 text-xs">•</span>
                            <span className="text-xs text-gray-500 font-bold uppercase">{epreuve.classe?.nom} • {epreuve.matiere?.nom}</span>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Atelier de Conception d'Épreuve
                        </h2>
                    </div>

                    {/* Jauges Barème */}
                    <div className="flex flex-wrap items-center gap-3">
                        {/* Objectif Parties */}
                        <div className="px-3.5 py-2 rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-slate-900 shadow-sm text-xs">
                            <span className="block text-[9px] font-black uppercase text-gray-400 tracking-wider">Objectif Parties</span>
                            <span className="font-black text-gray-900 dark:text-white">{totalPartiesAllocated.toFixed(2)} / 20.00 pts</span>
                        </div>

                        {/* Barème Questions */}
                        <div className={`px-4 py-2 rounded-2xl border flex items-center gap-3 shadow-sm ${
                            totalCalculatedPoints === 20
                                ? 'bg-emerald-50 border-emerald-300 dark:bg-emerald-950/60 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200'
                                : totalCalculatedPoints < 20
                                    ? 'bg-amber-50 border-amber-300 dark:bg-amber-950/60 dark:border-amber-700 text-amber-800 dark:text-amber-200'
                                    : 'bg-red-50 border-red-300 dark:bg-red-950/60 dark:border-red-700 text-red-800 dark:text-red-200'
                        }`}>
                            <div>
                                <span className="block text-[9px] font-black uppercase tracking-wider">Total Questions</span>
                                <span className="text-base font-black">{totalCalculatedPoints.toFixed(2)} / 20.00 pts</span>
                            </div>
                            {totalCalculatedPoints > 0 && totalCalculatedPoints !== 20 && (
                                <button
                                    type="button"
                                    onClick={autoBalanceTo20}
                                    title="Ajuster proportionnellement tous les points pour obtenir exactement 20.00"
                                    className="px-2.5 py-1 rounded-lg bg-white/80 dark:bg-black/40 text-[10px] font-black uppercase hover:bg-white transition-all"
                                >
                                    Équilibrer / 20
                                </button>
                            )}
                            <div className="w-5 h-5 flex items-center justify-center rounded-full bg-white/60 dark:bg-black/30 font-bold">
                                {totalCalculatedPoints === 20 ? <Icons.Check /> : <Icons.Target />}
                            </div>
                        </div>

                        <button
                            onClick={handleSave}
                            disabled={isSaving}
                            className="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-black rounded-xl bg-gray-900 text-white dark:bg-white dark:text-gray-900 hover:opacity-90 shadow-md transition-all"
                        >
                            <Icons.Save />
                            {isSaving ? 'Enregistrement...' : 'Enregistrer'}
                        </button>

                        {epreuve.statut !== 'valide' && (
                            <button
                                onClick={handleSubmitForReview}
                                className="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all"
                            >
                                <Icons.Send />
                                Soumettre au Censeur
                            </button>
                        )}

                        {canReview && epreuve.statut === 'en_attente' && (
                            <div className="flex items-center gap-2">
                                <button
                                    onClick={() => handleCenseurReview('valider')}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700"
                                >
                                    <Icons.Check /> Valider
                                </button>
                                <button
                                    onClick={() => handleCenseurReview('rejeter')}
                                    className="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-black rounded-xl bg-red-600 text-white hover:bg-red-700"
                                >
                                    <Icons.X /> Renvoyer
                                </button>
                            </div>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`Éditeur — ${epreuve.titre}`} />

            <div className="max-w-7xl mx-auto space-y-6 pb-16">
                {/* ── ALERTE NOTES DU CENSEUR ── */}
                {epreuve.statut === 'brouillon' && epreuve.censeur_notes && (
                    <div className="bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700 rounded-2xl p-4 flex items-start gap-3">
                        <div className="text-amber-600 dark:text-amber-400 mt-0.5"><Icons.Target /></div>
                        <div>
                            <p className="text-xs font-black text-amber-900 dark:text-amber-200 uppercase tracking-wide mb-1">
                                Épreuve renvoyée par le Censeur — Corrections requises
                            </p>
                            <p className="text-xs text-amber-800 dark:text-amber-300 font-medium">
                                {epreuve.censeur_notes}
                            </p>
                        </div>
                    </div>
                )}

                {/* ── BADGE VALIDÉE ── */}
                {epreuve.statut === 'valide' && (
                    <div className="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 rounded-2xl p-4 flex items-center gap-3">
                        <div className="text-emerald-600 dark:text-emerald-400"><Icons.Check /></div>
                        <div>
                            <p className="text-xs font-black text-emerald-900 dark:text-emerald-200 uppercase tracking-wide">
                                Épreuve validée — Prête pour l'impression officielle
                            </p>
                            {epreuve.censeur_notes && (
                                <p className="text-xs text-emerald-700 dark:text-emerald-300 mt-0.5">
                                    Note du censeur : {epreuve.censeur_notes}
                                </p>
                            )}
                        </div>
                    </div>
                )}

                {/* ── ONGLETS : SUJET / CORRIGÉ ── */}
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
                            <Icons.DocumentText />
                            1. Le Sujet & Structure
                        </button>

                        <button
                            onClick={() => setActiveTab('corrige')}
                            className={`px-5 py-3 text-xs font-black border-b-2 transition-all flex items-center gap-2 ${
                                activeTab === 'corrige'
                                    ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-900 dark:hover:text-white'
                            }`}
                        >
                            <Icons.Check />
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
                            className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg bg-gray-100 dark:bg-white/10 hover:bg-gray-200 text-gray-800 dark:text-gray-200 transition-colors"
                        >
                            <Icons.Pdf /> Sujet PDF
                        </a>
                        <a
                            href={route('epreuves.pdf', { id: epreuve.id, mode: 'corrige' })}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300 transition-colors"
                        >
                            <Icons.Check /> Corrigé PDF
                        </a>
                    </div>
                </div>

                {/* ══════════════════════════════════════════════════════════════ */}
                {/* ONGLET 1 : LE SUJET D'ÉPREUVE                                 */}
                {/* ══════════════════════════════════════════════════════════════ */}
                {activeTab === 'sujet' && (
                    <div className="space-y-6">
                        {/* Assistant de démarrage rapide : Modèles en 1 clic */}
                        <div className={`rounded-2xl p-4 border transition-all ${
                            !hasAnyElements
                                ? 'bg-emerald-50/80 dark:bg-emerald-950/30 border-emerald-300 dark:border-emerald-700'
                                : 'bg-white dark:bg-slate-900 border-gray-200 dark:border-white/10'
                        }`}>
                            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div className="text-xs font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                        Modèles prêts à l'emploi (20 pts)
                                    </div>
                                    <p className="text-[11px] text-gray-600 dark:text-gray-300">
                                        {!hasAnyElements
                                            ? 'Démarrez en 1 clic avec une structure pré-remplie, puis modifiez simplement les textes :'
                                            : 'Remplacer ou réinitialiser la structure avec un modèle pré-calibré :'}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <button type="button" onClick={() => applyQuickTemplate('apc')} className="px-3 py-1.5 rounded-xl text-xs font-black bg-emerald-600 text-white hover:bg-emerald-700 transition-colors">
                                        APC Cameroun (20 pts)
                                    </button>
                                    <button type="button" onClick={() => applyQuickTemplate('classique')} className="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition-colors">
                                        3 Exercices Classiques
                                    </button>
                                    <button type="button" onClick={() => applyQuickTemplate('qcm_vf')} className="px-3 py-1.5 rounded-xl text-xs font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 hover:bg-purple-100 transition-colors">
                                        QCM + Vrai/Faux
                                    </button>
                                    <button type="button" onClick={() => applyQuickTemplate('dissertation')} className="px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 transition-colors">
                                        Dissertation
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Paramètres de l'en-tête */}
                        <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-5 shadow-sm">
                            <h4 className="text-xs font-black uppercase tracking-wider text-gray-400 mb-3">
                                En-tête de l'épreuve
                            </h4>
                            <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
                                <div className="sm:col-span-2">
                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">Titre de l'épreuve</label>
                                    <input
                                        type="text"
                                        placeholder="Ex: Évaluation Séquence N° 3"
                                        value={headerData.titre}
                                        onChange={(e) => setHeaderData({ ...headerData, titre: e.target.value })}
                                        className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-2.5"
                                    />
                                </div>
                                <div>
                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">Durée</label>
                                    <input
                                        type="text"
                                        placeholder="Ex: 2h00"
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

                        {/* Les Grandes Parties */}
                        {parties.map((partie, pIdx) => {
                            const pQuestionsPts = getPartieQuestionsPoints(partie);
                            const pTargetPts = parseFloat(partie.points) || 0;
                            const isBalanced = pQuestionsPts === pTargetPts;

                            return (
                                <div key={pIdx} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 shadow-sm space-y-5">
                                    {/* En-tête de la partie avec définition de barème */}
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

                                        {/* Définition du barème de la partie par l'enseignant */}
                                        <div className="flex items-center gap-4">
                                            <div className="flex items-center gap-2 bg-gray-50 dark:bg-slate-800/60 px-3 py-1.5 rounded-xl border border-gray-200 dark:border-white/10">
                                                <span className="text-[10px] font-black uppercase text-gray-400">Objectif Partie :</span>
                                                <input
                                                    type="number"
                                                    step="0.5"
                                                    min="0.5"
                                                    max="20"
                                                    value={partie.points}
                                                    onChange={(e) => updatePartie(pIdx, 'points', parseFloat(e.target.value) || 0)}
                                                    className="w-14 text-center text-xs font-black rounded-lg border border-gray-300 dark:border-white/20 dark:bg-slate-700 py-1"
                                                />
                                                <span className="text-xs font-bold text-gray-500">pts</span>
                                            </div>

                                            {/* Comparateur Questions / Objectif */}
                                            <div className={`px-2.5 py-1 rounded-lg text-xs font-bold ${
                                                isBalanced
                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                                    : pQuestionsPts < pTargetPts
                                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                                        : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300'
                                            }`}>
                                                Questions : {pQuestionsPts} / {pTargetPts} pts
                                            </div>

                                            <button
                                                type="button"
                                                onClick={() => removePartie(pIdx)}
                                                className="text-gray-400 hover:text-red-500 p-1"
                                                title="Supprimer la partie"
                                            >
                                                <Icons.Trash />
                                            </button>
                                        </div>
                                    </div>

                                    {/* Éléments modulables dans la partie */}
                                    <div className="space-y-5">
                                        {partie.elements.map((elem, eIdx) => (
                                            <div key={eIdx} className="bg-gray-50/70 dark:bg-slate-800/40 border border-gray-200/80 dark:border-white/5 rounded-2xl p-5 space-y-4">
                                                {/* Titre & type du bloc */}
                                                <div className="flex items-center justify-between gap-3">
                                                    <div className="flex items-center gap-2 flex-1">
                                                        <span className="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 flex items-center gap-1.5 shrink-0">
                                                            {elem.type === 'question_simple' && <><Icons.Question /> Questions de cours</>}
                                                            {elem.type === 'tableau_correspondance' && <><Icons.ArrowsExchange /> Appariement / Correspondances</>}
                                                            {elem.type === 'tableau_donnees' && <><Icons.Table /> Tableau de Données</>}
                                                            {elem.type === 'image_document' && <><Icons.Photo /> Illustration / Schéma</>}
                                                            {elem.type === 'texte_questions' && <><Icons.DocumentText /> Texte d'étude</>}
                                                            {elem.type === 'situation_probleme' && <><Icons.Target /> Situation-Problème APC</>}
                                                            {elem.type === 'dissertation' && <><Icons.Pencil /> Dissertation / Rédaction</>}
                                                        </span>
                                                        <input
                                                            type="text"
                                                            value={elem.titre}
                                                            onChange={(e) => updateElement(pIdx, eIdx, 'titre', e.target.value)}
                                                            className="font-bold text-xs bg-transparent border-0 p-1 text-gray-800 dark:text-gray-200 focus:ring-0 flex-1"
                                                            placeholder="Titre de l'exercice ou de l'activité..."
                                                        />
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => removeElement(pIdx, eIdx)}
                                                        className="text-gray-400 hover:text-red-500 text-xs font-bold inline-flex items-center gap-1"
                                                    >
                                                        <Icons.Trash /> Supprimer ce bloc
                                                    </button>
                                                </div>

                                                {/* Contexte textuel ou consignes */}
                                                <div>
                                                    <label className="text-[10px] font-bold text-gray-400 block mb-1">
                                                        Consigne générale / Contexte du bloc :
                                                    </label>
                                                    <textarea
                                                        rows="2"
                                                        value={elem.contexte}
                                                        onChange={(e) => updateElement(pIdx, eIdx, 'contexte', e.target.value)}
                                                        className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-2.5"
                                                        placeholder="Saisissez ici l'introduction, la consigne ou le texte support..."
                                                    />
                                                </div>

                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {/* CAS 1 : TABLEAU DE CORRESPONDANCES (APPARIEMENT)           */}
                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {(elem.type === 'tableau_correspondance' || elem.data?.table_mode === 'correspondance') && (
                                                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-4 space-y-3">
                                                        <div className="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-white/5">
                                                            <span className="text-xs font-black uppercase text-gray-700 dark:text-gray-300">
                                                                Configuration des deux colonnes à relier
                                                            </span>
                                                            <button
                                                                type="button"
                                                                onClick={() => addMatchingPair(pIdx, eIdx)}
                                                                className="inline-flex items-center gap-1 px-3 py-1 text-xs font-bold rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 hover:bg-emerald-100"
                                                            >
                                                                <Icons.Plus /> Ajouter une paire
                                                            </button>
                                                        </div>

                                                        {/* Libellés des colonnes */}
                                                        <div className="grid grid-cols-2 gap-4">
                                                            <div>
                                                                <label className="text-[10px] font-bold text-gray-400 block mb-1">Titre Colonne A</label>
                                                                <input
                                                                    type="text"
                                                                    placeholder="Ex: Colonne A (Notions / Éléments)"
                                                                    value={elem.data.col_a_label || ''}
                                                                    onChange={(e) => updateElementData(pIdx, eIdx, 'col_a_label', e.target.value)}
                                                                    className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                />
                                                            </div>
                                                            <div>
                                                                <label className="text-[10px] font-bold text-gray-400 block mb-1">Titre Colonne B</label>
                                                                <input
                                                                    type="text"
                                                                    placeholder="Ex: Colonne B (Définitions / Rôles)"
                                                                    value={elem.data.col_b_label || ''}
                                                                    onChange={(e) => updateElementData(pIdx, eIdx, 'col_b_label', e.target.value)}
                                                                    className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                />
                                                            </div>
                                                        </div>

                                                        {/* Liste des paires de correspondances */}
                                                        <div className="space-y-2 pt-2">
                                                            {(elem.data.pairs || []).map((pair, pairIdx) => (
                                                                <div key={pairIdx} className="flex items-center gap-2">
                                                                    {/* Gauche */}
                                                                    <input
                                                                        type="text"
                                                                        placeholder="1."
                                                                        value={pair.left_code}
                                                                        onChange={(e) => updateMatchingPair(pIdx, eIdx, pairIdx, 'left_code', e.target.value)}
                                                                        className="w-12 text-center text-xs font-black rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5 shrink-0"
                                                                    />
                                                                    <input
                                                                        type="text"
                                                                        placeholder="Élément ou terme de gauche..."
                                                                        value={pair.left_text}
                                                                        onChange={(e) => updateMatchingPair(pIdx, eIdx, pairIdx, 'left_text', e.target.value)}
                                                                        className="flex-1 text-xs font-medium rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5"
                                                                    />

                                                                    <span className="text-gray-400 font-bold px-1">↔</span>

                                                                    {/* Droite */}
                                                                    <input
                                                                        type="text"
                                                                        placeholder="a."
                                                                        value={pair.right_code}
                                                                        onChange={(e) => updateMatchingPair(pIdx, eIdx, pairIdx, 'right_code', e.target.value)}
                                                                        className="w-12 text-center text-xs font-black rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5 shrink-0"
                                                                    />
                                                                    <input
                                                                        type="text"
                                                                        placeholder="Définition ou correspondant de droite..."
                                                                        value={pair.right_text}
                                                                        onChange={(e) => updateMatchingPair(pIdx, eIdx, pairIdx, 'right_text', e.target.value)}
                                                                        className="flex-1 text-xs font-medium rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5"
                                                                    />

                                                                    <button
                                                                        type="button"
                                                                        onClick={() => removeMatchingPair(pIdx, eIdx, pairIdx)}
                                                                        className="text-gray-300 hover:text-red-500 p-1"
                                                                    >
                                                                        <Icons.Trash />
                                                                    </button>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    </div>
                                                )}

                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {/* CAS 2 : TABLEAU DE DONNÉES / ANALYSE (N COLONNES & LIGNES) */}
                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {(elem.type === 'tableau_donnees' || elem.data?.table_mode === 'donnees') && (
                                                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-4 space-y-3">
                                                        <div className="flex items-center justify-between pb-2 border-b border-gray-100 dark:border-white/5">
                                                            <span className="text-xs font-black uppercase text-gray-700 dark:text-gray-300">
                                                                Éditeur de Données du Tableau
                                                            </span>
                                                            <div className="flex items-center gap-2">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => addTableColumn(pIdx, eIdx)}
                                                                    className="inline-flex items-center gap-1 px-3 py-1 text-xs font-bold rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-slate-800 text-gray-800 dark:text-gray-200"
                                                                >
                                                                    <Icons.Plus /> + Colonne
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => addTableRow(pIdx, eIdx)}
                                                                    className="inline-flex items-center gap-1 px-3 py-1 text-xs font-bold rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 hover:bg-emerald-100"
                                                                >
                                                                    <Icons.Plus /> + Ligne
                                                                </button>
                                                            </div>
                                                        </div>

                                                        {/* Grille du tableau éditable */}
                                                        <div className="overflow-x-auto border border-gray-200 dark:border-white/10 rounded-xl">
                                                            <table className="w-full text-xs text-left">
                                                                <thead className="bg-gray-50 dark:bg-slate-800 border-b border-gray-200 dark:border-white/10">
                                                                    <tr>
                                                                        {(elem.data?.table?.headers || []).map((header, cIdx) => (
                                                                            <th key={cIdx} className="p-2 min-w-[140px]">
                                                                                <div className="flex items-center gap-1">
                                                                                    <input
                                                                                        type="text"
                                                                                        placeholder={`En-tête ${cIdx + 1}`}
                                                                                        value={header}
                                                                                        onChange={(e) => updateTableHeader(pIdx, eIdx, cIdx, e.target.value)}
                                                                                        className="w-full text-xs font-black rounded-lg border border-gray-300 dark:border-white/20 dark:bg-slate-700 p-1"
                                                                                    />
                                                                                    {(elem.data?.table?.headers || []).length > 1 && (
                                                                                        <button
                                                                                            type="button"
                                                                                            onClick={() => removeTableColumn(pIdx, eIdx, cIdx)}
                                                                                            className="text-gray-300 hover:text-red-500 p-0.5"
                                                                                            title="Supprimer la colonne"
                                                                                        >
                                                                                            <Icons.X />
                                                                                        </button>
                                                                                    )}
                                                                                </div>
                                                                            </th>
                                                                        ))}
                                                                        <th className="w-10"></th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody className="divide-y divide-gray-100 dark:divide-white/5">
                                                                    {(elem.data?.table?.rows || []).map((row, rIdx) => (
                                                                        <tr key={rIdx}>
                                                                            {row.map((cell, cIdx) => (
                                                                                <td key={cIdx} className="p-2">
                                                                                    <input
                                                                                        type="text"
                                                                                        placeholder="Donnée..."
                                                                                        value={cell}
                                                                                        onChange={(e) => updateTableCell(pIdx, eIdx, rIdx, cIdx, e.target.value)}
                                                                                        className="w-full text-xs font-medium rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1"
                                                                                    />
                                                                                </td>
                                                                            ))}
                                                                            <td className="p-2 text-center">
                                                                                {(elem.data?.table?.rows || []).length > 1 && (
                                                                                    <button
                                                                                        type="button"
                                                                                        onClick={() => removeTableRow(pIdx, eIdx, rIdx)}
                                                                                        className="text-gray-300 hover:text-red-500"
                                                                                        title="Supprimer la ligne"
                                                                                    >
                                                                                        <Icons.Trash />
                                                                                    </button>
                                                                                )}
                                                                            </td>
                                                                        </tr>
                                                                    ))}
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                )}

                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {/* CAS 3 : ILLUSTRATION / SCHÉMA / DOCUMENT ICONOGRAPHIQUE    */}
                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {elem.type === 'image_document' && (
                                                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-4 space-y-4">
                                                        <span className="text-xs font-black uppercase text-gray-700 dark:text-gray-300 block pb-1 border-b">
                                                            Insertion du Document Visuel ou Schéma
                                                        </span>

                                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                            {/* Upload local */}
                                                            <div>
                                                                <label className="text-[10px] font-bold text-gray-400 block mb-1">
                                                                    Téléverser une image (depuis votre ordinateur)
                                                                </label>
                                                                <input
                                                                    type="file"
                                                                    accept="image/*"
                                                                    onChange={(e) => handleImageUpload(pIdx, eIdx, e)}
                                                                    className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-black file:bg-emerald-600 file:text-white"
                                                                />
                                                                {uploadingImage && <span className="text-xs text-emerald-600 font-bold mt-1 block">Envoi de l'image en cours...</span>}
                                                            </div>

                                                            {/* URL directe de l'image */}
                                                            <div>
                                                                <label className="text-[10px] font-bold text-gray-400 block mb-1">
                                                                    Ou coller l'adresse URL d'une image web
                                                                </label>
                                                                <input
                                                                    type="text"
                                                                    placeholder="https://exemple.com/schema-appareil.png"
                                                                    value={elem.data.image_url || ''}
                                                                    onChange={(e) => updateElementData(pIdx, eIdx, 'image_url', e.target.value)}
                                                                    className="w-full text-xs font-medium rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                />
                                                            </div>
                                                        </div>

                                                        {/* Légende & Taille */}
                                                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                                            <div className="sm:col-span-2">
                                                                <label className="text-[10px] font-bold text-gray-400 block mb-1">Légende / Titre de la figure</label>
                                                                <input
                                                                    type="text"
                                                                    placeholder="Ex: Figure 1 : Coupe transversale du moteur thermique"
                                                                    value={elem.data.caption || ''}
                                                                    onChange={(e) => updateElementData(pIdx, eIdx, 'caption', e.target.value)}
                                                                    className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                />
                                                            </div>
                                                            <div>
                                                                <label className="text-[10px] font-bold text-gray-400 block mb-1">Largeur d'affichage</label>
                                                                <select
                                                                    value={elem.data.width_percent || 70}
                                                                    onChange={(e) => updateElementData(pIdx, eIdx, 'width_percent', parseInt(e.target.value))}
                                                                    className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                >
                                                                    <option value={40}>Petite (40%)</option>
                                                                    <option value={60}>Moyenne (60%)</option>
                                                                    <option value={80}>Grande (80%)</option>
                                                                    <option value={100}>Pleine largeur (100%)</option>
                                                                </select>
                                                            </div>
                                                        </div>

                                                        {/* Aperçu direct de l'image */}
                                                        {elem.data.image_url && (
                                                            <div className="text-center p-3 border border-dashed border-gray-200 dark:border-white/10 rounded-xl bg-gray-50/50 dark:bg-slate-800/40">
                                                                <img
                                                                    src={elem.data.image_url}
                                                                    alt="Aperçu"
                                                                    className="max-h-48 mx-auto rounded-lg shadow-sm border border-gray-200 dark:border-white/10"
                                                                />
                                                                {elem.data.caption && (
                                                                    <p className="text-[11px] font-bold text-gray-500 italic mt-2">{elem.data.caption}</p>
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                )}

                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {/* CAS 4 : SITUATION-PROBLÈME APC (DOCUMENTS RESSOURCES)      */}
                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {elem.type === 'situation_probleme' && (
                                                    <div className="space-y-3">
                                                        <div className="flex items-center justify-between">
                                                            <span className="text-[10px] font-black uppercase text-gray-400">Documents Ressources de la situation :</span>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    const next = [...parties];
                                                                    const docs = next[partieIndex].elements[elemIndex].data.documents || [];
                                                                    docs.push({ titre: `Document ${docs.length + 1}`, contenu: '' });
                                                                    next[partieIndex].elements[elemIndex].data.documents = [...docs];
                                                                    setParties(next);
                                                                }}
                                                                className="text-xs font-bold text-emerald-600 hover:underline"
                                                            >
                                                                + Ajouter un document ressource
                                                            </button>
                                                        </div>

                                                        {(elem.data?.documents || []).map((doc, docIdx) => (
                                                            <div key={docIdx} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-xl p-3 space-y-2">
                                                                <div className="flex items-center justify-between">
                                                                    <input
                                                                        type="text"
                                                                        placeholder={`Document ${docIdx + 1} : Titre du document...`}
                                                                        value={doc.titre}
                                                                        onChange={(e) => {
                                                                            const next = [...parties];
                                                                            next[partieIndex].elements[elemIndex].data.documents[docIdx].titre = e.target.value;
                                                                            setParties(next);
                                                                        }}
                                                                        className="font-bold text-xs rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5 flex-1 mr-2"
                                                                    />
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            const next = [...parties];
                                                                            next[partieIndex].elements[elemIndex].data.documents.splice(docIdx, 1);
                                                                            setParties(next);
                                                                        }}
                                                                        className="text-gray-300 hover:text-red-500"
                                                                    >
                                                                        <Icons.Trash />
                                                                    </button>
                                                                </div>
                                                                <textarea
                                                                    rows="2"
                                                                    placeholder="Contenu textuel ou données du document ressource..."
                                                                    value={doc.contenu}
                                                                    onChange={(e) => {
                                                                        const next = [...parties];
                                                                        next[partieIndex].elements[elemIndex].data.documents[docIdx].contenu = e.target.value;
                                                                        setParties(next);
                                                                    }}
                                                                    className="w-full text-xs rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                />
                                                            </div>
                                                        ))}
                                                    </div>
                                                )}

                                                {/* ══════════════════════════════════════════════════════════ */}
                                                {/* QUESTIONS ASSOCIÉES AU BLOC                               */}
                                                {/* ══════════════════════════════════════════════════════════ */}
                                                <div className="space-y-3 pt-2">
                                                    <span className="text-[10px] font-black uppercase text-gray-400 block">
                                                        Questions / Consignes des élèves :
                                                    </span>

                                                    {elem.questions.map((q, qIdx) => (
                                                        <div key={qIdx} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-xl p-3.5 space-y-2 shadow-sm">
                                                            <div className="flex items-start gap-2">
                                                                <input
                                                                    type="text"
                                                                    placeholder={`${qIdx + 1}.`}
                                                                    value={q.numero}
                                                                    onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'numero', e.target.value)}
                                                                    className="w-14 text-center text-xs font-black rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
                                                                />
                                                                <textarea
                                                                    rows="2"
                                                                    placeholder="Énoncé de la question ou consigne de l'élève..."
                                                                    value={q.texte}
                                                                    onChange={(e) => updateQuestion(pIdx, eIdx, qIdx, 'texte', e.target.value)}
                                                                    className="flex-1 text-xs font-medium rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-2"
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
                                                                            className="w-16 text-center text-xs font-black rounded-lg border border-gray-200 dark:border-white/10 dark:bg-slate-800 p-1.5"
                                                                        />
                                                                        <span className="text-[10px] font-bold text-gray-400">pts</span>
                                                                    </div>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => removeQuestion(pIdx, eIdx, qIdx)}
                                                                        className="text-gray-300 hover:text-red-500 text-xs inline-flex items-center gap-1 mt-1"
                                                                    >
                                                                        <Icons.Trash />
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
                                                        className="w-full py-2 border-2 border-dashed border-gray-200 dark:border-white/10 rounded-xl text-xs font-bold text-gray-500 hover:text-emerald-600 hover:border-emerald-500 transition-all text-center inline-flex items-center justify-center gap-1.5"
                                                    >
                                                        <Icons.Plus /> Ajouter une question à cet exercice
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>

                                    {/* Menu d'insertion des types de blocs */}
                                    <div className="pt-2">
                                        <span className="text-[10px] font-black uppercase tracking-wider text-gray-400 block mb-2">
                                            + Insérer un bloc d'exercice dans cette partie :
                                        </span>
                                        <div className="flex flex-wrap gap-2">
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'question_simple')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-white/10 dark:hover:bg-white/20 text-gray-800 dark:text-gray-200 transition-colors"
                                            >
                                                <Icons.Question /> Questions de cours
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'tableau_correspondance')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 transition-colors"
                                            >
                                                <Icons.ArrowsExchange /> Tableau Correspondances
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'tableau_donnees')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 transition-colors"
                                            >
                                                <Icons.Table /> Tableau de Données
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'image_document')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 transition-colors"
                                            >
                                                <Icons.Photo /> Illustration / Schéma
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'texte_questions')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-blue-50 hover:bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 transition-colors"
                                            >
                                                <Icons.DocumentText /> Texte d'étude
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'situation_probleme')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 transition-colors"
                                            >
                                                <Icons.Target /> Situation-Problème APC
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => addElement(pIdx, 'dissertation')}
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-200 transition-colors"
                                            >
                                                <Icons.Pencil /> Dissertation
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}

                        <button
                            type="button"
                            onClick={addPartie}
                            className="w-full py-4 border-2 border-dashed border-gray-300 dark:border-white/20 rounded-3xl text-sm font-black text-gray-600 dark:text-gray-300 hover:text-emerald-600 hover:border-emerald-500 transition-all text-center inline-flex items-center justify-center gap-2"
                        >
                            <Icons.Plus /> Ajouter une Grande Partie à l'Épreuve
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
                                <h3 className="font-black text-sm uppercase text-gray-900 dark:text-white border-b pb-2 flex items-center justify-between">
                                    <span>{partie.titre}</span>
                                    <span className="text-xs text-emerald-600">{partie.points} pts</span>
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
                                                        Réponse attendue / Éléments de solution :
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
                                                        placeholder="Détail du barème (ex: 0.5 pt démarche + 0.5 pt résultat + 0.5 pt unité)..."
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
