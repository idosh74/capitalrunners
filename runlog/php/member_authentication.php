<?php

require_once 'constants.php';
require_once 'DBLogger.php';
if (!function_exists('getConnection') && file_exists(__DIR__ . '/utils.php')) {
    require_once __DIR__ . '/utils.php';
}

/**
 * Manages the aspects of authenticating a member
 */
class memberAuthentication
{
    private function ensureSessionStarted()
    {
        if (session_status() === PHP_SESSION_NONE) {
            $secure = $this->isHttpsRequest();
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.cookie_httponly', '1');
            if ($secure) {
                @ini_set('session.cookie_secure', '1');
            }
            if (PHP_VERSION_ID >= 70300) {
                @session_set_cookie_params(array(
                    'lifetime' => 0,
                    'path'     => '/',
                    'secure'   => $secure,
                    'httponly' => true,
                    'samesite' => 'Lax'
                ));
            }
            @session_start();
        }
    }

    private function isHttpsRequest()
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    }

    private function getClientIpHash()
    {
        $ip = isset($_SERVER['HTTP_CF_CONNECTING_IP']) ? $_SERVER['HTTP_CF_CONNECTING_IP']
            : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0');
        return hash('sha256', 'cpr_rl_ip|' . trim((string)$ip));
    }

    private function isLoginRateLimited($conn)
    {
        try {
            $conn->exec("CREATE TABLE IF NOT EXISTS tl_login_attempts (
                ip_hash VARCHAR(64) NOT NULL PRIMARY KEY,
                fail_count INT NOT NULL DEFAULT 0,
                window_start DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

            $ipHash = $this->getClientIpHash();
            $st = $conn->prepare("SELECT fail_count, window_start FROM tl_login_attempts WHERE ip_hash = :iph LIMIT 1");
            $st->execute(array(':iph' => $ipHash));
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return false;
            }
            $winTs = strtotime($row['window_start']);
            if ($winTs === false || (time() - $winTs) > 900) {
                $conn->prepare("DELETE FROM tl_login_attempts WHERE ip_hash = :iph")->execute(array(':iph' => $ipHash));
                return false;
            }
            return ((int)$row['fail_count'] >= 10);
        } catch (Exception $ignore) {
            return false;
        }
    }

    private function recordLoginAttempt($conn, $succeeded)
    {
        try {
            $ipHash = $this->getClientIpHash();
            if ($succeeded) {
                $conn->prepare("DELETE FROM tl_login_attempts WHERE ip_hash = :iph")->execute(array(':iph' => $ipHash));
                return;
            }
            $conn->prepare("
                INSERT INTO tl_login_attempts (ip_hash, fail_count, window_start, updated_at)
                VALUES (:iph, 1, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    fail_count = IF(TIMESTAMPDIFF(SECOND, window_start, NOW()) > 900, 1, fail_count + 1),
                    window_start = IF(TIMESTAMPDIFF(SECOND, window_start, NOW()) > 900, NOW(), window_start),
                    updated_at = NOW()
            ")->execute(array(':iph' => $ipHash));
        } catch (Exception $ignore) {}
    }

    private function sendAuthCookieHeader($value, $expiresAt)
    {
        $secure = $this->isHttpsRequest();
        if (PHP_VERSION_ID >= 70300) {
            setcookie(AUTH_COOKIE_NAME, $value, array(
                'expires'  => $expiresAt,
                'path'     => '/',
                'secure'   => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ));
        } else {
            setcookie(AUTH_COOKIE_NAME, $value, $expiresAt, '/; samesite=Lax', '', $secure, true);
        }
    }

    public function isMemberAuthenticated()
    {
        $this->ensureSessionStarted();
        if (isset($_SESSION[AUTH_SESSION_KEY_NAME]) && (int)$_SESSION[AUTH_SESSION_KEY_NAME] > 0)
        {
            return true;
        }
        else
        {
            $cookieAuth = $this->getCookieAuth();
            if (empty($cookieAuth))
            {
                return false;
            }
            else
            {
                $memberId = (int)$cookieAuth[0];
                $this->setSessionAuth($memberId, false);
                return true;
            }
        }
    }

    public function getMemberId()
    {
        $this->ensureSessionStarted();
        if (isset($_SESSION[AUTH_SESSION_KEY_NAME]))
        {
            return $_SESSION[AUTH_SESSION_KEY_NAME];
        }
        else
        {
            return '';
        }
    }

    public function getStravaId()
    {
        $memberId = (int)$this->getMemberId();
        if ($memberId <= 0) {
            return '';
        }
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT s_client_id FROM tl_runners WHERE tl_runners.id = ? LIMIT 1");
        $stmt->execute(array($memberId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return '';
        }
        return $row['s_client_id'];
    }

    public function getMemberName()
    {
        $this->ensureSessionStarted();
        if (isset($_SESSION[MEMBER_NAME_SESSION_KEY_NAME]))
        {
            return $_SESSION[MEMBER_NAME_SESSION_KEY_NAME];
        }
        else
        {
            $memberId = (int)$this->getMemberId();
            if ($memberId <= 0) {
                return '';
            }
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT member_name FROM tl_runners WHERE tl_runners.id = ? LIMIT 1");
            $stmt->execute(array($memberId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row)
            {
                return '';
            }

            $memberName = $row['member_name'];
            $_SESSION[MEMBER_NAME_SESSION_KEY_NAME] = $memberName;

            return $memberName;
        }
    }

    public function isAdmin()
    {
        $this->ensureSessionStarted();
        if (isset($_SESSION[MEMBER_ADMIN_SESSION_KEY_NAME]))
        {
            return $_SESSION[MEMBER_ADMIN_SESSION_KEY_NAME];
        }
        else
        {
            $memberId = (int)$this->getMemberId();
            if ($memberId <= 0) {
                return '';
            }
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT m_is_admin FROM tl_runners WHERE tl_runners.id = ? LIMIT 1");
            $stmt->execute(array($memberId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row)
            {
                return '';
            }

            $isAdmin = $row['m_is_admin'];
            $_SESSION[MEMBER_ADMIN_SESSION_KEY_NAME] = $isAdmin;

            return $isAdmin;
        }
    }

    public function isCoach()
    {
        $this->ensureSessionStarted();
        if (isset($_SESSION[MEMBER_COACH_SESSION_KEY_NAME]))
        {
            return $_SESSION[MEMBER_COACH_SESSION_KEY_NAME];
        }
        else
        {
            $memberId = (int)$this->getMemberId();
            if ($memberId <= 0) {
                return '';
            }
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT m_is_coach FROM tl_runners WHERE tl_runners.id = ? LIMIT 1");
            $stmt->execute(array($memberId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row)
            {
                return '';
            }

            $isCoach = $row['m_is_coach'];
            $_SESSION[MEMBER_COACH_SESSION_KEY_NAME] = $isCoach;

            return $isCoach;
        }
    }

    public function showWeigth()
    {
        $memberId = (int)$this->getMemberId();
        if ($memberId <= 0) {
            return '';
        }
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT m_show_weight FROM tl_runners WHERE tl_runners.id = ? LIMIT 1");
        $stmt->execute(array($memberId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row)
        {
            return '';
        }
        return $row['m_show_weight'];
    }

    public function redirectToLoginPage()
    {
        if (DBLogger::isDebugEnabled())
        {
            DBLogger::log(LOGGER_DBG, debug_backtrace(), 'Unauthenticated user. Redirect to login page');
        }
        header("Location: login.php");
        exit();
    }

    public function login($memberEmail, $memberPassword, $rememberMe)
    {
        $memberEmail = trim((string)$memberEmail);
        $memberPassword = (string)$memberPassword;
        if ($memberEmail === '' || $memberPassword === '')
        {
            return false;
        }

        if (!filter_var($memberEmail, FILTER_VALIDATE_EMAIL))
        {
            return false;
        }

        $conn = getConnection();
        if ($this->isLoginRateLimited($conn))
        {
            usleep(400000);
            return false;
        }

        $stmt = $conn->prepare("SELECT id, member_num FROM tl_runners WHERE LOWER(TRIM(tl_runners.email)) = LOWER(?) LIMIT 1");
        $stmt->execute(array($memberEmail));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row)
        {
            $this->recordLoginAttempt($conn, false);
            usleep(250000);
            return false;
        }

        $storedPassword = (string)$row['member_num'];
        $passwordMatched = false;

        if (strpos($storedPassword, '$2y$') === 0 || strpos($storedPassword, '$argon2') === 0) {
            $passwordMatched = password_verify($memberPassword, $storedPassword);
        } else {
            $passwordMatched = hash_equals($storedPassword, $memberPassword);
        }

        if (!$passwordMatched)
        {
            $this->recordLoginAttempt($conn, false);
            usleep(250000);
            return false;
        }

        $this->recordLoginAttempt($conn, true);
        $memberId = (int)$row['id'];
        $this->setSessionAuth($memberId, true);
        if ($rememberMe)
        {
            $this->setCookieAuth($memberId, $storedPassword);
        }

        return true;
    }

    public function logout()
    {
        $this->ensureSessionStarted();
        $_SESSION = array();
        $this->sendAuthCookieHeader('', time() - AUTH_COOKIE_DURATION);
        setcookie(AUTH_COOKIE_NAME, '', time() - AUTH_COOKIE_DURATION);
        @session_destroy();
    }

    private function getCookieAuth()
    {
        if (!isset($_COOKIE[AUTH_COOKIE_NAME]))
        {
            return null;
        }

        $rawCookie = (string)$_COOKIE[AUTH_COOKIE_NAME];

        // פורמט חדש מאובטח (v2.<memberId>.<hmac_sha256>) + תמיכה לאחור בעוגיות קיימות כדי שאף חבר מועדון לא ינותק
        if (strpos($rawCookie, 'v2.') === 0) {
            $parts = explode('.', $rawCookie);
            if (count($parts) !== 3 || !ctype_digit($parts[1])) {
                return null;
            }
            $memberId = (int)$parts[1];
            if ($memberId <= 0) {
                return null;
            }
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT id AS member_id, member_num AS member_password FROM tl_runners WHERE id = ? LIMIT 1");
            $stmt->execute(array($memberId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            $expectedSig = hash_hmac('sha256', $memberId . '|' . (string)$row['member_password'], AUTH_SECRET_KEY);
            if (!hash_equals($expectedSig, (string)$parts[2])) {
                return null;
            }
            return array($memberId, $parts[2]);
        }

        $decrypted = @openssl_decrypt($rawCookie, "AES-256-CBC", AUTH_SECRET_KEY);
        if (!is_string($decrypted) || $decrypted === '')
        {
            return null;
        }

        $cookieAuth = explode('-', $decrypted);
        if (!is_array($cookieAuth) || count($cookieAuth) != 2)
        {
            return null;
        }

        $memberId = $cookieAuth[0];
        if (!is_numeric($memberId) || intval($memberId) <= 0)
        {
            return null;
        }
        $memberId = intval($memberId);

        $conn = getConnection();
        $stmt = $conn->prepare("SELECT tl_runners.id AS member_id, tl_runners.member_num AS member_password FROM tl_runners WHERE tl_runners.id = ? LIMIT 1");
        $stmt->execute(array($memberId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row)
        {
            return null;
        }

        $memberHash = (string)$cookieAuth[1];
        $expectedHash = md5($memberId . '-' . (string)$row['member_password']);
        if (!hash_equals($expectedHash, $memberHash))
        {
            return null;
        }

        // שדרוג שקט של העוגייה הישנה לפורמט HMAC-SHA256 החדש
        $this->setCookieAuth($memberId, (string)$row['member_password']);
        return $cookieAuth;
    }

    private function setCookieAuth($memberId, $storedPassword)
    {
        $memberId = (int)$memberId;
        $sig = hash_hmac('sha256', $memberId . '|' . (string)$storedPassword, AUTH_SECRET_KEY);
        $cookieAuth = 'v2.' . $memberId . '.' . $sig;
        $this->sendAuthCookieHeader($cookieAuth, time() + AUTH_COOKIE_DURATION);
    }

    private function setSessionAuth($memberId, $regenerate = false)
    {
        $this->ensureSessionStarted();
        if ($regenerate) {
            @session_regenerate_id(true);
        }
        $_SESSION[AUTH_SESSION_KEY_NAME] = (int)$memberId;
        unset(
            $_SESSION[MEMBER_NAME_SESSION_KEY_NAME],
            $_SESSION[MEMBER_ADMIN_SESSION_KEY_NAME],
            $_SESSION[MEMBER_COACH_SESSION_KEY_NAME]
        );
    }
}
