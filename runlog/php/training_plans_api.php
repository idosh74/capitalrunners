<?php
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/ajax_page_init.php')) {
    require_once __DIR__ . '/ajax_page_init.php';
} elseif (file_exists(__DIR__ . '/html_page_init.php')) {
    require_once __DIR__ . '/html_page_init.php';
} else {
    require_once 'constants.php';
    require_once 'utils.php';
}

if (file_exists(__DIR__ . '/garmin_config.php')) {
    require_once __DIR__ . '/garmin_config.php';
}

function tpGetConnection() {
    if (file_exists(__DIR__ . '/db_secure_connect.php')) {
        require_once __DIR__ . '/db_secure_connect.php';
    }
    if (function_exists('rlGetPdoConnection')) {
        return rlGetPdoConnection();
    }
    if (function_exists('getConnection')) {
        return getConnection();
    }
    throw new Exception('חיבור למסד הנתונים אינו זמין.');
}

function tpGetAuth($conn) {
    global $memberAuthentication;
    $runnerId = 0;
    $isCoach = false;
    $isAdmin = false;

    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        if (method_exists($memberAuthentication, 'getMemberId')) {
            $runnerId = (int)$memberAuthentication->getMemberId();
        }
        if (method_exists($memberAuthentication, 'isCoach')) {
            $isCoach = ((int)$memberAuthentication->isCoach() === 1);
        }
        if (method_exists($memberAuthentication, 'isAdmin')) {
            $isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
        }
    }
    if ($runnerId <= 0) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id') as $k) {
            if (!empty($_SESSION[$k]) && (int)$_SESSION[$k] > 0) {
                $runnerId = (int)$_SESSION[$k];
                break;
            }
        }
    }
    if ($runnerId > 0 && !$isCoach && !$isAdmin) {
        try {
            $st = $conn->prepare("SELECT * FROM tl_runners WHERE id = :id LIMIT 1");
            $st->execute(array(':id' => $runnerId));
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                foreach (array('m_is_coach', 'is_coach', 'coach') as $cc) {
                    if (!empty($r[$cc])) $isCoach = true;
                }
                foreach (array('m_is_admin', 'is_admin', 'admin') as $ac) {
                    if (!empty($r[$ac])) $isAdmin = true;
                }
            }
        } catch (Exception $e) {}
    }
    return array(
        'runner_id' => $runnerId,
        'is_coach'  => $isCoach,
        'is_admin'  => $isAdmin
    );
}

