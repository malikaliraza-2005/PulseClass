# UI review: Phase 5 (P5c-3, UI part)

| | |
| --- | --- |
| **Reviewer** | UI Reviewer (report only, no fixes) |
| **Date** | 2026-12-01 |
| **Change reviewed** | `git diff f88321f e2450a2 -- pulseclass` (branch `phase-5/questions`, head `e2450a2`): Phase 5a, 5b and 5c together |
| **Scope** | `join.php` + `assets/js/student.js`: the two-line sticky bar (code line + Topics / Questions tabs), the Questions section (textarea, `n/200` counter, Post, feed items with time and the ▲ upvote button, loading / empty / ended states). `instructor/live.php` + `assets/js/live.js`: the `.pc-live-grid` layout, the questions panel under the join panel (count first, Mark answered / Hide, pending state, "Answered (n)" collapse). The projector hint on `instructor/create.php`. The Phase 5 additions to `assets/css/style.css`. |
| **Standard** | [design.md](../design.md) §3–§14, `CLAUDE.md` UI rules, and the accepted decisions D1–D7 in [phase-5-questions.md](../phases/phase-5-questions.md) (not findings: for example D7, the questions panel starts low at 1366×768 while the join info shows). Items already in [deferred.md](deferred.md) (UI-4-12 toasts over phone content, UI-3-10, UI-4-7) are not repeated. |

## 1. Method

- **Browser.** Headless Chrome (`--headless=new`, `--hide-scrollbars`) over the DevTools protocol from Node 24, ports 9381–9387. Every page was loaded over the **LAN address** `http://192.168.1.3/pulseclass/`, so the live page shows no localhost warning. Scripts and JSON reports are in the evidence folder below:
  - `student.mjs` (9381): `join.php` at 360 (phone emulation), 576, 800, 1366×768 and 1920×1080. Sticky bar, real mouse clicks on both tabs, sizes, computed colours, `Accessibility.getFullAXTree`, a 40-stop Tab pass and 25 Shift+Tab stops with the focus ring checked against the bar. → `report-student.json`
  - `student2.mjs` (9382): counter at 179/180/200+, empty submit, Post with 1.2 s added latency (pending), 429, keyboard upvote with latency, the item moving on the next poll, a second press, a new top question while scrolled mid-list, offline, a touch tap while offline, reduced motion, the loading and empty states (lecture U5BBBB with 2.5 s latency), and the ended state (U5CCCC ended in the database while an upvote button had focus). → `report-student2.json`
  - `student3.mjs` (9383): server 400 (bidi override only), offline toasts sampled every second, the focused question hidden by the instructor, cookies cleared (`NOT_JOINED`). `reorder.mjs` (9387): two visible questions swap rank under a fixed tap point. → `report-student3.json`, `report-reorder.json`
  - `live.mjs` (9384), `live2.mjs` (9385), `ring.mjs` (9386): `live.php` as demo (login form via curl, `PULSECLASS` cookie) at 1366×768, 1920×1080, 1280×720, 992×768 (each with join info shown and hidden), 800, 576 and 360. The six-row budget, grid columns, panel sizes, AX tree, Tab pass, Mark answered by keyboard with 1.5 s latency, Hide by mouse, the Answered collapse by keyboard, the §9.3 focus freeze, reduced motion, the lecture ended while open, an empty lecture, `create.php` at 360 and 1366. → `report-live.json`, `report-live2.json`
  - Contrast: the WCAG luminance formula (`ratio()` in `lib.mjs`) on computed colours, blended over their real background.
