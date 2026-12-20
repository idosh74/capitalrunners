<?php
require_once 'ajax_page_init.php';

$conn = getConnection();

$runner_id =$_GET['runner_id'];
$validationResult = validatePositiveInt($runner_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid runner id: " . $validationResult->getMessage()));
}

try {
    $stmt =$conn->prepare("SELECT member_name FROM tl_runners WHERE id = :rid");
    $stmt->execute(array(':rid' =>$runner_id));
    $result =$stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}

$runnerName = !empty($result) ? $result[0]['member_name'] : '';$data = array();
$data[] = array("Name", $runnerName, "Weekly running sessions");

// עמודת weekly: כל ק״מ הריצה (כולל ק״מ ריצה מתוך קרוספיט 15, ללא שחייה 14)
// עמודת a (אימוני ריצה בשבוע): אימוני ריצה אמיתיים (1..8, 12) + קרוספיט רק אם כלל ריצה > 0
$sql = "SELECT
            COALESCE(SUM(CASE WHEN run_type_id NOT IN (14) THEN (COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) ELSE 0 END), 0) AS weekly,
            COALESCE(SUM(CASE
                WHEN run_type_id IN (1,2,3,4,5,6,7,8,12) THEN 1
                WHEN run_type_id = 15 AND COALESCE(run_distance, 0) > 0 THEN 1
                ELSE 0
            END), 0) AS a
        FROM tl_events
        WHERE runner_id = :runner_id
          AND DATE(run_date) >= :week_start
          AND DATE(run_date) <= :week_end";

$sth = $conn->prepare($sql, array(
    PDO::ATTR_CURSOR => PDO::CURSOR_FWDONLY
));

$start_date = mktime(0, 0, 0, date("m", strtotime($_GET['start_date'])), date("d", strtotime($_GET['start_date'])), date("Y", strtotime($_GET['start_date'])));
$end_date = mktime(0, 0, 0, date("m", strtotime($_GET['end_date'])), date("d", strtotime($_GET['end_date'])), date("Y", strtotime($_GET['end_date'])));

$start_of_week =$start_date;
if (date("l", $start_of_week) != "Sunday") {
    $start_of_week = strtotime('last Sunday',$start_of_week);
}

$counter = 0;

while ($start_of_week <=$end_date) {
    $end_of_week = strtotime('next Saturday',$start_of_week);

    $ok =$sth->execute(array(
        ':runner_id'  => $runner_id,
        ':week_start' => date("Y-m-d", $start_of_week),
        ':week_end'   => date("Y-m-d", $end_of_week)
    ));

    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to execute prepared statment"));
    } else {
        $resRow =$sth->fetch(PDO::FETCH_ASSOC);
        $wkKm = intval(round((float)$resRow['weekly']));
        $wkSessions = intval($resRow['a']);
        $data[] = array(date("Y-m-d", $end_of_week), $wkKm,$wkSessions);
        if ($wkKm > 0 || $wkSessions > 0) {$counter++;
        }
    }

    $start_of_week = strtotime('+1 week',$start_of_week);
}

$conn = null;
if ($counter == 0) {$data = "";
}

echo returnJSONsuccess($data);
