# Security review: Phase 2 (Instructor accounts)

| | |
| --- | --- |
| **Reviewer** | Security Reviewer (task P2-6) |
| **Date** | 2026-12-01 |
| **Change reviewed** | Commit `c92835d` on `phase-2/instructor-accounts` (15 files): `includes/{auth,init,functions,header}.php`, `instructor/{register,login,logout,dashboard}.php`, `assets/js/forms.js`. Tested live at `http://localhost/pulseclass/` (Apache 2.4.58, PHP 8.2.12, MariaDB on XAMPP). |
| **Scope** | FR-1.1 to FR-1.3, architecture §7.1 and SEC-3 to SEC-5, and owner decisions D1 to D7. D7 (no CSRF on login and register) is an accepted risk and is not raised as a finding. Login lockout is deliberately not adopted (architecture §8) and is not a finding either. |
| **Method** | Code reading, and live `curl -i` requests with cookie jars (about 150 requests). Test accounts used `sec-*@example.test` emails (14 rows) and were **deleted with SQL afterwards**: `DELETE … WHERE email LIKE '%@example.test' AND email NOT LIKE 'qa%'` removed 14 rows, none of which owned a lecture. `instructors` now holds only the demo row. No app code was changed, and `git status` is clean. A PHP CLI script in the scratchpad (outside the repo) was used to check the bcrypt behaviour. |

## Summary

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 4 | SEC-2-1 to SEC-2-4 |

The core auth controls are correct and were confirmed live. The session ID is regenerated on login, and the old ID is dead afterwards. Logout is POST-only, checks CSRF with `hash_equals`, destroys the session file and expires the cookie. Login shows one generic message, and an unknown email takes as long as a wrong password. Every output of a name or email is escaped. Every query is a prepared statement. Array inputs are neutralised by `post_string()`. There is no redirect target taken from the request, so there is no open redirect. No PHP notice reached a response or the error log.

The four Low findings are edge cases. A NUL byte in a password silently shortens it (SEC-2-1). The dummy hash's fixed cost would break timing parity after a PHP upgrade (SEC-2-2). There is no anti-framing header (SEC-2-3). Names can be invisible or invalid UTF-8 (SEC-2-4).

## Requirement status

