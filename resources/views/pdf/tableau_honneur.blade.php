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
        'blue'   => '#3b82f6',
        'indigo' => '#6366f1',
        'purple' => '#a855f7',
        'rose'   => '#f43f5e',
        'orange' => '#f97316',
        'amber'  => '#f59e0b',
        'cyan'   => '#06b6d4',
        'slate'  => '#64748b',
        'teal'   => '#14b8a6',
        default  => '#10b981',
    };
@endphp
<title>Tableau d'Honneur — {{ $hdr['school_name_fr'] }}</title>
<style>
    @page {
        size: A4 landscape;
        margin: 4mm;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
    }
    body {
        background-color: #09132c;
        color: #ffffff;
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
        border-bottom: 2px solid #d4af37;
    }
    .print-btn {
        background: #d4af37;
        color: #09132c;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 900;
        font-size: 11px;
        text-transform: uppercase;
        cursor: pointer;
    }

    .page-certificate {
        width: 100%;
        background: #0e1c3f;
        padding: 3.5mm;
        page-break-after: always;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    .gold-frame-outer {
        border: 2.2px solid #d4af37;
        padding: 1.8mm;
        background: #0e1c3f;
    }
    .gold-frame-inner {
        border: 1px solid #b58d28;
        padding: 3.5mm 6mm 3mm 6mm;
        background: #10214a;
        position: relative;
    }

    /* En-tête bilingue intégré sur fond bleu nuit */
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
        font-size: 5.2pt;
        line-height: 1.2;
        color: #e2e8f0;
    }
    .hdr-side strong {
        color: #ffffff;
        font-size: 5.7pt;
        letter-spacing: 0.2px;
    }
    .hdr-center {
        width: 22%;
        text-align: center;
        vertical-align: top;
        padding: 0 2mm;
    }
    .logo-ring {
        width: 15mm;
        height: 15mm;
        border-radius: 50%;
        border: 1.5px dashed #d4af37;
        margin: 0 auto 1mm auto;
        padding: 1mm;
        background: #ffffff;
        text-align: center;
        overflow: hidden;
    }
    .logo-ring img {
        width: 12.5mm;
        height: 12.5mm;
        object-fit: contain;
        display: block;
        margin: 0 auto;
    }
    .center-school-name {
        font-size: 6pt;
        font-weight: 900;
        color: #f5d061;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        line-height: 1.15;
    }
    .cm-flag-bar {
        width: 18mm;
        margin: 1mm auto 0 auto;
        border-collapse: collapse;
    }
    .cm-flag-bar td {
        height: 1.1mm;
        width: 33.33%;
    }

    /* Grand Titre Or */
    .main-title-wrap {
        text-align: center;
        margin: 1.5mm 0 1mm 0;
    }
    .main-title {
        font-size: 23pt;
        font-weight: 900;
        letter-spacing: 3.5px;
        text-transform: uppercase;
        color: #e6c15a;
    }
    .sub-congrats {
        font-size: 8.5pt;
        font-weight: 800;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: #cbd5e1;
        margin-top: 0.5mm;
    }
    .gold-rule {
        width: 55%;
        height: 0.6px;
        background: #b58d28;
        margin: 1.2mm auto;
    }

    /* Distinction Top 3 */
    .podium-wrap {
        text-align: center;
        margin: 1mm 0;
    }
    .podium-badge {
        display: inline-block;
        padding: 1mm 5mm;
        border-radius: 999px;
        font-size: 7.8pt;
        font-weight: 900;
        letter-spacing: 1px;
        text-transform: uppercase;
    }
    .podium-1 { background: #d4af37; color: #09132c; border: 1.5px solid #fef08a; }
    .podium-2 { background: #cbd5e1; color: #0f172a; border: 1.5px solid #ffffff; }
    .podium-3 { background: #c2410c; color: #ffffff; border: 1.5px solid #fdba74; }

    .award-label {
        text-align: center;
        font-size: 7.2pt;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #94a3b8;
        margin-top: 1mm;
    }
    .student-name {
        text-align: center;
        font-size: 20pt;
        font-weight: 900;
        font-style: italic;
        color: #ffffff;
        letter-spacing: 0.8px;
        margin: 1mm auto 1.2mm auto;
        padding-bottom: 1mm;
        border-bottom: 1.2px solid #d4af37;
        width: 78%;
    }

    .official-citation {
        text-align: center;
        font-size: 8.4pt;
        line-height: 1.4;
        color: #e2e8f0;
        width: 88%;
        margin: 1.2mm auto 2.5mm auto;
    }
    .official-citation strong {
        color: #f5d061;
    }

    /* Tableau central des résultats encadré Or */
    .stats-box-table {
        width: 78%;
        margin: 1.5mm auto 2.5mm auto;
        border-collapse: collapse;
        border: 1.2px solid #d4af37;
        background: #0d1a3a;
    }
    .stats-box-table td {
        width: 20%;
        text-align: center;
        padding: 2mm 2.5mm;
        border-right: 1px solid #b58d28;
        vertical-align: middle;
    }
    .stats-box-table td:last-child {
        border-right: none;
    }
    .stat-lbl {
        font-size: 6.2pt;
        font-weight: 800;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #94a3b8;
    }
    .stat-val {
        font-size: 10.5pt;
        font-weight: 900;
        color: #ffffff;
        margin-top: 0.6mm;
    }
    .stat-val-gold {
        color: #f5d061;
    }

    /* Bas de page : Professeur Principal | Sceau Étoile & Date | Principal */
    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 2mm;
    }
    .footer-sig-col {
        width: 36%;
        text-align: center;
        vertical-align: bottom;
        padding: 0 5mm;
    }
    .footer-seal-col {
        width: 28%;
        text-align: center;
        vertical-align: middle;
    }
    .sig-title {
        font-size: 8pt;
        font-weight: 800;
        color: #ffffff;
        margin-bottom: 9mm;
    }
    .sig-line {
        border-top: 0.8px solid #d4af37;
        padding-top: 0.8mm;
        font-size: 6.5pt;
        color: #94a3b8;
    }
    .star-seal {
        width: 15mm;
        height: 15mm;
        border-radius: 50%;
        border: 2px solid #d4af37;
        background: #0e1c3f;
        color: #f5d061;
        margin: 0 auto 1mm auto;
        font-size: 14pt;
        line-height: 13.5mm;
        font-weight: 900;
    }
    .date-text {
        font-size: 7.2pt;
        color: #cbd5e1;
    }
    .theme-dot-bar {
        height: 1.2mm;
        background: {{ $accentHex }};
        margin-top: 1.5mm;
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
            $mainTitle = $isEn ? "EXCELLENCE HONOR ROLL" : "TABLEAU D'EXCELLENCE";
            $congrats  = $isEn ? "SPECIAL COMMENDATION" : "PRIX D'EXCELLENCE & FÉLICITATIONS";
            $mention   = $isEn ? "Excellence" : "Prix d'Excellence";
        } elseif ($moy >= 16.00) {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $congrats  = $isEn ? "CONGRATULATIONS" : "FÉLICITATIONS";
            $mention   = $isEn ? "Congratulations" : "Félicitations";
        } elseif ($moy >= 14.00) {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $congrats  = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $mention   = $isEn ? "Honor Roll" : "Tableau d'Honneur";
        } else {
            $mainTitle = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $congrats  = $isEn ? "ENCOURAGEMENTS" : "ENCOURAGEMENTS";
            $mention   = $isEn ? "Encouragements" : "Encouragements";
        }

        $podiumBadge = match ($rang) {
            1 => $isEn ? "1ST IN CLASS — GOLD LAUREATE" : "1er DE LA CLASSE — LAURÉAT D'OR",
            2 => $isEn ? "2ND IN CLASS — SILVER LAUREATE" : "2ème DE LA CLASSE — LAURÉAT D'ARGENT",
            3 => $isEn ? "3RD IN CLASS — BRONZE LAUREATE" : "3ème DE LA CLASSE — LAURÉAT DE BRONZE",
            default => null,
        };

        $profName = null;
        if (is_object($cl) && isset($cl->professeurPrincipal)) {
            $profName = $cl->professeurPrincipal->name ?? null;
        }
    @endphp

    <div class="page-certificate">
        <div class="gold-frame-outer">
            <div class="gold-frame-inner">

                {{-- 1. EN-TÊTE BILINGUE OFFICIEL + LOGO & DRAPEAU --}}
                <table class="hdr-table">
                    <tr>
                        <td class="hdr-side">
                            <strong>RÉPUBLIQUE DU CAMEROUN</strong><br>
                            <em>Paix – Travail – Patrie</em><br>
                            {{ $hdr['ministry_fr'] }}<br>
                            @if(!empty($hdr['region_fr']))
                                {{ $hdr['regional_prefix_fr'] }} {{ $hdr['region_fr'] }}<br>
                            @endif
                            @if(!empty($hdr['dept_fr']))
                                DÉLÉGATION DÉPARTEMENTALE {{ $hdr['dept_fr'] }}<br>
                            @endif
                            <strong>{{ $hdr['school_name_fr'] }}</strong><br>
                            @if(!empty($hdr['contacts'])) Tél : {{ $hdr['contacts'] }} @endif
                            @if(!empty($hdr['code'])) | Matricule : {{ $hdr['code'] }} @endif
                            <br>Année Scolaire <strong>{{ $hdr['academic_year'] }}</strong>
                        </td>

                        <td class="hdr-center">
                            <div class="logo-ring">
                                @if(!empty($hdr['logo_src']))
                                    <img src="{{ $hdr['logo_src'] }}" alt="Logo">
                                @else
                                    <div style="font-size:6pt; font-weight:900; color:#0e1c3f; line-height:12mm;">LOGO</div>
                                @endif
                            </div>
                            <div class="center-school-name">{{ $isEn ? $hdr['school_name_en'] : $hdr['school_name_fr'] }}</div>
                            <table class="cm-flag-bar">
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
                            @if(!empty($hdr['region_en']))
                                {{ $hdr['regional_prefix_en'] }} {{ $hdr['region_en'] }}<br>
                            @endif
                            @if(!empty($hdr['dept_en']))
                                DIVISIONAL DELEGATION OF {{ $hdr['dept_en'] }}<br>
                            @endif
                            <strong>{{ $hdr['school_name_en'] }}</strong><br>
                            @if(!empty($hdr['contacts'])) Tel: {{ $hdr['contacts'] }} @endif
                            @if(!empty($hdr['code'])) | Matricule : {{ $hdr['code'] }} @endif
                            <br>School Year <strong>{{ $hdr['academic_year'] }}</strong>
                        </td>
                    </tr>
                </table>

                {{-- 2. GRAND TITRE & DISTINCTION --}}
                <div class="main-title-wrap">
                    <div class="main-title">{{ $mainTitle }}</div>
                    <div class="sub-congrats">— {{ $congrats }} —</div>
                </div>
                <div class="gold-rule"></div>

                @if($podiumBadge)
                    <div class="podium-wrap">
                        <span class="podium-badge podium-{{ $rang }}">★ {{ $podiumBadge }} ★</span>
                    </div>
                @endif

                <div class="award-label">{{ $isEn ? 'PROUDLY AWARDED TO' : 'DÉCERNÉ AVEC FIERTÉ À' }}</div>
                <div class="student-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>

                {{-- 3. FORMULE OFFICIELLE DU CONSEIL DE CLASSE (FR & EN) --}}
                <div class="official-citation">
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

                {{-- 4. GRILLE DES RÉSULTATS ENCADRÉE OR --}}
                <table class="stats-box-table">
                    <tr>
                        <td>
                            <div class="stat-lbl">{{ $isEn ? 'Class' : 'Classe' }}</div>
                            <div class="stat-val">{{ $classeName }}</div>
                        </td>
                        <td>
                            <div class="stat-lbl">{{ $isEn ? 'Period' : 'Période' }}</div>
                            <div class="stat-val">{{ $termLabel }}</div>
                        </td>
                        <td>
                            <div class="stat-lbl">{{ $isEn ? 'Average' : 'Moyenne' }}</div>
                            <div class="stat-val stat-val-gold">{{ number_format($moy, 2, ',', ' ') }} / 20</div>
                        </td>
                        <td>
                            <div class="stat-lbl">{{ $isEn ? 'Rank' : 'Rang' }}</div>
                            <div class="stat-val">
                                {{ \App\Services\DocumentLangService::formatRank($rang, $isEn) }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif
                            </div>
                        </td>
                        <td>
                            <div class="stat-lbl">{{ $isEn ? 'Grade' : 'Mention' }}</div>
                            <div class="stat-val stat-val-gold" style="font-size:8.5pt; text-transform:uppercase;">{{ $mention }}</div>
                        </td>
                    </tr>
                </table>

                {{-- 5. SIGNATURES (PROFESSEUR PRINCIPAL | SCEAU ÉTOILE & DATE | CHEF D'ÉTABLISSEMENT) --}}
                <table class="footer-table">
                    <tr>
                        <td class="footer-sig-col">
                            <div class="sig-title">{{ $isEn ? 'The Class Master' : 'Le Professeur Principal' }}</div>
                            <div class="sig-line">{{ $profName ?: ($isEn ? 'Name and signature' : 'Nom et signature') }}</div>
                        </td>
                        <td class="footer-seal-col">
                            <div class="star-seal">★</div>
                            <div class="date-text">
                                {{ $isEn ? (!empty($hdr['city']) ? 'Done at ' . $hdr['city'] . ', on ' : 'Done on ') : (!empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ') }}{{ date('d/m/Y') }}
                            </div>
                        </td>
                        <td class="footer-sig-col">
                            <div class="sig-title">{{ \App\Services\DocumentLangService::translateHeadTitle($headTitle, $isEn) }}</div>
                            <div class="sig-line">{{ $isEn ? 'Name, signature and stamp' : 'Nom, signature et cachet' }}</div>
                        </td>
                    </tr>
                </table>

                <div class="theme-dot-bar"></div>
            </div>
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
