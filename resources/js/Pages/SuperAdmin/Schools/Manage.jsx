import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Manage({ school, staff = [] }) {
    const [showChangeProviseurModal, setShowChangeProviseurModal] = useState(false);

    // Formulaire Paramètres généraux
    const { data, setData, patch, processing, errors } = useForm({
        name: school.name,
        head_title: school.head_title || 'Proviseur',
        city: school.city || '',
        contacts: school.contacts || '',
        description: school.description || '',
    });

    const updateSchool = (e) => {
        e.preventDefault();
        patch(route('superadmin.schools.update', school.id));
    };

    // Formulaire Changement de Proviseur (Action réservée exclusivement au Super Admin)
    const proviseurForm = useForm({
        mode: 'existing', // 'existing' ou 'new'
        user_id: '',
        name: '',
        email: '',
        password: '',
        old_proviseur_action: 'enseignant', // 'enseignant', 'censeur', 'detach'
    });

    const submitChangeProviseur = (e) => {
        e.preventDefault();
        if (proviseurForm.processing) return;

        proviseurForm.post(route('superadmin.schools.change_proviseur', school.id), {
            onSuccess: () => {
                setShowChangeProviseurModal(false);
                proviseurForm.reset();
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center gap-4">
                    <Link
                        href={route('superadmin.schools.index')}
                        className="p-2 rounded-xl bg-gray-100 dark:bg-white/5 hover:bg-gray-200 dark:hover:bg-white/10 transition-colors"
                        style={{ color: 'var(--primary-color)' }}
                    >
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <div>
                        <p className="text-[10px] font-black uppercase tracking-widest text-gray-400">Administration Système</p>
                        <h2 className="font-black text-2xl uppercase tracking-tight text-gray-900 dark:text-white">
                            Gestion : {school.name}
                        </h2>
                    </div>
                </div>
            }
        >
            <Head title={`Gérer ${school.name}`} />

            <div className="space-y-8 max-w-7xl mx-auto pb-16">
                {/* Header Card : Direction & Statuts */}
                <div className="bg-white dark:bg-[var(--dark-bg)] rounded-3xl p-8 border border-gray-100 dark:border-white/5 shadow-sm">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-8 items-center">
                        {/* Bloc Proviseur avec bouton de changement */}
                        <div className="p-6 rounded-2xl bg-gray-50 dark:bg-white/[0.02] border border-gray-100 dark:border-white/5 flex flex-col justify-between h-full">
                            <div>
                                <div className="flex items-center justify-between mb-2">
                                    <span className="text-[10px] font-black uppercase text-gray-400 tracking-widest">
                                        Chef d'Établissement (Proviseur)
                                    </span>
                                    <span className="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                        Direction
                                    </span>
                                </div>
                                <p className="text-xl font-black text-gray-900 dark:text-white mb-1" style={{ color: 'var(--primary-color)' }}>
                                    {school.proviseur?.name || 'Non défini'}
                                </p>
                                <p className="text-xs font-medium text-gray-500 mb-6 truncate">
                                    {school.proviseur?.email || 'Aucune adresse renseignée'}
                                </p>
                            </div>

                            <button
                                type="button"
                                onClick={() => setShowChangeProviseurModal(true)}
                                className="w-full py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider text-white transition-all shadow-md active:scale-95 inline-flex items-center justify-center gap-2"
                                style={{ backgroundColor: 'var(--primary-color)' }}
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                </svg>
                                Changer le Proviseur
                            </button>
                        </div>

                        {/* Bloc Adjoint */}
                        <div className="p-6 rounded-2xl bg-gray-50 dark:bg-white/[0.02] border border-gray-100 dark:border-white/5 flex flex-col justify-between h-full">
                            <div>
                                <span className="text-[10px] font-black uppercase text-gray-400 tracking-widest block mb-2">
                                    Proviseur Adjoint
                                </span>
                                <p className="text-lg font-black text-gray-900 dark:text-white mb-1">
                                    {school.adjoint?.name || 'Non défini'}
                                </p>
                                <p className="text-xs font-medium text-gray-500 truncate">
                                    {school.adjoint?.email || 'Aucun adjoint désigné'}
                                </p>
                            </div>
                            <p className="text-[10px] text-gray-400 font-bold uppercase tracking-wider mt-4">
                                Second de l'établissement
                            </p>
                        </div>

                        {/* Bloc Statut Établissement */}
                        <div className="p-6 rounded-2xl bg-gray-50 dark:bg-white/[0.02] border border-gray-100 dark:border-white/5 flex flex-col justify-between h-full">
                            <div>
                                <span className="text-[10px] font-black uppercase text-gray-400 tracking-widest block mb-2">
                                    Statut Opérationnel
                                </span>
                                <span className={`inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-black uppercase tracking-widest ${school.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'}`}>
                                    <span className={`w-2 h-2 rounded-full ${school.is_active ? 'bg-emerald-500' : 'bg-red-500'}`}></span>
                                    {school.is_active ? 'Actif & En Service' : 'Accès Suspendu'}
                                </span>
                            </div>
                            <p className="text-[10px] text-gray-400 font-bold uppercase tracking-wider mt-4">
                                Année : {school.academic_year || '2025/2026'}
                            </p>
                        </div>
                    </div>
                </div>

                {/* Grille : Paramètres Généraux & Zone d'Action */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
                    {/* Formulaire Paramètres Généraux */}
                    <div className="bg-white dark:bg-[var(--dark-bg)] rounded-3xl p-8 border border-gray-100 dark:border-white/5 shadow-sm">
                        <h3 className="text-xl font-black text-gray-900 dark:text-white mb-6 uppercase tracking-tight">
                            Paramètres de l'Établissement
                        </h3>
                        <form onSubmit={updateSchool} className="space-y-5">
                            <div>
                                <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                    Nom de l'établissement
                                </label>
                                <input
                                    type="text"
                                    value={data.name}
                                    onChange={e => setData('name', e.target.value)}
                                    className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                    required
                                />
                                {errors.name && <p className="text-red-500 text-xs mt-1 font-bold">{errors.name}</p>}
                            </div>

                            <div>
                                <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                    Titre / Appellation du Chef d'Établissement (Proviseur, Principal, Directeur...)
                                </label>
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-2">
                                    <select
                                        value={['Proviseur', 'Principal', 'Directeur', 'Directeur Général', 'The Principal'].includes(data.head_title) ? data.head_title : 'custom'}
                                        onChange={e => {
                                            if (e.target.value !== 'custom') {
                                                setData('head_title', e.target.value);
                                            }
                                        }}
                                        className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                    >
                                        <option value="Proviseur">Proviseur (Lycée)</option>
                                        <option value="Principal">Principal (Collège / CES / Bilingue)</option>
                                        <option value="Directeur">Directeur (Complexe / Institut)</option>
                                        <option value="Directeur Général">Directeur Général</option>
                                        <option value="The Principal">The Principal (Section anglophone)</option>
                                        <option value="custom">Autre appellation personnalisée...</option>
                                    </select>
                                    <input
                                        type="text"
                                        value={data.head_title}
                                        onChange={e => setData('head_title', e.target.value)}
                                        placeholder="Saisie libre (ex: Recteur, Préfet...)"
                                        className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                    />
                                </div>
                                <p className="text-[11px] text-gray-400 px-1">
                                    Ce titre s'affichera sur les bulletins officiels, signatures de PV et listes nominatives.
                                </p>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                        Ville
                                    </label>
                                    <input
                                        type="text"
                                        value={data.city}
                                        onChange={e => setData('city', e.target.value)}
                                        className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                        placeholder="Ex: Douala, Yaoundé..."
                                    />
                                </div>
                                <div>
                                    <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                        Contacts Officiels
                                    </label>
                                    <input
                                        type="text"
                                        value={data.contacts}
                                        onChange={e => setData('contacts', e.target.value)}
                                        className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                        placeholder="Ex: 6XXXXXXXX / 2XXXXXXXX"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                    Description / Devise
                                </label>
                                <textarea
                                    value={data.description}
                                    onChange={e => setData('description', e.target.value)}
                                    rows="3"
                                    className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-[var(--primary-color)] transition-all"
                                    placeholder="Présentation sommaire de l'établissement..."
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full text-white p-4 rounded-2xl font-black uppercase tracking-wider transition-all disabled:opacity-50 active:scale-95 shadow-lg"
                                style={{ backgroundColor: 'var(--primary-color)' }}
                            >
                                {processing ? 'Enregistrement...' : 'Enregistrer les Modifications'}
                            </button>
                        </form>
                    </div>

                    {/* Zone de Sécurité & Statut d'Accès */}
                    <div className="bg-white dark:bg-[var(--dark-bg)] rounded-3xl p-8 border border-gray-100 dark:border-white/5 shadow-sm flex flex-col justify-between">
                        <div>
                            <h3 className="text-xl font-black text-gray-900 dark:text-white mb-6 uppercase tracking-tight">
                                Contrôle d'Accès de l'Établissement
                            </h3>
                            <div className="p-5 border border-amber-200 dark:border-amber-900/30 rounded-2xl bg-amber-50/50 dark:bg-amber-950/20 mb-6">
                                <h4 className="font-bold text-sm text-amber-900 dark:text-amber-200 mb-1 flex items-center gap-2">
                                    <svg className="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 17c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    Gestion Administrative & Suspension
                                </h4>
                                <p className="text-xs text-amber-800/80 dark:text-amber-300/70 leading-relaxed">
                                    La suspension d'un établissement verrouille immédiatement tous les accès pour les proviseurs, censeurs, enseignants et parents d'élèves.
                                </p>
                            </div>
                        </div>

                        <Link
                            href={route('superadmin.schools.toggle', school.id)}
                            method="post"
                            as="button"
                            className={`w-full py-4 rounded-2xl font-black text-xs transition-all uppercase tracking-widest shadow-lg active:scale-95 ${school.is_active ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-emerald-600 hover:bg-emerald-700 text-white'}`}
                        >
                            {school.is_active ? "Suspendre l'Accès de l'Établissement" : "Rétablir l'Accès de l'Établissement"}
                        </Link>
                    </div>
                </div>
            </div>

            {/* MODAL : CHANGER LE PROVISEUR (Réservé Super Admin) */}
            {showChangeProviseurModal && (
                <div className="fixed inset-0 overflow-y-auto bg-black/60 backdrop-blur-sm z-[90] flex items-center justify-center p-4 animate-in fade-in">
                    <div className="bg-white dark:bg-[var(--dark-bg)] w-full max-w-lg rounded-3xl p-8 shadow-2xl border border-gray-100 dark:border-white/10 space-y-6">
                        <div className="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-white/5">
                            <div>
                                <span className="text-[10px] font-black uppercase tracking-widest text-emerald-600">Action Super Administrateur</span>
                                <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                    Changer le Proviseur
                                </h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowChangeProviseurModal(false)}
                                className="p-2 rounded-xl text-gray-400 hover:text-gray-600 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/5 transition-colors"
                            >
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {/* Proviseur Actuel */}
                        <div className="p-4 rounded-2xl bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5">
                            <p className="text-[10px] font-black uppercase text-gray-400 tracking-widest">Proviseur Actuel</p>
                            <p className="text-base font-black text-gray-900 dark:text-white">{school.proviseur?.name || 'Aucun proviseur assigné'}</p>
                            <p className="text-xs text-gray-400">{school.proviseur?.email || 'N/A'}</p>
                        </div>

                        <form onSubmit={submitChangeProviseur} className="space-y-5">
                            {/* Choix du mode */}
                            <div className="grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    onClick={() => proviseurForm.setData('mode', 'existing')}
                                    className={`py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider border-2 transition-all ${proviseurForm.data.mode === 'existing' ? 'border-[var(--primary-color)] bg-[color-mix(in_srgb,var(--primary-color),transparent_90%)] text-gray-900 dark:text-white' : 'border-gray-100 dark:border-white/5 text-gray-400 hover:border-gray-200'}`}
                                >
                                    Membre Existant
                                </button>
                                <button
                                    type="button"
                                    onClick={() => proviseurForm.setData('mode', 'new')}
                                    className={`py-3 px-4 rounded-xl text-xs font-black uppercase tracking-wider border-2 transition-all ${proviseurForm.data.mode === 'new' ? 'border-[var(--primary-color)] bg-[color-mix(in_srgb,var(--primary-color),transparent_90%)] text-gray-900 dark:text-white' : 'border-gray-100 dark:border-white/5 text-gray-400 hover:border-gray-200'}`}
                                >
                                    Nouveau Compte
                                </button>
                            </div>

                            {/* Mode Membre existant */}
                            {proviseurForm.data.mode === 'existing' && (
                                <div>
                                    <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                        Sélectionner le Nouveau Proviseur
                                    </label>
                                    <select
                                        value={proviseurForm.data.user_id}
                                        onChange={e => proviseurForm.setData('user_id', e.target.value)}
                                        className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-4 font-bold text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-[var(--primary-color)]"
                                        required={proviseurForm.data.mode === 'existing'}
                                    >
                                        <option value="">Choisir parmi le personnel...</option>
                                        {staff
                                            .filter(u => u.id !== school.proviseur_id)
                                            .map(u => (
                                                <option key={u.id} value={u.id}>
                                                    {u.name} ({u.role.toUpperCase()}) — {u.email}
                                                </option>
                                            ))}
                                    </select>
                                    {proviseurForm.errors.user_id && <p className="text-red-500 text-xs mt-1 font-bold">{proviseurForm.errors.user_id}</p>}
                                </div>
                            )}

                            {/* Mode Nouveau compte */}
                            {proviseurForm.data.mode === 'new' && (
                                <div className="space-y-4">
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest mb-1.5 px-1 text-gray-400">
                                            Nom complet
                                        </label>
                                        <input
                                            type="text"
                                            value={proviseurForm.data.name}
                                            onChange={e => proviseurForm.setData('name', e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-3.5 font-bold text-gray-900 dark:text-white text-sm"
                                            placeholder="Ex: M. Dupont"
                                            required={proviseurForm.data.mode === 'new'}
                                        />
                                        {proviseurForm.errors.name && <p className="text-red-500 text-xs mt-1 font-bold">{proviseurForm.errors.name}</p>}
                                    </div>
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest mb-1.5 px-1 text-gray-400">
                                            Email de connexion
                                        </label>
                                        <input
                                            type="email"
                                            value={proviseurForm.data.email}
                                            onChange={e => proviseurForm.setData('email', e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-3.5 font-bold text-gray-900 dark:text-white text-sm"
                                            placeholder="proviseur@etablissement.com"
                                            required={proviseurForm.data.mode === 'new'}
                                        />
                                        {proviseurForm.errors.email && <p className="text-red-500 text-xs mt-1 font-bold">{proviseurForm.errors.email}</p>}
                                    </div>
                                    <div>
                                        <label className="block text-[10px] font-black uppercase tracking-widest mb-1.5 px-1 text-gray-400">
                                            Mot de passe (par défaut : Mocas2026)
                                        </label>
                                        <input
                                            type="password"
                                            value={proviseurForm.data.password}
                                            onChange={e => proviseurForm.setData('password', e.target.value)}
                                            className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-3.5 font-bold text-gray-900 dark:text-white text-sm"
                                            placeholder="Laisser vide pour Mocas2026"
                                        />
                                    </div>
                                </div>
                            )}

                            {/* Que faire de l'ancien proviseur */}
                            {school.proviseur && (
                                <div className="pt-2 border-t border-gray-100 dark:border-white/5">
                                    <label className="block text-[10px] font-black uppercase tracking-widest mb-2 px-1 text-gray-400">
                                        Statut de l'ancien Proviseur ({school.proviseur.name})
                                    </label>
                                    <select
                                        value={proviseurForm.data.old_proviseur_action}
                                        onChange={e => proviseurForm.setData('old_proviseur_action', e.target.value)}
                                        className="w-full bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-3.5 font-bold text-gray-900 dark:text-white text-xs"
                                    >
                                        <option value="enseignant">Conserver dans l'établissement comme Enseignant</option>
                                        <option value="censeur">Affecter comme Censeur</option>
                                        <option value="detach">Détacher du personnel de l'établissement</option>
                                    </select>
                                </div>
                            )}

                            {/* Actions boutons avec anti-double-clic */}
                            <div className="flex gap-3 pt-3">
                                <button
                                    type="button"
                                    onClick={() => setShowChangeProviseurModal(false)}
                                    className="flex-1 py-3.5 rounded-2xl bg-gray-100 dark:bg-white/5 font-black text-xs uppercase tracking-wider text-gray-600 dark:text-gray-300 hover:bg-gray-200 transition-colors"
                                >
                                    Annuler
                                </button>
                                <button
                                    type="submit"
                                    disabled={proviseurForm.processing}
                                    className="flex-1 py-3.5 rounded-2xl text-white font-black text-xs uppercase tracking-wider transition-all shadow-lg active:scale-95 disabled:opacity-50"
                                    style={{ backgroundColor: 'var(--primary-color)' }}
                                >
                                    {proviseurForm.processing ? 'Traitement...' : 'Confirmer'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
