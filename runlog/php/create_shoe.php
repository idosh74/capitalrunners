<?php

require_once 'ajax_page_init.php';
require_once 'shoe_common.php';

$runner_id = $memberAuthentication->getMemberId();$shoe = getShoe();

$assignedRunTypes = isset($shoe->assigned_run_types) ? sanitizeAssignedRunTypes($shoe->assigned_run_types) : '';
$isWarmupDefault = (!empty($shoe->is_warmup_default)) ? 1 : 0;

try {
    $conn = getConnection();
    ensureShoeMappingColumns($conn);

    if ($isWarmupDefault === 1) {
        $stmtReset =$conn->prepare('UPDATE tl_shoes SET is_warmup_default = 0 WHERE runner_id = :runner_id');
        $stmtReset->execute(array(':runner_id' =>$runner_id));
    }

    $sql = 'INSERT INTO tl_shoes (shoe_name, type, start_using_date, active, runner_id, assigned_run_types, is_warmup_default)
            VALUES (:shoe_name, :type, :start_using_date, :active, :runner_id, :assigned_run_types, :is_warmup_default)';
    $sth = $conn->prepare($sql);
    $ok =$sth->execute(array(
        ':shoe_name' => $shoe->shoe_name,
        ':type' => $shoe->type,
        ':start_using_date' => $shoe->start_using_date,
        ':active' => 1,
        ':runner_id' => $runner_id,
        ':assigned_run_types' => $assignedRunTypes,
        ':is_warmup_default' => $isWarmupDefault
    ));
    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to Create a shoe."));
    } else {
        echo returnJSONsuccess("");
    }
    $conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}
