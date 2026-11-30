# PulseClass PRD: Critic Review (Stage 1 of 3)

**Document reviewed:** `pulseclass-prd.md`
**Reviewer role:** Critic
**Fixed constraint used for every recommendation:** HTML5, CSS3, vanilla JavaScript, Bootstrap 5, PHP 8 and MySQL on XAMPP. No frameworks, Node, WebSockets servers, Composer-heavy stacks or SPA libraries.

**Severity scale**
- **Critical:** the system will be wrong, insecure or impossible to build as written. Must be fixed before implementation.
- **High:** a major gap that will cause rework, failed demos or easy exploits.
- **Medium:** ambiguity or a missing detail that a student would have to guess.
- **Low:** polish, wording, or document hygiene.

---

## A. Internal contradictions and inconsistencies

### C-1: The worked example in the API contract does not match the scoring formula
- **Severity:** High
- **Location:** §5.2 (topic 46 example) vs F-5.2
- **Problem:** Topic 46 has `understood=4, confused=10, lost=14, total=28`. The F-5.2 formula gives `(4×100 + 10×50 + 14×0) / 28 = 900 / 28 = 32.1`, which rounds to **32**. The example says **46**. Topic 45 (score 85) is correct, so the formula and the example disagree. A student who tests against this example will "fix" correct code, or decide the formula is wrong.
- **Recommended fix:** Change the example to `"score": 32`. Add a short worked-example table under F-5.2 (for example 0 votes = null, 30 votes = 85, 28 votes = 32) and make it an acceptance test.

### C-2: The zero-vote score of 100 shows an unvoted topic as green
- **Severity:** High
- **Location:** F-5.2 (`Score = 100 if N_total = 0`), F-5.3, F-6.3
- **Problem:** A topic with no votes reports full comprehension. That paints it green, which is a false signal at the start of every lecture. It also distorts the post-class "overall comprehension average" and the "lowest-scoring topics" ranking: an unvoted topic can never be flagged, and it pulls the average up.
- **Recommended fix:** Return `score: null` when `total_votes = 0`. Render it as a grey `bg-secondary` bar labelled "No votes yet". Leave null topics out of averages and rankings. Optionally require a minimum sample (for example at least 3 votes) before colouring a topic.

### C-3: Two different weighting schemes are given, and enum names differ from UI labels
- **Severity:** Low
- **Location:** F-3.1 (weights 1.0 / 0.5 / 0.0) vs F-5.2 (100 / 50 / 0); F-3.1 labels vs schema `ENUM('understood','confused','lost')`
- **Problem:** The two schemes are proportionally the same but are written twice in different units. The F-3.1 weights are never used. The UI labels ("Got It", "A Bit Confused", "Lost") do not match the stored values (`understood`, `confused`, `lost`). Nothing maps one to the other.
- **Recommended fix:** Define one weight table with columns UI label | stored enum | weight (100 / 50 / 0). Reference it from F-3.1, F-5.2 and §5.1.

### C-4: Upvotes are described as server-side in one place and browser-only in another
- **Severity:** Critical
- **Location:** §2 table ("Upvote tracking via local token registry"), F-4.2, F-4.3, §4 `questions.upvotes`
- **Problem:** F-4.2 sends an "increment command to the database". F-4.3 enforces one upvote per student only in `localStorage`. The schema has a bare counter and nothing that records who upvoted. Clearing storage, opening a private window, or calling the endpoint from DevTools allows unlimited upvotes, and the server cannot detect it. That breaks F-6.1, which ranks the instructor's queue by upvote count. The "toggle" wording also implies un-upvoting, which is never specified.
- **Recommended fix:** Add a `question_upvotes(question_id, voter_token, created_at)` table with `UNIQUE(question_id, voter_token)`. The upvote endpoint runs `INSERT IGNORE` and increments `questions.upvotes` only when `rowCount() = 1`, inside a transaction. A simpler option is to drop the counter and use `COUNT(*)`. Keep `localStorage` purely as a UI hint. Decide whether un-upvote exists: if it does, add a DELETE path; if not, rename "toggle" to "button".

### C-5: The PIN length conflicts with the column size, and the example PIN is not random
- **Severity:** Medium
- **Location:** F-1.3 vs §4 `session_code VARCHAR(10)`
- **Problem:** The PIN is defined as 6 characters, but the column allows 10. The example `WEB101` looks hand-chosen, while the text says "algorithmically generate". The term "cryptographic PIN" is not justified: a 6-character PIN is a convenience code, not a secret.
- **Recommended fix:** Use `session_code CHAR(6) NOT NULL UNIQUE`. Replace the example with a realistic random one (for example `K7QM3X`). Rename F-1.3 to "Random Session PIN Generation". Specify `random_int()` over an unambiguous alphabet that excludes `0/O/1/I/L`.

### C-6: Nothing handles PIN collisions
- **Severity:** Medium
- **Location:** F-1.3, §4
- **Problem:** "Unique" is stated, but the generation algorithm is not. A naive `rand()` plus `INSERT` will occasionally fail on the UNIQUE constraint with an unhandled PDOException. Old ended sessions keep their codes forever, so the code space shrinks over time.
- **Recommended fix:** Generate the code with `random_int`. Insert inside a retry loop (up to 5 attempts) that catches SQLSTATE `23000` and regenerates. Document this as an acceptance criterion.

