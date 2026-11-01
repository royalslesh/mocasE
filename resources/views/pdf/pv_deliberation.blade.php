<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
<title>Procès-Verbal de Délibération — {{ $classe->nom }} — {{ $titre_periode }}</title>
@php
    $themeColor = $school->theme_color ?? 'emerald';
    $colors = [
        'emerald' => '#059669', 'blue' => '#2563eb', 'violet' => '#7c3aed',
        'red' => '#dc2626', 'orange' => '#ea580c', 'teal' => '#0d9488',
        'indigo' => '#4f46e5', 'pink' => '#db2777',
    ];
    $mainColor = $colors[$themeColor] ?? '#059669';
@endphp
<style>
    @page {
        margin: 6mm 7mm 6mm 7mm;
        size: A4 landscape;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
    }
    body {
        font-size: 6.5pt;
        color: #1e293b;
        line-height: 1.15;
        background: #ffffff;
    }

    /* ── EN-TÊTE OFFICIEL ── */
    .official-header {
        width: 100%;
        margin-bottom: 1.5mm;
        border-bottom: 0.8px solid #334155;
        padding-bottom: 1.2mm;
    }
    .header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .hdr-left, .hdr-right {
        width: 32%;
        text-align: center;
        vertical-align: top;
        font-size: 5.6pt;
        line-height: 1.25;
    }
    .hdr-center {
        width: 36%;
        text-align: center;
        vertical-align: middle;
    }
    .rep-title {
        font-weight: 800;
        text-transform: uppercase;
        font-size: 6pt;
        letter-spacing: 0.2px;
    }
    .rep-sub {
        font-style: italic;
        font-size: 5.2pt;
        color: #475569;
    }
    .school-name {
        font-size: 8.5pt;
        font-weight: 900;
        color: {{ $mainColor }};
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 0.6mm;
    }
    .school-details {
        font-size: 5.4pt;
        color: #475569;
        margin-top: 0.3mm;
    }

    /* ── TITRE DU PROCÈS-VERBAL ── */
    .pv-banner {
        border: 1px solid {{ $mainColor }};
        background-color: #f8fafc;
        padding: 1.2mm 2.5mm;
        margin-bottom: 1.8mm;
        border-radius: 2px;
    }
    .pv-title {
        font-weight: 900;
        font-size: 8.2pt;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        text-align: center;
    }
    .pv-sub {
        font-size: 6.2pt;
        color: #334155;
        font-weight: bold;
        text-align: center;
        margin-top: 0.5mm;
    }

    /* ── TABLEAU CROISÉ DES NOTES (PV) ── */
    .pv-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 6pt;
        border: 0.75px solid #334155;
        margin-bottom: 2mm;
    }
    .pv-table th {
        background-color: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        text-transform: uppercase;
        padding: 1mm 0.6mm;
        border: 0.5px solid #64748b;
        text-align: center;
        font-size: 5.6pt;
    }
    .pv-table td {
        padding: 0.7mm 0.6mm;
        border: 0.4px solid #cbd5e1;
        text-align: center;
        vertical-align: middle;
    }
    .pv-table tr:nth-child(even) td {
        background-color: #fbfcfd;
    }
    .pv-table tr.highlight-pass td {
        background-color: #f0fdf4;
    }
    .pv-table tr.highlight-fail td {
        background-color: #fef2f2;
    }
    .td-num {
        width: 18px;
        font-weight: bold;
    }
    .td-mat {
        font-family: monospace;
        font-size: 5.5pt;
        font-weight: bold;
        width: 55px;
    }
    .td-nom {
        text-align: left !important;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        padding-left: 1.2mm !important;
        max-width: 140px;
        overflow: hidden;
    }
    .td-sexe {
        width: 16px;
        font-weight: bold;
    }
    .td-stat-val {
        font-weight: 800;
        font-size: 6.2pt;
    }

    /* ── CADRE STATISTIQUES ET SIGNATURES ── */
    .footer-panel {
        width: 100%;
        border-collapse: collapse;
        border: 0.75px solid #334155;
    }
    .panel-stats {
        width: 55%;
        vertical-align: top;
        padding: 1.5mm 2.5mm;
        border-right: 0.75px solid #334155;
        background: #f8fafc;
    }
    .panel-signatures {
        width: 45%;
        vertical-align: top;
        padding: 1.5mm 2.5mm;
    }
    .panel-title {
        font-size: 6.2pt;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #0f172a;
        border-bottom: 0.6px solid #cbd5e1;
        padding-bottom: 0.5mm;
        margin-bottom: 1.2mm;
    }
    .stats-grid {
        width: 100%;
        border-collapse: collapse;
        font-size: 5.8pt;
    }
    .stats-grid td {
        padding: 0.6mm 0.8mm;
        border: 0.4px solid #e2e8f0;
    }

    .sig-table {
        width: 100%;
        border-collapse: collapse;
    }
    .sig-table td {
        width: 33.33%;
        text-align: center;
        vertical-align: top;
        font-size: 5.6pt;
        padding: 0 1mm;
    }
    .sig-space {
        height: 10mm;
    }

    @media print {
        .no-print { display: none !important; }
        body { margin: 0; padding: 0; background: white; }
    }
    @media screen {
        body { background: #f1f5f9; padding: 15px 0; }
        .page-container {
            max-width: 297mm;
            margin: 0 auto;
            background: white;
            padding: 8mm 10mm;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .print-bar {
            max-width: 297mm;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 10px 18px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .print-btn {
            background: {{ $mainColor }};
            color: white;
            border: none;
            padding: 7px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 12px;
        }
    }
</style>
</head>
<body>

<div class="no-print print-bar">
    <div>
        <strong>Procès-Verbal de Délibération — {{ $classe->nom }}</strong>
        <span style="color:#666; font-size:11px; margin-left:10px;">{{ $titre_periode }} — Format Officiel A4 Paysage</span>
    </div>
    <div style="display:flex; gap:10px;">
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" class="print-btn" style="text-decoration:none; display:inline-block;">
            Télécharger en PDF
        </a>
        <button onclick="window.print()" class="print-btn" style="background:#334155;">
            Imprimer
        </button>
    </div>
</div>

<div class="page-container">

    {{-- EN-TÊTE OFFICIEL BILINGUE --}}
    <div class="official-header">
        <table class="header-table">
            <tr>
                <td class="hdr-left">
                    <div class="rep-title">RÉPUBLIQUE DU CAMEROUN</div>
                    <div class="rep-sub">Paix – Travail – Patrie</div>
                    <div>MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES</div>
                    @if(!empty($school->city))
                        <div>DÉLÉGATION RÉGIONALE / DÉPARTEMENTALE</div>
                    @endif
                </td>
                <td class="hdr-center">
                    <div class="school-name">{{ $school->name ?? 'ÉTABLISSEMENT SCOLAIRE' }}</div>
                    <div class="school-details">
                        {{ $school->city ?? '' }} @if(!empty($school->contacts)) — Contacts : {{ $school->contacts }} @endif
                    </div>
                </td>
                <td class="hdr-right">
                    <div class="rep-title">REPUBLIC OF CAMEROON</div>
                    <div class="rep-sub">Peace – Work – Fatherland</div>
                    <div>MINISTRY OF SECONDARY EDUCATION</div>
                    <div style="margin-top:0.6mm; font-weight:bold;">Année Scolaire : {{ $classe->annee_academique ?? ($school->academic_year ?? '2025/2026') }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- BANDEAU TITRE DU PV --}}
    <div class="pv-banner">
        <div class="pv-title">PROCÈS-VERBAL DE DÉLIBÉRATION DU CONSEIL DE CLASSE</div>
        <div class="pv-sub">
            CLASSE : <span style="color:{{ $mainColor }}; font-weight:900;">{{ $classe->nom }} @if($classe->section)({{ $classe->section }})@endif</span>
            &nbsp;&bull;&nbsp; PÉRIODE : <span style="color:{{ $mainColor }}; font-weight:900;">{{ $titre_periode }}</span>
            &nbsp;&bull;&nbsp; EFFECTIF TOTAL : <strong>{{ $stats['effectif_total'] }} élèves</strong>
            &nbsp;&bull;&nbsp; PROFESSEUR PRINCIPAL : <strong>{{ $prof_principal ? $prof_principal->name : 'Non assigné' }}</strong>
        </div>
    </div>

    {{-- TABLEAU CROISÉ RÉCAPITULATIF DES NOTES --}}
    <table class="pv-table">
        <thead>
            <tr>
                <th rowspan="2" class="td-num">N°</th>
                <th rowspan="2" class="td-mat">Matricule</th>
                <th rowspan="2" class="td-nom">Nom(s) et Prénom(s)</th>
                <th rowspan="2" class="td-sexe">Sex</th>
                @foreach($matieres as $m)
                    <th title="{{ $m['nom'] }}">{{ $m['code'] }}</th>
                @endforeach
                <th rowspan="2" style="width: 25px;">Tot. Coef</th>
                <th rowspan="2" style="width: 32px;">Tot. Pts</th>
                <th rowspan="2" style="width: 35px; background:#e2e8f0; font-weight:900;">Moy /20</th>
                <th rowspan="2" style="width: 26px; background:#e2e8f0; font-weight:900;">Rang</th>
                <th rowspan="2" style="width: 75px;">Décision Conseil</th>
            </tr>
            <tr style="background-color: #f8fafc;">
                @foreach($matieres as $m)
                    <th style="font-size: 5.2pt; color: {{ $mainColor }}; font-weight:900;">C:{{ $m['coef'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($lignes as $idx => $row)
                @php
                    $moy = $row['moyenne'];
                    $cls = $moy !== null ? ($moy >= 10 ? 'highlight-pass' : ($moy < 8 ? 'highlight-fail' : '')) : '';
                @endphp
                <tr class="{{ $cls }}">
                    <td class="td-num">{{ $idx + 1 }}</td>
                    <td class="td-mat">{{ $row['eleve']->MATRICULE ?? '—' }}</td>
                    <td class="td-nom">{{ strtoupper($row['eleve']->nom) }} {{ $row['eleve']->prenom }}</td>
                    <td class="td-sexe">{{ $row['eleve']->sexe === 'F' ? 'F' : 'M' }}</td>

                    @foreach($matieres as $m)
                        @php
                            $noteItem = $row['notes'][$m['id']] ?? null;
                            $nVal = $noteItem['note'] ?? null;
                        @endphp
                        <td style="{{ $nVal !== null && $nVal < 10 ? 'color:#dc2626; font-weight:bold;' : '' }}">
                            {{ $nVal !== null ? number_format($nVal, 1) : '—' }}
                        </td>
                    @endforeach

                    <td style="font-weight:bold;">{{ $row['total_coef'] }}</td>
                    <td style="font-weight:bold;">{{ $row['total_points'] > 0 ? number_format($row['total_points'], 1) : '—' }}</td>
                    <td style="font-weight:900; font-size:6.4pt; color:{{ $moy !== null && $moy >= 10 ? '#15803d' : '#b91c1c' }}; background:#f1f5f9;">
                        {{ $moy !== null ? number_format($moy, 2) : '—' }}
                    </td>
                    <td style="font-weight:900; font-size:6.2pt; color:{{ $mainColor }}; background:#f1f5f9;">
                        {{ $row['rang'] ? $row['rang'] . ($row['rang'] === 1 ? 'er' : 'e') : '—' }}
                    </td>
                    <td style="font-weight:bold; font-size:5.5pt; text-align:left; padding-left:1mm;">
                        {{ $row['decision'] }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- CADRE STATISTIQUES ET SIGNATURES OFFICIELLES --}}
    <table class="footer-panel">
        <tr>
            {{-- STATISTIQUES GLOBALES --}}
            <td class="panel-stats">
                <div class="panel-title">BILAN STATISTIQUE DU CONSEIL DE CLASSE</div>
                <table class="stats-grid">
                    <tr>
                        <td style="width: 25%;">Effectif inscrit : <strong>{{ $stats['effectif_total'] }}</strong></td>
                        <td style="width: 25%;">Évalués / Classés : <strong>{{ $stats['effectif_classes'] }}</strong></td>
                        <td style="width: 25%;">Moyenne de classe : <strong style="color:{{ $mainColor }}; font-size:6.2pt;">{{ number_format($stats['moyenne_classe'], 2) }} / 20</strong></td>
                        <td style="width: 25%;">Taux de réussite : <strong style="color:#15803d; font-size:6.2pt;">{{ $stats['taux_reussite'] }} %</strong></td>
                    </tr>
                    <tr>
                        <td>Admis (Moy &ge; 10) : <strong style="color:#15803d;">{{ $stats['admis_count'] }}</strong></td>
                        <td>Échoués (Moy &lt; 10) : <strong style="color:#b91c1c;">{{ $stats['echoues_count'] }}</strong></td>
                        <td>Plus forte moyenne : <strong>{{ $stats['forte_moyenne'] !== null ? number_format($stats['forte_moyenne'], 2) : '—' }}</strong></td>
                        <td>Plus faible moyenne : <strong>{{ $stats['faible_moyenne'] !== null ? number_format($stats['faible_moyenne'], 2) : '—' }}</strong></td>
                    </tr>
                </table>
            </td>

            {{-- SIGNATURES OFFICIELLES --}}
            <td class="panel-signatures">
                <div style="text-align:right; font-size:5.5pt; font-style:italic; margin-bottom:1mm; color:#475569;">
                    Fait à {{ $school->city ?? 'Ngaoundéré' }}, le {{ now()->format('d/m/Y') }}
                </div>
                <div class="panel-title">SIGNATURES DES MEMBRES DU CONSEIL DE CLASSE</div>
                <table class="sig-table">
                    <tr>
                        <td>
                            <div style="font-weight:bold; text-transform:uppercase;">Le Professeur Principal</div>
                            <div class="sig-space"></div>
                            <div style="border-top:0.5px dashed #94a3b8; font-size:5pt; color:#64748b; padding-top:0.3mm;">{{ $prof_principal ? $prof_principal->name : 'Signature' }}</div>
                        </td>
                        <td>
                            <div style="font-weight:bold; text-transform:uppercase;">Le Censeur</div>
                            <div class="sig-space"></div>
                            <div style="border-top:0.5px dashed #94a3b8; font-size:5pt; color:#64748b; padding-top:0.3mm;">Signature</div>
                        </td>
                        <td>
                            <div style="font-weight:bold; text-transform:uppercase;">@php $ht = isset($school) ? (is_array($school) ? ($school['head_title'] ?? 'Proviseur') : ($school->head_title ?? 'Proviseur')) : 'Proviseur'; if(!preg_match('/^(le|la|l')/i', $ht)) { $ht = 'Le ' . $ht; } @endphp{{ $ht }}</div>
                            <div class="sig-space"></div>
                            <div style="border-top:0.5px dashed #94a3b8; font-size:5pt; color:#64748b; padding-top:0.3mm;">Signature &amp; Cachet</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</div>

</body>
</html>
