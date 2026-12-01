# API Contract

There are two kinds of server interface:
- **JSON endpoints** in `api/`, called by `fetch` (§2);
- **Server-rendered PHP pages**, which handle GET and form POST with Post/Redirect/Get (§3).

## 1. Conventions

- **Response type.** Every response from `api/*.php` is JSON: `Content-Type: application/json; charset=utf-8`. The API **never** returns an HTML page or redirect, and never contains PHP warnings: API files set `display_errors=0` and log errors with `error_log`.
- **Unknown paths.** A request for any file under `api/` that does not exist gets 404 `NOT_FOUND` as JSON (`api/.htaccess` rewrites it to `api/not_found.php`). Apache's HTML error page is never shown.
- **Fatal errors.** A runtime fatal error in an API file (or in anything it includes after `init.php`) still returns 500 `SERVER_ERROR` as JSON, through a shutdown handler in `init.php`. A **parse error in the entry file itself** stops PHP before `init.php` runs, so it returns an empty 500 instead (error display is off in the root `.htaccess`, so no path leaks). `php -l` on every file is part of each slice's checklist, so this never ships. `api.js` treats it as `SERVER_ERROR`.
- **Request bodies.** POST requests send `Content-Type: application/json`. `read_json_body()` returns 400 `INVALID_INPUT` if the content type is anything else (a cross-site `<form>` can send `text/plain` or form-encoded bodies without a CORS preflight, never JSON; SEC-4-1), if the body is over 8 KB (SEC-4-3), or if it is not a JSON object.
- **Envelopes.**
  - Success: `{"status":"success","data":{...}}`.
  - Error: `{"status":"error","code":"<CODE>","message":"<human readable>"}`.
  - JS branches on `code`, never on `message`.
- **Shared helpers** (`includes/functions.php`):
  - `json_ok($data)` and `json_error($http, $code, $message)` set the status and header, echo, and `exit`.
  - `require_method('GET'|'POST')` returns 405 and sets an `Allow` header when the method is wrong.
- **IDs.** JSON field names are `lecture_id`, `topic_id` and `question_id`. All IDs are positive integers. Timestamps use the format `YYYY-MM-DD HH:MM:SS` in the configured timezone.
- **Voter tokens never appear** in any request or response ([ADR-0002](decisions/0002-server-issued-voter-tokens.md)).
- **Order of checks.**
  - Student endpoints: method → body/params → lecture exists → joined → lecture active → entity ownership → throttle.
  - Instructor endpoints: method → logged in → CSRF (POST only) → body/params → entity exists → owner.
- **Session lock.** Call `session_write_close()` once `$_SESSION` has been read (NFR-9).

### 1.1 Error codes (complete list)

