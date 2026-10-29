import React, { useState, useEffect, useRef } from 'react';
import { Link, router } from '@inertiajs/react';

// Base de connaissances native de mocasE
const KNOWLEDGE_BASE = [
    {
        keywords: ['bonjour', 'salut', 'bonsoir', 'qui es-tu', 'qui est tu', 'présente', 'presente', 'aide', 'guide', 'que sais-tu faire'],
        title: "Assistant Guide mocasE",
        answer: "Bonjour ! Je suis votre guide natif mocasE. Je suis conçu pour vous accompagner dans toutes les opérations de votre établissement : saisie des notes, impression des bulletins et PV de délibération, envoi WhatsApp gratuit aux parents, import Excel des élèves, ou gestion des plannings. Vous pouvez m'écrire ou me parler directement avec votre voix !",
        quickActions: [
            { label: "Saisir des notes", href: "/grades/create" },
            { label: "Importer des élèves", href: "/students/import" },
            { label: "PV de Délibération", href: "/exports" },
        ]
    },
    {
        keywords: ['note', 'saisie', 'enregistrer note', 'remplir note', 'mettre note', 'enseignant note'],
        title: "Saisie des Notes",
        answer: "Pour enregistrer les notes d'une classe :\n1. Rendez-vous dans le menu « Saisie des Notes ».\n2. Sélectionnez votre classe, la matière et la séquence en cours (1 à 6).\n3. Renseignez les notes sur 20 pour chaque élève.\n4. Cliquez sur « Enregistrer les notes ». Si la date limite est dépassée, la saisie sera verrouillée à moins d'un déverrouillage de 24h accordé par le Proviseur ou le Censeur.",
        quickActions: [
            { label: "Aller à la saisie", href: "/grades/create" },
            { label: "Dates limites", href: "/proviseur/deadlines" }
        ]
    },
    {
        keywords: ['verrouill', 'bloqu', 'date limite', 'retard note', 'deverrouill', 'déverrouill', 'deadline'],
        title: "Verrouillage et Déverrouillage des Notes",
        answer: "Chaque séquence possède une date limite de saisie fixée par l'administration dans « Dates Limites ».\n- Lorsque la date expire, les notes passent en lecture seule pour les enseignants.\n- Le Proviseur ou le Censeur peut accorder un déverrouillage exceptionnel de 24 heures pour une classe et une matière précises via le bouton « Déverrouiller 24h ».",
        quickActions: [
            { label: "Gérer les dates limites", href: "/proviseur/deadlines" }
        ]
    },
    {
        keywords: ['bulletin', 'imprimer bulletin', 'bulletins', 'trimestre', 'trimestriel', 'sequentiel', 'générer bulletin'],
        title: "Impression des Bulletins de Notes",
        answer: "mocasE génère des bulletins officiels au format A4 conformes aux normes ministérielles camerounaises (APC, coefficients, moyennes pondérées, classements et appréciations).\n- Pour un élève : ouvrez la fiche de l'élève et cliquez sur « Bulletin Séquentiel » ou « Bulletin Trimestriel ».\n- Pour toute une classe d'un coup : rendez-vous dans « Exports & Listes » et générez le carnet complet en PDF prêt à imprimer.",
        quickActions: [
            { label: "Exports & Bulletins", href: "/exports" },
            { label: "Liste des élèves", href: "/students" }
        ]
    },
    {
        keywords: ['pv', 'deliberation', 'délibération', 'procès verbal', 'proces verbal', 'conseil de classe'],
        title: "Procès-Verbal (PV) de Délibération",
        answer: "Le PV de Délibération synthétise l'ensemble des résultats de la classe sur une matrice complète (élèves x matières avec coefficients, total des points, moyenne générale, rang et mention APC).\n- Rendez-vous dans « Exports & Listes ».\n- Dans la section « Procès-Verbal de Délibération (PV) », choisissez la classe, le type (Séquence ou Trimestre), et cliquez sur « Télécharger le PV (PDF) ».",
        quickActions: [
            { label: "Générer le PV", href: "/exports" }
        ]
    },
    {
        keywords: ['whatsapp', 'sms', 'message parent', 'envoyer bulletin', 'gratuit', 'partager'],
        title: "Partage WhatsApp 100% Gratuit aux Parents",
        answer: "Oui, le partage WhatsApp dans mocasE est totalement gratuit et sans aucun abonnement payant !\n- Sur la fiche ou le bulletin d'un élève, cliquez sur le bouton vert « Partager WhatsApp ».\n- Un lien direct WhatsApp (wa.me) s'ouvre avec le message pré-rempli et le lien officiel du bulletin sécurisé pour le parent.",
        quickActions: [
            { label: "Voir la liste des élèves", href: "/students" }
        ]
    },
    {
        keywords: ['excel', 'csv', 'import', 'importer', 'masse', 'fichier', 'inscrire'],
        title: "Importation en Masse d'Élèves (Excel / CSV)",
        answer: "Vous pouvez inscrire des centaines d'élèves en quelques secondes :\n1. Allez dans « Élèves » puis cliquez sur « Importer ».\n2. Téléchargez le modèle officiel Excel (.xlsx).\n3. Remplissez au minimum le NOM de chaque élève (les informations manquantes comme le matricule, la section ou la date de naissance recevront automatiquement des valeurs par défaut).\n4. Déposez votre fichier pour lancer l'importation.",
        quickActions: [
            { label: "Importer des élèves", href: "/students/import" },
            { label: "Télécharger le modèle", href: "/students/import/template" }
        ]
    },
    {
        keywords: ['multi', 'etablissement', 'deux etablissement', 'plusieurs ecole', 'changer lycee', 'autre ecole', 'meme email', 'compte'],
        title: "Enseignants Multi-Établissements",
        answer: "Un enseignant ou un membre du personnel peut utiliser la même adresse email dans plusieurs établissements sans conflit !\n- À la connexion, si votre email est présent dans plusieurs écoles, mocasE vous invite à choisir votre établissement.\n- Une fois connecté, vous pouvez aussi basculer instantanément d'un établissement à un autre en un clic depuis votre espace.",
        quickActions: [
            { label: "Mon profil", href: "/profile" }
        ]
    },
    {
        keywords: ['discipline', 'absence', 'retard', 'blame', 'exclusion', 'avertissement'],
        title: "Gestion de la Discipline",
        answer: "Dans le menu « Discipline », vous pouvez consigner pour chaque élève ses heures d'absence, ses retards, ses avertissements, blâmes et jours d'exclusion temporaire. Ces mentions sont automatiquement reportées et calculées sur le bulletin de la séquence correspondante.",
        quickActions: [
            { label: "Discipline", href: "/discipline" }
        ]
    },
    {
        keywords: ['cloture', 'fin d\'annee', 'annee suivante', 'redoublant', 'passage', 'promouvoir'],
        title: "Clôture d'Année Académique",
        answer: "En fin d'année, le Proviseur peut utiliser le module « Clôture d'Année » pour acter le passage des élèves vers la classe supérieure ou marquer les redoublants, puis archiver l'année écoulée et initialiser la nouvelle année scolaire.",
        quickActions: [
            { label: "Clôture annuelle", href: "/proviseur/year-closure" }
        ]
    },
    {
        keywords: ['emploi du temps', 'horaire', 'planning', 'cours', 'salle'],
        title: "Emplois du Temps",
        answer: "Le module « Emplois du Temps » permet de planifier les cours par classe et par enseignant, de vérifier les disponibilités des salles et d'éviter les conflits d'horaires.",
        quickActions: [
            { label: "Voir les emplois du temps", href: "/proviseur/timetables" }
        ]
    },
    {
        keywords: ['carte', 'badge', 'identite', 'secretariat', 'liste', 'export'],
        title: "Cartes Scolaires et Listes Nominatives",
        answer: "Dans « Exports & Listes », vous pouvez générer en un clic les cartes d'identité scolaires avec photo et QR-code, exporter la liste des élèves au format CSV pour Excel, ou imprimer les feuilles d'appel quotidiennes.",
        quickActions: [
            { label: "Exports & Cartes", href: "/exports" }
        ]
    }
];

