<?php
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

require_once 'constants.php';
require_once 'utils.php';
require_once 'DBLogger.php';
require_once 'member_authentication.php';

if (file_exists(__DIR__ . '/smtp_config.php')) {
    require_once __DIR__ . '/smtp_config.php';
}

header('Content-Type: application/json; charset=utf-8');

$memberAuthentication = new memberAuthentication();
$isAuthenticated = $memberAuthentication->isMemberAuthenticated();
$loggedMemberId = $isAuthenticated ? (int)$memberAuthentication->getMemberId() : 0;
$isAdmin = ($isAuthenticated && $memberAuthentication->isAdmin() == 1);

function ensurePasswordResetTable($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_password_resets (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        request_ip VARCHAR(64) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pr_token (token_hash),
        INDEX idx_pr_runner (runner_id, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function generateSecureResetToken() {
    if (function_exists('random_bytes')) {
        return bin2hex(random_bytes(24));
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        return bin2hex(openssl_random_pseudo_bytes(24));
    }
    return hash('sha256', uniqid(mt_rand(), true) . microtime(true));
}

function resolveTrustedRunlogHost() {
    $rawHost = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : 'cp-runners.com';
    $cleanHost = preg_replace('/:\d+$/', '', $rawHost);
    $allowedHosts = array('cp-runners.com', 'www.cp-runners.com', 'localhost', '127.0.0.1');
    if (in_array($cleanHost, $allowedHosts, true) || preg_match('/^[a-z0-9\-]+\.cp-runners\.com$/', $cleanHost)) {
        return ($cleanHost === 'localhost' || $cleanHost === '127.0.0.1') ? $rawHost : $cleanHost;
    }
    return 'cp-runners.com';
}

function buildBaseRunlogUrl() {
    $host = resolveTrustedRunlogHost();
    $isLocal = (strpos($host, 'localhost') === 0 || strpos($host, '127.0.0.1') === 0);
    $scheme = $isLocal ? 'http' : 'https';
    $scriptDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    return $scheme . '://' . $host . $scriptDir;
}

/**
 * קריאת תגובה מרובת-שורות משרת SMTP
 */
function smtpReadResponse($fp) {
    $data = '';
    while (!feof($fp)) {
        $line = fgets($fp, 515);
        if ($line === false) break;
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtpSendCmd($fp, $cmd, $expectedPrefix) {
    if ($cmd !== null) {
        fwrite($fp, $cmd . "\r\n");
    }
    $resp = smtpReadResponse($fp);
    $code = substr(trim($resp), 0, 3);
    if (is_array($expectedPrefix)) {
        return in_array($code, $expectedPrefix, true) ? array(true, $resp) : array(false, $resp);
    }
    return ($code === (string)$expectedPrefix) ? array(true, $resp) : array(false, $resp);
}

/**
 * שליחת מייל מאומתת דרך SMTP (למשל Gmail עם App Password של capitalrunners8@gmail.com)
 */
function sendEmailViaSmtp($smtpHost, $smtpPort, $smtpUser, $smtpPass, $fromEmail, $encodedFromName, $replyTo, $toEmail, $encodedSubject, $htmlBody, &$errOut) {
    $errOut = '';
    $remote = ((int)$smtpPort === 465) ? ('ssl://' . $smtpHost . ':465') : ('tcp://' . $smtpHost . ':' . (int)$smtpPort);
    $ctx = stream_context_create(array(
        'ssl' => array(
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false
        )
    ));

    $fp = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        $errOut = 'SMTP connect failed: ' . $errstr . ' (' . $errno . ')';
        return false;
    }
    stream_set_timeout($fp, 12);

    list($ok, $resp) = smtpSendCmd($fp, null, '220');
    if (!$ok) { $errOut = 'Greeting: ' . trim($resp); fclose($fp); return false; }

    $ehloHost = 'cp-runners.com';
    list($ok, $resp) = smtpSendCmd($fp, 'EHLO ' . $ehloHost, '250');
    if (!$ok) { $errOut = 'EHLO: ' . trim($resp); fclose($fp); return false; }

    if ((int)$smtpPort === 587) {
        list($ok, $resp) = smtpSendCmd($fp, 'STARTTLS', '220');
        if (!$ok) { $errOut = 'STARTTLS: ' . trim($resp); fclose($fp); return false; }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $errOut = 'TLS handshake failed';
            fclose($fp);
            return false;
        }
        list($ok, $resp) = smtpSendCmd($fp, 'EHLO ' . $ehloHost, '250');
        if (!$ok) { $errOut = 'EHLO TLS: ' . trim($resp); fclose($fp); return false; }
    }

    list($ok, $resp) = smtpSendCmd($fp, 'AUTH LOGIN', '334');
    if (!$ok) { $errOut = 'AUTH LOGIN: ' . trim($resp); fclose($fp); return false; }

    list($ok, $resp) = smtpSendCmd($fp, base64_encode($smtpUser), '334');
    if (!$ok) { $errOut = 'SMTP User rejected: ' . trim($resp); fclose($fp); return false; }

    $cleanPass = str_replace(' ', '', trim((string)$smtpPass));
    list($ok, $resp) = smtpSendCmd($fp, base64_encode($cleanPass), '235');
    if (!$ok) { $errOut = 'SMTP Auth failed (בדוק סיסמת אפליקציה): ' . trim($resp); fclose($fp); return false; }

    list($ok, $resp) = smtpSendCmd($fp, 'MAIL FROM:<' . $fromEmail . '>', '250');
    if (!$ok) { $errOut = 'MAIL FROM: ' . trim($resp); fclose($fp); return false; }

    list($ok, $resp) = smtpSendCmd($fp, 'RCPT TO:<' . $toEmail . '>', array('250', '251'));
    if (!$ok) { $errOut = 'RCPT TO: ' . trim($resp); fclose($fp); return false; }

    list($ok, $resp) = smtpSendCmd($fp, 'DATA', '354');
    if (!$ok) { $errOut = 'DATA: ' . trim($resp); fclose($fp); return false; }

    $msgId = '<' . bin2hex(openssl_random_pseudo_bytes(12)) . '@cp-runners.com>';
    $mimeHeaders = array(
        'Date: ' . date('r'),
        'Message-ID: ' . $msgId,
        'From: ' . $encodedFromName . ' <' . $fromEmail . '>',
        'Reply-To: ' . $replyTo,
        'To: <' . $toEmail . '>',
        'Subject: ' . $encodedSubject,
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64'
    );

    $bodyB64 = chunk_split(base64_encode($htmlBody), 76, "\r\n");
    $payload = implode("\r\n", $mimeHeaders) . "\r\n\r\n" . $bodyB64 . "\r\n.";

    list($ok, $resp) = smtpSendCmd($fp, $payload, '250');
    smtpSendCmd($fp, 'QUIT', '221');
    fclose($fp);

    if (!$ok) {
        $errOut = 'DATA send: ' . trim($resp);
        return false;
    }
    return true;
}

function sendPasswordResetEmail($toEmail, $runnerName, $resetLink) {
    $host = preg_replace('/:\d+$/', '', resolveTrustedRunlogHost());
    $cleanHost = preg_replace('/^www\./i', '', $host);
    if (strpos($cleanHost, '.') === false) {
        $cleanHost = 'cp-runners.com';
    }

    $clubReplyTo = 'capitalrunners8@gmail.com';
    $subjectText = 'רצי הבירה - איפוס סיסמה ליומן הריצה';
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subjectText) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode('מועדון רצי הבירה') . '?=';

    $safeName = htmlspecialchars($runnerName, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

    $htmlBody = '<!DOCTYPE html><html dir="rtl" lang="he"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,sans-serif;direction:rtl;text-align:right;color:#1e1b4b;">'
        . '<div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #ede9fe;border-radius:18px;overflow:hidden;box-shadow:0 8px 20px rgba(76,29,149,0.08);">'
        . '  <div style="background:linear-gradient(135deg,#4c1d95 0%,#be185d 100%);padding:20px 24px;color:#ffffff;">'
        . '    <h2 style="margin:0;font-size:20px;">מועדון רצי הבירה • יומן אימונים</h2>'
        . '  </div>'
        . '  <div style="padding:24px;">'
        . '    <p style="font-size:16px;margin-top:0;">שלום <strong>' . $safeName . '</strong>,</p>'
        . '    <p style="font-size:15px;line-height:1.6;color:#334155;">התקבלה בקשה לאיפוס הסיסמה שלך במערכת מעקב האימונים של רצי הבירה. לבחירת סיסמה חדשה לחץ/י על הכפתור הבא (הקישור תקף ל-60 דקות):</p>'
        . '    <div style="text-align:center;margin:26px 0;">'
        . '      <a href="' . $safeLink . '" style="display:inline-block;padding:12px 28px;border-radius:999px;background:#6d28d9;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;">בחירת סיסמה חדשה</a>'
        . '    </div>'
        . '    <p style="font-size:13px;line-height:1.5;color:#64748b;">אם הכפתור אינו נפתח, ניתן להעתיק ולהדביק את הקישור הבא בדפדפן:<br>'
        . '      <a href="' . $safeLink . '" style="color:#6d28d9;word-break:break-all;" dir="ltr">' . $safeLink . '</a>'
        . '    </p>'
        . '    <hr style="border:none;border-top:1px solid #f1f5f9;margin:20px 0;">'
        . '    <p style="font-size:12.5px;color:#94a3b8;margin-bottom:0;">אם לא ביקשת לאפס את הסיסמה, ניתן להתעלם מהודעה זו — הסיסמה הנוכחית שלך לא תשתנה.</p>'
        . '  </div>'
        . '</div>'
        . '</body></html>';

    // 1. עדיפות ראשונה: שליחה מאומתת דרך SMTP (למשל capitalrunners8@gmail.com) אם הוגדר smtp_config.php
    $smtpHost = defined('RL_SMTP_HOST') ? trim((string)RL_SMTP_HOST) : '';
    $smtpPort = defined('RL_SMTP_PORT') ? (int)RL_SMTP_PORT : 465;
    $smtpUser = defined('RL_SMTP_USER') ? trim((string)RL_SMTP_USER) : '';
    $smtpPass = defined('RL_SMTP_PASS') ? trim((string)RL_SMTP_PASS) : '';
    $smtpErr  = '';

    if ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '' && strpos($smtpPass, 'PASTE_') === false) {
        $smtpFrom = (defined('RL_SMTP_FROM') && trim((string)RL_SMTP_FROM) !== '') ? trim((string)RL_SMTP_FROM) : $smtpUser;
        $okSmtp = sendEmailViaSmtp($smtpHost, $smtpPort, $smtpUser, $smtpPass, $smtpFrom, $encodedFromName, $clubReplyTo, $toEmail, $encodedSubject, $htmlBody, $smtpErr);
        if ($okSmtp) {
            return array('ok' => true, 'mode' => 'smtp', 'from' => $smtpFrom, 'error' => '');
        }
    }

    // 2. גיבוי: PHP mail() עם Envelope Sender (-f) תקני וקידוד Base64 ל-Body למניעת שבירת שורות ב-Exim/Postfix
    $fromEmail = 'noreply@' . $cleanHost;
    $headers = array(
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'From: ' . $encodedFromName . ' <' . $fromEmail . '>',
        'Reply-To: ' . $clubReplyTo,
        'Return-Path: ' . $fromEmail
    );
    $encodedBody = chunk_split(base64_encode($htmlBody), 76, "\n");
    $okMail = @mail($toEmail, $encodedSubject, $encodedBody, implode("\n", $headers), '-f' . $fromEmail);
    if (!$okMail) {
        $okMail = @mail($toEmail, $encodedSubject, $encodedBody, implode("\r\n", $headers));
    }

    return array(
        'ok'    => (bool)$okMail,
        'mode'  => 'php_mail',
        'from'  => $fromEmail,
        'error' => $smtpErr
    );
}

function createAndSendResetForRunner($conn, $runnerRow, $ignoreRateLimit = false) {
    $runnerId = (int)$runnerRow['id'];
    $email = trim((string)$runnerRow['email']);
    $name = trim((string)$runnerRow['member_name']);

    if (!$ignoreRateLimit) {
        $stRecent = $conn->prepare("
            SELECT COUNT(*) FROM tl_password_resets
            WHERE runner_id = :rid
              AND used_at IS NULL
              AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
        ");
        $stRecent->execute(array(':rid' => $runnerId));
        if ((int)$stRecent->fetchColumn() > 0) {
            return array('sent' => true, 'throttled' => true, 'link' => '', 'mode' => 'throttled', 'from' => '', 'error' => '');
        }
    }

    $rawToken = generateSecureResetToken();
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + 3600);
    $ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string)$_SERVER['REMOTE_ADDR'], 0, 60) : '';

    $conn->prepare("UPDATE tl_password_resets SET used_at = NOW() WHERE runner_id = :rid AND used_at IS NULL")
         ->execute(array(':rid' => $runnerId));

    $stIns = $conn->prepare("
        INSERT INTO tl_password_resets (runner_id, token_hash, expires_at, request_ip)
        VALUES (:rid, :th, :exp, :ip)
    ");
    $stIns->execute(array(
        ':rid' => $runnerId,
        ':th'  => $tokenHash,
        ':exp' => $expiresAt,
        ':ip'  => $ip
    ));

    $resetLink = buildBaseRunlogUrl() . '/reset_password.php?token=' . urlencode($rawToken);
    $mailInfo = sendPasswordResetEmail($email, $name, $resetLink);

    return array(
        'sent'      => !empty($mailInfo['ok']),
        'throttled' => false,
        'link'      => $resetLink,
        'mode'      => isset($mailInfo['mode']) ? $mailInfo['mode'] : 'php_mail',
        'from'      => isset($mailInfo['from']) ? $mailInfo['from'] : '',
        'error'     => isset($mailInfo['error']) ? $mailInfo['error'] : ''
    );
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensurePasswordResetTable($conn);

    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

    if ($action === 'request_reset') {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('נא להזין כתובת אימייל תקינה');
        }

        $clientIp = isset($_SERVER['REMOTE_ADDR']) ? substr((string)$_SERVER['REMOTE_ADDR'], 0, 60) : '';
        if ($clientIp !== '') {
            $stIpLimit = $conn->prepare("SELECT COUNT(*) FROM tl_password_resets WHERE request_ip = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
            $stIpLimit->execute(array(':ip' => $clientIp));
            if ((int)$stIpLimit->fetchColumn() >= 5) {
                echo json_encode(array(
                    'status' => array('ecode' => 0, 'emessage' => ''),
                    'data' => array('message' => 'אם כתובת האימייל קיימת במערכת, נשלח אליה כעת קישור לאיפוס הסיסמה.')
                ));
                exit;
            }
        }

        $stmt = $conn->prepare("SELECT id, member_name, email FROM tl_runners WHERE LOWER(TRIM(email)) = LOWER(:em) LIMIT 1");
        $stmt->execute(array(':em' => $email));
        $runner = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($runner) {
            createAndSendResetForRunner($conn, $runner, false);
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array('message' => 'אם כתובת האימייל קיימת במערכת, נשלח אליה כעת קישור לאיפוס הסיסמה (מומלץ לבדוק גם בתיקיית קידומי מכירות / ספאם).')
        ));
        exit;
    }

    if ($action === 'admin_send_reset') {
        if (!$isAdmin) {
            throw new Exception('פעולה זו מורשית לאדמין בלבד');
        }
        $targetId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        if ($targetId <= 0) {
            throw new Exception('מזהה משתמש לא תקין');
        }

        $stmt = $conn->prepare("SELECT id, member_name, email FROM tl_runners WHERE id = :id LIMIT 1");
        $stmt->execute(array(':id' => $targetId));
        $runner = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$runner) {
            throw new Exception('המשתמש לא נמצא');
        }
        if (empty($runner['email']) || !filter_var(trim($runner['email']), FILTER_VALIDATE_EMAIL)) {
            throw new Exception('למשתמש זה לא מוגדרת כתובת אימייל תקינה');
        }

        $res = createAndSendResetForRunner($conn, $runner, true);

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array(
                'mail_sent'     => (bool)$res['sent'],
                'delivery_mode' => $res['mode'],
                'sender_from'   => $res['from'],
                'smtp_error'    => $res['error'],
                'email'         => $runner['email'],
                'member_name'   => $runner['member_name'],
                'reset_link'    => $res['link']
            )
        ));
        exit;
    }

    if ($action === 'verify_token') {
        $rawToken = isset($_GET['token']) ? trim($_GET['token']) : '';
        if ($rawToken === '' || strlen($rawToken) < 20) {
            throw new Exception('קישור האיפוס אינו תקין');
        }
        $tokenHash = hash('sha256', $rawToken);
        $nowStr = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            SELECT pr.id, pr.runner_id, pr.expires_at, pr.used_at, r.member_name, r.email
            FROM tl_password_resets pr
            JOIN tl_runners r ON r.id = pr.runner_id
            WHERE pr.token_hash = :th
            LIMIT 1
        ");
        $stmt->execute(array(':th' => $tokenHash));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception('קישור האיפוס אינו תקין או שכבר הוחלף בקישור חדש');
        }
        if (!empty($row['used_at'])) {
            throw new Exception('קישור זה כבר נוצל לאיפוס סיסמה. ניתן לבקש קישור חדש.');
        }
        if ($row['expires_at'] < $nowStr) {
            throw new Exception('פג תוקפו של קישור האיפוס (תקף ל-60 דקות). אנא בקש/י קישור חדש.');
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array(
                'member_name' => $row['member_name'],
                'email' => $row['email']
            )
        ));
        exit;
    }

    if ($action === 'perform_reset') {
        $rawToken = isset($_POST['token']) ? trim($_POST['token']) : '';
        $newPassword = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
        $confirmPassword = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

        if ($rawToken === '' || strlen($rawToken) < 20) {
            throw new Exception('קישור האיפוס אינו תקין');
        }
        if (strlen($newPassword) < 3) {
            throw new Exception('הסיסמה החדשה חייבת להכיל לפחות 3 תווים');
        }
        if ($newPassword !== $confirmPassword) {
            throw new Exception('אימות הסיסמה אינו תואם לסיסמה החדשה');
        }

        $tokenHash = hash('sha256', $rawToken);
        $nowStr = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            SELECT pr.id, pr.runner_id, pr.expires_at, pr.used_at
            FROM tl_password_resets pr
            WHERE pr.token_hash = :th
            LIMIT 1
        ");
        $stmt->execute(array(':th' => $tokenHash));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !empty($row['used_at']) || $row['expires_at'] < $nowStr) {
            throw new Exception('קישור האיפוס פג תוקף או כבר נוצל. אנא בקש/י קישור חדש.');
        }

        $runnerId = (int)$row['runner_id'];

        $conn->prepare("UPDATE tl_runners SET member_num = :pwd WHERE id = :rid")
             ->execute(array(':pwd' => $newPassword, ':rid' => $runnerId));

        $conn->prepare("UPDATE tl_password_resets SET used_at = NOW() WHERE runner_id = :rid AND used_at IS NULL")
             ->execute(array(':rid' => $runnerId));

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array('reset' => true)
        ));
        exit;
    }

    throw new Exception('פעולה לא מוכרת');
} catch (Exception $e) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data' => null
    ));
}
