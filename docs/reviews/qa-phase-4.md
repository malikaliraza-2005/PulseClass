# QA report: Phase 4 (P4-10, with the P4-7 integration log)

Date: 2026-12-01 · Tester: QA Tester agent · Branch: `phase-4/core-loop` · Commit under test: `2d74e3b` ("Phase 4: voting and the live Confusion Map"). The working tree had no changes to tracked files; the only untracked files were the other reviewers' `code-phase-4.md` and `security-phase-4.md`. · Scope: TC-05, TC-06 (simulated; the real phone part is the owner's, D5), TC-07, TC-08, TC-15, TC-01 step 5 (API part), TC-13 step 2, NFR-1, the reconnect status and toast, PHP notices and console errors.

**Environment:** XAMPP 8.2.12 on Windows 11: Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32. The app is served through the junction `C:\xampp\htdocs\pulseclass` → repo `pulseclass/`. Every browser case used the LAN address `http://192.168.1.9/pulseclass/`.
- **Browser:** one headless Chrome, driven over CDP. Each actor ran in its own **isolated browser context** (separate cookie jar): the demo instructor, a student (360 × 780 mobile emulation), a second instructor, and an anonymous visitor. The scripts are `qa4_flow.mjs` (port 9344, all cases) and `qa4_tc06.mjs` (port 9345, the clean TC-06 re-run), in the session scratchpad `qa4/` folder. Background-timer throttling was turned off so the hidden tabs poll at the real rate.
- **Timing:** both contexts run in the same Chrome process, so their `Date.now()` share one clock. The vote response time is the moment the student's **Lost** button gets `aria-pressed="true"` (only a successful response sets it). The live time is the moment the instructor row has `data-band="attention"`, score text `0` and "Needs attention", caught by a `MutationObserver`.
- No app code was changed.

**Not applicable (Phase 4 D3):** the `questions` and `answered` lists of `get_live_stats` are empty until Phase 5, and there is no questions panel yet.

**Result: 13 Pass, 0 Fail, 1 Pending (owner: TC-06 on a real phone).** No Critical, High or Medium findings. Three Info observations (§2).

## 1. Results

