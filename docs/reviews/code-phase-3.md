# Code review: Phase 3 (P3-9, code part)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change** | `git show f033079` (branch `phase-3/create-and-join`) |
| **Scope** | `pulseclass/includes/{functions,auth,header,footer}.php`, `pulseclass/instructor/{create,live}.php`, `pulseclass/index.php`, `pulseclass/join.php`, `pulseclass/assets/js/{forms,create,live}.js`, the new PIN, live and student sections of `pulseclass/assets/css/style.css`, and the doc changes in the same commit |
| **Result** | 0 Critical, 0 High, 0 Medium, 9 Low |

## Findings

### CODE-3-1 · Low · The DB-collation duplicate path names no row, and its message can be wrong
- **File:** `instructor/create.php` lines 97–105 (catch), 137–139 (summary link).
- **Evidence:** Reproduced over HTTP with UTF-8 percent-encoded topics. `Café` + `Cafe`, `Straße` + `Strasse`, and `A<U+200B>B` + `AB` each pass the PHP check, hit `UNIQUE(lecture_id, topic_name)`, and come back as 200 with "Two topics are too similar (they differ only in accents or case). Rename one." The rollback works: no lecture row is left behind (lecture count was the same before and after). However:
  - No topic input gets `is-invalid` or `aria-invalid`, so the user has to find the pair themselves.
  - The summary link always points at `#topic-1`, which is often not one of the two.
  - The wording is wrong for the cases that reach it. Case is already caught by PHP, and `ß`/`ss` or a zero-width space is not "accents".
- **Fix:** Find the pair with the database's own comparison and flag the later row in `$topicErrors`, like the PHP duplicate check does. For example, before the insert, run `SELECT ? = ?` for each pair of topics (the session collation is `utf8mb4_unicode_ci`), or do it only inside the catch. Then use a neutral per-row message such as "This topic is too similar to topic 2." (6 topics means at most 15 comparisons.)
- **Owner:** Backend

### CODE-3-2 · Low · Any SQLSTATE 23000 on the lecture INSERT counts as a code collision
- **File:** `instructor/create.php` lines 80–84, and the same check in the topic catch at line 98.
- **Evidence:** SQLSTATE `23000` covers every integrity violation, not just duplicate keys. I checked this in a CLI script (inside a transaction that was then rolled back):
  - A duplicate `lecture_code` gives `getCode() === '23000'` with errno **1062** (`uq_lectures_code`), and the transaction stays usable. The next INSERT succeeds, so the retry design is sound.
  - An INSERT with a missing `instructor_id` **also** gives `'23000'`, with errno **1452** (FK). This happens if the instructor row is deleted between `require_login()` and the INSERT. `create.php` would then generate 5 more codes against a guaranteed failure and show the generic error, where it should rethrow to the logged 500 handler.
- **Fix:** Retry only when `($ex->errorInfo[1] ?? 0) === 1062`, and rethrow everything else. In the topic catch, also require 1062, so that only the topic unique key leads to the "too similar" message.
- **Owner:** Backend

### CODE-3-3 · Low · Thresholds and tokens are hard-coded in JS, and limits are repeated as literals in `create.php`
- **Files:**
  - `assets/js/create.js` line 20 (`HELP_FULL = "That's the maximum of 6 topics."`), line 21 (`REMOVE_TITLE = 'A lecture needs at least 3 topics.'`) and lines 17–18 (fallbacks `|| 3`, `|| 6`). `MIN` and `MAX` are read from `data-min`/`data-max`, but the text that explains them is not.
  - `assets/js/live.js` line 8 (`QR_SIZE = 192`, repeated in `style.css` `.pc-qr { width: 192px }`) and line 26 (`colorDark: '#1B2433'`, a copy of `--pc-ink`).
  - `instructor/create.php`: the constants exist (lines 13–16), but the messages repeat them as literals (lines 40, 45, 56, and the helper at line 200 "3 to 6 topics"), as do the HTML attributes (`maxlength="150"` line 171, `maxlength="100"` line 188). This is CODE-2-1 item 5 again.
