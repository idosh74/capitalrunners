<?php
require_once 'ajax_page_init.php';
if (file_exists(__DIR__ . '/db_secure_connect.php')) {
    require_once __DIR__ . '/db_secure_connect.php';
}

date_default_timezone_set('Asia/Jerusalem');

$loggedMemberId = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
$isAdmin = isset($memberAuthentication) && ((int)$memberAuthentication->isAdmin() === 1);

if ($loggedMemberId <= 0 || !$isAdmin) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => 'גישה מורשית למנהל מערכת בלבד.'),
        'data'   => null
    ));
    exit;
}

function sdDetectScanRoot() {
    return realpath(dirname(__DIR__));
}

function sdDetectVaultDir($scanRoot) {
    $candidates = array(
        dirname(dirname($scanRoot)) . '/.runlog_watchdog_vault',
        dirname($scanRoot) . '/.runlog_watchdog_vault',
        $scanRoot . '/php/.runlog_watchdog_vault'
    );
    // אם כבר נוצרה תיקיית כספת ע"י ה-Cron — נשתמש בה
    foreach ($candidates as $c) {
        if (is_dir($c) && (file_exists($c . '/baseline_snapshot.json') || file_exists($c . '/watchdog_history.log'))) {
            return realpath($c) ?: $c;
        }
    }
    $parent2 = dirname(dirname($scanRoot));
    $parent1 = dirname($scanRoot);
    $target = @is_writable($parent2) ? ($parent2 . '/.runlog_watchdog_vault') : (@is_writable($parent1) ? ($parent1 . '/.runlog_watchdog_vault') : ($scanRoot . '/php/.runlog_watchdog_vault'));
    if (!is_dir($target)) {
        @mkdir($target, 0700, true);
    }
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
    return realpath($target) ?: $target;
}