export default function AIAssistant() {
    // État d'activation globale de l'IA (persistant dans le navigateur)
    const [isEnabled, setIsEnabled] = useState(() => {
        const saved = localStorage.getItem('mocase_ai_enabled');
        return saved !== null ? saved === 'true' : true;
    });

    const [isOpen, setIsOpen] = useState(false);
    const [isSpeaking, setIsSpeaking] = useState(false);
    const [isListening, setIsListening] = useState(false);
    const [isMuted, setIsMuted] = useState(() => {
        const saved = localStorage.getItem('mocase_ai_muted');
        return saved === 'true';
    });

    const [messages, setMessages] = useState([
        {
            id: 1,
            sender: 'ai',
            text: "Bonjour ! Je suis l'assistant vocal et textuel de mocasE. Comment puis-je vous guider aujourd'hui ?",
            quickActions: [
                { label: "Saisie des notes", href: "/grades/create" },
                { label: "Bulletins & PV", href: "/exports" },
                { label: "Import Excel", href: "/students/import" },
            ]
        }
    ]);
    const [inputQuery, setInputQuery] = useState('');
    const chatEndRef = useRef(null);
    const recognitionRef = useRef(null);

    // Sauvegarde des préférences
    useEffect(() => {
        localStorage.setItem('mocase_ai_enabled', isEnabled ? 'true' : 'false');
    }, [isEnabled]);

    useEffect(() => {
        localStorage.setItem('mocase_ai_muted', isMuted ? 'true' : 'false');
    }, [isMuted]);

    // Scroll automatique
    useEffect(() => {
        if (isOpen) {
            chatEndRef.current?.scrollIntoView({ behavior: 'smooth' });
        }
    }, [messages, isOpen]);

    // Arrêt de la voix si le composant est fermé ou désactivé
    useEffect(() => {
        if (!isOpen || !isEnabled) {
            stopSpeaking();
            stopListening();
        }
    }, [isOpen, isEnabled]);

    // Synthèse vocale posée et calme en français
    const speakText = (text) => {
        if (isMuted || !('speechSynthesis' in window)) return;

        window.speechSynthesis.cancel();

        // Nettoyer les puces et balises
        const cleanText = text
            .replace(/[•\-\*]/g, '')
            .replace(/\n+/g, '. ')
            .replace(/https?:\/\/\S+/g, 'le lien');

        const utterance = new SpeechSynthesisUtterance(cleanText);
        utterance.lang = 'fr-FR';
        utterance.rate = 0.95; // Débit posé et naturel
        utterance.pitch = 1.0; // Ton neutre et calme

        // Trouver une voix française si disponible
        const voices = window.speechSynthesis.getVoices();
        const frenchVoice = voices.find(v => v.lang.startsWith('fr') && !v.name.includes('Google') && v.localService)
            || voices.find(v => v.lang.startsWith('fr'));
        if (frenchVoice) {
            utterance.voice = frenchVoice;
        }

        utterance.onstart = () => setIsSpeaking(true);
        utterance.onend = () => setIsSpeaking(false);
        utterance.onerror = () => setIsSpeaking(false);

        window.speechSynthesis.speak(utterance);
    };

    const stopSpeaking = () => {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            setIsSpeaking(false);
        }
    };

    // Reconnaissance vocale (Web Speech Recognition)
    const startListening = () => {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            alert("La reconnaissance vocale n'est pas supportée par votre navigateur. Vous pouvez saisir votre question au clavier.");
            return;
        }

        stopSpeaking();

        try {
            const recognition = new SpeechRecognition();
            recognition.lang = 'fr-FR';
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            recognition.onstart = () => {
                setIsListening(true);
            };

            recognition.onresult = (event) => {
                const transcript = event.results[0][0].transcript;
                setIsListening(false);
                handleSendMessage(transcript);
            };

            recognition.onerror = () => {
                setIsListening(false);
            };

            recognition.onend = () => {
                setIsListening(false);
            };

            recognitionRef.current = recognition;
            recognition.start();
        } catch (e) {
            setIsListening(false);
        }
    };

    const stopListening = () => {
        if (recognitionRef.current) {
            try {
                recognitionRef.current.stop();
            } catch (e) {}
            setIsListening(false);
        }
    };

    // Algorithme de correspondance intelligente par mots-clés
    const findBestAnswer = (query) => {
        const normalized = query.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");

        let bestMatch = null;
        let highestScore = 0;

        for (const item of KNOWLEDGE_BASE) {
            let score = 0;
            for (const keyword of item.keywords) {
                const normKeyword = keyword.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
                if (normalized.includes(normKeyword)) {
                    score += normKeyword.length;
                }
            }
            if (score > highestScore) {
                highestScore = score;
                bestMatch = item;
            }
        }

        if (bestMatch && highestScore > 0) {
            return bestMatch;
        }

        // Réponse par défaut élégante
        return {
            title: "Recherche mocasE",
            answer: `Je n'ai pas trouvé de procédure exacte correspondant à votre question. Vous pouvez me poser des questions sur : la saisie des notes, l'impression des bulletins, les PV de délibération, l'importation Excel d'élèves, les dates limites ou le partage WhatsApp gratuit.`,
            quickActions: [
                { label: "Saisie des notes", href: "/grades/create" },
                { label: "Exports & Listes", href: "/exports" },
                { label: "Importer des élèves", href: "/students/import" },
            ]
        };
    };

    const handleSendMessage = (textToSend = null) => {
        const query = (textToSend !== null ? textToSend : inputQuery).trim();
        if (!query) return;

        // Ajouter message utilisateur
        const userMsg = {
            id: Date.now(),
            sender: 'user',
            text: query,
        };

        const result = findBestAnswer(query);

        const aiMsg = {
            id: Date.now() + 1,
            sender: 'ai',
            title: result.title,
            text: result.answer,
            quickActions: result.quickActions || [],
        };

        setMessages((prev) => [...prev, userMsg, aiMsg]);
        setInputQuery('');

        // Lire la réponse avec la voix calme si non muet
        if (!isMuted) {
            speakText(result.answer);
        }
    };

    return (
        <>
            {/* Widget Déclencheur Flottant (en bas à droite) */}
            <div className="fixed bottom-20 sm:bottom-6 right-4 sm:right-6 z-50 flex items-center gap-2">
                {isEnabled ? (
                    <div className="relative group">
                        <button
                            onClick={() => setIsOpen(!isOpen)}
                            className="relative flex items-center gap-2.5 px-4 py-3 rounded-full bg-slate-900/90 hover:bg-slate-900 text-white shadow-2xl border border-emerald-500/40 backdrop-blur-md transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer"
                            aria-label="Assistant IA mocasE"
                        >
                            {/* Halo animé */}
                            <span className="relative flex h-3 w-3">
                                <span className={`animate-ping absolute inline-flex h-full w-full rounded-full ${isSpeaking ? 'bg-amber-400 opacity-75' : isListening ? 'bg-rose-400 opacity-75' : 'bg-emerald-400 opacity-75'}`} />
                                <span className={`relative inline-flex rounded-full h-3 w-3 ${isSpeaking ? 'bg-amber-500' : isListening ? 'bg-rose-500' : 'bg-emerald-500'}`} />
                            </span>

                            <div className="flex items-center gap-2">
                                <svg className="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span className="text-xs font-black tracking-wider uppercase hidden sm:inline">
                                    {isListening ? "Écoute..." : isSpeaking ? "Parle..." : "Guide IA"}
                                </span>
                            </div>
                        </button>
                    </div>
                ) : null}

                {/* Bouton activation / désactivation discret */}
                <button
                    onClick={() => {
                        const next = !isEnabled;
                        setIsEnabled(next);
                        if (!next) setIsOpen(false);
                    }}
                    title={isEnabled ? "Désactiver le Guide IA" : "Activer le Guide IA mocasE"}
                    className={`p-2 rounded-full border transition-all duration-200 shadow-md ${
                        isEnabled
                            ? 'bg-slate-800/80 hover:bg-slate-800 text-slate-300 border-white/10'
                            : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-400'
                    }`}
                >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                    </svg>
                </button>
            </div>

            {/* Volet Chat & Vocal (Drawer / Fenêtre) */}
            {isEnabled && isOpen && (
                <div className="fixed bottom-24 sm:bottom-20 right-4 sm:right-6 w-[94vw] sm:w-[420px] max-h-[82vh] h-[580px] bg-slate-950/95 border border-white/10 rounded-3xl shadow-2xl flex flex-col z-50 backdrop-blur-2xl text-slate-100 overflow-hidden animate-in fade-in slide-in-from-bottom-4 duration-200">
                    {/* Header de la fenêtre IA */}
                    <div className="p-4 sm:p-5 border-b border-white/10 bg-gradient-to-r from-slate-900 via-slate-900 to-slate-950 flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <div className="w-10 h-10 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 shadow-inner">
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </div>
                            <div>
                                <h3 className="text-sm font-black tracking-tight text-white flex items-center gap-2">
                                    Guide IA mocasE
                                    <span className="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300">
                                        Natif
                                    </span>
                                </h3>
                                <p className="text-[10px] text-slate-400">Voix calme & assistance temps réel</p>
                            </div>
                        </div>

                        {/* Contrôles Header : Mute, Stop Voix, Fermer */}
                        <div className="flex items-center gap-1.5">
                            {/* Toggle Voix Mute/Unmute */}
                            <button
                                type="button"
                                onClick={() => {
                                    if (!isMuted && isSpeaking) stopSpeaking();
                                    setIsMuted(!isMuted);
                                }}
                                title={isMuted ? "Activer la voix" : "Mettre en sourdine"}
                                className={`p-2 rounded-xl transition-colors ${
                                    isMuted
                                        ? 'bg-rose-500/10 text-rose-400 hover:bg-rose-500/20'
                                        : 'bg-white/5 text-slate-300 hover:bg-white/10'
                                }`}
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

                            {/* Fermer */}
                            <button
                                type="button"
                                onClick={() => setIsOpen(false)}
                                className="p-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-400 hover:text-white transition-colors"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {/* Zone de Messages */}
                    <div className="flex-1 overflow-y-auto p-4 space-y-4 text-xs">
                        {messages.map((msg) => (
                            <div
                                key={msg.id}
                                className={`flex flex-col ${msg.sender === 'user' ? 'items-end' : 'items-start'}`}
                            >
                                <div
                                    className={`max-w-[85%] rounded-2xl p-3.5 leading-relaxed shadow-sm ${
                                        msg.sender === 'user'
                                            ? 'bg-emerald-600 text-white rounded-br-none'
                                            : 'bg-white/5 border border-white/10 text-slate-200 rounded-bl-none'
                                    }`}
                                >
                                    {msg.title && (
                                        <p className="font-bold text-emerald-400 text-[11px] uppercase tracking-wider mb-1">
                                            {msg.title}
                                        </p>
                                    )}
                                    <p className="whitespace-pre-line">{msg.text}</p>

                                    {/* Actions rapides */}
                                    {msg.quickActions && msg.quickActions.length > 0 && (
                                        <div className="mt-3 pt-2.5 border-t border-white/10 flex flex-wrap gap-1.5">
                                            {msg.quickActions.map((qa, idx) => (
                                                <Link
                                                    key={idx}
                                                    href={qa.href}
                                                    onClick={() => setIsOpen(false)}
                                                    className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-300 font-semibold text-[10px] transition-colors"
                                                >
                                                    {qa.label}
                                                    <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" />
                                                    </svg>
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        ))}
                        <div ref={chatEndRef} />
                    </div>

                    {/* Zone de Saisie & Voix */}
                    <div className="p-3 bg-slate-900/90 border-t border-white/10">
                        {/* Indicateur d'état vocal */}
                        {isSpeaking && (
                            <div className="mb-2 px-3 py-1 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-300 text-[10px] flex items-center justify-between">
                                <span className="flex items-center gap-1.5">
                                    <span className="w-2 h-2 rounded-full bg-amber-400 animate-pulse" />
                                    Guide vocal en cours d'élocution...
                                </span>
                                <button
                                    type="button"
                                    onClick={stopSpeaking}
                                    className="font-bold underline hover:text-white"
                                >
                                    Arrêter
                                </button>
                            </div>
                        )}

                        {isListening && (
                            <div className="mb-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-[11px] flex items-center justify-between animate-pulse">
                                <span className="flex items-center gap-2">
                                    <span className="w-2 h-2 rounded-full bg-rose-500" />
                                    Je vous écoute, parlez calmement...
                                </span>
                                <button
                                    type="button"
                                    onClick={stopListening}
                                    className="font-bold underline hover:text-white text-xs"
                                >
                                    Envoyer
                                </button>
                            </div>
                        )}

                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                handleSendMessage();
                            }}
                            className="flex items-center gap-2"
                        >
                            <input
                                type="text"
                                value={inputQuery}
                                onChange={(e) => setInputQuery(e.target.value)}
                                placeholder="Posez une question ou demandez de l'aide..."
                                className="flex-1 bg-white/5 border border-white/10 rounded-2xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            />

                            {/* Bouton Micro */}
                            <button
                                type="button"
                                onClick={isListening ? stopListening : startListening}
                                title={isListening ? "Arrêter l'écoute" : "Parler à l'assistant"}
                                className={`p-2.5 rounded-2xl transition-all cursor-pointer ${
                                    isListening
                                        ? 'bg-rose-500 text-white animate-bounce'
                                        : 'bg-white/5 hover:bg-white/10 text-slate-300'
                                }`}
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 02-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                                </svg>
                            </button>

                            {/* Bouton Envoyer */}
                            <button
                                type="submit"
                                disabled={!inputQuery.trim()}
                                className="p-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-40 disabled:hover:bg-emerald-600 text-white transition-all cursor-pointer"
                            >
                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            )}
        </>
    );
}