### C-7: The permissions table promises soft deletion, but no column or requirement supports it
- **Severity:** High
- **Location:** §2 ("Soft deletion and status flag updates") vs §4 `questions` vs F-6.2
- **Problem:** The schema has no `is_deleted` or `is_hidden` column, and no functional requirement or endpoint covers hiding an abusive or off-topic question. Anonymous Q&A without moderation is a real classroom risk. "Answered" is the only state transition.
- **Recommended fix:** Add `status ENUM('open','answered','hidden') NOT NULL DEFAULT 'open'`, or `is_hidden TINYINT(1) DEFAULT 0` alongside `is_answered`. Add F-6.4 "Hide question" and an endpoint `POST /api/moderate_question.php {question_id, action: "answer"|"hide"|"reopen"}`.

### C-8: The voter-token rule says "every payload", but the question API has no token
- **Severity:** High
- **Location:** F-2.3 vs §5.3 request schema
- **Problem:** F-2.3 requires every student payload to carry the voter token. The `submit_question` contract does not include it. Without a token the server cannot rate-limit question spam per student, and it cannot stop a student from upvoting their own question.
- **Recommended fix:** Add `voter_token` to the `submit_question` and upvote payloads. Store it in `questions.voter_token`; it is never returned in any response.

### C-9: Students are expected to send an internal `session_id` they have no way to obtain
- **Severity:** High
- **Location:** §5.1, §5.3 request payloads; F-2.1
- **Problem:** Students know only the PIN. The API takes the numeric `session_id`, but no endpoint turns a PIN into a session ID and topic list. Sequential numeric IDs are also easy to enumerate.
- **Recommended fix:** Add `GET /api/join_session.php?code=K7QM3X`, which returns `{session_id, title, status, topics:[{topic_id, topic_name}]}`, or 404 / 410. Alternatively, let all student endpoints accept `session_code` and resolve it on the server. Either way, the server must check that `topic_id` belongs to the given session (see C-25).

### C-10: The F-5.1 polling payload does not match the `get_live_stats` contract
- **Severity:** Medium
- **Location:** F-5.1 vs §5.2 vs §5.3 retrieval
- **Problem:** F-5.1 says one poll fetches "vote tallies **and question lists**", but `get_live_stats` returns topics only. Either the dashboard needs two requests every 3 seconds, or the contract is missing a `questions` array. Nothing says which.
- **Recommended fix:** Choose one design. The recommended option is that `get_live_stats` returns `{topics:[...], questions:[...], session_status, active_voters}` for the instructor, so one poll does everything. Students keep using `get_questions.php`.

### C-11: "Removed from active feeds" conflicts with the post-class summary of unresolved questions
- **Severity:** Medium
- **Location:** F-6.2 vs F-6.3 vs §5.3 (`is_answered` returned in the list)
- **Problem:** F-6.2 says answered questions are "removed from active feeds". However, §5.3 returns `is_answered` in the list, which implies answered questions are still sent. Nothing says whether students still see answered questions, or whether the instructor can view or undo them. F-6.3 needs unresolved questions, so the data is still required.
- **Recommended fix:** Specify that the student feed shows only `status='open'`. The instructor panel has two tabs (Open / Answered) using Bootstrap `nav-tabs`, with a "Reopen" action. `get_questions.php` filters by default and accepts `?include=answered` for authenticated owners only.

### C-12: The table says instructors can join sessions but cannot vote, and that cannot be enforced
- **Severity:** Low
- **Location:** §2 rows "Join Lecture Session (Instructor: Authorized)", "Submit Topic Feedback (Instructor: Unauthorized)"
- **Problem:** Students are anonymous, so an instructor who opens the student URL in the same browser is just another anonymous client. The rule cannot be enforced, and its "enforcement mechanism" column is fiction.
- **Recommended fix:** Rewrite the table so it describes real mechanisms: student endpoints need a valid active session and a token; instructor endpoints need the PHP session and ownership. Optionally, student endpoints can reject requests when `$_SESSION['instructor_id']` is set, but state that this is best-effort only.

### C-13: "Session" means two different things
- **Severity:** Low
- **Location:** Throughout; the `sessions` table vs `session_start()`
- **Problem:** "Session" refers both to a lecture session (a database row) and to a PHP login session. In code, names such as `$_SESSION['session_id']` invite bugs.
- **Recommended fix:** Rename the table to `lectures` (with `lecture_id` and `lecture_code`), or add a glossary entry and a naming convention: `$_SESSION['instructor_id']` is the only key stored in the PHP session.

---

## B. Security gaps

### C-14: Votes can be stuffed by minting new tokens on the client
- **Severity:** Critical
- **Location:** F-2.2, F-2.3, §2 ("Browser-generated voter token verification"), §3.2 intro ("preventing vote manipulation")
- **Problem:** The token is generated by the browser, so the server cannot verify anything about it. Opening an incognito tab, clearing storage, or running a 5-line `fetch` loop with random 64-hex strings creates unlimited "unique" voters. The heatmap can then be driven to any colour. The claim that this "prevents vote manipulation" is false.
- **Recommended fix (stack-compliant):** Have the server issue the token. On `join_session.php`, PHP generates `bin2hex(random_bytes(32))` and stores it in `$_SESSION['voter_tokens'][$lecture_id]`. The PHP session cookie is HttpOnly and SameSite=Lax. Vote endpoints read the token from `$_SESSION` and ignore any client-supplied token. This raises the bar to "clear cookies" rather than "script a loop". Add per-PHP-session rate limiting (C-16). State the residual limitation honestly in an Assumptions/Risks section: anonymous systems cannot fully prevent multi-device voting. Optionally show `active_voters` beside the score so the instructor can notice when the vote count exceeds the class size.

