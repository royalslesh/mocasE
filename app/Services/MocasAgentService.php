<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\DisciplineRecord;
use App\Models\Eleve;
use App\Models\GradingDeadline;
use App\Models\Matiere;
use App\Models\Note;
use App\Models\School;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * MocasAgentService — Moteur complet d'exécution des actions agentiques de MOCAS.
 * 
 * MOCAS ne se contente pas d'expliquer : elle exécute directement toutes les opérations
 * de la plateforme sans exiger de code secret, tant que l'utilisateur est authentifié
 * dans son établissement et détient le rôle requis.
 * 
 * Domaines d'actions couverts :
 * - Gestion complète des élèves (inscription, modification, changement de classe, statut)
 * - Saisie, consultation et mise à jour directe des notes
 * - Gestion des classes (création, affectation de professeur principal)
 * - Gestion des enseignants et affectations aux matières (TeacherAssignment)
 * - Enregistrement et suivi disciplinaire (absences, retards, sanctions)
 * - Bulletins officiels APC et Procès-Verbaux de délibération
 * - Verrouillage / Déverrouillage des dates limites de saisie
 * - Rédaction de communications et messages officiels
 */
class MocasAgentService
{
    /**
     * Analyse l'intention et exécute immédiatement l'action appropriée.
     */
    public function detectAndExecute(string $message, ?User $user, ?School $school): ?array
    {
        if (!$user || !$school) {
            return null;
        }

        $norm = mb_strtolower(trim($message));

        // 1. ACTION : Saisie directe ou modification d'une note
        // Ex: "Mets 14/20 à Kamga en Maths en séquence 1" ou "Attribue 16 à Paul en Histoire"
        if (($this->matchPattern($norm, ['mets', 'met', 'attribue', 'enregistre la note', 'donne la note', 'saisis la note', 'ajoute la note', 'note de']) &&
            preg_match('/(\d+(?:[.,]\d+)?)\s*(?:\/|\s*sur\s*)?20/i', $message)) ||
            (preg_match('/(?:note|notez)\s+([A-Za-zÀ-ÖØ-öø-ÿ\-\'\s]+?)\s+(?:à|a)\s+(\d+(?:[.,]\d+)?)/i', $message))) {
            return $this->handleRecordGradeAction($message, $user, $school);
        }

        // 2. ACTION : Consultation des notes d'un élève
        if ($this->matchPattern($norm, ['quelles sont les notes de', 'notes de', 'relevé de notes de', 'bulletin de'])) {
            return $this->handleGetStudentGradesAction($message, $user, $school);
        }

        // 3. ACTION : Inscription d'un nouvel élève
        if ($this->matchPattern($norm, ['inscris', 'inscrire', 'ajouter un élève', 'crée l\'élève', 'ajoute l\'élève', 'inscrire l\'élève'])) {
            return $this->handleEnrollStudentAction($message, $user, $school);
        }

        // 4. ACTION : Modification des informations d'un élève (téléphone, classe, etc.)
        if ($this->matchPattern($norm, ['modifie le téléphone', 'change la classe', 'modifie l\'élève', 'mets à jour le numéro', 'met à jour l\'élève'])) {
            return $this->handleUpdateStudentAction($message, $user, $school);
        }

        // 5. ACTION : Création d'une nouvelle classe
        // Ex: "Crée la classe de Terminale D" ou "Ajoute une nouvelle classe 4ème B"
        if ($this->matchPattern($norm, ['crée la classe', 'creer la classe', 'ajoute la classe', 'créer une classe', 'nouvelle classe'])) {
            return $this->handleCreateClassAction($message, $user, $school);
        }

        // 6. ACTION : Affectation d'un professeur principal à une classe
        if ($this->matchPattern($norm, ['professeur principal', 'nomme prof principal', 'assigne comme principal', 'désigne comme professeur principal'])) {
            return $this->handleAssignPrincipalTeacherAction($message, $user, $school);
        }

        // 7. ACTION : Affectation d'un enseignant à une matière dans une classe
        if ($this->matchPattern($norm, ['affecte l\'enseignant', 'assigne l\'enseignant', 'enseigne dans la classe', 'affecte le professeur'])) {
            return $this->handleAssignTeacherSubjectAction($message, $user, $school);
        }

        // 8. ACTION : Enregistrement de discipline (absence, retard, sanction)
        if ($this->matchPattern($norm, ['absence', 'retard', 'avertissement', 'blâme', 'blame', 'exclusion', 'sanctionner']) &&
            $this->matchPattern($norm, ['enregistre', 'ajoute', 'signale', 'marque', 'mettre', 'a eu'])) {
            return $this->handleRecordDisciplineAction($message, $user, $school);
        }

        // 9. ACTION : Déverrouillage ou verrouillage de dates limites de saisie
        if ($this->matchPattern($norm, ['déverrouille', 'deverrouille', 'ouvre la saisie', 'débloque la saisie', 'débloquer les notes'])) {
            return $this->handleUnlockGradingAction($message, $user, $school);
        }
        if ($this->matchPattern($norm, ['verrouille', 'bloque la saisie', 'ferme la saisie'])) {
            return $this->handleLockGradingAction($message, $user, $school);
        }

        // 10. ACTION : Consultation des enseignants / personnel
        if ($this->matchPattern($norm, ['liste des profs', 'liste des enseignants', 'nos enseignants', 'qui enseigne', 'le personnel'])) {
            return $this->handleListTeachersAction($user, $school);
        }

        // 11. ACTION : Recherche d'un élève ou fiche détaillée
        if ($this->matchPattern($norm, ['recherche l\'élève', 'trouve l\'élève', 'qui est l\'élève', 'fiche de l\'élève', 'cherche l\'élève'])) {
            return $this->handleSearchStudentAction($message, $user, $school);
        }

        // 12. ACTION : Génération de Procès-Verbal (PV) de délibération
        if ($this->matchPattern($norm, ['pv de délibération', 'pv de deliberation', 'génère le pv', 'procès verbal'])) {
            return $this->handleGeneratePvAction($message, $user, $school);
        }

        return null;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. GESTION DIRECTE DES NOTES
    // ─────────────────────────────────────────────────────────────────────────

    private function handleRecordGradeAction(string $message, User $user, School $school): array
    {
        // Extraction de la note (sur 20)
        $noteVal = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:\/|\s*sur\s*)?20/i', $message, $mn)) {
            $noteVal = (float) str_replace(',', '.', $mn[1]);
        } elseif (preg_match('/(?:à|a)\s+(\d+(?:[.,]\d+)?)/i', $message, $mn2)) {
            $noteVal = (float) str_replace(',', '.', $mn2[1]);
        }

