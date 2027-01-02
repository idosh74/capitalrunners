<?php
/**
 * Deep Health Probe Endpoint — Capital Runners (cp-runners.com)
 * Path on server: public_html/runlog/php/health_probe.php
 *
 * בודק מנוע PHP, חיבור פעיל ל-MySQL, קיום טבלאות ליבה וזמינות קובץ המפתח של Gemini
 * מבלי לחשוף מפתחות, סיסמאות או מידע אישי של מתאמנים.
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Robots-Tag: noindex, nofollow');

$t0 = microtime(true);

if (file_exists(__DIR__ . '/nutrition_config.php')) {
    require_once __DIR__ . '/nutrition_config.php';
}
if (file_exists(__DIR__ . '/db_secure_connect.php')) {
    require_once __DIR__ . '/db_secure_connect.php';
}
if (!function_exists('rlGetPdoConnection') && file_exists(__DIR__ . '/utils.php')) {
    require_once __DIR__ . '/utils.php';
}

// אימות טוקן אופציונלי אם הוגדר RL_HEALTH_PROBE_TOKEN ב-nutrition_secret.php
if (defined('RL_HEALTH_PROBE_TOKEN') && trim((string)RL_HEALTH_PROBE_TOKEN) !== '') {
    $expected = trim((string)RL_HEALTH_PROBE_TOKEN);
    $given = isset($_SERVER['HTTP_X_PROBE_TOKEN']) ? trim((string)$_SERVER['HTTP_X_PROBE_TOKEN'])
           : (isset($_GET['token']) ? trim((string)$_GET['token']) : '');
    if (!hash_equals($expected, $given)) {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'error' => 'FORBIDDEN'));
        exit;
    }
}

$checks = array(
    'php'           => true,
    'db_connected'  => false,
    'tables_ready'  => false,
    'gemini_key_set'=> (defined('RL_NUTRITION_GEMINI_API_KEY') && trim((string)RL_NUTRITION_GEMINI_API_KEY) !== '')
);
$errors = array();

try {
    $conn = null;
    if (function_exists('rlGetPdoConnection')) {
        $conn = rlGetPdoConnection();
    } elseif (function_exists('getConnection')) {
        $conn = getConnection();
    }

    if ($conn) {
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $ping = (int)$conn->query("SELECT 1")->fetchColumn();
        if ($ping === 1) {
            $checks['db_connected'] = true;
        }

        $requiredTables = array('tl_runners', 'tl_events', 'tl_comments');
        $missing = array();
        foreach ($requiredTables as $tbl) {
            $st = $conn->query("SHOW TABLES LIKE " . $conn->quote($tbl));
            if (!$st || $st->fetchColumn() === false) {
                $missing[] = $tbl;
            }
        }
        if (empty($missing)) {
            $checks['tables_ready'] = true;
        } else {
            $errors[] = 'missing_tables:' . implode(',', $missing);
        }
    } else {
        $errors[] = 'db_connection_unavailable';
    }
} catch (Throwable $e) {
    $errors[] = 'db_query_failed';
}

$allOk = ($checks['php'] && $checks['db_connected'] && $checks['tables_ready'] && $checks['gemini_key_set']);
if (!$allOk) {
    http_response_code(503);
}

$latencyMs = (int)round((microtime(true) - $t0) * 1000);

echo json_encode(array(
    'ok'         => $allOk,
    'service'    => 'cp-runners',
    'timestamp'  => date('c'),
    'latency_ms' => $latencyMs,
    'checks'     => $checks,
    'errors'     => $errors
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
