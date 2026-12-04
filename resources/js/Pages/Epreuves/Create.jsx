import React, { useState, useEffect } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm, Link } from '@inertiajs/react';

const PRESETS = [
    {
        id: 'apc',
        label: 'Évaluation Séquentielle APC',
        badge: 'Recommandé',
        duree: '2h00',
        prefix: 'Évaluation Séquentielle N°',
        consignes: 'L\'épreuve comporte deux parties indépendantes : Évaluation des Ressources et Évaluation des Compétences. La clarté et la rigueur de la rédaction seront prises en compte.',
    },
    {
        id: 'devoir',
        label: 'Devoir Surveillé',
        badge: '1h00',
        duree: '1h00',
        prefix: 'Devoir Surveillé — Séquence',
        consignes: 'Répondez de manière concise et soignée. Calculatrice non programmable autorisée selon la matière.',
    },
    {
        id: 'examen',
        label: 'Examen Blanc / Composition',
        badge: '3h00',
        duree: '3h00',
        prefix: 'Examen Blanc — Séquence',
        consignes: 'Aucun document n\'est autorisé. Le candidat traitera l\'ensemble des exercices proposés sur sa feuille de composition.',
    },
    {
        id: 'quiz',
        label: 'Contrôle Rapide / QCM',
        badge: '30min',
        duree: '30min',
        prefix: 'Contrôle Rapide — Séquence',
        consignes: 'Cochez ou rédigez directement les réponses attendues. Durée limitée.',
    },
];

const QUICK_DURATIONS = ['30min', '45min', '1h00', '1h30', '2h00', '3h00', '4h00'];

