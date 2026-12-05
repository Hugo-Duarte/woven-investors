# Woven Investors – investor import API

Imports investor CSV files into MySQL and exposes the data through a JSON API: an upload endpoint with import status and rejected rows, three statistics, and a list of unique investors (JSON or CSV).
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

Imports run on the `sync` queue by default, so no worker is needed. For background processing, set `QUEUE_CONNECTION=database` and run `php artisan queue:work`.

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

## API

All routes are under `/api/v1`. JSON responses are wrapped in `data`; errors are always JSON, with a `message`.

| Method | Path | Response |
|---|---|---|
| POST | `/imports` | `202` + `Location`; `422` for a wrong file |
| GET | `/imports/{id}` | Status and row counts |
| GET | `/imports/{id}/errors` | Rejected rows (line, investor ID, reason), cursor-paginated |
| GET | `/statistics/average-age` | `average_age` |
| GET | `/statistics/average-investment-amount` | `per_investor`, `per_investment`, `currency` |
| GET | `/statistics/total-investments` | `total_investments` (count), `total_amount`, `currency` |
| GET | `/investors` | Investors with `investments_count` and `total_investment_amount`, cursor-paginated (`per_page` 1–1000, default 100) |
| GET | `/investors` with `Accept: text/csv` or `?format=csv` | All investors as a CSV download; `406` for other formats |

With `php artisan serve` running (the sample file is in the repo):

```bash
curl -i -H "Accept: application/json" -F "file=@tests/Fixtures/investors.csv" http://127.0.0.1:8000/api/v1/imports
curl -H "Accept: application/json" http://127.0.0.1:8000/api/v1/statistics/average-investment-amount
curl -H "Accept: text/csv" -o investors.csv http://127.0.0.1:8000/api/v1/investors
```

On Windows PowerShell, use `curl.exe`.

**Postman:** import `docs/postman/woven-investors.postman_collection.json`. Choose `tests/Fixtures/investors.csv` as the file in "Upload CSV"; the upload saves the import id for the status and errors requests. With Sail, set the `baseUrl` variable to `http://localhost/api/v1`.

## Decisions at a glance

The reasoning behind the three main decisions is in [docs/adr](docs/adr).

| Decision | Reason |
|---|---|
| Upload returns `202` + `Location`; a queued job imports the file ([ADR 0001](docs/adr/0001-queued-import.md)) | Response time doesn't grow with the file; status and rejected rows are their own resources. |
| `sync` queue by default | Runs with no worker; switch to `database` for real background processing. |
| Wrong header or empty file rejected during the upload (`422`) | Fails fast instead of creating an import that can only fail. |
| Streamed reading, chunks of 1,000, one transaction per chunk | The file is never loaded whole, so memory stays low; a failed chunk leaves no half-written rows. |
| Every rejected row recorded in `import_errors` with its line and reason | No row is skipped silently. |
| Money as `DECIMAL(15,2)` and decimal strings, never floats ([ADR 0002](docs/adr/0002-money-and-averages.md)) | Amounts and totals stay exact. |
| Averages rounded once, half away from zero, in SQL | MySQL's `AVG()` already rounds to 4 places, so `ROUND(AVG())` would round twice. |
| Average amount per investor **and** per investment; total as count **and** amount | The brief's wording allows both readings. |
| CSV `investor_id` identifies the investor ([ADR 0003](docs/adr/0003-investor-identity-and-duplicates.md)) | Names aren't unique: the sample has two Lisa Williams. |
| Unique keys plus bulk upserts | Re-imports and retries never duplicate data. |
| Same investor and date twice in one file: the later row is rejected | A data problem in the file isn't hidden. |
| Name and age from the row with the latest investment date | File order doesn't decide which details are current. |
| Cursor pagination, totals via `withCount` / `withSum` | One query per page, fast at any depth. |
| CSV export streams all investors with `lazyById` | A download isn't paginated; memory stays flat. |
| MySQL for the tests too, not SQLite | SQLite stores decimals as floats. |

## Data notes

From the sample file (`tests/Fixtures/investors.csv`, 200 rows):

