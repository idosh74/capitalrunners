<?php
error_reporting(0);
ini_set('display_errors', '0');

// -----------------------------------------------------------------------------------------
// This script is responsible for creating a new event for a user.
// It expects 2 input parameters:
// 1)  The member ID - in order to see if the caller is logged in
// 2)  The Date - for setting the event's date
// 3)  The event type ID
// 4)  The warmup time
// 5)  The main excersize time
// 6)  The cooldown time
// 7)  The warmup distance
// 8)  The main excersize distance
// 9)  The cooldown distance
// 10) The event description
// 12) The shoe ID
// 13) The course ID
// The output of the script is a JSON with 2 fields:
// 1) ecode [ERR || OK]
// 2) emessage - free text
// NOTE: since the client is expecting a JSON result - we should always return a valid JSON
// -----------------------------------------------------------------------------------------

require_once 'ajax_page_init.php';
require_once 'ValidationResult.php';
require_once 'event_common.php';
require_once 'garmin_merge_common.php';

$eventFields = getEventFields();

$loggedRunnerId = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
if ($loggedRunnerId <= 0) {
    die(getErrorStatusWithDummyData("אינך מחובר למערכת."));
}
$isAdminUser = isset($memberAuthentication) && ((int)$memberAuthentication->isAdmin() === 1);
$requestedRunnerId = isset($eventFields->{"runner_id"}) ? (int)$eventFields->{"runner_id"} : $loggedRunnerId;

// חסימת IDOR: מתאמן רגיל או מאמן יכולים ליצור אימון אך ורק עבור החשבון המחובר שלהם
if (!$isAdminUser || $requestedRunnerId <= 0) {
    $targetRunnerId = $loggedRunnerId;
} else {
    $targetRunnerId = $requestedRunnerId;
}
$eventFields->{"runner_id"} = $targetRunnerId;

//
// Validate common (common for Create/Update event) fields
//
$validationResult = validateEventFields($eventFields);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid field value: " . $validationResult->getMessage()));
}

$rawEventDate = isset($eventFields->{"date"}) ? trim((string)$eventFields->{"date"}) : '';
if (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:\s+(\d{1,2}):(\d{1,2}):(\d{1,2}))?$/', $rawEventDate, $dm) || !checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1])) {
    die(getErrorStatusWithDummyData("תאריך האימון אינו תקין."));
}
$the_date = sprintf('%04d-%02d-%02d %02d:%02d:%02d', (int)$dm[1], (int)$dm[2], (int)$dm[3], isset($dm[4]) ? (int)$dm[4] : 0, isset($dm[5]) ? (int)$dm[5] : 0, isset($dm[6]) ? (int)$dm[6] : 0);
$mergeIds = null;
if (isset($_POST['garmin_merge_ids'])) {
    try {
        $mergeIds = garminMergeIds($_POST['garmin_merge_ids']);
    } catch (Exception $e) {
        die(getErrorStatusWithDummyData($e->getMessage()));
    }
    $targetRunnerId = $loggedRunnerId;
    $eventFields->{"runner_id"} = $targetRunnerId;
}


// OK - now we have a valid input - lets try to create the event from DB
try {
    $conn = getConnection();
    if (function_exists('ensureEventDistancePrecision')) { ensureEventDistancePrecision($conn); }
    if ($mergeIds !== null) {
        garminMergeRequireTransactions($conn, $eventFields->run_type_id == 8 && $eventFields->race_id != 0 && $eventFields->run_time != 0);
        $conn->beginTransaction();
        $mergeItems = garminMergeFetch($conn, $loggedRunnerId, $mergeIds, true);
        $mergeSummary = garminMergeSummary($mergeItems);
        $eventDate = strtotime($the_date);
        if ($eventDate === false || date('Y-m-d', $eventDate) !== $mergeSummary['run_day']) {
            throw new RuntimeException('תאריך האימון אינו תואם לאימונים שנבחרו.');
        }
    }
    $sql = 'INSERT INTO tl_events (run_date,warmup_time,run_time,cooldown_time,warmup_distance,run_distance,cooldown_distance,notes,runner_id,shoe_id,extra_shoe_id,course_id,run_type_id,pulse,max_pulse,elevation,weight, rpe_id, race_id) VALUES (:run_date,:warmup_time,:run_time,:cooldown_time,:warmup_distance,:run_distance,:cooldown_distance,:notes,:runner_id,:shoe_id,:extra_shoe_id,:course_id,:run_type_id,:pulse,:max_pulse,:elevation,:weight,:rpe,:race_id)';
    $sth = $conn->prepare($sql);

    $ok = $sth->execute(array (
        ':run_date' => $the_date,
        ':warmup_time' => 0,
        ':run_time' => $eventFields->{"run_time"},
        ':cooldown_time' => 0,
        ':warmup_distance' => $eventFields->{"extra_run_distance"},
        ':run_distance' => $eventFields->{"run_distance"},
        ':cooldown_distance' => 0,
        ':notes' => $eventFields->{"notes"},
        ':runner_id' => (int)$targetRunnerId,
        ':shoe_id' => $eventFields->{"shoe_id"},
        ':extra_shoe_id' => $eventFields->{"extra_shoe_id"},
        ':course_id' => $eventFields->{"course_id"},
        ':run_type_id' => $eventFields->{"run_type_id"},
        ':pulse' => $eventFields->{"pulse"},
		':max_pulse' => $eventFields->{"max_pulse"},
		':elevation' => $eventFields->{"elevation"},
		':weight' => $eventFields->{"weight"},
        ':rpe' => $eventFields->{"rpe"},
        ':race_id' => $eventFields->{"race_id"},
    ));
    if (!$ok) {
        throw new RuntimeException("Failed to Create Event.");
    }
    $createdEventId = $mergeIds !== null ? (int)$conn->lastInsertId() : 0;

    if ($eventFields->{"run_type_id"}==8 && $eventFields->{"race_id"}!=0 && $eventFields->{"run_time"}!=0){
        $sql2 = 'INSERT INTO tl_races_data (race_id,runner_id,run_time) VALUES (:race_id,:runner_id,:run_time) ON DUPLICATE KEY UPDATE run_time=:run_time';
        $sth2 = $conn->prepare($sql2);
    
    
        $ok = $sth2->execute(array (
            ':run_time' => $eventFields->{"run_time"},
            ':runner_id' => (int)$targetRunnerId,
            ':race_id' => $eventFields->{"race_id"},
        ));

    }



    if (!$ok) {
        throw new RuntimeException("Failed to Create Event.");
    } else {
        if ($mergeIds !== null) {
            $placeholders = implode(',', array_fill(0, count($mergeIds), '?'));
            $mark = $conn->prepare("UPDATE tl_garmin_pending_workouts SET status = 'approved', linked_event_id = ?
                WHERE runner_id = ? AND status = 'pending' AND id IN ($placeholders)");
            $mark->execute(array_merge(array($createdEventId, $loggedRunnerId), $mergeIds));
            if ($mark->rowCount() !== count($mergeIds)) {
                throw new RuntimeException('לא ניתן לסמן את כל האימונים כממוזגים.');
            }
            $conn->commit();
        }
        echo returnJSONsuccess("");
    }
    $conn = null;
} catch (PDOException $e) {
    if (isset($conn) && $conn->inTransaction()) $conn->rollBack();
    DBLogger::log(LOGGER_ERR, debug_backtrace(), $e->getMessage());
    die(getErrorStatusWithDummyData("שגיאת מסד נתונים בשמירת האימון."));
} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) $conn->rollBack();
    die(getErrorStatusWithDummyData($e->getMessage()));
}

