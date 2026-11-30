# PulseClass PRD: Defender Response (Stage 2 of 3)

**Inputs:** `pulseclass-prd.md` (original), `prd-review/01-critique.md` (C-1..C-52)
**Role:** Defender. Keep the original design where it holds up, accept real errors, and cut fixes that go beyond what a student lab project needs.
**Hard constraint:** HTML5, CSS3, vanilla JavaScript, Bootstrap 5, PHP 8 and MySQL on XAMPP. The project must be buildable by one student or a small team within an OEL timeline and must be demoable in a lab.

---

## 1. Opening statement: what the PRD gets right and must keep

The critique is thorough, and most of its factual findings are correct. However, it reads like a review of a production SaaS product. The original PRD has strengths that the Finalizer must not lose while applying fixes:

1. **A tight, demoable core loop.** The core flow is: instructor creates a lecture, students join by PIN or QR, vote on 3–6 topics, ask and upvote questions, and the instructor watches coloured bars update every few seconds and then ends the lecture to see a summary. This fits a lab project well, and every addition must be judged against it.
2. **The right technical primitives.** The PRD already uses PDO prepared statements, `password_hash`, a `UNIQUE(topic_id, voter_token)` constraint with `ON DUPLICATE KEY UPDATE` for idempotent re-votes, AJAX polling instead of WebSockets, and Bootstrap progress bars for the heatmap. These choices are correct for XAMPP, so keep them.
3. **Polling over WebSockets.** A 3-second `fetch` poll is the only realistic "real-time" mechanism on plain Apache and PHP. The critic does not challenge it, and the Finalizer should not either.
4. **A simple weighted score with three colour bands.** The 100/50/0 weighting and the green/yellow/red thresholds are easy to explain at a viva and easy to test. Fix the zero-vote case and the wrong example; leave the model alone.
5. **Registration-free student access.** Zero friction for students is the product's whole point. No fix may add student accounts, email, or a login step.
6. **A small schema.** Five tables is the right size. Additions must stay minimal: one new table (`question_upvotes`) and a handful of columns, not a redesign.

**Where the critique overreaches.** It proposes per-PHP-session request rate caps, a login-lockout table, Content-Security-Policy headers, p95 load tests with 60 simulated voters, auto-expiry jobs, `last_change` cache tokens, error backoff ladders, personas, Given/When/Then criteria for every requirement, and CSV export. Each is defensible in isolation. Together they would double the build and push the five required technologies under a pile of infrastructure. I accept the problems those proposals point at, but I replace most of the fixes with lighter ones.

**Five-technology check.** None of the accepted fixes removes a technology. Two of them shift weight between technologies, and the Finalizer must compensate:
- Moving the voter token to the server (C-14) removes JavaScript's `crypto` token generation. JavaScript keeps a strong role through `fetch`, polling, DOM rendering with `textContent`, `localStorage` UI state, the character counter and QR rendering.
- Making auth, create and summary pages classic PHP form posts (C-24) strengthens PHP. Those pages must still use Bootstrap form components and validation classes, and they must still load the custom `style.css`.
- **Custom CSS must be a required deliverable** (C-46), not an afterthought behind Bootstrap. Otherwise CSS3 is invisible in grading.

---

## 2. Verdict table

Verdict key: **A** = ACCEPT, **AM** = ACCEPT-MODIFIED, **R** = REJECT, **D** = DEFER.

