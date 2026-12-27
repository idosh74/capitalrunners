<?php
require_once 'php/html_page_init.php';
$isAdmin = ($memberAuthentication->isAdmin() == 1);
if (!$isAdmin) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - מרכז אבטחה ושלמות נתונים</title>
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
.sec_wrap {
    width: 94%;
    max-width: 1140px;
    margin: 22px auto 60px;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    box-sizing: border-box;
}

.sec_hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding: 22px 26px;
    border-radius: 22px;
    background: linear-gradient(135deg, #1e0b36 0%, #4c1d95 58%, #9d174d 100%);
    color: #ffffff;
    box-shadow: 0 14px 32px rgba(76, 29, 149, 0.22);
    margin-bottom: 18px;
}

.sec_hero_title {
    font-family: "Rubik", sans-serif;
    font-size: 24px;
    font-weight: 800;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.sec_hero_sub {
    font-size: 14px;
    color: #e9d5ff;
    margin-top: 5px;
    font-weight: 600;
}

.sec_actions_bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.sec_btn {
    min-height: 38px;
    padding: 7px 16px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.35);
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: transform 0.12s ease, background 0.15s ease;
}
.sec_btn:hover {
    background: rgba(255, 255, 255, 0.24);
    transform: translateY(-1px);
    color: #ffffff;
}
.sec_btn_primary {
    background: #fde047;
    color: #1e1035 !important;
    border-color: #fde047;
}
.sec_btn_primary:hover {
    background: #fef08a;
    color: #1e1035 !important;
}

.sec_status_banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px 20px;
    border-radius: 16px;
    margin-bottom: 18px;
    font-weight: 700;
    border: 1.5px solid #e2e8f0;
    background: #ffffff;
}
.sec_status_banner.is-healthy {
    background: #ecfdf5;
    border-color: #6ee7b7;
    color: #065f46;
}
.sec_status_banner.is-warning {
    background: #fffbeb;
    border-color: #fcd34d;
    color: #92400e;
}
.sec_status_banner.is-critical {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #991b1b;
}

.sec_kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 13px;
    margin-bottom: 20px;
}

.sec_kpi {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 18px;
    padding: 16px 18px;
    box-shadow: 0 6px 18px rgba(76, 29, 149, 0.05);
}

.sec_kpi_lbl {
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
}

.sec_kpi_val {
    font-family: "Rubik", sans-serif;
    font-size: 24px;
    font-weight: 800;
    color: #2e1065;
    margin-top: 4px;
}

.sec_kpi_meta {
    font-size: 12px;
    font-weight: 700;
    color: #7c3aed;
    margin-top: 3px;
}

.sec_grid_2 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 18px;
    margin-bottom: 18px;
}

.sec_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 20px;
    padding: 20px 22px;
    box-shadow: 0 8px 22px rgba(76, 29, 149, 0.05);
    margin-bottom: 18px;
}
.sec_grid_2 .sec_card {
    margin-bottom: 0;
}

.sec_card_h {
    font-family: "Rubik", sans-serif;
    font-size: 17px;
    font-weight: 800;
    color: #2e1065;
    margin: 0 0 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f3e8ff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}

