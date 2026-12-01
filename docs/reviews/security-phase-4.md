# Security review: Phase 4 (Voting and the live Confusion Map)

| | |
| --- | --- |
| **Reviewer** | Security Reviewer (task P4-8) |
| **Date** | 2026-12-01 |
| **Change reviewed** | Commit `2d74e3b` on `phase-4/core-loop`: `api/submit_feedback.php`, `api/get_live_stats.php`, `includes/auth.php` (`require_joined`, `require_active_lecture`), `includes/lectures.php` (`find_lecture`, `topic_stats`, `active_voters`, `voter_votes`, `lecture_questions`), `includes/functions.php` (`positive_int`, `compute_score`, `band_for`), `join.php`, `instructor/live.php`, `assets/js/{student,live}.js`. Tested live at `http://localhost/pulseclass/` (Apache 2.4.58, PHP 8.2.12, MariaDB on XAMPP). |
| **Scope** | api.md §1 (check order, error codes), §2.1, §2.5; requirements Module 3 and Module 5; architecture §7–8 (SEC-1 to SEC-10); ADR-0002; phase decisions D1 to D5 (accepted, not raised). Risk R1 (one person, several voters) is accepted and is reported only as evidence. |
| **Method** | Code reading, and about 230 live `curl` requests with separate cookie jars for two students, two test instructors and the demo instructor. Test instructors `sec4-a@example.test` (id 33) and `sec4-b@example.test` (id 34) were inserted by SQL with lectures 37 (`S4AAAA`, active, topics 86 to 88 including two XSS names) and 38 (`S4EEEE`, ended). Lecture 37 was set to `ended` by SQL for the 410 tests and set back to `active` straight after. **Clean-up:** all 17 feedback rows written with this review's voter tokens were deleted by token; both instructors were deleted (lectures, topics and feedback cascaded, 0 orphans); the 20 session files created by the cookie jars were deleted by name. Lecture 1 was never ended and is `active` with `ended_at = NULL`; the demo user is untouched. No app code was changed; `git status` is clean. Note: during the run another process (most likely the parallel QA task) also deleted feedback rows on lecture 1, so some lecture-1 rows had gone before the clean-up. |

## Summary

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 1 | SEC-4-1 |
| Info | 2 | SEC-4-2, SEC-4-3 |

The Phase 4 controls are correct and were confirmed live. `submit_feedback.php` runs the checks in exactly the student order from api.md §1, and a topic from another lecture, or one that does not exist, gets 404 `NOT_FOUND` (TC-08). A browser with no token for the lecture gets 403 `NOT_JOINED` (TC-15), and a write to an ended lecture gets 410 `LECTURE_ENDED`. `get_live_stats.php` gives the owner 200, any other instructor 403 `FORBIDDEN` and a logged-out caller (or a student) 401 JSON, never a redirect. Every odd JSON type (strings, floats, booleans, `null`, arrays, objects, 20-digit numbers, `-0`, fullwidth digits, duplicate keys, trailing garbage, 70-level nesting) is rejected with 400 or harmlessly mapped to 404, with no warning. The voter token never appeared in any body or header, including the vote state that `join.php` now renders. Parallel re-votes from one token always leave one row. `live.js` and `student.js` have no HTML sinks at all.

The one Low finding is that the student POST accepts a body sent as `text/plain` or form-encoded, so the only cross-origin barrier is `SameSite=Lax` (SEC-4-1). The two Info items are a small end-of-lecture race (SEC-4-2) and an uncapped JSON body size (SEC-4-3).

## Requirement status