| ID | Critic severity | Defender verdict | Adjusted severity | One-line rationale |
| --- | --- | --- | --- | --- |
| C-1 | High | A | High | Factual error: 900/28 rounds to 32, not 46. Fix the example and add a three-row worked table. |
| C-2 | High | AM | High | Zero votes must be `null`, shown as a grey "No votes yet" bar and excluded from aggregates. Drop the minimum-sample rule. |
| C-3 | Low | A | Low | One mapping table (UI label, stored enum, weight 100/50/0) removes the duplication. |
| C-4 | Critical | AM | High | Add a `question_upvotes` table with a composite PK. Use INSERT IGNORE and increment only on success. No un-upvote; rename "toggle" to "button". |
| C-5 | Medium | A | Low | `CHAR(6)`, `random_int` over an unambiguous alphabet, a random-looking example, and drop the word "cryptographic". |
| C-6 | Medium | AM | Low | A simple retry loop (up to 5 attempts) on a duplicate is enough. No acceptance-criterion ceremony is needed. |
| C-7 | High | AM | Medium | Replace `is_answered` with `status ENUM('open','answered','hidden')`. Instructor actions are Answer and Hide only. |
| C-8 | High | AM | Medium | Store `questions.voter_token`, but take the token from the PHP session, not from the request payload (see C-14). |
| C-9 | High | AM | High | `join.php?code=` is a PHP page that resolves the PIN on the server and renders topics. No separate JSON join endpoint is needed. |
| C-10 | Medium | AM | Medium | One instructor poll returns topics, open questions and session status. `active_voters` is optional. |
| C-11 | Medium | AM | Low | The student feed shows only open questions. The instructor sees Open and a collapsible "Answered" list. No Reopen action. |
| C-12 | Low | AM | Low | Rewrite the enforcement column to describe the real mechanisms. Drop the "instructor cannot vote" rule. |
| C-13 | Low | A | Low | Rename the table to `lectures` now; nothing has been built yet, so it costs nothing. `$_SESSION` keys are documented. |
| C-14 | Critical | AM | High | Use a server-issued, per-lecture token in the PHP session and document the residual limitation. No rate-limit infrastructure. |
| C-15 | High | AM | Medium | Per-lecture tokens fall out of C-14. Reword "absolute anonymity", note Apache logs, and never return tokens. |
| C-16 | High | AM | Medium | Keep only a cheap question throttle (one COUNT query). Login lockout is deferred; a vote rate cap is rejected. |
| C-17 | High | AM | Medium | Store a CSRF token in the session and send it as a hidden field or header on instructor POSTs, checked with `hash_equals`. |
| C-18 | Critical | A | Critical | IDOR on stats and moderation. A `require_owner()` helper is cheap and mandatory. |
| C-19 | Medium | AM | Medium | Add `session_regenerate_id`, HttpOnly/SameSite cookies, `logout.php`, `PASSWORD_DEFAULT`, generic login errors and an 8-character minimum. Skip the idle timeout and the `secure` flag. |
| C-20 | Critical | AM | Critical | Store raw trimmed text, use `htmlspecialchars` in PHP views, and require `textContent` in JS. Drop the CSP header. |
| C-21 | High | AM | High | Every student write checks `status='active'` and returns 410 `SESSION_ENDED`. The student poll shows an "ended" alert. |
| C-22 | Medium | R | — | Moot: tokens come from PHP `random_bytes` (C-14) and never come from the client, so client format validation is unnecessary. |
| C-23 | Low | A | Low | State "open instructor registration (lab scope)" as an assumption. No registration code. |
| C-24 | Critical | AM | High | Add an endpoint inventory. Auth, create, dashboard and summary are PHP form pages, not JSON. Drop `my_votes`. |
| C-25 | High | A | High | Topic and lecture consistency must be enforced on the server. This is solved by validating the topic against the joined lecture. |
| C-26 | High | AM | Medium | Use one vendored plain-JS file (`qrcode.min.js`). The large PIN plus URL is the fallback. The QR encodes the LAN URL. |
| C-27 | High | AM | High | The student page polls questions and status every 5 seconds with `setTimeout` chaining. Pausing in hidden tabs is a "Could". |
| C-28 | High | AM | Medium | Add a compact states table (about 8 rows). The API always returns JSON, including 401. |
| C-29 | Medium | AM | Low | Mirror vote selections in `localStorage` per lecture and highlight them with `.active`. No `my_votes` endpoint. |
| C-30 | Medium | AM | Medium | `dashboard.php` lists the instructor's lectures. The one-active rule and 4-hour auto-end are deferred. |
| C-31 | Medium | AM | Medium | Compute on demand. Define the average and tie-break. Exclude zero-vote topics. CSV is deferred; trends are out of scope. |
| C-32 | Low | AM | Low | Server-side validation for 3–6 topics of 1–100 characters with no duplicates. Topics are immutable. Order by `id`, so no `sort_order` column. |
| C-33 | Medium | A | Medium | Drop `feedback.session_id` and join through `topics`. This removes the inconsistency at its source. |
| C-34 | Medium | AM | Medium | Add `ended_at`, `questions.voter_token`, `questions.status` and `question_upvotes`. Skip `sort_order` and `feedback.created_at`. |
| C-35 | Medium | A | Low | `VARCHAR(200)`, `mb_strlen`, `maxlength="200"` and a live JS counter. All cheap, and the counter adds visible JS. |
| C-36 | Medium | AM | Low | One composite index on `questions(lecture_id, status)` is enough. Data volumes are tiny, so this is not a requirement. |
| C-37 | Medium | A | Medium | The canonical `LEFT JOIN` aggregate query prevents topics from going missing. Include it verbatim. |
| C-38 | Low | AM | Low | Set one timezone in `config.php` and on the PDO connection. Keep the plain timestamp string. No relative-time field. |
| C-39 | Low | AM | Low | Keep `CASCADE` and add one line stating it. No account deletion feature. |
| C-40 | Medium | AM | Low | Replace the 10 KB rule with a cap of 50 questions. Keep 300 ms as an informal DevTools check. Use `btn-lg` plus `min-height: 48px`. No p95 load test. |
| C-41 | Critical | AM | High | Add a short Deployment section: LAN IP or `HTTP_HOST`, firewall, hotspot, multi-window fallback, relative paths. No HTTPS. |
| C-42 | Medium | AM | Low | State the intervals (3 s / 5 s), a class-size assumption of 100 or fewer, and stop polling when ended. Backoff and `last_change` are deferred. |
| C-43 | Medium | AM | Low | Show the numeric score and a text label on each bar, use real `<button>` elements with `aria-pressed`, and one `aria-live` region. No formal WCAG audit. |
| C-44 | Low | AM | Low | Modern evergreen browsers, ES2017, and Bootstrap vendored locally (a CDN only as an alternative). |
| C-45 | High | AM | Medium | Use a simplified directory layout with a single `config.php` and three includes. |
| C-46 | Medium | AM | High | A technology mapping table is essential for grading. Custom CSS deliverables must be explicit. Projector mode is a "Could". |
| C-47 | Medium | AM | Medium | Use one envelope and a small status set (200/400/401/403/404/405/410/429). Fold 422 into 400. |
| C-48 | High | AM | Medium | Use one manual test table of about 15 cases. Do not write Given/When/Then for every requirement. |
| C-49 | High | AM | Medium | Add a screen inventory plus two numbered text flows. Personas and user stories are rejected as ceremony. |
| C-50 | Medium | AM | Medium | Add short Out of Scope, Assumptions and Constraints lists and a risk table of 4 or 5 rows. |
| C-51 | Medium | AM | Medium | MoSCoW tags on requirements and five milestones are useful. Keep success metrics to three bullet points. |
| C-52 | Low | AM | Low | Retitle to PRD, add a metadata block and a short glossary, and tone down the language. Keep the name "Confusion Map". |

