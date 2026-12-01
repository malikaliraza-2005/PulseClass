<?php
/**
 * Student lecture page (FR-2.2; design.md §6.2).
 * Looks the lecture up by code, gives this browser an anonymous voter token (kept
 * only in the session, never sent to the browser: SEC-7, ADR-0002) and shows the topics.
 * Phase 3 shows topic names only; voting arrives in Phase 4, questions and the tab bar
 * in Phase 5 (Phase 3 D3).
 */
require __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lectures.php';

// FR-2.1 AC2: lowercase and surrounding spaces are fine.
$rawCode = $_GET['code'] ?? '';
$code = is_string($rawCode) ? strtoupper(trim($rawCode)) : '';

if (preg_match('/\A[A-Z0-9]{6}\z/', $code) !== 1) {
    redirect('index.php?error=invalid_code');
}
// Sent back with an error so the student's code stays in the box (UI-3-4).
$codeBack = '&code=' . rawurlencode($code);

$stmt = db()->prepare('SELECT id, title, lecture_code, status FROM lectures WHERE lecture_code = ?');
$stmt->execute([$code]);
$lecture = $stmt->fetch();

if ($lecture === false) {
    redirect('index.php?error=invalid_code' . $codeBack);
}
if ($lecture['status'] === 'ended') {
    redirect('index.php?error=ended' . $codeBack);
}

$lectureId = (int) $lecture['id'];
issue_voter_token($lectureId);

$topics = lecture_topics(db(), $lectureId);

$rootPath = '';
$pageTitle = mb_strimwidth((string) $lecture['title'], 0, 45, '…', 'UTF-8');
$meta = ['title' => $pageTitle, 'robots' => 'noindex,nofollow'];
$pageScripts = [];
$bodyData = [
    'lecture-id'   => $lectureId,
    'lecture-code' => (string) $lecture['lecture_code'],
];

/* ---- view ---- */
require __DIR__ . '/includes/header.php';
?>
<div class="pc-student-bar">
    <div class="container-xxl py-2">
        <p class="pc-width-student text-body-secondary mb-0">You're anonymous. Code <span class="pc-font-pin"><?= e($lecture['lecture_code']) ?></span></p>
    </div>
</div>
<div class="container-xxl py-4">
    <div class="pc-width-student">
        <h1 class="pc-fs-2 mb-4 text-break"><?= e($lecture['title']) ?></h1>
        <h2 class="visually-hidden">Topics</h2>
        <ol class="list-unstyled mb-0">
<?php foreach ($topics as $topic): ?>
            <li class="card mb-3" data-topic-id="<?= e((string) $topic['id']) ?>">
                <div class="card-body">
                    <h3 class="pc-student-topic mb-0 text-break"><?= e($topic['topic_name']) ?></h3>
                </div>
            </li>
<?php endforeach; ?>
        </ol>
    </div>
</div>
<?php
require __DIR__ . '/includes/footer.php';
