<?php
require_once 'utils.php';
require_once 'constants.php';
require_once 'garmin_config.php';

header('Content-Type: application/json; charset=utf-8');

$rawBody = file_get_contents('php://input');

// לוג בדיקה זמני כדי לראות כל פנייה שמגיעה משרתי Garmin
@file_put_contents(
    __DIR__ . '/garmin_debug.log',
    date('Y-m-d H:i:s') . " | METHOD=" . $_SERVER['REQUEST_METHOD'] . " | LEN=" . strlen((string)$rawBody) . "\n" . $rawBody . "\n---\n",
    FILE_APPEND
);

if (!$rawBody) {
    http_response_code(200);
    echo json_encode(array('received' => true, 'note' => 'empty body'));
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(array('error' => 'Invalid JSON'));
    exit;
}

if (!function_exists('getConnection')) {
    function getConnection() {
        return new PDO(
            'mysql:host=localhost;dbname=u574399506_tlog;charset=utf8',
            'u574399506_tlog',
            'LongMayURun20@#',
            array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
        );
    }
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ensureGarminTables($conn);

    // 1. טיפול בניתוק משתמש מצד Garmin (Deregistrations)
    if (!empty($payload['deregistrations']) && is_array($payload['deregistrations'])) {
        $stmtDereg = $conn->prepare("UPDATE tl_garmin_connections SET is_active = 0, access_token = NULL, refresh_token = NULL WHERE garmin_user_id = :guid");
        foreach ($payload['deregistrations'] as $d) {
            if (!empty($d['userId'])) {
                $stmtDereg->execute(array(':guid' => $d['userId']));
            }
        }
    }

    $stmtFindRunner = $conn->prepare("SELECT runner_id, access_token FROM tl_garmin_connections WHERE garmin_user_id = :guid AND is_active = 1 LIMIT 1");

    // 2. איסוף פעילויות - תומך אוטומטית גם ב-Push וגם ב-Ping (callbackURL)
    $incomingList = array();

    if (!empty($payload['activities']) && is_array($payload['activities'])) {
        foreach ($payload['activities'] as $act) {
            if (!empty($act['callbackURL']) && empty($act['distanceInMeters']) && empty($act['durationInSeconds'])) {
                $fetched = fetchGarminPingCallback($conn, $stmtFindRunner, $act);
                foreach ($fetched as $fAct) {
                    $incomingList[] = array('summary' => $fAct, 'laps' => array(), 'raw' => $fAct);
                }
            } else {
                $incomingList[] = array('summary' => $act, 'laps' => array(), 'raw' => $act);
            }
        }
    }

    if (!empty($payload['activityDetails']) && is_array($payload['activityDetails'])) {
        foreach ($payload['activityDetails'] as $detail) {
            if (!empty($detail['callbackURL']) && empty($detail['summary'])) {
                $fetchedDetails = fetchGarminPingCallback($conn, $stmtFindRunner, $detail);
                foreach ($fetchedDetails as $fDet) {
                    $sum = isset($fDet['summary']) ? $fDet['summary'] : $fDet;
                    if (empty($sum['userId']) && !empty($detail['userId'])) {
                        $sum['userId'] = $detail['userId'];
                    }
                    $laps = isset($fDet['laps']) && is_array($fDet['laps']) ? $fDet['laps'] : array();
                    $incomingList[] = array('summary' => $sum, 'laps' => $laps, 'raw' => $fDet);
                }
            } else {
                $sum = isset($detail['summary']) ? $detail['summary'] : $detail;
                if (empty($sum['userId']) && !empty($detail['userId'])) {
                    $sum['userId'] = $detail['userId'];
                }
                $laps = isset($detail['laps']) && is_array($detail['laps']) ? $detail['laps'] : array();
                $incomingList[] = array('summary' => $sum, 'laps' => $laps, 'raw' => $detail);
            }
        }
    }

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
            elevation_m = IF(status = 'pending', VALUES(elevation_m), elevation_m),
            laps_summary = IF(status = 'pending' AND VALUES(laps_summary) != '', VALUES(laps_summary), laps_summary)
    ");

    $savedCount = 0;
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
        $savedCount++;
    }

    http_response_code(200);
    echo json_encode(array('received' => true, 'saved' => $savedCount));
} catch (Exception $e) {
    @file_put_contents(__DIR__ . '/garmin_debug.log', "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode(array('received' => true));
}

function fetchGarminPingCallback($conn, $stmtFindRunner, $pingItem) {
    $url = isset($pingItem['callbackURL']) ? trim((string)$pingItem['callbackURL']) : '';
    $guid = isset($pingItem['userId']) ? trim((string)$pingItem['userId']) : '';
    if ($url === '' || strpos($url, 'https://apis.garmin.com/') !== 0) {
        return array();
    }

    $token = isset($pingItem['userAccessToken']) ? trim((string)$pingItem['userAccessToken']) : '';
    if ($token === '' && $guid !== '') {
        $stmtFindRunner->execute(array(':guid' => $guid));
        $r = $stmtFindRunner->fetch(PDO::FETCH_ASSOC);
        if ($r && !empty($r['access_token'])) {
            $token = $r['access_token'];
        }
    }
    if ($token === '') {
        return array();
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $token)
    ));
    $resp = curl_exec($ch);
    curl_close($ch);

    @file_put_contents(__DIR__ . '/garmin_debug.log', "PING FETCH (" . $url . "):\n" . $resp . "\n---\n", FILE_APPEND);

    $decoded = json_decode($resp, true);
    if (!is_array($decoded)) {
        return array();
    }
    foreach ($decoded as &$item) {
        if (is_array($item) && empty($item['userId']) && $guid !== '') {
            $item['userId'] = $guid;
        }
    }
    return $decoded;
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