| Requirement | Status | Evidence |
| --- | --- | --- |
| **api.md §1** Student check order | **Pass** | Method → body → lecture exists → joined → active → topic in lecture. Live: GET and PUT give **405** with `Allow: POST` before anything else; a bad level on a missing lecture gives **400** (body before existence); a missing lecture with no session gives **404** (existence before joined); lecture 37 ended with a student who never joined gives **403 `NOT_JOINED`** (joined before active); a joined student on the ended lecture with a topic from lecture 1 gives **410** (active before topic ownership). |
| **api.md §1** Instructor check order (`get_live_stats`) | **Pass** | Method → logged in → params → exists → owner. Logged out with `lecture_id=abc` or no parameter gives **401** (login before params); POST gives **405** even when logged out. |
| **FR-3.4 / TC-08** Forged `lecture_id` or `topic_id` | **Pass** | Joined to lectures 1 and 37: `{lecture 1, topic 86}` (topic of lecture 37), `{lecture 37, topic 1}`, `{lecture 1, topic 89}` (topic of ended lecture 38), `{lecture 1, topic 999999}` all give **404 "That topic is not part of this lecture."**; `{lecture 99999}` gives **404 "That lecture does not exist."** No row was written for any of them. The check is `SELECT 1 FROM topics WHERE id = ? AND lecture_id = ?`, so the upsert can only touch a topic of the lecture whose token is used. |
| **FR-2.2 AC5 / TC-15** `NOT_JOINED` | **Pass** | No cookie; a student joined only to lecture 1 voting in lecture 37; a student voting in lecture 38 (which `join.php` refuses because it has ended, so no token can exist); and a logged-in instructor who never joined: all **403 `NOT_JOINED`**. A `voter_token` field in the body is ignored: the token comes only from `$_SESSION` through `voter_token()`, which also checks the 64-hex pattern. |
| **SEC-8 / FR-3.4 AC2** Writes to an ended lecture | **Pass** (see SEC-4-2) | With lecture 37 ended by SQL: a vote by the joined student gives **410 `LECTURE_ENDED`**, the stored level stayed `lost`, and `join.php?code=S4AAAA` redirects to `index.php?error=ended`. `student.js` removes every vote group and shows the ended note on a 410. |
| **SEC-2 / TC-13** IDOR on `get_live_stats` | **Pass** | Owner: 200. Instructor B on lecture 37, and on demo lecture 1: **403 `FORBIDDEN`**. Demo instructor on lecture 37: 403. Student session and no cookie: **401 `UNAUTHENTICATED`**, `application/json`, no `Location` header. `lecture_id=37&lecture_id=1` uses the last value (1) and gives 403. The owner can still read an ended lecture (38), which is needed for the summary. |
| **SEC-7 / ADR-0002** Voter token secrecy | **Pass** | The tokens from student 1's session file (`voter_tokens\|a:2:{i:1;…;i:37;…}`) and every `voter_token` in `feedback` were searched for in 32 KB of captured responses, headers included: `join.php` for lectures 1 and 37 (with pressed buttons), `index.php`, `student.js`, success, 404 and 400 responses of `submit_feedback`, `get_live_stats` for lectures 37 and 1, and `live.php`: **0 hits**. The only 64-hex value in any response was the instructor's own CSRF token in `live.php`. The success body is only `{topic_id, understanding_level}`. `voter_votes()` returns `topic_id => level` and `join.php` outputs only `aria-pressed`, `active` and `data-level`. A second student's `join.php` shows only that student's own pressed button. |
| **NFR-9** Session lock released | **Pass** (code reading) | `submit_feedback.php` calls `session_write_close()` immediately after `require_joined()`, before the active check, the topic query and the upsert; `$_SESSION` is not touched afterwards. `get_live_stats.php` calls it straight after `require_owner()`, before the four aggregate queries. Every earlier exit is a `json_error()` + `exit`, which releases the lock as well. 30 parallel votes from one session all returned 200. |
| **SEC-9** One vote per token per topic | **Pass** | 30 parallel requests from one token for topic 87 with mixed levels: all 200, **1 row** (`UNIQUE (topic_id, voter_token)` plus `ON DUPLICATE KEY UPDATE`). The level is bound twice as a parameter, never interpolated. |
| **SEC-6** XSS on the Confusion Map | **Pass** | See the XSS table. |
| **SEC-1** SQL | **Pass** | Every new query (`find_lecture`, `topic_stats`, `active_voters`, `voter_votes`, `lecture_questions`, the topic check and the upsert) uses `?` placeholders; `lecture_questions()` picks between two literal SQL strings and never interpolates `$status`. Native prepares (`EMULATE_PREPARES=false`). IDs above `INT` range (`4294967297`, `9223372036854775807`) give 404, not a wrap-around match on id 1. |
| **SEC-3** CSRF on the student POST | **Partial** (SEC-4-1) | There is no CSRF token for students by design (no login, no extra session key). The cookie is `SameSite=Lax`, so a cross-site POST arrives without it and gets `NOT_JOINED`. But the endpoint does not require `Content-Type: application/json`, so a same-site page on another origin can post without a CORS preflight. |
| **R1** Vote stuffing (accepted risk) | **As documented** | 15 scripted cookie-less `join.php` + vote loops added 15 voters: `get_live_stats` showed `"active_voters":17` and topic 88 at 15 × Lost, score 0, `attention`. "Voters: N" makes this visible against the headcount, as ADR-0002 and FR-5.4 intend. Each join also creates a session file; there is no cap (D5 of Phase 3 accepted no rate limit on joins). |
| **SEC-10** No notices, no secrets in logs | **Pass** | 0 matches for `Warning:`, `Notice:`, `Deprecated:`, `Fatal`, `on line` or `Stack trace` in any response. Apache's `error.log` gained no PHP lines from this review and contains no 64-hex value. `php -l` is clean on both API files. Nothing in the new code calls `error_log()` with request data. |

