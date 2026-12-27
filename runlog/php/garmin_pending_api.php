<?php
require_once 'ajax_page_init.php';
require_once 'garmin_config.php';
require_once 'garmin_merge_common.php';

header('Content-Type: application/json; charset=utf-8');

$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isAdmin = ($memberAuthentication->isAdmin() == 1);

if ($loggedRunnerId <= 0) {
    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'לא מחובר'), 'data' => null));
    exit;
}

function ensureAppleWatchConnTable($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_apple_watch_connections (
        runner_id INT NOT NULL PRIMARY KEY,
        webhook_token VARCHAR(80) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        connected_at DATETIME NOT NULL,
        last_sync_at DATETIME NULL,
        UNIQUE INDEX idx_aw_token (webhook_token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function generateSafeRandomHex($bytesLen) {
    if (function_exists('random_bytes')) {
        return bin2hex(random_bytes($bytesLen));
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        return bin2hex(openssl_random_pseudo_bytes($bytesLen));
    }
    return substr(hash('sha256', uniqid(mt_rand(), true) . microtime(true)), 0, $bytesLen * 2);
}

function buildAppleWebhookFullUrl($token) {
    $rawHost = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : 'cp-runners.com';
    $cleanHost = preg_replace('/:\d+$/', '', $rawHost);
    $allowedHosts = array('cp-runners.com', 'www.cp-runners.com', 'localhost', '127.0.0.1');
    if (!in_array($cleanHost, $allowedHosts, true) && !preg_match('/^[a-z0-9\-]+\.cp-runners\.com$/', $cleanHost)) {
        $cleanHost = 'cp-runners.com';
    }
    $isLocal = ($cleanHost === 'localhost' || $cleanHost === '127.0.0.1');
    $scheme = $isLocal ? 'http' : 'https';
    $hostOut = $isLocal ? $rawHost : $cleanHost;
    $phpDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $scheme . '://' . $hostOut . $phpDir . '/apple_webhook.php?token=' . urlencode($token);
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ensureGarminTables($conn);
    ensureAppleWatchConnTable($conn);

    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'list_pending';

    if ($action === 'list_pending') {
        // 1. סטטוס חיבור Garmin (לא נוגעים בטבלה הקיימת - השעון שלך נשאר מחובר!)
        $stmtConn = $conn->prepare("SELECT garmin_user_id, default_shoe_id, is_active, connected_at FROM tl_garmin_connections WHERE runner_id = :rid LIMIT 1");
        $stmtConn->execute(array(':rid' => $loggedRunnerId));
        $gConn = $stmtConn->fetch(PDO::FETCH_ASSOC);

        // 2. סטטוס חיבור Apple Watch
        $stmtApple = $conn->prepare("SELECT webhook_token, is_active, connected_at, last_sync_at FROM tl_apple_watch_connections WHERE runner_id = :rid LIMIT 1");
        $stmtApple->execute(array(':rid' => $loggedRunnerId));
        $aConn = $stmtApple->fetch(PDO::FETCH_ASSOC);
        $appleActive = ($aConn && (int)$aConn['is_active'] === 1);

        $defaultShoeId = ($gConn && (int)$gConn['default_shoe_id'] > 0) ? (int)$gConn['default_shoe_id'] : 0;
        if ($defaultShoeId === 0) {
            try {
                $stmtShoe = $conn->prepare("SELECT id FROM tl_shoes WHERE runner_id = :rid AND active = 1 ORDER BY id DESC LIMIT 1");
                $stmtShoe->execute(array(':rid' => $loggedRunnerId));
                $sRow = $stmtShoe->fetch(PDO::FETCH_ASSOC);
                if ($sRow) $defaultShoeId = (int)$sRow['id'];
            } catch (Exception $ignore) {}
        }

        $distanceSelect = garminMergeEnabled($loggedRunnerId) ? 'distance_km' : 'ROUND(distance_km, 1)';
        $pendingLimit = garminMergeEnabled($loggedRunnerId) ? 100 : 10;
        $stmt = $conn->prepare("
            SELECT id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
                   start_time_local, DATE(start_time_local) AS run_day,
                   $distanceSelect AS distance_km, duration_sec, avg_hr, max_hr, elevation_m, COALESCE(laps_summary, '') AS laps_summary
            FROM tl_garmin_pending_workouts
            WHERE runner_id = :rid AND status = 'pending'
            ORDER BY start_time_local DESC, id DESC
            LIMIT $pendingLimit
        ");
        $stmt->execute(array(':rid' => $loggedRunnerId));
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data' => array(
                'is_connected' => ($gConn && (int)$gConn['is_active'] === 1),
                'garmin_user_id' => $gConn ? $gConn['garmin_user_id'] : '',
                'api_configured' => (defined('GARMIN_CLIENT_ID') && GARMIN_CLIENT_ID !== ''),
                'apple_is_connected' => $appleActive,
                'apple_last_sync' => ($aConn && !empty($aConn['last_sync_at'])) ? $aConn['last_sync_at'] : '',
                'apple_webhook_url' => ($appleActive && !empty($aConn['webhook_token'])) ? buildAppleWebhookFullUrl($aConn['webhook_token']) : '',
                'is_admin' => $isAdmin,
                'merge_enabled' => garminMergeEnabled($loggedRunnerId),
                'merge_test_enabled' => garminMergeTestEnabled($loggedRunnerId),
                'default_shoe_id' => $defaultShoeId,
                'pending' => $items
            )
        ));

    } elseif ($action === 'prepare_merge') {
        if (!garminMergeEnabled($loggedRunnerId) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new RuntimeException('אין הרשאה למיזוג אימונים.');
        }
        $ids = garminMergeIds(isset($_POST['pending_ids']) ? $_POST['pending_ids'] : '');
        $items = garminMergeFetch($conn, $loggedRunnerId, $ids, false);
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''),
            'data' => garminMergeSummary($items)));

    } elseif ($action === 'duplicate_for_merge_test') {
        if (!garminMergeTestEnabled($loggedRunnerId) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new RuntimeException('אין הרשאה ליצירת אימון בדיקה.');
        }
        $pendingId = isset($_POST['pending_id']) ? (int)$_POST['pending_id'] : 0;
        $stmt = $conn->prepare("INSERT INTO tl_garmin_pending_workouts
            (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name, start_time_local,
             distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status, raw_payload)
            SELECT runner_id, :new_id, activity_type, suggested_run_type_id, CONCAT('[TEST] ', LEFT(activity_name, 248)),
                   start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, 'pending', raw_payload
            FROM tl_garmin_pending_workouts
            WHERE id = :id AND runner_id = :rid AND status = 'pending'
              AND LEFT(garmin_activity_id, 6) <> 'apple_' AND LEFT(garmin_activity_id, 10) <> 'test_copy_'");
        $stmt->execute(array(':new_id' => 'test_copy_' . bin2hex(random_bytes(12)),
            ':id' => $pendingId, ':rid' => $loggedRunnerId));
        if ($stmt->rowCount() !== 1) throw new RuntimeException('האימון אינו זמין להעתקה.');
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'apple_setup' || $action === 'apple_regenerate') {
        $stmtApple = $conn->prepare("SELECT webhook_token, is_active, last_sync_at FROM tl_apple_watch_connections WHERE runner_id = :rid LIMIT 1");
        $stmtApple->execute(array(':rid' => $loggedRunnerId));
        $existing = $stmtApple->fetch(PDO::FETCH_ASSOC);

        if (!$existing || $action === 'apple_regenerate' || empty($existing['webhook_token'])) {
            $newTok = generateSafeRandomHex(20);
            $stUp = $conn->prepare("
                INSERT INTO tl_apple_watch_connections (runner_id, webhook_token, is_active, connected_at)
                VALUES (:rid, :tok, 1, NOW())
                ON DUPLICATE KEY UPDATE webhook_token = VALUES(webhook_token), is_active = 1, connected_at = NOW()
            ");
            $stUp->execute(array(':rid' => $loggedRunnerId, ':tok' => $newTok));
            $tokenToUse = $newTok;
            $lastSync = $existing ? (string)$existing['last_sync_at'] : '';
        } else {
            if ((int)$existing['is_active'] !== 1) {
                $conn->prepare("UPDATE tl_apple_watch_connections SET is_active = 1, connected_at = NOW() WHERE runner_id = :rid")
                     ->execute(array(':rid' => $loggedRunnerId));
            }
            $tokenToUse = $existing['webhook_token'];
            $lastSync = (string)$existing['last_sync_at'];
        }

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data' => array(
                'apple_is_connected' => true,
                'webhook_url' => buildAppleWebhookFullUrl($tokenToUse),
                'last_sync' => $lastSync
            )
        ));

    } elseif ($action === 'apple_disconnect') {
        $stmt = $conn->prepare("UPDATE tl_apple_watch_connections SET is_active = 0 WHERE runner_id = :rid");
        $stmt->execute(array(':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'mark_approved') {
        $pendingId = isset($_POST['pending_id']) ? (int)$_POST['pending_id'] : 0;
        $stmt = $conn->prepare("UPDATE tl_garmin_pending_workouts SET status = 'approved' WHERE id = :id AND runner_id = :rid");
        $stmt->execute(array(':id' => $pendingId, ':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'dismiss') {
        $pendingId = isset($_POST['pending_id']) ? (int)$_POST['pending_id'] : 0;
        $stmt = $conn->prepare("UPDATE tl_garmin_pending_workouts SET status = 'dismissed' WHERE id = :id AND runner_id = :rid");
        $stmt->execute(array(':id' => $pendingId, ':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'disconnect') {
        $stmt = $conn->prepare("UPDATE tl_garmin_connections SET is_active = 0, access_token = NULL, refresh_token = NULL WHERE runner_id = :rid");
        $stmt->execute(array(':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'start_oauth') {
        if (!defined('GARMIN_CLIENT_ID') || GARMIN_CLIENT_ID === '') {
            throw new Exception('מפתחות Garmin API טרם הוגדרו ב-garmin_config.php');
        }

        $conn->exec("DELETE FROM tl_garmin_oauth_states WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");

        $rawBytes = function_exists('random_bytes') ? random_bytes(32) : openssl_random_pseudo_bytes(32);
        $verifier = rtrim(strtr(base64_encode($rawBytes), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = generateSafeRandomHex(16);

        $stmtState = $conn->prepare("
            INSERT INTO tl_garmin_oauth_states (state_token, runner_id, code_verifier, created_at)
            VALUES (:st, :rid, :cv, NOW())
        ");
        $stmtState->execute(array(
            ':st'  => $state,
            ':rid' => $loggedRunnerId,
            ':cv'  => $verifier
        ));

        $authUrl = GARMIN_AUTH_URL . '?' . http_build_query(array(
            'client_id'             => GARMIN_CLIENT_ID,
            'response_type'         => 'code',
            'state'                 => $state,
            'redirect_uri'          => GARMIN_REDIRECT_URI,
            'code_challenge'        => $challenge,
            'code_challenge_method' => 'S256'
        ));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('auth_url' => $authUrl)));

    } elseif ($action === 'simulate_workout') {
        if (!$isAdmin) { throw new Exception('סימולציית אימון מורשית לאדמין בלבד.'); }
        $fakeActId = 'sim_' . time();
        $nowLocal = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("
            INSERT INTO tl_garmin_pending_workouts
                (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
                 start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status)
            VALUES
                (:rid, :aid, 'RUNNING', 1, 'ריצת בוקר - גבעת רם', :stime, 16.2, 4450, 152, 171, 185, '', 'pending')
        ");
        $stmt->execute(array(':rid' => $loggedRunnerId, ':aid' => $fakeActId, ':stime' => $nowLocal));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('simulated' => true)));

    } elseif ($action === 'simulate_apple_workout') {
        if (!$isAdmin) { throw new Exception('סימולציית אימון מורשית לאדמין בלבד.'); }
        $fakeAppleId = 'apple_sim_' . time();
        $nowLocal = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("
            INSERT INTO tl_garmin_pending_workouts
                (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
                 start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status)
            VALUES
                (:rid, :aid, 'RUNNING', 1, 'ריצת חוץ - Apple Watch Fitness', :stime, 12.5, 3375, 149, 168, 120, '', 'pending')
        ");
        $stmt->execute(array(':rid' => $loggedRunnerId, ':aid' => $fakeAppleId, ':stime' => $nowLocal));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('simulated' => true)));
    }

    $conn = null;
} catch (Exception $e) {
    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => $e->getMessage()), 'data' => null));
}
