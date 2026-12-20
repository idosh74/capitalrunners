<?php
require_once 'ajax_page_init.php';

$runner_id = isset($_GET['runner_id']) ?$_GET['runner_id'] : '';
$validationResult = validatePositiveInt($runner_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid runner id: " . $validationResult->getMessage()));
}

function normalizeWeeksDate($raw,$fallback) {
    $raw = trim((string)$raw);
    if ($raw === '') {
        return $fallback;
    }
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $raw,$m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
    }
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $raw,$m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    $ts = strtotime($raw);
    return ($ts !== false) ? date('Y-m-d', $ts) :$fallback;
}

$startDateStr = normalizeWeeksDate(isset($_GET['start_date']) ? $_GET['start_date'] : '', date('Y-m-d', strtotime('-3 months')));$endDateStr   = normalizeWeeksDate(isset($_GET['end_date']) ?$_GET['end_date'] : '', date('Y-m-d'));

if ($startDateStr >$endDateStr) {
    $tmp =$startDateStr;
    $startDateStr =$endDateStr;
    $endDateStr =$tmp;
}

try {
    $conn = getConnection();

    $stmtRunner =$conn->prepare("SELECT member_name FROM tl_runners WHERE id = :rid");
    $stmtRunner->execute(array(':rid' => $runner_id));$runnerRow = $stmtRunner->fetch(PDO::FETCH_ASSOC);$runnerName = $runnerRow ? $runnerRow['member_name'] : 'מתאמן';

    $startTs = strtotime($startDateStr);
    $endTs   = strtotime($endDateStr);

    // אם נבחר טווח היסטורי ארוך מאוד (כמו "כל ההיסטוריה"), נמצא את האימון הראשון בפועל של הרץ כדי לא לצייר שנים ריקות
    $stmtBounds =$conn->prepare("SELECT MIN(DATE(run_date)) AS min_d FROM tl_events WHERE runner_id = :rid AND DATE(run_date) >= :sd AND DATE(run_date) <= :ed");
    $stmtBounds->execute(array(':rid' =>$runner_id, ':sd' => $startDateStr, ':ed' =>$endDateStr));
    $boundRow =$stmtBounds->fetch(PDO::FETCH_ASSOC);
    if ($boundRow && !empty($boundRow['min_d'])) {
        $firstEventTs = strtotime($boundRow['min_d']);
        if (($endTs -$startTs) > (400 * 86400) && $firstEventTs >$startTs) {
            $startTs =$firstEventTs;
        }
    }

    $startOfWeek = (date('w',$startTs) == 0) ? $startTs : strtotime('last sunday',$startTs);
    $lastSaturday = (date('w',$endTs) == 6) ? $endTs : strtotime('next saturday',$endTs);

    $queryFrom = date('Y-m-d',$startOfWeek);
    $queryTo   = date('Y-m-d',$lastSaturday);

    // שליפה מרוכזת של כל האימונים בטווח בשאילתה אחת מהירה
    $sql = "SELECT
                DATE(run_date) AS d,
                run_type_id,
                COALESCE(run_distance, 0) AS main_d,
                (COALESCE(run_distance, 0) + COALESCE(warmup_distance, 0) + COALESCE(cooldown_distance, 0)) AS total_d
            FROM tl_events
            WHERE runner_id = :rid
              AND DATE(run_date) >= :sd
              AND DATE(run_date) <= :ed";
    $sth = $conn->prepare($sql);
    $sth->execute(array(':rid' =>$runner_id, ':sd' => $queryFrom, ':ed' =>$queryTo));
    $rows =$sth->fetchAll(PDO::FETCH_ASSOC);

    $buckets = array();
    $cursor =$startOfWeek;
    while ($cursor <=$endTs) {
        $satDate = date('Y-m-d', strtotime('+6 days',$cursor));
        $buckets[$satDate] = array('km' => 0.0, 'sessions' => 0);
        $cursor = strtotime('+7 days',$cursor);
    }

    foreach ($rows as$r) {
        $dTs = strtotime($r['d']);
        $sunTs = (date('w',$dTs) == 0) ? $dTs : strtotime('last sunday',$dTs);
        $satKey = date('Y-m-d', strtotime('+6 days',$sunTs));
        if (!isset($buckets[$satKey])) {
            continue;
        }
        $rt = (int)$r['run_type_id'];
        if ($rt !== 14) {$buckets[$satKey]['km'] += (float)$r['total_d'];
        }
        if (in_array($rt, array(1, 2, 3, 4, 5, 6, 7, 8, 12)) || ($rt === 15 && (float)$r['main_d'] > 0)) {
            $buckets[$satKey]['sessions'] += 1;
        }
    }

    $data = array();
    $data[] = array("שבוע", $runnerName, "אימוני ריצה בשבוע");
    $counter = 0;

    foreach ($buckets as $satDate =>$vals) {
        $wkKm = (int)round($vals['km']);
        $wkSess = (int)$vals['sessions'];
        $data[] = array(date('d/m/y', strtotime($satDate)), $wkKm,$wkSess);
        if ($wkKm > 0 || $wkSess > 0) {$counter++;
        }
    }

    $conn = null;
    if ($counter === 0) {$data = "";
    }
    echo returnJSONsuccess($data);
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}
