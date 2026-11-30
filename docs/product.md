# Product

## 1. Problem

In lectures and lab sessions, students who are confused rarely say so. They are worried about what classmates will think, or they don't want to slow the class down. The instructor has no live view of how well the class is following, so they move on from topics that did not land.

## 2. Product summary

PulseClass is a LAN-hosted web app that gives students an anonymous, registration-free way to tell the instructor how well they understand each topic and to ask questions.

- The instructor creates a **lecture** with 3–6 topics. Students join with a 6-character **PIN** or a QR code.
- Students tap **Got It**, **A Bit Confused** or **Lost** for each topic. They can also post short anonymous questions and upvote questions from classmates.
- The instructor's **Confusion Map** shows one coloured, scored bar per topic, plus a ranked question queue. Both refresh every 3 seconds.
- Ending the lecture locks all student input and produces a **post-lecture summary**.

Context: this is a Web Lab Open-Ended Lab (OEL) project. HTML5, CSS3, vanilla JavaScript, Bootstrap 5 and PHP 8 (with MySQL/MariaDB) are **mandatory**, and each must be visibly used. See [architecture.md §2](architecture.md#2-technology-mapping-grading-reference).

## 3. Goals

1. Students can give feedback without any barrier: no account, no name, and at most one PIN to type.
2. The instructor sees the class's comprehension of each topic within seconds.
3. Questions reach the instructor ranked by peer interest, and abusive or answered questions can be cleared.
4. Each of HTML5, CSS3, JavaScript, Bootstrap 5, PHP 8 and MySQL is used visibly and meaningfully.

## 4. Success metrics

| # | Metric | Target | How it is verified |
| --- | --- | --- | --- |
| SM-1 | End-to-end live demo | 5 or more physical devices join over the LAN, vote and ask questions in one lecture, and the instructor ends it and opens the summary | Live demo |
| SM-2 | Feedback latency | A vote saved by the server appears on the Confusion Map within one instructor poll (3 s or less) | TC-06 |
| SM-3 | Correctness and technology coverage | All test cases in [testing.md](testing.md) pass, and every row of the Technology Mapping can be pointed to in the code | Test table sign-off |

## 5. Users and roles

| Role | Who | Identity | Needs |
| --- | --- | --- | --- |
| **Instructor** | Faculty or lab instructor running a lecture | An account (email + password), authenticated by a PHP session | Create lectures quickly, see confusion per topic live, handle questions, review a summary afterwards |
| **Student** | Anyone attending the lecture | No account. A browser that opened the join page of an **active** lecture holds a server-issued anonymous **voter token** for it | Signal confusion without being identified, ask questions, back up classmates' questions |

On the student pages, the system cannot tell an instructor's browser from a student's. Anyone who opens a join link is treated as a student for that lecture.

The permission matrix is in [requirements.md §1](requirements.md#1-permission-matrix).

## 6. Core workflows

### 6.1 Instructor
1. Open `http://<LAN-IP>/pulseclass/instructor/login.php`. Register first if needed.
2. Log in and land on **Dashboard**.
3. Click **New Lecture**. Enter a title and 3–6 topics, then click **Create**.
4. Land on **Live** and project it. It shows the PIN in large type, the join URL and the QR code. The Confusion Map and question queue refresh every 3 s.
5. Click **Mark answered** or **Hide** on questions as the lecture goes on.
6. Click **End Lecture** and confirm in the modal. PulseClass shows the **Summary** page, which can be printed.
7. Return to Dashboard, then **Log out**.

### 6.2 Student
1. Scan the QR code, or open `http://<LAN-IP>/pulseclass/` and type the PIN. Either way, the student arrives at `join.php?code=K7QM3X`.
2. The page shows the lecture title and one card per topic. Behind the scenes, the server has issued an anonymous voter token.
3. Tap **Got It**, **A Bit Confused** or **Lost** on any topic. The chosen button stays highlighted. Tapping another option changes the vote.
4. Type a question. A counter shows `n/200`. Submit it, and watch the question list refresh every 5 s. Upvote other questions (once each).
5. When the instructor ends the lecture, the next poll replaces the controls with a "This session has ended" alert and polling stops.

## 7. Screen inventory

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

## 8. Scope

### 8.1 In scope
- Instructor registration, login and logout; a dashboard listing the instructor's lectures.
- Lecture creation with a title and 3–6 topics, a random PIN, a join URL and a QR code.
- Student join by PIN or QR, with no account.
- Three-level voting per topic. A student can change a vote, but it is never counted twice.
- Anonymous questions (200 characters or fewer) with a posting throttle, peer upvotes (one per student), and instructor moderation (answer or hide).
- The live Confusion Map (polling) and ranked question queue.
- Ending a lecture, and a printable post-lecture summary.
- LAN deployment on XAMPP.

### 8.2 Could-have items (only after every [M] and [S] item passes)
- **Projector / large-display mode** for `live.php`: a CSS class that enlarges the PIN and the bars.
- **Pausing polls in a hidden tab** (`document.visibilityState`).
- **Blocking self-upvotes**: one extra `WHERE voter_token <> ?` check.
- **A cap of 10 questions per student per lecture**, using the same query pattern as the 30-second throttle.
- **CSV export** of the summary (`fputcsv` to `php://output`).
- **A CSS tile heatmap**: a CSS grid of topic tiles coloured by band, as an alternative view of the Confusion Map.

### 8.3 Out of scope / future work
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

## 9. Anonymity promise

Use this wording in the app footer and when presenting the project:

> PulseClass never asks students for a name, email or student ID. Its database stores no names, emails or IP addresses for students. Each student's browser gets a random code for each lecture. That code is kept on the server, and no screen or API shows it to anyone, including the instructor.

The promise has limits, and the docs state them honestly. The full statement is in [architecture.md §8.1](architecture.md#81-anonymity-statement). The accurate claim is "anonymous to the instructor within the app", not "untraceable".

## 10. Risks

| ID | Risk | Likelihood / Impact | Mitigation |
| --- | --- | --- | --- |
| R1 | Ballot stuffing: one person votes through several browsers or devices, or clears cookies to get a new token | Medium / Medium | One vote per token per topic; tokens issued by the server only. The instructor compares "Voters: N" with the headcount. The limitation is stated in the anonymity statement. |
| R2 | Campus Wi-Fi client isolation stops phones from reaching the laptop | High / High | Laptop or phone hotspot; multi-browser fallback ([integrations.md](integrations.md)) |
| R3 | No internet access in the lab | Medium / High | All assets vendored; no CDN or external API |
| R4 | Spam or abusive anonymous questions | Medium / Medium | 200-character limit, 30 s throttle, instructor **Hide** |
| R5 | Instructor opens the app via `localhost`, so the QR code is unreachable | High / Medium | Live-page warning (FR-1.6 AC4); deployment step 7 |
| R6 | A PHP session expires mid-lecture, a student gets a new token and could be counted twice | Low / Low | `gc_maxlifetime` 4 h; polling refreshes the session |
| R7 | The installed XAMPP bundles PHP 7.x (**confirmed: this machine has PHP 7.4.2**) | High / High (breaks the stack constraint) | Upgrade XAMPP before slice S0 ([open-questions.md](open-questions.md) Q1) |
| R8 | PHP notices leak into JSON and break `JSON.parse` | Medium / Medium | `display_errors=0` for the API, `error_log`, and the JSON exception handler |

## 11. Assumptions

- A1: The instructor laptop runs XAMPP, and every participant is on the same LAN or hotspot.
- A2: A class has at most 100 students.
- A3: Participants use modern browsers (NFR-6).
- A4: Anyone who can reach the server may register as an instructor. This is acceptable in lab scope (see open-questions Q4).
- A5: Apache access logs are outside the application's scope.
- A6: Topics are fixed once a lecture is created.
- A7: The timezone is Asia/Karachi (UTC+05:00, no daylight saving). This is not yet confirmed (open-questions Q3).

## 12. Glossary

| Term | Meaning |
| --- | --- |
| **Lecture** | One live class run created by an instructor: a row in `lectures`. The UI calls it a "session". |
| **PHP session** | The server-side login and token store (`$_SESSION`), identified by a cookie. It is unrelated to a lecture. |
| **PIN / lecture code** | The 6-character code (`lectures.lecture_code`) students type or scan to join. |
| **Voter token** | A random 64-hex string that the server issues per lecture per browser. It anonymously ties a student's votes, questions and upvotes together, and it is never shown. |
| **Score** | A topic's comprehension value from 0 to 100, or `null` when there are no votes. |
| **Band** | The score category: Good, Watch, Needs attention, or No votes yet. |
| **Confusion Map** | The instructor's live grid of topic cards with coloured, scored progress bars. |
| **Poll** | A repeated `fetch` scheduled with `setTimeout` (instructor 3 s, student 5 s). |
| **Owner** | The instructor whose `id` equals `lectures.instructor_id`. |
| **CSRF token** | A random per-login value that must accompany every instructor state change. |
