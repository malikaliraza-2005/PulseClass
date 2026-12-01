# UI review: Phase 4 (P4-9, UI part)

Date: 2026-12-01 · Commit: `2d74e3b` (branch `phase-4/core-loop`) · Reviewer: UI Reviewer (report only, no fixes)

Scope:
- `pulseclass/join.php` and `assets/js/student.js`: the vote control (FR-3.1, FR-3.2, CSS-4, §7.1), the restored pressed state (D2), the error and ended paths;
- `pulseclass/instructor/live.php` and `assets/js/live.js`: the Confusion Map rows (§6.3, §7.2, §7.3), the status line and "Voters: N" beside the title (D4, §7.9), the empty, reconnecting and ended states (§8);
- the Phase 4 additions to `assets/css/style.css`: band colours keyed off `data-band`, the breakdown strip, CSS-2 (bar transition), CSS-3 (breathing) and their reduced-motion fallback, the vote layout, `html.pc-live` scaling.

Standard: [design.md](../design.md) §4–§14 and [phase-4-core-loop.md](../phases/phase-4-core-loop.md), decisions D1–D5 (accepted): a 2.5 s poll, votes restored from the server, no questions panel yet, and the status line plus "Voters" beside the title. Absent items (questions, tab bar, End lecture, summary page) are **not** findings.

## 1. Method

