# Guide de déploiement production — repes.sn

**Prérequis serveur** : Docker + Docker Compose, ports 80/443 ouverts, domaine repes.sn pointant vers l'IP du serveur (enregistrement A). Le domaine est déjà derrière Cloudflare (vérifié le 2026-12-02 : IPs 172.67.196.94 / 104.21.21.38) — **le SSL peut donc être géré par Cloudflare** en mode Full, ce qui simplifie fortement la mise en HTTPS.

## 1. Préparation des secrets

```bash
cp .env.production.example .env
# Renseigner : APP_KEY (php artisan key:generate --show), DB_PASSWORD,
# MAIL_PASSWORD (jeton API Cloudflare Email Sending: Edit)
```

**Jamais de secret dans Git** — vérifié : `.env` est dans `.gitignore` (3 règles). Le jeton Cloudflare actuel a été communiqué par messagerie : **le régénérer après la mise en production** est recommandé.

## 2. HTTPS / SSL avec Cloudflare

Le domaine utilisant déjà le proxy Cloudflare :

1. Dashboard Cloudflare → SSL/TLS → mode **Full (strict)** si vous installez un certificat d'origine, **Full** sinon
2. Créer un certificat d'origine Cloudflare (SSL/TLS → Certificats d'origine, validité 15 ans, gratuit) et l'installer dans Nginx
3. Alternative sans proxy orange-cloud : Let's Encrypt + certbot dans le conteneur Nginx

## 3. Lancement

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache route:cache view:cache  # optimise Laravel
docker compose exec app php artisan repes:backup  # premiere sauvegarde
```

## 4. Sauvegardes automatisées

Le scheduler Laravel est planifié : `repes:backup` chaque nuit à 02:00. **Le conteneur doit exécuter le scheduler** — ajouter au démarrage du conteneur ou en cron hôte :

```cron
* * * * * cd /chemin/repes && docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
```

Rétention : 7 quotidiennes + 4 hebdomadaires (dimanches). Test de restauration validé le 2026-12-02 (voir rapport).

## 5. Restauration après incident

```bash
# 1. Identifier la sauvegarde
ls storage/app/private/backups/

# 2. Recreer le schema
docker compose exec app php artisan migrate:fresh --force

# 3. Rejouer les donnees
gunzip -c storage/app/private/backups/repes-backup-XXXXXXXX-XXXXXX.sql.gz | \
  docker compose exec -T postgres psql -U repes -d repes

# 4. Verifier
docker compose exec app php artisan tinker --execute="echo App\Models\User::count();"
```

## 6. Nettoyage des données de démonstration

**Après sauvegarde complète**, appliquer `database/production-cleanup.sql` :

```bash
docker compose exec -T postgres psql -U repes -d repes < database/production-cleanup.sql
```

Puis créer les vrais comptes via l'administration (super administrateur → Utilisateurs → Inviter).

## 7. E-mails

SMTP Cloudflare configuré (`smtp.mx.cloudflare.net:465`, SMTPS). **Blocage actuel** : le plan Cloudflare gratuit n'envoie qu'aux destinataires vérifiés — **passer au plan Workers payant (~5$/mois) avant l'ouverture** ou utiliser le SMTP Netim des boîtes @repes.sn.

## 8. Contrôles de santé post-déploiement

- `https://repes.sn/` → portail 200, diaporama WebP fluide
- `https://repes.sn/login` → connexion d'un compte réel + 2FA
- Envoi d'un e-mail de test (réinitialisation mot de passe)
- `docker compose logs app --tail 50` → aucune erreur
- Sauvegarde du lendemain présente dans `storage/app/private/backups/`
