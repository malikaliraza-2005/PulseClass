# Security review: Phase 3 (Create lecture and student join)

| | |
| --- | --- |
| **Reviewer** | Security Reviewer (task P3-8) |
| **Date** | 2026-12-01 |
| **Change reviewed** | Commit `f033079` on `phase-3/create-and-join`: `includes/{functions,auth,header,footer}.php`, `instructor/{create,live}.php`, `index.php`, `join.php`, `assets/js/{create,live}.js`. Tested live at `http://localhost/pulseclass/` (Apache 2.4.58, PHP 8.2.12, MariaDB on XAMPP; `htdocs/pulseclass` is a junction to the repo). |
| **Scope** | FR-1.4 to FR-1.6, FR-2.1, FR-2.2, architecture §7–8 (SEC-1 to SEC-7), ADR-0002, and owner decisions D1 to D5. D2 (join URL from `HTTP_HOST` when `APP_PUBLIC_URL` is empty) and D5 (no rate limit on join code guessing) are accepted and are not raised as findings. |
| **Method** | Code reading; live `curl` requests with cookie jars (about 190 requests); two PHP CLI scripts in the scratchpad (outside the repo) for PIN statistics and for the SQLSTATE 23000 retry behaviour inside a transaction (the second ran in a transaction that was rolled back). Test accounts `sec3-a@example.test` (id 28) and `sec3-b@example.test` (id 29) created 6 lectures; both rows were **deleted with SQL afterwards** (`DELETE FROM instructors WHERE email IN (…)`, 2 rows; lectures and topics cascaded, 0 orphan topics). One test lecture was set to `ended` by SQL to check FR-1.6 AC5 before the delete. The test session files were removed from `pulseclass_sessions`. No app code was changed, and `git status` is clean. Rows owned by the demo instructor (`QA3 …` lectures) belong to the QA run and were left alone. |

## Summary

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 2 | SEC-3-1, SEC-3-2 |

The Phase 3 controls are correct and were confirmed live. PIN generation uses `random_int` over the 31-character alphabet, and is statistically uniform. The voter token exists only in the session file: it never appeared in any body or header of `join.php` or any other page, for a student session or for an instructor session that also joined. `live.php` gives the owner 200, another instructor 403, a missing or malformed ID 404, and a logged-out visitor a redirect. CSRF on `create.php` rejects a missing, wrong, empty, truncated, array or other-user token with a 403. Every title and topic is escaped in the live, join, dashboard and create pages, in `<title>`, and in `data-*` attributes. Tampered inputs (7 topics, `topics` as a string, nested and sparse arrays, `title[]`, `code[]`, extra `lecture_code`/`instructor_id`/`status` fields) are all handled with no warnings. The transaction rolls back cleanly when a topic insert hits the DB unique key, including when two topics were already inserted. There is no open redirect, and nothing was logged.

The two Low findings are robustness issues. The localhost warning misses other loopback host forms (SEC-3-1). Any SQLSTATE 23000 on the lecture insert is treated as a code collision, including a foreign-key failure (SEC-3-2).

## Requirement status

