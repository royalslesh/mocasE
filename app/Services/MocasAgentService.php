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
use Illuminate\Support\Facades\Log;

/**
 * MocasAgentService — Moteur complet d'exécution agentique de MOCAS.
 * 
 * Exécute directement les opérations demandées selon les accès réels
 * de l'utilisateur dans son établissement scolaire.
 * 
 * Deux modes d'invocation :
 * 1. executeTool(name, params, user, school) : appelé par OpenAI Function Calling.
 * 2. detectAndExecute(message, user, school, history) : analyseur sémantique direct
 *    utilisé lorsque l'API externe est absente ou en secours.
 */
class MocasAgentService
{
    // =========================================================================
    // 1. DISPATCHER UNIFIÉ POUR FUNCTION CALLING (OPENAI)
    // =========================================================================

    /**
     * Exécute un outil métier sélectionné par le modèle IA.
     */
    public function executeTool(string $toolName, array $params, User $user, School $school): array
    {
        try {
            return match ($toolName) {
                'enregistrer_note'        => $this->toolRecordGrade($params, $user, $school),
                'saisie_notes_masse'      => $this->toolBulkGradeEntry($params, $user, $school),
                'consulter_notes_eleve'   => $this->toolGetStudentGrades($params, $user, $school),
                'inscrire_eleve'          => $this->toolEnrollStudent($params, $user, $school),
                'modifier_eleve'          => $this->toolUpdateStudent($params, $user, $school),
                'creer_classe'            => $this->toolCreateClass($params, $user, $school),
                'creer_matiere'           => $this->toolCreateSubject($params, $user, $school),
                'nommer_prof_principal'   => $this->toolAssignPrincipalTeacher($params, $user, $school),
                'affecter_enseignant'     => $this->toolAssignTeacherSubject($params, $user, $school),
                'enregistrer_discipline'  => $this->toolRecordDiscipline($params, $user, $school),
                'deverrouiller_saisie'    => $this->toolUnlockGrading($params, $user, $school),
                'verrouiller_saisie'      => $this->toolLockGrading($params, $user, $school),
                'lister_personnel'        => $this->toolListTeachers($params, $user, $school),
                'rechercher_eleve'        => $this->toolSearchStudent($params, $user, $school),
                'generer_pv'              => $this->toolGeneratePv($params, $user, $school),
                'infos_etablissement'     => $this->toolSchoolStats($params, $user, $school),
                default                   => [
                    'success' => false,
                    'message' => "L'action '{$toolName}' n'est pas reconnue par le système.",
                    'actions' => [],
                ],
            };
        } catch (\Throwable $e) {
            Log::error("MOCAS Tool Error [{$toolName}]", ['error' => $e->getMessage(), 'school_id' => $school->id]);
            return [
                'success' => false,
                'message' => "Une difficulté technique est survenue lors de l'exécution de l'opération.",
                'actions' => [],
            ];
        }
    }

    // =========================================================================
    // 2. ANALYSEUR SÉMANTIQUE DIRECT (FALLBACK & MODE SANS CLÉ OPENAI)
    // =========================================================================

    /**
     * Analyse l'intention en langage naturel et exécute directement l'action
     * sans dépendre de formulations rigides, tout en contrôlant les accès.
     */
    public function detectAndExecute(string $message, ?User $user, ?School $school, array $history = []): ?array
    {
        if (!$user || !$school) {
            return null;
        }

        // Résolution de contexte multi-tours si le tour précédent attendait une info
        $message = $this->resolvePendingContext($message, $history);
        $norm    = mb_strtolower(trim($message));

        // A. Saisie de notes en masse dictée (plusieurs élèves avec notes)
        $pairesCount = preg_match_all('/[A-Za-zÀ-ÖØ-öø-ÿ\-\']+\s*[:=]?\s*\d+(?:[.,]\d+)?(?:\s*\/\s*20)?/u', $message);
        if ($pairesCount >= 2 && (str_contains($norm, 'note') || str_contains($norm, 'séquence') || str_contains($norm, 'classe') || str_contains($norm, 'math') || str_contains($norm, 'angl') || str_contains($norm, 'franc'))) {
            return $this->handleBulkGradeEntryAction($message, $user, $school);
        }

        // B. Saisie d'une note unique
        if ($this->hasWords($norm, ['note', 'mets', 'met', 'attribue', 'attribuer', 'donne', 'donner', 'saisis', 'saisir', 'ajoute la note', 'a eu'])
            && preg_match('/\b\d+(?:[.,]\d+)?(?:\s*\/\s*20|\s*sur\s*20|\b)/i', $message)) {
            return $this->handleRecordGradeAction($message, $user, $school);
        }

        // C. Consultation de notes
        if ($this->hasWords($norm, ['notes de', 'relevé de', 'bulletin de', 'moyenne de', 'quelles sont les notes'])
            && !str_contains($norm, 'saisir') && !str_contains($norm, 'mets') && !str_contains($norm, 'enregistre')) {
            return $this->handleGetStudentGradesAction($message, $user, $school);
        }

        // D. Inscription / création d'un élève
        if ($this->hasWords($norm, ['inscrire', 'inscris', 'inscription', 'ajouter un élève', 'ajoute l\'élève', 'créer l\'élève', 'nouvel élève', 'crée l\'élève', 'enregistre l\'élève'])) {
            return $this->handleEnrollStudentAction($message, $user, $school);
        }

        // E. Modification d'un élève
        if ($this->hasWords($norm, ['modifie l\'élève', 'modifier l\'élève', 'changer de classe', 'change la classe', 'modifie le numéro', 'nouveau téléphone', 'modifie le téléphone', 'change le numéro'])) {
            return $this->handleUpdateStudentAction($message, $user, $school);
        }

        // F. Création d'une classe
        if ($this->hasWords($norm, ['créer une classe', 'crée la classe', 'creer la classe', 'crée une classe', 'ajoute la classe', 'ajouter une classe', 'nouvelle classe', 'création de classe'])) {
            return $this->handleCreateClassAction($message, $user, $school);
        }

        // G. Création d'une matière
        if ($this->hasWords($norm, ['créer une matière', 'crée la matière', 'creer la matière', 'ajoute la matière', 'ajouter une matière', 'nouvelle matière', 'ajoute la matiere'])) {
            return $this->handleCreateSubjectAction($message, $user, $school);
        }

        // H. Professeur principal
        if ($this->hasWords($norm, ['professeur principal', 'prof principal', 'nomme prof principal', 'désigne comme principal', 'assigne prof principal'])) {
            return $this->handleAssignPrincipalTeacherAction($message, $user, $school);
        }

        // I. Affectation enseignant
        if ($this->hasWords($norm, ['affecte l\'enseignant', 'affecter l\'enseignant', 'assigne l\'enseignant', 'affecte le professeur', 'enseigne en'])) {
            return $this->handleAssignTeacherSubjectAction($message, $user, $school);
        }

        // J. Discipline
        if ($this->hasWords($norm, ['absence', 'retard', 'avertissement', 'blâme', 'blame', 'exclusion', 'sanction'])
            && $this->hasWords($norm, ['enregistre', 'ajoute', 'signale', 'marque', 'mettre', 'a eu', 'donne', 'sanctionner'])) {
            return $this->handleRecordDisciplineAction($message, $user, $school);
        }

        // K. Verrouillage / Déverrouillage notes
        if ($this->hasWords($norm, ['déverrouille', 'deverrouille', 'ouvre la saisie', 'débloque la saisie', 'autorise la saisie'])) {
            return $this->handleUnlockGradingAction($message, $user, $school);
        }
        if ($this->hasWords($norm, ['verrouille', 'ferme la saisie', 'bloque la saisie', 'clôture la saisie'])) {
            return $this->handleLockGradingAction($message, $user, $school);
        }

        // L. Liste du personnel
        if ($this->hasWords($norm, ['liste des profs', 'liste des enseignants', 'nos enseignants', 'qui enseigne', 'le personnel', 'membres du personnel'])) {
            return $this->handleListTeachersAction($user, $school);
        }

        // M. Recherche d'élève
        if ($this->hasWords($norm, ['recherche l\'élève', 'trouve l\'élève', 'qui est l\'élève', 'fiche de l\'élève', 'cherche l\'élève'])) {
            return $this->handleSearchStudentAction($message, $user, $school);
        }

        // N. PV de délibération
        if ($this->hasWords($norm, ['pv de délibération', 'pv de deliberation', 'génère le pv', 'imprimer le pv', 'procès verbal'])) {
            return $this->handleGeneratePvAction($message, $user, $school);
        }

        return null;
    }

