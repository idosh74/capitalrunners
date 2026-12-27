<?php
require_once 'ajax_page_init.php';

header('Content-Type: application/json; charset=utf-8');

$loggedMemberId = (int)$memberAuthentication->getMemberId();
$isAdmin = ($memberAuthentication->isAdmin() == 1);

if ($loggedMemberId <= 0) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => 'משתמש לא מחובר'),
        'data' => null
    ));
    exit;
}

function refreshAuthCookieIfPresent($memberId, $newPassword) {
    if (isset($_COOKIE[AUTH_COOKIE_NAME]) && defined('AUTH_SECRET_KEY') && defined('AUTH_COOKIE_DURATION')) {
        $memberHash = md5($memberId . '-' . $newPassword);
        $cookieAuth = openssl_encrypt($memberId . '-' . $memberHash, "AES-256-CBC", AUTH_SECRET_KEY);
        setcookie(AUTH_COOKIE_NAME, $cookieAuth, time() + AUTH_COOKIE_DURATION, '/');
        setcookie(AUTH_COOKIE_NAME, $cookieAuth, time() + AUTH_COOKIE_DURATION);
    }
}

function normalizeBirthdayForDb($isoOrEmpty) {
    $val = trim((string)$isoOrEmpty);
    if ($val === '' || $val === '0000-00-00') {
        return '0000-00-00 00:00:00';
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
        return $m[1] . '-' . $m[2] . '-' . $m[3] . ' 00:00:00';
    }
    return '0000-00-00 00:00:00';
}


function ensureTwoDecimalDistanceSchema($conn) {
    try {
        $stCol = $conn->query("SHOW COLUMNS FROM tl_runners LIKE 'm_two_decimal_distance'");
        if (!$stCol || $stCol->fetch(PDO::FETCH_ASSOC) === false) {
            $conn->exec("ALTER TABLE tl_runners ADD COLUMN m_two_decimal_distance TINYINT(1) NOT NULL DEFAULT 0");
        }
    } catch (Exception $e) {}

    // וידוא שעמודות המרחק ב-tl_events שומרות לפחות 3 ספרות אחרי הנקודה (גם ל-10.25 ק"מ וגם לשחייה במטרים)
    try {
        foreach (array('run_distance', 'warmup_distance', 'cooldown_distance') as $dCol) {
            $stEvCol = $conn->query("SHOW COLUMNS FROM tl_events LIKE " . $conn->quote($dCol));
            $cInfo = $stEvCol ? $stEvCol->fetch(PDO::FETCH_ASSOC) : false;
            if ($cInfo && !empty($cInfo['Type'])) {
                $tLower = strtolower((string)$cInfo['Type']);
                if (preg_match('/^(decimal|numeric)\((\d+),(\d+)\)/', $tLower, $m)) {
                    $scale = (int)$m[3];
                    if ($scale < 2) {
                        $conn->exec("ALTER TABLE tl_events MODIFY COLUMN `$dCol` DECIMAL(7,3) NOT NULL DEFAULT 0");
                    }
                } elseif (strpos($tLower, 'int') !== false) {
                    $conn->exec("ALTER TABLE tl_events MODIFY COLUMN `$dCol` DECIMAL(7,3) NOT NULL DEFAULT 0");
                }
            }
        }
    } catch (Exception $e) {}
}

