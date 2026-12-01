# Phase 5: Questions, upvotes and moderation

| | |
| --- | --- |
| **Status** | **Done.** Approved by the owner on 2026-12-01. The analysis was confirmed the same day (decisions D1–D7 below). Branch: `phase-5/questions`. |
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
| D3 | `moderate_question` has no "lecture is active" check: that rule is for student writes. A live page loaded after the end redirects to the summary; a live page that was open when the lecture ended keeps Mark answered / Hide, and they still work, which only tidies what the summary lists (CODE-5-3). |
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

### 5a review (2026-12-01)
| Review | Result |
| --- | --- |
| QA ([report](../reviews/qa-phase-5.md)) | 26 pass, 0 fail. QA-5-1 (Low, emoji count twice in the browser): open question Q11, default keep `maxlength`. QA-5-2 (Info, Urdu shown left to right): fixed with `dir="auto"`. QA-5-3 (Info, questions start low at 1366×768): D7, accepted. The §9.2 focus check is re-run with the real upvote button in 5b. |
| Security ([report](../reviews/security-phase-5.md)) | 0 Critical, High or Medium. SEC-5-1 (Low, invisible-only or bidi-override questions): fixed, `is_readable_text()` rejects them with 400. SEC-5-2 (Low, nothing past 50 open questions is shown): open question Q10, default accept. SEC-5-3 (Info): the 429 message now uses the same constant. SEC-5-4 (Info): carried to Phase 6. |
| Lead re-test | 36/36 API checks; 13/13 `is_readable_text()` cases; the six SEC-5-1 payloads now get 400. |

## 5b: Upvote (S6)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5b-1 | `upvote_question.php`: open-question check, transaction, `INSERT IGNORE`, increment only if `rowCount() === 1`, `counted` flag | Backend Developer | ∥ A | `api/upvote_question.php` |
| P5b-2 | Upvote button (44 px minimum), its accessible name, disabled after upvoting; the upvoted state on reload comes from the server (D1) | Frontend Developer | ∥ A | `student.js` |
| P5b-3 | QA: TC-12. Security: attempts to stuff upvotes. | QA Tester, Security Reviewer | ∥ B → A | appended to the phase reports |

### 5b build notes (2026-12-01)
- Built: `api/upvote_question.php` (student check order, open-question check, one transaction with `INSERT IGNORE` and a conditional increment, `counted`); the upvote button in `student.js` (44×44 minimum, `aria-label` "Upvote. n votes" / "Upvoted. n votes", `aria-disabled` once upvoted, state from the server, plain counts once ended).
- Lead checks: 29/29 API checks (TC-12 including a re-join, 20 parallel upvotes from one voter count once, every check-order case, answered and hidden give 404, ended gives 410, no token in any response). Browser at 360 px: keyboard upvote, the item moves to the top on the next poll with focus kept on its button, a second press does nothing, reload restores the state, a hidden question leaves without a toast, ended turns buttons into counts; no JS errors.

### 5b review (2026-12-01)
| Review | Result |
| --- | --- |
| Security ([report](../reviews/security-phase-5.md), 5b section) | 0 Critical, High, Medium or Low; SEC-5-1 and SEC-5-3 fixes confirmed. SEC-5-5 (Info, U+2800 blank Braille passed as visible): fixed in `is_readable_text()`. SEC-5-6 (Info, an upvote racing a moderation could count): fixed, the increment repeats `status = 'open'` and rolls back on 0 rows. The lecture-ending race stays with SEC-4-2 (Phase 6). |
| Lead re-test | 29/29 upvote API checks; U+2800 alone gives 400. |

## 5c: Moderate (S7)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5c-1 | `moderate_question.php`: owner check through the question's lecture, `X-CSRF-Token`, conditional update `WHERE status='open'` | Backend Developer | ∥ A | `api/moderate_question.php` |
| P5c-2 | **Mark answered** and **Hide** buttons, the "Answered (n)" collapse, no re-sorting under the pointer, pending state | Frontend Developer | ∥ A | `live.js`, `style.css` |
| P5c-3 | QA: TC-13. Security: CSRF and IDOR on moderation. Code and UI reviews covering the whole phase. | QA Tester, Security, Code and UI Reviewers | ∥ B → A | `docs/reviews/*-phase-5.md` |

