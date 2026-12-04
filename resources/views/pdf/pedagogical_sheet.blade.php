<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
@php
    $hdr = \App\Services\OfficialHeaderService::build($school ?? null, null, $cycle ?? null);
    $headTitle = \App\Models\School::formatHeadTitle(is_object($school ?? null) ? ($school->head_title ?? null) : null);
@endphp
<title>{{ $sheet->title }}</title>
<style>
    @page { size: A4 portrait; margin: 10mm; }
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DejaVu Sans', Arial, sans-serif; }
    body { color: #0f172a; background: #fff; font-size: 10pt; line-height: 1.45; }
    .no-print { background: #0f172a; color: #fff; padding: 10px 18px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
    .print-btn { background: #10b981; color: #fff; border: none; padding: 7px 14px; border-radius: 6px; font-weight: bold; cursor: pointer; }
    .meta-bar { border: 1.2px solid #cbd5e1; background: #f8fafc; padding: 3mm 4mm; margin: 3mm 0; font-size: 8.5pt; }
    .title-box { text-align: center; border-top: 2px solid #0f172a; border-bottom: 2px solid #0f172a; padding: 3mm; margin: 3mm 0; background: #f1f5f9; }
    .title-box h1 { font-size: 14pt; text-transform: uppercase; letter-spacing: 0.6px; }
    .section-box { border: 1px solid #cbd5e1; border-radius: 4px; padding: 4mm; margin-bottom: 3.5mm; }
    .section-label { font-size: 8pt; font-weight: 900; text-transform: uppercase; color: #047857; margin-bottom: 1.5mm; letter-spacing: 0.5px; }
    .svg-frame { text-align: center; padding: 4mm; border: 1.5px dashed #64748b; margin: 3mm 0; background: #fff; }
    .content-pre { white-space: pre-wrap; font-size: 10.5pt; line-height: 1.6; }
    .method-box { border-left: 3px solid #d97706; background: #fffbeb; padding: 3mm 4mm; font-size: 8.8pt; color: #78350f; }
    .footer-sig { margin-top: 8mm; width: 100%; border-collapse: collapse; font-size: 8.5pt; }
    @media print { .no-print { display: none !important; } }
</style>
</head>
<body>

<div class="no-print">
    <strong>Fiche Pédagogique — {{ $sheet->title }}</strong>
    <button onclick="window.print()" class="print-btn">Imprimer / PDF</button>
</div>

@include('partials.bilingual-school-header', [
    'school' => $school ?? null,
    'cycle'  => $cycle ?? null,
])

<div class="title-box">
    <h1>{{ $sheet->title }}</h1>
    <div style="font-size:8.5pt; color:#475569; margin-top:1mm;">
        Type : <strong>{{ strtoupper(str_replace('_', ' ', $sheet->type)) }}</strong>
        &nbsp;|&nbsp; Catégorie : <strong>{{ strtoupper($sheet->category) }}</strong>
        @if($sheet->classe) &nbsp;|&nbsp; Classe : <strong>{{ $sheet->classe->nom }}</strong> @endif
        @if($sheet->matiere) &nbsp;|&nbsp; Matière : <strong>{{ $sheet->matiere->nom }}</strong> @endif
    </div>
</div>

<table class="meta-bar" style="width:100%; border-collapse:collapse;">
    <tr>
        <td style="width:60%;">Nom &amp; Prénom de l'élève : .........................................................</td>
        <td style="width:40%; text-align:right;">Date : ....... / ....... / {{ date('Y') }}</td>
    </tr>
</table>

@if($sheet->instructions)
<div class="section-box">
    <div class="section-label">Consignes pour l'élève</div>
    <div class="content-pre">{{ $sheet->instructions }}</div>
</div>
@endif

@if($sheet->svg_illustration)
<div class="svg-frame">
    {!! $sheet->svg_illustration !!}
</div>
@endif

@if($sheet->content)
<div class="section-box">
    <div class="section-label">Support d'activité / Texte / Exercice</div>
    <div class="content-pre">{{ $sheet->content }}</div>
</div>
@endif

@if($sheet->pedagogical_method)
<div class="method-box">
    <strong>Méthode pédagogique (Enseignant / Direction) :</strong><br>
    {{ $sheet->pedagogical_method }}
</div>
@endif

<table class="footer-sig">
    <tr>
        <td style="width:50%; text-align:left;">
            Préparé par : <strong>{{ $sheet->teacher?->name ?? 'La Maîtresse / Le Maître' }}</strong>
        </td>
        <td style="width:50%; text-align:right;">
            Visa : <strong>{{ $headTitle }}</strong>
        </td>
    </tr>
</table>

</body>
</html>
