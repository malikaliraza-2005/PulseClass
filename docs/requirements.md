# Requirements

Each functional requirement has an ID, a priority (**[M]**/**[S]**/**[C]**) and acceptance criteria (AC). TC-nn refers to [testing.md](testing.md). Exact endpoint contracts are in [api.md](api.md), and exact table and column names are in [database.md](database.md).

## 1. Permission matrix

| Action | Student | Instructor | Enforcement (real mechanism) |
| --- | --- | --- | --- |
| Register, log in | n/a | Yes | Public forms; `password_hash`/`password_verify` |
| Log out | n/a | Yes | POST + CSRF token |
| View dashboard (own lectures) | No | Own only | `require_login()`; queries filter on `instructor_id = $_SESSION['instructor_id']` |
| Create lecture | No | Yes | `require_login()` + CSRF |
| View live page, `get_live_stats` | No | Owner only | `require_owner()`: 401 if not logged in, 403 if not the owner |
| Moderate a question (answer/hide) | No | Owner only | `require_owner()` + CSRF (`X-CSRF-Token` header) |
| End lecture | No | Owner only | `require_owner()` + CSRF |
| View summary | No | Owner only | `require_owner()` |
| Join a lecture | Yes, with a valid PIN for an **active** lecture | Same as a student | Code lookup in `lectures`; a voter token is issued into the PHP session |
| Vote, ask, upvote | Yes | Same as a student | The voter token for that `lecture_id` is in the PHP session (else 403 `NOT_JOINED`); the lecture is active (else 410 `LECTURE_ENDED`) |
| Read the open-question feed | Yes | Same as a student | Voter token for that `lecture_id` is in the PHP session |

---

## 2. Functional requirements

### Module 1: Instructor accounts and lectures

**FR-1.1 Registration [M]**
Fields: name (1–100 characters), email (valid format, 100 characters or fewer, unique), password (8 or more characters) and password confirmation.
- AC1: Passwords are stored with `password_hash($pw, PASSWORD_DEFAULT)`. Plain text is never stored.
- AC2: When validation fails, the form is shown again with Bootstrap `is-invalid` and messages, and earlier input (except passwords) is kept.
- AC3: A duplicate email shows "An account with this email already exists."
- AC4: On success, the browser is redirected to `login.php?registered=1`, which shows a success alert.

**FR-1.2 Login and logout [M]**
- AC1: On success, PHP calls `session_regenerate_id(true)`, sets `$_SESSION['instructor_id']` and `$_SESSION['csrf'] = bin2hex(random_bytes(32))`, and redirects to the dashboard.
- AC2: Any failure shows the same message: "Invalid email or password."
- AC3: Logout is a POST form in the navbar carrying the CSRF token. It runs `session_unset()` and `session_destroy()`, expires the session cookie, and redirects to `login.php`.
- AC4: Opening any instructor page while logged out redirects to `login.php`. Calling any instructor API while logged out returns JSON 401 `UNAUTHENTICATED` (TC-01).

**FR-1.3 Dashboard [M]**
- AC1: Shows a table of the logged-in instructor's lectures only, newest first. Columns: title, PIN, status badge (`active` green / `ended` grey), created date, and actions.
- AC2: Actions: **Open Live** (active lectures only), **End** (active only; opens a confirmation modal that submits a POST to `end.php`), and **Summary** (always).
- AC3: When there are no lectures yet, an empty-state card shows a **New Lecture** button.

**FR-1.4 Create lecture [M]**
- AC1: Title is 1–150 characters after trimming. There are 3–6 topics, each 1–100 characters after trimming, with no case-insensitive duplicates. HTML attributes, JavaScript and PHP all check these rules, and PHP is the authority. The DB also enforces `UNIQUE(lecture_id, topic_name)`.
- AC2: `create.js` starts with 3 topic inputs. **Add topic** is disabled at 6 inputs and **Remove** is disabled at 3.
- AC3: The lecture and its topics are inserted in one transaction. The request must carry a valid CSRF token, or the server responds with 403.
- AC4: Topics cannot be changed after creation and are always displayed `ORDER BY id`, which is the order in which they were entered.
- AC5: On success, the browser is redirected to `live.php?lecture_id=<id>` (TC-02).