- **Skill:** `web-design-guidelines` is **unavailable** (not installed). The standard is design.md plus WCAG 2.2 AA.
- **Browser:** headless Chrome over the DevTools protocol, Node 24, with scripts adapted from the Phase 3 review. All are in `scratchpad\review-ui-p4\` (path below):
  - `lib.mjs`: the Phase 3 helpers, plus `contextPage()` (a page in a fresh browser context, so it has its own PHP session and voter token), `sql()` and `addVotes()` (feedback rows with tagged tokens starting `feedbeef`).
  - `student.mjs` (port 9381): `join.php?code=K7QM3X` at 360 (phone emulation), 575, 576, 768 and 1366; a vote by mouse with 1.2 s of added latency, to catch the pending state; votes by Enter and Space; reload (D2); a changed vote and a repeat press; offline (CDP `Network.emulateNetworkConditions`); cleared cookies (403 `NOT_JOINED`); the lecture ended in the database (410); Tab pass.
  - `live.mjs` (9382): a **temporary lecture** of 4 topics (see Data). Empty state; votes from 3 separate browser contexts, timed until the live row changed; every band through SQL (85 Good, 32 Needs attention, 60 Watch, none); a `transitionrun` listener and a layout-shift observer injected before page scripts; the breathing sampled 12 times over 2.4 s; reduced motion (CDP `Emulation.setEmulatedMedia`); focus across polls; offline for 9 s and back; 360, 768, 1366 × 768 and 1920 × 1080; the lecture ended while the page was open.
  - `touch.mjs` (9383): a real touch tap (CDP touch events) on a vote while offline; the sticky-bar focus probe again, with 800 ms per step for Bootstrap's smooth scrolling.
  - `six.mjs` (9384): a temporary **6-topic** lecture at 1366 × 768 and 1920 × 1080, with the join panel shown and hidden.
  - `contrast.mjs`: the WCAG luminance formula, including the breathing tints blended over white.
- **Data.** Partway through, I found the QA Tester running at the same time (lecture 40, and TC-06 on lecture 1). From then on, every write went to my own lectures: 41 (4 topics) and 42 (6 topics), created through `create.php` as demo and deleted afterwards (`DELETE FROM lectures`; 0 orphan topics, 0 `feedbeef` rows). Two earlier actions touched the shared seed lecture, and the owner should know about them:
  - `student.mjs` set lecture 1 to `ended` for about 2 s for the 410 test, then restored it to `status='active', ended_at=NULL` (checked).
  - The first, aborted `live.mjs` run cleared **all** lecture 1 feedback rows at start-up. That removed my own student votes, and possibly QA rows (QA-4-1 in `qa-phase-4.md` describes the overlap from their side).
  - **State at the end:** lecture 1 is `active`, with `ended_at` NULL and 0 feedback rows; no `feedbeef` rows exist anywhere.
- **Evidence folder** (scratch; may be cleared on reboot): `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\review-ui-p4\`. It contains `report-student.json`, `report-live.json`, `report-touch.json`, `report-six.json` and the PNGs in `out\`. Every PNG cited was opened and looked at.
- **Not done:** a real screen-reader pass, a physical phone, and the §11 "3 m rule" in front of a real screen or projector (§6 gives an estimate).

## 2. What passed

| Check | Result | Evidence |
| --- | --- | --- |
| Vote layout (CSS-4) | **Pass.** Stacked full width at 360 and 575 (`flex-direction: column`, 0.5 rem gap, each button 6 px radius); one joined `btn-group` from 576 (row, inner radii 0, shared borders). Every button is **48 px** tall, 20 px / 600. `role="group"` named by the topic heading (`aria-labelledby`). | `report-student.json` → `layout.*`; `st-360.png`, `st-768.png` |
| Pressed state (§7.1, §4.5) | **Pass.** Pressed = filled, `.active`, `aria-pressed="true"`, and the "✓ " prefix (`display: inline`, `aria-hidden`, so the accessible name stays "Got It"). Only one button per group is pressed. A repeat press on the pressed button sends nothing. | `afterVote`, `change`, `samePressAgain`; `st-voted-360.png` |
| Pending state | **Pass.** During the request, the clicked button shows `spinner-border-sm`, every button in the group is `disabled` (opacity .65), and the group gets `.pc-pending`. | `pending`; `st-pending-360.png` |
| D2: restored from the server | **Pass.** After a reload, all three of this browser's votes are pressed again, with "✓". No 64-hex string is in the HTML. | `reload`, `tokenInHtml: false` |
| Error rollback (FR-3.2 AC3) | **Pass on state.** Offline: the previous selection ("✓ A Bit Confused") stays pressed; the toast "Couldn't reach the server. Check your Wi-Fi and try again." appears; focus returns to the clicked button. Cookies cleared: "Your session expired. Reopen the join link." with the previous state kept. See UI-4-4 and UI-4-8. | `offline`, `notJoined` |
| Ended (410, §6.2) | **Pass.** Every vote group is removed. "This session has ended. Thanks for taking part." (`alert-secondary`, `role="status"`) appears at the top, plus a toast. No horizontal scroll. See UI-4-11. | `ended`; `st-ended-360.png` |
| Sticky bar vs focus (UI-3-3 follow-up) | **Pass.** With real vote buttons and Shift+Tab upwards at 360, no focus ring goes under the 41 px bar (closest: ring top at 59 px). | `report-touch.json` → `obscure` |
| Vote → map latency | **Pass.** A vote from a second browser context changed the live row after **859 ms** (one sample; QA's TC-06 has the timing series). | `report-live.json` → `voteToMap` |
| Row anatomy (§6.3, §7.2, §7.3) | **Pass**, except UI-4-1, UI-4-2 and UI-4-5. Name at step 2 (28.4 px at 1366) with weight 600; score at step 4 (44.4 px), weight 700, `tabular-nums`, right edges equal on every row (873 px at 1366, 1239 px at 1920). Bar 20 px from `lg`, 16 px below; bar colour = band (green, amber, red, graphite); 6 px left accent in the band colour; 6 px breakdown strip, `aria-hidden="true"`, with segment widths matching the counts (22/7/1 → 73.3 / 23.3 / 3.3 %); counts in words: "22 got it, 7 confused, 1 lost (30 votes)", "1 vote" in the singular. | `report-live.json` → `bands.rows`; `live-bands-1366.png` |
| Scores and bands | **Pass.** 85 Good, 32 Needs attention, 60 Watch (the lower bound), 92 Good, 43 Needs attention, 0 Needs attention, as PHP computes them. | `bands`, `update`, `reduced` |
| No votes yet (FR-5.3 AC1/AC4) | **Pass.** Numeral "–", a 100 % graphite bar, "No votes yet", and the `aria-valuenow` attribute **removed** (`aria-valuetext="No votes yet"`). The row reads "Session Handling and Cookies, no votes yet". | `empty.rows`, `bands.rows[3]` |
| Row names (§7.2) | **Pass.** `aria-label` = "SQL Injection Prevention, score 32, needs attention"; the progress bar has `aria-valuenow` 32, `aria-valuemin` 0, `aria-valuemax` 100 and `aria-valuetext` "32, Needs attention". | `bands.rows[*].aria`, `progressAria` |
| Pending first paint (§8) | **Pass.** At `DOMContentLoaded` every row is `data-band="pending"`, numeral "…", an empty track, `aria-valuetext="Loading"`; the status says "Connecting…" and Voters "–". The first poll fills them. | `empty.dcl`, `dclStatus`, `dclVoters` |
| Nothing animates on load (§4.5) | **Pass.** Loading the page with votes already in place fires **no** `transitionrun` event; `pc-map-ready` is added two frames after the first render. | `firstLoadWithData.tr = []` |
| CSS-2 | **Pass.** On an update, the bar runs `width 0.6s` and `background-color 0.3s` (sampled mid-way at 60 % → 92 %, still amber), and the strip segments `width 0.6s`. | `updateMid`, `update.tr` |
| CSS-3 | **Pass.** Attention rows run `pc-breathe` 2400 ms, infinite, `ease-in-out`. Sampled tint: 0.05 → 0.14 → 0.05, background only (no transform). Other bands don't animate. | `breath` |
| Reduced motion | **Pass.** Transitions are `0s`; an update fires no `transitionrun`; the breathing stops and attention rows show a static `rgba(194,49,43,.10)`. | `reduced` |
| Status line (§7.9, FR-5.1 AC3) | **Pass.** "Updated 07:11:33" (tabular, ink-muted). Offline: "Reconnecting…" in `--pc-attention`, weight 600, after the first failed poll; exactly **one** "Connection lost, retrying…" toast over three failed polls; the visually hidden text changes from "Connected" to "Reconnecting…" (the timestamp itself is `aria-hidden`). Back online: "Updated …" in muted, "Connected", and a "Reconnected" success toast. | `offline1`, `offline2`, `online`; `live-offline-1366.png` |
| Voters and empty note (FR-5.4, §8) | **Pass.** "Voters: 3" after three browser contexts voted; "Waiting for votes. Share the join code." is shown with no votes and hidden after the first. | `empty.head`, `afterReal.head` |
| Ended while open (§8) | **Pass**, with UI-4-9. Polling stops (1 → 1 requests over 5.5 s); the banner reads "Lecture ended. View summary" (the link goes to `summary.php`, which is Phase 6); the status reads "Lecture ended". | `ended`, `endedPolls`; `live-ended-1366.png` |
| Focus and scroll across polls (§9.2) | **Pass.** Focus stayed on **Hide join info** across two polls; `scrollY` unchanged. Tab order: skip link, wordmark, Log out, join toggle, each with one 3 px outline. | `focusAcrossPolls`, `tab1366` |
| No horizontal scroll | **Pass** on `join.php` (360, 575, 576, 768, 1366, ended) and `live.php` (360, 768, 1366, 1920, with 4 and 6 topics). | `overflow` fields |
| Console | **Pass.** No console messages or exceptions. The only `Log` and network entries are Chrome's own lines for the deliberate offline, 403 and 410 tests. `report-six.json`: `problems: []`. | `problems` in each report |
| §13 banned patterns | **Pass.** No icons or emoji (only "✓", aria-hidden), no shadows on rows, no gradients, sentence case, no "Submit", no `.text-secondary`. | screenshots; `facts` |

## 3. Contrast

| Pair (where it is used) | Ratio | Needs | Result |
| --- | --- | --- | --- |
| Counts `--pc-ink-muted` on the breathing peak (white + red at .14) | 5.55 | 4.5 | Pass |
| Counts `--pc-ink-muted` on the reduced-motion tint (.10) | 5.91 | 4.5 | Pass |
| Name, score and band word `--pc-ink` on the breathing peak | 12.54 | 4.5 | Pass |
| Red bar on the track | 4.53 | 3 | Pass |
| Amber bar on the track | 3.45 | 3 | Pass |
| Green bar on the track | 4.32 | 3 | Pass |
| Graphite "No votes yet" bar on the white row | 3.07 | 3 (with its word) | Pass |
| "Reconnecting…" `#C2312B` on the tray | 5.06 | 4.5 | Pass |
| "Updated …" `--pc-ink-muted` on the tray | 6.27 | 4.5 | Pass |
| White on pressed Got It / A Bit Confused / Lost | 5.32 / 7.48 / 5.57 | 4.5 | Pass |
| Unpressed text on white: Got It / A Bit Confused (`--pc-watch-ink`) / Lost | 5.32 / 7.48 / 5.57 | 4.5 | Pass |
| A Bit Confused border `--pc-watch` on white | 4.24 | 3 | Pass |
| Ended note: `alert-secondary` `#2B2F32` on `#E2E3E5` (Bootstrap default set) | 10.51 | 4.5 | Pass |
| Empty track on the breathing peak | 1.01 | n/a (the fill against the track carries the value) | Note: at the peak, the end of the track almost disappears on attention rows. It is harmless while the numeral is shown. |