| # | Case | Steps | Expected | Actual | Result |
| --- | --- | --- | --- | --- | --- |
| 1 | TC-05: scoring on the live page | Browser (demo): create "QA4 scoring lecture" with 4 topics (lecture 40, topics 95–98). SQL: insert 59 `feedback` rows with distinct random 64-hex tokens: 22/7/1, 4/10/14, 0/0/1, 0/0/0. No other votes. Wait 3.2 s on `live.php` | 85 Good (green), 32 Needs attention (red, breathing), 0 Needs attention, grey "No votes yet" | DB check: 22/7/1 (30 tokens), 4/10/14 (28), 0/0/1 (1), none. Rows: **85 "Good"**, bar 85 %, `rgb(31,122,77)` = `--pc-good`, no animation. **32 "Needs attention"**, bar 32 % `rgb(194,49,43)` = `--pc-attention`, `animation: pc-breathe 2.4s infinite`. **0 "Needs attention"**, bar 0 %, red border, breathing. **"–" "No votes yet"**, full-width bar `rgb(138,148,163)` = `--pc-none`, no `aria-valuenow`, `aria-valuetext="No votes yet"`. Counts lines: "22 got it, 7 confused, 1 lost (30 votes)" … "0 got it, 0 confused, 1 lost (1 vote)", empty for the 0-vote topic. Breakdown strips 73.3/23.3/3.3 %, 14.3/35.7/50 %, 0/0/100 %. Row `aria-label`s, e.g. "QA4 T2 4/10/14, score 32, needs attention". "Voters: 59". Screenshot `run1/tc05-live.png`. | Pass |
| 2 | TC-05: `get_live_stats` JSON | `fetch` from the live page | Values per api.md §2.5 | 200, `application/json; charset=utf-8`, `X-Robots-Tag: noindex`. `topics`: `{total_votes:30, score:85, band:"good", breakdown:{22,7,1}}`, `{28, 32, "attention", {4,10,14}}`, `{1, 0, "attention", {0,0,1}}`, `{0, null, "none", {0,0,0}}`. `active_voters: 59`, `lecture.status: "active"`, `questions: []`, `answered: []` (D3). | Pass |
| 3 | CSS-3 reduced motion | CDP: emulate `prefers-reduced-motion: reduce` on the same page | No breathing; a static tint instead | Every row `animation: none`. The two attention rows get a static `rgba(194,49,43,0.1)` background; the others are transparent. | Pass |
| 4 | TC-06 (simulated, D5): vote → projector ≤ 3 s | Context A: demo on `live.php?lecture_id=1`. Context B: student joins `K7QM3X`. For each trial: delete the student's own vote, wait until the row is grey, reload `join.php` (nothing pressed), wait a random 0–2.5 s, click **Lost** on that topic. 10 trials over the 3 topics. Run 2 (`qa4_tc06.mjs`) discards any trial where another vote lands on the topic | The row changes from grey to 0 / "Needs attention" within 3 s | **Run 2: 10 valid trials, 0 discarded.** Vote response → live row: **max 2,208 ms**, median 820.5 ms, min 350 ms (505, 1864, 1593, 2060, 841, 800, 777, 2208, 446, 350). Click → live row max 2,242 ms. Click → vote response max 77 ms. Every row ended as "attention 0 Needs attention \| 0 got it, 0 confused, 1 lost (1 vote)" with a red left border. The theoretical worst case is one poll period (2.5 s, D1) plus one `get_live_stats` round trip (≤ 55 ms, #11), about 2.56 s. Run 1 (`qa4_flow.mjs`): 9 valid trials, max 2,496 ms; one trial was spoiled by another reviewer's vote on the same topic (QA-4-1). | Pass (simulated) |
| 5 | TC-06 on a real phone | Owner, per §3 | ≤ 3 s | Not run: it needs the owner's phone (D5). | **Pending (owner)** |
| 6 | TC-07: re-vote | Student, lecture 1, topic 1 (no other votes): click **Lost**, read `get_live_stats`; click **Got It**, read it again; wait one poll; reload `join.php`. SQL: rows for that token and topic | `total_votes` unchanged, breakdown moves; "Got It" highlighted after reload; 1 row | After Lost: `total_votes 1`, `{0,0,1}`, score 0, attention; the Lost button `aria-pressed="true"` + `.active`, its "✓" visible (`display:inline`), the others hidden. After Got It: **`total_votes 1`**, `{1,0,0}`, score 100, good. The live row followed: "100 Good", "1 got it, 0 confused, 0 lost (1 vote)". After the reload: **`understood=true(active)`**, the other two `false` (D2, restored from the server). Same voter token in the session before and after. SQL: **1 row** (`understood`) for that token and topic, 1 row for the topic in total. Screenshot `run1/tc07-student-reload.png`. | Pass |
| 7 | TC-08: cross-lecture topic | Student joined to lecture 1: POST `{lecture_id:1, topic_id:98}` (a topic of lecture 40). Extras: `topic_id:999999`; `lecture_id:40` (not joined); level `meh`; GET | 404 `NOT_FOUND`, no row written | **404 `NOT_FOUND`** "That topic is not part of this lecture." Extras: 404 `NOT_FOUND`; 403 `NOT_JOINED`; 400 `INVALID_INPUT`; 405 `METHOD_NOT_ALLOWED`. All JSON with `noindex`. `feedback` row count unchanged (+0), and topic 98 still has 0 rows. | Pass |
| 8 | TC-15: never joined | A fresh context that only opened `index.php`: POST `submit_feedback` `{lecture_id:1, topic_id:1, understanding_level:"lost"}` | 403 `NOT_JOINED` | **403 `NOT_JOINED`**, JSON, `noindex`. +0 rows. | Pass |
| 9 | TC-01 step 5 (API part) | Demo: open `live.php` in tab 1; log out from tab 2 (same cookies) via the navbar **Log out** form; in tab 2 press Back, then reload; `fetch` `get_live_stats.php?lecture_id=1`. Also a context that never logged in | Login page; JSON 401 `UNAUTHENTICATED` | Logout → `login.php`. Back + reload → `login.php`. `fetch` → **401 `UNAUTHENTICATED`** "Please log in again.", `application/json`, `noindex`. The anonymous context: the same 401, and `live.php` → 302 `login.php`. The open live tab's next poll got 401 and `api.js` sent it to `login.php` (FR-5.1 AC2). | Pass |
| 10 | TC-13 step 2: another instructor | Register `qa4.other@example.test` in its own context, log in. Open `live.php?lecture_id=1`; `fetch` `get_live_stats` for lectures 1 and 40; extras 999999 and `abc` | 403 page / 403 `FORBIDDEN` | `live.php`: **HTTP 403**, title "Not your lecture \| PulseClass", h1 "Not your lecture", `noindex,nofollow`, no topic rows. API, lecture 1: **403 `FORBIDDEN`** "This lecture belongs to another instructor."; lecture 40: the same. 999999: 404 `NOT_FOUND`; `abc`: 400 `INVALID_INPUT`. | Pass |
| 11 | NFR-1: `get_live_stats` < 300 ms | From the logged-in live page, 20 sequential `fetch` calls (100 ms apart) for lecture 40 (4 topics, 59 votes) and 20 for lecture 1, while **5 more live pages** (same instructor) polled every 2.5 s | Under 300 ms | Lecture 40: **median 36.5 ms, max 52.9 ms** (min 25.4; server time to first byte median 31.5, max 43.9). Lecture 1: **median 36.0 ms, max 54.4 ms** (TTFB median 27.6, max 48.1). All 40 were 200. Measured on the server machine over its LAN address, not from 5 Wi-Fi devices; see §3 for the owner's DevTools check. | Pass |
| 12 | Reconnect status and toast (FR-5.1 AC3, D4) | Live page, lecture 40. CDP: network offline for about 8 s (3 failed polls), then online | "Reconnecting…" and one toast; recovers | Offline: "Reconnecting…" after 2.1 s, `.pc-status-lost` (red, bold), the screen-reader text "Reconnecting…", **exactly one** toast "Connection lost, retrying…" after 3 failed polls. The last scores stayed on screen. Online: "Updated 07:09:44" after 1.4 s, the screen-reader text "Connected", and one "Reconnected" toast. Screenshot `run1/reconnect-offline.png`. | Pass |
| 13 | No PHP notices or warnings | `error.log` size before and after both runs | No new `PHP Notice/Warning/Deprecated/Fatal` lines | **50,321 bytes before and after**: no lines at all were added. | Pass |
| 14 | No console errors | CDP on every page in every context: `console.error/warning/assert`, uncaught exceptions, `Log` errors, failed requests, responses ≥ 400 | None, except the deliberate ones | 0 JS console messages and 0 exceptions in either run. The only `Log` entries were Chrome's own "Failed to load resource" lines for the **deliberate** 4xx calls (#7–#10) and the `ERR_INTERNET_DISCONNECTED` lines during the offline test (#12). In run 1, two of them (the live tab's 401 just after the logout in #9) were logged under the "unexpected" bucket because the script flagged the step a moment too late; they are the expected FR-5.1 AC2 401. Run 2: `problems: []`. | Pass |

