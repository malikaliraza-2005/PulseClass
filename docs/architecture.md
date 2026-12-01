# Architecture

The goal is not a perfect architecture but an **explicit** one: every structural decision is written down here, and the reasons behind the key ones are in [decisions/](decisions/).

## 1. Stack and constraints

| Layer | Choice |
| --- | --- |
| Server | XAMPP: Apache 2.4, **PHP 8.1 or later** (8.2 recommended), MariaDB 10.4+ or MySQL 8.0+ |
| Front end | HTML5, CSS3, vanilla JavaScript (ES2017: `fetch`, `async/await`, `const/let`; no modules, bundlers or transpilers) |
| UI framework | Bootstrap **5.3.x** (CSS plus `bootstrap.bundle.min.js`), **stored locally** in `assets/vendor/bootstrap/` |
| Approved third-party script | `assets/vendor/qrcode.min.js` (qrcodejs, MIT licence, dependency-free). This is the **only** third-party script besides Bootstrap. |
| Not allowed | PHP or JS frameworks, Composer packages, Node or npm build steps, jQuery, external APIs or CDNs at runtime |

See [ADR-0001](decisions/0001-vanilla-stack-no-frameworks.md) and [ADR-0007](decisions/0007-vendored-assets-offline.md).

## 2. Technology Mapping (grading reference)

| Technology | Responsible for | Where | Visible evidence for the evaluator |
| --- | --- | --- | --- |
| **HTML5** | Page structure and native form validation | All `.php` pages | Semantic `header`/`nav`/`main`/`section`/`footer`; forms using `required`, `maxlength`, `minlength`, `pattern`, `type="email"`, `type="password"`; `data-*` attributes that pass IDs to JS; `aria-pressed` and `aria-live`; `<meta name="viewport">`; `<meta name="csrf-token">` |
| **CSS3** (custom) | Visual identity beyond Bootstrap: band colours, motion, responsive and print layouts | `assets/css/style.css` (required, loaded on every page after Bootstrap) | The required CSS deliverables in §3 |
| **Bootstrap 5** | Layout grid and UI components | All pages | `container`/`row`/`col-*`, `navbar`, `card`, `progress`/`progress-bar` with `bg-success`/`bg-warning`/`bg-danger`/`bg-secondary`, `btn-group` and `btn-lg`, `list-group`, `badge`, `collapse` ("Answered (n)"), `modal` (end-lecture confirmation), `toast`, `alert`, `table`, `spinner-border`, form validation classes (`was-validated`, `is-invalid`, `invalid-feedback`) |
| **JavaScript** | Everything asynchronous and dynamic in the browser | `assets/js/*.js` | A `fetch` wrapper (`api.js`) handling JSON, the CSRF header and error codes; `setTimeout` polling chains (2.5 s / 5 s); DOM rendering with `createElement` + `textContent`; no `localStorage` (votes and upvotes are restored by the server); live character counter; "Add topic" / "Remove topic" fields (3–6); QR rendering; Bootstrap toast and modal driven through the JS API; client-side form validation |
| **PHP 8** | Server-rendered pages, the JSON API, security and business logic | `*.php`, `includes/`, `api/` | Sessions and cookie hardening; PDO prepared statements; `password_hash`/`password_verify`; `random_int` (PIN) and `random_bytes` (voter and CSRF tokens); `htmlspecialchars` in views; shared `header.php`/`footer.php` includes; JSON input and output helpers; score and band computation; summary computation |
| **MySQL** | Persistence and integrity | `sql/schema.sql`, queries in PHP | 6 InnoDB tables with foreign keys, `UNIQUE` constraints and `ENUM`s; upsert (`ON DUPLICATE KEY UPDATE`); `INSERT IGNORE`; a `LEFT JOIN` + `SUM`/`COUNT` aggregate; transactions |

## 3. Required custom CSS deliverables (`assets/css/style.css`)

