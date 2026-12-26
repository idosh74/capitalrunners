<?php

define('GARMIN_MERGE_ENABLED_FOR_ALL', false);
define('GARMIN_MERGE_TEST_RUNNERS', array(18600094));

function garminMergeEnabled($runnerId) {
    return GARMIN_MERGE_ENABLED_FOR_ALL || garminMergeTestEnabled($runnerId);
}

function garminMergeTestEnabled($runnerId) {
    return in_array((int)$runnerId, GARMIN_MERGE_TEST_RUNNERS, true);
}

function garminMergeIds($input) {
    $ids = is_array($input) ? $input : json_decode((string)$input, true);
    if (!is_array($ids) || count($ids) < 2 || count($ids) > 100) {
        throw new InvalidArgumentException('יש לבחור לפחות שני אימונים ועד 100 אימונים.');
    }
    $result = array();
    foreach ($ids as $id) {
        if (!is_scalar($id) || !preg_match('/^[1-9][0-9]*$/', (string)$id) || (int)$id > 2147483647) {
            throw new InvalidArgumentException('מזהה אימון לא תקין.');
        }
        $result[] = (int)$id;
    }
    if (count(array_unique($result)) !== count($result)) {
        throw new InvalidArgumentException('לא ניתן לבחור את אותו אימון פעמיים.');
    }
    return $result;
}

function garminMergeFetch($conn, $runnerId, $ids, $lock) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT * FROM tl_garmin_pending_workouts
            WHERE runner_id = ? AND status = 'pending' AND id IN ($placeholders)
            ORDER BY start_time_local, id" . ($lock ? ' FOR UPDATE' : '');
    $stmt = $conn->prepare($sql);
    $stmt->execute(array_merge(array((int)$runnerId), $ids));
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($items) !== count($ids)) {
        throw new RuntimeException('אחד האימונים אינו זמין עוד. יש לרענן ולבחור מחדש.');
    }
    $day = substr($items[0]['start_time_local'], 0, 10);
    foreach ($items as $item) {
        if (substr($item['start_time_local'], 0, 10) !== $day ||
            strpos($item['garmin_activity_id'], 'apple_') === 0) {
            throw new RuntimeException('ניתן למזג רק אימוני Garmin מאותו יום.');
        }
    }
    return $items;
}

function garminMergeRequireTransactions($conn, $includeRace) {
    $names = array('tl_events', 'tl_garmin_pending_workouts');
    if ($includeRace) $names[] = 'tl_races_data';
    $stmt = $conn->prepare("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (" . implode(',', array_fill(0, count($names), '?')) . ")");
    $stmt->execute($names);
    $engines = array();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $engines[$row['TABLE_NAME']] = strtoupper($row['ENGINE']);
    foreach ($names as $name) {
        if (!isset($engines[$name]) || $engines[$name] !== 'INNODB') {
            throw new RuntimeException('מיזוג אימונים דורש טבלאות InnoDB. לא נשמרו נתונים.');
        }
    }
}

function garminMergeLaps($item) {
    $raw = json_decode((string)$item['raw_payload'], true);
    $rawLaps = is_array($raw) && isset($raw['laps']) && is_array($raw['laps']) ? $raw['laps'] : array();
    $laps = array();
    foreach ($rawLaps as $lap) {
        if (!is_array($lap)) continue;
        $meters = isset($lap['distanceInMeters']) ? (int)round((float)$lap['distanceInMeters']) : 0;
        $seconds = isset($lap['durationInSeconds']) ? (int)round((float)$lap['durationInSeconds']) : 0;
        if ($meters > 0 && $seconds > 0) $laps[] = array($meters, $seconds);
    }
    if (!$laps && !empty($item['laps_summary'])) {
        preg_match_all('/הקפה\s+\d+:\s*([\d.]+)\s*ק״מ\s*ב-(\d+):(\d{2})/u', $item['laps_summary'], $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $meters = (int)round((float)$match[1] * 1000);
            $seconds = (int)$match[2] * 60 + (int)$match[3];
            if ($meters > 0 && $seconds > 0) $laps[] = array($meters, $seconds);
        }
    }
    return $laps;
}

function garminMergeSummary($items) {
    $result = array('distance_km' => 0, 'duration_sec' => 0, 'avg_hr' => 0, 'max_hr' => 0,
        'elevation_m' => 0, 'laps' => array(), 'missing_laps' => 0);
    $hrTotal = 0;
    $hrSeconds = 0;
    foreach ($items as $item) {
        $raw = json_decode((string)$item['raw_payload'], true);
        $summary = is_array($raw) && isset($raw['summary']) && is_array($raw['summary']) ? $raw['summary'] : $raw;
        $meters = is_array($summary) && isset($summary['distanceInMeters']) && is_numeric($summary['distanceInMeters']) &&
            (float)$summary['distanceInMeters'] > 0
            ? (float)$summary['distanceInMeters'] : (float)$item['distance_km'] * 1000;
        $result['distance_km'] += $meters / 1000;
        $duration = (int)$item['duration_sec'];
        $result['duration_sec'] += $duration;
        if ((int)$item['avg_hr'] > 0 && $duration > 0) {
            $hrTotal += (int)$item['avg_hr'] * $duration;
            $hrSeconds += $duration;
        }
        $result['max_hr'] = max($result['max_hr'], (int)$item['max_hr']);
        $result['elevation_m'] += (int)$item['elevation_m'];
        $laps = garminMergeLaps($item);
        if (!$laps) $result['missing_laps']++;
        $result['laps'] = array_merge($result['laps'], $laps);
    }
    $result['distance_km'] = round($result['distance_km'], 2);
    $result['avg_hr'] = $hrSeconds ? (int)round($hrTotal / $hrSeconds) : 0;
    $result['run_day'] = substr($items[0]['start_time_local'], 0, 10);
    $result['suggested_run_type_id'] = (int)$items[0]['suggested_run_type_id'];
    $result['pending_ids'] = array_map(function ($item) { return (int)$item['id']; }, $items);
    return $result;
}

function garminAttachEventLaps($conn, &$events, $idKey) {
    if (!$events) return;
    $table = $conn->query("SHOW TABLES LIKE 'tl\\_garmin\\_pending\\_workouts'");
    if (!$table->fetch(PDO::FETCH_NUM)) return;
    $ids = array();
    foreach ($events as $event) $ids[] = (int)$event[$idKey];
    $ids = array_values(array_unique(array_filter($ids)));
    if (!$ids) return;
    $stmt = $conn->prepare("SELECT linked_event_id, raw_payload, laps_summary
        FROM tl_garmin_pending_workouts WHERE status = 'approved' AND linked_event_id IN (" .
        implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY start_time_local, id");
    $stmt->execute($ids);
    $byEvent = array();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $id = (int)$item['linked_event_id'];
        if (!isset($byEvent[$id])) $byEvent[$id] = array();
        $byEvent[$id] = array_merge($byEvent[$id], garminMergeLaps($item));
    }
    foreach ($events as &$event) {
        $id = (int)$event[$idKey];
        if (isset($byEvent[$id])) $event['garmin_laps'] = $byEvent[$id];
    }
    unset($event);
}
