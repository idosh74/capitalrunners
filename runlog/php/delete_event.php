<?php
error_reporting(0);
ini_set('display_errors', '0');

require_once 'ajax_page_init.php';

$loggedRunnerId = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
if ($loggedRunnerId <= 0) {
    die(getErrorStatus('אינך מחובר למערכת.'));
}
$isAdminUser = isset($memberAuthentication) && ((int)$memberAuthentication->isAdmin() === 1);

$member_id = isset($_REQUEST['member_id']) ? $_REQUEST['member_id'] : '';
$validationResult = validatePositiveInt($member_id);
if (!$validationResult->isValid()) {
    die(getErrorStatus('Invalid member id'));
}

$event_id = isset($_REQUEST['event_id']) ? $_REQUEST['event_id'] : '';
$validationResult = validatePositiveInt($event_id);
if (!$validationResult->isValid()) {
    die(getErrorStatus('Invalid event id'));
}
$safeEventId = (int)$event_id;

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // אימות בעלות על האימון לפני מחיקה (חסימת IDOR)
    $stOwn = $conn->prepare('SELECT runner_id FROM tl_events WHERE id = :eid LIMIT 1');
    $stOwn->execute(array(':eid' => $safeEventId));
    $existingRow = $stOwn->fetch(PDO::FETCH_ASSOC);

    if (!$existingRow) {
        die(getErrorStatus('האימון המבוקש לא נמצא.'));
    }

    $ownerRunnerId = (int)$existingRow['runner_id'];
    if (!$isAdminUser && $ownerRunnerId !== $loggedRunnerId) {
        die(getErrorStatus('אין הרשאה למחוק אימון של מתאמן אחר.'));
    }

    $stDel = $conn->prepare('DELETE FROM tl_events WHERE id = :eid AND runner_id = :rid');
    $stDel->execute(array(':eid' => $safeEventId, ':rid' => $ownerRunnerId));
    $count = $stDel->rowCount();

    if ($count !== 1) {
        echo getErrorStatus('מחיקת האימון לא הושלמה.');
    } else {
        $stDelComments = $conn->prepare('DELETE FROM tl_comments WHERE event_id = :eid');
        $stDelComments->execute(array(':eid' => $safeEventId));
        echo returnDeleteEvenJsonSuccess();
    }

    $conn = null;
} catch (PDOException $e) {
    DBLogger::log(LOGGER_ERR, debug_backtrace(), $e->getMessage());
    die(getErrorStatus('שגיאת מסד נתונים במחיקת האימון.'));
}

function returnDeleteEvenJsonSuccess() {
    return returnJSONsuccess('');
}
