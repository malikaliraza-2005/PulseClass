<?php
/**
 * Post-lecture summary (FR-6.3; design.md §6.6). Owner only (SEC-2). Computed on demand
 * from the existing tables; nothing is stored. Scores and bands come from compute_score(),
 * overall_score() and band_for() in PHP (requirements.md §3). An active lecture shows the
 * same page as interim results (Phase 6 D3). Print (CSS-5) uses the print rules in style.css.
 * All user text is escaped with e(); nothing is put into a <script> block (SEC-5-4).
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

const BAND_WORDS = ['good' => 'Good', 'watch' => 'Watch', 'attention' => 'Needs attention', 'none' => 'No votes yet'];

$pdo = db();
$lecture = require_owner($pdo, lecture_id_param($_GET));
$instructor = current_instructor();
$lectureId = $lecture['id'];

$topics = topic_stats($pdo, $lectureId);
$overall = overall_score($topics);
$overallBand = band_for($overall);
$reteach = reteach_topics($topics);
$voters = active_voters($pdo, $lectureId);
$counts = question_status_counts($pdo, $lectureId);
$openQuestions = lecture_questions($pdo, $lectureId, 'open');   // at most QUESTION_LIST_LIMIT (D4)
$askedAny = array_sum($counts) > 0;
$moreThanListed = $counts['open'] > count($openQuestions);
$noQuestionsText = $askedAny ? 'No unanswered questions.' : 'No questions were asked.';

// The view only prints these (CODE-6-2).
$topicRows = array_map(static fn(array $t): array => $t + ['voted' => $t['total_votes'] > 0], $topics);
$questionRows = array_map(static fn(array $q): array => $q + [
    'upvotes_spoken' => $q['upvotes'] . ($q['upvotes'] === 1 ? ' upvote' : ' upvotes'),
], $openQuestions);

// Times (Phase 6 D5): the server's clock. The duration is in whole minutes, rounded down
// (10:00:00 to 10:52:59 is 52 min; CODE-6-7).
$interim = $lecture['status'] !== 'ended' || $lecture['ended_at'] === null;
$started = new DateTimeImmutable((string) $lecture['created_at']);
if ($interim) {
    $timeText = 'Started ' . $started->format('j M Y, H:i') . ', still running';
} else {
    $ended = new DateTimeImmutable((string) $lecture['ended_at']);
    $timeText = $started->format('j M Y, H:i') . '–'
        . ($ended->format('Y-m-d') === $started->format('Y-m-d') ? $ended->format('H:i') : $ended->format('j M Y, H:i'));
    $minutes = intdiv(max(0, $ended->getTimestamp() - $started->getTimestamp()), 60);
    $timeText .= ' (' . ($minutes < 1 ? 'less than a minute' : $minutes . ' min') . ')';
}
$votersText = $voters . ($voters === 1 ? ' voter' : ' voters');

$rootPath = '../';
$pageTitle = 'Summary';
// "Summary: " (9) + 38 + " | PulseClass" (13) = 60, the SEO-1 limit (QA-6-1).
$meta = ['title' => 'Summary: ' . mb_strimwidth((string) $lecture['title'], 0, 38, '…', 'UTF-8'), 'robots' => 'noindex,nofollow'];
$pageScripts = ['summary.js'];
$showAnonymityNote = false;

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-xxl py-4 pc-summary">
<?php /* A layout table for print only (Phase 6 UI-6-1): its empty tfoot repeats at the foot
         of every printed page and reserves the space the fixed print footer sits in, so the
         footer never covers content. On screen it is display: block (style.css). */ ?>
<table class="pc-print-frame" role="presentation">
<tfoot><tr><td><div class="pc-print-footer-space"></div></td></tr></tfoot>
<tbody><tr><td>
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-2">
        <h1 class="mb-0 text-break" dir="auto"><?= e($lecture['title']) ?></h1>
        <button type="button" class="btn btn-outline-primary d-print-none" id="pc-print">Print</button>
    </div>
    <p class="text-body-secondary mb-4">Code <span class="pc-font-pin"><?= e($lecture['lecture_code']) ?></span>. <?= e($timeText) ?>. <?= e($votersText) ?>.</p>

<?php if ($interim): ?>
    <div class="alert alert-warning" role="status">Interim results. The lecture is still running.</div>
<?php endif; ?>

    <section class="mb-5" aria-labelledby="overall-heading">
        <h2 class="pc-fs-1 mb-2" id="overall-heading">Overall comprehension</h2>
<?php if ($overall === null): ?>
        <p class="mb-0 pc-fs-2 fw-bold">No data</p>
