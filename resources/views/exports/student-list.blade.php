<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste Définitive des Élèves — {{ $school->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; font-size: 10px; color: #111; }

        .header { text-align: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 3px solid #111; }
        .header h1 { font-size: 18px; font-weight: 900; text-transform: uppercase; letter-spacing: 2px; }
        .header h2 { font-size: 13px; font-weight: 700; text-transform: uppercase; margin-top: 4px; color: #444; }
        .header .meta { font-size: 10px; color: #888; margin-top: 6px; }

        .classe-block { margin-bottom: 32px; page-break-inside: avoid; }
        .classe-title {
            font-size: 12px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px;
            padding: 7px 12px; background: #111; color: #fff; margin-bottom: 0;
            border-radius: 4px 4px 0 0; display: flex; justify-content: space-between; align-items: center;
        }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead tr { background: #f1f5f9; }
        th {
            padding: 6px 6px; font-size: 8px; font-weight: 900; text-transform: uppercase;
            letter-spacing: 0.6px; color: #334155; border: 1px solid #cbd5e1; text-align: left;
        }
        td { padding: 5px 6px; border: 1px solid #e2e8f0; vertical-align: middle; font-size: 9px; word-wrap: break-word; }
        tr:nth-child(even) td { background: #f8fafc; }

        .num { color: #64748b; font-weight: 900; font-size: 9px; text-align: center; }
        .name { font-weight: 700; text-transform: uppercase; color: #0f172a; }
        .matricule { font-size: 8px; color: #475569; font-weight: 700; letter-spacing: 0.4px; text-align: center; }
        .dob { font-size: 8.5px; color: #334155; text-align: center; }
        .lob { font-size: 8.5px; color: #334155; text-transform: uppercase; }
        .sex { text-align: center; font-weight: 700; }
        .emargement { border-bottom: 1px dotted #bbb !important; }

        .footer { margin-top: 20px; display: flex; justify-content: space-between; font-size: 9px; color: #888; border-top: 1px solid #eee; padding-top: 10px; }
        .signature-zone { margin-top: 50px; display: flex; justify-content: flex-end; }
        .signature-box { text-align: center; }
        .signature-box p { font-size: 9px; font-weight: 900; text-transform: uppercase; color: #333; margin-top: 4px; }
        .signature-line { border-top: 1px solid #888; width: 180px; margin: 36px auto 6px; }

        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<!-- Bouton impression (caché à l'impression) -->
<div class="no-print" style="position:fixed;top:16px;right:16px;z-index:999;display:flex;gap:8px;">
    <button onclick="window.print()" style="padding:10px 20px;background:#111;color:#fff;border:none;border-radius:8px;font-weight:900;font-size:11px;cursor:pointer;text-transform:uppercase;letter-spacing:1px;">
        Imprimer / Enregistrer PDF
    </button>
    <button onclick="window.close()" style="padding:10px 20px;background:#f5f5f5;color:#111;border:none;border-radius:8px;font-weight:900;font-size:11px;cursor:pointer;text-transform:uppercase;letter-spacing:1px;">
        Fermer
    </button>
</div>

@php
    $filterLabel = match($filtre) {
        'redoublants' => 'ÉLÈVES REDOUBLANTS UNIQUEMENT',
        'nouveaux'    => 'NOUVEAUX INSCRITS UNIQUEMENT',
        default       => 'TOUS LES ÉLÈVES INSCRITS',
    };
    $docSubtitle = "LISTE DÉFINITIVE OFFICIELLE — " . $filterLabel . " — GÉNÉRÉ LE " . now()->format('d/m/Y à H:i');
@endphp

@include('partials.official-header', [
    'school'           => $school,
    'documentTitle'    => "LISTE DÉFINITIVE DES ÉLÈVES",
    'documentSubtitle' => $docSubtitle,
    'themeColor'       => '#0f172a',
])

@foreach($classes as $classe)
@if($classe->eleves->count() > 0)
<div class="classe-block">
    <div class="classe-title">
        <span>{{ $classe->nom }} @if($classe->section)({{ strtoupper($classe->section) }})@endif</span>
        <span style="font-size:10px;opacity:0.8;">{{ $classe->eleves->count() }} élève(s)</span>
    </div>
    <table>
        <thead>
            <tr>
                <th style="width:5%; text-align:center;">N°</th>
                <th style="width:31%;">Nom &amp; Prénom</th>
                <th style="width:7%; text-align:center;">Sexe</th>
                <th style="width:18%; text-align:center;">Matricule</th>
                <th style="width:13%; text-align:center;">Date Naiss.</th>
                <th style="width:16%;">Lieu de Naissance</th>
                <th style="width:10%; text-align:center;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($classe->eleves->sortBy('nom') as $i => $eleve)
            <tr>
                <td class="num">{{ $loop->iteration }}</td>
                <td class="name">{{ strtoupper($eleve->nom) }} {{ $eleve->prenom }}</td>
                <td class="sex">{{ $eleve->sexe ?? '—' }}</td>
                <td class="matricule">{{ $eleve->MATRICULE ?? '—' }}</td>
                <td class="dob">{{ $eleve->date_naissance ? \Carbon\Carbon::parse($eleve->date_naissance)->format('d/m/Y') : '—' }}</td>
                <td class="lob">{{ $eleve->lieu_naissance ?? '—' }}</td>
                <td style="text-align:center;">
                    @if($eleve->redoublant)
                        <span style="color:#b91c1c;font-weight:700;font-size:7pt;">Redoublant</span>
                    @else
                        <span style="color:#15803d;font-weight:700;font-size:7pt;">Nouveau</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endforeach

<div class="signature-zone">
    <div class="signature-box">
        <div class="signature-line"></div>
        <p>{{ \App\Models\School::formatHeadTitle(is_array($school ?? null) ? ($school['head_title'] ?? null) : ($school->head_title ?? null)) }}</p>
    </div>
</div>

<div class="footer">
    <span>{{ $school->name }} — Document officiel</span>
    <span>{{ now()->format('d/m/Y') }}</span>
</div>

</body>
</html>
