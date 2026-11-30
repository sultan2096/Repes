# Installation REPES DIGITAL

## Docker â€” dÃ©marrage en une commande

PrÃ©requis : Docker Desktop avec Compose.

```bash
docker compose up --build
# si le port 8080 est occupé :
# HTTP_PORT=8090 docker compose up --build
```

La plateforme est ensuite disponible sur `http://localhost:8080`. Lâ€™entrypoint applique les migrations, charge les rÃ´les/permissions et crÃ©e le premier administrateur si `REPES_ADMIN_EMAIL` et `REPES_ADMIN_PASSWORD` sont fournis.

DonnÃ©es de dÃ©monstration : elles sont chargÃ©es automatiquement en environnement `local`/`testing`, ou en dÃ©finissant `REPES_SEED_DEMO=true`. Compte de dÃ©monstration : `admin.demo@repes.local` / `Demo-Repes-123!` (Ã  ne jamais activer en production).

## Variables importantes

- `APP_OFFER=essential|intermediate|complete` : active lâ€™offre sans changer le code.
- `FEATURE_SURVEILLANCE=true|false` : active lâ€™option surveillance participative, indÃ©pendamment de lâ€™offre.
- `AI_PROVIDER=anthropic|openai`, `AI_API_KEY`, `AI_MODEL`, `AI_BASE_URL` : configurent le fournisseur IA. Aucune clÃ© ne doit Ãªtre commitÃ©e.
- `DB_*` : PostgreSQL en production.
- `REPES_ADMIN_EMAIL`, `REPES_ADMIN_PASSWORD` : initialisation du super administrateur.

## Installation hors Docker

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Pour le dÃ©veloppement : `npm run dev` dans un terminal sÃ©parÃ©.

## VÃ©rification

```bash
php artisan test
# couverture mesurée dans un conteneur PHP 8.3 :
# docker build -f Dockerfile.ci -t repes-ci . && docker run --rm repes-ci
```

Les tests couvrent le socle de sÃ©curitÃ©, le PTBA, la validation des avancements, les rapports, la GED, les comptes rendus, lâ€™IA et la surveillance participative.

## Production

Voir [production.md](production.md) pour la mise en production complète (HTTPS, SMTP, sauvegardes, supervision).
