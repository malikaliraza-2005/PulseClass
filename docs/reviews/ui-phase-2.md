# UI review: Phase 2 (P2-7, UI part)

Date: 2026-12-01 · Commit: `c92835d` (branch `phase-2/instructor-accounts`) · Reviewer: UI Reviewer (report only, no fixes)

Scope:
- the views of `pulseclass/instructor/login.php`, `register.php` and `dashboard.php`, plus `logout.php` (redirect only);
- `pulseclass/includes/header.php` (instructor navbar, skip link) and `footer.php`, insofar as they show on these pages;
- `pulseclass/assets/js/forms.js`;
- the Phase 2 additions to `pulseclass/assets/css/style.css`: the theme layer lines for alerts, table, badge, link colours, form text and button radii, plus `.pc-skip-link`, `a.pc-wordmark` and `.pc-badge-ended`.

Live pages: `http://localhost/pulseclass/instructor/{login,register,dashboard}.php`.

## 1. Method

- **Skill:** `web-design-guidelines` is **unavailable** (not installed). The standard is [design.md](../design.md), §4 to §14, plus WCAG 2.2 AA.
- **Browser:** headless Chrome over the DevTools protocol, using three scripts adapted from `scripts/cdp_smoke.mjs` (Node 24, ports 9351 to 9353):
  - `ui_review_p2.mjs` (main pass):
    - computed styles, landmarks, font sizes, and scans for mono, uppercase, shadows and gradients;
    - a Tab pass with the outline, size and position of every stop;
    - empty submits and bad input on both forms;
    - the password Show toggle by mouse, Space and Enter;
    - the server paths: wrong login, duplicate email, a whitespace-only name, and a 72-byte+ password;
    - a real registration, login and logout;
    - the dashboard in its empty and populated states, at 360, 576, 768, 992, 1366 and 1400 px;
    - 200 % zoom (640 px at DPR 2) and 400 % reflow (320 px at DPR 4);
    - `prefers-reduced-motion`;
    - console, exception and HTTP-error capture.
  - `ui_probe_p2.mjs`: skip-link activation, the toggle's pressed state when it is neither focused nor hovered, and Back navigation after a successful submit (bfcache marker).
  - `ui_probe_p2_table.mjs`: finds which element overflows the dashboard table container.
