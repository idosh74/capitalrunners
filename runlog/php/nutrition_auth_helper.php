<?php
/**
 * זיהוי סשן מתאמן מחובר ל-RunLog ללא הפניית אורחים לדף התחברות (Zero-Redirect Auth Helper)
 * נתיב בשרת: public_html/runlog/php/nutrition_auth_helper.php
 */

function nutAuthHmacSecret() {
    return hash('sha256', __DIR__ . '|' . php_uname('n') . '|cpr_runlog_nut_auth_v2');
}

function nutIssueSignedRunnerToken($runnerId) {
    $rid = (int)$runnerId;
    if ($rid <= 0) return '';
    $exp = time() + (14 * 86400);
    $sig = hash_hmac('sha256', $rid . '|' . $exp, nutAuthHmacSecret());
    return $rid . '.' . $exp . '.' . $sig;
}

function nutVerifySignedRunnerToken($token) {
    if (!is_string($token) || $token === '') return 0;
    $parts = explode('.', trim($token));
    if (count($parts) !== 3) return 0;
    $rid = (int)$parts[0];
    $exp = (int)$parts[1];
    $sig = (string)$parts[2];
    if ($rid <= 0 || $exp < time() || strlen($sig) !== 64) return 0;
    $expected = hash_hmac('sha256', $rid . '|' . $exp, nutAuthHmacSecret());
    if (function_exists('hash_equals')) {
        return hash_equals($expected, $sig) ? $rid : 0;
    }
    return ($expected === $sig) ? $rid : 0;
}

/**
 * טעינת קובצי המחלקות של RunLog מתוך html_page_init.php / ajax_page_init.php לפני session_start()
 * כדי שאובייקט MemberAuthentication בסשן ייטען כמחלקה מלאה מבלי להפעיל redirect לאורחים!
 */