| Requirement | Status | Evidence |
| --- | --- | --- |
| **SEC-4** Session fixation (`session_regenerate_id(true)` on login) | **Pass** | Before login: `PULSECLASS=hja7fq…`. The login response set `PULSECLASS=h36sv3…`. A request with the old ID was sent to `login.php` with a fresh ID (strict mode) and was not logged in. The new ID was logged in. The CSRF token is also created fresh at login. |
| **SEC-3** Logout: POST only, CSRF with `hash_equals` | **Pass** | `GET` and `DELETE` on `logout.php` gave a 302 to `dashboard.php`, and the session stayed logged in. A POST with no token, a wrong 64-char token, `csrf[]=<valid token>`, `csrf=` or a wrong `X-CSRF-Token` header gave **403 "Page expired"**, and the session stayed logged in. `csrf_check()` uses `is_string` on both sides and then `hash_equals`. |
| **FR-1.2 AC3** Logout expires the cookie | **Pass** | A valid POST returned `Set-Cookie: PULSECLASS=deleted; expires=Thu, 01 Jan 1970 00:00:01 GMT; Max-Age=0; path=/pulseclass/; HttpOnly; SameSite=Lax` and `Location: login.php`. The session file `sess_<id>` no longer existed. Replaying the old ID redirected to login. |
| **FR-1.2 AC2 / SEC-5** Generic error and timing parity | **Pass** (see SEC-2-2 for a future risk) | Unknown email, wrong password, empty email, `email[]=`, SQLi strings and invalid UTF-8 all showed the same `Invalid email or password.` alert. Timing over 20 requests each, after warm-up: wrong password median **217 ms** (mean 222), unknown email median **220 ms** (mean 221), empty email median **212 ms** (mean 210). The dummy hash is a valid bcrypt cost-10 hash, the same cost as the stored hashes (`$2y$10$`), and `password_needs_rehash(DUMMY, PASSWORD_DEFAULT)` is false on PHP 8.2. |
| **SEC-5 / FR-1.1 AC1** Hashing and length rules | **Pass** (see SEC-2-1) | `password_hash(PASSWORD_DEFAULT)` and `password_verify`. 7 characters: rejected. 8 two-byte characters (`é`): accepted, because the minimum counts characters. 72 ASCII bytes: accepted. 73 bytes: rejected. 18 emoji (72 bytes): accepted. 19 emoji (76 bytes): rejected. A 1 MB password on login returned 200 in 0.25 s (bcrypt reads only 72 bytes). Passwords are never echoed back into the form. |
| **FR-1.2 AC4** Redirect when logged out | **Pass** | `GET dashboard.php` with no cookie: `302 Location: /pulseclass/instructor/login.php`, empty body. A POST to `logout.php` when logged out goes to `login.php`. The API 401 step belongs to Phase 4. |
| **D3** Logged-in user on login/register | **Pass** | A logged-in `GET login.php?next=//evil.test` gave `302 Location: dashboard.php`. A useful side effect is that a forged login POST (the D7 risk) cannot replace an existing login. |
| **D6** No caching | **Pass** | Every page, including the 302s, sends `Cache-Control: no-store, no-cache, must-revalidate` and `Pragma: no-cache`. |
| **SEC-6** XSS | **Pass** | See the XSS table below. |
| **SEC-1** SQL injection | **Pass** | Four queries in scope, all prepared with `?` placeholders. Live attempts are listed below. The tables were unchanged afterwards. |
| Open redirect | **Pass** | `redirect()` is only ever called with literal targets (`dashboard.php`, `login.php`, `login.php?registered=1`, `APP_BASE_PATH . '/instructor/login.php'`). `?next=`, `?redirect=`, `?return=` and a CRLF in `?registered=` are ignored: 200, with no `Location` header. |
| `$_SESSION` keys | **Pass** | The session file after login holds exactly `instructor_id|i:1;csrf|s:64:"<64 hex>";`. After a failed login the session file is empty (0 bytes). There are no other keys anywhere in the code (D2). |
| Secrets in logs | **Pass** | The code has no `error_log` call with a password, token or email. `error.log` had **no new lines** during testing, which included NUL, invalid UTF-8, arrays and 1 MB inputs. A search of the whole log for the test passwords found nothing. |
| No PHP notices | **Pass** | Every response was searched for `Warning`, `Notice`, `Deprecated`, `Fatal` and "Something went wrong", and none appeared. No log lines appeared either. |

## Findings

### SEC-2-1: A NUL byte in a password silently shortens it below the 8-character minimum
**Severity:** Low · **Owner:** Backend Developer (`instructor/register.php`)

PHP 8.2's bcrypt stops reading at the first NUL byte. `register.php` checks the length with `mb_strlen()`, which counts the bytes after the NUL. So `abcd\0efghij` passes the "at least 8 characters" rule, but the stored hash is a hash of `abcd`:

```
POST register.php  password=abcd%00efghij&password_confirm=abcd%00efghij  → 302 login.php?registered=1
POST login.php     email=sec-nul2@example.test&password=abcd            → 302 dashboard.php
POST login.php     email=sec-nul2@example.test&password=abcd%00zzzzzz   → 302 dashboard.php
CLI: password_verify('abcd', password_hash("abcd\0efghij", PASSWORD_DEFAULT)) → true
```

The impact is small, because a browser's password field cannot produce a NUL byte, so only a hand-crafted request by the account owner can create such a password. It still means SEC-5's minimum is not enforced for every stored password. It is also a future break: from PHP 8.4, `password_hash()` throws a `ValueError` for a bcrypt password that contains NUL, which would turn this request into an unhandled 500.

**Suggested fix:** in `register.php`, reject a password that contains `"\0"` (`str_contains($password, "\0")`) with the existing length message or a "contains characters that aren't allowed" message, before calling `password_hash`. `login.php` needs no change: a stored password can never contain NUL after the fix, so such a login just fails. Add a line to SEC-5.

### SEC-2-2: The dummy hash has a fixed cost, so a PHP upgrade would break the D5 timing parity
**Severity:** Low · **Owner:** Backend Developer (`instructor/login.php`), with the Lead for `integrations.md`

