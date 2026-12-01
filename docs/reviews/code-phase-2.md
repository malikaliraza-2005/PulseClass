# Code review: Phase 2 (P2-7, code part)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change** | `git show c92835d` (branch `phase-2/instructor-accounts`) |
| **Scope** | `pulseclass/includes/{auth,init,functions,header}.php`, `pulseclass/instructor/{register,login,logout,dashboard}.php`, `pulseclass/assets/js/forms.js`, the theme-layer additions in `pulseclass/assets/css/style.css`, and the doc changes in the same commit |
| **Result** | 0 Critical, 0 High, 0 Medium, 7 Low |

## Findings

### CODE-2-1 · Low · The same logic is copied across files instead of living in `includes/`
- **Files:**
  1. **Output-buffer discard loop, 4 copies:** `includes/init.php` lines 57–63 (`$discardOutput`), `includes/functions.php` lines 37–41 (`json_send`) and 138–142 (`redirect`), and `includes/auth.php` lines 141–145 (`forbidden_page`).
  2. **Email normalisation:** `instructor/register.php` line 25 and `instructor/login.php` line 24 (`mb_strtolower(trim(post_string('email')), 'UTF-8')`). SEC-5 makes this a rule ("Emails are trimmed and lowercased before they are stored or looked up"), so it needs a single definition. If the two copies drift apart, a registered account can no longer log in.
  3. **"Logged in, so go to the dashboard" guard (D3):** `register.php` lines 11–13 and `login.php` lines 11–13.
  4. **POST detection:** `($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'` appears in `register.php` line 23, `login.php` line 23 and `logout.php` line 10. Phase 3 (`create.php`) and Phase 6 (`end.php`) will add more copies.
  5. **Smaller items:** the `$invalidClass` / `$invalidAttr` closures in `register.php` lines 86–91 will be needed again by `create.php` in Phase 3. In `register.php` lines 15–18, the limits are constants, but the messages (lines 34, 40, 46, 48) and the HTML attributes (`maxlength="100"`, `minlength="8"`) repeat the numbers as literals.
- **Evidence:** CLAUDE.md: "Shared logic goes in `includes/`, never copied between files." Items 1 and 2 are real duplication. Items 3–5 are small, but each one will be copied again in the next phase.
- **Fix:**
  - Add `discard_output(): void` to `functions.php` and call it from all four places. `init.php` can use it because `functions.php` is loaded before the handlers.
  - Add `normalize_email(string $raw): string` and `is_post(): bool` to `functions.php`.
  - Optionally add `redirect_if_logged_in()` to `auth.php`.
  - Build the messages from the constants, for example `'Use at least ' . PASSWORD_MIN_CHARS . ' characters.'`.
  - Add the new helpers to the `architecture.md` §4 tree.
- **Owner:** Backend

### CODE-2-2 · Low · Invalid UTF-8 input is silently stored as `?`
- **File:** `includes/functions.php` lines 151–155 (`post_string`) and `instructor/register.php` lines 24 and 31–35. The DB session runs with the global `sql_mode` `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`, which is not strict.
- **Evidence:** Reproduced over HTTP. A POST to `register.php` with `name=Bad%FCname` returned `302 login.php?registered=1`, and the row was stored as `Bad?name` (`HEX 4261643F6E616D65`). MariaDB swapped the invalid byte for `?` and gave no error. `mb_strlen()` counts the invalid byte as one character, so the length checks pass. A browser always sends valid UTF-8, so in Phase 2 this only matters for scripted clients and has little impact. Two things raise its importance later:
  - It is the input path that Phase 3–5 text (titles, topics, questions) will reuse.
  - In Phase 3, two topics that differ only in invalid bytes become equal after the `?` substitution. That trips `UNIQUE(lecture_id, topic_name)` with SQLSTATE `23000`, which FR-1.5 AC2's retry loop would mistake for a PIN collision.
  - Related, and in the Security Reviewer's area: `trim()` does not remove Unicode spaces, so a name made only of U+00A0 or U+3000 passes the "not empty" check.
- **Fix:** In `post_string()` (or a new validation helper), reject or empty any value that fails `mb_check_encoding($value, 'UTF-8')`, so it hits the normal "Enter your name." path. As a backstop, `db()` could run `SET SESSION sql_mode = CONCAT(@@sql_mode, ',STRICT_ALL_TABLES')`, which turns silent corruption into an exception and the generic 500 page. Record whichever is chosen in `architecture.md` §7.5 or SEC-1.
- **Owner:** Backend