- **Data.** Three lectures of my own, owned by demo, created by SQL: **U5AAAA** (6 topics; names 20–40 characters, the longest exactly 40; 66 tagged votes `u5u5…` on five topics, one topic with none; 20 open questions with long text, Urdu, emoji, `<img src=x onerror=alert(1)>` as text and a 179-character unbroken string, plus 3 answered and 1 hidden), **U5BBBB** (3 topics, no questions) and **U5CCCC** (2 questions, ended during the test, then restored). Lecture 1 and the demo user were not touched.
- **Clean-up (verified).** `DELETE FROM lectures WHERE lecture_code IN ('U5AAAA','U5BBBB','U5CCCC')` (cascades). Afterwards: 0 `U5%` lectures, 0 orphan topics, questions or upvotes, 0 `u5u5` feedback rows, lecture 1 `active` with `ended_at` NULL. The demo instructor's curl session is left to expire. (During my run the Security reviewer's own lectures 94–96 and accounts 39/40 were removed by them; not mine.)
- **Evidence folder** (scratch, may be cleared on reboot): `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\review-ui-p5\`, PNGs in `out\`. Every PNG cited was opened and looked at.
- **Not done:** a real screen reader, a physical phone or iOS Safari, the §11 "3 m" projector check, and the moderation CSRF / other-error toasts (the lead's 5c browser check and QA cover them; I did not re-run them).

## 2. Results per screen

### 2.1 Student page (`join.php`)

| Check | Result | Evidence |
| --- | --- | --- |
| Sticky bar (§6.2, §11) | **Pass.** Two fixed lines, 89 px at every width (360 to 1920); `scroll-padding-top` 112 px (7rem). Clicking **Questions** puts the heading at y 112 (bar bottom 89); clicking **Topics** puts the first topic name at y 129. 25 Shift+Tab stops upwards: the highest ring top is 107, never under the bar. After the lecture ends the tabs go, the bar is 45 px and the padding 64 px. | `report-student.json` → `tabQ*`, `shiftTab`; `report-student2.json` → `topicsTab`, `ended.pad`; `st-360-questions.png` |
| Tabs | **Pass.** Plain anchors in `nav aria-label="Sections"`, each 44 px tall (76.7 and 149.8 px wide); marker blue on white 7.39:1. The count badge is ink on tray (14.15:1), hidden until the first poll, then "20", "0" for an empty lecture. Enter on **Questions** then Tab lands in the textarea. | `m360.tabs`, `kbAfterQuestionsTab`, `emptyState.badge` |
| Form (§6.2, §7.6, §10) | **Pass.** Textarea 86 px (3 rows, so CODE-1-10 no longer applies), `--pc-control` border, placeholder "Ask the instructor anything about today's topics" (6.91:1). Name "Your question", described by "0/200". Counter left, **Post** right, 44 px; Post is the only `btn-primary` on the page. | `m360.textarea`, `ax`; `st-360-questions.png` |
| Counter (FR-4.1 AC1) | **Pass.** 179/200 muted (6.27:1 on tray); 180/200 turns `#C2312B` (5.06:1); `maxlength` stops at 200/200. | `c179`, `c180`, `c205`; `st-counter-red-360.png` |
| Validation and errors (§8, §10) | **Pass.** Blank: "Enter a question." inline, `aria-invalid="true"`, red border, focus kept in the textarea, no toast; cleared on the next input. Server 400: "Enter a question of 1 to 200 characters, using visible text." inline. 429: toast "Please wait 30 seconds between questions." and the typed text stays. | `empty`, `emptyCleared`, `invalid`, `tooFast`; `st-empty-error-360.png`, `st-400-360.png`, `st-429-360.png` |
| Post (§8, §9.1) | **Pass**, with UI-5-5. During the request: spinner and `aria-disabled`, focus stays on Post; no optimistic item. Then the text clears, the counter resets, the toast "Question posted" appears, the list refreshes at once (tab count 20 → 21). | `postPending`, `postDone`; `st-post-pending-360.png` |
| Feed items (§7.6) | **Pass**, with UI-5-1. Text (`textContent`, `dir="auto"`, max 65ch, `white-space: normal` so line breaks show as spaces, D2), time `HH:MM` muted and tabular, upvote button 44 px tall (55–65 px wide), 6 px radius. `<img …>` shows as text (0 `img` elements in the list). The Urdu question is `direction: rtl`, right-aligned, in the fallback font. The 179-character unbroken string wraps (no overflow at any width; item 189 px tall at 360). | `m*.upSizes`, `textOverflow`, `urdu`, `imgEls`; `st-1366-questions.png` |
| Upvote (§7.6, FR-4.4) | **Pass.** Name "Upvote. 4 votes"; pending: spinner, `aria-busy`, opacity .65; after: "▲ 5", name "Upvoted. 5 votes", `aria-disabled` (AX: disabled, focusable, focused), tray fill with muted text (6.27:1). On the next poll the item moved and focus stayed on its button; a second Enter does nothing (no toast, no request). | `upPending`, `upDone`, `upAfterPoll`, `upSecond`, `axUpvoted`; `st-upvote-pending-360.png`, `st-upvoted-360.png` |
| Polls (§9.2) | **Pass.** A new top question arriving while scrolled mid-list: the item under view stayed at the same y (1086 → 1086). The focused question hidden by the instructor: focus moved to the Questions heading (no toast). Offline: exactly one "Couldn't reach the server. Check your Wi-Fi and try again." over 16 s, then "Reconnected". Cookies cleared: "Your session expired. Reopen the join link." with a **Rejoin** link to `join.php?code=U5AAAA`. | `pollShift`, `focusedHidden`, `offlineToasts`, `onlineToasts`, `notJoined`; `st-offline-360.png`, `st-notjoined-360.png` |
| Loading, empty (§8) | **Pass.** "Loading questions…" with `spinner-border-sm` until the first poll; then "No questions yet. Be the first to ask." | `loading`, `emptyState`; `st-loading-360.png`, `st-empty-360.png` |
| Ended (§6.2) | **Pass.** Topics, form and tabs removed; upvote buttons become plain count badges ("▲ 4", spoken "4 upvotes", 29 px tall, no buttons left); the note "This session has ended. Thanks for taking part." appears at the top and takes focus because the focused upvote was removed; no toast; no horizontal scroll. | `ended`, `axEnded`; `st-ended-360.png`, `st-ended-360-full.png` |
| Reduced motion | **Pass.** Upvote, tab and textarea transitions are `0s`; `scroll-behavior` is `auto` (it is `smooth` without the preference). | `reduced`, `smoothNormal` |
| Responsive | **Pass.** No horizontal scroll at 360, 576, 800, 1366, 1920; the column stays 40rem, left-aligned. | `m*.scrollW`; `st-*-top.png`, `st-*-questions.png` |
| Console | **Pass.** No exceptions or console errors; the only log lines are Chrome's for the deliberate 400, 429, 403 and offline requests. | `errs` in each report |

