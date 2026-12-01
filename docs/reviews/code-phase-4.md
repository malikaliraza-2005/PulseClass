# Code review: Phase 4 (P4-9, code part)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change** | `git show 2d74e3b` (branch `phase-4/core-loop`) |
| **Scope** | `pulseclass/api/{submit_feedback,get_live_stats}.php`, `pulseclass/includes/{functions,auth,lectures}.php`, `pulseclass/instructor/live.php`, `pulseclass/join.php`, `pulseclass/assets/js/{live,student}.js`, the new Phase 4 sections of `pulseclass/assets/css/style.css`, and the doc changes in the same commit |
| **Result** | 0 Critical, 0 High, 1 Medium, 6 Low |

## Findings

### CODE-4-1 · Medium · The `NOT_JOINED` toast has no Rejoin link, and a 410 shows a toast as well as the ended state
- **File:** `assets/js/student.js` lines 15–20 (`VOTE_ERRORS`) and 83–92 (catch).
- **Evidence:**
  - design.md §8 ("Join: topics") says 403 `NOT_JOINED` shows a toast "with a **Rejoin** link", and requirements.md Module 7 ([M]) says "Toast with a link to the join URL". `student.js` calls `showToast(VOTE_ERRORS.NOT_JOINED, 'danger')`. `showToast()` only takes text, so the student is told to "Reopen the join link" but is given no link. On a phone whose session cookie has expired, the only way back is to retype the PIN on `index.php`.
  - For 410, design.md §8 says "the ended state (§6.2)", which `showEnded()` provides: the groups are removed and the `role="status"` alert "This session has ended. Thanks for taking part." is shown. `student.js` then **also** shows the toast "This session has ended.". Both sit in live regions, so a screen reader hears the same news twice.
- **Fix:**
  - Render the join URL from PHP as `data-join-url` on `<body>` (join.php already has `join_url()` and the code). Then either give `showToast()` an optional `{ href, text }` link that it builds with `createElement('a')` and `textContent` (this is an `api.js` contract change, so update api.md §4), or show a dismissible inline `alert` that holds the link.
  - Skip the toast for `LECTURE_ENDED`, because `showEnded()` is the whole treatment.
- **Owner:** Frontend (with an api.md §4 update if `showToast()` changes)

### CODE-4-2 · Low · Focus can be lost after a vote: the pressed button is disabled while focused, and it is refocused only on error
- **File:** `assets/js/student.js` lines 39–53 (`setPending` disables every button in the group) and 66–93 (`vote`).
- **Evidence (code reading):**
  - A keyboard user presses Space on "Lost". `setPending(…, true)` sets `disabled` on the focused button. Browsers that apply the HTML "focus fixup" rule then move focus to `<body>`. On **success**, nothing gives focus back, so the next Tab starts again from the top of the page. On **error**, line 90 refocuses the button, so the two paths behave differently.
  - On a 410, `showEnded()` removes every group, so the `document.body.contains(button)` guard is false and focus is left on `<body>`.
- **Fix:**
  - After `setPending(group, button, false)` on both paths, call `button.focus()` if `document.activeElement` is `body` or `null`. Alternatively, use `aria-disabled="true"` plus the `pc-pending` guard that already exists, instead of the `disabled` property, while the request is pending. Focus then never leaves the button.
  - On a 410, move focus to `#pc-ended`: give it `tabindex="-1"` and call `focus()`.
  - The UI Reviewer should confirm the behaviour in Chrome and Firefox with the keyboard.
- **Owner:** Frontend

### CODE-4-3 · Low · `live.js` error branches: "Not available" announces "Reconnecting…", and a server error reads as a lost connection
- **File:** `assets/js/live.js` lines 101–118 (`setStatus`) and 217–232 (catch in `poll`).
- **Evidence:**
  - For `FORBIDDEN`, `NOT_FOUND` and `INVALID_INPUT`, polling stops and `setStatus('Not available', true)` runs. Because `lost` is true, the visually hidden status text becomes `STATUS_LOST` ("Reconnecting…"). Screen readers therefore hear that the page is reconnecting while polling has actually stopped for good. The red "Not available" styling also borrows the connection-lost colour.
  - Every other code, including `SERVER_ERROR` (500) and `METHOD_NOT_ALLOWED`, takes the network branch and shows "Connection lost, retrying…". Module 7 gives 500 a "Generic toast", and design.md §10 has the generic 500 text "Something went wrong on the server. Try again.". Retrying after a 500 is right; only the wording is wrong.
  - Neither "Not available" nor the toast "This lecture can't be shown. Open it from your lectures." is in design.md §10.
