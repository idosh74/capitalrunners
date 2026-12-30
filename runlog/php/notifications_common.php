<?php
/**
 * מערכת התראות תגובות לאימונים — ברירת מחדל "מצב 0" (Opt-In מלא: כבוי עד שהמשתמש בוחר להדליק)
 * תומך בבאנר/פעמון בראש העמוד + Web Push לנייד ולמחשב + כיבוי והשתקה קצובה (שעה / שבוע / חודש)
 * נתיב בשרת: public_html/runlog/php/notifications_common.php
 */
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

function rlNotifGetConnection() {
    if (file_exists(__DIR__ . '/db_secure_connect.php')) {
        require_once __DIR__ . '/db_secure_connect.php';
    }
    if (function_exists('rlGetPdoConnection')) {
        return rlGetPdoConnection();
    }
    if (function_exists('getConnection')) {
        return getConnection();
    }
    if (file_exists(__DIR__ . '/utils.php')) {
        require_once __DIR__ . '/utils.php';
        if (function_exists('getConnection')) {
            return getConnection();
        }
    }
    throw new Exception('חיבור למסד הנתונים אינו זמין.');
}

function rlNotifGetLoggedRunnerId() {
    global $memberAuthentication;
    $runnerId = 0;
    if (isset($memberAuthentication) && is_object($memberAuthentication) && method_exists($memberAuthentication, 'getMemberId')) {
        $runnerId = (int)$memberAuthentication->getMemberId();
    }
    if ($runnerId <= 0) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id') as $k) {
            if (!empty($_SESSION[$k]) && (int)$_SESSION[$k] > 0) {
                $runnerId = (int)$_SESSION[$k];
                break;
            }
        }
    }
    return $runnerId;
}

function rlNotifIsAdmin($conn, $runnerId = 0) {
    global $memberAuthentication;
    if (isset($memberAuthentication) && is_object($memberAuthentication) && method_exists($memberAuthentication, 'isAdmin')) {
        if ((int)$memberAuthentication->isAdmin() === 1) {
            return true;
        }
    }
    $rid = $runnerId > 0 ? (int)$runnerId : rlNotifGetLoggedRunnerId();
    if ($rid <= 0 || !$conn) return false;
    try {
        $cols = rlNotifGetTableColumns($conn, 'tl_runners');
        $admCols = array();
        foreach (array('m_is_admin', 'is_admin', 'admin') as $c) {
            if (isset($cols[$c])) $admCols[] = "`$c`";
        }
        if (empty($admCols)) return false;
        $st = $conn->prepare("SELECT " . implode(', ', $admCols) . " FROM tl_runners WHERE id = :id LIMIT 1");
        $st->execute(array(':id' => $rid));
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            foreach ($row as $v) {
                if ((int)$v === 1) return true;
            }
        }
    } catch (Exception $e) {}
    return false;
}

function rlNotifB64UrlEncode($bin) {
    return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
}

function rlNotifB64UrlDecode($str) {
    $s = strtr(trim((string)$str), '-_', '+/');
    $mod = strlen($s) % 4;
    if ($mod > 0) {
        $s .= str_repeat('=', 4 - $mod);
    }
    return base64_decode($s, true);
}

function rlNotifEncode4Byte($str) {
    if (!is_string($str) || $str === '') return (string)$str;
    return preg_replace_callback('/[\xF0-\xF7][\x80-\xBF]{3}/', function ($m) {
        return '[[U8:' . bin2hex($m[0]) . ']]';
    }, $str);
}

function rlNotifDecode4Byte($str) {
    if (!is_string($str) || strpos($str, '[[U8:') === false) return (string)$str;
    return preg_replace_callback('/\[\[U8:([0-9a-fA-F]{8})\]\]/', function ($m) {
        $b = @hex2bin($m[1]);
        return ($b !== false) ? $b : '';
    }, $str);
}