- **"Ended" row:** the demo account has only one, active, lecture. To render the "Ended" badge, the script cloned that row **in the browser DOM only**, with no database or source change.
- **Throwaway accounts:** `ui-review-p2@example.test` and `ui-review-p2b@example.test` were registered for the empty state and the Back test, then deleted by exact email. A `LIKE '%@example.test'` delete was not used, because other reviewers' test accounts could exist at the same time.
- **Contrast:** WCAG relative-luminance formula, run in Node (table in §3).
- **Evidence folder** (scratch; may be cleared on reboot): `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\review-ui-p2\` contains `report-p2.json`, `probe-p2.json` and the PNGs in `out\`. Screenshots below are named relative to `out\`. Every PNG cited was opened and looked at.
- **Not done:** a real screen-reader pass, and a physical phone. "Open live", "Summary" and "New lecture" lead to pages from later phases (they 404 by decision D1), so they were not followed.

## 2. What passed

| Check | Result | Evidence |
| --- | --- | --- |
| Theme layer matches §5 | **Pass.** `style.css` lines 3–98 and design.md lines 184–279 are **byte-identical** (`cmp` clean). | `cmp` of the two extracts |
| UI-1-7 remainder (deferred to Phase 2) | **Closed.** `btn-sm` and `btn-lg` corners are 6 px. `.invalid-feedback` and `.form-text` are 16 px. `.btn-link` is `#1E4FB5`, with hover ink `#1B2433`. The "Ended" badge is white on `--pc-ink-muted` (6.91 : 1), not graphite. `--bs-body-color-rgb` is themed. | `report-p2.json` → `dash.facts.controls`, `dash.table.badges`, `dash.hover`, `*.fields[].feedbackSize` |
| UI-1-11 (deferred to Phase 2) | **Closed.** "Skip to main content" is the first Tab stop on every page. It becomes visible on focus (176 × 40, white, marker blue, 3 px outline). Enter moves the sequential focus point to `#main`: the next Tab lands on the email field (login) or on **New lecture** (dashboard). The dashboard has `nav[aria-label=Instructor]` inside `header`. | `probe-p2.json` → `skipFocused`, `skipAfterEnter`, `skipNextTab`, `dashSkipNextTab`; `skip-focus-login.png`, `skip-focus-dashboard.png` |
| Structure | **Pass.** `lang="en"` and one `h1` per page: "Log in", "Create an instructor account", "Your lectures". Landmarks are `header` (+ `nav` when logged in), `main#main` and `footer`. Titles are "Log in \| PulseClass" and so on. Robots: `noindex,follow` on login and register, `noindex,nofollow` on the dashboard (P2-5). | `report-p2.json` → `*.facts` |
| One `btn-primary` per view | **Pass.** Login: Log in. Register: Create account. Dashboard: New lecture, in both the empty and populated states. | `*.facts.btnPrimary = 1` |
| Form layout §6.7 / §4.3 | **Pass.** A left-aligned 34rem column (544 px at 1366, 336 px at 360), labels above inputs, and a **Show** button attached to each password field. Login links to "Create an instructor account" and register links back to "Log in". | `login-1366.png`, `register-1366.png`, `login-360.png`, `register-360.png` |
| Targets §11 | **Pass for every button and input:** inputs 44 px; Show 65 × 44; Log in, Create account, New lecture and Log out 44 px; Open live and Summary (`btn-sm`) 79 × 44. See UI-2-12 for the wordmark. | `*.facts.controls` |
| Focus indicator | **Pass.** Every stop on all three pages has one 3 px marker-blue outline with a 2 px offset and `box-shadow: none`. Focused inputs stay white. | `report-p2.json` → `login.tab`, `register.tab`, `dash.tab`; `login-tab*.png`, `dash-tab*.png` |
| Tab order | **Pass.** It follows the visual order. Login: skip, email, password, Show, Log in, register link. Register: skip, name, email, password, Show, confirm, Show, Create account, Log in link. Dashboard: skip, wordmark, Log out, New lecture, then Open live and Summary per row. The instructor name is not a stop. | same |
| Client validation (`forms.js`) | **Pass on mechanics.** An empty submit marks every invalid field with `is-invalid` and `aria-invalid="true"`, fills its `.invalid-feedback` (`aria-describedby` points at it) and focuses the first invalid field. Fixing a field clears its state and message as you type. Fixing the password re-checks the confirmation. Message wording: see UI-2-7. | `report-p2.json` → `login.emptySubmit`, `register.emptySubmit`, `afterPwFix`, `afterConfirmFix`; `login-empty-submit.png`, `register-empty-submit.png` |
| Server validation (FR-1.1 AC2, AC3) | **Pass.** A duplicate email shows "An account with this email already exists." inline. A whitespace-only name gives "Enter your name.". An 80-byte password gives "That password is too long. Use 72 characters or fewer.". Name and email are kept; passwords are cleared. | `register.duplicate`, `register.serverOnly`; `register-duplicate.png`, `register-server-errors.png` |
| Login failure (FR-1.2 AC2) | **Pass.** One `role="alert"` box reads "Invalid email or password." (`#8A1F1B` on `#F9E4E3`, 7.52 : 1). The email is kept, the password is cleared, and no field is marked invalid, so the message gives nothing away. | `login.wrong`; `login-wrong.png` |
| Registered alert (FR-1.1 AC4) | **Pass.** `login.php?registered=1` shows "Account created. Log in with your email and password." in a `role="status"` box (`#14532F` on `#E3F1EA`, 7.81 : 1). | `register.success`; `login-registered.png` |
| Password toggle mechanics | **Pass.** The button is `hidden` until JS runs. Click, Space and Enter each flip `type` between `password` and `text` and set `aria-pressed`. The accessible name "Show password" contains the visible "Show" (WCAG 2.5.3). Focus stays on the button. Visual state: see UI-2-5. | `login.toggle`; `login-toggle-shown.png` |
| Logout and redirects | **Pass.** **Log out** POSTs and lands on "Log in". The dashboard then redirects to login. `login.php` redirects to the dashboard while logged in (D3). | `report-p2.json` → `logout`, `loginWhenLoggedIn` |
| Dashboard §6.4 | **Pass on content.** Columns are Title, Code, Status, Created and (visually hidden) Actions. "Active" is white on `--pc-good` (5.32 : 1) and "Ended" white on `--pc-ink-muted` (6.91 : 1), both with words. Created is hidden below `md` (`display: none` at 360 and 576, `table-cell` from 768). **Open live** appears only on active rows and **Summary** on every row, each with the title as visually hidden context. The empty-state text matches §6.4 word for word and has its own **New lecture** button. | `dash.table`, `dash.widths`; `dash-1366.png`, `dash-empty-1366.png` |
| Mono only for the PIN | **Pass.** The only monospace text is `span.pc-font-pin` holding the lecture code (the PIN) at 16 px. | `dash.facts.mono` |
| No horizontal page scroll | **Pass** at 360, 576, 768, 992, 1366 and 1400 px, at 200 % zoom and at 400 % reflow (dashboard and register). At 360 the table fits without scrolling, but only by squeezing the title (UI-2-2). | `dash.widths.*.pageOverflow`, `zoom200`, `zoom400`, `zoom400register`; `dash-zoom400.png`, `register-zoom400.png` |
| Reduced motion | **Pass.** With `reduce`, nothing has a transition or animation. Without it, only Bootstrap's button colour transitions run (allowed). | `reducedMotion: []`, `normalMotion` |
| §13 banned patterns | **Pass**, except the Bootstrap invalid icon (UI-2-6). There are no gradients, no in-page shadows (the table cells' `inset 0 0 0 9999px transparent` is Bootstrap's invisible accent layer), no uppercase or tracking, no emoji and no "Submit". | `*.facts.shadows`, `upper`, `bgImgs` |
| Wording §10 | **Pass where §10 defines it:** "New lecture", the empty-state text, the generic login message, the FR-1.1 duplicate message, and sentence case throughout. Instructors see "lecture", never "session". | screenshots |
| Console | **Pass.** No console errors, warnings, exceptions or HTTP ≥ 400 across the whole run, including the server error paths, logout and Back navigation. | `report-p2.json` → `problems: []`; `probe-p2.json` → `problems: []` |

