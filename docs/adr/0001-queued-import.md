# ADR 0001: Import as a queued job with a status resource

Status: Accepted

## Context

Files can have 10,000+ rows. Parsing, validating and writing them inside the upload request would tie the request to the file size and lose all progress on a timeout. Clients also need to know which rows were rejected and why.

## Decision

- `POST /api/v1/imports` validates the file itself (type, size, exact header, at least one data row) and returns `422` straight away if it is wrong.
- A valid file is stored, an `imports` row is created and `ProcessInvestorImport` is dispatched. The response is `202 Accepted` with a `Location` header pointing to `GET /api/v1/imports/{id}`.
- The import moves through `pending → processing → completed | completed_with_errors | failed`. Status is a string column with a PHP enum, so a new status needs no schema change. Import IDs are ULIDs: they appear in URLs, are not guessable and sort by creation time.
- `InvestorImportService` streams the file with league/csv and processes it in chunks of 1,000 rows, one transaction per chunk. The file is never loaded whole, so memory stays low (only the set of keys used to spot duplicates grows with the file), and a failed chunk never leaves half-written rows.
- Rejected rows go to `import_errors` (line, raw investor ID, reason), listed at `GET /api/v1/imports/{id}/errors` with cursor pagination. No row is skipped silently and the list has no size cap.
- The job is a thin wrapper: 3 tries, backoff of 10 s then 60 s, a 10-minute timeout, and `WithoutOverlapping` per import. A retry resets the import's counters and errors first; writes are upserts, so nothing is counted twice. A final failure marks the import `failed`.
- The controller adds `import_id` to Laravel's `Context`, so the request's and the job's log lines carry the same id.
- `.env.example` sets `QUEUE_CONNECTION=sync`, so the project runs without a worker.

## Consequences

- Under `sync` the job runs inside the request: the `202` response already shows `completed`. That is still correct, since `202` means "accepted for processing". The controller reloads the import before responding so the body shows its real state.
- `sync` ignores retries and backoff; a failure surfaces as a `500`. With `QUEUE_CONNECTION=database` and `php artisan queue:work`, uploads return at once and the job retries as configured.
- Each chunk commits on its own, so an import that fails halfway leaves its earlier chunks in place, and readers can see a partly finished import. See "Next steps" in the README.
- The worker reads the file from the local disk. With separate web and worker machines, files must move to shared storage such as S3.

## Alternatives considered

- **Synchronous import in the request:** simplest, but the response time grows with the file and a timeout loses everything.
- **Errors as a JSON column on `imports`:** needs a size cap and can't be paginated.
- **`Bus::batch` with one job per chunk:** parallel, but needs ordering for the "latest date wins" rule and more moving parts than this brief needs.
