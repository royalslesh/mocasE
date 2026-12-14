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
    $palette = match ($themeKey) {
        'blue'   => ['primary' => '#1d4ed8', 'dark' => '#1e3a8a', 'soft' => '#dbeafe', 'tint' => '#eff6ff'],
        'indigo' => ['primary' => '#4338ca', 'dark' => '#312e81', 'soft' => '#e0e7ff', 'tint' => '#eef2ff'],
        'purple' => ['primary' => '#7e22ce', 'dark' => '#581c87', 'soft' => '#f3e8ff', 'tint' => '#faf5ff'],
        'rose'   => ['primary' => '#be123c', 'dark' => '#881337', 'soft' => '#ffe4e6', 'tint' => '#fff1f2'],
        'orange' => ['primary' => '#c2410c', 'dark' => '#7c2d12', 'soft' => '#ffedd5', 'tint' => '#fff7ed'],
        'amber'  => ['primary' => '#b45309', 'dark' => '#78350f', 'soft' => '#fef3c7', 'tint' => '#fffbeb'],
        'cyan'   => ['primary' => '#0e7490', 'dark' => '#164e63', 'soft' => '#cffafe', 'tint' => '#ecfeff'],
        'slate'  => ['primary' => '#334155', 'dark' => '#0f172a', 'soft' => '#e2e8f0', 'tint' => '#f8fafc'],
        'teal'   => ['primary' => '#0f766e', 'dark' => '#134e4a', 'soft' => '#ccfbf1', 'tint' => '#f0fdfa'],
        default  => ['primary' => '#047857', 'dark' => '#064e3b', 'soft' => '#d1fae5', 'tint' => '#ecfdf5'],
    };
    $cPrimary = $palette['primary'];
    $cDark    = $palette['dark'];
    $cSoft    = $palette['soft'];
    $cTint    = $palette['tint'];
