<?php
require_once 'ajax_page_init.php';
require_once 'event_common.php';

header('Content-Type: application/json; charset=utf-8');

$loggedMemberId = (int)$memberAuthentication->getMemberId();
$isCoach = ($memberAuthentication->isCoach() == 1);
$isAdmin = ($memberAuthentication->isAdmin() == 1);

if ($loggedMemberId <= 0) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => 'משתמש לא מחובר'),
        'data' => null
    ));
    exit;
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ensureGoalsTable($conn);
    ensureSecondaryRacesTable($conn);
    ensureClubEventsTableForDash($conn);

    $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'load';

    if ($action === 'save_goals') {
        handleSaveGoals($conn, $loggedMemberId, $isCoach, $isAdmin);
    } elseif ($action === 'save_coach_plan') {
        handleSaveCoachPlan($conn, $loggedMemberId, $isCoach, $isAdmin);
    } elseif ($action === 'add_secondary_race') {
        handleAddSecondaryRace($conn, $loggedMemberId, $isCoach, $isAdmin);
    } elseif ($action === 'delete_secondary_race') {
        handleDeleteSecondaryRace($conn, $loggedMemberId, $isCoach, $isAdmin);
    } elseif ($action === 'save_secondary_coach_notes') {
        handleSaveSecondaryCoachNotes($conn, $loggedMemberId, $isCoach, $isAdmin);
    } elseif ($action === 'coach_comments') {
        handleCoachCommentsOnly($conn, $loggedMemberId);
    } else {
        handleLoadDashboard($conn, $loggedMemberId, $isCoach, $isAdmin);
    }
    $conn = null;
} catch (Exception $e) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data' => null
    ));
}

