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
}

function normalizeHebNameForMatch($name) {
    $s = trim((string)$name);
    // הסרת גרשיים, מקפים ורווחים מיותרים והאחדת יו"דים/ו"וים כפולים לצורך השוואה גמישה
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

    // בדיקת וריאציות כתיב נפוצות (יי <-> י, וו <-> ו)
    $ collapsed = str_replace(array('ייי', 'יי', 'וו'), array('י', 'י', 'ו'), $norm);
    foreach ($runnersMapLoose as $candNorm => $rid) {
        $candCollapsed = str_replace(array('ייי', 'יי', 'וו'), array('י', 'י', 'ו'), $candNorm);
        if ($candCollapsed === $collapsed) {
            return (int)$rid;
        }
    }

    return 0;
}

/**
 * טעינה אוטומטית חד-פעמית של טבלת 22 הסבבים (05/10/2026 עד 01/03/2027)
 */
function seedInitialRefreshmentScheduleIfNeeded($conn, $forceReseed = false) {
    $flagKey = 'refreshments_seed_2026_10_to_2027_03_v1';

    if (!$forceReseed) {
        $stFlag = $conn->prepare("SELECT flag_val FROM tl_club_meta_flags WHERE flag_key = :k LIMIT 1");
        $stFlag->execute(array(':k' => $flagKey));
        if ($stFlag->fetch(PDO::FETCH_ASSOC)) {
            return;
        }
    }

    // שליפת כל הרצים הקיימים לצורך שיוך אוטומטי של runner_id לפי השם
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

    // 22 הסבבים מתוך הטבלה: תאריך, רץ/ה 1, רץ/ה 2, הערה/חג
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

    // מחיקת שורות "ניסוי" אם הוזנו קודם לבדיקה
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

/**
 * מחשב את תאריך יום שני של השבוע הקודם לתאריך הכיבוד:
 * השבוע בישראל מתחיל ביום ראשון -> מוצאים את יום ראשון של שבוע האירוע, ומחסירים 6 ימים ליום שני של השבוע הקודם.
 * עבור אימוני יום שני (כמו בטבלה זו), ההתראה נפתחת בדיוק ביום שני שבוע קודם (7 ימים לפני)!
 */
function getAlertStartMondayIso($eventDateIso) {
    $evTs = strtotime($eventDateIso . ' 12:00:00');
    if ($evTs === false) {
        return $eventDateIso;
    }
    $dow = (int)date('w', $evTs); // 0 = Sunday .. 6 = Saturday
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

function resolveRunnerNameById($conn, $runnerId, $fallbackName = '') {
    $runnerId = (int)$runnerId;
    if ($runnerId <= 0) {
        return trim((string)$fallbackName);
    }
    $stmt = $conn->prepare("SELECT member_name FROM tl_runners WHERE id = :id LIMIT 1");
    $stmt->execute(array(':id' => $runnerId));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? trim((string)$row['member_name']) : trim((string)$fallbackName);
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

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensureRefreshmentsSchema($conn);
    seedInitialRefreshmentScheduleIfNeeded($conn, false);

    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'load';

    if ($action === 'my_alerts') {
        $todayIso = date('Y-m-d');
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

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data' => array('alerts' => $alerts)
        ));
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

    // Default: load schedule + active runners list for admin form
    $showPast = (!empty($_GET['show_past']));
    $todayIso = date('Y-m-d');
    $whereSql = $showPast ? "1=1" : ("s.event_date >= '" . $todayIso . "'");
    $orderSql = "s.event_date ASC, s.id ASC";

    $stmt = $conn->query("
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
            'runner2_name' => (string)$rowRunner2 = $r['runner2_name'],
            'notes' => (string)$r['notes']
        );
    }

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
            'runners' => $runnersList
        )
    ));
} catch (Exception $e) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data' => null
    ));
}
