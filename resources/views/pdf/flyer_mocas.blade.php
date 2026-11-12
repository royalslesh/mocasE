<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Plaquette Officielle MOCAS — Solution Numérique Éducative</title>
<style>
    @page {
        size: A4 portrait;
        margin: 0;
    }
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
    }
    body {
        background-color: #ffffff;
        color: #1e293b;
        font-size: 8pt;
        line-height: 1.35;
    }
    .page {
        width: 210mm;
        height: 297mm;
        position: relative;
        padding: 12mm 15mm;
        page-break-after: always;
        overflow: hidden;
    }
    .page:last-child {
        page-break-after: auto;
    }

    /* ── DÉCORATION D'ARRIÈRE-PLAN ── */
    .top-banner {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6mm;
        background: linear-gradient(90deg, #059669 0%, #0d9488 50%, #0284c7 100%);
    }
    .bottom-banner {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 5mm;
        background: linear-gradient(90deg, #0f172a 0%, #1e293b 100%);
    }

    /* ── HEADER ── */
    .header {
        display: table;
        width: 100%;
        border-bottom: 2px solid #059669;
        padding-bottom: 5mm;
        margin-top: 3mm;
        margin-bottom: 6mm;
    }
    .header-logo-cell {
        display: table-cell;
        vertical-align: middle;
        width: 60%;
    }
    .header-brand {
        font-size: 26pt;
        font-weight: 900;
        color: #0f172a;
        letter-spacing: -1px;
    }
    .header-brand span {
        color: #059669;
    }
    .header-tagline {
        font-size: 8.5pt;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 1mm;
    }
    .header-badge-cell {
        display: table-cell;
        vertical-align: middle;
        width: 40%;
        text-align: right;
    }
    .badge-minesec {
        display: inline-block;
        background: #ecfdf5;
        border: 1px solid #059669;
        color: #065f46;
        padding: 3mm 4mm;
        border-radius: 6px;
        font-size: 7.5pt;
        font-weight: 800;
        text-align: center;
        text-transform: uppercase;
        line-height: 1.2;
    }

    /* ── HERO BANNER ── */
    .hero-box {
        background: #0f172a;
        color: #ffffff;
        border-radius: 8px;
        padding: 6mm 7mm;
        margin-bottom: 6mm;
    }
    .hero-title {
        font-size: 15pt;
        font-weight: 900;
        color: #34d399;
        margin-bottom: 2mm;
        line-height: 1.2;
    }
    .hero-subtitle {
        font-size: 8.5pt;
        color: #cbd5e1;
        line-height: 1.4;
    }

    /* ── GRID DES AVANTAGES ── */
    .features-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 3mm;
        margin-bottom: 5mm;
    }
    .feature-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 4mm 5mm;
        vertical-align: top;
        width: 50%;
    }
    .feature-num {
        display: inline-block;
        background: #059669;
        color: #ffffff;
        width: 6mm;
        height: 6mm;
        line-height: 6mm;
        text-align: center;
        border-radius: 50%;
        font-weight: 900;
        font-size: 7.5pt;
        margin-right: 2mm;
    }
    .feature-title {
        font-size: 9.5pt;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 1.5mm;
        display: inline-block;
        vertical-align: middle;
    }
    .feature-desc {
        font-size: 7.5pt;
        color: #475569;
        line-height: 1.35;
    }
    .feature-desc strong {
        color: #0f172a;
    }

    /* ── COMPARAISON AVANT / APRÈS ── */
    .comparison-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 5mm;
        font-size: 7.5pt;
    }
    .comparison-table th {
        padding: 2.5mm;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .comparison-table td {
        padding: 2.2mm 3mm;
        border-bottom: 1px solid #e2e8f0;
    }
    .th-before {
        background: #fee2e2;
        color: #991b1b;
        width: 50%;
        border-radius: 6px 0 0 0;
    }
    .th-after {
        background: #dcfce7;
        color: #166534;
        width: 50%;
        border-radius: 0 6px 0 0;
    }

    /* ── PAGE 2 STYLES ── */
    .section-title {
        font-size: 13pt;
        font-weight: 900;
        color: #0f172a;
        text-transform: uppercase;
        border-left: 4px solid #059669;
        padding-left: 3mm;
        margin-bottom: 4mm;
        margin-top: 3mm;
    }

    .bulletin-preview-box {
        border: 2px solid #059669;
        background: #ffffff;
        border-radius: 8px;
        padding: 4mm;
        margin-bottom: 5mm;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .bulletin-preview-header {
        font-size: 8.5pt;
        font-weight: 900;
        text-align: center;
        background: #f1f5f9;
        padding: 2mm;
        border-radius: 4px;
        margin-bottom: 3mm;
        color: #0f172a;
    }

    /* ── OFFRE TARIFAIRE ── */
    .pricing-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 3mm;
        margin-bottom: 5mm;
    }
    .pricing-card {
        background: #f8fafc;
        border: 1.5px solid #059669;
        border-radius: 8px;
        padding: 5mm;
        text-align: center;
        vertical-align: top;
    }
    .pricing-title {
        font-size: 11pt;
        font-weight: 900;
        color: #0f172a;
        text-transform: uppercase;
    }
    .pricing-amount {
        font-size: 20pt;
        font-weight: 900;
        color: #059669;
        margin: 2mm 0;
    }
    .pricing-period {
        font-size: 7.5pt;
        color: #64748b;
        font-weight: bold;
    }
    .pricing-features {
        margin-top: 3mm;
        text-align: left;
        font-size: 7.5pt;
        color: #334155;
        line-height: 1.6;
    }

    /* ── CONTACT & FOOTER ── */
    .contact-footer-box {
        background: #0f172a;
        color: #ffffff;
        border-radius: 8px;
        padding: 5mm 7mm;
        position: absolute;
        bottom: 12mm;
        left: 15mm;
        right: 15mm;
    }
    .contact-table {
        width: 100%;
    }
    .contact-cell {
        vertical-align: middle;
    }
    .contact-main {
        font-size: 11pt;
        font-weight: 900;
        color: #34d399;
    }
    .contact-sub {
        font-size: 8pt;
        color: #cbd5e1;
        margin-top: 1mm;
    }
</style>
</head>
<body>

<!-- ═══════════════════════════════════════════════════════════════ -->
<!-- ── PAGE 1 (RECTO) : PRÉSENTATION & VALEUR AJOUTÉE ─────────── -->
<!-- ═══════════════════════════════════════════════════════════════ -->
<div class="page">
    <div class="top-banner"></div>

    <div class="header">
        <div class="header-logo-cell">
            <div class="header-brand">SLAH <span>MOCAS</span></div>
            <div class="header-tagline">Système Numérique Intégré de Gestion Scolaire</div>
        </div>
        <div class="header-badge-cell">
            <div class="badge-minesec">
                Conforme 100% MINESEC<br>
                Norme APC Officielle Cameroun
            </div>
        </div>
    </div>

    <div class="hero-box">
        <div class="hero-title">Passez à l'Ère de l'Excellence Numérique</div>
        <div class="hero-subtitle">
            MOCAS est la plateforme web de référence conçue sur mesure pour les Lycées, Collèges et Complexes Scolaires du Cameroun. Dites adieu aux semaines d'angoisse lors du calcul des bulletins et pilotez votre établissement avec rigueur, transparence et sérénité.
        </div>
    </div>

    <!-- GRILLE DES 4 PILIERS -->
    <table class="features-table">
        <tr>
            <td class="feature-card">
                <div><span class="feature-num">1</span> <span class="feature-title">Bulletins APC en 1 Clic</span></div>
                <div class="feature-desc">
                    Génération <strong>instantanée de tous les bulletins</strong> de notes (séquentiels et trimestriels). Calcul automatique des moyennes de groupes (Groupe 1 & 2), rangs, mentions et tableaux d'honneur sans aucune erreur mathématique.
                </div>
            </td>
            <td class="feature-card">
                <div><span class="feature-num">2</span> <span class="feature-title">Gestion de la Discipline</span></div>
                <div class="feature-desc">
                    Suivi précis des absences justifiées/non-justifiées, retards, avertissements et blâmes. <strong>Impression directe sur le bulletin</strong> pour un contrôle parental rigoureux et un encadrement exemplaire des élèves.
                </div>
            </td>
        </tr>
        <tr>
            <td class="feature-card">
                <div><span class="feature-num">3</span> <span class="feature-title">Cloisonnement & Sécurité</span></div>
                <div class="feature-desc">
                    Chaque rôle (Proviseur, Censeur, Surveillant, Enseignant, Comptable) dispose d'un <strong>accès sécurisé dédié</strong>. L'enseignant ne saisit que ses propres notes avec dates limites strictes pour éviter les fraudes.
                </div>
            </td>
            <td class="feature-card">
                <div><span class="feature-num">4</span> <span class="feature-title">Suivi Financier & Caisse</span></div>
                <div class="feature-desc">
                    Gestion des frais de scolarité, tranches et état de caisse en temps réel. <strong>Identification immédiate des insolvables</strong> et génération d'états financiers pour les fondateurs et conseils d'administration.
                </div>
            </td>
        </tr>
    </table>

    <!-- COMPARAISON AVANT / APRÈS -->
    <div style="font-size:9pt; font-weight:900; text-transform:uppercase; margin-bottom:2mm; color:#0f172a;">
        Pourquoi les Chefs d'Établissement adoptent MOCAS ?
    </div>
    <table class="comparison-table">
        <tr>
            <th class="th-before">Gestion Traditionnelle (Manuelle / Excel)</th>
            <th class="th-after">Avec la Solution MOCAS</th>
        </tr>
        <tr>
            <td>❌ 2 à 3 semaines de stress pour clôturer les bulletins</td>
            <td>✅ Tous les bulletins générés et imprimables en <strong>3 minutes</strong></td>
        </tr>
        <tr>
            <td>❌ Erreurs récurrentes de coefficients et de formules</td>
            <td>✅ Calculs certifiés conformes au barème officiel MINESEC</td>
        </tr>
        <tr>
            <td>❌ Pertes fréquentes de fiches de notes papier</td>
            <td>✅ Sauvegarde automatique et archivage numérique sécurisé</td>
        </tr>
        <tr>
            <td>❌ Difficulté à suivre les retards de scolarité</td>
            <td>✅ Visibilité financière totale en 1 clic pour le Proviseur</td>
        </tr>
    </table>

    <div style="position: absolute; bottom: 8mm; left: 15mm; right: 15mm; text-align: center; font-size: 7pt; color: #94a3b8;">
        MOCAS Éducation Tech — Plateforme hébergée haute disponibilité — Accessible 24h/24 sur PC, Tablette et Smartphone
    </div>
    <div class="bottom-banner"></div>
</div>

<!-- ═══════════════════════════════════════════════════════════════ -->
<!-- ── PAGE 2 (VERSO) : BULLETIN MODÈLE, TARIFS & CONTACT ──────── -->
<!-- ═══════════════════════════════════════════════════════════════ -->
<div class="page">
    <div class="top-banner"></div>

    <div class="section-title">Le Bulletin Officiel MINESEC Généré par MOCAS</div>

    <!-- APERÇU STRUCTURÉ DU BULLETIN -->
    <div class="bulletin-preview-box">
        <div class="bulletin-preview-header">
            REPUBLIQUE DU CAMEROUN / REPUBLIC OF CAMEROON — BULLETIN OFFICIEL DE NOTES
        </div>
        <table style="width:100%; font-size:7pt; border-collapse:collapse; margin-bottom:2mm;">
            <tr>
                <td style="width:65%; vertical-align:top; line-height:1.4;">
                    <strong>Élève :</strong> ABOUBAKAR HAMIDOU (M) &nbsp;|&nbsp; <strong>Classe :</strong> 5ème A (48 élèves)<br>
                    <strong>Matricule :</strong> 24MC0189 &nbsp;|&nbsp; <strong>Prof. Principal :</strong> M. NGUIEBE
                </td>
                <td style="width:35%; text-align:right; vertical-align:top;">
                    <strong>Année Scolaire :</strong> 2025/2026<br>
                    <span style="color:#059669; font-weight:bold;">1er TRIMESTRE (Éval 1 & 2)</span>
                </td>
            </tr>
        </table>

        <!-- EXTRAIT TABLEAU DES MATIÈRES -->
        <table style="width:100%; border-collapse:collapse; font-size:6.5pt; text-align:center; border:1px solid #cbd5e1;">
            <tr style="background:#f1f5f9; font-weight:bold;">
                <th style="padding:1mm; border:0.5px solid #cbd5e1; text-align:left;">Matières</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">Éval 1</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">Éval 2</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">Moy/20</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">Coef</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">N×C</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">Appréciation</th>
                <th style="padding:1mm; border:0.5px solid #cbd5e1;">Professeur</th>
            </tr>
            <tr style="background:#f8fafc; font-weight:bold; text-align:left;">
                <td colspan="8" style="padding:0.8mm; border:0.5px solid #cbd5e1; color:#0f172a;">PREMIER GROUPE (SCIENCES & LANGUES)</td>
            </tr>
            <tr>
                <td style="padding:0.8mm; border:0.5px solid #cbd5e1; text-align:left;">Mathématiques</td>
                <td style="border:0.5px solid #cbd5e1;">14.50</td>
                <td style="border:0.5px solid #cbd5e1;">15.00</td>
                <td style="border:0.5px solid #cbd5e1; font-weight:bold;">14.75</td>
                <td style="border:0.5px solid #cbd5e1;">4</td>
                <td style="border:0.5px solid #cbd5e1;">59.00</td>
                <td style="border:0.5px solid #cbd5e1; color:#059669; font-weight:bold;">Acquis</td>
                <td style="border:0.5px solid #cbd5e1; font-size:5.5pt;">M. FOUDA</td>
            </tr>
            <tr>
                <td style="padding:0.8mm; border:0.5px solid #cbd5e1; text-align:left;">Français / Expression</td>
                <td style="border:0.5px solid #cbd5e1;">12.00</td>
                <td style="border:0.5px solid #cbd5e1;">13.50</td>
                <td style="border:0.5px solid #cbd5e1; font-weight:bold;">12.75</td>
                <td style="border:0.5px solid #cbd5e1;">5</td>
                <td style="border:0.5px solid #cbd5e1;">63.75</td>
                <td style="border:0.5px solid #cbd5e1; color:#059669; font-weight:bold;">Acquis</td>
                <td style="border:0.5px solid #cbd5e1; font-size:5.5pt;">Mme BELLA</td>
            </tr>
            <tr style="background:#e2e8f0; font-weight:900;">
                <td colspan="4" style="padding:1mm; text-align:left;">TOTAL GÉNÉRAL &amp; MOYENNE DU TRIMESTRE</td>
                <td style="border:0.5px solid #cbd5e1;">24</td>
                <td style="border:0.5px solid #cbd5e1;">342.50</td>
                <td colspan="2" style="border:0.5px solid #cbd5e1; font-size:7.5pt; color:#059669;">14.27 / 20 — 4e / 48</td>
            </tr>
        </table>

        <div style="font-size:6pt; font-style:italic; color:#64748b; margin-top:1.5mm; text-align:center;">
            Filigrane officiel avec logo de l'école • Tableau d'honneur • Volet disciplinaire complet • Visa et cachet de la Direction
        </div>
    </div>

    <!-- OFFRE COMMERCIALE & TARIF UNIQUE -->
    <div class="section-title">Une Tarification Simple, Claire et Accessible</div>

    <table class="pricing-table">
        <tr>
            <td class="pricing-card" style="width:100%;">
                <div class="pricing-title">Licence Annuelle Tout Inclus</div>
                <div class="pricing-amount">200 000 FCFA <span style="font-size:10pt; color:#475569;">/ an</span></div>
                <div class="pricing-period">Pour tout l'établissement — Élèves et Enseignants Illimités</div>
                
                <table style="width:100%; margin-top:3mm; font-size:7.5pt; text-align:left;">
                    <tr>
                        <td style="width:50%; vertical-align:top; padding-right:2mm;">
                            • <strong>Installation &amp; Paramétrage offerts</strong><br>
                            • Génération illimitée des bulletins et bilans<br>
                            • Formation complète du personnel (1 journée)
                        </td>
                        <td style="width:50%; vertical-align:top; padding-left:2mm;">
                            • <strong>Facilités de paiement</strong> : 1er quart (50 000 F) à 6 mois<br>
                            • Assistance technique dédiée 7j/7 par WhatsApp<br>
                            • Mises à jour réglementaires MINESEC automatiques
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- BLOC CONTACT & DÉMONSTRATION -->
    <div class="contact-footer-box">
        <table class="contact-table">
            <tr>
                <td class="contact-cell" style="width: 65%;">
                    <div class="contact-main">Réservez votre Démonstration Gratuite !</div>
                    <div class="contact-sub">
                        Nous venons dans votre établissement ou organisons une présentation en ligne de 20 minutes pour votre équipe de direction.
                    </div>
                </td>
                <td class="contact-cell" style="width: 35%; text-align: right;">
                    <div style="font-size:11pt; font-weight:900; color:#34d399; font-mono;">
                        📞 679 54 35 84
                    </div>
                    <div style="font-size:7.5pt; color:#e2e8f0; margin-top:0.5mm;">
                        WhatsApp &amp; Appels directs
                    </div>
                    <div style="font-size:7.5pt; color:#38bdf8; font-weight:bold; margin-top:1mm;">
                        mocase.alwaysdata.net
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="bottom-banner"></div>
</div>

</body>
</html>