### C-15: The anonymity guarantee is overstated, and tokens link students across lectures
- **Severity:** High
- **Location:** §6.1 "Anonymity Protection" ("absolute anonymity"), F-2.2
- **Problem:**
  - F-2.2 stores **one** token in `localStorage` with no per-session key, so the same student's votes in every lecture share one identifier. That allows long-term linkage and profiling of a single student.
  - Apache access logs on XAMPP record IP addresses for every request, so "no IP addresses stored" is true only for the database.
  - If questions carry the token (C-8), an instructor with database access can link questions to votes.
- **Recommended fix:** Scope tokens per lecture: use the localStorage key `pulse_token_<code>`, or server-issued tokens per lecture as in C-14. Reword the guarantee to "No PII is collected or stored in application tables. Tokens are random, per-lecture and never displayed." Note in Assumptions that web server logs are outside scope. Never return `voter_token` in any API response.

### C-16: No rate limiting or spam control exists anywhere
- **Severity:** High
- **Location:** F-4.1, §5.1, §5.3, F-1.1
- **Problem:** Nothing stops one student from flooding 500 questions, hammering the vote endpoint, or brute-forcing the instructor login. F-4.1 mentions "anti-spam text validation" in the §2 table, but it is never defined.
- **Recommended fix:**
  - Questions: at most 1 per token per 30 seconds and 10 per token per lecture, enforced with `SELECT COUNT(*) ... WHERE voter_token=? AND created_at > NOW() - INTERVAL 30 SECOND`. Reject empty or whitespace-only text and exact duplicates in the same lecture. Return HTTP 429.
  - Login: track failed attempts in `$_SESSION`, or in a `login_attempts` table, and lock out for 5 minutes after 5 failures.
  - Votes: idempotent upserts already limit the damage, but add a per-PHP-session cap on requests per second.

### C-17: Instructor actions have no CSRF protection
- **Severity:** High
- **Location:** §6.1 "Session Security"; F-1.2, F-1.4, F-6.2
- **Problem:** Creating a session, ending a session, and marking or hiding questions are state-changing instructor actions authenticated only by a cookie. A malicious page could submit a form to `end_session.php` while the instructor is logged in.
- **Recommended fix:** Generate `$_SESSION['csrf'] = bin2hex(random_bytes(32))` at login. Render it in a `<meta name="csrf-token">` tag. JavaScript sends it as an `X-CSRF-Token` header on every instructor POST, and PHP checks it with `hash_equals`. Add `SameSite=Lax` (or `Strict`) to the session cookie. Require POST for every state change and return 405 for anything else.

### C-18: `get_live_stats` is not protected by authorization or ownership checks
- **Severity:** Critical
- **Location:** §5.2, §6.1, §2 "View Live Confusion Map: Instructor-only"
- **Problem:** The endpoint takes `?session_id=12` and nothing requires it to check that the caller is logged in **and owns** lecture 12. Without that check, any student, or any other instructor, can enumerate `session_id=1..N` and read every class's confusion data. This is a textbook IDOR. The same applies to mark-answered, end-session and summary endpoints.
- **Recommended fix:** Add an `require_owner($pdo, $lecture_id)` helper in `includes/auth.php`. It returns 401 when there is no login and 403 when `lectures.instructor_id != $_SESSION['instructor_id']`. Make "every instructor endpoint calls `require_owner`" an explicit requirement and test case.

### C-19: The login session can be hijacked, and cookie hardening and logout are unspecified
- **Severity:** Medium
- **Location:** F-1.1, §6.1
- **Problem:** `session_start()` is listed as the only control. The PRD has no `session_regenerate_id(true)` on login (leaving session fixation open), no cookie flags, no idle timeout, no logout requirement, and no password policy.
- **Recommended fix:**
  - Call `session_regenerate_id(true)` after a successful `password_verify`.
  - Before `session_start()`, call `session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>isset($_SERVER['HTTPS'])])`.
  - Add `logout.php`, which runs `session_unset`, `session_destroy` and clears the cookie.
  - Use a 2-hour idle timeout.
  - Require passwords of at least 8 characters.
  - Use `password_hash($pw, PASSWORD_DEFAULT)`. "Salted BCRYPT" is redundant wording because salting is automatic.
  - Login error messages must not reveal whether the email exists.

### C-20: XSS handling strips input instead of escaping output, and the escaping is placed where JSON rendering skips it
- **Severity:** Critical
- **Location:** F-4.1 ("strip HTML markup ... prior to database insertion") vs §6.1 (`htmlspecialchars` on output)
- **Problem:**
  1. Stripping on input plus `htmlspecialchars` on output causes double handling. A legitimate question such as "Why does `<br>` break my form?" is mangled by `strip_tags`, and data may already be stored encoded.
  2. More importantly, questions reach the page as **JSON** and are rendered by **vanilla JavaScript**, not by PHP views. `htmlspecialchars` in PHP views never runs on that path. If the JavaScript uses `innerHTML` with a template string, stored XSS reaches the instructor dashboard, which is the highest-privilege page.
- **Recommended fix:**
  - Store raw text after only trimming it and checking its length.
  - In PHP views, escape with `htmlspecialchars` on output.
  - In JavaScript, require `textContent` (or `document.createElement` plus `textContent`) for all user data. Forbid `innerHTML` with user data, and state that rule as a requirement.
  - Add the response header `Content-Type: application/json; charset=utf-8` and a basic `Content-Security-Policy`.
  - Acceptance test: a question containing `<img src=x onerror=alert(1)>` displays literally on both dashboards.

