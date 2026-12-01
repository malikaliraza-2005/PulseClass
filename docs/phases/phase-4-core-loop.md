# Phase 4: Core loop, vote to Confusion Map

| | |
| --- | --- |
| **Status** | **Done.** Approved by the owner on 2026-12-01. The analysis was confirmed the same day (decisions D1–D5 below). Branch: `phase-4/core-loop`. |
| **Slices** | S4 |
| **Goal** | A student taps a vote, and within 3 s the instructor's projected Confusion Map shows the correct score, band, bar and breakdown. This is the product's core value. |
| **Requirements** | FR-2.3 (votes), FR-3.1 to FR-3.4, FR-5.1 to FR-5.4, SEC-2, SEC-8, NFR-1, NFR-3, NFR-9, CSS-2, CSS-3, CSS-4 |
| **Depends on** | [Phase 3](phase-3-create-and-join.md) gate |
| **Next** | [Phase 5: Questions, upvotes, moderation](phase-5-questions.md) |
| **Milestone** | M3 |

## Inputs to read
- [requirements.md](../requirements.md) Module 3, Module 5, §3 (scoring and worked examples)
- [api.md](../api.md) §2.1 and §2.5 (exact JSON)
- [database.md](../database.md) §6.1 to §6.4 (canonical queries)
- [design.md](../design.md) §6.3 (Confusion Map), §7.1 to §7.3, §7.9, §4.5 (motion), §8 (states)
- [ADR-0003](../decisions/0003-polling-not-websockets.md), [ADR-0005](../decisions/0005-null-score-for-zero-votes.md)

