# Code review: Phase 7 (P7-3, full codebase)

| | |
| --- | --- |
| **Reviewer** | Code Reviewer |
| **Date** | 2026-12-01 |
| **Change reviewed** | The whole of `pulseclass/` at `31ea3d6` (branch `phase-7/hardening`), not a diff |
| **Scope** | All app PHP (`index.php`, `join.php`, `instructor/*`, `api/*`, `includes/*`), all app JS (`assets/js/*`), `assets/css/style.css`, `sql/*.sql`, every `.htaccess` and `config.example.php`. Vendored files are out of scope. |
| **Method** | 1. **Inventory:** every function and constant was grepped for its uses; every `data-*` attribute written by PHP was compared with those read by JS; every `pc-` class, id and `--pc-` variable in `style.css` was grepped across PHP and JS. 2. **Docs comparison:** the architecture.md §4 tree and §5 boundaries were checked against the real files and their includes; the error codes against api.md §1.1; the queries against database.md §6. 3. **Lint and conventions:** `php -l` on every PHP file, `node --check` on every script, plus tabs and trailing spaces, `'use strict'`, `innerHTML`/`setInterval`, `session_write_close()` in each API file, and a `cmp` of the theme layer against design.md §5. 4. **The new strict `sql_mode`:** the session values were read through `db()`. 5. **Smoke test:** one full flow over HTTP on a `C7` probe lecture. 6. **The `code-review` skill:** run at its default level (results below). |
| **Result** | 0 Critical, 0 High, 0 Medium, 3 Low, 6 Info |

## `code-review` skill

I invoked the `code-review` skill with the target `pulseclass`. It reviewed the branch's change against `main`, and the only app file changed there is `includes/db.php`, which adds the strict `sql_mode`.

**Result: no correctness bug.**
- The new mode is a superset of the server's global mode (`NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`).
- Every text write is length-checked in PHP before it reaches the database.
- Invalid UTF-8 is rejected earlier, by `clean_text()` and `json_decode`.
- `INSERT IGNORE` still downgrades errors to warnings, and the upvote counter only goes up.

**Two doc nits**, folded into CODE-7-1:
- architecture.md and database.md still describe only `SET time_zone`, and deferred.md still lists SEC-1-7 as open.
- No ADR records the per-connection strict mode.

The skill does not review a whole codebase. The rest of this report is my own full review.

## Summary by severity

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 3 | CODE-7-1, CODE-7-2, CODE-7-3 |
| Info | 6 | CODE-7-4 to CODE-7-9 |

## Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| CODE-7-1 | Low | **The strict `sql_mode` (Phase 7 D5) is not in the docs.** | `includes/db.php` 6 and 25–26 run `SET time_zone = ?, sql_mode = ?` with `STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`. I checked it through `db()` on MariaDB 10.4.32: the session mode is exactly that, while the global mode is `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`, so nothing is dropped. The docs that still describe only the time zone: architecture.md line 60 ("db(): PDO factory (SEC-1) + SET time_zone = DB_TIME_ZONE") and line 189; database.md line 11 (Conventions); deferred.md line 10 (SEC-1-7 is still "Phase 7 (re-check…)", not closed). `docs/decisions/` has no ADR for setting the mode per connection rather than on the server. The code itself is correct (see "Checked and found fine"). | Add the mode to the architecture.md tree and §8, and to database.md Conventions. Mark SEC-1-7 closed in deferred.md with the commit. Either write a short ADR (for example 0010, strict `sql_mode` per connection) or note in D5 why none is needed. | Lead / Backend |
| CODE-7-2 | Low | **database.md §6 says "use these queries exactly as written", but three no longer are, and one summary query is missing.** | database.md 149 says "Use these queries exactly as written. Changing any of them means updating this document". §6.5 shows `INTERVAL 30 SECOND`, but `submit_question.php` 50 binds `INTERVAL ? SECOND` (CODE-5-11 fix). §6.7 and §6.8 show `LIMIT 50`, but `lecture_questions()` (`lectures.php` 181 and 186) binds `LIMIT ?` with `QUESTION_LIST_LIMIT` (CODE-6-1 fix). `question_status_counts()` (`lectures.php` 232, `SELECT status, COUNT(*) AS n FROM questions WHERE lecture_id = ? GROUP BY status`), which feeds FR-6.3 AC5, has no §6 entry. The behaviour is the same; only the documented text differs. | Change §6.5, §6.7 and §6.8 to the placeholders, naming the constant that is bound (`QUESTION_THROTTLE_SECONDS`, `QUESTION_LIST_LIMIT`). Add a "§6.11 Question counts by status (summary)" entry. | Backend |
| CODE-7-3 | Low | **The architecture and design docs don't match the files.** | (1) The architecture.md §4 tree lists `sitemap.php` ("SEO-5, only active when APP_PUBLIC_URL is set"), but no such file exists. `GET /pulseclass/sitemap.php` returns Apache's HTML 404 (`text/html; charset=iso-8859-1`). SEO-5 is [C], so leaving it unbuilt is fine, but the tree describes a file that isn't there, and the P7-4 check ("sitemap.php returns 404 when APP_PUBLIC_URL is empty") currently passes only because the file is missing. (2) design.md §7.11 still says the live page's **End lecture** is "in the title row". It is in the header navbar (`header.php` 74–76, `$showEndLecture`, UI-6-2), which design.md §6.3 and architecture.md line 76 already say. (3) The architecture.md tree leaves out some names that exist: `is_duplicate_key()`, `JSON_BODY_MAX_BYTES` and `CODE_ALPHABET`/`CODE_LENGTH` (functions.php), `VOTER_TOKEN_PATTERN` (auth.php) and `DB_SQL_MODE` (db.php). The tree lists constants elsewhere (`VOTE_LEVELS`, `LONG_TOPIC_NAME`), so these are gaps. | (1) Mark `sitemap.php` in the tree as "not built ([C]; SEO-5)", or build it (the SEO Specialist decides). (2) Change §7.11 to "in the header navbar (UI-6-2)". (3) Add the missing names to the tree. | Lead (1, 2), Backend (3) |
| CODE-7-4 | Info | **Copies that are not cross-referenced.** | `setUpvoteCount()` is the same in `live.js` 209–226 and `student.js` 279–296, and neither copy names the other. CODE-5-4 accepted the two copies, but recommended a pointer comment. The modal-focus handler copies (`live.js` 551, `dashboard.js` 29) and the summary item markup (`summary.php` 153) do have cross-reference comments, from CODE-6-4. | Add one comment line to each copy ("same as student.js setUpvoteCount()" and the reverse), so a change to one is made to both. | Frontend |
| CODE-7-5 | Info | **Each page truncates its own `<title>`, with a hand-computed width.** | `join.php` 51 uses 45 characters, `live.php` 32 uses 40 after "Live: ", and `summary.php` 55 uses 38 after "Summary: ". Each width was worked out by hand so that the result plus " \| PulseClass" stays within `SEO_TITLE_MAX` (60). `seo_head()` only logs when the limit is exceeded. Changing a prefix or the site name means re-doing the sums in three files. | Add one helper in `seo.php`, for example `seo_title(string $prefix, string $title): string`, which works out the room from `SEO_TITLE_MAX` and `SEO_SITE_NAME`. Use it on the three pages. | SEO Specialist / Backend |
| CODE-7-6 | Info | **Unused selectors, a token and a data attribute.** | (a) `.pc-fs-4` (`style.css` 155) is used by no PHP or JS file; its token `--pc-fs-4` is part of the design.md type scale. (b) `--pc-watch-ink` is defined in the theme layer (line 8) and never read: `.btn-outline-warning` uses the literal `#7A4A00`. The theme layer is byte-identical to design.md §5, so this is the design's choice. (c) `join.php` writes `data-lecture-code` on `<body>`, but no script reads it. FR-2.1 AC4 requires the attribute, so it stays. I checked every other `data-*` attribute written by PHP: each is read by a script, by Bootstrap (`data-bs-*`) or by CSS (`data-band`). I found no unused PHP functions or constants. | (a) Keep it as part of the scale, or drop the class. (b) Optionally make the theme layer use `var(--pc-watch-ink)` in both style.css and design.md §5. (c) No change. | UI Reviewer / Frontend |
| CODE-7-7 | Info (judgement) | **A rendering bug would show up as a connection loss.** | `live.js` 511–548: any exception in `render()` (a `TypeError`, for example) reaches the `catch`, has no `err.code`, and takes the network branch. The status line says "Reconnecting…" and the toast says "Connection lost, retrying…" on every poll, and nothing reaches the console. `student.js` `poll()` has the same generic branch. The CODE-5-1 fix stops the known trigger there, but not the pattern. No such exception happens today; I saw no console errors and the smoke flow was clean. | In both `catch` blocks, if `err.code` is undefined, run `console.error(err)` and keep polling without the network toast. This keeps the API branches as they are and makes real bugs visible during the LAN rehearsal. | Frontend |
| CODE-7-8 | Info (judgement) | **Complexity hot spots** (for awareness; no change needed for the release). | `live.js` (566 lines) has three pieces of state for questions: `qItems`, `moderated` and `moderatedAt`, plus the pointer and focus freeze. `student.js` (532 lines) has the poll state flags `inFlight`, `pollQueued`, `stopped` and `ended`, and the upvote pending state. `create.php`'s POST block (27–125) nests three `try` levels for the code retry and the collation duplicates. Each one is commented and has review history (CODE-5-1, CODE-5-2, CODE-3-x), and the files stay under ~600 lines. | If Phase 8 adds features, first split `live.js` into map and queue sections with one state object each, and move `create.php`'s insert into a `create_lecture()` function in `lectures.php`. | Frontend / Backend |
| CODE-7-9 | Info | **The skill's ADR nit.** | See CODE-7-1. It is listed separately so that the decision whether an ADR is needed is recorded on its own. | The Lead decides between an ADR and a line in D5. | Lead |

