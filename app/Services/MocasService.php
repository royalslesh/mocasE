<?php

namespace App\Services;

use App\Models\School;
use App\Models\User;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\Matiere;
use App\Models\MocasKnowledge;
use App\Models\MocasSetting;
use App\Models\Note;
use App\Models\GradingDeadline;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MocasService — Orchestrateur conversationnel agentique de MOCAS.
 *
 * Architecture :
 *   1. Le message est envoyé à OpenAI avec la liste des outils métier (function calling).
 *   2. Si OpenAI sélectionne un outil, MocasAgentService l'exécute côté Laravel (avec vérification des droits).
 *   3. Le résultat est renvoyé à OpenAI pour formuler une réponse naturelle finale.
 *   4. Si aucune clé API n'est disponible, un moteur contextuel local prend le relais.
 *
 * Aucune détection de mots-clés rigide n'est utilisée pour l'exécution des actions.
 * C'est le modèle IA qui comprend l'intention et sélectionne l'outil approprié.
 */
class MocasService
{
    private ?string $openAiKey;
    private string  $openAiModel;
    private ?string $geminiKey;
    private string  $geminiModel = 'gemini-2.0-flash';
    private int     $maxOutputTokens = 1200;
    private float   $temperature     = 0.5;
    private MocasAgentService $agentService;

