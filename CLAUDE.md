# CLAUDE.md: PulseClass project instructions

PulseClass is an anonymous, real-time lecture-feedback web app for a Web Lab OEL. Students join a lecture with a 6-character PIN and vote Got It / A Bit Confused / Lost per topic, ask questions and upvote them. The instructor watches a live Confusion Map and ends the lecture to get a summary. It runs on XAMPP over a LAN.

## Source of truth

`docs/` is authoritative. Read [docs/README.md](docs/README.md) first. Before touching an area, read the doc that owns it:

| Working on | Read |
| --- | --- |
| Scope, users, flows | `docs/product.md` |
| Behaviour, acceptance criteria, scoring, NFRs | `docs/requirements.md` |
| Folders, module boundaries, auth, errors, security | `docs/architecture.md` |
| Visual design, tokens, layouts, components, microcopy, a11y | `docs/design.md` |
| Tables, constraints, SQL | `docs/database.md` |
| Endpoints, envelopes, error codes | `docs/api.md` |
| Libraries, XAMPP, LAN setup | `docs/integrations.md` |
| Tests | `docs/testing.md` |
| What to build next | `docs/implementation-plan.md` (rules and phase index), then the current phase file in `docs/phases/` |
| Why something is the way it is | `docs/decisions/` |
| Unresolved owner decisions | `docs/open-questions.md` |

`pulseclass-prd.md`, `pulseclass-prd-final.md` and `prd-review/` are **archived inputs**. Do not edit them, and do not treat them as current when they disagree with `docs/`.

## How to work in this repo

1. **Analyse before implementing.** When asked to build something, first produce an analysis covering:
   - the relevant FR, SEC and NFR IDs;
   - the files affected;
   - dependencies on other slices;
   - edge cases;
   - anything unclear in the docs.

   **Do not modify code until the owner confirms**, unless they explicitly say to go ahead.
2. **Build vertically, one slice at a time**, following `docs/implementation-plan.md`: DB → PHP → page/API → UI → JS → validation → docs. Do not scaffold the whole app at once, and do not start a slice whose prerequisites are not done.
3. **Self-review after every slice** using the checklist at the end of `docs/implementation-plan.md`. Report what was checked and what failed.
4. **Keep the docs in sync.** Any change to behaviour, names, schema, endpoints or error codes updates the matching doc in the same change. A new architectural decision gets a new ADR in `docs/decisions/`.
5. **Escalate decisions, don't guess.** If the docs are silent or contradict each other, stop and ask. Alternatively, record it in `docs/open-questions.md` and use the stated default. Product, architecture, security and trade-off decisions belong to the owner.
6. **Report honestly.** Say which test cases were run and their results. Never claim a TC passes without running it.

## Hard constraints (never violate)

- **Stack:** HTML5, CSS3, vanilla JavaScript (ES2017), Bootstrap 5.3 (vendored), PHP 8, MySQL/MariaDB. All five of HTML, CSS, JS, Bootstrap and PHP must stay visibly used ([ADR-0001](docs/decisions/0001-vanilla-stack-no-frameworks.md)).
- **Not allowed:** frameworks (Laravel, React, Vue and so on), jQuery, Composer, npm or any build step, CDNs or external APIs at runtime, WebSockets or SSE. The only third-party files allowed are Bootstrap, `qrcode.min.js` and the Atkinson Hyperlegible font files in `assets/vendor/`.
- **SQL:** PDO prepared statements for every query with input. Never interpolate into SQL.
- **XSS:** store user text raw. Escape with `e()` in PHP, and use `textContent`/`createElement` in JS. **Never put user data into `innerHTML`.**
- **Voter tokens:** issued only by `join.php` into `$_SESSION['voter_tokens']`. Never read them from the request, and never put them in HTML, JS or JSON.
- **Authz:** every instructor page and endpoint uses `require_login()` or `require_owner()`. Every state change is a POST with a CSRF check (`hash_equals`).
- **Student writes** check that the lecture is active (410 `LECTURE_ENDED`).
- **Business rules are in PHP only.** This covers scores, bands and thresholds, ownership, and authoritative validation. JS renders what the API returns.
- **API files** return only the JSON envelope (`json_ok` / `json_error`). They never return HTML, redirects or PHP warnings, and they call `session_write_close()` after reading the session.
- **Error codes** come only from the list in `docs/api.md §1.1`. Do not invent new ones without updating the docs.
- **Out-of-scope items** (`docs/product.md §8.3`) are not built unless the owner asks.

## Conventions

**Naming**
- DB: `snake_case` tables (plural) and columns. The table is `lectures`, never `sessions` ([ADR-0004](docs/decisions/0004-lectures-not-sessions.md)).
- JSON fields: `snake_case` (`lecture_id`, `topic_id`, `question_id`, `understanding_level`).
- PHP: `snake_case` functions (`require_owner`, `compute_score`), `$camelCase` locals, `UPPER_SNAKE` constants. Files are `snake_case.php`.
- JS: `camelCase` functions and variables, `UPPER_SNAKE` constants. One file per page in `assets/js/`.
- CSS: custom classes and variables use the `pc-` / `--pc-` prefix. Bootstrap is themed **only** through its CSS variables, in the theme layer at the top of `style.css` ([docs/design.md §5](docs/design.md#5-bootstrap-theming-layer)). Never add ad hoc overrides to bare Bootstrap classes.
- UI: follow `docs/design.md`. That means its tokens, its screen layouts, the wording in §10, and the banned patterns in §13. Run its §14 review after every UI slice.
- UI text says "session" to users. Code says "lecture".

**PHP**
- 4-space indent. Pure-PHP files have no closing `?>`.
- Every entry file starts with `require __DIR__ . '/includes/init.php';` (adjust the relative path). API files first run `define('IS_API', true);`.
- Pages follow Post/Redirect/Get. Shared logic goes in `includes/`, never copied between files.
- Use transactions where two writes must agree (create lecture + topics; upvote insert + increment).
- Use `error_log()` for unexpected errors. Never log tokens, passwords or question text.

**JavaScript**
- `api.js` defines the only globals, `apiRequest()` and `showToast()`. Each page script is a `'use strict'` IIFE.
- Read IDs and paths from `data-*` attributes (`data-api-base`, `data-lecture-id` and so on). Never hard-code paths.
- Poll with `setTimeout` chaining, never `setInterval`. Branch on the error `code`, never on `message`.
- Wrap `localStorage` access in `try/catch`. It is only a UI hint.

**HTML / Bootstrap**
- Use semantic elements, real `<button>`s with `aria-pressed` for votes, and one `aria-live="polite"` toast container.
- Every bar shows its number plus a text label, never colour alone.

## Definition of done (per slice)

- The slice's test cases in `docs/testing.md` pass, and earlier slices' key TCs (TC-06, TC-07) still pass.
- The self-review checklist is clean.
- There are no PHP notices or warnings in pages or JSON. There are no console errors.
- The docs are updated, with an ADR for any new decision.

## Environment notes

- Windows 11, XAMPP. **The installed XAMPP has PHP 7.4.2, which is not compliant.** It must be upgraded to PHP 8.x before any implementation (`docs/open-questions.md` Q1).
- The app code goes in `pulseclass/` at the repo root and is deployed to `C:\xampp\htdocs\pulseclass\` (by copy or junction).
- Demo login (seed): `demo@pulseclass.test` / `Demo@1234`.
