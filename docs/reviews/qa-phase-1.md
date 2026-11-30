# QA report: Phase 1 (P1-9)

Date: 2026-12-01 · Tester: QA Tester agent · Branch: `phase-1/foundation` · Scope: Gate 1 for slice S0 (schema and seed, the shared PHP layer, the smoke page, the API error envelope, access rules, SEO-4 and SEO-9, timezone).

**Environment:** XAMPP 8.2.12 on Windows 11: Apache 2.4.58, PHP 8.2.12 (Apache module and CLI), MariaDB 10.4.32. The app is served through the junction `C:\xampp\htdocs\pulseclass` → repo `pulseclass/`. Headless Chrome was driven over CDP (`cdp_smoke.mjs`, port 9340). Temporary probes were `pulseclass/api/_probe_qa_*.php`; all were deleted at the end (§5).

**Result: 24 Pass, 1 Fail (Low), 2 N/A.** No Critical, High or Medium findings.

## 1. Results

| # | Case | Steps | Expected | Actual | Result |
| --- | --- | --- | --- | --- | --- |
| 1a | Fresh import | `DROP DATABASE pulse_class_db`; `mysql -u root --show-warnings -v < sql/schema.sql`, then the same for `seed.sql` | Exit code 0, with no errors or warnings | Both imports exited with code 0. A grep for `warning` or `error` in the verbose output found nothing. | Pass |
| 1b | Tables | `SHOW TABLES`, plus `information_schema` | 6 tables, InnoDB, utf8mb4 | `feedback, instructors, lectures, question_upvotes, questions, topics`: all InnoDB with `utf8mb4_unicode_ci`. The DB default is `utf8mb4` / `utf8mb4_unicode_ci`. | Pass |
| 1c | Seed data | Row counts; `SELECT … FROM lectures`; `topics ORDER BY id` | 1 / 1 / 3 / 0 / 0 / 0; code `K7QM3X`; topics in seed order | instructors 1, lectures 1, topics 3, feedback 0, questions 0, question_upvotes 0. The lecture is id 1, `K7QM3X`, `active`, with `ended_at` NULL. Topics: 1 PHP PDO Database Connection, 2 SQL Injection Prevention, 3 Password Hashing. | Pass |
| 1d | SQL files match the docs | Diff the `database.md` §3 and §5 code blocks against `sql/schema.sql` and `sql/seed.sql` | Identical | Both diffs are empty. | Pass |
| 1e | Second import without dropping | Run both imports again; then run `seed.sql` again with `--force` | Fails loudly; the data is unchanged | schema: `ERROR 1050 (42S01) at line 8: Table 'instructors' already exists`, exit code 1. seed: `ERROR 1062 … Duplicate entry 'demo@pulseclass.test' for key 'uq_instructors_email'`, exit code 1. With `--force`, every INSERT fails on a unique key (`uq_instructors_email`, `uq_lectures_code`, `uq_topics_lecture_name`). Counts stay 1 / 1 / 3. | Pass |
| 2 | Demo login hash | A PHP script reads the hash from the DB and calls `password_verify` | `true` | `password_verify('Demo@1234', $h)` returns `true`, and `'demo@1234'` returns `false`. The hash is bcrypt, cost 10. | Pass |
| 3 | `php -l` | Lint every `*.php` under `pulseclass/`, excluding `assets/vendor` | No syntax errors | 10 files: `_smoke.php`, `config.php`, `config.example.php`, `api/not_found.php`, and `includes/{db,footer,functions,header,init,seo}.php`. All report "No syntax errors detected". | Pass |
| 4a | Smoke page, server output | `curl /pulseclass/_smoke.php`; grep for notice, warning, deprecated, fatal or `<b>`. Render it again through the CLI with `error_reporting=-1` and `display_errors=1` | No PHP messages | HTTP 200, `text/html; charset=UTF-8`. The grep found nothing. The E_ALL render is identical to Apache's output (apart from `?v=`). This matters because Apache's `error_reporting` is 22527, which hides E_DEPRECATED. | Pass |
| 4b | Smoke page in a browser | Headless Chrome via CDP: console, Log, `Runtime.exceptionThrown`, `Network.loadingFailed` | No console errors or warnings, and no failed requests | `problems: []`. 9 requests, all 200: the page, `style.css?v=…`, `api.js?v=…`, Bootstrap CSS and JS, both woff2 fonts, `favicon.svg`, and an inline data-URI SVG. The toast button showed "Question posted" (radius 8 px, 16 px text). At 360 px there is no horizontal overflow. | Pass |
| 4c | Theme, fonts, SEO head | Check the computed styles and the head markup | Bootstrap, the theme layer, both Atkinson fonts, and a title "… \| PulseClass", robots, theme-color and favicon | `document.fonts`: "Atkinson Hyperlegible Next 200 800 loaded" and "Atkinson Hyperlegible Mono 600 loaded". The body font is Atkinson Next on background `rgb(242,244,247)`. `.btn-primary` is `rgb(30,79,181)` at weight 600. `.pc-font-pin` uses Atkinson Mono. The focus ring is a 3 px solid `rgb(30,79,181)`. `style.css` has 33 `--bs-` theme variables. Head: `<title>Smoke test \| PulseClass</title>`, `robots noindex,nofollow`, `theme-color #1E4FB5`, `favicon.svg` (svg+xml) and `favicon.ico` 32×32, and a woff2 preload with `crossorigin`. Scripts are `defer`. `font-display: swap` is on both `@font-face` rules. | Pass |
| 5a | Unknown API paths | GET `api/missing.php`, `api/`, `api/a/b.json`, `api/not_found.php`; POST `api/missing.php` | JSON 404 `NOT_FOUND`, `application/json`, `X-Robots-Tag: noindex` | All 5 return `404`, `Content-Type: application/json; charset=utf-8`, `X-Robots-Tag: noindex`, and the body `{"status":"error","code":"NOT_FOUND","message":"The requested endpoint does not exist."}`. | Pass |
| 5b | Runtime errors in an API file | Probes that echo stray text first and then throw `RuntimeException`, read an undefined array key (warning), exhaust memory (fatal), or call an undefined function | JSON 500 `SERVER_ERROR`, with no stray output | All 4 return 500 with JSON and `X-Robots-Tag`. The body is exactly 92 bytes (the bare envelope), so the stray echo was discarded. The error log has a `PulseClass API …` line for each, and the 64-hex token in the exception message is logged as `[redacted]`. | Pass |
| 5c | Bad JSON body | POST `{bad json`, an empty body, `[1,2]`, `"str"`, `null`; also a valid `{"a":1}` | 400 `INVALID_INPUT` for the bad bodies; 200 for the object | The 5 bad bodies return 400 `INVALID_INPUT` ("The request body is empty." or "…must be a JSON object."). `{"a":1}` returns 200 `{"status":"success","data":{"keys":["a"]}}`. | Pass |
| 5d | Wrong method | GET and PUT to a probe that calls `require_method('POST')` | 405 with `Allow` | Both return 405 `METHOD_NOT_ALLOWED` with the header `Allow: POST`. | Pass |
| 5e | Known Low items | GET `/pulseclass/api` (no slash); GET `/pulseclass/api/.htaccess` | As documented: an Apache HTML 301 and an HTML 403, with no data exposed | `301 Moved Permanently`, `Location: http://localhost/pulseclass/api/`, `text/html; charset=iso-8859-1`. `.htaccess` returns `403 Forbidden` as HTML (298 bytes) and does not show its contents. Both match the integration log. | Pass |
| 5f | Parse error in an API entry file (extra) | A probe whose own source has a syntax error after the `init.php` line | api.md §1: a fatal error in an API file returns JSON 500 | **HTTP 200, `text/html`, body `<b>Parse error</b>: syntax error … in <b>C:\Users\offic\Projects\WEB LAB OEL\pulseclass\api\_probe_qa_parse_entry.php</b> on line <b>4</b>`.** A parse error in an *included* file after `init.php` does return JSON 500. See QA-1-1. | **Fail** (Low) |
| 6a | Denied folders | GET `sql/schema.sql`, `sql/seed.sql`, `sql/`, `includes/init.php`, `includes/`, `includes/.htaccess`, `assets/`, `assets/css/`, `assets/vendor/`, `api/../sql/schema.sql` | 403 | All return 403. Windows bypass variants also return 403: `SQL/schema.sql`, `Sql/Schema.SQL`, `sql/schema.sql.`, `sql/schema.sql%20`, `INCLUDES/init.php`, `includes/init.php::$DATA`, `includes/db.php.`. `sql~1/schema.sql` returns 404. | Pass |
| 6b | `config.php` | GET `/pulseclass/config.php`; also `config.example.php` | Empty body, not source | Both return 200 with `Content-Length: 0`. | Pass |
| 7a | robots.txt (SEO-4) | GET `/pulseclass/robots.txt` | `Disallow: {APP_BASE_PATH}/api/`, and noindex pages not blocked | `User-agent: *` / `Disallow: /pulseclass/api/`, plus comments. Nothing else is disallowed. | Pass |
| 7b | gzip (SEO-9) | Request CSS, JS, SVG, txt and PHP with `Accept-Encoding: gzip` | `Content-Encoding: gzip` | gzip on `style.css`, `api.js`, Bootstrap CSS and JS, `qrcode.min.js`, `favicon.svg`, `robots.txt`, `_smoke.php` and the API JSON, all with `Vary: Accept-Encoding`. woff2 and ico are not gzipped, as intended. | Pass |
| 7c | Long cache (SEO-9) | Read `Cache-Control` on vendor and versioned assets | Long-lived | Vendor (CSS, JS, fonts, qrcode): `public, max-age=31536000, immutable`. `style.css?v=…` and `api.js?v=…`: `public, max-age=31536000`. Favicons: `public, max-age=604800`. | Pass |
| 7d | PHP not long-cached | `Cache-Control` on `_smoke.php`, API responses and `config.php` | No long cache | Session pages and the API send `no-store, no-cache, must-revalidate` (PHP session cache limiter). `config.php` gets the `.htaccess` floor `no-cache, must-revalidate`. | Pass |
| 7e | `?v=` equals filemtime | `php -r 'echo filemtime(…)'` for both assets (repo path and junction path), compared with the page markup | Equal | `style.css`: filemtime 1796072621 = `?v=1796072621`. `api.js`: 1796072521 = `?v=1796072521`. The repo and junction values agree. | Pass |
| 8 | Timezone | A probe returns `@@session.time_zone`, `NOW()` and PHP `date()` | `+05:00`; the DB and PHP clocks agree | `{"db_tz":"+05:00","db_now":"2026-12-01 02:08:53","php_now":"2026-12-01 02:08:53","php_tz":"Asia/Karachi","utc_now":"2026-11-30 21:08:53"}`: the same second, UTC+5. | Pass |
| 9a | TC-06 Live update | n/a | n/a | Belongs to Phase 4 (S4). No endpoints exist yet. | N/A |
| 9b | TC-07 Re-vote | n/a | n/a | Belongs to Phase 4 (S4). | N/A |