function ensureClubEventsTableForDash($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_club_events (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        event_category VARCHAR(50) NOT NULL DEFAULT 'race',
        event_date DATE NOT NULL,
        event_time VARCHAR(20) NOT NULL DEFAULT '',
        location VARCHAR(255) NOT NULL DEFAULT '',
        details TEXT NULL,
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_club_ev_date (event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function fetchUpcomingClubEventsForDashboard($conn) {
    $topThree = array();
    $weekAlerts = array();
    try {
        $todayTs = strtotime(date('Y-m-d') . ' 00:00:00');
        $stmt = $conn->query("
            SELECT id, title, event_category,
                   DATE_FORMAT(event_date, '%Y-%m-%d') AS event_date,
                   COALESCE(event_time, '') AS event_time,
                   COALESCE(location, '') AS location,
                   COALESCE(details, '') AS details
            FROM tl_club_events
            WHERE event_date >= CURDATE()
            ORDER BY event_date ASC, event_time ASC, id ASC
            LIMIT 10
        ");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $evTs = strtotime($row['event_date'] . ' 00:00:00');
            $daysUntil = ($evTs !== false) ? (int)round(($evTs - $todayTs) / 86400) : 999;
            $row['id'] = (int)$row['id'];
            $row['days_until'] = $daysUntil;

            if (count($topThree) < 3) {
                $topThree[] = $row;
            }
            if ($daysUntil >= 0 && $daysUntil <= 7) {
                $weekAlerts[] = $row;
            }
        }
    } catch (Exception $ignore) {}

    return array(
        'top_three' => $topThree,
        'week_alerts' => $weekAlerts
    );
}

function getTableColumnsMap($conn, $tableName) {
    $cols = array();
    try {
        $stmt = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tableName) . "`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $cols[strtolower($row['Field'])] = $row['Field'];
        }
    } catch (Exception $e) {}
    return $cols;
}

function pickColumnExpr($colsMap, $alias, $candidates, $defaultSql = '0') {
    foreach ($candidates as $cand) {
        $key = strtolower($cand);
        if (isset($colsMap[$key])) {
            $col = $colsMap[$key];
            return ($alias ? ($alias . '.`' . $col . '`') : ('`' . $col . '`'));
        }
    }
    return $defaultSql;
}

function getRpeMap($conn) {
    $fallback = array(
        1  => 'קל - 1',
        2  => 'קל - 2',
        3  => 'קל - 3',
        4  => 'בינוני - 4',
        5  => 'בינוני - 5',
        6  => 'בינוני - 6',
        7  => 'קשה - 7',
        8  => 'קשה - 8',
        9  => 'קשה - 9',
        10 => 'מאמץ מקסימלי - 10'
    );
    try {
        $stmt = $conn->query("SELECT id, description FROM tl_rpe ORDER BY id ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $map = array();
            foreach ($rows as $r) {
                $id = (int)$r['id'];
                $desc = trim((string)$r['description']);
                if ($id > 0 && $desc !== '') {
                    $map[$id] = $desc;
                }
            }
            if (!empty($map)) {
                return $map + $fallback;
            }
        }
    } catch (Exception $e) {}
    return $fallback;
}

function describeRpeScore($avgRpe, $rpeMap) {
    if ($avgRpe <= 0) {
        return '';
    }
    $nearest = max(1, min(10, (int)round($avgRpe)));
    if (isset($rpeMap[$nearest])) {
        $clean = trim(preg_replace('/^[\d\s\-–]+|[\d\s\-–]+$/u', '', $rpeMap[$nearest]));
        if ($clean !== '') {
            return $clean;
        }
    }
    if ($avgRpe < 3.5) return 'קל';
    if ($avgRpe < 6.5) return 'בינוני';
    if ($avgRpe < 9.5) return 'קשה';
    return 'מאמץ מקסימלי';
}

function ensureGoalsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS tl_runner_dashboard_goals (
        runner_id INT NOT NULL PRIMARY KEY,
        weekly_km_goal DECIMAL(6,1) NOT NULL DEFAULT 80.0,
        target_pace_sec INT NOT NULL DEFAULT 270,
        target_race_id INT NULL,
        target_race_name VARCHAR(255) NOT NULL DEFAULT '',
        target_race_date DATE NULL,
        target_race_distance DECIMAL(6,3) NOT NULL DEFAULT 42.195,
        coach_race_plan TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    $conn->exec($sql);

    try {
        $conn->exec("INSERT IGNORE INTO tl_run_types (id, type) VALUES (14, 'שחייה'), (15, 'קרוספיט')");
    } catch (Exception $ignore) {}
}

function ensureSecondaryRacesTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS tl_runner_secondary_races (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        race_name VARCHAR(255) NOT NULL,
        race_date DATE NULL,
        race_distance DECIMAL(6,3) NOT NULL DEFAULT 21.097,
        target_pace_sec INT NOT NULL DEFAULT 0,
        coach_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sec_runner (runner_id, race_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    $conn->exec($sql);
}

function parsePaceToSeconds($paceStr, $defaultSec = 270) {
    $paceStr = trim((string)$paceStr);
    if (preg_match('/^(\d{1,2}):([0-5]\d)$/', $paceStr, $m)) {
        $sec = ((int)$m[1] * 60) + (int)$m[2];
        if ($sec >= 140 && $sec <= 720) {
            return $sec;
        }
    }
    return $defaultSec;
}

function formatSecondsToPace($sec) {
    if (!$sec || $sec <= 0) return '--:--';
    $sec = (int)round($sec);
    $m = floor($sec / 60);
    $s = $sec % 60;
    return $m . ':' . str_pad((string)$s, 2, '0', STR_PAD_LEFT);
}

function formatSecondsToHMS($sec) {
    if (!$sec || $sec <= 0) return '--:--:--';
    $sec = (int)round($sec);
    $h = floor($sec / 3600);
    $m = floor(($sec % 3600) / 60);
    $s = $sec % 60;
    if ($h > 0) {
        return str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ':' .
               str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ':' .
               str_pad((string)$s, 2, '0', STR_PAD_LEFT);
    }
    return str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ':' .
           str_pad((string)$s, 2, '0', STR_PAD_LEFT);
}

function fetchSecondaryRaces($conn, $runnerId) {
    $stmt = $conn->prepare("
        SELECT id, runner_id, race_name, race_date, race_distance, target_pace_sec, COALESCE(coach_notes, '') AS coach_notes
        FROM tl_runner_secondary_races
        WHERE runner_id = :rid
        ORDER BY (race_date IS NULL) ASC, race_date ASC, id ASC
    ");
    $stmt->execute(array(':rid' => $runnerId));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $out = array();
    foreach ($rows as $r) {
        $dist = (float)$r['race_distance'];
        $pSec = (int)$r['target_pace_sec'];
        $out[] = array(
            'id' => (int)$r['id'],
            'race_name' => $r['race_name'],
            'race_date' => $r['race_date'],
            'race_distance' => $dist,
            'target_pace_sec' => $pSec,
            'target_pace_str' => $pSec > 0 ? formatSecondsToPace($pSec) : '',
            'target_time_str' => ($pSec > 0 && $dist > 0) ? formatSecondsToHMS($pSec * $dist) : '',
            'coach_notes' => (string)$r['coach_notes']
        );
    }
    return $out;
}

function handleAddSecondaryRace($conn, $loggedMemberId, $isCoach, $isAdmin) {
    $runnerId = isset($_POST['runner_id']) ? (int)$_POST['runner_id'] : $loggedMemberId;
    if ($runnerId !== $loggedMemberId && !$isCoach && !$isAdmin) {
        throw new Exception('אין הרשאה להוסיף מרוץ ביניים למתאמן אחר');
    }

    $raceName = isset($_POST['race_name']) ? trim($_POST['race_name']) : '';
    if ($raceName === '') {
        throw new Exception('יש להזין את שם המרוץ');
    }
    $raceDate = !empty($_POST['race_date']) ? trim($_POST['race_date']) : null;
    if ($raceDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raceDate)) {
        $raceDate = null;
    }
    $raceDist = isset($_POST['race_distance']) ? (float)$_POST['race_distance'] : 21.097;
    if ($raceDist <= 0) $raceDist = 21.097;

    $targetPaceSec = !empty($_POST['target_pace']) ? parsePaceToSeconds($_POST['target_pace'], 0) : 0;
    $coachNotes = ($isCoach || $isAdmin) && isset($_POST['coach_notes']) ? trim($_POST['coach_notes']) : '';

    $stmt = $conn->prepare("
        INSERT INTO tl_runner_secondary_races (runner_id, race_name, race_date, race_distance, target_pace_sec, coach_notes)
        VALUES (:rid, :rname, :rdate, :rdist, :psec, :cnotes)
    ");
    $stmt->execute(array(
        ':rid' => $runnerId,
        ':rname' => $raceName,
        ':rdate' => $raceDate,
        ':rdist' => $raceDist,
        ':psec' => $targetPaceSec,
        ':cnotes' => $coachNotes
    ));

    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data' => array('secondary_races' => fetchSecondaryRaces($conn, $runnerId))
    ));
}

function handleDeleteSecondaryRace($conn, $loggedMemberId, $isCoach, $isAdmin) {
    $raceRowId = isset($_POST['sec_race_id']) ? (int)$_POST['sec_race_id'] : 0;
    if ($raceRowId <= 0) {
        throw new Exception('מזהה מרוץ לא תקין');
    }
    $stmtCheck = $conn->prepare("SELECT runner_id FROM tl_runner_secondary_races WHERE id = :id LIMIT 1");
    $stmtCheck->execute(array(':id' => $raceRowId));
    $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new Exception('המרוץ לא נמצא');
    }
    $runnerId = (int)$row['runner_id'];
    if ($runnerId !== $loggedMemberId && !$isCoach && !$isAdmin) {
        throw new Exception('אין הרשאה למחוק מרוץ זה');
    }

    $stmtDel = $conn->prepare("DELETE FROM tl_runner_secondary_races WHERE id = :id");
    $stmtDel->execute(array(':id' => $raceRowId));

    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data' => array('secondary_races' => fetchSecondaryRaces($conn, $runnerId))
    ));
}