## 4. Findings

| ID | Severity | Finding | Evidence | Suggested fix | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-4-1 | **High** | **A 6-topic map does not fit a projector screen, so the instructor has to scroll to see the last topics.** Rows are 153 px tall at 1366 (166 px at 1920) and the map starts 150 px down. With 6 topics (the maximum, FR-1.4) at **1366 × 768, only 4 rows are visible**; rows 5 and 6 are below the fold. At **1920 × 1080, 5 rows fit** and the sixth is cut off below its numeral. Hiding the join info changes nothing, because the map is a separate column. These are full viewports with no browser chrome, so a windowed browser is worse. In the test lecture, the hidden fifth row was the **lowest score** (15, Needs attention: 1 got it, 1 confused, 8 lost): exactly the topic the map exists to show. This undermines the "one glance from the lectern" job (§1) on the most common laptop and projector resolutions. A 5-topic lecture already loses its last row at 1366 × 768. | `report-six.json` → `1366: fullyVisible 4, lastBottom 1037/768`; `1920: fullyVisible 5`; `-hidden` variants identical; `six-1366.png`, `six-1920.png` | Designer: set a height budget for the map. For example: "6 rows fit 1366 × 768 at `lg`" (about 100 px per row). Options: put the band word on line 1 beside the numeral (this also fixes UI-4-2); merge the counts onto the breakdown line, or show them only from `xxl`; reduce the row padding; or add a `@media (min-width: 992px) and (max-height: 820px)` compact variant. Then add a "6 topics at 1366 × 768 without scrolling" check to §14. | Designer (§6.3), Frontend (`style.css`, `live.php`) |
| UI-4-2 | Medium | **The bar's track length depends on the band word, so equal scores draw unequal bars.** The band word sits on the bar's line as a flex item, so it takes width from the track. At 1366, the track is **760 px** for "Good", **753** for "Watch", **705** for "No votes yet" and **675** for "Needs attention" (11 % shorter than Good). At 360 it is **234 vs 160 px** (32 % shorter). So a 60 on an attention row is drawn shorter than a 60 on a good row, the 100 % "No votes yet" bar is not full width (§6.3 says "full-width graphite"), and the right ends of the tracks don't line up under the aligned numeral column. Bars are the main encoding on the projector, and their lengths should be comparable down the column. | `report-live.json` → `bands.rows[*].bar` (`646/760`, `216/675`, `452/753`, `705/705`); `widths.360.rows`; `live-bands-1366.png`, `live-360.png` | Give the band word a fixed-width slot that fits the longest word ("Needs attention"), for example `.pc-band-word { flex: 0 0 9.5em; }` with right alignment. Or move the word to line 1 next to the numeral, so the bar spans the full row width like the strip (see UI-4-1). | Frontend (`style.css`), Designer if the word moves |
| UI-4-3 | Medium | **Keyboard focus is lost on every vote.** `setPending()` sets `disabled` on the button that has focus. The browser then drops focus to `<body>`, and on success nothing puts it back (only the error path calls `button.focus()`). After Enter or Space on a vote, `document.activeElement` is `BODY`, the focus ring disappears, and a screen reader loses its place, so the user never hears the new pressed state. Chrome happens to resume Tab from the old position, but other browsers and screen readers may restart from the top. The ended path has the same problem: the focused group is removed and focus goes to `<body>`. (WCAG 2.4.3, 2.4.7; §9.4.) | `report-student.json` → `kbBefore` (button) → `kbPendingActive: "BODY"`, `kbAfterActive: "BODY"`, `kbSpaceAfterActive: "BODY"`; `ended.active: "BODY"` | In `student.js`, remember whether focus was inside the group and call `button.focus()` after success as well. Or, during pending, use `aria-disabled="true"` plus the existing `.pc-pending` guard instead of `disabled`, so focus never leaves. On 410, move focus to `#pc-ended` (`tabindex="-1"`). | Frontend (`student.js`) |
| UI-4-4 | Medium | **After a failed vote on a touch screen, the tapped button stays filled, so the student sees two "selected" buttons.** On touch devices, `:hover` sticks to the last tapped element, and Bootstrap's outline-button hover is a full fill with white text. With a real touch tap while offline, on a topic with no saved vote: "Lost" has `aria-pressed="false"` but `:hover` = true, so it shows a solid red fill, exactly like a saved vote minus the small "✓". With a previous selection (the mouse run), two buttons are filled at once: the real "✓ A Bit Confused" and the failed "Lost". Only the "✓" tells them apart. This is the very path FR-3.2 AC3 and §9.1 protect ("students must not see 'voted' unless the server saved the vote"). On success the problem is hidden, because the tapped button is then also the pressed one. | `report-touch.json` → `afterTap` (`lost pressed=false bg=rgb(194, 49, 43) hover=true`), `hoverMedia: "false / pointer coarse true"`; `touch-offline-tap-360.png`, `st-offline-360.png` | Give the vote buttons outline-style hover colours on devices without hover. For example, in the student section (a `pc-` rule scoped to `.pc-vote-group`): `@media (hover: none) { .pc-vote-group .btn:not(.active) { --bs-btn-hover-bg: transparent; --bs-btn-hover-color: var(--bs-btn-color); } }`. Re-check on a real Android phone. | Frontend (`style.css`) |
| UI-4-5 | Low | **The band label has no colour chip.** §7.8 specifies "a 10 × 10 square chip in the band colour plus the band word in ink" in the live row. The word is in ink, but there is no chip (no element or `::before`). The band is still clear from the bar, the accent and the word, so nothing relies on colour alone. But the summary (Phase 6) is meant to reuse this component, and there the chip is the only colour cue. | `report-live.json` → `word: "… chip=none"` on every row | Add `.pc-band-word::before` (10 × 10, `background: var(--pc-band-color)`, `margin-right: .5em`, inline-block), or a `pc-band` component as §7.8 names it, so Phase 6 can reuse it. Or the Designer drops the chip from §7.8 for the live row. | Frontend, Designer |
| UI-4-6 | Low | **Rows change height when data arrives, so the rows below them jump.** A "No votes yet" row has an empty counts line (124 px tall at 1366, 97 px at 768), and a row with votes is 153 px (122 px). When a topic gets its first vote, every row below it moves down 29 px (25 px at 768). The first poll also grows the pending rows (118 → 125–153 px), measured as layout shifts of 0.022–0.059. This goes against principle 3, "a stable layout". | `report-live.json` → `afterReal.rows[*].h` (153 vs 124), `afterReal.ls` (0.0195 on `pc-topic-list`), `widths.*.ls` (0.022–0.059 on load) | Reserve the counts line: give `.pc-counts` a `min-height` of one line, or render "No votes yet" or "0 votes" there for `none` and "…" while pending. | Frontend (`live.js`, `style.css`) |
| UI-4-7 | Low (estimate) | **The band word, the counts and the status line are too small to read at 3 m on a 1366 × 768 laptop.** They are 1rem, which is 18.2 px at 1366: a cap height of about 3.2 mm, or **3.7 arcminutes** at 3 m, below the 5 arcminutes of a 20/20 letter. §11's rule names only topic names, scores and the PIN, and those pass (§6). But principle 2 ("colour plus number plus word") relies on the band word being readable. On a projected 1920 × 1080 image the word is 20 px and much larger physically, so this mainly affects laptop screens. | `widths.1366.rows[*].word` (18.196 px); §6 | Designer: use step 1 for the band word on the live page (and for "Reconnecting…", so a connection problem is visible from the lectern). It costs little width once UI-4-2 is fixed. | Designer (§6.3, §7.9) |
| UI-4-8 | Low | **The "session expired" toast has no Rejoin link.** §8 (Join: topics, 403 `NOT_JOINED`) specifies the toast "Your session expired. Reopen the join link." **with a Rejoin link**. The toast is text only (`links=0`), and `showToast()` cannot carry a link, so the student must find the original link or QR code again. | `report-student.json` → `notJoined.toasts` | Either give `showToast()` an optional `{ href, label }` action (built with `createElement`, so no `innerHTML`), linking to `join.php?code=` + `data-lecture-code` (already on `<body>`); or have the Designer drop the link from §8. | Frontend (`api.js`, `student.js`) or Designer |
| UI-4-9 | Low | **The live page's ended state is half finished.** When the lecture ends while the page is open: (a) the screen-reader status text stays "Connected" (the visible text changes to "Lecture ended", but it is `aria-hidden`), and the banner, a `role="status"` region that is un-hidden already filled, is not reliably announced; (b) attention rows keep breathing on data that no longer changes; (c) the join panel still shows the PIN and QR code, inviting students to join a lecture that has ended. In Phase 6 the End lecture button redirects to the summary, so this state only arises when the lecture ends elsewhere (another tab). | `report-live.json` → `ended` (`sr: "Connected"`, `status: "Lecture ended"`); `live-ended-1366.png` | In `showEnded()`: set `#pc-status-sr` to "Lecture ended", add a class that stops `pc-breathe` (static tint), and collapse the join panel. | Frontend (`live.js`, `style.css`) |
| UI-4-10 | Low | **On wide screens the live page header does not line up with the content.** UI-3-1 moved the live page to `container-fluid`, but the navbar is still `container-xxl`. At 1920 the wordmark starts at x = 315 and the lecture title at x = 30. At 1366 it is 14 vs 28 px. This breaks §14 "edges line up between sections" on the projector, the screen that matters most. | `live-1920.png`, `live-bands-1366.png` | Let `header.php` take a container class (for example `$headerContainer = 'container-fluid px-3 px-lg-4'` on `live.php`). | Frontend (`header.php`, `live.php`) |
| UI-4-11 | Low (cosmetic) | **The student's ended state leaves empty topic cards.** After a 410, the vote groups are removed but each card keeps its heading margin (`mb-3`) and padding, so three cards with a blank lower half remain under the notice. | `st-ended-360.png` | When ended, add a class that removes the heading's bottom margin, or replace the list with the notice and the topic names as plain text. | Frontend (`student.js`, `style.css`) |
| UI-4-12 | Low | **On a phone, an error toast covers the next vote buttons for 6 s.** At 360 the bottom-right toast container spans the width and sits over the lower part of the screen, which here is the next topic's "Got It" button. A student who taps through topics quickly taps the toast instead. | `st-offline-360.png`, `st-ended-360.png` | Designer: keep bottom placement but below `sm` make the toast shorter-lived or let it pass taps through outside its own box; or place it at the top below the sticky bar on phones only (§7.10 chose bottom-right to keep it off the live header, which does not exist on the student page). | Designer (§7.10) |

