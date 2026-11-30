# PulseClass: Product Requirements Document

| | |
| --- | --- |
| **Version** | 2.0 (final, after Critic → Defender → Finalizer review) |
| **Date** | 2026-11-30 |
| **Supersedes** | `pulseclass-prd.md` v1.0 ("System Requirements Specification") |
| **Review inputs** | `prd-review/01-critique.md` (C-1 to C-52), `prd-review/02-defense.md` |
| **Project type** | Web Lab Open-Ended Lab (OEL) |
| **Mandatory stack** | HTML5, CSS3, vanilla JavaScript, Bootstrap 5, PHP 8, MySQL (MariaDB on XAMPP) |

Priority tags used throughout: **[M]** Must, **[S]** Should, **[C]** Could. If time runs short, build every [M] item first, then [S]. Leave [C] items until everything else works.

---

## 1. Overview

### 1.1 Problem statement
In lectures and lab sessions, students who are confused rarely say so. They are worried about what classmates will think, or they don't want to slow the class down. The instructor has no live view of how well the class is following, so they move on from topics that did not land.

### 1.2 Product summary
PulseClass is a LAN-hosted web app that gives students an anonymous, registration-free way to tell the instructor how well they understand each topic and to ask questions.

- The instructor creates a **lecture** with 3–6 topics. Students join with a 6-character **PIN** or a QR code.
- Students tap **Got It**, **A Bit Confused** or **Lost** for each topic. They can also post short anonymous questions and upvote questions from classmates.
- The instructor's **Confusion Map** shows one coloured, scored bar per topic, plus a ranked question queue. Both refresh every 3 seconds.
- Ending the lecture locks all student input and produces a **post-lecture summary**.

### 1.3 Goals
1. Students can give feedback without any barrier: no account, no name, and at most one PIN to type.
2. The instructor sees the class's comprehension of each topic within seconds.
3. Questions reach the instructor ranked by peer interest, and abusive or answered questions can be cleared.
4. Each of HTML5, CSS3, JavaScript, Bootstrap 5, PHP 8 and MySQL is used visibly and meaningfully (see §3.2).

### 1.4 Success metrics
| # | Metric | Target | How it is verified |
| --- | --- | --- | --- |
| SM-1 | End-to-end live demo | 5 or more physical devices join over the LAN, vote and ask questions in one lecture, and the instructor ends it and opens the summary | Live demo |
| SM-2 | Feedback latency | A vote saved by the server appears on the instructor's Confusion Map within one instructor poll (3 s or less) | Stopwatch / observation, TC-06 |
| SM-3 | Correctness and technology coverage | All test cases in §14 pass, and every row of the Technology Mapping (§3.2) can be pointed to in the code | Test table sign-off |

---

## 2. Scope

### 2.1 In scope
- Instructor registration, login and logout; a dashboard listing the instructor's lectures.
- Lecture creation with a title and 3–6 topics, a random PIN, a join URL and a QR code.
- Student join by PIN or QR, with no account.
- Three-level voting per topic. A student can change a vote, but it is never counted twice.
- Anonymous questions (200 characters or fewer) with a posting throttle, peer upvotes (one per student), and instructor moderation (answer or hide).
- The live Confusion Map (polling) and ranked question queue.
- Ending a lecture, and a printable post-lecture summary.
- LAN deployment on XAMPP.

### 2.2 Could-have items (optional stretch, only after every [M] and [S] item passes)
- **Projector / large-display mode** for `live.php`: a CSS class that enlarges the PIN and the bars.
- **Pausing polls in a hidden tab** (`document.visibilityState`).
- **Blocking self-upvotes**: one extra `WHERE voter_token <> ?` check.
- **A cap of 10 questions per student per lecture**, using the same query pattern as the 30-second throttle.
- **CSV export** of the summary (`fputcsv` to `php://output`).
- **A CSS tile heatmap**: a CSS grid of topic tiles coloured by band, as an alternative view of the Confusion Map.

### 2.3 Out of scope / future work
- **Real-time and network infrastructure:** WebSockets or Server-Sent Events, HTTPS and certificates, and Content-Security-Policy headers.
- **Account features:** email verification, password reset, account deletion, login lockout and idle session timeout.
- **Lecture management:**
  - editing topics after creation;
  - reopening answered or hidden questions;
  - a "one active lecture per instructor" rule;
  - auto-ending stale lectures.
