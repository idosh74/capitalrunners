<?php
// Garmin Connect Developer Program Credentials
// (להדביק כאן את המפתחות שיתקבלו מגרמין לאחר אישור הבקשה)
define('GARMIN_CLIENT_ID', '5a29c97c-0bf8-4d3a-a0e7-6ddd5c13c2cd');
define('GARMIN_CLIENT_SECRET', 'TvSFyqC+E05OpuWrAdricCfBkwOMly1TO+FeHjf05LI');
define('GARMIN_REDIRECT_URI', 'https://cp-runners.com/runlog/php/garmin_oauth_callback.php');

// כתובת האימות של Garmin OAuth 2.0 PKCE (יש לוודא התאמה לתיעוד בפורטל המפתחים שייפתח לך)
define('GARMIN_AUTH_URL', 'https://connect.garmin.com/oauth2Confirm');
define('GARMIN_TOKEN_URL', 'https://diauth.garmin.com/di-oauth2-service/oauth/token');
define('GARMIN_USER_ID_URL', 'https://apis.garmin.com/wellness-api/rest/user/id');

function ensureGarminTables($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_garmin_connections (
        runner_id INT NOT NULL PRIMARY KEY,
        garmin_user_id VARCHAR(128) NOT NULL,
        access_token TEXT NULL,
        refresh_token TEXT NULL,
        token_expires_at DATETIME NULL,
        default_shoe_id INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        connected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_garmin_uid (garmin_user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_garmin_pending_workouts (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        garmin_activity_id VARCHAR(64) NOT NULL,
        activity_type VARCHAR(64) NOT NULL DEFAULT 'RUNNING',
        suggested_run_type_id INT NOT NULL DEFAULT 1,
        activity_name VARCHAR(255) NOT NULL DEFAULT '',
        start_time_local DATETIME NOT NULL,
        distance_km DECIMAL(6,2) NOT NULL DEFAULT 0.00,
        duration_sec INT NOT NULL DEFAULT 0,
        avg_hr INT NOT NULL DEFAULT 0,
        max_hr INT NOT NULL DEFAULT 0,
        elevation_m INT NOT NULL DEFAULT 0,
        laps_summary TEXT NULL,
        status ENUM('pending', 'approved', 'dismissed') NOT NULL DEFAULT 'pending',
        linked_event_id INT NULL,
        raw_payload MEDIUMTEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_runner_activity (runner_id, garmin_activity_id),
        INDEX idx_runner_status (runner_id, status, start_time_local)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $conn->exec("CREATE TABLE IF NOT EXISTS tl_garmin_oauth_states (
        state_token VARCHAR(64) NOT NULL PRIMARY KEY,
        runner_id INT NOT NULL,
        code_verifier VARCHAR(128) NOT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

/**
 * מיפוי סוג הפעילות של Garmin למזהי EventTypes מתוך constants.js
 */
function mapGarminTypeToRunLogType($garminType, $distanceKm) {
    $t = strtoupper(trim((string)$garminType));
    if (strpos($t, 'TRAIL') !== false) {
        return 12; // TRAIL_RUN
    }
        if (strpos($t, 'SWIM') !== false) {
        return 14; // שחייה
    }
    if (strpos($t, 'HIIT') !== false || strpos($t, 'CROSSFIT') !== false || strpos($t, 'CARDIO') !== false) {
        return 15; // קרוספיט
    }
    if (strpos($t, 'STRENGTH') !== false || strpos($t, 'FITNESS') !== false || strpos($t, 'WEIGHT') !== false) {
        return 13; // POWER (אימון כח)
    }
    if (strpos($t, 'RUN') !== false || strpos($t, 'TREADMILL') !== false || strpos($t, 'TRACK') !== false) {
        if ($distanceKm >= 22.0) {
            return 6; // LONG_RUN (ריצה ארוכה כברירת מחדל מעל 22 ק"מ)
        }
        return 1; // RECOVERY_RUN (ריצה קלה כברירת מחדל, הרץ משנה בחלון בלחיצה)
    }
    return 9; // OTHER_SPORT (ספורט אחר - אופניים, שחייה וכו')
}
