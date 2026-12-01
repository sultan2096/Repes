# RAPPORT D'AUDIT PREPRODUCTION — REPES DIGITAL

**Branche candidat : `preprod/repes-digital-candidat`** (HEAD `d430c0f`)
**Date : 3 decembre 2025 — Statut : CANDIDAT VALIDE SOUS RESERVES — aucune mise en production sans autorisation explicite.**

---

## 1. CONTROLES REALISES ET RESULTATS

### 1.1 Integrite Git
| Controle | Resultat | Preuve |
|---|---|---|
| main local = main distant (`5c0f4f2`) | CONFORME | `git rev-parse` identiques |
| Anomalie initiale : refonte premium et phase 3 absentes de main | CORRIGE | branches fusionnees dans `preprod/repes-digital-candidat` (merge `869da0e`, zero conflit) |
| Historique non reecrit | CONFORME | merges standards, aucun force-push |
| main non modifie | CONFORME | toute la preparation sur branche dediee |
| Suite complete sur branche fusionnee | 185 tests / 821 assertions, zero echec | artisan test |

### 1.2 Reconstruction Docker
| Controle | Resultat |
|---|---|
| Dockerfile multi-etages (composer, node/vite, php:8.3-apache) | CONFORME |
| Reconstruction complete `docker compose build --no-cache` | REUSSIE |
| Images hero + build Vite frais presents DANS l'image | VERIFIE (`app-CEFg31HS.css`, `app-CsZx0rWi.js`) |
| Modules phase 3 (Contributions, etc.) dans l'image | VERIFIE |
| Conteneur recree depuis image reconstruite : portail 200, images 200 | VERIFIE |
| Communication Laravel/PostgreSQL/Redis | VERIFIE (migrations, comptages) |
| Politiques de redemarrage | CORRIGE (`restart: unless-stopped` ajoute) |
| Volumes persistants postgres/redis | CONFORME |

### 1.3 Securite
| Controle | Resultat |
|---|---|
| APP_ENV=production, APP_DEBUG=false dans conteneur | VERIFIE via tinker |
| APP_KEY definie | VERIFIE |
| Aucun secret commite (`.env` ignore, `.env.example` sans secret reel) | VERIFIE |
| CSRF : POST sans token -> 419 | VERIFIE |
| En-tetes : nosniff, SAMEORIGIN, referrer-policy, CSP stricte | VERIFIE en reponse HTTP |
| `/documents` sans auth -> redirection 302 vers login | VERIFIE |
| Permissions 9 espaces | couvertes par suite automatisee + recette navigateur 16/16 |
| Cloisonnement partenaire (A4 corrige en phase 3) | VERIFIE |

**Reserve :** le compose de developpement local contient des valeurs faibles (`repes-secret`, mot de passe demo). Ces valeurs ne doivent JAMAIS etre reutilisees en production — voir procedure de deploiement.

