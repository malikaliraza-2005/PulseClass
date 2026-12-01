<?php
/**
 * Student lecture page (FR-2.2; design.md §6.2).
 * Looks the lecture up by code, gives this browser an anonymous voter token (kept
 * only in the session, never sent to the browser: SEC-7, ADR-0002) and shows the topics.
 * Each topic has the three vote buttons (FR-3.1), pressed from this browser's own votes
 * on the server (Phase 4 D2); student.js sends votes. Below the topics, the Questions
 * section (FR-4.1 to FR-4.3): the form is server-rendered, the feed is filled by student.js
 * from get_questions every 5 s. The sticky bar holds the Topics / Questions tabs (§6.2).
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
// Which button this browser pressed per topic (the token is used here and never output).
$myVotes = voter_votes(db(), $lectureId, (string) voter_token($lectureId));

// FR-3.1: the one table of labels, stored values and button styles (weights live in PHP only).
$voteOptions = [
    'understood' => ['label' => 'Got It',         'style' => 'btn-outline-success'],
    'confused'   => ['label' => 'A Bit Confused', 'style' => 'btn-outline-warning'],
    'lost'       => ['label' => 'Lost',           'style' => 'btn-outline-danger'],
];

$rootPath = '';
$pageTitle = mb_strimwidth((string) $lecture['title'], 0, 45, '…', 'UTF-8');
$meta = ['title' => $pageTitle, 'robots' => 'noindex,nofollow'];
$pageScripts = ['student.js'];
// The question feed poll (FR-4.3 AC1), read by student.js, never hard-coded there.
const QUESTION_POLL_MS = 5000;
$bodyData = [
    'lecture-id'   => $lectureId,
    'lecture-code' => (string) $lecture['lecture_code'],
    'join-url'     => 'join.php?code=' . rawurlencode((string) $lecture['lecture_code']),   // the Rejoin link
    'poll-ms'      => QUESTION_POLL_MS,
];

/* ---- view ---- */
require __DIR__ . '/includes/header.php';
?>
<div class="pc-student-bar">
    <div class="container-xxl py-2">
        <div class="pc-width-student">
            <p class="text-body-secondary mb-1">You're anonymous. Code <span class="pc-font-pin"><?= e($lecture['lecture_code']) ?></span></p>
            <nav aria-label="Sections" id="pc-tabs">
                <ul class="nav nav-pills pc-tabs">
                    <li class="nav-item"><a class="nav-link" href="#pc-topics">Topics</a></li>
                    <li class="nav-item"><a class="nav-link" href="#pc-questions">Questions <span class="badge rounded-pill pc-num pc-count-badge ms-1" id="pc-question-tab-count" hidden></span></a></li>
                </ul>
            </nav>
        </div>
    </div>
</div>
<div class="container-xxl py-4">
    <div class="pc-width-student">
        <h1 class="pc-fs-2 mb-4 text-break"><?= e($lecture['title']) ?></h1>
        <div class="alert alert-secondary" role="status" id="pc-ended" hidden>This session has ended. Thanks for taking part.</div>
        <div id="pc-topics" tabindex="-1">
        <h2 class="visually-hidden">Topics</h2>
        <ol class="list-unstyled mb-0">
<?php foreach ($topics as $topic): ?>
<?php $topicId = $topic['id']; $mine = $myVotes[$topicId] ?? null; ?>
            <li class="card mb-3">
                <div class="card-body">
                    <h3 class="pc-student-topic mb-3 text-break" id="topic-name-<?= $topicId ?>"><?= e($topic['topic_name']) ?></h3>
                    <div class="btn-group pc-vote-group w-100" role="group" aria-labelledby="topic-name-<?= $topicId ?>" data-topic-id="<?= $topicId ?>">
<?php foreach ($voteOptions as $level => $option): ?>
<?php $pressed = $mine === $level; ?>
                        <button type="button" class="btn btn-lg <?= e($option['style']) ?><?= $pressed ? ' active' : '' ?>" data-level="<?= e($level) ?>" aria-pressed="<?= $pressed ? 'true' : 'false' ?>"><span class="pc-vote-check" aria-hidden="true">✓ </span><?= e($option['label']) ?></button>
<?php endforeach; ?>
                    </div>
                </div>
            </li>
<?php endforeach; ?>
        </ol>
        </div>

        <section class="mt-5" id="pc-questions" aria-labelledby="questions-heading">
            <h2 class="pc-fs-2 mb-3" id="questions-heading" tabindex="-1">Questions</h2>
            <form id="pc-question-form" class="mb-4" novalidate>
                <label for="question-text" class="visually-hidden">Your question</label>
                <textarea class="form-control" id="question-text" name="question_text" rows="3"
                          maxlength="<?= QUESTION_MAX_CHARS ?>" data-warn-at="<?= QUESTION_WARN_CHARS ?>" placeholder="Ask the instructor anything about today's topics"
                          aria-describedby="question-count question-feedback"></textarea>
                <div id="question-feedback" class="invalid-feedback"></div>
                <div class="d-flex align-items-center justify-content-between gap-3 mt-2">
                    <p class="pc-num text-body-secondary mb-0" id="question-count">0/<?= QUESTION_MAX_CHARS ?></p>
                    <button type="submit" class="btn btn-primary" id="question-post">Post</button>
                </div>
            </form>
            <p class="text-body-secondary" id="pc-questions-loading"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Loading questions…</p>
            <p class="text-body-secondary" id="pc-questions-empty" hidden>No questions yet. Be the first to ask.</p>
            <ul class="list-group pc-question-list" id="pc-question-list" aria-labelledby="questions-heading"></ul>
        </section>
    </div>
</div>
<?php
require __DIR__ . '/includes/footer.php';
