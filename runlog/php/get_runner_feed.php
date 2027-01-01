<?php
/**
 * שליפת פיד האימונים המלא של מתאמן ספציפי (כולל רשימת מתאמנים פעילים, סיכום קילומטראז׳ ודפדוף)
 * נתיב בשרת: public_html/runlog/php/get_runner_feed.php
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

require_once 'ajax_page_init.php';

header('Content-Type: application/json; charset=utf-8');

function grfRespond($ecode, $emessage, $data = array()) {
    echo json_encode(array(
        'status' => array('ecode' => (int)$ecode, 'emessage' => (string)$emessage),
        'data'   => $data
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");

    $action = isset($_GET['action']) ? trim((string)$_GET['action']) : 'events';

    if ($action === 'runners_list') {
        $rCols = array();
        $stCols = $conn->query("SHOW COLUMNS FROM tl_runners");
        while ($stCols && ($cr = $stCols->fetch(PDO::FETCH_ASSOC))) {
            $rCols[strtolower($cr['Field'])] = $cr['Field'];
        }
        $whereParts = array("TRIM(COALESCE(r.member_name, '')) <> ''");
        // סינון לרצים פעילים בלבד בטבלת tl_runners (m_show_profile = 1 ו/או עמודות פעילות נוספות אם קיימות)
        if (isset($rCols['m_show_profile'])) {
            $whereParts[] = "COALESCE(r.`" . $rCols['m_show_profile'] . "`, 0) = 1";
        }
        if (isset($rCols['m_is_active'])) {
            $whereParts[] = "COALESCE(r.`" . $rCols['m_is_active'] . "`, 0) = 1";
        }
        if (isset($rCols['is_active'])) {
            $whereParts[] = "COALESCE(r.`" . $rCols['is_active'] . "`, 0) = 1";
        }
        if (isset($rCols['active'])) {
            $whereParts[] = "COALESCE(r.`" . $rCols['active'] . "`, 0) = 1";
        }
        if (isset($rCols['m_active'])) {
            $whereParts[] = "COALESCE(r.`" . $rCols['m_active'] . "`, 0) = 1";
        }

        $sqlRunners = "
            SELECT r.id, r.member_name,
                   COUNT(e.id) AS total_workouts,
                   MAX(DATE(e.run_date)) AS last_run_date
            FROM tl_runners r
            LEFT JOIN tl_events e ON e.runner_id = r.id
            WHERE " . implode(' AND ', $whereParts) . "
            GROUP BY r.id, r.member_name
            HAVING COUNT(e.id) > 0
            ORDER BY r.member_name ASC
        ";
        $stR = $conn->query($sqlRunners);
        $runners = array();
        while ($row = $stR->fetch(PDO::FETCH_ASSOC)) {
            $runners[] = array(
                'id'             => (int)$row['id'],
                'member_name'    => (string)$row['member_name'],
                'total_workouts' => (int)$row['total_workouts'],
                'last_run_date'  => (string)($row['last_run_date'] ?? '')
            );
        }
        grfRespond(0, '', array('runners' => $runners));
    }

    $targetRunnerId = isset($_GET['runner_id']) ? (int)$_GET['runner_id'] : 0;
    if ($targetRunnerId <= 0) {
        grfRespond(1, 'נא לבחור מתאמן תקין.');
    }

    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
    $limit  = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 30;

    // פרטי המתאמן וסיכום כולל של כל האימונים שלו
    $stMeta = $conn->prepare("SELECT id, member_name FROM tl_runners WHERE id = :rid LIMIT 1");
    $stMeta->execute(array(':rid' => $targetRunnerId));
    $runnerMeta = $stMeta->fetch(PDO::FETCH_ASSOC);
    if (!$runnerMeta) {
        grfRespond(1, 'המתאמן לא נמצא.');
    }

    $stTotals = $conn->prepare("
        SELECT COUNT(*) AS total_events,
               COALESCE(SUM(CASE WHEN run_type_id NOT IN (14) THEN (COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) ELSE 0 END), 0) AS total_km
        FROM tl_events
        WHERE runner_id = :rid
    ");
    $stTotals->execute(array(':rid' => $targetRunnerId));
    $totRow = $stTotals->fetch(PDO::FETCH_ASSOC);
    $totalEvents = (int)($totRow['total_events'] ?? 0);
    $totalKm     = round((float)($totRow['total_km'] ?? 0), 1);

    // שליפת דף האימונים של המתאמן באותו מבנה בדיוק כמו get_daily_feed.php
    $sqlEvents = "
        SELECT tl_events.id,
               tl_events.runner_id,
               DATE_FORMAT(tl_events.run_date, '%Y-%m-%d %H:%i:%s') AS run_date,
               tl_runners.member_name AS name,
               CASE WHEN tl_events.rpe_id < 11 AND tl_events.run_type_id < 9
                    THEN CONCAT(tl_rpe.score, ' - ', tl_rpe.description)
                    ELSE NULL END AS rpe,
               tl_run_types.type,
               tl_events.run_distance,
               tl_events.run_time,
               tl_events.warmup_distance,
               tl_events.cooldown_distance,
               COALESCE(tl_events.notes, '') AS notes,
               tl_events.run_type_id,
               tl_events.pulse,
               tl_events.elevation,
               tl_events.weight,
               DATE_FORMAT(tl_events.run_date, '%H:%i') AS HourAndMinutes
        FROM tl_events
        JOIN tl_runners ON tl_events.runner_id = tl_runners.id
        JOIN tl_run_types ON tl_events.run_type_id = tl_run_types.id
        LEFT JOIN tl_rpe ON tl_events.rpe_id = tl_rpe.id
        WHERE tl_events.runner_id = :rid
        ORDER BY tl_events.run_date DESC, tl_events.id DESC
        LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

    $stEv = $conn->prepare($sqlEvents);
    $stEv->execute(array(':rid' => $targetRunnerId));
    $events = $stEv->fetchAll(PDO::FETCH_ASSOC);

    $comments = array();
    if (!empty($events)) {
        $evIds = array();
        foreach ($events as $ev) {
            $evIds[] = (int)$ev['id'];
        }
        $inList = implode(',', $evIds);
        $sqlComments = "
            SELECT comments.event_id AS event_id,
                   comments.id AS comment_id,
                   comments.runner_id,
                   runners.member_name AS commenter_name,
                   runners.m_is_coach AS is_coach,
                   COALESCE(comments.comment, '') AS comment
            FROM tl_comments comments
            JOIN tl_runners runners ON comments.runner_id = runners.id
            WHERE comments.event_id IN (" . $inList . ")
            ORDER BY comments.event_id DESC, comments.id ASC
        ";
        $stCm = $conn->query($sqlComments);
        $comments = $stCm->fetchAll(PDO::FETCH_ASSOC);
    }

    $nextOffset = $offset + count($events);
    grfRespond(0, '', array(
        'runner'       => array(
            'id'           => (int)$runnerMeta['id'],
            'name'         => (string)$runnerMeta['member_name'],
            'total_events' => $totalEvents,
            'total_km'     => $totalKm
        ),
        'events'       => $events,
        'comments'     => $comments,
        'offset'       => $offset,
        'next_offset'  => $nextOffset,
        'has_more'     => ($nextOffset < $totalEvents)
    ));
} catch (Exception $e) {
    grfRespond(1, $e->getMessage());
}
