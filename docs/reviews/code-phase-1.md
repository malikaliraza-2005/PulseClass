# Code review: Phase 1 (P1-8, code part)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change** | `git diff main..phase-1/foundation` (`356acce`..`13f3613`) |
| **Scope** | Everything under `pulseclass/` except `assets/vendor/`. `config.php` and `_smoke.php` (git-ignored) reviewed lightly. |
| **Result** | 0 Critical, 0 High, 2 Medium, 6 Low |

## Findings

### CODE-1-1 · Medium · Toast eviction can throw a console error
- **File:** `pulseclass/assets/js/api.js` lines 88–94 and 104–107 (`removeToast`, the `TOAST_LIMIT` loop).
- **Evidence:** When a 4th toast arrives, `removeToast()` calls `Toast.dispose()` on the oldest toast and removes it straight away. If that toast is still in its 150 ms show or hide fade, Bootstrap 5.3.9 already has a callback queued. Bootstrap's base `dispose()` sets every property, including `_element`, to `null`. The `executeAfterTransition` helper's `setTimeout` fallback then dispatches `transitionend` on the detached element, and listeners still fire on detached nodes. The queued callback runs `this._element.classList.remove(...)` on `null`, which throws `TypeError: Cannot read properties of null`. I confirmed this by reading the vendored `bootstrap.bundle.min.js`: `show()` / `hide()` → `_queueCallback` → `b(t,e,n)`, which has the `setTimeout(()=>{r||o(e)},s)` fallback, and `dispose(){…for(const t of Object.getOwnPropertyNames(this))this[t]=null}`. **Not reproduced in a browser:** the Chrome extension was not connected. It triggers when toasts come in quick succession, for example a burst of errors or a toast arriving while the oldest one is fading out. Those are the Phase 3–5 paths, and the Definition of Done requires no console errors.
- **Fix:** Don't dispose a toast while it is mid-transition. For example, evict by calling `instance.hide()`, and let the existing `hidden.bs.toast` handler do the dispose and remove. Count only toasts that aren't already hiding (for example, skip ones with the `showing` class or a pending-hide flag). Alternatively, remove the node at once and defer `dispose()` until after the fade.
- **Owner:** Frontend

### CODE-1-2 · Medium · Pages have no error handling: errors show file paths with HTTP 200
- **File:** `pulseclass/includes/init.php` (only the `IS_API` branch, lines 13–17 and 36–89, configures error handling). XAMPP `php.ini` has `display_errors=On` and `zend.exception_ignore_args=Off`.
- **Evidence:** `architecture.md` §7.2 says that for pages, "Unexpected errors are logged and the user sees a generic alert", but no file implements it. I checked with the Security Reviewer's probe `api/_probe_sec_pageexc.php`, which includes `init.php` without `IS_API` and throws. The response was **HTTP 200** with `<b>Fatal error</b>: Uncaught RuntimeException: … in C:\Users\offic\Projects\WEB LAB OEL\pulseclass\api\_probe_sec_pageexc.php:3` and the stack trace. A page warning (`_probe_sec_page.php`) is likewise printed inline with the full path. From Phase 2 onwards every page calls `db()`, so a DB outage or a PDO error would print the DSN and username, file paths and stack trace on the page.
- **Fix:** In `init.php`'s non-API branch, run `ini_set('display_errors', '0')` and install an exception handler that calls `error_log()`, sends a 500 status and prints a minimal generic HTML message. Also install a shutdown handler for fatals, mirroring the API branch. If the owner prefers to leave this until the first real page (Phase 2), record it in `docs/open-questions.md` or `deferred.md`, and fix §7.2 so it doesn't describe behaviour that isn't there. This overlaps with the Security review (SEC-10).
- **Owner:** Backend

### CODE-1-3 · Low · `json_send()` doesn't discard buffered output on the normal path
- **File:** `pulseclass/includes/functions.php` lines 22–43, and `init.php` lines 14–16.
- **Evidence:** `init.php` starts `ob_start()` for APIs "so error paths can discard it", but only the exception and shutdown handlers discard the buffer. `json_ok()` and the `json_error()` calls for 4xx simply echo after whatever is already buffered. Warnings are turned into exceptions, so the remaining risk is stray output: a debug `echo`, or whitespace or a BOM from an included file. Any of these would be prepended to the envelope and could break `response.json()` in `api.js`. Not exploited today, because `not_found.php` is the only API file.
- **Fix:** In `json_send()`, when `defined('IS_API')`, clean all output buffers before the echo, using the same loop as `$discardOutput`. This guarantees api.md §1's "the API never returns … PHP warnings" whatever the endpoint code does.
- **Owner:** Backend

