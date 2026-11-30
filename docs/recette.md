# Scénarios de test de réception — REPES DIGITAL

Guide de la **séance de recette guidée** (chapitre 22 du cahier des charges).
Chaque scénario est exécutable par un utilisateur du REPES sur l'environnement de
recette. Les colonnes « Test auto » indiquent le test PHPUnit qui couvre déjà le
scénario — la recette utilisateur reste la référence (fiche d'anomalies en fin de document).

## 0. Comptes de démonstration

Présents uniquement en environnement local/recette (seeding avec `REPES_SEED_DEMO=true`).
Mot de passe commun : **`Demo-Repes-123!`**. Les rôles à 2FA obligatoire doivent
configurer leur application d'authentification au premier accès.

| Rôle | Email | Ce que le compte peut faire |
|---|---|---|
| Super administrateur | `admin.demo@repes.local` | tout, dont utilisateurs, audit, paramètres |
| Coordonnateur | `coordinateur.demo@repes.local` | valider PTBA et avancements, gérer réunions, rapports |
| Responsable suivi-évaluation | `suivi.evaluation.demo@repes.local` | indicateurs, rapports, imports |
| Responsable administratif et financier | `resp.admin.financier.demo@repes.local` | budget, dépenses |
| Responsable communication | `resp.communication.demo@repes.local` | contenus du site public |
| Parlementaire | `parlementaire.demo@repes.local` | espace parlementaire uniquement |
| Partenaire technique | `partenaire.demo@repes.local` | documents autorisés, rapports, réunions |
| Agent de projet | `agent.demo@repes.local` | ses activités, avancements, documents internes |

> **Jamais en production** : vérifier `REPES_SEED_DEMO=false` ou absent avant ouverture.

---

## 1. Scénarios officiels T01–T08 (chapitre 22)

### T01 — Connexion avec bon mot de passe + code 2FA

1. Ouvrir la page de connexion, saisir `coordinateur.demo@repes.local` et le mot de passe.
2. Au premier accès, scanner le QR code avec une application d'authentification et saisir le code.
3. Aux accès suivants, saisir le code à 6 chiffres.

**Attendu** : accès accordé, tableau de bord affiché. Vérification dans Administration → Audit :
ligne de connexion journalisée (qui, quand, IP).
*Test auto : `AuthenticationSecurityTest`.*

### T02 — 5 mots de passe erronés consécutifs

1. Se déconnecter, saisir 5 fois un mot de passe erroné pour le même compte.
2. Tenter une 6ᵉ connexion avec le **bon** mot de passe.

**Attendu** : compte bloqué 15 minutes, message explicite, événement d'audit.
*Test auto : `AuthenticationSecurityTest::test_account_locks_after_failed_attempts`.*

### T03 — Un agent soumet un avancement de 60 %

1. Connecté comme `agent.demo@repes.local`, ouvrir une de ses activités.
2. Saisir un avancement : taux 60 %, commentaire, pièce éventuelle.

**Attendu** : activité au statut « En validation », avancement visible en attente ;
notification du coordonnateur (cloche en haut + email si SMTP configuré).
*Test auto : `PtbaProgressionTest`.*

### T04 — Le coordonnateur rejette sans motif

1. Connecté comme `coordinateur.demo@repes.local`, ouvrir l'activité en validation.
2. Cliquer « Rejeter » **sans saisir de motif**.

**Attendu** : refus du système — le motif est obligatoire ; rien n'est enregistré.
Rejeter ensuite avec un motif : l'agent est notifié du rejet et du motif.
*Test auto : `PtbaProgressionTest`, `NotificationsRelancesRechercheTest`.*

### T05 — Un parlementaire ouvre un document « interne »

1. Connecté comme `parlementaire.demo@repes.local`, ouvrir Documents.
2. Tenter d'accéder à un document de visibilité « interne » (URL directe).

**Attendu** : le document interne n'apparaît pas dans la liste ; l'accès direct est refusé (403).
Les documents « parlementaires » restent accessibles.
*Test auto : `GedMeetingsTest`.*

### T06 — Génération du rapport semestriel

1. Connecté comme coordinateur ou suivi-évaluation, ouvrir Rapports.
2. Générer le rapport semestriel du programme.

**Attendu** : fichiers PDF + Excel (+ Word) produits en moins de 5 minutes, téléchargeables,
figés et archivés dans la liste des rapports avec date de génération.
*Test auto : `ReportGenerationTest`, export Word de l'étape 9.*

### T07 — Dépôt d'un fichier `.exe`

1. Connecté comme agent, ouvrir Documents → Déposer un document.
2. Choisir un fichier `.exe` (ou renommer un fichier texte en `.exe`).

**Attendu** : rejet — type de fichier interdit, message clair, aucun fichier stocké.
*Test auto : règle de validation des types — voir fiche d'anomalies si le comportement diffère.*

### T08 — Restauration d'une sauvegarde

1. Suivre la procédure de `docs/production.md` § 6 sur l'environnement de recette avec la
   dernière sauvegarde.

**Attendu** : données restaurées, RPO respecté (perte ≤ 24 h, sauvegarde quotidienne),
comptes et documents exploitables. À consigner dans le registre d'exploitation (trimestriel).

---

## 3. Scénarios complémentaires par module (recette guidée)

### M1 — Authentification et administration

| N° | Scénario | Attendu |
|---|---|---|
| R01 | L'admin invite un utilisateur (Administration → Utilisateurs) | invitation créée, lien à usage unique, expiration 72 h |
| R02 | L'invité crée son compte via le lien | mot de passe ≥ 12 caractères exigé, 2FA demandée selon le rôle |
| R03 | L'admin désactive un compte | l'utilisateur ne peut plus se connecter |
| R04 | Réinitialisation 2FA par l'admin | l'utilisateur doit reconfigurer sa 2FA |
| R05 | Accès à `/admin` par un agent | refus 403 |

### M3 — PTBA et suivi

| N° | Scénario | Attendu |
|---|---|---|
| R10 | Créer un PTBA, ajouter des activités, le valider | statut validé, PTBA verrouillé |
| R11 | Modifier une activité d'un PTBA validé | refus — demande de changement obligatoire |
| R12 | Soumettre deux avancements successifs sans validation | le second est refusé (« déjà en validation ») |
| R13 | Taux > 100 % ou < 0 % | refus de saisie |
| R14 | Page PTBA | tableau « Exécution par période » S1/S2 : prévu vs réalisé et écart |
| R15 | Une activité dépasse sa date de fin sans être terminée | statut « En retard » (tâche planifiée), notification du responsable |

### M3bis — Budget

| N° | Scénario | Attendu |
|---|---|---|
| R20 | Le RAF saisit des dépenses jusqu'à 90 % du budget d'une activité | alerte notification aux gestionnaires financiers |
| R21 | Synthèse budget | prévu / consommé / taux corrects par activité |
| R22 | Un utilisateur non financier ouvre Budget | accès refusé ou menu absent selon le rôle |

### M6 — GED

| N° | Scénario | Attendu |
|---|---|---|
| R30 | Déposer un document public, puis une nouvelle version | version incrémentée, ancienne conservée |
| R31 | Rechercher un mot du titre ou de la catégorie | document trouvé |
| R32 | Supprimer un document | suppression logique (traces conservées, audit) |

### M7 — Réunions et actions

| N° | Scénario | Attendu |
|---|---|---|
| R40 | Créer une réunion avec participants (utilisateurs + partenaires) | convocations visibles dans les notifications |
| R41 | Rédiger puis approuver le compte rendu | compte rendu figé : toute modification est impossible |
| R42 | Créer une action avec responsable et échéance | visible dans la fiche réunion |
| R43 | Action en retard | relance automatique quotidienne ; escalade à l'organisateur après 7 jours |

### M8 — Contenus et portail public

| N° | Scénario | Attendu |
|---|---|---|
| R50 | Le responsable communication publie une actualité FR+EN | visible sur `/actualites`, bilinguisme effectif |
| R51 | Une actualité en brouillon | invisible du portail, 404 en accès direct |
| R52 | Publier un événement à venir | visible dans Agenda, remonte en page d'accueil |
| R53 | Modifier les pages REPES / 10 principes | contenu mis à jour sur le portail |
| R54 | Formulaire de contact | message stocké, visible dans l'administration des contenus |
| R55 | Basculer EN sur le portail | interface et contenus traduits |

### M9 — Espace parlementaire

| N° | Scénario | Attendu |
|---|---|---|
| R60 | Le parlementaire consulte l'espace | avancement par résultat, documents parlementaires, rapports |
| R61 | Un agent ouvre `/parlement` | accès refusé ou restreint selon permissions |
| R62 | Offre « Essentielle » (`APP_OFFER=essential`) | espace parlementaire désactivé (feature flag) |

### M13 — Intelligence artificielle (si activée)

| N° | Scénario | Attendu |
|---|---|---|
| R70 | Demander un résumé de compte rendu | proposition affichée, **rien n'est publié** sans validation humaine |
| R71 | Poser une question sur les documents | réponse avec sources limitées aux documents autorisés de l'utilisateur |
| R72 | Valider ou rejeter une proposition IA | décision journalisée, sans contenu complet dans l'audit |
| R73 | Sans `AI_PROVIDER` configuré | fonctions IA inactives, aucun appel externe |

### M12 — Surveillance participative (si activée)

| N° | Scénario | Attendu |
|---|---|---|
| R80 | Signalement avec GPS + photo depuis un mobile | enregistré, visible sur la carte après validation |
| R81 | Validation par un responsable | signalement anonymisé (auteur et contact supprimés) |
| R82 | Hors ligne | le signalement est stocké localement et envoyé au retour réseau |

### M10 — Import / export et API

| N° | Scénario | Attendu |
|---|---|---|
| R90 | Importer un CSV ou Excel d'activités | lignes valides créées, erreurs ligne par ligne signalées |
| R91 | Réimporter le même fichier d'indicateurs | mise à jour, **aucun doublon** |
| R92 | Importer des parlementaires | invitations créées, doublons ignorés |
| R93 | Exporter les activités en CSV | fichier complet téléchargé |
| R94 | Appel API sans token | 401 ; avec token Sanctum : données limitées aux droits |

---

## 4. Fiche d'anomalies (à remplir pendant la séance)

| N° | Date | Scénario | Constat | Gravité (critique/majeure/mineure) | Correctif | Statut |
|---|---|---|---|---|---|---|
| A01 | | | | | | |

Critère de réception (chapitre 34) : **aucune anomalie critique ou majeure ouverte**
pour la recette définitive.