## Checked and found fine

- **Strict `sql_mode` (D5):**
  - It is set once per connection, in the same prepared `SET` as the time zone, and a smoke test confirmed the session values.
  - There is no server-wide change.
  - **No write can hit a strict-mode error that PHP does not catch first.** Title (150), topic (100), name and email (100) and question (200) are all checked with `mb_strlen` before insert. Enum values come only from `VOTE_LEVELS` and `MODERATION_ACTIONS` or are literals. `INSERT IGNORE` on `question_upvotes` still ignores duplicates.
  - No SQL divides, so `ERROR_FOR_DIVISION_BY_ZERO` has no effect.
  - The full smoke flow worked under the strict mode: join, vote, re-vote, question, 429, upvote, `counted:false`, live stats, moderate, summary, end, 410 and the ended join redirect.
- **No dead PHP:** every one of the ~95 functions and constants in `includes/`, `api/`, `instructor/`, `join.php` and `config` has at least one real use (I grepped each and read the single-use ones).
- **Module boundaries (architecture.md §5):**
  - `functions.php` and `lectures.php` don't touch `$_SESSION` or echo, except the JSON helpers and `redirect()`. `db.php` holds no business rules. `seo.php` echoes only `<head>` children and is loaded only by `header.php`.
  - Guards live in `auth.php`. `error_page()` is its only HTML.
  - Every `api/*.php` file defines `IS_API` before `init.php`. None includes `header.php` or calls `redirect()`. Each one except `not_found.php`, which never reads the session, calls `session_write_close()` once.
  - Pages never call `json_ok` or `json_error`.
  - `api.js` holds the only two globals, and every page script is a `'use strict'` IIFE.
  - There is no `innerHTML`, `insertAdjacentHTML`, `outerHTML`, `document.write` or `setInterval` in any app script.
- **API contract:** every `json_error` code used is one of the 10 in api.md §1.1, and the JS branches only on codes from that list plus `NETWORK`. All six §2 endpoints exist, plus `not_found.php` behind `api/.htaccess`.
- **Duplication fixed in earlier phases is still in place:**
  - `lecture_id_param()` delegates to `positive_int()` (CODE-4-4).
  - `require_owner()` uses `find_lecture()`.
  - One `QUESTION_LIST_LIMIT` drives both list queries and the summary note (CODE-6-1).
  - `makeAnswered()` builds every "Answered" item (CODE-5-4).
  - Band words are kept as presentation maps in two places only: `summary.php` `BAND_WORDS` and `live.js` `BAND_LABELS`. The bands themselves come only from `band_for()`.
- **Conventions:**
  - `php -l` is clean on every PHP file under `pulseclass/`, and `node --check` is clean on all 7 app scripts.
  - There are no tabs or trailing spaces in PHP, JS, CSS or SQL. Pure-PHP files have no closing `?>`.
  - Naming matches CLAUDE.md: snake_case PHP functions and files, `UPPER_SNAKE` constants, camelCase JS, `pc-` classes.
  - The theme layer is byte-identical to design.md §5 (100 lines, `cmp`). Outside it, the only CSS rules without a `pc-` class are the base `body`, heading and `b`/`strong` rules, the breathing keyframes and the print `body` background. None of them is a bare Bootstrap class.
- **`.htaccess`:** every block is wrapped in `<IfModule>`. `includes/` and `sql/` deny all, and `api/` rewrites missing files to the JSON 404. The hardening headers are set, with no hard-coded deployment path.
- **TC-affecting paths in the smoke test:**
  - TC-06/TC-07 (vote, re-vote), TC-11 (429), TC-12 (`counted` true then false) and TC-13 (answer) gave the expected results.
  - TC-14: after the end, a vote gets 410 and `join.php` gets 302 to `index.php?error=ended&code=…`.
  - None of the pages fetched showed a PHP notice or warning.

## Notes for the Lead (not findings)

- **Test data:** I created lecture 17 (`C7AAAA`, "CR7 probe lecture", demo instructor, 3 topics), with one student cookie jar, one vote, one question and one upvote. I moderated the question and ended the lecture through `end.php`, then **deleted** the lecture. Afterwards there were 0 `C7%` lectures and 0 topics or questions for id 17. Lecture 1 is still `active`, and the demo user is unchanged. The cookie jars were removed. Because QA's regression runs on the fresh database, my rows took ids 17 and 57; QA's own data was not touched.
- **Not covered here:** browser behaviour (UI audit), security (Security audit) and Lighthouse/SEO (SEO audit). Other reviewers run those in parallel.
