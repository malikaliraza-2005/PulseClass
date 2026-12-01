<?php
/**
 * Create a lecture (FR-1.4, FR-1.5; design.md §6.5).
 * GET shows the form with 3 topic rows. POST checks CSRF, validates (PHP is the
 * authority), inserts the lecture and its topics in one transaction and redirects to
 * live.php (Post/Redirect/Get), or shows the form again with errors.
 */
require __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';

$instructor = require_login();

const TITLE_MAX_CHARS = 150;
const TOPIC_MAX_CHARS = 100;
const TOPICS_MIN = 3;
const TOPICS_MAX = 6;
const CODE_ATTEMPTS = 5;

$title = '';
$topics = ['', '', ''];
$errors = [];          // 'title' => message, 'topics' => message (whole list)
$topicErrors = [];     // row index => message
$formError = '';       // a server problem shown at the top

if (is_post()) {
    csrf_check();

    $title = clean_text(post_string('title'));
    $rawTopics = $_POST['topics'] ?? [];
    $topics = [];
    if (is_array($rawTopics)) {
        foreach ($rawTopics as $value) {
            $topics[] = is_string($value) ? clean_text($value) : '';
        }
    }

    if ($title === '') {
        $errors['title'] = 'Enter a title.';
    } elseif (mb_strlen($title, 'UTF-8') > TITLE_MAX_CHARS) {
        $errors['title'] = 'Use 150 characters or fewer.';
    }

    $count = count($topics);
    if ($count < TOPICS_MIN || $count > TOPICS_MAX) {
        $errors['topics'] = 'Add 3 to 6 topics.';
    }

    // Each row: present, not too long, and not a case-insensitive repeat of an earlier row.
    $seen = [];
    foreach ($topics as $i => $topic) {
        if ($topic === '') {
            $topicErrors[$i] = 'Enter a topic name, or remove this row.';
            continue;
        }
        if (mb_strlen($topic, 'UTF-8') > TOPIC_MAX_CHARS) {
            $topicErrors[$i] = 'Use 100 characters or fewer.';
            continue;
        }
        $key = mb_strtolower($topic, 'UTF-8');
        if (isset($seen[$key])) {
            $topicErrors[$i] = 'This topic is already in the list.';
            continue;
        }
        $seen[$key] = true;
    }

    if ($errors === [] && $topicErrors === []) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // FR-1.5 AC2: a duplicate code fails with 23000; try a fresh one, up to 5 times.
            $lectureId = 0;
            $insertLecture = $pdo->prepare(
                'INSERT INTO lectures (instructor_id, title, lecture_code) VALUES (?, ?, ?)'
            );
            for ($attempt = 1; $attempt <= CODE_ATTEMPTS && $lectureId === 0; $attempt++) {
                try {
                    $insertLecture->execute([$instructor['id'], $title, generate_code()]);
                    $lectureId = (int) $pdo->lastInsertId();
                } catch (PDOException $ex) {
                    if ($ex->getCode() !== '23000') {
                        throw $ex;
                    }
                }
            }

            if ($lectureId === 0) {
                $pdo->rollBack();
                error_log('create.php: no free lecture code after ' . CODE_ATTEMPTS . ' attempts');
                $formError = 'Something went wrong on the server. Try again.';
            } else {
                $insertTopic = $pdo->prepare('INSERT INTO topics (lecture_id, topic_name) VALUES (?, ?)');
                try {
                    foreach ($topics as $topic) {
                        $insertTopic->execute([$lectureId, $topic]);
                    }
                } catch (PDOException $ex) {
                    if ($ex->getCode() !== '23000') {
                        throw $ex;
                    }
                    // The lecture row is already in, so this 23000 is the topic key: the database
                    // treats more names as equal than PHP does (accents, e.g. "é" and "e").
                    $pdo->rollBack();
                    $errors['topics'] = 'Two topics are too similar (they differ only in accents or case). Rename one.';
                }

                if (!isset($errors['topics'])) {
                    $pdo->commit();
                    redirect('live.php?lecture_id=' . $lectureId);
                }
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // A tampered list can have more rows than the form allows; never show fewer than 3.
    while (count($topics) < TOPICS_MIN) {
        $topics[] = '';
    }
}

$rootPath = '../';
$pageTitle = 'New lecture';
$meta = ['title' => $pageTitle, 'robots' => 'noindex,nofollow'];
$pageScripts = ['forms.js', 'create.js'];
$showAnonymityNote = false;

// The summary alert links to the first invalid field (design.md §6.5).
$summaryLinks = [];
if (isset($errors['title'])) {
    $summaryLinks[] = ['#title', 'Title: ' . $errors['title']];
}
if (isset($errors['topics'])) {
    $summaryLinks[] = ['#topic-1', 'Topics: ' . $errors['topics']];
}
foreach ($topicErrors as $i => $message) {
    $summaryLinks[] = ['#topic-' . ($i + 1), 'Topic ' . ($i + 1) . ': ' . $message];
}

/* ---- view ---- */
require __DIR__ . '/../includes/header.php';
?>
<div class="container-xxl py-4 py-lg-5">
    <div class="pc-width-form">
        <h1 class="mb-4">New lecture</h1>

<?php if ($formError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($formError) ?></div>
<?php endif; ?>
<?php if ($summaryLinks !== []): ?>
        <div class="alert alert-danger" role="alert" id="create-errors" tabindex="-1" autofocus>
            <h2 class="h6 mb-2">Fix these to create the lecture:</h2>
            <ul class="mb-0 ps-3">
<?php foreach ($summaryLinks as [$href, $text]): ?>
                <li><a class="alert-link" href="<?= e($href) ?>"><?= e($text) ?></a></li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif; ?>

        <form method="post" action="create.php" class="pc-validate" novalidate>
            <?= csrf_field() ?>
            <div class="mb-4">
                <label for="title" class="form-label">Title</label>
                <input type="text" id="title" name="title"
                       class="form-control<?= isset($errors['title']) ? ' is-invalid' : '' ?>"<?= isset($errors['title']) ? ' aria-invalid="true"' : '' ?>
                       value="<?= e($title) ?>" required maxlength="150" autocomplete="off"
                       data-missing-message="Enter a title." data-feedback="title-feedback"
                       aria-describedby="title-feedback"<?= $summaryLinks === [] && $formError === '' ? ' autofocus' : '' ?>>
                <div id="title-feedback" class="invalid-feedback"><?= e($errors['title'] ?? '') ?></div>
            </div>

            <fieldset class="mb-4" aria-describedby="topics-help topics-feedback">
                <legend class="form-label fs-6 fw-semibold mb-2">Topics</legend>
                <ol class="list-unstyled mb-2" id="topic-list" data-min="<?= TOPICS_MIN ?>" data-max="<?= TOPICS_MAX ?>">
<?php foreach ($topics as $i => $topic): ?>
<?php $n = $i + 1; $hasError = isset($topicErrors[$i]); ?>
                    <li class="mb-3 pc-topic-field">
                        <label for="topic-<?= $n ?>" class="form-label">Topic <?= $n ?></label>
                        <div class="d-flex align-items-start gap-2">
                            <div class="flex-grow-1">
                                <input type="text" id="topic-<?= $n ?>" name="topics[]"
                                       class="form-control<?= $hasError ? ' is-invalid' : '' ?>"<?= $hasError ? ' aria-invalid="true"' : '' ?>
                                       value="<?= e($topic) ?>" required maxlength="100" autocomplete="off"
                                       data-missing-message="Enter a topic name, or remove this row."
                                       data-feedback="topic-<?= $n ?>-feedback" aria-describedby="topic-<?= $n ?>-feedback">
                                <div id="topic-<?= $n ?>-feedback" class="invalid-feedback"><?= e($topicErrors[$i] ?? '') ?></div>
                            </div>
                            <button type="button" class="btn btn-link" data-pc-remove-topic hidden>Remove<span class="visually-hidden"> topic <?= $n ?></span></button>
                        </div>
                    </li>
<?php endforeach; ?>
                </ol>
                <div id="topics-feedback" class="pc-field-error mb-2"<?= isset($errors['topics']) ? '' : ' hidden' ?>><?= e($errors['topics'] ?? '') ?></div>
                <button type="button" class="btn btn-outline-primary" id="add-topic" hidden>Add topic</button>
                <div id="topics-help" class="form-text" aria-live="polite">3 to 6 topics, in the order you'll teach them.</div>
            </fieldset>

            <button type="submit" class="btn btn-primary">Create lecture</button>
        </form>
    </div>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
