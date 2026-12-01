<?php
/**
 * POST api/moderate_question.php (api.md §2.6; FR-6.2).
 * Headers: Content-Type: application/json, X-CSRF-Token. Body: {"question_id": 108, "action": "answer"}.
 * Checks, in the instructor order (api.md §1): method → logged in → CSRF → body →
 * the question exists → the logged-in instructor owns its lecture (SEC-2).
 * Then one conditional update (database.md §6.9): only an open question changes. A question
 * that is no longer open is left alone and its current status is returned (FR-6.2 AC4).
 * No "lecture is active" check (Phase 5 D3).
 */
define('IS_API', true);
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

// FR-6.2: the request's action => the status it sets (ADR-0008).
const MODERATION_ACTIONS = ['answer' => 'answered', 'hide' => 'hidden'];

require_method('POST');
require_login();
csrf_check();

$body = read_json_body();
$questionId = positive_int($body['question_id'] ?? null);
$action = $body['action'] ?? null;

if ($questionId === 0) {
    json_error(400, 'INVALID_INPUT', 'question_id must be a positive integer.');
}
if (!is_string($action) || !array_key_exists($action, MODERATION_ACTIONS)) {
    json_error(400, 'INVALID_INPUT', 'action must be answer or hide.');
}

$pdo = db();
$stmt = $pdo->prepare('SELECT lecture_id FROM questions WHERE id = ?');
$stmt->execute([$questionId]);
$lectureId = $stmt->fetchColumn();
if ($lectureId === false) {
    json_error(404, 'NOT_FOUND', 'That question does not exist.');
}

require_owner($pdo, (int) $lectureId);   // 403 FORBIDDEN for another instructor's question
session_write_close();   // NFR-9: the session is not needed after this

$update = $pdo->prepare("UPDATE questions SET status = ? WHERE id = ? AND status = 'open'");
$update->execute([MODERATION_ACTIONS[$action], $questionId]);

// Changed or not (FR-6.2 AC4), the answer is the question's status now.
$stmt = $pdo->prepare('SELECT status FROM questions WHERE id = ?');
$stmt->execute([$questionId]);

json_ok(['question_id' => $questionId, 'status' => (string) $stmt->fetchColumn()]);
