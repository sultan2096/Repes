#!/bin/bash
# Script de déploiement production REPES DIGITAL - repes.sn
# Usage: bash deploy.sh
set -e
cd "$(dirname "$0")"

echo "=== 1/5 Verification Docker ==="
docker --version || { echo "Docker manquant"; exit 1; }

echo "=== 2/5 Configuration .env production ==="
if [ ! -f .env ]; then
    cp .env.production.example .env 2>/dev/null || cp .env.example .env
    # Generation des secrets
    APP_KEY="base64:$(openssl rand -base64 32)"
    DB_PASS="$(openssl rand -hex 16)"
    ADMIN_PASS="$(openssl rand -hex 8)"
    sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    sed -i "s|^APP_URL=.*|APP_URL=https://repes.sn|" .env
    sed -i "s|^APP_ENV=.*|APP_ENV=production|" .env
    sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" .env
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASS|" .env
    grep -q "^DB_PASSWORD" .env || echo "DB_PASSWORD=$DB_PASS" >> .env
    grep -q "^POSTGRES_PASSWORD" .env || echo "POSTGRES_PASSWORD=$DB_PASS" >> .env
    grep -q "^REPES_ADMIN_EMAIL" .env || echo "REPES_ADMIN_EMAIL=admin@repes.sn" >> .env
    grep -q "^REPES_ADMIN_PASSWORD" .env || echo "REPES_ADMIN_PASSWORD=$ADMIN_PASS" >> .env
    echo "MOT DE PASSE ADMIN: $ADMIN_PASS" | tee .admin-password.txt
    echo "(conservez-le precieusement, il est aussi dans .admin-password.txt)"
else
    echo ".env existe deja, conservation."
fi

echo "=== 3/5 Lancement des conteneurs ==="
docker compose up -d --build

echo "=== 4/5 Migrations base de donnees ==="
sleep 15
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --class=RolesPermissionsSeeder --force 2>/dev/null || true
docker compose exec -T app php artisan db:seed --force 2>/dev/null || true
docker compose exec -T app php artisan storage:link 2>/dev/null || true

echo "=== 5/5 Verification ==="
sleep 5
curl -s -o /dev/null -w "Application locale: HTTP %{http_code}\n" http://localhost:8080/
docker compose ps --format "table {{.Name}}\t{{.Status}}"

echo ""
echo "=== DEPLOIEMENT TERMINE ==="
echo "Prochaine etape: installer cloudflared pour rendre repes.sn public"
