import React, { useState, useEffect, useRef, useCallback } from 'react';
import { Link, usePage } from '@inertiajs/react';

// ─── Base locale de secours (utilisée UNIQUEMENT en cas de panne réseau) ───────
const EMERGENCY_FALLBACK_KB = [
    {
        keywords: ['note', 'saisie'],
        answer: "Pour enregistrer les notes :\n1. Ouvrez le menu **Saisie des Notes**\n2. Choisissez la classe, la matière et la séquence (1 à 6)\n3. Renseignez les notes sur 20 puis validez.\n\nSi le formulaire est verrouillé, demandez un déverrouillage temporaire de 24h à la direction.",
        actions: [{ label: "Saisir des notes", href: "/grades/create" }]
    },
    {
        keywords: ['bulletin', 'imprimer', 'pv', 'délibération'],
        answer: "Pour générer les bulletins ou PV de délibération :\n- Allez dans **Exports & Listes**\n- Sélectionnez la classe et le type de document souhaité (Séquence ou Trimestre)\n- Cliquez sur Télécharger le PDF.",
        actions: [{ label: "Exports & Bulletins", href: "/exports" }]
    },
    {
        keywords: ['créateur', 'concepteur', 'auteur', 'michael', 'angolazo'],
        answer: "MOCAS et la plateforme mocasE ont été conçues et développées par **Angolazo Michael**, ingénieur logiciel passionné par la digitalisation et la modernisation de l'éducation scolaire.",
    },
    {
        keywords: ['whatsapp', 'sms', 'parent'],
        answer: "Le partage de bulletins par **WhatsApp** est entièrement gratuit et direct dans mocasE : cliquez sur le bouton vert WhatsApp présent sur la fiche ou le bulletin de l'élève.",
    },
];

function findEmergencyAnswer(query) {
    const q = query.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    for (const item of EMERGENCY_FALLBACK_KB) {
        if (item.keywords.some(kw => q.includes(kw))) {
            return item;
        }
    }
    return {
        answer: "Je rencontre une difficulté de connexion avec le serveur. Vos données sont préservées. Vous pouvez réitérer votre demande dans un instant.",
        actions: []
    };
}

// ─── Rendu Markdown soigné et sécurisé ───────────────────────────────────────
function renderMarkdown(text) {
    if (!text) return '';
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/\*\*(.+?)\*\*/g, '<strong class="font-bold text-emerald-400">$1</strong>')
        .replace(/\*(.+?)\*/g, '<em class="italic">$1</em>')
        .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-white/10 text-emerald-300 font-mono text-[11px]">$1</code>')
        .replace(/^[•\-\*]\s+(.+)$/gm, '<li class="ml-4 list-disc">$1</li>')
        .replace(/\n\n/g, '<br/><br/>')
        .replace(/\n/g, '<br/>');
}

// ─── Logo MOCAS ─────────────────────────────────────────────────────────────
function MocasLogo({ size = 20, className = '' }) {
    return (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className={className}>
            <path d="M12 2L2 7l10 5 10-5-10-5z" />
            <path d="M2 17l10 5 10-5" />
            <path d="M2 12l10 5 10-5" />
        </svg>
    );
}

// ─── Badge statut ────────────────────────────────────────────────────────────
function StatusBadge({ mode }) {
    if (mode === 'active') {
        return (
            <span className="text-[9px] font-black px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">
                Avancé
            </span>
        );
    }
    if (mode === 'trial') {
        return (
            <span className="text-[9px] font-black px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30 uppercase tracking-wider">
                Essai Pro
            </span>
        );
    }
    return (
        <span className="text-[9px] font-bold px-2 py-0.5 rounded-full bg-slate-500/20 text-slate-300 border border-slate-500/30 uppercase tracking-wider">
            Guide
        </span>
    );
}

