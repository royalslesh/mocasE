<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>SLAH MOCAS — Digitalisation & Gestion Scolaire Intelligente</title>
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
        background-color: #0b1329;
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

    /* ── ARRIÈRE-PLAN DIGITALISATION (TECH MESH & PARTICULES) ── */
    .digital-bg-layer {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 0;
        pointer-events: none;
        opacity: 0.04;
        background-image: 
            radial-gradient(#059669 1px, transparent 1px), 
            radial-gradient(#0284c7 1px, #ffffff 1px);
        background-size: 20px 20px;
        background-position: 0 0, 10px 10px;
    }

    .content-layer {
        position: relative;
        z-index: 1;
    }

    /* ── HERO HEADER NOUVELLE GÉNÉRATION ── */
    .hero-header {
        background: linear-gradient(135deg, #091e3a 0%, #064e3b 50%, #0284c7 100%);
        border-radius: 14px;
        padding: 7mm 9mm;
        color: #ffffff;
        margin-bottom: 5mm;
        position: relative;
        box-shadow: 0 6px 20px rgba(2, 132, 199, 0.25);
    }
    .hero-table {
        width: 100%;
        border-collapse: collapse;
    }
    .hero-title {
        font-size: 26pt;
        font-weight: 900;
        letter-spacing: -1px;
        line-height: 1.05;
        color: #ffffff;
    }
    .hero-title span {
        color: #38bdf8;
    }
    .hero-tagline {
        font-size: 8.5pt;
        font-weight: 800;
        color: #6ee7b7;
        text-transform: uppercase;
        letter-spacing: 2px;
        margin-top: 1.5mm;
    }
    .hero-badge-box {
        text-align: right;
        vertical-align: middle;
    }
    .badge-digital-pulse {
        display: inline-block;
        background: rgba(255, 255, 255, 0.15);
        color: #ffffff;
        padding: 3mm 4.5mm;
        border-radius: 10px;
        font-size: 8pt;
        font-weight: 900;
        text-transform: uppercase;
        border: 1.5px solid #38bdf8;
        line-height: 1.25;
        text-align: center;
    }

    /* ── BANNIÈRE OFFRE CHOC 100 000 FCFA ── */
    .promo-banner {
        background: linear-gradient(90deg, #dc2626 0%, #ea580c 50%, #f59e0b 100%);
        color: #ffffff;
        border-radius: 10px;
        padding: 3.5mm 6mm;
        margin-bottom: 5mm;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
    }
    .promo-table {
        width: 100%;
        border-collapse: collapse;
    }
    .promo-title {
        font-size: 11.5pt;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .promo-sub {
        font-size: 7.2pt;
        color: #fff7ed;
        margin-top: 0.5mm;
    }
    .promo-price-tag {
        text-align: right;
        vertical-align: middle;
    }
    .promo-old-price {
        font-size: 8pt;
        text-decoration: line-through;
        color: #fecaca;
        font-weight: bold;
    }
    .promo-new-price {
        font-size: 17pt;
        font-weight: 900;
        color: #ffffff;
        line-height: 1;
    }

    /* ── BANDEAU ILLUSTRÉ DE LA DIGITALISATION ── */
    .digital-showcase-box {
        background: linear-gradient(135deg, #f0fdf4 0%, #e0f2fe 100%);
        border: 1.5px solid #bae6fd;
        border-radius: 12px;
        padding: 5mm 6mm;
        margin-bottom: 5mm;
    }
    .showcase-table {
        width: 100%;
        border-collapse: collapse;
    }
    .showcase-text-col {
        width: 62%;
        vertical-align: middle;
    }
    .showcase-art-col {
        width: 38%;
        text-align: center;
        vertical-align: middle;
    }
    .showcase-headline {
        font-size: 12pt;
        font-weight: 900;
        color: #0f172a;
        line-height: 1.2;
        margin-bottom: 1.5mm;
    }
    .showcase-headline span {
        color: #0284c7;
    }
    .showcase-desc {
        font-size: 7.2pt;
        color: #334155;
        line-height: 1.45;
    }

    /* DIAGRAMME VISUEL CONNECTÉ (TABLETTE / CLOUD) */
    .device-hub-graphic {
        background: #0f172a;
        border-radius: 10px;
        padding: 3mm;
        color: #ffffff;
        text-align: center;
        border: 2px solid #38bdf8;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }
    .device-screen-bar {
        font-size: 6pt;
        font-weight: 900;
        color: #38bdf8;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 1.5mm;
    }
    .device-icons-grid {
        display: table;
        width: 100%;
    }
    .device-icon-item {
        display: table-cell;
        font-size: 7pt;
        font-weight: bold;
        padding: 1.5mm;
        background: rgba(255,255,255,0.08);
        border-radius: 6px;
        margin: 0.5mm;
    }

    /* ── CARTES DES MODULES MODERNES ── */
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
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }
    .pillar-icon-bubble {
        display: inline-block;
        width: 7.5mm;
        height: 7.5mm;
        line-height: 7.5mm;
        border-radius: 8px;
        text-align: center;
        font-size: 10pt;
        color: #ffffff;
        margin-right: 2.5mm;
        vertical-align: middle;
    }
    .grad-emerald { background: linear-gradient(135deg, #059669, #10b981); }
    .grad-cyan    { background: linear-gradient(135deg, #0284c7, #38bdf8); }
    .grad-amber   { background: linear-gradient(135deg, #d97706, #f59e0b); }
    .grad-indigo  { background: linear-gradient(135deg, #4f46e5, #818cf8); }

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
        line-height: 1.45;
        margin-top: 1.5mm;
    }

    /* ── STATS RAPIDES ── */
    .stats-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 2.5mm;
        margin-bottom: 5mm;
    }
    .stat-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 2.5mm 3.5mm;
        text-align: center;
        width: 25%;
    }
    .stat-number {
        font-size: 13pt;
        font-weight: 900;
        color: #0284c7;
        line-height: 1.1;
    }
    .stat-label {
        font-size: 6.3pt;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        margin-top: 0.5mm;
    }

    /* ── FOOTER PAGE 1 ── */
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

    /* ── PAGE 2 STYLES : ÉCOSYSTÈME DIGITAL & TARIFS ── */
    .page-title-strip {
        background: linear-gradient(90deg, #091e3a 0%, #0f172a 100%);
        color: #ffffff;
        border-radius: 10px;
        padding: 3.5mm 5mm;
        font-size: 11pt;
        font-weight: 900;
        text-transform: uppercase;
        margin-bottom: 4mm;
        letter-spacing: 0.5px;
    }
    .page-title-strip span {
        color: #38bdf8;
    }

    /* ── MATRICE VISUELLE DE L'ÉCOLE DIGITALE ── */
    .ecosystem-box {
        background: #ffffff;
        border: 2px solid #0284c7;
        border-radius: 12px;
        padding: 4.5mm 5mm;
        margin-bottom: 5mm;
        box-shadow: 0 4px 15px rgba(2, 132, 199, 0.08);
    }
    .eco-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 2mm;
    }
    .eco-item {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 3mm 3.5mm;
        width: 33.33%;
        vertical-align: top;
    }
    .eco-item-title {
        font-size: 8pt;
        font-weight: 900;
        color: #0f172a;
        margin-bottom: 1mm;
    }
    .eco-item-desc {
        font-size: 6.8pt;
        color: #64748b;
        line-height: 1.35;
    }

    /* ── GRILLE TARIFAIRE ── */
    .pricing-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 3mm;
        margin-bottom: 5mm;
    }
    .price-box-promo {
        background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 100%);
        border: 2px solid #059669;
        border-radius: 12px;
        padding: 4.5mm 5mm;
        vertical-align: top;
        width: 50%;
        text-align: center;
        box-shadow: 0 4px 15px rgba(5, 150, 105, 0.15);
    }
    .price-box-standard {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 4.5mm 5mm;
        vertical-align: top;
        width: 50%;
        text-align: center;
    }
    .price-badge-hot {
        background: #dc2626;
        color: #ffffff;
        font-size: 6.8pt;
        font-weight: 900;
        text-transform: uppercase;
        padding: 1mm 3.5mm;
        border-radius: 20px;
        display: inline-block;
        margin-bottom: 1.5mm;
    }
    .price-number {
        font-size: 22pt;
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
        background: linear-gradient(135deg, #091e3a 0%, #0f172a 100%);
        color: #ffffff;
        border-radius: 12px;
        padding: 5mm 6mm;
        box-shadow: 0 6px 20px rgba(9, 30, 58, 0.35);
        border: 1px solid rgba(56, 189, 248, 0.3);
    }
    .contact-table {
        width: 100%;
        border-collapse: collapse;
    }
    .contact-cta {
        font-size: 11pt;
        font-weight: 900;
        color: #38bdf8;
        text-transform: uppercase;
        line-height: 1.2;
    }
    .contact-cta-sub {
        font-size: 7.2pt;
        color: #cbd5e1;
        margin-top: 1mm;
    }
    .contact-phone-badge {
        background: #10b981;
        color: #ffffff;
        padding: 2.5mm 4.5mm;
        border-radius: 8px;
        font-size: 12pt;
        font-weight: 900;
        display: inline-block;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.4);
    }
</style>
</head>
<body>

<!-- ═══════════════════════════════════════════════════════════════ -->
<!-- ── PAGE 1 (RECTO) : DIGITALISATION DE LA GESTION SCOLAIRE ──── -->
<!-- ═══════════════════════════════════════════════════════════════ -->
<div class="page">
    <div class="digital-bg-layer"></div>

    <div class="content-layer">
        <!-- HERO HEADER -->
        <div class="hero-header">
            <table class="hero-table">
                <tr>
                    <td style="width:68%;">
                        <div class="hero-title">SLAH <span>MOCAS</span></div>
                        <div class="hero-tagline">Plateforme Cloud de Digitalisation Scolaire</div>
                    </td>
                    <td class="hero-badge-box">
                        <div class="badge-digital-pulse">
                            ⚡ SMART CAMPUS<br>
                            100% NUMÉRIQUE & CLOUD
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
                        <div class="promo-sub">Réservé EXCLUSIVEMENT aux <strong>5 premiers établissements partenaires</strong> !</div>
                    </td>
                    <td class="promo-price-tag">
                        <div class="promo-old-price">200 000 FCFA</div>
                        <div class="promo-new-price">100 000 F <span style="font-size:8.5pt; color:#ffffff;">/ AN</span></div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- BANDEAU VISUEL DIGITALISATION -->
        <div class="digital-showcase-box">
            <table class="showcase-table">
                <tr>
                    <td class="showcase-text-col">
                        <div class="showcase-headline">Transformez Votre Établissement en <span>Campus Connecté</span></div>
                        <div class="showcase-desc">
                            Fini les fiches de notes égarées, les calculs manuels et les files d'attente à la scolarité. <strong>SLAH MOCAS centralise toute la vie de votre établissement</strong> sur une plateforme accessible en temps réel sur smartphone, tablette et ordinateur.
                        </div>
                    </td>
                    <td class="showcase-art-col">
                        <div class="device-hub-graphic">
                            <div class="device-screen-bar">📱 ECOLE CONNECTEE</div>
                            <div class="device-icons-grid">
                                <div class="device-icon-item">📊 Notes</div>
                                <div class="device-icon-item">💰 Caisse</div>
                                <div class="device-icon-item">🛡️ Équipe</div>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- 4 CHIFFRES CLÉS RAPIDES -->
        <table class="stats-table">
            <tr>
                <td class="stat-card">
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Zéro Papier Inutile</div>
                </td>
                <td class="stat-card">
                    <div class="stat-number">Temps Réel</div>
                    <div class="stat-label">Suivi Financier</div>
                </td>
                <td class="stat-card">
                    <div class="stat-number">Anti-Fraude</div>
                    <div class="stat-label">Verrouillage Notes</div>
                </td>
                <td class="stat-card">
                    <div class="stat-number">24h / 7j</div>
                    <div class="stat-label">Cloud Sécurisé</div>
                </td>
            </tr>
        </table>

        <!-- LES 4 PILIERS DE LA DIGITALISATION -->
        <table class="pillars-table">
            <tr>
                <td class="pillar-card">
                    <div>
                        <span class="pillar-icon-bubble grad-cyan">💻</span>
                        <span class="pillar-title">Gestion Pédagogique Digitale</span>
                    </div>
                    <div class="pillar-text">
                        Saisie des notes décentralisée par les enseignants depuis leur smartphone. Calculs automatiques instantanés des moyennes générales, classements et bilans sans aucune erreur humaine.
                    </div>
                </td>

                <td class="pillar-card">
                    <div>
                        <span class="pillar-icon-bubble grad-emerald">💳</span>
                        <span class="pillar-title">Caisse & Frais de Scolarité</span>
                    </div>
                    <div class="pillar-text">
                        Encaissement instantané des tranches scolaires, génération de reçus électroniques et contrôle total des impayés. Le Chef d'Établissement suit l'état financier en un clin d'œil.
                    </div>
                </td>
            </tr>
            <tr>
                <td class="pillar-card">
                    <div>
                        <span class="pillar-icon-bubble grad-amber">👥</span>
                        <span class="pillar-title">Contrôle des Accès & Rôles</span>
                    </div>
                    <div class="pillar-text">
                        Chaque collaborateur (Proviseur, Censeur, Surveillant, Enseignant, Comptable) dispose d'un espace cloisonné. Vos données scolaires sont ultra-protégées contre les fuites et modifications douteuses.
                    </div>
                </td>

                <td class="pillar-card">
                    <div>
                        <span class="pillar-icon-bubble grad-indigo">📲</span>
                        <span class="pillar-title">Portail Numérique & Suivi</span>
                    </div>
                    <div class="pillar-text">
                        Suivi des présences, absences et conduite des élèves en temps réel. Clôture des trimestres en quelques heures au lieu de plusieurs semaines de stress.
                    </div>
                </td>
            </tr>
        </table>

        <div class="footer-note">
            SLAH MOCAS Éducation Tech • La solution Cloud intelligente pour les établissements modernes d'Afrique
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════ -->
<!-- ── PAGE 2 (VERSO) : ÉCOSYSTÈME, TARIFS CHOC & CONTACT ──────── -->
<!-- ═══════════════════════════════════════════════════════════════ -->
<div class="page">
    <div class="digital-bg-layer"></div>

    <div class="content-layer">
        <div class="page-title-strip">
            L'Écosystème Digital Complet <span>de Votre Établissement</span>
        </div>

        <!-- MATRICE VISUELLE DES 6 MODULES CONNECTÉS -->
        <div class="ecosystem-box">
            <table class="eco-table">
                <tr>
                    <td class="eco-item">
                        <div class="eco-item-title">📋 1. Fiches & Bulletins</div>
                        <div class="eco-item-desc">Édition instantanée de tous les états et bilans numériques prêts à imprimer ou à exporter en PDF haute définition.</div>
                    </td>
                    <td class="eco-item">
                        <div class="eco-item-title">⏱ 2. Délais & Échéances</div>
                        <div class="eco-item-desc">Verrouillage automatique des dates de saisie pour imposer la ponctualité aux équipes pédagogiques.</div>
                    </td>
                    <td class="eco-item">
                        <div class="eco-item-title">📊 3. Tableaux de Bord</div>
                        <div class="eco-item-desc">Statistiques en direct sur les performances académiques, les taux de réussite et les ratios par matière.</div>
                    </td>
                </tr>
                <tr>
                    <td class="eco-item">
                        <div class="eco-item-title">💰 4. Trésorerie & Recettes</div>
                        <div class="eco-item-desc">Journal de caisse certifié, suivi des versements et traçabilité absolue des entrées financières.</div>
                    </td>
                    <td class="eco-item">
                        <div class="eco-item-title">🛡️ 5. Sauvegarde Cloud</div>
                        <div class="eco-item-desc">Toutes vos archives scolaires sauvegardées quotidiennement. Aucune perte en cas de panne de PC ou virus.</div>
                    </td>
                    <td class="eco-item">
                        <div class="eco-item-title">🤝 6. Support Dédié 7j/7</div>
                        <div class="eco-item-desc">Accompagnement personnalisé et formation sur site de vos équipes pour une prise en main immédiate.</div>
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
                    <div style="font-size:9.5pt; font-weight:900; color:#0f172a; text-transform:uppercase;">5 Premières Écoles</div>
                    <div class="price-number">100 000 F</div>
                    <div style="font-size:7pt; color:#059669; font-weight:bold;">PAR AN — ACCÈS ILLIMITÉ</div>

                    <div style="margin-top:2.5mm; font-size:6.8pt; text-align:left; line-height:1.55; color:#334155;">
                        ✔ <strong>Nombre d'élèves et de classes 100% illimité</strong><br>
                        ✔ Paramétrage complet de votre établissement offert<br>
                        ✔ Formation de votre équipe de direction incluse<br>
                        ✔ <strong>Paiement flexible en 2 tranches accordé</strong>
                    </div>
                </td>

                <!-- TARIF NORMAL -->
                <td class="price-box-standard">
                    <div style="font-size:6.5pt; font-weight:bold; color:#64748b; text-transform:uppercase; margin-bottom:1mm;">Tarif Standard Régulier</div>
                    <div style="font-size:9.5pt; font-weight:900; color:#475569; text-transform:uppercase;">Après les 5 Écoles</div>
                    <div class="price-number-standard">200 000 F</div>
                    <div style="font-size:7pt; color:#64748b; font-weight:bold;">PAR AN POUR L'ÉTABLISSEMENT</div>

                    <div style="margin-top:2.5mm; font-size:6.8pt; text-align:left; line-height:1.55; color:#64748b;">
                        • Accès complet à l'ensemble des modules<br>
                        • Génération illimitée des états et bilans<br>
                        • Sauvegardes Cloud sécurisées<br>
                        • Assistance technique continue
                    </div>
                </td>
            </tr>
        </table>

        <!-- BANDEAU CONTACT DIRECT & DÉMONSTRATION -->
        <div class="contact-box">
            <table class="contact-table">
                <tr>
                    <td style="width:62%; vertical-align:middle;">
                        <div class="contact-cta">Digitalisez Votre Établissement Dès Aujourd'hui !</div>
                        <div class="contact-sub">
                            Contactez-nous pour une démonstration sur mesure de 20 minutes avec votre équipe de direction.
                        </div>
                    </td>
                    <td style="width:38%; text-align:right; vertical-align:middle;">
                        <div class="contact-phone-badge">
                            📞 679 54 35 84
                        </div>
                        <div style="font-size:7.5pt; color:#a7f3d0; margin-top:1.5mm; font-weight:bold;">
                            WhatsApp / Appels directs 7j/7
                        </div>
                        <div style="font-size:7pt; color:#93c5fd; margin-top:0.5mm;">
                            Plateforme en ligne : <strong>mocase.alwaysdata.net</strong>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

    </div>
</div>

</body>
</html>
