<?php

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

//
// Validate common (common for Create/Update event) fields
//
$validationResult = validateEventFields($eventFields);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid field value: " . $validationResult->getMessage()));
}

$validationResult = validatePositiveInt($eventFields-> {"date"});

if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid date: " . $validationResult->getMessage()));
}
$the_date = $eventFields-> {"date"};
$mergeIds = null;
if (isset($_POST['garmin_merge_ids'])) {
    if (!garminMergeEnabled($memberAuthentication->getMemberId())) {
        die(getErrorStatusWithDummyData('אין הרשאה למיזוג אימונים.'));
    }
    try {
        $mergeIds = garminMergeIds($_POST['garmin_merge_ids']);
    } catch (Exception $e) {
        die(getErrorStatusWithDummyData($e->getMessage()));
    }
}


// OK - now we have a valid input - lets try to create the event from DB
try {
    $conn = getConnection();
    if (function_exists('ensureEventDistancePrecision')) { ensureEventDistancePrecision($conn); }
    if ($mergeIds !== null) {
        garminMergeRequireTransactions($conn, $eventFields->run_type_id == 8 && $eventFields->race_id != 0 && $eventFields->run_time != 0);
        $conn->beginTransaction();
        $mergeItems = garminMergeFetch($conn, (int)$memberAuthentication->getMemberId(), $mergeIds, true);
        $mergeSummary = garminMergeSummary($mergeItems);
        $eventDate = strtotime($the_date);
        if ($eventDate === false || date('Y-m-d', $eventDate) !== $mergeSummary['run_day']) {
            throw new RuntimeException('תאריך האימון אינו תואם לאימונים שנבחרו.');
        }
        $eventFields->runner_id = (int)$memberAuthentication->getMemberId();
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
        ':runner_id' => $eventFields->{"runner_id"},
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
    $createdEventId = $ok ? (int)$conn->lastInsertId() : 0;

    if ($eventFields->{"run_type_id"}==8 && $eventFields->{"race_id"}!=0 && $eventFields->{"run_time"}!=0){
        $sql2 = 'INSERT INTO tl_races_data (race_id,runner_id,run_time) VALUES (:race_id,:runner_id,:run_time) ON DUPLICATE KEY UPDATE run_time=:run_time';
        $sth2 = $conn->prepare($sql2);
    
    
        $ok = $sth2->execute(array (
            ':run_time' => $eventFields->{"run_time"},
            ':runner_id' => $eventFields->{"runner_id"},
            ':race_id' => $eventFields->{"race_id"},
        ));

    }



    if (!$ok) {
        if ($conn->inTransaction()) $conn->rollBack();
        die(getErrorStatusWithDummyData("Failed to Create Event."));
    } else {
        if ($mergeIds !== null) {
            $placeholders = implode(',', array_fill(0, count($mergeIds), '?'));
            $mark = $conn->prepare("UPDATE tl_garmin_pending_workouts SET status = 'approved', linked_event_id = ?
                WHERE runner_id = ? AND status = 'pending' AND id IN ($placeholders)");
            $mark->execute(array_merge(array($createdEventId, (int)$memberAuthentication->getMemberId()), $mergeIds));
            if ($mark->rowCount() !== count($mergeIds)) {
                throw new RuntimeException('לא ניתן לסמן את כל האימונים כממוזגים.');
            }
            $conn->commit();
        }
        echo returnJSONsuccess("");
    }
    $conn = null;
} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) $conn->rollBack();
    die(getErrorStatusWithDummyData($e->getMessage()));
}

