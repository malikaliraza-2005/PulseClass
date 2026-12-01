<?php
/**
 * Lecture data helpers shared by pages and API files.
 * Prepared statements only (SEC-1). No output, no $_SESSION.
 */

/**
 * Topic names longer than this use one type step smaller on the live page, so six rows
 * still fit a 1366x768 projector; they are never truncated. New lecture shows it as a
 * "fit best" hint (Phase 4 UI-4-1, owner's option A).
 */
const LONG_TOPIC_NAME = 40;

/** Question length in characters (mb_strlen), FR-4.1; matches VARCHAR(200). */
const QUESTION_MAX_CHARS = 200;
/** At most this many questions in any list: student feed, live queue, Answered, summary (NFR-4). */
const QUESTION_LIST_LIMIT = 50;
/** The question counter turns red from this many characters (FR-4.1 AC1); join.php passes it to JS. */
const QUESTION_WARN_CHARS = 180;

/**
 * The lecture_id request parameter as a positive int, or 0 when it is missing,
 * not a whole number, below 1 or sent as an array.
 */
function lecture_id_param(array $source): int
{
    // One parsing rule for every ID (CODE-4-4): digits only, no sign or spaces.
    return positive_int($source['lecture_id'] ?? null);
}

/**
 * A lecture's topics as [['id' => int, 'topic_name' => string], ...] in the order
 * they were entered (FR-1.4 AC4: ORDER BY id).
 */
function lecture_topics(PDO $pdo, int $lectureId): array
{
    $stmt = $pdo->prepare('SELECT id, topic_name FROM topics WHERE lecture_id = ? ORDER BY id');
    $stmt->execute([$lectureId]);

    $topics = [];
    foreach ($stmt->fetchAll() as $row) {
        $topics[] = ['id' => (int) $row['id'], 'topic_name' => (string) $row['topic_name']];
    }
    return $topics;
}

/**
 * For each topic name, the index of an earlier name the database treats as equal
 * (the topics column's utf8mb4_unicode_ci collation ignores accents and some width
 * and spelling differences that PHP's case-insensitive check does not). Used to
 * point at the right row after a duplicate-key error on the topic insert (CODE-3-1).
 * Returns [laterIndex => earlierIndex].
 */
function collation_duplicates(PDO $pdo, array $names): array
{
    $stmt = $pdo->prepare('SELECT CAST(? AS CHAR) COLLATE utf8mb4_unicode_ci = CAST(? AS CHAR) COLLATE utf8mb4_unicode_ci');
    $found = [];
    $count = count($names);
    for ($later = 1; $later < $count; $later++) {
        for ($earlier = 0; $earlier < $later; $earlier++) {
            $stmt->execute([$names[$earlier], $names[$later]]);
            if ((int) $stmt->fetchColumn() === 1) {
                $found[$later] = $earlier;
                break;
            }
        }
    }
    return $found;
}

/**
 * A lecture row (id, instructor_id, title, lecture_code, status, created_at, ended_at),
 * or null when it does not exist.
 */
function find_lecture(PDO $pdo, int $lectureId): ?array
{
    if ($lectureId < 1) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT id, instructor_id, title, lecture_code, status, created_at, ended_at
           FROM lectures WHERE id = ?'
    );
    $stmt->execute([$lectureId]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }
    $row['id'] = (int) $row['id'];
    $row['instructor_id'] = (int) $row['instructor_id'];
    return $row;
}

/**
 * Every topic of the lecture with its counts, score and band, in entry order
 * (database.md §6.1 plus compute_score() and band_for(); api.md §2.5 shape).
 */
function topic_stats(PDO $pdo, int $lectureId): array
{
    $stmt = $pdo->prepare(
        "SELECT t.id AS topic_id, t.topic_name,
                COALESCE(SUM(f.understanding_level = 'understood'), 0) AS understood,
                COALESCE(SUM(f.understanding_level = 'confused'),   0) AS confused,
                COALESCE(SUM(f.understanding_level = 'lost'),       0) AS lost,
                COUNT(f.id) AS total_votes
           FROM topics t
           LEFT JOIN feedback f ON f.topic_id = t.id
          WHERE t.lecture_id = ?
          GROUP BY t.id, t.topic_name
          ORDER BY t.id"
    );
    $stmt->execute([$lectureId]);

    $topics = [];
    foreach ($stmt->fetchAll() as $row) {
        $understood = (int) $row['understood'];
        $confused = (int) $row['confused'];
        $lost = (int) $row['lost'];
        $score = compute_score($understood, $confused, $lost);
        $topics[] = [
            'topic_id'    => (int) $row['topic_id'],
            'topic_name'  => (string) $row['topic_name'],
            'total_votes' => (int) $row['total_votes'],
            'score'       => $score,
            'band'        => band_for($score),
            'breakdown'   => ['understood' => $understood, 'confused' => $confused, 'lost' => $lost],
        ];
    }
    return $topics;
}

