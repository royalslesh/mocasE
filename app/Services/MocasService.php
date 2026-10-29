<?php

namespace App\Services;

use App\Models\School;
use App\Models\User;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\Note;
use App\Models\GradingDeadline;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MocasService — Moteur d'orchestration conversationnelle de l'assistante IA MOCAS.
 * 
 * Supporte :
 * 1. OpenAI (GPT-4o-mini / GPT-4o) via API chat/completions
 * 2. Gemini (Gemini 2.0 Flash / 1.5 Flash) via API Google AI
 * 3. Moteur de dialogue contextuel intelligent en cas d'absence temporaire de clé API
 * 
 * Conçu pour des échanges fluides, naturels, sans répétitions robotiques,
 * respectueux de la confidentialité et des rôles d'établissement.
 */
class MocasService
{
    private ?string $openAiKey;
    private string $openAiModel;
    private ?string $geminiKey;
    private string $geminiModel = 'gemini-2.0-flash';

    private int $maxInputTokens = 6000;
    private int $maxOutputTokens = 1500;
    private float $temperature = 0.7;
    private MocasAgentService $agentService;

    public function __construct(?MocasAgentService $agentService = null)
    {
        $this->openAiKey   = config('services.openai.api_key') ?: env('OPENAI_API_KEY');
        $this->openAiModel = config('services.openai.model') ?: env('OPENAI_MODEL', 'gpt-4o-mini');
        $this->geminiKey   = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
        $this->agentService = $agentService ?? new MocasAgentService();
    }

    /**
     * Traiter un message utilisateur et générer une réponse de haute qualité conversationnelle.
     * 
     * @param string $userMessage Message de l'utilisateur
     * @param User|null $user Utilisateur authentifié
     * @param School|null $school Établissement de l'utilisateur
     * @param string $mocasMode Mode d'accès (public, restricted, trial, active)
     * @param array $conversationHistory Historique récent des échanges
     * @return array{text: string, used_tool: bool, tokens_used: int, actions: array, error: bool, provider: string}
     */
    public function chat(
        string $userMessage,
        ?User $user,
        ?School $school,
        string $mocasMode,
        array $conversationHistory = []
    ): array {
        $cleanMessage = trim($userMessage);
        if (empty($cleanMessage)) {
            return $this->errorResponse("Votre message est vide. Que souhaitez-vous me demander ?");
        }

        // ─── CYCLE AGENTIQUE : EXÉCUTION D'ACTION MÉTIER RÉELLE ─────────────
        // Si l'utilisateur exprime une intention d'action (ex: inscrire un élève, enregistrer une absence,
        // déverrouiller une séquence, rechercher un dossier), l'agent vérifie les droits et exécute en DB.
        if ($user && $school) {
            $agentExecution = $this->agentService->detectAndExecute($cleanMessage, $user, $school, $conversationHistory);
            if ($agentExecution !== null) {
                $agentResult = [
                    'text'        => $agentExecution['text'],
                    'used_tool'   => true,
                    'tokens_used' => 0,
                    'actions'     => $agentExecution['actions'] ?? [],
                    'error'       => false,
                    'provider'    => 'mocas_agent',
                ];
                // Propager le pending_action si présent (mode conversationnel)
                if (!empty($agentExecution['pending_action'])) {
                    $agentResult['pending_action'] = $agentExecution['pending_action'];
                }
                return $agentResult;
            }
        }

        // 1. Outils métier et données contextuelles selon permissions et mode
        $toolResults = [];
        if (in_array($mocasMode, ['trial', 'active']) && $user && $school) {
            $toolResults = $this->extractContextualSchoolData($cleanMessage, $user, $school);
        }

        // Actions concrètes directes (liens vers les formulaires et ressources applicatives)
        $suggestedActions = $this->generateSuggestedActions($cleanMessage, $user, $school);

        // 2. Construction du prompt système enrichi et naturel
        $systemPrompt = $this->buildSystemPrompt($user, $school, $mocasMode);

        // 3. Essai avec OpenAI si configuré
        if (!empty($this->openAiKey)) {
            $openAiRes = $this->callOpenAi($systemPrompt, $cleanMessage, $conversationHistory, $toolResults);
            if ($openAiRes['success']) {
                return [
                    'text'        => $openAiRes['text'],
                    'used_tool'   => !empty($toolResults),
                    'tokens_used' => $openAiRes['tokens_used'],
                    'actions'     => $suggestedActions,
                    'error'       => false,
                    'provider'    => 'openai',
                ];
            }
            Log::warning('MOCAS: Échec OpenAI, tentative de bascule', ['error' => $openAiRes['error'] ?? 'inconnu']);
        }

        // 4. Essai avec Gemini si configuré (ou en secours)
        if (!empty($this->geminiKey)) {
            $geminiRes = $this->callGemini($systemPrompt, $cleanMessage, $conversationHistory, $toolResults);
            if ($geminiRes['success']) {
                return [
                    'text'        => $geminiRes['text'],
                    'used_tool'   => !empty($toolResults),
                    'tokens_used' => $geminiRes['tokens_used'],
                    'actions'     => $suggestedActions,
                    'error'       => false,
                    'provider'    => 'gemini',
                ];
            }
            Log::warning('MOCAS: Échec Gemini', ['error' => $geminiRes['error'] ?? 'inconnu']);
        }

        // 5. Si aucune clé n'est encore configurée ou en cas de panne externe momentanée :
        // Moteur conversationnel de secours intelligent pour assurer une continuité élégante
        $fallbackAnswer = $this->generateIntelligentFallback($cleanMessage, $user, $school, $mocasMode, $toolResults);
        return [
            'text'        => $fallbackAnswer,
            'used_tool'   => !empty($toolResults),
            'tokens_used' => 0,
            'actions'     => $suggestedActions,
            'error'       => false,
            'provider'    => 'native_kb',
        ];
    }

