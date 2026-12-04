<?php

namespace App\Services;

class OfficialHeaderService
{
    private const REGION_MAP = [
        'ADAMAOUA'     => ['fr' => "DE L'ADAMAOUA", 'en' => 'ADAMAWA'],
        'ADAMAWA'      => ['fr' => "DE L'ADAMAOUA", 'en' => 'ADAMAWA'],
        'CENTRE'       => ['fr' => 'DU CENTRE', 'en' => 'CENTRE'],
        'EST'          => ['fr' => "DE L'EST", 'en' => 'EAST'],
        'EAST'         => ['fr' => "DE L'EST", 'en' => 'EAST'],
        'EXTREME-NORD' => ['fr' => "DE L'EXTRÊME-NORD", 'en' => 'FAR NORTH'],
        'EXTREME NORD' => ['fr' => "DE L'EXTRÊME-NORD", 'en' => 'FAR NORTH'],
        'FAR NORTH'    => ['fr' => "DE L'EXTRÊME-NORD", 'en' => 'FAR NORTH'],
        'LITTORAL'     => ['fr' => 'DU LITTORAL', 'en' => 'LITTORAL'],
        'NORD'         => ['fr' => 'DU NORD', 'en' => 'NORTH'],
        'NORTH'        => ['fr' => 'DU NORD', 'en' => 'NORTH'],
        'NORD-OUEST'   => ['fr' => 'DU NORD-OUEST', 'en' => 'NORTH-WEST'],
        'NORD OUEST'   => ['fr' => 'DU NORD-OUEST', 'en' => 'NORTH-WEST'],
        'NORTH-WEST'   => ['fr' => 'DU NORD-OUEST', 'en' => 'NORTH-WEST'],
        'NORTH WEST'   => ['fr' => 'DU NORD-OUEST', 'en' => 'NORTH-WEST'],
        'OUEST'        => ['fr' => "DE L'OUEST", 'en' => 'WEST'],
        'WEST'         => ['fr' => "DE L'OUEST", 'en' => 'WEST'],
        'SUD'          => ['fr' => 'DU SUD', 'en' => 'SOUTH'],
        'SOUTH'        => ['fr' => 'DU SUD', 'en' => 'SOUTH'],
        'SUD-OUEST'    => ['fr' => 'DU SUD-OUEST', 'en' => 'SOUTH-WEST'],
        'SUD OUEST'    => ['fr' => 'DU SUD-OUEST', 'en' => 'SOUTH-WEST'],
        'SOUTH-WEST'   => ['fr' => 'DU SUD-OUEST', 'en' => 'SOUTH-WEST'],
        'SOUTH WEST'   => ['fr' => 'DU SUD-OUEST', 'en' => 'SOUTH-WEST'],
    ];

    private const FEMININE_DEPARTMENTS = [
        'VINA', 'MIFI', 'MEZAM', 'BENOUE', 'BÉNOUÉ', 'MVILA', 'LEKIE', 'LÉKIÉ',
        'KADEY', 'MENOUA', 'SANAGA-MARITIME', 'HAUTE-SANAGA', 'BOUMBA-ET-NGOKO',
        'VALLEE-DU-NTEM', 'VALLÉE-DU-NTEM', 'MEFOU-ET-AFAMBA', 'MEFOU-ET-AKONO',
        'MOMO', 'MANYU', 'MEME', 'BUI', 'NDIAN', 'KOUPE-MANENGOUBA', 'LEBIALEM',
    ];

    private const CITY_DEFAULTS = [
        'ngaound'  => ['region' => 'ADAMAOUA', 'dept' => 'VINA'],
        'yaound'   => ['region' => 'CENTRE', 'dept' => 'MFOUNDI'],
        'douala'   => ['region' => 'LITTORAL', 'dept' => 'WOURI'],
        'bafoussam'=> ['region' => 'OUEST', 'dept' => 'MIFI'],
        'bamenda'  => ['region' => 'NORD-OUEST', 'dept' => 'MEZAM'],
        'buea'     => ['region' => 'SUD-OUEST', 'dept' => 'FAKO'],
        'limbe'    => ['region' => 'SUD-OUEST', 'dept' => 'FAKO'],
        'garoua'   => ['region' => 'NORD', 'dept' => 'BÉNOUÉ'],
        'maroua'   => ['region' => 'EXTRÊME-NORD', 'dept' => 'DIAMARÉ'],
        'bertoua'  => ['region' => 'EST', 'dept' => 'LOM-ET-DJÉREM'],
        'ebolowa'  => ['region' => 'SUD', 'dept' => 'MVILA'],
        'kribi'    => ['region' => 'SUD', 'dept' => 'OCÉAN'],
    ];

