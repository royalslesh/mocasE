import React, { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

export default function Brain({ auth, settings, schools, selectedSchool, knowledges, classesPreview }) {
    const [activeTab, setActiveTab] = useState('simulator'); // 'simulator' | 'knowledge' | 'settings'
    const [simSchoolId, setSimSchoolId] = useState(selectedSchool?.id || schools[0]?.id || '');

    // ── État du Simulateur de Chat ──
    const [chatMessages, setChatMessages] = useState([
        {
            role: 'assistant',
            content: `Bonjour ${auth.user.name.split(' ')[0]} ! Je suis MOCAS. Je suis actuellement configuré pour répondre avec le contexte réel de **${selectedSchool?.name || 'votre établissement'}**.\n\nPosez-moi une question piège (ex: *« Quel est le nom de l'établissement ? »* ou *« Combien d'élèves sont dans la 6ème 3 ? »*) pour évaluer mes réponses !`,
            provider: 'system'
        }
    ]);
    const [inputPrompt, setInputPrompt] = useState('');
    const [isSimulating, setIsSimulating] = useState(false);
    const [correctionModal, setCorrectionModal] = useState({ open: false, question: '', answer: '' });

    // ── Formulaire des Paramètres IA ──
    const { data: configData, setData: setConfigData, post: postConfig, processing: configProcessing } = useForm({
        provider: settings?.provider || 'gemini',
        gemini_api_key: settings?.gemini_api_key || '',
        gemini_model: settings?.gemini_model || 'gemini-2.0-flash',
        openai_api_key: settings?.openai_api_key || '',
        openai_model: settings?.openai_model || 'gpt-4o-mini',
        temperature: settings?.temperature || 0.7,
        humanization_tone: settings?.humanization_tone || '',
        system_prompt_override: settings?.system_prompt_override || '',
        web_search_enabled: settings?.web_search_enabled ?? true,
    });

    // ── Formulaire d'ajout de règle / connaissance ──
    const { data: newRule, setData: setNewRule, post: postNewRule, reset: resetNewRule, processing: ruleProcessing } = useForm({
        school_id: '',
        type: 'qa_example',
        title: '',
        trigger_question: '',
        content: '',
        category: 'secondaire',
        priority: 20,
    });

    const handleSchoolChange = (newId) => {
        setSimSchoolId(newId);
        router.get(route('superadmin.mocas.brain'), { school_id: newId }, { preserveState: true });
        const sc = schools.find(s => s.id === parseInt(newId));
        setChatMessages(prev => [
            ...prev,
            {
                role: 'assistant',
                content: `Contexte basculé vers : **${sc?.name || 'Établissement'}** (${sc?.ville || ''}). Posez-moi vos questions !`,
                provider: 'system'
            }
        ]);
    };

    const handleSendPrompt = async (e) => {
        e.preventDefault();
        const text = inputPrompt.trim();
        if (!text || isSimulating) return;

        setInputPrompt('');
        const newHistory = [...chatMessages, { role: 'user', content: text }];
        setChatMessages(newHistory);
        setIsSimulating(true);

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch(route('superadmin.mocas.test_chat'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    message: text,
                    school_id: simSchoolId,
                    history: newHistory.filter(m => m.provider !== 'system').slice(-6)
                })
            });

            const data = await res.json();
            setChatMessages(prev => [
                ...prev,
                {
                    role: 'assistant',
                    content: data.reply || "Aucune réponse reçue.",
                    provider: data.provider || 'unknown',
                    userQuestion: text
                }
            ]);
        } catch (err) {
            setChatMessages(prev => [
                ...prev,
                {
                    role: 'assistant',
                    content: "Erreur de communication lors de la simulation : " + err.message,
                    provider: 'error'
                }
            ]);
        } finally {
            setIsSimulating(false);
        }
    };

    const handleSaveCorrection = async (e) => {
        e.preventDefault();
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const res = await fetch(route('superadmin.mocas.learn_correction'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    user_question: correctionModal.question,
                    expected_answer: correctionModal.answer,
                    school_id: null,
                    category: 'training',
                })
            });
            const data = await res.json();
            if (data.success) {
                alert('✨ Règle d\'apprentissage enregistrée ! MOCAS l\'a immédiatement assimilée.');
                setCorrectionModal({ open: false, question: '', answer: '' });
                router.reload();
            }
        } catch (err) {
            alert('Erreur : ' + err.message);
        }
    };

    const handleToggleRule = (id) => {
        router.put(route('superadmin.mocas.knowledge.update', id), { toggle_active: true }, { preserveState: true });
    };

    const handleDeleteRule = (id) => {
        if (confirm('Voulez-vous supprimer cette règle d\'entraînement ?')) {
            router.delete(route('superadmin.mocas.knowledge.destroy', id), { preserveState: true });
        }
    };

    const handleSaveConfig = (e) => {
        e.preventDefault();
        postConfig(route('superadmin.mocas.settings.update'));
    };

    const handleCreateRule = (e) => {
        e.preventDefault();
        postNewRule(route('superadmin.mocas.knowledge.store'), {
            onSuccess: () => resetNewRule(),
        });
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 mb-1 flex-wrap">
                            <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-violet-100 text-violet-800 dark:bg-violet-950/60 dark:text-violet-300">
                                🧠 Cerveau IA MOCAS
                            </span>
                            <span className="text-gray-400 text-xs">•</span>
                            <span className="text-xs text-gray-500 font-medium">Studio d'Entraînement & Knowledge Base</span>
                        </div>
                        <h2 className="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                            Centre d'Entraînement de l'IA
                        </h2>
                        <p className="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                            Élargissez le contexte de MOCAS, affinez son humanisation et entraînez-le avec la vérité terrain
                        </p>
                    </div>

                    <div className="flex items-center gap-2 self-start sm:self-auto">
                        <span className={`px-3 py-1.5 rounded-xl text-xs font-bold border flex items-center gap-2 ${
                            settings?.provider === 'gemini'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                                : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800'
                        }`}>
                            <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Mode : {settings?.provider === 'gemini' ? 'Gemini 2.0 Flash' : settings?.provider === 'openai' ? 'OpenAI GPT-4o' : 'Hybride Local'}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title="Cerveau & Entraînement MOCAS — Super Admin" />

            <div className="py-6 sm:py-8">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

                    {/* Onglets de navigation */}
                    <div className="flex border-b border-gray-200 dark:border-white/10 gap-2">
                        <button
                            onClick={() => setActiveTab('simulator')}
                            className={`pb-3 px-4 text-sm font-black transition-all border-b-2 flex items-center gap-2 ${
                                activeTab === 'simulator'
                                    ? 'border-violet-600 text-violet-600 dark:text-violet-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'
                            }`}
                        >
                            <span>🎯</span>
                            <span>Simulateur & Entraînement en Direct</span>
                        </button>
                        <button
                            onClick={() => setActiveTab('knowledge')}
                            className={`pb-3 px-4 text-sm font-black transition-all border-b-2 flex items-center gap-2 ${
                                activeTab === 'knowledge'
                                    ? 'border-violet-600 text-violet-600 dark:text-violet-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'
                            }`}
                        >
                            <span>📚</span>
                            <span>Base de Connaissances ({knowledges.total})</span>
                        </button>
                        <button
                            onClick={() => setActiveTab('settings')}
                            className={`pb-3 px-4 text-sm font-black transition-all border-b-2 flex items-center gap-2 ${
                                activeTab === 'settings'
                                    ? 'border-violet-600 text-violet-600 dark:text-violet-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'
                            }`}
                        >
                            <span>⚙️</span>
                            <span>Paramètres & Clés API</span>
                        </button>
                    </div>

                    {/* ════════════════════════════════════════════════════════════════
                        ONGLET 1 : SIMULATEUR D'ENTRAÎNEMENT EN DIRECT
                    ════════════════════════════════════════════════════════════════ */}
                    {activeTab === 'simulator' && (
                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            {/* Colonne gauche : Contexte Vivant de l'école */}
                            <div className="bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-5 space-y-4">
                                <h3 className="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                                    <span>🏫</span> Établissement de Simulation
                                </h3>
                                <div>
                                    <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                        Sélectionnez l'établissement
                                    </label>
                                    <select
                                        value={simSchoolId}
                                        onChange={(e) => handleSchoolChange(e.target.value)}
                                        className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/15 bg-gray-50 dark:bg-white/5 text-gray-900 dark:text-white px-3 py-2.5 focus:ring-2 focus:ring-violet-400"
                                    >
                                        {schools.map(s => (
                                            <option key={s.id} value={s.id}>{s.name} ({s.ville || 'Cameroun'})</option>
                                        ))}
                                    </select>
                                </div>

                                {/* Aperçu du contexte réel injecté */}
                                <div className="pt-3 border-t border-gray-100 dark:border-white/5 space-y-2">
                                    <p className="text-[11px] font-black uppercase text-gray-400 tracking-wider">
                                        Vérité Terrain Actuelle :
                                    </p>
                                    <div className="p-3 bg-gray-50 dark:bg-white/5 rounded-xl text-xs space-y-1.5 text-gray-700 dark:text-gray-300">
                                        <p><strong>École :</strong> {selectedSchool?.name || '—'}</p>
                                        <p><strong>Ville :</strong> {selectedSchool?.ville || '—'}</p>
                                        <p><strong>Classes réelles ({classesPreview?.length || 0}) :</strong></p>
                                        <div className="flex flex-wrap gap-1 mt-1 max-h-32 overflow-y-auto">
                                            {classesPreview?.map(c => (
                                                <span key={c.id} className="px-2 py-0.5 rounded-md bg-violet-100 dark:bg-violet-950/60 text-violet-800 dark:text-violet-300 text-[10px] font-bold">
                                                    {c.nom} ({c.eleves_count} él.)
                                                </span>
                                            ))}
                                        </div>
                                    </div>
                                    <p className="text-[10px] text-gray-400 italic">
                                        💡 MOCAS connaît exactement cette liste. Si vous lui demandez une classe absente (ex: 6ème 3), il sait qu'elle n'existe pas et suggère les vraies classes !
                                    </p>
                                </div>
                            </div>

                            {/* Colonne droite : Chat Interactif Playground */}
                            <div className="lg:col-span-2 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl flex flex-col h-[650px] overflow-hidden">
                                {/* Header simulateur */}
                                <div className="px-5 py-3 border-b border-gray-100 dark:border-white/5 flex items-center justify-between bg-gray-50/50 dark:bg-white/[0.02]">
                                    <div className="flex items-center gap-2">
                                        <span className="text-xl">💬</span>
                                        <h4 className="text-sm font-black text-gray-900 dark:text-white">
                                            Simulateur de Dialogue
                                        </h4>
                                    </div>
                                    <button
                                        onClick={() => setChatMessages([])}
                                        className="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 font-bold"
                                    >
                                        Effacer
                                    </button>
                                </div>

                                {/* Liste des messages */}
                                <div className="flex-1 p-5 overflow-y-auto space-y-4">
                                    {chatMessages.map((m, i) => (
                                        <div
                                            key={i}
                                            className={`flex flex-col ${m.role === 'user' ? 'items-end' : 'items-start'}`}
                                        >
                                            <div
                                                className={`max-w-[85%] rounded-2xl p-4 text-xs leading-relaxed whitespace-pre-wrap ${
                                                    m.role === 'user'
                                                        ? 'bg-violet-600 text-white shadow-sm'
                                                        : m.provider === 'system'
                                                            ? 'bg-amber-50 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 border border-amber-200 dark:border-amber-800'
                                                            : 'bg-gray-100 dark:bg-white/10 text-gray-900 dark:text-white border border-gray-200 dark:border-white/10'
                                                }`}
                                            >
                                                {m.content}
                                            </div>

                                            {/* Métadonnées & Bouton d'entraînement */}
                                            {m.role === 'assistant' && m.provider !== 'system' && (
                                                <div className="flex items-center gap-2 mt-1.5 px-1">
                                                    <span className="text-[10px] text-gray-400 font-bold">
                                                        Moteur : {m.provider}
                                                    </span>
                                                    <span className="text-gray-300 text-[10px]">•</span>
                                                    <button
                                                        onClick={() => setCorrectionModal({
                                                            open: true,
                                                            question: m.userQuestion || '',
                                                            answer: m.content
                                                        })}
                                                        className="text-[10px] font-bold text-violet-600 dark:text-violet-400 hover:underline flex items-center gap-1"
                                                    >
                                                        <span>✨</span> Corriger & Enseigner cette réponse
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                    {isSimulating && (
                                        <div className="flex items-center gap-2 text-xs text-gray-400 p-2 italic">
                                            <span className="w-2 h-2 rounded-full bg-violet-500 animate-ping"></span>
                                            MOCAS réfléchit avec le contexte de l'école...
                                        </div>
                                    )}
                                </div>

                                {/* Formulaire de saisie du simulateur */}
                                <form onSubmit={handleSendPrompt} className="p-4 border-t border-gray-100 dark:border-white/5 flex gap-2">
                                    <input
                                        type="text"
                                        value={inputPrompt}
                                        onChange={(e) => setInputPrompt(e.target.value)}
                                        placeholder="Posez une question à MOCAS (ex: Quel est le nom de l'école ? Combien en 6ème 3 ?)..."
                                        className="flex-1 text-xs rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-white/5 text-gray-900 dark:text-white px-4 py-3 focus:outline-none focus:ring-2 focus:ring-violet-400"
                                    />
                                    <button
                                        type="submit"
                                        disabled={isSimulating || !inputPrompt.trim()}
                                        className="px-5 py-3 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-black transition-all disabled:opacity-50"
                                    >
                                        Envoyer
                                    </button>
                                </form>
                            </div>
                        </div>
                    )}

                    {/* ════════════════════════════════════════════════════════════════
                        ONGLET 2 : BASE DE CONNAISSANCES & EXEMPLES
                    ════════════════════════════════════════════════════════════════ */}
                    {activeTab === 'knowledge' && (
                        <div className="space-y-6">
                            {/* Formulaire d'ajout rapide */}
                            <div className="bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-6">
                                <h3 className="text-base font-black text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                    <span>✍️</span> Enseigner un nouveau Savoir ou Exemple Q&A à MOCAS
                                </h3>
                                <form onSubmit={handleCreateRule} className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                            Titre / Intitulé du savoir
                                        </label>
                                        <input
                                            type="text"
                                            value={newRule.title}
                                            onChange={(e) => setNewRule('title', e.target.value)}
                                            placeholder="Ex: Politique de suivi secondaire, Gestion des devoirs..."
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-2.5 text-gray-900 dark:text-white"
                                            required
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                            Catégorie
                                        </label>
                                        <select
                                            value={newRule.category}
                                            onChange={(e) => setNewRule('category', e.target.value)}
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-2.5 text-gray-900 dark:text-white"
                                        >
                                            <option value="secondaire">Enseignement Secondaire</option>
                                            <option value="primaire">Enseignement Primaire (Futur)</option>
                                            <option value="apc">Pédagogie APC & Évaluations</option>
                                            <option value="discipline">Règlement Intérieur & Discipline</option>
                                            <option value="administratif">Gestion Administrative & Délibérations</option>
                                        </select>
                                    </div>
                                    <div className="md:col-span-2">
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                            Question typique d'entraînement (Optionnel pour calibrage précis)
                                        </label>
                                        <input
                                            type="text"
                                            value={newRule.trigger_question}
                                            onChange={(e) => setNewRule('trigger_question', e.target.value)}
                                            placeholder="Ex: Comment organiser le renforcement pour les élèves de Terminale ?"
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-2.5 text-gray-900 dark:text-white"
                                        />
                                    </div>
                                    <div className="md:col-span-2">
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                            Contenu du Savoir / Réponse attendue idéale
                                        </label>
                                        <textarea
                                            rows={4}
                                            value={newRule.content}
                                            onChange={(e) => setNewRule('content', e.target.value)}
                                            placeholder="Écrivez le savoir exact, les consignes ou la réponse modèle que MOCAS doit adopter..."
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                            required
                                        />
                                    </div>
                                    <div className="md:col-span-2 flex justify-end">
                                        <button
                                            type="submit"
                                            disabled={ruleProcessing}
                                            className="px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-black shadow-md transition-all"
                                        >
                                            {ruleProcessing ? 'Enregistrement...' : 'Enregistrer dans le Cerveau'}
                                        </button>
                                    </div>
                                </form>
                            </div>

                            {/* Liste des règles de connaissances */}
                            <div className="space-y-3">
                                {knowledges.data.map(k => (
                                    <div key={k.id} className="bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                        <div className="space-y-1.5 flex-1">
                                            <div className="flex items-center gap-2 flex-wrap">
                                                <span className="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-violet-100 text-violet-800 dark:bg-violet-950/60 dark:text-violet-300">
                                                    {k.category}
                                                </span>
                                                <span className="text-xs font-black text-gray-900 dark:text-white">
                                                    {k.title}
                                                </span>
                                                {!k.is_active && (
                                                    <span className="text-[10px] text-red-500 font-bold bg-red-50 dark:bg-red-950/40 px-2 py-0.5 rounded">
                                                        Désactivé
                                                    </span>
                                                )}
                                            </div>
                                            {k.trigger_question && (
                                                <p className="text-xs text-gray-500 italic">
                                                    ❓ Question : « {k.trigger_question} »
                                                </p>
                                            )}
                                            <p className="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap">
                                                {k.content}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2 self-end sm:self-auto">
                                            <button
                                                onClick={() => handleToggleRule(k.id)}
                                                className={`px-3 py-1.5 text-xs font-bold rounded-lg transition-all ${
                                                    k.is_active
                                                        ? 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300'
                                                        : 'bg-emerald-100 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300'
                                                }`}
                                            >
                                                {k.is_active ? 'Désactiver' : 'Activer'}
                                            </button>
                                            <button
                                                onClick={() => handleDeleteRule(k.id)}
                                                className="px-3 py-1.5 text-xs font-bold rounded-lg bg-red-100 dark:bg-red-950/40 text-red-700 dark:text-red-300 hover:bg-red-200"
                                            >
                                                Supprimer
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* ════════════════════════════════════════════════════════════════
                        ONGLET 3 : CONFIGURATION & CLÉS API
                    ════════════════════════════════════════════════════════════════ */}
                    {activeTab === 'settings' && (
                        <div className="bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 rounded-2xl p-6 max-w-4xl">
                            <h3 className="text-base font-black text-gray-900 dark:text-white mb-6 flex items-center gap-2">
                                <span>⚙️</span> Configuration du Moteur IA & Clés d'Accès
                            </h3>

                            <form onSubmit={handleSaveConfig} className="space-y-6">
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                            Provider IA Principal
                                        </label>
                                        <select
                                            value={configData.provider}
                                            onChange={(e) => setConfigData('provider', e.target.value)}
                                            className="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                        >
                                            <option value="gemini">Google Gemini (Recommandé — Rapide & Intelligent)</option>
                                            <option value="openai">OpenAI (GPT-4o-mini)</option>
                                            <option value="local_hybrid">Moteur Hybride Local</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                            Température (Créativité vs Rigueur) : {configData.temperature}
                                        </label>
                                        <input
                                            type="range"
                                            min="0"
                                            max="1"
                                            step="0.05"
                                            value={configData.temperature}
                                            onChange={(e) => setConfigData('temperature', parseFloat(e.target.value))}
                                            className="w-full mt-3"
                                        />
                                        <div className="flex justify-between text-[10px] text-gray-400 mt-1">
                                            <span>Rigueur mathématique (0.0)</span>
                                            <span>Équilibré & Humain (0.7)</span>
                                            <span>Créatif (1.0)</span>
                                        </div>
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                            Clé API Google Gemini
                                        </label>
                                        <input
                                            type="password"
                                            value={configData.gemini_api_key}
                                            onChange={(e) => setConfigData('gemini_api_key', e.target.value)}
                                            placeholder="AIzaSy..."
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                        />
                                        <p className="text-[10px] text-gray-400 mt-1">
                                            Utilisée pour le modèle {configData.gemini_model}. Peut être obtenue gratuitement sur Google AI Studio.
                                        </p>
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                            Modèle Gemini
                                        </label>
                                        <input
                                            type="text"
                                            value={configData.gemini_model}
                                            onChange={(e) => setConfigData('gemini_model', e.target.value)}
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                        />
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                            Clé API OpenAI (Optionnel)
                                        </label>
                                        <input
                                            type="password"
                                            value={configData.openai_api_key}
                                            onChange={(e) => setConfigData('openai_api_key', e.target.value)}
                                            placeholder="sk-..."
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                        />
                                    </div>

                                    <div>
                                        <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                            Modèle OpenAI
                                        </label>
                                        <input
                                            type="text"
                                            value={configData.openai_model}
                                            onChange={(e) => setConfigData('openai_model', e.target.value)}
                                            className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                        Consignes d'Humanisation & Ton de MOCAS
                                    </label>
                                    <textarea
                                        rows={4}
                                        value={configData.humanization_tone}
                                        onChange={(e) => setConfigData('humanization_tone', e.target.value)}
                                        placeholder="Définissez l'esprit, l'empathie, la politesse et la façon de s'exprimer de MOCAS..."
                                        className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                                    />
                                </div>

                                <div className="flex justify-end pt-4 border-t border-gray-100 dark:border-white/5">
                                    <button
                                        type="submit"
                                        disabled={configProcessing}
                                        className="px-6 py-3 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-black shadow-md transition-all"
                                    >
                                        {configProcessing ? 'Enregistrement...' : 'Enregistrer la Configuration'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}

                </div>
            </div>

            {/* Modal d'Ajustement / Entraînement Immédiat */}
            {correctionModal.open && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="bg-white dark:bg-slate-900 border border-gray-200 dark:border-white/10 rounded-2xl p-6 max-w-xl w-full shadow-2xl space-y-4">
                        <div className="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-white/10">
                            <h3 className="text-sm font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <span>✨</span> Enseigner la Réponse Parfaite à MOCAS
                            </h3>
                            <button
                                onClick={() => setCorrectionModal({ open: false, question: '', answer: '' })}
                                className="text-gray-400 hover:text-gray-600 text-xs font-bold"
                            >
                                ✕
                            </button>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                Question posée
                            </label>
                            <input
                                type="text"
                                value={correctionModal.question}
                                onChange={(e) => setCorrectionModal({ ...correctionModal, question: e.target.value })}
                                className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-2.5 text-gray-900 dark:text-white"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                Réponse idéale que MOCAS doit donner (Calibrage)
                            </label>
                            <textarea
                                rows={5}
                                value={correctionModal.answer}
                                onChange={(e) => setCorrectionModal({ ...correctionModal, answer: e.target.value })}
                                placeholder="Tapez exactement ce que vous auriez aimé que MOCAS réponde..."
                                className="w-full text-xs rounded-xl border border-gray-200 dark:border-white/10 dark:bg-white/5 p-3 text-gray-900 dark:text-white"
                            />
                        </div>

                        <div className="flex justify-end gap-2 pt-3">
                            <button
                                type="button"
                                onClick={() => setCorrectionModal({ open: false, question: '', answer: '' })}
                                className="px-4 py-2 text-xs font-bold rounded-xl bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300"
                            >
                                Annuler
                            </button>
                            <button
                                onClick={handleSaveCorrection}
                                className="px-5 py-2 text-xs font-black rounded-xl bg-violet-600 hover:bg-violet-700 text-white shadow-md transition-all"
                            >
                                Assimiler cette réponse
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