**FR-1.5 PIN generation [M]**
- AC1: `lecture_code` is 6 characters, each chosen with `random_int(0, 30)` from the 31-character alphabet `ABCDEFGHJKMNPQRSTUVWXYZ23456789`. The alphabet leaves out `0`, `O`, `1`, `I` and `L`, which are easy to confuse. That gives 31^6 = 887,503,681 possible codes.
- AC2: If the INSERT fails with SQLSTATE `23000` (duplicate code), the server generates a new code and tries again, up to 5 attempts. After 5 failures it shows a generic error.
- AC3: The PIN is a convenience code, not a secret.

**FR-1.6 Live page header: PIN, URL, QR [M; QR is S]**
- AC1: `live.php` (owner only) shows the title, the PIN in large type (CSS-6) and the join URL as text.
- AC2: The join URL is `APP_PUBLIC_URL` + `/join.php?code=` + code when `APP_PUBLIC_URL` is set; otherwise `http://` + `$_SERVER['HTTP_HOST']` + `APP_BASE_PATH` + `/join.php?code=` + code. It is HTML-escaped and passed to JS in `data-join-url`.
- AC3: [S] `live.js` renders a QR code of the join URL with `qrcode.min.js`.
- AC4: If `HTTP_HOST` is a name or address only this computer can reach (`localhost`, `*.localhost`, any `127.x` or `::1` loopback address including IPv4-mapped forms, or the unspecified `0.0.0.0` / `::`), with or without a port, the page shows a warning alert with the design.md §10 wording: "Phones can't reach localhost. Open this page using your laptop's network address, for example http://192.168.1.20/pulseclass/." (TC-03)
- AC5: If the lecture is already ended, `live.php` redirects to `summary.php`.

**FR-1.7 End lecture [M]**
- AC1: The End action opens a Bootstrap modal that asks for confirmation. Confirming submits a POST to `end.php` with `lecture_id` and `csrf`.
- AC2: `end.php` calls `require_owner()` and runs `UPDATE lectures SET status='ended', ended_at=CURRENT_TIMESTAMP WHERE id=? AND status='active'`, then redirects to `summary.php?lecture_id=`. Ending a lecture that has already ended changes nothing and still redirects.
- AC3: After the lecture ends, every student write returns 410 `LECTURE_ENDED` and `join.php` refuses new entrants (TC-14).

### Module 2: Student entry and anonymous identity

**FR-2.1 PIN entry [M]**
- AC1: `index.php` contains a GET form to `join.php` with a `code` input: `required`, `maxlength="6"`, `pattern="[A-Za-z0-9]{6}"`, `autocomplete="off"`. The input is displayed in uppercase.
- AC2: The server normalises the code with `strtoupper(trim(...))`, so lowercase PINs work.
- AC3: `index.php?error=invalid_code` shows "No session found with that PIN." `index.php?error=ended` shows "That session has ended." (TC-04)

**FR-2.2 Join page and voter token [M]**
- AC1: `join.php?code=X` looks up the lecture by code.
  - If no lecture has that code, it redirects to `index.php?error=invalid_code`.
  - If the lecture has ended, it redirects to `index.php?error=ended`.
- AC2: For an active lecture, PHP runs `$_SESSION['voter_tokens'][$lectureId] ??= bin2hex(random_bytes(32));`. This creates a 64-hex-character token, once per lecture per browser session.
- AC3: The token is never sent to the browser. It is not in the HTML, not in JS, and not in any API response. Student requests carry no token; the server reads it from `$_SESSION`.
- AC4: The page renders topic cards server-side, with names escaped by `htmlspecialchars`. It exposes `data-lecture-id`, `data-lecture-code` and `data-api-base` attributes for `student.js`.
- AC5: A student endpoint called for a lecture that has no token in the session returns 403 `NOT_JOINED`. JS shows a toast asking the student to reopen the join link (TC-15).