### CODE-2-3 · Low · The D5 dummy hash has a fixed cost, so the timing equality depends on the PHP version
- **File:** `instructor/login.php` line 17 (`DUMMY_PASSWORD_HASH = '$2y$10$…'`).
- **Evidence:** In the CLI on PHP 8.2.12, `password_get_info()` reports bcrypt cost 10 and `password_needs_rehash($dummy, PASSWORD_DEFAULT)` is `false`, so today the unknown-email path costs the same as a wrong password. PHP 8.4 raises the default bcrypt cost to 12. After an upgrade, every real hash would be rehashed to cost 12 at login (lines 40–43), but the dummy hash would stay at cost 10. An unknown email would then answer about 4× faster, and D5 would quietly stop holding.
- **Fix:** Add a comment that ties the constant to `PASSWORD_DEFAULT`'s cost. Better, on the unknown-email path call `password_verify($password, password_hash('x', PASSWORD_DEFAULT))`. Hashing costs the same as verifying, so the two paths stay equal on any PHP version.
- **Owner:** Backend

### CODE-2-4 · Low · The password-length message says "characters", but the limit is in bytes
- **File:** `instructor/register.php` lines 47–49.
- **Evidence:** The check is `strlen($password) > 72` (bytes, which is correct for bcrypt and D4), but the message reads "Use 72 characters or fewer." Take a 40-character password in Urdu (2 bytes per letter, 80 bytes): it is rejected, and the message tells the user something that is not true for their password. D4 asks for "a clear message".
- **Fix:** Reword it so it stays true for any script, for example "That password is too long. Use a shorter one (72 bytes at most, which is fewer letters in some languages)." Or keep the current wording only when `mb_strlen() === strlen()`. Keep `requirements.md`/SEC-5 consistent with the result.
- **Owner:** Backend (copy: UI)

### CODE-2-5 · Low · The double-submit guard can leave the submit button disabled after Back
- **File:** `assets/js/forms.js` lines 80–84.
- **Evidence:** On a valid submit, the button is disabled and never re-enabled. If the browser restores the page from the back/forward cache, the user returns to a form with a dead submit button. The pages send `Cache-Control: no-store`, which keeps most browsers from using bfcache for them today, so this is unlikely in practice. However, the script depends on that header without saying so, and Chrome has been relaxing the no-store exclusion. I didn't reproduce it in a browser.
- **Fix:** Add `window.addEventListener('pageshow', function (e) { if (e.persisted) { /* re-enable the submit buttons of form.pc-validate */ } })`, or note the dependency on no-store in the file header.
- **Owner:** Frontend

### CODE-2-6 · Low · The docs don't quite match the code
- **Evidence and fix:**
  1. **`architecture.md` §4 tree, lines 54–57 (`init.php`):** it still says "if IS_API: display_errors off …". Since Phase 1 round 2, display errors are off for every request, pages have their own exception and shutdown handlers, and since this commit every request is buffered (`ob_start()`) and gets `session_cache_limiter('nocache')`. Fix: describe both branches, plus the buffering and cache-limiter lines. *(Owner: Backend)*
  2. **`architecture.md` §5 Styles row (line 115):** it lists the allowed property overrides as "(focus glows, input background, control heights)". The new theme layer also sets `font-size` on `.invalid-feedback, .form-text`, which Bootstrap hard-codes. That is allowed by the rule but not covered by the list. Fix: add "feedback and helper text size". *(Owner: Frontend)*
  3. **`design.md` §5 prose (line 284):** "Phase 1 added these groups …" doesn't cover the Phase 2 additions:
     - the alert `--bs-*-text-emphasis` and `-bg-subtle` values, which also contradict the note "Their defaults are acceptable" a few lines below;
     - `--bs-link-color` and `--bs-link-hover-color`, `--bs-body-color-rgb` and `--bs-emphasis-color`;
     - the 6 px radius on `btn-sm` and `btn-lg`, and the `.btn-link` disabled colour;
     - `.table`, `.badge`, and the 1rem feedback text.

     Fix: add a "Phase 2 added" bullet and update the alerts note. *(Owner: Frontend)* The code block itself is fine: it is **byte-identical** to `style.css` (see below).
  4. **`phases/phase-2-instructor-accounts.md` line 23 (forms.js interface):** it says forms.js fills "each field's `.invalid-feedback`". The code actually finds the feedback element through a `data-feedback="<id>"` attribute (`forms.js` lines 15–18), and every field in the three forms carries it. Without that attribute, a field gets `is-invalid` but no message. Fix: document `data-feedback` in the interface and in the forms.js line of the §4 tree. *(Owner: Frontend)*
  5. **`api.md` §3 (logout row):** it lists `POST` only. The code answers a GET with a 302 to `dashboard.php` (`logout.php` lines 9–12), which is sensible. Fix: add "GET → 302 `dashboard.php`" to the row. *(Owner: Backend)*
  6. **Generic 500 wording:** `design.md` §10 (line 534) specifies "Something went wrong on the server. Try again.". The page in `init.php` (lines 105–117) says "Please reload the page. If it keeps happening, tell your instructor." That text came from Phase 1, but from Phase 2 onwards instructors see it too, where "tell your instructor" makes no sense. Fix: use the §10 text, or update §10. *(Owner: UI copy, then Backend)*
