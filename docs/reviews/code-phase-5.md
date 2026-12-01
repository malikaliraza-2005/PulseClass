# Code review: Phase 5 (P5c-3, code part)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change reviewed** | `git diff f88321f e2450a2 -- pulseclass` (branch `phase-5/questions`, sub-slices 5a, 5b and 5c, head `e2450a2`) |
| **Scope** | `pulseclass/api/{submit_question,get_questions,upvote_question,moderate_question}.php`, `pulseclass/includes/lectures.php` (`QUESTION_MAX_CHARS`, `voter_upvoted_ids()`, `lecture_questions()`), `pulseclass/includes/functions.php` (`is_readable_text()`), `pulseclass/join.php`, `pulseclass/instructor/live.php`, `pulseclass/assets/js/{student,live}.js`, the Phase 5 parts of `pulseclass/assets/css/style.css`. `instructor/create.php` was in the brief but has no change in this range: its projector hint ("Short names (under 40 characters) fit best on a projector.") is from Phase 4. |
| **Method** | Read the full diff and the current files against CLAUDE.md, architecture.md, api.md §1, §2.2–§2.6 and §4, database.md §6.5–§6.9, requirements.md Module 4, FR-2.3, FR-6.1/6.2 and Module 7, design.md §6.2, §6.3, §7.6, §7.7, §8, §9, §10, and the Phase 5 decisions D1–D7 and review tables. Traced the JS state machines by hand. Ran `php -l` (PHP 8.2.12) and `node --check`, and API requests with `curl` on a probe lecture (see the notes at the end). |
| **Result** | 0 Critical, 0 High, 0 Medium, 4 Low, 7 Info |

## Summary by severity

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 4 | CODE-5-1, CODE-5-2, CODE-5-3, CODE-5-4 |
| Info | 7 | CODE-5-5 to CODE-5-11 |

## Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| CODE-5-1 | Low | **Student page: a poll that is in flight when the ended state is entered from a 410 throws, shows a false "Couldn't reach the server" toast, and can re-add live upvote buttons to the static list.** | `student.js` 451–491: `poll()` does not check `ended` after its `await`, so `renderQuestions()` still runs. `showEnded()` (60–72) has already replaced every `button.pc-upvote` with a `span.pc-count-badge`. `fillItem()` (321–322) then runs `li.querySelector('.pc-upvote')`, gets `null`, and `button.classList` throws a `TypeError`. The `catch` (472–481) has no `err.code`, so it takes the network branch and shows `TOAST_NETWORK` once the session has ended. Any question new to that response gets `makeItem()` with a live upvote button, inserted before the throw. The trigger is a vote, post or upvote that gets 410 while a 5 s poll is in flight. That is timing-dependent and rare, but the outcome is deterministic. Found by code reading; not reproduced in a browser. | After the `await` in `poll()`, return early if `ended` (or `stopped`) became true while waiting. Alternatively, have `fillItem()` skip the button when it is missing and have `renderQuestions()` return at once when `ended`. Optionally guard the `catch` so only errors with an API `code` reach the toast branches, and log anything else with `console.error`. | Frontend |
| CODE-5-2 | Low | **A poll that started before a local write can briefly undo it (student upvote; live "Answered (n)").** | (a) `student.js` 317–325 and 346–379: `fillItem()` skips the button only while it is `pc-pending`. If a poll was read on the server before the upvote committed and resolves after it, `setUpvoteButton(n-1, false)` runs. The button goes back to "Upvote. n-1 votes" and is enabled again until the next poll, up to 5 s later. A second press is harmless (`counted: false`). (b) `live.js` 359–383 and 326–357: `addAnswered()` resets `answeredKey`, so the next poll always rebuilds the list. A stale poll rebuilds it without the just-answered item, and "Answered (n)" drops by one for 2.5 s. The open list is protected by `moderated`, but the answered list is not. (c) On the FR-6.2 AC4 path (the question was already answered in another tab and is still shown because the list was frozen), `addAnswered()` adds a second copy beside the one the poll already rendered, until the next poll. All three found by code reading; timing-dependent. | Give each poll a sequence number (or a start time), and record the time of the last local write per question. Ignore an item's upvote state (student) or skip the answered rebuild (live) when the poll started before that write. For (c), call `addAnswered()` only if `aList` does not already hold that `question_id` (put `data-question-id` on answered items). | Frontend |
| CODE-5-3 | Low | **Docs drift.** | (1) architecture.md §4 tree, lines 66–75, and the §5 "Lecture data" and "Domain helpers" rows (line 122): `voter_upvoted_ids()` and `QUESTION_MAX_CHARS` (lectures.php) and `is_readable_text()` (functions.php) are missing. Phase 4 fixed the same kind of drift (CODE-4-7). (2) design.md §6.2 "Ended state" lists the vote, question and upvote controls as removed. `showEnded()` also removes the Topics / Questions tab bar (`student.js` 51), and style.css says "Once the lecture ends the tabs go". The behaviour is sensible, but it is not documented. (3) Phase 5 D3 justifies the missing active check with "the live page redirects to the summary once a lecture ends, so there is no button for it". That is true on page load (`live.php`), but not when a lecture ends while the page is open. In that case `live.js` `showEnded()` stops polling, and the Mark answered / Hide buttons stay and still work. The behaviour is allowed by D3; only the stated reason is inaccurate until Phase 6. (4) The `lecture_questions()` docblock (lectures.php 164) says "for the instructor", but `get_questions.php` now uses it for students too. | (1) Add the three names to the architecture.md tree and §5 rows. (2) Add "and the Topics / Questions tabs" to design.md §6.2 Ended state. (3) Reword D3, or note in phase-6 that End lecture's redirect closes the gap. (4) Change the docblock to "Questions of one status (student feed and instructor queue)". | Backend (1, 4); Lead (2, 3) |
| CODE-5-4 | Low | **Duplicated rendering code.** | (a) `live.js` 336–348 (`renderAnswered`) and 364–374 (`addAnswered`) build the same answered `<li>` (votes span, `dir="auto"` text, classes) line for line. (b) `setUpvoteCount()` is identical in `live.js` 207–223 and `student.js` 273–289. | (a) Extract `makeAnsweredItem(upvotes, text)` in `live.js` and call it from both. (b) Accept: page scripts can't share code without a new global, and `api.js` must stay free of page logic. Keep the two copies in step, and add a comment that points to the other copy. | Frontend |
| CODE-5-5 | Info | **A literal `\n *` in a docblock.** | `includes/functions.php` 206: "…Hangul filler or the blank\n * Braille pattern U+2800…". `cat -A` shows the backslash-n characters on one line, which looks like a botched edit from the SEC-5-5 fix. | Split the line into two real comment lines. | Backend |
| CODE-5-6 | Info | **A dead branch in the live focus handling.** | `live.js` 269–312: `frozen` is `pointerInList \|\| focusInList`, so whenever `focusInList` is true, nothing is removed or moved. The branch `if (focusInList && !active.isConnected)` at 310 can never run. Focus after a moderation is handled in `removeQuestion()`, which is correct. | Remove it, or replace it with a comment that freezing is what keeps focus (§9.2/§9.3). | Frontend |
| CODE-5-7 | Info (judgement) | **While the live list is frozen, "Questions (n)" counts the server's list, not the items shown.** | `live.js` 320–322 sets `qCount` from `questions.length` (after the `moderated` filter), but a frozen list holds back new and removed items. The heading can read "(5)" over four items until the pointer leaves. `qEmpty` uses the DOM count (318), so the two can disagree. | Either is defensible. If the heading should describe what is shown, use `qList.children.length` while frozen. | Frontend / UI Reviewer |
| CODE-5-8 | Info | **`pollNow()` is not guarded against a missing `data-poll-ms`.** | `student.js` 502 starts polling only when `pollMs` is a number, but `postQuestion()` calls `pollNow()` without that guard (222). With `pollMs` `NaN`, `scheduleNext()` calls `setTimeout(poll, NaN)`, which runs at 0 ms, so polling becomes a tight loop. This cannot happen with the current `join.php`, which always renders `data-poll-ms`. | Return from `pollNow()` (or `scheduleNext()`) when `isNaN(pollMs)`. | Frontend |
| CODE-5-9 | Info (judgement) | **Rule values repeated in JS.** | `student.js` 29–32: "30 seconds", "1 to 200 characters" and `COUNTER_WARN_AT = 180`. The strings are fixed wording (FR-4.2, design.md §10), and the limit itself is read from `maxlength`. But the 180 threshold is hard-coded, which architecture.md §5 asks JS not to do for thresholds. The Phase 4 review recorded "no thresholds hard-coded in JS". | Render `data-warn-at` (or compute `maxChars - 20`) from PHP. Leave the fixed strings as they are. | Frontend / Backend |
| CODE-5-10 | Info (judgement) | **`voter_upvoted_ids()` scans every upvote in the database.** | EXPLAIN on MariaDB 10.4: `question_upvotes u` is `type=index` (a full scan of the PK), then `questions q` is `eq_ref`. The student poll runs it every 5 s per student, and the cost grows with all lectures' upvotes, not this lecture's. This is negligible at OEL scale. | No change needed now. If it shows up in NFR-1 timing, drive the query from `questions` (`STRAIGHT_JOIN`, or a `WHERE u.question_id IN (SELECT id FROM questions WHERE lecture_id = ?)`). Either way, update database.md §6.7a. | Backend |
| CODE-5-11 | Info (judgement) | **A constant is concatenated into the throttle SQL.** | `submit_question.php` 49–51: `'… INTERVAL ' . QUESTION_THROTTLE_SECONDS . ' SECOND'`. It is a compile-time int, not input, so this is not an injection risk. The result is the same as database.md §6.5. It does read against CLAUDE.md's "Never interpolate into SQL". | Bind it (`INTERVAL ? SECOND`), or keep the literal `30` from §6.5 with the constant used only for the message. | Backend |

## Checked and found fine

