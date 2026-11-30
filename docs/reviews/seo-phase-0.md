# SEO review: Phase 0 (P0-7)

Date: 2026-12-01 · Scope: confirm the SEO scope ([implementation-plan.md §3](../implementation-plan.md#3-seo-scope-what-seo-friendly-means-for-this-app)) and the robots matrix (SEO-3) before any code exists · Method: desk review of `requirements.md §5`, `architecture.md §4` and `§7.4`, and `integrations.md`. No code or live site to test yet.

## 1. Scope: confirmed

- Only `index.php` is indexable. Every other page holds private data (lecture codes, questions, summaries) or is an auth form, so keeping them out of search is correct.
- Social previews (SEO-6, SEO-7) and the sitemap (SEO-5) only matter on a public deployment, and are correctly gated on `APP_PUBLIC_URL`.
- Not adopting clean URLs is correct for a private tool. It removes a `mod_rewrite` dependency for no ranking gain.

## 2. Robots matrix (SEO-3) against the page list

Every file in [architecture.md §4](../architecture.md#4-application-structure) is covered.

| File | Renders HTML? | Robots | Source |
| --- | --- | --- | --- |
| `index.php` | Yes | `index,follow` | SEO-3 |
| `instructor/login.php`, `register.php` | Yes | `noindex,follow` | SEO-3 |
| `join.php`, `instructor/dashboard.php`, `create.php`, `live.php`, `summary.php` | Yes | `noindex,nofollow` | SEO-3 ("every other page") |
| `instructor/logout.php`, `end.php` | No: POST, then redirect | n/a | No tag needed |
| `api/*.php` | No: JSON | `X-Robots-Tag: noindex` header | SEO-3 |
| `sitemap.php` | XML | n/a | SEO-5 |
| `robots.txt` | Text | Disallows `{APP_BASE_PATH}/api/` only | SEO-4 |

Result: **the matrix is complete and consistent.** Findings below are gaps around it, not errors in it.

## 3. Findings

| ID | Severity | Finding | Proposed resolution | Owner |
| --- | --- | --- | --- | --- |
| SEO-0-1 | Medium | **`robots.txt` is only honoured at the host root.** Crawlers fetch `/robots.txt`, never `/pulseclass/robots.txt`. With `APP_BASE_PATH = '/pulseclass'`, SEO-4 has no effect. On the LAN this does not matter (nothing is crawled), but on a public deployment it does. | Recorded as [open-questions.md](../open-questions.md) Q7. Default: a public deployment serves the app at the domain root (`APP_BASE_PATH = ''`), so `pulseclass/robots.txt` *is* the host root file. The API pages are also protected by `X-Robots-Tag`, so this is defence in depth, not the only control. | Owner (decision), then Lead (docs) |
| SEO-0-2 | Low | **`APP_PUBLIC_URL` was missing from the config docs.** SEO-5 to SEO-7 depend on it, but `architecture.md §4` and `§7.4` did not list it. | **Fixed in Phase 0:** added to both, with the LAN value `''`. | Lead |
| SEO-0-3 | Low | **The minimal 403 page** from `require_owner()` is not covered by SEO-3's wording. It is not linked anywhere, so the risk is small. | Treat it as "every other page": it sends `noindex,nofollow`. Check in Phase 3 (P3-8/P3-9). | Backend (P3-1) |
| SEO-0-4 | Low | **`sitemap.php` when disabled** (`APP_PUBLIC_URL` empty): the docs do not say what it returns. | Return 404 with no body, so no empty or LAN-address sitemap is ever served. Check in Phase 7. | SEO Specialist |

## 4. Note on method

The plan assigns this task to the SEO Specialist (`claude-seo:seo-technical`). With no code or URL to crawl, that agent would only re-read the same docs, so the Lead did this desk review directly. The `claude-seo` agents start in Phase 1, when there are real pages to test.
