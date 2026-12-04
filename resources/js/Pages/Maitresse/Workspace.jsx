import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

const SHEET_TYPES = [
    { value: 'coloriage', label: 'Coloriage (image à colorier)' },
    { value: 'observation', label: 'Image à examiner / compléter' },
    { value: 'texte_lecture', label: 'Texte à lire adapté' },
    { value: 'comptine', label: 'Comptine / Chanson éducative' },
    { value: 'recit', label: 'Récit célèbre adapté au niveau' },
    { value: 'dictee', label: 'Dictée préparée' },
    { value: 'methode', label: 'Méthode pédagogique (séance)' },
];

const CATEGORIES = [
    { value: 'animal', label: 'Animal' },
    { value: 'objet', label: 'Objet' },
    { value: 'lieu', label: 'Lieu' },
    { value: 'personne', label: 'Personne / Métier' },
    { value: 'famille', label: 'Famille' },
    { value: 'ecole', label: 'École' },
    { value: 'autre', label: 'Autre thème' },
];

const MASTERY_BADGES = {
    A: 'bg-emerald-100 text-emerald-800 border-emerald-300',
    ECA: 'bg-amber-100 text-amber-800 border-amber-300',
    NA: 'bg-red-100 text-red-800 border-red-300',
};

export default function Workspace({
    auth,
    school,
    isDirector,
    classes = [],
    selectedClasseId,
    matieres = [],
    eleves = [],
    profiles = [],
    sheets = [],
    logbooks = [],
    cycle,
}) {
    const [tab, setTab] = useState('profiles'); // 'profiles', 'atelier', 'logbook'
    const [feedbackByLogId, setFeedbackByLogId] = useState({});

    const skillForm = useForm({
        eleve_id: eleves[0]?.id || '',
        classe_id: selectedClasseId || '',
        matiere_id: matieres[0]?.id || '',
        period: 'Trimestre 1',
        mastery_level: 'A',
        strengths: '',
        weaknesses: '',
        recommendations: '',
    });

    const sheetForm = useForm({
        classe_id: selectedClasseId || '',
        matiere_id: matieres[0]?.id || '',
        type: 'coloriage',
        category: 'animal',
        theme_subject: '',
        title: '',
        target_level: classes.find(c => c.id === selectedClasseId)?.nom || 'Maternelle / Primaire',
        content: '',
        instructions: '',
        pedagogical_method: '',
    });

    const logbookForm = useForm({
        classe_id: selectedClasseId || '',
        matiere_id: matieres[0]?.id || '',
        log_date: new Date().toISOString().slice(0, 10),
        activities_done: '',
        progression_percent: 50,
        remarks: '',
        needs_or_requests: '',
    });

    const changeClass = (classeId) => {
        router.get(route('maitresse.workspace'), { classe_id: classeId }, { preserveState: false });
    };

    const submitSkill = (e) => {
        e.preventDefault();
        skillForm.post(route('maitresse.skill_profiles.store'), {
            preserveScroll: true,
            onSuccess: () => skillForm.reset('strengths', 'weaknesses', 'recommendations'),
        });
    };

    const submitSheet = (e) => {
        e.preventDefault();
        sheetForm.post(route('maitresse.sheets.store'), {
            preserveScroll: true,
            onSuccess: () => sheetForm.reset('theme_subject', 'title', 'content', 'instructions', 'pedagogical_method'),
        });
    };

    const submitLogbook = (e) => {
        e.preventDefault();
        logbookForm.post(route('maitresse.logbooks.store'), {
            preserveScroll: true,
            onSuccess: () => logbookForm.reset('activities_done', 'remarks', 'needs_or_requests'),
        });
    };

    const reviewLogbook = (id) => {
        router.post(route('maitresse.logbooks.review', id), {
            director_feedback: feedbackByLogId[id] || '',
        }, { preserveScroll: true });
    };

    const currentClass = classes.find(c => c.id === selectedClasseId);

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-widest text-emerald-600">
                            {cycle === 'maternelle' ? 'Cycle Maternel (MINEDUB)' : cycle === 'primaire' ? 'Cycle Primaire (MINEDUB)' : 'Espace Pédagogique'}
                            {school?.name ? ` • ${school.name}` : ''}
                        </p>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Espace Maîtresse &amp; Suivi Pédagogique
                        </h2>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {classes.length > 0 && (
                            <select
                                value={selectedClasseId || ''}
                                onChange={(e) => changeClass(e.target.value)}
                                className="rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-900 text-xs font-black px-3 py-2 text-gray-800 dark:text-white"
                            >
                                {classes.map(c => (
                                    <option key={c.id} value={c.id}>
                                        {c.nom} {c.professeur_principal ? `— ${c.professeur_principal.name}` : ''}
                                    </option>
                                ))}
                            </select>
                        )}
                        <Link href={route('grades.create')} className="px-3 py-2 rounded-xl text-xs font-bold bg-gray-100 dark:bg-white/10 hover:bg-gray-200 text-gray-800 dark:text-white">
                            Notes
                        </Link>
                        <Link href={route('students.index')} className="px-3 py-2 rounded-xl text-xs font-bold bg-gray-100 dark:bg-white/10 hover:bg-gray-200 text-gray-800 dark:text-white">
                            Élèves
                        </Link>
                        <Link href={route('epreuves.create')} className="px-3 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700">
                            + Épreuve
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title="Espace Maîtresse" />

            <div className="max-w-7xl mx-auto space-y-6 pb-12">
                {currentClass && (
                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
                        <div className="text-xs">
                            <span className="text-gray-500 font-bold">Classe active :</span>{' '}
                            <strong className="text-gray-900 dark:text-white">{currentClass.nom}</strong>
                            <span className="mx-2 text-gray-300">|</span>
                            <span className="text-gray-500 font-bold">Maîtresse / Titulaire :</span>{' '}
                            <strong className="text-emerald-700 dark:text-emerald-400">
                                {currentClass.professeur_principal?.name || 'Non assignée'}
                            </strong>
                            <span className="mx-2 text-gray-300">|</span>
                            <span className="text-gray-500 font-bold">Effectif :</span>{' '}
                            <strong>{eleves.length} élève(s)</strong>
                        </div>
                        <div className="flex flex-wrap gap-2 text-[11px] font-bold">
                            <Link href={route('attendance.scan')} className="text-emerald-600 hover:underline">Appel QR</Link>
                            <span>•</span>
                            <Link href={route('discipline.index')} className="text-emerald-600 hover:underline">Discipline</Link>
                            <span>•</span>
                            <Link href={route('timetables.index')} className="text-emerald-600 hover:underline">Emploi du temps</Link>
                        </div>
                    </div>
                )}

                {/* Onglets */}
                <div className="flex flex-wrap gap-2 border-b border-gray-200 dark:border-white/10 pb-2">
                    <button
                        type="button"
                        onClick={() => setTab('profiles')}
                        className={`px-4 py-2 rounded-xl text-xs font-black transition-all ${tab === 'profiles' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300'}`}
                    >
                        1. Profils Élèves (Forces &amp; Faiblesses)
                    </button>
                    <button
                        type="button"
                        onClick={() => setTab('atelier')}
                        className={`px-4 py-2 rounded-xl text-xs font-black transition-all ${tab === 'atelier' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300'}`}
                    >
                        2. Atelier Fiches (Coloriage, Comptines, Récits, Dictées)
                    </button>
                    <button
                        type="button"
                        onClick={() => setTab('logbook')}
                        className={`px-4 py-2 rounded-xl text-xs font-black transition-all ${tab === 'logbook' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-gray-600 dark:text-gray-300'}`}
                    >
                        3. Cahier de Texte Virtuel ({logbooks.length})
                    </button>
                </div>

                {/* ── TAB 1 : PROFILS ÉLÈVES ── */}
                {tab === 'profiles' && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <form onSubmit={submitSkill} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 space-y-4">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase">Évaluer un Élève par Matière</h3>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Élève</label>
                                <select
                                    required
                                    value={skillForm.data.eleve_id}
                                    onChange={e => skillForm.setData('eleve_id', e.target.value)}
                                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5"
                                >
                                    {eleves.map(el => (
                                        <option key={el.id} value={el.id}>{el.nom} {el.prenom}</option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Matière</label>
                                    <select
                                        value={skillForm.data.matiere_id}
                                        onChange={e => skillForm.setData('matiere_id', e.target.value)}
                                        className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5"
                                    >
                                        {matieres.map(m => (
                                            <option key={m.id} value={m.id}>{m.nom}</option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Maîtrise</label>
                                    <select
                                        value={skillForm.data.mastery_level}
                                        onChange={e => skillForm.setData('mastery_level', e.target.value)}
                                        className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5"
                                    >
                                        <option value="A">A — Acquis</option>
                                        <option value="ECA">ECA — En cours</option>
                                        <option value="NA">NA — Non acquis</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Période / UA</label>
                                <input
                                    type="text"
                                    value={skillForm.data.period}
                                    onChange={e => skillForm.setData('period', e.target.value)}
                                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5"
                                />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-emerald-700 mb-1">Forces observées</label>
                                <textarea rows="2" value={skillForm.data.strengths} onChange={e => skillForm.setData('strengths', e.target.value)} placeholder="Ex: Bonne lecture fluide, attentif..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-rose-700 mb-1">Faiblesses / Difficultés</label>
                                <textarea rows="2" value={skillForm.data.weaknesses} onChange={e => skillForm.setData('weaknesses', e.target.value)} placeholder="Ex: Confusion b/d, calcul mental lent..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Recommandations / Remédiation</label>
                                <textarea rows="2" value={skillForm.data.recommendations} onChange={e => skillForm.setData('recommendations', e.target.value)} placeholder="Exercices à la maison, tutorat..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <button type="submit" disabled={skillForm.processing} className="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black hover:bg-emerald-700">
                                Enregistrer le Profil
                            </button>
                        </form>

                        <div className="lg:col-span-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 space-y-3">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase">Suivi des Compétences ({profiles.length})</h3>
                            {profiles.length === 0 ? (
                                <p className="text-xs text-gray-500 italic py-8 text-center">Aucune évaluation de profil enregistrée pour cette classe.</p>
                            ) : (
                                <div className="space-y-3 max-h-[600px] overflow-y-auto pr-1">
                                    {profiles.map(p => (
                                        <div key={p.id} className="p-4 rounded-2xl border border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-slate-800/60 space-y-1.5">
                                            <div className="flex items-center justify-between gap-2">
                                                <div className="font-black text-xs text-gray-900 dark:text-white">
                                                    {p.eleve?.nom} {p.eleve?.prenom} <span className="text-gray-400 font-normal">• {p.matiere?.nom || 'Général'} ({p.period})</span>
                                                </div>
                                                <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-black border ${MASTERY_BADGES[p.mastery_level] || MASTERY_BADGES.ECA}`}>
                                                    {p.mastery_level}
                                                </span>
                                            </div>
                                            {p.strengths && <p className="text-[11px] text-emerald-700 dark:text-emerald-400"><strong>Forces :</strong> {p.strengths}</p>}
                                            {p.weaknesses && <p className="text-[11px] text-rose-700 dark:text-rose-400"><strong>Faiblesses :</strong> {p.weaknesses}</p>}
                                            {p.recommendations && <p className="text-[11px] text-gray-600 dark:text-gray-300"><strong>Remédiation :</strong> {p.recommendations}</p>}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* ── TAB 2 : ATELIER FICHES PÉDAGOGIQUES ── */}
                {tab === 'atelier' && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <form onSubmit={submitSheet} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 space-y-4">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase">Créer une Fiche / Activité</h3>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Type d'activité</label>
                                    <select value={sheetForm.data.type} onChange={e => sheetForm.setData('type', e.target.value)} className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5">
                                        {SHEET_TYPES.map(t => <option key={t.value} value={t.value}>{t.label}</option>)}
                                    </select>
                                </div>
                                <div>
                                    <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Catégorie</label>
                                    <select value={sheetForm.data.category} onChange={e => sheetForm.setData('category', e.target.value)} className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5">
                                        {CATEGORIES.map(c => <option key={c.value} value={c.value}>{c.label}</option>)}
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Sujet / Thème (animal, objet, lieu, famille...)</label>
                                <input required type="text" value={sheetForm.data.theme_subject} onChange={e => sheetForm.setData('theme_subject', e.target.value)} placeholder="Ex: Le chat, La maison, L'école, Papa et Maman..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Titre personnalisé (optionnel — auto-généré si vide)</label>
                                <input type="text" value={sheetForm.data.title} onChange={e => sheetForm.setData('title', e.target.value)} placeholder="Laisser vide pour génération automatique" className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Texte / Comptine / Dictée / Exercice (optionnel)</label>
                                <textarea rows="4" value={sheetForm.data.content} onChange={e => sheetForm.setData('content', e.target.value)} placeholder="Laisser vide pour générer un modèle adapté au niveau" className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Méthode pédagogique (optionnel)</label>
                                <textarea rows="2" value={sheetForm.data.pedagogical_method} onChange={e => sheetForm.setData('pedagogical_method', e.target.value)} placeholder="Démarche APC suggérée si laissé vide" className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <button type="submit" disabled={sheetForm.processing} className="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black hover:bg-emerald-700">
                                Générer &amp; Enregistrer la Fiche
                            </button>
                        </form>

                        <div className="lg:col-span-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 space-y-4">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase">Fiches Prêtes à Imprimer ({sheets.length})</h3>
                            {sheets.length === 0 ? (
                                <p className="text-xs text-gray-500 italic py-8 text-center">Aucune fiche créée pour le moment.</p>
                            ) : (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    {sheets.map(s => (
                                        <div key={s.id} className="p-4 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-slate-800/50 flex flex-col justify-between gap-3">
                                            <div>
                                                <div className="flex items-center justify-between gap-2 mb-1">
                                                    <span className="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                                        {s.type.replace('_', ' ')} • {s.category}
                                                    </span>
                                                    <span className="text-[10px] text-gray-400 font-bold">{s.target_level}</span>
                                                </div>
                                                <div className="font-black text-xs text-gray-900 dark:text-white">{s.title}</div>
                                                {s.svg_illustration && (
                                                    <div className="mt-2 bg-white rounded-xl p-2 border border-gray-200 flex justify-center" dangerouslySetInnerHTML={{ __html: s.svg_illustration }} />
                                                )}
                                                {s.content && (
                                                    <p className="text-[11px] text-gray-600 dark:text-gray-300 mt-2 line-clamp-3 whitespace-pre-line">{s.content}</p>
                                                )}
                                            </div>
                                            <a
                                                href={route('maitresse.sheets.pdf', s.id)}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-center py-2 rounded-xl bg-gray-900 text-white dark:bg-white dark:text-gray-900 text-xs font-black hover:opacity-90"
                                            >
                                                Télécharger Fiche PDF
                                            </a>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* ── TAB 3 : CAHIER DE TEXTE VIRTUEL ── */}
                {tab === 'logbook' && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <form onSubmit={submitLogbook} className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 space-y-4">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase">Remplir le Cahier de Texte</h3>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Date</label>
                                    <input required type="date" value={logbookForm.data.log_date} onChange={e => logbookForm.setData('log_date', e.target.value)} className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5" />
                                </div>
                                <div>
                                    <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Avancement (%)</label>
                                    <input required type="number" min="0" max="100" value={logbookForm.data.progression_percent} onChange={e => logbookForm.setData('progression_percent', parseInt(e.target.value) || 0)} className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5" />
                                </div>
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Matière / Domaine</label>
                                <select value={logbookForm.data.matiere_id} onChange={e => logbookForm.setData('matiere_id', e.target.value)} className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs font-bold p-2.5">
                                    <option value="">Activité générale de classe</option>
                                    {matieres.map(m => <option key={m.id} value={m.id}>{m.nom}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Activités réalisées</label>
                                <textarea required rows="3" value={logbookForm.data.activities_done} onChange={e => logbookForm.setData('activities_done', e.target.value)} placeholder="Leçons, exercices, coloriages, lectures effectués..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-gray-500 mb-1">Remarques sur la classe</label>
                                <textarea rows="2" value={logbookForm.data.remarks} onChange={e => logbookForm.setData('remarks', e.target.value)} placeholder="Participation, difficultés collectives..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <div>
                                <label className="block text-[10px] font-black uppercase text-amber-700 mb-1">Besoins / Matériel demandé à la Direction</label>
                                <textarea rows="2" value={logbookForm.data.needs_or_requests} onChange={e => logbookForm.setData('needs_or_requests', e.target.value)} placeholder="Craies, feuilles, cahiers, suivi élève..." className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-xs p-2.5" />
                            </div>
                            <button type="submit" disabled={logbookForm.processing} className="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black hover:bg-emerald-700">
                                Soumettre à la Direction
                            </button>
                        </form>

                        <div className="lg:col-span-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 space-y-3">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase">
                                Suivi du Cahier de Texte {isDirector ? '(Vue Directrice / Directeur)' : ''}
                            </h3>
                            {logbooks.length === 0 ? (
                                <p className="text-xs text-gray-500 italic py-8 text-center">Aucune entrée dans le cahier de texte virtuel.</p>
                            ) : (
                                <div className="space-y-3 max-h-[640px] overflow-y-auto pr-1">
                                    {logbooks.map(lb => (
                                        <div key={lb.id} className="p-4 rounded-2xl border border-gray-200 dark:border-white/10 bg-gray-50/70 dark:bg-slate-800/50 space-y-2">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="text-xs font-black text-gray-900 dark:text-white">
                                                    {lb.log_date?.slice(0, 10)} • {lb.classe?.nom} — {lb.matiere?.nom || 'Général'}
                                                    <span className="text-gray-400 font-normal ml-2">par {lb.teacher?.name}</span>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">
                                                        {lb.progression_percent}%
                                                    </span>
                                                    <span className={`px-2 py-0.5 rounded-full text-[10px] font-black ${lb.status === 'vu_directeur' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}`}>
                                                        {lb.status === 'vu_directeur' ? 'Visé Direction' : 'Soumis'}
                                                    </span>
                                                </div>
                                            </div>
                                            <p className="text-xs text-gray-700 dark:text-gray-200 whitespace-pre-line">{lb.activities_done}</p>
                                            {lb.remarks && <p className="text-[11px] text-gray-500"><strong>Remarques :</strong> {lb.remarks}</p>}
                                            {lb.needs_or_requests && <p className="text-[11px] text-amber-700 dark:text-amber-400"><strong>Besoins :</strong> {lb.needs_or_requests}</p>}
                                            {lb.director_feedback && (
                                                <div className="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-[11px] text-emerald-900 dark:text-emerald-200">
                                                    <strong>Visa Direction ({lb.reviewer?.name || 'Direction'}) :</strong> {lb.director_feedback}
                                                </div>
                                            )}
                                            {isDirector && lb.status !== 'vu_directeur' && (
                                                <div className="flex gap-2 pt-1">
                                                    <input
                                                        type="text"
                                                        value={feedbackByLogId[lb.id] || ''}
                                                        onChange={e => setFeedbackByLogId(prev => ({ ...prev, [lb.id]: e.target.value }))}
                                                        placeholder="Commentaire de suivi (Directrice / Directeur)..."
                                                        className="flex-1 rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-900 text-xs px-3 py-1.5"
                                                    />
                                                    <button
                                                        type="button"
                                                        onClick={() => reviewLogbook(lb.id)}
                                                        className="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-black hover:bg-emerald-700"
                                                    >
                                                        Viser
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