- **Evidence:** CLAUDE.md and architecture §5 say front-end pages must not "hard-code paths, IDs or thresholds". If `TOPICS_MAX` changes, the button state follows it but the helper text does not.
- **Fix:**
  - Render the two JS strings from PHP as `data-full-message` and `data-min-message` on `#topic-list`, built from the constants, and drop the numeric fallbacks (return early if the attributes are missing).
  - Read the QR ink with `getComputedStyle(document.documentElement).getPropertyValue('--pc-ink').trim()`.
  - Build the PHP messages and `maxlength` values from `TITLE_MAX_CHARS`, `TOPIC_MAX_CHARS`, `TOPICS_MIN` and `TOPICS_MAX`.
- **Owner:** Frontend (JS), Backend (create.php)

### CODE-3-4 · Low · Small duplications that belong in `includes/`
- **Files and evidence:**
  1. **Topic list query:** the same `SELECT id, topic_name FROM topics WHERE lecture_id = ? ORDER BY id` appears in `instructor/live.php` line 21 and `join.php` line 34. Phase 4 (`get_live_stats`), Phase 6 (`summary.php`) and the student poll will need it again. FR-1.4 AC4 makes `ORDER BY id` a rule, so it should have one definition.
  2. **`lecture_id` parsing:** `filter_var($_GET['lecture_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])` is in `live.php` line 12. `summary.php`, `end.php` and every instructor API will repeat it.
  3. **Token format check:** the regex `/\A[0-9a-f]{64}\z/` appears twice in `auth.php` (line 231 in `issue_voter_token()` and line 243 in `voter_token()`).
  4. **`error_page()` hard-codes `$rootPath = '../'`** (`auth.php` line 154). Today only instructor pages reach it. Phase 4 and later make `require_owner()` and `csrf_check()` more widely used, and a root-level caller would get broken CSS and links.
