<?php
/**
 * Public Read-Only Club Live Stats, Multi-Week Podium, Quarter Podium & Week-vs-Week Competition API (v3)
 * נתיב בשרת: runlog/php/public_club_stats_api.php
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

$cacheFile = rtrim(sys_get_temp_dir(), '/\\') . '/cprunners_public_stats_v3.json';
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

function pcsSubstr($str, $start, $len) {
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $len, 'UTF-8');
    }
    return substr($str, $start, $len);
}

/**
 * מציג תמיד שם פרטי + אות ראשונה של שם המשפחה (למשל "חיים כ.", "עידו ש.")
 * ואם יש בפודיום שני רצים עם אותו שם פרטי ואותה אות ראשונה של שם משפחה — מוסיף אות שנייה להבחנה.
 */
function pcsFormatRunnerDisplayNames(array $topRows) {
    $parsed = array();
    $shortCounts = array();

    foreach ($topRows as $r) {
        $rawName = pcsCleanUtf8((string)$r['member_name']);
        // הסרת גרשיים או סוגריים מיותרים וריווח אחיד
        $full = trim(preg_replace('/\s+/u', ' ', $rawName));
        $parts = $full !== '' ? explode(' ', $full) : array('רץ');
        $first = $parts[0];
        $lastInitial1 = '';
        $lastInitial2 = '';

        if (count($parts) > 1) {
            $lastWord = trim((string)end($parts));
            // דילוג על תווים שאינם אותיות בתחילת שם המשפחה אם יש
            $cleanLast = preg_replace('/^[^A-Za-z\x{0590}-\x{05FF}]+/u', '', $lastWord);
            if ($cleanLast === '') $cleanLast = $lastWord;
            if ($cleanLast !== '') {
                $lastInitial1 = pcsSubstr($cleanLast, 0, 1);
                $lastInitial2 = pcsSubstr($cleanLast, 0, 2);
            }
        }

        $shortLabel = ($lastInitial1 !== '') ? ($first . ' ' . $lastInitial1 . '.') : $first;
        $shortCounts[$shortLabel] = isset($shortCounts[$shortLabel]) ? ($shortCounts[$shortLabel] + 1) : 1;

        $parsed[] = array(
            'runner_id' => isset($r['id']) ? (int)$r['id'] : 0,
            'first'     => $first,
            'init1'     => $lastInitial1,
            'init2'     => $lastInitial2,
            'short'     => $shortLabel,
            'km'        => round((float)$r['total_km'], 1),
            'workouts'  => (int)$r['workouts_cnt']
        );
    }

    $out = array();
    $rank = 1;
    foreach ($parsed as $p) {
        $displayName = $p['short'];
        if ($shortCounts[$p['short']] > 1 && $p['init2'] !== '' && $p['init2'] !== $p['init1']) {
            $displayName = $p['first'] . ' ' . $p['init2'] . '.';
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

function pcsQueryAllTotalsSinglePass(PDO $conn, $yearStartDt, $quarterStartDt, $weekStartDt, $weekEndDt) {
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

            SUM(CASE WHEN e.run_date >= :qs THEN 1 ELSE 0 END) AS qt_workouts,
            COALESCE(ROUND(SUM(CASE WHEN e.run_date >= :qs2 THEN ($distExpr) ELSE 0 END)), 0) AS qt_km,
            COALESCE(ROUND(SUM(CASE WHEN e.run_date >= :qs3 THEN ($timeExpr) ELSE 0 END) / 3600), 0) AS qt_hours,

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
        ':ys'  => $yearStartDt,    ':ys2' => $yearStartDt,    ':ys3' => $yearStartDt,
        ':qs'  => $quarterStartDt, ':qs2' => $quarterStartDt, ':qs3' => $quarterStartDt,
        ':ws'  => $weekStartDt,    ':we'  => $weekEndDt,
        ':ws2' => $weekStartDt,    ':we2' => $weekEndDt,
        ':ws3' => $weekStartDt,    ':we3' => $weekEndDt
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
        'quarter' => array(
            'km'       => $r ? (int)$r['qt_km'] : 0,
            'workouts' => $r ? (int)$r['qt_workouts'] : 0,
            'hours'    => $r ? (int)$r['qt_hours'] : 0
        ),
        'week' => array(
            'km'       => $r ? (int)$r['wk_km'] : 0,
            'workouts' => $r ? (int)$r['wk_workouts'] : 0,
            'hours'    => $r ? (int)$r['wk_hours'] : 0
        )
    );
}

function pcsQueryPeriodTop3Indexed(PDO $conn, $startDt, $endDt) {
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

function pcsFormatHebRange($startIso, $endIso, $includeYear = true) {
    $s = strtotime($startIso . ' 12:00:00');
    $e = strtotime($endIso . ' 12:00:00');
    if ($s === false || $e === false) return $startIso . ' – ' . $endIso;
    return date('d/m', $s) . ' – ' . ($includeYear ? date('d/m/Y', $e) : date('d/m', $e));
}

/**
 * שליפה מהירה אחת של 12 השבועות האחרונים (לניווט אחורה בין שבועות + טאב "תחרות בין שבועות")
 */
function pcsBuildMultiWeeksHistory(PDO $conn, $curSunTs, $numWeeks = 12) {
    $oldestSunTs = $curSunTs - (($numWeeks - 1) * 7 * 86400);
    $curSatTs    = $curSunTs + (6 * 86400);

    $oldestStartDt = date('Y-m-d', $oldestSunTs) . ' 00:00:00';
    $curEndDt      = date('Y-m-d', $curSatTs) . ' 23:59:59';
    $oldestDateIso = date('Y-m-d', $oldestSunTs);

    // שאילתה יחידה מאונדקסת על 84 הימים האחרונים בלבד
    $sql = "
        SELECT
            FLOOR(DATEDIFF(e.run_date, :base_date) / 7) AS wk_idx,
            r.id,
            r.member_name,
            COUNT(e.id) AS workouts_cnt,
            SUM(CASE WHEN e.run_type_id = 14 THEN 0 ELSE (COALESCE(e.run_distance, 0) + COALESCE(e.warmup_distance, 0) + COALESCE(e.cooldown_distance, 0)) END) AS runner_km,
            SUM(CASE WHEN e.run_time > 0 AND e.run_time <= 86400 THEN e.run_time ELSE 0 END) AS runner_sec,
            COALESCE(r.m_show_profile, 1) AS show_prof,
            LOWER(COALESCE(r.email, '')) AS email_lc
        FROM tl_events e
        LEFT JOIN tl_runners r ON r.id = e.runner_id
        WHERE e.run_date >= :ws
          AND e.run_date <= :we
          AND e.run_type_id NOT IN (10, 11)
          AND e.run_distance >= 0
          AND e.run_distance <= 250
        GROUP BY wk_idx, r.id, r.member_name, show_prof, email_lc
    ";
    $st = $conn->prepare($sql);
    $st->execute(array(
        ':base_date' => $oldestDateIso,
        ':ws'        => $oldestStartDt,
        ':we'        => $curEndDt
    ));

    $buckets = array();
    for ($i = 0; $i < $numWeeks; $i++) {
        $buckets[$i] = array(
            'club_km'        => 0.0,
            'club_workouts'  => 0,
            'club_sec'       => 0,
            'active_runners' => 0,
            'runners'        => array()
        );
    }

    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $bIdx = (int)$row['wk_idx'];
        if ($bIdx < 0 || $bIdx >= $numWeeks) continue;

        $rid = (int)$row['id'];
        if ($rid === 18600162 || $row['email_lc'] === 'security-bot@cp-runners.com') {
            continue;
        }

        $rKm  = (float)$row['runner_km'];
        $rCnt = (int)$row['workouts_cnt'];
        $rSec = (int)$row['runner_sec'];

        $buckets[$bIdx]['club_km']       += $rKm;
        $buckets[$bIdx]['club_workouts'] += $rCnt;
        $buckets[$bIdx]['club_sec']      += $rSec;
        if ($rKm > 0 || $rCnt > 0) {
            $buckets[$bIdx]['active_runners']++;
        }

        if ((int)$row['show_prof'] === 1 && $rid > 0 && $rKm > 0) {
            $buckets[$bIdx]['runners'][] = array(
                'id'           => $rid,
                'member_name'  => (string)$row['member_name'],
                'total_km'     => $rKm,
                'workouts_cnt' => $rCnt
            );
        }
    }

    // סידור מהשבוע הנוכחי (offset 0) אחורה עד offset 11
    $weeksOut = array();
    for ($offset = 0; $offset < $numWeeks; $offset++) {
        $bIdx = ($numWeeks - 1) - $offset;
        $wSunTs = $curSunTs - ($offset * 7 * 86400);
        $wSatTs = $wSunTs + (6 * 86400);
        $wStartIso = date('Y-m-d', $wSunTs);
        $wEndIso   = date('Y-m-d', $wSatTs);

        $runnersList = $buckets[$bIdx]['runners'];
        usort($runnersList, function ($a, $b) {
            if (abs($b['total_km'] - $a['total_km']) > 0.001) {
                return ($b['total_km'] > $a['total_km']) ? 1 : -1;
            }
            return $b['workouts_cnt'] - $a['workouts_cnt'];
        });

        $top3Raw = array_slice($runnersList, 0, 3);
        $leaders = pcsFormatRunnerDisplayNames($top3Raw);

        if ($offset === 0) {
            $shortTitle = 'השבוע הנוכחי';
            $rangeLabel = 'השבוע הנוכחי • ' . pcsFormatHebRange($wStartIso, $wEndIso, true);
        } elseif ($offset === 1) {
            $shortTitle = 'השבוע החולף';
            $rangeLabel = 'סיכום השבוע החולף • ' . pcsFormatHebRange($wStartIso, $wEndIso, true);
        } else {
            $shortTitle = 'לפני ' . $offset . ' שבועות';
            $rangeLabel = 'לפני ' . $offset . ' שבועות • ' . pcsFormatHebRange($wStartIso, $wEndIso, true);
        }

        $weeksOut[] = array(
            'offset'         => $offset,
            'key'            => 'w_' . $offset,
            'start_date'     => $wStartIso,
            'end_date'       => $wEndIso,
            'short_label'    => $shortTitle,
            'dates_short'    => pcsFormatHebRange($wStartIso, $wEndIso, false),
            'range_text'     => $rangeLabel,
            'club_km'        => (int)round($buckets[$bIdx]['club_km']),
            'club_workouts'  => (int)$buckets[$bIdx]['club_workouts'],
            'club_hours'     => (int)round($buckets[$bIdx]['club_sec'] / 3600),
            'active_runners' => (int)$buckets[$bIdx]['active_runners'],
            'leaders'        => $leaders
        );
    }

    return $weeksOut;
}

try {
    $conn = function_exists('rlGetPdoConnection') ? rlGetPdoConnection() : getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");

    $todayTs = strtotime(date('Y-m-d') . ' 12:00:00');
    $dow = (int)date('w', $todayTs); // 0 = Sunday
    $curSunTs = $todayTs - ($dow * 86400);
    $curSatTs = $curSunTs + (6 * 86400);

    $curStartIso = date('Y-m-d', $curSunTs);
    $curEndIso   = date('Y-m-d', $curSatTs);

    // רבעון אחרון (90 ימים אחרונים)
    $quarterStartTs  = $todayTs - (89 * 86400);
    $quarterStartIso = date('Y-m-d', $quarterStartTs);
    $todayIso        = date('Y-m-d', $todayTs);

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
        $quarterStartIso . ' 00:00:00',
        $curStartIso . ' 00:00:00',
        $curEndIso . ' 23:59:59'
    );

    // היסטוריית 12 השבועות האחרונים (כולל פודיום לכל שבוע + נתוני תחרות בין שבועות)
    $weeksHistory = pcsBuildMultiWeeksHistory($conn, $curSunTs, 12);
    $curWeekObj   = isset($weeksHistory[0]) ? $weeksHistory[0] : array('range_text' => '', 'leaders' => array());
    $prevWeekObj  = isset($weeksHistory[1]) ? $weeksHistory[1] : array('range_text' => '', 'leaders' => array());

    // פודיום רבעון אחרון (90 יום)
    $topQuarter = pcsQueryPeriodTop3Indexed($conn, $quarterStartIso . ' 00:00:00', $todayIso . ' 23:59:59');

    $activeRunners = (int)$conn->query("SELECT COUNT(*) FROM tl_runners WHERE COALESCE(m_show_profile, 1) = 1 AND id <> 18600162 AND LOWER(COALESCE(email, '')) <> 'security-bot@cp-runners.com'")->fetchColumn();

    $curTopKm = (!empty($curWeekObj['leaders']) && isset($curWeekObj['leaders'][0]['km'])) ? (float)$curWeekObj['leaders'][0]['km'] : 0.0;
    $defaultWeekOffset = ($curTopKm >= 35.0 || empty($prevWeekObj['leaders'])) ? 0 : 1;
    $defaultPodiumKey  = ($defaultWeekOffset === 0) ? 'current_week' : 'previous_week';

    $response = pcsCleanUtf8(array(
        'status' => array('ecode' => 0, 'emessage' => ''),
        'data'   => array(
            'updated_at'          => date('Y-m-d H:i'),
            'active_runners'      => $activeRunners,
            'year_label'          => $yearLabel,
            'quarter_label'       => 'רבעון אחרון',
            'totals'              => $allTotals,
            'default_podium'      => $defaultPodiumKey,
            'default_week_offset' => $defaultWeekOffset,
            'weeks_history'       => $weeksHistory,
            'quarter_podium'      => array(
                'title'      => 'מלך הרבעון האחרון בקילומטראז׳ — טופ 3',
                'range_text' => 'רבעון אחרון (90 יום) • ' . pcsFormatHebRange($quarterStartIso, $todayIso, true),
                'leaders'    => $topQuarter
            ),
            // תאימות מלאה לאחור גם לגרסה הקודמת של הדף
            'podium'              => array(
                'current_week'  => array(
                    'title'      => 'מלך השבוע בקילומטראז׳ — טופ 3',
                    'range_text' => $curWeekObj['range_text'],
                    'leaders'    => $curWeekObj['leaders']
                ),
                'previous_week' => array(
                    'title'      => 'מלך השבוע בקילומטראז׳ — טופ 3',
                    'range_text' => $prevWeekObj['range_text'],
                    'leaders'    => $prevWeekObj['leaders']
                ),
                'quarter'       => array(
                    'title'      => 'מלך הרבעון האחרון בקילומטראז׳ — טופ 3',
                    'range_text' => 'רבעון אחרון (90 יום) • ' . pcsFormatHebRange($quarterStartIso, $todayIso, true),
                    'leaders'    => $topQuarter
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
