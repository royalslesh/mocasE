@php
    $hdr = \App\Services\OfficialHeaderService::build($school ?? null, $academicYear ?? null);
    $headerTheme = $themeColor ?? '#059669';
@endphp

<div class="minesec-header-wrapper">
    <table class="minesec-header-table">
        <tr>
            {{-- Colonne GAUCHE : Français --}}
            <td class="minesec-col minesec-col-left">
                <div class="m-republic">RÉPUBLIQUE DU CAMEROUN</div>
                <div class="m-motto">Paix – Travail – Patrie</div>
                <div class="m-divider">*********</div>
                <div class="m-ministry">MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES</div>
                @if(!empty($hdr['region_fr']))
                    <div class="m-divider">*********</div>
                    <div class="m-delegation">DÉLÉGATION RÉGIONALE DES ENSEIGNEMENTS SECONDAIRES {{ $hdr['region_fr'] }}</div>
                @endif
                @if(!empty($hdr['dept_fr']))
                    <div class="m-divider">*********</div>
                    <div class="m-delegation">DÉLÉGATION DÉPARTEMENTALE {{ $hdr['dept_fr'] }}</div>
                @endif
                <div class="m-divider">*********</div>
                <div class="m-school">{{ $hdr['school_name_fr'] }}</div>
                <div class="m-divider">***********</div>
                @if(!empty($hdr['contacts']))
                    <div class="m-contacts">Tél : {{ $hdr['contacts'] }}</div>
                @endif
                @if(!empty($hdr['code']))
                    <div class="m-contacts">Matricule : {{ $hdr['code'] }}</div>
                @endif
                <div class="m-contacts" style="font-weight:700;color:#111827;">Année Scolaire {{ $hdr['academic_year'] }}</div>
            </td>

            {{-- Colonne CENTRALE : Armoiries / Logo --}}
            <td class="minesec-col minesec-col-center">
                <div class="m-logo-box">
                    @if(!empty($hdr['logo_src']))
                        <img src="{{ $hdr['logo_src'] }}" class="m-logo-img" alt="Logo de l'établissement">
                    @else
                        {{-- Armoiries / Sceau Républicain Vectoriel Officiel --}}
                        <div class="m-national-seal">
                            <svg viewBox="0 0 100 100" class="m-seal-svg" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="50" cy="50" r="46" fill="#f8fafc" stroke="{{ $headerTheme }}" stroke-width="3"/>
                                <circle cx="50" cy="50" r="41" fill="none" stroke="{{ $headerTheme }}" stroke-width="1" stroke-dasharray="2,2"/>
                                <path d="M 32 30 L 50 24 L 68 30 L 68 55 C 68 68 50 78 50 78 C 50 78 32 68 32 55 Z" fill="#ffffff" stroke="{{ $headerTheme }}" stroke-width="1.5"/>
                                <path d="M 33 31 L 44 27 L 44 71 C 38 66 33 59 33 54 Z" fill="#15803d"/>
                                <path d="M 44 27 L 56 27 L 56 75 C 50 77 50 77 44 75 Z" fill="#b91c1c"/>
                                <path d="M 56 27 L 67 31 L 67 54 C 67 59 62 66 56 71 Z" fill="#eab308"/>
                                <polygon points="50,42 52.5,49 60,49 54,53.5 56.5,60.5 50,56 43.5,60.5 46,53.5 40,49 47.5,49" fill="#fef08a" stroke="#ca8a04" stroke-width="0.5"/>
                                <line x1="50" y1="32" x2="50" y2="40" stroke="#ffffff" stroke-width="1.5"/>
                                <line x1="43" y1="36" x2="57" y2="36" stroke="#ffffff" stroke-width="1.5"/>
                            </svg>
                        </div>
                    @endif
                </div>
                <div class="m-school" style="border-top:none; margin-top:2px; font-size:6.5pt;">{{ $hdr['school_name_fr'] }}</div>
            </td>

            {{-- Colonne DROITE : Anglais --}}
            <td class="minesec-col minesec-col-right">
                <div class="m-republic">REPUBLIC OF CAMEROON</div>
                <div class="m-motto">Peace – Work – Fatherland</div>
                <div class="m-divider">*********</div>
                <div class="m-ministry">MINISTRY OF SECONDARY EDUCATION</div>
                @if(!empty($hdr['region_en']))
                    <div class="m-divider">*********</div>
                    <div class="m-delegation">REGIONAL DELEGATION OF SECONDARY EDUCATION OF {{ $hdr['region_en'] }}</div>
                @endif
                @if(!empty($hdr['dept_en']))
                    <div class="m-divider">*********</div>
                    <div class="m-delegation">DIVISIONAL DELEGATION OF {{ $hdr['dept_en'] }}</div>
                @endif
                <div class="m-divider">*********</div>
                <div class="m-school">{{ $hdr['school_name_en'] }}</div>
                <div class="m-divider">***********</div>
                @if(!empty($hdr['contacts']))
                    <div class="m-contacts">Tel: {{ $hdr['contacts'] }}</div>
                @endif
                @if(!empty($hdr['code']))
                    <div class="m-contacts">Matricule : {{ $hdr['code'] }}</div>
                @endif
                <div class="m-contacts" style="font-weight:700;color:#111827;">School Year {{ $hdr['academic_year'] }}</div>
            </td>
        </tr>
    </table>

    {{-- Bandeau Titre Officiel du Document --}}
    @if(isset($documentTitle))
        <div class="minesec-banner" style="background: {{ $headerTheme }};">
            <div class="minesec-title">{{ $documentTitle }}</div>
            @if(isset($documentSubtitle))
                <div class="minesec-subtitle">{{ $documentSubtitle }}</div>
            @endif
        </div>
    @endif
