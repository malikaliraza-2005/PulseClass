# Security review: Phase 6 (End lecture and summary)

| | |
| --- | --- |
| **Reviewer** | Security Reviewer (Phase 6 security review) |
| **Date** | 2026-12-01 |
| **Change reviewed** | Commit `5d8840b` on `phase-6/end-and-summary` (diff `6a5d84c..5d8840b -- pulseclass`). New files: `instructor/end.php`, `instructor/summary.php`, `includes/end_modal.php`, `assets/js/dashboard.js`, `assets/js/summary.js`. Changed: `instructor/dashboard.php`, `instructor/live.php`, `assets/js/live.js`, `includes/functions.php` (`overall_score`, `reteach_topics`), `includes/lectures.php` (`question_status_counts`), `assets/css/style.css`. Tested live at `http://localhost/pulseclass/` (Apache 2.4.58, PHP 8.2.12, MariaDB on XAMPP). |
| **Scope** | CLAUDE.md hard constraints; api.md §3 (`end.php` and `summary.php` rows); requirements FR-1.7 and FR-6.3; architecture.md §8 (SEC-1 to SEC-10); TC-14; SEC-5-4 (carried from Phase 5: nothing inlined in `<script>`). Phase 6 decisions D1 to D7 are owner-accepted and not raised. D2 accepts the SEC-4-2 end race, and D7 makes a GET to `end.php` redirect to the dashboard. Phase 2 D7 (no CSRF token on login) and Phase 5 D3 (moderation after the end) are accepted and appear only as evidence. |
| **Method** | Code reading. About 110 live `curl` requests using two test instructors logged in through the form (CSRF read from `<meta name="csrf-token">`), two student sessions and no-cookie clients. Two headless Chrome runs (CDP, ports 9364 and 9365): open the dashboard End modal for a lecture with an attribute-breaking title, end a lecture through the modal, open the live-page modal, and load the summary with print media emulated. `alert`/`confirm`/`prompt` were hooked and dialog events captured. Test data was created by SQL: instructors `sec6-a@example.test` (id 47; its name contains `<b>`) and `sec6-b@example.test` (id 48). Lectures: 118 (`S6AAAA`, A) has an XSS title, three topics (two with XSS names) and questions in each status (open with an XSS payload, answered `SEC6-ANSWERED-TEXT`, hidden `SEC6-HIDDEN-SECRET`); 119 (`S6BBBB`, B); 120 (`S6CCCC`, A); 136 (`S6DDDD`, A) has a title that tries to break out of a `data-*` attribute. Lectures 118 and 120 were ended through `end.php` as part of the test. **Clean-up:** 3 `feedback` rows and 1 `questions` row written with this review's 2 voter tokens were deleted by token (0 rows of those tokens were in any other lecture). Both instructors were deleted, and their lectures 118, 119, 120 and 136, topics and seeded questions cascaded. Afterwards there are 0 `S6%` lectures, 0 topics or questions for those ids, 0 orphan questions, upvotes or feedback, and 0 `sec6%` instructors. 4 session files were deleted by name; a few empty ones from cookie-less requests were left, as in earlier reviews. Lecture 1 was never posted to `end.php` (the cross-instructor test used lecture 119); it is `active` with `ended_at = NULL`, and the demo user is untouched. No app code or other doc was changed. |

## Summary

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 0 | |
| Info | 0 | |

No findings. `end.php` changes state only on a POST from the owner that carries a valid CSRF token; every other request is redirected or refused before the `UPDATE`. Every odd `lecture_id` gives a plain 404 page, including arrays, signs, spaces, leading zeros, floats, NUL bytes and `2^32 + id` (no wrap-around). Another instructor gets 403 and a student or logged-out caller is sent to login. The redirect target is built from the integer id in the database, so there is no open redirect. Ending twice changes nothing. Every piece of user text on the summary, dashboard and live modal is escaped by `e()` or set with `textContent`, and no `<script>` block has inline content (SEC-5-4 holds). Hidden question text appears nowhere; only the count is shown. After the end, every student write gets 410 and `join.php` refuses entry (TC-14).

## Findings

None.

## What was checked and passed

