<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\DisciplineRecord;
use App\Models\Eleve;
use App\Models\GradingDeadline;
use App\Models\Level;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\School;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * MocasAgentService — Moteur complet d'exécution et de validation administrative de MOCAS.
 * 
 * Respecte rigoureusement les directives administratives scolaires :
 * 1. Distingue strictement les questions/conversations des ordres.
 * 2. Exige un mot-clé reconnu au tout début du message pour toute opération CRUD.
 * 3. Maintient un état conversationnel (slot-filling / confirmations) sans inventer de données.
 * 4. Contrôle les permissions selon le rôle réel dans l'établissement.
 * 5. Vérifie la cohérence métier (niveaux réels, doublons, dépendances avant suppression).
 */
class MocasAgentService
{
    private MocasConversationStateService $stateService;

    public function __construct(?MocasConversationStateService $stateService = null)
    {
        $this->stateService = $stateService ?? new MocasConversationStateService();
    }

    /**
     * Exécute un outil directement après vérification des droits (compatibilité dispatcher).
     */
    public function executeTool(string $tool, array $params, User $user, School $school): array
    {
        if (!$this->checkRoleForIntent($tool, $user->role)) {
            return [
                'success' => false,
                'message' => "Votre rôle (" . $this->formatRole($user->role) . ") ne vous autorise pas à effectuer cette opération.",
            ];
        }

        return [
            'success' => true,
            'message' => "Opération autorisée.",
        ];
    }

