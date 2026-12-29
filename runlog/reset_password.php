<?php
error_reporting(0);
require_once 'php/constants.php';
require_once 'php/member_authentication.php';
$memberAuthentication = new memberAuthentication();

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$prefillEmail = isset($_GET['email']) ? trim($_GET['email']) : '';
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>רצי הבירה - איפוס סיסמה</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="./css/runlog.css?v=<?php echo CSS_VERSION;?>" rel="stylesheet" type="text/css"/>
<script src="./js/jquery.min.js" type="text/javascript"></script>

<style>
#resetContainer {
    width: 100%;
    max-width: 420px;
    margin: 52px auto 48px;
    padding: 28px 26px;
    box-sizing: border-box;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 18px;
    box-shadow: 0 14px 36px rgba(76, 29, 149, 0.10);
    font-family: "Assistant", sans-serif;
}

.rpBrandHeader {
    text-align: center;
    margin-bottom: 20px;
}

.rpBrandHeader img {
    width: 70px;
    height: 70px;
    object-fit: contain;
    border-radius: 16px;
    background: #faf8ff;
    border: 1px solid #e9d5ff;
    padding: 6px;
    margin-bottom: 10px;
}

.rpBrandHeader h1 {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 22px;
    font-weight: 800;
    color: #1e1035;
    margin-bottom: 6px;
}

.rpBrandHeader p {
    font-size: 14.5px;
    color: #6b587b;
    line-height: 1.45;
}

.rpField {
    margin-top: 14px;
    display: flex;
    flex-direction: column;
}

.rpField label {
    display: block;
    font-weight: 700;
    font-size: 14.5px;
    color: #4c1d95;
    margin-bottom: 6px;
}

.rpField input {
    width: 100%;
    min-height: 44px;
    padding: 8px 12px;
    font-size: 16px;
    border: 1px solid #d8b4fe;
    border-radius: 10px;
    background: #faf8ff;
    box-sizing: border-box;
    outline: none;
}

.rpField input:focus {
    background: #ffffff;
    border-color: #6d28d9;
    box-shadow: 0 0 0 3px rgba(192, 132, 252, 0.28);
}

.rpBtn {
    width: 100%;
    min-height: 46px;
    margin-top: 18px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 16.5px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(109, 40, 217, 0.25);
}

