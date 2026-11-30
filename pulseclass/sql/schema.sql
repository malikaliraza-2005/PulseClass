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