### C-21: Ended sessions are not enforced on the server for every endpoint
- **Severity:** High
- **Location:** F-1.4, F-6.3, §5.1 (only feedback mentions "inactive session")
- **Problem:** F-1.4 disables "feedback submissions", and F-6.3 locks "all voting endpoints". Neither says whether question submission and upvotes are blocked. Students who already have the page open keep posting unless every endpoint checks `status='active'`.
- **Recommended fix:** Add one requirement: every student write endpoint (`submit_feedback`, `submit_question`, `upvote_question`) must check `lectures.status='active'` in the same query or transaction and return HTTP 410 Gone with `{"status":"error","code":"SESSION_ENDED"}`. Student polling detects `status: "ended"` and replaces the UI with a "Session has ended" alert.

### C-22: The voter token is never validated on the server
- **Severity:** Medium
- **Location:** F-2.2, §5.1
- **Problem:** Nothing defines the token's format, so arbitrary strings (empty, 10 KB long, SQL-looking) go straight to the database. "64-character pseudo-random cryptographic token" also does not say which API to use. `crypto.randomUUID()` and `crypto.subtle` are **unavailable on plain-HTTP LAN origins** (see C-41).
- **Recommended fix:** If tokens remain client-side, generate them with `crypto.getRandomValues(new Uint8Array(32))` converted to hex, which works on HTTP. On the server, validate with `preg_match('/^[a-f0-9]{64}$/', $t)` and reject anything else with 400. Store as `CHAR(64)`.

### C-23: Instructor registration is open to anyone
- **Severity:** Low
- **Location:** F-1.1
- **Problem:** Anyone who can reach the site can register as an instructor. In a lab demo that is fine, but the PRD should say so explicitly.
- **Recommended fix:** State the assumption ("open registration; acceptable for lab scope"). Optionally require a registration code stored in `config.php`.

---

## C. Missing functional requirements and endpoints

### C-24: Most of the endpoints the system needs are missing from the API contract
- **Severity:** Critical
- **Location:** §5 (only 4 endpoints)
- **Problem:** The contract covers submit feedback, live stats, submit question and get questions. The following endpoints are required by functional requirements but undefined:

| Needed by | Missing endpoint |
| --- | --- |
| F-2.1 | `GET join_session.php?code=` (PIN → lecture plus topics) |
| F-4.2 | `POST upvote_question.php` |
| F-6.2, §2 | `POST moderate_question.php` (answer / hide / reopen) |
| F-1.4 | `POST end_session.php` |
| F-1.2 | `POST create_session.php` (title plus 3–6 topics) |
| F-1.1 | `register.php`, `login.php`, `logout.php` (form posts or JSON) |
| F-6.3 | `GET session_summary.php?session_id=` |
| Dashboard | `GET my_sessions.php` (history list) |
| Refresh | `GET my_votes.php` (current selections for the token; see C-29) |

- **Recommended fix:** Add a full endpoint inventory table with columns Path | Method | Auth (none / token / instructor+owner+CSRF) | Request | Success | Errors. Decide whether auth pages are classic PHP form posts (simpler, recommended) or JSON endpoints.

### C-25: Nothing checks that a topic belongs to the session it is voted on in
- **Severity:** High
- **Location:** §5.1, §4 `feedback.session_id`
- **Problem:** The client sends both `session_id` and `topic_id`, and nothing requires them to match. A crafted request can write feedback with `session_id=12, topic_id=99`, where topic 99 belongs to another lecture. That corrupts both lectures' statistics and could even vote into an ended lecture through an active one.
- **Recommended fix:** Insert with `INSERT INTO feedback (topic_id, voter_token, level) SELECT t.id, ?, ? FROM topics t JOIN lectures l ON l.id=t.lecture_id WHERE t.id=? AND l.id=? AND l.status='active' ON DUPLICATE KEY UPDATE ...`. If `rowCount()=0`, return 400 or 410. Alternatively, drop `session_id` from `feedback` entirely (C-33).

### C-26: QR code generation is not specified in a way that fits the stack
- **Severity:** High
- **Location:** F-1.3, F-2.1
- **Problem:** The PRD promises QR joining but gives no method. Pure PHP and vanilla JavaScript have no built-in QR encoder. Writing one from scratch is out of scope for a lab. External APIs need internet access, which a lab LAN may not have. A JavaScript library may or may not count as "vanilla".
- **Recommended fix:** Pick one approach and record it as an approved dependency:
  - (a) **Recommended:** a single vendored, dependency-free JavaScript file (for example `qrcode.min.js` from davidshimjs/qrcodejs) saved in `assets/vendor/`, so it works offline. It is a utility library, not a framework.
  - (b) A fallback `<img src="https://api.qrserver.com/v1/create-qr-code/?data=...">` when internet is available.

  Also state that the PIN plus the typed URL is always the fallback. The QR code must encode the **LAN-reachable URL**, not `localhost` (C-41).

### C-27: Students never receive live updates
- **Severity:** High
- **Location:** F-5.1 (instructor only), F-4.2
- **Problem:** Only the instructor dashboard polls. Students never see new questions from peers, upvote counts changing, answered questions disappearing, or the session ending. As written, upvoting peer questions cannot work in practice.
- **Recommended fix:** Add F-4.4: the student page polls `get_questions.php` every 5 seconds. Polling pauses when `document.visibilityState === 'hidden'` and stops when the lecture status is `ended`. Use the same `setTimeout` chaining as the instructor poller, and do not use `setInterval`, so slow responses cannot pile up.