- **Fix:**
  - Give `setStatus()` the screen-reader text as a third argument, or a separate state for "stopped", so that the stop branch announces "Not available".
  - Split the retry branch: on `NETWORK`, show the connection-lost toast; on anything else, show the §10 generic 500 toast. Keep the one-toast-per-outage flag for both.
  - Add the new strings to design.md §10.
- **Owner:** Frontend; docs by the Lead

### CODE-4-4 · Low · Duplication that belongs in `includes/`: the lecture lookup and the positive-int parsers
- **Files:** `includes/auth.php` lines 187–216 (`require_owner`), `includes/lectures.php` lines 61–73 (`find_lecture`) and 11–15 (`lecture_id_param`), `includes/functions.php` lines 330–339 (`positive_int`).
- **Evidence:**
  1. `require_owner()` and `find_lecture()` hold the same `SELECT id, instructor_id, title, lecture_code, status, created_at, ended_at FROM lectures WHERE id = ?`, character for character. They also return different types: `require_owner()` casts `id` and `instructor_id` to int, and `find_lecture()` does not. A caller that compares `find_lecture(...)['id'] === $lectureId` would silently fail.
  2. There are two positive-int parsers with different rules. `lecture_id_param()` uses `filter_var(FILTER_VALIDATE_INT)`, which accepts `"+39"`, `" 39"` and `"39 "` (I checked this in the CLI). `positive_int()` rejects all three. A `lecture_id` is therefore valid in a query string but not in a JSON body.
  3. In `positive_int()`, the clause `(int) $value <= PHP_INT_MAX` is always true, so it is dead code. The regex already limits the value to 10 digits.
- **Fix:**
  - Make `require_owner()` call `find_lecture()`, and do the int casts inside `find_lecture()`.
  - Implement `lecture_id_param()` as `return positive_int($source['lecture_id'] ?? null);`. This gives one rule for every ID, and the strict one. Phase 3's `live.php` tests (`abc`, `lecture_id[]`, missing) behave the same.
  - Drop the dead clause.
- **Owner:** Backend

### CODE-4-5 · Low · `lecture_questions()` returns open questions for any status that is not `'answered'`
- **File:** `includes/lectures.php` lines 153–169.
- **Evidence:** The two SQL strings match database.md §6.7 and §6.8 exactly. However, the selector is `$status === 'answered' ? … : …`, so `lecture_questions($pdo, $id, 'hidden')`, or a typo such as `'answred'`, quietly returns the **open** list. Phase 5 adds moderation, which uses the status values `answered` and `hidden`. That is where a misuse would put the wrong list on the projector without any error.
- **Fix:** Use a `match ($status) { 'open' => …, 'answered' => … }`. It throws `UnhandledMatchError` on anything else, and the API handler logs that and returns a 500. Alternatively, split it into `open_questions()` and `answered_questions()`.
- **Owner:** Backend

### CODE-4-6 · Low · Small cleanups: a dead `data-summary-url`, logic in the view, and extra blank lines at the end of files
- **Evidence:**
  1. **Dead attribute:** `instructor/live.php` lines 33–38 set `data-summary-url` with the comment "the summary path [is] read by live.js". `live.js` never reads it (grep finds no match), and the ended banner's link is server-rendered at line 55. Either drop the attribute and fix the comment, or have `showEnded()` build the link from it, but not both.
  2. **Logic in the view:** `join.php` has `<?php $topicId = (int) $topic['id']; $mine = $myVotes[$topicId] ?? null; ?>` and `<?php $pressed = $mine === $level; ?>` below the `/* ---- view ---- */` marker. Phase 3 kept all logic above that marker (CODE-3 "Lint and format"). Fix: build `$topics` with `pressed_level` in the logic block, so the view only reads values.
  3. **End of file:** in the committed blobs, `includes/auth.php`, `includes/functions.php` and `includes/lectures.php` now end with `}\n\n`. The other PHP files end with a single newline. Fix: remove the extra newline.
