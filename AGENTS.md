# Agent rules – Woven investor import

## Scope and process
- Work one step at a time as instructed. Stop and summarise what changed and any decision made. No commit or push.
- Do not install composer packages, unless explicit in the allowed list. Allowed: league/csv; laravel/sail (dev, optional Docker setup).
- No interfaces, layers or "future-proofing" beyond the agreed step.
- When a new decision comes up, add it to the README decisions table straight away.
- Never read, print, search or edit `.env`. 
- Running `php artisan` / `composer` commands that load the `.env` it is fine. 
- To change a setting, edit `.env.example` and ask the developer to update `.env` themselves.
- Avoid using code comments unless these are needed to explain complexity that is not perceptible from the code.

## Laravel conventions
- Always use `php artisan make:*` to create PHP classes (`make:class` for data objects, `make:enum`, `make:job`, …).
- Controllers are thin (HTTP only). Validation in Form Requests. Output via API Resources, never hand-built arrays.
- Business logic in `app/Services`. Models hold only relationships, casts and scopes.
- Use Laravel features before plain PHP: collections, Storage, Validator, Date/Carbon, Context.
  Plain PHP is allowed only if it generates a performance improvement; ask for review before introducing it.
- Use constructor injection in services.
- `declare(strict_types=1)`; classes `final` by default; data objects `readonly`; all properties and return types typed.
- No docblocks that only repeat or refine types (`@return`, `@use`, `@extends`, `@var`): native types only. Leave Laravel's own skeleton files as they are.

## Data correctness
- Money is never a float: decimal strings in PHP, DECIMAL(15,2) in MySQL, sums and averages in SQL.
- Averages: 2 decimal places, half away from zero, rounded once at the end.
- Dates: validate with `date_format:d-m-Y`, convert with `CarbonImmutable::createFromFormat('!d-m-Y', …)`.
- Never load a whole table into memory: use chunk, lazyById or cursor. `Model::shouldBeStrict()` outside production.
- Never silently skip a bad row: reject it and record the reason.

## API
- Routes under `/api/v1` (`Route::prefix('v1')`). JSON payload wrapped in `data`. Correct status codes (202, 422, 404, 406).
- API errors are always JSON.
- Add `import_id` to `Context` in the controller, so request and job log lines share it.

## Tests
- PHPUnit with `#[Test]` attributes and camelCase names (e.g. `rejectsDuplicateInvestorAndDateInSameFile`).
- Slim and meaningful: one test per business rule, Arrange / Act / Assert, test behaviour not internals.
- Mock only real external boundaries. For framework services use Laravel fakes (Queue::fake, Storage::fake).
  Do not mock Eloquent or the database: use RefreshDatabase on the MySQL test database.
- Factories for models; small CSV fixtures written inside the test; the full sample file in one end-to-end test only.
- No repeated test data: shared rows live in `tests/Fixtures` (e.g. `InvestorRows::make([...])` overrides only the field under test); repeated values become constants, repeated input sets become data providers, and repeated act-and-assert steps become private helpers.
- Tests refuse to run unless the database name ends in `_test`.
- Run tests with `composer test` (local MySQL; the test database is set in `phpunit.xml` and must end in `_test`).

## Before each commit
- `vendor/bin/pint` and `composer test` must pass. Suggest conventional commit messages.
- Comments explain why, never what.