function handleSaveSecondaryCoachNotes($conn, $loggedMemberId, $isCoach, $isAdmin) {
    if (!$isCoach && !$isAdmin) {
        throw new Exception('רק מאמן או מנהל יכולים לשמור הערות מאמן למרוץ');
    }
    $raceRowId = isset($_POST['sec_race_id']) ? (int)$_POST['sec_race_id'] : 0;
    $notes = isset($_POST['coach_notes']) ? trim($_POST['coach_notes']) : '';
    if ($raceRowId <= 0) {
        throw new Exception('מזהה מרוץ לא תקין');
    }

    $stmt = $conn->prepare("UPDATE tl_runner_secondary_races SET coach_notes = :notes WHERE id = :id");
    $stmt->execute(array(':notes' => $notes, ':id' => $raceRowId));

    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
}

function handleSaveGoals($conn, $loggedMemberId, $isCoach, $isAdmin) {
    $runnerId = isset($_POST['runner_id']) ? (int)$_POST['runner_id'] : $loggedMemberId;
    if ($runnerId !== $loggedMemberId && !$isCoach && !$isAdmin) {
        throw new Exception('אין הרשאה לעדכן יעדים עבור מתאמן אחר');
    }

    $weeklyKmGoal = isset($_POST['weekly_km_goal']) ? max(0, min(400, (float)$_POST['weekly_km_goal'])) : 80.0;
    $targetPaceSec = isset($_POST['target_pace']) ? parsePaceToSeconds($_POST['target_pace']) : 270;
    $targetRaceId = !empty($_POST['target_race_id']) ? (int)$_POST['target_race_id'] : null;
    $targetRaceName = isset($_POST['target_race_name']) ? trim($_POST['target_race_name']) : '';
    $targetRaceDate = !empty($_POST['target_race_date']) ? trim($_POST['target_race_date']) : null;
    if ($targetRaceDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $targetRaceDate)) {
        $targetRaceDate = null;
    }
    $targetRaceDistance = isset($_POST['target_race_distance']) ? (float)$_POST['target_race_distance'] : 42.195;
    if ($targetRaceDistance <= 0) {
        $targetRaceDistance = 42.195;
    }

    $sql = "INSERT INTO tl_runner_dashboard_goals
                (runner_id, weekly_km_goal, target_pace_sec, target_race_id, target_race_name, target_race_date, target_race_distance)
            VALUES
                (:runner_id, :weekly_km_goal, :target_pace_sec, :target_race_id, :target_race_name, :target_race_date, :target_race_distance)
            ON DUPLICATE KEY UPDATE
                weekly_km_goal = VALUES(weekly_km_goal),
                target_pace_sec = VALUES(target_pace_sec),
                target_race_id = VALUES(target_race_id),
                target_race_name = VALUES(target_race_name),
                target_race_date = VALUES(target_race_date),
                target_race_distance = VALUES(target_race_distance)";

    $stmt = $conn->prepare($sql);
    $stmt->execute(array(
        ':runner_id' => $runnerId,
        ':weekly_km_goal' => $weeklyKmGoal,
        ':target_pace_sec' => $targetPaceSec,
        ':target_race_id' => $targetRaceId,
        ':target_race_name' => $targetRaceName,
        ':target_race_date' => $targetRaceDate,
        ':target_race_distance' => $targetRaceDistance
    ));

    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
}

function handleSaveCoachPlan($conn, $loggedMemberId, $isCoach, $isAdmin) {
    if (!$isCoach && !$isAdmin) {
        throw new Exception('רק מאמן או מנהל יכולים לשמור תוכנית מרוץ');
    }
    $runnerId = isset($_POST['runner_id']) ? (int)$_POST['runner_id'] : $loggedMemberId;
    $plan = isset($_POST['coach_race_plan']) ? trim($_POST['coach_race_plan']) : '';

    $sql = "INSERT INTO tl_runner_dashboard_goals (runner_id, coach_race_plan)
            VALUES (:runner_id, :plan)
            ON DUPLICATE KEY UPDATE coach_race_plan = VALUES(coach_race_plan)";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(':runner_id' => $runnerId, ':plan' => $plan));

    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
}

function handleCoachCommentsOnly($conn, $loggedMemberId) {
    $runnerId = isset($_GET['runner_id']) ? (int)$_GET['runner_id'] : $loggedMemberId;
    $days = isset($_GET['days']) ? max(7, min(3650, (int)$_GET['days'])) : 30;
    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
    $limit = isset($_GET['limit']) ? max(5, min(150, (int)$_GET['limit'])) : 40;
    $eventCols = getTableColumnsMap($conn, 'tl_events');
    $payload = fetchCoachCommentsAndInsights($conn, $runnerId, $days, $eventCols, $offset, $limit);
    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => $payload));
}

