# Installation REPES DIGITAL

## Docker — démarrage en une commande

Prérequis : Docker Desktop avec Compose.

```bash
docker compose up --build
```

La plateforme est ensuite disponible sur `http://localhost:8080`. L’entrypoint applique les migrations, charge les rôles/permissions et crée le premier administrateur si `REPES_ADMIN_EMAIL` et `REPES_ADMIN_PASSWORD` sont fournis.

Compte de démonstration local si non changé : `admin.demo@repes.local` / `Demo-Repes-123!` (à supprimer avant production).

## Variables importantes

- `APP_OFFER=essential|intermediate|complete` : active l’offre sans changer le code.
- `FEATURE_SURVEILLANCE=true|false` : active l’option surveillance participative, indépendamment de l’offre.
- `AI_PROVIDER=anthropic|openai`, `AI_API_KEY`, `AI_MODEL`, `AI_BASE_URL` : configurent le fournisseur IA. Aucune clé ne doit être commitée.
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

Pour le développement : `npm run dev` dans un terminal séparé.

## Vérification

```bash
php artisan test
```

Les tests couvrent le socle de sécurité, le PTBA, la validation des avancements, les rapports, la GED, les comptes rendus, l’IA et la surveillance participative.
