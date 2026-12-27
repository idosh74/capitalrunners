<?php
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/ajax_page_init.php')) {
    require_once __DIR__ . '/ajax_page_init.php';
} elseif (file_exists(__DIR__ . '/html_page_init.php')) {
    require_once __DIR__ . '/html_page_init.php';
} else {
    require_once 'constants.php';
    require_once 'utils.php';
}

header('Content-Type: application/json; charset=utf-8');

function crGetAuthContext($conn) {
    global $memberAuthentication;
    $runnerId = 0;
    $isCoach = false;
    $isAdmin = false;

    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        if (method_exists($memberAuthentication, 'getMemberId')) {
            $runnerId = (int)$memberAuthentication->getMemberId();
        }
        if (method_exists($memberAuthentication, 'isCoach')) {
            $isCoach = ((int)$memberAuthentication->isCoach() === 1);
        }
        if (method_exists($memberAuthentication, 'isAdmin')) {
            $isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
        }
    }

    if ($runnerId <= 0) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id') as $k) {
            if (!empty($_SESSION[$k]) && (int)$_SESSION[$k] > 0) {
                $runnerId = (int)$_SESSION[$k];
                break;
            }
        }
    }

    // Fallback check against tl_runners if needed
    if ($runnerId > 0 && !$isCoach && !$isAdmin) {
        try {
            $cols = crGetTableColumns($conn, 'tl_runners');
            $selParts = array('id');
            foreach (array('is_coach', 'coach', 'm_is_coach', 'is_admin', 'admin', 'm_is_admin') as $c) {
                if (isset($cols[$c])) $selParts[] = "`$c`";
            }
            if (count($selParts) > 1) {
                $st = $conn->prepare("SELECT " . implode(',', $selParts) . " FROM tl_runners WHERE id = :id LIMIT 1");
                $st->execute(array(':id' => $runnerId));
                $r = $st->fetch(PDO::FETCH_ASSOC);
                if ($r) {
                    foreach (array('is_coach', 'coach', 'm_is_coach') as $cc) {
                        if (!empty($r[$cc])) $isCoach = true;
                    }
                    foreach (array('is_admin', 'admin', 'm_is_admin') as $ac) {
                        if (!empty($r[$ac])) $isAdmin = true;
                    }
                }
            }
        } catch (Exception $e) {}
    }

    return array(
        'runner_id' => $runnerId,
        'is_coach'  => $isCoach,
        'is_admin'  => $isAdmin
    );
}

function crTableExists($conn, $tableName) {
    try {
        $st = $conn->query("SHOW TABLES LIKE " . $conn->quote($tableName));
        return ($st && $st->fetchColumn() !== false);
    } catch (Exception $e) {
        return false;
    }
}

function crGetTableColumns($conn, $tableName) {
    $map = array();
    try {
        $st = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tableName) . "`");
        if ($st) {
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $map[$r['Field']] = $r;
            }
        }
    } catch (Exception $e) {}
    return $map;
}

function crPickColumn($colsMap, $candidates, $default = '') {
    foreach ($candidates as $c) {
        if (isset($colsMap[$c])) return $c;
    }
    return $default;
}

function crFormatPaceStr($secPerKm) {
    $sec = (int)round($secPerKm);
    if ($sec <= 0) return '';
    $m = (int)floor($sec / 60);
    $s = $sec % 60;
    return $m . ':' . ($s < 10 ? '0' : '') . $s;
}

function crParsePaceToSec($val) {
    if (is_numeric($val)) {
        $n = (float)$val;
        return ($n >= 120 && $n <= 900) ? (int)round($n) : 0;
    }
    $str = trim((string)$val);
    if (preg_match('/^(\d{1,2}):([0-5]\d)$/', $str, $m)) {
        return ((int)$m[1] * 60) + (int)$m[2];
    }
    return 0;
}

function crResolveWeekBounds($weekOffset = 0) {
    $weekOffset = max(-26, min(4, (int)$weekOffset));
    $todayTs = strtotime(date('Y-m-d') . ' 12:00:00');
    $dow = (int)date('w', $todayTs); // 0 = Sunday .. 6 = Saturday
    $sundayTs = $todayTs - ($dow * 86400) + ($weekOffset * 7 * 86400);
    $saturdayTs = $sundayTs + (6 * 86400);

    return array(
        'start_date' => date('Y-m-d', $sundayTs),
        'end_date'   => date('Y-m-d', $saturdayTs),
        'label_heb'  => date('d/m', $sundayTs) . ' – ' . date('d/m/Y', $saturdayTs),
        'offset'     => $weekOffset
    );
}

