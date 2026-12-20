<?php
require_once 'ajax_page_init.php';

$string_date = isset($_GET['weekly_date']) ?$_GET['weekly_date'] : '';
if ($string_date == 0 || $string_date === '') {$string_date = date('Y-m-d');
}
$conn = getConnection();

$day_of_week = date('N', strtotime($string_date));
$newDate = mktime(0, 0, 0, date("m", strtotime($string_date)), date("d", strtotime($string_date)), date("Y", strtotime($string_date)));
if (date("l", $newDate) != "Sunday") {
    $week_first_day = date('Y-m-d', strtotime($string_date . " - " . ($day_of_week) . " days"));
    $week_last_day = date('Y-m-d', strtotime($string_date . " + " . (6 - $day_of_week) . " days"));
} else {
    $week_first_day = date('Y-m-d',$newDate);
    $week_last_day = date('Y-m-d', strtotime($string_date) + (6 * 60 * 60 * 24));
}

$title = date("d-m-Y", strtotime($week_first_day)) . " - " . date("d-m-Y", strtotime($week_last_day));$data = array();

try {
    // שליפה מאוחדת של סך ק״מ הריצה השבועי לכל רץ (ללא שחייה = 14, כולל ק״מ ריצה מתוך קרוספיט = 15)
    $sql = "SELECT tl_runners.member_name AS name,
                   COALESCE(SUM(tl_events.run_distance + tl_events.warmup_distance + tl_events.cooldown_distance), 0) AS weekly
            FROM tl_events
            INNER JOIN tl_runners ON tl_runners.id = tl_events.runner_id
            WHERE DATE(tl_events.run_date) >= :w_start
              AND DATE(tl_events.run_date) <= :w_end
              AND tl_events.run_type_id NOT IN (14)
              AND tl_runners.id <> 18600162
            GROUP BY tl_events.runner_id, tl_runners.member_name
            HAVING weekly > 0
            ORDER BY tl_runners.member_name";

    $stmt =$conn->prepare($sql);$stmt->execute(array(
        ':w_start' => $week_first_day,
        ':w_end'   => $week_last_day
    ));
    $result =$stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($result) == 0) {$data = "";
    } else {
        $data[] = array("Name", $title);
        foreach ($result as $row) {$data[] = array($row["name"], intval(round((float)$row['weekly'])));
        }
    }
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}

$conn = null;
echo returnJSONsuccess($data);