Do not invent new codes. Adding one means updating this table, `api.js` and [requirements.md Module 7](requirements.md#module-7-cross-cutting-ui-states-m).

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

## 2. JSON endpoints

| # | Path | Method | Auth | Priority | FR |
| --- | --- | --- | --- | --- | --- |
| 2.1 | `api/submit_feedback.php` | POST | Student (joined) | M | FR-3.2–3.4 |
| 2.2 | `api/submit_question.php` | POST | Student (joined) | M | FR-4.1, 4.2 |
| 2.3 | `api/upvote_question.php` | POST | Student (joined) | S | FR-4.4 |
| 2.4 | `api/get_questions.php` | GET | Student (joined) | S | FR-4.3 |
| 2.5 | `api/get_live_stats.php` | GET | Instructor + owner | M | FR-5.1–5.4, FR-6.1 |
| 2.6 | `api/moderate_question.php` | POST | Instructor + owner + CSRF | S | FR-6.2 |

### 2.1 `POST api/submit_feedback.php`
Request:
```json
{ "lecture_id": 12, "topic_id": 46, "understanding_level": "confused" }
```
Processing:
1. Run the standard checks.
2. Verify the topic belongs to the lecture ([database.md §6.4](database.md#64-topic-belongs-to-lecture)). If not, return 404 `NOT_FOUND`.
3. Upsert the vote ([database.md §6.3](database.md#63-vote-upsert)).

Success 200:
```json
{ "status": "success", "data": { "topic_id": 46, "understanding_level": "confused" } }
```
Errors: 400 `INVALID_INPUT`, 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 410 `LECTURE_ENDED`, 500.

### 2.2 `POST api/submit_question.php`
Request:
```json
{ "lecture_id": 12, "question_text": "What is the difference between PDO prepare and query?" }
```
Processing:
1. Run the standard checks.
2. Trim the text and check that `1 ≤ mb_strlen ≤ 200`.
3. Apply the throttle ([database.md §6.5](database.md#65-question-throttle)). If the count is greater than 0, return 429.
4. Insert with `lecture_id`, the session token and the raw trimmed text.

Success 200:
```json
{ "status": "success", "data": { "question_id": 108 } }
```
Errors: 400 `INVALID_INPUT`, 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 410 `LECTURE_ENDED`, 429 `TOO_FAST`, 500.

### 2.3 `POST api/upvote_question.php`
Request:
```json
{ "lecture_id": 12, "question_id": 108 }
```
Processing:
1. Run the standard checks.
2. Check that the question exists with `lecture_id = ?` and `status = 'open'`. If not, return 404.
3. Inside a transaction, run `INSERT IGNORE` and the conditional increment ([database.md §6.6](database.md#66-upvote-inside-one-transaction)).
4. Commit, then read `upvotes` back.

Success 200 (first upvote):
```json
{ "status": "success", "data": { "question_id": 108, "upvotes": 8, "counted": true } }
```
A repeat upvote also returns 200, with `"counted": false` and the unchanged count.
Errors: 400, 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 410 `LECTURE_ENDED`, 500.

### 2.4 `GET api/get_questions.php?lecture_id=12`
This endpoint is the student poll, called every 5 s. It answers 200 even when the lecture has ended, so the client can detect the end. The query is [database.md §6.7](database.md#67-open-question-feed).

Success 200:
```json
{
  "status": "success",
  "data": {
    "lecture_status": "active",
    "questions": [
      { "question_id": 108, "question_text": "What is the difference between PDO prepare and query?",
        "upvotes": 7, "created_at": "2026-11-30 10:15:22", "upvoted": false }
    ]
  }
}
```
`upvoted` is `true` when this browser session already upvoted the question ([database.md §6.7a](database.md#67a-a-voters-own-upvotes); Phase 5 D1). The token is used in the query and never returned.

Errors: 400 (`lecture_id` missing or not a positive integer), 403 `NOT_JOINED`, 404 `NOT_FOUND`, 405, 500.

### 2.5 `GET api/get_live_stats.php?lecture_id=12`
This endpoint is the instructor poll, called every 2.5 s (Phase 4 D1).
- It returns all topics ([database.md §6.1](database.md#61-per-topic-aggregate-confusion-map-summary) plus `compute_score()` and `band_for()`), the open questions (§6.7), up to 50 answered questions (§6.8) and `active_voters` (§6.2).
- Hidden questions are never returned.
- The topic and score values below are the worked examples from [requirements.md §3.4](requirements.md#34-worked-examples-these-are-acceptance-tests-tc-05).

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

### 2.6 `POST api/moderate_question.php`
Headers: `Content-Type: application/json`, `X-CSRF-Token: <value of meta csrf-token>`.

Request:
```json
{ "question_id": 108, "action": "answer" }
```
`action` is either `"answer"` (sets status `answered`) or `"hide"` (sets status `hidden`).

Processing:
1. Load the question and its lecture's `instructor_id`. If the question does not exist, return 404. If the logged-in instructor is not the owner, return 403 `FORBIDDEN`.
2. Run the conditional update ([database.md §6.9](database.md#69-moderate)).
3. If the question was already not open, make no change and return its current status.

Success 200:
```json
{ "status": "success", "data": { "question_id": 108, "status": "answered" } }
```
Errors: 400 `INVALID_INPUT`, 401, 403 `CSRF_INVALID`, 403 `FORBIDDEN`, 404, 405, 500.

## 3. Server-rendered PHP pages

| Page | Methods | Auth | Input | Result |
| --- | --- | --- | --- | --- |
| `index.php` | GET | none | `?error=invalid_code\|ended` | PIN form; the form GETs `join.php` |
| `join.php` | GET | none | `code` | 200 student page, or 302 to `index.php?error=…` |
| `instructor/register.php` | GET, POST | none | `name`, `email`, `password`, `password_confirm` | 302 `login.php?registered=1`, or the form again with errors |
| `instructor/login.php` | GET, POST | none | `email`, `password` | 302 `dashboard.php`, or the generic error |
| `instructor/logout.php` | POST | login + CSRF | `csrf` | 302 `login.php`. A GET never logs out: it redirects to `dashboard.php` |
| `instructor/dashboard.php` | GET | login | none | Lecture table |
| `instructor/create.php` | GET, POST | login (+ CSRF on POST) | `title`, `topics[]`, `csrf` | 302 `live.php?lecture_id=`, or the form again with errors |
| `instructor/live.php` | GET | owner | `lecture_id` | Live page; 302 to summary if ended |
| `instructor/end.php` | POST | owner + CSRF | `lecture_id`, `csrf` | 302 `summary.php?lecture_id=` (also when it had already ended). A GET ends nothing: 302 `dashboard.php` (Phase 6 D7) |
| `instructor/summary.php` | GET | owner | `lecture_id` | Summary page |

- On pages, a missing login redirects to `login.php`.
- A non-owner gets a 403 page with an alert.
- An invalid CSRF token gets a 403 page reading "Your page expired. Reload and try again."

## 4. Front-end client contract (`assets/js/api.js`)

```text
apiRequest(path, { method = 'GET', body = null } = {}) -> Promise<data>
```
- It prefixes `path` with `document.body.dataset.apiBase`.
- For POST, it sends a JSON body and adds the `X-CSRF-Token` header from `<meta name="csrf-token">` when that tag is present.
- When the envelope's `status` is `success`, it resolves with `data`.
- Otherwise it rejects with an `Error` whose `.code` is the API `code` (or `NETWORK` if the request failed) and whose `.status` is the HTTP status.
- On 401, it redirects to the instructor `login.php` before rejecting.
- It aborts a request after **10 s** and rejects with code `NETWORK` (status 0), so a hung request cannot stall polling ([open-questions.md](open-questions.md) Q9).

```text
showToast(message, variant = 'secondary', link = null)
```
- Appends a Bootstrap toast to the single `aria-live="polite"` container and shows it.
- `link` (optional) is `{ href, text }`: one link after the message, built with `createElement`, for example **Rejoin** on a `NOT_JOINED` vote error (design.md §8).