### C-28: The PRD defines no error states, empty states or loading states
- **Severity:** High
- **Location:** Entire §3 and §5
- **Problem:** The PRD never covers invalid or expired PINs, an ended lecture, network failure or server down, a full-length question, a duplicate question, an empty question list, a lecture with no votes yet, an expired instructor login during a poll (an AJAX 401 returns an HTML redirect that `JSON.parse` cannot read), or a database connection failure. Every one of these will occur in a live demo.
- **Recommended fix:** Add a "States and Errors" table that pairs each condition with its HTTP code, JSON `code` and UI treatment. Use Bootstrap `alert`, `toast` and `spinner-border`, plus an empty-state card. Require API endpoints to always return JSON, never an HTML redirect, with 401 for an expired login, so the JavaScript can redirect to `login.php`.

### C-29: Page refresh and returning to a lecture are not handled
- **Severity:** Medium
- **Location:** F-2.2, F-3.2, F-4.3
- **Problem:** After a refresh the student UI cannot show which option they already chose for each topic. The student does not know whether their vote counted, and may vote again with no visual confirmation.
- **Recommended fix:** On load, call `my_votes.php`, which returns `{topic_id: level}` for the current token, or mirror the selections in `localStorage` under `pulse_votes_<code>`. Highlight the selected button with Bootstrap `.active` and `aria-pressed="true"`. Store the PIN in `sessionStorage` so a refresh skips the PIN screen.

### C-30: There is no instructor dashboard, lecture history, or way to reach past summaries
- **Severity:** Medium
- **Location:** F-1.2, F-6.3
- **Problem:** After login, it is unclear what the instructor sees. Nothing defines a list of past and active lectures, how to reopen a summary, whether an instructor may run several active lectures at once, or whether stale `active` lectures expire.
- **Recommended fix:**
  - Add a `dashboard.php` requirement: a Bootstrap table of the instructor's lectures (title, code, status, date, votes, and View / End / Summary actions), with a "New Session" button.
  - Rule: at most one active lecture per instructor. Creating a new one prompts the instructor to end the old one.
  - Auto-end lectures that have been active for more than 4 hours. This can be checked lazily when the dashboard loads.

### C-31: The post-class summary is underspecified
- **Severity:** Medium
- **Location:** F-6.3
- **Problem:**
  - "Top two lowest-scoring topics" leaves ties and zero-vote topics undefined.
  - "Overall class comprehension average" does not say whether it is a mean of topic scores or weighted by votes.
  - "Compile a summary report" does not say whether the report is stored or computed, or which page shows it.
  - There is no export.
  - Only the latest vote per token is stored, so no timeline or trend analysis is possible, even though "post-lecture analytics" implies one.
- **Recommended fix:**
  - Compute the summary on demand in `summary.php`. Nothing needs to be persisted because the data is already in the database.
  - The overall average is vote-weighted: `SUM(weights) / SUM(votes)` across all topics.
  - The two lowest topics are those with `total ≥ 1`, ordered by score ascending, then by lost votes descending.
  - List open questions ordered by upvotes.
  - Add an optional "Download CSV" button that uses `fputcsv` to `php://output`.
  - State explicitly that time-series trends are out of scope.

### C-32: Topic management rules are incomplete
- **Severity:** Low
- **Location:** F-1.2
- **Problem:** The 3–6 topic limit has no server-side enforcement. Nothing covers topic display order, editing topics after the session starts, or duplicate or blank topic names.
- **Recommended fix:** Validate the topic count and names on both client and server: 3–6 topics, each 1–100 characters after trimming, with no duplicates. Add `topics.sort_order TINYINT`. Make topics immutable once the lecture is created, which keeps lab scope small.

---

## D. Data model problems

### C-33: The feedback table repeats `session_id` without enforcing consistency
- **Severity:** Medium
- **Location:** §4 `feedback`
- **Problem:** `feedback.session_id` can be derived from `topic_id`, and nothing forces the two to agree (C-25). The document calls the schema "normalized", but this column contradicts that.
- **Recommended fix:** Drop `feedback.session_id` and join through `topics`. If it is kept for query speed, add a composite foreign key: `topics` gets `UNIQUE(id, lecture_id)` and `feedback` gets `FOREIGN KEY (topic_id, lecture_id) REFERENCES topics(id, lecture_id)`.

### C-34: Columns needed by the requirements are missing
- **Severity:** Medium
- **Location:** §4
- **Problem:** The following are absent:
  - `sessions.ended_at`, needed for summary and duration
  - `topics.sort_order`
  - `questions.voter_token` (C-8, C-16)
  - a question moderation status (C-7)
  - `feedback.created_at` (only `updated_at` exists)
  - a `question_upvotes` table (C-4)
- **Recommended fix:** Add them. Here is a corrected fragment:

```sql
ALTER TABLE sessions ADD ended_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE topics ADD sort_order TINYINT NOT NULL DEFAULT 0;
-- questions
question_text VARCHAR(200) NOT NULL,
voter_token CHAR(64) NOT NULL,
status ENUM('open','answered','hidden') NOT NULL DEFAULT 'open',
INDEX idx_q_session_status_votes (session_id, status, upvotes)
-- upvotes
CREATE TABLE question_upvotes (
  question_id INT NOT NULL,
  voter_token CHAR(64) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (question_id, voter_token),
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;
```

### C-35: `question_text` is TEXT even though questions are capped at 200 characters, and the length check is ambiguous
- **Severity:** Medium
- **Location:** F-4.1 vs §4 `question_text TEXT`
- **Problem:** The database does not enforce the 200-character limit. PHP `strlen()` counts bytes, so a 200-character Urdu or emoji question can reach about 800 bytes and be wrongly rejected, or mis-truncated by `substr`.
- **Recommended fix:** Use `VARCHAR(200)`; with utf8mb4 this counts characters. In PHP, validate with `mb_strlen($t, 'UTF-8') <= 200`. In HTML, add `maxlength="200"` plus a live character counter in JavaScript.