### 2.2 Live page (`instructor/live.php`)

| Check | Result | Evidence |
| --- | --- | --- |
| Six-row budget (§6.3, D7) | **Pass.** 1366×768 over the LAN with join info **showing**: six rows of 99–100 px, the last ends at **722 px** (≤ 768); every bar 830 px wide. 1920×1080: 778 px. Hiding join info changes nothing in the map. | `report-live.json` → `m1366x768`, `m1920x1080`, `h*`; `live-1366x768.png` |
| Grid (§6.3 Layout) | **Pass.** From `lg`: map column 865.2 px + 24 px gap + 419 px (1366), the `col-lg-8` / `g-4` widths; the map spans both rows; join then questions on the right. Below `lg`: join strip (78 px), map, questions in DOM order. No horizontal scroll at 360, 576, 800, 992, 1280, 1366, 1920. | `cols`, `join`, `map`, `qpanel`, `scrollW`; `live-800x900.png`, `live-360x780.png` |
| Questions panel position (D7) | **As decided.** 1366×768 with join info showing: the panel starts at y 720, so only its heading is above the fold. With join info hidden it starts at 237 and shows 2 long questions (4 at 1920×1080). | `qpanelTopVsFold`, `h1366x768.shownQ`; `live-1366x768-hidden.png` |
| Item anatomy (§7.7) | **Pass**, with UI-5-2. Count first at step 1, 700, tabular ("▲ 30", spoken "30 upvotes"); text at step 0, `dir="auto"`; **Mark answered** (`btn-sm btn-outline-primary`) and **Hide** (`btn-sm btn-link text-danger`, 5.57:1), 44 px tall at 16 px root (50 px at 1366, 55 px at 1920). No overflow with 22 long items. Each button is described by its question (AX desc = the text). | `first`, `btnSizes`, `ax`; `live-360-questions.png` |
| Heading and count | **Pass**, with UI-5-3. "Questions (22)", the list is named by it; "No questions yet." and "Questions (0)" on an empty lecture; Answered hidden while empty. | `ax`, `empty`; `live-empty-1366.png` |
| Moderation (§7.7, §8, §9.2) | **Pass.** Keyboard Enter on Mark answered with 1.5 s latency: item opacity .55, `aria-busy`, both buttons `aria-disabled`, focus stays on the button. Then the item leaves, focus moves to the heading (3 px ring), "Questions (21)", "Answered (4)" with the item at the top, toast "Marked answered". Hide by mouse: item gone, toast "Question hidden", focus to the heading. | `modPending`, `modDone`, `report-live2.json` → `hide`; `live-mod-pending-1366.png`, `live-mod-done-1366.png`, `live-hidden-toast-1366.png` |
| Answered (n) | **Pass**, with UI-5-4. A `btn-link` with `aria-expanded` false → true, 44 px; the list has count and text only (0 buttons). | `answeredOpen`; `live-answered-open-1366.png` |
| §9.3 freeze | **Pass.** With focus on a Mark answered button, a new 40-vote question waited (top two unchanged over a poll) and came first on the poll after blur. The heading count already said 22 while 21 items showed, which is harmless. The pointer case is in the lead's 5c check. | `freeze` |
| Keyboard | **Pass.** Skip link, wordmark, Log out, Hide join info, then Mark answered / Hide per item; every stop has the 3 px marker-blue outline. | `tabStops`; `live-focus-answer-1366.png` |
| Reduced motion | **Pass.** The Answered collapse and the buttons have `0s` transitions. | `reduced` |
| Ended while open | **Pass for Phase 5.** Status "Lecture ended", banner "Lecture ended. View summary"; the question list stops updating and its buttons stay (D3 allows moderation after the end; Phase 6 redirects). | `ended`; `live-ended-1366.png` |
| Console | **Pass.** `errs: []` in both live reports. | |

