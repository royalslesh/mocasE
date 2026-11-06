<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>État Financier - {{ $school->name ?? 'Établissement' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 10pt;
            color: #1a1a1a;
            background: #fff;
            padding: 15mm;
        }
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            body { padding: 0; margin: 0; }
            .no-print { display: none !important; }
        }

        /* ===== EN-TÊTE OFFICIELLE ===== */
        .header {
            border-bottom: 2px solid #0a5a2f;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .header-left, .header-right {
            font-size: 7.5pt;
            color: #333;
            line-height: 1.4;
        }
        .header-center {
            text-align: center;
            flex: 1;
            padding: 0 10px;
        }
        .republic {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0a5a2f;
        }
        .school-name {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0a5a2f;
            margin-top: 4px;
            letter-spacing: 0.5px;
        }
        .school-sub {
            text-align: center;
            font-size: 8pt;
            color: #555;
        }

        /* ===== TITRE ===== */
        .title-box {
            text-align: center;
            margin: 12px 0 10px;
        }
        .title-box h2 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #0a5a2f;
            display: inline-block;
            border-bottom: 2px solid #0a5a2f;
            padding-bottom: 3px;
        }
        .meta-line {
            font-size: 8.5pt;
            color: #444;
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
        }

        /* ===== TABLE ===== */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #333;
            padding: 5px 6px;
        }
        th {
            background-color: #0a5a2f;
            color: #fff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5pt;
            text-align: center;
        }
        tr:nth-child(even) td {
            background-color: #fbfbfb;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }

        /* ===== STATUT BADGES ===== */
        .tag {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .tag-non-inscrit { background: #fee2e2; color: #991b1b; }
        .tag-avance { background: #fef3c7; color: #92400e; }
        .tag-solde { background: #d1fae5; color: #065f46; }

        /* ===== TOTALS FOOTER ===== */
        .total-row td {
            background-color: #f0fdf4 !important;
            font-weight: bold;
            border-top: 2px solid #0a5a2f;
        }

        /* ===== SIGNATURE ZONE ===== */
        .signature-zone {
            display: flex;
            justify-content: flex-end;
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 250px;
            text-align: center;
            border: 1px dashed #666;
            padding: 10px;
            border-radius: 4px;
        }
        .signature-title {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #333;
            margin-bottom: 50px; /* Espace pour signature manuelle et tampon */
        }
        .signature-name {
            font-size: 8.5pt;
            font-weight: bold;
            color: #0a5a2f;
            border-top: 1px solid #333;
            padding-top: 4px;
        }

        /* ===== BOUTON IMPRESSION ===== */
        .print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0a5a2f;
            color: #fff;
            border: none;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.25);
            z-index: 999;
        }
    </style>
</head>
<body>

@php
    $schoolName    = $school->name ?? 'ÉTABLISSEMENT';
    $schoolCity    = $school->city ?? '';
    $schoolContacts = $school->contacts ?? '';
    $academicYear  = $school->academic_year ?? '2025/2026';

    $statutLabels = [
        'tous'         => 'Tous les élèves',
        'non_acquitte' => 'Non acquittés (Aucun versement)',
        'avance'       => 'Paiement partiel (Avance)',
        'solde'        => 'Soldés (100% réglé)',
    ];

    $totalAttendu = 0;
    $totalVerse = 0;
    $totalReste = 0;
@endphp

<button class="print-btn no-print" onclick="window.print()">Imprimer la Liste</button>

<div class="header">
    <div class="header-top">
        <div class="header-left">
            <strong>RÉPUBLIQUE DU CAMEROUN</strong><br>
            Paix – Travail – Patrie<br>
            MINESEC<br>
            {{ $schoolCity }}
        </div>
        <div class="header-center">
            <div class="republic">Republic of Cameroon</div>
            <div class="school-name">{{ $schoolName }}</div>
            <div class="school-sub">Année Académique : {{ $academicYear }}</div>
        </div>
        <div class="header-right" style="text-align: right;">
            <strong>REPUBLIC OF CAMEROON</strong><br>
            Peace – Work – Fatherland<br>
            MINESEC<br>
            {{ $schoolContacts }}
        </div>
    </div>
</div>

<div class="title-box">
    <h2>État de Recouvrement des Frais Scolaires</h2>
    <div class="meta-line">
        <div><strong>Classe :</strong> {{ $classe ? $classe->nom : 'Toutes les classes' }}</div>
        <div><strong>Filtre :</strong> {{ $statutLabels[$statut] ?? 'Tous' }}</div>
        <div><strong>Édité le :</strong> {{ date('d/m/Y à H:i') }}</div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th style="width: 30px;">N°</th>
            <th style="width: 90px;">Matricule</th>
            <th>Nom & Prénom(s)</th>
            <th style="width: 80px;">Classe</th>
            <th style="width: 100px;">Total Exigible</th>
            <th style="width: 100px;">Somme Versée</th>
            <th style="width: 100px;">Reste à Payer</th>
            <th style="width: 90px;">Statut</th>
        </tr>
    </thead>
    <tbody>
        @forelse($eleves as $i => $e)
            @php
                $totalAttendu += $e->total_exigible;
                $totalVerse += $e->total_paye;
                $totalReste += $e->reste_a_payer;

                $tagCls = 'tag-non-inscrit';
                $tagLabel = 'Non Inscrit';
                if ($e->total_paye > 0 && $e->reste_a_payer == 0) {
                    $tagCls = 'tag-solde';
                    $tagLabel = 'Soldé';
                } elseif ($e->total_paye > 0) {
                    $tagCls = 'tag-avance';
                    $tagLabel = 'Avance';
                }
            @endphp
            <tr>
                <td class="text-center font-bold">{{ $i + 1 }}</td>
                <td class="text-center font-bold">{{ $e->matricule ?? '—' }}</td>
                <td class="font-bold">{{ strtoupper($e->nom) }} {{ $e->prenom }}</td>
                <td class="text-center">{{ $e->classe }}</td>
                <td class="text-right">{{ number_format($e->total_exigible, 0, ',', ' ') }} F</td>
                <td class="text-right font-bold" style="color: #0a5a2f;">{{ number_format($e->total_paye, 0, ',', ' ') }} F</td>
                <td class="text-right font-bold" style="color: {{ $e->reste_a_payer > 0 ? '#b91c1c' : '#0a5a2f' }};">
                    {{ number_format($e->reste_a_payer, 0, ',', ' ') }} F
                </td>
                <td class="text-center">
                    <span class="tag {{ $tagCls }}">{{ $tagLabel }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center" style="padding: 20px; color: #888;">
                    Aucun élève trouvé pour les critères sélectionnés.
                </td>
            </tr>
        @endforelse

        @if(count($eleves) > 0)
            <tr class="total-row">
                <td colspan="4" class="text-right font-bold">TOTAUX GÉNÉRAUX :</td>
                <td class="text-right font-bold">{{ number_format($totalAttendu, 0, ',', ' ') }} FCFA</td>
                <td class="text-right font-bold" style="color: #0a5a2f;">{{ number_format($totalVerse, 0, ',', ' ') }} FCFA</td>
                <td class="text-right font-bold" style="color: #b91c1c;">{{ number_format($totalReste, 0, ',', ' ') }} FCFA</td>
                <td class="text-center font-bold">
                    {{ $totalAttendu > 0 ? round(($totalVerse / $totalAttendu) * 100, 1) : 0 }} %
                </td>
            </tr>
        @endif
    </tbody>
</table>

<!-- ZONE DE SIGNATURE PHYSIQUE DU COMPTABLE / ÉCONOME -->
<div class="signature-zone">
    <div class="signature-box">
        <div class="signature-title">L'Économe / Comptable<br><span style="font-size: 7pt; font-weight: normal; color: #666;">(Signature manuscrite & Cachet officiel)</span></div>
        <div class="signature-name">{{ $caissier }}</div>
    </div>
</div>

</body>
</html>
