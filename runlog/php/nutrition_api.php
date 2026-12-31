<?php
/**
 * API למחשבון תזונה וקלוריות לרצים — מועדון רצי הבירה (cp-runners.com)
 * נתיב בשרת: public_html/runlog/php/nutrition_api.php
 *
 * תומך ב:
 * - שמירת זהות אוטומטית לחברי מועדון מחוברים ל-RunLog (r_{runner_id}) + אורחים מהעמוד הראשי (g_{uuid} עם מיזוג בהתחברות)
 * - סנכרון אוטומטי של ריצות ואימוני היום והשבוע מטבלת tl_events ביומן!
 * - מעקב משקל ושקילות לאורך זמן (ממוצע נע 7 ימים) + מנוע המלצות ייעודי לרצים
 * - ניתוח צילום ארוחה / טקסט מורכב ב-Gemini AI לחברי מועדון מחוברים בלבד עם מכסה של 30 ליום ונפילה רכה
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/nutrition_config.php')) {
    require_once __DIR__ . '/nutrition_config.php';
}
if (file_exists(__DIR__ . '/nutrition_auth_helper.php')) {
    require_once __DIR__ . '/nutrition_auth_helper.php';
}

// חיבור למסד הנתונים וניסיון עדין לטעינת סשן המשתמש של RunLog (ללא חסימת אורחים מהעמוד הראשי!)
if (file_exists(__DIR__ . '/db_secure_connect.php')) {
    require_once __DIR__ . '/db_secure_connect.php';
}
if (!function_exists('rlGetPdoConnection') && file_exists(__DIR__ . '/utils.php')) {
    require_once __DIR__ . '/utils.php';
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function nutRespond($ok, $data = array(), $errMessage = '', $errCode = '') {
    echo json_encode(array(
        'ok'         => (bool)$ok,
        'error'      => (string)$errMessage,
        'error_code' => (string)$errCode,
        'data'       => $data
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nutGetConnection() {
    if (function_exists('rlGetPdoConnection')) {
        return rlGetPdoConnection();
    }
    if (function_exists('getConnection')) {
        return getConnection();
    }
    throw new Exception('חיבור למסד הנתונים אינו זמין כרגע.');
}

function nutEncode4Byte($str) {
    if (!is_string($str) || $str === '') return (string)$str;
    return preg_replace_callback('/[\xF0-\xF7][\x80-\xBF]{3}/', function ($m) {
        return '[[U8:' . bin2hex($m[0]) . ']]';
    }, $str);
}

function nutDecode4Byte($str) {
    if (!is_string($str) || strpos($str, '[[U8:') === false) return (string)$str;
    return preg_replace_callback('/\[\[U8:([0-9a-fA-F]{8})\]\]/', function ($m) {
        $b = @hex2bin($m[1]);
        return ($b !== false) ? $b : '';
    }, $str);
}

function nutTableExists($conn, $tableName) {
    try {
        $st = $conn->query("SHOW TABLES LIKE " . $conn->quote($tableName));
        return ($st && $st->fetchColumn() !== false);
    } catch (Exception $e) {
        return false;
    }
}

function nutGetColumns($conn, $tableName) {
    $cols = array();
    try {
        $st = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tableName) . "`");
        while ($st && ($r = $st->fetch(PDO::FETCH_ASSOC))) {
            $cols[$r['Field']] = true;
        }
    } catch (Exception $e) {}
    return $cols;
}

/**
 * זיהוי משתמש מחובר ל-RunLog (בלי לזרוק 403 לאורחים כדי שהעמוד יהיה פתוח לכולם!)
 */
function nutDetectLoggedRunner($conn) {
    if (function_exists('nutResolveRunnerSession')) {
        return nutResolveRunnerSession($conn);
    }
    return array('is_member' => false, 'runner_id' => 0, 'member_name' => '', 'age' => 0, 'weight' => 0);
}

function nutResolveOwnerKey($conn, &$runnerMeta, $reqBody = array()) {
    $guestToken = '';
    if (!empty($reqBody['guest_token']) && preg_match('/^[a-zA-Z0-9_\-]{16,64}$/', (string)$reqBody['guest_token'])) {
        $guestToken = (string)$reqBody['guest_token'];
    } elseif (!empty($_COOKIE['cpr_nut_guest']) && preg_match('/^[a-zA-Z0-9_\-]{16,64}$/', (string)$_COOKIE['cpr_nut_guest'])) {
        $guestToken = (string)$_COOKIE['cpr_nut_guest'];
    }

    if ($runnerMeta['is_member'] && $runnerMeta['runner_id'] > 0) {
        $memberKey = 'r_' . (int)$runnerMeta['runner_id'];
        // אם האורח השתמש בכלי לפני שהתחבר ועכשיו התחבר ליומן — נמזג אוטומטית את הנתונים שלו לחשבון המתאמן אם החשבון עדיין ריק!
        if ($guestToken !== '') {
            $guestKey = 'g_' . $guestToken;
            nutMergeGuestIntoMemberIfEmpty($conn, $guestKey, $memberKey);
        }
        return $memberKey;
    }

    if ($guestToken === '') {
        $bytes = function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16);
        $guestToken = bin2hex($bytes);
    }
    @setcookie('cpr_nut_guest', $guestToken, time() + (365 * 86400), '/');
    $runnerMeta['guest_token'] = $guestToken;
    return 'g_' . $guestToken;
}