### C-36: Indexes for the polling queries are not specified
- **Severity:** Medium
- **Location:** §4
- **Problem:** The heaviest queries run every 3–5 seconds: aggregate feedback by topic for a lecture, and list questions by lecture ordered by upvotes. InnoDB indexes foreign-key columns automatically, but nothing covers the `ORDER BY` or status filter. The document claims "high-frequency read/write" but specifies no index design.
- **Recommended fix:** Use `INDEX(session_id, status, upvotes DESC)` on `questions`. The existing `UNIQUE(topic_id, voter_token)` already serves the per-topic aggregate. Document the canonical aggregate query (C-37).

### C-37: The score query is left to the student, so unvoted topics will go missing
- **Severity:** Medium
- **Location:** F-5.2, §5.2
- **Problem:** The PRD does not say whether the score is computed in SQL or PHP. A naive `INNER JOIN` drops topics with zero votes, and the dashboard then shows only some topics.
- **Recommended fix:** Specify the query:

```sql
SELECT t.id, t.topic_name,
  SUM(f.understanding_level='understood') AS understood,
  SUM(f.understanding_level='confused')   AS confused,
  SUM(f.understanding_level='lost')       AS lost,
  COUNT(f.id) AS total
FROM topics t LEFT JOIN feedback f ON f.topic_id=t.id
WHERE t.session_id=? GROUP BY t.id ORDER BY t.sort_order;
```

  PHP then applies the formula, with null for `total=0`. `SUM` returns NULL when there are no rows, so cast with `(int)` or use `COALESCE`.

### C-38: Timezones and timestamps are not specified
- **Severity:** Low
- **Location:** §4 (TIMESTAMP columns), §5.3 (`created_at` string)
- **Problem:** XAMPP's PHP and MySQL often run in different timezones, so "posted 5 hours ago" bugs are common. The `created_at` response format is a bare string with no timezone.
- **Recommended fix:** Set `date_default_timezone_set('Asia/Karachi')`, or use UTC everywhere, in `config.php`. Run `SET time_zone` on PDO connect. Return ISO 8601 (`2026-11-30T10:15:22+05:00`) or a relative-time field.

### C-39: Deleting an instructor silently wipes all their data
- **Severity:** Low
- **Location:** §4 `fk_sessions_instructor ON DELETE CASCADE`
- **Problem:** Deleting an instructor removes every lecture, vote and question they own. No account-deletion feature exists, so the cascade rule serves no stated purpose.
- **Recommended fix:** Either keep it and state the rule ("account deletion purges all data"), or use `ON DELETE RESTRICT`. Either way, document the choice.

---

## E. Non-functional requirement realism

### C-40: Several non-functional targets cannot be measured or contradict each other
- **Severity:** Medium
- **Location:** §6.2
- **Problem:**
  - **300 ms:** "standard local network" has no measurement method, no load condition and no percentile.
  - **10 KB:** this conflicts with the Q&A feature. 60 open questions at about 200 characters plus JSON overhead is about 15 KB, so the limit is breached by normal use with no stated behaviour.
  - **48×48 px:** there is no method for checking this either.
- **Recommended fix:**
  - "p95 response time < 300 ms for `get_live_stats` with 60 simulated voters and 50 questions, measured in the Chrome DevTools Network tab on the instructor laptop."
  - Replace the 10 KB rule with "the question feed returns at most 50 open questions, ordered by upvotes; answered and hidden questions are excluded from the student feed."
  - "Buttons use `btn-lg` with `min-height: 48px`, verified in DevTools device mode at 360 px width."

### C-41: Deployment on XAMPP localhost is not addressed, so phones cannot reach the app
- **Severity:** Critical
- **Location:** F-1.3 join URL, F-2.1 QR, §6 (no deployment section)
- **Problem:** Students' phones cannot reach `localhost`. The join URL and QR code must use the instructor machine's LAN IP, for example `http://192.168.1.20/pulseclass/join.php?code=K7QM3X`. That also requires the Windows Firewall to allow Apache, and everyone on the same Wi-Fi network (campus Wi-Fi often has client isolation). Plain HTTP on a LAN IP is not a secure context, so `crypto.randomUUID` and `crypto.subtle` fail (C-22). Without this section the core demo cannot work.
- **Recommended fix:** Add a Deployment and Setup section:
  1. Set `BASE_URL` in `config.php`, or derive it from `$_SERVER['HTTP_HOST']`.
  2. Import `schema.sql` through phpMyAdmin.
  3. Allow Apache through the firewall.
  4. Join from phones over the same Wi-Fi or a mobile hotspot.
  5. Fallback: demo with several browser windows on one machine.

  Also require that every API path is relative so the project works in a subfolder.

### C-42: Polling load from N students is never estimated
- **Severity:** Medium
- **Location:** F-5.1, C-27
- **Problem:** Sixty students polling every 5 seconds plus the instructor polling every 3 seconds is about 12–13 requests per second against single-instance XAMPP Apache and MySQL. That load is manageable, but only with lightweight endpoints, and the PRD never considers it. Closed tabs and pages left in the background keep polling.
- **Recommended fix:**
  - State the design capacity: 100 concurrent students.
  - Specify polling intervals: instructor 3 s, students 5 s.
  - Pause polling on hidden tabs.
  - Back off on errors: 3 s → 6 s → 12 s.
  - Use one persistent PDO connection per request rather than per query.
  - Optionally serve a cheap "last_change" timestamp so clients skip refetching when nothing changed.

