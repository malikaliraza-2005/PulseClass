<?php
/**
 * Live page (FR-1.6; design.md §6.3). Owner only (SEC-2).
 * The join panel (PIN, URL, QR, localhost warning, Hide join info) and the Confusion Map:
 * topic rows rendered in a neutral state, then filled by live.js from get_live_stats
 * every 2.5 s (FR-5.1; Phase 4 D1). The status line and "Voters: N" sit by the title
 * (Phase 4 D4). Under the join panel, the questions panel (FR-6.1; Phase 5 D7), filled from
 * the same poll, with Mark answered / Hide (FR-6.2, sent with the X-CSRF-Token header from
 * the csrf-token meta tag) and the "Answered (n)" collapse. End lecture sits in the title
 * row and opens the shared End modal (FR-1.7; Phase 4 D4, Phase 6 D1).
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lectures.php';

$lecture = require_owner(db(), lecture_id_param($_GET));
$instructor = current_instructor();

// FR-1.6 AC5: an ended lecture has no live view.
if ($lecture['status'] === 'ended') {
    redirect('summary.php?lecture_id=' . $lecture['id']);
}

$topics = lecture_topics(db(), $lecture['id']);

$code = (string) $lecture['lecture_code'];
$joinUrl = join_url($code);
$showLocalhostWarning = is_localhost_request();

$rootPath = '../';
$pageTitle = 'Live';
$meta = ['title' => 'Live: ' . mb_strimwidth((string) $lecture['title'], 0, 40, '…', 'UTF-8'), 'robots' => 'noindex,nofollow'];
$htmlClass = 'pc-live';
$vendorScripts = ['qrcode.min.js'];
$pageScripts = ['live.js'];
// The poll interval (Phase 4 D1) is read by live.js, never hard-coded there.
const LIVE_POLL_MS = 2500;
$bodyData = [
    'lecture-id' => $lecture['id'],
    'poll-ms'    => LIVE_POLL_MS,
];
$headerContainer = 'container-fluid px-lg-4';   // the header lines up with the full-width page (UI-4-10)
$preloadPinFont = true;
$showAnonymityNote = false;

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-lg-4 py-2">
    <div class="d-flex flex-wrap align-items-baseline column-gap-4 row-gap-1 mb-2">
        <h1 class="mb-0 me-auto text-break"><?= e($lecture['title']) ?></h1>
        <p class="text-body-secondary mb-0" id="pc-empty-note" hidden>Waiting for votes. Share the join code.</p>
        <p class="mb-0 pc-num" id="pc-voters">Voters: <span id="pc-voters-count">–</span></p>
        <p class="mb-0 pc-status" role="status" id="pc-status">
            <span class="visually-hidden" id="pc-status-sr"></span>
            <span aria-hidden="true" class="pc-num" id="pc-status-text">Connecting…</span>
        </p>
        <button type="button" class="btn btn-outline-danger" id="pc-end-open" data-bs-toggle="modal" data-bs-target="#pc-end-modal">End lecture</button>
    </div>
    <div class="alert alert-secondary" role="status" id="pc-ended" hidden>Lecture ended. <a class="alert-link" href="summary.php?lecture_id=<?= e((string) $lecture['id']) ?>">View summary</a></div>

<?php if ($showLocalhostWarning): ?>
    <div class="alert alert-warning" role="alert">Phones can't reach localhost. Open this page using your laptop's network address, for example http://192.168.1.20/pulseclass/.</div>
<?php endif; ?>

    <!-- DOM order join, map, questions = the order below lg (§6.3); from lg the map is the left
         column and join and questions stack on the right (.pc-live-grid). -->
    <div class="pc-live-grid">
        <div class="pc-live-join">
            <section class="card pc-join-panel" aria-labelledby="join-heading">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="fs-6 mb-0" id="join-heading">Join with code <span class="pc-font-pin"><?= e($code) ?></span></h2>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="join-toggle"
                                data-bs-toggle="collapse" data-bs-target="#join-details"
                                aria-expanded="true" aria-controls="join-details">Hide join info</button>
                    </div>
                    <div class="collapse show" id="join-details">
                        <p class="pc-pin mt-3 mb-2"><span aria-hidden="true"><?= e($code) ?></span><span class="visually-hidden">Code <?= e(implode(' ', str_split($code))) ?></span></p>
                        <p class="mb-3 text-break"><?= e($joinUrl) ?></p>
                        <div id="pc-qr" class="pc-qr" data-join-url="<?= e($joinUrl) ?>"></div>
                    </div>
                </div>
            </section>
        </div>

        <div class="pc-live-map">
            <h2 class="visually-hidden">Topics</h2>
            <ol class="list-unstyled mb-0 pc-topic-list">
<?php foreach ($topics as $topic): ?>
                <li class="pc-topic-row" data-topic-id="<?= e((string) $topic['id']) ?>" data-band="pending">
                    <div class="pc-topic-head">
                        <h3 class="pc-topic-name mb-0<?= mb_strlen($topic['topic_name'], 'UTF-8') > LONG_TOPIC_NAME ? ' pc-topic-name-long' : '' ?>"><?= e($topic['topic_name']) ?></h3>
                        <span class="pc-band"><span class="pc-band-chip" aria-hidden="true"></span><span class="pc-band-word"></span></span>
                        <span class="pc-topic-score pc-num" aria-hidden="true">…</span>
                    </div>
                    <div class="progress pc-topic-bar" role="progressbar" aria-label="Score"
                         aria-valuemin="0" aria-valuemax="100" aria-valuetext="Loading">
                        <div class="progress-bar" style="width: 0%"></div>
                    </div>
                    <div class="pc-topic-foot">
                        <div class="progress-stacked pc-breakdown" aria-hidden="true">
                            <div class="progress" style="width: 0%"><div class="progress-bar pc-seg-understood"></div></div>
                            <div class="progress" style="width: 0%"><div class="progress-bar pc-seg-confused"></div></div>
                            <div class="progress" style="width: 0%"><div class="progress-bar pc-seg-lost"></div></div>
                        </div>
                        <p class="pc-counts text-body-secondary mb-0">&nbsp;</p>
                    </div>
                </li>
<?php endforeach; ?>
            </ol>
        </div>

        <div class="pc-live-questions">
            <section class="card pc-question-panel" aria-labelledby="questions-heading">
                <div class="card-body">
                    <h2 class="pc-fs-1 mb-3" id="questions-heading" tabindex="-1">Questions <span class="pc-num" id="pc-question-count"></span></h2>
                    <p class="text-body-secondary mb-0" id="pc-questions-loading"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Loading questions…</p>
                    <p class="text-body-secondary mb-0" id="pc-questions-empty" hidden>No questions yet.</p>
                    <ul class="list-group list-group-flush pc-question-list" id="pc-question-list" aria-labelledby="questions-heading"></ul>
                    <div class="mt-3" id="pc-answered-wrap" hidden>
                        <button type="button" class="btn btn-link px-0 mb-2 pc-answered-toggle" id="pc-answered-toggle"
                                data-bs-toggle="collapse" data-bs-target="#pc-answered"
                                aria-expanded="false" aria-controls="pc-answered">Answered (<span class="pc-num" id="pc-answered-count">0</span>)</button>
                        <div class="collapse" id="pc-answered">
                            <ul class="list-group list-group-flush" id="pc-answered-list" aria-label="Answered questions"></ul>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
<?php
$endLectureId = $lecture['id'];
$endLectureTitle = (string) $lecture['title'];
require __DIR__ . '/../includes/end_modal.php';
require __DIR__ . '/../includes/footer.php';
