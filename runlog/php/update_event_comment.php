<?php
error_reporting(0);
ini_set('display_errors', '0');

require_once 'ajax_page_init.php';
require_once 'comment_common.php';

$runner_id = isset($memberAuthentication) ? (int)$memberAuthentication->getMemberId() : 0;
if ($runner_id <= 0) {
    die(getErrorStatus('אינך מחובר למערכת.'));
}

$eventCommentId = isset($_POST['event_comment_id']) ? $_POST['event_comment_id'] : (isset($_GET['event_comment_id']) ? $_GET['event_comment_id'] : null);
$validationResult = validatePositiveInt($eventCommentId);
if (!$validationResult->isValid()) {
    die(getErrorStatus('Invalid event comment id'));
}

$eventComment = getEventComment();

try {
    $conn = getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql = 'UPDATE tl_comments SET comment = :comment WHERE id = :comment_id AND runner_id = :runner_id';
    $sth = $conn->prepare($sql);
    $ok = $sth->execute(array(
        ':comment'    => $eventComment,
        ':comment_id' => (int)$eventCommentId,
        ':runner_id'  => $runner_id
    ));
    if (!$ok) {
        die(getErrorStatusWithDummyData('Failed to update event comment.'));
    } else {
        echo returnJSONsuccess('');
    }
    $conn = null;
} catch (PDOException $e) {
    DBLogger::log(LOGGER_ERR, debug_backtrace(), $e->getMessage());
    die(getErrorStatus('שגיאת מסד נתונים בעדכון התגובה.'));
}
