<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $hdr = \App\Services\OfficialHeaderService::build($school ?? null);
        $academicYear = $hdr['academic_year'];
        $logoBase64 = $hdr['logo_src'];
        $headTitle = \App\Models\School::formatHeadTitle(is_object($school ?? null) ? ($school->head_title ?? null) : ($school['head_title'] ?? null));
    @endphp
    <title>Cartes d'Identité Scolaires — {{ $hdr['school_name_fr'] }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        @page {
            size: A4 portrait;
            margin: 7mm 6mm;
        }
        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .no-print-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 58px;
            background: #0f172a;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .btn-print {
            background: #10b981;
            color: #ffffff;
            border: none;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-pdf {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-close {
            background: rgba(255,255,255,0.12);
            color: #ffffff;
            border: none;
            padding: 9px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 11px;
            cursor: pointer;
        }

        /* ── PLANCHE A4 (2 COLONNES x 4 RANGÉES = 8 BADGES) ── */
        .sheet-page {
            width: 198mm;
            margin: 74px auto 24px auto;
            background: #ffffff;
            padding: 4mm;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            page-break-after: always;
        }
        .sheet-page:last-child {
            page-break-after: avoid;
        }
        .cards-grid-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3mm 3.5mm;
            table-layout: fixed;
        }
        .card-slot {
            width: 50%;
            vertical-align: top;
        }

        /* ── CARTE D'IDENTITÉ SCOLAIRE (CR80 ÉTENDUE : ~92mm x 60mm) ── */
        .id-card {
            width: 100%;
            height: 60mm;
            border: 0.8px dashed #94a3b8;
            border-radius: 4px;
            background: #ffffff;
            overflow: hidden;
            position: relative;
        }
        .flag-table {
            width: 100%;
            border-collapse: collapse;
            height: 2.5px;
        }
        .flag-table td {
            height: 2.5px;
            padding: 0;
        }
        .card-inner {
            padding: 1.8mm 2.5mm;
        }

        /* En-tête de la carte */
        .card-hdr-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 0.6px solid #cbd5e1;
            margin-bottom: 1.2mm;
        }
        .card-hdr-table td {
            vertical-align: middle;
            padding-bottom: 1mm;
        }
        .card-logo-cell {
            width: 11mm;
            text-align: center;
        }
        .card-logo-img {
            max-width: 10.5mm;
            max-height: 10.5mm;
            object-fit: contain;
        }
        .card-hdr-text {
            text-align: center;
            line-height: 1.15;
            padding: 0 1mm;
        }
        .rep-text {
            font-size: 4.8pt;
            font-weight: 800;
            color: #334155;
            text-transform: uppercase;
        }
        .min-text {
            font-size: 4.4pt;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
        }
        .school-title {
            font-size: 6pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            margin-top: 0.3mm;
        }
        .school-meta {
            font-size: 4.3pt;
            color: #475569;
            margin-top: 0.2mm;
        }

        /* Bandeau titre */
        .ribbon-table {
            width: 100%;
            border-collapse: collapse;
            background: #0f172a;
            color: #ffffff;
            margin-bottom: 1.5mm;
        }
        .ribbon-table td {
            padding: 0.9mm 2mm;
            font-size: 5.2pt;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }
        .ay-pill {
            background: #059669;
            color: #ffffff;
            padding: 0.4mm 1.5mm;
            font-size: 4.9pt;
            font-weight: 900;
        }

        /* Corps photo + infos */
        .body-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .photo-td {
            width: 19.5mm;
            vertical-align: top;
            padding-right: 2mm;
        }
        .photo-frame {
            width: 17.5mm;
            height: 22mm;
            border: 0.8px solid #94a3b8;
            background: #f8fafc;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }
        .photo-img {
            width: 17.5mm;
            height: 22mm;
            object-fit: cover;
            display: block;
        }
        .photo-ph {
            font-size: 5.5pt;
            font-weight: 800;
            color: #94a3b8;
            line-height: 22mm;
            text-transform: uppercase;
        }

        .details-td {
            vertical-align: top;
        }
        .student-name {
            font-size: 6.9pt;
            font-weight: 900;
            color: #0f172a;
            text-transform: uppercase;
            margin-bottom: 1mm;
            line-height: 1.15;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 0.35mm 0;
            font-size: 5.2pt;
            vertical-align: middle;
            line-height: 1.15;
        }
        .info-lbl {
            width: 15mm;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
        }
        .info-val {
            font-weight: 800;
            color: #0f172a;
        }
        .matricule-box {
            display: inline-block;
            background: #f1f5f9;
            border: 0.6px solid #cbd5e1;
            padding: 0.3mm 1.5mm;
            font-family: monospace;
            font-weight: 900;
            font-size: 6pt;
            letter-spacing: 0.5px;
            color: #0f172a;
        }

        /* Pied de carte */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            border-top: 0.6px solid #cbd5e1;
            margin-top: 1.3mm;
            padding-top: 0.8mm;
        }
        .footer-table td {
            padding-top: 1mm;
            vertical-align: bottom;
        }
        .sig-title {
            font-size: 4.8pt;
            font-weight: 800;
            color: #1e293b;
            text-transform: uppercase;
            text-align: right;
        }
        .sig-sub {
            font-size: 4pt;
            font-style: italic;
            color: #64748b;
            text-align: right;
            margin-top: 2.5mm;
        }

        @media print {
            .no-print, .no-print-bar { display: none !important; }
            body { background: #ffffff; margin: 0; padding: 0; }
            .sheet-page {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="no-print no-print-bar">
    <div style="display:flex;align-items:center;gap:12px;">
        <span style="font-size:13px;font-weight:900;letter-spacing:1px;text-transform:uppercase;">
            Cartes d'Identité Scolaires
        </span>
        <span style="background:rgba(255,255,255,0.15);padding:3px 10px;border-radius:20px;font-size:11px;font-weight:800;">
            {{ $students->count() }} élève(s)
        </span>
        <span style="font-size:11px;opacity:0.75;">— {{ $hdr['school_name_fr'] }}</span>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" class="btn-pdf">
            Télécharger PDF
        </a>
        <button onclick="window.print()" class="btn-print">
            Imprimer (A4)
        </button>
        <button onclick="window.close()" class="btn-close">
            Fermer
        </button>
    </div>
</div>

@php
    $chunks = $students->values()->chunk(8);
@endphp

@forelse($chunks as $chunk)
<div class="sheet-page">
    <table class="cards-grid-table">
        @foreach($chunk->chunk(2) as $pair)
        <tr>
            @foreach($pair as $student)
            @php
                $studentPhotoSrc = \App\Services\OfficialHeaderService::resolveImageSrc($student->photo_path ?? null);
                $dob = '—';
                if (!empty($student->date_naissance)) {
                    try {
                        $dob = \Carbon\Carbon::parse($student->date_naissance)->format('d/m/Y');
                    } catch (\Throwable $e) {
                        $dob = (string) $student->date_naissance;
                    }
                }
                $lieu = trim((string) ($student->lieu_naissance ?? ''));
                $dobFull = $lieu !== '' ? "{$dob} à {$lieu}" : $dob;

                $classeObj = is_object($student->classe ?? null) ? $student->classe : null;
                $classeNom = $classeObj?->nom ?? (is_string($student->classe ?? null) ? $student->classe : '—');
                $classeSection = $classeObj?->section ? ' (' . strtoupper($classeObj->section) . ')' : '';
                $isEn = \App\Services\DocumentLangService::isEnglish($student->section ?? null, $classeObj, $student, $school ?? null);
                $sexeLabel = $isEn ? (($student->sexe ?? 'M') === 'F' ? 'Female' : 'Male') : (($student->sexe ?? 'M') === 'F' ? 'Féminin' : 'Masculin');
                $contactVal = $student->parent_phone ?: ($student->adresse ?: ($hdr['contacts'] ?: '—'));
                $matriculeVal = $student->MATRICULE ?? 'N/A';

                // Génération déterministe des barres du code-barres à partir du matricule
                $hash = md5((string) $matriculeVal);
                $bars = [];
                $x = 0;
                for ($b = 0; $b < 28 && $x < 98; $b++) {
                    $nib = hexdec($hash[$b % 32]);
                    $w = ($nib % 3) + 1;
                    $gap = (($nib >> 2) % 2) + 1;
                    $bars[] = ['x' => $x, 'w' => $w];
                    $x += $w + $gap;
                }
            @endphp
            <td class="card-slot">
                <div class="id-card">
                    {{-- Liseré tricolore camerounais --}}
                    <table class="flag-table">
                        <tr>
                            <td style="width:33.33%;background:#16a34a;"></td>
                            <td style="width:33.33%;background:#dc2626;"></td>
                            <td style="width:33.34%;background:#eab308;"></td>
                        </tr>
                    </table>

                    <div class="card-inner">
                        {{-- En-tête officiel de la carte --}}
                        <table class="card-hdr-table">
                            <tr>
                                <td class="card-logo-cell">
                                    @if($logoBase64)
                                        <img src="{{ $logoBase64 }}" class="card-logo-img" alt="Logo">
                                    @else
                                        <div style="font-size:6pt;font-weight:900;color:#059669;border:0.6px solid #cbd5e1;padding:1.5mm;border-radius:3px;">LOGO</div>
                                    @endif
                                </td>
                                <td class="card-hdr-text">
                                    <div class="rep-text">RÉPUBLIQUE DU CAMEROUN • MINESEC</div>
                                    <div class="min-text">
                                        @if(!empty($hdr['region_fr']))DÉL. RÉG. {{ $hdr['region_fr'] }}@endif
                                        @if(!empty($hdr['dept_fr'])) • DÉL. DÉP. {{ $hdr['dept_fr'] }}@endif
                                    </div>
                                    <div class="school-title">{{ $hdr['school_name_fr'] }}</div>
                                    @if(!empty($hdr['code']) || !empty($hdr['contacts']))
                                        <div class="school-meta">
                                            @if(!empty($hdr['code']))Mat : {{ $hdr['code'] }}@endif
                                            @if(!empty($hdr['code']) && !empty($hdr['contacts'])) • @endif
                                            @if(!empty($hdr['contacts']))Tél : {{ $hdr['contacts'] }}@endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </table>

                        {{-- Bandeau titre + Année scolaire --}}
                        <table class="ribbon-table">
                            <tr>
                                <td>{{ $isEn ? 'STUDENT IDENTITY CARD' : "CARTE D'IDENTITÉ SCOLAIRE" }}</td>
                                <td style="text-align:right;"><span class="ay-pill">{{ $academicYear }}</span></td>
                            </tr>
                        </table>

                        {{-- Photo & Identité --}}
                        <table class="body-table">
                            <tr>
                                <td class="photo-td">
                                    <div class="photo-frame">
                                        @if($studentPhotoSrc)
                                            <img src="{{ $studentPhotoSrc }}" class="photo-img" alt="Photo">
                                        @else
                                            <div class="photo-ph">PHOTO</div>
                                        @endif
                                    </div>
                                </td>
                                <td class="details-td">
                                    <div class="student-name">{{ mb_strtoupper((string) $student->nom, 'UTF-8') }} {{ $student->prenom }}</div>
                                    <table class="info-table">
                                        <tr>
                                            <td class="info-lbl">Matricule</td>
                                            <td><span class="matricule-box">{{ $matriculeVal }}</span></td>
                                        </tr>
                                        <tr>
                                            <td class="info-lbl">{{ $isEn ? 'Class' : 'Classe' }}</td>
                                            <td class="info-val" style="color:#059669;">{{ $classeNom }}{{ $classeSection }}</td>
                                        </tr>
                                        <tr>
                                            <td class="info-lbl">{{ $isEn ? 'Born on' : 'Né(e) le' }}</td>
                                            <td class="info-val">{{ $dobFull }}</td>
                                        </tr>
                                        <tr>
                                            <td class="info-lbl">Sexe</td>
                                            <td class="info-val">{{ $sexeLabel }}</td>
                                        </tr>
                                        <tr>
                                            <td class="info-lbl">Contact</td>
                                            <td class="info-val" style="color:#475569;">{{ $contactVal }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        {{-- Code-barres unique & Signature unique du Principal --}}
                        <table class="footer-table">
                            <tr>
                                <td style="width:45%;">
                                    <svg width="28mm" height="5.5mm" viewBox="0 0 100 18" xmlns="http://www.w3.org/2000/svg">
                                        @foreach($bars as $bar)
                                            <rect x="{{ $bar['x'] }}" y="0" width="{{ $bar['w'] }}" height="18" fill="#0f172a"/>
                                        @endforeach
                                    </svg>
                                </td>
                                <td style="width:55%;">
                                    <div class="sig-title">{{ $headTitle }}</div>
                                    <div class="sig-sub">{{ $isEn ? 'Official Signature &amp; Stamp' : 'Signature &amp; Cachet Officiel' }}</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </td>
            @endforeach
            @if($pair->count() === 1)
                <td class="card-slot"></td>
            @endif
        </tr>
        @endforeach
    </table>
</div>
@empty
<div style="text-align:center;padding:100px 20px;font-family:sans-serif;">
    <h2 style="font-size:20px;color:#64748b;">Aucun élève trouvé pour générer les cartes d'identité.</h2>
</div>
@endforelse

</body>
</html>
