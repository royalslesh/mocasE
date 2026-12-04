<?php

namespace App\Services;

use App\Models\School;

/**
 * EducationCycleService
 *
 * Fondation réutilisable pour les cycles Maternelle, Primaire (MINEDUB)
 * et Secondaire (MINESEC) sans dupliquer les modules existants.
 */
class EducationCycleService
{
    public const CYCLE_MATERNELLE = 'maternelle';
    public const CYCLE_PRIMAIRE   = 'primaire';
    public const CYCLE_SECONDAIRE = 'secondaire';

    /**
     * Retourne les définitions officielles des cycles camerounais.
     */
    public static function getCycleDefinitions(): array
    {
        return [
            self::CYCLE_MATERNELLE => [
                'code'           => self::CYCLE_MATERNELLE,
                'label_fr'       => 'Enseignement Maternel',
                'label_en'       => 'Nursery Education',
                'ministry'       => 'MINEDUB',
                'grading_mode'   => 'skills', // A / ECA / NA
                'term_label_fr'  => "Unité d'Apprentissage",
                'term_label_en'  => 'Learning Unit',
                'default_head'   => 'Directeur',
            ],
            self::CYCLE_PRIMAIRE => [
                'code'           => self::CYCLE_PRIMAIRE,
                'label_fr'       => 'Enseignement Primaire',
                'label_en'       => 'Primary Education',
                'ministry'       => 'MINEDUB',
                'grading_mode'   => 'numeric_and_skills', // Notes /20 + Appréciations
                'term_label_fr'  => "Unité d'Apprentissage",
                'term_label_en'  => 'Assessment',
                'default_head'   => 'Directeur',
            ],
            self::CYCLE_SECONDAIRE => [
                'code'           => self::CYCLE_SECONDAIRE,
                'label_fr'       => 'Enseignement Secondaire',
                'label_en'       => 'Secondary Education',
                'ministry'       => 'MINESEC',
                'grading_mode'   => 'numeric', // Notes /20
                'term_label_fr'  => 'Séquence',
                'term_label_en'  => 'Sequence',
                'default_head'   => 'Proviseur',
            ],
        ];
    }

    /**
     * Niveaux officiels par cycle et sous-système (francophone / anglophone).
     * Réutilise directement la table `levels` existante.
     */
    public static function getPresetLevels(string $cycle, string $section = 'francophone'): array
    {
        $sec = strtolower(trim($section)) === 'anglophone' ? 'anglophone' : 'francophone';

        if ($cycle === self::CYCLE_MATERNELLE) {
            return $sec === 'anglophone'
                ? [
                    ['name' => 'Nursery 1', 'section' => 'anglophone', 'order' => 1],
                    ['name' => 'Nursery 2', 'section' => 'anglophone', 'order' => 2],
                ]
                : [
                    ['name' => 'Petite Section', 'section' => 'francophone', 'order' => 1],
                    ['name' => 'Moyenne Section', 'section' => 'francophone', 'order' => 2],
                    ['name' => 'Grande Section', 'section' => 'francophone', 'order' => 3],
                ];
        }

        if ($cycle === self::CYCLE_PRIMAIRE) {
            return $sec === 'anglophone'
                ? [
                    ['name' => 'Class 1', 'section' => 'anglophone', 'order' => 1],
                    ['name' => 'Class 2', 'section' => 'anglophone', 'order' => 2],
                    ['name' => 'Class 3', 'section' => 'anglophone', 'order' => 3],
                    ['name' => 'Class 4', 'section' => 'anglophone', 'order' => 4],
                    ['name' => 'Class 5', 'section' => 'anglophone', 'order' => 5],
                    ['name' => 'Class 6', 'section' => 'anglophone', 'order' => 6],
                ]
                : [
                    ['name' => 'SIL', 'section' => 'francophone', 'order' => 1],
                    ['name' => 'CP',  'section' => 'francophone', 'order' => 2],
                    ['name' => 'CE1', 'section' => 'francophone', 'order' => 3],
                    ['name' => 'CE2', 'section' => 'francophone', 'order' => 4],
                    ['name' => 'CM1', 'section' => 'francophone', 'order' => 5],
                    ['name' => 'CM2', 'section' => 'francophone', 'order' => 6],
                ];
        }

        return $sec === 'anglophone'
            ? [
                ['name' => 'Form 1', 'section' => 'anglophone', 'order' => 1],
                ['name' => 'Form 2', 'section' => 'anglophone', 'order' => 2],
                ['name' => 'Form 3', 'section' => 'anglophone', 'order' => 3],
                ['name' => 'Form 4', 'section' => 'anglophone', 'order' => 4],
                ['name' => 'Form 5', 'section' => 'anglophone', 'order' => 5],
                ['name' => 'Lower Sixth', 'section' => 'anglophone', 'order' => 6],
                ['name' => 'Upper Sixth', 'section' => 'anglophone', 'order' => 7],
            ]
            : [
                ['name' => '6ème', 'section' => 'francophone', 'order' => 1],
                ['name' => '5ème', 'section' => 'francophone', 'order' => 2],
                ['name' => '4ème', 'section' => 'francophone', 'order' => 3],
                ['name' => '3ème', 'section' => 'francophone', 'order' => 4],
                ['name' => '2nde', 'section' => 'francophone', 'order' => 5],
                ['name' => '1ère', 'section' => 'francophone', 'order' => 6],
                ['name' => 'Tle',  'section' => 'francophone', 'order' => 7],
            ];
    }

