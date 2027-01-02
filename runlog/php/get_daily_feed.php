<?php
error_reporting(0);
ini_set('display_errors', '0');

require_once 'ajax_page_init.php';

$rawDate = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
// תמיכה גם בפורמט לא מרופד שמגיע מ-Time.hebDateToSqlDate (כמו '2027-1-2 00:00:00') וגם ב-'2027-01-02'
if (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:\s+\d{1,2}:\d{1,2}:\d{1,2})?$/', $rawDate, $m)) {
    die(getErrorStatusWithDummyData('Invalid date parameter'));
}

$year  = (int)$m[1];
$month = (int)$m[2];
$day   = (int)$m[3];
if (!checkdate($month, $day, $year)) {
    die(getErrorStatusWithDummyData('Invalid date parameter'));
}

$datePart = sprintf('%04d-%02d-%02d', $year, $month, $day);

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo getDayEventsAsJSON($conn, $datePart);
    $conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData('Database query failed'));
}

function getDayEventsAsJSON($conn, $datePart) {
    $sqlEvents = "
        SELECT tl_events.id,
               tl_events.runner_id,
               tl_runners.member_name AS name,
               CASE WHEN tl_events.rpe_id < 11 AND tl_events.run_type_id < 9
                    THEN CONCAT(tl_rpe.score, ' - ', tl_rpe.description)
                    ELSE NULL END AS rpe,
               tl_run_types.type,
               run_distance,
               run_time,
               warmup_distance,
               cooldown_distance,
               COALESCE(tl_events.notes, '') AS notes,
               tl_events.run_type_id,
               pulse,
               elevation,
               weight,
               DATE_FORMAT(tl_events.run_date, '%H:%i') AS HourAndMinutes
        FROM tl_events
        JOIN tl_runners ON tl_events.runner_id = tl_runners.id
        JOIN tl_run_types ON tl_events.run_type_id = tl_run_types.id
        LEFT JOIN tl_rpe ON tl_events.rpe_id = tl_rpe.id
        WHERE DATE(tl_events.run_date) = :dt
        ORDER BY FIELD(tl_runners.id, 18600162) DESC, tl_events.id DESC
    ";
    $stEv = $conn->prepare($sqlEvents);
    $stEv->execute(array(':dt' => $datePart));
    $events = $stEv->fetchAll(PDO::FETCH_ASSOC);

    $sqlComments = "
        SELECT events.id AS event_id,
               comments.id AS comment_id,
               comments.runner_id,
               runners.member_name AS commenter_name,
               runners.m_is_coach AS is_coach,
               COALESCE(comments.comment, '') AS comment
        FROM tl_events events
        JOIN tl_comments comments ON events.id = comments.event_id
        JOIN tl_runners runners ON comments.runner_id = runners.id
        WHERE DATE(events.run_date) = :dt
        ORDER BY events.id DESC, comments.id ASC
    ";
    $stCm = $conn->prepare($sqlComments);
    $stCm->execute(array(':dt' => $datePart));
    $comments = $stCm->fetchAll(PDO::FETCH_ASSOC);

    return returnJSONsuccess(array(
        'events'   => $events,
        'comments' => $comments
    ));
}
