# ADR 0002: Money as exact decimals, averages rounded once

Status: Accepted

## Context

Investment amounts are money. Floats can't represent most decimal amounts exactly, so sums and averages drift. The brief asks for an average age, an average investment amount and total investments, without defining the rounding or what "average investment amount" and "total investments" mean.

## Decision

- **Storage:** `amount` is `DECIMAL(15,2)` in MySQL and a decimal string in PHP (`decimal:2` cast). Amounts are never converted to floats.
- **Parsing:** an amount must be positive, have at most 2 decimal places and fit `DECIMAL(15,2)`. It is padded as a string (`1500.5` → `1500.50`), never rounded or truncated.
- **Calculation in SQL:** sums and averages are computed by MySQL on exact values.
- **Rounding once:** every average is rounded to 2 decimal places, half away from zero, exactly once. MySQL's `AVG()` and `/` already round to 4 decimal places (`div_precision_increment`), so `ROUND(AVG(x), 2)` would round twice. `StatisticsService` divides the sum in hundredths with integer division instead: `(2 × sum × 100 + count) DIV (2 × count) / 100`.
- **Average investment amount, two readings:** `per_investor` is the mean of each investor's total; `per_investment` is the mean of single investments. Both are returned and labelled.
- **Total investments, two readings:** `total_investments` is the number of investments, `total_amount` their sum. Both are returned.
- **JSON:** money and averages are returned as strings, with `currency: "GBP"` (assumed: the CSV has no currency). Averages are `null` when there is nothing to average.
- **Tests:** they run on MySQL, not SQLite, which stores decimals as floats.

## Consequences

- Results are exact and reproducible: the sample file's total is `103479271.28` in the database, the API and an independent calculation.
- Clients must treat amounts as strings or decimals, not as JSON numbers.
- The rounding SQL is less obvious than `ROUND(AVG(x), 2)`; it carries a comment and a test (`18.125` → `18.13`, `10.005` → `10.01`).

## Alternatives considered

- **Integer pence columns:** also exact, but the CSV and the API speak in pounds, so every read and write would need converting.
- **`ROUND(AVG(x), 2)`:** simpler, but rounds twice.
- **Choosing one reading** of "average investment amount" or "total investments": returning both costs one extra field and avoids guessing.
