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
        height: 186mm;
        padding: 2mm;
        background: #fffdfa;
        page-break-after: always;
        overflow: hidden;
    }
    .page-certificate:last-child {
        page-break-after: avoid;
    }

    .outer-border {
        border: 3.5px solid #b45309;
        padding: 2.5mm;
        height: 180mm;
        background: #fffdfa;
    }
    .inner-border {
        border: 1.5px solid #d97706;
        padding: 4mm 7mm;
        height: 171mm;
        background: #ffffff;
    }

    .title-banner {
        text-align: center;
        margin: 3mm auto 3.5mm auto;
        padding: 2.5mm 8mm;
        border-top: 2px solid #b45309;
        border-bottom: 2px solid #b45309;
        background: #fffbeb;
    }
    .title-main {
        font-size: 19pt;
        font-weight: 900;
        letter-spacing: 2.5px;
        text-transform: uppercase;
        color: #92400e;
    }
    .title-distinction {
        font-size: 9pt;
        font-weight: 800;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        color: #047857;
        margin-top: 0.8mm;
    }

    .award-intro {
        text-align: center;
        font-size: 9pt;
        font-style: italic;
        color: #475569;
        margin-bottom: 2.5mm;
    }

    .recipient-table {
        width: 100%;
        border-collapse: collapse;
        margin: 2mm 0;
    }
    .recipient-photo-cell {
        width: 30mm;
        vertical-align: middle;
        text-align: center;
    }
    .recipient-photo-frame {
        width: 24mm;
        height: 30mm;
        border: 1.8px solid #b45309;
        background: #f8fafc;
        margin: 0 auto;
        text-align: center;
        overflow: hidden;
    }
    .recipient-photo-frame img {
        width: 24mm;
        height: 30mm;
        object-fit: cover;
        display: block;
    }
    .photo-placeholder-box {
        line-height: 30mm;
        color: #94a3b8;
        font-size: 7pt;
        font-weight: bold;
        text-transform: uppercase;
    }
    .recipient-info-cell {
        vertical-align: middle;
        text-align: center;
        padding: 0 5mm;
    }
    .recipient-name {
        font-size: 16.5pt;
        font-weight: 900;
        color: #0f172a;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        border-bottom: 1.2px dashed #cbd5e1;
        display: inline-block;
        padding-bottom: 1mm;
        margin-bottom: 1.5mm;
    }
    .recipient-meta {
        font-size: 9pt;
        color: #334155;
        font-weight: 700;
    }
    .recipient-meta span {
        color: #b45309;
        font-weight: 900;
    }

    .scores-table {
        width: 82%;
        margin: 3.5mm auto;
        border-collapse: separate;
        border-spacing: 5mm 0;
    }
    .score-badge-cell {
        width: 33.33%;
        text-align: center;
        padding: 2mm 4mm;
        background: #fef3c7;
        border: 1.5px solid #d97706;
        border-radius: 4px;
    }
    .score-badge-label {
        font-size: 7pt;
        font-weight: 800;
        text-transform: uppercase;
        color: #78350f;
    }
    .score-badge-val {
        font-size: 12.5pt;
        font-weight: 900;
        color: #92400e;
        margin-top: 0.5mm;
    }

    .footer-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4mm;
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
        margin-bottom: 2mm;
    }
    .seal-circle {
        width: 22mm;
        height: 22mm;
        border-radius: 50%;
        border: 1.8px dashed #b45309;
        margin: 0 auto;
        color: #b45309;
        font-size: 6pt;
        font-weight: 900;
        text-transform: uppercase;
        text-align: center;
        line-height: 1.25;
        padding-top: 7.5mm;
    }
    .sig-role {
        font-size: 8.5pt;
        font-weight: 900;
        text-transform: uppercase;
        color: #0f172a;
        margin-bottom: 14mm;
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
        $cl = $item['classe'] ?? null;
        $classeName = is_object($cl) ? ($cl->nom ?? '—') : (is_array($cl) ? ($cl['nom'] ?? '—') : (is_string($st->classe ?? null) ? $st->classe : '—'));
        $termLabel = $item['term_label'] ?? 'Séquence';
        $stPhotoSrc = \App\Services\OfficialHeaderService::resolveImageSrc($st->photo_path ?? null);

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
    @endphp

    <div class="page-certificate">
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

                <div class="award-intro">
                    Le Conseil des Enseignants et la Direction de l'Établissement décernent ce titre de mérite à :
                </div>

                <table class="recipient-table">
                    <tr>
                        <td class="recipient-photo-cell">
                            <div class="recipient-photo-frame">
                                @if($stPhotoSrc)
                                    <img src="{{ $stPhotoSrc }}" alt="Photo">
                                @else
                                    <div class="photo-placeholder-box">Photo</div>
                                @endif
                            </div>
                        </td>
                        <td class="recipient-info-cell">
                            <div class="recipient-name">{{ mb_strtoupper((string) ($st->nom ?? ''), 'UTF-8') }} {{ $st->prenom ?? '' }}</div>
                            <div class="recipient-meta">
                                Matricule : <span>{{ $st->MATRICULE ?? '—' }}</span> &nbsp;|&nbsp;
                                Classe : <span>{{ $classeName }}</span>
                                @if(!empty($st->date_naissance))
                                    &nbsp;|&nbsp; Né(e) le : {{ \Carbon\Carbon::parse($st->date_naissance)->format('d/m/Y') }}
                                @endif
                            </div>
                            <div style="font-size: 8.5pt; color: #475569; margin-top: 1.5mm; font-style: italic;">
                                En reconnaissance de son investissement exemplaire, sa discipline et ses performances académiques au titre de : <strong>{{ $termLabel }}</strong>.
                            </div>
                        </td>
                    </tr>
                </table>

                <table class="scores-table">
                    <tr>
                        <td class="score-badge-cell">
                            <div class="score-badge-label">Moyenne Obtenue</div>
                            <div class="score-badge-val">{{ number_format($moy, 2, ',', ' ') }} / 20</div>
                        </td>
                        @if(!empty($item['rang']))
                        <td class="score-badge-cell">
                            <div class="score-badge-label">Rang au Classement</div>
                            <div class="score-badge-val">{{ $item['rang'] }}{{ $item['rang'] == 1 ? 'er' : 'ème' }}@if(!empty($item['total_eleves'])) / {{ $item['total_eleves'] }}@endif</div>
                        </td>
                        @endif
                        <td class="score-badge-cell">
                            <div class="score-badge-label">Mention du Conseil</div>
                            <div class="score-badge-val" style="font-size: 10.5pt; color: #047857; text-transform: uppercase;">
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
                            <div style="font-size:7pt; color:#64748b;">Année Scolaire : <strong>{{ $hdr['academic_year'] }}</strong></div>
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
