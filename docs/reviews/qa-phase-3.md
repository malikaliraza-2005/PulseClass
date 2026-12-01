# QA report: Phase 3 (P3-10)

Date: 2026-12-01 · Tester: QA Tester agent · Branch: `phase-3/create-and-join` · Commit under test: `f033079` ("Phase 3: create lecture, live join panel with QR, student code entry and join"). The working tree had no changes to tracked files; the only untracked files were the other reviewers' `code-phase-3.md` and `security-phase-3.md`. · Scope: TC-02, TC-03 steps 1–2 (step 3 is pending the owner), TC-04 steps 1–2, the `?error=ended` path, voter-token secrecy and reuse, dashboard order, 360 px layout, PHP notices and console errors.

**Environment:** XAMPP 8.2.12 on Windows 11: Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32. The app is served through the junction `C:\xampp\htdocs\pulseclass` → repo `pulseclass/`, at `http://localhost/pulseclass/` and `http://192.168.1.9/pulseclass/`.
- **Browser:** headless Chrome, driven over CDP with a fresh profile. The scripts are `qa3_flow.mjs` (port 9334) and `qa3_extra.mjs` (port 9335), both adapted from `qa2_flow.mjs`.
- **HTTP-level cases:** curl.
- **QR check:** the QR images were decoded with `zxing-cpp`, installed into the session scratchpad only. It is test tooling and is not part of the app.
- No app code was changed.

**Not applicable (Phase 3 D1–D3):**
- `summary.php` returns 404 until Phase 6.
- `join.php` shows topic names only (D3).
- TC-04 step 3 belongs to S8. Its redirect path (`?error=ended`) was still checked, using a test lecture set to `ended` in SQL.

**Result: 21 Pass, 1 Partial, 0 Fail, 1 Pending (owner).** No Critical, High or Medium findings. One Low finding and two Info observations (§2).

## 1. Results