## 2. Bugs

| ID | Severity | Finding | Reproduction | Evidence | Owner |
| --- | --- | --- | --- | --- | --- |
| QA-1-1 | Low | **A parse error in an API entry file returns HTML, not JSON.** PHP compiles the whole entry file before any line runs, so `init.php` never sets `display_errors=0` and never registers its shutdown handler. XAMPP's `php.ini` has `display_errors=STDOUT`, so Apache sends PHP's HTML "Parse error" message with status **200**, including the absolute file path. This contradicts api.md §1 ("A PHP fatal error in an API file still returns 500 `SERVER_ERROR` as JSON"). A parse error in a file included *after* `init.php` is handled correctly (JSON 500). The `php -l` step in every slice mitigates this, which is why it is Low. | 1. Create `pulseclass/api/_probe_x.php` with `<?php define('IS_API', true); require __DIR__ . '/../includes/init.php'; $x = ;`. 2. `curl -i http://localhost/pulseclass/api/_probe_x.php`. 3. Delete the probe. | `HTTP/1.1 200 OK`, `Content-Type: text/html; charset=UTF-8`, body `<br /><b>Parse error</b>: syntax error, unexpected token ";" in <b>C:\Users\offic\Projects\WEB LAB OEL\pulseclass\api\_probe_qa_parse_entry.php</b> on line <b>4</b>`. | SEO Specialist (`api/.htaccess`). One possible fix is `<IfModule mod_php.c> php_flag display_errors off </IfModule>` in `api/.htaccess`, which still gives a blank 500 rather than JSON. Otherwise, change the api.md §1 wording to "runtime fatal errors" and rely on `php -l`. This is the owner's call. |

