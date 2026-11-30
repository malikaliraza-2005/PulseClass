# Security review: Phase 1 (Foundation)

| | |
| --- | --- |
| **Reviewer** | Security Reviewer (task P1-8, security part) |
| **Date** | 2026-12-01 |
| **Change reviewed** | `git diff main..phase-1/foundation` (26 files), tested live at `http://localhost/pulseclass/` (Apache 2.4.58, PHP 8.2.12, MariaDB on XAMPP) |
| **Scope** | SEC-1 (PDO), SEC-4 (session hardening), SEC-10 (error hygiene), the D2/D4 access controls, and the XSS safety of `e()`, `seo_head()` and `showToast()`. Auth, CSRF and voter tokens are later phases and are not counted as findings. |
| **Method** | Code reading, `curl -i` requests, and temporary probe files `pulseclass/api/_probe_sec_*.php` (16 in all). **Every probe file was deleted after testing.** `api/` now holds only `.htaccess` and `not_found.php`, a request for a former probe URL returns the JSON 404, and `git status` is clean. |

## Summary

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 1 | SEC-1-1 |
| Low | 7 | SEC-1-2 to SEC-1-8 |

The API error path is solid. Every exception, warning, notice, fatal error, timeout and include-time parse error that was forced through it came back as the clean 500 `SERVER_ERROR` envelope, and the log redaction of 64-hex values works. Session hardening matches SEC-4 exactly, and strict mode rejects forged IDs. `includes/` and `sql/` withstood every traversal, case and Windows-filename trick tried. `e()`, `seo_head()` and `showToast()` are XSS-safe.

The one Medium finding is outside the API handler. `display_errors=On` in XAMPP's `php.ini` is never turned off for **pages**, so page errors reach the browser with file paths, stack traces and function arguments. The same setting also makes a parse error in an API entry file come back as HTML.

## Requirement status

| Requirement | Status | Evidence |
| --- | --- | --- |
| **SEC-1** PDO only | **Pass** | `db()` uses one static PDO with `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `FETCH_ASSOC` and charset `utf8mb4` in the DSN. Read back at runtime: `pdo_errmode=2`, `pdo_emulate=0`, `pdo_fetch=2`, `@@character_set_connection=utf8mb4`. `SET time_zone = ?` is a bound prepared statement, not interpolated (`@@session.time_zone` = `+05:00`). The only query in Phase 1 is this one, and there is no `->query`, `->exec`, `mysqli` or string-built SQL. See also SEC-1-7 (sql_mode, defence in depth). |
| **SEC-4** Session hardening | **Pass** | `Set-Cookie: PHPSESSID=…; path=/pulseclass/; HttpOnly; SameSite=Lax`, with no `Expires` (a session cookie). Runtime values: `use_strict_mode=1`, `gc_maxlifetime=14400`, `use_only_cookies=1`, `use_trans_sid=0`, `cookie_secure=0` (accepted per architecture §8), `sid_length=26` × 5 bits (130 bits). A forged `PHPSESSID` and a `?PHPSESSID=` in the URL were both ignored, and a fresh ID was issued. A valid ID was reused without being reissued. `session_regenerate_id(true)` on login belongs to Phase 2. See SEC-1-5 (shared save path and GC). |
| **SEC-10** Error hygiene | **Pass for `api/`; fails on pages** | API: all 11 forced error types returned `500 {"status":"error","code":"SERVER_ERROR",…}` as `application/json`, stray output was discarded, and the details went only to the log, with 64-hex values redacted. The clause "SQL, stack traces and file paths are never sent to the client" **does not hold for pages**, or for a parse error in an API entry file (SEC-1-1). |
| D2 API 404 as JSON | **Pass**, with known gaps | Missing paths, sub-paths and directories under `api/` return the JSON 404. Apache HTML responses remain for `/api` (301), `api/.htaccess` (403, already known) and encoded `%2f`, `%5c` or `%00` paths (404, new, see SEC-1-4). The rewrite only ever targets `not_found.php`, so it cannot be used to reach other files. |
| D4 Access controls | **Pass** | Directory listing is off. `includes/` and `sql/` return 403 to every variant tried (see the table below). |
| XSS: `e()`, `seo_head`, `showToast` | **Pass** | See the XSS section below. |

## Findings

### SEC-1-1: Pages (and API entry-file parse errors) send PHP errors, paths and stack traces to the browser
**Severity:** Medium · **Owner:** Backend Developer (`includes/init.php`), with the Lead for `php.ini` or the SEO Specialist if the fix goes in `.htaccess`

XAMPP's `php.ini` has `display_errors=On` (line 506), `html_errors=1` and `zend.exception_ignore_args=Off` (line 379). `init.php` sets `display_errors=0` **only when `IS_API` is defined**, and pages have no exception handler. So, on any page:
- a warning or notice prints the absolute file path, which also reveals the Windows user name and the repo path;
- an uncaught exception prints its message (for example a PDO message containing SQL), the full stack trace and the **string arguments of every frame**, and the status is still **200 OK**.

Evidence (temporary page-style probes, without `IS_API`, that include `init.php`):

```
GET /pulseclass/api/_probe_sec_page.php    (file_get_contents on a missing file)
HTTP/1.1 200 OK
<b>Warning</b>:  file_get_contents(C:/does/not/exist.txt): Failed to open stream: No such file or directory
in <b>C:\Users\offic\Projects\WEB LAB OEL\pulseclass\api\_probe_sec_page.php</b> on line <b>4</b>

