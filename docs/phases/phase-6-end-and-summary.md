# Phase 6: End lecture and summary

| | |
| --- | --- |
| **Status** | **Done.** Approved by the owner on 2026-12-01. The analysis was confirmed the same day (decisions D1–D7 below). Branch: `phase-6/end-and-summary`. |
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
| D3 | The interim alert reads "Interim results. The lecture is still running." (design.md §6.6); FR-6.3 AC1 is updated. An interim summary shows "Started 30 Nov 2026, 10:00, still running" instead of a duration. |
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

## Review round (2026-12-01, after `5d8840b`)
| Review | Result |
| --- | --- |
| Security ([report](../reviews/security-phase-6.md)) | 0 findings. Note: the summary `<title>` could reach 62 characters: fixed with QA-6-1. |
| QA ([report](../reviews/qa-phase-6.md)) | 22 pass, 1 fail. QA-6-1 (Low, summary title 62 characters, SEO-1): fixed, the lecture title is cut at 38. QA-6-2 (Info, interim wording): the docs now match the code. |
| Code ([report](../reviews/code-phase-6.md)) | 2 Low, 5 Info. Fixed: CODE-6-1 (one `QUESTION_LIST_LIMIT` drives every list query, bound as a parameter, and the summary note), CODE-6-2 (logic moved above the view marker), CODE-6-3 (docs), CODE-6-4 (cross-reference comments), CODE-6-5 (with UI-6-1), CODE-6-7 (documented). Accepted: CODE-6-6 (two states the UI cannot reach). |
| UI ([report](../reviews/ui-phase-6.md)) | 2 Medium, 7 Low, all fixed: UI-6-1 (the print footer's space is reserved by a repeating `tfoot`), UI-6-2 (End lecture moved to the header navbar: no height taken from the map; 754 px at 1366×768 with a 45-character title), UI-6-3 (phone table), UI-6-4 (re-teach columns), UI-6-5 (band word size), UI-6-6 (44 px close), UI-6-7 (dashboard actions on one line from `lg`), UI-6-8 (10 pt footer), UI-6-9 (docs). |
| Lead re-test | Server: Phase 6 43/43, Phase 5 API 36/29/25. Browser: TC-14 through the live and dashboard modals (student ended after 1.97 s), print media checks, a 4-page A4 PDF with the footer on every page and no overlap; the six-row fit 754 px; summary at 360 shows Topic, Score, Band with no horizontal scroll; band word 16 px; re-teach scores aligned; title 60 characters; dashboard rows 61 px; close 44×44; End in the header; no JS errors. |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `end.php`, `summary.php` logic, `functions.php` | Backend Developer |
| `dashboard.js`, `student.js`, `live.js`, `summary.php` view section, `style.css` | Frontend Developer |

## Gate 6 (exit criteria)
- [x] TC-14 and TC-16 pass, and TC-04 step 3 passes (QA; re-run by the Lead after the review fixes).
- [x] The print preview shows no navbar or buttons, and the band words are present (A4 PDFs checked, 1 and 4 pages).
- [x] The full flow works: create, join, vote, ask, moderate, end, summary (QA, in the browser).
- [x] No open Critical or High findings. Docs synced. Self-review checklist clean.
- [x] The owner approves (2026-12-01).

## Carried in from Phase 5
- **SEC-5-4:** API JSON is sent with `JSON_UNESCAPED_SLASHES`, so a stored `</script>` appears literally in responses. That is safe as `application/json` with `nosniff`, but the summary must never inline API JSON (or `json_encode` of user text) inside a `<script>` block. If it ever has to, encode with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.

## Carried in from Phase 4
- **SEC-4-2:** `submit_feedback` checks that the lecture is active and then writes, with no lock between them, so a vote racing **End lecture** can land just after `ended_at`. **Accepted (D2).**