### CODE-1-4 · Low · `api.js` hard-codes the login path
- **File:** `pulseclass/assets/js/api.js` line 14 (`LOGIN_PATH = '../instructor/login.php'`) and line 83.
- **Evidence:** CLAUDE.md says "Read IDs and paths from `data-*` attributes … Never hard-code paths", and the checklist says "Paths … come from `data-api-base`". The path is relative, so NFR-10 holds, and it resolves correctly from both `api/` and `../api/`. However, it couples `api.js` to the folder layout, and if `data-api-base` were missing it would resolve against the page instead.
- **Fix:** Emit `data-login-url="<?= e($rootPath) ?>instructor/login.php"` on `<body>` in `header.php` and read it in `api.js`. Alternatively, keep the constant and record the exception in `api.md` §4.
- **Owner:** Frontend

### CODE-1-5 · Low · Outline-button theme variables are incomplete, and two blocks are duplicated
- **File:** `pulseclass/assets/css/style.css` lines 22–37 (and the copy in `docs/design.md` §5).
- **Evidence:** The vendored `bootstrap.min.css` defines `.btn-outline-warning{…--bs-btn-hover-border-color:#ffc107;…--bs-btn-disabled-color:#ffc107;--bs-btn-disabled-border-color:#ffc107}`. `style.css` sets the hover **bg** to `#7A4A00` but leaves the hover and active **border** and disabled colours at the defaults. On hover, the warning button shows a yellow `#ffc107` border on a brown fill, and when disabled it shows yellow text on white. `.btn-outline-success` (`#198754`) and `.btn-outline-danger` (`#dc3545`) likewise keep Bootstrap's hover border and disabled colours instead of the marker colours. Separately, `.btn-primary` is declared twice (lines 22 and 32) and `.btn` twice (lines 37 and 50).
- **Fix:** Add `--bs-btn-hover-border-color`, plus `--bs-btn-disabled-color` and `--bs-btn-disabled-border-color` where relevant, to the three outline variants. Merge the duplicate `.btn-primary` and `.btn` rules, and update the copy in `design.md` §5 to match. The UI Reviewer may want to confirm the visual result.
- **Owner:** Frontend

### CODE-1-6 · Low · The docs don't quite match the code
- **Evidence and fix:**
  1. `architecture.md` §5 says the theme layer "sets only Bootstrap's CSS variables", and the `style.css` comment on line 3 says "variables only". In fact, lines 39–40, 45, 54–61 and 63–67 set real properties (`border-color`, `background-color`, `outline`, `box-shadow`) on Bootstrap selectors. `design.md` §5 justifies them, so the code is right and §5's wording is wrong. Fix: reword architecture §5 (and the comment) as "Bootstrap variables, plus the documented focus and surface overrides in design.md §5". *(Owner: Frontend)*
  2. `architecture.md` §5 says the bootstrap layer "must not output anything", but `init.php` lines 19–28 output a plain-text (or JSON) 500 when `config.php` is missing. This is a sensible exception. Document it in §5. *(Owner: Backend)*
  3. The P1-5 row in `phase-1-foundation.md` still says `seo_head($meta)`, while the fixed interface and the code use `seo_head(array $meta, string $rootPath)`. The "Interfaces" bullet says "`header.php` adds `?v=` … to each app script", but `footer.php` does that (via `asset_version()`). *(Owner: SEO for the P1-5 row, Frontend for the `?v=` line)*
- **Owner:** see each item

