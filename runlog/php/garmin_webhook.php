<?php
require_once 'utils.php';
require_once 'constants.php';
require_once 'garmin_config.php';

// Garmin expects a fast HTTP 200 response on valid push deliveries
header('Content-Type: application/json; charset=utf-8');

$rawBody = file_get_contents('php://input');
if (!$rawBody) {
    http_response_code(200);
    echo json_encode(array('received' => true));
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(array('error' => 'Invalid JSON'));
    exit;
}

try {
    // שימוש בחיבור ה-PDO הקיים במערכת (דרך ajax_page_init / db connection)
    require_once 'db_connection.php'; // אם קובץ החיבור נקרא אחרת אצלכם, getConnection נטען מטה
} catch (Exception $ignore) {}

if (!function_exists('getConnection')) {
    // גיבוי לחיבור הישיר שקיים ב-header.php
    function getConnection() {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=u574399506_tlog;charset=utf8',
            'u574399506_tlog',
            'LongMayURun20@#',
            array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
        );
        return $pdo;
    }
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ensureGarminTables($conn);

    // 1. Handle user deregistration / permission revocation from Garmin side
    if (!empty($payload['deregistrations']) && is_array($payload['deregistrations'])) {
        $stmtDereg = $conn->prepare("UPDATE tl_garmin_connections SET is_active = 0, access_token = NULL, refresh_token = NULL WHERE garmin_user_id = :guid");
        foreach ($payload['deregistrations'] as $d) {
            if (!empty($d['userId'])) {
                $stmtDereg->execute(array(':guid' => $d['userId']));
            }
        }
    }

    // 2. Collect activities from either 'activities' (Summaries) or 'activityDetails' (Details with Laps)
    $incomingList = array();
    if (!empty($payload['activities']) && is_array($payload['activities'])) {
        foreach ($payload['activities'] as $act) {
            $incomingList[] = array('summary' => $act, 'laps' => array(), 'raw' => $act);
        }
    }
    if (!empty($payload['activityDetails']) && is_array($payload['activityDetails'])) {
        foreach ($payload['activityDetails'] as $detail) {
            $sum = isset($detail['summary']) ? $detail['summary'] : $detail;
            $laps = isset($detail['laps']) && is_array($detail['laps']) ? $detail['laps'] : array();
            $incomingList[] = array('summary' => $sum, 'laps' => $laps, 'raw' => $detail);
        }
    }

    $stmtFindRunner = $conn->prepare("SELECT runner_id FROM tl_garmin_connections WHERE garmin_user_id = :guid AND is_active = 1 LIMIT 1");
    $stmtInsert = $conn->prepare("
        INSERT INTO tl_garmin_pending_workouts
            (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
             start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status, raw_payload)
        VALUES
            (:rid, :aid, :atype, :rtype, :aname,
             :stime, :dist, :dur, :avghr, :maxhr, :elev, :laps, 'pending', :raw)
        ON DUPLICATE KEY UPDATE
            distance_km = IF(status = 'pending', VALUES(distance_km), distance_km),
            duration_sec = IF(status = 'pending', VALUES(duration_sec), duration_sec),
            avg_hr = IF(status = 'pending', VALUES(avg_hr), avg_hr),
            max_hr = IF(status = 'pending', VALUES(max_hr), max_hr),
            elevation_m = IF(status = 'pending', VALUES(elevation_m), elevation_m)
    ");

    foreach ($incomingList as $entry) {
        $s = $entry['summary'];
        $garminUserId = isset($s['userId']) ? trim((string)$s['userId']) : '';
        $activityId = isset($s['activityId']) ? trim((string)$s['activityId']) : (isset($s['summaryId']) ? trim((string)$s['summaryId']) : '');
        if ($garminUserId === '' || $activityId === '') {
            continue;
        }

        $stmtFindRunner->execute(array(':guid' => $garminUserId));
        $connRow = $stmtFindRunner->fetch(PDO::FETCH_ASSOC);
        if (!$connRow) {
            continue;
        }

        $runnerId = (int)$connRow['runner_id'];
        $distMeters = isset($s['distanceInMeters']) ? (float)$s['distanceInMeters'] : 0.0;
        $distKm = round($distMeters / 1000.0, 1);
        $durSec = isset($s['durationInSeconds']) ? (int)$s['durationInSeconds'] : 0;
        $startUtc = isset($s['startTimeInSeconds']) ? (int)$s['startTimeInSeconds'] : time();
        $offsetSec = isset($s['startTimeOffsetInSeconds']) ? (int)$s['startTimeOffsetInSeconds'] : 7200;
        $localTimeStr = gmdate('Y-m-d H:i:s', $startUtc + $offsetSec);

        $actType = isset($s['activityType']) ? (string)$s['activityType'] : 'RUNNING';
        $suggestedType = mapGarminTypeToRunLogType($actType, $distKm);
        $actName = isset($s['activityName']) ? trim((string)$s['activityName']) : '';
        $avgHr = isset($s['averageHeartRateInBeatsPerMinute']) ? (int)$s['averageHeartRateInBeatsPerMinute'] : 0;
        $maxHr = isset($s['maxHeartRateInBeatsPerMinute']) ? (int)$s['maxHeartRateInBeatsPerMinute'] : 0;
        $elevM = isset($s['totalElevationGainInMeters']) ? (int)round((float)$s['totalElevationGainInMeters']) : 0;

        $lapsText = buildLapsText($entry['laps']);

        $stmtInsert->execute(array(
            ':rid'   => $runnerId,
            ':aid'   => $activityId,
            ':atype' => $actType,
            ':rtype' => $suggestedType,
            ':aname' => $actName,
            ':stime' => $localTimeStr,
            ':dist'  => $distKm,
            ':dur'   => $durSec,
            ':avghr' => $avgHr,
            ':maxhr' => $maxHr,
            ':elev'  => $elevM,
            ':laps'  => $lapsText,
            ':raw'   => json_encode($entry['raw'])
        ));
    }

    http_response_code(200);
    echo json_encode(array('received' => true));
} catch (Exception $e) {
    http_response_code(200); // Avoid infinite Garmin retries on minor parsing edge cases
    echo json_encode(array('received' => true));
}

function buildLapsText($laps) {
    if (empty($laps) || !is_array($laps) || count($laps) <= 1) {
        return '';
    }
    $lines = array();
    foreach ($laps as $idx => $lap) {
        if ($idx >= 15) break;
        $dKm = isset($lap['distanceInMeters']) ? round(((float)$lap['distanceInMeters']) / 1000.0, 2) : 0;
        $sec = isset($lap['durationInSeconds']) ? (int)$lap['durationInSeconds'] : 0;
        if ($dKm <= 0 || $sec <= 0) continue;
        $m = floor($sec / 60);
        $s = str_pad((string)($sec % 60), 2, '0', STR_PAD_LEFT);
        $lines[] = 'הקפה ' . ($idx + 1) . ': ' . $dKm . ' ק״מ ב-' . $m . ':' . $s;
    }
    return implode(' | ', $lines);
}