.sec_pill {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
}
.sec_pill_ok { background: #dcfce7; color: #166534; }
.sec_pill_warn { background: #fef3c7; color: #92400e; }
.sec_pill_err { background: #fee2e2; color: #991b1b; }
.sec_pill_purple { background: #ede9fe; color: #5b21b6; }

/* סרגל כלים לניהול, סינון, ייצוא והתעלמות מממצאים */
.sec_findings_toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 14px;
    background: #faf5ff;
    border: 1px solid #ede9fe;
    margin-bottom: 12px;
}

.sec_tabs_group {
    display: inline-flex;
    gap: 6px;
    flex-wrap: wrap;
}

.sec_tab_btn {
    padding: 6px 14px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #ffffff;
    color: #4c1d95;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}
.sec_tab_btn.is-active {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    border-color: transparent;
}

.sec_tool_actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.sec_mini_btn {
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.sec_mini_btn:hover {
    background: #f1f5f9;
}
.sec_mini_btn.is-purple {
    border-color: #c4b5fd;
    background: #f5f3ff;
    color: #5b21b6;
}
.sec_mini_btn.is-purple:hover {
    background: #ede9fe;
}
.sec_mini_btn.is-danger {
    border-color: #fecaca;
    background: #fff1f2;
    color: #be123c;
}

.sec_findings_scroll {
    max-height: 460px;
    overflow-y: auto;
    padding-left: 2px;
}

.sec_list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.sec_list li {
    padding: 10px 13px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 13.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.sec_list li.is-alert {
    background: #fef2f2;
    border-color: #fecaca;
    color: #7f1d1d;
}

.sec_list li.is-warn-item {
    background: #fffbeb;
    border-color: #fde68a;
    color: #78350f;
}

.sec_list li.is-ignored-item {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #475569;
    opacity: 0.9;
}

.sec_finding_main {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    flex: 1;
    min-width: 240px;
}

.sec_finding_chk {
    margin-top: 4px;
    width: 16px;
    height: 16px;
    cursor: pointer;
    flex-shrink: 0;
}

.sec_finding_body {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.sec_finding_cat {
    font-size: 11.5px;
    font-weight: 800;
    opacity: 0.85;
}

.sec_finding_target {
    font-family: monospace;
    font-size: 13.5px;
    font-weight: 800;
    direction: ltr;
    text-align: right;
    word-break: break-all;
}

.sec_finding_detail {
    font-size: 12.5px;
    color: #334155;
    word-break: break-word;
}

.sec_finding_btns {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}

.sec_table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
}
.sec_table th {
    text-align: right;
    padding: 8px 10px;
    background: #faf5ff;
    color: #4c1d95;
    font-family: "Rubik", sans-serif;
    font-size: 12px;
    border-bottom: 1px solid #e9d5ff;
}
.sec_table td {
    padding: 8px 10px;
    border-bottom: 1px solid #f1f5f9;
}

.sec_dl_link {
    display: inline-block;
    padding: 4px 11px;
    border-radius: 999px;
    background: #faf5ff;
    border: 1px solid #d8b4fe;
    color: #5b21b6;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
}
.sec_dl_link:hover {
    background: #ede9fe;
}

.sec_log_box {
    background: #0f172a;
    color: #e2e8f0;
    border-radius: 14px;
    padding: 14px 16px;
    font-family: monospace;
    font-size: 12.5px;
    direction: ltr;
    text-align: left;
    max-height: 220px;
    overflow-y: auto;
    line-height: 1.55;
}

/* חלונית סקירת שורות קוד / רשומת DB */
.sec_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.sec_modal_card {
    width: 100%;
    max-width: 780px;
    background: #ffffff;
    border-radius: 20px;
    padding: 20px 22px;
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.3);
    max-height: 86vh;
    display: flex;
    flex-direction: column;
}
.sec_modal_pre {
    background: #0f172a;
    color: #f8fafc;
    border-radius: 12px;
    padding: 14px;
    font-family: monospace;
    font-size: 12.5px;
    direction: ltr;
    text-align: left;
    overflow: auto;
    white-space: pre-wrap;
    word-break: break-word;
    line-height: 1.55;
    margin: 12px 0;
    flex: 1;
}

@media screen and (max-width: 767px) {
    .sec_wrap { width: auto; margin: 12px 12px 42px; }
    .sec_hero { padding: 18px 16px; }
    .sec_grid_2 { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="sec_wrap">
    <section class="sec_hero">
        <div>
            <h1 class="sec_hero_title">🛡️ מרכז אבטחה ושלמות נתונים</h1>
            <div class="sec_hero_sub">סריקת קוד חיה (SHA-256), סקירה והתעלמות מממצאים מוכרים, ניטור הרשאות וגיבויי DB</div>
        </div>
        <div class="sec_actions_bar">
            <button type="button" class="sec_btn sec_btn_primary" id="btnRunLiveAudit" onclick="runSecurityAction('run_audit');">🔍 הרץ סריקה חיה</button>
            <button type="button" class="sec_btn" id="btnApproveBaseline" onclick="approveCurrentBaseline();">✓ אשר כ-Baseline</button>
            <button type="button" class="sec_btn" id="btnCreateBackup" onclick="createInstantBackup();">💾 צור גיבוי DB</button>
            <a class="sec_btn" href="php/security_dashboard_api.php?action=export_findings&format=csv&scope=all">⬇ הורד ממצאים (CSV)</a>
        </div>
    </section>

    <div id="secStatusBanner" class="sec_status_banner">
        <span id="secStatusText">מבצע סריקת אבטחה חיה של קובצי השרת ומסד הנתונים...</span>
        <span id="secCheckedAt" style="font-size:13px; opacity:0.85;"></span>
    </div>

    <!-- מדדי על -->
    <div class="sec_kpis">
        <div class="sec_kpi">
            <div class="sec_kpi_lbl">קובצי קוד מנוטרים</div>
            <div class="sec_kpi_val" id="kpiFilesCount">—</div>
            <div class="sec_kpi_meta" id="kpiBaselineDate">טוען Baseline...</div>
        </div>
        <div class="sec_kpi">
            <div class="sec_kpi_lbl">שלמות אימונים ב-DB</div>
            <div class="sec_kpi_val" id="kpiEventsCount">—</div>
            <div class="sec_kpi_meta" id="kpiTotalKm">—</div>
        </div>
        <div class="sec_kpi">
            <div class="sec_kpi_lbl">מתאמנים רשומים</div>
            <div class="sec_kpi_val" id="kpiRunnersCount">—</div>
            <div class="sec_kpi_meta" id="kpiCommentsCount">—</div>
        </div>
        <div class="sec_kpi">
            <div class="sec_kpi_lbl">הפרדת סיסמת DB</div>
            <div class="sec_kpi_val" id="kpiSecretState" style="font-size:18px;">—</div>
            <div class="sec_kpi_meta" id="kpiVaultState">—</div>
        </div>
    </div>

    <!-- כרטיס ראשי: ממצאי אבטחה עם סקירה, ייצוא והתעלמות -->
    <section class="sec_card">
        <h2 class="sec_card_h">
            <span>ממצאי סריקת קבצים, סיסמאות בקוד, שינויים ו-XSS</span>
            <span id="findingsBadge" class="sec_pill sec_pill_purple">בודק...</span>
        </h2>

        <div class="sec_findings_toolbar">
            <div class="sec_tabs_group">
                <button type="button" id="tabBtnActive" class="sec_tab_btn is-active" onclick="switchFindingsTab('active');">ממצאים פעילים (<span id="cntTabActive">0</span>)</button>
                <button type="button" id="tabBtnIgnored" class="sec_tab_btn" onclick="switchFindingsTab('ignored');">בהתעלמות / אושרו (<span id="cntTabIgnored">0</span>)</button>
            </div>

            <div class="sec_tool_actions">
                <label style="display:inline-flex; align-items:center; gap:5px; font-size:12.5px; font-weight:800; cursor:pointer;">
                    <input type="checkbox" id="chkSelectAllFindings" onchange="toggleSelectAllFindings(this.checked);">
                    <span>בחר הכל</span>
                </label>
                <button type="button" id="btnBulkIgnore" class="sec_mini_btn is-purple" onclick="bulkIgnoreSelected();">🔕 העבר מסומנים להתעלמות</button>
                <button type="button" id="btnBulkUnignore" class="sec_mini_btn is-danger" style="display:none;" onclick="bulkUnignoreSelected();">↩ החזר מסומנים לבדיקה</button>
                <a class="sec_mini_btn" href="php/security_dashboard_api.php?action=export_findings&format=csv&scope=all" title="פתיחה נוחה ב-Excel">📊 ייצוא CSV לאקסל</a>
                <a class="sec_mini_btn" href="php/security_dashboard_api.php?action=export_findings&format=json&scope=all" title="קובץ JSON מלא לסקירה טכנית">📄 ייצוא JSON</a>
            </div>
        </div>

        <div class="sec_findings_scroll">
            <ul id="secFindingsList" class="sec_list">
                <li>טוען נתונים...</li>
            </ul>
        </div>
    </section>

    <!-- שורה 2: בעלי הרשאות גבוהות + גיבויי מסד נתונים -->
    <div class="sec_grid_2">
        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>בעלי הרשאות Admin / Coach במסד הנתונים</span>
                <span id="privCountBadge" class="sec_pill sec_pill_purple">0</span>
            </h2>
            <div style="overflow-x:auto;">
                <table class="sec_table">
                    <thead>
                        <tr>
                            <th>מזהה</th>
                            <th>שם מלא</th>
                            <th>אימייל</th>
                            <th>הרשאות</th>
                        </tr>
                    </thead>
                    <tbody id="secPrivTbody">
                        <tr><td colspan="4">טוען...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>גיבויי מסד נתונים שמורים בכספת (`.sql.gz`)</span>
                <span id="backupsCountBadge" class="sec_pill sec_pill_purple">0</span>
            </h2>
            <ul id="secBackupsList" class="sec_list" style="max-height:260px; overflow-y:auto;">
                <li>טוען רשימת גיבויים...</li>
            </ul>
        </div>
    </div>

    <!-- שורה 3: קובצי PHP ששונו לאחרונה + יומן ריצות ה-Cron -->
    <div class="sec_grid_2">
        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>קובצי PHP ששונו ב-7 הימים האחרונים</span>
                <span id="recentCountBadge" class="sec_pill sec_pill_purple">0</span>
            </h2>
            <ul id="secRecentFilesList" class="sec_list" style="max-height:240px; overflow-y:auto;">
                <li>טוען...</li>
            </ul>
        </div>

        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>יומן הרצות סוכן האבטחה (`watchdog_history.log`)</span>
                <span id="lastCronBadge" class="sec_pill sec_pill_purple">יומן כספת</span>
            </h2>
            <div id="secHistoryLog" class="sec_log_box">Loading watchdog history...</div>
        </div>
    </div>
</main>

<!-- חלונית סקירה מהירה של שורות הקוד / הרשומה לפני התעלמות -->
<div id="secInspectModal" class="sec_modal_backdrop" onclick="if(event.target===this) closeInspectModal();">
    <div class="sec_modal_card">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
            <strong id="secInspectTitle" style="font-family:'Rubik',sans-serif; font-size:17px; color:#2e1065;">סקירת ממצא</strong>
            <button type="button" class="sec_mini_btn" onclick="closeInspectModal();">✕ סגור</button>
        </div>
        <pre id="secInspectPre" class="sec_modal_pre">טוען תוכן לסקירה...</pre>
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <span style="font-size:12.5px; color:#64748b;">סיסמאות פעילות מוסתרות אוטומטית בתצוגה המקדימה.</span>
            <div style="display:flex; gap:8px;">
                <button type="button" id="secModalIgnoreBtn" class="sec_mini_btn is-purple">🔕 העבר ממצא זה להתעלמות</button>
                <button type="button" class="sec_mini_btn" onclick="closeInspectModal();">סגור</button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
var gLastSecurityData = null;
var gCurrentFindingsTab = 'active';

function escSec(s) {
    return $('<div>').text(s == null ? '' : String(s)).html();
}

function parseSecApiResponse(rawTxt) {
    var trimmed = $.trim(rawTxt == null ? '' : String(rawTxt));
    if (!trimmed) {
        return { _parseErr: 'השרת החזיר תשובה ריקה' };
    }
    try {
        return JSON.parse(trimmed);
    } catch (e) {
        var firstBrace = trimmed.indexOf('{');
        var lastBrace = trimmed.lastIndexOf('}');
        if (firstBrace !== -1 && lastBrace > firstBrace) {
            try {
                return JSON.parse(trimmed.substring(firstBrace, lastBrace + 1));
            } catch (e2) {}
        }
        return { _parseErr: 'תשובה לא-תקינה מהשרת: ' + trimmed.substring(0, 220) };
    }
}

function runSecurityAction(actionName, extraPayload) {
    $('#btnRunLiveAudit, #btnApproveBaseline').prop('disabled', true);
    $('#secStatusText').text('מעדכן נתוני אבטחה...');

    var postData = $.extend({ action: actionName || 'run_audit' }, extraPayload || {});

    $.ajax({
        url: 'php/security_dashboard_api.php',
        type: 'POST',
        dataType: 'text',
        cache: false,
        data: postData,
        success: function (rawTxt) {
            $('#btnRunLiveAudit, #btnApproveBaseline').prop('disabled', false);
            var res = parseSecApiResponse(rawTxt);
            if (!res || res._parseErr) {
                var pMsg = (res && res._parseErr) ? res._parseErr : 'תשובה ריקה מהשרת';
                $('#secStatusBanner').removeClass('is-healthy is-warning').addClass('is-critical');
                $('#secStatusText').text('שגיאה בטעינת נתוני האבטחה: ' + pMsg);
                alert('שגיאה בטעינת נתוני האבטחה: ' + pMsg);
                return;
            }
            if (!res.status || Number(res.status.ecode) !== 0 || !res.data) {
                var errMsg = (res.status && res.status.emessage) ? res.status.emessage : JSON.stringify(res).substring(0, 200);
                $('#secStatusBanner').removeClass('is-healthy is-warning').addClass('is-critical');
                $('#secStatusText').text('שגיאה בטעינת נתוני האבטחה: ' + errMsg);
                alert('שגיאה בטעינת נתוני האבטחה: ' + errMsg);
                return;
            }
            gLastSecurityData = res.data;
            renderSecurityDashboard(res.data);
        },
        error: function (xhr) {
            $('#btnRunLiveAudit, #btnApproveBaseline').prop('disabled', false);
            var code = xhr ? xhr.status : 0;
            var bodySnippet = (xhr && xhr.responseText) ? $.trim(xhr.responseText).substring(0, 200) : '';
            var msg = 'שגיאת שרת (HTTP ' + code + ') מול php/security_dashboard_api.php' + (bodySnippet ? (': ' + bodySnippet) : '');
            $('#secStatusBanner').removeClass('is-healthy is-warning').addClass('is-critical');
            $('#secStatusText').text(msg);
            alert(msg);
        }
    });
}

function switchFindingsTab(tabName) {
    gCurrentFindingsTab = (tabName === 'ignored') ? 'ignored' : 'active';
    $('#tabBtnActive').toggleClass('is-active', gCurrentFindingsTab === 'active');
    $('#tabBtnIgnored').toggleClass('is-active', gCurrentFindingsTab === 'ignored');
    $('#btnBulkIgnore').toggle(gCurrentFindingsTab === 'active');
    $('#btnBulkUnignore').toggle(gCurrentFindingsTab === 'ignored');
    $('#chkSelectAllFindings').prop('checked', false);
    if (gLastSecurityData) {
        renderFindingsTabList(gLastSecurityData);
    }
}

function toggleSelectAllFindings(checked) {
    $('#secFindingsList .sec_finding_chk').prop('checked', !!checked);
}

function getSelectedFindingKeys() {
    var keys = [];
    $('#secFindingsList .sec_finding_chk:checked').each(function () {
        var k = $(this).attr('data-fkey');
        if (k) keys.push(k);
    });
    return keys;
}

function ignoreSingleFinding(fKey) {
    runSecurityAction('ignore_findings', { keys: JSON.stringify([fKey]) });
}

function unignoreSingleFinding(fKey) {
    runSecurityAction('unignore_findings', { keys: JSON.stringify([fKey]) });
}

function bulkIgnoreSelected() {
    var keys = getSelectedFindingKeys();
    if (!keys.length) {
        alert('סמן קודם בתיבות הסימון את הממצאים שברצונך להעביר להתעלמות (או לחץ על "בחר הכל").');
        return;
    }
    var note = prompt('הערת תיעוד קצרה להתעלמות מ-' + keys.length + ' הממצאים שנבחרו (אופציונלי — למשל "קובצי מערכת תקינים שנבדקו"):', 'נבדק ואושר ע"י אדמין');
    if (note === null) return;
    $('#chkSelectAllFindings').prop('checked', false);
    runSecurityAction('ignore_findings', {
        keys: JSON.stringify(keys),
        note: note
    });
}

function bulkUnignoreSelected() {
    var keys = getSelectedFindingKeys();
    if (!keys.length) {
        alert('סמן את הממצאים שברצונך להחזיר לרשימת הבדיקה הפעילה.');
        return;
    }
    $('#chkSelectAllFindings').prop('checked', false);
    runSecurityAction('unignore_findings', {
        keys: JSON.stringify(keys)
    });
}

function openInspectModal(titleTxt, inspectType, inspectRef, fKey, isIgnored) {
    $('#secInspectTitle').text('סקירת ממצא: ' + titleTxt);
    $('#secInspectPre').text('טוען שורות קוד / נתונים מהשרת...');
    $('#secInspectModal').css('display', 'flex');

    var $igBtn = $('#secModalIgnoreBtn');
    if (isIgnored) {
        $igBtn.hide();
    } else {
        $igBtn.show().off('click').on('click', function () {
            closeInspectModal();
            ignoreSingleFinding(fKey);
        });
    }

    $.ajax({
        url: 'php/security_dashboard_api.php',
        type: 'POST',
        dataType: 'text',
        data: {
            action: 'inspect_finding',
            inspect_type: inspectType,
            inspect_ref: inspectRef
        },
        success: function (rawTxt) {
            var res = parseSecApiResponse(rawTxt);
            if (!res || res._parseErr || !res.status || Number(res.status.ecode) !== 0) {
                $('#secInspectPre').text('לא ניתן לטעון תצוגה מקדימה: ' + ((res && res._parseErr) || (res && res.status && res.status.emessage) || 'שגיאה'));
                return;
            }
            $('#secInspectPre').text(res.data.preview || '');
        },
        error: function () {
            $('#secInspectPre').text('שגיאת תקשורת בטעינת התצוגה המקדימה.');
        }
    });
}

function closeInspectModal() {
    $('#secInspectModal').hide();
}

function approveCurrentBaseline() {
    if (!confirm('לאשר את כל קובצי הקוד הנוכחיים ואת רשימת האדמינים/מאמנים כקו הבסיס התקים (Baseline)?\nפעולה זו גם תאפס התראות על קבצים שהוספת או ערכת בעצמך.')) {
        return;
    }
    runSecurityAction('approve_baseline');
}

function createInstantBackup() {
    $('#btnCreateBackup').prop('disabled', true).text('⏳ מייצר גיבוי...');
    $.ajax({
        url: 'php/security_dashboard_api.php',
        type: 'POST',
        dataType: 'text',
        data: { action: 'create_backup' },
        success: function (rawTxt) {
            $('#btnCreateBackup').prop('disabled', false).text('💾 צור גיבוי DB');
            var res = parseSecApiResponse(rawTxt);
            if (!res || res._parseErr || !res.status || Number(res.status.ecode) !== 0) {
                var em = (res && res._parseErr) ? res._parseErr : (res && res.status ? res.status.emessage : 'שגיאה לא ידועה');
                alert('יצירת הגיבוי נכשלה: ' + em);
                return;
            }
            renderBackupsList(res.data.backups || []);
            alert('✓ גיבוי מסד הנתונים נוצר בהצלחה: ' + res.data.backup.filename + ' (' + res.data.backup.size_kb + ' KB)');
        },
        error: function (xhr) {
            $('#btnCreateBackup').prop('disabled', false).text('💾 צור גיבוי DB');
            alert('יצירת הגיבוי נכשלה (HTTP ' + (xhr ? xhr.status : 0) + ')');
        }
    });
}

function renderBackupsList(backups) {
    $('#backupsCountBadge').text(backups.length + ' גיבויים');
    var $ul = $('#secBackupsList').empty();
    if (!backups.length) {
        $ul.append('<li><span>עדיין אין גיבויים שמורים בכספת — לחץ למעלה על "צור גיבוי DB".</span></li>');
        return;
    }
    $.each(backups, function (_, bk) {
        var dlUrl = 'php/security_dashboard_api.php?action=download_backup&file=' + encodeURIComponent(bk.filename);
        var html = '<li>' +
            '<div><strong dir="ltr" style="display:inline-block;">' + escSec(bk.filename) + '</strong>' +
            '<div style="font-size:12px; color:#64748b;">' + escSec(bk.date) + ' • ' + escSec(bk.size_kb) + ' KB</div></div>' +
            '<a class="sec_dl_link" href="' + dlUrl + '">⬇ הורד גיבוי</a>' +
            '</li>';
        $ul.append(html);
    });
}

function renderFindingsTabList(d) {
    var activeList = d.active_findings || [];
    var ignoredList = d.ignored_findings || [];

    $('#cntTabActive').text(activeList.length);
    $('#cntTabIgnored').text(ignoredList.length);

    var listToRender = (gCurrentFindingsTab === 'ignored') ? ignoredList : activeList;
    var $fList = $('#secFindingsList').empty();

    if (activeList.length === 0) {
        $('#findingsBadge').removeClass('sec_pill_err sec_pill_warn sec_pill_purple').addClass('sec_pill_ok').text('נקי (0 פעילים)');
    } else {
        $('#findingsBadge').removeClass('sec_pill_ok sec_pill_purple').addClass('sec_pill_err').text(activeList.length + ' פעילים לבדיקה');
    }

    if (!listToRender.length) {
        if (gCurrentFindingsTab === 'active') {
            $fList.append('<li style="background:#ecfdf5; border-color:#a7f3d0; color:#065f46;"><span>✓ אין ממצאים פתוחים! כל הקבצים ומסד הנתונים נקיים או שנסקרו והועברו להתעלמות.</span></li>');
        } else {
            $fList.append('<li><span>אין כרגע פריטים ברשימת ההתעלמות.</span></li>');
        }
        return;
    }

    $.each(listToRender, function (_, item) {
        var isIgnored = (gCurrentFindingsTab === 'ignored');
        var liCls = isIgnored ? 'is-ignored-item' : (item.severity === 'critical' ? 'is-alert' : 'is-warn-item');
        var icon = isIgnored ? '🔕' : (item.severity === 'critical' ? '🚨' : '⚠️');

        var $li = $('<li></li>').addClass(liCls);
        var $main = $('<div class="sec_finding_main"></div>');

        var $chk = $('<input type="checkbox" class="sec_finding_chk">').attr('data-fkey', item.key);
        $main.append($chk);

        var $body = $('<div class="sec_finding_body"></div>');
        var metaDate = item.date ? (' • ' + escSec(item.date)) : '';
        if (isIgnored && item.ignored_at) {
            metaDate += ' • הועבר להתעלמות: ' + escSec(item.ignored_at) + (item.ignore_note ? (' (' + escSec(item.ignore_note) + ')') : '');
        }
        $body.append('<span class="sec_finding_cat">' + icon + ' ' + escSec(item.category) + metaDate + '</span>');
        $body.append('<span class="sec_finding_target">' + escSec(item.target) + '</span>');
        $body.append('<span class="sec_finding_detail">' + escSec(item.detail) + '</span>');
        $main.append($body);

        var $btns = $('<div class="sec_finding_btns"></div>');
        if (item.inspect_type && item.inspect_ref) {
            var $btnInspect = $('<button type="button" class="sec_mini_btn">👁 סקירה</button>');
            $btnInspect.on('click', function () {
                openInspectModal(item.target, item.inspect_type, item.inspect_ref, item.key, isIgnored);
            });
            $btns.append($btnInspect);
        }

        if (!isIgnored) {
            var $btnIgnore = $('<button type="button" class="sec_mini_btn is-purple">🔕 התעלם</button>');
            $btnIgnore.on('click', function () {
                ignoreSingleFinding(item.key);
            });
            $btns.append($btnIgnore);
        } else {
            var $btnRestore = $('<button type="button" class="sec_mini_btn is-danger">↩ החזר לבדיקה</button>');
            $btnRestore.on('click', function () {
                unignoreSingleFinding(item.key);
            });
            $btns.append($btnRestore);
        }

        $li.append($main).append($btns);
        $fList.append($li);
    });
}

function renderSecurityDashboard(d) {
    var $banner = $('#secStatusBanner').removeClass('is-healthy is-warning is-critical');
    $('#secCheckedAt').text('נבדק לאחרונה: ' + d.checked_at);

    if (d.overall_state === 'critical') {
        $banner.addClass('is-critical');
        $('#secStatusText').text('🚨 נמצאו ' + d.critical_count + ' ממצאים פתוחים לבדיקה — ניתן לסקור כל שורה ב-"👁 סקירה", להוריד CSV או לסמן "🔕 התעלם" על קבצים מוכרים.');
    } else if (d.overall_state === 'warning') {
        $banner.addClass('is-warning');
        $('#secStatusText').text(!d.has_baseline
            ? '⚠️ טרם נשמר Baseline מאושר — לחץ למעלה על "✓ אשר כ-Baseline".'
            : '⚠️ המערכת תקינה עם ' + d.warning_count + ' אזהרות קלות לבדיקה.');
    } else {
        $banner.addClass('is-healthy');
        var igCount = (d.ignored_findings || []).length;
        var igSuffix = igCount > 0 ? (' (' + igCount + ' פריטים מוכרים בהתעלמות)') : '';
        $('#secStatusText').text('✅ כל הבדיקות הפעילות תקינות! חתימות הקוד, ההרשאות ושלמות האימונים מאומתים' + igSuffix + '.');
    }

    $('#kpiFilesCount').text(d.files_monitored);
    $('#kpiBaselineDate').text(d.has_baseline ? ('Baseline מאושר: ' + d.baseline_created_at) : 'אין עדיין Baseline שמור');
    $('#kpiEventsCount').text(Number(d.metrics.events_count).toLocaleString('en-US') + ' אימונים');
    $('#kpiTotalKm').text('סה״כ מצטבר: ' + Number(d.metrics.total_km).toLocaleString('en-US') + ' ק״מ');
    $('#kpiRunnersCount').text(d.metrics.runners_count);
    $('#kpiCommentsCount').text(Number(d.metrics.comments_count).toLocaleString('en-US') + ' תגובות בפיד');

    if (d.secret_status === 'external_protected') {
        $('#kpiSecretState').html('<span style="color:#15803d;">✓ מוגן מחוץ לאתר</span>');
    } else {
        $('#kpiSecretState').html('<span style="color:#b45309;">גיבוי config.php</span>');
    }
    $('#kpiVaultState').text(d.vault_outside_web ? 'כספת מחוץ ל-runlog הציבורית' : 'כספת מוגנת ב-.htaccess');

    renderFindingsTabList(d);

    var privs = d.privileged_users || [];
    $('#privCountBadge').text(privs.length + ' מורשים');
    var $ptb = $('#secPrivTbody').empty();
    $.each(privs, function (_, u) {
        var badges = '';
        if (u.is_admin === 1) badges += '<span class="sec_pill sec_pill_err" style="margin-left:4px;">אדמין</span>';
        if (u.is_coach === 1) badges += '<span class="sec_pill sec_pill_purple">מאמן</span>';
        $ptb.append(
            '<tr>' +
            '<td>#' + u.id + '</td>' +
            '<td style="font-weight:800;">' + escSec(u.name) + '</td>' +
            '<td dir="ltr" style="text-align:right;">' + escSec(u.email) + '</td>' +
            '<td>' + badges + '</td>' +
            '</tr>'
        );
    });

    renderBackupsList(d.backups || []);

    var rec = d.recent_modified || [];
    $('#recentCountBadge').text(rec.length + ' קבצים');
    var $rList = $('#secRecentFilesList').empty();
    if (!rec.length) {
        $rList.append('<li><span>אין קובצי PHP ששונו ב-7 הימים האחרונים.</span></li>');
    } else {
        $.each(rec, function (_, rf) {
            $rList.append('<li><span dir="ltr"><strong>' + escSec(rf.file) + '</strong> (' + rf.size + 'B)</span><span style="color:#64748b; font-size:12px;">' + escSec(rf.date) + '</span></li>');
        });
    }

    var logs = d.history_log || [];
    if (d.last_cron_report && d.last_cron_report.ran_at) {
        $('#lastCronBadge').text('ריצת Cron אחרונה: ' + d.last_cron_report.ran_at);
    }
    $('#secHistoryLog').text(logs.length ? logs.join('\n') : 'טרם נרשמו הרצות ב-watchdog_history.log.');
}

$(document).ready(function () {
    runSecurityAction('run_audit');
});
</script>
</body>
</html>
