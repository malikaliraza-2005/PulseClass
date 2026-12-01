# Code review: Phase 6 (P6-5, code part)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change reviewed** | `git diff 6a5d84c 5d8840b -- pulseclass` (branch `phase-6/end-and-summary`, commit `5d8840b`) |
| **Scope** | `pulseclass/instructor/{end,summary,dashboard,live}.php`, `pulseclass/includes/end_modal.php`, `pulseclass/includes/functions.php` (`overall_score()`, `reteach_topics()`), `pulseclass/includes/lectures.php` (`question_status_counts()`), `pulseclass/assets/js/{dashboard,summary,live}.js`, the summary and print parts of `pulseclass/assets/css/style.css` |
| **Method** | Read the diff and the current files against CLAUDE.md, architecture.md, api.md §3, database.md §6.10, requirements.md FR-1.7, FR-6.3, §3.3 and §3.4, design.md §6.6, §7.11 and §10, and Phase 6 D1–D7 and the build notes. I ran a PHP CLI check of the new functions and `curl` against a probe lecture: end flow, summary, time edge cases, and the 51-question limit. I also printed the summary to PDF with headless Chrome and checked text positions with `pypdf`. `php -l` and `node --check` were run on every changed file. |
| **Result** | 0 Critical, 0 High, 0 Medium, 2 Low, 5 Info |

## Summary by severity

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 2 | CODE-6-1, CODE-6-2 |
| Info | 5 | CODE-6-3 to CODE-6-7 |

## Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| CODE-6-1 | Low | **The summary's question limit is a second copy of the SQL `LIMIT 50`.** | `summary.php` 13 defines `SUMMARY_QUESTION_LIMIT = 50` and uses it for "Showing the 50 most upvoted." (134–135). The list itself comes from `lecture_questions()`, whose SQL hard-codes `LIMIT 50` (`lectures.php` 179 and 184). If one is changed without the other, the note becomes false: it would claim 50 while showing a different number, or it would not appear while the list is cut. Run with 51 open questions: 50 items, the heading "(51)" and the note were shown, which is correct today. | Define one constant in `lectures.php` (for example `QUESTION_LIST_LIMIT = 50`). Use it in both queries (bound as `LIMIT ?` with `PDO::PARAM_INT`, or concatenated from the constant as Phase 5 did before CODE-5-11) and in `summary.php`. Update database.md §6.7 and §6.8 to name it. | Backend |
| CODE-6-2 | Low | **Logic below the view marker.** | `summary.php` 110 (`<?php $b = $topic['breakdown']; $voted = $topic['total_votes'] > 0; ?>`) and 140 (the `upvote`/`upvotes` choice). `dashboard.php` 101 (`in_array(true, array_column($lectures, 'active'), true)`). Phase 3 and CODE-4-6 kept all logic above `/* ---- view ---- */`, and Phase 4 moved `join.php`'s per-row logic up for that reason. | Prepare the values in the logic block: a `$hasActive` flag on the dashboard, a `voted` key and preformatted counts per topic row, and an `upvotes_label` per question. The view then only reads them. | Backend / Frontend |
| CODE-6-3 | Info | **Docs drift on the interim header line.** | design.md §6.6 and Phase 6 D3 give "Started 10:00, still running". The code renders the date too (`summary.php` 34). Run output: "Started 30 Nov 2026, 10:00, still running". The date is arguably better, because it matches the D5 format of an ended lecture. | Update design.md §6.6 and D3 to "Started 30 Nov 2026, 10:00, still running", or drop the date. The Lead decides. | Lead |
| CODE-6-4 | Info | **The same modal-focus handler is in two scripts, and question markup now has a third copy.** | (a) `live.js` 550–559 and `dashboard.js` 29–34 are the same `shown.bs.modal` handler that focuses `[data-pc-modal-focus]`. (b) `summary.php` 139–142 hand-writes the "▲ n" / "n upvotes" count that `setUpvoteCount()` builds in `live.js` and `student.js`. It also reuses the live-page class names `.pc-live-question` and `.pc-live-question-votes` on a page that is not live. | As with CODE-5-4, page scripts cannot share code without a new global, so the copies are acceptable. Add a comment in each one that points to the others. Consider neutral class names (`pc-question-row`, `pc-question-votes`) shared by live, summary and print. | Frontend |
| CODE-6-5 | Info (judgement) | **The print footer has no reserved space.** | `.pc-print-footer` is `position: fixed; bottom: 0` (style.css, print block), and nothing keeps flowing content away from it. In headless Chrome A4 PDFs of a 51-question summary (4 pages with short questions, 6 pages with long wrapping ones), the footer baseline was at 54.4 pt on every page. The lowest content baseline was 70.9 pt, so the footer's border sat about 2–4 pt below the text's descenders. No overlap was seen, but the clearance depends on where page breaks fall. | Reserve the space. For example, use `@page { margin-bottom: 25mm }` with `.pc-print-footer { bottom: -10mm }`, or render the footer in an `@page` `@bottom-center` margin box (supported in current Chrome). The UI Reviewer should confirm by eye. | Frontend / UI Reviewer |
| CODE-6-6 | Info | **Edge states that the normal UI cannot reach.** | (a) The dashboard's shared modal starts with `lecture_id=""` and depends on `relatedTarget` to fill it. If it were opened without a trigger, End would post an empty id and get the 404 page "Lecture not found". I confirmed that an empty id gives 404. (b) The `$interim` test (`summary.php` 31) treats `status='ended'` with `ended_at IS NULL` as "still running" and shows the interim alert. I confirmed this by setting that state by hand. `end.php` always writes both columns, so neither state happens in normal use. | (a) In `dashboard.js`, disable the End lecture submit button while the field is empty. (b) No change needed. Optionally base `$interim` on `status` alone and show the time range only when `ended_at` is set. | Frontend (a) |
| CODE-6-7 | Info | **Durations are floored, and D5 does not say so.** | `intdiv(…, 60)`: 10:00:00–10:52:59 shows "(52 min)", and 59 s shows "less than a minute". This is consistent and reasonable. | Say "whole minutes, rounded down" in design.md §6.6 (D5), so that QA's expectations match. | Lead |