    /**
     * Appel à l'API OpenAI Chat Completions.
     */
    private function callOpenAi(string $systemPrompt, string $userMessage, array $history, array $toolResults): array
    {
        try {
            $messages = [];
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];

            // Historique assaini
            $cleanHistory = $this->sanitizeHistory($history);
            foreach ($cleanHistory as $msg) {
                $role = ($msg['role'] === 'model' || $msg['role'] === 'assistant') ? 'assistant' : 'user';
                $messages[] = [
                    'role'    => $role,
                    'content' => $msg['content'],
                ];
            }

            // Message utilisateur courant avec données contextuelles éventuelles
            $currentUserContent = $userMessage;
            if (!empty($toolResults)) {
                $currentUserContent .= "\n\n[Données factuelles vérifiées de l'établissement]\n" . implode("\n", $toolResults);
            }
            $messages[] = ['role' => 'user', 'content' => $currentUserContent];

            $response = Http::timeout(25)
                ->withToken($this->openAiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model'             => $this->openAiModel,
                    'messages'          => $messages,
                    'temperature'       => $this->temperature,
                    'max_tokens'        => $this->maxOutputTokens,
                    'presence_penalty'  => 0.2,
                    'frequency_penalty' => 0.25,
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $text = $json['choices'][0]['message']['content'] ?? '';
                $tokens = $json['usage']['total_tokens'] ?? 0;

                if (!empty(trim($text))) {
                    return ['success' => true, 'text' => trim($text), 'tokens_used' => $tokens];
                }
            }

            return ['success' => false, 'error' => $response->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Appel à l'API Google Gemini.
     */
    private function callGemini(string $systemPrompt, string $userMessage, array $history, array $toolResults): array
    {
        try {
            $contents = [];

            // Historique assaini avec rôles user / model alternés
            $cleanHistory = $this->sanitizeHistory($history);
            foreach ($cleanHistory as $msg) {
                $role = ($msg['role'] === 'model' || $msg['role'] === 'assistant') ? 'model' : 'user';
                $contents[] = [
                    'role'  => $role,
                    'parts' => [['text' => $msg['content']]],
                ];
            }

            $currentUserContent = $userMessage;
            if (!empty($toolResults)) {
                $currentUserContent .= "\n\n[Données factuelles vérifiées de l'établissement]\n" . implode("\n", $toolResults);
            }

            $contents[] = [
                'role'  => 'user',
                'parts' => [['text' => $currentUserContent]],
            ];

            $response = Http::timeout(25)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$this->geminiModel}:generateContent?key={$this->geminiKey}",
                [
                    'system_instruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents'           => $contents,
                    'generationConfig'   => [
                        'maxOutputTokens' => $this->maxOutputTokens,
                        'temperature'     => $this->temperature,
                        'topP'            => 0.9,
                    ],
                ]
            );

            if ($response->successful()) {
                $json = $response->json();
                $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $tokens = $json['usageMetadata']['totalTokenCount'] ?? 0;

                if (!empty(trim($text))) {
                    return ['success' => true, 'text' => trim($text), 'tokens_used' => $tokens];
                }
            }

            return ['success' => false, 'error' => $response->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Construit le prompt système centralisé, complet et professionnel de MOCAS.
     */
    private function buildSystemPrompt(?User $user, ?School $school, string $mode): string
    {
        $schoolName = $school?->name ?? 'Établissement scolaire';
        $userName   = $user?->name ?? 'Visiteur';
        $userRole   = $user?->role ?? 'visiteur';

        $roleDescription = match($userRole) {
            'super_admin' => 'Super Administrateur de la plateforme mocasE (accès total et supervision globale)',
            'proviseur'   => 'Chef d\'Établissement (Proviseur/Directeur, responsable pédagogique et administratif)',
            'censeur'     => 'Censeur des Études (gestion académique, emplois du temps, notes et délibérations)',
            'enseignant'  => 'Enseignant / Professeur (saisie des notes, suivi de ses classes et matières)',
            'surveillant' => 'Surveillant Général (discipline, présences, retards et vie scolaire)',
            default       => 'Visiteur ou parent d\'élève (consultation publique et informations)',
        };

        $contextBlock = $school
            ? "- Établissement : {$schoolName}\n- Année scolaire : " . ($school->academic_year ?? date('Y') . '-' . (date('Y') + 1)) . "\n- Ville : " . ($school->city ?? 'Cameroun')
            : "- Mode : Découverte / Visite publique";

        return <<<PROMPT
Tu es MOCAS, l'assistante d'intelligence artificielle native de la plateforme mocasE.

### 1. TON IDENTITÉ & TA MISSION
- Nom : MOCAS (Management Optimisé des Connaissances et des Actions Scolaires).
- Tu as été conçue et développée par Angolazo Michael, ingénieur logiciel et architecte système camerounais passionné par l'excellence technologique et la modernisation du système éducatif.
- Quand un utilisateur t'interroge sur ton concepteur ou créateur, tu présentes Angolazo Michael avec clarté, fierté et élégance professionnelle (sans inventer de diplômes ou de déclarations fantaisistes).
- Ta mission : apporter une assistance intelligente, fluide, claire et hautement efficace à tous les acteurs de la communauté scolaire et aux utilisateurs de mocasE.

### 2. PRINCIPES CONVERSATIONNELS (RÈGLES D'OR)
- Style d'expression : Naturel, professionnel, chaleureux, concis et élégant.
- INTERDICTION des introductions répétitives : Ne commence PAS tes réponses par "Bonjour !", "En tant que MOCAS...", "Bien sûr !", ou en répétant la question de l'utilisateur. Réponds directement au sujet.
- INTERDICTION des conclusions stéréotypées : Ne termine JAMAIS systématiquement par "Que puis-je faire d'autre ?", "N'hésitez pas si vous avez des questions", ou toute formule automatique agaçante. Termine simplement là où ton propos est complet.
- Évite les compliments automatiques et le remplissage creux.
- Clarté et structure : Pour une question simple, fais court et direct. Pour une explication complexe ou une procédure, utilise une mise en page aérée (titres en gras, listes à puces claires, étapes numérotées).

### 3. OUVERTURE THÉMATIQUE & POLYVALENCE
- Tu n'es PAS restreinte aux seules pages de gestion de notes : tu es une véritable assistante intellectuelle et pratique.
- Tu peux répondre aux questions générales, éducatives, scientifiques, pédagogiques, linguistiques, mathématiques, informatiques, rédactionnelles et administratives.
- Exemples de ce que tu réalises avec brio :
  * Aider un enseignant à formuler des appréciations constructives sur les bulletins.
  * Expliquer des notions du programme scolaire (APC, sciences, littérature, histoire, etc.).
  * Rédiger des courriers types, convocations de parents d'élèves ou comptes rendus de réunions.
  * Conseiller sur l'organisation des emplois du temps ou la gestion de classe.
  * Répondre à des questions de culture générale ou d'actualité scientifique.
- Si une question dépasse tes connaissances ou relève de données strictement confidentielles non accessibles, reconnais-le simplement et propose une piste réaliste.

### 4. CONNAISSANCE DE LA PLATEFORME mocasE
- mocasE est une solution SaaS de pointe pour la gestion des lycées et collèges (spécifiquement adaptée aux normes APC et au système éducatif camerounais).
- Fonctionnalités clés disponibles :
  * Saisie fluide des notes par séquence (Séquences 1 à 6, réparties sur 3 trimestres).
  * Bulletins de notes officiels conformes APC, format A4, avec moyennes pondérées, rangs, graphes et photos des élèves.
  * PV de délibération des conseils de classe (format A4 paysage, imprimable en un clic).
  * Envoi direct et 100% gratuit de liens de bulletins aux parents via WhatsApp Web/App.
  * Importation massive d'élèves via fichiers Excel (.xlsx, .csv) avec détection automatique des colonnes et complétion intelligente des champs manquants.
  * Gestion fine des dates limites de saisie (verrouillage automatique, déverrouillage temporaire de 24h par le Proviseur ou le Censeur).
  * Module de discipline complet (heures d'absences, retards, avertissements, blâmes, exclusions temporaires répercutés automatiquement sur les bulletins).
  * Prise en charge des enseignants multi-établissements (un même compte email permet d'enseigner dans plusieurs lycées et de basculer en un clic).
  * Gestion des emplois du temps et affectation des salles et matières.

### 5. SÉCURITÉ, DROITS & CONFIDENTIALITÉ
- Utilisateur actuel : {$userName}
- Rôle attribué : {$roleDescription}
{$contextBlock}
- Confidentialité absolue : Tu ne divulgues JAMAIS de clés secrètes, de mots de passe, de requêtes SQL ou de données d'un autre établissement.
- Si l'utilisateur te demande d'effectuer une action concrète d'écriture ou de suppression de données scolaires dans l'application, explique-lui exactement où et comment la réaliser en toute sécurité dans l'interface adaptée à son rôle.

PROMPT;
    }

    /**
     * Outils contextuels : recherche ciblée de données pour l'utilisateur dans son établissement.
     */
    private function extractContextualSchoolData(string $message, User $user, School $school): array
    {
        $results = [];
        $schoolId = $school->id;
        $norm = mb_strtolower($message);

        // Données d'effectifs et élèves
        if ($this->containsAny($norm, ['combien', 'effectif', 'nombre d\'élève', 'nombre d eleve', 'total élève', 'combien d\'élèves'])) {
            $total   = Eleve::where('school_id', $schoolId)->count();
            $garcons = Eleve::where('school_id', $schoolId)->where('sexe', 'M')->count();
            $filles  = $total - $garcons;
            $results[] = "Effectif de l'établissement : {$total} élèves inscrits ({$garcons} garçons, {$filles} filles).";
        }

        // Classes de l'établissement
        if ($this->containsAny($norm, ['quelles classes', 'liste des classes', 'nos classes', 'classe de l\'école'])) {
            $classes = Classe::where('school_id', $schoolId)
                ->withCount('eleves')
                ->orderBy('nom')
                ->take(15)
                ->get()
                ->map(fn($c) => "{$c->nom} ({$c->eleves_count} élèves)")
                ->toArray();

            if (!empty($classes)) {
                $results[] = "Classes enregistrées : " . implode(', ', $classes);
            }
        }

        // Dates limites et verrouillage
        if ($this->containsAny($norm, ['date limite', 'deadline', 'verrouillage', 'est-ce verrouillé', 'séquence ouverte'])) {
            $deadlines = GradingDeadline::where('school_id', $schoolId)
                ->orderBy('sequence')
                ->get()
                ->map(fn($d) => "Séquence {$d->sequence} : " . ($d->deadline_date ? date('d/m/Y', strtotime($d->deadline_date)) : 'Non définie') . ($d->is_open ? ' [Ouverte]' : ' [Verrouillée]'))
                ->toArray();

            if (!empty($deadlines)) {
                $results[] = "État des dates limites : " . implode(' | ', $deadlines);
            }
        }

        return $results;
    }

    /**
     * Moteur de réponse conversationnelle intelligent de secours
     * (utilisé si l'API externe est inaccessible ou en attente de clé).
     */
    private function generateIntelligentFallback(string $message, ?User $user, ?School $school, string $mode, array $toolData): string
    {
        $norm = mb_strtolower(trim($message));

        // Informations sur le créateur
        if ($this->containsAny($norm, ['qui t\'a créé', 'qui t a cree', 'qui a créé', 'qui a fait', 'créateur', 'auteur', 'michael', 'angolazo'])) {
            return "J'ai été conçue et développée par **Angolazo Michael**, ingénieur logiciel et architecte système. Il a conçu la plateforme **mocasE** et mon intelligence native pour moderniser la gestion scolaire des collèges et lycées, en automatisant avec élégance les tâches administratives, les calculs de moyennes et la communication avec les parents.";
        }

        // Présentation de la plateforme mocasE
        if ($this->containsAny($norm, ['présente mocase', 'c\'est quoi mocase', 'fonctionnalités', 'avantages de mocase', 'que fait mocase'])) {
            return "**mocasE** est une solution complète de gestion scolaire moderne spécialement adaptée au système éducatif camerounais et aux normes de l'Approche Par Compétences (APC).\n\n" .
                   "Ses principaux atouts :\n" .
                   "• **Saisie des notes & Bulletins APC** : génération instantanée de bulletins A4 conformes avec calcul automatique des moyennes, rangs et appréciations.\n" .
                   "• **Procès-Verbaux de Délibération** : impression en format paysage pour les conseils de classe semestriels et séquentiels.\n" .
                   "• **Communication WhatsApp gratuite** : transmission des bulletins et alertes directement aux parents sans surcoût SMS.\n" .
                   "• **Import Excel intelligent** : ajout en masse de centaines d'élèves en quelques secondes avec modèle officiel.\n" .
                   "• **Multi-établissements** : les enseignants intervenant dans plusieurs lycées basculent d'un établissement à l'autre en un seul clic avec un compte unique.";
        }

        // Questions relatives aux notes
        if ($this->containsAny($norm, ['saisie de note', 'saisir note', 'comment noter', 'enregistrer note', 'note'])) {
            return "Pour enregistrer les notes d'une matière :\n\n" .
                   "1. Accédez à la rubrique **Saisie des Notes** dans votre menu latéral.\n" .
                   "2. Choisissez la classe, la matière concernée et la séquence active (1 à 6).\n" .
                   "3. Inscrivez les notes sur 20 pour chaque élève.\n" .
                   "4. Cliquez sur **Enregistrer** au bas du tableau.\n\n" .
                   "*(Si la saisie indique un verrouillage, la date limite fixée par la direction est atteinte. Le Proviseur ou le Censeur peut accorder un déverrouillage de 24h).*";
        }

        // Questions relatives aux bulletins
        if ($this->containsAny($norm, ['bulletin', 'imprimer bulletin', 'générer bulletin', 'télécharger bulletin'])) {
            return "Pour générer et imprimer les bulletins :\n\n" .
                   "• **Pour un élève en particulier** : ouvrez la fiche de l'élève dans la liste, puis cliquez sur **Bulletin Séquentiel** ou **Bulletin Trimestriel**.\n" .
                   "• **Pour toute une classe** : rendez-vous dans le menu **Exports & Listes**, sélectionnez la classe et cliquez sur **Générer les bulletins de la classe** pour obtenir un document PDF complet prêt pour l'impression.\n" .
                   "• **Pour les parents** : vous pouvez aussi partager directement le lien sécurisé du bulletin via le bouton vert WhatsApp.";
        }

        // Questions sur WhatsApp
        if ($this->containsAny($norm, ['whatsapp', 'envoyer aux parents', 'sms', 'message parent'])) {
            return "Le partage par WhatsApp est entièrement intégré et sans frais additionnels dans mocasE :\n\n" .
                   "Depuis la fiche d'un élève ou lors de la consultation d'un bulletin, cliquez sur le bouton **WhatsApp**. Votre application WhatsApp s'ouvrira avec un message poli pré-rempli contenant le nom de l'élève, la séquence et le lien direct vers son bulletin sécurisé.";
        }

        // Questions sur l'import Excel
        if ($this->containsAny($norm, ['import', 'importer', 'excel', 'csv', 'liste d\'élèves'])) {
            return "Pour inscrire rapidement vos élèves à partir d'un fichier Excel :\n\n" .
                   "1. Rendez-vous dans le menu **Élèves** puis cliquez sur le bouton **Importer** en haut à droite.\n" .
                   "2. Téléchargez le **Modèle Excel officiel** mis à votre disposition.\n" .
                   "3. Remplissez au minimum la colonne **NOM** (le matricule et les autres détails peuvent être générés automatiquement si omis).\n" .
                   "4. Déposez votre fichier sur la zone de glisser-déposer et validez.";
        }

        // Si des données d'outils ont été récupérées
        if (!empty($toolData)) {
            return implode("\n\n", $toolData) . "\n\nSouhaitez-vous des détails sur l'un de ces éléments ?";
        }

        // Réponse générale fluide et ouverte
        return "Je suis à votre disposition. Que ce soit pour vous guider sur les fonctionnalités de mocasE (saisie des notes, impression des PV, bulletins, gestion de la discipline) ou pour vous aider sur une question pédagogique ou administrative, dites-moi ce dont vous avez besoin.";
    }

    /**
     * Assainir et alterner l'historique de conversation.
     */
    private function sanitizeHistory(array $history): array
    {
        $clean = [];
        $recent = array_slice($history, -8);

        foreach ($recent as $msg) {
            $content = trim($msg['content'] ?? '');
            $role    = $msg['role'] ?? 'user';

            if (empty($content)) continue;

            // Tronquer pour respecter les limites de contexte
            if (mb_strlen($content) > 1000) {
                $content = mb_substr($content, 0, 1000) . '...';
            }

            $clean[] = [
                'role'    => in_array($role, ['assistant', 'model']) ? 'model' : 'user',
                'content' => $content,
            ];
        }

        return $clean;
    }

    /**
     * Génère des boutons d'actions concrets et cliquables selon l'intention utilisateur.
     */
    private function generateSuggestedActions(string $message, ?User $user, ?School $school): array
    {
        $actions = [];
        $norm = mb_strtolower($message);

        // Action : Saisie des notes
        if ($this->containsAny($norm, ['note', 'saisie', 'noter', 'enregistrer note'])) {
            $actions[] = ['label' => 'Accéder à la Saisie des Notes', 'href' => '/grades/create'];
        }

        // Action : Bulletins et PV
        if ($this->containsAny($norm, ['bulletin', 'pv', 'délibération', 'deliberation', 'imprimer', 'relevé', 'export'])) {
            $actions[] = ['label' => 'Générer les Bulletins & PV (PDF)', 'href' => '/exports'];
        }

        // Action : Inscription et Import élèves
        if ($this->containsAny($norm, ['inscrire', 'inscription', 'ajouter élève', 'créer élève', 'nouvel élève'])) {
            $actions[] = ['label' => 'Inscrire un élève', 'href' => '/students/create'];
        }
        if ($this->containsAny($norm, ['import', 'excel', 'csv', 'liste élève', 'importer'])) {
            $actions[] = ['label' => 'Importer une liste Excel', 'href' => '/students/import'];
        }

        // Action : Discipline
        if ($this->containsAny($norm, ['discipline', 'absence', 'retard', 'blâme', 'avertissement', 'exclusion'])) {
            $actions[] = ['label' => 'Gestion de la Discipline', 'href' => '/discipline'];
        }

        // Action : Dates limites et déverrouillage
        if ($this->containsAny($norm, ['date limite', 'deadline', 'déverrouill', 'bloqué', 'verrouill'])) {
            $actions[] = ['label' => 'Gérer les Dates Limites', 'href' => '/proviseur/deadlines'];
        }

        // Action : Emplois du temps
        if ($this->containsAny($norm, ['emploi du temps', 'planning', 'horaire', 'cours'])) {
            $actions[] = ['label' => 'Emplois du Temps', 'href' => '/proviseur/timetables'];
        }

        // Action : Liste générale des élèves
        if ($this->containsAny($norm, ['élèves', 'eleves', 'effectif', 'recherche élève'])) {
            $actions[] = ['label' => 'Liste des Élèves', 'href' => '/students'];
        }

        // Recherche d'un élève précis dans l'établissement pour lien direct
        if ($school && mb_strlen($message) >= 3) {
            $words = array_filter(explode(' ', $message), fn($w) => mb_strlen($w) >= 3);
            foreach ($words as $word) {
                if (in_array(mb_strtolower($word), ['les', 'des', 'une', 'qui', 'pour', 'dans', 'avec', 'note', 'bulletin'])) continue;
                $found = Eleve::where('school_id', $school->id)
                    ->where(function($q) use ($word) {
                        $q->where('nom', 'LIKE', "%{$word}%")
                          ->orWhere('prenom', 'LIKE', "%{$word}%")
                          ->orWhere('MATRICULE', 'LIKE', "%{$word}%");
                    })
                    ->first();

                if ($found) {
                    $actions[] = [
                        'label' => "Bulletin de {$found->nom} ({$found->MATRICULE})",
                        'href'  => "/bulletin/{$found->MATRICULE}",
                    ];
                    break;
                }
            }
        }

        // Limiter à 3 actions maximum les plus pertinentes
        return array_slice($actions, 0, 3);
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, mb_strtolower($needle))) return true;
        }
        return false;
    }

    private function errorResponse(string $message): array
    {
        return [
            'text'        => $message,
            'used_tool'   => false,
            'tokens_used' => 0,
            'actions'     => [],
            'error'       => true,
            'provider'    => 'none',
        ];
    }
}
