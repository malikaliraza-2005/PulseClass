<?php
/**
 * POST api/submit_feedback.php (api.md §2.1; FR-3.2 to FR-3.4).
 * Body: {"lecture_id": 12, "topic_id": 46, "understanding_level": "confused"}.
 * Checks, in the student order (api.md §1): method → body → lecture exists → joined →
 * lecture active → topic belongs to the lecture. Then one upsert (database.md §6.3):
 * a re-vote updates the same row, never adds one (FR-3.3).
 */
define('IS_API', true);
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

require_method('POST');

$body = read_json_body();
$lectureId = positive_int($body['lecture_id'] ?? null);
$topicId = positive_int($body['topic_id'] ?? null);
$level = $body['understanding_level'] ?? null;

if ($lectureId === 0 || $topicId === 0) {
    json_error(400, 'INVALID_INPUT', 'lecture_id and topic_id must be positive integers.');
}
if (!is_string($level) || !array_key_exists($level, VOTE_LEVELS)) {
    json_error(400, 'INVALID_INPUT', 'understanding_level must be understood, confused or lost.');
}

$pdo = db();
$lecture = find_lecture($pdo, $lectureId);
if ($lecture === null) {
    json_error(404, 'NOT_FOUND', 'That lecture does not exist.');
}

$voterToken = require_joined($lectureId);
session_write_close();   // NFR-9: the session is not needed after this

require_active_lecture($lecture);

$stmt = $pdo->prepare('SELECT 1 FROM topics WHERE id = ? AND lecture_id = ?');
$stmt->execute([$topicId, $lectureId]);
if ($stmt->fetchColumn() === false) {
    json_error(404, 'NOT_FOUND', 'That topic is not part of this lecture.');
}

// The level is bound twice: VALUES() is deprecated in MySQL and MariaDB has no AS alias.
$stmt = $pdo->prepare(
    'INSERT INTO feedback (topic_id, voter_token, understanding_level)
     VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE understanding_level = ?'
);
$stmt->execute([$topicId, $voterToken, $level, $level]);

json_ok(['topic_id' => $topicId, 'understanding_level' => $level]);