- **Owner:** Backend (1–3); Frontend if `live.js` takes over the summary link

### CODE-4-7 · Low · The docs don't quite match the code
- **Evidence and fix:**
  1. **database.md §6:** this section says "Use these queries exactly as written. Changing any of them means updating this document". The new `voter_votes()` query (`SELECT f.topic_id, f.understanding_level FROM feedback f JOIN topics t ON t.id = f.topic_id WHERE t.lecture_id = ? AND f.voter_token = ?`), which FR-2.3 AC1 depends on, is not listed there. Fix: add it as §6.11 ("Own votes, for the student page") and point FR-2.3 AC1 to it. *(Owner: Backend)*
  2. **architecture.md §5, "Lecture data" row:** it still reads "topics in order, the `lecture_id` parameter, collation duplicates". The §4 tree was updated, but this row was not. Fix: add "lecture lookup, topic stats, active voters, own votes, question lists". *(Owner: Backend)*
  3. **phase-4-core-loop.md, P4-4:** the task still lists "`localStorage` restore (FR-2.3…)", which D2 in the same file replaced with a server-side restore. Fix: change it to "pressed state from the server (D2)". *(Owner: Lead)*
  4. **design.md §10:** the new strings are missing: "Connecting…", "Lecture ended" (status), "Not available", "This lecture can't be shown. Open it from your lectures.", "Couldn't reach the server. Check your Wi-Fi and try again." and "Your vote didn't go through. Try again.". See also CODE-4-3. *(Owner: Lead, with the UI Reviewer)*
  5. **design.md §6.3 diagram:** it still shows "Voters: 31" at the top of the left column. D4 puts it beside the title, and the code does that. Fix: redraw that line of the diagram. *(Owner: UI Reviewer to confirm)*

## Checked and found fine

- **Scoring (P4-1):** I ran the CLI check in `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\score_check.php`. It requires the real `includes/functions.php`.
  - All 9 rows of requirements.md §3.4 pass on both score and band: null/none, 85/good, 32/attention, 0/attention, 60/watch, 80/good, 79.5→80/good, 83/good and 50/attention.
  - Extra cases also pass: the tie-break pair 0/2/0 and 1/0/1 (both 50), 100, 59.5→60/watch and 79.4→79/watch.
  - `band_for()` was checked at every boundary: 0, 59, 60, 79, 80, 100 and null.
  - An exhaustive comparison over every (U, C, L) with N ≤ 60 (39,711 combinations) against an integer-only reference, `intdiv(2·points + N, 2N)`, gave **0 mismatches**. Float `round()` is safe here, because a true x.5 is (2k+1)/2, which is exact in binary, and IEEE division is correctly rounded.
  - `compute_score()` returns an `int`, so the JSON shows `80`, never `80.0`. It returns `null` for N = 0.
  - Weights come only from `VOTE_LEVELS`, and JS never sees them.
- **Canonical queries:** these were compared with database.md character for character, apart from indentation:
  - `topic_stats()` matches §6.1, including the `LEFT JOIN`, the `COALESCE`s, `GROUP BY t.id, t.topic_name` and `ORDER BY t.id`. The counts are cast with `(int)` before `compute_score()`.
  - `active_voters()` matches §6.2.
  - The upsert matches §6.3, with the level bound twice and no `VALUES()`.
  - The topic check matches §6.4.
  - `lecture_questions()` matches §6.7 and §6.8.
- **Query efficiency (EXPLAIN on MariaDB 10.4):**
  - §6.1: `topics` uses `uq_topics_lecture_name` (its leading `lecture_id`, "Using index"), and `feedback` uses `uq_feedback_voter_topic` by `topic_id`. The temporary table and filesort apply to 3–6 rows.
  - §6.2 is covered entirely by the two unique indexes ("Using index" on both sides).
  - `voter_votes()` is an `eq_ref` on `(topic_id, voter_token)`.
  - The question lists use `idx_questions_lecture_status` (const, const) and sort at most 50 rows.
  - One poll runs 6 small queries: instructor, lecture, voters, topics, open questions and answered questions. `current_instructor()` is cached per request, so `require_owner()`'s internal `require_login()` adds no query.
  - **Timing:** `get_live_stats` took 23–48 ms over 15 requests (lecture 1 and a 30-voter probe lecture), well under NFR-1's 300 ms.
