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

| Decision | Reason | Commit |
|---|---|---|
| MySQL for app and tests, not SQLite | SQLite stores decimals as floats; money must be exact. | Initial commit - Project, database and agents setup |
| Tests require a database name ending in `_test` | `RefreshDatabase` can never wipe a real database. | Initial commit - Project, database and agents setup |
| Local setup first, Sail optional | Sail covers machines without PHP or MySQL. | Initial commit - Project, database and agents setup |
| Sail credentials fixed in `compose.yaml` | One `.env.example` works for both setups. | Initial commit - Project, database and agents setup |
| `QUEUE_CONNECTION=sync` by default | No worker needed; use `database` + `queue:work` for background processing. | Initial commit - Project, database and agents setup |
| No Sanctum | Authentication is out of scope. | Initial commit - Project, database and agents setup |
| `league/csv` over `spatie/simple-excel` | More widely adopted; streams rows, so large files never load fully into memory. | Initial commit - Project, database and agents setup |
| `Model::shouldBeStrict()` outside production | Catches N+1 queries and attribute issues early. | Initial commit - Project, database and agents setup |
| No frontend build (Vite, Tailwind, npm) | The project is API-only. | Remove unused frontend scaffold and require pdo_mysql |
| CSV `investor_id` stored as `external_id`, with an internal auto-increment `id` | The client's ID identifies the investor; foreign keys stay internal. | Add import, investor, investment and import error models, factories and migrations |
| Unique `(investor_id, investment_date)` | One investment per investor per date, enforced by the database. | Add import, investor, investment and import error models, factories and migrations |
| Amounts as `DECIMAL(15,2)`, cast to strings in PHP | Money is never a float. | Add import, investor, investment and import error models, factories and migrations |
| ULIDs for imports | Import IDs appear in URLs; they are not guessable and sort by creation time. | Add import, investor, investment and import error models, factories and migrations |
| Import status as a string column with a PHP enum | Adding a status later needs no schema change. | Add import, investor, investment and import error models, factories and migrations |
| Rejected rows in an `import_errors` table, not a JSON column | Every rejection is kept (line, investor ID, reason) and can be paginated, with no size cap. | Add import, investor, investment and import error models, factories and migrations |
| Dates read strictly as `dd-mm-yyyy` | The sample is day-first; `07-02-2024` is 7 February, and impossible dates like `31-02-2024` are rejected, not rolled over. | Add row parser functionality |
| Amounts must be positive, with at most 2 decimals, and fit `DECIMAL(15,2)` | Never rounded or truncated silently; `1500.5` is stored as `1500.50`, parsed as a string. | Add row parser functionality |
| Whitespace around CSV values is trimmed before validation | Stray spaces from spreadsheet exports should not reject otherwise valid rows. | Add row parser functionality |
| Age must be 18–120 | Investors are adults; anything outside is a data error. | Add row parser functionality |
| Pint keeps test methods in camelCase | Laravel's preset renames them to snake_case; the project convention is camelCase. | Add row parser functionality |
| DTOs as plain `final readonly` classes in `app/Dto`, not `spatie/laravel-data` | Two small immutable objects don't justify another package; validation already lives in the parser. | Add row parser functionality |
| Upload returns `202 Accepted` with a `Location` header to the import status | The import runs as a queued job; under `sync` it has already finished when the response arrives. | Add investor CSV import |
| Header and at least one data row checked during the upload request | A wrong file fails fast with `422` instead of creating an import that can only fail. | Add investor CSV import |
| Exact header required: `investor_id,name,age,investment_amount,investment_date` | Columns are matched by name; a renamed or missing column is a different file format. | Add investor CSV import |
| Rows streamed with league/csv and processed in chunks of 1,000, one transaction per chunk | Memory stays flat for large files; a failed chunk never leaves half-written rows. | Add investor CSV import |
| Bulk upserts on `external_id` and `(investor_id, investment_date)` | Re-importing a file updates rows instead of duplicating them, in a handful of queries per chunk. | Add investor CSV import |
| Same investor and date twice in one file: the later row is rejected | The first occurrence wins; the rejection names the line it duplicates. | Add investor CSV import |
| Name and age come from the row with the latest investment date (`details_as_of`) | File order doesn't decide which details are current; an older file can't overwrite newer details. | Add investor CSV import |
| A retry resets the import's counters and errors before reprocessing | Upserts are idempotent, so a retried job never double-counts. | Add investor CSV import |
| Job: 3 tries, backoff 10 s then 60 s, 10-minute timeout, `WithoutOverlapping` per import | Transient failures retry; the same import is never processed twice at once; a final failure marks it `failed`. | Add investor CSV import |
| Rejected rows listed at `GET /api/v1/imports/{id}/errors`, cursor-paginated | The status stays small however many rows are rejected. | Add investor CSV import |
| `import_id` added to `Context` in the controller | Request and queued-job log lines share the import id. | Add investor CSV import |
| `TEMP`/`TMP` passed through to `php artisan serve` | On Windows, Laravel's dev server drops them, so PHP cannot store uploads and every upload fails. | Add investor CSV import |
| Averages rounded once, with exact integer arithmetic in SQL | MySQL's `AVG()` already rounds to 4 decimals, so `ROUND(AVG(x), 2)` would round twice; half away from zero, as required. | Add statistics endpoints |
| Average investment amount returned two ways: `per_investor` and `per_investment` | "Average investment amount" is ambiguous; per investor is the mean of investor totals, per investment the mean of single investments. | Add statistics endpoints |
| Total investments returns the count and the total amount | "Total investments" can mean either; returning both answers both readings. | Add statistics endpoints |
| Money and averages returned as decimal strings, with `currency: GBP` | JSON numbers are floats in most clients; strings keep the exact value. GBP is assumed, as the CSV has no currency. | Add statistics endpoints |
| Averages are `null` before any import | There is nothing to average; `0.00` would be a false figure. | Add statistics endpoints |
| Investors list uses cursor pagination: 100 per page by default, at most 1,000 (`422` above) | Keyset pagination stays fast at any depth and skips the `COUNT(*)` that page numbers need. | Add investors list and CSV export |
| Investment count and total per investor via `withCount` / `withSum` | Computed in the same SQL query as the page: one query per page, no N+1. | Add investors list and CSV export |
| CSV via `Accept: text/csv` or `?format=csv`; `406` for other formats | Standard content negotiation, plus a query parameter for browsers and links that can't set headers. | Add investors list and CSV export |
| CSV export returns all investors, streamed with `lazyById` | A download shouldn't be paginated; rows are written as they are read, so memory stays flat. | Add investors list and CSV export |
| JSON and CSV rows come from the same `InvestorResource` | One definition of the investor fields for both formats. | Add investors list and CSV export |
