# Guide de mise en production — REPES DIGITAL

Ce guide décrit la mise en production conforme au chapitre 23 du cahier des charges
(VPS Ubuntu LTS 2 vCPU / 4 Go / 80 Go, Docker, Let's Encrypt, SMTP transactionnel,
sauvegardes externalisées, supervision).

## 1. Préparation du serveur

```bash
# Ubuntu LTS — base
apt update && apt upgrade -y
apt install -y docker.io docker-compose-plugin ufw fail2ban unattended-upgrades

# Pare-feu : SSH + HTTP/S uniquement
ufw allow OpenSSH && ufw allow 80/tcp && ufw allow 443/tcp && ufw enable

# Accès SSH par clé uniquement (dans /etc/ssh/sshd_config) :
#   PasswordAuthentication no
#   PermitRootLogin no
# Fail2ban et mises à jour de sécurité automatiques sont actifs par défaut
# après installation ; vérifier avec : systemctl status fail2ban unattended-upgrades
```

## 2. Déploiement de l'application

```bash
git clone https://github.com/sultan2096/Repes.git /opt/repes
cd /opt/repes
cp .env.production.example .env   # ou créer .env selon la section 3
```

Générer la clé applicative **avant** le premier démarrage :

```bash
docker compose run --rm app php artisan key:generate --show
# copier la valeur dans APP_KEY du .env / de l'environnement compose
```

Démarrage :

```bash
HTTP_PORT=8080 docker compose up -d --build
```

Le conteneur exécute migrations + seeding au démarrage (`docker/entrypoint.sh`).
Le compte super-admin initial est créé uniquement si `REPES_ADMIN_EMAIL` et
`REPES_ADMIN_PASSWORD` sont définis — **changez ce mot de passe à la première connexion**
et activez la 2FA immédiatement (obligatoire pour ce rôle).

## 3. Variables d'environnement

| Variable | Obligatoire | Objet |
|---|---|---|
| `APP_KEY` | oui | clé de chiffrement Laravel (`key:generate`) |
| `APP_URL` | oui | URL publique en HTTPS, ex. `https://repes.sn` |
| `APP_ENV` / `APP_DEBUG` | oui | `production` / `false` — jamais `true` en production |
| `APP_LOCALE` | oui | `fr` |
| `APP_OFFER` | oui | `essential`, `intermediate` ou `complete` — active les modules selon l'offre |
| `DB_*` | oui | PostgreSQL ; mot de passe fort, jamais `repes-secret` en production |
| `REPES_ADMIN_EMAIL` / `REPES_ADMIN_PASSWORD` | 1er démarrage | compte super-admin initial ; mot de passe ≥ 12 caractères |
| `MAIL_MAILER` | oui | `smtp` en production (`log` interdit : aucun email ne part) |
| `MAIL_HOST` `MAIL_PORT` `MAIL_USERNAME` `MAIL_PASSWORD` | oui | service SMTP transactionnel (Brevo, Mailgun ou SES) |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | oui | ex. `noreply@repes.sn` / `REPES DIGITAL` |
| `MAIL_SCHEME` | recommandé | `tls` (ou `ssl` port 465) |
| `AI_PROVIDER` | optionnel | `anthropic` ou `openai` — **vide = fonctions IA inactives**, aucun appel externe |
| `AI_API_KEY` | si IA activée | clé du fournisseur — ne jamais committer |
| `AI_MODEL` / `AI_BASE_URL` | optionnel | surcharge du modèle / endpoint compatible |
| `FEATURE_SURVEILLANCE` | optionnel | `true` pour activer l'option surveillance participative (indépendante de l'offre) |
| `REDIS_HOST` / `REDIS_CLIENT` | compose | `redis` / `predis` (déjà configuré dans docker-compose) |
| `SESSION_SECURE_COOKIE` | oui en HTTPS | `true` — cookies de session transmis uniquement en HTTPS |

### DNS et SPF/DKIM/DMARC (emails)

Configurer chez le fournisseur SMTP puis dans la zone DNS du domaine :

- enregistrement **SPF** autorisant le service SMTP ;
- clé **DKIM** fournie par le service ;
- politique **DMARC** (`v=DMARC1; p=quarantine` minimum).

Sans cela, les notifications email (échéances, validations, relances) tomberont en spam.

## 4. HTTPS (Let's Encrypt)

Le conteneur applicatif écoute en HTTP interne ; le TLS est terminé par un reverse proxy
sur l'hôte. Exemple avec Caddy (renouvellement automatique le plus simple) :

