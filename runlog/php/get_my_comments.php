<?php
error_reporting(0);
ini_set('display_errors', '0');

require_once 'ajax_page_init.php';

$loggedRunnerId = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
if ($loggedRunnerId <= 0) {
    die(getErrorStatusWithDummyData('אינך מחובר למערכת.'));
}

function parseSqlDateParam($raw) {
    $raw = trim((string)$raw);
    if (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:\s+\d{1,2}:\d{1,2}:\d{1,2})?$/', $raw, $m)) {
        return null;
    }
    $y = (int)$m[1];
    $mo = (int)$m[2];
    $d = (int)$m[3];
    if (!checkdate($mo, $d, $y)) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

$fromDate = isset($_GET['date']) ? parseSqlDateParam($_GET['date']) : null;
if ($fromDate === null) {
    die(getErrorStatusWithDummyData('Invalid date parameter'));
}

$untilDate = isset($_GET['untilDate']) ? parseSqlDateParam($_GET['untilDate']) : null;

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo getMyCoachCommentedEventsAsJSON($conn, $loggedRunnerId, $fromDate, $untilDate);
    $conn = null;
} catch (PDOException $e) {
    DBLogger::log(LOGGER_ERR, debug_backtrace(), $e->getMessage());
    die(getErrorStatusWithDummyData('Database query failed'));
}

function getMyCoachCommentedEventsAsJSON($conn, $runnerId, $fromDate, $untilDate = null) {
    $params = array(
        ':rid'       => (int)$runnerId,
        ':from_date' => $fromDate
    );
    $untilClause = '';
    if ($untilDate !== null) {
        $untilClause = ' AND DATE(tl_events.run_date) <= :until_date ';
        $params[':until_date'] = $untilDate;
    }

    $sqlEvents = "
        SELECT tl_events.id,
               tl_events.runner_id,
               DATE_FORMAT(tl_events.run_date, '%Y-%m-%d %H:%i:%s') AS run_date,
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
        WHERE tl_events.runner_id = :rid
          AND DATE(tl_events.run_date) >= :from_date
          " . $untilClause . "
          AND EXISTS (
              SELECT 1
              FROM tl_comments cm
              JOIN tl_runners cr ON cm.runner_id = cr.id
              WHERE cm.event_id = tl_events.id
                AND cr.m_is_coach = 1
          )
        ORDER BY tl_events.run_date DESC, tl_events.id DESC
    ";
    $stEv = $conn->prepare($sqlEvents);
    $stEv->execute($params);
    $events = $stEv->fetchAll(PDO::FETCH_ASSOC);

    $comments = array();
    if (!empty($events)) {
        $eventIds = array();
        foreach ($events as $ev) {
            $eventIds[] = (int)$ev['id'];
        }
        $placeholders = implode(',', array_fill(0, count($eventIds), '?'));
        $sqlComments = "
            SELECT comments.event_id AS event_id,
                   comments.id AS comment_id,
                   comments.runner_id,
                   runners.member_name AS commenter_name,
                   runners.m_is_coach AS is_coach,
                   COALESCE(comments.comment, '') AS comment
            FROM tl_comments AS comments
            JOIN tl_runners AS runners ON comments.runner_id = runners.id
            WHERE comments.event_id IN (" . $placeholders . ")
            ORDER BY comments.event_id DESC, comments.id ASC
        ";
        $stCm = $conn->prepare($sqlComments);
        $stCm->execute($eventIds);
        $comments = $stCm->fetchAll(PDO::FETCH_ASSOC);
    }

    return returnJSONsuccess(array(
        'events'   => $events,
        'comments' => $comments
    ));
}