- **Owner:** see each item

### CODE-2-7 · Low · `forms.js` uses `var`, while `api.js` uses `const`
- **File:** `assets/js/forms.js` (every declaration, for example lines 16, 21, 25, 32, 62, 66, 88, 104).
- **Evidence:** Both are allowed under ES2017, and the file is otherwise clean: it is a `'use strict'` IIFE with no globals, no `innerHTML`, no `setInterval` and no `?.` or `??`. It is simply inconsistent with `api.js`, which uses `const` throughout. Phases 3–6 will copy one style or the other.
- **Fix:** Use `const` and `let`, as `api.js` does. Alternatively, pick one style and add it to the CLAUDE.md JS conventions.
- **Owner:** Frontend

## Checked and found fine

- **Lint:** `php -l` is clean on all 11 files in `includes/` and `instructor/` (PHP 8.2.12 CLI), and `node --check forms.js` is clean. There are no tabs and no trailing whitespace, PHP uses 4-space indents and JS uses 2-space indents (matching `api.js`). No pure-PHP file has a closing `?>`. `auth.php` closes and reopens PHP only inside `forbidden_page()` for its template. `register.php`, `login.php` and `dashboard.php` each have the `/* ---- view ---- */` marker, and `logout.php` has no view.
- **Naming:** PHP functions are `snake_case` (`current_instructor`, `post_string`), locals are `$camelCase` (`$instructorId`, `$passwordConfirm`) and constants are `UPPER_SNAKE`. JS uses `camelCase`. CSS adds only `pc-` classes (`pc-skip-link`, `pc-badge-ended`, `a.pc-wordmark`), and every Bootstrap selector stays inside the theme layer.
- **Theme layer vs design.md §5:** I extracted both blocks, from `/* ===== Theme layer` to `/* ===== End theme layer ===== */`, and compared them with `cmp`. They are **byte-identical** (96 lines, CRLF in both working copies).
- **Interfaces (phase file):**
  - `current_instructor(): ?array`, `require_login(): array`, `login_instructor(int)`, `logout_instructor()`, `csrf_field(): string`, `csrf_check(): void`, `forbidden_page(string, string): never` and `redirect(string): never` all match.
  - `require_owner`, `voter_token` and `require_active_lecture` are correctly left for later phases.
  - The `$instructor` view variable drives the navbar.
- **Module boundaries (§5):**
  - `auth.php` renders only the minimal 403 page.
  - `functions.php` doesn't touch `$_SESSION`.
  - `header.php` reads `$_SESSION['csrf']` only for the meta tag.
  - Only `instructor_id` and `csrf` are used as session keys (D2: none added).
  - The pages follow PRG and do all their logic before `header.php`.
