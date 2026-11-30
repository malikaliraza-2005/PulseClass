# PulseClass: System Requirements Specification

## 1. System Vision and Core Objectives

Modern higher education lectures and computer laboratory sessions frequently suffer from a persistent communication barrier: students who encounter difficulty understanding complex concepts rarely voice their confusion during class due to social anxiety, fear of peer judgment, or pacing pressures. Instructors, lacking real-time visibility into student comprehension, often proceed through dense curricula unaware that key topics have failed to register.

PulseClass addresses this structural friction by establishing an anonymous, zero-friction feedback channel between students and faculty. Operating within strict web technology constraints—utilising HTML5, CSS3, Bootstrap 5, Vanilla JavaScript, PHP 8, and MySQL—the system transforms passive lectures into data-driven feedback environments. The primary objective is to deliver real-time visual analytics to the instructor via a dynamic confusion map, while providing students with an instantaneous, anonymous interface for expressing comprehension levels and submitting prioritized questions.

---

## 2. User Roles and Permission Boundaries

To ensure security, operational efficiency, and low-friction usage during live lectures, PulseClass partitions system access into two distinct operational roles. Anonymous students require immediate, registration-free access to prevent attendance barriers, whereas instructors require authenticated session ownership to maintain administrative control over lecture environments.

The system enforces strict permission boundaries across all platform operations to preserve student privacy while guaranteeing administrative integrity for faculty members.

| Operational Action | Anonymous Student Role | Authenticated Instructor Role | Functional Enforcement Mechanism |
| --- | --- | --- | --- |
| Join Lecture Session | Authorized via PIN / QR | Authorized | Session code validation in MySQL database |
| Submit Topic Feedback | Authorized (Anonymous) | Unauthorized | Browser-generated voter token verification |
| Post Anonymous Questions | Authorized (Anonymous) | Unauthorized | Anti-spam text validation and session matching |
| Upvote Peer Questions | Authorized | Unauthorized | Upvote tracking via local token registry |
| Create & Manage Sessions | Unauthorized | Authorized | Active PHP session authentication check |
| Define Lecture Topics | Unauthorized | Authorized | Session ownership validation via PDO |
| View Live Confusion Map | Unauthorized | Authorized | Instructor-only dashboard authentication |
| Moderate Question Queue | Unauthorized | Authorized | Soft deletion and status flag updates |

---

## 3. Detailed Functional Requirements

The core functionality of PulseClass is structured across six primary operational engines. Each engine defines explicit inputs, processing rules, and expected outputs to guide full-stack software implementation.

### 3.1 Faculty Authentication and Session Management Engine

The session management engine governs instructor access and session lifecycle control. It enables faculty members to create, monitor, and conclude live lecture instances while generating low-barrier access keys for attending students.

* **F-1.1 Instructor Account Administration**: The system must provide secure registration and authentication mechanisms for instructors using email credentials and salted password hashes (`password_hash` using BCRYPT). Unauthenticated access attempts to instructor routes must immediately redirect to the authentication view.
* **F-1.2 Session Creation and Topic Definition**: Authenticated instructors must be capable of initializing a new lecture session by specifying a mandatory Course Title and entering between three and six discrete sub-topics (e.g., "HTML Form Validation", "PHP PDO Bindings", "SQL Injection Prevention").
* **F-1.3 Cryptographic PIN and Join Link Generation**: Upon session creation, the system must algorithmically generate a unique, six-character uppercase alphanumeric Session PIN (e.g., `WEB101`). The PIN must serve as the primary routing key for student entrance and map directly to an automatically formatted join URL.
* **F-1.4 Session State Lifecycle Control**: Sessions must support explicit state transitions between `active` and `ended`. Concluding a session immediately invalidates the Session PIN for new entrants and disables real-time feedback submissions.

### 3.2 Student Entrance and Anonymous Tokenization Engine

To eliminate participation friction, the student interface bypasses traditional account creation. Anonymity is preserved while preventing vote manipulation through client-side cryptographic tokenization.

* **F-2.1 Zero-Registration Entrance**: Students must be able to join an active session by entering a valid six-character Session PIN or navigating directly to the encoded join URL via QR code scanning, requiring no name, email, or personal identifiers.
* **F-2.2 Client-Side Unique Voter Tokenization**: Upon initial session entry, the student client interface must inspect local storage for an existing voter token. If absent, the browser must generate a 64-character pseudo-random cryptographic token and persist it in `localStorage`.
* **F-2.3 Token-Bound Endpoint Transmission**: Every asynchronous feedback payload transmitted from the student client must include the persistent voter token in the request header or JSON body to verify session continuity without compromising anonymity.

### 3.3 Three-Tier Real-Time Pulse Feedback Engine

The pulse feedback engine captures instantaneous comprehension signals across all assigned lecture topics. It provides students with a simple, three-tiered voting interface that operates concurrently across mobile and desktop viewports.