</div>

<style>
    .minesec-header-wrapper {
        width: 100%;
        margin-bottom: 12px;
        font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
    }
    .minesec-header-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .minesec-col {
        vertical-align: top;
        text-align: center;
        padding: 0 4px;
    }
    .minesec-col-left {
        width: 38%;
    }
    .minesec-col-center {
        width: 24%;
        vertical-align: middle;
    }
    .minesec-col-right {
        width: 38%;
    }

    .m-republic {
        font-size: 8.5pt;
        font-weight: 900;
        letter-spacing: 0.5px;
        color: #111827;
        text-transform: uppercase;
        line-height: 1.2;
    }
    .m-motto {
        font-size: 7pt;
        font-style: italic;
        font-weight: 600;
        color: #4b5563;
        margin-top: 1px;
    }
    .m-divider {
        font-size: 5pt;
        letter-spacing: 2px;
        color: #9ca3af;
        margin: 2px 0;
    }
    .m-ministry {
        font-size: 7pt;
        font-weight: 800;
        color: #1f2937;
        text-transform: uppercase;
        line-height: 1.2;
    }
    .m-delegation {
        font-size: 6.5pt;
        font-weight: 700;
        color: #374151;
        text-transform: uppercase;
        line-height: 1.2;
        margin-top: 1px;
    }
    .m-school {
        font-size: 7.5pt;
        font-weight: 900;
        color: #111827;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-top: 3px;
        border-top: 0.5px solid #d1d5db;
        padding-top: 2px;
    }
    .m-contacts {
        font-size: 6pt;
        font-weight: 500;
        color: #6b7280;
        margin-top: 1px;
    }

    .m-logo-box {
        text-align: center;
        margin-bottom: 4px;
    }
    .m-logo-img {
        max-height: 58px;
        max-width: 95px;
        object-fit: contain;
        display: inline-block;
    }
    .m-national-seal {
        display: inline-block;
        width: 52px;
        height: 52px;
    }
    .m-seal-svg {
        width: 100%;
        height: 100%;
    }

    .m-academic-box {
        display: inline-block;
        border: 1.5px solid #10b981;
        border-radius: 4px;
        padding: 2px 6px;
        background: #ffffff;
        margin-top: 2px;
    }
    .m-academic-label {
        font-size: 5.5pt;
        font-weight: 800;
        color: #4b5563;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    .m-academic-val {
        font-size: 8pt;
        font-weight: 900;
        letter-spacing: 1px;
    }

    .minesec-banner {
        width: 100%;
        margin-top: 8px;
        padding: 5px 10px;
        text-align: center;
        border-radius: 3px;
        color: #ffffff;
    }
    .minesec-title {
        font-size: 10pt;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        line-height: 1.2;
    }
    .minesec-subtitle {
        font-size: 7pt;
        font-weight: 600;
        letter-spacing: 0.5px;
        opacity: 0.95;
        margin-top: 2px;
        text-transform: uppercase;
    }
</style>
