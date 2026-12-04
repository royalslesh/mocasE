<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
@php
    $hdr = \App\Services\OfficialHeaderService::build($school ?? null);
    $headTitle = \App\Models\School::formatHeadTitle(is_object($school ?? null) ? ($school->head_title ?? null) : ($school['head_title'] ?? null));
    $items = collect($honorees ?? (isset($single) ? [$single] : []));
@endphp
<title>Tableau d'Honneur — {{ $hdr['school_name_fr'] }}</title>
<style>
    @page {
        size: A4 landscape;
        margin: 6mm;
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
        background: #0f172a;
        color: #ffffff;
        padding: 10px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .print-btn {
        background: #d97706;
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
        padding: 1mm;
        background: #ffffff;
        page-break-after: always;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    /* Themes par rang : Or (1er), Argent (2e), Bronze (3e), Classique (4e+) */
    .outer-border {
        border: 4px solid #065f46;
        padding: 2.2mm;
        background: #ffffff;
    }
    .inner-border {
        border: 1.5px solid #059669;
        padding: 3.5mm 7mm 4mm 7mm;
        background: #ffffff;
    }

    .rank-1 .outer-border { border-color: #b45309; background: #fffdf7; }
    .rank-1 .inner-border { border-color: #f59e0b; background: #ffffff; }
    .rank-1 .title-banner { border-top-color: #b45309; border-bottom-color: #b45309; background: #fef3c7; }
    .rank-1 .title-main { color: #92400e; }
    .rank-1 .score-badge-cell { background: #fffbeb; border-color: #d97706; }
    .rank-1 .score-badge-val { color: #92400e; }
    .rank-1 .seal-circle { border-color: #b45309; color: #b45309; }

    .rank-2 .outer-border { border-color: #475569; background: #f8fafc; }
    .rank-2 .inner-border { border-color: #94a3b8; background: #ffffff; }
    .rank-2 .title-banner { border-top-color: #475569; border-bottom-color: #475569; background: #f1f5f9; }
    .rank-2 .title-main { color: #1e293b; }
    .rank-2 .score-badge-cell { background: #f8fafc; border-color: #64748b; }
    .rank-2 .score-badge-val { color: #334155; }
    .rank-2 .seal-circle { border-color: #475569; color: #475569; }

    .rank-3 .outer-border { border-color: #9a3412; background: #fffaf5; }
    .rank-3 .inner-border { border-color: #ea580c; background: #ffffff; }
    .rank-3 .title-banner { border-top-color: #9a3412; border-bottom-color: #9a3412; background: #ffedd5; }
    .rank-3 .title-main { color: #7c2d12; }
    .rank-3 .score-badge-cell { background: #fff7ed; border-color: #c2410c; }
    .rank-3 .score-badge-val { color: #9a3412; }
    .rank-3 .seal-circle { border-color: #9a3412; color: #9a3412; }

    .title-banner {
        text-align: center;
        margin: 2.5mm auto 2.5mm auto;
        padding: 2.5mm 8mm;
        border-top: 2px solid #065f46;
        border-bottom: 2px solid #065f46;
        background: #ecfdf5;
    }
    .title-main {
        font-size: 19pt;
        font-weight: 900;
        letter-spacing: 2.5px;
        text-transform: uppercase;
        color: #065f46;
    }
    .title-distinction {
        font-size: 8.8pt;
        font-weight: 800;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #0f766e;
        margin-top: 0.8mm;
    }

    .podium-pill-wrap {
        text-align: center;
        margin: 1.5mm auto 2mm auto;
    }
    .podium-pill {
        display: inline-block;
        padding: 1.4mm 6mm;
        border-radius: 999px;
        font-size: 9pt;
        font-weight: 900;
        letter-spacing: 1.2px;
        text-transform: uppercase;
    }
    .podium-pill-1 {
        background: #b45309;
        color: #ffffff;
        border: 1.5px solid #f59e0b;
    }
    .podium-pill-2 {
        background: #334155;
        color: #ffffff;
        border: 1.5px solid #cbd5e1;
    }
    .podium-pill-3 {
        background: #9a3412;
        color: #ffffff;
        border: 1.5px solid #fb923c;
    }

    .award-intro {
        text-align: center;
        font-size: 9pt;
        font-style: italic;
        color: #475569;
        margin: 2mm 0 1.5mm 0;
    }

    .recipient-block {
        text-align: center;
        padding: 2mm 8mm;
        margin: 1.5mm auto;
    }
    .recipient-name {
        font-size: 19pt;
        font-weight: 900;
        color: #0f172a;
        letter-spacing: 1px;
        text-transform: uppercase;
        border-bottom: 1.5px solid #cbd5e1;
        display: inline-block;
        padding: 0 8mm 1.5mm 8mm;
        margin-bottom: 2mm;
    }
    .recipient-meta {
        font-size: 9.2pt;
        color: #334155;
        font-weight: 700;
    }
    .recipient-meta span {
        color: #0f172a;
        font-weight: 900;
    }
    .recipient-citation {
        font-size: 8.8pt;
        color: #475569;
        margin-top: 2mm;
        font-style: italic;
        line-height: 1.4;
    }

    .scores-table {
        width: 86%;
        margin: 3mm auto 2.5mm auto;
        border-collapse: separate;
        border-spacing: 5mm 0;
    }
    .score-badge-cell {
        width: 33.33%;
        text-align: center;
        padding: 2.2mm 4mm;
        background: #f0fdf4;
        border: 1.5px solid #059669;
        border-radius: 4px;
    }
    .score-badge-label {
        font-size: 7pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #475569;
    }
    .score-badge-val {
        font-size: 13pt;
        font-weight: 900;
        color: #065f46;
        margin-top: 0.6mm;
    }

    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 3mm;
    }
    .footer-col {
        vertical-align: top;
        text-align: center;
    }
    .date-statement {
        font-size: 8.2pt;
        font-style: italic;
        font-weight: 600;
        color: #475569;
        margin-bottom: 1.5mm;
    }
    .seal-circle {
        width: 21mm;
        height: 21mm;
        border-radius: 50%;
        border: 1.8px dashed #065f46;
        margin: 0 auto;
        color: #065f46;
        font-size: 6pt;
        font-weight: 900;
        text-transform: uppercase;
        text-align: center;
        line-height: 1.25;
        padding-top: 7mm;
    }
    .sig-role {
        font-size: 8.5pt;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
        margin-bottom: 12mm;
    }
    .sig-name {
        font-size: 7.5pt;
        font-weight: 700;
        color: #475569;
        border-top: 1px dashed #94a3b8;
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

        if ($moy >= 18.00) {
            $titleText = "TABLEAU D'EXCELLENCE";
            $distinctionText = "Prix d'Excellence & Félicitations Spéciales";
            $mentionLabel = "Prix d'Excellence";
        } elseif ($moy >= 16.00) {
            $titleText = "TABLEAU D'HONNEUR";
            $distinctionText = "Avec Félicitations du Conseil de Classe";
            $mentionLabel = 'Félicitations';
        } elseif ($moy >= 14.00) {
            $titleText = "TABLEAU D'HONNEUR";
            $distinctionText = "Avec Tableau d'Honneur du Conseil de Classe";
            $mentionLabel = "Tableau d'Honneur";
        } else {
            $titleText = "TABLEAU D'ENCOURAGEMENT";
            $distinctionText = "Avec Encouragements du Conseil de Classe";
            $mentionLabel = 'Encouragements';
        }

        $rankClass = in_array($rang, [1, 2, 3], true) ? "rank-{$rang}" : 'rank-other';
        $podiumBadge = match ($rang) {
            1 => "1er DE LA CLASSE — LAURÉAT D'OR (MAJOR)",
            2 => "2ème DE LA CLASSE — LAURÉAT D'ARGENT",
            3 => "3ème DE LA CLASSE — LAURÉAT DE BRONZE",
            default => null,
        };
    @endphp

    <div class="page-certificate {{ $rankClass }}">
        <div class="outer-border">
            <div class="inner-border">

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
                    Le Conseil des Enseignants et la Direction de l'Établissement décernent solennellement ce diplôme à :
                </div>

                <div class="recipient-block">
                    <div class="recipient-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>
                    <div class="recipient-meta">
                        Matricule : <span>{{ $st->MATRICULE ?? '—' }}</span>
                        &nbsp;&nbsp;|&nbsp;&nbsp;
                        Classe : <span>{{ $classeName }}</span>
                        @if(!empty($st->date_naissance))
                            &nbsp;&nbsp;|&nbsp;&nbsp;
                            Né(e) le : <span>{{ \Carbon\Carbon::parse($st->date_naissance)->format('d/m/Y') }}</span>
                        @endif
                    </div>
                    <div class="recipient-citation">
                        En reconnaissance de son travail assidu, de sa discipline exemplaire et de ses résultats remarquables au titre de : <strong>{{ $termLabel }}</strong>.
                    </div>
                </div>

                <table class="scores-table">
                    <tr>
                        <td class="score-badge-cell">
                            <div class="score-badge-label">Moyenne Obtenue</div>
                            <div class="score-badge-val">{{ number_format($moy, 2, ',', ' ') }} / 20</div>
                        </td>
                        <td class="score-badge-cell">
                            <div class="score-badge-label">Rang au Classement</div>
                            <div class="score-badge-val">
                                @if($rang)
                                    {{ $rang }}{{ $rang === 1 ? 'er' : 'ème' }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif
                                @else
                                    —
                                @endif
                            </div>
                        </td>
                        <td class="score-badge-cell">
                            <div class="score-badge-label">Distinction du Conseil</div>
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
                                {{ !empty($hdr['city']) ? 'Fait à ' . $hdr['city'] . ', le ' : 'Fait le ' }}{{ date('d/m/Y') }}
                            </div>
                            <div style="font-size:7.2pt; color:#64748b;">Année Scolaire : <strong>{{ $hdr['academic_year'] }}</strong></div>
                        </td>
                        <td class="footer-col" style="width: 30%;">
                            <div class="seal-circle">Cachet de<br>l'Établissement</div>
                        </td>
                        <td class="footer-col" style="width: 35%; text-align:right; padding-right:4mm;">
                            <div class="sig-role">{{ $headTitle }}</div>
                            <div class="sig-name">Signature &amp; Cachet Officiel</div>
                        </td>
                    </tr>
                </table>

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