// ─── Bulle de message ────────────────────────────────────────────────────────
function MessageBubble({ msg }) {
    const isUser = msg.role === 'user';

    return (
        <div className={`flex ${isUser ? 'justify-end' : 'justify-start'} mb-3`}>
            {!isUser && (
                <div className="w-7 h-7 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 shrink-0 mr-2 mt-0.5">
                    <MocasLogo size={14} />
                </div>
            )}
            <div className={`max-w-[85%] ${
                isUser
                    ? 'bg-emerald-600 text-white rounded-2xl rounded-br-sm shadow-md'
                    : 'bg-white/5 border border-white/10 text-slate-200 rounded-2xl rounded-bl-sm shadow-sm backdrop-blur-sm'
            } px-4 py-3 text-xs leading-relaxed`}>
                {msg.error && (
                    <div className="flex items-center gap-1.5 text-rose-400 mb-1.5 font-bold">
                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span className="text-[10px] uppercase tracking-wider">Information</span>
                    </div>
                )}

                {isUser ? (
                    <p className="whitespace-pre-wrap">{msg.content}</p>
                ) : (
                    <div
                        className="space-y-1.5 prose-sm"
                        dangerouslySetInnerHTML={{ __html: renderMarkdown(msg.content) }}
                    />
                )}

                {msg.actions && msg.actions.length > 0 && (
                    <div className="flex flex-wrap gap-1.5 mt-3 pt-2.5 border-t border-white/10">
                        {msg.actions.map((act, i) => (
                            <Link
                                key={i}
                                href={act.href}
                                className="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 font-bold text-[10px] transition-colors border border-emerald-500/30"
                            >
                                {act.label}
                                <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </Link>
                        ))}
                    </div>
                )}

                {msg.usedTool && (
                    <div className="text-[9px] text-emerald-400/70 mt-2 pt-1.5 border-t border-white/5 flex items-center gap-1">
                        <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Informations vérifiées en temps réel sur votre établissement</span>
                    </div>
                )}
            </div>
        </div>
    );
}

// ─── Animation de saisie ─────────────────────────────────────────────────────
function TypingIndicator() {
    return (
        <div className="flex justify-start mb-3">
            <div className="w-7 h-7 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 shrink-0 mr-2 mt-0.5">
                <MocasLogo size={14} />
            </div>
            <div className="bg-white/5 border border-white/10 rounded-2xl rounded-bl-sm px-4 py-3 flex items-center gap-1.5">
                <span className="text-[11px] text-slate-400 font-medium mr-1">MOCAS formule sa réponse</span>
                {[0, 160, 320].map(delay => (
                    <span
                        key={delay}
                        className="w-1.5 h-1.5 rounded-full bg-emerald-400/80 animate-pulse"
                        style={{ animationDelay: `${delay}ms` }}
                    />
                ))}
            </div>
        </div>
    );
}