- **Analytics:** vote timelines and trends (only each student's latest vote per topic is stored), and exponential back-off or `last_change` polling optimisation.
- **Vote integrity:** preventing one person from voting through several devices or browsers (see Risk R1).
- **Integrations and platforms:** LMS integration, native mobile apps, and multiple instructors per lecture.

---

## 3. Technology Stack and Technology Mapping

### 3.1 Stack and constraints
| Layer | Choice |
| --- | --- |
| Server | XAMPP: Apache 2.4, **PHP 8.0 or later** (8.2 recommended), MariaDB 10.4+ or MySQL 8.0+ |
| Front end | HTML5, CSS3, vanilla JavaScript (ES2017: `fetch`, `async/await`, `const/let`; no modules, bundlers or transpilers) |
| UI framework | Bootstrap **5.3.x** (CSS plus `bootstrap.bundle.min.js`), **stored locally** in `assets/vendor/bootstrap/` |
| Approved third-party script | `assets/vendor/qrcode.min.js` (qrcodejs, MIT licence, dependency-free). This is the **only** third-party script besides Bootstrap. |
| Not allowed | PHP or JS frameworks, Composer packages, Node or npm build steps, jQuery, external APIs or CDNs at runtime |

### 3.2 Technology Mapping (grading reference)

| Technology | Responsible for | Where | Visible evidence for the evaluator |
| --- | --- | --- | --- |
| **HTML5** | Page structure and native form validation | All `.php` pages | Semantic `header`/`nav`/`main`/`section`/`footer`; forms using `required`, `maxlength`, `minlength`, `pattern`, `type="email"`, `type="password"`; `data-*` attributes that pass IDs to JS; `aria-pressed` and `aria-live`; `<meta name="viewport">`; `<meta name="csrf-token">` |
| **CSS3** (custom) | Visual identity beyond Bootstrap: band colours, motion, responsive and print layouts | `assets/css/style.css` (required, loaded on every page after Bootstrap) | See the required CSS deliverables in §3.3 |
| **Bootstrap 5** | Layout grid and UI components | All pages | `container`/`row`/`col-*`, `navbar`, `card`, `progress`/`progress-bar` with `bg-success`/`bg-warning`/`bg-danger`/`bg-secondary`, `btn-group` and `btn-lg`, `list-group`, `badge`, `collapse` ("Answered (n)"), `modal` (end-lecture confirmation), `toast`, `alert`, `table`, `spinner-border`, form validation classes (`was-validated`, `is-invalid`, `invalid-feedback`) |
| **JavaScript** | Everything asynchronous and dynamic in the browser | `assets/js/*.js` | A `fetch` wrapper (`api.js`) handling JSON, the CSRF header and error codes; `setTimeout` polling chains (3 s / 5 s); DOM rendering with `createElement` + `textContent`; `localStorage` restore of selected votes and upvotes; live character counter; "Add topic" / "Remove topic" fields (3–6); QR rendering; Bootstrap toast and modal driven through the JS API; client-side form validation |
| **PHP 8** | Server-rendered pages, the JSON API, security and business logic | `*.php`, `includes/`, `api/` | Sessions and cookie hardening; PDO prepared statements; `password_hash`/`password_verify`; `random_int` (PIN) and `random_bytes` (voter and CSRF tokens); `htmlspecialchars` in views; shared `header.php`/`footer.php` includes; JSON input and output helpers; score and band computation; summary computation |
| **MySQL** | Persistence and integrity | `sql/schema.sql`, queries in PHP | 6 InnoDB tables with foreign keys, `UNIQUE` constraints and `ENUM`s; upsert (`ON DUPLICATE KEY UPDATE`); `INSERT IGNORE`; a `LEFT JOIN` + `SUM`/`COUNT` aggregate; transactions |

### 3.3 Required custom CSS deliverables (`style.css`)
| # | Deliverable | Where it shows | Priority |
| --- | --- | --- | --- |
| CSS-1 | `:root` custom properties for the four band colours (`--pc-good`, `--pc-watch`, `--pc-attention`, `--pc-none`), used for the topic-card accent border and the summary band labels | Confusion Map, summary | [M] |
| CSS-2 | `transition` on progress-bar `width` and `background-color`, so the bars animate on every poll | Confusion Map | [M] |
| CSS-3 | `@keyframes` pulse animation on topic cards in the "Needs attention" band, switched off under `@media (prefers-reduced-motion: reduce)` | Confusion Map | [M] |
| CSS-4 | A mobile-first media query: vote buttons stack full-width below 576 px and sit side by side from 576 px up; `min-height: 48px` on vote buttons | Student page | [M] |
| CSS-5 | `@media print` for the summary: hide the navbar and buttons, print black on white, `break-inside: avoid` on tables and cards | Summary | [M] |
| CSS-6 | PIN typography: a large monospace PIN on the live page (`font-size: clamp(...)`, `letter-spacing`), and `text-transform: uppercase` on the PIN input | Live page, index | [S] |

---

## 4. User Roles and Permissions

There are two roles.
- **Instructor:** has an account and is authenticated by a PHP session.
- **Student:** has no account. A student is any browser that has opened the join page of an active lecture and so holds a server-issued **voter token** for that lecture in its PHP session.

The system cannot tell an instructor's browser from a student's on the student pages. Anyone who opens a join link is treated as a student for that lecture.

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

## 5. Screens and User Flows

### 5.1 Screen inventory
| Page | Who | Purpose | Key Bootstrap components | JS file |
| --- | --- | --- | --- | --- |
| `index.php` | Student | Enter the PIN; shows `?error=` alerts | card, form, alert | `forms.js` |
| `join.php?code=` | Student | Vote on topics, ask questions, upvote | card per topic, `btn-group`, `list-group`, `badge`, toast, alert | `api.js`, `student.js` |
| `instructor/register.php` | Instructor | Create an account | form, validation classes, alert | `forms.js` |
| `instructor/login.php` | Instructor | Log in | form, alert | `forms.js` |
| `instructor/dashboard.php` | Instructor | List own lectures; New / Open Live / End / Summary | table, badge, modal, empty-state card | `dashboard.js` |
| `instructor/create.php` | Instructor | Title plus 3–6 topics | form, input-group, validation classes | `forms.js`, `create.js` |
| `instructor/live.php?lecture_id=` | Owner | PIN, URL and QR; Confusion Map; question queue | progress, card, list-group, `collapse`, modal, toast, alert | `api.js`, `live.js` |
| `instructor/summary.php?lecture_id=` | Owner | Post-lecture report, printable | card, table, badge, alert | none (`window.print()` inline on the button is allowed) |
| `instructor/end.php` | Owner | POST-only handler; redirects to the summary | n/a | n/a |
| `instructor/logout.php` | Instructor | POST-only handler; redirects to login | n/a | n/a |

### 5.2 Instructor flow
1. Open `http://<LAN-IP>/pulseclass/instructor/login.php`. Register first if needed.
2. Log in and land on **Dashboard**.
3. Click **New Lecture**. Enter a title and 3–6 topics, then click **Create**.
4. Land on **Live** and project it. It shows the PIN in large type, the join URL and the QR code. The Confusion Map and question queue refresh every 3 s.
5. Click **Mark answered** or **Hide** on questions as the lecture goes on.
6. Click **End Lecture** and confirm in the modal. PulseClass shows the **Summary** page, which can be printed.
7. Return to Dashboard, then **Log out**.

### 5.3 Student flow
1. Scan the QR code, or open `http://<LAN-IP>/pulseclass/` and type the PIN. Either way, the student arrives at `join.php?code=K7QM3X`.
2. The page shows the lecture title and one card per topic. Behind the scenes, the server has issued an anonymous voter token.
3. Tap **Got It**, **A Bit Confused** or **Lost** on any topic. The chosen button stays highlighted. Tapping another option changes the vote.
4. Type a question. A counter shows `n/200`. Submit it, and watch the question list refresh every 5 s. Upvote other questions (once each).
5. When the instructor ends the lecture, the next poll replaces the controls with a "This session has ended" alert and polling stops.

---

## 6. Functional Requirements

Each requirement lists its priority and acceptance criteria (AC). Test-case references point to §14.

### Module 1: Instructor accounts and lectures

**FR-1.1 Registration [M]**
Fields: name (1–100 characters), email (valid format, 100 characters or fewer, unique), password (8 or more characters) and password confirmation.
- AC1: Passwords are stored with `password_hash($pw, PASSWORD_DEFAULT)`. Plain text is never stored.
- AC2: When validation fails, the form is shown again with Bootstrap `is-invalid` and messages, and earlier input (except passwords) is kept.
- AC3: A duplicate email shows "An account with this email already exists."
- AC4: On success, the browser is redirected to `login.php?registered=1`, which shows a success alert.
- Registration is open to anyone who can reach the server. This is an accepted lab-scope assumption (A4).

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
- AC2: The join URL is `http://` + `$_SERVER['HTTP_HOST']` + `APP_BASE_PATH` + `/join.php?code=` + code. It is HTML-escaped and passed to JS in `data-join-url`.
- AC3: [S] `live.js` renders a QR code of the join URL with `qrcode.min.js`.
- AC4: If `HTTP_HOST` is `localhost` or `127.0.0.1`, the page shows a warning alert: "Phones can't reach localhost. Open this page via your LAN IP." (TC-03)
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
- AC1: After each successful vote, JS saves `{"<topic_id>": "<understanding_level>"}` under `localStorage['pulse_votes_<CODE>']`. After each successful upvote, it saves the question ID in a JSON array under `localStorage['pulse_upvoted_<CODE>']`.
- AC2: On load, the page re-applies `.active` and `aria-pressed="true"` to the saved vote buttons and disables saved upvote buttons.
- AC3: `localStorage` is only a UI hint. If it is cleared, the server still holds the true vote, and a re-vote updates that vote.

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
- AC1: Clicking a button sends `POST api/submit_feedback.php` (§9.2.1) without reloading the page.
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
- AC2: The server trims the text, then rejects empty text, and text longer than 200 characters as measured by `mb_strlen($t, 'UTF-8')`, with 400 `INVALID_INPUT`.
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
- AC3: A repeat upvote from the same token returns 200 with `"counted": false`, and the count is unchanged. This holds even after `localStorage` is cleared (TC-12).
- AC4: Only `open` questions in the student's active lecture can be upvoted. Other questions return 404 `NOT_FOUND`.

### Module 5: Confusion Map (instructor live view)

**FR-5.1 Instructor polling [M]**
- AC1: `live.js` calls `GET api/get_live_stats.php?lecture_id=` every 3 s using `setTimeout` chaining. One response carries the topics, open questions, answered questions, lecture status and `active_voters`.
- AC2: On a 401 response, the page redirects to `login.php`.
- AC3: On a network error, the page shows one "Connection lost, retrying…" toast and keeps polling. When a poll succeeds again, it shows a "Reconnected" toast.
- AC4: If `status` is `ended`, polling stops and the page links to the summary.

**FR-5.2 Score [M]**
- AC1: PHP computes each topic's score exactly as defined in §7, in one shared function `compute_score()`. JS never recomputes it.

**FR-5.3 Bars and bands [M]**
- AC1: Each topic is a card with a Bootstrap `progress` bar.
  - For a scored topic, the bar's width is `score%`.
  - For a topic with no votes, the bar is full-width grey (`bg-secondary`) and labelled "No votes yet".
- AC2: Every bar always shows the number (for example `72%`) **and** the text label of its band, so colour is never the only signal. It also shows the counts: "22 · 7 · 1 (30 votes)".
- AC3: The "Needs attention" band adds the CSS-3 pulse. Bar width and colour animate (CSS-2).
- AC4: `aria-valuenow` is updated with the score, or removed when the score is `null` (TC-05, TC-06).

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
- AC4: A question that is no longer open cannot be moderated again; the endpoint returns its current status (§9.2.6).

**FR-6.3 Post-lecture summary [M]**
`summary.php?lecture_id=` (owner only) is computed on demand from existing tables. Nothing is stored. It shows:
- AC1 (header): title, PIN, created and ended times, duration (`ended_at − created_at` in minutes), and the number of voters. If the lecture is still active, an alert reads "Interim results — lecture still active".
- AC2 (overall comprehension): the vote-weighted score across all topics (§7.3), with its band, or "No data" if nobody voted.
- AC3 (lowest two topics): topics with at least one vote, ordered by score ascending, then lost votes descending, then `id` ascending. Fewer than two are shown if fewer topics have votes.
- AC4 (per-topic table): understood, confused, lost, total, score and band for each topic. A topic with no votes shows "No votes yet".
- AC5 (questions): the unresolved (`open`) questions ordered by upvotes descending, plus the counts of answered and hidden questions.
- AC6 (printing): a **Print** button calls `window.print()`, and CSS-5 makes the page printable (TC-16).

### Module 7: Cross-cutting UI states [M]

| Condition | HTTP / code | UI treatment |
| --- | --- | --- |
| Invalid PIN | `join.php` responds 302 → `index.php?error=invalid_code` | Bootstrap `alert-danger` on index |
| Lecture ended (join) | 302 → `index.php?error=ended` | `alert-warning` on index |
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

## 7. Scoring Formula, Bands and Worked Examples

### 7.1 Per-topic score
Let U, C and L be the counts of `understood`, `confused` and `lost` votes for a topic, and let N = U + C + L.

```
score = null                                   if N = 0
score = round( (100·U + 50·C + 0·L) / N )      if N > 0
```

In PHP:

```php
$score = $n === 0 ? null : (int) round((100 * $u + 50 * $c) / $n);
```

Notes on the formula:
- PHP `round()` rounds halves up: 79.5 becomes 80.
- The `(int)` cast keeps the JSON value an integer.
- A topic with no votes has score `null`. It is never 100, and it never counts toward any average or ranking.

### 7.2 Bands (applied to the rounded integer score)
| Band key (API `band`) | Score range | Label | Bar class | CSS variable |
| --- | --- | --- | --- | --- |
| `good` | 80–100 | Good | `bg-success` | `--pc-good` |
| `watch` | 60–79 | Watch | `bg-warning` | `--pc-watch` |
| `attention` | 0–59 | Needs attention (+ pulse) | `bg-danger` | `--pc-attention` |
| `none` | `null` | No votes yet | `bg-secondary` | `--pc-none` |

### 7.3 Overall (summary) score
The overall score is vote-weighted across all topics:

```
overall = round( Σ(100·U + 50·C) / Σ N )
```

If Σ N = 0, the overall score is `null` and the summary shows "No data". Topics with no votes add 0 to both sums, so they are excluded automatically.

This is **not** the mean of the topic scores. A topic with only 1 vote must not count as much as a topic with 30 votes.

### 7.4 Worked examples (these are acceptance tests; TC-05)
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

### 7.5 Canonical aggregate query
This query must keep topics that have zero votes, so it uses `LEFT JOIN`. It was verified on MariaDB 10.4.

```sql
SELECT t.id AS topic_id, t.topic_name,
       COALESCE(SUM(f.understanding_level = 'understood'), 0) AS understood,
       COALESCE(SUM(f.understanding_level = 'confused'),   0) AS confused,
       COALESCE(SUM(f.understanding_level = 'lost'),       0) AS lost,
       COUNT(f.id) AS total_votes
FROM topics t
LEFT JOIN feedback f ON f.topic_id = t.id
WHERE t.lecture_id = ?
GROUP BY t.id, t.topic_name
ORDER BY t.id;
```

To compute active voters:

```sql
SELECT COUNT(DISTINCT f.voter_token)
FROM feedback f
JOIN topics t ON t.id = f.topic_id
WHERE t.lecture_id = ?;
```

PHP casts every count with `(int)` before passing it to `compute_score()`.

---

## 8. Database Schema (final, runnable)

File: `sql/schema.sql`. It was verified by importing it into MariaDB 10.4.11 (XAMPP), and it is also compatible with MySQL 8.0.

Design notes:
- **Six tables.** `feedback` has no `lecture_id`: the lecture is always reached through `topics`.
- **Cascades.** All foreign keys use `ON DELETE CASCADE`. There is no account-deletion feature. If an instructor row is removed manually, all of their lectures, topics, votes and questions are removed too.
- **Timestamps.** `TIMESTAMP` values are stored in UTC and shown in the connection's `time_zone`, which `db.php` sets.

```sql
CREATE DATABASE IF NOT EXISTS pulse_class_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE pulse_class_db;

-- 1. Instructors
CREATE TABLE instructors (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_instructors_email UNIQUE (email)
) ENGINE=InnoDB;

-- 2. Lectures (one live class run; called "session" in the UI)
CREATE TABLE lectures (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id INT NOT NULL,
    title         VARCHAR(150) NOT NULL,
    lecture_code  CHAR(6) NOT NULL,
    status        ENUM('active', 'ended') NOT NULL DEFAULT 'active',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at      TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT uq_lectures_code UNIQUE (lecture_code),
    INDEX idx_lectures_instructor (instructor_id, created_at),
    CONSTRAINT fk_lectures_instructor
        FOREIGN KEY (instructor_id) REFERENCES instructors(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Topics (3-6 per lecture, immutable, displayed ORDER BY id)
CREATE TABLE topics (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    lecture_id INT NOT NULL,
    topic_name VARCHAR(100) NOT NULL,
    CONSTRAINT uq_topics_lecture_name UNIQUE (lecture_id, topic_name),
    CONSTRAINT fk_topics_lecture
        FOREIGN KEY (lecture_id) REFERENCES lectures(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Feedback (one row per voter per topic; re-votes update in place)
CREATE TABLE feedback (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    topic_id            INT NOT NULL,
    voter_token         CHAR(64) NOT NULL,
    understanding_level ENUM('understood', 'confused', 'lost') NOT NULL,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_feedback_voter_topic UNIQUE (topic_id, voter_token),
    CONSTRAINT fk_feedback_topic
        FOREIGN KEY (topic_id) REFERENCES topics(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Questions
CREATE TABLE questions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    lecture_id    INT NOT NULL,
    voter_token   CHAR(64) NOT NULL,
    question_text VARCHAR(200) NOT NULL,
    upvotes       INT UNSIGNED NOT NULL DEFAULT 0,
    status        ENUM('open', 'answered', 'hidden') NOT NULL DEFAULT 'open',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_questions_lecture_status (lecture_id, status),
    CONSTRAINT fk_questions_lecture
        FOREIGN KEY (lecture_id) REFERENCES lectures(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Question upvotes (one per voter per question)
CREATE TABLE question_upvotes (
    question_id INT NOT NULL,
    voter_token CHAR(64) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (question_id, voter_token),
    CONSTRAINT fk_upvotes_question
        FOREIGN KEY (question_id) REFERENCES questions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
```

**Constraint notes**
- Because of the `utf8mb4_unicode_ci` collation, `uq_topics_lecture_name` treats "Password Hashing" and "password hashing" as duplicates. This matches FR-1.4 and was verified.
- `VARCHAR(200)` counts characters, not bytes, so a 200-character Urdu or emoji question fits.

**`sql/seed.sql`** (demo data). The hash below is a real bcrypt hash of the password `Demo@1234`; it was verified with `password_verify`.

```sql
USE pulse_class_db;

INSERT INTO instructors (name, email, password_hash) VALUES
  ('Demo Instructor', 'demo@pulseclass.test',
   '$2y$10$If4Y8l4/GrrsodFRncAcF.gOdAaNd1iqySLOGyJUAj.MR3dEGiqUK');

INSERT INTO lectures (instructor_id, title, lecture_code) VALUES
  (1, 'Web Technologies Lecture 5: PHP PDO and MySQL', 'K7QM3X');

INSERT INTO topics (lecture_id, topic_name) VALUES
  (1, 'PHP PDO Database Connection'),
  (1, 'SQL Injection Prevention'),
  (1, 'Password Hashing');
```

**`$_SESSION` keys** (the only three keys allowed)

| Key | Type | Set by |
| --- | --- | --- |
| `instructor_id` | int | `login.php` |
| `csrf` | 64-hex string | `login.php` |
| `voter_tokens` | array mapping `lecture_id` to a 64-hex token | `join.php` |

---

## 9. API Contract

### 9.1 Conventions
- **Response type.** Every response from `api/*.php` is JSON: `Content-Type: application/json; charset=utf-8`. The API **never** returns an HTML page or redirect, and never contains PHP warnings: API files set `display_errors=0` and log errors with `error_log`.
- **Request bodies.** POST requests send `Content-Type: application/json`. `read_json_body()` decodes `php://input` and returns 400 `INVALID_INPUT` if the body is not a JSON object.
- **Envelopes.**
  - Success: `{"status":"success","data":{...}}`.
  - Error: `{"status":"error","code":"<CODE>","message":"<human readable>"}`.
  - JS branches on `code`, never on `message`.
- **Shared helpers** (`includes/functions.php`):
  - `json_ok($data)` and `json_error($http, $code, $message)` set the status and header, echo, and `exit`.
  - `require_method('GET'|'POST')` returns 405 and sets an `Allow` header when the method is wrong.
- **IDs.** JSON field names are `lecture_id`, `topic_id` and `question_id`. Timestamps use the format `YYYY-MM-DD HH:MM:SS` in the configured timezone.
- **Order of checks.**
  - Student endpoints: method → body/params → lecture exists → joined → lecture active → entity ownership → throttle.
  - Instructor endpoints: method → logged in → CSRF (POST only) → body/params → entity exists → owner.

**Error codes (complete list)**

| HTTP | `code` | Meaning |
| --- | --- | --- |
| 400 | `INVALID_INPUT` | Malformed JSON, a missing or invalid field, an empty or too-long question, or an unknown `understanding_level` or `action` |
| 401 | `UNAUTHENTICATED` | Instructor endpoint called while not logged in |
| 403 | `FORBIDDEN` | Logged in, but not the owner of the lecture |
| 403 | `CSRF_INVALID` | `X-CSRF-Token` header missing or wrong (`hash_equals` check) |
| 403 | `NOT_JOINED` | Student endpoint, but this PHP session holds no voter token for `lecture_id` |
| 404 | `NOT_FOUND` | Lecture, topic or question does not exist, or does not belong to the lecture; or the question is not open (upvote) |
| 405 | `METHOD_NOT_ALLOWED` | Wrong HTTP method |
| 410 | `LECTURE_ENDED` | Write attempted on an ended lecture |
| 429 | `TOO_FAST` | Question posted less than 30 s after the previous one |
| 500 | `SERVER_ERROR` | Unexpected exception; the details go only to `error_log` |

### 9.2 JSON endpoints

| # | Path | Method | Auth | Priority |
| --- | --- | --- | --- | --- |
| 9.2.1 | `api/submit_feedback.php` | POST | Student (joined) | M |
| 9.2.2 | `api/submit_question.php` | POST | Student (joined) | M |
| 9.2.3 | `api/upvote_question.php` | POST | Student (joined) | S |
| 9.2.4 | `api/get_questions.php` | GET | Student (joined) | S |
| 9.2.5 | `api/get_live_stats.php` | GET | Instructor + owner | M |
| 9.2.6 | `api/moderate_question.php` | POST | Instructor + owner + CSRF | S |

#### 9.2.1 `POST api/submit_feedback.php`
Request:
```json
{ "lecture_id": 12, "topic_id": 46, "understanding_level": "confused" }
```
Processing:
1. Run the standard checks.
2. Verify the topic belongs to the lecture with `SELECT 1 FROM topics WHERE id = ? AND lecture_id = ?`. If no row is found, return 404 `NOT_FOUND`.
3. Upsert the vote:
```sql
INSERT INTO feedback (topic_id, voter_token, understanding_level)
VALUES (?, ?, ?)
ON DUPLICATE KEY UPDATE understanding_level = ?;
```
Bind the level twice as positional parameters. Do not use `VALUES()`: MySQL 8.0.20+ deprecates it, and MariaDB does not support the `AS new` alias syntax.

Success 200:
```json
{ "status": "success", "data": { "topic_id": 46, "understanding_level": "confused" } }
```
Errors: 400 `INVALID_INPUT`, 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 410 `LECTURE_ENDED`, 500.

#### 9.2.2 `POST api/submit_question.php`
Request:
```json
{ "lecture_id": 12, "question_text": "What is the difference between PDO prepare and query?" }
```
Processing:
1. Run the standard checks.
2. Trim the text and check that `1 ≤ mb_strlen ≤ 200`.
3. Apply the throttle:
```sql
SELECT COUNT(*) FROM questions
WHERE lecture_id = ? AND voter_token = ? AND created_at > NOW() - INTERVAL 30 SECOND;
```
If the count is greater than 0, return 429.

4. Insert with `lecture_id`, the session token, and the raw trimmed text.

Success 200:
```json
{ "status": "success", "data": { "question_id": 108 } }
```
Errors: 400 `INVALID_INPUT`, 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 410 `LECTURE_ENDED`, 429 `TOO_FAST`, 500.

#### 9.2.3 `POST api/upvote_question.php`
Request:
```json
{ "lecture_id": 12, "question_id": 108 }
```
Processing:
1. Run the standard checks.
2. Check that the question exists with `lecture_id = ?` and `status = 'open'`. If not, return 404.
3. Inside a transaction, run `INSERT IGNORE INTO question_upvotes (question_id, voter_token) VALUES (?, ?)`.
4. If `rowCount() === 1`, run `UPDATE questions SET upvotes = upvotes + 1 WHERE id = ?`.
5. Commit, then read `upvotes` back.

Success 200 (first upvote):
```json
{ "status": "success", "data": { "question_id": 108, "upvotes": 8, "counted": true } }
```
A repeat upvote also returns 200, with `"counted": false` and the unchanged count.
Errors: 400, 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 410 `LECTURE_ENDED`, 500.

#### 9.2.4 `GET api/get_questions.php?lecture_id=12`
This endpoint is the student poll, called every 5 s. It answers 200 even when the lecture has ended, so the client can detect the end.
```sql
SELECT id AS question_id, question_text, upvotes, created_at
FROM questions
WHERE lecture_id = ? AND status = 'open'
ORDER BY upvotes DESC, created_at ASC, id ASC
LIMIT 50;
```
Success 200:
```json
{
  "status": "success",
  "data": {
    "lecture_status": "active",
    "questions": [
      { "question_id": 108, "question_text": "What is the difference between PDO prepare and query?",
        "upvotes": 7, "created_at": "2026-11-30 10:15:22" }
    ]
  }
}
```
Errors: 400 (`lecture_id` missing or not a positive integer), 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 500.

#### 9.2.5 `GET api/get_live_stats.php?lecture_id=12`
This endpoint is the instructor poll, called every 3 s.
- It returns all topics (§7.5 query plus `compute_score()` and `band_for()`), the open questions (as in §9.2.4), and up to 50 answered questions (`status='answered'`, ordered `upvotes DESC, id DESC`).
- Hidden questions are never returned.
- The topic and score values below are the worked examples from §7.4.

Success 200:
```json
{
  "status": "success",
  "data": {
    "lecture": { "lecture_id": 12, "title": "Web Technologies Lecture 5: PHP PDO and MySQL",
                 "lecture_code": "K7QM3X", "status": "active" },
    "active_voters": 31,
    "topics": [
      { "topic_id": 45, "topic_name": "PHP PDO Database Connection", "total_votes": 30,
        "score": 85, "band": "good",
        "breakdown": { "understood": 22, "confused": 7, "lost": 1 } },
      { "topic_id": 46, "topic_name": "SQL Injection Prevention", "total_votes": 28,
        "score": 32, "band": "attention",
        "breakdown": { "understood": 4, "confused": 10, "lost": 14 } },
      { "topic_id": 47, "topic_name": "Password Hashing", "total_votes": 1,
        "score": 0, "band": "attention",
        "breakdown": { "understood": 0, "confused": 0, "lost": 1 } },
      { "topic_id": 48, "topic_name": "Session Handling", "total_votes": 0,
        "score": null, "band": "none",
        "breakdown": { "understood": 0, "confused": 0, "lost": 0 } }
    ],
    "questions": [
      { "question_id": 108, "question_text": "What is the difference between PDO prepare and query?",
        "upvotes": 7, "created_at": "2026-11-30 10:15:22" }
    ],
    "answered": [
      { "question_id": 104, "question_text": "Is PDO faster than mysqli?",
        "upvotes": 3, "created_at": "2026-11-30 10:09:41" }
    ]
  }
}
```
Errors: 400, 401 `UNAUTHENTICATED`, 403 `FORBIDDEN`, 404 `NOT_FOUND`, 405, 500.

#### 9.2.6 `POST api/moderate_question.php`
Headers: `Content-Type: application/json`, `X-CSRF-Token: <value of meta csrf-token>`.

Request:
```json
{ "question_id": 108, "action": "answer" }
```
`action` is either `"answer"` (sets status `answered`) or `"hide"` (sets status `hidden`).

Processing:
1. Load the question and its lecture's `instructor_id`. If the question does not exist, return 404. If the logged-in instructor is not the owner, return 403 `FORBIDDEN`.
2. Run `UPDATE questions SET status = ? WHERE id = ? AND status = 'open'`.
3. If the question was already not open, make no change and return its current status.

Success 200:
```json
{ "status": "success", "data": { "question_id": 108, "status": "answered" } }
```
Errors: 400 `INVALID_INPUT`, 401, 403 `CSRF_INVALID`, 403 `FORBIDDEN`, 404, 405, 500.

### 9.3 Server-rendered PHP pages (form posts)
| Page | Methods | Auth | Input | Result |
| --- | --- | --- | --- | --- |
| `index.php` | GET | none | `?error=invalid_code\|ended` | PIN form; the form GETs `join.php` |
| `join.php` | GET | none | `code` | 200 student page, or 302 to `index.php?error=…` |
| `instructor/register.php` | GET, POST | none | `name`, `email`, `password`, `password_confirm` | 302 `login.php?registered=1`, or the form again with errors |
| `instructor/login.php` | GET, POST | none | `email`, `password` | 302 `dashboard.php`, or the generic error |
| `instructor/logout.php` | POST | login + CSRF | `csrf` | 302 `login.php` |
| `instructor/dashboard.php` | GET | login | none | Lecture table |
| `instructor/create.php` | GET, POST | login (+ CSRF on POST) | `title`, `topics[]`, `csrf` | 302 `live.php?lecture_id=`, or the form again with errors |
| `instructor/live.php` | GET | owner | `lecture_id` | Live page; 302 to summary if ended |
| `instructor/end.php` | POST | owner + CSRF | `lecture_id`, `csrf` | 302 `summary.php?lecture_id=` |
| `instructor/summary.php` | GET | owner | `lecture_id` | Summary page |

On pages, a missing login redirects to `login.php`. A non-owner gets a 403 page with an alert. An invalid CSRF token gets a 403 page reading "Your page expired. Reload and try again."

---

## 10. Security Requirements

All of these controls are **[M]**. Each is cheap and can be shown at the viva.

| ID | Requirement |
| --- | --- |
| SEC-1 | **PDO only.** `includes/db.php` creates one PDO per request with `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `DEFAULT_FETCH_MODE=FETCH_ASSOC` and charset `utf8mb4`. All queries with any variable input use prepared statements. String interpolation into SQL is forbidden. |
| SEC-2 | **Ownership on every instructor resource.** `require_owner($pdo, $lectureId)` is called by `live.php`, `end.php`, `summary.php` and `get_live_stats.php`. `moderate_question.php` does the same check through the question's lecture. The response is 401 if not logged in and 403 if not the owner (TC-13). |
| SEC-3 | **CSRF.** The `$_SESSION['csrf']` token is created at login. Forms carry it as `<input type="hidden" name="csrf">`. `fetch` POSTs send it as an `X-CSRF-Token` header, read from `<meta name="csrf-token">`. It is checked with `hash_equals`. Every state change uses POST. |
| SEC-4 | **Session hardening.** Before `session_start()`, call `session_set_cookie_params(['lifetime'=>0, 'path'=>APP_BASE_PATH.'/', 'httponly'=>true, 'samesite'=>'Lax'])`. Call `session_regenerate_id(true)` on login. Set `session.gc_maxlifetime` to 14400 (4 h), so a long lecture does not lose its voter tokens. Polling also keeps the session active. The `secure` flag is not set, because the demo runs on plain HTTP. |
| SEC-5 | **Passwords.** Use `password_hash(PASSWORD_DEFAULT)` and `password_verify`. Passwords must be 8 or more characters. Login failures show one generic message. |
| SEC-6 | **XSS.** Store user text raw (trimmed). PHP views escape output with `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')` through an `e()` helper. **JavaScript renders all user data with `textContent` or `createElement`. Using `innerHTML` with user data is forbidden.** All API responses use a JSON content type. Test: `<img src=x onerror=alert(1)>` displays literally on both the student and instructor pages (TC-10). |
| SEC-7 | **Server-issued voter tokens.** Tokens come from `bin2hex(random_bytes(32))`, one per lecture, stored only in `$_SESSION['voter_tokens']` and in DB rows. They are never accepted from the client, never returned and never displayed. |
| SEC-8 | **Lecture-state enforcement.** `require_active_lecture()` runs on all three student write endpoints and returns 410 `LECTURE_ENDED`. Topic and question IDs are validated against the lecture (FR-3.4, FR-4.4). |
| SEC-9 | **Abuse limits.** Questions: 200 characters or fewer, not empty, at most 1 per token per 30 s. Upvotes: at most 1 per token per question, enforced by the DB primary key. Votes: one row per token per topic, enforced by a DB unique key. |
| SEC-10 | **Error hygiene.** Exceptions are caught by an API-wide handler and logged with `error_log`, and the client receives 500 `SERVER_ERROR`. SQL, stack traces and file paths are never sent to the client. |

**Deliberately not adopted (lab scope):** HTTPS and the `secure` cookie flag, CSP headers, login lockout, idle timeout, and request-rate caps on votes. Votes are idempotent, so rate caps add nothing.

### 10.1 Anonymity statement
Use this wording in the app's footer and when presenting the project:

> PulseClass never asks students for a name, email or student ID. Its database stores no names, emails or IP addresses for students. Each student's browser gets a random code for each lecture. That code is kept on the server, and no screen or API shows it to anyone, including the instructor.

The statement is honest about its limits:
1. **One lecture's activity is linked.** Within one lecture, the same random code is attached to a student's votes, questions and upvotes. Someone with direct database access could see that "the same anonymous person" asked a question and voted Lost, but not who that person is. Codes are different in every lecture, so activity cannot be linked across lectures.
2. **Apache logs are outside the app.** Apache's access log, which the application does not control, records IP addresses and request times. A person with server access could try to correlate those times with database rows. PulseClass does not do this.
3. **One person can vote more than once.** One person using several devices or browsers counts as several voters (Risk R1).

So the accurate claim is "anonymous to the instructor within the app", not "untraceable".

---

## 11. Non-Functional Requirements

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

---

## 12. Project Directory Structure

```
pulseclass/
├── config.php                 # DB_HOST/DB_NAME/DB_USER/DB_PASS, APP_BASE_PATH ('/pulseclass'),
│                              # APP_TIMEZONE ('Asia/Karachi'), DB_TIME_ZONE ('+05:00')
├── index.php                  # Student PIN entry
├── join.php                   # Student lecture page (?code=)
├── includes/
│   ├── init.php               # Loads config + the files below; timezone; session params; session_start();
│   │                          # if IS_API: display_errors off + JSON exception handler
│   ├── db.php                 # db(): PDO factory (SEC-1) + SET time_zone = DB_TIME_ZONE
│   ├── auth.php               # require_login(), require_owner(), csrf_field(), csrf_check(),
│   │                          # voter_token($lectureId), require_active_lecture()
│   ├── functions.php          # e(), json_ok(), json_error(), read_json_body(), require_method(),
│   │                          # generate_code(), compute_score(), band_for(), overall_score()
│   ├── header.php             # <head> (Bootstrap + style.css), navbar, toast container
│   └── footer.php             # Bootstrap bundle, page scripts, anonymity note
├── instructor/
│   ├── register.php  login.php  logout.php  dashboard.php
│   └── create.php    live.php   end.php     summary.php
├── api/                       # JSON only; each file starts with define('IS_API', true);
│   ├── submit_feedback.php  submit_question.php  upvote_question.php
│   └── get_questions.php    get_live_stats.php   moderate_question.php
├── assets/
│   ├── css/style.css          # Required custom CSS (§3.3)
│   ├── js/
│   │   ├── api.js             # apiRequest(): fetch + JSON + CSRF header + error codes + 401 redirect; showToast()
│   │   ├── forms.js           # Bootstrap client-side validation; PIN uppercase
│   │   ├── student.js         # Voting, questions, counter, upvotes, 5 s poll, localStorage restore
│   │   ├── live.js            # 3 s poll, Confusion Map rendering, moderation, QR
│   │   ├── create.js          # Add/remove topic fields (3–6)
│   │   └── dashboard.js       # Fills the end-lecture modal's hidden lecture_id
│   └── vendor/
│       ├── bootstrap/css/bootstrap.min.css
│       ├── bootstrap/js/bootstrap.bundle.min.js
│       └── qrcode.min.js
└── sql/
    ├── schema.sql
    └── seed.sql
```

JavaScript finds the API through `<body data-api-base="api/">` on `join.php` and `<body data-api-base="../api/">` on instructor pages, so the paths are never hard-coded.

---

## 13. Deployment and LAN Demo Setup (XAMPP)

1. **Install XAMPP with PHP 8.x.** Check with `C:\xampp\php\php.exe -v`. An older XAMPP bundle with PHP 7.4 does **not** meet the stack constraint. Start Apache and MySQL from the XAMPP Control Panel.
2. **Copy the project** to `C:\xampp\htdocs\pulseclass\`. Put the Bootstrap 5.3.x dist files and `qrcode.min.js` into `assets/vendor/`. This is a one-time download, and after it no internet is needed.
3. **Create the database.** Open phpMyAdmin (`http://localhost/phpmyadmin`), then Import `sql/schema.sql`, then `sql/seed.sql`.
4. **Configure.** Edit `config.php`: set the DB credentials (XAMPP default: `root` with an empty password), `APP_BASE_PATH = '/pulseclass'`, the timezone and the DB offset. The app sets the offset on each connection with `SET time_zone = '+05:00'`, because XAMPP's MariaDB has no named-timezone tables.
5. **Find the LAN IP.** Run `ipconfig` and note the IPv4 address of the Wi-Fi adapter, for example `192.168.1.20`.
6. **Open the firewall.** Allow "Apache HTTP Server" (`httpd.exe`) through Windows Defender Firewall on **Private** networks, and set the Wi-Fi network profile to Private.
7. **Open the app via the LAN IP, not localhost.** On the instructor laptop, go to `http://192.168.1.20/pulseclass/instructor/login.php` and log in as `demo@pulseclass.test` / `Demo@1234`. The QR code and URL will then contain the reachable address. The live page warns if it was opened via localhost.
8. **Connect the students.** Students join the same Wi-Fi network. If campus Wi-Fi blocks device-to-device traffic (client isolation), turn on Windows **Mobile Hotspot** on the laptop or use a phone hotspot, and use the laptop's IP on that network. For the Windows hotspot this is usually `192.168.137.1`.
9. **Single-machine fallback.** Use several *different* browsers or browser profiles as students. All incognito windows of one browser share one cookie jar, so they count as one student.

---

## 14. Test Plan (manual)

The preconditions for every test are: the seed data is loaded, the app is opened via the LAN IP, and DevTools is available for crafted requests.

| ID | Area | Steps | Expected result |
| --- | --- | --- | --- |
| TC-01 | Auth | 1. Register a new instructor. 2. Log in with a wrong password. 3. Log in correctly. 4. Log out. 5. Press Back and reload. | 2: "Invalid email or password." 3: dashboard. 5: redirected to the login page, and a DevTools `fetch` to `api/get_live_stats.php?lecture_id=1` returns JSON 401 `UNAUTHENTICATED`. |
| TC-02 | Create | 1. Try to create a lecture with 2 topics. 2. Try duplicates "PDO" and "pdo". 3. Use DevTools to submit 7 topics. 4. Create a valid lecture with 4 topics. | 1–3: rejected with `is-invalid` messages, and no DB rows are added. 4: the live page shows a 6-character PIN made only of `ABCDEFGHJKMNPQRSTUVWXYZ23456789`. |
| TC-03 | QR / LAN | 1. Open the live page via `localhost`. 2. Open it via the LAN IP. 3. Scan the QR code with a phone. | 1: localhost warning alert. 3: the phone opens `join.php` for that lecture. |
| TC-04 | Join errors | 1. Enter PIN `ZZZZZZ`. 2. Enter a valid PIN in lowercase. 3. Enter the PIN of an ended lecture. | 1: "No session found with that PIN." 2: joins. 3: "That session has ended." |
| TC-05 | Scoring | On the 4-topic lecture from TC-02, use phpMyAdmin to insert feedback rows (distinct tokens) so that the topics have exactly 22/7/1, 4/10/14, 0/0/1 and 0/0/0 votes. Do not cast any other votes on this lecture. | The bars show 85 Good (green), 32 Needs attention (red, pulsing), 0 Needs attention, and a grey "No votes yet". |
| TC-06 | Live update | On the seed lecture (`K7QM3X`), vote "Lost" from a phone on a topic that has no votes. | Within 3 s or less, the instructor's bar for that topic changes from grey to red "0% · Needs attention". |
| TC-07 | Re-vote | Vote "Lost", then "Got It" on the same topic, then reload the student page. | `total_votes` stays the same and the breakdown moves. After the reload, "Got It" is still highlighted. There is 1 `feedback` row for that token and topic. |
| TC-08 | Cross-lecture topic | In DevTools, POST `submit_feedback` with this lecture's `lecture_id` and a `topic_id` from another lecture. | 404 `NOT_FOUND`; no row is written. |
| TC-09 | Question length | 1. Submit a 200-character question (any script, including Urdu or emoji). 2. Use DevTools to POST 201 characters. 3. Submit only spaces. | 1: accepted. 2 and 3: 400 `INVALID_INPUT`. |
| TC-10 | XSS | Submit `<img src=x onerror=alert(1)>` as a question. | It appears as literal text on both the student and instructor pages. No alert runs. |
| TC-11 | Throttle | Submit two questions within 30 s from one phone. | The second gets 429 `TOO_FAST` and a toast. After 30 s, posting works again. |
| TC-12 | Upvote integrity | 1. Upvote a question. 2. Clear localStorage and reload. 3. Upvote it again (or re-POST in DevTools). | The count goes up by exactly 1, and the second response has `"counted": false`. |
| TC-13 | Moderation and ownership | 1. Mark a question answered and hide another. 2. As a second instructor, open `live.php?lecture_id=<A's lecture>` and call `get_live_stats` for it. 3. POST `moderate_question` without `X-CSRF-Token`. | 1: both leave the student feed within 5 s or less; the answered one appears under "Answered (1)". 2: 403 page / 403 `FORBIDDEN`. 3: 403 `CSRF_INVALID`. |
| TC-14 | End lecture | 1. End the lecture via the modal. 2. Watch an open student page. 3. Use DevTools to replay a vote and an upvote. | 1: redirected to the summary. 2: within 5 s or less, the "This session has ended" alert appears and the controls are gone. 3: 410 `LECTURE_ENDED`. |
| TC-15 | Not joined | From a browser that never opened the join page, POST `submit_feedback` for the lecture. | 403 `NOT_JOINED`. |
| TC-16 | Summary | End the TC-05 lecture, which still has exactly the TC-05 votes (22/7/1, 4/10/14, 0/0/1, 0/0/0). Open its summary, then Print preview. | Overall **58** Needs attention. Lowest two: the 0/0/1 topic (0), then the 4/10/14 topic (32). The empty topic is excluded and labelled "No votes yet". Open questions are listed by upvotes. The print preview has no navbar or buttons. |

---

## 15. Risks, Assumptions and Glossary

### 15.1 Risks
| ID | Risk | Likelihood / Impact | Mitigation |
| --- | --- | --- | --- |
| R1 | Ballot stuffing: one person votes through several browsers or devices, or clears cookies to get a new token | Medium / Medium | One vote per token per topic; tokens issued by the server only. The instructor compares "Voters: N" with the headcount. The limitation is stated in §10.1. |
| R2 | Campus Wi-Fi client isolation stops phones from reaching the laptop | High / High | Laptop or phone hotspot (§13 step 8); multi-browser fallback |
| R3 | No internet access in the lab | Medium / High | All assets vendored; no CDN or external API |
| R4 | Spam or abusive anonymous questions | Medium / Medium | 200-character limit, 30 s throttle, instructor **Hide** |
| R5 | Instructor opens the app via `localhost`, so the QR code is unreachable | High / Medium | Live-page warning (FR-1.6 AC4); deployment step 7 |
| R6 | A PHP session expires mid-lecture, a student gets a new token and could be counted twice | Low / Low | `gc_maxlifetime` 4 h; polling refreshes the session |
| R7 | The installed XAMPP bundles PHP 7.x | Medium / High (breaks the stack constraint) | Check `php -v` before M1 (§13 step 1) |
| R8 | PHP notices leak into JSON and break `JSON.parse` | Medium / Medium | `display_errors=0` for the API, `error_log`, and the JSON exception handler |

### 15.2 Assumptions
- A1: The instructor laptop runs XAMPP, and every participant is on the same LAN or hotspot.
- A2: A class has at most 100 students.
- A3: Participants use modern browsers (NFR-6).
- A4: Anyone who can reach the server may register as an instructor. This is acceptable in lab scope.
- A5: Apache access logs are outside the application's scope.
- A6: Topics are fixed once a lecture is created.
- A7: The timezone is Asia/Karachi (UTC+05:00, no daylight saving). Change `config.php` if this is wrong.

### 15.3 Glossary
| Term | Meaning |
| --- | --- |
| **Lecture** | One live class run created by an instructor: a row in `lectures`. The UI calls it a "session". |
| **PHP session** | The server-side login and token store (`$_SESSION`), identified by a cookie. It is unrelated to a lecture. |
| **PIN / lecture code** | The 6-character code (`lectures.lecture_code`) students type or scan to join. |
| **Voter token** | A random 64-hex string that the server issues per lecture per browser. It anonymously ties a student's votes, questions and upvotes together, and it is never shown. |
| **Score** | A topic's comprehension value from 0 to 100, or `null` when there are no votes (§7.1). |
| **Band** | The score category: Good, Watch, Needs attention, or No votes yet (§7.2). |
| **Confusion Map** | The instructor's live grid of topic cards with coloured, scored progress bars. |
| **Poll** | A repeated `fetch` scheduled with `setTimeout` (instructor 3 s, student 5 s). |
| **Owner** | The instructor whose `id` equals `lectures.instructor_id`. |
| **CSRF token** | A random per-login value that must accompany every instructor state change. |

### 15.4 Milestones
| Milestone | Deliverables |
| --- | --- |
| **M1** | Schema and seed, `config.php`, the `includes/` files, header and footer, register/login/logout, dashboard shell, `style.css` skeleton (CSS-1) |
| **M2** | Create lecture (FR-1.4, FR-1.5), live page header with PIN, URL and QR (FR-1.6), `index.php` and `join.php` with token issuance (Module 2) |
| **M3** | Voting (Module 3), `get_live_stats`, Confusion Map with bands, transition and pulse (Module 5, CSS-2, CSS-3, CSS-4) |
| **M4** | Questions, throttle, student polling, upvotes, moderation (Module 4, FR-6.1, FR-6.2) |
| **M5** | End lecture, summary and print CSS (FR-1.7, FR-6.3, CSS-5), the states table (Module 7), the security checklist (§10), and the full test table (§14) |

---

## 16. Changelog vs. v1.0

### 16.1 Corrections and changes
| Change | Addresses |
| --- | --- |
| Fixed the worked example: 4/10/14 now scores **32** (900/28 = 32.14); the old value was 46. Added a verified worked-example table that is also an acceptance test. | C-1, C-48 |
| A topic with zero votes now scores `null` and shows a grey "No votes yet" bar, excluded from averages and rankings. It previously scored 100 and showed green. No minimum-sample rule. | C-2 |
| One table now maps each UI label to its stored enum and its weight (100/50/0). The duplicate 1.0/0.5/0.0 scheme was removed. | C-3 |
| Added the `question_upvotes` table: `INSERT IGNORE` plus a conditional increment. The upvote control is a button (no un-upvote), and `localStorage` is only a UI hint. | C-4 |
| `lecture_code CHAR(6)` uses `random_int` over a 31-character unambiguous alphabet and retries up to 5 times on SQLSTATE 23000. The example PIN is now `K7QM3X`, and the word "cryptographic" was removed. | C-5, C-6 |
| `is_answered` was replaced by `status ENUM('open','answered','hidden')`. Moderation is Answer or Hide, with no Reopen. Students see open questions only; the instructor gets a collapsible "Answered (n)" list. | C-7, C-11 |
| Voter tokens are now **issued by the server** per lecture in `$_SESSION`, and no payload carries one. Client-side token generation (old F-2.2 and F-2.3) was deleted. | C-8, C-14, C-15, C-22 |
| `join.php?code=` is a PHP page that resolves the PIN and embeds `lecture_id`. No JSON join endpoint. | C-9, C-24 |
| One instructor poll returns topics, open and answered questions, status and `active_voters`. | C-10 |
| The permission matrix was rewritten around the real enforcement mechanisms, and the unenforceable "instructor cannot vote" rule was dropped. | C-12 |
| The `sessions` table was renamed `lectures` (`lecture_id`, `lecture_code`). The `$_SESSION` keys are fixed, and a glossary was added. | C-13, C-52 |
| Spam control is now a 30 s question throttle (429) plus empty and length checks. Login lockout and vote rate caps are not adopted. | C-16 |
| Added a CSRF token (hidden field / `X-CSRF-Token`, `hash_equals`) and made POST mandatory for every state change. | C-17 |
| Added `require_owner()` to every instructor page and endpoint (401/403). | C-18 |
| Login hardening: `session_regenerate_id`, HttpOnly and SameSite cookie, POST logout, `PASSWORD_DEFAULT`, generic error, 8-character minimum. No idle timeout and no `secure` flag. | C-19 |
| XSS: user text is stored raw. PHP output uses `htmlspecialchars`, and JS **must use `textContent`** (no `innerHTML` with user data). JSON content type on all API responses. No CSP. | C-20 |
| Every student write checks that the lecture is active and returns 410. The student poll detects the end of the lecture. | C-21 |
| Registration is open to anyone, stated as assumption A4. | C-23 |
| Added a full endpoint inventory: 6 JSON endpoints plus 10 PHP pages, each with its contract. | C-24 |
| Topic-in-lecture validation for votes, and question-in-lecture validation for upvotes. | C-25 |
| QR codes come from one vendored `qrcode.min.js` and encode the LAN URL. No external QR API. | C-26 |
| Added the 5 s student poll with `setTimeout` chaining. | C-27 |
| Added a states-and-errors table (Module 7). The API always returns JSON. | C-28 |
| Vote and upvote state is restored from `localStorage`. No `my_votes` endpoint. | C-29 |
| Added the dashboard. The one-active-lecture rule and auto-end are deferred. | C-30 |
| Defined the summary: computed on demand, a vote-weighted overall score, the lowest-two tie-break, and printing. CSV export is a Could. | C-31 |
| Topic rules: 3–6 topics of 1–100 characters, no case-insensitive duplicates (also enforced by a DB `UNIQUE`), immutable, displayed `ORDER BY id`. | C-32 |
| Dropped `feedback.session_id`; the lecture is reached through `topics`. | C-33 |
| Added `ended_at`, `questions.voter_token`, `questions.status` and `question_upvotes`. `question_text` is now `VARCHAR(200)` checked with `mb_strlen`, with a counter in the UI. | C-34, C-35 |
| Added `INDEX(lecture_id, status)` on `questions`. The canonical `LEFT JOIN` aggregate query is included verbatim. | C-36, C-37 |
| One timezone is set in `config.php` and applied to the PDO connection. | C-38 |
| The `CASCADE` behaviour is documented. | C-39 |
| The NFRs are now measurable: 50-question cap, 300 ms checked in DevTools, 48 px buttons at 360 px. | C-40 |
| Added the deployment section: LAN IP, firewall, hotspot, fallback, relative paths. | C-41 |
| Polling intervals and capacity are stated. Back-off is deferred. | C-42 |
| Accessibility: number plus label on every bar, `aria-pressed`, `aria-live`, reduced motion. | C-43 |
| Browser matrix and ES2017 target stated; Bootstrap is vendored. | C-44 |
| Added the directory structure. | C-45 |
| Added the Technology Mapping and the required custom-CSS deliverables. | C-46 |
| API conventions: envelope, complete error-code list, check order. | C-47 |
| Added a test plan of 16 manual cases. Requirements carry concise acceptance criteria rather than Given/When/Then. | C-48 |
| Added a screen inventory and two user flows. No personas and no user stories. | C-49 |
| Added scope, out-of-scope, assumptions, constraints and a risk table. | C-50 |
| Added MoSCoW tags, milestones M1–M5 and three success metrics. | C-51 |
| Retitled the document as a PRD, added metadata, and replaced "engines" with "modules". The "absolute anonymity" claim was replaced with an honest statement. The name "Confusion Map" is kept. | C-52, C-15 |

### 16.2 Where the Finalizer departs from or extends the Defender's binding decisions
1. **The error code `SESSION_ENDED` is now `LECTURE_ENDED`.** After the table rename (C-13), "session" in a code invites confusion with an expired PHP session, which is `UNAUTHENTICATED`. The UI text still says "This session has ended".
2. **`get_live_stats` returns an `answered` array, not just `answered_count`.** The Defender also required a collapsible "Answered (n)" list. That list needs the items, so a count alone is not enough.
3. **Print CSS is [M], not [C].** The Defender listed `@media print` both as a required `style.css` deliverable (§4.8) and as a Could (C-51). The binding §4.8 wins, because it costs about 10 lines and makes CSS3 more visible.
4. **Logout is a POST with CSRF instead of a GET page.** This applies the Defender's own rule that every state change uses POST.
5. **Error codes were added where the Defender listed only statuses:** `NOT_JOINED` (403, no voter token for this lecture), `CSRF_INVALID` (403), `METHOD_NOT_ALLOWED` (405) and `SERVER_ERROR` (500). This lets JS react precisely.
6. **Finalizer additions not raised in the review.** Each one prevents a likely demo failure:
   - `session.gc_maxlifetime` set to 4 h (R6);
   - `session_write_close()` in API endpoints (NFR-9);
   - `display_errors=0` plus a JSON exception handler for the API (R8);
   - `(int) round()` for integer JSON scores;
   - a binding-twice upsert instead of `VALUES()` (MariaDB/MySQL compatibility);
   - a DB `UNIQUE(lecture_id, topic_name)`;
   - the localhost warning on the live page (R5);
   - the PHP 8 version check (R7);
   - a server-computed `band` field, so the thresholds live in one place;
   - a real bcrypt hash in `seed.sql`;
   - a fourth example topic (one Lost vote) in the API example, so that the vote-weighted overall score (58) visibly differs from a naive mean of the topic scores (39).
