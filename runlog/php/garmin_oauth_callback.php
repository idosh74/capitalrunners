<?php
require_once 'html_page_init.php';
require_once 'garmin_config.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$loggedRunnerId = (int)$memberAuthentication->getMemberId();
if ($loggedRunnerId <= 0 || empty($_GET['code'])) {
    header('Location: ../dashboard.php?garmin=error');
    exit;
}

if (empty($_SESSION['garmin_oauth_state']) || $_GET['state'] !== $_SESSION['garmin_oauth_state']) {
    die('שגיאת אבטחה באימות OAuth מול Garmin (State mismatch).');
}

$code = $_GET['code'];
$verifier = isset($_SESSION['garmin_pkce_verifier']) ? $_SESSION['garmin_pkce_verifier'] : '';

$ch = curl_init(GARMIN_TOKEN_URL);
curl_setopt_array($ch, array(
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
    CURLOPT_POSTFIELDS => http_build_query(array(
        'grant_type' => 'authorization_code',
        'client_id' => GARMIN_CLIENT_ID,
        'client_secret' => GARMIN_CLIENT_SECRET,
        'code' => $code,
        'code_verifier' => $verifier,
        'redirect_uri' => GARMIN_REDIRECT_URI
    ))
));
$tokenResp = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($tokenResp['access_token'])) {
    header('Location: ../dashboard.php?garmin=token_failed');
    exit;
}

$accessToken = $tokenResp['access_token'];
$refreshToken = isset($tokenResp['refresh_token']) ? $tokenResp['refresh_token'] : '';
$expiresIn = isset($tokenResp['expires_in']) ? (int)$tokenResp['expires_in'] : 86400;
$expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

// שליפת ה-userId הייחודי של הרץ מ-Garmin כדי לשייך אליו Webhooks עתידיים
$chUser = curl_init(GARMIN_USER_ID_URL);
curl_setopt_array($chUser, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $accessToken)
));
$userResp = json_decode(curl_exec($chUser), true);
curl_close($chUser);

$garminUserId = isset($userResp['userId']) ? $userResp['userId'] : '';
if ($garminUserId === '') {
    header('Location: ../dashboard.php?garmin=userid_failed');
    exit;
}

$conn = getConnection();
ensureGarminTables($conn);
$stmt = $conn->prepare("
    INSERT INTO tl_garmin_connections (runner_id, garmin_user_id, access_token, refresh_token, token_expires_at, is_active)
    VALUES (:rid, :guid, :at, :rt, :exp, 1)
    ON DUPLICATE KEY UPDATE
        garmin_user_id = VALUES(garmin_user_id),
        access_token = VALUES(access_token),
        refresh_token = VALUES(refresh_token),
        token_expires_at = VALUES(token_expires_at),
        is_active = 1
");
$stmt->execute(array(
    ':rid' => $loggedRunnerId,
    ':guid' => $garminUserId,
    ':at' => $accessToken,
    ':rt' => $refreshToken,
    ':exp' => $expiresAt
));

header('Location: ../dashboard.php?garmin=connected');
exit;