**Verdict counts:** ACCEPT 10 · ACCEPT-MODIFIED 41 · REJECT 1 · DEFER 0 (deferred sub-parts are listed under each item and gathered in §4.10).

---

## 3. Detailed notes (ACCEPT-MODIFIED and REJECT items)

### C-2: Zero-vote score (AM, High)
The critic is right that 100 for zero votes is a false green and distorts the summary. Accept `score: null`, a grey `bg-secondary` bar labelled "No votes yet", and exclusion from the average and the lowest-topic ranking. **Reject the optional minimum-sample rule (at least 3 votes).** It adds a second grey state that is hard to explain in a demo, where a single vote should visibly turn a bar a colour.

### C-4: Upvote integrity (AM, Critical → High)
The problem is real, and the fix is cheap in PHP and MySQL. Add a `question_upvotes(question_id, voter_token, created_at)` table with `PRIMARY KEY(question_id, voter_token)`. `upvote_question.php` runs `INSERT IGNORE`. If `rowCount() === 1`, it runs `UPDATE questions SET upvotes = upvotes + 1`. A transaction is recommended but optional. Keep the `upvotes` counter column because it makes `ORDER BY` trivial. `localStorage` stays as a UI hint that disables the button. **No un-upvote:** rename "toggle" to "button". Severity drops to High because the damage is limited to queue ordering in one classroom.

### C-6: PIN collisions (AM, Low)
With 31^6 (about 887 million) codes, a collision is effectively impossible in a lab, but an unhandled exception is still bad practice. The fix is a `for` loop of up to 5 attempts that catches `PDOException` with SQLSTATE `23000` and regenerates. One sentence in F-1.3 is enough.

### C-7: Soft delete / hide (AM, High → Medium)
The PRD promised moderation and never defined it, so accept the fix. Replace `is_answered` with a single `status ENUM('open','answered','hidden') NOT NULL DEFAULT 'open'`; two flags would allow invalid combinations. Add `POST api/moderate_question.php {question_id, action: "answer"|"hide"}`. **"Reopen" is deferred** because it adds UI and a state transition for little demo value.

### C-8: Token on questions (AM, Medium)
Accept that questions must be tied to a token, which the C-16 throttle and the "no self-upvote" rule both need. Because of C-14, the token is **not** in any request payload: PHP reads it from `$_SESSION`. Store it in `questions.voter_token CHAR(64)`, and never return it in a response. Blocking self-upvotes is a "Could" (one extra `WHERE`).

### C-9: Obtaining `session_id` (AM, High)
Accept that students need a way to turn a PIN into a lecture. The lighter fix makes better use of PHP: `join.php?code=K7QM3X` is a **server-rendered PHP page**. It:
- looks up the lecture by code, and shows a Bootstrap alert if the code is invalid or the lecture has ended;
- issues the voter token into the PHP session (C-14);
- renders the topic cards as HTML with `htmlspecialchars`;
- embeds `lecture_id` in a `data-lecture-id` attribute for the JavaScript.

No JSON `join_session.php` is needed. Enumeration of `lecture_id` is harmless because every student endpoint requires a session token for that lecture, and every instructor endpoint requires ownership.

### C-10: One poll payload (AM, Medium)
Accept the single-poll design: `get_live_stats.php` returns `{lecture: {title, code, status}, topics: [...], questions: [...open, max 50...], answered_count}`. `active_voters` (`COUNT(DISTINCT voter_token)`) is an optional "Should", because it is one cheap query and helps the instructor spot ballot stuffing.

### C-11: Answered questions (AM, Low)
The student feed returns `status='open'` only. The instructor panel shows the open list, plus a collapsible "Answered (n)" section built with Bootstrap `collapse`, or tabs if the student prefers. No `?include=answered` parameter is needed, because the instructor poll is a separate endpoint. Answered questions are still in the database for the summary.

### C-12: Unenforceable permission rows (AM, Low)
Rewrite the "Enforcement" column to describe the real checks: "valid active lecture + token in PHP session", and "logged-in instructor + owns lecture + CSRF". Delete the claim that instructors cannot vote. The critic's "reject if `$_SESSION['instructor_id']` is set" idea is rejected as theatre.

### C-14: Vote stuffing (AM, Critical → High)
Accept the server-issued token. It is simpler than the original design, not harder:
- On first visit to `join.php`, PHP runs `$_SESSION['voter_tokens'][$lectureId] ??= bin2hex(random_bytes(32));`.
- Every student endpoint reads the token from `$_SESSION` and requires that the lecture ID being acted on has a token there. Any client-supplied token is ignored, and the payload carries none.
- The session cookie is HttpOnly and SameSite=Lax.