    /**
     * Détecte le cycle à partir du nom d'une classe/niveau ou de l'établissement.
     */
    public static function detectCycle(?string $levelOrClassName = null, mixed $school = null): string
    {
        $txt = mb_strtolower(trim((string) $levelOrClassName), 'UTF-8');

        if ($txt !== '') {
            if (preg_match('/\b(maternelle|petite\s+section|moyenne\s+section|grande\s+section|nursery)\b/u', $txt)) {
                return self::CYCLE_MATERNELLE;
            }
            if (preg_match('/\b(sil|cp|ce1|ce2|cm1|cm2|class\s*[1-6]|primaire|primary)\b/u', $txt)) {
                return self::CYCLE_PRIMAIRE;
            }
        }

        $schoolName = '';
        $configCycle = null;
        if (is_object($school)) {
            $schoolName = (string) ($school->name ?? '');
            $cfg = $school->sections_config ?? null;
            if (is_array($cfg) && !empty($cfg['cycle'])) {
                $configCycle = $cfg['cycle'];
            }
        } elseif (is_array($school)) {
            $schoolName = (string) ($school['name'] ?? '');
            if (!empty($school['sections_config']['cycle'])) {
                $configCycle = $school['sections_config']['cycle'];
            }
        }
        if (in_array($configCycle, [self::CYCLE_MATERNELLE, self::CYCLE_PRIMAIRE, self::CYCLE_SECONDAIRE], true)) {
            return $configCycle;
        }
        $sn = mb_strtolower($schoolName, 'UTF-8');
        if (str_contains($sn, 'maternelle') || str_contains($sn, 'nursery')) {
            return self::CYCLE_MATERNELLE;
        }
        if (str_contains($sn, 'primaire') || str_contains($sn, 'primary')) {
            return self::CYCLE_PRIMAIRE;
        }

        return self::CYCLE_SECONDAIRE;
    }

    /**
     * Libellés ministériels officiels bilingues (MINEDUB pour Maternelle/Primaire, MINESEC pour Secondaire).
     */
    public static function getMinistryLabels(string $cycle): array
    {
        if (in_array($cycle, [self::CYCLE_MATERNELLE, self::CYCLE_PRIMAIRE], true)) {
            return [
                'ministry_fr'          => "MINISTÈRE DE L'ÉDUCATION DE BASE",
                'ministry_en'          => 'MINISTRY OF BASIC EDUCATION',
                'regional_prefix_fr'   => "DÉLÉGATION RÉGIONALE DE L'ÉDUCATION DE BASE",
                'regional_prefix_en'   => 'REGIONAL DELEGATION OF BASIC EDUCATION OF',
                'divisional_prefix_fr' => 'DÉLÉGATION DÉPARTEMENTALE',
                'divisional_prefix_en' => 'DIVISIONAL DELEGATION OF',
            ];
        }

        return [
            'ministry_fr'          => 'MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES',
            'ministry_en'          => 'MINISTRY OF SECONDARY EDUCATION',
            'regional_prefix_fr'   => 'DÉLÉGATION RÉGIONALE DES ENSEIGNEMENTS SECONDAIRES',
            'regional_prefix_en'   => 'REGIONAL DELEGATION OF SECONDARY EDUCATION OF',
            'divisional_prefix_fr' => 'DÉLÉGATION DÉPARTEMENTALE',
            'divisional_prefix_en' => 'DIVISIONAL DELEGATION OF',
        ];
    }

    /**
     * Convertit une note numérique (/20) en niveau de compétence Maternelle/Primaire APC.
     */
    public static function formatSkillEvaluation(?float $score): array
    {
        if ($score === null) {
            return ['code' => '—', 'label_fr' => 'Non évalué', 'label_en' => 'Not assessed', 'color' => '#64748b'];
        }
        if ($score >= 14.0) {
            return ['code' => 'A', 'label_fr' => 'Acquis', 'label_en' => 'Acquired', 'color' => '#047857'];
        }
        if ($score >= 10.0) {
            return ['code' => 'ECA', 'label_fr' => "En Cours d'Acquisition", 'label_en' => 'In Progress', 'color' => '#d97706'];
        }
        return ['code' => 'NA', 'label_fr' => 'Non Acquis', 'label_en' => 'Not Acquired', 'color' => '#b91c1c'];
    }
}