function rlNotifEnsureTables($conn) {
    // ברירת מחדל "מצב 0": כל הערוצים כבויים (0) עד שהמשתמש בוחר להדליק בעצמו!
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_notification_prefs (
        runner_id INT NOT NULL PRIMARY KEY,
        master_enabled TINYINT(1) NOT NULL DEFAULT 0,
        in_app_enabled TINYINT(1) NOT NULL DEFAULT 0,
        push_enabled TINYINT(1) NOT NULL DEFAULT 0,
        coach_only TINYINT(1) NOT NULL DEFAULT 0,
        muted_until DATETIME NULL DEFAULT NULL,
        baseline_comment_id INT NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    try {
        $chkCoachOnly = $conn->query("SHOW COLUMNS FROM tl_runner_notification_prefs LIKE 'coach_only'");
        if ($chkCoachOnly && $chkCoachOnly->fetchColumn() === false) {
            $conn->exec("ALTER TABLE tl_runner_notification_prefs ADD COLUMN coach_only TINYINT(1) NOT NULL DEFAULT 0 AFTER push_enabled");
        }
    } catch (Exception $ignore) {}

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_comment_notifications (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        recipient_runner_id INT NOT NULL,
        commenter_runner_id INT NOT NULL DEFAULT 0,
        commenter_name VARCHAR(160) NOT NULL DEFAULT '',
        is_coach_comment TINYINT(1) NOT NULL DEFAULT 0,
        event_id INT NOT NULL DEFAULT 0,
        comment_id INT NOT NULL DEFAULT 0,
        workout_date DATE NULL DEFAULT NULL,
        workout_label VARCHAR(180) NOT NULL DEFAULT '',
        comment_preview TEXT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        banner_dismissed TINYINT(1) NOT NULL DEFAULT 0,
        push_sent TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_rcp_comment (recipient_runner_id, comment_id),
        INDEX idx_rcp_unread (recipient_runner_id, is_read, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_push_subscriptions (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        endpoint_hash CHAR(64) NOT NULL,
        endpoint TEXT NOT NULL,
        p256dh VARCHAR(255) NOT NULL DEFAULT '',
        auth_key VARCHAR(128) NOT NULL DEFAULT '',
        sub_token CHAR(48) NOT NULL DEFAULT '',
        user_agent VARCHAR(255) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uq_runner_ep (runner_id, endpoint_hash),
        INDEX idx_ep_hash (endpoint_hash),
        INDEX idx_runner_subs (runner_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_push_vapid_keys (
        id INT NOT NULL PRIMARY KEY,
        public_key VARCHAR(160) NOT NULL,
        private_pem TEXT NOT NULL,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function rlNotifTableExists($conn, $tableName) {
    try {
        $st = $conn->query("SHOW TABLES LIKE " . $conn->quote($tableName));
        return ($st && $st->fetchColumn() !== false);
    } catch (Exception $e) {
        return false;
    }
}

function rlNotifGetTableColumns($conn, $tableName) {
    $cols = array();
    try {
        $st = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tableName) . "`");
        while ($st && ($r = $st->fetch(PDO::FETCH_ASSOC))) {
            $cols[$r['Field']] = true;
        }
    } catch (Exception $e) {}
    return $cols;
}

function rlNotifResolveCommentsSchema($conn) {
    foreach (array('tl_comments', 'tl_event_comments') as $tbl) {
        if (!rlNotifTableExists($conn, $tbl)) continue;
        $cols = rlNotifGetTableColumns($conn, $tbl);
        $idCol = isset($cols['id']) ? 'id' : (isset($cols['comment_id']) ? 'comment_id' : '');
        $evCol = isset($cols['event_id']) ? 'event_id' : '';
        $auCol = '';
        foreach (array('runner_id', 'commenter_id', 'member_id', 'author_id', 'user_id') as $cand) {
            if (isset($cols[$cand])) { $auCol = $cand; break; }
        }
        $txCol = '';
        foreach (array('comment', 'comment_text', 'body', 'notes') as $cand) {
            if (isset($cols[$cand])) { $txCol = $cand; break; }
        }
        $dtCol = '';
        foreach (array('created_at', 'comment_date', 'date_added', 'timestamp') as $cand) {
            if (isset($cols[$cand])) { $dtCol = $cand; break; }
        }
        $icCol = isset($cols['is_coach']) ? 'is_coach' : '';
        if ($idCol !== '' && $evCol !== '' && $auCol !== '' && $txCol !== '') {
            return array(
                'table'        => $tbl,
                'id_col'       => $idCol,
                'event_col'    => $evCol,
                'author_col'   => $auCol,
                'text_col'     => $txCol,
                'date_col'     => $dtCol,
                'is_coach_col' => $icCol
            );
        }
    }
    return null;
}

function rlNotifRunTypeLabel($typeId) {
    $map = array(
        1  => 'ריצה קלה',
        2  => 'ריצת קצב בינוני',
        3  => 'הפוגות',
        4  => 'ריצת קצב',
        5  => 'אימון עליות',
        6  => 'ריצה ארוכה',
        7  => 'פארטלק',
        8  => 'תחרות',
        9  => 'ספורט אחר',
        10 => 'אימון שבוטל',
        11 => 'יום מנוחה',
        12 => 'ריצת שטח',
        13 => 'אימון כח',
        14 => 'שחייה',
        15 => 'קרוספיט',
        16 => 'פילאטיס מכשירים'
    );
    return isset($map[(int)$typeId]) ? $map[(int)$typeId] : 'אימון';
}

function rlNotifGetCurrentMaxCommentId($conn) {
    $schema = rlNotifResolveCommentsSchema($conn);
    if (!$schema) return 0;
    try {
        $sql = "SELECT COALESCE(MAX(`" . $schema['id_col'] . "`), 0) FROM `" . $schema['table'] . "`";
        $st = $conn->query($sql);
        return $st ? (int)$st->fetchColumn() : 0;
    } catch (Exception $e) {
        return 0;
    }
}

function rlNotifBuildTargetUrl($workoutDate, $eventId) {
    $wDate = (!empty($workoutDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $workoutDate)) ? $workoutDate : date('Y-m-d');
    $daysAgo = (time() - strtotime($wDate . ' 12:00:00')) / 86400;
    // אם האימון מהשבועיים האחרונים — נפתח בפיד החברתי שבו רואים את כל התגובות פתוחות; אחרת נקפוץ לתאריך המדויק ביומן הריצה האישי
    if ($daysAgo <= 14) {
        return 'feed.php?notifDate=' . rawurlencode($wDate) . '&notifEvent=' . (int)$eventId;
    }
    return 'runlog.php?notifDate=' . rawurlencode($wDate) . '&notifEvent=' . (int)$eventId;
}

/**
 * שליפת העדפות מתאמן — מתחיל תמיד ממצב "0" (כבוי לחלוטין) עד שהמשתמש בוחר להפעיל!
 */
function rlNotifGetOrCreatePrefs($conn, $runnerId) {
    $runnerId = (int)$runnerId;
    $st = $conn->prepare("SELECT * FROM tl_runner_notification_prefs WHERE runner_id = :rid LIMIT 1");
    $st->execute(array(':rid' => $runnerId));
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $maxCid = rlNotifGetCurrentMaxCommentId($conn);
        $stIns = $conn->prepare("
            INSERT IGNORE INTO tl_runner_notification_prefs
                (runner_id, master_enabled, in_app_enabled, push_enabled, coach_only, muted_until, baseline_comment_id)
            VALUES
                (:rid, 0, 0, 0, 0, NULL, :base)
        ");
        $stIns->execute(array(':rid' => $runnerId, ':base' => $maxCid));
        $st->execute(array(':rid' => $runnerId));
        $row = $st->fetch(PDO::FETCH_ASSOC);
    }

    $mutedUntil = (!empty($row['muted_until']) && $row['muted_until'] !== '0000-00-00 00:00:00') ? $row['muted_until'] : null;
    $mutedTs = $mutedUntil ? strtotime($mutedUntil) : 0;
    $isMutedNow = ($mutedTs > time());
    if ($mutedUntil && !$isMutedNow) {
        $conn->prepare("UPDATE tl_runner_notification_prefs SET muted_until = NULL WHERE runner_id = :rid")
             ->execute(array(':rid' => $runnerId));
        $mutedUntil = null;
    }

    $mutedLabel = '';
    if ($isMutedNow && $mutedTs > 0) {
        $diffMin = max(1, (int)ceil(($mutedTs - time()) / 60));
        if ($diffMin <= 90) {
            $mutedLabel = 'מושתק עוד כ-' . $diffMin . ' דק׳ (עד ' . date('H:i', $mutedTs) . ')';
        } elseif ($diffMin < 1440) {
            $hrs = round($diffMin / 60, 1);
            $mutedLabel = 'מושתק עד ' . date('H:i', $mutedTs) . ' (' . $hrs . ' שע׳)';
        } else {
            $mutedLabel = 'מושתק עד ' . date('d/m/Y H:i', $mutedTs);
        }
    }

    return array(
        'runner_id'           => $runnerId,
        'master_enabled'      => isset($row['master_enabled']) ? (int)$row['master_enabled'] : 0,
        'in_app_enabled'      => isset($row['in_app_enabled']) ? (int)$row['in_app_enabled'] : 0,
        'push_enabled'        => isset($row['push_enabled']) ? (int)$row['push_enabled'] : 0,
        'coach_only'          => isset($row['coach_only']) ? (int)$row['coach_only'] : 0,
        'muted_until'         => $mutedUntil ? $mutedUntil : '',
        'is_muted_now'        => $isMutedNow,
        'muted_label'         => $mutedLabel,
        'baseline_comment_id' => isset($row['baseline_comment_id']) ? (int)$row['baseline_comment_id'] : 0
    );
}

/**
 * ניהול מפתחות VAPID (P-256) עבור Web Push תקני
 */
function rlNotifGetVapidKeys($conn) {
    $st = $conn->query("SELECT public_key, private_pem FROM tl_push_vapid_keys WHERE id = 1 LIMIT 1");
    $row = $st ? $st->fetch(PDO::FETCH_ASSOC) : null;
    if ($row && !empty($row['public_key']) && !empty($row['private_pem'])) {
        return $row;
    }

    $pubB64 = '';
    $privPem = '';

    if (function_exists('openssl_pkey_new') && defined('OPENSSL_KEYTYPE_EC')) {
        $res = @openssl_pkey_new(array(
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name'       => 'prime256v1'
        ));
        if ($res !== false) {
            $exported = '';
            if (@openssl_pkey_export($res, $exported) && !empty($exported)) {
                $det = @openssl_pkey_get_details($res);
                if (is_array($det)) {
                    if (!empty($det['ec']['x']) && !empty($det['ec']['y']) && strlen($det['ec']['x']) === 32 && strlen($det['ec']['y']) === 32) {
                        $rawPub = "\x04" . $det['ec']['x'] . $det['ec']['y'];
                        $pubB64 = rlNotifB64UrlEncode($rawPub);
                        $privPem = $exported;
                    } elseif (!empty($det['key'])) {
                        $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $det['key']));
                        if ($der !== false && strlen($der) >= 65 && $der[strlen($der) - 65] === "\x04") {
                            $pubB64 = rlNotifB64UrlEncode(substr($der, -65));
                            $privPem = $exported;
                        }
                    }
                }
            }
        }
    }

    if ($pubB64 === '' || $privPem === '') {
        $pubB64 = 'BHzKrfUAQbVZRxZLS69EF3IvlZhKLh_BTTo6eNOJ6-_F_oZXGcHe4cQzs0ekhOnVSMY92jUvmtUTiV2XMI5DhZw';
        $privPem = "-----BEGIN PRIVATE KEY-----\nMIGHAgEAMBMGByqGSM49AgEGCCqGSM49AwEHBG0wawIBAQQghC8C1PE2zH6wn6gQ\nkTZF6ZkLjVg5IwswSOmshcBWVB+hRANCAAR8yq31AEG1WUcWS0uvRBdyL5WYSi4f\nwU06OnjTievvxf6GVxnB3uHEM7NHpITp1UjGPdo1L5rVE4ldlzCOQ4Wc\n-----END PRIVATE KEY-----";
    }

    $stSave = $conn->prepare("
        INSERT INTO tl_push_vapid_keys (id, public_key, private_pem, created_at)
        VALUES (1, :pub, :priv, NOW())
        ON DUPLICATE KEY UPDATE public_key = VALUES(public_key), private_pem = VALUES(private_pem)
    ");
    $stSave->execute(array(':pub' => $pubB64, ':priv' => $privPem));

    return array('public_key' => $pubB64, 'private_pem' => $privPem);
}

function rlNotifEcdsaDerToRaw64($derSig) {
    if (!is_string($derSig) || strlen($derSig) < 8 || ord($derSig[0]) !== 0x30) {
        return false;
    }
    $idx = 2;
    if ((ord($derSig[1]) & 0x80) !== 0) {
        $idx = 2 + (ord($derSig[1]) & 0x7F);
    }
    if (!isset($derSig[$idx]) || ord($derSig[$idx]) !== 0x02) return false;
    $rLen = ord($derSig[$idx + 1]);
    $rBytes = substr($derSig, $idx + 2, $rLen);
    $idx2 = $idx + 2 + $rLen;
    if (!isset($derSig[$idx2]) || ord($derSig[$idx2]) !== 0x02) return false;
    $sLen = ord($derSig[$idx2 + 1]);
    $sBytes = substr($derSig, $idx2 + 2, $sLen);

    $rRaw = str_pad(ltrim($rBytes, "\x00"), 32, "\x00", STR_PAD_LEFT);
    $sRaw = str_pad(ltrim($sBytes, "\x00"), 32, "\x00", STR_PAD_LEFT);
    if (strlen($rRaw) !== 32 || strlen($sRaw) !== 32) return false;
    return $rRaw . $sRaw;
}

function rlNotifBuildVapidHeaders($endpoint, $vapidPubB64, $vapidPrivPem) {
    $parts = @parse_url($endpoint);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return null;
    $aud = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? (':' . $parts['port']) : '');

    $jwtHeader = rlNotifB64UrlEncode(json_encode(array('typ' => 'JWT', 'alg' => 'ES256')));
    $jwtPayload = rlNotifB64UrlEncode(json_encode(array(
        'aud' => $aud,
        'exp' => time() + 43200,
        'sub' => 'mailto:admin@cp-runners.com'
    ), JSON_UNESCAPED_SLASHES));

    $signingInput = $jwtHeader . '.' . $jwtPayload;
    $derSig = '';
    $privKey = @openssl_pkey_get_private($vapidPrivPem);
    if (!$privKey) return null;
    $ok = @openssl_sign($signingInput, $derSig, $privKey, OPENSSL_ALGO_SHA256);
    if (!$ok || empty($derSig)) return null;

    $raw64 = rlNotifEcdsaDerToRaw64($derSig);
    if ($raw64 === false) return null;

    $jwt = $signingInput . '.' . rlNotifB64UrlEncode($raw64);
    return array(
        'Authorization: vapid t=' . $jwt . ', k=' . $vapidPubB64,
        'Crypto-Key: p256ecdsa=' . $vapidPubB64
    );
}

/**
 * הצפנת Payload לפי תקן Web Push RFC 8291 + RFC 8188 (aes128gcm) ב-PHP טהור
 */
function rlNotifEncryptWebPushPayload($plaintextJson, $uaPubB64Url, $uaAuthB64Url) {
    if (!function_exists('openssl_pkey_derive') || !function_exists('openssl_encrypt')) {
        return null;
    }
    $uaPubRaw = rlNotifB64UrlDecode($uaPubB64Url);
    $uaAuthRaw = rlNotifB64UrlDecode($uaAuthB64Url);
    if ($uaPubRaw === false || strlen($uaPubRaw) !== 65 || $uaPubRaw[0] !== "\x04") {
        return null;
    }
    if ($uaAuthRaw === false || strlen($uaAuthRaw) < 12) {
        return null;
    }

    $spkiPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
    $uaPubPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spkiPrefix . $uaPubRaw), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $uaPubKeyObj = @openssl_pkey_get_public($uaPubPem);
    if (!$uaPubKeyObj) return null;

    $asPrivObj = @openssl_pkey_new(array(
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name'       => 'prime256v1'
    ));
    if (!$asPrivObj) return null;
    $asDet = @openssl_pkey_get_details($asPrivObj);
    $asPubRaw = '';
    if (!empty($asDet['ec']['x']) && !empty($asDet['ec']['y']) && strlen($asDet['ec']['x']) === 32 && strlen($asDet['ec']['y']) === 32) {
        $asPubRaw = "\x04" . $asDet['ec']['x'] . $asDet['ec']['y'];
    } elseif (!empty($asDet['key'])) {
        $der = base64_decode(preg_replace('/-----[^-]+-----|\s+/', '', $asDet['key']));
        if ($der !== false && strlen($der) >= 65 && $der[strlen($der) - 65] === "\x04") {
            $asPubRaw = substr($der, -65);
        }
    }
    if (strlen($asPubRaw) !== 65) return null;

    $ecdhSecret = @openssl_pkey_derive($uaPubKeyObj, $asPrivObj, 32);
    if ($ecdhSecret === false || strlen($ecdhSecret) !== 32) return null;
    $ecdhSecret = str_pad($ecdhSecret, 32, "\x00", STR_PAD_LEFT);

    $salt = function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16);
    if (strlen($salt) !== 16) return null;

    $prkKey = hash_hmac('sha256', $ecdhSecret, $uaAuthRaw, true);
    $keyInfo = "WebPush: info\x00" . $uaPubRaw . $asPubRaw . "\x01";
    $ikm = hash_hmac('sha256', $keyInfo, $prkKey, true);

    $prk = hash_hmac('sha256', $ikm, $salt, true);
    $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
    $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

    $recordPlain = $plaintextJson . "\x02";
    $tag = '';
    $cipher = @openssl_encrypt($recordPlain, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($cipher === false || strlen($tag) !== 16) return null;

    $header = $salt . pack('N', 4096) . chr(65) . $asPubRaw;
    return $header . $cipher . $tag;
}

/**
 * שליחת התראת Web Push למכשירים של מתאמן — רק אם הוא הדליק התראות + Push ואינו בהשתקה!
 */
function rlNotifDispatchPushToRunner($conn, $runnerId, $payloadArr, $bypassPrefsForTest = false) {
    if (!function_exists('curl_init')) return 0;
    $runnerId = (int)$runnerId;
    if ($runnerId <= 0) return 0;

    if (!$bypassPrefsForTest) {
        $prefs = rlNotifGetOrCreatePrefs($conn, $runnerId);
        if ($prefs['master_enabled'] !== 1 || $prefs['push_enabled'] !== 1 || $prefs['is_muted_now']) {
            return 0;
        }
    }

    $stSubs = $conn->prepare("SELECT id, endpoint, p256dh, auth_key FROM tl_push_subscriptions WHERE runner_id = :rid");
    $stSubs->execute(array(':rid' => $runnerId));
    $subs = $stSubs->fetchAll(PDO::FETCH_ASSOC);
    if (empty($subs)) return 0;

    $vapid = rlNotifGetVapidKeys($conn);
    $jsonStr = json_encode($payloadArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sentCount = 0;

    foreach ($subs as $sub) {
        $ep = trim((string)$sub['endpoint']);
        if ($ep === '') continue;

        $vapidHdrs = rlNotifBuildVapidHeaders($ep, $vapid['public_key'], $vapid['private_pem']);
        if (!$vapidHdrs) continue;

        $encryptedBody = null;
        if (!empty($sub['p256dh']) && !empty($sub['auth_key'])) {
            $encryptedBody = rlNotifEncryptWebPushPayload($jsonStr, $sub['p256dh'], $sub['auth_key']);
        }

        $headers = array(
            $vapidHdrs[0],
            'TTL: 86400',
            'Urgency: high'
        );
        if ($encryptedBody !== null) {
            $headers[] = 'Content-Type: application/octet-stream';
            $headers[] = 'Content-Encoding: aes128gcm';
            $headers[] = 'Content-Length: ' . strlen($encryptedBody);
        } else {
            $headers[] = 'Content-Length: 0';
        }

        $ch = curl_init($ep);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $encryptedBody !== null ? $encryptedBody : '');
        @curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            $sentCount++;
        } elseif ($code === 404 || $code === 410) {
            $conn->prepare("DELETE FROM tl_push_subscriptions WHERE id = :id")->execute(array(':id' => (int)$sub['id']));
        }
    }

    return $sentCount;
}

/**
 * סנכרון תגובות חדשות אל tl_comment_notifications — אך ורק למשתמש שבחר להדליק התראות!
 */
function rlNotifSyncFromCommentsTable($conn, $recipientRunnerId, $specificEventId = 0, $triggerPush = false) {
    $recipientRunnerId = (int)$recipientRunnerId;
    $specificEventId = (int)$specificEventId;

    $schema = rlNotifResolveCommentsSchema($conn);
    if (!$schema || !rlNotifTableExists($conn, 'tl_events')) return 0;

    $rCols = rlNotifGetTableColumns($conn, 'tl_runners');
    $coachExprParts = array();
    foreach (array('m_is_coach', 'is_coach', 'coach') as $cc) {
        if (isset($rCols[$cc])) {
            $coachExprParts[] = "COALESCE(r.`$cc`, 0) = 1";
        }
    }
    if (!empty($schema['is_coach_col'])) {
        $icCol = $schema['is_coach_col'];
        $coachExprParts[] = "COALESCE(c.`$icCol`, 0) = 1";
    }

    $cTbl = $schema['table'];
    $cId  = $schema['id_col'];
    $cEv  = $schema['event_col'];
    $cAu  = $schema['author_col'];
    $cTx  = $schema['text_col'];
    $cDt  = $schema['date_col'];

    $coachCondSql = !empty($coachExprParts) ? ('(' . implode(' OR ', $coachExprParts) . ')') : '0 = 1';
    $coachSel = "CASE WHEN $coachCondSql THEN 1 ELSE 0 END";
    $dateSel  = ($cDt !== '') ? "c.`$cDt`" : "NOW()";

    if ($specificEventId > 0) {
        $sql = "
            SELECT c.`$cId` AS cid, c.`$cEv` AS eid, c.`$cAu` AS commenter_id, c.`$cTx` AS ctext,
                   $dateSel AS cdate,
                   e.runner_id AS owner_id, DATE(e.run_date) AS run_day, e.run_type_id,
                   (COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0)) AS total_km,
                   COALESCE(r.member_name, 'חבר/ת קבוצה') AS commenter_name,
                   $coachSel AS is_coach
            FROM `$cTbl` c
            INNER JOIN tl_events e ON e.id = c.`$cEv`
            LEFT JOIN tl_runners r ON r.id = c.`$cAu`
            WHERE c.`$cEv` = :eid
              AND e.runner_id <> c.`$cAu`
            ORDER BY c.`$cId` DESC
            LIMIT 5
        ";
        $st = $conn->prepare($sql);
        $st->execute(array(':eid' => $specificEventId));
    } else {
        if ($recipientRunnerId <= 0) return 0;
        $prefs = rlNotifGetOrCreatePrefs($conn, $recipientRunnerId);
        // במצב "0" (כבוי) — לא מושכים ולא מייצרים שום התראה!
        if ($prefs['master_enabled'] !== 1 || ($prefs['in_app_enabled'] !== 1 && $prefs['push_enabled'] !== 1)) {
            return 0;
        }
        $baseId = (int)$prefs['baseline_comment_id'];
        $coachOnlyWhere = ((int)$prefs['coach_only'] === 1) ? " AND $coachCondSql" : "";

        $sql = "
            SELECT c.`$cId` AS cid, c.`$cEv` AS eid, c.`$cAu` AS commenter_id, c.`$cTx` AS ctext,
                   $dateSel AS cdate,
                   e.runner_id AS owner_id, DATE(e.run_date) AS run_day, e.run_type_id,
                   (COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0)) AS total_km,
                   COALESCE(r.member_name, 'חבר/ת קבוצה') AS commenter_name,
                   $coachSel AS is_coach
            FROM `$cTbl` c
            INNER JOIN tl_events e ON e.id = c.`$cEv`
            LEFT JOIN tl_runners r ON r.id = c.`$cAu`
            WHERE e.runner_id = :owner1
              AND c.`$cAu` <> :owner2
              AND c.`$cId` > :base
              $coachOnlyWhere
            ORDER BY c.`$cId` DESC
            LIMIT 25
        ";
        $st = $conn->prepare($sql);
        $st->execute(array(':owner1' => $recipientRunnerId, ':owner2' => $recipientRunnerId, ':base' => $baseId));
    }

    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) return 0;

    $stChk = $conn->prepare("SELECT id FROM tl_comment_notifications WHERE recipient_runner_id = :rcp AND comment_id = :cid LIMIT 1");
    $stIns = $conn->prepare("
        INSERT IGNORE INTO tl_comment_notifications
            (recipient_runner_id, commenter_runner_id, commenter_name, is_coach_comment, event_id, comment_id, workout_date, workout_label, comment_preview, is_read, banner_dismissed, push_sent, created_at)
        VALUES
            (:rcp, :cmr, :cname, :iscoach, :eid, :cid, :wdate, :wlbl, :cprev, 0, 0, :psent, :cat)
    ");

    $added = 0;
    foreach (array_reverse($rows) as $rw) {
        $ownerId = (int)$rw['owner_id'];
        $cid = (int)$rw['cid'];
        if ($ownerId <= 0 || $cid <= 0) continue;

        $ownerPrefs = rlNotifGetOrCreatePrefs($conn, $ownerId);
        // אם המשתמש לא הדליק התראות (מצב "0") או שלא בחר אף פלטפורמה — מתעלמים לגמרי!
        if ($ownerPrefs['master_enabled'] !== 1 || ($ownerPrefs['in_app_enabled'] !== 1 && $ownerPrefs['push_enabled'] !== 1)) {
            continue;
        }
        if ($cid <= (int)$ownerPrefs['baseline_comment_id']) {
            continue;
        }

        $stChk->execute(array(':rcp' => $ownerId, ':cid' => $cid));
        if ($stChk->fetch(PDO::FETCH_ASSOC)) continue;

        $km = round((float)$rw['total_km'], 1);
        $typeLbl = rlNotifRunTypeLabel((int)$rw['run_type_id']);
        $runDay = !empty($rw['run_day']) ? $rw['run_day'] : date('Y-m-d');
        $dParts = explode('-', $runDay);
        $shortDt = (count($dParts) === 3) ? ($dParts[2] . '/' . $dParts[1]) : $runDay;
        $workoutLbl = $typeLbl . ($km > 0 ? (' (' . $km . ' ק״מ)') : '') . ' • ' . $shortDt;

        $cleanPreview = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$rw['ctext'])));
        if (mb_strlen($cleanPreview, 'UTF-8') > 160) {
            $cleanPreview = mb_substr($cleanPreview, 0, 157, 'UTF-8') . '...';
        }

        $createdAt = (!empty($rw['cdate']) && strtotime((string)$rw['cdate']) !== false)
            ? date('Y-m-d H:i:s', strtotime((string)$rw['cdate']))
            : date('Y-m-d H:i:s');

        $commenterName = trim((string)$rw['commenter_name']);
        $isCoach = ((int)$rw['is_coach'] === 1) ? 1 : 0;
        if ((int)$ownerPrefs['coach_only'] === 1 && $isCoach !== 1) {
            continue;
        }

        $pushSentFlag = 0;
        if ($triggerPush && $ownerPrefs['push_enabled'] === 1 && !$ownerPrefs['is_muted_now']) {
            $pushTitle = ($isCoach ? '📋 תגובת מאמן מ-' : '💬 תגובה חדשה מ-') . $commenterName;
            $pushBody = 'על ' . $workoutLbl . ': "' . $cleanPreview . '"';
            $targetUrl = rlNotifBuildTargetUrl($runDay, (int)$rw['eid']);
            $pushed = rlNotifDispatchPushToRunner($conn, $ownerId, array(
                'title'      => $pushTitle,
                'body'       => $pushBody,
                'url'        => $targetUrl,
                'event_id'   => (int)$rw['eid'],
                'comment_id' => $cid,
                'tag'        => 'cpr-cmt-' . $cid
            ));
            if ($pushed > 0) $pushSentFlag = 1;
        }

        // אם המשתמש בחר רק Push לנייד וכיבה התראות באתר — נסמן מראש כנקרא באתר כדי שלא יקפוץ באנר
        $initRead = ($ownerPrefs['in_app_enabled'] === 1) ? 0 : 1;

        $stIns->execute(array(
            ':rcp'     => $ownerId,
            ':cmr'     => (int)$rw['commenter_id'],
            ':cname'   => rlNotifEncode4Byte($commenterName),
            ':iscoach' => $isCoach,
            ':eid'     => (int)$rw['eid'],
            ':cid'     => $cid,
            ':wdate'   => $runDay,
            ':wlbl'    => rlNotifEncode4Byte($workoutLbl),
            ':cprev'   => rlNotifEncode4Byte($cleanPreview),
            ':psent'   => $pushSentFlag,
            ':cat'     => $createdAt
        ));
        if ($initRead === 1) {
            $newNid = (int)$conn->lastInsertId();
            if ($newNid > 0) {
                $conn->prepare("UPDATE tl_comment_notifications SET is_read = 1, banner_dismissed = 1 WHERE id = :id")
                     ->execute(array(':id' => $newNid));
            }
        }
        $added++;
    }
    return $added;
}

/**
 * מופעלת אוטומטית ב-shutdown מיד לאחר יצירת תגובה חדשה ביומן (דרך comment_common.php)
 */
function rlNotifyOnNewWorkoutComment($eventId) {
    $eventId = (int)$eventId;
    if ($eventId <= 0) return;
    try {
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        $conn = rlNotifGetConnection();
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->exec("SET NAMES utf8");
        rlNotifEnsureTables($conn);
        rlNotifSyncFromCommentsTable($conn, 0, $eventId, true);
    } catch (Throwable $e) {
    } catch (Exception $e) {}
}
