<?php
error_reporting(0);
require_once 'php/constants.php';
$token = isset($_GET['token']) ? trim($_GET['token']) : '';
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - איפוס סיסמה</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<script src="./js/jquery.min.js" type="text/javascript"></script>

<style>
body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
    font-family: "Assistant", sans-serif;
    background: radial-gradient(circle at top right, #4c1d95 0%, #1e1b4b 55%, #0f172a 100%);
    color: #1e1b4b;
}

.rp_card {
    width: 100%;
    max-width: 450px;
    background: #ffffff;
    border-radius: 22px;
    padding: 30px 28px;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
    box-sizing: border-box;
}

.rp_brand {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
}

.rp_brand img {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    object-fit: cover;
}

.rp_brand_txt {
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #6d28d9;
}

.rp_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 24px;
    font-weight: 800;
    color: #2e1065;
    margin: 0 0 6px;
}

.rp_sub {
    font-size: 14.5px;
    color: #64748b;
    line-height: 1.5;
    margin: 0 0 20px;
}

.rp_field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 14px;
}

.rp_field label {
    font-size: 13.5px;
    font-weight: 700;
    color: #334155;
}

.rp_field input {
    min-height: 44px;
    padding: 8px 14px;
    border: 1px solid #d8b4fe;
    border-radius: 12px;
    font-family: "Assistant", sans-serif;
    font-size: 15.5px;
    font-weight: 600;
    color: #1e1b4b;
    outline: none;
    box-sizing: border-box;
}

.rp_field input:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.16);
}

.rp_field input[type="email"] {
    direction: ltr;
    text-align: right;
}

.rp_btn {
    width: 100%;
    min-height: 46px;
    margin-top: 6px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 15.5px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(109, 40, 217, 0.3);
}

.rp_btn:disabled {
    opacity: 0.65;
    cursor: wait;
}

.rp_msg {
    display: none;
    margin-top: 14px;
    padding: 12px 14px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.5;
}

.rp_msg.is-ok {
    display: block;
    background: #ecfdf5;
    border: 1px solid #6ee7b7;
    color: #065f46;
}

.rp_msg.is-err {
    display: block;
    background: #fef2f2;
    border: 1px solid #fca5a5;
    color: #991b1b;
}

.rp_footer {
    margin-top: 20px;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
    text-align: center;
}

.rp_footer a {
    color: #6d28d9;
    text-decoration: none;
    font-weight: 800;
    font-size: 14px;
}
</style>
</head>
<body>

<main class="rp_card">
    <div class="rp_brand">
        <img src="../logo.jpeg" alt="רצי הבירה" onerror="this.style.display='none'">
        <span class="rp_brand_txt">מועדון רצי הבירה • יומן אימונים</span>
    </div>

    <?php if ($token === '') { ?>
        <!-- מצב 1: בקשת קישור איפוס למייל -->
        <h1 class="rp_title">שכחת סיסמה?</h1>
        <p class="rp_sub">הזן/י את כתובת האימייל שאיתה את/ה רשום/ה למערכת ונשלח אליך קישור לבחירת סיסמה חדשה.</p>

        <form id="rpRequestForm" onsubmit="submitResetRequest(); return false;">
            <div class="rp_field">
                <label for="rpEmail">כתובת אימייל</label>
                <input type="email" id="rpEmail" required placeholder="name@example.com" autocomplete="email">
            </div>
            <button type="submit" id="rpReqBtn" class="rp_btn">שלח קישור לאיפוס סיסמה</button>
        </form>
        <div id="rpReqMsg" class="rp_msg"></div>

    <?php } else { ?>
        <!-- מצב 2: בחירת סיסמה חדשה באמצעות הטוקן מהמייל -->
        <h1 class="rp_title">בחירת סיסמה חדשה</h1>
        <p id="rpTokenSub" class="rp_sub">מאמת את קישור האיפוס...</p>

        <form id="rpSetNewForm" style="display:none;" onsubmit="submitNewPassword(); return false;">
            <input type="hidden" id="rpTokenVal" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="rp_field">
                <label for="rpNewPwd">סיסמה חדשה</label>
                <input type="password" id="rpNewPwd" required minlength="3" placeholder="לפחות 3 תווים" autocomplete="new-password">
            </div>
            <div class="rp_field">
                <label for="rpConfPwd">אימות סיסמה חדשה</label>
                <input type="password" id="rpConfPwd" required minlength="3" placeholder="הקלד/י שוב את הסיסמה" autocomplete="new-password">
            </div>
            <button type="submit" id="rpSetBtn" class="rp_btn">עדכון סיסמה וכניסה ✓</button>
        </form>

        <div id="rpSetMsg" class="rp_msg"></div>
        <div id="rpRequestAnotherWrap" style="display:none; margin-top:12px; text-align:center;">
            <a href="reset_password.php" style="color:#be185d; font-weight:800; font-size:14px;">בקשת קישור איפוס חדש ←</a>
        </div>
    <?php } ?>

    <div class="rp_footer">
        <a href="login.php">← חזרה למסך ההתחברות</a>
    </div>
</main>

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
            $('#rpSetNewForm').slideUp(150);
            $msg.addClass('is-ok').html('✓ הסיסמה עודכנה בהצלחה! מעביר אותך למסך ההתחברות...').show();
            setTimeout(function () {
                window.location.href = 'login.php';
            }, 1800);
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