## 3. Contrast

| Pair (where it is used) | Ratio | Needs | Result |
| --- | --- | --- | --- |
| Success alert `#14532F` on `#E3F1EA` | 7.81 | 4.5 | Pass |
| Danger alert `#8A1F1B` on `#F9E4E3` | 7.52 | 4.5 | Pass |
| "Active" badge, white on `#1F7A4D` (14 px / 600) | 5.32 | 4.5 | Pass |
| "Ended" badge, white on `#4F5B6B` (14 px / 600) | 6.91 | 4.5 | Pass |
| Instructor name `--pc-ink-muted` on the white header | 6.91 | 4.5 | Pass |
| Invalid message `#C2312B` on tray | 5.06 | 4.5 | Pass |
| Helper text `--pc-ink-muted` on tray | 6.27 | 4.5 | Pass |
| Skip link, marker blue on white; its outline against the tray | 7.39 / 6.71 | 4.5 / 3 | Pass |
| `btn-link` Summary on white; on hover, ink | 7.39 / 15.59 | 4.5 | Pass |
| Lecture code (mono) and title, ink on white | 15.59 | 4.5 | Pass |
| Bootstrap invalid icon `#DC3545` on white | 4.53 | 3 | Pass, but off-palette (UI-2-6) |
| Card border `rgba(0,0,0,.176)` → `#C7C9CC` on tray | 1.51 | n/a (decorative) | OK, but not `--pc-rule` (UI-2-11) |

