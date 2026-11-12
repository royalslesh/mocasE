<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>MOCAS — Plaquette Officielle de Présentation</title>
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
        background-color: #f8fafc;
        color: #0f172a;
        font-size: 8pt;
        line-height: 1.35;
    }
    .page {
        width: 210mm;
        height: 297mm;
        position: relative;
        padding: 10mm 12mm;
        page-break-after: always;
        overflow: hidden;
        background: #ffffff;
    }
    .page:last-child {
        page-break-after: auto;
    }

    /* ── HEADER PREMIUM DÉGRADÉ ── */
    .hero-header {
        background: linear-gradient(135deg, #064e3b 0%, #047857 40%, #0f172a 100%);
        border-radius: 12px;
        padding: 6mm 8mm;
        color: #ffffff;
        margin-bottom: 5mm;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(4, 120, 87, 0.25);
    }
    .hero-table {
        width: 100%;
        border-collapse: collapse;
    }
    .hero-title {
        font-size: 24pt;
        font-weight: 900;
        letter-spacing: -1px;
        line-height: 1.1;
        color: #ffffff;
    }
    .hero-title span {
        color: #34d399;
    }
    .hero-tagline {
        font-size: 8.5pt;
        font-weight: 700;
        color: #a7f3d0;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-top: 1.5mm;
    }
    .hero-badge-box {
        text-align: right;
        vertical-align: middle;
    }
    .badge-minesec-glow {
        display: inline-block;
        background: #ffffff;
        color: #064e3b;
        padding: 2.5mm 4mm;
        border-radius: 8px;
        font-size: 7.5pt;
        font-weight: 900;
        text-transform: uppercase;
        border: 2px solid #34d399;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    /* ── BANNIÈRE OFFRE CHOC DES 5 PREMIÈRES ÉCOLES ── */
    .promo-banner {
        background: linear-gradient(90deg, #b91c1c 0%, #dc2626 50%, #ea580c 100%);
        color: #ffffff;
        border-radius: 10px;
        padding: 3.5mm 6mm;
        margin-bottom: 5mm;
        box-shadow: 0 3px 10px rgba(220, 38, 38, 0.25);
    }
    .promo-table {
        width: 100%;
        border-collapse: collapse;
    }
    .promo-title {
        font-size: 11pt;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .promo-sub {
        font-size: 7pt;
        color: #fef2f2;
        margin-top: 0.5mm;
    }
    .promo-price-tag {
        text-align: right;
        vertical-align: middle;
    }
    .promo-old-price {
        font-size: 8pt;
        text-decoration: line-through;
        color: #fca5a5;
        font-weight: bold;
    }
    .promo-new-price {
        font-size: 16pt;
        font-weight: 900;
        color: #fef08a;
        line-height: 1;
    }

    /* ── STATS STRIP RAPIDE ── */
    .stats-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 2.5mm;
        margin-bottom: 5mm;
    }
    .stat-card {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 8px;
        padding: 3mm 4mm;
        text-align: center;
        width: 25%;
    }
    .stat-number {
        font-size: 14pt;
        font-weight: 900;
        color: #059669;
        line-height: 1.1;
    }
    .stat-label {
        font-size: 6.5pt;
        font-weight: 800;
        color: #334155;
        text-transform: uppercase;
        margin-top: 0.5mm;
    }

    /* ── 4 PILIERS DU LOGICIEL (MODERN CARDS) ── */
    .pillars-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 3mm;
        margin-bottom: 5mm;
    }
    .pillar-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 4mm 5mm;
        vertical-align: top;
        width: 50%;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    }
    .pillar-card-header {
        margin-bottom: 2mm;
    }
    .pillar-icon {
        display: inline-block;
        width: 7mm;
        height: 7mm;
        line-height: 7mm;
        border-radius: 7px;
        text-align: center;
        font-size: 9pt;
        font-weight: 900;
        color: #ffffff;
        margin-right: 2.5mm;
        vertical-align: middle;
    }
    .icon-emerald { background: linear-gradient(135deg, #059669, #10b981); }
    .icon-blue    { background: linear-gradient(135deg, #0284c7, #38bdf8); }
    .icon-purple  { background: linear-gradient(135deg, #7c3aed, #a855f7); }
    .icon-amber   { background: linear-gradient(135deg, #d97706, #f59e0b); }

    .pillar-title {
        display: inline-block;
        font-size: 9.5pt;
        font-weight: 900;
        color: #0f172a;
        vertical-align: middle;
        text-transform: uppercase;
    }
    .pillar-text {
        font-size: 7.2pt;
        color: #475569;
        line-height: 1.4;
    }
    .pillar-text strong {
        color: #0f172a;
    }

    /* ── TABLEAU COMPARATIF STYLISÉ ── */
    .compare-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 5mm;
    }
    .compare-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 7.2pt;
    }
    .compare-table th {
        padding: 2.5mm 3.5mm;
        font-weight: 900;
        text-transform: uppercase;
        font-size: 7pt;
    }
    .compare-th-old {
        background: #fee2e2;
        color: #991b1b;
        width: 50%;
    }
    .compare-th-new {
        background: #d1fae5;
        color: #065f46;
        width: 50%;
    }
    .compare-table td {
        padding: 2mm 3.5mm;
        border-bottom: 1px solid #f1f5f9;
    }

    /* ── BAS DE PAGE 1 ── */
    .footer-note {
        text-align: center;
        font-size: 6.8pt;
        color: #94a3b8;
        font-weight: bold;
        position: absolute;
        bottom: 5mm;
        left: 12mm;
        right: 12mm;
    }

    /* ── PAGE 2 STYLES ── */
    .page-title-strip {
        background: #0f172a;
        color: #ffffff;
        border-radius: 8px;
        padding: 3mm 5mm;
        font-size: 11pt;
        font-weight: 900;
        text-transform: uppercase;
        margin-bottom: 4mm;
        letter-spacing: 0.5px;
    }
    .page-title-strip span {
        color: #34d399;
    }

    /* ── CADRE MAQUETTE BULLETIN OFFICIEL ── */
    .mockup-bulletin {
        background: #ffffff;
        border: 2px solid #059669;
        border-radius: 10px;
        padding: 4mm;
        margin-bottom: 5mm;
        box-shadow: 0 4px 12px rgba(5, 150, 105, 0.1);
        position: relative;
    }
    .watermark-specimen {
        position: absolute;
        top: 35%;
        left: 18%;
        font-size: 28pt;
        font-weight: 900;
        color: rgba(5, 150, 105, 0.08);
        transform: rotate(-20deg);
        text-transform: uppercase;
        letter-spacing: 4px;
        pointer-events: none;
    }
    .mockup-header-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 6.8pt;
        margin-bottom: 2mm;
        border-bottom: 1px dashed #cbd5e1;
        padding-bottom: 2mm;
    }

    .mini-notes-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 6.3pt;
        text-align: center;
        margin-bottom: 2mm;
    }
    .mini-notes-table th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 900;
        padding: 1.2mm 0.5mm;
        border: 0.5px solid #cbd5e1;
        text-transform: uppercase;
        font-size: 5.8pt;
    }
    .mini-notes-table td {
        padding: 1mm 0.8mm;
        border: 0.5px solid #e2e8f0;
    }

    /* ── GRILLE DES 2 OFFRES TARIFAIRES ── */
    .pricing-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 3mm;
        margin-bottom: 5mm;
    }
    .price-box-promo {
        background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 100%);
        border: 2px solid #059669;
        border-radius: 10px;
        padding: 4mm 5mm;
        vertical-align: top;
        width: 50%;
        text-align: center;
        box-shadow: 0 4px 12px rgba(5, 150, 105, 0.15);
    }
    .price-box-standard {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 4mm 5mm;
        vertical-align: top;
        width: 50%;
        text-align: center;
    }
    .price-badge-hot {
        background: #dc2626;
        color: #ffffff;
        font-size: 6.5pt;
        font-weight: 900;
        text-transform: uppercase;
        padding: 1mm 3mm;
        border-radius: 20px;
        display: inline-block;
        margin-bottom: 1.5mm;
    }
    .price-number {
        font-size: 20pt;
        font-weight: 900;
        color: #059669;
        line-height: 1;
        margin: 1.5mm 0;
    }
    .price-number-standard {
        font-size: 16pt;
        font-weight: 900;
        color: #475569;
        line-height: 1;
        margin: 1.5mm 0;
    }

    /* ── BANDEAU FINAL CONTACT DIRECT ── */
    .contact-box {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #ffffff;
        border-radius: 10px;
        padding: 4.5mm 6mm;
        box-shadow: 0 4px 15px rgba(15, 23, 42, 0.3);
    }
    .contact-table {
        width: 100%;
        border-collapse: collapse;
    }
    .contact-cta {
        font-size: 11pt;
        font-weight: 900;
        color: #34d399;
        text-transform: uppercase;
        line-height: 1.2;
    }
    .contact-cta-sub {
        font-size: 7.2pt;
        color: #cbd5e1;
        margin-top: 1mm;
    }
    .contact-phone-badge {
        background: #22c55e;
        color: #052e16;
        padding: 2.5mm 4mm;
        border-radius: 8px;
        font-size: 12pt;
        font-weight: 900;
        display: inline-block;
        letter-spacing: 0.5px;
    }
</style>
</head>
<body>

<!-- ═══════════════════════════════════════════════════════════════ -->
<!-- ── PAGE 1 (RECTO) : LE LEADER DU LOGICIEL SCOLAIRE CAMEROUNAIS -->
<!-- ═══════════════════════════════════════════════════════════════ -->
<div class="page">

    <!-- HERO HEADER -->
    <div class="hero-header">
        <table class="hero-table">
            <tr>
                <td style="width:68%;">
                    <div class="hero-title">SLAH <span>MOCAS</span></div>
                    <div class="hero-tagline">Logiciel de Gestion Scolaire Nouvelle Génération</div>
                </td>
                <td class="hero-badge-box">
                    <div class="badge-minesec-glow">
                        ★ 100% CONFORME MINESEC<br>
                        BARÈME OFFICIEL APC
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- BANNIÈRE PROMO ÉVÈNEMENTIELLE -->
    <div class="promo-banner">
        <table class="promo-table">
            <tr>
                <td style="width: 65%;">
                    <div class="promo-title">🔥 OFFRE DE LANCEMENT PIONNIERS</div>
                    <div class="promo-sub">Réservé EXCLUSIVEMENT aux <strong>5 premiers établissements partenaires</strong> de la région !</div>
                </td>
                <td class="promo-price-tag">
                    <div class="promo-old-price">200 000 FCFA</div>
                    <div class="promo-new-price">100 000 F <span style="font-size:8pt; color:#ffffff;">/ AN</span></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- 4 CHIFFRES CLÉS RAPIDES -->
    <table class="stats-table">
        <tr>
            <td class="stat-card">
                <div class="stat-number">3 Sec</div>
                <div class="stat-label">Par Bulletin</div>
            </td>
            <td class="stat-card">
                <div class="stat-number">0 Erreur</div>
                <div class="stat-label">Calculs 100% Fiables</div>
            </td>
            <td class="stat-card">
                <div class="stat-number">7 Rôles</div>
                <div class="stat-label">Accès Cloisonnés</div>
            </td>
            <td class="stat-card">
                <div class="stat-number">100%</div>
                <div class="stat-label">Accessible Téléphone</div>
            </td>
        </tr>
    </table>

    <!-- LES 4 PILIERS DE LA SOLUTION -->
    <table class="pillars-table">
        <tr>
            <td class="pillar-card">
                <div class="pillar-card-header">
                    <span class="pillar-icon icon-emerald">📊</span>
                    <span class="pillar-title">Bulletins APC en 1 Clic</span>
                </div>
                <div class="pillar-text">
                    Générez instantanément l'intégralité des <strong>bulletins séquentiels et trimestriels</strong> de tout votre établissement. Calcul automatique des moyennes de groupe (Groupe 1 & 2), rangs officiels, mentions APC et tableaux d'honneur.
                </div>
            </td>

            <td class="pillar-card">
                <div class="pillar-card-header">
                    <span class="pillar-icon icon-blue">🛡️</span>
                    <span class="pillar-title">Discipline & Absences</span>
                </div>
                <div class="pillar-text">
                    Le Surveillant Général gère les <strong>absences justifiées/non-justifiées</strong>, retards, avertissements et blâmes. Tout s'inscrit automatiquement sur le bulletin pour un compte-rendu rigoureux aux parents.
                </div>
            </td>
        </tr>
        <tr>
            <td class="pillar-card">
                <div class="pillar-card-header">
                    <span class="pillar-icon icon-amber">💰</span>
                    <span class="pillar-title">Frais de Scolarité & Caisse</span>
                </div>
                <div class="pillar-text">
                    L'Économe ou Comptable encaisse les tranches, édite les reçus officiels et génère l'<strong>état de caisse en temps réel</strong>. Le Proviseur sait à tout moment qui a payé et qui est redevable.
                </div>
            </td>

            <td class="pillar-card">
                <div class="pillar-card-header">
                    <span class="pillar-icon icon-purple">🔐</span>
                    <span class="pillar-title">Zéro Triche sur les Notes</span>
                </div>
                <div class="pillar-text">
                    Chaque enseignant dispose de son compte et ne saisit que ses matières. Des <strong>dates limites de saisie</strong> automatiques empêchent formellement toute modification rétroactive suspecte.
                </div>
            </td>
        </tr>
    </table>

    <!-- COMPARAISON AVANT / APRÈS -->
    <div class="compare-box">
        <table class="compare-table">
            <tr>
                <th class="compare-th-old">❌ GESTION CLASSIQUE (EXCEL / MANUEL)</th>
                <th class="compare-th-new">✅ AVEC LE SYSTÈME SLAH MOCAS</th>
            </tr>
            <tr>
                <td>• 2 à 3 semaines de nuits blanches pour clôturer le trimestre</td>
                <td>• <strong>Clôture complète en 1 après-midi</strong> sans aucun stress</td>
            </tr>
            <tr>
                <td>• Erreurs de formules, mauvais coefficients, contestations des parents</td>
                <td>• <strong>Barème national certifié</strong>, calculs infaillibles et transparents</td>
            </tr>
            <tr>
                <td>• Risque de perte de données ou virus sur clé USB</td>
                <td>• <strong>Données sécurisées dans le Cloud</strong>, accessibles 24h/24</td>
            </tr>
        </table>
    </div>

    <div class="footer-note">
        SLAH MOCAS Éducation Tech • Solution déployée et hébergée • Disponible à Ngaoundéré, Garoua, Maroua, Yaoundé, Douala et tout le Cameroun
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════ -->
<!-- ── PAGE 2 (VERSO) : BULLETIN MODÈLE, TARIFS & CONTACT ──────── -->
<!-- ═══════════════════════════════════════════════════════════════ -->
<div class="page">

    <div class="page-title-strip">
        Le Modèle de Bulletin Officiel <span>Conforme aux Exigences MINESEC</span>
    </div>

    <!-- MOCKUP VISUEL DU BULLETIN -->
    <div class="mockup-bulletin">
        <div class="watermark-specimen">SPÉCIMEN OFFICIEL</div>

        <table class="mockup-header-table">
            <tr>
                <td style="width:40%; text-align:left;">
                    <strong style="color:#0f172a;">RÉPUBLIQUE DU CAMEROUN</strong><br>
                    <span style="font-size:5.5pt; color:#64748b;">Paix – Travail – Patrie</span><br>
                    <span style="font-size:5.8pt; font-weight:bold;">MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES</span>
                </td>
                <td style="width:20%; text-align:center;">
                    <div style="display:inline-block; border:1px solid #059669; border-radius:4px; padding:1mm 2mm; font-size:6pt; font-weight:bold; color:#059669;">
                        LOGO ÉCOLE
                    </div>
                </td>
                <td style="width:40%; text-align:right;">
                    <strong style="color:#0f172a;">REPUBLIC OF CAMEROON</strong><br>
                    <span style="font-size:5.5pt; color:#64748b;">Peace – Work – Fatherland</span><br>
                    <span style="font-size:5.8pt; font-weight:bold;">COMPLEXE SCOLAIRE BILINGUE</span>
                </td>
            </tr>
        </table>

        <!-- IDENTITÉ DE L'ÉLÈVE -->
        <table style="width:100%; font-size:6.5pt; border:0.5px solid #cbd5e1; background:#f8fafc; margin-bottom:2mm; border-collapse:collapse;">
            <tr>
                <td style="padding:1mm 1.5mm;"><strong>Nom :</strong> NDONGO MARIE CLAIRE (F)</td>
                <td style="padding:1mm 1.5mm;"><strong>Classe :</strong> 5ème A (46 élèves)</td>
                <td style="padding:1mm 1.5mm;"><strong>Matricule :</strong> 25MC0412</td>
                <td style="padding:1mm 1.5mm; text-align:right; font-weight:bold; color:#059669;">1er TRIMESTRE</td>
            </tr>
        </table>

        <!-- EXTRAIT DES NOTES -->
        <table class="mini-notes-table">
            <tr>
                <th style="width:28%; text-align:left;">Matières</th>
                <th style="width:9%;">Éval 1</th>
                <th style="width:9%;">Éval 2</th>
                <th style="width:10%;">Moyenne</th>
                <th style="width:7%;">Coef</th>
                <th style="width:10%;">Total</th>
                <th style="width:15%;">Appréciation</th>
                <th style="width:12%;">Enseignant</th>
            </tr>
            <tr style="background:#f1f5f9; font-weight:bold; text-align:left;">
                <td colspan="8" style="padding:0.8mm; color:#0f172a;">PREMIER GROUPE (SCIENCES &amp; LANGUES)</td>
            </tr>
            <tr>
                <td style="text-align:left; font-weight:bold;">Mathématiques</td>
                <td>15.00</td>
                <td>14.00</td>
                <td style="font-weight:bold; color:#059669;">14.50</td>
                <td>4</td>
                <td>58.00</td>
                <td style="font-weight:bold; color:#059669;">Acquis</td>
                <td style="font-size:5.5pt;">M. FOUDA</td>
            </tr>
            <tr>
                <td style="text-align:left; font-weight:bold;">Français / Expression</td>
                <td>13.50</td>
                <td>12.00</td>
                <td style="font-weight:bold; color:#059669;">12.75</td>
                <td>5</td>
                <td>63.75</td>
                <td style="font-weight:bold; color:#059669;">Acquis</td>
                <td style="font-size:5.5pt;">Mme BELLA</td>
            </tr>
            <tr>
                <td style="text-align:left; font-weight:bold;">Anglais / English</td>
                <td>14.00</td>
                <td>15.50</td>
                <td style="font-weight:bold; color:#059669;">14.75</td>
                <td>3</td>
                <td>44.25</td>
                <td style="font-weight:bold; color:#059669;">Acquis</td>
                <td style="font-size:5.5pt;">Mr. JOHN</td>
            </tr>
            <tr style="background:#e2e8f0; font-weight:900;">
                <td colspan="4" style="text-align:left; padding:1.2mm;">RÉSULTAT TRIMESTRIEL GÉNÉRAL</td>
                <td>24</td>
                <td>346.50</td>
                <td colspan="2" style="font-size:7.5pt; color:#059669;">14.43 / 20 — 3e / 46 (Tableau d'Honneur)</td>
            </tr>
        </table>

        <!-- FOOTER DISCIPLINE & VISA -->
        <table style="width:100%; font-size:5.8pt; border-collapse:collapse; margin-top:1.5mm;">
            <tr>
                <td style="width:60%; border:0.5px solid #cbd5e1; padding:1mm; background:#fafafa;">
                    <strong>Discipline :</strong> Absences justifiées : 0h | Non justifiées : 0h | Conduite : <strong>Très Bonne</strong>
                </td>
                <td style="width:40%; text-align:center; border:0.5px solid #cbd5e1; padding:1mm;">
                    <strong>Le Chef d'Établissement</strong><br>
                    <span style="font-size:5pt; color:#64748b;">(Visa, signature &amp; cachet officiel)</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- GRILLE TARIFAIRE CHOC -->
    <table class="pricing-grid">
        <tr>
            <!-- OFFRE SPÉCIALE 5 PREMIÈRES ÉCOLES -->
            <td class="price-box-promo">
                <div class="price-badge-hot">★ PROMOTION LANCEMENT ★</div>
                <div style="font-size:9pt; font-weight:900; color:#0f172a; text-transform:uppercase;">5 Premières Écoles</div>
                <div class="price-number">100 000 F</div>
                <div style="font-size:7pt; color:#059669; font-weight:bold;">PAR AN — TOUT INCLUS</div>

                <div style="margin-top:2.5mm; font-size:6.8pt; text-align:left; line-height:1.5; color:#334155;">
                    ✔ <strong>Nombre d'élèves et de classes illimité</strong><br>
                    ✔ Paramétrage et formation sur site offerts<br>
                    ✔ Accompagnement technique prioritaire 7j/7<br>
                    ✔ <strong>Paiement échelonné possible</strong> (en 2 tranches)
                </div>
            </td>

            <!-- TARIF NORMAL -->
            <td class="price-box-standard">
                <div style="font-size:6.5pt; font-weight:bold; color:#64748b; text-transform:uppercase; margin-bottom:1mm;">Tarif Réglementaire</div>
                <div style="font-size:9pt; font-weight:900; color:#475569; text-transform:uppercase;">Après les 5 Écoles</div>
                <div class="price-number-standard">200 000 F</div>
                <div style="font-size:7pt; color:#64748b; font-weight:bold;">PAR AN POUR L'ÉTABLISSEMENT</div>

                <div style="margin-top:2.5mm; font-size:6.8pt; text-align:left; line-height:1.5; color:#64748b;">
                    • Accès complet à toutes les fonctionnalités<br>
                    • Génération illimitée des bulletins et bilans<br>
                    • Mises à jour MINESEC incluses<br>
                    • Support standard
                </div>
            </td>
        </tr>
    </table>

    <!-- BANDEAU DE CONTACT DIRECT & DÉMO -->
    <div class="contact-box">
        <table class="contact-table">
            <tr>
                <td style="width:62%; vertical-align:middle;">
                    <div class="contact-cta">Réservez Votre Démo Gratuite Dès Aujourd'hui !</div>
                    <div class="contact-sub">
                        Nous venons dans votre établissement pour une démonstration en direct de 20 minutes avec votre équipe de direction.
                    </div>
                </td>
                <td style="width:38%; text-align:right; vertical-align:middle;">
                    <div class="contact-phone-badge">
                        📞 679 54 35 84
                    </div>
                    <div style="font-size:7.5pt; color:#a7f3d0; margin-top:1.5mm; font-weight:bold;">
                        WhatsApp / Appels 7j/7
                    </div>
                    <div style="font-size:7pt; color:#93c5fd; margin-top:0.5mm;">
                        Plateforme : <strong>mocase.alwaysdata.net</strong>
                    </div>
                </td>
            </tr>
        </table>
    </div>

</div>

</body>
</html>
