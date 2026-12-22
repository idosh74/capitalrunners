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

    if (strpos($t, 'swim') !== false || strpos($t, 'שחיי') !== false || strpos($t, 'שחיה') !== false) {
        return array('activity_type' => 'LAP_SWIMMING', 'suggested_id' => 14, 'default_heb_name' => 'שחייה - Apple Watch');
    }
    if (strpos($t, 'cross') !== false || strpos($t, 'hiit') !== false || strpos($t, 'highintensity') !== false || strpos($t, 'mixedcardio') !== false || strpos($t, 'קרוספיט') !== false) {
        return array('activity_type' => 'CROSSFIT', 'suggested_id' => 15, 'default_heb_name' => 'אימון קרוספיט - Apple Watch');
    }
    if (strpos($t, 'pilates') !== false || strpos($t, 'פילאטיס') !== false) {
        return array('activity_type' => 'PILATES', 'suggested_id' => 16, 'default_heb_name' => 'פילאטיס מכשירים - Apple Watch');
    }
    if (strpos($t, 'strength') !== false || strpos($t, 'core') !== false || strpos($t, 'functional') !== false || strpos($t, 'traditional') !== false || strpos($t, 'כוח') !== false || strpos($t, 'כח') !== false) {
        return array('activity_type' => 'STRENGTH_TRAINING', 'suggested_id' => 13, 'default_heb_name' => 'אימון כח - Apple Watch');
    }
    if (strpos($t, 'run') !== false || strpos($t, 'ריצ') !== false || strpos($t, 'track') !== false || strpos($t, 'trail') !== false || $t === '') {
        return array('activity_type' => 'RUNNING', 'suggested_id' => 1, 'default_heb_name' => 'ריצה - Apple Watch');
    }
    return array('activity_type' => 'OTHER', 'suggested_id' => 9, 'default_heb_name' => 'אימון - Apple Watch');
}

function parseAppleLocalizedTimestamp($rawDate) {
    $s = (string)$rawDate;
    // הסרת תווי כיווניות נסתרים של iOS ורווחים מיוחדים
    $s = str_replace(array(
        "\xE2\x80\x8E", "\xE2\x80\x8F",
        "\xE2\x80\xAA", "\xE2\x80\xAB", "\xE2\x80\xAC", "\xE2\x80\xAD", "\xE2\x80\xAE",
        "\xE2\x81\xA6", "\xE2\x81\xA7", "\xE2\x81\xA8", "\xE2\x81\xA9",
        "\xC2\xA0", "\xE2\x80\xAF"
    ), ' ', $s);
    $s = trim(preg_replace('/\s+/', ' ', $s));
    if ($s === '') {
        return false;
    }

    // 1. ISO 8601: YYYY-MM-DD[T ]HH:MM(:SS)
    if (preg_match('/(\d{4})-(\d{1,2})-(\d{1,2})[T\s]+(\d{1,2}):(\d{2})(?::(\d{2}))?/', $s, $mIso)) {
        return mktime((int)$mIso[4], (int)$mIso[5], isset($mIso[6]) ? (int)$mIso[6] : 0, (int)$mIso[2], (int)$mIso[3], (int)$mIso[1]);
    }

    $isPm = (bool)preg_match('/(?:PM|אחה"צ|אחה״צ|אחר הצהריים)/iu', $s);
    $isAm = (bool)preg_match('/(?:AM|לפנה"צ|לפנה״צ|לפני הצהריים)/iu', $s);

    $hh = 6;
    $mm = 0;
    $ss = 0;
    if (preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?/', $s, $mTime)) {
        $hh = (int)$mTime[1];
        $mm = (int)$mTime[2];
        $ss = isset($mTime[3]) ? (int)$mTime[3] : 0;
        if ($isPm && $hh < 12) {
            $hh += 12;
        } elseif ($isAm && $hh === 12) {
            $hh = 0;
        }
    }

    // 2. פורמט חודש עברי מ-iOS (למשל: "21 בדצמ׳ 2026 בשעה 18:05")
    $sNoQuotes = str_replace(array("'", "׳", "״", '"'), '', $s);
    $hebMonths = array(
        'ינואר' => 1, 'ינו' => 1,
        'פברואר' => 2, 'פבר' => 2,
        'מרץ' => 3, 'מרס' => 3,
        'אפריל' => 4, 'אפר' => 4,
        'מאי' => 5,
        'יוני' => 6, 'יונ' => 6,
        'יולי' => 7, 'יול' => 7,
        'אוגוסט' => 8, 'אוג' => 8,
        'ספטמבר' => 9, 'ספט' => 9,
        'אוקטובר' => 10, 'אוק' => 10,
        'נובמבר' => 11, 'נוב' => 11,
        'דצמבר' => 12, 'דצמ' => 12
    );
    foreach ($hebMonths as $hName => $mNum) {
        if (preg_match('/(\d{1,2})\s+ב?' . preg_quote($hName, '/') . '\s+(\d{4})/u', $sNoQuotes, $mHeb)) {
            return mktime($hh, $mm, $ss, $mNum, (int)$mHeb[1], (int)$mHeb[2]);
        }
    }

    // 3. פורמט מספרי dd.mm.yyyy או dd/mm/yyyy
    if (preg_match('/(\d{1,2})[.\/](\d{1,2})[.\/](\d{2,4})/', $s, $mNum)) {
        $d = (int)$mNum[1];
        $mo = (int)$mNum[2];
        $yr = (int)$mNum[3];
        if ($yr < 100) $yr += 2000;
        if ($mo > 12 && $d <= 12) {
            $tmp = $d; $d = $mo; $mo = $tmp;
        }
        return mktime($hh, $mm, $ss, $mo, $d, $yr);
    }

    $ts = strtotime($s);
    return ($ts !== false) ? $ts : false;
}