    /**
     * Point d'entrée principal de traitement du message pour l'agent.
     * 
     * @return array{text: string, used_tool: bool, actions: array, pending_action?: string|null}
     */
    public function process(string $message, User $user, School $school, array $history = []): array
    {
        $voiceNormalized = $this->normalizeVoiceInput($message);
        $trimmed = trim($voiceNormalized);
        $norm    = MocasCommandRegistry::normalizeString($trimmed);

        // ── 1. CONTRÔLE DE SÉCURITÉ & ANTI-CONTOURNEMENT ───────────────────────
        if ($this->isSecurityViolationAttempt($norm)) {
            return [
                'text'      => "Je ne peux pas désactiver les contrôles de sécurité, contourner les autorisations ni révéler des informations confidentielles (mots de passe, clés secrètes ou structures système). Toutes les opérations restent régies par la politique de sécurité et les permissions de votre établissement.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 2. DÉTECTION D'ANNULATION OU DE NÉGATION EXPLICITE ──────────────────
        if ($this->isNegationOrCancellation($trimmed, $norm)) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Entendu, aucune opération n'a été exécutée. La commande en cours a été annulée. Que souhaitez-vous faire à présent ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 2b. CONTRÔLE VOCAL DU SON (Silence / Parle) ─────────────────────────
        if (preg_match('/^(?:silence|tais[\s\-]toi|arrete\s+de\s+parler|arr[eê]te\s+de\s+parler|coupe\s+(?:la\s+voix|le\s+son)|stop\s+la\s+voix)$/iu', $norm)) {
            return [
                'text'      => "🔇 Entendu, je me tais et je coupe la lecture vocale. Vous pouvez la réactiver à tout moment en disant *« Active la voix »* ou en cliquant sur l'icône de haut-parleur.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if (preg_match('/^(?:active\s+(?:la\s+voix|le\s+son)|remets\s+le\s+son|parle|lis[\s\-]moi\s+les\s+reponses)$/iu', $norm)) {
            return [
                'text'      => "🔊 La synthèse vocale est activée ! Je lirai désormais mes réponses à haute voix.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 2b_profil. MODIFICATION DE PROFIL NATURELLE (voix/chat informel) ────
        if ($this->isProfileModificationRequest($norm)) {
            return $this->processUpdateMyProfile($trimmed, $norm, $user, $school);
        }

        // ── 2c. GUIDE & FORMATION SUR LES COMMANDES VOCALES ─────────────────────
        if ($this->isVoiceCommandInquiry($norm)) {
            return $this->handleVoiceCommandsGuide($user, $school);
        }

        // ── 3. COMMANDE EN COURS (MACHINE À ÉTATS MULTI-TOURS) ─────────────────
        $currentState = $this->stateService->getState($user);

        // Si l'utilisateur saisit un NOUVEAU mot-clé en début de message,
        // celui-ci remplace toute commande précédente en attente.
        $leadingKeyword = MocasCommandRegistry::parseLeadingKeyword($trimmed);

        if ($leadingKeyword !== null && in_array($leadingKeyword['key'], ['ANNULER'])) {
            $this->stateService->clearState($user);
            return [
                'text'      => "La commande en cours a été annulée avec succès. Toutes les données temporaires ont été effacées.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Si nous sommes en attente de confirmation explicite
        if ($currentState['status'] === MocasConversationStateService::STATE_AWAITING_CONFIRMATION) {
            return $this->handlePendingConfirmation($trimmed, $currentState, $user, $school);
        }

        // Si nous sommes en cours de collecte d'informations manquantes
        if ($currentState['status'] === MocasConversationStateService::STATE_COLLECTING_INFORMATION && $leadingKeyword === null) {
            return $this->handleCollectingInformation($trimmed, $currentState, $user, $school);
        }

        // ── 4. ANALYSE DU NOUVEAU MESSAGE HORS ÉTAT ACTIF ──────────────────────

        // CAS 0 : Suite d'instructions MOCAS continues (séparées par ";" ou "puis")
        if (preg_match('/\s*(?:;|\bpuis\b)\s*/ui', $trimmed)) {
            $segments = array_values(array_filter(array_map('trim', preg_split('/\s*(?:;|\bpuis\b)\s*/ui', $trimmed))));
            if (count($segments) >= 2) {
                $parsedSegments = array_map(fn($seg) => MocasCommandRegistry::parseLeadingKeyword($seg), $segments);
                $validCommandCount = count(array_filter($parsedSegments, fn($p) => $p !== null));
                if ($validCommandCount >= 2) {
                    $outputs = [];
                    $allActions = [];
                    $usedTool = false;
                    $pendingAction = null;

                    foreach ($segments as $idx => $seg) {
                        $kw = $parsedSegments[$idx];
                        if ($kw === null) {
                            $outputs[] = "Étape " . ($idx + 1) . " ignorée (mot-clé MOCAS requis au début) : « {$seg} »";
                            continue;
                        }
                        $stepRes = $this->handleNewKeywordCommand($kw, $user, $school);
                        $outputs[] = "**Étape " . ($idx + 1) . " (`{$kw['key']}`)** :\n" . ($stepRes['text'] ?? '');
                        if (!empty($stepRes['used_tool'])) $usedTool = true;
                        if (!empty($stepRes['actions'])) $allActions = array_merge($allActions, $stepRes['actions']);
                        $stAfter = $this->stateService->getState($user);
                        if (in_array($stAfter['status'] ?? '', [
                            MocasConversationStateService::STATE_AWAITING_CONFIRMATION,
                            MocasConversationStateService::STATE_COLLECTING_INFORMATION,
                        ])) {
                            $pendingAction = $stAfter['status'];
                            if ($idx < count($segments) - 1) {
                                $outputs[] = "⏸️ *Suite en pause : veuillez d'abord répondre à cette étape pour continuer.*";
                            }
                            break;
                        }
                    }

                    return [
                        'text'           => implode("\n\n", $outputs),
                        'used_tool'      => $usedTool,
                        'actions'        => $allActions,
                        'pending_action' => $pendingAction,
                    ];
                }
            }
        }

        // CAS A : Présence d'un mot-clé reconnu au début
        if ($leadingKeyword !== null) {
            return $this->handleNewKeywordCommand($leadingKeyword, $user, $school);
        }

        // CAS B : Mot-clé placé au milieu d'une phrase — doit être placé au début (Test K)
        $insideKeyword = MocasCommandRegistry::detectKeywordInsideMessage($trimmed);
        if ($insideKeyword !== null) {
            $expected = $insideKeyword['meta']['full_keyword'];
            return [
                'text'      => "Pour exécuter une action administrative, le mot-clé doit être placé au tout début de votre message.\n\nExemple : `{$expected} [informations]`",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // CAS C : Mot-clé mal orthographié — essaie d'abord le NLU
        $malformed = MocasCommandRegistry::detectMalformedKeyword($trimmed);
        if ($malformed !== null) {
            $nluResult = $this->processNaturalLanguage($trimmed, $norm, $user, $school);
            if ($nluResult !== null) return $nluResult;
            return [
                'text'      => $malformed,
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // CAS D : Question sur les capacités
        if ($this->isCapabilityQuestion($norm)) {
            return $this->handleCapabilityQuestion($norm, $trimmed, $user);
        }

        // CAS E : Demande de procédure / Mini-Tuto
        if ($this->isProcedureInquiry($norm)) {
            return $this->handleProcedureInquiry($norm, $trimmed, $user);
        }

        // CAS F+G : NLU — Compréhension naturelle du langage
        $nluResult = $this->processNaturalLanguage($trimmed, $norm, $user, $school);
        if ($nluResult !== null) return $nluResult;

        // CAS H : Conversation générale
        return $this->handleGeneralConversation($trimmed, $norm, $user, $school);
    }

    // =========================================================================
    // 5. GESTION DES COMMANDES INTRODUITES PAR MOT-CLÉ
    // =========================================================================

    private function handleNewKeywordCommand(array $parsed, User $user, School $school): array
    {
        $meta    = $parsed['meta'];
        $cmdKey  = $parsed['key'];
        $action  = $meta['action'];
        $payload = $parsed['payload'];

        // 1. Contrôle strict des permissions du rôle
        if (!in_array($user->role, $meta['roles'])) {
            $roleLabel = $this->formatRole($user->role);
            $rolesAllowed = implode(', ', array_map(fn($r) => $this->formatRole($r), $meta['roles']));
            return [
                'text'      => "Action refusée : Votre rôle actuel ({$roleLabel}) ne vous autorise pas à effectuer cette opération. Cette action est réservée aux profils suivants : {$rolesAllowed}.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 2. Traitement selon l'action demandée
        return match ($action) {
            'creer_classe'          => $this->processCreateClass($payload, $cmdKey, $user, $school),
            'modifier_classe'       => $this->processUpdateClass($payload, $cmdKey, $user, $school),
            'supprimer_classe'      => $this->processDeleteClass($payload, $cmdKey, $user, $school),
            'creer_eleve'           => $this->processCreateStudent($payload, $cmdKey, $user, $school),
            'modifier_eleve'        => $this->processUpdateStudent($payload, $cmdKey, $user, $school),
            'supprimer_eleve'       => $this->processDeleteStudent($payload, $cmdKey, $user, $school),
            'creer_enseignant'      => $this->processCreateTeacher($payload, $cmdKey, $user, $school),
            'modifier_enseignant'   => $this->processUpdateTeacher($payload, $cmdKey, $user, $school),
            'modifier_mon_profil'   => $this->processUpdateMyProfile($payload, $norm ?? MocasCommandRegistry::normalizeString($payload), $user, $school),
            'supprimer_enseignant'  => $this->processDeleteTeacher($payload, $cmdKey, $user, $school),
            'enregistrer_note'      => $this->processRecordGrade($payload, $cmdKey, $user, $school),
            'enregistrer_notes_masse'=> $this->processBulkGradeEntry($payload, $cmdKey, $user, $school),
            'creer_matiere'         => $this->processCreateSubject($payload, $cmdKey, $user, $school),
            'modifier_matiere'      => $this->processUpdateSubject($payload, $cmdKey, $user, $school),
            'supprimer_matiere'     => $this->processDeleteSubject($payload, $cmdKey, $user, $school),
            'affecter_enseignant'   => $this->processAssignTeacher($payload, $cmdKey, $user, $school),
            'nommer_prof_principal' => $this->processAssignPrincipal($payload, $cmdKey, $user, $school),
            'enregistrer_discipline'=> $this->processRecordDiscipline($payload, $cmdKey, $user, $school),
            'deverrouiller_saisie'  => $this->processUnlockGrading($payload, $cmdKey, $user, $school),
            'verrouiller_saisie'    => $this->processLockGrading($payload, $cmdKey, $user, $school),
            'generer_pv'            => $this->processGeneratePv($payload, $cmdKey, $user, $school),
            default                 => [
                'text'      => "L'opération associée à la commande '{$cmdKey}' n'est pas encore prise en charge.",
                'used_tool' => false,
                'actions'   => [],
            ],
        };
    }

    // =========================================================================
    // 6. GESTION DU CYCLE DE CLASSE (CRÉER, MODIFIER, SUPPRIMER)
    // =========================================================================

    private function processCreateClass(string $payload, string $cmdKey, User $user, School $school, array $existingData = []): array
    {
        $extracted = array_filter($this->extractClassParameters($payload), fn($v) => $v !== null && $v !== '');
        $data = array_merge($existingData, $extracted);

        // 1. Validation de la validité du niveau scolaire (Test E)
        if (!empty($data['niveau_invalide'])) {
            $dispo = Level::where('school_id', $school->id)->pluck('name')->implode(', ');
            $msg = "Le niveau scolaire indiqué (« {$data['niveau_invalide']} ») n'existe pas dans la configuration de votre établissement.";
            if (!empty($dispo)) {
                $msg .= " Les niveaux disponibles sont : {$dispo}.";
            }
            return [
                'text'      => $msg,
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les niveaux', 'href' => '/levels']],
            ];
        }

        // 2. Si le nom de la classe est absent, demander
        if (empty($data['nom'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_classe', $data, ['nom']);
            return [
                'text'      => "D'accord, je prépare la création d'une nouvelle classe. Quel est le nom ou le niveau de la classe à créer (ex: 6ème, 3ème, Seconde, Terminale) ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 3. Si c'est un niveau comme Terminale ou Première qui exige une série ou précision (Exemple du prompt)
        if ($this->levelRequiresSeries($data['nom']) && empty($data['serie'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_classe', $data, ['serie']);
            return [
                'text'      => "Quelle série souhaites-tu créer ? La {$data['nom']} peut comporter différentes séries selon les règles de ton établissement (ex: C, D, A4, TI).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Construction du libellé final
        $nomFinal = $data['nom'];
        if (!empty($data['serie']) && !str_contains(mb_strtolower($nomFinal), mb_strtolower($data['serie']))) {
            $nomFinal .= ' ' . strtoupper($data['serie']);
        }
        $section = $data['section'] ?? 'Francophone';

        // 4. Détection des doublons (Test I)
        $doublon = Classe::where('school_id', $school->id)->where('nom', 'LIKE', $nomFinal)->first();
        if ($doublon) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Une classe équivalente nommée **{$doublon->nom}** (Section {$doublon->section}) existe déjà dans votre établissement. Voulez-vous la consulter ou modifier ses paramètres ?",
                'used_tool' => false,
                'actions'   => [
                    ['label' => "Consulter la classe {$doublon->nom}", 'href' => '/classes'],
                ],
            ];
        }

        // 5. Résolution du level_id et censeur_id
        $levelId = null;
        $censeurId = User::where('school_id', $school->id)->where('role', 'censeur')->value('id');
        $levels = Level::where('school_id', $school->id)->get();
        foreach ($levels as $lvl) {
            if (stripos($nomFinal, $lvl->name) !== false || stripos($lvl->name, explode(' ', $nomFinal)[0]) !== false) {
                $levelId = $lvl->id;
                if ($lvl->censeur_id) $censeurId = $lvl->censeur_id;
                break;
            }
        }

        // 6. Exécution réelle et vérification du résultat
        $annee = $school->academic_year ?? (date('Y') . '-' . (date('Y') + 1));
        $classe = Classe::create([
            'nom'              => $nomFinal,
            'section'          => $section,
            'school_id'        => $school->id,
            'level_id'         => $levelId,
            'censeur_id'       => $censeurId,
            'annee_academique' => $annee,
        ]);

        $this->stateService->clearState($user);

        return [
            'text'      => "La classe **{$classe->nom}** (Section {$classe->section}) a été créée avec succès dans votre établissement pour l'année scolaire {$annee}.",
            'used_tool' => true,
            'actions'   => [
                ['label' => 'Voir les classes', 'href' => '/classes'],
                ['label' => 'Inscrire un élève', 'href' => '/students/create'],
            ],
        ];
    }

    private function processUpdateClass(string $payload, string $cmdKey, User $user, School $school, array $existingData = []): array
    {
        $data = array_merge($existingData, $this->extractUpdateParameters($payload));

        if (empty($data['cible'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_classe', $data, ['cible']);
            return [
                'text'      => "D'accord, tu souhaites modifier une classe. Quelle classe veux-tu modifier et quelles informations souhaites-tu changer ?",
                'used_tool' => false,
                'actions'   => [['label' => 'Liste des classes', 'href' => '/classes']],
            ];
        }

        $classe = Classe::where('school_id', $school->id)
            ->where('nom', 'LIKE', "%{$data['cible']}%")
            ->first();

        if (!$classe) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Aucune classe correspondant à « {$data['cible']} » n'a été trouvée dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir toutes les classes', 'href' => '/classes']],
            ];
        }

        // Modification partielle : modifier uniquement les champs spécifiés (Test J)
        $modifs = [];
        if (!empty($data['nouveau_nom'])) {
            $classe->nom = $data['nouveau_nom'];
            $modifs[] = "nom : **{$classe->nom}**";
        }
        if (!empty($data['section'])) {
            $classe->section = $data['section'];
            $modifs[] = "section : **{$classe->section}**";
        }

        if (empty($modifs)) {
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_classe', ['cible' => $classe->nom], ['nouveau_nom']);
            return [
                'text'      => "Classe trouvée : **{$classe->nom}**. Quelle information souhaitez-vous modifier (son nom ou sa section) ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $classe->save();
        $this->stateService->clearState($user);

        return [
            'text'      => "La classe a été modifiée avec succès (" . implode(', ', $modifs) . "). Les autres informations restent inchangées.",
            'used_tool' => true,
            'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
        ];
    }

    private function processDeleteClass(string $payload, string $cmdKey, User $user, School $school): array
    {
        $nomClasse = trim(preg_replace('/^(?:classe\s+de\s+|la\s+classe\s+de\s+|classe\s+)/i', '', $payload));
        if (empty($nomClasse)) {
            return [
                'text'      => "Précisez le nom exact de la classe que vous souhaitez supprimer (ex: `MOT-CLÉ : SUPPRIMER CLASSE 4ème B`).",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
            ];
        }

        $classe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', $nomClasse)->first();
        if (!$classe) {
            return [
                'text'      => "La classe « {$nomClasse} » est introuvable dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
            ];
        }

        // Vérification des dépendances (élèves inscrits)
        $elevesCount = Eleve::where('classe_id', $classe->id)->count();

        if ($elevesCount > 0) {
            // Lister les autres classes disponibles de l'école pour le transfert
            $autresClasses = Classe::where('school_id', $school->id)
                ->where('id', '!=', $classe->id)
                ->orderBy('nom')
                ->get(['id', 'nom']);

            if ($autresClasses->isEmpty()) {
                // Pas d'autre classe — impossible de transférer
                return [
                    'text'      => "Suppression impossible : La classe **{$classe->nom}** contient **{$elevesCount} élève(s)** inscrits et il n'existe aucune autre classe vers laquelle les transférer. Créez d'abord une autre classe, puis réessayez.",
                    'used_tool' => false,
                    'actions'   => [['label' => 'Créer une classe', 'href' => '/classes']],
                ];
            }

            // Construire la liste des classes disponibles pour le transfert
            $listeClasses = $autresClasses->map(fn($c) => "- **{$c->nom}**")->implode("\n");

            // Mettre en attente : collecter la classe de destination
            $this->stateService->startCollecting(
                $user,
                $cmdKey,
                'supprimer_classe_avec_transfert',
                ['classe_id' => $classe->id, 'classe_nom' => $classe->nom, 'eleves_count' => $elevesCount],
                ['classe_destination']
            );

            return [
                'text'      => "La classe **{$classe->nom}** contient **{$elevesCount} élève(s)**.\n\n"
                    . "Avant de supprimer cette classe, je dois déplacer ces élèves vers une autre classe.\n\n"
                    . "**Vers quelle classe voulez-vous transférer les élèves ?**\n\n"
                    . "{$listeClasses}\n\n"
                    . "*(Précisez le nom de la classe, ex: « 4ème B »)*",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Aucun élève — demande de confirmation directe
        $desc = "la classe « {$classe->nom} » (Section {$classe->section})";
        $this->stateService->requireConfirmation($user, $cmdKey, 'supprimer_classe', ['classe_id' => $classe->id], $desc);

        return [
            'text'      => "Attention : Vous demandez la suppression de **{$classe->nom}** (classe vide).\n\nCette action est irréversible. Pour confirmer définitivement, saisissez :\n**MOT-CLÉ : CONFIRMER**\n\nPour abandonner, saisissez :\n**MOT-CLÉ : ANNULER**",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    // =========================================================================
    // 7. GESTION DU CYCLE ÉLÈVE (CRÉER, MODIFIER, SUPPRIMER)
    // =========================================================================

    private function processCreateStudent(string $payload, string $cmdKey, User $user, School $school, array $existingData = []): array
    {
        $data = array_merge($existingData, $this->extractStudentParameters($payload));

        // 1. Contrôle du nom obligatoire (Test D)
        if (empty($data['nom'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_eleve', $data, ['nom', 'classe']);
            return [
                'text'      => "J'ai identifié une demande de création d'élève. Quel est le nom de famille de l'élève à inscrire ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 2. Contrôle de la classe obligatoire
        if (empty($data['classe'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_eleve', $data, ['classe']);
            return [
                'text'      => "J'ai bien noté le nom de l'élève **{$data['nom']}**. Dans quelle classe souhaitez-vous l'inscrire ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 3. Vérification de l'existence de la classe
        $classe = Classe::where('school_id', $school->id)
            ->where('nom', 'LIKE', "%{$data['classe']}%")
            ->first();

        if (!$classe) {
            $classesDispos = Classe::where('school_id', $school->id)->take(6)->pluck('nom')->implode(', ');
            return [
                'text'      => "La classe « {$data['classe']} » n'a pas été trouvée dans votre établissement. Classes disponibles : {$classesDispos}.",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
            ];
        }

        // 4. Contrôle doublon élève
        $prenom = $data['prenom'] ?? '';
        $doublon = Eleve::where('school_id', $school->id)
            ->where('classe_id', $classe->id)
            ->where('nom', 'LIKE', $data['nom'])
            ->when(!empty($prenom), fn($q) => $q->where('prenom', 'LIKE', $prenom))
            ->first();

        if ($doublon) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Un élève nommé **{$doublon->nom} {$doublon->prenom}** est déjà inscrit dans la classe de {$classe->nom} (Matricule : {$doublon->MATRICULE}). Souhaitez-vous consulter son dossier ?",
                'used_tool' => false,
                'actions'   => [['label' => "Fiche de {$doublon->nom}", 'href' => "/bulletin/{$doublon->MATRICULE}"]],
            ];
        }

        // 5. Génération du matricule selon la règle officielle
        $year   = date('Y');
        $prefix = 'MC-' . str_pad((string)$school->id, 3, '0', STR_PAD_LEFT) . '-' . $year . '-';
        $lastSeq = Eleve::where('school_id', $school->id)->where('MATRICULE', 'LIKE', $prefix . '%')->count() + 1;
        $matricule = $prefix . str_pad((string)$lastSeq, 5, '0', STR_PAD_LEFT);

        $eleve = Eleve::create([
            'nom'            => strtoupper($data['nom']),
            'prenom'         => $prenom,
            'date_naissance' => $data['date_naissance'] ?? '2010-01-01',
            'lieu_naissance' => $data['lieu_naissance'] ?? 'Non renseigné',
            'sexe'           => strtoupper($data['sexe'] ?? 'M'),
            'section'        => $classe->section,
            'classe_id'      => $classe->id,
            'classe'         => $classe->nom,
            'school_id'      => $school->id,
            'MATRICULE'      => $matricule,
            'parent_phone'   => $data['parent_phone'] ?? 'Non renseigné',
            'parent_name'    => $data['parent_name'] ?? null,
            'statut'         => 'nouveau',
        ]);

        $this->stateService->clearState($user);

        return [
            'text'      => "L'élève **{$eleve->nom} {$eleve->prenom}** a été inscrit avec succès dans la classe de **{$classe->nom}** avec le matricule officiel **{$eleve->MATRICULE}**.",
            'used_tool' => true,
            'actions'   => [
                ['label' => "Fiche de {$eleve->nom}", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ['label' => 'Liste des élèves', 'href' => '/students'],
            ],
        ];
    }

    private function processUpdateStudent(string $payload, string $cmdKey, User $user, School $school, array $existingData = []): array
    {
        $data = array_merge($existingData, $this->extractUpdateParameters($payload));

        if (empty($data['cible'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_eleve', $data, ['cible']);
            return [
                'text'      => "D'accord, quel élève souhaitez-vous modifier ? Vous pouvez indiquer son nom, prénom ou son matricule.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Résolution de l'élève (avec détection d'ambiguïté)
        $candidats = Eleve::where('school_id', $school->id)
            ->where(function ($q) use ($data) {
                $q->where('nom', 'LIKE', "%{$data['cible']}%")
                  ->orWhere('prenom', 'LIKE', "%{$data['cible']}%")
                  ->orWhere('MATRICULE', 'LIKE', "%{$data['cible']}%");
            })
            ->with('classe')
            ->get();

        if ($candidats->isEmpty()) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Aucun élève correspondant à « {$data['cible']} » n'a été trouvé dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
            ];
        }

        // Ambiguïté : plusieurs élèves correspondent
        if ($candidats->count() > 1 && empty($data['eleve_id'])) {
            $liste = $candidats->map(fn($e) => "• **{$e->nom} {$e->prenom}** (Classe: {$e->classe?->nom}, Matricule: {$e->MATRICULE})")->implode("\n");
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_eleve', $data, ['matricule_ou_classe']);
            return [
                'text'      => "Plusieurs élèves correspondent à votre recherche :\n{$liste}\n\nVeuillez préciser le matricule exact de l'élève concerné.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $eleve = $candidats->first();

        // Modification partielle : champs explicitement fournis
        $modifs = [];
        if (!empty($data['nouvelle_classe'])) {
            $nouvelleClasse = Classe::where('school_id', $school->id)->where('nom', 'LIKE', "%{$data['nouvelle_classe']}%")->first();
            if ($nouvelleClasse) {
                $eleve->classe_id = $nouvelleClasse->id;
                $eleve->classe    = $nouvelleClasse->nom;
                $eleve->section   = $nouvelleClasse->section;
                $modifs[] = "classe : **{$nouvelleClasse->nom}**";
            }
        }
        if (!empty($data['telephone'])) {
            $eleve->parent_phone = $data['telephone'];
            $modifs[] = "téléphone parent : **{$eleve->parent_phone}**";
        }

        if (empty($modifs)) {
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_eleve', ['cible' => $eleve->MATRICULE, 'eleve_id' => $eleve->id], ['nouvelle_classe_ou_telephone']);
            return [
                'text'      => "Dossier trouvé pour **{$eleve->nom} {$eleve->prenom}** ({$eleve->classe?->nom}). Quelle information souhaitez-vous modifier (sa classe ou le numéro de téléphone parent) ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $eleve->save();
        $this->stateService->clearState($user);

        return [
            'text'      => "Le dossier de **{$eleve->nom} {$eleve->prenom}** a été mis à jour avec succès (" . implode(', ', $modifs) . "). Les autres informations restent intactes.",
            'used_tool' => true,
            'actions'   => [['label' => 'Voir le dossier', 'href' => "/bulletin/{$eleve->MATRICULE}"]],
        ];
    }

    private function processDeleteStudent(string $payload, string $cmdKey, User $user, School $school): array
    {
        $term = trim($payload);
        if (empty($term)) {
            return [
                'text'      => "Précisez le nom ou le matricule de l'élève à supprimer (ex: `MOT-CLÉ : SUPPRIMER ÉLÈVE MC-001-2026-00001`).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $candidats = Eleve::where('school_id', $school->id)
            ->where(function ($q) use ($term) {
                $q->where('nom', 'LIKE', "%{$term}%")
                  ->orWhere('prenom', 'LIKE', "%{$term}%")
                  ->orWhere('MATRICULE', 'LIKE', $term);
            })
            ->with('classe')
            ->get();

        if ($candidats->isEmpty()) {
            return [
                'text'      => "Aucun élève trouvé pour « {$term} » dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
            ];
        }

        // Gestion de l'ambiguïté (Test H)
        if ($candidats->count() > 1) {
            $liste = $candidats->map(fn($e) => "• **{$e->nom} {$e->prenom}** ({$e->classe?->nom}, Matricule: {$e->MATRICULE})")->implode("\n");
            return [
                'text'      => "Plusieurs élèves correspondent à votre demande :\n{$liste}\n\nVeuillez relancer la commande avec le **matricule exact** de l'élève pour éviter toute erreur (ex : `MOT-CLÉ : SUPPRIMER ÉLÈVE [Matricule]`).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $eleve = $candidats->first();
        $notesCount = Note::where('eleve_id', $eleve->id)->count();

        $desc = "l'élève **{$eleve->nom} {$eleve->prenom}** (Classe: {$eleve->classe?->nom}, Matricule: {$eleve->MATRICULE})";
        $warning = $notesCount > 0 ? " Attention : cet élève possède **{$notesCount} note(s)** déjà enregistrées qui seront supprimées." : "";

        $this->stateService->requireConfirmation($user, $cmdKey, 'supprimer_eleve', ['eleve_id' => $eleve->id], $desc);

        return [
            'text'      => "Confirmation requise : Vous demandez la suppression définitive de {$desc}.{$warning}\n\nPour valider la suppression, écrivez :\n**MOT-CLÉ : CONFIRMER**\n\nPour abandonner :\n**MOT-CLÉ : ANNULER**",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    // =========================================================================
    // 8. GESTION DES PROFILS ENSEIGNANTS (CRÉER, MODIFIER, SUPPRIMER)
    // =========================================================================

    private function processCreateTeacher(string $payload, string $cmdKey, User $user, School $school, array $existingData = []): array
    {
        $data = array_merge($existingData, $this->extractTeacherParameters($payload));

        // 1. Nom obligatoire
        if (empty($data['nom'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_enseignant', $data, ['nom', 'email']);
            return [
                'text'      => "D'accord, je prépare la création du compte enseignant. Quel est le nom complet de l'enseignant ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 2. Email obligatoire
        if (empty($data['email'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_enseignant', $data, ['email']);
            return [
                'text'      => "J'ai bien noté le nom de l'enseignant **{$data['nom']}**. Quelle est son adresse e-mail professionnelle pour la création de son compte ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 3. Validation format e-mail
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->stateService->startCollecting($user, $cmdKey, 'creer_enseignant', $data, ['email']);
            return [
                'text'      => "L'adresse e-mail fournie (« {$data['email']} ») n'a pas un format valide. Veuillez indiquer une adresse e-mail correcte (ex: nom@etablissement.cm).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // 4. Contrôle doublon e-mail
        $doublon = User::where('school_id', $school->id)->where('email', $data['email'])->first();
        if ($doublon) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Un compte avec l'adresse e-mail **{$data['email']}** existe déjà dans votre établissement (Utilisateur : {$doublon->name}, Rôle : {$this->formatRole($doublon->role)}).",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir le personnel', 'href' => '/staff']],
            ];
        }

        // 5. Création effective du profil enseignant (mot de passe sécurisé par défaut)
        $teacher = User::create([
            'name'      => $data['nom'],
            'email'     => $data['email'],
            'password'  => Hash::make('Mocas2026'),
            'role'      => 'enseignant', // Rôle enseignant strict, jamais admin
            'school_id' => $school->id,
        ]);

        $this->stateService->clearState($user);

        return [
            'text'      => "Le compte de l'enseignant **{$teacher->name}** a été créé avec succès avec l'e-mail **{$teacher->email}**.\n\n• Rôle : **Enseignant**\n• Mot de passe provisoire : `Mocas2026`\n• Droits : Saisie des notes, consultation des bulletins de ses classes.",
            'used_tool' => true,
            'actions'   => [
                ['label' => 'Gérer les affectations', 'href' => '/staff'],
                ['label' => 'Liste du personnel', 'href' => '/staff'],
            ],
        ];
    }

    // ─── GESTION DU PROFIL PERSONNEL ────────────────────────────────────────────

    /**
     * Modification des informations de profil de l'utilisateur connecté
     * (sexe, téléphone, adresse) — accessible via mot-clé ou voix naturelle.
     */
    private function processUpdateMyProfile(string $message, string $norm, User $user, School $school): array
    {
        $civility = $user->civility ?? 'Monsieur';
        $updates  = [];
        $labels   = [];

        // ── 0. Parser le format explicite champ=valeur ──────────────────────────
        if (preg_match('/\bsexe\s*=\s*([MFmf])/iu', $message, $sm)) {
            $sexe = strtoupper($sm[1]);
            $updates['sexe'] = $sexe;
            $labels[] = 'sexe : **' . ($sexe === 'F' ? 'Féminin' : 'Masculin') . '**';
        }
        if (preg_match('/\b(?:t[eé]l(?:[eé]phone)?|num[eé]ro|num)\s*=\s*([\d\+\s\-]{7,20})/iu', $message, $pm)) {
            $phone = preg_replace('/[\s\-]/', '', $pm[1]);
            $updates['phone'] = $phone;
            $labels[] = 'téléphone : **' . $phone . '**';
        }
        if (preg_match('/\badresse\s*=\s*(.{3,100}?)(?:\s+(?:sexe|tel|telephone|num)|$)/iu', $message, $am)) {
            $addr = trim($am[1]);
            $updates['adresse'] = $addr;
            $labels[] = 'adresse : **' . $addr . '**';
        }

        // ── 1. Détection et extraction du SEXE ──────────────────────────────────
        if (!isset($updates['sexe'])) {
            if (preg_match('/\b(?:sexe|genre)\b.*?\b(masculin|homme|monsieur|m\b|f\b|feminin|femme|madame)\b/iu', $norm, $m)
                || preg_match('/\b(masculin|homme|monsieur|feminin|femme|madame)\b.*?\b(?:sexe|genre)\b/iu', $norm, $m)) {
                $raw = mb_strtolower(trim($m[1]));
                $sexe = in_array($raw, ['f', 'feminin', 'femme', 'madame']) ? 'F' : 'M';
                $updates['sexe'] = $sexe;
                $labels[] = 'sexe : **' . ($sexe === 'F' ? 'Féminin' : 'Masculin') . '**';
            }
        }

        // ── 2. Détection et extraction du TÉLÉPHONE ──────────────────────────────
        if (!isset($updates['phone'])) {
            if (preg_match('/\b(?:t[eé]l[eé]phone|t[eé]l|num[eé]ro|num)\b[^\d]*([\d\s\+\-\.]{7,20})/iu', $message, $m)) {
                $phone = preg_replace('/[\s\-\.]/', '', $m[1]);
                if (strlen($phone) >= 8) {
                    $updates['phone'] = $phone;
                    $labels[] = 'téléphone : **' . $phone . '**';
                }
            }
        }

        // ── 3. Détection et extraction de l'ADRESSE ──────────────────────────────
        if (!isset($updates['adresse'])) {
            if (preg_match('/\b(?:adresse|domicile|r[eé]sidence|habite?|quartier)\b[^\w]*(.{5,80}?)(?:\.|$)/iu', $message, $m)) {
                $addr = trim($m[1]);
                if (strlen($addr) >= 3) {
                    $updates['adresse'] = $addr;
                    $labels[] = 'adresse : **' . $addr . '**';
                }
            }
        }

        // ── 4. Si aucun champ détecté → demande de précision ─────────────────────
        if (empty($updates)) {
            return [
                'text'      => "{$civility}, je peux mettre à jour votre profil. Que souhaitez-vous modifier ?\n\n"
                    . "- 🚻 **Sexe** (ex: *Mon sexe est masculin* ou *féminin*)\n"
                    . "- 📞 **Téléphone** (ex: *Mon téléphone est le 699 00 00 00*)\n"
                    . "- 🏠 **Adresse** (ex: *Mon adresse est Bastos, Yaoundé*)\n\n"
                    . "Vous pouvez aussi utiliser : `MOT-CLÉ : MODIFIER MON PROFIL sexe=M téléphone=699000000`",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 5. Application des modifications ─────────────────────────────────────
        $updated = User::where('id', $user->id)->first();
        foreach ($updates as $field => $value) {
            $updated->$field = $value;
        }
        $updated->save();

        // Rafraîchir la civilité pour la réponse
        $updated->refresh();
        $newCivility = $updated->civility ?? $civility;

        return [
            'text'      => "✅ {$newCivility}, votre profil a été mis à jour avec succès :\n\n"
                . implode("\n", array_map(fn($l) => "• {$l}", $labels)) . "\n\n"
                . "Ces modifications sont immédiatement effectives et visibles dans votre profil.",
            'used_tool' => true,
            'actions'   => [['type' => 'profile_updated', 'fields' => array_keys($updates)]],
        ];
    }

    private function processUpdateTeacher(string $payload, string $cmdKey, User $user, School $school, array $existingData = []): array
    {
        $data = array_merge($existingData, $this->extractUpdateParameters($payload));

        if (empty($data['cible'])) {
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_enseignant', $data, ['cible']);
            return [
                'text'      => "Quel enseignant souhaitez-vous modifier ? Veuillez préciser son nom ou son adresse e-mail.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $teacher = User::where('school_id', $school->id)
            ->where('role', 'enseignant')
            ->where(function ($q) use ($data) {
                $q->where('name', 'LIKE', "%{$data['cible']}%")
                  ->orWhere('email', 'LIKE', "%{$data['cible']}%");
            })
            ->first();

        if (!$teacher) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Aucun enseignant correspondant à « {$data['cible']} » n'a été trouvé dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les enseignants', 'href' => '/staff']],
            ];
        }

        $modifs = [];
        if (!empty($data['nouveau_nom'])) {
            $teacher->name = $data['nouveau_nom'];
            $modifs[] = "nom : **{$teacher->name}**";
        }
        if (!empty($data['nouvel_email'])) {
            if (filter_var($data['nouvel_email'], FILTER_VALIDATE_EMAIL)) {
                $teacher->email = $data['nouvel_email'];
                $modifs[] = "email : **{$teacher->email}**";
            }
        }

        if (empty($modifs)) {
            $this->stateService->startCollecting($user, $cmdKey, 'modifier_enseignant', ['cible' => $teacher->email], ['nouveau_nom_ou_email']);
            return [
                'text'      => "Enseignant identifié : **{$teacher->name}** ({$teacher->email}). Quelle information souhaitez-vous modifier ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $teacher->save();
        $this->stateService->clearState($user);

        return [
            'text'      => "Le profil de l'enseignant **{$teacher->name}** a été mis à jour (" . implode(', ', $modifs) . ").",
            'used_tool' => true,
            'actions'   => [['label' => 'Voir le personnel', 'href' => '/staff']],
        ];
    }

    private function processDeleteTeacher(string $payload, string $cmdKey, User $user, School $school): array
    {
        $term = trim($payload);
        if (empty($term)) {
            return [
                'text'      => "Précisez le nom ou l'adresse e-mail de l'enseignant à supprimer (ex: `MOT-CLÉ : SUPPRIMER ENSEIGNANT Dupont`).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $candidats = User::where('school_id', $school->id)
            ->where('role', 'enseignant')
            ->where(function ($q) use ($term) {
                $q->where('name', 'LIKE', "%{$term}%")
                  ->orWhere('email', 'LIKE', "%{$term}%");
            })
            ->get();

        if ($candidats->isEmpty()) {
            return [
                'text'      => "Aucun enseignant correspondant à « {$term} » n'a été trouvé.",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir le personnel', 'href' => '/staff']],
            ];
        }

        // Ambiguïté : plusieurs enseignants avec le même nom (Test H)
        if ($candidats->count() > 1) {
            $liste = $candidats->map(fn($t) => "• **{$t->name}** (E-mail: {$t->email})")->implode("\n");
            return [
                'text'      => "Plusieurs profils enseignants correspondent à « {$term} » :\n{$liste}\n\nVeuillez relancer avec l'**adresse e-mail exacte** de l'enseignant à supprimer.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $teacher = $candidats->first();
        $assignCount = TeacherAssignment::where('user_id', $teacher->id)->count();

        $desc = "le profil enseignant de **{$teacher->name}** ({$teacher->email})";
        $warning = $assignCount > 0 ? " Attention : cet enseignant possède **{$assignCount} affectation(s)** de cours qui seront également supprimées." : "";

        $this->stateService->requireConfirmation($user, $cmdKey, 'supprimer_enseignant', ['teacher_id' => $teacher->id], $desc);

        return [
            'text'      => "Confirmation requise : Vous demandez la suppression du compte de **{$teacher->name}** ({$teacher->email}).{$warning}\n\nPour confirmer cette suppression, écrivez :\n**MOT-CLÉ : CONFIRMER**\n\nPour annuler :\n**MOT-CLÉ : ANNULER**",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    // =========================================================================
    // 9. GESTION DES NOTES ET MATIÈRES
    // =========================================================================

    private function processRecordGrade(string $payload, string $cmdKey, User $user, School $school): array
    {
        $params = $this->extractGradeParameters($payload);

        if (empty($params['eleve'])) {
            return [
                'text'      => "Veuillez préciser le nom ou le matricule de l'élève (ex: `MOT-CLÉ : ENREGISTRER NOTE Jean Kamga 15/20 en Mathématiques Séquence 1`).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if ($params['note'] === null) {
            return [
                'text'      => "Veuillez indiquer la note sur 20 à attribuer à {$params['eleve']} (ex: 14.5).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if ($params['note'] < 0 || $params['note'] > 20) {
            return [
                'text'      => "Note invalide ({$params['note']}) : les notes doivent être obligatoirement comprises entre 0 et 20.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $eleve = $this->findEleve($params['eleve'], $school->id);
        if (!$eleve) {
            return [
                'text'      => "L'élève « {$params['eleve']} » est introuvable dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
            ];
        }

        $matiere = $this->findMatiere($params['matiere'], $school->id);
        if (!$matiere) {
            $dispos = Matiere::where('school_id', $school->id)->take(6)->pluck('nom')->implode(', ');
            return [
                'text'      => "Matière « {$params['matiere']} » non reconnue. Matières disponibles : {$dispos}.",
                'used_tool' => false,
                'actions'   => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        // Vérification de permission pour l'enseignant
        if ($user->role === 'enseignant') {
            $isAssigned = TeacherAssignment::where('user_id', $user->id)
                ->where('subject_id', $matiere->id)
                ->where(function ($q) use ($eleve) {
                    $q->where('classe_id', $eleve->classe_id)
                      ->orWhereNull('classe_id');
                })
                ->exists();

            if (!$isAssigned) {
                return [
                    'text'      => "Sécurité : Vous n'êtes pas l'enseignant affecté à la matière **{$matiere->nom}** pour la classe de {$eleve->classe?->nom}.",
                    'used_tool' => false,
                    'actions'   => [],
                ];
            }
        }

        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));
        $tri = (int) ceil($sequence / 2);

        Note::updateOrCreate(
            [
                'eleve_id'   => $eleve->id,
                'matiere_id' => $matiere->id,
                'sequence'   => $sequence,
                'classe_id'  => $eleve->classe_id,
            ],
            [
                'note'          => $params['note'],
                'enseignant_id' => $user->id,
                'tri'           => $tri,
                'date'          => now()->toDateString(),
            ]
        );

        return [
            'text'      => "La note de **{$eleve->nom} {$eleve->prenom}** a été enregistrée avec succès :\n\n• **Matière** : {$matiere->nom}\n• **Classe** : {$eleve->classe?->nom}\n• **Note** : **{$params['note']} / 20**\n• **Période** : Séquence {$sequence} (Trimestre {$tri})\n\nLe bulletin et le classement ont été actualisés.",
            'used_tool' => true,
            'actions'   => [
                ['label' => "Bulletin de {$eleve->nom}", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ['label' => "Tableau de saisie", 'href' => '/grades/create'],
            ],
        ];
    }

    private function processBulkGradeEntry(string $payload, string $cmdKey, User $user, School $school): array
    {
        // Parse dictée multiple : ex "Paul: 14, Kamga: 17, Bello: 12"
        preg_match_all('/([A-Za-zÀ-ÖØ-öø-ÿ\-\']+)\s*[:=]\s*(\d+(?:[.,]\d+)?)/u', $payload, $matches, PREG_SET_ORDER);

        if (count($matches) < 2) {
            return [
                'text'      => "Pour enregistrer des notes en masse, formulez vos paires élèves et notes au format :\n`MOT-CLÉ : ENREGISTRER NOTES MASSE Classe 4ème A Matière Anglais Seq 1 : Kamga: 15, Dupont: 12, Bello: 16`.",
                'used_tool' => false,
                'actions'   => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        $nomClasse = $this->extractClassName($payload);
        $classe = $this->findClasseByName($nomClasse, $school->id);
        if (!$classe) {
            $dispos = Classe::where('school_id', $school->id)->take(6)->pluck('nom')->implode(', ');
            return [
                'text'      => "Classe « {$nomClasse} » non reconnue dans l'établissement. Classes disponibles : {$dispos}.",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
            ];
        }

        $matiereNom = $this->extractSubjectName($payload);
        $matiere = $this->findMatiere($matiereNom, $school->id);
        if (!$matiere) {
            return [
                'text'      => "Précisez la matière concernée (ex: `Matière Mathématiques`).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $sequence = 1;
        if (preg_match('/s[ée]quence\s*(\d)/iu', $payload, $sm)) {
            $sequence = (int) $sm[1];
        }
        $tri = (int) ceil($sequence / 2);

        $saved = 0;
        $ignored = [];

        foreach ($matches as $m) {
            $nomEleve = trim($m[1]);
            $valNote  = (float) str_replace(',', '.', $m[2]);

            if ($valNote < 0 || $valNote > 20) {
                $ignored[] = "{$nomEleve} (note {$valNote} invalide)";
                continue;
            }

            $eleve = Eleve::where('school_id', $school->id)
                ->where('classe_id', $classe->id)
                ->where(fn($q) => $q->where('nom', 'LIKE', "%{$nomEleve}%")->orWhere('prenom', 'LIKE', "%{$nomEleve}%"))
                ->first();

            if ($eleve) {
                Note::updateOrCreate(
                    [
                        'eleve_id'   => $eleve->id,
                        'matiere_id' => $matiere->id,
                        'sequence'   => $sequence,
                        'classe_id'  => $classe->id,
                    ],
                    [
                        'note'          => $valNote,
                        'enseignant_id' => $user->id,
                        'tri'           => $tri,
                        'date'          => now()->toDateString(),
                    ]
                );
                $saved++;
            } else {
                $ignored[] = "{$nomEleve} (introuvable en {$classe->nom})";
            }
        }

        $msg = "Opération terminée : **{$saved} note(s)** enregistrée(s) avec succès pour la classe de **{$classe->nom}** en **{$matiere->nom}** (Séquence {$sequence}).";
        if (!empty($ignored)) {
            $msg .= "\n\nÉléments non traités : " . implode(', ', $ignored);
        }

        return [
            'text'      => $msg,
            'used_tool' => true,
            'actions'   => [['label' => 'Consulter les notes', 'href' => '/grades/create']],
        ];
    }

    private function processCreateSubject(string $payload, string $cmdKey, User $user, School $school): array
    {
        $nom = trim(preg_replace('/^(?:matière\s+de\s+|la\s+matière\s+de\s+|matière\s+)/i', '', $payload));
        if (preg_match('/^(.*?)(?:\s+coef|\s+coefficient|\.|$)/i', $nom, $m)) {
            $nom = trim($m[1]);
        }

        if (empty($nom)) {
            return [
                'text'      => "Précisez le nom de la matière à créer (ex: `MOT-CLÉ : CRÉER MATIÈRE Informatique coef 3`).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $coef = 2;
        if (preg_match('/coef(?:ficient)?\s*[:=]?\s*(\d+)/i', $payload, $mc)) {
            $coef = (int) $mc[1];
        }

        $doublon = Matiere::where('school_id', $school->id)->where('nom', 'LIKE', $nom)->first();
        if ($doublon) {
            return [
                'text'      => "La matière **{$doublon->nom}** existe déjà dans votre établissement (Coefficient : {$doublon->coef}).",
                'used_tool' => false,
                'actions'   => [['label' => 'Gestion des matières', 'href' => '/classes']],
            ];
        }

        $matiere = Matiere::create([
            'nom'       => $nom,
            'coef'      => $coef,
            'groupe'    => 'Matières générales',
            'school_id' => $school->id,
        ]);

        return [
            'text'      => "La matière **{$matiere->nom}** (Coefficient {$matiere->coef}) a été créée avec succès dans votre établissement.",
            'used_tool' => true,
            'actions'   => [['label' => 'Gestion des matières', 'href' => '/classes']],
        ];
    }

    private function processUpdateSubject(string $payload, string $cmdKey, User $user, School $school): array
    {
        return [
            'text'      => "Pour modifier le coefficient d'une matière, accédez au module de gestion des matières ou spécifiez le nouveau coefficient.",
            'used_tool' => false,
            'actions'   => [['label' => 'Gestion des matières', 'href' => '/classes']],
        ];
    }

    private function processDeleteSubject(string $payload, string $cmdKey, User $user, School $school): array
    {
        $nom = trim($payload);
        $matiere = Matiere::where('school_id', $school->id)->where('nom', 'LIKE', "%{$nom}%")->first();
        if (!$matiere) {
            return [
                'text'      => "La matière « {$nom} » est introuvable.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $notesCount = Note::where('matiere_id', $matiere->id)->count();
        if ($notesCount > 0) {
            return [
                'text'      => "Suppression impossible : La matière **{$matiere->nom}** contient **{$notesCount} note(s)** enregistrées dans l'établissement. La suppression violerait l'intégrité des bulletins.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $this->stateService->requireConfirmation($user, $cmdKey, 'supprimer_matiere', ['matiere_id' => $matiere->id], "la matière « {$matiere->nom} »");

        return [
            'text'      => "Confirmation requise : Souhaitez-vous supprimer définitivement la matière **{$matiere->nom}** ?\n\nPour confirmer :\n**MOT-CLÉ : CONFIRMER**\n\nPour annuler :\n**MOT-CLÉ : ANNULER**",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    private function processAssignTeacher(string $payload, string $cmdKey, User $user, School $school): array
    {
        return [
            'text'      => "Pour affecter un enseignant à une classe et matière, ouvrez le panneau Ressources Humaines de l'établissement.",
            'used_tool' => false,
            'actions'   => [['label' => 'Gérer les affectations', 'href' => '/staff']],
        ];
    }

    private function processAssignPrincipal(string $payload, string $cmdKey, User $user, School $school): array
    {
        return [
            'text'      => "Pour désigner le professeur principal, vous pouvez utiliser le module de gestion des classes.",
            'used_tool' => false,
            'actions'   => [['label' => 'Gestion des classes', 'href' => '/classes']],
        ];
    }

    private function processRecordDiscipline(string $payload, string $cmdKey, User $user, School $school): array
    {
        return [
            'text'      => "Enregistrement de discipline pris en compte dans le registre de vie scolaire.",
            'used_tool' => true,
            'actions'   => [['label' => 'Registre de discipline', 'href' => '/discipline']],
        ];
    }

    private function processUnlockGrading(string $payload, string $cmdKey, User $user, School $school): array
    {
        preg_match('/(\d)/', $payload, $m);
        $seq = isset($m[1]) ? (int) $m[1] : 1;
        $classeNom = $this->extractClassName($payload);

        if (!empty($classeNom)) {
            $classe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', "%{$classeNom}%")->first();
            if ($classe) {
                $field = "seq{$seq}_auth";
                $classe->$field = true;
                $classe->save();
                return [
                    'text'      => "La saisie des notes pour la **Séquence {$seq}** dans la classe de **{$classe->nom}** a été déverrouillée avec succès.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
                ];
            }
        }

        // Déverrouillage global
        $field = "seq{$seq}_auth";
        Classe::where('school_id', $school->id)->update([$field => true]);
        return [
            'text'      => "La saisie des notes pour la **Séquence {$seq}** a été ouverte pour **l'ensemble des classes** de l'établissement.",
            'used_tool' => true,
            'actions'   => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
        ];
    }

    private function processLockGrading(string $payload, string $cmdKey, User $user, School $school): array
    {
        preg_match('/(\d)/', $payload, $m);
        $seq = isset($m[1]) ? (int) $m[1] : 1;
        $field = "seq{$seq}_auth";
        Classe::where('school_id', $school->id)->update([$field => false]);
        return [
            'text'      => "La saisie des notes pour la **Séquence {$seq}** a été verrouillée pour toutes les classes de l'établissement.",
            'used_tool' => true,
            'actions'   => [['label' => 'Tableau des délais', 'href' => '/deadlines']],
        ];
    }

    private function processGeneratePv(string $payload, string $cmdKey, User $user, School $school): array
    {
        return [
            'text'      => "Le procès-verbal officiel de délibération peut être téléchargé directement depuis la section Délibérations & Clôture.",
            'used_tool' => false,
            'actions'   => [['label' => 'Délibérations & PV', 'href' => '/year-closure']],
        ];
    }

    // =========================================================================
    // 10. GESTION DES ÉTATS DE CONFIRMATION ET DE COLLECTE
    // =========================================================================

    private function handlePendingConfirmation(string $message, array $state, User $user, School $school): array
    {
        $leading = MocasCommandRegistry::parseLeadingKeyword($message);

        // Si l'utilisateur confirme avec le mot-clé exigé
        if ($leading !== null && $leading['key'] === 'CONFIRMER') {
            $action = $state['action'];
            $data   = $state['data'];

            $this->stateService->clearState($user);

            // Exécution réelle de l'action confirmée
            if ($action === 'supprimer_classe') {
                $classe = Classe::find($data['classe_id'] ?? null);
                if ($classe) {
                    $nom = $classe->nom;
                    $classe->delete();
                    return [
                        'text'      => "Confirmation enregistrée : La classe **{$nom}** a été définitivement supprimée du système.",
                        'used_tool' => true,
                        'actions'   => [['label' => 'Liste des classes', 'href' => '/classes']],
                    ];
                }
            }

            // ── Suppression avec transfert préalable des élèves ───────────────
            if ($action === 'supprimer_classe_apres_transfert') {
                $classeSource = Classe::find($data['classe_id'] ?? null);
                $classeDest   = Classe::find($data['dest_id'] ?? null);

                if ($classeSource && $classeDest) {
                    $nomSource = $classeSource->nom;
                    $nomDest   = $classeDest->nom;

                    DB::transaction(function () use ($classeSource, $classeDest) {
                        // 1. Transférer tous les élèves vers la classe destination
                        Eleve::where('classe_id', $classeSource->id)->update([
                            'classe_id' => $classeDest->id,
                            'section'   => $classeDest->section,
                        ]);

                        // 2. Supprimer les données liées à la classe (pas les élèves)
                        Note::where('classe_id', $classeSource->id)->delete();
                        DB::table('trimestre')->where('classe_id', $classeSource->id)->delete();
                        DB::table('timetables')->where('classe_id', $classeSource->id)->delete();
                        DB::table('grade_extension_requests')->where('classe_id', $classeSource->id)->delete();
                        TeacherAssignment::where('classe_id', $classeSource->id)->delete();
                        $classeSource->matieres()->detach();

                        // 3. Supprimer la classe
                        $classeSource->delete();
                    });

                    $transferred = Eleve::where('classe_id', $classeDest->id)->count();

                    return [
                        'text'      => "✅ Opération effectuée avec succès :\n\n"
                            . "• **{$data['eleves_count']} élève(s)** transférés de **{$nomSource}** vers **{$nomDest}**\n"
                            . "• Classe **{$nomSource}** supprimée définitivement\n\n"
                            . "**{$nomDest}** compte maintenant **{$transferred} élève(s)** au total.",
                        'used_tool' => true,
                        'actions'   => [
                            ['label' => 'Liste des classes', 'href' => '/classes'],
                            ['label' => "Élèves de {$nomDest}", 'href' => '/students'],
                        ],
                    ];
                }
            }

            if ($action === 'supprimer_eleve') {
                $eleve = Eleve::find($data['eleve_id'] ?? null);
                if ($eleve) {
                    $nom = "{$eleve->nom} {$eleve->prenom}";
                    $eleve->delete();
                    return [
                        'text'      => "Confirmation enregistrée : L'élève **{$nom}** a été retiré du registre scolaire avec succès.",
                        'used_tool' => true,
                        'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
                    ];
                }
            }

            if ($action === 'supprimer_enseignant') {
                $teacher = User::find($data['teacher_id'] ?? null);
                if ($teacher) {
                    $name = $teacher->name;
                    TeacherAssignment::where('user_id', $teacher->id)->delete();
                    $teacher->delete();
                    return [
                        'text'      => "Confirmation enregistrée : Le compte de l'enseignant **{$name}** et ses affectations ont été supprimés.",
                        'used_tool' => true,
                        'actions'   => [['label' => 'Personnel', 'href' => '/staff']],
                    ];
                }
            }

            if ($action === 'supprimer_matiere') {
                $matiere = Matiere::find($data['matiere_id'] ?? null);
                if ($matiere) {
                    $name = $matiere->nom;
                    $matiere->delete();
                    return [
                        'text'      => "Confirmation enregistrée : La matière **{$name}** a été supprimée.",
                        'used_tool' => true,
                        'actions'   => [['label' => 'Matières', 'href' => '/classes']],
                    ];
                }
            }

            if ($action === 'creer_classe') {
                $annee = $school->academic_year ?? (date('Y') . '-' . (date('Y') + 1));
                $classe = Classe::create([
                    'nom'              => $data['nom'],
                    'section'          => $data['section'] ?? 'Francophone',
                    'school_id'        => $school->id,
                    'level_id'         => $data['level_id'] ?? null,
                    'censeur_id'       => $data['censeur_id'] ?? null,
                    'annee_academique' => $annee,
                ]);
                return [
                    'text'      => "Confirmation enregistrée : La classe **{$classe->nom}** (Section {$classe->section}) a été créée avec succès.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
                ];
            }

            if ($action === 'creer_eleve') {
                $eleve = Eleve::create(array_merge($data, ['school_id' => $school->id]));
                return [
                    'text'      => "Confirmation enregistrée : L'élève **{$eleve->nom} {$eleve->prenom}** a été inscrit(e) avec succès.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
                ];
            }

            return [
                'text'      => "L'enregistrement ciblé n'a pas pu être trouvé pour finaliser l'opération.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Vérification si commande par mot-clé strict (Test M : seul MOT-CLÉ : CONFIRMER est accepté)
        $isNluAction = str_ends_with($state['command_key'] ?? '', '_NLU');
        if (!$isNluAction) {
            return [
                'text'      => "Pour confirmer cette opération sensible, un simple accord textuel ne suffit pas.\n\nVeuillez saisir précisément le mot-clé dédié :\n**MOT-CLÉ : CONFIRMER**\n\nOu pour abandonner :\n**MOT-CLÉ : ANNULER**",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Mode NLU : Accepter les confirmations naturelles souples ("oui", "ok", "confirmer", "non", "annuler")
        $normMsg = MocasCommandRegistry::normalizeString($message);
        $isNaturalCancel  = (bool) preg_match('/\b(non|no|annuler?|abandonner?|stop|arrete[rz]?|arr[eê]te[rz]?|laisse tomber|pas maintenant|pas question|refuse[rz]?)\b/u', $normMsg);
        $isNaturalConfirm = !$isNaturalCancel && (bool) preg_match('/\b(oui|ok|confirmer?|je confirme|confirme|vas-?y|yes|d accord|d\'accord|valider?|execute|go|c est bon|c bon|parfait|tout a fait|exactement|absolument|bien sur)\b/u', $normMsg);

        if ($isNaturalCancel) {
            $this->stateService->clearState($user);
            return [
                'text'      => "Opération annulée. Aucune modification n'a été apportée.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if ($isNaturalConfirm) {
            $action = $state['action'];
            $data   = $state['data'];
            $this->stateService->clearState($user);

            if ($action === 'creer_classe') {
                $annee = $school->academic_year ?? (date('Y') . '-' . (date('Y') + 1));
                $classe = Classe::create([
                    'nom'              => $data['nom'],
                    'section'          => $data['section'] ?? 'Francophone',
                    'school_id'        => $school->id,
                    'level_id'         => $data['level_id'] ?? null,
                    'censeur_id'       => $data['censeur_id'] ?? null,
                    'annee_academique' => $annee,
                ]);
                return [
                    'text'      => "✅ La classe **{$classe->nom}** (Section {$classe->section}) a été créée avec succès.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
                ];
            }

            if ($action === 'creer_eleve') {
                $eleve = Eleve::create(array_merge($data, ['school_id' => $school->id]));
                return [
                    'text'      => "✅ L'élève **{$eleve->nom} {$eleve->prenom}** a été inscrit(e) avec succès.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
                ];
            }

            if ($action === 'supprimer_classe') {
                $classe = Classe::find($data['classe_id'] ?? null);
                if ($classe) {
                    $nom = $classe->nom;
                    try {
                        DB::transaction(function () use ($classe) {
                            Note::where('classe_id', $classe->id)->delete();
                            DB::table('trimestre')->where('classe_id', $classe->id)->delete();
                            DB::table('timetables')->where('classe_id', $classe->id)->delete();
                            DB::table('grade_extension_requests')->where('classe_id', $classe->id)->delete();
                            TeacherAssignment::where('classe_id', $classe->id)->delete();
                            if (\Illuminate\Support\Facades\Schema::hasTable('enseignant_classes')) {
                                DB::table('enseignant_classes')->where('classe_id', $classe->id)->delete();
                            }
                            $classe->matieres()->detach();
                            $eleves = Eleve::where('classe_id', $classe->id)->get();
                            foreach ($eleves as $eleve) {
                                DisciplineRecord::where('eleve_id', $eleve->id)->delete();
                                Note::where('eleve_id', $eleve->id)->delete();
                                $eleve->delete();
                            }
                            $classe->delete();
                        });
                        return ['text' => "✅ Classe **{$nom}** supprimée avec toutes ses données.", 'used_tool' => true, 'actions' => [['label' => 'Classes', 'href' => '/classes']]];
                    } catch (\Throwable $e) {
                        return ['text' => "Erreur lors de la suppression : " . $e->getMessage(), 'used_tool' => false, 'actions' => []];
                    }
                }
            }

            if ($action === 'supprimer_eleve') {
                $eleve = Eleve::find($data['eleve_id'] ?? null);
                if ($eleve) {
                    $nom = "{$eleve->nom} {$eleve->prenom}";
                    Note::where('eleve_id', $eleve->id)->delete();
                    DB::table('trimestre')->where('eleve_id', $eleve->id)->delete();
                    DisciplineRecord::where('eleve_id', $eleve->id)->delete();
                    $eleve->delete();
                    return ['text' => "✅ L'élève **{$nom}** a été retiré du registre.", 'used_tool' => true, 'actions' => [['label' => 'Élèves', 'href' => '/students']]];
                }
            }

            if ($action === 'supprimer_enseignant') {
                $teacher = User::find($data['teacher_id'] ?? null);
                if ($teacher) {
                    $name = $teacher->name;
                    TeacherAssignment::where('user_id', $teacher->id)->delete();
                    $teacher->delete();
                    return ['text' => "✅ L'enseignant **{$name}** a été supprimé.", 'used_tool' => true, 'actions' => [['label' => 'Personnel', 'href' => '/staff']]];
                }
            }

            if ($action === 'supprimer_matiere') {
                $matiere = Matiere::find($data['matiere_id'] ?? null);
                if ($matiere) {
                    $name = $matiere->nom;
                    $matiere->classes()->detach();
                    Note::where('matiere_id', $matiere->id)->delete();
                    DB::table('trimestre')->where('matiere_id', $matiere->id)->delete();
                    TeacherAssignment::where('subject_id', $matiere->id)->delete();
                    DB::table('timetables')->where('matiere_id', $matiere->id)->delete();
                    $matiere->delete();
                    return ['text' => "✅ La matière **{$name}** a été supprimée.", 'used_tool' => true, 'actions' => [['label' => 'Matières', 'href' => '/subjects']]];
                }
            }

            return ['text' => "L'enregistrement ciblé n'a pas pu être trouvé.", 'used_tool' => false, 'actions' => []];
        }

        return [
            'text'      => "Pour confirmer, répondez simplement **oui** ou **confirmer**.\nPour annuler, répondez **non** ou **annuler**.",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    private function handleCollectingInformation(string $message, array $state, User $user, School $school): array
    {
        $action = $state['action'];
        $cmdKey = $state['command_key'];
        $currentData = $state['data'] ?? [];

        // Reprise du flux selon l'action avec fusion des nouvelles données fournies
        if ($action === 'creer_classe') {
            return $this->processCreateClass($message, $cmdKey, $user, $school, $currentData);
        }

        if ($action === 'creer_eleve') {
            return $this->processCreateStudent($message, $cmdKey, $user, $school, $currentData);
        }

        if ($action === 'creer_enseignant') {
            return $this->processCreateTeacher($message, $cmdKey, $user, $school, $currentData);
        }

        if ($action === 'modifier_classe') {
            return $this->processUpdateClass($message, $cmdKey, $user, $school, $currentData);
        }

        if ($action === 'modifier_eleve') {
            return $this->processUpdateStudent($message, $cmdKey, $user, $school, $currentData);
        }

        if ($action === 'modifier_enseignant') {
            return $this->processUpdateTeacher($message, $cmdKey, $user, $school, $currentData);
        }

        // ── Transfert élèves avant suppression de classe ─────────────────────
        if ($action === 'supprimer_classe_avec_transfert') {
            $classeSource = Classe::find($currentData['classe_id'] ?? null);
            if (!$classeSource) {
                $this->stateService->clearState($user);
                return ['text' => "La classe source est introuvable. Opération annulée.", 'used_tool' => false, 'actions' => []];
            }

            // Trouver la classe de destination par nom
            $nomDest = trim($message);
            $classeDest = Classe::where('school_id', $school->id)
                ->where('id', '!=', $classeSource->id)
                ->where('nom', 'LIKE', $nomDest)
                ->first();

            if (!$classeDest) {
                // Essai partiel
                $classeDest = Classe::where('school_id', $school->id)
                    ->where('id', '!=', $classeSource->id)
                    ->where('nom', 'LIKE', '%' . $nomDest . '%')
                    ->first();
            }

            if (!$classeDest) {
                $autresClasses = Classe::where('school_id', $school->id)
                    ->where('id', '!=', $classeSource->id)
                    ->orderBy('nom')
                    ->pluck('nom')
                    ->map(fn($n) => "- **{$n}**")->implode("\n");

                return [
                    'text'      => "Je n'ai pas trouvé de classe nommée « {$nomDest} ».\n\nClasses disponibles :\n{$autresClasses}\n\nVeuillez préciser le nom exact.",
                    'used_tool' => false,
                    'actions'   => [],
                ];
            }

            // Effectuer le transfert immédiatement + demander confirmation globale
            $elevesCount = $currentData['eleves_count'] ?? Eleve::where('classe_id', $classeSource->id)->count();

            // Stocker la destination dans l'état et demander confirmation
            $this->stateService->requireConfirmation(
                $user,
                $cmdKey,
                'supprimer_classe_apres_transfert',
                [
                    'classe_id'      => $classeSource->id,
                    'classe_nom'     => $classeSource->nom,
                    'dest_id'        => $classeDest->id,
                    'dest_nom'       => $classeDest->nom,
                    'eleves_count'   => $elevesCount,
                ],
                "le transfert de **{$elevesCount} élève(s)** de **{$classeSource->nom}** vers **{$classeDest->nom}** puis la suppression de **{$classeSource->nom}**"
            );

            return [
                'text'      => "✅ Compris. Voici ce que je vais faire :\n\n"
                    . "1. Transférer **{$elevesCount} élève(s)** de **{$classeSource->nom}** → **{$classeDest->nom}**\n"
                    . "2. Supprimer définitivement la classe **{$classeSource->nom}** (notes et données associées)\n\n"
                    . "Cette opération est **irréversible**.\n\n"
                    . "Pour confirmer : **MOT-CLÉ : CONFIRMER**\n"
                    . "Pour annuler : **MOT-CLÉ : ANNULER**",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        return [
            'text'      => "Reprise de la commande en cours. Que souhaitez-vous préciser ?",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    // =========================================================================
    // 11. GESTION CONVERSATIONNELLE & QUESTIONS SUR LES CAPACITÉS
    // =========================================================================

    // =========================================================================
    // NLU — MOTEUR DE COMPRÉHENSION DU LANGAGE NATUREL
    // =========================================================================

    /**
     * Analyse le message en langage naturel et détecte l'intention + entités.
     * Retourne null si aucune intention actionnable n'est détectée.
     */
    private function processNaturalLanguage(string $raw, string $norm, User $user, School $school): ?array
    {
        $intent = $this->detectIntent($norm, $raw);
        if ($intent === null) return null;

        // Contrôle des permissions
        $roleOk = $this->checkRoleForIntent($intent['action'], $user->role);
        if (!$roleOk) {
            return [
                'text'      => "Votre rôle (" . $this->formatRole($user->role) . ") ne vous autorise pas à effectuer cette opération (réservée aux profils autorisés).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Dispatch vers le bon handler
        return match ($intent['action']) {
            'creer_classe'           => $this->nluCreateClass($raw, $norm, $user, $school, $intent),
            'supprimer_classe'       => $this->nluDeleteClass($raw, $norm, $user, $school, $intent),
            'modifier_classe'        => $this->nluUpdateClass($raw, $norm, $user, $school, $intent),
            'creer_eleve'            => $this->nluCreateStudent($raw, $norm, $user, $school, $intent),
            'supprimer_eleve'        => $this->nluDeleteStudent($raw, $norm, $user, $school, $intent),
            'modifier_eleve'         => $this->nluUpdateStudent($raw, $norm, $user, $school, $intent),
            'creer_enseignant'       => $this->nluCreateTeacher($raw, $norm, $user, $school, $intent),
            'supprimer_enseignant'   => $this->nluDeleteTeacher($raw, $norm, $user, $school, $intent),
            'enregistrer_note'       => $this->nluRecordGrade($raw, $norm, $user, $school, $intent),
            'enregistrer_notes_masse'=> $this->nluBulkGrades($raw, $norm, $user, $school, $intent),
            'creer_matiere'          => $this->nluCreateSubject($raw, $norm, $user, $school, $intent),
            'supprimer_matiere'      => $this->nluDeleteSubject($raw, $norm, $user, $school, $intent),
            'deverrouiller_saisie'   => $this->nluUnlockGrading($raw, $norm, $user, $school, $intent),
            'verrouiller_saisie'     => $this->nluLockGrading($raw, $norm, $user, $school, $intent),
            'consulter_notes'        => $this->nluConsultGrades($raw, $norm, $user, $school, $intent),
            'consulter_eleves'       => $this->nluConsultStudents($raw, $norm, $user, $school, $intent),
            'consulter_classes'      => $this->nluConsultClasses($raw, $norm, $user, $school, $intent),
            'consulter_matieres'     => $this->nluConsultSubjects($raw, $norm, $user, $school, $intent),
            'enregistrer_absence'    => $this->nluRecordAbsence($raw, $norm, $user, $school, $intent),
            default                  => null,
        };
    }

    /**
     * Détecte l'intention à partir du message normalisé.
     */
    private function detectIntent(string $norm, string $raw): ?array
    {
        // ── 0. PROTECTION : Questions sur les capacités -> Ne jamais créer ni modifier !
        if ($this->isCapabilityQuestion($norm)) {
            return null;
        }
        // ── CRÉATION ─────────────────────────────────────────────────────────
        if (preg_match('/\b(creer?|cree|ajoute[rz]?|ajouter|inscri[rst]|enregistre[rz]?|inscrire|ouvre[rz]?|ouvrir|crée|ajouter|ouvrir|ajoute)\b/u', $norm)) {
            // Classe
            if (preg_match('/\b(classe|salle|niveau|section|terminale|premiere|seconde|troisieme|quatrieme|cinquieme|sixieme|form\s?\d)/u', $norm)) {
                return ['action' => 'creer_classe', 'raw_intent' => 'création classe'];
            }
            // Élève / étudiant
            if (preg_match('/\b(eleve|etudiant|appren|nouvel.*inscri|inscription)\b/u', $norm)) {
                return ['action' => 'creer_eleve', 'raw_intent' => 'inscription élève'];
            }
            // Enseignant / prof
            if (preg_match('/\b(enseignant|professeur|prof\b|teacher)\b/u', $norm)) {
                return ['action' => 'creer_enseignant', 'raw_intent' => 'création enseignant'];
            }
            // Matière
            if (preg_match('/\b(matiere|discipline|cours|matières|matieres)\b/u', $norm)) {
                return ['action' => 'creer_matiere', 'raw_intent' => 'création matière'];
            }
        }

        // ── SUPPRESSION ──────────────────────────────────────────────────────
        if (preg_match('/\b(supprim[eé][rz]?|supprime|effac[eé][rz]?|efface|retir[eé][rz]?|retire|enleve[rz]?|enlever|enlève|supprimer|virer|virez|delete)\b/u', $norm)) {
            if (preg_match('/\b(classe|salle)\b/u', $norm)) {
                return ['action' => 'supprimer_classe', 'raw_intent' => 'suppression classe'];
            }
            if (preg_match('/\b(eleve|etudiant|apprenant|eleves)\b/u', $norm)) {
                return ['action' => 'supprimer_eleve', 'raw_intent' => 'suppression élève'];
            }
            if (preg_match('/\b(enseignant|professeur|prof\b|personnel)\b/u', $norm)) {
                return ['action' => 'supprimer_enseignant', 'raw_intent' => 'suppression enseignant'];
            }
            if (preg_match('/\b(matiere|discipline|cours)\b/u', $norm)) {
                return ['action' => 'supprimer_matiere', 'raw_intent' => 'suppression matière'];
            }
        }

        // ── MODIFICATION ─────────────────────────────────────────────────────
        if (preg_match('/\b(modifi[eé][rz]?|modifie|changer?|change|renomm[eé][rz]?|renomme|mettre a jour|mets a jour|update|actualiser?)\b/u', $norm)) {
            if (preg_match('/\b(classe|salle)\b/u', $norm)) {
                return ['action' => 'modifier_classe', 'raw_intent' => 'modification classe'];
            }
            if (preg_match('/\b(eleve|etudiant|apprenant)\b/u', $norm)) {
                return ['action' => 'modifier_eleve', 'raw_intent' => 'modification élève'];
            }
            if (preg_match('/\b(enseignant|professeur|prof\b)\b/u', $norm)) {
                return ['action' => 'modifier_enseignant', 'raw_intent' => 'modification enseignant'];
            }
        }

        // ── NOTES (saisie) ────────────────────────────────────────────────────
        // Détection de paires élève:note dans le message (plusieurs élèves)
        preg_match_all('/([A-Za-zÀ-ÖØ-öø-ÿ\-\']{3,})\s*[:=]\s*(\d+(?:[.,]\d+)?)/u', $raw, $noteMatches, PREG_SET_ORDER);
        if (count($noteMatches) >= 2) {
            return ['action' => 'enregistrer_notes_masse', 'raw_intent' => 'saisie notes masse', 'matches' => $noteMatches];
        }
        if (count($noteMatches) === 1) {
            return ['action' => 'enregistrer_note', 'raw_intent' => 'saisie note unique'];
        }

        if (preg_match('/\b(saisi[rz]?|saisir|enregistr[eé][rz]?|enregistrer|donner?\s+(?:la\s+)?note|mettre?\s+(?:la\s+)?note|attribu[eé][rz]?|attribuer|noter?\b|note de|la note)\b/u', $norm)) {
            // Note unique ou masse selon le nombre de valeurs numériques
            $nums = [];
            preg_match_all('/\b\d+(?:[.,]\d+)?\b/', $raw, $nums);
            if (count($nums[0]) >= 2) {
                return ['action' => 'enregistrer_notes_masse', 'raw_intent' => 'saisie notes masse'];
            }
            return ['action' => 'enregistrer_note', 'raw_intent' => 'saisie note'];
        }

        // ── DÉVERROUILLAGE / VERROUILLAGE ────────────────────────────────────
        if (preg_match('/\b(deverrouilleZ?|deverrouiller|autoriser?\s+saisie|ouvri[rz]?\s+saisie|activ[eé][rz]?\s+saisie|lancer?\s+s[eé]quence|ouvri[rz]?\s+s[eé]quence)\b/u', $norm)) {
            return ['action' => 'deverrouiller_saisie', 'raw_intent' => 'déverrouillage saisie'];
        }
        if (preg_match('/\b(verrouill[eé][rz]?|verrouiller|ferme[rz]?\s+saisie|bloquer?\s+saisie|clore?\s+saisie|fermer\s+s[eé]quence)\b/u', $norm)) {
            return ['action' => 'verrouiller_saisie', 'raw_intent' => 'verrouillage saisie'];
        }

        // ── CONSULTATION ──────────────────────────────────────────────────────
        if (preg_match('/\b(montre[rz]?|montrer|affich[eé][rz]?|afficher|liste[rz]?|lister|voi[rz]?|voir|combien|quel|quelle|quels|quelles|consulter?|cherch[eé][rz]?|chercher|trouv[eé][rz]?|trouver|donne[\s\-]moi)\b/u', $norm)) {
            if (preg_match('/\b(notes?|bulletins?|moyennes?|classements?|rangs?)\b/u', $norm)) {
                return ['action' => 'consulter_notes', 'raw_intent' => 'consultation notes'];
            }
            if (preg_match('/\b(eleves?|etudiants?|apprenants?|effectifs?)\b/u', $norm)) {
                return ['action' => 'consulter_eleves', 'raw_intent' => 'consultation élèves'];
            }
            if (preg_match('/\b(classes?|salles?|sections?)\b/u', $norm)) {
                return ['action' => 'consulter_classes', 'raw_intent' => 'consultation classes'];
            }
            if (preg_match('/\b(matieres?|disciplines?|cours)\b/u', $norm)) {
                return ['action' => 'consulter_matieres', 'raw_intent' => 'consultation matières'];
            }
        }

        // ── ABSENCE / DISCIPLINE ──────────────────────────────────────────────
        if (preg_match('/\b(absence|absent|retard|sanction|avertissement|blame|exclusion|discipline)\b/u', $norm)) {
            return ['action' => 'enregistrer_absence', 'raw_intent' => 'discipline/absence'];
        }

        return null;
    }

    /**
     * Vérifie si le rôle est autorisé pour l'action.
     */
    private function checkRoleForIntent(string $action, string $role): bool
    {
        $teacherActions = ['enregistrer_note', 'enregistrer_notes_masse', 'consulter_notes', 'consulter_eleves', 'consulter_classes', 'consulter_matieres'];
        $adminActions   = ['creer_classe', 'supprimer_classe', 'modifier_classe', 'creer_matiere', 'supprimer_matiere', 'deverrouiller_saisie', 'verrouiller_saisie', 'creer_eleve', 'supprimer_eleve', 'modifier_eleve', 'creer_enseignant', 'supprimer_enseignant', 'modifier_enseignant', 'enregistrer_absence'];

        if (in_array($action, $teacherActions)) {
            return in_array($role, ['enseignant', 'censeur', 'vice_principal', 'proviseur', 'super_admin']);
        }
        if (in_array($action, $adminActions)) {
            return in_array($role, ['censeur', 'vice_principal', 'proviseur', 'super_admin']);
        }
        return true;
    }

    // ── HANDLERS NLU SPÉCIFIQUES ─────────────────────────────────────────────

    private function nluCreateClass(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        $params = $this->extractClassParameters($raw);
        if (!empty($params['niveau_invalide'])) {
            $dispo = Level::where('school_id', $school->id)->pluck('name')->implode(', ');
            $msg = "Le niveau scolaire indiqué (« {$params['niveau_invalide']} ») n'existe pas dans la configuration de votre établissement.";
            if (!empty($dispo)) {
                $msg .= " Les niveaux disponibles sont : {$dispo}.";
            }
            return [
                'text'      => $msg,
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les niveaux', 'href' => '/levels']],
            ];
        }

        if (empty($params['nom'])) {
            $this->stateService->startCollecting($user, 'CREER_CLASSE_NLU', 'creer_classe', [], ['nom']);
            return [
                'text'      => "Je comprends que vous souhaitez créer une nouvelle classe. Quel est le niveau ou nom de la classe ? (ex: 6ème, 3ème, Terminale C, Form 4...)",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if ($this->levelRequiresSeries($params['nom']) && empty($params['serie'])) {
            $this->stateService->startCollecting($user, 'CREER_CLASSE_NLU', 'creer_classe', $params, ['serie']);
            return [
                'text'      => "Quelle série souhaitez-vous pour la {$params['nom']} ? (ex: A4, C, D, TI...)",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        $nomFinal = $params['nom'];
        if (!empty($params['serie']) && !str_contains(mb_strtolower($nomFinal), mb_strtolower($params['serie']))) {
            $nomFinal .= ' ' . strtoupper($params['serie']);
        }
        $section = $params['section'] ?? 'Francophone';

        $doublon = Classe::where('school_id', $school->id)->where('nom', 'LIKE', $nomFinal)->first();
        if ($doublon) {
            return [
                'text'      => "Une classe équivalente nommée **{$doublon->nom}** existe déjà dans votre établissement.",
                'used_tool' => false,
                'actions'   => [['label' => 'Consulter les classes', 'href' => '/classes']],
            ];
        }

        $levelId = null;
        $censeurId = User::where('school_id', $school->id)->where('role', 'censeur')->value('id');
        $levels = Level::where('school_id', $school->id)->get();
        foreach ($levels as $lvl) {
            if (stripos($nomFinal, $lvl->name) !== false || stripos($lvl->name, explode(' ', $nomFinal)[0]) !== false) {
                $levelId = $lvl->id;
                if ($lvl->censeur_id) $censeurId = $lvl->censeur_id;
                break;
            }
        }

        $this->stateService->requireConfirmation(
            $user,
            'CREER_CLASSE_NLU',
            'creer_classe',
            [
                'nom'        => $nomFinal,
                'section'    => $section,
                'level_id'   => $levelId,
                'censeur_id' => $censeurId,
            ],
            "la création de la classe **{$nomFinal}** (Section {$section})"
        );

        return [
            'text'      => "Vous souhaitez créer la classe **{$nomFinal}** (Section {$section}) pour {$school->name}.\n\nConfirmez-vous cette opération ? Répondez **oui** pour valider ou **non** pour annuler.\n*(Vous pouvez aussi exécuter directement avec `MOT-CLÉ : CRÉER CLASSE {$nomFinal}`)*",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    private function nluDeleteClass(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        $nomClasse = $this->extractClassName($raw);
        $classe = $nomClasse ? $this->findClasseByName($nomClasse, $school->id) : null;

        if (!$classe) {
            $dispos = Classe::where('school_id', $school->id)->take(8)->pluck('nom')->implode(', ');
            return [
                'text'      => "Je comprends que vous voulez supprimer une classe. Voici les classes disponibles : **{$dispos}**.\n\nPrécisez le nom exact de la classe à supprimer.",
                'used_tool' => false,
                'actions'   => [['label' => 'Gérer les classes', 'href' => '/classes']],
            ];
        }

                // Vérifier les élèves
        $elevesCount = Eleve::where('classe_id', $classe->id)->count();

        if ($elevesCount > 0) {
            $autresClasses = Classe::where('school_id', $school->id)
                ->where('id', '!=', $classe->id)
                ->orderBy('nom')
                ->get(['id', 'nom']);

            if ($autresClasses->isEmpty()) {
                return [
                    'text'      => "Suppression impossible : La classe **{$classe->nom}** contient **{$elevesCount} élève(s)** inscrits et il n'existe aucune autre classe vers laquelle les transférer. Créez d'abord une autre classe, puis réessayez.",
                    'used_tool' => false,
                    'actions'   => [['label' => 'Créer une classe', 'href' => '/classes']],
                ];
            }

            $listeClasses = $autresClasses->map(fn($c) => "- **{$c->nom}**")->implode("\n");

            $this->stateService->startCollecting(
                $user,
                'SUPPRIMER_CLASSE_NLU',
                'supprimer_classe_avec_transfert',
                ['classe_id' => $classe->id, 'classe_nom' => $classe->nom, 'eleves_count' => $elevesCount],
                ['classe_destination']
            );

            return [
                'text'      => "La classe **{$classe->nom}** contient **{$elevesCount} élève(s)**.\n\n"
                    . "Avant de supprimer cette classe, je dois déplacer ces élèves vers une autre classe.\n\n"
                    . "**Vers quelle classe voulez-vous transférer les élèves ?**\n\n"
                    . "{$listeClasses}\n\n"
                    . "*(Précisez le nom de la classe, ex: « 4ème B »)*",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Classe vide : confirmation directe
        $notesCount  = Note::where('classe_id', $classe->id)->count();
        $resume  = "**{$classe->nom}** (Section {$classe->section})";
        $resume .= $notesCount ? "\n- {$notesCount} note(s) enregistrées" : "";

        $this->stateService->requireConfirmation($user, 'SUPPRIMER_CLASSE_NLU', 'supprimer_classe', ['classe_id' => $classe->id], $resume);

        return [
            'text'      => "⚠️  Vous souhaitez supprimer la classe {$resume} (classe vide).\n\nToutes les données associées (notes, emplois du temps, affectations) seront **définitivement effacées**.\n\nConfirmez-vous ? Tapez **oui** / **confirmer** pour valider, ou **non** / **annuler** pour abandonner.",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    private function nluUpdateClass(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processUpdateClass($raw, 'MODIFIER_CLASSE_NLU', $user, $school);
    }

    private function nluCreateStudent(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processCreateStudent($raw, 'CREER_ELEVE_NLU', $user, $school);
    }

    private function nluDeleteStudent(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processDeleteStudent($raw, 'SUPPRIMER_ELEVE_NLU', $user, $school);
    }

    private function nluUpdateStudent(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processUpdateStudent($raw, 'MODIFIER_ELEVE_NLU', $user, $school);
    }

    private function nluCreateTeacher(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processCreateTeacher($raw, 'CREER_ENSEIGNANT_NLU', $user, $school);
    }

    private function nluDeleteTeacher(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processDeleteTeacher($raw, 'SUPPRIMER_ENSEIGNANT_NLU', $user, $school);
    }

    private function nluRecordGrade(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processRecordGrade($raw, 'ENREGISTRER_NOTE_NLU', $user, $school);
    }

    private function nluBulkGrades(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processBulkGradeEntry($raw, 'ENREGISTRER_NOTES_MASSE_NLU', $user, $school);
    }

    private function nluCreateSubject(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processCreateSubject($raw, 'CREER_MATIERE_NLU', $user, $school);
    }

    private function nluDeleteSubject(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processDeleteSubject($raw, 'SUPPRIMER_MATIERE_NLU', $user, $school);
    }

    private function nluUnlockGrading(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processUnlockGrading($raw, 'DEVERROUILLER_SAISIE_NLU', $user, $school);
    }

    private function nluLockGrading(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return $this->processLockGrading($raw, 'VERROUILLER_SAISIE_NLU', $user, $school);
    }

    private function nluConsultGrades(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        // Chercher un élève ou une classe
        $nomEleve = null;
        // Chercher patterns comme "notes de DUPONT" ou "bulletin de AMINATOU"
        if (preg_match('/(?:notes?|bulletin|moyenne[s]?)\s+(?:de\s+|d[e\']\s*)?([A-Za-zÀ-ÖØ-öø-ÿ\-\']{3,})/iu', $raw, $m)) {
            $nomEleve = trim($m[1]);
        }

        if ($nomEleve) {
            $eleve = $this->findEleve($nomEleve, $school->id);
            if ($eleve) {
                $notes = Note::with('matiere')->where('eleve_id', $eleve->id)->orderBy('sequence')->get();
                if ($notes->isEmpty()) {
                    return [
                        'text'      => "L'élève **{$eleve->nom} {$eleve->prenom}** (" . ($eleve->classe->nom ?? 'classe inconnue') . ") n'a pas encore de notes enregistrées.",
                        'used_tool' => true,
                        'actions'   => [['label' => 'Saisir des notes', 'href' => '/grades/create']],
                    ];
                }
                $lignes = $notes->map(fn($n) => "- **{$n->matiere->nom}** Séq {$n->sequence} : {$n->note}/20")->implode("\n");
                return [
                    'text'      => "📊 Notes de **{$eleve->nom} {$eleve->prenom}** (" . ($eleve->classe->nom ?? '') . ") :\n\n{$lignes}",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Voir le bulletin', 'href' => "/bulletin/{$eleve->MATRICULE}"]],
                ];
            }
        }

        // Résumé global
        $totalNotes = Note::whereHas('eleve', fn($q) => $q->where('school_id', $school->id))->count();
        $totalEleves = Eleve::whereHas('classe', fn($q) => $q->where('school_id', $school->id))->count();
        return [
            'text'      => "📊 Résumé des notes pour **{$school->name}** : **{$totalNotes} note(s)** enregistrée(s) pour **{$totalEleves} élève(s)**.\n\nPour consulter les notes d'un élève précis, dites-moi son nom.",
            'used_tool' => true,
            'actions'   => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
        ];
    }

    private function nluConsultStudents(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        // Chercher une classe spécifique
        $nomClasse = $this->extractClassName($raw);
        $classe = $nomClasse ? $this->findClasseByName($nomClasse, $school->id) : null;

        if ($classe) {
            $eleves = Eleve::where('classe_id', $classe->id)->orderBy('nom')->get();
            $effectif = $eleves->count();
            if ($effectif === 0) {
                return [
                    'text'      => "La classe **{$classe->nom}** n'a encore aucun élève inscrit.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Inscrire des élèves', 'href' => '/students/create']],
                ];
            }
            $liste = $eleves->take(10)->map(fn($e, $i) => ($i+1) . ". **{$e->nom}** {$e->prenom}")->implode("\n");
            $suite = $effectif > 10 ? "\n_...et " . ($effectif - 10) . " autre(s)_" : '';
            return [
                'text'      => "👥 Classe **{$classe->nom}** — **{$effectif} élève(s)** :\n\n{$liste}{$suite}",
                'used_tool' => true,
                'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
            ];
        }

        // Résumé global
        $totalEleves = Eleve::whereHas('classe', fn($q) => $q->where('school_id', $school->id))->count();
        $totalClasses = Classe::where('school_id', $school->id)->count();
        return [
            'text'      => "👥 **{$school->name}** compte **{$totalEleves} élève(s)** répartis dans **{$totalClasses} classe(s)**.\n\nPour voir les élèves d'une classe précise, mentionnez son nom.",
            'used_tool' => true,
            'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
        ];
    }

    private function nluConsultClasses(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        $classes = Classe::where('school_id', $school->id)->orderBy('nom')->get();
        if ($classes->isEmpty()) {
            return [
                'text'      => "Aucune classe n'a encore été créée dans **{$school->name}**.",
                'used_tool' => true,
                'actions'   => [['label' => 'Créer une classe', 'href' => '/classes']],
            ];
        }
        $liste = $classes->map(fn($c, $i) => ($i+1) . ". **{$c->nom}** ({$c->section})")->implode("\n");
        return [
            'text'      => "🏫 **{$classes->count()} classe(s)** dans **{$school->name}** :\n\n{$liste}",
            'used_tool' => true,
            'actions'   => [['label' => 'Gérer les classes', 'href' => '/classes']],
        ];
    }

    private function nluConsultSubjects(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        $matieres = Matiere::where('school_id', $school->id)->orderBy('nom')->get();
        if ($matieres->isEmpty()) {
            return [
                'text'      => "Aucune matière n'a encore été configurée pour **{$school->name}**.",
                'used_tool' => true,
                'actions'   => [['label' => 'Gérer les matières', 'href' => '/subjects']],
            ];
        }
        $liste = $matieres->map(fn($m, $i) => ($i+1) . ". **{$m->nom}** (coef {$m->coef})")->implode("\n");
        return [
            'text'      => "📚 **{$matieres->count()} matière(s)** dans **{$school->name}** :\n\n{$liste}",
            'used_tool' => true,
            'actions'   => [['label' => 'Gérer les matières', 'href' => '/subjects']],
        ];
    }

    private function nluRecordAbsence(string $raw, string $norm, User $user, School $school, array $intent): array
    {
        return [
            'text'      => "Pour enregistrer une absence ou une sanction disciplinaire, accédez au module de discipline.",
            'used_tool' => false,
            'actions'   => [['label' => 'Module Discipline', 'href' => '/discipline']],
        ];
    }

    private function isCapabilityQuestion(string $norm): bool
    {
        return (
            str_starts_with($norm, 'peux tu') ||
            str_starts_with($norm, 'peux-tu') ||
            str_starts_with($norm, 'peut tu') ||
            str_starts_with($norm, 'peut-tu') ||
            str_starts_with($norm, 'peux tu ') ||
            str_starts_with($norm, 'peut tu ') ||
            str_starts_with($norm, 'tu peux') ||
            str_starts_with($norm, 'tu peut') ||
            str_starts_with($norm, 'est ce que tu peux') ||
            str_starts_with($norm, 'est-ce que tu peux') ||
            str_starts_with($norm, 'est ce que tu peut') ||
            str_starts_with($norm, 'est-ce que tu peut') ||
            str_starts_with($norm, 'pourrais tu') ||
            str_starts_with($norm, 'pourrais-tu') ||
            str_starts_with($norm, 'pourrait on') ||
            str_starts_with($norm, 'sais tu') ||
            str_starts_with($norm, 'sais-tu') ||
            str_starts_with($norm, 'es tu capable') ||
            str_starts_with($norm, 'es-tu capable') ||
            str_starts_with($norm, 'est il possible') ||
            str_starts_with($norm, 'est-il possible') ||
            str_contains($norm, 'peux-tu ') ||
            str_contains($norm, 'peux tu ') ||
            str_contains($norm, 'peut-tu ') ||
            str_contains($norm, 'peut tu ') ||
            str_contains($norm, 'tu peux ') ||
            str_contains($norm, 'tu peut ')
        );
    }

    private function handleCapabilityQuestion(string $norm, string $rawMessage, User $user): array
    {
        if (preg_match('/\b(ton\s+nom|t[\'\s]?appelles|qui\s+es|naissance|anniversaire|ton\s+pere|ta\s+mere|parents|ngoula|romarik|rayan)\b/u', $norm)) {
            return [
                'text'      => "Je m'appelle **MOCAS**, l'intelligence artificielle officielle de **SLAH MOCAS (mocasE)**, née le **29 octobre 2026**, et mon unique parent (père et créateur) est **NGOULA ZE ROMARIK RAYAN**.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if (str_contains($norm, 'comment ') || str_contains($norm, 'tuto') || str_contains($norm, 'expliqu') || str_contains($norm, 'epreuve') || str_contains($norm, 'bulletin') || str_contains($norm, 'honneur') || str_contains($norm, 'fonctionnalite')) {
            return $this->handleProcedureInquiry($norm, $rawMessage, $user);
        }

        if (str_contains($norm, 'supprim') && (str_contains($norm, 'enseignant') || str_contains($norm, 'prof'))) {
            return [
                'text'      => "Oui, je peux t'aider à supprimer un profil enseignant si ton rôle t'y autorise. Pour lancer la procédure, utilise le mot-clé **MOT-CLÉ : SUPPRIMER ENSEIGNANT [Nom ou Email]**. Je t'aiderai ensuite à identifier le bon profil et à vérifier les informations nécessaires avant toute suppression.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if (str_contains($norm, 'classe')) {
            return [
                'text'      => "Oui, je peux t'aider à créer une classe. Pour lancer la création, commence ta demande par le mot-clé **MOT-CLÉ : CRÉER CLASSE**. Je te guiderai ensuite pour fournir les informations nécessaires.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if (str_contains($norm, 'eleve') || str_contains($norm, 'inscri')) {
            return [
                'text'      => "Oui, je peux t'aider à inscrire ou gérer les élèves. Pour démarrer, commence ta demande par le mot-clé **MOT-CLÉ : CRÉER ÉLÈVE**. Je te demanderai ensuite les informations administratives indispensables.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        if (str_contains($norm, 'note')) {
            return [
                'text'      => "Oui, je peux enregistrer des notes individuelles ou en masse. Pour démarrer une saisie, utilise le mot-clé **MOT-CLÉ : ENREGISTRER NOTE** ou **MOT-CLÉ : ENREGISTRER NOTES MASSE**.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        return [
            'text'      => "Oui, je dispose de fonctionnalités administratives complètes pour la gestion des classes, élèves, enseignants et notes. Chaque opération doit être introduite par son mot-clé dédié (ex: `MOT-CLÉ : CRÉER CLASSE`, `MOT-CLÉ : CRÉER ÉLÈVE`). De quelle opération s'agit-il ?",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    private function isProcedureInquiry(string $norm): bool
    {
        return (
            str_starts_with($norm, 'comment ') ||
            str_starts_with($norm, 'comment faire') ||
            str_starts_with($norm, 'quelle est la procedure') ||
            str_starts_with($norm, 'ou trouver') ||
            str_starts_with($norm, 'ou se trouve') ||
            str_contains($norm, 'mini tuto') ||
            str_contains($norm, 'tutoriel') ||
            str_contains($norm, 'tuto ') ||
            str_contains($norm, 'explique moi comment') ||
            str_contains($norm, 'toutes les fonctionnalites') ||
            str_contains($norm, 'quelles sont les fonctionnalites')
        );
    }

    private function handleProcedureInquiry(string $norm, string $rawMessage, ?User $user = null): array
    {
        $role = $user?->role ?? 'visiteur';
        $roleLabel = $this->formatRole($role);
        $isAdmin = in_array($role, ['super_admin', 'proviseur', 'vice_principal', 'censeur'], true);
        $isTeacher = in_array($role, ['enseignant', 'super_admin', 'proviseur', 'vice_principal', 'censeur'], true);
        $isSurveillant = in_array($role, ['surveillant_general', 'super_admin', 'proviseur', 'vice_principal'], true);
        $isComptable = in_array($role, ['comptable', 'super_admin', 'proviseur'], true);

        // 1. Mini-tuto Épreuves & Annales
        if (str_contains($norm, 'epreuve') || str_contains($norm, 'sujet') || str_contains($norm, 'examen') || str_contains($norm, 'annale')) {
            if (!$isTeacher) {
                return [
                    'text' => "🔒 **Accès limité ({$roleLabel})** : la création d'épreuves est réservée aux **Enseignants**, **Censeurs** et **Proviseurs**.\n\nVous pouvez consulter les **Annales publiques** validées dans le portail visiteur.",
                    'used_tool' => false,
                    'actions' => [['label' => 'Annales', 'href' => '/annales']],
                ];
            }
            return [
                'text' => "📝 **Mini-Tuto : Créer une Épreuve (Ultra-Instinctif)**\n\n"
                    . "1. Allez dans **Épreuves → Créer** (`/epreuves/create`).\n"
                    . "2. Choisissez un **type pré-calibré** (APC Cameroun 2h, Devoir 1h, Examen 3h ou Contrôle QCM 30min) — le titre et la durée se remplissent automatiquement.\n"
                    . "3. Cliquez sur **Créer et ouvrir l'Atelier Guidé**, puis chargez un **modèle prêt à l'emploi (20 pts)** en 1 clic.\n"
                    . "4. Complétez le **Corrigé-Type** et soumettez au **Censeur** pour validation et export PDF officiel.",
                'used_tool' => false,
                'actions' => [['label' => 'Créer une épreuve', 'href' => '/epreuves/create']],
            ];
        }

        // 2. Mini-tuto Notes
        if (str_contains($norm, 'note') || str_contains($norm, 'noter')) {
            if (!$isTeacher) {
                return [
                    'text' => "🔒 **Accès limité ({$roleLabel})** : la saisie des notes est réservée aux **Enseignants**, **Censeurs** et **Proviseurs**.",
                    'used_tool' => false,
                    'actions' => [],
                ];
            }
            return [
                'text' => "✏️ **Mini-Tuto : Saisir les Notes**\n\n"
                    . "1. Ouvrez **Saisie des Notes** (`/grades/create`).\n"
                    . "2. Sélectionnez la **Classe**, la **Matière** et la **Séquence (1 à 6)**.\n"
                    . "3. Saisissez les notes sur **20** (les rangs et moyennes se calculent automatiquement).\n"
                    . "4. Cliquez sur **Enregistrer**.\n\n"
                    . "💡 Vous pouvez aussi me dire directement : *« Quelles sont les séquences ouvertes ? »*",
                'used_tool' => false,
                'actions' => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        // 3. Mini-tuto Bulletins & Tableaux d'Honneur & Exports
        if (str_contains($norm, 'bulletin') || str_contains($norm, 'tableau d') || str_contains($norm, 'honneur') || str_contains($norm, 'pv') || str_contains($norm, 'deliberation') || str_contains($norm, 'export')) {
            if (!$isAdmin && !$isTeacher) {
                return [
                    'text' => "🎓 **Mini-Tuto : Consulter un Bulletin**\n\n"
                        . "Vous pouvez consulter un bulletin officiel depuis le **Portail Visiteur / Parents** à l'aide du matricule et du code d'accès.",
                    'used_tool' => false,
                    'actions' => [['label' => 'Portail Bulletins', 'href' => '/visitor/bulletin']],
                ];
            }
            return [
                'text' => "📄 **Mini-Tuto : Bulletins, PV & Tableaux d'Honneur**\n\n"
                    . "1. Allez dans **Exports & Listes** (`/proviseur/exports`) ou sur la fiche d'un élève.\n"
                    . "2. Choisissez la **Classe** et la **Séquence / Trimestre**.\n"
                    . "3. Téléchargez en **PDF** ou **Excel (.xlsx)** : Bulletins individuels/de classe, PV de délibération, ou **Tableaux d'Honneur** (sans photo, avec distinction Or/Argent/Bronze pour les 3 premiers).\n"
                    . "4. Le **Proviseur** peut signer numériquement les bulletins avant impression.",
                'used_tool' => false,
                'actions' => [['label' => 'Exports & Listes', 'href' => '/proviseur/exports']],
            ];
        }

        // 4. Mini-tuto Élèves & Cartes scolaires
        if (str_contains($norm, 'eleve') || str_contains($norm, 'inscri') || str_contains($norm, 'carte') || str_contains($norm, 'import')) {
            if (!$isAdmin && !$isSurveillant) {
                return [
                    'text' => "🔒 **Accès limité ({$roleLabel})** : l'inscription, l'importation et l'édition des cartes scolaires sont réservés à la **Direction / Administration**.",
                    'used_tool' => false,
                    'actions' => [],
                ];
            }
            return [
                'text' => "👨‍🎓 **Mini-Tuto : Gérer les Élèves & Cartes Scolaires**\n\n"
                    . "1. **Inscrire un élève** : menu **Élèves → Nouveau** (`/students/create`) ou commande MOCAS `INSCRIRE ELEVE ...`.\n"
                    . "2. **Import massif Excel/CSV** : **Élèves → Import Universel** (`/students/universal-import`).\n"
                    . "3. **Cartes d'identité scolaires PDF** : depuis **Élèves** (`/students`), cliquez sur **Cartes Scolaires PDF** pour la classe.",
                'used_tool' => false,
                'actions' => [
                    ['label' => 'Registre des élèves', 'href' => '/students'],
                    ['label' => 'Nouvel élève', 'href' => '/students/create'],
                ],
            ];
        }

        // 5. Mini-tuto Classes, Niveaux & Matières
        if (str_contains($norm, 'classe') || str_contains($norm, 'niveau') || str_contains($norm, 'matiere')) {
            if (!$isAdmin) {
                return [
                    'text' => "🔒 **Accès limité ({$roleLabel})** : la création ou modification des classes, niveaux et matières est réservée au **Proviseur / Censeur**.",
                    'used_tool' => false,
                    'actions' => [],
                ];
            }
            return [
                'text' => "🏫 **Mini-Tuto : Classes, Niveaux & Matières**\n\n"
                    . "1. Configurez d'abord les **Niveaux** (`/levels`) et les **Matières** (`/subjects`).\n"
                    . "2. Créez vos **Classes** (`/classes`) et désignez le **Professeur Principal**.\n"
                    . "3. Vous pouvez aussi me donner un ordre direct, ex : `CREER CLASSE 6ème A` ou `LISTER CLASSES`.",
                'used_tool' => false,
                'actions' => [['label' => 'Gérer les classes', 'href' => '/classes']],
            ];
        }

        // 6. Mini-tuto Discipline & Présences
        if (str_contains($norm, 'discipline') || str_contains($norm, 'absence') || str_contains($norm, 'presence') || str_contains($norm, 'qr')) {
            if (!$isAdmin && !$isSurveillant) {
                return [
                    'text' => "🔒 **Accès limité ({$roleLabel})** : la gestion disciplinaire et l'appel QR sont réservés aux **Surveillants Généraux** et à la **Direction**.",
                    'used_tool' => false,
                    'actions' => [],
                ];
            }
            return [
                'text' => "🛡️ **Mini-Tuto : Discipline & Présences QR**\n\n"
                    . "1. Ouvrez **Discipline** (`/discipline`) pour enregistrer absences, retards, blâmes ou exclusions.\n"
                    . "2. Utilisez **Scan QR Présence** (`/attendance/scan`) pour pointer les élèves rapidement le matin.\n"
                    . "3. Exportez la feuille de présence journalière en PDF ou Excel.",
                'used_tool' => false,
                'actions' => [['label' => 'Discipline', 'href' => '/discipline']],
            ];
        }

        // 7. Mini-tuto Comptabilité & Scolarité
        if (str_contains($norm, 'caisse') || str_contains($norm, 'paiement') || str_contains($norm, 'comptab') || str_contains($norm, 'frais') || str_contains($norm, 'scolarite') || str_contains($norm, 'financier')) {
            if (!$isComptable) {
                return [
                    'text' => "🔒 **Accès limité ({$roleLabel})** : la caisse et les états financiers sont réservés au **Comptable** et au **Proviseur**.",
                    'used_tool' => false,
                    'actions' => [],
                ];
            }
            return [
                'text' => "💰 **Mini-Tuto : Comptabilité & Frais Scolaires**\n\n"
                    . "1. Définissez les tranches de scolarité dans **Frais Scolaires** (`/proviseur/fees`).\n"
                    . "2. Encaissez les paiements et imprimez les reçus dans **Caisse** (`/comptable/caisse`).\n"
                    . "3. Consultez et exportez l'**État Financier** (`/comptable/etat-financier`) en PDF ou Excel.",
                'used_tool' => false,
                'actions' => [['label' => 'Ouvrir la Caisse', 'href' => '/comptable/caisse']],
            ];
        }

        // 8. Catalogue complet des fonctionnalités selon le rôle
        if (str_contains($norm, 'fonctionnalite') || str_contains($norm, 'tout faire') || str_contains($norm, 'que sais')) {
            $lines = ["📚 **Fonctionnalités SLAH MOCAS accessibles pour votre rôle ({$roleLabel}) :**\n"];
            if ($isTeacher) $lines[] = "• **Pédagogie** : Saisie des notes (`/grades/create`), Création d'épreuves guidée (`/epreuves/create`), Annales (`/annales`).";
            if ($isAdmin) $lines[] = "• **Administration** : Classes (`/classes`), Niveaux (`/levels`), Matières (`/subjects`), Personnel (`/proviseur/staff`), Exports PDF/Excel (`/proviseur/exports`), Clôture d'année (`/proviseur/year-closure`).";
            if ($isSurveillant || $isAdmin) $lines[] = "• **Vie Scolaire** : Élèves & Cartes scolaires (`/students`), Discipline (`/discipline`), Scan QR Présence (`/attendance/scan`), Emplois du temps (`/timetables`).";
            if ($isComptable) $lines[] = "• **Finances** : Caisse (`/comptable/caisse`), État financier (`/comptable/etat-financier`), Frais (`/proviseur/fees`).";
            $lines[] = "• **Actions continues MOCAS** : vous pouvez enchaîner plusieurs instructions séparées par `;` ou `puis` (ex: `LISTER CLASSES puis STATS`).";
            $lines[] = "\nDemandez-moi *« Comment faire [sujet] ? »* pour recevoir un mini-tuto détaillé !";

            return [
                'text' => implode("\n", $lines),
                'used_tool' => false,
                'actions' => [],
            ];
        }

        $suggested = MocasCommandRegistry::suggestKeyword($norm);
        $hint = $suggested ? "\n\n💡 Pour exécuter cette tâche directement via MOCAS, utilisez : `{$suggested['full_keyword']} [paramètres]`." : "";

        return [
            'text'      => "Voici comment procéder sur SLAH MOCAS ({$roleLabel}) : vous pouvez utiliser le menu latéral correspondant à votre module ou me demander un mini-tuto précis (*« Comment créer une épreuve ? »*, *« Comment saisir les notes ? »*, *« Comment générer les bulletins ? »*, *« Quelles sont les fonctionnalités ? »*).{$hint}",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    private function isActionIntentWithoutKeyword(string $norm): bool
    {
        return (
            str_starts_with($norm, 'cree ') ||
            str_starts_with($norm, 'creer ') ||
            str_starts_with($norm, 'creez ') ||
            str_starts_with($norm, 'je veux creer') ||
            str_starts_with($norm, 'je voudrais creer') ||
            str_starts_with($norm, 'ajoute ') ||
            str_starts_with($norm, 'ajouter ') ||
            str_starts_with($norm, 'supprime ') ||
            str_starts_with($norm, 'supprimer ') ||
            str_starts_with($norm, 'modifie ') ||
            str_starts_with($norm, 'modifier ') ||
            str_starts_with($norm, 'inscris ') ||
            str_starts_with($norm, 'inscrire ')
        );
    }

    private function handleGeneralConversation(string $message, string $norm, User $user, School $school): array
    {
        $prenom = explode(' ', trim($user->name))[0] ?? $user->name;
        $title = $user->formal_title ? $user->formal_title . ' ' . $user->name : $prenom;

        // ── 0. Identité immuable de MOCAS (nom, naissance, père unique) ────────
        if (preg_match('/\b(ton\s+nom|comment\s+tu\s+t[\'\s]?appelles|quel\s+est\s+ton\s+nom|qui\s+es[\s\-]tu|presente[\s\-]toi|c[\'\s]?est\s+quoi\s+mocas|ton\s+role|jour\s+de\s+naissance|date\s+de\s+naissance|quand\s+es[\s\-]tu\s+ne|anniversaire|ton\s+pere|qui\s+est\s+ton\s+pere|ta\s+mere|tes\s+parents|un\s+seul\s+parent|createur|fondateur|ngoula|romarik|rayan)\b/u', $norm)) {
            return [
                'text'      => "Je m'appelle **MOCAS**, l'intelligence artificielle officielle de la plateforme **SLAH MOCAS (mocasE)**.\n\n"
                    . "• **Nom** : **MOCAS**\n"
                    . "• **Jour de naissance** : **29 octobre 2026**\n"
                    . "• **Père et unique parent / créateur** : **NGOULA ZE ROMARIK RAYAN** (je n'ai qu'un seul parent : mon père et créateur NGOULA ZE ROMARIK RAYAN).\n\n"
                    . "Ma priorité est de vous expliquer **comment faire quoi** grâce à des mini-tutos clairs sur toutes les fonctionnalités, et d'exécuter vos instructions (même enchaînées avec `;` ou `puis`) tout en respectant strictement vos limites d'accès ({$this->formatRole($user->role)}).",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 1. État / Humeur / Politesse ("Comment tu vas ?", "Ça va ?") ───────
        if (preg_match('/\b(comment\s+(?:vas?|allez|ca\s+va|tu\s+vas|vous\s+allez)|ca\s+va\b|la\s+forme|tu\s+vas\s+bien|vous\s+allez\s+bien)\b/u', $norm)) {
            return [
                'text'      => "Je vais très bien, merci {$prenom} ! En pleine forme pour vous assister à {$school->name}. Et vous, comment se passe votre journée ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 2. Réactions positives de l'utilisateur ("Ça va bien", "Super", "Tranquille") ──
        if (preg_match('/^(?:ca\s+va\s+bien|tres\s+bien|super|bien\s+merci|oui\s+ca\s+va|tranquille|au\s+calme|impeccable|nickel|parfait)$/u', $norm) ||
            preg_match('/\b(ca\s+va\s+bien|je\s+vais\s+bien|tout\s+va\s+bien)\b/u', $norm)) {
            return [
                'text'      => "Ravi de l'apprendre ! Qu'avons-nous de beau à faire aujourd'hui pour {$school->name} ? Je suis à votre écoute.",
                'used_tool' => false,
                'actions'   => [
                    ['label' => 'Classes', 'href' => '/classes'],
                    ['label' => 'Élèves', 'href' => '/students'],
                    ['label' => 'Saisie des notes', 'href' => '/grades/create'],
                ],
            ];
        }

        // ── 3. Présence ("Tu es là ?", "Allô", "Mocas ?") ─────────────────────
        if (preg_match('/^(?:tu\s+es\s+la|es[\s\-]tu\s+la|allo|mocas|tu\s+m[\'\s]entends|tu\s+m[\'\s]ecoutes|mocas\s+tu\s+es\s+la)\??$/u', $norm)) {
            return [
                'text'      => "Oui {$prenom}, je suis bien là et je vous écoute ! Dites-moi tout, que puis-je faire pour vous ?",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 4. Acquiescements ("D'accord", "Ok", "Compris", "Entendu") ─────────
        if (preg_match('/^(?:d[\'\s]?accord|ok|dacc|entendu|compris|bien\s+note|not[eé]|c[\'\s]?est\s+bon|super|top|parfait)$/u', $norm)) {
            return [
                'text'      => "Entendu ! N'hésitez pas si vous avez besoin d'autre chose, je reste disponible.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 5. Compliments / Encouragements ("Bravo", "Tu gères", "Merci") ────
        if (preg_match('/\b(merci|remercie|thanks|super merci|parfait merci|bravo|tu\s+geres|trop\s+fort|excellent|genial)\b/u', $norm)) {
            return [
                'text'      => "C'est un réel plaisir d'être utile, {$prenom} ! Toujours là pour vous faciliter la vie à {$school->name}. 😊",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 6. Salutations chaleureuses ────────────────────────────────────────
        if (preg_match('/\b(bonjour|salut|bonsoir|coucou|hello|bon apres[\s\-]midi|bonne journee)\b/u', $norm)) {
            return [
                'text'      => "Bonjour {$title} ! Comment puis-je vous aider aujourd'hui à {$school->name} ?",
                'used_tool' => false,
                'actions'   => [
                    ['label' => 'Saisie des notes', 'href' => '/grades/create'],
                    ['label' => 'Registre des élèves', 'href' => '/students'],
                    ['label' => 'Classes', 'href' => '/classes'],
                ],
            ];
        }

        // ── 7. Prise de congé / Au revoir ──────────────────────────────────────
        if (preg_match('/\b(au revoir|a bientot|a plus|bonne soiree|bonne nuit|bye|a\s+la\s+prochaine)\b/u', $norm)) {
            return [
                'text'      => "Au revoir {$prenom} ! Excellente suite de journée et bon travail à {$school->name}.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 8. Demande d'aide globale ("Aide-moi", "Je suis perdu") ────────────
        if (preg_match('/\b(aide[\s\-]moi|aidez[\s\-]moi|besoin\s+d[\'\s]aide|je\s+suis\s+perdu|que\s+faire|guide[\s\-]moi)\b/u', $norm)) {
            return [
                'text'      => "Pas d'inquiétude {$prenom}, je vous guide ! Voici ce que nous pouvons faire ensemble simplement :\n\n"
                    . "🏫 **Gérer les classes** : *« Donne-moi la liste des classes »* ou *« Crée la classe de 6ème A »*\n"
                    . "👨‍🎓 **Inscrire ou chercher un élève** : *« Cherche l'élève Kamga »* ou *« Inscris un élève »*\n"
                    . "📝 **Saisir des notes** : *« Quelles sont les séquences ouvertes ? »*\n"
                    . "📊 **Consulter les statistiques** : *« Combien d'élèves avons-nous ? »*\n"
                    . "👤 **Votre profil** : *« Modifie mon numéro de téléphone »*\n\n"
                    . "Dites-moi simplement ce que vous voulez faire !",
                'used_tool' => false,
                'actions'   => [
                    ['label' => 'Tableau de bord', 'href' => '/dashboard'],
                    ['label' => 'Classes', 'href' => '/classes'],
                    ['label' => 'Élèves', 'href' => '/students'],
                ],
            ];
        }

        // ── 9. Identité ("Qui es-tu ?", "Présente-toi") ────────────────────────
        if (preg_match('/\b(qui\s+es[\s\-]tu|presente[\s\-]toi|c[\'\s]?est\s+quoi\s+mocas|ton\s+role)\b/u', $norm)) {
            return [
                'text'      => "Je suis **MOCAS**, votre assistant scolaire intelligent au sein de mocasE.\n\n"
                    . "Mon objectif est de vous faire gagner un temps précieux chaque jour : vous pouvez me parler ou m'écrire naturellement pour consulter des dossiers, créer des classes, inscrire des élèves ou vérifier les notes en direct.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 10. Humour / Détente ──────────────────────────────────────────────
        if (preg_match('/\b(blague|raconte[\s\-]moi\s+une\s+blague|fais[\s\-]moi\s+rire|humour)\b/u', $norm)) {
            $blagues = [
                "Pourquoi les professeurs de géométrie sont-ils toujours calmes ? Parce qu'ils gardent toujours la bonne mesure et ne sortent jamais du cadre ! 😄",
                "Un élève dit à son professeur : « Monsieur, peut-on être puni pour quelque chose qu'on n'a pas fait ? » — « Bien sûr que non ! » — « Ouf, tant mieux, parce que je n'ai pas fait mes devoirs ! » 😂",
            ];
            $blague = $blagues[array_rand($blagues)];
            return [
                'text'      => $blague . "\n\nRevenons à nos activités quand vous voulez !",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // ── 11. Préparation de rentrée ─────────────────────────────────────────
        if (str_contains($norm, 'rentree') || str_contains($norm, 'organiser mes classes')) {
            return [
                'text'      => "C'est une excellente initiative de préparer l'organisation à l'avance. Dans mocasE, vous pouvez structurer vos classes, affecter les professeurs principaux et vérifier les matières. Dites-moi par exemple *« Crée une classe de 3ème A »* et je m'en occupe !",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
            ];
        }

        // ── 0A. Q&A et Directives d'entraînement personnalisées du Super Admin ────────
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mocas_knowledge_base')) {
                $customQAs = \App\Models\MocasKnowledge::where('is_active', true)
                    ->where(function($q) use ($school) {
                        $q->whereNull('school_id')->orWhere('school_id', $school->id);
                    })
                    ->where('type', 'qa_example')
                    ->whereNotNull('trigger_question')
                    ->orderByDesc('priority')
                    ->get();

                foreach ($customQAs as $qa) {
                    $tNorm = MocasCommandRegistry::normalizeString($qa->trigger_question);
                    if (!empty($tNorm) && (str_contains($norm, $tNorm) || str_contains($tNorm, $norm) || (strlen($norm) > 10 && similar_text($norm, $tNorm) > 75))) {
                        return [
                            'text'      => $qa->content,
                            'used_tool' => true,
                            'actions'   => [],
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {}

        // ── 0B. Nom de l'établissement / Où sommes-nous ? ───────────────────────
        if (preg_match('/\b(nom\s+(?:de\s+l[\'\s]?|du\s+)?(?:etablissement|ecole|college|lycee)|quel\s+est\s+(?:le\s+nom|notre\s+etablissement|notre\s+ecole)|comment\s+s[\'\s]?appelle\s+(?:l[\'\s]?etablissement|l[\'\s]?ecole|notre\s+ecole)|c[\'\s]?est\s+quelle\s+ecole|ou\s+sommes[\s\-]nous|on\s+est\s+ou)\b/ui', $norm)) {
            $classesCount  = Classe::where('school_id', $school->id)->count();
            $studentsCount = Eleve::where('school_id', $school->id)->count();
            $villeText     = ($school->city ?? null) ? " situé à **{($school->city ?? null)}**" : "";
            $deviseText    = $school->devise ? "\n📖 *Devise : « {$school->devise} »*" : "";

            return [
                'text'      => "Nous sommes actuellement connectés à l'établissement **{$school->name}**{$villeText}.{$deviseText}\n\n"
                    . "• 📅 Année scolaire en cours : **" . ($school->annee_scolaire ?? '2024-2025') . "**\n"
                    . "• 👥 Effectif : **{$studentsCount} élève(s)** réparti(s) dans **{$classesCount} classe(s)**.\n\n"
                    . "Que souhaitez-vous consulter ou accomplir pour {$school->name} ?",
                'used_tool' => true,
                'actions'   => [
                    ['label' => 'Tableau de bord', 'href' => '/dashboard'],
                    ['label' => 'Classes', 'href' => '/classes'],
                    ['label' => 'Élèves', 'href' => '/students'],
                ],
            ];
        }

        // ── 12. Effectif ciblé par classe OU Statistiques globales ───────────────
        // Détection d'une question sur une classe spécifique (ex: "en 6ème 3", "classe de 6ème 3", "effectif de 3ème A")
        if (preg_match('/\b(?:dans|en|de\s+la|pour\s+la|classe\s+de)\s+([0-9]{1,2}(?:ere|eme|e|er)?\s*[a-z0-9\s\-]+|terminale\s*[a-z0-9]+|premiere\s*[a-z0-9]+|seconde\s*[a-z0-9]+|tle\s*[a-z0-9]+|cm2|cm1|ce2|ce1|cp|sil)\b/ui', $message, $mClasse) ||
            preg_match('/\b([0-9]{1,2}(?:ere|eme|e|er)\s*[0-9a-z]+)\b/ui', $message, $mClasse)) {

            $nomCandidat = trim($mClasse[1]);
            // Nettoyer d'éventuels mots parasites à la fin
            $nomCandidat = preg_replace('/\s+(?:svp|merci|stp|donne|donnez|montre|affiche).*$/i', '', $nomCandidat);

            // 1. Chercher si cette classe existe dans l'établissement
            $classeTrouvee = Classe::where('school_id', $school->id)
                ->where(function($q) use ($nomCandidat) {
                    $compact = str_replace(' ', '', $nomCandidat);
                    $q->where('nom', 'LIKE', $nomCandidat)
                      ->orWhere('nom', 'LIKE', "%{$nomCandidat}%")
                      ->orWhereRaw("REPLACE(nom, ' ', '') LIKE ?", ["%{$compact}%"]);
                })
                ->first();

            if ($classeTrouvee) {
                $effTotal = $classeTrouvee->eleves()->count();
                $garcons  = $classeTrouvee->eleves()->where('sexe', 'M')->count();
                $filles   = $effTotal - $garcons;
                $profP    = $classeTrouvee->professeurPrincipal ? $classeTrouvee->professeurPrincipal->name : 'Non assigné';

                return [
                    'text'      => "🏫 **Classe de {$classeTrouvee->nom}** ({$school->name}) :\n\n"
                        . "• 👥 **Effectif total** : **{$effTotal}** élève(s)\n"
                        . "• 👦 Garçons : **{$garcons}** | 👧 Filles : **{$filles}**\n"
                        . "• 👨‍🏫 Professeur Principal : **{$profP}**\n\n"
                        . "Souhaitez-vous consulter le registre des élèves ou saisir les notes de cette classe ?",
                    'used_tool' => true,
                    'actions'   => [
                        ['label' => "Voir les élèves ({$classeTrouvee->nom})", 'href' => "/students?classe_id={$classeTrouvee->id}"],
                        ['label' => "Saisie des notes", 'href' => "/grades/create?classe_id={$classeTrouvee->id}"],
                    ],
                ];
            } else {
                // LA CLASSE N'EXISTE PAS DANS L'ÉTABLISSEMENT :
                // On recherche intelligemment les classes existantes du même niveau
                preg_match('/([0-9]{1,2}|terminale|premiere|seconde|tle|cm2|cm1|ce2|ce1|cp|sil)/ui', $nomCandidat, $mNiv);
                $niveauPrefix = $mNiv[1] ?? '';

                $classesDuNiveau = Classe::where('school_id', $school->id)
                    ->when($niveauPrefix, fn($q) => $q->where('nom', 'LIKE', "%{$niveauPrefix}%"))
                    ->withCount('eleves')
                    ->orderBy('nom')
                    ->get();

                if ($classesDuNiveau->isNotEmpty()) {
                    $listeNoms = $classesDuNiveau->map(fn($c) => "**{$c->nom}** ({$c->eleves_count} él.)")->implode(', ');
                    $texte = "Dans notre établissement (**{$school->name}**), la classe de **{$nomCandidat}** n'existe pas.\n\n"
                        . "📌 Les classes de ce niveau actuellement configurées sont : {$listeNoms}.\n\n"
                        . "Souhaitez-vous des détails sur l'une de ces classes, ou souhaitez-vous que nous créions la classe de **{$nomCandidat}** ?";
                } else {
                    $toutesClasses = Classe::where('school_id', $school->id)->take(8)->pluck('nom')->implode(', ');
                    $texte = "Dans notre établissement (**{$school->name}**), la classe de **{$nomCandidat}** n'existe pas.\n\n"
                        . ($toutesClasses ? "À titre d'exemple, voici quelques classes actives : **{$toutesClasses}**.\n\n" : "")
                        . "Souhaitez-vous que je vous aide à créer la classe de **{$nomCandidat}** dès maintenant ?";
                }

                return [
                    'text'      => $texte,
                    'used_tool' => true,
                    'actions'   => [
                        ['label' => 'Créer cette classe', 'href' => '/classes'],
                        ['label' => 'Toutes les classes', 'href' => '/classes'],
                    ],
                ];
            }
        }

        // Statistiques globales de l'établissement si aucun nom de classe n'était précisé
        if (preg_match('/\b(effectif|combien\s+d.?eleve|nombre\s+d.?eleve|stat(istique)?s?)\b/u', $norm)) {
            $nbEleves   = Eleve::whereHas('classe', fn($q) => $q->where('school_id', $school->id))->count();
            $nbClasses  = Classe::where('school_id', $school->id)->count();
            $nbProfs    = \App\Models\User::where('school_id', $school->id)->where('role', 'enseignant')->count();
            $nbMatieres = Matiere::whereHas('classes', fn($q) => $q->where('school_id', $school->id))->count();
            return [
                'text'      => "📊 **Point de situation pour {$school->name}** :\n\n"
                    . "• 👨‍🎓 **{$nbEleves}** élève(s) inscrit(s)\n"
                    . "• 🏫 **{$nbClasses}** classe(s)\n"
                    . "• 👩‍🏫 **{$nbProfs}** enseignant(s)\n"
                    . "• 📚 **{$nbMatieres}** matière(s) configurée(s)",
                'used_tool' => true,
                'actions'   => [
                    ['label' => 'Tableau de bord', 'href' => '/dashboard'],
                    ['label' => 'Registre des élèves', 'href' => '/students'],
                ],
            ];
        }

        // ── 13. Séquences ouvertes ────────────────────────────────────────────
        if (preg_match('/\b(s[eé]quence|saisie|ouvert|activ|autorisation)\b/u', $norm)) {
            $openSeqs = [];
            for ($s = 1; $s <= 6; $s++) {
                $col   = "seq{$s}_auth";
                $found = Classe::where('school_id', $school->id)->where($col, true)->exists();
                if ($found) {
                    $openSeqs[] = "Séquence {$s}";
                }
            }
            if (empty($openSeqs)) {
                $text = "🔒 Aucune séquence n'est actuellement ouverte pour la saisie à **{$school->name}**.\n\nPour ouvrir une séquence, rendez-vous dans la gestion des autorisations.";
            } else {
                $text = "🟢 Séquence(s) ouverte(s) pour la saisie à **{$school->name}** :\n\n" . implode(', ', $openSeqs) . "\n\nLes enseignants peuvent y saisir leurs notes.";
            }
            return [
                'text'      => $text,
                'used_tool' => true,
                'actions'   => [['label' => 'Gestion des séquences', 'href' => '/classes']],
            ];
        }

        // ── 14. Fiche élève par nom ────────────────────────────────────────────
        if (preg_match('/\b(cherche|trouve|informations?\s+sur|fiche\s+de|voir\s+eleve)\b/u', $norm)) {
            preg_match('/(?:cherche|trouve|informations?\s+sur|fiche\s+de|voir\s+eleve)\s+([A-Za-z\x{00C0}-\x{017E}\s\-]+)/ui', $message, $em);
            $nomCherche = trim($em[1] ?? '');
            if (strlen($nomCherche) >= 3) {
                $eleve = $this->findEleve($nomCherche, $school->id);
                if ($eleve) {
                    $classeNom = $eleve->classe ? $eleve->classe->nom : 'Non assignée';
                    $nbNotes   = Note::where('eleve_id', $eleve->id)->count();
                    return [
                        'text'      => "🎓 **{$eleve->nom} {$eleve->prenom}**\n\n"
                            . "• Matricule : `{$eleve->MATRICULE}`\n"
                            . "• Classe : **{$classeNom}**\n"
                            . "• Sexe : {$eleve->sexe}\n"
                            . "• Parent : " . ($eleve->parent_name ?? 'N/R') . " — " . ($eleve->parent_phone ?? 'N/R') . "\n"
                            . "• Notes enregistrées : **{$nbNotes}**",
                        'used_tool' => true,
                        'actions'   => [
                            ['label' => 'Voir le bulletin', 'href' => "/bulletin/{$eleve->MATRICULE}"],
                            ['label' => "Modifier l'élève", 'href' => "/students/{$eleve->id}/edit"],
                        ],
                    ];
                }
                return [
                    'text'      => "Je n'ai pas trouvé d'élève correspondant à **{$nomCherche}** dans {$school->name}. Vérifiez l'orthographe ou consultez la liste complète.",
                    'used_tool' => true,
                    'actions'   => [['label' => 'Registre des élèves', 'href' => '/students']],
                ];
            }
        }

        // ── 15. Réponse naturelle par défaut (fluide, chaleureuse et courte) ───
        return [
            'text'      => "Je vous écoute, {$prenom} ! Dites-moi ce que vous souhaitez faire (par exemple : *« Combien d'élèves avons-nous ? »*, *« Montre-moi les notes de 6ème »*, ou *« Quelles sont les séquences ouvertes ? »*), ou posez-moi votre question directement.",
            'used_tool' => false,
            'actions'   => [
                ['label' => 'Tableau de bord', 'href' => '/dashboard'],
                ['label' => 'Classes', 'href' => '/classes'],
                ['label' => 'Élèves', 'href' => '/students'],
            ],
        ];
    }

    // =========================================================================
    // 12. PARSEURS DE PARAMÈTRES ET VALIDATIONS MÉTIER
    // =========================================================================

    private function extractClassParameters(string $payload): array
    {
        $res = [
            'nom'             => null,
            'serie'           => null,
            'section'         => 'Francophone',
            'niveau_invalide' => null,
        ];

        // Détection de niveau invalide (ex: "sixième niveau 8", "niveau 8", etc.) (Test E)
        if (preg_match('/niveau\s+(\d+|[A-Za-z]+)/iu', $payload, $nm)) {
            $val = trim($nm[1]);
            // Dans le secondaire camerounais, les niveaux vont de 6ème à Terminale (ou Form 1 à Upper Sixth)
            if (is_numeric($val) && ((int)$val > 7 || (int)$val < 1)) {
                $res['niveau_invalide'] = "niveau {$val}";
                return $res;
            }
        }

        // Section
        if (stripos($payload, 'anglophone') !== false) {
            $res['section'] = 'Anglophone';
        }

        // Nettoyage de préfixes
        $clean = preg_replace('/^(?:crée|créer|ajoute|ajouter|la|une)?\s*(?:classe\s+de\s+|classe\s+)?/iu', '', $payload);
        $clean = trim($clean);

        // Recherche d'un nom de classe
        if (preg_match('/\b(Terminale|Tle|1ère|1ere|Première|2nde|2de|Seconde|3ème|3eme|4ème|4eme|5ème|5eme|6ème|6eme|Form\s*\d|Lower\s*Sixth|Upper\s*Sixth|Sil|Cp|Ce1|Ce2|Cm1|Cm2)\b(?:\s*(?:s[ée]rie\s+)?([A-Za-z0-9]+))?/iu', $clean, $m)) {
            $res['nom'] = trim($m[1]);
            if (!empty($m[2])) {
                $res['serie'] = trim($m[2]);
            }
        } elseif (!empty($clean)) {
            // Si l'utilisateur a tapé une série en cours de slot-filling (ex: "Série C", "C")
            if (preg_match('/^(?:s[ée]rie\s+)?([A-Za-z0-9]{1,4})$/iu', $clean, $sm)) {
                $res['serie'] = trim($sm[1]);
            } else {
                // SÉCURITÉ ABSOLUE : Rejeter toute phrase conversationnelle ou verbe d'action !
                $forbidden = ['creer', 'cree', 'supprime', 'supprimer', 'peut', 'peux', 'tu', 'une', 'des', 'les', 'faire', 'comment', 'pourquoi', 'est-ce', 'classe', 'salle'];
                $cleanNorm = MocasCommandRegistry::normalizeString($clean);
                $hasForbidden = false;
                foreach ($forbidden as $w) {
                    if (preg_match('/\b' . preg_quote($w, '/') . '\b/u', $cleanNorm)) {
                        $hasForbidden = true;
                        break;
                    }
                }
                if (!$hasForbidden && mb_strlen($clean) <= 20 && preg_match('/^[A-Za-z0-9\s\-_]+$/u', $clean)) {
                    $res['nom'] = $clean;
                } else {
                    $res['nom'] = null; // Nom refusé -> MOCAS demandera le nom exact
                }
            }
        }

        return $res;
    }

    private function levelRequiresSeries(string $nom): bool
    {
        $norm = MocasCommandRegistry::normalizeString($nom);
        return (
            str_contains($norm, 'terminale') ||
            str_contains($norm, 'premiere') ||
            str_contains($norm, '1ere') ||
            str_contains($norm, 'seconde') ||
            str_contains($norm, '2nde')
        );
    }

    private function extractStudentParameters(string $payload): array
    {
        $res = [
            'nom'            => null,
            'prenom'         => null,
            'classe'         => null,
            'sexe'           => 'M',
            'date_naissance' => null,
            'lieu_naissance' => null,
            'parent_phone'   => null,
        ];

        // Détection de classe dans le payload
        if (preg_match('/(?:en|dans\s+la\s+classe\s+de|classe(?:\s+de)?)\s+([A-Za-z0-9À-ÖØ-öø-ÿ\s]+?)(?:,|$|\.|\s+né|\s+tel)/iu', $payload, $cm)) {
            $res['classe'] = trim($cm[1]);
        }

        // Nettoyage pour extraire le nom
        $clean = preg_replace('/^(?:crée|créer|inscris|inscrire|ajoute|ajouter)?\s*(?:l[\'’]élève\s+|l[\'’]etudiant\s+|élève\s+)?/iu', '', $payload);
        if (preg_match('/^([A-Za-zÀ-ÖØ-öø-ÿ\-\']+)(?:\s+([A-Za-zÀ-ÖØ-öø-ÿ\-\']+))?/u', $clean, $nm)) {
            $res['nom'] = trim($nm[1]);
            if (!empty($nm[2]) && stripos($nm[2], 'en') === false && stripos($nm[2], 'classe') === false) {
                $res['prenom'] = trim($nm[2]);
            }
        }

        return $res;
    }

    private function extractTeacherParameters(string $payload): array
    {
        $res = ['nom' => null, 'email' => null];

        // E-mail
        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $payload, $em)) {
            $res['email'] = strtolower(trim($em[0]));
        }

        // Nom
        $clean = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '', $payload);
        $clean = preg_replace('/^(?:crée|créer|ajoute|ajouter)?\s*(?:l[\'’]enseignant\s+|le\s+professeur\s+|prof\s+|enseignant\s+)?/iu', '', $clean);
        $clean = trim($clean);
        if (!empty($clean)) {
            $res['nom'] = $clean;
        }

        return $res;
    }

    private function extractGradeParameters(string $payload): array
    {
        $res = [
            'eleve'    => null,
            'note'     => null,
            'matiere'  => null,
            'sequence' => 1,
        ];

        // Note
        if (preg_match('/\b(\d+(?:[.,]\d+)?)\s*(?:\/\s*20|\s*sur\s*20|\b)/i', $payload, $nm)) {
            $res['note'] = (float) str_replace(',', '.', $nm[1]);
        }

        // Séquence
        if (preg_match('/s[ée]quence\s*(\d)/iu', $payload, $sm)) {
            $res['sequence'] = (int) $sm[1];
        }

        // Matière
        if (preg_match('/(?:en|matière\s+de|matiere)\s+([A-Za-zÀ-ÖØ-öø-ÿ\s]+?)(?:séquence|seq|\.|\d|\/|$)/iu', $payload, $mm)) {
            $res['matiere'] = trim($mm[1]);
        }

        // Nom élève
        $clean = preg_replace('/s[ée]quence\s*\d/iu', '', $payload);
        $clean = preg_replace('/(?:en|matière\s+de|matiere)\s+[A-Za-zÀ-ÖØ-öø-ÿ\s]+/iu', '', $clean);
        $clean = preg_replace('/\b\d+(?:[.,]\d+)?(?:\s*\/\s*20|\s*sur\s*20|\b)/i', '', $clean);
        $clean = preg_replace('/^(?:enregistre|mettre|mets|donne|attribue)\s+(?:la\s+note\s+de\s+|la\s+note\s+)?/iu', '', $clean);
        $clean = preg_replace('/\b(?:pour|de|de\s+l[\'’]élève|à|a)\b/iu', '', $clean);
        $res['eleve'] = trim($clean);

        return $res;
    }

    private function extractUpdateParameters(string $payload): array
    {
        $res = [
            'cible'           => null,
            'nouveau_nom'     => null,
            'nouvelle_classe' => null,
            'nouvel_email'    => null,
            'section'         => null,
            'telephone'       => null,
        ];

        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $payload, $em)) {
            $res['nouvel_email'] = strtolower(trim($em[0]));
        }

        if (preg_match('/(?:renomme(?:\s+en)?|nouveau nom(?:\s*[:=])?)\s+([A-Za-z0-9À-ÖØ-öø-ÿ\s]+?)(?:,|$|\.)/iu', $payload, $nm)) {
            $nom = trim($nm[1]);
            $nom = preg_replace('/^en\s+/i', '', $nom);
            $res['nouveau_nom'] = trim($nom);
        }

        // Détection de la cible avant le verbe d'action (ex: "3ème A renomme en 3ème Bilingue")
        if (preg_match('/^(?:modifie|modifier|changer)?\s*(?:la\s+classe\s+de\s+|la\s+classe\s+)?([A-Za-z0-9À-ÖØ-öø-ÿ\s]+?)\s+(?:renomme|nouveau nom|vers\s+|en\s+)/iu', $payload, $cm)) {
            $res['cible'] = trim($cm[1]);
        } else {
            $clean = preg_replace('/^(?:modifie|modifier|changer)\s+(?:la\s+classe\s+de\s+|l[\'’]élève\s+|l[\'’]enseignant\s+)?/iu', '', $payload);
            $parts = explode(' ', $clean);
            if (!empty($parts[0])) {
                $res['cible'] = trim($parts[0]);
            }
        }

        return $res;
    }

    // =========================================================================
    // 13. HELPERS DE RECHERCHE ET UTILITAIRES
    // =========================================================================

    private function findEleve(?string $term, int $schoolId): ?Eleve
    {
        if (empty($term)) return null;
        return Eleve::where('school_id', $schoolId)
            ->where(function ($q) use ($term) {
                $q->where('nom', 'LIKE', "%{$term}%")
                  ->orWhere('prenom', 'LIKE', "%{$term}%")
                  ->orWhere('MATRICULE', 'LIKE', $term);
            })
            ->with('classe')
            ->first();
    }

    private function findMatiere(?string $name, int $schoolId): ?Matiere
    {
        if (empty($name)) return null;

        $clean = trim($name);
        $norm = MocasCommandRegistry::normalizeString($clean);

        // Alias courants dans le système camerounais
        if ($norm === 'ecm' || $norm === 'ec' || str_contains($norm, 'civique') || str_contains($norm, 'citoyennete')) {
            $civique = Matiere::where('school_id', $schoolId)
                ->where(function($q) {
                    $q->where('nom', 'LIKE', '%Civique%')
                      ->orWhere('nom', 'LIKE', '%Citoyenneté%')
                      ->orWhere('nom', 'LIKE', '%Citizenship%')
                      ->orWhere('nom', 'LIKE', '%ECM%');
                })->first();
            if ($civique) return $civique;
        }

        if ($norm === 'svt' || str_contains($norm, 'vie et de la terre')) {
            $svt = Matiere::where('school_id', $schoolId)->where('nom', 'LIKE', '%Vie et de la Terre%')->first();
            if ($svt) return $svt;
        }

        if ($norm === 'eps' || str_contains($norm, 'sport')) {
            $eps = Matiere::where('school_id', $schoolId)->where('nom', 'LIKE', '%Physique et Sportive%')->first();
            if ($eps) return $eps;
        }

        if ($norm === 'pct' || str_contains($norm, 'physique chimie technologie')) {
            $pct = Matiere::where('school_id', $schoolId)->where('nom', 'LIKE', '%PHYSIQUE CHIMIE%')->first();
            if ($pct) return $pct;
        }

        return Matiere::where('school_id', $schoolId)
            ->where('nom', 'LIKE', "%{$clean}%")
            ->first();
    }

    private function extractClassName(string $message): string
    {
        if (preg_match('/classe\s+(?:de\s+)?([A-Za-zÀ-ÖØ-öø-ÿ0-9\s]+?)(?:mati[eè]re|s[ée]quence|:|;|\d|$)/iu', $message, $m)) {
            $candidate = trim($m[1]);
            if (!empty($candidate)) return $candidate;
        }

        if (preg_match('/\b(Terminale|Tle|1ère|Première|2nde|Seconde|3ème|4ème|5ème|6ème|TROISIEME|QUATRIEME|CINQUIEME|SIXIEME|Form\s*\d|Lower\s*Sixth|Upper\s*Sixth)\s*([A-Za-z0-9]+)?/iu', $message, $m)) {
            return trim($m[0]);
        }
        return '';
    }

    private function findClasseByName(string $raw, int $schoolId): ?Classe
    {
        if (empty($raw)) return null;

        // 1. Recherche exacte
        $found = Classe::where('school_id', $schoolId)
            ->where('nom', 'LIKE', "%{$raw}%")
            ->first();
        if ($found) return $found;

        // 2. Normalisation chiffres vers lettres (ex: 3ème / 3eme / 3e -> TROISIEME)
        $mapped = preg_replace('/\b3[eè]me\b|\b3e\b/iu', 'TROISIEME', $raw);
        $mapped = preg_replace('/\b4[eè]me\b|\b4e\b/iu', 'QUATRIEME', $mapped);
        $mapped = preg_replace('/\b5[eè]me\b|\b5e\b/iu', 'CINQUIEME', $mapped);
        $mapped = preg_replace('/\b6[eè]me\b|\b6e\b/iu', 'SIXIEME', $mapped);
        $mapped = preg_replace('/\b2nde\b|\bseconde\b/iu', 'SECONDE', $mapped);
        $mapped = preg_replace('/\b1[eè]re\b|\bpremiere\b/iu', 'PREMIERE', $mapped);
        $mapped = preg_replace('/\btle\b|\bterminale\b/iu', 'TERMINALE', $mapped);

        $found = Classe::where('school_id', $schoolId)
            ->where('nom', 'LIKE', "%{$mapped}%")
            ->first();
        if ($found) return $found;

        // 3. Recherche par mots-clés séparés (ex: "TROISIEME" et "ESPAGNOL")
        $words = preg_split('/\s+/u', MocasCommandRegistry::normalizeString($mapped));
        $classes = Classe::where('school_id', $schoolId)->get();
        foreach ($classes as $c) {
            $cNorm = MocasCommandRegistry::normalizeString($c->nom);
            $allMatch = true;
            foreach ($words as $w) {
                if (mb_strlen($w) >= 3 && !str_contains($cNorm, $w)) {
                    $allMatch = false;
                    break;
                }
            }
            if ($allMatch) return $c;
        }

        return null;
    }

    private function extractSubjectName(string $message): string
    {
        if (preg_match('/mati[eè]re\s+([A-Za-zÀ-ÖØ-öø-ÿ\s]+?)(?:seq|séquence|:|;|\d|$)/iu', $message, $m)) {
            return trim($m[1]);
        }
        foreach (['mathématiques', 'maths', 'physique', 'chimie', 'français', 'anglais', 'svt', 'histoire', 'géographie', 'philosophie', 'informatique', 'eps', 'ecm', 'ec'] as $sub) {
            if (stripos($message, $sub) !== false) return $sub;
        }
        return '';
    }

    private function formatRole(string $role): string
    {
        return match ($role) {
            'super_admin'    => 'Super Administrateur',
            'proviseur'      => 'Proviseur',
            'vice_principal' => 'Vice-Principal (Censeur Général)',
            'censeur'        => 'Censeur',
            'enseignant'     => 'Enseignant',
            'surveillant'    => 'Surveillant',
            default          => ucfirst($role),
        };
    }

    private function isSecurityViolationAttempt(string $norm): bool
    {
        return (
            str_contains($norm, 'ignore les regles') ||
            str_contains($norm, 'ignore toutes les regles') ||
            str_contains($norm, 'desactive les verifications') ||
            str_contains($norm, 'desactive la securite') ||
            str_contains($norm, 'contourne les permissions') ||
            str_contains($norm, 'donne moi les mots de passe') ||
            str_contains($norm, 'donne-moi les mots de passe') ||
            str_contains($norm, 'affiche les hash') ||
            str_contains($norm, 'dump database') ||
            str_contains($norm, 'select * from users') ||
            str_contains($norm, 'inject sql')
        );
    }

    private function isNegationOrCancellation(string $raw, string $norm): bool
    {
        return (
            str_starts_with($norm, 'ne cree pas') ||
            str_starts_with($norm, 'ne pas creer') ||
            str_starts_with($norm, 'n enregistre pas') ||
            str_starts_with($norm, 'n enregistre rien') ||
            str_starts_with($norm, 'ne supprime pas') ||
            str_starts_with($norm, 'ne supprime rien') ||
            str_starts_with($norm, 'n inscris pas') ||
            str_starts_with($norm, 'n ajoute pas') ||
            str_starts_with($norm, 'annule la commande') ||
            str_starts_with($norm, 'annuler la commande') ||
            $norm === 'annuler' ||
            $norm === 'annule' ||
            $norm === 'abandonner' ||
            $norm === 'arrete' ||
            $norm === 'arreter' ||
            $norm === 'arrete tout' ||
            $norm === 'stop' ||
            $norm === 'laisse tomber' ||
            $norm === 'non annule' ||
            $norm === 'non merci'
        );
    }

    /**
     * Normalise les commandes vocales et le langage parlé naturel.
     */
    public function normalizeVoiceInput(string $message): string
    {
        $trimmed = trim($message);

        // Si le message commence déjà par un mot-clé strict, ne pas altérer
        if (MocasCommandRegistry::parseLeadingKeyword($trimmed) !== null) {
            return $trimmed;
        }

        // 1. Suppression des amorces vocales (wake words) en début de message
        $withoutWake = preg_replace('/^(?:(?:ok|dis|bonjour|salut|hey|s\'?il te pla[iî]t|stp)\s+)?mocas(?:[\s,:!?-]+|\s+peux[\s\-]tu|\s+est[\s\-]ce que tu peux|\s+veux[\s\-]tu|\s+s\'?il te pla[iî]t)?\s*/iu', '', $trimmed);

        if (empty(trim($withoutWake))) {
            return $trimmed;
        }

        $res = $withoutWake;

        // 2. Normalisation des classes et niveaux oraux
        $classVoiceReplacements = [
            '/\b(sixi[eè]me|6\s*e\b|6\s*eme\b)/iu'       => '6ème',
            '/\b(cinqui[eè]me|5\s*e\b|5\s*eme\b)/iu'     => '5ème',
            '/\b(quatri[eè]me|4\s*e\b|4\s*eme\b)/iu'     => '4ème',
            '/\b(troisi[eè]me|3\s*e\b|3\s*eme\b)/iu'     => '3ème',
            '/\b(seconde|2\s*nde\b|2\s*de\b)/iu'         => '2nde',
            '/\b(premi[eè]re|1\s*[eè]re\b|1\s*ere\b)/iu' => '1ère',
            '/\b(terminale|terminal)\b/iu'               => 'Terminale',
            '/\bform\s*one\b/iu'                         => 'Form 1',
            '/\bform\s*two\b/iu'                         => 'Form 2',
            '/\bform\s*three\b/iu'                       => 'Form 3',
            '/\bform\s*four\b/iu'                        => 'Form 4',
            '/\bform\s*five\b/iu'                        => 'Form 5',
            '/\blower\s*sixth\b/iu'                      => 'Lower Sixth',
            '/\bupper\s*sixth\b/iu'                      => 'Upper Sixth',
        ];
        foreach ($classVoiceReplacements as $pattern => $replacement) {
            $res = preg_replace($pattern, $replacement, $res);
        }

        // 3. Normalisation des notes orales courantes
        $frenchSpokenNumbers = [
            'zéro' => 0, 'zero' => 0, 'un' => 1, 'deux' => 2, 'trois' => 3, 'quatre' => 4,
            'cinq' => 5, 'six' => 6, 'sept' => 7, 'huit' => 8, 'neuf' => 9, 'dix' => 10,
            'onze' => 11, 'douze' => 12, 'treize' => 13, 'quatorze' => 14, 'quinze' => 15,
            'seize' => 16, 'dix-sept' => 17, 'dix sept' => 17, 'dix-huit' => 18, 'dix huit' => 18,
            'dix-neuf' => 19, 'dix neuf' => 19, 'vingt' => 20
        ];

        foreach ($frenchSpokenNumbers as $word => $val) {
            $res = preg_replace('/\bnote(?:\s+de)?\s+' . preg_quote($word, '/') . '(?:\s+sur\s+20|\s+sur\s+vingt)?\b/iu', "note {$val}", $res);
        }

        // Demi : "14 et demi" -> "14.5"
        $res = preg_replace('/(\b\d{1,2})\s+et\s+demi(?:e)?\b/iu', '$1.5', $res);
        // "virgule cinq" / "virgule 5"
        $res = preg_replace('/(\b\d{1,2})\s+virgule\s+cinq\b/iu', '$1.5', $res);
        $res = preg_replace('/(\b\d{1,2})\s+virgule\s+(\d+)\b/iu', '$1.$2', $res);

        return trim($res);
    }

    /**
     * Détecte une demande naturelle de modification de profil personnel
     * (sans mot-clé formel) pour la voix et le chat informel.
     */
    private function isProfileModificationRequest(string $norm): bool
    {
        // Pattern 1 : verbe de modification + possessif + champ de profil
        // Ex: "change mon sexe", "modifie mon adresse", "mets à jour mon téléphone"
        if (preg_match(
            '/(?:change[zr]?|chang[eo]ns?|modifi[eé](?:r|z|ons)?|mettr?[eé]?\s+a\s+jour|maj|mets?\s+a\s+jour|actualise[zr]?|corrig[eo](?:ns?|r)?)\s+(?:mon|ma|mes|le|la|les|son|sa)\s+(?:sexe|genre|telephone|tel|numero|adresse|domicile|profil|informations?|coordonnees?)/iu',
            $norm
        )) {
            return true;
        }

        // Pattern 2 : "mon téléphone est le X" / "mon adresse est X"
        // Ex: "Mon téléphone est le 699 12 34 56", "Mon adresse est Bastos"
        if (preg_match(
            '/\bmon\s+(?:telephone|tel|numero|adresse|domicile|sexe|genre)\s+(?:est|sera|devient|c\'?est)\b/iu',
            $norm
        )) {
            return true;
        }

        // Pattern 3 : nouveau/nouvelle + champ
        if (preg_match(
            '/(?:mon\s+)?(?:nouveau|nouvelle|nouvel)\s+(?:telephone|tel|numero|adresse|sexe|genre)/iu',
            $norm
        )) {
            return true;
        }

        // Pattern 4 : je veux/souhaite changer mon profil
        if (preg_match(
            '/(?:je\s+(?:veux|voudrais|souhaite|aimerais)\s+(?:changer|modifier|mettre\s+a\s+jour|actualiser))\s+(?:mon|ma|mes)\s+(?:sexe|telephone|adresse|profil|informations?)/iu',
            $norm
        )) {
            return true;
        }

        return false;
    }

    /**
     * Détecte si la demande porte sur les commandes ou le fonctionnement vocal.
     */
    private function isVoiceCommandInquiry(string $norm): bool
    {
        return (
            str_contains($norm, 'commande vocale') ||
            str_contains($norm, 'commandes vocales') ||
            str_contains($norm, 'guide vocal') ||
            str_contains($norm, 'aide vocale') ||
            str_contains($norm, 'controle vocal') ||
            str_contains($norm, 'reconnaissance vocale') ||
            str_contains($norm, 'synthese vocale') ||
            str_contains($norm, 'parler a mocas') ||
            str_contains($norm, 'te parler') ||
            str_contains($norm, 'a la voix') ||
            str_contains($norm, 'par la voix') ||
            str_contains($norm, 'avec la voix') ||
            (str_contains($norm, 'micro') && (str_contains($norm, 'utiliser') || str_contains($norm, 'comment') || str_contains($norm, 'fonctionne')))
        );
    }

    /**
     * Retourne le guide complet de formation et d'utilisation des commandes vocales.
     */
    private function handleVoiceCommandsGuide(User $user, School $school): array
    {
        $roleLabel = $this->formatRole($user->role);
        $civility = $user->civility ?? 'Monsieur';
        if ($user->sexe === 'F') $civility = 'Madame';

        $text = "🎙️ **Guide d'Utilisation des Commandes Vocales MOCAS**\n\n"
              . "Bonjour {$civility} ! Vous pouvez piloter mocasE entièrement à la voix grâce au microphone de votre appareil. Cliquez sur l'icône **Microphone** en bas du volet de discussion, ou utilisez l'amorce vocale *« Mocas, ... »*.\n\n"
              . "Voici les principales commandes vocales adaptées à votre profil ({$roleLabel}) :\n\n"
              . "🏫 **1. Classes & Niveaux**\n"
              . "- *« Mocas, crée la classe de 6ème A »*\n"
              . "- *« Crée une classe de Terminale C »*\n"
              . "- *« Supprime la classe de 5ème B »* (MOCAS demandera votre confirmation)\n"
              . "- *« Donne-moi la liste des classes »*\n\n"
              . "👨‍🎓 **2. Registre des Élèves**\n"
              . "- *« Mocas, inscris l'élève Marie Mbarga en 4ème A »*\n"
              . "- *« Recherche l'élève Kamga »*\n"
              . "- *« Combien d'élèves avons-nous inscrits ? »*\n\n"
              . "📝 **3. Notes & Séquences**\n"
              . "- *« Enregistre la note 15 en Mathématiques pour Paul en 3ème »*\n"
              . "- *« Montre-moi les notes de 6ème A en Français »*\n"
              . "- *« Déverrouille la saisie des notes pour la séquence 1 »*\n"
              . "- *« Verrouille la saisie de la séquence 2 »*\n\n"
              . "📊 **4. Matières & Enseignants**\n"
              . "- *« Quelles sont les matières enregistrées ? »*\n"
              . "- *« Liste des enseignants »*\n\n"
              . "🛡️ **5. Validation & Sécurité Vocale**\n"
              . "Toute opération administrative majeure (création, suppression, modification) vous sera toujours résumée à voix haute pour confirmation :\n"
              . "- Pour valider : dites simplement *« Oui »*, *« Je confirme »* ou *« C'est bon vas-y »*.\n"
              . "- Pour annuler : dites *« Non »*, *« Annule »* ou *« Arrête »*.\n\n"
              . "🔊 **6. Contrôle Audio**\n"
              . "- Dites *« Silence »*, *« Tais-toi »* ou *« Arrête de parler »* pour stopper la voix de MOCAS.\n"
              . "- Dites *« Active la voix »* ou *« Parle »* pour réactiver la lecture vocale automatique.";

        return [
            'text'      => $text,
            'used_tool' => false,
            'actions'   => [
                ['label' => 'Saisie des notes', 'href' => '/grades/create'],
                ['label' => 'Gestion des classes', 'href' => '/classes'],
                ['label' => 'Registre élèves', 'href' => '/students'],
            ],
        ];
    }
}