| # | Deliverable | Where it shows | Priority |
| --- | --- | --- | --- |
| CSS-1 | `:root` custom properties for the four band colours (`--pc-good`, `--pc-watch`, `--pc-attention`, `--pc-none`), used for the topic-card accent border and the summary band labels | Confusion Map, summary | [M] |
| CSS-2 | `transition` on progress-bar `width` and `background-color`, so the bars animate on every poll | Confusion Map | [M] |
| CSS-3 | `@keyframes` pulse animation on topic cards in the "Needs attention" band, switched off under `@media (prefers-reduced-motion: reduce)` | Confusion Map | [M] |
| CSS-4 | A mobile-first media query: vote buttons stack full-width below 576 px and sit side by side from 576 px up; `min-height: 48px` on vote buttons | Student page | [M] |
| CSS-5 | `@media print` for the summary: hide the navbar and buttons, print black on white, `break-inside: avoid` on tables and cards | Summary | [M] |
| CSS-6 | PIN typography: a large monospace PIN on the live page (`font-size: clamp(...)`, `letter-spacing`), and `text-transform: uppercase` on the PIN input | Live page, index | [S] |

All custom classes and variables use the `pc-` prefix, so they never collide with Bootstrap. The colours, typography, spacing and every screen layout are specified in [design.md](design.md). Bootstrap is themed only through its CSS variables, because the project has no Sass build.

## 4. Application structure

