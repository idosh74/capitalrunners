<?php
error_reporting(0);
ini_set('display_errors', '0');

/*
 * Created on Apr 4, 2012
 *
 * Updating an exisiting event
 * Expecting one JSON string as input  - 'event_fields'
 */
require_once 'ajax_page_init.php';
require_once 'ValidationResult.php';
require_once 'event_common.php';

$eventFields = getEventFields();

$loggedRunnerId = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
if ($loggedRunnerId <= 0) {
    die(getErrorStatusWithDummyData("אינך מחובר למערכת."));
}
$isAdminUser = isset($memberAuthentication) && ((int)$memberAuthentication->isAdmin() === 1);

//
// Make sure we have a valid positive 'event_id'
//
$event_id = isset($eventFields->{"event_id"}) ? (int)$eventFields->{"event_id"} : 0;
if ($event_id <= 0) {
    die(getErrorStatusWithDummyData("Mandatory input - event_id was not found."));
}

//
// Validate common (common for Create/Update event) fields
//
$validationResult = validateEventFields($eventFields);
if(!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid field value: " . $validationResult->getMessage()));
}

//
// Invoke SQL UPDATE
//
try {
    $conn = getConnection();
    if (function_exists('ensureEventDistancePrecision')) { ensureEventDistancePrecision($conn); }

    // אימות בעלות על האימון לפני עדכון (חסימת IDOR)
    $stOwn = $conn->prepare("SELECT runner_id FROM tl_events WHERE id = :eid LIMIT 1");
    $stOwn->execute(array(':eid' => $event_id));
    $existingRow = $stOwn->fetch(PDO::FETCH_ASSOC);
    if (!$existingRow) {
        die(getErrorStatusWithDummyData("האימון המבוקש לא נמצא."));
    }
    $ownerRunnerId = (int)$existingRow['runner_id'];
    if (!$isAdminUser && $ownerRunnerId !== $loggedRunnerId) {
        die(getErrorStatusWithDummyData("אין הרשאה לערוך אימון של מתאמן אחר."));
    }

    $sql = "UPDATE tl_events SET run_type_id=?,pulse=?,max_pulse=?,elevation=?,weight=?,warmup_time=?,run_time=?,cooldown_time=?,warmup_distance=?,run_distance=?,cooldown_distance=?,notes=?,shoe_id=?,extra_shoe_id=?,course_id=?,rpe_id=?,race_id=? WHERE id=? AND runner_id=?";
    $sth = $conn->prepare($sql);

    $ok = $sth->execute(array (
        (int)$eventFields->{"run_type_id"},
        (int)$eventFields->{"pulse"},
        (int)$eventFields->{"max_pulse"},
        (int)$eventFields->{"elevation"},
        $eventFields->{"weight"},
        0,
        (int)$eventFields->{"run_time"},
        0,
        $eventFields->{"extra_run_distance"},
        $eventFields->{"run_distance"},
        0,
        $eventFields->{"notes"},
        (int)$eventFields->{"shoe_id"},
        (int)$eventFields->{"extra_shoe_id"},
        (int)$eventFields->{"course_id"},
        (int)$eventFields->{"rpe"},
        (int)$eventFields->{"race_id"},
        $event_id,
        $ownerRunnerId
    ));

    if ((int)$eventFields->{"run_type_id"} === 8 && (int)$eventFields->{"race_id"} !== 0 && (int)$eventFields->{"run_time"} !== 0) {
        $sql2 = 'INSERT INTO tl_races_data (race_id,runner_id,run_time) VALUES (:race_id,:runner_id,:run_time) ON DUPLICATE KEY UPDATE run_time=:run_time';
        $sth2 = $conn->prepare($sql2);
        $ok = $sth2->execute(array (
            ':run_time'  => (int)$eventFields->{"run_time"},
            ':runner_id' => $ownerRunnerId,
            ':race_id'   => (int)$eventFields->{"race_id"},
        ));
    }

    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to update table."));
    } else {
        echo returnJSONsuccess("");
    }
    $conn = null;
} catch (PDOException $e) {
    DBLogger::log(LOGGER_ERR, debug_backtrace(), $e->getMessage());
    die(getErrorStatusWithDummyData("שגיאת מסד נתונים בעדכון האימון."));
}
