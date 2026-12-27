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
            @session_start();
        }
    }

    private function isHttpsRequest()
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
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

    /**
     * Tests if current member is authenticated according to this order:
     * 1. If an authentication session value exists
     * 2. If an authentication cookie exists
     */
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

    /**
     * Returns the authenticated member id if member is authenticated, empty string otherwise.
     */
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
        $stmt = $conn->prepare("SELECT id, member_num FROM tl_runners WHERE LOWER(TRIM(tl_runners.email)) = LOWER(?) LIMIT 1");
        $stmt->execute(array($memberEmail));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row)
        {
            return false;
        }

        $storedPassword = (string)$row['member_num'];
        $passwordMatched = false;

        // תמיכה הן בסיסמאות מוצפנות (bcrypt/argon2) והן בסיסמאות הקיימות במערכת
        if (strpos($storedPassword, '$2y$') === 0 || strpos($storedPassword, '$argon2') === 0) {
            $passwordMatched = password_verify($memberPassword, $storedPassword);
        } else {
            $passwordMatched = hash_equals($storedPassword, $memberPassword);
        }

        if (!$passwordMatched)
        {
            return false;
        }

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

        $decrypted = @openssl_decrypt($_COOKIE[AUTH_COOKIE_NAME], "AES-256-CBC", AUTH_SECRET_KEY);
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

        return $cookieAuth;
    }

    private function setCookieAuth($memberId, $storedPassword)
    {
        $memberHash = md5("$memberId-$storedPassword");
        $cookieAuth = @openssl_encrypt("$memberId-$memberHash", "AES-256-CBC", AUTH_SECRET_KEY);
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
