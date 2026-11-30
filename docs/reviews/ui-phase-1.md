# UI review: Phase 1 (P1-8, UI part)

Date: 2026-12-01 · Branch: `phase-1/foundation` · Reviewer: UI Reviewer (report only, no fixes)

Scope: `pulseclass/assets/css/style.css`, `pulseclass/includes/header.php`, `pulseclass/includes/footer.php`, the toast half of `pulseclass/assets/js/api.js`, and the sampler page `pulseclass/_smoke.php` (live at `http://localhost/pulseclass/_smoke.php`). Screens and components from later phases are out of scope, but where the Phase 1 theme layer already decides how they will look, that is reported here (marked "forward").

## 1. Method

- **Skill:** `web-design-guidelines` is **unavailable** (not installed on this machine). In its place, this review uses [design.md §14](../design.md#14-design-review-checklist-run-after-each-slice-that-touches-ui) plus WCAG 2.2 AA.
- **Browser:** the Chrome extension was not available. Headless Chrome was driven over the DevTools protocol with two scripts written for this review (copies of the existing `cdp_smoke.mjs`, extended):
  - `ui_review.mjs`: computed styles, fonts, landmarks, a Tab pass with outline and size per stop, toasts (two variants, limit of 3, every variant's border, Shift+Tab to the close button), widths 360 / 576 / 768 / 992 / 1400, 200 % zoom (640 px at DPR 2), 400 % reflow (320 px at DPR 4), `prefers-reduced-motion: reduce`, and a scan for monospace, uppercase, shadows and gradients.
  - `ui_probe.mjs`: isolates the toast exception (burst, spaced, autohide, close, hover pause), and **injects** later-phase Bootstrap components into the live DOM (vote `btn-group`, disabled and hovered; `btn-danger`; `btn-secondary`; `btn-sm`; `nav-pills`; `progress`; `is-invalid`; `alert-warning`; badges) to see what the theme layer gives them. No source file was changed.
- **Contrast:** WCAG relative-luminance formula, run in Node over every colour pair seen in computed styles (table in §3).
- **Evidence folder** (scratch; may be cleared on reboot): `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\review-ui\` with `report.json`, `probe.json`, `contrast.txt` and the PNGs in `out\`. Screenshots below are named relative to `out\`. All PNGs cited were opened and looked at.
- **Not done:** a real screen reader pass, and the projector "3 m rule" (no live page exists yet).

## 2. What passed

| Check | Result | Evidence |
| --- | --- | --- |
| Tokens match §4.1 | **Pass.** All 13 `--pc-*` hex values in `style.css` lines 6–9 equal the §4.1 table. Type tokens `--pc-fs-fine` … `--pc-fs-4` equal the §4.2 scale (0.8 / 1 / 1.25 / 1.563 / 1.953 / 2.441 rem). | Source read; computed `body` bg `rgb(242,244,247)`, colour `rgb(27,36,51)` |
| Theme layer matches §5 | **Pass.** `style.css` lines 3–68 and the §5 code block (design.md lines 184–249) are **byte-identical** (`diff` clean). | `diff` of the two extracts |
| No bare-Bootstrap overrides outside the theme layer | **Pass.** After line 68 only `@font-face`, `:root` custom tokens, `body`, `h1`–`h6`, `b`/`strong`, `html.pc-live` and `.pc-*` classes appear, as §5 allows. | Source read |
| Fonts | **Pass.** Both faces `loaded`, both `display=swap`. Next is preloaded (`as=font type=font/woff2 crossorigin`), Mono is loaded by CSS on first use. No "preloaded but not used" warning. | `report.json` → `fonts`, `structure.preload`, `resourceFonts` |
| `tabular-nums` | **Pass.** With `.pc-num`, "11111" and "88888" are both 50.56 px wide; without it they are 32.56 and 49.20 px. | `report.json` → `tabular` |
| Mono only for the PIN | **Pass.** The only element whose text renders in a monospace family is `p.pc-font-pin` ("K7QM3X"). | `report.json` → `monoUsers` |
| Type sizes | **Pass.** Text sizes on the page: 12.8, 16, 20, 25.008, 31.248, 39.056 px. Nothing below 12.8 px. h1 = 25 px / 700 / 1.2; h2 = 20 px. | `report.json` → `fontSizes`, `styles` |
| Structure | **Pass.** `lang="en"`; exactly one `h1`; `header`, `main#main`, `footer` landmarks; one `aria-live="polite"` region (`#pc-toasts`); title "Smoke test \| PulseClass". | `report.json` → `structure` |
| Footer microcopy | **Pass.** Exactly "Anonymous. PulseClass never asks for your name, email or student ID." (§10). | `report.json` → `structure.footerText` |
| Focus indicator | **Pass.** Every stop (input, `btn-primary`, `btn-outline-primary`, toast close) shows one indicator: `outline: 3px solid rgb(30,79,181)`, offset 2 px, `box-shadow: none`. No Bootstrap glow. | `report.json` → `focus`, `toastFocusPath`; `focus-1.png` … `focus-3.png`, `toast-close-focus.png` |
| Toast close target | **Pass.** 44 × 44 px, `aria-label="Close"`, icon contrast 3.95 : 1. | `report.json` → `toast[].close` |
| Toasts | **Pass.** White surface, ink text at 16 px, 8 px radius, coloured 1 px border, overlay shadow only. Limit of 3 holds. Success autohides (gone after 4.8 s); hovering pauses it (still present after 5.3 s). Close button removes it with no error. | `report.json` → `toast`, `toastLimit`; `probe.json` → `C_*`, `D_*`, `E_*`; `toast-desktop-1280.png` |
| Toast position | **Pass.** < 768 px: bottom, 16 px gutters (at 360 px: left 16, width 328, bottom gap 16). ≥ 768 px: top right, 16 px from the top, about 31 px from the right. | `report.json` → `responsive`; `w360.png`, `w768.png` |
| No horizontal scroll | **Pass** at 360, 576, 768, 992, 1400, at 640 px DPR 2 (200 % zoom) and at 320 px DPR 4 (400 % reflow, WCAG 1.4.10). | `report.json` → `responsive`, `zoom200`, `zoom400-320`; `w360.png`, `zoom400-320.png` |
| Reduced motion | **Pass.** With `prefers-reduced-motion: reduce`, no element has a transition or animation; the toast's transition is `none`. Without it, only Bootstrap's 150 ms toast fade and control colour transitions run (allowed by §4.5). | `report.json` → `reducedMotion`, `normalMotion` |
| §13 banned patterns on the Phase 1 surface | **Pass.** No gradients, no in-page shadows, no uppercase or tracked text, no icons, no emoji, `color-scheme: light`. | `report.json` → `bgImages`, `shadows`, `textTransform` |
| Console | **Pass on the normal path** (load, Tab, one or two toasts, close, autohide). See UI-1-2 for the one exception found. | `report.json` → `problems` |

## 3. Contrast

All ratios computed with the WCAG 2.x formula.

| Pair (where it is used) | Ratio | Needs | Result |
| --- | --- | --- | --- |
| `--pc-ink` on board / on tray (body, headings) | 15.59 / 14.15 | 4.5 | Pass |
| `--pc-ink-muted` on board (placeholder) | 6.91 | 4.5 | Pass |
| `--pc-ink-muted` on tray (smoke helper text; footer fine print at 12.8 px) | 6.27 | 4.5 | Pass |
| `--pc-ink-muted` on tray (placeholder of a **focused** input, see UI-1-1) | 6.27 | 4.5 | Pass |
| Marker blue on board / on tray (links, `btn-outline-primary` text) | 7.39 / 6.71 | 4.5 | Pass |
| White on marker blue / hover `#183F91` / active `#14347A` (`btn-primary`) | 7.39 / 9.73 / 11.65 | 4.5 | Pass |
| Focus ring on tray / on board | 6.71 / 7.39 | 3 | Pass |
| `--pc-control` border on board / on tray | 3.99 / 3.62 | 3 | Pass |
| `--pc-rule` on board / on tray | 1.39 / 1.26 | n/a (decorative only) | OK as used |
| Toast border: success / danger / primary | 5.32 / 5.57 / 7.39 | n/a (message is in text) | OK |
| Toast border: warning `#B26A00` | 4.24 | n/a | OK |
| Toast border: secondary (the **default** variant) `#8A94A3` | 3.07 | n/a | OK, but weak |
| Toast border: info `#0DCAF0` (Bootstrap default, off-palette) | 1.96 | n/a | See UI-1-7 |
| Toast close icon (black at opacity .5 on white) | 3.95 | 3 | Pass |
| **White on graphite `#8A94A3`** (design §6.4 "Ended" badge, `text-bg-secondary`) | **3.07** | 4.5 | **Fail** (UI-1-6) |
| `#DC3545` `.invalid-feedback` on board / on tray (Bootstrap default) | 4.53 / **4.11** | 4.5 | Pass / **Fail** (UI-1-7) |
| White on `#DC3545` `btn-danger` / on `#6C757D` `btn-secondary` | 4.53 / 4.69 | 4.5 | Pass, but off-palette (UI-1-7) |
| Bars on the **actual** track `#E9ECEF`: red / amber | 4.70 / 3.57 | 3 | Pass (but the track is the wrong token, UI-1-4) |

## 4. Findings

| ID | Severity | Finding | Evidence | Suggested fix | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-1-1 | Medium | **A focused input turns grey.** Bootstrap's `.form-control:focus { background-color: var(--bs-body-bg) }` (specificity 0,2,0) beats the theme layer's `.form-control { background-color: var(--pc-board) }` (0,1,0), and `--bs-body-bg` is the tray. The theme layer's own `.form-control:focus` rule resets border and shadow but not the background. Every input in the app (including the index-page PIN hero, §6.1) flips from board white to tray grey while it has focus, which undoes the "white surfaces" fix in the integration log. | Computed on focus: `bg=rgb(242,244,247)` vs `rgb(255,255,255)` unfocused (`report.json` → `focus[0]`, `styles`). Visible in `focus-1.png`. | Add `background-color: var(--pc-board)` to the theme layer's `.form-control:focus, .form-select:focus` rule. Sync the §5 block. | Frontend (`style.css`), Designer (§5 sync) |
| UI-1-2 | Medium | **Uncaught `TypeError` when toasts arrive in a burst.** When a 4th toast is shown while the oldest is still fading in (< 150 ms), `removeToast()` calls `dispose()` and removes the element; Bootstrap's queued "shown" callback then runs on a null element. The visible result is correct (3 toasts), but the console gets an uncaught exception, which breaks the "no console errors" definition of done. Spaced toasts (400 ms apart), autohide and the close button are all clean. | `probe.json` → `A_burst` / `A_problems`: `TypeError: Cannot read properties of null (reading 'classList')` at `bootstrap.bundle.min.js:6:78758`. `B_problems`, `C_problems`, `D_problems` empty. | When dropping the oldest, do not `dispose()` a toast that is still transitioning: for example remove it from the container and let Bootstrap finish, or `hide()` it and remove it in `hidden.bs.toast` (already wired), keeping the visible count at 3 by counting only toasts without `.hide`/`.showing`. Re-test with 4 synchronous `showToast()` calls. | Frontend (`api.js`) |
| UI-1-3 | Medium (forward: Phase 4 vote buttons) | **Vote button colours fall back to Bootstrap defaults on hover and when disabled, including the banned `#ffc107`.** The theme layer sets only some of each `.btn-outline-{success,warning,danger}` variable. Unset: `--bs-btn-hover-border-color` and the three `--bs-btn-disabled-*` values. §7.1 disables the whole group while a vote is in flight, so every vote briefly shows Bootstrap green/yellow/red; the "A Bit Confused" text becomes `#FFC107` at 65 % opacity (1.39 : 1). Hovering "A Bit Confused" gives a `#FFC107` border around the `#7A4A00` fill. §13 bans Bootstrap's `#ffc107`. | Injected `btn-group` (`probe.json` → `F`): disabled warning `color=rgb(255,193,7) border=rgb(255,193,7)`; disabled success `rgb(25,135,84)`; disabled danger `rgb(220,53,69)`; hover warning `border-color=rgb(255,193,7)`; hover success/danger borders `#198754` / `#DC3545`. See `probe-hover-warning.png` (top row, second group is the disabled state). | Add `--bs-btn-hover-border-color` and `--bs-btn-disabled-color` / `--bs-btn-disabled-border-color` (marker colours) to the three outline variants in the theme layer, as was done for `.btn-outline-primary`. Update §5. | Frontend (`style.css`), Designer (§5) |
| UI-1-4 | Medium (forward: Phase 4 Confusion Map) | **The bar track token never applies, and bars get 6 px corners.** The theme layer sets `--bs-progress-bg: var(--pc-track)` on `:root`, but Bootstrap's `.progress, .progress-stacked` rule redeclares `--bs-progress-bg: var(--bs-secondary-bg)` on the element itself, so the `:root` value is dead. The track renders `#E9ECEF`, not `--pc-track` `#E4E8EE`. The bars also inherit `--bs-progress-border-radius: var(--bs-border-radius)` = 6 px, but §4.4 says bars are 2 px. The §11 bar-contrast figures (4.5 / 4.3 / 3.4) were computed against `#E4E8EE`. | Injected `.progress` (`probe.json` → `F.progress`): `background-color=rgb(233,236,239); border-radius=6px`. `bootstrap.min.css`: `.progress,.progress-stacked{…--bs-progress-bg:var(--bs-secondary-bg);--bs-progress-border-radius:var(--bs-border-radius)…}`. | Move the variable to the component: `.progress, .progress-stacked { --bs-progress-bg: var(--pc-track); --bs-progress-border-radius: 2px; }` in the theme layer, and drop the dead `:root` line. Update §5 (the doc has the same dead line). | Frontend (`style.css`), Designer (§5) |
| UI-1-5 | Medium | **Default buttons and inputs are 38 px tall, under the project's 44 px touch target.** §11 says "every other touch control at least 44×44 px" (beyond WCAG 2.5.8's 24 px, on purpose). The theme layer does not raise Bootstrap's defaults, so every default-size `.btn` (Post, Log in, Create lecture, Mark answered is even smaller at 31 px with `btn-sm`) and every `.form-control` will be 38 px on phones unless each page remembers to fix it. | Computed: `.btn-primary` and `.btn-outline-primary` `height=38px`; input `544x38` (`report.json` → `styles`, `focus`). Injected `btn-sm` `height=31px` (`probe.json` → `F.btnSm`). | Designer to confirm the intent (all controls, or touch-only, and whether inputs count). Then set it once in the theme layer, for example `.btn, .form-control, .form-select { min-height: 44px; }` (or via `--bs-btn-padding-y`), and a `@media (pointer: coarse)` rule for `btn-sm` per §7.7. | Designer (decide, §11/§5), then Frontend |
| UI-1-6 | Medium (forward: Phase 3 dashboard; doc issue) | **design.md §6.4 specifies a failing pair: the "Ended" status badge, white text on graphite.** White on `--pc-none` `#8A94A3` is **3.07 : 1**, below 4.5 : 1 for text (WCAG 1.4.3), and the badge is small (`.badge` renders at 12 px). This is the same failure the integration log already fixed for toasts (`text-bg-secondary`). | Contrast table §3. Injected `badge text-bg-secondary`: `color=rgb(255,255,255) background=rgb(138,148,163)` (`probe.json` → `F.badgeEnded`); visible in `probe-hover-warning.png`. | Change §6.4: for example "Ended" as `--pc-ink-muted` text with a 1 px `--pc-control` border on white, or white on `--pc-ink-muted` (6.91 : 1). Add "never `text-bg-secondary`" next to the `.text-secondary` rule in §5 and §13. | Designer |
| UI-1-7 | Low (forward) | **Other Bootstrap components still use default (off-palette) values**, so they will look like stock Bootstrap when first used: `btn-danger` `#DC3545` (End-lecture modal, §7.11); `btn-secondary` `#6C757D` (Keep running); `nav-pills` active `#0D6EFD` (join.php tabs, §6.2); `.invalid-feedback` `#DC3545` at 14 px (4.11 : 1 on tray, and 14 px is not on the §4.2 scale); `.badge` at 12 px (below the 12.8 px floor); `btn-lg` radius 8 px and `btn-sm` radius 4 px (§4.4 says 6 px); `.text-body` `#212529` (`--bs-body-color-rgb` not themed); the `info` toast variant border `#0DCAF0` (1.96 : 1, off-palette; `api.js` accepts it). | `probe.json` → `F` (`btnDanger`, `btnSecondary`, `pillActive`, `invalidFeedback`, `badge`, `outlineSuccess` radius `8px`, `btnSm` radius `4px`, `textBody`); `report.json` → `toastVariants.info`; `probe-components.png`. | Theme each in the layer through its component variables (`--bs-nav-pills-link-active-bg`, `--bs-form-invalid-color`/`-border-color`, `--bs-border-radius-lg`/`-sm`, `--bs-body-color-rgb`, `.btn-danger`/`.btn-secondary` variables), set `.badge` font size to the scale, and either theme or drop `info` from `TOAST_VARIANTS`. Designer lists the expected values in §5. | Designer (§5 values), Frontend |
| UI-1-8 | Low | **Toasts sit before `<main>` and outside every landmark.** The container is between `header` and `main`, so a keyboard user who triggers a toast from a page control has to Shift+Tab back through the page to reach its close button (on the smoke page: button → input → close). It is also content outside any landmark (axe "region"). Autohide pauses on hover and focus, so the message is not lost. | `header.php` line 45; `report.json` → `toastFocusPath`; `structure.liveRegions` parent `BODY`. | Move `#pc-toasts` to the end of `<body>` (after `footer`, before the scripts) so close buttons come right after the page content in tab order; keep it a single `aria-live="polite"` region. | Frontend |
| UI-1-9 | Low (forward: Phase 4 live page) | **On wide screens the top-right toast stack covers the top-right of the header**, which is where §6.3 places "Updated 10:42:05" and **End lecture**. A focused End-lecture button could be hidden for 4–6 s (WCAG 2.4.11 Focus Not Obscured). On phones the bottom stack can cover a focused control at the bottom of the viewport. | `toast-desktop-1280.png`: the first toast starts at y = 16 inside the 58 px header. `report.json` → `responsive.768` … `1400`: `top=16`. | Designer to choose: offset the desktop stack below the header (for example `top` = header height) or move it to bottom-right on all sizes. Record it in §7.10. | Designer, then Frontend |
| UI-1-10 | Low (forward: Phase 3 index, Phase 4 live) | **The Mono font is not preloaded.** It loads only when CSS first uses it, so the PIN (index-page hero input and live-page PIN) will render in the fallback monospace first and then swap. The §6.1 PIN cells are drawn with `calc(1ch + .5em)`, which depends on the Mono `ch` width, so the cell rules will jump on swap. | `report.json` → `resourceFonts`: Mono `initiator=css`, Next `initiator=link`. | Let pages that show the PIN add a Mono preload (for example a `$preloadFonts` view variable in `header.php`), with `crossorigin`. | Frontend |
| UI-1-11 | Low | **No skip link and no `nav` landmark yet.** §11 lists `nav` as a required landmark, and P1-6 mentions a navbar, but the header holds only the wordmark. Nothing is focusable before `main` today, so WCAG 2.4.1 is not at risk yet. Once the instructor navbar arrives (Phase 2: name plus Log out), a "Skip to content" link to `#main` becomes worthwhile; §11 does not currently ask for one. | `report.json` → `structure.landmarks` = `header`, `main#main`, `footer`; `skipLink` = `[]`. | Designer: decide whether §11 requires a skip link once the navbar exists. Frontend: add `nav` with the navbar in Phase 2. | Designer, Frontend (Phase 2) |
| UI-1-12 | Low (doc accuracy) | **§11 quotes the focus ring at 7.4 : 1, but that is against white only.** Most focusable controls sit on the tray, where the ring is 6.71 : 1. Both pass easily; the doc should state both, as §4.1 already does for `--pc-control`. | Contrast table §3. | Edit §11's "focus ring (7.4)" to "focus ring (7.4 on board, 6.7 on tray)". | Designer |

**Counts:** Critical 0 · High 0 · Medium 6 · Low 6.

## 5. design.md §14 checklist

| Item | Result | How checked |
| --- | --- | --- |
| **Visual hierarchy:** primary action found in 2 s | N/A | No product screen in Phase 1 |
| Exactly one `btn-primary` per view | Pass | Smoke page has one (`desktop-1280.png`) |
| **Typography:** only §4.2 steps; nothing below 12.8 px | Pass (Phase 1 surface) | Computed sizes 12.8 / 16 / 20 / 25 / 31.2 / 39.1 px. Forward risk: `.badge` 12 px, `.invalid-feedback` and `btn-sm` 14 px (UI-1-7) |
| Line length ≤ 65ch; sentence case; no all-caps | Pass | `.pc-measure` = 65ch; no `text-transform: uppercase` or tracking found |
| Score numerals line up (tabular) | Pass | `.pc-num` digit widths equal (50.56 px for 11111 and 88888) |
| **Spacing:** only Bootstrap spacers | Pass | `style.css` adds no margins or paddings beyond the 44 px toast close box; header, footer and smoke page use `py-3`, `mt-4`, `mt-lg-5`, `mb-2` |
| Left-aligned except numerals; edges line up | Pass | `desktop-1280.png`, `w360.png` |
| **Responsive:** 360 / 576 / 768 / 992 / 1400 with no horizontal scroll | Pass | `report.json` → `responsive`; also 200 % and 400 % zoom |
| Votes stacked below 576 px | N/A | Phase 4 |
| Live page at projector distance | N/A | Phase 4 |
| **Accessibility:** keyboard-only pass, focus visible, not hidden by sticky bars | Pass, with notes | Every stop has a single 3 px outline (`focus-*.png`, `toast-close-focus.png`). No sticky bars yet. Tab-order note UI-1-8; obscuring risk UI-1-9 |
| Contrast of new colour use checked | **Fail (doc, forward)** | Phase 1 pairs all pass (§3). The §6.4 "Ended" badge pair fails (UI-1-6); Bootstrap invalid text fails on tray (UI-1-7) |
| Screen-reader names of votes, upvotes, rows | N/A | Phase 4/5. Toast close is "Close"; no screen reader was run |
| Reduced motion: nothing animates | Pass | `report.json` → `reducedMotion.animated = []` |
| **Consistency:** wording matches §10 | Pass | Footer line exact; sampler toasts use "Question posted" and the §10 generic 500 text |
| Radii and borders follow §4.4 | Pass (Phase 1 surface) / forward fail | Buttons and input 6 px, toast 8 px, input border `--pc-control`. Bars 6 px instead of 2 px (UI-1-4); `btn-lg` 8 px and `btn-sm` 4 px (UI-1-7) |
| **Interaction:** every request shows a pending state | N/A | No requests in Phase 1 |
| Every §8 error path triggered | N/A | No product screens |
| Polling doesn't move focus or scroll | N/A | No polling yet |
| **Template check** (§13) | Pass | No gradients, in-page shadows, icons, emoji, caps or mono outside the PIN on the Phase 1 surface. Forward: banned `#ffc107` reachable via vote hover/disabled (UI-1-3) |

## 6. Gate 1 view

There are no Critical or High UI findings, so the UI review does not block Gate 1 by itself. UI-1-1 and UI-1-2 are in Phase 1's own files and are cheap to fix now. UI-1-3 to UI-1-6 are in the theme layer or in design.md, and fixing them now saves rework in Phases 3–5. If any Medium is deferred instead, it needs the owner's OK and an entry in `deferred.md`.

---

## 7. Re-verification (round 2)

Date: 2026-12-01 · Commit: `d8b8b12` ("Phase 1: fix review round 1 findings") · Method: the round 1 scripts, re-run on ports 9343–9345 against `http://localhost/pulseclass/_smoke.php`, plus a new probe, `ui_probe_r2.mjs`. The probe adds 9 button classes to the page in the browser only, each in its base, hover, active and disabled state, along with `btn-sm`, `btn-lg`, a vote `btn-group`, `progress`, `progress-stacked`, `form-select`, `textarea`, `is-invalid`, a badge, `.text-body` and `nav-pills`. It also runs four toast-burst patterns and checks the toast position and forward tab order at 360 and 1400 px. Evidence is in the same scratch folder: `report-r2.json`, `probe-r2.json`, `pos-r2.json` and `out-r2\*.png`. I opened and looked at all the PNGs cited below.

**Theme layer sync:** the `design.md` §5 code block (lines 184–269) and the `style.css` theme layer (lines 3–88) are **byte-identical** (`cmp` is clean).

| ID | Status | Evidence |
| --- | --- | --- |
| UI-1-1 | **Closed** | Focused `input`, `select`, `textarea` and `is-invalid` input all compute to `rgb(255,255,255)`, with a single 3 px marker-blue outline and `box-shadow: none` (`probe-r2.json` → `focusSurfaces`; `report-r2.json` → `focus[0]`; `out-r2\focus-1.png`). |
| UI-1-2 | **Closed** | No exception or console error after 4 synchronous toasts, 10 synchronous toasts (10 in the DOM mid-fade, settling to the newest 3), 8 toasts 70 ms apart (settling to 3), or the close button followed by autohide (`probe-r2.json` → `burst4`, `burst10`, `burstStaggered`, `autohideClose`, each `*_problems: []`). The full pass is also clean (`report-r2.json` → `problems: []`). |
| UI-1-3 | **Closed** | Across `btn-primary`, `btn-secondary`, `btn-danger` and the four outline variants, no base, hover, active or disabled state uses a Bootstrap palette colour. The "A Bit Confused" button is `#7A4A00`/`#B26A00` when disabled and `#7A4A00` on hover. No state resolves to `#FFC107` (`probe-r2.json` → `buttons`; `out-r2\r2-buttons.png`). The one exception is a bare `.btn-link`, which is still `#0D6EFD` (see UI-1-7). The `btn-link text-danger` pattern used in §7.7 is marker red in every state. |
| UI-1-4 | **Closed** | `.progress` and `.progress-stacked` compute `background-color: rgb(228,232,238)` (`--pc-track`) and `border-radius: 2px`. The dead `:root` line has been removed (`probe-r2.json` → `bars`; `out-r2\r2-buttons.png`). |
| UI-1-5 | **Closed** | Heights: `.btn` 44, `btn-sm` 44, `btn-lg` 48, vote `btn-group` 48, `.form-control` 44, `.form-select` 44, the smoke page's button and input 44, `textarea` (3 rows) 86 (`probe-r2.json` → `sizes`, `buttons.*.h`; `report-r2.json` → `focus`). §5 records the rule. |
| UI-1-6 | **Closed (doc)** | §6.4 now specifies `--pc-ink-muted` with white text, which is 6.91 : 1 (design.md line 409). The class that implements it is still to be chosen in Phase 3. A plain `text-bg-secondary` badge still renders white on graphite (`probe-r2.json` → `misc.badge`), so Phase 3 must not use it. Badges are listed in `deferred.md`. |
| UI-1-7 | **Partly closed, partly deferred, partly open (Low)** | Closed: `btn-danger` `#C2312B`, `btn-secondary` `#4F5B6B`, and invalid colour and border `#C2312B` (on tray 5.06 : 1, previously 4.11). Deferred in `deferred.md`: nav pills (still `#0D6EFD`), badges (12 px, graphite) and the `info` toast (still `#0DCAF0`). **Still open and not deferred:** `btn-lg` radius 8 px (this includes the outer corners of the vote group) and `btn-sm` radius 4 px, against 6 px in §4.4; `.invalid-feedback` at 14 px, which is off the §4.2 scale; `.text-body` `#212529`; bare `.btn-link` `#0D6EFD` (hover `#0A58CA`, disabled `#6C757D`) (`probe-r2.json` → `sizes.btnLg`, `sizes.btnSm`, `misc.feedback`, `misc.textBody`, `buttonDefaultsFlagged`). Fix these, or add them to `deferred.md`. |
| UI-1-8 | **Closed** | `#pc-toasts` now comes after `footer` (DOM order `header > main#main > footer > div#pc-toasts > script`). After a toast is triggered from "Show an error toast", the **next forward Tab** lands on the toast's Close button (44 × 44, 3 px outline) at both 360 and 1400 px (`pos-r2.json` → `w360`, `w1400` → `tabForward[0]`). The container is still outside any landmark. That is an informational axe "region" note only, and the polite live region works the same either way. |
| UI-1-9 | **Closed** | The toasts sit bottom-right on every width: at 360 px, left 16 / right 16 / bottom 16 px, 328 wide; at 1400 px, right 31 / bottom 16 px, 350 wide. None overlaps the header (`pos-r2.json` → `toast`, `overlapsHeader=false`; `report-r2.json` → `responsive`; `out-r2\r2-toast-360.png`). §7.10 documents this. Note: on a phone the stack briefly covers the anonymity footer line. That is acceptable for 4–6 s, and the focused trigger stays visible. |
| UI-1-10 | **Deferred** | Listed in `deferred.md` (Phase 3, P3-5). Unchanged: the Mono font still loads with `initiator=css` (`report-r2.json` → `resourceFonts`). |
| UI-1-11 | **Deferred** | Listed in `deferred.md` (Phase 2, P2-4). Unchanged: the landmarks are `header`, `main#main` and `footer`, with no skip link. |
| UI-1-12 | **Closed (doc)** | §11 now reads "focus ring (7.4 on white `--pc-board`, 6.7 on the grey `--pc-tray`)" (design.md line 538). |

### New in round 2

| ID | Severity | Finding | Evidence | Suggested fix | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-1-13 | Low (doc) | The §5 prose says "Phase 1 added **three** groups to the approved original", but it now lists five bullets (focus, surfaces, component values, bars, targets). The theme-layer header comment also changed wording, which is fine because the block is synced. | design.md line 274 | Change it to "five groups", or drop the count. | Designer |

### Regression pass (§14, round 2)

Nothing regressed. Every round 1 "Pass" still passes:
- Fonts: both loaded with `swap`, and the preload still has `crossorigin`.
- `tabular-nums` still gives equal digit widths (50.56 px each).
- Mono is still used only for the PIN.
- Text sizes are still 12.8 to 39.06 px, with nothing smaller.
- One `h1`, `lang="en"`, and one polite live region.
- The footer microcopy is exact.
- No horizontal scroll at 360, 576, 768, 992 or 1400 px, at 200 % zoom or at 400 % zoom.
- With reduced motion on, nothing animates (`animated: []`).
- No gradients, in-page shadows, uppercase text or tracking.
- One `btn-primary` on the page.
- Radii on the Phase 1 surface are 6 px for controls and 8 px for toasts.
- The console is clean.

The §14 rows that changed since round 1:

| Item | Round 2 |
| --- | --- |
| Contrast of new colour use | Pass for everything now themed. The forward risk is limited to the deferred badge and the still-default `.btn-link` (UI-1-7) |
| Radii and borders follow §4.4 | Pass for the Phase 1 surface and the bars (2 px). Still open: `btn-lg` 8 px and `btn-sm` 4 px (UI-1-7) |
| Keyboard pass and focus not obscured | Pass. The toast Close button is next in tab order, and toasts no longer cover the header |
| Template check (§13) | Pass. Banned `#ffc107` can no longer be reached through the vote buttons |

**Round 2 counts:** Critical 0, High 0, Medium 0 open. Low open: UI-1-7 (remainder) and UI-1-13. Low deferred: UI-1-7 (part), UI-1-10 and UI-1-11. From the UI side, Gate 1 is clear.
