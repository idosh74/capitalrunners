<?php
/**
 * API לניהול התרעות תגובות לאימונים, בחירת פלטפורמה (ראש העמוד / Push לנייד) והשתקה קצובה
 * ברירת מחדל "מצב 0" (כבוי עד שהמשתמש בוחר להדליק)
 * נתיב בשרת: public_html/runlog/php/notifications_api.php
 */
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/ajax_page_init.php')) {
    require_once __DIR__ . '/ajax_page_init.php';
} elseif (file_exists(__DIR__ . '/html_page_init.php')) {
    require_once __DIR__ . '/html_page_init.php';
}
require_once __DIR__ . '/notifications_common.php';

header('Content-Type: application/json; charset=utf-8');

function rlNotifJson($ecode, $emessage, $data = array()) {
    echo json_encode(array(
        'status' => array('ecode' => (int)$ecode, 'emessage' => (string)$emessage),
        'data'   => $data
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $conn = rlNotifGetConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    rlNotifEnsureTables($conn);

    $action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'poll';

    // נקודת קצה מיוחדת ל-Service Worker ברקע (יכולה לזהות מתאמן גם לפי endpoint אם אין Cookie ברקע)
    if ($action === 'latest_push_payload') {
        $runnerId = rlNotifGetLoggedRunnerId();
        if ($runnerId <= 0 && !empty($_REQUEST['endpoint'])) {
            $epHash = hash('sha256', trim((string)$_REQUEST['endpoint']));
            $stEp = $conn->prepare("SELECT runner_id FROM tl_push_subscriptions WHERE endpoint_hash = :eh ORDER BY id DESC LIMIT 1");
            $stEp->execute(array(':eh' => $epHash));
            $runnerId = (int)$stEp->fetchColumn();
        }
        if ($runnerId <= 0) {
            rlNotifJson(0, 'לא זוהה מנוי.');
        }
        $st = $conn->prepare("
            SELECT commenter_name, is_coach_comment, event_id, comment_id,
                   DATE_FORMAT(workout_date, '%Y-%m-%d') AS workout_date,
                   workout_label, comment_preview
            FROM tl_comment_notifications
            WHERE recipient_runner_id = :rid
            ORDER BY id DESC LIMIT 1
        ");
        $st->execute(array(':rid' => $runnerId));
        $rw = $st->fetch(PDO::FETCH_ASSOC);
        $latest = null;
        if ($rw) {
            $cn = rlNotifDecode4Byte($rw['commenter_name']);
            $wl = rlNotifDecode4Byte($rw['workout_label']);
            $cp = rlNotifDecode4Byte($rw['comment_preview']);
            $wDate = $rw['workout_date'] ?: date('Y-m-d');
            $latest = array(
                'title' => (((int)$rw['is_coach_comment'] === 1) ? '📋 תגובת מאמן מ-' : '💬 תגובה חדשה מ-') . $cn,
                'body'  => 'על ' . $wl . ': "' . $cp . '"',
                'url'   => rlNotifBuildTargetUrl($wDate, (int)$rw['event_id']),
                'tag'   => 'cpr-cmt-' . (int)$rw['comment_id']
            );
        }
        rlNotifJson(1, '', array('latest' => $latest));
    }

    $runnerId = rlNotifGetLoggedRunnerId();
    if ($runnerId <= 0) {
        http_response_code(403);
        rlNotifJson(0, 'יש להתחבר למערכת.');
    }

    // 1. שליפת מצב ההתרעות והעדפות המשתמש
    if ($action === 'poll') {
        $prefs = rlNotifGetOrCreatePrefs($conn, $runnerId);
        if ($prefs['master_enabled'] === 1 && ($prefs['in_app_enabled'] === 1 || $prefs['push_enabled'] === 1)) {
            rlNotifSyncFromCommentsTable($conn, $runnerId, 0, false);
        }
        $vapid = rlNotifGetVapidKeys($conn);

        $stSubs = $conn->prepare("SELECT COUNT(*) FROM tl_push_subscriptions WHERE runner_id = :rid");
        $stSubs->execute(array(':rid' => $runnerId));
        $subsCount = (int)$stSubs->fetchColumn();

        $unreadCount = 0;
        $items = array();

        if ($prefs['master_enabled'] === 1) {
            $stCnt = $conn->prepare("SELECT COUNT(*) FROM tl_comment_notifications WHERE recipient_runner_id = :rid AND is_read = 0");
            $stCnt->execute(array(':rid' => $runnerId));
            $unreadCount = (int)$stCnt->fetchColumn();

            $stList = $conn->prepare("
                SELECT id, commenter_name, is_coach_comment, event_id, comment_id,
                       DATE_FORMAT(workout_date, '%Y-%m-%d') AS workout_date,
                       workout_label, comment_preview, is_read, banner_dismissed,
                       DATE_FORMAT(created_at, '%d/%m %H:%i') AS created_short
                FROM tl_comment_notifications
                WHERE recipient_runner_id = :rid
                ORDER BY id DESC
                LIMIT 20
            ");
            $stList->execute(array(':rid' => $runnerId));
            while ($r = $stList->fetch(PDO::FETCH_ASSOC)) {
                $wDate = $r['workout_date'] ?: date('Y-m-d');
                $items[] = array(
                    'id'               => (int)$r['id'],
                    'commenter_name'   => rlNotifDecode4Byte($r['commenter_name']),
                    'is_coach_comment' => ((int)$r['is_coach_comment'] === 1),
                    'event_id'         => (int)$r['event_id'],
                    'comment_id'       => (int)$r['comment_id'],
                    'workout_date'     => $wDate,
                    'workout_label'    => rlNotifDecode4Byte($r['workout_label']),
                    'comment_preview'  => rlNotifDecode4Byte($r['comment_preview']),
                    'is_read'          => ((int)$r['is_read'] === 1),
                    'banner_dismissed' => ((int)$r['banner_dismissed'] === 1),
                    'created_short'    => $r['created_short'],
                    'url'              => rlNotifBuildTargetUrl($wDate, (int)$r['event_id']),
                    'calendar_url'     => 'runlog.php?notifDate=' . rawurlencode($wDate) . '&notifEvent=' . (int)$r['event_id']
                );
            }
        }

        rlNotifJson(1, '', array(
            'unread_count'     => $unreadCount,
            'push_subs_count'  => $subsCount,
            'vapid_public_key' => $vapid['public_key'],
            'prefs'            => $prefs,
            'notifications'    => $items
        ));
    }

    // 2. סימון כנקרא / סגירת באנר בראש העמוד
    if ($action === 'mark_read') {
        if (!empty($_POST['all'])) {
            $conn->prepare("UPDATE tl_comment_notifications SET is_read = 1, banner_dismissed = 1 WHERE recipient_runner_id = :rid")
                 ->execute(array(':rid' => $runnerId));
        } elseif (!empty($_POST['dismiss_banner_only']) && !empty($_POST['notification_id'])) {
            $conn->prepare("UPDATE tl_comment_notifications SET banner_dismissed = 1 WHERE id = :id AND recipient_runner_id = :rid")
                 ->execute(array(':id' => (int)$_POST['notification_id'], ':rid' => $runnerId));
        } elseif (!empty($_POST['notification_id'])) {
            $conn->prepare("UPDATE tl_comment_notifications SET is_read = 1, banner_dismissed = 1 WHERE id = :id AND recipient_runner_id = :rid")
                 ->execute(array(':id' => (int)$_POST['notification_id'], ':rid' => $runnerId));
        }
        rlNotifJson(1, '');
    }

    // 3. שמירת העדפות פלטפורמה והפעלה/כיבוי ("מצב 0" -> הדלקה יוזמת ע"י המשתמש)
    if ($action === 'save_prefs') {
        $oldPrefs = rlNotifGetOrCreatePrefs($conn, $runnerId);
        $master = isset($_POST['master_enabled']) ? ((int)$_POST['master_enabled'] ? 1 : 0) : 0;
        $inApp  = isset($_POST['in_app_enabled']) ? ((int)$_POST['in_app_enabled'] ? 1 : 0) : 0;
        $push   = isset($_POST['push_enabled'])   ? ((int)$_POST['push_enabled'] ? 1 : 0)   : 0;

        // אם שתי הפלטפורמות כבויות — גם המתג הראשי חוזר למצב "0"
        if ($inApp === 0 && $push === 0) {
            $master = 0;
        }

        // אם המשתמש מדליק עכשיו את ההתרעות ממצב כבוי ("0" -> "1"), נעדכן את קו הבסיס לרגע ההדלקה כדי שיקבל התרעות רק מתגובות חדשות מכאן והלאה!
        if ((int)$oldPrefs['master_enabled'] === 0 && $master === 1) {
            $freshBase = rlNotifGetCurrentMaxCommentId($conn);
            $conn->prepare("
                UPDATE tl_runner_notification_prefs
                SET master_enabled = :m, in_app_enabled = :ia, push_enabled = :p,
                    baseline_comment_id = GREATEST(baseline_comment_id, :fb),
                    muted_until = NULL
                WHERE runner_id = :rid
            ")->execute(array(':m' => $master, ':ia' => $inApp, ':p' => $push, ':fb' => $freshBase, ':rid' => $runnerId));
        } else {
            $conn->prepare("
                UPDATE tl_runner_notification_prefs
                SET master_enabled = :m, in_app_enabled = :ia, push_enabled = :p
                WHERE runner_id = :rid
            ")->execute(array(':m' => $master, ':ia' => $inApp, ':p' => $push, ':rid' => $runnerId));
        }

        rlNotifJson(1, '', array('prefs' => rlNotifGetOrCreatePrefs($conn, $runnerId)));
    }

    // 4. השתקה לפרק זמן קצוב (שעה / שבוע / חודש / ביטול השתקה)
    if ($action === 'set_mute') {
        rlNotifGetOrCreatePrefs($conn, $runnerId);
        $dur = isset($_POST['duration']) ? trim((string)$_POST['duration']) : 'off';
        $untilDt = null;
        if ($dur === '1h') {
            $untilDt = date('Y-m-d H:i:s', time() + 3600);
        } elseif ($dur === '1w') {
            $untilDt = date('Y-m-d H:i:s', time() + 7 * 86400);
        } elseif ($dur === '1m') {
            $untilDt = date('Y-m-d H:i:s', time() + 30 * 86400);
        }

        $conn->prepare("UPDATE tl_runner_notification_prefs SET muted_until = :mu WHERE runner_id = :rid")
             ->execute(array(':mu' => $untilDt, ':rid' => $runnerId));

        rlNotifJson(1, '', array('prefs' => rlNotifGetOrCreatePrefs($conn, $runnerId)));
    }

    // 5. רישום מכשיר ל-Web Push (מדליק אוטומטית את ערוץ ה-Push למשתמש שבחר בכך)
    if ($action === 'save_push_sub') {
        $oldPrefs = rlNotifGetOrCreatePrefs($conn, $runnerId);
        $rawSub = isset($_POST['subscription']) ? trim((string)$_POST['subscription']) : '';
        $sub = @json_decode($rawSub, true);
        if (!is_array($sub) || empty($sub['endpoint'])) {
            rlNotifJson(0, 'נתוני רישום Push חסרים.');
        }
        $ep     = trim((string)$sub['endpoint']);
        $epHash = hash('sha256', $ep);
        $p256dh = isset($sub['keys']['p256dh']) ? trim((string)$sub['keys']['p256dh']) : '';
        $authK  = isset($sub['keys']['auth'])   ? trim((string)$sub['keys']['auth'])   : '';
        $token  = bin2hex(function_exists('random_bytes') ? random_bytes(24) : openssl_random_pseudo_bytes(24));
        $ua     = isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 250, 'UTF-8') : '';

        $conn->prepare("
            INSERT INTO tl_push_subscriptions
                (runner_id, endpoint_hash, endpoint, p256dh, auth_key, sub_token, user_agent, created_at, updated_at)
            VALUES
                (:rid, :eh, :ep, :pk, :ak, :tk, :ua, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                endpoint = VALUES(endpoint), p256dh = VALUES(p256dh), auth_key = VALUES(auth_key),
                user_agent = VALUES(user_agent), updated_at = NOW()
        ")->execute(array(
            ':rid' => $runnerId, ':eh' => $epHash, ':ep' => $ep,
            ':pk' => $p256dh, ':ak' => $authK, ':tk' => $token, ':ua' => $ua
        ));

        if ((int)$oldPrefs['master_enabled'] === 0) {
            $freshBase = rlNotifGetCurrentMaxCommentId($conn);
            $conn->prepare("
                UPDATE tl_runner_notification_prefs
                SET master_enabled = 1, push_enabled = 1,
                    baseline_comment_id = GREATEST(baseline_comment_id, :fb),
                    muted_until = NULL
                WHERE runner_id = :rid
            ")->execute(array(':fb' => $freshBase, ':rid' => $runnerId));
        } else {
            $conn->prepare("UPDATE tl_runner_notification_prefs SET master_enabled = 1, push_enabled = 1 WHERE runner_id = :rid")
                 ->execute(array(':rid' => $runnerId));
        }

        rlNotifJson(1, '', array('prefs' => rlNotifGetOrCreatePrefs($conn, $runnerId)));
    }

    // 6. הסרת מכשיר מ-Web Push
    if ($action === 'remove_push_sub') {
        $ep = isset($_POST['endpoint']) ? trim((string)$_POST['endpoint']) : '';
        if ($ep !== '') {
            $conn->prepare("DELETE FROM tl_push_subscriptions WHERE runner_id = :rid AND endpoint_hash = :eh")
                 ->execute(array(':rid' => $runnerId, ':eh' => hash('sha256', $ep)));
        } else {
            $conn->prepare("DELETE FROM tl_push_subscriptions WHERE runner_id = :rid")
                 ->execute(array(':rid' => $runnerId));
        }
        rlNotifJson(1, '');
    }

    // 7. שליחת התרעת Push לבדיקה מיידית במכשיר
    if ($action === 'send_test') {
        $sent = rlNotifDispatchPushToRunner($conn, $runnerId, array(
            'title' => '🔔 בדיקת התרעה • רצי הבירה',
            'body'  => 'מעולה! התרעות Push על תגובות לאימונים פועלות במכשיר שלך.',
            'url'   => 'feed.php',
            'tag'   => 'cpr-test-' . time()
        ), true);
        rlNotifJson(1, '', array('push_sent_devices' => $sent));
    }

    rlNotifJson(0, 'פעולה לא מוכרת.');
} catch (Exception $e) {
    http_response_code(500);
    rlNotifJson(0, $e->getMessage());
}
