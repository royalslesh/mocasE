# 🎓 SLAH MOCAS — Système Intégré de Gestion Scolaire & Portail d'Excellence

> **Plateforme SaaS de Gestion Académique, Administrative, Financière & Vie Scolaire**  
> *Conforme aux normes officielles du Ministère des Enseignements Secondaires (MINESEC - Cameroun)*  
> **Concepteur & Auteur :** Rayan Ngoula  
> **Déploiement en Production :** [https://mocase.alwaysdata.net](https://mocase.alwaysdata.net)

---

## 🌟 Vue d'Ensemble

**SLAH MOCAS** est une plateforme moderne et sécurisée spécialement calibrée pour les collèges, lycées et instituts privés du Cameroun et d'Afrique francophone.  
Elle remplace les fichiers Excel dispersés et les logiciels obsolètes par une solution web intégrée, rapide et infalsifiable.

---

## 🚀 Fonctionnalités Majeures

### 💰 1. Finances, Scolarité & Caisse
- **Fixation Exclusive des Tarifs (Direction seule)** : Seul le Proviseur / Principal définit les montants exigibles par classe (Inscription, Tranches 1/2/3, APEE, Annexes).
- **Guichet d'Encaissement en Temps Réel** : Recherche instantanée de l'élève par nom ou matricule, déduction automatique de la somme versée, recalcul immédiat du reste à payer.
- **Statuts Financiers Automatiques** : Bascule dynamique `non_inscrit` (0 FCFA versé) ➔ `partiel` (avance) ➔ `inscrit` (seuil atteint) ➔ `solde` (100% payé).
- **Reçus Officiels A5 Imprimables** : Quittance séquentielle `REC-YYYY-XXXXX`, montant en chiffres et en lettres, cumul déjà versé, solde restant, et zone pour **signature manuscrite et cachet officiel de l'Économe**.
- **Rectification Sécurisée avec Motif** : Possibilité de corriger une saisie avec motif obligatoire consigné dans l'audit et recalcul atomique des totaux de l'élève.
- **État Financier & Recouvrement** : Filtrage interactif (Tous, Non acquittés, Avance, Soldés) et export imprimable A4 paysage avec signature de l'économe.

### 🛡️ 2. Audit Trail & Non-Répudiation Poussé
- **Table d'Audit Centralisée (`audit_logs`)** : Horodatage précis à la seconde, nom de l'auteur, rôle snapshot, adresse IP, action précise et **snapshot comparatif des données avant/après (`old_values` vs `new_values`)**.
- **Sécurité & Détection des Profils Inconnus** : Rejet immédiat de toute tentative non autorisée (`HTTP 403 Forbidden`) et inscription d'une alerte de sécurité.
- **Cloisonnement Strict** :
  - **Enseignants** : Accès à l'historique strictement interdit.
  - **Comptable** : Accès limité aux opérations financières de caisse.
  - **Censeurs** : Accès limité aux notes et aux inscriptions d'élèves.
  - **Proviseur & Vice-Principal** : Accès universel et complet à l'ensemble du journal.
- **Codes Couleur Professionnels** : Vert (Finance), Ambre (Notes & Rectifications), Bleu (Inscriptions), Rose/Rouge (Alertes Sécurité), Violet (Configuration).

### 📊 3. Vie Scolaire, Bulletins & Pédagogie
- **Bulletins Séquentiels & Trimestriels** : Conformes aux maquettes officielles du MINESEC (coefficients, appréciations, moyennes générales, rangs et conduite).
- **Feuille d'Appel OMR Hybride (Papier & Photo)** : Fiche A4 avec mires optiques aux 4 coins et cases `[ P ]` / `[ A ]`.
- **Scan Photo Smartphone** : Reconnaissance optique des cases cochées par le surveillant en 1 seconde et décompte direct sur le bulletin.
- **Saisie Ultra-Fluide des Notes** : Interface rapide avec navigation au clavier pour les professeurs, dates limites par séquence et demandes de dérogation.
- **Clôture Annuelle & Délibérations** : Calcul automatique des moyennes annuelles, seuils de passage, redoublement ou exclusion.

### 🏫 4. Vitrine Publique 3D & Espace Parents
- **Catalogue des Établissements (`/schools`)** : Cartes 3D interactives avec visites virtuelles et photos des infrastructures.
- **Consultation Publique du Bulletin (`/bulletin/{matricule}`)** : Accès direct pour les parents sans mot de passe requis grâce au matricule officiel, avec téléchargement du PDF certifié.

---

## 🛠️ Stack Technologique

- **Backend** : Laravel 12, PHP 8.3, Eloquent ORM, MySQL
- **Frontend** : React 18, Inertia.js, Tailwind CSS, Vite
- **Moteur PDF** : DomPDF (A4 Portrait/Paysage, A5 Quittance)
- **Hébergement & Déploiement** : Alwaysdata Cloud Linux, Nginx, PHP-FPM, SSH/SCP, Git

---

## 📁 Structure Clé du Projet

```
mocasE/
├── app/
│   ├── Http/Controllers/
│   │   ├── SchoolFeeConfigController.php  # Gestion des tarifs (Proviseur)
│   │   ├── StudentPaymentController.php   # Guichet caisse, reçus, état financier
│   │   ├── AuditLogController.php         # Journal d'audit et non-répudiation
│   │   ├── GradeController.php            # Saisie et contrôle des notes
│   │   ├── StudentController.php          # Inscriptions et gestion des élèves
│   │   └── ExportController.php           # Exports officiels MINESEC
│   ├── Models/
│   │   ├── SchoolFeeConfig.php            # Grille tarifaire par classe
│   │   ├── StudentPayment.php             # Encaissements et reçus
│   │   ├── AuditLog.php                   # Logs de traçabilité
│   │   ├── Eleve.php                      # Modèle élève avec calculs financiers
│   │   └── Classe.php                     # Salles de cours et relations
│   └── Services/
│       ├── AuditLogger.php                # Service de traçabilité non-répudiation
│       └── NumberToWords.php              # Conversion montants en lettres FCFA
├── resources/
│   ├── js/Pages/
│   │   ├── Proviseur/Fees/Index.jsx       # UI Paramétrage des tarifs
│   │   ├── Comptable/Caisse/Index.jsx     # UI Guichet de caisse en temps réel
│   │   ├── Comptable/EtatFinancier/       # UI État de recouvrement filtrable
│   │   └── AuditLogs/Index.jsx            # UI Journal d'audit avec diffs
│   └── views/exports/
│       ├── receipt.blade.php              # Reçu officiel A5 avec signature physique
│       └── etat-financier.blade.php       # Liste financière A4 paysage signable
├── docs/
│   ├── MANUEL_UTILISATION_COMPLET.md      # Guide opérationnel détaillé par rôle
│   └── DOCUMENTATION_ET_MARKETING.md      # Dossier stratégique & commercial B2B
```

---

## 🔒 Sécurité & Intégrité

- **Bouclier Anti-Intrusion (`AntiIntrusionFirewall`)** : Filtrage proactif des injections SQL, XSS, Path Traversal et sondes malveillantes.
- **Isolation Étanche Multi-Écoles (`EnsureSchoolIsolation`)** : Cloisonnement strict des données de chaque établissement scolaire.
- **En-têtes de Sécurité Bancaire (`SecurityHeaders`)** : HSTS strict, CSP, X-Frame-Options SAMEORIGIN.

---

## 📄 Licence & Droits d'Auteur

© 2026-2027 **SLAH MOCAS**. Conçu et développé par **Rayan Ngoula**. Tous droits réservés.  
*Toute reproduction, falsification de quittance ou usage non autorisé est strictement prohibé.*