### 2.3 Create page hint

| Check | Result | Evidence |
| --- | --- | --- |
| Projector hint (§6.5) | **Pass.** "Short names (under 40 characters) fit best on a projector." as `.form-text` (16 px, `--pc-ink-muted` on tray 6.27:1), in the topics fieldset's `aria-describedby` (`topics-help topics-tip topics-feedback`); no horizontal scroll at 360. | `report-live2.json` → `create360`; `create-hint-360.png`, `create-hint-1366.png` |

### 2.4 Notes (not findings)

- **1280×720** (outside the §6.3 budget): the 40-character name wraps and the sixth row ends at 732 px > 720. Phase 4 behaviour, unchanged by Phase 5. (`m1280x720`, `live-1280x720.png`)
- **Pending fades** (inactive, so exempt from 1.4.3): item text at .55 is 3.63:1, the pending upvote 3.32:1; the upvoted outline (`--pc-rule`) is 1.39:1 but the control is `aria-disabled`.
- **Re-sorting under the thumb** on the student page: in Chrome, scroll anchoring kept the question under a fixed tap point when two visible items swapped (`report-reorder.json`). Not checked on iOS Safari.

## 3. Contrast

| Pair (where) | Ratio | Needs | Result |
| --- | --- | --- | --- |
| Time, placeholder `--pc-ink-muted` on white | 6.91 | 4.5 | Pass |
| Counter muted on tray / red at 180+ on tray | 6.27 / 5.06 | 4.5 | Pass |
| Upvote text and border, tabs, Answered toggle: marker blue on white | 7.39 | 4.5 / 3 | Pass |
| Upvoted: muted text on tray fill | 6.27 | 4.5 | Pass |
| Count badge: ink on tray | 14.15 | 4.5 | Pass |
| Hide: `#C2312B` on white | 5.57 | 4.5 | Pass |
| Live count and question text: ink on white | 15.59 | 4.5 | Pass |
| Keyboard-focused upvote / Mark answered (Bootstrap fills them on `:focus-visible`): white on marker blue | 7.39 | 4.5 | Pass |
| Inline error `#C2312B` on tray | 5.06 | 4.5 | Pass |