.rpBtn:hover {
    background: linear-gradient(135deg, #5b21b6, #7c3aed 45%, #ec4899);
}

.rpBtn:disabled {
    opacity: 0.65;
    cursor: wait;
}

.rpMsg {
    display: none;
    margin-top: 14px;
    padding: 11px 13px;
    border-radius: 10px;
    font-size: 14.5px;
    font-weight: 700;
    line-height: 1.5;
    text-align: right;
}

.rpMsg.is-ok {
    display: block;
    background: #ecfdf5;
    border: 1px solid #6ee7b7;
    color: #065f46;
}

.rpMsg.is-err {
    display: block;
    background: #fef2f2;
    border: 1px solid #fca5a5;
    color: #991b1b;
}

.rpFooter {
    margin-top: 20px;
    padding-top: 14px;
    border-top: 1px solid #f3e8ff;
    text-align: center;
}

.rpFooter a {
    color: #6d28d9;
    text-decoration: none;
    font-weight: 800;
    font-size: 14.5px;
}

.rpFooter a:hover {
    text-decoration: underline;
}

@media screen and (max-width: 767px) {
    #resetContainer {
        width: calc(100% - 24px);
        margin-top: 24px;
        padding: 22px 18px;
    }
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<div id="resetContainer">
    <div class="rpBrandHeader">
        <img src="../logo.jpeg" alt="מועדון רצי הבירה" onerror="this.style.display='none'">
        <?php if ($token === '') { ?>
            <h1>איפוס סיסמה במייל</h1>
            <p>הזן/י את כתובת האימייל שאיתה את/ה רשום/ה ליומן הריצה ונשלח אליך קישור לבחירת סיסמה חדשה.</p>
        <?php } else { ?>
            <h1>בחירת סיסמה חדשה</h1>
            <p id="rpTokenSub">מאמת את קישור האיפוס...</p>
        <?php } ?>
    </div>

    <?php if ($token === '') { ?>
        <form id="rpRequestForm" onsubmit="submitResetRequest(); return false;">
            <div class="rpField">
                <label for="rpEmail">כתובת אימייל</label>
                <input type="email" id="rpEmail" required dir="ltr" placeholder="name@example.com" value="<?php echo htmlspecialchars($prefillEmail, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email">
            </div>
            <button type="submit" id="rpReqBtn" class="rpBtn">שלח קישור לאיפוס סיסמה</button>
        </form>
        <div id="rpReqMsg" class="rpMsg"></div>
    <?php } else { ?>
        <form id="rpSetNewForm" style="display:none;" onsubmit="submitNewPassword(); return false;">
            <input type="hidden" id="rpTokenVal" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="rpField">
                <label for="rpNewPwd">סיסמה חדשה</label>
                <input type="password" id="rpNewPwd" required minlength="3" dir="ltr" placeholder="לפחות 3 תווים" autocomplete="new-password">
            </div>
            <div class="rpField">
                <label for="rpConfPwd">אימות סיסמה חדשה</label>
                <input type="password" id="rpConfPwd" required minlength="3" dir="ltr" placeholder="הקלד/י שוב את הסיסמה" autocomplete="new-password">
            </div>
            <button type="submit" id="rpSetBtn" class="rpBtn">שמירת סיסמה חדשה ✓</button>
        </form>

        <div id="rpSetMsg" class="rpMsg"></div>
        <div id="rpRequestAnotherWrap" style="display:none; margin-top:12px; text-align:center;">
            <a href="reset_password.php" style="color:#be185d; font-weight:800; font-size:14px;">בקשת קישור איפוס חדש ←</a>
        </div>
    <?php } ?>

    <div class="rpFooter">
        <a href="login.php">← חזרה למסך ההתחברות</a>
    </div>
</div>

<script type="text/javascript">
function submitResetRequest() {
    var email = $.trim($('#rpEmail').val());
    var $msg = $('#rpReqMsg').removeClass('is-ok is-err').hide();
    if (!email) return;

    $('#rpReqBtn').prop('disabled', true);
    $.ajax({
        url: 'php/password_reset_api.php',
        type: 'POST',
        dataType: 'json',
        data: { action: 'request_reset', email: email },
        success: function (res) {
            $('#rpReqBtn').prop('disabled', false);
            if (!res || res.status.ecode !== 0) {
                $msg.addClass('is-err').text(res && res.status ? res.status.emessage : 'אירעה שגיאה').show();
                return;
            }
            $('#rpRequestForm').slideUp(150);
            $msg.addClass('is-ok').text(res.data.message).show();
        },
        error: function () {
            $('#rpReqBtn').prop('disabled', false);
            $msg.addClass('is-err').text('שגיאת תקשורת עם השרת').show();
        }
    });
}

function verifyResetTokenOnLoad() {
    var tok = $('#rpTokenVal').val();
    if (!tok) return;

    $.ajax({
        url: 'php/password_reset_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'verify_token', token: tok },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                $('#rpTokenSub').text('לא ניתן להשתמש בקישור זה:');
                $('#rpSetMsg').addClass('is-err').text(res && res.status ? res.status.emessage : 'הקישור פג תוקף').show();
                $('#rpRequestAnotherWrap').show();
                return;
            }
            $('#rpTokenSub').html('שלום <strong>' + $('<div>').text(res.data.member_name).html() + '</strong>, הזן/י סיסמה חדשה לחשבון שלך:');
            $('#rpSetNewForm').slideDown(150);
        },
        error: function () {
            $('#rpSetMsg').addClass('is-err').text('שגיאת תקשורת באימות הקישור').show();
        }
    });
}

function submitNewPassword() {
    var p1 = $.trim($('#rpNewPwd').val());
    var p2 = $.trim($('#rpConfPwd').val());
    var $msg = $('#rpSetMsg').removeClass('is-ok is-err').hide();

    if (p1.length < 3) {
        $msg.addClass('is-err').text('הסיסמה חייבת להכיל לפחות 3 תווים').show();
        return;
    }
    if (p1 !== p2) {
        $msg.addClass('is-err').text('אימות הסיסמה אינו תואם').show();
        return;
    }

    $('#rpSetBtn').prop('disabled', true);
    $.ajax({
        url: 'php/password_reset_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'perform_reset',
            token: $('#rpTokenVal').val(),
            new_password: p1,
            confirm_password: p2
        },
        success: function (res) {
            $('#rpSetBtn').prop('disabled', false);
            if (!res || res.status.ecode !== 0) {
                $msg.addClass('is-err').text(res && res.status ? res.status.emessage : 'איפוס הסיסמה נכשל').show();
                return;
            }
            window.location.href = 'login.php?reset=success';
        },
        error: function () {
            $('#rpSetBtn').prop('disabled', false);
            $msg.addClass('is-err').text('שגיאת תקשורת עם השרת').show();
        }
    });
}

$(function () {
    if ($('#rpTokenVal').length) {
        verifyResetTokenOnLoad();
    }
});
</script>
</body>
</html>