## Interfaces fixed before building
- `functions.php`: `compute_score(int $u, int $c, int $l): ?int` and `band_for(?int $score): string` (`good`, `watch`, `attention`, `none`), exactly as requirements.md §3.1 and §3.2; `VOTE_LEVELS` maps each stored level to its weight.
- `auth.php`: `require_joined(int $lectureId): string` returns the voter token or ends with 403 `NOT_JOINED` (API); `require_active_lecture(array $lecture)` ends with 410 `LECTURE_ENDED` (API) when it is not active.
- `lectures.php`: `find_lecture(PDO, int)`, `topic_stats(PDO, int)` (database.md §6.1, scored with `compute_score()`/`band_for()`), `active_voters(PDO, int)` (§6.2), `voter_votes(PDO, int, string)` (the student's own levels per topic, for D2).
- `api/submit_feedback.php` and `api/get_live_stats.php` exactly as api.md §2.1 and §2.5.
- `join.php` renders each topic's vote group: `.pc-vote-group[data-topic-id]` with three `button[data-level]`, `aria-pressed` set from the server (D2). `live.php` exposes `data-poll-ms` on `<body>` (D1) and renders `#pc-status` and `#pc-voters`.

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | The instructor poll runs every **2.5 s** (was 3 s), so a vote shows on the projector within 3 s, request time included. FR-5.1 AC1 and the docs are updated. |
| D2 | A student's votes are restored from the server: `join.php` marks the pressed buttons from that browser's own `feedback` rows (the token stays on the server). `localStorage` is not used for votes; Phase 5 still uses it for upvotes. FR-2.3 is updated. |
| D3 | `get_live_stats` is built in full now; its `questions` and `answered` lists are empty until Phase 5. The live questions panel arrives in Phase 5. |
| D4 | The status line ("Updated 10:42:05" / "Reconnecting…") and "Voters: N" sit beside the lecture title on the live page; **End lecture** joins them in Phase 6. |
| D5 | TC-06 and the Gate 4 phone check use the owner's phone voting while the live page is open on the laptop or projector. |

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P4-1 | `require_active_lecture()`, `compute_score()`, `band_for()`; check them against **every** row of `requirements.md` §3.4 | Backend Developer | ∥ A | `functions.php`, `auth.php` |
| P4-2 | `api/submit_feedback.php`: check order, topic-in-lecture check, upsert binding the level twice, 410 | Backend Developer | → P4-1 | `api/submit_feedback.php` |
| P4-3 | `api/get_live_stats.php`: aggregate `LEFT JOIN`, `active_voters`, open and answered questions, owner guard, `session_write_close()`, `X-Robots-Tag: noindex` | Backend Developer | → P4-1 | `api/get_live_stats.php` |
| P4-4 | `student.js` voting: pending spinner, `aria-pressed`, "✓" prefix, error rollback; the pressed state is restored by the server (D2) (FR-2.3, FR-3.2) | Frontend Developer | ∥ A (works from the `api.md` contract) | `assets/js/student.js` |
| P4-5 | `live.js` polling and rendering: `setTimeout` chain, topic rows, bars, breakdown strip, null score, status line, reconnect toast, 401 redirect | Frontend Developer | ∥ A | `assets/js/live.js` |
| P4-6 | CSS-2 bar transition; CSS-3 breathing with the reduced-motion fallback; CSS-4 vote layout; `html.pc-live` type scaling | Frontend Developer | ∥ A | `assets/css/style.css` |
| P4-7 | Integration: both pages against the real API on the LAN, with 2 or more devices | Lead Developer + both developers | → P4-2 … P4-6 | Integration log in `docs/reviews/qa-phase-4.md` |
| P4-8 | Security review: forged `lecture_id` or `topic_id`, `NOT_JOINED`, writes to an ended lecture, IDOR on `get_live_stats` | Security Reviewer | ∥ B → P4-7 | `docs/reviews/security-phase-4.md` |
| P4-9 | Code review: query efficiency, `session_write_close`, `setTimeout` chaining, no logic in JS. UI review: projector "3 m rule", contrast, motion, aria on rows | Code and UI Reviewers | ∥ B → P4-7 | `docs/reviews/{code,ui}-phase-4.md` |
| P4-10 | QA: TC-05, TC-06, TC-07, TC-08, TC-15, the TC-01 401 step, TC-13 step 2; NFR-1 timing (under 300 ms) | QA Tester | ∥ B → P4-7 | `docs/reviews/qa-phase-4.md` |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `functions.php`, `auth.php`, `api/submit_feedback.php`, `api/get_live_stats.php` | Backend Developer |
| `student.js`, `live.js`, `style.css` | Frontend Developer |
| Integration fixes | Lead Developer, logged and handed back to the owner if they are non-trivial |

## Gate 4 (exit criteria)
- [x] A phone vote appears on the projector within 3 s or less (TC-06). Simulated: max 2.2 s over 10 runs (QA). **Real phone: passed (owner, 2026-12-01, phone on the same Wi-Fi).**
- [x] The scores match the worked examples exactly (TC-05): 85, 32, 0 and "No votes yet" (QA; plus 39,711 combinations checked by the Code Reviewer).
- [x] A re-vote never duplicates (TC-07). Cross-lecture and not-joined requests are rejected (TC-08, TC-15).
- [x] `get_live_stats` takes under 300 ms (QA: median 36 ms, max 54 ms; regression run 10 ms).
- [x] No open Critical or High findings. Docs synced.
- [x] The owner decides the UI-4-1 long-name limit (the last open Medium) and approves. **Option A (2026-12-01):** the limits stay (title 150, topic 100); New lecture shows "Short names (under 40 characters) fit best on a projector." `LONG_TOPIC_NAME` moved to `includes/lectures.php` so the hint and the live page's smaller type share one value. Approved 2026-12-01.

## Review rounds (2026-12-01)

| Round | Result |
| --- | --- |
| 1 (commit `2d74e3b`) | QA: 13 pass, 0 fail, real phone pending. Security: 1 Low, 2 Info. Code: 1 Medium, 6 Low. UI: 1 High (UI-4-1, six topics did not fit a projector), 3 Medium, 8 Low. |
| 2 (commit `9ceb62f`) | Everything fixed except UI-4-12 (deferred) and part of UI-4-7 (counts stay at step 0). UI-4-1 re-rated Medium: long names still overflow. 3 new Lows. |
| 3 (commit `cb9f647`) | All Lows fixed. UI-4-1 measured: six rows fit at 1366×768 when at most one name wraps (to 2 lines) and the title is one line; every case fits at 1920×1080. Waiting on the owner's decision. |
| Close | The owner passed TC-06 on a real phone and chose option A for UI-4-1. The hint was added and Phase 4 approved. |

Reports: [security](../reviews/security-phase-4.md), [code](../reviews/code-phase-4.md), [UI](../reviews/ui-phase-4.md), [QA](../reviews/qa-phase-4.md).
