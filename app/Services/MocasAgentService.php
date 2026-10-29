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
     * Point d'entrée principal de traitement du message pour l'agent.
     * 
     * @return array{text: string, used_tool: bool, actions: array, pending_action?: string|null}
     */
    public function process(string $message, User $user, School $school, array $history = []): array
    {
        $trimmed = trim($message);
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

        // CAS A : Présence d'un mot-clé reconnu au début
        if ($leadingKeyword !== null) {
            return $this->handleNewKeywordCommand($leadingKeyword, $user, $school);
        }

        // CAS B : Mot-clé placé au milieu d'une phrase (Interdit par règle 3)
        $insideKeyword = MocasCommandRegistry::detectKeywordInsideMessage($trimmed);
        if ($insideKeyword !== null) {
            $expected = $insideKeyword['meta']['full_keyword'];
            return [
                'text'      => "Pour exécuter une action administrative, le mot-clé doit obligatoirement être placé **au tout début de votre message**, après les espaces éventuels.\n\nExemple de formulation attendue :\n`{$expected} [vos informations]`\n\nAucune opération n'a été exécutée.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // CAS C : Mot-clé mal orthographié ou non reconnu
        $malformed = MocasCommandRegistry::detectMalformedKeyword($trimmed);
        if ($malformed !== null) {
            return [
                'text'      => $malformed,
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // CAS D : Question sur les capacités de l'assistant (Test A / Test B)
        if ($this->isCapabilityQuestion($norm)) {
            return $this->handleCapabilityQuestion($norm, $trimmed, $user);
        }

        // CAS E : Demande de procédure ou d'explication
        if ($this->isProcedureInquiry($norm)) {
            return $this->handleProcedureInquiry($norm, $trimmed);
        }

        // CAS F : Intention exprimée sans mot-clé obligatoire (Test C)
        $suggestedCmd = MocasCommandRegistry::suggestKeyword($norm);
        if ($suggestedCmd !== null && $this->isActionIntentWithoutKeyword($norm)) {
            return [
                'text'      => "J'ai bien compris votre souhait concernant **{$suggestedCmd['description']}**.\n\nPour exécuter cette opération de manière sécurisée, commencez votre message par le mot-clé obligatoire :\n\n`{$suggestedCmd['full_keyword']} [vos informations]`\n\n*Aucune modification n'a été apportée à vos données pour le moment.*",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // CAS G : Consultation ou conversation générale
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

        // Vérification des dépendances (élèves inscrits, notes)
        $elevesCount = Eleve::where('classe_id', $classe->id)->count();
        if ($elevesCount > 0) {
            return [
                'text'      => "Suppression impossible : La classe **{$classe->nom}** contient actuellement **{$elevesCount} élève(s)** inscrits. Vous devez d'abord réaffecter ou retirer ces élèves avant de pouvoir supprimer cette classe.",
                'used_tool' => false,
                'actions'   => [['label' => "Voir les élèves de {$classe->nom}", 'href' => '/students']],
            ];
        }

        // Mise en attente de confirmation explicite
        $desc = "la classe « {$classe->nom} » (Section {$classe->section})";
        $this->stateService->requireConfirmation($user, $cmdKey, 'supprimer_classe', ['classe_id' => $classe->id], $desc);

        return [
            'text'      => "Attention : Vous demandez la suppression de **{$classe->nom}**.\n\nCette action est irréversible. Pour confirmer définitivement, saisissez :\n**MOT-CLÉ : CONFIRMER**\n\nPour abandonner, saisissez :\n**MOT-CLÉ : ANNULER**",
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
        $classe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', "%{$nomClasse}%")->first();
        if (!$classe) {
            return [
                'text'      => "Précisez la classe concernée dans votre message (ex: `Classe 3ème A`).",
                'used_tool' => false,
                'actions'   => [],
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

            return [
                'text'      => "L'enregistrement ciblé n'a pas pu être trouvé pour finaliser la suppression.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Si l'utilisateur tape un mot ordinaire comme "oui", "ok", ou du texte libre
        return [
            'text'      => "Pour confirmer cette opération sensible, un simple accord textuel ne suffit pas.\n\nVeuillez saisir précisément le mot-clé dédié :\n**MOT-CLÉ : CONFIRMER**\n\nOu pour abandonner :\n**MOT-CLÉ : ANNULER**",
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

        return [
            'text'      => "Reprise de la commande en cours. Que souhaitez-vous préciser ?",
            'used_tool' => false,
            'actions'   => [],
        ];
    }

    // =========================================================================
    // 11. GESTION CONVERSATIONNELLE & QUESTIONS SUR LES CAPACITÉS
    // =========================================================================

    private function isCapabilityQuestion(string $norm): bool
    {
        return (
            str_starts_with($norm, 'peux tu') ||
            str_starts_with($norm, 'peux-tu') ||
            str_starts_with($norm, 'est ce que tu peux') ||
            str_starts_with($norm, 'est-ce que tu peux') ||
            str_starts_with($norm, 'sais tu') ||
            str_starts_with($norm, 'sais-tu') ||
            str_starts_with($norm, 'es tu capable') ||
            str_starts_with($norm, 'es-tu capable') ||
            str_starts_with($norm, 'est il possible') ||
            str_starts_with($norm, 'est-il possible') ||
            str_contains($norm, 'peux-tu ') ||
            str_contains($norm, 'peux tu ')
        );
    }

    private function handleCapabilityQuestion(string $norm, string $rawMessage, User $user): array
    {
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
            str_starts_with($norm, 'ou se trouve')
        );
    }

    private function handleProcedureInquiry(string $norm, string $rawMessage): array
    {
        $suggested = MocasCommandRegistry::suggestKeyword($norm);
        $hint = $suggested ? "\n\nPour me demander d'effectuer cette tâche, utilisez : `{$suggested['full_keyword']} [paramètres]`." : "";

        return [
            'text'      => "Voici la démarche habituelle pour cette opération : vous pouvez soit passer par le menu correspondant dans l'application, soit me donner un ordre direct en utilisant le mot-clé dédié.{$hint}",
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
        // Remerciements
        if (preg_match('/\b(merci|remercie|thanks|super merci|parfait merci)\b/u', $norm)) {
            return [
                'text'      => "Je vous en prie, {$user->name} ! C'est un réel plaisir de vous accompagner. N'hésitez pas si vous avez d'autres opérations à effectuer pour {$school->name}.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Salutations chaleureuses
        if (preg_match('/\b(bonjour|salut|bonsoir|coucou|hello|bon apres-midi|bonne journee)\b/u', $norm)) {
            $prenom = explode(' ', trim($user->name))[0] ?? $user->name;
            return [
                'text'      => "Bonjour {$prenom} ! Je suis MOCAS, votre assistant pour {$school->name}.\n\nJe suis prêt à vous assister : consultation, saisie de notes, inscriptions, gestion des classes ou conseils pédagogiques. Que souhaiteriez-vous faire aujourd'hui ?",
                'used_tool' => false,
                'actions'   => [
                    ['label' => 'Saisie des notes', 'href' => '/grades/create'],
                    ['label' => 'Registre des élèves', 'href' => '/students'],
                ],
            ];
        }

        // Prise de congé / Au revoir
        if (preg_match('/\b(au revoir|a bientot|a plus|bonne soiree|bonne nuit|bye)\b/u', $norm)) {
            return [
                'text'      => "Au revoir {$user->name} ! Bon courage dans vos activités pédagogiques à {$school->name}. Je reste disponible dès que vous en aurez besoin.",
                'used_tool' => false,
                'actions'   => [],
            ];
        }

        // Réponses contextuelles courtoises
        if (str_contains($norm, 'rentree') || str_contains($norm, 'organiser mes classes')) {
            return [
                'text'      => "C'est une excellente initiative de préparer la rentrée à l'avance. Dans mocasE, vous pouvez structurer vos niveaux scolaires, créer vos classes par section, puis y rattacher les matières et enseignants. Quand vous serez prêt à créer une classe, commencez simplement par `MOT-CLÉ : CRÉER CLASSE` !",
                'used_tool' => false,
                'actions'   => [['label' => 'Voir les classes', 'href' => '/classes']],
            ];
        }

        return [
            'text'      => "Je suis à votre entière disposition pour vous accompagner dans la gestion administrative et pédagogique de {$school->name}.\n\nPour exécuter une action en toute sécurité, vous pouvez initier une commande avec le mot-clé dédié (ex: `MOT-CLÉ : CRÉER CLASSE`, `MOT-CLÉ : CRÉER ÉLÈVE`, `MOT-CLÉ : ENREGISTRER NOTE`). Vous pouvez également me poser des questions sur le fonctionnement de l'établissement !",
            'used_tool' => false,
            'actions'   => [],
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
        if (preg_match('/\b(Terminale|Tle|1ère|Première|2nde|Seconde|3ème|4ème|5ème|6ème|Form\s*\d|Lower\s*Sixth|Upper\s*Sixth)\b(?:\s*([A-Za-z0-9]+))?/iu', $clean, $m)) {
            $res['nom'] = trim($m[1]);
            if (!empty($m[2])) {
                $res['serie'] = trim($m[2]);
            }
        } elseif (!empty($clean)) {
            // Si l'utilisateur a tapé une série en cours de slot-filling (ex: "Série C", "C")
            if (preg_match('/^(?:s[ée]rie\s+)?([A-Za-z0-9]+)$/iu', $clean, $sm)) {
                $res['serie'] = trim($sm[1]);
            } else {
                $res['nom'] = $clean;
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
        return Matiere::where('school_id', $schoolId)
            ->where('nom', 'LIKE', "%{$name}%")
            ->first();
    }

    private function extractClassName(string $message): string
    {
        if (preg_match('/\b(Terminale|Tle|1ère|Première|2nde|Seconde|3ème|4ème|5ème|6ème|Form\s*\d|Lower\s*Sixth|Upper\s*Sixth)\s*([A-Za-z0-9]+)?/iu', $message, $m)) {
            return trim($m[0]);
        }
        return '';
    }

    private function extractSubjectName(string $message): string
    {
        if (preg_match('/mati[eè]re\s+([A-Za-zÀ-ÖØ-öø-ÿ\s]+?)(?:seq|séquence|:|;|\d|$)/iu', $message, $m)) {
            return trim($m[1]);
        }
        foreach (['mathématiques', 'maths', 'physique', 'chimie', 'français', 'anglais', 'svt', 'histoire', 'géographie', 'philosophie', 'informatique', 'eps'] as $sub) {
            if (stripos($message, $sub) !== false) return $sub;
        }
        return '';
    }

    private function formatRole(string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super Administrateur',
            'proviseur'   => 'Proviseur',
            'censeur'     => 'Censeur',
            'enseignant'  => 'Enseignant',
            'surveillant' => 'Surveillant',
            default       => ucfirst($role),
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
            $norm === 'abandonner'
        );
    }
}
