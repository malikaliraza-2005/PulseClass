<?php
/**
 * The End-lecture modal (FR-1.7 AC1; design.md §7.11), shared by live.php and dashboard.php
 * (Phase 6 D1). It posts lecture_id and the CSRF token to end.php.
 *   $endLectureId    ?int    the lecture on the live page; null on the dashboard, where
 *                            dashboard.js fills the hidden field from the clicked End button.
 *   $endLectureTitle ?string its title, shown so the instructor sees which lecture ends
 *                            (dashboard.js sets it from the button on the dashboard).
 * The page script moves focus to Keep running when the modal opens (§7.11).
 */
$endLectureId = isset($endLectureId) ? (int) $endLectureId : null;
$endLectureTitle = isset($endLectureTitle) ? (string) $endLectureTitle : '';
?>
<div class="modal fade" id="pc-end-modal" tabindex="-1" aria-labelledby="pc-end-title" aria-describedby="pc-end-body" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="end.php">
            <?= csrf_field() ?>
            <input type="hidden" name="lecture_id" id="pc-end-lecture" value="<?= $endLectureId === null ? '' : e((string) $endLectureId) ?>">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="pc-end-title">End this lecture?</h2>
                <button type="button" class="btn-close pc-close-44" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="fw-semibold mb-2 text-break" id="pc-end-name" dir="auto"<?= $endLectureTitle === '' ? ' hidden' : '' ?>><?= e($endLectureTitle) ?></p>
                <p class="mb-0" id="pc-end-body">Students won't be able to vote or ask questions after this. You can still view the summary.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-pc-modal-focus>Keep running</button>
                <button type="submit" class="btn btn-danger">End lecture</button>
            </div>
        </form>
    </div>
</div>