    /**
     * Prépare toutes les variables formatées pour l'en-tête officiel bilingue (MINESEC ou MINEDUB).
     */
    public static function build(mixed $school, ?string $academicYearOverride = null, ?string $cycle = null): array
    {
        $schoolName = self::getField($school, 'name') ?: 'ÉTABLISSEMENT SCOLAIRE';
        $schoolName = preg_replace('/\bSCOLQIRE\b/iu', 'SCOLAIRE', (string) $schoolName) ?? $schoolName;
        $schoolNameEn = self::getField($school, 'name_en');
        $schoolCity = trim((string) (self::getField($school, 'city') ?? ''));
        $rawRegion = trim((string) (self::getField($school, 'region') ?? ''));
        $rawDept = trim((string) (self::getField($school, 'departement') ?? ''));
        $contacts = trim((string) (self::getField($school, 'contacts') ?? ''));
        $code = trim((string) (self::getField($school, 'code') ?? ''));
        $rawLogo = self::getField($school, 'logo_path');
        $academicYear = trim((string) ($academicYearOverride ?: (self::getField($school, 'academic_year') ?: (date('Y') . '-' . (date('Y') + 1)))));

        // Complément automatique pour Complexe Scolaire Bilingue Eric et Nathan si champs vides en base
        if (str_contains(mb_strtoupper($schoolName, 'UTF-8'), 'ERIC ET NATHAN')) {
            if ($rawRegion === '') {
                $rawRegion = 'ADAMAOUA';
            }
            if ($rawDept === '') {
                $rawDept = 'VINA';
            }
            if ($schoolCity === '') {
                $schoolCity = 'Ngaoundéré';
            }
            if ($code === '') {
                $code = '2JJ2GBSD114073124';
            }
            if ($contacts === '') {
                $contacts = '690383200 / 676267819';
            }
        }

        // Fallback ville si région ou département non renseignés
        if ($rawRegion === '' || $rawDept === '') {
            $cityLower = mb_strtolower($schoolCity, 'UTF-8');
            foreach (self::CITY_DEFAULTS as $needle => $defaults) {
                if ($cityLower !== '' && str_contains($cityLower, $needle)) {
                    if ($rawRegion === '') {
                        $rawRegion = $defaults['region'];
                    }
                    if ($rawDept === '') {
                        $rawDept = $defaults['dept'];
                    }
                    break;
                }
            }
        }

        [$regionFr, $regionEn] = self::formatRegion($rawRegion);
        [$deptFr, $deptEn] = self::formatDepartment($rawDept, $schoolCity);

        $schoolNameFr = mb_strtoupper(trim($schoolName), 'UTF-8');
        $schoolNameEnFinal = $schoolNameEn
            ? mb_strtoupper(trim($schoolNameEn), 'UTF-8')
            : self::translateSchoolNameToEn($schoolName);

        $resolvedCycle = $cycle ?: EducationCycleService::detectCycle(null, $school);
        $ministry = EducationCycleService::getMinistryLabels($resolvedCycle);

        return [
            'cycle'              => $resolvedCycle,
            'ministry_fr'        => $ministry['ministry_fr'],
            'ministry_en'        => $ministry['ministry_en'],
            'regional_prefix_fr' => $ministry['regional_prefix_fr'],
            'regional_prefix_en' => $ministry['regional_prefix_en'],
            'school_name_fr'     => $schoolNameFr,
            'school_name_en' => $schoolNameEnFinal,
            'city'           => $schoolCity,
            'region_fr'      => $regionFr,
            'region_en'      => $regionEn,
            'dept_fr'        => $deptFr,
            'dept_en'        => $deptEn,
            'contacts'       => $contacts,
            'code'           => $code,
            'academic_year'  => $academicYear,
            'logo_src'       => self::resolveImageSrc($rawLogo),
        ];
    }