### 1.4 Base de donnees
| Controle | Resultat |
|---|---|
| 24 migrations executees | VERIFIE |
| Sauvegarde `pg_dump` (141 Ko) | REUSSIE — archive dans `C:\xampp\htdocs\repes-backups\` |
| Restauration sur base isolee | REUSSIE — comptages identiques (11 users, 3 activites, 4 contributions, 1 depense, 4 slides) |
| Seeding idempotent | CORRIGE (`firstOrCreate` — le mot de passe admin n'est plus reecrit a chaque boot) |
| `migrate:fresh` | JAMAIS utilise en production (interdit, documente) |

### 1.5 REPES AI
| Controle | Resultat |
|---|---|
| Service disponible `/repes-ai/status` | `{"available":true}` |
| Corpus obsolete contenant textes provisoires | CORRIGE — reindexation (11 chunks) |
| Description « education » erronee | CORRIGE en base (texte peches conforme au seeder) |
| Resilience : arret service IA -> portail toujours 200, statut indisponible | VERIFIE |
| Redemarrage service IA -> disponible | VERIFIE |

### 1.6 Performance et exploitation
| Controle | Resultat |
|---|---|
| Portail : temps de reponse serveur ~0,096-0,149 s | MESURE |
| Portail mobile 390px : HTTP 200, zero debordement horizontal | VERIFIE navigateur |
| Zero erreur console navigateur | VERIFIE |
| Dashboard agent authentifie : rendu correct | VERIFIE capture |
| Images hero/galerie : toutes servies 200, JPEG/WEBP valides | VERIFIE (l'alerte initiale etait un artefact du lazy-loading) |

---

## 2. ANOMALIES DETECTEES ET CORRECTIONS

| # | Anomalie | Gravite | Statut |
|---|---|---|---|
| 1 | Refonte premium et phase 3 jamais fusionnees dans main | Critique | CORRIGE (branche candidat) |
| 2 | Images/assets absents de l'image Docker reconstruite a l'ancienne | Majeure | CORRIGE (rebuild + verification) |
| 3 | Mot de passe admin reinitialise a chaque boot | Majeure | CORRIGE (`firstOrCreate`) |
| 4 | Pas de politique de redemarrage des conteneurs | Majeure | CORRIGE |
| 5 | Corpus IA obsolete + contenu « education » errone | Moyenne | CORRIGE |
| 6 | `.env` absent de l'image (key:generate echouerait sans volume/env) | Moyenne | ATTENUATION : APP_KEY fournie par environnement compose |

---

## 3. RISQUES RESIDUELS

1. **Secrets de production a generer** : APP_KEY, mots de passe DB, REPES AI interne — a creer sur le serveur, jamais committer.
2. **HTTPS non teste localement** : le reverse proxy (TLS) est une etape serveur ; `SESSION_SECURE_COOKIE=true` a activer en HTTPS.
3. **Sauvegardes automatiques non planifiees** : procedure manuelle documentee ci-dessous ; automatisation (cron) a mettre en place sur le serveur.
4. **Super admin** : interfaces parametres/sauvegardes = chantier distinct valide.
5. **Contenu editorial** : la galerie reutilise quelques photographies communes — verification editoriale recommandee avant ouverture publique.
6. **Session encryption desactivee par defaut** (`SESSION_ENCRYPT=false`) : acceptable sans donnees ultra-sensibles en session, mais recommande de passer a `true` en production.

---

## 4. COMMANDES DE RECONSTRUCTION

```bash
git checkout preprod/repes-digital-candidat
docker compose build --no-cache
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force   # premier boot uniquement
```

## 5. CONFIGURATION SERVEUR RECOMMANDEE

- Reverse proxy (nginx/Traefik) avec TLS obligatoire, redirection 80->443
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generee (`php artisan key:generate --show`)
- `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
- Mots de passe forts uniques pour PostgreSQL et compte admin initial
- 2 CPU / 4 Go RAM minimum ; volume persistant pour `storage/` et PostgreSQL
- `REPES_AI_INTERNAL_KEY` forte, service IA non expose publiquement

## 6. PROCEDURE DE DEPLOIEMENT

1. Sauvegarder la base existante (si migration) : `pg_dump` ci-dessous
2. Cloner le depot, checkout `preprod/repes-digital-candidat`
3. Creer `.env` production ou variables compose — ne jamais committer
4. `docker compose build --no-cache && docker compose up -d`
5. `migrate --force` puis `db:seed --force` (premier boot seulement)
6. Changer le mot de passe admin initial depuis l'application
7. Reindexer le corpus IA : `php artisan tinker` -> `app(App\Services\Ai\CorpusExporter::class)->export()`
8. Verifier : portail 200, login admin, `/repes-ai/status` available, images 200

## 7. PROCEDURE DE SAUVEGARDE / RESTAURATION

**Sauvegarde** :
```bash
docker exec repes-postgres-1 pg_dump -U repes repes > repes-backup-$(date +%F).sql
docker exec repes-app-1 tar czf - /var/www/html/storage/app > storage-backup-$(date +%F).tar.gz
```
**Restauration (testee sur base isolee)** :
```bash
docker exec -i repes-postgres-1 psql -U repes -d repes < repes-backup-XXXX.sql
```
Recommandation : cron quotidien, retention 30 jours, copie hors serveur.

## 8. PROCEDURE DE RETOUR ARRIERE

1. `git checkout <tag-precedent>` ou image Docker precedente conservee
2. `docker compose build && docker compose up -d`
3. Restaurer la sauvegarde SQL d'avant deploiement
4. Ne JAMAIS executer `migrate:fresh` en production

## 9. CHECKLIST DE VALIDATION FINALE

- [x] Branche candidat fusionnee, 185 tests verts, 16/16 navigateur
- [x] Image reconstruite de bout en bout avec assets et modules
- [x] APP_DEBUG=false, APP_KEY definie, CSRF actif, en-tetes de securite
- [x] Sauvegarde + restauration prouvee sur base isolee
- [x] REPES AI resilient, corpus reindexe
- [x] Portail desktop + mobile, zero erreur console
- [ ] Secrets de production generes sur le serveur (etape deploiement)
- [ ] HTTPS/TLS configure (etape deploiement)
- [ ] Cron de sauvegarde installe (etape deploiement)
- [ ] Verification editoriale finale des contenus (equipe REPES)

---

**Operations arretees. En attente de votre autorisation explicite avant toute mise en production.**
