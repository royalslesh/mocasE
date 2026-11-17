import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm, Link } from '@inertiajs/react';

export default function Create({ auth, classes, matieres }) {
    const { data, setData, post, processing, errors } = useForm({
        classe_id: classes[0]?.id || '',
        matiere_id: matieres[0]?.id || '',
        titre: 'Évaluation Séquentielle',
        sequence: 1,
        duree: '2h00',
        coefficient: matieres[0]?.coef || 2,
        consignes_generales: 'Calculatrices autorisées. L\'épreuve est notée sur 20 points.',
    });

    const handleSubjectChange = (subjectId) => {
        setData('matiere_id', subjectId);
        const subj = matieres.find(m => m.id === parseInt(subjectId));
        if (subj && subj.coef) {
            setData(prev => ({ ...prev, matiere_id: subjectId, coefficient: subj.coef }));
        }
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('epreuves.store'));
    };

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
                            Initialiser une Nouvelle Épreuve
                        </h2>
                    </div>
                </div>
            }
        >
            <Head title="Créer une Épreuve" />

            <div className="max-w-3xl mx-auto pb-12">
                <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-3xl p-8 shadow-sm">
                    <form onSubmit={submit} className="space-y-6">
                        {/* Titre */}
                        <div>
                            <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                Titre de l'épreuve
                            </label>
                            <input
                                type="text"
                                required
                                value={data.titre}
                                onChange={(e) => setData('titre', e.target.value)}
                                placeholder="Ex: Évaluation Séquence N° 3"
                                className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                            />
                            {errors.titre && <p className="text-red-500 text-xs mt-1">{errors.titre}</p>}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            {/* Classe */}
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

                            {/* Matière */}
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

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-6">
                            {/* Séquence */}
                            <div>
                                <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                    Séquence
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

                            {/* Durée */}
                            <div>
                                <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                    Durée
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={data.duree}
                                    onChange={(e) => setData('duree', e.target.value)}
                                    placeholder="Ex: 2h00 ou 1h30"
                                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 dark:bg-slate-800 text-gray-900 dark:text-white p-3 font-bold text-sm"
                                />
                            </div>

                            {/* Coefficient */}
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

                        {/* Consignes */}
                        <div>
                            <label className="block text-xs font-black uppercase tracking-wider text-gray-500 mb-2">
                                Consignes générales (affichées en haut du sujet)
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
                                className="px-6 py-2.5 text-xs font-black rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition-all"
                            >
                                {processing ? 'Création...' : 'Créer & Composer les Parties →'}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