**Counts:** Critical 0 · High 1 · Medium 3 · Low 8.

## 5. design.md §14 checklist

| Item | Result | How checked |
| --- | --- | --- |
| **Visual hierarchy:** primary found in 2 s | Pass at 4 topics; **Fail at 6 topics** (UI-4-1) | Student: the three vote buttons dominate each card (`st-360.png`). Live: the numeral column reads top to bottom (`live-bands-1366.png`), but rows 5 and 6 are off screen at 1366 × 768 (`six-1366.png`) |
| Exactly one `btn-primary` per view | Pass (N/A) | 0 on join and live: votes are outline buttons, and End lecture arrives in Phase 6 (D4) |
| **Typography:** §4.2 steps only, nothing below 12.8 px | Pass | Live: 16/20/25/39 px steps × the `pc-live` root (18.2 px at 1366, 20 px at 1920); student: 20 px buttons and topic names |
| Measure, sentence case, no all-caps | Pass | Only the PIN is mono or uppercase |
| Score numerals line up (tabular) | Pass | `tabular-nums`; equal right edges on every row |
| **Spacing:** Bootstrap spacers only | Pass | `gap-3`, `mt-1/2`, `mb-1/2/3`; the vote stack gap is .5 rem (spacer 2) |
| Left-aligned; edges line up | **Fail** (UI-4-2, UI-4-10) | Track ends differ per band; the navbar edge differs from the content |
| **Responsive:** 360/576/768/992/1400, no horizontal scroll | Pass | 360, 575, 576, 768, 1366, 1920 on both pages |
| Votes stacked below 576 | Pass | Column at 575, row at 576 |
| Live page at projector distance (§11) | **Not done** (estimate in §6) | UI-4-1 and UI-4-7 come from measurements |
| **Accessibility:** keyboard pass, focus visible and not hidden | **Fail** (UI-4-3) | Rings are 3 px marker-blue and never under the sticky bar, but focus is dropped after each vote |
| Contrast of new colour use | Pass | §3 |
| Screen-reader names | Pass, with UI-4-9 | Votes: "Got It" + pressed state, group named by topic; rows: "SQL Injection Prevention, score 32, needs attention"; the status announces only connection changes. No screen reader was run |
| Reduced motion: nothing animates | Pass | No transitions or breathing. Bootstrap's pending spinner still turns (slowed) during the request (under 300 ms on the LAN), which I accept |
| **Consistency:** wording §10, actions keep their names | Pass, with UI-4-8 | "Got It" / "A Bit Confused" / "Lost", "This session has ended. Thanks for taking part.", "Updated hh:mm:ss" / "Reconnecting…", "Connection lost, retrying…" / "Reconnected" (FR-5.1 AC3), "Waiting for votes. Share the join code.", "Lecture ended. View summary" |
| Radii and borders §4.4 | Pass | Rows 0 radius with the bottom rule and 6 px accent; bars 2 px; buttons 6 px |
| **Interaction:** every request shows a pending state | Pass | Spinner + disabled group |
| Every §8 error path triggered | Pass for Phase 4 | Student: network, 403 `NOT_JOINED`, 410. Live: network, ended. 401 is covered by QA (TC-01) |
| Polling doesn't move focus or scroll | Pass | §2 |
| **Template check** (§13) | Pass | The flat stroke rows, the aligned numerals and the breakdown strip are specific to this product |