function handleLoadDashboard($conn, $loggedMemberId, $isCoach, $isAdmin) {
    $runnerId = isset($_GET['runner_id']) && (int)$_GET['runner_id'] > 0 ? (int)$_GET['runner_id'] : $loggedMemberId;
    $today = date('Y-m-d');
    $defaultStart = date('Y-m-d', strtotime('-29 days'));

    $startDate = (isset($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['start_date'])) ? $_GET['start_date'] : $defaultStart;
    $endDate = (isset($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['end_date'])) ? $_GET['end_date'] : $today;
    if ($startDate > $endDate) {
        $tmp = $startDate;
        $startDate = $endDate;
        $endDate = $tmp;
    }

    $commentDays = isset($_GET['comment_days']) ? max(7, min(3650, (int)$_GET['comment_days'])) : 30;

    $eventCols = getTableColumnsMap($conn, 'tl_events');
    $rpeExprE   = pickColumnExpr($eventCols, 'e', array('rpe_id', 'rpe', 'effort', 'effort_id'), '0');
    $rpeExprRaw = pickColumnExpr($eventCols, '',  array('rpe_id', 'rpe', 'effort', 'effort_id'), '0');
    $pulseExprE = pickColumnExpr($eventCols, 'e', array('pulse', 'avg_pulse', 'heart_rate'), '0');
    $elevExprE  = pickColumnExpr($eventCols, 'e', array('elevation', 'elev', 'climb'), '0');

    $rpeMap = getRpeMap($conn);

    // 1. Runner info
    $stmtRunner = $conn->prepare("SELECT id, member_name FROM tl_runners WHERE id = :id LIMIT 1");
    $stmtRunner->execute(array(':id' => $runnerId));
    $runnerRow = $stmtRunner->fetch(PDO::FETCH_ASSOC);
    $runnerName = $runnerRow ? $runnerRow['member_name'] : 'מתאמן';

    // 2. Saved goals + Secondary races
    $stmtGoals = $conn->prepare("SELECT * FROM tl_runner_dashboard_goals WHERE runner_id = :id LIMIT 1");
    $stmtGoals->execute(array(':id' => $runnerId));
    $goalsRow = $stmtGoals->fetch(PDO::FETCH_ASSOC);

    if (!$goalsRow) {
        $goalsRow = array(
            'weekly_km_goal' => 90.0,
            'target_pace_sec' => 255,
            'target_race_id' => null,
            'target_race_name' => '',
            'target_race_date' => null,
            'target_race_distance' => 42.195,
            'coach_race_plan' => ''
        );
    }

    $secondaryRaces = fetchSecondaryRaces($conn, $runnerId);

    // 3. Available races list (future/today races only for Dashboard goal selection)
    $racesList = array();
    try {
        $stmtRaces = $conn->query("
            SELECT tl_races.id,
                   CONCAT(tl_races.race_name, COALESCE(CONCAT(' - ', tl_race_type.type), '')) AS race_name,
                   DATE(tl_races.race_date) AS race_date
            FROM tl_races
            LEFT JOIN tl_race_type ON tl_races.type_id = tl_race_type.id
            WHERE DATE(tl_races.race_date) >= CURDATE()
            ORDER BY tl_races.race_date ASC
            LIMIT 100
        ");
        $racesList = $stmtRaces->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $ignore) {
        try {
            $stmtRaces = $conn->query("
                SELECT id, race_name, DATE(race_date) AS race_date
                FROM tl_races
                WHERE DATE(race_date) >= CURDATE()
                ORDER BY race_date ASC
                LIMIT 80
            ");
            $racesList = $stmtRaces->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $ignore2) {}
    }

    // 4. Current week running KM
    $tsNow = strtotime($today);
    $weekSunTs = (date('w', $tsNow) == 0) ? $tsNow : strtotime('last sunday', $tsNow);
    $weekSun = date('Y-m-d', $weekSunTs);
    $weekSat = date('Y-m-d', strtotime('next saturday', $weekSunTs));
    $prevWeekSun = date('Y-m-d', strtotime('-7 days', $weekSunTs));
    $prevWeekSat = date('Y-m-d', strtotime('-1 day', $weekSunTs));

    $stmtWeek = $conn->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN DATE(run_date) BETWEEN :ws AND :we THEN (COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) ELSE 0 END), 0) AS curr_week_km,
            COALESCE(SUM(CASE WHEN DATE(run_date) BETWEEN :pws AND :pwe THEN (COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) ELSE 0 END), 0) AS prev_week_km
        FROM tl_events
        WHERE runner_id = :rid
          AND run_type_id NOT IN (14)
          AND DATE(run_date) BETWEEN :pws2 AND :we2
    ");
    $stmtWeek->execute(array(
        ':rid'  => $runnerId,
        ':ws'   => $weekSun,
        ':we'   => $weekSat,
        ':pws'  => $prevWeekSun,
        ':pwe'  => $prevWeekSat,
        ':pws2' => $prevWeekSun,
        ':we2'  => $weekSat
    ));
    $weekStats = $stmtWeek->fetch(PDO::FETCH_ASSOC);
    $currWeekKm = round((float)$weekStats['curr_week_km'], 1);
    $prevWeekKm = round((float)$weekStats['prev_week_km'], 1);

    // 5. Events in selected analysis period
    $stmtEvents = $conn->prepare("
        SELECT
            e.id,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            rt.type AS type_name,
            COALESCE(e.run_distance, 0) AS run_distance,
            COALESCE(e.warmup_distance, 0) AS warmup_distance,
            COALESCE(e.cooldown_distance, 0) AS cooldown_distance,
            COALESCE(e.run_time, 0) AS run_time,
            COALESCE(" . $pulseExprE . ", 0) AS pulse,
            COALESCE(" . $elevExprE . ", 0) AS elevation,
            COALESCE(" . $rpeExprE . ", 0) AS rpe,
            COALESCE(e.notes, '') AS notes
        FROM tl_events e
        LEFT JOIN tl_run_types rt ON e.run_type_id = rt.id
        WHERE e.runner_id = :rid
          AND DATE(e.run_date) BETWEEN :sd AND :ed
        ORDER BY e.run_date ASC, e.id ASC
    ");
    $stmtEvents->execute(array(':rid' => $runnerId, ':sd' => $startDate, ':ed' => $endDate));
    $events = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);

    $periodDays = max(1, (int)round((strtotime($endDate) - strtotime($startDate)) / 86400) + 1);
    $periodWeeks = max(1.0, $periodDays / 7.0);

    $hasNonDefaultRpe = false;
    foreach ($events as $evCheck) {
        $rv = (int)$evCheck['rpe'];
        if ($rv >= 2 && $rv <= 10) {
            $hasNonDefaultRpe = true;
            break;
        }
    }

    $periodTotalKm = 0.0;
    $timedDistKm = 0.0;
    $timedSec = 0;
    $workoutCount = 0;
    $activeDaysMap = array();
    $rpeSum = 0.0;
    $rpeCount = 0;
    $rpeDefaultOnlyCount = 0;
    $pulseSum = 0;
    $pulseCount = 0;
    $longestRunKm = 0.0;
    $elevationTotal = 0;
    $elevationPoints = array();
    $typeBreakdown = array();
    $weeklyBuckets = array();

    $targetPaceSec = (int)$goalsRow['target_pace_sec'];
    $zonesKm = array('z12' => 0.0, 'z3' => 0.0, 'z4' => 0.0, 'z5' => 0.0);
    $qualitySamples = array();

    $nonWorkoutTypeIds   = array(10, 11);
    $crossTrainingTypes  = array(9, 13, 14, 15);
    $qualityTypeIds      = array(3, 4, 5, 7, 8);

    foreach ($events as $ev) {
        $runTypeId = (int)$ev['run_type_id'];
        $isSwim = ($runTypeId === 14);
        $isCrossfit = ($runTypeId === 15);

        $mainDist = $isSwim ? 0.0 : (float)$ev['run_distance'];
        $totalDist = $isSwim ? 0.0 : ($mainDist + (float)$ev['warmup_distance'] + (float)$ev['cooldown_distance']);
        $rawSavedDist = (float)$ev['run_distance'];
        $runSec = (int)$ev['run_time'];
        $day = $ev['run_day'];
        $typeName = $ev['type_name'] ? $ev['type_name'] : 'אימון';

        if (!in_array($runTypeId, $nonWorkoutTypeIds) && ($totalDist > 0.05 || $rawSavedDist > 0 || $runSec > 0 || in_array($runTypeId, $crossTrainingTypes))) {
            $workoutCount++;
            $prevDayVal = isset($activeDaysMap[$day]) ? $activeDaysMap[$day] : 0;
            $dayAdd = ($totalDist > 0) ? $totalDist : (($prevDayVal == 0) ? 0.1 : 0);
            $activeDaysMap[$day] = round($prevDayVal + $dayAdd, 1);
        }

        if ($isSwim) {
            continue;
        }

        $periodTotalKm += $totalDist;
        if (!$isCrossfit && $totalDist > $longestRunKm) {
            $longestRunKm = $totalDist;
        }

        $elev = (int)$ev['elevation'];
        if ($elev > 0) {
            $elevationTotal += $elev;
        }
        if (!$isCrossfit || $totalDist > 0) {
            $elevationPoints[] = array('date' => $day, 'elev' => $elev, 'km' => round($totalDist, 1));
        }

        if (!$isCrossfit) {
            $rpeVal = (int)$ev['rpe'];
            if (!in_array($runTypeId, $nonWorkoutTypeIds) && $rpeVal >= 1 && $rpeVal <= 10) {
                if ($rpeVal >= 2) {
                    $rpeSum += $rpeVal;
                    $rpeCount++;
                } elseif ($rpeVal === 1) {
                    $rpeDefaultOnlyCount++;
                    if ($hasNonDefaultRpe && $runTypeId === 1) {
                        $rpeSum += 1;
                        $rpeCount++;
                    }
                }
            }
        }

        if ((int)$ev['pulse'] > 0) {
            $pulseSum += (int)$ev['pulse'];
            $pulseCount++;
        }

        if ($totalDist > 0) {
            if (!isset($typeBreakdown[$typeName])) {
                $typeBreakdown[$typeName] = array('type' => $typeName, 'km' => 0.0, 'count' => 0);
            }
            $typeBreakdown[$typeName]['km'] += $totalDist;
            $typeBreakdown[$typeName]['count']++;
        }

        $evTs = strtotime($day);
        $bSunTs = (date('w', $evTs) == 0) ? $evTs : strtotime('last sunday', $evTs);
        $bKey = date('Y-m-d', $bSunTs);
        if (!isset($weeklyBuckets[$bKey])) {
            $weeklyBuckets[$bKey] = array(
                'week_start' => $bKey,
                'label' => date('d/m', $bSunTs),
                'easy_km' => 0.0,
                'quality_km' => 0.0,
                'total_km' => 0.0
            );
        }

        $isQualityType = in_array($runTypeId, $qualityTypeIds);
        if ($isQualityType) {
            $weeklyBuckets[$bKey]['quality_km'] += $totalDist;
        } else {
            $weeklyBuckets[$bKey]['easy_km'] += $totalDist;
        }
        $weeklyBuckets[$bKey]['total_km'] += $totalDist;

        if (!$isCrossfit && $mainDist >= 1.0 && $runSec > 0) {
            $paceSec = $runSec / $mainDist;
            if ($paceSec >= 150 && $paceSec <= 650) {
                $timedDistKm += $mainDist;
                $timedSec += $runSec;

                if ($paceSec > $targetPaceSec + 22) {
                    $zonesKm['z12'] += $mainDist;
                } elseif ($paceSec >= $targetPaceSec - 6) {
                    $zonesKm['z3'] += $mainDist;
                } elseif ($paceSec >= $targetPaceSec - 22) {
                    $zonesKm['z4'] += $mainDist;
                } else {
                    $zonesKm['z5'] += $mainDist;
                }

                if ($mainDist >= 5.0) {
                    $targetDist = max(5.0, (float)$goalsRow['target_race_distance']);
                    $projectedTime = $runSec * pow($targetDist / $mainDist, 1.06);
                    $qualitySamples[] = $projectedTime / $targetDist;
                }
            }
        }
    }

    $avgPaceSec = ($timedDistKm > 0) ? ($timedSec / $timedDistKm) : 0;
    $avgRpe = ($rpeCount > 0) ? round($rpeSum / $rpeCount, 1) : 0;
    $avgRpeLabel = describeRpeScore($avgRpe, $rpeMap);
    $avgPulse = ($pulseCount > 0) ? (int)round($pulseSum / $pulseCount) : 0;

    $targetDist = max(5.0, (float)$goalsRow['target_race_distance']);
    $predictedPaceSec = 0;
    if (!empty($qualitySamples)) {
        sort($qualitySamples);
        $topN = max(1, (int)ceil(count($qualitySamples) * 0.3));
        $slice = array_slice($qualitySamples, 0, $topN);
        $predictedPaceSec = (int)round(array_sum($slice) / count($slice));
    } elseif ($avgPaceSec > 0) {
        $predictedPaceSec = (int)round($avgPaceSec * 0.94);
    }

    $weeklyGoal = max(10.0, (float)$goalsRow['weekly_km_goal']);
    $avgWeeklyInPeriod = $periodTotalKm / $periodWeeks;
    $volScore = min(100, round(($avgWeeklyInPeriod / $weeklyGoal) * 100));
    $paceScore = 75;
    if ($predictedPaceSec > 0 && $targetPaceSec > 0) {
        $diffRatio = ($predictedPaceSec - $targetPaceSec) / $targetPaceSec;
        $paceScore = max(40, min(100, (int)round(92 - ($diffRatio * 220))));
    }
    $readinessPct = (int)round(($volScore * 0.55) + ($paceScore * 0.45));

    // 6. Team active running averages
    $teamRpeAvgSql = ($rpeExprRaw !== '0')
        ? "AVG(CASE WHEN run_type_id != 15 AND " . $rpeExprRaw . " BETWEEN 2 AND 10 THEN " . $rpeExprRaw . " ELSE NULL END)"
        : "0";

    $stmtTeamPeriod = $conn->prepare("
        SELECT
            COUNT(DISTINCT runner_id) AS active_runners,
            COALESCE(SUM(COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)), 0) AS team_km,
            COALESCE(SUM(CASE WHEN run_type_id != 15 AND run_distance >= 1 AND run_time > 0 THEN run_distance ELSE 0 END), 0) AS timed_km,
            COALESCE(SUM(CASE WHEN run_type_id != 15 AND run_distance >= 1 AND run_time > 0 THEN run_time ELSE 0 END), 0) AS timed_sec,
            " . $teamRpeAvgSql . " AS team_rpe
        FROM tl_events
        WHERE DATE(run_date) BETWEEN :sd AND :ed
          AND run_type_id NOT IN (14)
          AND (COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) > 0
    ");
    $stmtTeamPeriod->execute(array(':sd' => $startDate, ':ed' => $endDate));
    $tp = $stmtTeamPeriod->fetch(PDO::FETCH_ASSOC);
    $teamActivePeriod = max(1, (int)$tp['active_runners']);
    $teamAvgPeriodKm = round(((float)$tp['team_km']) / $teamActivePeriod, 1);
    $teamAvgPaceSec = ((float)$tp['timed_km'] > 0) ? ((float)$tp['timed_sec'] / (float)$tp['timed_km']) : 0;
    $teamAvgRpe = $tp['team_rpe'] ? round((float)$tp['team_rpe'], 1) : 0;

    $stmtTeamWeek = $conn->prepare("
        SELECT
            COUNT(DISTINCT runner_id) AS active_runners,
            COALESCE(SUM(COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)), 0) AS team_week_km
        FROM tl_events
        WHERE DATE(run_date) BETWEEN :ws AND :we
          AND run_type_id NOT IN (14)
          AND (COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) > 0
    ");
    $stmtTeamWeek->execute(array(':ws' => $weekSun, ':we' => $weekSat));
    $tw = $stmtTeamWeek->fetch(PDO::FETCH_ASSOC);
    $teamActiveWeek = max(1, (int)$tw['active_runners']);
    $teamAvgWeekKm = round(((float)$tw['team_week_km']) / $teamActiveWeek, 1);

    // 7. Runner active shoes
    $shoesOut = array();
    try {
        $shoeCols = getTableColumnsMap($conn, 'tl_shoes');
        if (!empty($shoeCols)) {
            $shoeOwnerCol = isset($shoeCols['runner_id']) ? $shoeCols['runner_id'] : (isset($shoeCols['member_id']) ? $shoeCols['member_id'] : 'runner_id');
            $shoeNameCol  = isset($shoeCols['shoe_name']) ? $shoeCols['shoe_name'] : (isset($shoeCols['name']) ? $shoeCols['name'] : 'shoe_name');
            $extraShoeSub = isset($eventCols['extra_shoe_id'])
                ? "COALESCE((SELECT SUM(COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) FROM tl_events WHERE extra_shoe_id = s.id AND run_type_id NOT IN (14)), 0)"
                : "0";
            $mainShoeSub = isset($eventCols['shoe_id'])
                ? "COALESCE((SELECT SUM(COALESCE(run_distance,0)) FROM tl_events WHERE shoe_id = s.id AND run_type_id NOT IN (14)), 0)"
                : "0";

            $stmtShoes = $conn->prepare("
                SELECT s.id,
                       s.`" . $shoeNameCol . "` AS name,
                       COALESCE(s.active, 1) AS active,
                       ROUND(" . $mainShoeSub . " + " . $extraShoeSub . ", 1) AS distance
                FROM tl_shoes s
                WHERE s.`" . $shoeOwnerCol . "` = :rid AND COALESCE(s.active, 1) = 1
                ORDER BY distance DESC
                LIMIT 4
            ");
            $stmtShoes->execute(array(':rid' => $runnerId));
            $shoesOut = $stmtShoes->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $eShoe) {
        $shoesOut = array();
    }

    // 8. Coach comments & automated insights
    $coachCommentsData = fetchCoachCommentsAndInsights($conn, $runnerId, $commentDays, $eventCols);

    // 9. Upcoming club events (Top 3 + 7-day alerts)
    $upcomingClubEvents = fetchUpcomingClubEventsForDashboard($conn);

    usort($typeBreakdown, function($a, $b) {
        return ($b['km'] > $a['km']) ? 1 : -1;
    });
    foreach ($typeBreakdown as &$tb) {
        $tb['km'] = round($tb['km'], 1);
        $tb['pct'] = ($periodTotalKm > 0) ? (int)round(($tb['km'] / $periodTotalKm) * 100) : 0;
    }

    $weeklySeries = array_values($weeklyBuckets);
    foreach ($weeklySeries as &$wb) {
        $wb['easy_km'] = round($wb['easy_km'], 1);
        $wb['quality_km'] = round($wb['quality_km'], 1);
        $wb['total_km'] = round($wb['total_km'], 1);
    }

    $zonesTotal = max(0.001, $zonesKm['z12'] + $zonesKm['z3'] + $zonesKm['z4'] + $zonesKm['z5']);
    $zonesPct = array(
        'z12' => (int)round(($zonesKm['z12'] / $zonesTotal) * 100),
        'z3'  => (int)round(($zonesKm['z3']  / $zonesTotal) * 100),
        'z4'  => (int)round(($zonesKm['z4']  / $zonesTotal) * 100),
        'z5'  => (int)round(($zonesKm['z5']  / $zonesTotal) * 100),
        'has_data' => ($timedDistKm > 0)
    );

    $baseSplitPace = $predictedPaceSec > 0 ? $predictedPaceSec : $targetPaceSec;
    $splits = buildRaceSplits($targetDist, $baseSplitPace);

    $response = array(
        'permissions' => array(
            'logged_member_id' => $loggedMemberId,
            'is_coach' => $isCoach,
            'is_admin' => $isAdmin,
            'can_edit_goals' => ($runnerId === $loggedMemberId || $isCoach || $isAdmin),
            'can_edit_coach_plan' => ($isCoach || $isAdmin)
        ),
        'runner' => array(
            'id' => $runnerId,
            'name' => $runnerName
        ),
        'period' => array(
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => $periodDays,
            'week_sunday' => $weekSun,
            'week_saturday' => $weekSat
        ),
        'goals' => array(
            'weekly_km_goal' => round((float)$goalsRow['weekly_km_goal'], 1),
            'target_pace_sec' => $targetPaceSec,
            'target_pace_str' => formatSecondsToPace($targetPaceSec),
            'target_time_str' => formatSecondsToHMS($targetPaceSec * $targetDist),
            'target_race_id' => $goalsRow['target_race_id'],
            'target_race_name' => $goalsRow['target_race_name'],
            'target_race_date' => $goalsRow['target_race_date'],
            'target_race_distance' => (float)$goalsRow['target_race_distance'],
            'coach_race_plan' => (string)$goalsRow['coach_race_plan']
        ),
        'secondary_races' => $secondaryRaces,
        'races_list' => $racesList,
        'kpis' => array(
            'curr_week_km' => $currWeekKm,
            'prev_week_km' => $prevWeekKm,
            'period_total_km' => round($periodTotalKm, 1),
            'workout_count' => $workoutCount,
            'active_days_count' => count($activeDaysMap),
            'workouts_per_week' => round($workoutCount / $periodWeeks, 1),
            'active_days_map' => $activeDaysMap,
            'avg_pace_sec' => (int)round($avgPaceSec),
            'avg_pace_str' => formatSecondsToPace($avgPaceSec),
            'avg_rpe' => $avgRpe,
            'avg_rpe_label' => $avgRpeLabel,
            'rpe_rated_count' => $rpeCount,
            'rpe_default_only' => (!$hasNonDefaultRpe && $rpeDefaultOnlyCount > 0),
            'avg_pulse' => $avgPulse,
            'longest_run_km' => round($longestRunKm, 1),
            'elevation_total' => $elevationTotal,
            'elevation_points' => array_slice($elevationPoints, -16)
        ),
        'charts' => array(
            'weekly_series' => $weeklySeries,
            'type_breakdown' => $typeBreakdown,
            'zones_pct' => $zonesPct,
            'readiness_pct' => $readinessPct
        ),
        'profile_comparison' => array(
            'runner_period_km' => round($periodTotalKm, 1),
            'team_period_km' => $teamAvgPeriodKm,
            'runner_week_km' => $currWeekKm,
            'team_week_km' => $teamAvgWeekKm,
            'runner_pace_sec' => (int)round($avgPaceSec),
            'runner_pace_str' => formatSecondsToPace($avgPaceSec),
            'team_pace_sec' => (int)round($teamAvgPaceSec),
            'team_pace_str' => formatSecondsToPace($teamAvgPaceSec),
            'runner_rpe' => $avgRpe,
            'runner_rpe_label' => $avgRpeLabel,
            'team_rpe' => $teamAvgRpe,
            'team_rpe_label' => describeRpeScore($teamAvgRpe, $rpeMap),
            'shoes' => $shoesOut
        ),
        'race_prediction' => array(
            'predicted_pace_sec' => $predictedPaceSec,
            'predicted_pace_str' => formatSecondsToPace($predictedPaceSec),
            'predicted_time_str' => $predictedPaceSec > 0 ? formatSecondsToHMS($predictedPaceSec * $targetDist) : '--:--:--',
            'splits' => $splits
        ),
        'coach_feedback' => $coachCommentsData,
        'upcoming_club_events' => $upcomingClubEvents
    );

    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => $response));
}

