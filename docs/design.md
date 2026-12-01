# Design: UI/UX Direction and Design System

Status: **Accepted** by the owner on 2026-12-01 (including the breakdown strip, FR-5.3 AC5) · Date: 2026-12-01 · Related: [product.md](product.md), [requirements.md](requirements.md), [architecture.md §2–3](architecture.md#2-technology-mapping-grading-reference), [ADR-0009](decisions/0009-atkinson-hyperlegible-typeface.md)

This document defines how PulseClass looks, reads and behaves. When a screen is built, it must follow this document. When this document and [requirements.md](requirements.md) disagree on *behaviour*, requirements wins. On *appearance*, this document wins.

---

## 0. Skills used for this document

| Skill | Status | How it was used |
| --- | --- | --- |
| `frontend-design` | **Read and applied.** It is installed as a plugin (`~/.claude/plugins/.../frontend-design/skills/frontend-design/SKILL.md`). | It shaped the process. The design is grounded in the subject: a lecture hall, a whiteboard and a projector. The plan has two passes: a token plan, then a review against generic defaults (§3). Boldness is spent in one place, the projected Confusion Map. The list of "generated design" tells is avoided (§13). The microcopy rules come from it: active voice, an action keeps its name through the flow, and errors give direction (§10). |
| `ui-ux-pro-max` | **Unavailable.** It is not installed anywhere on this machine. | Not used. Style, palette and type research was done directly against the product's own constraints: projector legibility, phone use in a lecture hall, and a mandatory Bootstrap 5 stack. |
| `web-design-guidelines` | **Unavailable.** It is not installed anywhere on this machine. | Not used. In its place, §11 and the review checklist in §14 apply WCAG 2.2 AA and standard responsive and usability practice. That review was written by me; it is not the skill's rule set. |

**No code was written.** The project is in its docs phase (see `CLAUDE.md`). The design review in §14 is a checklist to run after each implementation slice, not a claim that a review has already happened.

---

## 1. Brief

| | |
| --- | --- |
| **Subject** | Live comprehension feedback inside a university lecture or computer-lab session |
| **Primary job (student)** | In under 5 seconds and without being identified, tell the instructor "I'm lost on *this* topic" |
| **Primary job (instructor)** | In one glance from the lectern, see which topic needs re-explaining, and which questions the room wants answered |
| **Audiences** | Students aged about 18–24, on their own phones (Android-heavy, some low-end), mid-lecture, often one-handed, under social pressure to be quick and invisible. Instructors on a laptop wired to a **projector**, reading the screen from 2–15 m away, often in a lit room where the projection is washed out. |
| **Constraints** | Bootstrap 5.3 with no Sass build (theming only through CSS custom properties). Works offline, so fonts are vendored. PHP renders the pages and vanilla JS updates them. |

### Contexts of use, and what each demands

| Context | Demands |
| --- | --- |
| Phone in a lecture hall | Big targets, little reading, no scrolling hunt for the vote buttons. The voting screen must not look like an exam: the tone is calm and reassuring. Nothing on the screen should identify the student to a classmate looking over their shoulder. |
| Projector, read from the back row | Very high contrast, very large numerals, colour that survives washed-out projection, a meaning that never depends on colour alone, and **a stable layout** (rows don't jump every 3 s) |
| Instructor laptop (dashboard, create, summary) | Ordinary productivity UI: dense, quiet and predictable |
| Printed summary | Black on white, readable as a document |

---

## 2. Direction: "Whiteboard and marker"

Lectures happen in front of a whiteboard. PulseClass borrows that world's materials:

- **Board white:** the surface.
- **Marker ink:** a deep blue-black for text, and marker green, marker red and highlighter amber for signals.
- **Tray grey:** the page around the board.
- **The marker stroke:** thick, flat, confident bars.

This is not decoration. A white surface projects better in a lit room than a dark one. Marker colours map directly onto the three signals the product already has (Got It, A Bit Confused, Lost). And the whiteboard is the one object every student and instructor in the room shares.

**The memorable element (where the boldness is spent):** the projected **Confusion Map**. Each topic is a full-width row with:
- the topic name;
- a thick marker-stroke bar;
- a very large score numeral in a fixed right-hand column, so the numbers line up and can be read top to bottom from the back of the room;
- a thin "breakdown strip" under the bar, which shows *how* the room is split.

Everything else, including the dashboard, forms and summary, stays quiet and disciplined.

### Principles
1. **Legible from the back row.** Every live-page decision is tested at projector distance, using the 3 m rule in §11.
2. **Colour plus number plus word.** No signal relies on colour alone: every band shows a numeral and a label.
3. **Stable, not lively.** Rows keep their order (topic entry order, FR-1.4 AC4). Updates change values in place; nothing re-sorts or jumps.
4. **Quiet for the student.** On the phone, voting is the only prominent thing. The student never sees counts that could pressure them (for example "28 people got it").
5. **Real states, not happy paths.** Every screen designs its empty, loading, error and ended states (§8).

---

## 3. Two-pass plan: generic first pass, then revisions

Following `frontend-design`: I sketched the default I would produce for "a real-time classroom feedback dashboard", then revised every part that was a default rather than a choice.

| Axis | First pass (the generic default) | Revision | Why |
| --- | --- | --- | --- |
| Typeface | Inter / system sans | **Atkinson Hyperlegible Next**, plus **Atkinson Hyperlegible Mono** for the PIN only | It was designed by the Braille Institute for low-vision legibility, and it separates `I/l/1` and `O/0`. That is exactly the job of a PIN and a score read from 15 m. The font is chosen for its function, not its fashion. |
| Topic layout | A grid of rounded topic cards with shadows | **Full-width rows** with a fixed numeral column | A grid makes the eye zig-zag. Rows let the instructor scan the scores in one vertical pass, and long topic names fit. |
| Colour | Bootstrap blue primary on white; generic traffic-light green, yellow and red | **Marker ink palette** (§4.1). Amber is darkened so it survives projection and white text. | Bootstrap's `#ffc107` yellow disappears on a projector and fails contrast. Marker colours are tied to the subject. |
| Elevation | Soft `rgba(0,0,0,.1)` shadow under every card | **1 px rules, no shadows.** Shadows only on overlays (modal, toast), where they mean "above". | Shadows on a projector turn to mud, and on every card they carry no information. |
| Radius | One radius on everything | **Radius by role:** 0 on Confusion Map rows (they are strokes), 6 px on controls, 8 px on overlays | Radius signals what something is. |
| Index page | A centred hero with headline, subtext and button | **The PIN field *is* the hero:** one large monospace input drawn as six cells, left-aligned on a narrow column | The page has one job. The most characteristic thing in this world is the code on the board. |
| Live updates | A toast for every change; a pulsing "LIVE" pill | A quiet **"Updated 10:42:05"** line, which turns red as **"Reconnecting…"** on failure (plus the required single toast) | It shows freshness without noise. |
| Icons | An icon on every button and heading | **No icon set.** Text labels. The only glyph is `▲` on the upvote button, and it has an `aria-label`. | It cuts a dependency, and the words are clearer. |
| Motion | Fade-up section entrances, hover lifts on cards | **Two motions only:** bars glide to their new width (CSS-2), and "Needs attention" rows breathe slowly (CSS-3) | Motion is used only where data changed or attention is needed. |

Rejected after review: a dark "control room" theme (it washes out on projectors, and near-black with one accent is a known tell), and graph-paper or cream "notebook" styling (cream with a serif is a known tell, and it would fight the projector).

---

## 4. Design tokens

### 4.1 Colour

| Token | Hex | Role | Contrast on `#FFFFFF` |
| --- | --- | --- | --- |
| `--pc-ink` | `#1B2433` | Body text, headings, numerals; the marker blue-black | 15.6 : 1 |
| `--pc-ink-muted` | `#4F5B6B` | Secondary text, timestamps, helper text | 6.9 : 1 |
| `--pc-board` | `#FFFFFF` | Surfaces: the board, rows, forms | n/a |
| `--pc-tray` | `#F2F4F7` | Page background around surfaces | n/a |
| `--pc-rule` | `#D5DBE3` | 1 px dividers and the outlines of passive surfaces only (1.39 : 1, decorative, **never** used as a control boundary) | 1.4 : 1 |
| `--pc-control` | `#768091` | Borders of inputs, textareas and outline controls, so the control boundary is visible | 4.0 : 1 (3.6 on tray) |
| `--pc-track` | `#E4E8EE` | Empty bar track | n/a |
| `--pc-marker-blue` | `#1E4FB5` | Primary actions, links, focus ring | 7.4 : 1 (white text on it: 7.4 : 1) |
| `--pc-good` | `#1F7A4D` | Marker green: the Good band, Got It | 5.3 : 1 |
| `--pc-watch` | `#B26A00` | Highlighter amber: the Watch band bar fill, A Bit Confused | 4.2 : 1 (**bars, chips and large text only**) |
| `--pc-watch-ink` | `#7A4A00` | Amber for small text and filled-button backgrounds | 7.5 : 1 |
| `--pc-attention` | `#C2312B` | Marker red: the Needs attention band, Lost | 5.6 : 1 |
| `--pc-none` | `#8A94A3` | Graphite: No votes yet (always paired with the label) | 3.1 : 1 (non-text) |

Usage rules:
- Text is `--pc-ink` or `--pc-ink-muted`. Band colours appear as text only in labels of 14 px or larger (red and green) and as `--pc-watch-ink` (amber).
- Bar fills against `--pc-track` meet the 3 : 1 non-text contrast requirement (red 4.5, green 4.3, amber 3.4).
- The page is light theme only, which is deliberate for projectors and lit rooms. Set `color-scheme: light` and do not enable Bootstrap's `data-bs-theme="dark"`.
- The colours are not changed for print. The print stylesheet converts the bands to black text plus the band word (§7.8).

### 4.2 Typography

| Role | Family | Weight | Notes |
| --- | --- | --- | --- |
| Everything (UI, body, headings) | **Atkinson Hyperlegible Next** | 400 body, 600 emphasis and buttons, 700 numerals and headings | One family keeps the identity tight. |
| PIN display and PIN input | **Atkinson Hyperlegible Mono** | 600 | Monospace is used **only** for the PIN: each character sits in an equal cell, which matches how students copy it. It is never used for small data labels. |
| Fallback stack | `"Atkinson Hyperlegible Next", system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", "Noto Nastaliq Urdu", "Noto Sans Arabic", sans-serif` | n/a | Atkinson has no Arabic script, so Urdu questions (TC-09) fall back to Noto or the system fonts. |

The font files are vendored as `woff2` (Latin subset) in `assets/vendor/fonts/` and loaded with `@font-face { font-display: swap; }` ([ADR-0009](decisions/0009-atkinson-hyperlegible-typeface.md)).

**Scale.** It is a major third (×1.25) on a 16 px root:

| Step | rem | px | Used for |
| --- | --- | --- | --- |
| −1 | 0.8 | 12.8 | Only the fine print in the anonymity footer. **Never smaller.** |
| 0 | 1 | 16 | Body, inputs, question text |
| 1 | 1.25 | 20 | Vote buttons (`btn-lg`), topic names on the student page, card headings |
| 2 | 1.563 | 25 | Page titles (h1 on app pages), topic names on the live page |
| 3 | 1.953 | 31 | Overall score on the summary; score numerals on the live page from `lg` (step 2 below) |
| 4 | 2.441 | 39 | Reserved (live score numerals use step 3 so six rows fit a 1366×768 projector, Phase 4 UI-4-1) |
| PIN | `clamp(2.75rem, 7vw, 6rem)` | 44–96 | PIN on the live page (CSS-6) |
| PIN input | 2rem | 32 | Index page PIN field |

Rules:
- Line height: 1.5 for body, 1.2 for headings and numerals, and 1.0 for the PIN.
- Measure: question text and paragraphs are at most `65ch` wide.
- Numerals: score columns, counts and timestamps use `font-variant-numeric: tabular-nums` in Atkinson Hyperlegible Next. The `tnum` feature was confirmed in P0-6 ([integrations.md §1](integrations.md#1-vendored-libraries)). Next's default digits are proportional, so the property must be set wherever numbers update in place. Mono is not used for numerals.
- Text is sentence case everywhere: no all-caps labels, and no tracked-out eyebrow labels above headings.
- The live page scales up on large screens: `html.pc-live { font-size: clamp(16px, 0.6vw + 10px, 20px); }`. This makes everything on the projector proportionally bigger without a separate layout.

### 4.3 Spacing and layout grid
- The base unit is 4 px. Use **Bootstrap's own spacer scale** (`1`=4, `2`=8, `3`=16, `4`=24, `5`=48 px) and do not invent new spacing. Reusing it keeps the utilities and the CSS in agreement.
- Within a component, spacing is 8–16 px. Between sections it is 24 px on mobile and 48 px from `lg` up.
- Containers:
  - forms (index, login, register, create): `max-width: 34rem`;
  - the student page: `max-width: 40rem`;
  - instructor pages: Bootstrap `container-xxl`.
- **Alignment is left-aligned everywhere.** The only centred things are the numerals inside the PIN cells. Numerals in the score column are right-aligned.

### 4.4 Shape and elevation

| Element | Radius | Border | Shadow |
| --- | --- | --- | --- |
| Confusion Map row | 0 | 1 px `--pc-rule` bottom, plus a 6 px left accent in the band colour (CSS-1) | none |
| Bars (`.progress`) | 2 px | none | none |
| Buttons, inputs | 6 px | 1–2 px; inputs use `--pc-control` | none |
| Student topic block, dashboard table, form panels | 6 px | 1 px `--pc-rule` | none |
| Modal, toast | 8 px | none | Bootstrap default (they sit above the page) |

### 4.5 Motion

| Motion | Spec | Purpose |
| --- | --- | --- |
| Bar update (CSS-2) | `transition: width 600ms cubic-bezier(.2,.7,.2,1), background-color 300ms linear` | Shows *what changed* on each poll |
| Attention breathing (CSS-3) | Row background goes from `rgba(194,49,43,.05)` to `.14` and back, over 2.4 s, `ease-in-out`, infinite. Only the background tint changes; there is no scaling or movement. | Draws the instructor's eye without jitter on a projector |
| Vote press | Instant fill, then the button text gains "✓" (for example "✓ Got It") within 150 ms | Confirms the action right where the finger is |
| Collapse, modal, toast | Bootstrap defaults | n/a |
| `prefers-reduced-motion: reduce` | Bars jump to their new width with no transition. Breathing is replaced by a static `.10` tint. | NFR-8 |

Nothing animates on page load.

---

## 5. Bootstrap theming layer

This project has no Sass build, so Bootstrap is themed **only through its CSS custom properties**. All of it goes in one clearly marked block at the top of `style.css`, called "Theme layer". This layer is the *only* place where Bootstrap's own selectors may be targeted ([architecture.md §5](architecture.md#5-module-boundaries)).

```css
/* ===== Theme layer: Bootstrap 5.3 variables, plus the documented focus, surface and target-size overrides (design.md §5) ===== */
:root {
  color-scheme: light;
  --pc-ink:#1B2433; --pc-ink-muted:#4F5B6B; --pc-board:#FFFFFF; --pc-tray:#F2F4F7;
  --pc-rule:#D5DBE3; --pc-control:#768091; --pc-track:#E4E8EE; --pc-marker-blue:#1E4FB5;
  --pc-good:#1F7A4D; --pc-watch:#B26A00; --pc-watch-ink:#7A4A00;
  --pc-attention:#C2312B; --pc-none:#8A94A3;

  --bs-body-font-family: "Atkinson Hyperlegible Next", system-ui, -apple-system, "Segoe UI",
                         Roboto, "Noto Sans", "Noto Nastaliq Urdu", "Noto Sans Arabic", sans-serif;
  --bs-body-color: var(--pc-ink);       --bs-body-color-rgb: 27,36,51;  --bs-body-bg: var(--pc-tray);
  --bs-emphasis-color: var(--pc-ink);   --bs-emphasis-color-rgb: 27,36,51;
  --bs-secondary-color: var(--pc-ink-muted);
  --bs-border-color: var(--pc-rule);    --bs-border-radius: 6px;
  --bs-link-color: #1E4FB5;             --bs-link-hover-color: #1B2433;      /* .btn-link reads these */
  --bs-link-color-rgb: 30,79,181;       --bs-link-hover-color-rgb: 27,36,51;
  --bs-primary-rgb: 30,79,181;   --bs-success-rgb: 31,122,77;
  --bs-warning-rgb: 178,106,0;   --bs-danger-rgb: 194,49,43;  --bs-secondary-rgb: 138,148,163;
  --bs-form-invalid-color: var(--pc-attention); --bs-form-invalid-border-color: var(--pc-attention);
  /* Alerts: text 7:1 or better on its tint */
  --bs-success-text-emphasis: #14532F; --bs-success-bg-subtle: #E3F1EA; --bs-success-border-subtle: #A9D3BD;
  --bs-danger-text-emphasis:  #8A1F1B; --bs-danger-bg-subtle:  #F9E4E3; --bs-danger-border-subtle:  #E8ABA8;
  --bs-warning-text-emphasis: #5E3900; --bs-warning-bg-subtle: #FBF0DC; --bs-warning-border-subtle: #E9C88A;
}
/* Buttons. Bootstrap 5.3.9 compiles each variant's colours in, so set its component variables.
   Targets (§11): 16px x 1.5 + 2 x 9px + 2px border = 44px. btn-sm keeps body-size text (14px is off
   the §4.2 scale), so it is 44px too and only its side padding is tighter.
   btn-lg keeps Bootstrap's .5rem: 20px x 1.5 + 16px + 2px = 48px. min-height is the fallback. */
.btn { --bs-btn-font-weight: 600; --bs-btn-padding-y: .5625rem; --bs-btn-focus-box-shadow: none; min-height: 44px; }
.btn-sm, .btn-group-sm > .btn { --bs-btn-padding-y: .5625rem; --bs-btn-font-size: 1rem; --bs-btn-border-radius: var(--bs-border-radius); }
.btn-lg, .btn-group-lg > .btn { --bs-btn-padding-y: .5rem; --bs-btn-border-radius: var(--bs-border-radius); min-height: 48px; }
.btn-link { --bs-btn-disabled-color: #4F5B6B; }
.btn-primary { --bs-btn-bg:#1E4FB5; --bs-btn-border-color:#1E4FB5;
               --bs-btn-hover-bg:#183F91; --bs-btn-hover-border-color:#183F91;
               --bs-btn-active-bg:#14347A; --bs-btn-active-border-color:#14347A;
               --bs-btn-disabled-bg:#1E4FB5; --bs-btn-disabled-border-color:#1E4FB5; }
.btn-secondary { --bs-btn-bg:#4F5B6B; --bs-btn-border-color:#4F5B6B;          /* ink-muted: white text 6.9:1 */
               --bs-btn-hover-bg:#475260; --bs-btn-hover-border-color:#475260;
               --bs-btn-active-bg:#3F4956; --bs-btn-active-border-color:#3F4956;
               --bs-btn-disabled-bg:#4F5B6B; --bs-btn-disabled-border-color:#4F5B6B; }
.btn-danger  { --bs-btn-bg:#C2312B; --bs-btn-border-color:#C2312B;
               --bs-btn-hover-bg:#AF2C27; --bs-btn-hover-border-color:#AF2C27;
               --bs-btn-active-bg:#9B2722; --bs-btn-active-border-color:#9B2722;
               --bs-btn-disabled-bg:#C2312B; --bs-btn-disabled-border-color:#C2312B; }
.btn-outline-primary { --bs-btn-color:#1E4FB5; --bs-btn-border-color:#1E4FB5;
               --bs-btn-hover-bg:#1E4FB5; --bs-btn-hover-border-color:#1E4FB5;
               --bs-btn-active-bg:#1E4FB5; --bs-btn-active-border-color:#1E4FB5;
               --bs-btn-disabled-color:#1E4FB5; --bs-btn-disabled-border-color:#1E4FB5; }
.btn-outline-success { --bs-btn-color:#1F7A4D; --bs-btn-border-color:#1F7A4D;
               --bs-btn-hover-color:#fff; --bs-btn-hover-bg:#1F7A4D; --bs-btn-hover-border-color:#1F7A4D;
               --bs-btn-active-color:#fff; --bs-btn-active-bg:#1F7A4D; --bs-btn-active-border-color:#1F7A4D;
               --bs-btn-disabled-color:#1F7A4D; --bs-btn-disabled-border-color:#1F7A4D; }
.btn-outline-warning { --bs-btn-color:#7A4A00; --bs-btn-border-color:#B26A00;
               --bs-btn-hover-color:#fff; --bs-btn-hover-bg:#7A4A00; --bs-btn-hover-border-color:#7A4A00;
               --bs-btn-active-color:#fff; --bs-btn-active-bg:#7A4A00; --bs-btn-active-border-color:#7A4A00;
               --bs-btn-disabled-color:#7A4A00; --bs-btn-disabled-border-color:#B26A00; }
.btn-outline-danger  { --bs-btn-color:#C2312B; --bs-btn-border-color:#C2312B;
               --bs-btn-hover-color:#fff; --bs-btn-hover-bg:#C2312B; --bs-btn-hover-border-color:#C2312B;
               --bs-btn-active-color:#fff; --bs-btn-active-bg:#C2312B; --bs-btn-active-border-color:#C2312B;
               --bs-btn-disabled-color:#C2312B; --bs-btn-disabled-border-color:#C2312B; }
/* Surfaces are white "board" on the grey tray (§4.1). Bootstrap reads --bs-body-bg for these. */
.form-control, .form-select { border-color: var(--pc-control); background-color: var(--pc-board); min-height: 44px; }  /* WCAG 1.4.11: 4.0:1 boundary; §11 target */
.form-check-input { --bs-form-check-bg: var(--pc-board); border-color: var(--pc-control); }
.card       { --bs-card-bg: var(--pc-board); --bs-card-border-color: var(--pc-rule); }
.list-group { --bs-list-group-bg: var(--pc-board); }
.modal      { --bs-modal-bg: var(--pc-board); --bs-modal-border-radius: 8px; }   /* §4.4 */
.toast      { --bs-toast-bg: var(--pc-board); --bs-toast-border-radius: 8px; --bs-toast-font-size: 1rem; }
.table      { --bs-table-bg: var(--pc-board); --bs-table-color: var(--pc-ink); }
.badge      { --bs-badge-font-size: 1rem; --bs-badge-font-weight: 600; }   /* on the §4.2 scale */
/* Form messages and helper text stay at body size: step -1 is for the anonymity line only (§4.2) */
.invalid-feedback, .form-text { font-size: 1rem; }
/* No icons in fields (§13): drop Bootstrap's hard-coded red "!" (#DC3545); the border and message carry it */
.form-control.is-invalid, .was-validated .form-control:invalid { background-image: none; padding-right: .75rem; }
/* Bars: Bootstrap redeclares these on the component itself, so a :root value never applies (§4.4: 2px) */
.progress, .progress-stacked { --bs-progress-bg: var(--pc-track); --bs-progress-border-radius: 2px; }
:focus-visible { outline:3px solid var(--pc-marker-blue); outline-offset:2px; box-shadow:none; }
/* One focus indicator. Bootstrap 5.3.9 draws its own focus glow (box-shadow) and sets outline:0
   with selectors more specific than :focus-visible, so without these rules controls show two
   indicators, or only Bootstrap's 25%-opacity glow. */
/* 1. Glows Bootstrap exposes as variables: switch them off (.btn's is in the .btn rule above) */
.btn-close { --bs-btn-close-focus-shadow: none; }
.navbar    { --bs-navbar-toggler-focus-width: 0; }
/* 2. Glows Bootstrap hard-codes (no variable): remove them, keep the 4.0:1 border and the white surface
      (Bootstrap's :focus rule also resets the background to --bs-body-bg, the tray) */
.form-control:focus, .form-select:focus { border-color: var(--pc-control); background-color: var(--pc-board); box-shadow: none; }
.form-check-input:focus { border-color: var(--pc-control); box-shadow: none; }
.form-control.is-valid:focus, .form-control.is-invalid:focus,
.form-select.is-valid:focus, .form-select.is-invalid:focus,
.form-check-input.is-valid:focus, .form-check-input.is-invalid:focus,
.was-validated .form-control:valid:focus, .was-validated .form-control:invalid:focus,
.was-validated .form-select:valid:focus, .was-validated .form-select:invalid:focus,
.was-validated .form-check-input:valid:focus, .was-validated .form-check-input:invalid:focus,
.nav-link:focus-visible { box-shadow: none; }
/* 3. Put the outline back where Bootstrap sets outline:0 (same specificity, later wins) */
.btn:focus-visible, .btn-check:focus-visible + .btn, .btn-close:focus-visible,
.nav-link:focus-visible, .navbar-toggler:focus-visible,
.form-control:focus-visible, .form-select:focus-visible, .form-check-input:focus-visible {
  outline:3px solid var(--pc-marker-blue); outline-offset:2px;
}
/* ===== End theme layer ===== */
```

Everything after the theme layer uses only `pc-` classes, plus base element typography (`body`, `h1`–`h6`, `b`/`strong`), because Bootstrap has no variables for heading size or weight.

This block is copied from `pulseclass/assets/css/style.css`. Phase 1 added these groups to the approved original, all to make Bootstrap match this document rather than to change it:
- **One focus indicator.** Bootstrap 5.3.9 draws its own 25 % focus glow and sets `outline: 0` with selectors more specific than `:focus-visible`. The added rules switch the glow off (through variables where Bootstrap has them) and put the 3 px marker-blue outline back.
- **White surfaces.** Bootstrap fills inputs, cards, list groups, modals and checkboxes from `--bs-body-bg`, which is the grey tray here. They are reset to `--pc-board` (§4.1).
- **Missing component values:** every button variant used (primary, secondary, danger and the four outlines) gets its hover, active and disabled colours from the tokens, so nothing falls back to Bootstrap's palette (including `#ffc107`). `.btn-secondary` is `--pc-ink-muted`, not graphite, because white on graphite is 3.1 : 1. Buttons are weight 600 (§4.2); the modal and toast have an 8 px radius (§4.4), with toast text at 1rem; invalid-field colour is `--pc-attention`.
- **Bars.** Bootstrap redeclares `--bs-progress-bg` on `.progress` itself, so the track colour and the 2 px radius are set on `.progress, .progress-stacked`, not on `:root`.
- **Targets (§11).** Every button and input is at least 44 px tall (`btn-lg` 48 px), on every screen: Bootstrap's padding variables give the height and `min-height` is the fallback. `btn-sm` is 44 px too.

Notes:
- `.bg-success`, `.bg-warning`, `.bg-danger` and `.bg-secondary` read the `--bs-*-rgb` variables, so the bars pick up the marker colours with no extra CSS.
- **Muted text uses `.text-body-secondary`**, which reads `--bs-secondary-color` (`--pc-ink-muted`, 6.9 : 1). Never use `.text-secondary` for text: it reads `--bs-secondary-rgb`, the graphite `--pc-none` (3.1 : 1), which fails WCAG 1.4.3. `--bs-secondary-rgb` stays graphite because `.bg-secondary` bars need it.
- **Alerts** read `--bs-*-text-emphasis`, `--bs-*-bg-subtle` and `--bs-*-border-subtle`. The success, danger and warning sets are retuned to the token hues (dark text on a light tint of the same hue). The warning set was added in Phase 3 for the localhost alert.
- **Phase 2 additions.** `--bs-body-color-rgb`, `--bs-emphasis-color` and `--bs-link-color` (which `.text-body`, tables and `.btn-link` read) are the ink and marker-blue tokens. `btn-sm` and `btn-lg` use the 6 px radius, and `btn-sm` keeps 1rem text, so it differs from a normal button only in side padding. Badges are 1rem, weight 600. Tables and cards sit on `--pc-board` with `--pc-rule` borders. Form messages and helper text are 1rem, and Bootstrap's red "!" icon in invalid fields is removed (§13: no icons; the border and the message carry the error).

---

## 6. Screens and layouts

Breakpoints are Bootstrap's: `sm` 576, `md` 768, `lg` 992, `xl` 1200, `xxl` 1400.

### 6.1 `index.php`: join with a PIN (student)

```
┌──────────────────────────────────┐   mobile 360 px
│ PulseClass                       │   plain wordmark, no navbar links
│                                  │
│ Join your lecture                │   h1, step 2
│ Type the code on your            │   ink-muted
│ instructor's screen.             │
│                                  │
│ ┌─┬─┬─┬─┬─┬─┐                    │   ONE <input>, mono 2rem, drawn as
│ │K│7│Q│M│3│X│                    │   6 cells (background gradient)
│ └─┴─┴─┴─┴─┘ ┘                    │
│ [ Join            ]              │   btn-primary btn-lg, full width
│                                  │
│ That session has ended.          │   alert-warning (only if ?error=ended);
│                                  │   a wrong PIN shows under the field instead
│                                  │
│ ─────────────────────────────    │
│ Anonymous: no name, no email.    │   footer note
│ Instructor? Log in               │   link
└──────────────────────────────────┘
```

- From `md` up, the same narrow column sits left-aligned in a `container` with generous top space. It is **not** centred as a hero.
- **PIN cells.** The input is `letter-spacing: .5em` plus a `background-image` of 1 px vertical rules every `calc(1ch + .5em)`. This needs the mono font. If the font fails to load, it degrades to a plain wide input. It stays a **single** input: no six-box widget and no auto-advance JS.
- The input uses `autocapitalize="characters"`, `inputmode="text"`, `spellcheck="false"` and `autocomplete="off"`. CSS displays the text in uppercase (CSS-6).

### 6.2 `join.php`: the student lecture page

```
┌──────────────────────────────────┐   mobile 360 px
│ You're anonymous. Code K7QM3X    │   sticky one-line bar, ink-muted
│ Web Technologies Lecture 5       │   h1, step 2, scrolls with the page
├──────────────────────────────────┤
│ [ Topics ] [ Questions 4 ]       │   sticky nav-pills, anchor links
├──────────────────────────────────┤
│ PHP PDO Database Connection      │   topic block (card, 6px, rule border)
│ ┌──────────────────────────────┐ │
│ │ ✓ Got It                     │ │   btn-lg, stacked < 576 (CSS-4)
│ ├──────────────────────────────┤ │   48px min height each
│ │   A Bit Confused             │ │
│ ├──────────────────────────────┤ │
│ │   Lost                       │ │
│ └──────────────────────────────┘ │
│ SQL Injection Prevention         │
│  …                               │
├──────────────────────────────────┤
│ Questions                        │   h2
│ ┌──────────────────────────────┐ │
│ │ Ask the instructor anything… │ │   textarea, 3 rows
│ └──────────────────────────────┘ │
│ 0/200              [ Post ]      │   counter left, button right
│                                  │
│ What is the difference between   │   list-group, text max 65ch
│ PDO prepare and query?           │
│ 10:15            [ ▲ 7 ]         │   upvote btn, 44px target
└──────────────────────────────────┘
```

- From `sm` (576 px) up, the three vote buttons sit side by side as one `btn-group` (CSS-4).
- Topic names use step 1 (20 px) and weight 600.
- **Topic order** is the instructor's order. The page never shows any counts per topic (principle 4).
- Only the one-line "You're anonymous. Code …" bar is sticky, so its height is fixed and `scroll-padding-top` can match it whatever the title length (a 150-character title would make a sticky title bar too tall). The title is the page's `h1`, below the bar.
- The sticky two-tab bar exists because a 6-topic page is long on a phone. Both tabs are plain anchors, so no JS is needed. The question count in the tab updates with each poll.
- **Ended state:** the vote, question and upvote controls are removed, and so are the Topics / Questions tabs (the topics are gone). An `alert-secondary` box appears at the top, reading "This session has ended. Thanks for taking part." The question list stays readable but static: each upvote button becomes a plain count. Focus moves to the note only if it was on something removed.

### 6.3 `instructor/live.php`: the Confusion Map (the memorable screen)

```
lg+ / projector (≥ 992 px)                                    html.pc-live scales type
┌──────────────────────────────────────────────────────────────────────────────────┐
│ PulseClass   Web Technologies Lecture 5          Updated 10:42:05   [End lecture]│
├───────────────────────────────────────────────────────┬──────────────────────────┤
│ (title)                     Voters: 31   Updated 10:42:05  (Phase 4 D4)          │
│                                                       │ Join at                  │
│                                                       │ K 7 Q M 3 X              │ PIN mono, clamp to 6rem
│▌PHP PDO Database Connection                     85    │ 192.168.1.20/pulseclass/ │
│▌█████████████████████████████████████░░░░░░  Good     │ join.php?code=K7QM3X     │
│▌▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬         │ ┌────────┐               │
│▌22 got it, 7 confused, 1 lost (30 votes)              │ │  QR    │               │
├───────────────────────────────────────────────────────┤ └────────┘               │
│▌SQL Injection Prevention                        32    │ [Hide join info]         │
│▌████████████░░░░░░░░░░░░░░░░░░░░░░░░  Needs attention │──────────────────────────│
│▌▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬▬         │ Questions (4)            │
│▌4 got it, 10 confused, 14 lost (28 votes)   (breathes)│ ▲7  What is the diff…    │
├───────────────────────────────────────────────────────┤     [Mark answered][Hide]│
│▌Session Handling                                 –    │ ▲3  Why does <br> …      │
│▌███████████████████████████████████████  No votes yet │     [Mark answered][Hide]│
│                                                       │ ▸ Answered (1)           │
└───────────────────────────────────────────────────────┴──────────────────────────┘
       col-lg-8                                               col-lg-4
```

- **Height budget (Phase 4, UI-4-1).** Six topic rows plus the header must fit a 1366×768 projector with the join info showing. Measured: with topic names up to 40 characters the sixth row ends at 722 px, and with one 64-character name at 744 px. Names over 40 characters use step 1 instead of step 2 from `lg`, and are never truncated. Six names near the 100-character maximum do not fit at 1366×768 (they fit at 1920×1080). The "Waiting for votes" note sits in the title row, so it takes no height. Rows use `.3rem` padding and `.15rem` gaps. The budget also needs a one-line lecture title: about 80 characters fit at 1366 (UI-7-4: 49 characters end the sixth row at 722 px, 79 at 754 px, 145 at 788 px; the earlier 45/73 figures were taken with the "Waiting for votes" note showing). **End lecture** sits in the header navbar, beside the instructor's name and Log out, so it takes no height from the map (Phase 6 UI-6-2). Anything that adds height to the live page must re-check this budget (§14).
- **Row anatomy:**
  - Line 1: the topic name (step 2 from `lg`) on the left, then the band label (§7.8: chip plus word, step 1, 600), then the score numeral (step 3 from `lg`, 700, tabular, right-aligned, at least `3ch`). Below `md` the band label drops under the name.
  - Line 2: the Bootstrap `progress` bar, 20 px tall on `lg` (a thick marker stroke), always the full row width, so equal scores draw equal bars (UI-4-2).
  - Line 3: the **breakdown strip** (6 px `progress-stacked`, understood, confused and lost in green, amber and red; [requirements.md FR-5.3 AC5](requirements.md#module-5-confusion-map-instructor-live-view)), then the counts in words in `--pc-ink-muted`: "22 got it, 7 confused, 1 lost (30 votes)", or "0 votes". From `md` they share the line (strip left, counts right); below `md` the counts go under the strip. Words are used instead of "22 · 7 · 1", which is unreadable from a distance and means nothing without a legend. The counts line always has text, so a row never changes height.
- **Why the breakdown strip exists.** Two topics can both score 50: one with everybody half-confused (0/2/0) and one with a split room (1/0/1, as in the tie-break example). Those call for different teaching responses: re-explain to everyone, or pair students up. The strip makes the difference visible at a glance, and it needs **no API change**, because `breakdown` is already in the response.
- **Score for no votes:** the numeral column shows an en dash `–`, and the bar is full-width graphite labelled "No votes yet".
- **"Hide join info"** collapses the right-column join panel to a single line ("Join with code K7QM3X" plus a **Show join info** button) once most students are in. That gives the map more room on the projector. It is a plain Bootstrap `collapse`; its state is not persisted.
- **The status line** "Updated 10:42:05" sits in the header. On a failed poll it becomes "Reconnecting…" in `--pc-attention` and stays until a poll succeeds. The single toast is still shown (FR-5.1 AC3).
- **Below `lg`** (a laptop screen not on the projector, or a tablet), the columns stack: the join panel collapses to its one-line form at the top, then the map, then the questions.
- **Layout (Phase 5).** `.pc-live-grid` is a CSS grid whose DOM order (join, map, questions) is the stacked order. From `lg` the map is the left column (the same width as `col-lg-8` with a `g-4` gutter, so the six-row budget is unchanged) and spans both rows, while join and questions stack on the right (Phase 5 D7). The questions panel never adds height to the map column.

### 6.4 `instructor/dashboard.php`

```
┌──────────────────────────────────────────────────────────────────┐
│ PulseClass                              Dr. Ayesha Khan  [Log out]│ navbar
├──────────────────────────────────────────────────────────────────┤
│ Your lectures                                   [New lecture]    │ h1 + primary btn
│ ┌─────────────────────────────────┬────────┬────────┬─────────┬───────────────────┐
│ │ Title                           │ Code   │ Status │ Created │                   │
│ ├─────────────────────────────────┼────────┼────────┼─────────┼───────────────────┤
│ │ Web Technologies Lecture 5      │ K7QM3X │ Active │ 30 Nov  │ Open live  End  … │
│ │ Web Technologies Lecture 4      │ R2WD9P │ Ended  │ 23 Nov  │ Summary           │
│ └─────────────────────────────────┴────────┴────────┴─────────┴───────────────────┘
```

- Status uses a badge: "Active" is `--pc-good` with white text, and "Ended" is `--pc-ink-muted` with white text (6.9 : 1; graphite with white text is only 3.1 : 1 and fails). Both have word labels.
- Below `md`, the table becomes `table-responsive`. The Title and Actions columns stay, and Created is hidden with `d-none d-md-table-cell`.
- **Empty state:** a panel reading "You haven't run a lecture yet. Create one, put the code on the projector, and students can join from their phones." plus a **[New lecture]** button.

### 6.5 `instructor/create.php`
- It is a single left-aligned form column (`34rem`). Fields: the Title, then a "Topics" fieldset with a `legend`, then numbered topic inputs. The numbers are justified here, because the order matters (it is the display order).
- Each topic row has an input plus a **Remove** text button. Below the list sits **Add topic** with a helper "3 to 6 topics, in the order you'll teach them." Under it, a second, fixed helper: "Short names (under 40 characters) fit best on a projector." (Phase 4 UI-4-1: six rows fit a 1366×768 projector when at most one name wraps.)
- When there are 3 topics, Remove is disabled and its `title` attribute says why. When there are 6, Add topic is disabled and the helper text updates.
- The submit button reads **Create lecture**. Errors show inline under each field, and a summary alert at the top links to the first invalid field.

### 6.6 `instructor/summary.php` (screen and print)

```
┌────────────────────────────────────────────────────────────┐
│ Web Technologies Lecture 5                    [Print]      │
│ Code K7QM3X. 30 Nov 2026, 10:00–10:52 (52 min). 31 voters. │
│                                                            │
│ Overall comprehension                                      │
│ 58  Needs attention                                        │ step 3 numeral
│                                                            │
│ Re-teach first                                             │
│ 1. Password Hashing           0   Needs attention          │ numbered: it IS a ranking
│ 2. SQL Injection Prevention  32   Needs attention          │
│                                                            │
│ All topics      Got it  Confused  Lost  Votes  Score  Band │ table
│ …                                                          │
│ Session Handling    –       –      –      0      –  No votes yet
│                                                            │
│ Unanswered questions (3)        Answered 5. Hidden 1.      │
│ ▲7 What is the difference between PDO prepare and query?   │
└────────────────────────────────────────────────────────────┘
```

- The section is called "Re-teach first", not "Lowest two topics", because it names the instructor's next action.
- **Print** (CSS-5, A4 portrait):
  - The navbar and buttons are hidden.
  - Every colour is printed as black, and each band word is kept.
  - Tables use `break-inside: avoid` and repeat their header row with `thead { display: table-header-group }`.
  - The page footer carries the lecture title and code.
- **Interim state:** if the lecture is still active, an `alert-warning` at the top reads "Interim results. The lecture is still running." The header line reads "Started 30 Nov 2026, 10:00, still running" instead of a time range (Phase 6 D3; the date is kept, CODE-6-3).
- **Times (Phase 6 D5):** the server's clock, "30 Nov 2026, 10:00–10:52 (52 min)"; when the end is on another day, both dates; "less than a minute" under one minute. Minutes are whole minutes rounded down (CODE-6-7).
- **Layout (Phase 6 review):** "Re-teach first" puts number, name, score and band in columns, so the scores line up (UI-6-4). On a phone the All topics table shows Topic, Score and Band; the four counts appear from `md` and always in print (UI-6-3). The band word on the summary is body size; step 1 is for the live map only (UI-6-5).
- **Questions (Phase 6 D4):** at most the 50 most upvoted open questions; the heading count is the real total, and above 50 a note reads "Showing the 50 most upvoted."
- **Print footer (Phase 6 D6):** a print-only block with the title and code, `position: fixed; bottom: 0`, so it repeats on each page. Its space is reserved by a layout table whose empty `tfoot` repeats at the foot of every page, so it never covers content (UI-6-1). One line, cut with an ellipsis, at 10 pt (UI-6-8).

### 6.7 `login.php`, `register.php`
- These are a narrow left-aligned form column with plain labels above the inputs. The password field has a **Show** toggle button: its label stays "Show", and `aria-pressed` plus the filled (`.active`) style show the state.
- When the server re-shows the form with errors, the first invalid field gets `autofocus`, so the error is reached and announced at once.
- Login has a link "New here? Create an instructor account", and register has the reverse.
- Errors appear inline. Login always uses the generic message.

---

## 7. Components

| # | Component | Built from | Spec |
| --- | --- | --- | --- |
| 7.1 | **Vote control** | `btn-group` of 3 `btn btn-lg btn-outline-{success,warning,danger}` | `aria-pressed` toggles. The selected button is filled and gains a "✓ " prefix (the prefix is visual; the accessible name stays the label). While the request is in flight, the clicked button shows `spinner-border-sm` and the group is `disabled`. On error, the previous state is restored and a toast appears. |
| 7.2 | **Topic row** (live page) | `pc-topic-row` + `progress` + `progress-stacked` | See §6.3. It gets `data-band` = good, watch, attention or none, and the CSS keys off that attribute for the accent colour and the breathing. `aria-valuenow`, `aria-valuemin` and `aria-valuemax` are set on `.progress` and removed when the score is null. Each row has `aria-label` "SQL Injection Prevention, score 32, needs attention". |
| 7.3 | **Breakdown strip** | `progress-stacked` with 3 `.progress` children | Height 6 px, no labels. It is `aria-hidden="true"`, because line 4 carries the same data as text. |
| 7.4 | **PIN display** | `pc-pin` | Atkinson Mono 600, `clamp(2.75rem, 7vw, 6rem)`, `letter-spacing: .15em`, never wrapping. In the live join panel it is `clamp(2.75rem, 5vw, 6rem)`, because the panel is a third of a full-width page (the live page uses `container-fluid`, so the panel and PIN grow with a projector). Selectable text: an instructor may want to paste it. The QR beside it is 192 px, 240 px from `lg` and 320 px from `xxl`, always on a white quiet zone of at least 4 modules (padding), which scanners need. |
| 7.5 | **PIN input** | `form-control pc-pin-input` | See §6.1. |
| 7.6 | **Question item** (student) | `list-group-item` | Text (`textContent`, 65ch), then the time in muted text, then the upvote button `btn btn-outline-primary` (min 44×44) reading "▲ 7" with `aria-label` "Upvote. 7 votes". After an upvote it is disabled, shows "▲ 8", and its `aria-label` becomes "Upvoted. 8 votes". "Disabled" is `aria-disabled="true"` plus `.disabled` (tray fill, muted text), so a focused button keeps focus (UI-4-3). The upvoted state comes from the server on every poll and reload (Phase 5 D1). In the ended state the buttons become plain counts. |
| 7.7 | **Question item** (instructor) | `list-group-item` | The upvote count is shown first, large: it is the ranking key. Then the text. Then **Mark answered** (`btn-sm btn-outline-primary`) and **Hide** (`btn-sm btn-link text-danger`), each at least 44 px tall on touch. While a request is pending, the item gets reduced opacity and its buttons are `aria-disabled` (focus stays, UI-4-3). Each button is described by its question's text (`aria-describedby`). On success the item leaves the open list at once and focus moves to the Questions heading (§9.2); an answered item goes to the top of "Answered (n)", which is hidden while it is empty and lists count and text only. |
| 7.8 | **Band label** | `pc-band` | A 10×10 square chip in the band colour plus the band word in ink. It appears in the live row and the summary; in print the chip is hidden and the band word carries the meaning (UI-6-9). |
| 7.9 | **Status line** | `pc-status` with `role="status"` | "Updated 10:42:05", or "Reconnecting…" in red. Its `aria-live` is polite so it isn't noisy: it announces only connection changes, not every tick (the timestamp is updated in an `aria-hidden` span). |
| 7.10 | **Toasts** | Bootstrap toast in one `aria-live="polite"` container, bottom-right on every width, so toasts never cover the header status line or End lecture. The container sits after the footer, so keyboard users reach it by tabbing forward | Auto-hide after 4 s for success and 6 s for errors. Show at most 3: the oldest is hidden (never disposed mid-animation) and removed once hidden. |
| 7.11 | **End-lecture modal** | Bootstrap modal | Title "End this lecture?" Body: the lecture's title on its own line (semibold, so the instructor sees which lecture ends; on the dashboard `dashboard.js` sets it from the clicked row), then "Students won't be able to vote or ask questions after this. You can still view the summary." Buttons: **Keep running** (secondary, focused by default when the modal opens) and **End lecture** (`btn-danger`). One partial, `includes/end_modal.php`, serves the live page (**End lecture**, `btn-outline-danger`, in the header navbar beside Log out, UI-6-2) and the dashboard (**End**, `btn-sm btn-outline-danger`, on active lectures) (Phase 6 D1). |

---

## 8. State matrix

| Screen | Loading | Empty | Success | Error / edge |
| --- | --- | --- | --- | --- |
| Index | n/a (form) | n/a | Redirects to the join page | `?error=invalid_code`: "No session found with that PIN. Check the code on the screen." under the field, code kept (UI-3-4). `?error=ended`: "That session has ended." in an `alert-warning` above the form, field not invalid (UI-7-1). |
| Join: topics | Server-rendered, so there is no loading state | n/a (3–6 topics always exist) | The pressed button is filled with "✓" | 410: the ended state (§6.2). 403 `NOT_JOINED`: a toast "Your session expired. Reopen the join link." with a **Rejoin** link. 400 or 500: a toast; the selection is restored. |
| Join: questions | "Loading questions…" with `spinner-border-sm` (first poll only) | "No questions yet. Be the first to ask." | Toast "Question posted"; the list refreshes | 429: "Please wait 30 seconds between questions." 400: the inline message under the textarea. Poll (Phase 5 D6): network or 500 keeps polling with one toast per outage, "Couldn't reach the server. Check your Wi-Fi and try again.", then "Reconnected"; 403 `NOT_JOINED` stops polling with "Your session expired. Reopen the join link." and **Rejoin**; 404 stops polling. 410 on a post or upvote, or `lecture_status: ended`: the ended state (§6.2). |
| Live: map | Rows are server-rendered with names (`data-band="pending"`). The numeral shows `…` and the bar shows a neutral track until the first poll, which starts at once (≤ 300 ms); nothing animates on that first render. | Every topic is "No votes yet". A note under the header reads "Waiting for votes. Share the join code." | Values update in place | Network: "Reconnecting…" plus one toast. 401: redirect to login. 410/ended: polling stops, and a banner reads "Lecture ended. **View summary**". |
| Live: questions | Same first-poll spinner | "No questions yet." | Moderated items leave the list. The "Answered (n)" count increases. | 403 `CSRF_INVALID`: "Your page expired. Reload and try again." |
| Dashboard | Server-rendered | Empty panel (§6.4) | n/a | n/a |
| Create | n/a | n/a | Redirects to the live page | Inline field errors plus a summary alert |
| Summary | Server-rendered | Overall "No data". The topics table shows "No votes yet". "No questions were asked." | n/a | 403 for a non-owner |
| Any button that sends a request | Disabled + `spinner-border-sm` | n/a | n/a | n/a |

---

## 9. Interaction rules

1. **Optimistic UI is not used.** Students must not see "voted" unless the server saved the vote, because the UI state is the only feedback they get. The round-trip on a LAN is under 300 ms, and the spinner covers it.
2. **Polling never steals focus or scroll position.** List re-renders keep the focused element. If a focused question item disappears, focus moves to the list heading.
3. **No re-sorting under the pointer.** The live question list re-orders by upvotes, but not while the pointer is over the list or a button inside it has focus. Changes apply on the next poll after that.
4. **Keyboard.** Everything is a native `button`, `a` or `input`. The tab order follows the visual order. The modal traps focus, which Bootstrap provides.
5. **Copy-paste.** The PIN and the join URL on the live page are selectable text, not images.

---

## 10. Content and microcopy

Voice: plain, calm and direct, in sentence case. Errors say what happened and what to do, and they don't apologise. An action keeps the same name through the whole flow.

| Place | Text |
| --- | --- |
| Index heading / helper | "Join your lecture" / "Type the code on your instructor's screen." |
| Index button | "Join" |
| Anonymity footer | "Anonymous. PulseClass never asks for your name, email or student ID." Shown on student pages only: instructor pages set `$showAnonymityNote = false`, because they do ask for a name and email. |
| Student top bar | "You're anonymous. Code K7QM3X" |
| Vote buttons | "Got It", "A Bit Confused", "Lost" (fixed by FR-3.1) |
| Question placeholder | "Ask the instructor anything about today's topics" |
| Question button / toast | "Post" / "Question posted" |
| Upvote (accessible name) | "Upvote. 7 votes" / "Upvoted. 8 votes" |
| Throttle | "Please wait 30 seconds between questions." (fixed by FR-4.2), as a toast; the typed text stays |
| Question errors | Empty: "Enter a question." (inline). 400: "Enter a question of 1 to 200 characters, using visible text." (inline). Other: toast "Your question didn't go through. Try again." |
| Question tabs (student) | "Topics" / "Questions" plus a count badge, in the sticky bar under the code line |
| Question counts | "▲ 7" on screen; "7 upvotes" ("1 upvote") for screen readers (live queue and ended feed) |
| Upvote errors | 404 (the question was answered or hidden): no toast, the list refreshes and the item leaves. 403 `NOT_JOINED`: the expired-session toast with **Rejoin**. Network: "Couldn't reach the server. Check your Wi-Fi and try again." Other: "Your upvote didn't go through. Try again." 410: the ended state. |
| Ended (student) | "This session has ended. Thanks for taking part." |
| Create button | "Create lecture" (and the dashboard button reads "New lecture") |
| Live status | "Updated 10:42:05" / "Reconnecting…" |
| Live empty | "Waiting for votes. Share the join code." (the join panel is on the right on wide screens and on top on narrow ones) |
| Live voters | "Voters: 31" |
| Live errors | Status "Not available" plus toast "This lecture can't be shown. Open it from your lectures." (403/404: polling stops); toast "Connection lost, retrying…" then "Reconnected" (network); toast "Something went wrong on the server. Try again." (500, polling continues); status and note "Lecture ended" / "Lecture ended. View summary" |
| Vote errors (student) | "Your session expired. Reopen the join link." with a **Rejoin** link (403); "Couldn't reach the server. Check your Wi-Fi and try again." (network); "Your vote didn't go through. Try again." (other); 410 shows the ended note only, no toast |
| Moderation buttons / toast | "Mark answered" → toast "Marked answered"; "Hide" → toast "Question hidden". Errors: 403 `CSRF_INVALID` "Your page expired. Reload and try again."; network "Connection lost, retrying…"; other "That didn't go through. Try again."; 404 (the question is gone): no toast, the item leaves |
| End | button "End lecture", modal "End this lecture?", toast none (redirects) |
| Summary sections | "Overall comprehension", "Re-teach first", "All topics", "Unanswered questions (n)" |
| Summary empty parts | Re-teach first with no voted topic: "No topic has votes yet." No open questions: "No questions were asked." when none were asked, else "No unanswered questions." Above 50 open: "Showing the 50 most upvoted." |
| Localhost warning | "Phones can't reach localhost. Open this page using your laptop's network address, for example http://192.168.1.20/pulseclass/." |
| Generic 500 | "Something went wrong on the server. Try again." |
| CSRF | "Your page expired. Reload and try again." (fixed by Module 7) |

**Vocabulary** ([ADR-0004](decisions/0004-lectures-not-sessions.md)): instructors see "lecture", and students see "session". Students never see the word "lecture" except inside a title.

**Demo content.** Seed and test data use realistic Web Technologies topics and questions, as in [database.md §5](database.md#5-seed-data-pulseclasssqlseedsql). No lorem ipsum anywhere.

---

## 11. Accessibility targets (WCAG 2.2 AA)

| Area | Target |
| --- | --- |
| Text contrast | 4.5 : 1 minimum (all text tokens pass; amber text uses `--pc-watch-ink`) |
| Non-text contrast | 3 : 1 for bars against the track (red 4.5, green 4.3, amber 3.4), input borders (`--pc-control`, 4.0), and the focus ring (7.4 on white `--pc-board`, 6.7 on the grey `--pc-tray`). These were verified with the WCAG luminance formula on 2026-12-01. `--pc-none` (2.5 against the track) is safe only because a no-vote bar is always full width and labelled. |
| Not colour alone | Every band has a numeral and a word. Vote state has fill, "✓" and `aria-pressed`. |
| Target size | Vote buttons at least 48 px tall; every other touch control at least 44×44 px (2.5.8 asks for 24 px, and this project exceeds it on purpose) |
| Focus | `:focus-visible` gets a 3 px marker-blue outline with a 2 px offset, never removed. Focus is not obscured by the sticky bars: use `scroll-padding-top` equal to the sticky height. |
| Motion | `prefers-reduced-motion` is respected (§4.5) |
| Structure | One `h1` per page; landmarks `header`, `nav` (instructor pages) and `main`, plus `footer` on student pages; form `label`s and `fieldset` + `legend` for the topics. Every page starts with a "Skip to main content" link (`visually-hidden-focusable`) to `#main`. |
| Live regions | Toasts are polite. The status line announces only connection changes. Scores are **not** announced every poll. |
| Language | `<html lang="en">`. Question text is user content and can be in any script; it renders with the fallback fonts. |
| Projector check ("3 m rule") | On a 1366×768 laptop screen viewed from 3 m, a person with corrected vision must be able to read the topic names, scores and PIN. If a 15 m lecture-hall projection is reachable, test there too. |

---

## 12. Responsive rules

| Width | Student (`join.php`) | Live (`live.php`) | Other instructor pages |
| --- | --- | --- | --- |
| < 576 | Votes stacked full width; sticky title and tab bar | One column; join panel as a one-line strip; bars 16 px | Single column; table scrolls horizontally with key columns kept |
| 576–991 | Votes side by side in one `btn-group` | One column as above | Same |
| ≥ 992 | The column stays at max 40rem, left-aligned in the container | Two columns, 8/4; bars 20 px; root type scales up (`html.pc-live`) | Full table |
| ≥ 1400 / projector | Same as above | Type continues to scale (up to a 20 px root) | Same |

There must be no horizontal page scroll at 360 px (NFR-5). Long topic names wrap; they are never truncated, because truncating would hide what the topic is.

---

## 13. Banned patterns (project-specific)

- Gradient backgrounds, glassmorphism, blobs, or decorative illustrations.
- Shadows on in-page surfaces (rows, cards, tables).
- A grid of topic cards on the live page.
- ALL-CAPS or tracked-out eyebrow labels; middle-dot meta strings (`A · B · C`); a "→" appended to buttons.
- Monospace for anything except the PIN.
- Icon fonts or icon sets. Emoji in the UI (the "✓" and "▲" glyphs are typographic marks with accessible names).
- A dark theme, and Bootstrap's default `#ffc107` yellow.
- `.text-secondary` on text (use `.text-body-secondary`; see §5).
- Fade-in or slide-up entrance animations; hover-lift effects on cards.
- Showing per-topic vote counts to students.
- "Submit" as a button label.

---

## 14. Design review checklist (run after each slice that touches UI)

Run this together with the engineering checklist in [implementation-plan.md](implementation-plan.md#self-review-checklist-run-after-every-slice). Note which items were checked and how (for example screenshot, DevTools or keyboard).

**Visual hierarchy**
- [ ] On each screen, can the primary action or reading be found in 2 seconds? (Student: vote buttons. Live: the score column. Dashboard: New lecture.)
- [ ] There is exactly one `btn-primary` per view.

**Typography**
- [ ] Only the §4.2 scale steps are used; nothing below 12.8 px.
- [ ] Line length is at most 65ch; text is sentence case; there are no all-caps labels.
- [ ] Score numerals line up in a column (tabular figures).

**Spacing and alignment**
- [ ] Only Bootstrap spacer values are used; there are no magic margins.
- [ ] Everything is left-aligned except the numerals; edges line up between sections.

**Responsive**
- [ ] Checked at 360, 576, 768, 992 and 1400 px with no horizontal scroll.
- [ ] Votes are stacked below 576 px.
- [ ] The live page has been viewed at projector distance (§11).

**Accessibility**
- [ ] A keyboard-only pass covers every interactive element, with focus visible and not hidden behind sticky bars.
- [ ] The contrast of any new colour use has been checked.
- [ ] The screen-reader names of the vote buttons, upvotes and topic rows make sense.
- [ ] With reduced motion on, nothing animates.

**Consistency**
- [ ] The wording matches §10, and actions keep their names (Post → Question posted).
- [ ] Radii and borders follow §4.4.

**Interaction quality**
- [ ] Every request shows a pending state.
- [ ] Every error path from §8 has been triggered once.
- [ ] Polling doesn't move focus or scroll position.

**Template check**
- [ ] Check against §13: does anything look like it could belong to any other product? If so, remove it or ground it in the whiteboard-and-marker direction.

---

## 15. Traceability

| Design element | Satisfies |
| --- | --- |
| Band tokens `--pc-good`, `--pc-watch`, `--pc-attention`, `--pc-none` | CSS-1 |
| Bar transition (§4.5) | CSS-2 |
| Attention breathing plus the reduced-motion fallback | CSS-3, NFR-8 |
| Stacked or side-by-side votes, 48 px | CSS-4, NFR-5, FR-3.1 |
| Print summary (§6.6) | CSS-5, FR-6.3 AC6 |
| PIN display and input | CSS-6, FR-1.6, FR-2.1 |
| Numeral, word and chip on every band | FR-5.3 AC2, NFR-8 |
| Breakdown strip | FR-5.3 AC5 [S] (added with this design) |
| State matrix | Module 7 |
| Vendored fonts | NFR-7, [ADR-0009](decisions/0009-atkinson-hyperlegible-typeface.md) |