- **`get_live_stats` over HTTP:**
  - The shape matches api.md §2.5 key for key: `lecture{lecture_id(int), title, lecture_code, status}`, `active_voters(int)`, `topics[{topic_id, topic_name, total_votes, score(int|null), band, breakdown{understood, confused, lost}}]`, `questions[]` and `answered[]`.
  - The headers include `X-Robots-Tag: noindex`, `Cache-Control: no-store` and `Content-Type: application/json; charset=utf-8`.
  - On a probe lecture with 30 voters (22/7/1 on topic A, 4/10/14 on topic B, none on topic C), it returned **85/good, 32/attention, null/none** and `active_voters: 30`.
- **Check order:**
  - **`get_live_stats`:**
    - A POST while logged out gives 405, because the method is checked before login.
    - Logged out (also with a student cookie) gives 401.
    - A missing `lecture_id`, `abc` or `lecture_id[]` gives 400.
    - `999999` gives 404, and another instructor's lecture gives 403 `FORBIDDEN`.
    - This is method → login → params → exists → owner, as in api.md §1.
  - **`submit_feedback`:**
    - GET gives 405. An empty body or `[1]` gives 400.
    - A bad level with an unknown lecture gives **400**, because the body is checked first.
    - An unknown lecture gives 404 before the join check.
    - Lecture 1 while not joined, or no cookie at all, gives 403 `NOT_JOINED`.
    - On an ended lecture, joined gives **410**, and not joined gives **403**, because the join check comes before the active check.
    - On an ended lecture, joined, with another lecture's topic, gives **410**, because the active check comes before entity ownership.
    - Another lecture's topic on an active lecture gives 404 `NOT_FOUND`.
    - A float `39.0`, an array level or `"LOST"` gives 400. IDs sent as strings (`"39"`) are accepted.
    - This is method → body → exists → joined → active → topic, exactly as api.md §1.
- **Re-vote (TC-07 at code level):** voter 1 changed `understood` → `lost` on topic A. The breakdown went from 22/7/1 to 21/7/2 (score 82), and `total_votes` stayed at 30.
- **`session_write_close()`:**
  - In `submit_feedback`, it runs right after `require_joined()`, which is the last session read, and before the active check, the topic check and the upsert.
  - In `get_live_stats`, it runs after `require_owner()` and before the four data queries. The lock is held for one extra lecture query after `require_login()`, which does not matter. An error exit before that point ends the request, which releases the lock anyway.
- **Server-side restore (D2):** `join.php` for a voter with votes `lost` on A and `understood` on B rendered exactly those two buttons with `aria-pressed="true"` and `.active`, and all the others with `"false"`. A voter with one vote rendered one pressed button. The HTML has **no 64-hex value** (SEC-7). The token is passed to `voter_votes()` and never echoed.
- **`live.js`:**
  - It polls with `setTimeout` only, and there is no `setInterval` anywhere. Start-to-start timing works through `Math.max(0, pollMs - (Date.now() - started))`.
  - The first poll fires at once, and the next is scheduled only after the current one settles. Together with `api.js`'s 10 s abort, a hung request cannot stack polls.
  - The interval comes from `data-poll-ms` (2500, from PHP), and the ID comes from `data-lecture-id`.
  - Polling stops on `status === 'ended'`, on `FORBIDDEN`, `NOT_FOUND` and `INVALID_INPUT`, and on `UNAUTHENTICATED`, where `api.js` redirects.
  - It branches only on `err.code`. There is one toast per outage (the `connectionLost` flag), plus "Reconnected" on recovery.
  - **No business logic:** score, band and `total_votes` come from the API. `BAND_LABELS` is a presentation map, and an unknown band falls back to `none`. The breakdown-strip widths (`100·count/total`) are presentation of API data, as FR-5.3 AC5 intends ("no API change").
  - Rendering uses only `textContent` and `setAttribute`, with no `innerHTML`.
  - `aria-valuenow` is set when there is a score and removed when the score is null (FR-5.3 AC4). The row `aria-label` follows §7.2 ("SQL Injection Prevention, score 32, needs attention").
  - **First render:** `.pc-topic-bar .progress-bar` and `.pc-breakdown .progress` are given `transition: none`, and `html.pc-map-ready` turns on CSS-2 only after a double `requestAnimationFrame` that follows the first render. The rows therefore jump from `pending` to their values without animating (§4.5).
  - The reduced-motion block removes both transitions and swaps the breathing for the static `.10` tint.
