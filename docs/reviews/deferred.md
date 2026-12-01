# Deferred findings

Findings left open at a phase gate. Medium findings need the owner's OK to be listed here; Low findings are logged and picked up in Phase 7 or the phase named.

| ID | Severity | Finding | Why deferred | Pick up in |
| --- | --- | --- | --- | --- |
| SEC-1-2 (part) | Low | Apache `Server` header and error pages show the full version (`ServerTokens`, `ServerSignature`) | Server-config only (`httpd.conf`), not app code; `X-Powered-By` and `nosniff` are fixed in the app | **Closed** in Phase 7 (D4): `ServerTokens Prod`, `ServerSignature Off` |
| SEC-1-3 | Low | HTTP `TRACE` is enabled | `TraceEnable` is server-config only | **Closed** in Phase 7 (D4): `TraceEnable Off`, `TRACE` gets 405 |
| SEC-1-4 | Low | `api/` paths with `%2f`, `%5c` or `%00` get Apache's HTML 404 | Apache rejects them before the rewrite runs; nothing is exposed | Phase 7 |
| SEC-1-7 | Low | MariaDB runs without a strict `sql_mode`, so an over-long string is silently truncated and an invalid enum value becomes `''` | Phase 1 writes no user data. From Phases 3–5, PHP validates every length (`mb_strlen`) and every enum value before writing, so strict mode is defence in depth only | **Closed** in Phase 7 (D5, ADR-0010): strict `sql_mode` per connection |
| (known) | Low | `/pulseclass/api` without a slash gets Apache's HTML 301; `api/.htaccess` gets Apache's HTML 403 | Apache's own behaviour; nothing is exposed | Phase 7 |
| UI-1-7 (part) | Low | Nav pills, badges and the `info` toast still use Bootstrap defaults | Themed when the phase that first uses them is built | Phases 2–6 |
| UI-1-10 | Low | The Mono font is not preloaded, so the PIN may swap fonts | Only the PIN pages need it | **Closed** in Phase 3: `$preloadPinFont` on `index.php` and `live.php` |
| UI-1-11 | Low | No skip link or `nav` landmark yet | The instructor navbar arrives in Phase 2 | **Closed** in Phase 2: skip link on every page, `nav` in the instructor header |
| CODE-1-4 | Low | The login path in `api.js` is a constant | It is relative to `data-api-base`, as specified; no change needed | Closed (no action) |
| CODE-1-10 | Low | Bootstrap's `textarea.form-control` rule overrides the 44 px `min-height`, so a one-row textarea is about 38 px | No textarea exists until the question form | Phase 3 (P3-5) / Phase 5a |
| QA O-8 | Low | Pages rely on php.ini `output_buffering=4096`: an error after about 4 KB of output gives a truncated 200 page instead of the generic 500 (nothing leaks) | No real pages yet | **Closed** in Phase 2: `init.php` buffers every request |
| UI-1-7 (rest) | Low | `btn-lg` corners 8 px and `btn-sm` 4 px (not 6 px), `.invalid-feedback` text 14 px, `.text-body` `#212529`, bare `.btn-link` `#0D6EFD` | None is used on a Phase 1 page; theme each when its first screen is built | **Closed** in Phase 2 (theme layer; badges, table and alerts themed too) |
| UI-1-13 | Low | `design.md` §5 said "three groups" but lists five | Fixed in the Gate 1 commit | Closed |
| P3-D5 | Low | `join.php` has no rate limit, so codes can be guessed by brute force | 31^6 = 887,503,681 codes; the PIN is a convenience code, not a secret (FR-1.5 AC3); owner decision D5 | Not planned |
| UI-3-6 | Low | The outer PIN-input cells are about 8 px wider than the inner ones | Cosmetic; evening them makes the code scroll inside the input (UI-7 re-check) | **Closed** as accepted in Phase 7 |
| UI-3-10 | Low | Below 992 px the live join panel renders open and collapses after the script runs (layout shift 0.12) | Re-measured in Phase 7: layout shift 0 at 360 and 0.005 at 768 | **Closed** in Phase 7 (already fixed) |
| UI-4-12 | Low | On a phone, an error toast covers the next topic's vote buttons for 6 s | Needs one toast-placement decision for all pages (suggested: on `join.php` below 576 px, toasts under the sticky bar, errors 4 s) | Phase 8 |
| UI-7-2 | Low | An unknown URL shows Apache's unstyled 404 page | A styled `not_found.php` needs an `ErrorDocument` with the deployment path; nothing leaks | Phase 8 |
| SEC-7-1 | Low | XAMPP's own demo site (`/dashboard/`, `phpinfo.php`) is served to the LAN | XAMPP config outside the repo | **Closed** in Phase 7 (owner, 2026-12-02): `Require local` for XAMPP's pages in `httpd-xampp.conf`; the phone check is step 10 of the rehearsal |
| SEC-7-2, SEC-7-4 | Info | MariaDB listens on all interfaces (root is localhost-only); Apache's access log records student IPs (stated in architecture §8.1) | Host configuration and the anonymity statement are the owner's choice | **Accepted** by the owner (2026-12-02): root is localhost-only; the IP logging stays as stated in architecture §8.1 |
| SEO-7-7, SEO-7-8, SEO-7-9 | Info | `robots.txt` hard-codes `/pulseclass/` (Q7); join-page titles are the bare lecture title; Bootstrap shows as unused CSS/JS | Q7 is Phase 8; the others are noindex pages or need a build step | Phase 8 / accepted |
| CODE-7-5, CODE-7-6, CODE-7-8 | Info | Three hand-tuned title widths; `.pc-fs-4` and `--pc-watch-ink` unused; `live.js` and `student.js` are the largest files | Working and documented; no behaviour change for the release | Phase 8 (if features are added) |
| UI-4-7 (part) | Low | The counts line and status text are small from 3 m on a 1366 laptop | The band word is now step 1 and 600 on line 1; the counts are secondary detail and stay at step 0 for the six-row budget. Re-check in the owner's in-person 3 m test | Phase 7 (owner's 3 m check) |