function buildRaceSplits($dist, $paceSec) {
    if ($paceSec <= 0) return array();
    if ($dist >= 40) {
        return array(
            array('segment' => 'ק״מ 1–10',    'pace' => formatSecondsToPace($paceSec + 3)),
            array('segment' => 'ק״מ 11–21.1', 'pace' => formatSecondsToPace($paceSec + 1)),
            array('segment' => 'ק״מ 21–35',   'pace' => formatSecondsToPace($paceSec - 1)),
            array('segment' => 'ק״מ 35–42.2', 'pace' => formatSecondsToPace($paceSec - 2))
        );
    } elseif ($dist >= 20) {
        return array(
            array('segment' => 'ק״מ 1–5',     'pace' => formatSecondsToPace($paceSec + 3)),
            array('segment' => 'ק״מ 6–15',    'pace' => formatSecondsToPace($paceSec)),
            array('segment' => 'ק״מ 16–21.1', 'pace' => formatSecondsToPace($paceSec - 3))
        );
    }
    return array(
        array('segment' => 'פתיחה מבוקרת (שליש 1)', 'pace' => formatSecondsToPace($paceSec + 2)),
        array('segment' => 'קצב שיוט (שליש 2)',     'pace' => formatSecondsToPace($paceSec)),
        array('segment' => 'סיום חזק (שליש אחרון)', 'pace' => formatSecondsToPace($paceSec - 3))
    );
}

