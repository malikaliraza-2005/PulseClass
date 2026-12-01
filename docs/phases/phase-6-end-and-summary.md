# Phase 6: End lecture and summary

| | |
| --- | --- |
| **Status** | **In progress.** The analysis was confirmed by the owner on 2026-12-01 (decisions D1–D7 below). Branch: `phase-6/end-and-summary`. |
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

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | **End lecture** is on the live page (title row, Phase 4 D4) with its own modal and a fixed `lecture_id`, which needs no JS, and on the dashboard for active lectures, where one shared modal is filled by `dashboard.js`. Both use the §7.11 wording, with **Keep running** focused by default. |
| D2 | **SEC-4-2 accepted.** A student write racing End can land just after `ended_at`; it cannot be told apart from one just before, and TC-14 (every write after the end gets 410) holds. No lock is added to the student endpoints. |
| D3 | The interim alert reads "Interim results. The lecture is still running." (design.md §6.6); FR-6.3 AC1 is updated. An interim summary shows "Started 10:00, still running" instead of a duration. |
| D4 | The summary lists the 50 most upvoted open questions (as elsewhere, Q10). The heading shows the real total, "Unanswered questions (n)", with "Answered 5. Hidden 1."; above 50 a note reads "Showing the 50 most upvoted." |
| D5 | Times are the server's: "30 Nov 2026, 10:00–10:52 (52 min)"; both dates when the end is on another day; "less than a minute" under one minute. |
| D6 | The print footer (title and code) is a print-only block with `position: fixed; bottom: 0`, so Chrome repeats it on every page. |
| D7 | A GET to `end.php` ends nothing and redirects to the dashboard, as `logout.php` does. |

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P6-1 | `end.php` (POST, CSRF, owner, idempotent, redirect). Summary logic: `overall_score()` (vote-weighted), the lowest-two tie-break, duration, voter count, question counts, interim flag. | Backend Developer | ∥ A | `instructor/end.php`, `instructor/summary.php` logic, `functions.php` |
| P6-2 | `dashboard.js` end modal (fills the hidden `lecture_id`); ended handling in `student.js` (remove controls, stop polling) and `live.js` (stop polling, "View summary" banner) | Frontend Developer | ∥ A | `dashboard.js`, `student.js`, `live.js` |
| P6-3 | Summary markup ("Overall comprehension", "Re-teach first", "All topics", "Unanswered questions") and the CSS-5 print stylesheet | Frontend Developer | → P6-1 | `summary.php` view section, `style.css` |
| P6-4 | `$meta`: summary and end pages `noindex,nofollow` | SEO Specialist | ∥ A | `$meta` values via the Lead |
| P6-5 | Reviews: Security (CSRF on end, IDOR on summary), Code (summary computation reuses `compute_score`), UI (print preview, modal focus) | Security, Code and UI Reviewers | ∥ B → P6-3 | `docs/reviews/*-phase-6.md` |
| P6-6 | QA: TC-14, TC-16 (overall score **58**; lowest two are 0 then 32), TC-04 step 3 | QA Tester | ∥ B → P6-3 | `docs/reviews/qa-phase-6.md` |

## Build notes (2026-12-01)
- Built: `instructor/end.php` (POST, login, CSRF, owner, conditional update, redirect; GET goes to the dashboard, D7), `instructor/summary.php` (header line, interim alert, overall, Re-teach first, All topics, Unanswered questions with counts, print footer), `includes/end_modal.php`, `assets/js/dashboard.js`, `assets/js/summary.js`; `overall_score()` and `reteach_topics()` in `functions.php` (the overall score is `compute_score()` of the summed counts), `question_status_counts()` in `lectures.php`; End buttons on the live page and dashboard; the summary and print CSS (`.pc-band[data-band]` colours, CSS-5 `@media print`, `@page` A4).
- Lead checks: PHP unit checks (overall 58, re-teach 47:0 then 46:32, the 0/2/0 vs 1/0/1 tie, null with no votes); 43/43 server checks (interim and ended summaries, TC-16 numbers, escaping of title and question text, hidden questions absent, counts, access 403/302/404, GET end to the dashboard, bad or missing CSRF 403, another instructor 403, ending twice keeps `ended_at`, TC-14 vote/upvote/question replays 410, TC-04 step 3, the live page of an ended lecture goes to the summary, no End for ended lectures); browser: the dashboard modal names the clicked lecture and focuses Keep running, focus returns to the End button on close; TC-14 through the live modal: redirected to the summary, the open student page showed the ended state after 1.8 s; print media: no header or Print button, all text black, chips hidden, band words kept, print footer shown; the A4 PDF checked by eye; no JS errors.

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
- **SEC-4-2:** `submit_feedback` checks that the lecture is active and then writes, with no lock between them, so a vote racing **End lecture** can land just after `ended_at`. **Accepted (D2).**