GET /pulseclass/api/_probe_sec_pageexc.php (throw new RuntimeException('… SELECT secret FROM t'))
HTTP/1.1 200 OK
<b>Fatal error</b>:  Uncaught RuntimeException: Probe page exception SELECT secret FROM t in C:\Users\offic\…\_probe_sec_pageexc.php:3
Stack trace:
#0 {main}

GET /pulseclass/api/_probe_sec_trace.php   (a PDO connect failure wrapped in a function, as db() is)
#0 …(6): PDO->__construct('mysql:host=127....', 'root', Object(SensitiveParameterValue), Array)
#1 …(8): probe_connect('mysql:host=127....', 'root', 'PROBE_SECRET_PW')
```

PHP 8.2 marks the `PDO::__construct` password as a `SensitiveParameter`, so `db()` itself does not print `DB_PASS`. However, any app function that takes a secret as a string argument would print it. Later phases will have functions that receive voter tokens, CSRF tokens or passwords, which would conflict with SEC-7 and the logging rules in §7.3.

The same `php.ini` setting also undercuts api.md §1 ("A PHP fatal error in an API file still returns 500 SERVER_ERROR as JSON"). A parse error **in the API entry file itself** happens before `init.php` runs:

```
GET /pulseclass/api/_probe_sec_selfparse.php    (line 4: $x = ;)
HTTP/1.1 200 OK
Content-Type: text/html; charset=UTF-8
<b>Parse error</b>:  syntax error, unexpected token &quot;;&quot; in <b>C:\Users\offic\…\_probe_sec_selfparse.php</b> on line <b>4</b>
```

A parse error in a file *included after* `init.php` was handled correctly (JSON 500).

**Suggested fix:**
1. In `init.php`, set `ini_set('display_errors', '0')` and `ini_set('zend.exception_ignore_args', '1')` for **every** request, not only API requests.
2. Add a page-side exception handler that logs (with the same redaction) and sends a generic 500 page, as architecture §7.2 describes for pages.
3. Turn errors off before any PHP is compiled, so entry-file parse errors are covered too. Either add `php_flag display_errors off` to the root `.htaccess`, wrapped in `<IfModule mod_php.c>` (this is `mod_php` on XAMPP), or set `display_errors=Off` in `php.ini` and record it in `integrations.md`.
4. Optionally reword api.md §1 to say the guarantee covers runtime fatal errors, not syntax errors in the entry file.

### SEC-1-2: Version disclosure in response headers and Apache error pages; no `nosniff`
**Severity:** Low · **Owner:** SEO Specialist (`.htaccess`), with the Lead for `httpd.conf`/`php.ini`

```
GET /pulseclass/api/nonexistent.php
Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12
X-Powered-By: PHP/8.2.12
…
GET /pulseclass/includes/init.php   → 403 body:
<address>Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12 Server at localhost Port 80</address>
```

Sources: `expose_php=On` (`php.ini`), `ServerTokens Full` and `ServerSignature On` (`httpd-default.conf`). No response sends `X-Content-Type-Options: nosniff`. The API's `Content-Type` is correct (`application/json; charset=utf-8`), and `X-Robots-Tag: noindex` is present on every API response, including errors. CSP is not adopted, which is deliberate (architecture §8) and not a finding.

**Suggested fix:** in the root `.htaccess`, inside `<IfModule mod_headers.c>`, add `Header unset X-Powered-By` and `Header always set X-Content-Type-Options "nosniff"`. In the XAMPP config, set `ServerTokens Prod` and `ServerSignature Off`, and record both in `integrations.md`.

### SEC-1-3: HTTP TRACE is enabled
**Severity:** Low · **Owner:** Lead (XAMPP `httpd.conf`)

```
curl -X TRACE http://localhost/pulseclass/_smoke.php
HTTP/1.1 200 OK
```

Modern browsers block TRACE from scripts, so the cross-site tracing risk to the `HttpOnly` cookie is theoretical, but there is no reason to allow the method. **Suggested fix:** `TraceEnable Off` in `httpd.conf`, recorded in `integrations.md`.

### SEC-1-4: Some malformed paths under `api/` still get Apache's HTML 404
**Severity:** Low · **Owner:** Lead (decide: accept or document)

These extend the Known Low items in `phase-1-foundation.md`. Apache's core rejects them before `api/.htaccess` runs, so the D2 rewrite never sees them:

```
GET /pulseclass/api/..%2fincludes/init.php        → 404 text/html (Apache page)
GET /pulseclass/api/..%5cconfig.php               → 404 text/html
GET /pulseclass/api/not_found.php%00.txt          → 404 text/html
```

No file content or data is exposed, and every traversal attempt failed (see the table below). The only effect is that `apiRequest()` turns these into `SERVER_ERROR` ("invalid response"), and only crafted URLs trigger that. **Suggested fix:** add these to the Known Low items. `AllowEncodedSlashes NoDecode` would only cover `%2f`, and only at server or vhost level.

### SEC-1-5: The session store and its garbage collection are shared with every other PHP app on the XAMPP host
**Severity:** Low · **Owner:** Backend Developer (`init.php`, `config.example.php`)

The runtime values are `session.save_path = C:\xampp\tmp` and `session.name = PHPSESSID`, and `php.ini` has `session.gc_maxlifetime=1440`. PulseClass raises `gc_maxlifetime` to 14400 only for its own requests. A request to any other PHP app on the same server (the XAMPP dashboard, or phpMyAdmin, which an instructor is likely to have open) can run session GC with the 24-minute lifetime. That GC deletes every PulseClass session file idle for more than 24 minutes. Polling keeps student sessions fresh, but a paused tab or an idle instructor can lose its voter tokens or login. This undercuts the purpose of SEC-4 ("a long lecture does not lose its voter tokens").

In addition, every request, including an anonymous API 404, starts a session and writes a session file (a `Set-Cookie` header appears on `GET /api/nonexistent.php`). This is harmless on a LAN.

**Suggested fix:** keep PulseClass sessions in their own directory outside the web root, for example a `SESSION_SAVE_PATH` constant in `config.php` set to `C:\xampp\tmp\pulseclass`, plus `session_save_path()`. Give them their own name with `session_name('PULSECLASS')`. Both calls go before `session_start()`. Update architecture §7.4 and SEC-4.

### SEC-1-6: The `$pageScripts` filter's `$` anchor accepts a trailing newline
**Severity:** Low · **Owner:** Frontend Developer (`includes/footer.php`)

`preg_match('/^[a-z0-9_-]+\.js$/', $script)` matches `"a.js\n"`, because `$` also matches before a final newline. In the probe, `'../../evil.js'` and `'ok-file.js"onload=alert(1)'` were correctly skipped and logged, but `"a.js\n"` was emitted:

```
<script src="assets/js/a.js
" defer></script>
```

This cannot be exploited: the value is set by the developer, and the output passes through `e()`. It is still a filter that is weaker than it reads. **Suggested fix:** use `\z` instead of `$`, or add the `D` modifier (`/^[a-z0-9_-]+\.js\z/`).

### SEC-1-7: MariaDB runs without strict SQL mode
**Severity:** Low · **Owner:** Backend Developer (`includes/db.php`), with an owner decision because it changes architecture §7.4

`@@sql_mode = NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`, from XAMPP's `my.ini` line 157. Without `STRICT_TRANS_TABLES`, a value that is too long or invalid is silently truncated or coerced with only a warning: for example, a 250-character question becomes 200 characters, and an unknown enum value becomes `''`. The PHP validation planned for later phases (SEC-9, FR-4.1) is authoritative, so this is defence in depth only. **Suggested fix:** in `db()`, after `SET time_zone`, run `SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'` (a constant string, not interpolated). Document it in architecture §7.4 and database.md.

