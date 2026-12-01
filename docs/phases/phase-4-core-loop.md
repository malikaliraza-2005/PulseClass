# Phase 4: Core loop, vote to Confusion Map

| | |
| --- | --- |
| **Status** | **Analysis**: waiting on owner confirmation before code is written |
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

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P4-1 | `require_active_lecture()`, `compute_score()`, `band_for()`; check them against **every** row of `requirements.md` §3.4 | Backend Developer | ∥ A | `functions.php`, `auth.php` |
| P4-2 | `api/submit_feedback.php`: check order, topic-in-lecture check, upsert binding the level twice, 410 | Backend Developer | → P4-1 | `api/submit_feedback.php` |
| P4-3 | `api/get_live_stats.php`: aggregate `LEFT JOIN`, `active_voters`, open and answered questions, owner guard, `session_write_close()`, `X-Robots-Tag: noindex` | Backend Developer | → P4-1 | `api/get_live_stats.php` |
| P4-4 | `student.js` voting: pending spinner, `aria-pressed`, "✓" prefix, error rollback, `localStorage` restore (FR-2.3, FR-3.2) | Frontend Developer | ∥ A (works from the `api.md` contract) | `assets/js/student.js` |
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
- [ ] A phone vote appears on the projector within 3 s or less (TC-06).
- [ ] The scores match the worked examples exactly (TC-05): 85, 32, 0 and "No votes yet".
- [ ] A re-vote never duplicates (TC-07). Cross-lecture and not-joined requests are rejected (TC-08, TC-15).
- [ ] `get_live_stats` takes under 300 ms in the DevTools Network tab.
- [ ] No open Critical or High findings. Docs synced, and the owner approves.