## Findings

### SEC-4-1: The student POST accepts non-JSON content types, so SameSite=Lax is the only cross-origin barrier
**Severity:** Low · **Owner:** Backend Developer (`includes/functions.php` `read_json_body()`)

api.md §1 says POST requests send `Content-Type: application/json`, but the server never checks it. `read_json_body()` decodes `php://input` whatever the type:

```
Content-Type: text/plain                         → 200 {"topic_id":3,"understanding_level":"lost"}
Content-Type: application/x-www-form-urlencoded  → 200
(no Content-Type)                                → 200
Content-Type: multipart/form-data; boundary=x    → 400 (PHP parses the body itself)
```

`text/plain` and form-encoded POSTs are CORS "simple requests": a page on another origin can send one with a plain `<form enctype="text/plain">` and no preflight. A form field named `{"lecture_id":1,"topic_id":3,"understanding_level":"understood","p":"` with the value `x"}` produces a valid JSON body (confirmed: 200). By contrast, a cross-origin `fetch` with `application/json` needs a preflight, and the preflight gets `405` with no CORS headers, so the browser blocks it.

Today the only thing stopping a forged vote is `SameSite=Lax`. It works against another **site**, but "same-site" ignores the port and, for an IP address, is the exact host. So any page served from the instructor's laptop on another port (for example a second dev server on `:8080`, or another XAMPP app on a different virtual host on the same IP) is same-site, receives the student's `PULSECLASS` cookie on a form POST, and can change that student's votes. The impact is limited to the integrity of one student's own votes, and an attacker who controls a page on the instructor's host has easier routes, so this is Low. It matters more in Phase 5, where the same endpoints will post questions and upvotes in the student's name.

**Suggested fix:** in `read_json_body()` (so every JSON endpoint inherits it), reject the request unless `$_SERVER['CONTENT_TYPE']` starts with `application/json` (case-insensitive, parameters allowed), with 400 `INVALID_INPUT`, which is already in the api.md §1.1 list. `api.js` already sends that header, so no client change is needed. Add a line to TC-08 or the API conventions test: "a `text/plain` body gets 400".

### SEC-4-2: A vote can land just after the lecture ends
**Severity:** Info · **Owner:** Backend Developer (Phase 6, `instructor/end.php` and `api/submit_feedback.php`)

`submit_feedback.php` reads the lecture row (`find_lecture`), checks `status = 'active'`, then runs the topic check and the upsert, with no lock and no transaction. If End lecture commits between the read and the upsert, the vote is still written after `ended_at`. The window is a few milliseconds and `end.php` does not exist yet, so nothing can trigger it today. It is raised now so Phase 6 handles it, because the summary is meant to be final.

**Suggested fix (Phase 6, pick one):** make the write conditional in one statement, for example `INSERT INTO feedback (…) SELECT ?, ?, ? FROM lectures WHERE id = ? AND status = 'active' ON DUPLICATE KEY UPDATE …` and return 410 when no row is affected; or accept the race and record it in `docs/open-questions.md`. The same applies to `submit_question` and `upvote_question` in Phase 5.

### SEC-4-3: The JSON body size is not capped
**Severity:** Info · **Owner:** Backend Developer (`includes/functions.php` `read_json_body()`)

`post_max_size` is 40 MB and `read_json_body()` reads all of `php://input` and decodes it twice. A 9 MB body with a padding field was accepted (200) and fully decoded. Any student on the LAN can make the server do this repeatedly without logging in (they only need a token, and a missing token is checked after decoding). On a classroom laptop it is a cheap way to slow the poll for everyone. The largest legitimate body in the API is a 200-character question.

**Suggested fix:** in `read_json_body()`, return 400 `INVALID_INPUT` when `CONTENT_LENGTH` (or `strlen($raw)`) exceeds a small constant such as 8 KB, before `json_decode`.

## Test evidence

### Type confusion in `submit_feedback.php` (joined to lecture 1)