function nutEnsureTables($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_profiles (
        owner_key VARCHAR(64) NOT NULL PRIMARY KEY,
        runner_id INT NOT NULL DEFAULT 0,
        profile_name VARCHAR(100) NOT NULL DEFAULT '',
        sex VARCHAR(10) NOT NULL DEFAULT 'male',
        age INT NOT NULL DEFAULT 35,
        weight_kg DECIMAL(5,1) NOT NULL DEFAULT 72.0,
        target_weight_kg DECIMAL(5,1) NULL DEFAULT NULL,
        height_cm DECIMAL(5,1) NOT NULL DEFAULT 174.0,
        goal_mode VARCHAR(20) NOT NULL DEFAULT 'maintain',
        daily_target INT NOT NULL DEFAULT 2200,
        base_burn INT NOT NULL DEFAULT 1700,
        breakfast_budget INT NOT NULL DEFAULT 600,
        morning_snack_budget INT NOT NULL DEFAULT 130,
        lunch_budget INT NOT NULL DEFAULT 640,
        afternoon_snack_budget INT NOT NULL DEFAULT 130,
        dinner_budget INT NOT NULL DEFAULT 570,
        night_snack_budget INT NOT NULL DEFAULT 130,
        steps_goal INT NOT NULL DEFAULT 10000,
        auto_adjust_workouts TINYINT(1) NOT NULL DEFAULT 1,
        onboarded TINYINT(1) NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_nut_runner (runner_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_entries (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        owner_key VARCHAR(64) NOT NULL,
        log_date DATE NOT NULL,
        meal VARCHAR(24) NOT NULL,
        food_name VARCHAR(180) NOT NULL,
        quantity DECIMAL(9,2) NOT NULL DEFAULT 1,
        unit VARCHAR(12) NOT NULL DEFAULT 'g',
        unit_label VARCHAR(48) NULL DEFAULT NULL,
        basis_kcal DECIMAL(9,2) NOT NULL DEFAULT 0,
        basis_protein DECIMAL(8,2) NULL DEFAULT NULL,
        basis_carbs DECIMAL(8,2) NULL DEFAULT NULL,
        basis_fat DECIMAL(8,2) NULL DEFAULT NULL,
        calories INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        INDEX idx_nut_owner_date (owner_key, log_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_custom_foods (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        owner_key VARCHAR(64) NOT NULL,
        name VARCHAR(160) NOT NULL,
        kcal_per_100g DECIMAL(8,2) NULL DEFAULT NULL,
        kcal_per_unit DECIMAL(8,2) NULL DEFAULT NULL,
        protein_g DECIMAL(8,2) NULL DEFAULT NULL,
        carbs_g DECIMAL(8,2) NULL DEFAULT NULL,
        fat_g DECIMAL(8,2) NULL DEFAULT NULL,
        unit_label VARCHAR(48) NULL DEFAULT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_nut_cf_owner (owner_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_manual_workouts (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        owner_key VARCHAR(64) NOT NULL,
        workout_date DATE NOT NULL,
        sport_type VARCHAR(24) NOT NULL DEFAULT 'run',
        custom_name VARCHAR(80) NULL DEFAULT NULL,
        duration_min DECIMAL(7,1) NOT NULL DEFAULT 45,
        intensity VARCHAR(16) NOT NULL DEFAULT 'moderate',
        distance_km DECIMAL(7,2) NULL DEFAULT NULL,
        calories INT NOT NULL DEFAULT 0,
        is_manual_kcal TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        INDEX idx_nut_wo_owner_date (owner_key, workout_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_daily_steps (
        owner_key VARCHAR(64) NOT NULL,
        step_date DATE NOT NULL,
        steps INT NOT NULL DEFAULT 0,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (owner_key, step_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_weight_log (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        owner_key VARCHAR(64) NOT NULL,
        log_date DATE NOT NULL,
        weight_kg DECIMAL(5,1) NOT NULL,
        note VARCHAR(180) NULL DEFAULT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_nut_weight_day (owner_key, log_date),
        INDEX idx_nut_weight_owner (owner_key, log_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_nutrition_ai_quota (
        runner_id INT NOT NULL,
        usage_date DATE NOT NULL,
        photo_count INT NOT NULL DEFAULT 0,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (runner_id, usage_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function nutMergeGuestIntoMemberIfEmpty($conn, $guestKey, $memberKey) {
    try {
        $stM = $conn->prepare("SELECT onboarded FROM tl_nutrition_profiles WHERE owner_key = :mk LIMIT 1");
        $stM->execute(array(':mk' => $memberKey));
        $mRow = $stM->fetch(PDO::FETCH_ASSOC);
        if ($mRow && (int)$mRow['onboarded'] === 1) {
            return;
        }
        $stG = $conn->prepare("SELECT * FROM tl_nutrition_profiles WHERE owner_key = :gk AND onboarded = 1 LIMIT 1");
        $stG->execute(array(':gk' => $guestKey));
        $gRow = $stG->fetch(PDO::FETCH_ASSOC);
        if (!$gRow) return;

        foreach (array('tl_nutrition_entries', 'tl_nutrition_custom_foods', 'tl_nutrition_manual_workouts') as $tbl) {
            $conn->prepare("UPDATE `$tbl` SET owner_key = :mk WHERE owner_key = :gk")
                 ->execute(array(':mk' => $memberKey, ':gk' => $guestKey));
        }
        $conn->prepare("UPDATE IGNORE tl_nutrition_daily_steps SET owner_key = :mk WHERE owner_key = :gk")
             ->execute(array(':mk' => $memberKey, ':gk' => $guestKey));
        $conn->prepare("UPDATE IGNORE tl_nutrition_weight_log SET owner_key = :mk WHERE owner_key = :gk")
             ->execute(array(':mk' => $memberKey, ':gk' => $guestKey));
        $conn->prepare("UPDATE tl_nutrition_profiles SET owner_key = :mk WHERE owner_key = :gk")
             ->execute(array(':mk' => $memberKey, ':gk' => $guestKey));
    } catch (Exception $ignore) {}
}

function nutCalcBmr($sex, $weightKg, $heightCm, $age) {
    $base = (10.0 * (float)$weightKg) + (6.25 * (float)$heightCm) - (5.0 * (int)$age);
    return (int)round($sex === 'female' ? ($base - 161) : ($base + 5));
}

function nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta) {
    $st = $conn->prepare("SELECT * FROM tl_nutrition_profiles WHERE owner_key = :ok LIMIT 1");
    $st->execute(array(':ok' => $ownerKey));
    $row = $st->fetch(PDO::FETCH_ASSOC);

    $isMember = !empty($runnerMeta['is_member']) && (int)$runnerMeta['runner_id'] > 0;
    $memberRealName = isset($runnerMeta['member_name']) ? trim((string)$runnerMeta['member_name']) : '';

    if (!$row) {
        $initName   = $memberRealName;
        $initAge    = (!empty($runnerMeta['age']) && $runnerMeta['age'] >= 14) ? (int)$runnerMeta['age'] : 36;
        $initWeight = (!empty($runnerMeta['weight']) && $runnerMeta['weight'] >= 35) ? (float)$runnerMeta['weight'] : 72.0;
        $initHeight = 174.0;
        $initBmr    = nutCalcBmr('male', $initWeight, $initHeight, $initAge);
        $initTarget = $initBmr + 400;
        $initOnb    = $isMember ? 1 : 0; // מתאמן מחובר מהיומן מזוהה אוטומטית ואינו מתבקש להקליד שם!

        $b1 = (int)round($initTarget * 0.27);
        $b2 = (int)round($initTarget * 0.06);
        $b3 = (int)round($initTarget * 0.29);
        $b4 = (int)round($initTarget * 0.06);
        $b6 = (int)round($initTarget * 0.06);
        $b5 = max(200, $initTarget - ($b1 + $b2 + $b3 + $b4 + $b6));

        $stIns = $conn->prepare("
            INSERT IGNORE INTO tl_nutrition_profiles
                (owner_key, runner_id, profile_name, sex, age, weight_kg, target_weight_kg, height_cm, goal_mode,
                 daily_target, base_burn, breakfast_budget, morning_snack_budget, lunch_budget, afternoon_snack_budget,
                 dinner_budget, night_snack_budget, steps_goal, auto_adjust_workouts, onboarded)
            VALUES
                (:ok, :rid, :nm, 'male', :age, :wt, NULL, :ht, 'maintain',
                 :dt, :bb, :m1, :m2, :m3, :m4, :m5, :m6, 10000, 1, :onb)
        ");
        $stIns->execute(array(
            ':ok'  => $ownerKey,
            ':rid' => (int)$runnerMeta['runner_id'],
            ':nm'  => nutEncode4Byte($initName),
            ':age' => $initAge,
            ':wt'  => $initWeight,
            ':ht'  => $initHeight,
            ':dt'  => $initTarget,
            ':bb'  => $initBmr,
            ':m1'  => $b1,
            ':m2'  => $b2,
            ':m3'  => $b3,
            ':m4'  => $b4,
            ':m5'  => $b5,
            ':m6'  => $b6,
            ':onb' => $initOnb
        ));
        $st->execute(array(':ok' => $ownerKey));
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } elseif ($isMember) {
        // אם פרופיל של חבר מועדון נוצר בעבר ללא שם או עם onboarded=0 — נסנכרן אוטומטית מהיומן!
        $existingName = trim(nutDecode4Byte((string)$row['profile_name']));
        $needSync = ((int)$row['onboarded'] === 0) || ($existingName === '' && $memberRealName !== '') || ((int)$row['runner_id'] <= 0);
        if ($needSync) {
            $finalName = ($existingName !== '') ? $existingName : $memberRealName;
            $finalAge  = ((int)$row['age'] === 35 || (int)$row['age'] === 36) && !empty($runnerMeta['age']) ? (int)$runnerMeta['age'] : (int)$row['age'];
            $conn->prepare("
                UPDATE tl_nutrition_profiles
                SET runner_id = :rid, profile_name = :nm, age = :ag, onboarded = 1
                WHERE owner_key = :ok
            ")->execute(array(
                ':rid' => (int)$runnerMeta['runner_id'],
                ':nm'  => nutEncode4Byte($finalName),
                ':ag'  => $finalAge,
                ':ok'  => $ownerKey
            ));
            $st->execute(array(':ok' => $ownerKey));
            $row = $st->fetch(PDO::FETCH_ASSOC);
        }
    }

    return array(
        'profileName'          => nutDecode4Byte((string)$row['profile_name']),
        'sex'                  => $row['sex'] === 'female' ? 'female' : 'male',
        'age'                  => (int)$row['age'],
        'weightKg'             => round((float)$row['weight_kg'], 1),
        'targetWeightKg'       => $row['target_weight_kg'] !== null ? round((float)$row['target_weight_kg'], 1) : null,
        'heightCm'             => round((float)$row['height_cm'], 1),
        'goalMode'             => (string)$row['goal_mode'],
        'dailyTarget'          => (int)$row['daily_target'],
        'baseBurn'             => (int)$row['base_burn'],
        'breakfastBudget'      => (int)$row['breakfast_budget'],
        'morningSnackBudget'   => (int)$row['morning_snack_budget'],
        'lunchBudget'          => (int)$row['lunch_budget'],
        'afternoonSnackBudget' => (int)$row['afternoon_snack_budget'],
        'dinnerBudget'         => (int)$row['dinner_budget'],
        'nightSnackBudget'     => (int)$row['night_snack_budget'],
        'stepsGoal'            => (int)$row['steps_goal'],
        'autoAdjustWorkouts'   => ((int)$row['auto_adjust_workouts'] === 1),
        'onboarded'            => ((int)$row['onboarded'] === 1)
    );
}

function nutWorkoutKcal($sportType, $intensity, $durationMin, $distanceKm, $weightKg) {
    $metMap = array(
        'run'        => array('light' => 8.3, 'moderate' => 9.8, 'hard' => 11.5),
        'crossfit'   => array('light' => 8.0, 'moderate' => 10.0, 'hard' => 12.0),
        'tennis'     => array('light' => 6.0, 'moderate' => 7.3, 'hard' => 8.0),
        'walk'       => array('light' => 3.0, 'moderate' => 3.8, 'hard' => 5.0),
        'cycling'    => array('light' => 6.0, 'moderate' => 8.0, 'hard' => 10.0),
        'swim'       => array('light' => 6.0, 'moderate' => 8.0, 'hard' => 10.0),
        'strength'   => array('light' => 3.5, 'moderate' => 5.0, 'hard' => 6.0),
        'padel'      => array('light' => 6.0, 'moderate' => 7.5, 'hard' => 9.0),
        'football'   => array('light' => 7.0, 'moderate' => 8.5, 'hard' => 10.0),
        'basketball' => array('light' => 6.0, 'moderate' => 7.5, 'hard' => 9.0),
        'yoga'       => array('light' => 2.5, 'moderate' => 3.5, 'hard' => 4.5),
        'other'      => array('light' => 4.0, 'moderate' => 6.0, 'hard' => 8.0)
    );
    if ($sportType === 'run' && $distanceKm !== null && (float)$distanceKm > 0) {
        return (int)round(1.02 * (float)$weightKg * (float)$distanceKm);
    }
    $m = isset($metMap[$sportType][$intensity]) ? $metMap[$sportType][$intensity] : 6.0;
    return (int)round($m * (float)$weightKg * ((float)$durationMin / 60.0));
}

function nutMapRunlogEventToWorkout($evRow, $weightKg, $lang = 'he') {
    $rt = (int)$evRow['run_type_id'];
    if ($rt === 10 || $rt === 11) {
        return null; // אימון שבוטל או יום מנוחה
    }
    $isEn = ($lang === 'en');
    $typeNamesHe = array(
        1  => 'ריצה קלה',
        2  => 'ריצת קצב בינוני',
        3  => 'אימון הפוגות',
        4  => 'ריצת קצב (טמפו)',
        5  => 'אימון עליות',
        6  => 'ריצה ארוכה',
        7  => 'פארטלק',
        8  => 'תחרות',
        9  => 'ספורט אחר',
        12 => 'ריצת שטח',
        13 => 'אימון כוח',
        14 => 'שחייה',
        15 => 'קרוספיט',
        16 => 'פילאטיס מכשירים'
    );
    $typeNamesEn = array(
        1  => 'Easy Run',
        2  => 'Moderate Run',
        3  => 'Track Intervals',
        4  => 'Tempo Run',
        5  => 'Hill Workout',
        6  => 'Long Run',
        7  => 'Fartlek',
        8  => 'Race',
        9  => 'Cross-Training',
        12 => 'Trail Run',
        13 => 'Strength Workout',
        14 => 'Swimming',
        15 => 'CrossFit',
        16 => 'Equipment Pilates'
    );
    $map = $isEn ? $typeNamesEn : $typeNamesHe;
    $label = isset($map[$rt]) ? $map[$rt] : ($isEn ? 'RunLog Workout' : 'אימון מיומן הריצה');

    $sport = 'run';
    $intensity = 'moderate';
    if (in_array($rt, array(3, 4, 5, 7, 8), true)) {
        $sport = 'run';
        $intensity = 'hard';
    } elseif ($rt === 1) {
        $sport = 'run';
        $intensity = 'light';
    } elseif ($rt === 13) {
        $sport = 'strength';
    } elseif ($rt === 14) {
        $sport = 'swim';
    } elseif ($rt === 15) {
        $sport = 'crossfit';
        $intensity = 'hard';
    } elseif ($rt === 16) {
        $sport = 'yoga';
    } elseif ($rt === 9) {
        $sport = 'other';
    }

    $totalKm = round((float)$evRow['run_distance'] + (float)$evRow['warmup_distance'] + (float)$evRow['cooldown_distance'], 2);
    $durSec  = max(0, (int)$evRow['run_time']);
    $durMin  = $durSec > 0 ? round($durSec / 60.0, 1) : ($totalKm > 0 ? round($totalKm * 5.2, 1) : 45.0);
    $distVal = ($sport === 'run' && $totalKm > 0) ? $totalKm : (($rt === 14 && $totalKm > 0) ? $totalKm : null);

    $kcal = nutWorkoutKcal($sport, $intensity, $durMin, ($sport === 'run' ? $distVal : null), $weightKg);

    return array(
        'id'          => -1 * (int)$evRow['id'],
        'runlog_id'   => (int)$evRow['id'],
        'date'        => (string)$evRow['run_day'],
        'type'        => $sport,
        'customName'  => $label,
        'runTypeId'   => $rt,
        'durationMin' => $durMin,
        'intensity'   => $intensity,
        'distanceKm'  => $distVal,
        'calories'    => $kcal,
        'manual'      => false,
        'source'      => 'runlog'
    );
}

function nutFetchRunlogWorkoutsRange($conn, $runnerId, $fromDate, $toDate, $weightKg, $lang = 'he') {
    $runnerId = (int)$runnerId;
    if ($runnerId <= 0 || !nutTableExists($conn, 'tl_events')) {
        return array();
    }
    $st = $conn->prepare("
        SELECT id, DATE(run_date) AS run_day, run_type_id,
               COALESCE(run_distance, 0) AS run_distance,
               COALESCE(warmup_distance, 0) AS warmup_distance,
               COALESCE(cooldown_distance, 0) AS cooldown_distance,
               COALESCE(run_time, 0) AS run_time
        FROM tl_events
        WHERE runner_id = :rid
          AND DATE(run_date) >= :fd
          AND DATE(run_date) <= :td
        ORDER BY run_date ASC, id ASC
    ");
    $st->execute(array(':rid' => $runnerId, ':fd' => $fromDate, ':td' => $toDate));
    $out = array();
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $mapped = nutMapRunlogEventToWorkout($r, $weightKg, $lang);
        if ($mapped !== null) {
            $out[] = $mapped;
        }
    }
    return $out;
}

function nutMacroGrams($qty, $unit, $basisVal) {
    if ($basisVal === null || $basisVal === '') return null;
    $factor = ($unit === 'unit') ? (float)$qty : ((float)$qty / 100.0);
    return round((float)$basisVal * $factor, 1);
}

function nutGetAiQuotaStatus($conn, $runnerMeta, $lang = 'he') {
    $isEn = ($lang === 'en');
    $limit = defined('RL_NUTRITION_DAILY_PHOTO_LIMIT') ? (int)RL_NUTRITION_DAILY_PHOTO_LIMIT : 30;
    $hasKey = (defined('RL_NUTRITION_GEMINI_API_KEY') && trim((string)RL_NUTRITION_GEMINI_API_KEY) !== '');
    if (!$runnerMeta['is_member'] || (int)$runnerMeta['runner_id'] <= 0) {
        return array(
            'eligible'       => false,
            'configured'     => $hasKey,
            'daily_limit'    => $limit,
            'used_today'     => 0,
            'remaining'      => 0,
            'reason_message' => $isEn
                ? 'AI meal photo analysis is available exclusively to Capital Runners members logged into RunLog.'
                : 'ניתוח תמונת ארוחה ב-AI פתוח לחברי מועדון רצי הבירה המחוברים ליומן הריצות.'
        );
    }
    $today = date('Y-m-d');
    $st = $conn->prepare("SELECT photo_count FROM tl_nutrition_ai_quota WHERE runner_id = :rid AND usage_date = :dt LIMIT 1");
    $st->execute(array(':rid' => (int)$runnerMeta['runner_id'], ':dt' => $today));
    $used = (int)$st->fetchColumn();
    $rem = max(0, $limit - $used);

    return array(
        'eligible'       => true,
        'configured'     => $hasKey,
        'daily_limit'    => $limit,
        'used_today'     => $used,
        'remaining'      => $rem,
        'reason_message' => $rem <= 0
            ? ($isEn
                ? 'Daily AI quota reached (30/30) — please try again tomorrow or switch to the instant search/text estimator.'
                : 'נגמרה המכסה היומית (30/30) — נא לחזור מחר או לעבור לחיפוש/תיאור במנוע המהיר.')
            : ''
    );
}

function nutBuildRunnerRecommendations($profile, $dayEntries, $dayWorkouts, $weeklyRunKm, $weightHistory, $lang = 'he') {
    $isEn   = ($lang === 'en');
    $weight = max(40.0, (float)$profile['weightKg']);
    $eaten  = 0;
    $protG  = 0.0;
    foreach ($dayEntries as $e) {
        $eaten += (int)$e['calories'];
        $protG += (float)($e['proteinG'] !== null ? $e['proteinG'] : 0);
    }

    $todayRunKm = 0.0;
    $hasQuality = false;
    $hasLongRun = false;
    $workoutBurn = 0;
    foreach ($dayWorkouts as $w) {
        $workoutBurn += (int)$w['calories'];
        if ($w['type'] === 'run' && !empty($w['distanceKm'])) {
            $todayRunKm += (float)$w['distanceKm'];
        }
        $rtId = isset($w['runTypeId']) ? (int)$w['runTypeId'] : 0;
        if (in_array($rtId, array(3, 4, 5, 7, 8), true) || $w['intensity'] === 'hard') {
            $hasQuality = true;
        }
        if ($rtId === 6 || $todayRunKm >= 18.0) {
            $hasLongRun = true;
        }
    }

    $protFactor = ($profile['goalMode'] === 'lose' || $weeklyRunKm >= 70) ? 1.8 : 1.6;
    $proteinTargetG = (int)round($weight * $protFactor);

    $carbFactor = 3.5;
    if ($hasLongRun) $carbFactor = 6.0;
    elseif ($hasQuality || $todayRunKm >= 12.0) $carbFactor = 4.8;
    elseif ($todayRunKm <= 0 && $workoutBurn === 0) $carbFactor = 3.0;
    $carbsTargetG = (int)round($weight * $carbFactor);

    $tips = array();

    if ($hasLongRun) {
        $tips[] = array(
            'tone'  => 'purple',
            'icon'  => '🏃‍♂️',
            'title' => $isEn
                ? ('Long Run Day (' . round($todayRunKm, 1) . ' km) — Prioritize Glycogen & Recovery')
                : ('יום ריצה ארוכה (' . round($todayRunKm, 1) . ' ק״מ) — דגש על מילוי גליקוגן והתאוששות'),
            'text'  => $isEn
                ? 'Replenish quality carbs alongside 25–35g of protein post-run, and avoid an aggressive calorie deficit today to protect muscle repair and immunity.'
                : 'ביום של ארוכה מומלץ להחזיר פחמימות איכותיות וחלבון (כ-25–35 גרם חלבון בארוחה שאחרי הריצה) ולא לייצר גירעון קלורי חד מדי כדי לשמור על השרירים והמערכת החיסונית.'
        );
    } elseif ($hasQuality) {
        $tips[] = array(
            'tone'  => 'blue',
            'icon'  => '⚡',
            'title' => $isEn ? 'Quality / High-Intensity Workout Day' : 'יום אימון איכות / עצימות גבוהה',
            'text'  => $isEn
                ? 'Track intervals, hills, and tempo sessions deplete glycogen rapidly. Pair accessible carbs with lean protein in your post-workout meal.'
                : 'אימוני אינטרוולים, עליות וטמפו מרוקנים מאגרי גליקוגן מהר. כדאי לשלב מנת פחמימה זמינה וחלבון רזה בחלון ההתאוששות שאחרי האימון.'
        );
    } elseif ($weeklyRunKm >= 60) {
        $tips[] = array(
            'tone'  => 'purple',
            'icon'  => '📊',
            'title' => $isEn
                ? ('High Weekly Volume (' . round($weeklyRunKm, 1) . ' km in the last 7 days)')
                : ('עומס שבועי גבוה ביומן (' . round($weeklyRunKm, 1) . ' ק״מ ב-7 הימים האחרונים)'),
            'text'  => $isEn
                ? 'At this mileage, steady energy availability is key. Keep any deficit mild (max 300–400 kcal/day) to support recovery and prevent overuse injuries.'
                : 'בקילומטראז׳ כזה הגוף זקוק לזמינות אנרגטית יציבה. שמור על גירעון מתון בלבד (עד 300–400 קק״ל ביום) כדי למנוע עייפות מצטברת ופציעות עומס.'
        );
    }

    $protLeft = $proteinTargetG - (int)round($protG);
    if ($eaten > 0 && $protLeft > 25) {
        $tips[] = array(
            'tone'  => 'teal',
            'icon'  => '💪',
            'title' => $isEn
                ? ('Runner Protein Target: ' . (int)round($protG) . ' / ' . $proteinTargetG . 'g (' . $protFactor . ' g/kg)')
                : ('יעד חלבון לרצים: ' . (int)round($protG) . ' מתוך ' . $proteinTargetG . ' גרם (' . $protFactor . ' ג׳/ק״ג)'),
            'text'  => $isEn
                ? ('You need ~' . $protLeft . 'g more protein today for muscle recovery — e.g., 3% cottage cheese (~29g), canned tuna in water (~31g), or 150g chicken breast (~46g).')
                : ('חסרים עוד כ-' . $protLeft . ' גרם חלבון להיום לשיקום השריר. לדוגמה: גביע קוטג׳ 3% (~29 ג׳), קופסת טונה במים (~31 ג׳) או 150 גרם חזה עוף (~46 ג׳).')
        );
    } elseif ($eaten > 0 && $protLeft <= 0) {
        $tips[] = array(
            'tone'  => 'green',
            'icon'  => '✅',
            'title' => $isEn
                ? ('Daily Protein Goal Reached (' . (int)round($protG) . 'g)!')
                : ('עמדת ביעד החלבון היומי (' . (int)round($protG) . ' גרם)!'),
            'text'  => $isEn
                ? 'Great protein intake to support muscle recovery and adaptation.'
                : 'כמות חלבון מצוינת לתמיכה בהתאוששות ובבניית השריר.'
        );
    }

    if (count($weightHistory) >= 2) {
        $firstW = (float)$weightHistory[0]['weightKg'];
        $lastW  = (float)$weightHistory[count($weightHistory) - 1]['weightKg'];
        $diffW  = round($lastW - $firstW, 1);
        $targetTxt = ($profile['targetWeightKg'] !== null && $profile['targetWeightKg'] > 0)
            ? ($isEn ? (' (Goal: ' . $profile['targetWeightKg'] . ' kg)') : (' (יעד אישי: ' . $profile['targetWeightKg'] . ' ק״ג)'))
            : '';
        if (abs($diffW) < 0.2) {
            $tips[] = array(
                'tone'  => 'neutral',
                'icon'  => '⚖️',
                'title' => ($isEn ? ('Stable Weight Trend (' . $lastW . ' kg)') : ('מגמת משקל יציבה (' . $lastW . ' ק״ג)')) . $targetTxt,
                'text'  => $isEn
                    ? 'Your weight has remained steady across recent weigh-ins. Note that 0.5–1.5 kg fluid shifts after long runs are completely normal.'
                    : 'המשקל יציב לאורך השקילות האחרונות. זכור שאחרי ריצות ארוכות ייתכנו תנודות נוזלים זמניות של 0.5–1.5 ק״ג.'
            );
        } else {
            $dirWord = $isEn
                ? ($diffW < 0 ? ('Down ' . abs($diffW) . ' kg') : ('Up ' . $diffW . ' kg'))
                : ($diffW < 0 ? ('ירידה של ' . abs($diffW) . ' ק״ג') : ('עלייה של ' . $diffW . ' ק״ג'));
            $tips[] = array(
                'tone'  => 'neutral',
                'icon'  => '📈',
                'title' => ($isEn ? ('Weight Trend: ' . $dirWord) : ('מעקב משקל: ' . $dirWord . ' במדידות האחרונות')) . $targetTxt,
                'text'  => $isEn
                    ? ('Current: ' . $lastW . ' kg (the 7-day moving average smooths out temporary hydration and glycogen shifts).')
                    : ('משקל נוכחי: ' . $lastW . ' ק״ג (ממוצע 7 ימים אחרונים מנטרל שינויי נוזלים וגליקוגן בין ימי אימון למנוחה).')
            );
        }
    }

    return array(
        'protein_target_g' => $proteinTargetG,
        'carbs_target_g'   => $carbsTargetG,
        'weekly_run_km'    => round($weeklyRunKm, 1),
        'today_run_km'     => round($todayRunKm, 1),
        'tips'             => $tips
    );
}

function nutExtractJsonObject($text) {
    $text = trim((string)$text);
    if ($text === '') return null;
    if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $text, $m)) {
        $text = trim($m[1]);
    }
    $parsed = @json_decode($text, true);
    if (is_array($parsed)) return $parsed;
    $firstBrace = strpos($text, '{');
    $lastBrace  = strrpos($text, '}');
    if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
        $sub = substr($text, $firstBrace, $lastBrace - $firstBrace + 1);
        $parsed2 = @json_decode($sub, true);
        if (is_array($parsed2)) return $parsed2;
    }
    return null;
}

function nutHttpPostJson($url, $apiKey, $payloadArr) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 45);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey
    ));
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payloadArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $rawResp = @curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return array('code' => $httpCode, 'body' => $rawResp);
}

function nutCallGeminiAnalyze($conn, $runnerId, $mode, $description, $imageBase64, $imageMime, $lang = 'he') {
    $isEn = ($lang === 'en');
    $quotaLimit = defined('RL_NUTRITION_DAILY_PHOTO_LIMIT') ? (int)RL_NUTRITION_DAILY_PHOTO_LIMIT : 30;
    $today = date('Y-m-d');

    $stQ = $conn->prepare("SELECT photo_count FROM tl_nutrition_ai_quota WHERE runner_id = :rid AND usage_date = :dt LIMIT 1");
    $stQ->execute(array(':rid' => $runnerId, ':dt' => $today));
    $usedToday = (int)$stQ->fetchColumn();

    $quotaMsg = $isEn
        ? 'Daily AI quota reached (30/30) — please try again tomorrow or switch to the instant search/text estimator.'
        : 'נגמרה המכסה היומית (30 ניתוחים ביום) — נא לחזור מחר או לעבור לחיפוש/תיאור במנוע המהיר.';

    if ($usedToday >= $quotaLimit) {
        nutRespond(false, array('remaining' => 0, 'daily_limit' => $quotaLimit), $quotaMsg, 'QUOTA_EXCEEDED');
    }

    $apiKey = defined('RL_NUTRITION_GEMINI_API_KEY') ? trim((string)RL_NUTRITION_GEMINI_API_KEY) : '';
    if ($apiKey === '') {
        nutRespond(false, array('remaining' => max(0, $quotaLimit - $usedToday)),
            $isEn ? 'AI photo analysis is not yet configured on the server — please use the instant search or text estimator.' : 'ניתוח תמונה ב-AI טרם הופעל בשרת — בינתיים ניתן להשתמש בחיפוש או בתיאור המהיר בעברית.',
            'API_NOT_CONFIGURED');
    }

    if (!function_exists('curl_init')) {
        nutRespond(false, array(),
            $isEn ? 'Server HTTP client unavailable — please use the instant estimator.' : 'רכיב התקשורת בשרת אינו זמין — עבור לחיפוש/תיאור במנוע המהיר.',
            'NO_CURL');
    }

    $primaryModel = defined('RL_NUTRITION_GEMINI_MODEL') && trim((string)RL_NUTRITION_GEMINI_MODEL) !== ''
        ? trim((string)RL_NUTRITION_GEMINI_MODEL)
        : 'gemini-4-hydrogen';

    $promptLines = $isEn
        ? array(
            'You are an expert sports nutritionist. Analyze the meal and return ONLY a valid JSON object.',
            'Break down into realistic components and portion sizes (including typical cooking oil/dressing if visible or standard).',
            'Required JSON format:',
            '{"title":"Short meal title in English","totalCalories":500,"proteinG":30,"carbsG":45,"fatG":15,"lowCalories":430,"highCalories":570,"confidence":"medium","assumptions":"One short sentence in English","items":[{"name":"Item name in English","quantity":150,"unit":"g","unitLabel":null,"calories":250,"proteinG":25,"carbsG":5,"fatG":10}]}',
            'unit must be "g", "ml", or "unit" (when "unit", set unitLabel in English like "slice" or "piece", otherwise null).'
        )
        : array(
            'אתה תזונאי ספורט מומחה בישראל. נתח את הארוחה והחזר אובייקט JSON תקני בלבד (ללא טקסט חופשי מחוץ ל-JSON).',
            'פרק לרכיבים בעברית, הערך כמות מציאותית למנה סטנדרטית בישראל (כולל שמן/רוטב סביר אם נראה או מקובל).',
            'מבנה ה-JSON הנדרש בדיוק:',
            '{"title":"שם קצר בעברית","totalCalories":500,"proteinG":30,"carbsG":45,"fatG":15,"lowCalories":430,"highCalories":570,"confidence":"medium","assumptions":"משפט קצר אחד בעברית","items":[{"name":"שם הרכיב בעברית","quantity":150,"unit":"g","unitLabel":null,"calories":250,"proteinG":25,"carbsG":5,"fatG":10}]}',
            'השדה unit חייב להיות אחד מ: "g", "ml", "unit" (וכאשר unit הוא "unit", מלא unitLabel בעברית כמו "יחידה" או "פרוסה").'
        );
    if ($description !== '') {
        $promptLines[] = ($isEn ? 'User note/description: ' : 'תיאור/הערת המשתמש: ') . $description;
    }
    $promptText = implode("\n", $promptLines);

    $responseSchema = array(
        'type'       => 'OBJECT',
        'required'   => array('title', 'items', 'totalCalories', 'proteinG', 'carbsG', 'fatG', 'lowCalories', 'highCalories', 'confidence', 'assumptions'),
        'properties' => array(
            'title'         => array('type' => 'STRING'),
            'totalCalories' => array('type' => 'INTEGER'),
            'proteinG'      => array('type' => 'NUMBER'),
            'carbsG'        => array('type' => 'NUMBER'),
            'fatG'          => array('type' => 'NUMBER'),
            'lowCalories'   => array('type' => 'INTEGER'),
            'highCalories'  => array('type' => 'INTEGER'),
            'confidence'    => array('type' => 'STRING', 'enum' => array('low', 'medium', 'high')),
            'assumptions'   => array('type' => 'STRING'),
            'items'         => array(
                'type'  => 'ARRAY',
                'items' => array(
                    'type'       => 'OBJECT',
                    'required'   => array('name', 'quantity', 'unit', 'calories', 'proteinG', 'carbsG', 'fatG'),
                    'properties' => array(
                        'name'      => array('type' => 'STRING'),
                        'quantity'  => array('type' => 'NUMBER'),
                        'unit'      => array('type' => 'STRING', 'enum' => array('g', 'ml', 'unit')),
                        'unitLabel' => array('type' => 'STRING', 'nullable' => true),
                        'calories'  => array('type' => 'INTEGER'),
                        'proteinG'  => array('type' => 'NUMBER'),
                        'carbsG'    => array('type' => 'NUMBER'),
                        'fatG'      => array('type' => 'NUMBER')
                    )
                )
            )
        )
    );

    $parts = array(array('text' => $promptText));
    if ($mode === 'photo') {
        $parts[] = array('inline_data' => array('mime_type' => $imageMime, 'data' => $imageBase64));
    }

    $genPayload = array(
        'contents' => array(array('parts' => $parts)),
        'generationConfig' => array(
            'temperature'      => 0.2,
            'responseMimeType' => 'application/json',
            'responseSchema'   => $responseSchema
        )
    );

    $genUrlPrimary = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($primaryModel) . ':generateContent';
    $resp = nutHttpPostJson($genUrlPrimary, $apiKey, $genPayload);

    if ($resp['code'] === 404 || $resp['code'] === 400) {
        $interInput = ($mode === 'photo')
            ? array(
                array('type' => 'text', 'text' => $promptText),
                array('type' => 'image', 'mime_type' => $imageMime, 'data' => $imageBase64)
            )
            : $promptText;
        $interPayload = array(
            'model' => $primaryModel,
            'input' => $interInput,
            'generation_config' => array('temperature' => 0.2, 'response_mime_type' => 'application/json')
        );
        $respInter = nutHttpPostJson('https://generativelanguage.googleapis.com/v1beta/interactions', $apiKey, $interPayload);
        if (($respInter['code'] >= 200 && $respInter['code'] < 300) || $respInter['code'] === 429) {
            $resp = $respInter;
        } elseif ($primaryModel !== 'gemini-2.5-flash-lite') {
            $fallbackUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent';
            $resp = nutHttpPostJson($fallbackUrl, $apiKey, $genPayload);
        }
    }

    $httpCode = (int)$resp['code'];
    $rawResp  = $resp['body'];

    if ($httpCode === 429 || ($rawResp && strpos($rawResp, 'RESOURCE_EXHAUSTED') !== false)) {
        nutRespond(false, array('remaining' => 0),
            $isEn
                ? 'Daily AI quota reached — please try again tomorrow or switch to the instant search/text estimator.'
                : 'נגמרה המכסה היומית — נא לחזור מחר או לעבור לחיפוש/תיאור במנוע המהיר.',
            'QUOTA_EXCEEDED');
    }

    if ($httpCode < 200 || $httpCode >= 300 || !$rawResp) {
        nutRespond(false, array(),
            $isEn
                ? 'AI analysis is temporarily unavailable — please switch to the instant search/text estimator.'
                : 'ניתוח ה-AI לא זמין כרגע — נא לעבור לחיפוש/תיאור במנוע המהיר.',
            'UPSTREAM_ERROR');
    }

    $decoded = @json_decode($rawResp, true);
    $candText = '';
    if (isset($decoded['candidates'][0]['content']['parts'])) {
        foreach ($decoded['candidates'][0]['content']['parts'] as $pt) {
            if (isset($pt['text'])) $candText .= $pt['text'];
        }
    } elseif (isset($decoded['outputs']) && is_array($decoded['outputs'])) {
        foreach ($decoded['outputs'] as $outItem) {
            if (isset($outItem['text'])) $candText .= $outItem['text'];
            elseif (isset($outItem['content']['parts'])) {
                foreach ($outItem['content']['parts'] as $pt) {
                    if (isset($pt['text'])) $candText .= $pt['text'];
                }
            }
        }
    } elseif (isset($decoded['output']['text'])) {
        $candText = (string)$decoded['output']['text'];
    } elseif (isset($decoded['text'])) {
        $candText = (string)$decoded['text'];
    }

    $est = nutExtractJsonObject($candText);

    if (!is_array($est) || empty($est['items']) || !is_array($est['items'])) {
        nutRespond(false, array(),
            $isEn
                ? 'Could not identify clear food items in the photo — try a clearer angle or use the instant estimator.'
                : 'לא הצלחתי לזהות רכיבים ברורים בתמונה — נסה תמונה ברורה יותר או עבור לחיפוש/תיאור במנוע המהיר.',
            'PARSE_ERROR');
    }

    $conn->prepare("
        INSERT INTO tl_nutrition_ai_quota (runner_id, usage_date, photo_count, updated_at)
        VALUES (:rid, :dt, 1, NOW())
        ON DUPLICATE KEY UPDATE photo_count = photo_count + 1, updated_at = NOW()
    ")->execute(array(':rid' => $runnerId, ':dt' => $today));

    $sumCal = 0; $sumP = 0.0; $sumC = 0.0; $sumF = 0.0;
    $cleanItems = array();
    foreach ($est['items'] as $it) {
        $q = max(0.1, round((float)($it['quantity'] ?? 1), 2));
        $u = in_array(($it['unit'] ?? 'g'), array('g', 'ml', 'unit'), true) ? $it['unit'] : 'g';
        $c = max(0, (int)round((float)($it['calories'] ?? 0)));
        $p = max(0.0, round((float)($it['proteinG'] ?? 0), 1));
        $cb = max(0.0, round((float)($it['carbsG'] ?? 0), 1));
        $ft = max(0.0, round((float)($it['fatG'] ?? 0), 1));
        $sumCal += $c; $sumP += $p; $sumC += $cb; $sumF += $ft;
        $defUnit = $isEn ? 'piece' : 'יחידה';
        $cleanItems[] = array(
            'name'      => trim((string)($it['name'] ?? ($isEn ? 'Item' : 'רכיב'))),
            'quantity'  => $q,
            'unit'      => $u,
            'unitLabel' => ($u === 'unit' && !empty($it['unitLabel'])) ? trim((string)$it['unitLabel']) : ($u === 'unit' ? $defUnit : null),
            'calories'  => $c,
            'proteinG'  => $p,
            'carbsG'    => $cb,
            'fatG'      => $ft
        );
    }

    $newUsed = $usedToday + 1;
    return array(
        'estimate' => array(
            'title'         => trim((string)($est['title'] ?? ($isEn ? 'Analyzed Meal' : 'ארוחה מנותחת'))),
            'items'         => $cleanItems,
            'totalCalories' => $sumCal,
            'proteinG'      => round($sumP, 1),
            'carbsG'        => round($sumC, 1),
            'fatG'          => round($sumF, 1),
            'lowCalories'   => min((int)($est['lowCalories'] ?? $sumCal), $sumCal),
            'highCalories'  => max((int)($est['highCalories'] ?? $sumCal), $sumCal),
            'confidence'    => in_array(($est['confidence'] ?? 'medium'), array('low', 'medium', 'high'), true) ? $est['confidence'] : 'medium',
            'assumptions'   => trim((string)($est['assumptions'] ?? ''))
        ),
        'ai_quota' => array(
            'daily_limit' => $quotaLimit,
            'used_today'  => $newUsed,
            'remaining'   => max(0, $quotaLimit - $newUsed)
        )
    );
}

try {
    $conn = nutGetConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    nutEnsureTables($conn);

    $rawInput = file_get_contents('php://input');
    $jsonBody = ($rawInput !== false && trim($rawInput) !== '') ? @json_decode($rawInput, true) : null;
    $req = is_array($jsonBody) ? array_merge($_REQUEST, $jsonBody) : $_REQUEST;

    $action = isset($req['action']) ? trim((string)$req['action']) : 'get_day';
    $lang = (isset($req['lang']) && $req['lang'] === 'en') ? 'en' : 'he';
    $runnerMeta = nutDetectLoggedRunner($conn);
    $ownerKey = nutResolveOwnerKey($conn, $runnerMeta, $req);

    // -----------------------------------------------------------------
    // 1. טעינת יום מלא + אימונים מ-RunLog + היסטוריית משקל + המלצות רצים
    // -----------------------------------------------------------------
    if ($action === 'get_day') {
        $date = isset($req['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['date'])
            ? (string)$req['date']
            : date('Y-m-d');

        $profile = nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta);

        // רשומות אוכל של היום
        $stE = $conn->prepare("SELECT * FROM tl_nutrition_entries WHERE owner_key = :ok AND log_date = :dt ORDER BY id ASC");
        $stE->execute(array(':ok' => $ownerKey, ':dt' => $date));
        $entries = array();
        while ($r = $stE->fetch(PDO::FETCH_ASSOC)) {
            $qty = (float)$r['quantity'];
            $unit = (string)$r['unit'];
            $entries[] = array(
                'id'           => (int)$r['id'],
                'date'         => (string)$r['log_date'],
                'meal'         => (string)$r['meal'],
                'foodName'     => nutDecode4Byte((string)$r['food_name']),
                'quantity'     => $qty,
                'unit'         => $unit,
                'unitLabel'    => $r['unit_label'] !== null ? nutDecode4Byte((string)$r['unit_label']) : null,
                'basisKcal'    => (float)$r['basis_kcal'],
                'basisProtein' => $r['basis_protein'] !== null ? (float)$r['basis_protein'] : null,
                'basisCarbs'   => $r['basis_carbs'] !== null ? (float)$r['basis_carbs'] : null,
                'basisFat'     => $r['basis_fat'] !== null ? (float)$r['basis_fat'] : null,
                'proteinG'     => nutMacroGrams($qty, $unit, $r['basis_protein']),
                'carbsG'       => nutMacroGrams($qty, $unit, $r['basis_carbs']),
                'fatG'         => nutMacroGrams($qty, $unit, $r['basis_fat']),
                'calories'     => (int)$r['calories']
            );
        }

        // אימונים אוטומטיים מ-RunLog לאותו יום + 7 ימים אחרונים לחישוב עומס שבועי!
        $weekAgo = date('Y-m-d', strtotime($date . ' -6 days'));
        $runlogWeekWorkouts = $runnerMeta['is_member']
            ? nutFetchRunlogWorkoutsRange($conn, $runnerMeta['runner_id'], $weekAgo, $date, $profile['weightKg'], $lang)
            : array();

        $weeklyRunKm = 0.0;
        $dayWorkouts = array();
        foreach ($runlogWeekWorkouts as $rw) {
            if ($rw['type'] === 'run' && !empty($rw['distanceKm'])) {
                $weeklyRunKm += (float)$rw['distanceKm'];
            }
            if ($rw['date'] === $date) {
                $dayWorkouts[] = $rw;
            }
        }

        // אימונים ידניים שנוספו במחשבון התזונה
        $stW = $conn->prepare("SELECT * FROM tl_nutrition_manual_workouts WHERE owner_key = :ok AND workout_date = :dt ORDER BY id ASC");
        $stW->execute(array(':ok' => $ownerKey, ':dt' => $date));
        while ($w = $stW->fetch(PDO::FETCH_ASSOC)) {
            $wo = array(
                'id'          => (int)$w['id'],
                'date'        => (string)$w['workout_date'],
                'type'        => (string)$w['sport_type'],
                'customName'  => $w['custom_name'] !== null ? nutDecode4Byte((string)$w['custom_name']) : null,
                'durationMin' => (float)$w['duration_min'],
                'intensity'   => (string)$w['intensity'],
                'distanceKm'  => $w['distance_km'] !== null ? (float)$w['distance_km'] : null,
                'calories'    => (int)$w['calories'],
                'manual'      => ((int)$w['is_manual_kcal'] === 1),
                'source'      => 'manual'
            );
            $dayWorkouts[] = $wo;
            if ($wo['type'] === 'run' && !empty($wo['distanceKm'])) {
                $weeklyRunKm += (float)$wo['distanceKm'];
            }
        }

        // צעדים יומיים
        $stS = $conn->prepare("SELECT steps FROM tl_nutrition_daily_steps WHERE owner_key = :ok AND step_date = :dt LIMIT 1");
        $stS->execute(array(':ok' => $ownerKey, ':dt' => $date));
        $stepsVal = $stS->fetchColumn();
        $stepsObj = ($stepsVal !== false) ? array('count' => (int)$stepsVal, 'source' => 'manual') : null;

        // מאכלים מותאמים אישית
        $stCf = $conn->prepare("SELECT * FROM tl_nutrition_custom_foods WHERE owner_key = :ok ORDER BY id DESC LIMIT 150");
        $stCf->execute(array(':ok' => $ownerKey));
        $customFoods = array();
        while ($cf = $stCf->fetch(PDO::FETCH_ASSOC)) {
            $customFoods[] = array(
                'id'          => (int)$cf['id'],
                'name'        => nutDecode4Byte((string)$cf['name']),
                'kcalPer100g' => $cf['kcal_per_100g'] !== null ? (float)$cf['kcal_per_100g'] : null,
                'kcalPerUnit' => $cf['kcal_per_unit'] !== null ? (float)$cf['kcal_per_unit'] : null,
                'proteinG'    => $cf['protein_g'] !== null ? (float)$cf['protein_g'] : null,
                'carbsG'      => $cf['carbs_g'] !== null ? (float)$cf['carbs_g'] : null,
                'fatG'        => $cf['fat_g'] !== null ? (float)$cf['fat_g'] : null,
                'unitLabel'   => $cf['unit_label'] !== null ? nutDecode4Byte((string)$cf['unit_label']) : null
            );
        }

        // היסטוריית שקילות (30 מדידות אחרונות + חישוב ממוצע נע 7 ימים)
        $stWt = $conn->prepare("SELECT log_date, weight_kg, note FROM tl_nutrition_weight_log WHERE owner_key = :ok ORDER BY log_date ASC LIMIT 60");
        $stWt->execute(array(':ok' => $ownerKey));
        $weightRows = $stWt->fetchAll(PDO::FETCH_ASSOC);
        $weightLog = array();
        for ($i = 0; $i < count($weightRows); $i++) {
            $curDate = $weightRows[$i]['log_date'];
            $curTs = strtotime($curDate);
            $sum7 = 0.0; $cnt7 = 0;
            for ($j = $i; $j >= 0; $j--) {
                if (($curTs - strtotime($weightRows[$j]['log_date'])) <= 7 * 86400) {
                    $sum7 += (float)$weightRows[$j]['weight_kg'];
                    $cnt7++;
                } else {
                    break;
                }
            }
            $weightLog[] = array(
                'date'      => $curDate,
                'weightKg'  => round((float)$weightRows[$i]['weight_kg'], 1),
                'movingAvg' => round($sum7 / max(1, $cnt7), 1),
                'note'      => $weightRows[$i]['note'] !== null ? nutDecode4Byte((string)$weightRows[$i]['note']) : ''
            );
        }

        $recommendations = nutBuildRunnerRecommendations($profile, $entries, $dayWorkouts, $weeklyRunKm, $weightLog, $lang);
        $aiQuota = nutGetAiQuotaStatus($conn, $runnerMeta, $lang);

        nutRespond(true, array(
            'identity' => array(
                'is_member'   => $runnerMeta['is_member'],
                'runner_id'   => (int)$runnerMeta['runner_id'],
                'member_name' => $runnerMeta['member_name'],
                'guest_token' => isset($runnerMeta['guest_token']) ? $runnerMeta['guest_token'] : ''
            ),
            'settings'        => $profile,
            'entries'         => $entries,
            'workouts'        => $dayWorkouts,
            'steps'           => $stepsObj,
            'custom_foods'    => $customFoods,
            'weight_log'      => array_slice($weightLog, -20),
            'recommendations' => $recommendations,
            'ai_quota'        => $aiQuota
        ));
    }

    // -----------------------------------------------------------------
    // 2. היסטוריית 14 ימים אחרונים (קלוריות, חלבון, אימונים מ-RunLog + ידניים וצעדים)
    // -----------------------------------------------------------------
    if ($action === 'get_history') {
        $toDate = isset($req['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['to']) ? (string)$req['to'] : date('Y-m-d');
        $fromDate = isset($req['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['from'])
            ? (string)$req['from']
            : date('Y-m-d', strtotime($toDate . ' -13 days'));

        $profile = nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta);
        $daysMap = array();

        $curTs = strtotime($fromDate);
        $endTs = strtotime($toDate);
        while ($curTs <= $endTs && count($daysMap) <= 45) {
            $dk = date('Y-m-d', $curTs);
            $daysMap[$dk] = array(
                'date'        => $dk,
                'total'       => 0,
                'workoutBurn' => 0,
                'workouts'    => array(),
                'steps'       => null,
                'stepsKcal'   => 0,
                'proteinG'    => 0.0,
                'carbsG'      => 0.0,
                'fatG'        => 0.0
            );
            $curTs = strtotime('+1 day', $curTs);
        }

        $stE = $conn->prepare("SELECT * FROM tl_nutrition_entries WHERE owner_key = :ok AND log_date >= :fd AND log_date <= :td");
        $stE->execute(array(':ok' => $ownerKey, ':fd' => $fromDate, ':td' => $toDate));
        while ($r = $stE->fetch(PDO::FETCH_ASSOC)) {
            $d = $r['log_date'];
            if (!isset($daysMap[$d])) continue;
            $daysMap[$d]['total'] += (int)$r['calories'];
            $daysMap[$d]['proteinG'] += (float)(nutMacroGrams($r['quantity'], $r['unit'], $r['basis_protein']) ?? 0);
            $daysMap[$d]['carbsG']   += (float)(nutMacroGrams($r['quantity'], $r['unit'], $r['basis_carbs']) ?? 0);
            $daysMap[$d]['fatG']     += (float)(nutMacroGrams($r['quantity'], $r['unit'], $r['basis_fat']) ?? 0);
        }

        if ($runnerMeta['is_member']) {
            $rlWorkouts = nutFetchRunlogWorkoutsRange($conn, $runnerMeta['runner_id'], $fromDate, $toDate, $profile['weightKg'], $lang);
            foreach ($rlWorkouts as $rw) {
                $d = $rw['date'];
                if (!isset($daysMap[$d])) continue;
                $daysMap[$d]['workoutBurn'] += (int)$rw['calories'];
                $daysMap[$d]['workouts'][] = $rw;
            }
        }

        $stW = $conn->prepare("SELECT * FROM tl_nutrition_manual_workouts WHERE owner_key = :ok AND workout_date >= :fd AND workout_date <= :td");
        $stW->execute(array(':ok' => $ownerKey, ':fd' => $fromDate, ':td' => $toDate));
        while ($w = $stW->fetch(PDO::FETCH_ASSOC)) {
            $d = $w['workout_date'];
            if (!isset($daysMap[$d])) continue;
            $daysMap[$d]['workoutBurn'] += (int)$w['calories'];
            $daysMap[$d]['workouts'][] = array(
                'type'        => (string)$w['sport_type'],
                'customName'  => $w['custom_name'] !== null ? nutDecode4Byte((string)$w['custom_name']) : null,
                'durationMin' => (float)$w['duration_min'],
                'intensity'   => (string)$w['intensity'],
                'distanceKm'  => $w['distance_km'] !== null ? (float)$w['distance_km'] : null,
                'calories'    => (int)$w['calories']
            );
        }

        $stS = $conn->prepare("SELECT step_date, steps FROM tl_nutrition_daily_steps WHERE owner_key = :ok AND step_date >= :fd AND step_date <= :td");
        $stS->execute(array(':ok' => $ownerKey, ':fd' => $fromDate, ':td' => $toDate));
        while ($sr = $stS->fetch(PDO::FETCH_ASSOC)) {
            $d = $sr['step_date'];
            if (!isset($daysMap[$d])) continue;
            $steps = (int)$sr['steps'];
            $daysMap[$d]['steps'] = $steps;
            // קיזוז צעדים שבתוך אימון למניעת ספירה כפולה
            $woSteps = 0;
            foreach ($daysMap[$d]['workouts'] as $wo) {
                if ($wo['type'] === 'run' && !empty($wo['distanceKm'])) $woSteps += (int)round($wo['distanceKm'] * 900);
                elseif ($wo['type'] === 'walk' && !empty($wo['distanceKm'])) $woSteps += (int)round($wo['distanceKm'] * 1300);
                else $woSteps += (int)round(((float)$wo['durationMin']) * 55);
            }
            $outside = max(0, $steps - $woSteps);
            $daysMap[$d]['stepsKcal'] = (int)round($outside * $profile['weightKg'] * 0.00057);
        }

        foreach ($daysMap as &$dm) {
            $dm['proteinG'] = round($dm['proteinG'], 1);
            $dm['carbsG']   = round($dm['carbsG'], 1);
            $dm['fatG']     = round($dm['fatG'], 1);
        }

        nutRespond(true, array(
            'days'        => array_values($daysMap),
            'dailyTarget' => $profile['dailyTarget'],
            'baseBurn'    => $profile['baseBurn']
        ));
    }

    // -----------------------------------------------------------------
    // 3. הוספת מאכל בודד או רשימת רכיבים מחישוב אוטומטי
    // -----------------------------------------------------------------
    if ($action === 'add_entries') {
        $date = isset($req['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['date']) ? (string)$req['date'] : date('Y-m-d');
        $meal = isset($req['meal']) ? trim((string)$req['meal']) : 'lunch';
        $validMeals = array('breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'dinner', 'night_snack');
        if (!in_array($meal, $validMeals, true)) $meal = 'lunch';

        $items = isset($req['items']) && is_array($req['items']) ? $req['items'] : array();
        if (empty($items)) {
            nutRespond(false, array(), 'אין פריטים להוספה.');
        }

        // שמירה אופציונלית ב"המאכלים שלי"
        if (!empty($req['save_custom']) && is_array($req['save_custom'])) {
            $sc = $req['save_custom'];
            $cfName = trim((string)($sc['name'] ?? ''));
            if ($cfName !== '') {
                $conn->prepare("
                    INSERT INTO tl_nutrition_custom_foods
                        (owner_key, name, kcal_per_100g, kcal_per_unit, protein_g, carbs_g, fat_g, unit_label, created_at)
                    VALUES
                        (:ok, :nm, :k100, :ku, :p, :c, :f, :ul, NOW())
                ")->execute(array(
                    ':ok'   => $ownerKey,
                    ':nm'   => nutEncode4Byte($cfName),
                    ':k100' => isset($sc['kcalPer100g']) && $sc['kcalPer100g'] !== null ? (float)$sc['kcalPer100g'] : null,
                    ':ku'   => isset($sc['kcalPerUnit']) && $sc['kcalPerUnit'] !== null ? (float)$sc['kcalPerUnit'] : null,
                    ':p'    => isset($sc['proteinG']) && $sc['proteinG'] !== null ? (float)$sc['proteinG'] : null,
                    ':c'    => isset($sc['carbsG']) && $sc['carbsG'] !== null ? (float)$sc['carbsG'] : null,
                    ':f'    => isset($sc['fatG']) && $sc['fatG'] !== null ? (float)$sc['fatG'] : null,
                    ':ul'   => !empty($sc['unitLabel']) ? nutEncode4Byte(trim((string)$sc['unitLabel'])) : null
                ));
            }
        }

        $stIns = $conn->prepare("
            INSERT INTO tl_nutrition_entries
                (owner_key, log_date, meal, food_name, quantity, unit, unit_label, basis_kcal, basis_protein, basis_carbs, basis_fat, calories, created_at)
            VALUES
                (:ok, :dt, :ml, :fn, :qt, :un, :ul, :bk, :bp, :bc, :bf, :cal, NOW())
        ");

        $totalAdded = 0;
        foreach ($items as $it) {
            $fn = trim((string)($it['foodName'] ?? ''));
            $qt = max(0.01, (float)($it['quantity'] ?? 1));
            $un = in_array(($it['unit'] ?? 'g'), array('g', 'ml', 'unit'), true) ? $it['unit'] : 'g';
            $ul = ($un === 'unit' && !empty($it['unitLabel'])) ? nutEncode4Byte(trim((string)$it['unitLabel'])) : null;
            if ($fn === '') continue;

            if (isset($it['basisKcal'])) {
                $bk = max(0, (float)$it['basisKcal']);
                $cal = (int)round($bk * ($un === 'unit' ? $qt : ($qt / 100.0)));
                $bp = isset($it['basisProtein']) && $it['basisProtein'] !== null ? (float)$it['basisProtein'] : null;
                $bc = isset($it['basisCarbs']) && $it['basisCarbs'] !== null ? (float)$it['basisCarbs'] : null;
                $bf = isset($it['basisFat']) && $it['basisFat'] !== null ? (float)$it['basisFat'] : null;
            } else {
                $cal = max(0, (int)round((float)($it['calories'] ?? 0)));
                $bk  = $un === 'unit' ? ($cal / $qt) : (($cal * 100.0) / $qt);
                $bp  = isset($it['proteinG']) && $it['proteinG'] !== null ? ($un === 'unit' ? ((float)$it['proteinG'] / $qt) : (((float)$it['proteinG'] * 100.0) / $qt)) : null;
                $bc  = isset($it['carbsG']) && $it['carbsG'] !== null ? ($un === 'unit' ? ((float)$it['carbsG'] / $qt) : (((float)$it['carbsG'] * 100.0) / $qt)) : null;
                $bf  = isset($it['fatG']) && $it['fatG'] !== null ? ($un === 'unit' ? ((float)$it['fatG'] / $qt) : (((float)$it['fatG'] * 100.0) / $qt)) : null;
            }

            $stIns->execute(array(
                ':ok'  => $ownerKey,
                ':dt'  => $date,
                ':ml'  => $meal,
                ':fn'  => nutEncode4Byte($fn),
                ':qt'  => $qt,
                ':un'  => $un,
                ':ul'  => $ul,
                ':bk'  => round($bk, 2),
                ':bp'  => $bp !== null ? round($bp, 2) : null,
                ':bc'  => $bc !== null ? round($bc, 2) : null,
                ':bf'  => $bf !== null ? round($bf, 2) : null,
                ':cal' => $cal
            ));
            $totalAdded += $cal;
        }

        nutRespond(true, array('total_calories' => $totalAdded));
    }

    // -----------------------------------------------------------------
    // 4. עריכה / העברה בין ארוחות / מחיקה של רשומת אוכל
    // -----------------------------------------------------------------
    if ($action === 'update_entry') {
        $id = (int)($req['id'] ?? 0);
        $fn = trim((string)($req['foodName'] ?? ''));
        $qt = max(0.01, (float)($req['quantity'] ?? 1));
        $un = in_array(($req['unit'] ?? 'g'), array('g', 'ml', 'unit'), true) ? $req['unit'] : 'g';
        $ml = trim((string)($req['meal'] ?? 'lunch'));
        $bk = max(0, (float)($req['basisKcal'] ?? 0));
        $cal = (int)round($bk * ($un === 'unit' ? $qt : ($qt / 100.0)));

        $conn->prepare("
            UPDATE tl_nutrition_entries
            SET meal = :ml, food_name = :fn, quantity = :qt, basis_kcal = :bk,
                basis_protein = :bp, basis_carbs = :bc, basis_fat = :bf, calories = :cal
            WHERE id = :id AND owner_key = :ok
        ")->execute(array(
            ':ml'  => $ml,
            ':fn'  => nutEncode4Byte($fn),
            ':qt'  => $qt,
            ':bk'  => $bk,
            ':bp'  => isset($req['basisProtein']) && $req['basisProtein'] !== null && $req['basisProtein'] !== '' ? (float)$req['basisProtein'] : null,
            ':bc'  => isset($req['basisCarbs']) && $req['basisCarbs'] !== null && $req['basisCarbs'] !== '' ? (float)$req['basisCarbs'] : null,
            ':bf'  => isset($req['basisFat']) && $req['basisFat'] !== null && $req['basisFat'] !== '' ? (float)$req['basisFat'] : null,
            ':cal' => $cal,
            ':id'  => $id,
            ':ok'  => $ownerKey
        ));
        nutRespond(true);
    }

    if ($action === 'move_entry') {
        $id = (int)($req['id'] ?? 0);
        $ml = trim((string)($req['meal'] ?? 'lunch'));
        $validMeals = array('breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'dinner', 'night_snack');
        if (in_array($ml, $validMeals, true) && $id > 0) {
            $conn->prepare("UPDATE tl_nutrition_entries SET meal = :ml WHERE id = :id AND owner_key = :ok")
                 ->execute(array(':ml' => $ml, ':id' => $id, ':ok' => $ownerKey));
        }
        nutRespond(true);
    }

    if ($action === 'delete_entry') {
        $id = (int)($req['id'] ?? 0);
        $conn->prepare("DELETE FROM tl_nutrition_entries WHERE id = :id AND owner_key = :ok")
             ->execute(array(':id' => $id, ':ok' => $ownerKey));
        nutRespond(true);
    }

    if ($action === 'delete_custom_food') {
        $id = (int)($req['id'] ?? 0);
        $conn->prepare("DELETE FROM tl_nutrition_custom_foods WHERE id = :id AND owner_key = :ok")
             ->execute(array(':id' => $id, ':ok' => $ownerKey));
        nutRespond(true);
    }

    // -----------------------------------------------------------------
    // 5. שמירת פרופיל, יעדים ותקציבי ארוחות + רישום אוטומטי ביומן השקילות
    // -----------------------------------------------------------------
    if ($action === 'save_profile') {
        nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta);

        $sex        = ($req['sex'] ?? 'male') === 'female' ? 'female' : 'male';
        $age        = min(105, max(12, (int)($req['age'] ?? 35)));
        $weightKg   = min(250.0, max(30.0, round((float)($req['weightKg'] ?? 72.0), 1)));
        $targetWt   = (isset($req['targetWeightKg']) && $req['targetWeightKg'] !== '' && $req['targetWeightKg'] !== null && (float)$req['targetWeightKg'] >= 30)
            ? round((float)$req['targetWeightKg'], 1)
            : null;
        $heightCm   = min(240.0, max(110.0, round((float)($req['heightCm'] ?? 174.0), 1)));
        $goalMode   = in_array(($req['goalMode'] ?? 'maintain'), array('lose', 'maintain', 'gain'), true) ? $req['goalMode'] : 'maintain';
        $baseBurn   = min(8000, max(800, (int)($req['baseBurn'] ?? nutCalcBmr($sex, $weightKg, $heightCm, $age))));
        $dailyTgt   = min(12000, max(800, (int)($req['dailyTarget'] ?? ($baseBurn + 400))));
        $stepsGoal  = min(100000, max(1000, (int)($req['stepsGoal'] ?? 10000)));
        $profName   = trim((string)($req['profileName'] ?? $runnerMeta['member_name']));

        if (!empty($req['autoSplitMeals'])) {
            $b1 = (int)round($dailyTgt * 0.27);
            $b2 = (int)round($dailyTgt * 0.06);
            $b3 = (int)round($dailyTgt * 0.29);
            $b4 = (int)round($dailyTgt * 0.06);
            $b6 = (int)round($dailyTgt * 0.06);
            $b5 = max(100, $dailyTgt - ($b1 + $b2 + $b3 + $b4 + $b6));
        } else {
            $b1 = max(0, (int)($req['breakfastBudget'] ?? round($dailyTgt * 0.27)));
            $b2 = max(0, (int)($req['morningSnackBudget'] ?? round($dailyTgt * 0.06)));
            $b3 = max(0, (int)($req['lunchBudget'] ?? round($dailyTgt * 0.29)));
            $b4 = max(0, (int)($req['afternoonSnackBudget'] ?? round($dailyTgt * 0.06)));
            $b5 = max(0, (int)($req['dinnerBudget'] ?? round($dailyTgt * 0.26)));
            $b6 = max(0, (int)($req['nightSnackBudget'] ?? round($dailyTgt * 0.06)));
        }

        $conn->prepare("
            UPDATE tl_nutrition_profiles
            SET runner_id = :rid, profile_name = :nm, sex = :sx, age = :ag, weight_kg = :wt,
                target_weight_kg = :tw, height_cm = :ht, goal_mode = :gm, daily_target = :dt,
                base_burn = :bb, breakfast_budget = :b1, morning_snack_budget = :b2,
                lunch_budget = :b3, afternoon_snack_budget = :b4, dinner_budget = :b5,
                night_snack_budget = :b6, steps_goal = :sg, onboarded = 1
            WHERE owner_key = :ok
        ")->execute(array(
            ':rid' => (int)$runnerMeta['runner_id'],
            ':nm'  => nutEncode4Byte($profName),
            ':sx'  => $sex,
            ':ag'  => $age,
            ':wt'  => $weightKg,
            ':tw'  => $targetWt,
            ':ht'  => $heightCm,
            ':gm'  => $goalMode,
            ':dt'  => $dailyTgt,
            ':bb'  => $baseBurn,
            ':b1'  => $b1, ':b2' => $b2, ':b3' => $b3, ':b4' => $b4, ':b5' => $b5, ':b6' => $b6,
            ':sg'  => $stepsGoal,
            ':ok'  => $ownerKey
        ));

        // תיעוד המשקל המעודכן גם ביומן השקילות היומי למעקב מגמה!
        $today = date('Y-m-d');
        $conn->prepare("
            INSERT INTO tl_nutrition_weight_log (owner_key, log_date, weight_kg, note, created_at)
            VALUES (:ok, :dt, :wt, '', NOW())
            ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg)
        ")->execute(array(':ok' => $ownerKey, ':dt' => $today, ':wt' => $weightKg));

        nutRespond(true, array('settings' => nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta)));
    }

    // -----------------------------------------------------------------
    // 6. עדכון מהיר של יעד קלוריות יומי מהדשבורד
    // -----------------------------------------------------------------
    if ($action === 'set_daily_target') {
        $profile = nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta);
        $newTarget = min(12000, max(800, (int)($req['dailyTarget'] ?? $profile['dailyTarget'])));
        $conn->prepare("UPDATE tl_nutrition_profiles SET daily_target = :dt WHERE owner_key = :ok")
             ->execute(array(':dt' => $newTarget, ':ok' => $ownerKey));
        nutRespond(true);
    }

    // -----------------------------------------------------------------
    // 7. הוספת שקילה חדשה למעקב משקל ומגמות
    // -----------------------------------------------------------------
    if ($action === 'log_weight') {
        $dt = isset($req['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['date']) ? (string)$req['date'] : date('Y-m-d');
        $wt = min(250.0, max(30.0, round((float)($req['weightKg'] ?? 0), 1)));
        $nt = trim((string)($req['note'] ?? ''));

        $conn->prepare("
            INSERT INTO tl_nutrition_weight_log (owner_key, log_date, weight_kg, note, created_at)
            VALUES (:ok, :dt, :wt, :nt, NOW())
            ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg), note = VALUES(note)
        ")->execute(array(':ok' => $ownerKey, ':dt' => $dt, ':wt' => $wt, ':nt' => nutEncode4Byte($nt)));

        // אם השקילה מהיום (או האחרונה) — נעדכן גם את המשקל הנוכחי בפרופיל לחישוב מדויק של חלבון ושריפה!
        if ($dt >= date('Y-m-d', strtotime('-2 days'))) {
            $conn->prepare("UPDATE tl_nutrition_profiles SET weight_kg = :wt WHERE owner_key = :ok")
                 ->execute(array(':wt' => $wt, ':ok' => $ownerKey));
        }
        nutRespond(true);
    }

    // -----------------------------------------------------------------
    // 8. הוספה / מחיקה של אימון משלים ידני + עדכון צעדים
    // -----------------------------------------------------------------
    if ($action === 'save_workout') {
        $profile = nutLoadOrCreateProfile($conn, $ownerKey, $runnerMeta);
        $dt  = isset($req['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['date']) ? (string)$req['date'] : date('Y-m-d');
        $sp  = trim((string)($req['type'] ?? 'run'));
        $cn  = ($sp === 'other' && !empty($req['customName'])) ? nutEncode4Byte(trim((string)$req['customName'])) : null;
        $dur = max(1, (float)($req['durationMin'] ?? 45));
        $int = in_array(($req['intensity'] ?? 'moderate'), array('light', 'moderate', 'hard'), true) ? $req['intensity'] : 'moderate';
        $dst = (isset($req['distanceKm']) && $req['distanceKm'] !== '' && $req['distanceKm'] !== null && (float)$req['distanceKm'] > 0)
            ? round((float)$req['distanceKm'], 2)
            : null;
        $isMan = (isset($req['manualCalories']) && $req['manualCalories'] !== null && $req['manualCalories'] !== '');
        $kcal = $isMan ? max(0, (int)$req['manualCalories']) : nutWorkoutKcal($sp, $int, $dur, $dst, $profile['weightKg']);

        $id = isset($req['id']) ? (int)$req['id'] : 0;
        if ($id > 0) {
            $conn->prepare("
                UPDATE tl_nutrition_manual_workouts
                SET sport_type = :sp, custom_name = :cn, duration_min = :dur, intensity = :in,
                    distance_km = :ds, calories = :kc, is_manual_kcal = :im
                WHERE id = :id AND owner_key = :ok
            ")->execute(array(':sp' => $sp, ':cn' => $cn, ':dur' => $dur, ':in' => $int, ':ds' => $dst, ':kc' => $kcal, ':im' => $isMan ? 1 : 0, ':id' => $id, ':ok' => $ownerKey));
        } else {
            $conn->prepare("
                INSERT INTO tl_nutrition_manual_workouts
                    (owner_key, workout_date, sport_type, custom_name, duration_min, intensity, distance_km, calories, is_manual_kcal, created_at)
                VALUES
                    (:ok, :dt, :sp, :cn, :dur, :in, :ds, :kc, :im, NOW())
            ")->execute(array(':ok' => $ownerKey, ':dt' => $dt, ':sp' => $sp, ':cn' => $cn, ':dur' => $dur, ':in' => $int, ':ds' => $dst, ':kc' => $kcal, ':im' => $isMan ? 1 : 0));
        }
        nutRespond(true);
    }

    if ($action === 'delete_workout') {
        $id = (int)($req['id'] ?? 0);
        if ($id > 0) {
            $conn->prepare("DELETE FROM tl_nutrition_manual_workouts WHERE id = :id AND owner_key = :ok")
                 ->execute(array(':id' => $id, ':ok' => $ownerKey));
        }
        nutRespond(true);
    }

    if ($action === 'set_steps') {
        $dt = isset($req['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$req['date']) ? (string)$req['date'] : date('Y-m-d');
        $st = min(200000, max(0, (int)($req['steps'] ?? 0)));
        $conn->prepare("
            INSERT INTO tl_nutrition_daily_steps (owner_key, step_date, steps, updated_at)
            VALUES (:ok, :dt, :st, NOW())
            ON DUPLICATE KEY UPDATE steps = VALUES(steps), updated_at = NOW()
        ")->execute(array(':ok' => $ownerKey, ':dt' => $dt, ':st' => $st));
        nutRespond(true);
    }

    // -----------------------------------------------------------------
    // 9. ניתוח תמונת צלחת / טקסט מורכב ב-Gemini AI — לחברי מועדון מחוברים בלבד (מכסה 30/יום)!
    // -----------------------------------------------------------------
    if ($action === 'analyze_photo_ai' || $action === 'analyze_text_ai') {
        if (!$runnerMeta['is_member'] || (int)$runnerMeta['runner_id'] <= 0) {
            nutRespond(false, array(),
                'ניתוח ארוחה ב-AI זמין לחברי מועדון רצי הבירה המחוברים ליומן הריצות בלבד. ניתן להתחבר או להשתמש במנוע החיפוש והתיאור המהיר.',
                'AUTH_REQUIRED');
        }

        if ($action === 'analyze_photo_ai') {
            $b64  = isset($req['imageBase64']) ? trim((string)$req['imageBase64']) : '';
            $mime = isset($req['mimeType']) ? trim((string)$req['mimeType']) : 'image/jpeg';
            $note = isset($req['note']) ? trim((string)$req['note']) : '';
            if (!in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
                nutRespond(false, array(), 'נא להעלות תמונת JPEG או PNG.', 'BAD_IMAGE');
            }
            if (strlen($b64) < 100 || strlen($b64) > 8500000) {
                nutRespond(false, array(), 'קובץ התמונה אינו תקין או גדול מדי.', 'BAD_IMAGE');
            }
            $resAi = nutCallGeminiAnalyze($conn, (int)$runnerMeta['runner_id'], 'photo', $note, $b64, $mime, $lang);
            nutRespond(true, $resAi);
        } else {
            $desc = isset($req['description']) ? trim((string)$req['description']) : '';
            if (mb_strlen($desc, 'UTF-8') < 2) {
                nutRespond(false, array(), 'נא לתאר את הארוחה.', 'BAD_INPUT');
            }
            $resAi = nutCallGeminiAnalyze($conn, (int)$runnerMeta['runner_id'], 'text', $desc, '', '', $lang);
            nutRespond(true, $resAi);
        }
    }

    nutRespond(false, array(), 'פעולה לא מוכרת.');
} catch (Exception $e) {
    // לעולם לא מפיל את העמוד — מחזיר JSON נקי עם הודעת שגיאה בעברית
    nutRespond(false, array(), 'אירעה שגיאה זמנית בתקשורת — נא לנסות שוב או להשתמש במנוע המהיר.', 'SERVER_ERROR');
}
