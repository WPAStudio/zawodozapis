# Restore staging

Restore only into the staging Compose project and only after stopping application writers.

```bash
cd /opt/zawodozapis
docker compose stop queue scheduler app
gunzip -c backups/mysql-YYYYMMDDTHHMMSSZ.sql.gz \
  | docker compose exec -T db sh -c 'exec mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'
docker compose exec -T app tar -xzf - -C /var/www/html/storage < backups/storage-YYYYMMDDTHHMMSSZ.tar.gz
docker compose start app queue scheduler
```

Before restoring, verify the file checksum and database name. Copy archives to storage outside the VPS using an authenticated channel (for example `rsync` over SSH or object storage with server-side encryption); do not treat the Docker volume as the only backup.
