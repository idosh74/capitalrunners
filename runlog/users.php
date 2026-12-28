<?php
require_once 'php/html_page_init.php';
$isAdmin = ($memberAuthentication->isAdmin() == 1);
if (!$isAdmin) {
    header('Location: user_settings.php');
    exit;
}
$loggedMemberId = (int)$memberAuthentication->getMemberId();
?>
<!DOCTYPE HTML>
<html dir="RTL">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - ניהול משתמשים</title>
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
.adm_users_wrap {
    width: 94%;
    max-width: 1080px;
    margin: 22px auto 54px;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    box-sizing: border-box;
}

.adm_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 20px;
    padding: 22px 24px;
    box-shadow: 0 10px 26px rgba(76, 29, 149, 0.06);
}

.adm_header_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f3e8ff;
}

.adm_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 23px;
    font-weight: 800;
    color: #2e1065;
    margin: 0;
}

.adm_sub {
    font-size: 13.5px;
    color: #64748b;
    margin-top: 3px;
}

.adm_btn_primary {
    min-height: 38px;
    padding: 6px 18px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 5px 14px rgba(109, 40, 217, 0.25);
}

.adm_btn_secondary {
    min-height: 34px;
    padding: 4px 13px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #faf5ff;
    color: #5b21b6;
    font-family: "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.adm_btn_danger {
    min-height: 32px;
    padding: 3px 12px;
    border-radius: 999px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #b91c1c;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}

.adm_filters_bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 16px;
    padding: 12px 14px;
    border-radius: 14px;
    background: #faf5ff;
    border: 1px solid #ede9fe;
}

.adm_filters_bar input[type="search"],
.adm_filters_bar select {
    min-height: 36px;
    padding: 5px 12px;
    border: 1px solid #d8b4fe;
    border-radius: 999px;
    background: #ffffff;
    font-family: "Assistant", sans-serif;
    font-size: 14px;
    font-weight: 600;
}

.adm_filters_bar input[type="search"] {
    flex: 1;
    min-width: 210px;
}

.adm_count_pill {
    padding: 4px 12px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #ddd6fe;
    color: #4c1d95;
    font-size: 13px;
    font-weight: 800;
}

/* טופס הוספה / עריכת משתמש */
.adm_editor_panel {
    display: none;
    margin-bottom: 18px;
    padding: 18px 20px;
    border-radius: 16px;
    background: #f8fafc;
    border: 1px solid #c4b5fd;
}

.adm_form_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
    margin-bottom: 14px;
}

.adm_field {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.adm_field label {
    font-size: 13px;
    font-weight: 700;
    color: #4c1d95;
}

.adm_field input {
    min-height: 38px;
    padding: 6px 12px;
    border: 1px solid #d8b4fe;
    border-radius: 11px;
    background: #ffffff;
    font-family: "Assistant", sans-serif;
    font-size: 14.5px;
    font-weight: 600;
}

.adm_field input[type="date"],
.adm_field input[type="email"] {
    direction: ltr;
    text-align: right;
}

.adm_checks_row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    padding: 10px 12px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    margin-bottom: 14px;
}

.adm_check_lbl {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
    cursor: pointer;
}

/* טבלת המשתמשים */
.adm_table_scroll {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #ede9fe;
    border-radius: 16px;
}

.adm_table {
    width: 100%;
    border-collapse: collapse;
    direction: rtl;
    font-size: 14.5px;
}

.adm_table thead th {
    background: linear-gradient(180deg, #faf5ff 0%, #f3e8ff 100%);
    color: #4c1d95;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    text-align: right;
    padding: 12px 12px;
    border-bottom: 1px solid #e9d5ff;
    white-space: nowrap;
}

.adm_table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.12s ease;
}

.adm_table tbody tr:hover {
    background-color: #fdf4ff;
}

.adm_table tbody tr.is-inactive {
    opacity: 0.62;
    background: #f8fafc;
}

