import React, { useState, useEffect, useRef, useCallback } from 'react';
import { Link, router, usePage } from '@inertiajs/react';

// ─── Base locale de secours (utilisée UNIQUEMENT si le serveur est inaccessible) ───
const EMERGENCY_FALLBACK_KB = [
    {
        keywords: ['note', 'saisie'],
        answer: "Pour enregistrer les notes :\n1. Ouvrez le menu **Saisie des Notes**\n2. Choisissez la classe, la matière et la séquence (1 à 6)\n3. Renseignez les notes sur 20 puis validez.\n\nSi le formulaire est verrouillé, vous pouvez demander un déverrouillage temporaire de 24h à la direction.",
        actions: [{ label: "Accéder à la Saisie des Notes", href: "/grades/create" }]
    },
    {
        keywords: ['bulletin', 'imprimer', 'pv', 'délibération'],
        answer: "Pour générer les bulletins ou PV de délibération :\n- Allez dans **Exports & Listes**\n- Sélectionnez la classe et le type de document souhaité (Séquence ou Trimestre)\n- Cliquez sur Télécharger le PDF.",
        actions: [{ label: "Exports & Bulletins PDF", href: "/exports" }]
    },
    {
        keywords: ['créateur', 'concepteur', 'auteur', 'rayan', 'ngoula'],
        answer: "MOCAS et la plateforme mocasE ont été conçues et développées par **Rayan Ngoula**, ingénieur logiciel et architecte système camerounais passionné par la digitalisation et la modernisation de l'éducation scolaire.",
        actions: []
    },
    {
        keywords: ['whatsapp', 'sms', 'parent'],
        answer: "Le partage de bulletins par **WhatsApp** est entièrement gratuit et direct dans mocasE : cliquez sur le bouton vert WhatsApp présent sur la fiche ou le bulletin de l'élève.",
        actions: [{ label: "Liste des élèves", href: "/students" }]
    },
    {
        keywords: ['import', 'excel', 'csv'],
        answer: "Pour importer une liste d'élèves :\n- Allez dans **Élèves** → **Importer**\n- Téléchargez le modèle officiel Excel\n- Remplissez au minimum le NOM de chaque élève et déposez le fichier.",
        actions: [{ label: "Importer des élèves", href: "/students/import" }]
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
        answer: "Une difficulté momentanée de liaison avec le serveur est survenue. Vos données restent protégées. Vous pouvez réitérer votre demande dans quelques instants.",
        actions: []
    };
}

// ─── Rendu Markdown soigné et lisible ───────────────────────────────────────
function renderMarkdown(text) {
    if (!text) return '';
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/\*\*(.+?)\*\*/g, '<strong class="font-bold text-emerald-700 dark:text-emerald-400">$1</strong>')
        .replace(/\*(.+?)\*/g, '<em class="italic">$1</em>')
        .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-gray-200 dark:bg-white/10 text-emerald-800 dark:text-emerald-300 font-mono text-[11px]">$1</code>')
        .replace(/^[•\-\*]\s+(.+)$/gm, '<li class="ml-4 list-disc">$1</li>')
        .replace(/\n\n/g, '<br/><br/>')
        .replace(/\n/g, '<br/>');
}

// ─── Logo MOCAS ─────────────────────────────────────────────────────────────
function MocasLogo({ size = 20, className = '' }) {
    return (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" className={className}>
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
            <span className="text-[10px] font-black px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-500/40 uppercase tracking-wider">
                Avancé
            </span>
        );
    }
    if (mode === 'trial') {
        return (
            <span className="text-[10px] font-black px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300 border border-amber-300 dark:border-amber-500/40 uppercase tracking-wider">
                Essai Pro
            </span>
        );
    }
    return (
        <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-200 text-gray-700 dark:bg-slate-700/50 dark:text-slate-300 border border-gray-300 dark:border-slate-600 uppercase tracking-wider">
            Guide
        </span>
    );
}

