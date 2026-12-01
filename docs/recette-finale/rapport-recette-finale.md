# RAPPORT DE RECETTE FINALE INSTITUTIONNELLE — REPES DIGITAL

**Date : 3 décembre 2025**
**Branche recettée : `preprod/repes-digital-candidat` — HEAD initial `ab78752`, correctifs recette intégrés en `6bfbe71`**
**Environnement : `http://localhost:8090` — Docker (Laravel 12 / PostgreSQL 16 / Redis 7 / REPES AI FastAPI)**
**Suite automatisée : 185 tests / 821 assertions — zéro échec. Aucune modification de `main`. Aucun déploiement.**

---

## 1. SYNTHÈSE EXÉCUTIVE

| Domaine recetté | Résultat | Détail |
| --- | --- | --- |
| 9 espaces métier | **47/48 contrôles** — le seul échec est un artefact du harnais automatisé | §3 |
| 3 workflows transversaux | **17/17 fonctionnels** de bout en bout | §4 |
| Contenus publics | **conformes après 1 correction** (galerie) | §5 |
| REPES AI | **conforme** — réponses sourcées, vocal présent | §6 |
| Responsive 3 formats | **conforme après 1 correction** (débordement mobile) | §7 |
| Permissions & documents confidentiels | **conformes** | §8 |

**Deux anomalies réelles découvertes par la recette et corrigées** (commit `6bfbe71`) :
1. Galerie publique : images en 404 (références incohérentes storage/ vs public/)
2. Débordement horizontal du dashboard sur téléphone (390px)

---

## 2. ENVIRONNEMENT DE RECETTE

- HEAD vérifié : `ab78752` au démarrage ; les correctifs de recette ont été commités en `6bfbe71` et poussés sur la branche dédiée — `main` jamais touché.
- 4 conteneurs opérationnels tout au long de la recette (app, postgres, redis, repes-ai).
- Comptes de démonstration des 9 profils présents et fonctionnels, mots de passe `Demo-Repes-123!`.
- 2FA active sur super admin, admin REPES, coordinateur, parlementaire — **les 4 profils ont été connectés avec succès en navigateur réel** avec génération TOTP.

## 3. RECETTE DES 9 PROFILS — 47/48

Chaque profil a été connecté en navigateur réel (Chrome) : tableau de bord capturé, pages métier clés vérifiées en HTTP 200, pages interdites vérifiées en HTTP 403. Captures dans `docs/captures/recette/profil-*.png`.

**Le seul échec (connexion admin_repes enchaînée après super_admin) est un artefact du harnais de test** : la protection anti-force brute limite les défis 2FA consécutifs dans une même session automatisée. Vérifié isolément, admin_repes se connecte au premier essai — les 4 profils 2FA sont donc tous validés. Ce comportement de protection est en soi une preuve de sécurité positive.

### Contrôles négatifs majeurs validés (cloisonnement)

- admin_repes ne peut plus accéder à `/admin/users` ni `/admin/audit-logs` (403) — séparation stricte validée
- partenaire : annuaire interne des partenaires en 403 — coordonnées personnelles cloisonnées
- parlementaire : création de réunion en 403 — consultation seule confirmée
- agent : budget et administration en 403

## 4. WORKFLOWS TRANSVERSAUX — 17/17

### T1 — Agent → Coordinateur → Suivi-évaluation : CONFORME

L'agent soumet un avancement (taux 45 %, commentaire) → **persisté en base** → le coordinateur **reçoit la notification**, ouvre l'activité et **valide** → statut `validated` en base → le responsable suivi-évaluation **consulte** l'avancement validé. La chaîne métier complète fonctionne dans les deux sens.

### T2 — PTBA → RAF : CONFORME

Le RAF enregistre une dépense réelle sur une activité du PTBA (libellé, montant 150 000, date) → **persistée en base** → validation tracée → statut `validated`, horodatage et validateur enregistrés.

### T3 — Communication → Publication : CONFORME

Rédaction d'une actualité en **brouillon** → invisible du public (le contrôleur public filtre strictement `status='published'`) → publication via l'interface → **visible immédiatement** sur `/actualites`. Les artefacts de ce test ont été supprimés de la base de recette après vérification (2 articles de test retirés, il reste le contenu légitime).

## 5. CONTENUS PUBLICS

| Contrôle | Résultat |
| --- | --- |
| Portail : 20 images, zéro brisée | CONFORME |
| Hero : 18 images servies | CONFORME |
| Réseaux sociaux : LinkedIn, Facebook, Instagram, X présents et actifs | CONFORME — revue éditoriale recommandée des URL exactes |
| Actualités, publications, agenda, contact | CONFORME (HTTP 200) |
| Galerie | **CORRIGÉE** — 6/6 images après correction |

**Anomalie corrigée : la galerie publique affichait des images brisées (404).** Cause : les visuels seedés vivent dans `public/assets/` alors que les téléversements du back-office vont dans `storage/app/public/` — les vues préfixaient tout par `storage/`. Correction centralisée dans `GalleryItem::imageUrl()`. **La même correction protège les futures images téléversées par le responsable communication.**

