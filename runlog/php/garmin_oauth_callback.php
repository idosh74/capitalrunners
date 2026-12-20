<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/garmin_config.php';

$dashboardBaseUrl = 'https://cp-runners.com/runlog/dashboard.php';

// טעינה בטוחה של חיבור ה-DB ללא בדיקת Session (כדי שפתיחה מאפליקציית Garmin Connect באייפון לא תיזרק ל-404)
$dbCandidates = array('db.php', 'database.php', 'db_connect.php', 'connection.php', 'constants.php', 'utils.php');
foreach ($dbCandidates as $cand) {
    if (!function_exists('getConnection') && file_exists(__DIR__ . '/' . $cand)) {
        include_once __DIR__ . '/' . $cand;
    }
}
if (!function_exists('getConnection') && file_exists(__DIR__ . '/ajax_page_init.php')) {
    $initSrc = file_get_contents(__DIR__ . '/ajax_page_init.php');
    if (preg_match_all('/(?:require|include)(?:_once)?\s*[\(\'"\s]+([A-Za-z0-9_\-\.\/]+\.php)[\'"\)\s]*;/i', $initSrc, $m)) {
        foreach ($m[1] as $incFile) {
            if (stripos($incFile, 'auth') !== false || stripos($incFile, 'session') !== false) {
                continue;
            }
            $fullPath = __DIR__ . '/' . ltrim($incFile, './');
            if (!function_exists('getConnection') && file_exists($fullPath)) {
                include_once $fullPath;
            }
        }
    }
}
if (!function_exists('getConnection')) {
    function getConnection() {
        return new PDO(
            'mysql:host=localhost;dbname=u574399506_tlog;charset=utf8',
            'u574399506_tlog',
            'LongMayURun20@#',
            array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
        );
    }
}

// אם המשתמש לחץ Cancel במסך של Garmin
if (!empty($_GET['error'])) {
    header('Location: ' . $dashboardBaseUrl . '?garmin=cancelled');
    exit;
}

$code = isset($_GET['code']) ? trim((string)$_GET['code']) : '';
$state = isset($_GET['state']) ? trim((string)$_GET['state']) : '';

if ($code === '' || $state === '') {
    header('Location: ' . $dashboardBaseUrl . '?garmin=missing_params');
    exit;
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ensureGarminTables($conn);

    // שליפת הבקשה מתוך ה-DB לפי ה-state (עובד גם כשחוזרים מאפליקציית Garmin Connect לדפדפן אחר!)
    $stmtState = $conn->prepare("
        SELECT runner_id, code_verifier
        FROM tl_garmin_oauth_states
        WHERE state_token = :st AND created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
        LIMIT 1
    ");
    $stmtState->execute(array(':st' => $state));
    $stateRow = $stmtState->fetch(PDO::FETCH_ASSOC);

    if (!$stateRow) {
        // גיבוי אחרון לסשן למקרה שמישהו התחיל תהליך בדיוק בזמן העדכון
        if (session_status() === PHP_SESSION_NONE) @session_start();
        if (!empty($_SESSION['garmin_oauth_state']) && $_SESSION['garmin_oauth_state'] === $state && !empty($_SESSION['member_id'])) {
            $loggedRunnerId = (int)$_SESSION['member_id'];
            $verifier = isset($_SESSION['garmin_pkce_verifier']) ? $_SESSION['garmin_pkce_verifier'] : '';
        } else {
            header('Location: ' . $dashboardBaseUrl . '?garmin=state_expired');
            exit;
        }
    } else {
        $loggedRunnerId = (int)$stateRow['runner_id'];
        $verifier = $stateRow['code_verifier'];

        // מחיקת ה-state החד-פעמי לאחר השימוש
        $stmtDel = $conn->prepare("DELETE FROM tl_garmin_oauth_states WHERE state_token = :st");
        $stmtDel->execute(array(':st' => $state));
    }

    // החלפת ה-code ב-Access Token מול Garmin
    $ch = curl_init(GARMIN_TOKEN_URL);
    curl_setopt_array($ch, array(
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => array('Content-Type: application/x-www-form-urlencoded'),
        CURLOPT_POSTFIELDS     => http_build_query(array(
            'grant_type'    => 'authorization_code',
            'client_id'     => GARMIN_CLIENT_ID,
            'client_secret' => GARMIN_CLIENT_SECRET,
            'code'          => $code,
            'code_verifier' => $verifier,
            'redirect_uri'  => GARMIN_REDIRECT_URI
        ))
    ));
    $rawTokenResp = curl_exec($ch);
    curl_close($ch);

    $tokenResp = json_decode($rawTokenResp, true);
    if (empty($tokenResp['access_token'])) {
        header('Location: ' . $dashboardBaseUrl . '?garmin=token_failed');
        exit;
    }

    $accessToken = $tokenResp['access_token'];
    $refreshToken = isset($tokenResp['refresh_token']) ? $tokenResp['refresh_token'] : '';
    $expiresIn = isset($tokenResp['expires_in']) ? (int)$tokenResp['expires_in'] : 86400;
    $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

    // שליפת ה-userId הייחודי של הרץ מ-Garmin
    $chUser = curl_init(GARMIN_USER_ID_URL);
    curl_setopt_array($chUser, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => array('Authorization: Bearer ' . $accessToken)
    ));
    $userResp = json_decode(curl_exec($chUser), true);
    curl_close($chUser);

    $garminUserId = isset($userResp['userId']) ? trim((string)$userResp['userId']) : '';
    if ($garminUserId === '') {
        header('Location: ' . $dashboardBaseUrl . '?garmin=userid_failed');
        exit;
    }

    $stmtSave = $conn->prepare("
        INSERT INTO tl_garmin_connections (runner_id, garmin_user_id, access_token, refresh_token, token_expires_at, is_active)
        VALUES (:rid, :guid, :at, :rt, :exp, 1)
        ON DUPLICATE KEY UPDATE
            garmin_user_id   = VALUES(garmin_user_id),
            access_token     = VALUES(access_token),
            refresh_token    = VALUES(refresh_token),
            token_expires_at = VALUES(token_expires_at),
            is_active        = 1
    ");
    $stmtSave->execute(array(
        ':rid'  => $loggedRunnerId,
        ':guid' => $garminUserId,
        ':at'   => $accessToken,
        ':rt'   => $refreshToken,
        ':exp'  => $expiresAt
    ));

    header('Location: ' . $dashboardBaseUrl . '?garmin=connected');
    exit;
} catch (Throwable $t) {
    header('Location: ' . $dashboardBaseUrl . '?garmin=server_error');
    exit;
} catch (Exception $e) {
    header('Location: ' . $dashboardBaseUrl . '?garmin=server_error');
    exit;
}
