<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
@php
    // ── Normalisation sécurisée de $student (Objet ou Array) ──
    $studentObj = is_object($student ?? null) ? $student : (object)($student ?? []);
    $studentNom = $studentObj->nom ?? ($student['nom'] ?? '');
    $studentPrenom = $studentObj->prenom ?? ($student['prenom'] ?? '');
    $studentMatricule = $studentObj->MATRICULE ?? ($studentObj->matricule ?? ($student['MATRICULE'] ?? ($student['matricule'] ?? '—')));
    $studentSexe = ($studentObj->sexe ?? ($student['sexe'] ?? 'M')) === 'F' ? 'F' : 'M';
    $studentLieu = $studentObj->lieu_naissance ?? ($student['lieu_naissance'] ?? '—');
    $studentAdresse = $studentObj->adresse ?? ($student['adresse'] ?? ($studentObj->parent_phone ?? ($student['parent_phone'] ?? '—')));
    
    $studentDateNaiss = '—';
    $rawDate = $studentObj->date_naissance ?? ($student['date_naissance'] ?? null);
    if ($rawDate) {
        try {
            $studentDateNaiss = \Carbon\Carbon::parse($rawDate)->format('d/m/Y');
        } catch (\Throwable $e) {
            $studentDateNaiss = (string)$rawDate;
        }
    }

    // ── Normalisation sécurisée de $school (Objet ou Array) ──
    $schoolObj = is_object($school ?? null) ? $school : (object)($school ?? []);
    $schoolName = $schoolObj->name ?? ($school['name'] ?? 'COMPLEXE SCOLAIRE BILINGUE ERIC ET NATHAN');
    $schoolCity = $schoolObj->city ?? ($school['city'] ?? 'Ngaoundéré');
    $schoolRegion = $schoolObj->region ?? ($school['region'] ?? 'ADAMAOUA');
    $schoolDepartement = $schoolObj->departement ?? ($school['departement'] ?? 'VINA');
    $schoolContacts = $schoolObj->contacts ?? ($school['contacts'] ?? '');
    $schoolLogo = $schoolObj->logo_path ?? ($school['logo_path'] ?? null);
    $schoolYear = $schoolObj->academic_year ?? ($school['academic_year'] ?? '2025-2026');
    $schoolHeadTitle = $schoolObj->head_title ?? ($school['head_title'] ?? null);

    // ── Normalisation classe_info ──
    $classeNom = is_array($classe_info ?? null) ? ($classe_info['nom'] ?? '5è') : ($classe_info->nom ?? '5è');
    $classeSection = is_array($classe_info ?? null) ? ($classe_info['section'] ?? null) : ($classe_info->section ?? null);
    $anneeAcad = is_array($classe_info ?? null) ? ($classe_info['annee_academique'] ?? $schoolYear) : ($classe_info->annee_academique ?? $schoolYear);

    // ── Normalisation prof_principal ──
    $profName = 'M. NGUIEBE';
    if (!empty($prof_principal)) {
        $profName = is_array($prof_principal) ? ($prof_principal['name'] ?? 'Non assigné') : ($prof_principal->name ?? 'Non assigné');
    }

    $trimestreVal = (int)($trimestre ?? 1);
    $seq1 = ($trimestreVal * 2) - 1;
    $seq2 = $trimestreVal * 2;
    $trimLabels = ['1' => 'PREMIER', '2' => 'DEUXIEME', '3' => 'TROISIEME'];
    $trimLabel = $trimLabels[(string)$trimestreVal] ?? 'TRIMESTRE ' . $trimestreVal;

    // ── Résolution photo élève ──
    $studentPhotoSrc = null;
    $rawPhoto = $studentObj->photo_path ?? ($student['photo_path'] ?? null);
    if ($rawPhoto) {
        if (str_starts_with($rawPhoto, 'http://') || str_starts_with($rawPhoto, 'https://')) {
            $studentPhotoSrc = $rawPhoto;
        } else {
            $cleanPath = ltrim(preg_replace('#^storage/#', '', $rawPhoto), '/');
            $candidates = [
                storage_path('app/public/' . $cleanPath),
                public_path('storage/' . $cleanPath),
                public_path($cleanPath),
            ];
            foreach ($candidates as $filePath) {
                if (file_exists($filePath) && is_file($filePath)) {
                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    $mime = in_array($ext, ['jpg', 'jpeg']) ? 'image/jpeg' : 'image/' . $ext;
                    $studentPhotoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($filePath));
                    break;
                }
            }
            if (!$studentPhotoSrc) {
                $studentPhotoSrc = asset('storage/' . $cleanPath);
            }
        }
    }