**FR-2.3 Restore UI after refresh [S]**
- AC1: Votes: `join.php` renders each topic's vote buttons with `.active` and `aria-pressed="true"` on the level this browser session last voted, read from its own `feedback` rows (Phase 4 D2). Nothing about votes is kept in `localStorage`.
- AC2: Upvotes: `get_questions` returns `"upvoted": true` on each question this browser session already upvoted, read from its own `question_upvotes` rows (Phase 5 D1), and `student.js` renders those buttons disabled as "Upvoted".
- AC3: Nothing is kept in `localStorage`. The server holds the truth: a re-vote updates the vote, and a repeat upvote is not counted (TC-12).

### Module 3: Pulse voting

**FR-3.1 Vote options and weights [M]**
This one table is the single source for labels, stored values and weights.

| UI label | Bootstrap button | Stored `understanding_level` | Weight |
| --- | --- | --- | --- |
| Got It | `btn-outline-success` | `understood` | 100 |
| A Bit Confused | `btn-outline-warning` | `confused` | 50 |
| Lost | `btn-outline-danger` | `lost` | 0 |

- AC1: Each topic card has three real `<button type="button">` elements in a `btn-group`, sized `btn-lg` with `min-height: 48px` (CSS-4).

**FR-3.2 Asynchronous vote [M]**
- AC1: Clicking a button sends `POST api/submit_feedback.php` without reloading the page.
- AC2: On success, the clicked button becomes `.active` with `aria-pressed="true"`, and its siblings are reset.
- AC3: On error, a toast shows the message and the previous selection stays.

**FR-3.3 Re-vote updates, never duplicates [M]**
- AC1: The server upserts the vote, relying on `UNIQUE(topic_id, voter_token)` and `ON DUPLICATE KEY UPDATE`.
- AC2: Changing a vote changes the breakdown on the Confusion Map, but the topic's `total_votes` stays the same (TC-07).

**FR-3.4 Server-side vote validation [M]**
- AC1: `topic_id` must belong to the posted `lecture_id`. Otherwise the server returns 404 `NOT_FOUND` and writes nothing (TC-08).
- AC2: The lecture must be active, or the server returns 410 `LECTURE_ENDED`. `understanding_level` must be one of the three enum values, or it returns 400 `INVALID_INPUT`.

### Module 4: Questions and upvotes

**FR-4.1 Submit a question [M]**
- AC1: The textarea has `maxlength="200"` and a live JS counter `n/200`, which turns `text-danger` at 180 characters or more.
- AC2: The server trims the text, then rejects empty text, and text longer than 200 characters as measured by `mb_strlen($t, 'UTF-8')`, with 400 `INVALID_INPUT`. It also rejects text with no visible character, or with control characters other than tab and line breaks, or with bidi embedding, override or isolate controls (`is_readable_text()`, SEC-5-1). The text that is accepted is still stored raw (AC3).
- AC2a: Question text is shown with `dir="auto"`, so an Urdu question reads right to left and cannot change the direction of anything outside its own item (QA-5-2).
- AC3: The text is stored raw (trimmed), with **no** `strip_tags` or HTML-encoding on input. A question like "Why does `<br>` break my form?" is stored exactly as typed (TC-09, TC-10).
- AC4: The question is stored with `lecture_id`, the session voter token and `status='open'`. On success, JS clears the textarea, shows a toast and refreshes the list immediately.

**FR-4.2 Question throttle [M]**
- AC1: Before inserting, the server counts this token's questions in this lecture from the last 30 s. If there are 1 or more, it returns 429 `TOO_FAST` and JS shows "Please wait 30 seconds between questions." (TC-11)