        if ($noteVal === null || $noteVal < 0 || $noteVal > 20) {
            return [
                'executed' => false,
                'text'     => "Veuillez préciser une note valide comprise entre 0 et 20 sur 20.",
                'actions'  => [['label' => 'Accéder à la Saisie des Notes', 'href' => '/grades/create']],
            ];
        }

        // Extraction de la séquence (1 à 6, défaut 1)
        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = min(6, max(1, (int) $ms[1]));
        }

        // Recherche de la matière dans l'école
        $matieres = Matiere::where('school_id', $school->id)->get();
        $matiereTrouvee = null;
        foreach ($matieres as $mat) {
            if (stripos($message, $mat->nom) !== false) {
                $matiereTrouvee = $mat;
                break;
            }
        }

        // Recherche de l'élève dans l'école
        $eleves = Eleve::where('school_id', $school->id)->with('classe')->get();
        $eleveTrouve = null;
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleveTrouve = $el;
                break;
            }
        }

        if (!$eleveTrouve) {
            return [
                'executed' => false,
                'text'     => "Je n'ai pas pu identifier l'élève dans votre établissement. Veuillez préciser son nom complet ou son matricule.\n\n*Exemple : « Mets 15/20 à KAMGA en Mathématiques en séquence 1 ».*",
                'actions'  => [['label' => 'Saisie manuelle des notes', 'href' => '/grades/create']],
            ];
        }

        if (!$matiereTrouvee) {
            $nomsDispos = $matieres->take(6)->pluck('nom')->implode(', ');
            return [
                'executed' => false,
                'text'     => "Pour enregistrer la note de **{$eleveTrouve->nom}**, veuillez spécifier la matière concernée (ex : {$nomsDispos}).",
                'actions'  => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }

        // Vérification des droits : enseignants seulement pour leur école ou proviseur/censeur
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur', 'enseignant'])) {
            return [
                'executed' => false,
                'text'     => "Votre rôle ne vous autorise pas à enregistrer des notes d'évaluation.",
                'actions'  => [],
            ];
        }

        // Enregistrement réel dans la base de données
        try {
            $tri = (int) ceil($sequence / 2);

            $note = Note::updateOrCreate(
                [
                    'eleve_id'   => $eleveTrouve->id,
                    'matiere_id' => $matiereTrouvee->id,
                    'sequence'   => $sequence,
                    'classe_id'  => $eleveTrouve->classe_id,
                ],
                [
                    'note'          => $noteVal,
                    'enseignant_id' => $user->id,
                    'tri'           => $tri,
                    'date'          => now()->toDateString(),
                ]
            );

            $classeNom = $eleveTrouve->classe ? $eleveTrouve->classe->nom : 'sa classe';

            return [
                'executed' => true,
                'text'     => "La note de **{$eleveTrouve->nom} {$eleveTrouve->prenom}** a été enregistrée avec succès en base de données :\n\n" .
                              "• **Matière** : {$matiereTrouvee->nom}\n" .
                              "• **Classe** : {$classeNom}\n" .
                              "• **Note attribuée** : **{$noteVal} / 20**\n" .
                              "• **Période** : Séquence {$sequence} (Trimestre {$tri})\n\n" .
                              "La moyenne et le classement de l'élève sont automatiquement recalculés sur son bulletin.",
                'actions'  => [
                    ['label' => "Bulletin de {$eleveTrouve->nom}", 'href' => "/bulletin/{$eleveTrouve->MATRICULE}"],
                    ['label' => "Tableau de saisie de la classe", 'href' => "/grades/create"],
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'executed' => false,
                'text'     => "Impossible d'enregistrer la note : {$e->getMessage()}",
                'actions'  => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
            ];
        }
    }

    private function handleGetStudentGradesAction(string $message, User $user, School $school): array
    {
        // Recherche de l'élève
        $eleves = Eleve::where('school_id', $school->id)->with('classe')->get();
        $eleve = null;
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleve = $el;
                break;
            }
        }

        if (!$eleve) {
            return [
                'executed' => false,
                'text'     => "Précisez le nom ou le matricule de l'élève dont vous souhaitez consulter les notes.",
                'actions'  => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        // Détection de la séquence (1 à 6, défaut 1)
        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = min(6, max(1, (int) $ms[1]));
        }

        $notes = Note::where('eleve_id', $eleve->id)
            ->where('sequence', $sequence)
            ->with('matiere')
            ->get();

        if ($notes->isEmpty()) {
            return [
                'executed' => true,
                'text'     => "Aucune note n'a encore été enregistrée pour **{$eleve->nom} {$eleve->prenom}** en **Séquence {$sequence}**.",
                'actions'  => [
                    ['label' => "Saisir des notes pour cet élève", 'href' => "/grades/create"],
                    ['label' => "Voir le bulletin", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ],
            ];
        }

        $lines = $notes->map(fn($n) => "• **" . ($n->matiere->nom ?? 'Matière') . "** : **{$n->note} / 20**")->implode("\n");
        $moyenne = round($notes->avg('note'), 2);

        return [
            'executed' => true,
            'text'     => "Notes enregistrées pour **{$eleve->nom} {$eleve->prenom}** (Séquence {$sequence}) :\n\n{$lines}\n\n" .
                          "• **Moyenne simple brute** : **{$moyenne} / 20** ({$notes->count()} matière(s) notée(s)).",
            'actions'  => [
                ['label' => "Télécharger le bulletin PDF", 'href' => "/bulletin/{$eleve->MATRICULE}/pdf?seq={$sequence}"],
                ['label' => "Consulter le bulletin en ligne", 'href' => "/bulletin/{$eleve->MATRICULE}"],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. GESTION DES CLASSES
    // ─────────────────────────────────────────────────────────────────────────

    private function handleCreateClassAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seuls le Proviseur et le Censeur sont autorisés à créer des classes dans l'établissement.",
                'actions'  => [],
            ];
        }

        // Extraction du nom de la classe (ex: "Terminale D", "4ème B", "6ème 2")
        $nomClasse = null;
        if (preg_match('/(?:classe\s+de\s+|classe\s+|crée\s+la\s+|ajoute\s+la\s+)([0-9A-Za-zÀ-ÖØ-öø-ÿèéê\s\.\-]+?)(?:\s+section|\s+niveau|\.|$)/i', $message, $m)) {
            $nomClasse = trim($m[1]);
        }

        if (empty($nomClasse)) {
            return [
                'executed' => false,
                'text'     => "Veuillez préciser le nom de la classe à créer.\n\n*Exemple : « Crée la classe de 2nde C » ou « Ajoute la classe de 3ème Espagnol ».*",
                'actions'  => [['label' => 'Gestion des classes', 'href' => '/classes']],
            ];
        }

        // Vérifier si elle existe déjà dans l'école
        $existe = Classe::where('school_id', $school->id)->where('nom', 'LIKE', $nomClasse)->first();
        if ($existe) {
            return [
                'executed' => true,
                'text'     => "La classe **{$existe->nom}** existe déjà dans votre établissement (actuellement {$existe->eleves()->count()} élève(s)).",
                'actions'  => [['label' => 'Voir la classe', 'href' => '/classes']],
            ];
        }

        // Détection de section (Francophone / Anglophone)
        $section = 'Francophone';
        if (stripos($message, 'anglophone') !== false || stripos($message, 'anglais') !== false) {
            $section = 'Anglophone';
        }

        try {
            $nouvelleClasse = Classe::create([
                'nom'              => $nomClasse,
                'section'          => $section,
                'school_id'        => $school->id,
                'annee_academique' => $school->academic_year ?? (date('Y') . '-' . (date('Y') + 1)),
            ]);

            return [
                'executed' => true,
                'text'     => "La classe **{$nouvelleClasse->nom}** (Section {$section}) a été créée avec succès dans votre établissement.\n\nVous pouvez dès à présent y affecter des élèves et des enseignants.",
                'actions'  => [
                    ['label' => 'Voir les classes', 'href' => '/classes'],
                    ['label' => 'Inscrire un élève dans cette classe', 'href' => '/students/create'],
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'executed' => false,
                'text'     => "Erreur lors de la création de la classe : {$e->getMessage()}",
                'actions'  => [['label' => 'Gestion des classes', 'href' => '/classes']],
            ];
        }
    }

    private function handleAssignPrincipalTeacherAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seule la direction de l'établissement peut nommer les professeurs principaux.",
                'actions'  => [],
            ];
        }

        // Trouver la classe
        $classes = Classe::where('school_id', $school->id)->get();
        $classeTrouvee = null;
        foreach ($classes as $c) {
            if (stripos($message, $c->nom) !== false) {
                $classeTrouvee = $c;
                break;
            }
        }

        // Trouver l'enseignant
        $profs = User::where('school_id', $school->id)->whereIn('role', ['enseignant', 'censeur'])->get();
        $profTrouve = null;
        foreach ($profs as $p) {
            if (stripos($message, $p->name) !== false) {
                $profTrouve = $p;
                break;
            }
        }

        if (!$classeTrouvee || !$profTrouve) {
            return [
                'executed' => false,
                'text'     => "Pour nommer un professeur principal, veuillez spécifier à la fois le nom de l'enseignant et la classe concernée.\n\n*Exemple : « Nomme M. Nkoa professeur principal de la 3ème A ».*",
                'actions'  => [['label' => 'Gestion des classes', 'href' => '/classes']],
            ];
        }

        $classeTrouvee->update(['principal_teacher_id' => $profTrouve->id]);

        return [
            'executed' => true,
            'text'     => "**{$profTrouve->name}** a été désigné avec succès **Professeur Principal** de la classe de **{$classeTrouvee->nom}**.\n\nSon nom apparaîtra désormais officiellement sur tous les bulletins de cette classe.",
            'actions'  => [['label' => "Classe de {$classeTrouvee->nom}", 'href' => '/classes']],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. GESTION DES ENSEIGNANTS & AFFECTATIONS
    // ─────────────────────────────────────────────────────────────────────────

    private function handleAssignTeacherSubjectAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seule la direction peut affecter des enseignants aux matières et classes.",
                'actions'  => [],
            ];
        }

        // Trouver classe, matière et prof
        $classe = Classe::where('school_id', $school->id)->get()->first(fn($c) => stripos($message, $c->nom) !== false);
        $matiere = Matiere::where('school_id', $school->id)->get()->first(fn($m) => stripos($message, $m->nom) !== false);
        $prof = User::where('school_id', $school->id)->where('role', 'enseignant')->get()->first(fn($p) => stripos($message, $p->name) !== false);

        if (!$classe || !$matiere || !$prof) {
            return [
                'executed' => false,
                'text'     => "Veuillez préciser le nom de l'enseignant, la matière et la classe.\n\n*Exemple : « Affecte le professeur Nguemo en Mathématiques dans la classe de 4ème B ».*",
                'actions'  => [],
            ];
        }

        TeacherAssignment::updateOrCreate(
            [
                'user_id'    => $prof->id,
                'subject_id' => $matiere->id,
                'classe_id'  => $classe->id,
                'school_id'  => $school->id,
            ]
        );

        return [
            'executed' => true,
            'text'     => "L'enseignant **{$prof->name}** a été affecté à l'enseignement de **{$matiere->nom}** en **{$classe->nom}**.",
            'actions'  => [['label' => 'Saisie des notes', 'href' => '/grades/create']],
        ];
    }

    private function handleListTeachersAction(User $user, School $school): array
    {
        $teachers = User::where('school_id', $school->id)
            ->whereIn('role', ['enseignant', 'censeur', 'proviseur', 'surveillant'])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        if ($teachers->isEmpty()) {
            return [
                'executed' => true,
                'text'     => "Aucun membre du personnel n'est actuellement enregistré dans votre établissement.",
                'actions'  => [],
            ];
        }

        $lines = $teachers->map(function($t) {
            $roleLabel = match($t->role) {
                'proviseur'   => 'Proviseur',
                'censeur'     => 'Censeur',
                'enseignant'  => 'Enseignant',
                'surveillant' => 'Surveillant',
                default       => $t->role,
            };
            $contact = $t->phone ?: $t->email;
            return "• **{$t->name}** — *{$roleLabel}* (" . ($contact ?: 'Pas de contact') . ")";
        })->implode("\n");

        return [
            'executed' => true,
            'text'     => "Personnel de votre établissement ({$teachers->count()} membres) :\n\n{$lines}",
            'actions'  => [],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. GESTION DES ÉLÈVES & INSCRIPTION
    // ─────────────────────────────────────────────────────────────────────────

    private function handleEnrollStudentAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seuls le Proviseur, le Censeur et les Administrateurs sont autorisés à inscrire de nouveaux élèves.",
                'actions'  => [],
            ];
        }

        $classes = Classe::where('school_id', $school->id)->get();
        $classeTrouvee = null;
        foreach ($classes as $cl) {
            if (stripos($message, $cl->nom) !== false) {
                $classeTrouvee = $cl;
                break;
            }
        }

        $nom = null;
        $prenom = '';
        if (preg_match('/(?:élève|eleve|nommé|nommée)\s+([A-Za-zÀ-ÖØ-öø-ÿ\-\'\s]+?)(?:\s+(?:en|dans|de|classe|sexe|tél|tel|au)|\.|$)/i', $message, $m)) {
            $nomParts = array_values(array_filter(explode(' ', trim($m[1]))));
            if (!empty($nomParts)) {
                $nom = strtoupper($nomParts[0]);
                if (count($nomParts) > 1) {
                    $prenom = implode(' ', array_slice($nomParts, 1));
                }
            }
        }

        $sexe = 'M';
        if (preg_match('/(?:sexe\s+(?:de\s+)?([MF])|fille|garçon|garcon)/i', $message, $ms)) {
            $matched = mb_strtolower($ms[0]);
            $sexe = (str_contains($matched, 'f') || str_contains($matched, 'fille')) ? 'F' : 'M';
        }

        $parentPhone = 'Non renseigné';
        if (preg_match('/(?:tel|tél|phone|parent)\s*(?::)?\s*([0-9\s]{8,15})/i', $message, $mt)) {
            $parentPhone = trim(str_replace(' ', '', $mt[1]));
        }

        if (!$nom || !$classeTrouvee) {
            return [
                'executed' => false,
                'text'     => "Pour que je procède à l'inscription, veuillez préciser le nom de l'élève et la classe cible.\n\n*Exemple : « Inscris l'élève MBARGA Guy en 3ème A, sexe M, tél 677001122 ».*",
                'actions'  => [['label' => 'Formulaire d\'inscription', 'href' => '/students/create']],
            ];
        }

        try {
            $eleve = DB::transaction(function() use ($nom, $prenom, $classeTrouvee, $school, $sexe, $parentPhone) {
                $annee = date('Y');
                $prefix = 'MC-' . str_pad($school->id, 3, '0', STR_PAD_LEFT) . '-' . $annee . '-';
                $dernierMat = Eleve::where('school_id', $school->id)
                    ->where('MATRICULE', 'LIKE', $prefix . '%')
                    ->orderByRaw('CAST(SUBSTRING(MATRICULE, ' . (strlen($prefix) + 1) . ') AS UNSIGNED) DESC')
                    ->value('MATRICULE');

                $nextNum = $dernierMat ? ((int) substr($dernierMat, strlen($prefix)) + 1) : 1;
                $matricule = $prefix . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

                return Eleve::create([
                    'nom'            => $nom,
                    'prenom'         => $prenom,
                    'date_naissance' => null,
                    'lieu_naissance' => 'Non renseigné',
                    'sexe'           => $sexe,
                    'classe_id'      => $classeTrouvee->id,
                    'classe'         => $classeTrouvee->nom,
                    'section'        => $classeTrouvee->section ?? 'A',
                    'school_id'      => $school->id,
                    'MATRICULE'      => $matricule,
                    'parent_phone'   => $parentPhone,
                    'statut'         => 'nouveau',
                ]);
            });

            return [
                'executed' => true,
                'text'     => "L'élève **{$eleve->nom} {$eleve->prenom}** a été inscrit avec succès en **{$classeTrouvee->nom}**.\n\n" .
                              "• **Matricule attribué** : `{$eleve->MATRICULE}`\n" .
                              "• **Sexe** : {$eleve->sexe}\n" .
                              "• **Téléphone parent** : {$eleve->parent_phone}\n\n" .
                              "Le dossier de l'élève est actif et visible sur la plateforme.",
                'actions'  => [
                    ['label' => "Fiche élève", 'href' => "/students"],
                    ['label' => "Bulletin de notes", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'executed' => false,
                'text'     => "Échec de l'inscription : {$e->getMessage()}",
                'actions'  => [['label' => 'Inscription manuelle', 'href' => '/students/create']],
            ];
        }
    }

    private function handleUpdateStudentAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seule la direction est autorisée à modifier les dossiers scolaires des élèves.",
                'actions'  => [],
            ];
        }

        $eleves = Eleve::where('school_id', $school->id)->get();
        $eleve = null;
        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleve = $el;
                break;
            }
        }

        if (!$eleve) {
            return [
                'executed' => false,
                'text'     => "Je n'ai pas trouvé l'élève à modifier dans votre établissement. Spécifiez son nom ou son matricule.",
                'actions'  => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        $modifs = [];

        // Mise à jour téléphone parent
        if (preg_match('/(?:tel|tél|numéro|numero|phone)\s*(?::)?\s*([0-9\s]{8,15})/i', $message, $mt)) {
            $nouveauTel = trim(str_replace(' ', '', $mt[1]));
            $eleve->update(['parent_phone' => $nouveauTel]);
            $modifs[] = "Nouveau numéro parent : **{$nouveauTel}**";
        }

        // Changement de classe
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $cl) {
            if (stripos($message, $cl->nom) !== false && $cl->id !== $eleve->classe_id) {
                $eleve->update(['classe_id' => $cl->id, 'classe' => $cl->nom]);
                $modifs[] = "Transféré en classe de **{$cl->nom}**";
                break;
            }
        }

        if (empty($modifs)) {
            return [
                'executed' => false,
                'text'     => "Précisez l'information à modifier pour **{$eleve->nom}** (ex : nouveau numéro de téléphone ou nouvelle classe).",
                'actions'  => [['label' => "Fiche de {$eleve->nom}", 'href' => "/students"]],
            ];
        }

        return [
            'executed' => true,
            'text'     => "Dossier de **{$eleve->nom} {$eleve->prenom}** mis à jour avec succès :\n\n• " . implode("\n• ", $modifs),
            'actions'  => [['label' => "Voir le dossier", 'href' => "/students"]],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 5. DISCIPLINE & VIE SCOLAIRE
    // ─────────────────────────────────────────────────────────────────────────

    private function handleRecordDisciplineAction(string $message, User $user, School $school): array
    {
        $eleves = Eleve::where('school_id', $school->id)->get();
        $eleveTrouve = null;

        foreach ($eleves as $el) {
            if (stripos($message, $el->nom) !== false || (!empty($el->MATRICULE) && stripos($message, $el->MATRICULE) !== false)) {
                $eleveTrouve = $el;
                break;
            }
        }

        if (!$eleveTrouve) {
            return [
                'executed' => false,
                'text'     => "Je n'ai pas pu identifier l'élève concerné dans votre établissement. Veuillez préciser son nom complet ou son matricule.",
                'actions'  => [['label' => 'Module Discipline', 'href' => '/discipline']],
            ];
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
            $sequence = min(6, max(1, (int) $ms[1]));
        }

        try {
            $record = DisciplineRecord::create([
                'eleve_id'      => $eleveTrouve->id,
                'school_id'     => $school->id,
                'user_id'       => $user->id,
                'type'          => $type,
                'valeur'        => $valeur,
                'motif'         => 'Enregistré via assistante MOCAS',
                'date_incident' => now()->toDateString(),
                'sequence'      => $sequence,
            ]);

            $typeLabel = match($type) {
                'absence'       => "{$valeur} heure(s) d'absence",
                'retard'        => "{$valeur} retard(s)",
                'exclusion'     => "{$valeur} jour(s) d'exclusion",
                'avertissement' => "un avertissement",
                'blame'         => "un blâme",
                default         => $type,
            };

            return [
                'executed' => true,
                'text'     => "Mention disciplinaire enregistrée pour **{$eleveTrouve->nom} {$eleveTrouve->prenom}** :\n\n" .
                              "• **Nature** : {$typeLabel}\n" .
                              "• **Période** : Séquence {$sequence}\n" .
                              "• **Date** : " . now()->format('d/m/Y') . "\n\n" .
                              "Cette sanction est répercutée directement sur son bulletin séquentiel.",
                'actions'  => [
                    ['label' => "Fiche discipline", 'href' => "/discipline"],
                    ['label' => "Bulletin de l'élève", 'href' => "/bulletin/{$eleveTrouve->MATRICULE}"],
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'executed' => false,
                'text'     => "Erreur d'enregistrement disciplinaire : {$e->getMessage()}",
                'actions'  => [['label' => 'Discipline', 'href' => '/discipline']],
            ];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 6. DATES LIMITES & VERROUILLAGE
    // ─────────────────────────────────────────────────────────────────────────

    private function handleUnlockGradingAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur'])) {
            return [
                'executed' => false,
                'text'     => "Seul le Proviseur ou l'Administrateur peut déverrouiller la saisie des notes.",
                'actions'  => [],
            ];
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = min(6, max(1, (int) $ms[1]));
        }

        GradingDeadline::updateOrCreate(
            ['school_id' => $school->id, 'sequence' => $sequence],
            [
                'start_date' => now()->toDateString(),
                'end_date'   => now()->addDays(2)->toDateString(),
            ]
        );

        return [
            'executed' => true,
            'text'     => "La saisie des notes pour la **Séquence {$sequence}** est maintenant **déverrouillée** pour votre établissement jusqu'au **" . now()->addDays(2)->format('d/m/Y') . "**.\n\nTous les enseignants de l'école peuvent saisir ou ajuster leurs notes.",
            'actions'  => [
                ['label' => 'Gérer les dates limites', 'href' => '/proviseur/deadlines'],
                ['label' => 'Accéder à la saisie', 'href' => '/grades/create'],
            ],
        ];
    }

    private function handleLockGradingAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur'])) {
            return [
                'executed' => false,
                'text'     => "Seul le Proviseur peut verrouiller la saisie des notes.",
                'actions'  => [],
            ];
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = min(6, max(1, (int) $ms[1]));
        }

        GradingDeadline::updateOrCreate(
            ['school_id' => $school->id, 'sequence' => $sequence],
            [
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date'   => now()->subDay()->toDateString(),
            ]
        );

        return [
            'executed' => true,
            'text'     => "La saisie des notes pour la **Séquence {$sequence}** a été **verrouillée** avec succès pour votre établissement.",
            'actions'  => [['label' => 'Dates limites', 'href' => '/proviseur/deadlines']],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 7. RECHERCHE D'ÉLÈVES & PV DE DÉLIBÉRATION
    // ─────────────────────────────────────────────────────────────────────────

    private function handleSearchStudentAction(string $message, User $user, School $school): array
    {
        $clean = preg_replace('/(?:recherche|trouve|bulletin de|fiche de|qui est|l\'élève|eleve|cherche)/i', '', $message);
        $term = trim($clean);

        if (mb_strlen($term) < 2) {
            return [
                'executed' => false,
                'text'     => "Précisez le nom ou le matricule de l'élève à rechercher.",
                'actions'  => [['label' => 'Liste des élèves', 'href' => '/students']],
            ];
        }

        $results = Eleve::where('school_id', $school->id)
            ->where(function($q) use ($term) {
                $q->where('nom', 'LIKE', "%{$term}%")
                  ->orWhere('prenom', 'LIKE', "%{$term}%")
                  ->orWhere('MATRICULE', 'LIKE', "%{$term}%");
            })
            ->with('classe')
            ->take(5)
            ->get();

        if ($results->isEmpty()) {
            return [
                'executed' => true,
                'text'     => "Aucun élève correspondant à « **{$term}** » n'a été trouvé dans votre établissement.",
                'actions'  => [['label' => 'Inscrire cet élève', 'href' => '/students/create']],
            ];
        }

        if ($results->count() === 1) {
            $el = $results->first();
            $classeNom = $el->classe ? $el->classe->nom : 'Non assignée';
            return [
                'executed' => true,
                'text'     => "Élève trouvé dans votre établissement :\n\n" .
                              "• **Nom** : **{$el->nom} {$el->prenom}**\n" .
                              "• **Matricule** : `{$el->MATRICULE}`\n" .
                              "• **Classe** : {$classeNom}\n" .
                              "• **Contact parent** : {$el->parent_phone}",
                'actions'  => [
                    ['label' => "Bulletin de {$el->nom}", 'href' => "/bulletin/{$el->MATRICULE}"],
                    ['label' => "Fiche élève", 'href' => "/students"],
                ],
            ];
        }

        $list = $results->map(fn($e) => "• **{$e->nom} {$e->prenom}** (Matricule: `{$e->MATRICULE}`, Classe: " . ($e->classe->nom ?? '—') . ")")->implode("\n");
        $actions = $results->take(3)->map(fn($e) => ['label' => "Bulletin {$e->nom}", 'href' => "/bulletin/{$e->MATRICULE}"])->toArray();

        return [
            'executed' => true,
            'text'     => "Plusieurs élèves correspondent à votre recherche :\n\n{$list}",
            'actions'  => $actions,
        ];
    }

    private function handleGeneratePvAction(string $message, User $user, School $school): array
    {
        $classe = Classe::where('school_id', $school->id)->get()->first(fn($c) => stripos($message, $c->nom) !== false);

        if (!$classe) {
            return [
                'executed' => false,
                'text'     => "Pour quel classe souhaitez-vous générer le Procès-Verbal de Délibération ?\n\n*Exemple : « Génère le PV de la 3ème A ».*",
                'actions'  => [['label' => 'Accéder aux PV & Exports', 'href' => '/exports']],
            ];
        }

        return [
            'executed' => true,
            'text'     => "Le Procès-Verbal (PV) de Délibération pour la classe de **{$classe->nom}** est prêt à être imprimé ou téléchargé au format A4 Paysage officiel.",
            'actions'  => [
                ['label' => "Générer le PV de {$classe->nom}", 'href' => "/exports"],
            ],
        ];
    }

    private function matchPattern(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, mb_strtolower($needle))) return true;
        }
        return false;
    }
}
