# Zawodozapis — Deployment 1: Docker Compose na Ubuntu 22.04

Dokument opisuje wyłącznie staging. Nie jest zgodą na uruchomienie płatności produkcyjnych ani zmianę istniejących VirtualHostów innych stron.

## Architektura

Apache hosta (:80/:443) przekazuje ruch przez osobny VirtualHost do 127.0.0.1:18080, czyli kontenera Nginx. Nginx przekazuje PHP do app:9000. db:3306 jest dostępne wyłącznie w prywatnej sieci Compose. queue i scheduler używają tego samego obrazu aplikacji. MySQL i storage mają nazwane wolumeny.

## Przygotowanie VPS

Nie kopiować lokalnego .env na serwer:

```bash
sudo mkdir -p /opt/zawodozapis
sudo chown "$USER":"$USER" /opt/zawodozapis
git clone <PRIVATE_REPOSITORY_URL> /opt/zawodozapis
cd /opt/zawodozapis
cp .env.staging.example .env.staging
chmod 600 .env.staging
```

W .env.staging ustawić APP_URL, osobny APP_KEY, losowe hasła MySQL, SMTP i wyłącznie sandboxowe dane operatorów. Nie commitować pliku.

```bash
docker compose --env-file .env.staging build app
docker compose --env-file .env.staging run --rm app php artisan key:generate --show
nano .env.staging
```

key:generate --show nie zapisuje pliku; wygenerowaną wartość wkleić ręcznie.

## Walidacja i budowa

```bash
STAGING_ENV_FILE=.env.staging.example docker compose --env-file .env.staging.example config
docker build --target runtime -t zawodozapis:staging .
docker build --target web -t zawodozapis:web-staging .
```

Na VPS po uzupełnieniu sekretów:

```bash
docker compose config
docker compose config --images
docker compose build --pull
```

.dockerignore wyklucza sekrety, vendor, node_modules, testy i lokalne artefakty.

## Start i migracje

```bash
docker compose up -d db
docker compose ps
docker compose logs --tail=100 db
```

Migracje są kontrolowane i nie uruchamiają się przy starcie kontenerów:

```bash
./scripts/backup_staging.sh
docker compose run --rm app php artisan migrate --force
docker compose run --rm app php artisan storage:link
docker compose up -d app nginx queue scheduler
```

Przed migracją wykonać backup i sprawdzić healthcheck bazy. Nie używać migrate:fresh, migrate:refresh ani db:wipe.

Administratora utworzyć interaktywnie:

```bash
docker compose run --rm app php artisan tinker
```

W Tinkerze:

```php
$password = trim(fgets(STDIN));
AppModelsUser::create(['name' => 'Staging Admin', 'email' => 'admin-staging@example.org', 'password' => $password]);
```

## Apache i Certbot

Użyć [przykładowego VirtualHosta](../deploy/apache/zawodozapis-staging.conf.example) jako osobnego pliku. Nie nadpisywać konfiguracji pozostałych stron.

```bash
sudo a2enmod proxy proxy_http headers ssl rewrite
sudo apachectl configtest
sudo systemctl reload apache2
```

Najpierw zastąpić staging.example.org właściwą subdomeną i wykonać Certbot wyłącznie dla niej. VirtualHost ustawia ProxyPreserveHost, ProxyPass, ProxyPassReverse, X-Forwarded-Proto i X-Forwarded-Port. Laravel ufa tylko zakresom z TRUSTED_PROXIES, dlatego APP_URL=https://... i podpisane URL-e zachowują HTTPS.

## Diagnostyka

```bash
docker compose ps
docker compose logs --tail=200 app
docker compose logs --tail=200 nginx
docker compose logs --tail=200 queue
docker compose logs --tail=200 scheduler
docker compose exec db mysqladmin ping -h 127.0.0.1 -u"$MYSQL_USER" -p"$MYSQL_PASSWORD"
docker compose exec app php artisan about
docker compose exec app php artisan schedule:list
docker compose exec app php artisan queue:failed
curl -fsS https://staging.example.org/up
```

Worker działa jako queue:work --tries=3 --timeout=60 --sleep=3, a DB_QUEUE_RETRY_AFTER=90 daje margines, aby zadanie nie zostało przejęte drugi raz przed timeoutem. Scheduler działa jako schedule:work. Wygaszanie rezerwacji jest zarejestrowane w routes/console.php jako everyMinute().

Test kolejki wykonać przez kontrolowany job, obserwując docker compose logs -f queue oraz tabelę jobs.

## Backup i restore

```bash
chmod +x scripts/backup_staging.sh
BACKUP_DIR=/var/backups/zawodozapis RETENTION_DAYS=14 ./scripts/backup_staging.sh
```

Skrypt tworzy mysqldump --single-transaction, archiwum storage/app/public i usuwa pliki starsze niż ustawiona retencja. Backup należy kopiować poza VPS przez szyfrowany kanał. Procedura odtworzenia jest w [restore_staging.md](../scripts/restore_staging.md).

Przykładowy cron po zweryfikowaniu ścieżek:

```cron
30 2 * * * cd /opt/zawodozapis && BACKUP_DIR=/var/backups/zawodozapis ./scripts/backup_staging.sh >> /var/log/zawodozapis-backup.log 2>&1
```

## Aktualizacja i rollback

```bash
./scripts/backup_staging.sh
git fetch --all --tags
git checkout <TAG_LUB_COMMIT>
docker compose build --pull
docker compose up -d app nginx queue scheduler
docker compose run --rm app php artisan migrate --force
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
docker compose restart app nginx queue scheduler
```

Rollback kodu nie cofa migracji:

```bash
git checkout <POPRZEDNI_TAG_LUB_COMMIT>
docker compose build
docker compose up -d app nginx queue scheduler
```

Nie wykonywać automatycznego migrate:rollback na bazie staging bez planu i backupu. Nie używać docker compose down -v, ponieważ usunęłoby trwałe wolumeny.

## Zakres

- Nie wykonano żadnych operacji na zdalnym VPS.
- Nie dodano Redis ani php artisan serve.
- MySQL nie ma publicznego portu.
- Płatności staging muszą używać sandboxów.
- Przed startem potwierdzić DNS, porty 80/443, Certbot, wersje Docker Compose i politykę backupów na konkretnym VPS.