### C-43: Accessibility is not specified, and the heatmap relies on colour alone
- **Severity:** Medium
- **Location:** F-5.3, §6.2
- **Problem:** The red/green threshold encoding fails for colour-blind instructors, and roughly 8% of men have red-green colour blindness. Nothing covers screen-reader support for live updates, keyboard operation of the vote buttons, or contrast.
- **Recommended fix:**
  - Every bar also shows the numeric score and a text label ("Good", "Watch", "Needs review") plus an icon.
  - Vote buttons are real `<button>` elements with `aria-pressed`.
  - The toast or alert region uses `aria-live="polite"`.
  - Target WCAG 2.1 AA contrast, using Bootstrap's defaults.
  - Show a visible focus ring.

### C-44: Browser support and other technical constraints are not stated
- **Severity:** Low
- **Location:** §6
- **Problem:** The PRD gives no browser matrix, no position on `fetch` or `async/await` and ES modules, and no decision between Bootstrap CDN and local copy. A lab without internet access breaks every CDN link.
- **Recommended fix:**
  - Support the latest Chrome, Edge and Firefox on desktop, plus Chrome on Android and Safari on iOS 15 or later.
  - ES2017 is allowed: `fetch`, `async/await`, `const/let`.
  - Bootstrap 5.3 CSS and JS (bundle) are **vendored locally** in `assets/vendor/bootstrap/`.

---

## F. Stack compliance and implementation specification

### C-45: The PRD has no project directory structure or PHP file layout
- **Severity:** High
- **Location:** Missing section
- **Problem:** A student has no guidance on where shared code lives: the PDO connection, the auth guard, JSON helpers or config. That usually produces duplicated database credentials in every file and inconsistent error handling.
- **Recommended fix:** Add this layout:

```
pulseclass/
├── config.php              # DB creds, BASE_URL, timezone (gitignored sample: config.sample.php)
├── includes/
│   ├── db.php              # PDO singleton, ERRMODE_EXCEPTION, EMULATE_PREPARES=false
│   ├── auth.php            # require_login(), require_owner(), csrf_check()
│   └── json.php            # read_json_body(), json_ok(), json_error($code,$http)
├── api/                    # JSON endpoints only (no HTML output)
├── instructor/             # login.php, register.php, dashboard.php, create.php, live.php, summary.php, logout.php
├── index.php               # student PIN entry
├── join.php                # student lecture page (?code=)
├── assets/css/style.css    # custom CSS (see C-46)
├── assets/js/              # student.js, live.js, create.js, api.js (shared fetch wrapper)
├── assets/vendor/          # bootstrap, qrcode.min.js
└── sql/schema.sql, sql/seed.sql
```

### C-46: How each of the five technologies is used is left unspecified
- **Severity:** Medium
- **Location:** §1 (lists the stack), otherwise absent
- **Problem:** An OEL is graded on use of each technology, but the PRD names them without saying what each one is expected to do. In particular:
  - **CSS:** nothing beyond Bootstrap; no custom styling expectations.
  - **Bootstrap:** no component inventory.
  - **JavaScript:** no structure, and nothing on handling JSON request bodies.
  - **PHP:** nothing on reading JSON input.
- **Recommended fix:** Add a "Technology Mapping" table:
  - **HTML5:** semantic layout (`header`, `main`, `section`), forms with `required`, `maxlength` and `pattern="[A-Z0-9]{6}"`.
  - **CSS3:** a `style.css` with CSS custom properties for the score colours, a transition on progress-bar width, a pulse animation on red topics, and a large-display mode for the projector.
  - **Bootstrap 5:** navbar, cards, `progress`/`progress-bar` with `bg-success`/`bg-warning`/`bg-danger`, `btn-group`, `list-group` for questions, `badge` for upvotes, `nav-tabs`, `modal` (end-session confirmation), `toast`, `alert`, form validation classes.
  - **JavaScript:** `fetch` wrapper in `api.js`, `setTimeout` polling, `textContent` DOM rendering, `localStorage`/`sessionStorage`, `crypto.getRandomValues`.
  - **PHP:** `json_decode(file_get_contents('php://input'), true)`, PDO prepared statements, `password_hash`/`password_verify`, sessions, `random_int`/`random_bytes`, `http_response_code`.
  - **MySQL:** schema, foreign keys, `UNIQUE`, upsert, aggregate `SUM(CASE)`.

### C-47: The API conventions (HTTP codes, methods, envelope) are incomplete
- **Severity:** Medium
- **Location:** §5
- **Problem:** Only 200 and 400 are defined. 401 (not logged in), 403 (not owner), 404 (bad PIN), 405 (wrong method), 410 (ended), 422 (validation) and 429 (rate limited) are all needed. Nothing requires `Content-Type: application/json` on responses or says what happens when the body is not JSON. Error responses have no machine-readable `code`, so JavaScript has to match on English message strings.
- **Recommended fix:** Add one "API Conventions" subsection:
  - Success envelope: `{status:"success", data}`.
  - Error envelope: `{status:"error", code:"SESSION_ENDED", message}`.
  - A status-code table.
  - Methods enforced per endpoint.
  - The JSON header always set.
  - PDO exceptions caught and logged with `error_log`, never echoed to the client.

---

## G. Document quality and missing PRD sections

