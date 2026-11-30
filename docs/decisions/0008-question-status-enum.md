# ADR-0008: Question lifecycle is `status ENUM('open','answered','hidden')`

- Status: Accepted
- Date: 2026-11-30
- Related: FR-6.2, FR-6.3 AC5; review issues C-7, C-11

## Context
PRD v1.0 had only `is_answered TINYINT(1)`, yet it also promised "soft deletion" for moderation, which had no column. Instructors need two different outcomes:
- **answered**, which is kept and visible to the instructor;
- **hidden**, for abuse, spam or duplicates, which is removed from every view.

## Decision
- `questions.status ENUM('open','answered','hidden') NOT NULL DEFAULT 'open'` replaces `is_answered`.
- Moderation has two actions, `answer` and `hide`. They apply only to `open` questions, using `UPDATE ... WHERE status='open'`.
- There is no Reopen.
- **Visibility:**
  - Students see only `open` questions.
  - The instructor sees `open` questions plus a collapsible "Answered (n)" list.
  - `hidden` questions never appear anywhere, including the summary, which only shows their count.
- Only `open` questions can be upvoted.

## Consequences
- Moderation is a single, idempotent conditional update.
- An `INDEX(lecture_id, status)` supports every feed query.
- Reopening a question is deferred as out of scope.

## Alternatives considered
- **`is_answered` plus `is_deleted` flags:** allow invalid combinations (answered *and* deleted).
- **Hard delete:** loses the summary counts, and its cascade would remove the upvote history.