## 4. Findings

| ID | Severity | Finding | Evidence | Suggested fix | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-2-1 | Medium | **A stray vertical scrollbar on the dashboard table.** The `<caption class="visually-hidden">` is the cause. Bootstrap's `.visually-hidden` makes elements `position: absolute`, but it exempts captions (`:not(caption)`). So the caption stays in the flow at 1 px, the table is 1 px taller than `.table-responsive`, and `overflow-x: auto` turns on vertical scrolling as well. On Windows, with classic scrollbars, every dashboard with at least one lecture shows a full-height scrollbar with arrows inside the table, takes 15 px of width and scrolls by 1 px. Windows is the target platform. | `dash-1366.png` and `skip-focus-dashboard.png` (scrollbar at the right of the table). `ui_probe_p2_table.mjs`: `scrollHeight 102 / clientHeight 101`, the overflowing element is `CAPTION.visually-hidden` (+1 px). With the caption set to `display: none`, the result is `102 / 102`, no overflow, and the width goes back to 1340. | Drop the caption and label the table with the heading instead: `<h1 id="lectures-heading">` plus `<table aria-labelledby="lectures-heading">`. "Newest first" can go in a visible `pc-` helper line if it is wanted. Do not override `.visually-hidden`. | Frontend (`dashboard.php`) |
| UI-2-2 | Medium | **At 360 px, lecture titles break in the middle of words.** The auto table layout shrinks the Title column to 82 px. `.text-break` (`word-break: break-word`) then allows breaks anywhere, so the seed title reads "Web / Technol / ogies / Lecture 5: PHP / PDO and / MySQL" over 7 lines, and the row is 185 px tall. §12 asks for "table scrolls horizontally with key columns kept", and §6.4 says Title and Actions stay. The table never scrolls; it crushes the title instead, which is the one column the instructor reads. | `dash-360.png`; `report-p2.json` → `dash.widths.360`: `titleColW 82`, `rowH 185`, `tableScroll 334/334`. At 576 the title column is 262 px and wraps normally. | Give the title column a minimum width (for example a `pc-col-title { min-width: 12rem; }` class on its `th`), so `.table-responsive` scrolls sideways below that. Replace `text-break` with `overflow-wrap: break-word` (inside the same `pc-` class), so only over-long single words break. Designer to confirm whether Code may also be hidden below `sm`. | Designer (confirm), Frontend (`dashboard.php`, `style.css`) |
| UI-2-3 | Medium (forward: Phase 3 create form) | **The submit button stays disabled after Back navigation.** After a valid submit, `forms.js` disables the button and never enables it again. Chrome keeps the logged-out register page in the back/forward cache. After a successful registration, Back shows the form with its values and a dead **Create account** button, and only a reload fixes it. The same thing happens if the user stops the navigation or the request fails. `forms.js` is shared, so Phase 3's **Create lecture** form will inherit this, and "Back to fix a topic" is a likely path there. Login was not affected in the test, because Back from the dashboard re-requests `login.php`, which redirects. There is also no spinner on the disabled button (§8: "Disabled + `spinner-border-sm`"). | `probe-p2.json` → `regBack`: `marker: 42` (the same JS context, so it was a bfcache restore) and `disabled: true`; `register-back-disabled.png`. `forms.js` lines 80–84. | In `forms.js`, re-enable on `pageshow` (`window.addEventListener('pageshow', …)`, at least when `event.persisted`). Decide with the Designer whether full-page form submits get the §8 spinner too (`spinner-border-sm` plus the same label), and record that in §8. | Frontend (`forms.js`), Designer (§8) |
| UI-2-4 | Medium | **The anonymity footer contradicts the instructor pages.** Every page ends with "Anonymous. PulseClass never asks for your name, email or student ID.". On `register.php` it sits directly under a form that asks for "Your name" and "Email". On the dashboard it sits under the instructor's own name in the navbar. §6.1 and §10 define the line as the student-facing anonymity note. On instructor pages it is untrue and undermines the promise where students will see it next. | `register-360-invalid.png`, `dash-empty-360.png`, `login-wrong.png`; `*.facts.footer`; `footer.php` line 14 | Show the line only on student pages, for example through a view variable such as `$showAnonymityNote` (default `false`, set by `index.php` and `join.php`), and leave instructor pages with a plain footer rule or no footer text. Designer to state the rule in §6.1 or §10. | Designer (decide), Frontend (`footer.php`) |
| UI-2-5 | Low | **The password Show toggle has no visible pressed state.** Its text stays "Show" and its style is identical whether the password is shown or hidden (transparent, marker-blue text, when neither focused nor hovered). `aria-pressed` gives screen-reader users the state, but a sighted user sees "Show" next to a visible password and has to infer that pressing it again hides it. | `probe-p2.json` → `togglePressedUnfocused` and `toggleUnpressedUnfocused` are both `bg=rgba(0,0,0,0) color=rgb(30,79,181) text=Show`; `toggle-pressed-unfocused.png` | Toggle Bootstrap's `.active` class together with `aria-pressed` (Bootstrap's own toggle-button pattern). The theme layer already gives `.btn-outline-primary.active` a marker-blue fill with white text (7.39 : 1), so no new CSS is needed. Alternatively, Designer changes §6.7 to a Show/Hide label (and then drops `aria-pressed`). | Frontend (`forms.js`), Designer if the label changes |
| UI-2-6 | Low | **Bootstrap's invalid-field icon is drawn in every invalid input.** It is a circled "!" SVG with stroke `#DC3545`, Bootstrap's red, not `--pc-attention`. §3 says "No icon set … the only glyph is `▲`", and §13 bans Bootstrap palette colours. The icon also adds 24 px of right padding, which narrows the password fields. | `report-p2.json` → `*.fields[].bgImage` = `data:image/svg+xml…stroke='%23dc3545'…`, `paddingRight 36px`; visible in `login-empty-submit.png` and `register-360-invalid.png` | In the theme layer: `.form-control.is-invalid, .was-validated .form-control:invalid { background-image: none; padding-right: .75rem; }`. The red border plus the text message carry the state. Sync §5. | Designer (§5), Frontend (`style.css`) |
| UI-2-7 | Low | **Client messages do not always match the state, or the server.** `forms.js` shows one `data-invalid-message` for every kind of invalidity: (a) Login email "abc" gives "Enter your email address." although the field is not empty. (b) An empty Confirm password gives "The passwords don't match." where the server says "Type the password again.". §10 says errors say what happened. | `report-p2.json` → `login.badEmail[0].feedback`, `register.emptySubmit.fields[3].feedback`; `register.php` lines 51–54 | Let `forms.js` pick a message by `validity`: `valueMissing` → `data-missing-message`, otherwise `data-invalid-message`. Then login email: missing "Enter your email address." / invalid "Enter a valid email address, like name@example.com."; confirm: missing "Type the password again." / mismatch "The passwords don't match." | Frontend (`forms.js`, views) |
| UI-2-8 | Low | **The register password field says the same thing twice when it is invalid.** The error "Use at least 8 characters." sits directly above the helper "At least 8 characters.". | `register-360-invalid.png`, `register-empty-submit.png` | Move the helper under the label (above the input), so the error is the only text under the field, or hide the helper while the field is invalid. | Frontend (`register.php`) |
| UI-2-9 | Low | **After a server-side error on register, nothing takes focus or announces the error.** Focus is on `<body>`, and the first Tab goes to the skip link. A screen-reader user who submitted a form that passes the client checks (for example a duplicate email) hears no error. The client path focuses the first invalid field, and the login failure has `role="alert"`, so only this path is silent. | `register.duplicate.active = "BODY"`, `alerts: []`, `duplicateFirstTab` = skip link; `register-duplicate.png` | When PHP re-renders with errors, add `autofocus` to the first field that has `is-invalid` (one attribute, in field order). Its `aria-describedby` then reads the message. | Frontend (`register.php`) |
| UI-2-10 | Low (doc) | **Off-scale text sizes.** Badges are 14 px (`.badge { --bs-badge-font-size: .875em }`, added in this phase), and so are `btn-sm` labels (Open live, Summary). The §4.2 scale is 12.8 / 16 / 20 / 25 / 31 / 39 px, and the §14 checklist says "Only the §4.2 scale steps are used". §5 now prescribes both 14 px values, so the doc contradicts itself. | `dash.facts.fontSizes` includes `14px 600`; `dash.table.badges` `fs=14px`; `dash.table.links` `fs=14px` | Designer: either add a 0.875rem "small UI" step to §4.2, for badges and `btn-sm` only, or move badges to 1em and `btn-sm` to 1rem (which needs the padding recomputed for 44 px). | Designer |
| UI-2-11 | Low | **The card border is Bootstrap's translucent black, not `--pc-rule`.** The dashboard table panel and the empty-state panel are `.card`s with `rgba(0,0,0,.176)` borders: a neutral grey (`#C7C9CC` over the tray) next to the bluish `#D5DBE3` header and footer rules. §4.4 says "dashboard table, form panels: 1 px `--pc-rule`". | `dashEmpty.panel.border = rgba(0, 0, 0, 0.176) 1px`; `dash.table.card`; `dash-empty-1366.png` | In the theme layer, `.card { --bs-card-bg: var(--pc-board); --bs-card-border-color: var(--pc-rule); }`, then sync §5. | Designer (§5), Frontend (`style.css`) |
| UI-2-12 | Low | **The navbar wordmark link is 103 × 24 px**, under §11's 44 px target for touch controls ("every other touch control"). It is a standalone control in the navbar, not an inline link. The inline links inside sentences ("Create an instructor account", 199 × 21; "Log in", 44 × 21) are exempt under WCAG 2.5.8, but §11 does not say so. | `dash.tab[1]` `a.pc-wordmark 103x24`; `login.tab[5]`, `register.tab[8]` | Give `a.pc-wordmark` enough vertical padding to reach 44 px (for example `display: inline-block; padding-block: 10px;`; the nav's `py-2` can drop to keep the header height). Designer to add "inline text links are exempt" to §11. | Frontend (`style.css`), Designer (§11) |
| UI-2-13 | Low | **At 360 px the navbar wraps awkwardly with an ordinary name length.** With "UI Review Throwaway" (19 characters), the name stays top right and **Log out** wraps to a second row on the **left**, under the wordmark. The header grows to 2 rows and the button is far from the name it belongs to. "Demo Instructor" fits on one row. | `dash-empty-360.png` (wrapped) vs `dash-360.png` (fits) | Keep the name and the form together: wrap them in one `d-flex align-items-center gap-3 ms-auto` group, so the pair moves to the second row as a unit, aligned right. Alternatively, hide the name below `sm` (`d-none d-sm-inline`). | Frontend (`header.php`) |
| UI-2-14 | Low (doc) | **design.md does not record the Phase 2 UI decisions.** (a) The skip link is built and `deferred.md` closes UI-1-11, but design.md never mentions it: §11 Structure has no skip-link line, and §7 has no component. (b) The §5 prose still says "Phase 1 added these groups", and its bullets do not cover the Phase 2 additions: alert tints, `.table`, `.badge`, `--bs-link-color`, `--bs-emphasis-color`, the 1rem `.invalid-feedback` and `.form-text`, and the `btn-sm`/`btn-lg` radii. The code block itself is synced. | `grep -i skip docs/design.md` → no match; design.md line 284 | Add to §11 Structure: "a 'Skip to main content' link is the first focusable element and becomes visible on focus". Add a "Phase 2 added" bullet to §5. | Designer |

