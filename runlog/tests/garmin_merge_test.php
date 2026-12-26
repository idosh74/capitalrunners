<?php
require_once __DIR__ . '/../php/garmin_merge_common.php';

function checkMerge($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}

function expectMergeFailure($callback) {
    try {
        $callback();
    } catch (Exception $e) {
        return;
    }
    throw new RuntimeException('Expected merge validation failure.');
}

checkMerge(garminMergeEnabled(18600094), 'Test account must be enabled.');
checkMerge(!garminMergeEnabled(18600095), 'Other accounts must not be enabled.');
checkMerge(garminMergeIds('[2,1]') === array(2, 1), 'IDs should be parsed.');
expectMergeFailure(function () { garminMergeIds('[1,1]'); });
expectMergeFailure(function () { garminMergeIds('[1,"2 OR 1=1"]'); });
expectMergeFailure(function () { garminMergeIds('[1]'); });

$conn = new PDO('sqlite::memory:');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$conn->exec("CREATE TABLE tl_garmin_pending_workouts (
    id INTEGER, runner_id INTEGER, status TEXT, garmin_activity_id TEXT, start_time_local TEXT,
    distance_km REAL, duration_sec INTEGER, avg_hr INTEGER, max_hr INTEGER, elevation_m INTEGER,
    suggested_run_type_id INTEGER, raw_payload TEXT, laps_summary TEXT)");
$insert = $conn->prepare('INSERT INTO tl_garmin_pending_workouts VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insert->execute(array(1, 18600094, 'pending', 'a', '2026-12-26 08:00:00', 0.4, 100, 140, 160, 2, 1,
    json_encode(array('summary' => array('distanceInMeters' => 405), 'laps' => array(
        array('distanceInMeters' => 400, 'durationInSeconds' => 100)))), ''));
$insert->execute(array(2, 18600094, 'pending', 'b', '2026-12-26 09:00:00', 0.6, 156, 150, 170, 3, 1,
    '{}', 'הקפה 1: 0.6 ק״מ ב-2:36'));
$insert->execute(array(3, 18600094, 'pending', 'c', '2026-12-27 09:00:00', 1, 300, 0, 0, 0, 1, '{}', ''));
$insert->execute(array(4, 123, 'pending', 'd', '2026-12-26 09:00:00', 1, 300, 0, 0, 0, 1, '{}', ''));

$items = garminMergeFetch($conn, 18600094, array(2, 1), false);
$summary = garminMergeSummary($items);
checkMerge($summary['pending_ids'] === array(1, 2), 'Activities must be ordered chronologically.');
checkMerge($summary['distance_km'] === 1.01 && $summary['duration_sec'] === 256, 'Totals must use precise source data.');
checkMerge($summary['laps'] === array(array(400, 100), array(600, 156)), 'Raw and legacy laps must be combined.');
checkMerge($summary['max_hr'] === 170 && $summary['elevation_m'] === 5, 'Metrics must be aggregated.');
$missing = $items;
$missing[1]['raw_payload'] = '{}';
$missing[1]['laps_summary'] = '';
checkMerge(garminMergeSummary($missing)['missing_laps'] === 1, 'Missing lap data must be reported.');
$multiple = $items[0];
$multiple['raw_payload'] = json_encode(array('laps' => array(
    array('distanceInMeters' => 400, 'durationInSeconds' => 100),
    array('distanceInMeters' => 800, 'durationInSeconds' => 208))));
checkMerge(garminMergeLaps($multiple) === array(array(400, 100), array(800, 208)), 'All recorded laps must be retained.');
expectMergeFailure(function () use ($conn) { garminMergeFetch($conn, 18600094, array(1, 3), false); });
expectMergeFailure(function () use ($conn) { garminMergeFetch($conn, 18600094, array(1, 4), false); });
$conn->exec("UPDATE tl_garmin_pending_workouts SET garmin_activity_id = 'apple_x' WHERE id = 2");
expectMergeFailure(function () use ($conn) { garminMergeFetch($conn, 18600094, array(1, 2), false); });
$conn->exec("UPDATE tl_garmin_pending_workouts SET status = 'approved' WHERE id = 2");
expectMergeFailure(function () use ($conn) { garminMergeFetch($conn, 18600094, array(1, 2), false); });
echo "Garmin merge tests passed.\n";
