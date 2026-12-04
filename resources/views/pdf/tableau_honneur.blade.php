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
    $themePalette = match ($themeKey) {
        'blue'   => ['primary' => '#1d4ed8', 'dark' => '#1e3a8a', 'soft' => '#eff6ff', 'border' => '#93c5fd'],
        'indigo' => ['primary' => '#4338ca', 'dark' => '#312e81', 'soft' => '#eef2ff', 'border' => '#a5b4fc'],
        'purple' => ['primary' => '#7e22ce', 'dark' => '#581c87', 'soft' => '#faf5ff', 'border' => '#d8b4fe'],
        'rose'   => ['primary' => '#be123c', 'dark' => '#881337', 'soft' => '#fff1f2', 'border' => '#fda4af'],
        'orange' => ['primary' => '#c2410c', 'dark' => '#7c2d12', 'soft' => '#fff7ed', 'border' => '#fdba74'],
        'amber'  => ['primary' => '#b45309', 'dark' => '#78350f', 'soft' => '#fffbeb', 'border' => '#fcd34d'],
        'cyan'   => ['primary' => '#0e7490', 'dark' => '#164e63', 'soft' => '#ecfeff', 'border' => '#67e8f9'],
        'slate'  => ['primary' => '#334155', 'dark' => '#0f172a', 'soft' => '#f8fafc', 'border' => '#cbd5e1'],
        'teal'   => ['primary' => '#0f766e', 'dark' => '#134e4a', 'soft' => '#f0fdfa', 'border' => '#5eead4'],
        default  => ['primary' => '#047857', 'dark' => '#064e3b', 'soft' => '#ecfdf5', 'border' => '#6ee7b7'],
    };
    $cPrimary = $themePalette['primary'];
    $cDark    = $themePalette['dark'];
    $cSoft    = $themePalette['soft'];
    $cBorder  = $themePalette['border'];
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
        background-color: #ffffff;
        color: #1e293b;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .no-print-bar {
        background: {{ $cDark }};
        color: #ffffff;
        padding: 10px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .print-btn {
        background: {{ $cPrimary }};
        color: #ffffff;
        border: 1px solid #ffffff;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 800;
        font-size: 11px;
        text-transform: uppercase;
        cursor: pointer;
    }

    .page-certificate {
        width: 100%;
        padding: 1mm;
        background: #ffffff;
        page-break-after: always;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    /* Cadre diplomatique / "Passe d'Excellence" aux couleurs de l'établissement */
    .outer-border {
        border: 4px solid {{ $cDark }};
        padding: 2mm;
        background: {{ $cSoft }};
    }
    .mid-border {
        border: 2px solid #d97706;
        padding: 1.8mm;
        background: #ffffff;
    }
    .inner-border {
        border: 1.2px solid {{ $cBorder }};
        padding: 3mm 6.5mm 3.5mm 6.5mm;
        background: #ffffff;
        position: relative;
    }

    .pass-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.5mm;
    }
    .pass-strip td {
        padding: 1mm 3mm;
        background: {{ $cDark }};
        color: #ffffff;
        font-size: 6.8pt;
        font-weight: 800;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }
    .pass-strip .pass-right {
        text-align: right;
        color: #fde68a;
    }

    .title-banner {
        text-align: center;
        margin: 2mm auto 2mm auto;
        padding: 2.2mm 8mm;
        border-top: 2px solid {{ $cPrimary }};
        border-bottom: 2px solid {{ $cPrimary }};
        background: {{ $cSoft }};
    }
    .title-main {
        font-size: 19pt;
        font-weight: 900;
        letter-spacing: 2.8px;
        text-transform: uppercase;
        color: {{ $cDark }};
    }
    .title-distinction {
        font-size: 8.8pt;
        font-weight: 800;
        letter-spacing: 1.1px;
        text-transform: uppercase;
        color: {{ $cPrimary }};
        margin-top: 0.6mm;
    }

    /* Distinction spéciale des 3 premiers (Or / Argent / Bronze) */
    .rank-1 .mid-border { border-color: #b45309; background: #fffdf5; }
    .rank-1 .title-banner { border-top-color: #b45309; border-bottom-color: #b45309; background: #fef3c7; }
    .rank-1 .title-main { color: #92400e; }

    .rank-2 .mid-border { border-color: #64748b; background: #f8fafc; }
    .rank-2 .title-banner { border-top-color: #475569; border-bottom-color: #475569; background: #f1f5f9; }
    .rank-2 .title-main { color: #1e293b; }

    .rank-3 .mid-border { border-color: #c2410c; background: #fffaf5; }
    .rank-3 .title-banner { border-top-color: #9a3412; border-bottom-color: #9a3412; background: #ffedd5; }
    .rank-3 .title-main { color: #7c2d12; }

    .podium-pill-wrap {
        text-align: center;
        margin: 1.5mm auto 1.5mm auto;
    }
    .podium-pill {
        display: inline-block;
        padding: 1.4mm 7mm;
        border-radius: 999px;
        font-size: 9pt;
        font-weight: 900;
        letter-spacing: 1.2px;
        text-transform: uppercase;
    }
    .podium-pill-1 {
        background: #b45309;
        color: #ffffff;
        border: 2px solid #f59e0b;
    }
    .podium-pill-2 {
        background: #334155;
        color: #ffffff;
        border: 2px solid #cbd5e1;
    }
    .podium-pill-3 {
        background: #9a3412;
        color: #ffffff;
        border: 2px solid #fb923c;
    }

    .award-intro {
        text-align: center;
        font-size: 8.8pt;
        font-style: italic;
        color: #475569;
        margin: 1.5mm 0 1.2mm 0;
    }

    .recipient-block {
        text-align: center;
        padding: 1.5mm 8mm;
        margin: 1mm auto;
    }
    .recipient-name {
        font-size: 19pt;
        font-weight: 900;
        color: {{ $cDark }};
        letter-spacing: 1px;
        text-transform: uppercase;
        border-bottom: 2px solid {{ $cPrimary }};
        display: inline-block;
        padding: 0 9mm 1.2mm 9mm;
        margin-bottom: 1.8mm;
    }
    .recipient-meta {
        font-size: 9.2pt;
        color: #334155;
        font-weight: 700;
    }
    .recipient-meta span {
        color: {{ $cPrimary }};
        font-weight: 900;
    }
    .recipient-citation {
        font-size: 8.6pt;
        color: #475569;
        margin-top: 1.8mm;
        font-style: italic;
        line-height: 1.38;
    }

    .scores-table {
        width: 86%;
        margin: 2.5mm auto 2mm auto;
        border-collapse: separate;
        border-spacing: 5mm 0;
    }
    .score-badge-cell {
        width: 33.33%;
        text-align: center;
        padding: 2mm 4mm;
        background: {{ $cSoft }};
        border: 1.5px solid {{ $cPrimary }};
        border-radius: 5px;
    }
    .score-badge-label {
        font-size: 6.8pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #475569;
        letter-spacing: 0.5px;
    }
    .score-badge-val {
        font-size: 12.8pt;
        font-weight: 900;
        color: {{ $cDark }};
        margin-top: 0.5mm;
    }

    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 2.5mm;
    }
    .footer-col {
        vertical-align: top;
        text-align: center;
    }
    .date-statement {
        font-size: 8pt;
        font-style: italic;
        font-weight: 600;
        color: #475569;
        margin-bottom: 1.2mm;
    }
    .seal-circle {
        width: 21mm;
        height: 21mm;
        border-radius: 50%;
        border: 2px dashed {{ $cPrimary }};
        margin: 0 auto;
        color: {{ $cDark }};
        background: {{ $cSoft }};
        font-size: 5.8pt;
        font-weight: 900;
        text-transform: uppercase;
        text-align: center;
        line-height: 1.25;
        padding-top: 6.8mm;
    }
    .sig-role {
        font-size: 8.5pt;
        font-weight: 900;
        text-transform: uppercase;
        color: {{ $cDark }};
        margin-bottom: 11mm;
    }
    .sig-name {
        font-size: 7.5pt;
        font-weight: 700;
        color: #475569;
        border-top: 1px dashed {{ $cPrimary }};
        display: inline-block;
        padding-top: 1mm;
        min-width: 45mm;
    }

    @media print {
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
        $termLabel = $item['term_label'] ?? 'Séquence';
        $isEn = \App\Services\DocumentLangService::isEnglish($st->section ?? null, $cl, $st, $school ?? null);

        if ($moy >= 18.00) {
            $titleText = $isEn ? "EXCELLENCE AWARD" : "TABLEAU D'EXCELLENCE";
            $distinctionText = $isEn ? "Prize of Excellence & Special Commendation" : "Prix d'Excellence & Félicitations Spéciales";
            $mentionLabel = $isEn ? "Excellence Award" : "Prix d'Excellence";
        } elseif ($moy >= 16.00) {
            $titleText = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $distinctionText = $isEn ? "With Class Council Congratulations" : "Avec Félicitations du Conseil de Classe";
            $mentionLabel = $isEn ? 'Congratulations' : 'Félicitations';
        } elseif ($moy >= 14.00) {
            $titleText = $isEn ? "HONOR ROLL" : "TABLEAU D'HONNEUR";
            $distinctionText = $isEn ? "Class Council Honor Roll" : "Avec Tableau d'Honneur du Conseil de Classe";
            $mentionLabel = $isEn ? "Honor Roll" : "Tableau d'Honneur";
        } else {
            $titleText = $isEn ? "ENCOURAGEMENT AWARD" : "TABLEAU D'ENCOURAGEMENT";
            $distinctionText = $isEn ? "With Class Council Encouragements" : "Avec Encouragements du Conseil de Classe";
            $mentionLabel = $isEn ? 'Encouragements' : 'Encouragements';
        }

        $rankClass = in_array($rang, [1, 2, 3], true) ? "rank-{$rang}" : 'rank-other';
        $podiumBadge = match ($rang) {
            1 => $isEn ? "1ST IN CLASS — GOLD LAUREATE (TOP STUDENT)" : "1er DE LA CLASSE — LAURÉAT D'OR (MAJOR)",
            2 => $isEn ? "2ND IN CLASS — SILVER LAUREATE" : "2ème DE LA CLASSE — LAURÉAT D'ARGENT",
            3 => $isEn ? "3RD IN CLASS — BRONZE LAUREATE" : "3ème DE LA CLASSE — LAURÉAT DE BRONZE",
            default => null,
        };
    @endphp

    <div class="page-certificate {{ $rankClass }}">
        <div class="outer-border">
            <div class="mid-border">
                <div class="inner-border">

                    <table class="pass-strip">
                        <tr>
                            <td>{{ $isEn ? '✦ OFFICIAL EXCELLENCE PASS • ' . $hdr['school_name_en'] : "✦ PASSE D'EXCELLENCE OFFICIEL • " . $hdr['school_name_fr'] }}</td>
                            <td class="pass-right">N° TH-{{ str_pad((string) ($st->id ?? $loop->iteration), 4, '0', STR_PAD_LEFT) }} • {{ $hdr['academic_year'] }} ✦</td>
                        </tr>
                    </table>

                    @include('partials.bilingual-school-header', [
                        'school'          => $school ?? null,
                        'showFallbackBox' => false,
                    ])

                    <div class="title-banner">
                        <div class="title-main">{{ $titleText }}</div>
                        <div class="title-distinction">★ {{ $distinctionText }} ★</div>
                    </div>

                    @if($podiumBadge)
                        <div class="podium-pill-wrap">
                            <span class="podium-pill podium-pill-{{ $rang }}">{{ $podiumBadge }}</span>
                        </div>
                    @endif

                    <div class="award-intro">
                        {{ $isEn ? 'The Staff Council and School Administration solemnly award this Honor Pass to:' : "Le Conseil des Enseignants et la Direction de l'Établissement décernent solennellement ce passe d'honneur à :" }}
                    </div>

                    <div class="recipient-block">
                        <div class="recipient-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>
                        <div class="recipient-meta">
                            Matricule : <span>{{ $st->MATRICULE ?? '—' }}</span>
                            &nbsp;&nbsp;|&nbsp;&nbsp;
                            {{ $isEn ? 'Class :' : 'Classe :' }} <span>{{ $classeName }}</span>
                            @if(!empty($st->date_naissance))
                                &nbsp;&nbsp;|&nbsp;&nbsp;
                                {{ $isEn ? 'Born on :' : 'Né(e) le :' }} <span>{{ \Carbon\Carbon::parse($st->date_naissance)->format('d/m/Y') }}</span>
                            @endif
                        </div>
                        <div class="recipient-citation">
                            {{ $isEn ? 'In recognition of exemplary hard work, outstanding discipline and academic excellence for:' : 'En reconnaissance de son travail exemplaire, de sa discipline irréprochable et de son rayonnement académique au titre de :' }} <strong>{{ $termLabel }}</strong>.
                        </div>
                    </div>

                    <table class="scores-table">
                        <tr>
                            <td class="score-badge-cell">
                                <div class="score-badge-label">{{ $isEn ? 'Average Obtained' : 'Moyenne Obtenue' }}</div>
                                <div class="score-badge-val">{{ number_format($moy, 2, ',', ' ') }} / 20</div>
                            </td>
                            <td class="score-badge-cell">
                                <div class="score-badge-label">{{ $isEn ? 'Class Rank' : 'Rang au Classement' }}</div>
                                <div class="score-badge-val">
                                    @if($rang)
                                        {{ \App\Services\DocumentLangService::formatRank($rang, $isEn) }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif
                                    @else
                                        —
                                    @endif
                                </div>
                            </td>
                            <td class="score-badge-cell">
                                <div class="score-badge-label">{{ $isEn ? 'Board Distinction' : 'Distinction du Conseil' }}</div>
                                <div class="score-badge-val" style="font-size: 10.5pt; text-transform: uppercase;">
                                    {{ $mentionLabel }}
                                </div>
                            </td>
                        </tr>
                    </table>

                    {{-- Signature unique du Chef d'Établissement --}}
                    <table class="footer-table">
                        <tr>
                            <td class="footer-col" style="width: 35%; text-align:left; padding-left:4mm;">
                                <div class="date-statement">
                                    {{ $isEn ? (!empty($hdr['city']) ? 'Done at ' . $hdr['city'] . ', on ' : 'Done on ') : (!empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ') }}{{ date('d/m/Y') }}
                                </div>
                                <div style="font-size:7.2pt; color:#64748b;">{{ $isEn ? 'School Year :' : 'Année Scolaire :' }} <strong>{{ $hdr['academic_year'] }}</strong></div>
                            </td>
                            <td class="footer-col" style="width: 30%;">
                                <div class="seal-circle">{{ $isEn ? 'Official School' : 'Sceau Officiel' }}<br>{{ $isEn ? 'Seal' : "de l'École" }}</div>
                            </td>
                            <td class="footer-col" style="width: 35%; text-align:right; padding-right:4mm;">
                                <div class="sig-role">{{ \App\Services\DocumentLangService::translateHeadTitle($headTitle, $isEn) }}</div>
                                <div class="sig-name">{{ $isEn ? 'Official Signature &amp; Stamp' : 'Signature &amp; Cachet Officiel' }}</div>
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