```
# /etc/caddy/Caddyfile
repes.sn {
    reverse_proxy 127.0.0.1:8080
}
```

Alternative nginx + certbot :

```bash
apt install -y nginx certbot python3-certbot-nginx
certbot --nginx -d repes.sn
# renouvellement automatique : certbot renouvelle via timer systemd
```

Après bascule HTTPS : mettre `APP_URL=https://repes.sn` et `SESSION_SECURE_COOKIE=true`,
puis `docker compose up -d` pour recharger l'environnement.

## 5. Sauvegardes planifiées

Le script `scripts/backup.sh` produit deux archives horodatées (base PostgreSQL en format
custom + fichiers `storage/app`) et purge au-delà de 30 jours, conformément au cahier
(quotidienne, rétention 30 jours).

Planification quotidienne sur l'hôte :

```bash
# /etc/cron.d/repes-backup — tous les jours à 02:30
30 2 * * * root cd /opt/repes && docker compose exec -T postgres sh -c 'true' \
  && docker compose run --rm --no-deps -v /opt/repes-backups:/backups app sh scripts/backup.sh
```

> Adapter la commande à votre volume de sauvegarde. L'essentiel : les archives doivent
> être **copiées hors du serveur** (stockage objet chiffré, chapitre 23 — 50 Go).
> Exemple avec un stockage objet compatible S3 :
> `rclone copy /opt/repes-backups remote:repes-backups --crypt` planifié après le dump.

## 6. Restauration testée (trimestrielle)

Le cahier exige un **test de restauration trimestriel** (T08 : données restaurées, RPO respecté).
Procédure :

```bash
# 1. Sur un environnement de recette (jamais en production) :
docker compose -f docker-compose.yml up -d postgres
# 2. Restaurer la base :
sh scripts/restore.sh backups/repes-db-AAAAMMJJ-HHMMSS.dump
# 3. Restaurer les fichiers :
tar -xzf backups/repes-storage-AAAAMMJJ-HHMMSS.tar.gz -C /tmp/restore-check
# 4. Vérifications minimales :
#    - nombre d'utilisateurs / activités / documents conforme à la production
#    - un document téléchargeable s'ouvre correctement
#    - connexion d'un compte de test
# 5. Consigner la date et le résultat dans le registre d'exploitation.
```

Voir `docs/exploitation.md` pour le registre. Planifier le test dans le calendrier
(ex. premier lundi de chaque trimestre) — c'est un critère de réception (chapitre 34).

## 7. Supervision

Conformément au chapitre 23 :

- **Disponibilité** : sonde HTTP externe (UptimeRobot ou équivalent) sur `https://repes.sn`
  toutes les 5 minutes, alerte email + SMS.
- **Serveur** : Netdata ou équivalent (CPU, RAM, disque, PostgreSQL, Redis) avec alerte
  à 80 % de disque — les sauvegardes locales consomment de l'espace.
- **Tâches planifiées Laravel** : vérifier que le cron du scheduler tourne :

```bash
* * * * * root cd /opt/repes && docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
```

  Sans cette ligne, ni les relances d'actions, ni les alertes d'échéances, ni le marquage
  des activités en retard ne fonctionnent.
- **File d'attente** : si `QUEUE_CONNECTION=redis`, un worker est nécessaire pour les
  notifications en file :

```bash
docker compose exec -d app php artisan queue:work --sleep=3 --tries=3
```

- **Journal d'audit applicatif** : consultable dans Administration → Audit (insert-only,
  inviolable depuis l'interface).

## 8. Exploitation courante

| Opération | Commande / emplacement |
|---|---|
| Mise à jour applicative | `git pull && docker compose up -d --build` |
| Logs applicatifs | `docker compose logs -f app` |
| Console artisan | `docker compose exec app php artisan …` |
| Changement d'offre | modifier `APP_OFFER` + redémarrer — aucun code à toucher |
| Désactivation surveillance | `FEATURE_SURVEILLANCE=false` + redémarrer |

## 9. Points de vigilance avant ouverture

1. `APP_DEBUG=false` vérifié — une erreur affichée ne doit jamais exposer de variable.
2. Mot de passe super-admin initial changé + 2FA activée.
3. `REPES_SEED_DEMO` absent ou `false` en production — les comptes de démonstration
   ne doivent exister que sur la recette.
4. Sauvegarde externalisée effective + premier test de restauration réalisé avant l'ouverture.
5. SMTP testé : envoyer une invitation et vérifier la réception (hors spam).
6. Certificat HTTPS valide et redirection HTTP→HTTPS active.
