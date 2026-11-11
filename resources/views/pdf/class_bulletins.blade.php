<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
<title>Bulletins de Notes — Classe {{ $classe->nom }} — {{ $isTrimestre ? 'Trimestre ' . $trimestre : 'Séquence ' . $sequence }}</title>
@php
    $colors = [
        'emerald'  => ['main' => '#059669', 'light' => '#ecfdf5', 'text' => '#065f46', 'border' => '#047857'],
        'blue'     => ['main' => '#2563eb', 'light' => '#eff6ff', 'text' => '#1e3a8a', 'border' => '#1d4ed8'],
        'violet'   => ['main' => '#7c3aed', 'light' => '#f5f3ff', 'text' => '#4c1d95', 'border' => '#6d28d9'],
        'red'      => ['main' => '#dc2626', 'light' => '#fef2f2', 'text' => '#7f1d1d', 'border' => '#b91c1c'],
        'orange'   => ['main' => '#ea580c', 'light' => '#fff7ed', 'text' => '#7c2d12', 'border' => '#c2410c'],
        'teal'     => ['main' => '#0d9488', 'light' => '#f0fdfa', 'text' => '#134e4a', 'border' => '#0f766e'],
        'indigo'   => ['main' => '#4f46e5', 'light' => '#eef2ff', 'text' => '#312e81', 'border' => '#4338ca'],
        'pink'     => ['main' => '#db2777', 'light' => '#fdf2f8', 'text' => '#831843', 'border' => '#be185d'],
    ];
    $theme = $colors[$school->theme_color ?? 'emerald'] ?? $colors['emerald'];
    $mainColor   = $theme['main'];
    $lightColor  = $theme['light'];
    $textColor   = $theme['text'];

    $trimLabels = ['1' => 'PREMIER', '2' => 'DEUXIEME', '3' => 'TROISIEME'];
    $trimLabel = $trimLabels[(string)$trimestre] ?? 'TRIMESTRE ' . $trimestre;
    $seq1 = ($trimestre * 2) - 1;
    $seq2 = $trimestre * 2;
