# 🎓 SLAH MOCAS — Dossier Stratégique & Documentation Complète

> **Plateforme Intégrée de Gestion Académique, Administrative, Financière & Portail d'Excellence**  
> *Conforme aux normes du Ministère des Enseignements Secondaires (MINESEC - Cameroun)*  
> **Auteur & Concepteur :** Rayan Ngoula

---

## 🌟 1. Vision & Proposition de Valeur

**SLAH MOCAS** est une solution complète conçue pour numériser, moderniser, sécuriser et rentabiliser l'écosystème scolaire africain (collèges, lycées et instituts privés d'enseignement général et technique).  
Elle allie la rigueur réglementaire officielle du MINESEC à une expérience utilisateur moderne :

- **Pour les Fondateurs & Proviseurs** : Pilotage stratégique, traçabilité absolue des notes et des flux financiers, maîtrise des tarifs scolaires, délibérations annuelles et rayonnement de l'établissement grâce à une vitrine publique 3D.
- **Pour l'Économe / Comptable** : Guichet d'encaissement temps réel, calculs déductifs automatiques, émission de quittances certifiées avec signature physique, détection et rectification des versements avec motif d'audit, et état de recouvrement filtrable (Soldés, Avances, Non acquittés).
- **Pour les Censeurs & Vice-Principaux** : Automatisation intégrale des bulletins séquentiels et trimestriels, feuilles d'appel OMR papier avec scan photo smartphone, gestion des emplois du temps et discipline instantanée.
- **Pour les Enseignants** : Saisie ultra-fluide des notes avec sauvegardes sécurisées, dérogations de délais et alertes automatiques.
- **Pour les Parents & Élèves** : Consultation des bulletins certifiés en ligne sans friction ni création obligatoire de compte, grâce au matricule sécurisé.

---

## 🏗️ 2. Architecture Technique & Sécurité

### Stack Technologique
- **Backend** : Laravel 12 / PHP 8.3 — Architecture MVC modulaire, Eloquent ORM, transactions SQL atomiques et intégrité référentielle stricte.
- **Frontend** : React 18, Inertia.js, Tailwind CSS — Single Page Application (SPA) ultra-rapide sans rechargement de page.
- **Moteur PDF & Rapports** : DomPDF vectoriel calibré sur les grilles officielles A4 et A5 (Bulletins Séquentiels, Bulletins Trimestriels, Reçus de Caisse, Fiches OMR, États Financiers).
- **Média & Cloud** : Intégration Cloudinary & Stockage local pour les logos et photos d'élèves.

### Bouclier de Sécurité Renforcé & Non-Répudiation
1. **Journal d'Audit Centralisé (`audit_logs`)** :
   - Traçabilité horodatée à la seconde près de chaque opération sensible (création/rectification de paiement, saisie de note, inscription, modification de tarif).
   - Enregistrement systématique de l'identité de l'auteur (nom + rôle snapshot), adresse IP, description claire et snapshot différentiel (`old_values` vs `new_values`).
2. **Cloisonnement Strict des Accès** :
   - **Enseignants** : Accès à l'historique formellement interdit.
   - **Comptable** : Accès limité aux flux financiers de caisse.
   - **Censeurs** : Accès limité aux évaluations et aux mouvements d'élèves.
   - **Direction Générale (Proviseur & Vice-Principal)** : Accès total et universel à l'ensemble du journal.
   - **Détection des profils inconnus** : Rejet immédiat de toute action suspecte (`HTTP 403`) et enregistrement d'une alerte d'intrusion dans l'audit.
3. **WAF Applicatif (`AntiIntrusionFirewall`)** :
   - Filtrage préventif des injections SQL (`UNION SELECT`, `SLEEP()`, `BENCHMARK()`).
   - Blocage des traversées de répertoires (*Path Traversal* : `../../etc/passwd`, flux PHP).
   - Protection contre l'exécution de code à distance (*RCE* : `system`, `eval`, `shell_exec`).
   - Détection et rejet automatique des sondes de vulnérabilités (`.env`, `.git`, `phpinfo`, `wp-login`).
4. **Isolation Étanche Multi-Établissements (`EnsureSchoolIsolation`)** :
   - Garantie absolue qu'aucun acteur d'un établissement ne puisse accéder aux données ou élèves d'un autre campus.
5. **Protection En-têtes HTTP de Niveau Bancaire (`SecurityHeaders`)** :
   - `HSTS` strict avec `preload` (HTTPS forcé).
   - `Content-Security-Policy` (CSP) rigide et `X-Frame-Options: SAMEORIGIN` (anti-clickjacking).