## 4. Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-5-1 | **Medium** | **A student's upvote buttons don't say which question they belong to.** Each button's accessible name is only the count ("Upvote. 7 votes", as §7.6 and §10 specify), and it has no description. A screen-reader user tabbing through the feed hears "Upvote. 14 votes, button", "Upvote. 11 votes, button" and so on, with two "Upvote. 7 votes" and three "Upvote. 0 votes" in a row, and can't tell which question they're about to upvote. An upvote can't be undone. The live page already solves this for Mark answered / Hide with `aria-describedby` on the question text. (WCAG 2.4.6; §14 "screen-reader names … make sense".) | `report-student.json` → `ax` (20 buttons, `desc` empty); `tabStops` (stops 24–40) | Give each `.pc-question-text` an id and set `aria-describedby` on its `.pc-upvote`, as `live.js` does. The name stays as §10 words it. Add "described by its question's text" to §7.6. | Frontend (`student.js`), Designer (§7.6) |
| UI-5-2 | Low | **The live question text doesn't start at the same x on every item.** Each `<li>` is its own grid, and the count column is `minmax(2.5ch, auto)`, so its width follows the number: "▲ 14" is 55 px wide and "▲ 9" is 41 px. The text and the Mark answered / Hide row start at **1008 px** for two-digit counts and **994 px** for one-digit counts (1366), and at 90 vs 77 px at 360. The same happens in "Answered (n)". The column gap is `.75rem` (12 px), which is not a Bootstrap spacer (§4.3). (§14: "edges line up".) | `report-live2.json` → `edges`; `report-live.json` → `votesW`, `textX`; `live-360-questions.png`, `live-answered-open-1366.png` | Give the count a fixed width that fits "▲ 99", for example `.pc-live-question { grid-template-columns: 3em minmax(0, 1fr); column-gap: 1rem; }`. 3em is in the count's own font, and `1rem` is spacer 3. Keep the count right-aligned. | Frontend (`style.css`) |
| UI-5-3 | Low | **The "Questions (n)" heading renders at weight 500, which is not in the type system.** `<h2 class="h5">`: Bootstrap's `.h5` class sets `font-weight: 500`, which beats the base `h1–h6 { font-weight: 700 }` element rule. The variable font draws a true 500, so the heading looks lighter than the other headings. §4.2 allows 400, 600 and 700, with headings at 700. The join panel's `<h2 class="h6">` has the same problem from Phase 3 (500, 18.2 px). | `report-live2.json` → `headings` (`questions-heading h5 … 500 22.745px`, `join-heading h6 … 500`); `live-1366x768-hidden.png` | Drop `.h5`: a bare `h2` is already step 1 at 700 (`h2 { font-size: var(--pc-fs-1) }`). For the join heading use a step-0 size class (`.fs-6`, or a `pc-` class) instead of `.h6`. | Frontend (`live.php`) |
| UI-5-4 | Low | **The focus ring on "Answered (n)" loses its bottom edge once the list is open.** The collapse sits right under the button with no gap. The first answered `list-group-item` is `position: relative` with a white background, so it paints over the lower part of the 3 px outline (offset 2 px). When the list is closed the ring is complete. | `live-answered-ring-open.png` vs `live-answered-ring-closed.png` (3× zoom); `report-live2.json` → `ringExpanded.atRingBottom: "LI…"` | Leave at least 5 px between the toggle and the list: `mb-2` on the button, or `mt-2` on `#pc-answered`. | Frontend (`live.php`) |
| UI-5-5 | Low (cosmetic) | **Post and the upvote button grow and jump left while their request is pending.** The spinner is inserted before the label, and both buttons are right-aligned in their rows. Post goes from 58.4 to 82.4 px wide and its left edge moves from 290 to 266 px. The upvote goes from about 55 to 78.8 px and moves from 276 to 252 px. Both spring back when the response arrives. On the LAN this lasts under 300 ms, but it is a visible jitter at the thumb. | `report-student2.json` → `postPending.post` vs `postDone.post`, `upPending.d` vs `upDone.d`; `st-post-pending-360.png`, `st-upvote-pending-360.png` | Reserve the width: for example, a `min-width` on `#question-post` and `.pc-upvote` equal to their pending width. Or show the spinner in place of the "▲" glyph instead of adding it. | Frontend (`student.js`, `style.css`) |