**FR-4.3 Student question feed polling [S]**
- AC1: `student.js` calls `GET api/get_questions.php` every 5 s using `setTimeout` chaining. The next poll is scheduled only after the current one finishes.
- AC2: The feed shows open questions only (at most 50), ordered by upvotes descending, then oldest first. Each item shows the text, the time and a `badge` with the upvote count.
- AC3: When `lecture_status` is `ended`, the page hides the vote, question and upvote controls, shows "This session has ended" in an alert, and stops polling.
- AC4: When there are no questions, an empty-state message reads "No questions yet. Be the first to ask."

**FR-4.4 Upvote [S]**
- AC1: Each question in the student feed has an upvote **button** (not a toggle). There is no way to remove an upvote.
- AC2: The server runs `INSERT IGNORE` into `question_upvotes`, and runs `UPDATE questions SET upvotes = upvotes + 1` only when the insert's `rowCount() === 1`. A transaction around the two statements is recommended.
- AC3: A repeat upvote from the same token returns 200 with `"counted": false`, and the count is unchanged. This holds however the request is sent, for example re-posted from DevTools (TC-12).
- AC4: Only `open` questions in the student's active lecture can be upvoted. Other questions return 404 `NOT_FOUND`.

### Module 5: Confusion Map (instructor live view)

**FR-5.1 Instructor polling [M]**
- AC1: `live.js` calls `GET api/get_live_stats.php?lecture_id=` every 2.5 s using `setTimeout` chaining (Phase 4 D1: so a vote shows within 3 s, request time included). One response carries the topics, open questions, answered questions, lecture status and `active_voters`.
- AC2: On a 401 response, the page redirects to `login.php`.
- AC3: On a network error, the page shows one "Connection lost, retrying…" toast and keeps polling. When a poll succeeds again, it shows a "Reconnected" toast.
- AC4: If `status` is `ended`, polling stops and the page links to the summary.

**FR-5.2 Score [M]**
- AC1: PHP computes each topic's score exactly as defined in §3 below, in one shared function `compute_score()`. JS never recomputes it.

**FR-5.3 Bars and bands [M]**
- AC1: Each topic is a card with a Bootstrap `progress` bar.
  - For a scored topic, the bar's width is `score%`.
  - For a topic with no votes, the bar is full-width grey (`bg-secondary`) and labelled "No votes yet".
- AC2: Every bar always shows the number (for example `72`) **and** the text label of its band, so colour is never the only signal. It also shows the counts in words: "22 got it, 7 confused, 1 lost (30 votes)".
- AC3: The "Needs attention" band adds the CSS-3 pulse. Bar width and colour animate (CSS-2).
- AC4: `aria-valuenow` is updated with the score, or removed when the score is `null` (TC-05, TC-06).
- AC5 [S]: Under each bar, a 6 px breakdown strip (Bootstrap `progress-stacked`) shows the proportions of understood, confused and lost votes in the band colours. It is `aria-hidden`, because AC2's text carries the same data. No API change is needed. It separates a uniformly half-confused room from a split room ([design.md §6.3](design.md#63-instructorlivephp-the-confusion-map-the-memorable-screen)).

Visual specification for this module: [design.md](design.md).

**FR-5.4 Active voters [S]**
- AC1: The live page shows "Voters: N", where N is the number of distinct voter tokens with at least one vote in this lecture. The instructor can compare N with the headcount to spot ballot stuffing (Risk R1).

### Module 6: Moderation and summary

**FR-6.1 Ranked question queue [M]**
- AC1: The live page lists open questions in the same order as the student feed: upvotes descending, then oldest first.
- AC2: Question text is rendered with `textContent` only.

**FR-6.2 Answer / Hide [S]**
- AC1: Each open question has **Mark answered** and **Hide** buttons. Each one calls `POST api/moderate_question.php`, sending the `X-CSRF-Token` header.
- AC2: An answered question moves into a collapsible **"Answered (n)"** list (Bootstrap `collapse`). A hidden question disappears from every view and from the summary.
- AC3: Within one student poll (5 s or less), the question disappears from the student feed (TC-13).
- AC4: A question that is no longer open cannot be moderated again; the endpoint returns its current status.

