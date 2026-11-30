# Phase 1: Foundation

| | |
| --- | --- |
| **Status** | **In progress.** The analysis was confirmed by the owner on 2026-12-01 (decisions D1–D7 below). Branch: `phase-1/foundation`. |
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
- `header.php` adds `?v=<filemtime>` to `style.css` and to each app script, so the long cache headers (SEO-9) never serve a stale file. Vendor files are not versioned this way, because they never change.
- `apiRequest(path, {method, body})` and `showToast(message, variant)`, as in `api.md` §4.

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
| P1-5 | `seo_head($meta)`: title pattern, description, robots, canonical and OG slots; favicon and `theme-color`; `robots.txt` (SEO-4); `.htaccess` compression and caching (SEO-9) | SEO Specialist | ∥ A | `includes/seo.php`, `robots.txt`, `.htaccess`, `favicon.*` |
| P1-6 | `header.php` and `footer.php`: landmarks, navbar, the `aria-live` toast region, deferred scripts, font preload, the anonymity footer, and the call to `seo_head()` | Frontend Developer | → P1-3, P1-5 | `includes/header.php`, `includes/footer.php` |
| P1-7 | A temporary smoke page that uses the header and footer; confirm no notices | Frontend Developer | → P1-2, P1-6 | Temporary, deleted after the gate |
| P1-8 | Reviews: Code (structure, `init` order), Security (SEC-1, SEC-4, SEC-10 skeleton), UI (tokens, focus ring, fonts, contrast) | Code, Security and UI Reviewers | ∥ B → P1-7 | `docs/reviews/{code,security,ui}-phase-1.md` |
| P1-9 | QA: schema and seed import cleanly; the smoke page has no notices; `php -l` is clean; a request to a missing API path doesn't leak HTML | QA Tester | ∥ B → P1-7 | `docs/reviews/qa-phase-1.md` |

## File ownership in this phase

| File | Owner |
| --- | --- |
| `sql/*`, `config*.php`, `includes/{init,db,functions}.php` | Backend Developer |
| `assets/css/style.css`, `assets/js/api.js`, `includes/{header,footer}.php` | Frontend Developer |
| `includes/seo.php`, `robots.txt`, `.htaccess`, `favicon.*` | SEO Specialist |

## Gate 1 (exit criteria)
- [ ] `schema.sql` and `seed.sql` import into a fresh database with no errors.
- [ ] The smoke page renders with Bootstrap, the theme layer, Atkinson fonts and the SEO head, and shows no PHP notices or console errors.
- [ ] The demo login hash in the seed verifies.
- [ ] No open Critical or High review findings.
- [ ] Docs synced, and the owner approves.
