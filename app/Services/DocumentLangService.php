<?php

namespace App\Services;

/**
 * DocumentLangService
 *
 * Centralise la détection de la section Anglophone vs Francophone
 * et les traductions officielles pour les bulletins, PV, tableaux d'honneur,
 * cartes scolaires et listes nominatives.
 */
class DocumentLangService
{
    public static function isEnglish(?string $section = null, mixed $classe = null, mixed $student = null, mixed $school = null): bool
    {
        $candidates = [];

        if (!empty($section)) {
            $candidates[] = $section;
        }
        if (is_object($classe)) {
            $candidates[] = $classe->section ?? null;
            $candidates[] = $classe->nom ?? null;
        } elseif (is_array($classe)) {
            $candidates[] = $classe['section'] ?? null;
            $candidates[] = $classe['nom'] ?? null;
        }
        if (is_object($student)) {
            $candidates[] = $student->section ?? null;
        } elseif (is_array($student)) {
            $candidates[] = $student['section'] ?? null;
        }

        foreach ($candidates as $val) {
            $low = mb_strtolower(trim((string) $val), 'UTF-8');
            if ($low === '') {
                continue;
            }
            if ($low === 'anglophone' || str_contains($low, 'anglophone') || str_contains($low, 'english')) {
                return true;
            }
            if (preg_match('/\b(form\s*[1-5]|lower\s*sixth|upper\s*sixth|class\s*[1-6]|nursery\s*[1-2])\b/u', $low)) {
                return true;
            }
        }

        if (is_object($school)) {
            $cfg = $school->sections_config ?? null;
            if (is_array($cfg) && ($cfg['section'] ?? null) === 'anglophone') {
                return true;
            }
        } elseif (is_array($school) && ($school['sections_config']['section'] ?? null) === 'anglophone') {
            return true;
        }

        return false;
    }

    public static function translateAppreciation(?string $text, bool $isEn): string
    {
        if (!$isEn || empty($text)) {
            return (string) ($text ?? '—');
        }

        $map = [
            'expert'                 => 'Expert',
            'acquis'                 => 'Acquired',
            "en cours d'acquisition" => 'In Progress',
            'en cours'               => 'In Progress',
            'non acquis'             => 'Not Acquired',
            'très bien'              => 'Very Good',
            'tres bien'              => 'Very Good',
            'bien'                   => 'Good',
            'assez bien'             => 'Fairly Good',
            'passable'               => 'Average',
            'insuffisant'            => 'Below Average',
            'médiocre'               => 'Weak',
            'mediocre'               => 'Weak',
            'faible'                 => 'Weak',
            'excellent'              => 'Excellent',
        ];

        $key = mb_strtolower(trim($text), 'UTF-8');
        return $map[$key] ?? $text;
    }

    public static function translateConduct(?string $conduite, bool $isEn): string
    {
        if (!$isEn) {
            return (string) ($conduite ?: 'Bonne');
        }
        $map = [
            'bonne'        => 'Good',
            'très bonne'   => 'Very Good',
            'tres bonne'   => 'Very Good',
            'passable'     => 'Fair',
            'moyenne'      => 'Average',
            'à surveiller' => 'Needs Attention',
            'mauvaise'     => 'Poor',
        ];
        $key = mb_strtolower(trim((string) $conduite), 'UTF-8');
        return $map[$key] ?? ($conduite ?: 'Good');
    }

    public static function translateHeadTitle(?string $title, bool $isEn): string
    {
        if (!$isEn) {
            return \App\Models\School::formatHeadTitle($title);
        }
        $low = mb_strtolower(trim((string) $title), 'UTF-8');
        if (str_contains($low, 'direct')) {
            return 'The Head Teacher';
        }
        return 'The Principal';
    }

    public static function formatRank(?int $rang, bool $isEn): string
    {
        if (!$rang) {
            return '—';
        }
        if (!$isEn) {
            return $rang . ($rang === 1 ? 'er' : 'e');
        }
        if ($rang % 100 >= 11 && $rang % 100 <= 13) {
            return $rang . 'th';
        }
        return $rang . match ($rang % 10) {
            1       => 'st',
            2       => 'nd',
            3       => 'rd',
            default => 'th',
        };
    }
}