## 3. Observations (not defects)

- **O-1.** Apache's PHP `error_reporting` is 22527 (E_ALL without E_DEPRECATED or E_STRICT), so deprecations would never appear in page HTML. Case 4a therefore also rendered the page through the CLI with E_ALL. Future QA should keep doing this.
- **O-2.** Every API response, including the 404 from `not_found.php`, starts a session and sends `Set-Cookie: PHPSESSID`. This matches `init.php` as designed. Worth remembering for NFR-9 (`session_write_close()`) in Phase 4.
- **O-3.** Responses expose `Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12` and `X-Powered-By: PHP/8.2.12`. This comes from the environment (`ServerTokens` and `expose_php`). It is for the Security Reviewer and the Phase 7 hardening pass.
- **O-4.** The memory-exhaustion fatal response used an `HTTP/1.0 500` status line (the others use `HTTP/1.1`). The status, headers and body are correct, so this is harmless.
- **O-5.** `/pulseclass/` returns 403 because there is no `index.php` yet and `Options -Indexes` applies. This is expected until Phase 3.
- **O-6.** The caching rule matches by path, so an *unversioned* `assets/css/style.css` is also cached for a year. This is safe while every page builds asset URLs through `header.php` and `footer.php`. A hard-coded asset URL would be served stale.
- **O-7.** Test interference: the Security Reviewer's `_probe_sec_dup.php` was writing to `instructors` (inside a rolled-back transaction) while this QA run was in progress. The row counts were not affected, but InnoDB AUTO_INCREMENT does not roll back. The database was dropped and re-imported at the end of this run (§5). The `_probe_sec_*` files are not QA's and were left in place for their owner to remove.