`DUMMY_PASSWORD_HASH` is a literal `$2y$10$…` hash. Parity holds today, because `PASSWORD_DEFAULT` on PHP 8.2 is bcrypt with cost 10. **PHP 8.4 raised the default bcrypt cost to 12.** After such an upgrade, `password_needs_rehash()` upgrades every real account to cost 12 at its next login, but an unknown email would still be checked against cost 10. Measured on this machine with the PHP CLI:

```
password_verify against cost 10 (the dummy):  216 ms
password_verify against cost 12:              814 ms
```

A difference of about 600 ms is easy to measure in a single request, so login would show which emails are registered.

Note that `register.php` already says "An account with this email already exists" (FR-1.1 AC3 requires it), so emails can be enumerated that way regardless. That keeps this Low. It is still a silent regression of an owner decision (D5).

**Suggested fix (any one of these):**
1. Choose the dummy hash at runtime: if `password_needs_rehash(DUMMY_PASSWORD_HASH, PASSWORD_DEFAULT)` is true, use `password_hash(random_bytes(16), PASSWORD_DEFAULT)` for this request and `error_log()` once that the constant should be regenerated. This doubles the time of that failed login, which errs on the slow side.
2. At least add the `error_log()` warning, and add a step to the PHP upgrade notes in `integrations.md`: "regenerate `DUMMY_PASSWORD_HASH` with the new default cost".

### SEC-2-3: No anti-framing header, so login, register and the logged-in pages can be framed
**Severity:** Low · **Owner:** SEO Specialist (root `.htaccess`), with the Lead for the docs

No response sends `X-Frame-Options` or `Content-Security-Policy: frame-ancestors`:

```
curl -sI http://localhost/pulseclass/instructor/login.php | grep -iE "frame|content-security"   → (nothing)
```

`SameSite=Lax` means a **cross-site** frame does not get the session cookie, so a framed dashboard shows as logged out. That blocks most clickjacking of the **Log out** button today. Two gaps remain:
- **Same-site** pages are not covered by `SameSite`. Any other page served from the same host, such as another XAMPP app on the lab machine or anything else at `http://<LAN IP>/`, can frame a logged-in instructor page with the cookie attached.
- From Phase 3, instructor pages carry stronger one-click actions: **End** (Phase 6) and question moderation.

CSP is deliberately not adopted (architecture §8), but `X-Frame-Options` is a separate one-line header with no side effects for this app, which never frames itself.

**Suggested fix:** in the root `.htaccess`, inside the existing `<IfModule mod_headers.c>`, add `Header always set X-Frame-Options "DENY"`, next to the `nosniff` header from SEC-1-2. Record it in architecture §8. If the projector view is ever meant to be embedded, use `SAMEORIGIN` instead.

### SEC-2-4: Name validation accepts invisible names and invalid UTF-8, which MariaDB then stores as `?`
**Severity:** Low · **Owner:** Backend Developer (`instructor/register.php`, ideally a shared helper in `includes/functions.php`)

FR-1.1 says a name is 1 to 100 characters, and the code applies this after `trim()`. PHP's `trim()` strips only ASCII whitespace, so names made only of Unicode spaces or zero-width characters pass the "Enter your name." check, and the navbar then shows a blank name. Invalid UTF-8 is not rejected either. Because MariaDB is not in strict mode (SEC-1-7, deferred), it silently replaces the bad byte:

| `name` sent | Result | Stored (hex) |
| --- | --- | --- |
| `%C2%A0` (no-break space) | 302, account created | `C2A0` |
| `%E3%80%80` (ideographic space) | 302, account created | `E38080` |
| `%E2%80%8B` (zero-width space) | 302, account created | `E2808B` |
| `ab%FFcd` (invalid UTF-8) | 302, account created | `61623F6364` (`ab?cd`) |

This is a data-integrity issue rather than an exploit: the output is still escaped, and `e()` would turn invalid bytes into U+FFFD. It matters more in later phases, where lecture titles, topics and questions take the same kind of input, and a blank or invisible question or topic would be confusing on the projector. The email field is not affected, because `FILTER_VALIDATE_EMAIL` without `FILTER_FLAG_EMAIL_UNICODE` accepts ASCII only.