### SEC-1-8: The anonymity statement does not mention that the Apache *error* log records client IPs next to app events
**Severity:** Low · **Owner:** Lead (docs: architecture §8.1, §7.3)

Every `error_log()` line written by PulseClass is stored with the client address and port:

```
[Tue Dec 01 02:08:59.851556 2026] [php:notice] [pid 3836:tid 1932] [client ::1:61174] PulseClass API PDOException: SQLSTATE[23000]: … Duplicate entry '[redacted]' for key 'uq_instructors_email' in …
```

§8.1 point 2 names only the access log. Once student endpoints exist, an error logged during, say, a vote ties an IP to a time and an event type in the same line. That is a stronger link than the access log gives. Phase 1 code itself stores no IPs: there are no `REMOTE_ADDR` or `User-Agent` reads, and the schema has no IP or identity columns for students. **Suggested fix:** extend §8.1 point 2 to cover the error log. Add to §7.3 that student-endpoint log messages should not include lecture, topic or question IDs unless they are needed for debugging.

## Test evidence

### Access controls (D4) and path traversal

All requests are `GET http://localhost/pulseclass` + path (`curl --path-as-is` where it matters).

| Path | Result |
| --- | --- |
| `/config.php`, `/CONFIG.PHP`, `/config.pHp`, `/config.php.`, `/config.php%20`, `/config~1.php` | 200 with an **empty body**: the file is executed, not served, and nothing is revealed |
| `/config.php::$DATA`, `/config.php%3a%3a%24DATA` | 403 (Apache refuses the path) |
| `/config.example.php`, `/config.example.php.` | 200 with an empty body (constants only) |
| `/includes/`, `/includes/init.php`, `/includes/db.php`, `/includes/.htaccess` | 403 |
| `/INCLUDES/init.php`, `/Includes/db.php`, `/includes./init.php`, `/includes%20/init.php`, `/includes/init.php.`, `/includes/init.php::$DATA` | 403 |
| `/sql/`, `/sql/schema.sql`, `/sql/seed.sql`, `/SQL/schema.sql`, `/sql./schema.sql`, `/sql/schema.sql.`, `/sql/SCHEMA.SQL` | 403 |
| `/`, `/assets/`, `/assets/js/`, `/assets/vendor/` | 403 (no listing) |
| `/.htaccess`, `/api/.htaccess` | 403 (HTML, known Low item) |
| `/api/../includes/init.php`, `/api/%2e%2e/includes/init.php` | 403 (normalised, then denied) |
| `/api/..%2fincludes/init.php`, `/api/..%2f..%2fpulseclass/config.php`, `/api/..%5cincludes%5cinit.php`, `/api/..%5cconfig.php` | 404 HTML (SEC-1-4), no content |
| `/api/includes/init.php`, `/api/..;/includes/init.php`, `/api/foo/bar`, `/api/not_found.php/foo`, `/api/not_found.php.` | 404 JSON `NOT_FOUND` |
| `/.git/config`, `/.gitignore` | 404 (not in the deployed folder) |