### 5c build notes (2026-12-01)
- Built: `api/moderate_question.php` (instructor order with CSRF, owner through the question's lecture, conditional update, current status back; no active check, D3); Mark answered / Hide and the "Answered (n)" collapse in `live.php` and `live.js` (the item leaves at once, focus to the heading, a stale poll cannot bring a moderated item back).
- Lead checks: 24/25 API checks plus one test-script false fail (a trailing CR in the MySQL output; the values match): 405, 401, missing/wrong/other-session CSRF 403, form-encoded 400, bad action 400, unknown 404, other instructor 403 (left open), answer, hide, FR-6.2 AC4 both ways, live and student lists, a student session gets 401, ended lecture allowed (D3). Browser (TC-13): answered left the student feed after 2.0 s and hidden after 3.9 s; "Answered (1)" shown; focus to the heading; §9.3 hover holds a new question until the pointer leaves; a stale CSRF token gives the expired toast; no JS errors.

### Phase 5 review round (2026-12-01, after `e2450a2`)
| Review | Result |
| --- | --- |
| QA ([report](../reviews/qa-phase-5.md)) | 5a 26/0, 5b 18/0, 5c 21/0; Gate 5 QA part met. QA-5-4 (Low, an answered question listed twice for one poll): fixed. QA-5-5 (Info, a second "Connection lost" toast): fixed, a failed moderation stays quiet while the poll's toast shows. QA-5-1 is open question Q11. |
| Security ([report](../reviews/security-phase-5.md)) | 5a 2 Low, 2 Info; 5b 2 Info; 5c none. All fixed or recorded (SEC-5-2 is Q10, SEC-5-4 is carried to Phase 6). |
| Code ([report](../reviews/code-phase-5.md)) | 4 Low, 7 Info. Fixed: CODE-5-1 (a poll returning after the page ended renders nothing), CODE-5-2 (a poll from before an upvote or a moderation no longer undoes it), CODE-5-3 (docs), CODE-5-4 (one Answered item builder), CODE-5-5, CODE-5-6 (dead branch removed), CODE-5-8 (`pollNow()` guard), CODE-5-9 (the 180 warning comes from PHP `QUESTION_WARN_CHARS`), CODE-5-11 (the throttle interval is bound). Accepted: CODE-5-7 ("Questions (n)" is the server's count while the list is frozen) and CODE-5-10 (the full index scan is fine at classroom scale); `setUpvoteCount()` stays in both page scripts (CODE-5-4 part), since page scripts cannot share code without a new global. |
| UI ([report](../reviews/ui-phase-5.md)) | 1 Medium, 4 Low, all fixed: UI-5-1 (upvote buttons are described by their question), UI-5-2 (a fixed 3.5em count column, `1rem` gap: text starts at the same x), UI-5-3 (both live headings weight 700), UI-5-4 (`mb-2` under the Answered toggle), UI-5-5 (Post and upvote keep their size while pending). |
| Lead re-test | API 36/36, 29/29, 25/25. Browser: the 5b and 5c runs pass again (TC-13: answered left the student feed after 1.6 s, hidden after 4.4 s); fixes measured: text x 1002 on every item, headings 700, each upvote described by its question, Post and upvote keep x and width while pending; no JS errors. |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `api/submit_question.php`, `get_questions.php`, `upvote_question.php`, `moderate_question.php` | Backend Developer |
| `student.js`, `live.js`, `style.css` | Frontend Developer |

## Gate 5 (exit criteria)
- [x] TC-09 to TC-13 pass (QA 5a/5b/5c, re-run by the Lead after the review fixes).
- [x] `<img src=x onerror=alert(1)>` shows as literal text on both pages (QA, Security, in headless Chrome).
- [x] An upvote counts once, even when re-sent from DevTools or a reloaded page (TC-12; 20 and 30 parallel requests count once).
- [x] Moderation is owner-only and protected by CSRF (Security 5c: 0 findings).
- [x] Regression: TC-06 and TC-07 still pass (TC-06 max 903 ms in 5c).
- [x] No open Critical or High findings. Docs synced. Self-review checklist clean.
- [x] The owner decides Q10 (more than 50 open questions, SEC-5-2) and Q11 (emoji count twice, QA-5-1), and approves. **Both accepted (the recommended defaults); Phase 5 approved 2026-12-01.**