---

## ⚙️ 3. Modules Métiers Clés

```
┌────────────────────────────────────────────────────────────────────────┐
│                        ÉCOSYSTÈME SLAH MOCAS                           │
├───────────────────┬───────────────────┬────────────────────────────────┤
│ 🏫 Portail Public │ 📊 Vie Scolaire   │ 💰 Finances & Scolarité        │
├───────────────────┼───────────────────┼────────────────────────────────┤
│ • Vitrine 3D      │ • Bulletins A4    │ • Tarifs Direction Seule       │
│ • Modal Classes   │ • Conseil Classe  │ • Guichet Caisse Auto          │
│ • Bulletin Parent │ • Exports CSV/XLS │ • Reçus A5 Signature Physique  │
│ • Matières Net    │ • Emplois Temps   │ • Rectification avec Motif     │
│ • Tableau Honneur │ • Fiche Appel OMR │ • État Recouvrement Filtrable  │
├───────────────────┴───────────────────┴────────────────────────────────┤
│ 🛡️ Audit Trail & Non-Répudiation : Horodatage, Diff Avant/Après & Alertes│
└────────────────────────────────────────────────────────────────────────┘
```

### A. Finances & Scolarité : Du Tarif au Recouvrement
1. **Fixation Exclusive des Tarifs** :
   Seul le Proviseur paramètre les montants exigibles par classe (Inscription, Tranches 1/2/3, APEE, Annexes).
2. **Guichet de Caisse Temps Réel** :
   Recherche instantanée de l'élève par nom ou matricule, déduction immédiate de la somme versée, recalcul automatique du reste à payer et bascule dynamique du statut financier (`non_inscrit` ➔ `partiel` ➔ `inscrit` ➔ `solde`).
3. **Reçus Officiels A5 Imprimables Automatiquement** :
   Quittance générée à la validation avec montant en chiffres et en lettres, cumul déjà versé, solde restant, et cadre officiel réservé pour la **signature manuscrite et le cachet de l'Économe**.
4. **Rectification Traçable** :
   Possibilité de corriger un paiement erroné en renseignant obligatoirement un motif d'audit, avec recalcul immédiat des totaux de l'élève.
5. **État de Recouvrement** :
   Filtrage des élèves (Non acquittés, Avances, Soldés) et export imprimable A4 paysage avec signature de fin de page.

### B. La Fiche d'Appel Hybride OMR (Numérique & Papier)
1. **Impression de la Fiche Quotidienne** :
   Générée pour chaque classe selon l'emploi du temps du jour avec mires optiques aux 4 coins et cases calibrées `[ P ]` (Présent) et `[ A ]` (Absent).
2. **Scan / Photo Intelligent Smartphone** :
   Le surveillant photographie la fiche remplie au stylo ; le système analyse les cases et pré-remplit la grille en 1 seconde.
3. **Intégration Directe au Bulletin** :
   Les heures d'absence sont immédiatement décomptées dans les bilans périodiques officiels.

### C. Espace Bulletins & Portail Parents
- Accès public direct via le **Matricule Unique**.
- Téléchargement du **PDF Certifié Séquentiel** prêt pour impression ou conservation numérique.
- Respect strict de la confidentialité (masquage des coefficients dans la vitrine publique, affichage sur le bulletin certifié uniquement).

---

## 📢 4. Positionnement B2B & Argumentaire Commercial

### Les 5 Arguments Massues pour Convaincre un Proviseur ou Fondateur
1. **Zéro Évasion Financière** : Chaque franc versé fait l'objet d'un reçu séquentiel infalsifiable et tout ajustement est scellé dans le journal d'audit.
2. **Recouvrement Accéléré** : En 1 clic, le Proviseur identifie les élèves non acquittés ou avec avance pour relancer les familles à bonne date.
3. **Crédibilité & Prestige de l'Établissement** : Vitrine 3D moderne en ligne, bulletins impeccables conformes au MINESEC, reçus bilingues aux normes nationales.
4. **Gain de Temps Administratif** : Finies les longues heures de saisie manuelle des feuilles d'appel et de calcul des moyennes.
5. **Tarif SaaS le Plus Compétitif du Marché** : 200 000 FCFA / an avec échéancier échelonné sans interruption d'activité.

---
*Documentation Stratégique SLAH MOCAS — Propriété de Rayan Ngoula.*