**Rejected:** per-session request caps or any other rate-limit infrastructure for votes. Votes are idempotent upserts, so each token can hold only one vote per topic. The residual risk (incognito windows, clearing cookies, multiple devices) is stated honestly in Risks and is not engineered away. Anonymous systems cannot prevent it, and the instructor can compare `total_votes` against class size. Severity drops to High because the attack now requires manual cookie clearing rather than a one-line script, and the impact is limited to a classroom.

This change removes the original F-2.2 and F-2.3 (`localStorage` token generation and the token in the payload). The Finalizer must rewrite §3.2 accordingly.

### C-15: Anonymity wording (AM, Medium)
Per-lecture scoping comes for free with C-14. Replace "absolute anonymity" with: "No names, emails or IP addresses are stored in application tables. Voter tokens are random, per-lecture, kept server-side, and never shown or returned by any API." Add one Assumptions line: "Apache access logs are outside application scope." Mention that the same token links a student's votes and questions *within one lecture only*. That is acceptable, because the instructor never sees tokens in the UI.

### C-16: Spam and rate limiting (AM, Medium)
- **Keep (cheap):**
  - Reject questions that are empty or whitespace-only after trimming.
  - Before inserting a question, run one query: `SELECT COUNT(*) FROM questions WHERE lecture_id=? AND voter_token=? AND created_at > NOW() - INTERVAL 30 SECOND`. If the result is 1 or more, return 429 `TOO_FAST`. One query and one `if` is a reasonable lab-level control.
  - Optionally cap questions at 10 per token per lecture with the same query pattern.
- **Defer:** a login lockout. A `$_SESSION` counter is defeated by dropping the cookie, and a `login_attempts` table is scope creep. Bcrypt's cost already slows brute force.
- **Reject:** per-session request-rate caps on votes, because votes are idempotent.
- **Reject:** exact-duplicate detection, because upvoting is the intended way to show "me too".

### C-17: CSRF (AM, Medium)
Accept a session CSRF token. Generate it at login with `bin2hex(random_bytes(32))`. Classic PHP forms (create, end lecture) carry it as a hidden `<input name="csrf">`, and JavaScript `fetch` POSTs (moderate) send it in an `X-CSRF-Token` header read from a `<meta>` tag. PHP checks it with `hash_equals`. Require POST for state changes. Severity drops to Medium: SameSite=Lax already blocks most cross-site POSTs in modern browsers, but the token is cheap and a good thing to show at a viva.

### C-19: Login hardening (AM, Medium)
Accept `session_regenerate_id(true)` on login, cookie params (`httponly`, `samesite=Lax`), `logout.php`, `PASSWORD_DEFAULT`, a generic "Invalid email or password" message, and an 8-character password minimum.
- **Reject the `secure` flag:** the demo runs on plain HTTP over a LAN, and setting `secure` would break login. The critic's `isset($_SERVER['HTTPS'])` form is harmless, so the Finalizer may keep it as written, but HTTPS is not a requirement.
- **Defer the 2-hour idle timeout:** a lecture can run longer, and an unexpected logout mid-demo is worse than the risk.

### C-20: XSS (AM, Critical)
Accept the core fix:
- Store trimmed raw text with no `strip_tags`.
- Escape with `htmlspecialchars` in PHP-rendered views (topic names in `join.php`, the dashboard and the summary).
- **Mandate `textContent` / `createElement` for all user data in JavaScript, and forbid `innerHTML` with user data.**
- Set `Content-Type: application/json; charset=utf-8` on every API response.
- Acceptance test: `<img src=x onerror=alert(1)>` displays literally.

**Defer the CSP header.** A correct CSP with Bootstrap, inline handlers and a vendored QR library takes iteration, and a wrong one silently breaks the demo. The `textContent` rule is the control that matters.

### C-21: Ended lecture enforcement (AM, High)
Accept as written, with one simplification: one helper, `require_active_lecture($pdo, $lectureId)`, is called by `submit_feedback`, `submit_question` and `upvote_question`. It returns 410 with `{"status":"error","code":"SESSION_ENDED"}`. A separate check followed by the write is acceptable; it does not need to be one atomic query, because the race window is milliseconds in a classroom. The student poll reads `status` and, when it is `ended`, replaces the voting UI with a Bootstrap alert and stops polling.

### C-22: Token validation (REJECT, moot)
Once tokens are generated by PHP `random_bytes` and live only in `$_SESSION` (C-14), no client-supplied token reaches the database, so there is nothing to validate. The concern about `crypto.randomUUID` in an insecure context no longer applies either. Keep `voter_token CHAR(64)` in the schema.

### C-24: Endpoint inventory (AM, Critical → High)
Accept an inventory table, but split it into **PHP pages** (server-rendered, classic form posts) and **JSON API** (asynchronous). This keeps PHP prominent and keeps the JSON surface small.
- **PHP pages:** `index.php` (PIN entry form), `join.php`, `instructor/register.php`, `instructor/login.php`, `instructor/logout.php`, `instructor/dashboard.php` (the lecture list, which replaces the proposed JSON `my_sessions`), `instructor/create.php`, `instructor/live.php`, `instructor/end.php` (POST plus CSRF, then redirect to the summary), and `instructor/summary.php`.
- **JSON API:** `api/submit_feedback.php`, `api/submit_question.php`, `api/upvote_question.php`, `api/get_questions.php` (student poll), `api/get_live_stats.php` (instructor poll), and `api/moderate_question.php`.
- **Dropped:** `my_votes.php` (see C-29) and `join_session.php` (see C-9).

