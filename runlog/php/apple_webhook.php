<?php
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

require_once 'constants.php';
require_once 'utils.php';
require_once 'DBLogger.php';
if (file_exists(__DIR__ . '/garmin_config.php')) {
    require_once 'garmin_config.php';
}

header('Content-Type: application/json; charset=utf-8');

function ensureAppleAndPendingTables($conn) {
    if (function_exists('ensureGarminTables')) {
        ensureGarminTables($conn);
    } else {
        $conn->exec("CREATE TABLE IF NOT EXISTS tl_garmin_pending_workouts (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            runner_id INT NOT NULL,
            garmin_activity_id VARCHAR(128) NOT NULL,
            activity_type VARCHAR(64) NOT NULL DEFAULT 'RUNNING',
            suggested_run_type_id INT NOT NULL DEFAULT 1,
            activity_name VARCHAR(255) NOT NULL DEFAULT '',
            start_time_local DATETIME NOT NULL,
            distance_km DECIMAL(8,3) NOT NULL DEFAULT 0,
            duration_sec INT NOT NULL DEFAULT 0,
            avg_hr INT NOT NULL DEFAULT 0,
            max_hr INT NOT NULL DEFAULT 0,
            elevation_m INT NOT NULL DEFAULT 0,
            laps_summary TEXT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_gpw_runner_status (runner_id, status),
            INDEX idx_gpw_act (garmin_activity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
    }

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_apple_watch_connections (
        runner_id INT NOT NULL PRIMARY KEY,
        webhook_token VARCHAR(80) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        connected_at DATETIME NOT NULL,
        last_sync_at DATETIME NULL,
        UNIQUE INDEX idx_aw_token (webhook_token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function extractIncomingToken() {
    if (!empty($_GET['token'])) {
        return trim((string)$_GET['token']);
    }
    if (!empty($_POST['token'])) {
        return trim((string)$_POST['token']);
    }
    $headers = function_exists('getallheaders') ? getallheaders() : array();
    foreach ($headers as $k => $v) {
        $lk = strtolower($k);
        if ($lk === 'x-apple-token' || $lk === 'x-webhook-token') {
            return trim((string)$v);
        }
        if ($lk === 'authorization' && preg_match('/Bearer\s+([A-Za-z0-9_\-]+)/i', $v, $m)) {
            return trim($m[1]);
        }
    }
    if (!empty($_SERVER['HTTP_AUTHORIZATION']) && preg_match('/Bearer\s+([A-Za-z0-9_\-]+)/i', $_SERVER['HTTP_AUTHORIZATION'], $m2)) {
        return trim($m2[1]);
    }
    return '';
}

function mapAppleWorkoutType($rawType) {
    $t = strtolower(trim((string)$rawType));
    $t = str_replace(array('hkworkoutactivitytype', '_', '-', ' '), '', $t);

    // שחייה -> סוג 14 במערכת רצי הבירה
    if (strpos($t, 'swim') !== false || strpos($t, 'שחיי') !== false || strpos($t, 'שחיה') !== false) {
        return array('activity_type' => 'LAP_SWIMMING', 'suggested_id' => 14, 'default_heb_name' => 'שחייה - Apple Watch');
    }
    // קרוספיט / HIIT -> סוג 15
    if (strpos($t, 'cross') !== false || strpos($t, 'hiit') !== false || strpos($t, 'highintensity') !== false || strpos($t, 'mixedcardio') !== false || strpos($t, 'קרוספיט') !== false) {
        return array('activity_type' => 'CROSSFIT', 'suggested_id' => 15, 'default_heb_name' => 'אימון קרוספיט - Apple Watch');
    }
    // כח / משקולות -> סוג 13
    if (strpos($t, 'strength') !== false || strpos($t, 'core') !== false || strpos($t, 'functional') !== false || strpos($t, 'traditional') !== false || strpos($t, 'כוח') !== false || strpos($t, 'כח') !== false) {
        return array('activity_type' => 'STRENGTH_TRAINING', 'suggested_id' => 13, 'default_heb_name' => 'אימון כח - Apple Watch');
    }
    // ריצה -> סוג 1 (ריצה קלה כברירת מחדל לבחירת המשתמש בחלון האישור)
    if (strpos($t, 'run') !== false || strpos($t, 'ריצ') !== false || strpos($t, 'track') !== false || strpos($t, 'trail') !== false || $t === '') {
        return array('activity_type' => 'RUNNING', 'suggested_id' => 1, 'default_heb_name' => 'ריצה - Apple Watch');
    }
    // ענפי ספורט אחרים -> סוג 9
    return array('activity_type' => 'OTHER', 'suggested_id' => 9, 'default_heb_name' => 'אימון - Apple Watch');
}

function parseFlexibleDurationSec($val, $unitHint = '') {
    if (is_array($val)) {
        $u = isset($val['units']) ? strtolower((string)$val['units']) : '';
        $q = isset($val['qty']) ? (float)$val['qty'] : 0;
        return parseFlexibleDurationSec($q, $u);
    }
    $str = trim((string)$val);
    if ($str === '') return 0;

    // פורמט HH:MM:SS או MM:SS (נפוץ ב-Apple Shortcuts)
    if (preg_match('/^(\d+):([0-5]?\d):([0-5]?\d)$/', $str, $m3)) {
        return ((int)$m3[1] * 3600) + ((int)$m3[2] * 60) + (int)$m3[3];
    }
    if (preg_match('/^(\d+):([0-5]?\d)$/', $str, $m2)) {
        return ((int)$m2[1] * 60) + (int)$m2[2];
    }

    $num = (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', $str));
    $u = strtolower(trim($unitHint));
    if (strpos($u, 'hr') !== false || strpos($u, 'hour') !== false) {
        return (int)round($num * 3600);
    }
    if ($u === 'min' || strpos($u, 'minute') !== false || strpos($str, 'דק') !== false) {
        return (int)round($num * 60);
    }
    return (int)round($num);
}

function parseFlexibleDistanceKm($val, $unitHint = '', $isSwim = false) {
    if (is_array($val)) {
        $u = isset($val['units']) ? strtolower((string)$val['units']) : '';
        $q = isset($val['qty']) ? (float)$val['qty'] : 0;
        return parseFlexibleDistanceKm($q, $u, $isSwim);
    }
    $rawStr = trim((string)$val);
    if ($rawStr === '') return 0.0;

    $u = strtolower(trim($unitHint));
    if ($u === '') {
        if (stripos($rawStr, 'mi') !== false) $u = 'mi';
        elseif (stripos($rawStr, 'km') !== false || strpos($rawStr, 'ק"מ') !== false || strpos($rawStr, 'ק״מ') !== false) $u = 'km';
        elseif (preg_match('/\b(m|meter|meters)\b/i', $rawStr) || strpos($rawStr, 'מטר') !== false) $u = 'm';
    }

    $num = (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', $rawStr));
    if ($num <= 0) return 0.0;

    if ($u === 'mi' || strpos($u, 'mile') !== false) {
        return round($num * 1.60934, 3);
    }
    if ($u === 'm' || strpos($u, 'meter') !== false || strpos($u, 'מטר') !== false) {
        return round($num / 1000.0, 3);
    }
    if ($u === 'km' || strpos($u, 'kilometer') !== false) {
        return round($num, 3);
    }

    // זיהוי אוטומטי אם לא נשלחה יחידה: אם בשחייה נשלח 1500 או בריצה נשלח 10250 -> אלו מטרים
    if ($isSwim && $num >= 25) {
        return round($num / 1000.0, 3);
    }
    if (!$isSwim && $num >= 350) {
        return round($num / 1000.0, 3);
    }
    return round($num, 3);
}

function parseFlexibleStartTime($rawDate) {
    $s = trim((string)$rawDate);
    if ($s === '') {
        return date('Y-m-d H:i:s');
    }
    $ts = strtotime($s);
    if ($ts === false) {
        // טיפול בתאריך עברי dd/mm/yyyy hh:mm מ-Shortcuts בעברית
        if (preg_match('/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{2,4})(?:\s+(\d{1,2}:\d{2}(?::\d{2})?))?/', $s, $m)) {
            $yr = strlen($m[3]) === 2 ? ('20' . $m[3]) : $m[3];
            $tm = !empty($m[4]) ? $m[4] : '06:00:00';
            if (strlen($tm) === 5) $tm .= ':00';
            return sprintf('%04d-%02d-%02d %s', (int)$yr, (int)$m[2], (int)$m[1], $tm);
        }
        return date('Y-m-d H:i:s');
    }
    return date('Y-m-d H:i:s', $ts);
}

function extractMetricQty($field) {
    if (is_array($field)) {
        if (isset($field['qty'])) return (float)$field['qty'];
        if (isset($field['avg'])) return (float)$field['avg'];
        if (isset($field['max'])) return (float)$field['max'];
        if (isset($field['value'])) return (float)$field['value'];
        return 0.0;
    }
    return (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', (string)$field));
}

function normalizeWorkoutItem($w) {
    $rawType = '';
    foreach (array('type', 'workout_type', 'activity_type', 'name', 'workoutActivityType') as $tk) {
        if (!empty($w[$tk]) && is_string($w[$tk])) {
            $rawType = $w[$tk];
            break;
        }
    }
    $typeInfo = mapAppleWorkoutType($rawType);
    $isSwim = ($typeInfo['suggested_id'] === 14);

    // זמן התחלה
    $startRaw = '';
    foreach (array('start_time', 'start', 'startDate', 'date', 'run_date') as $dk) {
        if (!empty($w[$dk])) {
            $startRaw = $w[$dk];
            break;
        }
    }
    $startTimeLocal = parseFlexibleStartTime($startRaw);

    // משך האימון בשניות (ובדיקת הפרש start->end אם לא נשלח duration)
    $durationSec = 0;
    $durUnit = isset($w['duration_unit']) ? $w['duration_unit'] : '';
    foreach (array('duration_sec', 'duration', 'totalTime', 'moving_time') as $durK) {
        if (isset($w[$durK]) && $w[$durK] !== '') {
            $durationSec = parseFlexibleDurationSec($w[$durK], $durUnit);
            if ($durationSec > 0) break;
        }
    }
    if ($durationSec <= 0 && !empty($w['start']) && !empty($w['end'])) {
        $t1 = strtotime($w['start']);
        $t2 = strtotime($w['end']);
        if ($t1 && $t2 && $t2 > $t1) {
            $durationSec = (int)($t2 - $t1);
        }
    }

    // מרחק בק״מ
    $distKm = 0.0;
    $distUnit = isset($w['distance_unit']) ? $w['distance_unit'] : '';
    foreach (array('distance_km', 'distance', 'totalDistance') as $distK) {
        if (isset($w[$distK]) && $w[$distK] !== '') {
            $distKm = parseFlexibleDistanceKm($w[$distK], $distUnit, $isSwim);
            if ($distKm > 0) break;
        }
    }
    if ($distKm <= 0 && isset($w['distance_m'])) {
        $distKm = parseFlexibleDistanceKm($w['distance_m'], 'm', $isSwim);
    }

    // דופק ממוצע ומקסימלי (כולל תמיכה במבנה של Health Auto Export: heartRateData / avgHeartRate / heartRate)
    $avgHr = 0;
    $maxHr = 0;
    foreach (array('avg_hr', 'avgHeartRate', 'average_heart_rate', 'pulse') as $ahk) {
        if (!empty($w[$ahk])) {
            $avgHr = (int)round(extractMetricQty($w[$ahk]));
            if ($avgHr > 0) break;
        }
    }
    foreach (array('max_hr', 'maxHeartRate', 'max_heart_rate', 'max_pulse') as $mhk) {
        if (!empty($w[$mhk])) {
            $maxHr = (int)round(extractMetricQty($w[$mhk]));
            if ($maxHr > 0) break;
        }
    }
    if (isset($w['heartRate']) && is_array($w['heartRate'])) {
        if ($avgHr <= 0 && isset($w['heartRate']['avg'])) $avgHr = (int)round(extractMetricQty($w['heartRate']['avg']));
        if ($maxHr <= 0 && isset($w['heartRate']['max'])) $maxHr = (int)round(extractMetricQty($w['heartRate']['max']));
    }
    if (($avgHr <= 0 || $maxHr <= 0) && !empty($w['heartRateData']) && is_array($w['heartRateData'])) {
        $hrSum = 0.0;
        $hrCnt = 0;
        foreach ($w['heartRateData'] as $hrPt) {
            $ptAvg = isset($hrPt['Avg']) ? (float)$hrPt['Avg'] : (isset($hrPt['avg']) ? (float)$hrPt['avg'] : (isset($hrPt['qty']) ? (float)$hrPt['qty'] : 0));
            $ptMax = isset($hrPt['Max']) ? (float)$hrPt['Max'] : (isset($hrPt['max']) ? (float)$hrPt['max'] :$ptAvg);
            if ($ptAvg > 0) {
                $hrSum +=$ptAvg;
                $hrCnt++;
            }
            if ($ptMax >$maxHr) {
                $maxHr = (int)round($ptMax);
            }
        }
        if ($avgHr <= 0 && $hrCnt > 0) {$avgHr = (int)round($hrSum / $hrCnt);
        }
    }

    // טיפוס מצטבר במטרים
    $elevM = 0;
    foreach (array('elevation_m', 'elevation', 'elevationAscended', 'elevationUp', 'totalElevationGain') as $ek) {
        if (!empty($w[$ek])) {$val = extractMetricQty($w[$ek]);
            if (is_array($w[$ek]) && isset($w[$ek]['units']) && stripos($w[$ek]['units'], 'ft') !== false) {
                $val =$val * 0.3048;
            }
            $elevM = (int)round($val);
            if ($elevM > 0) break;
        }
    }

    // כותרת וסיכום הקפות (אם נשלחו)
    $customTitle = !empty($w['title']) ? trim((string)$w['title']) : (!empty($w['activity_name']) ? trim((string)$w['activity_name']) : $typeInfo['default_heb_name']);$lapsSummary = !empty($w['laps_summary']) ? trim((string)$w['laps_summary']) : (!empty($w['notes']) ? trim((string)$w['notes']) : '');

    // מזהה ייחודי למניעת כפילויות באותו אימון
    $extId = '';
    foreach (array('id', 'uuid', 'workout_id') as $idk) {
        if (!empty($w[$idk])) {$extId = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$w[$idk]);
            break;
        }
    }
    if ($extId === '') {
        $extId = substr(md5($startTimeLocal . '_' . round($distKm, 2) . '_' .$durationSec), 0, 18);
    }
    $activityId = 'apple_' . substr($extId, 0, 96);

    return array(
        'garmin_activity_id'    => $activityId,
        'activity_type'         => $typeInfo['activity_type'],
        'suggested_run_type_id' => $typeInfo['suggested_id'],
        'activity_name'         => $customTitle,
        'start_time_local'      => $startTimeLocal,
        'distance_km'           => $distKm,
        'duration_sec'          => $durationSec,
        'avg_hr'                => $avgHr,
        'max_hr'                => $maxHr,
        'elevation_m'           => $elevM,
        'laps_summary'          => $lapsSummary
    );
}

try {
    $token = extractIncomingToken();
    if ($token === '' || strlen($token) < 16) {
        http_response_code(401);
        echo json_encode(array('ok' => false, 'error' => 'Missing or invalid Apple Watch sync token'));
        exit;
    }

    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);$conn->exec("SET NAMES utf8");
    ensureAppleAndPendingTables($conn);

    $stAuth =$conn->prepare("SELECT runner_id, is_active FROM tl_apple_watch_connections WHERE webhook_token = :tok LIMIT 1");
    $stAuth->execute(array(':tok' =>$token));
    $connRow =$stAuth->fetch(PDO::FETCH_ASSOC);

    if (!$connRow || (int)$connRow['is_active'] !== 1) {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'error' => 'Apple Watch connection is inactive or token revoked'));
        exit;
    }

    $runnerId = (int)$connRow['runner_id'];

    // בדיקת חיבור מהירה בדפדפן (GET) כדי שהמתאמן יוכל לוודא שהקישור שלו תקין
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET['distance']) && empty($_GET['duration'])) {
        echo json_encode(array(
            'ok' => true,
            'message' => 'Apple Watch webhook is active and ready to receive workouts from Apple Fitness.',
            'runner_id' => $runnerId
        ));
        exit;
    }

    $rawBody = file_get_contents('php://input');
    $payload = json_decode($rawBody, true);
    if (!is_array($payload)) {
        $payload = !empty($_POST) ? $_POST :$_GET;
    }

    // חילוץ רשימת האימונים מתוך JSON ישיר (Shortcuts) או מתוך מבנה Health Auto Export (data.workouts)
    $rawWorkouts = array();
    if (isset($payload['data']['workouts']) && is_array($payload['data']['workouts'])) {
        $rawWorkouts =$payload['data']['workouts'];
    } elseif (isset($payload['workouts']) && is_array($payload['workouts'])) {
        $rawWorkouts =$payload['workouts'];
    } elseif (isset($payload[0]) && is_array($payload[0])) {
        $rawWorkouts =$payload;
    } elseif (!empty($payload)) {
        $rawWorkouts = array($payload);
    }

    $inserted = 0;
    $skipped = 0;

    $stCheckDup =$conn->prepare("
        SELECT id FROM tl_garmin_pending_workouts
        WHERE runner_id = :rid AND garmin_activity_id = :aid
        LIMIT 1
    ");

    $stInsert =$conn->prepare("
        INSERT INTO tl_garmin_pending_workouts
            (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
             start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status)
        VALUES
            (:rid, :aid, :atype, :stype, :aname, :stime, :dist, :dur, :ahr, :mhr, :elev, :laps, 'pending')
    ");

    foreach ($rawWorkouts as$rw) {
        if (!is_array($rw)) continue;
        $norm = normalizeWorkoutItem($rw);

        // דילוג על קריאה ריקה ללא מרחק וללא זמן
        if ($norm['distance_km'] <= 0 && $norm['duration_sec'] <= 0) {$skipped++;
            continue;
        }

        $stCheckDup->execute(array(':rid' => $runnerId, ':aid' =>$norm['garmin_activity_id']));
        if ($stCheckDup->fetch(PDO::FETCH_ASSOC)) {$skipped++;
            continue;
        }

        $stInsert->execute(array(
            ':rid'   => $runnerId,
            ':aid'   => $norm['garmin_activity_id'],
            ':atype' => $norm['activity_type'],
            ':stype' => $norm['suggested_run_type_id'],
            ':aname' => $norm['activity_name'],
            ':stime' => $norm['start_time_local'],
            ':dist'  => $norm['distance_km'],
            ':dur'   => $norm['duration_sec'],
            ':ahr'   => $norm['avg_hr'],
            ':mhr'   => $norm['max_hr'],
            ':elev'  => $norm['elevation_m'],
            ':laps'  => $norm['laps_summary']
        ));
        $inserted++;
    }

    if ($inserted > 0) {$conn->prepare("UPDATE tl_apple_watch_connections SET last_sync_at = NOW() WHERE runner_id = :rid")
             ->execute(array(':rid' => $runnerId));
    }

    echo json_encode(array(
        'ok' => true,
        'inserted' => $inserted,
        'skipped_duplicates_or_empty' => $skipped
    ));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
}