### C-48: There are no acceptance criteria or test plan
- **Severity:** High
- **Location:** All F-x.x requirements
- **Problem:** No requirement has verifiable acceptance criteria. Most use "must" with adjectives such as "smoothly", "immediately" and "secure", so the lab evaluator and the student cannot agree on what "done" means.
- **Recommended fix:** Give each requirement 2–4 Given/When/Then criteria. Add a manual test-case table (ID, steps, expected result) covering:
  - voting changes the bar within 3 s
  - a re-vote updates rather than duplicates
  - an ended lecture rejects votes with 410
  - XSS is displayed literally
  - another instructor gets 403 on stats
  - a second upvote from the same token is ignored
  - a bad PIN shows an error

### C-49: The PRD has no personas, user stories, user flows, or list of screens
- **Severity:** High
- **Location:** Missing
- **Problem:** The PRD defines engines but never the pages a student builds, or the journey from "instructor opens laptop" to "views summary".
- **Recommended fix:**
  - Add two personas: "Ayesha, a second-year student on a phone" and "Dr. Khan, presenting from a laptop with a projector".
  - Add 8–12 user stories.
  - Add two flow diagrams:
    - Instructor: register/login → dashboard → create → live view (QR + PIN on projector) → end → summary.
    - Student: scan → join → vote → ask/upvote → session-ended screen.
  - Add a screen inventory with one row per PHP page and its key components.

### C-50: Scope, assumptions, constraints and risks are not stated
- **Severity:** Medium
- **Location:** Missing
- **Problem:** Readers cannot tell what is deliberately excluded. For example: WebSockets, email verification, password reset, multiple instructors per course, editing topics, vote timelines, LMS integration, native apps.
- **Recommended fix:**
  - Add an **Out of Scope** list.
  - Add an **Assumptions** list: same LAN, a class of at most 100, a modern browser, open registration.
  - Add **Constraints**: the five-technology stack plus MySQL, XAMPP, no Composer framework, and one approved vendored QR library.
  - Add a **Risks** table: ballot stuffing (C-14), campus Wi-Fi isolation (C-41), no internet for CDNs (C-44), spam (C-16).

### C-51: Success metrics, milestones and requirement priorities are missing
- **Severity:** Medium
- **Location:** §1 (vision only)
- **Problem:** The problem statement has no measurable outcome. The plan has no delivery phases, which a lab timeline needs, and requirements have no priority, so a student who runs short of time cannot tell what to cut.
- **Recommended fix:**
  - Success metrics: a full end-to-end demo with 10 or more real devices; a vote visible on the dashboard in 3 s or less; zero XSS or IDOR findings in the test table.
  - Tag each F-requirement with a MoSCoW priority. For example:
    - Must: auth, create, join, vote, heatmap, questions, end.
    - Should: upvotes, moderation, summary.
    - Could: CSV export, projector mode.
  - Milestones:
    - M1: schema and auth.
    - M2: create and join.
    - M3: voting and heatmap.
    - M4: Q&A.
    - M5: summary, hardening and tests.

### C-52: There is no glossary or document metadata, and the title does not match the document type
- **Severity:** Low
- **Location:** Header, throughout
- **Problem:**
  - The title says "System Requirements Specification", but the document is used as a PRD.
  - It has no version, author, date or change log.
  - Terms are used loosely: "engine", "heatmap" (actually a set of progress bars), "pulse", "token", "session", "PIN" vs "code".
- **Recommended fix:**
  - Add a metadata block and a glossary that covers Lecture, Session (PHP), PIN/Code, Voter Token, Score and Heatmap.
  - Either rename "heatmap" to "Confusion Bars" or specify a true heatmap: a CSS grid of topic tiles with background colour interpolated by score, which is a good custom-CSS showcase.
  - Tone down the marketing language ("engines", "cryptographic", "absolute anonymity").

---

## Prioritized Summary

**Severity counts (52 issues):** Critical 6 · High 16 · Medium 21 · Low 9

**Fix first (Critical): these block a correct or secure build**
1. **C-24:** Most required endpoints are missing (join, upvote, moderate, end, create, auth, summary, history).
2. **C-18:** `get_live_stats` and other instructor endpoints have no auth or ownership check, leaving them open to enumeration (IDOR).
3. **C-20:** XSS: input is stripped instead of output escaped, and JSON is rendered through JavaScript where `htmlspecialchars` never runs. Mandate `textContent`.
4. **C-4:** Upvotes are enforced only in `localStorage`, and there is no server-side `question_upvotes` table.
5. **C-14:** Client-minted voter tokens allow unlimited vote stuffing. Issue tokens from the server via the PHP session, and document the limitation.
6. **C-41:** No deployment model: `localhost` URLs and QR codes do not work on phones. LAN IP, firewall and insecure-context issues.

**Fix next (High)**
- Contract and logic: C-1 (wrong example score), C-2 (zero votes shown as 100 and green), C-7 (soft delete promised but missing), C-8 and C-9 (no token on questions, students cannot obtain `session_id`), C-25 (topic/session mismatch).
- Security: C-15 (anonymity overstated, cross-lecture linkage), C-16 (no rate limiting), C-17 (no CSRF), C-21 (ended-session enforcement on all endpoints).
- Features: C-26 (QR approach), C-27 (no student polling), C-28 (no error states).
- Document: C-45 (no directory structure), C-48 (no acceptance criteria), C-49 (no personas, flows or screens).

**Then (Medium and Low):** data model additions and indexes (C-33 to C-39); measurable non-functional targets and load (C-40, C-42); accessibility (C-43); the technology mapping table (C-46); API conventions (C-47); scope, assumptions, risks, metrics and milestones (C-50, C-51); terminology clean-up (C-13, C-52).