function fetchCoachCommentsAndInsights($conn, $runnerId, $days, $eventCols = null, $offset = 0, $limit = 40) {
    if ($eventCols === null) {
        $eventCols = getTableColumnsMap($conn, 'tl_events');
    }
    $offset = max(0, (int)$offset);
    $limit  = max(5, min(150, (int)$limit));
    $rpeExprE = pickColumnExpr($eventCols, 'e', array('rpe_id', 'rpe', 'effort', 'effort_id'), '0');
    $sinceDate = date('Y-m-d', strtotime('-' . max(1, ($days - 1)) . ' days'));

    $stCount = $conn->prepare("
        SELECT COUNT(*)
        FROM tl_comments c
        JOIN tl_events e ON c.event_id = e.id
        JOIN tl_runners r ON c.runner_id = r.id
        WHERE e.runner_id = :rid
          AND r.m_is_coach = 1
          AND DATE(e.run_date) >= :since
    ");
    $stCount->execute(array(':rid' => $runnerId, ':since' => $sinceDate));
    $totalInRange = (int)$stCount->fetchColumn();

    $sql = "
        SELECT
            c.id AS comment_id,
            e.id AS event_id,
            c.comment,
            r.member_name AS coach_name,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            rt.type AS workout_type,
            (COALESCE(e.run_distance,0) + COALESCE(e.warmup_distance,0) + COALESCE(e.cooldown_distance,0)) AS total_km,
            COALESCE(e.run_distance,0) AS main_km,
            COALESCE(e.run_time,0) AS run_time,
            COALESCE(" . $rpeExprE . ", 0) AS rpe
        FROM tl_comments c
        JOIN tl_events e ON c.event_id = e.id
        JOIN tl_runners r ON c.runner_id = r.id
        LEFT JOIN tl_run_types rt ON e.run_type_id = rt.id
        WHERE e.runner_id = :rid
          AND r.m_is_coach = 1
          AND DATE(e.run_date) >= :since
        ORDER BY e.run_date DESC, c.id DESC
        LIMIT " . (int)$limit . " OFFSET " . (int)$offset . "
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(':rid' => $runnerId, ':since' => $sinceDate));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = array();
    $allText = '';
    $highRpeCount = 0;
    $curYear = date('Y');

    foreach ($rows as $row) {
        $rType = (int)$row['run_type_id'];
        $isSwim = ($rType === 14);
        $isCrossfit = ($rType === 15);
        $mainKmVal = $isSwim ? 0.0 : round((float)$row['main_km'], 2);
        $totalKmVal = $isSwim ? 0.0 : round((float)$row['total_km'], 2);
        // הצגת ק"מ האימון עצמו בלבד (ללא חימום ושחרור); אם משום מה run_distance הוא 0 ויש מרחק, נשתמש במרחק שקיים
        $workoutOnlyKm = ($mainKmVal > 0) ? $mainKmVal : $totalKmVal;
        // פורמט נקי (למשל 35 במקום 35.00, או 21.1 / 10.25 לפי הצורך)
        $workoutKmClean = (round($workoutOnlyKm, 1) == round($workoutOnlyKm, 2))
            ? round($workoutOnlyKm, 1)
            : round($workoutOnlyKm, 2);

        $paceStr = '';
        if (!$isSwim && !$isCrossfit && (float)$row['main_km'] >= 0.5 && (int)$row['run_time'] > 0) {
            $paceStr = formatSecondsToPace((int)$row['run_time'] / (float)$row['main_km']);
        }
        if ((int)$row['rpe'] >= 7 && (int)$row['rpe'] <= 10) {
            $highRpeCount++;
        }
        $allText .= ' ' . $row['comment'];
        $runTs = strtotime($row['run_day']);
        $dateFmt = (date('Y', $runTs) === $curYear && $days <= 180)
            ? date('d/m', $runTs)
            : date('d/m/y', $runTs);

        $items[] = array(
            'comment_id'   => (int)$row['comment_id'],
            'event_id'     => (int)$row['event_id'],
            'run_day'      => (string)$row['run_day'],
            'coach_name'   => $row['coach_name'],
            'comment'      => $row['comment'],
            'date_heb'     => $dateFmt,
            'workout_type' => $row['workout_type'] ? $row['workout_type'] : 'אימון',
            'main_km'      => $workoutKmClean,
            'total_km'     => $workoutKmClean,
            'pace_str'     => $paceStr
        );
    }

    $summary = buildCoachInsightSummary($items, $allText, $highRpeCount, $days);
    $nextOffset = $offset + count($items);

    return array(
        'days'        => $days,
        'count'       => count($items),
        'total_count' => $totalInRange,
        'offset'      => $offset,
        'next_offset' => $nextOffset,
        'has_more'    => ($nextOffset < $totalInRange),
        'summary'     => $summary,
        'items'       => $items
    );
}