- **Fix:**
  - Add `lecture_topics(PDO $pdo, int $lectureId): array` (for example to `auth.php`'s neighbour, or to a small `includes/lectures.php`; record the choice in the architecture §4 tree).
  - Add `get_positive_int(string $key): int` (0 when invalid) to `functions.php`.
  - Write `issue_voter_token()` as `if (voter_token($lectureId) === null) { … }`.
  - Make `error_page()` build its links from `APP_BASE_PATH` (absolute paths), or take `$rootPath` as a parameter.
- **Owner:** Backend

### CODE-3-5 · Low · Removing a topic row leaves stale error states
- **File:** `assets/js/create.js` lines 113–131 (remove handler), with `forms.js` lines 108–124 (input handler).
- **Evidence (code reading):** The event order on typing is correct. The `input` event bubbles from the input to `#topic-list` (create.js `checkDuplicates`) and only then to the form (forms.js), so the custom validity is always updated before forms.js reads it, whatever order the scripts load in. Removing a row is different, because it fires no `input` event:
  - **Stale error after removal:** suppose rows "SQL" and "sql" have been submitted, so row 2 is red with "This topic is already in the list.". If the user removes row 1, `checkDuplicates()` clears row 2's custom validity, but forms.js never re-runs `showState()`. The row stays red, with the message and `aria-invalid`, until the user next types.
  - **Stale summary links:** after a server round trip, the summary alert links (`#topic-3`) go stale as soon as `renumber()` shifts the ids.
  - **Missed new duplicate:** after a failed submit, if a user edits row 1 so that it now equals row 2, row 2 is not flagged until the next submit. forms.js re-checks only fields that are already `is-invalid`.
- **Fix:** After a removal, and at the end of `checkDuplicates()`, dispatch a bubbling `input` event on a remaining topic input (`new Event('input', { bubbles: true })`). forms.js then re-checks every field that is already invalid. In forms.js, also re-check any field whose `validity.customError` changed. Hide or drop the server summary alert once the rows are renumbered, or point its links at stable ids.
- **Owner:** Frontend

### CODE-3-6 · Low · A QR library failure leaves an empty canvas in the join panel
- **File:** `assets/js/live.js` lines 21–32.
- **Evidence:** I read the vendored library, which is the davidshimjs `QRCode` API. The options `text`, `width`, `height`, `colorDark`, `colorLight` and `correctLevel`, and `QRCode.CorrectLevel.M`, are all correct. The constructor's drawing object appends a `<canvas>` and a hidden `<img>` to the box **before** `makeCode()` runs. If `makeCode()` throws (this library throws "code length overflow" for some text lengths, which a long `APP_PUBLIC_URL` could reach), the `catch` returns and leaves a blank 192 px canvas under the URL. The error is also swallowed silently.
- **Fix:** In the `catch`, empty the box (`while (box.firstChild) box.removeChild(box.firstChild);`), set `box.hidden = true`, and optionally `console.warn` the error. Then the PIN and URL stand alone, as the comment on line 19 intends.
- **Owner:** Frontend

### CODE-3-7 · Low · `aria-label` on a `<p>` is not reliably announced
- **File:** `instructor/live.php` line 60 (`<p class="pc-pin" aria-label="Code 6 A Y E Z N">`).
- **Evidence:** ARIA 1.2 does not allow naming the `paragraph` role (or `generic`). Screen readers commonly ignore the label and read the text "6AYEZN" as one word, which defeats the purpose of spelling it out.
- **Fix:** Use `<p class="pc-pin"><span aria-hidden="true">6AYEZN</span><span class="visually-hidden">Code 6 A Y E Z N</span></p>`. The UI Reviewer may also want to check that the heading "Join with code …" and the PIN don't read the code twice.
- **Owner:** Frontend (confirm with the UI Reviewer)

### CODE-3-8 · Low · The PIN input on `index.php`: the server error isn't tied to the field, and a pasted code with spaces fails client-side
- **File:** `index.php` lines 61–73.
- **Evidence:**
  - With `?error=…`, the input gets `is-invalid` and `aria-invalid="true"`, but its `aria-describedby` (`#code-feedback`) is empty. The reason is only in the separate alert below the form, so a screen-reader user hears "invalid" with no explanation when focused on the field.
  - FR-2.1 AC2 accepts surrounding spaces on the server, but `maxlength="6"` truncates a pasted `" K7QM3X "` to `" K7QM3"`, and the `pattern` then fails with "The code has 6 letters and numbers.". The attributes themselves are fixed by FR-2.1 AC1.
- **Fix:**
  - Also print the error text into `#code-feedback`, or add the alert's id to the input's `aria-describedby`.
  - For paste, either accept it as a known limitation in FR-2.1, or add a tiny `paste` handler that strips whitespace. That would be a behaviour change, so it is the owner's call.
- **Owner:** Frontend; owner decision for the paste behaviour

### CODE-3-9 · Low · The docs don't quite match the code
- **Evidence and fix:**
  1. **`architecture.md` §5 Auth row:** it says "Render HTML beyond a minimal 403 page", but `error_page()` now also renders a 404 page. The §7.1 "Page guard" row and §6.1 step 2 mention only 403 for `require_owner()`, not the 404 for a missing lecture. Fix: say "a minimal 403/404 page" and add the 404 case. *(Owner: Backend)*
  2. **`architecture.md` §4 tree:**
     - The `forms.js` line says "PIN uppercase". forms.js does nothing for the PIN; the uppercase display is CSS `text-transform` (design §6.1) and the server's `strtoupper`. Fix: drop "PIN uppercase" from that line.
     - The `footer.php` line ("Bootstrap bundle, page scripts, anonymity note") leaves out `$vendorScripts` and the toast container. Fix: add both. *(Owner: Frontend)*
  3. **`includes/functions.php` lines 2–3:** the file comment still reads "Pure helpers: output escaping, JSON input/output and asset versioning". The file now also holds form input, code generation and the host and join-URL helpers, which read `$_SERVER`. Fix: update the summary. *(Owner: Backend)*
  4. **`includes/header.php` lines 3–17:** the view-variable list in the comment leaves out `$vendorScripts` and `$showAnonymityNote` (both are read by `footer.php`). The `architecture.md` §4 list is complete. Fix: add a pointer to `footer.php`, or list both. *(Owner: Frontend)*
- **Owner:** see each item

## Checked and found fine

- **Lint and format:** `php -l` (PHP 8.2.12 CLI) is clean on every file in `includes/` and `instructor/` and on `index.php` and `join.php`. `node --check` is clean on all 4 JS files. The in-scope files have no tabs and no trailing whitespace. Pure-PHP files have no closing `?>`. `create.php`, `live.php`, `index.php` and `join.php` each have the `/* ---- view ---- */` marker, with all logic above it.
- **Naming:**
  - PHP functions are `snake_case` (`generate_code`, `request_host`, `is_localhost_request`, `join_url`, `error_page`, `issue_voter_token`).
  - Locals are `$camelCase` (`$lectureId`, `$topicErrors`, `$summaryLinks`), and constants are `UPPER_SNAKE` (`CODE_ALPHABET`, `TOPICS_MAX`).
  - JS uses `camelCase`, with `UPPER_SNAKE` constants.
  - New CSS classes all use the `pc-` prefix. The only Bootstrap-class selector outside the theme layer is the compound `.form-control.pc-pin-input`. It needs that specificity to beat `.form-control.is-invalid`, and it is scoped by a `pc-` class.
- **JS conventions:** each file is a `'use strict'` IIFE, and no new globals are added (`window.QRCode` and `window.bootstrap` are only read). There is no `innerHTML`; all text is set with `textContent`, `setAttribute` and `alt`. Nothing beyond ES2017 is used (no `?.`, `??`, class fields or `Array.prototype.at`; `Element.closest` and `matchMedia` are fine), and there is no `setInterval`. No paths are hard-coded; the QR URL comes from `data-join-url`.
- **Theme layer vs design.md §5:** I extracted both blocks, from `/* ===== Theme layer` to `/* ===== End theme layer ===== */`, and compared them with `cmp`. They are **byte-identical** (100 lines, including the new warning-alert line).
- **View variables:** the `architecture.md` §4 list (`$pageTitle`, `$meta`, `$rootPath`, `$htmlClass`, `$pageScripts`, `$vendorScripts`, `$bodyData`, `$preloadPinFont`, `$instructor`, `$showAnonymityNote`) matches `header.php` and `footer.php` exactly.
  - `$bodyData` keys are checked against `^[a-z][a-z0-9-]*$`, and `api-base` cannot be overridden.
  - `$vendorScripts` entries are restricted to `[a-z0-9_.-]+\.js` and must exist under `assets/vendor/`.
- **Phase interfaces:** these match the phase file:
  - `generate_code()` uses `random_int` over the 31-character alphabet with length 6 (FR-1.5 AC1).
  - `join_url()` follows D2.
  - `is_localhost_request()` covers `localhost`, `127.0.0.1` and `[::1]`, with or without a port and in any case, and is off when `APP_PUBLIC_URL` is set.
  - `require_owner()` returns the 7 columns, as ints where needed.
  - `issue_voter_token()` and `voter_token()` match.
  - `forbidden_page()` is a wrapper around `error_page()`.
  - The live markup has `.pc-topic-row[data-topic-id][data-band="none"]` and `#pc-qr[data-join-url]`.
- **Transaction in `create.php`:**
  - `beginTransaction()` is followed by a retry loop. Each failed duplicate-code INSERT rolls back only that statement; I checked in the CLI that the transaction stays open and the next INSERT succeeds.
  - The topic INSERTs run in the same transaction, then `commit()` and a PRG redirect.
  - The topic 23000 is told apart from the code 23000 **by statement**: it can only come from the second try block, after the lecture row exists. This is correct (but see CODE-3-2 for errno).
  - Any other `Throwable` rolls back and rethrows to the 500 handler.
  - The 5-attempt failure rolls back and shows the §10 generic text.
- **`create.php` over HTTP** (two `@example.test` instructors, cookie jars):
  - No CSRF → 403.
  - `title[]=` → "Enter a title.", and invalid UTF-8 in the title → "Enter a title.". A title of only NBSP and U+3000 → "Enter a title." (`clean_text`).
  - 150 × `é` plus a 100 × `ü` topic → 302 `live.php` (the limits count characters, not bytes). 151 × `é` → "Use 150 characters or fewer.", and a 101-character topic → "Use 100 characters or fewer.".
  - `SQL` / `sql ` → "This topic is already in the list." on row 2.
  - `topics=a` (a string) → "Add 3 to 6 topics." with 3 rows rendered. 7 topics → the count error, with 7 rows re-rendered.
  - Nested `topics[][]` → that row's "Enter a topic name…". Keyed `topics[9]`/`topics[x]` → accepted and re-indexed in order.
  - Accent duplicates → the too-similar message with no lecture row left behind (see CODE-3-1).
  - No PHP warnings or notices appeared in any response.
- **`create.js` row logic:**
  - `renumber()` updates the label `for`, the input `id`, the feedback `id`, `data-feedback`, `aria-describedby` and the Remove button's hidden text.
  - `newRow()` clones row 1 and clears its value, invalid state, `autofocus` and custom validity.
  - Remove is disabled at `MIN` with a `title`, and Add is disabled at `MAX` with the helper text updated.
  - Focus moves to the row that moved up.
  - The buttons render `hidden` and are revealed only by JS (no dead controls, D3).
  - forms.js reads `form.elements` live, so cloned rows are validated.
- **`live.php` over HTTP:**
  - Owner → 200, `noindex,nofollow`, title cut at 40 characters, localhost warning with the §10 text.
  - Another instructor → 403 "Not your lecture" (noindex). Missing id, `abc` or `lecture_id[]` → 404 "Lecture not found". Logged out → 302 `login.php`. Ended → 302 `summary.php` (which 404s until Phase 6, as planned).
  - **Host variants:** `192.168.1.9` gives no warning and the URL `http://192.168.1.9/pulseclass/join.php?code=…`. `localhost:8080`, `LOCALHOST`, `[::1]`, `127.0.0.1:80` and `[::1]:80` all give the warning. A malformed Host is rejected by Apache (400), and `request_host()` would fall back to `localhost` anyway.
- **`join.php` and `index.php` over HTTP:**
  - `?code=%20<lowercase>%20` → 200 (FR-2.1 AC2) with `data-lecture-id` and `data-lecture-code`, `noindex,nofollow`, and **no 64-hex value anywhere in the HTML** (SEC-7, logged out).
  - `ABC`, `code[]`, `ZZZZZZ` and a missing code → 302 `index.php?error=invalid_code`. Ended → 302 `index.php?error=ended`.
  - `index.php?error=invalid_code` shows the §10 text, and `error[]=` → 200 with no alert.
- **QR library API:** see CODE-3-6 for the API details. The library sets the container's `title` to the URL, and live.js removes it. The library's `<img>` has no `alt`, and live.js adds one.
- **Event order between `create.js` and `forms.js`:** this is correct by bubbling, as described in CODE-3-5. On submit, forms.js reads the custom validity that `checkDuplicates()` set at load time and on every input.

## Notes for the Lead (not findings)

- **Test data:** I registered `cr3-1@example.test` and `cr3-2@example.test`, created 2 lectures with their topics, and **deleted** all of them afterwards. A CLI check inserted the probe code `ZZZZZ9` inside a transaction and rolled it back; 0 rows remain. `sec3-a@example.test` and `sec3-b@example.test` (ids 28 and 29) are still in `instructors`; they belong to the parallel Security review.
- **Curl on Windows:** `--data-urlencode` with literal non-ASCII arguments in Git Bash sends CP-1252 bytes, which `clean_text()` correctly treats as invalid UTF-8 (empty). Accent tests must percent-encode UTF-8 by hand. QA may hit the same thing.
- **Not run in a browser:** the `create.js` and `live.js` behaviour (CODE-3-5, CODE-3-6) and the narrow-screen collapse were checked by reading the code. The UI Reviewer covers keyboard, 360 px and the QR scan.
