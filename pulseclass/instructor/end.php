<?php
/**
 * End lecture (FR-1.7; api.md §3). POST only, from the End modal (includes/end_modal.php),
 * with the CSRF token (SEC-3) and the owner check (SEC-2). No view: it always redirects.
 * The update only changes an active lecture (database.md §6.10), so ending twice changes
 * nothing and still lands on the summary (FR-1.7 AC2). After this every student write gets
 * 410 LECTURE_ENDED and join.php turns new entrants away (FR-1.7 AC3). A write racing the
 * end can land just after ended_at: accepted (Phase 6 D2, SEC-4-2).
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

// A GET never ends a lecture (a link or prefetch must not; Phase 6 D7).
if (!is_post()) {
    redirect('dashboard.php');
}

require_login();
csrf_check();

$pdo = db();
$lecture = require_owner($pdo, lecture_id_param($_POST));

$stmt = $pdo->prepare("UPDATE lectures SET status = 'ended', ended_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'active'");
$stmt->execute([$lecture['id']]);

redirect('summary.php?lecture_id=' . $lecture['id']);
