# Woven Investors – investor import API

Imports investor CSV files into MySQL and exposes them through a JSON API: upload with import status and rejected rows, three statistics, and a list of unique investors (JSON or CSV).
Laravel 13, PHP 8.4, MySQL 8.4.

## Quick start

Requires PHP 8.4+ (`pdo_mysql`, `mbstring`, `fileinfo`), Composer and MySQL 8.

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

Imports run on the `sync` queue, so no worker is needed. For background processing, set `QUEUE_CONNECTION=database` and run `php artisan queue:work`.

### Docker (Laravel Sail)

On Windows, run inside WSL2 with the repo in the WSL filesystem.

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
cp .env.example .env
./vendor/bin/sail up -d --wait
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail test
```

The app runs at http://localhost (set `APP_PORT` / `FORWARD_DB_PORT` in `.env` if a port is taken). Stop with `./vendor/bin/sail down -v`.

## API

All routes are under `/api/v1`. JSON responses are wrapped in `data`; errors are always JSON, with a `message`.

| Method | Path | Response |
|---|---|---|
| POST | `/imports` | `202` + `Location`; `422` for a wrong file |
| GET | `/imports/{id}` | Status and row counts |
| GET | `/imports/{id}/errors` | Rejected rows (line, investor ID, reason) |
| GET | `/statistics/average-age` | `average_age` |
| GET | `/statistics/average-investment-amount` | `per_investor`, `per_investment` |
| GET | `/statistics/total-investments` | `total_investments` (count), `total_amount` |
| GET | `/investors` | Investors with investment count and total, cursor-paginated (`per_page` 1–1000) |
| GET | `/investors` with `Accept: text/csv` or `?format=csv` | All investors as CSV; `406` for other formats |

```bash
curl -i -H "Accept: application/json" -F "file=@tests/Fixtures/investors.csv" http://127.0.0.1:8000/api/v1/imports
curl -H "Accept: application/json" http://127.0.0.1:8000/api/v1/statistics/average-investment-amount
curl -H "Accept: text/csv" -o investors.csv http://127.0.0.1:8000/api/v1/investors
```

A Postman collection is in `docs/postman` (with Sail, set `baseUrl` to `http://localhost/api/v1`).

## Key decisions

Full reasoning in [docs/adr](docs/adr).

- **Queued import** ([ADR 0001](docs/adr/0001-queued-import.md)): upload returns `202`; the file is streamed in chunks of 1,000, one transaction per chunk. A wrong header or empty file is rejected at upload (`422`); every bad row is recorded with its line and reason.
- **Money** ([ADR 0002](docs/adr/0002-money-and-averages.md)): `DECIMAL(15,2)` and decimal strings, never floats. Averages are rounded once, half away from zero, in SQL. The average amount is given per investor and per investment, and the total as count and amount, since the brief allows both readings.
- **Identity and duplicates** ([ADR 0003](docs/adr/0003-investor-identity-and-duplicates.md)): the CSV `investor_id` identifies the investor (the sample has two Lisa Williams). Unique keys plus bulk upserts make re-imports idempotent; a repeated investor and date in one file is rejected; name and age come from the latest investment date.
- **Investors list:** cursor pagination with totals in one query per page; the CSV export streams with `lazyById` and escapes spreadsheet formulas.
- **Tests on MySQL**, not SQLite, which stores decimals as floats.

## Assumptions from the sample data

- Dates are `dd-mm-yyyy` (74 would be valid but different if read month-first).
- Age must be 18–120.
- Amounts are GBP and must be positive; one-decimal amounts (`65339.2`) are stored as `65339.20`.
- Names are stored as received, titles included.
- Results: total `103479271.28`, average investment `517396.36`, average age `47.04`.

## Scalability

Measured with local MySQL 8.4: 10,000 rows in 3.0 s (32 MB peak), 100,000 rows in 51 s (43 MB).

Known limits: the in-file duplicate check keeps every `investor_id|date` key in memory; two imports running at once can let older details overwrite newer ones (ADR 0003); uploads are capped at 20 MB, and PHP's default 2 MB `upload_max_filesize` (about 48,000 rows) may need raising.

## Testing

`composer test` runs 41 cases on the MySQL `woven_test` database and refuses any database not ending in `_test`. Tests go through HTTP with Laravel's storage and queue fakes; the database is never mocked.

## Next steps

- Uploads on S3, so web servers and workers can run on separate machines.
- Staging table and atomic publish, so readers never see a half-finished import.
- API authentication and per-client investors, identified by `(source, external_id)`.
- Completion event (webhook or email) instead of polling; cached statistics.
- Idempotency key on uploads; date of birth instead of age.

## AI use

Built with Claude Code. A design and plan were agreed before any code was written, then built in seven steps under the rules in `AGENTS.md`: setup, schema, row parser, import, statistics, investors list and export, documentation. I reviewed, adjusted and committed every step.
