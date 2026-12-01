# SEO and performance review: Phase 7 (P7-4)

| | |
| --- | --- |
| Reviewer | SEO and performance reviewer (technical SEO) |
| Date | 2026-12-01 |
| Scope | SEO-1 to SEO-10 on the current `phase-7/hardening` tree; TC-17 parts 1, 2 and 4 (part 3, the Lighthouse run, is the owner's per D3) |
| Method | `curl -D -` against `http://localhost/pulseclass/` (and one request to `192.168.1.9`); form login as the demo user (POST `instructor/login.php` with `csrf_token`, cookie jar) to fetch instructor pages; headless Chrome over CDP (ports 9391 and 9392): 360x780 mobile emulation, touch on, DPR 2.625, cache disabled, CPU 4x, and three network profiles (none, Lighthouse "Slow 4G" 150 ms RTT / 1.6 Mbps, DevTools "Fast 3G" 562 ms RTT / 1.6 Mbps / 750 kbps); LCP, CLS and long-task `PerformanceObserver`s installed before page scripts; per-request transfer from `Network.loadingFinished`; a throw-away copy of the app with `APP_PUBLIC_URL` set, run with PHP CLI, to see the public-mode head (copy deleted). Test data: one lecture `E7SEO1` (a title of about 90 characters, code renamed to E7SEO1), ended once, then deleted. Lecture 1 (K7QM3X) and the demo user were not modified. No app code or docs were changed. Chrome ran headless with its normal sandbox settings (I set neither override variable). |

## 1. Summary

| Severity | Count | IDs |
| --- | --- | --- |
| Critical | 0 | |
| High | 0 | |
| Medium | 0 | |
| Low | 6 | SEO-7-1 to SEO-7-6 |
| Info | 3 | SEO-7-7 to SEO-7-9 |

No blocker. Every robots, title, description, social, JSON-LD and semantics requirement passes. Measured on `index.php` (mobile, 4x CPU): LCP 0.2 to 0.7 s unthrottled, 1.34 to 1.42 s on Lighthouse Slow 4G, 2.12 to 2.17 s on Fast 3G; CLS 0.000 in every run on every page, including the live page (QR box) and font swaps; 118.6 KB transferred over 9 requests. Lighthouse estimate: Performance about 95 to 100 (likely at least 90), SEO 100 (likely at least 95).

## 2. Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| SEO-7-1 | Low | **`sitemap.php` does not exist (SEO-5, [C]).** The "404 when `APP_PUBLIC_URL` is empty" check (SEO-0-4) passes only because the file is absent (Apache's default HTML 404). `architecture.md` lists the file, and Phase 8 P8-4 says setting `APP_PUBLIC_URL` "enables ... sitemap", so a public deployment would have none. `robots.txt` has no `Sitemap:` line either. | `ls pulseclass/` has no `sitemap.php`; `curl -i /pulseclass/sitemap.php` returns 404 `text/html; charset=iso-8859-1`. | Either build it (about 15 lines: if `APP_PUBLIC_URL === ''` send 404 with no body, else XML with one `<url>` for `APP_PUBLIC_URL . '/'`, and add the `Sitemap:` line at deploy time), or mark SEO-5 deferred in `requirements.md` and fix the P8-4 wording. If built, re-run the 404 check on the LAN. | SEO Specialist / owner (scope) |
| SEO-7-2 | Low | **Both fonts are preloaded, and that delays first paint on a slow link.** The 34 KB variable font and the 10 KB mono font (44 KB together) compete with the two render-blocking stylesheets (41 KB gzip). Blocking both `.woff2` requests brought FCP/LCP down by about 0.3 to 0.4 s. Still inside the targets, so Low. | `index.php` FCP=LCP, three runs each. With preloads: Slow 4G 1336, 1352, 1424 ms; Fast 3G 2148, 2120, 2168 ms. Fonts blocked: Slow 4G 1064, 944, 1028 ms; Fast 3G 1756, 1848, 1936 ms. CLS 0 in both cases (swap does not shift). | Keep the preload of the Next variable font (SEO-9 asks for "the main woff2"). Drop the mono preload (`$preloadPinFont` on `index.php`) and re-measure; the PIN box then swaps with `font-display: swap`. Check that the swap does not shift the PIN input (`width` is in `ch`, so a shift is possible). Owner decides whether 0.1 to 0.3 s is worth it. | Frontend / SEO Specialist |
| SEO-7-3 | Low | **`index.php` is sent `Cache-Control: no-store, no-cache, must-revalidate` and `Expires: 1981`.** That blocks back/forward-cache restores (Lighthouse "Page prevented back/forward cache restoration", a diagnostic, not scored) and every visit re-downloads the 3.9 KB HTML. The page is static apart from the `?error=` message. | `curl -D -` on `/` and `index.php`. | Optional: for `index.php` only, send `Cache-Control: no-cache` (revalidate) instead of `no-store`. Not needed to meet the score targets. | Backend |
| SEO-7-4 | Low | **`assets/img/` has no `Cache-Control`.** SEO-9 asks for long cache headers for `assets/`; the `.htaccess` rules cover `vendor/`, `css/`, `js/` and favicons, not `img/`. The OG image (43,022 B) is not on the `index.php` critical path, so no score impact. | `curl -D -` on `assets/img/og-image.png`: only `Last-Modified` and `ETag`. | Add `<If "%{REQUEST_URI} =~ m#/assets/img/#">` with `public, max-age=31536000` (or 1 week if the image might change at the same URL). | SEO Specialist |
| SEO-7-5 | Low | **The "Log in" link on `index.php` is 44x21 CSS px at 360 px.** It is an inline link in a sentence (exempt from WCAG 2.5.8 and ambiguous for Lighthouse's tap-target check, which the newest Lighthouse versions no longer score). Nearby targets are 48 px or more away, so spacing is fine. | CDP `getBoundingClientRect`: link 44x21; Join button 336x48; PIN input 235x58. | Optional: make the link `d-inline-block py-2` so the hit area is about 40 px tall. | UI / Frontend |
| SEO-7-6 | Low | **`twitter:card=summary_large_image` is emitted on the LAN, where there is no `og:image`.** Carry-over of the last part of SEO-3-5. Nobody scrapes the LAN, so harmless. In public mode the image, width, height, type and alt are all present. | LAN head has the card but no `og:image`; the public-mode copy has all five image tags. | None needed. Optionally set `twitter_card` to `summary` when `APP_PUBLIC_URL` is empty. | SEO Specialist |
| SEO-7-7 | Info | **`robots.txt` hard-codes `/pulseclass/api/` (Q7) and only works at a host root.** Lighthouse and crawlers read `/robots.txt` at the host root, which is a 404 on this XAMPP (`http://localhost/robots.txt` and `http://192.168.1.9/robots.txt`). A 404 passes the Lighthouse robots check. | `curl` results. | Known; handled in P8-4 (domain root, `Disallow: /api/`). | Owner |
| SEO-7-8 | Info | **Titles.** `join.php` uses the bare lecture title (no "Join" wording), so two lectures with the same title give two identical `<title>`s; `summary.php` titles reach exactly 60 characters. Both pages are `noindex`, so there is no SEO effect. | Titles in section 3. | None. | |
| SEO-7-9 | Info | **Bootstrap is heavy for this page, and cannot be trimmed without a build step.** `bootstrap.min.css` is 232 KB raw / 31.3 KB gzip, `bootstrap.bundle.min.js` 80.7 KB raw / 23.9 KB gzip (used only for toasts on `index.php`). Lighthouse will list "Reduce unused CSS/JavaScript" and "Render-blocking requests" as opportunities (not scored directly). The JS parse is the only visible cost: long tasks of 50 to 150 ms (up to 300 ms on one cold run) at 4x CPU. | Section 4 measurements. | Accept (ADR-0001: no build step). | |

## 3. SEO checks (TC-17 parts 1, 2, 4)

### 3.1 Robots matrix (SEO-3), page by page

| Page | Status | Robots meta | Match |
| --- | --- | --- | --- |
| `index.php` (also `?error=ended&code=...`) | 200 | `index,follow` | Pass |
| `instructor/login.php` | 200 | `noindex,follow` | Pass |
| `instructor/register.php` | 200 | `noindex,follow` | Pass |
| `join.php?code=K7QM3X` and `?code=E7SEO1` | 200 | `noindex,nofollow` | Pass |
| `join.php` (no code) and bad or ended code | 302 to `index.php?error=...` (no body) | n/a | Pass |
| `instructor/dashboard.php` | 200 | `noindex,nofollow` | Pass |
| `instructor/create.php` | 200 | `noindex,nofollow` | Pass |
| `instructor/live.php?lecture_id=1` | 200 | `noindex,nofollow` | Pass |
| `instructor/summary.php?lecture_id=1` and `=7` | 200 | `noindex,nofollow` | Pass |
| `instructor/live.php` and `summary.php`, unknown id (error page) | 404 | `noindex,nofollow` | Pass |
| `instructor/end.php` (GET and POST) | 302 to `dashboard.php` / `summary.php?lecture_id=7` (no body) | n/a | Pass |
| Unauthenticated `instructor/dashboard.php` | 302 to `login.php` | n/a | Pass |
| Fatal-error page (`init.php` source) | 500 | `noindex,nofollow` in the source | Pass (by source) |

`seo_head()` falls back to `noindex,nofollow` when a page passes no value, so a new page cannot become indexable by accident.

API `X-Robots-Tag: noindex` (TC-17 part 2), every file, both GET and POST:

| Endpoint | GET | POST |
| --- | --- | --- |
| `get_live_stats.php` | 401 (anon), 200 (logged in): header present | 405: present |
| `get_questions.php` | 400, 403, 200: present | 405: present |
| `moderate_question.php` | 405: present | 401: present |
| `submit_feedback.php` | 405: present | 400: present |
| `submit_question.php` | 405: present | 400: present |
| `upvote_question.php` | 405: present | 400: present |
| `not_found.php` and any unknown `api/*.php` | 404 JSON: present | 404: present |

### 3.2 Titles, description, canonical, social, JSON-LD, semantics

| Check | Result |
| --- | --- |
| SEO-1 titles | All end in ` \| PulseClass`, at most 60 characters, unique per page type. `index` 47 ("Join a lecture: anonymous feedback"), `login` 19, `register` 41, `dashboard` 26, `create` 24, error "Lecture not found" 30, `join` 58 with the 45-character cut, `live` 59 (limit 6+40+13), `summary` 60 (limit 9+38+13). A lecture title of about 90 characters gives "Live: E7 SEO long title WWWW..." and "Summary: E7 SEO long title WWWW..." at 59 and 60, and the join title at 58. Pass. |
| SEO-2 description | `index.php` only, 112 characters (limit 155), plain language, apostrophe escaped. Pass. |
| SEO-4 `robots.txt` | `User-agent: *` / `Disallow: /pulseclass/api/`; noindex pages not blocked; served `text/plain`, gzip. Pass (see SEO-7-7). |
| SEO-5 sitemap | 404 on the LAN; see SEO-7-1. |
| SEO-6 canonical | Omitted on the LAN (checked on `/` and `?error=ended`). Public-mode copy: `<link rel="canonical" href="https://pulseclass.example.org/">`, which also canonicalises the `?error=` variants. Pass. |
| SEO-7 social | LAN: `og:title`, `og:description`, `og:type=website`, `og:site_name`, `og:locale`, `twitter:card`; no `og:url`/`og:image` (correct). Public copy adds `og:url`, `og:image`, `og:image:width=1200`, `og:image:height=627`, `og:image:type=image/png`, `og:image:alt`. `assets/img/og-image.png`: PNG, 1200x627, 8-bit RGB, 43,022 bytes (under 1 MB), served `image/png`. Pass. |
| SEO-8 JSON-LD | Parsed as valid JSON. `@context` https://schema.org; `@type` WebApplication (valid subtype of SoftwareApplication, so `applicationCategory`, `operatingSystem` and `offers` are valid; `isAccessibleForFree` is valid from CreativeWork); `name`, `description` (matches the meta description), `applicationCategory` "EducationalApplication" (a Google-recognised value), `operatingSystem` "Web", `isAccessibleForFree` true, `offers` as `Offer` with `price` 0 and `priceCurrency` USD. Public mode adds `url` and `image` as absolute URLs (SEO-3-1 is fixed). No `aggregateRating` or `review`, so no invented ratings; as documented it is not eligible for the software-app rich result. Not run through the live Schema.org validator (no network call made); checked by hand against the vocabulary. Pass. |
| SEO-10 semantics | `<html lang="en">`; one `h1` ("Join your lecture"); `header`, `main`, `footer` landmarks, plus a skip link; only descriptive link text ("Log in", "Skip to main content"); `viewport` set; `favicon.svg` and `favicon.ico` linked and served (7-day cache); `theme-color` `#1E4FB5`; no images on the page; no console errors or warnings in a Chrome load. Pass. |

## 4. Performance on `index.php` (SEO-9)

Mobile 360x780, cache disabled, 3 runs per profile (a CPU-throttled cold first run is slower than the next two):

| Profile | LCP (ms) | FCP (ms) | CLS | Long tasks (ms) | Approx. TBT (ms) | Transfer |
| --- | --- | --- | --- | --- | --- | --- |
| 4x CPU, no network throttle | 656, 272, 236 | same as LCP | 0 | run 1: 85, 82, 150, 52, 55; runs 2 and 3: none | 174, 0, 0 | 118.6 KB, 9 requests |
| 4x CPU + Slow 4G | 1336, 1352, 1424 | same as LCP | 0 | 59 to 197 | 98 to 151 | 118.6 KB |
| 4x CPU + Fast 3G | 2148, 2120, 2168 | same as LCP | 0 | 0 to 72 | 0 to 22 | 118.6 KB |

- **LCP** is a text element (the footer paragraph), so LCP equals FCP and there is no image or font in the LCP path. All three profiles are under 2.5 s; Fast 3G with 4x CPU is the tightest at 2.12 to 2.17 s.
- **CLS** is 0 in every run: zero layout-shift entries on `index.php`, `join.php`, `summary.php`, `dashboard.php`, and `live.php?lecture_id=1` (including with the QR code box, on all three profiles). The fonts swap without a shift.
- **Transfer** per request (gzip where applicable): HTML 2.0 KB (3.9 KB raw), `bootstrap.min.css` 31.7 KB, `style.css` 9.4 KB, `bootstrap.bundle.min.js` 24.3 KB, `api.js` 2.9 KB, `forms.js` 2.8 KB, fonts 34.4 KB + 10.4 KB, `favicon.svg` 0.7 KB. No images, no third-party requests.
- **Render-blocking:** two stylesheets (`bootstrap.min.css`, `style.css`), in `<head>`. All three scripts have `defer` and sit at the end of `<body>` (priority Low).
- **Fonts:** both `woff2` preloaded with `crossorigin`; both `@font-face` rules use `font-display: swap`; both fonts load and are used (Chrome reports `loaded`); `.pc-fine` text is 12.8 px, labels 16 px.
- **Compression (`mod_deflate`):** HTML, CSS and JS are gzip (`Content-Encoding: gzip`, `Vary: Accept-Encoding`): `style.css` 29.8 KB to 9.0 KB, Bootstrap CSS 232 KB to 31.3 KB, Bootstrap JS 80.7 KB to 23.9 KB, `robots.txt` and `favicon.svg` also gzip. `woff2`, `png` and `ico` are correctly not recompressed. API JSON is gzip when requested.
- **Cache headers:** `assets/vendor/*`: `public, max-age=31536000, immutable`; `assets/css/*` and `assets/js/*`: `public, max-age=31536000` with `?v=filemtime` in the markup; favicons 604800; PHP pages `no-store` (SEO-7-3); `assets/img/` none (SEO-7-4).
- **Image sizes:** the only image is the OG image (not loaded by the page), 43 KB.
- **Horizontal scroll:** `scrollWidth` 360 = viewport at 360 px.

Other pages at 4x CPU, no network throttle, for reference: join LCP 0.57 to 0.84 s, live 0.31 to 0.80 s (LCP element is the "Phones can't reach localhost" alert; on Fast 3G 2.39 s), summary 0.48 to 0.68 s, dashboard 0.42 to 0.52 s. Join on Fast 3G with 4x CPU reached 2.28 and 2.78 s (one run over 2.5 s); the targets in SEO-9 apply to `index.php` only.

## 5. Lighthouse estimate (mobile, for the owner's run)

| Category | Estimate | Reasoning |
| --- | --- | --- |
| Performance | about 95 to 100; at least 90 is likely (high confidence) | CLS 0, LCP and FCP about 1.1 to 1.5 s at Slow 4G scale, long tasks small (TBT about 0 to 170 ms at 4x CPU, under the 200 ms "good" mark), 119 KB over 9 requests, all compression and caching in place. Lighthouse uses simulated throttling and the owner's machine, so allow a few points either way. |
| SEO | 100; at least 95 is likely (high confidence) | Every scored audit passes by inspection: title, meta description, HTTP 200, not blocked from indexing (no `X-Robots-Tag`, `index,follow`), descriptive link text, crawlable anchors, viewport, legible font sizes (12.8 px minimum), valid `robots.txt` (404 at the host root counts as none), no bad canonical (omitted). Each failed SEO audit costs more than 5 points, so one failure would put the score near 90; none is expected. |

What would cost points (Performance), in order of likely size:

1. FCP/LCP, from the two render-blocking Bootstrap and app stylesheets (41 KB gzip) plus the 44 KB of font preloads sharing the same link (SEO-7-2; about 0.3 to 0.4 s measured). Only matters if the score falls near 90.
2. TBT, from parsing and running `bootstrap.bundle.min.js` and `forms.js` at 4x CPU (50 to 170 ms of long tasks; one cold run 300 ms). Small.
3. Diagnostics that are not scored: unused CSS and JavaScript (SEO-7-9) and the `no-store` back/forward-cache note (SEO-7-3).

For the owner's run: use Incognito with no extensions (D3), device "Mobile", and `http://localhost/pulseclass/index.php` or the LAN address. The live page's "Phones can't reach localhost" notice appears only on `live.php`, not on `index.php`.

## 6. TC-17 result

| Part | Result |
| --- | --- |
| 1. Titles and robots against SEO-3 | Pass (section 3.1 and 3.2) |
| 2. `X-Robots-Tag: noindex` on `api/*.php` | Pass: all 6 endpoints and the 404 handler, GET and POST, 200 and error responses |
| 3. Lighthouse | Owner (estimate in section 5) |
| 4. JSON-LD validation | Pass (LAN and public mode; no errors; no ratings) |

## 7. Cleanup

The test lecture `E7SEO1` was deleted (its topics went with it). Scratch files are only in the session scratchpad. `config.php` and the repository were not touched; a temporary copy of the app with a public URL was made in the scratchpad and removed.
