<?php
require_once 'ajax_page_init.php';
require_once 'garmin_config.php';

header('Content-Type: application/json; charset=utf-8');

$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isAdmin = ($memberAuthentication->isAdmin() == 1);

if ($loggedRunnerId <= 0) {
    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'לא מחובר'), 'data' => null));
    exit;
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    ensureGarminTables($conn);

    $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : 'list_pending';

    if ($action === 'list_pending') {
        // שלוף אימונים ממתינים של הרץ המחובר + סטטוס החיבור שלו לגרמין
        $stmtConn = $conn->prepare("SELECT garmin_user_id, default_shoe_id, is_active, connected_at FROM tl_garmin_connections WHERE runner_id = :rid LIMIT 1");
        $stmtConn->execute(array(':rid' => $loggedRunnerId));
        $gConn = $stmtConn->fetch(PDO::FETCH_ASSOC);

        $defaultShoeId = ($gConn && (int)$gConn['default_shoe_id'] > 0) ? (int)$gConn['default_shoe_id'] : 0;
        if ($defaultShoeId === 0) {
            try {
                $stmtShoe = $conn->prepare("SELECT id FROM tl_shoes WHERE runner_id = :rid AND active = 1 ORDER BY id DESC LIMIT 1");
                $stmtShoe->execute(array(':rid' => $loggedRunnerId));
                $sRow = $stmtShoe->fetch(PDO::FETCH_ASSOC);
                if ($sRow) $defaultShoeId = (int)$sRow['id'];
            } catch (Exception $ignore) {}
        }

        $stmt = $conn->prepare("
            SELECT id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
                   start_time_local, DATE(start_time_local) AS run_day,
                   ROUND(distance_km, 1) AS distance_km, duration_sec, avg_hr, max_hr, elevation_m, COALESCE(laps_summary, '') AS laps_summary
            FROM tl_garmin_pending_workouts
            WHERE runner_id = :rid AND status = 'pending'
            ORDER BY start_time_local DESC, id DESC
            LIMIT 10
        ");
        $stmt->execute(array(':rid' => $loggedRunnerId));
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''), // STATUS_OK = 1 in constants.js
            'data' => array(
                'is_connected' => ($gConn && (int)$gConn['is_active'] === 1),
                'garmin_user_id' => $gConn ? $gConn['garmin_user_id'] : '',
                'api_configured' => (GARMIN_CLIENT_ID !== ''),
                'is_admin' => $isAdmin,
                'default_shoe_id' => $defaultShoeId,
                'pending' => $items
            )
        ));
    } elseif ($action === 'mark_approved') {
        $pendingId = isset($_POST['pending_id']) ? (int)$_POST['pending_id'] : 0;
        $stmt = $conn->prepare("UPDATE tl_garmin_pending_workouts SET status = 'approved' WHERE id = :id AND runner_id = :rid");
        $stmt->execute(array(':id' => $pendingId, ':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'dismiss') {
        $pendingId = isset($_POST['pending_id']) ? (int)$_POST['pending_id'] : 0;
        $stmt = $conn->prepare("UPDATE tl_garmin_pending_workouts SET status = 'dismissed' WHERE id = :id AND runner_id = :rid");
        $stmt->execute(array(':id' => $pendingId, ':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

    } elseif ($action === 'disconnect') {
        $stmt = $conn->prepare("UPDATE tl_garmin_connections SET is_active = 0, access_token = NULL, refresh_token = NULL WHERE runner_id = :rid");
        $stmt->execute(array(':rid' => $loggedRunnerId));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('ok' => true)));

        } elseif ($action === 'start_oauth') {
        if (GARMIN_CLIENT_ID === '') {
            throw new Exception('מפתחות Garmin API טרם הוגדרו ב-garmin_config.php');
        }

        // ניקוי טוקני אימות ישנים בני יותר משעה
        $conn->exec("DELETE FROM tl_garmin_oauth_states WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");

        $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = bin2hex(random_bytes(16));

        $stmtState = $conn->prepare("
            INSERT INTO tl_garmin_oauth_states (state_token, runner_id, code_verifier, created_at)
            VALUES (:st, :rid, :cv, NOW())
        ");
        $stmtState->execute(array(
            ':st'  => $state,
            ':rid' => $loggedRunnerId,
            ':cv'  => $verifier
        ));

        $authUrl = GARMIN_AUTH_URL . '?' . http_build_query(array(
            'client_id'             => GARMIN_CLIENT_ID,
            'response_type'         => 'code',
            'state'                 => $state,
            'redirect_uri'          => GARMIN_REDIRECT_URI,
            'code_challenge'        => $challenge,
            'code_challenge_method' => 'S256'
        ));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('auth_url' => $authUrl)));
    } elseif ($action === 'simulate_workout') {
        // סימולציה לבדיקת הבועה הסגולה וחלון האישור עוד לפני הגעת המפתחות מגרמין
        $fakeActId = 'sim_' . time();
        $nowLocal = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("
            INSERT INTO tl_garmin_pending_workouts
                (runner_id, garmin_activity_id, activity_type, suggested_run_type_id, activity_name,
                 start_time_local, distance_km, duration_sec, avg_hr, max_hr, elevation_m, laps_summary, status)
            VALUES
                (:rid, :aid, 'RUNNING', 1, 'ריצת בוקר - גבעת רם', :stime, 16.2, 4450, 152, 171, 185, '', 'pending')
        ");
        $stmt->execute(array(':rid' => $loggedRunnerId, ':aid' => $fakeActId, ':stime' => $nowLocal));
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('simulated' => true)));
    }

    $conn = null;
} catch (Exception $e) {
    echo json_encode(array('status' => array('ecode' => 0, 'emessage' => $e->getMessage()), 'data' => null));
}
