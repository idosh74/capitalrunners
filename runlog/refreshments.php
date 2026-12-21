<?php
require_once 'php/html_page_init.php';
$isAdmin = ($memberAuthentication->isAdmin() == 1);
$loggedMemberId = (int)$memberAuthentication->getMemberId();
?>
<!DOCTYPE HTML>
<html dir="RTL">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - מביאי כיבוד</title>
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
.rf_wrap {
    width: 94%;
    max-width: 1080px;
    margin: 22px auto 52px;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    box-sizing: border-box;
}

.rf_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 20px;
    padding: 22px 24px;
    margin-bottom: 22px;
    box-shadow: 0 10px 26px rgba(76, 29, 149, 0.06);
}

.rf_header_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f3e8ff;
}

.rf_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 23px;
    font-weight: 800;
    color: #2e1065;
    margin: 0;
}

.rf_subtitle {
    font-size: 13.5px;
    color: #64748b;
    margin-top: 3px;
}

.rf_toolbar {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.rf_btn_primary {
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
    box-shadow: 0 5px 14px rgba(109, 40, 217, 0.24);
}

.rf_btn_secondary {
    min-height: 36px;
    padding: 5px 14px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #faf5ff;
    color: #5b21b6;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
}

.rf_btn_secondary.is-active {
    background: #5b21b6;
    border-color: #5b21b6;
    color: #ffffff;
}

.rf_btn_approve {
    min-height: 34px;
    padding: 4px 14px;
    border-radius: 999px;
    border: none;
    background: #16a34a;
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.rf_btn_danger {
    min-height: 30px;
    padding: 3px 11px;
    border-radius: 999px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #b91c1c;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}

.rf_swap_trigger_btn {
    min-height: 28px;
    padding: 3px 11px;
    border-radius: 999px;
    border: 1px solid #c084fc;
    background: #ffffff;
    color: #6d28d9;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
    margin-right: 6px;
    transition: all 0.14s ease;
}

.rf_swap_trigger_btn:hover {
    background: #6d28d9;
    color: #ffffff;
}

/* אזור בקשות החלפה פעילות של המשתמש */
.rf_swaps_box {
    display: none;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 18px;
}

.rf_swap_notice {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 13px 16px;
    border-radius: 14px;
    background: #fdf4ff;
    border: 1px solid #e879f9;
}

.rf_swap_notice.is-outgoing {
    background: #f8fafc;
    border-color: #cbd5e1;
}

.rf_swap_notice_txt {
    flex: 1;
    font-size: 14.5px;
    font-weight: 700;
    color: #1e1b4b;
    line-height: 1.45;
}

.rf_swap_notice_actions {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

/* טופס שיבוץ אדמין + טופס בקשת החלפה למתאמן */
.rf_editor_box {
    display: none;
    margin-bottom: 18px;
    padding: 16px 18px;
    border-radius: 16px;
    background: #faf5ff;
    border: 1px solid #d8b4fe;
}

.rf_form_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 12px;
    margin-bottom: 12px;
}

.rf_field {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.rf_field label {
    font-size: 13px;
    font-weight: 700;
    color: #4c1d95;
}

.rf_field input,
.rf_field select {
    min-height: 38px;
    padding: 6px 12px;
    border: 1px solid #d8b4fe;
    border-radius: 12px;
    background: #ffffff;
    font-family: "Assistant", sans-serif;
    font-size: 14.5px;
    font-weight: 600;
    color: #1e1b4b;
    box-sizing: border-box;
}

.rf_field input[type="date"] {
    direction: ltr;
    text-align: center;
}

/* טבלת מביאי הכיבוד */
.rf_table_wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #ede9fe;
    border-radius: 16px;
    background: #ffffff;
}

.rf_table {
    width: 100%;
    border-collapse: collapse;
    direction: rtl;
    font-size: 15px;
}

.rf_table thead th {
    background: linear-gradient(180deg, #faf5ff 0%, #f3e8ff 100%);
    color: #4c1d95;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    text-align: right;
    padding: 13px 14px;
    border-bottom: 1px solid #e9d5ff;
    white-space: nowrap;
}

.rf_table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.12s ease;
}

.rf_table tbody tr:last-child {
    border-bottom: none;
}

.rf_table tbody tr:hover {
    background-color: #fdf4ff;
}

.rf_table tbody tr.is-my-turn {
    background-color: #fdf2f8;
}

.rf_table tbody td {
    padding: 13px 14px;
    vertical-align: middle;
    color: #1e293b;
}

.rf_date_cell {
    font-weight: 800;
    color: #2e1065;
    white-space: nowrap;
}

.rf_day_sub {
    display: inline-block;
    margin-right: 6px;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

.rf_runner_chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #1e293b;
    font-weight: 700;
    font-size: 14px;
}

.rf_runner_chip.is-me {
    background: #fce7f3;
    border-color: #f472b6;
    color: #9d174d;
    font-weight: 800;
}

.rf_status_badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
    background: #f3e8ff;
    color: #6d28d9;
    white-space: nowrap;
}

.rf_status_badge.is-alert-active {
    background: #d91b82;
    color: #ffffff;
}

.rf_notes_txt {
    color: #475569;
    font-size: 13.5px;
}

.rf_admin_actions {
    display: inline-flex;
    gap: 6px;
    white-space: nowrap;
}

@media screen and (max-width: 767px) {
    .rf_wrap {
        width: auto;
        margin: 12px 12px 36px;
    }
    .rf_card {
        padding: 16px 14px;
    }
    .rf_table thead th,
    .rf_table tbody td {
        padding: 10px 9px;
        font-size: 13.5px;
    }
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="rf_wrap">
    <section class="rf_card">
        <div class="rf_header_row">
            <div>
                <h1 class="rf_title">לוח תורנות מביאי כיבוד</h1>
                <div class="rf_subtitle">שיבוץ זוגות מביאי הכיבוד • ניתן לבקש ולאשר החלפת תאריך דו-צדדית בין מתאמנים (ללא צורך באדמין)</div>
            </div>
            <div class="rf_toolbar">
                <button type="button" id="rfTogglePastBtn" class="rf_btn_secondary" onclick="toggleShowPastSchedule();">הצג גם תאריכים שעברו</button>
                <?php if ($isAdmin) { ?>
                <button type="button" class="rf_btn_primary" onclick="openRefreshmentEditor();">+ שיבוץ תאריך חדש</button>
                <?php } ?>
            </div>
        </div>

        <!-- בקשות החלפה שממתינות לי או ששלחתי -->
        <div id="rfSwapsBox" class="rf_swaps_box"></div>

        <!-- חלונית בקשת החלפה דו-צדדית (למתאמן המשובץ בתורנות עתידית) -->
        <div id="rfSwapRequestBox" class="rf_editor_box">
            <h3 id="rfSwapHeading" style="font-family:'Rubik',sans-serif; font-size:16.5px; font-weight:800; color:#4c1d95; margin:0 0 10px;">בקשת החלפת תורנות כיבוד</h3>
            <input type="hidden" id="rfSwapMyScheduleId" value="0">
            <div class="rf_form_grid">
                <div class="rf_field">
                    <label for="rfSwapTargetSelect">עם מי תרצה/י להתחלף? *</label>
                    <select id="rfSwapTargetSelect">
                        <option value="">-- בחר מתאמן/ת ותאריך להחלפה --</option>
                    </select>
                </div>
                <div class="rf_field">
                    <label for="rfSwapNote">הערה קצרה (תוצג במייל ובבאנר למתאמן השני)</label>
                    <input type="text" id="rfSwapNote" maxlength="180" placeholder="למשל: אני במילואים / בחו״ל בשבוע הזה, מתאים לך להתחלף?">
                </div>
            </div>
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                <span style="font-size:12.5px; font-weight:700; color:#6d28d9;">✉️ עם השליחה יישלח מייל אוטומטי ויופיע באנר אישור למתאמן השני. ההחלפה תתבצע אוטומטית ברגע שהוא יאשר.</span>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="rf_btn_secondary" onclick="$('#rfSwapRequestBox').slideUp(150);">ביטול</button>
                    <button type="button" id="rfSubmitSwapBtn" class="rf_btn_primary" onclick="submitSwapRequest();">שלח בקשת החלפה ✓</button>
                </div>
            </div>
        </div>

        <?php if ($isAdmin) { ?>
        <div id="rfEditorBox" class="rf_editor_box">
            <h3 id="rfEditorHeading" style="font-family:'Rubik',sans-serif; font-size:16.5px; font-weight:800; color:#4c1d95; margin:0 0 12px;">שיבוץ מביאי כיבוד לתאריך</h3>
            <input type="hidden" id="rfRowId" value="0">
            <div class="rf_form_grid">
                <div class="rf_field">
                    <label for="rfDate">תאריך *</label>
                    <input type="date" id="rfDate">
                </div>
                <div class="rf_field">
                    <label for="rfRunner1">מביא/ת כיבוד 1 *</label>
                    <select id="rfRunner1">
                        <option value="">-- בחר מתאמן/ת --</option>
                    </select>
                </div>
                <div class="rf_field">
                    <label for="rfRunner2">מביא/ת כיבוד 2 *</label>
                    <select id="rfRunner2">
                        <option value="">-- בחר מתאמן/ת --</option>
                    </select>
                </div>
                <div class="rf_field">
                    <label for="rfNotes">הערה קצרה (אופציונלי)</label>
                    <input type="text" id="rfNotes" placeholder="למשל: ארוכה בפארק / אצטדיון גבעת רם">
                </div>
            </div>
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                <span id="rfAlertPreview" style="font-size:12.5px; font-weight:700; color:#6d28d9;"></span>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="rf_btn_secondary" onclick="$('#rfEditorBox').slideUp(150);">ביטול</button>
                    <button type="button" class="rf_btn_primary" onclick="saveRefreshmentRow();">שמירת שיבוץ ✓</button>
                </div>
            </div>
        </div>
        <?php } ?>

        <div class="rf_table_wrap">
            <table class="rf_table">
                <thead>
                    <tr>
                        <th>תאריך</th>
                        <th>מביא/ת כיבוד 1</th>
                        <th>מביא/ת כיבוד 2</th>
                        <th>הערות / סטטוס והחלפות</th>
                        <?php if ($isAdmin) { ?>
                        <th>ניהול</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody id="rfTableBody">
                    <tr>
                        <td colspan="<?php echo $isAdmin ? 5 : 4; ?>" style="text-align:center; padding:26px; color:#6d28d9; font-weight:700;">טוען לוח מביאי כיבוד...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script type="text/javascript">
var gRfState = {
    isAdmin: <?php echo $isAdmin ? 'true' : 'false'; ?>,
    loggedMemberId: <?php echo $loggedMemberId; ?>,
    showPast: false,
    rowsById: {},
    swappableTargets: [],
    outgoingBySchedId: {},
    runnersLoaded: false
};

function formatDateHebWithDay(iso) {
    if (!iso) return { dateStr: '', dayName: '' };
    var p = String(iso).split('-');
    if (p.length !== 3) return { dateStr: iso, dayName: '' };
    var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    var days = ['יום א׳', 'יום ב׳', 'יום ג׳', 'יום ד׳', 'יום ה׳', 'יום ו׳', 'שבת'];
    return {
        dateStr: p[2] + '/' + p[1] + '/' + p[0],
        dayName: !isNaN(d.getTime()) ? days[d.getDay()] : ''
    };
}

function calcPrevWeekMondayPreview(isoDate) {
    if (!isoDate) return '';
    var p = String(isoDate).split('-');
    if (p.length !== 3) return '';
    var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10), 12, 0, 0);
    if (isNaN(d.getTime())) return '';
    var dow = d.getDay();
    var sun = new Date(d.getTime());
    sun.setDate(d.getDate() - dow);
    var prevMon = new Date(sun.getTime());
    prevMon.setDate(sun.getDate() - 6);
    var dd = ('0' + prevMon.getDate()).slice(-2);
    var mm = ('0' + (prevMon.getMonth() + 1)).slice(-2);
    return dd + '/' + mm + '/' + prevMon.getFullYear();
}

window.loadRefreshmentsSchedule = function () {
    $.ajax({
        url: 'php/refreshments_api.php',
        dataType: 'json',
        cache: false,
        data: {
            action: 'load',
            show_past: gRfState.showPast ? 1 : 0
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('שגיאה בטעינת לוח הכיבוד: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            if (gRfState.isAdmin && !gRfState.runnersLoaded && res.data.runners) {
                populateRunnerSelects(res.data.runners);
                gRfState.runnersLoaded = true;
            }
            gRfState.swappableTargets = res.data.swappable_targets || [];
            renderActiveSwapsBox(res.data.incoming_swaps || [], res.data.outgoing_swaps || []);
            renderRefreshmentsTable(res.data.schedule || []);
        }
    });
};

function populateRunnerSelects(runners) {
    var $s1 = $('#rfRunner1');
    var $s2 = $('#rfRunner2');
    $s1.find('option:not(:first)').remove();
    $s2.find('option:not(:first)').remove();
    $.each(runners, function (_, r) {
        $s1.append($('<option></option>').val(r.id).text(r.name));
        $s2.append($('<option></option>').val(r.id).text(r.name));
    });
}

function renderActiveSwapsBox(incoming, outgoing) {
    var $box = $('#rfSwapsBox').empty();
    gRfState.outgoingBySchedId = {};

    $.each(outgoing, function (_, sw) {
        gRfState.outgoingBySchedId[sw.requester_schedule_id] = sw;
    });

    if (!incoming.length && !outgoing.length) {
        $box.hide();
        return;
    }

    $.each(incoming, function (_, sw) {
        var myDt = formatDateHebWithDay(sw.target_date).dateStr;
        var theirDt = formatDateHebWithDay(sw.requester_date).dateStr;
        var noteHtml = sw.note ? (' <span style="color:#6b21a8;">("' + Utils.htmlEscape(sw.note) + '")</span>') : '';

        var $item = $('<div class="rf_swap_notice"></div>');
        $item.append(
            $('<div class="rf_swap_notice_txt"></div>').html(
                '🔄 <strong>' + Utils.htmlEscape(sw.requester_name) + '</strong> מבקש/ת להחליף איתך תורנות כיבוד: ' +
                'התאריך שלך (<strong>' + myDt + '</strong>) ↔ תמורת התאריך שלו/ה (<strong>' + theirDt + '</strong>)' + noteHtml
            )
        );
        var $acts = $('<div class="rf_swap_notice_actions"></div>');
        var $okBtn = $('<button type="button" class="rf_btn_approve">אשר החלפה ✓</button>');
        $okBtn.on('click', function () { respondToSwapRequest(sw.id, 'approve'); });
        var $noBtn = $('<button type="button" class="rf_btn_danger">דחה ✕</button>');
        $noBtn.on('click', function () { respondToSwapRequest(sw.id, 'reject'); });
        $acts.append($okBtn).append($noBtn);
        $item.append($acts);
        $box.append($item);
    });

    $.each(outgoing, function (_, sw) {
        var myDt = formatDateHebWithDay(sw.requester_date).dateStr;
        var theirDt = formatDateHebWithDay(sw.target_date).dateStr;

        var $item = $('<div class="rf_swap_notice is-outgoing"></div>');
        $item.append(
            $('<div class="rf_swap_notice_txt"></div>').html(
                '⏳ ממתין לאישור של <strong>' + Utils.htmlEscape(sw.target_name) + '</strong> להחלפת התורנות שלך ב-<strong>' + myDt + '</strong> עם התאריך <strong>' + theirDt + '</strong>'
            )
        );
        var $cancelBtn = $('<button type="button" class="rf_btn_danger">ביטול בקשה</button>');
        $cancelBtn.on('click', function () { cancelMySwapRequest(sw.id); });
        $item.append($cancelBtn);
        $box.append($item);
    });

    $box.css('display', 'flex');
}

function openSwapRequestDialog(scheduleId) {
    var row = gRfState.rowsById[scheduleId];
    if (!row) return;

    $('#rfEditorBox').hide();
    var myDt = formatDateHebWithDay(row.event_date);
    $('#rfSwapHeading').text('בקשת החלפה עבור התורנות שלך ב-' + myDt.dateStr + (myDt.dayName ? ' (' + myDt.dayName + ')' : ''));
    $('#rfSwapMyScheduleId').val(scheduleId);
    $('#rfSwapNote').val('');

    var $sel = $('#rfSwapTargetSelect');
    $sel.find('option:not(:first)').remove();

    $.each(gRfState.swappableTargets, function (_, t) {
        if (Number(t.schedule_id) === Number(scheduleId)) return;
        // מניעת הצגת בן הזוג שכבר משובץ איתי באותו תאריך
        if (Number(t.runner_id) === Number(row.runner1_id) || Number(t.runner_id) === Number(row.runner2_id)) return;
        var dtInfo = formatDateHebWithDay(t.event_date);
        var label = dtInfo.dateStr + (dtInfo.dayName ? ' (' + dtInfo.dayName + ')' : '') + ' — ' + t.runner_name;
        $sel.append($('<option></option>').val(t.schedule_id + ':' + t.runner_id).text(label));
    });

    $('#rfSwapRequestBox').slideDown(160);
    $('html, body').animate({ scrollTop: $('#rfSwapRequestBox').offset().top - 24 }, 200);
}

function submitSwapRequest() {
    var mySchedId = parseInt($('#rfSwapMyScheduleId').val(), 10);
    var targetVal = $('#rfSwapTargetSelect').val() || '';
    if (!mySchedId || !targetVal) {
        alert('נא לבחור מתאמן ותאריך להחלפה מתוך הרשימה');
        return;
    }
    var parts = targetVal.split(':');
    var targetSchedId = parseInt(parts[0], 10);
    var targetRunnerId = parseInt(parts[1], 10);

    $('#rfSubmitSwapBtn').prop('disabled', true);
    $.post('php/refreshments_api.php', {
        action: 'request_swap',
        requester_schedule_id: mySchedId,
        target_schedule_id: targetSchedId,
        target_runner_id: targetRunnerId,
        note: $('#rfSwapNote').val()
    }, function (res) {
        $('#rfSubmitSwapBtn').prop('disabled', false);
        if (!res || res.status.ecode !== 0) {
            alert('שליחת הבקשה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#rfSwapRequestBox').slideUp(150);
        window.loadRefreshmentsSchedule();
        alert('✓ בקשת ההחלפה נשלחה! המתאמן השני יקבל מייל והתראת באנר באתר, וברגע שיאשר ההחלפה תתבצע אוטומטית.');
    }, 'json').fail(function () {
        $('#rfSubmitSwapBtn').prop('disabled', false);
        alert('שגיאת תקשורת עם השרת');
    });
}

function respondToSwapRequest(swapId, decision) {
    if (decision === 'reject' && !confirm('לדחות את בקשת ההחלפה?')) {
        return;
    }
    $.post('php/refreshments_api.php', {
        action: 'respond_swap',
        swap_id: swapId,
        decision: decision
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('הפעולה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        window.loadRefreshmentsSchedule();
        if (typeof window.refreshRefreshmentAlertBanner === 'function') {
            window.refreshRefreshmentAlertBanner();
        }
    }, 'json');
}

function cancelMySwapRequest(swapId) {
    if (!confirm('לבטל את בקשת ההחלפה ששלחת?')) return;
    $.post('php/refreshments_api.php', {
        action: 'cancel_swap',
        swap_id: swapId
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('ביטול הבקשה נכשל: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        window.loadRefreshmentsSchedule();
    }, 'json');
}

function renderRefreshmentsTable(rows) {
    var $tbody = $('#rfTableBody').empty();
    gRfState.rowsById = {};
    var colSpan = gRfState.isAdmin ? 5 : 4;

    if (!rows.length) {
        var emptyTxt = gRfState.showPast
            ? 'טרם הוזנו שיבוצי מביאי כיבוד במערכת.'
            : 'אין שיבוצי כיבוד עתידיים כרגע.';
        $tbody.append('<tr><td colspan="' + colSpan + '" style="text-align:center; padding:28px; color:#64748b; font-weight:700;">' + emptyTxt + '</td></tr>');
        return;
    }

    $.each(rows, function (_, row) {
        gRfState.rowsById[row.id] = row;
        var dtInfo = formatDateHebWithDay(row.event_date);
        var isR1Me = (Number(row.runner1_id) === gRfState.loggedMemberId);
        var isR2Me = (Number(row.runner2_id) === gRfState.loggedMemberId);
        var isMine = !!(isR1Me || isR2Me);

        var $tr = $('<tr></tr>').toggleClass('is-my-turn', isMine);

        var $dateTd = $('<td class="rf_date_cell"></td>').text(dtInfo.dateStr);
        if (dtInfo.dayName) {
            $dateTd.append($('<span class="rf_day_sub"></span>').text('(' + dtInfo.dayName + ')'));
        }
        $tr.append($dateTd);

        var $r1Chip = $('<span class="rf_runner_chip"></span>')
            .toggleClass('is-me', isR1Me)
            .text('🥐 ' + (row.runner1_name || '—'));
        $tr.append($('<td></td>').append($r1Chip));

        var $r2Chip = $('<span class="rf_runner_chip"></span>')
            .toggleClass('is-me', isR2Me)
            .text('🍉 ' + (row.runner2_name || '—'));
        $tr.append($('<td></td>').append($r2Chip));

        var $infoTd = $('<td></td>');
        var statusTxt = '';
        if (row.days_until === 0) {
            statusTxt = 'היום!';
        } else if (row.days_until === 1) {
            statusTxt = 'מחר!';
        } else if (row.days_until > 1) {
            statusTxt = 'עוד ' + row.days_until + ' ימים';
        } else {
            statusTxt = 'התקיים';
        }

        if (row.days_until >= 0) {
            var $badge = $('<span class="rf_status_badge"></span>')
                .toggleClass('is-alert-active', !!row.is_alert_window)
                .text(row.is_alert_window ? ('🔔 תזכורת פעילה • ' + statusTxt) : statusTxt);
            $infoTd.append($badge);

            // כפתור בקשת החלפה בשורה העתידית של המתאמן המחובר
            if (isMine) {
                var pendingOut = gRfState.outgoingBySchedId[row.id];
                if (pendingOut) {
                    $infoTd.append($('<span class="rf_status_badge" style="margin-right:6px; background:#fef3c7; color:#92400e;"></span>').text('⏳ ממתין לאישור ' + pendingOut.target_name));
                } else {
                    var $swapBtn = $('<button type="button" class="rf_swap_trigger_btn">🔄 בקש החלפה</button>');
                    $swapBtn.on('click', function () { openSwapRequestDialog(row.id); });
                    $infoTd.append($swapBtn);
                }
            }
        }
        if (row.notes) {
            $infoTd.append($('<div class="rf_notes_txt" style="margin-top:4px;"></div>').text(row.notes));
        }
        if (gRfState.isAdmin && row.days_until > 0 && !row.is_alert_window) {
            var monHeb = formatDateHebWithDay(row.alert_monday).dateStr;
            $infoTd.append($('<div style="font-size:11.5px; color:#94a3b8; margin-top:2px;"></div>').text('התראה תופעל ביום ב׳ ' + monHeb));
        }
        $tr.append($infoTd);

        if (gRfState.isAdmin) {
            var $actTd = $('<td></td>');
            var $wrap = $('<div class="rf_admin_actions"></div>');
            var $editBtn = $('<button type="button" class="rf_btn_secondary" style="min-height:30px; padding:3px 11px; font-size:12.5px;">עריכה</button>');
            $editBtn.on('click', function () { openRefreshmentEditor(row.id); });
            var $delBtn = $('<button type="button" class="rf_btn_danger">מחיקה</button>');
            $delBtn.on('click', function () { deleteRefreshmentRow(row.id, dtInfo.dateStr); });
            $wrap.append($editBtn).append($delBtn);
            $actTd.append($wrap);
            $tr.append($actTd);
        }

        $tbody.append($tr);
    });
}

function toggleShowPastSchedule() {
    gRfState.showPast = !gRfState.showPast;
    $('#rfTogglePastBtn')
        .toggleClass('is-active', gRfState.showPast)
        .text(gRfState.showPast ? 'הצג עתידיים בלבד' : 'הצג גם תאריכים שעברו');
    window.loadRefreshmentsSchedule();
}

function updateAlertMondayPreviewText() {
    var dVal = $('#rfDate').val();
    var monStr = calcPrevWeekMondayPreview(dVal);
    if (monStr) {
        $('#rfAlertPreview').text('🔔 התראה אוטומטית תופיע ל-2 מביאי הכיבוד ולאדמין החל מיום שני ' + monStr);
    } else {
        $('#rfAlertPreview').text('');
    }
}

function openRefreshmentEditor(rowId) {
    $('#rfSwapRequestBox').hide();
    if (rowId && gRfState.rowsById[rowId]) {
        var r = gRfState.rowsById[rowId];
        $('#rfEditorHeading').text('עריכת שיבוץ כיבוד (' + formatDateHebWithDay(r.event_date).dateStr + ')');
        $('#rfRowId').val(r.id);
        $('#rfDate').val(r.event_date);
        $('#rfRunner1').val(String(r.runner1_id));
        $('#rfRunner2').val(String(r.runner2_id));
        $('#rfNotes').val(r.notes || '');
    } else {
        $('#rfEditorHeading').text('שיבוץ מביאי כיבוד לתאריך חדש');
        $('#rfRowId').val(0);
        $('#rfDate').val('');
        $('#rfRunner1').val('');
        $('#rfRunner2').val('');
        $('#rfNotes').val('');
    }
    updateAlertMondayPreviewText();
    $('#rfEditorBox').slideDown(160);
}

function saveRefreshmentRow() {
    var evDate = $('#rfDate').val();
    var r1 = $('#rfRunner1').val();
    var r2 = $('#rfRunner2').val();

    if (!evDate) {
        alert('יש לבחור תאריך');
        return;
    }
    if (!r1 || !r2) {
        alert('יש לבחור 2 מביאי כיבוד');
        return;
    }
    if (r1 === r2) {
        alert('יש לבחור שני מתאמנים שונים');
        return;
    }

    $.post('php/refreshments_api.php', {
        action: 'save',
        id: $('#rfRowId').val(),
        event_date: evDate,
        runner1_id: r1,
        runner2_id: r2,
        notes: $('#rfNotes').val()
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#rfEditorBox').slideUp(150);
        window.loadRefreshmentsSchedule();
        if (typeof window.refreshRefreshmentAlertBanner === 'function') {
            window.refreshRefreshmentAlertBanner();
        }
    }, 'json');
}

function deleteRefreshmentRow(rowId, dateLabel) {
    if (!confirm('למחוק את שיבוץ הכיבוד בתאריך ' + dateLabel + '?')) return;
    $.post('php/refreshments_api.php', { action: 'delete', id: rowId }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('המחיקה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        window.loadRefreshmentsSchedule();
        if (typeof window.refreshRefreshmentAlertBanner === 'function') {
            window.refreshRefreshmentAlertBanner();
        }
    }, 'json');
}

$(document).ready(function () {
    window.loadRefreshmentsSchedule();
    $(document).on('change', '#rfDate', updateAlertMondayPreviewText);
});
</script>
</body>
</html>
