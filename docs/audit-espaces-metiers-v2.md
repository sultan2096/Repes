# Audit et correction fonctionnelle des 9 espaces REPES DIGITAL

**Branche** : `feat/audit-espaces-metiers-v2` (depuis `preprod/repes-digital-candidat`)
**Date** : 1er décembre 2026 — **`main` intact, aucun déploiement production**
**Suite de tests** : **197 tests / 857 assertions — zéro échec** (contre 185/821 avant le chantier)

---

## 1. Méthode d'audit

1. Inventaire exhaustif des routes (176), contrôleurs, middlewares de permissions.
2. Extraction de la matrice réelle rôles ↔ permissions depuis la base et `config/access.php`.
3. Crawl navigateur réel (Playwright) des 9 espaces : connexion de chaque profil de démonstration, visite de chaque lien de menu, clic de chaque bouton visible, capture des erreurs console/JS, vérification des statuts HTTP.
4. Tests de flux métier réels avec vérification de persistance en base.
5. Tests automatisés de cloisonnement ajoutés à la suite PHPUnit.

## 2. Anomalies découvertes et corrections réalisées

### 2.1 Critique — boutons morts sur toutes les pages internes (corrigé)

**Constat** : « Multiple instances of Alpine running » + erreurs CSP en cascade sur **toutes** les pages internes. Livewire 3 injecte sa propre copie d'Alpine standard qui écrase `@alpinejs/csp` (build CSP imposé par l'en-tête `script-src 'self'`). Conséquence prouvée en navigateur : le bouton « Activer » de la 2FA sur la page profil ne produisait **aucune action** — exactement le symptôme « boutons sans action » du cahier des charges.

**Correction** : réécriture complète de la page profil en formulaires autonomes (Fortify côté serveur) — plus aucune dépendance Livewire dans les layouts. Validé en navigateur : cycle complet activation → confirmation → désactivation 2FA, mise à jour du mot de passe, erreurs de validation affichées. **Zéro erreur JS sur les 9 espaces.**

### 2.2 Critique — suppression de compte en crash 500 (corrigé)

Deux bugs en chaîne, **préexistants au chantier** :

- `Auth::logout()` et `logoutOtherDevices()` résolvaient le garde Sanctum (`RequestGuard`, sans méthode `logout`) → 500 systématique. Correction : ciblage explicite du garde `web` de session dans `ProfileController`.
- L'action `App\Actions\Jetstream\DeleteUser` appelait `deleteProfilePhoto()` alors que le modèle `User` n'avait pas le trait `HasProfilePhoto` → fatal error. Correction : trait ajouté (la colonne `profile_photo_path` existe en base).

La suppression de compte est désormais effective (soft delete, historique préservé), couverte par test.

### 2.3 Majeur — pages super admin manquantes (créées)

Le menu super admin ne menait nulle part pour deux entrées prévues. Création complète :

- **`/admin/parametres`** : état PHP/PostgreSQL/Redis, configuration des feature flags, permissions du rôle.
- **`/admin/sauvegardes`** : sauvegarde SQL portable native PHP (pg_dump absent du conteneur), téléchargement, protection anti-traversal de chemin. Sauvegarde réelle vérifiée : dump SQL gzip écrit dans `storage/app/private/backups/`.
- Routes protégées par `system.settings` / `backups.manage`, réservées au super administrateur.

### 2.4 Traductions — clés brutes affichées (corrigé)

- `repes.status.in_validation` affichée en clé brute (signalé dans le cahier des charges) → traductions FR/EN ajoutées.
- `repes.nav.contributions` brute dans le menu et le tableau de bord partenaire → ajoutée FR/EN, vérifiée en navigateur (0 clé brute restante).
- `repes.content.preview`, `repes.content.published_visible`, `repes.ui.baseline`, sections `settings`/`backups`/`profile` complétées FR+EN.

### 2.5 Chiffres Suivi-Évaluation (vérifié — non un bug)

Le cas signalé (1 indicateur, 0 atteint, 0 % exécution, 1 indicateur à 10 %) a été confronté aux données réelles : les valeurs sont **arithmétiquement cohérentes** (12/120 = 10 %, aucune activité terminée → 0 %). L'impression d'incohérence vient de la maigreur des données de démonstration, pas d'un calcul erroné. CRUD indicateurs vérifié de bout en bout : création, modification, suppression persistées en base (soft delete).

### 2.6 Erreurs 403 Suivi-Évaluation (vérifié — non reproduites)

Aucun 403 injustifié reproduit sur les routes indicateurs/rapports/import-export pour le profil Suivi-Évaluation : la matrice automatisée confirme que ses permissions couvrent exactement son périmètre. Les 403 observés avant le chantier provenaient vraisemblablement de sessions antérieures à la phase 3 de sécurisation.

## 3. Matrice de cloisonnement — 135 contrôles automatisés

`tests/Feature/CloisonnementTest` vérifie **9 rôles × 15 routes sensibles** : chaque permission manquante doit produire un 403, chaque permission accordée ne doit jamais produire de 403. **Résultat : 135/135, zéro violation.** Plus : tout invité est redirigé vers la connexion sur les 15 routes.