Severity drops to High: the endpoints are implied by the requirements, but they are missing from the contract.

### C-26: QR code (AM, High → Medium)
Allowed: one dependency-free, plain-JavaScript file (for example qrcodejs, MIT licence) stored in `assets/vendor/qrcode.min.js`. It is a utility, not a framework, so it does not violate "vanilla JS". Record it as the single approved third-party script besides Bootstrap. The QR code encodes the absolute LAN URL that PHP builds from `$_SERVER['HTTP_HOST']`. The live page always shows the PIN in a large font and the URL as text. **Reject the external `api.qrserver.com` fallback,** because it needs internet access and sends the URL to a third party. The PIN is the fallback.

### C-27: Student polling (AM, High)
Accept a 5-second student poll of `get_questions.php`, which returns `{status, questions}`. Use `setTimeout` chaining, not `setInterval`; it costs nothing and is good practice. Polling stops when the status is `ended`. Pausing in a hidden tab with `visibilityState` is a "Could".

### C-28: States and errors (AM, High → Medium)
Accept a **compact** table. The required rows are:

| Condition | HTTP | Code | UI |
| --- | --- | --- | --- |
| Invalid PIN | 404 | `NOT_FOUND` | Alert on `index.php` |
| Lecture ended | 410 | `SESSION_ENDED` | "Session has ended" alert; polling stops |
| Network error | — | — | Toast reading "Connection lost, retrying" |
| Validation error (empty or too long) | 400 | `INVALID_INPUT` | Bootstrap `is-invalid` |
| Posting too fast | 429 | `TOO_FAST` | Toast |
| Not logged in during a poll | 401 | `UNAUTHENTICATED` | JS redirects to the login page |
| Not the owner | 403 | `FORBIDDEN` | Alert |
| No questions yet / no votes yet | 200 | — | Empty-state card or grey bar |

The API never returns an HTML redirect. A database failure returns 500 with a generic message, and the details go to `error_log`.

### C-29: Refresh state (AM, Low)
Mirror the selections in `localStorage` under `pulse_votes_<CODE>` as `{topicId: level}` and upvoted question IDs under `pulse_upvoted_<CODE>`. Re-apply `.active` and `aria-pressed` on load. The PIN is already in the URL (`join.php?code=`), so a refresh keeps the student in the lecture and `sessionStorage` is unnecessary. A `my_votes.php` endpoint is rejected as duplicate effort. If `localStorage` is wiped, the server still holds the true vote and a re-vote simply updates it.

### C-30: Instructor dashboard (AM, Medium)
Accept `dashboard.php`: a Bootstrap table of the instructor's lectures showing title, code, status badge and date, with Open Live, End and Summary actions and a "New Lecture" button.
- **Defer** the "one active lecture per instructor" rule and the 4-hour auto-end. Both add rules and edge cases, and multiple active lectures cause no harm. An instructor ends lectures manually.

### C-31: Summary definition (AM, Medium)
Accept:
- The summary is computed on demand in `summary.php` (a PHP page), and nothing is persisted.
- **Overall average** is vote-weighted: `round(SUM(weights) / SUM(votes))` across topics that have at least one vote, or "No data" if there are none.
- **Lowest two topics** are those with `total ≥ 1`, ordered by score ascending, then by lost votes descending, then by `id`.
- **Unresolved questions** are those with `status='open'`, ordered by upvotes.
- Show a per-topic table with the breakdown.

**Defer** the CSV export as a "Could". A **print-friendly CSS** (`@media print`) is a cheaper alternative and also demonstrates CSS. Trends and timelines go to Out of Scope.

### C-32: Topic rules (AM, Low)
Accept server-side validation: a count of 3–6, each name 1–100 characters after trimming, no case-insensitive duplicates, and the same checks repeated in JavaScript and HTML. Topics are immutable after creation. **Reject the `sort_order` column:** topics are inserted in the order entered, so `ORDER BY id` gives the same result. The create form uses a JavaScript "Add topic" button (up to 6), which is visible JS.

### C-34: Missing columns (AM, Medium)
- **Add:** `lectures.ended_at TIMESTAMP NULL`, `questions.voter_token CHAR(64) NOT NULL`, `questions.status ENUM(...)` (replacing `is_answered`), and the `question_upvotes` table.
- **Reject:** `topics.sort_order` (see C-32) and `feedback.created_at`. Nothing in the requirements reads the time of a first vote, and trends are out of scope.

### C-36: Indexes (AM, Low)
With at most a few hundred rows per lecture, indexes make no measurable difference in this project. Include `INDEX(lecture_id, status)` on `questions` in the schema because it is one line, but do not make it a requirement or describe "index design". Foreign keys already create the other indexes.

