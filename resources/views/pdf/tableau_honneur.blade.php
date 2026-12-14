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
    $themeDark = match ($themeKey) {
        'blue'   => '#1e3a8a',
        'indigo' => '#312e81',
        'purple' => '#581c87',
        'rose'   => '#881337',
        'orange' => '#9a3412',
        'amber'  => '#78350f',
        'cyan'   => '#155e75',
        'slate'  => '#1e293b',
        'teal'   => '#115e59',
        default  => '#064e3b',
    };
    $goldMain = '#b48322';
    $goldSoft = '#dec27c';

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
        background-color: #f1f5f9;
        color: #0f172a;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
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
        height: 209.5mm;
        position: relative;
        overflow: hidden;
        background-color: #ffffff;
        page-break-after: always;
        margin: 0 auto;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    /* Fond aquarelle clair pré-dimensionné A4 paysage (aucune déformation, aucune surcharge) */
    .bg-photo {
        position: absolute;
        top: 0;
        left: 0;
        width: 297mm;
        height: 209.5mm;
        z-index: 0;
    }

    /* Double fine bordure extérieure élégante uniquement */
    .frame-outer {
        position: absolute;
        top: 6mm;
        left: 6mm;
        width: 285mm;
        height: 197.5mm;
        border: 1.5pt solid {{ $goldMain }};
        z-index: 1;
    }
    .frame-inner {
        position: absolute;
        top: 8.2mm;
        left: 8.2mm;
        width: 280.6mm;
        height: 193.1mm;
        border: 0.6pt solid {{ $themeDark }};
        z-index: 1;
    }
    .corner-dot {
        position: absolute;
        width: 2.4mm;
        height: 2.4mm;
        background-color: {{ $goldMain }};
        z-index: 2;
    }
    .c-tl { top: 4.8mm; left: 4.8mm; }
    .c-tr { top: 4.8mm; left: 289.8mm; }
    .c-bl { top: 202.3mm; left: 4.8mm; }
    .c-br { top: 202.3mm; left: 289.8mm; }

    .content-layer {
        position: relative;
        z-index: 3;
        padding: 13mm 17mm 10mm 17mm;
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
        max-height: 17mm;
        max-width: 26mm;
        width: auto;
        height: auto;
        display: block;
        margin: 0 auto;
    }
    .school-center-label {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 6.4pt;
        font-weight: bold;
        color: {{ $themeDark }};
        text-transform: uppercase;
        letter-spacing: 0.6px;
        line-height: 1.2;
    }

    .hdr-rule {
        width: 100%;
        height: 0.6pt;
        background-color: {{ $goldSoft }};
        margin-top: 4mm;
        margin-bottom: 10mm;
    }

    /* 2. Composition éditoriale asymétrique (respiration, originalité, zéro surcharge) */
    .editorial-table {
        width: 100%;
        height: 106mm;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .col-narrative {
        width: 62%;
        text-align: left;
        vertical-align: middle;
        padding-right: 11mm;
    }
    .col-divider {
        width: 1%;
        border-left: 0.8pt solid {{ $goldSoft }};
    }
    .col-showcase {
        width: 37%;
        text-align: center;
        vertical-align: middle;
        padding-left: 8mm;
    }

    .eyebrow {
        font-size: 7.5pt;
        font-weight: bold;
        letter-spacing: 2.4px;
        text-transform: uppercase;
        color: {{ $themeDark }};
    }
    .main-title {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 27.5pt;
        font-weight: bold;
        letter-spacing: 1.6px;
        text-transform: uppercase;
        color: #0f172a;
        line-height: 1.08;
        margin-top: 1.8mm;
    }
    .title-accent-table {
        border-collapse: collapse;
        margin-top: 2.5mm;
        margin-bottom: 2.5mm;
    }
    .sub-distinction {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-style: italic;
        font-size: 11pt;
        color: {{ $goldMain }};
        letter-spacing: 0.3px;
    }

    .award-kicker {
        font-size: 7.6pt;
        font-weight: bold;
        letter-spacing: 2.2px;
        text-transform: uppercase;
        color: #64748b;
        margin-top: 7mm;
    }
    .student-name {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 22.5pt;
        font-weight: bold;
        font-style: italic;
        color: {{ $themeDark }};
        line-height: 1.15;
        margin-top: 1.2mm;
    }

    .citation-text {
        font-size: 9.2pt;
        line-height: 1.62;
        color: #334155;
        margin-top: 4.5mm;
    }
    .citation-text strong {
        color: #0f172a;
        font-weight: bold;
    }

    /* Colonne droite : Sceau Tourbillon Doré (Top 3) / Sceau Rang & Moyenne */
    .swirl-img {
        width: 36mm;
        height: 36mm;
        display: block;
        margin: 0 auto 2mm auto;
    }
    .podium-tag {
        font-size: 7pt;
        font-weight: bold;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: {{ $goldMain }};
        margin-bottom: 4.5mm;
    }

    .rank-seal-classic {
        margin: 0 auto 4.5mm auto;
        padding: 3mm 0;
        width: 44mm;
        border-top: 0.8pt solid {{ $goldMain }};
        border-bottom: 0.8pt solid {{ $goldMain }};
    }
    .rank-seal-lbl {
        font-size: 6.5pt;
        font-weight: bold;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #64748b;
    }
    .rank-seal-val {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 24pt;
        font-weight: bold;
        color: {{ $goldMain }};
        line-height: 1.1;
        margin-top: 0.8mm;
    }
    .rank-seal-of {
        font-size: 7.5pt;
        color: #475569;
        margin-top: 0.5mm;
    }

    .avg-spotlight-lbl {
        font-size: 6.8pt;
        font-weight: bold;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: #64748b;
    }
    .avg-spotlight-val {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 19pt;
        font-weight: bold;
        color: #0f172a;
        margin-top: 0.8mm;
    }
    .avg-spotlight-val span {
        font-size: 11pt;
        color: {{ $goldMain }};
    }

    .meta-mini-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4.5mm;
    }
    .meta-mini-table td {
        width: 50%;
        text-align: center;
        vertical-align: top;
        padding: 1mm 2mm;
    }
    .meta-mini-lbl {
        font-size: 6.2pt;
        font-weight: bold;
        letter-spacing: 1.4px;
        text-transform: uppercase;
        color: #64748b;
    }
    .meta-mini-val {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 9.5pt;
        font-weight: bold;
        color: {{ $themeDark }};
        margin-top: 0.8mm;
    }

    /* 3. Zone Signatures & Cachet (très claire, sans aucune mention parasite) */
    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 14mm;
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
        font-size: 8.5pt;
        font-weight: bold;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: {{ $themeDark }};
    }
    .date-line {
        font-family: 'DejaVu Serif', Georgia, serif;
        font-size: 8.5pt;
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

<div class="no-print no-print-bar">
    <div>
        <strong>Tableaux d'Honneur — {{ $hdr['school_name_fr'] }}</strong>
        <span style="color:#64748b;font-size:11px;margin-left:10px;">({{ $items->count() }} diplôme(s))</span>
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
            $subTitle  = $isEn ? "Class Council Honor Roll" : "Mention Tableau d'Honneur";
            $mention   = $isEn ? "Honor Roll" : "Tableau d'Honneur";
        } else {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $subTitle  = $isEn ? "With Council Encouragements" : "Avec Encouragements du Conseil";
            $mention   = $isEn ? "Encouragements" : "Encouragements";
        }

        $rankShort = \App\Services\DocumentLangService::formatRank($rang, $isEn);
        $swirlBadgeSrc = in_array($rang, [1, 2, 3], true) ? ($swirlBadges[$rankShort] ?? '') : '';
        $profName = (is_object($cl) && isset($cl->professeurPrincipal)) ? ($cl->professeurPrincipal->name ?? null) : null;
    @endphp

    <div class="page-certificate">
        @if($bgSrc)
            <img src="{{ $bgSrc }}" class="bg-photo" alt="" />
        @endif

        {{-- Double fine bordure extérieure --}}
        <div class="frame-outer"></div>
        <div class="frame-inner"></div>
        <div class="corner-dot c-tl"></div>
        <div class="corner-dot c-tr"></div>
        <div class="corner-dot c-bl"></div>
        <div class="corner-dot c-br"></div>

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
                        <div class="eyebrow">
                            {{ $isEn ? 'ACADEMIC DISTINCTION' : 'DISTINCTION ACADÉMIQUE' }} &bull; {{ mb_strtoupper($termLabel, 'UTF-8') }} &bull; {{ $hdr['academic_year'] }}
                        </div>
                        <div class="main-title">{{ $mainTitle }}</div>

                        <table class="title-accent-table">
                            <tr>
                                <td style="width:32mm; height:1.8pt; background-color:{{ $goldMain }};"></td>
                                <td style="width:2.5mm;"></td>
                                <td style="width:10mm; height:1.8pt; background-color:{{ $themeDark }};"></td>
                            </tr>
                        </table>

                        <div class="sub-distinction">{{ $subTitle }}</div>

                        <div class="award-kicker">{{ $isEn ? 'PROUDLY AWARDED TO' : 'DÉCERNÉ AVEC FIERTÉ À' }}</div>
                        <div class="student-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>

                        <div class="citation-text">
                            @if($isEn)
                                In light of the minutes from the class council meeting, the Honor Roll is awarded to
                                <strong>{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                                of <strong>{{ $classeName }}</strong>
                                @if(!empty($st->MATRICULE)) (Reg. No: <strong>{{ $st->MATRICULE }}</strong>) @endif
                                for outstanding academic performance, assiduity and exemplary conduct during
                                <strong>{{ $termLabel }}</strong> of the <strong>{{ $hdr['academic_year'] }}</strong> school year.
                            @else
                                Vu le procès-verbal du conseil de classe, le présent Tableau d'honneur est décerné à
                                <strong>{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</strong>
                                de la classe de <strong>{{ $classeName }}</strong>
                                @if(!empty($st->MATRICULE)) (Matricule : <strong>{{ $st->MATRICULE }}</strong>) @endif
                                pour l'excellence de ses résultats, son assiduité et sa conduite exemplaire au titre de
                                <strong>{{ $termLabel }}</strong> de l'année scolaire <strong>{{ $hdr['academic_year'] }}</strong>.
                            @endif
                        </div>
                    </td>

                    <td class="col-divider"></td>

                    {{-- Colonne Droite : Tourbillon Doré (Top 3) / Rang + Résultats Clés --}}
                    <td class="col-showcase">
                        @if(in_array($rang, [1, 2, 3], true) && !empty($swirlBadgeSrc))
                            <img src="{{ $swirlBadgeSrc }}" class="swirl-img" alt="{{ $rankShort }}" />
                            <div class="podium-tag">
                                {{ $isEn ? 'CLASS RANK' : 'RANG DE CLASSE' }} : {{ $rankShort }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif
                            </div>
                        @else
                            <div class="rank-seal-classic">
                                <div class="rank-seal-lbl">{{ $isEn ? 'CLASS RANK' : 'RANG' }}</div>
                                <div class="rank-seal-val">{{ $rankShort }}</div>
                                @if(!empty($item['total_eleves']))
                                    <div class="rank-seal-of">{{ $isEn ? 'out of ' : 'sur ' }}{{ $item['total_eleves'] }} {{ $isEn ? 'students' : 'élèves' }}</div>
                                @endif
                            </div>
                        @endif

                        <div class="avg-spotlight-lbl">{{ $isEn ? 'General Average' : 'Moyenne Générale' }}</div>
                        <div class="avg-spotlight-val">
                            {{ number_format($moy, 2, ',', ' ') }} <span>/ 20</span>
                        </div>

                        <table class="meta-mini-table">
                            <tr>
                                <td>
                                    <div class="meta-mini-lbl">{{ $isEn ? 'Class' : 'Classe' }}</div>
                                    <div class="meta-mini-val">{{ $classeName }}</div>
                                </td>
                                <td>
                                    <div class="meta-mini-lbl">{{ $isEn ? 'Distinction' : 'Mention' }}</div>
                                    <div class="meta-mini-val">{{ $mention }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            {{-- 3. SIGNATURES & ZONE CACHET CLAIRE (ZÉRO MENTION PARASITE) --}}
            <table class="footer-table">
                <tr>
                    <td class="footer-sig-col">
                        <div class="sig-role">{{ $isEn ? 'The Class Master' : 'Le Professeur Principal' }}</div>
                        <div style="height: 15mm;"></div>
                        @if(!empty($profName))
                            <div style="font-size:7.8pt; color:#334155; font-weight:bold;">{{ $profName }}</div>
                        @endif
                    </td>
                    <td class="footer-date-col">
                        <div class="date-line">
                            {{ $isEn ? (!empty($hdr['city']) ? 'Done at ' . $hdr['city'] . ', on ' : 'Done on ') : (!empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ') }}{{ date('d/m/Y') }}
                        </div>
                    </td>
                    <td class="footer-sig-col">
                        <div class="sig-role">{{ \App\Services\DocumentLangService::translateHeadTitle($headTitle, $isEn) }}</div>
                        <div style="height: 15mm;"></div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
@empty
    <div style="text-align:center; padding:60px 20px; color:#334155;">
        <h2 style="font-size:16pt; margin-bottom:8px;">Aucun élève éligible au Tableau d'Honneur</h2>
        <p style="font-size:10pt;">Seuls les élèves ayant obtenu une moyenne supérieure ou égale à 14,00/20 (sans blâme ni exclusion) figurent sur le Tableau d'Honneur de classe.</p>
    </div>
@endforelse

</body>
</html>
