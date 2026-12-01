<?php
/**
 * GET api/get_questions.php?lecture_id=12 (api.md §2.4; FR-4.3).
 * The student poll (every 5 s). Checks: method → lecture_id → lecture exists → joined.
 * There is no "active" check: it answers 200 for an ended lecture, so the page can see
 * the end (FR-4.3 AC3). Open questions only, at most 50 (database.md §6.7), each with
 * "upvoted" for this browser session (§6.7a; Phase 5 D1).
 */
define('IS_API', true);
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

require_method('GET');

$lectureId = lecture_id_param($_GET);
if ($lectureId === 0) {
    json_error(400, 'INVALID_INPUT', 'lecture_id must be a positive integer.');
}

$pdo = db();
$lecture = find_lecture($pdo, $lectureId);
if ($lecture === null) {
    json_error(404, 'NOT_FOUND', 'That lecture does not exist.');
}

$voterToken = require_joined($lectureId);
session_write_close();   // NFR-9: polling must not hold the session lock

$upvoted = voter_upvoted_ids($pdo, $lectureId, $voterToken);
$questions = [];
foreach (lecture_questions($pdo, $lectureId, 'open') as $question) {
    $question['upvoted'] = isset($upvoted[$question['question_id']]);
    $questions[] = $question;
}

json_ok([
    'lecture_status' => (string) $lecture['status'],
    'questions'      => $questions,
]);
