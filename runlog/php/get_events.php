<?php
error_reporting(0);
ini_set('display_errors', '0');

require_once 'ajax_page_init.php';

$member_id = isset($_GET['member_id']) ? $_GET['member_id'] : '';
$validationResult = validatePositiveInt($member_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData('Invalid member id'));
}
$safeMemberId = (int)$member_id;

$start = isset($_GET['start']) ? $_GET['start'] : '';
$validationResult = validatePositiveInt($start);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData('Invalid start date'));
}
$start_date = date('Y-m-d', (int)$start);

$end = isset($_GET['end']) ? $_GET['end'] : '';
$validationResult = validatePositiveInt($end);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData('Invalid end date'));
}
$end_date = date('Y-m-d', (int)$end);

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo getEventsAsJSON($conn, $safeMemberId, $start_date, $end_date);
    $conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData('Database query failed'));
}

function getEventsAsJSON($conn, $member_id, $start_date, $end_date) {
    $sql = "
        SELECT tl_events.id AS id,
               tl_run_types.type,
               run_distance,
               run_time,
               warmup_distance,
               cooldown_distance,
               COALESCE(notes, '') AS notes,
               run_date AS start,
               runner_id,
               tl_run_types.id AS run_type_id,
               tl_events.rpe_id AS rpe_id
        FROM tl_events
        INNER JOIN tl_run_types ON tl_run_types.id = tl_events.run_type_id
        WHERE runner_id = :mid
          AND DATE(run_date) >= :sd
          AND DATE(run_date) <= :ed
        ORDER BY run_date
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(
        ':mid' => (int)$member_id,
        ':sd'  => $start_date,
        ':ed'  => $end_date
    ));
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return returnJSONsuccess($result);
}
