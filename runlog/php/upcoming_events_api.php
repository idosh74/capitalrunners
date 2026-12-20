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

function ensureClubEventsSchema($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_club_events (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        event_category VARCHAR(50) NOT NULL DEFAULT 'race',
        event_date DATE NOT NULL,
        event_time VARCHAR(20) NOT NULL DEFAULT '',
        location VARCHAR(255) NOT NULL DEFAULT '',
        details TEXT NULL,
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_club_ev_date (event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_club_events_page (
        id INT NOT NULL PRIMARY KEY,
        intro_title VARCHAR(255) NOT NULL DEFAULT 'אירועים, מרוצים ומפגשי מועדון',
        free_text TEXT NULL,
        show_auto_chart TINYINT(1) NOT NULL DEFAULT 1,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_club_custom_charts (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        chart_title VARCHAR(255) NOT NULL,
        chart_subtitle VARCHAR(255) NOT NULL DEFAULT '',
        chart_type VARCHAR(30) NOT NULL DEFAULT 'column',
        unit_label VARCHAR(60) NOT NULL DEFAULT '',
        data_json TEXT NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("INSERT IGNORE INTO tl_club_events_page (id, intro_title, free_text, show_auto_chart)
                 VALUES (1, 'לוח אירועים ומרוצים • רצי הבירה', '', 1)");
}

function requireClubAdmin($isAdmin) {
    if (!$isAdmin) {
        throw new Exception('פעולה זו מורשית למנהלי מערכת (Admin) בלבד.');
    }
}

function computeDaysUntilEvent($isoDate) {
    $todayTs = strtotime(date('Y-m-d') . ' 00:00:00');
    $evTs = strtotime($isoDate . ' 00:00:00');
    if ($evTs === false) return 9999;
    return (int)round(($evTs - $todayTs) / 86400);
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensureClubEventsSchema($conn);

    $action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'load';

    if ($action === 'save_page_content') {
        requireClubAdmin($isAdmin);
        $introTitle = isset($_POST['intro_title']) ? trim($_POST['intro_title']) : 'לוח אירועים ומרוצים • רצי הבירה';
        if ($introTitle === '') {
            $introTitle = 'לוח אירועים ומרוצים • רצי הבירה';
        }
        $freeText = isset($_POST['free_text']) ? trim($_POST['free_text']) : '';
        $showAuto = (!empty($_POST['show_auto_chart'])) ? 1 : 0;

        $stmt = $conn->prepare("
            INSERT INTO tl_club_events_page (id, intro_title, free_text, show_auto_chart)
            VALUES (1, :t, :ft, :sa)
            ON DUPLICATE KEY UPDATE
                intro_title = VALUES(intro_title),
                free_text = VALUES(free_text),
                show_auto_chart = VALUES(show_auto_chart)
        ");
        $stmt->execute(array(':t' => $introTitle, ':ft' => $freeText, ':sa' => $showAuto));

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
        exit;
    }

    if ($action === 'save_event') {
        requireClubAdmin($isAdmin);
        $eventId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $category = isset($_POST['event_category']) ? trim($_POST['event_category']) : 'race';
        $eventDate = isset($_POST['event_date']) ? trim($_POST['event_date']) : '';
        $eventTime = isset($_POST['event_time']) ? trim($_POST['event_time']) : '';
        $location = isset($_POST['location']) ? trim($_POST['location']) : '';
        $details = isset($_POST['details']) ? trim($_POST['details']) : '';

        if ($title === '') {
            throw new Exception('יש להזין את שם האירוע');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
            throw new Exception('יש לבחור תאריך תקין לאירוע');
        }
        if (!in_array($category, array('race', 'meetup', 'training', 'social'), true)) {
            $category = 'race';
        }

        if ($eventId > 0) {
            $stmt = $conn->prepare("
                UPDATE tl_club_events
                SET title = :title,
                    event_category = :cat,
                    event_date = :edate,
                    event_time = :etime,
                    location = :loc,
                    details = :det
                WHERE id = :id
            ");
            $stmt->execute(array(
                ':title' => $title,
                ':cat'   => $category,
                ':edate' => $eventDate,
                ':etime' => $eventTime,
                ':loc'   => $location,
                ':det'   => $details,
                ':id'    => $eventId
            ));
        } else {
            $stmt = $conn->prepare("
                INSERT INTO tl_club_events (title, event_category, event_date, event_time, location, details, created_by)
                VALUES (:title, :cat, :edate, :etime, :loc, :det, :uid)
            ");
            $stmt->execute(array(
                ':title' => $title,
                ':cat'   => $category,
                ':edate' => $eventDate,
                ':etime' => $eventTime,
                ':loc'   => $location,
                ':det'   => $details,
                ':uid'   => $loggedMemberId
            ));
        }

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
        exit;
    }

    if ($action === 'delete_event') {
        requireClubAdmin($isAdmin);
        $eventId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($eventId <= 0) {
            throw new Exception('מזהה אירוע לא תקין');
        }
        $stmt = $conn->prepare("DELETE FROM tl_club_events WHERE id = :id");
        $stmt->execute(array(':id' => $eventId));
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    if ($action === 'save_chart') {
        requireClubAdmin($isAdmin);
        $chartId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $chartTitle = isset($_POST['chart_title']) ? trim($_POST['chart_title']) : '';
        $chartSubtitle = isset($_POST['chart_subtitle']) ? trim($_POST['chart_subtitle']) : '';
        $chartType = isset($_POST['chart_type']) ? trim($_POST['chart_type']) : 'column';
        $unitLabel = isset($_POST['unit_label']) ? trim($_POST['unit_label']) : '';
        $rawPoints = isset($_POST['points_json']) ? $_POST['points_json'] : '[]';

        if ($chartTitle === '') {
            throw new Exception('יש להזין כותרת לגרף');
        }
        if (!in_array($chartType, array('column', 'bar', 'pie', 'line'), true)) {
            $chartType = 'column';
        }

        $decoded = json_decode($rawPoints, true);
        $cleanPoints = array();
        if (is_array($decoded)) {
            foreach ($decoded as $pt) {
                $lbl = isset($pt['label']) ? trim((string)$pt['label']) : '';
                $val = isset($pt['value']) ? (float)$pt['value'] : 0;
                if ($lbl !== '') {
                    $cleanPoints[] = array('label' => $lbl, 'value' => round($val, 2));
                }
            }
        }
        if (count($cleanPoints) < 1) {
            throw new Exception('יש להזין לפחות שורת נתונים אחת לגרף (תווית ומספר)');
        }

        $jsonPoints = json_encode($cleanPoints, JSON_UNESCAPED_UNICODE);

        if ($chartId > 0) {
            $stmt = $conn->prepare("
                UPDATE tl_club_custom_charts
                SET chart_title = :t, chart_subtitle = :st, chart_type = :ct, unit_label = :ul, data_json = :dj
                WHERE id = :id
            ");
            $stmt->execute(array(
                ':t' => $chartTitle, ':st' => $chartSubtitle, ':ct' => $chartType,
                ':ul' => $unitLabel, ':dj' => $jsonPoints, ':id' => $chartId
            ));
        } else {
            $stmt = $conn->prepare("
                INSERT INTO tl_club_custom_charts (chart_title, chart_subtitle, chart_type, unit_label, data_json)
                VALUES (:t, :st, :ct, :ul, :dj)
            ");
            $stmt->execute(array(
                ':t' => $chartTitle, ':st' => $chartSubtitle, ':ct' => $chartType,
                ':ul' => $unitLabel, ':dj' => $jsonPoints
            ));
        }

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)));
        exit;
    }

    if ($action === 'delete_chart') {
        requireClubAdmin($isAdmin);
        $chartId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($chartId <= 0) {
            throw new Exception('מזהה גרף לא תקין');
        }
        $stmt = $conn->prepare("DELETE FROM tl_club_custom_charts WHERE id = :id");
        $stmt->execute(array(':id' => $chartId));
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    // Default: load all page data
    $stmtPage = $conn->query("SELECT intro_title, COALESCE(free_text, '') AS free_text, show_auto_chart FROM tl_club_events_page WHERE id = 1 LIMIT 1");
    $pageRow = $stmtPage->fetch(PDO::FETCH_ASSOC);
    if (!$pageRow) {
        $pageRow = array('intro_title' => 'לוח אירועים ומרוצים • רצי הבירה', 'free_text' => '', 'show_auto_chart' => 1);
    }

    $includePast = (!empty($_GET['include_past']) && $isAdmin);
    $whereSql = $includePast ? "1=1" : "event_date >= CURDATE()";
    $stmtEvents = $conn->query("
        SELECT id, title, event_category, DATE_FORMAT(event_date, '%Y-%m-%d') AS event_date,
               COALESCE(event_time, '') AS event_time,
               COALESCE(location, '') AS location,
               COALESCE(details, '') AS details
        FROM tl_club_events
        WHERE $whereSql
        ORDER BY event_date ASC, event_time ASC, id ASC
    ");
    $eventsOut = array();
    while ($ev = $stmtEvents->fetch(PDO::FETCH_ASSOC)) {
        $ev['id'] = (int)$ev['id'];
        $ev['days_until'] = computeDaysUntilEvent($ev['event_date']);
        $eventsOut[] = $ev;
    }

    $stmtCharts = $conn->query("SELECT id, chart_title, chart_subtitle, chart_type, unit_label, data_json FROM tl_club_custom_charts ORDER BY id ASC");
    $chartsOut = array();
    while ($ch = $stmtCharts->fetch(PDO::FETCH_ASSOC)) {
        $pts = json_decode($ch['data_json'], true);
        $chartsOut[] = array(
            'id' => (int)$ch['id'],
            'chart_title' => $ch['chart_title'],
            'chart_subtitle' => $ch['chart_subtitle'],
            'chart_type' => $ch['chart_type'],
            'unit_label' => $ch['unit_label'],
            'points' => is_array($pts) ? $pts : array()
        );
    }

    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data' => array(
            'is_admin' => $isAdmin,
            'page' => array(
                'intro_title' => $pageRow['intro_title'],
                'free_text' => $pageRow['free_text'],
                'show_auto_chart' => ((int)$pageRow['show_auto_chart'] === 1)
            ),
            'events' => $eventsOut,
            'custom_charts' => $chartsOut
        )
    ));
} catch (Exception $e) {
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data' => null
    ));
}