/**
 * זיהוי חכם של אימון הריצה מתוך דגימות מקובצות לפי דקה (Group By: Minute ב-Apple Shortcuts).
 * קיבוץ לפי דקה ב-Apple Health מונע ספירה כפולה של שעון + אייפון יחד,
 * והפונקציה מסננת החוצה צעדי הליכה יומיומיים ומשאירה רק את אימון הריצה עצמו.
 */
function extractWorkoutFromMinuteBuckets($rawKm, $rawTimes, $rawType = 'running') {
    $kmLines = is_array($rawKm) ? $rawKm : preg_split('/\r\n|\r|\n/', trim((string)$rawKm));
    $timeLines = is_array($rawTimes) ? $rawTimes : preg_split('/\r\n|\r|\n/', trim((string)$rawTimes));

    $bucketsByMin = array();
    $cnt = count($kmLines);
    for ($i = 0; $i < $cnt; $i++) {
        $valStr = trim((string)$kmLines[$i]);
        if ($valStr === '') continue;
        $num = (float)preg_replace('/[^0-9.]/', '', str_replace(',', '.', $valStr));
        if ($num <= 0) continue;
        // אם נשלח במטרים לדקה (למשל 185 מטר במקום 0.185 ק"מ)
        if ($num > 4.0) {
            $num = $num / 1000.0;
        }

        $ts = false;
        if (isset($timeLines[$i])) {
            $ts = parseAppleLocalizedTimestamp($timeLines[$i]);
        }
        if ($ts === false) {
            $ts = strtotime(date('Y-m-d') . ' 06:00:00') + ($i * 60);
        }
        // עיגול לדקה שלמה ומניעת כפילות על אותה דקה
        $minTs = (int)(floor($ts / 60) * 60);
        if (!isset($bucketsByMin[$minTs])) {
            $bucketsByMin[$minTs] = 0.0;
        }
        $bucketsByMin[$minTs] += $num;
    }

    if (empty($bucketsByMin)) {
        return null;
    }

    ksort($bucketsByMin);

    // דקות ריצה: קצב מהיר מ-8:42 דק'/ק"מ (>= 0.115 ק"מ בדקה)
    $runThresholdKm = 0.115;
    $maxGapSec = 360; // גישור על עצירות מים / רמזור / מנוחה בין אינטרוולים עד 6 דקות

    $coreMins = array();
    foreach ($bucketsByMin as $mts => $kmVal) {
        if ($kmVal >= $runThresholdKm) {
            $coreMins[] = $mts;
        }
    }

    $chosenStartTs = 0;
    $chosenEndTs = 0;
    $isRunSession = false;

    if (!empty($coreMins)) {
        // איחוד דקות הריצה למקטעי אימון רציפים
        $clusters = array();
        $curStart = $coreMins[0];
        $curEnd = $coreMins[0];
        for ($j = 1; $j < count($coreMins); $j++) {
            if (($coreMins[$j] - $curEnd) <= $maxGapSec) {
                $curEnd = $coreMins[$j];
            } else {
                $clusters[] = array($curStart, $curEnd);
                $curStart = $coreMins[$j];
                $curEnd = $coreMins[$j];
            }
        }
        $clusters[] = array($curStart, $curEnd);

        // בחירת אימון הריצה האחרון ביום שעובר לפחות 0.5 ק"מ
        for ($c = count($clusters) - 1; $c >= 0; $c--) {
            $cs = $clusters[$c][0];
            $ce = $clusters[$c][1];
            // צירוף דקת פתיחה ודקת סיום חלקיות אם צמודות לאימון
            if (isset($bucketsByMin[$cs - 60]) && $bucketsByMin[$cs - 60] >= 0.015) {
                $cs -= 60;
            }
            if (isset($bucketsByMin[$ce + 60]) && $bucketsByMin[$ce + 60] >= 0.015) {
                $ce += 60;
            }

            $sumKm = 0.0;
            foreach ($bucketsByMin as $mts => $kmVal) {
                if ($mts >= $cs && $mts <= $ce) {
                    $sumKm += $kmVal;
                }
            }
            if ($sumKm >= 0.5) {
                $chosenStartTs = $cs;
                $chosenEndTs = $ce;
                $isRunSession = true;
                break;
            }
        }
    }

    // גיבוי: אם לא זוהתה ריצה היום, אך בוצעה הליכה רציפה משמעותית (>= 0.8 ק"מ ברצף)
    if ($chosenStartTs === 0) {
        $allMins = array_keys($bucketsByMin);
        $clusters = array();
        $curStart = $allMins[0];
        $curEnd = $allMins[0];
        for ($j = 1; $j < count($allMins); $j++) {
            if (($allMins[$j] - $curEnd) <= 240) {
                $curEnd = $allMins[$j];
            } else {
                $clusters[] = array($curStart, $curEnd);
                $curStart = $allMins[$j];
                $curEnd = $allMins[$j];
            }
        }
        $clusters[] = array($curStart, $curEnd);

        for ($c = count($clusters) - 1; $c >= 0; $c--) {
            $cs = $clusters[$c][0];
            $ce = $clusters[$c][1];
            $sumKm = 0.0;
            foreach ($bucketsByMin as $mts => $kmVal) {
                if ($mts >= $cs && $mts <= $ce) {
                    $sumKm += $kmVal;
                }
            }
            if ($sumKm >= 0.8) {
                $chosenStartTs = $cs;
                $chosenEndTs = $ce;
                break;
            }
        }
    }

    if ($chosenStartTs === 0) {
        return null;
    }

    $sessionBuckets = array();
    $coreSpeeds = array();
    $totalKm = 0.0;
    foreach ($bucketsByMin as $mts => $kmVal) {
        if ($mts >= $chosenStartTs && $mts <= $chosenEndTs) {
            $sessionBuckets[$mts] = $kmVal;
            $totalKm += $kmVal;
            if ($kmVal >= $runThresholdKm) {
                $coreSpeeds[] = $kmVal;
            }
        }
    }

    sort($coreSpeeds);
    $refKmPerMin = !empty($coreSpeeds)
        ? $coreSpeeds[(int)floor(count($coreSpeeds) / 2)]
        : max(0.08, $totalKm / max(1, count($sessionBuckets)));

    // חישוב זמן ריצה נטו בשניות (כולל חישוב יחסי לדקה הראשונה והאחרונה החלקיות)
    $sessionKeys = array_keys($sessionBuckets);
    $firstKey = $sessionKeys[0];
    $lastKey = $sessionKeys[count($sessionKeys) - 1];
    $durationSec = 0;

    foreach ($sessionBuckets as $mts => $kmVal) {
        if (($mts === $firstKey || $mts === $lastKey) && count($sessionBuckets) > 1 && $kmVal < ($refKmPerMin * 0.85)) {
            $partSec = (int)round(($kmVal / $refKmPerMin) * 60);
            $durationSec += max(5, min(60, $partSec));
        } elseif ($kmVal >= 0.015) {
            $durationSec += 60;
        }
    }

    $typeInfo = mapAppleWorkoutType($rawType);
    $startLocalStr = date('Y-m-d H:i:s', $chosenStartTs);
    $actHash = substr(md5(date('Y-m-d H:i', $chosenStartTs) . '_' . round($totalKm, 1)), 0, 16);

    return array(
        'garmin_activity_id'    => 'apple_min_' . $actHash,
        'activity_type'         => $typeInfo['activity_type'],
        'suggested_run_type_id' => $typeInfo['suggested_id'],
        'activity_name'         => $isRunSession ? $typeInfo['default_heb_name'] : 'הליכה / אימון - Apple Watch',
        'start_time_local'      => $startLocalStr,
        'distance_km'           => round($totalKm, 3),
        'duration_sec'          => max(60, $durationSec),
        'avg_hr'                => 0,
        'max_hr'                => 0,
        'elevation_m'           => 0,
        'laps_summary'          => ''
    );
}

