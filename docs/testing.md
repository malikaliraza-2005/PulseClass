# Testing

## 1. Strategy

| Layer | Method | When |
| --- | --- | --- |
| Scoring logic | Check `compute_score()`, `band_for()` and `overall_score()` against every row of [requirements.md §3.4](requirements.md#34-worked-examples-these-are-acceptance-tests-tc-05) (a throwaway `php -r` call, not committed) | Slice S4 and S8 |
| Schema | Import `schema.sql` + `seed.sql` into a fresh DB with no errors | Slice S0, and after any schema change |
| Endpoints | Crafted DevTools `fetch` calls for the negative paths (401/403/404/410/429/CSRF) | Every slice that adds an endpoint |
| End to end | The manual test cases below | At the end of each slice (its listed TCs), and a full pass before the demo |
| Cross-device | A real phone over the LAN | S3 onward |
| Accessibility | Keyboard-only walkthrough, 360 px device mode, reduced-motion setting | S9 |

There is no automated test framework, because the stack excludes Composer and npm. The test table is the definition of done (SM-3).

## 2. Preconditions

The seed data is loaded, the app is opened via the LAN IP, and DevTools is available for crafted requests.

## 3. Test cases

| ID | Area | Steps | Expected result | Slice |
| --- | --- | --- | --- | --- |
| TC-01 | Auth | 1. Register a new instructor. 2. Log in with a wrong password. 3. Log in correctly. 4. Log out. 5. Press Back and reload. | 2: "Invalid email or password." 3: dashboard. 5: redirected to the login page, and a DevTools `fetch` to `api/get_live_stats.php?lecture_id=1` returns JSON 401 `UNAUTHENTICATED`. | S1 (401 part: S4) |
| TC-02 | Create | 1. Try to create a lecture with 2 topics. 2. Try duplicates "PDO" and "pdo". 3. Use DevTools to submit 7 topics. 4. Create a valid lecture with 4 topics. | 1–3: rejected with `is-invalid` messages, and no DB rows are added. 4: the live page shows a 6-character PIN made only of `ABCDEFGHJKMNPQRSTUVWXYZ23456789`. | S2 |
| TC-03 | QR / LAN | 1. Open the live page via `localhost`. 2. Open it via the LAN IP. 3. Scan the QR code with a phone. | 1: localhost warning alert. 3: the phone opens `join.php` for that lecture. | S2 (scan: S3) |
| TC-04 | Join errors | 1. Enter PIN `ZZZZZZ`. 2. Enter a valid PIN in lowercase. 3. Enter the PIN of an ended lecture. | 1: "No session found with that PIN." 2: joins. 3: "That session has ended." | S3 (step 3: S8) |
| TC-05 | Scoring | On the 4-topic lecture from TC-02, use phpMyAdmin to insert feedback rows (distinct tokens) so that the topics have exactly 22/7/1, 4/10/14, 0/0/1 and 0/0/0 votes. Do not cast any other votes on this lecture. | The bars show 85 Good (green), 32 Needs attention (red, pulsing), 0 Needs attention, and a grey "No votes yet". | S4 |
| TC-06 | Live update | On the seed lecture (`K7QM3X`), vote "Lost" from a phone on a topic that has no votes. | Within 3 s or less, the instructor's bar for that topic changes from grey to red, showing the score 0 and the label "Needs attention". | S4 |
| TC-07 | Re-vote | Vote "Lost", then "Got It" on the same topic, then reload the student page. | `total_votes` stays the same and the breakdown moves. After the reload, "Got It" is still highlighted. There is 1 `feedback` row for that token and topic. | S4 |
| TC-08 | Cross-lecture topic | In DevTools, POST `submit_feedback` with this lecture's `lecture_id` and a `topic_id` from another lecture. | 404 `NOT_FOUND`; no row is written. | S4 |
| TC-09 | Question length | 1. Submit a 200-character question (any script, including Urdu or emoji). 2. Use DevTools to POST 201 characters. 3. Submit only spaces. | 1: accepted. 2 and 3: 400 `INVALID_INPUT`. | S5 |
| TC-10 | XSS | Submit `<img src=x onerror=alert(1)>` as a question. | It appears as literal text on both the student and instructor pages. No alert runs. | S5 |
| TC-11 | Throttle | Submit two questions within 30 s from one phone. | The second gets 429 `TOO_FAST` and a toast. After 30 s, posting works again. | S5 |
| TC-12 | Upvote integrity | 1. Upvote a question. 2. Reload: the button is still disabled as "Upvoted" (Phase 5 D1). 3. Re-POST the upvote in DevTools. | The count goes up by exactly 1, and the second response has `"counted": false`. | S6 |
| TC-13 | Moderation and ownership | 1. Mark a question answered and hide another. 2. As a second instructor, open `live.php?lecture_id=<A's lecture>` and call `get_live_stats` for it. 3. POST `moderate_question` without `X-CSRF-Token`. | 1: both leave the student feed within 5 s or less; the answered one appears under "Answered (1)". 2: 403 page / 403 `FORBIDDEN`. 3: 403 `CSRF_INVALID`. | S7 (step 2: S4) |
| TC-14 | End lecture | 1. End the lecture via the modal. 2. Watch an open student page. 3. Use DevTools to replay a vote and an upvote. | 1: redirected to the summary. 2: within 5 s or less, the "This session has ended" alert appears and the controls are gone. 3: 410 `LECTURE_ENDED`. | S8 |
| TC-15 | Not joined | From a browser that never opened the join page, POST `submit_feedback` for the lecture. | 403 `NOT_JOINED`. | S4 |
| TC-16 | Summary | End the TC-05 lecture, which still has exactly the TC-05 votes (22/7/1, 4/10/14, 0/0/1, 0/0/0). Open its summary, then Print preview. | Overall **58** Needs attention. Lowest two: the 0/0/1 topic (0), then the 4/10/14 topic (32). The empty topic is excluded and labelled "No votes yet". Open questions are listed by upvotes. The print preview has no navbar or buttons. | S8 |
| TC-17 | SEO | 1. View the source of every page and check the `<title>` and robots meta against SEO-3. 2. Check the response headers of an `api/*.php` call. 3. Run Lighthouse on `index.php` (mobile). 4. Validate the JSON-LD. | 1: the robots values match the SEO-3 matrix and every title is unique. 2: `X-Robots-Tag: noindex` is present. 3: SEO at least 95 and Performance at least 90. 4: no errors. | S9 (Phase 7) |

## 4. Non-functional checks (slice S9)

| NFR | Check |
| --- | --- |
| NFR-1 | DevTools Network tab: `get_live_stats` under 300 ms with 5+ devices connected |
| NFR-5 | DevTools device mode at 360 px: no horizontal scroll; vote buttons at least 48 px tall |
| NFR-7 | Disconnect the internet and run TC-06: everything still loads |
| NFR-8 | Keyboard-only: vote, ask, upvote, moderate and end. Turn on OS reduced-motion: no pulse. |
| NFR-9 | Code review: every `api/*.php` calls `session_write_close()` |

## 5. Recording results

Keep a copy of the TC table with a **Result** (Pass/Fail), **Date** and **Notes** column. A slice is done only when its TCs pass ([implementation-plan.md](implementation-plan.md)).

## Checking for PHP notices and warnings

Error display is off for every request (`init.php` and the root `.htaccess`, security finding SEC-1-1), so a notice never appears in the page HTML. To prove "no PHP notices or warnings", note the size of `C:\xampp\apache\logs\error.log` before the test, exercise the page or endpoint, and check that no new `PHP Notice`, `PHP Warning`, `PHP Deprecated` or `PHP Fatal` line appeared. A CLI render with `error_reporting(E_ALL)` is a useful extra check for deprecations.