function buildCoachInsightSummary($items, $allText, $highRpeCount, $days) {
    if (empty($items)) {
        $label = ($days <= 7) ? 'בשבוע האחרון' : (($days <= 31) ? 'בחודש האחרון' : (($days <= 95) ? 'ב-90 הימים האחרונים' : 'בטווח שנבחר'));
        return 'לא נמצאו הערות מאמן ' . $label . '. אפשר להרחיב את הטווח לחודש או 90 יום כדי לנתח משובים קודמים.';
    }

    $positives = array();
    $focusNext = array();

    if (preg_match('/(יפה|מעולה|מצוין|אלוף|מדויק|חזק|טוב מאוד|כל הכבוד|שליטה)/u', $allText)) {
        $positives[] = 'חיזוק חיובי מהמאמן על ביצוע ושליטה באימונים';
    }
    if (preg_match('/(קצב|קצבים|ספליט|נגטיב|מבוקר)/u', $allText)) {
        $positives[] = 'דגש על דיוק ושמירה על קצבי העבודה';
    }
    if (preg_match('/(מנוחה|התאוששות|קל|לשחרר|שינה|עומס|כאב|רגל|המסטרינג|תאומים)/u', $allText) || $highRpeCount >= 2) {
        $focusNext[] = 'להקפיד על התאוששות, ריצות קלות רגועות ושחרור בין ימי האיכות';
    }
    if (preg_match('/(ג\'ל|גל|תזונה|מים|שתייה|מלח|פחמימ)/u', $allText)) {
        $focusNext[] = 'להמשיך לתרגל תזונה, שתייה וג׳לים תוך כדי הריצות הארוכות';
    }
    if (preg_match('/(דופק|נשימה)/u', $allText)) {
        $focusNext[] = 'לשמור על בקרת דופק בתחילת האימון ולא להיגרר לפתיחה מהירה מדי';
    }

    if (empty($positives)) {
        $positives[] = 'נרשמו ' . count($items) . ' משובי מאמן ממוקדים על אימוני התקופה';
    }
    if (empty($focusNext)) {
        $focusNext[] = 'לשמור על רציפות שבועית ועל הפרדה ברורה בין קצב ריצה קלה לאימוני המטרה';
    }

    return implode(' ו', $positives) . ' • להמשך: ' . implode(', ו', $focusNext) . '.';
}
