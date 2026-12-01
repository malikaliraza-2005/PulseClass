<?php
/**
 * Live page (FR-1.6; design.md §6.3). Owner only (SEC-2).
 * Phase 3 builds the join panel (PIN, URL, QR, localhost warning, Hide join info)
 * and the topic rows in their "No votes yet" state. Phase 4 adds polling and the
 * Confusion Map numbers; the questions panel, status line and End lecture follow
 * in Phases 4–6 (Phase 3 D3).
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

$lectureId = filter_var($_GET['lecture_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$lecture = require_owner(db(), $lectureId === false ? 0 : (int) $lectureId);
$instructor = current_instructor();

// FR-1.6 AC5: an ended lecture has no live view.
if ($lecture['status'] === 'ended') {
    redirect('summary.php?lecture_id=' . $lecture['id']);
}

$stmt = db()->prepare('SELECT id, topic_name FROM topics WHERE lecture_id = ? ORDER BY id');
$stmt->execute([$lecture['id']]);
$topics = $stmt->fetchAll();

$code = (string) $lecture['lecture_code'];
$joinUrl = join_url($code);
$showLocalhostWarning = is_localhost_request();

$rootPath = '../';
$pageTitle = 'Live';
$meta = ['title' => 'Live: ' . mb_strimwidth((string) $lecture['title'], 0, 40, '…', 'UTF-8'), 'robots' => 'noindex,nofollow'];
$htmlClass = 'pc-live';
$vendorScripts = ['qrcode.min.js'];
$pageScripts = ['live.js'];
$bodyData = ['lecture-id' => $lecture['id']];
$preloadPinFont = true;
$showAnonymityNote = false;

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-xxl py-4">
    <h1 class="mb-3 text-break"><?= e($lecture['title']) ?></h1>

<?php if ($showLocalhostWarning): ?>
    <div class="alert alert-warning" role="alert">Phones can't reach localhost. Open this page using your laptop's network address, for example http://192.168.1.20/pulseclass/.</div>
<?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4 order-lg-2">
            <section class="card pc-join-panel" aria-labelledby="join-heading">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="h6 mb-0" id="join-heading">Join with code <span class="pc-font-pin"><?= e($code) ?></span></h2>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="join-toggle"
                                data-bs-toggle="collapse" data-bs-target="#join-details"
                                aria-expanded="true" aria-controls="join-details">Hide join info</button>
                    </div>
                    <div class="collapse show" id="join-details">
                        <p class="pc-pin mt-3 mb-2" aria-label="Code <?= e(implode(' ', str_split($code))) ?>"><?= e($code) ?></p>
                        <p class="mb-3 text-break"><?= e($joinUrl) ?></p>
                        <div id="pc-qr" class="pc-qr" data-join-url="<?= e($joinUrl) ?>"></div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-8 order-lg-1">
            <h2 class="visually-hidden">Topics</h2>
            <ol class="list-unstyled mb-0">
<?php foreach ($topics as $topic): ?>
                <li class="pc-topic-row" data-topic-id="<?= e((string) $topic['id']) ?>" data-band="none">
                    <div class="d-flex align-items-baseline justify-content-between gap-3">
                        <h3 class="pc-topic-name mb-1"><?= e($topic['topic_name']) ?></h3>
                        <span class="pc-topic-score pc-num" aria-hidden="true">–</span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="progress flex-grow-1 pc-topic-bar" role="img" aria-label="No votes yet">
                            <div class="progress-bar pc-bar-none w-100"></div>
                        </div>
                        <span class="pc-band-word">No votes yet</span>
                    </div>
                </li>
<?php endforeach; ?>
            </ol>
        </div>
    </div>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