- **Check order against api.md §1:**
  - `submit_question` runs method → body (id, length, `is_readable_text`) → exists → joined → active → throttle. Run: an empty text while not joined gives 400 before 403; a valid text while not joined gives 403 `NOT_JOINED`; GET gives 405.
  - `upvote_question` runs method → body → exists → joined → active → open-in-lecture → write. Run: an unknown question gives 404.
  - `get_questions` runs method → param → exists → joined, with no active check (FR-4.3 AC3).
  - `moderate_question` runs method → login → CSRF → body → exists → owner. Run: a bad token with a bad body gives 403 `CSRF_INVALID` first; a valid token with `action: "zzz"` gives 400; an unknown id gives 404.
  - Every code used is in api.md §1.1, and every API file calls `session_write_close()` right after its last session read.
- **Upvote transaction:**
  - `INSERT IGNORE` and the increment conditional on `status = 'open'` match database.md §6.6.
  - It commits on success, rolls back when the increment hits 0 rows (SEC-5-6), and rolls back and rethrows on any exception. An already-counted repeat commits an empty transaction.
  - Run: the first upvote gave `upvotes 1, counted true`, the repeat gave `upvotes 1, counted false`, and `get_questions` then showed `upvoted: true` for that voter only.
- **Moderation:**
  - The conditional update matches §6.9, and the current status is read back.
  - Run: answer gave `answered`; a later hide gave `answered` (FR-6.2 AC4); a string id `"338"` was accepted, as with the other IDs. `get_live_stats` then listed the question under `answered`, not `questions`.
- **Validation and storage:**
  - TC-09 via the API: 199 Urdu letters plus an emoji (200 characters) was accepted; 201 characters gave 400; spaces plus U+3000 gave 400. The 429 throttle fired on the second post.
  - The text `First <img src=x onerror=alert(1)> q` was stored and returned raw and trimmed (TC-10 at API level).
  - `join.php` contains no 64-hex value (SEC-7).
- **Canonical queries:** `lecture_questions()` (now a `match`, CODE-4-5 fixed) matches §6.7 and §6.8, and `voter_upvoted_ids()` matches §6.7a. All queries with input are prepared.
- **Student JS:**
  - **Poll chain:** it uses `setTimeout` with start-to-start spacing. `inFlight` and `pollQueued` mean `pollNow()` never starts a second chain: it clears a pending timer and polls, and if a poll is already running it queues one follow-up, which then reschedules normally. It stops on `NOT_JOINED` (toast with Rejoin), `NOT_FOUND` and `INVALID_INPUT`, and keeps polling with one toast per outage otherwise (D6).
  - **Keyed reconciliation:** `items` is keyed by `question_id`, only out-of-place nodes move, and unchanged buttons are not touched (`data-state`). Focus is restored with `preventScroll` after a move, or goes to the heading if the focused item left (§9.2).
  - **Upvotes and posting:** `aria-disabled` is used instead of `disabled` (UI-4-3), and the 410, 404 and 403 branches match design.md §10. The post flow keeps the text on 429, shows the inline error on 400, and calls `pollNow()` after success (FR-4.1 AC4).
  - **Ended state:** focus moves to the note only if it was inside something removed.
- **Live JS:**
  - The §9.3 freeze covers the pointer and focus. `moderated` keeps a stale poll from bringing a moderated item back, and it is cleared once the server stops listing the item.
  - Moderation uses `aria-describedby` on the question text, the item fades while pending, focus moves to the heading after removal, and the toasts match §10. `CSRF_INVALID`, `NETWORK` and `UNAUTHENTICATED` are handled.
  - "Answered (n)" is rebuilt only when its key changes.
- **Conventions:**
  - `php -l` is clean on all 8 PHP files, and `node --check` is clean on both scripts.
  - There is no `innerHTML`, `setInterval`, `localStorage`, `?.` or `??` in either script. There are no tabs or trailing spaces, and the API files end with a single newline and no `?>`.
  - Constants are `UPPER_SNAKE` and live in their owning file (`QUESTION_POLL_MS` in join.php mirrors `LIVE_POLL_MS` in live.php). CSS classes are `pc-`; `.pc-upvote.disabled` only sets Bootstrap's `--bs-btn-disabled-*` variables, and `.pc-tabs` sets `--bs-nav-link-padding-y`.
- **TC-06/TC-07:** `submit_feedback.php`, `get_live_stats.php` and the voting code in `student.js` have no logic changes in this range; the vote code was only re-indented around the new sections.

## Notes for the Lead (not findings)

- **Test data:** I created lecture 103 (`C5AAAA`, "CR5 probe lecture", demo instructor, 3 topics), 6 student cookie jars, 3 questions and 1 upvote, and moderated one question. I then **deleted** the lecture, and the cascade left 0 rows in `lectures` (`C5%`), `topics`, `questions` and `question_upvotes`. Lecture 1 and the demo user were not modified. The cookie jars were removed from the scratchpad.
- **Not run in a browser:** CODE-5-1, CODE-5-2 and CODE-5-7 come from tracing the code. They depend on request timing, so a manual repro needs DevTools network throttling, or a breakpoint in `poll()` after the `await`.