- Investor IDs 1001–1200 are all unique, so each investor has one investment.
- Dates are `dd-mm-yyyy`; 74 of them would be read as a different, still valid, date if read month-first (e.g. `07-02-2024`).
- 12 amounts have one decimal place (`65339.2` is stored as `65339.20`).
- Names include titles and suffixes ("Mr. Zachary Hart") and are stored as received.
- Results: total `103479271.28` (GBP assumed), average investment `517396.36` (both readings), average age `47.04`.

## Scalability

- **Import:** streamed with league/csv, never loaded whole; chunks of 1,000 with bulk upserts, a few queries per chunk.
- **Statistics:** single aggregate queries in MySQL.
- **Investors list:** cursor (keyset) pagination with totals as subqueries: one query per page.
- **CSV export:** `lazyById` in batches of 1,000, written row by row.

Measured on a desktop with local MySQL 8.4 (generated files):

| Rows | Time | Peak memory |
|---|---|---|
| 10,000 | 3.0 s | 32 MB |
| 100,000 | 51 s | 43 MB |

Known limits: the in-file duplicate check keeps every `investor_id|date` key in memory; time grows faster than the row count; two imports running at the same time can let older details overwrite newer ones (see ADR 0003); uploads are capped at 20 MB, and PHP's default `upload_max_filesize` (2 MB, about 48,000 rows like the sample's) may need raising.

## Structure

- `app/Http`: thin controllers, Form Requests for validation and content negotiation, API Resources for every response.
- `app/Services`: `Import\CsvReader`, `Import\InvestorRowParser`, `Import\InvestorImportService`, `StatisticsService`, `InvestorService`.
- `app/Jobs/ProcessInvestorImport`: retry and failure behaviour only; the work is in the service.
- `app/Dto`: immutable `final readonly` data objects passed between them.
- `app/Models`: relationships, casts and one scope.

## Testing

```bash
composer test
```

28 tests (41 cases with data providers), written before the code in each step that adds behaviour. They run on the MySQL `woven_test` database (set in `phpunit.xml`) and refuse to run against any database whose name doesn't end in `_test`. Most go through HTTP, with Laravel's fakes for storage and the queue; nothing in the database is mocked. The full sample file is used in one end-to-end test; other tests build small CSV files from shared fixtures.

## Development notes

- `Model::shouldBeStrict()` outside production catches N+1 queries and attribute mistakes.
- `pint.json` keeps test methods in camelCase (Laravel's preset renames them to snake_case).
- DTOs are plain readonly classes; `spatie/laravel-data` would add a package for a few small objects.
- `InvestorService` builds CSV rows from `InvestorResource`, so JSON and CSV share one field list; the cost is a service depending on an HTTP class.
- CSV exports escape values starting with `=`, `+`, `-` or `@`, so investor names can't run as spreadsheet formulas.
- Queue `retry_after` defaults to 660 s, above the job's 600 s timeout, so a slow import is never handed to a second worker.
- `AppServiceProvider` passes `TEMP`/`TMP` and the `DB_*` credentials to `php artisan serve`, which otherwise drops them: on Windows every upload fails, and under Sail the web server ignores `compose.yaml`'s database settings.
- No frontend build: the project is API-only.
- `AGENTS.md` holds the rules followed while building it.

## Next steps

- **Shared file storage:** store uploads on S3 and read them as a stream, so web servers and workers can run on separate machines.
- **Atomic imports:** load into a staging table and publish in one step, so readers never see a partly finished import.
- **Authentication and tenancy:** API tokens, and investors scoped per client.
- **Second data provider:** identify investors by `(source, external_id)`.
- **Notifications:** an `InvestorImportCompleted` event for a webhook or email, instead of polling.
- **Cached statistics,** refreshed when an import finishes.
- **Idempotency key** on uploads, so a client retry doesn't create a second import.
- **Date of birth** instead of age, which goes stale.

## AI use

Built with Claude Code. The design was discussed and a plan agreed before any code was written; the build then followed it in seven steps, under the rules in `AGENTS.md`:

0. Setup: project, MySQL, test guard, Sail.
1. Schema: migrations, models, factories.
2. Row parser and its validation rules.
3. Import: upload, queued job, status and rejected rows.
4. Statistics endpoints.
5. Investors list and CSV export.
6. Documentation: README, ADRs, Postman collection.

I reviewed, adjusted and committed every step.
