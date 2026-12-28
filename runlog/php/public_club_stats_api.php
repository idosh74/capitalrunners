<?php
/**
 * Public Read-Only Club Live Stats & Weekly King Podium API (Fast Indexed v2)
 * נתיב מומלץ בשרת: runlog/php/public_club_stats_api.php (עובד גם משורש האתר)
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $orig = strtolower(trim((string)$_SERVER['HTTP_ORIGIN']));
    $allowedOrigins = array(
        'https://cp-runners.com',
        'https://www.cp-runners.com',
        'http://cp-runners.com',
        'http://www.cp-runners.com'
    );
    if (in_array($orig, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $orig);
    }
}

$cacheFile = rtrim(sys_get_temp_dir(), '/\\') . '/cprunners_public_stats_v2.json';
$cacheTtlSec = 600; // 10 דקות

if (empty($_GET['nocache']) && @is_readable($cacheFile) && (time() - (int)@filemtime($cacheFile)) < $cacheTtlSec) {
    $cached = @file_get_contents($cacheFile);
    if (is_string($cached) && strlen($cached) > 30) {
        echo $cached;
        exit;
    }
}

function pcsCleanUtf8($val) {
    if (is_array($val)) {
        $out = array();
        foreach ($val as $k => $v) {
            $out[$k] = pcsCleanUtf8($v);
        }
        return $out;
    }
    if (is_string($val)) {
        if (function_exists('mb_check_encoding') && @mb_check_encoding($val, 'UTF-8')) {
            return $val;
        }
        if (function_exists('iconv')) {
            $c = @iconv('WINDOWS-1255', 'UTF-8//IGNORE', $val);
            if ($c !== false && $c !== '') return $c;
            $u = @iconv('UTF-8', 'UTF-8//IGNORE', $val);
            if ($u !== false) return $u;
        }
    }
    return $val;
}

// איתור חיבור DB בין אם הקובץ יושב ב-runlog/php/ ובין אם בשורש האתר
$connectCandidates = array(
    __DIR__ . '/db_secure_connect.php',
    __DIR__ . '/runlog/php/db_secure_connect.php',
    dirname(__DIR__) . '/php/db_secure_connect.php'
);
foreach ($connectCandidates as $cc) {
    if (@is_file($cc) && @is_readable($cc)) {
        require_once $cc;
        break;
    }
}
if (!function_exists('rlGetPdoConnection')) {
    $utilsCandidates = array(
        __DIR__ . '/utils.php',
        __DIR__ . '/runlog/php/utils.php'
    );
    foreach ($utilsCandidates as $uc) {
        if (@is_file($uc) && @is_readable($uc)) {
            require_once $uc;
            break;
        }
    }
}

function pcsFormatRunnerDisplayNames(array $topRows) {
    $parsed = array();
    $firstCounts = array();

    foreach ($topRows as $r) {
        $rawName = pcsCleanUtf8((string)$r['member_name']);
        $full = trim(preg_replace('/\s+/u', ' ', $rawName));
        $parts = $full !== '' ? explode(' ', $full) : array('רץ');
        $first = $parts[0];
        $lastInitial = '';
        if (count($parts) > 1) {
            $lastWord = end($parts);
            $lastInitial = function_exists('mb_substr') ? mb_substr($lastWord, 0, 1, 'UTF-8') : substr($lastWord, 0, 1);
        }
        $firstCounts[$first] = isset($firstCounts[$first]) ? ($firstCounts[$first] + 1) : 1;
        $parsed[] = array(
            'first'        => $first,
            'last_initial' => $lastInitial,
            'km'           => round((float)$r['total_km'], 1),
            'workouts'     => (int)$r['workouts_cnt']
        );
    }

    $out = array();
    $rank = 1;
    foreach ($parsed as $p) {
        $displayName = $p['first'];
        if ($firstCounts[$p['first']] > 1 && $p['last_initial'] !== '') {
            $displayName .= ' ' . $p['last_initial'] . '.';
        }
        $out[] = array(
            'rank'     => $rank++,
            'name'     => $displayName,
            'km'       => $p['km'],
            'workouts' => $p['workouts']
        );
    }
    return $out;
}

function pcsQueryAllTotalsSinglePass(PDO $conn, $yearStartDt, $weekStartDt, $weekEndDt) {
    // סריקה יחידה במקום 3 סריקות נפרדות, ללא עטיפת DATE() כדי לאפשר שימוש מלא באינדקס
    $distExpr = "CASE WHEN e.run_type_id = 14 THEN 0 ELSE (COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0)) END";
    $timeExpr = "CASE WHEN e.run_time > 0 AND e.run_time <= 86400 THEN e.run_time ELSE 0 END";

    $sql = "
        SELECT
            COUNT(*) AS all_workouts,
            COALESCE(ROUND(SUM($distExpr)), 0) AS all_km,
            COALESCE(ROUND(SUM($timeExpr) / 3600), 0) AS all_hours,

            SUM(CASE WHEN e.run_date >= :ys THEN 1 ELSE 0 END) AS yr_workouts,
            COALESCE(ROUND(SUM(CASE WHEN e.run_date >= :ys2 THEN ($distExpr) ELSE 0 END)), 0) AS yr_km,
            COALESCE(ROUND(SUM(CASE WHEN e.run_date >= :ys3 THEN ($timeExpr) ELSE 0 END) / 3600), 0) AS yr_hours,

            SUM(CASE WHEN e.run_date >= :ws AND e.run_date <= :we THEN 1 ELSE 0 END) AS wk_workouts,
            COALESCE(ROUND(SUM(CASE WHEN e.run_date >= :ws2 AND e.run_date <= :we2 THEN ($distExpr) ELSE 0 END)), 0) AS wk_km,
            COALESCE(ROUND(SUM(CASE WHEN e.run_date >= :ws3 AND e.run_date <= :we3 THEN ($timeExpr) ELSE 0 END) / 3600), 0) AS wk_hours
        FROM tl_events e
        WHERE e.run_type_id NOT IN (10, 11)
          AND e.run_distance >= 0
          AND e.run_distance <= 250
    ";
    $st = $conn->prepare($sql);
    $st->execute(array(
        ':ys'  => $yearStartDt, ':ys2' => $yearStartDt, ':ys3' => $yearStartDt,
        ':ws'  => $weekStartDt, ':we'  => $weekEndDt,
        ':ws2' => $weekStartDt, ':we2' => $weekEndDt,
        ':ws3' => $weekStartDt, ':we3' => $weekEndDt
    ));
    $r = $st->fetch(PDO::FETCH_ASSOC);

    return array(
        'all_time' => array(
            'km'       => $r ? (int)$r['all_km'] : 0,
            'workouts' => $r ? (int)$r['all_workouts'] : 0,
            'hours'    => $r ? (int)$r['all_hours'] : 0
        ),
        'year' => array(
            'km'       => $r ? (int)$r['yr_km'] : 0,
            'workouts' => $r ? (int)$r['yr_workouts'] : 0,
            'hours'    => $r ? (int)$r['yr_hours'] : 0
        ),
        'week' => array(
            'km'       => $r ? (int)$r['wk_km'] : 0,
            'workouts' => $r ? (int)$r['wk_workouts'] : 0,
            'hours'    => $r ? (int)$r['wk_hours'] : 0
        )
    );
}

function pcsQueryWeekTop3Indexed(PDO $conn, $startDt, $endDt) {
    $sql = "
        SELECT
            r.id,
            r.member_name,
            COUNT(e.id) AS workouts_cnt,
            ROUND(SUM(COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0)), 1) AS total_km
        FROM tl_events e
        INNER JOIN tl_runners r ON r.id = e.runner_id
        WHERE e.run_date >= :ws
          AND e.run_date <= :we
          AND e.run_type_id NOT IN (10, 11, 14)
          AND e.run_distance >= 0
          AND e.run_distance <= 250
          AND COALESCE(r.m_show_profile, 1) = 1
          AND r.id <> 18600162
          AND LOWER(COALESCE(r.email, '')) <> 'security-bot@cp-runners.com'
        GROUP BY r.id, r.member_name
        HAVING total_km > 0
        ORDER BY total_km DESC, workouts_cnt DESC
        LIMIT 3
    ";
    $st = $conn->prepare($sql);
    $st->execute(array(':ws' => $startDt, ':we' => $endDt));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    return pcsFormatRunnerDisplayNames(is_array($rows) ? $rows : array());
}

function pcsFormatHebRange($startIso, $endIso) {
    $s = strtotime($startIso . ' 12:00:00');
    $e = strtotime($endIso . ' 12:00:00');
    if ($s === false || $e === false) return $startIso . ' – ' . $endIso;
    return date('d/m', $s) . ' – ' . date('d/m/Y', $e);
}

try {
    $conn = function_exists('rlGetPdoConnection') ? rlGetPdoConnection() : getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");

    $todayTs = strtotime(date('Y-m-d') . ' 12:00:00');
    $dow = (int)date('w', $todayTs); // 0 = Sunday
    $curSunTs = $todayTs - ($dow * 86400);
    $curSatTs = $curSunTs + (6 * 86400);

    $prevSunTs = $curSunTs - (7 * 86400);
    $prevSatTs = $curSunTs - 86400;

    $curStartIso  = date('Y-m-d', $curSunTs);
    $curEndIso    = date('Y-m-d', $curSatTs);
    $prevStartIso = date('Y-m-d', $prevSunTs);
    $prevEndIso   = date('Y-m-d', $prevSatTs);

    $isEarlyJan = ((int)date('n') === 1 && (int)date('j') <= 20);
    if ($isEarlyJan) {
        $yearStartIso = date('Y-m-d', $todayTs - (365 * 86400));
        $yearLabel = '12 חודשים אחרונים';
    } else {
        $yearStartIso = date('Y') . '-01-01';
        $yearLabel = 'שנת ' . date('Y');
    }

    $allTotals = pcsQueryAllTotalsSinglePass(
        $conn,
        $yearStartIso . ' 00:00:00',
        $curStartIso . ' 00:00:00',
        $curEndIso . ' 23:59:59'
    );

    $topCurWeek  = pcsQueryWeekTop3Indexed($conn, $curStartIso . ' 00:00:00', $curEndIso . ' 23:59:59');
    $topPrevWeek = pcsQueryWeekTop3Indexed($conn, $prevStartIso . ' 00:00:00', $prevEndIso . ' 23:59:59');

    $activeRunners = (int)$conn->query("SELECT COUNT(*) FROM tl_runners WHERE COALESCE(m_show_profile, 1) = 1 AND id <> 18600162 AND LOWER(COALESCE(email, '')) <> 'security-bot@cp-runners.com'")->fetchColumn();

    $curTopKm = (!empty($topCurWeek) && isset($topCurWeek[0]['km'])) ? (float)$topCurWeek[0]['km'] : 0.0;
    $defaultPodiumKey = ($curTopKm >= 35.0 || count($topPrevWeek) === 0) ? 'current_week' : 'previous_week';

    $response = pcsCleanUtf8(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data'   => array(
            'updated_at'     => date('Y-m-d H:i'),
            'active_runners' => $activeRunners,
            'year_label'     => $yearLabel,
            'totals'         => $allTotals,
            'default_podium' => $defaultPodiumKey,
            'podium'         => array(
                'current_week'  => array(
                    'title'      => 'מלך השבוע בקילומטראז׳ — טופ 3',
                    'range_text' => 'השבוע הנוכחי • ' . pcsFormatHebRange($curStartIso, $curEndIso),
                    'leaders'    => $topCurWeek
                ),
                'previous_week' => array(
                    'title'      => 'מלך השבוע בקילומטראז׳ — טופ 3',
                    'range_text' => 'סיכום השבוע החולף • ' . pcsFormatHebRange($prevStartIso, $prevEndIso),
                    'leaders'    => $topPrevWeek
                )
            )
        )
    ));

    $flags = JSON_UNESCAPED_UNICODE;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $json = json_encode($response, $flags);
    if ($json !== false) {
        @file_put_contents($cacheFile, $json);
        echo $json;
    } else {
        echo '{"status":{"ecode":1,"emessage":"JSON encoding error"},"data":null}';
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => 'DB stats error: ' . $e->getMessage()),
        'data'   => null
    ), JSON_UNESCAPED_UNICODE);
}