### CODE-1-7 · Low · `canonical => ''` for the app root produces no canonical link
- **File:** `pulseclass/includes/seo.php` lines 48–52 and 81–83.
- **Evidence:** SEO-6 requires a canonical link on `index.php`. The phase interface defines `canonical` as "a path relative to the app root", and for `index.php` that path is naturally `''`. The guard `$canonical !== ''` then drops both the canonical link and `og:url`, even when `APP_PUBLIC_URL` is set. I verified it in the CLI: `'canonical' => '/'` produces `https://pc.example.org/`, but `''` produces nothing.
- **Fix:** Either use `array_key_exists('canonical', $meta)` so that `''` means the root, or document in the phase file and in `seo.php`'s docblock that the root is passed as `'/'`. Settle this before Phase 3 builds `index.php`.
- **Owner:** SEO

### CODE-1-8 · Low · One invalid UTF-8 byte drops the whole JSON-LD block
- **File:** `pulseclass/includes/seo.php` lines 94–102.
- **Evidence:** `json_encode` is called without `JSON_INVALID_UTF8_SUBSTITUTE`, unlike `json_send()`. In the CLI, `['jsonld' => ['a' => "\xff"]]` emitted no `<script>` and logged `seo_head: jsonld could not be encoded`. JSON-LD will carry static strings only, so the impact is small.
- **Fix:** Add `JSON_INVALID_UTF8_SUBSTITUTE` for consistency with `json_send()`.
- **Owner:** SEO

### CODE-1-9 · Low · `apiRequest()` has no timeout, so a hung request stops polling
- **File:** `pulseclass/assets/js/api.js` lines 59–64.
- **Evidence:** `fetch` is called without an `AbortController`. Phases 4–5 poll with `setTimeout` chaining, where the next poll is scheduled "only after the current one settles" (architecture §6.3). One stalled request, for example a PHP session lock held by an endpoint that forgot `session_write_close()`, or a dropped LAN socket, freezes the Confusion Map or the question feed until the browser's own socket timeout. That can be minutes. The docs are silent on a timeout.
- **Fix:** Add an `AbortController` with a fixed timeout (for example 10 s) that rejects with `code: 'NETWORK'`. Because the docs are silent, this needs an owner decision: add the timeout to `api.md` §4, or record it in `open-questions.md`.
- **Owner:** Frontend

## Checked and found fine

- **Lint:** `php -l` is clean on all 10 PHP files (PHP 8.2.12 CLI, which matches Apache). `node --check assets/js/api.js` is clean. `mbstring`, `json` and `pdo_mysql` are loaded, and the `never` return type is valid on 8.2.
- **Architecture fit (§5):**
  - `config.php` and `config.example.php` hold constants only, and `init.php` is the only file that requires `config.php`. The other mentions are in comments and messages.
  - `functions.php` has no `$_SESSION` access and echoes only in the JSON helpers.
  - `db.php` holds only `db()`.
  - `seo.php` is loaded only by `header.php`, so API requests never load it.
  - `not_found.php` defines `IS_API` before `init.php`.
- **`init.php` order:** API mode is decided first (`display_errors=0` and `ob_start` run before anything can output). Then come the config check, config → db → functions, the timezone, the API handlers, the cookie params and `session_start()`. The handlers are installed before `session_start()`, so a session warning in an API also becomes JSON. The SEC-4 values match `architecture.md` §8: lifetime 0, path `APP_BASE_PATH/`, httponly, SameSite=Lax, `gc_maxlifetime` 14400, `use_strict_mode`.
- **API error paths (over HTTP):** I used the existing QA and Security probes. An exception, a warning, a fatal error, a parse error in `eval` and a timeout all return `500 SERVER_ERROR` JSON. The `@`-suppressed case respects `error_reporting()`. The exception log redacts 64-hex values and caps the message at 500 characters.
- **`read_json_body`:** I tested 16 inputs over HTTP. Empty and whitespace bodies give `400 "body is empty"`. `[]`, `null`, `1`, `"x"`, `[1,2]`, truncated JSON, a BOM, nesting deeper than 64 and a lone surrogate all give 400 `INVALID_INPUT`. `{}` and `{"a":1}` succeed. A form-encoded POST gives 400, and a GET to a POST-only endpoint gives 405 `METHOD_NOT_ALLOWED`. Note for Phase 3: a numeric-string key such as `{"0":1}` comes back as an int key, and nested values aren't type-checked, so the endpoints must validate field types.
- **JSON helpers:** `json_ok([])` produces `"data":{}`. The fallback body is a valid envelope. The `headers_sent()` guards are correct, and the codes used (`SERVER_ERROR`, `INVALID_INPUT`, `METHOD_NOT_ALLOWED`, `NOT_FOUND`) are all in api.md §1.1.
- **`api/.htaccess` (D2):** `api/nope.php`, `api/` and `api/x/y` all return `404 NOT_FOUND` JSON with `X-Robots-Tag: noindex`. `includes/` and `sql/` return 403. `config.php` returns 200 with an empty body, so nothing leaks.
- **`e()`:** null gives `''`, `false` gives `''`, quotes are escaped, and invalid UTF-8 becomes U+FFFD (`ENT_SUBSTITUTE`). This matches §7.5.
- **`seo_head`:**
  - Title pattern "{title} | PulseClass", or "PulseClass" alone.
  - A title over 60 characters is logged, not truncated.
  - Robots defaults to `noindex,nofollow`.
  - Canonical, `og:image` and `og:url` appear only with `APP_PUBLIC_URL`, and a trailing slash on it is trimmed.
  - `twitter:card` switches between `summary` and `summary_large_image`.
  - JSON-LD `</script>` is neutralised (`\u003C/script\u003E`).
  - Favicons use `$rootPath`.
  - All attributes go through `e()`.
