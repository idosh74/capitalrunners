<?php
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/ajax_page_init.php')) {
    require_once __DIR__ . '/ajax_page_init.php';
} elseif (file_exists(__DIR__ . '/html_page_init.php')) {
    require_once __DIR__ . '/html_page_init.php';
} else {
    require_once 'constants.php';
    require_once 'utils.php';
}

header('Content-Type: application/json; charset=utf-8');

function getFeedSocialRunnerId($conn) {
    global $memberAuthentication;
    if (isset($memberAuthentication) && is_object($memberAuthentication) && method_exists($memberAuthentication, 'getMemberId')) {
        $id = (int)$memberAuthentication->getMemberId();
        if ($id > 0) {
            return $id;
        }
    }
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id') as $k) {
        if (!empty($_SESSION[$k]) && (int)$_SESSION[$k] > 0) {
            return (int)$_SESSION[$k];
        }
    }
    return 0;
}

function ensureFeedSocialTables($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_feed_reactions (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        target_type VARCHAR(16) NOT NULL,
        target_id INT NOT NULL,
        event_id INT NOT NULL DEFAULT 0,
        runner_id INT NOT NULL,
        reaction_key VARCHAR(16) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_feed_react (target_type, target_id, runner_id, reaction_key),
        INDEX idx_fr_event (event_id),
        INDEX idx_fr_target (target_type, target_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_comment_parents (
        comment_id INT NOT NULL PRIMARY KEY,
        parent_comment_id INT NOT NULL,
        event_id INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_cp_event (event_id),
        INDEX idx_cp_parent (parent_comment_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function buildReactionSummaryForTargets($conn, $targetType, $targetIds, $loggedRunnerId) {
    $result = array();
    if (empty($targetIds)) {
        return $result;
    }
    $cleanIds = array();
    foreach ($targetIds as $tid) {
        $iv = (int)$tid;
        if ($iv > 0) {
            $cleanIds[$iv] = $iv;
        }
    }
    if (empty($cleanIds)) {
        return $result;
    }

    $inList = implode(',', $cleanIds);
    $sql = "
        SELECT fr.target_id, fr.runner_id, fr.reaction_key, r.member_name
        FROM tl_feed_reactions fr
        LEFT JOIN tl_runners r ON r.id = fr.runner_id
        WHERE fr.target_type = :tt AND fr.target_id IN ($inList)
        ORDER BY fr.id ASC
    ";
    $st = $conn->prepare($sql);
    $st->execute(array(':tt' => $targetType));

    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $tid = (int)$row['target_id'];
        $rKey = (string)$row['reaction_key'];
        $rUid = (int)$row['runner_id'];
        $rName = !empty($row['member_name']) ? (string)$row['member_name'] : ('רץ #' . $rUid);

        if (!isset($result[$tid])) {
            $result[$tid] = array();
        }
        if (!isset($result[$tid][$rKey])) {
            $result[$tid][$rKey] = array(
                'count' => 0,
                'mine'  => false,
                'names' => array()
            );
        }
        $result[$tid][$rKey]['count']++;
        if ($rUid === (int)$loggedRunnerId) {
            $result[$tid][$rKey]['mine'] = true;
        }
        $result[$tid][$rKey]['names'][] = $rName;
    }

    return $result;
}

try {
    if (file_exists(__DIR__ . '/db_secure_connect.php')) {
        require_once __DIR__ . '/db_secure_connect.php';
    }
    if (function_exists('rlGetPdoConnection')) {
        $conn = rlGetPdoConnection();
    } elseif (function_exists('getConnection')) {
        $conn = getConnection();
    } else {
        throw new Exception('חיבור למסד הנתונים אינו זמין.');
    }
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    ensureFeedSocialTables($conn);

    $loggedRunnerId = getFeedSocialRunnerId($conn);
    if ($loggedRunnerId <= 0) {
        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => 'יש להתחבר למערכת'),
            'data'   => null
        ));
        exit;
    }

    $action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : '';
    $allowedReactions = array('fire', 'strong', 'clap', 'crown', 'heart', 'rocket', 'trophy', 'medal', 'runner', 'bolt', 'party', 'laugh', 'pray', 'salute');

    // 1. שליפה מרוכזת של ריאקשנים ושרשורי תגובות לרשימת אימונים בפיד
    if ($action === 'load_batch') {
        $rawEvents = isset($_REQUEST['event_ids']) ? (string)$_REQUEST['event_ids'] : '';
        $rawComments = isset($_REQUEST['comment_ids']) ? (string)$_REQUEST['comment_ids'] : '';

        $eventIds = array();
        foreach (explode(',', $rawEvents) as $p) {
            $iv = (int)trim($p);
            if ($iv > 0) $eventIds[$iv] = $iv;
        }

        $commentIds = array();
        foreach (explode(',', $rawComments) as $p) {
            $iv = (int)trim($p);
            if ($iv > 0) $commentIds[$iv] = $iv;
        }

        // גם נשלוף מיפוי תגובות מקוננות לפי event_ids וגם לפי comment_ids
        $parentMap = array();
        $whereParts = array();
        if (!empty($eventIds)) {
            $whereParts[] = 'event_id IN (' . implode(',', $eventIds) . ')';
        }
        if (!empty($commentIds)) {
            $whereParts[] = 'comment_id IN (' . implode(',', $commentIds) . ')';
        }
        if (!empty($whereParts)) {
            $sqlParents = 'SELECT comment_id, parent_comment_id FROM tl_comment_parents WHERE ' . implode(' OR ', $whereParts);
            $stP = $conn->query($sqlParents);
            while ($pRow = $stP->fetch(PDO::FETCH_ASSOC)) {
                $cid = (int)$pRow['comment_id'];
                $pid = (int)$pRow['parent_comment_id'];
                if ($cid > 0 && $pid > 0 && $cid !== $pid) {
                    $parentMap[$cid] = $pid;
                    $commentIds[$cid] = $cid;
                    $commentIds[$pid] = $pid;
                }
            }
        }

        // שליפת ריאקשנים של תגובות השייכות לאירועים אלו גם אם טרם נשלחו ב-comment_ids
        if (!empty($eventIds)) {
            $evIn = implode(',', $eventIds);
            $stC = $conn->query("SELECT DISTINCT target_id FROM tl_feed_reactions WHERE target_type = 'comment' AND event_id IN ($evIn)");
            while ($cRow = $stC->fetch(PDO::FETCH_ASSOC)) {
                $tcid = (int)$cRow['target_id'];
                if ($tcid > 0) $commentIds[$tcid] = $tcid;
            }
        }

        $eventReactions = buildReactionSummaryForTargets($conn, 'event', $eventIds, $loggedRunnerId);
        $commentReactions = buildReactionSummaryForTargets($conn, 'comment', $commentIds, $loggedRunnerId);

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'event_reactions'   => $eventReactions,
                'comment_reactions' => $commentReactions,
                'comment_parents'   => $parentMap
            )
        ));
        exit;
    }

    // 2. לחיצה (הוספה / הסרה) של ריאקשן על אימון או על תגובה
    if ($action === 'toggle_reaction') {
        $targetType = isset($_POST['target_type']) ? trim((string)$_POST['target_type']) : '';
        $targetId = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
        $eventId = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
        $reactionKey = isset($_POST['reaction_key']) ? trim((string)$_POST['reaction_key']) : '';

        if (!in_array($targetType, array('event', 'comment'), true) || $targetId <= 0 || !in_array($reactionKey, $allowedReactions, true)) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'פרמטרים לא תקינים לריאקשן'),
                'data'   => null
            ));
            exit;
        }
        if ($targetType === 'event' && $eventId <= 0) {
            $eventId = $targetId;
        }

        $stChk = $conn->prepare("
            SELECT id FROM tl_feed_reactions
            WHERE target_type = :tt AND target_id = :tid AND runner_id = :rid AND reaction_key = :rk
            LIMIT 1
        ");
        $stChk->execute(array(
            ':tt'  => $targetType,
            ':tid' => $targetId,
            ':rid' => $loggedRunnerId,
            ':rk'  => $reactionKey
        ));
        $existing = $stChk->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $stDel = $conn->prepare("DELETE FROM tl_feed_reactions WHERE id = :id");
            $stDel->execute(array(':id' => (int)$existing['id']));
            $toggledOn = false;
        } else {
            $stIns = $conn->prepare("
                INSERT IGNORE INTO tl_feed_reactions (target_type, target_id, event_id, runner_id, reaction_key)
                VALUES (:tt, :tid, :eid, :rid, :rk)
            ");
            $stIns->execute(array(
                ':tt'  => $targetType,
                ':tid' => $targetId,
                ':eid' => $eventId,
                ':rid' => $loggedRunnerId,
                ':rk'  => $reactionKey
            ));
            $toggledOn = true;
        }

        $updatedSummaryMap = buildReactionSummaryForTargets($conn, $targetType, array($targetId), $loggedRunnerId);
        $targetSummary = isset($updatedSummaryMap[$targetId]) ? $updatedSummaryMap[$targetId] : new stdClass();

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'target_type' => $targetType,
                'target_id'   => $targetId,
                'toggled_on'  => $toggledOn,
                'reactions'   => $targetSummary
            )
        ));
        exit;
    }

    // 3. קישור תגובה חדשה לתגובת-אב ליצירת שרשור
    if ($action === 'link_reply') {
        $commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
        $parentCommentId = isset($_POST['parent_comment_id']) ? (int)$_POST['parent_comment_id'] : 0;
        $eventId = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;

        if ($commentId <= 0 || $parentCommentId <= 0 || $eventId <= 0 || $commentId === $parentCommentId) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'מזהי תגובה לא תקינים'),
                'data'   => null
            ));
            exit;
        }

        // חסימת IDOR: וידוא שהתגובה החדשה אכן שייכת למשתמש המחובר ולאותו אימון כמו תגובת-האב
        $isAdminUser = (isset($memberAuthentication) && is_object($memberAuthentication) && method_exists($memberAuthentication, 'isAdmin') && (int)$memberAuthentication->isAdmin() === 1);
        foreach (array('tl_comments', 'tl_event_comments') as $cTbl) {
            try {
                $stTbl = $conn->query("SHOW TABLES LIKE " . $conn->quote($cTbl));
                if (!$stTbl || $stTbl->fetchColumn() === false) continue;

                $colsMap = array();
                $stCols = $conn->query("SHOW COLUMNS FROM `$cTbl`");
                while ($stCols && ($cRow = $stCols->fetch(PDO::FETCH_ASSOC))) {
                    $colsMap[$cRow['Field']] = true;
                }
                $idCol = isset($colsMap['id']) ? 'id' : (isset($colsMap['comment_id']) ? 'comment_id' : '');
                $evCol = isset($colsMap['event_id']) ? 'event_id' : '';
                $auCol = '';
                foreach (array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id') as $cand) {
                    if (isset($colsMap[$cand])) { $auCol = $cand; break; }
                }
                if ($idCol !== '' && $evCol !== '' && $auCol !== '') {
                    $stVerify = $conn->prepare("SELECT `$idCol` AS cid, `$evCol` AS eid, `$auCol` AS aid FROM `$cTbl` WHERE `$idCol` IN (:c1, :c2)");
                    $stVerify->execute(array(':c1' => $commentId, ':c2' => $parentCommentId));
                    $foundChild = null;
                    $foundParent = null;
                    while ($vr = $stVerify->fetch(PDO::FETCH_ASSOC)) {
                        if ((int)$vr['cid'] === $commentId) $foundChild = $vr;
                        if ((int)$vr['cid'] === $parentCommentId) $foundParent = $vr;
                    }
                    if (!$foundChild || !$foundParent || (int)$foundChild['eid'] !== $eventId || (int)$foundParent['eid'] !== $eventId) {
                        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'התגובות אינן תואמות לאימון.'), 'data' => null));
                        exit;
                    }
                    if (!$isAdminUser && (int)$foundChild['aid'] !== $loggedRunnerId) {
                        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'אין הרשאה לקשר תגובה של משתמש אחר.'), 'data' => null));
                        exit;
                    }
                }
                break;
            } catch (Exception $ignore) {}
        }

        $stLink = $conn->prepare("
            INSERT INTO tl_comment_parents (comment_id, parent_comment_id, event_id)
            VALUES (:cid, :pid, :eid)
            ON DUPLICATE KEY UPDATE parent_comment_id = VALUES(parent_comment_id), event_id = VALUES(event_id)
        ");
        $stLink->execute(array(
            ':cid' => $commentId,
            ':pid' => $parentCommentId,
            ':eid' => $eventId
        ));

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'comment_id'        => $commentId,
                'parent_comment_id' => $parentCommentId,
                'event_id'          => $eventId
            )
        ));
        exit;
    }

    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => 'פעולה לא מוכרת'),
        'data'   => null
    ));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => $e->getMessage()),
        'data'   => null
    ));
}