**Suggested fix:** add one helper, for example `clean_text(string $s): string`, that returns `''` unless `mb_check_encoding($s, 'UTF-8')` is true. It should trim with `preg_replace('/^[\p{Z}\s\x{200B}-\x{200D}\x{FEFF}]+|[\p{Z}\s\x{200B}-\x{200D}\x{FEFF}]+$/u', '', $s)` and then apply the existing length checks. Use it for the name now and for every user text field in Phases 3 to 5. Document "after trimming" in requirements.md as Unicode whitespace.

## Test evidence

### XSS

| Input | Where it was output | Result |
| --- | --- | --- |
| Name `"><img src=x onerror=alert(1)></script><script>alert(2)</script>` | Navbar on the dashboard after login | `&quot;&gt;&lt;img src=x onerror=alert(1)&gt;&lt;/script&gt;&lt;script&gt;alert(2)&lt;/script&gt;` |
| Same name | Navbar on the 403 "Page expired" page | Escaped the same way |
| Same string as name and `…@example.test` email, with mismatched passwords | `value=""` of both inputs on the register re-render | Both escaped. Password values are not echoed. |
| Email `"><script>alert(1)</script>` | `value=""` on the login failure re-render | `&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;` |
| Email `"<svg/onload=alert(1)>"@example.test`, which `FILTER_VALIDATE_EMAIL` **accepts** as a quoted local part | Registered (302). Login with `"<SVG/onload=alert(1)>"@EXAMPLE.test` worked (lowercased). | The email is never shown on a page in Phase 2, and the login form escapes it. Later phases that show the email must use `e()`. |
| `$errors[...]` messages, lecture title and code on the dashboard | Code reading | All go through `e()`. IDs are cast with `(int)`. |
| `forms.js` | Code reading | Only `textContent`, `classList`, `setAttribute` and `setCustomValidity`. There is no `innerHTML`, and no user data is written into the DOM as HTML. |

### SQL injection and odd inputs

| Request | Result |
| --- | --- |
| Login `email=demo@pulseclass.test' OR '1'='1` | Generic failure |
| Login `email=' OR 1=1 -- ` and `password=' OR 1=1 -- ` | Generic failure |
| Register `name=x','y','z'); DROP TABLE t;--` | Stored literally (`78272C27…`). All 6 tables were intact afterwards. |
| Register `email="x' or 1=1--"@example.test` | Rejected by the email filter |
| Register `name[]=x&email[]=…&password[]=…&password_confirm[]=…` | 200 with the four "empty" messages, and no warnings |
| Register `name[a][b]=x&password[x]=…` | 200 with "Enter your name." and "Use at least 8 characters." |
| Login `email[]=demo@…&password[]=Demo@1234` | Generic failure |
| `login.php?registered[]=1` | 200, no success alert, no warning |
| Login with `email=%FF%FE@x.test` | Generic failure |
| Register with password `Passw%FFrd1` | Accepted. Bcrypt hashes bytes, so this is fine. |

### Notes (not findings)

- **Email enumeration via register.** FR-1.1 AC3 requires "An account with this email already exists", so anyone can check whether an email is registered. This is by design and makes D5's timing parity mainly defence in depth. It is listed here so that nobody reads D5 as hiding which accounts exist.
- **Login CSRF (D7).** This is accepted. As noted above, D3 limits it to visitors who are logged out.
- **Password-length message.** For a multibyte password over 72 bytes (for example 19 emoji, which is 19 characters), the message says "Use 72 characters or fewer", which is not accurate for that user. This is copy for the Code and UI reviewers, not a security issue.
- **Concurrent registration.** The `23000` catch in `register.php` correctly maps a duplicate-key race to the duplicate-email message, and rethrows any other `PDOException`. This was confirmed by reading the code only; the race was not forced.
- **`current_instructor()`** drops `instructor_id` and `csrf` when the instructor row no longer exists, and accepts only an `int` ID of 1 or more. A tampered session cannot inject a string ID.
- The Phase 1 deferred items still apply. The `Server` header still shows the version (SEC-1-2, part), and strict SQL mode is still off (SEC-1-7). SEC-2-4 is a concrete case of SEC-1-7.