- **`asset_version`:** handles a leading slash and returns `''` for a missing file or a directory. The smoke page shows `style.css?v=<mtime>`.
- **`header.php` / `footer.php`:** view variables are normalised, every asset URL is `$rootPath . 'assets/…'`, `data-api-base` is set, there is one `aria-live="polite"` `#pc-toasts` container, and all scripts are `defer`red. The `$pageScripts` allow-list regex `^[a-z0-9_-]+\.js$` is applied. The smoke page HTML has 0 notices or warnings and is served gzip-compressed.
- **`api.js`:** a `'use strict'` IIFE. The only globals are `apiRequest` and `showToast`, the signatures match api.md §4, and there is no `innerHTML` (toasts use `createElement` and `textContent`). The CSRF header is added only when the meta tag is present. A 401 redirects and then rejects. A non-envelope response becomes `SERVER_ERROR`, and a network failure becomes `NETWORK`. It stays within ES2017 syntax.
- **NFR-10:** `/pulseclass` appears only in `config*.php` and `robots.txt`.
- **Conventions:**
  - PHP functions are `snake_case` and constants are `UPPER_SNAKE`.
  - No pure-PHP file has a closing `?>`.
  - There are no tabs and no trailing whitespace.
  - Indentation is 4 spaces in PHP.
  - Every custom class is prefixed `pc-`. Bare Bootstrap selectors appear only inside the theme layer, and after it there are only `pc-` classes and the base element typography that design.md §5 allows.
  - There is no `setInterval`, `console.*` or `eval` in the app code.
- **DB:** `SET time_zone = ?` works as a server-side prepared statement. The probe shows a DB time zone of `+05:00`, and PHP and DB "now" agree. `ATTR_EMULATE_PREPARES=false` and `ERRMODE_EXCEPTION` are set. `schema.sql` uses the table names from database.md, including `lectures`, not `sessions`.
- **`.htaccess`:** every block is inside `<IfModule>` (D5). Measured cache headers: `style.css` gets `max-age=31536000`, favicons get 604800, and PHP pages get no-store from the session cache limiter.
- **`_smoke.php` (temporary):** it follows the page pattern. Its inline script is acceptable for a throwaway page. Delete it after Gate 1 (D7).

## Notes for the Lead (not findings)

- **Probe files in the web root:** 20 untracked probe files (`pulseclass/api/_probe_qa_*.php`, `_probe_sec_*.php`) from the parallel QA and Security reviews are in the served app folder, which is junctioned into htdocs. They must be deleted before Gate 1 and must never be committed. I used some of them read-only as evidence above.
- **Sessions on every API request:** every API request, including `not_found.php`, starts a session and sends `Set-Cookie`. This is harmless, and I'm not suggesting any extra machinery to avoid it.
- **Unverified:** I did not run CODE-1-1 in a browser, because the Chrome extension was not connected. I did not test CODE-1-9 or the visual result of CODE-1-5 in a browser either.