.adm_table tbody td {
    padding: 10px 12px;
    vertical-align: middle;
}

.adm_role_badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    margin-right: 4px;
}

.adm_role_badge.role-active { background: #dcfce7; color: #15803d; }
.adm_role_badge.role-inactive { background: #f1f5f9; color: #64748b; }
.adm_role_badge.role-admin { background: #fce7f3; color: #be185d; }
.adm_role_badge.role-coach { background: #ede9fe; color: #5b21b6; }

@media screen and (max-width: 767px) {
    .adm_users_wrap {
        width: auto;
        margin: 12px 12px 36px;
    }
    .adm_card {
        padding: 16px 14px;
    }
}

.adm_reset_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(18, 7, 33, 0.72);
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.adm_reset_modal_backdrop.is-open {
    display: flex;
}
.adm_reset_modal_box {
    width: 100%;
    max-width: 500px;
    background: #ffffff;
    border-radius: 20px;
    border: 1px solid #d8b4fe;
    box-shadow: 0 20px 50px rgba(26, 11, 46, 0.35);
    overflow: hidden;
    direction: rtl;
    text-align: right;
    font-family: "Assistant", sans-serif;
}
.adm_reset_modal_head {
    background: linear-gradient(135deg, #4c1d95 0%, #be185d 100%);
    color: #ffffff;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.adm_reset_modal_body {
    padding: 18px 20px 20px;
}
.adm_reset_link_input {
    width: 100%;
    box-sizing: border-box;
    padding: 9px 12px;
    border-radius: 10px;
    border: 1px solid #d8b4fe;
    background: #faf5ff;
    font-family: monospace;
    font-size: 12.5px;
    color: #3b0764;
    direction: ltr;
    margin: 10px 0 14px;
}

</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="adm_users_wrap">
    <section class="adm_card">
        <div class="adm_header_row">
            <div>
                <h1 class="adm_title">ניהול משתמשים (אדמין בלבד)</h1>
                <div class="adm_sub">הוספה, עריכה, שליחת איפוס סיסמה למייל, השבתה והסרה של מתאמני המועדון</div>
            </div>
            <button type="button" class="adm_btn_primary" onclick="openAdminUserEditor(0);">+ הוספת משתמש חדש</button>
        </div>

        <!-- פאנל הוספה / עריכה -->
        <div id="admEditorPanel" class="adm_editor_panel">
            <h3 id="admEditorTitle" style="font-family:'Rubik',sans-serif; font-size:17px; font-weight:800; color:#4c1d95; margin:0 0 12px;">הוספת משתמש</h3>
            <input type="hidden" id="admUserId" value="0">

            <div class="adm_form_grid">
                <div class="adm_field">
                    <label for="admUserName">שם מלא *</label>
                    <input type="text" id="admUserName" placeholder="שם פרטי ומשפחה">
                </div>
                <div class="adm_field">
                    <label for="admEmail">אימייל (שם משתמש לכניסה) *</label>
                    <input type="email" id="admEmail" placeholder="name@example.com">
                </div>
                <div class="adm_field">
                    <label for="admPassword" id="admPasswordLabel">סיסמה *</label>
                    <input type="password" id="admPassword" placeholder="סיסמת כניסה" autocomplete="new-password">
                </div>
                <div class="adm_field">
                    <label for="admBirthday">תאריך לידה</label>
                    <input type="date" id="admBirthday">
                </div>
            </div>

            <div class="adm_checks_row">
                <label class="adm_check_lbl">
                    <input type="checkbox" id="admActiveRunner" checked>
                    <span>מתאמן פעיל (מוצג ברשימות הקבוצה)</span>
                </label>
                <label class="adm_check_lbl">
                    <input type="checkbox" id="admShowWeight">
                    <span>הצג שדה משקל ביומן</span>
                </label>
                <label class="adm_check_lbl">
                    <input type="checkbox" id="admTwoDecimalDistance">
                    <span>מרחק ב-2 ספרות עשרוניות (10.00)</span>
                </label>
                <label class="adm_check_lbl">
                    <input type="checkbox" id="admIsCoach">
                    <span>הרשאת מאמן</span>
                </label>
                <label class="adm_check_lbl">
                    <input type="checkbox" id="admIsAdmin">
                    <span>הרשאת מנהל מערכת (Admin)</span>
                </label>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <div>
                    <button type="button" id="admDeleteUserBtn" class="adm_btn_danger" style="display:none;" onclick="deleteAdminUserFromEditor();">הסר משתמש מהמערכת</button>
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="adm_btn_secondary" onclick="$('#admEditorPanel').slideUp(150);">ביטול</button>
                    <button type="button" class="adm_btn_primary" onclick="saveAdminUser();">שמירת משתמש ✓</button>
                </div>
            </div>
        </div>

        <!-- סרגל חיפוש וסינון -->
        <div class="adm_filters_bar">
            <input type="search" id="admSearchInput" placeholder="חיפוש לפי שם או אימייל..." autocomplete="off">
            <select id="admStatusFilter">
                <option value="all">כל המשתמשים</option>
                <option value="active">פעילים בלבד</option>
                <option value="inactive">לא פעילים בלבד</option>
                <option value="staff">מאמנים ואדמינים</option>
            </select>
            <span id="admUsersCount" class="adm_count_pill">0 משתמשים</span>
        </div>

        <div class="adm_table_scroll">
            <table class="adm_table">
                <thead>
                    <tr>
                        <th>שם</th>
                        <th>סטטוס והרשאות</th>
                        <th>אימייל</th>
                        <th>סיסמה</th>
                        <th>תאריך לידה</th>
                        <th>משקל</th>
                        <th>דיוק ק״מ</th>
                        <th>פעולות</th>
                    </tr>
                </thead>
                <tbody id="admUsersTbody">
                    <tr><td colspan="8" style="text-align:center; padding:24px; color:#6d28d9; font-weight:700;">טוען רשימת משתמשים...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<div id="admResetLinkModal" class="adm_reset_modal_backdrop" onclick="closeAdmResetModal()">
    <div class="adm_reset_modal_box" onclick="event.stopPropagation()">
        <div class="adm_reset_modal_head">
            <strong style="font-family:'Rubik',sans-serif; font-size:17px;">🔑 איפוס סיסמה למתאמן</strong>
            <button type="button" onclick="closeAdmResetModal()" style="border:none;background:rgba(255,255,255,0.2);color:#fff;width:28px;height:28px;border-radius:50%;cursor:pointer;font-weight:800;">✕</button>
        </div>
        <div class="adm_reset_modal_body">
            <div id="admResetStatusText" style="font-size:14.5px; line-height:1.55; color:#1e293b; font-weight:600;"></div>
            <div style="font-size:12.5px; color:#64748b; margin-top:8px;">קישור אישי לבחירת סיסמה חדשה (תקף ל-60 דקות — ניתן גם להעתיק או לשלוח בוואטסאפ):</div>
            <input type="text" id="admResetDirectInput" class="adm_reset_link_input" readonly onclick="this.select();">
            <div style="display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end;">
                <button type="button" id="admBtnCopyResetLink" class="adm_btn_secondary">📋 העתק קישור</button>
                <button type="button" id="admBtnWaResetLink" class="adm_btn_primary" style="background:#16a34a;">💬 שלח בוואטסאפ</button>
                <button type="button" class="adm_btn_secondary" onclick="closeAdmResetModal()">סגור</button>
            </div>
        </div>
    </div>
</div>


<script type="text/javascript">
var gAdminUsers = [];
var gAdminUsersById = {};
var gLoggedAdminId = <?php echo $loggedMemberId; ?>;

function fmtIsoToHebDate(iso) {
    if (!iso) return '—';
    var p = String(iso).split('-');
    return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : iso;
}

function loadAdminUsers() {
    $.ajax({
        url: 'php/user_settings_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'admin_list_users' },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('שגיאה בטעינת המשתמשים: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            gAdminUsers = res.data.users || [];
            gAdminUsersById = {};
            $.each(gAdminUsers, function (_, u) {
                gAdminUsersById[u.user_id] = u;
            });
            renderAdminUsersTable();
        }
    });
}

function renderAdminUsersTable() {
    var q = $.trim($('#admSearchInput').val() || '').toLowerCase();
    var st = $('#admStatusFilter').val() || 'all';

    var filtered = $.grep(gAdminUsers, function (u) {
        if (st === 'active' && u.active_runner !== 1) return false;
        if (st === 'inactive' && u.active_runner === 1) return false;
        if (st === 'staff' && u.is_admin !== 1 && u.is_coach !== 1) return false;
        if (q) {
            var hay = (String(u.member_name) + ' ' + String(u.email)).toLowerCase();
            if (hay.indexOf(q) === -1) return false;
        }
        return true;
    });

    $('#admUsersCount').text(filtered.length + ' משתמשים');
    var $tb = $('#admUsersTbody').empty();

    if (!filtered.length) {
        $tb.append('<tr><td colspan="8" style="text-align:center; padding:24px; color:#64748b; font-weight:700;">לא נמצאו משתמשים התואמים לחיפוש</td></tr>');
        return;
    }

    $.each(filtered, function (_, u) {
        var $tr = $('<tr></tr>').toggleClass('is-inactive', u.active_runner !== 1);
        $tr.append($('<td style="font-weight:800; color:#2e1065;"></td>').text(u.member_name));

        var $rolesTd = $('<td></td>');
        if (u.active_runner === 1) {
            $rolesTd.append('<span class="adm_role_badge role-active">פעיל</span>');
        } else {
            $rolesTd.append('<span class="adm_role_badge role-inactive">לא פעיל</span>');
        }
        if (u.is_admin === 1) {
            $rolesTd.append('<span class="adm_role_badge role-admin">אדמין</span>');
        }
        if (u.is_coach === 1) {
            $rolesTd.append('<span class="adm_role_badge role-coach">מאמן</span>');
        }
        $tr.append($rolesTd);

        $tr.append($('<td dir="ltr" style="text-align:right;"></td>').text(u.email || '—'));
        $tr.append($('<td dir="ltr" style="text-align:right; font-family:monospace; color:#94a3b8;"></td>').text(u.has_password ? '••••••••' : 'לא הוגדרה'));
        $tr.append($('<td></td>').text(fmtIsoToHebDate(u.birthday_iso)));
        $tr.append($('<td></td>').text(u.show_weight === 1 ? 'מוצג' : 'מוסתר'));
        $tr.append($('<td></td>').html(u.two_decimal_distance === 1 ? '<span class="adm_role_badge role-coach" style="margin:0;">10.00</span>' : '<span style="color:#64748b;">10.0</span>'));

        var $actTd = $('<td style="white-space:nowrap;"></td>');

        var $editBtn = $('<button type="button" class="adm_btn_secondary" style="margin-left:6px;">עריכה</button>');
        $editBtn.on('click', function () { openAdminUserEditor(u.user_id); });
        $actTd.append($editBtn);

        var $resetBtn = $('<button type="button" class="adm_btn_secondary" style="margin-left:6px;" title="שלח קישור איפוס סיסמה למייל">✉️ איפוס למייל</button>');
        $resetBtn.on('click', function () { adminSendResetEmail(u.user_id, u.member_name, u.email); });
        $actTd.append($resetBtn);

        if (u.user_id !== gLoggedAdminId) {
            var $delBtn = $('<button type="button" class="adm_btn_danger">הסר</button>');
            $delBtn.on('click', function () { confirmDeleteUser(u.user_id, u.member_name); });
            $actTd.append($delBtn);
        }
        $tr.append($actTd);

        $tb.append($tr);
    });
}

function openAdminUserEditor(userId) {
    if (userId > 0 && gAdminUsersById[userId]) {
        var u = gAdminUsersById[userId];
        $('#admEditorTitle').text('עריכת משתמש: ' + u.member_name);
        $('#admUserId').val(u.user_id);
        $('#admUserName').val(u.member_name);
        $('#admEmail').val(u.email);
        $('#admPassword').val('').attr('placeholder', 'השאר ריק לשמירת הסיסמה הקיימת');
        $('#admPasswordLabel').text('החלפת סיסמה (אופציונלי)');
        $('#admBirthday').val(u.birthday_iso || '');
        $('#admActiveRunner').prop('checked', u.active_runner === 1);
        $('#admShowWeight').prop('checked', u.show_weight === 1);
        $('#admTwoDecimalDistance').prop('checked', u.two_decimal_distance === 1);
        $('#admIsCoach').prop('checked', u.is_coach === 1);
        $('#admIsAdmin').prop('checked', u.is_admin === 1);
        $('#admDeleteUserBtn').toggle(u.user_id !== gLoggedAdminId);
    } else {
        $('#admEditorTitle').text('הוספת משתמש חדש');
        $('#admUserId').val(0);
        $('#admUserName, #admEmail, #admPassword, #admBirthday').val('');
        $('#admPassword').attr('placeholder', 'סיסמת כניסה ראשונית');
        $('#admPasswordLabel').text('סיסמה *');
        $('#admActiveRunner').prop('checked', true);
        $('#admShowWeight, #admTwoDecimalDistance, #admIsCoach, #admIsAdmin').prop('checked', false);
        $('#admDeleteUserBtn').hide();
    }
    $('#admEditorPanel').slideDown(160);
    $('html, body').animate({ scrollTop: $('#admEditorPanel').offset().top - 24 }, 200);
}

function saveAdminUser() {
    var payload = {
        action: 'admin_save_user',
        user_id: $('#admUserId').val(),
        user_name: $.trim($('#admUserName').val()),
        email: $.trim($('#admEmail').val()),
        member_num: $.trim($('#admPassword').val()),
        birthday: $('#admBirthday').val(),
        active_runner: $('#admActiveRunner').is(':checked') ? 1 : 0,
        show_weight: $('#admShowWeight').is(':checked') ? 1 : 0,
        two_decimal_distance: $('#admTwoDecimalDistance').is(':checked') ? 1 : 0,
        is_coach: $('#admIsCoach').is(':checked') ? 1 : 0,
        is_admin: $('#admIsAdmin').is(':checked') ? 1 : 0
    };

    var isNewUser = (parseInt(payload.user_id, 10) || 0) <= 0;
    if (!payload.user_name || !payload.email || (isNewUser && !payload.member_num)) {
        alert(isNewUser ? 'נא למלא שם מלא, אימייל וסיסמה ראשונית' : 'נא למלא שם מלא ואימייל');
        return;
    }

    $.post('php/user_settings_api.php', payload, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#admEditorPanel').slideUp(150);
        loadAdminUsers();
    }, 'json');
}

function deleteAdminUserFromEditor() {
    var uid = parseInt($('#admUserId').val(), 10);
    var u = gAdminUsersById[uid];
    if (u) {
        confirmDeleteUser(u.user_id, u.member_name);
    }
}

function confirmDeleteUser(userId, memberName) {
    if (!confirm('האם להסיר את המשתמש "' + memberName + '" מהמערכת?\n(אם ברצונך רק להסתיר אותו מרשימות פעילות ולשמור על ההיסטוריה, עדיף לערוך אותו ולהוריד סימון מ"מתאמן פעיל")')) {
        return;
    }
    $.post('php/user_settings_api.php', {
        action: 'admin_delete_user',
        user_id: userId,
        force_delete: 0
    }, function (res) {
        if (!res) return;
        if (res.status.ecode === 2) {
            var evCount = (res.data && res.data.events_count) ? res.data.events_count : '';
            if (confirm('שים לב: ל"' + memberName + '" קיימים ' + evCount + ' אימונים שמורים במערכת.\nמחיקה מלאה תמחק גם את כל האימונים שלו לצמיתות!\nהאם למחוק בכל זאת לצמיתות?')) {
                $.post('php/user_settings_api.php', {
                    action: 'admin_delete_user',
                    user_id: userId,
                    force_delete: 1
                }, function (res2) {
                    if (!res2 || res2.status.ecode !== 0) {
                        alert('המחיקה נכשלה: ' + (res2 && res2.status ? res2.status.emessage : ''));
                        return;
                    }
                    $('#admEditorPanel').slideUp(150);
                    loadAdminUsers();
                }, 'json');
            }
            return;
        }
        if (res.status.ecode !== 0) {
            alert('המחיקה נכשלה: ' + res.status.emessage);
            return;
        }
        $('#admEditorPanel').slideUp(150);
        loadAdminUsers();
    }, 'json');
}

function closeAdmResetModal() {
    $('#admResetLinkModal').removeClass('is-open');
}

function adminSendResetEmail(userId, memberName, email) {
    if (!email) {
        alert('למשתמש "' + memberName + '" לא מוגדרת כתובת אימייל.');
        return;
    }
    if (!confirm('לשלוח מייל איפוס סיסמה ל-' + memberName + ' (' + email + ')?')) {
        return;
    }
    $.post('php/password_reset_api.php', {
        action: 'admin_send_reset',
        user_id: userId
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('שליחת האיפוס נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        var d = res.data || {};
        var link = d.reset_link || '';
        var modeBadge = (d.delivery_mode === 'smtp')
            ? ('✓ נשלח דרך Gmail SMTP המאומת (' + (d.sender_from || 'capitalrunners8@gmail.com') + ') אל <strong>' + $('<div>').text(d.email).html() + '</strong>.')
            : (d.mail_sent
                ? ('✉️ נשלחה בקשת דיוור מהשרת (' + (d.sender_from || 'noreply@cp-runners.com') + ') אל <strong>' + $('<div>').text(d.email).html() + '</strong>.<br><span style="font-size:12.5px;color:#b45309;">טיפ: לשליחה ישירה ומובטחת מ-capitalrunners8@gmail.com הגדר סיסמת אפליקציה בקובץ smtp_config.php.</span>')
                : ('⚠️ שרת הדואר המקומי לא אישר שליחה אוטומטית, אך קישור האיפוס האישי נוצר ומוכן לשליחה:'));
        if (d.smtp_error) {
            modeBadge += '<br><span style="font-size:12px;color:#b91c1c;">שגיאת SMTP: ' + $('<div>').text(d.smtp_error).html() + '</span>';
        }

        $('#admResetStatusText').html(modeBadge);
        $('#admResetDirectInput').val(link);

        $('#admBtnCopyResetLink').off('click').on('click', function () {
            var $b = $(this);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link);
            } else {
                $('#admResetDirectInput')[0].select();
                document.execCommand('copy');
            }
            $b.text('✓ הועתק!');
            setTimeout(function () { $b.text('📋 העתק קישור'); }, 1800);
        });

        $('#admBtnWaResetLink').off('click').on('click', function () {
            var msg = 'היי ' + (d.member_name || memberName) + ', הנה קישור אישי לבחירת סיסמה חדשה ליומן הריצות של רצי הבירה (תקף לשעה הקרובה):\n' + link;
            window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
        });

        $('#admResetLinkModal').addClass('is-open');
    }, 'json');
}

$(document).ready(function () {
    loadAdminUsers();
    $('#admSearchInput, #admStatusFilter').on('input change', renderAdminUsersTable);
});
</script>
</body>
</html>
