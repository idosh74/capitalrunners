<?php
require_once 'php/html_page_init.php';
?>
<!DOCTYPE HTML>
<html dir="RTL">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - הגדרות משתמש</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href="./css/runlog.css?v=<?php echo CSS_VERSION;?>" rel="stylesheet" type="text/css"/>

<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>

<style>
.us_wrap {
    width: 94%;
    max-width: 720px;
    margin: 26px auto 54px;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    box-sizing: border-box;
}

.us_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 22px;
    padding: 26px 28px;
    box-shadow: 0 12px 30px rgba(76, 29, 149, 0.07);
}

.us_header {
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid #f3e8ff;
}

.us_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 24px;
    font-weight: 800;
    color: #2e1065;
    margin: 0;
}

.us_subtitle {
    font-size: 14px;
    color: #64748b;
    margin-top: 4px;
}

.us_section_label {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 15.5px;
    font-weight: 700;
    color: #4c1d95;
    margin: 18px 0 10px;
}

.us_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px;
}

.us_field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.us_field label {
    font-size: 13.5px;
    font-weight: 700;
    color: #334155;
}

.us_field input[type="text"],
.us_field input[type="email"],
.us_field input[type="password"],
.us_field input[type="date"] {
    min-height: 42px;
    padding: 8px 14px;
    border: 1px solid #d8b4fe;
    border-radius: 12px;
    background: #ffffff;
    font-family: "Assistant", sans-serif;
    font-size: 15px;
    font-weight: 600;
    color: #1e1b4b;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.us_field input:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14);
}

.us_field input[readonly] {
    background: #f8fafc;
    border-color: #e2e8f0;
    color: #64748b;
}

.us_field input[type="date"],
.us_field input[type="email"] {
    direction: ltr;
    text-align: right;
}

.us_pwd_wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.us_pwd_wrap input {
    width: 100%;
    padding-left: 64px !important;
}

.us_pwd_toggle {
    position: absolute;
    left: 10px;
    background: none;
    border: none;
    color: #6d28d9;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
}

.us_weight_box {
    margin-top: 16px;
    padding: 14px 16px;
    border-radius: 14px;
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
}

.us_weight_info strong {
    display: block;
    font-size: 15px;
    font-weight: 800;
    color: #2e1065;
}

.us_weight_info span {
    font-size: 13px;
    color: #64748b;
}

/* מתג מודרני לעמודת משקל */
.us_switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 28px;
    flex-shrink: 0;
}

.us_switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.us_slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: #cbd5e1;
    transition: 0.2s;
    border-radius: 999px;
}

.us_slider:before {
    position: absolute;
    content: "";
    height: 22px;
    width: 22px;
    left: 3px;
    bottom: 3px;
    background-color: #ffffff;
    transition: 0.2s;
    border-radius: 50%;
    box-shadow: 0 2px 5px rgba(0,0,0,0.18);
}

.us_switch input:checked + .us_slider {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
}

.us_switch input:checked + .us_slider:before {
    transform: translateX(22px);
}

.us_divider {
    height: 1px;
    background: #f3e8ff;
    margin: 22px 0 16px;
}