@endphp
<title>Bulletin de Notes Trimestriel — {{ $studentNom }} {{ $studentPrenom }}</title>
<style>
    @page {
        margin: 4mm 6mm 4mm 6mm;
        size: A4 portrait;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
    }
    body {
        font-size: 6.5pt;
        color: #0f172a;
        line-height: 1.15;
        background: #ffffff;
    }

    /* ── EN-TÊTE OFFICIEL BILINGUE ── */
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
        width: 36%;
        text-align: center;
        vertical-align: top;
        font-size: 5.4pt;
        line-height: 1.2;
    }
    .hdr-center {
        width: 28%;
        text-align: center;
        vertical-align: middle;
    }
    .rep-title {
        font-weight: 800;
        text-transform: uppercase;
        font-size: 5.9pt;
        letter-spacing: 0.2px;
    }
    .rep-sub {
        font-style: italic;
        font-size: 5.1pt;
        color: #475569;
    }
    .separator-stars {
        font-size: 4.8pt;
        color: #64748b;
        margin: 0.3mm 0;
    }
    .school-name-hdr {
        font-size: 7.2pt;
        font-weight: 900;
        color: #0f172a;
        text-transform: uppercase;
        margin-top: 0.5mm;
    }

    /* ── SECTION IDENTITÉ & PHOTO (MODÈLE EXCEL) ── */
    .identity-container {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.8mm;
        border: 0.8px solid #334155;
    }
    .title-cell {
        background-color: #f1f5f9;
        color: #0f172a;
        text-align: center;
        padding: 1.1mm 2mm;
        font-weight: 900;
        font-size: 8pt;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        border-bottom: 0.8px solid #334155;
    }
    .id-row-cell {
        padding: 0.9mm 1.4mm;
        border: 0.5px solid #cbd5e1;
        font-size: 6.4pt;
        vertical-align: middle;
    }
    .id-tag {
        color: #475569;
        font-size: 5.8pt;
        font-weight: 700;
    }
    .id-strong {
        font-weight: 800;
        color: #0f172a;
    }
    .photo-cell {
        width: 22mm;
        text-align: center;
        vertical-align: middle;
        padding: 1mm;
        background: #f8fafc;
        border-left: 0.8px solid #334155;
    }
    .student-photo {
        width: 20mm;
        height: 23mm;
        object-fit: cover;
        border: 0.5px solid #94a3b8;
        display: block;
        margin: 0 auto;
    }
    .photo-placeholder {
        width: 20mm;
        height: 23mm;
        border: 0.6px dashed #94a3b8;
        line-height: 23mm;
        text-align: center;
        font-size: 5.8pt;
        font-weight: bold;
        color: #94a3b8;
        background: #ffffff;
        margin: 0 auto;
    }

    /* ── TABLEAU DES MATIÈRES & NOTES ── */
    .notes-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.6mm;
        font-size: 6.3pt;
        border: 0.8px solid #334155;
    }
    .notes-table th {
        background-color: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        padding: 1mm 0.5mm;
        border: 0.6px solid #334155;
        text-align: center;
        font-size: 5.9pt;
        text-transform: uppercase;
    }
    .notes-table td {
        padding: 0.75mm 0.6mm;
        border: 0.5px solid #cbd5e1;
        text-align: center;
        vertical-align: middle;
    }
    .notes-table tr:nth-child(even) td {
        background-color: #fafafa;
    }
    .td-matiere {
        text-align: left !important;
        font-weight: 600;
        color: #0f172a;
        width: 26%;
        padding-left: 1.5mm !important;
    }
    .td-teacher {
        font-size: 5.7pt;
        color: #334155;
        text-align: left !important;
        width: 17%;
        padding-left: 1mm !important;
    }
    .group-header-row td {
        background-color: #e2e8f0 !important;
        font-weight: 800;
        text-align: left !important;
        padding: 0.8mm 1.5mm;
        font-size: 6.2pt;
        text-transform: uppercase;
        color: #0f172a;
        border-top: 0.75px solid #334155 !important;
        border-bottom: 0.6px solid #334155 !important;
    }
    .group-subtotal-row td {
        background-color: #f8fafc !important;
        font-weight: bold;
        border-top: 0.65px solid #334155 !important;
        border-bottom: 0.65px solid #334155 !important;
        font-size: 6.2pt;
        padding: 0.8mm 1mm;
    }
    .grand-total-row td {
        background-color: #e2e8f0 !important;
        font-weight: 900;
        border-top: 0.9px solid #0f172a !important;
        border-bottom: 0.9px solid #0f172a !important;
        font-size: 6.7pt;
        padding: 1mm 1mm;
    }

    /* ── GRILLE ÉVALUATIONS & CLASSEMENT (LIGNES 29-30 DU MODÈLE) ── */
    .eval-summary-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.6mm;
        border: 0.8px solid #334155;
        font-size: 6.3pt;
    }
    .eval-summary-table th {
        background-color: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        padding: 0.85mm 0.5mm;
        border: 0.6px solid #334155;
        text-align: center;
        font-size: 5.7pt;
        text-transform: uppercase;
    }
    .eval-summary-table td {
        padding: 1mm 0.6mm;
        border: 0.6px solid #334155;
        text-align: center;
        font-weight: bold;
        font-size: 6.8pt;
        background-color: #ffffff;
    }

    /* ── BAS DE PAGE : CONSEIL, DISCIPLINE & VISA (LIGNES 31-37 DU MODÈLE) ── */
    .bottom-layout {
        width: 100%;
        border-collapse: collapse;
        border: 0.8px solid #334155;
        margin-bottom: 1.2mm;
    }
    .bottom-layout td {
        vertical-align: top;
        border: 0.5px solid #cbd5e1;
    }
    .box-title {
        background-color: #f1f5f9;
        font-weight: 800;
        font-size: 5.9pt;
        text-transform: uppercase;
        padding: 0.7mm 1.2mm;
        border-bottom: 0.5px solid #334155;
        color: #0f172a;
    }
    .inner-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 5.9pt;
    }
    .inner-table td {
        padding: 0.65mm 1mm;
        border: 0.4px solid #e2e8f0;
    }

    /* ── BARÈME OFFICIEL (LIGNE 37 DU MODÈLE) ── */
    .bareme-footer {
        border-top: 0.5px dashed #64748b;
        padding-top: 0.8mm;
        text-align: center;
        font-size: 5.3pt;
        font-style: italic;
        color: #334155;
    }

    /* ── FILIGRANE LOGO ── */
    .page-container {
        position: relative;
    }
    .watermark {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 0;
        pointer-events: none;
        opacity: 0.07;
        width: 120mm;
        height: 120mm;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .watermark img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .watermark-text {
        font-size: 32pt;
        font-weight: 900;
        color: #0f172a;
        text-align: center;
        text-transform: uppercase;
        letter-spacing: 2px;
        line-height: 1.1;
    }
    /* Tout le contenu passe au-dessus du filigrane */
    .official-header,
    .identity-container,
    .notes-table,
    .eval-summary-table,
    .bottom-layout,
    .bareme-footer {
        position: relative;
        z-index: 1;
    }

    @media print {
        .no-print { display: none !important; }
        body { margin: 0; padding: 0; background: white; }
        .watermark { position: fixed; }
    }
    @media screen {
        body { background: #f1f5f9; padding: 20px 0; }
        .page-container {
            max-width: 210mm;
            margin: 0 auto;
            background: white;
            padding: 5mm 7mm;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .print-bar {
            max-width: 210mm;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 10px 18px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .print-btn {
            background: #059669;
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
        <strong>Aperçu du Bulletin Trimestriel Officiel (Conforme MINESEC)</strong>
        <span style="color:#666; font-size:11px; margin-left:10px;">Format A4 portrait — Modèle 5è exact</span>
    </div>
    <button onclick="window.print()" class="print-btn">
        Imprimer / Enregistrer en PDF
    </button>
</div>

<div class="page-container">

    {{-- ── FILIGRANE LOGO ÉTABLISSEMENT ── --}}
    <div class="watermark">
        @php
            $wmLogoSrc = null;
            if (!empty($schoolLogo)) {
                $wmPath = storage_path('app/public/' . ltrim(preg_replace('#^storage/#', '', $schoolLogo), '/'));
                if (file_exists($wmPath) && is_file($wmPath)) {
                    $ext = strtolower(pathinfo($wmPath, PATHINFO_EXTENSION));
                    $mime = in_array($ext, ['jpg','jpeg']) ? 'image/jpeg' : 'image/' . $ext;
                    $wmLogoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($wmPath));
                }
            }
        @endphp
        @if($wmLogoSrc)
            <img src="{{ $wmLogoSrc }}" alt="filigrane" />
        @else
            <div class="watermark-text">{{ $schoolName }}</div>
        @endif
    </div>

    {{-- ── 1. EN-TÊTE OFFICIEL BILINGUE (LIGNES 1 À 7 DU MODÈLE EXCEL) ── --}}
    <div class="official-header">
        <table class="header-table">
            <tr>
                {{-- VOLET ANGLAIS (GAUCHE) --}}
                <td class="hdr-left">
                    <div class="rep-title">REPUBLIC OF CAMEROON</div>
                    <div class="rep-sub">Peace – Work – Fatherland</div>
                    <div class="separator-stars">********</div>
                    <div>MINISTRY OF SECONDARY EDUCATION</div>
                    <div class="separator-stars">*********</div>
                    <div>REGIONAL DELEGATION OF SECONDARY EDUCATION OF {{ strtoupper($schoolRegion) }}</div>
                    <div class="separator-stars">********</div>
                    <div>DIVISIONAL DELEGATION OF {{ strtoupper($schoolDepartement) }}</div>
                    <div class="separator-stars">*******</div>
                    <div class="school-name-hdr">{{ strtoupper($schoolName) }}</div>
                    <div class="separator-stars">***********</div>
                    @if(!empty($schoolContacts))
                        <div>Tél : {{ $schoolContacts }}</div>
                    @endif
                    <div style="font-weight:bold; margin-top:0.3mm;">School Year {{ $anneeAcad }}</div>
                </td>

                {{-- LOGO ÉCOLE / ARMOIRIES (CENTRE) --}}
                <td class="hdr-center">
                    @if(!empty($schoolLogo))
                        <img src="{{ asset('storage/' . $schoolLogo) }}" alt="Logo" style="max-height: 14mm; max-width: 20mm; display:block; margin:0 auto;" />
                    @else
                        <div style="font-size:7pt; font-weight:bold; color:#64748b; border:1px dashed #cbd5e1; padding:3mm; border-radius:4px; display:inline-block;">
                            ARMOIRIES / LOGO
                        </div>
                    @endif
                </td>

                {{-- VOLET FRANÇAIS (DROITE) --}}
                <td class="hdr-right">
                    <div class="rep-title">RÉPUBLIQUE DU CAMEROUN</div>
                    <div class="rep-sub">Paix – Travail – Patrie</div>
                    <div class="separator-stars">********</div>
                    <div>MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES</div>
                    <div class="separator-stars">*********</div>
                    <div>DÉLÉGATION RÉGIONALE DES ENSEIGNEMENTS SECONDAIRES DE {{ strtoupper($schoolRegion) }}</div>
                    <div class="separator-stars">********</div>
                    <div>DÉLÉGATION DÉPARTEMENTALE DE {{ strtoupper($schoolDepartement) }}</div>
                    <div class="separator-stars">********</div>
                    <div class="school-name-hdr">{{ strtoupper($schoolName) }}</div>
                    <div class="separator-stars">**********</div>
                    @if(!empty($schoolContacts))
                        <div>Tél : {{ $schoolContacts }}</div>
                    @endif
                    <div style="font-weight:bold; margin-top:0.3mm;">Année Scolaire {{ $anneeAcad }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ── 2. BANDEAU TITRE + IDENTITÉ ÉLÈVE + PHOTO (LIGNES 8 À 11 DU MODÈLE EXCEL) ── --}}
    <table class="identity-container">
        <tr>
            <td colspan="3" class="title-cell">
                BULLETIN DE NOTES DU {{ $trimLabel }} TRIMESTRE
            </td>
            <td rowspan="4" class="photo-cell">
                @if($studentPhotoSrc)
                    <img src="{{ $studentPhotoSrc }}" alt="Photo" class="student-photo" />
                @else
                    <div class="photo-placeholder">Photo</div>
                @endif
            </td>
        </tr>
        <tr>
            <td style="width: 48%;" class="id-row-cell">
                <span class="id-tag">Nom(s) et prénom(s) :</span>
                <span class="id-strong" style="font-size:7.4pt; margin-left:1mm;">{{ strtoupper($studentNom) }} {{ $studentPrenom }}</span>
            </td>
            <td style="width: 28%;" class="id-row-cell">
                <span class="id-tag">Classe :</span>
                <span class="id-strong" style="margin-left:1mm;">{{ $classeNom }} @if($classeSection) ({{ $classeSection }}) @endif</span>
            </td>
            <td style="width: 24%;" class="id-row-cell">
                <span class="id-tag">Effectif :</span>
                <span class="id-strong" style="margin-left:1mm;">{{ $effectif_total ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td class="id-row-cell">
                <span class="id-tag">Sexe :</span> <span class="id-strong">{{ $studentSexe }}</span>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <span class="id-tag">Né(e) le :</span> <span class="id-strong">{{ $studentDateNaiss }}</span>
                &nbsp;&nbsp;<span class="id-tag">à :</span> <span class="id-strong">{{ $studentLieu }}</span>
            </td>
            <td colspan="2" class="id-row-cell">
                <span class="id-tag">Matricule :</span>
                <span class="id-strong" style="font-family:monospace; font-size:7pt; margin-left:1mm;">{{ $studentMatricule }}</span>
            </td>
        </tr>
        <tr>
            <td class="id-row-cell">
                <span class="id-tag">Adresse des parents :</span>
                <span class="id-strong" style="margin-left:1mm;">{{ $studentAdresse }}</span>
            </td>
            <td colspan="2" class="id-row-cell">
                <span class="id-tag">P.Principal :</span>
                <span class="id-strong" style="margin-left:1mm;">{{ $profName }}</span>
            </td>
        </tr>
    </table>

    {{-- ── 3. TABLEAU DES NOTES & MATIÈRES (9 COLONNES STRICTES - LIGNES 12 À 28) ── --}}
    <table class="notes-table">
        <thead>
            <tr>
                <th class="td-matiere">Matières</th>
                <th style="width: 8%;">EVAL {{ $seq1 }}</th>
                <th style="width: 8%;">EVAL {{ $seq2 }}</th>
                <th style="width: 8.5%;">Trim {{ $trimestreVal }}</th>
                <th style="width: 6%;">Coef</th>
                <th style="width: 8.5%;">Note*coef</th>
                <th style="width: 7.5%;">Moyenne</th>
                <th style="width: 17%;">Appréciation</th>
                <th class="td-teacher">Enseignants/Signatures</th>
            </tr>
        </thead>
        <tbody>
            @php
                $groupesList = !empty($groupes) ? $groupes : [
                    1 => ['id' => 1, 'nom' => 'Premier groupe', 'matieres' => ($notes ?? []), 'total_coef' => ($total_coef ?? 0), 'total_note_coef' => ($total_note_coef ?? 0), 'moyenne' => ($moyenne_eleve ?? null)]
                ];
            @endphp

            @foreach($groupesList as $gId => $grp)
                @if(count($groupesList) > 1)
                    <tr class="group-header-row">
                        <td colspan="9">{{ strtoupper($grp['nom'] ?? 'GROUPE') }}</td>
                    </tr>
                @endif

                @foreach(($grp['matieres'] ?? []) as $n)
                    @php
                        $val1 = $n['note_seq1'] ?? null;
                        $val2 = $n['note_seq2'] ?? null;
                        $moyMat = $n['note'] ?? null;
                        $coefMat = $n['coef'] ?? 1;
                        $nc = $n['note_coef'] ?? ($moyMat !== null ? round($moyMat * $coefMat, 2) : null);
                        $app = $n['appreciation'] ?? '—';
                    @endphp
                    <tr>
                        <td class="td-matiere">
                            {{ $n['nom'] ?? '—' }}
                            @if(!empty($n['attribut'])) <span style="font-size:5.2pt; color:#64748b;">({{ $n['attribut'] }})</span> @endif
                        </td>
                        <td>{{ $val1 !== null ? number_format($val1, 2) : '—' }}</td>
                        <td>{{ $val2 !== null ? number_format($val2, 2) : '—' }}</td>
                        <td style="font-weight:bold; {{ $moyMat !== null && $moyMat < 10 ? 'color:#dc2626;' : '' }}">
                            {{ $moyMat !== null ? number_format($moyMat, 2) : '—' }}
                        </td>
                        <td style="font-weight:bold;">{{ $coefMat }}</td>
                        <td style="font-weight:bold;">{{ $nc !== null ? number_format($nc, 2) : '—' }}</td>
                        <td style="color:#475569;">
                            {{ $moyMat !== null ? number_format($moyMat, 2) : '—' }}
                        </td>
                        <td style="font-weight:bold; font-size:5.8pt; {{ $app === 'Non Acquis' ? 'color:#dc2626;' : ($app === 'Expert' ? 'color:#059669;' : '') }}">
                            {{ $app }}
                        </td>
                        <td class="td-teacher">{{ $n['enseignant_nom'] ?? '—' }}</td>
                    </tr>
                @endforeach

                <tr class="group-subtotal-row">
                    <td colspan="4" class="td-matiere" style="font-weight:bold;">
                        Total des matières du {{ strtolower($grp['nom'] ?? '') }}
                    </td>
                    <td style="font-weight:bold;">{{ $grp['total_coef'] ?? 0 }}</td>
                    <td style="font-weight:bold;">{{ number_format($grp['total_note_coef'] ?? 0, 2) }}</td>
                    <td colspan="2" style="font-weight:bold; text-align:right; padding-right:1mm;">
                        Moyenne du {{ strtolower($grp['nom'] ?? '') }} :
                    </td>
                    <td style="font-weight:bold; font-size:6.7pt; color:#0f172a;">
                        {{ ($grp['moyenne'] ?? null) !== null ? number_format($grp['moyenne'], 2) . ' / 20' : '—' }}
                    </td>
                </tr>
            @endforeach

            <tr class="grand-total-row">
                <td colspan="4" class="td-matiere" style="font-weight:900;">
                    Totaux
                </td>
                <td style="font-weight:900;">{{ $total_coef ?? 0 }}</td>
                <td style="font-weight:900;">{{ number_format($total_note_coef ?? 0, 2) }}</td>
                <td colspan="2" style="font-weight:900; text-align:right; padding-right:1mm;">
                    Moyenne du {{ strtolower($trimLabel) }} trimestre :
                </td>
                <td style="font-weight:900; font-size:7.4pt; color:{{ ($moyenne_eleve ?? null) !== null && $moyenne_eleve >= 10 ? '#059669' : '#dc2626' }};">
                    {{ ($moyenne_eleve ?? null) !== null ? number_format($moyenne_eleve, 2) . ' / 20' : '—' }}
                </td>
            </tr>
        </tbody>
    </table>

    {{-- ── 4. GRILLE ÉVALUATIONS & CLASSEMENT (LIGNES 29-30 DU MODÈLE EXCEL) ── --}}
    <table class="eval-summary-table">
        <thead>
            <tr>
                <th style="width: 14%;">Evaluations</th>
                <th style="width: 10%;">Eval {{ $seq1 }}</th>
                <th style="width: 10%;">Eval {{ $seq2 }}</th>
                <th style="width: 12%;">Moyenne</th>
                <th style="width: 11%;">Moy Premier</th>
                <th style="width: 11%;">Moy dernier</th>
                <th style="width: 12%;">Mention</th>
                <th style="width: 10%;">Rang</th>
                <th style="width: 10%;">Moy Gén</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="font-weight:800; text-transform:uppercase; font-size:6.2pt; background:#f8fafc;">Bilan</td>
                <td>{{ isset($eval1_moyenne) && $eval1_moyenne !== null ? number_format($eval1_moyenne, 2) : '—' }}</td>
                <td>{{ isset($eval2_moyenne) && $eval2_moyenne !== null ? number_format($eval2_moyenne, 2) : '—' }}</td>
                <td style="color:#0f172a; font-size:7.4pt;">
                    {{ ($moyenne_eleve ?? null) !== null ? number_format($moyenne_eleve, 2) : '—' }}
                </td>
                <td>{{ ($moyenne_premier ?? null) !== null ? number_format($moyenne_premier, 2) : '—' }}</td>
                <td>{{ ($moyenne_dernier ?? null) !== null ? number_format($moyenne_dernier, 2) : '—' }}</td>
                <td style="color:{{ in_array($mention ?? '', ['Médiocre', 'Insuffisant']) ? '#dc2626' : '#0f172a' }};">
                    {{ $mention ?? '—' }}
                </td>
                <td style="font-size:7.4pt; color:#0f172a;">
                    {{ ($rang ?? null) ? $rang . ($rang === 1 ? 'er' : 'e') : '—' }}
                </td>
                <td>{{ ($moyenne_classe ?? null) !== null ? number_format($moyenne_classe, 2) : '—' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ── 5. BAS DE PAGE : CONSEIL, DISCIPLINE & VISA DIRECTION (LIGNES 31 À 37 DU MODÈLE EXCEL) ── --}}
    <table class="bottom-layout">
        <tr>
            <td style="width: 65%;">
                <div class="box-title">CONSEIL DE CLASSE &amp; PEDAGOGIE</div>
                <table class="inner-table">
                    <tr>
                        <td style="width: 38%; font-weight:bold; background:#fafafa;">VOLET DISCIPLINAIRE</td>
                        <td style="width: 32%; font-weight:bold;">Tableau d'honneur</td>
                        <td style="width: 30%; text-align:center; font-weight:900; font-size:6.8pt; {{ ($tableau_honneur ?? 'NON') === 'OUI' ? 'color:#059669;' : 'color:#dc2626;' }}">
                            {{ $tableau_honneur ?? 'NON' }}
                        </td>
                    </tr>
                    <tr>
                        <td rowspan="2" style="font-weight:bold; vertical-align:middle; background:#fafafa;">ABSENCES</td>
                        <td>Justifiés : <strong>{{ $discipline['absences_justifiees'] ?? 0 }} h</strong></td>
                        <td>N, Just : <strong>{{ $discipline['absences'] ?? 0 }} h</strong></td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            Avertissements : <strong>{{ $discipline['avertissements'] ?? 0 }}</strong>
                            &nbsp;|&nbsp;
                            Blâmes : <strong>{{ $discipline['blames'] ?? 0 }}</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold; background:#fafafa;">ASSIDUITE TRIMESTRIELLE</td>
                        <td colspan="2">
                            <strong>{{ $discipline['conduite'] ?? 'Bonne' }}</strong>
                            @if(!empty($discipline['exclusions'])) — Exclusions : {{ $discipline['exclusions'] }} j @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold; background:#fafafa;">SIGNATURE DE PARENTS</td>
                        <td colspan="2" style="height: 6mm; vertical-align:bottom; font-size:5pt; color:#64748b;">
                            Vu et pris connaissance
                        </td>
                    </tr>
                </table>
            </td>

            <td style="width: 35%; padding: 1.5mm; text-align:center;">
                <div style="font-size:5.8pt; font-style:italic; color:#475569; margin-bottom:1mm; text-align:right;">
                    {{ $schoolCity }}, le {{ now()->format('d/m/Y') }}
                </div>
                <div style="font-weight:800; font-size:6.3pt; text-transform:uppercase; margin-bottom:1.5mm;">
                    {{ \App\Models\School::formatHeadTitle($schoolHeadTitle) }}
                </div>
                <div style="height: 14mm;"></div>
                <div style="border-top:0.5px dashed #94a3b8; font-size:5.2pt; color:#64748b; padding-top:0.4mm;">
                    Signature &amp; Cachet Officiel
                </div>
            </td>
        </tr>
    </table>

    {{-- ── 6. BARÈME DES APPRÉCIATIONS APC (LIGNE 37 DU MODÈLE EXCEL) ── --}}
    <div class="bareme-footer">
        18-20 (Expert) ; 15-17 (Acquis) ; 11-14 (En cours d'acquisition) ; 0-10 (Non acquis)
    </div>

</div>

</body>
</html>