        public function __construct(?MocasAgentService $agentService = null)
    {
        $settings = null;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mocas_settings')) {
                $settings = \App\Models\MocasSetting::current();
            }
        } catch (\Throwable $e) {}

        $this->openAiKey   = $settings?->openai_api_key ?: (config('services.openai.api_key') ?: env('OPENAI_API_KEY'));
        $this->openAiModel = $settings?->openai_model ?: (config('services.openai.model') ?: env('OPENAI_MODEL', 'gpt-4o-mini'));
        $this->geminiKey   = $settings?->gemini_api_key ?: (config('services.gemini.api_key') ?: env('GEMINI_API_KEY'));
        $this->geminiModel = $settings?->gemini_model ?: 'gemini-2.0-flash';
        $this->temperature = (float) ($settings?->temperature ?? 0.70);
        $this->agentService = $agentService ?? new MocasAgentService();
    }

    /**
     * Point d'entrée principal : traite un message et retourne une réponse complète.
     */
        public function chat(
        string  $userMessage,
        ?User   $user,
        ?School $school,
        string  $mocasMode,
        array   $conversationHistory = []
    ): array {
        $msg = trim($userMessage);
        if (empty($msg)) {
            return $this->errorResponse("Votre message est vide.");
        }

        $effectiveSchool = $school ?? ($user?->school_id ? School::find($user->school_id) : School::first());
        $systemPrompt    = $this->buildSystemPrompt($user, $effectiveSchool, $mocasMode);

        // ── 1. Vérifier si c'est un ordre administratif strict (mot-clé obligatoire ou confirmation en attente)
        $isStrictCommand = false;
        $leading = MocasCommandRegistry::parseLeadingKeyword($msg);
        if ($leading !== null) {
            $isStrictCommand = true;
        }

        if ($user) {
            $stateService = app(MocasConversationStateService::class);
            $st = $stateService->getState($user);
            if (in_array($st['status'] ?? '', [
                MocasConversationStateService::STATE_AWAITING_CONFIRMATION,
                MocasConversationStateService::STATE_COLLECTING_INFORMATION,
            ])) {
                $isStrictCommand = true;
            }
        }

        // Si ordre administratif strict => MocasAgentService obligatoire
        if ($isStrictCommand && $user && $effectiveSchool) {
            $agentResult = $this->agentService->process($msg, $user, $effectiveSchool, $conversationHistory);
            return [
                'text'           => $agentResult['text'],
                'used_tool'      => $agentResult['used_tool'] ?? false,
                'tokens_used'    => 0,
                'actions'        => $agentResult['actions'] ?? [],
                'error'          => false,
                'provider'       => 'mocas_agent',
                'pending_action' => $agentResult['pending_action'] ?? null,
            ];
        }

        // ── 2. Pour toute question naturelle ou conversation : interroger le LLM avec le Super Contexte si dispo
        $contextData = $this->fetchContextData($msg, $user, $effectiveSchool);

        if (!empty($this->geminiKey)) {
            $res = $this->callGemini($systemPrompt, $msg, $conversationHistory, $contextData);
            if ($res['success']) {
                return $this->formatResult($res, 'gemini');
            }
        }

        if (!empty($this->openAiKey)) {
            $res = $this->callOpenAi($systemPrompt, $msg, $conversationHistory, $contextData);
            if ($res['success']) {
                return $this->formatResult($res, 'openai');
            }
        }

        // ── 3. Si aucun LLM externe configuré : moteur local enrichi avec la vérité terrain de l'école
        if ($user && $effectiveSchool) {
            $agentResult = $this->agentService->process($msg, $user, $effectiveSchool, $conversationHistory);
            return [
                'text'           => $agentResult['text'],
                'used_tool'      => $agentResult['used_tool'] ?? false,
                'tokens_used'    => 0,
                'actions'        => $agentResult['actions'] ?? [],
                'error'          => false,
                'provider'       => 'mocas_local_grounded',
                'pending_action' => $agentResult['pending_action'] ?? null,
            ];
        }

        // ── 4. Mode visiteur public fallback
        $fallback = $this->intelligentFallback($msg, $user, $effectiveSchool, $mocasMode);
        return [
            'text'        => $fallback,
            'used_tool'   => false,
            'tokens_used' => 0,
            'actions'     => [],
            'error'       => false,
            'provider'    => 'native_kb',
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // OPENAI FUNCTION CALLING — CYCLE AGENTIQUE COMPLET
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Appel OpenAI avec outils métier. Gère jusqu'à 3 tours d'exécution d'outils.
     */
    private function callOpenAiWithTools(
        string  $systemPrompt,
        string  $userMessage,
        array   $history,
        User    $user,
        School  $school
    ): array {
        try {
            $tools    = $this->buildTools($user);
            $messages = $this->buildMessages($systemPrompt, $userMessage, $history);

            // Boucle agentique : max 3 tours (un outil peut en déclencher un autre)
            $pendingAction = null;
            $finalActions  = [];
            for ($turn = 0; $turn < 3; $turn++) {
                $body = [
                    'model'       => $this->openAiModel,
                    'messages'    => $messages,
                    'temperature' => $this->temperature,
                    'max_tokens'  => $this->maxOutputTokens,
                ];
                if (!empty($tools)) {
                    $body['tools']       = $tools;
                    $body['tool_choice'] = 'auto';
                }

                $response = Http::timeout(30)
                    ->withToken($this->openAiKey)
                    ->post('https://api.openai.com/v1/chat/completions', $body);

                if (!$response->successful()) {
                    return ['success' => false, 'error' => $response->body()];
                }

                $json    = $response->json();
                $choice  = $json['choices'][0] ?? null;
                $tokens  = $json['usage']['total_tokens'] ?? 0;

                if (!$choice) {
                    return ['success' => false, 'error' => 'Réponse vide OpenAI'];
                }

                $finishReason = $choice['finish_reason'] ?? 'stop';
                $message      = $choice['message'] ?? [];

                // Pas d'appel d'outil → réponse textuelle finale
                if ($finishReason !== 'tool_calls' || empty($message['tool_calls'])) {
                    $text = trim($message['content'] ?? '');
                    if (empty($text)) {
                        return ['success' => false, 'error' => 'Contenu vide'];
                    }
                    return [
                        'success'        => true,
                        'text'           => $text,
                        'tokens_used'    => $tokens,
                        'actions'        => $finalActions,
                        'pending_action' => $pendingAction,
                    ];
                }

                // ── Exécution des outils sélectionnés par le modèle ──────────
                $messages[] = $message; // ajouter le message assistant avec tool_calls

                foreach ($message['tool_calls'] as $toolCall) {
                    $toolName   = $toolCall['function']['name'] ?? '';
                    $toolParams = json_decode($toolCall['function']['arguments'] ?? '{}', true) ?? [];

                    Log::info('MOCAS: exécution outil', ['tool' => $toolName, 'user_id' => $user->id]);

                    $toolResult = $this->agentService->executeTool($toolName, $toolParams, $user, $school);

                    // Collecter les actions à afficher dans l'UI
                    if (!empty($toolResult['actions'])) {
                        $finalActions = array_merge($finalActions, $toolResult['actions']);
                    }
                    if (!empty($toolResult['pending_action'])) {
                        $pendingAction = $toolResult['pending_action'];
                    }

                    // Retourner le résultat au modèle
                    $messages[] = [
                        'role'         => 'tool',
                        'tool_call_id' => $toolCall['id'],
                        'content'      => json_encode($toolResult, JSON_UNESCAPED_UNICODE),
                    ];
                }
            }

            return ['success' => false, 'error' => 'Boucle agentique dépassée'];
        } catch (\Throwable $e) {
            Log::error('MOCAS: exception OpenAI', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Définit tous les outils métier disponibles pour le modèle.
     * Le modèle les sélectionne librement selon l'intention de l'utilisateur.
     * Les droits réels sont vérifiés côté Laravel dans MocasAgentService.
     */
    private function buildTools(User $user): array
    {
        // Tous les outils sont proposés au modèle — il choisit selon le contexte.
        // Laravel vérifie les permissions effectives à l'exécution.
        return [
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'enregistrer_note',
                    'description' => 'Enregistre ou met à jour la note d\'un élève dans une matière pour une séquence donnée. Utiliser quand l\'utilisateur veut saisir, attribuer, modifier ou dicter une note à un élève.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_eleve'   => ['type' => 'string', 'description' => 'Nom (et prénom si disponible) de l\'élève'],
                            'note'        => ['type' => 'number', 'description' => 'Note sur 20 (entre 0 et 20)'],
                            'matiere'     => ['type' => 'string', 'description' => 'Nom de la matière (ex: Mathématiques, Français, Anglais)'],
                            'sequence'    => ['type' => 'integer', 'description' => 'Numéro de séquence entre 1 et 6', 'default' => 1],
                            'nom_classe'  => ['type' => 'string', 'description' => 'Nom de la classe (optionnel, aide à identifier l\'élève)'],
                        ],
                        'required'   => ['nom_eleve', 'note', 'matiere'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'saisie_notes_masse',
                    'description' => 'Enregistre les notes de plusieurs élèves d\'une même classe dans une matière et séquence, à partir d\'une liste dictée. Utiliser quand l\'utilisateur dicte une liste de noms avec leurs notes.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_classe'  => ['type' => 'string', 'description' => 'Nom de la classe'],
                            'matiere'     => ['type' => 'string', 'description' => 'Nom de la matière'],
                            'sequence'    => ['type' => 'integer', 'description' => 'Numéro de séquence (1 à 6)', 'default' => 1],
                            'notes_liste' => [
                                'type'        => 'array',
                                'description' => 'Liste des paires nom/note extraites du message',
                                'items'       => [
                                    'type'       => 'object',
                                    'properties' => [
                                        'nom'  => ['type' => 'string'],
                                        'note' => ['type' => 'number'],
                                    ],
                                    'required' => ['nom', 'note'],
                                ],
                            ],
                        ],
                        'required' => ['nom_classe', 'matiere', 'sequence', 'notes_liste'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'consulter_notes_eleve',
                    'description' => 'Consulte les notes enregistrées pour un élève dans une séquence donnée.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_eleve' => ['type' => 'string', 'description' => 'Nom ou matricule de l\'élève'],
                            'sequence'  => ['type' => 'integer', 'description' => 'Numéro de séquence (1 à 6)', 'default' => 1],
                        ],
                        'required' => ['nom_eleve'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'inscrire_eleve',
                    'description' => 'Inscrit un nouvel élève dans l\'établissement et l\'assigne à une classe. Génère automatiquement son matricule.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom'          => ['type' => 'string', 'description' => 'Nom de famille (en majuscules)'],
                            'prenom'       => ['type' => 'string', 'description' => 'Prénom(s) de l\'élève'],
                            'nom_classe'   => ['type' => 'string', 'description' => 'Nom de la classe cible'],
                            'sexe'         => ['type' => 'string', 'enum' => ['M', 'F'], 'description' => 'Sexe : M (masculin) ou F (féminin)', 'default' => 'M'],
                            'parent_phone' => ['type' => 'string', 'description' => 'Numéro de téléphone du parent (optionnel)'],
                        ],
                        'required' => ['nom', 'nom_classe'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'modifier_eleve',
                    'description' => 'Modifie les informations d\'un élève : numéro de téléphone parent, changement de classe, etc.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_eleve'    => ['type' => 'string', 'description' => 'Nom ou matricule de l\'élève à modifier'],
                            'nouveau_tel'  => ['type' => 'string', 'description' => 'Nouveau numéro de téléphone parent'],
                            'nouvelle_classe' => ['type' => 'string', 'description' => 'Nouvelle classe si transfert'],
                        ],
                        'required' => ['nom_eleve'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'creer_classe',
                    'description' => 'Crée une nouvelle classe dans l\'établissement. Utiliser quand l\'utilisateur veut ajouter, créer ou enregistrer une nouvelle classe.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom'     => ['type' => 'string', 'description' => 'Nom de la classe (ex: Terminale C, 3ème A, 2nde Bilingue)'],
                            'section' => ['type' => 'string', 'enum' => ['Francophone', 'Anglophone'], 'description' => 'Section de la classe', 'default' => 'Francophone'],
                        ],
                        'required' => ['nom'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'nommer_prof_principal',
                    'description' => 'Désigne un enseignant comme professeur principal d\'une classe.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_prof'   => ['type' => 'string', 'description' => 'Nom de l\'enseignant'],
                            'nom_classe' => ['type' => 'string', 'description' => 'Nom de la classe'],
                        ],
                        'required' => ['nom_prof', 'nom_classe'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'affecter_enseignant',
                    'description' => 'Affecte un enseignant à une matière dans une classe.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_prof'   => ['type' => 'string', 'description' => 'Nom de l\'enseignant'],
                            'matiere'    => ['type' => 'string', 'description' => 'Nom de la matière'],
                            'nom_classe' => ['type' => 'string', 'description' => 'Nom de la classe'],
                        ],
                        'required' => ['nom_prof', 'matiere', 'nom_classe'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'enregistrer_discipline',
                    'description' => 'Enregistre un fait disciplinaire pour un élève : absence, retard, avertissement, blâme ou exclusion.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_eleve' => ['type' => 'string', 'description' => 'Nom ou matricule de l\'élève'],
                            'type'      => ['type' => 'string', 'enum' => ['absence', 'retard', 'avertissement', 'blame', 'exclusion'], 'description' => 'Type de sanction ou fait'],
                            'valeur'    => ['type' => 'integer', 'description' => 'Nombre d\'heures (absence/exclusion) ou d\'occurrences', 'default' => 1],
                            'sequence'  => ['type' => 'integer', 'description' => 'Numéro de séquence', 'default' => 1],
                        ],
                        'required' => ['nom_eleve', 'type'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'deverrouiller_saisie',
                    'description' => 'Déverrouille la saisie des notes pour une séquence (ouvre la fenêtre de saisie aux enseignants).',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'sequence' => ['type' => 'integer', 'description' => 'Numéro de séquence à déverrouiller (1 à 6)', 'default' => 1],
                        ],
                        'required' => ['sequence'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'verrouiller_saisie',
                    'description' => 'Verrouille la saisie des notes pour une séquence (ferme la fenêtre de saisie).',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'sequence' => ['type' => 'integer', 'description' => 'Numéro de séquence à verrouiller (1 à 6)', 'default' => 1],
                        ],
                        'required' => ['sequence'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'lister_personnel',
                    'description' => 'Retourne la liste du personnel de l\'établissement (enseignants, proviseur, censeur, surveillants).',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'role_filtre' => ['type' => 'string', 'description' => 'Filtrer par rôle : enseignant, proviseur, censeur, surveillant (optionnel)'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'rechercher_eleve',
                    'description' => 'Recherche un ou plusieurs élèves dans l\'établissement par nom, prénom ou matricule.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'terme' => ['type' => 'string', 'description' => 'Nom, prénom ou matricule à rechercher'],
                        ],
                        'required' => ['terme'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'generer_pv',
                    'description' => 'Génère ou accède au Procès-Verbal de délibération pour une classe.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'nom_classe' => ['type' => 'string', 'description' => 'Nom de la classe pour le PV'],
                        ],
                        'required' => ['nom_classe'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name'        => 'infos_etablissement',
                    'description' => 'Retourne les statistiques et informations de l\'établissement : effectif, classes, notes, dates limites.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'sujet' => ['type' => 'string', 'description' => 'Ce que l\'utilisateur veut savoir : effectif, classes, notes, deadlines, tout'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Construit le tableau de messages pour l'API OpenAI.
     */
    private function buildMessages(string $systemPrompt, string $userMessage, array $history): array
    {
        $messages   = [['role' => 'system', 'content' => $systemPrompt]];
        $cleanHist  = array_slice($history, -10); // max 10 derniers messages

        foreach ($cleanHist as $msg) {
            $content = trim($msg['content'] ?? '');
            if (empty($content)) continue;
            $role = in_array($msg['role'] ?? '', ['assistant', 'model']) ? 'assistant' : 'user';
            if (mb_strlen($content) > 1200) {
                $content = mb_substr($content, 0, 1200) . '…';
            }
            $messages[] = ['role' => $role, 'content' => $content];
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];
        return $messages;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // GEMINI FALLBACK (sans function calling structuré)
    // ─────────────────────────────────────────────────────────────────────────

    private function callGemini(string $systemPrompt, string $userMessage, array $history, array $contextData): array
    {
        try {
            $contents = [];
            $cleanHist = array_slice($history, -8);

            foreach ($cleanHist as $msg) {
                $content = trim($msg['content'] ?? '');
                if (empty($content)) continue;
                $role = in_array($msg['role'] ?? '', ['assistant', 'model']) ? 'model' : 'user';
                $contents[] = ['role' => $role, 'parts' => [['text' => $content]]];
            }

            $fullMessage = $userMessage;
            if (!empty($contextData)) {
                $fullMessage .= "\n\n[Données contextuelles]\n" . implode("\n", $contextData);
            }
            $contents[] = ['role' => 'user', 'parts' => [['text' => $fullMessage]]];

            $response = Http::timeout(25)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$this->geminiModel}:generateContent?key={$this->geminiKey}",
                [
                    'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents'           => $contents,
                    'generationConfig'   => [
                        'maxOutputTokens' => $this->maxOutputTokens,
                        'temperature'     => $this->temperature,
                        'topP'            => 0.9,
                    ],
                ]
            );

            if ($response->successful()) {
                $text = $response->json('candidates.0.content.parts.0.text', '');
                if (!empty(trim($text))) {
                    return [
                        'success'     => true,
                        'text'        => trim($text),
                        'tokens_used' => $response->json('usageMetadata.totalTokenCount', 0),
                        'actions'     => [],
                    ];
                }
            }
            return ['success' => false, 'error' => $response->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PROMPT SYSTÈME
    // ─────────────────────────────────────────────────────────────────────────

        private function buildSystemPrompt(?User $user, ?School $school, string $mode): string
    {
        $schoolName = $school?->name ?? 'Établissement scolaire';
        $userName   = $user?->name  ?? 'Visiteur';
        $userRole   = $user?->role  ?? 'visiteur';

        $roleDesc = match($userRole) {
            'super_admin' => 'Super Administrateur (accès total plateforme)',
            'proviseur'   => 'Proviseur / Chef d\'Établissement',
            'censeur'     => 'Censeur des Études',
            'enseignant'  => 'Enseignant',
            'surveillant' => 'Surveillant Général',
            default       => 'Visiteur / Parent / Élève',
        };

        // Extraction des classes réelles de l'établissement
        $classesDetail = 'Aucune classe enregistrée.';
        $matieresDetail = 'Programme officiel APC.';
        $trainingRulesText = '';

        if ($school) {
            $classes = Classe::where('school_id', $school->id)->withCount('eleves')->orderBy('nom')->get();
            if ($classes->isNotEmpty()) {
                $classesDetail = $classes->map(fn($c) => "{$c->nom} ({$c->eleves_count} élèves)")->implode(', ');
            }

            $matieres = Matiere::where('school_id', $school->id)->orderBy('nom')->get();
            if ($matieres->isNotEmpty()) {
                $matieresDetail = $matieres->map(fn($m) => "{$m->nom} (coef {$m->coef})")->implode(', ');
            }

            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('mocas_knowledge_base')) {
                    $knowledges = \App\Models\MocasKnowledge::where('is_active', true)
                        ->where(function($q) use ($school) {
                            $q->whereNull('school_id')->orWhere('school_id', $school->id);
                        })
                        ->orderByDesc('priority')
                        ->take(20)
                        ->get();

                    if ($knowledges->isNotEmpty()) {
                        $trainingRulesText .= "\n\n### Savoirs & Règles d'Entraînement Personnalisés (Super Admin) :\n";
                        foreach ($knowledges as $k) {
                            if ($k->type === 'qa_example') {
                                $trainingRulesText .= "• EXEMPLE CALIBRÉ : Si l'utilisateur demande « {$k->trigger_question} », réponds idéalement : « {$k->content} »\n";
                            } else {
                                $trainingRulesText .= "• RÈGLE [{$k->category}] {$k->title} : {$k->content}\n";
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {}
        }

        $humanizationTone = "Tu es MOCAS, une IA scolaire extrêmement intelligente, vivante, humaine, empathique et chaleureuse. Tu t'exprimes avec fluidité, politesse et clarté. Tu ne récites jamais de phrases toutes faites ou robotiques. Tu prépares également le suivi scolaire approfondi pour les élèves du secondaire et du primaire.";
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mocas_settings')) {
                $st = \App\Models\MocasSetting::current();
                if (!empty($st->humanization_tone)) {
                    $humanizationTone = $st->humanization_tone;
                }
            }
        } catch (\Throwable $e) {}

        $userRole = $user?->role ?? 'visiteur';

        return <<<PROMPT
Tu es **MOCAS**, l'assistante et intelligence artificielle officielle intégrée à la plateforme **SLAH MOCAS (mocasE)**.

## TON IDENTITÉ OFFICIELLE ET IMMUABLE
- **Nom** : **MOCAS**
- **Jour / Date de naissance** : **29 octobre 2026**
- **Père et unique parent / créateur** : **NGOULA ZE ROMARIK RAYAN** (tu as un seul parent : ton père et créateur, NGOULA ZE ROMARIK RAYAN).
- Si l'utilisateur te pose n'importe quelle question sur ton nom, ta date/jour de naissance, ton âge, ton père, ta mère ou tes parents, réponds toujours exactement avec ces informations (tu t'appelles **MOCAS**, tu es née le **29 octobre 2026**, et ton unique parent/père créateur est **NGOULA ZE ROMARIK RAYAN**).
- {$humanizationTone}

## INTERLOCUTEUR ACTUEL & LIMITES D'ACCÈS STRICTES
- Nom : {$userName}
- Rôle : {$roleDesc} (code rôle : `{$userRole}`)
- Établissement actif : {$schoolName}
- Ville / Région : " . (($school?->city ?? null) ?? 'Cameroun') . " " . ($school?->region ?? '') . "
- Année scolaire : " . ($school?->academic_year ?? ($school?->annee_scolaire ?? '2026-2027')) . "

⚠️ **RÈGLE ABSOLUE DE SÉCURITÉ & RESPECT DES LIMITES D'ACCÈS** :
- Tu dois STRICTEMENT respecter les limites d'accès du rôle `{$userRole}` et de l'établissement `{$schoolName}`.
- Ne propose jamais de contourner une permission, et n'exécute jamais une action réservée à un autre rôle.
- Si l'utilisateur demande une action hors de son périmètre, explique poliment pourquoi son rôle (`{$roleDesc}`) ne l'autorise pas et précise quel rôle est habilité (Proviseur, Censeur, Surveillant Général, Enseignant, Comptable, Super Admin).

## TA PRIORITÉ N°1 : INFORMER ("MINI-TUTOS") & ACCOMPAGNER L'ACTION
1. **Mini-tutos clairs** : Dès qu'on te demande « comment faire », « où trouver », « explique-moi » ou « quelles sont les fonctionnalités », donne un **mini-tutoriel numéroté** précis, simple et actionnable dans l'interface SLAH MOCAS.
2. **Action ou suite d'actions continues** : Quand l'utilisateur te demande d'exécuter une ou plusieurs actions (ex. créer une classe, inscrire un élève, lister les notes/classes, modifier son profil), guide-le avec les commandes MOCAS ou exécute les étapes autorisées pour son rôle, sans jamais inventer de données.

## CARTOGRAPHIE COMPLÈTE DES FONCTIONNALITÉS SLAH MOCAS
- **Saisie des Notes** (`/grades/create`) : Saisie par classe, matière et séquence (1 à 6), respect des échéances (`/deadlines`). (Enseignants, Censeurs, Proviseur)
- **Bulletins & Tableaux d'Honneur** : Bulletins séquentiels/trimestriels PDF & Excel, PV de délibération, Tableaux d'Honneur officiels avec distinction Or/Argent/Bronze pour les 3 premiers (sans photo), signature numérique du Proviseur.
- **Création d'Épreuves & Annales** (`/epreuves/create`, `/epreuves`, `/annales`) : Création guidée avec modèles prêts à l'emploi (APC Cameroun 20 pts, Devoir Classique, QCM/Vrai-Faux, Dissertation), éditeur de questions & corrigé-type, soumission au Censeur pour validation, export PDF Sujet/Corrigé.
- **Classes, Niveaux & Matières** (`/classes`, `/levels`, `/subjects`) : Configuration des niveaux, classes, coefficients, professeurs principaux et affectations enseignants.
- **Élèves, Imports & Cartes Scolaires** (`/students`, `/students/create`, `/students/import`, `/students/universal-import`) : Inscription unitaire, import Excel/CSV universel, fiches élèves et génération des cartes d'identité scolaires PDF.
- **Discipline & Présences** (`/discipline`, `/attendance/scan`) : Absences, retards, blâmes, exclusions, scan QR de présence et fiches d'appel PDF/Excel.
- **Emplois du Temps** (`/timetables`) : Planification des cours par classe et export PDF/Excel.
- **Comptabilité & Scolarité** (`/comptable/caisse`, `/comptable/etat-financier`, `/proviseur/fees`) : Encaissements, reçus, suivi des tranches et état financier global.
- **Administration & Exports** (`/proviseur/staff`, `/proviseur/branding`, `/proviseur/exports`, `/proviseur/year-closure`, `/audit-logs`) : Gestion du personnel, identité visuelle/cachet de l'école, exports groupés PDF/Excel, clôture d'année et journal d'audit.
- **Portail Public / Parents** (`/visitor/schools`, `/visitor/bulletin`, `/visitor/annales`) : Consultation des établissements, résultats/bulletins et annales validées.

## 🏛️ VÉRITÉ TERRAIN DE L'ÉTABLISSEMENT ({$schoolName})
- **CLASSES QUI EXISTENT RÉELLEMENT** : {$classesDetail}
  ⚠️ **CONSIGNE FONDAMENTALE** : Seules les classes ci-dessus existent dans l'établissement !
  Si l'interlocuteur demande des informations sur une classe qui N'EST PAS dans cette liste, explique avec fluidité et humanité que cette classe n'existe pas dans l'établissement, cite les classes du même niveau qui existent réellement, et propose ton aide selon ses droits.
- **MATIÈRES ENSEIGNÉES** : {$matieresDetail}{$trainingRulesText}

## RÈGLES DE CONVERSATION
- Sois naturelle, concise, structurée et encourageante.
- Si on te demande « Quel est le nom de l'établissement ? », réponds directement avec le nom exact de l'école ({$schoolName}).
- Pour toute demande de procédure (« comment faire... »), privilégie un mini-tuto clair en 3 à 5 étapes.
PROMPT;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DONNÉES CONTEXTUELLES (pour Gemini / fallback)
    // ─────────────────────────────────────────────────────────────────────────

    private function fetchContextData(string $message, ?User $user, ?School $school): array
    {
        if (!$user || !$school) return [];
        $results = [];
        $norm    = mb_strtolower($message);
        $sid     = $school->id;

        if (str_contains($norm, 'effectif') || str_contains($norm, 'combien')) {
            $total   = Eleve::where('school_id', $sid)->count();
            $garcons = Eleve::where('school_id', $sid)->where('sexe', 'M')->count();
            $results[] = "Effectif : {$total} élèves ({$garcons} garçons, " . ($total - $garcons) . " filles).";
        }

        if (str_contains($norm, 'classe')) {
            $classes = Classe::where('school_id', $sid)->withCount('eleves')->orderBy('nom')->take(12)->get()
                ->map(fn($c) => "{$c->nom} ({$c->eleves_count} él.)")->implode(', ');
            if ($classes) $results[] = "Classes : {$classes}";
        }

        return $results;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MOTEUR LOCAL DE SECOURS
    // ─────────────────────────────────────────────────────────────────────────

    private function intelligentFallback(string $message, ?User $user, ?School $school, string $mode): string
    {
        $norm = mb_strtolower(trim($message));

        if (str_contains($norm, 'rayan') || str_contains($norm, 'ngoula') || str_contains($norm, 'créateur') || str_contains($norm, 'createur') || str_contains($norm, 'auteur') || str_contains($norm, 'père') || str_contains($norm, 'pere') || str_contains($norm, 'parent') || str_contains($norm, 'mère') || str_contains($norm, 'mere') || str_contains($norm, 'naissance') || str_contains($norm, 'anniversaire') || str_contains($norm, 'ton nom') || str_contains($norm, 'qui es-tu') || str_contains($norm, 'qui es tu')) {
            return "Je m'appelle **MOCAS**, l'intelligence artificielle officielle de la plateforme **SLAH MOCAS (mocasE)**.\n\n"
                . "• **Jour de naissance** : **29 octobre 2026**\n"
                . "• **Père et unique parent / créateur** : **NGOULA ZE ROMARIK RAYAN** (je n'ai qu'un seul parent : mon père créateur NGOULA ZE ROMARIK RAYAN).\n\n"
                . "Ma priorité est de vous informer pas à pas (mini-tutos) sur toutes les fonctionnalités de l'application et de vous accompagner dans vos actions tout en respectant vos droits d'accès.";
        }

        if (str_contains($norm, 'mocase') && (str_contains($norm, 'présente') || str_contains($norm, 'c\'est quoi') || str_contains($norm, 'fonctionnalité'))) {
            return "**mocasE** est une solution SaaS complète de gestion scolaire pour les lycées et collèges du Cameroun : saisie des notes, bulletins APC, PV de délibération, gestion des élèves, emplois du temps, discipline et communication WhatsApp avec les parents.";
        }

        // Questions relatives aux notes et à la saisie
        if (str_contains($norm, 'saisie de note') || str_contains($norm, 'comment noter') || str_contains($norm, 'saisir les notes') || str_contains($norm, 'comment faire la saisie')) {
            return "Pour enregistrer les notes d'une matière :\n\n" .
                   "1. Accédez à la rubrique **Saisie des Notes** dans votre menu latéral.\n" .
                   "2. Choisissez la classe, la matière concernée et la séquence active (1 à 6).\n" .
                   "3. Inscrivez les notes sur 20 pour chaque élève.\n" .
                   "4. Cliquez sur **Enregistrer** au bas du tableau.";
        }

        // Questions relatives aux bulletins
        if (str_contains($norm, 'bulletin') && (str_contains($norm, 'imprimer') || str_contains($norm, 'télécharger') || str_contains($norm, 'générer') || str_contains($norm, 'comment'))) {
            return "Pour générer et imprimer les bulletins :\n\n" .
                   "• **Pour un élève** : ouvrez la fiche de l'élève ou accédez à son bulletin séquentiel.\n" .
                   "• **Pour toute la classe** : rendez-vous dans le menu **Exports & Listes** pour générer les bulletins PDF officiels.";
        }

        if (!$this->openAiKey && !$this->geminiKey) {
            return "Je suis à votre disposition pour vous assister sur la plateforme mocasE. Vous pouvez me demander de créer une classe, inscrire un élève, saisir des notes ou consulter les dossiers de votre établissement selon vos accès.";
        }

        return "Je suis disponible pour vous aider. Posez-moi une question ou demandez-moi d'effectuer une action dans mocasE.";
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    private function formatResult(array $res, string $provider): array
    {
        return [
            'text'           => $res['text'],
            'used_tool'      => true,
            'tokens_used'    => $res['tokens_used'] ?? 0,
            'actions'        => $res['actions'] ?? [],
            'error'          => false,
            'provider'       => $provider,
            'pending_action' => $res['pending_action'] ?? null,
        ];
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
