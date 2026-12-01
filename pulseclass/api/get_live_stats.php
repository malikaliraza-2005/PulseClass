<?php
/**
 * GET api/get_live_stats.php?lecture_id=12 (api.md §2.5; FR-5.1 to FR-5.4).
 * The instructor poll (every 2.5 s). Checks, in the instructor order (api.md §1):
 * method → logged in → params → lecture exists → owner. Scores and bands come from
 * compute_score() and band_for() in PHP; live.js only renders them.
 */
define('IS_API', true);
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

require_method('GET');
require_login();

$lectureId = lecture_id_param($_GET);
if ($lectureId === 0) {
    json_error(400, 'INVALID_INPUT', 'lecture_id must be a positive integer.');
}

$pdo = db();
$lecture = require_owner($pdo, $lectureId);
session_write_close();   // NFR-9: polling must not hold the session lock

json_ok([
    'lecture'       => [
        'lecture_id'   => $lecture['id'],
        'title'        => (string) $lecture['title'],
        'lecture_code' => (string) $lecture['lecture_code'],
        'status'       => (string) $lecture['status'],
    ],
    'active_voters' => active_voters($pdo, $lectureId),
    'topics'        => topic_stats($pdo, $lectureId),
    'questions'     => lecture_questions($pdo, $lectureId, 'open'),
    'answered'      => lecture_questions($pdo, $lectureId, 'answered'),
]);
