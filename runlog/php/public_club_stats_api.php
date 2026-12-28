<?php
/**
 * Public Read-Only Club Live Stats & Weekly King Podium API
 * נתיב בשרת: runlog/php/public_club_stats_api.php
 *
 * מחזיר מדדים מצרפיים ציבוריים בלבד (ק"מ, אימונים, שעות) וטופ-3 שבועי בשם פרטי בלבד,
 * עם מטמון קובץ של 10 דקות למניעת עומס על מסד הנתונים.
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

// CORS בטוח לדומיין המועדון בלבד
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $orig = strtolower(trim((string)$_SERVER['HTTP_ORIGIN']));
    if (in_array($orig, array('https://cp-runners.com', 'https://www.cp-runners.com', 'http://cp-runners.com'), true)) {
        header('Access-Control-Allow-Origin: ' . $orig);
    }
}

$cacheFile = rtrim(sys_get_temp_dir(), '/\\') . '/cprunners_public_stats_v1.json';
$cacheTtlSec = 600; // 10 דקות

if (empty($_GET['nocache']) && @is_readable($cacheFile) && (time() - (int)@filemtime($cacheFile)) < $cacheTtlSec) {
    $cached = @file_get_contents($cacheFile);
    if (is_string($cached) && strlen($cached) > 20) {
        echo $cached;
        exit;
    }
}

if (file_exists(__DIR__ . '/db_secure_connect.php')) {
    require_once __DIR__ . '/db_secure_connect.php';
}
if (!function_exists('rlGetPdoConnection') && file_exists(__DIR__ . '/utils.php')) {
    require_once __DIR__ . '/utils.php';
}

function pcsFormatRunnerDisplayNames(array $topRows) {
    // חילוץ שם פרטי בלבד; אם לשני רצים בטופ-3 יש אותו שם פרטי, נוסיף אות ראשונה של שם המשפחה
    $parsed = array();
    $firstCounts = array();

    foreach ($topRows as $r) {
        $full = trim(preg_replace('/\s+/u', ' ', (string)$r['member_name']));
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

function pcsQueryPeriodTotals(PDO $conn, $whereDateSql, array $params = array()) {
    // סינון אימונים מבוטלים/מנוחה (10,11) וערכי שעות שגויים היסטוריים (> 24 שעות לאימון בודד)
    $sql = "
        SELECT
            COUNT(*) AS workouts_cnt,
            COALESCE(ROUND(SUM(
                CASE WHEN e.run_type_id = 14 THEN 0
                     ELSE (COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0))
                END
            )), 0) AS total_km,
            COALESCE(ROUND(SUM(
                CASE WHEN e.run_time > 0 AND e.run_time <= 86400 THEN e.run_time ELSE 0 END
            ) / 3600), 0) AS total_hours
        FROM tl_events e
        WHERE e.run_type_id NOT IN (10, 11)
          AND COALESCE(e.run_distance, 0) >= 0
          AND COALESCE(e.run_distance, 0) <= 250
          AND ($whereDateSql)
    ";
    $st = $conn->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return array(
        'km'       => $row ? (int)$row['total_km'] : 0,
        'workouts' => $row ? (int)$row['workouts_cnt'] : 0,
        'hours'    => $row ? (int)$row['total_hours'] : 0
    );
}

function pcsQueryWeekTop3(PDO $conn, $startDate, $endDate) {
    $sql = "
        SELECT
            r.id,
            r.member_name,
            COUNT(e.id) AS workouts_cnt,
            ROUND(SUM(COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0)), 1) AS total_km
        FROM tl_events e
        INNER JOIN tl_runners r ON r.id = e.runner_id
        WHERE DATE(e.run_date) >= :ws
          AND DATE(e.run_date) <= :we
          AND e.run_type_id NOT IN (10, 11, 14)
          AND COALESCE(e.run_distance, 0) >= 0
          AND COALESCE(e.run_distance, 0) <= 250
          AND COALESCE(r.m_show_profile, 1) = 1
          AND r.id <> 18600162
          AND LOWER(COALESCE(r.email, '')) <> 'security-bot@cp-runners.com'
        GROUP BY r.id, r.member_name
        HAVING total_km > 0
        ORDER BY total_km DESC, workouts_cnt DESC
        LIMIT 3
    ";
    $st = $conn->prepare($sql);
    $st->execute(array(':ws' => $startDate, ':we' => $endDate));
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

    // גבולות השבוע הנוכחי (ראשון עד שבת) והשבוע המלא הקודם
    $todayTs = strtotime(date('Y-m-d') . ' 12:00:00');
    $dow = (int)date('w', $todayTs); // 0 = Sunday
    $curSunTs = $todayTs - ($dow * 86400);
    $curSatTs = $curSunTs + (6 * 86400);

    $prevSunTs = $curSunTs - (7 * 86400);
    $prevSatTs = $curSunTs - 86400;

    $curStart = date('Y-m-d', $curSunTs);
    $curEnd   = date('Y-m-d', $curSatTs);
    $prevStart = date('Y-m-d', $prevSunTs);
    $prevEnd   = date('Y-m-d', $prevSatTs);

    // בתחילת ינואר (1-20 בינואר) נציג ב"שנתי" 12 חודשים אחרונים כדי שהמספר לא יתאפס ב-1 בינואר; בשאר השנה - מתחילת השנה
    $isEarlyJan = ((int)date('n') === 1 && (int)date('j') <= 20);
    if ($isEarlyJan) {
        $yearStart = date('Y-m-d', $todayTs - (365 * 86400));
        $yearLabel = '12 חודשים אחרונים';
    } else {
        $yearStart = date('Y') . '-01-01';
        $yearLabel = 'שנת ' . date('Y');
    }

    $totalsYear    = pcsQueryPeriodTotals($conn, "DATE(e.run_date) >= :ys", array(':ys' => $yearStart));
    $totalsAllTime = pcsQueryPeriodTotals($conn, "1=1");
    $totalsCurWeek = pcsQueryPeriodTotals($conn, "DATE(e.run_date) >= :ws AND DATE(e.run_date) <= :we", array(':ws' => $curStart, ':we' => $curEnd));

    $topCurWeek  = pcsQueryWeekTop3($conn, $curStart, $curEnd);
    $topPrevWeek = pcsQueryWeekTop3($conn, $prevStart, $prevEnd);

    // מתאמנים פעילים רשומים
    $activeRunners = (int)$conn->query("SELECT COUNT(*) FROM tl_runners WHERE COALESCE(m_show_profile, 1) = 1 AND id <> 18600162 AND LOWER(COALESCE(email, '')) <> 'security-bot@cp-runners.com'")->fetchColumn();

    // בחירת ברירת מחדל חכמה לפודיום: בתחילת שבוע (ראשון/שני) אם המוביל בשבוע החדש טרם עבר 35 ק"מ ויש פודיום מלא מהשבוע שעבר — נציג כברירת מחדל את אלופי השבוע החולף (ועם כפתור מעבר חי לשבוע הנוכחי)
    $curTopKm = (!empty($topCurWeek) && isset($topCurWeek[0]['km'])) ? (float)$topCurWeek[0]['km'] : 0.0;
    $defaultPodiumKey = ($curTopKm >= 35.0 || count($topPrevWeek) === 0) ? 'current_week' : 'previous_week';

    $response = array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data'   => array(
            'updated_at'     => date('Y-m-d H:i'),
            'active_runners' => $activeRunners,
            'year_label'     => $yearLabel,
            'totals'         => array(
                'year'     => $totalsYear,
                'week'     => $totalsCurWeek,
                'all_time' => $totalsAllTime
            ),
            'default_podium' => $defaultPodiumKey,
            'podium'         => array(
                'current_week'  => array(
                    'title'      => 'מלך השבוע בקילומטראז׳ — טופ 3',
                    'range_text' => 'השבוע הנוכחי • ' . pcsFormatHebRange($curStart, $curEnd),
                    'leaders'    => $topCurWeek
                ),
                'previous_week' => array(
                    'title'      => 'מלך השבוע בקילומטראז׳ — טופ 3',
                    'range_text' => 'סיכום השבוע החולף • ' . pcsFormatHebRange($prevStart, $prevEnd),
                    'leaders'    => $topPrevWeek
                )
            )
        )
    );

    $json = json_encode($response, JSON_UNESCAPED_UNICODE);
    if ($json !== false) {
        @file_put_contents($cacheFile, $json);
        echo $json;
    } else {
        echo '{"status":{"ecode":1,"emessage":"JSON encoding error"},"data":null}';
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => 'Stats unavailable'),
        'data'   => null
    ), JSON_UNESCAPED_UNICODE);
}
