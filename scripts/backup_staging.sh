#!/usr/bin/env bash
set -Eeuo pipefail

PROJECT_DIR="${PROJECT_DIR:-/opt/zawodozapis}"
BACKUP_DIR="${BACKUP_DIR:-$PROJECT_DIR/backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"

cd "$PROJECT_DIR"
mkdir -p "$BACKUP_DIR"
test -f .env.staging || { echo "Missing $PROJECT_DIR/.env.staging" >&2; exit 1; }

docker compose exec -T db sh -c 'exec mysqldump --single-transaction --quick --routines --triggers -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
  | gzip -9 > "$BACKUP_DIR/mysql-$STAMP.sql.gz"

docker compose exec -T app tar -czf - -C /var/www/html/storage app/public \
  > "$BACKUP_DIR/storage-$STAMP.tar.gz"

find "$BACKUP_DIR" -type f -name '*.gz' -mtime "+$RETENTION_DAYS" -delete
echo "Created backups in $BACKUP_DIR: $STAMP"