export default function Create({ auth, classes, matieres }) {
    const [titleEditedManually, setTitleEditedManually] = useState(false);
    const [activePreset, setActivePreset] = useState('apc');

    const firstClass = classes[0];
    const firstSubject = matieres[0];

    const buildSuggestedTitle = (presetId, seq, matiereId, classeId) => {
        const preset = PRESETS.find(p => p.id === presetId) || PRESETS[0];
        const subj = matieres.find(m => String(m.id) === String(matiereId));
        const cls = classes.find(c => String(c.id) === String(classeId));
        const parts = [`${preset.prefix} ${seq}`];
        if (subj?.nom) parts.push(subj.nom);
        if (cls?.nom) parts.push(`(${cls.nom})`);
        return parts.join(' — ');
    };

    const { data, setData, post, processing, errors } = useForm({
        classe_id: firstClass?.id || '',
        matiere_id: firstSubject?.id || '',
        titre: buildSuggestedTitle('apc', 1, firstSubject?.id, firstClass?.id),
        sequence: 1,
        duree: PRESETS[0].duree,
        coefficient: firstSubject?.coef || 2,
        consignes_generales: PRESETS[0].consignes,
    });

    useEffect(() => {
        if (!titleEditedManually) {
            setData('titre', buildSuggestedTitle(activePreset, data.sequence, data.matiere_id, data.classe_id));
        }
    }, [data.sequence, data.matiere_id, data.classe_id, activePreset]);

    const applyPreset = (preset) => {
        setActivePreset(preset.id);
        setData(prev => ({
            ...prev,
            duree: preset.duree,
            consignes_generales: preset.consignes,
            titre: titleEditedManually ? prev.titre : buildSuggestedTitle(preset.id, prev.sequence, prev.matiere_id, prev.classe_id),
        }));
    };

    const handleSubjectChange = (subjectId) => {
        const subj = matieres.find(m => String(m.id) === String(subjectId));
        setData(prev => ({
            ...prev,
            matiere_id: subjectId,
            coefficient: subj?.coef ? subj.coef : prev.coefficient,
        }));
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('epreuves.store'));
    };

    const selectedClass = classes.find(c => String(c.id) === String(data.classe_id));
    const selectedSubject = matieres.find(m => String(m.id) === String(data.matiere_id));

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex items-center justify-between">
                    <div>
                        <div className="flex items-center gap-2 mb-1">
                            <Link href={route('epreuves.index')} className="text-xs text-emerald-600 hover:underline font-bold">
                                ← Retour aux épreuves
                            </Link>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Créer une Nouvelle Épreuve
                        </h2>
                        <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            Étape 1/2 : Choisissez un format rapide, puis passez à l'atelier guidé pour ajouter vos questions.
                        </p>
                    </div>
                </div>
            }
        >
            <Head title="Créer une Épreuve" />

            <div className="max-w-6xl mx-auto pb-12 space-y-6">
                {/* ── MODÈLES RAPIDES EN 1 CLIC ── */}
                <div>
                    <div className="text-[11px] font-black uppercase tracking-wider text-gray-500 mb-2.5">
                        1. Choisissez un type d'épreuve (pré-remplissage automatique)
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        {PRESETS.map(preset => {
                            const selected = activePreset === preset.id;
                            return (
                                <button
                                    key={preset.id}
                                    type="button"
                                    onClick={() => applyPreset(preset)}
                                    className={`text-left p-4 rounded-2xl border-2 transition-all ${
                                        selected
                                            ? 'border-emerald-600 bg-emerald-50/70 dark:bg-emerald-950/40 shadow-sm'
                                            : 'border-gray-200 dark:border-white/10 bg-white dark:bg-slate-900 hover:border-emerald-300'
                                    }`}
                                >
                                    <div className="flex items-center justify-between gap-2 mb-1.5">
                                        <span className={`text-[10px] font-black uppercase px-2 py-0.5 rounded-full ${
                                            selected
                                                ? 'bg-emerald-600 text-white'
                                                : 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300'
                                        }`}>
                                            {preset.badge}
                                        </span>
                                        {selected && <span className="text-emerald-600 text-xs font-black">✓ Actif</span>}
                                    </div>
                                    <div className="font-black text-sm text-gray-900 dark:text-white">{preset.label}</div>
                                </button>
                            );
                        })}
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {/* ── FORMULAIRE PRINCIPAL ── */}
                    <div className="lg:col-span-2 bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-6 sm:p-8 shadow-sm">
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                        Classe
                                    </label>
                                    <select
                                        required
                                        value={data.classe_id}
                                        onChange={(e) => setData('classe_id', e.target.value)}
                                        className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                    >
                                        {classes.map(c => (
                                            <option key={c.id} value={c.id}>{c.nom}</option>
                                        ))}
                                    </select>
                                    {errors.classe_id && <p className="text-red-500 text-xs mt-1">{errors.classe_id}</p>}
                                </div>

                                <div>
                                    <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                        Discipline / Matière
                                    </label>
                                    <select
                                        required
                                        value={data.matiere_id}
                                        onChange={(e) => handleSubjectChange(e.target.value)}
                                        className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                    >
                                        {matieres.map(m => (
                                            <option key={m.id} value={m.id}>{m.nom} {m.coef ? `(Coef ${m.coef})` : ''}</option>
                                        ))}
                                    </select>
                                    {errors.matiere_id && <p className="text-red-500 text-xs mt-1">{errors.matiere_id}</p>}
                                </div>
                            </div>

                            {/* Titre */}
                            <div>
                                <div className="flex items-center justify-between mb-2">
                                    <label className="block text-xs font-black uppercase tracking-wider text-gray-500">
                                        Titre de l'épreuve
                                    </label>
                                    {titleEditedManually && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setTitleEditedManually(false);
                                                setData('titre', buildSuggestedTitle(activePreset, data.sequence, data.matiere_id, data.classe_id));
                                            }}
                                            className="text-[11px] font-bold text-emerald-600 hover:underline"
                                        >
                                            Réinitialiser le titre auto
                                        </button>
                                    )}
                                </div>
                                <input
                                    type="text"
                                    required
                                    value={data.titre}
                                    onChange={(e) => {
                                        setTitleEditedManually(true);
                                        setData('titre', e.target.value);
                                    }}
                                    placeholder="Ex: Évaluation Séquence N° 1 — Mathématiques"
                                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                />
                                {errors.titre && <p className="text-red-500 text-xs mt-1">{errors.titre}</p>}
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                        Séquence / Période
                                    </label>
                                    <select
                                        value={data.sequence}
                                        onChange={(e) => setData('sequence', parseInt(e.target.value))}
                                        className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                    >
                                        <option value={1}>Séquence 1 (Trimestre 1)</option>
                                        <option value={2}>Séquence 2 (Trimestre 1)</option>
                                        <option value={3}>Séquence 3 (Trimestre 2)</option>
                                        <option value={4}>Séquence 4 (Trimestre 2)</option>
                                        <option value={5}>Séquence 5 (Trimestre 3)</option>
                                        <option value={6}>Séquence 6 (Trimestre 3)</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                        Coefficient
                                    </label>
                                    <input
                                        type="number"
                                        step="0.5"
                                        min="0.5"
                                        max="15"
                                        required
                                        value={data.coefficient}
                                        onChange={(e) => setData('coefficient', parseFloat(e.target.value))}
                                        className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                    />
                                </div>
                            </div>

                            {/* Durée avec boutons rapides */}
                            <div>
                                <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                    Durée de l'épreuve
                                </label>
                                <div className="flex flex-wrap gap-2 mb-2.5">
                                    {QUICK_DURATIONS.map(dur => (
                                        <button
                                            key={dur}
                                            type="button"
                                            onClick={() => setData('duree', dur)}
                                            className={`px-3 py-1.5 rounded-xl text-xs font-black transition-all ${
                                                data.duree === dur
                                                    ? 'bg-emerald-600 text-white shadow-sm'
                                                    : 'bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200'
                                            }`}
                                        >
                                            {dur}
                                        </button>
                                    ))}
                                </div>
                                <input
                                    type="text"
                                    required
                                    value={data.duree}
                                    onChange={(e) => setData('duree', e.target.value)}
                                    placeholder="Ex: 2h00 ou 1h30"
                                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                />
                            </div>

                            {/* Consignes */}
                            <div>
                                <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                    Consignes générales (en haut du sujet)
                                </label>
                                <textarea
                                    rows="3"
                                    value={data.consignes_generales}
                                    onChange={(e) => setData('consignes_generales', e.target.value)}
                                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 text-xs"
                                    placeholder="Consignes particulières, matériel autorisé, etc."
                                />
                            </div>

                            <div className="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-white/5">
                                <Link
                                    href={route('epreuves.index')}
                                    className="px-5 py-2.5 text-xs font-bold rounded-xl text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                                >
                                    Annuler
                                </Link>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-6 py-3 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all"
                                >
                                    {processing ? 'Initialisation...' : 'Créer et ouvrir l\'Atelier Guidé →'}
                                </button>
                            </div>
                        </form>
                    </div>

                    {/* ── APERÇU EN DIRECT ── */}
                    <div className="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                        <div>
                            <div className="text-[10px] font-black uppercase tracking-widest text-emerald-400 mb-3">
                                Aperçu de la Fiche Officielle
                            </div>
                            <div className="bg-white text-slate-900 rounded-2xl p-5 space-y-3 shadow-inner">
                                <div className="text-center border-b border-slate-200 pb-3">
                                    <div className="text-[10px] font-black uppercase text-slate-500 tracking-wider">
                                        Épreuve Officielle • Séquence {data.sequence}
                                    </div>
                                    <div className="text-sm font-black uppercase mt-1 text-slate-900">
                                        {data.titre || 'Titre de l\'épreuve'}
                                    </div>
                                </div>
                                <div className="grid grid-cols-2 gap-2 text-[11px]">
                                    <div className="bg-slate-50 p-2 rounded-lg">
                                        <span className="block text-[9px] text-slate-400 uppercase font-bold">Classe</span>
                                        <strong className="text-slate-800">{selectedClass?.nom || '—'}</strong>
                                    </div>
                                    <div className="bg-slate-50 p-2 rounded-lg">
                                        <span className="block text-[9px] text-slate-400 uppercase font-bold">Matière</span>
                                        <strong className="text-slate-800">{selectedSubject?.nom || '—'}</strong>
                                    </div>
                                    <div className="bg-slate-50 p-2 rounded-lg">
                                        <span className="block text-[9px] text-slate-400 uppercase font-bold">Durée</span>
                                        <strong className="text-slate-800">{data.duree || '—'}</strong>
                                    </div>
                                    <div className="bg-slate-50 p-2 rounded-lg">
                                        <span className="block text-[9px] text-slate-400 uppercase font-bold">Coefficient</span>
                                        <strong className="text-slate-800">{data.coefficient || '—'}</strong>
                                    </div>
                                </div>
                                {data.consignes_generales && (
                                    <div className="text-[10px] text-slate-600 italic bg-amber-50/70 border border-amber-200 rounded-lg p-2.5">
                                        {data.consignes_generales}
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="mt-6 pt-4 border-t border-white/10 text-xs text-slate-300 space-y-1.5">
                            <div className="font-black text-white">À l'étape suivante (Atelier) :</div>
                            <p className="text-[11px] leading-relaxed text-slate-300">
                                Vous pourrez charger un <strong>modèle complet en 1 clic</strong> (APC Cameroun, Devoir Classique, QCM ou Dissertation), ajouter vos questions et exporter directement le PDF officiel avec en-tête bilingue MINESEC.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
