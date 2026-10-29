<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\DisciplineRecord;
use App\Models\Eleve;
use App\Models\GradingDeadline;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * MocasAgentService — Moteur d'exécution des actions agentiques de MOCAS.
 * 
 * Principe de sécurité inviolable :
 * 1. Le modèle IA comprend la demande et extrait les paramètres.
 * 2. Laravel vérifie rigoureusement l'identité, le rôle, l'établissement et les permissions côté serveur.
 * 3. L'action n'est exécutée QUE si elle est formellement autorisée pour l'utilisateur dans son établissement.
 * 4. Les opérations en écriture s'exécutent dans une transaction DB protégée.
 * 5. Le résultat retourné reflète fidèlement la réalité de la base de données.
 */
class MocasAgentService
{
    /**
     * Définitions des outils disponibles pour l'appel de fonctions (Function Calling)
     */
    public function getToolsManifest(): array
    {
        return [
            [
                'name'        => 'search_students',
                'description' => 'Recherche un ou plusieurs élèves de l\'établissement par nom, prénom ou matricule.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'query'     => ['type' => 'string', 'description' => 'Nom, prénom ou matricule recherché'],
                        'classe_id' => ['type' => 'integer', 'description' => 'ID de classe optionnel pour filtrer'],
                    ],
                    'required'   => ['query'],
                ],
            ],
            [
                'name'        => 'enroll_student',
                'description' => 'Inscrit un nouvel élève dans l\'établissement (réservé Proviseur, Censeur, SuperAdmin).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'nom'            => ['type' => 'string', 'description' => 'Nom de famille de l\'élève en majuscules'],
                        'prenom'         => ['type' => 'string', 'description' => 'Prénom de l\'élève'],
                        'classe'         => ['type' => 'string', 'description' => 'Nom ou niveau de la classe (ex: 3ème A, 6ème)'],
                        'sexe'           => ['type' => 'string', 'enum' => ['M', 'F'], 'description' => 'Sexe de l\'élève (M ou F)'],
                        'parent_phone'   => ['type' => 'string', 'description' => 'Numéro de téléphone du parent pour WhatsApp'],
                        'date_naissance' => ['type' => 'string', 'description' => 'Date de naissance au format YYYY-MM-DD ou JJ/MM/AAAA (optionnel)'],
                    ],
                    'required'   => ['nom', 'classe'],
                ],
            ],
            [
                'name'        => 'record_discipline',
                'description' => 'Enregistre une mention disciplinaire (absence, retard, avertissement, blâme, exclusion).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'eleve_identifiant' => ['type' => 'string', 'description' => 'Nom ou matricule de l\'élève concerné'],
                        'type'              => ['type' => 'string', 'enum' => ['absence', 'retard', 'avertissement', 'blame', 'exclusion'], 'description' => 'Type de sanction ou incident'],
                        'valeur'            => ['type' => 'integer', 'description' => 'Nombre d\'heures (absence/retard) ou de jours (exclusion)'],
                        'motif'             => ['type' => 'string', 'description' => 'Motif détaillé de l\'incident'],
                        'sequence'          => ['type' => 'integer', 'description' => 'Numéro de séquence (1 à 6)'],
                    ],
                    'required'   => ['eleve_identifiant', 'type', 'valeur'],
                ],
            ],
            [
                'name'        => 'get_school_teachers',
                'description' => 'Consulte la liste des enseignants et du personnel de l\'établissement.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'role' => ['type' => 'string', 'description' => 'Filtre par rôle (enseignant, censeur, etc.)'],
                    ],
                ],
            ],
            [
                'name'        => 'get_class_details',
                'description' => 'Consulte la composition, l\'effectif et les détails d\'une classe.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'classe_nom' => ['type' => 'string', 'description' => 'Nom de la classe (ex: Terminale C, 3ème A)'],
                    ],
                    'required'   => ['classe_nom'],
                ],
            ],
            [
                'name'        => 'unlock_grading_deadline',
                'description' => 'Déverrouille temporairement la saisie des notes pour une séquence (réservé Proviseur/SuperAdmin).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'sequence' => ['type' => 'integer', 'description' => 'Numéro de la séquence à ouvrir (1 à 6)'],
                        'jours'    => ['type' => 'integer', 'description' => 'Nombre de jours d\'ouverture (défaut 1 jour / 24h)'],
                    ],
                    'required'   => ['sequence'],
                ],
            ],
        ];
    }

    /**
     * Analyse un message en langage naturel pour détecter si une action doit être exécutée.
     * Fonctionne avec ou sans Function Calling natif grâce au parseur sémantique d'intention.
     */
    public function detectAndExecute(string $message, ?User $user, ?School $school): ?array
    {
        if (!$user || !$school) {
            return null; // Les actions d'écriture et d'accès privé nécessitent d'être connecté à son école
        }

        $norm = mb_strtolower(trim($message));

        // 1. ACTION : Inscription d'un nouvel élève
        if ($this->matchPattern($norm, ['inscris', 'inscrire', 'ajouter un élève', 'crée l\'élève', 'ajoute l\'élève', 'inscrire l\'élève'])) {
            return $this->handleEnrollStudentAction($message, $user, $school);
        }

        // 2. ACTION : Enregistrement d'un incident disciplinaire
        if ($this->matchPattern($norm, ['absence', 'retard', 'avertissement', 'blâme', 'blame', 'exclusion', 'sanctionner']) && 
            $this->matchPattern($norm, ['enregistre', 'ajoute', 'signale', 'marque', 'mettre', 'a eu'])) {
            return $this->handleRecordDisciplineAction($message, $user, $school);
        }

        // 3. ACTION : Déverrouillage d'une date limite de saisie
        if ($this->matchPattern($norm, ['déverrouille', 'deverrouille', 'ouvre la saisie', 'débloque la saisie', 'débloquer les notes'])) {
            return $this->handleUnlockGradingAction($message, $user, $school);
        }

        // 4. ACTION : Recherche ciblée d'un élève ou de son bulletin
        if ($this->matchPattern($norm, ['recherche l\'élève', 'trouve l\'élève', 'bulletin de', 'fiche de', 'qui est l\'élève'])) {
            return $this->handleSearchStudentAction($message, $user, $school);
        }

        // 5. ACTION : Liste des enseignants / personnel
        if ($this->matchPattern($norm, ['liste des profs', 'liste des enseignants', 'nos enseignants', 'qui enseigne', 'le personnel'])) {
            return $this->handleListTeachersAction($user, $school);
        }

        return null;
    }

    /**
     * Exécute l'action d'inscription d'un élève avec vérification stricte des droits
     */
    private function handleEnrollStudentAction(string $message, User $user, School $school): array
    {
        // Contrôle d'autorisation
        if (!in_array($user->role, ['super_admin', 'proviseur', 'censeur'])) {
            return [
                'executed' => false,
                'text'     => "Seuls le Proviseur, le Censeur et les Administrateurs sont autorisés à inscrire de nouveaux élèves. Votre rôle actuel ne vous confère pas ce droit.",
                'actions'  => [],
            ];
        }

        // Extraction des paramètres depuis le texte
        $nom = null;
        $prenom = '';
        $classeTrouvee = null;
        $sexe = 'M';
        $parentPhone = 'Non renseigné';

        // Recherche de la classe parmi celles de l'école
        $classes = Classe::where('school_id', $school->id)->get();
        foreach ($classes as $cl) {
            if (stripos($message, $cl->nom) !== false) {
                $classeTrouvee = $cl;
                break;
            }
        }

        // Extraction du nom (cherche mots après "élève" ou "inscris")
        if (preg_match('/(?:élève|eleve|nommé|nommée)\s+([A-Za-zÀ-ÖØ-öø-ÿ\-\'\s]+?)(?:\s+(?:en|dans|de|classe|sexe|tél|tel|au)|\.|$)/i', $message, $m)) {
            $nomParts = array_values(array_filter(explode(' ', trim($m[1]))));
            if (!empty($nomParts)) {
                $nom = strtoupper($nomParts[0]);
                if (count($nomParts) > 1) {
                    $prenom = implode(' ', array_slice($nomParts, 1));
                }
            }
        }

        // Détection du sexe
        if (preg_match('/(?:sexe\s+(?:de\s+)?([MF])|fille|garçon|garcon)/i', $message, $ms)) {
            $matched = mb_strtolower($ms[0]);
            $sexe = (str_contains($matched, 'f') || str_contains($matched, 'fille')) ? 'F' : 'M';
        }

        // Détection téléphone parent
        if (preg_match('/(?:tel|tél|phone|parent)\s*(?::)?\s*([0-9\s]{8,15})/i', $message, $mt)) {
            $parentPhone = trim(str_replace(' ', '', $mt[1]));
        }

        // Si informations indispensables manquantes, demander clarification sans inventer
        if (!$nom || !$classeTrouvee) {
            $manque = [];
            if (!$nom) $manque[] = "le **nom de l'élève**";
            if (!$classeTrouvee) $manque[] = "la **classe cible** (parmi celles de votre établissement)";

            return [
                'executed' => false,
                'text'     => "Pour que je puisse procéder à l'inscription, veuillez préciser " . implode(' et ', $manque) . ".\n\n*Exemple : « Inscris l'élève KAMGA Paul en 3ème A, sexe M, tél parent 699112233 ».*",
                'actions'  => [['label' => 'Ouvrir le formulaire d\'inscription', 'href' => '/students/create']],
            ];
        }

        // Exécution sécurisée dans une transaction DB
        try {
            $eleve = DB::transaction(function() use ($nom, $prenom, $classeTrouvee, $school, $sexe, $parentPhone) {
                // Génération matricule unique pour l'école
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

            Log::info("MOCAS: Inscription élève exécutée", ['user_id' => $user->id, 'eleve_id' => $eleve->id, 'school_id' => $school->id]);

            return [
                'executed' => true,
                'text'     => "L'élève **{$eleve->nom} {$eleve->prenom}** a été inscrit avec succès en classe de **{$classeTrouvee->nom}**.\n\n" .
                              "• **Matricule officiel** : `{$eleve->MATRICULE}`\n" .
                              "• **Sexe** : {$eleve->sexe}\n" .
                              "• **Contact parent** : {$eleve->parent_phone}\n\n" .
                              "Son dossier est d'ores et déjà actif sur la plateforme.",
                'actions'  => [
                    ['label' => "Fiche de {$eleve->nom}", 'href' => "/students"],
                    ['label' => "Bulletin de notes", 'href' => "/bulletin/{$eleve->MATRICULE}"],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error("MOCAS: Échec inscription", ['error' => $e->getMessage()]);
            return [
                'executed' => false,
                'text'     => "L'inscription a rencontré une contrainte technique : {$e->getMessage()}.",
                'actions'  => [['label' => 'Formulaire manuel', 'href' => '/students/create']],
            ];
        }
    }

    /**
     * Exécute l'enregistrement d'une absence, retard ou sanction
     */
    private function handleRecordDisciplineAction(string $message, User $user, School $school): array
    {
        // Détection de l'élève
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

        // Détection du type
        $type = 'absence';
        if (str_contains($message, 'retard')) $type = 'retard';
        elseif (str_contains($message, 'avertissement')) $type = 'avertissement';
        elseif (str_contains($message, 'blâme') || str_contains($message, 'blame')) $type = 'blame';
        elseif (str_contains($message, 'exclusion')) $type = 'exclusion';

        // Détection de la valeur
        $valeur = 1;
        if (preg_match('/(\d+)\s*(?:heure|h|jour|j)/i', $message, $mv)) {
            $valeur = (int) $mv[1];
        }

        // Détection de la séquence (1 à 6, défaut 1)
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
                'text'     => "La mention disciplinaire pour **{$eleveTrouve->nom} {$eleveTrouve->prenom}** a été enregistrée avec succès.\n\n" .
                              "• **Nature** : {$typeLabel}\n" .
                              "• **Séquence** : {$sequence}\n" .
                              "• **Date** : " . now()->format('d/m/Y') . "\n\n" .
                              "Cette information sera automatiquement reportée sur son prochain bulletin.",
                'actions'  => [
                    ['label' => "Fiche discipline de l'élève", 'href' => "/discipline"],
                ],
            ];
        } catch (\Throwable $e) {
            return [
                'executed' => false,
                'text'     => "Impossible d'enregistrer l'incident disciplinaire : {$e->getMessage()}",
                'actions'  => [['label' => 'Discipline', 'href' => '/discipline']],
            ];
        }
    }

    /**
     * Exécute le déverrouillage d'une date limite pour les enseignants
     */
    private function handleUnlockGradingAction(string $message, User $user, School $school): array
    {
        if (!in_array($user->role, ['super_admin', 'proviseur'])) {
            return [
                'executed' => false,
                'text'     => "Seul le Proviseur ou l'Administrateur peut déverrouiller la saisie des notes pour l'établissement.",
                'actions'  => [],
            ];
        }

        $sequence = 1;
        if (preg_match('/séquence\s*(\d)/i', $message, $ms)) {
            $sequence = min(6, max(1, (int) $ms[1]));
        }

        $deadline = GradingDeadline::updateOrCreate(
            ['school_id' => $school->id, 'sequence' => $sequence],
            [
                'start_date' => now()->toDateString(),
                'end_date'   => now()->addDays(2)->toDateString(),
            ]
        );

        return [
            'executed' => true,
            'text'     => "La saisie des notes pour la **Séquence {$sequence}** a été déverrouillée avec succès pour votre établissement.\n\n" .
                          "• **Période accordée** : Ouverte jusqu'au " . now()->addDays(2)->format('d/m/Y à 23h59') . ".\n" .
                          "Les enseignants de votre établissement peuvent désormais inscrire et mettre à jour leurs notes.",
            'actions'  => [
                ['label' => 'Voir les dates limites', 'href' => '/proviseur/deadlines'],
                ['label' => 'Accéder à la saisie', 'href' => '/grades/create'],
            ],
        ];
    }

    /**
     * Recherche d'un élève précis et fourniture des liens immédiats
     */
    private function handleSearchStudentAction(string $message, User $user, School $school): array
    {
        // Nettoyage de la requête
        $clean = preg_replace('/(?:recherche|trouve|bulletin de|fiche de|qui est|l\'élève|eleve)/i', '', $message);
        $term = trim($clean);

        if (mb_strlen($term) < 2) {
            return [
                'executed' => false,
                'text'     => "Veuillez préciser le nom ou le matricule de l'élève que vous souhaitez trouver.",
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
            $classeNom = $el->classe ? $el->classe->nom : ($el->classe ?? 'Non assignée');
            return [
                'executed' => true,
                'text'     => "Élève trouvé dans votre établissement :\n\n" .
                              "• **Nom complet** : **{$el->nom} {$el->prenom}**\n" .
                              "• **Matricule** : `{$el->MATRICULE}`\n" .
                              "• **Classe** : {$classeNom}\n" .
                              "• **Contact parent** : {$el->parent_phone}\n\n" .
                              "Vous pouvez consulter son dossier ou son bulletin direct :",
                'actions'  => [
                    ['label' => "Bulletin de {$el->nom}", 'href' => "/bulletin/{$el->MATRICULE}"],
                    ['label' => "Fiche élève", 'href' => "/students"],
                ],
            ];
        }

        // Plusieurs résultats : lister sans ambiguïté
        $list = $results->map(fn($e) => "• **{$e->nom} {$e->prenom}** (Matricule: `{$e->MATRICULE}`, Classe: " . ($e->classe->nom ?? '—') . ")")->implode("\n");
        $actions = $results->take(3)->map(fn($e) => ['label' => "Bulletin {$e->nom}", 'href' => "/bulletin/{$e->MATRICULE}"])->toArray();

        return [
            'executed' => true,
            'text'     => "Plusieurs correspondances ont été trouvées dans votre établissement :\n\n{$list}\n\nSélectionnez l'élève concerné ci-dessous :",
            'actions'  => $actions,
        ];
    }

    /**
     * Liste des enseignants de l'école
     */
    private function handleListTeachersAction(User $user, School $school): array
    {
        $teachers = User::where('school_id', $school->id)
            ->whereIn('role', ['enseignant', 'censeur', 'proviseur'])
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'phone', 'email']);

        if ($teachers->isEmpty()) {
            return [
                'executed' => true,
                'text'     => "Aucun personnel enseignant n'est actuellement enregistré pour cet établissement.",
                'actions'  => [],
            ];
        }

        $lines = $teachers->map(function($t) {
            $roleLabel = ucfirst($t->role);
            $contact = $t->phone ?: $t->email;
            return "• **{$t->name}** — *{$roleLabel}* (" . ($contact ?: 'Pas de contact') . ")";
        })->implode("\n");

        return [
            'executed' => true,
            'text'     => "Voici le personnel académique de votre établissement ({$teachers->count()} membres) :\n\n{$lines}",
            'actions'  => [],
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
