<?php
/*
 * Get weekly distance totals for the selected runner across visible calendar Saturdays
 */
require_once 'ajax_page_init.php';

$loggedRunnerId = (isset($memberAuthentication) && is_object($memberAuthentication)) ? (int)$memberAuthentication->getMemberId() : 0;
if ($loggedRunnerId <= 0) {
    die(getErrorStatusWithDummyData("Unauthorized: login required."));
}

$requestStr = isset($_GET['request']) ? $_GET['request'] : (isset($_POST['request']) ? $_POST['request'] : null);
if ($requestStr === null) {
    die(getErrorStatusWithDummyData("FATAL: Expecting mandatory param: request"));
}

$request = json_decode($requestStr);
if (!is_object($request) || !isset($request->{'member_id'}) || !isset($request->{'weekends'}) || !is_array($request->{'weekends'})) {
    die(getErrorStatusWithDummyData("Invalid weekly totals request payload."));
}

$targetMemberId = (int)$request->{'member_id'};
$validationResult = validatePositiveInt($targetMemberId);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid member id: " . $validationResult->getMessage()));
}

$weekends = array_slice($request->{'weekends'}, 0, 12);
$parsedWeekends = array();
foreach ($weekends as $weekend) {
    $ts = strtotime((string)$weekend);
    $validationResult = validatePositiveInt($ts);
    if (!$validationResult->isValid()) {
        die(getErrorStatusWithDummyData("Invalid date: " . $validationResult->getMessage()));
    }
    $parsedWeekends[] = $ts;
}

$data = array();

try {
    $conn = getConnection();

    // בדיקה האם המתאמן המחובר צופה ביומן של עצמו והגדיר תצוגת 2 ספרות עשרוניות (10.00)
    $preferTwoDecimals = false;
    if ($targetMemberId === $loggedRunnerId) {
        try {
            $stPref = $conn->prepare("SELECT COALESCE(m_two_decimal_distance, 0) AS tdd FROM tl_runners WHERE id = :id LIMIT 1");
            $stPref->execute(array(':id' => $loggedRunnerId));
            $prefRow = $stPref->fetch(PDO::FETCH_ASSOC);
            if ($prefRow && (int)$prefRow['tdd'] === 1) {
                $preferTwoDecimals = true;
            }
        } catch (Exception $ignore) {}
    }

    $sql = "SELECT COUNT(*) AS cnt,
                   (COALESCE(SUM(run_distance), 0) + COALESCE(SUM(warmup_distance), 0) + COALESCE(SUM(cooldown_distance), 0)) AS weekly
            FROM tl_events
            WHERE runner_id = :runner_id
              AND run_type_id NOT IN (14)
              AND DATE(run_date) >= :week_start
              AND DATE(run_date) <= :week_end";
    $sth = $conn->prepare($sql);

    foreach ($parsedWeekends as $weekendTs) {
        $weekEndDate = date('Y-m-d', $weekendTs);
        $weekStartDate = date('Y-m-d', strtotime('-6 day', $weekendTs));

        $ok = $sth->execute(array(
            ':runner_id'  => $targetMemberId,
            ':week_start' => $weekStartDate,
            ':week_end'   => $weekEndDate
        ));
        if (!$ok) {
            die(getErrorStatusWithDummyData("Failed to execute prepared statement"));
        }

        $row = $sth->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int)$row['cnt'] === 0) {
            $data[] = null;
        } else {
            $num = round((float)$row['weekly'], 2);
            $hasHundredths = (((int)round($num * 100)) % 10) !== 0;
            $decimals = ($hasHundredths || $preferTwoDecimals) ? 2 : 1;
            $data[] = number_format($num, $decimals, '.', '');
        }
    }

    echo returnJSONsuccess($data);
    $conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData("Database query failed."));
}
