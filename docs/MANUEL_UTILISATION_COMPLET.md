# 📘 MANUEL D'UTILISATION OFFICIEL — SLAH MOCAS
### Plateforme Intégrée de Gestion Académique, Administrative, Financière & Vie Scolaire
**Version du Guide :** 2026 / 2027  
**Concepteur & Auteur :** Rayan Ngoula  
**Conformité Institutionnelle :** Ministère des Enseignements Secondaires (MINESEC - Cameroun)  
**Tarif Officiel Homologué :** 200 000 FCFA / an (Paiement échelonné sans interruption)  
**Canal de Règlement Officiel :** MTN Mobile Money au **679 543 584**  

---

## 📑 TABLE DES MATIÈRES

1. [Présentation Générale & Rôles Système](#1-présentation-générale--rôles-système)
2. [Module Finances : Tarifs Scolaires & Frais Exigibles (Direction Seule)](#2-module-finances--tarifs-scolaires--frais-exigibles)
3. [Module Finances : Guichet de Caisse & Encaissements (Économe / Comptable)](#3-module-finances--guichet-de-caisse--encaissements)
4. [Quittances & Reçus Officiels de Caisse (Signature Physique & Cachet)](#4-quittances--reçus-officiels-de-caisse)
5. [Rectification des Versements & Détection d'Erreurs](#5-rectification-des-versements--détection-derreurs)
6. [État Financier Global & Recouvrement (Filtrage Avancé & Export)](#6-état-financier-global--recouvrement)
7. [Système d'Audit Trail, Historique & Non-Répudiation Poussé](#7-système-daudit-trail-historique--non-répudiation)
8. [Espace Visiteur, Parents & Consultation des Bulletins en Ligne](#8-espace-visiteur-parents--consultation-des-bulletins)
9. [Espace Proviseur & Vice-Principal (Direction Générale)](#9-espace-proviseur--vice-principal)
10. [Espace Censeur & Direction des Études](#10-espace-censeur--direction-des-études)
11. [Espace Surveillant Général & Vie Scolaire (Feuille d'Appel OMR & Scan)](#11-espace-surveillant-général--vie-scolaire)
12. [Espace Enseignant & Saisie des Évaluations](#12-espace-enseignant--saisie-des-évaluations)
13. [Règles Métier de la Licence & Procédure MTN MoMo (200 000 FCFA)](#13-règles-métier-de-la-licence--procédure-mtn-momo)

---

## 1. Présentation Générale & Rôles Système

**SLAH MOCAS** organise les prérogatives des acteurs selon le principe du moindre privilège et de la responsabilité individuelle :

| Rôle | Dénomination | Prérogatives Principales | Accès Historique / Audit |
| :--- | :--- | :--- | :--- |
| `super_admin` | Super Administrateur | Supervision multi-établissements, licences, paramètres système | Accès total |
| `proviseur` | Proviseur / Principal / Directeur | Pilotage global, fixation des tarifs scolaires, délibérations, clôture | Accès total |
| `vice_principal`| Vice-Principal / Censeur Général | Adjoint de direction, supervision pédagogique et administrative | Accès total |
| `censeur` | Censeur (par niveau) | Gestion des classes, matières, emplois du temps, suivi des notes | Notes & Inscriptions uniquement |
| `comptable` | Économe / Comptable | Guichet de caisse, encaissements, reçus, état de recouvrement | Finances uniquement |
| `surveillant` | Surveillant Général | Feuilles d'appel OMR, scan d'assiduité, sanctions & discipline | Aucun accès |
| `enseignant` | Enseignant | Saisie des notes, dérogations de délai, consultation de classes | **Aucun accès (strictement interdit)** |
| `etudiant` / `visiteur` | Parents & Élèves | Consultation publique du bulletin certifié par matricule unique | Aucun accès |

---

## 2. Module Finances : Tarifs Scolaires & Frais Exigibles

> **Règle Fondamentale :** Le **Proviseur / Principal** (et le Super-Admin) est la **SEULE** personne habilitée à saisir, modifier ou valider les montants des frais exigibles. L'Économe / Comptable dispose d'une vue de lecture seule.

### A. Accès au module
- Chemin : **Menu Latéral ➔ Gestion & Administration ➔ Tarifs Scolaires** (`/fees/tarifs`).

### B. Paramétrage des frais par classe
Pour chaque classe de l'établissement, le Proviseur renseigne :
1. **Frais d'inscription** (ex : 15 000 FCFA).
2. **Scolarité Tranche 1** (avec date limite d'exigibilité).
3. **Scolarité Tranche 2** (avec date limite d'exigibilité).
4. **Scolarité Tranche 3** (avec date limite d'exigibilité).
5. **Frais APEE** (Association des Parents d'Élèves et Enseignants).
6. **Frais Annexes** (examens blancs, tenue scolaire, carnet de correspondance, etc.).

### C. Calculs automatiques
- Le système calcule en temps réel le **Total Exigible** de la classe par sommation automatique de toutes les rubriques.
- Le bouton **« Appliquer à toute la section »** permet de répercuter instantanément la grille tarifaire à l'ensemble des classes homologues (ex : de la 6ème 1 à la 6ème 5).
- Chaque modification tarifaire est automatiquement consignée dans le journal d'audit avec snapshot des anciennes et nouvelles valeurs.

---

## 3. Module Finances : Guichet de Caisse & Encaissements

> **Règle Fondamentale :** Par défaut, à l'initialisation de l'année scolaire, **tous les élèves ont le statut `non_inscrit` avec 0 FCFA versé**. Dès le premier versement, les calculs et transitions de statuts sont 100% automatiques.

### A. Accès au guichet
- Chemin : **Menu Latéral ➔ Gestion & Administration ➔ Guichet de Caisse** (`/finances/caisse`).
- Habilitation : **Économe / Comptable, Proviseur, Vice-Principal**.

### B. Recherche en temps réel de l'élève
1. Le comptable tape au moins 2 caractères dans le champ de recherche (*Nom, Prénom ou Matricule*).
2. Les fiches correspondantes apparaissent instantanément avec :
   - Identité complète de l'élève et sa classe.
   - Badge de statut financier actuel.
   - Total exigible pour l'année.
   - Somme cumulée déjà versée.
   - Reste net à payer.
3. Un clic sur la fiche sélectionne l'élève et pré-remplit le formulaire d'encaissement.

### C. Enregistrement du versement
Le caissier renseigne :
1. **Rubrique du versement** : Inscription, Scolarité T1, Scolarité T2, Scolarité T3, Solde Total, APEE, Frais Annexes, Autre.
2. **Montant versé aujourd'hui** : Saisi en FCFA (affichage en direct du reste dû restant).
3. **Mode de règlement** :
   - *Espèces*
   - *MTN Mobile Money* (avec référence/TxID de transaction)
   - *Orange Money* (avec référence/TxID de transaction)
   - *Bordereau Bancaire* (avec numéro de bordereau)
4. **Observations éventuelles** (ex : apporté par le tuteur légal).

### D. Déduction automatique & Statuts financiers
Le versement est déduit immédiatement de la somme due :
- Si `total_paye = 0` ➔ Statut **Non Inscrit** (`non_inscrit`, badge rouge).
- Si `total_paye > 0` mais en dessous du seuil d'inscription ➔ Statut **Avance / Partiel** (`partiel`, badge ambre).
- Si le seuil d'inscription est atteint ➔ Statut **Inscrit** (`inscrit`, badge bleu).
- Si `reste_a_payer = 0` ➔ Statut **Soldé** (`solde`, badge vert émeraude).

---

## 4. Quittances & Reçus Officiels de Caisse

### A. Impression Automatique
Dès que le comptable clique sur **« Valider & Imprimer le Reçu »** :
- Le paiement est scellé en base sous transaction sécurisée.
- Une nouvelle fenêtre de navigateur s'ouvre **automatiquement** avec le reçu calibré A5 prêt pour l'impression ou l'export PDF.

### B. Contenu Obligatoire du Reçu (Norme MINESEC)
Le reçu officiel édité comporte :
- **En-tête officielle bilingue de la République du Cameroun** (MINESEC, devise, contacts de l'établissement).
- **Numéro unique séquentiel de quittance** : format infalsifiable `REC-YYYY-XXXXX` (ex : `REC-2026-00042`).
- **Identité de l'élève** : Nom complet en majuscules, Prénom, Matricule officiel, Classe.
- **Date & Heure précise** de l'opération (ex : `06/11/2026 à 11:24`).
- **Objet du versement** et Mode de paiement (avec référence de transaction bancaire/MoMo).
- **Montant versé** : En chiffres gras ET **en toutes lettres en français** (ex : *« Quarante-cinq mille Francs CFA »*).
- **Somme déjà versée** : Montant cumulé avant ce règlement.
- **Somme restante à payer** : Reste net dû après imputation du versement actuel.
- **Total exigible pour l'année scolaire**.
- **Zone officielle de signature physique** :
  - Espace libre de 50 mm avec ligne de signature.
  - Mention : *« L'Économe / Comptable »*.
  - Nom imprimé de l'agent ayant encaissé.
  - Espace réservé pour la **signature manuscrite** et l'apposition du **cachet rond officiel de l'établissement**.

### C. Réimpression Permanente
Dans le panneau droit du guichet de caisse, tous les encaissements du jour sont listés. Le bouton **« Réimprimer »** permet de rééditer la quittance à tout moment.

---

## 5. Rectification des Versements & Détection d'Erreurs

En cas d'erreur de saisie (ex : faute de frappe sur le montant, inversion de rubrique ou de mode de règlement) :
1. Dans la liste des encaissements, l'agent clique sur le bouton **« Rectifier »** en face du paiement concerné.
2. Un modal sécurisé s'affiche permettant de corriger le montant, la rubrique ou le mode.
3. **Le motif de rectification est OBLIGATOIRE** (ex : *« Erreur de frappe saisie 50 000 au lieu de 45 000 FCFA constatée à la clôture de caisse »*).
4. Le système :
   - Met à jour le paiement.
   - **Recalcule immédiatement** le cumul et le reste à payer de l'élève.
   - Enregistre l'ancienne valeur et la nouvelle valeur dans le journal d'audit de non-répudiation.

---

## 6. État Financier Global & Recouvrement

- Chemin : **Menu Latéral ➔ Gestion & Administration ➔ État Financier** (`/finances/etat-financier`).

### A. Indicateurs Clés de Performance (KPI)
- **Total Exigible Global** : Chiffre d'affaires potentiel attendu pour l'ensemble des élèves.
- **Total Recouvré** : Somme réelle déjà encaissée en caisse.
- **Reste à Recouvrer** : Impayés globaux à recouvrer.
- **Taux de Recouvrement Global** : Jauge en pourcentage d'avancement du recouvrement.

### B. Filtrage Avancé des Listes
Quatre modes de filtrage instantanés sont disponibles :
1. **Tous les élèves** : Listing global avec statut individuel.
2. **Non acquittés** : Élèves n'ayant encore effectué **aucun versement** (0 FCFA versé / statut non inscrit).
3. **Avance (Paiement Partiel)** : Élèves ayant payé une avance mais n'ayant pas encore soldé.
4. **Soldés** : Élèves ayant réglé **100% de la scolarité** exigible (reste à payer = 0 FCFA).
- Possibilité de filtrer en plus par classe spécifique ou par recherche de nom/matricule.

### C. Impression de la Liste Nominative avec Signature
Le bouton **« Imprimer l'État Officiel »** génère un document de synthèse A4 paysage :
- Tableau ordonné par ordre alphabétique avec totaux généraux en pied de page.
- En bas à droite : **Encadré officiel pour signature manuscrite (physique) et cachet de l'Économe / Comptable**.

---

## 7. Système d'Audit Trail, Historique & Non-Répudiation

> **Principe de Non-Répudiation :** Toute action sensible effectuée sur la plateforme est gravée de manière inaltérable dans la table `audit_logs` avec horodatage strict, adresse IP, identité de l'auteur, rôle snapshot et historique comparatif (diff avant / après).

### A. Détection des Tentatives Illégitimes
- Si une action est tentée par un profil inconnu, un rôle falsifié ou non habilité :
  - **L'action est immédiatement interrompue et rejetée** (`HTTP 403 Forbidden`).
  - Une alerte de sécurité est automatiquement inscrite au journal d'audit avec l'adresse IP de l'assaillant.

### B. Cloisonnement Strict des Accès
L'accès à la page **« Journal d'Audit »** (`/audit-logs`) est strictement compartimenté selon le profil :

1. **Enseignants : AUCUN ACCÈS (Strictement Interdit)**
   - L'onglet n'existe pas dans leur interface. Toute tentative d'accès par URL directe est bloquée net.
2. **Économe / Comptable : Accès Financier Exclusif**
   - Le comptable voit uniquement ses opérations de caisse, rectifications de quittances et modifications de tarifs.
3. **Censeurs : Accès Notes & Inscriptions**
   - Les censeurs suivent les saisies/modifications de notes des enseignants et les inscriptions/mutations d'élèves.
4. **Proviseur & Vice-Principal : ACCÈS TOTAL & UNIVERSEL**
   - La direction générale a une vue panoramique sur l'intégralité des flux : finances, notes, inscriptions, sécurité et administration.

### C. Codes Couleur Professionnels (Aucun Émoji)
Pour une lisibilité administrative irréprochable, chaque type d'événement possède son code chromatique officiel :
- 🟢 **Vert Émeraude (`finance`)** : Encaissements validés, quittances générées.
- 🟡 **Ambre Doré (`notes` ou rectification)** : Saisies de notes, modifications de notes, rectifications de versements.
- 🔵 **Bleu Saphir (`inscriptions`)** : Nouvelles inscriptions d'élèves, affectations de classes.
- 🔴 **Rose / Rouge (`securite`)** : Alertes de sécurité, tentatives d'accès non autorisées, suppressions.
- 🟣 **Violet / Indigo (`configuration`)** : Définition des tarifs scolaires, délibérations, clôture d'année.

### D. Bouton « Inspecter » (Snapshot Diff)
Chaque ligne d'audit permet d'ouvrir une vue détaillée affichant la comparaison exacte entre les données d'origine (`old_values`) et les données après modification (`new_values`).

---

## 8. Espace Visiteur, Parents & Consultation des Bulletins

- **Catalogue Public des Établissements (`/schools`)** : Vitrine 3D interactive, recherche par ville et par niveau.
- **Fiche Établissement (`/schools/{id}/details`)** : Visite virtuelle, enseignants, matières enseignées.
- **Accès Direct au Bulletin Parent (`/bulletin/{matricule}`)** :
  - Accès sans mot de passe requis grâce au **Matricule Officiel**.
  - Téléchargement du **PDF Certifié Séquentiel** prêt pour impression avec moyennes, rangs et compétences.

---

## 9. Espace Proviseur & Vice-Principal (Direction Générale)

*Rôles : `proviseur`, `vice_principal`*

- **Tableau de Bord Exécutif (`/dashboard`)** : Effectifs, KPI financiers, statistiques pédagogiques.
- **Tarifs Scolaires (`/fees/tarifs`)** : Configuration exclusive des montants exigibles.
- **Centre d'Exports (`/exports`)** : Listes d'émargement, cartes d'identité scolaires avec code-barres.
- **Délais & Dérogations (`/deadlines`)** : Clôture automatique de la saisie des notes par séquence.
- **Clôture Annuelle & Délibérations (`/year-closure`)** : Calcul des moyennes annuelles, passage/redoublement/exclusion.

---

## 10. Espace Censeur & Direction des Études

*Rôle : `censeur`*

- **Organisation Pédagogique (`/classes`, `/subjects`, `/levels`)** : Création des classes, affectation des enseignants aux matières.
- **Emplois du Temps Hebdomadaires (`/timetables`)** : Génération des grilles de cours par salle.
- **Supervision des Évaluations (`/grades/create`)** : Contrôle des notes saisies par les professeurs.

---

## 11. Espace Surveillant Général & Vie Scolaire

*Rôle : `surveillant`*

- **Feuille d'Appel OMR Hybride (`/attendance/daily-sheet`)** : Impression de la fiche calibrée A4 avec mires optiques.
- **Scan Photo Smartphone (`/attendance/scan`)** : Numérisation optique en 1 seconde de la fiche cochée, décompte automatique des absences directement sur le bulletin.

---

## 12. Espace Enseignant & Saisie des Évaluations

*Rôle : `enseignant`*

- **Saisie Ultra-Rapide (`/grades/create`)** : Sélection classe / matière / séquence, navigation au clavier (`Entrée` pour passer à l'élève suivant).
- **Calcul instantané des appréciations** selon le barème officiel du MINESEC.
- **Aucun accès aux historiques globaux** pour préserver la stricte étanchéité administrative.

---

## 13. Règles Métier de la Licence & Procédure MTN MoMo

Pour rappel, l'accès à la plateforme est consenti sous licence annuelle de **200 000 FCFA / an**, réglable selon un échéancier souple :

```
┌────────────────────────────────────────────────────────────────────────┐
│             ÉCHÉANCIER RÉGLEMENTAIRE MOCAS (200 000 FCFA)              │
├─────────────────────────┬──────────────────────────────────────────────┤
│ 📅 Étape 1 : Inscription│ Début d'année scolaire : accès immédiat 100% │
├─────────────────────────┼──────────────────────────────────────────────┤
│ ⏱️ Étape 2 : À 6 Mois   │ Versement minimum :                          │
│                         │ • Le Quart : 50 000 FCFA  OU                 │
│                         │ • La Moitié : 100 000 FCFA                   │
├─────────────────────────┼──────────────────────────────────────────────┤
│ ⏱️ Étape 3 : À 9 Mois   │ Solde final du reste dû (150 000 ou 100 000 F)│
│    (+3 mois de plus)    │ Couverture garantie jusqu'à la fin d'année   │
└─────────────────────────┴──────────────────────────────────────────────┘
```

- **Numéro Officiel MTN MoMo :** `679 543 584`  
- **Bénéficiaire :** MOCAS ÉDUCATION TECH  
- **Transmission :** Déclaration instantanée via l'espace `/school/subscription` avec l'ID de transaction reçu par SMS.

---
*Manuel Officiel SLAH MOCAS — Tous droits réservés.*
