# Phase 1: Foundation

| | |
| --- | --- |
| **Status** | **Done** (2026-12-01). Gate 1 passed and the owner approved it. Branch: `phase-1/foundation`. The smoke page was deleted after the gate. |
| **Slices** | S0 |
| **Goal** | A working shell: the database is loaded, the shared PHP layer is in place, and the theme, fonts and SEO page head render on a blank page with no notices |
| **Requirements** | SEC-1, SEC-4, SEC-10, NFR-10, CSS-1, SEO-1 to SEO-4, SEO-9 |
| **Depends on** | [Phase 0](phase-0-readiness.md) gate |
| **Next** | [Phase 2: Instructor accounts](phase-2-instructor-accounts.md) |
| **Milestone** | M1 (part) |

## Inputs to read
- [database.md](../database.md) §3 and §5 (schema and seed, exactly as written)
- [architecture.md](../architecture.md) §4–§7 (structure, module boundaries, lifecycle, cross-cutting concerns)
- [design.md](../design.md) §4–§5 (tokens and theme layer)
- [api.md](../api.md) §1 and §4 (envelope; the `apiRequest` contract)
- [requirements.md §5](../requirements.md#5-seo-requirements) (SEO requirements)

## Interfaces fixed before building
- `seo_head(array $meta, string $rootPath): void` is called by `header.php`, which loads `seo.php` itself with `require_once` (so API requests never load it). Keys: `title` (the bare page name; `seo_head` formats "{title} | PulseClass"), `description`, `robots` (default `noindex,nofollow`), `canonical` (a path relative to the app root, output only when `APP_PUBLIC_URL` is set), `og`, `jsonld`. `seo_head` also outputs the favicon links and `theme-color`, using `$rootPath`. `header.php` sets `$meta['title']` from `$pageTitle` when it is missing.
- View variables set by each page's logic block: `$pageTitle`, `$pageScripts` (an array of JS filenames), `$meta`, `$htmlClass`, and **`$rootPath`**: the relative path from the page to the app root (`''` for `index.php` and `join.php`, `'../'` for `instructor/*.php`). `header.php` and `footer.php` build every asset URL as `$rootPath . 'assets/...'` (NFR-10).
- `asset_version()` (in `functions.php`) adds `?v=<filemtime>`: `header.php` uses it for `style.css` and `footer.php` for each app script, so the long cache headers (SEO-9) never serve a stale file. Vendor files are not versioned this way, because they never change.
- `apiRequest(path, {method, body})` and `showToast(message, variant)`, as in `api.md` §4.
- `seo_head` `og` keys (settled by the SEO Specialist): `title`, `description`, `type` (default `website`), `image` (an app-relative path, output only when `APP_PUBLIC_URL` is set), `image_alt`, `twitter_card` (default `summary_large_image` with an image, otherwise `summary`). `og:site_name` is always output; `og:url` reuses the canonical URL. The image file is `assets/img/og-image.png` (P3-7).
- The toast container is `#pc-toasts`. Toasts use `toast border-<variant>` on a white surface, never `text-bg-secondary` (white on graphite fails contrast).
- `$pageScripts` entries must match `^[a-z0-9_-]+\.js$`; anything else is skipped and logged.

## Owner decisions for this phase (2026-12-01)

| # | Decision |
| --- | --- |
| D1 | Branching: `main` was fast-forwarded to Phase 0. This phase is built on `phase-1/foundation`. Nothing is pushed without the owner's approval. |
| D2 | A request for a missing file under `api/` returns JSON 404 `NOT_FOUND`, not Apache's HTML page. `api/.htaccess` rewrites any non-existent path to `api/not_found.php`. |
| D3 | `$rootPath` is added to the fixed view variables (see above). |
| D4 | Directory listing is off for the app (`Options -Indexes` in the root `.htaccess`). `sql/` and `includes/` deny all web access with their own `.htaccess` (`Require all denied`). |
| D5 | `mod_deflate` is enabled in XAMPP's `httpd.conf`. Caching uses `mod_headers`. Every rule in `.htaccess` is wrapped in `<IfModule>`, so a missing module never causes a 500. |
| D6 | Favicon: a "P" mark in `--pc-marker-blue` as `favicon.svg`, plus a 32×32 `favicon.ico` fallback. `<meta name="theme-color" content="#1E4FB5">`. |
| D7 | Local setup: `C:\xampp\htdocs\pulseclass` is a directory junction to the repo's `pulseclass/`. The database is `pulse_class_db` in the local MariaDB. The smoke page (`pulseclass/_smoke.php`) is git-ignored and never committed. |

## Tasks

| ID | Task | Agent | Group | Files |
| --- | --- | --- | --- | --- |
| P1-1 | `schema.sql` and `seed.sql`, exactly as in `database.md`; import them into a fresh DB | Backend Developer | ∥ A | `pulseclass/sql/*` |
| P1-2 | `config.example.php` (committed) and `config.php` (git-ignored); `init.php`, `db.php`, and `functions.php` (`e`, `json_ok`, `json_error`, `read_json_body`, `require_method`) | Backend Developer | ∥ A → P1-1 | `config*.php`, `includes/{init,db,functions}.php` |
| P1-3 | The theme layer and tokens from `design.md` §4–5, `@font-face`, base typography, `:focus-visible` | Frontend Developer | ∥ A | `assets/css/style.css` |
| P1-4 | `api.js` (`apiRequest`, `showToast`), following `api.md` §4 | Frontend Developer | ∥ A | `assets/js/api.js` |
| P1-5 | `seo_head($meta, $rootPath)`: title pattern, description, robots, canonical and OG slots; favicon and `theme-color`; `robots.txt` (SEO-4); `.htaccess` compression and caching (SEO-9) | SEO Specialist | ∥ A | `includes/seo.php`, `robots.txt`, `.htaccess`, `favicon.*` |
| P1-6 | `header.php` and `footer.php`: landmarks, navbar, the `aria-live` toast region, deferred scripts, font preload, the anonymity footer, and the call to `seo_head()` | Frontend Developer | → P1-3, P1-5 | `includes/header.php`, `includes/footer.php` |
| P1-7 | A temporary smoke page that uses the header and footer; confirm no notices | Frontend Developer | → P1-2, P1-6 | Temporary, deleted after the gate |
| P1-8 | Reviews: Code (structure, `init` order), Security (SEC-1, SEC-4, SEC-10 skeleton), UI (tokens, focus ring, fonts, contrast) | Code, Security and UI Reviewers | ∥ B → P1-7 | `docs/reviews/{code,security,ui}-phase-1.md` |
| P1-9 | QA: schema and seed import cleanly; the smoke page has no notices; `php -l` is clean; a request to a missing API path doesn't leak HTML | QA Tester | ∥ B → P1-7 | `docs/reviews/qa-phase-1.md` |

## Integration log

Small fixes made by the Lead while integrating, outside the owner's file list:

| Change | File | Why |
| --- | --- | --- |
| `asset_version()` moved from `header.php` into `functions.php` | `includes/functions.php`, `includes/header.php` | Shared helpers belong in `includes/functions.php` (architecture §5), and `footer.php` uses it too |
| Theme layer completed: white surfaces, `.btn-outline-primary`, disabled `.btn-primary`, button weight 600, modal and toast radius 8 px, toast text 1rem | `assets/css/style.css`, `design.md` §5 | Bootstrap defaults were overriding the approved design (gaps reported by the Frontend Developer) |
| `.text-secondary` replaced by `.text-body-secondary` on the smoke page; rule added to `design.md` §5 and §13 | `_smoke.php`, `design.md` | `.text-secondary` is graphite at 3.1 : 1 and fails text contrast (found in the browser check) |

**Incidents:** the first root `.htaccess` used `AddOutputFilterByType`, which needs `mod_filter` (not loaded in XAMPP), so the whole app returned 500 for a short time. It now uses `SetOutputFilter DEFLATE` by file extension.

**Known Low items (accepted for now):** `/pulseclass/api` without a trailing slash gets Apache's HTML 301 to `api/`; a request for `api/.htaccess` gets Apache's HTML 403 (from `httpd.conf`). Neither exposes data.

## File ownership in this phase

| File | Owner |
| --- | --- |
| `sql/*`, `config*.php`, `includes/{init,db,functions}.php` | Backend Developer |
| `assets/css/style.css`, `assets/js/api.js`, `includes/{header,footer}.php` | Frontend Developer |
| `includes/seo.php`, `robots.txt`, `.htaccess`, `favicon.*` | SEO Specialist |

## Gate 1 (exit criteria)
- [x] `schema.sql` and `seed.sql` import into a fresh database with no errors (QA rounds 1 and 2).
- [x] The smoke page renders with Bootstrap, the theme layer, Atkinson fonts and the SEO head, and shows no PHP notices or console errors (headless Chrome and `error.log`).
- [x] The demo login hash in the seed verifies.
- [x] No open Critical or High review findings (no Medium either; Lows in [deferred.md](../reviews/deferred.md)).
- [x] Docs synced, and the owner approved (2026-12-01).

## Review round 1 (2026-12-01)

Reports: [code](../reviews/code-phase-1.md), [security](../reviews/security-phase-1.md), [UI](../reviews/ui-phase-1.md), [QA](../reviews/qa-phase-1.md). Totals: 0 Critical, 0 High, 9 Medium (2 duplicates), about 20 Low.

| Finding | Fix | Owner |
| --- | --- | --- |
| SEC-1-1 / CODE-1-2 / QA-1-1 (Medium): errors shown on pages; parse-error path leak | Error display off for every request (`init.php` and root `.htaccess`), `zend.exception_ignore_args` on, generic 500 page with a page exception and fatal handler; a parse error now gives an empty 500 | Backend, SEO |
| CODE-1-1 / UI-1-2 (Medium): toast eviction TypeError | Evict with `hide()`, dispose only on `hidden.bs.toast` | Frontend |
| UI-1-1, UI-1-3, UI-1-4, UI-1-5 (Medium): grey focused input, Bootstrap-coloured button states, bar track, 44 px targets | Theme layer completed and re-synced into `design.md` §5 | Frontend |
| UI-1-6 (Medium): "Ended" badge contrast | `design.md` §6.4 now `--pc-ink-muted` with white text | Lead (doc) |
| Lows fixed now | SEC-1-2 (`X-Powered-By`, `nosniff`), SEC-1-5 (own session name and path), SEC-1-6 (regex), CODE-1-3, CODE-1-7, CODE-1-8, CODE-1-9 (10 s timeout, Q9), UI-1-7 (part), UI-1-8, UI-1-9, SEC-1-8 and CODE-1-6 (docs), UI-1-12 (doc) | All |
| Lows deferred | See [deferred.md](../reviews/deferred.md) | n/a |