## 4. Gate 1 checklist

| Criterion | Status | Evidence |
| --- | --- | --- |
| `schema.sql` and `seed.sql` import into a fresh database with no errors | **Pass** | Cases 1a–1e |
| The smoke page renders with Bootstrap, the theme layer, Atkinson fonts and the SEO head, and shows no PHP notices or console errors | **Pass** | Cases 4a–4c |
| The demo login hash in the seed verifies | **Pass** | Case 2 |
| No open Critical or High review findings | **Pass for QA** (no Critical or High). **Pending** for the Code, Security and UI reviews: `code-`, `security-` and `ui-phase-1.md` did not exist when this report was written. | §2 |
| Docs synced, and the owner approves | **Pending.** This is the Lead's and owner's call. QA-1-1 needs either a fix or an api.md §1 wording change. | — |

## 5. Clean-up

- All QA probes were deleted: `_probe_qa_{exception,warning,fatal,undefined_fn,body,tz,parse_entry,parse_include}.php` and `_probe_qa_broken_inc.txt`. `find pulseclass -name "_probe_qa*"` returns nothing, and `GET api/_probe_qa_tz.php` now returns the JSON 404.
- `pulse_class_db` was dropped and re-imported from `schema.sql` and `seed.sql` as the final step. The counts were verified as 1 / 1 / 3 / 0 / 0 / 0.
- Scratch evidence (import logs, smoke HTML, CDP report and screenshots) is outside the repo, in the session scratchpad `qa/` folder.

## Regression (round 2)

Date: 2026-12-01 · Commit under test: `d8b8b12` ("Phase 1: fix review round 1 findings") · Same environment and tools as round 1. Following the new section at the end of [testing.md](../testing.md), "no notices" is now proved by watching `C:\xampp\apache\logs\error.log` for new lines, because error display is off. A CLI render with E_ALL was kept as an extra check.

**Result: 25 Pass, 0 Fail, 2 N/A. QA-1-1 is fixed and verified.**

