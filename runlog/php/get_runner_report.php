<?php
require_once 'ajax_page_init.php';

if (!isset($_GET['runner_id'])) {
    die(getErrorStatusWithDummyData("runner id is not set"));
}

$runner_id = $_GET['runner_id'];
$validationResult = validatePositiveInt($runner_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid runner id: " . $validationResult->getMessage()));
}

function normalizeReportDate($raw, $fallback) {
    $raw = trim((string)$raw);
    if ($raw === '') {
        return $fallback;
    }
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $raw, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $raw, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    $ts = strtotime($raw);
    return ($ts !== false) ? date('Y-m-d', $ts) : $fallback;
}

function fmtReportDurationHMS($sec) {
    $sec = max(0, (int)$sec);
    $h = floor($sec / 3600);
    $m = floor(($sec % 3600) / 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function calcReportPaceSec($runTypeId, $runDistanceKm, $runTimeSec) {
    $runTypeId = (int)$runTypeId;
    $dist = (float)$runDistanceKm;
    $sec = (int)$runTimeSec;
    if (in_array($runTypeId, array(9, 10, 11, 13, 14, 15)) || $dist <= 0 || $sec <= 0) {
        return 0;
    }
    return (int)round($sec / $dist);
}

function fmtReportPace($runTypeId, $runDistanceKm, $runTimeSec) {
    $runTypeId = (int)$runTypeId;
    $dist = (float)$runDistanceKm;
    $sec = (int)$runTimeSec;

    if (in_array($runTypeId, array(9, 10, 11, 13, 15)) || $dist <= 0 || $sec <= 0) {
        return '--';
    }

    if ($runTypeId === 14) {
        $meters = $dist * 1000.0;
        if ($meters <= 0) return '--';
        $sec100 = (int)round($sec / ($meters / 100.0));
        return sprintf('%d:%02d/100מ׳', floor($sec100 / 60), $sec100 % 60);
    }

    $paceSec = (int)round($sec / $dist);
    return sprintf('%02d:%02d', floor($paceSec / 60), $paceSec % 60);
}

function getExistingColsMap($conn, $table) {
    $map = array();
    try {
        $st = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $table) . "`");
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {$map[strtolower($r['Field'])] =$r['Field'];
        }
    } catch (Exception $ignore) {}
    return $map;
}

// ברירת מחדל: שנה אחרונה
$startDate = normalizeReportDate(isset($_GET['start_date']) ? $_GET['start_date'] : '', date('Y-m-d', strtotime('-1 year')));$endDate   = normalizeReportDate(isset($_GET['end_date']) ?$_GET['end_date'] : '', date('Y-m-d'));

if ($startDate >$endDate) {
    $tmp =$startDate;
    $startDate =$endDate;
    $endDate =$tmp;
}

