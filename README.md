# Woven Investors – investor import API

Imports investor CSV files into MySQL and exposes the data through a JSON API.
Built with Laravel 13, PHP 8.4 and MySQL 8.4.

## Quick start

Requires PHP 8.4+ (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`), Composer and MySQL 8.

```sql
CREATE DATABASE woven;
CREATE DATABASE woven_test;
```

```bash
cp .env.example .env   # then set DB_USERNAME and DB_PASSWORD
composer setup
composer test
php artisan serve
```

## Alternative: Docker (Laravel Sail)

On Windows, run inside WSL2 (Ubuntu) with the repo in the WSL filesystem.

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
cp .env.example .env
./vendor/bin/sail up -d --wait
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail test
```

The app runs at http://localhost. If a port is taken, set `APP_PORT` or `FORWARD_DB_PORT` in `.env`. Clean up with `./vendor/bin/sail down -v`.

## Decisions

| Decision | Reason |
|---|---|
| MySQL for app and tests, not SQLite | SQLite stores decimals as floats; money must be exact. |
| Tests require a database name ending in `_test` | `RefreshDatabase` can never wipe a real database. |
| Local setup first, Sail optional | Sail covers machines without PHP or MySQL. |
| Sail credentials fixed in `compose.yaml` | One `.env.example` works for both setups. |
| `QUEUE_CONNECTION=sync` by default | No worker needed; use `database` + `queue:work` for background processing. |
| No Sanctum | Authentication is out of scope. |
| `league/csv` over `spatie/simple-excel` | More widely adopted; streams rows, so large files never load fully into memory. |
| `Model::shouldBeStrict()` outside production | Catches N+1 queries and attribute issues early. |