Also checked on the way (not a TC): the student page at 360 px had no horizontal scroll, every vote button was 48 px tall, and the page source contained no 64-hex string (the voter token stayed in the session file only).

### P4-7 integration log

| Step | Result |
| --- | --- |
| `join.php` → `student.js` → `submit_feedback.php` → DB | Works. A click shows the spinner, a 200 sets `aria-pressed` and the "✓", and a re-vote updates the same row (#6). Vote response time 29–77 ms. |
| DB → `get_live_stats.php` → `live.js` → Confusion Map | Works. Scores, bands, bars, breakdown strips, counts and "Voters: N" match the API exactly (#1, #2); JS computes nothing (the values come from the JSON). |
| Two sessions at once (instructor + student, separate cookie jars) | Works; the instructor poll does not block the student's vote (`session_write_close()`, NFR-9). 10/10 TC-06 trials ≤ 2.21 s. |
| Error paths across the boundary | 401 → login redirect; 403/404/400/405/`NOT_JOINED` all come back as the JSON envelope with the right code (#7–#10). |
| Network loss | One toast, status line and recovery as designed (#12). |
| Real devices on the LAN (2 or more) | **Pending (owner):** see §3. Everything above ran on this laptop against its LAN address. |

## 2. Findings and observations

| ID | Severity | Finding | Reproduction | Evidence | Owner |
| --- | --- | --- | --- | --- | --- |
| QA-4-1 | Info | **Shared seed lecture during concurrent reviews.** Another reviewer was voting on lecture 1 (`K7QM3X`) while QA ran. Run 1 found 2 "confused" votes on topic 1 and later 1 "got it" vote on topic 2 that were not QA's. One TC-06 trial was spoiled by it, and **QA's run-1 clean-up (`DELETE … WHERE topic_id IN (1,2,3)`) also removed those 3 rows**, which may have affected that reviewer's run. Run 2 deleted only QA's own token's rows. Not an app defect. | Run reviews in parallel on lecture 1. | `run1/report.json` → `tc06.before`, trial 5. | Lead Developer: give each concurrent reviewer its own lecture, or tell the reviewer whose 3 rows went missing. |
| QA-4-2 | Info | **The bar tracks are not the same length across rows.** Each track ends where the band word starts, and "Needs attention", "Good" and "No votes yet" differ in width, so the right ends of the bars do not line up (for example the "No votes yet" track is about 55 px shorter than the "Good" one). Scores still read correctly, because every bar shows its number and label. | Open the TC-05 lecture on a desktop. | `run1/tc05-live.png` | UI Reviewer (P4-9): a fixed-width band-word column would align them. |
| QA-4-3 | Info | **The bar colour fades for 300 ms after a band change** (`background-color 300ms linear`, CSS-2). Right after a grey → red change, the bar is briefly a blend (`rgb(144,137,150)`). It was 0 % wide in TC-06, so nothing visible changed, and the left border, score and label switch at once. As designed. | TC-06. | `run1/report.json`, trial 1. | None. |

## 3. TC-06 and NFR-1 on a real phone: instructions for the owner (pending)

1. Make sure XAMPP's Apache and MySQL are running, and the laptop and the phone are on the same Wi-Fi. The laptop's address is `192.168.1.9`; check it with `ipconfig` if the network changed.
2. Clear any old votes on the seed lecture so every topic starts grey. In a terminal: `C:\xampp\mysql\bin\mysql -uroot pulse_class_db -e "DELETE FROM feedback WHERE topic_id IN (SELECT id FROM topics WHERE lecture_id = 1)"`. (Or pick a topic that shows "No votes yet" on the live page.)
3. On the laptop, open **`http://192.168.1.9/pulseclass/instructor/login.php`** (the IP, not `localhost`) and log in as `demo@pulseclass.test` / `Demo@1234`. Open **Open live** for lecture `K7QM3X`. Put it on the projector if you have one.
4. Check that the status beside the title says "Updated hh:mm:ss" and the seconds change about every 2–3 s, and that the topic you will use shows a grey full-width bar, "–" and "No votes yet".
5. Press **F12**, open the **Network** tab, and type `get_live_stats` in the filter box.
6. On the phone (Wi-Fi on, mobile data off), scan the QR code or open `http://192.168.1.9/pulseclass/` and type `K7QM3X`, then **Join**.
7. Get ready to time it: a second person with a stopwatch, or record the laptop screen and the phone together with another phone's camera.
8. On the phone, tap **Lost** on the grey topic. Start the stopwatch when the button turns pressed (shows "✓ Lost").
9. **Pass (TC-06):** within **3 s or less**, the laptop row turns from grey to red with the score **0** and **"Needs attention"**, the counts line reads "0 got it, 0 confused, 1 lost (1 vote)", and the row starts its slow red tint pulse. "Voters" goes up by 1.
10. To repeat it, tap **Got It** on the phone (the row turns 100 Good), then run step 2 again, reload the phone page (nothing should be pressed), and tap **Lost** again. Try 3–5 times; every result must be 3 s or less.
11. **NFR-1:** in the Network tab, click a few `get_live_stats.php` rows and read **Time** (or the **Timing** sub-tab "Waiting for server response"). Each must be **under 300 ms**. If you can, have 5 or more phones joined while you read it.
12. If the phone cannot load the page, it is the network, not the app (see the Phase 3 report, §3 step 8, about the Public profile and client isolation).
13. Report the result: pass or fail, the slowest time you saw, the phone model and browser, and the slowest `get_live_stats` time. Then the Gate 4 line "A phone vote appears on the projector within 3 s or less (TC-06)" can be ticked.

## 4. Gate 4 checklist (QA's part)

| Criterion | Status | Evidence |
| --- | --- | --- |
| A phone vote appears on the projector within 3 s or less (TC-06) | **Pass (simulated)**: 10/10 trials, max 2,208 ms from the vote response. **Real phone: pending (owner).** | #4, #5, §3 |
| The scores match the worked examples exactly (TC-05) | **Pass**: 85, 32, 0 and "No votes yet", in the page and the JSON | #1, #2 |
| A re-vote never duplicates (TC-07); cross-lecture and not-joined requests are rejected (TC-08, TC-15) | **Pass** | #6, #7, #8 |
| `get_live_stats` takes under 300 ms | **Pass** on the server machine (max 54.4 ms over 40 calls). The DevTools check from a LAN device is in §3 step 11. | #11 |
| No open Critical or High findings | **Pass for QA** (3 Info). The Code, Security and UI reviews are separate. | §2 |

## 5. Clean-up

- **Lectures:** QA created lecture 40 ("QA4 scoring lecture", `93XBZ4`) with topics 95–98 and 59 inserted `feedback` rows. All were deleted.
- **Instructors:** `qa4.other@example.test` (id 35) was registered for TC-13 and deleted. It owned no lectures.
- **Lecture 1:** its status was never changed (`active`, `ended_at` NULL, topics 1–3). All QA votes on it were deleted; it has 0 `feedback` rows, as at the start. See QA-4-1 for the 3 rows from another reviewer that run 1 also removed.
- **Final state:** the only instructor is the demo account. Lecture 41 ("Web Technologies Lecture 6: Sessions and Security", `N9UZFS`) and its votes belong to another agent's concurrent run and were left alone.
- **Files:** nothing was added to `pulseclass/`. The scratch evidence is in the session scratchpad `qa4/` folder: `qa4_flow.mjs`, `qa4_tc06.mjs`, `run1/report.json` (all cases), `run2/report.json` (TC-06 re-run) and 6 screenshots.