| Requirement | Status | Evidence |
| --- | --- | --- |
| **FR-1.5 AC1** PIN: 6 characters, no `0 O 1 I L`, CSPRNG | **Pass** | `generate_code()` takes each character from `CODE_ALPHABET[random_int(0, 30)]`. 200,000 codes from the CLI: every one matched `^[A-HJKMNP-Z2-9]{6}$`; exactly 31 symbols seen; overall chi-square 24.0 (30 df, 95% critical value 43.8); per-position chi-square 28.9 to 43.8; 16 repeats against a birthday expectation of 22.5. Space is 31^6 = 887,503,681. |
| **FR-1.5 AC2** Retry on a duplicate code | **Pass** (see SEC-3-2) | Up to 5 attempts, catching `PDOException` with `getCode() === '23000'` and rethrowing anything else. CLI check inside a transaction: inserting `K7QM3X` and `k7qm3x` both gave `'23000'`, `inTransaction()` stayed true, and the next insert with a fresh code succeeded (statement-level rollback in InnoDB). The column is `utf8mb4_unicode_ci`, so codes are unique regardless of case. After 5 failures the form shows a generic error and logs a message with no user data. |
| **SEC-7 / ADR-0002** Voter token secrecy | **Pass** | Session file after joining two lectures: `voter_tokens\|a:2:{i:1;s:64:"88f7…";i:5;s:64:"bcc4…";}`. Both tokens: 0 hits in the bodies and headers of three `join.php` responses, and 0 hits in `index.php`, `index.php?error=…`, `login.php`, `register.php`, `dashboard.php`, `live.php`, `robots.txt` and `sitemap.xml` with that session. A logged-in instructor who also joined: token not in `join.php`, `dashboard.php`, `live.php`, `create.php` or `index.php`. No 32+ hex string appears in any `join.php` body. Re-joining leaves the token unchanged (file hash identical). `issue_voter_token()` takes no request data and replaces a malformed stored value. Only `join.php` calls it. |
| **SEC-2** Ownership on `live.php` | **Pass** | Owner: 200. Second instructor: **403 "Not your lecture"** (also for the demo lecture id 1). Missing id `99999`, `0`, `-4`, `abc`, `4abc`, `04`, `4.0`, `0x4`, `4%00`, `lecture_id[]=4`, an empty query and a 20-digit number: **404 "Lecture not found"**. Logged out: 302 to `login.php`. Both error pages send `noindex,nofollow`, and no response contained a PHP warning. `+4` and ` 4` are read as 4 by `FILTER_VALIDATE_INT`, which is harmless. |
| **FR-1.6 AC5** Ended lecture | **Pass** | Owner: `302 summary.php?lecture_id=4` (an integer from the DB row). Another instructor: 403 first, so the redirect does not reveal the status. `join.php` with that code: `302 index.php?error=ended`. |
| **SEC-3** CSRF on `create.php` | **Pass** | No token, 64 zeros, the other instructor's valid token, `csrf[]=<valid>`, `csrf=` and the first 63 characters of the valid token all gave **403 "Page expired"**, with no row inserted. A valid `X-CSRF-Token` header is accepted by design (a cross-origin page cannot set it without a CORS preflight). A logged-out POST is redirected to login before any check. `PUT` shows the form and changes nothing. |
| **FR-1.6 AC2 / AC4** Join URL and Host handling | **Pass** (see SEC-3-1) | `request_host()` only passes a Host that matches `^([A-Za-z0-9.-]+\|\[[0-9A-Fa-f:.]+\])(:[0-9]{1,5})?$`; anything else becomes `localhost`. Apache itself returned 400 for `"><script>…`, `a b`, `evil.test/x?y=`, `evil.test@x`, a CRLF and `localhost:99999`. The URL is `rawurlencode`d for the code and `e()`-escaped in the text and in `data-join-url`. The localhost warning appears for `localhost`, `LOCALHOST`, `127.0.0.1`, `127.0.0.1:80`, `[::1]` and `[::1]:80`, and an HTTP/1.0 request with no Host falls back to `localhost` with the warning. A LAN Host (`192.168.1.9`, with or without port) gives the right URL and no warning. |
| **SEC-6** XSS | **Pass** | See the XSS table below. |
| **SEC-1** SQL injection | **Pass** | All queries in scope are prepared with `?` placeholders. Title `x'); DROP TABLE topics;--` and topic `a'),(1,'b` were stored literally; all tables were intact. |
| **FR-1.4** Validation and transaction | **Pass** | See the odd-input table below. |
| Open redirect | **Pass** | Every `redirect()` target is a literal or built from an integer DB id: `live.php?lecture_id=N`, `summary.php?lecture_id=N`, `index.php?error=invalid_code\|ended`, the login path. `join.php?code=http://evil.test` gives `index.php?error=invalid_code`. `index.php?error=` only shows one of two fixed messages; `error[]=`, `error=<script>` and `error=__proto__` show nothing. |
| Anti-framing (SEC-2-3 follow-up) | **Pass** | `create.php` and `join.php` now send `X-Frame-Options: DENY` and `X-Content-Type-Options: nosniff`, plus `Cache-Control: no-store`. |
| Vendor QR library | **Pass** | `qrcode.min.js` writes `innerHTML` only in its table fallback, from colour values that `live.js` passes as literals. The URL goes to the encoder, and to the box's `title` through a DOM property, which `live.js` then removes. `$vendorScripts` entries must match `^[a-z0-9_.-]+\.js$` and exist under `assets/vendor/`. |
| `$bodyData` | **Pass** | Keys are checked against `^[a-z][a-z0-9-]*$`, `api-base` cannot be overridden, values go through `e()`. Phase 3 values are `lecture-id` (int) and `lecture-code` (from the DB). |
| No PHP notices / secrets in logs | **Pass** | Every response was searched for `Warning:`, `Notice:`, `Deprecated:`, `Fatal` and "Something went wrong": none. `C:\xampp\php\logs\php_error_log` does not exist (nothing was ever logged there), and Apache's `error.log` gained no PHP lines from this review; it contains no 64-hex value. |