## Checked and found fine

- **P6-5: the summary reuses `compute_score()`:**
  - `overall_score()` sums `understood`, `confused` and `lost` over the `topic_stats()` rows and returns `compute_score()` of the sums. It is not a mean of the topic scores.
  - Topic scores and bands in "Re-teach first" and "All topics" come straight from `topic_stats()`, which uses `compute_score()` and `band_for()`.
  - The page has no other score arithmetic, and no JS on the page computes anything (`summary.js` is only `window.print()`).
- **The §3.4 examples, from the PHP CLI with the real `functions.php`:**
  - Topics 45, 46, 47 and 48 give an overall **58**, band `attention`. "Re-teach first" gives **47:0, then 46:32**, with 48 excluded.
  - In the tie-break, 0/2/0 (topic 1) against 1/0/1 (topic 2) gives **2, then 1**, because more lost votes rank first. Equal score and equal lost votes fall back to `topic_id` ascending (3 before 5).
  - With no votes, the overall is `null` and "Re-teach first" is `[]`.
  - `reteach_topics()` sorts on `[score, -lost, topic_id]` with `<=>`, which is exactly FR-6.3 AC3. The values are ints because `topic_stats()` casts them, so the comparison is numeric.
- **The same numbers over HTTP**, on a probe lecture seeded with the §3.4 votes (30, 28 and 1 voter, and topic 48 with none):
  - Overall shows "58 Needs attention". Re-teach shows T47 0, then T46 32. The table shows 22/7/1/30/85 Good, 4/10/14/28/32, 0/0/1/1/0, and "– – – 0 – No votes yet" for the topic with no votes. The header shows "30 voters".
- **Questions (D4):**
  - With 51 open, 1 answered and 1 hidden, the page shows "Unanswered questions (51)", "Answered 1. Hidden 1.", the "Showing the 50 most upvoted." note and 50 items in upvote order.
  - The hidden question's text is absent.
  - `<img src=x onerror=alert(1)>` question text and a `<b>` title are escaped (`&lt;b&gt;`) everywhere, including the print footer and the dashboard's `data-lecture-title`.
  - `question_status_counts()` is one prepared `GROUP BY` that returns zeros for missing statuses.
