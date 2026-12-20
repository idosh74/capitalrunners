<?php
require_once 'ajax_page_init.php';

if (!isset($_GET['runner_id'])) {
    die(getErrorStatusWithDummyData("runner id is not set"));
}

$runner_id =$_GET['runner_id'];
$validationResult = validatePositiveInt($runner_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid runner id: " . $validationResult->getMessage()));
}

function normalizeReportDate($raw,$fallback) {
    $raw = trim((string)$raw);
    if ($raw === '') {
        return $fallback;
    }
    // פורמט מ-Time.hebDateToSqlDate כמו "2026-9-20 00:00:00" או "2026-09-20"
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $raw,$m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
    }
    // פורמט עברי "20/9/2026"
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $raw,$m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    $ts = strtotime($raw);
    return ($ts !== false) ? date('Y-m-d', $ts) :$fallback;
}

function fmtReportDurationHMS($sec) {
    $sec = max(0, (int)$sec);
    $h = floor($sec / 3600);
    $m = floor(($sec % 3600) / 60);
    $s =$sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m,$s);
}

function fmtReportPace($runTypeId, $runDistanceKm,$runTimeSec) {
    $runTypeId = (int)$runTypeId;
    $dist = (float)$runDistanceKm;
    $sec = (int)$runTimeSec;

    // קרוספיט, כח, ספורט אחר, מנוחה, מבוטל - ללא חישוב קצב ריצה
    if (in_array($runTypeId, array(9, 10, 11, 13, 15)) || $dist <= 0 \vert{}\vert{}$sec <= 0) {
        return '--';
    }

    // שחייה (14): קצב ל-100 מטר
    if ($runTypeId === 14) {
        $meters =$dist * 1000.0;
        if ($meters <= 0) return '--';$sec100 = (int)round($sec / ($meters / 100.0));
        return sprintf('%d:%02d/100מ׳', floor($sec100 / 60),$sec100 % 60);
    }

    // ריצה רגילה: דקות:שניות לק״מ לפי מרחק האימון המרכזי בלבד
    $paceSec = (int)round($sec / $dist);
    return sprintf('%02d:%02d', floor($paceSec / 60),$paceSec % 60);
}

$startDate = normalizeReportDate(isset($_GET['start_date']) ? $_GET['start_date'] : '', date('Y-m-d', strtotime('-3 months')));$endDate   = normalizeReportDate(isset($_GET['end_date']) ?$_GET['end_date'] : '', date('Y-m-d'));

if ($startDate >$endDate) {
    $tmp =$startDate;
    $startDate =$endDate;
    $endDate =$tmp;
}

try {
    $conn = getConnection();

    // שליפת מרחק האימון בלבד (run_distance) וזמן האימון בלבד (run_time) ללא חימום/שחרור
    $sql = "SELECT
                COALESCE(e.notes, '') AS notes,
                e.run_date,
                e.run_type_id,
                COALESCE(rt.type, 'אימון') AS type,
                COALESCE(e.run_distance, 0) AS workout_dist,
                COALESCE(e.run_time, 0) AS workout_time,
                COALESCE(e.pulse, 0) AS pulse,
                COALESCE(e.max_pulse, 0) AS max_pulse,
                COALESCE(e.elevation, 0) AS elevation,
                COALESCE(e.weight, 0) AS weight,
                CASE
                    WHEN e.rpe_id IS NULL THEN 0
                    WHEN e.rpe_id = 11 THEN 0
                    ELSE e.rpe_id
                END AS rpe
            FROM tl_events e
            LEFT JOIN tl_run_types rt ON rt.id = e.run_type_id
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

    $data = array();
    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to execute prepared statement"));
    }

    foreach ($sth->fetchAll(PDO::FETCH_ASSOC) as$row) {
        $rTypeId = (int)$row['run_type_id'];
        $workoutDist = (float)$row['workout_dist'];
        $workoutTime = (int)$row['workout_time'];

        $timeFormatted = fmtReportDurationHMS($workoutTime);
        $paceFormatted = fmtReportPace($rTypeId, $workoutDist,$workoutTime);

        // לשחייה נשמור עד 3 ספרות אחרי הנקודה (כדי ש-2200 מ' = 2.200 יומרו במדויק למטרים), ולריצה ספרה אחת
        $distOut = ($rTypeId === 14) ? round($workoutDist, 3) : round($workoutDist, 1);

        $data[] = array(
            date('d.m.y', strtotime($row['run_date'])),
            (string)$row['notes'],
            (string)$row['type'],
            floatval($distOut),
            $timeFormatted,$paceFormatted,
            strval((int)$row['pulse']),
            strval((int)$row['max_pulse']),
            strval((int)$row['elevation']),
            round(floatval($row['weight']), 1),
            intval($row['rpe'])
        );
    }

    $conn = null;
    if (empty($data)) {$data = '';
    }
    echo returnJSONsuccess($data);
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}
