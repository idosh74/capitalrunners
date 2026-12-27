<?php
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

if (!function_exists('rlLoadDbConfig')) {
    function rlLoadDbConfig() {
        // חיפוש קובץ הסודות קודם כל מחוץ לתיקייה הציבורית (public_html), ואם לא נמצא - בתוך php/db_secret.php
        $candidates = array(
            dirname(dirname(dirname(__DIR__))) . '/runlog_db_secret.php',
            dirname(dirname(__DIR__)) . '/runlog_db_secret.php',
            __DIR__ . '/db_secret.php'
        );
        foreach ($candidates as $path) {
            if (@is_readable($path)) {
                $cfg = include $path;
                if (is_array($cfg) && !empty($cfg['dbname']) && !empty($cfg['user'])) {
                    return $cfg;
                }
            }
        }
        // גיבוי לקבועים קיימים אם כבר הוגדרו ב-constants.php / db_config.php של המערכת
        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER') && defined('DB_PASS')) {
            return array(
                'host'    => DB_HOST,
                'dbname'  => DB_NAME,
                'user'    => DB_USER,
                'pass'    => DB_PASS,
                'charset' => 'utf8'
            );
        }
        throw new RuntimeException('Database configuration file (db_secret.php) was not found.');
    }
}

if (!function_exists('rlGetPdoConnection')) {
    function rlGetPdoConnection() {
        if (function_exists('getConnection')) {
            $conn = getConnection();
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conn->exec("SET NAMES utf8");
            return $conn;
        }
        $cfg = rlLoadDbConfig();
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['dbname'],
            !empty($cfg['charset']) ? $cfg['charset'] : 'utf8'
        );
        $conn = new PDO($dsn, $cfg['user'], $cfg['pass'], array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        ));
        $conn->exec("SET NAMES utf8");
        return $conn;
    }
}
