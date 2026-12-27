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
    padding: 7px 18px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.35);
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.12s ease, background 0.15s ease;
}
.sec_btn:hover {
    background: rgba(255, 255, 255, 0.24);
    transform: translateY(-1px);
}
.sec_btn_primary {
    background: #fde047;
    color: #1e1035;
    border-color: #fde047;
}
.sec_btn_primary:hover {
    background: #fef08a;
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

.sec_list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.sec_list li {
    padding: 9px 12px;
    border-radius: 11px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 13.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}

.sec_list li.is-alert {
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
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
            <div class="sec_hero_sub">סריקת קוד חיה (SHA-256), ניטור הרשאות אדמין/מאמן, זיהוי XSS וגיבויי מסד נתונים (אדמין בלבד)</div>
        </div>
        <div class="sec_actions_bar">
            <button type="button" class="sec_btn sec_btn_primary" id="btnRunLiveAudit" onclick="runSecurityAction('run_audit');">🔍 הרץ סריקה חיה עכשיו</button>
            <button type="button" class="sec_btn" id="btnApproveBaseline" onclick="approveCurrentBaseline();">✓ אשר מצב נוכחי כ-Baseline</button>
            <button type="button" class="sec_btn" id="btnCreateBackup" onclick="createInstantBackup();">💾 צור גיבוי DB עכשיו</button>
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

    <!-- שורה 1: ממצאי אבטחה ושינויי קבצים + בעלי הרשאות גבוהות -->
    <div class="sec_grid_2">
        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>ממצאי סריקת קבצים, נוזקות ו-XSS</span>
                <span id="findingsBadge" class="sec_pill sec_pill_purple">בודק...</span>
            </h2>
            <ul id="secFindingsList" class="sec_list">
                <li>טוען נתונים...</li>
            </ul>
        </div>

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
    </div>

    <!-- שורה 2: גיבויי מסד נתונים להורדה + קובצי PHP ששונו ב-7 הימים האחרונים -->
    <div class="sec_grid_2">
        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>גיבויי מסד נתונים שמורים בכספת (`.sql.gz`)</span>
                <span id="backupsCountBadge" class="sec_pill sec_pill_purple">0</span>
            </h2>
            <ul id="secBackupsList" class="sec_list">
                <li>טוען רשימת גיבויים...</li>
            </ul>
        </div>

        <div class="sec_card">
            <h2 class="sec_card_h">
                <span>קובצי PHP ששונו ב-7 הימים האחרונים</span>
                <span id="recentCountBadge" class="sec_pill sec_pill_purple">0</span>
            </h2>
            <ul id="secRecentFilesList" class="sec_list" style="max-height:260px; overflow-y:auto;">
                <li>טוען...</li>
            </ul>
        </div>
    </div>

    <!-- שורה 3: היסטוריית ריצות הסוכן היומי (Cron + סריקות ידניות) -->
    <div class="sec_card">
        <h2 class="sec_card_h">
            <span>יומן הרצות סוכן האבטחה (`watchdog_history.log`)</span>
            <span id="lastCronBadge" class="sec_pill sec_pill_purple">יומן כספת</span>
        </h2>
        <div id="secHistoryLog" class="sec_log_box">Loading watchdog history...</div>
    </div>
</main>

<script type="text/javascript">
function escSec(s) {
    return $('<div>').text(s == null ? '' : String(s)).html();
}

function parseSecApiResponse(rawTxt) {
    var trimmed = $.trim(rawTxt == null ? '' : String(rawTxt));
    if (!trimmed) {
        return { _parseErr: 'השרת החזיר תשובה ריקה (ודא שהעלית את הקובץ המעודכן ל-runlog/php/security_dashboard_api.php)' };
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

function runSecurityAction(actionName) {
    $('#btnRunLiveAudit, #btnApproveBaseline').prop('disabled', true);
    $('#secStatusText').text('מבצע סריקה חיה של כל קובצי האתר ומסד הנתונים...');

    $.ajax({
        url: 'php/security_dashboard_api.php',
        type: 'POST',
        dataType: 'text',
        cache: false,
        data: { action: actionName || 'run_audit' },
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

function approveCurrentBaseline() {
    if (!confirm('לאשר את כל קובצי הקוד הנוכחיים ואת רשימת האדמינים/מאמנים כקו הבסיס התקים (Baseline)?\nעשה זאת רק לאחר שהעלית עדכון קוד בעצמך ווידאת שאין התראות חשודות.')) {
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
            $('#btnCreateBackup').prop('disabled', false).text('💾 צור גיבוי DB עכשיו');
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
            $('#btnCreateBackup').prop('disabled', false).text('💾 צור גיבוי DB עכשיו');
            alert('יצירת הגיבוי נכשלה (HTTP ' + (xhr ? xhr.status : 0) + ')');
        }
    });
}

function renderBackupsList(backups) {
    $('#backupsCountBadge').text(backups.length + ' גיבויים');
    var $ul = $('#secBackupsList').empty();
    if (!backups.length) {
        $ul.append('<li><span>עדיין אין גיבויים שמורים בכספת — לחץ למעלה על "צור גיבוי DB עכשיו".</span></li>');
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

function renderSecurityDashboard(d) {
    var $banner = $('#secStatusBanner').removeClass('is-healthy is-warning is-critical');
    $('#secCheckedAt').text('נבדק לאחרונה: ' + d.checked_at);

    if (d.overall_state === 'critical') {
        $banner.addClass('is-critical');
        $('#secStatusText').text('🚨 נמצאו ' + d.critical_count + ' ממצאים הדורשים בדיקה מיידית (שינויי קבצים / הרשאות / קוד חשוד)!');
    } else if (d.overall_state === 'warning') {
        $banner.addClass('is-warning');
        $('#secStatusText').text(!d.has_baseline
            ? '⚠️ טרם נשמר Baseline מאושר — בדוק למטה שהכל תקין ולחץ למעלה על "אשר מצב נוכחי כ-Baseline".'
            : '⚠️ המערכת תקינה עם ' + d.warning_count + ' אזהרות קלות לבדיקה.');
    } else {
        $banner.addClass('is-healthy');
        $('#secStatusText').text('✅ כל הבדיקות תקינות! חתימות הקוד (SHA-256), הרשאות ה-DB ושלמות האימונים תואמים במלואם ל-Baseline.');
    }

    // KPIs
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

    // ממצאים ושינויי קבצים
    var $fList = $('#secFindingsList').empty();
    var findingsCount = 0;

    $.each(d.suspicious_files || [], function (_, sf) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>🚨 דפוס קוד חשוד בקובץ <strong dir="ltr">' + escSec(sf.file) + '</strong>: ' + escSec(sf.hits.join(', ')) + '</span><span>' + escSec(sf.mtime) + '</span></li>');
    });
    $.each(d.exposed_secrets || [], function (_, es) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>🚨 קובץ רגיש חשוף בתיקייה ציבורית: <strong dir="ltr">' + escSec(es) + '</strong></span></li>');
    });
    $.each(d.xss_suspects || [], function (_, xs) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>🚨 חשד ל-XSS ב-DB (' + escSec(xs.table) + ' #' + xs.id + '): <code>' + escSec(xs.snippet) + '</code></span></li>');
    });
    $.each(d.privilege_diffs || [], function (_, pd) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>🚨 ' + escSec(pd) + '</span></li>');
    });
    $.each(d.metrics_diffs || [], function (_, md) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>🚨 ' + escSec(md) + '</span></li>');
    });
    $.each((d.file_changes && d.file_changes.added) || [], function (_, fa) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>➕ קובץ חדש נוסף מאז ה-Baseline: <strong dir="ltr">' + escSec(fa.file) + '</strong></span><span>' + escSec(fa.date) + '</span></li>');
    });
    $.each((d.file_changes && d.file_changes.modified) || [], function (_, fm) {
        findingsCount++;
        $fList.append('<li class="is-alert"><span>✏️ קובץ שונה מאז ה-Baseline: <strong dir="ltr">' + escSec(fm.file) + '</strong></span><span>' + escSec(fm.date) + '</span></li>');
    });
    $.each((d.file_changes && d.file_changes.deleted) || [], function (_, fd) {
        findingsCount++;
        $fList.append('<li><span>🗑️ קובץ שהיה ב-Baseline הוסר: <strong dir="ltr">' + escSec(fd.file) + '</strong></span></li>');
    });
    $.each(d.anomalous_events || [], function (_, ae) {
        findingsCount++;
        $fList.append('<li><span>⚠️ אימון חריג ב-tl_events (ID #' + escSec(ae.id) + ', מרחק: ' + escSec(ae.run_distance) + ', זמן: ' + escSec(ae.run_time) + ')</span></li>');
    });

    if (findingsCount === 0) {
        $('#findingsBadge').removeClass('sec_pill_err sec_pill_warn sec_pill_purple').addClass('sec_pill_ok').text('נקי (0 חריגות)');
        $fList.append('<li style="background:#ecfdf5; border-color:#a7f3d0; color:#065f46;"><span>✓ לא נמצאו קובצי Webshell, קבצים שהשתנו ללא אישור, חשיפת סודות או הזרקות XSS במסד הנתונים.</span></li>');
    } else {
        $('#findingsBadge').removeClass('sec_pill_ok sec_pill_purple').addClass('sec_pill_err').text(findingsCount + ' ממצאים');
    }

    // טבלת אדמינים ומאמנים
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

    // גיבויים
    renderBackupsList(d.backups || []);

    // קבצים אחרונים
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

    // לוג ריצות Cron
    var logs = d.history_log || [];
    if (d.last_cron_report && d.last_cron_report.ran_at) {
        $('#lastCronBadge').text('ריצת Cron אחרונה: ' + d.last_cron_report.ran_at);
    }
    $('#secHistoryLog').text(logs.length ? logs.join('\n') : 'טרם נרשמו הרצות ב-watchdog_history.log (לחץ על "אשר מצב נוכחי כ-Baseline" או הגדר את ה-Cron היומי).');
}

$(document).ready(function () {
    runSecurityAction('run_audit');
});
</script>
</body>
</html>
