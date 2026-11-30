# Phase 5: Questions, upvotes and moderation

| | |
| --- | --- |
| **Status** | Not started |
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

## 5a: Ask a question (S5)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5a-1 | `submit_question.php` (trim, `mb_strlen` 1–200, 30 s throttle, raw storage) and `get_questions.php` (open only, `LIMIT 50`, `lecture_status`) | Backend Developer | ∥ A | `api/submit_question.php`, `api/get_questions.php` |
| P5a-2 | Student question form, `n/200` counter, 5 s poll, feed with `textContent`, empty and ended states, tab count. Instructor queue in `live.js`. | Frontend Developer | ∥ A | `student.js`, `live.js`, `style.css` |
| P5a-3 | QA: TC-09, TC-10, TC-11. Security: every rendering path for question text (SEC-6). | QA Tester, Security Reviewer | ∥ B → A | `docs/reviews/{qa,security}-phase-5.md` |

## 5b: Upvote (S6)

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P5b-1 | `upvote_question.php`: open-question check, transaction, `INSERT IGNORE`, increment only if `rowCount() === 1`, `counted` flag | Backend Developer | ∥ A | `api/upvote_question.php` |
| P5b-2 | Upvote button (44 px minimum), its accessible name, disabled after upvoting, `localStorage` disable on reload | Frontend Developer | ∥ A | `student.js` |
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
- [ ] An upvote counts once, even after `localStorage` is cleared.
- [ ] Moderation is owner-only and protected by CSRF.
- [ ] Regression: TC-06 and TC-07 still pass.
- [ ] No open Critical or High findings. Docs synced, and the owner approves.
