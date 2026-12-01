# ADR-0010: Strict `sql_mode` per connection

- Status: Accepted
- Date: 2026-12-01
- Related: SEC-1-7, Phase 7 D5, CODE-7-1

## Context
XAMPP's MariaDB runs with a lax global `sql_mode`. An over-long string is cut to the column size and an invalid enum value becomes `''`, both silently. PHP already validates every length (`mb_strlen`) and every enum value before writing, so nothing reaches the database that would be changed, but a future bug would be hidden instead of failing.

## Decision
- `db()` sets `sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'` (`DB_SQL_MODE`) on every connection, in the same statement as `time_zone`.
- The server's global setting is not changed, so other apps on the XAMPP host are not affected.

## Consequences
- A write that PHP failed to validate becomes a PDO exception, which the error handlers turn into a 500 with no detail (SEC-10), instead of silently stored data.
- No setup step is added: it works on any MariaDB or MySQL without editing `my.ini`.

## Alternatives considered
- **Set it globally in `my.ini`:** changes the server for every app and is one more manual setup step.
- **Leave it lax:** PHP validation already covers every write; rejected because the database should fail loudly as a backstop.
