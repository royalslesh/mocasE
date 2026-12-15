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
    [$themeDark, $themeMid, $themeTint] = match ($themeKey) {
        'blue'   => ['#1e3a8a', '#2563eb', '#eff6ff'],
        'indigo' => ['#312e81', '#4f46e5', '#eef2ff'],
        'purple' => ['#581c87', '#9333ea', '#faf5ff'],
        'rose'   => ['#881337', '#e11d48', '#fff1f2'],
        'orange' => ['#9a3412', '#ea580c', '#fff7ed'],
        'amber'  => ['#78350f', '#d97706', '#fffbeb'],
        'cyan'   => ['#155e75', '#0891b2', '#ecfeff'],
        'slate'  => ['#1e293b', '#475569', '#f8fafc'],
        'teal'   => ['#115e59', '#0d9488', '#f0fdfa'],
        default  => ['#064e3b', '#059669', '#ecfdf5'],
    };
    $goldMain = '#b48322';
    $goldSoft = '#d6b668';

    $isHtmlRequest = !app()->runningInConsole() && request()->query('format') === 'html';
    $fontUrl = function (string $file) use ($isHtmlRequest): string {
        if ($isHtmlRequest) {
            return asset('fonts/honor_roll/' . $file);
        }
        $path = str_replace('\\', '/', public_path('fonts/honor_roll/' . $file));
        return str_starts_with($path, '/') ? $path : ('file:///' . $path);
    };

    $bg1 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_1_crown.jpg');
    $bg2 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_2_blue.jpg');
    $bg3 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_3_geo.jpg');
    $bg4 = \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/bg_4_spheres.jpg');

    $swirlBadges = [
        '1er' => \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/badges/swirl_1er.png'),
        '2e'  => \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/badges/swirl_2e.png'),
        '3e'  => \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/badges/swirl_3e.png'),
        '1st' => \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/badges/swirl_1st.png'),
        '2nd' => \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/badges/swirl_2nd.png'),
        '3rd' => \App\Services\OfficialHeaderService::resolveImageSrc('images/honor_roll/badges/swirl_3rd.png'),
    ];

    // Ornement vectoriel baroque d'angle bicolore (Or Royal + Couleur École)
    $makeCornerSvg = function (string $transform = '') use ($goldMain, $themeDark): string {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="120" height="120">'
             . '<g transform="' . $transform . '">'
             . '<path d="M6,6 L62,6 M6,6 L6,62" stroke="' . $goldMain . '" stroke-width="3.2" fill="none" stroke-linecap="round"/>'
             . '<path d="M12,12 L48,12 C34,12 24,22 24,34 C24,24 16,18 12,18 Z" fill="' . $themeDark . '" fill-opacity="0.92"/>'
             . '<path d="M14,14 C34,14 48,10 58,20 C48,22 36,24 28,32 C22,38 20,48 18,58 C10,48 14,34 14,14 Z" fill="none" stroke="' . $goldMain . '" stroke-width="1.8"/>'
             . '<path d="M22,22 C30,22 36,28 36,36 C28,36 22,30 22,22 Z" fill="' . $goldMain . '"/>'
             . '<circle cx="14" cy="14" r="4.2" fill="' . $themeDark . '" stroke="' . $goldMain . '" stroke-width="1.4"/>'
             . '<circle cx="64" cy="12" r="2.2" fill="' . $goldMain . '"/>'
             . '<circle cx="12" cy="64" r="2.2" fill="' . $goldMain . '"/>'
             . '<path d="M26,42 C34,42 40,36 42,26" stroke="' . $themeDark . '" stroke-width="1.4" fill="none"/>'
             . '</g></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    };
    $cornerTL = $makeCornerSvg('');
    $cornerTR = $makeCornerSvg('translate(120,0) scale(-1,1)');
    $cornerBL = $makeCornerSvg('translate(0,120) scale(1,-1)');
    $cornerBR = $makeCornerSvg('translate(120,120) scale(-1,-1)');
@endphp
<title>Tableau d'Honneur — {{ $hdr['school_name_fr'] }}</title>
<style>
    @font-face {
        font-family: 'HonorCinzel';
        font-style: normal;
        font-weight: 700;
        src: url("{{ $fontUrl('Cinzel-Bold.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'HonorPlayfairItalic';
        font-style: italic;
        font-weight: 700;
        src: url("{{ $fontUrl('PlayfairDisplay-BoldItalic.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'HonorCormorant';
        font-style: normal;
        font-weight: 400;
        src: url("{{ $fontUrl('CormorantGaramond-Regular.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'HonorCormorant';
        font-style: normal;
        font-weight: 700;
        src: url("{{ $fontUrl('CormorantGaramond-Bold.ttf') }}") format('truetype');
    }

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
        background-color: #f1f5f9;
        color: #0f172a;
        font-family: 'HonorCormorant', 'DejaVu Serif', Georgia, serif;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .no-print-bar {
        background: #ffffff;
        color: #0f172a;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-family: 'DejaVu Sans', Arial, sans-serif;
    }
    .print-btn {
        background: {{ $themeDark }};
        color: #ffffff;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        cursor: pointer;
    }

    .page-certificate {
        width: 297mm;
        height: 208mm;
        position: relative;
        overflow: hidden;
        background-color: #ffffff;
        page-break-after: always;
        margin: 0 auto;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    /* Fond aquarelle clair équilibré gauche-droite A4 paysage */
    .bg-photo {
        position: absolute;
        top: 0;
        left: 0;
        width: 297mm;
        height: 208mm;
        z-index: 0;
    }

    /* Cadre Architectural Bicolore : Couleur de l'école + Or Royal + Filigranes d'angles */
    .frame-theme-band {
        position: absolute;
        top: 4.5mm;
        left: 4.5mm;
        width: 288mm;
        height: 199mm;
        border: 2.6pt solid {{ $themeDark }};
        z-index: 1;
    }
    .frame-gold {
        position: absolute;
        top: 6.4mm;
        left: 6.4mm;
        width: 284.2mm;
        height: 195.2mm;
        border: 1.3pt solid {{ $goldMain }};
        z-index: 1;
    }
    .frame-inner {
        position: absolute;
        top: 7.9mm;
        left: 7.9mm;
        width: 281.2mm;
        height: 192.2mm;
        border: 0.6pt solid {{ $themeMid }};
        z-index: 1;
    }

    .corner-svg {
        position: absolute;
        width: 19mm;
        height: 19mm;
        z-index: 2;
    }
    .cs-tl { top: 4.2mm; left: 4.2mm; }
    .cs-tr { top: 4.2mm; left: 273.8mm; }
    .cs-bl { top: 184.8mm; left: 4.2mm; }
    .cs-br { top: 184.8mm; left: 273.8mm; }

    .content-layer {
        position: relative;
        z-index: 3;
        padding: 11.5mm 16mm 9mm 16mm;
    }

    /* 1. En-tête bilingue officiel */
    .hdr-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .hdr-side {
        width: 38.5%;
        text-align: center;
        vertical-align: top;
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 5.5pt;
        line-height: 1.3;
        color: #334155;
    }
    .hdr-side strong {
        color: #0f172a;
        font-size: 6pt;
    }
    .hdr-center {
        width: 23%;
        text-align: center;
        vertical-align: top;
        padding: 0 3mm;
    }
    .logo-wrap {
        text-align: center;
        margin-bottom: 1.2mm;
    }
    .logo-wrap img {
        max-height: 16.5mm;
        max-width: 25mm;
        width: auto;
        height: auto;
        display: block;
        margin: 0 auto;
    }
    .school-center-label {
        font-family: 'HonorCinzel', 'DejaVu Serif', Georgia, serif;
        font-size: 6.5pt;
        font-weight: 700;
        color: {{ $themeDark }};
        text-transform: uppercase;
        letter-spacing: 0.7px;
        line-height: 1.22;
    }
    .tricolor-rule {
        width: 22mm;
        margin: 1.6mm auto 0 auto;
        border-collapse: collapse;
    }
    .tricolor-rule td {
        height: 1.4pt;
    }

    .hdr-rule {
        width: 100%;
        height: 0.8pt;
        background-color: {{ $goldMain }};
        margin-top: 3mm;
        margin-bottom: 6mm;
    }

    /* 2. Composition éditoriale asymétrique aux couleurs de l'établissement */
    .editorial-table {
        width: 100%;
        height: 92mm;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .col-narrative {
        width: 61%;
        text-align: left;
        vertical-align: middle;
        padding-right: 10mm;
    }
    .col-divider {
        width: 1%;
        border-left: 1pt solid {{ $goldSoft }};
    }
    .col-showcase {
        width: 38%;
        text-align: center;
        vertical-align: middle;
        padding-left: 8mm;
    }

    .eyebrow-pill {
        display: inline-block;
        background-color: {{ $themeTint }};
        border-left: 2.5pt solid {{ $themeMid }};
        padding: 1.5mm 4mm;
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 7pt;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: {{ $themeDark }};
    }
    .main-title {
        font-family: 'HonorCinzel', 'DejaVu Serif', Georgia, serif;
        font-size: 23.5pt;
        font-weight: 700;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        color: {{ $themeDark }};
        line-height: 1.1;
        margin-top: 2.5mm;
    }
    .title-accent-table {
        border-collapse: collapse;
        margin-top: 2.2mm;
        margin-bottom: 2.2mm;
    }
    .sub-distinction {
        font-family: 'HonorCormorant', 'DejaVu Serif', Georgia, serif;
        font-size: 13pt;
        font-weight: 700;
        color: {{ $goldMain }};
        letter-spacing: 0.4px;
    }

    .award-kicker {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 7.2pt;
        font-weight: 700;
        letter-spacing: 2.2px;
        text-transform: uppercase;
        color: #64748b;
        margin-top: 6mm;
    }
    .student-name {
        font-family: 'HonorPlayfairItalic', 'DejaVu Serif', Georgia, serif;
        font-size: 24.5pt;
        font-weight: 700;
        font-style: italic;
        color: #0f172a;
        line-height: 1.16;
        margin-top: 1mm;
        padding-bottom: 1.5mm;
        border-bottom: 0.8pt solid {{ $goldSoft }};
    }

    .citation-text {
        font-family: 'HonorCormorant', 'DejaVu Serif', Georgia, serif;
        font-size: 11.2pt;
        line-height: 1.48;
        color: #1e293b;
        margin-top: 4mm;
    }
    .citation-text strong {
        color: {{ $themeDark }};
        font-weight: 700;
    }

    /* Colonne droite : Sceau Tourbillon Doré (Top 3) / Sceau Rang + Résultats */
    .swirl-img {
        width: 35mm;
        height: 35mm;
        display: block;
        margin: 0 auto 2mm auto;
    }
    .podium-tag {
        font-family: 'HonorCinzel', 'DejaVu Serif', Georgia, serif;
        font-size: 8.5pt;
        font-weight: 700;
        letter-spacing: 1.6px;
        text-transform: uppercase;
        margin-bottom: 4mm;
    }

    .rank-seal-classic {
        margin: 0 auto 4mm auto;
        padding: 1mm 2mm;
    }
    .rank-seal-lbl {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 6.4pt;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #64748b;
    }
    .rank-seal-val {
        font-family: 'HonorCinzel', 'DejaVu Serif', Georgia, serif;
        font-size: 24pt;
        font-weight: 700;
        line-height: 1.1;
        margin-top: 0.8mm;
    }
    .rank-seal-of {
        font-family: 'HonorCormorant', 'DejaVu Serif', Georgia, serif;
        font-size: 9.5pt;
        font-weight: 700;
        color: #475569;
        margin-top: 0.5mm;
    }

    .avg-spotlight-lbl {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 6.4pt;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: #64748b;
    }
    .avg-spotlight-val {
        font-family: 'HonorCinzel', 'DejaVu Serif', Georgia, serif;
        font-size: 20pt;
        font-weight: 700;
        color: {{ $themeDark }};
        margin-top: 0.6mm;
    }
    .avg-spotlight-val span {
        font-size: 11.5pt;
        color: {{ $goldMain }};
    }

    .meta-mini-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4mm;
    }
    .meta-mini-table td {
        width: 50%;
        text-align: center;
        vertical-align: top;
        padding: 1mm 2mm;
    }
    .meta-mini-lbl {
        font-family: 'DejaVu Sans', Arial, sans-serif;
        font-size: 6pt;
        font-weight: 700;
        letter-spacing: 1.4px;
        text-transform: uppercase;
        color: #64748b;
    }
    .meta-mini-val {
        font-family: 'HonorCormorant', 'DejaVu Serif', Georgia, serif;
        font-size: 11.5pt;
        font-weight: 700;
        color: {{ $themeDark }};
        margin-top: 0.6mm;
    }

    /* 3. Zone Signatures & Cachet (pure blancheur claire, code couleur sur intitulés) */
    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8mm;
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
        font-family: 'HonorCinzel', 'DejaVu Serif', Georgia, serif;
        font-size: 8.5pt;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: {{ $themeDark }};
        border-bottom: 0.6pt solid {{ $goldSoft }};
        display: inline-block;
        padding: 0 4mm 1mm 4mm;
    }
    .date-line {
        font-family: 'HonorCormorant', 'DejaVu Serif', Georgia, serif;
        font-size: 10.5pt;
        font-weight: 700;
        color: #475569;
        font-style: italic;
    }

    @media print {
        body { background: #ffffff; }
        .no-print, .no-print-bar { display: none !important; }
    }
</style>
</head>
<body>

@if(!app()->runningInConsole() && request()->query('format') === 'html')
<div class="no-print no-print-bar">
    <div>
        <strong>Tableaux d'Honneur — {{ $hdr['school_name_fr'] }}</strong>
        <span style="color:#64748b;font-size:11px;margin-left:10px;">({{ $items->count() }} diplôme(s))</span>
    </div>
    <button onclick="window.print()" class="print-btn">Imprimer / Enregistrer en PDF</button>
</div>
@endif

@forelse($items as $item)
    @php
        $st = is_object($item['student'] ?? null) ? $item['student'] : (object) ($item['student'] ?? []);
        $moy = floatval($item['moyenne'] ?? 0);
        $rang = isset($item['rang']) && is_numeric($item['rang']) ? (int) $item['rang'] : null;
        $cl = $item['classe'] ?? null;
        $classeName = is_object($cl) ? ($cl->nom ?? '—') : (is_array($cl) ? ($cl['nom'] ?? '—') : (is_string($st->classe ?? null) ? $st->classe : '—'));
        $termLabel = $item['term_label'] ?? '1er Trimestre';
        $isEn = \App\Services\DocumentLangService::isEnglish($st->section ?? null, $cl, $st, $school ?? null);

        // Alternance exacte :
        // 1er -> Couronne (bg1)
        // 2e, 5e, 8e... -> Bleu (bg2)
        // 3e, 6e, 9e... -> Géométrique (bg3)
        // 4e, 7e, 10e... -> Sphères (bg4)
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
            $subTitle  = $isEn ? "With Council Encouragements" : "Avec Encouragements du Conseil";
            $mention   = $isEn ? "Encouragements" : "Encouragements";
        } else {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $subTitle  = $isEn ? "Class Council Honor Roll" : "Mention Tableau d'Honneur";
            $mention   = $isEn ? "Honor Roll" : "Tableau d'Honneur";
        }

        // Couleur des écrits selon le rang :
        // 1er -> Doré | 2e -> Argenté | 3e -> Noir | 4e+ -> Couleur de l'établissement
        if ($rang === 1) {
            $inkColor = '#9a6d10';
            $inkSub   = '#b48322';
        } elseif ($rang === 2) {
            $inkColor = '#64748b';
            $inkSub   = '#94a3b8';
        } elseif ($rang === 3) {
            $inkColor = '#111827';
            $inkSub   = '#374151';
        } else {
            $inkColor = $themeDark;
            $inkSub   = $themeMid;
        }

        $rankShort = \App\Services\DocumentLangService::formatRank($rang, $isEn);
        $swirlBadgeSrc = in_array($rang, [1, 2, 3], true) ? ($swirlBadges[$rankShort] ?? '') : '';
        $profName = (is_object($cl) && isset($cl->professeurPrincipal)) ? ($cl->professeurPrincipal->name ?? null) : null;
    @endphp

    <div class="page-certificate">
        @if($bgSrc)
            <img src="{{ $bgSrc }}" class="bg-photo" alt="" />
        @endif

        {{-- Cadre architectural bicolore + ornements d'angles baroque SVG --}}
        <div class="frame-theme-band"></div>
        <div class="frame-gold"></div>
        <div class="frame-inner"></div>
        <img src="{{ $cornerTL }}" class="corner-svg cs-tl" alt="" />
        <img src="{{ $cornerTR }}" class="corner-svg cs-tr" alt="" />
        <img src="{{ $cornerBL }}" class="corner-svg cs-bl" alt="" />
        <img src="{{ $cornerBR }}" class="corner-svg cs-br" alt="" />

        <div class="content-layer">
            {{-- 1. EN-TÊTE BILINGUE OFFICIEL --}}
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
                        <table class="tricolor-rule">
                            <tr>
                                <td style="background:#007a5e;"></td>
                                <td style="background:#ce1126;"></td>
                                <td style="background:#fcd116;"></td>
                            </tr>
                        </table>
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

            <div class="hdr-rule"></div>

            {{-- 2. COMPOSITION ÉDITORIALE ASYMÉTRIQUE --}}
            <table class="editorial-table">
                <tr>
                    {{-- Colonne Gauche : Titre, Lauréat, Citation --}}
                    <td class="col-narrative">
                        <div class="eyebrow-pill">
                            {{ $isEn ? 'Academic Distinction' : 'Distinction Académique' }} &bull; {{ $termLabel }} &bull; {{ $hdr['academic_year'] }}
                        </div>
                        <div class="main-title" style="color:{{ $inkColor }};">{{ $mainTitle }}</div>

                        <table class="title-accent-table">
                            <tr>
                                <td style="width:32mm; height:2pt; background-color:{{ $inkColor }};"></td>
                                <td style="width:2.5mm;"></td>
                                <td style="width:14mm; height:2pt; background-color:{{ $themeMid }};"></td>
                            </tr>
                        </table>

                        <div class="sub-distinction" style="color:{{ $inkSub }};">{{ $subTitle }}</div>

                        <div class="award-kicker">{{ $isEn ? 'Proudly awarded to' : 'Décerné avec fierté à' }}</div>
                        <div class="student-name" style="color:{{ $inkColor }}; border-bottom-color:{{ $inkSub }};">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>

                        <div class="citation-text">
                            @if($isEn)
                                In light of the minutes from the class council meeting, the Honor Roll is awarded to
                                <strong style="color:{{ $inkColor }};">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                                of <strong>{{ $classeName }}</strong>
                                @if(!empty($st->MATRICULE)) (Reg. No: <strong>{{ $st->MATRICULE }}</strong>) @endif
                                for outstanding academic performance, assiduity and exemplary conduct during
                                <strong>{{ $termLabel }}</strong> of the <strong>{{ $hdr['academic_year'] }}</strong> school year.
                            @else
                                Vu le procès-verbal du conseil de classe, le présent Tableau d'honneur est décerné à
                                <strong style="color:{{ $inkColor }};">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                                de la classe de <strong>{{ $classeName }}</strong>
                                @if(!empty($st->MATRICULE)) (Matricule : <strong>{{ $st->MATRICULE }}</strong>) @endif
                                pour l'excellence de ses résultats, son assiduité et sa conduite exemplaire au titre de
                                <strong>{{ $termLabel }}</strong> de l'année scolaire <strong>{{ $hdr['academic_year'] }}</strong>.
                            @endif
                        </div>
                    </td>

                    <td class="col-divider"></td>

                    {{-- Colonne Droite : Tourbillon Doré (Top 3) / Rang sans cadre + Résultats Clés --}}
                    <td class="col-showcase">
                        @if(in_array($rang, [1, 2, 3], true) && !empty($swirlBadgeSrc))
                            <img src="{{ $swirlBadgeSrc }}" class="swirl-img" alt="{{ $rankShort }}" />
                            <div class="podium-tag" style="color:{{ $inkColor }};">
                                {{ $isEn ? 'Class Rank' : 'Rang de Classe' }} : {{ $rankShort }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif
                            </div>
                        @else
                            <div class="rank-seal-classic">
                                <div class="rank-seal-lbl">{{ $isEn ? 'Class Rank' : 'Rang' }}</div>
                                <div class="rank-seal-val" style="color:{{ $inkColor }};">{{ $rankShort }}</div>
                                @if(!empty($item['total_eleves']))
                                    <div class="rank-seal-of">{{ $isEn ? 'out of ' : 'sur ' }}{{ $item['total_eleves'] }} {{ $isEn ? 'students' : 'élèves' }}</div>
                                @endif
                            </div>
                        @endif

                        <div class="avg-spotlight-lbl">{{ $isEn ? 'General Average' : 'Moyenne Générale' }}</div>
                        <div class="avg-spotlight-val" style="color:{{ $inkColor }};">
                            {{ number_format($moy, 2, ',', ' ') }} <span style="color:{{ $inkSub }};">/ 20</span>
                        </div>

                        <table class="meta-mini-table">
                            <tr>
                                <td>
                                    <div class="meta-mini-lbl">{{ $isEn ? 'Class' : 'Classe' }}</div>
                                    <div class="meta-mini-val" style="color:{{ $inkColor }};">{{ $classeName }}</div>
                                </td>
                                <td>
                                    <div class="meta-mini-lbl">{{ $isEn ? 'Distinction' : 'Mention' }}</div>
                                    <div class="meta-mini-val" style="color:{{ $inkColor }};">{{ $mention }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            {{-- 3. SIGNATURES & ZONE CACHET CLAIRE --}}
            <table class="footer-table">
                <tr>
                    <td class="footer-sig-col">
                        <div class="sig-role">{{ $isEn ? 'The Class Master' : 'Le Professeur Principal' }}</div>
                        <div style="height: 16mm;"></div>
                        @if(!empty($profName))
                            <div style="font-size:8pt; color:#334155; font-weight:700; font-family:'DejaVu Sans',Arial,sans-serif;">{{ $profName }}</div>
                        @endif
                    </td>
                    <td class="footer-date-col">
                        <div class="date-line">
                            {{ $isEn ? (!empty($hdr['city']) ? 'Done at ' . $hdr['city'] . ', on ' : 'Done on ') : (!empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ') }}{{ date('d/m/Y') }}
                        </div>
                    </td>
                    <td class="footer-sig-col">
                        <div class="sig-role">{{ \App\Services\DocumentLangService::translateHeadTitle($headTitle, $isEn) }}</div>
                        <div style="height: 16mm;"></div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@empty
    <div style="text-align:center; padding:60px 20px; color:#334155;">
        <h2 style="font-size:16pt; margin-bottom:8px;">Aucun élève éligible au Tableau d'Honneur</h2>
        <p style="font-size:10pt;">Seuls les élèves ayant obtenu une moyenne supérieure ou égale à 12,00/20 (sans blâme ni exclusion) figurent sur le Tableau d'Honneur de classe.</p>
    </div>
@endforelse

</body>
</html>