**Counts:** Critical 0 · High 0 · Medium 1 · Low 4.

## 5. design.md §14 checklist

| Item | Result | How checked |
| --- | --- | --- |
| **Visual hierarchy:** primary found in 2 s | Pass | Student: the vote buttons lead; Questions is one tab away (`st-360-top.png`). Live: the score column, and the counts lead each question (`live-1366x768-hidden.png`). |
| Exactly one `btn-primary` per view | Pass | Student: **Post** only. Live: none (Mark answered is an outline button). Create: **Create lecture**. |
| **Typography:** §4.2 steps only, nothing below 12.8 px | Pass on size; weight **Fail** (UI-5-3) | Student: 16, 20, 25 px. Live: 18.2 and 22.7 px at the 18.2 px root. Heading weight 500 is off the scale. |
| Measure ≤ 65ch, sentence case, no all-caps | Pass | `.pc-question-text { max-width: 65ch }` (606 px used at 800+); only the code is mono or uppercase. |
| Numerals tabular | Pass | Counts, times, the counter and the badge use `tabular-nums`. |
| **Spacing:** Bootstrap spacers only | **Fail** (UI-5-2) | `.pc-live-question` `column-gap: .75rem`. The rest uses spacer values: 1.5rem grid gap, `.25rem` tab gap, `mb-2`, `mt-2`, `gap-2`/`gap-3`, `mt-5`. |
| Left-aligned; edges line up | **Fail** (UI-5-2) | The live text column jags by 13–14 px. The student column, counter / Post row and time / upvote row line up. |
| **Responsive:** 360/576/768/992/1400, no horizontal scroll | Pass | Student 360, 576, 800, 1366, 1920; live 360, 576, 800, 992, 1280, 1366, 1920. |
| Votes stacked below 576 | Pass | Unchanged from Phase 4 (`st-360-top.png`). |
| Live page at projector distance (§11) | **Not done** | Six-row budget measured instead (722 px at 1366×768). |
| **Accessibility:** keyboard pass, focus visible, not under sticky bars | Pass, with UI-5-4 | 40 Tab and 25 Shift+Tab stops on the student page; the live Tab pass; focus kept through pending, re-sort and removal. |
| Contrast of new colour use | Pass | §3 |
| Screen-reader names | **Fail** (UI-5-1) | Upvote buttons have no question context. The rest pass: tabs, "Your question" + "0/200", "Upvoted. 5 votes" + disabled, live buttons described by their text, counts spoken as "n upvotes". |
| Reduced motion: nothing animates | Pass | Both pages; only the request spinner turns (as in Phase 4). |
| **Consistency:** §10 wording, actions keep names | Pass | Post → "Question posted"; "Please wait 30 seconds between questions."; "Enter a question."; the 400 text; "No questions yet. Be the first to ask." / "No questions yet."; "Upvote. n votes" / "Upvoted. n votes"; Mark answered → "Marked answered"; Hide → "Question hidden"; "Answered (n)"; the ended note; Rejoin. |
| Radii and borders §4.4 | Pass | Upvote and moderation buttons 6 px; student list-group 6 px with `--pc-rule`; live list flush. No shadows. |
| **Interaction:** every request shows a pending state | Pass, with UI-5-5 | Post and upvote: spinner + `aria-disabled`. Moderation: faded item + `aria-disabled`, as §7.7 specifies (no spinner). |
| Every §8 error path triggered | Pass for the student; live partly | Student: empty, 400, 429, network poll, `NOT_JOINED` poll, ended poll, focused item removed. Live: moderation success and focus freeze; CSRF and other errors by the lead's 5c check (not re-run). |
| Polling doesn't move focus or scroll | Pass | `pollShift`, `upAfterPoll`, `freeze`. |
| **Template check** (§13) | Pass | No icons (only ▲, named), no emoji in the UI, no gradients or shadows on rows, no `.text-secondary`, no "Submit", no new `innerHTML` (diff grep). |