| # | Case | Actual (round 2) | Result |
| --- | --- | --- | --- |
| R-1 | Fresh import (1a) | DB dropped; `schema.sql` and `seed.sql` imported with `--show-warnings -v`. Both exit codes 0, and 0 lines matching warning or error. | Pass |
| R-2 | Tables and seed (1b–1d) | 6 tables, all InnoDB with `utf8mb4_unicode_ci`. Counts 1/1/3/0/0/0, code `K7QM3X`, topics in order: PHP PDO Database Connection / SQL Injection Prevention / Password Hashing. `sql/` is unchanged since round 1 (`git diff 13f3613 d8b8b12 -- pulseclass/sql` is empty), so it still matches `database.md`. | Pass |
| R-3 | Second import (1e) | schema: `ERROR 1050 … 'instructors' already exists`, exit code 1. seed: `ERROR 1062 … 'demo@pulseclass.test'`, exit code 1. With `--force`, all 3 INSERTs are rejected. Counts stay 1/1/3. | Pass |
| R-4 | Demo hash (2) | `password_verify('Demo@1234', <DB hash>)` returns `true`. | Pass |
| R-5 | `php -l` (3) | 10 app files (the same list as round 1): all report "No syntax errors detected". The Security Reviewer's untracked `_probe_sec_aparse.php` and `_probe_sec_pparse.php` fail on purpose and were excluded (see O-9). | Pass |
| R-6 | Smoke page notices (4a) | GET `_smoke.php`: 200. During the page load and the headless-browser run, `error.log` gained 0 `PHP Notice/Warning/Deprecated/Fatal` lines. Its only new line was another agent's 404 for a deleted `_probe_sec_pexc.php`. A CLI render with `error_reporting(-1)` and a catch-all error handler caught nothing (`error_get_last()` = null), and its output is identical to Apache's apart from `?v=`. | Pass |
| R-7 | Browser (4b) | CDP `problems: []`. 9 requests, all 200. The toast shows "Question posted" (radius 8 px). No overflow at 360 px. `#pc-toasts` (`aria-live="polite"`) is still the only live region, now after the footer. | Pass |
| R-8 | Theme, fonts, SEO head (4c) | Both Atkinson faces are `loaded`. The computed styles are the same as round 1 (Atkinson Next body, `.btn-primary` `rgb(30,79,181)` at weight 600, Mono PIN, 3 px focus ring). The title is "Smoke test \| PulseClass", with robots `noindex,nofollow`, `theme-color #1E4FB5`, both favicons and the woff2 preload with `crossorigin`. | Pass |
| R-9 | Unknown API paths (5a) | `api/missing.php`, `api/`, `api/a/b.json`, `api/not_found.php` and POST `api/missing.php` all return 404 JSON `NOT_FOUND` with `application/json; charset=utf-8` and `X-Robots-Tag: noindex`. | Pass |
| R-10 | API runtime errors (5b) | Exception, warning, memory fatal and undefined function (each echoing stray text first) all return 500 JSON `SERVER_ERROR`. The body is exactly 92 bytes. Each is logged, and the token is logged as `[redacted]`. | Pass |
| R-11 | Bad JSON body (5c) | `{bad json`, empty, `[1,2]`, `"str"` and `null` all return 400 `INVALID_INPUT`. `{"a":1}` returns 200 success. | Pass |
| R-12 | Wrong method (5d) | GET and PUT return 405 `METHOD_NOT_ALLOWED` with `Allow: POST`. | Pass |
| R-13 | Known Low items (5e) | `/pulseclass/api` gives an HTML 301 to `api/`, and `api/.htaccess` gives an HTML 403 (298 bytes). Unchanged, as documented. | Pass |
| R-14 | **QA-1-1 re-test** (5f) | Entry file with `$x = ;` after the `init.php` line: **`HTTP/1.0 500`, `Content-Length: 0`, `Connection: close`, empty body**, with no path and no `X-Powered-By`. `error.log` has `PHP Parse error: … _probe_qa_parse_entry.php on line 4`. A parse error in a file included after `init.php` still returns JSON 500 `SERVER_ERROR` (logged as `PulseClass API ParseError`). This matches the reworded `api.md` §1. | **Pass (fixed)** |
| R-15 | Page exception (new) | A page-mode probe (no `IS_API`) that echoes "PARTIAL" and then throws returns 500 `text/html` with the generic "Something went wrong \| PulseClass" page (`noindex,nofollow`). "PARTIAL" is discarded, and no path or message appears. Logged as `PulseClass page RuntimeException`. | Pass |
| R-16 | Page warning (new) | Reading an undefined key returns 200 with body `before\|\|after`. No warning text is shown. `error.log` has `PHP Warning: Undefined array key "missing"`. The `@`-suppressed read is not logged. | Pass |
| R-17 | Denied folders (6a) | `sql/`, `sql/schema.sql`, `sql/seed.sql`, `includes/`, `includes/init.php`, `includes/.htaccess`, `assets/`, `assets/css/`, `assets/vendor/`, `SQL/schema.sql`, `sql/schema.sql.` and `includes/init.php::$DATA` all return 403. | Pass |
| R-18 | `config.php` (6b) | `config.php` and `config.example.php` both return 200 with a 0-byte body. | Pass |
| R-19 | robots.txt (7a) | `User-agent: *` / `Disallow: /pulseclass/api/`. | Pass |
| R-20 | gzip (7b) | gzip on style.css, api.js, Bootstrap CSS and JS, qrcode, favicon.svg, robots.txt, `_smoke.php` and the API JSON. woff2 and ico are not compressed. | Pass |
| R-21 | Long cache (7c) | Vendor (CSS, JS, both fonts, qrcode): `public, max-age=31536000, immutable`. `style.css?v=` and `api.js?v=`: `public, max-age=31536000`. Favicons: `max-age=604800`. | Pass |
| R-22 | PHP not long-cached (7d) | `_smoke.php` and the API send `no-store, no-cache, must-revalidate`. `config.php` sends `no-cache, must-revalidate`. | Pass |
| R-23 | `?v=` equals filemtime (7e) | style.css: filemtime 1796073552 = `?v=1796073552`. api.js: 1796073586 = `?v=1796073586`. The repo and junction paths agree. Both files changed in `d8b8b12`, and the versions moved with them (round 1: 1796072621 and 1796072521). | Pass |
| R-24 | Timezone (8) | `db_tz "+05:00"`, `db_now` = `php_now` = `2026-12-01 02:26:08`, `php_tz Asia/Karachi`. | Pass |
| R-25 | Session and headers (new for the fixes) | `Set-Cookie: PULSECLASS=…; path=/pulseclass/; HttpOnly; SameSite=Lax` on the page and the API. No `PHPSESSID` is set. A counter probe with a cookie jar returned n = 1, 2, 3, so the session persists, with `session_name()` = `PULSECLASS` and save path `…\pulseclass_sessions`. A stray `PHPSESSID` cookie is ignored (n = 1). `X-Powered-By` is gone, and `X-Content-Type-Options: nosniff` is on the page, the API and the empty 500. | Pass |
| — | TC-06, TC-07 | Phase 4. | N/A |