## 6. The 3 m rule (§11): estimate, not a test

No physical check was possible. On a 15.6-inch 1366 × 768 laptop (about 0.25 mm per pixel), viewed from 3 m (where 1 arcminute is about 0.87 mm, and a 20/20 letter is 5 arcminutes):

| Element | Font size | Cap or digit height | Angle | Verdict |
| --- | --- | --- | --- | --- |
| Score numeral | 44.4 px | about 32 px ≈ 8 mm | ≈ 9 arcmin | Readable |
| PIN | 61.5 px | about 43 px ≈ 11 mm | ≈ 12 arcmin | Readable |
| Topic name | 28.4 px | about 20 px ≈ 5 mm | ≈ 5.7 arcmin | At the 20/20 limit (unchanged since Phase 3) |
| Band word, counts, status | 18.2 px | about 13 px ≈ 3.2 mm | ≈ 3.7 arcmin | Not readable (UI-4-7) |

At 1920 × 1080 everything is about 10 % larger in CSS pixels (20 px root); on a projected image about 2.5 m wide, each element is about 5 times larger physically, so the whole map is readable from the back row. **The owner should still do the §11 check in person for Gate 4**, with a 6-topic lecture (UI-4-1).

## 7. Gate 4 view

There is **one High (UI-4-1)**: at the maximum of 6 topics, the map doesn't fit the screen at 1366 × 768 or 1920 × 1080. It needs a Designer decision on the row height (and fixing UI-4-2 in the same change is natural), or the owner's acceptance with a `deferred.md` entry. Until then the UI review blocks Gate 4 on severity.

The three Mediums are small and local:
- UI-4-2: a fixed-width slot for the band word.
- UI-4-3: two lines in `student.js`.
- UI-4-4: one scoped `@media (hover: none)` rule.

The Lows are independent. UI-4-5 (the chip) is best settled before Phase 6 reuses the band label in the summary.

---

## 8. Round 2 re-verification

Date: 2026-12-01 · Commit: `9ceb62f` ("Phase 4 review round 1 fixes") · Method: `r2.mjs`, run in three sections (`live`, `student`, `fit`), on ports 9391 and up. It reuses `lib.mjs`, which now has a 25 s timeout on every CDP call. A first run of all sections at once hung after the pending screenshot (a harness stall; it did not happen again) and was killed. Its lecture 44 was deleted by hand.
- **Data:** every write went to temporary lectures created through `create.php` as demo: 46 (4 topics) and two 6-topic lectures (short and long names). All were deleted afterwards. At the end there are 0 leftover lectures, 0 orphan topics and 0 `feedbeef` rows. **Lecture 1 was not touched** (still `active`, `ended_at` NULL).
- **Evidence:** `report-r2-live.json`, `report-r2-student.json`, `report-r2-fit.json` and `out\r2-*.png` in the same scratch folder. I opened and looked at `r2-six-short-1366.png`, `r2-six-long-1366.png`, `r2-live-bands-1366.png`, `r2-live-360.png`, `r2-live-ended-1366.png`, `r2-st-pending-360.png` and `r2-st-notjoined-360.png`.

