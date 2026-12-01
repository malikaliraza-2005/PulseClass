# UI review: Phase 6 (P6-5, UI part)

| | |
| --- | --- |
| **Reviewer** | UI Reviewer (report only, no fixes) |
| **Date** | 2026-12-01 |
| **Change reviewed** | `git diff 6a5d84c 5d8840b -- pulseclass` (branch `phase-6/end-and-summary`, head `5d8840b`) |
| **Scope** | `instructor/summary.php` on screen (360, 576, 800, 1366, 1920) and in print (A4 portrait). The End modal (`includes/end_modal.php`) on the live page and the dashboard (`dashboard.js`). The live title row with the new **End lecture** button, including the six-row map budget at 1366×768. A short re-check of UI-5-1 to UI-5-5. |
| **Standard** | [design.md](../design.md) §6.3, §6.6 (with the Phase 6 notes), §7.8, §7.11, §8, §10, §11, §12, §13 and the full §14 checklist; `CLAUDE.md` UI rules. Decisions D1–D7 in [phase-6-end-and-summary.md](../phases/phase-6-end-and-summary.md) are accepted and are not findings. Items already in [deferred.md](deferred.md) are not repeated. |

## 1. Method

- **Browser.** Headless Chrome (`--headless=new`, `--hide-scrollbars`) over the DevTools protocol from Node 24, ports 9381–9387. Pages were loaded over the **LAN address**. The machine's address changed during the day: it is now `http://192.168.1.9/pulseclass/` (192.168.1.3 no longer answers), and the live page showed no localhost warning (`warn: false`). Demo was logged in through the login form with curl, and its `PULSECLASS` cookie was set in each browser context.
  - `summary.mjs` (9381): the summary at five widths, with full-page screenshots. It measured column right edges, `text-align` and `tabular-nums` per table column, chip sizes and colours, the AX tree and a Tab pass. It also covered the interim / long-title / Urdu lecture, the empty ended lecture, print media (`Emulation.setEmulatedMedia { media: 'print' }`), and `Page.printToPDF { preferCSSPageSize: true }` for three lectures. → `report-summary.json`
  - `foot.mjs` (9383) and `g.mjs` (9387) printed six more summaries with 45 open questions of mixed length (`footer-test-138…143.pdf`) and one with six 100-character topic names and a 125-character title (`summary-G-longtopics.pdf`). `pdfgap.py` (pypdf) measures, per page, the lowest body baseline against the footer baseline.
  - `live.mjs` (9384): the title row and the six-row budget at 1366×768, 1920×1080, 1280×720, 992, 800 and 360, plus a 150-character title. It ran the End modal by keyboard (focus on open, Tab / Shift+Tab, Escape and where focus returns), by mouse, at 360 and with reduced motion; a real End through the live modal; the dashboard End buttons (sizes and AX names), the dashboard modal for a long title (Escape returns focus, a second row updates the name line); and the Phase 5 re-checks. → `report-live.json`
  - `titles.mjs` / `title66.mjs` (9385/9386): the same 6-topic lecture with titles of 58, 66, 79 and 124 characters. The last row's bottom was measured with End shown and with End removed by script, which gives the before-Phase 6 baseline.
  - **PDF pages** were read directly with the file viewer, which renders each page as an image, and checked by eye.
- **Data.** Lectures of my own, owned by demo, made by SQL:
  - **U6AAAA**: ended 10:00–10:52; six topics in the §3.4 style, one with no votes; 55 open long questions, including Urdu, emoji and `<img …>` text; 5 answered; 1 hidden.
  - **U6BBBB**: interim; 150-character title; an Urdu topic and a 100-character topic; no votes; no questions.
  - **U6CCCC**: active; 6 topics up to 40 characters; votes; 3 open questions and 1 answered.
  - **U6DDDD**: ended through the live modal during the test.
  - **U6EEEE**: ended after 20 s; empty.
  - **U6F001–U6F006**: footer tests.
  - **U6GGGG**: long topics.

  Tagged votes start with `u6u6`. Lecture 1 was never ended or changed. On the dashboard, lecture 1's End modal was not opened.