**FR-6.3 Post-lecture summary [M]**
`summary.php?lecture_id=` (owner only) is computed on demand from existing tables. Nothing is stored. It shows:
- AC1 (header): title, PIN, created and ended times, duration (`ended_at − created_at` in minutes), and the number of voters. If the lecture is still active, an alert reads "Interim results. The lecture is still running." and the header shows the start date and time with "still running" instead of a duration (Phase 6 D3).
- AC2 (overall comprehension): the vote-weighted score across all topics (§3.3), with its band, or "No data" if nobody voted.
- AC3 (lowest two topics): topics with at least one vote, ordered by score ascending, then lost votes descending, then `id` ascending. Fewer than two are shown if fewer topics have votes.
- AC4 (per-topic table): understood, confused, lost, total, score and band for each topic. A topic with no votes shows "No votes yet".
- AC5 (questions): the unresolved (`open`) questions ordered by upvotes descending, plus the counts of answered and hidden questions.
- AC6 (printing): a **Print** button calls `window.print()`, and CSS-5 makes the page printable (TC-16).

### Module 7: Cross-cutting UI states [M]

| Condition | HTTP / code | UI treatment |
| --- | --- | --- |
| Invalid PIN | `join.php` responds 302 → `index.php?error=invalid_code` | The message under the code field (`is-invalid`), with the typed code kept (UI-3-4) |
| Lecture ended (join) | 302 → `index.php?error=ended` | A neutral `alert-warning` above the form; the field is not marked invalid (UI-7-1) |
| Lecture ended (student write) | 410 `LECTURE_ENDED` | Controls disabled; "This session has ended" alert; polling stops |
| Validation error | 400 `INVALID_INPUT` | Field `is-invalid` + `invalid-feedback`, or a toast |
| Posting too fast | 429 `TOO_FAST` | Toast |
| Student not joined / session lost | 403 `NOT_JOINED` | Toast with a link to the join URL |
| Instructor logged out during a poll | 401 `UNAUTHENTICATED` | JS redirects to `login.php` |
| Not the owner | 403 `FORBIDDEN` (page: 403 page with an alert) | Alert |
| Stale form or missing CSRF token | 403 `CSRF_INVALID` | "Your page expired. Reload and try again." |
| Network failure | n/a | One "Connection lost, retrying…" toast; polling continues |
| Server or database error | 500 `SERVER_ERROR` | Generic toast; details only in `error_log` |
| No votes yet on a topic / no questions yet | 200 | Grey "No votes yet" bar / empty-state text |
| Request in progress | n/a | Button disabled + `spinner-border-sm` |

All toasts are placed inside one `aria-live="polite"` container.

---

## 3. Scoring

The rationale is in [decisions/0005-null-score-for-zero-votes.md](decisions/0005-null-score-for-zero-votes.md).

### 3.1 Per-topic score
Let U, C and L be the counts of `understood`, `confused` and `lost` votes for a topic, and let N = U + C + L.

```
score = null                                   if N = 0
score = round( (100·U + 50·C + 0·L) / N )      if N > 0
```

```php
$score = $n === 0 ? null : (int) round((100 * $u + 50 * $c) / $n);
```

- PHP `round()` rounds halves up: 79.5 becomes 80.
- The `(int)` cast keeps the JSON value an integer.
- A topic with no votes has score `null`. It is never 100, and it never counts toward any average or ranking.

### 3.2 Bands (applied to the rounded integer score; computed by PHP `band_for()`)

| Band key (API `band`) | Score range | Label | Bar class | CSS variable |
| --- | --- | --- | --- | --- |
| `good` | 80–100 | Good | `bg-success` | `--pc-good` |
| `watch` | 60–79 | Watch | `bg-warning` | `--pc-watch` |
| `attention` | 0–59 | Needs attention (+ pulse) | `bg-danger` | `--pc-attention` |
| `none` | `null` | No votes yet | `bg-secondary` | `--pc-none` |