| # | Case | Steps | Expected | Actual | Result |
| --- | --- | --- | --- | --- | --- |
| 1 | Create form controls (FR-1.4 AC2) | Browser: open `create.php`, then click **Add topic** 4 times | 3 rows to start, with Remove disabled; at 6 rows Add topic is disabled and the helper text changes | Start: 3 rows, all 3 Remove buttons disabled (with a `title`), Add topic enabled, focus on `#title`. After 4 clicks: 6 rows, Add topic disabled, Remove enabled, helper "That's the maximum of 6 topics." | Pass |
| 2 | TC-02 step 1: two topics | Browser: fill a title and 3 topics, delete the third `.pc-topic-field` row in DevTools, click **Create lecture**. curl: POST with 2 `topics[]`, with none, and with a scalar `topics=abc` | Rejected with `is-invalid` messages; no DB rows | The POST was sent and the form came back (200, `create.php`). Summary alert "Topics: Add 3 to 6 topics." (focused, links to `#topic-1`). The list message "Add 3 to 6 topics." is shown under the list. The form is padded back to 3 rows (Alpha, Beta, empty). **No field has `is-invalid`** (QA-3-1). No lecture titled "QA3 two topics" and no topics were added. curl: all three variants give the same result. | **Partial** (rejected and no rows added; no `is-invalid`, see QA-3-1) |
| 3 | TC-02 step 2: "PDO" and "pdo", with JS | Browser: topics `PDO`, `pdo`, `MySQL`, then **Create lecture** | Rejected with `is-invalid` | No request was sent. `#topic-2` has `is-invalid`, `aria-invalid="true"` and "This topic is already in the list.", and has focus. | Pass |
| 4 | TC-02 step 2: server side | Browser: the same form submitted with `form.submit()`, which skips the JS check. curl: `PDO`/`pdo`/`MySQL`, and `PDO`/`  Pdo `/`MySQL` | Rejected by PHP with `is-invalid`; no DB rows | Re-rendered with `#topic-2` `is-invalid` + `aria-invalid="true"` and "This topic is already in the list.". The summary alert links to `#topic-2`. The values are kept. No "QA3 duplicates" lecture and no `PDO`/`pdo` topic rows. curl: the same for both variants (the trimmed, mixed-case one too). | Pass |
| 5 | TC-02 step 3: seven topics | Browser: fill 6 rows, clone a 7th row (`T7`) in DevTools, submit. curl: 7 `topics[]` | Rejected with `is-invalid` messages; no DB rows | Re-rendered with all 7 values kept. Summary "Topics: Add 3 to 6 topics." plus the list message. Add topic is disabled. **No field has `is-invalid`** (QA-3-1). No "QA3 seven topics" lecture and no `T7` topic. | **Partial**, counted with #2 (same finding) |
| 6 | TC-02 step 4: valid lecture, 4 topics | Browser: title "QA3 Browser lecture A". Topics entered out of alphabetical order: "Zeta: intro to PDO", "Alpha: prepared statements", "Mid: sessions & cookies", "Beta: XSS \<b\>escape\</b\>" | Live page with a 6-character PIN from `ABCDEFGHJKMNPQRSTUVWXYZ23456789`; topics in the order entered | Redirected to `live.php?lecture_id=24` (FR-1.4 AC5). PIN `JDD6AX` (a first run gave `54S2YS`). Heading "Join with code JDD6AX". PIN `aria-label="Code J D D 6 A X"`. The 4 topic rows are in the order entered (DB ids 56–59, `ORDER BY id`). Each row is `data-band="none"` with "No votes yet". The HTML in the topic name shows as text, not markup. All lecture codes in the DB at the time (9 rows, including other agents' lectures) match `^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}$`. | Pass |
| 7 | CSRF and access on create and live | curl: POST `create.php` with no `csrf`. Logged out: GET `create.php` and `live.php`. Logged in as demo: `live.php` for another instructor's lecture (a temporary instructor and lecture made in SQL, then deleted), a missing id, `abc`, no id, and `lecture_id[]=1` | 403; redirect to login; 403 for not-owner; 404 for the rest | No CSRF: 403. Logged out: both 302 → `login.php`. Not the owner: 403 "Not your lecture", `noindex,nofollow`. Missing, `abc`, no id and array: 404 "Lecture not found". | Pass |
| 8 | TC-03 step 1: live page via localhost | Browser: `http://localhost/pulseclass/instructor/live.php?lecture_id=24` | The localhost warning alert | `alert-warning`: "Phones can't reach localhost. Open this page using your laptop's network address, for example http://192.168.1.20/pulseclass/." (design.md §10, D1). The join URL is `http://localhost/pulseclass/join.php?code=JDD6AX`. The QR renders: canvas 192×192 with 19,210 dark and 17,654 light pixels, and `<img>` 192×192 `data:image/png` with alt "QR code for the join link". It decodes to `http://localhost/pulseclass/join.php?code=JDD6AX`. curl with Host `127.0.0.1`, `[::1]`, `localhost:80` and `LocalHost`: the warning shows for all of them. | Pass |
| 9 | TC-03 step 2: live page via the LAN IP | Browser: log in at `http://192.168.1.9/pulseclass/`, open the same live page | No warning; URL and QR use 192.168.1.9 | No `alert-warning`. URL text and `data-join-url` are `http://192.168.1.9/pulseclass/join.php?code=JDD6AX`. Canvas 192×192 (18,295 dark, 18,569 light pixels); `<img>` 192×192. **The QR image decodes to `http://192.168.1.9/pulseclass/join.php?code=JDD6AX`.** Opening that URL in a clean student session joined lecture 24 and showed its 4 topics. | Pass |
| 10 | TC-03 step 3: real phone scan | Owner's phone on the same Wi-Fi (D4) | The phone opens `join.php` for that lecture | Not run: it needs the owner's phone. Instructions are in §3. The pre-checks pass: the Wi-Fi profile is **Public**, and Windows Firewall has 4 enabled inbound **Allow** rules "Apache HTTP Server" for the Public profile (read-only check). The LAN URL answers 200 from this machine. | **Pending (owner)** |
| 11 | Hide/Show join info, and live at 360 px | Browser: load live at 360 × 780, then click the toggle | Below `lg` the panel starts collapsed (design.md §6.3); no horizontal scroll | Fresh load at 360 px: collapsed, "Join with code JDD6AX" + **Show join info**, `aria-expanded="false"`. After a click: **Hide join info**, `aria-expanded="true"`, and the QR renders at 192×192. No overflow in either state. | Pass |
| 12 | TC-04 step 1: `ZZZZZZ` | Browser (no cookies, 360 px): type `ZZZZZZ` on `index.php`, click **Join** | "No session found with that PIN." | → `index.php?error=invalid_code`. `alert-danger` "No session found with that PIN. Check the code on the screen."; the input has `is-invalid`. | Pass |
| 13 | TC-04 step 2: valid PIN in lowercase | Browser: type `jdd6ax` | Joins | → `join.php?code=jdd6ax`. h1 "QA3 Browser lecture A", "You're anonymous. Code JDD6AX". The 4 topic names are in order, with no buttons (D3). `noindex,nofollow`. Typing ` JDD6AX ` with spaces also joins. | Pass |
| 14 | Client-side PIN check | Browser: type `ab1`, then submit | Field message, no request | `is-invalid`, "The code has 6 letters and numbers."; stayed on `index.php`. | Pass |
| 15 | `join.php` input edge cases | curl: `ZZZZZZ`, 5 characters, 7 characters, `JDD-AX`, `code[]=…`, no code, ` jdd6ax ` | Bad codes → `?error=invalid_code`; padded lowercase joins | All bad ones: 302 `index.php?error=invalid_code`, with no warnings. The padded lowercase code: 200. See QA-3-2 for `%00`. | Pass |
| 16 | `?error=ended` path | SQL: set test lecture 25 (`MEACPB`) to `ended`. Browser: type its PIN; also open `join.php?code=MEACPB` directly. curl: the same; `index.php?error=bogus` | "That session has ended."; unknown keys show nothing | Both → `index.php?error=ended` with "That session has ended." curl: 302 to the same URL. `?error=bogus`: no alert. Instructor `live.php?lecture_id=25` → 302 `summary.php?lecture_id=25` (FR-1.6 AC5), which then 404s as expected (D1). | Pass |
| 17 | No voter token in `join.php` source (SEC-7, ADR-0002) | Browser: fetch the raw HTML of `join.php` as served, plus `outerHTML` and the cookies. curl: raw HTML with a cookie jar. Read `sess_<id>` in the app's session directory (`%TEMP%\pulseclass_sessions`) | No 64-hex string in the page; the session holds `voter_tokens` | Page source: **0** matches of `[0-9a-f]{64}`, and no `csrf` meta or field for a student. Not in the DOM, not in any cookie. The session file holds only `voter_tokens\|a:1:{i:24;s:64:"68c9a8…"}` (curl run: `c4406d…`). `<body>` data holds only `api-base`, `lecture-id` and `lecture-code`. | Pass |
| 18 | Rejoining keeps the token | Browser: rejoin by typing ` JDD6AX `, then by the direct link; then join a second lecture | Same token for the same lecture; a separate token per lecture | Same cookie and the same token (`68c9a8…`), still 1 token in the session. After joining lecture 25: `voter_tokens\|a:2:{i:24;…"68c9a8…";i:25;…"c0241a…";}`. | Pass |
| 19 | Dashboard order | Browser: create lecture B about 1 s after A, then open the dashboard | Newest first | Rows: B (`MEACPB`), A (`JDD6AX`), then the run-1 lectures B (`YD84KG`, Ended) and A (`54S2YS`), then the seed `K7QM3X`. Strictly newest first. | Pass |
| 20 | 360 px, no horizontal scroll (NFR-5) | Browser at 360 × 780 (mobile): `index.php`, `join.php`, `create.php`, `live.php` (collapsed and expanded), each both re-laid-out and freshly loaded | `scrollWidth` ≤ the viewport | `none` on every page and state. | Pass |
| 21 | No PHP notices or warnings | `error.log` was 49,975 bytes at the start. See the notes below the table | 0 PHP notice or warning lines | 0 `PHP Notice/Warning/Deprecated/Fatal` lines. | Pass |
| 22 | No console errors | CDP: `Runtime.consoleAPICalled` (error, warning, assert), `Runtime.exceptionThrown`, `Log.entryAdded`, failed requests and any sub-resource ≥ 400. Both scripts, 40 document loads | None | `problems: []` in both runs. | Pass |
| 23 | Junk Host header | curl: `Host: evil<x>` on `live.php` | Rejected | 400 from Apache, before PHP runs. | Pass |

**Notes on #21 (error log):**
- During the run the log grew once, to 50,148 bytes. The new line was a single `summary.php … not found` at 06:19:01 from `::1`. QA's browser runs did not request `summary.php` (see the navigation log in `report.json`), so this is most likely the Security or Code Reviewer's concurrent run. It is an expected D1 404 either way.
- After every QA case the log was still 50,148 bytes.
- One deliberate request for `summary.php` then added one line, which proves the log is live (50,321 bytes).

## 2. Findings and observations

| ID | Severity | Finding | Reproduction | Evidence | Owner |
| --- | --- | --- | --- | --- | --- |
| QA-3-1 | Low | **A topic-count error marks no field `is-invalid`.** TC-02 steps 1 and 3 expect "rejected with `is-invalid` messages". For a duplicate or empty row, the row gets `is-invalid`. For the wrong number of rows (2 or 7), PHP sets only `$errors['topics']`, which is shown as plain red text in `#topics-feedback` (`.pc-field-error`) and in the summary alert. No input gets `is-invalid` or `aria-invalid`. In the 2-topic case the padded empty third row is not marked either. The rejection itself works: nothing is saved, the summary is focused, and the fieldset's `aria-describedby` includes `topics-feedback`, so this is about the TC's wording and visual consistency, not data. | Browser: delete a row in DevTools so 2 remain, then **Create lecture**. Or curl: POST 2 or 7 `topics[]`. | `invalid: []`, `topicsFeedback: "Add 3 to 6 topics."`, summary `Topics: Add 3 to 6 topics. -> #topic-1` (#2, #5; screenshots `02-…`, `05-…`). | Owner to decide: either the Backend/Frontend Developer marks the rows (for example the empty padded row, or the first row for 7) `is-invalid`, or `docs/testing.md` TC-02 is reworded to accept a list-level message for steps 1 and 3. |
| QA-3-2 | Info | **`trim()` also strips NUL and other control characters from the PIN.** `join.php?code=K7QM3X%00` joins K7QM3X. This is harmless, because the result must still match `^[A-Z0-9]{6}$` and is looked up with a prepared statement. It is noted only because the comment says "surrounding spaces". | curl `join.php?code=K7QM3X%00` | 200, the seed lecture's page. | None needed. The Backend Developer may note it. |
| QA-3-3 | Info | **The localhost warning gives the example address `192.168.1.20`, not this laptop's real address.** That is the agreed design.md §10 wording (D1), so it is not a defect. An instructor still has to find their own IP. | Open live via `localhost`. | #8. | UI Reviewer or owner, if a hint with the real address is wanted later. |

### Notes on the test run

- **O-1. Shared database.** The Security and Code Reviewers were creating and deleting their own lectures and instructors (`sec3-*`, `cr3-*`) at the same time. Absolute row counts went up and down during the run for that reason. So "no DB rows added" was checked by title (`QA3 two topics`, `QA3 duplicates`, `QA3 seven topics`) and by topic name (`Alpha`, `Beta`, `PDO`, `pdo`, `T7`). All stayed at 0 before and after every rejection.
- **O-2. Test artefact.** The first browser run looked for session files in `C:\xampp\tmp`. The app uses its own directory (`sys_get_temp_dir()\pulseclass_sessions`, SEC-1-5), so the token checks found no file. The script was corrected and the whole flow was re-run (run 2). Every result above is from run 2 and the follow-up script.
- **O-3.** Chrome's `BarcodeDetector` is not available on Windows, so the QR images were saved from the page and decoded with `zxing-cpp` outside the browser.
- **O-4.** The join URL repeats the Host header as the instructor typed it. For example, `LocalHost` or `localhost:80` show up verbatim. This only affects localhost forms, which show the warning anyway, so it is cosmetic.

## 3. TC-03 step 3: instructions for the owner (pending)

1. Make sure XAMPP's Apache and MySQL are running, and that the laptop is on the same Wi-Fi as the phone. The address is `192.168.1.9`; check it with `ipconfig` if the network changed.
2. On the laptop, open **`http://192.168.1.9/pulseclass/instructor/login.php`**. Use the IP, not `localhost`. Log in as `demo@pulseclass.test` / `Demo@1234`.
3. Create a lecture with any title and 3 topics, or open **Open live** for the seed lecture (code `K7QM3X`).
4. On the live page, check that there is **no** yellow "Phones can't reach localhost" alert, and that the URL under the PIN starts with `http://192.168.1.9/`.
5. On the phone, turn off mobile data, or at least make sure Wi-Fi is connected to the same network. Open the camera app and point it at the QR code on the laptop screen. Tap the link it offers.
6. **Pass:** the phone opens `http://192.168.1.9/pulseclass/join.php?code=<PIN>` and shows the lecture title, "You're anonymous. Code <PIN>" and the topic names in order.
7. Also try the manual path: open `http://192.168.1.9/pulseclass/` on the phone, type the PIN in lowercase and tap **Join**. It should open the same page.
8. If the phone cannot connect (time-out), the problem is the network, not the app. The Wi-Fi profile is currently **Public**, and the "Apache HTTP Server" inbound Allow rules cover Public. A router with "client/AP isolation" (common on guest or campus Wi-Fi) also blocks this. Firewall or router changes are the owner's call (D4); QA changed nothing.
9. Report the result (pass or fail, phone model and browser) so that Gate 3's "A real phone on the LAN joins by scanning the QR code" can be ticked.

## 4. Gate 3 checklist (QA's part)

| Criterion | Status | Evidence |
| --- | --- | --- |
| TC-02 passes | **Partial**: every invalid case is rejected with no rows saved, and the valid case passes. Steps 1 and 3 show no `is-invalid` (QA-3-1, Low; owner decides on a fix or a TC rewording). | #2–#6 |
| TC-03 passes | Steps 1–2 **Pass**, including a decoded QR. Step 3 **Pending (owner)**. | #8–#10, §3 |
| TC-04 steps 1–2 pass | **Pass** | #12, #13 (and `?error=ended`, #16) |
| A real phone on the LAN joins by scanning the QR | **Pending (owner)** | §3 |
| View-source of `join.php` shows no voter token | **Pass** | #17 |
| No open Critical or High findings | **Pass for QA** (QA-3-1 is Low; QA-3-2 and QA-3-3 are Info). The Code, Security, UI and SEO reviews are separate. | §2 |

## 5. Clean-up

- **Lectures:** QA created 4: ids 7 and 8 (run 1), and 24 and 25 (run 2), all titled "QA3 Browser lecture A/B". All 4 were deleted with their topics. A temporary instructor `qa3.other@example.test` with lecture `QA3XYZ` (#7) was created in SQL and deleted straight away.
- **Final state:** lecture 1 (`K7QM3X`) is `active` with `ended_at` NULL and its 3 topics; the only instructor is the demo account. (The other reviewers' accounts had already been removed by their owners.)
- **Files:** no files were added to `pulseclass/`. The scratch evidence is in the session scratchpad `qa3/` folder: the scripts `qa3_flow.mjs` and `qa3_extra.mjs`, the CDP reports `run2/report.json`, 18 screenshots, the decoded `extra/qr-local.png` and `extra/qr-lan.png`, `join_source.html` and the curl output.

## Owner result: TC-03 step 3 (2026-12-01)

**Pass.** The owner scanned the live page's QR code with a real phone on the same Wi-Fi (`192.168.1.9`), and it joined the lecture. The phone model and browser were not given.
