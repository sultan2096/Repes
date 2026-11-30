#!/bin/sh
set -eu
if [ $# -ne 2 ]; then echo "Usage: $0 <dump-db> <archive-storage>"; exit 1; fi
DB_DUMP=$1
STORAGE_ARCHIVE=$2
[ -f "$DB_DUMP" ] || { echo "Dump introuvable"; exit 1; }
[ -f "$STORAGE_ARCHIVE" ] || { echo "Archive storage introuvable"; exit 1; }
echo "Cette opération remplace les données actuelles. Tapez RESTAURER pour continuer."
read -r CONFIRM
[ "$CONFIRM" = "RESTAURER" ] || exit 1
pg_restore --host="${DB_HOST:-postgres}" --username="${DB_USERNAME:-repes}" --dbname="${DB_DATABASE:-repes}" --clean --if-exists "$DB_DUMP"
tar -xzf "$STORAGE_ARCHIVE" -C storage/app
php artisan migrate --force
echo "Restauration terminée"