    // =========================================================================
    // 3. LOGIQUE MÉTIER DES ACTIONS AVEC CONTRÔLE D'ACCÈS INTÉGRÉ
    // =========================================================================

    // --- CRÉATION DE CLASSE ---
    public function toolCreateClass(array $params, User $user, School $school): array
    {
        // Contrôle d'accès : Seuls super_admin, proviseur et censeur
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'success' => false,
                'message' => "Votre rôle d'{$this->formatRole($user->role)} ne vous autorise pas à créer des classes. Cette opération est réservée au Proviseur et au Censeur.",
                'actions' => [],
            ];
        }

        $nom = trim($params['nom'] ?? '');
        if (empty($nom)) {
            return [
                'success' => false,
                'message' => "Veuillez préciser le nom de la classe à créer (ex : Terminale C, 3ème A).",
                'actions' => [['label' => 'Gestion des classes', 'href' => '/classes']],
            ];
        }

        // Nettoyer les préfixes parasites
        $nom = preg_replace('/^(?:classe\s+de\s+|la\s+classe\s+de\s+|classe\s+)/i', '', $nom);
        $nom = trim($nom);

        // Vérifier si elle existe déjà
        $existe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', $nom)->first();
        if ($existe) {
            return [
                'success' => true,
                'message' => "La classe {$existe->nom} existe déjà dans votre établissement.",
                'actions' => [['label' => 'Voir la classe', 'href' => '/classes']],
            ];
        }

        $section = !empty($params['section']) ? ucfirst(strtolower($params['section'])) : 'Francophone';
        $annee   = $school->academic_year ?? (date('Y') . '-' . (date('Y') + 1));

        // Recherche du Censeur et du Niveau approprié
        $censeurId = User::where('school_id', $school->id)->where('role', 'censeur')->value('id');
        $levelId   = null;

        // Détection intelligente du niveau (ex: 6ème, 3ème, 2nde, Terminale)
        $levels = Level::where('school_id', $school->id)->get();
        foreach ($levels as $lvl) {
            if (stripos($nom, $lvl->name) !== false || stripos($lvl->name, explode(' ', $nom)[0]) !== false) {
                $levelId = $lvl->id;
                if ($lvl->censeur_id) $censeurId = $lvl->censeur_id;
                break;
            }
        }

        $classe = Classe::create([
            'nom'              => $nom,
            'section'          => $section,
            'school_id'        => $school->id,
            'level_id'         => $levelId,
            'censeur_id'       => $censeurId,
            'annee_academique' => $annee,
        ]);

        return [
            'success' => true,
            'message' => "La classe **{$classe->nom}** (Section {$section}) a été créée avec succès dans votre établissement pour l'année scolaire {$annee}.",
            'actions' => [
                ['label' => 'Voir les classes', 'href' => '/classes'],
                ['label' => 'Inscrire un élève', 'href' => '/students/create'],
            ],
        ];
    }

    // --- CRÉATION DE MATIÈRE ---
    public function toolCreateSubject(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'success' => false,
                'message' => "Votre rôle d'{$this->formatRole($user->role)} ne vous autorise pas à créer des matières.",
                'actions' => [],
            ];
        }

        $nom = trim($params['nom'] ?? '');
        if (empty($nom)) {
            return [
                'success' => false,
                'message' => "Précisez le nom de la matière à créer.",
                'actions' => [],
            ];
        }

        $coef   = (int) ($params['coef'] ?? 2);
        $groupe = $params['groupe'] ?? 'Matières générales';

        $matiere = Matiere::create([
            'nom'       => $nom,
            'coef'      => $coef > 0 ? $coef : 2,
            'groupe'    => $groupe,
            'school_id' => $school->id,
        ]);

        return [
            'success' => true,
            'message' => "La matière **{$matiere->nom}** (Coefficient {$matiere->coef}) a été créée avec succès.",
            'actions' => [['label' => 'Gestion des matières', 'href' => '/classes']],
        ];
    }

    // --- INSCRIPTION D'ÉLÈVE ---
    public function toolEnrollStudent(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'success' => false,
                'message' => "Votre rôle d'{$this->formatRole($user->role)} ne vous autorise pas à inscrire des élèves. Cette action est réservée à l'administration.",
                'actions' => [],
            ];
        }

        $nom = strtoupper(trim($params['nom'] ?? ''));
        if (empty($nom)) {
            return [
                'success'        => false,
                'pending_action' => 'inscrire_eleve',
                'message'        => "Veuillez préciser le nom de famille de l'élève à inscrire.",
                'actions'        => [['label' => 'Inscription manuelle', 'href' => '/students/create']],
            ];
        }

        $prenom    = trim($params['prenom'] ?? '');
        $nomClasse = trim($params['nom_classe'] ?? '');

        // Recherche de la classe
        $classe = null;
        if (!empty($nomClasse)) {
            $classe = Classe::where('school_id', $school->id)
                ->where(function($q) use ($nomClasse) {
                    $q->where('nom', 'LIKE', "%{$nomClasse}%")
                      ->orWhere('nom', 'LIKE', $nomClasse);
                })
                ->first();
        }

        if (!$classe) {
            $classesDispos = Classe::where('school_id', $school->id)->take(8)->pluck('nom')->implode(', ');
            return [
                'success'        => false,
                'pending_action' => 'inscrire_eleve',
                'message'        => "Pour inscrire **{$nom}**, dans quelle classe doit-il être inscrit ?\n\nClasses disponibles : {$classesDispos}",
                'actions'        => [['label' => 'Liste des classes', 'href' => '/classes']],
            ];
        }

        $sexe        = strtoupper(substr($params['sexe'] ?? 'M', 0, 1)) === 'F' ? 'F' : 'M';
        $parentPhone = !empty($params['parent_phone']) ? trim($params['parent_phone']) : 'Non renseigné';

        $eleve = DB::transaction(function() use ($nom, $prenom, $classe, $school, $sexe, $parentPhone) {
            $annee     = date('Y');
            $prefix    = 'MC-' . str_pad($school->id, 3, '0', STR_PAD_LEFT) . '-' . $annee . '-';
            $dernierMat = Eleve::where('school_id', $school->id)
                ->where('MATRICULE', 'LIKE', $prefix . '%')
                ->orderByRaw('CAST(SUBSTRING(MATRICULE, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                ->value('MATRICULE');

            $nextNum   = $dernierMat ? ((int) substr($dernierMat, strlen($prefix)) + 1) : 1;
            $matricule = $prefix . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

            return Eleve::create([
                'nom'            => $nom,
                'prenom'         => $prenom,
                'date_naissance' => null,
                'lieu_naissance' => 'Non renseigné',
                'sexe'           => $sexe,
                'classe_id'      => (int) $classe->id,
                'classe'         => $classe->nom,
                'section'        => $classe->section ?? 'Francophone',
                'school_id'      => $school->id,
                'MATRICULE'      => $matricule,
                'parent_phone'   => $parentPhone,
                'statut'         => 'nouveau',
                'is_redoublant'  => false,
            ]);
        });

        return [
            'success' => true,
            'message' => "L'élève **{$eleve->nom} {$eleve->prenom}** a été inscrit avec succès en classe de **{$classe->nom}**.\n\n• **Matricule officiel** : `{$eleve->MATRICULE}`\n• **Sexe** : {$eleve->sexe}\n• **Contact parent** : {$eleve->parent_phone}",
            'actions' => [
                ['label' => "Bulletin de {$eleve->nom}", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ['label' => 'Liste des élèves', 'href' => '/students'],
            ],
        ];
    }

    // --- MODIFICATION ÉLÈVE ---
    public function toolUpdateStudent(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'success' => false,
                'message' => "Votre rôle ne vous autorise pas à modifier les dossiers scolaires.",
                'actions' => [],
            ];
        }

        $terme = trim($params['nom_eleve'] ?? '');
        $eleve = $this->findEleve($terme, $school->id);

        if (!$eleve) {
            return [
                'success' => false,
                'message' => "Aucun élève trouvé pour « {$terme} ». Précisez son nom complet ou son matricule.",
                'actions' => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        $modifs = [];
        if (!empty($params['nouveau_tel'])) {
            $eleve->update(['parent_phone' => trim($params['nouveau_tel'])]);
            $modifs[] = "Numéro parent mis à jour : **{$eleve->parent_phone}**";
        }

        if (!empty($params['nouvelle_classe'])) {
            $nouvClasse = Classe::where('school_id', $school->id)
                ->where('nom', 'LIKE', "%{$params['nouvelle_classe']}%")
                ->first();
            if ($nouvClasse) {
                $eleve->update(['classe_id' => $nouvClasse->id, 'classe' => $nouvClasse->nom]);
                $modifs[] = "Transféré dans la classe **{$nouvClasse->nom}**";
            }
        }

        if (empty($modifs)) {
            return [
                'success' => false,
                'message' => "Précisez ce que vous souhaitez modifier pour {$eleve->nom} (nouveau numéro ou nouvelle classe).",
                'actions' => [['label' => 'Dossier élève', 'href' => '/students']],
            ];
        }

        return [
            'success' => true,
            'message' => "Dossier de **{$eleve->nom} {$eleve->prenom}** mis à jour :\n• " . implode("\n• ", $modifs),
            'actions' => [['label' => 'Voir le dossier', 'href' => '/students']],
        ];
    }

    // --- ENREGISTREMENT D'UNE NOTE ---
    public function toolRecordGrade(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur', 'enseignant'])) {
            return [
                'success' => false,
                'message' => "Votre rôle ne vous autorise pas à enregistrer des notes.",
                'actions' => [],
            ];
        }

        $noteVal = isset($params['note']) ? (float) $params['note'] : null;
        if ($noteVal === null || $noteVal < 0 || $noteVal > 20) {
            return [
                'success' => false,
                'message' => "Veuillez préciser une note valide comprise entre 0 et 20.",
                'actions' => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        $eleve = $this->findEleve($params['nom_eleve'] ?? '', $school->id);
        if (!$eleve) {
            return [
                'success' => false,
                'message' => "Impossible de trouver l'élève « " . ($params['nom_eleve'] ?? '') . " » dans votre établissement.",
                'actions' => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        $matiere = $this->findMatiere($params['matiere'] ?? '', $school->id);
        if (!$matiere) {
            $matieresDispos = Matiere::where('school_id', $school->id)->take(6)->pluck('nom')->implode(', ');
            return [
                'success' => false,
                'message' => "Matière non reconnue. Matières disponibles : {$matieresDispos}",
                'actions' => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));
        $tri      = (int) ceil($sequence / 2);

        Note::updateOrCreate(
            [
                'eleve_id'   => $eleve->id,
                'matiere_id' => $matiere->id,
                'sequence'   => $sequence,
                'classe_id'  => $eleve->classe_id,
            ],
            [
                'note'          => $noteVal,
                'enseignant_id' => $user->id,
                'tri'           => $tri,
                'date'          => now()->toDateString(),
            ]
        );

        $classeNom = $eleve->classe ? $eleve->classe->nom : 'sa classe';

        return [
            'success' => true,
            'message' => "La note de **{$eleve->nom} {$eleve->prenom}** a été enregistrée avec succès :\n\n• **Matière** : {$matiere->nom}\n• **Classe** : {$classeNom}\n• **Note** : **{$noteVal} / 20**\n• **Période** : Séquence {$sequence} (Trimestre {$tri})\n\nLe bulletin et le classement sont mis à jour.",
            'actions' => [
                ['label' => "Bulletin de {$eleve->nom}", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ['label' => "Tableau de saisie", 'href' => '/grades/create'],
            ],
        ];
    }

    // --- SAISIE DE NOTES EN MASSE ---
    public function toolBulkGradeEntry(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur', 'enseignant'])) {
            return [
                'success' => false,
                'message' => "Votre rôle ne vous autorise pas à enregistrer des notes.",
                'actions' => [],
            ];
        }

        $classe = Classe::where('school_id', $school->id)
            ->where('nom', 'LIKE', '%' . ($params['nom_classe'] ?? '') . '%')
            ->first();

        $matiere = $this->findMatiere($params['matiere'] ?? '', $school->id);
        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));
        $trimestre = (int) ceil($sequence / 2);

        if (!$classe || !$matiere) {
            return [
                'success' => false,
                'message' => "Précisez la classe et la matière valides pour la saisie groupée.",
                'actions' => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        $notesList = $params['notes_liste'] ?? [];
        if (empty($notesList)) {
            return [
                'success' => false,
                'message' => "Aucune note à enregistrer fournie.",
                'actions' => [],
            ];
        }

        $elevesDeLaClasse = Eleve::where('classe_id', $classe->id)->where('school_id', $school->id)->get();
        $enregistrees     = [];
        $nonTrouves       = [];

        DB::transaction(function() use ($notesList, $elevesDeLaClasse, $matiere, $classe, $sequence, $trimestre, $user, &$enregistrees, &$nonTrouves) {
            foreach ($notesList as $item) {
                $nomCherche = trim($item['nom'] ?? '');
                $valNote    = (float) ($item['note'] ?? 0);
                if ($valNote < 0 || $valNote > 20) continue;

                $eleve = null;
                foreach ($elevesDeLaClasse as $el) {
                    if (stripos($el->nom, $nomCherche) !== false || stripos($nomCherche, $el->nom) !== false) {
                        $eleve = $el;
                        break;
                    }
                }

                if (!$eleve) {
                    $nonTrouves[] = $nomCherche;
                    continue;
                }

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
                        'tri'           => $trimestre,
                        'date'          => now()->toDateString(),
                    ]
                );
                $enregistrees[] = "• **{$eleve->nom}** : **{$valNote} / 20**";
            }
        });

        $rapport = "Notes enregistrées pour la classe de **{$classe->nom}** en **{$matiere->nom}** (Séquence {$sequence}) :\n\n" . implode("\n", $enregistrees);
        if (!empty($nonTrouves)) {
            $rapport .= "\n\n⚠️ Non trouvés dans la classe (" . count($nonTrouves) . ") : " . implode(', ', $nonTrouves);
        }

        return [
            'success' => count($enregistrees) > 0,
            'message' => $rapport,
            'actions' => [['label' => "Saisie de {$classe->nom}", 'href' => '/grades/create']],
        ];
    }

    // --- CONSULTATION DE NOTES ---
    public function toolGetStudentGrades(array $params, User $user, School $school): array
    {
        $eleve = $this->findEleve($params['nom_eleve'] ?? '', $school->id);
        if (!$eleve) {
            return [
                'success' => false,
                'message' => "Élève introuvable dans votre établissement.",
                'actions' => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));
        $notes = Note::where('eleve_id', $eleve->id)->where('sequence', $sequence)->with('matiere')->get();

        if ($notes->isEmpty()) {
            return [
                'success' => true,
                'message' => "Aucune note enregistrée pour **{$eleve->nom} {$eleve->prenom}** en Séquence {$sequence}.",
                'actions' => [['label' => "Saisir des notes", 'href' => '/grades/create']],
            ];
        }

        $lignes  = $notes->map(fn($n) => "• **" . ($n->matiere->nom ?? 'Matière') . "** : **{$n->note} / 20**")->implode("\n");
        $moyenne = round($notes->avg('note'), 2);

        return [
            'success' => true,
            'message' => "Notes de **{$eleve->nom} {$eleve->prenom}** (Séquence {$sequence}) :\n\n{$lignes}\n\n• **Moyenne simple** : **{$moyenne} / 20**",
            'actions' => [
                ['label' => "Télécharger le bulletin PDF", 'href' => "/bulletin/{$eleve->MATRICULE}/pdf?seq={$sequence}"],
                ['label' => "Bulletin en ligne", 'href' => "/bulletin/{$eleve->MATRICULE}"],
            ],
        ];
    }

    // --- PROFESSEUR PRINCIPAL ---
    public function toolAssignPrincipalTeacher(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'success' => false,
                'message' => "Seule la direction de l'établissement peut nommer les professeurs principaux.",
                'actions' => [],
            ];
        }

        $prof   = $this->findTeacher($params['nom_prof'] ?? '', $school->id);
        $classe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', '%' . ($params['nom_classe'] ?? '') . '%')->first();

        if (!$prof || !$classe) {
            return [
                'success' => false,
                'message' => "Enseignant ou classe introuvable. Spécifiez le nom du professeur et celui de la classe.",
                'actions' => [['label' => 'Gestion des classes', 'href' => '/classes']],
            ];
        }

        $classe->update(['principal_teacher_id' => $prof->id]);

        return [
            'success' => true,
            'message' => "**{$prof->name}** a été désigné **Professeur Principal** de la classe de **{$classe->nom}**.",
            'actions' => [['label' => "Voir la classe {$classe->nom}", 'href' => '/classes']],
        ];
    }

    // --- AFFECTATION ENSEIGNANT ---
    public function toolAssignTeacherSubject(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'success' => false,
                'message' => "Seule la direction peut affecter des enseignants aux matières et classes.",
                'actions' => [],
            ];
        }

        $prof    = $this->findTeacher($params['nom_prof'] ?? '', $school->id);
        $classe  = Classe::where('school_id', $school->id)->where('nom', 'LIKE', '%' . ($params['nom_classe'] ?? '') . '%')->first();
        $matiere = $this->findMatiere($params['matiere'] ?? '', $school->id);

        if (!$prof || !$classe || !$matiere) {
            return [
                'success' => false,
                'message' => "Veuillez préciser l'enseignant, la matière et la classe.",
                'actions' => [],
            ];
        }

        TeacherAssignment::updateOrCreate([
            'user_id'    => $prof->id,
            'subject_id' => $matiere->id,
            'classe_id'  => $classe->id,
            'school_id'  => $school->id,
        ]);

        return [
            'success' => true,
            'message' => "L'enseignant **{$prof->name}** est affecté à l'enseignement de **{$matiere->nom}** en classe de **{$classe->nom}**.",
            'actions' => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
        ];
    }

    // --- DISCIPLINE ---
    public function toolRecordDiscipline(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur', 'surveillant'])) {
            return [
                'success' => false,
                'message' => "Votre rôle ne vous autorise pas à enregistrer des sanctions disciplinaires.",
                'actions' => [],
            ];
        }

        $eleve = $this->findEleve($params['nom_eleve'] ?? '', $school->id);
        if (!$eleve) {
            return [
                'success' => false,
                'message' => "Élève introuvable.",
                'actions' => [['label' => 'Module Discipline', 'href' => '/discipline']],
            ];
        }

        $type     = in_array($params['type'] ?? '', ['absence', 'retard', 'avertissement', 'blame', 'exclusion']) ? $params['type'] : 'absence';
        $valeur   = max(1, (int) ($params['valeur'] ?? 1));
        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));

        DisciplineRecord::create([
            'eleve_id'      => $eleve->id,
            'school_id'     => $school->id,
            'user_id'       => $user->id,
            'type'          => $type,
            'valeur'        => $valeur,
            'motif'         => 'Enregistré via assistante MOCAS',
            'date_incident' => now()->toDateString(),
            'sequence'      => $sequence,
        ]);

        $label = match ($type) {
            'absence'       => "{$valeur} heure(s) d'absence",
            'retard'        => "{$valeur} retard(s)",
            'exclusion'     => "{$valeur} jour(s) d'exclusion",
            'avertissement' => "un avertissement",
            'blame'         => "un blâme",
            default         => $type,
        };

        return [
            'success' => true,
            'message' => "Discipline enregistrée pour **{$eleve->nom} {$eleve->prenom}** :\n\n• **Motif** : {$label}\n• **Séquence** : Séquence {$sequence}\n• **Date** : " . now()->format('d/m/Y'),
            'actions' => [
                ['label' => 'Module Discipline', 'href' => '/discipline'],
                ['label' => "Bulletin de {$eleve->nom}", 'href' => "/bulletin/{$eleve->MATRICULE}"],
            ],
        ];
    }

    // --- VERROUILLAGE / DÉVERROUILLAGE SAISIE ---
    public function toolUnlockGrading(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur'])) {
            return [
                'success' => false,
                'message' => "Seul le Proviseur ou l'Administrateur peut déverrouiller la saisie des notes.",
                'actions' => [],
            ];
        }

        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));
        GradingDeadline::updateOrCreate(
            ['school_id' => $school->id, 'sequence' => $sequence],
            [
                'start_date' => now()->toDateString(),
                'end_date'   => now()->addDays(2)->toDateString(),
            ]
        );

        return [
            'success' => true,
            'message' => "La saisie des notes pour la **Séquence {$sequence}** est maintenant **déverrouillée** jusqu'au " . now()->addDays(2)->format('d/m/Y') . ".",
            'actions' => [
                ['label' => 'Dates limites', 'href' => '/proviseur/deadlines'],
                ['label' => 'Saisie des notes', 'href' => '/grades/create'],
            ],
        ];
    }

    public function toolLockGrading(array $params, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur'])) {
            return [
                'success' => false,
                'message' => "Seul le Proviseur peut verrouiller la saisie des notes.",
                'actions' => [],
            ];
        }

        $sequence = min(6, max(1, (int) ($params['sequence'] ?? 1)));
        GradingDeadline::updateOrCreate(
            ['school_id' => $school->id, 'sequence' => $sequence],
            [
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date'   => now()->subDay()->toDateString(),
            ]
        );

        return [
            'success' => true,
            'message' => "La saisie des notes pour la **Séquence {$sequence}** a été **verrouillée** avec succès.",
            'actions' => [['label' => 'Dates limites', 'href' => '/proviseur/deadlines']],
        ];
    }

    // --- LISTE DU PERSONNEL ---
    public function toolListTeachers(array $params, User $user, School $school): array
    {
        $roleFiltre = $params['role_filtre'] ?? null;
        $query = User::where('school_id', $school->id)->whereIn('role', ['enseignant', 'censeur', 'proviseur', 'surveillant']);
        if ($roleFiltre) {
            $query->where('role', $roleFiltre);
        }

        $staff = $query->orderBy('role')->orderBy('name')->get();
        if ($staff->isEmpty()) {
            return [
                'success' => true,
                'message' => "Aucun membre du personnel enregistré dans cet établissement.",
                'actions' => [],
            ];
        }

        $lines = $staff->map(fn($s) => "• **{$s->name}** — *" . ucfirst($s->role) . "* (" . ($s->phone ?: $s->email) . ")")->implode("\n");

        return [
            'success' => true,
            'message' => "Personnel de l'établissement ({$staff->count()} membres) :\n\n{$lines}",
            'actions' => [],
        ];
    }

    // --- RECHERCHE ÉLÈVE ---
    public function toolSearchStudent(array $params, User $user, School $school): array
    {
        $terme = trim($params['terme'] ?? '');
        if (mb_strlen($terme) < 2) {
            return [
                'success' => false,
                'message' => "Précisez le nom ou le matricule de l'élève à rechercher.",
                'actions' => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        $eleves = Eleve::where('school_id', $school->id)
            ->where(function($q) use ($terme) {
                $q->where('nom', 'LIKE', "%{$terme}%")
                  ->orWhere('prenom', 'LIKE', "%{$terme}%")
                  ->orWhere('MATRICULE', 'LIKE', "%{$terme}%");
            })
            ->with('classe')
            ->take(5)
            ->get();

        if ($eleves->isEmpty()) {
            return [
                'success' => true,
                'message' => "Aucun élève correspondant à « {$terme} » n'a été trouvé.",
                'actions' => [['label' => 'Inscrire cet élève', 'href' => '/students/create']],
            ];
        }

        if ($eleves->count() === 1) {
            $e = $eleves->first();
            return [
                'success' => true,
                'message' => "Élève trouvé :\n\n• **{$e->nom} {$e->prenom}**\n• **Matricule** : `{$e->MATRICULE}`\n• **Classe** : " . ($e->classe->nom ?? 'Non assignée') . "\n• **Contact parent** : {$e->parent_phone}",
                'actions' => [
                    ['label' => "Bulletin de {$e->nom}", 'href' => "/bulletin/{$e->MATRICULE}"],
                    ['label' => "Fiche élève", 'href' => '/students'],
                ],
            ];
        }

        $lignes = $eleves->map(fn($e) => "• **{$e->nom} {$e->prenom}** (`{$e->MATRICULE}`, " . ($e->classe->nom ?? '—') . ")")->implode("\n");
        return [
            'success' => true,
            'message' => "Plusieurs élèves trouvés :\n\n{$lignes}",
            'actions' => [['label' => 'Voir tous les élèves', 'href' => '/students']],
        ];
    }

    // --- PROCÈS-VERBAL ---
    public function toolGeneratePv(array $params, User $user, School $school): array
    {
        $classe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', '%' . ($params['nom_classe'] ?? '') . '%')->first();
        if (!$classe) {
            return [
                'success' => false,
                'message' => "Pour quelle classe souhaitez-vous générer le PV de délibération ?",
                'actions' => [['label' => 'Exports & PV', 'href' => '/exports']],
            ];
        }

        return [
            'success' => true,
            'message' => "Le Procès-Verbal de Délibération pour la classe de **{$classe->nom}** est prêt au format officiel.",
            'actions' => [['label' => "Générer le PV de {$classe->nom}", 'href' => '/exports']],
        ];
    }

    // --- INFOS ÉTABLISSEMENT ---
    public function toolSchoolStats(array $params, User $user, School $school): array
    {
        $totalEleves  = Eleve::where('school_id', $school->id)->count();
        $totalClasses = Classe::where('school_id', $school->id)->count();
        $totalProfs   = User::where('school_id', $school->id)->where('role', 'enseignant')->count();

        return [
            'success' => true,
            'message' => "Statistiques de **{$school->name}** :\n\n• **Élèves inscrits** : {$totalEleves}\n• **Classes actives** : {$totalClasses}\n• **Enseignants** : {$totalProfs}\n• **Année scolaire** : " . ($school->academic_year ?? '2025-2026'),
            'actions' => [
                ['label' => 'Liste des élèves', 'href' => '/students'],
                ['label' => 'Gestion des classes', 'href' => '/classes'],
            ],
        ];
    }

    // =========================================================================
    // 4. WRAPPERS COMPATIBILITÉ DIRECTE (detectAndExecute)
    // =========================================================================

    private function handleCreateClassAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Votre rôle d'{$this->formatRole($user->role)} ne vous autorise pas à créer des classes. Seuls le Proviseur et le Censeur sont autorisés à créer des classes.",
                'actions'  => [],
            ];
        }

        $nomClasse = $this->extractClassName($message);
        $section = (stripos($message, 'anglophone') !== false || stripos($message, 'anglais') !== false) ? 'Anglophone' : 'Francophone';
        $res = $this->toolCreateClass(['nom' => $nomClasse, 'section' => $section], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleCreateSubjectAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Votre rôle d'{$this->formatRole($user->role)} ne vous autorise pas à créer des matières. Seuls le Proviseur et le Censeur sont autorisés.",
                'actions'  => [],
            ];
        }

        $nomMatiere = null;
        if (preg_match('/(?:matière|matiere)\s+(?:de\s+)?([A-Za-zÀ-ÖØ-öø-ÿ\s\-]+?)(?:\s+coef|\s+coefficient|\.|$)/i', $message, $m)) {
            $nomMatiere = trim($m[1]);
        }
        $coef = 2;
        if (preg_match('/coef(?:ficient)?\s*[:=]?\s*(\d+)/i', $message, $mc)) {
            $coef = (int) $mc[1];
        }
        $res = $this->toolCreateSubject(['nom' => $nomMatiere, 'coef' => $coef], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleEnrollStudentAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seuls le Proviseur, le Censeur et les Administrateurs sont autorisés à inscrire de nouveaux élèves.",
                'actions'  => [],
            ];
        }

        $nom = null; $prenom = '';
        if (preg_match('/(?:élève|eleve|nommé|nommée)\s+([A-Za-zÀ-ÖØ-öø-ÿ\-\'\s]+?)(?:\s+(?:en|dans|de|classe|sexe|tél|tel|au)|\.|$)/i', $message, $m)) {
            $parts = array_values(array_filter(explode(' ', trim($m[1]))));
            if (!empty($parts)) {
                $nom = strtoupper($parts[0]);
                if (count($parts) > 1) $prenom = implode(' ', array_slice($parts, 1));
            }
        }

        $classe = null;
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $c) {
            if (stripos($message, $c->nom) !== false) {
                $classe = $c->nom;
                break;
            }
        }

        $sexe = (stripos($message, 'fille') !== false || stripos($message, 'sexe f') !== false) ? 'F' : 'M';
        $tel = null;
        if (preg_match('/(?:tel|tél|phone)\s*[:=]?\s*([0-9\s]{8,15})/i', $message, $mt)) {
            $tel = trim(str_replace(' ', '', $mt[1]));
        }

        $res = $this->toolEnrollStudent(['nom' => $nom, 'prenom' => $prenom, 'nom_classe' => $classe, 'sexe' => $sexe, 'parent_phone' => $tel], $user, $school);
        return [
            'executed'       => $res['success'],
            'text'           => $res['message'],
            'actions'        => $res['actions'],
            'pending_action' => $res['pending_action'] ?? null,
        ];
    }

    private function handleUpdateStudentAction(string $message, User $user, School $school): array
    {
        $eleve = null;
        $eleves = Eleve::where('school_id', $school->id)->get();
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleve = $el->nom;
                break;
            }
        }

        $tel = null;
        if (preg_match('/(?:tel|tél|numéro|numero|phone)\s*[:=]?\s*([0-9\s]{8,15})/i', $message, $mt)) {
            $tel = trim(str_replace(' ', '', $mt[1]));
        }

        $classe = null;
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $cl) {
            if (stripos($message, $cl->nom) !== false) {
                $classe = $cl->nom;
                break;
            }
        }

        $res = $this->toolUpdateStudent(['nom_eleve' => $eleve, 'nouveau_tel' => $tel, 'nouvelle_classe' => $classe], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleRecordGradeAction(string $message, User $user, School $school): array
    {
        $note = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:\/|\s*sur\s*)?20/i', $message, $mn)) {
            $note = (float) str_replace(',', '.', $mn[1]);
        } elseif (preg_match('/(?:à|a)\s+(\d+(?:[.,]\d+)?)/i', $message, $mn2)) {
            $note = (float) str_replace(',', '.', $mn2[1]);
        }

        $eleve = null;
        $eleves = Eleve::where('school_id', $school->id)->get();
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleve = $el->nom;
                break;
            }
        }

        $matiere = null;
        $matieres = Matiere::where('school_id', $school->id)->get();
        foreach ($matieres as $mat) {
            if (stripos($message, $mat->nom) !== false) {
                $matiere = $mat->nom;
                break;
            }
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = (int) $ms[1];
        }

        $res = $this->toolRecordGrade(['nom_eleve' => $eleve, 'matiere' => $matiere, 'note' => $note, 'sequence' => $sequence], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleBulkGradeEntryAction(string $message, User $user, School $school): array
    {
        $classe = null;
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $cl) {
            if (stripos($message, $cl->nom) !== false) { $classe = $cl->nom; break; }
        }

        $matiere = null;
        $matieres = Matiere::where('school_id', $school->id)->get();
        foreach ($matieres as $mat) {
            if (stripos($message, $mat->nom) !== false) { $matiere = $mat->nom; break; }
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = (int) $ms[1];
        }

        $notesList = [];
        $lignes = preg_split('/[,;\n]+/', $message);
        foreach ($lignes as $l) {
            $l = trim($l);
            if (preg_match('/(séquence|classe|matière|matiere|les notes)/i', $l)) continue;
            if (preg_match('/([A-Za-zÀ-ÖØ-öø-ÿ\'\-\s]{2,30})\s*[:=]?\s*(\d+(?:[.,]\d+)?)(?:\s*\/\s*20)?/u', $l, $pm)) {
                $val = (float) str_replace(',', '.', $pm[2]);
                if ($val >= 0 && $val <= 20) {
                    $notesList[] = ['nom' => trim($pm[1]), 'note' => $val];
                }
            }
        }

        $res = $this->toolBulkGradeEntry(['nom_classe' => $classe, 'matiere' => $matiere, 'sequence' => $sequence, 'notes_liste' => $notesList], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleGetStudentGradesAction(string $message, User $user, School $school): array
    {
        $eleve = null;
        $eleves = Eleve::where('school_id', $school->id)->get();
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleve = $el->nom;
                break;
            }
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = (int) $ms[1];
        }

        $res = $this->toolGetStudentGrades(['nom_eleve' => $eleve, 'sequence' => $sequence], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleAssignPrincipalTeacherAction(string $message, User $user, School $school): array
    {
        $prof = null;
        $profs = User::where('school_id', $school->id)->whereIn('role', ['enseignant', 'censeur'])->get();
        foreach ($profs as $p) {
            if (stripos($message, $p->name) !== false) { $prof = $p->name; break; }
        }

        $classe = null;
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $c) {
            if (stripos($message, $c->nom) !== false) { $classe = $c->nom; break; }
        }

        $res = $this->toolAssignPrincipalTeacher(['nom_prof' => $prof, 'nom_classe' => $classe], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleAssignTeacherSubjectAction(string $message, User $user, School $school): array
    {
        $prof = null;
        $profs = User::where('school_id', $school->id)->where('role', 'enseignant')->get();
        foreach ($profs as $p) {
            if (stripos($message, $p->name) !== false) { $prof = $p->name; break; }
        }

        $classe = null;
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $c) {
            if (stripos($message, $c->nom) !== false) { $classe = $c->nom; break; }
        }

        $matiere = null;
        $matieres = Matiere::where('school_id', $school->id)->get();
        foreach ($matieres as $m) {
            if (stripos($message, $m->nom) !== false) { $matiere = $m->nom; break; }
        }

        $res = $this->toolAssignTeacherSubject(['nom_prof' => $prof, 'nom_classe' => $classe, 'matiere' => $matiere], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleRecordDisciplineAction(string $message, User $user, School $school): array
    {
        $eleve = null;
        $eleves = Eleve::where('school_id', $school->id)->get();
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleve = $el->nom;
                break;
            }
        }

        $type = 'absence';
        if (str_contains($message, 'retard')) $type = 'retard';
        elseif (str_contains($message, 'avertissement')) $type = 'avertissement';
        elseif (str_contains($message, 'blâme') || str_contains($message, 'blame')) $type = 'blame';
        elseif (str_contains($message, 'exclusion')) $type = 'exclusion';

        $valeur = 1;
        if (preg_match('/(\d+)\s*(?:heure|h|jour|j)/i', $message, $mv)) {
            $valeur = (int) $mv[1];
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = (int) $ms[1];
        }

        $res = $this->toolRecordDiscipline(['nom_eleve' => $eleve, 'type' => $type, 'valeur' => $valeur, 'sequence' => $sequence], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleUnlockGradingAction(string $message, User $user, School $school): array
    {
        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) { $sequence = (int) $ms[1]; }
        $res = $this->toolUnlockGrading(['sequence' => $sequence], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleLockGradingAction(string $message, User $user, School $school): array
    {
        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) { $sequence = (int) $ms[1]; }
        $res = $this->toolLockGrading(['sequence' => $sequence], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleListTeachersAction(User $user, School $school): array
    {
        $res = $this->toolListTeachers([], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleSearchStudentAction(string $message, User $user, School $school): array
    {
        $terme = trim(preg_replace('/^(?:recherche|trouve|cherche|qui est|l\'élève|eleve)\s+/i', '', $message));
        $res = $this->toolSearchStudent(['terme' => $terme], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    private function handleGeneratePvAction(string $message, User $user, School $school): array
    {
        $classe = null;
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $c) {
            if (stripos($message, $c->nom) !== false) { $classe = $c->nom; break; }
        }
        $res = $this->toolGeneratePv(['nom_classe' => $classe], $user, $school);
        return ['executed' => $res['success'], 'text' => $res['message'], 'actions' => $res['actions']];
    }

    // =========================================================================
    // 5. HELPERS UTILITAIRES
    // =========================================================================

    private function findEleve(?string $term, int $schoolId): ?Eleve
    {
        if (empty($term)) return null;
        return Eleve::where('school_id', $schoolId)
            ->where(function($q) use ($term) {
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

    private function findTeacher(?string $name, int $schoolId): ?User
    {
        if (empty($name)) return null;
        return User::where('school_id', $schoolId)
            ->whereIn('role', ['enseignant', 'censeur', 'proviseur'])
            ->where('name', 'LIKE', "%{$name}%")
            ->first();
    }

    private function extractClassName(string $message): string
    {
        $clean = preg_replace('/(?:crée|créer|ajoute|ajouter|nouvelle)\s+(?:la\s+|une\s+)?classe\s+(?:de\s+)?/iu', '', $message);
        if (preg_match('/\b(Terminale|Tle|1ère|Première|2nde|Seconde|3ème|4ème|5ème|6ème|CM1|CM2|CE1|CE2|CP|[0-9]+[eè]me?)\s*([A-Za-z0-9]+)?/iu', $clean, $m)) {
            return trim($m[0]);
        }
        return trim(explode(',', explode('.', $clean)[0])[0]);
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

    private function hasWords(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if (str_contains($haystack, mb_strtolower($n))) return true;
        }
        return false;
    }

    private function resolvePendingContext(string $message, array $history): string
    {
        if (empty($history)) return $message;

        $lastAssistant = null;
        foreach (array_reverse($history) as $h) {
            if (($h['role'] ?? '') === 'assistant') {
                $lastAssistant = $h['content'] ?? '';
                break;
            }
        }

        if (!$lastAssistant) return $message;

        if (preg_match('/dans quelle classe|quelle classe|classe concernée/iu', $lastAssistant)) {
            foreach (array_reverse($history) as $h) {
                if (($h['role'] ?? '') === 'user') {
                    return ($h['content'] ?? '') . ' ' . $message;
                }
            }
        }

        if (preg_match('/précisez le nom|nom de famille|quel élève/iu', $lastAssistant)) {
            foreach (array_reverse($history) as $h) {
                if (($h['role'] ?? '') === 'user' && preg_match('/inscris|inscrire|note/iu', $h['content'] ?? '')) {
                    return ($h['content'] ?? '') . ' ' . $message;
                }
            }
        }

        return $message;
    }
}
