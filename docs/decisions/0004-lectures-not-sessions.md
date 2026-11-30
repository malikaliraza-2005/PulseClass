# ADR-0004: Name the table `lectures`, not `sessions`

- Status: Accepted
- Date: 2026-11-30
- Related: review issues C-13, C-52; [database.md](../database.md)

## Context
PRD v1.0 used `sessions`, `session_id` and `session_code` for a lecture run, while the app also relies heavily on PHP sessions (`session_start()`, `$_SESSION`). The same word for two unrelated things invites bugs. For example, `$_SESSION['session_id']` and `$sessionId` would mean different things.

## Decision
- The DB table is `lectures`. The columns and JSON fields are `lecture_id` and `lecture_code`.
- The error code is `LECTURE_ENDED`, not `SESSION_ENDED`.
- "Session" in code means only the PHP session.
- **User-facing text may still say "session"** (for example "This session has ended" and "No session found with that PIN"), because that is what students and instructors call it.

## Consequences
- The code is unambiguous. The glossary in [product.md §12](../product.md#12-glossary) records the mapping.
- The UI wording and the identifiers differ on purpose. Do not "fix" the UI text to say "lecture".

## Alternatives considered
- **Keep `sessions`:** a constant source of confusion with `$_SESSION`.
- **`classes`:** clashes with programming vocabulary and is ambiguous (a course or one meeting?).