### C-38: Timezone (AM, Low)
Accept `date_default_timezone_set()` in `config.php` and `SET time_zone = '+05:00'` (or the matching offset) after the PDO connection. Keep `created_at` as the plain `YYYY-MM-DD HH:MM:SS` string; JavaScript can show it as is or as `HH:MM`. ISO 8601 and relative-time fields are rejected as unnecessary.

### C-39: CASCADE (AM, Low)
Keep `ON DELETE CASCADE` everywhere and add one sentence: "There is no account deletion feature. If an instructor row is removed manually, all their lectures are removed with it."

### C-40: NFR realism (AM, Medium → Low)
- **Replace the 10 KB rule** with "feeds return at most 50 open questions, ordered by upvotes then oldest first".
- **Keep "under 300 ms"** as a target verified informally in the DevTools Network tab during the demo. Reject the p95 test with 60 simulated voters as load-testing ceremony.
- **Touch targets:** use `btn-lg` with `min-height: 48px` in `style.css`, checked in DevTools device mode at 360 px.

### C-41: LAN deployment (AM, Critical → High)
Accept a **short** Deployment and Demo section:
1. Place the project at `htdocs/pulseclass/` and import `sql/schema.sql` through phpMyAdmin.
2. Set the database credentials in `config.php`.
3. Build the join URL from `$_SERVER['HTTP_HOST']`, opening the live page via the LAN IP (for example `http://192.168.x.x/pulseclass/`) so the QR code encodes a reachable address.
4. Allow Apache through Windows Firewall.
5. Join from phones on the same Wi-Fi network or a mobile hotspot.
6. Fallback: several browser windows or profiles on one machine.

All asset and API paths are relative. **No HTTPS or certificates.** A secure context is no longer needed, because C-14 removes the browser crypto dependency. Severity drops to High because the multi-window fallback keeps the demo possible.

### C-42: Polling load (AM, Low)
State the intervals (instructor 3 s, student 5 s), the assumption of at most 100 students, `setTimeout` chaining, and that polling stops on `ended`. That is about 20 lightweight requests per second, which XAMPP handles easily.
- **Defer:** exponential backoff and `last_change` short-circuiting.
- **Reject:** "persistent PDO" as a requirement. One `new PDO` per request through `db.php` is already the normal pattern.

### C-43: Accessibility (AM, Medium → Low)
Accept the parts that matter for a colour-coded display:
- Each bar shows the number (`72%`) and a text label: "Good", "Watch" or "Needs attention".
- The vote controls are real `<button>` elements with `aria-pressed`.
- One `aria-live="polite"` region holds toasts.
- Bootstrap's default focus rings are kept.

Reject a formal WCAG 2.1 AA conformance target, because it cannot be verified in lab scope. Bootstrap's defaults are sufficient.

### C-44: Browser and asset constraints (AM, Low)
- **Browsers:** current Chrome, Edge and Firefox, plus mobile Chrome and Safari.
- **JavaScript:** ES2017 (`fetch`, `async/await`, `const/let`), with no modules or bundlers.
- **Bootstrap 5.3:** CSS and the bundle JS are **vendored in `assets/vendor/bootstrap/`** so the app works offline. The CDN is an acceptable alternative when internet access is guaranteed.

### C-45: Directory layout (AM, High → Medium)
Accept the layout, slightly simplified:
- Drop `config.sample.php`, since there is no git requirement.
- Merge `json.php` helpers into `includes/functions.php` if preferred.
- Keep `includes/db.php` and `includes/auth.php` (with `require_login`, `require_owner`, `csrf_check` and `require_active_lecture`).
- Keep the `api/` folder as JSON only.
- Keep `instructor/` pages, `assets/css/style.css`, `assets/js/` with one file per page plus `api.js`, `assets/vendor/`, and `sql/schema.sql` plus `sql/seed.sql` (one demo instructor and one lecture).

### C-46: Technology mapping (AM, Medium → High)
This is the most important item for grading, so it is upgraded. Accept the mapping table with these **required** custom-CSS deliverables:
- CSS custom properties for the three score colours plus grey;
- a `transition` on progress-bar width so bars animate on each poll;
- a `@keyframes` pulse on topics in the red band;
- a mobile-first media query for the student page;
- `@media print` for the summary.

Projector or large-display mode is a "Could". The Bootstrap component inventory is accepted as listed. JavaScript items: remove `crypto.getRandomValues` (no longer used) and add the character counter, the dynamic "Add topic" fields and QR rendering.

### C-47: API conventions (AM, Medium)
- **Success:** `{"status":"success","data":{...}}`.
- **Error:** `{"status":"error","code":"SESSION_ENDED","message":"..."}`.
- **Status codes:** 200, 400, 401, 403, 404, 405, 410, 429 and 500. Validation errors use 400 with code `INVALID_INPUT`, so 422 is dropped.
- **Shared helpers:** `json_ok()` and `json_error()` set the JSON header and exit. `read_json_body()` wraps `json_decode(file_get_contents('php://input'), true)` and returns 400 on invalid JSON.
- PDO exceptions are caught and logged, never echoed.

### C-48: Acceptance tests (AM, High → Medium)
Do not write Given/When/Then for all requirements; that doubles the document. Instead, add **one manual test table of about 15 rows** (ID, steps, expected result). It covers the critic's seven cases plus:
- a zero-vote topic shows grey;
- the score example (22/7/1 gives 85, and 4/10/14 gives 32);
- a question throttle returns 429;
- hiding a question removes it from the student feed;
- a 201-character question is rejected;
- a phone joins by QR over the LAN;
- logout ends access.