- **Times (D5):**
  - Same day: "30 Nov 2026, 10:00–10:52 (52 min)". Across midnight: "30 Nov 2026, 23:40–1 Dec 2026, 00:35 (55 min)". One minute: "(1 min)". Under a minute, and a reversed pair (guarded by `max(0, …)`): "less than a minute". Interim: "Started 30 Nov 2026, 10:00, still running" plus the alert.
  - **Timezone assumptions:** the DB session uses `DB_TIME_ZONE '+05:00'`, and PHP parses the strings in `APP_TIMEZONE 'Asia/Karachi'`. These agree because Karachi has no DST (architecture.md §8 and Q3 record both). The duration comes from the two timestamps parsed in the same zone, so it is correct.
- **`end.php` (FR-1.7, D7, api.md §3):**
  - GET gives 302 to `dashboard.php`. A bad CSRF token gives 403. The check order is POST → login → CSRF → `lecture_id` → owner, through `require_owner()`.
  - The update is the database.md §6.10 statement exactly. It answers 302 to `summary.php?lecture_id=135`, and ending twice also gives 302 there with `ended_at` unchanged. After the end, `live.php` gives 302 to the summary.
  - PRG is respected: there is no view, `redirect()` discards the buffer and exits, and the id in the redirect is the int from `find_lecture()`.
- **`end_modal.php`:**
  - It normalises `$endLectureId` and `$endLectureTitle` with `isset`, so it is safe on the dashboard where neither is set. It escapes both and renders the name line `hidden` when the title is empty.
  - `csrf_field()` and the relative `action="end.php"` work from both `instructor/` pages. The wording matches design.md §7.11.
  - The dashboard renders the modal only when an active lecture exists (one modal found in the HTML). `dashboard.js` sets the name with `textContent` and the id from the clicked button.
- **`live.js`:** `showEnded()` now also hides `#pc-end-open`. The rest is additive.
- **No Phase 5 regressions:** this diff does not touch `student.js`, the four question APIs or `auth.php`. The `live.js` changes are two additions that don't affect the question queue, poll, `moderated` or answered logic.
- **Print:**
  - In headless Chrome's A4 PDF, the page header, navbar, Print button and toasts are absent, the band words are present, and the footer "title. Code C6AAAA." repeats on every page. See CODE-6-5 for its clearance.
  - The print selectors (`.pc-site-header`, `.pc-site-footer`, `.pc-skip-link`, `#pc-toasts`) all exist in `header.php` and `footer.php`.
- **Conventions:**
  - `php -l` is clean on 7 PHP files, and `node --check` is clean on `dashboard.js`, `summary.js` and `live.js`.
  - There are no tabs or trailing spaces, and `end.php` has no closing `?>`.
  - New JS is in `'use strict'` IIFEs with no new globals and no `innerHTML`. The new CSS uses `pc-` classes. The `!important` colour rule is scoped to `.pc-summary` in print only.
  - Docs are in sync: architecture.md lists `end_modal.php`, `dashboard.js`, `summary.js`, `overall_score()`, `reteach_topics()` and `question_status_counts()`. api.md §3 documents D7. design.md §7.11 and §10 match the strings, apart from CODE-6-3.

## Notes for the Lead (not findings)

- **Test data:** I created lecture 135 (`C6AAAA`, demo instructor, 4 topics, 59 feedback rows, 53 questions), ended it through `end.php`, edited its times and question texts for the edge cases, and then **deleted** it. That leaves 0 `C6%` lectures, 0 topics and 0 questions for id 135, and 0 orphan feedback rows. Lecture 1 is still `active`, and the demo user was not modified. The scratch files (cookie jar, PDFs, seed SQL, CLI check) were removed.
- **Not checked by me:** modal focus and focus return in a real browser, and the visual print preview. The UI Reviewer covers both.
