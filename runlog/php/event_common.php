<?php

/*
 * Common validation module for event create and update common fields
 * The following fields are validated: warmup_distance,run_distance,cooldown_distance,warmup_time,cooldown_time,run_time
 * The following fields are not going to be validated: run_type_id,shoe_id,course_id [validation will be provided by DB constraints]
 */

require_once 'utils.php';
require_once 'ValidationResult.php';
require_once 'NumberRange.php';
require_once 'constants.php';
require_once 'shoe_common.php';

/**
 *  $eventFields - event fields
 */
function validateEventFields($eventFields) {

    //
    // Distance
    //
    $distances = array(
        "run_distance" => new NumberRange(MIN_RUN_DISTANCE, MAX_RUN_DISTANCE),
        "extra_run_distance" => new NumberRange(MIN_EXTRA_DISTANCE, MAX_EXTRA_DISTANCE)
    );
    $keys = array_keys($distances);
    foreach ($keys as $key) {$validationResult = validateRealInRange($eventFields->{$key}, $distances[$key]);
        if (!$validationResult->isValid()) {
            return $validationResult;
        }
    }
    //
    // Time
    //
    $times = array(
        "run_time" => new NumberRange(MIN_RUN_TIME, MAX_RUN_TIME),
    );

    $keys = array_keys($times);
    foreach ($keys as $key) {$validationResult = validateIntInRange($eventFields->{$key}, $times[$key]);
        if (!$validationResult->isValid()) {
            return $validationResult;
        }
    }

    if (isset($eventFields->notes) && is_string($eventFields->notes) && strlen($eventFields->notes) > MAX_TEXT_BYTES) {
        return new ValidationResult(false, "הטקסט ארוך מדי");
    }

    return new ValidationResult(true, "no problem");
}

function getEventFields() {
    $eventFieldsStr = isset($_POST['event_fields']) ?$_POST['event_fields'] : (isset($_GET['event_fields']) ?$_GET['event_fields'] : null);
    if ($eventFieldsStr === null) {
        die(getErrorStatusWithDummyData("Mandatory input - event_fields was not found."));
    }
    $eventFields = json_decode($eventFieldsStr);$json_decode_error = json_last_error();
    if ($json_decode_error != JSON_ERROR_NONE) {
        die(getErrorStatusWithDummyData("Failed to decode JSON - " . getJSONDEcodeErrDesc($json_decode_error)));
    }
    return $eventFields;
}

/**
 * Get the user active shoes (including workout-type assignments & warmup/cooldown default flag)
 */
function getUserShoes($conn,$member_id) {
    ensureShoeMappingColumns($conn);$sql = "SELECT shoe_name AS label,
                   id AS value,
                   CONCAT(EXTRACT(MONTH FROM start_using_date), '.', EXTRACT(YEAR FROM start_using_date)) AS title,
                   COALESCE(assigned_run_types, '') AS assigned_run_types,
                   COALESCE(is_warmup_default, 0) AS is_warmup_default
            FROM tl_shoes
            WHERE runner_id = :rid AND active = true
            ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(':rid' =>$member_id));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get the user courses
 */
function getUserCourses($conn, $member_id) {
    $sql = "SELECT course_name AS label, id AS value, description AS title, length FROM tl_courses WHERE runner_id = :rid";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(':rid' => (int)$member_id));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get latest races
 */
function getLastRaces($conn) {$sql = "SELECT concat(tl_races.race_name,' - ',tl_race_type.type) as label, tl_races.id as value  FROM `tl_races` 
    left outer join tl_race_type on tl_races.type_id=tl_race_type.id
    where tl_races.race_date > DATE_SUB(CURDATE(),INTERVAL 1000 DAY)
    and tl_races.race_date <= DATE_SUB(CURDATE(),INTERVAL -1 DAY)
    order by tl_races.race_date desc";
    $stmt = $conn->query($sql);
    $resultRaces =$stmt->fetchAll(PDO::FETCH_ASSOC);
    return $resultRaces;
}

function ensureEventDistancePrecision($conn) {
    static $checked = false;
    if ($checked || !$conn) return;
    $checked = true;
    try {
        foreach (array('run_distance', 'warmup_distance', 'cooldown_distance') as $dCol) {
            $st = $conn->query("SHOW COLUMNS FROM tl_events LIKE " . $conn->quote($dCol));
            $info = $st ? $st->fetch(PDO::FETCH_ASSOC) : false;
            if ($info && !empty($info['Type'])) {
                $tLower = strtolower((string)$info['Type']);
                if (preg_match('/^(decimal|numeric)\((\d+),(\d+)\)/', $tLower, $m)) {
                    if ((int)$m[3] < 2) {
                        $conn->exec("ALTER TABLE tl_events MODIFY COLUMN `$dCol` DECIMAL(7,3) NOT NULL DEFAULT 0");
                    }
                } elseif (strpos($tLower, 'int') !== false) {
                    $conn->exec("ALTER TABLE tl_events MODIFY COLUMN `$dCol` DECIMAL(7,3) NOT NULL DEFAULT 0");
                }
            }
        }
    } catch (Exception $e) {}
}