function sdScanFilesystem($rootDir) {
    $monitoredExts = array('php', 'phtml', 'phar', 'inc', 'js', 'css', 'htaccess', 'sh', 'py');
    $dangerousPublicNames = array('.env', '.git', 'db_secret.php', 'runlog_db_secret.php', 'dump.sql', 'backup.sql');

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

    $activeDbPass = '';
    if (function_exists('rlLoadDbConfig')) {
        try {
            $cfg = rlLoadDbConfig();
            if (!empty($cfg['pass']) && strlen($cfg['pass']) >= 6) {
                $activeDbPass = (string)$cfg['pass'];
            }
        } catch (Exception $e) {}
    }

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
            $exposedSecrets[] = $relPath . ' (קובץ גיבוי/SQL בתיקייה ציבורית)';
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

        if (in_array($ext, array('php', 'phtml', 'phar', 'htaccess'), true) && ($now - $mtime) <= (7 * 86400)) {
            $recentModified[] = array(
                'file' => $relPath,
                'date' => date('Y-m-d H:i:s', $mtime),
                'size' => $size
            );
        }

        if (
            in_array($ext, array('php', 'phtml', 'phar', 'inc'), true)
            && !in_array($baseName, array('security_watchdog.php', 'security_dashboard_api.php'), true)
            && $size <= 2 * 1024 * 1024
        ) {
            $content = @file_get_contents($fullPath);
            if ($content !== false) {
                $hits = array();
                foreach ($malwarePatterns as $pName => $regex) {
                    if (preg_match($regex, $content)) {
                        $hits[] = $pName;
                    }
                }
                if ($activeDbPass !== '' && strpos($content, $activeDbPass) !== false) {
                    $hits[] = 'hardcoded_db_password_in_webroot';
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

    usort($recentModified, function ($a, $b) {
        return strcmp($b['date'], $a['date']);
    });
    ksort($filesMap);

    return array(
        'files'            => $filesMap,
        'suspicious_files' => $suspiciousFiles,
        'exposed_secrets'  => $exposedSecrets,
        'recent_modified'  => $recentModified
    );
}

function sdAuditDatabase(PDO $conn) {
    $stPriv = $conn->query("
        SELECT id, member_name, email,
               COALESCE(m_is_admin, 0) AS is_admin,
               COALESCE(m_is_coach, 0) AS is_coach,
               COALESCE(m_show_profile, 0) AS active_runner
        FROM tl_runners
        WHERE COALESCE(m_is_admin, 0) = 1 OR COALESCE(m_is_coach, 0) = 1
        ORDER BY COALESCE(m_is_admin, 0) DESC, id ASC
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

    // בדיקת חיבור קובץ הסוד החיצוני
    $secretLocation = 'fallback_config_php';
    $secretCheckPaths = array(
        dirname(dirname(dirname(dirname(__DIR__)))) . '/runlog_db_secret.php',
        dirname(dirname(dirname(__DIR__))) . '/runlog_db_secret.php',
        dirname(dirname(__DIR__)) . '/runlog_db_secret.php'
    );
    foreach ($secretCheckPaths as $sp) {
        if (@is_file($sp)) {
            $secretLocation = 'external_protected';
            break;
        }
    }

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
        'anomalous_events' => $anomalousEvents,
        'secret_status'    => $secretLocation
    );
}

function sdCreateDbBackup(PDO $conn, $vaultDir) {
    $backupDir = $vaultDir . '/db_backups';
    if (!is_dir($backupDir)) {
        @mkdir($backupDir, 0700, true);
    }
    $fname = 'runlog_backup_' . date('Y-m-d_His') . '.sql.gz';
    $fullPath = $backupDir . '/' . $fname;
    $gz = @gzopen($fullPath, 'wb9');
    if (!$gz) {
        throw new Exception('לא ניתן ליצור קובץ גיבוי בתיקיית ה-Vault.');
    }

    gzwrite($gz, "-- Capital Runners Security Dashboard Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    $tables = array();
    $stTbl = $conn->query("SHOW TABLES");
    while ($r = $stTbl->fetch(PDO::FETCH_NUM)) {
        $tables[] = $r[0];
    }
    foreach ($tables as $tbl) {
        $safeTbl = '`' . str_replace('`', '``', $tbl) . '`';
        $stCreate = $conn->query("SHOW CREATE TABLE $safeTbl")->fetch(PDO::FETCH_NUM);
        if (!empty($stCreate[1])) {
            gzwrite($gz, "DROP TABLE IF EXISTS $safeTbl;\n" . $stCreate[1] . ";\n\n");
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

    return array(
        'filename' => $fname,
        'size_kb'  => round(filesize($fullPath) / 1024, 1),
        'date'     => date('Y-m-d H:i:s')
    );
}

function sdListBackups($vaultDir) {
    $backupDir = $vaultDir . '/db_backups';
    $list = array();
    if (!is_dir($backupDir)) return $list;
    foreach (glob($backupDir . '/runlog_backup_*.sql.gz') ?: array() as $f) {
        $list[] = array(
            'filename' => basename($f),
            'size_kb'  => round(filesize($f) / 1024, 1),
            'date'     => date('Y-m-d H:i:s', filemtime($f)),
            'mtime'    => (int)filemtime($f)
        );
    }
    usort($list, function ($a, $b) {
        return $b['mtime'] <=> $a['mtime'];
    });
    return $list;
}

function sdReadHistoryLog($vaultDir, $limit = 25) {
    $logFile = $vaultDir . '/watchdog_history.log';
    if (!is_readable($logFile)) return array();
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) return array();
    $lines = array_slice($lines, -$limit);
    return array_reverse($lines);
}

try {
    $conn = function_exists('rlGetPdoConnection') ? rlGetPdoConnection() : getConnection();
    $scanRoot = sdDetectScanRoot();
    $vaultDir = sdDetectVaultDir($scanRoot);
    $baselineFile = $vaultDir . '/baseline_snapshot.json';
    $lastMetricsFile = $vaultDir . '/last_metrics.json';
    $logFile = $vaultDir . '/watchdog_history.log';

    $action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'run_audit';

    // הורדת קובץ גיבוי שמור למחשב האישי של האדמין
    if ($action === 'download_backup') {
        $reqFile = isset($_GET['file']) ? basename((string)$_GET['file']) : '';
        if (!preg_match('/^runlog_backup_[0-9_\-]+\.sql\.gz$/', $reqFile)) {
            throw new Exception('שם קובץ גיבוי לא תקין.');
        }
        $full = $vaultDir . '/db_backups/' . $reqFile;
        if (!is_file($full) || !is_readable($full)) {
            throw new Exception('קובץ הגיבוי לא נמצא.');
        }
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . $reqFile . '"');
        header('Content-Length: ' . filesize($full));
        header('Cache-Control: no-store, no-cache');
        readfile($full);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

    // יצירת גיבוי DB מיידי בלחיצת כפתור
    if ($action === 'create_backup') {
        $bk = sdCreateDbBackup($conn, $vaultDir);
        @file_put_contents($logFile, sprintf("[%s] mode=manual_backup admin_id=%d file=%s\n", date('Y-m-d H:i:s'), $loggedMemberId, $bk['filename']), FILE_APPEND);
        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data'   => array('backup' => $bk, 'backups' => sdListBackups($vaultDir))
        ));
        exit;
    }

    // סריקה חיה או אישור ועדכון Baseline
    $fsResult = sdScanFilesystem($scanRoot);
    $dbResult = sdAuditDatabase($conn);

    if ($action === 'approve_baseline') {
        $newBaseline = array(
            'created_at'       => date('Y-m-d H:i:s'),
            'approved_by_id'   => $loggedMemberId,
            'scan_root'        => $scanRoot,
            'files'            => $fsResult['files'],
            'privileged_users' => $dbResult['privileged_users']
        );
        file_put_contents($baselineFile, json_encode($newBaseline, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        file_put_contents($lastMetricsFile, json_encode($dbResult['metrics'], JSON_PRETTY_PRINT));
        @file_put_contents($logFile, sprintf("[%s] mode=web_baseline_approved admin_id=%d files=%d events=%d\n", date('Y-m-d H:i:s'), $loggedMemberId, count($fsResult['files']), $dbResult['metrics']['events_count']), FILE_APPEND);
    }

    $hasBaseline = is_readable($baselineFile);
    $baselineCreatedAt = null;
    $fileChanges = array(
        'added'    => array(),
        'modified' => array(),
        'deleted'  => array()
    );
    $privilegeDiffs = array();
    $metricsDiffs = array();

    if ($hasBaseline) {
        $baseline = json_decode((string)@file_get_contents($baselineFile), true);
        if (is_array($baseline)) {
            $baselineCreatedAt = isset($baseline['created_at']) ? $baseline['created_at'] : null;
            $oldFiles = isset($baseline['files']) ? $baseline['files'] : array();
            $curFiles = $fsResult['files'];

            foreach ($curFiles as $path => $meta) {
                if (!isset($oldFiles[$path])) {
                    $fileChanges['added'][] = array('file' => $path, 'size' => $meta['size'], 'date' => date('Y-m-d H:i:s', $meta['mtime']));
                } elseif ($oldFiles[$path]['sha256'] !== $meta['sha256']) {
                    $fileChanges['modified'][] = array('file' => $path, 'size' => $meta['size'], 'date' => date('Y-m-d H:i:s', $meta['mtime']));
                }
            }
            foreach ($oldFiles as $path => $meta) {
                if (!isset($curFiles[$path])) {
                    $fileChanges['deleted'][] = array('file' => $path);
                }
            }

            $oldPriv = isset($baseline['privileged_users']) ? $baseline['privileged_users'] : array();
            foreach ($dbResult['privileged_users'] as $uid => $uInfo) {
                if (!isset($oldPriv[$uid])) {
                    $privilegeDiffs[] = "נוסף בעל הרשאה חדש שלא היה ב-Baseline: #{$uid} {$uInfo['name']} ({$uInfo['email']})";
                } elseif ((int)$oldPriv[$uid]['is_admin'] !== (int)$uInfo['is_admin'] || (int)$oldPriv[$uid]['is_coach'] !== (int)$uInfo['is_coach']) {
                    $privilegeDiffs[] = "שונתה רמת הרשאה למשתמש #{$uid} {$uInfo['name']}";
                }
            }
        }
    }

    if (is_readable($lastMetricsFile)) {
        $prevM = json_decode((string)@file_get_contents($lastMetricsFile), true);
        if (is_array($prevM)) {
            $diffEv = $dbResult['metrics']['events_count'] - (int)$prevM['events_count'];
            if ($diffEv < -3) {
                $metricsDiffs[] = 'ירידה חריגה של ' . abs($diffEv) . ' אימונים מאז הבדיקה הקודמת!';
            }
        }
    }

    $lastCronReport = null;
    if (is_readable($vaultDir . '/last_report.json')) {
        $lastCronReport = json_decode((string)@file_get_contents($vaultDir . '/last_report.json'), true);
    }

    $criticalCount = count($fsResult['suspicious_files'])
                   + count($fsResult['exposed_secrets'])
                   + count($dbResult['xss_suspects'])
                   + count($fileChanges['added'])
                   + count($fileChanges['modified'])
                   + count($privilegeDiffs)
                   + count($metricsDiffs);

    $warningCount = count($fileChanges['deleted']) + count($dbResult['anomalous_events']) + ($hasBaseline ? 0 : 1);

    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data'   => array(
            'checked_at'          => date('Y-m-d H:i:s'),
            'overall_state'       => $criticalCount > 0 ? 'critical' : ($warningCount > 0 ? 'warning' : 'healthy'),
            'critical_count'      => $criticalCount,
            'warning_count'       => $warningCount,
            'has_baseline'        => $hasBaseline,
            'baseline_created_at' => $baselineCreatedAt,
            'vault_outside_web'   => (strpos($vaultDir, $scanRoot) === false),
            'secret_status'       => $dbResult['secret_status'],
            'files_monitored'     => count($fsResult['files']),
            'metrics'             => $dbResult['metrics'],
            'privileged_users'    => array_values($dbResult['privileged_users']),
            'privilege_diffs'     => $privilegeDiffs,
            'metrics_diffs'       => $metricsDiffs,
            'file_changes'        => $fileChanges,
            'suspicious_files'    => $fsResult['suspicious_files'],
            'exposed_secrets'     => $fsResult['exposed_secrets'],
            'xss_suspects'        => $dbResult['xss_suspects'],
            'anomalous_events'    => $dbResult['anomalous_events'],
            'recent_modified'     => array_slice($fsResult['recent_modified'], 0, 25),
            'backups'             => sdListBackups($vaultDir),
            'history_log'         => sdReadHistoryLog($vaultDir, 20),
            'last_cron_report'    => $lastCronReport
        )
    ));
} catch (Exception $e) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => $e->getMessage()),
        'data'   => null
    ));
}