- **`student.js`:**
  - **Pending state:** the whole group is disabled, a `spinner-border-sm` (`aria-hidden`) is added to the clicked button, and the `pc-pending` guard blocks double clicks. Clicking the button that is already pressed is a no-op.
  - **No optimistic UI** (§9.1): the pressed state changes only on success, from the server's `understanding_level`. On error, the previous level is restored (FR-3.2 AC3).
  - The "✓ " prefix is a CSS-toggled, `aria-hidden` span, so the accessible name stays the label (§7.1). See CODE-4-1 and CODE-4-2 for the gaps.
- **Conventions:**
  - `php -l` (PHP 8.2.12) is clean on both API files, every file in `includes/`, `join.php` and `instructor/live.php`. `node --check` is clean on `live.js` and `student.js`.
  - There are no tabs or trailing spaces, and pure-PHP files have no closing `?>`.
  - Naming follows the conventions: snake_case PHP functions, `$camelCase` locals, `UPPER_SNAKE` constants (`VOTE_LEVELS`, `LIVE_POLL_MS`), camelCase JS and `pc-` CSS classes.
  - Both scripts are `'use strict'` IIFEs with no new globals. The only ES features used are ES2017 or earlier (`async`/`await`, `padStart`, `classList.toggle(name, force)`, `closest`), with no `?.` or `??`.
  - No paths, IDs or thresholds are hard-coded in JS. The API base, lecture ID and poll interval all come from `data-*`.
  - The new CSS selectors on Bootstrap classes are all compound with a `pc-` class (`.btn-group.pc-vote-group > .btn.btn-lg`, `.pc-topic-bar .progress-bar`). I checked their specificity against Bootstrap 5.3: (0,4,0) ties `.btn-group>:not(.btn-check:first-child)+.btn`, and the later file wins. They are scoped, not ad hoc overrides of bare classes.
  - The `rgba(194, 49, 43, …)` tints are the literal values in design.md §4.5.
- **Theme layer vs design.md §5:** I extracted both blocks, from `/* ===== Theme layer` to `/* ===== End theme layer ===== */`, and compared them with `cmp`. They are **byte-identical** (100 lines). This commit did not touch either block.
- **Other doc consistency:** the architecture.md §4 tree lists every new function (`require_joined`, `require_active_lecture`, `positive_int`, `VOTE_LEVELS`, `find_lecture`, `topic_stats`, `active_voters`, `voter_votes`, `lecture_questions`). The design.md §8 "Live: map" row matches the `pending` and first-render behaviour. Every error code used is in api.md §1.1.

## Notes for the Lead (not findings)

- **Test data:** I created one probe lecture as the demo instructor (id 39, "CR4 probe lecture", code SWQJDE, 3 topics), with 30 student cookie jars and 59 votes. I set it to `ended` and back to test 410, then **deleted** it; the topics and feedback went with it by cascade, and 0 rows remain. Lecture 1 and the demo user were not modified by me. During the review, lecture 1's 3 earlier feedback rows and lectures 37 and 38 (`sec4-*`) disappeared, and lecture 40 ("QA4 scoring lecture", 59 votes) appeared. These come from the parallel Security and QA reviews, not from this one.
- **Not run in a browser:** the focus behaviour (CODE-4-2), the double-announcement (CODE-4-1), the breathing animation and the first-render no-animation were checked by reading the code. The UI Reviewer covers keyboard use, the projector view and reduced motion. One thing to look at: a row whose first band is `attention` starts breathing on page load. That is the band's ongoing state rather than a load animation, but it is a judgement call against §4.5's rule that nothing animates on page load.