- **Clean-up (verified).** `DELETE FROM lectures WHERE lecture_code LIKE 'U6%'` (cascades). Afterwards: 0 `U6` lectures; 0 orphan topics, questions, upvotes or feedback; 0 `u6u6` votes; lecture 1 `active` with `ended_at` NULL; demo (id 1) unchanged. The curl session is left to expire.
- **Evidence folder** (scratch): `C:\Users\offic\AppData\Local\Temp\claude\a78886d634df5198\5a0d7c28-d8ee-4540-b41d-87c1979834be\scratchpad\review-ui-p6\`, PNGs and PDFs in `out\`. Every PNG and PDF cited was opened and looked at.
- **Not done:** a real screen reader, a physical printer (PDF only), the printer dialog's own margins and headers (`printToPDF` with `preferCSSPageSize`), Firefox / Safari print, and the 3 m projector check.

## 2. Results per screen

### 2.1 Summary, screen

| Check | Result | Evidence |
| --- | --- | --- |
| Header (§6.6, D5) | **Pass.** h1 at step 2 / 700, `dir="auto"`, wraps (150 characters: 180 px tall at 360, no overflow). **Print** is an outline button, 44 px; it sits right from 800 and under the title below that. Meta line: "Code U6AAAA. 1 Dec 2026, 10:00–10:52 (52 min). 96 voters."; an empty lecture ended after 20 s: "(less than a minute)". | `A*.h1`, `A*.print`, `E.meta`; `sum-A-1366.png`, `sum-B-360-full.png` |
| Interim (D3, §8) | **Pass**, with UI-6-9. `alert-warning` with `role="status"`: "Interim results. The lecture is still running." | `B360.alert`; `sum-B-1366-full.png` |
| Overall | **Pass.** Numeral at step 3 / 700 / tabular, then the band label (10×10 chip in the band colour + word). With no votes: "No data". | `A1366.overallNum`, `overallBand`, `E.overall` |
| Re-teach first | **Pass on content**, with UI-6-4 and UI-6-5. A numbered `ol` with "1." and "2.", lowest first (0 then 32); "No topic has votes yet." when nothing is voted. | `A1366.reteach`, `B360.reteach` |
| All topics table | **Pass from 576 px up**, with UI-6-3 and UI-6-5. Topic names are row headers (`th scope="row"`, `dir="auto"`, Urdu reads `rtl`). The five number columns are `text-align: right` and `tabular-nums`, and every row's right edge is the same per column at every width (for example Score at 1052 px at 1366). Score is bold. "–" for unvoted counts and score, "0" votes, "No votes yet". | `A*.cols`, `B360.bands`; `sum-A-1366.png`, `sum-A-576.png` |
| Unanswered questions (D4, §10) | **Pass.** "Unanswered questions (55)" with "Answered 5. Hidden 1." beside it, then "Showing the 50 most upvoted." and 50 items. Count first, spoken "40 upvotes", text at the same x on every item (UI-5-2 class reused), no overflow, `<img …>` shown as text (0 `img`), Urdu right to left. Empty: "No questions were asked." | `A*.nQ`, `qText`, `imgs`, `axQ`, `B360.q`; `sum-A-1366-full.png` |
| Structure, keyboard | **Pass.** One h1; four h2 sections, each a named region; the table is named "All topics"; Tab order is skip link, wordmark, Log out, Print, each with the 3 px ring. | `ax`, `tabs` |
| Responsive | **Pass on page scroll** (no horizontal page scroll at any width; the table scrolls inside `table-responsive` below 576 px), with UI-6-3. | `A*.scrollW`, `A360.wrap 336/514` |

### 2.2 Summary, print (CSS-5)

| Check | Result | Evidence |
| --- | --- | --- |
| A4 portrait, chrome hidden | **Pass.** 595×842 pt pages; no site header, Print button, skip link or toasts; white page; every text colour `#000`. | `printMedia`; `summary-A.pdf` p.1, `sum-A-printmedia-1366.png` |
| Band words kept | **Pass**, with UI-6-9: words kept, chips hidden. | `printMedia.bandWords`, `.chips: none` |
| Header repeats, rows not split | **Pass.** Six 100-character topics push the table onto page 2, and the header row repeats there. No table row or question item is split across pages in any of the 9 PDFs. | `summary-G-longtopics.pdf` p.2; `footer-test-*.pdf`, `summary-A.pdf` |
| Print footer (D6) | **Fail** (UI-6-1, UI-6-8). It repeats on every page with the title and code, but it sits inside the page's content area, so the last item on a page can run under it. | `footer-test-140.pdf` p.2–3; `summary-A.pdf` p.2–4 |