### C-49: Personas, stories, flows, screens (AM, High → Medium)
- **Accept** a **screen inventory** (one row per PHP page: purpose, key Bootstrap components, JS file) and **two numbered text flows** (instructor and student). Plain numbered steps are enough; diagrams are optional.
- **Reject** personas and 8–12 user stories. The vision section and the flows carry the same information, and for a lab spec they are ceremony.

### C-50: Scope, assumptions, risks (AM, Medium)
Accept short lists:
- **Out of Scope:** WebSockets, email verification, password reset, editing topics, vote timelines and trends, LMS integration, native apps, HTTPS, multi-device ballot prevention, CSV export (Could), and the deferred items in §4.10.
- **Assumptions:** same LAN, class of 100 or fewer, modern browsers, open registration.
- **Constraints:** the stack, XAMPP, no frameworks or Composer, and the single approved vendored QR script.
- **Risks** (one-line mitigations): ballot stuffing, Wi-Fi client isolation, no internet, spam.

### C-51: Priorities and milestones (AM, Medium)
Accept the MoSCoW tags, which tell a time-pressed student what to cut:
- **Must:** auth, create, join, vote, confusion map, questions, end, summary.
- **Should:** upvotes, moderation (answer/hide), student polling, `active_voters`.
- **Could:** CSV, projector mode, hidden-tab pause, blocking self-upvotes, print CSS.

The summary is a Must because the PRD's vision depends on post-lecture analytics and it is mostly one query. Accept the five milestones M1–M5. Success metrics are three bullet points:
- an end-to-end demo on 5 or more devices;
- a vote is reflected on the dashboard within one poll (3 s or less);
- every row of the test table passes.

### C-52: Metadata and terminology (AM, Low)
- Retitle the document as "PulseClass: Product Requirements Document" and add a metadata block (version, author, date, change log).
- Add a glossary of 6–8 terms: Lecture, PHP Session, PIN/Code, Voter Token, Score, Confusion Map, Band.
- Replace "engine" with "module", remove "cryptographic" from the PIN, and remove "absolute anonymity".
- **Keep the name "Confusion Map"** for the dashboard's list of coloured progress bars. Defining it in the glossary is enough, and a CSS tile-grid "true heatmap" is a "Could".

---

## 4. Guidance to Finalizer: binding decisions

These decisions resolve the critique. The Finalizer should apply them rather than reopening them.

### 4.1 Identity, tokens and anonymity
1. **Use a server-issued voter token stored in the PHP session.** `join.php` sets `$_SESSION['voter_tokens'][$lectureId] = bin2hex(random_bytes(32))` if it is absent. Student endpoints read the token from the session, and the payload never carries one. Delete client-side token generation (old F-2.2 and F-2.3). The session cookie is HttpOnly and SameSite=Lax.
2. Tokens are per lecture, never returned by any API, and never displayed. Reword the anonymity claim (C-15) and record the residual multi-device or cookie-clearing risk under Risks.
3. Rename the `sessions` table to `lectures` (`lecture_id`, `lecture_code`). `$_SESSION` holds only `instructor_id`, `csrf` and `voter_tokens`.

### 4.2 Scoring and the Confusion Map
4. A single weight table: Got It, `understood`, 100; A Bit Confused, `confused`, 50; Lost, `lost`, 0.
5. **Zero-vote topics show "No votes yet" as a grey `bg-secondary` bar. Their score is `null`, and they are excluded from the overall average and the lowest-two ranking.** No minimum-sample rule.
6. Fix the §5.2 example to `"score": 32`. Add worked examples: 0 votes gives null, 22/7/1 gives 85, and 4/10/14 gives 32.
7. Bands: score ≥ 80 is green "Good"; 60–79 is yellow "Watch"; below 60 is red "Needs attention", with a CSS pulse. Each bar always shows the number and the text label.
8. Use the canonical `LEFT JOIN` aggregate query (C-37), with PHP applying the formula and casting with `(int)`.

### 4.3 Data model (final)
9. Tables: `instructors`, `lectures` (adds `ended_at`, `lecture_code CHAR(6) UNIQUE`), `topics`, `feedback` (**no `session_id` column**; `UNIQUE(topic_id, voter_token)`; `voter_token CHAR(64)`), `questions` (`question_text VARCHAR(200)`, `voter_token CHAR(64)`, `upvotes INT`, `status ENUM('open','answered','hidden')`, `INDEX(lecture_id, status)`), and `question_upvotes` (`PRIMARY KEY(question_id, voter_token)`).
10. No `sort_order` and no `feedback.created_at`. Keep `ON DELETE CASCADE` and document it in one line.