@endphp
<title>Tableau d'Honneur — {{ $hdr['school_name_fr'] }}</title>
<style>
    @page {
        size: A4 landscape;
        margin: 5mm;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
    }
    body {
        background-color: #f8fafc;
        color: #0f172a;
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
        border-bottom: 2px solid {{ $cPrimary }};
    }
    .print-btn {
        background: {{ $cPrimary }};
        color: #ffffff;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 800;
        font-size: 11px;
        text-transform: uppercase;
        cursor: pointer;
    }

    .page-certificate {
        width: 100%;
        background: #fffefb;
        padding: 1.5mm;
        page-break-after: always;
        position: relative;
        overflow: hidden;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    /* Bordure double fine haute précision */
    .outer-double {
        border: 1.4px solid {{ $cDark }};
        padding: 1.6mm;
        background: #fffefb;
        position: relative;
    }
    .inner-double {
        border: 0.7px solid {{ $cPrimary }};
        padding: 4mm 7.5mm 3.5mm 7.5mm;
        background: #ffffff;
        position: relative;
    }

    /* Couche SVG arrière-plan : cercles dégradés + facettes effet glace */
    .bg-ice-svg {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 0;
    }
    .content-layer {
        position: relative;
        z-index: 2;
    }

    /* Ornements d'angles en filigrane */
    .corner-ornament {
        position: absolute;
        width: 14mm;
        height: 14mm;
        z-index: 3;
    }
    .corner-tl { top: 1.5mm; left: 1.5mm; }
    .corner-tr { top: 1.5mm; right: 1.5mm; }
    .corner-bl { bottom: 1.5mm; left: 1.5mm; }
    .corner-br { bottom: 1.5mm; right: 1.5mm; }

    /* En-tête officiel épuré */
    .hdr-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin-bottom: 1.5mm;
    }
    .hdr-side {
        width: 39%;
        text-align: center;
        vertical-align: top;
        font-size: 5.1pt;
        line-height: 1.22;
        color: #334155;
    }
    .hdr-side strong {
        color: #0f172a;
        font-size: 5.6pt;
    }
    .hdr-center {
        width: 22%;
        text-align: center;
        vertical-align: top;
        padding: 0.5mm 2mm 0 2mm;
    }
    .logo-glass {
        text-align: center;
        margin: 0 auto 1mm auto;
    }
    .logo-glass img {
        max-height: 17mm;
        max-width: 24mm;
        width: auto;
        height: auto;
        object-fit: contain;
        display: block;
        margin: 0 auto;
    }
    .hdr-school-center {
        font-size: 5.8pt;
        font-weight: 900;
        color: {{ $cDark }};
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    /* Séparateur fleuron */
    .fleuron-wrap {
        text-align: center;
        margin: 1mm 0;
    }

    /* Titre principal */
    .title-area {
        text-align: center;
        margin: 1mm 0 0.8mm 0;
    }
    .title-main {
        font-size: 21pt;
        font-weight: 900;
        letter-spacing: 3.5px;
        text-transform: uppercase;
        color: #0f172a;
    }
    .title-sub {
        font-size: 8pt;
        font-weight: 800;
        letter-spacing: 2.2px;
        text-transform: uppercase;
        color: {{ $cPrimary }};
        margin-top: 0.4mm;
    }

    /* Carte centrale effet "Verre Givré / Glace" pour le lauréat & sa médaille */
    .glass-hero-table {
        width: 88%;
        margin: 2mm auto 2mm auto;
        border-collapse: collapse;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 2px solid #ffffff;
        border-bottom: 1.5px solid {{ $cPrimary }};
    }
    .rank-1 .glass-hero-table {
        border-color: #fde68a;
        border-bottom: 2px solid #b45309;
        background: #fffdf7;
    }
    .rank-2 .glass-hero-table {
        border-color: #cbd5e1;
        border-bottom: 2px solid #64748b;
        background: #f8fafc;
    }
    .rank-3 .glass-hero-table {
        border-color: #fed7aa;
        border-bottom: 2px solid #9a3412;
        background: #fffaf5;
    }

    .medal-cell {
        width: 28mm;
        text-align: center;
        vertical-align: middle;
        padding: 2mm 1mm 2mm 3mm;
    }
    .name-cell {
        text-align: center;
        vertical-align: middle;
        padding: 2.5mm 5mm;
    }
    .award-kicker {
        font-size: 7pt;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 1mm;
    }
    .student-name {
        font-size: 19pt;
        font-weight: 900;
        color: #0f172a;
        letter-spacing: 0.8px;
        text-transform: uppercase;
    }
    .rank-1 .student-name {
        font-size: 20.5pt;
        color: #78350f;
    }
    .student-sub-meta {
        font-size: 8.2pt;
        color: #475569;
        margin-top: 1mm;
    }
    .student-sub-meta strong {
        color: {{ $cDark }};
    }

    .official-citation {
        text-align: center;
        font-size: 8.3pt;
        line-height: 1.42;
        color: #334155;
        width: 86%;
        margin: 1.5mm auto 2mm auto;
    }
    .official-citation strong {
        color: #0f172a;
    }

    /* Grille résultats effet verre givré */
    .stats-glass-table {
        width: 82%;
        margin: 1.5mm auto 2.5mm auto;
        border-collapse: separate;
        border-spacing: 3mm 0;
    }
    .stat-glass-cell {
        width: 20%;
        text-align: center;
        padding: 1.8mm 2mm;
        background: #f8fafc;
        border: 0.8px solid #cbd5e1;
        border-top: 1.5px solid {{ $cPrimary }};
        border-radius: 4px;
    }
    .rank-1 .stat-glass-cell { border-top-color: #d97706; background: #fffbeb; }
    .rank-2 .stat-glass-cell { border-top-color: #64748b; background: #f8fafc; }
    .rank-3 .stat-glass-cell { border-top-color: #c2410c; background: #fff7ed; }

    .stat-lbl {
        font-size: 6pt;
        font-weight: 800;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        color: #64748b;
    }
    .stat-val {
        font-size: 10pt;
        font-weight: 900;
        color: #0f172a;
        margin-top: 0.5mm;
    }

    /* Pied de page & Signatures */
    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 2mm;
    }
    .footer-sig-col {
        width: 35%;
        text-align: center;
        vertical-align: bottom;
        padding: 0 5mm;
    }
    .footer-center-col {
        width: 30%;
        text-align: center;
        vertical-align: middle;
    }
    .sig-title {
        font-size: 8pt;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
        margin-bottom: 1mm;
    }
    .sig-line {
        border-top: 0.8px solid #94a3b8;
        padding-top: 0.8mm;
        font-size: 6.8pt;
        color: #64748b;
    }
    .date-pill {
        display: inline-block;
        padding: 1.2mm 4mm;
        border: 0.8px solid #cbd5e1;
        background: #f8fafc;
        border-radius: 999px;
        font-size: 7.2pt;
        color: #334155;
        font-weight: 700;
    }

    @media print {
        body { background: #ffffff; }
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

        $rankClass = in_array($rang, [1, 2, 3], true) ? "rank-{$rang}" : 'rank-other';
        $rankShort = \App\Services\DocumentLangService::formatRank($rang, $isEn);

        // Couleurs du halo circulaire en arrière-plan (Or / Argent / Noir doux / Couleur école)
        [$haloInner, $haloMid, $iceFacet] = match ($rang) {
            1 => ['#fef08a', '#fef9c3', '#fde68a'],
            2 => ['#cbd5e1', '#f1f5f9', '#cbd5e1'],
            3 => ['#94a3b8', '#e2e8f0', '#64748b'],
            default => [$cSoft, $cTint, $cSoft],
        };

        $profName = null;
        if (is_object($cl) && isset($cl->professeurPrincipal)) {
            $profName = $cl->professeurPrincipal->name ?? null;
        }
        $uid = 'th_' . $loop->index . '_' . ($st->id ?? $loop->iteration);
    @endphp

    <div class="page-certificate {{ $rankClass }}">
        <div class="outer-double">
            {{-- Ornements d'angles en filigrane SVG --}}
            <svg class="corner-ornament corner-tl" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                <path d="M4,52 L4,4 L52,4" fill="none" stroke="{{ $cDark }}" stroke-width="1.5"/>
                <path d="M10,44 L10,10 L44,10" fill="none" stroke="{{ $cPrimary }}" stroke-width="0.9"/>
                <circle cx="10" cy="10" r="2.2" fill="{{ $rang === 1 ? '#b45309' : $cPrimary }}"/>
            </svg>
            <svg class="corner-ornament corner-tr" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                <path d="M8,4 L56,4 L56,52" fill="none" stroke="{{ $cDark }}" stroke-width="1.5"/>
                <path d="M16,10 L50,10 L50,44" fill="none" stroke="{{ $cPrimary }}" stroke-width="0.9"/>
                <circle cx="50" cy="10" r="2.2" fill="{{ $rang === 1 ? '#b45309' : $cPrimary }}"/>
            </svg>
            <svg class="corner-ornament corner-bl" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                <path d="M4,8 L4,56 L52,56" fill="none" stroke="{{ $cDark }}" stroke-width="1.5"/>
                <path d="M10,16 L10,50 L44,50" fill="none" stroke="{{ $cPrimary }}" stroke-width="0.9"/>
                <circle cx="10" cy="50" r="2.2" fill="{{ $rang === 1 ? '#b45309' : $cPrimary }}"/>
            </svg>
            <svg class="corner-ornament corner-br" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg">
                <path d="M8,56 L56,56 L56,8" fill="none" stroke="{{ $cDark }}" stroke-width="1.5"/>
                <path d="M16,50 L50,50 L50,16" fill="none" stroke="{{ $cPrimary }}" stroke-width="0.9"/>
                <circle cx="50" cy="50" r="2.2" fill="{{ $rang === 1 ? '#b45309' : $cPrimary }}"/>
            </svg>

            <div class="inner-double">
                {{-- Fond Blanc/Crème avec dégradé en cercles + facettes "Effet de Glace" vectorielles --}}
                <svg class="bg-ice-svg" viewBox="0 0 1000 680" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <radialGradient id="halo_{{ $uid }}" cx="50%" cy="48%" r="48%">
                            <stop offset="0%" stop-color="{{ $haloInner }}" stop-opacity="0.34"/>
                            <stop offset="48%" stop-color="{{ $haloMid }}" stop-opacity="0.20"/>
                            <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    <rect width="1000" height="680" fill="#fffefb"/>
                    <circle cx="500" cy="330" r="340" fill="url(#halo_{{ $uid }})"/>
                    <circle cx="500" cy="330" r="230" fill="none" stroke="{{ $iceFacet }}" stroke-width="1" stroke-opacity="0.35"/>
                    <circle cx="500" cy="330" r="155" fill="none" stroke="{{ $iceFacet }}" stroke-width="0.8" stroke-opacity="0.25"/>
                    {{-- Facettes cristallines diagonales (effet glace) --}}
                    <polygon points="0,0 320,0 110,240 0,140" fill="{{ $iceFacet }}" fill-opacity="0.11"/>
                    <polygon points="1000,0 710,0 880,210 1000,120" fill="{{ $iceFacet }}" fill-opacity="0.10"/>
                    <polygon points="0,680 260,680 95,490 0,560" fill="{{ $iceFacet }}" fill-opacity="0.09"/>
                    <polygon points="1000,680 740,680 905,490 1000,560" fill="{{ $iceFacet }}" fill-opacity="0.10"/>
                    <polygon points="180,0 440,0 260,150" fill="#ffffff" fill-opacity="0.55"/>
                </svg>

                <div class="content-layer">
                    {{-- 1. EN-TÊTE BILINGUE MINESEC/MINEDUB + LOGO CENTRÉ --}}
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
                                    <div class="logo-glass">
                                        <img src="{{ $hdr['logo_src'] }}" alt="Logo">
                                    </div>
                                @endif
                                <div class="hdr-school-center">{{ $isEn ? $hdr['school_name_en'] : $hdr['school_name_fr'] }}</div>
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

                    {{-- Fleuron séparateur --}}
                    <div class="fleuron-wrap">
                        <svg width="180" height="10" viewBox="0 0 180 10" xmlns="http://www.w3.org/2000/svg">
                            <line x1="0" y1="5" x2="72" y2="5" stroke="{{ $cPrimary }}" stroke-width="0.7"/>
                            <polygon points="90,1 96,5 90,9 84,5" fill="{{ $rang === 1 ? '#b45309' : $cPrimary }}"/>
                            <circle cx="78" cy="5" r="1.4" fill="{{ $cDark }}"/>
                            <circle cx="102" cy="5" r="1.4" fill="{{ $cDark }}"/>
                            <line x1="108" y1="5" x2="180" y2="5" stroke="{{ $cPrimary }}" stroke-width="0.7"/>
                        </svg>
                    </div>

                    {{-- 2. GRAND TITRE --}}
                    <div class="title-area">
                        <div class="title-main">{{ $mainTitle }}</div>
                        <div class="title-sub">{{ $subTitle }}</div>
                    </div>

                    {{-- 3. CARTE VERRE GIVRÉ : MÉDAILLE VECTORIELLE (SI TOP 3) + NOM DU LAURÉAT --}}
                    <table class="glass-hero-table">
                        <tr>
                            @if(in_array($rang, [1, 2, 3], true))
                                <td class="medal-cell">
                                    @if($rang === 1)
                                        {{-- 1er : Médaille OR métallique, couronne de laurier, petite couronne royale au-dessus, ruban or --}}
                                        <svg width="76" height="84" viewBox="0 0 76 84" xmlns="http://www.w3.org/2000/svg">
                                            <defs>
                                                <linearGradient id="gold_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#fef08a"/>
                                                    <stop offset="45%" stop-color="#d4af37"/>
                                                    <stop offset="100%" stop-color="#92400e"/>
                                                </linearGradient>
                                                <linearGradient id="ribG_{{ $uid }}" x1="0%" y1="0%" x2="0%" y2="100%">
                                                    <stop offset="0%" stop-color="#f59e0b"/>
                                                    <stop offset="100%" stop-color="#b45309"/>
                                                </linearGradient>
                                            </defs>
                                            {{-- Halo doré discret --}}
                                            <circle cx="38" cy="48" r="30" fill="#fef08a" fill-opacity="0.35"/>
                                            {{-- Ruban Or --}}
                                            <polygon points="24,62 32,62 29,82 23,77 17,82" fill="url(#ribG_{{ $uid }})"/>
                                            <polygon points="44,62 52,62 59,82 53,77 47,82" fill="url(#ribG_{{ $uid }})"/>
                                            {{-- Petite couronne royale au-dessus --}}
                                            <polygon points="27,16 30,7 34,12 38,5 42,12 46,7 49,16" fill="url(#gold_{{ $uid }})" stroke="#78350f" stroke-width="0.9"/>
                                            <rect x="27" y="16" width="22" height="3" rx="1" fill="#b45309"/>
                                            {{-- Couronne de laurier vectorielle --}}
                                            <path d="M18,60 C11,50 11,34 21,24" fill="none" stroke="#92400e" stroke-width="2" stroke-linecap="round"/>
                                            <path d="M58,60 C65,50 65,34 55,24" fill="none" stroke="#92400e" stroke-width="2" stroke-linecap="round"/>
                                            <ellipse cx="14" cy="48" rx="3.2" ry="1.6" transform="rotate(-35 14 48)" fill="#d4af37"/>
                                            <ellipse cx="14" cy="39" rx="3.2" ry="1.6" transform="rotate(-15 14 39)" fill="#d4af37"/>
                                            <ellipse cx="17" cy="30" rx="3.2" ry="1.6" transform="rotate(15 17 30)" fill="#d4af37"/>
                                            <ellipse cx="62" cy="48" rx="3.2" ry="1.6" transform="rotate(35 62 48)" fill="#d4af37"/>
                                            <ellipse cx="62" cy="39" rx="3.2" ry="1.6" transform="rotate(15 62 39)" fill="#d4af37"/>
                                            <ellipse cx="59" cy="30" rx="3.2" ry="1.6" transform="rotate(-15 59 30)" fill="#d4af37"/>
                                            {{-- Disque médaille OR --}}
                                            <circle cx="38" cy="45" r="20" fill="url(#gold_{{ $uid }})" stroke="#78350f" stroke-width="1.4"/>
                                            <circle cx="38" cy="45" r="16" fill="none" stroke="#fef9c3" stroke-width="1"/>
                                            <text x="38" y="49" text-anchor="middle" font-size="13" font-weight="bold" fill="#451a03">{{ $rankShort }}</text>
                                        </svg>
                                    @elseif($rang === 2)
                                        {{-- 2e : Médaille ARGENT satinée, couronne de laurier, ruban argent --}}
                                        <svg width="68" height="76" viewBox="0 0 68 76" xmlns="http://www.w3.org/2000/svg">
                                            <defs>
                                                <linearGradient id="silv_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#ffffff"/>
                                                    <stop offset="50%" stop-color="#cbd5e1"/>
                                                    <stop offset="100%" stop-color="#64748b"/>
                                                </linearGradient>
                                            </defs>
                                            <polygon points="22,55 29,55 26,74 21,69 16,74" fill="#64748b"/>
                                            <polygon points="39,55 46,55 52,74 47,69 42,74" fill="#64748b"/>
                                            <path d="M16,52 C10,43 10,29 19,20" fill="none" stroke="#475569" stroke-width="1.8" stroke-linecap="round"/>
                                            <path d="M52,52 C58,43 58,29 49,20" fill="none" stroke="#475569" stroke-width="1.8" stroke-linecap="round"/>
                                            <circle cx="34" cy="38" r="17.5" fill="url(#silv_{{ $uid }})" stroke="#475569" stroke-width="1.3"/>
                                            <circle cx="34" cy="38" r="14" fill="none" stroke="#ffffff" stroke-width="0.9"/>
                                            <text x="34" y="42" text-anchor="middle" font-size="11.5" font-weight="bold" fill="#0f172a">{{ $rankShort }}</text>
                                        </svg>
                                    @else
                                        {{-- 3e : Médaille BRONZE cuivrée, couronne de laurier, ruban bronze --}}
                                        <svg width="68" height="76" viewBox="0 0 68 76" xmlns="http://www.w3.org/2000/svg">
                                            <defs>
                                                <linearGradient id="brz_{{ $uid }}" x1="0%" y1="0%" x2="100%" y2="100%">
                                                    <stop offset="0%" stop-color="#fed7aa"/>
                                                    <stop offset="50%" stop-color="#c2410c"/>
                                                    <stop offset="100%" stop-color="#7c2d12"/>
                                                </linearGradient>
                                            </defs>
                                            <polygon points="22,55 29,55 26,74 21,69 16,74" fill="#9a3412"/>
                                            <polygon points="39,55 46,55 52,74 47,69 42,74" fill="#9a3412"/>
                                            <path d="M16,52 C10,43 10,29 19,20" fill="none" stroke="#7c2d12" stroke-width="1.8" stroke-linecap="round"/>
                                            <path d="M52,52 C58,43 58,29 49,20" fill="none" stroke="#7c2d12" stroke-width="1.8" stroke-linecap="round"/>
                                            <circle cx="34" cy="38" r="17.5" fill="url(#brz_{{ $uid }})" stroke="#7c2d12" stroke-width="1.3"/>
                                            <circle cx="34" cy="38" r="14" fill="none" stroke="#ffedd5" stroke-width="0.9"/>
                                            <text x="34" y="42" text-anchor="middle" font-size="11.5" font-weight="bold" fill="#ffffff">{{ $rankShort }}</text>
                                        </svg>
                                    @endif
                                </td>
                            @endif

                            <td class="name-cell">
                                <div class="award-kicker">{{ $isEn ? 'PROUDLY AWARDED TO' : 'DÉCERNÉ AVEC HONNEUR À' }}</div>
                                <div class="student-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>
                                <div class="student-sub-meta">
                                    {{ $isEn ? 'Class :' : 'Classe :' }} <strong>{{ $classeName }}</strong>
                                    @if(!empty($st->MATRICULE))
                                        &nbsp;&bull;&nbsp; {{ $isEn ? 'Reg. No:' : 'Matricule :' }} <strong>{{ $st->MATRICULE }}</strong>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </table>

                    {{-- 4. FORMULE OFFICIELLE DU CONSEIL (FR & EN) --}}
                    <div class="official-citation">
                        @if($isEn)
                            In light of the minutes from the class council meeting, the Honor Roll is awarded to the student
                            <strong>{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                            of <strong>{{ $classeName }}</strong>
                            for his/her excellent work, assiduity and good conduct during <strong>{{ $termLabel }}</strong>
                            of the <strong>{{ $hdr['academic_year'] }}</strong> school year.
                        @else
                            Vu le procès-verbal du conseil de classe, le Tableau d'honneur est décerné à l'élève
                            <strong>{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                            de la classe de <strong>{{ $classeName }}</strong>
                            pour son bon travail, son assiduité et sa bonne conduite au titre de <strong>{{ $termLabel }}</strong>
                            de l'année scolaire <strong>{{ $hdr['academic_year'] }}</strong>.
                        @endif
                    </div>

                    {{-- Fleuron séparateur --}}
                    <div class="fleuron-wrap">
                        <svg width="140" height="8" viewBox="0 0 140 8" xmlns="http://www.w3.org/2000/svg">
                            <line x1="0" y1="4" x2="56" y2="4" stroke="#cbd5e1" stroke-width="0.7"/>
                            <polygon points="70,1 74,4 70,7 66,4" fill="{{ $cPrimary }}"/>
                            <line x1="84" y1="4" x2="140" y2="4" stroke="#cbd5e1" stroke-width="0.7"/>
                        </svg>
                    </div>

                    {{-- 5. GRILLE RÉSULTATS EN VERRE GIVRÉ --}}
                    <table class="stats-glass-table">
                        <tr>
                            <td class="stat-glass-cell">
                                <div class="stat-lbl">{{ $isEn ? 'Class' : 'Classe' }}</div>
                                <div class="stat-val">{{ $classeName }}</div>
                            </td>
                            <td class="stat-glass-cell">
                                <div class="stat-lbl">{{ $isEn ? 'Period' : 'Période' }}</div>
                                <div class="stat-val" style="font-size:9pt;">{{ $termLabel }}</div>
                            </td>
                            <td class="stat-glass-cell">
                                <div class="stat-lbl">{{ $isEn ? 'Average' : 'Moyenne' }}</div>
                                <div class="stat-val" style="color:{{ $cDark }};">{{ number_format($moy, 2, ',', ' ') }} / 20</div>
                            </td>
                            <td class="stat-glass-cell">
                                <div class="stat-lbl">{{ $isEn ? 'Rank' : 'Rang' }}</div>
                                <div class="stat-val">{{ $rankShort }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif</div>
                            </td>
                            <td class="stat-glass-cell">
                                <div class="stat-lbl">{{ $isEn ? 'Grade' : 'Mention' }}</div>
                                <div class="stat-val" style="font-size:8.2pt; text-transform:uppercase; color:{{ $cPrimary }};">{{ $mention }}</div>
                            </td>
                        </tr>
                    </table>

                    {{-- 6. SIGNATURES OFFICIELLES (espace libre pour cachet et signature) --}}
                    <table class="footer-table">
                        <tr>
                            <td class="footer-sig-col">
                                <div class="sig-title">{{ $isEn ? 'The Class Master' : 'Le Professeur Principal' }}</div>
                                <div style="height: 11mm;"></div>
                                @if(!empty($profName))
                                    <div style="font-size:7pt; color:#334155; font-weight:700;">{{ $profName }}</div>
                                @endif
                            </td>
                            <td class="footer-center-col">
                                <div class="date-pill">
                                    {{ $isEn ? (!empty($hdr['city']) ? 'Done at ' . $hdr['city'] . ', on ' : 'Done on ') : (!empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ') }}{{ date('d/m/Y') }}
                                </div>
                            </td>
                            <td class="footer-sig-col">
                                <div class="sig-title">{{ \App\Services\DocumentLangService::translateHeadTitle($headTitle, $isEn) }}</div>
                                <div style="height: 11mm;"></div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
@empty
    <div style="text-align:center; padding:60px 20px; color:#64748b;">
        <h2 style="font-size:16pt; margin-bottom:8px;">Aucun élève éligible au Tableau d'Honneur</h2>
        <p style="font-size:10pt;">Seuls les élèves ayant obtenu une moyenne supérieure ou égale à 14,00/20 (sans blâme ni exclusion) figurent sur le Tableau d'Honneur de classe.</p>
    </div>
@endforelse

</body>
</html>
