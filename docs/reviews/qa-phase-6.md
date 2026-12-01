# QA report: Phase 6 (End lecture and summary, P6-6)

Date: 2026-12-01 · Tester: QA Tester agent · Branch: `phase-6/end-and-summary` · Commit under test: `5d8840b` ("Phase 6: End lecture … and the post-lecture summary with print stylesheet"). No tracked files had changes in the working tree; the only untracked files were the other reviewers' `code-phase-6.md` and `security-phase-6.md`. · Scope:
- TC-14 (from the live-page modal and the dashboard modal), TC-16 (screen, print media and PDF), and TC-04 step 3.
- FR-1.7, FR-6.3, requirements §3.3 and §3.4 (including the tie-break example), and Phase 6 D1–D7.
- design.md §6.6, §7.11, §8 and §10 (summary wording).
- The End modal's focus behaviour, ending a lecture twice, GET `end.php`, access control, the full product flow, NFR-1 for the summary, PHP and console errors, and the TC-06, TC-07, TC-11, TC-12 and TC-13 regressions.

**Environment:** XAMPP 8.2.12 on Windows 11: Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32. The app is served through the junction `C:\xampp\htdocs\pulseclass` → repo `pulseclass/`.
- **LAN address.** The laptop's address had changed since Phase 5, so every case used **`http://192.168.1.9/pulseclass/`** (from `ipconfig`).
- **Browser.** Headless Chrome on CDP port 9378. Each actor had its own isolated context: the demo instructor, students at 360 × 780, a second instructor, and an anonymous visitor. The "second tab" case used another tab in the instructor's own context. Print was checked with `Emulation.setEmulatedMedia {media: 'print'}` and with an A4 `Page.printToPDF`, whose text was read with `pdftotext`.
- **Test data.** All created by SQL and owned by the demo instructor unless stated:

  | Lecture | Code | What it holds |
  | --- | --- | --- |
  | 126 | `Q6AAA1` | TC-16: 59 votes giving exactly 22/7/1, 4/10/14, 0/0/1 and 0/0/0; 4 open questions with 9, 7, 3 and 0 upvotes, 2 answered and 1 hidden. One open question reads "Why does `<br>` break my form?" |
  | 127 | `Q6BBB2` | Tie-break 0/2/0 vs 1/0/1 plus a 3/0/0 topic; 55 open questions, 1 answered, 1 hidden; ended 09:00–10:15 |
  | 128 | `Q6CCC3` | Active, one voted topic (2/1/0), no questions |
  | 129 | `Q6DDD4` | No votes, all questions answered or hidden; ended 10:00:00–10:52:30 |
  | 130 | `Q6EEE5` | Across midnight: 30 Nov 23:50 to 1 Dec 00:10 |
  | 131 | `Q6FFF6` | 30 seconds long |
  | 132 | `Q6GGG7` | Ended from the dashboard |
  | 133 | `Q6HHH8` | Ended twice |
  | 134 | `Q6JJJ9` | Regressions |
  | 137 | `SKKB8G` | Created through `create.php` for the full flow (its code is random) |

  Plus a second instructor, `qa6.other@example.test` (id 49).
- **Scripts:** `qa6_ui.mjs` (sections `tc14`, `dash`, `twotab`, `access`, `summaries`, `flow` and `regress`) and `title.mjs`, with the harness `../qa5/cdp.mjs`. **Evidence:** `run1/report-*.json`, `run1/tc16.pdf` and screenshots. These are in the session scratchpad `qa6/` folder. No app code or other doc was changed.

**Result: 22 Pass, 1 Fail.** One Low finding (QA-6-1, the failed case) and one Info observation (QA-6-2). No Critical, High or Medium findings.

## 1. Results