function extractIsoBirthday($dbVal) {
    $s = trim((string)$dbVal);
    if ($s === '' || strpos($s, '0000-00-00') === 0) {
        return '';
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $s, $m)) {
        return $m[1];
    }
    return '';
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensureTwoDecimalDistanceSchema($conn);

    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'load_me';

    // 1. שליפת ההגדרות האישיות של המשתמש המחובר
    if ($action === 'load_me') {
        $stmt = $conn->prepare("
            SELECT id, member_name, email, birthday,
                   COALESCE(m_show_weight, 0) AS show_weight,
                   COALESCE(m_two_decimal_distance, 0) AS two_decimal_distance
            FROM tl_runners
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute(array(':id' => $loggedMemberId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new Exception('פרטי המשתמש לא נמצאו');
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array(
                'id' => (int)$row['id'],
                'member_name' => (string)$row['member_name'],
                'email' => (string)$row['email'],
                'birthday_iso' => extractIsoBirthday($row['birthday']),
                'show_weight' => ((int)$row['show_weight'] === 1),
                'two_decimal_distance' => ((int)$row['two_decimal_distance'] === 1)
            )
        ));
        exit;
    }

    // 2. שמירת הגדרות אישיות (מייל, תאריך לידה, משקל וסיסמה אופציונלית) של המשתמש המחובר בלבד
    if ($action === 'save_me') {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $birthdayIso = isset($_POST['birthday']) ? trim($_POST['birthday']) : '';
        $showWeight = (!empty($_POST['show_weight'])) ? 1 : 0;
        $twoDecimalDistance = (!empty($_POST['two_decimal_distance'])) ? 1 : 0;
        $newPassword = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
        $confirmPassword = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('נא להזין כתובת אימייל תקינה');
        }

        // וידוא שהאימייל לא תפוס על ידי מתאמן אחר
        $stDup = $conn->prepare("SELECT id FROM tl_runners WHERE LOWER(email) = LOWER(:em) AND id <> :id LIMIT 1");
        $stDup->execute(array(':em' => $email, ':id' => $loggedMemberId));
        if ($stDup->fetch(PDO::FETCH_ASSOC)) {
            throw new Exception('כתובת האימייל הזו כבר משויכת למשתמש אחר במערכת');
        }

        $birthdayDb = normalizeBirthdayForDb($birthdayIso);

        if ($newPassword !== '') {
            if (strlen($newPassword) < 3) {
                throw new Exception('הסיסמה החדשה קצרה מדי (לפחות 3 תווים)');
            }
            if ($newPassword !== $confirmPassword) {
                throw new Exception('אימות הסיסמה אינו תואם לסיסמה החדשה');
            }

            $stmt = $conn->prepare("
                UPDATE tl_runners
                SET email = :email,
                    birthday = :bday,
                    m_show_weight = :sw,
                    m_two_decimal_distance = :tdd,
                    member_num = :pwd
                WHERE id = :id
            ");
            $stmt->execute(array(
                ':email' => $email,
                ':bday'  => $birthdayDb,
                ':sw'    => $showWeight,
                ':tdd'   => $twoDecimalDistance,
                ':pwd'   => $newPassword,
                ':id'    => $loggedMemberId
            ));

            refreshAuthCookieIfPresent($loggedMemberId, $newPassword);
        } else {
            $stmt = $conn->prepare("
                UPDATE tl_runners
                SET email = :email,
                    birthday = :bday,
                    m_show_weight = :sw,
                    m_two_decimal_distance = :tdd
                WHERE id = :id
            ");
            $stmt->execute(array(
                ':email' => $email,
                ':bday'  => $birthdayDb,
                ':sw'    => $showWeight,
                ':tdd'   => $twoDecimalDistance,
                ':id'    => $loggedMemberId
            ));
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array('saved' => true, 'password_changed' => ($newPassword !== ''))
        ));
        exit;
    }

    // =====================================================================
    // פעולות ניהול משתמשים (מורשות לאדמין בלבד)
    // =====================================================================
    if (!$isAdmin) {
        throw new Exception('אין הרשאת מנהל לביצוע פעולה זו');
    }

    if ($action === 'admin_list_users') {
        $stmt = $conn->query("
            SELECT id,
                   member_name,
                   CASE WHEN COALESCE(member_num, '') <> '' THEN 1 ELSE 0 END AS has_password,
                   email,
                   birthday,
                   COALESCE(m_show_profile, 0) AS active_runner,
                   COALESCE(m_show_weight, 0) AS show_weight,
                   COALESCE(m_two_decimal_distance, 0) AS two_decimal_distance,
                   COALESCE(m_is_coach, 0) AS is_coach,
                   COALESCE(m_is_admin, 0) AS is_admin
            FROM tl_runners
            WHERE id <> 18600162
            ORDER BY COALESCE(m_show_profile, 0) DESC, member_name ASC
        ");
        $users = array();
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = array(
                'user_id' => (int)$r['id'],
                'member_name' => (string)$r['member_name'],
                'has_password' => (int)$r['has_password'],
                'email' => (string)$r['email'],
                'birthday_iso' => extractIsoBirthday($r['birthday']),
                'active_runner' => (int)$r['active_runner'],
                'show_weight' => (int)$r['show_weight'],
                'two_decimal_distance' => (int)$r['two_decimal_distance'],
                'is_coach' => (int)$r['is_coach'],
                'is_admin' => (int)$r['is_admin']
            );
        }
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('users' => $users)));
        exit;
    }

    if ($action === 'admin_save_user') {
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $memberName = isset($_POST['user_name']) ? trim($_POST['user_name']) : '';
        $password = isset($_POST['member_num']) ? trim($_POST['member_num']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $birthdayDb = normalizeBirthdayForDb(isset($_POST['birthday']) ? $_POST['birthday'] : '');
        $activeRunner = (!empty($_POST['active_runner'])) ? 1 : 0;
        $showWeight = (!empty($_POST['show_weight'])) ? 1 : 0;
        $twoDecimalDistance = (!empty($_POST['two_decimal_distance'])) ? 1 : 0;
        $setCoach = (!empty($_POST['is_coach'])) ? 1 : 0;
        $setAdmin = (!empty($_POST['is_admin'])) ? 1 : 0;

        if ($memberName === '') {
            throw new Exception('יש להזין שם מלא למתאמן');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('יש להזין כתובת אימייל תקינה');
        }
        if ($userId <= 0 && $password === '') {
            throw new Exception('יש להזין סיסמה ראשונית למשתמש חדש');
        }
        if ($password !== '' && strlen($password) < 4) {
            throw new Exception('סיסמה חדשה חייבת להכיל לפחות 4 תווים');
        }
        if ($userId === $loggedMemberId && $setAdmin === 0) {
            throw new Exception('לא ניתן להסיר הרשאת אדמין מהמשתמש שאיתו אתה מחובר כרגע');
        }

        // וידוא כפילות אימייל גם בעריכת אדמין
        $stDupAdm = $conn->prepare("SELECT id FROM tl_runners WHERE LOWER(email) = LOWER(:em) AND id <> :id LIMIT 1");
        $stDupAdm->execute(array(':em' => $email, ':id' => $userId));
        if ($stDupAdm->fetch(PDO::FETCH_ASSOC)) {
            throw new Exception('כתובת האימייל הזו כבר משויכת למשתמש אחר במערכת');
        }

        if ($userId > 0) {
            if ($password !== '') {
                $stmt = $conn->prepare("
                    UPDATE tl_runners
                    SET member_name = :nm,
                        member_num = :pwd,
                        email = :em,
                        birthday = :bd,
                        m_show_profile = :act,
                        m_show_weight = :sw,
                        m_two_decimal_distance = :tdd,
                        m_is_coach = :ic,
                        m_is_admin = :ia
                    WHERE id = :id
                ");
                $stmt->execute(array(
                    ':nm'  => $memberName,
                    ':pwd' => $password,
                    ':em'  => $email,
                    ':bd'  => $birthdayDb,
                    ':act' => $activeRunner,
                    ':sw'  => $showWeight,
                    ':tdd' => $twoDecimalDistance,
                    ':ic'  => $setCoach,
                    ':ia'  => $setAdmin,
                    ':id'  => $userId
                ));
            } else {
                $stmt = $conn->prepare("
                    UPDATE tl_runners
                    SET member_name = :nm,
                        email = :em,
                        birthday = :bd,
                        m_show_profile = :act,
                        m_show_weight = :sw,
                        m_two_decimal_distance = :tdd,
                        m_is_coach = :ic,
                        m_is_admin = :ia
                    WHERE id = :id
                ");
                $stmt->execute(array(
                    ':nm'  => $memberName,
                    ':em'  => $email,
                    ':bd'  => $birthdayDb,
                    ':act' => $activeRunner,
                    ':sw'  => $showWeight,
                    ':tdd' => $twoDecimalDistance,
                    ':ic'  => $setCoach,
                    ':ia'  => $setAdmin,
                    ':id'  => $userId
                ));
            }
            if ($userId === $loggedMemberId) {
                $_SESSION[MEMBER_NAME_SESSION_KEY_NAME] = $memberName;
                if ($password !== '') {
                    refreshAuthCookieIfPresent($loggedMemberId, $password);
                }
            }
        } else {
            $stmt = $conn->prepare("
                INSERT INTO tl_runners
                    (member_name, email, member_num, birthday, m_show_profile, m_show_weight, m_two_decimal_distance, m_is_coach, m_is_admin)
                VALUES
                    (:nm, :em, :pwd, :bd, :act, :sw, :tdd, :ic, :ia)
            ");
            $stmt->execute(array(
                ':nm'  => $memberName,
                ':em'  => $email,
                ':pwd' => $password,
                ':bd'  => $birthdayDb,
                ':act' => $activeRunner,
                ':sw'  => $showWeight,
                ':tdd' => $twoDecimalDistance,
                ':ic'  => $setCoach,
                ':ia'  => $setAdmin
            ));
        }

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
        exit;
    }

    if ($action === 'admin_delete_user') {
        $targetId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        if ($targetId <= 0) {
            throw new Exception('מזהה משתמש לא תקין');
        }
        if ($targetId === $loggedMemberId) {
            throw new Exception('לא ניתן למחוק את המשתמש שאיתו אתה מחובר כרגע');
        }

        // בדיקה אם קיימים אימונים היסטוריים למתאמן כדי למנוע מחיקת היסטוריה בטעות אם יש Foreign Keys
        $stCount = $conn->prepare("SELECT COUNT(*) FROM tl_events WHERE runner_id = :id");
        $stCount->execute(array(':id' => $targetId));
        $evCount = (int)$stCount->fetchColumn();
        $forceDelete = (!empty($_POST['force_delete']));

        if ($evCount > 0 && !$forceDelete) {
            echo json_encode(array(
                'status' => array('ecode' => 2, 'emessage' => 'למתאמן זה קיימים ' . $evCount . ' אימונים במערכת.'),
                'data' => array('events_count' => $evCount)
            ));
            exit;
        }

        if ($evCount > 0 && $forceDelete) {
            $conn->prepare("DELETE FROM tl_comments WHERE event_id IN (SELECT id FROM tl_events WHERE runner_id = :id)")->execute(array(':id' => $targetId));
            $conn->prepare("DELETE FROM tl_events WHERE runner_id = :id")->execute(array(':id' => $targetId));
            $conn->prepare("DELETE FROM tl_shoes WHERE runner_id = :id")->execute(array(':id' => $targetId));
            $conn->prepare("DELETE FROM tl_courses WHERE runner_id = :id")->execute(array(':id' => $targetId));
        }

        $stDel = $conn->prepare("DELETE FROM tl_runners WHERE id = :id");
        $stDel->execute(array(':id' => $targetId));

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    throw new Exception('פעולה לא מוכרת');
} catch (Exception $e) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data' => null
    ));
}