function crLoadGoalsMap($conn) {
    $goalsByRunner = array();
    $candidateTables = array('tl_runner_goals', 'tl_dashboard_goals', 'tl_goals');
    foreach ($candidateTables as $tbl) {
        if (!crTableExists($conn, $tbl)) continue;
        $cols = crGetTableColumns($conn, $tbl);
        $ridCol = crPickColumn($cols, array('runner_id', 'member_id', 'user_id'));
        if ($ridCol === '') continue;

        $wkCol = crPickColumn($cols, array('weekly_km_goal', 'weekly_goal_km', 'weekly_km'));
        $paceSecCol = crPickColumn($cols, array('target_pace_sec', 'goal_pace_sec'));
        $paceStrCol = crPickColumn($cols, array('target_pace', 'target_pace_str', 'goal_pace'));
        $raceNameCol = crPickColumn($cols, array('target_race_name', 'race_name'));
        $raceDateCol = crPickColumn($cols, array('target_race_date', 'race_date'));

        try {
            $st = $conn->query("SELECT * FROM `$tbl`");
            while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
                $rid = (int)$row[$ridCol];
                if ($rid <= 0) continue;
                $wkGoal = ($wkCol !== '' && isset($row[$wkCol]) && (float)$row[$wkCol] > 0) ? round((float)$row[$wkCol], 1) : 0;
                $pSec = 0;
                if ($paceSecCol !== '' && !empty($row[$paceSecCol])) {
                    $pSec = crParsePaceToSec($row[$paceSecCol]);
                }
                if ($pSec <= 0 && $paceStrCol !== '' && !empty($row[$paceStrCol])) {
                    $pSec = crParsePaceToSec($row[$paceStrCol]);
                }
                $goalsByRunner[$rid] = array(
                    'weekly_km_goal'   => $wkGoal,
                    'target_pace_sec'  => $pSec,
                    'target_pace_str'  => $pSec > 0 ? crFormatPaceStr($pSec) : '',
                    'target_race_name' => ($raceNameCol !== '' && !empty($row[$raceNameCol])) ? trim((string)$row[$raceNameCol]) : '',
                    'target_race_date' => ($raceDateCol !== '' && !empty($row[$raceDateCol])) ? substr((string)$row[$raceDateCol], 0, 10) : ''
                );
            }
            break;
        } catch (Exception $e) {}
    }
    return $goalsByRunner;
}


function crLoadLastEventCoachCommentStatus($conn, $eventIds, $loggedCoachId) {
    $statusMap = array();
    $cleanIds = array();
    foreach ($eventIds as $eid) {
        $iv = (int)$eid;
        if ($iv > 0) $cleanIds[$iv] = $iv;
    }
    if (empty($cleanIds)) return $statusMap;

    $commentTables = array('tl_event_comments', 'tl_comments');
    $chosenTable = '';
    foreach ($commentTables as $ct) {
        if (crTableExists($conn, $ct)) {
            $chosenTable = $ct;
            break;
        }
    }
    if ($chosenTable === '') return $statusMap;

    $cCols = crGetTableColumns($conn, $chosenTable);
    $rCols = crGetTableColumns($conn, 'tl_runners');

    $evIdCol = crPickColumn($cCols, array('event_id'));
    $authorCol = crPickColumn($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
    $textCol = crPickColumn($cCols, array('comment', 'comment_text', 'body', 'notes'));
    $tsCol = crPickColumn($cCols, array('timestamp', 'created_at', 'comment_date', 'date_created', 'date'));
    $isCoachCommentCol = crPickColumn($cCols, array('is_coach'));
    $idCol = crPickColumn($cCols, array('id', 'comment_id'), $evIdCol);

    if ($evIdCol === '' || $authorCol === '') return $statusMap;

    $runnerCoachCol = crPickColumn($rCols, array('is_coach', 'coach', 'm_is_coach'));
    $runnerAdminCol = crPickColumn($rCols, array('is_admin', 'admin', 'm_is_admin'));

    $coachCondParts = array();
    if ($isCoachCommentCol !== '') $coachCondParts[] = "c.`$isCoachCommentCol` = 1";
    if ($runnerCoachCol !== '') $coachCondParts[] = "rc.`$runnerCoachCol` = 1";
    if ($runnerAdminCol !== '') $coachCondParts[] = "rc.`$runnerAdminCol` = 1";

    if (empty($coachCondParts)) {
        $coachWhere = "c.`$authorCol` <> e.runner_id";
    } else {
        $coachWhere = '(' . implode(' OR ', $coachCondParts) . ') AND c.`' . $authorCol . '` <> e.runner_id';
    }

    $inList = implode(',', $cleanIds);
    $commentSelect = ($textCol !== '') ? "c.`$textCol` AS comment_txt" : "'' AS comment_txt";
    $dateExpr = ($tsCol !== '') ? "COALESCE(c.`$tsCol`, e.run_date)" : "e.run_date";

    $sql = "
        SELECT
            c.`$evIdCol` AS event_id,
            c.`$authorCol` AS author_id,
            rc.member_name AS coach_name,
            $commentSelect,
            $dateExpr AS comm_dt
        FROM `$chosenTable` c
        INNER JOIN tl_events e ON e.id = c.`$evIdCol`
        LEFT JOIN tl_runners rc ON rc.id = c.`$authorCol`
        WHERE c.`$evIdCol` IN ($inList)
          AND ($coachWhere OR c.`$authorCol` = " . (int)$loggedCoachId . ")
          AND c.`$authorCol` <> e.runner_id
        ORDER BY $dateExpr DESC, c.`$idCol` DESC
    ";

    try {
        $st = $conn->query($sql);
        while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
            $eid = (int)$row['event_id'];
            $aid = (int)$row['author_id'];
            $snippet = trim(preg_replace('/\s+/', ' ', strip_tags((string)$row['comment_txt'])));
            if (mb_strlen($snippet, 'UTF-8') > 70) {
                $snippet = mb_substr($snippet, 0, 69, 'UTF-8') . '…';
            }
            if (!isset($statusMap[$eid])) {
                $statusMap[$eid] = array(
                    'any_coach_commented' => true,
                    'my_coach_commented'  => ($aid === (int)$loggedCoachId),
                    'coach_name'          => !empty($row['coach_name']) ? (string)$row['coach_name'] : 'מאמן',
                    'snippet'             => $snippet,
                    'my_snippet'          => ($aid === (int)$loggedCoachId) ? $snippet : ''
                );
            } else {
                if ($aid === (int)$loggedCoachId && !$statusMap[$eid]['my_coach_commented']) {
                    $statusMap[$eid]['my_coach_commented'] = true;
                    $statusMap[$eid]['my_snippet'] = $snippet;
                }
            }
        }
    } catch (Exception $e) {}

    return $statusMap;
}

