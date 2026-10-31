<?php

namespace App\Services;

/**
 * MocasCommandRegistry
 * 
 * Registre centralisé des mots-clés obligatoires pour l'assistant IA MOCAS.
 * Toute opération administrative de création, modification ou suppression
 * doit être explicitement introduite par l'un de ces mots-clés au début du message.
 */
class MocasCommandRegistry
{
    /**
     * Préfixe standard exigé
     */
    public const PREFIX_CANONICAL = 'MOT-CLÉ :';

    /**
     * Définition exhaustive des commandes reconnues
     */
    public const COMMANDS = [
        'CREER_CLASSE' => [
            'action'      => 'creer_classe',
            'label'       => 'CRÉER CLASSE',
            'full_keyword'=> 'MOT-CLÉ : CRÉER CLASSE',
            'description' => 'Créer une nouvelle classe dans l\'établissement',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['nom'],
            'optional'    => ['section', 'level_id', 'serie'],
            'needs_confirm'=> false,
        ],
        'MODIFIER_CLASSE' => [
            'action'      => 'modifier_classe',
            'label'       => 'MODIFIER CLASSE',
            'full_keyword'=> 'MOT-CLÉ : MODIFIER CLASSE',
            'description' => 'Modifier les informations d\'une classe existante',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['classe_id_or_nom'],
            'optional'    => ['nouveau_nom', 'section', 'level_id'],
            'needs_confirm'=> false,
        ],
        'SUPPRIMER_CLASSE' => [
            'action'      => 'supprimer_classe',
            'label'       => 'SUPPRIMER CLASSE',
            'full_keyword'=> 'MOT-CLÉ : SUPPRIMER CLASSE',
            'description' => 'Supprimer une classe existante',
            'roles'       => ['super_admin', 'proviseur'],
            'required'    => ['classe_id_or_nom'],
            'optional'    => [],
            'needs_confirm'=> true,
        ],
        'CREER_ELEVE' => [
            'action'      => 'creer_eleve',
            'label'       => 'CRÉER ÉLÈVE',
            'full_keyword'=> 'MOT-CLÉ : CRÉER ÉLÈVE',
            'description' => 'Inscrire un nouvel élève',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['nom', 'nom_classe'],
            'optional'    => ['prenom', 'date_naissance', 'lieu_naissance', 'sexe', 'parent_phone', 'parent_name', 'matricule'],
            'needs_confirm'=> false,
        ],
        'MODIFIER_ELEVE' => [
            'action'      => 'modifier_eleve',
            'label'       => 'MODIFIER ÉLÈVE',
            'full_keyword'=> 'MOT-CLÉ : MODIFIER ÉLÈVE',
            'description' => 'Mettre à jour les informations d\'un élève',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['eleve_query'],
            'optional'    => ['nouvelle_classe', 'parent_phone', 'statut'],
            'needs_confirm'=> false,
        ],
        'SUPPRIMER_ELEVE' => [
            'action'      => 'supprimer_eleve',
            'label'       => 'SUPPRIMER ÉLÈVE',
            'full_keyword'=> 'MOT-CLÉ : SUPPRIMER ÉLÈVE',
            'description' => 'Retirer un élève du registre scolaire',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['eleve_query'],
            'optional'    => [],
            'needs_confirm'=> true,
        ],
        'CREER_ENSEIGNANT' => [
            'action'      => 'creer_enseignant',
            'label'       => 'CRÉER ENSEIGNANT',
            'full_keyword'=> 'MOT-CLÉ : CRÉER ENSEIGNANT',
            'description' => 'Créer le profil d\'un enseignant ou membre du personnel',
            'roles'       => ['super_admin', 'proviseur'],
            'required'    => ['nom', 'email'],
            'optional'    => ['role', 'matiere', 'classe'],
            'needs_confirm'=> false,
        ],
        'MODIFIER_ENSEIGNANT' => [
            'action'      => 'modifier_enseignant',
            'label'       => 'MODIFIER ENSEIGNANT',
            'full_keyword'=> 'MOT-CLÉ : MODIFIER ENSEIGNANT',
            'description' => 'Modifier le profil ou les coordonnées d\'un enseignant',
            'roles'       => ['super_admin', 'proviseur'],
            'required'    => ['prof_query'],
            'optional'    => ['nouveau_nom', 'nouvel_email', 'nouveau_role'],
            'needs_confirm'=> false,
        ],
        'SUPPRIMER_ENSEIGNANT' => [
            'action'      => 'supprimer_enseignant',
            'label'       => 'SUPPRIMER ENSEIGNANT',
            'full_keyword'=> 'MOT-CLÉ : SUPPRIMER ENSEIGNANT',
            'description' => 'Supprimer le compte d\'un enseignant',
            'roles'       => ['super_admin', 'proviseur'],
            'required'    => ['prof_query'],
            'optional'    => [],
            'needs_confirm'=> true,
        ],
        'ENREGISTRER_NOTE' => [
            'action'      => 'enregistrer_note',
            'label'       => 'ENREGISTRER NOTE',
            'full_keyword'=> 'MOT-CLÉ : ENREGISTRER NOTE',
            'description' => 'Saisir une note individuelle sur 20',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'],
            'required'    => ['eleve_query', 'note', 'matiere'],
            'optional'    => ['sequence', 'nom_classe'],
            'needs_confirm'=> false,
        ],
        'ENREGISTRER_NOTES_MASSE' => [
            'action'      => 'enregistrer_notes_masse',
            'label'       => 'ENREGISTRER NOTES MASSE',
            'full_keyword'=> 'MOT-CLÉ : ENREGISTRER NOTES MASSE',
            'description' => 'Saisir plusieurs notes pour une classe et matière',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'],
            'required'    => ['paires_notes'],
            'optional'    => ['nom_classe', 'matiere', 'sequence'],
            'needs_confirm'=> false,
        ],
        'SAISIR_NOTES' => [
            'action'      => 'enregistrer_notes_masse',
            'label'       => 'SAISIR NOTES',
            'full_keyword'=> 'MOT-CLÉ : SAISIR NOTES',
            'description' => 'Saisie rapide ou dictée de notes pour plusieurs élèves',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'],
            'required'    => ['paires_notes'],
            'optional'    => ['nom_classe', 'matiere', 'sequence'],
            'needs_confirm'=> false,
        ],
        'SAISIR_NOTE' => [
            'action'      => 'enregistrer_note',
            'label'       => 'SAISIR NOTE',
            'full_keyword'=> 'MOT-CLÉ : SAISIR NOTE',
            'description' => 'Saisir une note individuelle sur 20',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant'],
            'required'    => ['eleve_query', 'note', 'matiere'],
            'optional'    => ['sequence', 'nom_classe'],
            'needs_confirm'=> false,
        ],
        'CREER_MATIERE' => [
            'action'      => 'creer_matiere',
            'label'       => 'CRÉER MATIÈRE',
            'full_keyword'=> 'MOT-CLÉ : CRÉER MATIÈRE',
            'description' => 'Ajouter une matière au programme',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['nom'],
            'optional'    => ['coef', 'groupe'],
            'needs_confirm'=> false,
        ],
        'MODIFIER_MATIERE' => [
            'action'      => 'modifier_matiere',
            'label'       => 'MODIFIER MATIÈRE',
            'full_keyword'=> 'MOT-CLÉ : MODIFIER MATIÈRE',
            'description' => 'Modifier le coefficient ou nom d\'une matière',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['matiere_query'],
            'optional'    => ['nouveau_nom', 'nouveau_coef', 'nouveau_groupe'],
            'needs_confirm'=> false,
        ],
        'SUPPRIMER_MATIERE' => [
            'action'      => 'supprimer_matiere',
            'label'       => 'SUPPRIMER MATIÈRE',
            'full_keyword'=> 'MOT-CLÉ : SUPPRIMER MATIÈRE',
            'description' => 'Supprimer une matière',
            'roles'       => ['super_admin', 'proviseur'],
            'required'    => ['matiere_query'],
            'optional'    => [],
            'needs_confirm'=> true,
        ],
        'AFFECTER_ENSEIGNANT' => [
            'action'      => 'affecter_enseignant',
            'label'       => 'AFFECTER ENSEIGNANT',
            'full_keyword'=> 'MOT-CLÉ : AFFECTER ENSEIGNANT',
            'description' => 'Assigner un enseignant à une matière et classe',
            'roles'       => ['super_admin', 'proviseur'],
            'required'    => ['prof_query', 'matiere'],
            'optional'    => ['nom_classe'],
            'needs_confirm'=> false,
        ],
        'NOMMER_PROF_PRINCIPAL' => [
            'action'      => 'nommer_prof_principal',
            'label'       => 'NOMMER PROF PRINCIPAL',
            'full_keyword'=> 'MOT-CLÉ : NOMMER PROF PRINCIPAL',
            'description' => 'Désigner le professeur principal d\'une classe',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['prof_query', 'nom_classe'],
            'optional'    => [],
            'needs_confirm'=> false,
        ],
        'ENREGISTRER_DISCIPLINE' => [
            'action'      => 'enregistrer_discipline',
            'label'       => 'ENREGISTRER DISCIPLINE',
            'full_keyword'=> 'MOT-CLÉ : ENREGISTRER DISCIPLINE',
            'description' => 'Signaler une absence, retard ou sanction',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'surveillant'],
            'required'    => ['eleve_query', 'type'],
            'optional'    => ['valeur', 'motif', 'sequence'],
            'needs_confirm'=> false,
        ],
        'DEVERROUILLER_SAISIE' => [
            'action'      => 'deverrouiller_saisie',
            'label'       => 'DÉVERROUILLER SAISIE',
            'full_keyword'=> 'MOT-CLÉ : DÉVERROUILLER SAISIE',
            'description' => 'Ouvrir la saisie des notes pour une séquence/classe',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['sequence'],
            'optional'    => ['nom_classe'],
            'needs_confirm'=> false,
        ],
        'VERROUILLER_SAISIE' => [
            'action'      => 'verrouiller_saisie',
            'label'       => 'VERROUILLER SAISIE',
            'full_keyword'=> 'MOT-CLÉ : VERROUILLER SAISIE',
            'description' => 'Fermer la saisie des notes pour une séquence/classe',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['sequence'],
            'optional'    => ['nom_classe'],
            'needs_confirm'=> false,
        ],
        'GENERER_PV' => [
            'action'      => 'generer_pv',
            'label'       => 'GÉNÉRER PV',
            'full_keyword'=> 'MOT-CLÉ : GÉNÉRER PV',
            'description' => 'Générer le procès-verbal de délibération',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur'],
            'required'    => ['nom_classe'],
            'optional'    => ['sequence', 'trimestre'],
            'needs_confirm'=> false,
        ],
        'CONFIRMER' => [
            'action'      => 'confirmer',
            'label'       => 'CONFIRMER',
            'full_keyword'=> 'MOT-CLÉ : CONFIRMER',
            'description' => 'Valider une opération sensible en attente de confirmation',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant', 'surveillant'],
            'required'    => [],
            'optional'    => [],
            'needs_confirm'=> false,
        ],
        'ANNULER' => [
            'action'      => 'annuler',
            'label'       => 'ANNULER',
            'full_keyword'=> 'MOT-CLÉ : ANNULER',
            'description' => 'Annuler la commande ou confirmation en cours',
            'roles'       => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant', 'surveillant'],
            'required'    => [],
            'optional'    => [],
            'needs_confirm'=> false,
        ],
        'MODIFIER_MON_PROFIL' => [
            'action'       => 'modifier_mon_profil',
            'label'        => 'MODIFIER MON PROFIL',
            'full_keyword' => 'MOT-CLÉ : MODIFIER MON PROFIL',
            'description'  => 'Modifier ses propres informations de profil (sexe, téléphone, adresse)',
            'roles'        => ['super_admin', 'proviseur', 'vice_principal', 'censeur', 'enseignant', 'secretaire'],
            'required'     => [],
            'optional'     => ['sexe', 'telephone', 'adresse'],
            'needs_confirm'=> false,
        ],
    ];

    /**
     * Analyse le message et extrait le mot-clé obligatoire s'il est placé au début.
     * 
     * @return array{key: string, meta: array, payload: string}|null
     */
    public static function parseLeadingKeyword(string $message): ?array
    {
        $trimmed = trim($message);

        // Regex de préfixe tolérante sur les accents et la ponctuation :
        // "MOT-CLÉ :", "MOT-CLE :", "MOT CLE :", "MOT-CLÉ:", "COMMANDE :"
        $prefixPattern = '/^\s*(?:MOT[\s\-]CL[EÉ]|COMMANDE)\s*[:\-]\s*/iu';

        if (!preg_match($prefixPattern, $trimmed, $prefixMatch)) {
            return null;
        }

        $afterPrefix = trim(mb_substr($trimmed, mb_strlen($prefixMatch[0])));

        // Chercher parmi les commandes enregistrées
        foreach (self::COMMANDS as $cmdKey => $cmdMeta) {
            $label = $cmdMeta['label'];
            $labelNormalized = self::normalizeString($label);
            $afterNormalized = self::normalizeString($afterPrefix);

            if (str_starts_with($afterNormalized, $labelNormalized)) {
                // Extraire le reste du message (le payload naturel)
                // Trouver la longueur originale du label
                $len = mb_strlen($label);
                // Si suivi de ponctuation (. ou , ou :)
                $payload = trim(mb_substr($afterPrefix, $len));
                $payload = ltrim($payload, ".:,\t\n\r ");

                return [
                    'key'     => $cmdKey,
                    'meta'    => $cmdMeta,
                    'payload' => $payload,
                ];
            }
        }

        return null;
    }

    /**
     * Détecte si un mot-clé reconnu est présent mais placé au MILIEU de la phrase
     * (ce qui est expressément interdit selon la règle 3).
     */
    public static function detectKeywordInsideMessage(string $message): ?array
    {
        $trimmed = trim($message);
        // Si déjà au début, pas un mot-clé au milieu
        if (self::parseLeadingKeyword($trimmed) !== null) {
            return null;
        }

        // Chercher si le motif "MOT-CLÉ :" ou "MOT CLE :" apparaît plus loin dans le message
        if (preg_match('/.{3,}\b(?:MOT[\s\-]CL[EÉ]|COMMANDE)\s*[:\-]\s*([A-Za-zÀ-ÖØ-öø-ÿ\s]+)/iu', $trimmed, $m)) {
            $foundLabel = trim($m[1]);
            foreach (self::COMMANDS as $cmdKey => $cmdMeta) {
                if (stripos($cmdMeta['label'], $foundLabel) !== false || stripos($foundLabel, $cmdMeta['label']) !== false) {
                    return [
                        'key'     => $cmdKey,
                        'meta'    => $cmdMeta,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Détecte si le message ressemble à une tentative de mot-clé mal formé.
     */
    public static function detectMalformedKeyword(string $message): ?string
    {
        $trimmed = trim($message);
        if (preg_match('/^\s*(?:MOT[\s\-]CL[EÉ]|COMMANDE)\b/iu', $trimmed) && self::parseLeadingKeyword($trimmed) === null) {
            return "Le mot-clé que vous avez saisi n'est pas reconnu. Consultez la liste des commandes autorisées (ex: `MOT-CLÉ : CRÉER CLASSE`, `MOT-CLÉ : CRÉER ÉLÈVE`, `MOT-CLÉ : ENREGISTRER NOTE`).";
        }
        return null;
    }

    /**
     * Suggère le mot-clé approprié en fonction de l'intention détectée dans une question ou demande.
     */
    public static function suggestKeyword(string $message): ?array
    {
        $norm = self::normalizeString($message);

        if (str_contains($norm, 'classe')) {
            if (str_contains($norm, 'supprim')) return self::COMMANDS['SUPPRIMER_CLASSE'];
            if (str_contains($norm, 'modif'))   return self::COMMANDS['MODIFIER_CLASSE'];
            if (str_contains($norm, 'creer') || str_contains($norm, 'ajouter') || str_contains($norm, 'nouvelle')) return self::COMMANDS['CREER_CLASSE'];
        }

        if (str_contains($norm, 'eleve') || str_contains($norm, 'etudiant')) {
            if (str_contains($norm, 'supprim') || str_contains($norm, 'retir') || str_contains($norm, 'exclu')) return self::COMMANDS['SUPPRIMER_ELEVE'];
            if (str_contains($norm, 'modif') || str_contains($norm, 'chang')) return self::COMMANDS['MODIFIER_ELEVE'];
            if (str_contains($norm, 'creer') || str_contains($norm, 'inscri') || str_contains($norm, 'ajout')) return self::COMMANDS['CREER_ELEVE'];
        }

        if (str_contains($norm, 'enseignant') || str_contains($norm, 'prof') || str_contains($norm, 'personnel')) {
            if (str_contains($norm, 'supprim')) return self::COMMANDS['SUPPRIMER_ENSEIGNANT'];
            if (str_contains($norm, 'modif'))   return self::COMMANDS['MODIFIER_ENSEIGNANT'];
            if (str_contains($norm, 'creer') || str_contains($norm, 'ajout') || str_contains($norm, 'nouveau')) return self::COMMANDS['CREER_ENSEIGNANT'];
        }

        if (str_contains($norm, 'note')) {
            if (str_contains($norm, 'masse') || str_contains($norm, 'plusieurs') || str_contains($norm, 'dicter')) return self::COMMANDS['ENREGISTRER_NOTES_MASSE'];
            if (str_contains($norm, 'saisir') || str_contains($norm, 'enregistr') || str_contains($norm, 'mettre') || str_contains($norm, 'attribuer')) return self::COMMANDS['ENREGISTRER_NOTE'];
        }

        if (str_contains($norm, 'matiere')) {
            if (str_contains($norm, 'supprim')) return self::COMMANDS['SUPPRIMER_MATIERE'];
            if (str_contains($norm, 'modif'))   return self::COMMANDS['MODIFIER_MATIERE'];
            if (str_contains($norm, 'creer') || str_contains($norm, 'ajout')) return self::COMMANDS['CREER_MATIERE'];
        }

        if (str_contains($norm, 'discipline') || str_contains($norm, 'absence') || str_contains($norm, 'retard') || str_contains($norm, 'sanction')) {
            return self::COMMANDS['ENREGISTRER_DISCIPLINE'];
        }

        if (str_contains($norm, 'profil') || str_contains($norm, 'mon compte')) {
            if (str_contains($norm, 'modif') || str_contains($norm, 'chang') || str_contains($norm, 'mettre a jour') || str_contains($norm, 'maj')) {
                return self::COMMANDS['MODIFIER_MON_PROFIL'];
            }
        }

        if (str_contains($norm, 'verrouill') || str_contains($norm, 'bloc') || str_contains($norm, 'ferm')) {
            return self::COMMANDS['VERROUILLER_SAISIE'];
        }
        if (str_contains($norm, 'deverrouill') || str_contains($norm, 'ouv')) {
            return self::COMMANDS['DEVERROUILLER_SAISIE'];
        }

        return null;
    }

    /**
     * Normalise une chaîne pour comparaison insensible (supprime accents et espaces superflus).
     */
    public static function normalizeString(string $str): string
    {
        $str = mb_strtolower($str, 'UTF-8');
        $transliterator = \Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC');
        if ($transliterator) {
            $str = $transliterator->transliterate($str);
        } else {
            $str = str_replace(
                ['é', 'è', 'ê', 'ë', 'à', 'â', 'ä', 'î', 'ï', 'ô', 'ö', 'ù', 'û', 'ü', 'ç'],
                ['e', 'e', 'e', 'e', 'a', 'a', 'a', 'i', 'i', 'o', 'o', 'u', 'u', 'u', 'c'],
                $str
            );
        }
        return preg_replace('/\s+/', ' ', trim($str));
    }
}