function parseFlexibleDurationSec($val, $unitHint = '') {
    if (is_array($val)) {
        $u = isset($val['units']) ? strtolower((string)$val['units']) : '';
        $q = isset($val['qty']) ? (float)$val['qty'] : 0;
        return parseFlexibleDurationSec($q, $u);
    }
    $str = trim((string)$val);
    if ($str === '') return 0;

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

    if ($isSwim && $num >= 25) {
        return round($num / 1000.0, 3);
    }
    if (!$isSwim && $num >= 350) {
        return round($num / 1000.0, 3);
    }
    return round($num, 3);
}

function parseFlexibleStartTime($rawDate) {
    $ts = parseAppleLocalizedTimestamp($rawDate);
    if ($ts !== false) {
        return date('Y-m-d H:i:s', $ts);
    }
    return date('Y-m-d H:i:s');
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
    // מסלול 1: קליטת דגימות דקה מ-Apple Shortcuts (קיבוץ לפי: דקה)
    if (isset($w['minute_km']) && $w['minute_km'] !== '') {
        $rawType = !empty($w['type']) ? $w['type'] : 'running';
        $fromBuckets = extractWorkoutFromMinuteBuckets(
            $w['minute_km'],
            isset($w['minute_times']) ? $w['minute_times'] : '',
            $rawType
        );
        if ($fromBuckets !== null) {
            return $fromBuckets;
        }
        return array(
            'garmin_activity_id' => '',
            'distance_km' => 0,
            'duration_sec' => 0
        );
    }

    // מסלול 2: אובייקט אימון ישיר / Health Auto Export
    $rawType = '';
    foreach (array('type', 'workout_type', 'activity_type', 'name', 'workoutActivityType') as $tk) {
        if (!empty($w[$tk]) && is_string($w[$tk])) {
            $rawType = $w[$tk];
            break;
        }
    }
    $typeInfo = mapAppleWorkoutType($rawType);
    $isSwim = ($typeInfo['suggested_id'] === 14);

    $startRaw = '';
    foreach (array('start_time', 'start', 'startDate', 'date', 'run_date') as $dk) {
        if (!empty($w[$dk])) {
            $startRaw = $w[$dk];
            break;
        }
    }
    if (is_string($startRaw) && strpos($startRaw, "\n") !== false) {
        $firstLines = preg_split('/\r\n|\r|\n/', trim($startRaw));
        $startRaw = $firstLines[0];
    }
    $startTimeLocal = parseFlexibleStartTime($startRaw);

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
            $ptMax = isset($hrPt['Max']) ? (float)$hrPt['Max'] : (isset($hrPt['max']) ? (float)$hrPt['max'] : $ptAvg);
            if ($ptAvg > 0) {
                $hrSum += $ptAvg;
                $hrCnt++;
            }
            if ($ptMax > $maxHr) {
                $maxHr = (int)round($ptMax);
            }
        }
        if ($avgHr <= 0 && $hrCnt > 0) {
            $avgHr = (int)round($hrSum / $hrCnt);
        }
    }

    $elevM = 0;
    foreach (array('elevation_m', 'elevation', 'elevationAscended', 'elevationUp', 'totalElevationGain') as $ek) {
        if (!empty($w[$ek])) {
            $val = extractMetricQty($w[$ek]);
            if (is_array($w[$ek]) && isset($w[$ek]['units']) && stripos($w[$ek]['units'], 'ft') !== false) {
                $val = $val * 0.3048;
            }
            $elevM = (int)round($val);
            if ($elevM > 0) break;
        }
    }

    $customTitle = !empty($w['title']) ? trim((string)$w['title']) : (!empty($w['activity_name']) ? trim((string)$w['activity_name']) : $typeInfo['default_heb_name']);
    $lapsSummary = !empty($w['laps_summary']) ? trim((string)$w['laps_summary']) : (!empty($w['notes']) ? trim((string)$w['notes']) : '');

    $extId = '';
    foreach (array('id', 'uuid', 'workout_id') as $idk) {
        if (!empty($w[$idk])) {
            $extId = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$w[$idk]);
            break;
        }
    }
    if ($extId === '') {
        $extId = substr(md5($startTimeLocal . '_' . round($distKm, 2) . '_' . $durationSec), 0, 18);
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
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensureAppleAndPendingTables($conn);

    $stAuth = $conn->prepare("SELECT runner_id, is_active FROM tl_apple_watch_connections WHERE webhook_token = :tok LIMIT 1");
    $stAuth->execute(array(':tok' => $token));
    $connRow = $stAuth->fetch(PDO::FETCH_ASSOC);

    if (!$connRow || (int)$connRow['is_active'] !== 1) {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'error' => 'Apple Watch connection is inactive or token revoked'));
        exit;
    }

    $runnerId = (int)$connRow['runner_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET['distance']) && empty($_GET['duration']) && empty($_GET['minute_km'])) {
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
        $payload = !empty($_POST) ? $_POST : $_GET;
    }

    $rawWorkouts = array();
    if (isset($payload['data']['workouts']) && is_array($payload['data']['workouts'])) {
        $rawWorkouts = $payload['data']['workouts'];
    } elseif (isset($payload['workouts']) && is_array($payload['workouts'])) {
        $rawWorkouts = $payload['workouts'];
    } elseif (isset($payload[0]) && is_array($payload[0])) {
        $rawWorkouts = $payload;
    } elseif (!empty($payload)) {
        $rawWorkouts = array($payload);
    }

    $inserted = 0;
    $skipped = 0;

    $stCheckDup = $conn->prepare("
        SELECT id FROM tl_garmin_pending_workouts
        WHERE runner_id = :rid AND garmin_activity_id = :aid
        LIMIT 1
    ");

    $stInsert = $conn->prepare("
        INSERT INTO tl_garmin_pending_workouts
            (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
             start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status)
        VALUES
            (:rid, :aid, :atype, :stype, :aname, :stime, :dist, :dur, :ahr, :mhr, :elev, :laps, 'pending')
    ");

    foreach ($rawWorkouts as $rw) {
        if (!is_array($rw)) continue;
        $norm = normalizeWorkoutItem($rw);

        if (empty($norm['garmin_activity_id']) || ($norm['distance_km'] <= 0 && $norm['duration_sec'] <= 0)) {
            $skipped++;
            continue;
        }

        $stCheckDup->execute(array(':rid' => $runnerId, ':aid' => $norm['garmin_activity_id']));
        if ($stCheckDup->fetch(PDO::FETCH_ASSOC)) {
            $skipped++;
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

    if ($inserted > 0) {
        $conn->prepare("UPDATE tl_apple_watch_connections SET last_sync_at = NOW() WHERE runner_id = :rid")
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
