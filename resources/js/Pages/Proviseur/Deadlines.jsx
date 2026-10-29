import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm, router } from '@inertiajs/react';

export default function Deadlines({ auth, deadlines = [], sequenceStates = {}, extensionRequests = [], school = null }) {
    // Préparer form data pour les 6 séquences
    const initialDeadlines = [1, 2, 3, 4, 5, 6].map(seq => {
        const found = deadlines.find(d => d.sequence === seq);
        return {
            sequence: seq,
            start_date: found?.start_date ? found.start_date.split('T')[0] : '',
            end_date: found?.end_date ? found.end_date.split('T')[0] : '',
        };
    });

    const { data, setData, post, processing } = useForm({
        deadlines: initialDeadlines
    });

    const handleDateChange = (index, field, value) => {
        const newDeadlines = [...data.deadlines];
        newDeadlines[index][field] = value;
        setData('deadlines', newDeadlines);
    };

    // Basculer l'ouverture/fermeture d'UNE SEULE séquence individuellement
    const toggleSequence = (sequence) => {
        const isOpen = Boolean(sequenceStates[sequence]);
        const action = isOpen ? 'verrouiller' : 'ouvrir';
        if (!confirm(`Confirmez-vous vouloir ${action} la saisie des notes pour la Séquence ${sequence} ?`)) return;

        router.post(route('proviseur.deadlines.toggle_sequence'), { sequence }, {
            preserveScroll: true,
        });
    };

    const submitDeadlines = (e) => {
        e.preventDefault();
        post(route('proviseur.deadlines.store'), {
            preserveScroll: true,
        });
    };

    const respondToExtension = (id, status) => {
        const actionLabel = status === 'approved' ? 'approuver' : 'rejeter';
        if (!confirm(`Confirmez-vous vouloir ${actionLabel} cette demande de dérogation ?`)) return;
        router.put(route('proviseur.extensions.respond', id), { status }, { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <div className="p-3 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 rounded-2xl shrink-0">
                            <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <p className="text-[10px] font-black text-emerald-600 uppercase tracking-widest">Administration Académique</p>
                            <h2 className="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white uppercase tracking-tight">
                                Contrôle de Saisie par Séquence
                            </h2>
                        </div>
                    </div>
                    <span className="text-xs font-bold text-gray-400 self-start sm:self-auto">
                        Année : {school?.academic_year || '2025/2026'}
                    </span>
                </div>
            }
        >
            <Head title="Contrôle de Saisie par Séquence" />

            <div className="max-w-7xl mx-auto space-y-6 sm:space-y-8 px-2 sm:px-4 pb-20">

                {/* BANNIÈRE EXPLICATIVE PROFESSIONNELLE */}
                <div className="p-5 sm:p-6 rounded-2xl bg-white dark:bg-[var(--dark-bg)] border border-gray-100 dark:border-white/5 shadow-sm flex items-start gap-4">
                    <div className="p-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/30 text-blue-600 shrink-0 mt-0.5">
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div className="space-y-1">
                        <h4 className="font-black text-sm uppercase tracking-wide text-gray-900 dark:text-white">
                            Gestion Indépendante des Séquences (S1 à S6)
                        </h4>
                        <p className="text-xs text-gray-500 dark:text-gray-400 leading-relaxed font-medium">
                            Chaque séquence est activée et désactivée séparément selon le calendrier des évaluations de l'établissement. L'ouverture d'une séquence n'affecte aucune autre. Les enseignants n'ont accès qu'aux séquences expressément ouvertes.
                        </p>
                    </div>
                </div>

                {/* GRILLE DES 6 SÉQUENCES : CONTRÔLE INDIVIDUEL */}
                <form onSubmit={submitDeadlines} className="space-y-6">
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        {data.deadlines.map((d, index) => {
                            const isOpen = Boolean(sequenceStates[d.sequence]);
                            return (
                                <div
                                    key={d.sequence}
                                    className={`p-6 rounded-2xl border transition-all flex flex-col justify-between space-y-5 shadow-sm ${
                                        isOpen
                                            ? 'bg-emerald-50/30 dark:bg-emerald-950/10 border-emerald-300 dark:border-emerald-800/40'
                                            : 'bg-white dark:bg-[var(--dark-bg)] border-gray-100 dark:border-white/5'
                                    }`}
                                >
                                    {/* En-tête de la Séquence */}
                                    <div className="space-y-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="flex items-center gap-2">
                                                <div className={`w-8 h-8 rounded-xl flex items-center justify-center font-black text-xs ${
                                                    isOpen ? 'bg-emerald-600 text-white' : 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300'
                                                }`}>
                                                    S{d.sequence}
                                                </div>
                                                <h4 className="font-black text-base text-gray-900 dark:text-white uppercase tracking-tight">
                                                    Séquence {d.sequence}
                                                </h4>
                                            </div>

                                            {isOpen ? (
                                                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800">
                                                    <svg className="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                                    </svg>
                                                    Ouverte
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-400 border border-gray-200 dark:border-white/10">
                                                    <svg className="w-3 h-3 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                    </svg>
                                                    Verrouillée
                                                </span>
                                            )}
                                        </div>

                                        {/* Bouton de bascule dédié pour CETTE séquence */}
                                        <div>
                                            {isOpen ? (
                                                <button
                                                    type="button"
                                                    onClick={() => toggleSequence(d.sequence)}
                                                    className="w-full py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider border-2 border-red-200 dark:border-red-900/50 bg-red-50 dark:bg-red-950/20 text-red-700 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/40 transition-all flex items-center justify-center gap-2 active:scale-95 shadow-sm"
                                                >
                                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                    </svg>
                                                    Verrouiller la Séquence {d.sequence}
                                                </button>
                                            ) : (
                                                <button
                                                    type="button"
                                                    onClick={() => toggleSequence(d.sequence)}
                                                    className="w-full py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider bg-emerald-600 hover:bg-emerald-700 text-white transition-all flex items-center justify-center gap-2 active:scale-95 shadow-md shadow-emerald-600/20"
                                                >
                                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                                    </svg>
                                                    Ouvrir la Séquence {d.sequence}
                                                </button>
                                            )}
                                        </div>

                                        {/* Dates limites optionnelles */}
                                        <div className="pt-3 border-t border-gray-100 dark:border-white/5 space-y-3">
                                            <p className="text-[10px] font-black uppercase tracking-wider text-gray-400">
                                                Plage Calendaire (Optionnel)
                                            </p>
                                            <div>
                                                <label className="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 px-1">
                                                    Date d'Ouverture
                                                </label>
                                                <input
                                                    type="date"
                                                    value={d.start_date}
                                                    onChange={(e) => handleDateChange(index, 'start_date', e.target.value)}
                                                    className="w-full px-3 py-2 bg-gray-50 dark:bg-black/30 border border-gray-200 dark:border-white/10 rounded-xl text-xs font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1 px-1">
                                                    Date de Clôture
                                                </label>
                                                <input
                                                    type="date"
                                                    value={d.end_date}
                                                    onChange={(e) => handleDateChange(index, 'end_date', e.target.value)}
                                                    className="w-full px-3 py-2 bg-gray-50 dark:bg-black/30 border border-gray-200 dark:border-white/10 rounded-xl text-xs font-bold text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 transition-all"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>

                    <div className="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-gray-100 dark:border-white/5">
                        <p className="text-xs text-gray-400 font-medium">
                            Enregistrez les dates limites pour activer les vérifications d'échéance par séquence.
                        </p>
                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full sm:w-auto px-8 py-3.5 text-white font-black rounded-2xl uppercase tracking-widest text-xs shadow-xl transition-all hover:opacity-90 active:scale-95 disabled:opacity-50"
                            style={{ backgroundColor: 'var(--primary-color)' }}
                        >
                            {processing ? 'Enregistrement...' : 'Sauvegarder les Dates Limites'}
                        </button>
                    </div>
                </form>

                {/* DEMANDES DE DÉROGATION */}
                <div className="bg-white dark:bg-[var(--dark-bg)] rounded-[2rem] shadow-sm border border-gray-100 dark:border-white/5 overflow-hidden">
                    <div className="px-6 sm:px-8 py-5 border-b border-gray-50 dark:border-white/5 flex items-center justify-between">
                        <div>
                            <h3 className="text-xl font-black text-gray-900 dark:text-white uppercase tracking-tight">
                                Demandes de Dérogation des Enseignants ({extensionRequests.length})
                            </h3>
                            <p className="text-xs text-gray-400 mt-0.5">
                                Autorisations exceptionnelles de saisie accordées à un enseignant pour une séquence verrouillée.
                            </p>
                        </div>
                    </div>

                    {extensionRequests.length === 0 ? (
                        <div className="p-12 text-center text-gray-400 font-bold text-xs uppercase tracking-widest">
                            Aucune demande de dérogation en attente.
                        </div>
                    ) : (
                        <div className="divide-y divide-gray-50 dark:divide-white/5">
                            {extensionRequests.map(req => (
                                <div key={req.id} className="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                    <div className="space-y-1.5">
                                        <div className="flex items-center gap-3">
                                            <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider ${
                                                req.status === 'pending' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-300' :
                                                req.status === 'approved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-300' :
                                                'bg-rose-100 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-300'
                                            }`}>
                                                {req.status === 'pending' ? 'En attente' : req.status === 'approved' ? 'Dérogation Accordée' : 'Dérogation Refusée'}
                                            </span>
                                            <span className="text-xs font-black text-gray-400 uppercase tracking-widest">
                                                Séquence {req.sequence}
                                            </span>
                                        </div>
                                        <h4 className="font-bold text-gray-900 dark:text-white text-base">
                                            {req.teacher?.name} — {req.subject?.nom} ({req.classe?.nom})
                                        </h4>
                                        <p className="text-sm text-gray-600 dark:text-gray-300 italic bg-gray-50 dark:bg-white/5 p-3 rounded-xl border border-gray-100 dark:border-white/5">
                                            « {req.reason} »
                                        </p>
                                        <p className="text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                                            Soumis le {new Date(req.created_at).toLocaleString('fr-FR')}
                                        </p>
                                    </div>

                                    {req.status === 'pending' && (
                                        <div className="flex items-center gap-2 shrink-0 pt-2 md:pt-0">
                                            <button
                                                type="button"
                                                onClick={() => respondToExtension(req.id, 'approved')}
                                                className="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-xl text-xs uppercase tracking-widest shadow-md transition-all active:scale-95 inline-flex items-center gap-1.5"
                                            >
                                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="3" d="M5 13l4 4L19 7" /></svg>
                                                Accorder
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => respondToExtension(req.id, 'rejected')}
                                                className="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-black rounded-xl text-xs uppercase tracking-widest shadow-md transition-all active:scale-95 inline-flex items-center gap-1.5"
                                            >
                                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                                                Refuser
                                            </button>
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
