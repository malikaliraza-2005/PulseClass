# Test results: Phase 7 full regression (P7-5)

This file records results as [testing.md §5](testing.md#5-recording-results) requires: the TC table with **Result**, **Date** and **Notes**.

| | |
| --- | --- |
| **Date** | 2026-12-01 |
| **Tester** | QA Tester agent |
| **Branch / commit** | `phase-7/hardening` at `31ea3d6`. No tracked files had changes in the working tree. |
| **Database** | Rebuilt fresh by the Lead from `sql/schema.sql` + `sql/seed.sql` just before the run (Phase 7 D1): the demo instructor, lecture 1 `K7QM3X` active with 3 topics, no votes, no questions. Strict `sql_mode` per connection (D5). |
| **Server** | XAMPP 8.2.12 on Windows 11 (Apache 2.4.58 hardened per D4, PHP 8.2.12, MariaDB 10.4.32). The app is served through the junction `C:\xampp\htdocs\pulseclass`. |
| **Address** | Every case used the LAN address **`http://192.168.1.9/pulseclass/`**, except TC-03 step 1, which used `localhost` on purpose. |
| **Browser** | Headless Chrome on CDP (ports 9379 and 9380). Each actor had its own isolated context (separate cookies): the demo instructor, the TC-01 second instructor, students at 360 × 780, and anonymous visitors. Background throttling was off. |
| **Concurrency** | The Security, Code, UI and SEO audits ran on the same server at the same time. Their own lectures and accounts were left alone, and none of their activity changed a result below. |

**Summary.** TC-01 to TC-17: **16 Pass**, plus TC-17 with parts 1, 2 and 4 Pass and part 3 (Lighthouse) left to the owner (D3). TC-03 step 3 (scanning with a phone) is also the owner's. **0 Fail.** NFR-1, NFR-5, NFR-7, NFR-8 and NFR-9: **Pass**. Module 7: 11 of 13 states behave as written. The other 2 work, but their UI no longer matches the requirements text (QA-7-1, a stale doc). Simulated SM-1: **Pass**. Strict mode: **Pass**.

## 1. Test cases

| ID | Area | Expected result (testing.md §3) | Result | Date | Notes |
| --- | --- | --- | --- | --- | --- |
| TC-01 | Auth | 2: "Invalid email or password." 3: dashboard. 5: redirected to login; `fetch` `get_live_stats?lecture_id=1` → JSON 401 `UNAUTHENTICATED` | **Pass** | 2026-12-01 | Registered `qa7.second@example.test` through the form (→ `login.php?registered=1`). Wrong password → "**Invalid email or password.**" Correct → `/instructor/dashboard.php`. Log out → `login.php`. Back → `login.php`; reload → `login.php`. `fetch` → **401** `application/json` `{"code":"UNAUTHENTICATED","message":"Please log in again."}`. |
| TC-02 | Create | 1–3 rejected with `is-invalid`, no rows; 4: live page with a 6-character PIN from `ABCDEFGHJKMNPQRSTUVWXYZ23456789` | **Pass** | 2026-12-01 | 2 topics: the topic fields `is-invalid`, "Topics: Add 3 to 6 topics." "PDO" + "pdo": "Topic 2: This topic is already in the list." 7 topics (fields added in DevTools): "Topics: Add 3 to 6 topics." None of these titles is in the DB. (The global row counts changed only because other reviewers created lectures meanwhile.) 4 topics: → `live.php?lecture_id=18`, PIN **`36NCU7`**, which matches the alphabet, with 4 topics. |
| TC-03 | QR / LAN | 1: localhost warning; 3: the phone opens `join.php` for that lecture | **Pass** (steps 1–2); step 3 **owner** | 2026-12-01 | Via `localhost`: "Phones can't reach localhost. Open this page using your laptop's network address, for example http://192.168.1.20/pulseclass/." Via the LAN address: no warning, the join URL `http://192.168.1.9/pulseclass/join.php?code=36NCU7` shown as text, and the QR rendered. Opening that URL in a student context lands on the lecture's join page. Scanning with a real phone is the owner's. |
| TC-04 | Join errors | 1: "No session found with that PIN." 2: joins. 3: "That session has ended." | **Pass** | 2026-12-01 | `ZZZZZZ` → `index.php?error=invalid_code&code=ZZZZZZ`, "No session found with that PIN. Check the code on the screen." `k7qm3x` → joins lecture 1 (`join.php?code=k7qm3x`, h1 is its title). The ended `Q7AAA1` → `?error=ended`, "That session has ended." Both messages appear inline under the field, not as an alert (QA-7-1). |
| TC-05 | Scoring | 85 Good (green), 32 Needs attention (red, pulsing), 0 Needs attention, grey "No votes yet" | **Pass** | 2026-12-01 | On the TC-02 lecture (18), SQL inserted 59 rows with distinct tokens (DB check 22/7/1, 4/10/14, 0/0/1, none). Live rows: **85 "Good"** bar `rgb(31,122,77)`, 85 %, no animation. **32 "Needs attention"** `rgb(194,49,43)`, animation `pc-breathe`. **0 "Needs attention"**, 0 %, `pc-breathe`. **"–" "No votes yet"**, full-width `rgb(138,148,163)`. "Voters: 59". Screenshot `out/tc05-live.png`. |
| TC-06 | Live update | Grey → red, 0, "Needs attention" within 3 s | **Pass** (simulated; a real phone is the owner's) | 2026-12-01 | Seed lecture 1, one new student per topic, **Lost** on a grey topic (each was grey before): vote response → live row **592, 1,861 and 2,109 ms** (max 2,109). Each row ended "0 Needs attention", "0 got it, 0 confused, 1 lost (1 vote)". Run again under NFR-7 blocking: 2,125 ms. |
| TC-07 | Re-vote | `total_votes` the same, breakdown moves; Got It still highlighted after reload; 1 row | **Pass** | 2026-12-01 | Lecture 1 topic 1: after Lost, `1 {0,0,1}`; after Got It, `1 {1,0,0}`. After the reload: `understood=true`, the others false. **1** `feedback` row for that token and topic. |
| TC-08 | Cross-lecture topic | 404 `NOT_FOUND`; no row | **Pass** | 2026-12-01 | A student joined to `Q7AAA1` POSTed another lecture's `topic_id` → **404 `NOT_FOUND`**, +0 rows. |
| TC-09 | Question length | 1: accepted; 2 and 3: 400 `INVALID_INPUT` | **Pass** | 2026-12-01 | A 200-code-point Urdu + emoji question via `fetch` → 200, stored with `CHAR_LENGTH` 200 (strict mode). A 200-character Urdu question typed in the browser → "Question posted", stored 200. 201 → **400 `INVALID_INPUT`**. Spaces only → **400 `INVALID_INPUT`**. (Emoji typed in the browser is still limited by `maxlength`: QA-5-1, accepted as Q10.) |
| TC-10 | XSS | Literal text on both pages; no alert | **Pass** | 2026-12-01 | `<img src=x onerror=alert(1)>` typed and posted: literal text on the student feed and the live queue, **0 `img`** elements in either list, **0 dialogs**. |
| TC-11 | Throttle | Second within 30 s → 429 and a toast; works after 30 s | **Pass** | 2026-12-01 | One student: post → 200. Again at once → **429**, toast "Please wait 30 seconds between questions." 31 s after the first → **200**, "Question posted". |
| TC-12 | Upvote integrity | +1 exactly; still "Upvoted" after reload; re-POST `"counted": false` | **Pass** | 2026-12-01 | Upvotes 0 → **1**. After the reload: `aria-label` "Upvoted. 1 vote", `aria-disabled="true"`. Re-POST → `{"upvotes":1,"counted":false}`. |
| TC-13 | Moderation and ownership | 1: both leave the student feed ≤ 5 s; "Answered (1)". 2: 403 page / 403 `FORBIDDEN`. 3: 403 `CSRF_INVALID` | **Pass** | 2026-12-01 | **Mark answered** → left the student feed after **370 ms**. **Hide** → after **4,623 ms**. "**Answered (1)**". The TC-01 instructor: `live.php` **403** "Not your lecture", `get_live_stats` **403 `FORBIDDEN`**. No `X-CSRF-Token` → **403 `CSRF_INVALID`**. |
| TC-14 | End lecture | 1: summary. 2: alert ≤ 5 s, controls gone. 3: replays 410 | **Pass** | 2026-12-01 | Live-page modal (focus on **Keep running** when it opened) → **End lecture** → summary after 310 ms. The open student page showed "This session has ended. Thanks for taking part." with the controls removed **4,989 ms** after the click (inside one 5 s poll). Replayed vote → **410 `LECTURE_ENDED`**, upvote → **410**. |
| TC-15 | Not joined | 403 `NOT_JOINED` | **Pass** | 2026-12-01 | A context that only opened `index.php` POSTed `submit_feedback` → **403 `NOT_JOINED`**. |
| TC-16 | Summary | Overall 58; lowest 0 then 32; empty "No votes yet"; questions by upvotes; print has no navbar or buttons | **Pass** | 2026-12-01 | Lecture 18 still with exactly the TC-05 votes, plus 3 open questions (9, 7 and 3 upvotes), ended from the **dashboard** modal. Overall **58 Needs attention**. Re-teach first: **Password Hashing 0**, then **SQL Injection Prevention 32**. Table rows 85/32/0 and "Session Handling – – – 0 – No votes yet". Questions ▲ 9, ▲ 7, ▲ 3. Print media: **0** navbar, **0** buttons, all 7 band words. A4 PDF (`out/tc16.pdf`) text: header "Code 36NCU7. 1 Dec 2026, 23:33–23:36 (3 min). 59 voters.", every section, and the footer "… Code 36NCU7."; no navbar or button text. |
| TC-17 | SEO | 1: robots per SEO-3, unique titles. 2: `X-Robots-Tag: noindex`. 3: Lighthouse (owner). 4: JSON-LD valid | **Pass** (1, 2, 4); part 3 **owner** (D3) | 2026-12-01 | (1) `index` "Join a lecture: anonymous feedback \| PulseClass" `index,follow`. `login` "Log in \| PulseClass" and `register` "Create an instructor account \| PulseClass": `noindex,follow`. `dashboard`, `create`, `live` (59 characters), `summary` (58), `join`, the 403 page "Not your lecture" and the 404 page "Lecture not found": `noindex,nofollow`. Every title is unique and 60 characters or fewer. (2) `get_questions`: `X-Robots-Tag: noindex`, `application/json; charset=utf-8`. (4) One JSON-LD block that parses as JSON: `@context` schema.org, `@type` WebApplication, `name`, `description`, `applicationCategory` "EducationalApplication", `operatingSystem` "Web", `isAccessibleForFree` true, `offers.price` 0 (USD); no `url`/`image` because `APP_PUBLIC_URL` is empty (SEO-8). Checked against SEO-8 by hand: the Schema.org validator is an external service, which NFR-7 rules out at runtime. `robots.txt`: `Disallow: /pulseclass/api/` only (SEO-4). |

## 2. Non-functional checks (testing.md §4)

| NFR | Check | Result | Date | Notes |
| --- | --- | --- | --- | --- |
| NFR-1 | `get_live_stats` under 300 ms with 5+ devices | **Pass** | 2026-12-01 | 12 clients at once on lecture `Q7DDD4`: **6 students** (each voted and polled `get_questions` every 5 s) and **6 live pages** (polling every 2.5 s), over 20 s. Instructor tab: median 33 ms, **max 165 ms** (the first, cold request; time to first byte 163 ms). All 57 `get_live_stats` responses: median 30 ms, max 165 ms. 37 student polls: median 25 ms, max 73 ms. All clients ran on the server machine over its LAN address. The owner's DevTools check from physical devices is part of SM-1 (D2). |
| NFR-5 | 360 px: no horizontal scroll; vote buttons ≥ 48 px | **Pass** | 2026-12-01 | Join page at 360 × 780: `scrollWidth` 360 = viewport; the shortest vote button is **48 px**. |
| NFR-7 | No internet: everything still loads (TC-06) | **Pass** | 2026-12-01 | In the instructor and student contexts, CDP `Fetch` intercepted **every** request and failed any whose host was not `192.168.1.9`. Login, the live page, the join page and the TC-06 vote ran (live row in **2,125 ms**). Hosts requested: **only `192.168.1.9`**; 0 external requests blocked. Both fonts loaded (Atkinson Hyperlegible Next and Mono), the QR rendered, Bootstrap JS was present, and there were 0 JS errors. |
| NFR-8 | Keyboard-only vote, ask, upvote, moderate, end; reduced motion → no pulse | **Pass** | 2026-12-01 | Real Tab / Enter / Space key events only, on lecture `Q7CCC3`. Student: 5 Tabs to **A Bit Confused**, Space → `aria-pressed="true"`. 8 Tabs to the textarea, typed, 1 Tab to **Post**, Enter → "Question posted". 1 Tab to an upvote, Enter → "Upvoted. 1 vote". Instructor: 6 Tabs to **Mark answered**, Enter → "Marked answered", focus on the Questions heading. 8 Tabs to **End lecture**, Enter → modal with focus on **Keep running**. 1 Tab to **End lecture**, Enter → summary. Reduced motion (`prefers-reduced-motion: reduce`): the attention row's animation is `none`; with `no-preference` it is `pc-breathe`. |
| NFR-9 | Every `api/*.php` calls `session_write_close()` | **Pass** | 2026-12-01 | Code read: `get_live_stats` (l. 23), `get_questions` (28), `moderate_question` (43), `submit_feedback` (35), `submit_question` (43) and `upvote_question` (36) each call it right after the session is read. `not_found.php` only returns 404 JSON and never reads the session. |

## 3. Module 7 states (requirements.md), each triggered once

| Condition | Expected UI | Result | Notes |
| --- | --- | --- | --- |
| Invalid PIN | 302 → `?error=invalid_code`; `alert-danger` on index | **Works; differs from the doc** (QA-7-1) | 302 → `index.php?error=invalid_code&code=ZZZZZZ`. The message shows under the field (`is-invalid` + `invalid-feedback`, the Phase 3 fix UI-3-4), and there is no `alert-danger`. |
| Lecture ended (join) | 302 → `?error=ended`; `alert-warning` | **Works; differs from the doc** (QA-7-1) | 302 → `?error=ended`, "That session has ended." under the field; no `alert-warning`. |
| Lecture ended (student write) | 410; controls gone; alert; polling stops | **Pass** | TC-14 (and SM-1: all 5 students). |
| Validation error | 400; `is-invalid` + `invalid-feedback`, or a toast | **Pass** | TC-02 (create form); a zero-width-only question → `is-invalid`, "Enter a question of 1 to 200 characters, using visible text." |
| Posting too fast | 429; toast | **Pass** | TC-11. |
| Not joined / session lost | 403 `NOT_JOINED`; toast with the join link | **Pass** | TC-15 (API). UI: after the PHP session file was deleted, the student poll showed "Your session expired. Reopen the join link." with **Rejoin** → `join.php?code=K7QM3X`. |
| Instructor logged out during a poll | 401; redirect to `login.php` | **Pass** | Logged out in a second tab; the open live page moved to `/instructor/login.php` within one poll. |
| Not the owner | 403 `FORBIDDEN`; 403 page | **Pass** | TC-13 step 2. |
| Stale form / missing CSRF | 403 `CSRF_INVALID`; "Your page expired. Reload and try again." | **Pass** | TC-13 step 3 (API). UI: with the page's CSRF meta changed, **Mark answered** showed "Your page expired. Reload and try again." |
| Network failure | One "Connection lost, retrying…" toast; polling continues | **Pass** | Live page offline 6 s: one toast, status "Reconnecting…". Back online: "Reconnected", status "Updated 23:40:31". |
| Server or database error | 500; generic toast | **Pass** (simulated) | `Fetch.fulfillRequest` 500 on `get_live_stats` → "Something went wrong on the server. Try again.", then "Reconnected". On `submit_feedback` → "Your vote didn't go through. Try again.", and nothing pressed. |
| No votes yet / no questions yet | Grey bar / empty-state text | **Pass** | Live: all rows "No votes yet" and the note "Waiting for votes. Share the join code." Student: "No questions yet. Be the first to ask." |
| Request in progress | Button disabled + `spinner-border-sm` | **Pass** | Vote held in flight: the group has `aria-busy="true"`, `spinner-border-sm`, and every button `aria-disabled="true"`. This is `aria-disabled`, not `disabled`, so focus is kept (the UI-4-3 decision). |

## 4. Simulated SM-1 (Phase 7 D2)

Lecture `Q7BBB2` ("QA7 SM-1 rehearsal: Web Technologies Lecture 6"): **5 isolated browser contexts** (360 × 780, LAN address; two typed the code in lower case) and the instructor on the live page. Times are measured from the start of each step.

| Step | Time |
| --- | --- |
| Instructor live page ready | 2,378 ms after start |
| 5 students join (in parallel) | **1,966 ms** for all 5 |
| 5 students vote on all 3 topics (15 votes) | 724 ms to send; live page shows "Voters: 5" after **852 ms** |
| 5 students ask a question each | 258 ms to post; all 5 on the live queue after **2,553 ms** |
| 5 students upvote (one each) | 226 ms |
| Instructor: Mark answered + Hide | 1,137 ms for both; both gone from **all 5** student feeds after **2,513 ms** |
| Instructor: End lecture (modal) → summary | **1,054 ms** (including about 600 ms with the modal open) |
| All 5 student pages in the ended state | **5,050 ms** after the End button was pressed, so about 4.4 s after the End form was sent (one 5 s student poll) |
| Whole flow | 15.5 s |

Summary: "Overall comprehension 50 Needs attention"; Re-teach first "SQL Injection Prevention 40", then "Password Hashing 50"; "Unanswered questions (3)", "Answered 1. Hidden 1." DB: 15 votes, questions `answered`, `hidden` and 3 × `open`, each with 1 upvote. No JS errors in any of the 6 contexts. The real rehearsal with 5 or more physical devices is the owner's (D2).

## 5. Strict `sql_mode` (D5)

| Check | Result | Notes |
| --- | --- | --- |
| Maximum-length title and topics save | **Pass** | `create.php` with a 150-character title and three 100-character topic names → saved (`CHAR_LENGTH` 150; 100, 100, 100) and redirected to its live page. A 151-character title (with `maxlength` removed in DevTools) → "Title: Use 150 characters or fewer.", not saved. |
| Maximum-length question saves | **Pass** | 200 code points (Urdu + emoji) → `CHAR_LENGTH` 200 (TC-09). |
| Every other write under strict mode | **Pass** | Votes, re-votes, questions, upvotes, moderation, End and registration all succeeded in the cases above. No SQL error appeared in the UI or in any response. |

## 6. PHP notices and console errors

- **`error.log`:** 59,267 bytes at the start and 61,560 at the end. Every added line comes from the other audits' probes: `no-such-page.php` and `sitemap.php` not found, an `Input variables exceeded 1000` startup warning from a crafted `::1` request, and `AH01630` / `AH01276` access denials for `sql/`, `includes/` and `assets/`. **None** comes from a page or endpoint QA exercised, and none is a notice from app code. The Phase 6 summary-title notice (QA-6-1) did not appear: the summary titles measured 58 characters.
- **Console:** 0 JS errors, 0 exceptions and 0 dialogs in every context of every run. The only `Log` entries are Chrome's "Failed to load resource" lines for the deliberate 400, 401, 403, 404, 410, 429 and 500 responses.

## 7. Findings

| ID | Severity | Finding | Reproduction | Evidence | Owner |
| --- | --- | --- | --- | --- | --- |
| QA-7-1 | Low (docs) | **Two index error states differ from the docs.** requirements.md Module 7 says "Bootstrap `alert-danger` on index" for an invalid PIN and "`alert-warning` on index" for an ended lecture, and the design.md §6.1 sketch shows `alert-danger`. Since the Phase 3 fix UI-3-4, `index.php` shows the message inline under the code field (`is-invalid` + `invalid-feedback`, tied to the input with `aria-describedby`), with no alert. The behaviour and wording are right (TC-04 passes). Only the two documents are out of date. | Open `index.php?error=invalid_code` or `?error=ended`. | §3 rows 1–2; `index.php` l. 70–77 | Lead / owner: update requirements.md Module 7 and design.md §6.1 to the inline treatment, or restore an alert. |

No other findings. Earlier accepted items (QA-5-1 emoji and `maxlength` as Q10) were not re-raised.

## 8. Clean-up

- **QA lectures deleted:**
  - 8 `Q7AAA1`, 9 `Q7BBB2`, 10 `Q7CCC3`, 11 `Q7DDD4` and 24 `Q7EEE5`, all created by SQL.
  - 18 `36NCU7` ("QA7 TC-05 lecture", created through `create.php`) and 19 `3GBAUE` (the strict-mode lecture, created through `create.php`).
  - Their rows went with them: 22 topics, 82+ `feedback` rows (including the 59 TC-05 rows), 15 questions and 7 `question_upvotes` rows.
- **Instructor deleted:** `qa7.second@example.test` (id 5), registered in TC-01. It owned no lectures.
- **Lecture 1:** QA's 3 votes on it were found by reading the voter tokens of QA's own student sessions, and only those rows were deleted (ids 313–315). QA posted no questions on it. Final state: **`active`, `ended_at` NULL, 3 topics, 0 votes, 0 questions**, as seeded.
- **Sessions:** two PHP session files belonging to QA's own test students were deleted (the Module 7 `NOT_JOINED` check).
- **Final DB state, as far as QA is concerned:** QA's data is gone; the only instructor QA leaves is the demo account. Still present are the other audits' own data: instructors 4 `u7-ui@example.test` and 8 `u7-kb@example.test`, and lectures 12–16 (`U7…`) and 23 (`PJ5XBN`, owned by instructor 8). The DB matches the seed only once those audits clean up.
- **Files:** only this file was written. Git state was not touched. The scripts (`qa7.mjs`, `m7b.mjs`) and the evidence (`out/report-*.json`, `out/tc16.pdf`, screenshots) are in the session scratchpad `qa7/` folder.