function crLoadLastCoachCommentsMap($conn) {
    $map = array();
    $commentTables = array('tl_event_comments', 'tl_comments');
    $chosenTable = '';
    foreach ($commentTables as $ct) {
        if (crTableExists($conn, $ct)) {
            $chosenTable = $ct;
            break;
        }
    }
    if ($chosenTable === '') return $map;

    $cCols = crGetTableColumns($conn, $chosenTable);
    $rCols = crGetTableColumns($conn, 'tl_runners');

    $evIdCol = crPickColumn($cCols, array('event_id'));
    $authorCol = crPickColumn($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
    $textCol = crPickColumn($cCols, array('comment', 'comment_text', 'body', 'notes'));
    $tsCol = crPickColumn($cCols, array('timestamp', 'created_at', 'comment_date', 'date_created', 'date'));
    $isCoachCommentCol = crPickColumn($cCols, array('is_coach'));

    if ($evIdCol === '' || $authorCol === '') return $map;

    $runnerCoachCol = crPickColumn($rCols, array('is_coach', 'coach', 'm_is_coach'));
    $runnerAdminCol = crPickColumn($rCols, array('is_admin', 'admin', 'm_is_admin'));

    $coachCondParts = array();
    if ($isCoachCommentCol !== '') {
        $coachCondParts[] = "c.`$isCoachCommentCol` = 1";
    }
    if ($runnerCoachCol !== '') {
        $coachCondParts[] = "rc.`$runnerCoachCol` = 1";
    }
    if ($runnerAdminCol !== '') {
        $coachCondParts[] = "rc.`$runnerAdminCol` = 1";
    }
    if (empty($coachCondParts)) {
        // Fallback: any comment from someone other than the runner themselves
        $coachCondParts[] = "c.`$authorCol` <> e.runner_id";
    } else {
        // Exclude runner commenting on their own workout even if runner is also a coach/admin
        $coachWhere = '(' . implode(' OR ', $coachCondParts) . ') AND c.`' . $authorCol . '` <> e.runner_id';
    }
    if (!isset($coachWhere)) {
        $coachWhere = implode(' OR ', $coachCondParts);
    }

    $dateExpr = ($tsCol !== '') ? "COALESCE(c.`$tsCol`, e.run_date)" : "e.run_date";
    $commentSelect = ($textCol !== '') ? "c.`$textCol` AS comment_txt" : "'' AS comment_txt";
    $idCol = crPickColumn($cCols, array('id', 'comment_id'), $evIdCol);

    $sql = "
        SELECT
            e.runner_id,
            $dateExpr AS comm_dt,
            $commentSelect,
            rc.member_name AS coach_name,
            e.id AS event_id
        FROM `$chosenTable` c
        INNER JOIN tl_events e ON e.id = c.`$evIdCol`
        LEFT JOIN tl_runners rc ON rc.id = c.`$authorCol`
        WHERE $coachWhere
          AND e.run_date >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)
        ORDER BY $dateExpr DESC, c.`$idCol` DESC
    ";

    try {
        $st = $conn->query($sql);
        while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
            $rid = (int)$row['runner_id'];
            if ($rid <= 0 || isset($map[$rid])) continue;
            $dtRaw = substr(trim((string)$row['comm_dt']), 0, 10);
            $snippet = trim(preg_replace('/\s+/', ' ', strip_tags((string)$row['comment_txt'])));
            if (mb_strlen($snippet, 'UTF-8') > 75) {
                $snippet = mb_substr($snippet, 0, 74, 'UTF-8') . '…';
            }
            $map[$rid] = array(
                'last_comment_date' => $dtRaw,
                'coach_name'        => !empty($row['coach_name']) ? (string)$row['coach_name'] : 'מאמן',
                'comment_snippet'   => $snippet,
                'event_id'          => (int)$row['event_id']
            );
        }
    } catch (Exception $e) {}

    return $map;
}

