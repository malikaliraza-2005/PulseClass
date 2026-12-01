# UI review: Phase 7 full audit (P7-2)

| | |
| --- | --- |
| **Reviewer** | UI Reviewer (report only, no fixes) |
| **Date** | 2026-12-01 |
| **Build reviewed** | Branch `phase-7/hardening` at `31ea3d6` (the Phase 6 review fixes `9ee2c72` included), over the LAN address `http://192.168.1.9/pulseclass/`, on the freshly rebuilt database (D1) |
| **Scope** | Every screen: `index.php` (incl. both error states), `join.php` (incl. empty and ended), login (incl. error and "registered"), register (incl. errors), dashboard (empty, with lectures, End modal), create (client and server errors), live (map, join panel shown/collapsed, questions, Answered, End in the navbar, ended, connection lost, server error), summary (interim, ended, empty, print), the 403 / 404 / "Page expired" pages and an unknown URL |
| **Standard** | [design.md](../design.md) §4–§14, the requirements.md Module 7 table, `CLAUDE.md` UI rules. Decisions in `docs/phases/*.md` are accepted and are not findings: for example Phase 5 D6 (a student-poll 500 shows the Wi-Fi toast), D7 (questions panel starts low at 1366×768) and Phase 7 D6 (the 3 m check is the owner's). |

## 1. Method

- **Browser.** Headless Chrome over the DevTools protocol from Node 24, ports 9381–9391. Scripts and JSON reports are in the evidence folder below:
  - `sweep.mjs` (9381): **18 screens × 5 widths (360, 576, 768, 992, 1400)**, with a viewport screenshot each and full-page shots at 360 and 1400. On every screen and width, an in-page audit records:
    - HTTP status and horizontal scroll;
    - every visible text element below 12.75 px;
    - WCAG contrast of every visible text element, with its colour blended over its real (alpha-composited) background (4.5 : 1, or 3 : 1 for large text; disabled controls excluded);
    - interactive targets under 44×44 (`button`, `.btn`, inputs, `.nav-link`, `.btn-close`);
    - `btn-primary` count and `.text-secondary` use;
    - uppercase text, monospace outside the PIN and `box-shadow` on in-page surfaces;
    - h1 count, landmarks, `aria-live` regions and the skip link;
    - images without `alt`, and paragraphs wider than 66ch.

    → `report-sweep.json`
  - `states.mjs` (9382) and `states2.mjs` (9384): **every Module 7 row triggered once**. A 500 is produced by CDP `Fetch` interception, so the server is untouched; the network failure by CDP offline emulation; 401 by logging the same session out from another tab. → `report-states.json`, `report-states2.json`
  - `kb.mjs` (9385) and `kbvote.mjs`, `dash.mjs`: **a keyboard-only walkthrough** with no mouse events: register → log in → empty dashboard → create (with Add topic) → live → student joins by typing the code → vote (Space, Enter) → ask → upvote → Mark answered → Answered toggle → Shift+Tab to End lecture → modal → summary → Print. Every stop records the focused element, its outline and whether it is in view. → `report-kb.json`
  - `proj.mjs` (9387) and `titles.mjs`: projector type sizes at 1366×768 and 1920×1080; the six-row budget against title length; reduced motion (CDP `prefers-reduced-motion: reduce`) on live and join; the deferred items UI-3-6 (PIN cell widths) and UI-3-10 (layout shift, observed from before the first paint). → `report-proj.json`
  - `pr.mjs`: `Page.printToPDF { preferCSSPageSize }` of three summaries, plus the walkthrough's own summary. Each PDF was opened page by page, and `pdfgap.py` measured the lowest body line against the footer on every page.
- **Data.** Two instructor accounts of my own, `u7-ui@example.test` (registered with curl) and `u7-kb@example.test` (registered by keyboard), with lectures **U7AAAA–U7EEEE** made by SQL and one created through the form. Tagged votes start with `u7u7`. The demo user and lecture 1 were only *read*: as the 403 target, never modified. QA's data was not used.
- **Clean-up (verified).** I deleted both accounts' lectures and then both accounts. Afterwards:
  - instructors: only `demo@pulseclass.test`;
  - lectures: only `K7QM3X`;
  - 0 orphan topics, questions, upvotes or feedback; 0 `u7u7` votes;
  - lecture 1 `active`, `ended_at` NULL.
- **One test accident, harmless.** In `states.mjs` my selector `document.querySelector('form')` hit the **Log out** form in the navbar, so two steps submitted Log out. One step sent a stale token, which gave the "Page expired" page. The other logged my own `u7-ui` session out. I re-ran those steps in `states2.mjs` with fresh logins and the correct form. Nobody else's session was affected.
- **Evidence folder** (scratch): `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\review-ui-p7\`, PNGs and PDFs in `out\`. Every image cited was opened and looked at.
- **Not done:** a real screen reader, a physical phone, a printer (PDF only), the physical 3 m test (the owner's, D6), and Firefox / Safari.

## 2. Automated sweep (18 screens × 5 widths)

| Check (all screens, 360 / 576 / 768 / 992 / 1400) | Result |
| --- | --- |
| Horizontal page scroll | **None** on any screen at any width. The wide tables scroll inside `table-responsive` (dashboard, summary) at 360. |
| Text below 12.8 px | **None.** Smallest is the 12.8 px anonymity line. |
| Text contrast (blended, 4.5 / 3 : 1) | **No failures** across 90 screen-width combinations. |
| Targets under 44×44 | **None.** That includes the modal × (44×44, UI-6-6 fixed), tabs, upvotes, moderation buttons and dashboard actions. |
| `btn-primary` | One on index (Join), login, register, dashboard (New lecture), create (Create lecture) and join (Post). None on live, summary and the error pages, which have no primary action. Never more than one. |
| `.text-secondary`, uppercase, monospace outside the PIN, shadows on surfaces | **None.** The only `box-shadow` hits are Bootstrap's transparent table-cell inset (`rgba(0,0,0,0)`), which is invisible. |
| One h1, skip link, landmarks, one polite toast region | **Pass** on every app page: `header`, `main`, and `nav` on instructor and join pages, `footer` on student pages. The only other `aria-live` is the create page's polite topic-count helper. Fails on the Apache 404 (UI-7-2). |
| Paragraphs over 66ch | **None.** |
| Console | No errors besides Chrome's own log lines for deliberate 403/404/410/429/500 and offline requests. |

## 3. Results per screen (§14, visual items, checked on the screenshots)

| Screen | Result | Evidence |
| --- | --- | --- |
| Index | **Pass.** Six-cell PIN field and full-width Join, left-aligned; footer note. The error states mark the field and autofocus it, with the typed code prefilled. Wording matches §8. See UI-7-1 for how "ended" is styled. | `index-*.png`, `index-invalid-360.png`, `state-ended-join-360.png` |
| Join (student) | **Pass.** Sticky code line + tabs; vote buttons stacked below 576 and grouped from 576 up; 40rem column; questions; empty "No questions yet. Be the first to ask."; ended note. | `join-*.png`, `join-empty-*.png`, `state-student-ended-360.png` |
| Login, register | **Pass.** Narrow column, labels above fields, Show toggles, "Account created. Log in with your email and password." after registering, generic "Invalid email or password.", inline register errors with focus on the first invalid field. | `login-*.png`, `register-*.png`, `kb-login-registered-1366.png`, `state-login-error-1366.png`, `state-register-errors-1366.png` |
| Dashboard | **Pass.** Empty panel with the §6.4 wording and New lecture; the table with Active/Ended badges; actions on one line from `lg` (UI-6-7 fixed); End only on active rows, named "End: <title>". | `dashboard-*.png`, `kb-dashboard-empty-1366.png` |
| Create | **Pass.** Client errors on every empty field, focus on Title. Server errors: a focused summary box with links to each field, inline messages, the duplicate flagged. | `create-*.png`, `state-create-client-1366.png`, `state-create-server-1366.png` |
| Live | **Pass**, with UI-7-5. Map rows, band chip + word, bars, breakdown strip and counts. Join panel open at `lg` and up, collapsed strip below (no layout shift, §7). Questions with Mark answered / Hide and Answered (n). **End lecture in the navbar** (UI-6-2 fixed). Empty "Waiting for votes" note. | `live-*.png`, `live-empty-*.png`, `kb-live-answered-1366.png`, `state-live-*.png` |
| Summary | **Pass**, with UI-7-3. Interim alert; header line; overall numeral + band; Re-teach first in columns (UI-6-4 fixed); table with key columns only below `md` (UI-6-3 fixed); 30 unanswered questions; empty states "No data", "No topic has votes yet.", "No questions were asked." | `summary-*.png` |
| Print | **Pass.** A4, black, no header or buttons, band words, table header kept, rows and items never split. The footer's space is now reserved on every page (UI-6-1 fixed): the lowest body baseline sits 82–153 pt above the footer baseline (Phase 6: 17 pt). | `print-U7CCCC.pdf` (4 pages), `print-U7AAAA.pdf`, `kb-summary.pdf`; `pdfgap.py` |
| 403 / 404 / Page expired | **Pass.** Normal header, h1 ("Not your lecture" / "Lecture not found" / "Page expired"), `alert-danger` with the §10 text, "Back to your lectures"; correct HTTP status. | `err-403-*.png`, `err-404-*.png`, `state-expired-1366.png` |
| Unknown URL | **Fail** (UI-7-2). | `err-apache404-1400.png` |

## 4. Module 7 states, each triggered once

| Condition | Triggered by | What the UI did | Matches §8 / §10 |
| --- | --- | --- | --- |
| Invalid PIN | Typed "ZZZZZ9" + Enter on index | 302 → `?error=invalid_code&code=ZZZZZ9`; the field is red and `aria-invalid`, the code is kept, focus is in the field, and the message "No session found with that PIN. Check the code on the screen." is attached by `aria-describedby` | Wording yes. Module 7 says `alert-danger`; the build shows the error under the field (the UI-3-4 fix). Docs: UI-7-1 |
| Lecture ended (join) | Typed U7EEEE | "That session has ended." as a **red field error** | Wording yes; style no (UI-7-1) |
| Lecture ended (student write) | Lecture ended in the DB, then a vote pressed | 410: vote groups and form removed; `alert-secondary` "This session has ended. Thanks for taking part." takes focus; no toast; **0 polls** in the next 11 s | Yes |
| Validation | Server 400 (bidi-only question); create (client and server); register; login | Inline `is-invalid` + `invalid-feedback`; the create summary box | Yes |
| Too fast | Two posts within 30 s | Toast "Please wait 30 seconds between questions."; text kept | Yes |
| Not joined | Cookies cleared, then a vote | Toast "Your session expired. Reopen the join link." with **Rejoin** → `join.php?code=U7AAAA` | Yes |
| Instructor logged out during a poll | Same session logged out in another tab | The live page redirected to `login.php` at the next poll | Yes |
| Not the owner | `summary.php?lecture_id=1` as `u7-ui` | 403 page "Not your lecture" / "This lecture belongs to another instructor." | Yes |
| Stale CSRF | Page form with a stale token; moderation with a stale meta token | 403 "Page expired" page; toast "Your page expired. Reload and try again." | Yes |
| Network failure | Offline on live and on join | Live: status "Reconnecting…" in `--pc-attention` (also for screen readers), one "Connection lost, retrying…", then "Reconnected" and "Updated hh:mm:ss". Join: one "Couldn't reach the server. Check your Wi-Fi and try again.", then "Reconnected" | Yes |
| Server error | `Fetch` returned 500 `SERVER_ERROR` for `get_live_stats`, `submit_feedback` and `get_questions` | Live: one "Something went wrong on the server. Try again.", polling continues (2 polls in 5.2 s). Vote: "Your vote didn't go through. Try again.", selection kept. Student poll: the Wi-Fi toast (Phase 5 D6) | Yes |
| No votes / no questions | U7BBBB, U7EEEE | Graphite full bar "No votes yet", "–"; "Waiting for votes. Share the join code."; "No questions yet." (live) / "No questions yet. Be the first to ask." (join); summary empty texts | Yes |
| Request in progress | Vote with 1.5 s latency; Post; upvote; moderation | Spinner and `aria-disabled` group, focus kept (votes, Post, upvote); faded item and `aria-disabled` (moderation, §7.7) | Yes |
| (also) Live lecture ended while open | U7DDDD ended in the DB | Banner "Lecture ended. View summary", status "Lecture ended" (also for screen readers), End hidden, join panel hidden, breathing stopped; reloading goes to the summary | Yes, with UI-7-5 |

## 5. Keyboard-only walkthrough

Every stop in every step had the 3 px marker-blue outline; no stop lost focus to `<body>` except the expected page loads.

| Step | Result |
| --- | --- |
| Register | Skip → Name → Email → Password → Show password → Confirm → Show confirmation → Create account → Log in. Enter submits; the login page says "Account created…". |
| Log in | Skip → Email → Password → Show password → Log in → Create an instructor account. |
| Empty dashboard | Skip → PulseClass → Log out → New lecture (the only primary). |
| Create | Title is focused on load; Title → Topic 1–3 → Add topic → Create lecture. Enter on Add topic focuses the new Topic 4. Enter on Create lecture opens the live page. |
| Live | Skip → PulseClass → **End lecture** → Log out → Hide join info → (questions: Mark answered / Hide per item) → Answered (n). |
| Student | Index: Skip → code → Join → Log in. Typing the code in lowercase and pressing Enter joins. Join: Skip → Topics → Questions → votes. Space and Enter both vote (`aria-pressed` true, focus stays, ring clear of the 148 px bar). Textarea → Post (Enter posts, focus stays, "Question posted") → the new question's upvote (Enter → "Upvoted. 1 vote", focus stays). |
| Moderate | Enter on Mark answered: focus to "Questions (0)" heading (ring visible), "Marked answered"; Enter on Answered (1) opens it (`aria-expanded` true). |
| End | Shift+Tab reaches **End lecture** in the navbar; Enter opens the modal with focus on Keep running; Tab → End lecture; Enter → the summary. The open student page then shows the ended note. |
| Summary and Print | Skip → PulseClass → Log out → Print; Enter on Print calls `window.print()`. |
| Dashboard modal (360) | End reached by Tab (the table scrolls to show it); Enter → Keep running focused, the lecture name shown; Escape → focus back on that End. |

## 6. Reduced motion

| Element | Normal | Reduced |
| --- | --- | --- |
| Live bars and breakdown strip | 600 ms glide | `0s`; an update while reduced fired **0** `transitionrun` events |
| Needs-attention rows | 2.4 s breathing | No animation; static `rgba(194,49,43,.10)` tint |
| Join collapse, End modal, toasts | Bootstrap fades | `0s` |
| Smooth scroll (join tabs) | `smooth` | `auto` |
| Vote and upvote buttons | 0.15 s colour transition | `0s` |
| Spinners | turn | still turn (1.5 s, Bootstrap's reduced speed) while a request is pending (under 300 ms on the LAN), as accepted in Phase 4 |

## 7. Projector "3 m rule" (estimate from measurements)

**At 1366×768** (root 18.2 px). Assumptions: a 15.6-inch laptop (0.252 mm per px), cap height about 0.70 em, a 20/20 letter about 5 arcminutes, viewed from 3 m.

| Item | Size | Estimate | Reading |
| --- | --- | --- | --- |
| Topic name | 28.4 px / 600 | 5.8′ | Readable |
| Score | 35.5 px / 700 | 7.2′ | Readable |
| PIN | 68.3 px / 600 | 13.8′ | Readable |
| Band word | 22.7 px / 600 | 4.6′ | Borderline |
| Question counts | 22.7 px / 700 | 4.6′ | Borderline |
| Counts line | 18.2 px | 3.7′ | Below 5′ |
| Status and Voters | 18.2 px | 3.7′ | Below 5′ |
| Question text, join URL | 18.2 px | 3.7′ | Below 5′ |

**At 1920×1080** (root 20 px), assuming a 2.4 m wide projected image read from 8 m: the counts and status at 20 px are about 7.5′ and the topic names about 11.8′. Everything is readable from the back.

**Six-row budget** at 1366×768 with join info showing: 722 px (49-character title) and 754 px (79 characters). A 145-character title wraps the h1 to two lines and gives 788 px, outside the budget as documented. 1920×1080: 778 px.

## 8. Deferred items re-checked (Phase 7 D6)

| ID | Now | Recommendation |
| --- | --- | --- |
| **UI-3-6** (outer PIN cells wider) | Unchanged: cells measure 44.2, 36.2, 36.2, 36.2, 36.2 and 44.2 px. The rules still sit exactly in the character gaps, and there is no internal scroll (217 / 217). | **Keep deferred, then close as accepted.** Evening the cells needs `padding-left: .25em` (8 px) and a width that clips the trailing 16 px letter-spacing. Chrome counts that letter-spacing in `scrollWidth`, so the text would scroll 8 px when the caret reaches the end, and every cell would shift off its rule. That is worse than the cosmetic difference. Record "outer cells are wider by design" in §6.1. |
| **UI-3-10** (join panel collapses after paint below `lg`) | **Fixed.** Layout shift from before the first paint: **none at 360**, 0.005 at 768 (band words settling), 0.038 at 992, 0.004 at 1366, all far below 0.1. The panel renders collapsed below `lg`. | **Close.** |
| **UI-4-12** (phone toast over vote buttons) | Still reproducible: at 360×780 the error toast is a 328×74 box at y 690–764 and covers that viewport's last vote button ("✓ Lost") for 6 s. | **Keep deferred to Phase 8.** It needs one design decision for every page (§7.10), and it only happens on an error. Suggested Phase 8 change: on `join.php` below 576 px, dock the toast container at the top, directly under the 89 px sticky bar (`top: <bar height>`), where it covers the page title rather than controls, and auto-hide errors after 4 s there. |
| **UI-4-7** (counts and status small at 3 m) | As in §7: about 3.7′ at 3 m on a 1366 laptop, about 7.5′ on a typical projector. | **Keep deferred to the owner's 3 m check (D6).** If the owner can't read the counts line or the status, the cheap fix is to set `.pc-counts` and `.pc-status` to step 1 (`var(--pc-fs-1)`) from `xl` only. Re-measure the six-row budget after that: each row would grow by about 5 px, about 30 px over six rows, so 722 → about 752 px. That still fits a 49-character title, but 79 characters would not. |

## 9. Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-7-1 | Low | **"That session has ended." is shown as a red input error.** On `index.php?error=ended` the PIN field turns red with `aria-invalid="true"`, and the message is red `invalid-feedback` (`#C2312B`), as if the student had typed the code wrong. In fact the code was right and the session is over, so the student may retype the code. The Module 7 table, design.md §6.1 and §8 still describe both index errors as alerts (`alert-danger` for an invalid code, `alert-warning` for ended). The build moved both into the field in Phase 3 (UI-3-4), and the docs were not updated. | `report-states.json` → `endedJoin` (`invalid-feedback`, `rgb(194, 49, 43)`); `state-ended-join-360.png`; `index-ended-*.png` | Keep the invalid-code error in the field (it is better than an alert). For `ended`, don't mark the field invalid. Show the text as a neutral `alert-warning` above the field (or muted `form-text`), without `aria-invalid`. Then update requirements.md Module 7, design.md §6.1 sketch and §8 to match. | Frontend (`index.php`), Designer / Lead (docs) |
| UI-7-2 | Low | **An unknown URL shows Apache's unstyled 404 page.** `/pulseclass/no-such-page.php` returns the default "Not Found / The requested URL was not found on this server." in Times. It has no PulseClass header, no skip link or landmarks, and no way back. The app's own 403 and 404 pages are styled. A student who mistypes the join URL from the board lands here. | `err-apache404-1400.png`; `report-sweep.json` → `err-apache404` (no landmarks, no skip link) | Add a small `not_found.php` page (the `error_page()` layout, with "Go to the join page" for students) and point to it with `ErrorDocument 404 /pulseclass/not_found.php` in the root `.htaccess`. `ErrorDocument` needs the deployment path, so note that line in integrations.md as the one path-dependent setting. Otherwise defer to Phase 8 and list it in deferred.md. | Frontend / Lead (`.htaccess`, integrations.md) |
| UI-7-3 | Low | **On a phone, "Re-teach first" squeezes topic names into a narrow column and breaks them mid-word.** At 360 the name column of the re-teach grid is about 96 px, because the score and band columns keep their width. "Password Hashing with password_hash" wraps to four lines and splits "password_ha / sh", and "SQL Injection Prevention" takes three. The ranking stays correct but reads poorly. | `summary-ended-360.png` | Below `sm`, put the score and band on a second line under the name: grid areas "num name name" / ". score band". The name then gets the full width, as UI-6-4 suggested for phones. | Frontend (`style.css`) |
| UI-7-4 | Low (docs) | **The §6.3 budget numbers no longer match the build.** design.md §6.3 says "a 45-character title ends the sixth row at 754 px, a 73-character title wraps and ends it at 786 px". Measured today on the same layout, with names up to 40 characters and join info showing: a 49-character title ends at **722 px**, a 79-character title at **754 px**, and a 145-character title at 788 px. The rule "the budget needs a one-line lecture title (about 55 characters)" undersells the build: about 80 characters fit. | `titles.mjs` output; `report-proj.json` → `budget1366` | Update §6.3 with the measured values and an 80-character guide. Optionally, add a create-page hint for long titles, like the topic-name hint. | Designer (design.md) |
| UI-7-5 | Low (cosmetic) | **When a lecture ends while the live page is open, the questions panel drops out of line with the map.** The join panel is emptied, but its grid cell stays, with a height of 0 plus the 24 px row gap. The map's top is at 205 px and the questions panel's at 233 px. Before the end, both columns started at 121 px. | `ended.mjs`: before `map 121 / join 121 / questions 720`; ended `map 205 / join 205 (0 high) / questions 233`; `state-live-ended-1366.png` | In `showEnded()`, hide the `.pc-live-join` grid item itself (`hidden`), not only the panel inside it, so the questions panel moves up into the first row. Or switch the grid to `grid-template-areas: "map questions"` once the page is ended. | Frontend (`live.js`) |

**Counts:** Critical 0 · High 0 · Medium 0 · Low 5.

## 10. design.md §14 checklist (all screens)

| Item | Result | How checked |
| --- | --- | --- |
| **Visual hierarchy:** primary found in 2 s | Pass | Screenshots: Join on index, vote buttons on join, New lecture on the dashboard, the score column on live, the overall numeral on the summary. |
| Exactly one `btn-primary` per view | Pass (0 where a page has no primary action) | Sweep counts |
| **Typography:** §4.2 steps only, nothing below 12.8 px | Pass | Sweep: nothing below 12.75 px. Every text size seen: 12.8, 16, 20, 25, 31.2 px; on the live page the same steps on its 18.4 px root at 1400 (18.4, 23, 28.8, 35.9 px), plus the PIN (49.6 and 70 px). Mono only in the PIN and code spans. |
| Measure ≤ 65ch, sentence case, no all-caps | Pass | Sweep: no paragraph over 66ch, no `uppercase` outside the PIN |
| Numerals tabular and aligned | Pass | Live score column, summary table (right-aligned, tabular), counts, times |
| **Spacing:** Bootstrap spacers only | Pass | Values seen in style.css and the markup: `.25/.5/1/1.5/3rem` and `.3rem` / `.15rem` for live rows (documented in §6.3) |
| Left-aligned; edges line up | Pass, with UI-7-5 | Screenshots; header and content edges line up on live (UI-4-10) and summary |
| **Responsive:** 360/576/768/992/1400, no horizontal scroll | Pass | Sweep, 18 screens × 5 widths |
| Votes stacked below 576 | Pass | `join-360.png` (stacked), `join-576.png` (group) |
| Live page at projector distance (§11) | **Estimate only** (§7); the physical check is the owner's (D6) | |
| **Accessibility:** keyboard-only, visible focus, not under sticky bars | Pass | §5; the student ring is always below the 148 px bar (sticky at 89 px) |
| Contrast of colour use | Pass | Sweep: 0 failures; the states screens were checked by eye as well |
| Screen-reader names | Pass | Votes (`aria-pressed`), upvotes ("Upvote. n votes" + their question), live rows, moderation buttons (described by their question), the modal (named and described), End "End: <title>", the status line's hidden text. No screen reader run. |
| Reduced motion | Pass | §6 |
| **Consistency:** §10 wording, actions keep their names | Pass, with UI-7-1 | Every message in §4 compared word for word |
| Radii and borders §4.4 | Pass | Rows flat with the left accent; buttons and inputs 6 px; modal and toasts 8 px |
| **Interaction:** every request shows a pending state | Pass | §4 "Request in progress" |
| Every §8 error path triggered | Pass | §4 (14 states) |
| Polling doesn't move focus or scroll | Pass | Walkthrough: focus stayed on votes, Post, upvote and Mark answered across polls; it moved to the heading only when a focused item left (§9.2) |
| **Template check** (§13) | Pass | No icons or emoji in the UI chrome, no gradients, no card shadows, no "Submit", no dark theme, no Bootstrap `#ffc107` |