function tpEnsureTables($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_training_plans (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        plan_name VARCHAR(180) NOT NULL,
        description TEXT NULL,
        plan_color VARCHAR(24) NOT NULL DEFAULT '#6d28d9',
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        target_race_id INT NULL,
        target_race_name VARCHAR(255) NOT NULL DEFAULT '',
        target_race_date DATE NULL,
        target_race_distance DECIMAL(6,3) NOT NULL DEFAULT 42.195,
        coach_race_plan TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_tp_dates (is_active, start_date, end_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_training_plan_races (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        plan_id INT NOT NULL,
        race_name VARCHAR(255) NOT NULL,
        race_date DATE NULL,
        race_distance DECIMAL(6,3) NOT NULL DEFAULT 21.097,
        coach_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tpr_plan (plan_id, race_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_training_plan_workouts (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        plan_id INT NOT NULL,
        workout_date DATE NOT NULL,
        run_type_id INT NOT NULL DEFAULT 1,
        title VARCHAR(220) NOT NULL DEFAULT '',
        planned_distance_km DECIMAL(6,2) NOT NULL DEFAULT 0.00,
        warmup_km DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        cooldown_km DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        repeats_count INT NOT NULL DEFAULT 0,
        rep_distance_m INT NOT NULL DEFAULT 0,
        rest_sec INT NOT NULL DEFAULT 0,
        garmin_steps_json TEXT NULL,
        target_pace_hint VARCHAR(120) NOT NULL DEFAULT '',
        details TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_tpw_plan_date (plan_id, workout_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    // PRIMARY KEY על runner_id אוכף שבכל רגע נתון מתאמן משויך לתוכנית אחת בלבד!
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_plan_assignments (
        runner_id INT NOT NULL PRIMARY KEY,
        plan_id INT NOT NULL,
        assigned_by INT NOT NULL DEFAULT 0,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_rpa_plan (plan_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_garmin_pushed_workouts (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        plan_workout_id INT NOT NULL,
        workout_date DATE NOT NULL,
        garmin_workout_id VARCHAR(64) NOT NULL DEFAULT '',
        garmin_schedule_id VARCHAR(64) NOT NULL DEFAULT '',
        pushed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        cleaned_at DATETIME NULL DEFAULT NULL,
        UNIQUE KEY uq_gpw_runner_pw (runner_id, plan_workout_id),
        INDEX idx_gpw_cleanup (runner_id, cleaned_at, workout_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    try {
        $chkCleanCol = $conn->query("SHOW COLUMNS FROM tl_garmin_pushed_workouts LIKE 'cleaned_at'");
        if ($chkCleanCol && $chkCleanCol->fetchColumn() === false) {
            $conn->exec("ALTER TABLE tl_garmin_pushed_workouts ADD COLUMN cleaned_at DATETIME NULL DEFAULT NULL");
        }
    } catch (Exception $ignore) {}

    try {
        $chkStepsCol = $conn->query("SHOW COLUMNS FROM tl_training_plan_workouts LIKE 'garmin_steps_json'");
        if ($chkStepsCol && $chkStepsCol->fetchColumn() === false) {
            $conn->exec("ALTER TABLE tl_training_plan_workouts ADD COLUMN garmin_steps_json TEXT NULL AFTER rest_sec");
        }
    } catch (Exception $ignore) {}

    // וידוא טבלאות הדשבורד לסנכרון מרוץ מטרה ומרוצי ביניים
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_dashboard_goals (
        runner_id INT NOT NULL PRIMARY KEY,
        weekly_km_goal DECIMAL(6,1) NOT NULL DEFAULT 80.0,
        target_pace_sec INT NOT NULL DEFAULT 270,
        target_race_id INT NULL,
        target_race_name VARCHAR(255) NOT NULL DEFAULT '',
        target_race_date DATE NULL,
        target_race_distance DECIMAL(6,3) NOT NULL DEFAULT 42.195,
        coach_race_plan TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_secondary_races (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        race_name VARCHAR(255) NOT NULL,
        race_date DATE NULL,
        race_distance DECIMAL(6,3) NOT NULL DEFAULT 21.097,
        target_pace_sec INT NOT NULL DEFAULT 0,
        coach_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sec_runner (runner_id, race_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}


/**
 * שליפת רשימת מרוצים עתידיים בלבד מתוך tl_races (כולל חיבור ל-tl_race_type להסקת מרחק אוטומטית)
 */
function tpLoadFutureOfficialRaces($conn) {
    $out = array();
    $seenKeys = array();

    try {
        $hasRaces = false;
        $stChk = $conn->query("SHOW TABLES LIKE 'tl_races'");
        if ($stChk && $stChk->fetchColumn() !== false) $hasRaces = true;

        if ($hasRaces) {
            $hasRaceType = false;
            $stRt = $conn->query("SHOW TABLES LIKE 'tl_race_type'");
            if ($stRt && $stRt->fetchColumn() !== false) $hasRaceType = true;

            $rCols = array();
            $stCols = $conn->query("SHOW COLUMNS FROM tl_races");
            while ($stCols && ($cr = $stCols->fetch(PDO::FETCH_ASSOC))) {
                $rCols[strtolower($cr['Field'])] = $cr['Field'];
            }

            $distSelect = "0 AS raw_dist";
            foreach (array('distance', 'race_distance', 'distance_km', 'km') as $dc) {
                if (isset($rCols[$dc])) {
                    $distSelect = "COALESCE(tl_races.`" . $rCols[$dc] . "`, 0) AS raw_dist";
                    break;
                }
            }

            if ($hasRaceType && isset($rCols['type_id'])) {
                $sql = "
                    SELECT tl_races.id,
                           tl_races.race_name AS base_name,
                           COALESCE(tl_race_type.type, '') AS type_label,
                           CONCAT(tl_races.race_name, COALESCE(CONCAT(' - ', tl_race_type.type), '')) AS full_name,
                           DATE_FORMAT(tl_races.race_date, '%Y-%m-%d') AS race_date,
                           $distSelect
                    FROM tl_races
                    LEFT JOIN tl_race_type ON tl_races.type_id = tl_race_type.id
                    WHERE DATE(tl_races.race_date) >= CURDATE()
                    ORDER BY tl_races.race_date ASC, tl_races.id ASC
                    LIMIT 150
                ";
            } else {
                $sql = "
                    SELECT tl_races.id,
                           tl_races.race_name AS base_name,
                           '' AS type_label,
                           tl_races.race_name AS full_name,
                           DATE_FORMAT(tl_races.race_date, '%Y-%m-%d') AS race_date,
                           $distSelect
                    FROM tl_races
                    WHERE DATE(tl_races.race_date) >= CURDATE()
                    ORDER BY tl_races.race_date ASC, tl_races.id ASC
                    LIMIT 150
                ";
            }

            $st = $conn->query($sql);
            while ($st && ($r = $st->fetch(PDO::FETCH_ASSOC))) {
                $fullName = trim((string)$r['full_name']);
                $baseName = trim((string)$r['base_name']);
                $typeLbl  = trim((string)$r['type_label']);
                $rDate    = trim((string)$r['race_date']);
                if ($fullName === '' || $rDate === '' || $rDate < date('Y-m-d')) continue;

                $distKm = (float)$r['raw_dist'];
                if ($distKm <= 0) {
                    $distKm = tpInferDistanceFromRaceText($typeLbl . ' ' . $fullName);
                }

                $dedupKey = mb_strtolower($baseName, 'UTF-8') . '|' . $rDate . '|' . round($distKm, 1);
                $seenKeys[$dedupKey] = true;

                $out[] = array(
                    'id'            => (int)$r['id'],
                    'race_name'     => $fullName,
                    'base_name'     => $baseName !== '' ? $baseName : $fullName,
                    'race_date'     => $rDate,
                    'race_distance' => $distKm
                );
            }
        }
    } catch (Exception $e) {}

    return $out;
}

function tpInferDistanceFromRaceText($txt) {
    $txt = trim((string)$txt);
    if (preg_match('/חצי\s*מרתון|21\.1|21\.097|half/iu', $txt)) return 21.097;
    if (preg_match('/מרתון|42\.2|42\.195|marathon/iu', $txt)) return 42.195;
    if (preg_match('/(?<!\d)15(?:\s*ק|\s*km|k|\b)/iu', $txt)) return 15.0;
    if (preg_match('/(?<!\d)10(?:\s*ק|\s*km|k|\b)/iu', $txt)) return 10.0;
    if (preg_match('/(?<!\d)5(?:\s*ק|\s*km|k|\b)/iu', $txt)) return 5.0;
    if (preg_match('/(?<!\d)30(?:\s*ק|\s*km|k|\b)/iu', $txt)) return 30.0;
    return 42.195;
}

/**
 * יצירת מרוץ חדש בטבלת tl_races של המועדון (בצורה בטוחה ודינמית לפי עמודות הטבלה הקיימות)
 */
function tpCreateOfficialClubRace($conn, $raceName, $raceDate, $raceDistanceKm) {
    $raceName = trim((string)$raceName);
    $raceDate = trim((string)$raceDate);
    $distKm   = (float)$raceDistanceKm > 0 ? (float)$raceDistanceKm : 42.195;

    if ($raceName === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raceDate)) {
        return 0;
    }

    try {
        $stChkTbl = $conn->query("SHOW TABLES LIKE 'tl_races'");
        if (!$stChkTbl || $stChkTbl->fetchColumn() === false) {
            return 0;
        }

        $colsMeta = array();
        $stCols = $conn->query("SHOW COLUMNS FROM tl_races");
        while ($stCols && ($c = $stCols->fetch(PDO::FETCH_ASSOC))) {
            $colsMeta[strtolower($c['Field'])] = $c;
        }
        if (!isset($colsMeta['race_name']) || !isset($colsMeta['race_date'])) {
            return 0;
        }

        // ניסיון להתאים type_id מתוך tl_race_type לפי המרחק שנבחר
        $matchedTypeId = null;
        if (isset($colsMeta['type_id'])) {
            try {
                $stRtTbl = $conn->query("SHOW TABLES LIKE 'tl_race_type'");
                if ($stRtTbl && $stRtTbl->fetchColumn() !== false) {
                    $stTypes = $conn->query("SELECT id, type FROM tl_race_type ORDER BY id ASC");
                    $allTypes = $stTypes ? $stTypes->fetchAll(PDO::FETCH_ASSOC) : array();
                    foreach ($allTypes as $tr) {
                        $tLbl = (string)$tr['type'];
                        if (abs($distKm - 21.097) < 0.3 && preg_match('/חצי|21/u', $tLbl)) { $matchedTypeId = (int)$tr['id']; break; }
                        if (abs($distKm - 42.195) < 0.4 && preg_match('/מרתון|42/u', $tLbl) && !preg_match('/חצי/u', $tLbl)) { $matchedTypeId = (int)$tr['id']; break; }
                        if (abs($distKm - 15.0) < 0.3 && preg_match('/15/u', $tLbl)) { $matchedTypeId = (int)$tr['id']; break; }
                        if (abs($distKm - 10.0) < 0.3 && preg_match('/10/u', $tLbl)) { $matchedTypeId = (int)$tr['id']; break; }
                        if (abs($distKm - 5.0) < 0.3 && preg_match('/(?<!1)5/u', $tLbl)) { $matchedTypeId = (int)$tr['id']; break; }
                    }
                    if ($matchedTypeId === null && !empty($allTypes)) {
                        $matchedTypeId = (int)$allTypes[0]['id'];
                    }
                }
            } catch (Exception $ignoreType) {}
        }

        // בדיקה אם המרוץ כבר קיים באותו תאריך כדי למנוע כפילויות
        if ($matchedTypeId !== null && isset($colsMeta['type_id'])) {
            $stEx = $conn->prepare("SELECT id FROM tl_races WHERE race_name = :rn AND DATE(race_date) = :rd AND type_id = :tid LIMIT 1");
            $stEx->execute(array(':rn' => $raceName, ':rd' => $raceDate, ':tid' => $matchedTypeId));
        } else {
            $stEx = $conn->prepare("SELECT id FROM tl_races WHERE race_name = :rn AND DATE(race_date) = :rd LIMIT 1");
            $stEx->execute(array(':rn' => $raceName, ':rd' => $raceDate));
        }
        $exRow = $stEx->fetch(PDO::FETCH_ASSOC);
        if ($exRow && !empty($exRow['id'])) {
            return (int)$exRow['id'];
        }

        $insCols = array();
        $insPlaceholders = array();
        $insParams = array();

        foreach ($colsMeta as $lowName => $meta) {
            $colReal = $meta['Field'];
            $extra = strtolower((string)$meta['Extra']);
            if (strpos($extra, 'auto_increment') !== false) continue;

            if ($lowName === 'race_name') {
                $insCols[] = "`$colReal`";
                $insPlaceholders[] = ':race_name';
                $insParams[':race_name'] = $raceName;
            } elseif ($lowName === 'race_date') {
                $insCols[] = "`$colReal`";
                $insPlaceholders[] = ':race_date';
                $insParams[':race_date'] = $raceDate;
            } elseif ($lowName === 'type_id' && $matchedTypeId !== null) {
                $insCols[] = "`$colReal`";
                $insPlaceholders[] = ':type_id';
                $insParams[':type_id'] = $matchedTypeId;
            } elseif (in_array($lowName, array('distance', 'race_distance', 'distance_km', 'km'), true)) {
                $insCols[] = "`$colReal`";
                $insPlaceholders[] = ':dist_val';
                $insParams[':dist_val'] = $distKm;
            } elseif (strtoupper((string)$meta['Null']) === 'NO' && $meta['Default'] === null) {
                // מילוי ערך ברירת מחדל בטוח לעמודת חובה ללא Default
                $colType = strtolower((string)$meta['Type']);
                $pKey = ':req_' . preg_replace('/[^a-z0-9_]/', '', $lowName);
                $insCols[] = "`$colReal`";
                $insPlaceholders[] = $pKey;
                if (preg_match('/int|decimal|float|double|tinyint/', $colType)) {
                    $insParams[$pKey] = 0;
                } elseif (strpos($colType, 'date') !== false) {
                    $insParams[$pKey] = $raceDate;
                } else {
                    $insParams[$pKey] = '';
                }
            }
        }

        $sqlIns = "INSERT INTO tl_races (" . implode(', ', $insCols) . ") VALUES (" . implode(', ', $insPlaceholders) . ")";
        $stIns = $conn->prepare($sqlIns);
        $stIns->execute($insParams);
        return (int)$conn->lastInsertId();
    } catch (Exception $e) {
        return 0;
    }
}

function tpRunTypeLabel($typeId) {
    $map = array(
        1  => 'ריצה קלה',
        2  => 'ריצת קצב בינוני',
        3  => 'הפוגות',
        4  => 'ריצת קצב',
        5  => 'אימון עליות',
        6  => 'ריצה ארוכה',
        7  => 'פארטלק',
        8  => 'תחרות',
        9  => 'ספורט אחר',
        10 => 'אימון שבוטל',
        11 => 'יום מנוחה',
        12 => 'ריצת שטח',
        13 => 'אימון כח',
        14 => 'שחייה',
        15 => 'קרוספיט',
        16 => 'פילאטיס מכשירים'
    );
    return isset($map[(int)$typeId]) ? $map[(int)$typeId] : 'אימון ריצה';
}

function tpFormatPace($sec) {
    if ($sec <= 0) return '';
    $m = (int)floor($sec / 60);
    $s = (int)round($sec % 60);
    if ($s === 60) { $m++; $s = 0; }
    return $m . ':' . ($s < 10 ? '0' : '') . $s;
}

function tpSyncPlanRacesToRunnerDashboard($conn, $planRow, $intermRaces, $runnerId, $overwritePersonalNotes = false) {
    $runnerId = (int)$runnerId;
    if ($runnerId <= 0 || !$planRow) return;

    $tName = trim((string)$planRow['target_race_name']);
    $tDate = (!empty($planRow['target_race_date']) && $planRow['target_race_date'] !== '0000-00-00') ? $planRow['target_race_date'] : null;
    $tDist = (float)$planRow['target_race_distance'] > 0 ? (float)$planRow['target_race_distance'] : 42.195;
    $tId   = !empty($planRow['target_race_id']) ? (int)$planRow['target_race_id'] : null;
    $cPlan = trim((string)$planRow['coach_race_plan']);

    if ($tName !== '' || $cPlan !== '') {
        $stEx = $conn->prepare("SELECT weekly_km_goal, target_pace_sec, target_race_name, coach_race_plan FROM tl_runner_dashboard_goals WHERE runner_id = :rid LIMIT 1");
        $stEx->execute(array(':rid' => $runnerId));
        $ex = $stEx->fetch(PDO::FETCH_ASSOC);

        $wkm  = ($ex && (float)$ex['weekly_km_goal'] > 0) ? (float)$ex['weekly_km_goal'] : 80.0;
        $psec = ($ex && (int)$ex['target_pace_sec'] > 0) ? (int)$ex['target_pace_sec'] : 270;
        $finalName = ($tName !== '') ? $tName : ($ex ? (string)$ex['target_race_name'] : '');

        $existingPersonalNote = $ex ? trim((string)$ex['coach_race_plan']) : '';
        if ($overwritePersonalNotes && $cPlan !== '') {
            $finalPlan = $cPlan;
        } elseif ($existingPersonalNote !== '') {
            // שומרים על ההערה האישית שהמאמן כתב למתאמן בדשבורד / במכ״ם המאמן
            $finalPlan = $existingPersonalNote;
        } else {
            $finalPlan = $cPlan;
        }

        $stUp = $conn->prepare("
            INSERT INTO tl_runner_dashboard_goals
                (runner_id, weekly_km_goal, target_pace_sec, target_race_id, target_race_name, target_race_date, target_race_distance, coach_race_plan)
            VALUES
                (:rid, :wkm, :psec, :tid, :tname, :tdate, :tdist, :cplan)
            ON DUPLICATE KEY UPDATE
                target_race_id = VALUES(target_race_id),
                target_race_name = VALUES(target_race_name),
                target_race_date = VALUES(target_race_date),
                target_race_distance = VALUES(target_race_distance),
                coach_race_plan = VALUES(coach_race_plan)
        ");
        $stUp->execute(array(
            ':rid'   => $runnerId,
            ':wkm'   => $wkm,
            ':psec'  => $psec,
            ':tid'   => $tId,
            ':tname' => $finalName,
            ':tdate' => $tDate,
            ':tdist' => $tDist,
            ':cplan' => $finalPlan
        ));
    }

    // סנכרון מרוצי הביניים של התוכנית אל tl_runner_secondary_races (ללא יצירת כפילויות וללא דריסת הערה אישית אלא אם המאמן ביקש)
    if (!empty($intermRaces)) {
        $stChk = $conn->prepare("SELECT id, COALESCE(coach_notes, '') AS coach_notes FROM tl_runner_secondary_races WHERE runner_id = :rid AND race_name = :rn AND COALESCE(race_date, '') = COALESCE(:rd, '') LIMIT 1");
        $stIns = $conn->prepare("INSERT INTO tl_runner_secondary_races (runner_id, race_name, race_date, race_distance, target_pace_sec, coach_notes) VALUES (:rid, :rn, :rd, :dist, 0, :cn)");
        $stUpd = $conn->prepare("UPDATE tl_runner_secondary_races SET race_distance = :dist, coach_notes = :cn WHERE id = :id");

        foreach ($intermRaces as $ir) {
            $rn = trim((string)$ir['race_name']);
            if ($rn === '') continue;
            $rd = (!empty($ir['race_date']) && $ir['race_date'] !== '0000-00-00') ? $ir['race_date'] : null;
            $dist = (float)$ir['race_distance'] > 0 ? (float)$ir['race_distance'] : 21.097;
            $cn = isset($ir['coach_notes']) ? trim((string)$ir['coach_notes']) : '';

            $stChk->execute(array(':rid' => $runnerId, ':rn' => $rn, ':rd' => $rd));
            $found = $stChk->fetch(PDO::FETCH_ASSOC);
            if ($found) {
                $existingSecNote = trim((string)$found['coach_notes']);
                $noteToSave = ($overwritePersonalNotes && $cn !== '')
                    ? $cn
                    : (($existingSecNote !== '') ? $existingSecNote : $cn);
                $stUpd->execute(array(':dist' => $dist, ':cn' => $noteToSave, ':id' => (int)$found['id']));
            } else {
                $stIns->execute(array(':rid' => $runnerId, ':rn' => $rn, ':rd' => $rd, ':dist' => $dist, ':cn' => $cn));
            }
        }
    }
}

function tpLoadRunnerPlanSnapshot($conn, $runnerId, $weekOffset = 0) {
    $runnerId = (int)$runnerId;
    if ($runnerId <= 0) return null;

    $stAss = $conn->prepare("
        SELECT a.plan_id, a.assigned_at, p.*
        FROM tl_runner_plan_assignments a
        INNER JOIN tl_training_plans p ON p.id = a.plan_id
        WHERE a.runner_id = :rid
        LIMIT 1
    ");
    $stAss->execute(array(':rid' => $runnerId));
    $plan = $stAss->fetch(PDO::FETCH_ASSOC);
    if (!$plan) return null;

    $planId = (int)$plan['id'];
    $todayIso = date('Y-m-d');
    $todayTs = strtotime($todayIso . ' 12:00:00');
    $dow = (int)date('w', $todayTs);
    $weekSunTs = $todayTs - ($dow * 86400) + ((int)$weekOffset * 7 * 86400);
    $weekSatTs = $weekSunTs + (6 * 86400);
    $weekStartIso = date('Y-m-d', $weekSunTs);
    $weekEndIso = date('Y-m-d', $weekSatTs);

    // חישוב מספר השבוע בתוך התוכנית
    $pStartTs = strtotime($plan['start_date'] . ' 12:00:00');
    $pEndTs   = strtotime($plan['end_date'] . ' 12:00:00');
    $totalWeeks = max(1, (int)ceil((($pEndTs - $pStartTs) / 86400 + 1) / 7));
    $currentWeekNum = max(1, min($totalWeeks, (int)floor(($weekSunTs - $pStartTs) / (7 * 86400)) + 1));

    // אימונים מתוכננים לשבוע זה + אימון היום ומחר
    $stW = $conn->prepare("
        SELECT *
        FROM tl_training_plan_workouts
        WHERE plan_id = :pid
          AND (
              (workout_date >= :ws AND workout_date <= :we)
              OR workout_date = :td
              OR workout_date = :tm
          )
        ORDER BY workout_date ASC, id ASC
    ");
    $tomorrowIso = date('Y-m-d', $todayTs + 86400);
    $stW->execute(array(
        ':pid' => $planId,
        ':ws'  => $weekStartIso,
        ':we'  => $weekEndIso,
        ':td'  => $todayIso,
        ':tm'  => $tomorrowIso
    ));
    $rawWorkouts = $stW->fetchAll(PDO::FETCH_ASSOC);

    // בדיקת אימונים שהמתאמן כבר ביצע והזין ביומן (tl_events) באותם ימים
    $doneByDate = array();
    try {
        $stDone = $conn->prepare("
            SELECT DATE(run_date) AS d,
                   SUM(COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)) AS km,
                   COUNT(*) AS cnt
            FROM tl_events
            WHERE runner_id = :rid
              AND DATE(run_date) >= :ws AND DATE(run_date) <= :we
              AND run_type_id NOT IN (10, 11)
            GROUP BY DATE(run_date)
        ");
        $stDone->execute(array(':rid' => $runnerId, ':ws' => $weekStartIso, ':we' => $weekEndIso));
        while ($dr = $stDone->fetch(PDO::FETCH_ASSOC)) {
            $doneByDate[$dr['d']] = array('km' => round((float)$dr['km'], 1), 'cnt' => (int)$dr['cnt']);
        }
    } catch (Exception $e) {}

    // בדיקת אילו אימונים כבר נשלחו ל-Garmin עבור מתאמן זה
    $pushedMap = array();
    try {
        $stP = $conn->prepare("SELECT plan_workout_id, pushed_at FROM tl_garmin_pushed_workouts WHERE runner_id = :rid AND cleaned_at IS NULL");
        $stP->execute(array(':rid' => $runnerId));
        while ($pr = $stP->fetch(PDO::FETCH_ASSOC)) {
            $pushedMap[(int)$pr['plan_workout_id']] = $pr['pushed_at'];
        }
    } catch (Exception $e) {}

    $byDate = array();
    $todayWorkouts = array();
    $tomorrowWorkouts = array();

    foreach ($rawWorkouts as $w) {
        $wid = (int)$w['id'];
        $dt  = $w['workout_date'];
        $item = array(
            'id'                  => $wid,
            'plan_id'             => $planId,
            'workout_date'        => $dt,
            'run_type_id'         => (int)$w['run_type_id'],
            'run_type_label'      => tpRunTypeLabel($w['run_type_id']),
            'title'               => $w['title'] !== '' ? $w['title'] : tpRunTypeLabel($w['run_type_id']),
            'planned_distance_km' => round((float)$w['planned_distance_km'], 2),
            'warmup_km'           => round((float)$w['warmup_km'], 2),
            'cooldown_km'         => round((float)$w['cooldown_km'], 2),
            'repeats_count'       => (int)$w['repeats_count'],
            'rep_distance_m'      => (int)$w['rep_distance_m'],
            'rest_sec'            => (int)$w['rest_sec'],
            'garmin_steps'        => isset($w['garmin_steps_json']) ? tpNormalizeGarminBlocks($w['garmin_steps_json']) : array(),
            'garmin_summary'      => isset($w['garmin_steps_json']) ? tpSummarizeGarminBlocks($w['garmin_steps_json']) : '',
            'target_pace_hint'    => (string)$w['target_pace_hint'],
            'details'             => (string)$w['details'],
            'logged_done'         => isset($doneByDate[$dt]),
            'logged_km'           => isset($doneByDate[$dt]) ? $doneByDate[$dt]['km'] : 0,
            'garmin_pushed_at'    => isset($pushedMap[$wid]) ? $pushedMap[$wid] : ''
        );
        if ($dt >= $weekStartIso && $dt <= $weekEndIso) {
            if (!isset($byDate[$dt])) $byDate[$dt] = array();
            $byDate[$dt][] = $item;
        }
        if ($dt === $todayIso) $todayWorkouts[] = $item;
        if ($dt === $tomorrowIso) $tomorrowWorkouts[] = $item;
    }

    $hebDays = array('ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת');
    $weekDaysOut = array();
    $plannedWeekKm = 0.0;
    for ($d = 0; $d < 7; $d++) {
        $curTs = $weekSunTs + ($d * 86400);
        $curIso = date('Y-m-d', $curTs);
        $dayItems = isset($byDate[$curIso]) ? $byDate[$curIso] : array();
        foreach ($dayItems as $di) {
            $plannedWeekKm += (float)$di['planned_distance_km'];
        }
        $weekDaysOut[] = array(
            'date'         => $curIso,
            'date_short'   => date('d/m', $curTs),
            'day_name'     => $hebDays[$d],
            'is_today'     => ($curIso === $todayIso),
            'logged_done'  => isset($doneByDate[$curIso]),
            'logged_km'    => isset($doneByDate[$curIso]) ? $doneByDate[$curIso]['km'] : 0,
            'workouts'     => $dayItems
        );
    }

    // מרוצי ביניים של התוכנית
    $stIr = $conn->prepare("SELECT id, race_name, DATE_FORMAT(race_date, '%Y-%m-%d') AS race_date, race_distance, COALESCE(coach_notes, '') AS coach_notes FROM tl_training_plan_races WHERE plan_id = :pid ORDER BY (race_date IS NULL) ASC, race_date ASC");
    $stIr->execute(array(':pid' => $planId));
    $intermRaces = $stIr->fetchAll(PDO::FETCH_ASSOC);

    return array(
        'plan' => array(
            'id'                   => $planId,
            'plan_name'            => $plan['plan_name'],
            'description'          => (string)$plan['description'],
            'plan_color'           => $plan['plan_color'],
            'start_date'           => $plan['start_date'],
            'end_date'             => $plan['end_date'],
            'target_race_name'     => (string)$plan['target_race_name'],
            'target_race_date'     => ($plan['target_race_date'] && $plan['target_race_date'] !== '0000-00-00') ? $plan['target_race_date'] : '',
            'target_race_distance' => (float)$plan['target_race_distance'],
            'coach_race_plan'      => (string)$plan['coach_race_plan'],
            'total_weeks'          => $totalWeeks,
            'current_week_num'     => $currentWeekNum
        ),
        'intermediate_races' => $intermRaces,
        'week_start'         => $weekStartIso,
        'week_end'           => $weekEndIso,
        'week_label'         => date('d/m', $weekSunTs) . ' – ' . date('d/m/Y', $weekSatTs),
        'week_offset'        => (int)$weekOffset,
        'planned_week_km'    => round($plannedWeekKm, 1),
        'today_date'         => $todayIso,
        'today_workouts'     => $todayWorkouts,
        'tomorrow_workouts'  => $tomorrowWorkouts,
        'week_days'          => $weekDaysOut
    );
}

/**
 * נרמול ואימות מבנה בלוקים וצעדים לשעון Garmin (ללא חימום/שחרור, עם תמיכה במרחקים משתנים ובמנוחה עד לחיצה על Lap)
 */
function tpNormalizeGarminSingleStep($rawStep) {
    if (!is_array($rawStep)) return null;
    $kind = isset($rawStep['kind']) ? strtolower(trim((string)$rawStep['kind'])) : '';
    if ($kind === 'rest_lap' || $kind === 'rest' || $kind === 'recovery') {
        return array('kind' => 'rest_lap');
    }
    if ($kind === 'run' || $kind === 'step') {
        $unit = (isset($rawStep['unit']) && strtolower(trim((string)$rawStep['unit'])) === 'km') ? 'km' : 'm';
        $distM = 0;
        if (isset($rawStep['distance_m']) && is_numeric($rawStep['distance_m'])) {
            $distM = (int)round(max(0, min(250000, (float)$rawStep['distance_m'])));
        } elseif (isset($rawStep['distance_val']) && is_numeric($rawStep['distance_val'])) {
            $v = max(0.0, (float)$rawStep['distance_val']);
            $distM = (int)round(min(250000, $unit === 'km' ? ($v * 1000.0) : $v));
        }
        $paceHint = isset($rawStep['pace_hint']) ? mb_substr(trim((string)$rawStep['pace_hint']), 0, 60, 'UTF-8') : '';
        return array(
            'kind'       => 'run',
            'distance_m' => $distM,
            'unit'       => $unit,
            'pace_hint'  => $paceHint
        );
    }
    return null;
}

function tpNormalizeGarminBlocks($rawInput) {
    if (is_string($rawInput)) {
        $trimmed = trim($rawInput);
        if ($trimmed === '') return array();
        $decoded = @json_decode($trimmed, true);
        if (!is_array($decoded)) return array();
        $rawInput = $decoded;
    }
    if (!is_array($rawInput)) return array();

    $out = array();
    foreach ($rawInput as $blk) {
        if (!is_array($blk)) continue;
        $kind = isset($blk['kind']) ? strtolower(trim((string)$blk['kind'])) : '';
        if ($kind === 'repeat') {
            $reps = isset($blk['repeats']) ? max(1, min(99, (int)$blk['repeats'])) : 1;
            $innerRaw = (isset($blk['steps']) && is_array($blk['steps'])) ? $blk['steps'] : array();
            $innerClean = array();
            foreach ($innerRaw as $is) {
                $norm = tpNormalizeGarminSingleStep($is);
                if ($norm !== null) {
                    $innerClean[] = $norm;
                }
            }
            if (!empty($innerClean)) {
                $out[] = array(
                    'kind'    => 'repeat',
                    'repeats' => $reps,
                    'steps'   => $innerClean
                );
            }
        } else {
            $normTop = tpNormalizeGarminSingleStep($blk);
            if ($normTop !== null) {
                $out[] = $normTop;
            }
        }
    }
    return $out;
}

function tpFormatGarminStepShort($step) {
    if (!is_array($step)) return '';
    if ($step['kind'] === 'rest_lap') {
        return 'מנוחה עד Lap';
    }
    $dm = isset($step['distance_m']) ? (int)$step['distance_m'] : 0;
    if ($dm <= 0) {
        return 'ריצה עד Lap';
    }
    $unit = isset($step['unit']) ? $step['unit'] : 'm';
    if ($unit === 'km') {
        $km = round($dm / 1000.0, 2);
        $kmStr = rtrim(rtrim(number_format($km, 2, '.', ''), '0'), '.');
        return $kmStr . 'ק״מ';
    }
    return $dm . 'מ׳';
}

function tpSummarizeGarminBlocks($blocks) {
    $blocks = tpNormalizeGarminBlocks($blocks);
    if (empty($blocks)) return '';
    $parts = array();
    foreach ($blocks as $blk) {
        if ($blk['kind'] === 'repeat') {
            $innerLabels = array();
            foreach ($blk['steps'] as $st) {
                $lbl = tpFormatGarminStepShort($st);
                if ($lbl !== '') $innerLabels[] = $lbl;
            }
            if (!empty($innerLabels)) {
                if (count($innerLabels) === 1) {
                    $parts[] = $blk['repeats'] . '×' . $innerLabels[0];
                } else {
                    $parts[] = $blk['repeats'] . '×(' . implode(' + ', $innerLabels) . ')';
                }
            }
        } else {
            $lbl = tpFormatGarminStepShort($blk);
            if ($lbl !== '') $parts[] = $lbl;
        }
    }
    return implode(' + ', $parts);
}

function tpParsePaceSpeedRange($paceText) {
    $paceText = trim((string)$paceText);
    if ($paceText === '') return null;
    if (preg_match('/(\d{1,2}):([0-5]\d)\s*[\-–]\s*(\d{1,2}):([0-5]\d)/', $paceText, $pm)) {
        $p1 = ((int)$pm[1] * 60) + (int)$pm[2];
        $p2 = ((int)$pm[3] * 60) + (int)$pm[4];
        $fastSec = min($p1, $p2);
        $slowSec = max($p1, $p2);
        if ($fastSec >= 140 && $slowSec <= 700) {
            return array(
                'low'  => round(1000.0 / $slowSec, 3),
                'high' => round(1000.0 / $fastSec, 3)
            );
        }
    } elseif (preg_match('/(\d{1,2}):([0-5]\d)/', $paceText, $pm1)) {
        $pMid = ((int)$pm1[1] * 60) + (int)$pm1[2];
        if ($pMid >= 140 && $pMid <= 700) {
            return array(
                'low'  => round(1000.0 / ($pMid + 5), 3),
                'high' => round(1000.0 / max(130, $pMid - 5), 3)
            );
        }
    }
    return null;
}

function tpBuildGarminSingleStepObj($stepArr, $stepOrder, $fallbackSpeedRange = null, $fallbackPaceLabel = '') {
    if ($stepArr['kind'] === 'rest_lap') {
        return array(
            'type'         => 'WorkoutStep',
            'stepOrder'    => (int)$stepOrder,
            'intensity'    => 'RECOVERY',
            'description'  => 'מנוחה עד לחיצה על Lap',
            'durationType' => 'OPEN',
            'targetType'   => 'OPEN'
        );
    }
    $distM = isset($stepArr['distance_m']) ? max(0, (int)$stepArr['distance_m']) : 0;
    $stepPaceTxt = isset($stepArr['pace_hint']) ? trim((string)$stepArr['pace_hint']) : '';
    $spd = ($stepPaceTxt !== '') ? tpParsePaceSpeedRange($stepPaceTxt) : $fallbackSpeedRange;
    $descLabel = ($stepPaceTxt !== '') ? $stepPaceTxt : ($fallbackPaceLabel !== '' ? $fallbackPaceLabel : 'ריצה');

    $obj = array(
        'type'         => 'WorkoutStep',
        'stepOrder'    => (int)$stepOrder,
        'intensity'    => 'ACTIVE',
        'description'  => mb_substr($descLabel, 0, 100, 'UTF-8'),
        'durationType' => ($distM > 0) ? 'DISTANCE' : 'OPEN',
        'targetType'   => ($spd !== null) ? 'SPEED' : 'OPEN'
    );
    if ($distM > 0) {
        $obj['durationValue'] = (int)$distM;
    }
    if ($spd !== null) {
        $obj['targetValueLow']  = $spd['low'];
        $obj['targetValueHigh'] = $spd['high'];
    }
    return $obj;
}

/**
 * בניית מבנה JSON תקני של Garmin Training API v2 עבור אימון מתוכנן
 * (ללא חימום וללא שחרור; מנוחות תמיד מוגדרות עד לחיצה על כפתור Lap — durationType: OPEN)
 */
function tpBuildGarminWorkoutPayload($workoutRow, $runnerGoalPaceSec = 270) {
    $rtype = (int)$workoutRow['run_type_id'];
    $title = trim((string)$workoutRow['title']);
    if ($title === '') $title = tpRunTypeLabel($rtype);

    $totalKm  = max(0, (float)$workoutRow['planned_distance_km']);
    $reps     = max(0, (int)$workoutRow['repeats_count']);
    $repDistM = max(0, (int)$workoutRow['rep_distance_m']);
    $restSec  = max(0, (int)$workoutRow['rest_sec']);
    $details  = trim((string)$workoutRow['details']);
    $paceHint = trim((string)$workoutRow['target_pace_hint']);

    $customBlocks = isset($workoutRow['garmin_steps_json']) ? tpNormalizeGarminBlocks($workoutRow['garmin_steps_json']) : array();
    $workoutLevelSpeed = tpParsePaceSpeedRange($paceHint);
    if ($workoutLevelSpeed === null && $details !== '' && empty($customBlocks)) {
        $workoutLevelSpeed = tpParsePaceSpeedRange($details);
    }

    $steps = array();
    $order = 1;

    if (!empty($customBlocks)) {
        $runStepsCount = 0;
        foreach ($customBlocks as $cb) {
            if ($cb['kind'] === 'repeat') {
                foreach ($cb['steps'] as $cs) {
                    if ($cs['kind'] === 'run') $runStepsCount++;
                }
            } elseif ($cb['kind'] === 'run') {
                $runStepsCount++;
            }
        }
        $singleRunFallbackSpd = ($runStepsCount === 1) ? $workoutLevelSpeed : null;
        $singleRunFallbackLbl = ($runStepsCount === 1) ? $paceHint : '';

        foreach ($customBlocks as $blk) {
            if ($blk['kind'] === 'repeat') {
                $innerSteps = array();
                $innerOrder = 1;
                foreach ($blk['steps'] as $inSt) {
                    $innerSteps[] = tpBuildGarminSingleStepObj($inSt, $innerOrder++, $singleRunFallbackSpd, $singleRunFallbackLbl);
                }
                if (!empty($innerSteps)) {
                    $steps[] = array(
                        'type'        => 'WorkoutRepeatStep',
                        'stepOrder'   => $order++,
                        'repeatType'  => 'REPEAT_UNTIL_STEPS_CMPLT',
                        'repeatValue' => (int)$blk['repeats'],
                        'steps'       => $innerSteps
                    );
                }
            } else {
                $steps[] = tpBuildGarminSingleStepObj($blk, $order++, $singleRunFallbackSpd, $singleRunFallbackLbl);
            }
        }
    } else {
        $autoDetectedIntervals = false;
        if ($reps <= 0) {
            $combinedTxt = $title . ' ' . $details;
            if (preg_match('/(\d{1,2})\s*[xX×*]\s*(\d{3,4})/', $combinedTxt, $m)) {
                $reps = (int)$m[1];
                $repDistM = (int)$m[2];
                $autoDetectedIntervals = true;
            } elseif (preg_match('/(?:^|\s)(\d{1,2})\s+(200|300|400|500|600|800|1000|1200|1500|1600|2000|3000)(?:\s|$)/u', $combinedTxt, $m2)) {
                $reps = (int)$m2[1];
                $repDistM = (int)$m2[2];
                $autoDetectedIntervals = true;
            }
        }

        if ($reps > 0 && $repDistM > 0) {
            $workStep = array(
                'type'          => 'WorkoutStep',
                'stepOrder'     => 1,
                'intensity'     => 'ACTIVE',
                'description'   => $paceHint !== '' ? $paceHint : 'מקטע איכות',
                'durationType'  => 'DISTANCE',
                'durationValue' => (int)$repDistM,
                'targetType'    => ($workoutLevelSpeed !== null) ? 'SPEED' : 'OPEN'
            );
            if ($workoutLevelSpeed !== null) {
                $workStep['targetValueLow']  = $workoutLevelSpeed['low'];
                $workStep['targetValueHigh'] = $workoutLevelSpeed['high'];
            }
            $innerSteps = array($workStep);
            if ($restSec > 0 || $autoDetectedIntervals) {
                $innerSteps[] = array(
                    'type'         => 'WorkoutStep',
                    'stepOrder'    => 2,
                    'intensity'    => 'RECOVERY',
                    'description'  => 'מנוחה עד לחיצה על Lap',
                    'durationType' => 'OPEN',
                    'targetType'   => 'OPEN'
                );
            }
            $steps[] = array(
                'type'        => 'WorkoutRepeatStep',
                'stepOrder'   => $order++,
                'repeatType'  => 'REPEAT_UNTIL_STEPS_CMPLT',
                'repeatValue' => (int)$reps,
                'steps'       => $innerSteps
            );
        } else {
            $mainStep = array(
                'type'         => 'WorkoutStep',
                'stepOrder'    => $order++,
                'intensity'    => 'ACTIVE',
                'description'  => mb_substr($details !== '' ? $details : $title, 0, 120, 'UTF-8'),
                'durationType' => ($totalKm > 0) ? 'DISTANCE' : 'OPEN',
                'targetType'   => ($workoutLevelSpeed !== null) ? 'SPEED' : 'OPEN'
            );
            if ($totalKm > 0) {
                $mainStep['durationValue'] = (int)round($totalKm * 1000);
            }
            if ($workoutLevelSpeed !== null) {
                $mainStep['targetValueLow']  = $workoutLevelSpeed['low'];
                $mainStep['targetValueHigh'] = $workoutLevelSpeed['high'];
            }
            $steps[] = $mainStep;
        }
    }

    $descFull = trim(($paceHint !== '' ? ('קצב יעד: ' . $paceHint . "\n") : '') . $details);

    return array(
        'workoutName' => 'רצי הבירה: ' . $title,
        'description' => mb_substr($descFull, 0, 480, 'UTF-8'),
        'sport'       => 'RUNNING',
        'segments'    => array(
            array(
                'segmentOrder' => 1,
                'sport'        => 'RUNNING',
                'steps'        => $steps
            )
        )
    );
}

/**
 * רענון אוטומטי של טוקן Garmin OAuth 2.0 PKCE באמצעות refresh_token ושמירתו חזרה ב-tl_garmin_connections
 */
function tpRefreshGarminOAuth2Token($conn, $runnerId, &$garminConnRow) {
    if (!function_exists('curl_init') || empty($garminConnRow['refresh_token'])) {
        return false;
    }
    // אם פונקציית רענון כבר קיימת ב-garmin_config.php — ננצל אותה תחילה
    if (function_exists('garminRefreshAccessToken')) {
        try {
            $res = garminRefreshAccessToken($conn, (int)$runnerId);
            if (!empty($res) && is_string($res)) {
                $garminConnRow['access_token'] = $res;
                return true;
            }
            $reloaded = tpFindRunnerGarminConnection($conn, $runnerId);
            if ($reloaded && !empty($reloaded['access_token'])) {
                $garminConnRow = $reloaded;
                return true;
            }
        } catch (Exception $e) {}
    }

    $clientId = defined('GARMIN_CLIENT_ID') ? GARMIN_CLIENT_ID : (defined('GARMIN_CONSUMER_KEY') ? GARMIN_CONSUMER_KEY : '');
    $clientSecret = defined('GARMIN_CLIENT_SECRET') ? GARMIN_CLIENT_SECRET : (defined('GARMIN_CONSUMER_SECRET') ? GARMIN_CONSUMER_SECRET : '');
    if ($clientId === '') {
        return false;
    }

    $tokenUrls = array();
    if (defined('GARMIN_TOKEN_URL') && GARMIN_TOKEN_URL !== '') {
        $tokenUrls[] = GARMIN_TOKEN_URL;
    }
    $tokenUrls[] = 'https://diauth.garmin.com/di-oauth2-service/oauth/token';
    $tokenUrls[] = 'https://connectapi.garmin.com/di-oauth2-service/oauth/token';
    $tokenUrls = array_values(array_unique($tokenUrls));

    $postFields = array(
        'grant_type'    => 'refresh_token',
        'client_id'     => $clientId,
        'refresh_token' => trim((string)$garminConnRow['refresh_token'])
    );
    if ($clientSecret !== '') {
        $postFields['client_secret'] = $clientSecret;
    }

    foreach ($tokenUrls as $tUrl) {
        $ch = curl_init($tUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json'
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        $raw = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            $dec = @json_decode($raw, true);
            if (is_array($dec) && !empty($dec['access_token'])) {
                $newAcc = trim((string)$dec['access_token']);
                $newRef = !empty($dec['refresh_token']) ? trim((string)$dec['refresh_token']) : trim((string)$garminConnRow['refresh_token']);
                $expSec = !empty($dec['expires_in']) ? (int)$dec['expires_in'] : 86400;
                $newExpDt = date('Y-m-d H:i:s', time() + max(300, $expSec - 60));

                $garminConnRow['access_token'] = $newAcc;
                $garminConnRow['refresh_token'] = $newRef;

                // שמירה בטוחה לפי העמודות הקיימות בטבלה tl_garmin_connections
                try {
                    $cols = array();
                    $stC = $conn->query("SHOW COLUMNS FROM tl_garmin_connections");
                    while ($stC && ($cr = $stC->fetch(PDO::FETCH_ASSOC))) {
                        $cols[$cr['Field']] = true;
                    }
                    $setParts = array('access_token = :at', 'refresh_token = :rt');
                    $params = array(':at' => $newAcc, ':rt' => $newRef, ':rid' => (int)$runnerId);
                    foreach (array('token_expires_at', 'expires_at') as $ec) {
                        if (isset($cols[$ec])) {
                            $setParts[] = "`$ec` = :exp";
                            $params[':exp'] = $newExpDt;
                            break;
                        }
                    }
                    if (isset($cols['updated_at'])) {
                        $setParts[] = "updated_at = NOW()";
                    }
                    $conn->prepare("UPDATE tl_garmin_connections SET " . implode(', ', $setParts) . " WHERE runner_id = :rid")
                         ->execute($params);
                } catch (Exception $ignore) {}

                return true;
            }
        }
    }
    return false;
}

/**
 * קריאה חתומה אל Garmin Training API עם רענון OAuth2 אוטומטי במידת הצורך
 */
function tpCallGarminTrainingApi($conn, $runnerId, $method, $url, $jsonPayload, &$garminConnRow, &$httpCodeOut, &$rawRespOut) {
    $httpCodeOut = 0;
    $rawRespOut = '';
    if (!function_exists('curl_init')) {
        $rawRespOut = 'הרחבת cURL אינה זמינה בשרת.';
        return false;
    }

    // בדיקה יזומה אם הטוקן כבר פג תוקף לפי עמודת token_expires_at / expires_at
    foreach (array('token_expires_at', 'expires_at') as $expCol) {
        if (!empty($garminConnRow[$expCol])) {
            $expTs = strtotime((string)$garminConnRow[$expCol]);
            if ($expTs !== false && $expTs <= (time() + 60)) {
                tpRefreshGarminOAuth2Token($conn, $runnerId, $garminConnRow);
            }
            break;
        }
    }

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $accessToken = '';
        foreach (array('access_token', 'oauth_token', 'user_access_token', 'token') as $tk) {
            if (!empty($garminConnRow[$tk])) { $accessToken = trim((string)$garminConnRow[$tk]); break; }
        }
        if ($accessToken === '') {
            if ($attempt === 0 && !empty($garminConnRow['refresh_token']) && tpRefreshGarminOAuth2Token($conn, $runnerId, $garminConnRow)) {
                continue;
            }
            $rawRespOut = 'לא נמצא טוקן גישה פעיל לשעון Garmin עבור מתאמן זה.';
            return false;
        }

        $headers = array(
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $accessToken
        );

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($jsonPayload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonPayload, JSON_UNESCAPED_UNICODE));
        }
        $rawRespOut = (string)curl_exec($ch);
        $httpCodeOut = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCodeOut >= 200 && $httpCodeOut < 300) {
            return true;
        }

        // אם התקבל 401 (פג תוקף access_token), נרענן מול Garmin וננסה מיד פעם נוספת!
        if ($httpCodeOut === 401 && $attempt === 0 && !empty($garminConnRow['refresh_token'])) {
            if (tpRefreshGarminOAuth2Token($conn, $runnerId, $garminConnRow)) {
                continue;
            }
        }
        break;
    }

    return ($httpCodeOut >= 200 && $httpCodeOut < 300);
}


/**
 * העברה אוטומטית לארכיון של תוכניות אימון שהסתיימו לפני יותר משבוע (ההיסטוריה נשמרת במלואה למאמן ולאדמין)
 */
function tpAutoArchiveExpiredPlans($conn) {
    try {
        $conn->exec("
            UPDATE tl_training_plans
            SET is_active = 0
            WHERE is_active = 1
              AND end_date < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ");
    } catch (Exception $ignore) {}
}

/**
 * ניקוי אוטומטי מ-Garmin Connect ומהשעון של אימונים מתוכננים שעבר שבוע מתאריך היעד שלהם
 * (מונע התמלאות מגבלת ~25 האימונים בשעוני Forerunner, תוך שמירה מלאה על היסטוריית האימונים באתר)
 */
function tpCleanupExpiredGarminWorkouts($conn, $runnerId, &$garminConnRow = null, $retentionDays = 7, $maxPerRun = 6) {
    $runnerId = (int)$runnerId;
    $retentionDays = max(1, (int)$retentionDays);
    $maxPerRun = max(1, min(25, (int)$maxPerRun));
    if ($runnerId <= 0) return 0;

    try {
        $cutoffDate = date('Y-m-d', strtotime('-' . $retentionDays . ' days'));
        $stExp = $conn->prepare("
            SELECT id, plan_workout_id, workout_date, garmin_workout_id, garmin_schedule_id
            FROM tl_garmin_pushed_workouts
            WHERE runner_id = :rid
              AND cleaned_at IS NULL
              AND workout_date < :cutoff
            ORDER BY workout_date ASC, id ASC
            LIMIT $maxPerRun
        ");
        $stExp->execute(array(':rid' => $runnerId, ':cutoff' => $cutoffDate));
        $expiredRows = $stExp->fetchAll(PDO::FETCH_ASSOC);
        if (empty($expiredRows)) {
            return 0;
        }

        if ($garminConnRow === null) {
            $garminConnRow = tpFindRunnerGarminConnection($conn, $runnerId);
        }
        if (!$garminConnRow) {
            return 0;
        }

        $cleanedCount = 0;
        $stMarkClean = $conn->prepare("
            UPDATE tl_garmin_pushed_workouts
            SET cleaned_at = NOW(), garmin_workout_id = '', garmin_schedule_id = ''
            WHERE id = :id
        ");

        foreach ($expiredRows as $er) {
            $rowId = (int)$er['id'];
            $gwId  = trim((string)$er['garmin_workout_id']);
            $gsId  = trim((string)$er['garmin_schedule_id']);

            if ($gwId === '' && $gsId === '') {
                $stMarkClean->execute(array(':id' => $rowId));
                $cleanedCount++;
                continue;
            }

            // 1. מחיקת השיבוץ מלוח השנה ב-Garmin אם נשמר מזהה שיבוץ
            if ($gsId !== '') {
                $scCode = 0; $scResp = '';
                tpCallGarminTrainingApi($conn, $runnerId, 'DELETE', 'https://apis.garmin.com/training-api/schedule/' . rawurlencode($gsId), null, $garminConnRow, $scCode, $scResp);
                if ($scCode === 404 || $scCode === 405) {
                    tpCallGarminTrainingApi($conn, $runnerId, 'DELETE', 'https://apis.garmin.com/workoutportal/schedule/v2/' . rawurlencode($gsId), null, $garminConnRow, $scCode, $scResp);
                }
            }

            // 2. מחיקת האימון המתוכנן עצמו מספריית האימונים ב-Garmin Connect ומהשעון (הריצה שבוצעה ונשמרה כפעילות אינה נמחקת!)
            $canMarkCleaned = false;
            if ($gwId !== '') {
                $delCode = 0; $delResp = '';
                $okDel = tpCallGarminTrainingApi($conn, $runnerId, 'DELETE', 'https://apis.garmin.com/workoutportal/workout/v2/' . rawurlencode($gwId), null, $garminConnRow, $delCode, $delResp);
                if (!$okDel && $delCode === 404) {
                    // ננסה גם את הנתיב החלופי; אם גם בו 404 סימן שהאימון כבר נמחק ידנית בשעון/באפליקציה
                    $delCode2 = 0; $delResp2 = '';
                    $okDel2 = tpCallGarminTrainingApi($conn, $runnerId, 'DELETE', 'https://apis.garmin.com/training-api/workout/v2/' . rawurlencode($gwId), null, $garminConnRow, $delCode2, $delResp2);
                    if ($okDel2 || $delCode2 === 404) {
                        $canMarkCleaned = true;
                    }
                } elseif ($okDel) {
                    $canMarkCleaned = true;
                } elseif ($delCode === 401 || $delCode === 403) {
                    // אין טוקן תקף כרגע — נעצור וננסה שוב בפעם הבאה
                    break;
                }
            } else {
                $canMarkCleaned = true;
            }

            if ($canMarkCleaned) {
                $stMarkClean->execute(array(':id' => $rowId));
                $cleanedCount++;
            }
        }

        return $cleanedCount;
    } catch (Exception $e) {
        return 0;
    }
}

function tpFindRunnerGarminConnection($conn, $runnerId) {
    $candidates = array('tl_garmin_connections', 'tl_garmin_tokens', 'tl_garmin_users');
    foreach ($candidates as $tbl) {
        try {
            $stChk = $conn->query("SHOW TABLES LIKE " . $conn->quote($tbl));
            if (!$stChk || $stChk->fetchColumn() === false) continue;

            $cols = array();
            $stC = $conn->query("SHOW COLUMNS FROM `$tbl`");
            while ($stC && ($cr = $stC->fetch(PDO::FETCH_ASSOC))) {
                $cols[$cr['Field']] = true;
            }
            $ridCol = isset($cols['runner_id']) ? 'runner_id' : (isset($cols['member_id']) ? 'member_id' : (isset($cols['user_id']) ? 'user_id' : ''));
            if ($ridCol === '') continue;

            $activeCond = isset($cols['is_active']) ? ' AND is_active = 1' : (isset($cols['connected']) ? ' AND connected = 1' : '');
            $st = $conn->prepare("SELECT * FROM `$tbl` WHERE `$ridCol` = :rid $activeCond LIMIT 1");
            $st->execute(array(':rid' => (int)$runnerId));
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;
        } catch (Exception $e) {}
    }
    return null;
}

// === ייצוא קובץ יומן (.ICS) של אימוני התוכנית לשעון / ליומן גוגל ואפל ===
if (isset($_GET['action']) && $_GET['action'] === 'export_ics') {
    try {
        $conn = tpGetConnection();
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->exec("SET NAMES utf8");
        tpEnsureTables($conn);
        $auth = tpGetAuth($conn);
        if ($auth['runner_id'] <= 0) {
            http_response_code(403);
            exit('Unauthorized');
        }
        $targetRid = isset($_GET['runner_id']) ? (int)$_GET['runner_id'] : $auth['runner_id'];
        if ($targetRid !== $auth['runner_id'] && !$auth['is_coach'] && !$auth['is_admin']) {
            $targetRid = $auth['runner_id'];
        }
        $stAss = $conn->prepare("SELECT p.* FROM tl_runner_plan_assignments a INNER JOIN tl_training_plans p ON p.id = a.plan_id WHERE a.runner_id = :rid LIMIT 1");
        $stAss->execute(array(':rid' => $targetRid));
        $plan = $stAss->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            exit('No active plan assigned');
        }
        $scope = isset($_GET['scope']) ? $_GET['scope'] : 'upcoming';
        $whereDate = ($scope === 'all') ? '' : " AND workout_date >= CURDATE()";
        $stW = $conn->prepare("SELECT * FROM tl_training_plan_workouts WHERE plan_id = :pid $whereDate ORDER BY workout_date ASC");
        $stW->execute(array(':pid' => (int)$plan['id']));
        $workouts = $stW->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="capital-runners-plan-' . (int)$plan['id'] . '.ics"');

        $lines = array(
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Capital Runners Jerusalem//Training Plans//HE',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:' . str_replace(array("\r", "\n"), ' ', $plan['plan_name'])
        );
        foreach ($workouts as $w) {
            $dtClean = str_replace('-', '', $w['workout_date']);
            $dtNext  = date('Ymd', strtotime($w['workout_date'] . ' +1 day'));
            $ttl = ($w['title'] !== '' ? $w['title'] : tpRunTypeLabel($w['run_type_id']));
            if ((float)$w['planned_distance_km'] > 0) {
                $ttl .= ' (' . round((float)$w['planned_distance_km'], 1) . ' ק"מ)';
            }
            $desc = trim(($w['target_pace_hint'] ? 'קצב יעד: ' . $w['target_pace_hint'] . '\n' : '') . str_replace(array("\r\n", "\n"), '\n', (string)$w['details']));
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:cpr-plan-' . (int)$plan['id'] . '-w-' . (int)$w['id'] . '@cp-runners.com';
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART;VALUE=DATE:' . $dtClean;
            $lines[] = 'DTEND;VALUE=DATE:' . $dtNext;
            $lines[] = 'SUMMARY:🏃 ' . str_replace(array("\r", "\n", ','), array(' ', ' ', '\,'), $ttl);
            if ($desc !== '') {
                $lines[] = 'DESCRIPTION:' . str_replace(',', '\,', $desc);
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';
        echo implode("\r\n", $lines);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        exit('Error generating ICS');
    }
}

header('Content-Type: application/json; charset=utf-8');

try {
    $conn = tpGetConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    tpEnsureTables($conn);
    tpAutoArchiveExpiredPlans($conn);

    $auth = tpGetAuth($conn);
    if ($auth['runner_id'] <= 0) {
        http_response_code(403);
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'יש להתחבר למערכת.'), 'data' => null));
        exit;
    }

    $loggedId = (int)$auth['runner_id'];
    $isStaff  = ($auth['is_coach'] || $auth['is_admin']);
    $action   = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'list_plans';

    // 1. רשימת כל התוכניות + תמונת מצב (היום והשבוע) של המתאמן הנבחר
    if ($action === 'list_plans' || $action === 'my_plan_snapshot') {
        $targetRunnerId = isset($_REQUEST['runner_id']) && (int)$_REQUEST['runner_id'] > 0 ? (int)$_REQUEST['runner_id'] : $loggedId;
        if ($targetRunnerId !== $loggedId && !$isStaff) {
            $targetRunnerId = $loggedId;
        }
        $weekOffset = isset($_REQUEST['week_offset']) ? (int)$_REQUEST['week_offset'] : 0;

        if ($isStaff) {
            $stPlans = $conn->query("
                SELECT p.*,
                       (SELECT COUNT(*) FROM tl_runner_plan_assignments a WHERE a.plan_id = p.id) AS members_count,
                       (SELECT COUNT(*) FROM tl_training_plan_workouts w WHERE w.plan_id = p.id) AS workouts_count
                FROM tl_training_plans p
                ORDER BY p.is_active DESC, p.start_date DESC, p.id DESC
            ");
        } else {
            // מתאמן רגיל רואה אך ורק את התוכנית שהמאמן/אדמין שייך לו (אינו יכול לבחור מתוך רשימת תוכניות)
            $stPlans = $conn->prepare("
                SELECT p.*,
                       (SELECT COUNT(*) FROM tl_runner_plan_assignments a2 WHERE a2.plan_id = p.id) AS members_count,
                       (SELECT COUNT(*) FROM tl_training_plan_workouts w WHERE w.plan_id = p.id) AS workouts_count
                FROM tl_training_plans p
                INNER JOIN tl_runner_plan_assignments a ON a.plan_id = p.id AND a.runner_id = :rid
                LIMIT 1
            ");
            $stPlans->execute(array(':rid' => $targetRunnerId));
        }
        $plansList = array();
        while ($stPlans && ($pr = $stPlans->fetch(PDO::FETCH_ASSOC))) {
            $pid = (int)$pr['id'];
            $plansList[] = array(
                'id'                   => $pid,
                'plan_name'            => $pr['plan_name'],
                'description'          => (string)$pr['description'],
                'plan_color'           => $pr['plan_color'],
                'start_date'           => $pr['start_date'],
                'end_date'             => $pr['end_date'],
                'target_race_id'       => $pr['target_race_id'] ? (int)$pr['target_race_id'] : 0,
                'target_race_name'     => (string)$pr['target_race_name'],
                'target_race_date'     => ($pr['target_race_date'] && $pr['target_race_date'] !== '0000-00-00') ? $pr['target_race_date'] : '',
                'target_race_distance' => (float)$pr['target_race_distance'],
                'coach_race_plan'      => (string)$pr['coach_race_plan'],
                'is_active'            => (int)$pr['is_active'],
                'members_count'        => (int)$pr['members_count'],
                'workouts_count'       => (int)$pr['workouts_count']
            );
        }

        $garminConn = tpFindRunnerGarminConnection($conn, $targetRunnerId);
        $autoCleanedCount = 0;
        if ($garminConn !== null) {
            // ניקוי שקט ברקע של אימונים מתוכננים שעבר עליהם מעל שבוע מיומן Garmin ומהשעון
            $autoCleanedCount = tpCleanupExpiredGarminWorkouts($conn, $targetRunnerId, $garminConn, 7, 4);
        }
        $snapshot = tpLoadRunnerPlanSnapshot($conn, $targetRunnerId, $weekOffset);

        $futureRaces = $isStaff ? tpLoadFutureOfficialRaces($conn) : array();

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'is_staff'             => $isStaff,
                'runner_id'            => $targetRunnerId,
                'garmin_connected'     => ($garminConn !== null),
                'garmin_auto_cleaned'  => $autoCleanedCount,
                'plans'                => $plansList,
                'official_races'       => $futureRaces,
                'active_snapshot'      => $snapshot
            )
        ));
        exit;
    }

    // 2. שליפת פירוט מלא של תוכנית אימון (כל השבועות, האימונים, מרוצי הביניים והמתאמנים המשויכים)
    if ($action === 'get_plan_detail') {
        $planId = isset($_REQUEST['plan_id']) ? (int)$_REQUEST['plan_id'] : 0;
        if ($planId <= 0) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'מזהה תוכנית לא תקין.'), 'data' => null));
            exit;
        }
        $stP = $conn->prepare("SELECT * FROM tl_training_plans WHERE id = :id LIMIT 1");
        $stP->execute(array(':id' => $planId));
        $plan = $stP->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'התוכנית לא נמצאה.'), 'data' => null));
            exit;
        }
        if (!$isStaff) {
            $stChkMine = $conn->prepare("SELECT plan_id FROM tl_runner_plan_assignments WHERE runner_id = :rid AND plan_id = :pid LIMIT 1");
            $stChkMine->execute(array(':rid' => $loggedId, ':pid' => $planId));
            if (!$stChkMine->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(403);
                echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'אין הרשאה לצפות בתוכנית אימון שאינה משויכת אליך.'), 'data' => null));
                exit;
            }
        }

        $stIr = $conn->prepare("SELECT id, race_name, DATE_FORMAT(race_date, '%Y-%m-%d') AS race_date, race_distance, COALESCE(coach_notes, '') AS coach_notes FROM tl_training_plan_races WHERE plan_id = :pid ORDER BY (race_date IS NULL) ASC, race_date ASC, id ASC");
        $stIr->execute(array(':pid' => $planId));
        $intermRaces = $stIr->fetchAll(PDO::FETCH_ASSOC);

        $stW = $conn->prepare("SELECT * FROM tl_training_plan_workouts WHERE plan_id = :pid ORDER BY workout_date ASC, id ASC");
        $stW->execute(array(':pid' => $planId));
        $workouts = array();
        while ($w = $stW->fetch(PDO::FETCH_ASSOC)) {
            $workouts[] = array(
                'id'                  => (int)$w['id'],
                'plan_id'             => $planId,
                'workout_date'        => $w['workout_date'],
                'run_type_id'         => (int)$w['run_type_id'],
                'run_type_label'      => tpRunTypeLabel($w['run_type_id']),
                'title'               => $w['title'] !== '' ? $w['title'] : tpRunTypeLabel($w['run_type_id']),
                'planned_distance_km' => round((float)$w['planned_distance_km'], 2),
                'warmup_km'           => round((float)$w['warmup_km'], 2),
                'cooldown_km'         => round((float)$w['cooldown_km'], 2),
                'repeats_count'       => (int)$w['repeats_count'],
                'rep_distance_m'      => (int)$w['rep_distance_m'],
                'rest_sec'            => (int)$w['rest_sec'],
                'garmin_steps'        => isset($w['garmin_steps_json']) ? tpNormalizeGarminBlocks($w['garmin_steps_json']) : array(),
                'garmin_summary'      => isset($w['garmin_steps_json']) ? tpSummarizeGarminBlocks($w['garmin_steps_json']) : '',
                'target_pace_hint'    => (string)$w['target_pace_hint'],
                'details'             => (string)$w['details']
            );
        }

        $assignedMembers = array();
        if ($isStaff) {
            $stM = $conn->prepare("
                SELECT a.runner_id, r.member_name
                FROM tl_runner_plan_assignments a
                INNER JOIN tl_runners r ON r.id = a.runner_id
                WHERE a.plan_id = :pid
                ORDER BY r.member_name ASC
            ");
            $stM->execute(array(':pid' => $planId));
            $assignedMembers = $stM->fetchAll(PDO::FETCH_ASSOC);
        }

        // למאמן/אדמין נשלח גם את רשימת כל המתאמנים הפעילים ולוח המרוצים לבחירה נוחה
        $allRunners = array();
        $officialRaces = array();
        if ($isStaff) {
            $stAllR = $conn->query("SELECT id, member_name FROM tl_runners WHERE COALESCE(m_show_profile, 1) = 1 ORDER BY member_name ASC");
            if ($stAllR) $allRunners = $stAllR->fetchAll(PDO::FETCH_ASSOC);

            $officialRaces = tpLoadFutureOfficialRaces($conn);
        }

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'plan'               => $plan,
                'intermediate_races' => $intermRaces,
                'workouts'           => $workouts,
                'assigned_members'   => $assignedMembers,
                'all_runners'        => $allRunners,
                'official_races'     => $officialRaces
            )
        ));
        exit;
    }

    // 3. שיוך / החלפת / ביטול שיוך תוכנית למתאמנים — מורשה למאמן ולאדמין בלבד!
    if ($action === 'assign_plan') {
        if (!$isStaff) {
            http_response_code(403);
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'שיוך או החלפת תוכנית אימונים מורשים למאמן ולאדמין בלבד.'), 'data' => null));
            exit;
        }

        $planId = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0; // 0 = הסרת שיוך מתוכנית
        $syncRaces = !isset($_POST['sync_races']) || ((int)$_POST['sync_races'] === 1);

        $rawIds = isset($_POST['runner_ids']) ? trim((string)$_POST['runner_ids']) : '';
        $targetIds = array();
        if ($rawIds !== '') {
            foreach (explode(',', $rawIds) as $p) {
                $iv = (int)trim($p);
                if ($iv > 0) $targetIds[$iv] = $iv;
            }
        } elseif (isset($_POST['runner_id']) && (int)$_POST['runner_id'] > 0) {
            $iv = (int)$_POST['runner_id'];
            $targetIds[$iv] = $iv;
        } else {
            $targetIds[$loggedId] = $loggedId;
        }

        if ($planId <= 0) {
            $stDel = $conn->prepare("DELETE FROM tl_runner_plan_assignments WHERE runner_id = :rid");
            foreach ($targetIds as $tid) {
                $stDel->execute(array(':rid' => $tid));
            }
            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('unassigned' => count($targetIds))));
            exit;
        }

        $stChkP = $conn->prepare("SELECT * FROM tl_training_plans WHERE id = :pid LIMIT 1");
        $stChkP->execute(array(':pid' => $planId));
        $planRow = $stChkP->fetch(PDO::FETCH_ASSOC);
        if (!$planRow || (!$isStaff && (int)$planRow['is_active'] !== 1)) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'תוכנית האימון המבוקשת לא נמצאה.'), 'data' => null));
            exit;
        }

        $stIr = $conn->prepare("SELECT * FROM tl_training_plan_races WHERE plan_id = :pid");
        $stIr->execute(array(':pid' => $planId));
        $intermRaces = $stIr->fetchAll(PDO::FETCH_ASSOC);

        // בזכות PRIMARY KEY (runner_id), שיוך חדש מחליף אוטומטית כל תוכנית קודמת — מתאמן תמיד בתוכנית אחת בלבד!
        $stAssign = $conn->prepare("
            INSERT INTO tl_runner_plan_assignments (runner_id, plan_id, assigned_by)
            VALUES (:rid, :pid, :by)
            ON DUPLICATE KEY UPDATE plan_id = VALUES(plan_id), assigned_by = VALUES(assigned_by), assigned_at = NOW()
        ");

        foreach ($targetIds as $tid) {
            $stAssign->execute(array(':rid' => $tid, ':pid' => $planId, ':by' => $loggedId));
            if ($syncRaces) {
                tpSyncPlanRacesToRunnerDashboard($conn, $planRow, $intermRaces, $tid);
            }
        }

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'assigned_count' => count($targetIds),
                'plan_id'        => $planId,
                'plan_name'      => $planRow['plan_name']
            )
        ));
        exit;
    }

    // 4. דחיפת אימון מתוכנן (היום / מחר / כל השבוע הקרוב) ישירות לשעון Garmin של המתאמן!
    if ($action === 'push_to_garmin') {
        $scope = isset($_POST['scope']) ? trim((string)$_POST['scope']) : 'day'; // 'day' | 'week'
        $planWorkoutId = isset($_POST['plan_workout_id']) ? (int)$_POST['plan_workout_id'] : 0;

        $rawIds = isset($_POST['runner_ids']) ? trim((string)$_POST['runner_ids']) : '';
        $targetIds = array();
        if ($rawIds !== '' && $isStaff) {
            foreach (explode(',', $rawIds) as $p) {
                $iv = (int)trim($p);
                if ($iv > 0) $targetIds[$iv] = $iv;
            }
        } elseif (isset($_POST['runner_id']) && (int)$_POST['runner_id'] > 0) {
            $iv = (int)$_POST['runner_id'];
            if ($iv !== $loggedId && !$isStaff) $iv = $loggedId;
            $targetIds[$iv] = $iv;
        } else {
            $targetIds[$loggedId] = $loggedId;
        }

        $pushedCount = 0;
        $cleanedOldCount = 0;
        $skippedNoGarmin = 0;
        $errors = array();

        foreach ($targetIds as $tid) {
            $gConn = tpFindRunnerGarminConnection($conn, $tid);
            if (!$gConn) {
                $skippedNoGarmin++;
                continue;
            }

            // לפני דחיפת אימונים חדשים לשעון — ננקה אוטומטית אימונים ישנים שעבר שבוע מתאריך האימון שלהם!
            $cleanedOldCount += tpCleanupExpiredGarminWorkouts($conn, $tid, $gConn, 7, 15);

            // שליפת קצב המטרה האישי של המתאמן מהדשבורד (לחישוב אזורי קצב)
            $stGoal = $conn->prepare("SELECT target_pace_sec FROM tl_runner_dashboard_goals WHERE runner_id = :rid LIMIT 1");
            $stGoal->execute(array(':rid' => $tid));
            $gPaceRow = $stGoal->fetch(PDO::FETCH_ASSOC);
            $runnerPaceSec = ($gPaceRow && (int)$gPaceRow['target_pace_sec'] > 0) ? (int)$gPaceRow['target_pace_sec'] : 270;

            // שליפת האימונים לדחיפה לפי התוכנית המשויכת למתאמן
            $workoutsToPush = array();
            if ($planWorkoutId > 0) {
                $stW = $conn->prepare("
                    SELECT w.*
                    FROM tl_training_plan_workouts w
                    INNER JOIN tl_runner_plan_assignments a ON a.plan_id = w.plan_id AND a.runner_id = :rid
                    WHERE w.id = :wid
                    LIMIT 1
                ");
                $stW->execute(array(':rid' => $tid, ':wid' => $planWorkoutId));
                $wOne = $stW->fetch(PDO::FETCH_ASSOC);
                if ($wOne) $workoutsToPush[] = $wOne;
            } else {
                $endRange = ($scope === 'week') ? date('Y-m-d', strtotime('+6 days')) : date('Y-m-d');
                $stW = $conn->prepare("
                    SELECT w.*
                    FROM tl_training_plan_workouts w
                    INNER JOIN tl_runner_plan_assignments a ON a.plan_id = w.plan_id AND a.runner_id = :rid
                    WHERE w.workout_date >= CURDATE() AND w.workout_date <= :ed
                      AND w.run_type_id NOT IN (10, 11)
                    ORDER BY w.workout_date ASC
                ");
                $stW->execute(array(':rid' => $tid, ':ed' => $endRange));
                $workoutsToPush = $stW->fetchAll(PDO::FETCH_ASSOC);
            }

            // שליפת מזהי אימונים שכבר נדחפו בעבר כדי למנוע כפילויות בעדכון אימון קיים
            $prevPushedByWid = array();
            $stPrevP = $conn->prepare("SELECT plan_workout_id, garmin_workout_id, garmin_schedule_id FROM tl_garmin_pushed_workouts WHERE runner_id = :rid AND cleaned_at IS NULL");
            $stPrevP->execute(array(':rid' => $tid));
            while ($ppr = $stPrevP->fetch(PDO::FETCH_ASSOC)) {
                $prevPushedByWid[(int)$ppr['plan_workout_id']] = $ppr;
            }

            foreach ($workoutsToPush as $wk) {
                $widInt = (int)$wk['id'];
                // אם אימון זה כבר נדחף בעבר והמאמן עדכן אותו — נסיר קודם את העותק הקודם מיומן השעון
                if (!empty($prevPushedByWid[$widInt]['garmin_workout_id'])) {
                    $oldGwId = $prevPushedByWid[$widInt]['garmin_workout_id'];
                    $delCode = 0; $delResp = '';
                    tpCallGarminTrainingApi($conn, $tid, 'DELETE', 'https://apis.garmin.com/workoutportal/workout/v2/' . rawurlencode($oldGwId), null, $gConn, $delCode, $delResp);
                    if ($delCode === 404) {
                        tpCallGarminTrainingApi($conn, $tid, 'DELETE', 'https://apis.garmin.com/training-api/workout/v2/' . rawurlencode($oldGwId), null, $gConn, $delCode, $delResp);
                    }
                }

                $payload = tpBuildGarminWorkoutPayload($wk, $runnerPaceSec);
                $httpCode = 0;
                $rawResp = '';
                $okCreate = tpCallGarminTrainingApi($conn, $tid, 'POST', 'https://apis.garmin.com/workoutportal/workout/v2', $payload, $gConn, $httpCode, $rawResp);
                if (!$okCreate && $httpCode === 404) {
                    $okCreate = tpCallGarminTrainingApi($conn, $tid, 'POST', 'https://apis.garmin.com/training-api/workout/v2', $payload, $gConn, $httpCode, $rawResp);
                }

                if (!$okCreate) {
                    if ($httpCode === 401 || $httpCode === 403) {
                        $errors[] = 'Garmin החזיר קוד ' . $httpCode . ' — לאחר סימון Training כ-Enabled בפורטל של Garmin, יש ללחוץ פעם אחת בדשבורד על "⌚ Garmin מחובר (ניתוק)" ולחבר מחדש כדי לאשר הרשאת שליחת אימונים לשעון.';
                    } else {
                        $shortBody = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($rawResp))), 0, 120, 'UTF-8');
                        $errors[] = 'שגיאה מול Garmin Training API (קוד ' . $httpCode . ($shortBody !== '' ? ': ' . $shortBody : '') . ').';
                    }
                    break;
                }

                $decoded = @json_decode($rawResp, true);
                $gWorkoutId = '';
                if (is_array($decoded)) {
                    if (!empty($decoded['workoutId'])) $gWorkoutId = (string)$decoded['workoutId'];
                    elseif (!empty($decoded['id'])) $gWorkoutId = (string)$decoded['id'];
                }
                $gSchedId = '';

                // שיבוץ האימון לתאריך המדויק ביומן Garmin Connect של המתאמן
                if ($gWorkoutId !== '') {
                    $schedPayload = array(
                        'workoutId' => is_numeric($gWorkoutId) ? (int)$gWorkoutId : $gWorkoutId,
                        'date'      => $wk['workout_date']
                    );
                    $scheduleUrls = array(
                        'https://apis.garmin.com/training-api/schedule/',
                        'https://apis.garmin.com/workoutportal/schedule/v2',
                        'https://apis.garmin.com/training-api/schedule/v2',
                        'https://apis.garmin.com/workoutportal/workout/v2/schedule'
                    );
                    $sCode = 0;
                    $sResp = '';
                    $okSched = false;
                    foreach ($scheduleUrls as $sUrl) {
                        $okSched = tpCallGarminTrainingApi($conn, $tid, 'POST', $sUrl, $schedPayload, $gConn, $sCode, $sResp);
                        if ($okSched || ($sCode !== 404 && $sCode !== 405)) {
                            break;
                        }
                    }
                    if ($okSched) {
                        $sDec = @json_decode($sResp, true);
                        if (is_array($sDec)) {
                            if (!empty($sDec['workoutScheduleId'])) $gSchedId = (string)$sDec['workoutScheduleId'];
                            elseif (!empty($sDec['scheduleId'])) $gSchedId = (string)$sDec['scheduleId'];
                            elseif (!empty($sDec['id'])) $gSchedId = (string)$sDec['id'];
                        }
                    }
                }

                $stLog = $conn->prepare("
                    INSERT INTO tl_garmin_pushed_workouts (runner_id, plan_workout_id, workout_date, garmin_workout_id, garmin_schedule_id, cleaned_at)
                    VALUES (:rid, :pwid, :wdt, :gwid, :gsid, NULL)
                    ON DUPLICATE KEY UPDATE workout_date = VALUES(workout_date), garmin_workout_id = VALUES(garmin_workout_id), garmin_schedule_id = VALUES(garmin_schedule_id), pushed_at = NOW(), cleaned_at = NULL
                ");
                $stLog->execute(array(
                    ':rid'  => $tid,
                    ':pwid' => (int)$wk['id'],
                    ':wdt'  => $wk['workout_date'],
                    ':gwid' => $gWorkoutId,
                    ':gsid' => $gSchedId
                ));
                $pushedCount++;
            }
        }

        if ($pushedCount === 0 && !empty($errors)) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => $errors[0]),
                'data'   => array('pushed_count' => 0, 'skipped_no_garmin' => $skippedNoGarmin)
            ));
            exit;
        }
        if ($pushedCount === 0 && $skippedNoGarmin > 0) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'שעון Garmin טרם חובר בחשבון זה (ניתן לחבר בלחיצה מהדשבורד או לייצא קובץ יומן .ICS).'),
                'data'   => array('pushed_count' => 0, 'skipped_no_garmin' => $skippedNoGarmin)
            ));
            exit;
        }

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'pushed_count'      => $pushedCount,
                'cleaned_old_count' => $cleanedOldCount,
                'skipped_no_garmin' => $skippedNoGarmin,
                'warnings'          => $errors
            )
        ));
        exit;
    }

    // 4ב. ניקוי יזום של אימוני Garmin ישנים (ברירת מחדל: מעל 7 ימים מתאריך האימון)
    if ($action === 'cleanup_garmin_old') {
        $days = isset($_POST['days']) ? max(1, (int)$_POST['days']) : 7;
        $targetRid = (isset($_POST['runner_id']) && (int)$_POST['runner_id'] > 0 && $isStaff) ? (int)$_POST['runner_id'] : $loggedId;
        $gConn = null;
        $cleaned = tpCleanupExpiredGarminWorkouts($conn, $targetRid, $gConn, $days, 25);
        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array('cleaned_count' => $cleaned, 'retention_days' => $days)
        ));
        exit;
    }

    // === מכאן והלאה: פעולות עריכת ובניית תוכניות אימון (מורשות למאמן ואדמין בלבד!) ===
    if (!$isStaff) {
        http_response_code(403);
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'פעולה זו מורשית למאמנים ולמנהלים בלבד.'), 'data' => null));
        exit;
    }

    // 4ג. יצירה מהירה של מרוץ עתידי חדש בלוח המרוצים מתוך בונה תוכנית האימונים
    if ($action === 'create_official_race') {
        $rName = isset($_POST['race_name']) ? trim((string)$_POST['race_name']) : '';
        $rDate = isset($_POST['race_date']) ? trim((string)$_POST['race_date']) : '';
        $rDist = (isset($_POST['race_distance']) && (float)$_POST['race_distance'] > 0) ? (float)$_POST['race_distance'] : 42.195;

        if ($rName === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $rDate)) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא להזין שם מרוץ ותאריך עתידי תקין.'), 'data' => null));
            exit;
        }
        if ($rDate < date('Y-m-d')) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא לבחור תאריך עתידי למרוץ החדש.'), 'data' => null));
            exit;
        }

        $newRaceId = tpCreateOfficialClubRace($conn, $rName, $rDate, $rDist);
        $updatedRaces = tpLoadFutureOfficialRaces($conn);

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'race_id'        => $newRaceId,
                'race_name'      => $rName,
                'race_date'      => $rDate,
                'race_distance'  => $rDist,
                'official_races' => $updatedRaces
            )
        ));
        exit;
    }

    // 5. יצירת / עדכון תוכנית אימון (כולל תקופה, מרוץ מטרה, תוכנית מרוץ ומרוצי ביניים — ניתן לעדכון גם תוך כדי התקופה!)
    if ($action === 'save_plan') {
        $planId    = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
        $planName  = isset($_POST['plan_name']) ? trim((string)$_POST['plan_name']) : '';
        $desc      = isset($_POST['description']) ? trim((string)$_POST['description']) : '';
        $color     = isset($_POST['plan_color']) ? trim((string)$_POST['plan_color']) : '#6d28d9';
        $startDate = isset($_POST['start_date']) ? trim((string)$_POST['start_date']) : '';
        $endDate   = isset($_POST['end_date']) ? trim((string)$_POST['end_date']) : '';
        $isActive  = (!isset($_POST['is_active']) || (int)$_POST['is_active'] === 1) ? 1 : 0;

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) $color = '#6d28d9';
        if ($planName === '') {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא להזין שם לתוכנית האימון.'), 'data' => null));
            exit;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא להזין תאריך התחלה ותאריך סיום תקינים לתקופת התוכנית.'), 'data' => null));
            exit;
        }
        if ($endDate < $startDate) {
            $tmp = $startDate; $startDate = $endDate; $endDate = $tmp;
        }

        $tRaceId   = !empty($_POST['target_race_id']) ? (int)$_POST['target_race_id'] : null;
        $tRaceName = isset($_POST['target_race_name']) ? trim((string)$_POST['target_race_name']) : '';
        $tRaceDate = (!empty($_POST['target_race_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$_POST['target_race_date']))) ? trim((string)$_POST['target_race_date']) : null;
        $tRaceDist = (isset($_POST['target_race_distance']) && (float)$_POST['target_race_distance'] > 0) ? (float)$_POST['target_race_distance'] : 42.195;
        $coachPlan = isset($_POST['coach_race_plan']) ? trim((string)$_POST['coach_race_plan']) : '';

        // אם המאמן בחר ליצור מרוץ יעד חדש — נוסיף אותו גם לרשימת המרוצים הרשמית של המועדון (tl_races)
        if (!empty($_POST['create_new_target_race']) && $tRaceName !== '' && $tRaceDate !== null) {
            $createdRid = tpCreateOfficialClubRace($conn, $tRaceName, $tRaceDate, $tRaceDist);
            if ($createdRid > 0) {
                $tRaceId = $createdRid;
            }
        }

        if ($planId > 0) {
            $stUpd = $conn->prepare("
                UPDATE tl_training_plans
                SET plan_name = :nm, description = :ds, plan_color = :cl,
                    start_date = :sd, end_date = :ed,
                    target_race_id = :trid, target_race_name = :trnm, target_race_date = :trdt,
                    target_race_distance = :trds, coach_race_plan = :crp, is_active = :act
                WHERE id = :id
            ");
            $stUpd->execute(array(
                ':nm' => $planName, ':ds' => $desc, ':cl' => $color,
                ':sd' => $startDate, ':ed' => $endDate,
                ':trid' => $tRaceId, ':trnm' => $tRaceName, ':trdt' => $tRaceDate,
                ':trds' => $tRaceDist, ':crp' => $coachPlan, ':act' => $isActive,
                ':id' => $planId
            ));
        } else {
            $stIns = $conn->prepare("
                INSERT INTO tl_training_plans
                    (plan_name, description, plan_color, start_date, end_date, target_race_id, target_race_name, target_race_date, target_race_distance, coach_race_plan, is_active, created_by)
                VALUES
                    (:nm, :ds, :cl, :sd, :ed, :trid, :trnm, :trdt, :trds, :crp, :act, :cb)
            ");
            $stIns->execute(array(
                ':nm' => $planName, ':ds' => $desc, ':cl' => $color,
                ':sd' => $startDate, ':ed' => $endDate,
                ':trid' => $tRaceId, ':trnm' => $tRaceName, ':trdt' => $tRaceDate,
                ':trds' => $tRaceDist, ':crp' => $coachPlan, ':act' => $isActive,
                ':cb' => $loggedId
            ));
            $planId = (int)$conn->lastInsertId();
        }

        // שמירת מרוצי הביניים של התוכנית (JSON array)
        $intermRacesSaved = array();
        if (isset($_POST['intermediate_races_json'])) {
            $parsedIr = @json_decode((string)$_POST['intermediate_races_json'], true);
            $conn->prepare("DELETE FROM tl_training_plan_races WHERE plan_id = :pid")->execute(array(':pid' => $planId));
            if (is_array($parsedIr)) {
                $stIrIns = $conn->prepare("INSERT INTO tl_training_plan_races (plan_id, race_name, race_date, race_distance, coach_notes) VALUES (:pid, :rn, :rd, :dist, :cn)");
                foreach ($parsedIr as $ir) {
                    $rn = isset($ir['race_name']) ? trim((string)$ir['race_name']) : '';
                    if ($rn === '') continue;
                    $rd = (!empty($ir['race_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$ir['race_date']))) ? trim((string)$ir['race_date']) : null;
                    $dist = (isset($ir['race_distance']) && (float)$ir['race_distance'] > 0) ? (float)$ir['race_distance'] : 21.097;
                    $cn = isset($ir['coach_notes']) ? trim((string)$ir['coach_notes']) : '';
                    if (!empty($ir['is_new_race']) && $rn !== '' && $rd !== null) {
                        tpCreateOfficialClubRace($conn, $rn, $rd, $dist);
                    }
                    $stIrIns->execute(array(':pid' => $planId, ':rn' => $rn, ':rd' => $rd, ':dist' => $dist, ':cn' => $cn));
                    $intermRacesSaved[] = array('race_name' => $rn, 'race_date' => $rd, 'race_distance' => $dist, 'coach_notes' => $cn);
                }
            }
        }

        // אם המאמן סימן לסנכרן את עדכון המרוצים גם לכל המתאמנים שכבר משויכים לתוכנית זו:
        if (!empty($_POST['propagate_races_to_members'])) {
            $overwriteNotes = !empty($_POST['overwrite_personal_notes']);
            $stP = $conn->prepare("SELECT * FROM tl_training_plans WHERE id = :id LIMIT 1");
            $stP->execute(array(':id' => $planId));
            $freshPlan = $stP->fetch(PDO::FETCH_ASSOC);

            $stMem = $conn->prepare("SELECT runner_id FROM tl_runner_plan_assignments WHERE plan_id = :pid");
            $stMem->execute(array(':pid' => $planId));
            while ($mr = $stMem->fetch(PDO::FETCH_ASSOC)) {
                tpSyncPlanRacesToRunnerDashboard($conn, $freshPlan, $intermRacesSaved, (int)$mr['runner_id'], $overwriteNotes);
            }
        }

        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('plan_id' => $planId)));
        exit;
    }

    // 6. שכפול תוכנית אימון קיימת (למשל ליצירת קבוצה ב׳ על בסיס קבוצה א׳ בלחיצה אחת!)
    if ($action === 'duplicate_plan') {
        $srcPlanId = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
        $newName = isset($_POST['new_name']) ? trim((string)$_POST['new_name']) : '';
        $stSrc = $conn->prepare("SELECT * FROM tl_training_plans WHERE id = :id LIMIT 1");
        $stSrc->execute(array(':id' => $srcPlanId));
        $src = $stSrc->fetch(PDO::FETCH_ASSOC);
        if (!$src) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'תוכנית המקור לא נמצאה.'), 'data' => null));
            exit;
        }
        if ($newName === '') $newName = $src['plan_name'] . ' (עותק)';

        $stIns = $conn->prepare("
            INSERT INTO tl_training_plans
                (plan_name, description, plan_color, start_date, end_date, target_race_id, target_race_name, target_race_date, target_race_distance, coach_race_plan, is_active, created_by)
            VALUES
                (:nm, :ds, :cl, :sd, :ed, :trid, :trnm, :trdt, :trds, :crp, 1, :cb)
        ");
        $stIns->execute(array(
            ':nm' => $newName, ':ds' => $src['description'], ':cl' => $src['plan_color'],
            ':sd' => $src['start_date'], ':ed' => $src['end_date'],
            ':trid' => $src['target_race_id'], ':trnm' => $src['target_race_name'], ':trdt' => $src['target_race_date'],
            ':trds' => $src['target_race_distance'], ':crp' => $src['coach_race_plan'], ':cb' => $loggedId
        ));
        $newPlanId = (int)$conn->lastInsertId();

        $conn->prepare("
            INSERT INTO tl_training_plan_races (plan_id, race_name, race_date, race_distance, coach_notes)
            SELECT :npid, race_name, race_date, race_distance, coach_notes FROM tl_training_plan_races WHERE plan_id = :spid
        ")->execute(array(':npid' => $newPlanId, ':spid' => $srcPlanId));

        $conn->prepare("
            INSERT INTO tl_training_plan_workouts (plan_id, workout_date, run_type_id, title, planned_distance_km, warmup_km, cooldown_km, repeats_count, rep_distance_m, rest_sec, garmin_steps_json, target_pace_hint, details)
            SELECT :npid, workout_date, run_type_id, title, planned_distance_km, 0, 0, repeats_count, rep_distance_m, 0, garmin_steps_json, target_pace_hint, details
            FROM tl_training_plan_workouts WHERE plan_id = :spid
        ")->execute(array(':npid' => $newPlanId, ':spid' => $srcPlanId));

        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('plan_id' => $newPlanId)));
        exit;
    }

    // 7. מחיקת תוכנית אימון
    if ($action === 'delete_plan') {
        $planId = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
        if ($planId > 0) {
            $conn->prepare("DELETE FROM tl_runner_plan_assignments WHERE plan_id = :pid")->execute(array(':pid' => $planId));
            $conn->prepare("DELETE FROM tl_training_plan_workouts WHERE plan_id = :pid")->execute(array(':pid' => $planId));
            $conn->prepare("DELETE FROM tl_training_plan_races WHERE plan_id = :pid")->execute(array(':pid' => $planId));
            $conn->prepare("DELETE FROM tl_training_plans WHERE id = :pid")->execute(array(':pid' => $planId));
        }
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    // 8. הוספת / עריכת אימון יומי בתוך התוכנית (ללא חימום/שחרור, תומך בבלוקים משתנים ומנוחה עד לחיצה על Lap)
    if ($action === 'save_plan_workout') {
        $workoutId = isset($_POST['workout_id']) ? (int)$_POST['workout_id'] : 0;
        $planId    = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
        $wDate     = isset($_POST['workout_date']) ? trim((string)$_POST['workout_date']) : '';
        $runTypeId = isset($_POST['run_type_id']) ? (int)$_POST['run_type_id'] : 1;
        $title     = isset($_POST['title']) ? trim((string)$_POST['title']) : '';
        $distKm    = isset($_POST['planned_distance_km']) ? max(0, (float)$_POST['planned_distance_km']) : 0.0;
        $paceHint  = isset($_POST['target_pace_hint']) ? trim((string)$_POST['target_pace_hint']) : '';
        $details   = isset($_POST['details']) ? trim((string)$_POST['details']) : '';

        $rawStepsJson   = isset($_POST['garmin_steps_json']) ? trim((string)$_POST['garmin_steps_json']) : '';
        $normBlocks     = tpNormalizeGarminBlocks($rawStepsJson);
        $cleanStepsJson = !empty($normBlocks) ? json_encode($normBlocks, JSON_UNESCAPED_UNICODE) : null;

        $reps     = 0;
        $repDistM = 0;
        if (count($normBlocks) === 1 && $normBlocks[0]['kind'] === 'repeat') {
            $runOnly = array();
            foreach ($normBlocks[0]['steps'] as $stCheck) {
                if ($stCheck['kind'] === 'run' && $stCheck['distance_m'] > 0) {
                    $runOnly[] = (int)$stCheck['distance_m'];
                }
            }
            if (count($runOnly) === 1) {
                $reps     = (int)$normBlocks[0]['repeats'];
                $repDistM = (int)$runOnly[0];
            }
        }

        if ($planId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $wDate)) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'תאריך או מזהה תוכנית אינם תקינים.'), 'data' => null));
            exit;
        }
        if ($title === '') $title = tpRunTypeLabel($runTypeId);

        if ($workoutId > 0) {
            $stUpd = $conn->prepare("
                UPDATE tl_training_plan_workouts
                SET workout_date = :dt, run_type_id = :rt, title = :tt,
                    planned_distance_km = :dkm, warmup_km = 0, cooldown_km = 0,
                    repeats_count = :rc, rep_distance_m = :rdm, rest_sec = 0,
                    garmin_steps_json = :gsj,
                    target_pace_hint = :ph, details = :det
                WHERE id = :id AND plan_id = :pid
            ");
            $stUpd->execute(array(
                ':dt' => $wDate, ':rt' => $runTypeId, ':tt' => $title,
                ':dkm' => $distKm, ':rc' => $reps, ':rdm' => $repDistM,
                ':gsj' => $cleanStepsJson,
                ':ph' => $paceHint, ':det' => $details,
                ':id' => $workoutId, ':pid' => $planId
            ));
        } else {
            $stIns = $conn->prepare("
                INSERT INTO tl_training_plan_workouts
                    (plan_id, workout_date, run_type_id, title, planned_distance_km, warmup_km, cooldown_km, repeats_count, rep_distance_m, rest_sec, garmin_steps_json, target_pace_hint, details)
                VALUES
                    (:pid, :dt, :rt, :tt, :dkm, 0, 0, :rc, :rdm, 0, :gsj, :ph, :det)
            ");
            $stIns->execute(array(
                ':pid' => $planId, ':dt' => $wDate, ':rt' => $runTypeId, ':tt' => $title,
                ':dkm' => $distKm, ':rc' => $reps, ':rdm' => $repDistM,
                ':gsj' => $cleanStepsJson,
                ':ph' => $paceHint, ':det' => $details
            ));
            $workoutId = (int)$conn->lastInsertId();
        }

        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('workout_id' => $workoutId)));
        exit;
    }

    // 9. מחיקת אימון מתוכנן מלוח התוכנית
    if ($action === 'delete_plan_workout') {
        $workoutId = isset($_POST['workout_id']) ? (int)$_POST['workout_id'] : 0;
        if ($workoutId > 0) {
            $conn->prepare("DELETE FROM tl_training_plan_workouts WHERE id = :id")->execute(array(':id' => $workoutId));
        }
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    // 10. שכפול שבוע אימונים שלם לשבוע הבא בלחיצה אחת (חוסך המון זמן בבניית תוכנית!)
    if ($action === 'copy_plan_week') {
        $planId = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
        $srcWeekStart = isset($_POST['week_start']) ? trim((string)$_POST['week_start']) : '';
        if ($planId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $srcWeekStart)) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'פרמטרים לא תקינים לשכפול שבוע.'), 'data' => null));
            exit;
        }
        $srcStartTs = strtotime($srcWeekStart . ' 12:00:00');
        $srcWeekEnd = date('Y-m-d', $srcStartTs + 6 * 86400);
        $dstStart   = date('Y-m-d', $srcStartTs + 7 * 86400);
        $dstEnd     = date('Y-m-d', $srcStartTs + 13 * 86400);

        if (!empty($_POST['overwrite_target'])) {
            $conn->prepare("DELETE FROM tl_training_plan_workouts WHERE plan_id = :pid AND workout_date >= :ds AND workout_date <= :de")
                 ->execute(array(':pid' => $planId, ':ds' => $dstStart, ':de' => $dstEnd));
        }

        $stSrcW = $conn->prepare("SELECT * FROM tl_training_plan_workouts WHERE plan_id = :pid AND workout_date >= :ss AND workout_date <= :se ORDER BY workout_date ASC, id ASC");
        $stSrcW->execute(array(':pid' => $planId, ':ss' => $srcWeekStart, ':se' => $srcWeekEnd));
        $rows = $stSrcW->fetchAll(PDO::FETCH_ASSOC);

        $stIns = $conn->prepare("
            INSERT INTO tl_training_plan_workouts
                (plan_id, workout_date, run_type_id, title, planned_distance_km, warmup_km, cooldown_km, repeats_count, rep_distance_m, rest_sec, garmin_steps_json, target_pace_hint, details)
            VALUES
                (:pid, :dt, :rt, :tt, :dkm, :wkm, :ckm, :rc, :rdm, :rs, :gsj, :ph, :det)
        ");
        $copied = 0;
        foreach ($rows as $rw) {
            $newDt = date('Y-m-d', strtotime($rw['workout_date'] . ' 12:00:00') + 7 * 86400);
            $stIns->execute(array(
                ':pid' => $planId, ':dt' => $newDt, ':rt' => (int)$rw['run_type_id'], ':tt' => $rw['title'],
                ':dkm' => (float)$rw['planned_distance_km'], ':wkm' => 0.0, ':ckm' => 0.0,
                ':rc' => (int)$rw['repeats_count'], ':rdm' => (int)$rw['rep_distance_m'], ':rs' => 0,
                ':gsj' => isset($rw['garmin_steps_json']) ? $rw['garmin_steps_json'] : null,
                ':ph' => $rw['target_pace_hint'], ':det' => $rw['details']
            ));
            $copied++;
        }

        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('copied_count' => $copied, 'target_week_start' => $dstStart)));
        exit;
    }

    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'פעולה לא מוכרת.'), 'data' => null));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => $e->getMessage()), 'data' => null));
}