**Counts:** Critical 0 · High 0 · Medium 4 · Low 10.

## 5. design.md §14 checklist

| Item | Result | How checked |
| --- | --- | --- |
| **Visual hierarchy:** primary action found in 2 s (Dashboard: New lecture) | Pass | `dash-1366.png`, `dash-empty-1366.png`, `dash-360.png`: the only filled blue button, at the top right or in the empty panel |
| Exactly one `btn-primary` per view | Pass | `*.facts.btnPrimary = 1` on all four views |
| **Typography:** only §4.2 steps; nothing below 12.8 px | **Fail (doc)** | Nothing below 12.8 px. 14 px badges and `btn-sm` labels are off-scale (UI-2-10) |
| Line length ≤ 65ch; sentence case; no all-caps | Pass | The empty-state text uses `.pc-measure`; no `text-transform` or tracking found |
| Score numerals line up (tabular) | N/A | No scores in Phase 2 |
| **Spacing:** only Bootstrap spacers | Pass | The views use `mb-3`/`mb-4`/`mt-4`/`py-4`/`py-lg-5`/`p-4`/`gap-2`/`gap-3`. `.pc-skip-link` uses .5rem / 1rem (spacer 2 and 3) |
| Left-aligned except numerals; edges line up | Pass | The form column, headings and links share the 12 px container edge. On the dashboard, **New lecture** and the actions are right-aligned by design (§6.4 mock-up) |
| **Responsive:** 360 / 576 / 768 / 992 / 1400, no horizontal scroll | Pass, with UI-2-2 and UI-2-13 | `dash.widths`, `*.m360`, 200 % and 400 % zoom |
| Votes stacked below 576 px / live page at projector distance | N/A | Phases 4–5 |
| **Accessibility:** keyboard pass, focus visible, not hidden | Pass, with notes | Every stop has a single 3 px outline. The skip link works. There are no sticky bars. Notes: UI-2-5 (toggle state), UI-2-9 (server-error focus), UI-2-12 (wordmark target) |
| Contrast of new colour use checked | Pass | §3: alerts 7.5–7.8, badges 5.3 / 6.9, name 6.9 |
| Screen-reader names | Pass (by inspection) | "Show password" / "Show password confirmation" with `aria-pressed`; "Open live: <title>" and "Summary: <title>"; a hidden "Actions" column header. No screen reader was run |
| Reduced motion: nothing animates | Pass | `reducedMotion: []` |
| **Consistency:** wording matches §10; actions keep their names | Pass, with UI-2-4 and UI-2-7 | "New lecture" and the empty-state text are exact. The footer line is wrong for instructor pages (UI-2-4), and two client messages are off (UI-2-7) |
| Radii and borders follow §4.4 | Pass, with UI-2-11 | Buttons, inputs, badges, alerts and cards have 6 px corners; the card border colour is off-token |
| **Interaction:** every request shows a pending state | Partial | The submit button is disabled after a valid submit, with no spinner, and it stays disabled after Back (UI-2-3) |
| Every §8 error path triggered | Pass for Phase 2 | Empty submits, a bad email, a short password, a mismatch, a duplicate email, a whitespace name, a 72-byte+ password, a wrong login, and a logged-out dashboard redirecting to login |
| Polling doesn't move focus or scroll | N/A | No polling yet |
| **Template check** (§13) | Pass, with UI-2-6 | Only the stock Bootstrap invalid icon looks generic |

## 6. Gate 2 view

There are no Critical or High UI findings, so the UI review does not block Gate 2 by itself.

The four Mediums are cheap and local:
- UI-2-1: one attribute change in `dashboard.php`;
- UI-2-2: one `pc-` class;
- UI-2-3: a `pageshow` listener in `forms.js`;
- UI-2-4: a footer flag, plus a Designer decision.

UI-2-3 should be fixed before Phase 3 reuses `forms.js` for **Create lecture**. If any Medium is deferred instead, it needs the owner's OK and an entry in `deferred.md`. The deferred items from Phase 1 that are still open are unchanged: nav pills and the `info` toast (UI-1-7 part), and the Mono preload (UI-1-10, Phase 3).