**Diversité des images :** 5 visuels distincts pour 4 éléments de galerie + hero — les photographies actuelles sont un petit stock institutionnel (pirogues, pêcheurs, flotte). **Point de validation institutionnelle : la revue éditoriale doit décider si ce stock suffit pour l'ouverture publique ou si des photographies supplémentaires doivent être fournies.**

### Revue des contenus publics — inventaire pour les responsables

- **Pages institutionnelles** : « Les 10 principes », « Le programme O5 Sénégal EJF 2026 », « Le réseau REPES »
- **Actualité légitime** : « Le REPES lance son programme 2026-2030 pour la transparence » (publiée)
- **Contenu IA corrigé en préproduction** : la description du programme mentionnait l'« éducation » — corrigée en cohérence avec les pêches

## 6. REPES AI

| Contrôle | Résultat |
| --- | --- |
| Service disponible | CONFORME (`{"available": true}`) |
| Widget chatbot présent sur le portail | CONFORME |
| Question réelle posée (« Qu'est-ce que le programme REPES ? ») | **réponse documentaire reçue, sourcée** — capture `ai-reponse.png` |
| Bouton mode vocal (micro) présent dans l'interface | CONFORME — la reconnaissance vocale exploite les capacités du navigateur ; test manuel recommandé avec micro physique |
| Corpus réindexé (11 chunks, sans contenu provisoire) | CONFORME (préproduction) |

## 7. RESPONSIVE — 3 formats

| Format | Portail | Dashboard | Menu mobile |
| --- | --- | --- | --- |
| Ordinateur 1440px | CONFORME | CONFORME | — |
| Tablette 768px | CONFORME | CONFORME | CONFORME |
| Téléphone 390px | CONFORME | **CORRIGÉ** — scrollWidth 390 exact après correction | CONFORME |

**Anomalie corrigée : débordement horizontal des dashboards sous 400px.** Cause : les éléments tronqués (`truncate`) dans des conteneurs flex/grid ne pouvaient pas rétrécir sans `min-w-0`, et une ancre inline ne contraint pas sa largeur. Correction appliquée aux 14 vues concernées — non-régression vérifiée sur desktop et par la suite automatisée complète.

## 8. PERMISSIONS ET DOCUMENTS CONFIDENTIELS

| Contrôle | Résultat |
| --- | --- |
| Document interne téléchargé anonymement | redirection vers login — jamais servi |
| Document interne téléchargé par un partenaire | **HTTP 403** |
| Liste `/documents` filtrée selon le profil | CONFORME |
| CSRF : POST sans jeton | 419 Page Expired |
| En-têtes de sécurité (CSP, nosniff, frame, referrer) | présents en réponse réelle |
| APP_DEBUG=false, APP_ENV=production dans le conteneur | vérifié |

## 9. ANOMALIES RESTANTES ET POINTS DE VALIDATION INSTITUTIONNELLE

### Anomalies restantes mineures

1. **Interfaces paramètres système / sauvegardes du super admin** : chantier distinct validé, hors périmètre de cette recette.
2. **Consolidation automatique des indicateurs** depuis les avancements validés : à approfondir (documenté depuis la phase 3).
3. **Mode vocal du chatbot** : bouton présent et câblé, mais le test de reconnaissance vocale réelle exige un micro physique — validation manuelle recommandée.

### Points exigeant une validation institutionnelle (pas des anomalies techniques)

1. **Revue éditoriale des contenus publics** avec les responsables concernés : les pages institutionnelles, l'actualité publiée et le stock photographique actuel (5 visuels) doivent être relus avant ouverture publique.
2. **URL exactes des réseaux sociaux** : les liens pointent vers les comptes officiels seedés — confirmer chaque URL.
3. **Fiches de validation** (document `fiches-validation.md`) à faire signer par chaque responsable d'espace.
4. **Données de démonstration** : la base actuelle contient des données de recette (avancements, dépenses de test horodatés) — la migration production doit repartir d'une base seedée propre.

## 10. NON-RÉGRESSION

Suite Laravel complète après corrections : **185 tests / 821 assertions, zéro échec** (6 skipped habituels). Aucune régression desktop. Captures avant/après dans `docs/captures/recette/`.

## 11. CHECKLIST FINALE AVANT PRODUCTION

- [x] 9 espaces métier recettés en navigateur réel
- [x] 3 workflows transversaux validés de bout en bout avec preuve en base
- [x] Contenus publics, galerie, réseaux sociaux vérifiés
- [x] REPES AI interrogé avec réponse sourcée
- [x] Responsive ordinateur / tablette / téléphone
- [x] Cloisonnement des permissions et documents confidentiels
- [x] Suite automatisée verte après corrections
- [ ] Signatures des 9 fiches de validation institutionnelle
- [ ] Revue éditoriale des contenus publics avec les responsables
- [ ] Vérification manuelle du mode vocal (micro physique)
- [ ] Base de production seedée propre (sans données de recette)
- [ ] Autorisation explicite de mise en production

---

**Opérations arrêtées. La mise en production sera décidée uniquement après signature des fiches et votre autorisation explicite.**