@endphp
<style>
    @page {
        margin: 5mm 7mm 5mm 7mm;
        size: A4 portrait;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
    }
    body {
        font-size: 6.8pt;
        color: #1e293b;
        line-height: 1.15;
        background: #ffffff;
    }

    .page-container {
        width: 100%;
        background: #ffffff;
    }
    .page-break {
        page-break-after: always;
        break-after: page;
    }

    /* ── EN-TÊTE OFFICIEL ── */
    .official-header {
        width: 100%;
        margin-bottom: 1.8mm;
        border-bottom: 0.8px solid #334155;
        padding-bottom: 1.5mm;
    }
    .header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .hdr-left, .hdr-right {
        width: 35%;
        text-align: center;
        vertical-align: top;
        font-size: 5.8pt;
        line-height: 1.25;
    }
    .hdr-center {
        width: 30%;
        text-align: center;
        vertical-align: middle;
    }
    .rep-title {
        font-weight: 800;
        text-transform: uppercase;
        font-size: 6.2pt;
        letter-spacing: 0.2px;
    }
    .rep-sub {
        font-style: italic;
        font-size: 5.3pt;
        color: #475569;
    }
    .school-name {
        font-size: 8.5pt;
        font-weight: 900;
        color: {{ $mainColor }};
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 0.8mm;
    }
    .school-details {
        font-size: 5.4pt;
        color: #475569;
        margin-top: 0.4mm;
    }

    /* ── BANDEAU TITRE ÉLÉGANT ── */
    .title-banner {
        border: 1px solid {{ $mainColor }};
        background-color: {{ $lightColor }};
        color: {{ $textColor }};
        text-align: center;
        padding: 1.2mm 2mm;
        font-weight: 900;
        font-size: 8.2pt;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        margin-bottom: 1.8mm;
        border-radius: 2px;
    }

    /* ── CADRE IDENTITÉ ÉLÈVE ── */
    .identity-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2mm;
        border: 0.75px solid #475569;
    }
    .identity-table td {
        padding: 1mm 1.6mm;
        border: 0.5px solid #cbd5e1;
        font-size: 6.8pt;
        vertical-align: middle;
    }
    .id-label {
        color: #64748b;
        font-size: 5.5pt;
        text-transform: uppercase;
        font-weight: bold;
        letter-spacing: 0.2px;
    }
    .id-val {
        font-weight: bold;
        color: #0f172a;
    }
    .photo-cell {
        width: 20mm;
        text-align: center;
        vertical-align: middle;
        padding: 1mm !important;
        background: #f8fafc;
        border: 0.75px solid #475569 !important;
    }
    .student-photo {
        width: 18mm;
        height: 22mm;
        object-fit: cover;
        border: 0.5px solid #cbd5e1;
        display: block;
        margin: 0 auto;
    }
    .photo-placeholder {
        width: 18mm;
        height: 22mm;
        border: 0.5px dashed #94a3b8;
        line-height: 22mm;
        text-align: center;
        font-size: 5.5pt;
        font-weight: bold;
        color: #94a3b8;
        background: #ffffff;
        margin: 0 auto;
    }

    /* ── TABLEAU DES MATIÈRES ── */
    .notes-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2mm;
        font-size: 6.6pt;
        border: 0.75px solid #475569;
    }
    .notes-table th {
        background-color: #f8fafc;
        color: #0f172a;
        font-weight: 800;
        text-transform: uppercase;
        padding: 1.1mm 0.6mm;
        border: 0.6px solid #475569;
        text-align: center;
        font-size: 6.1pt;
    }
    .notes-table td {
        padding: 0.8mm 0.8mm;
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
    }
    .td-teacher {
        font-size: 5.8pt;
        color: #334155;
        text-align: left !important;
        width: 18%;
    }
    .group-header-row td {
        background-color: #f1f5f9 !important;
        font-weight: 800;
        text-align: left !important;
        padding: 0.9mm 1.8mm;
        font-size: 6.2pt;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #0f172a;
        border-top: 0.75px solid #475569 !important;
        border-bottom: 0.6px solid #475569 !important;
    }
    .group-subtotal-row td {
        background-color: #f8fafc !important;
        font-weight: bold;
        border-top: 0.6px solid #475569 !important;
        border-bottom: 0.6px solid #475569 !important;
        font-size: 6.4pt;
        padding: 0.9mm 1.2mm;
    }
    .grand-total-row td {
        background-color: #e2e8f0 !important;
        font-weight: 900;
        border-top: 1px solid #334155 !important;
        border-bottom: 1px solid #334155 !important;
        font-size: 6.9pt;
        padding: 1.1mm 1.2mm;
    }

    /* ── GRILLE ÉVALUATIONS & CLASSEMENT ── */
    .eval-summary-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2mm;
        border: 0.75px solid #475569;
        font-size: 6.6pt;
    }
    .eval-summary-table th {
        background-color: #f8fafc;
        color: #0f172a;
        font-weight: 800;
        padding: 0.9mm 0.6mm;
        border: 0.6px solid #475569;
        text-align: center;
        font-size: 5.8pt;
        text-transform: uppercase;
    }
    .eval-summary-table td {
        padding: 1.1mm 0.8mm;
        border: 0.6px solid #475569;
        text-align: center;
        font-weight: bold;
        font-size: 7pt;
        background-color: #ffffff;
    }

    /* ── CADRE CONSEIL DE CLASSE & DISCIPLINE ── */
    .footer-panel {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.5mm;
        border: 0.75px solid #475569;
    }
    .panel-col-discipline {
        width: 50%;
        vertical-align: top;
        border-right: 0.75px solid #475569;
        padding: 1.5mm 2mm;
    }
    .panel-col-signatures {
        width: 50%;
        vertical-align: top;
        padding: 1.5mm 2mm;
    }
    .panel-title {
        font-size: 6.2pt;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #0f172a;
        border-bottom: 0.6px solid #cbd5e1;
        padding-bottom: 0.6mm;
        margin-bottom: 1.2mm;
    }
    .discipline-grid {
        width: 100%;
        border-collapse: collapse;
        font-size: 6.1pt;
    }
    .discipline-grid td {
        padding: 0.7mm 0.9mm;
        border: 0.5px solid #e2e8f0;
    }

    /* ── SIGNATURES ── */
    .signatures-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1mm;
    }
    .signatures-table td {
        width: 33.33%;
        text-align: center;
        vertical-align: top;
        padding: 0.8mm 0.8mm;
        font-size: 5.8pt;
    }
    .sig-space {
        height: 8.5mm;
    }

    /* ── BARÈME EN BAS ── */
    .bareme-footer {
        border-top: 0.5px dashed #94a3b8;
        padding-top: 1mm;
        text-align: center;
        font-size: 5.5pt;
        font-style: italic;
        color: #64748b;
    }

    /* ── BARRE D'IMPRESSION FLOTTANTE ── */
    .no-print-bar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 55px;
        background: #0f172a;
        color: white;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 1000;
        box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    }
    .print-btn {
        background: {{ $mainColor }};
        color: white;
        border: none;
        padding: 9px 22px;
        border-radius: 8px;
        font-weight: 800;
        font-size: 11px;
        text-transform: uppercase;
        cursor: pointer;
    }

    @media print {
        .no-print, .no-print-bar { display: none !important; }
        body { margin: 0; padding: 0; background: white; }
    }
    @media screen {
        body { background: #cbd5e1; padding-top: 75px; padding-bottom: 40px; }
        .page-container {
            max-width: 210mm;
            margin: 0 auto 20px auto;
            padding: 8mm 10mm;
            box-shadow: 0 4px 25px rgba(0,0,0,0.15);
        }
    }
</style>
</head>
<body>

<div class="no-print-bar no-print">
    <div>
        <strong style="font-size:13px;">Impression Groupée — Classe {{ $classe->nom }}</strong>
        <span style="color:#94a3b8; font-size:12px; margin-left:12px;">
            ({{ count($reports) }} bulletin(s) prêt(s) à imprimer au format officiel)
        </span>
    </div>
    <div style="display:flex; gap:10px;">
        <button onclick="window.print()" class="print-btn">
            Imprimer tous les bulletins (A4)
        </button>
    </div>
</div>

@foreach($reports as $index => $rep)
@php
    $student = null;
    if (!empty($rep['student'])) {
        $student = is_object($rep['student']) ? $rep['student'] : (object)$rep['student'];
    } elseif (!empty($rep['notes'][0]['eleve_id'])) {
        $student = \App\Models\Eleve::find($rep['notes'][0]['eleve_id']);
    }
    if (!$student) {
        $student = new \App\Models\Eleve();
    }
    $studentPhotoSrc = null;
    $rawPhoto = $student->photo_path ?? null;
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

<div class="page-container {{ !$loop->last ? 'page-break' : '' }}">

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
                    @if(!empty($school->logo_path))
                        <img src="{{ asset('storage/' . $school->logo_path) }}" alt="Logo" style="max-height: 14mm; max-width: 20mm; display:block; margin:0 auto;" />
                    @endif
                    <div class="school-name">{{ $school->name ?? 'ÉTABLISSEMENT SCOLAIRE' }}</div>
                    @if(!empty($school->city) || !empty($school->contacts))
                        <div class="school-details">
                            {{ $school->city ?? '' }} @if(!empty($school->contacts)) — Tél: {{ $school->contacts }} @endif
                        </div>
                    @endif
                </td>
                <td class="hdr-right">
                    <div class="rep-title">REPUBLIC OF CAMEROON</div>
                    <div class="rep-sub">Peace – Work – Fatherland</div>
                    <div>MINISTRY OF SECONDARY EDUCATION</div>
                    <div style="margin-top:1mm; font-weight:bold;">Année Scolaire : {{ $rep['classe_info']['annee_academique'] ?? ($school->academic_year ?? '2025/2026') }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- BANDEAU TITRE DU BULLETIN --}}
    <div class="title-banner">
        @if($isTrimestre)
            BULLETIN DE NOTES DU {{ $trimLabel }} TRIMESTRE
        @else
            BULLETIN DE NOTES — SÉQUENCE {{ $sequence }}
        @endif
    </div>

    {{-- CADRE IDENTITÉ ÉLÈVE --}}
    <table class="identity-table">
        <tr>
            <td style="width: 48%;">
                <span class="id-label">Nom(s) et prénom(s) :</span><br/>
                <span class="id-val" style="font-size:8.5pt;">{{ strtoupper($student->nom) }} {{ $student->prenom }}</span>
            </td>
            <td style="width: 22%;">
                <span class="id-label">Classe :</span><br/>
                <span class="id-val">{{ $rep['classe_info']['nom'] ?? '—' }} @if(!empty($rep['classe_info']['section'])) ({{ $rep['classe_info']['section'] }}) @endif</span>
            </td>
            <td style="width: 14%;">
                <span class="id-label">Effectif :</span><br/>
                <span class="id-val">{{ $rep['effectif_total'] ?? '—' }}</span>
            </td>
            <td rowspan="3" class="photo-cell">
                @if($studentPhotoSrc)
                    <img src="{{ $studentPhotoSrc }}" alt="Photo" class="student-photo" />
                @else
                    <div class="photo-placeholder">PHOTO</div>
                @endif
            </td>
        </tr>
        <tr>
            <td>
                <span class="id-label">Sexe :</span> <span class="id-val">{{ ($student->sexe ?? '') === 'F' ? 'F' : 'M' }}</span>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <span class="id-label">Né(e) le :</span> <span class="id-val">{{ ($student->date_naissance ?? null) ? \Carbon\Carbon::parse($student->date_naissance)->format('d/m/Y') : '—' }}</span>
                &nbsp;&nbsp;
                <span class="id-label">À :</span> <span class="id-val">{{ $student->lieu_naissance ?? '—' }}</span>
            </td>
            <td colspan="2">
                <span class="id-label">Matricule :</span><br/>
                <span class="id-val" style="font-family:monospace;">{{ $student->MATRICULE ?? '—' }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="id-label">Adresse des parents :</span><br/>
                <span class="id-val">{{ $student->adresse ?? ($student->parent_phone ?? '—') }}</span>
            </td>
            <td colspan="2">
                <span class="id-label">P. Principal :</span><br/>
                <span class="id-val">{{ $rep['prof_principal']['name'] ?? 'Non assigné' }}</span>
            </td>
        </tr>
    </table>

    {{-- TABLEAU DES MATIÈRES AVEC GROUPES --}}
    <table class="notes-table">
        <thead>
            <tr>
                <th class="td-matiere">Matières</th>
                @if($isTrimestre)
                    <th style="width: 9%;">EVAL {{ $seq1 }}</th>
                    <th style="width: 9%;">EVAL {{ $seq2 }}</th>
                    <th style="width: 9%;">Trim {{ $trimestre }}</th>
                @else
                    <th style="width: 10%;">Note / 20</th>
                @endif
                <th style="width: 7%;">Coef</th>
                <th style="width: 10%;">Note*coef</th>
                <th style="width: 15%;">Appréciation</th>
                <th class="td-teacher">Enseignants / Signatures</th>
            </tr>
        </thead>
        <tbody>
            @php
                $groupesList = !empty($rep['groupes']) ? $rep['groupes'] : [
                    1 => ['id' => 1, 'nom' => 'Premier groupe', 'matieres' => $rep['notes'], 'total_coef' => $rep['total_coef'], 'total_note_coef' => $rep['total_note_coef'], 'moyenne' => $rep['moyenne_eleve']]
                ];
            @endphp

            @foreach($groupesList as $gId => $grp)
                @if(count($groupesList) > 1)
                    <tr class="group-header-row">
                        <td colspan="{{ $isTrimestre ? 8 : 6 }}">{{ strtoupper($grp['nom']) }}</td>
                    </tr>
                @endif

                @foreach($grp['matieres'] as $n)
                    @php
                        $val1 = $n['note_seq1'] ?? null;
                        $val2 = $n['note_seq2'] ?? null;
                        $moyMat = $n['note'] ?? null;
                        $nc = $n['note_coef'] ?? ($moyMat !== null ? round($moyMat * $n['coef'], 2) : null);
                        $app = $n['appreciation'] ?? '—';
                    @endphp
                    <tr>
                        <td class="td-matiere">
                            {{ $n['nom'] }}
                            @if(!empty($n['attribut'])) <span style="font-size:5.8pt; color:#64748b;">({{ $n['attribut'] }})</span> @endif
                        </td>
                        @if($isTrimestre)
                            <td>{{ $val1 !== null ? number_format($val1, 2) : '—' }}</td>
                            <td>{{ $val2 !== null ? number_format($val2, 2) : '—' }}</td>
                        @endif
                        <td style="font-weight:bold; {{ $moyMat !== null && $moyMat < 10 ? 'color:#dc2626;' : '' }}">
                            {{ $moyMat !== null ? number_format($moyMat, 2) : '—' }}
                        </td>
                        <td style="font-weight:bold;">{{ $n['coef'] }}</td>
                        <td style="font-weight:bold;">{{ $nc !== null ? number_format($nc, 2) : '—' }}</td>
                        <td style="font-weight:bold; font-size:6.3pt; {{ $app === 'Non Acquis' ? 'color:#dc2626;' : ($app === 'Expert' ? 'color:#059669;' : '') }}">
                            {{ $app }}
                        </td>
                        <td class="td-teacher">{{ $n['enseignant_nom'] ?? '—' }}</td>
                    </tr>
                @endforeach

                {{-- Ligne sous-total du groupe --}}
                <tr class="group-subtotal-row">
                    <td class="td-matiere" style="font-weight:bold;">
                        Total des matières du {{ strtolower($grp['nom']) }}
                    </td>
                    @if($isTrimestre)
                        <td>—</td>
                        <td>—</td>
                    @endif
                    <td style="font-weight:bold; font-size:6.8pt; color:{{ $mainColor }};">
                        Moy: {{ $grp['moyenne'] !== null ? number_format($grp['moyenne'], 2) : '—' }}
                    </td>
                    <td style="font-weight:bold;">{{ $grp['total_coef'] }}</td>
                    <td style="font-weight:bold;">{{ number_format($grp['total_note_coef'], 2) }}</td>
                    <td colspan="2" style="font-weight:bold; font-size:6.2pt; text-align:left;">
                        Moyenne {{ strtolower($grp['nom']) }} : {{ $grp['moyenne'] !== null ? number_format($grp['moyenne'], 2) . ' / 20' : '—' }}
                    </td>
                </tr>
            @endforeach

            {{-- Ligne Totaux Généraux --}}
            <tr class="grand-total-row">
                <td class="td-matiere" style="font-weight:900;">TOTAUX</td>
                @if($isTrimestre)
                    <td>—</td>
                    <td>—</td>
                @endif
                <td style="font-weight:900; font-size:7.5pt; color:{{ $mainColor }};">
                    {{ $rep['moyenne_eleve'] !== null ? number_format($rep['moyenne_eleve'], 2) : '—' }}
                </td>
                <td style="font-weight:900;">{{ $rep['total_coef'] }}</td>
                <td style="font-weight:900;">{{ number_format($rep['total_note_coef'], 2) }}</td>
                <td colspan="2" style="font-weight:900; font-size:7.2pt; text-align:left;">
                    Moyenne {{ $isTrimestre ? 'du ' . strtolower($trimLabel) . ' trimestre' : 'de la Séquence ' . $sequence }} :
                    <span style="font-size:8pt; color:{{ $rep['moyenne_eleve'] !== null && $rep['moyenne_eleve'] >= 10 ? '#059669' : '#dc2626' }};">
                        {{ $rep['moyenne_eleve'] !== null ? number_format($rep['moyenne_eleve'], 2) . ' / 20' : '—' }}
                    </span>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- GRILLE ÉVALUATIONS / BILAN --}}
    <table class="eval-summary-table">
        <thead>
            <tr>
                <th style="width: 14%;">Évaluations</th>
                @if($isTrimestre)
                    <th style="width: 10%;">EVAL {{ $seq1 }}</th>
                    <th style="width: 10%;">EVAL {{ $seq2 }}</th>
                    <th style="width: 12%;">Moyenne</th>
                @else
                    <th style="width: 14%;">Moy. Séquence</th>
                @endif
                <th style="width: 11%;">Moy Premier</th>
                <th style="width: 11%;">Moy Dernier</th>
                <th style="width: 12%;">Mention</th>
                <th style="width: 10%;">Rang</th>
                <th style="width: 10%;">Moy Gén</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="font-weight:900; text-transform:uppercase; font-size:6.8pt; background:#f8fafc;">Résultats</td>
                @if($isTrimestre)
                    <td>{{ isset($rep['eval1_moyenne']) && $rep['eval1_moyenne'] !== null ? number_format($rep['eval1_moyenne'], 2) : '—' }}</td>
                    <td>{{ isset($rep['eval2_moyenne']) && $rep['eval2_moyenne'] !== null ? number_format($rep['eval2_moyenne'], 2) : '—' }}</td>
                @endif
                <td style="color:{{ $mainColor }}; font-size:8.2pt;">
                    {{ $rep['moyenne_eleve'] !== null ? number_format($rep['moyenne_eleve'], 2) : '—' }}
                </td>
                <td>{{ $rep['moyenne_premier'] !== null ? number_format($rep['moyenne_premier'], 2) : '—' }}</td>
                <td>{{ $rep['moyenne_dernier'] !== null ? number_format($rep['moyenne_dernier'], 2) : '—' }}</td>
                <td style="color:{{ in_array($rep['mention'] ?? '', ['Médiocre', 'Insuffisant']) ? '#dc2626' : '#0f172a' }};">
                    {{ $rep['mention'] ?? '—' }}
                </td>
                <td style="font-size:8.2pt; color:{{ $mainColor }};">
                    {{ $rep['rang'] ? $rep['rang'] . ($rep['rang'] === 1 ? 'er' : 'e') : '—' }}
                </td>
                <td>{{ $rep['moyenne_classe'] !== null ? number_format($rep['moyenne_classe'], 2) : '—' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- CADRE CONSEIL DE CLASSE & DISCIPLINE --}}
    <table class="footer-panel">
        <tr>
            {{-- VOLET CONSEIL DE CLASSE & DISCIPLINE --}}
            <td class="panel-col-discipline">
                <div class="panel-title">CONSEIL DE CLASSE &amp; PÉDAGOGIE</div>
                <div style="margin-bottom: 2mm;">
                    <span style="font-size:6.8pt; font-weight:bold; text-transform:uppercase;">Tableau d'honneur :</span>
                    <span style="font-size:7.5pt; font-weight:900; padding:0.5mm 3mm; border:1px solid #0f172a; margin-left:2mm; {{ ($rep['tableau_honneur'] ?? 'NON') === 'OUI' ? 'background:#dcfce7; color:#166534;' : 'background:#fee2e2; color:#991b1b;' }}">
                        {{ $rep['tableau_honneur'] ?? 'NON' }}
                    </span>
                </div>

                <div class="panel-title" style="margin-top:2mm;">VOLET DISCIPLINAIRE</div>
                <table class="discipline-grid">
                    <tr>
                        <td style="font-weight:bold; width:35%;">ABSENCES</td>
                        <td style="width:35%;">Justifiées : <strong>{{ $rep['discipline']['absences_justifiees'] ?? 0 }} h</strong></td>
                        <td style="width:30%;">N. Just : <strong>{{ $rep['discipline']['absences'] ?? 0 }} h</strong></td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;">SANCTIONS</td>
                        <td>Avertissements : <strong>{{ $rep['discipline']['avertissements'] ?? 0 }}</strong></td>
                        <td>Blâmes : <strong>{{ $rep['discipline']['blames'] ?? 0 }}</strong></td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;">ASSIDUITÉ</td>
                        <td colspan="2">
                            Exclusions : <strong>{{ $rep['discipline']['exclusions'] ?? 0 }} j</strong>
                            &nbsp;|&nbsp;
                            Conduite : <strong>{{ $rep['discipline']['conduite'] ?? 'Bonne' }}</strong>
                        </td>
                    </tr>
                </table>
            </td>

            {{-- OBSERVATIONS ET SIGNATURES --}}
            <td class="panel-col-signatures">
                <div style="text-align:right; font-size:6.5pt; font-style:italic; margin-bottom:1.5mm;">
                    Fait à {{ $school->city ?? 'Ngaoundéré' }}, le {{ now()->format('d/m/Y') }}
                </div>
                <div class="panel-title">OBSERVATIONS &amp; SIGNATURES OFFICIELLES</div>

                <table class="signatures-table">
                    <tr>
                        <td>
                            <div style="font-weight:bold; text-transform:uppercase;">Signature Parents</div>
                            <div class="sig-space"></div>
                            <div style="border-top:1px dashed #94a3b8; font-size:5.5pt; color:#64748b; padding-top:0.5mm;">Vu et pris connaissance</div>
                        </td>
                        <td>
                            <div style="font-weight:bold; text-transform:uppercase;">Le P. Principal</div>
                            <div class="sig-space"></div>
                            <div style="border-top:1px dashed #94a3b8; font-size:5.5pt; color:#64748b; padding-top:0.5mm;">{{ $rep['prof_principal']['name'] ?? 'Signature' }}</div>
                        </td>
                        <td>
                            <div style="font-weight:bold; text-transform:uppercase;">{{ \App\Models\School::formatHeadTitle(is_array($school ?? null) ? ($school['head_title'] ?? null) : ($school->head_title ?? null)) }}</div>
                            <div class="sig-space"></div>
                            <div style="border-top:1px dashed #94a3b8; font-size:5.5pt; color:#64748b; padding-top:0.5mm;">Signature &amp; Cachet</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- LÉGENDE DU BARÈME OFFICIEL (APC) --}}
    <div class="bareme-footer">
        18 - 20 (Expert) &nbsp;|&nbsp; 15 - 17 (Acquis) &nbsp;|&nbsp; 11 - 14 (En cours d'acquisition) &nbsp;|&nbsp; 0 - 10 (Non acquis)
    </div>

</div>
@endforeach

</body>
</html>
