<?php
/**
 * Instructor dashboard (FR-1.3; design.md §6.4): the logged-in instructor's
 * lectures, newest first, or the empty state.
 * Open live, Summary and New lecture link to their pages. An active lecture also has End,
 * which opens the shared End modal (includes/end_modal.php; Phase 6 D1); dashboard.js
 * fills in which lecture.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

$instructor = require_login();

$stmt = db()->prepare(
    'SELECT id, title, lecture_code, status, created_at
       FROM lectures
      WHERE instructor_id = ?
      ORDER BY created_at DESC, id DESC'
);
$stmt->execute([$instructor['id']]);

$lectures = [];
foreach ($stmt->fetchAll() as $row) {
    $created = new DateTimeImmutable((string) $row['created_at']);
    $lectures[] = [
        'id'           => (int) $row['id'],
        'title'        => (string) $row['title'],
        'code'         => (string) $row['lecture_code'],
        'active'       => $row['status'] === 'active',
        'created_iso'  => $created->format('Y-m-d'),
        'created_text' => $created->format('j M Y'),
    ];
}

$hasActive = in_array(true, array_column($lectures, 'active'), true);   // the End modal is needed

$rootPath = '../';
$pageTitle = 'Your lectures';
$meta = ['title' => $pageTitle, 'robots' => 'noindex,nofollow'];
$pageScripts = ['dashboard.js'];
$showAnonymityNote = false;

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-xxl py-4">
<?php if ($lectures === []): ?>
    <h1 class="mb-4">Your lectures</h1>
    <div class="card">
        <div class="card-body p-4">
            <p class="pc-measure mb-3">You haven't run a lecture yet. Create one, put the code on the projector, and students can join from their phones.</p>
            <a class="btn btn-primary" href="create.php">New lecture</a>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h1 class="mb-0" id="lectures-heading">Your lectures</h1>
        <a class="btn btn-primary" href="create.php">New lecture</a>
    </div>
    <div class="card">
        <div class="table-responsive position-relative">
            <table class="table align-middle mb-0" aria-labelledby="lectures-heading">
                <thead>
                    <tr>
                        <th scope="col" class="pc-col-title">Title</th>
                        <th scope="col">Code</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="d-none d-md-table-cell">Created</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($lectures as $lecture): ?>
                    <tr>
                        <th scope="row" class="pc-col-title text-break"><?= e($lecture['title']) ?></th>
                        <td><span class="pc-font-pin"><?= e($lecture['code']) ?></span></td>
                        <td>
<?php if ($lecture['active']): ?>
                            <span class="badge text-bg-success">Active</span>
<?php else: ?>
                            <span class="badge pc-badge-ended">Ended</span>
<?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell"><time datetime="<?= e($lecture['created_iso']) ?>"><?= e($lecture['created_text']) ?></time></td>
                        <td>
                            <div class="d-flex flex-wrap flex-lg-nowrap justify-content-end gap-2">
<?php if ($lecture['active']): ?>
                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="live.php?lecture_id=<?= e((string) $lecture['id']) ?>">Open live<span class="visually-hidden">: <?= e($lecture['title']) ?></span></a>
<?php endif; ?>
                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="summary.php?lecture_id=<?= e((string) $lecture['id']) ?>">Summary<span class="visually-hidden">: <?= e($lecture['title']) ?></span></a>
<?php if ($lecture['active']): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger text-nowrap" data-bs-toggle="modal" data-bs-target="#pc-end-modal"
                                        data-lecture-id="<?= e((string) $lecture['id']) ?>" data-lecture-title="<?= e($lecture['title']) ?>">End<span class="visually-hidden">: <?= e($lecture['title']) ?></span></button>
<?php endif; ?>
                            </div>
                        </td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php if ($hasActive): ?>
<?php require __DIR__ . '/../includes/end_modal.php'; ?>
<?php endif; ?>
<?php endif; ?>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