| # | Case | Steps | Expected | Actual | Result |
| --- | --- | --- | --- | --- | --- |
| 1 | TC-14 step 1 and §7.11: End from the live page | Lecture 126. Click **End lecture** in the title row, then press Esc. Open it again and click **Keep running**. Open it a third time and click **End lecture** | The modal wording, focus on Keep running, no change on close, then redirected to the summary | The button reads "End lecture" (`btn-outline-danger`). Modal: title "**End this lecture?**", the lecture's name, the body "**Students won't be able to vote or ask questions after this. You can still view the summary.**", **Keep running** (`btn-secondary`) and **End lecture** (`btn-danger`). Focus was on **Keep running** when the modal opened. After Esc: closed, focus back on `pc-end-open`, DB still `active`/NULL. After Keep running: the same. After **End lecture**: on `summary.php?lecture_id=126` **1,018 ms** after the click, DB `ended` with an `ended_at`. | Pass |
| 2 | TC-14 step 2: an open student page | A 360 px student page on lecture 126 (and on 132 for #13) stays open while the lecture ends | Within 5 s or less, the "This session has ended" alert appears and the controls are gone | Lecture 126: the alert "**This session has ended. Thanks for taking part.**" was showing at the first check, **under 2.6 s** after the End click. Topics, form and tabs were removed, there were 0 buttons, and the 4 questions stayed. Lecture 132 (dashboard end): **2,701 ms** after the summary loaded. | Pass |
| 3 | TC-14 step 3: replays | From the ended student page, `fetch` (as DevTools would) `submit_feedback`, `upvote_question` and `submit_question` | 410 `LECTURE_ENDED` for each, nothing written | Vote **410 `LECTURE_ENDED`**, upvote **410**, question **410**. Feedback rows still 59 and questions still 7. Screenshot: `run1/tc14-student.png`. | Pass |
| 4 | TC-16 (screen) | The summary of lecture 126 after #1 | Overall **58** Needs attention; Re-teach first 0, then 32; the empty topic "No votes yet"; open questions by upvotes | Header: "Code Q6AAA1. 1 Dec 2026, 22:50–22:52 (2 min). 59 voters." Overall: **"58 Needs attention"** (`data-band="attention"`). Re-teach first: **"1. Password Hashing 0 Needs attention"**, then **"2. SQL Injection Prevention 32 Needs attention"**. Table: 22/7/1/30/**85**/Good, 4/10/14/28/**32**/Needs attention, 0/0/1/1/**0**/Needs attention, "Session Handling – – – 0 – **No votes yet**". "**Unanswered questions (4)**", "**Answered 2. Hidden 1.**" Questions: ▲ 9, ▲ 7, ▲ 3 (the `<br>` question shown as literal text), ▲ 0. The hidden question is absent. Title "Summary: QA6 TC-16 lecture: PHP PDO and MySQL \| PulseClass"; robots `noindex,nofollow`. Screenshot: `run1/tc16-screen.png`. | Pass |
| 5 | TC-16 (print) and CSS-5 | Emulate print media on the same page, then print an A4 PDF and read its text | No navbar or buttons; colours black; band words kept; the footer has the title and code | Print media: **0** visible header/nav elements, **0** visible site footers, **0** visible buttons (Print is hidden), **0** visible band chips. All 7 band words were present. The only text colour was `rgb(0, 0, 0)`. `thead` is `table-header-group`. The print footer was visible: "QA6 TC-16 lecture: PHP PDO and MySQL. Code Q6AAA1." with `position: fixed`. PDF: 1 A4 page (595 × 842 pt). Its text has the header line, "58 Needs attention", both Re-teach first lines, the table with "No votes yet", the 4 questions and the footer, and **no** "PulseClass" navbar, "Log out" or "Print". `run1/tc16.pdf`. | Pass |
| 6 | TC-04 step 3 | A new visitor types `q6aaa1` (lower case) on `index.php` after the lecture ended | "That session has ended." | Redirected to `index.php?error=ended&code=Q6AAA1`. The message "**That session has ended.**" appeared and the code stayed in the box. | Pass |
| 7 | §3.4 tie-break and the overall score | Summary of lecture 127: A 0/2/0, B 1/0/1, C 3/0/0 | B (more lost votes) listed before A, both 50; overall vote-weighted | Re-teach first: **"Topic B split room 50"**, then **"Topic A all confused 50"**. Overall **71 Watch**: (400 + 100) / 7 = 71.4 is the vote-weighted value; the mean of the topic scores would be 67. "7 voters". | Pass |
| 8 | More than 50 open questions (D4) | Summary of lecture 127: 55 open questions | The real total in the heading, the note, 50 listed by upvotes | "**Unanswered questions (55)**", "Answered 1. Hidden 1.", the note "**Showing the 50 most upvoted.**", and **50** items. Their upvote sequence (10 ×5, 9 ×5 … 1 ×5) equals SQL `ORDER BY upvotes DESC, created_at ASC, id ASC LIMIT 50`; ties are oldest first. | Pass |
| 9 | Interim summary (D3) | Summary of the active lecture 128 | The alert "Interim results. The lecture is still running."; "Started …, still running" | The alert `alert-warning` "**Interim results. The lecture is still running.**" Header: "Code Q6CCC3. **Started 1 Dec 2026, 22:50, still running**. 3 voters." The design example shows the time only (QA-6-2). | Pass |
| 10 | Duration formats (D5) | Summaries of lectures 129, 130 and 131, plus 126, 127 and 137 | Same day "date, HH:MM–HH:MM (n min)"; both dates across midnight; "less than a minute" | 129: "1 Dec 2026, 10:00–10:52 (**52 min**)" (52 min 30 s, rounded down). 130: "**30 Nov 2026, 23:50–1 Dec 2026, 00:10 (20 min)**". 131: "1 Dec 2026, 11:00–11:00 (**less than a minute**)". 127: "(75 min)". 126: "(2 min)". | Pass |
| 11 | Empty parts (§10) | 129 (no votes; all questions answered or hidden), 128 and 131 (no questions) | "No data"; "No topic has votes yet."; "No unanswered questions."; "No questions were asked." | 129: "Overall comprehension **No data**", "**No topic has votes yet.**", every row "– – – 0 – No votes yet", "Unanswered questions (0)", "Answered 2. Hidden 1.", "**No unanswered questions.**", "0 voters". 128, 130 and 131: "**No questions were asked.**" with "Answered 0. Hidden 0." | Pass |
| 12 | One voted topic | Summaries of 128 and 130 | Re-teach first lists one topic | 128: one item, "Fetch API Basics 83 Good"; overall 83 Good. 130: one item, "Late topic one 100 Good". | Pass |
| 13 | D1: End from the dashboard | Dashboard: open **End** for lecture 133 and press Esc; open **End** for 132, click **Keep running**; open it again and click **End lecture** | The modal names the clicked lecture and fills its id; focus on Keep running; focus back on the opener; End only for active lectures | Lecture 133's modal: name "QA6 Two tab end lecture", hidden field **133**, focus on Keep running. After Esc, focus went back to **133's End button**. Lecture 132's modal: name "QA6 Dashboard end lecture", field **132**. After Keep running, focus went back to 132's button. 133 was still `active`. **End lecture** → `summary.php?lecture_id=132`, DB `ended`. Rows before: active lectures "Open live, Summary, End", ended lectures "Summary" only. After: 132 shows "**Summary**" only. Screenshot: `run1/dashboard.png`. | Pass |
| 14 | Ending twice (FR-1.7 AC2) | Lecture 133 open in two tabs. Tab 1: open the modal and **double-click** End lecture. Tab 2: wait, then submit its End form (`requestSubmit`) | Both land on the summary; `ended_at` unchanged; tab 2's End button hides | The double click sent 2 POSTs, landed on the summary, and set `ended_at` 22:53:36. Tab 2 hid **End lecture** and showed "Lecture ended. View summary" (status "Lecture ended") **1,474 ms** later. Its own End then landed on `summary.php?lecture_id=133`, with **`ended_at` still 22:53:36**. | Pass |
| 15 | D7: GET `end.php` | Open `end.php?lecture_id=134` | Redirect to the dashboard, nothing ends | Landed on `/instructor/dashboard.php`; 134 still `active`/NULL. | Pass |
| 16 | CSRF on End | POST `end.php` for 134 with no `csrf` and with a wrong one | 403 | **403** both times; 134 still active. | Pass |
| 17 | Access | Instructor 49: POST `end.php` for 134 with its own valid CSRF; GET `summary.php?lecture_id=127`. Anonymous GET of the summary. The owner requests summary ids 999999 and `abc` | 403 for a non-owner; login for anonymous | Non-owner: End **403** "Not your lecture" (134 still active); summary **403** "Not your lecture", with none of the lecture's data in the page. Anonymous: **302** to login. 999999 and `abc`: **404**. | Pass |
| 18 | The live page of an ended lecture | Open `live.php?lecture_id=126` after the end | Redirect to the summary | Landed on `summary.php?lecture_id=126`. | Pass |
| 19 | The full flow | `create.php` (title + 3 topics) → live page → 2 students join with the lower-case code → votes (understood, lost, confused) → 2 questions → upvote → **Mark answered** on one → End (live modal) → summary | Every step works; the summary matches | Created lecture 137 (`SKKB8G`) and redirected to its live page. The summary read: "(less than a minute). **2 voters**." Overall **50 Needs attention** ((100 + 50) / 3). Re-teach first: "Fetch API Basics **0**", then "Forms and Validation **75** Watch". Rows 1/1/0/2/75, 0/0/1/1/0, and "JSON Responses … No votes yet". "**Unanswered questions (1)**", "Answered 1. Hidden 0.", "▲ 1 Does fetch send cookies by default?" Screenshot: `run1/full-flow-summary.png`. | Pass |
| 20 | NFR-1: the summary page under 300 ms | 20 sequential `fetch` calls each for lectures 126 and 127 (55 questions) | Under 300 ms | 126: median 32.9 ms, **max 35.1 ms**. 127: median 32.3 ms, **max 35.0 ms**. | Pass |
| 21 | Regressions | Lecture 134: TC-06 (3 trials), TC-07, TC-12, TC-11, TC-13 steps 1 and 3 (step 2 for the new pages is #17) | Unchanged | TC-06: **1,940, 239, 815 ms**. TC-07: `understood=true` after a reload, 1 row. TC-12: "Upvoted. 1 vote" after a reload; the re-POST returned `counted: false`, 1. TC-11: **200, 429** with the toast. TC-13: answered left the student feed after **1,955 ms**, hidden after **1,327 ms**; "Answered (1)"; no CSRF → **403 `CSRF_INVALID`**. | Pass |
| 22 | SEO-1 title length and the PHP log | Compare `error.log` sizes; view the summary of a lecture whose title has 40 or more characters | Title at most 60 characters; no new log lines | `error.log` grew from 51,848 to 54,032 bytes. Every new line is `[php:notice] seo_head: title exceeds 60 characters (62)`. Reproduced: lecture 122's summary has a **62-character** `<title>` and adds a log line on every view; lecture 126's has 58 (QA-6-1). Nothing appears in the page or in any JSON, and `php -l` on the changed files is clean. | **Fail** (QA-6-1) |
| 23 | No JS console errors | CDP on every page in every context | None | **0 JS errors, 0 exceptions, 0 dialogs.** The only `Log` lines are Chrome's "Failed to load resource" for the deliberate 403 (CSRF, non-owner), 404, 410 and 429 responses. | Pass |

## 2. Findings and observations

| ID | Severity | Finding | Reproduction | Evidence | Owner |
| --- | --- | --- | --- | --- | --- |
| QA-6-1 | Low | **The summary's `<title>` is 62 characters for any lecture title of 40 or more characters.** That breaks SEO-1 (60 at most), and `seo_head()` writes a `[php:notice]` line to `error.log` on every view. `summary.php` cuts the title to 40 characters, and "Summary: " (9) + 40 + " \| PulseClass" (13) = 62. `live.php` uses "Live: " (6) and stays at 59. A shorter title (lecture 126, 36 characters) gives 58. | As the owner, open `summary.php` for a lecture titled "Web Technologies Lecture 9: An Unusually Long …" | `<title>Summary: Web Technologies Lecture 9: An Unusuall… \| PulseClass</title>` (62); `error.log` +139 bytes per view | Backend Developer / SEO Specialist: cut to 38 characters in `summary.php` (60 − 9 − 13). |
| QA-6-2 | Info | **The interim header includes the date.** It reads "Started 1 Dec 2026, 22:50, still running", while design.md §6.6 and Phase 6 D3 show "Started 10:00, still running". The date is consistent with the ended format (D5), so this is a doc-or-code wording choice, not a defect. | Open the summary of an active lecture. | #9 | Owner / UI Reviewer: align design.md §6.6 with the code, or drop the date. |

## 3. Gate 6 checklist (QA's part)

| Criterion | Status | Evidence |
| --- | --- | --- |
| TC-14 passes (live modal and dashboard modal) | **Pass** | #1–#3, #13 |
| TC-16 passes (overall 58; Re-teach first 0 then 32; "No votes yet"; questions by upvotes) | **Pass** | #4 |
| TC-04 step 3 passes | **Pass** | #6 |
| The print preview shows no navbar or buttons, and the band words are present | **Pass** (print media and A4 PDF) | #5 |
| The full flow works: create, join, vote, ask, upvote, moderate, end, summary | **Pass** | #19 |
| Regressions TC-06, TC-07, TC-11, TC-12 and TC-13 | **Pass** | #21 |
| No open Critical or High findings | **Pass for QA.** QA-6-1 (Low) is open: a fix is one constant. QA-6-2 is Info. | §2 |

QA's part of Gate 6 is **met**, apart from Low finding QA-6-1, which should be fixed before the owner approves because it adds a log line on every summary view of a lecture with a long title.

## 4. Clean-up

- **Lectures:** deleted QA's lectures 126–134 (codes `Q6AAA1` to `Q6JJJ9`) and 137 (`SKKB8G`, "QA6 Full flow lecture", created through `create.php`), with their rows: 31 topics, 76 `feedback` rows, 73 questions and 2 `question_upvotes` rows. The final check found none of those ids left.
- **Instructors:** deleted `qa6.other@example.test` (id 49). It owned no lectures. The only instructor is still the demo account. The other reviewers' lectures (codes `U6…`, ids 121–125 and 138–143) and instructors were left alone.
- **Lecture 1:** not used. It is still `active` with `ended_at` NULL.
- **Sessions:** none deleted.
- **Files:** nothing was added to `pulseclass/`, and only this report was written. Git state was not touched. The scratch evidence is in the session scratchpad `qa6/` folder.