* **F-3.1 Categorical Feedback Options**: Each topic card rendered on the student interface must present three distinct, touch-optimized feedback actions carrying standardized numerical comprehension weights:
  * **Got It** (Positive Signal, Weight = 1.0)
  * **A Bit Confused** (Warning Signal, Weight = 0.5)
  * **Lost** (Critical Signal, Weight = 0.0)
* **F-3.2 Asynchronous Vote Dispatch**: Selecting a feedback option must trigger an immediate, non-blocking asynchronous HTTP POST request to the backend API without re-rendering or navigating away from the active page.
* **F-3.3 Database Idempotency and State Revision**: The backend processing script must handle repeated student votes idempotently. If a student submits a revised feedback selection for a topic within the same session, the system must execute an atomic update (`ON DUPLICATE KEY UPDATE`) modifying their previous selection rather than creating duplicate records.

### 3.4 Anonymous Question and Peer Upvoting Engine

The Q&A engine provides a dedicated channel for inquiry submission, allowing students to ask detailed questions and signal collective interest through peer upvoting.

* **F-4.1 Text-Restricted Question Submission**: Students must be able to submit text-based questions limited to a maximum length of 200 characters. The backend must sanitize all inputs to strip HTML markup and script tags prior to database insertion.
* **F-4.2 Peer Upvote Mechanism**: Each question entry rendered on the student Q&A feed must display an upvote counter and an interactive upvote toggle. Tapping the upvote toggle dispatches an asynchronous increment command to the database.
* **F-4.3 Client Upvote Tracking**: To prevent localized upvote flooding, the student interface must record upvoted question identifiers in `localStorage`, disabling the upvote control for previously endorsed items.

### 3.5 Dynamic Topic Confusion Heatmap Engine

The instructor dashboard transforms raw feedback metrics into a visual confusion map. This map provides immediate visual cues indicating which topics require pedagogical intervention during the live lecture.

* **F-5.1 Polling Aggregation Engine**: The instructor live dashboard must execute an automated background polling loop every three seconds, fetching consolidated vote tallies and question lists for the active session.
* **F-5.2 Weighted Comprehension Score Calculation**: For each topic in an active session, the backend must calculate the overall comprehension score percentage using the following mathematical formula:

$$Score = \begin{cases} 100, & \text{if } N_{total} = 0 \\ \text{round}\left( \frac{(N_{understood} \times 100) + (N_{confused} \times 50) + (N_{lost} \times 0)}{N_{total}} \right), & \text{if } N_{total} > 0 \end{cases}$$

where $N_{understood}$, $N_{confused}$, and $N_{lost}$ represent the counts of votes in each category, and $N_{total} = N_{understood} + N_{confused} + N_{lost}$.

* **F-5.3 Dynamic Visual Threshold Categorization**: The dashboard must dynamically assign color-coded contextual styles to each topic's progress bar based on its calculated comprehension score:
  * **Green Threshold ($Score \ge 80\%$)**: Indicates satisfactory comprehension across the classroom.
  * **Yellow Threshold ($60\% \le Score < 80\%$)**: Flags emerging confusion that warrants monitoring.
  * **Red Alert Threshold ($Score < 60\%$)**: Signals severe classroom confusion requiring immediate instructor explanation.

### 3.6 Question Moderation and Post-Lecture Analytics Engine

This engine handles live question prioritization during class and generates post-lecture summary metrics once instruction concludes.

* **F-6.1 Upvote-Ranked Queue Display**: The instructor's Q&A panel must render student questions sorted in descending order of upvote count, ensuring high-priority doubts appear at the top of the feed.
* **F-6.2 Live Question Resolution**: Instructors must be able to mark questions as "Answered" via a single click, which updates the database flag (`is_answered = 1`) and smoothly removes the item from active feeds.
* **F-6.3 Analytical Post-Class Summaries**: Concluding a session must lock all voting endpoints and compile a summary report highlighting the top two lowest-scoring topics, overall class comprehension averages, and unresolved student inquiries.

---

## 4. Data and Persistence Specifications

The underlying data layer relies on a normalized relational MySQL database designed to maintain data integrity, enforce foreign key relationships, and execute high-frequency read/write operations during live polling.

```sql
CREATE DATABASE IF NOT EXISTS pulse_class_db 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE pulse_class_db;

-- 1. Instructors Table
CREATE TABLE instructors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Lecture Sessions Table
CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    session_code VARCHAR(10) NOT NULL UNIQUE,
    status ENUM('active', 'ended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sessions_instructor 
        FOREIGN KEY (instructor_id) REFERENCES instructors(id) 
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Lecture Topics Table
CREATE TABLE topics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    topic_name VARCHAR(100) NOT NULL,
    CONSTRAINT fk_topics_session 
        FOREIGN KEY (session_id) REFERENCES sessions(id) 
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Anonymous Topic Feedback Table
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    topic_id INT NOT NULL,
    understanding_level ENUM('understood', 'confused', 'lost') NOT NULL,
    voter_token VARCHAR(64) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_feedback_session 
        FOREIGN KEY (session_id) REFERENCES sessions(id) 
        ON DELETE CASCADE,
    CONSTRAINT fk_feedback_topic 
        FOREIGN KEY (topic_id) REFERENCES topics(id) 
        ON DELETE CASCADE,
    CONSTRAINT uq_voter_topic UNIQUE (topic_id, voter_token)
) ENGINE=InnoDB;

-- 5. Anonymous Questions Table
CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    question_text TEXT NOT NULL,
    upvotes INT NOT NULL DEFAULT 0,
    is_answered TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_questions_session 
        FOREIGN KEY (session_id) REFERENCES sessions(id) 
        ON DELETE CASCADE
) ENGINE=InnoDB;
```

