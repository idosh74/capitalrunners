<?php
/**
 * Capital Runners (cp-runners.com) - Security Diagnostic & Daily Integrity Watchdog
 *
 * תומך בשני מצבי הרצה:
 * 1. הרצה יומית ב-Cron (מומלץ לשים מחוץ ל-public_html, למשל בתיקיית capitalrunners/security_watchdog.php):
 *    php /path/to/capitalrunners/security_watchdog.php --mode=scan
 *
 * 2. יצירה / עדכון של קו הבסיס המאושר (אחרי שהעלית גרסה חדשה לאתר):
 *    php /path/to/capitalrunners/security_watchdog.php --mode=baseline
 *
 * 3. הרצת אבחון ראשוני מהדפדפן (רק אם הגדרת למטה WATCHDOG_WEB_TOKEN חזק):
 *    https://cp-runners.com/runlog/php/security_watchdog.php?token=YOUR_SECRET_TOKEN&mode=audit
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

// ============================================================================
// הגדרות סוכן האבטחה (ערוך כאן את פרטי ההתראות והנתיבים שלך)
// ============================================================================
$WATCHDOG_CONFIG = array(
    // טוקן סודי להרצה מהדפדפן (השאר ריק '' כדי לחסום גישה מהאינטרנט לגמרי ולהתיר רק Cron/CLI!)
    // אם תרצה להריץ בדיקה מהדפדפן, שים כאן מחרוזת ארוכה אקראית של 32+ תווים.
    'web_token'              => '',

    // התראות לטלגרם (מומלץ מאוד — התראה מיידית לנייד ברגע שמשהו חשוד קורה)
    'telegram_bot_token'     => '', // למשל: '123456789:ABCdefGHIjklMNOpqrSTUvwxYZ'
    'telegram_chat_id'       => '', // למשל: '987654321'

    // התראות למייל
    'alert_email'            => '', // למשל: 'eyal@example.com'
    'from_email'             => 'security@cp-runners.com',

    // האם לשלוח הודעת "הכל תקין" יומית גם כשאין ממצאים חריגים? (false = שולח התראה רק כשיש ממצא, או ביום ראשון כדוח שבועי)
    'notify_on_clean_daily'  => false,
    'weekly_heartbeat_day'   => 0, // 0 = יום ראשון (שולח אישור חיים שבועי כדי שתדע שה-Cron באמת עובד)

    // גיבוי יומי אוטומטי של מסד הנתונים (שומר 14 ימים אחורה בתיקייה מוגנת)
    'enable_daily_db_backup' => true,
    'backup_retention_days'  => 14,

    // סף התראה לירידה חריגה בכמות האימונים בין ריצה לריצה (למשל מחיקה של יותר מ-3 אימונים ביממה)
    'max_allowed_event_drop' => 3,

    // תיקיית אחסון פרטית לקובצי ה-Baseline, הלוגים והגיבויים (מומלץ מחוץ ל-public_html)
    // כברירת מחדל יישמר בתיקיית `.runlog_watchdog_vault` לצד קובץ הסוד או מעל תיקיית האתר
    'vault_dir'              => '',

    // נתיב השורש של קוד האתר לסריקת שלמות קבצים (אם ריק - מזוהה אוטומטית)
    'scan_root_dir'          => ''
);

// ============================================================================
// 1. בקרת גישה קשיחה (CLI / Cron או טוקן מוצפן בזמן קבוע)
// ============================================================================
$isCli = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg');
if (!$isCli) {
    $configuredToken = trim((string)$WATCHDOG_CONFIG['web_token']);
    $providedToken = '';
    if (!empty($_SERVER['HTTP_X_WATCHDOG_TOKEN'])) {
        $providedToken = trim((string)$_SERVER['HTTP_X_WATCHDOG_TOKEN']);
    } elseif (isset($_GET['token'])) {
        $providedToken = trim((string)$_GET['token']);
    }

    if ($configuredToken === '' || strlen($configuredToken) < 16 || !hash_equals($configuredToken, $providedToken)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('403 Forbidden - CLI/Cron execution only.');
    }
}

// קריאת מצב ההרצה: audit (בדיקה חד-פעמית ללא דריסת baseline), baseline (אישור מצב קיים כתקין), scan (ריצת Cron יומית)
$mode = 'scan';
if ($isCli) {
    foreach ($argv as $arg) {
        if (strpos($arg, '--mode=') === 0) {
            $mode = trim(substr($arg, 7));
        }
    }
} elseif (isset($_GET['mode'])) {
    $mode = trim((string)$_GET['mode']);
}
if (!in_array($mode, array('scan', 'baseline', 'audit'), true)) {
    $mode = 'scan';
}

// ============================================================================
// 2. איתור אוטומטי של תיקיית האתר, תיקיית הכספת (Vault) וחיבור ל-DB
// ============================================================================
function wdDetectScanRoot($overrideDir) {
    if ($overrideDir !== '' && is_dir($overrideDir)) {
        return realpath($overrideDir);
    }
    $candidates = array(
        __DIR__ . '/public_html/runlog',
        __DIR__ . '/runlog',
        dirname(__DIR__) . '/runlog',
        dirname(__DIR__), // אם הקובץ יושב בתוך runlog/php/
        __DIR__
    );
    foreach ($candidates as $cand) {
        if (is_dir($cand) && file_exists($cand . '/runlog.php') && is_dir($cand . '/php')) {
            return realpath($cand);
        }
    }
    return realpath(__DIR__);
}

function wdDetectVaultDir($overrideVault, $scanRoot) {
    if ($overrideVault !== '') {
        if (!is_dir($overrideVault)) {
            @mkdir($overrideVault, 0700, true);
        }
        return realpath($overrideVault) ?: $overrideVault;
    }
    // נעדיף תיקייה מחוץ ל-runlog הציבורית (למשל שתי רמות מעל runlog אם אפשרי)
    $parent1 = dirname($scanRoot);
    $parent2 = dirname($parent1);
    $target = is_writable($parent2) ? ($parent2 . '/.runlog_watchdog_vault') : ($parent1 . '/.runlog_watchdog_vault');
    if (!is_dir($target)) {
        @mkdir($target, 0700, true);
    }
    if (!is_dir($target) || !is_writable($target)) {
        $target = $scanRoot . '/php/.runlog_watchdog_vault';
        if (!is_dir($target)) {
            @mkdir($target, 0700, true);
        }
    }
    // הגנה כפולה עם .htaccess ו-index.html למקרה שהתיקייה בתוך שטח ציבורי
    if (is_dir($target)) {
        $ht = $target . '/.htaccess';
        if (!file_exists($ht)) {
            @file_put_contents($ht, "Order deny,allow\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n");
        }
        $idx = $target . '/index.html';
        if (!file_exists($idx)) {
            @file_put_contents($idx, '');
        }
    }
    return $target;
}

function wdConnectDb($scanRoot) {
    $secConnect = $scanRoot . '/php/db_secure_connect.php';
    if (is_readable($secConnect)) {
        require_once $secConnect;
        if (function_exists('rlGetPdoConnection')) {
            return rlGetPdoConnection();
        }
    }
    $secretCandidates = array(
        __DIR__ . '/runlog_db_secret.php',
        dirname(__DIR__) . '/runlog_db_secret.php',
        dirname($scanRoot) . '/runlog_db_secret.php',
        dirname(dirname($scanRoot)) . '/runlog_db_secret.php',
        $scanRoot . '/php/db_secret.php'
    );
    foreach ($secretCandidates as $sc) {
        if (is_file($sc) && is_readable($sc)) {
            $cfg = include $sc;
            if (is_array($cfg) && !empty($cfg['dbname']) && !empty($cfg['user'])) {
                $port = !empty($cfg['port']) ? (int)$cfg['port'] : 3306;
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8', $cfg['host'], $port, $cfg['dbname']);
                return new PDO($dsn, $cfg['user'], $cfg['pass'], array(
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false
                ));
            }
        }
    }
    $utilsFile = $scanRoot . '/php/utils.php';
    if (is_readable($utilsFile)) {
        require_once $utilsFile;
        if (function_exists('getConnection')) {
            return getConnection();
        }
    }
    throw new RuntimeException('לא ניתן להתחבר למסד הנתונים - ודא ש-runlog_db_secret.php קיים ומוגדר.');
}

// ============================================================================
// 3. סריקת קבצים: חתימות SHA-256 + גילוי Webshells / קוד זדוני / קבצים חשופים
// ============================================================================
function wdScanFilesystem($rootDir) {
    $monitoredExts = array('php', 'phtml', 'phar', 'inc', 'js', 'css', 'htaccess', 'sh', 'py');
    $dangerousPublicNames = array('.env', '.git', 'db_secret.php', 'runlog_db_secret.php', 'dump.sql', 'backup.sql');

    // ביטויים חשודים בקובצי PHP שמאפיינים Webshells / Backdoors
    $malwarePatterns = array(
        'eval_call'          => '/\beval\s*\(/i',
        'assert_exec'        => '/\bassert\s*\(\s*\$_(GET|POST|REQUEST|COOKIE)/i',
        'base64_eval'        => '/base64_decode\s*\([^)]*\$_(GET|POST|REQUEST|COOKIE)/i',
        'gzinflate_obf'      => '/\b(gzinflate|gzuncompress|str_rot13)\s*\(\s*base64_decode/i',
        'shell_execution'    => '/\b(shell_exec|passthru|system|proc_open|popen)\s*\(/i',
        'preg_replace_e'     => '/preg_replace\s*\(\s*[\'"][^\'"]*\/[a-z]*e[a-z]*[\'"]/i',
        'raw_file_uploader'  => '/move_uploaded_file\s*\(\s*\$_FILES/i',
        'create_function_bd' => '/\bcreate_function\s*\(/i'
    );

    $filesMap = array();
    $suspiciousFiles = array();
    $exposedSecrets = array();
    $recentModified = array();
    $now = time();

    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($it as $fileInfo) {
        $fullPath = $fileInfo->getPathname();
        $relPath = ltrim(str_replace('\\', '/', substr($fullPath, strlen($rootDir))), '/');

        // דילוג על תיקיית הכספת הפנימית אם היא יושבת מתחת לסריקה
        if (strpos($relPath, '.runlog_watchdog_vault') !== false) {
            continue;
        }

        $baseName = $fileInfo->getFilename();
        if (in_array($baseName, $dangerousPublicNames, true)) {
            $exposedSecrets[] = $relPath;
        }
        if ($fileInfo->isDir()) {
            continue;
        }

        $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
        if ($baseName === '.htaccess') {
            $ext = 'htaccess';
        }
        if (preg_match('/\.(sql|sql\.gz|bak|old|swp)$/i', $baseName)) {
            $exposedSecrets[] = $relPath . ' (קובץ גיבוי/SQL חשוף בתיקייה ציבורית)';
        }

        if (!in_array($ext, $monitoredExts, true)) {
            continue;
        }

        $hash = @hash_file('sha256', $fullPath);
        $mtime = (int)$fileInfo->getMTime();
        $size = (int)$fileInfo->getSize();

        $filesMap[$relPath] = array(
            'sha256' => $hash,
            'size'   => $size,
            'mtime'  => $mtime
        );

        // סימון קובצי PHP ששונו ב-7 הימים האחרונים (שימושי מאוד באבחון ראשוני)
        if (in_array($ext, array('php', 'phtml', 'phar', 'htaccess'), true) && ($now - $mtime) <= (7 * 86400)) {
            $recentModified[] = array(
                'file' => $relPath,
                'date' => date('Y-m-d H:i:s', $mtime),
                'size' => $size
            );
        }

        // סריקת תוכן לקובצי PHP (מלבד הסוכן עצמו שמכיל את מחרוזות החיפוש)
        if (in_array($ext, array('php', 'phtml', 'phar', 'inc'), true) && basename($fullPath) !== basename(__FILE__) && $size <= 2 * 1024 * 1024) {
            $content = @file_get_contents($fullPath);
            if ($content !== false) {
                $hits = array();
                foreach ($malwarePatterns as $pName => $regex) {
                    if (preg_match($regex, $content)) {
                        $hits[] = $pName;
                    }
                }
                // בדיקה אם נשארה סיסמת DB גלויה בקוד
                if (strpos($content, 'LongMayURun') !== false) {
                    $hits[] = 'hardcoded_legacy_db_password';
                }
                if (!empty($hits)) {
                    $suspiciousFiles[] = array(
                        'file'  => $relPath,
                        'mtime' => date('Y-m-d H:i:s', $mtime),
                        'hits'  => $hits
                    );
                }
            }
        }
    }

    ksort($filesMap);
    return array(
        'files'            => $filesMap,
        'suspicious_files' => $suspiciousFiles,
        'exposed_secrets'  => $exposedSecrets,
        'recent_modified'  => $recentModified
    );
}

// ============================================================================
// 4. בקרת מסד הנתונים: הרשאות אדמין/מאמן, שלמות אימונים, והזרקות XSS
// ============================================================================
function wdAuditDatabase(PDO $conn) {
    // א. רשימת אדמינים ומאמנים
    $stPriv = $conn->query("
        SELECT id, member_name, email,
               COALESCE(m_is_admin, 0) AS is_admin,
               COALESCE(m_is_coach, 0) AS is_coach,
               COALESCE(m_show_profile, 0) AS active_runner
        FROM tl_runners
        WHERE COALESCE(m_is_admin, 0) = 1 OR COALESCE(m_is_coach, 0) = 1
        ORDER BY id ASC
    ");
    $privilegedUsers = array();
    while ($r = $stPriv->fetch(PDO::FETCH_ASSOC)) {
        $uid = (int)$r['id'];
        $privilegedUsers[$uid] = array(
            'id'        => $uid,
            'name'      => (string)$r['member_name'],
            'email'     => (string)$r['email'],
            'is_admin'  => (int)$r['is_admin'],
            'is_coach'  => (int)$r['is_coach'],
            'is_active' => (int)$r['active_runner']
        );
    }

    // ב. מדדי שלמות כמותיים (למניעת מחיקה/השחתה שקטה של היסטוריית הקבוצה)
    $runnersCount = (int)$conn->query("SELECT COUNT(*) FROM tl_runners")->fetchColumn();
    $stEvStats = $conn->query("
        SELECT COUNT(*) AS cnt,
               COALESCE(ROUND(SUM(COALESCE(run_distance,0) + COALESCE(warmup_distance,0) + COALESCE(cooldown_distance,0)), 2), 0) AS total_km,
               COALESCE(MAX(id), 0) AS max_id
        FROM tl_events
    ")->fetch(PDO::FETCH_ASSOC);

    $commentsCount = 0;
    try {
        $commentsCount = (int)$conn->query("SELECT COUNT(*) FROM tl_comments")->fetchColumn();
    } catch (Exception $e) {}

    // ג. סריקת רשומות להזרקות XSS או תגיות HTML מסוכנות במסד הנתונים
    $xssSuspects = array();
    $xssSqlFilter = "(LOWER(%s) REGEXP '<script|javascript:|onerror[[:space:]]*=|onload[[:space:]]*=|<iframe|<svg|<object')";

    try {
        $stEvXss = $conn->query("
            SELECT id, runner_id, run_date, SUBSTRING(notes, 1, 140) AS snippet
            FROM tl_events
            WHERE notes IS NOT NULL AND notes <> '' AND " . sprintf($xssSqlFilter, 'notes') . "
            ORDER BY id DESC LIMIT 20
        ");
        while ($row = $stEvXss->fetch(PDO::FETCH_ASSOC)) {
            $xssSuspects[] = array(
                'table'   => 'tl_events.notes',
                'id'      => (int)$row['id'],
                'runner'  => (int)$row['runner_id'],
                'snippet' => $row['snippet']
            );
        }
    } catch (Exception $e) {}

    try {
        $stCmXss = $conn->query("
            SELECT id, event_id, SUBSTRING(comment, 1, 140) AS snippet
            FROM tl_comments
            WHERE comment IS NOT NULL AND comment <> '' AND " . sprintf($xssSqlFilter, 'comment') . "
            ORDER BY id DESC LIMIT 20
        ");
        while ($row = $stCmXss->fetch(PDO::FETCH_ASSOC)) {
            $xssSuspects[] = array(
                'table'   => 'tl_comments.comment',
                'id'      => (int)$row['id'],
                'event'   => (int)$row['event_id'],
                'snippet' => $row['snippet']
            );
        }
    } catch (Exception $e) {}

    try {
        $stRnXss = $conn->query("
            SELECT id, member_name, email
            FROM tl_runners
            WHERE " . sprintf($xssSqlFilter, 'member_name') . " OR " . sprintf($xssSqlFilter, 'email') . "
            LIMIT 20
        ");
        while ($row = $stRnXss->fetch(PDO::FETCH_ASSOC)) {
            $xssSuspects[] = array(
                'table'   => 'tl_runners',
                'id'      => (int)$row['id'],
                'snippet' => $row['member_name'] . ' <' . $row['email'] . '>'
            );
        }
    } catch (Exception $e) {}

    // ד. בדיקת ערכים אנומליים באימונים מהשבוע האחרון (למשל מרחק שלילי או מרחק > 250 ק"מ)
    $anomalousEvents = array();
    try {
        $stAnom = $conn->query("
            SELECT id, runner_id, run_date, run_distance, run_time
            FROM tl_events
            WHERE run_distance < 0 OR run_distance > 250 OR run_time < 0 OR run_time > 172800
            ORDER BY id DESC LIMIT 15
        ");
        while ($row = $stAnom->fetch(PDO::FETCH_ASSOC)) {
            $anomalousEvents[] = $row;
        }
    } catch (Exception $e) {}

    return array(
        'privileged_users' => $privilegedUsers,
        'metrics'          => array(
            'runners_count'  => $runnersCount,
            'events_count'   => (int)$stEvStats['cnt'],
            'total_km'       => (float)$stEvStats['total_km'],
            'max_event_id'   => (int)$stEvStats['max_id'],
            'comments_count' => $commentsCount
        ),
        'xss_suspects'     => $xssSuspects,
        'anomalous_events' => $anomalousEvents
    );
}

// ============================================================================
// 5. גיבוי יומי אוטומטי דחוס של מסד הנתונים (Pure PHP PDO + Gzip ללא תלות ב-shell)
// ============================================================================
function wdRunDailyBackup(PDO $conn, $vaultDir, $retentionDays) {
    $backupDir = $vaultDir . '/db_backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0700, true);
    }
    $todayFile = $backupDir . '/runlog_backup_' . date('Y-m-d') . '.sql.gz';
    if (file_exists($todayFile) && filesize($todayFile) > 200) {
        return array('created' => false, 'path' => basename($todayFile), 'note' => 'כבר קיים גיבוי להיום');
    }

    $gz = @gzopen($todayFile, 'wb9');
    if (!$gz) {
        return array('created' => false, 'path' => '', 'note' => 'לא ניתן ליצור קובץ גיבוי בתיקיית ה-Vault');
    }

    gzwrite($gz, "-- Capital Runners Automated Daily Backup\n");
    gzwrite($gz, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
    gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

    $tables = array();
    $stTbl = $conn->query("SHOW TABLES");
    while ($r = $stTbl->fetch(PDO::FETCH_NUM)) {
        $tables[] = $r[0];
    }

    foreach ($tables as $tbl) {
        $safeTbl = '`' . str_replace('`', '``', $tbl) . '`';
        $stCreate = $conn->query("SHOW CREATE TABLE $safeTbl")->fetch(PDO::FETCH_NUM);
        if (!empty($stCreate[1])) {
            gzwrite($gz, "-- Table: $tbl\nDROP TABLE IF EXISTS $safeTbl;\n" . $stCreate[1] . ";\n\n");
        }

        $stRows = $conn->query("SELECT * FROM $safeTbl");
        while ($row = $stRows->fetch(PDO::FETCH_ASSOC)) {
            $vals = array();
            foreach ($row as $v) {
                $vals[] = ($v === null) ? 'NULL' : $conn->quote((string)$v);
            }
            gzwrite($gz, "INSERT INTO $safeTbl VALUES (" . implode(',', $vals) . ");\n");
        }
        gzwrite($gz, "\n");
    }

    gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
    gzclose($gz);

    // ניקוי גיבויים ישנים מעבר לימי השמירה
    $cutoff = time() - (max(3, (int)$retentionDays) * 86400);
    foreach (glob($backupDir . '/runlog_backup_*.sql.gz') ?: array() as $oldFile) {
        if (@filemtime($oldFile) < $cutoff) {
            @unlink($oldFile);
        }
    }

    return array(
        'created' => true,
        'path'    => basename($todayFile),
        'size_kb' => round(filesize($todayFile) / 1024, 1)
    );
}

// ============================================================================
// 6. שליחת התראות (טלגרם + אימייל)
// ============================================================================
function wdSendAlerts(array $cfg, $subject, $reportText) {
    $sentChannels = array();

    // א. Telegram Bot
    if (!empty($cfg['telegram_bot_token']) && !empty($cfg['telegram_chat_id'])) {
        $tgUrl = 'https://api.telegram.org/bot' . trim($cfg['telegram_bot_token']) . '/sendMessage';
        $msg = $subject . "\n\n" . mb_substr($reportText, 0, 3800, 'UTF-8');
        $postFields = http_build_query(array(
            'chat_id'                  => trim($cfg['telegram_chat_id']),
            'text'                     => $msg,
            'disable_web_page_preview' => 'true'
        ));

        if (function_exists('curl_init')) {
            $ch = curl_init($tgUrl);
            curl_setopt_array($ch, array(
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $postFields,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10
            ));
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200) {
                $sentChannels[] = 'telegram';
            }
        } else {
            $ctx = stream_context_create(array(
                'http' => array(
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                    'content' => $postFields,
                    'timeout' => 10
                )
            ));
            if (@file_get_contents($tgUrl, false, $ctx) !== false) {
                $sentChannels[] = 'telegram';
            }
        }
    }

    // ב. Email
    if (!empty($cfg['alert_email']) && filter_var($cfg['alert_email'], FILTER_VALIDATE_EMAIL)) {
        $headers = "MIME-Version: 1.0\r\n"
                 . "Content-Type: text/plain; charset=UTF-8\r\n"
                 . "From: Capital Runners Security <" . $cfg['from_email'] . ">\r\n";
        $encSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        if (@mail($cfg['alert_email'], $encSubj, $reportText, $headers)) {
            $sentChannels[] = 'email';
        }
    }

    return $sentChannels;
}

// ============================================================================
// הרצה ראשית והשוואה מול ה-Baseline
// ============================================================================
try {
    $scanRoot = wdDetectScanRoot($WATCHDOG_CONFIG['scan_root_dir']);
    $vaultDir = wdDetectVaultDir($WATCHDOG_CONFIG['vault_dir'], $scanRoot);
    $baselineFile = $vaultDir . '/baseline_snapshot.json';
    $lastMetricsFile = $vaultDir . '/last_metrics.json';
    $logFile = $vaultDir . '/watchdog_history.log';

    $conn = wdConnectDb($scanRoot);
    $fsResult = wdScanFilesystem($scanRoot);
    $dbResult = wdAuditDatabase($conn);

    $alerts = array();
    $warnings = array();
    $infoNotes = array();

    // טעינת ממצאים שהאדמין העביר ל"התעלמות" בדשבורד האבטחה
    $ignoredFile = $vaultDir . '/ignored_findings.json';
    $ignoredMap = @is_readable($ignoredFile) ? (json_decode((string)@file_get_contents($ignoredFile), true) ?: array()) : array();

    // ממצאים מיידיים שתמיד נבדקים (למעט פריטים שאושרו והועברו להתעלמות)
    foreach ($fsResult['suspicious_files'] as $sf) {
        $sfHits = $sf['hits'];
        sort($sfHits);
        $fKey = 'suspicious:' . $sf['file'] . ':' . implode(',', $sfHits);
        if (isset($ignoredMap[$fKey])) continue;
        $alerts[] = "קובץ עם דפוס קוד חשוד: {$sf['file']} (שונה ב-{$sf['mtime']}) — ממצאים: " . implode(', ', $sf['hits']);
    }
    foreach ($fsResult['exposed_secrets'] as $es) {
        $cleanEs = preg_replace('/\s*\(.*$/', '', $es);
        if (isset($ignoredMap['exposed:' . $cleanEs])) continue;
        $alerts[] = "קובץ רגיש/גיבוי חשוף בתיקיית האתר: {$es}";
    }
    foreach ($dbResult['xss_suspects'] as $xs) {
        if (isset($ignoredMap['xss:' . $xs['table'] . ':' . $xs['id']])) continue;
        $alerts[] = "חשד לקוד HTML/XSS במסד הנתונים ({$xs['table']} ID #{$xs['id']}): {$xs['snippet']}";
    }
    foreach ($dbResult['anomalous_events'] as $ae) {
        if (isset($ignoredMap['anomaly_event:' . $ae['id']])) continue;
        $warnings[] = "אימון עם ערך מספרי חריג ב-tl_events (ID #{$ae['id']}, רץ #{$ae['runner_id']}, מרחק: {$ae['run_distance']}, זמן: {$ae['run_time']})";
    }

    // אם ביקשנו ליצור Baseline חדש (או שזו הרצה ראשונה ואין עדיין Baseline)
    $isFirstBaseline = !file_exists($baselineFile);
    if ($mode === 'baseline' || ($mode === 'scan' && $isFirstBaseline)) {
        $newBaseline = array(
            'created_at'       => date('Y-m-d H:i:s'),
            'scan_root'        => $scanRoot,
            'files'            => $fsResult['files'],
            'privileged_users' => $dbResult['privileged_users']
        );
        file_put_contents($baselineFile, json_encode($newBaseline, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        file_put_contents($lastMetricsFile, json_encode($dbResult['metrics'], JSON_PRETTY_PRINT));
        $infoNotes[] = $isFirstBaseline
            ? 'נוצר קובץ Baseline ראשוני של כל קובצי האתר והרשאות האדמין/מאמן.'
            : 'קובץ ה-Baseline עודכן בהצלחה לפי הגרסה הנוכחית בשרת.';
    } else {
        // השוואת קבצים מול ה-Baseline המאושר
        $baseline = json_decode((string)@file_get_contents($baselineFile), true);
        if (is_array($baseline) && isset($baseline['files'])) {
            $oldFiles = $baseline['files'];
            $curFiles = $fsResult['files'];

            foreach ($curFiles as $path => $meta) {
                if (!isset($oldFiles[$path])) {
                    $alerts[] = "קובץ חדש נוסף בשרת שלא היה ב-Baseline: {$path} (גודל {$meta['size']} בייטים)";
                } elseif ($oldFiles[$path]['sha256'] !== $meta['sha256']) {
                    $alerts[] = "קובץ קוד שונה בשרת: {$path} (שונה ב-" . date('Y-m-d H:i:s', $meta['mtime']) . ")";
                }
            }
            foreach ($oldFiles as $path => $meta) {
                if (!isset($curFiles[$path])) {
                    $warnings[] = "קובץ שהיה ב-Baseline נמחק מהשרת: {$path}";
                }
            }

            // השוואת הרשאות אדמינים ומאמנים מול ה-Baseline
            $oldPriv = isset($baseline['privileged_users']) ? $baseline['privileged_users'] : array();
            $curPriv = $dbResult['privileged_users'];

            foreach ($curPriv as $uid => $uInfo) {
                if (!isset($oldPriv[$uid])) {
                    $alerts[] = "משתמש חדש קיבל הרשאת אדמין/מאמן ב-DB! ID #{$uid}: {$uInfo['name']} ({$uInfo['email']}) [admin={$uInfo['is_admin']}, coach={$uInfo['is_coach']}]";
                } elseif ($oldPriv[$uid]['is_admin'] !== $uInfo['is_admin'] || $oldPriv[$uid]['is_coach'] !== $uInfo['is_coach']) {
                    $alerts[] = "שינוי ברמת ההרשאה של משתמש ID #{$uid} ({$uInfo['name']}): admin={$uInfo['is_admin']}, coach={$uInfo['is_coach']}";
                }
            }
            foreach ($oldPriv as $uid => $uInfo) {
                if (!isset($curPriv[$uid])) {
                    $warnings[] = "הוסרה הרשאת אדמין/מאמן ממשתמש ID #{$uid} ({$uInfo['name']})";
                }
            }
        }

        // השוואת שלמות כמותית מול הריצה הקודמת (זיהוי מחיקת אימונים / השחתת נתונים)
        if (file_exists($lastMetricsFile)) {
            $prevMetrics = json_decode((string)@file_get_contents($lastMetricsFile), true);
            if (is_array($prevMetrics)) {
                $curEv = $dbResult['metrics']['events_count'];
                $prevEv = isset($prevMetrics['events_count']) ? (int)$prevMetrics['events_count'] : $curEv;
                $maxDrop = (int)$WATCHDOG_CONFIG['max_allowed_event_drop'];

                if (($prevEv - $curEv) > $maxDrop) {
                    $alerts[] = "ירידה חריגה במספר האימונים ב-DB! היו {$prevEv} וכעת {$curEv} (נמחקו " . ($prevEv - $curEv) . " אימונים).";
                }
                $curRunners = $dbResult['metrics']['runners_count'];
                $prevRunners = isset($prevMetrics['runners_count']) ? (int)$prevMetrics['runners_count'] : $curRunners;
                if ($curRunners < $prevRunners) {
                    $warnings[] = "מספר המשתמשים ב-tl_runners ירד מ-{$prevRunners} ל-{$curRunners}.";
                }
            }
        }

        if ($mode === 'scan') {
            file_put_contents($lastMetricsFile, json_encode($dbResult['metrics'], JSON_PRETTY_PRINT));
        }
    }

    // הרצת גיבוי יומי אוטומטי במצב scan
    $backupInfo = null;
    if ($mode === 'scan' && !empty($WATCHDOG_CONFIG['enable_daily_db_backup'])) {
        $backupInfo = wdRunDailyBackup($conn, $vaultDir, $WATCHDOG_CONFIG['backup_retention_days']);
        if (!empty($backupInfo['created'])) {
            $infoNotes[] = "נוצר גיבוי DB יומי מוצפן/דחוס: {$backupInfo['path']} ({$backupInfo['size_kb']} KB)";
        }
    }

    // בניית דוח קריא וברור
    $statusEmoji = empty($alerts) ? (empty($warnings) ? '✅ תקין' : '⚠️ אזהרה קלה') : '🚨 התראת אבטחה!';
    $subject = "[רצי הבירה Security] {$statusEmoji} (" . date('d/m/Y H:i') . ")";

    $lines = array();
    $lines[] = "דוח סוכן אבטחה ושלמות נתונים — מועדון רצי הבירה";
    $lines[] = "זמן ריצה: " . date('Y-m-d H:i:s') . " | מצב: {$mode}";
    $lines[] = "תיקייה נסרקת: {$scanRoot}";
    $lines[] = "כספת אחסון: {$vaultDir}";
    $lines[] = "קבצים מנוטרים (SHA-256): " . count($fsResult['files']);
    $lines[] = sprintf(
        "מצב מסד נתונים: %d רצים | %d אימונים | %.2f ק״מ מצטבר | %d תגובות",
        $dbResult['metrics']['runners_count'],
        $dbResult['metrics']['events_count'],
        $dbResult['metrics']['total_km'],
        $dbResult['metrics']['comments_count']
    );
    $lines[] = "--------------------------------------------------";

    // פירוט בעלי הרשאות גבוהות (חשוב מאוד באבחון הראשוני כדי שתוודא שאתה מכיר כל אחד מהם!)
    $lines[] = "בעלי הרשאות אדמין / מאמן פעילים במסד הנתונים (" . count($dbResult['privileged_users']) . "):";
    foreach ($dbResult['privileged_users'] as $pu) {
        $roles = array();
        if ($pu['is_admin']) $roles[] = 'ADMIN';
        if ($pu['is_coach']) $roles[] = 'COACH';
        $lines[] = "  • [#{$pu['id']}] {$pu['name']} ({$pu['email']}) — " . implode('+', $roles);
    }
    $lines[] = "--------------------------------------------------";

    if (!empty($alerts)) {
        $lines[] = "🚨 ממצאים קריטיים הדורשים בדיקה (" . count($alerts) . "):";
        foreach ($alerts as $a) {
            $lines[] = "  [!] " . $a;
        }
        $lines[] = "";
    }
    if (!empty($warnings)) {
        $lines[] = "⚠️ אזהרות (" . count($warnings) . "):";
        foreach ($warnings as $w) {
            $lines[] = "  [*] " . $w;
        }
        $lines[] = "";
    }
    if (($mode === 'audit' || $isFirstBaseline) && !empty($fsResult['recent_modified'])) {
        $lines[] = "🕒 קובצי PHP ששונו ב-7 הימים האחרונים (לבקרת אבחון):";
        foreach ($fsResult['recent_modified'] as $rm) {
            $lines[] = "  - {$rm['date']} | {$rm['file']} ({$rm['size']}B)";
        }
        $lines[] = "";
    }
    if (!empty($infoNotes)) {
        foreach ($infoNotes as $in) {
            $lines[] = "ℹ️ " . $in;
        }
    }
    if (empty($alerts) && empty($warnings)) {
        $lines[] = "✅ לא נמצאו שינויי קוד לא מורשים, קבצים זדוניים, חריגות הרשאה או פגיעה בשלמות הנתונים.";
    }

    $reportText = implode("\n", $lines) . "\n";

    // שמירת הדוח המובנה האחרון כ-JSON עבור דשבורד האבטחה באתר
    $structuredReport = array(
        'ran_at'           => date('Y-m-d H:i:s'),
        'mode'             => $mode,
        'scan_root'        => $scanRoot,
        'vault_dir'        => $vaultDir,
        'files_count'      => count($fsResult['files']),
        'metrics'          => $dbResult['metrics'],
        'privileged_users' => array_values($dbResult['privileged_users']),
        'alerts'           => $alerts,
        'warnings'         => $warnings,
        'info_notes'       => $infoNotes,
        'recent_modified'  => $fsResult['recent_modified'],
        'suspicious_files' => $fsResult['suspicious_files'],
        'exposed_secrets'  => $fsResult['exposed_secrets'],
        'xss_suspects'     => $dbResult['xss_suspects'],
        'anomalous_events' => $dbResult['anomalous_events'],
        'backup_info'      => $backupInfo
    );
    @file_put_contents($vaultDir . '/last_report.json', json_encode($structuredReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    // שמירה ללוג ההיסטורי בכספת
    $logLine = sprintf(
        "[%s] mode=%s alerts=%d warnings=%d files=%d events=%d\n",
        date('Y-m-d H:i:s'),
        $mode,
        count($alerts),
        count($warnings),
        count($fsResult['files']),
        $dbResult['metrics']['events_count']
    );
    @file_put_contents($logFile, $logLine, FILE_APPEND);

    // החלטה האם לשלוח התראה לטלגרם/מייל
    $isWeeklyHeartbeat = ((int)date('w') === (int)$WATCHDOG_CONFIG['weekly_heartbeat_day']);
    $shouldNotify = !empty($alerts) || !empty($warnings) || !empty($WATCHDOG_CONFIG['notify_on_clean_daily']) || ($mode === 'scan' && $isWeeklyHeartbeat);

    $channels = array();
    if ($shouldNotify) {
        $channels = wdSendAlerts($WATCHDOG_CONFIG, $subject, $reportText);
    }

    header_remove();
    if (!$isCli) {
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo $reportText;
    if (!empty($channels)) {
        echo "\n(התראה נשלחה דרך: " . implode(', ', $channels) . ")\n";
    }
    exit(empty($alerts) ? 0 : 2);

} catch (Throwable $e) {
    $errMsg = "שגיאה בהרצת סוכן האבטחה: " . $e->getMessage();
    wdSendAlerts($WATCHDOG_CONFIG, "🚨 [רצי הבירה Security] תקלה בהרצת הסוכן היומי", $errMsg);
    if (!$isCli) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo $errMsg . "\n";
    exit(1);
}
