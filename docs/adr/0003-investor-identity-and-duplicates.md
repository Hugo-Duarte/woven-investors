# ADR 0003: Investor identity, duplicates and current details

Status: Accepted

## Context

Each CSV row holds an investor (`investor_id`, `name`, `age`) and one investment (`investment_amount`, `investment_date`). The brief says an investor can have only one investment per date. The sample has two different investors called "Lisa Williams" (IDs 1012 and 1118), so names can't identify investors. The same file may be uploaded again, and later files may correct earlier ones.

## Decision

- **Identity:** the CSV `investor_id` identifies the investor. It is stored as `investors.external_id` (unique), next to an internal auto-increment `id` used for foreign keys. The API only exposes the client's ID. Names are never matched.
- **One investment per investor per date:** a unique index on `investments (investor_id, investment_date)` enforces it in the database.
- **Re-imports:** investors and investments are written with bulk upserts on those unique keys (`INSERT … ON DUPLICATE KEY UPDATE`). Importing the same file again updates rows instead of duplicating them. The same investor and date in a later file is treated as a correction: the amount is updated.
- **Duplicates within one file:** the first occurrence wins; the later row is rejected and recorded in `import_errors` with the line it duplicates. Silently letting the later row overwrite the first would hide a problem in the client's data.
- **Current name and age:** they come from the row with the latest investment date, recorded as `details_as_of`. A file, or a later chunk of the same file, with an older date never overwrites newer details. File order doesn't matter.
- **Missing rows are not deletions:** an investor absent from a later file is kept.
- **Dates:** read strictly as `dd-mm-yyyy` (`07-02-2024` is 7 February). Impossible dates such as `31-02-2024` are rejected, not rolled over.
- **Age:** must be 18–120.

## Consequences

- Imports are idempotent: the same file, or a retried job, gives the same data.
- An investment records only the import that last wrote it, not the one that first created it.
- Age is stored as given, so it goes stale over time; a date of birth would not.
- The set of `investor_id|date` keys seen in a file is kept in memory for the whole import: fine for 100,000 rows, a limit for files of many millions.
- Two different imports running at the same time can race: each reads the stored `details_as_of` before writing, so the one that commits last wins even if its date is older. One import at a time (or a single worker) avoids it; a conditional update in SQL would fix it.

## Alternatives considered

- **Match investors by name:** wrong for the sample's two Lisa Williams.
- **Reject duplicates across files:** would make re-importing the same file fail.
- **Last row in the file wins:** depends on file order, and hides duplicate rows.
