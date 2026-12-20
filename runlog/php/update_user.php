<?php
require_once 'ajax_page_init.php';
require_once 'user_common.php';

$isAdmin = ($memberAuthentication->isAdmin() == 1);
$loggedId = (int)$memberAuthentication->getMemberId();
$user = getUser();

// משתמש שאינו אדמין רשאי לעדכן אך ורק את המזהה של עצמו
if (!$isAdmin && (int)$user->user_id !== $loggedId) {
    die(getErrorStatusWithDummyData("Unauthorized user update."));
}

try {
    $conn = getConnection();
    if ($isAdmin) {
        $sql = 'UPDATE tl_runners SET member_name=:member_name,member_num=:member_num,email=:email,birthday=:birthdate,m_show_profile=:active_runner,m_show_weight=:show_weight WHERE id=:id';
        $sth = $conn->prepare($sql);
        $ok = $sth->execute(array(
            ':member_name' => $user->user_name,
            ':member_num' => $user->member_num,
            ':email' => $user->email,
            ':birthdate' => $user->birthdate,
            ':active_runner' => $user->active_runner,
            ':show_weight' => $user->show_weight,
            ':id' => $user->user_id
        ));
    } else {
        $sql = 'UPDATE tl_runners SET member_num=:member_num,email=:email,birthday=:birthdate,m_show_weight=:show_weight WHERE id=:id';
        $sth = $conn->prepare($sql);
        $ok = $sth->execute(array(
            ':member_num' => $user->member_num,
            ':email' => $user->email,
            ':birthdate' => $user->birthdate,
            ':show_weight' => $user->show_weight,
            ':id' => $loggedId
        ));
    }

    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to update user."));
    } else {
        echo returnJSONsuccess("");
    }
    $conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}
