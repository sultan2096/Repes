# Revue de sécurité interne — OWASP Top 10 (2021)

Revue de code interne menée avant l'audit de sécurité externe (chapitre 22 : « Sécurité —
OWASP ZAP, revue de code »). Date : étape 19 du projet. Périmètre : application Laravel,
API REST, portail public, PWA de surveillance, conteneurs Docker.

Chaque point est classé : ✅ conforme · 🔧 corrigé dans cette revue · ⚠️ à traiter avant ou pendant l'audit externe.

---

## A01 — Broken Access Control

| Constat | État |
|---|---|
| Toutes les routes métier sont protégées par middleware `permission:*` ; le contrôle est re-vérifié côté contrôleur pour les actions sensibles (avancements, validation, actions de réunion) | ✅ |
| Visibilité des documents filtrée selon les habilitations (`public` / `parliamentary` / `internal`), accès direct au téléchargement contrôlé par `canBeReadBy` — test T05 automatisé | ✅ |
| Résolution de route par ID : pas de contrôle d'appartenance sur `{post}` public (données publiques par nature) ; objets métier tous filtrés par permission | ✅ |
| L'API Sanctum applique les mêmes middlewares de permission que le web | ✅ |
| Feature flags d'offre appliqués en middleware **et** testés (espace parlementaire, budget, surveillance) | ✅ |

**Résidu** : aucun identifié. L'audit externe devrait tester les IDOR sur `documents/{id}/download` et `ptba/{id}`.

## A02 — Cryptographic Failures

| Constat | État |
|---|---|
| Mots de passe hachés en bcrypt (défaut Laravel), longueur minimale 12 imposée | ✅ |
| 2FA TOTP obligatoire pour les rôles privilégiés (super_admin, admin, coordinateur, parlementaire), middleware `2fa.configured` sur toutes les routes authentifiées | ✅ |
| Jetons Sanctum stockés hachés ; invitations à usage unique stockées en empreinte SHA-256, expiration 72 h | ✅ |
| Signalements de surveillance : contact stocké en empreinte SHA-256 puis **anonymisé** à la validation (user_id et contact nullifiés) | ✅ |
| `SESSION_SECURE_COOKIE` documenté obligatoire en HTTPS (production.md) ; TLS terminé par reverse proxy (guide) | ⚠️ à vérifier en recette : activer le flag dès la mise en HTTPS |
| Sauvegardes : chiffrement non assuré par l'application — confié au stockage objet chiffré (chapitre 23) | ⚠️ exiger la destination chiffrée dans la procédure d'exploitation |

## A03 — Injection

| Constat | État |
|---|---|
| SQL : requêtes Eloquent/paramétrées ; les deux usages de `whereRaw` (recherche LIKE) passent par des **bindings**, jamais par concaténation | ✅ |
| Recherche LIKE : jokers `%`/`_` échappés avec clause `ESCAPE` explicite — portable SQLite/PostgreSQL, testé | ✅ |
| XSS : moteur Blade échappe par défaut ; les seuls `{!! !!}` sont des composants du framework ou du contenu échappé (`nl2br(e(...))`) ; la carte Leaflet échappe les données utilisateur avant injection dans les popups | ✅ |
| **Injection de formules CSV/Excel** dans l'export des activités : un titre commençant par `=`, `+`, `-`, `@` était exporté tel quel et pouvait s'exécuter à l'ouverture dans Excel | 🔧 corrigé — préfixe `'`, test `SecurityHardeningTest` |
| Upload de fichiers : liste blanche stricte de types (pdf, office, images, txt) — `.exe` rejeté (T07) ; photos de surveillance limitées aux images, 10 Mo max | ✅ |

## A04 — Insecure Design

| Constat | État |
|---|---|
| IA : aucune publication sans validation humaine, sources filtrées par habilitation, journal d'audit sans contenu complet (hash seulement) — conception conforme à EF-32 | ✅ |
| Comptes créés uniquement sur invitation — pas de registre public | ✅ |
| Surveillance : anonymisation systématique à la validation ou au rejet, par conception | ✅ |

## A05 — Security Misconfiguration

| Constat | État |
|---|---|
| **Aucun en-tête de sécurité HTTP** n'était émis (ni `X-Frame-Options`, ni CSP) | 🔧 corrigé — middleware `SecurityHeaders` sur web et API : `X-Content-Type-Options`, `X-Frame-Options SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, CSP stricte (`script-src 'self'`) |
| Scripts inline dans la PWA de surveillance incompatibles avec une CSP stricte | 🔧 corrigé — scripts déplacés vers `public/js/surveillance.js` et `surveillance-map.js` |
| Police externe `fonts.bunny.net` chargée par le layout Jetstream : fuite de métadonnées vers un tiers + poids sur connexions limitées | 🔧 corrigé — supprimée, police système |
| `APP_DEBUG=false` dans docker-compose ; vérifié dans le guide de production | ✅ |
| `.env` et secrets jamais commités (`.gitignore`, variables compose) | ✅ |
| En-tête `Server` / versions : masquage à prévoir au niveau du reverse proxy de production | ⚠️ note pour l'audit externe |