`/_smoke.php` is live but git-ignored (D7), and it is due to be deleted after Gate 1.

### Error hygiene (SEC-10), API path

Each probe defined `IS_API` and required `init.php`.

| Forced condition | HTTP | Body | Log line (Apache `error.log`) |
| --- | --- | --- | --- |
| `throw RuntimeException` (with SQL, path and 64-hex values) after stray `echo` | 500 | `SERVER_ERROR` envelope only | `token=[redacted] upper=[redacted] long=[redacted]eeeeee` |
| Warning (`file_get_contents` on a missing file) | 500 | envelope | `ErrorException: file_get_contents(…)` |
| Notice (undefined array key) | 500 | envelope | `ErrorException: Undefined array key "missing"` |
| `@`-suppressed warning | 200 | success (the `@` is respected) | none |
| Call to an undefined function after `echo` | 500 | envelope | `Error: Call to undefined function …` |
| Memory exhaustion (real E_ERROR) after `echo` | 500 | envelope (shutdown handler) | PHP's own `Fatal error: Allowed memory size …` |
| `set_time_limit(1)` timeout | 500 | envelope | `Maximum execution time of 1 second exceeded` |
| `eval` parse error | 500 | envelope | `ParseError` |
| Parse error in a file included after `init.php` | 500 | envelope | handled |
| PDO bad column | 500 | envelope | `PDOException: SQLSTATE[42S22] … Unknown column` |
| PDO duplicate key with a 64-hex value (rolled back; the `instructors` count stayed 1) | 500 | envelope | `Duplicate entry '[redacted]' for key 'uq_instructors_email'` |
| Parse error **in the entry file** | **200** | **HTML with path** | SEC-1-1 |

