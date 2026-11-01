<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Feuille d'Appel OMR — {{ $classe->nom }} — {{ $date->format('d/m/Y') }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 5mm 6mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            font-size: 7.5pt;
            color: #0f172a;
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            position: relative;
        }

        /* ── REPERES DE CALIBRATION OMR AUX 4 COINS ─────────────────────── */
        .omr-marker {
            position: absolute;
            width: 14px;
            height: 14px;
            background: #000;
        }
        .omr-marker-tl { top: 0; left: 0; }
        .omr-marker-tr { top: 0; right: 0; }
        .omr-marker-bl { bottom: 0; left: 0; }
        .omr-marker-br { bottom: 0; right: 0; }

        /* ── BARRE D'ACTION NO-PRINT ───────────────────────────────────── */
        .no-print {
            position: fixed;
            top: 12px;
            right: 12px;
            z-index: 9999;
            display: flex;
            gap: 8px;
            background: rgba(15, 23, 42, 0.95);
            padding: 8px 12px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            backdrop-filter: blur(8px);
        }
        .no-print button {
            padding: 8px 14px;
            border: none;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 900;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.2s;
        }
        .btn-print { background: #10b981; color: white; }
        .btn-print:hover { background: #059669; }
        .btn-close { background: #334155; color: white; }
        .btn-close:hover { background: #475569; }
        @media print {
            .no-print { display: none !important; }
        }

        /* ── CONTENEUR PRINCIPAL ────────────────────────────────────────── */
        .sheet-container {
            width: 100%;
            padding: 2px 6px;
        }

        /* ── BANDEAU CODE RECONNAISSANCE SCAN & TITRE ──────────────────── */
        .omr-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #0f172a;
            color: #fff;
            padding: 4px 10px;
            border-radius: 4px;
            margin: 4px 0 5px 0;
            border-left: 4px solid #10b981;
        }
        .omr-token-box {
            background: #1e293b;
            border: 1px dashed #38bdf8;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 7.5pt;
            font-weight: 900;
            letter-spacing: 1px;
            color: #38bdf8;
        }

        /* ── TABLEAU D'APPEL AVEC CASES P/A CALIBRÉES ──────────────────── */
        table.attendance-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 6.8pt;
        }
        table.attendance-table th,
        table.attendance-table td {
            border: 1px solid #64748b;
            padding: 2px 3px;
            vertical-align: middle;
        }
        table.attendance-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 900;
            text-align: center;
        }

        .th-slot {
            font-size: 6.2pt;
            line-height: 1.15;
            min-width: 68px;
            background: #e2e8f0 !important;
        }
        .slot-time { font-weight: 900; color: #0f172a; }
        .slot-subject {
            font-weight: 900;
            color: #047857;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 95px;
        }
        .slot-teacher { font-size: 5pt; color: #64748b; font-weight: 600; }

        .col-num { width: 22px; text-align: center; font-weight: 900; }
        .col-name { font-weight: 800; font-size: 6.8pt; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 160px; }
        .col-mat { width: 85px; text-align: center; font-family: monospace; font-size: 6.2pt; font-weight: 800; color: #334155; }
        .col-total { width: 40px; text-align: center; font-weight: 900; background: #f8fafc; font-size: 6.5pt; }

        /* ── CASES COCHABLES OMR [ P ] [ A ] ───────────────────────────── */
        .omr-cell {
            text-align: center;
            padding: 1px !important;
            background: #fff;
        }
        .omr-boxes-pair {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }
        .omr-box-item {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
        }
        .omr-box-item span {
            font-size: 5pt;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 1px;
        }
        .omr-box-p span { color: #059669; }
        .omr-box-a span { color: #dc2626; }

        .omr-square {
            width: 12px;
            height: 12px;
            border: 1.5px solid #000;
            background: #ffffff;
            display: block;
        }

        tr:nth-child(even) td { background-color: #fafafa; }
        tr:nth-child(even) .omr-cell { background-color: #ffffff; }

        /* ── LIGNES DE RÉCAPITULATIF ───────────────────────────────────── */
        tr.recap-row td {
            font-weight: 900;
            background: #f1f5f9 !important;
            font-size: 6.5pt;
            height: 16px;
        }
        tr.recap-row-sign td {
            font-weight: 900;
            background: #fff !important;
            height: 20px;
        }

        /* ── FOOTER & SIGNATURES ───────────────────────────────────────── */
        .footer-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 5px;
            padding-top: 3px;
            border-top: 1px solid #cbd5e1;
        }
        .legend-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 3px 6px;
            font-size: 6pt;
            color: #334155;
            line-height: 1.35;
        }
        .legend-box strong { color: #0f172a; }
        .signature-zone {
            display: flex;
            gap: 20px;
        }
        .sig-box {
            width: 125px;
            text-align: center;
            font-size: 6.5pt;
            font-weight: 800;
        }
        .sig-line {
            height: 24px;
            border-bottom: 1px dotted #64748b;
            margin-bottom: 2px;
        }
    </style>
</head>
<body>

<!-- Repères de calibrage optique OMR aux 4 angles de la feuille -->
<div class="omr-marker omr-marker-tl"></div>
<div class="omr-marker omr-marker-tr"></div>
<div class="omr-marker omr-marker-bl"></div>
<div class="omr-marker omr-marker-br"></div>

<!-- Boutons d'action écran (masqués à l'impression) -->
<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨️ Imprimer la Fiche OMR</button>
    <button class="btn-close" onclick="window.close()">Fermer</button>
</div>

<div class="sheet-container">
    @php
        $docSubtitle = "CONTRÔLE JOURNALIER DES PRÉSENCES AVEC CASES OMR OPTIQUES";
        $omrToken = sprintf("MOCAS-ATT:%d:%s:%s", $classe->id, $date->format('Ymd'), $school->code ?? 'SCH');
    @endphp

    @include('partials.official-header', [
        'school'           => $school,
        'documentTitle'    => "REGISTRE D'APPEL & FICHE DE PRÉSENCE JOURNALIÈRE (OMR)",
        'documentSubtitle' => $docSubtitle,
        'themeColor'       => '#0f172a',
    ])

    <!-- Barre méta de la classe, journée et Code Identifiant Scan -->
    <div class="omr-header-bar">
        <div>
            <span>CLASSE : </span>
            <strong style="color: #38bdf8; font-size: 8.5pt;">{{ strtoupper($classe->nom) }}</strong>
            @if($classe->section)
                <span> ({{ strtoupper($classe->section) }})</span>
            @endif
            <span style="margin-left: 10px; color: #94a3b8;">|</span>
            <span style="margin-left: 10px;">DATE : </span>
            <strong style="color: #fde047; font-size: 8.5pt;">{{ strtoupper($jour) }} {{ $date->format('d/m/Y') }}</strong>
            <span style="margin-left: 10px; color: #94a3b8;">|</span>
            <span style="margin-left: 10px;">EFFECTIF : </span>
            <strong style="color: #10b981;">{{ $classe->eleves->count() }} ÉLÈVES</strong>
        </div>

        <div style="display: flex; align-items: center; gap: 6px;">
            <span style="font-size: 6pt; text-transform: uppercase; color: #94a3b8;">Code Scan OMR :</span>
            <div class="omr-token-box">{{ $omrToken }}</div>
        </div>
    </div>

    <!-- Tableau d'appel avec cases calibrées OMR -->
    <table class="attendance-table">
        <thead>
            <tr>
                <th class="col-num" rowspan="2">N°</th>
                <th rowspan="2" style="text-align:left; padding-left: 5px;">NOM &amp; PRÉNOM DE L'ÉLÈVE</th>
                <th class="col-mat" rowspan="2">MATRICULE</th>
                @foreach($slots as $slot)
                    <th class="th-slot">
                        <div class="slot-time">{{ $slot->heure_debut }} - {{ $slot->heure_fin }}</div>
                        <div class="slot-subject">{{ $slot->matiere->nom ?? 'COURS' }}</div>
                        @if(!empty($slot->teacher))
                            <div class="slot-teacher">{{ $slot->teacher->name }}</div>
                        @endif
                    </th>
                @endforeach
                <th class="col-total" rowspan="2">TOTAL<br>ABS.</th>
            </tr>
            <tr>
                @foreach($slots as $slot)
                    <th style="font-size: 5.5pt; color: #334155; padding: 1px 0; background: #cbd5e1; font-weight: 900;">
                        [ P ] &nbsp; [ A ]
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($classe->eleves as $eleve)
            <tr data-student-id="{{ $eleve->id }}" data-matricule="{{ $eleve->MATRICULE }}">
                <td class="col-num">{{ $loop->iteration }}</td>
                <td class="col-name">{{ strtoupper($eleve->nom) }} {{ $eleve->prenom }}</td>
                <td class="col-mat">{{ $eleve->MATRICULE ?? '—' }}</td>
                @foreach($slots as $slot)
                    <td class="omr-cell" data-slot-id="{{ $slot->order ?? $loop->iteration }}">
                        <div class="omr-boxes-pair">
                            <div class="omr-box-item omr-box-p">
                                <span>P</span>
                                <div class="omr-square"></div>
                            </div>
                            <div class="omr-box-item omr-box-a">
                                <span>A</span>
                                <div class="omr-square"></div>
                            </div>
                        </div>
                    </td>
                @endforeach
                <td class="col-total">&nbsp;</td>
            </tr>
            @endforeach

            <!-- Ligne Récapitulatif : Présents -->
            <tr class="recap-row">
                <td colspan="3" style="text-align:right; padding-right:6px; text-transform:uppercase;">TOTAL ÉLÈVES PRÉSENTS :</td>
                @foreach($slots as $slot)
                    <td style="text-align:center;">&nbsp;</td>
                @endforeach
                <td>&nbsp;</td>
            </tr>

            <!-- Ligne Récapitulatif : Absents -->
            <tr class="recap-row">
                <td colspan="3" style="text-align:right; padding-right:6px; text-transform:uppercase; color:#b91c1c;">TOTAL ÉLÈVES ABSENTS :</td>
                @foreach($slots as $slot)
                    <td style="text-align:center;">&nbsp;</td>
                @endforeach
                <td>&nbsp;</td>
            </tr>

            <!-- Ligne Visa Enseignant -->
            <tr class="recap-row-sign">
                <td colspan="3" style="text-align:right; padding-right:6px; text-transform:uppercase;">VISA DU PROFESSEUR :</td>
                @foreach($slots as $slot)
                    <td style="text-align:center; font-size:4.8pt; color:#94a3b8;">Visa</td>
                @endforeach
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <!-- Footer OMR et Signatures -->
    <div class="footer-grid">
        <div class="legend-box">
            <strong>CONSIGNE DE COCHAGE SCAN OMR :</strong><br>
            • Remplir ou cocher clairement d'une croix noire ou bleue la case <strong>[ P ]</strong> (Présent) ou <strong>[ A ]</strong> (Absent).<br>
            • Ne pas plier la feuille ni tacher les 4 repères carrés noirs situés aux angles de la page.
        </div>

        <div class="signature-zone">
            <div class="sig-box">
                <p>Le Surveillant Général</p>
                <div class="sig-line"></div>
                <span style="font-size:5pt;color:#64748b;">Visa &amp; Contrôle d'appel</span>
            </div>
            <div class="sig-box">
                <p>Le Censeur</p>
                <div class="sig-line"></div>
                <span style="font-size:5pt;color:#64748b;">Visa académique</span>
            </div>
            <div class="sig-box">
                <p>@php $ht = isset($school) ? (is_array($school) ? ($school['head_title'] ?? 'Proviseur') : ($school->head_title ?? 'Proviseur')) : 'Proviseur'; if(!preg_match('/^(le|la|l')/i', $ht)) { $ht = 'Le ' . $ht; } @endphp{{ $ht }}</p>
                <div class="sig-line"></div>
                <span style="font-size:5pt;color:#64748b;">Direction de l'établissement</span>
            </div>
        </div>
    </div>
</div>

</body>
</html>