// ─── Bulle de message (Contraste élevé pour thèmes clair & sombre) ───────────
function MessageBubble({ msg }) {
    const isUser = msg.role === 'user';

    return (
        <div className={`flex ${isUser ? 'justify-end' : 'justify-start'} mb-3`}>
            {!isUser && (
                <div className="w-8 h-8 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-700/50 flex items-center justify-center text-emerald-700 dark:text-emerald-400 shrink-0 mr-2 mt-0.5 shadow-sm">
                    <MocasLogo size={16} />
                </div>
            )}
            <div className={`max-w-[85%] ${
                isUser
                    ? 'bg-emerald-600 text-white rounded-2xl rounded-br-sm shadow-md'
                    : 'bg-white dark:bg-slate-800 text-gray-800 dark:text-slate-100 rounded-2xl rounded-bl-sm border border-gray-200 dark:border-slate-700/80 shadow-md'
            } px-4 py-3 text-xs leading-relaxed`}>
                {msg.error && (
                    <div className="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 mb-1.5 font-bold">
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span className="text-[10px] uppercase tracking-wider">Information</span>
                    </div>
                )}

                {isUser ? (
                    <p className="whitespace-pre-wrap font-medium">{msg.content}</p>
                ) : (
                    <div
                        className="space-y-1.5 prose-sm select-text"
                        dangerouslySetInnerHTML={{ __html: renderMarkdown(msg.content) }}
                    />
                )}

                {/* Boutons d'actions concrètes exécutables */}
                {msg.actions && msg.actions.length > 0 && (
                    <div className="flex flex-col gap-1.5 mt-3 pt-2.5 border-t border-gray-100 dark:border-slate-700">
                        <p className="text-[10px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-400">
                            Actions directes disponibles :
                        </p>
                        <div className="flex flex-wrap gap-1.5">
                            {msg.actions.map((act, i) => (
                                <Link
                                    key={i}
                                    href={act.href}
                                    className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition-all shadow-sm active:scale-95 cursor-pointer"
                                >
                                    <span>{act.label}</span>
                                    <svg className="w-3.5 h-3.5 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                {msg.usedTool && (
                    <div className="text-[10px] text-emerald-700 dark:text-emerald-400/90 mt-2 pt-1.5 border-t border-gray-100 dark:border-slate-700 flex items-center gap-1 font-medium">
                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Données vérifiées en temps réel sur l'établissement</span>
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
            <div className="w-8 h-8 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-700/50 flex items-center justify-center text-emerald-700 dark:text-emerald-400 shrink-0 mr-2 mt-0.5 shadow-sm">
                <MocasLogo size={16} />
            </div>
            <div className="bg-white dark:bg-slate-800 text-gray-800 dark:text-slate-100 rounded-2xl rounded-bl-sm px-4 py-3 border border-gray-200 dark:border-slate-700/80 shadow-md flex items-center gap-2">
                <span className="text-[11px] text-gray-500 dark:text-slate-400 font-semibold mr-1">MOCAS prépare sa réponse</span>
                {[0, 160, 320].map(delay => (
                    <span
                        key={delay}
                        className="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"
                        style={{ animationDelay: `${delay}ms` }}
                    />
                ))}
            </div>
        </div>
    );
}

// ─── Composant Principal MOCAS ───────────────────────────────────────────────
export default function MOCAS() {
    const pageProps = usePage().props;
    const auth = pageProps.auth;
    const mocas_access = pageProps.mocas_access;
    const mocas_unread_count = pageProps.mocas_unread_count ?? 0;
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
    const [showVoiceGuide, setShowVoiceGuide] = useState(false);

    const [isListening, setIsListening] = useState(false);
    const [isSpeaking, setIsSpeaking] = useState(false);
    const [isLoading, setIsLoading] = useState(false);
    const [inputValue, setInputValue] = useState('');
    const [messages, setMessages] = useState([]);
    const [sessionHistory, setSessionHistory] = useState([]);
    const [unreadCount, setUnreadCount] = useState(mocas_unread_count || 0);
    const [notifications, setNotifications] = useState([]);
    const [notifLoaded, setNotifLoaded] = useState(false);

    const chatEndRef = useRef(null);
    const recognitionRef = useRef(null);
    const inputRef = useRef(null);
    const abortControllerRef = useRef(null);
    const latestTranscriptRef = useRef('');
    const hasSentResultRef = useRef(false);
    const mediaStreamRef = useRef(null);
    const silenceTimerRef = useRef(null);

    // Initialisation sobre et chaleureuse du premier message
    useEffect(() => {
        const prenom = user?.name ? user.name.split(' ')[0] : '';
        const greeting = prenom ? `Bonjour ${prenom} !` : `Bonjour !`;

        setMessages([{
            id: 'welcome',
            role: 'model',
            content: `${greeting} Je suis **MOCAS**, votre assistante intégrée à la plateforme **SLAH MOCAS** conçue par **Rayan Ngoula**.\n\nPosez-moi votre question ou demandez-moi une action : saisie des notes, impression de bulletins, PV de délibération, discipline, ou toute question éducative et pratique.`,
            actions: [
                { label: "Saisie des notes", href: "/grades/create" },
                { label: "Bulletins & PV", href: "/exports" },
                { label: "Inscrire un élève", href: "/students/create" },
            ]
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
            cleanupMediaStream();
        }
        return () => {
            cleanupMediaStream();
            if (abortControllerRef.current) abortControllerRef.current.abort();
        };
    }, [isOpen]);

    // Charger les notifications à l'ouverture du panneau
    useEffect(() => {
        if (isOpen && !notifLoaded) {
            fetchNotifications();
        }
    }, [isOpen]);

    // ─── Synthèse Vocale ────────────────────────────────────────────────────
    const speakText = useCallback((rawText, force = false) => {
        if ((!force && isMuted) || typeof window === 'undefined' || !window.speechSynthesis) return;

        window.speechSynthesis.cancel();

        const clean = rawText
            .replace(/\*\*(.*?)\*\*/g, '$1')
            .replace(/\*(.*?)\*/g, '$1')
            .replace(/`([^`]+)`/g, '$1')
            .replace(/\[([^\]]+)\]\([^\)]+\)/g, '$1')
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

    function cleanupMediaStream() {
        if (mediaStreamRef.current) {
            try {
                mediaStreamRef.current.getTracks().forEach(t => t.stop());
            } catch {}
            mediaStreamRef.current = null;
        }
    }

    // ─── Soumission & Exécution de commande vocale ─────────────────────────
    const handleVoiceSubmit = (transcript) => {
        const clean = (transcript || '').trim();
        if (!clean) return;

        setInputValue('');
        latestTranscriptRef.current = '';

        // Commandes vocales spéciales : silence / activer la voix
        const lower = clean.toLowerCase();
        if (/^(?:silence|tais[\s-]toi|arrete|arrête|stop|coupe le son|coupe la voix)/i.test(lower)) {
            stopSpeaking();
            setIsMuted(true);
            addMessage({ role: 'user', content: clean });
            addMessage({
                role: 'model',
                content: "🔇 Entendu, je me tais et je coupe le son. Dites *« Active la voix »* pour me réentendre.",
                actions: [],
            });
            return;
        }

        if (/^(?:active le son|active la voix|parle|remets le son)/i.test(lower)) {
            setIsMuted(false);
            addMessage({ role: 'user', content: clean });
            const reply = "🔊 La synthèse vocale est activée ! Je lis désormais mes réponses à haute voix.";
            addMessage({ role: 'model', content: reply, actions: [] });
            speakText(reply, true);
            return;
        }

        // Exécution de l'action ou conversation (fromVoice = true force la lecture vocale de la réponse)
        sendMessage(clean, true);
    };

    // ─── Reconnaissance Vocale & Transcription en Direct ────────────────────
    function startListening() {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) {
            addMessage({
                role: 'model',
                content: "🎙️ La reconnaissance vocale n'est pas prise en charge par ce navigateur. Utilisez **Google Chrome** ou **Microsoft Edge** pour parler à MOCAS.",
                error: true,
            });
            return;
        }

        if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
            addMessage({
                role: 'model',
                content: "🔒 **Connexion sécurisée requise** : Le microphone est bloqué en HTTP. Accédez au site via https:// pour utiliser les commandes vocales.",
                error: true,
            });
            return;
        }

        // Arrêter toute session vocale antérieure
        stopSpeaking();
        cleanupMediaStream();
        if (silenceTimerRef.current) clearTimeout(silenceTimerRef.current);
        try { recognitionRef.current?.abort(); } catch {}

        latestTranscriptRef.current = '';
        hasSentResultRef.current = false;

        const rec = new SR();
        rec.lang            = 'fr-FR';
        rec.interimResults  = true;
        rec.continuous      = true; // Capture continue pour une dictée fluide sans coupure
        rec.maxAlternatives = 1;

        rec.onstart = () => {
            setIsListening(true);
            hasSentResultRef.current = false;
        };

        // Capture en continu avec transcription en temps réel
        rec.onresult = (e) => {
            let fullTranscript = '';
            for (let i = 0; i < e.results.length; ++i) {
                fullTranscript += e.results[i][0].transcript;
            }
            const current = fullTranscript.trim();
            if (current) {
                latestTranscriptRef.current = current;
                setInputValue(current);

                // Détection de fin de phrase : 2.5 secondes de silence déclenche l'envoi automatique
                if (silenceTimerRef.current) clearTimeout(silenceTimerRef.current);
                silenceTimerRef.current = setTimeout(() => {
                    if (latestTranscriptRef.current && !hasSentResultRef.current) {
                        stopListening();
                    }
                }, 2500);
            }
        };

        rec.onend = () => {
            if (silenceTimerRef.current) clearTimeout(silenceTimerRef.current);
            cleanupMediaStream();
            setIsListening(false);
            const toSend = (latestTranscriptRef.current || inputRef.current?.value || '').trim();
            if (!hasSentResultRef.current && toSend) {
                hasSentResultRef.current = true;
                handleVoiceSubmit(toSend);
            }
        };

        rec.onerror = (e) => {
            console.warn('SpeechRecognition error:', e.error);
            if (silenceTimerRef.current) clearTimeout(silenceTimerRef.current);
            cleanupMediaStream();
            setIsListening(false);

            // Si du texte a déjà été capté avant l'erreur, l'exécuter quand même
            const heard = (latestTranscriptRef.current || inputRef.current?.value || '').trim();
            if (heard && !hasSentResultRef.current) {
                hasSentResultRef.current = true;
                handleVoiceSubmit(heard);
                return;
            }

            if (e.error === 'no-speech') {
                addMessage({
                    role: 'model',
                    content: "🎙️ **Aucune voix détectée** : Votre microphone est actif mais aucun son n'a été perçu. Rapprochez-vous du micro ou vérifiez son volume, puis réessayez.",
                    error: true,
                });
                return;
            }

            if (e.error === 'aborted') {
                return;
            }

            hasSentResultRef.current = true;

            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') {
                const isEdge = navigator.userAgent.includes('Edg/');
                const isChrome = navigator.userAgent.includes('Chrome') && !isEdge;
                let micGuide = '';
                if (isEdge) {
                    micGuide = "**Dans Microsoft Edge** :\n1. Cliquez sur le cadenas 🔒 (ou l'icône de réglages) à gauche de l'adresse\n2. Réglez **Microphone** sur **Autoriser**\n3. Rechargez la page (**F5**).\n\n*Vérifiez aussi dans Windows : Paramètres → Confidentialité → Microphone → Activer.*";
                } else if (isChrome) {
                    micGuide = "**Dans Google Chrome** :\n1. Cliquez sur 🔒 à gauche de la barre d'adresse\n2. Réglez **Microphone** sur **Autoriser**\n3. Rechargez la page (**F5**).\n\n*Vérifiez aussi dans Windows : Paramètres → Confidentialité → Microphone → Activer.*";
                } else {
                    micGuide = "Cliquez sur 🔒 à gauche de l'URL → **Microphone** → **Autoriser** → rechargez (**F5**).";
                }
                addMessage({
                    role: 'model',
                    content: `🎙️ **Accès au microphone bloqué**\n\n${micGuide}`,
                    error: true,
                });
            } else if (e.error === 'audio-capture') {
                addMessage({
                    role: 'model',
                    content: "🎙️ **Microphone introuvable** : Aucun micro détecté sur cet appareil. Branchez un micro ou un kit mains-libres.",
                    error: true,
                });
            } else if (e.error === 'network') {
                addMessage({
                    role: 'model',
                    content: "⚠️ **Erreur réseau vocale** : La reconnaissance vocale nécessite un accès Internet actif pour contacter le service vocal.",
                    error: true,
                });
            }
        };

        recognitionRef.current = rec;
        try {
            rec.start();
        } catch (err) {
            console.error('Erreur démarrage reconnaissance:', err);
            cleanupMediaStream();
            setIsListening(false);
            addMessage({
                role: 'model',
                content: "🎙️ Impossible d'activer le microphone. Rechargez la page (**F5**) et réessayez.",
                error: true,
            });
        }
    }

    function stopListening() {
        if (silenceTimerRef.current) clearTimeout(silenceTimerRef.current);
        setIsListening(false);
        const toSend = (latestTranscriptRef.current || inputRef.current?.value || inputValue || '').trim();
        try { recognitionRef.current?.stop(); } catch {}
        cleanupMediaStream();
        if (toSend && !hasSentResultRef.current) {
            hasSentResultRef.current = true;
            handleVoiceSubmit(toSend);
        }
    }


    // --- Chargement des notifications proactives ---
    const fetchNotifications = async () => {
        try {
            const res = await fetch('/api/mocas/notifications', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            setNotifications(data.notifications || []);
            setUnreadCount(data.unread_count || 0);
            setNotifLoaded(true);
        } catch {
            // Ne jamais bloquer le chat pour une erreur de notification
        }
    };

    const markAllNotifRead = async () => {
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            await fetch('/api/mocas/notifications/read-all', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                credentials: 'same-origin',
            });
            setNotifications([]);
            setUnreadCount(0);
        } catch {}
    };
    function addMessage(msg) {
        const full = { id: `mocas-${Date.now()}-${Math.random().toString(36).substr(2, 6)}`, ...msg };
        setMessages(prev => [...prev, full]);
        return full;
    }

    // ─── Envoi du message (Appel direct au serveur) ─────────────────────────
    async function sendMessage(text = null, fromVoice = false) {
        const query = (text ?? inputValue).trim();
        if (!query || isLoading) return;

        setInputValue('');
        setShowVoiceGuide(false);
        addMessage({ role: 'user', content: query });
        setIsLoading(true);

        try {
            abortControllerRef.current = new AbortController();

            // Récupération token CSRF
            const metaToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/mocas/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    ...(metaToken ? { 'X-CSRF-TOKEN': metaToken } : {}),
                    'X-Requested-With': 'XMLHttpRequest',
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
                        content: "Plusieurs requêtes ont été envoyées rapidement. Patientez quelques secondes avant de renvoyer votre message.",
                        error: true,
                    });
                    setIsLoading(false);
                    return;
                }
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            const replyText = data.text || "Je n'ai pas pu générer de réponse. Reformulez votre demande.";

            addMessage({
                role: 'model',
                content: replyText,
                usedTool: data.used_tool || false,
                actions: data.actions || [],
                error: data.error || false,
            });

            // Mise à jour de l'historique conversationnel
            const assistantHistoryEntry = { role: 'assistant', content: replyText };
            setSessionHistory(prev => [
                ...prev,
                { role: 'user', content: query },
                assistantHistoryEntry,
            ].slice(-10));

            if ((!isMuted || fromVoice) && !data.error && replyText) {
                speakText(replyText, fromVoice);
            }

        } catch (err) {
            if (err.name === 'AbortError') return;

            // Filet de sécurité en cas de panne réseau avérée
            const emergency = findEmergencyAnswer(query);
            addMessage({
                role: 'model',
                content: emergency.answer,
                actions: emergency.actions || [],
                error: true,
            });
            if ((!isMuted || fromVoice) && emergency.answer) {
                speakText(emergency.answer, fromVoice);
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

    // Suggestions d'actions concrètes exécutables directement par MOCAS
    const suggestions = [
        "Inscris un nouvel élève en classe de 3ème A",
        "Mets 15/20 à un élève en Mathématiques",
        "Crée la classe de Terminale C",
        "Enregistre 2 heures d'absence pour un élève",
        "Donne-moi la liste des enseignants de l'école",
        "Déverrouille la saisie pour la séquence 1",
    ];

    if (!isEnabled && !isOpen) {
        return (
            <button
                onClick={() => setIsEnabled(true)}
                className="fixed bottom-24 sm:bottom-8 right-0 z-50 flex items-center gap-1.5 pl-3 pr-2 py-1.5 rounded-l-2xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white shadow-xl backdrop-blur-md transition-all duration-300 hover:translate-x-0 translate-x-1 cursor-pointer group border-y border-l border-white/20"
                title="Démasquer MOCAS"
            >
                <MocasLogo size={15} className="text-white group-hover:rotate-12 transition-transform" />
                <span className="text-[10px] font-black uppercase tracking-wider">MOCAS</span>
            </button>
        );
    }

    return (
        <>
            {/* ─── Bouton Flottant Déclencheur — rouge si alertes, vert sinon ─── */}
            {isEnabled && !isOpen && (
                <div className="fixed bottom-20 sm:bottom-6 right-4 sm:right-6 z-50 group flex items-center">
                    <div className="relative">
                        {/* Halo : rouge si alertes, vert sinon */}
                        <span
                            className="absolute -inset-1.5 rounded-full opacity-70 blur-sm group-hover:opacity-100 duration-1000"
                            style={{
                                background: unreadCount > 0
                                    ? 'radial-gradient(circle, #ef4444, #dc2626)'
                                    : 'linear-gradient(to right, #10b981, #14b8a6)',
                                animation: unreadCount > 0 ? 'mocas-alert-pulse 1.2s ease-in-out infinite' : 'pulse 2s cubic-bezier(0.4,0,0.6,1) infinite',
                            }}
                        />
                        <span className="absolute -inset-2 rounded-full border opacity-30 animate-ping pointer-events-none"
                            style={{ borderColor: unreadCount > 0 ? '#ef4444' : '#34d399' }}
                        />

                        {/* Sphère principale */}
                        <button
                            onClick={() => setIsOpen(true)}
                            className="relative w-12 h-12 sm:w-13 sm:h-13 rounded-full text-white border-2 border-white/50 flex items-center justify-center transition-all duration-300 hover:scale-110 active:scale-95 cursor-pointer shadow-xl"
                            style={{
                                background: unreadCount > 0
                                    ? 'linear-gradient(135deg, #ef4444, #dc2626, #b91c1c)'
                                    : 'linear-gradient(135deg, #10b981, #0d9488, #065f46)',
                                boxShadow: unreadCount > 0
                                    ? '0 10px 25px -5px rgba(239,68,68,0.5)'
                                    : '0 10px 25px -5px rgba(5,150,105,0.4)',
                            }}
                            aria-label={unreadCount > 0 ? `${unreadCount} alerte(s) MOCAS en attente` : 'Ouvrir MOCAS'}
                            title={unreadCount > 0 ? `${unreadCount} note(s) manquante(s) — Cliquez pour voir` : 'Ouvrir MOCAS — Assistante IA'}
                        >
                            <MocasLogo size={22} className="text-white drop-shadow" />
                            {/* Badge rouge avec le nombre d'alertes */}
                            {unreadCount > 0 ? (
                                <span className="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 bg-white text-red-600 text-[9px] font-black rounded-full flex items-center justify-center shadow border border-red-200">
                                    {unreadCount > 9 ? '9+' : unreadCount}
                                </span>
                            ) : (
                                <span className="absolute -top-0.5 -right-0.5 flex h-3 w-3">
                                    <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-300 opacity-75" />
                                    <span className="relative inline-flex rounded-full h-3 w-3 bg-white shadow-sm" />
                                </span>
                            )}
                        </button>
                    </div>

                    {/* Bouton pour masquer MOCAS (apparaît au survol) */}
                    <button
                        onClick={(e) => { e.stopPropagation(); setIsEnabled(false); }}
                        className="ml-2 w-6 h-6 rounded-full bg-slate-900/80 hover:bg-slate-900 text-slate-400 hover:text-white border border-white/20 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity shadow-md cursor-pointer shrink-0"
                        title="Masquer MOCAS"
                    >
                        <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            )}

            {/* ─── Fenêtre de Dialogue MOCAS (Lisibilité Parfaite) ─── */}
            {isEnabled && isOpen && (
                <div className="fixed bottom-20 sm:bottom-6 right-2 sm:right-6 w-[96vw] sm:w-[440px] h-[600px] max-h-[85vh] bg-white dark:bg-slate-900 text-gray-900 dark:text-slate-100 border border-gray-300 dark:border-slate-700 rounded-3xl shadow-2xl flex flex-col z-50 overflow-hidden animate-in fade-in slide-in-from-bottom-3 duration-200">
                    
                    {/* Header Solid & Visible */}
                    <div className="flex items-center justify-between p-4 border-b border-gray-200 dark:border-slate-800 bg-slate-900 text-white shrink-0">
                        <div className="flex items-center gap-3">
                            <div className="w-10 h-10 rounded-2xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-400 shadow-inner">
                                <MocasLogo size={20} />
                            </div>
                            <div>
                                <h3 className="text-sm font-black text-white flex items-center gap-2">
                                    MOCAS
                                    <StatusBadge mode={access.mode} />
                                </h3>
                                <p className="text-[11px] text-slate-300 font-medium">
                                    Assistante Métier & Pédagogique
                                </p>
                            </div>
                        </div>

                                                <div className="flex items-center gap-1.5">
                            {user?.role === 'super_admin' && (
                                <Link
                                    href={route('superadmin.mocas.brain')}
                                    className="p-1.5 sm:p-2 rounded-xl bg-violet-600/50 hover:bg-violet-600 text-white transition-colors flex items-center gap-1 text-[11px] font-black border border-violet-400/30"
                                    title="Studio d'Entraînement & Cerveau de MOCAS"
                                >
                                    <span>🧠</span>
                                    <span className="hidden sm:inline">Cerveau IA</span>
                                </Link>
                            )}
                            {/* Bouton Guide Vocal */}
                            <button
                                onClick={() => setShowVoiceGuide(v => !v)}
                                className={`p-2 rounded-xl transition-colors cursor-pointer flex items-center gap-1 text-[11px] font-bold ${
                                    showVoiceGuide
                                        ? 'bg-emerald-500 text-white shadow-md'
                                        : 'bg-white/10 text-slate-200 hover:bg-white/20'
                                }`}
                                title={showVoiceGuide ? "Fermer le guide vocal" : "Guide des commandes vocales"}
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                                </svg>
                                <span className="hidden sm:inline">Vocal</span>
                            </button>

                            {/* Bouton Muet / Voix */}
                            <button
                                onClick={() => {
                                    if (!isMuted && isSpeaking) stopSpeaking();
                                    setIsMuted(m => !m);
                                }}
                                className={`p-2 rounded-xl transition-colors cursor-pointer ${
                                    isMuted ? 'bg-rose-500/20 text-rose-300 border border-rose-400/40' : 'bg-white/10 text-slate-200 hover:bg-white/20'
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
                                className="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white transition-colors cursor-pointer"
                                title="Réduire"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {/* Volet Guide des Commandes Vocales */}
                    {showVoiceGuide && (
                        <div className="p-4 bg-slate-900/95 text-white border-b border-slate-800 shrink-0 max-h-[300px] overflow-y-auto space-y-3 animate-in fade-in slide-in-from-top-2 duration-150" style={{ scrollbarWidth: 'thin' }}>
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                    <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
                                    <h4 className="text-xs font-black uppercase tracking-wider text-emerald-400">
                                        Commandes Vocales MOCAS
                                    </h4>
                                </div>
                                <button
                                    onClick={() => setShowVoiceGuide(false)}
                                    className="text-[10px] text-slate-400 hover:text-white underline cursor-pointer"
                                >
                                    Fermer
                                </button>
                            </div>
                            <p className="text-[11px] text-slate-300 leading-relaxed">
                                Cliquez sur le microphone en bas ou dites <span className="text-emerald-300 font-semibold">« Mocas, ... »</span>. Vous pouvez aussi cliquer sur l'un des exemples ci-dessous :
                            </p>
                            <div className="space-y-2 text-[11px]">
                                <div>
                                    <p className="font-bold text-slate-200 mb-1">🏫 Classes :</p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {['Mocas, crée la classe de 6ème A', 'Mocas, crée la classe de Terminale C', 'Donne-moi la liste des classes'].map(cmd => (
                                            <button
                                                key={cmd}
                                                onClick={() => sendMessage(cmd, true)}
                                                className="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-emerald-600 text-slate-200 hover:text-white transition-all text-[11px] cursor-pointer text-left"
                                            >
                                                « {cmd} »
                                            </button>
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <p className="font-bold text-slate-200 mb-1">👨‍🎓 Élèves :</p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {['Mocas, inscris Paul Ondoa en 3ème', 'Combien d\'élèves avons-nous ?'].map(cmd => (
                                            <button
                                                key={cmd}
                                                onClick={() => sendMessage(cmd, true)}
                                                className="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-emerald-600 text-slate-200 hover:text-white transition-all text-[11px] cursor-pointer text-left"
                                            >
                                                « {cmd} »
                                            </button>
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <p className="font-bold text-slate-200 mb-1">📝 Notes & Séquences :</p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {['Enregistre la note 15 en Maths pour Paul', 'Déverrouille la saisie pour la séquence 1', 'Verrouille la saisie de la séquence 2'].map(cmd => (
                                            <button
                                                key={cmd}
                                                onClick={() => sendMessage(cmd, true)}
                                                className="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-emerald-600 text-slate-200 hover:text-white transition-all text-[11px] cursor-pointer text-left"
                                            >
                                                « {cmd} »
                                            </button>
                                        ))}
                                    </div>
                                </div>
                                <div>
                                    <p className="font-bold text-slate-200 mb-1">🔇 Audio & Silence :</p>
                                    <div className="flex flex-wrap gap-1.5">
                                        {['Silence', 'Active la voix'].map(cmd => (
                                            <button
                                                key={cmd}
                                                onClick={() => sendMessage(cmd, true)}
                                                className="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-rose-600 text-slate-200 hover:text-white transition-all text-[11px] cursor-pointer text-left"
                                            >
                                                « {cmd} »
                                            </button>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Zone de discussion Fond contrasté */}
                    <div className="flex-1 overflow-y-auto px-4 py-4 space-y-1 text-xs bg-slate-50 dark:bg-slate-950/70" style={{ scrollbarWidth: 'thin' }}>

                        {/* Panneau notifications proactives */}
                        {notifications.length > 0 && (
                            <div className="mb-3 rounded-2xl overflow-hidden border border-red-200 dark:border-red-900/40 shadow-sm">
                                <div className="flex items-center justify-between px-3 py-2 bg-red-50 dark:bg-red-950/30">
                                    <span className="text-[10px] font-black text-red-600 dark:text-red-400 uppercase tracking-wider flex items-center gap-1.5">
                                        <span className="w-2 h-2 rounded-full bg-red-500 animate-pulse inline-block" />
                                        {notifications.length} alerte{notifications.length > 1 ? 's' : ''} en attente
                                    </span>
                                    <button
                                        onClick={markAllNotifRead}
                                        className="text-[10px] text-red-500 dark:text-red-400 underline hover:no-underline cursor-pointer"
                                        aria-label="Marquer toutes les alertes comme lues"
                                    >
                                        Tout marquer lu
                                    </button>
                                </div>
                                {notifications.map((n) => (
                                    <div key={n.id} className="px-3 py-2.5 bg-white dark:bg-slate-800/80 border-t border-red-100 dark:border-red-900/20 text-[11px] text-gray-700 dark:text-gray-300 leading-relaxed">
                                        <div
                                            className="mb-1.5"
                                            dangerouslySetInnerHTML={{ __html: renderMarkdown(n.message) }}
                                        />
                                        <a
                                            href="/grades/create"
                                            className="inline-flex items-center gap-1 text-[10px] font-black underline"
                                            style={{ color: 'var(--primary-color)' }}
                                        >
                                            Accéder à la saisie →
                                        </a>
                                    </div>
                                ))}
                            </div>
                        )}

                        {messages.map(msg => (
                            <MessageBubble key={msg.id} msg={msg} />
                        ))}

                        {/* Suggestions initiales */}
                        {messages.length <= 2 && (
                            <div className="pt-2 pb-1">
                                <p className="text-[10px] text-gray-500 dark:text-slate-400 uppercase tracking-wider font-bold mb-2">
                                    Suggestions d'actions rapides :
                                </p>
                                <div className="flex flex-col gap-1.5">
                                    {suggestions.map((sug, i) => (
                                        <button
                                            key={i}
                                            onClick={() => sendMessage(sug)}
                                            className="text-left px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-800 text-gray-800 dark:text-slate-200 hover:text-emerald-700 dark:hover:text-emerald-300 text-xs transition-all border border-gray-200 dark:border-slate-700 flex items-center justify-between group shadow-sm hover:shadow cursor-pointer"
                                        >
                                            <span className="font-medium">{sug}</span>
                                            <svg className="w-3.5 h-3.5 text-gray-400 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

                    {/* Statut Vocal & Transcription en direct */}
                    {isListening && (
                        <div className="mx-4 mb-2 p-3 rounded-2xl bg-gradient-to-r from-rose-50 to-amber-50 dark:from-rose-950/50 dark:to-amber-950/30 border border-rose-300 dark:border-rose-700 text-xs shadow-md">
                            <div className="flex items-center justify-between mb-1.5">
                                <span className="flex items-center gap-2 font-black text-rose-700 dark:text-rose-300 text-[11px]">
                                    <span className="relative flex h-2.5 w-2.5">
                                        <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                        <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
                                    </span>
                                    Transcription vocale en direct
                                </span>
                                <button
                                    type="button"
                                    onClick={stopListening}
                                    className="px-2.5 py-1 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all shadow-sm flex items-center gap-1"
                                >
                                    <span>Envoyer</span>
                                    <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            </div>
                            <p className="italic text-gray-800 dark:text-gray-100 text-xs min-h-[22px] bg-white/80 dark:bg-black/40 rounded-xl px-3 py-1.5 border border-rose-200 dark:border-rose-900/50 leading-relaxed font-medium">
                                {latestTranscriptRef.current || inputValue || "Parlez distinctement à votre micro, vos paroles s'affichent ici..."}
                            </p>
                        </div>
                    )}
                    {isSpeaking && !isListening && (
                        <div className="mx-4 mb-2 px-3 py-1.5 rounded-xl border border-emerald-300 dark:border-emerald-700 bg-emerald-100 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 text-[11px] font-semibold flex items-center justify-between">
                            <span className="flex items-center gap-1.5">
                                <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                                MOCAS lit la réponse à haute voix...
                            </span>
                            <button onClick={stopSpeaking} className="font-bold underline hover:text-emerald-950 dark:hover:text-white cursor-pointer ml-2">
                                Arrêter
                            </button>
                        </div>
                    )}

                    {/* Zone de saisie Solide */}
                    <div className="p-3 bg-white dark:bg-slate-900 border-t border-gray-200 dark:border-slate-800 shrink-0">
                        <form onSubmit={(e) => { e.preventDefault(); sendMessage(); }} className="flex items-end gap-2">
                            <textarea
                                ref={inputRef}
                                value={inputValue}
                                onChange={(e) => setInputValue(e.target.value)}
                                onKeyDown={handleKeyDown}
                                placeholder={isLoading ? "MOCAS traite votre demande..." : "Tapez votre message ou demandez une action..."}
                                disabled={isLoading}
                                rows={1}
                                className="flex-1 bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 rounded-2xl px-4 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 resize-none disabled:opacity-60 max-h-24 min-h-[42px]"
                            />

                            {/* Micro */}
                            <button
                                type="button"
                                onClick={isListening ? stopListening : startListening}
                                className={`p-2.5 rounded-2xl transition-all cursor-pointer shrink-0 ${
                                    isListening
                                        ? 'bg-rose-600 text-white animate-pulse shadow-lg shadow-rose-600/40 ring-4 ring-rose-400/30'
                                        : 'bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 text-gray-700 dark:text-slate-300 border border-gray-300 dark:border-slate-700'
                                }`}
                                title={isListening ? "Arrêter l'écoute" : "Parler à voix haute (Commandes Vocales)"}
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                                </svg>
                            </button>

                            {/* Bouton Envoyer */}
                            <button
                                type="submit"
                                disabled={!inputValue.trim() || isLoading}
                                className="p-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-40 text-white transition-all cursor-pointer shrink-0 active:scale-95 shadow-md shadow-emerald-700/20"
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