| ID | Status | Evidence |
| --- | --- | --- |
| UI-4-1 | **Fixed for short names; still fails with long names. The rest is re-rated Medium** (see the note below the table) | **Short names** (13–31 characters), over 192.168.1.9 with no localhost alert: rows are 105 px at 1366 (113 px at 1920), and the map starts at 122 px (134 px). The **sixth row ends at 749 of 768 px at 1366 × 768 and at 808 of 1080 px at 1920 × 1080**, the same with the join info shown or hidden: 6/6 rows visible. That confirms the coordinator's numbers. **Long names** (95–100 characters, the maximum; one is a URL) at 1366 × 768: each name wraps to **3 lines** in the name column, which is about 580 px once the band and score take their share. Rows grow to 171 px, the 2-line title pushes the map to 188 px, and only **3 of 6** rows are visible (the last ends at 1213 px). Hiding the join info changes nothing. At 1920 × 1080, long names wrap to 2 lines and all 6 rows fit (1056 of 1080 px). (`fit.short-*`, `fit.long-*`; `r2-six-short-1366.png`, `r2-six-long-1366.png`) |
| UI-4-2 | **Fixed** | Every track has the same width: 830 px at 1366, 1192 px at 1920, 704 px at 768, 296 px at 360. "No votes yet" is a full-width graphite bar (830/830). Scores and fills match (85 % → 705 px, 32 % → 266 px). See UI-4-14 for the strip. (`bands.rows[*].track`, `widths.*.fit.tracks`) |
| UI-4-3 | **Fixed** | While pending, the group has `aria-busy="true"`, and each button has `aria-disabled="true"`, `pointer-events: none` and opacity .65, but not `disabled`. Focus **stays on the focused button** through the request and after it ("✓ Lost", with a 3 px ring), and the next Tab goes on to the next topic. Extra presses while pending (Enter, Space and a click) send **1 request** in total. After a 410, focus moves to the ended note (`tabindex="-1"`, with a visible ring). (`st.pendingActive`, `st.afterActive`, `st.requests = 1`, `st.ended.note`) |
| UI-4-4 | **Fixed** | A real touch tap while offline: the button is still `:hover`, but its background stays transparent and `aria-pressed="false"`, so it does not look selected. A successful touch tap fills the pressed button as usual ("✓ Lost"). (`st.touch`, `st.touchOk`) |
| UI-4-5 | **Fixed** | Every row has a 10 × 10 chip in the band colour (`aria-hidden`; hidden while pending), followed by the word in ink at weight 600. (`rows[*].chip`) |
| UI-4-6 | **Fixed** (see UI-4-14) | "No votes yet" rows read "0 votes" and are the same height as rows with votes (105 vs 104 px at 1366, 86 vs 85 px at 768). The heights at `DOMContentLoaded` equal the final heights (pending rows hold `&nbsp;`). The first vote no longer changes a row's height. (`empty.dclH`, `firstLoad.h`, `afterFirstVote.rows`) |
| UI-4-7 | **Partly fixed** (the counts stay at step 0, as the coordinator decided) | The band word is now step 1, weight 600: 22.7 px at 1366, about 4.6 arcminutes at 3 m, close to the 20/20 limit of 5 (§6 method). The counts and status are still 18.2 px (3.7 arcminutes). **Trade-off:** the score dropped to step 3 (35.5 px at 1366; 39 px at 1920). That is about 7.4 arcminutes at 3 m, still readable, but smaller than the topic name's visual weight in places. |
| UI-4-8 | **Fixed** | The toast reads "Your session expired. Reopen the join link. **Rejoin**". The link is marker blue and goes to `join.php?code=…`; following it rejoins (4 vote groups shown). It is built with `createElement`. (`st.notJoined`, `st.rejoin`; `r2-st-notjoined-360.png`) |
| UI-4-9 | **Fixed** | Ended while open: the screen-reader text is "Lecture ended", attention rows stop breathing (no animation, no tint), the join panel is hidden, polling stops (2 → 2 requests over 5 s), and the banner is shown. No horizontal scroll. (`ended`, `endedAnim`, `endedPolls`; `r2-live-ended-1366.png`) |
| UI-4-10 | **Fixed** (see UI-4-15) | The wordmark's left edge equals the title's at every width: 16 px at 360 and 768, 27 px at 1366, 30 px at 1920. (`widths.*.fit.navLeft/h1Left`) |
| UI-4-11 | **Fixed** | After a 410 the topic list is removed. Only the title and the note remain, with no empty cards and no toast. One nit: the visually hidden "Topics" `h2` stays, with nothing under it. |
| UI-4-12 | **Deferred** to Phase 7 | Per the coordinator. |

**On UI-4-1.** The budget has only **19 px of slack** at 1366 × 768. A wrapped name adds a line of about 34 px, so **a single topic name long enough to wrap pushes the sixth row off the screen**, and six wrapped names leave only 3 rows visible. At 1366 the name column holds roughly 40 characters beside "Needs attention", and FR-1.4 allows topic names of up to 100. The core case now works: 6 topics with names of normal length fit with the join info shown. I have re-rated the remaining issue **Medium**. Options, for the Designer:
- step 1 for wrapped or long names at `lg`;
- drop the band word under the name when the name wraps;
- state in §6.3 that the six-row budget assumes names of up to about 40 characters, and warn on `create.php` above that length.

Whichever is chosen, §14 needs a "6 topics, long names, 1366 × 768" check.

### New in round 2