### 3.3 Overall (summary) score
The overall score is vote-weighted across all topics:

```
overall = round( Σ(100·U + 50·C) / Σ N )
```

If Σ N = 0, the overall score is `null` and the summary shows "No data". Topics with no votes add 0 to both sums, so they are excluded automatically. This is **not** the mean of the topic scores: a topic with only 1 vote must not count as much as a topic with 30 votes.

### 3.4 Worked examples (these are acceptance tests; TC-05)

| Case | U | C | L | N | Calculation | Score | Band |
| --- | --- | --- | --- | --- | --- | --- | --- |
| No votes | 0 | 0 | 0 | 0 | n/a | `null` | No votes yet |
| Topic 45 | 22 | 7 | 1 | 30 | (2200 + 350) / 30 = 2550 / 30 = 85.00 | **85** | Good |
| Topic 46 | 4 | 10 | 14 | 28 | (400 + 500) / 28 = 900 / 28 = 32.14 | **32** | Needs attention |
| Topic 47 | 0 | 0 | 1 | 1 | 0 / 1 = 0.00 | **0** | Needs attention |
| Lower boundary of Watch | 3 | 0 | 2 | 5 | 300 / 5 = 60.00 | 60 | Watch |
| Lower boundary of Good | 4 | 0 | 1 | 5 | 400 / 5 = 80.00 | 80 | Good |
| Rounding up | 59 | 41 | 0 | 100 | (5900 + 2050) / 100 = 79.50 | 80 | Good |
| Mixed | 2 | 1 | 0 | 3 | 250 / 3 = 83.33 | 83 | Good |
| All "A Bit Confused" | 0 | 1 | 0 | 1 | 50 / 1 = 50.00 | 50 | Needs attention |

**Summary example.** Take a lecture with topics 45, 46, 47 (as above) and topic 48 with no votes.
- **Overall score:** (2550 + 900 + 0) / (30 + 28 + 1) = 3450 / 59 = 58.47, which rounds to **58** (Needs attention). A wrong implementation that averages the topic scores, (85 + 32 + 0) / 3, gives 39.
- **Lowest two topics:** 47 (score 0), then 46 (score 32). Topic 48 is excluded because it has no votes.
- **Tie-break example:** topic A with 0/2/0 and topic B with 1/0/1 both score 50. Topic B has more lost votes, so it ranks lower (listed first).

---

## 4. Non-functional requirements

| ID | Requirement | How it is verified |
| --- | --- | --- |
| NFR-1 | `get_live_stats.php` responds in **under 300 ms** on the LAN during a demo with 5 or more devices | Chrome DevTools Network tab on the instructor laptop |
| NFR-2 | **Capacity:** up to 100 students per lecture. Polling is 3 s for the instructor and 5 s for each student, about 100/5 + 1/3 ≈ 20 requests per second, which XAMPP handles. | Design assumption A2 |
| NFR-3 | **Latency:** a saved vote is visible on the Confusion Map within 3 s or less (one instructor poll) | TC-06 |
| NFR-4 | **Payload bound:** feeds return at most 50 open questions (and the instructor feed at most 50 answered questions) | Code review |
| NFR-5 | **Mobile:** the student page works at 360 px width with no horizontal scrolling. Vote buttons are `btn-lg` with `min-height: 48px`. | DevTools device mode at 360 px |
| NFR-6 | **Browsers:** current Chrome, Edge and Firefox on desktop; Chrome on Android; Safari on iOS 15+. JavaScript is limited to ES2017. | Manual smoke test |
| NFR-7 | **Offline:** the app works with no internet access. Bootstrap and qrcodejs are vendored, and no CDN or external API is used at runtime. | Demo with internet disconnected |
| NFR-8 | **Accessibility:** every band shows a number and a text label, not colour alone. Vote buttons are real `<button>` elements with `aria-pressed`. Toasts are in an `aria-live="polite"` region. All controls can be used with the keyboard. Bootstrap focus rings are kept. The pulse animation respects `prefers-reduced-motion`. | Keyboard-only walkthrough |
| NFR-9 | **Session lock:** student and instructor API endpoints call `session_write_close()` once they have read `$_SESSION`. Otherwise PHP's session-file lock makes a student's poll and vote wait for each other. | Code review |
| NFR-10 | **Maintainability:** database credentials appear only in `config.php`. Shared logic lives in `includes/`. All asset and API paths are relative, so the app works from any subfolder. | Code review |