## Findings

### SEC-3-1: The localhost warning misses other loopback host forms
**Severity:** Low · **Owner:** Backend Developer (`includes/functions.php`)

`is_localhost_request()` compares the host against exactly `localhost`, `127.0.0.1` and `[::1]`, which is what FR-1.6 AC4 lists. Other names for the same machine produce a join URL and QR code that no phone can reach, with **no warning**:

```
Host: 127.0.0.2            → data-join-url="http://127.0.0.2/pulseclass/join.php?code=62R87N"   warn=0
Host: localhost.           → data-join-url="http://localhost./pulseclass/join.php?code=…"       warn=0
Host: 0.0.0.0              → data-join-url="http://0.0.0.0/pulseclass/join.php?code=…"          warn=0
Host: [::ffff:127.0.0.1]   → warn=0
Host: [0:0:0:0:0:0:0:1]    → warn=0
```

A browser can be pointed at any of these, for example `http://127.0.0.2/` or a hosts-file alias, so an instructor can project a dead QR code without being told. The impact is availability of the join flow during a demo, not data exposure, so it is Low.

Related, and **not a finding** because D2 accepted it: any well-formed Host is echoed into the join URL (`Host: evil.test` gives `http://evil.test/pulseclass/join.php?code=…`). This cannot be abused against an instructor by a third party: the Host header comes from the instructor's own browser, and the session cookie is host-only, so a page reached through a hostile name (for example DNS rebinding) is logged out and shows no join panel. `APP_PUBLIC_URL` removes the dependency entirely when set.

**Suggested fix:** strip the port and brackets, lowercase, and drop one trailing dot; then warn when the host is `localhost`, ends in `.localhost`, or is an IP for which `filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE)` fails, which covers `127.0.0.0/8`, `0.0.0.0`, `::1` and IPv4-mapped loopback. Update FR-1.6 AC4 to say "a loopback or unspecified address" and add the extra hosts to TC-03.

### SEC-3-2: Any SQLSTATE 23000 on the lecture insert is treated as a code collision
**Severity:** Low · **Owner:** Backend Developer (`instructor/create.php`)

SQLSTATE 23000 is the whole class "integrity constraint violation". It covers a duplicate key (MariaDB error 1062) and also a foreign-key failure (1452) or a NOT NULL violation (1048). `create.php` retries every 23000 as if it were a duplicate PIN. Confirmed with the CLI inside a rolled-back transaction:

```
INSERT … lecture_code='K7QM3X'         → getCode()='23000'   (1062 duplicate key)
INSERT … instructor_id=999999          → getCode()='23000'   (1452 foreign key)
```

So if the instructor row is deleted between `require_login()` and the insert, or a future schema change adds another constraint, the request burns 5 attempts and logs `create.php: no free lecture code after 5 attempts`, which points whoever reads the log at the wrong cause. The topic loop has the same pattern: any 23000 there is reported to the user as "Two topics are too similar". Nothing leaks and the transaction is always rolled back, so this is Low. It is still worth fixing now, because the same retry pattern will be copied for upvotes and votes in Phases 4 and 5.

**Suggested fix:** branch on the driver code, not the SQLSTATE: `($ex->errorInfo[1] ?? null) === 1062`. Keep rethrowing anything else, so the generic 500 page and a real log entry handle it. Optionally add a tiny helper, `is_duplicate_key(PDOException $ex): bool`, in `includes/db.php` and use it in `register.php` too.

## Test evidence

### XSS

| Input | Where it was output | Result |
| --- | --- | --- |
| Title `"><img src=x onerror=alert(1)></script><script>alert(2)</script>` | `live.php` `<h1>` and `<title>` (truncated to 40 chars before escaping); `join.php` `<h1>` and `<title>`; `dashboard.php` row heading and both visually hidden link labels | All `&quot;&gt;&lt;img …&gt;`. `mb_strimwidth` runs on the raw text, so no entity is cut in half. |
| Topic `'"><svg/onload=alert(3)>&amp;` | `live.php` and `join.php` `<h3>` | `&#039;&quot;&gt;&lt;svg/onload=alert(3)&gt;&amp;amp;` |
| Topic `{{7*7}}</h3><b>t3</b>` | Same | `{{7*7}}&lt;/h3&gt;&lt;b&gt;t3&lt;/b&gt;` (no template engine, no element break-out) |
| Topic `javascript:alert(4)` | Same | Text only; topics are never put in `href`. |
| Title and two topics `"><script>alert(9)</script>` (rejected as duplicates) | `value=""` of the title and topic inputs on the re-rendered form | All escaped. |
| Host `"><script>…` | Join URL text and `data-join-url` | Rejected by Apache (400); `request_host()` would map it to `localhost` anyway. |
| `create.js`, `live.js` | Code reading | Only `textContent`, `setAttribute`, `classList`, `cloneNode`, `setCustomValidity`; no `innerHTML`. `newRow()` clears the cloned value, so a server-rendered value is not copied as markup. |