### Round 2 observations

- **O-2 (update).** The cookie is now `PULSECLASS`. Every API response, including 404s, still starts a session, as designed.
- **O-3 (update).** `X-Powered-By` has been removed. `Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12` is still sent. That needs `ServerTokens Prod` in `httpd.conf`, which is environment-level; it is for Phase 7 hardening.
- **O-8 (new).** Page-mode error handling relies on XAMPP's `php.ini` `output_buffering=4096` (the CLI value is 0). Pages do not call `ob_start()`. So the generic 500 page replaces partial output only if less than about 4 KB has been sent. After that, headers are already sent, `$sendErrorPage` returns early, and the user gets a truncated page. Nothing leaks, because display is off. This is worth knowing for long pages such as `live.php` and `summary.php`. The Backend Developer could consider `ob_start()` for pages too. It is not a defect against the current docs.
- **O-9 (new).** At test time there were 11 untracked `_probe_sec_*` files from the Security Reviewer, in `pulseclass/` and `pulseclass/api/`. Two of them have intentional parse errors. Until they are removed, a blanket `php -l` over `pulseclass/` reports 2 errors, and those URLs are live on the server. They are not QA's to delete.

### Gate 1 checklist (round 2)

| Criterion | Status | Evidence |
| --- | --- | --- |
| `schema.sql` and `seed.sql` import into a fresh database with no errors | **Pass** | R-1 to R-3 |
| The smoke page renders with Bootstrap, the theme layer, Atkinson fonts and the SEO head, and shows no PHP notices or console errors | **Pass** | R-6 to R-8 (error.log watch and CDP) |
| The demo login hash in the seed verifies | **Pass** | R-4 |
| No open Critical or High review findings | **Pass** | QA has 0 open (QA-1-1 was Low and is now fixed, R-14). `security-phase-1.md` reports 0 Critical and 0 High. The phase log's round 1 totals are 0 Critical and 0 High across the code, security, UI and QA reviews. |
| Docs synced, and the owner approves | **Pending (owner)** | `api.md` §1 now describes the empty-500 parse-error case, which matches R-14. `testing.md` has the log-watch method used here. Owner approval is outstanding. |

### Round 2 clean-up

- QA probes created and deleted: `_probe_qa_{exception,warning,fatal,undefined_fn,body,tz,parse_entry,parse_include,page_exc,page_warn,session}.php` and `_probe_qa_broken_inc.txt`. `find pulseclass -name "_probe_qa*"` finds 0 files, and `api/_probe_qa_session.php` now returns 404.
- `pulse_class_db` was dropped and re-imported from `schema.sql` and `seed.sql` as the final step, and the counts were checked again (1/1/3/0/0/0, `K7QM3X`).