Notes: the redaction is case-insensitive and also covers the PDO duplicate-key case named in §7.3. Fatal errors are logged by PHP itself without redaction, which is acceptable because fatal error messages do not carry request data. No passwords or tokens were found in the log lines produced.

### XSS

| Sink | Test | Result |
| --- | --- | --- |
| `e()` in text and attributes | ``"><img src=x onerror=alert(1)>'</script><script>alert(2)</script>`` plus invalid UTF-8 `\xC3\x28` plus `&amp;` into `<title>`, `<meta content>`, `<html class>`, `<p title>` and the body text | Every `<`, `>`, `"`, `'` and `&` was encoded (`&quot;&gt;&lt;img … &#039; … &amp;amp;`). The invalid byte became U+FFFD. `e(null)` gave `''` and `e(123)` gave `123`. |
| `seo_head` JSON-LD | `</script><script>alert(1)</script>`, `</SCRIPT >`, `<!--<script>`, `&lt;`, quotes | Output `\u003C/script\u003E…`, `\u003C!--`, `\u0026lt;` (`JSON_HEX_TAG`/`HEX_AMP`): no breakout. Invalid UTF-8 makes `json_encode` fail, so the block is **omitted and logged**. This fails safe (noted only for the SEO Specialist). |
| `seo_head` canonical, `og:image`, `og:url` | read | All go through `e()`. A non-`http(s)` image value is prefixed with the public origin, so a `javascript:` URL cannot be produced. On the LAN these tags are not output (`APP_PUBLIC_URL=''`). |
| `footer.php` `$pageScripts` | `../../evil.js`, `ok-file.js"onload=alert(1)`, `a.js\n` | The first two are skipped and logged. The third is SEC-1-6. |
| `api.js` `showToast` | read | The message goes in through `textContent` only. The variant is checked against an allow-list before it is used in `className`. The DOM is built with `createElement`/`setAttribute`. |
| `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval` | grep of `pulseclass/` (excluding `assets/vendor/`) | **No matches.** |

### Set up for later phases (not findings)

- `header.php` prints `<meta name="csrf-token">` through `e()` only when `$_SESSION['csrf']` is a string, and `apiRequest()` sends `X-CSRF-Token` only on POST. This is ready for SEC-3.
- `apiRequest()` redirects to the login page on a 401 and uses `credentials: 'same-origin'` and `cache: 'no-store'`.
- `$_SESSION` is empty in Phase 1. No keys outside database.md §4 are used.
- `config.php` is git-ignored and holds only the constants listed in architecture §7.4.

## Anonymity (architecture §8.1)

Phase 1 stores and logs no IP addresses or other identifying data. There are no `REMOTE_ADDR`, `X-Forwarded-For` or `User-Agent` reads. The schema has no IP, name, email or device columns for students (only `voter_token CHAR(64)`). The app writes no custom log files. The one gap is a documentation gap about the Apache error log (SEC-1-8).

## Re-verification (round 2)

| | |
| --- | --- |
| **Date** | 2026-12-01 |
| **Commit verified** | `d8b8b12` ("Phase 1: fix review round 1 findings") |
| **Method** | Live `curl -i` requests against 17 temporary probes: 6 as `pulseclass/_probe_sec_*.php` (page context) and 5 as `pulseclass/api/_probe_sec_*.php`, plus repeat requests. **Every probe was deleted afterwards.** Former probe URLs return 404, `api/` holds only `.htaccess` and `not_found.php`, and `git status` is clean. No source files were edited, and Apache and MySQL were left running. |

### Status