Security requirements SEC-1 to SEC-10 are in [architecture.md §8](architecture.md#8-security).

---

## 5. SEO requirements

PulseClass is mostly private. Only `index.php` is meant to be indexed, and social previews only work once the app is deployed publicly ([implementation-plan.md §3](implementation-plan.md#3-seo-scope-what-seo-friendly-means-for-this-app)). All head tags are produced by one helper, `seo_head($meta)` in `includes/seo.php`.

| ID | Requirement | Priority |
| --- | --- | --- |
| SEO-1 | **Unique titles:** every page has `<title>` set to "{Page} \| PulseClass", at most 60 characters. Examples: "Join a lecture: anonymous feedback \| PulseClass", "Your lectures \| PulseClass". | [M] |
| SEO-2 | **Meta description** on `index.php`, at most 155 characters, in plain language. For example: "Tell your instructor which topics you're lost on — anonymously, in real time. Enter your lecture code to join." | [M] |
| SEO-3 | **Robots matrix.** `index.php`: `index,follow`. `instructor/login.php` and `register.php`: `noindex,follow`. Every other page: `noindex,nofollow`. Every `api/*.php` response sends the `X-Robots-Tag: noindex` header. | [M] |
| SEO-4 | **`robots.txt`** at the app root contains `Disallow: {APP_BASE_PATH}/api/`. It does **not** block the pages marked noindex, because crawlers must be able to fetch a page to see its noindex tag. | [M] |
| SEO-5 | **Sitemap** (`sitemap.php`, served as XML) lists only `index.php`, using an absolute URL built from `APP_PUBLIC_URL`. It is only enabled when `APP_PUBLIC_URL` is set (public deployment). The `Sitemap:` line is then added to `robots.txt`. | [C] |
| SEO-6 | **Canonical** `<link rel="canonical">` on `index.php`, built from `APP_PUBLIC_URL`. It is omitted when that constant is empty (LAN). | [S] |
| SEO-7 | **Social preview** on `index.php`: `og:title`, `og:description`, `og:type=website`, `og:url` (when public), `og:image` (1200×627 PNG, under 1 MB, meeting LinkedIn's spec) and `og:image:alt`, plus `twitter:card=summary_large_image`. | [S] |
| SEO-8 | **Structured data** on `index.php`: JSON-LD for `WebApplication`, with `name`, `description`, `applicationCategory: "EducationalApplication"`, `operatingSystem: "Web"`, `isAccessibleForFree: true` and `offers.price: 0`, plus `url` and `image` when `APP_PUBLIC_URL` is set. It must be valid in the Schema.org validator. It is not eligible for Google's software-app rich result, which needs ratings or reviews; ratings are never invented. | [S] |
| SEO-9 | **Speed and Core Web Vitals.** Scripts load with `defer`. The main `woff2` font is preloaded. `font-display: swap` is used. The QR code box has a fixed size, so it doesn't shift the layout. `.htaccess` enables `mod_deflate` and long cache headers for `assets/`. Targets on `index.php`: LCP under 2.5 s, CLS under 0.1, Lighthouse Performance at least 90. | [M] |
| SEO-10 | **Crawlable semantics.** `<html lang="en">`; one `h1`; landmarks; descriptive link text (never "click here"); a favicon and `theme-color`. Lighthouse SEO score at least 95 on `index.php`. | [M] |
