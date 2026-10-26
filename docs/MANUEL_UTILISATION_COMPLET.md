# 📘 MANUEL OFFICIEL D'UTILISATION — SYSTÈME MOCAS
### Plateforme Intégrée de Gestion Scolaire, Pédagogique & Vie Scolaire
**Version du Guide :** 2026 / 2027  
**Public cible :** Proviseurs, Censeurs, Surveillants Généraux, Enseignants, Secrétariat, Parents & Élèves

---

## 📑 TABLE DES MATIÈRES

1. [Introduction & Principes de l'Interface](#1-introduction--principes-de-linterface)
   - Accès, Connexion & Sécurité
   - Système Dynamique des Thèmes & Couleurs
   - Notifications Interactives d'Opération
2. [Espace Visiteur, Parents & Portail Public](#2-espace-visiteur-parents--portail-public)
   - Catalogue 3D des Établissements
   - Fiche Détaillée du Campus
   - Consultation & Téléchargement Direct du Bulletin PDF
3. [Espace Proviseur & Direction d'Établissement](#3-espace-proviseur--direction-détablissement)
   - Tableau de Bord Stratégique
   - Configuration de l'Identité & Branding
   - Centre d'Exports Officiels (PDF, CSV, Badges)
   - Gestion des Délais de Saisie des Notes & Clôture Annuelle
4. [Espace Censeur & Direction des Études](#4-espace-censeur--direction-des-études)
   - Organisation des Niveaux & Classes
   - Attribution des Matières & Coefficients
   - Gestion des Emplois du Temps
   - Contrôle & Impression Groupée des Bulletins & Tableaux d'Honneur
5. [Espace Surveillant Général & Vie Scolaire](#5-espace-surveillant-général--vie-scolaire)
   - Impression de la Feuille d'Appel OMR
   - Module de Scan Optique & Saisie Rapide
   - Suivi Disciplinaire (Absences, Retards, Sanctions)
6. [Espace Enseignant](#6-espace-enseignant)
   - Sélection du Créneau, Classe & Matière
   - Grille de Saisie des Notes en Temps Réel
   - Sauvegarde Automatique & Verrouillage
7. [Espace Secrétariat & Gestion des Élèves](#7-espace-secrétariat--gestion-des-élèves)
   - Inscription & Édition d'Élève avec Photo
   - Gestion du Matricule Unique
   - Export CSV / Excel Nominatif
8. [Espace Super-Administrateur (Aperçu Essentiel)](#8-espace-super-administrateur-aperçu-essentiel)
   - Supervision Globale des Écoles

---

## 1. Introduction & Principes de l'Interface

### Accès & Connexion
1. Rendez-vous sur l'adresse officielle de l'application : `https://mocase.alwaysdata.net` (ou votre domaine d'établissement).
2. Cliquez sur le bouton **« Se Connecter »** situé en haut à droite.
3. Renseignez votre adresse email institutionnelle et votre mot de passe, puis cliquez sur **« Connexion »**.
4. En cas d'oubli de mot de passe : cliquez sur **« Mot de passe oublié ? »**, saisissez votre email pour recevoir instantanément un lien de réinitialisation sécurisé.

### Système Dynamique des Thèmes & Couleurs
Chaque établissement dispose d'une charte graphique personnalisée qui teinte automatiquement l'ensemble de l'interface :
- **Couleurs Disponibles :** Émeraude (`emerald`), Bleu Océan (`blue`), Indigo (`indigo`), Violet (`purple`), Rose Impérial (`rose`), Ambre (`amber`), Ardoise (`slate`), Orange (`orange`), Cyan (`cyan`), Sarcelle (`teal`).
- **Application :** Dès qu'un utilisateur se connecte ou qu'un parent visite la page d'une école, les boutons d'action, les barres d'onglets, les badges et les bordures adoptent instantanément la couleur thématique de l'école.
- **Mode Sombre / Mode Clair :** Cliquez sur l'icône Soleil/Lune dans la barre supérieure pour basculer à tout moment entre un mode sombre haute lisibilité et un mode jour épuré.

### Notifications Interactives d'Opération (Toasts)
À chaque action entreprise dans le logiciel, un popup discret et moderne apparaît en bas à droite de votre écran :
- 🟢 **Bordure Verte (Succès) :** Confirme la réussite de l'enregistrement (ex: *« Note enregistrée avec succès »*).
- 🔴 **Bordure Rouge (Erreur) :** Signale une donnée incorrecte ou un blocage de sécurité avec explication claire.
- 🔵 **Bordure Bleue avec Spinner (En cours) :** Vous informe qu'un traitement lourd (génération d'un PDF, calcul de moyennes) est en cours d'exécution.
- 🟡 **Bordure Ambre (Avertissement) :** Attire votre attention (ex: délai proche d'expiration).
> **Astuce :** Survolez la notification avec votre souris pour figer le décompte et lire calmement son contenu. Cliquez sur la croix pour la masquer immédiatement.

---

## 2. Espace Visiteur, Parents & Portail Public

Ce portail est accessible à tout moment **sans mot de passe** par les familles, élèves et partenaires.

### Catalogue 3D des Établissements (`/schools`)
1. **Recherche & Filtres :**
   - Utilisez la barre de recherche supérieure pour filtrer en temps réel par **nom d'école, ville ou code d'homologation**.
   - Cliquez sur les pastilles de villes (ex: *Douala, Yaoundé, Bafoussam*) pour n'afficher que les campus d'une région donnée.
   - Sélectionnez le critère de tri : *Par Nom*, *Plus de Classes*, ou *Plus d'Élèves*.
2. **Cartes Interactives 3D :**
   - Chaque école apparaît sous la forme d'une carte 3D à perspective dynamique : bougez votre curseur sur la carte pour voir l'effet d'inclinaison et le reflet lumineux.
   - Les cartes affichent la photo de couverture, le blason de l'école, la ville, l'année académique, le nombre de classes, l'effectif actuel et le statut des délibérations.
   - Cliquez sur le bouton **« Visiter »** pour ouvrir la fiche de l'établissement.

### Fiche Détaillée du Campus (`/schools/{id}/details`)
La page s'articule autour de 4 onglets distincts :
- **Onglet 1 : « Bulletins Scolaires »**
  - Contient le formulaire d'accès rapide au bulletin de votre enfant.
  - Saisissez le matricule officiel (ex: `CM-2026-00123`) puis cliquez sur **« Afficher »**.
- **Onglet 2 : « Classes »**
  - Affiche la liste des classes groupées par niveau.
  - Cliquez sur n'importe quelle classe pour ouvrir sa **Fiche Spéciale** : effectif, professeur principal, matières enseignées (présentées sans coefficients pour une clarté grand public) et le **Tableau d'Honneur (Top 3 Meilleurs Élèves)** de la classe.
- **Onglet 3 : « Matières »**
  - Liste exhaustive de toutes les matières dispensées dans l'école avec recherche instantanée.
- **Onglet 4 : « Campus & Photos »**
  - Vidéo de visite virtuelle (YouTube/Vimeo/MP4) et galerie photo haute résolution du campus.

### Consultation & Téléchargement Direct du Bulletin PDF (`/bulletin/{matricule}`)
1. Saisissez le matricule de l'élève depuis l'accueil ou le lien de l'école.
2. Si les délibérations sont validées par la direction, le relevé apparaît :
   - Photo officielle et état civil complet de l'élève.
   - Sélecteur de séquence : cliquez sur **« Séquence 1 »**, **« Séquence 2 »**, etc.
   - Moyenne générale sur 20 et mention automatique (*Félicitations, Tableau d'Honneur, Encouragements...*).
   - Tableau des notes ventilées par groupe d'enseignement (*Matières Scientifiques, Littéraires, Diverses*).
3. **Téléchargement du Bulletin Officiel (Nouveauté) :**
   - Cliquez sur le grand bouton : **« Télécharger le Bulletin PDF — Séquence X »**.
   - Le fichier PDF haute résolution s'ouvre ou se télécharge immédiatement sur votre téléphone ou ordinateur, arborant l'en-tête officiel de la République, le logo de l'établissement et les visas réglementaires.

---

## 3. Espace Proviseur & Direction d'Établissement

*Rôles autorisés : `proviseur`, `super_admin`.*

### Tableau de Bord Stratégique (`/dashboard`)
- **Indicateurs Clés (KPIs) :** Effectif total scolarisé, nombre de classes homologuées, effectif du corps professoral, taux de réussite global et taux de rentabilité.
- **Raccourcis Directs :** Accès en 1 clic vers les inscriptions, la gestion des emplois du temps, les arrêtés de notes et les fiches d'appel.

### Configuration de l'Identité & Branding (`/my-school/branding`)
1. Rendez-vous dans **Paramètres Établissement** > **Identité Visuelle**.
2. **Couleur Thématique :** Choisissez la couleur dominante de votre école dans la palette (ex: Vert Émeraude, Bleu Roi).
3. **Logo & Blason :** Téléversez le fichier PNG/JPG de l'écusson officiel (utilisé sur tous les bulletins PDF).
4. **Photo de Couverture :** Ajoutez une photo de façade de votre campus pour la vitrine 3D.
5. **Devise & Contacts :** Saisissez la devise officielle (ex: *« Travail - Rigueur - Succès »*) et les téléphones administratifs.
6. **Publication des Bulletins :** Activez l'interrupteur **« Rendre les bulletins visibles en ligne »** dès que les calculs de séquences sont arrêtés. Cliquez sur **« Enregistrer les Modifications »**.

### Centre d'Exports Officiels (`/exports`)
Point névralgique pour générer tous les documents papier requis par la délégation du MINESEC :
1. **Feuille d'Appel Journalière (OMR) :**
   - Sélectionnez la classe et la date dans le premier encadré.
   - Cliquez sur **« Imprimer la Feuille d'Appel OMR »** : une page A4 paysage prête pour le contrôle physique s'ouvre.
2. **Liste Nominative des Élèves :**
   - Filtrez par classe (ou l'école entière) et par statut (*Tous, Nouveaux, Redoublants*).
   - Bouton **« Générer la Liste Nominative (PDF) »** : document officiel avec colonnes conformes MINESEC et signature du Proviseur.
   - Bouton **« Exporter en CSV / Excel »** : télécharge instantanément le fichier `.csv` complet compatible Excel avec encodage UTF-8.
3. **Liste du Personnel :**
   - Cliquez sur **« Générer la Liste du Personnel (PDF) »** pour imprimer l'état récapitulatif des enseignants et leurs disciplines.
4. **Planche de Badges / Cartes d'Identité Scolaires :**
   - Choisissez la classe cible puis cliquez sur **« Imprimer les Badges Élèves (A4) »**.
   - Le système génère une planche A4 de 8 cartes scolaires avec photo, code de contrôle, liseré national et griffe de direction.

### Gestion des Délais & Clôture Annuelle
- **Verrouillage des Notes (`/deadlines`) :** Définissez une date et heure limite de saisie par séquence. Passé ce délai, aucun enseignant ne peut modifier une note sans dérogation formelle du Proviseur.
- **Passage à l'Année Supérieure (`/year-closure`) :** Permet en fin d'année scolaire d'archiver les résultats et de basculer les élèves admis vers leurs nouvelles classes.

---

## 4. Espace Censeur & Direction des Études

*Rôles autorisés : `censeur`, `proviseur`, `super_admin`.*

### Organisation des Niveaux & Classes (`/levels`, `/classes`)
1. **Création d'une Classe :**
   - Cliquez sur **« Classes »** puis **« Nouvelle Classe »**.
   - Nommez la classe (ex: *Terminale C1*, *6ème B*), choisissez la section (*Francophone* ou *Anglophone*), le cycle et associez le niveau d'étude.
   - Désignez le **Professeur Principal** responsable.
2. **Attribution des Matières & Coefficients :**
   - Ouvrez la fiche de la classe, cliquez sur **« Gérer les Matières »**.
   - Cochez les matières au programme et ajustez le coefficient officiel MINESEC (ex: Mathématiques = 6, Philosophie = 3).
   - Définissez le groupe d'appartenance (*Groupe 1 : Scientifique, Groupe 2 : Littéraire, Groupe 3 : Développement personnel*).

### Gestion des Emplois du Temps (`/timetables`)
1. Rendez-vous dans **« Emplois du Temps »**.
2. Sélectionnez la classe à paramétrer.
3. **Génération de Modèle :** Cliquez sur **« Générer Modèle Standard »** pour créer automatiquement la structure des tranches horaires (ex: 07h30-08h30, 08h30-09h30, pause, etc.).
4. **Affectation :** Pour chaque jour (du Lundi au Vendredi) et chaque créneau, choisissez la matière et l'enseignant assigné, puis validez.
> **Impact Direct :** Les créneaux configurés ici déterminent automatiquement les colonnes horaires de la feuille d'appel du Surveillant Général.

### Contrôle & Impression Groupée des Bulletins (`/reports`)
1. Sélectionnez la classe et le numéro de séquence (ou trimestre).
2. **Impression Groupée :** Cliquez sur **« Imprimer tous les bulletins de la classe »**.
3. Le système génère un document PDF complet contenant exactement 1 bulletin par page pour chaque élève de la classe, avec calcul automatique des rangs, de la moyenne générale, du taux de réussite et de la discipline.
4. **Tableau d'Honneur :** Cliquez sur **« Imprimer les Tableaux d'Honneur »** pour générer les diplômes d'excellence des élèves méritants.

---

## 5. Espace Surveillant Général & Vie Scolaire

*Rôles autorisés : `surveillant`, `censeur`, `proviseur`, `super_admin`.*

### 1. Impression de la Feuille d'Appel OMR Quotidienne
1. Depuis le menu, cliquez sur **« Fiche d'Appel Journalière »** (ou via `/attendance/daily-sheet`).
2. Sélectionnez la classe concernée et la date du jour.
3. Cliquez sur **« Imprimer la Fiche OMR »** (ou raccourci `Ctrl + P`).
4. **Caractéristiques de la Feuille imprimée :**
   - 4 mires de calibrage noires aux 4 coins de la page A4.
   - Code OMR machine unique généré en haut de page.
   - Grille nominative de tous les élèves de la classe.
   - Pour chaque heure de cours de la journée, une double case : `[ P ]` (Présent) et `[ A ]` (Absent).
5. **Utilisation :** Le surveillant ou le chef de classe fait l'appel heure par heure et coche au stylo noir ou bleu la case `[ A ]` en cas d'absence.

### 2. Module de Scan Optique & Saisie Rapide (`/attendance/scan`)
Une fois la feuille d'appel remplie sur papier :
1. Connectez-vous sur votre smartphone, tablette ou ordinateur sur la page **« Scan d'Appel »**.
2. Sélectionnez la classe, la date et la séquence active.
3. **Option A — Scan Optique via Caméra / Fichier :**
   - Cliquez sur le bouton vert : **« 📷 Scanner la Feuille »**.
   - Prenez en photo la feuille d'appel papier (ou importez l'image scannée).
   - L'algorithme de reconnaissance optique OMR analyse l'alignement des mires et détecte automatiquement les cases cochées.
   - Un message de confirmation vert apparaît avec le nombre d'absents identifiés et la grille se synchronise sous vos yeux.
4. **Option B — Saisie & Rectification Manuelle en Direct :**
   - La liste complète des élèves apparaît avec leurs statuts en temps réel.
   - Cliquez sur le bouton vert **[ PRÉSENT ]** d'un élève pour le basculer en rouge **[ ABSENT ]** (ou vice-versa).
   - Ajustez le nombre d'heures d'absence avec les boutons `+` et `-`.
   - Saisissez si nécessaire un motif dans le champ observation (ex: *Maladie, Non justifié*).
   - Utilisez le bouton **« Tout Marquer Présent »** pour réinitialiser la classe en 1 clic.
5. **Validation :**
   - Cliquez sur **« Enregistrer la Fiche d'Appel »** tout en bas.
   - Les heures d'absences sont instantanément répercutées sur les dossiers disciplinaires des élèves et seront décomptées sur le bulletin de la séquence.

### 3. Gestion de la Discipline (`/discipline`)
- **Enregistrement des Incidents :** Vous pouvez enregistrer individuellement des sanctions : *Avertissement, Blâme, Exclusion temporaire (jours)*.
- **Bilan Disciplinaire Automatique :** Le système calcule la conduite générale sur le bulletin (*Exemplaire, Bonne, Passable, Mauvaise*) selon les heures d'absence cumulées et les sanctions enregistrées.

---

## 6. Espace Enseignant

*Rôles autorisés : `enseignant`, `censeur`, `proviseur`, `super_admin`.*

### Saisie des Notes d'Évaluation (`/grades/create`)
1. Cliquez sur **« Saisie des Notes »** dans le menu latéral.
2. Choisissez la **Classe**, la **Matière** et le **Numéro de Séquence** (ex: *Séquence 1*).
3. Le tableau des élèves de la classe s'affiche avec leurs photos et matricules.
4. **Saisie des Notes sur 20 :**
   - Tapez la note de chaque élève dans la case dédiée.
   - Utilisez la touche `Entrée` ou la flèche bas de votre clavier pour passer immédiatement à l'élève suivant.
   - **Contrôle de Validité :** Toute note supérieure à 20 ou inférieure à 0 est bloquée avec une bordure rouge d'avertissement.
5. **Appréciation Automatique :**
   - Le système affiche en temps réel l'appréciation officielle (*Très Bien, Bien, Assez Bien, Passable, Insuffisant, Très Insuffisant*).
6. **Sauvegarde :**
   - La sauvegarde est automatique au fil de la saisie.
   - Cliquez sur **« Enregistrer & Publier les Notes »** pour figer l'évaluation.

---

## 7. Espace Secrétariat & Gestion des Élèves

*Rôles autorisés : `secretaire`, `proviseur`, `super_admin`.*

### Inscription d'un Nouvel Élève (`/students/create`)
1. Rendez-vous dans **« Gestion des Élèves »** > **« Nouvel Élève »**.
2. Remplissez les informations obligatoires :
   - **Matricule :** Saisissez le matricule officiel de l'élève (ex: `LTB-2026-0045`).
   - **Nom & Prénom :** En lettres majuscules pour le nom de famille.
   - **Sexe :** Masculin (`M`) ou Féminin (`F`).
   - **Date & Lieu de Naissance :** Requis pour les diplômes et examens officiels.
   - **Classe d'Affectation :** Sélectionnez la salle de cours.
   - **Statut :** Cochez *Nouveau* ou *Redoublant*.
3. **Photo d'Identité :** Téléversez une photo portrait claire de l'élève (fond blanc ou bleu recommandé).
4. Cliquez sur **« Enregistrer l'Élève »**.

### Export CSV / Excel Nominatif (`/exports/students/csv`)
1. Rendez-vous dans le menu **« Centre d'Exports »**.
2. Dans le bloc *« Liste Nominative des Élèves »*, sélectionnez une classe ou laissez sur *« Toutes les classes »*.
3. Cliquez sur le bouton vert **« Exporter en CSV / Excel »**.
4. Le fichier `.csv` se télécharge automatiquement avec les colonnes : *N°, Matricule, Nom, Prénom, Sexe, Date de Naissance, Lieu de Naissance, Classe, Statut*.

---

## 8. Espace Super-Administrateur (Aperçu Essentiel)

*Rôle exclusif : `super_admin`.*

Ce rôle est réservé à l'administrateur technique de la plateforme globale :
- **Supervision Multi-Établissements (`/super-admin/schools`) :** Création et activation de nouveaux campus, configuration de l'année académique par défaut.
- **Accès Délégation :** Possibilité de se connecter temporairement en session active dans n'importe quel établissement partenaire pour apporter un support technique ou un audit.
- **Surveillance Pare-feu & Sécurité :** Consultation des journaux d'alertes du WAF applicatif (`AntiIntrusionFirewall`) et des adresses IP bloquées en cas de tentative de force brute.

---

## 💡 Raccourcis Claviers & Astuces Quotidiennes

| Raccourci / Geste | Action Associée |
| :--- | :--- |
| `Ctrl + P` (ou `Cmd + P`) | Imprimer la page active (Feuille OMR, Bulletin, Fiche Classe) |
| Touche `Entrée` | Valider la note et passer automatiquement à la case d'en-dessous |
| Clic sur Logo École | Retour immédiat au tableau de bord principal |
| Survol Notification | Met en pause la disparition du popup de confirmation |
| Switch Mode Sombre | Optimise la batterie sur mobile et soulage la fatigue visuelle |

---
*Fin du document officiel. En cas de besoin d'assistance complémentaire, contactez l'équipe support à l'adresse support@mocas-edu.com.*