| ID | Severity | Status | Evidence |
| --- | --- | --- | --- |
| SEC-1-1 | Medium | **Closed** | See the table below. Every page error gives the generic 500 page or an empty 500. Every API error gives the JSON envelope. No path, trace or argument appeared in any response. Runtime values: `display_errors=0`, `zend.exception_ignore_args=1`. |
| SEC-1-2 | Low | **Closed for the app part** (the Apache part is deferred) | No `X-Powered-By` on PHP pages, API responses, static files or 403s. `X-Content-Type-Options: nosniff` is on every response, including `robots.txt` and the Apache 403. The `Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12` header remains, as deferred. |
| SEC-1-3 | Low | Deferred (open) | Not retested. Listed correctly in `deferred.md`. |
| SEC-1-4 | Low | Deferred (open) | Not retested. Listed correctly in `deferred.md`. |
| SEC-1-5 | Low | **Closed** | The cookie is `PULSECLASS=…; path=/pulseclass/; HttpOnly; SameSite=Lax`. `session_save_path()` = `C:\Users\offic\AppData\Local\Temp\pulseclass_sessions`; the session file for a new ID exists there and **not** in `C:\xampp\tmp`. The directory's ACL allows only SYSTEM, Administrators and the owner account. Strict mode still holds: a forged `PULSECLASS=attackerchosen…` and a `?PULSECLASS=` in the URL were both replaced with a fresh ID, and a valid ID was reused with no new `Set-Cookie`. `gc_maxlifetime=14400`. |
| SEC-1-6 | Low | **Closed** | The regex is now `/\A[a-z0-9_-]+\.js\z/`. With `['ok.js', "a.js\n", '../x.js', 'A.js']`, only `ok.js` was emitted, and the other three were skipped and logged (3 × `footer.php: skipped an invalid $pageScripts entry`). |
| SEC-1-7 | Low | Deferred (open) | Listed in `deferred.md` (see the note below). |
| SEC-1-8 | Low | **Closed** | `architecture.md` §8.1 point 2 now says Apache's error log, where PHP writes the app's `error_log` lines, prefixes each line with the client IP. §7.3 also names the real log file. The optional §7.3 advice (keep lecture, topic and question IDs out of student-endpoint log lines) was not adopted. That is acceptable, but worth remembering in Phase 4. |

### SEC-1-1 evidence

| Probe | Context | HTTP | Body | Log |
| --- | --- | --- | --- | --- |
| Uncaught exception from `probe_fn('PROBE_SECRET_ARG')`, message containing SQL and a 64-hex value, after `echo` | page | 500 `text/html` | generic "Something went wrong" page (366 bytes), partial output discarded | `PulseClass page RuntimeException: … token=[redacted]` |
| Warning plus notice | page | 200 | `page continued` only, no warning text | PHP `Warning` lines (not shown to the client) |
| Memory-exhaustion fatal error after `echo` | page | 500 | generic page | PHP `Fatal error` |
| Call to an undefined function with a string argument | page | 500 | generic page | `PulseClass page Error: …` |
| Parse error in the entry file | page | 500 | **empty** (`Content-Length: 0`) | PHP `Parse error` |
| Exception from `probe_fn('PROBE_SECRET_ARG')` with a 64-hex value, after `echo` | API | 500 `application/json` | `SERVER_ERROR` envelope | `PulseClass API RuntimeException: … token=[redacted]` |
| Warning | API | 500 | envelope | `ErrorException` |
| Memory-exhaustion fatal error | API | 500 | envelope | PHP `Fatal error` |
| Parse error in the entry file | API | 500 | **empty**, `text/html` | PHP `Parse error` |

The empty 500 for an API parse error is now documented in api.md §1, and `apiRequest()` maps it to `SERVER_ERROR`. `PROBE_SECRET_ARG` appeared in no response and in no log line.

### Deferred items check (`docs/reviews/deferred.md`)

The SEC rows are accurate:
- SEC-1-2 (part) correctly names `ServerTokens` and `ServerSignature` as the remaining items.
- SEC-1-3 and SEC-1-4 match the findings.
- No Medium finding was deferred.

One wording nit on SEC-1-7: "PHP validates every length before writing (`mb_strlen`)" describes validation planned for Phases 3 to 5, which does not exist yet in Phase 1. Non-strict mode also silently coerces invalid `ENUM` values to `''`, not only over-long strings. Suggest: "PHP will validate every length and enum value before writing (FR-4.1, SEC-9); defence in depth only." The deferral itself is reasonable.

### New observations (no new findings)

- The session directory comes from `sys_get_temp_dir()`, so it depends on the account Apache runs as. Today that is the owner's own `%TEMP%`, which is private. If Apache is installed as a Windows service (LocalSystem), it would become `C:\Windows\Temp\pulseclass_sessions`. That is still a dedicated directory, but the change is worth a line in `integrations.md` if the setup changes. Informational.
- Page warnings are logged by PHP's own handler, so the 64-hex redaction does not apply to them, only to thrown exceptions. Warning messages do not normally carry request data. Informational.
