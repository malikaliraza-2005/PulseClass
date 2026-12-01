# SEO review: Phase 3

Date: 2026-12-01 · Scope: `index.php` SEO added in commit f033079 (SEO-1 to SEO-3, SEO-6 to SEO-8, SEO-10) · Method: live `curl` of the LAN pages, a PHP CLI harness that calls `seo_head()` with `APP_PUBLIC_URL='https://pulseclass.example.org'` (harness in the scratchpad, `config.php` untouched), file inspection of the OG image, and a read of the `robots` values in the page sources. No app code was changed.

## 1. Checks that pass

| Check | Result |
| --- | --- |
| `index.php` title | "Join a lecture \| PulseClass" = 27 chars (limit 60). Pass. |
| Description | 112 chars (limit 155), plain language, apostrophe escaped as `&#039;` in the attribute. Pass. |
| Robots on `index.php` | `index,follow`. No `X-Robots-Tag` header on it. Pass. |
| `join.php?code=K7QM3X` | `noindex,nofollow`. Title is the lecture title cut to 45 chars plus ` \| PulseClass`, so at most 58. Live title was 58. Pass. |
| `instructor/live.php`, `instructor/create.php` | Source sets `noindex,nofollow`; live title is "Live: " + at most 40 chars + suffix = at most 59. Unauthenticated requests get a 302 to `login.php` (`noindex,follow`), so the rendered tag could not be fetched without a session. Pass by source. Note that `/pulseclass/create.php` (no `instructor/`) is a plain 404. |
| LAN mode | `canonical`, `og:url` and `og:image` are omitted. `og:title`, `og:description`, `og:type`, `og:site_name`, `twitter:card` stay. Matches SEO-6 and SEO-7. |
| Public mode (harness) | `canonical` and `og:url` = `https://pulseclass.example.org/`; `og:image` = `https://pulseclass.example.org/assets/img/og-image.png`; `og:image:alt` present. All absolute, all escaped. |
| OG image | `assets/img/og-image.png`: PNG, 1200 x 627, 8-bit RGB, 43,022 bytes (limit 1 MB), served as `image/png`. Pass. |
| JSON-LD syntax | Valid JSON, `@context` is `https://schema.org`, `@type` `WebApplication` (valid subtype of `SoftwareApplication`), `applicationCategory` `EducationalApplication` (valid), `operatingSystem` "Web", `isAccessibleForFree` true, `offers` is an `Offer` with `price` 0 and `priceCurrency` USD. No placeholders, no deprecated types. Encoded with `JSON_HEX_TAG`, so `</script>` cannot break out. Pass. |

## 2. Findings

| ID | Severity | Finding | Evidence | Fix |
| --- | --- | --- | --- | --- |
| SEO-3-1 | Medium | **JSON-LD has no `url`.** On a public deployment the entity is not tied to the page URL, and Google and the Schema.org validator treat `url` as the main identifier for a `WebApplication`. | The JSON-LD in `index.php` has no `url` key. The harness shows the canonical URL is available in public mode. | In `index.php`, add `'url' => seo_public_url() . '/'` only when `seo_public_url() !== ''` (an absolute URL, never `''` or a relative one). Optionally also add `'image'` (the absolute OG image URL) the same way. |
| SEO-3-2 | Low | **Rich-result eligibility: none, and none should be faked.** Google's Software App rich result requires `aggregateRating` or `review` (plus `offers.price`, `name`). This block has neither, so it gives entity and context signals but no SERP feature. | No `aggregateRating` or `review` in the block. | Leave as is. Do **not** add invented ratings; that breaks Google's structured-data policy. Update SEO-8's wording to say "valid Schema.org markup; not eligible for a rich result". |
| SEO-3-3 | Low | **`offers.priceCurrency` is arbitrary.** Google recommends a currency with `price`; "USD" for a free LAN tool is harmless and passes validation, but is a guess. | `'priceCurrency' => 'USD'` | Keep it. `price: 0` plus `isAccessibleForFree: true` already says "free". Record in the docs that the currency is a formality. |
| SEO-3-4 | Low | **Title wording.** The `<title>` is the generic "Join a lecture \| PulseClass", while the `h1` reads "Join your lecture" and `og:title` reads "PulseClass: anonymous, real-time lecture feedback". A search result shows a title with no brand-purpose keywords, and the three strings disagree. | Live `<title>`, `<h1>`, `og:title`. | Use the SEO-1 pattern with a more descriptive page name, for example "Anonymous lecture feedback \| PulseClass" (38 chars), or align the `h1` with the title. Owner decision. |
| SEO-3-5 | Low | **Social image metadata is minimal.** There is no `og:image:width`, `og:image:height` or `og:image:type`, and no `og:locale`. LinkedIn and Facebook can render the first share faster and more reliably with the dimensions. `twitter:card` is `summary_large_image` even on the LAN where no image is emitted (harmless, nobody scrapes the LAN). | Output of `seo_head()` in both modes. | Inside the `$hasImage` branch of `seo.php`, add `og:image:width` 1200, `og:image:height` 627, `og:image:type` `image/png`. Add `og:locale` `en`. |
| SEO-3-6 | Low | **`robots.txt` hard-codes `/pulseclass/api/`** and the file is only honoured at the host root. This is the known Q7 and SEO-0-1, repeated here so the Phase 3 sign-off does not lose it. | `robots.txt` content (served as text/plain). | No change now; switch to `Disallow: /api/` and add the `Sitemap:` line on the public deployment. |
| SEO-3-7 | Low | **`X-Robots-Tag` only on API and error paths; the 302 redirects from instructor pages carry none.** The redirect has no body, so nothing is indexable. Informational. | `curl -i instructor/live.php` returns 302 with no robots header. | None needed. |
| SEO-3-8 | Low | **Sitemap (SEO-5) is not part of this commit.** `index.php` is canonical-ready, but there is no `sitemap.php` yet. | `ls pulseclass/` shows no `sitemap.php`. | Phase 7 task. When built, return 404 when `APP_PUBLIC_URL` is empty (SEO-0-4). |

## 3. Result

No Critical or High findings. SEO-3 (robots), SEO-1, SEO-2, SEO-6 and SEO-7 behave as specified in both LAN and public modes; SEO-8 is valid Schema.org. The one change worth making before public deployment is SEO-3-1 (`url` in the JSON-LD). I did not run Google's Rich Results Test (no public URL); the validation above is by manual comparison to the Schema.org and Google documentation.
