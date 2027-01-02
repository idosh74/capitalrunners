<?php
error_reporting(0);
ini_set('display_errors', '0');

require_once 'ajax_page_init.php';
require_once 'comment_common.php';

$runner_id = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
if ($runner_id <= 0) {
    die(getErrorStatusWithDummyData('אינך מחובר למערכת.'));
}

$eventComment = getEventComment();
$targetEventId = isset($eventComment->{"event_id"}) ? (int)$eventComment->{"event_id"} : 0;
if ($targetEventId <= 0) {
    die(getErrorStatusWithDummyData('מזהה אימון לא תקין.'));
}

$commentText = isset($eventComment->{"comment"}) ? (string)$eventComment->{"comment"} : '';
if (trim($commentText) === '') {
    die(getErrorStatusWithDummyData('לא הוזן תוכן לתגובה.'));
}

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stChk = $conn->prepare('SELECT id FROM tl_events WHERE id = :eid LIMIT 1');
    $stChk->execute(array(':eid' => $targetEventId));
    if (!$stChk->fetchColumn()) {
        die(getErrorStatusWithDummyData('האימון המבוקש לא נמצא.'));
    }

    $sql = 'INSERT INTO tl_comments (event_id, runner_id, comment) VALUES (:event_id, :runner_id, :comment)';
    $sth = $conn->prepare($sql);
    $ok = $sth->execute(array(
        ':event_id'  => $targetEventId,
        ':runner_id' => $runner_id,
        ':comment'   => $commentText
    ));

    if (!$ok) {
        die(getErrorStatusWithDummyData('Failed to create an event comment.'));
    } else {
        $eventCommentId = $conn->lastInsertId();
        echo returnJSONsuccess(array(
            'comment_id' => $eventCommentId
        ));
    }
    $conn = null;
} catch (PDOException $e) {
    DBLogger::log(LOGGER_ERR, debug_backtrace(), $e->getMessage());
    die(getErrorStatusWithDummyData('שגיאת מסד נתונים בשמירת התגובה.'));
}