| ID | Severity | Finding | Evidence | Suggested fix | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-4-13 | Low (in Bootstrap since round 1; first noticed now) | **A keyboard-focused vote button looks pressed.** Bootstrap 5.3 paints `.btn:focus-visible` with the hover background, so an **unpressed** outline vote button reached by keyboard is solid-filled with white text. It differs from a saved vote only by the ring and the missing "✓". While a keyboard vote is pending, the button looks filled before the server has saved anything (§9.1). This is the keyboard twin of UI-4-4. | `st.pending` (`lost pressed=false bg=rgb(194, 49, 43)`, with the focus ring); `r2-st-pending-360.png` | Keep the outline look on focus for unpressed buttons, scoped to the student component: `.pc-vote-group .btn:not(.active):focus-visible { background-color: transparent; color: var(--bs-btn-color); }`. The 3 px ring still shows focus. | Frontend (`style.css`) |
| UI-4-14 | Low | **The breakdown strip's length now depends on the counts text.** The strip and the counts share a line from `md`, with the counts sized to their content. The strip is **514 px** ("22 got it, 7 confused, 1 lost (30 votes)"), 503, 530 and **753 px** ("0 votes") long at 1366, so the strips don't line up and their proportions are drawn at different scales. It also shrinks when a topic's counts change: the first vote recorded a layout shift of 0.058 on the list. | `bands.rows[*].strip`; `afterFirstVote.ls`; `r2-live-bands-1366.png` | Give the counts a fixed slot (for example `min-width` for the longest realistic text, about 26ch, right-aligned), so every strip has the same length. Or put the counts on their own line again below `xl` if the budget allows. | Frontend (`style.css`) |
| UI-4-15 | Low (regression from UI-4-10) | **At 360 the live page's header now wraps to two lines.** `container-fluid px-3` has 8 px less room than `container-xxl` had, so "PulseClass · Demo Instructor · Log out" no longer fits on one line. The header grows from about 60 to 112 px, and the map starts lower on a phone. | `r2-live-360.png` vs round 1 `live-360.png` | Use the default 12 px gutter below `lg` for the header (`container-fluid px-lg-4`), or let the name truncate first. | Frontend (`live.php`) |

### Regression pass

- **Motion:**
  - On first load with data, no `transitionrun` fires. On an update, the bar runs `width 0.6s` and `background-color 0.3s` (sampled mid-way at 69.6 % → 92 %), and the strip `width 0.6s`.
  - Attention rows breathe over 2400 ms (tint .05 → .14 → .05).
  - With reduced motion, no transitions run, and attention rows show a static `.10` tint and no animation.
- **Status:**
  - The line reads "Updated hh:mm:ss".
  - Offline: "Reconnecting…" in red, weight 600, with screen-reader text "Reconnecting…" and **one** toast over 3 failed polls.
  - Back online: "Updated", "Connected" and "Reconnected".
  - Vote to map took 501 ms.
- **Focus:**
  - It stays on Hide join info across polls.
  - Live Tab order: skip link, wordmark, Log out, join toggle, each with one 3 px outline.
  - Student Shift+Tab probe: no ring under the sticky bar (closest: ring top 59 px, bar bottom 41 px).
- **Rows:**
  - Names are step 2 at `lg`, step 1 below.
  - The score is step 3 at `lg`, `tabular-nums`, with equal right edges.
  - Bars are 20 px tall at `lg` and 16 px below.
  - Row `aria-label` and `aria-valuenow` / `aria-valuetext` are as in round 1; `aria-valuenow` is removed for "No votes yet".
- **Contrast:** no new colours. The chips use the band tokens, and the band word is ink at 600. The Rejoin link is `#1E4FB5` on white, 7.4 : 1. While pending, the faded buttons are inactive controls (`aria-disabled`), so they are exempt.
- **Layout:**
  - Votes are stacked at 360 and 575 and in a group from 576, all 48 px tall.
  - **No horizontal scroll** on `join.php` (360, 575, 576, ended) or `live.php` (360, 768, 1366, 1920, and with 6 long names at 360, 1366 and 1920; a long unbroken URL name wraps).
- **Console:** no console messages or exceptions. The only `Log` and network entries are Chrome's lines for the deliberate offline, 403 and 410 tests (`report-r2-fit.json`: `problems: []`).

**Round 2 counts:**
- **Fixed:** UI-4-2, -3, -4, -5, -6, -8, -9, -10 and -11.
- **Partly fixed:** UI-4-1 (long names remain; re-rated **Medium**) and UI-4-7 (the counts stay at step 0, as decided).
- **Deferred:** UI-4-12.
- **New:** UI-4-13, UI-4-14 and UI-4-15, all Low.
- **Open: Critical 0, High 0, Medium 1 (UI-4-1 with long names), Low 4 (UI-4-7 remainder, -13, -14, -15).**

The High is closed for the normal case, so the UI review no longer blocks Gate 4 on severity. The long-name case needs a Designer decision, or the owner's acceptance with a `deferred.md` entry, before the owner's §11 check.

---

## 9. Round 3 re-verification

Date: 2026-12-01 · Commit: `cb9f647` ("Phase 4 review round 2 fixes") · Method:
- `r3.mjs` (port 9395): a fit matrix of 11 temporary 6-topic lectures. Each is measured with no votes and with votes, with the join info shown and hidden, at 1366 × 768 and 1920 × 1080: 88 page loads, all over 192.168.1.9, with no localhost alert.
- `r2.mjs` run again for the regression pass (`student` and `live` sections, now writing `report-r3reg-*.json`; the round 2 reports are kept as `round2-report-r2-*.json`).

**Data:** every lecture was created through `create.php` as demo and deleted afterwards. At the end there are 0 leftover lectures, 0 orphan topics and 0 `feedbeef` rows. **Lecture 1 was not touched** (`active`, `ended_at` NULL).

**Evidence:** `report-r3.json`, `report-r3-extra.json`, `report-r3reg-student.json`, `report-r3reg-live.json` and `out\r3-*.png`. I opened and looked at `r3-6-normal-none-1366.png` and `r3-2-long-votes-1366.png`.

