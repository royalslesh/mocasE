<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu {{ $payment->receipt_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Arial', sans-serif;
            font-size: 11pt;
            color: #1a1a1a;
            background: #fff;
        }
        @page { size: A5 portrait; margin: 10mm; }
        @media print {
            body { margin: 0; }
            .no-print { display: none !important; }
            .page-break { page-break-before: always; }
        }

        /* ===== HEADER OFFICIEL ===== */
        .header {
            border-bottom: 3px solid #0a5a2f;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .header-left, .header-right {
            font-size: 7.5pt;
            color: #333;
            line-height: 1.5;
        }
        .header-center {
            text-align: center;
            flex: 1;
            padding: 0 10px;
        }
        .header-center .republic {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0a5a2f;
        }
        .header-center .motto {
            font-size: 7pt;
            color: #666;
            font-style: italic;
            margin: 2px 0;
        }
        .header-center .ministry {
            font-size: 7pt;
            color: #333;
        }
        .school-name {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0a5a2f;
            letter-spacing: 1px;
            margin: 6px 0 2px;
        }
        .school-sub {
            text-align: center;
            font-size: 8pt;
            color: #555;
        }

        /* ===== TITRE REÇU ===== */
        .receipt-title {
            text-align: center;
            margin: 10px 0 8px;
        }
        .receipt-title h2 {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #0a5a2f;
            border: 2px solid #0a5a2f;
            display: inline-block;
            padding: 4px 20px;
            border-radius: 4px;
        }
        .receipt-number {
            font-size: 9pt;
            color: #666;
            margin-top: 3px;
        }

        /* ===== SECTION ÉLÈVE ===== */
        .section {
            margin-bottom: 8px;
        }
        .section-title {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0a5a2f;
            border-bottom: 1px solid #0a5a2f;
            padding-bottom: 2px;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3px 15px;
        }
        .info-row {
            display: flex;
            align-items: baseline;
            font-size: 9.5pt;
            gap: 4px;
        }
        .info-label {
            font-weight: bold;
            color: #444;
            white-space: nowrap;
            min-width: 80px;
            font-size: 8.5pt;
        }
        .info-value {
            color: #111;
            border-bottom: 1px dotted #bbb;
            flex: 1;
        }

        /* ===== MONTANT ===== */
        .amount-box {
            background: #f0faf5;
            border: 2px solid #0a5a2f;
            border-radius: 6px;
            padding: 10px 14px;
            margin: 10px 0;
        }
        .amount-label {
            font-size: 8pt;
            color: #666;
            margin-bottom: 2px;
        }
        .amount-value {
            font-size: 18pt;
            font-weight: bold;
            color: #0a5a2f;
        }
        .amount-currency {
            font-size: 10pt;
            color: #0a5a2f;
            margin-left: 4px;
        }
        .amount-letters {
            font-size: 9pt;
            color: #333;
            font-style: italic;
            margin-top: 3px;
            border-top: 1px dashed #c3e6cb;
            padding-top: 3px;
        }

        /* ===== TABLEAU RÉCAPITULATIF ===== */
        .recap-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin: 8px 0;
        }
        .recap-table td {
            padding: 4px 8px;
            border: 1px solid #ddd;
        }
        .recap-table .label-col {
            background: #f8f8f8;
            font-weight: bold;
            color: #444;
            width: 55%;
        }
        .recap-table .value-col {
            text-align: right;
            font-weight: bold;
        }
        .recap-table .total-row td {
            background: #0a5a2f;
            color: white;
            font-weight: bold;
        }
        .recap-table .highlight-row td {
            background: #e8f5e9;
            font-weight: bold;
            color: #0a5a2f;
        }

        /* ===== MODE DE PAIEMENT ===== */
        .mode-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 8.5pt;
            font-weight: bold;
        }
        .mode-especes { background: #d4edda; color: #155724; }
        .mode-mtn { background: #fff3cd; color: #856404; }
        .mode-orange { background: #ffe5cc; color: #c35a00; }
        .mode-bordereau { background: #d1ecf1; color: #0c5460; }

        /* ===== SIGNATURES ===== */
        .signature-zone {
            display: flex;
            justify-content: flex-end;
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
        }
        .signature-box {
            text-align: center;
            width: 140px;
        }
        .signature-line {
            height: 50px;
            border-bottom: 1px solid #333;
            margin-bottom: 4px;
        }
        .signature-box p {
            font-size: 8pt;
            font-weight: bold;
            color: #333;
        }

        /* ===== PIED DE PAGE ===== */
        .footer {
            margin-top: 10px;
            text-align: center;
            font-size: 7pt;
            color: #999;
            border-top: 1px dashed #ddd;
            padding-top: 6px;
        }

        /* ===== BOUTON IMPRESSION ===== */
        .print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0a5a2f;
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            z-index: 999;
        }
        .print-btn:hover { background: #0d7a40; }
    </style>
</head>
<body>

@php
    $schoolName     = $school->name ?? 'ÉTABLISSEMENT';
    $schoolCity     = $school->city ?? '';
    $schoolContacts = $school->contacts ?? '';
    $academicYear   = $school->academic_year ?? '2025/2026';
    $eleve          = $payment->eleve;
    $classe         = $payment->classe;

    // Montant en lettres
    $montantLettres = \App\Services\NumberToWords::toFcfa((int) $payment->montant);

    // Label mode de paiement
    $modeLabels = [
        'especes'       => 'Espèces',
        'mtn_momo'      => 'MTN Mobile Money',
        'orange_money'  => 'Orange Money',
        'bordereau'     => 'Bordereau Bancaire',
    ];
    $modeLabel = $modeLabels[$payment->mode_paiement] ?? $payment->mode_paiement;
    $modeCss = [
        'especes'       => 'mode-especes',
        'mtn_momo'      => 'mode-mtn',
        'orange_money'  => 'mode-orange',
        'bordereau'     => 'mode-bordereau',
    ];
    $modeBadge = $modeCss[$payment->mode_paiement] ?? 'mode-especes';
@endphp

<!-- BOUTON IMPRESSION -->
<button class="print-btn no-print" onclick="window.print()">🖨️ Imprimer ce Reçu</button>

<!-- EN-TÊTE OFFICIELLE -->
<div class="header">
    <div class="header-top">
        <div class="header-left">
            <strong>REPUBLIQUE DU CAMEROUN</strong><br>
            Paix – Travail – Patrie<br>
            ————————————<br>
            Ministère des Enseignements<br>
            Secondaires (MINESEC)<br>
            ————————————<br>
            {{ $schoolCity }}
        </div>
        <div class="header-center">
            <div class="republic">Republic of Cameroon</div>
            <div class="motto">Peace – Work – Fatherland</div>
            <div class="ministry">Ministry of Secondary Education</div>
        </div>
        <div class="header-right" style="text-align:right;">
            <strong>REPUBLIC OF CAMEROON</strong><br>
            Peace – Work – Fatherland<br>
            ————————————<br>
            Ministry of Secondary<br>
            Education (MINESEC)<br>
            ————————————<br>
            {{ $schoolContacts }}
        </div>
    </div>
    <div class="school-name">{{ $schoolName }}</div>
    <div class="school-sub">Année Académique : {{ $academicYear }}</div>
</div>

<!-- TITRE REÇU -->
<div class="receipt-title">
    <h2>Reçu de Paiement</h2>
    <div class="receipt-number">N° {{ $payment->receipt_number }} | Le {{ $payment->payment_date ? $payment->payment_date->format('d/m/Y à H:i') : date('d/m/Y à H:i') }}</div>
</div>

<!-- INFORMATIONS ÉLÈVE -->
<div class="section">
    <div class="section-title">Identité de l'Élève</div>
    <div class="info-grid">
        <div class="info-row">
            <span class="info-label">Nom :</span>
            <span class="info-value">{{ strtoupper($eleve->nom ?? '—') }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Prénom(s) :</span>
            <span class="info-value">{{ $eleve->prenom ?? '—' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Matricule :</span>
            <span class="info-value" style="font-weight:bold;">{{ $eleve->MATRICULE ?? '—' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Classe :</span>
            <span class="info-value" style="font-weight:bold;">{{ $classe->nom ?? '—' }}</span>
        </div>
    </div>
</div>

<!-- MONTANT VERSÉ -->
<div class="amount-box">
    <div class="amount-label">Montant versé :</div>
    <div>
        <span class="amount-value">{{ number_format($payment->montant, 0, ',', ' ') }}</span>
        <span class="amount-currency">FCFA</span>
    </div>
    <div class="amount-letters">{{ $montantLettres }}</div>
</div>

<!-- TABLEAU RÉCAPITULATIF -->
<div class="section">
    <div class="section-title">Récapitulatif Financier</div>
    <table class="recap-table">
        <tr>
            <td class="label-col">Objet du paiement</td>
            <td class="value-col">{{ $payment->rubrique }}</td>
        </tr>
        <tr>
            <td class="label-col">Mode de paiement</td>
            <td class="value-col">
                <span class="mode-badge {{ $modeBadge }}">{{ $modeLabel }}</span>
                @if($payment->reference_paiement)
                    &nbsp;— Réf. : {{ $payment->reference_paiement }}
                @endif
            </td>
        </tr>
        <tr class="highlight-row">
            <td class="label-col">Somme déjà versée (avant ce paiement)</td>
            <td class="value-col">{{ number_format($payment->somme_deja_versee, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td class="label-col">Versement actuel</td>
            <td class="value-col">{{ number_format($payment->montant, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr class="total-row">
            <td class="label-col">Total exigible pour l'année</td>
            <td class="value-col">{{ number_format($payment->total_exigible, 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr class="highlight-row">
            <td class="label-col">Somme restante à payer</td>
            <td class="value-col" style="color: {{ $payment->somme_restante > 0 ? '#c0392b' : '#0a5a2f' }}; font-size: 11pt;">
                {{ number_format($payment->somme_restante, 0, ',', ' ') }} FCFA
                @if($payment->somme_restante == 0)
                    ✓ SOLDÉ
                @endif
            </td>
        </tr>
    </table>
</div>

@if($payment->observations)
<div class="section">
    <div class="section-title">Observations</div>
    <p style="font-size:9pt; color:#555;">{{ $payment->observations }}</p>
</div>
@endif

<!-- SIGNATURE -->
<div class="signature-zone">
    <div class="signature-box">
        <div class="signature-line"></div>
        <p>L'Économe / Comptable</p>
        <p style="font-size:7pt; color:#666; margin-top:2px;">{{ $caissier }}</p>
    </div>
</div>

<!-- PIED DE PAGE -->
<div class="footer">
    Document officiel — {{ $schoolName }} — {{ $academicYear }}<br>
    Reçu N° {{ $payment->receipt_number }} — Toute falsification est passible de poursuites judiciaires.
</div>

<script>
    // Auto-imprimer à l'ouverture
    window.addEventListener('load', function() {
        setTimeout(function() { window.print(); }, 500);
    });
</script>
</body>
</html>