try {
    $conn = getConnection();

    $evCols    = getExistingColsMap($conn, 'tl_events');
    $shoeCols  = getExistingColsMap($conn, 'tl_shoes');
    $raceCols  = getExistingColsMap($conn, 'tl_races');
    $courseCols = getExistingColsMap($conn, 'tl_courses');

    $pulseExpr    = isset($evCols['pulse']) ? 'COALESCE(e.`' . $evCols['pulse'] . '`, 0)' : '0';
    $maxPulseExpr = isset($evCols['max_pulse']) ? 'COALESCE(e.`' . $evCols['max_pulse'] . '`, 0)' : '0';
    $elevExpr     = isset($evCols['elevation']) ? 'COALESCE(e.`' . $evCols['elevation'] . '`, 0)' : '0';
    $weightExpr   = isset($evCols['weight']) ? 'COALESCE(e.`' . $evCols['weight'] . '`, 0)' : '0';
    $rpeCol       = isset($evCols['rpe_id']) ? 'e.`' . $evCols['rpe_id'] . '`' : (isset($evCols['rpe']) ? 'e.`' . $evCols['rpe'] . '`' : null);
    $rpeExpr      =$rpeCol ? "CASE WHEN $rpeCol IS NULL OR $rpeCol = 11 THEN 0 ELSE$rpeCol END" : '0';

    $shoeJoin = '';$shoeSelect = "'' AS shoe_name";
    if (isset($evCols['shoe_id']) && !empty($shoeCols)) {$sNameCol = isset($shoeCols['shoe_name']) ?$shoeCols['shoe_name'] : (isset($shoeCols['name']) ?$shoeCols['name'] : null);
        if ($sNameCol) {$shoeJoin = " LEFT JOIN tl_shoes sh ON sh.id = e.`" . $evCols['shoe_id'] . "` ";
            $shoeSelect = "COALESCE(sh.`" . $sNameCol . "`, '') AS shoe_name";
        }
    }

    $raceJoin = '';$raceSelect = "'' AS race_name";
    if (isset($evCols['race_id']) && !empty($raceCols) && isset($raceCols['race_name'])) {$raceJoin = " LEFT JOIN tl_races rc ON rc.id = e.`" . $evCols['race_id'] . "` ";
        $raceSelect = "COALESCE(rc.`" . $raceCols['race_name'] . "`, '') AS race_name";
    }

    $courseJoin = '';$courseSelect = "'' AS course_name";
    if (isset($evCols['course_id']) && !empty($courseCols) && isset($courseCols['course_name'])) {$courseJoin = " LEFT JOIN tl_courses cr ON cr.id = e.`" . $evCols['course_id'] . "` ";
        $courseSelect = "COALESCE(cr.`" . $courseCols['course_name'] . "`, '') AS course_name";
    }

    // שליפת מרחק האימון המרכזי בלבד (run_distance) וזמן האימון המרכזי (run_time) ללא חימום/שחרור
    $sql = "SELECT
                e.id,
                COALESCE(e.notes, '') AS notes,
                DATE(e.run_date) AS iso_date,
                e.run_type_id,
                COALESCE(rt.type, 'אימון') AS type,
                COALESCE(e.run_distance, 0) AS workout_dist,
                COALESCE(e.run_time, 0) AS workout_time,
                $pulseExpr AS pulse,$maxPulseExpr AS max_pulse,
                $elevExpr AS elevation,$weightExpr AS weight,
                $rpeExpr AS rpe,$shoeSelect,
                $raceSelect,$courseSelect
            FROM tl_events e
            LEFT JOIN tl_run_types rt ON rt.id = e.run_type_id
            $shoeJoin
            $raceJoin$courseJoin
            WHERE e.runner_id = :rid
              AND DATE(e.run_date) >= :sd
              AND DATE(e.run_date) <= :ed
            ORDER BY e.run_date DESC, e.id DESC";

    $sth = $conn->prepare($sql);
    $ok =$sth->execute(array(
        ':rid' => $runner_id,
        ':sd'  => $startDate,
        ':ed'  => $endDate
    ));

    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to execute prepared statement"));
    }

    $data = array();
    foreach ($sth->fetchAll(PDO::FETCH_ASSOC) as$row) {
        $rTypeId = (int)$row['run_type_id'];
        $workoutDist = (float)$row['workout_dist'];
        $workoutTime = (int)$row['workout_time'];

        $timeFormatted = fmtReportDurationHMS($workoutTime);
        $paceFormatted = fmtReportPace($rTypeId, $workoutDist,$workoutTime);
        $paceSec = calcReportPaceSec($rTypeId, $workoutDist,$workoutTime);
        $distOut = ($rTypeId === 14) ? round($workoutDist, 3) : round($workoutDist, 1);

        // אינדקסים 0..10 שומרים תאימות לאחור, אינדקסים 11..16 מוסיפים שדות סינון מתקדמים
        $data[] = array(
            date('d.m.y', strtotime($row['iso_date'])), // 0: תאריך תצוגה
            (string)$row['notes'],                      // 1: הערות
            (string)$row['type'],                       // 2: שם סוג אימון
            floatval($distOut),                         // 3: מרחק אימון בלבד (ללא חימום/שחרור)
            $timeFormatted,                             // 4: זמן אימון (HH:MM:SS)
            $paceFormatted,                             // 5: קצב תצוגה
            strval((int)$row['pulse']),                 // 6: דופק ממוצע
            strval((int)$row['max_pulse']),             // 7: דופק מקסימלי
            strval((int)$row['elevation']),             // 8: טיפוס
            round(floatval($row['weight']), 1),         // 9: משקל
            intval($row['rpe']),                        // 10: RPE
            (string)$row['iso_date'],                   // 11: תאריך ISO לסינון ומיון מדויק (YYYY-MM-DD)
            $rTypeId,                                   // 12: מזהה סוג אימון (run_type_id)
            $paceSec,                                   // 13: קצב בשניות לק"מ לסינון ומיון
            (string)$row['race_name'],                  // 14: שם תחרות (אם שויכה)
            (string)$row['shoe_name'],                  // 15: שם נעל האימון
            (string)$row['course_name'],                // 16: שם מסלול
            $workoutTime                                // 17: זמן בשניות לחישוב קצב ממוצע מסונן
        );
    }

    $conn = null;
    echo returnJSONsuccess($data);
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}