### 4.4 Security (all cheap and mandatory)
11. PDO with prepared statements, `ERRMODE_EXCEPTION` and `EMULATE_PREPARES=false`, in `includes/db.php`.
12. **`require_owner()` on every instructor endpoint and page** (401 if not logged in, 403 if not the owner).
13. **CSRF token in the session**, sent as a hidden field on forms and an `X-CSRF-Token` header on `fetch`, and checked with `hash_equals`. State changes require POST.
14. `session_regenerate_id(true)` on login, `logout.php`, `PASSWORD_DEFAULT`, a generic login error, and an 8-character minimum password.
15. **XSS:** store raw trimmed text. Use `htmlspecialchars` in PHP views. **Use `textContent` / `createElement` for all user data in JavaScript; `innerHTML` with user data is forbidden.** Set a JSON content-type on all API responses.
16. Every student write checks that the lecture is active and returns 410 `SESSION_ENDED` if not. `submit_feedback` verifies that `topic_id` belongs to the token's lecture.
17. **Upvotes:** `INSERT IGNORE` into `question_upvotes`, and increment `questions.upvotes` only when `rowCount() === 1`. No un-upvote. `localStorage` is only a UI hint.
18. **Question throttle:** reject empty input, check length with `mb_strlen` (200 or fewer), and allow at most 1 question per token per 30 s (one COUNT query, returning 429).
19. **Not adopted:** HTTPS or the `secure` flag, CSP, vote rate caps, login lockout, idle timeout, or client token validation.

### 4.5 Pages vs API
20. **PHP pages** (server-rendered, Bootstrap forms): `index.php`, `join.php`, and `instructor/{register, login, logout, dashboard, create, live, end, summary}.php`.
21. **JSON API:** `submit_feedback`, `submit_question`, `upvote_question`, `get_questions` (student poll, open questions only, max 50), `get_live_stats` (instructor poll: topics, open questions, answered count, status, optional `active_voters`), and `moderate_question` (`answer` | `hide`).
22. **API conventions:**
    - Success envelope: `{status:"success", data}`.
    - Error envelope: `{status:"error", code, message}`.
    - Status codes: 200, 400, 401, 403, 404, 405, 410, 429, 500.
    - The API never returns an HTML redirect.

### 4.6 Client behaviour
23. **Polling:** the instructor polls every 3 s and students every 5 s, using `setTimeout` chaining. Polling stops when the status is `ended`, and the student page then shows a "Session has ended" alert.
24. Mirror vote selections and upvoted IDs in `localStorage` (`pulse_votes_<CODE>`, `pulse_upvoted_<CODE>`) to restore the UI after a refresh. No `my_votes` endpoint.
25. Use a compact states-and-errors table (§3, C-28) with Bootstrap alert, toast, spinner and empty-state cards.

### 4.7 QR and deployment
26. **QR:** one vendored plain-JS file, `assets/vendor/qrcode.min.js`, which is the only approved third-party script besides Bootstrap. It encodes the LAN URL built from `HTTP_HOST`. The PIN (6 characters from `ABCDEFGHJKMNPQRSTUVWXYZ23456789`, generated with `random_int` with up to 5 retries on collision) and the URL are always shown in large text. No external QR API.
27. **Deployment section:** XAMPP `htdocs/pulseclass`, import the schema in phpMyAdmin, set `config.php` (credentials and timezone, applied to both PHP and the PDO connection), open the app via the LAN IP, allow Apache through the firewall, use the same Wi-Fi or a hotspot, and fall back to multiple windows. Relative paths only. Bootstrap is vendored locally.

### 4.8 Technology visibility (grading)
28. Add a **Technology Mapping** section. Custom `style.css` is required and must contain colour custom properties, a progress-bar `transition`, a `@keyframes` pulse on red, a mobile media query, and `@media print` for the summary.
    - **Bootstrap:** navbar, card, progress, btn-group, list-group, badge, collapse or tabs, modal (end confirmation), toast, alert, form validation classes.
    - **JavaScript:** a `fetch` wrapper, polling, `textContent` rendering, `localStorage`, a character counter, dynamic topic inputs, QR rendering.
    - **PHP:** sessions, PDO, `password_*`, `random_bytes`/`random_int`, JSON I/O, server-rendered pages.
    - **HTML:** semantic structure and form attributes (`required`, `maxlength`, `pattern`).

### 4.9 Document structure
29. Retitle as a PRD and add metadata and a glossary. Rename "engines" to "modules". Keep "Confusion Map".
30. Add: a screen inventory, two numbered user flows, MoSCoW tags on every F-requirement, milestones M1–M5, three success metrics, a manual test table of about 15 cases, and short Out of Scope, Assumptions, Constraints and Risks lists. **No personas, user stories or per-requirement Given/When/Then.**
31. Replace the NFRs as follows: at most 50 questions per feed instead of 10 KB; under 300 ms checked in DevTools; `btn-lg` with `min-height: 48px` checked at 360 px width.
32. Summary page: computed on demand, a vote-weighted overall average over voted topics, the lowest two topics (tie-break: lost descending, then id), and open questions ordered by upvotes.

### 4.10 Deferred to "Out of Scope / Future Work"
- Reopening answered questions
- Login lockout
- Idle session timeout
- CSP header
- One active lecture per instructor and auto-ending stale lectures
- CSV export
- Projector or large-display mode (this one is a "Could" for the current scope)
- Exponential backoff and `last_change` polling optimisation
- Pausing polling in hidden tabs (also a "Could")
- Blocking self-upvotes (also a "Could")
- A true CSS tile heatmap (also a "Could")
- Vote timelines and trends
- HTTPS