### UI-4-1: where the six-row map stops fitting

Bottom of the sixth row, in px, against the viewport height. The vote mix is 85 / 32 / 60 / 63 / 15 / none, unless a row says otherwise.

| Case (6 topics; title 48 characters, one line) | Name lines at 1366 | 1366 × 768 | 1920 × 1080 |
| --- | --- | --- | --- |
| All names 12–31 characters, votes or none | 1 each | **722 ✓** | 778 ✓ |
| One 67-character name | 2 | **744 ✓** | 778 ✓ (1 line) |
| One 95–100-character name (row 1 "Good", or row 6 "No votes yet") | 2 | **744 ✓** | 803 ✓ |
| One 90-character unbroken URL in a "Needs attention" row | 2 | **744 ✓** | 803 ✓ |
| **One** 95–100-character name in a **"Needs attention"** row | **3** | **771 ✗** (3 px over) | 803 ✓ |
| Two 95–100-character names | 2 + 3 | **793 ✗** (5 of 6 visible) | 828 ✓ |
| Three 95–100-character names | 3 + 2 + 2 | **815 ✗** (5 of 6) | 853 ✓ |
| Six 95–100-character names | 2–3 each | **881–908 ✗** (4–5 of 6) | 928 ✓ |
| Short names, but a **150-character title** (2 lines) | 1 each | **788 ✗** (5 of 6) | 851 ✓ |

- **Showing or hiding the join info never changes the result**, and neither does the empty state. "Waiting for votes. Share the join code." now sits in the title row and adds no height at either size (title row: 34 px at 1366 and 38 px at 1920, with or without the note).
- The coordinator's figures are confirmed: 722 px for six short names, and 744 px for one 64-character-class name.

**The limit for Gate 4, at 1366 × 768:**
- Six topics fit if **at most one** name is long enough to wrap, **and** that name wraps to no more than 2 lines, **and** the lecture title stays on one line (about 60 characters at this size).
- A 95–100-character name wraps to 3 lines whenever its row shows "Needs attention", because the wider band word narrows the name column. One such row is enough to push the last row 3 px past the screen. When anything overflows, the page also gets a vertical scrollbar (1351 px), which narrows the column further.
- **At 1920 × 1080 every case fits**, with at least 152 px to spare.

**A side effect of the band-dependent wrapping.** A long name's row changes height when its band changes to or from "Needs attention" (122 ↔ 148 px at 1366), so the rows below it move by 26 px on that poll. This only happens with names over about 80 characters. It is part of the same owner decision rather than a separate finding.

**Status: fixed for typical lectures; the remaining limit (above) goes to the owner at Gate 4. It stays Medium until the owner accepts it or the Designer changes the rule** (options as in round 2: a shorter cap on topic names, a warning on `create.php`, or the band word under the name at `lg` when the name is long).

### The other fixes

| ID | Status | Evidence |
| --- | --- | --- |
| UI-4-13 | **Fixed** | A keyboard-focused, unpressed vote button keeps its outline look: transparent background, with the 3 px ring, including while pending (`lost pressed=false … bg=rgba(0, 0, 0, 0)`, spinner shown, focus kept). Pressed buttons stay filled. (`report-r3reg-student.json` → `st.pending`, `st.after`) |
| UI-4-14 | **Fixed** | Every strip is **430 px** at 1366 ("22 got it, 7 confused, 1 lost (30 votes)" and "0 votes" alike), with the counts right-aligned in a 21em slot. The first vote now gives a layout shift of **0.0003** (round 2: 0.058); first load gives 0.003. (`bands.rows[*].strip`, `afterFirstVote.ls`, `firstLoad.ls`) |
| UI-4-15 | **Fixed** | At 360 the header is one line again (61 px). The wordmark and title share the default 12 px gutter at 360 and 768 (27 px at 1366, 30 px at 1920). (`widths.*.fit.hdr`, `navLeft`, `h1Left`) |
| UI-4-11 (nit) | **Fixed** | After a 410, `main` has no `h2` left (`ended.h2 = []`); focus is on the ended note. |

### Regression pass

- **Student page:**
  - Votes are stacked at 360 and 575 and a group from 576, 48 px tall.
  - Pending keeps focus, and repeated presses send 1 request.
  - A failed touch tap stays outlined.
  - Rejoin is a link to `join.php?code=…` and works.
  - The Shift+Tab probe puts no ring under the sticky bar.
  - No horizontal scroll at 360.
- **Live page:**
  - Nothing animates on first load. On an update, the bar runs `0.6s` / `0.3s` (sampled mid-way at 72.7 % → 92 %).
  - Attention rows breathe over 2400 ms (.05 → .14).
  - With reduced motion, no transitions run and attention rows show a static `.10` tint.
  - Offline gives "Reconnecting…" with one toast; back online gives "Reconnected".
  - When the lecture ends, the screen-reader text says "Lecture ended", breathing stops, the join panel hides and polling stops.
  - Focus is kept across polls. Vote to map took 390 ms.
  - Tracks are equal at every width (304 / 712 / 830 / 1192 px). No horizontal scroll at 360, 768, 1366 or 1920.
- **Contrast:** no new colour pairs.
- **Console:** no console messages or exceptions in any run. The only `Log` and network entries are Chrome's lines for the deliberate offline, 403 and 410 tests; the fit matrix has `problems: []`.

**Round 3 counts:**
- **Fixed:** UI-4-13, -14, -15 and the UI-4-11 nit.
- **Open: Critical 0, High 0, Medium 1, Low 1.**
  - Medium: UI-4-1, only the long-name or long-title limit at 1366 × 768 above, for the owner at Gate 4.
  - Low: the UI-4-7 remainder (the counts stay at step 0, as decided).
- **Deferred:** UI-4-12, to Phase 7.

From the UI side, Gate 4 needs only the owner's decision on the UI-4-1 limit, and the in-person §11 projector check.
