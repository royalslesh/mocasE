<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $isCorrige ? 'CORRIGÉ' : 'ÉPREUVE' }} — {{ $epreuve->matiere->nom ?? 'Matière' }} — {{ $epreuve->classe->nom ?? 'Classe' }}</title>
    <style>
        @page {
            margin: 9mm 12mm 11mm 12mm;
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
            word-wrap: break-word;
        }

        /* Filigrane discret et centré */
        .watermark {
            position: fixed;
            top: 30%;
            left: 0;
            right: 0;
            text-align: center;
            z-index: -1000;
        }
        .watermark-img {
            max-width: 130mm;
            max-height: 130mm;
            opacity: 0.055;
            filter: grayscale(100%);
        }
        .watermark-text {
            font-size: 38pt;
            font-weight: 900;
            color: #0f172a;
            opacity: 0.045;
            text-transform: uppercase;
            letter-spacing: 2px;
            line-height: 1.2;
        }

        /* En-tête officiel */
        .header-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 2mm;
            border-bottom: 1.2px solid #0f172a;
            padding-bottom: 2mm;
        }
        .hdr-col {
            vertical-align: top;
            text-align: center;
            font-size: 6.2pt;
            line-height: 1.25;
            word-wrap: break-word;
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
            table-layout: fixed;
            border-collapse: collapse;
            border: 1.2px solid #0f172a;
            margin-bottom: 3mm;
            background-color: #f8fafc;
        }
        .cartouche-table td {
            padding: 1.8mm 2.5mm;
            border: 0.6px solid #cbd5e1;
            font-size: 8pt;
            word-wrap: break-word;
        }

        /* Bannière Corrigé */
        .corrige-banner {
            background-color: #047857;
            color: #ffffff;
            font-weight: 900;
            text-align: center;
            font-size: 8.5pt;
            padding: 1.5mm;
            margin-bottom: 2.5mm;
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
            margin: 2mm 0 2.5mm 0;
            font-size: 8pt;
            line-height: 1.35;
            word-wrap: break-word;
        }
        .context-title {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 7.5pt;
            margin-bottom: 1mm;
            color: #1e293b;
        }

        /* Tableaux dans l'épreuve */
        .exam-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 2mm 0 3mm 0;
            word-wrap: break-word;
        }
        .exam-table th, .exam-table td {
            border: 0.8px solid #334155;
            padding: 1.8mm 2.5mm;
            font-size: 7.8pt;
            text-align: left;
            word-wrap: break-word;
        }
        .exam-table th {
            background-color: #e2e8f0;
            font-weight: 800;
            color: #0f172a;
        }

        /* Documents ressources APC */
        .doc-box {
            border: 0.8px solid #94a3b8;
            background-color: #f8fafc;
            padding: 2mm 2.5mm;
            margin-bottom: 2.5mm;
            word-wrap: break-word;
        }
        .doc-title {
            font-size: 7.5pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #1e293b;
            margin-bottom: 1mm;
        }

        /* Illustration / Image */
        .exam-image-box {
            text-align: center;
            margin: 2.5mm 0 3mm 0;
        }
        .exam-image {
            max-height: 80mm;
            border: 0.8px solid #cbd5e1;
            padding: 1mm;
            background: #ffffff;
        }
        .exam-image-caption {
            font-size: 7.2pt;
            font-style: italic;
            color: #475569;
            margin-top: 1mm;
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
            word-wrap: break-word;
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
            border: 1px solid #059669;
            padding: 2mm 3mm;
            margin: 1.5mm 0 2.5mm 6mm;
            border-radius: 2px;
            font-size: 8pt;
            word-wrap: break-word;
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
            margin-top: 4mm;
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
    @php
        $wmLogo = \App\Services\OfficialHeaderService::resolveImageSrc($school->logo_path ?? null);
    @endphp
    <div class="watermark">
        @if($wmLogo)
            <img src="{{ $wmLogo }}" class="watermark-img" alt="Logo Filigrane">
        @else
            <div class="watermark-text">{{ $school->name ?? 'MOCAS' }}</div>
        @endif
    </div>

    {{-- Bannière spéciale Corrigé --}}
    @if($isCorrige)
        <div class="corrige-banner">
            ★ GUIDE DU CORRECTEUR & CORRIGÉ-TYPE OFFICIEL (CONFIDENTIEL) ★
        </div>
    @endif

    {{-- ── EN-TÊTE OFFICIEL BILINGUE ── --}}
    @include('partials.bilingual-school-header', [
        'school' => $school ?? null,
    ])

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
        <div style="font-size: 7.2pt; font-style: italic; margin-bottom: 2.5mm; color: #475569;">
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

            {{-- Contexte textuel --}}
            @if(!empty($element->contexte))
                <div class="context-box">
                    @if($element->type === 'situation_probleme')
                        <div class="context-title">Contexte / Situation-Problème :</div>
                    @elseif($element->type === 'texte_questions')
                        <div class="context-title">Texte support :</div>
                    @elseif($element->type === 'dissertation')
                        <div class="context-title">Sujet :</div>
                    @endif
                    {!! nl2br(e($element->contexte)) !!}
                    @if(!empty($element->data['auteur']) || !empty($element->data['source']))
                        <div style="text-align: right; font-style: italic; font-size: 7.2pt; margin-top: 1mm; color: #475569;">
                            — {{ $element->data['auteur'] ?? '' }}{{ (!empty($element->data['auteur']) && !empty($element->data['source'])) ? ', ' : '' }}{{ $element->data['source'] ?? '' }}
                        </div>
                    @endif
                </div>
            @endif

            {{-- Image / Schéma --}}
            @php
                $rawImg = $element->data['image_url'] ?? '';
                $localImgPath = null;
                if ($rawImg) {
                    if (str_starts_with($rawImg, 'http') && str_contains($rawImg, '/storage/')) {
                        $rel = substr($rawImg, strpos($rawImg, '/storage/') + 9);
                        $localImgPath = public_path('storage/' . $rel);
                    } elseif (str_starts_with($rawImg, '/storage/')) {
                        $localImgPath = public_path(substr($rawImg, 1));
                    } elseif (str_starts_with($rawImg, 'storage/')) {
                        $localImgPath = public_path($rawImg);
                    } elseif (file_exists(public_path($rawImg))) {
                        $localImgPath = public_path($rawImg);
                    }
                }
            @endphp
            @if($localImgPath && file_exists($localImgPath))
                <div class="exam-image-box">
                    <img src="{{ $localImgPath }}" class="exam-image" style="max-width: {{ $element->data['width_percent'] ?? 75 }}%;" alt="Schéma">
                    @if(!empty($element->data['caption']))
                        <div class="exam-image-caption">{{ $element->data['caption'] }}</div>
                    @endif
                </div>
            @elseif(!empty($rawImg))
                <div class="exam-image-box">
                    <img src="{{ $rawImg }}" class="exam-image" style="max-width: {{ $element->data['width_percent'] ?? 75 }}%;" alt="Schéma">
                    @if(!empty($element->data['caption']))
                        <div class="exam-image-caption">{{ $element->data['caption'] }}</div>
                    @endif
                </div>
            @endif

            {{-- 1. Tableau de Correspondances / Appariement --}}
            @if(($element->type === 'tableau_correspondance' || ($element->data['table_mode'] ?? '') === 'correspondance') && !empty($element->data['pairs']))
                <table class="exam-table">
                    <thead>
                        <tr>
                            <th style="width: 50%;">{{ $element->data['col_a_label'] ?? 'Colonne A' }}</th>
                            <th style="width: 50%;">{{ $element->data['col_b_label'] ?? 'Colonne B' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($element->data['pairs'] as $pair)
                            <tr>
                                <td style="vertical-align: top;">
                                    <strong>{{ $pair['left_code'] ?? ($loop->iteration . '.') }}</strong> {{ $pair['left_text'] ?? '' }}
                                </td>
                                <td style="vertical-align: top;">
                                    <strong>{{ $pair['right_code'] ?? (chr(96 + $loop->iteration) . '.') }}</strong> {{ $pair['right_text'] ?? '' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- 2. Tableau de Données / Analyse --}}
            @if(($element->type === 'tableau_donnees' || $element->type === 'tableau' || ($element->data['table_mode'] ?? '') === 'donnees') && !empty($element->data['table']['rows']))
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

            {{-- Documents multiples (situation-problème) --}}
            @if(!empty($element->data['documents']) && is_array($element->data['documents']))
                @foreach($element->data['documents'] as $docIdx => $doc)
                    <div class="doc-box">
                        <div class="doc-title">
                            Document {{ $docIdx + 1 }} : {{ $doc['titre'] ?? 'Ressource' }}
                        </div>
                        <div style="font-size: 7.8pt;">
                            {!! nl2br(e($doc['contenu'] ?? '')) !!}
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- Grille de critères pour dissertation --}}
            @if($element->type === 'dissertation' && !empty($element->data['criteres']) && is_array($element->data['criteres']))
                <div style="margin: 2mm 0 3mm 0;">
                    <div style="font-size: 7.5pt; font-weight: 800; text-transform: uppercase; color: #475569; margin-bottom: 1mm;">
                        Barème d'évaluation :
                    </div>
                    <table class="exam-table">
                        <thead>
                            <tr>
                                <th>Critère d'évaluation</th>
                                <th style="width: 25%; text-align: right;">Points alloués</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($element->data['criteres'] as $crit)
                                <tr>
                                    <td>{{ $crit['nom'] ?? '' }}</td>
                                    <td style="text-align: right; font-weight: bold;">{{ number_format($crit['points'] ?? 0, 2) }} pt(s)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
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
                                Réponse attendue :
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
