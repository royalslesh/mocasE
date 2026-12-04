@php
    $hdr = \App\Services\OfficialHeaderService::build($school ?? null, $academicYear ?? null);
    $logoMaxHeight = $logoMaxHeight ?? '17mm';
    $logoMaxWidth  = $logoMaxWidth ?? '24mm';
    $showFallbackBox = $showFallbackBox ?? true;
@endphp

@once
<style>
    .bsh-wrapper {
        width: 100%;
        margin-bottom: 1.6mm;
        border-bottom: 0.8px solid #334155;
        padding-bottom: 1.2mm;
    }
    .bsh-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .bsh-col-side {
        width: 40%;
        text-align: center;
        vertical-align: top;
        font-size: 5.2pt;
        line-height: 1.18;
        color: #0f172a;
        word-wrap: break-word;
        padding: 0 0.5mm;
    }
    .bsh-col-center {
        width: 20%;
        text-align: center;
        vertical-align: middle;
        padding: 0 1mm;
    }
    .bsh-rep-title {
        font-weight: 800;
        text-transform: uppercase;
        font-size: 5.8pt;
        letter-spacing: 0.15px;
    }
    .bsh-rep-sub {
        font-style: italic;
        font-size: 5pt;
        color: #334155;
    }
    .bsh-stars {
        font-size: 4.5pt;
        color: #475569;
        letter-spacing: 0.4px;
        margin: 0.2mm 0;
        line-height: 1;
    }
    .bsh-ministry {
        font-weight: 700;
        text-transform: uppercase;
    }
    .bsh-delegation {
        text-transform: uppercase;
    }
    .bsh-school-name {
        font-size: 6pt;
        font-weight: 900;
        color: #0f172a;
        text-transform: uppercase;
        margin-top: 0.3mm;
    }
    .bsh-meta {
        font-size: 5.1pt;
        color: #1e293b;
        margin-top: 0.25mm;
    }
    .bsh-meta-bold {
        font-size: 5.2pt;
        font-weight: 800;
        color: #0f172a;
        margin-top: 0.25mm;
    }
    .bsh-logo-fallback {
        font-size: 6pt;
        font-weight: 800;
        color: #64748b;
        border: 0.8px dashed #cbd5e1;
        padding: 2mm;
        border-radius: 3px;
        display: inline-block;
    }
</style>
@endonce

<div class="bsh-wrapper" style="width:100%; margin-bottom:1.6mm; border-bottom:0.8px solid #334155; padding-bottom:1.2mm;">
    <table class="bsh-table" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
            {{-- VOLET FRANÇAIS (GAUCHE) --}}
            <td class="bsh-col-side" style="width:40%; text-align:center; vertical-align:top; font-size:5.2pt; line-height:1.18; color:#0f172a; padding:0 0.5mm;">
                <div class="bsh-rep-title">RÉPUBLIQUE DU CAMEROUN</div>
                <div class="bsh-rep-sub">Paix – Travail – Patrie</div>
                <div class="bsh-stars">*********</div>
                <div class="bsh-ministry">MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES</div>
                @if(!empty($hdr['region_fr']))
                    <div class="bsh-stars">*********</div>
                    <div class="bsh-delegation">DÉLÉGATION RÉGIONALE DES ENSEIGNEMENTS SECONDAIRES<br>{{ $hdr['region_fr'] }}</div>
                @endif
                @if(!empty($hdr['dept_fr']))
                    <div class="bsh-stars">*********</div>
                    <div class="bsh-delegation">DÉLÉGATION DÉPARTEMENTALE {{ $hdr['dept_fr'] }}</div>
                @endif
                <div class="bsh-stars">*********</div>
                <div class="bsh-school-name">{{ $hdr['school_name_fr'] }}</div>
                <div class="bsh-stars">***********</div>
                @if(!empty($hdr['contacts']))
                    <div class="bsh-meta">Tél : {{ $hdr['contacts'] }}</div>
                @endif
                @if(!empty($hdr['code']))
                    <div class="bsh-meta">Matricule : {{ $hdr['code'] }}</div>
                @endif
                <div class="bsh-meta-bold">Année Scolaire {{ $hdr['academic_year'] }}</div>
            </td>

            {{-- LOGO & NOM ÉTABLISSEMENT (CENTRE) --}}
            <td class="bsh-col-center" style="width:20%; text-align:center; vertical-align:middle; padding:0 1mm;">
                @if(!empty($hdr['logo_src']))
                    <img src="{{ $hdr['logo_src'] }}" alt="Logo" style="max-height: {{ $logoMaxHeight }}; max-width: {{ $logoMaxWidth }}; display:block; margin:0 auto; object-fit:contain;" />
                @elseif($showFallbackBox)
                    <div class="bsh-logo-fallback">ARMOIRIES / LOGO</div>
                @endif
                <div style="font-size:5.6pt; font-weight:900; color:#0f172a; text-transform:uppercase; margin-top:0.6mm; line-height:1.15;">
                    {{ $hdr['school_name_fr'] }}
                </div>
            </td>

            {{-- VOLET ANGLAIS (DROITE) --}}
            <td class="bsh-col-side" style="width:40%; text-align:center; vertical-align:top; font-size:5.2pt; line-height:1.18; color:#0f172a; padding:0 0.5mm;">
                <div class="bsh-rep-title">REPUBLIC OF CAMEROON</div>
                <div class="bsh-rep-sub">Peace – Work – Fatherland</div>
                <div class="bsh-stars">*********</div>
                <div class="bsh-ministry">MINISTRY OF SECONDARY EDUCATION</div>
                @if(!empty($hdr['region_en']))
                    <div class="bsh-stars">*********</div>
                    <div class="bsh-delegation">REGIONAL DELEGATION OF SECONDARY EDUCATION OF<br>{{ $hdr['region_en'] }}</div>
                @endif
                @if(!empty($hdr['dept_en']))
                    <div class="bsh-stars">*********</div>
                    <div class="bsh-delegation">DIVISIONAL DELEGATION OF {{ $hdr['dept_en'] }}</div>
                @endif
                <div class="bsh-stars">*********</div>
                <div class="bsh-school-name">{{ $hdr['school_name_en'] }}</div>
                <div class="bsh-stars">***********</div>
                @if(!empty($hdr['contacts']))
                    <div class="bsh-meta">Tel: {{ $hdr['contacts'] }}</div>
                @endif
                @if(!empty($hdr['code']))
                    <div class="bsh-meta">Matricule : {{ $hdr['code'] }}</div>
                @endif
                <div class="bsh-meta-bold">School Year {{ $hdr['academic_year'] }}</div>
            </td>
        </tr>
    </table>
</div>