```
pulseclass/
├── config.php                 # DB_HOST/DB_NAME/DB_USER/DB_PASS, APP_BASE_PATH ('/pulseclass'),
│                              # APP_TIMEZONE ('Asia/Karachi'), DB_TIME_ZONE ('+05:00'),
│                              # APP_PUBLIC_URL ('' on the LAN; SEO-5 to SEO-7)
├── config.example.php         # Committed template; config.php itself is git-ignored
├── robots.txt  .htaccess      # SEO-4, SEO-9, no directory listing (owned by the SEO Specialist)
├── sitemap.php                # SEO-5, only active when APP_PUBLIC_URL is set
├── favicon.svg  favicon.ico   # "P" mark; theme-color #1E4FB5
├── index.php                  # Student PIN entry (the only indexable page)
├── join.php                   # Student lecture page (?code=)
├── includes/                  # .htaccess: Require all denied (never served directly)
│   ├── init.php               # Loads config, db.php and functions.php; display_errors off for every request;
│   │                          # buffers all output (ob_start); timezone; session params with the nocache
│   │                          # limiter (no-store); session_start(). Pages: a generic 500 page on exceptions
│   │                          # and fatal errors. If IS_API: X-Robots-Tag: noindex, warnings → exceptions,
│   │                          # JSON exception handler, and a shutdown handler for fatal errors
│   ├── db.php                 # db(): PDO factory (SEC-1) + SET time_zone = DB_TIME_ZONE and the strict
│   │                          # DB_SQL_MODE for this connection (ADR-0010)
│   ├── auth.php               # current_instructor(), require_login(), redirect_if_logged_in(),
│   │                          # login_instructor(), logout_instructor(),
│   │                          # csrf_field(), csrf_check(), error_page(), forbidden_page(), require_owner(),
│   │                          # issue_voter_token() (join.php only), voter_token($lectureId),
│   │                          # require_joined() (API: 403 NOT_JOINED), require_active_lecture() (API: 410)
│   ├── functions.php          # e(), json_ok(), json_error() (both via json_send()), read_json_body(),
│   │                          # require_method(), asset_version(), redirect(), discard_output(), is_post(),
│   │                          # post_string(), clean_text(), is_readable_text(), normalize_email(),
│   │                          # generate_code(), request_host(), is_localhost_request(), join_url(),
│   │                          # positive_int(), VOTE_LEVELS, compute_score(), band_for(), overall_score(),
│   │                          # reteach_topics()
│   ├── seo.php                # seo_head($meta, $rootPath): title, description, robots, canonical, OG, JSON-LD,
│   │                          # favicon, theme-color. Loaded by header.php, never by API files
│   ├── header.php             # <head> (Bootstrap + style.css + seo_head()), skip link, header;
│   │                          # the instructor navbar (name + Log out form) when $instructor is set;
│   │                          # End lecture in that navbar on the live page ($showEndLecture)
│   ├── lectures.php           # lecture_id_param(), lecture_topics(), collation_duplicates(), find_lecture(),
│   │                          # topic_stats(), active_voters(), voter_votes(), lecture_questions(),
│   │                          # voter_upvoted_ids(), question_status_counts();
│   │                          # LONG_TOPIC_NAME, QUESTION_LIST_LIMIT, QUESTION_MAX_CHARS, QUESTION_WARN_CHARS
│   ├── end_modal.php          # The End-lecture modal (form to end.php), shared by live.php and dashboard.php
│   └── footer.php             # Anonymity note (student pages), toast container, Bootstrap bundle,
│                              # vendor scripts, api.js, page scripts
├── instructor/
│   ├── register.php  login.php  logout.php  dashboard.php
│   └── create.php    live.php   end.php     summary.php
├── api/                       # JSON only; each file starts with define('IS_API', true);
│   ├── .htaccess              # Rewrites any missing path to not_found.php
│   ├── not_found.php          # Always 404 NOT_FOUND (JSON)
│   ├── submit_feedback.php  submit_question.php  upvote_question.php
│   └── get_questions.php    get_live_stats.php   moderate_question.php
├── assets/
│   ├── css/style.css          # Required custom CSS (§3)
│   ├── img/og-image.png       # 1200×627 social preview (SEO-7); rendered from HTML in headless Chrome (no GD)
│   ├── js/
│   │   ├── api.js             # apiRequest(): fetch + JSON + CSRF header + error codes + 401 redirect; showToast()
│   │   ├── forms.js           # Client-side validation (form.pc-validate), password Show toggle,
│   │   │                      # PIN paste clean-up (data-pc-code); CSS shows the PIN in uppercase
│   │   ├── student.js         # Voting, questions, counter, upvotes, 5 s poll
│   │   ├── live.js            # 2.5 s poll, Confusion Map rendering, moderation, QR
│   │   ├── create.js          # Add/remove topic fields (3–6), duplicate-topic check
│   │   ├── dashboard.js       # Fills the end-lecture modal's hidden lecture_id and name line; focus to Keep running
│   │   └── summary.js         # The Print button (window.print())
│   └── vendor/
│       ├── bootstrap/css/bootstrap.min.css
│       ├── bootstrap/js/bootstrap.bundle.min.js
│       ├── fonts/             # Atkinson Next (variable) + Mono woff2, OFL-next.txt, OFL-mono.txt (ADR-0009)
│       └── qrcode.min.js
└── sql/                       # .htaccess: Require all denied
    ├── schema.sql
    └── seed.sql
```

View variables set by a page's logic block: `$pageTitle`, `$meta`, `$rootPath`, `$htmlClass`, `$pageScripts` (app JS in `assets/js/`), `$vendorScripts` (libraries in `assets/vendor/`, loaded before `api.js`), `$bodyData` (extra `data-*` attributes on `<body>`), `$preloadPinFont`, `$instructor` (shows the instructor navbar) and `$showAnonymityNote` (default true; instructor pages set false).

Pages link assets through the `$rootPath` view variable (`''` at the app root, `'../'` in `instructor/`), so no path contains `APP_BASE_PATH` (NFR-10). JavaScript finds the API through `<body data-api-base="api/">` on `join.php` and `<body data-api-base="../api/">` on instructor pages, so the paths are never hard-coded.

