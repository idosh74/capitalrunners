<?php
require_once 'ajax_page_init.php';

if (!isset($_GET['runner_id'])) {
    die(getErrorStatusWithDummyData("runner id is not set"));
}

$conn = getConnection();

$runner_id =$_GET['runner_id'];
$validationResult = validatePositiveInt($runner_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid runner id: " . $validationResult->getMessage()));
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

    // קרוספיט, כח, ספורט אחר, מנוחה, מבוטל - אין קצב ריצה
    if (in_array($runTypeId, array(9, 10, 11, 13, 15)) || $dist <= 0 \vert{}\vert{}$sec <= 0) {
        return '--';
    }

    // שחייה (14): קצב ל-100 מטר
    if ($runTypeId === 14) {
        $meters =$dist * 1000.0;
        if ($meters <= 0) return '--';$sec100 = (int)round($sec / ($meters / 100.0));
        return sprintf('%d:%02d/100מ׳', floor($sec100 / 60),$sec100 % 60);
    }

    // ריצה רגילה: דקות:שניות לק״מ
    $paceSec = (int)round($sec / $dist);
    return sprintf('%02d:%02d', floor($paceSec / 60),$paceSec % 60);
}

$sql = "SELECT
            COALESCE(notes, '') AS notes,
            run_date,
            run_type_id,
            (SELECT tl_run_types.type FROM tl_run_types WHERE tl_run_types.id = tl_events.run_type_id) AS type,
            COALESCE(run_distance, 0) AS main_dist,
            (COALESCE(run_distance, 0) + COALESCE(warmup_distance, 0) + COALESCE(cooldown_distance, 0)) AS sumk,
            COALESCE(run_time, 0) AS main_time,
            (COALESCE(warmup_time, 0) + COALESCE(run_time, 0) + COALESCE(cooldown_time, 0)) AS timet,
            COALESCE(pulse, 0) AS pulse,
            COALESCE(max_pulse, 0) AS max_pulse,
            COALESCE(elevation, 0) AS elevation,
            COALESCE(weight, 0) AS weight,
            CASE
                WHEN rpe_id IS NULL THEN 0
                WHEN rpe_id = 11 THEN 0
                ELSE rpe_id
            END AS rpe
        FROM tl_events
        WHERE runner_id = :rid
          AND DATE(run_date) >= :sd
          AND DATE(run_date) <= :ed
        ORDER BY run_date DESC, id DESC";

$sth = $conn->prepare($sql, array(
    PDO::ATTR_CURSOR => PDO::CURSOR_FWDONLY
));

$data = array();
$ok =$sth->execute(array(
    ':rid' => $runner_id,
    ':sd'  => date('Y-m-d', strtotime($_GET['start_date'])),
    ':ed'  => date('Y-m-d', strtotime($_GET['end_date']))
));

if (!$ok) {
    die(getErrorStatusWithDummyData("Failed to execute prepared statment"));
} else {
    foreach ($sth->fetchAll(PDO::FETCH_ASSOC) as$row) {
        $rTypeId = (int)$row['run_type_id'];
        $timeFormatted = fmtReportDurationHMS($row['timet']);
        $paceFormatted = fmtReportPace($rTypeId, $row['main_dist'],$row['main_time']);

        $data[] = array(
            date('d.m.y', strtotime($row['run_date'])),
            (string)$row['notes'],
            (string)$row['type'],
            round(floatval($row['sumk']), 3),
            $timeFormatted,$paceFormatted,
            strval($row['pulse']),
            strval($row['max_pulse']),
            strval($row['elevation']),
            floatval($row['weight']),
            floatval($row['rpe'])
        );
    }
}

$conn = null;
if (empty($data)) {$data = '';
}
echo returnJSONsuccess($data);
