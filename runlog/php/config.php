<?php
/*
 * DB Connection globals bridge (Legacy compatibility)
 * הסיסמה הוצאה מקובץ זה ונשמרת מחוץ לתיקייה הציבורית בקובץ runlog_db_secret.php
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

$HOSTNAME = 'localhost';
$USERNAME = '';
$PASSWORD = '';
$DBNAME   = '';

if (file_exists(__DIR__ . '/db_secure_connect.php')) {
    require_once __DIR__ . '/db_secure_connect.php';
    if (function_exists('rlLoadDbConfig')) {
        try {
            $_rlCfg = rlLoadDbConfig();
            if (is_array($_rlCfg)) {
                $HOSTNAME = isset($_rlCfg['host']) ? $_rlCfg['host'] : 'localhost';
                $USERNAME = isset($_rlCfg['user']) ? $_rlCfg['user'] : '';
                $PASSWORD = isset($_rlCfg['pass']) ? $_rlCfg['pass'] : '';
                $DBNAME   = isset($_rlCfg['dbname']) ? $_rlCfg['dbname'] : '';
            }
            unset($_rlCfg);
        } catch (Throwable $_e) {
            // Handled downstream by rlGetPdoConnection()
        }
    }
}
