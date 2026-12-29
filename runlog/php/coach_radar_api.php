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

function crGetAuthContext($conn) {
    global $memberAuthentication;
    $runnerId = 0;
    $isCoach = false;
    $isAdmin = false;

    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        if (method_exists($memberAuthentication, 'getMemberId')) {
            $runnerId = (int)$memberAuthentication->getMemberId();
        }
        if (method_exists($memberAuthentication, 'isCoach')) {
            $isCoach = ((int)$memberAuthentication->isCoach() === 1);
        }
        if (method_exists($memberAuthentication, 'isAdmin')) {
            $isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
        }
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

    if ($runnerId > 0 && !$isCoach && !$isAdmin) {
        try {
            $cols = crGetTableColumns($conn, 'tl_runners');
            $selParts = array('id');
            foreach (array('is_coach', 'coach', 'm_is_coach', 'is_admin', 'admin', 'm_is_admin') as $c) {
                if (isset($cols[$c])) $selParts[] = "`$c`";
            }
            if (count($selParts) > 1) {
                $st = $conn->prepare("SELECT " . implode(',', $selParts) . " FROM tl_runners WHERE id = :id LIMIT 1");
                $st->execute(array(':id' => $runnerId));
                $r = $st->fetch(PDO::FETCH_ASSOC);
                if ($r) {
                    foreach (array('is_coach', 'coach', 'm_is_coach') as $cc) {
                        if (!empty($r[$cc])) $isCoach = true;
                    }
                    foreach (array('is_admin', 'admin', 'm_is_admin') as $ac) {
                        if (!empty($r[$ac])) $isAdmin = true;
                    }
                }
            }
        } catch (Exception $e) {}
    }

    return array(
        'runner_id' => $runnerId,
        'is_coach'  => $isCoach,
        'is_admin'  => $isAdmin
    );
}

function crTableExists($conn, $tableName) {
    try {
        $st = $conn->query("SHOW TABLES LIKE " . $conn->quote($tableName));
        return ($st && $st->fetchColumn() !== false);
    } catch (Exception $e) {
        return false;
    }
}

function crGetTableColumns($conn, $tableName) {
    $map = array();
    try {
        $st = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tableName) . "`");
        if ($st) {
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $map[$r['Field']] = $r;
            }
        }
    } catch (Exception $e) {}
    return $map;
}

function crPickColumn($colsMap, $candidates, $default = '') {
    foreach ($candidates as $c) {
        if (isset($colsMap[$c])) return $c;
    }
    return $default;
}