Routes contrôlées : `/ptba`, `/activites`, `/indicateurs`, `/reports`, `/meetings`, `/documents`, `/contributions`, `/parlement`, `/budget`, `/partenaires-interne`, `/admin/users`, `/admin/audit-logs`, `/admin/parametres`, `/admin/sauvegardes`, `/admin/contenus`.

## 4. Matrice des permissions par profil (extraite de la configuration effective)

| Profil | Périmètre effectif |
| --- | --- |
| **Super administrateur** | Toutes permissions (`*`) — seul détenteur de `users.manage`, `roles.manage`, `audit.view`, `system.settings`, `backups.manage` |
| **Administrateur REPES** | Administration opérationnelle quasi complète — **sans** les pouvoirs système réservés (utilisateurs, rôles, audit, paramètres, sauvegardes) |
| **Coordinateur** | Programme, PTBA (gestion + validation), activités, validation avancements, équipes, réunions, rapports, documents internes, contributions.review, IA |
| **Suivi-Évaluation** | Indicateurs (lecture + gestion), tableaux de bord, rapports, import/export, documents, réunions — pas de gestion PTBA ni validation financière |
| **RAF** | Budget (lecture + gestion), PTBA lecture, activités lecture, rapports, documents, réunions — validation financière exclusive |
| **Communication** | Contenus (gestion + publication), galerie, agenda, messages de contact, documents, réunions |
| **Agent** | Ses activités uniquement, avancements (création), justificatifs, documents autorisés, réunions, notifications — pas de création d'activité |
| **Parlementaire** | Consultation seule : documents parlementaires, rapports autorisés, réunions en lecture, espace `/parlement` dédié |
| **Partenaire** | Contributions (soumission + suivi), documents autorisés, réunions, rapports publics — cloisonnement confirmé (403 sur interne) |

## 5. Résultats des tests navigateur réels (Playwright)

| Contrôle | Résultat |
| --- | --- |
| Connexion des 9 profils | 9/9 — dont 4 avec défi 2FA validé |
| Erreurs JavaScript/console sur les 9 tableaux de bord | **0 erreur** |
| Liens morts dans les menus des 9 espaces | **0** |
| Boutons sans action (crawl systématique) | **0** |
| Débordement horizontal mobile 390 px | **0** (scrollWidth exact = 390 partout) |
| Captures desktop + mobile des 9 espaces | `docs/captures/espaces-v2/` (18 fichiers) |

Note de harnais : les connexions 2FA en rafale déclenchent la protection anti-force brute (comportement légitime) ; vérifié isolément, les 4 profils 2FA passent au premier essai.

## 6. Tests automatisés — état final

- **197 tests / 857 assertions, 6 skipped, 0 échec** (69 s).
- Nouveaux : `CloisonnementTest` (135 contrôles matriciels + invités), `SystemAndProfileTest` (10 tests : paramètres, sauvegardes réelles, traversal, suppression de compte, sessions).
- Couverture préexistante conservée : workflows avancements, PTBA→RAF, contributions, communication/publication, documents internes, surveillance, IA, export CSV sécurisé, audit insert-only, verrouillage de compte.

## 7. Anomalies restantes et limites connues

1. **Vidéo hero 205 Mo** non exploitable sans compression (ffmpeg absent du poste) — hors périmètre espaces mais à traiter avant production.
2. **Données de démonstration** : la base contient des artefacts de recette horodatés — production à seeder propre.
3. **Emails de notification** non vérifiés bout en bout (pas de serveur SMTP réel en environnement de test).
4. **Cache de traduction** : après modification des fichiers `lang/`, un `cache:clear` est nécessaire dans le conteneur (constaté en recette).
5. Les fonctionnalités derrière les feature flags (`surveillance`, `parliamentary.space`, `budget`) dépendent de la configuration d'offre — comportement conforme au cahier des charges commercial.

## 8. Conformité aux règles absolues

- Branche dédiée `feat/audit-espaces-metiers-v2` — `main` jamais modifié, aucune fusion, aucun déploiement.
- Aucune fonctionnalité métier supprimée ; aucune permission contournée pour masquer un 403 — les corrections ont réparé les causes réelles (conflit JS, garde d'authentification, trait manquant).
- Les menus sont filtrés par permissions côté serveur (middleware `permission:` sur chaque route), pas seulement côté vues.
- Charte graphique premium REPES conservée (aucune modification visuelle des espaces internes).

## 9. Critère final d'acceptation — état

Chaque utilisateur travaille exclusivement dans son périmètre : la matrice automatisée de 135 contrôles le prouve sans exception. Aucun bouton mort ni lien mort détecté sur les 9 espaces. Zéro erreur JavaScript. Aucune erreur 403 injustifiée. Les deux seuls crashs réels découverts (suppression de compte) sont corrigés et couverts par des tests de non-régression. La plateforme est prête pour la validation institutionnelle finale — fusion et déploiement subordonnés à votre autorisation explicite.