> **Location in this repository.** The application lives in `pulseclass/` at the repository root, so that it can be copied or symlinked into `C:\xampp\htdocs\pulseclass\`. The docs stay in `docs/`, outside the web root.

## 5. Module boundaries

| Layer | Files | May do | Must not do |
| --- | --- | --- | --- |
| **Config** | `config.php` | Define constants | Contain logic, or be referenced anywhere except `init.php` |
| **Bootstrap layer** | `includes/init.php` | Load config and includes; set the timezone, session name, save path and cookie params, and the error mode; install the error handlers; start the session | Output anything, except the plain-text 500 when `config.php` is missing and the handlers' error responses |
| **Data access** | `includes/db.php` | Create the single PDO via `db()` | Hold business rules |
| **Auth and guards** | `includes/auth.php` | Login, owner, CSRF, voter-token and active-lecture guards. Guards **terminate** the request (redirect for pages, `json_error` for API) | Render HTML beyond the minimal 403/404 page (`error_page()`) |
| **Lecture data** | `includes/lectures.php` | Shared lecture queries: `find_lecture()`, topics in order, the `lecture_id` parameter, collation duplicates, `topic_stats()` (scored), `active_voters()`, `voter_votes()`, `lecture_questions()`, `voter_upvoted_ids()`, the `LONG_TOPIC_NAME`, `QUESTION_MAX_CHARS` and `QUESTION_WARN_CHARS` constants | Output anything or touch `$_SESSION` |
| **Domain helpers** | `includes/functions.php` | Pure helpers: escaping, JSON I/O, text cleaning and `is_readable_text()`, code generation, scoring and bands | Touch `$_SESSION`, or echo outside the JSON helpers |
| **Pages** | `index.php`, `join.php`, `instructor/*.php` | Handle GET render and form POST → redirect (Post/Redirect/Get); include `header.php`/`footer.php` | Return JSON |
| **API** | `api/*.php` | Return the JSON envelope only; define `IS_API` before including `init.php` | Return HTML, redirect, or print warnings |
| **Front-end core** | `assets/js/api.js` | `apiRequest()` and `showToast()`, the only globals | Contain page-specific logic |
| **Front-end pages** | `assets/js/<page>.js` | One IIFE per file; read config from `data-*` attributes; render with `createElement`/`textContent` | Use `innerHTML` with user data, or hard-code paths, IDs or thresholds |
| **Styles** | `assets/css/style.css` | A **theme layer** at the top that sets Bootstrap's CSS variables (`--bs-*` on `:root` and component variables such as `.btn-primary { --bs-btn-bg: … }`) and, only where Bootstrap 5.3.9 hard-codes a value with no variable, the property itself on that Bootstrap selector (focus glows, input background, control heights, form-message size, the invalid-field icon), per [design.md §5](design.md#5-bootstrap-theming-layer); after it, custom CSS with the `pc-` prefix only | Override Bootstrap properties directly outside the theme layer (no ad hoc `margin`, `padding` or `display` rules on bare `.btn`, `.card` and so on) |

**Business rules live in PHP only.** Scores, bands, thresholds, ownership and validation are all decided on the server. JS only renders what the API returns, and its validation is just a convenience.

## 6. Request lifecycle

### 6.1 Page request (`instructor/live.php` as an example)
1. `require __DIR__ . '/../includes/init.php';` loads the config, starts the session and makes `db()` available.
2. A guard runs: `require_owner(db(), $lectureId)`. It redirects to `login.php` if the user is not logged in, ends with a 404 page if the lecture does not exist, or a 403 page if they are not the owner.
3. The page queries the data with prepared statements.
4. It sets `$pageTitle`, `$pageScripts`, `$meta` (robots, description; SEO-1 to SEO-3) and optionally `$htmlClass`, then includes `header.php`, the body markup (all output through `e()`) and `footer.php`.
5. Form POSTs check CSRF, validate, write, and then **redirect** (PRG). On a validation error they re-render the form with `is-invalid`.

### 6.2 API request (`api/submit_feedback.php` as an example)
1. `define('IS_API', true); require __DIR__ . '/../includes/init.php';` turns off `display_errors` and installs the JSON exception handler.
2. The checks run in this fixed order (see [api.md §1](api.md#1-conventions)):
   - **Student:** method → body/params → lecture exists → joined → lecture active → entity ownership → throttle.
   - **Instructor:** method → logged in → CSRF (POST only) → body/params → entity exists → owner.
3. Once `$_SESSION` has been read, the endpoint calls `session_write_close()` (NFR-9).
4. It does its work with prepared statements, using a transaction where two writes must agree.
5. It finishes with `json_ok($data)` or `json_error($http, $code, $message)`. Both helpers exit.

### 6.3 Polling (browser)
- The instructor's `live.js` polls `get_live_stats` every 2.5 s (Phase 4 D1), and the student's `student.js` polls `get_questions` every 5 s.
- Both use **`setTimeout` chaining**: the next poll is scheduled only after the current one settles, never with `setInterval`.
- Polling stops when the response says the lecture has ended.
- On a network error, the page shows one toast and keeps polling. See [ADR-0003](decisions/0003-polling-not-websockets.md).

## 7. Cross-cutting concerns

### 7.1 Authentication and authorization
| Concern | Mechanism |
| --- | --- |
| Instructor identity | `$_SESSION['instructor_id']`, set on login after `session_regenerate_id(true)`. `current_instructor()` looks the row up once per request (for the navbar name, passed to `header.php` as `$instructor`); if the row no longer exists, the login is dropped. A logged-in instructor who opens `login.php` or `register.php` is redirected to the dashboard. |
| Page guard | `require_login()` redirects to `login.php`. `require_owner($pdo, $lectureId)` additionally returns 404 for a missing lecture and 403 when `lectures.instructor_id` is someone else. |
| API guard | The same functions return JSON instead: 401 `UNAUTHENTICATED` or 403 `FORBIDDEN` (they check `IS_API`) |
| CSRF | `$_SESSION['csrf']` is created at login. Forms carry a hidden `csrf` field, and `fetch` sends the `X-CSRF-Token` header from `<meta name="csrf-token">`. Checked with `hash_equals`. |
| Student identity | `voter_token($lectureId)` reads `$_SESSION['voter_tokens'][$lectureId]`. If it is missing, the request gets 403 `NOT_JOINED`. Only `join.php` issues tokens. See [ADR-0002](decisions/0002-server-issued-voter-tokens.md). |

The only `$_SESSION` keys allowed are `instructor_id`, `csrf` and `voter_tokens` ([database.md §4](database.md#4-_session-keys)).

Pages are never cached: `init.php` sets `session_cache_limiter('nocache')`, so every response sends `Cache-Control: no-store` and Back after logout cannot show a logged-in page from the cache.

### 7.2 Error handling
- **API:** every error leaves through `json_error()` with a code from the fixed list in [api.md](api.md). Uncaught exceptions go to the JSON exception handler, which logs them and returns 500 `SERVER_ERROR`. The client never sees SQL, stack traces or file paths.
- **Pages:** all page output is buffered (`ob_start()` in `init.php`), so an error after output has started still gives the clean 500 page, and `redirect()` works after output. Validation errors re-render the form with Bootstrap validation classes. Auth failures redirect to login or show a 403 page; a missing lecture shows a 404 page. A duplicate-key error is recognised by MariaDB errno 1062 (`is_duplicate_key()`), never by SQLSTATE 23000 alone, which also covers foreign-key failures. Unexpected errors (uncaught exceptions and fatal errors) are logged and the user gets a self-contained HTTP 500 page, "Something went wrong", with no details. Warnings and notices are logged and never shown. Error display is off for every request, in `init.php` and in the root `.htaccess` (which also covers parse errors), and `zend.exception_ignore_args` is on, so no path, trace or argument reaches the browser.
- **JS:** `apiRequest()` turns every response into either data or a thrown error carrying the `code`. Page scripts branch on `code` and never on `message`. A 401 redirects to login.

### 7.3 Logging
- PHP `error_log()` only. On this XAMPP install it lands in `C:\xampp\apache\logs\error.log` (the `php.ini` log directory does not exist, so PHP falls back to Apache's log). No custom log files.
- Log exceptions and unexpected states. **Never log voter tokens, passwords, CSRF tokens or question text.** The API exception handler replaces any 64-hex value in a message with `[redacted]` (a PDO duplicate-key message can contain a voter token) and caps the message at 500 characters.
- There is no request or analytics logging (keeps to the anonymity promise; Apache's access log is outside scope, A5).

### 7.4 Configuration
- `config.php` is the single place for the DB credentials, `APP_BASE_PATH`, `APP_TIMEZONE`, `DB_TIME_ZONE` and `APP_PUBLIC_URL`.
- `APP_PUBLIC_URL` is the absolute public origin plus base path (for example `https://pulseclass.example.org`), with no trailing slash. It is `''` on the LAN, which turns off the canonical link, `og:url` and the sitemap (SEO-5 to SEO-7).
- `init.php` calls `date_default_timezone_set(APP_TIMEZONE)`, and `db()` runs `SET time_zone = DB_TIME_ZONE`, because XAMPP's MariaDB has no named-timezone tables. The same statement sets a strict `sql_mode` (`DB_SQL_MODE`) for the app's connection only ([ADR-0010](decisions/0010-strict-sql-mode-per-connection.md)).
- `init.php` starts the session for every page. An API request without the `PULSECLASS` cookie, and an entry file that defines `NO_SESSION` (`sitemap.php`), get no session (an empty `$_SESSION`), so no session file is created for them (SEC-7-3).
- `config.php` holds no secrets other than the local DB password. XAMPP's default is `root` with an empty password, which is acceptable for a lab demo.

### 7.5 Escaping (XSS)
User text is stored raw (trimmed). It is escaped **at output**: by `e()` (`htmlspecialchars((string) ($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`, so null gives `''` and invalid UTF-8 becomes U+FFFD) in PHP, and by `textContent` in JS. See [ADR-0006](decisions/0006-store-raw-escape-on-output.md).

## 8. Security

All controls below are **[M]**. Each is cheap and can be demonstrated at the viva.

| ID | Requirement |
| --- | --- |
| SEC-1 | **PDO only.** `includes/db.php` creates one PDO per request with `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `DEFAULT_FETCH_MODE=FETCH_ASSOC` and charset `utf8mb4`. All queries with any variable input use prepared statements. String interpolation into SQL is forbidden. |
| SEC-2 | **Ownership on every instructor resource.** `require_owner($pdo, $lectureId)` is called by `live.php`, `end.php`, `summary.php` and `get_live_stats.php`. `moderate_question.php` does the same check through the question's lecture. The response is 401 if not logged in and 403 if not the owner (TC-13). |
| SEC-3 | **CSRF.** The `$_SESSION['csrf']` token is created at login. Forms carry it as `<input type="hidden" name="csrf">`. `fetch` POSTs send it as an `X-CSRF-Token` header, read from `<meta name="csrf-token">`. It is checked with `hash_equals`. Every state change uses POST. |
| SEC-4 | **Session hardening.** Before `session_start()`: set `session.use_strict_mode=1`; use the session name `PULSECLASS` and a dedicated save path, `sys_get_temp_dir()/pulseclass_sessions` (other XAMPP apps' 24-minute garbage collection must not delete PulseClass sessions; if the directory cannot be created, log it and fall back to the default); then call `session_set_cookie_params(['lifetime'=>0, 'path'=>APP_BASE_PATH.'/', 'httponly'=>true, 'samesite'=>'Lax'])`. Call `session_regenerate_id(true)` on login. Set `session.gc_maxlifetime` to 14400 (4 h), so a long lecture does not lose its voter tokens. Polling also keeps the session active. The `secure` flag is not set, because the demo runs on plain HTTP. |
| SEC-5 | **Passwords.** Use `password_hash(PASSWORD_DEFAULT)` and `password_verify`. Passwords must be 8 or more characters and at most 72 bytes (bcrypt ignores the rest, so longer ones are rejected with a message). Emails are cleaned and lowercased (`normalize_email()`) before they are stored or looked up. User text goes through `clean_text()`: invalid UTF-8 is treated as empty, and Unicode spaces are trimmed. A password containing a NUL byte is rejected (bcrypt would stop at it). Login failures show one generic message, and an unknown email still runs one `password_hash` at the current default cost, so it takes as long as a wrong password (real hashes are upgraded to the default cost on login). Every response sends `X-Frame-Options: DENY` (root `.htaccess`). `password_needs_rehash` upgrades old hashes on login. **Accepted risk:** login and register carry no CSRF token (the token is created at login, and no extra session key is allowed), so a forged login form is possible; on a LAN demo this is low risk. |
| SEC-6 | **XSS.** Store user text raw (trimmed). PHP views escape output with `htmlspecialchars(…, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` through an `e()` helper. **JavaScript renders all user data with `textContent` or `createElement`. Using `innerHTML` with user data is forbidden.** All API responses use a JSON content type. Test: `<img src=x onerror=alert(1)>` displays literally on both the student and instructor pages (TC-10). |
| SEC-7 | **Server-issued voter tokens.** Tokens come from `bin2hex(random_bytes(32))`, one per lecture, stored only in `$_SESSION['voter_tokens']` and in DB rows. They are never accepted from the client, never returned and never displayed. |
| SEC-8 | **Lecture-state enforcement.** `require_active_lecture()` runs on all three student write endpoints and returns 410 `LECTURE_ENDED`. Topic and question IDs are validated against the lecture (FR-3.4, FR-4.4). |
| SEC-9 | **Abuse limits.** Questions: 200 characters or fewer, not empty, at most 1 per token per 30 s. Upvotes: at most 1 per token per question, enforced by the DB primary key. Votes: one row per token per topic, enforced by a DB unique key. |
| SEC-10 | **Error hygiene.** Exceptions are caught by an API-wide handler and logged with `error_log`, and the client receives 500 `SERVER_ERROR`. SQL, stack traces and file paths are never sent to the client. |

**Deliberately not adopted (lab scope):** HTTPS and the `secure` cookie flag, CSP headers, login lockout, idle timeout, and request-rate caps on votes. Votes are idempotent, so rate caps add nothing.

### 8.1 Anonymity statement

> PulseClass never asks students for a name, email or student ID. Its database stores no names, emails or IP addresses for students. Each student's browser gets a random code for each lecture. That code is kept on the server, and no screen or API shows it to anyone, including the instructor.

The statement is honest about its limits:
1. **One lecture's activity is linked.** Within one lecture, the same random code is attached to a student's votes, questions and upvotes. Someone with direct database access could see that "the same anonymous person" asked a question and voted Lost, but not who that person is. Codes are different in every lecture, so activity cannot be linked across lectures.
2. **Apache logs are outside the app.** Apache's access log, which the application does not control, records IP addresses and request times. Apache's error log, where PHP writes the app's `error_log` lines, also prefixes each line with the client IP. A person with server access could try to correlate those times with database rows. PulseClass does not do this.
3. **One person can vote more than once.** One person using several devices or browsers counts as several voters (Risk R1).

## 9. Testing strategy

- **Manual, scripted acceptance tests** (TC-01 to TC-16 in [testing.md](testing.md)) are the definition of done. There is no automated test framework, because the stack excludes Composer and npm.
- **The worked score examples** in [requirements.md §3.4](requirements.md#34-worked-examples-these-are-acceptance-tests-tc-05) double as unit checks: `compute_score()` and `overall_score()` must reproduce every row. A throwaway `php -r` check is allowed during development, but must not be committed into the web root.
- **Crafted requests** (DevTools `fetch`) cover the security tests: ownership, CSRF, not joined, cross-lecture IDs and ended lectures.
- **A self-review checklist** runs after each slice ([implementation-plan.md](implementation-plan.md#self-review-checklist-run-after-every-slice)).
