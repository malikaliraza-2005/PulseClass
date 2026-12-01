<?php
/**
 * POST api/submit_question.php (api.md §2.2; FR-4.1, FR-4.2).
 * Body: {"lecture_id": 12, "question_text": "…"}.
 * Checks, in the student order (api.md §1): method → body → lecture exists → joined →
 * lecture active. Then the 30 s throttle (database.md §6.5) and one insert. The text is
 * stored raw, only trimmed (FR-4.1 AC3, ADR-0006): it is escaped where it is output.
 */
define('IS_API', true);
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

// FR-4.2: one question per voter per lecture in this many seconds.
const QUESTION_THROTTLE_SECONDS = 30;

require_method('POST');

$body = read_json_body();
$lectureId = positive_int($body['lecture_id'] ?? null);
$rawText = $body['question_text'] ?? null;

if ($lectureId === 0) {
    json_error(400, 'INVALID_INPUT', 'lecture_id must be a positive integer.');
}
// clean_text() trims ordinary and Unicode spaces, and returns '' for invalid UTF-8.
$text = is_string($rawText) ? clean_text($rawText) : '';
$length = mb_strlen($text, 'UTF-8');
if ($length < 1 || $length > QUESTION_MAX_CHARS) {
    json_error(400, 'INVALID_INPUT', 'question_text must be 1 to ' . QUESTION_MAX_CHARS . ' characters.');
}
if (!is_readable_text($text)) {   // SEC-5-1
    json_error(400, 'INVALID_INPUT', 'question_text must contain visible text and no control characters.');
}

$pdo = db();
$lecture = find_lecture($pdo, $lectureId);
if ($lecture === null) {
    json_error(404, 'NOT_FOUND', 'That lecture does not exist.');
}

$voterToken = require_joined($lectureId);
session_write_close();   // NFR-9: the session is not needed after this

require_active_lecture($lecture);

// FR-4.2 (database.md §6.5). Two posts in the same instant can both pass: accepted (Phase 5 D4).
$stmt = $pdo->prepare(
    'SELECT COUNT(*) FROM questions
      WHERE lecture_id = ? AND voter_token = ? AND created_at > NOW() - INTERVAL ' . QUESTION_THROTTLE_SECONDS . ' SECOND'
);
$stmt->execute([$lectureId, $voterToken]);
if ((int) $stmt->fetchColumn() > 0) {
    json_error(429, 'TOO_FAST', 'Please wait ' . QUESTION_THROTTLE_SECONDS . ' seconds between questions.');   // SEC-5-3
}

$stmt = $pdo->prepare('INSERT INTO questions (lecture_id, voter_token, question_text) VALUES (?, ?, ?)');
$stmt->execute([$lectureId, $voterToken, $text]);

json_ok(['question_id' => (int) $pdo->lastInsertId()]);