/**
 * Distinct voters with at least one vote in the lecture (database.md §6.2; FR-5.4).
 */
function active_voters(PDO $pdo, int $lectureId): int
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(DISTINCT f.voter_token)
           FROM feedback f
           JOIN topics t ON t.id = f.topic_id
          WHERE t.lecture_id = ?'
    );
    $stmt->execute([$lectureId]);
    return (int) $stmt->fetchColumn();
}

/**
 * This voter's own levels in the lecture as [topic_id => understanding_level]
 * (Phase 4 D2: join.php restores the pressed buttons from the server).
 */
function voter_votes(PDO $pdo, int $lectureId, string $voterToken): array
{
    $stmt = $pdo->prepare(
        'SELECT f.topic_id, f.understanding_level
           FROM feedback f
           JOIN topics t ON t.id = f.topic_id
          WHERE t.lecture_id = ? AND f.voter_token = ?'
    );
    $stmt->execute([$lectureId, $voterToken]);

    $votes = [];
    foreach ($stmt->fetchAll() as $row) {
        $votes[(int) $row['topic_id']] = (string) $row['understanding_level'];
    }
    return $votes;
}

/**
 * Questions of one status (database.md §6.7 open, §6.8 answered): the open list feeds the
 * student poll and the live queue, the answered list only the live page (CODE-5-3).
 * Hidden questions are never returned.
 */
function lecture_questions(PDO $pdo, int $lectureId, string $status): array
{
    // CODE-4-5: only 'open' and 'answered'; anything else (including 'hidden') is a bug.
    $sql = match ($status) {
        'answered' => "SELECT id AS question_id, question_text, upvotes, created_at
             FROM questions
            WHERE lecture_id = ? AND status = 'answered'
            ORDER BY upvotes DESC, id DESC
            LIMIT ?",
        'open' => "SELECT id AS question_id, question_text, upvotes, created_at
             FROM questions
            WHERE lecture_id = ? AND status = 'open'
            ORDER BY upvotes DESC, created_at ASC, id ASC
            LIMIT ?",
    };
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $lectureId, PDO::PARAM_INT);
    $stmt->bindValue(2, QUESTION_LIST_LIMIT, PDO::PARAM_INT);
    $stmt->execute();

    $questions = [];
    foreach ($stmt->fetchAll() as $row) {
        $questions[] = [
            'question_id'   => (int) $row['question_id'],
            'question_text' => (string) $row['question_text'],
            'upvotes'       => (int) $row['upvotes'],
            'created_at'    => (string) $row['created_at'],
        ];
    }
    return $questions;
}

/**
 * The IDs of the questions in this lecture that this voter already upvoted
 * (database.md §6.7a; Phase 5 D1), as a set: [question_id => true].
 * The token comes from the session and is never output.
 */
function voter_upvoted_ids(PDO $pdo, int $lectureId, string $voterToken): array
{
    $stmt = $pdo->prepare(
        'SELECT u.question_id
           FROM question_upvotes u
           JOIN questions q ON q.id = u.question_id
          WHERE q.lecture_id = ? AND u.voter_token = ?'
    );
    $stmt->execute([$lectureId, $voterToken]);

    $ids = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $ids[(int) $id] = true;
    }
    return $ids;
}

/**
 * How many questions the lecture has in each status (FR-6.3 AC5): open, answered, hidden.
 */
function question_status_counts(PDO $pdo, int $lectureId): array
{
    $stmt = $pdo->prepare('SELECT status, COUNT(*) AS n FROM questions WHERE lecture_id = ? GROUP BY status');
    $stmt->execute([$lectureId]);

    $counts = ['open' => 0, 'answered' => 0, 'hidden' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $counts[(string) $row['status']] = (int) $row['n'];
    }
    return $counts;
}