## A06 — Vulnerable and Outdated Components

| Constat | État |
|---|---|
| `composer audit` exécuté : **aucune vulnérabilité connue** dans les dépendances PHP | ✅ |
| Leaflet 1.9.4 auto-hébergé et **vérifié par empreintes SRI officielles** (sha256) — pas de CDN en production | ✅ |
| PHP 8.3 / Laravel 12 — versions maintenues ; images Docker de base officielles épinglées par version majeure | ✅ |
| Recommandation : ajouter `composer audit` et `npm audit` en CI | ⚠️ amélioration continue |

## A07 — Identification and Authentication Failures

| Constat | État |
|---|---|
| Verrouillage du compte après 5 échecs pendant 15 min (T02, testé), journalisé | ✅ |
| Limitation de débit : connexion 20/min par compte+IP, 2FA 5/min | ✅ |
| Connexions réussies, échouées, comptes verrouillés et emails inconnus journalisés dans l'audit inviolable | ✅ |
| Session : durée 30 min, régénération à la connexion (défaut Laravel) | ✅ |
| `SESSION_EXPIRE_ON_CLOSE=false` par défaut | ⚠️ recommandation : `true` en production (poste partagé) |

## A08 — Software and Data Integrity Failures

| Constat | État |
|---|---|
| Dépendances épinglées par `composer.lock` / `package-lock.json` ; Leaflet vérifié par SRI | ✅ |
| Pas de désérialisation de données utilisateur ; files d'attente sérialisées côté framework uniquement | ✅ |
| CI GitHub Actions exécute la suite complète avec seuil de couverture | ✅ |
| Comptes rendus approuvés figés au niveau du modèle (exception à la modification) — intégrité métier | ✅ |

## A09 — Security Logging and Monitoring Failures

| Constat | État |
|---|---|
| Journal d'audit insert-only (qui, quoi, quand, IP) : connexions, échecs, verrouillages, dépôts, téléchargements, validations, imports/exports, actions IA | ✅ |
| Journal consultable par rôle `audit.view` ; pas de suppression possible depuis l'interface | ✅ |
| Supervision infrastructure documentée (UptimeRobot/Netdata) mais non déployée ici | ⚠️ mise en production |

## A10 — Server-Side Request Forgery

| Constat | État |
|---|---|
| Un seul appel sortant : fournisseur IA, endpoint fixé par `AI_BASE_URL` côté **environnement** (jamais saisie utilisateur) | ✅ |
| Aucune URL utilisateur n'est téléchargée par le serveur | ✅ |

---

## Correctifs livrés dans cette revue (branche `feat/etape-19-revue-securite`)

1. Middleware `SecurityHeaders` (CSP stricte `script-src 'self'`, nosniff, frame, referrer, permissions) — web + API, testé.
2. Extraction des scripts inline de la PWA vers des fichiers statiques (prérequis CSP).
3. Neutralisation de l'injection de formules dans l'export CSV — testé.
4. Limitation de débit de l'API (`throttle:60,1`) — testée (429 à la 61ᵉ requête).
5. Suppression de la police externe tierce.
6. **Carte interactive EF-26 réellement implémentée** : la revue a révélé que la carte n'existait pas (liste de coordonnées seulement). Leaflet auto-hébergé vérifié par SRI, marqueurs colorés par statut, filtres par statut, popups échappés XSS. *Correction d'une insuffisance fonctionnelle, pas seulement de sécurité.*

## Points à traiter avant/pendant l'audit externe

| # | Point | Responsable |
|---|---|---|
| 1 | Scan OWASP ZAP sur l'environnement de recette (prévu au chapitre 22) | prestataire + REPES |
| 2 | `SESSION_SECURE_COOKIE=true` et `SESSION_EXPIRE_ON_CLOSE=true` en production | exploitation |
| 3 | Destination de sauvegarde chiffrée effective + premier test de restauration | exploitation |
| 4 | Masquage des versions (`Server`, `X-Powered-By`) au reverse proxy | exploitation |
| 5 | `composer audit` / `npm audit` en CI | maintenance |
| 6 | Tests IDOR ciblés sur les accès directs par identifiant | audit externe |

## Vérifications automatisées ajoutées

- `SecurityHardeningTest` : présence des en-têtes, CSP stricte sans `unsafe-inline` pour les scripts, neutralisation des formules CSV, throttling API (429), authentification API obligatoire.
