<?php
/**
 * POST api/upvote_question.php (api.md §2.3; FR-4.4).
 * Body: {"lecture_id": 12, "question_id": 108}.
 * Checks, in the student order (api.md §1): method → body → lecture exists → joined →
 * lecture active → the question is open in this lecture (else 404, FR-4.4 AC4).
 * Then, in one transaction, INSERT IGNORE into question_upvotes and increment the cached
 * counter only when that insert added a row (database.md §6.6), so one voter counts once
 * however often the request is sent (FR-4.4 AC3, TC-12). The increment repeats the "open"
 * condition, so a question answered or hidden between the check and the write rolls the
 * whole upvote back and answers 404 (SEC-5-6). A lecture ending in that gap is the
 * SEC-4-2 race, handled with End lecture in Phase 6.
 */
define('IS_API', true);
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

require_method('POST');

$body = read_json_body();
$lectureId = positive_int($body['lecture_id'] ?? null);
$questionId = positive_int($body['question_id'] ?? null);

if ($lectureId === 0 || $questionId === 0) {
    json_error(400, 'INVALID_INPUT', 'lecture_id and question_id must be positive integers.');
}

$pdo = db();
$lecture = find_lecture($pdo, $lectureId);
if ($lecture === null) {
    json_error(404, 'NOT_FOUND', 'That lecture does not exist.');
}

$voterToken = require_joined($lectureId);
session_write_close();   // NFR-9: the session is not needed after this

require_active_lecture($lecture);

$stmt = $pdo->prepare("SELECT 1 FROM questions WHERE id = ? AND lecture_id = ? AND status = 'open'");
$stmt->execute([$questionId, $lectureId]);
if ($stmt->fetchColumn() === false) {
    json_error(404, 'NOT_FOUND', 'That question is not open in this lecture.');
}

$stillOpen = true;
$pdo->beginTransaction();
try {
    $insert = $pdo->prepare('INSERT IGNORE INTO question_upvotes (question_id, voter_token) VALUES (?, ?)');
    $insert->execute([$questionId, $voterToken]);
    $counted = $insert->rowCount() === 1;
    if ($counted) {
        $update = $pdo->prepare("UPDATE questions SET upvotes = upvotes + 1 WHERE id = ? AND status = 'open'");
        $update->execute([$questionId]);
        $stillOpen = $update->rowCount() === 1;
    }
    if ($stillOpen) {
        $pdo->commit();
    } else {
        $pdo->rollBack();   // moderated since the check: no upvote row, no count (SEC-5-6)
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;   // the API error handler logs it and answers 500 SERVER_ERROR
}
if (!$stillOpen) {
    json_error(404, 'NOT_FOUND', 'That question is not open in this lecture.');
}

$stmt = $pdo->prepare('SELECT upvotes FROM questions WHERE id = ?');
$stmt->execute([$questionId]);

json_ok([
    'question_id' => $questionId,
    'upvotes'     => (int) $stmt->fetchColumn(),
    'counted'     => $counted,
]);