function nutBootstrapRunlogClassesWithoutRedirect() {
    $phpDir = __DIR__;
    $initFiles = array($phpDir . '/html_page_init.php', $phpDir . '/ajax_page_init.php');

    foreach ($initFiles as $initFile) {
        if (!@is_file($initFile) || !@is_readable($initFile)) continue;
        $src = (string)@file_get_contents($initFile);
        if ($src === '') continue;

        // אם קיים session_name מותאם ב-init של היומן — נפעיל אותו לפני session_start
        if (session_status() === PHP_SESSION_NONE && preg_match('/session_name\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $src, $mSn)) {
            @session_name($mSn[1]);
        }

        // חילוץ כל קובצי המחלקות שנטענים ב-init (ללא קובצי init/login בעצמם כדי למנוע redirect)
        if (preg_match_all('/(?:require_once|include_once|require|include)\s*(?:\(\s*)?[\'"]([^\'"]+\.php)[\'"]\s*\)?\s*;/i', $src, $mReqs)) {
            foreach ($mReqs[1] as $relPath) {
                $base = strtolower(basename($relPath));
                if (strpos($base, 'init') !== false || strpos($base, 'login') !== false || strpos($base, 'logout') !== false) {
                    continue;
                }
                $candidates = array(
                    $phpDir . '/' . ltrim($relPath, './'),
                    dirname($phpDir) . '/' . ltrim($relPath, './')
                );
                foreach ($candidates as $cand) {
                    if (@is_file($cand) && @is_readable($cand)) {
                        try { require_once $cand; } catch (Throwable $e) {} catch (Exception $e) {}
                        break;
                    }
                }
            }
        }
        break;
    }

    // בדיקת שמות נפוצים למחלקת האימות בתיקיית runlog/php
    foreach (array('constants.php', 'db_secure_connect.php', 'utils.php', 'member_authentication.php', 'MemberAuthentication.php', 'authentication.php', 'session.php') as $commonFn) {
        $p = $phpDir . '/' . $commonFn;
        if (@is_file($p) && @is_readable($p)) {
            try { require_once $p; } catch (Throwable $e) {} catch (Exception $e) {}
        }
    }
}

function nutExtractIdFromAnyObject($obj) {
    if (!is_object($obj)) return 0;
    foreach (array('getMemberId', 'getRunnerId', 'getUserId', 'getId') as $m) {
        if (method_exists($obj, $m)) {
            try {
                $v = (int)$obj->$m();
                if ($v > 0) return $v;
            } catch (Throwable $e) {} catch (Exception $e) {}
        }
    }
    // שליפת שדות private/protected גם אם האובייקט פוענח כ-__PHP_Incomplete_Class
    $vars = (array)$obj;
    foreach ($vars as $rawKey => $val) {
        if (!is_scalar($val) || !is_numeric($val)) continue;
        $iv = (int)$val;
        if ($iv <= 0) continue;
        $cleanKey = strtolower(trim(str_replace("\0", ' ', (string)$rawKey)));
        $parts = preg_split('/\s+/', $cleanKey);
        $prop = end($parts);
        if (in_array($prop, array('m_memberid', 'memberid', 'member_id', 'm_member_id', 'runner_id', 'runnerid', 'm_runnerid', 'm_id', 'userid', 'user_id', 'id'), true)) {
            return $iv;
        }
    }
    return 0;
}

class RlNutritionMemberAuthBridge {
    private $rid;
    private $name;
    private $admin;
    private $coach;

    public function __construct($rid, $name = '', $admin = 0, $coach = 0) {
        $this->rid   = (int)$rid;
        $this->name  = (string)$name;
        $this->admin = (int)$admin;
        $this->coach = (int)$coach;
    }
    public function isAuthenticated() { return $this->rid > 0; }
    public function getMemberId()     { return $this->rid; }
    public function getMemberName()   { return $this->name; }
    public function isAdmin()         { return $this->admin; }
    public function isCoach()         { return $this->coach; }
}

/**
 * מחזיר מערך מלא על המתאמן המחובר (אם קיים) ומייצר $memberAuthentication תואם ל-widgets/header.php
 */
function nutResolveRunnerSession($conn = null) {
    global $memberAuthentication;

    nutBootstrapRunlogClassesWithoutRedirect();

    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }

    $runnerId = 0;

    // 1. אובייקט גלובלי קיים
    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        $runnerId = nutExtractIdFromAnyObject($memberAuthentication);
    }

    // 2. אתחול בטוח של MemberAuthentication אם המחלקה נטענה
    if ($runnerId <= 0 && class_exists('MemberAuthentication')) {
        try {
            if (method_exists('MemberAuthentication', 'getInstance')) {
                $inst = MemberAuthentication::getInstance();
                $runnerId = nutExtractIdFromAnyObject($inst);
                if ($runnerId > 0) $memberAuthentication = $inst;
            } else {
                $ref = new ReflectionClass('MemberAuthentication');
                $ctor = $ref->getConstructor();
                if (!$ctor || $ctor->getNumberOfRequiredParameters() === 0) {
                    $inst = new MemberAuthentication();
                    $runnerId = nutExtractIdFromAnyObject($inst);
                    if ($runnerId > 0) $memberAuthentication = $inst;
                }
            }
        } catch (Throwable $e) {} catch (Exception $e) {}
    }

    // 3. סריקה של $_SESSION (כולל אובייקטים, שדות private ומערכים מקוננים)
    if ($runnerId <= 0 && !empty($_SESSION) && is_array($_SESSION)) {
        foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id', 'memberId', 'm_memberId', 'uid', 'id') as $k) {
            if (!empty($_SESSION[$k]) && is_scalar($_SESSION[$k]) && is_numeric($_SESSION[$k]) && (int)$_SESSION[$k] > 0) {
                $runnerId = (int)$_SESSION[$k];
                break;
            }
        }
        if ($runnerId <= 0) {
            foreach ($_SESSION as $sk => $sv) {
                if (is_object($sv)) {
                    $cand = nutExtractIdFromAnyObject($sv);
                    if ($cand > 0) { $runnerId = $cand; break; }
                } elseif (is_array($sv)) {
                    foreach (array('member_id', 'runner_id', 'memberId', 'm_memberId', 'id') as $nk) {
                        if (!empty($sv[$nk]) && is_numeric($sv[$nk]) && (int)$sv[$nk] > 0) {
                            $runnerId = (int)$sv[$nk];
                            break 2;
                        }
                    }
                }
            }
        }
    }

    // 4. גשר טוקן חתום קריפטוגרפית (HMAC) מתוך סרגל היומן (cpr_rl_auth ב-Cookie או rl_auth ב-URL)
    if ($runnerId <= 0) {
        if (!empty($_REQUEST['rl_auth'])) {
            $runnerId = nutVerifySignedRunnerToken((string)$_REQUEST['rl_auth']);
            if ($runnerId > 0 && !headers_sent()) {
                @setcookie('cpr_rl_auth', (string)$_REQUEST['rl_auth'], time() + (14 * 86400), '/');
            }
        }
        if ($runnerId <= 0 && !empty($_COOKIE['cpr_rl_auth'])) {
            $runnerId = nutVerifySignedRunnerToken((string)$_COOKIE['cpr_rl_auth']);
        }
    }

    if ($runnerId <= 0) {
        return array('is_member' => false, 'runner_id' => 0, 'member_name' => '', 'age' => 0, 'weight' => 0, 'is_admin' => 0, 'is_coach' => 0);
    }

    // פתיחת חיבור למסד אם לא הועבר כדי לאמת מול tl_runners ולשלוף את שם המשתמש האמיתי!
    if (!$conn) {
        if (function_exists('rlGetPdoConnection')) {
            try { $conn = rlGetPdoConnection(); } catch (Exception $e) {}
        } elseif (function_exists('getConnection')) {
            try { $conn = getConnection(); } catch (Exception $e) {}
        }
    }

    $memberName = '';
    $age = 0;
    $lastWeight = 0;
    $isAdmin = 0;
    $isCoach = 0;

    if ($conn) {
        try {
            $conn->exec("SET NAMES utf8");
            $rCols = array();
            $stCols = $conn->query("SHOW COLUMNS FROM tl_runners");
            while ($stCols && ($cr = $stCols->fetch(PDO::FETCH_ASSOC))) {
                $rCols[$cr['Field']] = true;
            }
            $st = $conn->prepare("SELECT * FROM tl_runners WHERE id = :id LIMIT 1");
            $st->execute(array(':id' => $runnerId));
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return array('is_member' => false, 'runner_id' => 0, 'member_name' => '', 'age' => 0, 'weight' => 0, 'is_admin' => 0, 'is_coach' => 0);
            }

            $memberName = isset($row['member_name']) ? trim((string)$row['member_name']) : '';
            foreach (array('m_is_admin', 'is_admin', 'admin') as $ac) {
                if (!empty($row[$ac])) $isAdmin = 1;
            }
            foreach (array('m_is_coach', 'is_coach', 'coach') as $cc) {
                if (!empty($row[$cc])) $isCoach = 1;
            }

            if (!empty($row['birthday']) && $row['birthday'] !== '0000-00-00') {
                $bTs = strtotime($row['birthday']);
                if ($bTs !== false && $bTs > strtotime('1925-01-01')) {
                    $calcAge = (int)floor((time() - $bTs) / (365.25 * 86400));
                    if ($calcAge >= 12 && $calcAge <= 99) $age = $calcAge;
                }
            }

            $stTbl = $conn->query("SHOW TABLES LIKE 'tl_events'");
            if ($stTbl && $stTbl->fetchColumn() !== false) {
                $eCols = array();
                $stEc = $conn->query("SHOW COLUMNS FROM tl_events");
                while ($stEc && ($ec = $stEc->fetch(PDO::FETCH_ASSOC))) {
                    $eCols[$ec['Field']] = true;
                }
                if (isset($eCols['weight'])) {
                    $stW = $conn->prepare("SELECT weight FROM tl_events WHERE runner_id = :rid AND weight >= 35 AND weight <= 200 ORDER BY run_date DESC, id DESC LIMIT 1");
                    $stW->execute(array(':rid' => $runnerId));
                    $wv = $stW->fetchColumn();
                    if ($wv !== false && (float)$wv > 0) {
                        $lastWeight = round((float)$wv, 1);
                    }
                }
            }
        } catch (Exception $e) {}
    }

    if (!isset($memberAuthentication) || !is_object($memberAuthentication) || !method_exists($memberAuthentication, 'getMemberId') || (int)$memberAuthentication->getMemberId() <= 0) {
        $memberAuthentication = new RlNutritionMemberAuthBridge($runnerId, $memberName, $isAdmin, $isCoach);
    }

    // רענון קוקי האימות החתום אם טרם נשלחו כותרות
    if (!headers_sent()) {
        $tok = nutIssueSignedRunnerToken($runnerId);
        if ($tok !== '') {
            @setcookie('cpr_rl_auth', $tok, time() + (14 * 86400), '/');
        }
    }

    return array(
        'is_member'   => true,
        'runner_id'   => $runnerId,
        'member_name' => $memberName,
        'age'         => $age,
        'weight'      => $lastWeight,
        'is_admin'    => $isAdmin,
        'is_coach'    => $isCoach
    );
}