### 2.3 End modal (§7.11, D1)

| Check | Result | Evidence |
| --- | --- | --- |
| Wording and anatomy | **Pass.** Title "End this lecture?" (h2, 700); the lecture's title on its own semibold line (`dir="auto"`, wraps: 5 lines for 150 characters at 360); body "Students won't be able to vote or ask questions after this. You can still view the summary."; the dialog is named by the title and described by the body. **Keep running** (`btn-secondary`) then **End lecture** (`btn-danger`), both 44 px (49.8 at the 18.2 px live root). | `liveModal`, `dashModal360`, `liveModalAx`; `live-modal-1366.png`, `dash-modal-long-360.png` |
| Focus | **Pass**, with UI-6-6. Opening by keyboard or mouse puts focus on Keep running (3 px ring). Tab goes Keep running → End lecture → (browser chrome, one stop) → × → Keep running; Shift+Tab goes back. Focus never lands on the page behind (Bootstrap's focus trap). Escape and Keep running close the modal and return focus to the opener: live `#pc-end-open`, dashboard the clicked row's End. Keep running leaves the lecture active. | `liveTrap`, `liveReturn`, `liveKeep`, `dashTrap`, `dashReturn` |
| Dashboard name line | **Pass.** It shows the clicked lecture's title and sets the hidden `lecture_id`; opening another row updates both. | `dashModal`, `dashModal2` |
| End | **Pass.** End lecture through the live modal goes to that lecture's summary, which shows no interim alert; the database says `ended`. | `endFlow`; `end-flow-summary-1366.png` |
| Reduced motion | **Pass.** The modal and dialog transitions are `0s`. | `reducedModal` |

### 2.4 Live title row and dashboard

| Check | Result | Evidence |
| --- | --- | --- |
| End lecture placement | **Pass at 1366 with a title up to ~58 characters**: one row, title, Voters, the status line, then **End lecture** (`btn-outline-danger`, 124.6×49.8) at the right, as in the §6.3 sketch. **Fail** for longer titles (UI-6-2). | `live1366`; `live-1366x768.png` |
| Six-row budget, 1366×768, LAN, join info showing | **Pass at 738 px** with a 58-character title (722 px before: the 49.8 px button is taller than the 34 px title line, +16 px). **Fail at 777 px** with a 66- or 79-character title (UI-6-2). 1920×1080: 795 px. Bars all 830 px. | `live1366`, `titles.mjs` output; `live-title66-1366.png` |
| Ended lecture | **Pass.** The live page of an ended lecture redirects to the summary (lead and QA); `live.js` hides End when the poll reports ended. | diff |
| Dashboard End | **Pass**, with UI-6-7. **End** only on active rows, `btn-sm btn-outline-danger` 45.8×44, red text and border 5.57:1. AX name "End : <full title>" (the visually hidden suffix, as on Open live and Summary). | `dash1366`, `dashAx`; `dash-1366.png` |

### 2.5 Phase 5 fixes re-checked

| ID | Result | Evidence |
| --- | --- | --- |
| UI-5-1 | **Fixed.** Each upvote is described by its question ("Upvote. 14 votes", desc "Why does session_regenerate_id need the true argument?"). | `p5upAx` |
| UI-5-2 | **Fixed.** Live text starts at x 1021 for "▲ 14", "▲ 9" and "▲ 3"; column gap 1rem (18.2 px at the live root). | `p5live` |
| UI-5-3 | **Fixed.** "Questions (n)" and the join heading are weight 700. | `p5live.headings` |
| UI-5-4 | **Fixed.** 9 px between the open toggle and the first answered item; the point just under the ring is the wrapper, not a list item. | `p5ring`; `p5-answered-ring-open.png` |
| UI-5-5 | **Fixed.** Post stays at x 290 / 58.4 px and the upvote at x 266 / 64.9 px while pending. | `p5pending`; `p5-upvote-pending-360.png` |

## 3. Contrast

| Pair (where) | Ratio | Needs | Result |
| --- | --- | --- | --- |
| Meta line, question counts: `--pc-ink-muted` on tray | 6.27 | 4.5 | Pass |
| Table text, band word, numerals: ink on white | 15.59 | 4.5 | Pass |
| Print button: marker blue on tray | 6.68 | 4.5 | Pass |
| Interim `alert-warning`: `#5E3900` on `#FBF0DC` (theme layer) | ≥ 7 (design.md §5) | 4.5 | Pass |
| Keep running: white on `#4F5B6B` (focused: `#475260`) | 6.91 (7.6) | 4.5 | Pass |
| End lecture (modal): white on `#C2312B` | 5.57 | 4.5 | Pass |
| End lecture / End (outline): `#C2312B` on tray / on white | 5.06 / 5.57 | 4.5 | Pass |
| Modal ×: black at 50 % on white | 3.95 | 3 (non-text) | Pass |
| Band chips: red / green / amber / graphite on white | 5.57 / 5.32 / 4.24 / 3.07 | 3 (non-text, word beside) | Pass |
| Print: `#000` on white | 21 | 4.5 | Pass |

## 4. Findings

| ID | Severity | Finding | Evidence | Recommendation | Owner |
| --- | --- | --- | --- | --- | --- |
| UI-6-1 | **Medium** | **On a multi-page print the footer overlaps the content above it.** The footer is `position: fixed; bottom: 0` inside the page's content area, and nothing reserves that space, so Chrome fills each page right down to the margin and the footer prints on top of the last item. In `footer-test-140.pdf` (45 mixed-length questions), page 2's last line "and?" and page 3's "Reach the why?" are crossed by the footer rule, and the list item's bottom border prints across the footer text "Footer test 3. Code U6F003.". In `summary-A.pdf`, pages 2–4 end the same way: the item border sits between the rule and the footer text. Across the 7 multi-page PDFs, the lowest body baseline is only 17.2 pt above the footer baseline. The footer is about 16 pt tall plus the body text's descent, so they collide. A long title wraps the footer to two lines (`summary-G-longtopics.pdf`), which makes it taller and the overlap worse. | `footer-test-140.pdf` p.2–3, `summary-A.pdf` p.2–4, `summary-G-longtopics.pdf`; `pdfgap.py`: `[23.2, 18.0, 18.7]`, `[41.2, 17.2, 18.0]`, … pt | Reserve the footer's height on every page. One way: wrap the print content in a `table` whose print-only `tfoot` is an empty row of the footer's height (`tfoot` repeats per page). Another: put the footer in the bottom page margin with `@page { margin-bottom: … }` and a negative `bottom` offset (check that Chrome does not clip it). Keep the footer to one line (`white-space: nowrap; overflow: hidden; text-overflow: ellipsis`; the code stays visible if it comes first). Re-run the 45-question print. | Frontend (`style.css`, `summary.php`) |
| UI-6-2 | **Medium** | **A longer lecture title wraps End lecture onto its own row, which pushes the sixth topic row off a 1366×768 screen.** End lecture (49.8 px tall at the live root) joins the title row, so the row needs about 125 px more width. With a 66-character title ("Web Technologies Lecture 6: Sessions, Cookies and Password Hashing"), Voters and the status line stay at the right of line 1, and **End lecture drops alone to a second line at the far left**, apart from the status line it belongs with. The sixth row then ends at **777 px** (> 768). The same lecture without the button ends at 722 px. A 79-character title: 777 px (754 px before Phase 6). Even when nothing wraps (58 characters), the taller button adds 16 px (722 → 738). At 992 px the row splits the other way: Voters on line 1 at the right, the status line and End on line 2 at the left. Titles may be 150 characters, and 60–80 is ordinary ("Web Technologies Lecture N: …"). | `titles.mjs` output `[{58: 738/722}, {66: 777/722}, {79: 777/754}, {124: 810/788}]`; `title66.mjs`: End at (27, 117); `live-title66-1366.png`, `live-992x768.png`, `live-1366x768.png` | Designer decision. Either put End lecture in the site header beside Log out (the §6.3 sketch's top line), so the title row keeps its Phase 5 height, or keep it in the title row but make Voters + status + End one non-wrapping group (`flex-nowrap`, `ms-auto`) that only the title wraps around, with `align-items: center`. Then re-measure the budget with a 70-character title and state the title-length limit in §6.3 and §14, as was done for topic names. | Designer (§6.3), Frontend (`live.php`, `style.css`) |
| UI-6-3 | Low | **On a phone the summary table is hard to read.** Below 576 px the table is 514 px wide in a 336 px box. The Topic column gets about 48 px, and `text-break` splits every name mid-word ("Data / base / Conn / ectio / n", "Pass / word / Hash / ing"). Score and Band, the columns that matter, are off screen to the right, with no hint that the table scrolls. §12 keeps the key columns for tables on narrow screens. The summary is mostly read on a laptop, so the impact is limited. | `A360.cols` (Topic right edge 60, Score 368, Band 518), `wrap 336/514`; `sum-A-360-table.png`, `sum-A-360.png` | Below `md`, hide Got it / Confused / Lost with `d-none d-md-table-cell`, as the dashboard hides Created, so Topic, Votes, Score and Band fit. Give the topic column a sensible minimum width (for example `min-width: 9rem`) instead of breaking inside words. | Frontend (`summary.php`) |
| UI-6-4 | Low | **In "Re-teach first" the scores don't line up.** Name, score and band sit inline with 1rem gaps, so each score starts where its name ends: x 341 vs 240 at 1366, and the 0 and 32 are not right-aligned. With a long name the score and band trail the wrapped name ("…limit for t 50 Needs attention"). At 360, row 1 puts score and band on line 2 and row 2 puts the score on line 1. §6.6 shows a column: "Password Hashing  0  Needs attention / SQL Injection Prevention  32  Needs attention". | `A1366.reteach`; `sum-A-1366.png`, `sum-A-360.png`, `summary-G-longtopics.pdf` p.1 | Lay out each item as a grid, for example `grid-template-columns: minmax(0, 1fr) 3ch auto`, with the score right-aligned and tabular. Below `sm`, put score and band together on a second line. | Frontend (`style.css`) |
| UI-6-5 | Low | **From 992 px up the band word is larger than the numbers it labels.** The live-row rule `@media (min-width: 992px) { .pc-band { font-size: var(--pc-fs-1) } }` applies to every `.pc-band`. On the summary that means band words at 20 px / 600 next to 16 px bold scores and topic names in the table, and in "Re-teach first" the band word is the biggest text on the line. Below 992 px it is 16 px, so the summary's hierarchy changes with the window width. | `colors.band: 20px/600` vs `td 16px`; `sum-A-1366.png` vs `sum-A-800.png` | Scope the step-1 rule to the live map: `.pc-topic-row .pc-band`. | Frontend (`style.css`) |
| UI-6-6 | Low | **The modal's close button (×) is a 32×32 px target.** That is 36.4 px at the 1366 live root and 32 px elsewhere, below the 44×44 §11 target that every other control in the project meets. | `modal360.close`, `dashModal.close: 32x32`; `live-modal-360.png` | In the theme layer, give `.btn-close` a 44 px box (for example `--bs-btn-close-padding-x/y` plus `min-width/min-height: 44px`), as `.btn` already has. | Frontend (`style.css` theme layer) |
| UI-6-7 | Low | **On the dashboard, End wraps under Open live / Summary even on a wide screen.** At 1366 the actions cell wraps, so End sits alone on a second line and active rows are 113 px tall against 65 px for ended rows (the Created date also wraps to "1 Dec / 2026"). The table looks ragged, and the danger action sits under Summary rather than in the row. | `dash-1366.png` | Keep the actions on one line from `md`: `flex-nowrap` on the actions container, or `text-nowrap` with `width: 1%` on the cell. | Frontend (`dashboard.php`) |
| UI-6-8 | Low | **The print footer's text is 9 pt (12 px), below the type scale's 12.8 px floor** (§4.2 step −1, "never smaller"). | `printMedia.pf.fs: 12px` | Use `var(--pc-fs-fine)` (0.8rem) or 10 pt. | Frontend (`style.css`) |
| UI-6-9 | Low | **Three places where the docs and the build disagree:** (a) §7.8 says the band chip appears "in the live row, the summary **and the print view**", but print hides it; the §6.6 print notes (black only, words kept) make hiding the sensible choice. (b) §6.6 / D3 give the interim header as "Started 10:00, still running"; the page says "Started 1 Dec 2026, 21:58, still running". (c) §6.6's sketch has no Band column; the build adds one (which helps). | `printMedia.chips: none`; `B360.meta`; `sum-A-1366.png` | Designer: update §7.8 (no chip in print), §6.6 (the interim line with the date, matching D5's format) and the §6.6 sketch (Band column). No code change. | Designer (design.md) |

**Counts:** Critical 0 · High 0 · Medium 2 · Low 7.

## 5. design.md §14 checklist

| Item | Result | How checked |
| --- | --- | --- |
| **Visual hierarchy:** primary found in 2 s | Summary: Pass (the overall numeral and "Re-teach first" lead), with UI-6-5. Live: **Fail** for titles over ~60 characters (UI-6-2). | Screenshots at all widths; title-length runs |
| Exactly one `btn-primary` per view | Pass | Summary 0 (Print is an outline button); dashboard 1 (New lecture); modal: secondary + danger. |
| **Typography:** §4.2 steps only, nothing below 12.8 px | **Fail** (UI-6-8) | Summary: 16, 20, 25, 31 px; print footer 12 px. |
| Measure, sentence case, no all-caps | Pass | Question text `max-width: 65ch`; only the code is mono or uppercase. |
| Numerals tabular and aligned | Table: Pass. Re-teach: **Fail** (UI-6-4) | `cols` (one right edge per column), `tabular-nums` on every number cell |
| **Spacing:** Bootstrap spacers only | Pass | `mb-2/3/4/5`, `gap-3`, `column-gap-4`, `.25rem`, `1rem`, `1.5rem`. |
| Left-aligned; edges line up | Pass, with UI-6-4 and UI-6-7 | Summary sections share the container's left edge. |
| **Responsive:** 360/576/768/992/1400, no horizontal scroll | Pass on page scroll; with UI-6-3 | Summary 360, 576, 800, 1366, 1920; live 360, 800, 992, 1280, 1366, 1920; dashboard 360, 1366. |
| Votes stacked below 576 | N/A | No vote controls changed. |
| Live page at projector distance (§11) | **Not done** | Budget measured instead (UI-6-2). |
| **Accessibility:** keyboard, focus visible, not hidden | Pass, with UI-6-6 | Summary Tab pass; modal focus on open, trap, Escape and return on both pages. |
| Contrast of new colour use | Pass | §3 |
| Screen-reader names | Pass | Dialog named "End this lecture?" and described by the body; dashboard End named "End : <title>"; table and row headers; "n upvotes". No screen reader run. |
| Reduced motion | Pass | Modal transitions 0s; nothing animates on the summary. |
| **Consistency:** §10 wording, actions keep their names | Pass, with UI-6-9 (b) | "End lecture" / "End this lecture?" / "Keep running"; "Overall comprehension", "Re-teach first", "All topics", "Unanswered questions (n)", "Answered n. Hidden n.", "No data", "No topic has votes yet.", "No questions were asked.", "Showing the 50 most upvoted.", the interim alert. |
| Radii and borders §4.4 | Pass | Modal 8 px, buttons 6 px, table on board with `--pc-rule`, no shadows except the modal. |
| **Interaction:** every request shows a pending state | N/A | End is a plain form post that redirects, as §10 specifies (no toast). |
| Every §8 error path triggered | Partly | Summary empty and interim states; End success and Keep running. 403 / CSRF on end and the non-owner summary are covered by QA and Security (not re-run). |
| Polling doesn't move focus or scroll | Pass | The live poll kept focus on the End button and in the modal across polls (focus checks above ran while the page polled). |
| **Print (§6.6, CSS-5)** | **Fail** (UI-6-1) | Chrome hidden, black text, band words, header repeat, rows unsplit all pass; the footer overlaps. |
| **Template check** (§13) | Pass | No icons (×, ▲ only), no gradients, no shadows on surfaces, no `.text-secondary`, no "Submit". |
