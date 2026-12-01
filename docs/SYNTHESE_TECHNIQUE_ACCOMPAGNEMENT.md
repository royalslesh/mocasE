# 🎓 Dossier de Synthèse & Cadrage Technique : Projet SLAH MOCAS
**Présentation pour Accompagnement & Mentorat Technique**

---

## 📌 1. Fiche d'Identité du Projet

- **Nom du Projet** : SLAH MOCAS (Système Intégré de Gestion Scolaire & Portail d'Excellence)
- **Porteur de Projet** : Rayan Ngoula
- **Cible Métier** : Établissements secondaires (Collèges, Lycées, Instituts privés) au Cameroun et en Afrique subsaharienne.
- **Conformité Réglementaire** : Normes officielles du Ministère des Enseignements Secondaires (MINESEC).
- **Plateforme Web Déployée** : [https://mocase.alwaysdata.net](https://mocase.alwaysdata.net)
- **Objectif de l'Échange avec le Professeur** : Présenter l'existant, valider les choix d'architecture logicielle, et structurer le développement de la **solution mobile Offline-First (avec synchronisation résiliente)**.

---

## 🎯 2. Problématique Métier & Contexte Terrain

Les établissements scolaires dans la sous-région font face à trois contraintes majeures :
1. **L'Instabilité des Réseaux & de l'Énergie** : Coupures régulières d'Internet et d'électricité rendant impraticables les solutions 100 % Cloud dépendantes d'une connexion permanente.
2. **La Vulnérabilité Financière et Administrative** : Pertes financières, retards de paiement, fraudes et opacité dans les quittances manuelles papier ou fichiers Excel dispersés.
3. **La Lourdeur des Procédures Pédagogiques** : Saisie fastidieuse des notes, calculs manuels des moyennes pondérées séquentielles/trimestrielles, et gestion chronophage des absences en classe.

---

## 🏗️ 3. L'Existant (Socle Web Déjà Fonctionnel)

Le projet dispose d'une base technique solide, éprouvée et fonctionnelle :

### 3.1. Stack Technologique Web
- **Backend** : Laravel 12 (PHP 8.3), Architecture MVC, Eloquent ORM, SQLite / MySQL.
- **Frontend** : React 18, Inertia.js (SPA monolithique moderne sans API REST boilerplate pour le web), Tailwind CSS, Vite.
- **Moteur d'Édition Officielle** : DomPDF (Quittances A5 numérotées, états de recouvrement A4 paysage, bulletins officiels MINESEC).
- **Hébergement & Déploiement** : Nginx, PHP-FPM sur Alwaysdata Cloud Linux.

### 3.2. Modules Clés Déjà Implémentés
1. **Gestion Financière & Guichet Caisse** :
   - Fixation stricte des tarifs par classe (Direction seule).
   - Guichet d'encaissement temps réel, calcul automatique du reste à payer et des statuts (`non_inscrit`, `partiel`, `inscrit`, `solde`).
   - Génération instantanée des quittances sécurisées A5 avec montants en lettres (FCFA) et zones de cachet/signature.
2. **Audit Trail & Non-Répudiation** :
   - Table `audit_logs` traçant chaque action sensible avec horodatage, IP, rôle, et différentiel complet `old_values` vs `new_values`.
   - Contrôle d'accès basé sur les rôles (RBAC) étanche (Proviseur, Censeur, Comptable, Enseignant).
3. **Pédagogie & Vie Scolaire Hybride** :
   - Calcul des moyennes séquentielles/trimestrielles avec coefficients MINESEC.
   - Système innovant d'appel hybride OMR : génération de fiches de présence papier avec mires optiques, scannables par photo smartphone.
4. **Portail Public & Espace Parents** :
   - Consultation directe des bulletins certifiés par matricule de l'élève.

---

## 📱 4. L'Évolution Majeure : L'Extension Mobile "Offline-First"

### 4.1. Pourquoi le "Offline-First" ?
Dans une salle de classe ou lors d'une tournée de contrôle, les enseignants et surveillants n'ont souvent **aucune couverture réseau**. L'application mobile doit donc :
- Fonctionner à **100 % hors ligne** pour les opérations quotidiennes (faire l'appel, saisir des notes d'évaluation, consulter la liste de sa classe).
- Stocker les données et transactions localement de façon sécurisée.
- Se synchroniser de manière transparente dès qu'une connexion (Wi-Fi de l'établissement ou données mobiles) est détectée.

```
+-------------------------------------------------------------+
|                     APPLICATION MOBILE                      |
|                                                             |
|  [ Interface UI ] <---> [ Base Locale (SQLite / Watermelon) ] |
|                                 |                           |
|                       [ Moteur de Synchro ]                 |
|                       (Queue d'actions / Outbox)            |
+-------------------------------------------------------------+
                               |
                   (Quand réseau disponible)
                    HTTPS / JSON / Bearer Token
                               v
+-------------------------------------------------------------+
|                     BACKEND LARAVEL                         |
|                                                             |
|   [ Endpoints Sync API ] -> [ Détection des Conflits ]      |
|                                     |                       |
|                            [ Base Centrale MySQL ]          |
|                                     |                       |
|                              [ Audit Logs ]                 |
+-------------------------------------------------------------+
```

### 4.2. Architecture Technique Cible pour la Synchro
1. **Modèle "Outbox Pattern" (File d'attente d'événements)** :
   - Chaque action locale (ex: "marquer l'élève X absent à 08h00") crée un événement horodaté dans une table locale `pending_sync_queue`.
2. **Stratégie de Résolution des Conflits** :
   - *Pour les absences* : Priorité au relevé officiel le plus récent ou arbitrage par statut administratif.
   - *Pour les notes* : Verrouillage par séquence et réconciliation basée sur les timestamps (`updated_at`) avec journalisation d'audit.
3. **Économie de Bande Passante (Delta Sync)** :
   - Le mobile n'envoie et ne reçoit que les changements (`changesets` depuis le dernier timestamp de synchronisation réussi `last_synced_at`), réduisant la consommation de data à quelques kilo-octets.

---

## 🤝 5. Besoins Précis & Attentes envers le Professeur / Mentor

Pour maximiser l'impact de cet accompagnement, voici les points d'arbitrage technique soumis à son expertise :

### 1. Choix du Framework & de l'Écosystème Mobile
- **Option A : Flutter (Dart)** : Excellente performance, SQLite natif/Isar/Drift, compilation native Android/iOS, idéal pour les appareils d'entrée de gamme africains.
- **Option B : React Native / Expo** : Réutilisation des compétences React déjà mobilisées sur le frontend web, bibliothèques offline éprouvées (WatermelonDB).
- 👉 *Avis recherché : Lequel recommande-t-il au vu de la stack actuelle et des contraintes matérielles ?*

### 2. Conception du Protocole de Synchronisation
- Validation de l'approche **REST Delta Sync** (Pull / Push de deltas) versus des protocoles orientés événements.
- Stratégies de gestion des identifiants (UUID générés côté client pour éviter les collisions d'ID incrémentaux lors de créations hors-ligne).

### 3. Sécurité & Authentification Hybride
- Gestion du cycle de vie des jetons d'accès (Laravel Sanctum avec refresh tokens longue durée adaptés au mode hors-ligne).
- Chiffrement de la base de données locale sur le smartphone pour protéger les données personnelles des élèves en cas de vol de l'appareil.

### 4. Bonnes Pratiques & Méthodologie
- Revue de code du backend Laravel actuel.
- Structuration des tests automatisés (Feature tests pour les endpoints de synchro).

---

## 🗓️ 6. Proposition d'Ordre du Jour pour l'Entretien

1. **Démo Live (5-7 min)** : Démonstration du socle web en production (Caisse, Reçus, Bulletins, OMR).
2. **Présentation du Schéma d'Architecture (5 min)** : Présentation du modèle Offline-First et de la queue de synchronisation.
3. **Discussion Technique & Questions Ouvertes (15 min)** : Recueil des recommandations du professeur sur les points du chapitre 5.
4. **Feuille de Route & Prochains Jalons (5 min)** : Définition des livrables pour les prochaines séances de suivi.
