<?php
require_once 'ajax_page_init.php';
require_once 'user_common.php';

$isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
$loggedId = (int)$memberAuthentication->getMemberId();
if ($loggedId <= 0) {
    die(getErrorStatusWithDummyData("Unauthorized: not logged in."));
}

$user = getUser();
$targetUserId = isset($user->user_id) ? (int)$user->user_id : 0;

// משתמש שאינו אדמין רשאי לעדכן אך ורק את המזהה של עצמו (חסימת IDOR)
if (!$isAdmin && $targetUserId !== $loggedId) {
    die(getErrorStatusWithDummyData("Unauthorized user update."));
}

$email = isset($user->email) ? trim((string)$user->email) : '';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die(getErrorStatusWithDummyData("Invalid email address."));
}

try {
    $conn = getConnection();

    $stDup = $conn->prepare("SELECT id FROM tl_runners WHERE LOWER(email) = LOWER(:em) AND id <> :id LIMIT 1");
    $stDup->execute(array(':em' => $email, ':id' => ($isAdmin ? $targetUserId : $loggedId)));
    if ($stDup->fetch(PDO::FETCH_ASSOC)) {
        die(getErrorStatusWithDummyData("Email already belongs to another user."));
    }

    $pwd = isset($user->member_num) ? trim((string)$user->member_num) : '';

    if ($isAdmin) {
        if ($pwd !== '') {
            $sql = 'UPDATE tl_runners SET member_name=:member_name,member_num=:member_num,email=:email,birthday=:birthdate,m_show_profile=:active_runner,m_show_weight=:show_weight WHERE id=:id';
            $sth = $conn->prepare($sql);
            $ok = $sth->execute(array(
                ':member_name'   => trim((string)$user->user_name),
                ':member_num'    => $pwd,
                ':email'         => $email,
                ':birthdate'     => $user->birthdate,
                ':active_runner' => (int)$user->active_runner,
                ':show_weight'   => (int)$user->show_weight,
                ':id'            => $targetUserId
            ));
        } else {
            $sql = 'UPDATE tl_runners SET member_name=:member_name,email=:email,birthday=:birthdate,m_show_profile=:active_runner,m_show_weight=:show_weight WHERE id=:id';
            $sth = $conn->prepare($sql);
            $ok = $sth->execute(array(
                ':member_name'   => trim((string)$user->user_name),
                ':email'         => $email,
                ':birthdate'     => $user->birthdate,
                ':active_runner' => (int)$user->active_runner,
                ':show_weight'   => (int)$user->show_weight,
                ':id'            => $targetUserId
            ));
        }
    } else {
        if ($pwd !== '') {
            $sql = 'UPDATE tl_runners SET member_num=:member_num,email=:email,birthday=:birthdate,m_show_weight=:show_weight WHERE id=:id';
            $sth = $conn->prepare($sql);
            $ok = $sth->execute(array(
                ':member_num'  => $pwd,
                ':email'       => $email,
                ':birthdate'   => $user->birthdate,
                ':show_weight' => (int)$user->show_weight,
                ':id'          => $loggedId
            ));
        } else {
            $sql = 'UPDATE tl_runners SET email=:email,birthday=:birthdate,m_show_weight=:show_weight WHERE id=:id';
            $sth = $conn->prepare($sql);
            $ok = $sth->execute(array(
                ':email'       => $email,
                ':birthdate'   => $user->birthdate,
                ':show_weight' => (int)$user->show_weight,
                ':id'          => $loggedId
            ));
        }
    }

    if (!$ok) {
        die(getErrorStatusWithDummyData("Failed to update user."));
    } else {
        echo returnJSONsuccess("");
    }
    $conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData("Database update failed."));
}