try {
    if (file_exists(__DIR__ . '/db_secure_connect.php')) {
        require_once __DIR__ . '/db_secure_connect.php';
    }
    if (function_exists('rlGetPdoConnection')) {
        $conn = rlGetPdoConnection();
    } elseif (function_exists('getConnection')) {
        $conn = getConnection();
    } else {
        throw new Exception('חיבור למסד הנתונים אינו זמין.');
    }
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");

    $auth = crGetAuthContext($conn);
    if ($auth['runner_id'] <= 0 || (!$auth['is_coach'] && !$auth['is_admin'])) {
        http_response_code(403);
        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => 'הגישה למכ״ם הקבוצה מורשית למאמנים ולמנהלים בלבד.'),
            'data'   => null
        ));
        exit;
    }

    $action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'load';

    // שליחת פרגון / הערת מאמן מהירה ישירות מתוך טבלת המכ"ם על האימון האחרון של המתאמן
    if ($action === 'quick_comment') {
        $eventId = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
        $commentText = isset($_POST['comment']) ? trim((string)$_POST['comment']) : '';

        if ($eventId <= 0 || $commentText === '') {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'נא להזין תוכן להערת המאמן.'),
                'data'   => null
            ));
            exit;
        }
        $commentLen = function_exists('mb_strlen') ? mb_strlen($commentText, 'UTF-8') : strlen($commentText);
        if ($commentLen > 2000) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'הערת המאמן ארוכה מדי (מקסימום 2,000 תווים).'),
                'data'   => null
            ));
            exit;
        }
        $stChkEv = $conn->prepare("SELECT id FROM tl_events WHERE id = :eid LIMIT 1");
        $stChkEv->execute(array(':eid' => $eventId));
        if (!$stChkEv->fetch(PDO::FETCH_ASSOC)) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'האימון המבוקש לא נמצא.'),
                'data'   => null
            ));
            exit;
        }

        $commentTables = array('tl_event_comments', 'tl_comments');
        $chosenTable = '';
        foreach ($commentTables as $ct) {
            if (crTableExists($conn, $ct)) {
                $chosenTable = $ct;
                break;
            }
        }
        if ($chosenTable === '') {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'טבלת התגובות לא נמצאה במסד הנתונים.'),
                'data'   => null
            ));
            exit;
        }

        $cCols = crGetTableColumns($conn, $chosenTable);
        $evIdCol = crPickColumn($cCols, array('event_id'));
        $authorCol = crPickColumn($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
        $textCol = crPickColumn($cCols, array('comment', 'comment_text', 'body', 'notes'));
        $tsCol = crPickColumn($cCols, array('timestamp', 'created_at', 'comment_date', 'date_created'));
        $isCoachCol = crPickColumn($cCols, array('is_coach'));

        $insCols = array("`$evIdCol`", "`$authorCol`", "`$textCol`");
        $insVals = array(':eid', ':aid', ':txt');
        $params = array(
            ':eid' => $eventId,
            ':aid' => $auth['runner_id'],
            ':txt' => $commentText
        );

        if ($tsCol !== '') {
            $insCols[] = "`$tsCol`";
            $insVals[] = 'NOW()';
        }
        if ($isCoachCol !== '') {
            $insCols[] = "`$isCoachCol`";
            $insVals[] = '1';
        }

        $sqlIns = "INSERT INTO `$chosenTable` (" . implode(',', $insCols) . ") VALUES (" . implode(',', $insVals) . ")";
        $stIns = $conn->prepare($sqlIns);
        $stIns->execute($params);

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'comment_id' => (int)$conn->lastInsertId(),
                'event_id'   => $eventId,
                'date_iso'   => date('Y-m-d')
            )
        ));
        exit;
    }

    // action === 'load'
    $weekOffset = isset($_REQUEST['week_offset']) ? (int)$_REQUEST['week_offset'] : 0;
    $weekInfo = crResolveWeekBounds($weekOffset);
    $wStart = $weekInfo['start_date'];
    $wEnd = $weekInfo['end_date'];
    $todayIso = date('Y-m-d');
    $todayMid = strtotime($todayIso . ' 00:00:00');

    // 1. שליפת רשימת המתאמנים הפעילים
    $rCols = crGetTableColumns($conn, 'tl_runners');
    $whereActiveParts = array();
    if (isset($rCols['m_show_profile'])) {
        $whereActiveParts[] = "r.m_show_profile = 1";
    } elseif (isset($rCols['active'])) {
        $whereActiveParts[] = "r.active = 1";
    } elseif (isset($rCols['is_active'])) {
        $whereActiveParts[] = "r.is_active = 1";
    }
    $whereRunnersSql = !empty($whereActiveParts) ? ('WHERE ' . implode(' AND ', $whereActiveParts)) : '';

    $runners = array();
    $stRunners = $conn->query("SELECT r.id, r.member_name FROM tl_runners r $whereRunnersSql ORDER BY r.member_name ASC");
    while ($stRunners && ($rr = $stRunners->fetch(PDO::FETCH_ASSOC))) {
        $rid = (int)$rr['id'];
        if ($rid <= 0) continue;
        $runners[$rid] = array(
            'runner_id'   => $rid,
            'runner_name' => trim((string)$rr['member_name'])
        );
    }

    if (empty($runners)) {
        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'week'    => $weekInfo,
                'summary' => array('active_count' => 0, 'inactive_7d' => 0, 'no_feedback_21d' => 0, 'fatigue_alerts' => 0, 'team_week_km' => 0),
                'runners' => array()
            )
        ));
        exit;
    }

    $goalsMap = crLoadGoalsMap($conn);
    $coachCommentsMap = crLoadLastCoachCommentsMap($conn);

    // 2. אימוני השבוע הנבחר (לא כולל אימון שבוטל=10 ויום מנוחה=11)
    $evCols = crGetTableColumns($conn, 'tl_events');
    $rpeCol = crPickColumn($evCols, array('rpe', 'rpe_id'));
    $rpeSelect = ($rpeCol !== '') ? "e.`$rpeCol` AS rpe_val" : "0 AS rpe_val";
    $notesSelect = isset($evCols['notes']) ? "e.notes AS notes_val" : "'' AS notes_val";

    $stWeekEv = $conn->prepare("
        SELECT
            e.id,
            e.runner_id,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            COALESCE(e.run_distance, 0) AS run_distance,
            COALESCE(e.warmup_distance, 0) AS warmup_distance,
            COALESCE(e.cooldown_distance, 0) AS cooldown_distance,
            COALESCE(e.run_time, 0) AS run_time,
            COALESCE(e.pulse, 0) AS pulse,
            $rpeSelect,
            $notesSelect
        FROM tl_events e
        WHERE DATE(e.run_date) >= :ws AND DATE(e.run_date) <= :we
          AND e.run_type_id NOT IN (10, 11)
        ORDER BY e.run_date DESC, e.id DESC
    ");
    $stWeekEv->execute(array(':ws' => $wStart, ':we' => $wEnd));

    $weekStats = array();
    while ($ev = $stWeekEv->fetch(PDO::FETCH_ASSOC)) {
        $rid = (int)$ev['runner_id'];
        if (!isset($runners[$rid])) continue;

        if (!isset($weekStats[$rid])) {
            $weekStats[$rid] = array(
                'week_km'            => 0.0,
                'workout_count'      => 0,
                'quality_count'      => 0,
                'Cross_count'        => 0,
                'rpe_sum'            => 0.0,
                'rpe_cnt'            => 0,
                'max_rpe'            => 0,
                'easy_runs_Week'     => array(),
                'latest_week_ev_id'  => (int)$ev['id'],
                'latest_week_ev_day' => (string)$ev['run_day'],
                'latest_week_notes'  => trim((string)$ev['notes_val'])
            );
        }

        $rtype = (int)$ev['run_type_id'];
        $mainDist = (float)$ev['run_distance'];
        $totDist = ($rtype === 14) ? 0.0 : ($mainDist + (float)$ev['warmup_distance'] + (float)$ev['cooldown_distance']);

        $weekStats[$rid]['week_km'] += $totDist;
        $weekStats[$rid]['workout_count']++;

        if (in_array($rtype, array(3, 4, 5, 7, 8), true)) {
            $weekStats[$rid]['quality_count']++;
        }
        if (in_array($rtype, array(9, 13, 14, 15, 16), true)) {
            $weekStats[$rid]['Cross_count']++;
        }

        $rpeVal = (int)$ev['rpe_val'];
        // במערכת ברירת המחדל ללא דירוג היא 1; נתייחס לדירוג ידני או גבוה
        if ($rpeVal > 1) {
            $weekStats[$rid]['rpe_sum'] += $rpeVal;
            $weekStats[$rid]['rpe_cnt']++;
            if ($rpeVal > $weekStats[$rid]['max_rpe']) {
                $weekStats[$rid]['max_rpe'] = $rpeVal;
            }
        }

        // איסוף ריצות קלות / קצב בינוני / ארוכה לבדיקת עייפות חריגה (RPE גבוה בקצב קל)
        $runTimeSec = (int)$ev['run_time'];
        if (in_array($rtype, array(1, 2, 6), true) && $mainDist >= 3.0 && $runTimeSec > 0) {
            $weekStats[$rid]['easy_runs_Week'][] = array(
                'event_id' => (int)$ev['id'],
                'run_day'  => (string)$ev['run_day'],
                'rtype'    => $rtype,
                'dist_km'  => round($mainDist, 1),
                'pace_sec' => (int)round($runTimeSec / $mainDist),
                'rpe'      => $rpeVal,
                'pulse'    => (int)$ev['pulse']
            );
        }
    }

    // 3. שליפת היסטוריית 90 ימים לכל מתאמן:
    // א) תאריך האימון האחרון בכלל + מזהה האימון האחרון (עבור מתאמנים שלא כתבו מעל שבוע ועבור כפתור תגובה מהירה)
    // ב) ממוצע ק"מ שבועי ב-4 השבועות האחרונים (למי שאין יעד ק"מ אישי מוגדר בדשבורד)
    // ג) קצב ייחוס ממוצע בריצות קלות של המתאמן לזיהוי מדויק של "קצב קל עם RPE חריג"
    $stHist = $conn->query("
        SELECT
            e.id,
            e.runner_id,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            COALESCE(e.run_distance, 0) AS run_distance,
            COALESCE(e.warmup_distance, 0) AS warmup_distance,
            COALESCE(e.cooldown_distance, 0) AS cooldown_distance,
            COALESCE(e.run_time, 0) AS run_time
        FROM tl_events e
        WHERE e.run_date >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
          AND e.run_type_id NOT IN (10, 11)
        ORDER BY e.run_date DESC, e.id DESC
    ");

    $histMap = array();
    $fourWeeksAgoIso = date('Y-m-d', $todayMid - (28 * 86400));

    while ($stHist && ($hev = $stHist->fetch(PDO::FETCH_ASSOC))) {
        $rid = (int)$hev['runner_id'];
        if (!isset($runners[$rid])) continue;

        $rDay = (string)$hev['run_day'];
        $rtype = (int)$hev['run_type_id'];
        $mainDist = (float)$hev['run_distance'];
        $totDist = ($rtype === 14) ? 0.0 : ($mainDist + (float)$hev['warmup_distance'] + (float)$hev['cooldown_distance']);

        if (!isset($histMap[$rid])) {
            $histMap[$rid] = array(
                'last_workout_date' => $rDay,
                'last_event_id'     => (int)$hev['id'],
                'last_28d_km'       => 0.0,
                'easy_pace_sum_sec' => 0.0,
                'easy_pace_km_sum'  => 0.0,
                'active_90d'        => false
            );
        }

        if ($rDay >= date('Y-m-d', $todayMid - (90 * 86400))) {
            $histMap[$rid]['active_90d'] = true;
        }
        if ($rDay >= $fourWeeksAgoIso) {
            $histMap[$rid]['last_28d_km'] += $totDist;
        }
        if (in_array($rtype, array(1, 2), true) && $mainDist >= 4.0 && (int)$hev['run_time'] > 0) {
            $pSec = (float)$hev['run_time'] / $mainDist;
            if ($pSec >= 180 && $pSec <= 600) {
                $histMap[$rid]['easy_pace_sum_sec'] += ((float)$hev['run_time']);
                $histMap[$rid]['easy_pace_km_sum'] += $mainDist;
            }
        }
    }

    // 4. עבור מתאמנים שלא התאמנו ב-180 הימים האחרונים - נבדוק מתי האימון האחרון שלהם אי-פעם
    $stLastEver = $conn->query("
        SELECT runner_id, MAX(DATE(run_date)) AS last_dt, MAX(id) AS last_id
        FROM tl_events
        WHERE run_type_id NOT IN (10, 11)
        GROUP BY runner_id
    ");
    $lastEverMap = array();
    while ($stLastEver && ($ler = $stLastEver->fetch(PDO::FETCH_ASSOC))) {
        $lastEverMap[(int)$ler['runner_id']] = array(
            'last_dt' => (string)$ler['last_dt'],
            'last_id' => (int)$ler['last_id']
        );
    }

    // 4ב. בדיקה ממוקדת על האימון האחרון של כל מתאמן: האם כבר קיבל הערת מאמן (וממני ספציפית) או טרם קיבל
    $allLastEventIds = array();
    foreach ($runners as $ridKey => $_rTmp) {
        $wTmp = isset($weekStats[$ridKey]) ? $weekStats[$ridKey] : null;
        $hTmp = isset($histMap[$ridKey]) ? $histMap[$ridKey] : null;
        $leTmp = isset($lastEverMap[$ridKey]) ? $lastEverMap[$ridKey] : null;
        $leid = $wTmp ? $wTmp['latest_week_ev_id'] : ($hTmp ? $hTmp['last_event_id'] : ($leTmp ? $leTmp['last_id'] : 0));
        if ($leid > 0) {
            $allLastEventIds[] = $leid;
        }
    }
    $lastEventCommentStatusMap = crLoadLastEventCoachCommentStatus($conn, $allLastEventIds, $auth['runner_id']);

    // 5. הרכבת שורת המכ"ם לכל מתאמן + סיווג התרעות
    $rowsOut = array();
    $summary = array(
        'active_count'              => 0,
        'inactive_7d'               => 0,
        'no_feedback_21d'           => 0,
        'fatigue_alerts'            => 0,
        'team_week_km'              => 0.0,
        'team_workouts'             => 0,
        'last_workout_commented'    => 0,
        'last_workout_uncommented'  => 0,
        'last_workout_my_commented' => 0
    );

    foreach ($runners as $rid => $rBase) {
        $w = isset($weekStats[$rid]) ? $weekStats[$rid] : null;
        $h = isset($histMap[$rid]) ? $histMap[$rid] : null;
        $le = isset($lastEverMap[$rid]) ? $lastEverMap[$rid] : null;

        $lastWorkoutDate = $h ? $h['last_workout_date'] : ($le ? $le['last_dt'] : '');
        $lastEventId = $w ? $w['latest_week_ev_id'] : ($h ? $h['last_event_id'] : ($le ? $le['last_id'] : 0));

        // נכלול במכ"ם הפעיל מתאמנים שהיו פעילים ב-120 הימים האחרונים או שיש להם יעד מוגדר (וכן נאפשר להציג רדומים ותיקים בסינון)
        $daysSinceWorkout = null;
        if ($lastWorkoutDate !== '') {
            $lwMid = strtotime($lastWorkoutDate . ' 00:00:00');
            if ($lwMid !== false) {
                $daysSinceWorkout = max(0, (int)round(($todayMid - $lwMid) / 86400));
            }
        }

        $hasGoalRow = isset($goalsMap[$rid]);
        $isRecentlyActive = ($daysSinceWorkout !== null && $daysSinceWorkout <= 120) || $hasGoalRow || ($w !== null);
        $isDormantArchive = !$isRecentlyActive;

        $weekKm = $w ? round($w['week_km'], 1) : 0.0;
        $workoutCount = $w ? (int)$w['workout_count'] : 0;
        $qualityCount = $w ? (int)$w['quality_count'] : 0;

        // יעד ק"מ שבועי: מהדשבורד אם הוגדר, אחרת ממוצע 4 שבועות אחרונים (מינימום 30 ק"מ לתצוגת ייחוס), עם סימון האם היעד מוגדר או משוער
        $goalKm = ($hasGoalRow && $goalsMap[$rid]['weekly_km_goal'] > 0) ? (float)$goalsMap[$rid]['weekly_km_goal'] : 0.0;
        $goalIsEstimated = false;
        if ($goalKm <= 0 && $h && $h['last_28d_km'] > 0) {
            $goalKm = round(max(20.0, $h['last_28d_km'] / 4.0));
            $goalIsEstimated = true;
        }
        $goalPct = ($goalKm > 0) ? (int)round(($weekKm / $goalKm) * 100) : 0;

        // בדיקת הערת מאמן אחרונה
        $cc = isset($coachCommentsMap[$rid]) ? $coachCommentsMap[$rid] : null;
        $lastCoachDate = $cc ? $cc['last_comment_date'] : '';
        $daysSinceCoach = null;
        if ($lastCoachDate !== '') {
            $lcMid = strtotime($lastCoachDate . ' 00:00:00');
            if ($lcMid !== false) {
                $daysSinceCoach = max(0, (int)round(($todayMid - $lcMid) / 86400));
            }
        }
        $needsCoachAttention = (!$isDormantArchive) && ($workoutCount > 0 || ($daysSinceWorkout !== null && $daysSinceWorkout <= 21)) && ($daysSinceCoach === null || $daysSinceCoach >= 21);

        // זיהוי עייפות חריגה: RPE גבוה (>= 7) בריצה קלה / ארוכה נינוחה, או RPE >= 6 כאשר הקצב איטי ב-35+ שניות מקצב המטרה / מהקצב הקל הרגיל שלו
        $fatigueFlag = false;
        $fatigueReason = '';
        $avgEasyPaceSec = ($h && $h['easy_pace_km_sum'] >= 8.0) ? (int)round($h['easy_pace_sum_sec'] / $h['easy_pace_km_sum']) : 0;
        $targetPaceSec = ($hasGoalRow && $goalsMap[$rid]['target_pace_sec'] > 0) ? (int)$goalsMap[$rid]['target_pace_sec'] : 0;

        if ($w && !empty($w['easy_runs_Week'])) {
            foreach ($w['easy_runs_Week'] as $er) {
                $erRpe = (int)$er['rpe'];
                $erPace = (int)$er['pace_sec'];
                $isEasyType = ($er['rtype'] === 1); // ריצה קלה מפורשת
                $isSlowVsTarget = ($targetPaceSec > 0 && $erPace >= ($targetPaceSec + 40));
                $isSlowVsHabit = ($avgEasyPaceSec > 0 && $erPace >= ($avgEasyPaceSec - 5));

                if (($isEasyType && $erRpe >= 7) || ($erRpe >= 7 && ($isSlowVsTarget || $isSlowVsHabit)) || ($isEasyType && $erRpe >= 6 && $isSlowVsTarget)) {
                    $fatigueFlag = true;
                    $dParts = explode('-', $er['run_day']);
                    $dShort = (count($dParts) === 3) ? ($dParts[2] . '/' . $dParts[1]) : $er['run_day'];
                    $fatigueReason = 'מאמץ גבוה (RPE ' . $erRpe . ') בריצה קלה של ' . $er['dist_km'] . ' ק״מ (' . crFormatPaceStr($erPace) . '/ק״מ, ' . $dShort . ')';
                    break;
                }
            }
        }
        // בדיקה נוספת: ממוצע RPE שבועי >= 8 על פני 3+ אימונים
        $avgRpeWeek = ($w && $w['rpe_cnt'] > 0) ? round($w['rpe_sum'] / $w['rpe_cnt'], 1) : 0.0;
        if (!$fatigueFlag && $w && $w['rpe_cnt'] >= 3 && $avgRpeWeek >= 8.0) {
            $fatigueFlag = true;
            $fatigueReason = 'עומס סובייקטיבי מצטבר גבוה השבוע (ממוצע RPE ' . $avgRpeWeek . ')';
        }

        // התרעת חוסר פעילות: לא כתב ביומן מעל 7 ימים (בין 8 ל-120 ימים במכ"ם הפעיל)
        $inactiveOver7d = (!$isDormantArchive) && ($daysSinceWorkout === null || $daysSinceWorkout > 7);

        // קביעת עדיפות מיון למאמן (0 = עייפות חריגה, 1 = לא כתב מעל שבוע, 2 = לא קיבל יחס מאמן 21+ יום, 3 = תקין ופעיל, 4 = ארכיון לא פעיל)
        $priorityRank = 3;
        $statusBadge = 'תקין ופעיל';
        $statusTone = 'ok';

        if ($isDormantArchive) {
            $priorityRank = 4;
            $statusBadge = 'לא פעיל ביומן';
            $statusTone = 'dormant';
        } elseif ($fatigueFlag) {
            $priorityRank = 0;
            $statusBadge = 'עייפות חריגה';
            $statusTone = 'fatigue';
        } elseif ($inactiveOver7d) {
            $priorityRank = 1;
            $statusBadge = ($daysSinceWorkout !== null) ? ('לא עדכן ' . $daysSinceWorkout . ' ימים') : 'טרם הזין אימונים';
            $statusTone = 'inactive';
        } elseif ($needsCoachAttention) {
            $priorityRank = 2;
            $statusBadge = 'ממתין ליחס מאמן';
            $statusTone = 'feedback';
        }

        $lastEvCommInfo = ($lastEventId > 0 && isset($lastEventCommentStatusMap[$lastEventId])) ? $lastEventCommentStatusMap[$lastEventId] : null;
        $lastWorkoutHasCoachComment = ($lastEvCommInfo !== null && !empty($lastEvCommInfo['any_coach_commented']));
        $lastWorkoutHasMyComment = ($lastEvCommInfo !== null && !empty($lastEvCommInfo['my_coach_commented']));
        $lastWorkoutCoachName = $lastEvCommInfo ? $lastEvCommInfo['coach_name'] : '';
        $lastWorkoutCoachSnippet = $lastEvCommInfo ? ($lastWorkoutHasMyComment && $lastEvCommInfo['my_snippet'] !== '' ? $lastEvCommInfo['my_snippet'] : $lastEvCommInfo['snippet']) : '';

        if (!$isDormantArchive) {
            $summary['active_count']++;
            $summary['team_week_km'] += $weekKm;
            $summary['team_workouts'] += $workoutCount;
            if ($inactiveOver7d) $summary['inactive_7d']++;
            if ($needsCoachAttention) $summary['no_feedback_21d']++;
            if ($fatigueFlag) $summary['fatigue_alerts']++;
            if ($lastEventId > 0) {
                if ($lastWorkoutHasCoachComment) {
                    $summary['last_workout_commented']++;
                } else {
                    $summary['last_workout_uncommented']++;
                }
                if ($lastWorkoutHasMyComment) {
                    $summary['last_workout_my_commented']++;
                }
            }
        }

        $rowsOut[] = array(
            'runner_id'             => $rid,
            'runner_name'           => $rBase['runner_name'],
            'is_dormant_archive'    => $isDormantArchive,
            'week_km'               => $weekKm,
            'goal_km'               => $goalKm,
            'goal_is_estimated'     => $goalIsEstimated,
            'goal_pct'              => $goalPct,
            'target_race_name'      => $hasGoalRow ? $goalsMap[$rid]['target_race_name'] : '',
            'workout_count'         => $workoutCount,
            'quality_count'         => $qualityCount,
            'avg_rpe_week'          => $avgRpeWeek,
            'last_workout_date'     => $lastWorkoutDate,
            'days_since_workout'    => $daysSinceWorkout,
            'inactive_over_7d'      => $inactiveOver7d,
            'last_event_id'                  => $lastEventId,
            'last_workout_commented'         => $lastWorkoutHasCoachComment,
            'last_workout_my_comment'        => $lastWorkoutHasMyComment,
            'last_workout_coach_name'        => $lastWorkoutCoachName,
            'last_workout_coach_snippet'     => $lastWorkoutCoachSnippet,
            'last_coach_date'                => $lastCoachDate,
            'days_since_coach'      => $daysSinceCoach,
            'last_coach_name'       => $cc ? $cc['coach_name'] : '',
            'last_coach_snippet'    => $cc ? $cc['comment_snippet'] : '',
            'needs_coach_attention' => $needsCoachAttention,
            'fatigue_flag'          => $fatigueFlag,
            'fatigue_reason'        => $fatigueReason,
            'status_badge'          => $statusBadge,
            'status_tone'           => $statusTone,
            'priority_rank'         => $priorityRank
        );
    }

    // מיון ברירת מחדל: קודם התרעות דורשות התייחסות (עייפות -> חוסר עדכון 7+ ימים -> חוסר משוב מאמן), ובתוכן לפי ק"מ שבועי יורד
    usort($rowsOut, function ($a, $b) {
        if ($a['priority_rank'] !== $b['priority_rank']) {
            return $a['priority_rank'] - $b['priority_rank'];
        }
        if ($a['week_km'] != $b['week_km']) {
            return ($a['week_km'] < $b['week_km']) ? 1 : -1;
        }
        return strcmp($a['runner_name'], $b['runner_name']);
    });

    $summary['team_week_km'] = round($summary['team_week_km'], 1);

    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => ''),
        'data'   => array(
            'week'    => $weekInfo,
            'summary' => $summary,
            'runners' => $rowsOut
        )
    ));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => $e->getMessage()),
        'data'   => null
    ));
}
