<?php
/**
 * Lecture data helpers shared by pages and (from Phase 4) API files.
 * Prepared statements only (SEC-1). No output, no $_SESSION.
 */

/**
 * The lecture_id request parameter as a positive int, or 0 when it is missing,
 * not a whole number, below 1 or sent as an array.
 */
function lecture_id_param(array $source): int
{
    $id = filter_var($source['lecture_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? 0 : (int) $id;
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
