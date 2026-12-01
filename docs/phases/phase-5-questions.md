# Phase 5: Questions, upvotes and moderation

| | |
| --- | --- |
| **Status** | **In progress.** The analysis was confirmed by the owner on 2026-12-01 (decisions D1–D7 below). Branch: `phase-5/questions`. |
| **Slices** | S5, S6, S7, run as three sub-slices in order: **5a → 5b → 5c** |
| **Goal** | Students ask and upvote anonymous questions; the instructor sees them ranked and can answer or hide them |
| **Requirements** | FR-2.3 (upvotes), FR-4.1 to FR-4.4, FR-6.1, FR-6.2, SEC-6, SEC-9 |
| **Depends on** | [Phase 4](phase-4-core-loop.md) gate |
| **Next** | [Phase 6: End lecture and summary](phase-6-end-and-summary.md) |
| **Milestone** | M4 |

## Inputs to read
- [requirements.md](../requirements.md) Module 4, FR-6.1, FR-6.2
- [api.md](../api.md) §2.2, §2.3, §2.4, §2.6
- [database.md](../database.md) §6.5 to §6.9
- [design.md](../design.md) §6.2 (question area), §6.3 (queue), §7.6, §7.7, §9 (no re-sorting under the pointer)
- [ADR-0006](../decisions/0006-store-raw-escape-on-output.md), [ADR-0008](../decisions/0008-question-status-enum.md)

Within each sub-slice, the Backend and Frontend build in parallel (group A). Review and QA follow (group B).

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | Which questions a student already upvoted comes from the server: `get_questions` returns `"upvoted": true/false` per question, from that browser's own `question_upvotes` rows (the token stays on the server). `localStorage` is no longer used anywhere. This matches Phase 4 D2. FR-2.3 AC2/AC3, api.md §2.4 and TC-12 are updated. |
| D2 | Question text is stored exactly as typed (FR-4.1 AC3). Line breaks show as spaces (normal `white-space`), so a question full of line breaks cannot stretch a list item. |
| D3 | `moderate_question` has no "lecture is active" check: that rule is for student writes, and the live page redirects to the summary once a lecture ends, so there is no button for it. |
| D4 | The throttle's check-then-insert race (two posts in the same instant both pass) is accepted: the worst case is one extra question. Same reasoning as SEC-4-2. |
| D5 | The time on a question is `HH:MM`, cut from the server's `created_at` string: the server's clock, no browser date parsing. |
| D6 | Student poll errors: network or 500 keep polling with one toast per outage ("Couldn't reach the server. Check your Wi-Fi and try again."); 403 `NOT_JOINED` stops polling with the expired-session toast and **Rejoin**; 404 stops polling. design.md §8 is updated. |
| D7 | The live questions panel sits in the right column under the join panel (§6.3), so it never changes the map's six-row budget. On 1366×768 with the join info showing it starts low; **Hide join info** frees the space. |

## 5a: Ask a question (S5)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5a-1 | `submit_question.php` (trim, `mb_strlen` 1–200, 30 s throttle, raw storage) and `get_questions.php` (open only, `LIMIT 50`, `lecture_status`) | Backend Developer | ∥ A | `api/submit_question.php`, `api/get_questions.php` |
| P5a-2 | Student question form, `n/200` counter, 5 s poll, feed with `textContent`, empty and ended states, tab count. Instructor queue in `live.js`. | Frontend Developer | ∥ A | `student.js`, `live.js`, `style.css` |
| P5a-3 | QA: TC-09, TC-10, TC-11. Security: every rendering path for question text (SEC-6). | QA Tester, Security Reviewer | ∥ B → A | `docs/reviews/{qa,security}-phase-5.md` |

### 5a build notes (2026-12-01)
- Built: `api/submit_question.php`, `api/get_questions.php` (with `upvoted`, D1), `voter_upvoted_ids()` and `QUESTION_MAX_CHARS` in `includes/lectures.php`; the Topics / Questions tabs, form, counter and feed in `join.php` and `student.js`; the read-only questions panel in `live.php` and `live.js`, on a new `.pc-live-grid` layout.
- Lead checks: 36/36 API checks (TC-09 including emoji and 201 characters, TC-10, TC-11, the check order, cross-lecture, ended, no token in any response or page); browser smoke at 360, 800, 1366 and 1920 (literal `<img>` text, tab targets below the sticky bar, counter red at 180, post and 429 flows, no JS errors); six-row budget re-measured over the LAN address: 754 px at 1366×768, bar width 820 px, as in Phase 4.

## 5b: Upvote (S6)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5b-1 | `upvote_question.php`: open-question check, transaction, `INSERT IGNORE`, increment only if `rowCount() === 1`, `counted` flag | Backend Developer | ∥ A | `api/upvote_question.php` |
| P5b-2 | Upvote button (44 px minimum), its accessible name, disabled after upvoting; the upvoted state on reload comes from the server (D1) | Frontend Developer | ∥ A | `student.js` |
| P5b-3 | QA: TC-12. Security: attempts to stuff upvotes. | QA Tester, Security Reviewer | ∥ B → A | appended to the phase reports |

## 5c: Moderate (S7)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5c-1 | `moderate_question.php`: owner check through the question's lecture, `X-CSRF-Token`, conditional update `WHERE status='open'` | Backend Developer | ∥ A | `api/moderate_question.php` |
| P5c-2 | **Mark answered** and **Hide** buttons, the "Answered (n)" collapse, no re-sorting under the pointer, pending state | Frontend Developer | ∥ A | `live.js`, `style.css` |
| P5c-3 | QA: TC-13. Security: CSRF and IDOR on moderation. Code and UI reviews covering the whole phase. | QA Tester, Security, Code and UI Reviewers | ∥ B → A | `docs/reviews/*-phase-5.md` |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `api/submit_question.php`, `get_questions.php`, `upvote_question.php`, `moderate_question.php` | Backend Developer |
| `student.js`, `live.js`, `style.css` | Frontend Developer |

## Gate 5 (exit criteria)
- [ ] TC-09 to TC-13 pass.
- [ ] `<img src=x onerror=alert(1)>` shows as literal text on both pages.
- [ ] An upvote counts once, even when re-sent from DevTools or a reloaded page.
- [ ] Moderation is owner-only and protected by CSRF.
- [ ] Regression: TC-06 and TC-07 still pass.
- [ ] No open Critical or High findings. Docs synced, and the owner approves.
