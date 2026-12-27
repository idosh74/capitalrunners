<?php
require_once 'ajax_page_init.php';
date_default_timezone_set('Asia/Jerusalem');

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

function ensureRefreshmentsSchema($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_refreshment_schedule (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        event_date DATE NOT NULL,
        runner1_id INT NOT NULL DEFAULT 0,
        runner1_name VARCHAR(255) NOT NULL DEFAULT '',
        runner2_id INT NOT NULL DEFAULT 0,
        runner2_name VARCHAR(255) NOT NULL DEFAULT '',
        notes VARCHAR(255) NOT NULL DEFAULT '',
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_ref_date (event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_club_meta_flags (
        flag_key VARCHAR(80) NOT NULL PRIMARY KEY,
        flag_val VARCHAR(255) NOT NULL DEFAULT '',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_refreshment_swaps (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        requester_schedule_id INT NOT NULL,
        requester_runner_id INT NOT NULL,
        target_schedule_id INT NOT NULL,
        target_runner_id INT NOT NULL,
        note VARCHAR(255) NOT NULL DEFAULT '',
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        responded_at DATETIME NULL,
        INDEX idx_swap_target (target_runner_id, status),
        INDEX idx_swap_req (requester_runner_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function normalizeHebNameForMatch($name) {
    $s = trim((string)$name);
    $s = str_replace(array('"', "'", '״', '׳', '`', '-'), ' ', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return trim($s);
}

function matchRunnerIdByName($name, $runnersMapExact, $runnersMapLoose) {
    $clean = trim((string)$name);
    if ($clean === '') return 0;

    if (isset($runnersMapExact[$clean])) {
        return (int)$runnersMapExact[$clean];
    }

    $norm = normalizeHebNameForMatch($clean);
    if (isset($runnersMapLoose[$norm])) {
        return (int)$runnersMapLoose[$norm];
    }

    $collapsed = str_replace(array('ייי', 'יי', 'וו'), array('י', 'י', 'ו'), $norm);
    foreach ($runnersMapLoose as $candNorm => $rid) {
        $candCollapsed = str_replace(array('ייי', 'יי', 'וו'), array('י', 'י', 'ו'), $candNorm);
        if ($candCollapsed === $collapsed) {
            return (int)$rid;
        }
    }

    return 0;
}

function seedInitialRefreshmentScheduleIfNeeded($conn, $forceReseed = false) {
    $flagKey = 'refreshments_seed_2026_10_to_2027_03_v1';

    if (!$forceReseed) {
        $stFlag = $conn->prepare("SELECT flag_val FROM tl_club_meta_flags WHERE flag_key = :k LIMIT 1");
        $stFlag->execute(array(':k' => $flagKey));
        if ($stFlag->fetch(PDO::FETCH_ASSOC)) {
            return;
        }
    }

    $runnersExact = array();
    $runnersLoose = array();
    $stRunners = $conn->query("SELECT id, member_name FROM tl_runners WHERE id <> 18600162 ORDER BY COALESCE(m_show_profile, 0) DESC, id DESC");
    while ($r = $stRunners->fetch(PDO::FETCH_ASSOC)) {
        $nm = trim((string)$r['member_name']);
        if ($nm === '') continue;
        $rid = (int)$r['id'];
        if (!isset($runnersExact[$nm])) {
            $runnersExact[$nm] = $rid;
        }
        $norm = normalizeHebNameForMatch($nm);
        if (!isset($runnersLoose[$norm])) {
            $runnersLoose[$norm] = $rid;
        }
    }

    $seedRows = array(
        array('2026-10-05', 'אבי שיר',        'הלן איזנברג',     'סבב 1'),
        array('2026-10-12', 'איציק כהן',      'רמי כהן',         'סבב 2'),
        array('2026-10-19', 'יונתן בינג',     'מאיר בינג',       'רוב הקבוצה באמסטרדם'),
        array('2026-10-26', 'קרן שטראוס',     'רוברטו שטראוס',   'סבב 4'),
        array('2026-11-02', 'עידו שומר',      'איל אורן',        'סבב 5'),
        array('2026-11-09', 'רונית הד',       'רונן מורנו',      'סבב 6'),
        array('2026-11-16', 'אסף גולדברג',    'אסף גרינוולד',    'סבב 7'),
        array('2026-11-23', 'גאולית ענבי',    'אריאל וייס',      'סבב 8'),
        array('2026-11-30', 'ברכי דויטש',     'מתן יששכר',       'סבב 9'),
        array('2026-12-07', 'אילנה גוטמן',    'דוד שפיצר',       'חנוכה'),
        array('2026-12-14', 'דוד זלוטניק',    'דני בוגטירוב',    'סבב 11'),
        array('2026-12-21', 'חגי מלצר',       'חיים אלבוים',     'סבב 12'),
        array('2026-12-28', 'ליאור ברק',      'חיים בן הראש',    'סבב 13'),
        array('2027-01-04', 'חיים ליבוביץ',   'יאיר אוספנסקי',   'סבב 14'),
        array('2027-01-11', 'ידידיה חזני',    'יונתן הלוי',      'סבב 15'),
        array('2027-01-18', 'יוסי ליפטון',    'יעקב ציקורל',     'סבב 16'),
        array('2027-01-25', 'חי סלם',         'ליאור הרמן',      'סבב 17'),
        array('2027-02-01', 'מאיר סילברמן',   'ארז אידליץ',      'סבב 18'),
        array('2027-02-08', 'סילבי קדם',      'אבידן ארנברג',    'סבב 19'),
        array('2027-02-15', 'עלי רם',         'עמיחי לב',        'סבב 20'),
        array('2027-02-22', 'אמיל גרינשפון',  'דבורה קליין',     'סבב 21'),
        array('2027-03-01', 'רמי שמש',        'דן אריאל',        'סבב 22')
    );

    $conn->exec("DELETE FROM tl_refreshment_schedule WHERE notes LIKE '%ניסוי%'");

    $stCheckDate = $conn->prepare("SELECT id FROM tl_refreshment_schedule WHERE event_date = :ed LIMIT 1");
    $stInsert = $conn->prepare("
        INSERT INTO tl_refreshment_schedule
            (event_date, runner1_id, runner1_name, runner2_id, runner2_name, notes, created_by)
        VALUES
            (:ed, :r1id, :r1nm, :r2id, :r2nm, :notes, 0)
    ");

    foreach ($seedRows as $sr) {
        $evDate = $sr[0];
        $r1Name = $sr[1];
        $r2Name = $sr[2];
        $noteTxt = ($sr[3] && strpos($sr[3], 'סבב ') === 0) ? '' : $sr[3];

        $stCheckDate->execute(array(':ed' => $evDate));
        if ($stCheckDate->fetch(PDO::FETCH_ASSOC)) {
            continue;
        }

        $r1Id = matchRunnerIdByName($r1Name, $runnersExact, $runnersLoose);
        $r2Id = matchRunnerIdByName($r2Name, $runnersExact, $runnersLoose);

        $stInsert->execute(array(
            ':ed'    => $evDate,
            ':r1id'  => $r1Id,
            ':r1nm'  => $r1Name,
            ':r2id'  => $r2Id,
            ':r2nm'  => $r2Name,
            ':notes' => $noteTxt
        ));
    }

    $stSaveFlag = $conn->prepare("
        INSERT INTO tl_club_meta_flags (flag_key, flag_val)
        VALUES (:k, '1')
        ON DUPLICATE KEY UPDATE flag_val = '1'
    ");
    $stSaveFlag->execute(array(':k' => $flagKey));
}

function requireRefreshmentAdmin($isAdmin) {
    if (!$isAdmin) {
        throw new Exception('פעולה זו מורשית למנהלי מערכת (Admin) בלבד.');
    }
}

function getAlertStartMondayIso($eventDateIso) {
    $evTs = strtotime($eventDateIso . ' 12:00:00');
    if ($evTs === false) {
        return $eventDateIso;
    }
    $dow = (int)date('w', $evTs);
    $weekSundayTs = strtotime('-' . $dow . ' days', $evTs);
    $prevMondayTs = strtotime('-6 days', $weekSundayTs);
    return date('Y-m-d', $prevMondayTs);
}

function computeDaysUntilDate($isoDate) {
    $todayTs = strtotime(date('Y-m-d') . ' 00:00:00');
    $evTs = strtotime($isoDate . ' 00:00:00');
    if ($evTs === false) return 9999;
    return (int)round(($evTs - $todayTs) / 86400);
}

function formatIsoToHebSlash($isoDate) {
    $parts = explode('-', (string)$isoDate);
    if (count($parts) !== 3) return $isoDate;
    return $parts[2] . '/' . $parts[1] . '/' . $parts[0];
}

function getRunnerProfileById($conn, $runnerId) {
    $runnerId = (int)$runnerId;
    if ($runnerId <= 0) return null;
    $stmt = $conn->prepare("SELECT id, member_name, email FROM tl_runners WHERE id = :id LIMIT 1");
    $stmt->execute(array(':id' => $runnerId));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row : null;
}

function resolveRunnerNameById($conn, $runnerId, $fallbackName = '') {
    $prof = getRunnerProfileById($conn, $runnerId);
    return $prof ? trim((string)$prof['member_name']) : trim((string)$fallbackName);
}

function resolveTrustedRefreshmentHost() {
    $rawHost = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : 'cp-runners.com';
    $cleanHost = preg_replace('/:\d+$/', '', $rawHost);
    $allowedHosts = array('cp-runners.com', 'www.cp-runners.com', 'localhost', '127.0.0.1');
    if (in_array($cleanHost, $allowedHosts, true) || preg_match('/^[a-z0-9\-]+\.cp-runners\.com$/', $cleanHost)) {
        return ($cleanHost === 'localhost' || $cleanHost === '127.0.0.1') ? $rawHost : $cleanHost;
    }
    return 'cp-runners.com';
}

function buildRunlogBaseUrlForMail() {
    $host = resolveTrustedRefreshmentHost();
    $isLocal = (strpos($host, 'localhost') === 0 || strpos($host, '127.0.0.1') === 0);
    $scheme = $isLocal ? 'http' : 'https';
    $scriptDir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    return $scheme . '://' . $host . $scriptDir;
}

function sendRefreshmentHtmlMail($toEmail, $subjectText, $headingText, $bodyHtmlParagraphs, $ctaText) {
    $toEmail = trim((string)$toEmail);
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $host = preg_replace('/:\d+$/', '', resolveTrustedRefreshmentHost());
    $cleanHost = preg_replace('/^www\./i', '', $host);
    if (strpos($cleanHost, '.') === false) {
        $cleanHost = 'cp-runners.com';
    }
    $fromEmail = 'noreply@' . $cleanHost;

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subjectText) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode('מועדון רצי הבירה') . '?=';
    $pageUrl = htmlspecialchars(buildRunlogBaseUrlForMail() . '/refreshments.php', ENT_QUOTES, 'UTF-8');
    $safeHeading = htmlspecialchars($headingText, ENT_QUOTES, 'UTF-8');
    $safeCta = htmlspecialchars($ctaText, ENT_QUOTES, 'UTF-8');

    $htmlBody = '<!DOCTYPE html><html dir="rtl" lang="he"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,sans-serif;direction:rtl;text-align:right;color:#1e1b4b;">'
        . '<div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #ede9fe;border-radius:18px;overflow:hidden;box-shadow:0 8px 20px rgba(76,29,149,0.08);">'
        . '  <div style="background:linear-gradient(135deg,#4c1d95 0%,#be185d 100%);padding:20px 24px;color:#ffffff;">'
        . '    <h2 style="margin:0;font-size:20px;">' . $safeHeading . '</h2>'
        . '  </div>'
        . '  <div style="padding:24px;font-size:15px;line-height:1.65;color:#334155;">'
        .      $bodyHtmlParagraphs
        . '    <div style="text-align:center;margin:26px 0 10px;">'
        . '      <a href="' . $pageUrl . '" style="display:inline-block;padding:12px 26px;border-radius:999px;background:#6d28d9;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;">' . $safeCta . '</a>'
        . '    </div>'
        . '  </div>'
        . '</div>'
        . '</body></html>';

    $headers = array(
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . $encodedFromName . ' <' . $fromEmail . '>',
        'Reply-To: ' . $fromEmail,
        'X-Mailer: PHP/' . phpversion()
    );

    return @mail($toEmail, $encodedSubject, $htmlBody, implode("\r\n", $headers));
}

function fetchActiveRunnersForRefreshments($conn) {
    $cols = array();
    try {
        $stCols = $conn->query("SHOW COLUMNS FROM tl_runners");
        while ($c = $stCols->fetch(PDO::FETCH_ASSOC)) {
            $cols[strtolower($c['Field'])] = $c['Field'];
        }
    } catch (Exception $ignore) {}

    $conditions = array("r.id <> 18600162", "TRIM(COALESCE(r.member_name, '')) <> ''");

    if (isset($cols['m_show_profile'])) {
        $conditions[] = "COALESCE(r.`" . $cols['m_show_profile'] . "`, 1) = 1";
    }
    if (isset($cols['active'])) {
        $conditions[] = "COALESCE(r.`" . $cols['active'] . "`, 1) = 1";
    }
    if (isset($cols['m_is_active'])) {
        $conditions[] = "COALESCE(r.`" . $cols['m_is_active'] . "`, 1) = 1";
    }
    if (isset($cols['is_active'])) {
        $conditions[] = "COALESCE(r.`" . $cols['is_active'] . "`, 1) = 1";
    }
    if (isset($cols['deleted'])) {
        $conditions[] = "COALESCE(r.`" . $cols['deleted'] . "`, 0) = 0";
    }

    $whereClause = implode(' AND ', $conditions);
    $sql = "SELECT r.id, r.member_name
            FROM tl_runners r
            WHERE $whereClause
            ORDER BY r.member_name ASC";

    $list = array();
    $stRunners = $conn->query($sql);
    while ($ru = $stRunners->fetch(PDO::FETCH_ASSOC)) {
        $list[] = array(
            'id' => (int)$ru['id'],
            'name' => $ru['member_name']
        );
    }
    return $list;
}

function fetchPendingSwapsForMember($conn, $memberId, $todayIso) {
    $incoming = array();
    $outgoing = array();

    $sql = "
        SELECT sw.id,
               sw.requester_schedule_id,
               sw.requester_runner_id,
               COALESCE(rr.member_name, '') AS requester_name,
               DATE_FORMAT(sr.event_date, '%Y-%m-%d') AS requester_date,
               sw.target_schedule_id,
               sw.target_runner_id,
               COALESCE(rt.member_name, '') AS target_name,
               DATE_FORMAT(st.event_date, '%Y-%m-%d') AS target_date,
               COALESCE(sw.note, '') AS note
        FROM tl_refreshment_swaps sw
        JOIN tl_refreshment_schedule sr ON sr.id = sw.requester_schedule_id
        JOIN tl_refreshment_schedule st ON st.id = sw.target_schedule_id
        LEFT JOIN tl_runners rr ON rr.id = sw.requester_runner_id
        LEFT JOIN tl_runners rt ON rt.id = sw.target_runner_id
        WHERE sw.status = 'pending'
          AND sr.event_date >= :today1
          AND st.event_date >= :today2
          AND (sw.target_runner_id = :mid1 OR sw.requester_runner_id = :mid2)
        ORDER BY sw.id DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(
        ':today1' => $todayIso,
        ':today2' => $todayIso,
        ':mid1'   => $memberId,
        ':mid2'   => $memberId
    ));

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $item = array(
            'id' => (int)$row['id'],
            'requester_schedule_id' => (int)$row['requester_schedule_id'],
            'requester_runner_id' => (int)$row['requester_runner_id'],
            'requester_name' => (string)$row['requester_name'],
            'requester_date' => (string)$row['requester_date'],
            'target_schedule_id' => (int)$row['target_schedule_id'],
            'target_runner_id' => (int)$row['target_runner_id'],
            'target_name' => (string)$row['target_name'],
            'target_date' => (string)$row['target_date'],
            'note' => (string)$row['note']
        );
        if ((int)$row['target_runner_id'] === $memberId) {
            $incoming[] = $item;
        }
        if ((int)$row['requester_runner_id'] === $memberId) {
            $outgoing[] = $item;
        }
    }

    return array('incoming' => $incoming, 'outgoing' => $outgoing);
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensureRefreshmentsSchema($conn);
    seedInitialRefreshmentScheduleIfNeeded($conn, false);

    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'load';
    $todayIso = date('Y-m-d');

    // 1. התראות לבאנר העליון בכל דפי האתר: תזכורת שבועית + בקשות החלפה שממתינות לאישור המשתמש
    if ($action === 'my_alerts') {
        $maxDateIso = date('Y-m-d', strtotime('+21 days'));
        $stmt = $conn->prepare("
            SELECT s.id,
                   DATE_FORMAT(s.event_date, '%Y-%m-%d') AS event_date,
                   s.runner1_id,
                   COALESCE(NULLIF(r1.member_name, ''), s.runner1_name) AS runner1_name,
                   s.runner2_id,
                   COALESCE(NULLIF(r2.member_name, ''), s.runner2_name) AS runner2_name,
                   COALESCE(s.notes, '') AS notes
            FROM tl_refreshment_schedule s
            LEFT JOIN tl_runners r1 ON r1.id = s.runner1_id
            LEFT JOIN tl_runners r2 ON r2.id = s.runner2_id
            WHERE s.event_date >= :today
              AND s.event_date <= :max_date
            ORDER BY s.event_date ASC, s.id ASC
        ");
        $stmt->execute(array(':today' => $todayIso, ':max_date' => $maxDateIso));
        $alerts = array();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $r1Id = (int)$row['runner1_id'];
            $r2Id = (int)$row['runner2_id'];
            $isAssignedRunner = ($loggedMemberId > 0 && ($loggedMemberId === $r1Id || $loggedMemberId === $r2Id));

            if (!$isAdmin && !$isAssignedRunner) {
                continue;
            }

            $alertMonday = getAlertStartMondayIso($row['event_date']);
            if ($todayIso >= $alertMonday && $todayIso <= $row['event_date']) {
                $alerts[] = array(
                    'id' => (int)$row['id'],
                    'event_date' => $row['event_date'],
                    'days_until' => computeDaysUntilDate($row['event_date']),
                    'alert_monday' => $alertMonday,
                    'runner1_id' => $r1Id,
                    'runner1_name' => (string)$row['runner1_name'],
                    'runner2_id' => $r2Id,
                    'runner2_name' => (string)$row['runner2_name'],
                    'notes' => (string)$row['notes'],
                    'is_assigned_to_me' => $isAssignedRunner,
                    'is_admin_view' => ($isAdmin && !$isAssignedRunner)
                );
            }
        }

        $swapsData = fetchPendingSwapsForMember($conn, $loggedMemberId, $todayIso);

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array(
                'alerts' => $alerts,
                'pending_swaps' => $swapsData['incoming']
            )
        ));
        exit;
    }

    // 2. שליחת בקשת החלפה חדשה על ידי צד א' (כולל שליחת מייל לצד ב')
    if ($action === 'request_swap') {
        $reqScheduleId = isset($_POST['requester_schedule_id']) ? (int)$_POST['requester_schedule_id'] : 0;
        $targetScheduleId = isset($_POST['target_schedule_id']) ? (int)$_POST['target_schedule_id'] : 0;
        $targetRunnerId = isset($_POST['target_runner_id']) ? (int)$_POST['target_runner_id'] : 0;
        $note = isset($_POST['note']) ? trim((string)$_POST['note']) : '';
        if (function_exists('mb_substr')) {
            $note = mb_substr($note, 0, 200, 'UTF-8');
        } else {
            $note = substr($note, 0, 200);
        }

        if ($reqScheduleId <= 0 || $targetScheduleId <= 0 || $targetRunnerId <= 0) {
            throw new Exception('נא לבחור מתאמן ותאריך תקינים להחלפה');
        }
        if ($reqScheduleId === $targetScheduleId) {
            throw new Exception('לא ניתן לבצע החלפה בתוך אותו תאריך עצמו');
        }
        if ($targetRunnerId === $loggedMemberId) {
            throw new Exception('לא ניתן לשלוח בקשת החלפה לעצמך');
        }

        $stSched = $conn->prepare("SELECT * FROM tl_refreshment_schedule WHERE id = :id LIMIT 1");
        $stSched->execute(array(':id' => $reqScheduleId));
        $reqRow = $stSched->fetch(PDO::FETCH_ASSOC);

        $stSched->execute(array(':id' => $targetScheduleId));
        $targetRow = $stSched->fetch(PDO::FETCH_ASSOC);

        if (!$reqRow || !$targetRow) {
            throw new Exception('אחד משיבוצי הכיבוד שנבחרו לא נמצא');
        }
        if ($reqRow['event_date'] < $todayIso || $targetRow['event_date'] < $todayIso) {
            throw new Exception('ניתן להחליף רק תורנויות עתידיות');
        }
        if ((int)$reqRow['runner1_id'] !== $loggedMemberId && (int)$reqRow['runner2_id'] !== $loggedMemberId) {
            throw new Exception('אינך משובץ/ת בתאריך שבחרת להחליף');
        }
        if ((int)$targetRow['runner1_id'] !== $targetRunnerId && (int)$targetRow['runner2_id'] !== $targetRunnerId) {
            throw new Exception('המתאמן שנבחר כבר אינו משובץ בתאריך המבוקש');
        }
        // מניעת מצב שבו המתאמן כבר משובץ כבן הזוג השני באותו תאריך יעד
        if ((int)$targetRow['runner1_id'] === $loggedMemberId || (int)$targetRow['runner2_id'] === $loggedMemberId) {
            throw new Exception('את/ה כבר משובץ/ת בתאריך המבוקש');
        }
        if ((int)$reqRow['runner1_id'] === $targetRunnerId || (int)$reqRow['runner2_id'] === $targetRunnerId) {
            throw new Exception('המתאמן השני כבר משובץ בתאריך שלך');
        }

        // בדיקה אם כבר קיימת בקשה זהה פתוחה
        $stDup = $conn->prepare("
            SELECT id FROM tl_refreshment_swaps
            WHERE requester_schedule_id = :rs
              AND requester_runner_id = :rr
              AND target_schedule_id = :ts
              AND target_runner_id = :tr
              AND status = 'pending'
            LIMIT 1
        ");
        $stDup->execute(array(
            ':rs' => $reqScheduleId,
            ':rr' => $loggedMemberId,
            ':ts' => $targetScheduleId,
            ':tr' => $targetRunnerId
        ));
        if ($stDup->fetch(PDO::FETCH_ASSOC)) {
            throw new Exception('כבר נשלחה בקשת החלפה זהה שממתינה לאישור');
        }

        $stIns = $conn->prepare("
            INSERT INTO tl_refreshment_swaps
                (requester_schedule_id, requester_runner_id, target_schedule_id, target_runner_id, note, status)
            VALUES
                (:rs, :rr, :ts, :tr, :note, 'pending')
        ");
        $stIns->execute(array(
            ':rs'   => $reqScheduleId,
            ':rr'   => $loggedMemberId,
            ':ts'   => $targetScheduleId,
            ':tr'   => $targetRunnerId,
            ':note' => $note
        ));

        // שליחת מייל התראה למתאמן ב'
        $reqProfile = getRunnerProfileById($conn, $loggedMemberId);
        $targetProfile = getRunnerProfileById($conn, $targetRunnerId);
        $mailSent = false;

        if ($targetProfile && !empty($targetProfile['email'])) {
            $reqNameSafe = htmlspecialchars($reqProfile ? $reqProfile['member_name'] : 'מתאמן מהקבוצה', ENT_QUOTES, 'UTF-8');
            $targetNameSafe = htmlspecialchars($targetProfile['member_name'], ENT_QUOTES, 'UTF-8');
            $reqDateHeb = formatIsoToHebSlash($reqRow['event_date']);
            $targetDateHeb = formatIsoToHebSlash($targetRow['event_date']);
            $noteHtml = ($note !== '')
                ? ('<p style="background:#faf5ff;border-right:4px solid #7c3aed;padding:10px 14px;border-radius:8px;margin:14px 0;"><strong>הערה מ-' . $reqNameSafe . ':</strong> ' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '</p>')
                : '';

            $paragraphs = '<p style="margin-top:0;">שלום <strong>' . $targetNameSafe . '</strong>,</p>'
                . '<p><strong>' . $reqNameSafe . '</strong> מבקש/ת להחליף איתך את תורנות הבאת הכיבוד במועדון רצי הבירה:</p>'
                . '<ul style="background:#f8fafc;padding:14px 28px;border-radius:12px;border:1px solid #e2e8f0;">'
                . '  <li><strong>התאריך הנוכחי שלך:</strong> ' . $targetDateHeb . '</li>'
                . '  <li><strong>התאריך המוצע במקומו:</strong> ' . $reqDateHeb . '</li>'
                . '</ul>'
                . $noteHtml
                . '<p>כדי לאשר או לדחות את ההחלפה בלחיצה אחת, היכנס/י ליומן הריצה (הבקשה מופיעה בבאנר בראש האתר ובטאב מביאי כיבוד):</p>';

            $mailSent = sendRefreshmentHtmlMail(
                $targetProfile['email'],
                'רצי הבירה - בקשה להחלפת תורנות כיבוד מ-' . ($reqProfile ? $reqProfile['member_name'] : ''),
                'בקשה להחלפת תורנות כיבוד 🥐',
                $paragraphs,
                'לצפייה ואישור ההחלפה'
            );
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array('requested' => true, 'mail_sent' => (bool)$mailSent)
        ));
        exit;
    }

    // 3. אישור או דחייה של בקשת החלפה על ידי צד ב' (כולל ביצוע ההחלפה האוטומטי ושליחת מייל עדכון לצד א')
    if ($action === 'respond_swap') {
        $swapId = isset($_POST['swap_id']) ? (int)$_POST['swap_id'] : 0;
        $decision = isset($_POST['decision']) ? trim($_POST['decision']) : '';

        if ($swapId <= 0 || !in_array($decision, array('approve', 'reject'), true)) {
            throw new Exception('פרטי הפעולה אינם תקינים');
        }

        $conn->beginTransaction();
        try {
            $stSwap = $conn->prepare("SELECT * FROM tl_refreshment_swaps WHERE id = :id FOR UPDATE");
            $stSwap->execute(array(':id' => $swapId));
            $swap = $stSwap->fetch(PDO::FETCH_ASSOC);

            if (!$swap || $swap['status'] !== 'pending') {
                throw new Exception('בקשת ההחלפה כבר טופלה או בוטלה');
            }
            if ((int)$swap['target_runner_id'] !== $loggedMemberId) {
                throw new Exception('רק המתאמן שאליו נשלחה הבקשה יכול לאשר או לדחות אותה');
            }

            $reqRunnerId = (int)$swap['requester_runner_id'];
            $targetRunnerId = (int)$swap['target_runner_id'];
            $reqProfile = getRunnerProfileById($conn, $reqRunnerId);
            $targetProfile = getRunnerProfileById($conn, $targetRunnerId);
            $reqName = $reqProfile ? trim($reqProfile['member_name']) : '';
            $targetName = $targetProfile ? trim($targetProfile['member_name']) : '';

            $stSched = $conn->prepare("SELECT * FROM tl_refreshment_schedule WHERE id = :id FOR UPDATE");
            $stSched->execute(array(':id' => (int)$swap['requester_schedule_id']));
            $reqSched = $stSched->fetch(PDO::FETCH_ASSOC);

            $stSched->execute(array(':id' => (int)$swap['target_schedule_id']));
            $targetSched = $stSched->fetch(PDO::FETCH_ASSOC);

            if (!$reqSched || !$targetSched) {
                $conn->prepare("UPDATE tl_refreshment_swaps SET status = 'cancelled', responded_at = NOW() WHERE id = :id")
                     ->execute(array(':id' => $swapId));
                $conn->commit();
                throw new Exception('אחד משיבוצי הכיבוד נמחק בינתיים ולכן הבקשה בוטלה');
            }

            if ($decision === 'reject') {
                $conn->prepare("UPDATE tl_refreshment_swaps SET status = 'rejected', responded_at = NOW() WHERE id = :id")
                     ->execute(array(':id' => $swapId));
                $conn->commit();

                if ($reqProfile && !empty($reqProfile['email'])) {
                    $p = '<p style="margin-top:0;">שלום <strong>' . htmlspecialchars($reqName, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
                       . '<p><strong>' . htmlspecialchars($targetName, ENT_QUOTES, 'UTF-8') . '</strong> לא יכל/ה לאשר את בקשת ההחלפה בין התאריכים '
                       . formatIsoToHebSlash($reqSched['event_date']) . ' ו-' . formatIsoToHebSlash($targetSched['event_date']) . '.</p>'
                       . '<p>השיבוץ המקורי שלך נשאר ללא שינוי. ניתן לשלוח בקשת החלפה למתאמן אחר בלוח הכיבוד.</p>';
                    sendRefreshmentHtmlMail(
                        $reqProfile['email'],
                        'רצי הבירה - עדכון לגבי בקשת החלפת הכיבוד',
                        'עדכון בקשת החלפת כיבוד',
                        $p,
                        'למעבר ללוח מביאי הכיבוד'
                    );
                }

                echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('decision' => 'rejected')));
                exit;
            }

            // decision === 'approve': אימות מלא וביצוע החלפה אטומית
            if ($reqSched['event_date'] < $todayIso || $targetSched['event_date'] < $todayIso) {
                throw new Exception('אחד התאריכים כבר חלף ולכן לא ניתן להשלים את ההחלפה');
            }

            $reqSlot = ((int)$reqSched['runner1_id'] === $reqRunnerId) ? 1 : (((int)$reqSched['runner2_id'] === $reqRunnerId) ? 2 : 0);
            $targetSlot = ((int)$targetSched['runner1_id'] === $targetRunnerId) ? 1 : (((int)$targetSched['runner2_id'] === $targetRunnerId) ? 2 : 0);

            if ($reqSlot === 0 || $targetSlot === 0) {
                throw new Exception('אחד השיבוצים השתנה בינתיים ולכן לא ניתן להשלים את ההחלפה');
            }
            if (($reqSlot === 1 && (int)$reqSched['runner2_id'] === $targetRunnerId) ||
                ($reqSlot === 2 && (int)$reqSched['runner1_id'] === $targetRunnerId) ||
                ($targetSlot === 1 && (int)$targetSched['runner2_id'] === $reqRunnerId) ||
                ($targetSlot === 2 && (int)$targetSched['runner1_id'] === $reqRunnerId)) {
                throw new Exception('לא ניתן לשבץ את אותו מתאמן פעמיים באותו תאריך');
            }

            // עדכון שורת המבקש -> מקבלת את המאשר
            if ($reqSlot === 1) {
                $conn->prepare("UPDATE tl_refreshment_schedule SET runner1_id = :rid, runner1_name = :rnm WHERE id = :id")
                     ->execute(array(':rid' => $targetRunnerId, ':rnm' => $targetName, ':id' => (int)$reqSched['id']));
            } else {
                $conn->prepare("UPDATE tl_refreshment_schedule SET runner2_id = :rid, runner2_name = :rnm WHERE id = :id")
                     ->execute(array(':rid' => $targetRunnerId, ':rnm' => $targetName, ':id' => (int)$reqSched['id']));
            }

            // עדכון שורת המאשר -> מקבלת את המבקש
            if ($targetSlot === 1) {
                $conn->prepare("UPDATE tl_refreshment_schedule SET runner1_id = :rid, runner1_name = :rnm WHERE id = :id")
                     ->execute(array(':rid' => $reqRunnerId, ':rnm' => $reqName, ':id' => (int)$targetSched['id']));
            } else {
                $conn->prepare("UPDATE tl_refreshment_schedule SET runner2_id = :rid, runner2_name = :rnm WHERE id = :id")
                     ->execute(array(':rid' => $reqRunnerId, ':rnm' => $reqName, ':id' => (int)$targetSched['id']));
            }

            // סימון הבקשה כמאושרת וביטול בקשות מקבילות פתוחות על אותן משבצות
            $conn->prepare("UPDATE tl_refreshment_swaps SET status = 'approved', responded_at = NOW() WHERE id = :id")
                 ->execute(array(':id' => $swapId));

            $stCancelOthers = $conn->prepare("
                UPDATE tl_refreshment_swaps
                SET status = 'cancelled', responded_at = NOW()
                WHERE status = 'pending'
                  AND id <> :id
                  AND (
                      (requester_schedule_id = :rs1 AND requester_runner_id = :rr1) OR
                      (target_schedule_id = :rs2 AND target_runner_id = :rr2) OR
                      (requester_schedule_id = :ts1 AND requester_runner_id = :tr1) OR
                      (target_schedule_id = :ts2 AND target_runner_id = :tr2)
                  )
            ");
            $stCancelOthers->execute(array(
                ':id'  => $swapId,
                ':rs1' => (int)$reqSched['id'], ':rr1' => $reqRunnerId,
                ':rs2' => (int)$reqSched['id'], ':rr2' => $reqRunnerId,
                ':ts1' => (int)$targetSched['id'], ':tr1' => $targetRunnerId,
                ':ts2' => (int)$targetSched['id'], ':tr2' => $targetRunnerId
            ));

            $conn->commit();

            // שליחת מייל אישור חזרה ליוזם ההחלפה (צד א')
            if ($reqProfile && !empty($reqProfile['email'])) {
                $newDateForReq = formatIsoToHebSlash($targetSched['event_date']);
                $oldDateForReq = formatIsoToHebSlash($reqSched['event_date']);
                $p = '<p style="margin-top:0;">שלום <strong>' . htmlspecialchars($reqName, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
                   . '<p><strong>' . htmlspecialchars($targetName, ENT_QUOTES, 'UTF-8') . '</strong> אישר/ה את החלפת תורנות הכיבוד איתך, והלוח עודכן אוטומטית!</p>'
                   . '<ul style="background:#ecfdf5;padding:14px 28px;border-radius:12px;border:1px solid #6ee7b7;color:#065f46;">'
                   . '  <li><strong>תאריך הכיבוד החדש שלך:</strong> ' . $newDateForReq . '</li>'
                   . '  <li><strong>במקום התאריך הקודם:</strong> ' . $oldDateForReq . ' (עבר אל ' . htmlspecialchars($targetName, ENT_QUOTES, 'UTF-8') . ')</li>'
                   . '</ul>';
                sendRefreshmentHtmlMail(
                    $reqProfile['email'],
                    'רצי הבירה - החלפת תורנות הכיבוד אושרה! (' . $newDateForReq . ')',
                    'החלפת הכיבוד אושרה ועודכנה ✓',
                    $p,
                    'לצפייה בלוח הכיבוד המעודכן'
                );
            }

            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('decision' => 'approved')));
            exit;
        } catch (Exception $txErr) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $txErr;
        }
    }

    // 4. ביטול בקשת החלפה ממתינה על ידי היוזם עצמו (או אדמין)
    if ($action === 'cancel_swap') {
        $swapId = isset($_POST['swap_id']) ? (int)$_POST['swap_id'] : 0;
        if ($swapId <= 0) {
            throw new Exception('מזהה בקשה לא תקין');
        }
        $stSwap = $conn->prepare("SELECT * FROM tl_refreshment_swaps WHERE id = :id LIMIT 1");
        $stSwap->execute(array(':id' => $swapId));
        $swap = $stSwap->fetch(PDO::FETCH_ASSOC);
        if (!$swap || $swap['status'] !== 'pending') {
            throw new Exception('הבקשה כבר אינה ממתינה');
        }
        if ((int)$swap['requester_runner_id'] !== $loggedMemberId && !$isAdmin) {
            throw new Exception('אין הרשאה לבטל בקשה זו');
        }
        $conn->prepare("UPDATE tl_refreshment_swaps SET status = 'cancelled', responded_at = NOW() WHERE id = :id")
             ->execute(array(':id' => $swapId));

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('cancelled' => true)));
        exit;
    }

    if ($action === 'save') {
        requireRefreshmentAdmin($isAdmin);

        $rowId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $eventDate = isset($_POST['event_date']) ? trim($_POST['event_date']) : '';
        $runner1Id = isset($_POST['runner1_id']) ? (int)$_POST['runner1_id'] : 0;
        $runner2Id = isset($_POST['runner2_id']) ? (int)$_POST['runner2_id'] : 0;
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
            throw new Exception('יש לבחור תאריך תקין');
        }
        if ($runner1Id <= 0 || $runner2Id <= 0) {
            throw new Exception('יש לבחור 2 מביאי כיבוד מתוך הרשימה');
        }
        if ($runner1Id === $runner2Id) {
            throw new Exception('יש לבחור שני מתאמנים שונים לאותו תאריך');
        }

        $runner1Name = resolveRunnerNameById($conn, $runner1Id);
        $runner2Name = resolveRunnerNameById($conn, $runner2Id);

        if ($rowId > 0) {
            $stmt = $conn->prepare("
                UPDATE tl_refreshment_schedule
                SET event_date = :edate,
                    runner1_id = :r1id,
                    runner1_name = :r1name,
                    runner2_id = :r2id,
                    runner2_name = :r2name,
                    notes = :notes
                WHERE id = :id
            ");
            $stmt->execute(array(
                ':edate'  => $eventDate,
                ':r1id'   => $runner1Id,
                ':r1name' => $runner1Name,
                ':r2id'   => $runner2Id,
                ':r2name' => $runner2Name,
                ':notes'  => $notes,
                ':id'     => $rowId
            ));
        } else {
            $stmt = $conn->prepare("
                INSERT INTO tl_refreshment_schedule
                    (event_date, runner1_id, runner1_name, runner2_id, runner2_name, notes, created_by)
                VALUES
                    (:edate, :r1id, :r1name, :r2id, :r2name, :notes, :uid)
            ");
            $stmt->execute(array(
                ':edate'  => $eventDate,
                ':r1id'   => $runner1Id,
                ':r1name' => $runner1Name,
                ':r2id'   => $runner2Id,
                ':r2name' => $runner2Name,
                ':notes'  => $notes,
                ':uid'    => $loggedMemberId
            ));
        }

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
        exit;
    }

    if ($action === 'delete') {
        requireRefreshmentAdmin($isAdmin);
        $rowId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($rowId <= 0) {
            throw new Exception('מזהה שורה לא תקין');
        }
        $stmt = $conn->prepare("DELETE FROM tl_refreshment_schedule WHERE id = :id");
        $stmt->execute(array(':id' => $rowId));
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    // Default: load schedule + swaps + active runners list for admin form
    $showPast = (!empty($_GET['show_past']));
    $whereSql = $showPast ? "1=1" : "s.event_date >= :today";
    $orderSql = "s.event_date ASC, s.id ASC";

    $stmt = $conn->prepare("
        SELECT s.id,
               DATE_FORMAT(s.event_date, '%Y-%m-%d') AS event_date,
               s.runner1_id,
               COALESCE(NULLIF(r1.member_name, ''), s.runner1_name) AS runner1_name,
               s.runner2_id,
               COALESCE(NULLIF(r2.member_name, ''), s.runner2_name) AS runner2_name,
               COALESCE(s.notes, '') AS notes
        FROM tl_refreshment_schedule s
        LEFT JOIN tl_runners r1 ON r1.id = s.runner1_id
        LEFT JOIN tl_runners r2 ON r2.id = s.runner2_id
        WHERE $whereSql
        ORDER BY $orderSql
    ");
    $stmt->execute($showPast ? array() : array(':today' => $todayIso));

    $rowsOut = array();
    $roundNum = 1;
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $alertMonday = getAlertStartMondayIso($r['event_date']);
        $r1Id = (int)$r['runner1_id'];
        $r2Id = (int)$r['runner2_id'];
        $rowsOut[] = array(
            'id' => (int)$r['id'],
            'round_num' => $roundNum++,
            'event_date' => $r['event_date'],
            'days_until' => computeDaysUntilDate($r['event_date']),
            'alert_monday' => $alertMonday,
            'is_alert_window' => ($todayIso >= $alertMonday && $todayIso <= $r['event_date']),
            'is_mine' => ($loggedMemberId > 0 && ($loggedMemberId === $r1Id || $loggedMemberId === $r2Id)),
            'runner1_id' => $r1Id,
            'runner1_name' => (string)$r['runner1_name'],
            'runner2_id' => $r2Id,
            'runner2_name' => (string)$r['runner2_name'],
            'notes' => (string)$r['notes']
        );
    }

    // רשימת יעדים עתידיים אפשריים להחלפה (עבור כל מתאמן שיש לו תורנות עתידית)
    $swappableTargets = array();
    $stFuture = $conn->prepare("
        SELECT s.id AS schedule_id,
               DATE_FORMAT(s.event_date, '%Y-%m-%d') AS event_date,
               s.runner1_id,
               COALESCE(NULLIF(r1.member_name, ''), s.runner1_name) AS runner1_name,
               s.runner2_id,
               COALESCE(NULLIF(r2.member_name, ''), s.runner2_name) AS runner2_name
        FROM tl_refreshment_schedule s
        LEFT JOIN tl_runners r1 ON r1.id = s.runner1_id
        LEFT JOIN tl_runners r2 ON r2.id = s.runner2_id
        WHERE s.event_date >= :today
        ORDER BY s.event_date ASC, s.id ASC
    ");
    $stFuture->execute(array(':today' => $todayIso));
    while ($fr = $stFuture->fetch(PDO::FETCH_ASSOC)) {
        $sid = (int)$fr['schedule_id'];
        $r1Id = (int)$fr['runner1_id'];
        $r2Id = (int)$fr['runner2_id'];
        if ($r1Id === $loggedMemberId || $r2Id === $loggedMemberId) {
            continue;
        }
        if ($r1Id > 0 && $fr['runner1_name'] !== '') {
            $swappableTargets[] = array(
                'schedule_id' => $sid,
                'event_date' => $fr['event_date'],
                'runner_id' => $r1Id,
                'runner_name' => (string)$fr['runner1_name']
            );
        }
        if ($r2Id > 0 && $fr['runner2_name'] !== '') {
            $swappableTargets[] = array(
                'schedule_id' => $sid,
                'event_date' => $fr['event_date'],
                'runner_id' => $r2Id,
                'runner_name' => (string)$fr['runner2_name']
            );
        }
    }

    $swapsData = fetchPendingSwapsForMember($conn, $loggedMemberId, $todayIso);

    $runnersList = array();
    if ($isAdmin) {
        $runnersList = fetchActiveRunnersForRefreshments($conn);
    }

    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data' => array(
            'is_admin' => $isAdmin,
            'logged_member_id' => $loggedMemberId,
            'schedule' => $rowsOut,
            'swappable_targets' => $swappableTargets,
            'incoming_swaps' => $swapsData['incoming'],
            'outgoing_swaps' => $swapsData['outgoing'],
            'runners' => $runnersList
        )
    ));
} catch (Exception $e) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data' => null
    ));
}