.us_actions {
    margin-top: 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.us_save_btn {
    min-height: 42px;
    padding: 8px 26px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(109, 40, 217, 0.26);
}

.us_status_msg {
    font-size: 14.5px;
    font-weight: 700;
}

.us_status_msg.is-ok {
    color: #15803d;
}

.us_status_msg.is-err {
    color: #b91c1c;
}

@media screen and (max-width: 767px) {
    .us_wrap {
        width: auto;
        margin: 14px 12px 36px;
    }
    .us_card {
        padding: 18px 16px;
    }
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="us_wrap">
    <section class="us_card">
        <div class="us_header">
            <h1 class="us_title">הגדרות משתמש</h1>
            <div class="us_subtitle">עדכון פרטים אישיים, סיסמת כניסה והעדפות תצוגה ביומן הריצה</div>
        </div>

        <form id="userSettingsForm" onsubmit="saveMySettings(); return false;">
            <div class="us_section_label" style="margin-top:0;">פרטי פרופיל</div>
            <div class="us_grid">
                <div class="us_field">
                    <label for="usMemberName">שם מתאמן/ת</label>
                    <input type="text" id="usMemberName" readonly>
                </div>

                <div class="us_field">
                    <label for="usEmail">כתובת אימייל (לכניסה למערכת) *</label>
                    <input type="email" id="usEmail" required autocomplete="email">
                </div>

                <div class="us_field">
                    <label for="usBirthday">תאריך לידה</label>
                    <input type="date" id="usBirthday">
                </div>
            </div>

            <div class="us_weight_box">
                <div class="us_weight_info">
                    <strong>הצגת שדה "משקל" ביומן האימונים</strong>
                    <span>כאשר האפשרות פעילה, תוצג עמודת הזנת משקל בחלון הוספת/עריכת אימון ריצה</span>
                </div>
                <label class="us_switch" aria-label="הצגת עמודת משקל">
                    <input type="checkbox" id="usShowWeight">
                    <span class="us_slider"></span>
                </label>
            </div>

            <div class="us_weight_box" style="margin-top:10px;">
                <div class="us_weight_info">
                    <strong>הזנת מרחק ב-2 ספרות עשרוניות (10.00 ק״מ)</strong>
                    <span>כאשר האפשרות פעילה, ניתן להזין מרחק וחימום/שחרור בדיוק של שתי ספרות אחרי הנקודה (למשל 10.25 במקום 10.2)</span>
                </div>
                <label class="us_switch" aria-label="הזנת מרחק בשתי ספרות עשרוניות">
                    <input type="checkbox" id="usTwoDecimalDistance">
                    <span class="us_slider"></span>
                </label>
            </div>

            <div class="us_divider"></div>

            <div class="us_section_label">החלפת סיסמה (השאר ריק אם אינך רוצה לשנות סיסמה)</div>
            <div class="us_grid">
                <div class="us_field">
                    <label for="usNewPassword">סיסמה חדשה</label>
                    <div class="us_pwd_wrap">
                        <input type="password" id="usNewPassword" placeholder="הזן סיסמה חדשה..." autocomplete="new-password">
                        <button type="button" class="us_pwd_toggle" onclick="togglePwdField('usNewPassword', this);">הצג</button>
                    </div>
                </div>

                <div class="us_field">
                    <label for="usConfirmPassword">אימות סיסמה חדשה</label>
                    <div class="us_pwd_wrap">
                        <input type="password" id="usConfirmPassword" placeholder="הקלד שוב את הסיסמה החדשה..." autocomplete="new-password">
                        <button type="button" class="us_pwd_toggle" onclick="togglePwdField('usConfirmPassword', this);">הצג</button>
                    </div>
                </div>
            </div>

            <div class="us_actions">
                <span id="usSaveStatus" class="us_status_msg"></span>
                <button type="submit" id="usSaveBtn" class="us_save_btn">שמירת הגדרות ✓</button>
            </div>
        </form>
    </section>
</main>

<script type="text/javascript">
function togglePwdField(inputId, btn) {
    var el = document.getElementById(inputId);
    if (!el) return;
    if (el.type === 'password') {
        el.type = 'text';
        $(btn).text('הסתר');
    } else {
        el.type = 'password';
        $(btn).text('הצג');
    }
}

function loadMySettings() {
    $.ajax({
        url: 'php/user_settings_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'load_me' },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                $('#usSaveStatus').removeClass('is-ok').addClass('is-err').text(res && res.status ? res.status.emessage : 'שגיאה בטעינת הפרטים');
                return;
            }
            var d = res.data;
            $('#usMemberName').val(d.member_name || '');
            $('#usEmail').val(d.email || '');
            $('#usBirthday').val(d.birthday_iso || '');
            $('#usShowWeight').prop('checked', !!d.show_weight);
            $('#usTwoDecimalDistance').prop('checked', !!d.two_decimal_distance);
        }
    });
}

function saveMySettings() {
    var email = $.trim($('#usEmail').val());
    var newPwd = $.trim($('#usNewPassword').val());
    var confPwd = $.trim($('#usConfirmPassword').val());
    var $status = $('#usSaveStatus').removeClass('is-ok is-err').text('');

    if (!email) {
        $status.addClass('is-err').text('נא להזין כתובת אימייל');
        return;
    }
    if (newPwd !== '' && newPwd !== confPwd) {
        $status.addClass('is-err').text('הסיסמה החדשה ואימות הסיסמה אינם תואמים');
        return;
    }

    $('#usSaveBtn').prop('disabled', true);
    $status.text('שומר שינויים...');

    $.ajax({
        url: 'php/user_settings_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_me',
            email: email,
            birthday: $('#usBirthday').val(),
            show_weight: $('#usShowWeight').is(':checked') ? 1 : 0,
            two_decimal_distance: $('#usTwoDecimalDistance').is(':checked') ? 1 : 0,
            new_password: newPwd,
            confirm_password: confPwd
        },
        success: function (res) {
            $('#usSaveBtn').prop('disabled', false);
            if (!res || res.status.ecode !== 0) {
                $status.addClass('is-err').text(res && res.status ? res.status.emessage : 'השמירה נכשלה');
                return;
            }
            $('#usNewPassword, #usConfirmPassword').val('');
            var okTxt = res.data && res.data.password_changed
                ? '✓ ההגדרות והסיסמה החדשה נשמרו בהצלחה!'
                : '✓ ההגדרות נשמרו בהצלחה!';
            $status.addClass('is-ok').text(okTxt);
        },
        error: function () {
            $('#usSaveBtn').prop('disabled', false);
            $status.addClass('is-err').text('שגיאת תקשורת עם השרת');
        }
    });
}

$(document).ready(function () {
    loadMySettings();
});
</script>
</body>
</html>
