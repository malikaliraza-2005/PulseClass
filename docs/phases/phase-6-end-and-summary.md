# Phase 6: End lecture and summary

| | |
| --- | --- |
| **Status** | Not started |
| **Slices** | S8 |
| **Goal** | The instructor ends the lecture, which locks all student input, and gets a correct, printable post-lecture summary. The full product flow then works end to end. |
| **Requirements** | FR-1.3 (End modal), FR-1.7, FR-6.3, CSS-5, SEO-3 |
| **Depends on** | [Phase 5](phase-5-questions.md) gate |
| **Next** | [Phase 7: Hardening and full audits](phase-7-hardening.md) |
| **Milestone** | M5 (part) |

## Inputs to read
- [requirements.md](../requirements.md) FR-1.7, FR-6.3, §3.3 (overall score), §3.4 (summary example)
- [database.md §6.10](../database.md#610-end-lecture) (end-lecture query)
- [design.md](../design.md) §6.6 (summary and print), §7.11 (end modal), §8 (ended states)

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P6-1 | `end.php` (POST, CSRF, owner, idempotent, redirect). Summary logic: `overall_score()` (vote-weighted), the lowest-two tie-break, duration, voter count, question counts, interim flag. | Backend Developer | ∥ A | `instructor/end.php`, `instructor/summary.php` logic, `functions.php` |
| P6-2 | `dashboard.js` end modal (fills the hidden `lecture_id`); ended handling in `student.js` (remove controls, stop polling) and `live.js` (stop polling, "View summary" banner) | Frontend Developer | ∥ A | `dashboard.js`, `student.js`, `live.js` |
| P6-3 | Summary markup ("Overall comprehension", "Re-teach first", "All topics", "Unanswered questions") and the CSS-5 print stylesheet | Frontend Developer | → P6-1 | `summary.php` view section, `style.css` |
| P6-4 | `$meta`: summary and end pages `noindex,nofollow` | SEO Specialist | ∥ A | `$meta` values via the Lead |
| P6-5 | Reviews: Security (CSRF on end, IDOR on summary), Code (summary computation reuses `compute_score`), UI (print preview, modal focus) | Security, Code and UI Reviewers | ∥ B → P6-3 | `docs/reviews/*-phase-6.md` |
| P6-6 | QA: TC-14, TC-16 (overall score **58**; lowest two are 0 then 32), TC-04 step 3 | QA Tester | ∥ B → P6-3 | `docs/reviews/qa-phase-6.md` |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `end.php`, `summary.php` logic, `functions.php` | Backend Developer |
| `dashboard.js`, `student.js`, `live.js`, `summary.php` view section, `style.css` | Frontend Developer |

## Gate 6 (exit criteria)
- [ ] TC-14 and TC-16 pass, and TC-04 step 3 passes.
- [ ] The print preview shows no navbar or buttons, and the band words are present.
- [ ] The full flow works: create, join, vote, ask, moderate, end, summary.
- [ ] No open Critical or High findings. Docs synced, and the owner approves.

## Carried in from Phase 5
- **SEC-5-4:** API JSON is sent with `JSON_UNESCAPED_SLASHES`, so a stored `</script>` appears literally in responses. That is safe as `application/json` with `nosniff`, but the summary must never inline API JSON (or `json_encode` of user text) inside a `<script>` block. If it ever has to, encode with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.

## Carried in from Phase 4
- **SEC-4-2:** `submit_feedback` checks that the lecture is active and then writes, with no lock between them, so a vote racing **End lecture** can land just after `ended_at`. When `end.php` is built, either make the vote insert conditional on the lecture still being active, or record the race as accepted.