---

## 5. Interface and API Contract Requirements

Communication between the Vanilla JavaScript frontend client and the PHP backend service is conducted strictly via asynchronous JSON API endpoints. The contracts defined below govern request formats, parameters, and response structures.

### 5.1 Vote Submission Endpoint

Receives student feedback votes and performs atomic database persistence.

* **Protocol & Path**: `POST /api/submit_feedback.php`
* **Headers**: `Content-Type: application/json`
* **Request JSON Payload Schema**:

```json
{
  "session_id": 12,
  "topic_id": 45,
  "understanding_level": "confused",
  "voter_token": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"
}
```

* **Success Response Schema (200 OK)**:

```json
{
  "status": "success",
  "message": "Feedback recorded successfully"
}
```

* **Error Response Schema (400 Bad Request)**:

```json
{
  "status": "error",
  "message": "Invalid input parameters or inactive session"
}
```

### 5.2 Real-Time Statistics Polling Endpoint

Supplies the instructor live dashboard with calculated comprehension metrics for all session topics.

* **Protocol & Path**: `GET /api/get_live_stats.php?session_id=12`
* **Response JSON Payload Schema (200 OK)**:

```json
{
  "status": "success",
  "session_id": 12,
  "session_title": "Web Technology Lecture 5: PHP PDO & MySQL",
  "data": [
    {
      "topic_id": 45,
      "topic_name": "PHP PDO Database Connection",
      "total_votes": 30,
      "score": 85,
      "breakdown": {
        "understood": 22,
        "confused": 7,
        "lost": 1
      }
    },
    {
      "topic_id": 46,
      "topic_name": "SQL Injection Prevention",
      "total_votes": 28,
      "score": 46,
      "breakdown": {
        "understood": 4,
        "confused": 10,
        "lost": 14
      }
    }
  ]
}
```

### 5.3 Question Submission and Retrieval Endpoints

Handles anonymous question posting and retrieval of active questions for a given lecture session.

* **Protocol & Path (Submission)**: `POST /api/submit_question.php`
* **Request JSON Payload Schema**:

```json
{
  "session_id": 12,
  "question_text": "What is the difference between PDO prepare and query functions?"
}
```

* **Response JSON Payload Schema (200 OK)**:

```json
{
  "status": "success",
  "question_id": 108,
  "message": "Question submitted successfully"
}
```

* **Protocol & Path (Retrieval)**: `GET /api/get_questions.php?session_id=12`
* **Response JSON Payload Schema (200 OK)**:

```json
{
  "status": "success",
  "data": [
    {
      "id": 108,
      "question_text": "What is the difference between PDO prepare and query functions?",
      "upvotes": 7,
      "is_answered": 0,
      "created_at": "2026-11-30 10:15:22"
    }
  ]
}
```

---

## 6. Non-Functional, Security, and Quality Assurance Requirements

To guarantee operational stability, high responsiveness, and strict adherence to security best practices during live university lectures, the system must conform to explicit quality standards.

### 6.1 Security and Data Integrity Requirements

* **SQL Injection Prevention**: All PHP backend handlers interacting with the MySQL database must strictly utilize PHP Data Objects (PDO) with prepared statements and parameter binding. Direct string interpolation into SQL queries is prohibited.
* **Cross-Site Scripting (XSS) Mitigation**: All dynamic string outputs rendered in HTML views (specifically student question text and topic titles) must be sanitized using `htmlspecialchars($input, ENT_QUOTES, 'UTF-8')`.
* **Session Security**: Instructor management endpoints must enforce active session validation (`session_start()`) and reject unauthorized direct URL access attempts.
* **Anonymity Protection**: The system must store no IP addresses, MAC addresses, or personal identifiable information (PII) within feedback or question records, guaranteeing absolute anonymity for student participants.

### 6.2 Performance and Client Responsiveness Standards

* **Polling Efficiency**: The 3-second AJAX polling mechanism executing on the instructor dashboard must complete request-response cycles in under 300 milliseconds over standard local network connections.
* **Lightweight Payloads**: JSON API response objects must remain under 10 Kilobytes per request to minimize network overhead during high-density classroom usage.
* **Mobile Viewport Optimization**: The student voting interface must utilize Bootstrap 5 responsive grid layouts, ensuring touch targets for voting buttons meet minimum dimensions of 48 by 48 pixels for mobile usability.