| Requirement | Status | Evidence |
| --- | --- | --- |
| **SEC-3** CSRF on `end.php` | **Pass** | Logged in as A, each of these → **403 "Page expired"** with lecture 120 still `active`: no `csrf`, `csrf=deadbeef`, B's token, `csrf[]=<A's token>`, an empty `csrf`, and the token only in the query string. `X-HTTP-Method-Override: GET` plus `_method=GET` with no token → **403**. The CSRF check runs before the owner check and before any `lecture_id` parsing. The token is also accepted in an `X-CSRF-Token` header (shared `csrf_check()`), which a cross-site form cannot set. |
| **D7** GET, HEAD and other methods (accepted, evidence) | **As documented** | `GET end.php?lecture_id=120` logged in or logged out → **302 `dashboard.php`**. `HEAD` → 302. `PUT` with a valid token → 302 `dashboard.php`, because `is_post()` checks the real method. Lecture 120 stayed `active` after all of them. |
| **Cross-site form post** | **Pass** (curl) | A cross-site page has no way to read the token: it is only in same-origin HTML, and the cookie is `HttpOnly; SameSite=Lax`, so a top-level cross-site POST arrives without the session. A POST with no cookie → **302 `login.php`**. Pages send `X-Frame-Options: DENY`, so the End modal cannot be framed for clickjacking. |
| **Login CSRF interplay** (Phase 2 D7, accepted) | **As documented** | A student session (no instructor), even with A's token → **302 `login.php`**. As shown in Phase 5c, the token changes on login and an old token stops working. A forced login could only put the victim in the attacker's account, where End affects only the attacker's own lectures. |
| **SEC-2** IDOR on `end.php` | **Pass** | B posting `lecture_id=120` (A's) with B's valid token → **403 "Not your lecture"**. A posting `lecture_id=119` (B's) with A's token → **403**. Both lectures stayed `active`. |
| **Odd `lecture_id` on `end.php`** | **Pass** | With A's valid token, each of these → **404 "Lecture not found"**, no notice, nothing changed: `lecture_id[]=120`, `-120`, `0`, `120abc`, `99999999999`, ` 120`, `+120`, `0120`, `4294967416` (2^32 + 120), missing, `120.0`, `1e2`. `lecture_id_param()` uses `positive_int()` (digits only). |
| **Redirect target** | **Pass** | `Location: summary.php?lecture_id=118`, built from `$lecture['id']` (an int from the row) after `require_owner()`. No request value reaches `redirect()`. There is no `next` or `return` parameter. |
| **FR-1.7 AC2** Idempotency | **Pass** | First end of 118 → 302 to the summary, `ended_at = 22:51:03`. A second end 2 s later → the same 302, and `ended_at` is unchanged (`WHERE id = ? AND status = 'active'`). |
| **FR-1.7 AC1** The modal | **Pass** (browser) | Both modals are a `method="post"` form to `end.php` with `csrf_field()` and a hidden `lecture_id`. In Chrome, clicking End for lecture 120 on the dashboard and confirming landed on `summary.php?lecture_id=120`, and the row is `ended`. **Keep running** had focus when the modal opened. |
| **SEC-2** IDOR on `summary.php` | **Pass** | B on A's 118 → **403 "Not your lecture"**, and the body contains none of 118's title, topics or questions. B on demo lecture 1 (read only) → **403**. No cookie, or a student session → **302 `login.php`**. `lecture_id=118&lecture_id=119` as A → **403** (the last value wins and is then owner-checked). |
| **Odd `lecture_id` on `summary.php`** | **Pass** | Each of these → **404 "Lecture not found"**, `noindex`, 0 warnings: `lecture_id[]=118`, `-118`, `0`, `118abc`, 20 digits, ` 118`, `0118`, `4294967414`, missing, `%00118`, `118%00`. A POST is answered like a GET (read only, no state change). |
| **SEC-6** XSS on the summary | **Pass** (code + browser) | In the raw HTML of the ended 118 summary, `<img`, `<svg`, `<script>alert` and `onmouseover="alert` occur **0** times. Title, topic names, open-question text, the print footer and `<title>` are all `e()`-escaped (for example `S6 &lt;img src=x onerror=alert(1)&gt; &quot;q&quot; &#039;s&#039; &lt;/script&gt;&lt;script&gt;alert(2)&lt;/script&gt;`). Band words and `data-band` come from fixed PHP maps, and numbers are integers. In Chrome with print media, the footer is shown (`display: block`) as literal text. There were 0 injected elements, 0 dialogs and 0 console errors. |
| **SEC-6** Dashboard `data-lecture-title` and the modal name line | **Pass** (browser) | Lecture 136's title `Dash " data-x="1" onfocus="alert(8)" <img src=x onerror=alert(9)> ' end` is output as `data-lecture-title="Dash &quot; data-x=&quot;1&quot; onfocus=&quot;alert(8)&quot; &lt;img …&gt; &#039; end"`. In Chrome, opening its End modal set the hidden field to `136` and the name line to exactly that title as text, with 0 child elements and 0 elements carrying `data-x`, `onfocus` or `onmouseover`. `dashboard.js` uses `textContent` and `.value` only. On the live page the same title is server-escaped into the modal. The only `img` there is the QR code (`alt="QR code for the join link"`, a `data:image/png` URL). |
| **SEC-5-4** Nothing inlined in `<script>` | **Pass** | The summary loads only `bootstrap.bundle.min.js`, `api.js` and `summary.js` as external `defer` scripts, and 0 `<script>` elements have inline content. `summary.js` only calls `window.print()`. No page in this change calls `json_encode` into HTML. |
| **Hidden questions** | **Pass** | `SEC6-HIDDEN-SECRET` occurs 0 times in the summary HTML and in the Chrome DOM (`hidden: false`). The summary shows only the counts ("Answered 1. Hidden 1."). Answered text is not listed either (0 hits for `SEC6-ANSWERED-TEXT`). `question_status_counts()` returns only counts. |
| **SEC-7** Voter tokens | **Pass** | None of the 144 voter tokens in the session folder appear in 39 KB of captures (two summaries, dashboard, live page, the `end.php` redirect, B's 403 page, a 404 page, and `join.php` after the end). The only 64-hex values were each instructor's own CSRF token in their own pages. |
| **TC-14 / FR-1.7 AC3** After the end | **Pass** | With 118 ended: two `submit_feedback` requests, `submit_question` and `upvote_question` from joined students all → **410 `LECTURE_ENDED`**. `get_questions` → 200 with `"lecture_status":"ended"`. `join.php?code=S6AAAA`, fresh or with an existing token → **302 `index.php?error=ended&code=S6AAAA`**. The feedback count stayed 3 and the question count unchanged. Moderation still works after the end (Phase 5 D3, as documented). |
| **Information leaks on error pages** | **Pass** | The 403 and 404 pages show only the generic heading and message, `noindex,nofollow`, with no SQL, path, stack or `Warning`/`Notice` text, and none of the other instructor's data. Responses carry `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` and `Cache-Control: no-store`; the summary and dashboard have `<meta name="robots" content="noindex,nofollow">`. |
| **SEC-1 / SQL** | **Pass** | The `end.php` `UPDATE` and `question_status_counts()` bind `?`. `summary.php` reuses `topic_stats`, `active_voters` and `lecture_questions`, which are prepared. `overall_score()` and `reteach_topics()` are pure PHP. |
| **Lint and JS sinks** | **Pass** | `php -l` is clean on all seven changed PHP files. `grep` for `innerHTML`, `outerHTML`, `insertAdjacentHTML` and `document.write` in `assets/js/` finds 0 hits. |

## Notes (not findings)

- **Log noise (for the SEO reviewer).** Every summary view of a lecture with a long title writes `seo_head: title exceeds 60 characters (62)` to Apache's `error.log`. The title is `"Summary: " + 40 characters + "…" + " | PulseClass"`, so it can reach 62. During the review the log grew by 12 such lines (some from a LAN client, likely the parallel QA run). The line has only a number, with no user text or token, so it is not a security issue, but it fills the log a little on every view.
- **Bad `lecture_id` on the pages gives 404, not 400.** api.md §3 does not specify which. A 404 page reveals nothing, so this is fine.
- **The CSRF token as a header on `end.php`** works through the shared `csrf_check()`. This is harmless, because a cross-site form cannot set custom headers.

## Not verified

- A real cross-site page in a browser posting to `end.php`. The block was shown by the missing token and the `SameSite=Lax` cookie flag, with `curl` only.
- The SEC-4-2 / D2 end race (accepted). It was not triggered.
- Real printing on paper or to PDF. Print media was only emulated in headless Chrome.