// ─── Composant Principal MOCAS ───────────────────────────────────────────────
export default function MOCAS() {
    const { auth, mocas_access } = usePage().props;
    const user = auth?.user;

    const access = mocas_access || {
        mode: 'public',
        can_use_advanced: false,
        expires_at: null,
        days_remaining: null
    };

    const [isEnabled, setIsEnabled] = useState(() => {
        try { return localStorage.getItem('mocas_enabled') !== 'false'; } catch { return true; }
    });
    const [isOpen, setIsOpen] = useState(false);
    const [isMuted, setIsMuted] = useState(() => {
        try { return localStorage.getItem('mocas_muted') === 'true'; } catch { return false; }
    });

    const [isListening, setIsListening] = useState(false);
    const [isSpeaking, setIsSpeaking] = useState(false);
    const [isLoading, setIsLoading] = useState(false);
    const [inputValue, setInputValue] = useState('');
    const [messages, setMessages] = useState([]);
    const [sessionHistory, setSessionHistory] = useState([]);

    const chatEndRef = useRef(null);
    const recognitionRef = useRef(null);
    const inputRef = useRef(null);
    const abortControllerRef = useRef(null);

    // Initialisation sobre et personnalisée du premier message
    useEffect(() => {
        const prenom = user?.name ? user.name.split(' ')[0] : '';
        const greeting = prenom ? `Bonjour ${prenom} !` : `Bonjour !`;

        setMessages([{
            id: 'welcome',
            role: 'model',
            content: `${greeting} Je suis **MOCAS**, l'assistante intelligente de **mocasE** conçue par **Angolazo Michael**.\n\nJe suis à votre service pour vous guider, répondre à vos questions académiques ou pratiques, et vous assister sur la plateforme. Que puis-je faire pour vous ?`,
        }]);
    }, [user?.name]);

    // Persistance des préférences utilisateur
    useEffect(() => {
        try { localStorage.setItem('mocas_enabled', isEnabled ? 'true' : 'false'); } catch {}
    }, [isEnabled]);

    useEffect(() => {
        try { localStorage.setItem('mocas_muted', isMuted ? 'true' : 'false'); } catch {}
    }, [isMuted]);

    // Défilement automatique
    useEffect(() => {
        if (isOpen) {
            chatEndRef.current?.scrollIntoView({ behavior: 'smooth' });
        }
    }, [messages, isOpen, isLoading]);

    // Nettoyage lors de la fermeture
    useEffect(() => {
        if (!isOpen) {
            stopSpeaking();
            stopListening();
        }
        return () => {
            if (abortControllerRef.current) abortControllerRef.current.abort();
        };
    }, [isOpen]);

    // ─── Synthèse Vocale ────────────────────────────────────────────────────
    const speakText = useCallback((rawText) => {
        if (isMuted || typeof window === 'undefined' || !window.speechSynthesis) return;

        window.speechSynthesis.cancel();

        // Nettoyage pour une élocution posée et fluide
        const clean = rawText
            .replace(/\*\*(.*?)\*\*/g, '$1')
            .replace(/\*(.*?)\*/g, '$1')
            .replace(/`([^`]+)`/g, '$1')
            .replace(/[•\-\*]\s+/g, '')
            .replace(/<[^>]+>/g, '')
            .trim();

        const utterance = new SpeechSynthesisUtterance(clean);
        utterance.lang = 'fr-FR';
        utterance.rate = 0.95;
        utterance.pitch = 1.0;

        const voices = window.speechSynthesis.getVoices();
        const frVoice = voices.find(v => v.lang.startsWith('fr') && v.localService)
            || voices.find(v => v.lang.startsWith('fr'));
        if (frVoice) utterance.voice = frVoice;

        utterance.onstart = () => setIsSpeaking(true);
        utterance.onend   = () => setIsSpeaking(false);
        utterance.onerror = () => setIsSpeaking(false);

        window.speechSynthesis.speak(utterance);
    }, [isMuted]);

    function stopSpeaking() {
        if (typeof window !== 'undefined' && window.speechSynthesis) {
            window.speechSynthesis.cancel();
            setIsSpeaking(false);
        }
    }

    // ─── Reconnaissance Vocale ──────────────────────────────────────────────
    function startListening() {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) {
            addMessage({
                role: 'model',
                content: "La reconnaissance vocale n'est pas prise en charge par votre navigateur. Vous pouvez utiliser la saisie textuelle.",
                error: false,
            });
            return;
        }

        stopSpeaking();
        const rec = new SR();
        rec.lang = 'fr-FR';
        rec.interimResults = false;
        rec.maxAlternatives = 1;

        rec.onstart = () => setIsListening(true);
        rec.onresult = (e) => {
            const transcript = e.results[0][0].transcript;
            setIsListening(false);
            sendMessage(transcript);
        };
        rec.onerror = () => setIsListening(false);
        rec.onend   = () => setIsListening(false);

        recognitionRef.current = rec;
        rec.start();
    }

    function stopListening() {
        try { recognitionRef.current?.stop(); } catch {}
        setIsListening(false);
    }

    function addMessage(msg) {
        const full = { id: `mocas-${Date.now()}-${Math.random().toString(36).substr(2, 6)}`, ...msg };
        setMessages(prev => [...prev, full]);
        return full;
    }

    // ─── Envoi du message (Toujours vers l'API dynamique) ───────────────────
    async function sendMessage(text = null) {
        const query = (text ?? inputValue).trim();
        if (!query || isLoading) return;

        setInputValue('');
        addMessage({ role: 'user', content: query });
        setIsLoading(true);

        try {
            abortControllerRef.current = new AbortController();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const response = await fetch('/mocas/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Inertia': 'true',
                },
                body: JSON.stringify({
                    message: query,
                    history: sessionHistory.slice(-8),
                }),
                signal: abortControllerRef.current.signal,
            });

            if (!response.ok) {
                if (response.status === 429) {
                    addMessage({
                        role: 'model',
                        content: "Vous effectuez plusieurs requêtes consécutives. Pour garantir la qualité du service, veuillez patienter quelques secondes avant de continuer.",
                        error: true,
                    });
                    setIsLoading(false);
                    return;
                }
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();
            const replyText = data.text || "Je n'ai pas pu formuler de réponse. N'hésitez pas à reformuler votre question.";

            addMessage({
                role: 'model',
                content: replyText,
                usedTool: data.used_tool || false,
                error: data.error || false,
            });

            // Mise à jour de l'historique conversationnel de session
            setSessionHistory(prev => [
                ...prev,
                { role: 'user', content: query },
                { role: 'model', content: replyText },
            ].slice(-10));

            if (!isMuted && !data.error && replyText) {
                speakText(replyText);
            }

        } catch (err) {
            if (err.name === 'AbortError') return;

            // En cas de panne réseau avérée : activation du filet de secours local
            const emergency = findEmergencyAnswer(query);
            addMessage({
                role: 'model',
                content: emergency.answer,
                actions: emergency.actions || [],
                error: true,
            });
            if (!isMuted && emergency.answer) {
                speakText(emergency.answer);
            }
        } finally {
            setIsLoading(false);
        }
    }

    const handleKeyDown = (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    };

    // Suggestions rapides intelligentes
    const suggestions = [
        "Comment saisir les notes d'une classe ?",
        "Comment imprimer un PV de délibération ?",
        "Qui a conçu la plateforme mocasE ?",
        "Aide-moi à rédiger une appréciation pédagogique",
    ];

    if (!isEnabled && !isOpen) {
        return (
            <button
                onClick={() => setIsEnabled(true)}
                className="fixed bottom-20 sm:bottom-6 right-4 sm:right-6 z-50 p-3 rounded-2xl bg-slate-900/90 hover:bg-slate-800 text-slate-400 hover:text-emerald-400 border border-white/10 shadow-xl transition-all hover:scale-105 cursor-pointer backdrop-blur-md"
                title="Activer l'assistante MOCAS"
            >
                <MocasLogo size={20} />
            </button>
        );
    }

    return (
        <>
            {/* ─── Bouton Flottant Déclencheur ─── */}
            {isEnabled && !isOpen && (
                <div className="fixed bottom-20 sm:bottom-6 right-4 sm:right-6 z-50 flex items-center gap-2">
                    <button
                        onClick={() => setIsOpen(true)}
                        className="relative flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-slate-950/95 hover:bg-slate-900 text-white shadow-2xl border border-emerald-500/30 backdrop-blur-md transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer"
                        aria-label="Ouvrir MOCAS"
                    >
                        <span className="relative flex h-2.5 w-2.5">
                            <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75" />
                            <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500" />
                        </span>
                        <MocasLogo size={18} className="text-emerald-400" />
                        <span className="text-xs font-black tracking-wider uppercase text-white hidden sm:inline">MOCAS</span>
                        <StatusBadge mode={access.mode} />
                    </button>

                    <button
                        onClick={() => setIsEnabled(false)}
                        className="p-2 rounded-full bg-slate-900/80 hover:bg-slate-800 text-slate-500 hover:text-slate-300 border border-white/10 shadow-md transition-colors cursor-pointer"
                        title="Masquer MOCAS"
                    >
                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            )}

            {/* ─── Fenêtre de Dialogue MOCAS ─── */}
            {isEnabled && isOpen && (
                <div className="fixed bottom-20 sm:bottom-6 right-2 sm:right-6 w-[96vw] sm:w-[440px] h-[600px] max-h-[85vh] bg-slate-950/98 border border-white/15 rounded-3xl shadow-2xl flex flex-col z-50 backdrop-blur-2xl text-slate-100 overflow-hidden animate-in fade-in slide-in-from-bottom-3 duration-200">
                    
                    {/* Header */}
                    <div className="flex items-center justify-between p-4 border-b border-white/10 bg-gradient-to-r from-slate-900 via-slate-950 to-slate-900 shrink-0">
                        <div className="flex items-center gap-3">
                            <div className="w-10 h-10 rounded-2xl bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-center text-emerald-400 shadow-inner">
                                <MocasLogo size={20} />
                            </div>
                            <div>
                                <h3 className="text-sm font-black text-white flex items-center gap-2">
                                    MOCAS
                                    <StatusBadge mode={access.mode} />
                                </h3>
                                <p className="text-[10px] text-slate-400 font-medium">
                                    Assistante IA native · mocasE
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-1.5">
                            {/* Bouton Muet / Voix */}
                            <button
                                onClick={() => {
                                    if (!isMuted && isSpeaking) stopSpeaking();
                                    setIsMuted(m => !m);
                                }}
                                className={`p-2 rounded-xl transition-colors cursor-pointer ${
                                    isMuted ? 'bg-rose-500/15 text-rose-400 border border-rose-500/30' : 'bg-white/5 text-slate-300 hover:bg-white/10'
                                }`}
                                title={isMuted ? 'Activer la voix' : 'Couper la voix'}
                            >
                                {isMuted ? (
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                                    </svg>
                                ) : (
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                                    </svg>
                                )}
                            </button>

                            {/* Réduire */}
                            <button
                                onClick={() => setIsOpen(false)}
                                className="p-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-400 hover:text-white transition-colors cursor-pointer"
                                title="Réduire"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {/* Zone de conversation */}
                    <div className="flex-1 overflow-y-auto px-4 py-4 space-y-1 text-xs" style={{ scrollbarWidth: 'thin' }}>
                        {messages.map(msg => (
                            <MessageBubble key={msg.id} msg={msg} />
                        ))}

                        {/* Suggestions lors des premiers échanges */}
                        {messages.length <= 2 && (
                            <div className="pt-2 pb-1">
                                <p className="text-[10px] text-slate-400 uppercase tracking-wider font-bold mb-2">
                                    Suggestions d'actions :
                                </p>
                                <div className="flex flex-col gap-1.5">
                                    {suggestions.map((sug, i) => (
                                        <button
                                            key={i}
                                            onClick={() => sendMessage(sug)}
                                            className="text-left px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 hover:text-emerald-300 text-xs transition-colors border border-white/5 flex items-center justify-between group cursor-pointer"
                                        >
                                            <span>{sug}</span>
                                            <svg className="w-3.5 h-3.5 text-slate-500 group-hover:text-emerald-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        {isLoading && <TypingIndicator />}
                        <div ref={chatEndRef} />
                    </div>

                    {/* Statut Vocal */}
                    {(isListening || isSpeaking) && (
                        <div className={`mx-4 mb-2 px-3 py-1.5 rounded-xl border text-[10px] font-semibold flex items-center justify-between ${
                            isListening
                                ? 'bg-rose-500/15 border-rose-500/30 text-rose-300'
                                : 'bg-emerald-500/15 border-emerald-500/30 text-emerald-300'
                        }`}>
                            <span className="flex items-center gap-1.5">
                                <span className={`w-1.5 h-1.5 rounded-full ${isListening ? 'bg-rose-400 animate-ping' : 'bg-emerald-400 animate-pulse'}`} />
                                {isListening ? 'À votre écoute... Parlez naturellement.' : 'MOCAS s\'exprime...'}
                            </span>
                            {isSpeaking && (
                                <button onClick={stopSpeaking} className="font-bold underline hover:text-white cursor-pointer ml-2">
                                    Interrompre
                                </button>
                            )}
                        </div>
                    )}

                    {/* Zone de saisie */}
                    <div className="p-3 bg-slate-900/90 border-t border-white/10 shrink-0">
                        <form onSubmit={(e) => { e.preventDefault(); sendMessage(); }} className="flex items-end gap-2">
                            <textarea
                                ref={inputRef}
                                value={inputValue}
                                onChange={(e) => setInputValue(e.target.value)}
                                onKeyDown={handleKeyDown}
                                placeholder={isLoading ? "MOCAS réfléchit..." : "Posez une question, demandez un conseil..."}
                                disabled={isLoading}
                                rows={1}
                                className="flex-1 bg-white/5 border border-white/10 rounded-2xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none disabled:opacity-60 max-h-24 min-h-[42px]"
                            />

                            {/* Micro */}
                            <button
                                type="button"
                                onClick={isListening ? stopListening : startListening}
                                className={`p-2.5 rounded-2xl transition-all cursor-pointer shrink-0 ${
                                    isListening ? 'bg-rose-500 text-white' : 'bg-white/5 hover:bg-white/10 text-slate-300'
                                }`}
                                title={isListening ? "Arrêter l'écoute" : "Parler à voix haute"}
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                                </svg>
                            </button>

                            {/* Bouton Envoyer */}
                            <button
                                type="submit"
                                disabled={!inputValue.trim() || isLoading}
                                className="p-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-40 text-white transition-all cursor-pointer shrink-0 active:scale-95 shadow-md shadow-emerald-900/30"
                            >
                                {isLoading ? (
                                    <svg className="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                ) : (
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                )}
                            </button>
                        </form>
                    </div>

                </div>
            )}
        </>
    );
}
