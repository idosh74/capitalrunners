<?php
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

if (!function_exists('rlLoadDbConfig')) {
    function rlLoadDbConfig() {
        // חיפוש runlog_db_secret.php בכל הרמות האפשריות מעל runlog/php/ (למשל capitalrunners/runlog_db_secret.php או מחוץ ל-public_html)
        $candidates = array(
            (!empty($_SERVER['DOCUMENT_ROOT']) ? dirname($_SERVER['DOCUMENT_ROOT']) . '/runlog_db_secret.php' : ''),
            dirname(dirname(dirname(dirname(__DIR__)))) . '/runlog_db_secret.php',
            dirname(dirname(dirname(__DIR__))) . '/runlog_db_secret.php',
            dirname(dirname(__DIR__)) . '/runlog_db_secret.php',
            dirname(__DIR__) . '/runlog_db_secret.php',
            __DIR__ . '/runlog_db_secret.php',
            __DIR__ . '/db_secret.php'
        );
        $obd = trim((string)ini_get('open_basedir'));
        $obdRoots = $obd !== '' ? array_filter(explode((DIRECTORY_SEPARATOR === '\\') ? ';' : ':', $obd)) : array();

        foreach ($candidates as $path) {
            if ($path === '') continue;
            if (!empty($obdRoots)) {
                $normP = str_replace('\\', '/', $path);
                $allowed = false;
                foreach ($obdRoots as $r) {
                    $nr = rtrim(str_replace('\\', '/', trim($r)), '/');
                    if ($nr !== '' && strpos($normP, $nr) === 0) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    continue;
                }
            }
            if (@is_file($path) && @is_readable($path)) {
                $cfg = include $path;
                if (
                    is_array($cfg)
                    && !empty($cfg['dbname'])
                    && !empty($cfg['user'])
                    && isset($cfg['pass'])
                    && $cfg['pass'] !== 'REPLACE_WITH_NEW_DB_PASSWORD'
                ) {
                    return $cfg;
                }
            }
        }

        // גיבוי אוטומטי למשתנים הגלובליים של config.php הקיים במערכת ($HOSTNAME, $DBNAME, $USERNAME, $PASSWORD)
        global $HOSTNAME, $DBNAME, $USERNAME, $PASSWORD;
        if (empty($DBNAME) && @is_readable(__DIR__ . '/config.php')) {
            require_once __DIR__ . '/config.php';
        }
        if (!empty($HOSTNAME) && !empty($DBNAME) && !empty($USERNAME)) {
            return array(
                'host'    => $HOSTNAME,
                'dbname'  => $DBNAME,
                'user'    => $USERNAME,
                'pass'    => isset($PASSWORD) ? $PASSWORD : '',
                'charset' => 'utf8'
            );
        }

        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER') && defined('DB_PASS')) {
            return array(
                'host'    => DB_HOST,
                'dbname'  => DB_NAME,
                'user'    => DB_USER,
                'pass'    => DB_PASS,
                'charset' => 'utf8'
            );
        }

        throw new RuntimeException('Database configuration file (runlog_db_secret.php) was not found or password placeholder was not updated.');
    }
}

if (!function_exists('rlGetPdoConnection')) {
    function rlGetPdoConnection() {
        $cfg = rlLoadDbConfig();
        $charset = !empty($cfg['charset']) ? $cfg['charset'] : 'utf8';
        $port = !empty($cfg['port']) ? (int)$cfg['port'] : 3306;
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $port, $cfg['dbname'], $charset);
        $conn = new PDO($dsn, $cfg['user'], $cfg['pass'], array(
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8",
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false
        ));
        return $conn;
    }
}