| Field | Value sent | Result |
| --- | --- | --- |
| `lecture_id` | `"1"` | 200 (a digit string is allowed by `positive_int`) |
| `lecture_id` | `"01"`, `" 1"`, `"1 "`, `"1.0"`, `1.0`, `1e0`, `1.5`, `true`, `false`, `null`, `[1]`, `{"a":1}`, `-1`, `0`, `"0x1"`, `"+1"`, `"1abc"`, `""`, fullwidth `"１"` (raw UTF-8 and `１`) | **400** `INVALID_INPUT` |
| `lecture_id` | `9999999999`, `"9999999999"`, `4294967297`, `"4294967297"`, `9223372036854775807` | **404** (out of `INT` range, no match) |
| `lecture_id` | `99999999999999999999`, `"99999999999999999999"`, `9223372036854775808` | **400** (decoded as a float, or more than 10 digits) |
| `topic_id` | `"1"` | 200 |
| `topic_id` | `1.0`, `true`, `[1]`, `-0` | **400** |
| `topic_id` | `4294967297`, `"4294967297"`, `9223372036854775807` | **404** |
| `understanding_level` | `"LOST"`, `"lost "`, `" lost"`, `"lost\u0000"`, `["lost"]`, `{"x":"lost"}`, `1`, `true`, `null`, `"__proto__"`, `"toString"`, `"understood\n"`, `""` | **400** (`is_string` + `array_key_exists` on `VOTE_LEVELS`) |
| Body | whitespace, `null`, `[]`, `[{…}]`, `"x"`, `1`, `{`, trailing text after the object, 70 levels of nesting | **400** |
| Body | extra `"voter_token":"aaaa"` | 200, ignored; the session token was used |
| Body | duplicate key `"lecture_id":2,"lecture_id":1` | 200 for lecture 1 (last key wins, as in PHP) |

### `get_live_stats.php` parameters (owner of lecture 37)

| Query | Result |
| --- | --- |
| `lecture_id=37`, `+37`, `%2037` | 200 (`FILTER_VALIDATE_INT` trims and allows `+`; harmless) |
| `0`, `-1`, `abc`, `37abc`, `037`, `0x25`, `37.0`, `lecture_id[]=37`, 20 digits, missing | **400** `INVALID_INPUT` |
| `99999`, `9223372036854775807` | **404** `NOT_FOUND` |
| `38` (own ended lecture) | 200 with `"status":"ended"`; `live.js` stops polling and shows the ended note |

### XSS

| Input | Where it was output | Result |
| --- | --- | --- |
| Topic `<img src=x onerror=alert(1)>` | `live.php` `.pc-topic-name`; `join.php` `.pc-student-topic` (also the target of `aria-labelledby`) | `&lt;img src=x onerror=alert(1)&gt;` |
| Topic `"><script>alert(2)</script>` | Same | `&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;` |
| Both topics | `get_live_stats` JSON `topic_name` | Raw, as designed (ADR-0006), served as `application/json` with `nosniff`, so it cannot render as HTML. |
| `live.js` | Code reading | Never reads `topic_name` from the JSON. It takes the name from the server-escaped heading with `textContent` and writes only through `textContent`, `setAttribute` (`aria-label`, `aria-valuetext`, `data-band`), `style.width` (from integers) and `classList`. `band` is checked against `BAND_LABELS` with `hasOwnProperty` before use. The row selector uses `topic.topic_id`, an integer cast in PHP. |
| `student.js` | Code reading | Only `createElement`, `classList`, `setAttribute`, `remove()`. `grep` for `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval(` and `new Function` in `assets/js/`: **0 hits**. |

### Cross-origin and headers

| Check | Result |
| --- | --- |
| Session cookie | `PULSECLASS=…; path=/pulseclass/; HttpOnly; SameSite=Lax` |
| `submit_feedback` response headers | `Content-Type: application/json; charset=utf-8`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `X-Robots-Tag: noindex`, `Cache-Control: no-store`. No `Access-Control-*` header. |
| `OPTIONS` preflight with `Origin: http://evil.test` | 405, `Allow: POST`, no CORS headers, so a cross-origin JSON `fetch` is blocked |
| `text/plain` and form-encoded JSON bodies | Accepted (SEC-4-1) |

### Notes (not findings)

- **Lecture-ID oracle.** Because "lecture exists" comes before "joined" in the api.md order, an unjoined client can tell an existing lecture ID (403 `NOT_JOINED`) from a missing one (404). IDs are sequential and grant nothing without the PIN, so this is by design, like the instructor-side 403/404 split noted in Phase 3.
- **`positive_int()`** has a dead clause, `(int) $value <= PHP_INT_MAX` (always true; the 10-digit regex is what bounds it). It also differs from `lecture_id_param()`, which accepts `+37` and ` 37`. Both are harmless; note for the Code Reviewer.
- **Error message on `submit_feedback` 404s** distinguishes "lecture does not exist" from "topic is not part of this lecture". It reveals nothing a joined student cannot already see on the page.
- **Poll exposure.** `get_live_stats` returns `lecture_code` and question text only to the owner; hidden questions are excluded in SQL (`status = 'open'` / `'answered'`), ready for Phase 5.
- The Phase 1 deferred items still apply: the `Server` header shows versions (SEC-1-2, Apache part).
