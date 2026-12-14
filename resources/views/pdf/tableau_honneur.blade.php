<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
@php
    $hdr = \App\Services\OfficialHeaderService::build($school ?? null);
    $headTitle = \App\Models\School::formatHeadTitle(is_object($school ?? null) ? ($school->head_title ?? null) : ($school['head_title'] ?? null));
    $items = collect($honorees ?? (isset($single) ? [$single] : []));

    $themeKey = strtolower(trim((string) (is_object($school ?? null) ? ($school->theme_color ?? 'emerald') : ($school['theme_color'] ?? 'emerald'))));
    $accentHex = match ($themeKey) {
        'blue'   => '#60a5fa',
        'indigo' => '#818cf8',
        'purple' => '#c084fc',
        'rose'   => '#fb7185',
        'orange' => '#fb923c',
        'amber'  => '#fbbf24',
        'cyan'   => '#22d3ee',
        'slate'  => '#94a3b8',
        'teal'   => '#2dd4bf',
        default  => '#34d399',
    };

    $bg1 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_1_crown.jpg');
    $bg2 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_2_blue.jpg');
    $bg3 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_3_geo.jpg');
    $bg4 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_4_spheres.jpg');
    $swirlImg = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/rank_swirl.jpg');
@endphp
<title>Tableau d'Honneur — {{ $hdr['school_name_fr'] }}</title>
<style>
    @page {
        size: A4 landscape;
        margin: 0;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }
    body {
        background-color: #090d16;
        color: #f8fafc;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .no-print-bar {
        background: #0f172a;
        color: #ffffff;
        padding: 10px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .print-btn {
        background: #e5be53;
        color: #090d16;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 800;
        font-size: 11px;
        text-transform: uppercase;
        cursor: pointer;
    }

    .page-certificate {
        width: 297mm;
        height: 209mm;
        position: relative;
        overflow: hidden;
        background-color: #090d16;
        page-break-after: always;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    /* Image de fond pleine page avec filtre de lisibilité élégant */
    .bg-photo {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.30;
        z-index: 0;
    }
    .bg-veil {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(8, 12, 22, 0.45);
        z-index: 1;
    }

    .content-layer {
        position: relative;
        z-index: 2;
        padding: 9mm 14mm 8mm 14mm;
    }

    /* En-tête bilingue officiel sans bordure */
    .hdr-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .hdr-side {
        width: 39%;
        text-align: center;
        vertical-align: top;
        font-size: 5.5pt;
        line-height: 1.28;
        color: #cbd5e1;
    }
    .hdr-side strong {
        color: #ffffff;
        font-size: 6pt;
        letter-spacing: 0.3px;
    }
    .hdr-center {
        width: 22%;
        text-align: center;
        vertical-align: top;
        padding: 0 3mm;
    }
    .logo-wrap {
        text-align: center;
        margin-bottom: 1.5mm;
    }
    .logo-wrap img {
        max-height: 18mm;
        max-width: 26mm;
        width: auto;
        height: auto;
        object-fit: contain;
        display: block;
        margin: 0 auto;
    }
    .school-center-label {
        font-size: 6.2pt;
        font-weight: 800;
        color: #f3d06b;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        line-height: 1.2;
    }

    /* Grand Titre Prestige */
    .title-block {
        text-align: center;
        margin-top: 5mm;
        margin-bottom: 3mm;
    }
    .main-title {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 28pt;
        font-weight: bold;
        letter-spacing: 4px;
        text-transform: uppercase;
        color: #f3d06b;
    }
    .sub-distinction {
        font-size: 9pt;
        font-weight: 700;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: {{ $accentHex }};
        margin-top: 1.2mm;
    }

    /* Zone Lauréat + Tourbillon Doré pour les 3 premiers */
    .hero-table {
        width: 84%;
        margin: 4mm auto 3mm auto;
        border-collapse: collapse;
    }
    .swirl-cell {
        width: 26mm;
        text-align: center;
        vertical-align: middle;
        padding-right: 4mm;
    }
    .swirl-badge {
        width: 23mm;
        height: 23mm;
        border-radius: 50%;
        position: relative;
        overflow: hidden;
        margin: 0 auto;
        background-color: #0b0e14;
    }
    .swirl-badge img {
        width: 23mm;
        height: 23mm;
        object-fit: cover;
        opacity: 0.85;
        display: block;
    }
    .swirl-rank-text {
        position: absolute;
        top: 0;
        left: 0;
        width: 23mm;
        height: 23mm;
        line-height: 23mm;
        text-align: center;
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 13pt;
        font-weight: bold;
        color: #ffffff;
    }
    .name-cell {
        text-align: center;
        vertical-align: middle;
    }
    .award-kicker {
        font-size: 7.5pt;
        letter-spacing: 2.5px;
        text-transform: uppercase;
        color: #94a3b8;
        margin-bottom: 1.5mm;
    }
    .student-name {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 24pt;
        font-weight: bold;
        font-style: italic;
        color: #ffffff;
        letter-spacing: 0.8px;
    }

    /* Citation officielle */
    .citation-text {
        width: 84%;
        margin: 3mm auto 5mm auto;
        text-align: center;
        font-size: 9.5pt;
        line-height: 1.55;
        color: #e2e8f0;
    }
    .citation-text strong {
        color: #f3d06b;
        font-weight: 700;
    }

    /* Résultats épurés sans cadres/bordures */
    .metrics-table {
        width: 80%;
        margin: 0 auto 7mm auto;
        border-collapse: collapse;
    }
    .metrics-table td {
        width: 20%;
        text-align: center;
        vertical-align: top;
        padding: 1.5mm 2mm;
    }
    .metric-lbl {
        font-size: 6.5pt;
        font-weight: 700;
        letter-spacing: 1.4px;
        text-transform: uppercase;
        color: #94a3b8;
    }
    .metric-val {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 12pt;
        font-weight: bold;
        color: #ffffff;
        margin-top: 1mm;
    }
    .metric-gold {
        color: #f3d06b;
    }

    /* Signatures & Date (zéro bordures, espace libre propre) */
    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4mm;
    }
    .footer-sig-col {
        width: 34%;
        text-align: center;
        vertical-align: top;
    }
    .footer-date-col {
        width: 32%;
        text-align: center;
        vertical-align: bottom;
        padding-bottom: 2mm;
    }
    .sig-role {
        font-size: 8.8pt;
        font-weight: 700;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        color: #f3d06b;
    }
    .date-line {
        font-size: 8.2pt;
        color: #cbd5e1;
        font-style: italic;
    }

    @media print {
        body { background: #090d16; }
        .no-print, .no-print-bar { display: none !important; }
    }
</style>
</head>
<body>

<div class="no-print no-print-bar">
    <div>
        <strong>Tableaux d'Honneur — {{ $hdr['school_name_fr'] }}</strong>
        <span style="opacity:0.75;font-size:11px;margin-left:10px;">({{ $items->count() }} diplôme(s))</span>
    </div>
    <button onclick="window.print()" class="print-btn">Imprimer / Enregistrer en PDF</button>
</div>

@forelse($items as $item)
    @php
        $st = is_object($item['student'] ?? null) ? $item['student'] : (object) ($item['student'] ?? []);
        $moy = floatval($item['moyenne'] ?? 0);
        $rang = isset($item['rang']) && is_numeric($item['rang']) ? (int) $item['rang'] : null;
        $cl = $item['classe'] ?? null;
        $classeName = is_object($cl) ? ($cl->nom ?? '—') : (is_array($cl) ? ($cl['nom'] ?? '—') : (is_string($st->classe ?? null) ? $st->classe : '—'));
        $termLabel = $item['term_label'] ?? '1er Trimestre';
        $isEn = \App\Services\DocumentLangService::isEnglish($st->section ?? null, $cl, $st, $school ?? null);

        // Alternance exacte des backgrounds demandée par l'utilisateur :
        // 1er -> Couronne (bg1)
        // 2e, 5e, 8e... -> Bleu & Or (bg2)
        // 3e, 6e, 9e... -> Géométrique Or (bg3)
        // 4e, 7e, 10e... -> Sphères & Or (bg4)
        if ($rang === 1) {
            $bgSrc = $bg1;
        } elseif ($rang !== null && $rang >= 2) {
            $cycleImgs = [$bg2, $bg3, $bg4];
            $bgSrc = $cycleImgs[($rang - 2) % 3];
        } else {
            $bgSrc = $bg2;
        }

        if ($moy >= 18.00) {
            $mainTitle = $isEn ? "EXCELLENCE AWARD" : "TABLEAU D'EXCELLENCE";
            $subTitle  = $isEn ? "Prize of Excellence & Special Commendation" : "Prix d'Excellence & Félicitations";
            $mention   = $isEn ? "Excellence" : "Prix d'Excellence";
        } elseif ($moy >= 16.00) {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $subTitle  = $isEn ? "With Class Council Congratulations" : "Avec Félicitations du Conseil";
            $mention   = $isEn ? "Congratulations" : "Félicitations";
        } elseif ($moy >= 14.00) {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $subTitle  = $isEn ? "Class Council Honor Roll" : "Mention Tableau d'Honneur";
            $mention   = $isEn ? "Honor Roll" : "Tableau d'Honneur";
        } else {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $subTitle  = $isEn ? "With Council Encouragements" : "Avec Encouragements du Conseil";
            $mention   = $isEn ? "Encouragements" : "Encouragements";
        }

        $rankShort = \App\Services\DocumentLangService::formatRank($rang, $isEn);
        $profName = (is_object($cl) && isset($cl->professeurPrincipal)) ? ($cl->professeurPrincipal->name ?? null) : null;
    @endphp

    <div class="page-certificate">
        @if($bgSrc)
            <img src="{{ $bgSrc }}" class="bg-photo" alt="" />
        @endif
        <div class="bg-veil"></div>

        <div class="content-layer">
            {{-- 1. EN-TÊTE BILINGUE OFFICIEL + LOGO --}}
            <table class="hdr-table">
                <tr>
                    <td class="hdr-side">
                        <strong>RÉPUBLIQUE DU CAMEROUN</strong><br>
                        <em>Paix – Travail – Patrie</em><br>
                        {{ $hdr['ministry_fr'] }}<br>
                        @if(!empty($hdr['region_fr'])) {{ $hdr['regional_prefix_fr'] }} {{ $hdr['region_fr'] }}<br> @endif
                        @if(!empty($hdr['dept_fr'])) DÉLÉGATION DÉPARTEMENTALE {{ $hdr['dept_fr'] }}<br> @endif
                        <strong>{{ $hdr['school_name_fr'] }}</strong><br>
                        @if(!empty($hdr['contacts'])) Tél : {{ $hdr['contacts'] }} @endif
                        @if(!empty($hdr['code'])) | Matricule : {{ $hdr['code'] }} @endif
                        <br>Année Scolaire <strong>{{ $hdr['academic_year'] }}</strong>
                    </td>
                    <td class="hdr-center">
                        @if(!empty($hdr['logo_src']))
                            <div class="logo-wrap">
                                <img src="{{ $hdr['logo_src'] }}" alt="Logo" />
                            </div>
                        @endif
                        <div class="school-center-label">{{ $isEn ? $hdr['school_name_en'] : $hdr['school_name_fr'] }}</div>
                    </td>
                    <td class="hdr-side">
                        <strong>REPUBLIC OF CAMEROON</strong><br>
                        <em>Peace – Work – Fatherland</em><br>
                        {{ $hdr['ministry_en'] }}<br>
                        @if(!empty($hdr['region_en'])) {{ $hdr['regional_prefix_en'] }} {{ $hdr['region_en'] }}<br> @endif
                        @if(!empty($hdr['dept_en'])) DIVISIONAL DELEGATION OF {{ $hdr['dept_en'] }}<br> @endif
                        <strong>{{ $hdr['school_name_en'] }}</strong><br>
                        @if(!empty($hdr['contacts'])) Tel: {{ $hdr['contacts'] }} @endif
                        @if(!empty($hdr['code'])) | Matricule : {{ $hdr['code'] }} @endif
                        <br>School Year <strong>{{ $hdr['academic_year'] }}</strong>
                    </td>
                </tr>
            </table>

            {{-- 2. GRAND TITRE --}}
            <div class="title-block">
                <div class="main-title">{{ $mainTitle }}</div>
                <div class="sub-distinction">{{ $subTitle }}</div>
            </div>

            {{-- 3. LAURÉAT + TOURBILLON DORÉ POUR LE RANG DES 3 PREMIERS --}}
            <table class="hero-table">
                <tr>
                    @if(in_array($rang, [1, 2, 3], true) && $swirlImg)
                        <td class="swirl-cell">
                            <div class="swirl-badge">
                                <img src="{{ $swirlImg }}" alt="{{ $rankShort }}" />
                                <div class="swirl-rank-text">{{ $rankShort }}</div>
                            </div>
                        </td>
                    @endif
                    <td class="name-cell">
                        <div class="award-kicker">{{ $isEn ? 'PROUDLY AWARDED TO' : 'DÉCERNÉ AVEC FIERTÉ À' }}</div>
                        <div class="student-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>
                    </td>
                </tr>
            </table>

            {{-- 4. FORMULE OFFICIELLE --}}
            <div class="citation-text">
                @if($isEn)
                    In light of the minutes from the class council meeting, the Honor Roll is awarded to the student
                    <strong>{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                    of <strong>{{ $classeName }}</strong>
                    @if(!empty($st->MATRICULE)) (Reg. No: <strong>{{ $st->MATRICULE }}</strong>) @endif
                    for his/her excellent work, assiduity and good conduct during <strong>{{ $termLabel }}</strong>
                    of the <strong>{{ $hdr['academic_year'] }}</strong> school year.
                @else
                    Vu le procès-verbal du conseil de classe, le Tableau d'honneur est décerné à l'élève
                    <strong>{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                    de la classe de <strong>{{ $classeName }}</strong>
                    @if(!empty($st->MATRICULE)) (Matricule : <strong>{{ $st->MATRICULE }}</strong>) @endif
                    pour son bon travail, son assiduité et sa bonne conduite au titre de <strong>{{ $termLabel }}</strong>
                    de l'année scolaire <strong>{{ $hdr['academic_year'] }}</strong>.
                @endif
            </div>

            {{-- 5. RÉSULTATS ÉPURÉS SANS BORDURES --}}
            <table class="metrics-table">
                <tr>
                    <td>
                        <div class="metric-lbl">{{ $isEn ? 'Class' : 'Classe' }}</div>
                        <div class="metric-val">{{ $classeName }}</div>
                    </td>
                    <td>
                        <div class="metric-lbl">{{ $isEn ? 'Period' : 'Période' }}</div>
                        <div class="metric-val" style="font-size:10.5pt;">{{ $termLabel }}</div>
                    </td>
                    <td>
                        <div class="metric-lbl">{{ $isEn ? 'Average' : 'Moyenne' }}</div>
                        <div class="metric-val metric-gold">{{ number_format($moy, 2, ',', ' ') }} / 20</div>
                    </td>
                    <td>
                        <div class="metric-lbl">{{ $isEn ? 'Rank' : 'Rang' }}</div>
                        <div class="metric-val">{{ $rankShort }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif</div>
                    </td>
                    <td>
                        <div class="metric-lbl">{{ $isEn ? 'Grade' : 'Mention' }}</div>
                        <div class="metric-val metric-gold" style="font-size:9.5pt; text-transform:uppercase;">{{ $mention }}</div>
                    </td>
                </tr>
            </table>

            {{-- 6. SIGNATURES (ESPACE LIBRE PROPRE SANS TEXTE PARASITE) --}}
            <table class="footer-table">
                <tr>
                    <td class="footer-sig-col">
                        <div class="sig-role">{{ $isEn ? 'The Class Master' : 'Le Professeur Principal' }}</div>
                        <div style="height: 14mm;"></div>
                        @if(!empty($profName))
                            <div style="font-size:7.5pt; color:#e2e8f0; font-weight:700;">{{ $profName }}</div>
                        @endif
                    </td>
                    <td class="footer-date-col">
                        <div class="date-line">
                            {{ $isEn ? (!empty($hdr['city']) ? 'Done at ' . $hdr['city'] . ', on ' : 'Done on ') : (!empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ') }}{{ date('d/m/Y') }}
                        </div>
                    </td>
                    <td class="footer-sig-col">
                        <div class="sig-role">{{ \App\Services\DocumentLangService::translateHeadTitle($headTitle, $isEn) }}</div>
                        <div style="height: 14mm;"></div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@empty
    <div style="text-align:center; padding:60px 20px; color:#cbd5e1;">
        <h2 style="font-size:16pt; margin-bottom:8px;">Aucun élève éligible au Tableau d'Honneur</h2>
        <p style="font-size:10pt;">Seuls les élèves ayant obtenu une moyenne supérieure ou égale à 14,00/20 (sans blâme ni exclusion) figurent sur le Tableau d'Honneur de classe.</p>
    </div>
@endforelse

</body>
</html>
