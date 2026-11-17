<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $isCorrige ? 'CORRIGÉ' : 'ÉPREUVE' }} — {{ $epreuve->matiere->nom ?? 'Matière' }} — {{ $epreuve->classe->nom ?? 'Classe' }}</title>
    <style>
        @page {
            margin: 8mm 10mm 10mm 10mm;
            size: A4 portrait;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
        }
        body {
            font-size: 8.5pt;
            color: #0f172a;
            line-height: 1.35;
            background: #ffffff;
        }

        /* Filigrane discret */
        .watermark {
            position: fixed;
            top: 35%;
            left: 15%;
            width: 70%;
            text-align: center;
            opacity: 0.04;
            z-index: -1000;
        }

        /* En-tête officiel */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2mm;
            border-bottom: 1px solid #1e293b;
            padding-bottom: 2mm;
        }
        .hdr-col {
            vertical-align: top;
            text-align: center;
            font-size: 6pt;
            line-height: 1.25;
        }
        .rep-title {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 6.8pt;
        }
        .school-name {
            font-size: 8.5pt;
            font-weight: 900;
            text-transform: uppercase;
            color: #0f172a;
            margin: 1mm 0;
        }

        /* Cartouche de l'épreuve */
        .cartouche-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.2px solid #0f172a;
            margin-bottom: 3.5mm;
            background-color: #f8fafc;
        }
        .cartouche-table td {
            padding: 1.8mm 2.5mm;
            border: 0.6px solid #cbd5e1;
            font-size: 8pt;
        }

        /* Bannière Corrigé */
        .corrige-banner {
            background-color: #059669;
            color: #ffffff;
            font-weight: 900;
            text-align: center;
            font-size: 8.5pt;
            padding: 1.5mm;
            margin-bottom: 3mm;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        /* Parties */
        .partie-header {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5pt;
            font-weight: 800;
            padding: 1.5mm 3mm;
            margin-top: 3mm;
            margin-bottom: 2mm;
            text-transform: uppercase;
        }
        .partie-pts {
            float: right;
            font-weight: 900;
        }

        /* Boîte texte / Contexte */
        .context-box {
            border-left: 3px solid #0f172a;
            background-color: #f8fafc;
            padding: 2.5mm 3.5mm;
            margin: 2mm 0 3mm 0;
            font-size: 8pt;
            font-style: italic;
            line-height: 1.35;
        }
        .context-title {
            font-weight: 800;
            font-style: normal;
            text-transform: uppercase;
            font-size: 7.5pt;
            margin-bottom: 1mm;
            color: #1e293b;
        }

        /* Tableaux dans l'épreuve */
        .exam-table {
            width: 100%;
            border-collapse: collapse;
            margin: 2mm 0 3mm 0;
        }
        .exam-table th, .exam-table td {
            border: 0.8px solid #334155;
            padding: 1.8mm 2.5mm;
            font-size: 7.8pt;
            text-align: left;
        }
        .exam-table th {
            background-color: #e2e8f0;
            font-weight: 800;
        }

        /* Questions */
        .question-row {
            margin-bottom: 2.2mm;
            page-break-inside: avoid;
        }
        .q-num {
            font-weight: 800;
            display: inline-block;
            width: 6mm;
        }
        .q-text {
            display: inline;
        }
        .q-pts {
            float: right;
            font-weight: 800;
            font-size: 7.8pt;
            color: #334155;
        }

        /* Lignes de réponse (espaces de pointillés) */
        .answer-lines {
            margin: 1.5mm 0 2mm 6mm;
        }
        .dotted-line {
            border-bottom: 0.8px dotted #94a3b8;
            height: 5.5mm;
            width: 100%;
        }

        /* Cadre Corrigé */
        .corrige-box {
            background-color: #ecfdf5;
            border: 1px solid #10b981;
            padding: 2mm 3mm;
            margin: 1.5mm 0 2.5mm 6mm;
            border-radius: 2px;
            font-size: 8pt;
        }
        .corrige-label {
            font-weight: 900;
            color: #047857;
            font-size: 7.5pt;
            text-transform: uppercase;
            margin-bottom: 0.8mm;
        }

        /* Pied de page */
        .footer-note {
            margin-top: 5mm;
            padding-top: 2mm;
            border-top: 0.6px dashed #94a3b8;
            text-align: center;
            font-size: 7pt;
            color: #64748b;
        }
    </style>
</head>
<body>

    {{-- Filigrane du logo ou du nom de l'école --}}
    <div class="watermark">
        <h1 style="font-size: 55pt; color: #94a3b8;">{{ $school->name ?? 'MOCAS' }}</h1>
    </div>

    {{-- Bannière spéciale Corrigé --}}
    @if($isCorrige)
        <div class="corrige-banner">
            ★ GUIDE DU CORRECTEUR & CORRIGÉ-TYPE OFFICIEL (CONFIDENTIEL) ★
        </div>
    @endif

    {{-- ── EN-TÊTE OFFICIEL BILINGUE ── --}}
    <table class="header-table">
        <tr>
            <td class="hdr-col" style="width: 40%;">
                <div class="rep-title">RÉPUBLIQUE DU CAMEROUN</div>
                <div style="font-style: italic;">Paix – Travail – Patrie</div>
                <div>MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES</div>
                <div>DÉLÉGATION RÉGIONALE DU {{ strtoupper($school->region ?? 'LITTORAL') }}</div>
                <div class="school-name">{{ $school->name ?? 'ÉTABLISSEMENT SCOLAIRE' }}</div>
            </td>
            <td class="hdr-col" style="width: 20%; vertical-align: middle;">
                @if(!empty($school->logo_path))
                    <img src="{{ public_path('storage/' . $school->logo_path) }}" style="max-height: 16mm; max-width: 22mm;" alt="Logo">
                @else
                    <div style="font-size: 16pt; font-weight: 900; color: #0f172a;">MOCAS</div>
                @endif
                <div style="font-size: 6pt; margin-top: 1mm; font-weight: bold;">
                    Année : {{ $school->academic_year ?? '2025/2026' }}
                </div>
            </td>
            <td class="hdr-col" style="width: 40%;">
                <div class="rep-title">REPUBLIC OF CAMEROON</div>
                <div style="font-style: italic;">Peace – Work – Fatherland</div>
                <div>MINISTRY OF SECONDARY EDUCATION</div>
                <div>REGIONAL DELEGATION FOR THE {{ strtoupper($school->region ?? 'LITTORAL') }}</div>
                <div class="school-name">{{ $school->name ?? 'SCHOOL' }}</div>
            </td>
        </tr>
    </table>

    {{-- ── CARTOUCHE DE L'ÉPREUVE ── --}}
    <table class="cartouche-table">
        <tr>
            <td style="width: 50%;">
                <strong>ÉVALUATION :</strong> Séquence N° {{ $epreuve->sequence }} (Trimestre {{ $epreuve->trimestre }})
            </td>
            <td style="width: 25%;">
                <strong>CLASSE :</strong> {{ $epreuve->classe->nom ?? '—' }}
            </td>
            <td style="width: 25%;">
                <strong>COEF :</strong> {{ $epreuve->coefficient }}
            </td>
        </tr>
        <tr>
            <td>
                <strong>ÉPREUVE :</strong> <span style="font-size: 9pt; font-weight: 900; text-transform: uppercase;">{{ $epreuve->matiere->nom ?? '—' }}</span>
            </td>
            <td>
                <strong>DURÉE :</strong> {{ $epreuve->duree }}
            </td>
            <td>
                <strong>TOTAL :</strong> / 20 pts
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <strong>Enseignant :</strong> {{ $epreuve->teacher->name ?? '—' }}
            </td>
            <td>
                <strong>Note :</strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; / 20
            </td>
        </tr>
        @if(!$isCorrige && $epreuve->has_answer_spaces)
            <tr>
                <td colspan="3" style="background-color: #ffffff; padding: 2mm 3mm;">
                    <strong>Nom & Prénom de l'élève :</strong> ........................................................................................................ 
                    <strong>N° :</strong> .........
                </td>
            </tr>
        @endif
    </table>

    {{-- Consignes générales --}}
    @if(!empty($epreuve->consignes_generales))
        <div style="font-size: 7.2pt; font-style: italic; margin-bottom: 3mm; color: #475569;">
            <strong>Consignes :</strong> {{ $epreuve->consignes_generales }}
        </div>
    @endif

    {{-- ── CONTENU DE L'ÉPREUVE PAR PARTIES ── --}}
    @foreach($epreuve->parties as $partie)
        <div class="partie-header">
            <span>{{ $partie->titre }}</span>
            <span class="partie-pts">{{ number_format($partie->points, 2) }} pts</span>
        </div>

        @if(!empty($partie->sous_titre))
            <div style="font-size: 7.8pt; font-weight: bold; margin-bottom: 2mm; color: #334155;">
                {{ $partie->sous_titre }}
            </div>
        @endif

        {{-- Éléments modulables dans la partie --}}
        @foreach($partie->elements as $element)
            @if(!empty($element->titre))
                <div style="font-weight: 800; text-transform: uppercase; font-size: 8pt; margin: 2mm 0 1mm 0; color: #1e293b;">
                    {{ $element->titre }}
                </div>
            @endif

            {{-- Type : Texte d'étude ou Situation-problème --}}
            @if(!empty($element->contexte))
                <div class="context-box">
                    @if($element->type === 'situation_probleme')
                        <div class="context-title">📌 Contexte / Situation-Problème :</div>
                    @elseif($element->type === 'texte_questions')
                        <div class="context-title">📖 Texte :</div>
                    @endif
                    {!! nl2br(e($element->contexte)) !!}
                </div>
            @endif

            {{-- Type : Multi-Documents (si présents dans data['documents']) --}}
            @if(!empty($element->data['documents']) && is_array($element->data['documents']))
                @foreach($element->data['documents'] as $docIdx => $doc)
                    <div style="border: 0.8px solid #94a3b8; background-color: #f1f5f9; padding: 2mm; margin-bottom: 2mm;">
                        <strong style="font-size: 7.5pt; text-transform: uppercase;">
                            Document {{ $docIdx + 1 }} : {{ $doc['titre'] ?? 'Document ressource' }}
                        </strong>
                        <div style="font-size: 7.8pt; margin-top: 1mm;">
                            {!! nl2br(e($doc['contenu'] ?? '')) !!}
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- Type : Tableau structuré (si présent dans data['table']) --}}
            @if(!empty($element->data['table']) && !empty($element->data['table']['rows']))
                <table class="exam-table">
                    @if(!empty($element->data['table']['headers']))
                        <thead>
                            <tr>
                                @foreach($element->data['table']['headers'] as $th)
                                    <th>{{ $th }}</th>
                                @endforeach
                            </tr>
                        </thead>
                    @endif
                    <tbody>
                        @foreach($element->data['table']['rows'] as $row)
                            <tr>
                                @foreach($row as $cell)
                                    <td>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- Questions de l'élément --}}
            @foreach($element->questions as $q)
                <div class="question-row">
                    <div>
                        <span class="q-num">{{ $q->numero }}</span>
                        <span class="q-text">{!! nl2br(e($q->texte)) !!}</span>
                        <span class="q-pts">({{ number_format($q->points, 2) }} pt{{ $q->points > 1 ? 's' : '' }})</span>
                    </div>

                    {{-- En mode Sujet : si espace de réponse activé --}}
                    @if(!$isCorrige && $q->has_answer_space)
                        <div class="answer-lines">
                            @for($i = 0; $i < ($q->lines_count ?? 3); $i++)
                                <div class="dotted-line"></div>
                            @endfor
                        </div>
                    @endif

                    {{-- En mode Corrigé : afficher la solution et critères --}}
                    @if($isCorrige)
                        <div class="corrige-box">
                            <div class="corrige-label">
                                ✔ Réponse attendue :
                            </div>
                            <div style="color: #065f46; font-weight: 600;">
                                {!! nl2br(e($q->reponse_attendue ?? 'Non renseigné.')) !!}
                            </div>
                            @if(!empty($q->criteres_notation))
                                <div style="font-size: 7.2pt; color: #047857; margin-top: 1mm; font-style: italic;">
                                    <strong>Barème détaillé :</strong> {{ $q->criteres_notation }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        @endforeach
    @endforeach

    <div class="footer-note">
        Page générée automatiquement par <strong>SLAH MOCAS</strong> • Système Intégré de Gestion des Établissements Scolaires
    </div>

</body>
</html>
