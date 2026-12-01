# Database

Engine: MariaDB 10.4+ (XAMPP) or MySQL 8.0+. Character set `utf8mb4`, collation `utf8mb4_unicode_ci`, InnoDB for every table.

## 1. Design notes

- **Six tables:** `instructors`, `lectures`, `topics`, `feedback`, `questions`, `question_upvotes`.
- **`lectures`, not `sessions`.** The word "session" is reserved for the PHP session. The UI still says "session" to users ([ADR-0004](decisions/0004-lectures-not-sessions.md)).
- **`feedback` has no `lecture_id`.** The lecture is always reached through `topics`, so a vote can never point at a lecture its topic doesn't belong to.
- **Cascades.** All foreign keys use `ON DELETE CASCADE`. There is no account-deletion feature. If an instructor row is removed manually, all of their lectures, topics, votes and questions are removed too.
- **Timestamps.** `TIMESTAMP` values are stored in UTC and shown in the connection's `time_zone`, which `db()` sets to `DB_TIME_ZONE`.
- **Strict mode.** `db()` also sets `sql_mode` to `STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION` for the app's connection, so an over-long string or a bad enum value is an error, never silently changed ([ADR-0010](decisions/0010-strict-sql-mode-per-connection.md)). PHP validates both first.
- **Question status** is an enum (`open`, `answered`, `hidden`) instead of an `is_answered` flag ([ADR-0008](decisions/0008-question-status-enum.md)).

## 2. Entity relationships

```
instructors 1───* lectures 1───* topics 1───* feedback      (UNIQUE topic_id + voter_token)
                      │
                      └────* questions 1───* question_upvotes   (PK question_id + voter_token)
```

## 3. Schema (`pulseclass/sql/schema.sql`)

This was verified by importing it into MariaDB 10.4.11 (XAMPP), and it is compatible with MySQL 8.0.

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

### Constraint notes
- Because of the `utf8mb4_unicode_ci` collation, `uq_topics_lecture_name` treats "Password Hashing" and "password hashing" as duplicates. This matches FR-1.4 and was verified.
- `VARCHAR(200)` counts characters, not bytes, so a 200-character Urdu or emoji question fits. PHP measures length with `mb_strlen($t, 'UTF-8')`.
- `lecture_code` uses `CHAR(6)` with the alphabet `ABCDEFGHJKMNPQRSTUVWXYZ23456789` (FR-1.5).
- `questions.upvotes` is a cached counter. The source of truth for who upvoted is `question_upvotes`, and the counter is only incremented when the `INSERT IGNORE` adds a row.

## 4. `$_SESSION` keys

These are the only three keys allowed. Adding a key requires an ADR.

| Key | Type | Set by |
| --- | --- | --- |
| `instructor_id` | int | `instructor/login.php` |
| `csrf` | 64-hex string | `instructor/login.php` |
| `voter_tokens` | array mapping `lecture_id` to a 64-hex token | `join.php` |

## 5. Seed data (`pulseclass/sql/seed.sql`)

The hash below is a real bcrypt hash of `Demo@1234`, verified with `password_verify`. The demo login is `demo@pulseclass.test` / `Demo@1234`.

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

## 6. Canonical queries

Use these queries exactly as written. Changing any of them means updating this document.

### 6.1 Per-topic aggregate (Confusion Map, summary)
This query must keep topics that have zero votes, so it uses `LEFT JOIN`.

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

PHP casts every count with `(int)` before passing it to `compute_score()`.

### 6.2 Active voters
```sql
SELECT COUNT(DISTINCT f.voter_token)
FROM feedback f
JOIN topics t ON t.id = f.topic_id
WHERE t.lecture_id = ?;
```

### 6.3 Vote upsert
```sql
INSERT INTO feedback (topic_id, voter_token, understanding_level)
VALUES (?, ?, ?)
ON DUPLICATE KEY UPDATE understanding_level = ?;
```
Bind the level twice as positional parameters. Do not use `VALUES()`: MySQL 8.0.20+ deprecates it, and MariaDB does not support the `AS new` alias syntax.

### 6.3a A voter's own votes (Phase 4 D2: join.php restores the pressed buttons)
```sql
SELECT f.topic_id, f.understanding_level
FROM feedback f
JOIN topics t ON t.id = f.topic_id
WHERE t.lecture_id = ? AND f.voter_token = ?;
```
The token comes from the session only. The result decides which button is pressed; the token is never output.

### 6.4 Topic belongs to lecture
```sql
SELECT 1 FROM topics WHERE id = ? AND lecture_id = ?;
```

### 6.5 Question throttle
```sql
SELECT COUNT(*) FROM questions
WHERE lecture_id = ? AND voter_token = ? AND created_at > NOW() - INTERVAL ? SECOND;
-- the interval is bound: QUESTION_THROTTLE_SECONDS (30)
```

### 6.6 Upvote (inside one transaction)
```sql
INSERT IGNORE INTO question_upvotes (question_id, voter_token) VALUES (?, ?);
-- only if rowCount() === 1:
UPDATE questions SET upvotes = upvotes + 1 WHERE id = ? AND status = 'open';
-- if that changes 0 rows, the question was moderated since the check: roll back, answer 404 (SEC-5-6)
```

### 6.7 Open-question feed
```sql
SELECT id AS question_id, question_text, upvotes, created_at
FROM questions
WHERE lecture_id = ? AND status = 'open'
ORDER BY upvotes DESC, created_at ASC, id ASC
LIMIT ?;   -- bound: QUESTION_LIST_LIMIT (50)
```

### 6.7a A voter's own upvotes (Phase 5 D1: get_questions marks them `upvoted`)
```sql
SELECT u.question_id
FROM question_upvotes u
JOIN questions q ON q.id = u.question_id
WHERE q.lecture_id = ? AND u.voter_token = ?;
```
The token comes from the session only and is never output.

### 6.8 Answered-question list (instructor only)
```sql
SELECT id AS question_id, question_text, upvotes, created_at
FROM questions
WHERE lecture_id = ? AND status = 'answered'
ORDER BY upvotes DESC, id DESC
LIMIT ?;   -- bound: QUESTION_LIST_LIMIT (50)
```

### 6.9 Moderate
```sql
UPDATE questions SET status = ? WHERE id = ? AND status = 'open';
```

### 6.9a Question counts by status (the summary, FR-6.3 AC5)
```sql
SELECT status, COUNT(*) AS n FROM questions WHERE lecture_id = ? GROUP BY status;
```

### 6.10 End lecture
```sql
UPDATE lectures SET status = 'ended', ended_at = CURRENT_TIMESTAMP
WHERE id = ? AND status = 'active';
```

## 7. Changing the schema

1. Edit `pulseclass/sql/schema.sql` **and** §3 of this document in the same change.
2. Add an ADR in `docs/decisions/` if the change affects identity, anonymity or a constraint that a test depends on.
3. Update every affected canonical query (§6), API contract ([api.md](api.md)) and test case ([testing.md](testing.md)).
4. Re-import the schema and seed into a fresh database and re-run the affected test cases.