## Re-verification (round 2)

| | |
| --- | --- |
| **Date** | 2026-12-01 |
| **Change** | `git diff 13f3613..d8b8b12` (commit `d8b8b12`, "fix review round 1 findings") |
| **Result** | All 9 round-1 findings are closed: 8 fixed, 1 closed with no action. 1 new Low (CODE-1-10). 0 Critical, 0 High, 0 Medium open. |

**How I checked.** `php -l` is clean on every app file (the only parse error is the Security Reviewer's deliberate `api/_probe_sec_aparse.php`), and `node --check api.js` is clean. I made six temporary probes, `pulseclass/api/_probe_code_{api,api4xx,pexc,pbig,pfatal,pwarn}.php`, requested them over HTTP, and then **deleted** them (`ls api | grep -c _probe_code_` gives 0). I ran `seo_head` in the CLI from the scratchpad. The browser extension was still not connected, so I checked the two JS fixes by reading them against the vendored Bootstrap source only.

| ID | Status | Evidence |
| --- | --- | --- |
| CODE-1-1 | **Closed** (by code reading; not run in a browser) | Eviction now calls `instance.hide()` (`evictToast`), and the toast is disposed only from `hidden.bs.toast` (`{ once: true }`), which Bootstrap fires as the *last* statement of its hide callback. Toasts already leaving (marked `data-pc-hiding` by `evictToast` or by `hide.bs.toast`) are not counted again. Case checked: a toast evicted while still fading in. Both queued callbacks fire on the same `transitionend` (or on the same-length fallback timer) in the order they were registered. The show callback runs first and schedules autohide. Then the hide callback fires `hidden`, and our `dispose()` clears that timer (`_clearTimeout`). No callback is left to run on a nulled `_element`. |
| CODE-1-2 | **Closed** | `init.php` now sets `display_errors=0`, `log_errors=1` and `zend.exception_ignore_args=1` for every request, and the root `.htaccess` does the same through `php_flag` (it covers parse errors too). A page exception (`_probe_code_pexc`) gives **500** with the generic "Something went wrong" HTML; the partial output is discarded and there is no path. A page fatal (undefined function, `_probe_code_pfatal`) gives **500** with the same page. A page warning (`_probe_code_pwarn`) prints nothing, and the page continues with 200. Apache's `error.log` has `PulseClass page RuntimeException: code probe page exc in …:4`. `architecture.md` §7.2 now describes this. |
| CODE-1-3 | **Closed** | `json_send()` now clears every buffer. `_probe_code_api` echoes `STRAY<b>` before `json_ok()`, and the body is pure JSON (214 bytes, starts with `{"status"`). The 4xx path (`_probe_code_api4xx`) is also pure JSON. The loop stops if a buffer can't be removed (`@ob_end_clean()` returns false), so it can't loop forever. |
| CODE-1-4 | **Closed, no action** | Accepted in `deferred.md`: the path is relative to `data-api-base`, and api.md §4 specifies the 401 redirect to the instructor `login.php`. I agree; NFR-10 is unaffected. |
| CODE-1-5 | **Closed** | `.btn-outline-success`, `-warning` and `-danger` now set hover, active and disabled colour and border colour (warning: hover border `#7A4A00`, disabled `#7A4A00`/`#B26A00`). The duplicate `.btn-primary` and `.btn` blocks are merged into one rule each. `.btn-secondary` and `.btn-danger` are themed too. The copy in `design.md` §5 was updated in the same commit. I didn't check the visual result. |
| CODE-1-6 | **Closed** | (1) `architecture.md` §5 (line 113) now allows the documented property overrides, and the comment on `style.css` line 3 matches. (2) §5 (line 105) now allows the plain-text 500 for a missing config and the handlers' error responses. (3) The P1-5 row says `seo_head($meta, $rootPath)`, and the interfaces bullet credits `?v=` to `header.php` for `style.css` and to `footer.php` for scripts. |
| CODE-1-7 | **Closed** | `isset($meta['canonical'])` is used now. CLI results with `APP_PUBLIC_URL='https://pc.example.org'`: `''` gives `https://pc.example.org/`, `'/'` gives the same, `'join.php'` gives `…/join.php`, and a missing key or `null` gives no canonical. `og:url` uses the same test. |
| CODE-1-8 | **Closed** | `JSON_INVALID_UTF8_SUBSTITUTE` was added. `['jsonld' => ['a' => "\xff"]]` now outputs `<script type="application/ld+json">{"a":"\uFFFD"}</script>`, with U+FFFD as a literal character, instead of dropping the block. |
| CODE-1-9 | **Closed** (by code reading) | An `AbortController` aborts after `REQUEST_TIMEOUT_MS = 10000`. The abort is caught around both `fetch()` and `response.json()` and turned into `NETWORK` with status 0, and the timer is cleared in `finally`. The code degrades gracefully if `AbortController` is missing. The owner's default is recorded in `api.md` §4 and `open-questions.md` Q9. A POST that times out may still have been applied on the server: votes are idempotent upserts, upvotes have a unique key, and the 30 s `TOO_FAST` throttle stops a retried question being posted twice, so a timeout is safe for every planned endpoint. |

### Regression review of the new code

- **`init.php` page handlers.** These are fine. They are installed only when `IS_API` is not defined, so API requests keep the JSON handlers. Both share `$logThrowable`, which redacts 64-hex values and caps messages at 500 characters. The temporary closures are `unset`. One known limit, with no action needed: if a page has already flushed more than `output_buffering` (4096 bytes) when it throws, the headers are sent. The handler then correctly prints nothing more, so the user gets a truncated page with status 200, and the error is still logged (`_probe_code_pbig`: 9000 bytes, then logged `code probe big`). Phase 2+ pages do their logic before `header.php`, so this won't come up in practice.
- **Session save path and name.** These work. `session_name()` is `PULSECLASS`, and the cookie is `PULSECLASS=…; path=/pulseclass/; HttpOnly; SameSite=Lax`. `session_save_path()` is `C:\Users\offic\AppData\Local\Temp\pulseclass_sessions` (Apache runs as the user, so `sys_get_temp_dir()` is the user's Temp). gc is 1/1000 with `gc_maxlifetime` 14400, now applied only to PulseClass's own files. The fallback when the directory isn't writable logs and keeps PHP's default path. Note: if Apache is ever run as a Windows service, `sys_get_temp_dir()` becomes the service account's Temp. The code handles that, but the folder moves. `architecture.md` §8 SEC-4 documents the name and the path.
- **`.htaccess` hardening.** No 500s: the smoke page returns 200 with 0 notices and `api/nope.php` returns the 404 JSON. `X-Content-Type-Options: nosniff` is present on all responses, and `X-Powered-By` is absent.
- **Toast container moved to `footer.php`.** Fine. It's still the single `#pc-toasts` with `aria-live="polite"`. The removed `.pc-toasts` CSS has no remaining references, and the `bottom-0 end-0` utilities position it.
- **`footer.php` regex** is now `\A…\z`. This is stricter: a filename followed by a trailing newline no longer passes `$`.

### New finding

#### CODE-1-10 · Low · `textarea.form-control` doesn't get the 44 px minimum
- **File:** `pulseclass/assets/css/style.css` (the `.form-control, .form-select { … min-height: 44px; }` rule).
- **Evidence:** Bootstrap's `textarea.form-control{min-height:calc(1.5em + .75rem + calc(var(--bs-border-width) * 2))}` has higher specificity (0,1,1) than `.form-control` (0,1,0), so it wins even though `style.css` loads later. That gives a textarea a minimum of about 38 px. The `-sm` and `-lg` textarea rules behave the same way. In practice a textarea with `rows="2"` or more is taller than 44 px anyway, so this only matters for a single-row textarea, such as a question box built as `<textarea rows="1">`.
- **Fix:** Add `textarea.form-control` to the selector in the theme layer, or give question textareas `rows` of at least 2. Pick this up when the question form is built (Phase 3).
- **Owner:** Frontend

### Notes for the Lead
- Security probe files are still in the web root (`pulseclass/_probe_sec_p*.php` and `pulseclass/api/_probe_sec_a*.php`, 11 files, untracked). All the earlier QA and Security probes are gone. My own `_probe_code_*` files are deleted.