    /**
     * Résout un chemin d'image local en Data URI Base64 (compatible DomPDF) ou conserve les URLs http(s).
     */
    public static function resolveImageSrc(?string $rawPath): ?string
    {
        if (empty($rawPath)) {
            return null;
        }

        $trimmed = trim($rawPath);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, 'data:')) {
            return $trimmed;
        }

        $cleanPath = ltrim(preg_replace('#^storage/#', '', $trimmed), '/');
        $candidates = [
            storage_path('app/public/' . $cleanPath),
            public_path('storage/' . $cleanPath),
            public_path($cleanPath),
        ];

        foreach ($candidates as $filePath) {
            if (file_exists($filePath) && is_file($filePath)) {
                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg'        => 'image/svg+xml',
                    'jpg', 'jpeg'=> 'image/jpeg',
                    default      => 'image/' . ($ext ?: 'png'),
                };
                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($filePath));
            }
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Traduit intelligemment les intitulés d'établissements camerounais vers l'anglais.
     */
    public static function translateSchoolNameToEn(string $name): string
    {
        $upper = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $name)), 'UTF-8');

        $patterns = [
            '/^COMPLEXE SCOLAIRE BILINGUE\s+(.+)$/u'   => fn($rest) => self::replaceFrenchJoiners($rest) . ' BILINGUAL SCHOOL COMPLEX',
            '/^COMPLEXE SCOLAIRE\s+(.+)$/u'            => fn($rest) => self::replaceFrenchJoiners($rest) . ' SCHOOL COMPLEX',
            '/^GROUPE SCOLAIRE BILINGUE\s+(.+)$/u'     => fn($rest) => self::replaceFrenchJoiners($rest) . ' BILINGUAL SCHOOL GROUP',
            '/^GROUPE SCOLAIRE\s+(.+)$/u'              => fn($rest) => self::replaceFrenchJoiners($rest) . ' SCHOOL GROUP',
            '/^COLL[ÈE]GE BILINGUE\s+(.+)$/u'          => fn($rest) => self::replaceFrenchJoiners($rest) . ' BILINGUAL COLLEGE',
            '/^COLL[ÈE]GE PRIV[ÉE] LA[ÏI]C\s+(.+)$/u'  => fn($rest) => self::replaceFrenchJoiners($rest) . ' PRIVATE SECULAR COLLEGE',
            '/^COLL[ÈE]GE\s+(.+)$/u'                   => fn($rest) => self::replaceFrenchJoiners($rest) . ' COLLEGE',
            '/^LYC[ÉE]E BILINGUE\s+(?:DE L\'|DE LA |DES |DU |DE |D\')?(.+)$/u' => fn($rest) => 'GOVERNMENT BILINGUAL HIGH SCHOOL ' . self::replaceFrenchJoiners($rest),
            '/^LYC[ÉE]E TECHNIQUE\s+(?:DE L\'|DE LA |DES |DU |DE |D\')?(.+)$/u'=> fn($rest) => 'GOVERNMENT TECHNICAL HIGH SCHOOL ' . self::replaceFrenchJoiners($rest),
            '/^LYC[ÉE]E\s+(?:DE L\'|DE LA |DES |DU |DE |D\')?(.+)$/u'          => fn($rest) => 'GOVERNMENT HIGH SCHOOL ' . self::replaceFrenchJoiners($rest),
            '/^INSTITUT POLYVALENT BILINGUE\s+(.+)$/u' => fn($rest) => self::replaceFrenchJoiners($rest) . ' BILINGUAL POLYVALENT INSTITUTE',
            '/^INSTITUT BILINGUE\s+(.+)$/u'            => fn($rest) => self::replaceFrenchJoiners($rest) . ' BILINGUAL INSTITUTE',
            '/^INSTITUT\s+(.+)$/u'                     => fn($rest) => self::replaceFrenchJoiners($rest) . ' INSTITUTE',
            '/^[ÉE]COLE PRIMAIRE BILINGUE\s+(.+)$/u'   => fn($rest) => self::replaceFrenchJoiners($rest) . ' BILINGUAL PRIMARY SCHOOL',
        ];

        foreach ($patterns as $regex => $formatter) {
            if (preg_match($regex, $upper, $matches)) {
                return $formatter(trim($matches[1]));
            }
        }

        return $upper;
    }

    private static function replaceFrenchJoiners(string $text): string
    {
        return preg_replace('/\bET\b/u', 'AND', $text) ?? $text;
    }

    /**
     * Formate la délégation régionale en français et en anglais.
     */
    private static function formatRegion(string $rawRegion): array
    {
        if ($rawRegion === '') {
            return ['', ''];
        }

        $upper = mb_strtoupper(trim($rawRegion), 'UTF-8');
        $clean = preg_replace('/^(D[ÉE]L[ÉE]GATION R[ÉE]GIONALE(?:\s+DES\s+ENSEIGNEMENTS\s+SECONDAIRES)?|REGIONAL DELEGATION(?:\s+OF\s+SECONDARY\s+EDUCATION)?|R[ÉE]GION)\s+/u', '', $upper);
        $cleanCore = preg_replace('/^(?:DE\s+L\'|DE\s+LA\s+|DES\s+|DU\s+|DE\s+|D\'|FOR\s+THE\s+|FOR\s+|OF\s+)/u', '', trim((string) $clean));
        $lookupKey = str_replace(['Ê', 'É', 'È'], 'E', trim((string) $cleanCore));

        if (isset(self::REGION_MAP[$lookupKey])) {
            return [self::REGION_MAP[$lookupKey]['fr'], self::REGION_MAP[$lookupKey]['en']];
        }

        $fr = self::applyFrenchPreposition($cleanCore, trim((string) $clean));
        return [$fr, $cleanCore];
    }

    /**
     * Formate la délégation départementale en français et en anglais.
     */
    private static function formatDepartment(string $rawDept, string $schoolCity): array
    {
        if ($rawDept === '') {
            if ($schoolCity !== '') {
                $cityUp = mb_strtoupper(trim($schoolCity), 'UTF-8');
                return ['(' . $cityUp . ')', '(' . $cityUp . ')'];
            }
            return ['', ''];
        }

        $upper = mb_strtoupper(trim($rawDept), 'UTF-8');
        $clean = preg_replace('/^(D[ÉE]L[ÉE]GATION D[ÉE]PARTEMENTALE|DIVISIONAL DELEGATION|D[ÉE]PARTEMENT|DIVISION)\s+/u', '', $upper);
        $cleanCore = trim((string) preg_replace('/^(?:DE\s+L\'|DE\s+LA\s+|DES\s+|DU\s+|DE\s+|D\'|FOR\s+|OF\s+)/u', '', trim((string) $clean)));

        $fr = self::applyFrenchPreposition($cleanCore, trim((string) $clean));
        return [$fr, $cleanCore];
    }

    private static function applyFrenchPreposition(string $core, string $withoutHeading): string
    {
        if (preg_match('/^(?:DE\s+L\'|DE\s+LA\s+|DES\s+|DU\s+|DE\s+|D\')/u', $withoutHeading)) {
            return $withoutHeading;
        }

        $firstChar = mb_substr($core, 0, 1, 'UTF-8');
        if (in_array($firstChar, ['A', 'E', 'É', 'È', 'Ê', 'I', 'O', 'U', 'Y', 'H'], true)) {
            return "DE L'" . $core;
        }

        $asciiCore = str_replace(['É', 'È', 'Ê'], 'E', $core);
        if (in_array($core, self::FEMININE_DEPARTMENTS, true) || in_array($asciiCore, self::FEMININE_DEPARTMENTS, true)) {
            return 'DE LA ' . $core;
        }

        return 'DU ' . $core;
    }

    private static function getField(mixed $source, string $key): mixed
    {
        if (is_array($source)) {
            return $source[$key] ?? null;
        }
        if (is_object($source)) {
            return $source->{$key} ?? null;
        }
        return null;
    }
}