function crEnsureDashboardRaceTables($conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_dashboard_goals (
        runner_id INT NOT NULL PRIMARY KEY,
        weekly_km_goal DECIMAL(6,1) NOT NULL DEFAULT 80.0,
        target_pace_sec INT NOT NULL DEFAULT 270,
        target_race_id INT NULL,
        target_race_name VARCHAR(255) NOT NULL DEFAULT '',
        target_race_date DATE NULL,
        target_race_distance DECIMAL(6,3) NOT NULL DEFAULT 42.195,
        coach_race_plan TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_secondary_races (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        runner_id INT NOT NULL,
        race_name VARCHAR(255) NOT NULL,
        race_date DATE NULL,
        race_distance DECIMAL(6,3) NOT NULL DEFAULT 21.097,
        target_pace_sec INT NOT NULL DEFAULT 0,
        coach_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sec_runner (runner_id, race_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_coach_groups (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(120) NOT NULL,
        group_color VARCHAR(24) NOT NULL DEFAULT '#6d28d9',
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_coach_group_members (
        group_id INT NOT NULL,
        runner_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (group_id, runner_id),
        INDEX idx_cgm_runner (runner_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_training_plans (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        plan_name VARCHAR(180) NOT NULL,
        description TEXT NULL,
        plan_color VARCHAR(24) NOT NULL DEFAULT '#6d28d9',
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        target_race_id INT NULL,
        target_race_name VARCHAR(255) NOT NULL DEFAULT '',
        target_race_date DATE NULL,
        target_race_distance DECIMAL(6,3) NOT NULL DEFAULT 42.195,
        coach_race_plan TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_by INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_training_plan_races (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        plan_id INT NOT NULL,
        race_name VARCHAR(255) NOT NULL,
        race_date DATE NULL,
        race_distance DECIMAL(6,3) NOT NULL DEFAULT 21.097,
        coach_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tpr_plan (plan_id, race_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_runner_plan_assignments (
        runner_id INT NOT NULL PRIMARY KEY,
        plan_id INT NOT NULL,
        assigned_by INT NOT NULL DEFAULT 0,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_rpa_plan (plan_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function crLoadTrainingPlansData($conn) {
    $plans = array();
    $assignByRunner = array();
    try {
        $stP = $conn->query("SELECT id, plan_name, COALESCE(plan_color, '#6d28d9') AS plan_color, start_date, end_date, target_race_name, DATE_FORMAT(target_race_date, '%Y-%m-%d') AS target_race_date, is_active FROM tl_training_plans WHERE is_active = 1 ORDER BY start_date DESC, id DESC");
        while ($stP && ($p = $stP->fetch(PDO::FETCH_ASSOC))) {
            $pid = (int)$p['id'];
            $plans[$pid] = array(
                'id'               => $pid,
                'plan_name'        => trim((string)$p['plan_name']),
                'plan_color'       => $p['plan_color'],
                'start_date'       => $p['start_date'],
                'end_date'         => $p['end_date'],
                'target_race_name' => (string)$p['target_race_name'],
                'target_race_date' => ($p['target_race_date'] && $p['target_race_date'] !== '0000-00-00') ? $p['target_race_date'] : ''
            );
        }
        $stA = $conn->query("SELECT a.runner_id, a.plan_id, p.plan_name, COALESCE(p.plan_color, '#6d28d9') AS plan_color FROM tl_runner_plan_assignments a INNER JOIN tl_training_plans p ON p.id = a.plan_id");
        while ($stA && ($a = $stA->fetch(PDO::FETCH_ASSOC))) {
            $assignByRunner[(int)$a['runner_id']] = array(
                'plan_id'    => (int)$a['plan_id'],
                'plan_name'  => (string)$a['plan_name'],
                'plan_color' => (string)$a['plan_color']
            );
        }
    } catch (Exception $e) {}
    return array('plans' => array_values($plans), 'by_runner' => $assignByRunner);
}

function crLoadCoachGroups($conn) {
    $groups = array();
    $byRunner = array();
    if (!crTableExists($conn, 'tl_coach_groups') || !crTableExists($conn, 'tl_coach_group_members')) {
        return array('groups' => array(), 'by_runner' => array());
    }
    try {
        $stG = $conn->query("SELECT id, group_name, COALESCE(group_color, '#6d28d9') AS group_color FROM tl_coach_groups ORDER BY group_name ASC, id ASC");
        while ($stG && ($g = $stG->fetch(PDO::FETCH_ASSOC))) {
            $gid = (int)$g['id'];
            if ($gid <= 0) continue;
            $groups[$gid] = array(
                'id'          => $gid,
                'group_name'  => trim((string)$g['group_name']),
                'group_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string)$g['group_color']) ? (string)$g['group_color'] : '#6d28d9',
                'runner_ids'  => array()
            );
        }
        if (!empty($groups)) {
            $stM = $conn->query("SELECT group_id, runner_id FROM tl_coach_group_members");
            while ($stM && ($m = $stM->fetch(PDO::FETCH_ASSOC))) {
                $gid = (int)$m['group_id'];
                $rid = (int)$m['runner_id'];
                if (isset($groups[$gid]) && $rid > 0) {
                    $groups[$gid]['runner_ids'][] = $rid;
                    if (!isset($byRunner[$rid])) $byRunner[$rid] = array();
                    $byRunner[$rid][] = $gid;
                }
            }
        }
    } catch (Exception $e) {}

    return array(
        'groups'    => array_values($groups),
        'by_runner' => $byRunner
    );
}

function crFormatPaceStr($secPerKm) {
    $sec = (int)round($secPerKm);
    if ($sec <= 0) return '';
    $m = (int)floor($sec / 60);
    $s = $sec % 60;
    return $m . ':' . ($s < 10 ? '0' : '') . $s;
}

function crFormatSecondsToHMS($sec) {
    if (!$sec || $sec <= 0) return '';
    $sec = (int)round($sec);
    $h = (int)floor($sec / 3600);
    $m = (int)floor(($sec % 3600) / 60);
    $s = $sec % 60;
    if ($h > 0) {
        return str_pad((string)$h, 2, '0', STR_PAD_LEFT) . ':' .
               str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ':' .
               str_pad((string)$s, 2, '0', STR_PAD_LEFT);
    }
    return str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ':' .
           str_pad((string)$s, 2, '0', STR_PAD_LEFT);
}

function crParsePaceToSec($val) {
    if (is_numeric($val)) {
        $n = (float)$val;
        return ($n >= 120 && $n <= 900) ? (int)round($n) : 0;
    }
    $str = trim((string)$val);
    if (preg_match('/^(\d{1,2}):([0-5]\d)$/', $str, $m)) {
        $sec = ((int)$m[1] * 60) + (int)$m[2];
        return ($sec >= 120 && $sec <= 900) ? $sec : 0;
    }
    return 0;
}

function crResolveWeekBounds($weekOffset = 0) {
    $weekOffset = max(-26, min(4, (int)$weekOffset));
    $todayTs = strtotime(date('Y-m-d') . ' 12:00:00');
    $dow = (int)date('w', $todayTs);
    $sundayTs = $todayTs - ($dow * 86400) + ($weekOffset * 7 * 86400);
    $saturdayTs = $sundayTs + (6 * 86400);

    return array(
        'start_date' => date('Y-m-d', $sundayTs),
        'end_date'   => date('Y-m-d', $saturdayTs),
        'label_heb'  => date('d/m', $sundayTs) . ' – ' . date('d/m/Y', $saturdayTs),
        'offset'     => $weekOffset
    );
}

function crQualityRunTypeFallbackLabel($rtypeId) {
    $labels = array(
        2 => 'ריצת קצב בינוני',
        3 => 'הפוגות',
        4 => 'ריצת קצב',
        5 => 'אימון עליות',
        6 => 'ריצה ארוכה',
        7 => 'פארטלק',
        8 => 'תחרות'
    );
    return isset($labels[(int)$rtypeId]) ? $labels[(int)$rtypeId] : 'אימון איכות';
}

function crLoadOfficialFutureRaces($conn) {
    $racesList = array();
    try {
        $st = $conn->query("
            SELECT tl_races.id,
                   CONCAT(tl_races.race_name, COALESCE(CONCAT(' - ', tl_race_type.type), '')) AS race_name,
                   DATE(tl_races.race_date) AS race_date
            FROM tl_races
            LEFT JOIN tl_race_type ON tl_races.type_id = tl_race_type.id
            WHERE DATE(tl_races.race_date) >= CURDATE()
            ORDER BY tl_races.race_date ASC
            LIMIT 100
        ");
        if ($st) $racesList = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e1) {
        try {
            $st = $conn->query("
                SELECT id, race_name, DATE(race_date) AS race_date
                FROM tl_races
                WHERE DATE(race_date) >= CURDATE()
                ORDER BY race_date ASC
                LIMIT 80
            ");
            if ($st) $racesList = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {}
    }
    return $racesList;
}

function crLoadGoalsMap($conn, $todayMid) {
    $goalsByRunner = array();
    $candidateTables = array('tl_runner_dashboard_goals', 'tl_runner_goals', 'tl_dashboard_goals', 'tl_goals');
    foreach ($candidateTables as $tbl) {
        if (!crTableExists($conn, $tbl)) continue;
        $cols = crGetTableColumns($conn, $tbl);
        $ridCol = crPickColumn($cols, array('runner_id', 'member_id', 'user_id'));
        if ($ridCol === '') continue;

        $wkCol       = crPickColumn($cols, array('weekly_km_goal', 'weekly_goal_km', 'weekly_km'));
        $paceSecCol  = crPickColumn($cols, array('target_pace_sec', 'goal_pace_sec'));
        $paceStrCol  = crPickColumn($cols, array('target_pace', 'target_pace_str', 'goal_pace'));
        $raceIdCol   = crPickColumn($cols, array('target_race_id', 'race_id'));
        $raceNameCol = crPickColumn($cols, array('target_race_name', 'race_name'));
        $raceDateCol = crPickColumn($cols, array('target_race_date', 'race_date'));
        $raceDistCol = crPickColumn($cols, array('target_race_distance', 'race_distance'));
        $planCol     = crPickColumn($cols, array('coach_race_plan', 'race_plan', 'coach_notes'));

        try {
            $st = $conn->query("SELECT * FROM `$tbl`");
            while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
                $rid = (int)$row[$ridCol];
                if ($rid <= 0) continue;

                $wkGoal = ($wkCol !== '' && isset($row[$wkCol]) && (float)$row[$wkCol] > 0) ? round((float)$row[$wkCol], 1) : 0;
                $pSec = 0;
                if ($paceSecCol !== '' && !empty($row[$paceSecCol])) {
                    $pSec = crParsePaceToSec($row[$paceSecCol]);
                }
                if ($pSec <= 0 && $paceStrCol !== '' && !empty($row[$paceStrCol])) {
                    $pSec = crParsePaceToSec($row[$paceStrCol]);
                }

                $rName = ($raceNameCol !== '' && !empty($row[$raceNameCol])) ? trim((string)$row[$raceNameCol]) : '';
                $rDate = ($raceDateCol !== '' && !empty($row[$raceDateCol])) ? substr(trim((string)$row[$raceDateCol]), 0, 10) : '';
                if ($rDate === '0000-00-00') $rDate = '';
                $rDist = ($raceDistCol !== '' && isset($row[$raceDistCol]) && (float)$row[$raceDistCol] > 0) ? (float)$row[$raceDistCol] : 42.195;
                $rId   = ($raceIdCol !== '' && !empty($row[$raceIdCol])) ? (int)$row[$raceIdCol] : 0;
                $plan  = ($planCol !== '' && isset($row[$planCol])) ? trim((string)$row[$planCol]) : '';

                $daysUntil = null;
                if ($rDate !== '') {
                    $dTs = strtotime($rDate . ' 00:00:00');
                    if ($dTs !== false) {
                        $daysUntil = (int)round(($dTs - $todayMid) / 86400);
                    }
                }

                $goalsByRunner[$rid] = array(
                    'weekly_km_goal'       => $wkGoal,
                    'target_pace_sec'      => $pSec,
                    'target_pace_str'      => $pSec > 0 ? crFormatPaceStr($pSec) : '',
                    'target_time_str'      => ($pSec > 0 && $rDist > 0) ? crFormatSecondsToHMS($pSec * $rDist) : '',
                    'target_race_id'       => $rId,
                    'target_race_name'     => $rName,
                    'target_race_date'     => $rDate,
                    'target_race_distance' => $rDist,
                    'target_race_days'     => $daysUntil,
                    'coach_race_plan'      => $plan
                );
            }
            break;
        } catch (Exception $e) {}
    }
    return $goalsByRunner;
}

function crLoadSecondaryRacesMap($conn, $todayMid) {
    $map = array();
    if (!crTableExists($conn, 'tl_runner_secondary_races')) {
        return $map;
    }
    try {
        $st = $conn->query("
            SELECT id, runner_id, race_name, DATE_FORMAT(race_date, '%Y-%m-%d') AS race_date,
                   race_distance, target_pace_sec, COALESCE(coach_notes, '') AS coach_notes
            FROM tl_runner_secondary_races
            ORDER BY (race_date IS NULL) ASC, race_date ASC, id ASC
        ");
        while ($st && ($r = $st->fetch(PDO::FETCH_ASSOC))) {
            $rid = (int)$r['runner_id'];
            if ($rid <= 0) continue;
            $rDate = !empty($r['race_date']) && $r['race_date'] !== '0000-00-00' ? (string)$r['race_date'] : '';
            $daysUntil = null;
            if ($rDate !== '') {
                $dTs = strtotime($rDate . ' 00:00:00');
                if ($dTs !== false) {
                    $daysUntil = (int)round(($dTs - $todayMid) / 86400);
                }
            }
            $dist = (float)$r['race_distance'];
            $pSec = (int)$r['target_pace_sec'];
            $isUpcoming = ($daysUntil === null || $daysUntil >= 0);

            if (!isset($map[$rid])) {
                $map[$rid] = array();
            }
            $map[$rid][] = array(
                'id'              => (int)$r['id'],
                'race_name'       => trim((string)$r['race_name']),
                'race_date'       => $rDate,
                'days_until'      => $daysUntil,
                'is_upcoming'     => $isUpcoming,
                'race_distance'   => $dist,
                'target_pace_sec' => $pSec,
                'target_pace_str' => $pSec > 0 ? crFormatPaceStr($pSec) : '',
                'target_time_str' => ($pSec > 0 && $dist > 0) ? crFormatSecondsToHMS($pSec * $dist) : '',
                'coach_notes'     => trim((string)$r['coach_notes'])
            );
        }
    } catch (Exception $e) {}
    return $map;
}

function crLoadLastEventCoachCommentStatus($conn, $eventIds, $loggedCoachId) {
    $statusMap = array();
    $cleanIds = array();
    foreach ($eventIds as $eid) {
        $iv = (int)$eid;
        if ($iv > 0) $cleanIds[$iv] = $iv;
    }
    if (empty($cleanIds)) return $statusMap;

    $commentTables = array('tl_event_comments', 'tl_comments');
    $chosenTable = '';
    foreach ($commentTables as $ct) {
        if (crTableExists($conn, $ct)) {
            $chosenTable = $ct;
            break;
        }
    }
    if ($chosenTable === '') return $statusMap;

    $cCols = crGetTableColumns($conn, $chosenTable);
    $rCols = crGetTableColumns($conn, 'tl_runners');

    $evIdCol = crPickColumn($cCols, array('event_id'));
    $authorCol = crPickColumn($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
    $textCol = crPickColumn($cCols, array('comment', 'comment_text', 'body', 'notes'));
    $tsCol = crPickColumn($cCols, array('timestamp', 'created_at', 'comment_date', 'date_created', 'date'));
    $isCoachCommentCol = crPickColumn($cCols, array('is_coach'));
    $idCol = crPickColumn($cCols, array('id', 'comment_id'), $evIdCol);

    if ($evIdCol === '' || $authorCol === '') return $statusMap;

    $runnerCoachCol = crPickColumn($rCols, array('is_coach', 'coach', 'm_is_coach'));
    $runnerAdminCol = crPickColumn($rCols, array('is_admin', 'admin', 'm_is_admin'));

    $coachCondParts = array();
    if ($isCoachCommentCol !== '') $coachCondParts[] = "c.`$isCoachCommentCol` = 1";
    if ($runnerCoachCol !== '') $coachCondParts[] = "rc.`$runnerCoachCol` = 1";
    if ($runnerAdminCol !== '') $coachCondParts[] = "rc.`$runnerAdminCol` = 1";

    if (empty($coachCondParts)) {
        $coachWhere = "c.`$authorCol` <> e.runner_id";
    } else {
        $coachWhere = '(' . implode(' OR ', $coachCondParts) . ') AND c.`' . $authorCol . '` <> e.runner_id';
    }

    $inList = implode(',', $cleanIds);
    $commentSelect = ($textCol !== '') ? "c.`$textCol` AS comment_txt" : "'' AS comment_txt";
    $dateExpr = ($tsCol !== '') ? "COALESCE(c.`$tsCol`, e.run_date)" : "e.run_date";

    $sql = "
        SELECT
            c.`$evIdCol` AS event_id,
            c.`$authorCol` AS author_id,
            rc.member_name AS coach_name,
            $commentSelect,
            $dateExpr AS comm_dt
        FROM `$chosenTable` c
        INNER JOIN tl_events e ON e.id = c.`$evIdCol`
        LEFT JOIN tl_runners rc ON rc.id = c.`$authorCol`
        WHERE c.`$evIdCol` IN ($inList)
          AND ($coachWhere OR c.`$authorCol` = " . (int)$loggedCoachId . ")
          AND c.`$authorCol` <> e.runner_id
        ORDER BY $dateExpr DESC, c.`$idCol` DESC
    ";

    try {
        $st = $conn->query($sql);
        while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
            $eid = (int)$row['event_id'];
            $aid = (int)$row['author_id'];
            $snippet = trim(preg_replace('/\s+/', ' ', strip_tags((string)$row['comment_txt'])));
            if (mb_strlen($snippet, 'UTF-8') > 70) {
                $snippet = mb_substr($snippet, 0, 69, 'UTF-8') . '…';
            }
            if (!isset($statusMap[$eid])) {
                $statusMap[$eid] = array(
                    'any_coach_commented' => true,
                    'my_coach_commented'  => ($aid === (int)$loggedCoachId),
                    'coach_name'          => !empty($row['coach_name']) ? (string)$row['coach_name'] : 'מאמן',
                    'snippet'             => $snippet,
                    'my_snippet'          => ($aid === (int)$loggedCoachId) ? $snippet : ''
                );
            } else {
                if ($aid === (int)$loggedCoachId && !$statusMap[$eid]['my_coach_commented']) {
                    $statusMap[$eid]['my_coach_commented'] = true;
                    $statusMap[$eid]['my_snippet'] = $snippet;
                }
            }
        }
    } catch (Exception $e) {}

    return $statusMap;
}

function crLoadLastCoachCommentsMap($conn) {
    $map = array();
    $commentTables = array('tl_event_comments', 'tl_comments');
    $chosenTable = '';
    foreach ($commentTables as $ct) {
        if (crTableExists($conn, $ct)) {
            $chosenTable = $ct;
            break;
        }
    }
    if ($chosenTable === '') return $map;

    $cCols = crGetTableColumns($conn, $chosenTable);
    $rCols = crGetTableColumns($conn, 'tl_runners');

    $evIdCol = crPickColumn($cCols, array('event_id'));
    $authorCol = crPickColumn($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
    $textCol = crPickColumn($cCols, array('comment', 'comment_text', 'body', 'notes'));
    $tsCol = crPickColumn($cCols, array('timestamp', 'created_at', 'comment_date', 'date_created', 'date'));
    $isCoachCommentCol = crPickColumn($cCols, array('is_coach'));

    if ($evIdCol === '' || $authorCol === '') return $map;

    $runnerCoachCol = crPickColumn($rCols, array('is_coach', 'coach', 'm_is_coach'));
    $runnerAdminCol = crPickColumn($rCols, array('is_admin', 'admin', 'm_is_admin'));

    $coachCondParts = array();
    if ($isCoachCommentCol !== '') $coachCondParts[] = "c.`$isCoachCommentCol` = 1";
    if ($runnerCoachCol !== '') $coachCondParts[] = "rc.`$runnerCoachCol` = 1";
    if ($runnerAdminCol !== '') $coachCondParts[] = "rc.`$runnerAdminCol` = 1";

    if (empty($coachCondParts)) {
        $coachWhere = "c.`$authorCol` <> e.runner_id";
    } else {
        $coachWhere = '(' . implode(' OR ', $coachCondParts) . ') AND c.`' . $authorCol . '` <> e.runner_id';
    }

    $dateExpr = ($tsCol !== '') ? "COALESCE(c.`$tsCol`, e.run_date)" : "e.run_date";
    $commentSelect = ($textCol !== '') ? "c.`$textCol` AS comment_txt" : "'' AS comment_txt";
    $idCol = crPickColumn($cCols, array('id', 'comment_id'), $evIdCol);

    $sql = "
        SELECT
            e.runner_id,
            $dateExpr AS comm_dt,
            $commentSelect,
            rc.member_name AS coach_name,
            e.id AS event_id
        FROM `$chosenTable` c
        INNER JOIN tl_events e ON e.id = c.`$evIdCol`
        LEFT JOIN tl_runners rc ON rc.id = c.`$authorCol`
        WHERE $coachWhere
          AND e.run_date >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)
        ORDER BY $dateExpr DESC, c.`$idCol` DESC
    ";

    try {
        $st = $conn->query($sql);
        while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
            $rid = (int)$row['runner_id'];
            if ($rid <= 0 || isset($map[$rid])) continue;
            $dtRaw = substr(trim((string)$row['comm_dt']), 0, 10);
            $snippet = trim(preg_replace('/\s+/', ' ', strip_tags((string)$row['comment_txt'])));
            if (mb_strlen($snippet, 'UTF-8') > 75) {
                $snippet = mb_substr($snippet, 0, 74, 'UTF-8') . '…';
            }
            $map[$rid] = array(
                'last_comment_date' => $dtRaw,
                'coach_name'        => !empty($row['coach_name']) ? (string)$row['coach_name'] : 'מאמן',
                'comment_snippet'   => $snippet,
                'event_id'          => (int)$row['event_id']
            );
        }
    } catch (Exception $e) {}

    return $map;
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

    $auth = crGetAuthContext($conn);
    if ($auth['runner_id'] <= 0 || (!$auth['is_coach'] && !$auth['is_admin'])) {
        http_response_code(403);
        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => 'הגישה למכ״ם הקבוצה מורשית למאמנים ולמנהלים בלבד.'),
            'data'   => null
        ));
        exit;
    }

    crEnsureDashboardRaceTables($conn);
    $action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'load';

    // 1. שמירת / עדכון מרוץ מטרה + תוכנית מרוץ והערת מאמן (מסונכרן ישירות לדשבורד האישי של המתאמן!)
    if ($action === 'save_target_race_plan') {
        $targetRunnerId = isset($_POST['runner_id']) ? (int)$_POST['runner_id'] : 0;
        if ($targetRunnerId <= 0) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'מזהה מתאמן לא תקין.'), 'data' => null));
            exit;
        }
        $raceName = isset($_POST['target_race_name']) ? trim((string)$_POST['target_race_name']) : '';
        if ($raceName === '') {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא לבחור או להקליד את שם מרוץ המטרה.'), 'data' => null));
            exit;
        }
        $raceId = !empty($_POST['target_race_id']) ? (int)$_POST['target_race_id'] : null;
        $raceDate = !empty($_POST['target_race_date']) ? trim((string)$_POST['target_race_date']) : null;
        if ($raceDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raceDate)) {
            $raceDate = null;
        }
        $raceDist = isset($_POST['target_race_distance']) ? (float)$_POST['target_race_distance'] : 42.195;
        if ($raceDist <= 0) $raceDist = 42.195;

        $paceInput = isset($_POST['target_pace']) ? trim((string)$_POST['target_pace']) : '';
        $parsedPaceSec = ($paceInput !== '') ? crParsePaceToSec($paceInput) : 0;
        $coachPlan = isset($_POST['coach_race_plan']) ? trim((string)$_POST['coach_race_plan']) : '';

        // נשמור על יעד הק"מ השבועי וקצב המטרה הקיימים של המתאמן אם כבר קיימת שורה בדשבורד שלו
        $stExist = $conn->prepare("SELECT weekly_km_goal, target_pace_sec FROM tl_runner_dashboard_goals WHERE runner_id = :rid LIMIT 1");
        $stExist->execute(array(':rid' => $targetRunnerId));
        $existRow = $stExist->fetch(PDO::FETCH_ASSOC);

        $weeklyKmToKeep = ($existRow && (float)$existRow['weekly_km_goal'] > 0) ? (float)$existRow['weekly_km_goal'] : 80.0;
        $paceSecToSave = ($parsedPaceSec > 0) ? $parsedPaceSec : (($existRow && (int)$existRow['target_pace_sec'] > 0) ? (int)$existRow['target_pace_sec'] : 270);

        $stUpsert = $conn->prepare("
            INSERT INTO tl_runner_dashboard_goals
                (runner_id, weekly_km_goal, target_pace_sec, target_race_id, target_race_name, target_race_date, target_race_distance, coach_race_plan)
            VALUES
                (:rid, :wkm, :psec, :race_id, :rname, :rdate, :rdist, :plan)
            ON DUPLICATE KEY UPDATE
                target_pace_sec = VALUES(target_pace_sec),
                target_race_id = VALUES(target_race_id),
                target_race_name = VALUES(target_race_name),
                target_race_date = VALUES(target_race_date),
                target_race_distance = VALUES(target_race_distance),
                coach_race_plan = VALUES(coach_race_plan)
        ");
        $stUpsert->execute(array(
            ':rid'     => $targetRunnerId,
            ':wkm'     => $weeklyKmToKeep,
            ':psec'    => $paceSecToSave,
            ':race_id' => $raceId,
            ':rname'   => $raceName,
            ':rdate'   => $raceDate,
            ':rdist'   => $raceDist,
            ':plan'    => $coachPlan
        ));

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array('saved' => true, 'runner_id' => $targetRunnerId)
        ));
        exit;
    }

    // 1ב. ניקוי מרוץ מטרה למתאמן (ללא מחיקת יעד הק"מ השבועי שלו)
    if ($action === 'clear_target_race') {
        $targetRunnerId = isset($_POST['runner_id']) ? (int)$_POST['runner_id'] : 0;
        if ($targetRunnerId > 0) {
            $stClr = $conn->prepare("
                UPDATE tl_runner_dashboard_goals
                SET target_race_id = NULL, target_race_name = '', target_race_date = NULL, coach_race_plan = ''
                WHERE runner_id = :rid
            ");
            $stClr->execute(array(':rid' => $targetRunnerId));
        }
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('cleared' => true)));
        exit;
    }

    // 2. הוספת או עדכון מרוץ/תחרות קרובה + דגשי מאמן (מופיע ישירות תחת "מרוצי ביניים ויעדים נוספים" בדשבורד המתאמן!)
    if ($action === 'save_secondary_race') {
        $secRaceId = isset($_POST['sec_race_id']) ? (int)$_POST['sec_race_id'] : 0;
        $targetRunnerId = isset($_POST['runner_id']) ? (int)$_POST['runner_id'] : 0;
        $raceName = isset($_POST['race_name']) ? trim((string)$_POST['race_name']) : '';

        if ($targetRunnerId <= 0 || $raceName === '') {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא לבחור מתאמן ולהזין את שם המרוץ.'), 'data' => null));
            exit;
        }
        $raceDate = !empty($_POST['race_date']) ? trim((string)$_POST['race_date']) : null;
        if ($raceDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raceDate)) {
            $raceDate = null;
        }
        $raceDist = isset($_POST['race_distance']) ? (float)$_POST['race_distance'] : 21.097;
        if ($raceDist <= 0) $raceDist = 21.097;

        $paceInput = isset($_POST['target_pace']) ? trim((string)$_POST['target_pace']) : '';
        $paceSec = ($paceInput !== '') ? crParsePaceToSec($paceInput) : 0;
        $coachNotes = isset($_POST['coach_notes']) ? trim((string)$_POST['coach_notes']) : '';

        if ($secRaceId > 0) {
            $stUpd = $conn->prepare("
                UPDATE tl_runner_secondary_races
                SET race_name = :rname,
                    race_date = :rdate,
                    race_distance = :rdist,
                    target_pace_sec = :psec,
                    coach_notes = :cnotes
                WHERE id = :id AND runner_id = :rid
            ");
            $stUpd->execute(array(
                ':rname'  => $raceName,
                ':rdate'  => $raceDate,
                ':rdist'  => $raceDist,
                ':psec'   => $paceSec,
                ':cnotes' => $coachNotes,
                ':id'     => $secRaceId,
                ':rid'    => $targetRunnerId
            ));
        } else {
            $stIns = $conn->prepare("
                INSERT INTO tl_runner_secondary_races (runner_id, race_name, race_date, race_distance, target_pace_sec, coach_notes)
                VALUES (:rid, :rname, :rdate, :rdist, :psec, :cnotes)
            ");
            $stIns->execute(array(
                ':rid'    => $targetRunnerId,
                ':rname'  => $raceName,
                ':rdate'  => $raceDate,
                ':rdist'  => $raceDist,
                ':psec'   => $paceSec,
                ':cnotes' => $coachNotes
            ));
            $secRaceId = (int)$conn->lastInsertId();
        }

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array('saved' => true, 'sec_race_id' => $secRaceId)
        ));
        exit;
    }

    // 2ב. מחיקת מרוץ ביניים/תחרות קרובה
    if ($action === 'delete_secondary_race') {
        $secRaceId = isset($_POST['sec_race_id']) ? (int)$_POST['sec_race_id'] : 0;
        if ($secRaceId > 0) {
            $stDel = $conn->prepare("DELETE FROM tl_runner_secondary_races WHERE id = :id");
            $stDel->execute(array(':id' => $secRaceId));
        }
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('deleted' => true)));
        exit;
    }

    // 2ג. יצירת / עדכון קבוצת מתאמנים מותאמת למאמן (מהסימון בטבלה או מחלונית ניהול הקבוצות)
    if ($action === 'save_coach_group') {
        $groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        $mode = isset($_POST['mode']) ? trim((string)$_POST['mode']) : 'replace'; // 'replace' | 'append'
        $groupName = isset($_POST['group_name']) ? trim((string)$_POST['group_name']) : '';
        $groupColor = isset($_POST['group_color']) ? trim((string)$_POST['group_color']) : '#6d28d9';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $groupColor)) {
            $groupColor = '#6d28d9';
        }

        $rawIds = isset($_POST['runner_ids']) ? (string)$_POST['runner_ids'] : '';
        $runnerIds = array();
        foreach (explode(',', $rawIds) as $part) {
            $iv = (int)trim($part);
            if ($iv > 0) $runnerIds[$iv] = $iv;
        }

        if ($groupId <= 0 && $groupName === '') {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא להזין שם לקבוצה החדשה.'), 'data' => null));
            exit;
        }
        $nameLen = function_exists('mb_strlen') ? mb_strlen($groupName, 'UTF-8') : strlen($groupName);
        if ($nameLen > 100) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'שם הקבוצה ארוך מדי (עד 100 תווים).'), 'data' => null));
            exit;
        }

        if ($groupId > 0) {
            if ($groupName !== '') {
                $stUpdG = $conn->prepare("UPDATE tl_coach_groups SET group_name = :gn, group_color = :gc WHERE id = :gid");
                $stUpdG->execute(array(':gn' => $groupName, ':gc' => $groupColor, ':gid' => $groupId));
            }
            if ($mode === 'replace') {
                $stClrM = $conn->prepare("DELETE FROM tl_coach_group_members WHERE group_id = :gid");
                $stClrM->execute(array(':gid' => $groupId));
            }
        } else {
            $stInsG = $conn->prepare("INSERT INTO tl_coach_groups (group_name, group_color, created_by) VALUES (:gn, :gc, :cb)");
            $stInsG->execute(array(':gn' => $groupName, ':gc' => $groupColor, ':cb' => $auth['runner_id']));
            $groupId = (int)$conn->lastInsertId();
        }

        if ($groupId > 0 && !empty($runnerIds)) {
            $stInsM = $conn->prepare("INSERT IGNORE INTO tl_coach_group_members (group_id, runner_id) VALUES (:gid, :rid)");
            foreach ($runnerIds as $ridVal) {
                $stInsM->execute(array(':gid' => $groupId, ':rid' => $ridVal));
            }
        }

        $reloaded = crLoadCoachGroups($conn);
        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'saved_group_id' => $groupId,
                'coach_groups'   => $reloaded['groups']
            )
        ));
        exit;
    }

    // 2ד. הסרת מתאמן/ים מקבוצה מותאמת
    if ($action === 'remove_from_coach_group') {
        $groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        $rawIds = isset($_POST['runner_ids']) ? (string)$_POST['runner_ids'] : '';
        if ($groupId > 0 && $rawIds !== '') {
            $stRem = $conn->prepare("DELETE FROM tl_coach_group_members WHERE group_id = :gid AND runner_id = :rid");
            foreach (explode(',', $rawIds) as $part) {
                $iv = (int)trim($part);
                if ($iv > 0) {
                    $stRem->execute(array(':gid' => $groupId, ':rid' => $iv));
                }
            }
        }
        $reloaded = crLoadCoachGroups($conn);
        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array('coach_groups' => $reloaded['groups'])
        ));
        exit;
    }

    // 2ה. מחיקת קבוצת מאמן שלמה
    if ($action === 'delete_coach_group') {
        $groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
        if ($groupId > 0) {
            $conn->prepare("DELETE FROM tl_coach_group_members WHERE group_id = :gid")->execute(array(':gid' => $groupId));
            $conn->prepare("DELETE FROM tl_coach_groups WHERE id = :gid")->execute(array(':gid' => $groupId));
        }
        $reloaded = crLoadCoachGroups($conn);
        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array('coach_groups' => $reloaded['groups'])
        ));
        exit;
    }

    // 2ו. פעולה מרוכזת בלחיצה אחת לכל חברי קבוצה / מתאמנים מסומנים (שיוך לתוכנית אימון / שליחת תוכנית מרוץ והערה / הוספת תחרות ביניים)
    if ($action === 'bulk_group_action') {
        $subAction = isset($_POST['sub_action']) ? trim((string)$_POST['sub_action']) : '';
        $rawIds = isset($_POST['runner_ids']) ? trim((string)$_POST['runner_ids']) : '';
        $runnerIds = array();
        foreach (explode(',', $rawIds) as $part) {
            $iv = (int)trim($part);
            if ($iv > 0) $runnerIds[$iv] = $iv;
        }
        if (empty($runnerIds)) {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'לא נבחרו מתאמנים לעדכון המרוכז.'), 'data' => null));
            exit;
        }

        // א) שיוך מרוכז לתוכנית אימון אחת (מחליף תוכנית קודמת אוטומטית ומסנכרן את מרוצי התוכנית לדשבורד!)
        if ($subAction === 'assign_training_plan') {
            $planId = isset($_POST['plan_id']) ? (int)$_POST['plan_id'] : 0;
            $syncRaces = !isset($_POST['sync_races']) || ((int)$_POST['sync_races'] === 1);

            if ($planId <= 0) {
                $stDel = $conn->prepare("DELETE FROM tl_runner_plan_assignments WHERE runner_id = :rid");
                foreach ($runnerIds as $ridVal) {
                    $stDel->execute(array(':rid' => $ridVal));
                }
                echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('updated_count' => count($runnerIds))));
                exit;
            }

            $stP = $conn->prepare("SELECT * FROM tl_training_plans WHERE id = :pid LIMIT 1");
            $stP->execute(array(':pid' => $planId));
            $planRow = $stP->fetch(PDO::FETCH_ASSOC);
            if (!$planRow) {
                echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'תוכנית האימון שנבחרה לא נמצאה.'), 'data' => null));
                exit;
            }
            $stIr = $conn->prepare("SELECT * FROM tl_training_plan_races WHERE plan_id = :pid");
            $stIr->execute(array(':pid' => $planId));
            $intermRaces = $stIr->fetchAll(PDO::FETCH_ASSOC);

            $stAssign = $conn->prepare("
                INSERT INTO tl_runner_plan_assignments (runner_id, plan_id, assigned_by)
                VALUES (:rid, :pid, :by)
                ON DUPLICATE KEY UPDATE plan_id = VALUES(plan_id), assigned_by = VALUES(assigned_by), assigned_at = NOW()
            ");

            $stExGoal = $conn->prepare("SELECT weekly_km_goal, target_pace_sec, target_race_name, coach_race_plan FROM tl_runner_dashboard_goals WHERE runner_id = :rid LIMIT 1");
            $stUpGoal = $conn->prepare("
                INSERT INTO tl_runner_dashboard_goals
                    (runner_id, weekly_km_goal, target_pace_sec, target_race_id, target_race_name, target_race_date, target_race_distance, coach_race_plan)
                VALUES
                    (:rid, :wkm, :psec, :tid, :tname, :tdate, :tdist, :cplan)
                ON DUPLICATE KEY UPDATE
                    target_race_id = VALUES(target_race_id),
                    target_race_name = VALUES(target_race_name),
                    target_race_date = VALUES(target_race_date),
                    target_race_distance = VALUES(target_race_distance),
                    coach_race_plan = VALUES(coach_race_plan)
            ");
            $stChkSec = $conn->prepare("SELECT id FROM tl_runner_secondary_races WHERE runner_id = :rid AND race_name = :rn AND COALESCE(race_date, '') = COALESCE(:rd, '') LIMIT 1");
            $stInsSec = $conn->prepare("INSERT INTO tl_runner_secondary_races (runner_id, race_name, race_date, race_distance, target_pace_sec, coach_notes) VALUES (:rid, :rn, :rd, :dist, 0, :cn)");

            foreach ($runnerIds as $ridVal) {
                $stAssign->execute(array(':rid' => $ridVal, ':pid' => $planId, ':by' => $auth['runner_id']));
                if ($syncRaces) {
                    $tName = trim((string)$planRow['target_race_name']);
                    $cPlan = trim((string)$planRow['coach_race_plan']);
                    if ($tName !== '' || $cPlan !== '') {
                        $stExGoal->execute(array(':rid' => $ridVal));
                        $ex = $stExGoal->fetch(PDO::FETCH_ASSOC);
                        $wkm  = ($ex && (float)$ex['weekly_km_goal'] > 0) ? (float)$ex['weekly_km_goal'] : 80.0;
                        $psec = ($ex && (int)$ex['target_pace_sec'] > 0) ? (int)$ex['target_pace_sec'] : 270;
                        $tDate = (!empty($planRow['target_race_date']) && $planRow['target_race_date'] !== '0000-00-00') ? $planRow['target_race_date'] : null;
                        $tDist = (float)$planRow['target_race_distance'] > 0 ? (float)$planRow['target_race_distance'] : 42.195;
                        $stUpGoal->execute(array(
                            ':rid'   => $ridVal,
                            ':wkm'   => $wkm,
                            ':psec'  => $psec,
                            ':tid'   => !empty($planRow['target_race_id']) ? (int)$planRow['target_race_id'] : null,
                            ':tname' => $tName !== '' ? $tName : ($ex ? (string)$ex['target_race_name'] : ''),
                            ':tdate' => $tDate,
                            ':tdist' => $tDist,
                            ':cplan' => $cPlan !== '' ? $cPlan : ($ex ? (string)$ex['coach_race_plan'] : '')
                        ));
                    }
                    foreach ($intermRaces as $ir) {
                        $rn = trim((string)$ir['race_name']);
                        if ($rn === '') continue;
                        $rd = (!empty($ir['race_date']) && $ir['race_date'] !== '0000-00-00') ? $ir['race_date'] : null;
                        $stChkSec->execute(array(':rid' => $ridVal, ':rn' => $rn, ':rd' => $rd));
                        if (!$stChkSec->fetch(PDO::FETCH_ASSOC)) {
                            $stInsSec->execute(array(
                                ':rid'  => $ridVal,
                                ':rn'   => $rn,
                                ':rd'   => $rd,
                                ':dist' => (float)$ir['race_distance'] > 0 ? (float)$ir['race_distance'] : 21.097,
                                ':cn'   => trim((string)$ir['coach_notes'])
                            ));
                        }
                    }
                }
            }

            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('updated_count' => count($runnerIds))));
            exit;
        }

        // ב) שליחת מרוץ מטרה ו/או הערת ותוכנית מרוץ מרוכזת לכל חברי הקבוצה בלחיצה אחת!
        if ($subAction === 'bulk_target_race_note') {
            $raceName = isset($_POST['target_race_name']) ? trim((string)$_POST['target_race_name']) : '';
            $raceId   = !empty($_POST['target_race_id']) ? (int)$_POST['target_race_id'] : null;
            $raceDate = (!empty($_POST['target_race_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$_POST['target_race_date']))) ? trim((string)$_POST['target_race_date']) : null;
            $raceDist = (isset($_POST['target_race_distance']) && (float)$_POST['target_race_distance'] > 0) ? (float)$_POST['target_race_distance'] : 0;
            $noteText = isset($_POST['coach_race_plan']) ? trim((string)$_POST['coach_race_plan']) : '';
            $noteMode = isset($_POST['note_mode']) ? trim((string)$_POST['note_mode']) : 'replace'; // 'replace' | 'append'

            if ($raceName === '' && $noteText === '') {
                echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא להזין שם מרוץ מטרה או תוכנית/הערת מרוץ לשליחה.'), 'data' => null));
                exit;
            }

            $stEx = $conn->prepare("SELECT * FROM tl_runner_dashboard_goals WHERE runner_id = :rid LIMIT 1");
            $stUp = $conn->prepare("
                INSERT INTO tl_runner_dashboard_goals
                    (runner_id, weekly_km_goal, target_pace_sec, target_race_id, target_race_name, target_race_date, target_race_distance, coach_race_plan)
                VALUES
                    (:rid, :wkm, :psec, :tid, :tname, :tdate, :tdist, :cplan)
                ON DUPLICATE KEY UPDATE
                    target_race_id = VALUES(target_race_id),
                    target_race_name = VALUES(target_race_name),
                    target_race_date = VALUES(target_race_date),
                    target_race_distance = VALUES(target_race_distance),
                    coach_race_plan = VALUES(coach_race_plan)
            ");

            foreach ($runnerIds as $ridVal) {
                $stEx->execute(array(':rid' => $ridVal));
                $ex = $stEx->fetch(PDO::FETCH_ASSOC);

                $wkm   = ($ex && (float)$ex['weekly_km_goal'] > 0) ? (float)$ex['weekly_km_goal'] : 80.0;
                $psec  = ($ex && (int)$ex['target_pace_sec'] > 0) ? (int)$ex['target_pace_sec'] : 270;
                $fId   = ($raceName !== '') ? $raceId : ($ex ? $ex['target_race_id'] : null);
                $fName = ($raceName !== '') ? $raceName : ($ex ? (string)$ex['target_race_name'] : '');
                $fDate = ($raceName !== '') ? $raceDate : (($ex && !empty($ex['target_race_date']) && $ex['target_race_date'] !== '0000-00-00') ? $ex['target_race_date'] : null);
                $fDist = ($raceName !== '' && $raceDist > 0) ? $raceDist : (($ex && (float)$ex['target_race_distance'] > 0) ? (float)$ex['target_race_distance'] : 42.195);

                $oldPlan = $ex ? trim((string)$ex['coach_race_plan']) : '';
                if ($noteText === '') {
                    $fPlan = $oldPlan;
                } elseif ($noteMode === 'append' && $oldPlan !== '') {
                    $fPlan = $oldPlan . "
" . $noteText;
                } else {
                    $fPlan = $noteText;
                }

                $stUp->execute(array(
                    ':rid' => $ridVal, ':wkm' => $wkm, ':psec' => $psec,
                    ':tid' => $fId, ':tname' => $fName, ':tdate' => $fDate, ':tdist' => $fDist, ':cplan' => $fPlan
                ));
            }

            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('updated_count' => count($runnerIds))));
            exit;
        }

        // ג) הוספת תחרות ביניים / מרוץ קרוב + דגשי מאמן לכל חברי הקבוצה בלחיצה אחת!
        if ($subAction === 'bulk_secondary_race_note') {
            $raceName = isset($_POST['race_name']) ? trim((string)$_POST['race_name']) : '';
            if ($raceName === '') {
                echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'נא להזין את שם התחרות הקרובה.'), 'data' => null));
                exit;
            }
            $raceDate = (!empty($_POST['race_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$_POST['race_date']))) ? trim((string)$_POST['race_date']) : null;
            $raceDist = (isset($_POST['race_distance']) && (float)$_POST['race_distance'] > 0) ? (float)$_POST['race_distance'] : 21.097;
            $coachNotes = isset($_POST['coach_notes']) ? trim((string)$_POST['coach_notes']) : '';

            $stChk = $conn->prepare("SELECT id FROM tl_runner_secondary_races WHERE runner_id = :rid AND race_name = :rn AND COALESCE(race_date, '') = COALESCE(:rd, '') LIMIT 1");
            $stUpd = $conn->prepare("UPDATE tl_runner_secondary_races SET race_distance = :dist, coach_notes = :cn WHERE id = :id");
            $stIns = $conn->prepare("INSERT INTO tl_runner_secondary_races (runner_id, race_name, race_date, race_distance, target_pace_sec, coach_notes) VALUES (:rid, :rn, :rd, :dist, 0, :cn)");

            foreach ($runnerIds as $ridVal) {
                $stChk->execute(array(':rid' => $ridVal, ':rn' => $raceName, ':rd' => $raceDate));
                $found = $stChk->fetch(PDO::FETCH_ASSOC);
                if ($found) {
                    $stUpd->execute(array(':dist' => $raceDist, ':cn' => $coachNotes, ':id' => (int)$found['id']));
                } else {
                    $stIns->execute(array(':rid' => $ridVal, ':rn' => $raceName, ':rd' => $raceDate, ':dist' => $raceDist, ':cn' => $coachNotes));
                }
            }

            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => ''), 'data' => array('updated_count' => count($runnerIds))));
            exit;
        }

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => 'פעולה מרוכזת לא מוכרת.'), 'data' => null));
        exit;
    }

    // 3. שליחת פרגון / הערת מאמן מהירה ישירות מתוך טבלת המכ"ם על אימון האיכות האחרון של המתאמן
    if ($action === 'quick_comment') {
        $eventId = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
        $commentText = isset($_POST['comment']) ? trim((string)$_POST['comment']) : '';

        if ($eventId <= 0 || $commentText === '') {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'נא להזין תוכן להערת המאמן.'),
                'data'   => null
            ));
            exit;
        }
        $commentLen = function_exists('mb_strlen') ? mb_strlen($commentText, 'UTF-8') : strlen($commentText);
        if ($commentLen > 2000) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'הערת המאמן ארוכה מדי (מקסימום 2,000 תווים).'),
                'data'   => null
            ));
            exit;
        }
        $stChkEv = $conn->prepare("SELECT id FROM tl_events WHERE id = :eid LIMIT 1");
        $stChkEv->execute(array(':eid' => $eventId));
        if (!$stChkEv->fetch(PDO::FETCH_ASSOC)) {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'האימון המבוקש לא נמצא.'),
                'data'   => null
            ));
            exit;
        }

        $commentTables = array('tl_event_comments', 'tl_comments');
        $chosenTable = '';
        foreach ($commentTables as $ct) {
            if (crTableExists($conn, $ct)) {
                $chosenTable = $ct;
                break;
            }
        }
        if ($chosenTable === '') {
            echo json_encode(array(
                'status' => array('ecode' => 0, 'emessage' => 'טבלת התגובות לא נמצאה במסד הנתונים.'),
                'data'   => null
            ));
            exit;
        }

        $cCols = crGetTableColumns($conn, $chosenTable);
        $evIdCol = crPickColumn($cCols, array('event_id'));
        $authorCol = crPickColumn($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
        $textCol = crPickColumn($cCols, array('comment', 'comment_text', 'body', 'notes'));
        $tsCol = crPickColumn($cCols, array('timestamp', 'created_at', 'comment_date', 'date_created'));
        $isCoachCol = crPickColumn($cCols, array('is_coach'));

        $insCols = array("`$evIdCol`", "`$authorCol`", "`$textCol`");
        $insVals = array(':eid', ':aid', ':txt');
        $params = array(
            ':eid' => $eventId,
            ':aid' => $auth['runner_id'],
            ':txt' => $commentText
        );

        if ($tsCol !== '') {
            $insCols[] = "`$tsCol`";
            $insVals[] = 'NOW()';
        }
        if ($isCoachCol !== '') {
            $insCols[] = "`$isCoachCol`";
            $insVals[] = '1';
        }

        $sqlIns = "INSERT INTO `$chosenTable` (" . implode(',', $insCols) . ") VALUES (" . implode(',', $insVals) . ")";
        $stIns = $conn->prepare($sqlIns);
        $stIns->execute($params);

        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'comment_id' => (int)$conn->lastInsertId(),
                'event_id'   => $eventId,
                'date_iso'   => date('Y-m-d')
            )
        ));
        exit;
    }

    // === action === 'load' ===
    $weekOffset = isset($_REQUEST['week_offset']) ? (int)$_REQUEST['week_offset'] : 0;
    $weekInfo = crResolveWeekBounds($weekOffset);
    $wStart = $weekInfo['start_date'];
    $wEnd = $weekInfo['end_date'];
    $todayIso = date('Y-m-d');
    $todayMid = strtotime($todayIso . ' 00:00:00');

    // אימוני איכות בריצה בלבד (לסינון ולבקרת "טרם קיבלו הערה לאימון האיכות האחרון"):
    // 2=ריצת קצב בינוני, 3=הפוגות, 4=ריצת קצב, 5=אימון עליות, 6=ריצה ארוכה, 7=פארטלק, 8=תחרות
    // מסוננים החוצה: 1=ריצה קלה, 12=ריצת שטח קלה, וכל האימונים שאינם ריצה (9=ספורט אחר, 10=בוטל, 11=מנוחה, 13=כח, 14=שחייה, 15=קרוספיט, 16=פילאטיס)
    $qualityRunTypeIds = array(2, 3, 4, 5, 6, 7, 8);
    $qualityInSql = implode(',', $qualityRunTypeIds);

    // 1. שליפת רשימת המתאמנים הפעילים
    $rCols = crGetTableColumns($conn, 'tl_runners');
    $whereActiveParts = array();
    if (isset($rCols['m_show_profile'])) {
        $whereActiveParts[] = "r.m_show_profile = 1";
    } elseif (isset($rCols['active'])) {
        $whereActiveParts[] = "r.active = 1";
    } elseif (isset($rCols['is_active'])) {
        $whereActiveParts[] = "r.is_active = 1";
    }
    $whereRunnersSql = !empty($whereActiveParts) ? ('WHERE ' . implode(' AND ', $whereActiveParts)) : '';

    $runners = array();
    $stRunners = $conn->query("SELECT r.id, r.member_name FROM tl_runners r $whereRunnersSql ORDER BY r.member_name ASC");
    while ($stRunners && ($rr = $stRunners->fetch(PDO::FETCH_ASSOC))) {
        $rid = (int)$rr['id'];
        if ($rid <= 0) continue;
        $runners[$rid] = array(
            'runner_id'   => $rid,
            'runner_name' => trim((string)$rr['member_name'])
        );
    }

    $officialRacesList = crLoadOfficialFutureRaces($conn);

    if (empty($runners)) {
        echo json_encode(array(
            'status' => array('ecode' => 1, 'emessage' => ''),
            'data'   => array(
                'week'       => $weekInfo,
                'races_list'   => $officialRacesList,
                'coach_groups' => array(),
                'summary'    => array(
                    'active_count' => 0, 'inactive_7d' => 0, 'no_feedback_21d' => 0, 'fatigue_alerts' => 0,
                    'team_week_km' => 0, 'with_target_race' => 0, 'with_upcoming_races' => 0
                ),
                'runners'    => array()
            )
        ));
        exit;
    }

    $goalsMap = crLoadGoalsMap($conn, $todayMid);
    $secondaryRacesMap = crLoadSecondaryRacesMap($conn, $todayMid);
    $coachCommentsMap = crLoadLastCoachCommentsMap($conn);
    $coachGroupsData = crLoadCoachGroups($conn);
    $coachGroupsList = $coachGroupsData['groups'];
    $runnerGroupsMap = $coachGroupsData['by_runner'];
    $tpData          = crLoadTrainingPlansData($conn);
    $trainingPlansList = $tpData['plans'];
    $runnerPlanMap   = $tpData['by_runner'];

    // 2. אימוני השבוע הנבחר
    $evCols = crGetTableColumns($conn, 'tl_events');
    $rpeCol = crPickColumn($evCols, array('rpe', 'rpe_id'));
    $rpeSelect = ($rpeCol !== '') ? "e.`$rpeCol` AS rpe_val" : "0 AS rpe_val";
    $notesSelect = isset($evCols['notes']) ? "e.notes AS notes_val" : "'' AS notes_val";

    $stWeekEv = $conn->prepare("
        SELECT
            e.id,
            e.runner_id,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            COALESCE(e.run_distance, 0) AS run_distance,
            COALESCE(e.warmup_distance, 0) AS warmup_distance,
            COALESCE(e.cooldown_distance, 0) AS cooldown_distance,
            COALESCE(e.run_time, 0) AS run_time,
            COALESCE(e.pulse, 0) AS pulse,
            $rpeSelect,
            $notesSelect
        FROM tl_events e
        WHERE DATE(e.run_date) >= :ws AND DATE(e.run_date) <= :we
          AND e.run_type_id NOT IN (10, 11)
        ORDER BY e.run_date DESC, e.id DESC
    ");
    $stWeekEv->execute(array(':ws' => $wStart, ':we' => $wEnd));

    $weekStats = array();
    while ($ev = $stWeekEv->fetch(PDO::FETCH_ASSOC)) {
        $rid = (int)$ev['runner_id'];
        if (!isset($runners[$rid])) continue;

        if (!isset($weekStats[$rid])) {
            $weekStats[$rid] = array(
                'week_km'            => 0.0,
                'workout_count'      => 0,
                'quality_count'      => 0,
                'Cross_count'        => 0,
                'rpe_sum'            => 0.0,
                'rpe_cnt'            => 0,
                'max_rpe'            => 0,
                'easy_runs_Week'     => array(),
                'latest_week_ev_id'  => (int)$ev['id'],
                'latest_week_ev_day' => (string)$ev['run_day'],
                'latest_week_notes'  => trim((string)$ev['notes_val'])
            );
        }

        $rtype = (int)$ev['run_type_id'];
        $mainDist = (float)$ev['run_distance'];
        $totDist = ($rtype === 14) ? 0.0 : ($mainDist + (float)$ev['warmup_distance'] + (float)$ev['cooldown_distance']);

        $weekStats[$rid]['week_km'] += $totDist;
        $weekStats[$rid]['workout_count']++;

        if (in_array($rtype, $qualityRunTypeIds, true)) {
            $weekStats[$rid]['quality_count']++;
        }
        if (in_array($rtype, array(9, 13, 14, 15, 16), true)) {
            $weekStats[$rid]['Cross_count']++;
        }

        $rpeVal = (int)$ev['rpe_val'];
        if ($rpeVal > 1) {
            $weekStats[$rid]['rpe_sum'] += $rpeVal;
            $weekStats[$rid]['rpe_cnt']++;
            if ($rpeVal > $weekStats[$rid]['max_rpe']) {
                $weekStats[$rid]['max_rpe'] = $rpeVal;
            }
        }

        $runTimeSec = (int)$ev['run_time'];
        if (in_array($rtype, array(1, 2, 6), true) && $mainDist >= 3.0 && $runTimeSec > 0) {
            $weekStats[$rid]['easy_runs_Week'][] = array(
                'event_id' => (int)$ev['id'],
                'run_day'  => (string)$ev['run_day'],
                'rtype'    => $rtype,
                'dist_km'  => round($mainDist, 1),
                'pace_sec' => (int)round($runTimeSec / $mainDist),
                'rpe'      => $rpeVal,
                'pulse'    => (int)$ev['pulse']
            );
        }
    }

    // 2ב. שליפה ייעודית של אימון האיכות האחרון של כל מתאמן (עד סוף השבוע הנבחר, ב-120 הימים האחרונים)
    // כולל אך ורק: ארוכה (6), קצב (4), קצב בינוני (2), פארטלק (7), הפוגות (3), עליות (5), תחרות (8)
    $lastQualityMap = array();
    $hasRunTypesTbl = crTableExists($conn, 'tl_run_types');
    $rtJoinSql = $hasRunTypesTbl ? "LEFT JOIN tl_run_types rt ON rt.id = e.run_type_id" : "";
    $rtSelectSql = $hasRunTypesTbl ? "COALESCE(rt.type, '') AS type_name," : "'' AS type_name,";

    $stQual = $conn->prepare("
        SELECT
            e.id,
            e.runner_id,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            $rtSelectSql
            COALESCE(e.run_distance, 0) AS run_distance,
            COALESCE(e.warmup_distance, 0) AS warmup_distance,
            COALESCE(e.cooldown_distance, 0) AS cooldown_distance,
            COALESCE(e.run_time, 0) AS run_time,
            $notesSelect
        FROM tl_events e
        $rtJoinSql
        WHERE e.run_type_id IN ($qualityInSql)
          AND DATE(e.run_date) <= :we
          AND DATE(e.run_date) >= DATE_SUB(:we2, INTERVAL 120 DAY)
        ORDER BY e.run_date DESC, e.id DESC
    ");
    $stQual->execute(array(':we' => $wEnd, ':we2' => $wEnd));
    while ($qev = $stQual->fetch(PDO::FETCH_ASSOC)) {
        $rid = (int)$qev['runner_id'];
        if (!isset($runners[$rid]) || isset($lastQualityMap[$rid])) continue;

        $qTypeId = (int)$qev['run_type_id'];
        $qTypeName = trim((string)$qev['type_name']);
        if ($qTypeName === '') {
            $qTypeName = crQualityRunTypeFallbackLabel($qTypeId);
        }
        $qMainDist = (float)$qev['run_distance'];
        $qTotDist = round($qMainDist + (float)$qev['warmup_distance'] + (float)$qev['cooldown_distance'], 1);
        $qSec = (int)$qev['run_time'];
        $qPace = ($qMainDist >= 0.4 && $qSec > 0) ? crFormatPaceStr($qSec / $qMainDist) : '';
        $qNotes = trim(preg_replace('/\s+/', ' ', strip_tags((string)$qev['notes_val'])));
        if (mb_strlen($qNotes, 'UTF-8') > 160) {
            $qNotes = mb_substr($qNotes, 0, 159, 'UTF-8') . '…';
        }

        $lastQualityMap[$rid] = array(
            'event_id'  => (int)$qev['id'],
            'run_day'   => (string)$qev['run_day'],
            'type_id'   => $qTypeId,
            'type_name' => $qTypeName,
            'total_km'  => $qTotDist,
            'pace_str'  => $qPace,
            'notes'     => $qNotes
        );
    }

    // 3. שליפת היסטוריית 180 ימים לכל מתאמן (אימון אחרון כללי + נפח 28 ימים + קצב קל ייחוס)
    $stHist = $conn->query("
        SELECT
            e.id,
            e.runner_id,
            DATE(e.run_date) AS run_day,
            e.run_type_id,
            COALESCE(e.run_distance, 0) AS run_distance,
            COALESCE(e.warmup_distance, 0) AS warmup_distance,
            COALESCE(e.cooldown_distance, 0) AS cooldown_distance,
            COALESCE(e.run_time, 0) AS run_time
        FROM tl_events e
        WHERE e.run_date >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
          AND e.run_type_id NOT IN (10, 11)
        ORDER BY e.run_date DESC, e.id DESC
    ");

    $histMap = array();
    $fourWeeksAgoIso = date('Y-m-d', $todayMid - (28 * 86400));

    while ($stHist && ($hev = $stHist->fetch(PDO::FETCH_ASSOC))) {
        $rid = (int)$hev['runner_id'];
        if (!isset($runners[$rid])) continue;

        $rDay = (string)$hev['run_day'];
        $rtype = (int)$hev['run_type_id'];
        $mainDist = (float)$hev['run_distance'];
        $totDist = ($rtype === 14) ? 0.0 : ($mainDist + (float)$hev['warmup_distance'] + (float)$hev['cooldown_distance']);

        if (!isset($histMap[$rid])) {
            $histMap[$rid] = array(
                'last_workout_date' => $rDay,
                'last_event_id'     => (int)$hev['id'],
                'last_28d_km'       => 0.0,
                'easy_pace_sum_sec' => 0.0,
                'easy_pace_km_sum'  => 0.0,
                'active_90d'        => false
            );
        }

        if ($rDay >= date('Y-m-d', $todayMid - (90 * 86400))) {
            $histMap[$rid]['active_90d'] = true;
        }
        if ($rDay >= $fourWeeksAgoIso) {
            $histMap[$rid]['last_28d_km'] += $totDist;
        }
        if (in_array($rtype, array(1, 2), true) && $mainDist >= 4.0 && (int)$hev['run_time'] > 0) {
            $pSec = (float)$hev['run_time'] / $mainDist;
            if ($pSec >= 180 && $pSec <= 600) {
                $histMap[$rid]['easy_pace_sum_sec'] += ((float)$hev['run_time']);
                $histMap[$rid]['easy_pace_km_sum'] += $mainDist;
            }
        }
    }

    // 4. אימון אחרון אי-פעם לרשומים ותיקים
    $stLastEver = $conn->query("
        SELECT runner_id, MAX(DATE(run_date)) AS last_dt, MAX(id) AS last_id
        FROM tl_events
        WHERE run_type_id NOT IN (10, 11)
        GROUP BY runner_id
    ");
    $lastEverMap = array();
    while ($stLastEver && ($ler = $stLastEver->fetch(PDO::FETCH_ASSOC))) {
        $lastEverMap[(int)$ler['runner_id']] = array(
            'last_dt' => (string)$ler['last_dt'],
            'last_id' => (int)$ler['last_id']
        );
    }

    // 4ב. בדיקה ממוקדת על אימון האיכות האחרון של כל מתאמן: האם כבר קיבל הערת מאמן או ממתין
    $allQualityEventIds = array();
    foreach ($lastQualityMap as $_ridQ => $qInfoTmp) {
        if (!empty($qInfoTmp['event_id'])) {
            $allQualityEventIds[] = (int)$qInfoTmp['event_id'];
        }
    }
    $qualityCommentStatusMap = crLoadLastEventCoachCommentStatus($conn, $allQualityEventIds, $auth['runner_id']);

    // 5. הרכבת שורת המכ"ם לכל מתאמן
    $rowsOut = array();
    $summary = array(
        'active_count'              => 0,
        'inactive_7d'               => 0,
        'no_feedback_21d'           => 0,
        'fatigue_alerts'            => 0,
        'team_week_km'              => 0.0,
        'team_workouts'             => 0,
        'last_workout_commented'    => 0,
        'last_workout_uncommented'  => 0,
        'last_workout_my_commented' => 0,
        'with_target_race'          => 0,
        'with_upcoming_races'       => 0
    );

    foreach ($runners as $rid => $rBase) {
        $w = isset($weekStats[$rid]) ? $weekStats[$rid] : null;
        $h = isset($histMap[$rid]) ? $histMap[$rid] : null;
        $le = isset($lastEverMap[$rid]) ? $lastEverMap[$rid] : null;
        $lq = isset($lastQualityMap[$rid]) ? $lastQualityMap[$rid] : null;

        $lastWorkoutDate = $h ? $h['last_workout_date'] : ($le ? $le['last_dt'] : '');
        $lastGeneralEventId = $w ? $w['latest_week_ev_id'] : ($h ? $h['last_event_id'] : ($le ? $le['last_id'] : 0));

        $daysSinceWorkout = null;
        if ($lastWorkoutDate !== '') {
            $lwMid = strtotime($lastWorkoutDate . ' 00:00:00');
            if ($lwMid !== false) {
                $daysSinceWorkout = max(0, (int)round(($todayMid - $lwMid) / 86400));
            }
        }

        // נתוני מרוץ מטרה ומרוצים קרובים
        $gRow = isset($goalsMap[$rid]) ? $goalsMap[$rid] : null;
        $secAll = isset($secondaryRacesMap[$rid]) ? $secondaryRacesMap[$rid] : array();
        $secUpcoming = array();
        foreach ($secAll as $srItem) {
            if (!empty($srItem['is_upcoming'])) {
                $secUpcoming[] = $srItem;
            }
        }

        $targetRaceName = $gRow ? $gRow['target_race_name'] : '';
        $targetRaceDate = $gRow ? $gRow['target_race_date'] : '';
        $targetRaceDays = $gRow ? $gRow['target_race_days'] : null;
        $targetRaceDist = $gRow ? $gRow['target_race_distance'] : 42.195;
        $targetRaceId   = $gRow ? $gRow['target_race_id'] : 0;
        $targetPaceStr  = $gRow ? $gRow['target_pace_str'] : '';
        $targetTimeStr  = $gRow ? $gRow['target_time_str'] : '';
        $coachRacePlan  = $gRow ? $gRow['coach_race_plan'] : '';

        $hasTargetRace = ($targetRaceName !== '');
        $targetRaceIsUpcoming = $hasTargetRace && ($targetRaceDays === null || $targetRaceDays >= 0);

        // חישוב האם למתאמן יש מרוצים/תחרויות קרובים ומהו המרוץ הקרוב ביותר שלו למיון
        $hasUpcomingRaces = (!empty($secUpcoming) || $targetRaceIsUpcoming);
        $nearestRaceDays = 99999;
        if ($targetRaceIsUpcoming && $targetRaceDays !== null && $targetRaceDays < $nearestRaceDays) {
            $nearestRaceDays = $targetRaceDays;
        }
        foreach ($secUpcoming as $su) {
            if ($su['days_until'] !== null && $su['days_until'] < $nearestRaceDays) {
                $nearestRaceDays = $su['days_until'];
            }
        }

        $hasAnyRaceDefined = ($hasTargetRace || !empty($secAll));
        $isRecentlyActive = ($daysSinceWorkout !== null && $daysSinceWorkout <= 120) || ($gRow !== null) || $hasAnyRaceDefined || ($w !== null);
        $isDormantArchive = !$isRecentlyActive;

        $weekKm = $w ? round($w['week_km'], 1) : 0.0;
        $workoutCount = $w ? (int)$w['workout_count'] : 0;
        $qualityCount = $w ? (int)$w['quality_count'] : 0;

        $goalKm = ($gRow && $gRow['weekly_km_goal'] > 0) ? (float)$gRow['weekly_km_goal'] : 0.0;
        $goalIsEstimated = false;
        if ($goalKm <= 0 && $h && $h['last_28d_km'] > 0) {
            $goalKm = round(max(20.0, $h['last_28d_km'] / 4.0));
            $goalIsEstimated = true;
        }
        $goalPct = ($goalKm > 0) ? (int)round(($weekKm / $goalKm) * 100) : 0;

        $cc = isset($coachCommentsMap[$rid]) ? $coachCommentsMap[$rid] : null;
        $lastCoachDate = $cc ? $cc['last_comment_date'] : '';
        $daysSinceCoach = null;
        if ($lastCoachDate !== '') {
            $lcMid = strtotime($lastCoachDate . ' 00:00:00');
            if ($lcMid !== false) {
                $daysSinceCoach = max(0, (int)round(($todayMid - $lcMid) / 86400));
            }
        }
        $needsCoachAttention = (!$isDormantArchive) && ($workoutCount > 0 || ($daysSinceWorkout !== null && $daysSinceWorkout <= 21)) && ($daysSinceCoach === null || $daysSinceCoach >= 21);

        // בדיקת עייפות חריגה
        $fatigueFlag = false;
        $fatigueReason = '';
        $avgEasyPaceSec = ($h && $h['easy_pace_km_sum'] >= 8.0) ? (int)round($h['easy_pace_sum_sec'] / $h['easy_pace_km_sum']) : 0;
        $targetPaceSec = ($gRow && $gRow['target_pace_sec'] > 0) ? (int)$gRow['target_pace_sec'] : 0;

        if ($w && !empty($w['easy_runs_Week'])) {
            foreach ($w['easy_runs_Week'] as $er) {
                $erRpe = (int)$er['rpe'];
                $erPace = (int)$er['pace_sec'];
                $isEasyType = ($er['rtype'] === 1);
                $isSlowVsTarget = ($targetPaceSec > 0 && $erPace >= ($targetPaceSec + 40));
                $isSlowVsHabit = ($avgEasyPaceSec > 0 && $erPace >= ($avgEasyPaceSec - 5));

                if (($isEasyType && $erRpe >= 7) || ($erRpe >= 7 && ($isSlowVsTarget || $isSlowVsHabit)) || ($isEasyType && $erRpe >= 6 && $isSlowVsTarget)) {
                    $fatigueFlag = true;
                    $dParts = explode('-', $er['run_day']);
                    $dShort = (count($dParts) === 3) ? ($dParts[2] . '/' . $dParts[1]) : $er['run_day'];
                    $fatigueReason = 'מאמץ גבוה (RPE ' . $erRpe . ') בריצה קלה של ' . $er['dist_km'] . ' ק״מ (' . crFormatPaceStr($erPace) . '/ק״מ, ' . $dShort . ')';
                    break;
                }
            }
        }
        $avgRpeWeek = ($w && $w['rpe_cnt'] > 0) ? round($w['rpe_sum'] / $w['rpe_cnt'], 1) : 0.0;
        if (!$fatigueFlag && $w && $w['rpe_cnt'] >= 3 && $avgRpeWeek >= 8.0) {
            $fatigueFlag = true;
            $fatigueReason = 'עומס סובייקטיבי מצטבר גבוה השבוע (ממוצע RPE ' . $avgRpeWeek . ')';
        }

        $inactiveOver7d = (!$isDormantArchive) && ($daysSinceWorkout === null || $daysSinceWorkout > 7);

        $priorityRank = 3;
        $statusBadge = 'תקין ופעיל';
        $statusTone = 'ok';

        if ($isDormantArchive) {
            $priorityRank = 4;
            $statusBadge = 'לא פעיל ביומן';
            $statusTone = 'dormant';
        } elseif ($fatigueFlag) {
            $priorityRank = 0;
            $statusBadge = 'עייפות חריגה';
            $statusTone = 'fatigue';
        } elseif ($inactiveOver7d) {
            $priorityRank = 1;
            $statusBadge = ($daysSinceWorkout !== null) ? ('לא עדכן ' . $daysSinceWorkout . ' ימים') : 'טרם הזין אימונים';
            $statusTone = 'inactive';
        } elseif ($needsCoachAttention) {
            $priorityRank = 2;
            $statusBadge = 'ממתין ליחס מאמן';
            $statusTone = 'feedback';
        }

        // סטטוס הערת מאמן על אימון האיכות האחרון בלבד!
        $lastQualEventId = $lq ? (int)$lq['event_id'] : 0;
        $qualCommInfo = ($lastQualEventId > 0 && isset($qualityCommentStatusMap[$lastQualEventId])) ? $qualityCommentStatusMap[$lastQualEventId] : null;
        $lastQualityCommented = ($qualCommInfo !== null && !empty($qualCommInfo['any_coach_commented']));
        $lastQualityMyComment = ($qualCommInfo !== null && !empty($qualCommInfo['my_coach_commented']));
        $lastQualityCoachName = $qualCommInfo ? $qualCommInfo['coach_name'] : '';
        $lastQualityCoachSnippet = $qualCommInfo ? ($lastQualityMyComment && $qualCommInfo['my_snippet'] !== '' ? $qualCommInfo['my_snippet'] : $qualCommInfo['snippet']) : '';

        if (!$isDormantArchive) {
            $summary['active_count']++;
            $summary['team_week_km'] += $weekKm;
            $summary['team_workouts'] += $workoutCount;
            if ($inactiveOver7d) $summary['inactive_7d']++;
            if ($needsCoachAttention) $summary['no_feedback_21d']++;
            if ($fatigueFlag) $summary['fatigue_alerts']++;
            if ($hasTargetRace) $summary['with_target_race']++;
            if ($hasUpcomingRaces) $summary['with_upcoming_races']++;

            if ($lastQualEventId > 0) {
                if ($lastQualityCommented) {
                    $summary['last_workout_commented']++;
                } else {
                    $summary['last_workout_uncommented']++;
                }
                if ($lastQualityMyComment) {
                    $summary['last_workout_my_commented']++;
                }
            }
        }

        $rowsOut[] = array(
            'runner_id'                    => $rid,
            'runner_name'                  => $rBase['runner_name'],
            'group_ids'                    => isset($runnerGroupsMap[$rid]) ? $runnerGroupsMap[$rid] : array(),
            'assigned_plan_id'             => isset($runnerPlanMap[$rid]) ? $runnerPlanMap[$rid]['plan_id'] : 0,
            'assigned_plan_name'           => isset($runnerPlanMap[$rid]) ? $runnerPlanMap[$rid]['plan_name'] : '',
            'assigned_plan_color'          => isset($runnerPlanMap[$rid]) ? $runnerPlanMap[$rid]['plan_color'] : '#6d28d9',
            'is_dormant_archive'           => $isDormantArchive,
            'week_km'                      => $weekKm,
            'goal_km'                      => $goalKm,
            'goal_is_estimated'            => $goalIsEstimated,
            'goal_pct'                     => $goalPct,
            // מרוץ מטרה ותוכנית מרוץ
            'has_target_race'              => $hasTargetRace,
            'target_race_is_upcoming'      => $targetRaceIsUpcoming,
            'target_race_id'               => $targetRaceId,
            'target_race_name'             => $targetRaceName,
            'target_race_date'             => $targetRaceDate,
            'target_race_days'             => $targetRaceDays,
            'target_race_distance'         => $targetRaceDist,
            'target_pace_str'              => $targetPaceStr,
            'target_time_str'              => $targetTimeStr,
            'coach_race_plan'              => $coachRacePlan,
            // מרוצים/תחרויות קרובים
            'has_upcoming_races'           => $hasUpcomingRaces,
            'nearest_race_days'            => $nearestRaceDays,
            'upcoming_secondary_races'     => $secUpcoming,
            'all_secondary_races'          => $secAll,
            // מדדי אימון שבועיים
            'workout_count'                => $workoutCount,
            'quality_count'                => $qualityCount,
            'avg_rpe_week'                 => $avgRpeWeek,
            'last_workout_date'            => $lastWorkoutDate,
            'days_since_workout'           => $daysSinceWorkout,
            'inactive_over_7d'             => $inactiveOver7d,
            'last_general_event_id'        => $lastGeneralEventId,
            // אימון איכות אחרון ומשוב עליו
            'last_event_id'                => $lastQualEventId,
            'last_quality_event_id'        => $lastQualEventId,
            'last_quality_date'            => $lq ? $lq['run_day'] : '',
            'last_quality_type'            => $lq ? $lq['type_name'] : '',
            'last_quality_km'              => $lq ? $lq['total_km'] : 0,
            'last_quality_pace'            => $lq ? $lq['pace_str'] : '',
            'last_quality_notes'           => $lq ? $lq['notes'] : '',
            'last_workout_commented'       => $lastQualityCommented,
            'last_workout_my_comment'      => $lastQualityMyComment,
            'last_workout_coach_name'      => $lastQualityCoachName,
            'last_workout_coach_snippet'   => $lastQualityCoachSnippet,
            // היסטוריית הערת מאמן אחרונה כללית
            'last_coach_date'              => $lastCoachDate,
            'days_since_coach'             => $daysSinceCoach,
            'last_coach_name'              => $cc ? $cc['coach_name'] : '',
            'last_coach_snippet'           => $cc ? $cc['comment_snippet'] : '',
            'needs_coach_attention'        => $needsCoachAttention,
            'fatigue_flag'                 => $fatigueFlag,
            'fatigue_reason'               => $fatigueReason,
            'status_badge'                 => $statusBadge,
            'status_tone'                  => $statusTone,
            'priority_rank'                => $priorityRank
        );
    }

    usort($rowsOut, function ($a, $b) {
        if ($a['priority_rank'] !== $b['priority_rank']) {
            return $a['priority_rank'] - $b['priority_rank'];
        }
        if ($a['week_km'] != $b['week_km']) {
            return ($a['week_km'] < $b['week_km']) ? 1 : -1;
        }
        return strcmp($a['runner_name'], $b['runner_name']);
    });

    $summary['team_week_km'] = round($summary['team_week_km'], 1);

    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => ''),
        'data'   => array(
            'week'         => $weekInfo,
            'races_list'     => $officialRacesList,
            'coach_groups'   => $coachGroupsList,
            'training_plans' => $trainingPlansList,
            'summary'      => $summary,
            'runners'      => $rowsOut
        )
    ));
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array(
        'status' => array('ecode' => 0, 'emessage' => $e->getMessage()),
        'data'   => null
    ));
}