### Odd inputs on `create.php` (valid CSRF)

| Request | Result | Rows (lectures/topics) |
| --- | --- | --- |
| 7 × `topics[]` | 200, "Topics: Add 3 to 6 topics.", 7 rows echoed back | unchanged |
| `topics=abc` (string) | 200, "Add 3 to 6 topics.", padded to 3 empty rows | unchanged |
| `topics[0][a]=x&topics[1]=y&topics[2]=z` | 200, "Topic 1: Enter a topic name…" | unchanged |
| `topics[9]=a9&topics[x]=bx&topics[2]=c2` | 302 to `live.php`; keys reindexed 0..2 | +1 / +3 |
| `title[]=x` | 200, "Title: Enter a title." | unchanged |
| 2 topics, no topics | 200, "Add 3 to 6 topics." | unchanged |
| `Loops` and `LOOPS ` | 200, "Topic 2: This topic is already in the list." (PHP check) | unchanged |
| `Cafe` / `Café`, `ABC` / `ＡＢＣ` (fullwidth), `Strasse` / `Straße` | 200, "Two topics are too similar…" (DB key, 23000, **rollback**) | unchanged |
| `one`, `resume`, `résumé` (fails on the **3rd** insert) | 200, same message | unchanged: the lecture and the first two topics were rolled back |
| Invalid UTF-8 `a%FFb`; zero-width-only topic | 200, "Enter a topic name…" (`clean_text`) | unchanged |
| Title of 151 characters; topic of 101 emoji | 200, the length message | unchanged |
| Topic of 100 emoji (400 bytes) | 302; stored as `F09F9880…` (utf8mb4 intact) | +1 / +3 |
| Extra `lecture_code=AAAAAA&instructor_id=1&status=ended` | 302; stored with the session's instructor, a random code and `active` | +1 / +3 |

### Odd inputs on `join.php` and `index.php`

| Request | Result |
| --- | --- |
| `code=k7qm3x`, `%20k7qm3x%20`, `%09K7QM3X%0A`, `K7QM3X%00` | 200 (trimmed and uppercased; `trim` also removes the NUL) |
| `code[]=…`, `code[a]=…`, `code[a][b]=…` | 302 `index.php?error=invalid_code`, no warning |
| `K7QM3`, `K7QM3XX`, `AAAAAA`, `K7QM3%00`, `K7QM3é`, fullwidth `Ｋ7QM3X`, `' OR 1=1--`, empty | 302 `error=invalid_code` |
| `code=K7QM3X&code=ZZZZZZ` | 302 `error=invalid_code` (last value wins) |
| POST `code=K7QM3X` | 302 `error=invalid_code` (GET only; nothing written) |

### Notes (not findings)

- **Lecture-ID enumeration.** The 403/404 split that `require_owner()` must give (Phase 3 interface) lets any registered instructor learn which lecture IDs exist, and therefore roughly how many lectures there are. Titles, codes and status are never shown on the 403 page. This is by design.
- **`data-lecture-id` on `join.php`.** Students see the internal, sequential lecture ID. It is needed by the Phase 4 API and grants nothing on its own, because every student endpoint is keyed to the session's voter token.
- **Voter tokens across login and logout.** A student who later logs in on the same browser keeps their `voter_tokens` (`session_regenerate_id` keeps data), and logging out destroys them. Both are consistent with ADR-0002.
- **`error_page()` assumes `instructor/`.** It sets `$rootPath = '../'`. That is right for every caller today, but a root-level page that calls `require_owner()` in a later phase would get broken links on its 403/404 page. Note for the Code Reviewer.
- D5 (no join rate limit) and the ADR-0002 limit (a student can clear cookies to get a new token) were not re-tested as findings.
- The Phase 1 deferred items still apply: the `Server` header shows the version (SEC-1-2, part), and strict SQL mode is off (SEC-1-7). `clean_text()` and the length checks mean strict mode no longer matters for titles and topics.
