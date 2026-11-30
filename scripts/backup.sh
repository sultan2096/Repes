#!/bin/sh
set -eu
BACKUP_DIR=${BACKUP_DIR:-backups}
STAMP=$(date +%Y%m%d-%H%M%S)
mkdir -p "$BACKUP_DIR"
pg_dump --host="${DB_HOST:-postgres}" --username="${DB_USERNAME:-repes}" --format=custom --file="$BACKUP_DIR/repes-db-$STAMP.dump" "${DB_DATABASE:-repes}"
tar -czf "$BACKUP_DIR/repes-storage-$STAMP.tar.gz" -C storage/app .
find "$BACKUP_DIR" -name 'repes-db-*.dump' -mtime +30 -delete
find "$BACKUP_DIR" -name 'repes-storage-*.tar.gz' -mtime +30 -delete
echo "Sauvegarde créée : repes-db-$STAMP.dump et repes-storage-$STAMP.tar.gz"