<?php else: ?>
        <p class="mb-0 d-flex align-items-baseline gap-3">
            <span class="pc-fs-3 fw-bold pc-num"><?= $overall ?></span>
            <span class="pc-band" data-band="<?= e($overallBand) ?>"><span class="pc-band-chip" aria-hidden="true"></span><?= e(BAND_WORDS[$overallBand]) ?></span>
        </p>
<?php endif; ?>
    </section>

    <section class="mb-5 pc-keep" aria-labelledby="reteach-heading">
        <h2 class="pc-fs-1 mb-3" id="reteach-heading">Re-teach first</h2>
<?php if ($reteach === []): ?>
        <p class="text-body-secondary mb-0">No topic has votes yet.</p>
<?php else: ?>
        <ol class="pc-reteach mb-0" role="list">
<?php foreach ($reteach as $topic): ?>
            <li>
                <span class="pc-reteach-name text-break" dir="auto"><?= e($topic['topic_name']) ?></span>
                <span class="pc-num fw-bold pc-reteach-score"><?= $topic['score'] ?></span>
                <span class="pc-band" data-band="<?= e($topic['band']) ?>"><span class="pc-band-chip" aria-hidden="true"></span><?= e(BAND_WORDS[$topic['band']]) ?></span>
            </li>
<?php endforeach; ?>
        </ol>
<?php endif; ?>
    </section>

    <section class="mb-5" aria-labelledby="topics-heading">
        <h2 class="pc-fs-1 mb-3" id="topics-heading">All topics</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0 pc-summary-table" aria-labelledby="topics-heading">
                <thead>
                    <tr>
                        <th scope="col">Topic</th>
                        <th scope="col" class="text-end text-nowrap pc-col-count">Got it</th>
                        <th scope="col" class="text-end text-nowrap pc-col-count">Confused</th>
                        <th scope="col" class="text-end text-nowrap pc-col-count">Lost</th>
                        <th scope="col" class="text-end text-nowrap pc-col-count">Votes</th>
                        <th scope="col" class="text-end text-nowrap">Score</th>
                        <th scope="col">Band</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($topicRows as $topic): ?>
                    <tr>
                        <th scope="row" dir="auto"><?= e($topic['topic_name']) ?></th>
                        <td class="text-end pc-num pc-col-count"><?= $topic['voted'] ? $topic['breakdown']['understood'] : '–' ?></td>
                        <td class="text-end pc-num pc-col-count"><?= $topic['voted'] ? $topic['breakdown']['confused'] : '–' ?></td>
                        <td class="text-end pc-num pc-col-count"><?= $topic['voted'] ? $topic['breakdown']['lost'] : '–' ?></td>
                        <td class="text-end pc-num pc-col-count"><?= $topic['total_votes'] ?></td>
                        <td class="text-end pc-num fw-bold"><?= $topic['voted'] ? $topic['score'] : '–' ?></td>
                        <td><span class="pc-band text-nowrap" data-band="<?= e($topic['band']) ?>"><span class="pc-band-chip" aria-hidden="true"></span><?= e(BAND_WORDS[$topic['band']]) ?></span></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="questions-heading">
        <div class="d-flex flex-wrap align-items-baseline justify-content-between column-gap-4 row-gap-1 mb-3">
            <h2 class="pc-fs-1 mb-0" id="questions-heading">Unanswered questions (<span class="pc-num"><?= $counts['open'] ?></span>)</h2>
            <p class="text-body-secondary mb-0">Answered <?= $counts['answered'] ?>. Hidden <?= $counts['hidden'] ?>.</p>
        </div>
<?php if ($openQuestions === []): ?>
        <p class="text-body-secondary mb-0"><?= e($noQuestionsText) ?></p>
<?php else: ?>
<?php if ($moreThanListed): ?>
        <p class="text-body-secondary">Showing the <?= QUESTION_LIST_LIMIT ?> most upvoted.</p>
<?php endif; ?>
        <ul class="list-group list-group-flush pc-summary-questions" aria-labelledby="questions-heading">
<?php foreach ($questionRows as $question): ?>
<?php /* The same count-first item as the live queue (live.js makeAnswered(), design.md §7.7). */ ?>
            <li class="list-group-item px-0 pc-live-question">
                <span class="pc-live-question-votes pc-num"><span aria-hidden="true">▲ <?= $question['upvotes'] ?></span><span class="visually-hidden"><?= e($question['upvotes_spoken']) ?></span></span>
                <p class="pc-question-text mb-0" dir="auto"><?= e($question['question_text']) ?></p>
            </li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
    </section>

</td></tr></tbody>
</table>
    <p class="pc-print-footer" aria-hidden="true"><?= e($lecture['title']) ?>. Code <?= e($lecture['lecture_code']) ?>.</p>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