- **Over HTTP** (`curl` with a cookie jar against http://localhost/pulseclass/):
  - **Logged out:** `dashboard.php` → 302 `login.php`, and a GET to `logout.php` → 302 `dashboard.php`.
  - **Login failures:** a wrong email, a wrong password and array inputs (`email[]`, `password[]`) all give 200 with "Invalid email or password." and no warnings.
  - **Login success:** the email was sent as `  DEMO@pulseclass.test ` (padded, upper case). The response was 302 `dashboard.php` with a **new** `PULSECLASS` session ID (fixation check). The cookie flags are `path=/pulseclass/; HttpOnly; SameSite=Lax`.
  - **Dashboard:** 200. Pages send `Cache-Control: no-store, no-cache, must-revalidate` (D6). There are 0 PHP warnings or notices in the HTML, and the Apache error log has no entries for `instructor/`.
  - **Logged in:** `login.php` and `register.php` → 302 `dashboard.php` (D3).
  - **Logout CSRF:** no token, a wrong token and `csrf[]=` all give **403** "Page expired" with the CSRF wording from api.md §3. A valid token gives 302 `login.php` with `PULSECLASS=deleted; Max-Age=0; path=/pulseclass/`. Replaying the old cookie afterwards → 302 `login.php`, so the session really is destroyed. The token is also accepted from the `X-CSRF-Token` header.
  - **Register:**
    - Empty fields, and array inputs, give all 4 messages.
    - A whitespace-only name, `a@b`, a 7-character password, a 73-byte password and a mismatched password each give their own message.
    - The name and email are kept on error, the passwords are cleared (FR-1.1 AC2), and every failing field has `is-invalid` and `aria-invalid`.
    - A duplicate email in different case gives "An account with this email already exists." (AC3). `<b>X</b>` as a name is echoed escaped.
    - A 101-character name is rejected. Success → 302 `login.php?registered=1` (AC4).
    - The `23000` race fallback is correct: `PDOException::getCode()` is the SQLSTATE string.
  - **Deleted instructor:** I logged in a test account, deleted its row, and reloaded `dashboard.php` → 302 `login.php`. `login.php` then rendered normally, and `logout.php` → 302 `login.php`. The stale login is dropped as §7.1 says.
- **Login logic:**
  - An empty email skips the query but still runs `password_verify` against the dummy hash (D5).
  - The dummy hash is a valid 60-character bcrypt hash at cost 10, so it never matches.
  - `password_needs_rehash` runs before `login_instructor()`.
  - `$_SESSION['csrf']` is a 64-hex value from `random_bytes(32)` (FR-1.2 AC1).
- **Logout order:** method → logged in → CSRF → destroy, as in architecture §6.2. `logout_instructor()` uses `session_unset()` and `session_destroy()` and expires the cookie with the parameters it was set with (FR-1.2 AC3).
- **Dashboard:**
  - The query is prepared and scoped to `instructor_id`, `ORDER BY created_at DESC, id DESC`, which the `idx_lectures_instructor` index covers.
  - Open live appears only on active lectures, and Summary on every lecture. End is deferred to Phase 6 (D1).
  - Created is hidden below `md`, and the empty-state wording matches design.md §6.4.
  - Every output goes through `e()`.
  - The link targets match api.md §3: `create.php`, `live.php?lecture_id=` and `summary.php?lecture_id=`.
- **`forms.js`:**
  - It finds fields through `form.elements` plus `willValidate`.
  - `data-match` is handled with `setCustomValidity`, and editing the password re-checks its confirmation.
  - Feedback text is set with `textContent` and cleared when a field becomes valid.
  - The first invalid field gets focus.
  - The toggle buttons render `hidden` and are revealed only by JS, so there is no dead control without JS. The toggle keeps its name and flips `aria-pressed`.
- **`init.php`:** `ob_start()` covers every request, and `redirect()` and `forbidden_page()` clear it correctly. `session_cache_limiter('nocache')` is set before `session_start()`.

## Notes for the Lead (not findings)

- **Test data:** registering creates real rows. I created three test accounts (`x@y.test`, `codereview-p2@pulseclass.test`, `codereview-p2b@pulseclass.test`) and **deleted** them afterwards. The `instructors` table still holds 14 non-demo accounts from the QA and Security reviews (`qa-*`, `sec-*`, a quoted-local-part XSS email). Reseed before Gate 2 or the demo.
- **For Phase 3 (from CODE-2-2):** the DB collation is `utf8mb4_unicode_ci`, which treats `é` and `e` as equal. PHP's case-insensitive duplicate-topic check (`mb_strtolower`) does not. So "Café" and "Cafe" pass the PHP check, hit `UNIQUE(lecture_id, topic_name)` with `23000`, and `create.php` must not take that for a PIN collision (FR-1.5 AC2). Check which constraint failed, or compare topics with the DB's rules.
- **Not run in a browser:** CODE-2-5 (bfcache) and the client-side behaviour of `forms.js` were checked by reading the code only. The UI Reviewer covers the visual and keyboard checks.
