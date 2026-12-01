# Architecture Decision Records

Each ADR records **one** decision: its context, the decision itself, and its consequences. ADRs are never edited after they are accepted, except to change their status. To reverse a decision, write a new ADR that supersedes the old one.

| ADR | Title | Status |
| --- | --- | --- |
| [0001](0001-vanilla-stack-no-frameworks.md) | Vanilla stack: HTML, CSS, JS, Bootstrap, PHP, MySQL, with no frameworks | Accepted |
| [0002](0002-server-issued-voter-tokens.md) | Voter tokens are issued by the server and kept in the PHP session | Accepted |
| [0003](0003-polling-not-websockets.md) | Live updates use `setTimeout` polling, not WebSockets or SSE | Accepted |
| [0004](0004-lectures-not-sessions.md) | Name the table `lectures`, not `sessions` | Accepted |
| [0005](0005-null-score-for-zero-votes.md) | A topic with zero votes scores `null`; the overall score is vote-weighted | Accepted |
| [0006](0006-store-raw-escape-on-output.md) | Store user text raw and escape it on output (`e()` / `textContent`) | Accepted |
| [0007](0007-vendored-assets-offline.md) | Vendor Bootstrap and qrcodejs locally; no CDNs or external APIs | Accepted |
| [0008](0008-question-status-enum.md) | Question lifecycle is `status ENUM('open','answered','hidden')` | Accepted |
| [0009](0009-atkinson-hyperlegible-typeface.md) | Atkinson Hyperlegible Next and Mono, vendored as `woff2` | Accepted |
| [0010](0010-strict-sql-mode-per-connection.md) | Strict `sql_mode` per connection in `db()` | Accepted |

## Template

```markdown
# ADR-NNNN: Title

- Status: Proposed | Accepted | Superseded by ADR-XXXX
- Date: YYYY-MM-DD
- Related: FR-x.y, C-n (review issue), other ADRs

## Context
What problem or constraint forces a decision?

## Decision
What we will do, stated precisely.

## Consequences
What gets easier, what gets harder, and what is now forbidden.

## Alternatives considered
Each option, with one line on why it was rejected.
```
