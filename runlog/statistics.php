<?php
require_once 'php/html_page_init.php';
?>
<!DOCTYPE HTML>
<html dir="RTL">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="content-type" content="text/html; charset=utf-8"/>

<title>רצי הבירה - סטטיסטיקה</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href='./css/runlog.css?v=<?php echo CSS_VERSION;?>' rel='stylesheet' type='text/css'/>

<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/jquery.ui.datepicker-he.js" type="text/javascript"></script>

<style>
.statistics_page {
    width: 94% !important;
    max-width: 1060px !important;
    margin: 22px auto 48px !important;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    box-sizing: border-box;
}

.stats_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 20px;
    padding: 22px 24px;
    margin-bottom: 24px;
    box-shadow: 0 10px 28px rgba(76, 29, 149, 0.06);
}

.stats_card_header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f3e8ff;
}

.stats_card_title_wrap {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.stats_card_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 21px;
    font-weight: 800;
    color: #2e1065;
    margin: 0 !important;
}

.stats_card_subtitle {
    font-size: 13.5px;
    color: #6b7280;
    font-weight: 500;
}

.stats_controls_bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    background: #faf5ff;
    border: 1px solid #ede9fe;
    border-radius: 14px;
    padding: 12px 16px;
}

.stats_field_group {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.stats_field_group label,
.stats_field_group .label {
    font-size: 13.5px;
    font-weight: 700;
    color: #4c1d95;
    white-space: nowrap;
}

.statistics_page input[type="text"],
.statistics_page input[type="number"],
.statistics_page input[type="search"],
.statistics_page select {
    min-height: 36px;
    padding: 4px 12px;
    border: 1px solid #d8b4fe;
    border-radius: 999px;
    background: #ffffff;
    color: #1e1b4b;
    font-family: "Assistant", sans-serif;
    font-size: 14px;
    font-weight: 600;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.statistics_page input:focus,
.statistics_page select:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14);
}

.statistics_page #datepicker,
.statistics_page #datepicker1,
.statistics_page #datepicker2 {
    width: 128px;
    text-align: center;
}

.statistics_page #users {
    min-width: 170px;
}

/* כפתורי טווח מהיר להיסטוריה */
.stats_quick_ranges {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-right: auto;
}

.stats_range_btn {
    min-height: 32px;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid #ddd6fe;
    background: #ffffff;
    color: #5b21b6;
    font-family: "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}

.stats_range_btn:hover {
    background: #f3e8ff;
    border-color: #a855f7;
}

.stats_range_btn.is-active {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    border-color: transparent;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(109, 40, 217, 0.25);
}

.stats_msg_box {
    margin-top: 14px;
    padding: 12px 16px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
    color: #475569;
    font-weight: 700;
    text-align: center;
    display: none;
}

.stats_chart_box {
    width: 100%;
    height: 380px;
    margin-top: 16px;
}

/* פס סינון וסיכום מעל טבלת האימונים ההיסטוריים */
.history_section_wrap {
    margin-top: 26px;
    padding-top: 20px;
    border-top: 1px solid #ede9fe;
}

.history_header_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 12px;
}

.history_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 18px;
    font-weight: 800;
    color: #2e1065;
}

.history_summary_pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.history_pill {
    padding: 4px 12px;
    border-radius: 999px;
    background: #f3e8ff;
    border: 1px solid #ddd6fe;
    color: #4c1d95;
    font-size: 13px;
    font-weight: 700;
}

.history_pill strong {
    color: #be185d;
    font-weight: 800;
}

.history_filters_bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
    padding: 10px 14px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}

.history_filters_bar input[type="number"] {
    width: 115px;
}

.history_filters_bar input[type="search"] {
    min-width: 190px;
    flex: 1;
}

.history_reset_btn {
    min-height: 34px;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}

/* טבלת ההיסטוריה המודרנית בדסקטופ */
.history_table_scroll {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #ede9fe;
    border-radius: 16px;
    background: #ffffff;
}

.history_table {
    width: 100%;
    border-collapse: collapse;
    direction: rtl;
    font-size: 14px;
}

.history_table thead th {
    background: linear-gradient(180deg, #faf5ff 0%, #f3e8ff 100%);
    color: #4c1d95;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    text-align: right;
    padding: 11px 12px;
    border-bottom: 1px solid #e9d5ff;
    white-space: nowrap;
}

.history_table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.12s ease;
}

.history_table tbody tr:last-child {
    border-bottom: none;
}

.history_table tbody tr:hover {
    background-color: #fdf4ff;
}

.history_table tbody td {
    padding: 10px 12px;
    vertical-align: top;
    color: #1e293b;
    line-height: 1.42;
}

.hist_col_date {
    white-space: nowrap;
    font-weight: 700;
    color: #475569;
}

.hist_type_badge {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}

.hist_type_badge.is-quality {
    background: #e0f2fe;
    color: #0369a1;
    border-color: #bae6fd;
}

.hist_type_badge.is-long {
    background: #dcfce7;
    color: #15803d;
    border-color: #bbf7d0;
}

.hist_type_badge.is-race {
    background: #fce7f3;
    color: #be185d;
    border-color: #fbcfe8;
}

.hist_type_badge.is-swim {
    background: #ecfeff;
    color: #0e7490;
    border-color: #a5f3fc;
}

.hist_type_badge.is-crossfit {
    background: #ffedd5;
    color: #c2410c;
    border-color: #fed7aa;
}

.hist_col_dist {
    white-space: nowrap;
    font-weight: 800;
    color: #4c1d95;
}

.hist_col_num {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

.hist_notes_cell {
    max-width: 340px;
    word-break: break-word;
    color: #334155;
}

.hist_notes_clamp {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.hist_notes_toggle {
    display: inline-block;
    margin-top: 3px;
    padding: 0;
    border: none;
    background: none;
    color: #7c3aed;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.history_pagination_bar {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 14px;
}

.history_more_btn {
    min-height: 36px;
    padding: 6px 18px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #faf5ff;
    color: #5b21b6;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
}

.statistics_mobile_nav,
#mobileTeamChart,
#mobileRunnerWeeks,
#mobileRunnerReport {
    display: none;
}

@media screen and (max-width: 767px) {
    .statistics_page {
        width: auto !important;
        margin: 12px 12px 32px !important;
    }

    .stats_card {
        padding: 16px 14px;
        border-radius: 16px;
    }

    .statistics_mobile_nav {
        display: flex;
        gap: 8px;
        margin: 8px 0 16px;
        direction: rtl;
    }

    .statistics_mobile_tab {
        flex: 1;
        min-height: 40px;
        padding: 0 12px;
        border: 1px solid #ddd6fe;
        border-radius: 999px;
        background: #ffffff;
        color: #4c1d95;
        font-family: "Rubik", "Assistant", sans-serif;
        font-size: 14px;
        font-weight: 700;
    }

    .statistics_mobile_tab.active {
        border-color: transparent;
        background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(109, 40, 217, 0.25);
    }

    .statistics_section {
        display: none;
    }

    .statistics_section.mobile_active {
        display: block;
    }

    .stats_controls_bar {
        flex-direction: column;
        align-items: stretch;
        padding: 12px;
    }

    .stats_field_group {
        flex-direction: column;
        align-items: stretch;
        gap: 4px;
    }

    .statistics_page #datepicker,
    .statistics_page #datepicker1,
    .statistics_page #datepicker2,
    .statistics_page #users {
        width: 100%;
        text-align: right;
    }

    .stats_quick_ranges {
        margin-right: 0;
        justify-content: center;
    }

    #runnersweek,
    #runnerweeks,
    #desktopHistoryTableWrap {
        display: none !important;
    }

    #mobileTeamChart,
    #mobileRunnerWeeks,
    #mobileRunnerReport {
        display: block;
        margin-top: 14px;
    }

    #mobileTeamChart,
    #mobileRunnerWeeks {
        padding: 12px 10px;
        border: 1px solid #ede9fe;
        border-radius: 14px;
        background: #ffffff;
    }

    .mobile_team_row,
    .mobile_runner_week {
        display: grid;
        grid-template-columns: minmax(76px, 30%) 1fr auto;
        align-items: center;
        gap: 8px;
        min-height: 32px;
        direction: ltr;
    }

    .mobile_team_name,
    .mobile_runner_week_date {
        overflow: hidden;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        text-align: right;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .mobile_team_track {
        position: relative;
        display: block;
        height: 18px;
        overflow: hidden;
        border-radius: 999px;
        background: #f3e8ff;
    }

    .mobile_team_bar {
        display: block;
        height: 100%;
        min-width: 5px;
        border-radius: 999px;
        background: linear-gradient(90deg, #7c3aed 0%, #d91b82 100%);
    }

    .mobile_team_value,
    .mobile_runner_week_value {
        min-width: 52px;
        color: #4c1d95;
        font-size: 11.5px;
        font-weight: 800;
        text-align: left;
        white-space: nowrap;
    }

    .mobile_runner_sessions {
        position: absolute;
        top: 50%;
        left: 8px;
        transform: translateY(-50%);
        color: #ffffff;
        font-size: 10px;
        font-weight: 800;
        line-height: 1;
    }

    .history_filters_bar {
        flex-direction: column;
        align-items: stretch;
    }

    .history_filters_bar select,
    .history_filters_bar input[type="number"],
    .history_filters_bar input[type="search"] {
        width: 100%;
    }

    .history_dist_pair {
        display: flex;
        gap: 8px;
        width: 100%;
    }

    .history_dist_pair input {
        flex: 1;
    }

    .mobile_runner_card {
        margin: 0 0 10px;
        padding: 13px 14px;
        border: 1px solid #ede9fe;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 3px 10px rgba(76, 29, 149, 0.05);
    }

    .mobile_runner_card_header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .mobile_runner_card_date {
        color: #64748b;
        font-size: 12px;
        font-weight: 700;
    }

    .mobile_runner_card_main {
        margin-top: 8px;
        color: #4c1d95;
        font-size: 16px;
        font-weight: 800;
    }

    .mobile_runner_card_details {
        margin-top: 6px;
        color: #475569;
        font-size: 12.5px;
        line-height: 1.45;
        word-break: break-word;
    }

    .statistics_mobile_empty {
        margin: 12px 0;
        color: #64748b;
        text-align: center;
        font-weight: 600;
    }
}
</style>

<script type="text/javascript">
var memberId = <?php echo $memberId; ?>;
window.allRunnerReportRows = [];
window.historyVisibleLimit = 100;

function statisticsChartWidth(containerId) {
    var el = document.getElementById(containerId);
    if (el && el.clientWidth > 260) {
        return el.clientWidth;
    }
    return window.innerWidth <= 767 ? Math.max(300, window.innerWidth - 48) : 980;
}

function formatDateHebSlash(d) {
    return d.getDate() + '/' + (d.getMonth() + 1) + '/' + d.getFullYear();
}

function setQuickHistoryRange(monthsBack, btnEl) {
    $('.stats_range_btn').removeClass('is-active');
    if (btnEl) {
        $(btnEl).addClass('is-active');
    }
    var now = new Date();
    var start = new Date();
    if (monthsBack === 0) {
        // כל ההיסטוריה
        start = new Date(2011, 0, 1);
    } else {
        start.setMonth(now.getMonth() - monthsBack);
    }
    $('#datepicker1').val(formatDateHebSlash(start));
    $('#datepicker2').val(formatDateHebSlash(now));
    window.historyVisibleLimit = 150;
    drawRunnerCharts();
}

function getTypeBadgeClass(typeName) {
    typeName = String(typeName || '');
    if (typeName === 'תחרות') return 'is-race';
    if (typeName === 'ריצה ארוכה') return 'is-long';
    if (typeName === 'שחייה') return 'is-swim';
    if (typeName === 'קרוספיט') return 'is-crossfit';
    if (typeName === 'הפוגות' || typeName === 'ריצת קצב' || typeName === 'פארטלק' || typeName === 'אימון עליות') {
        return 'is-quality';
    }
    return '';
}

function formatRowDistanceLabel(wType, distVal) {
    distVal = Number(distVal) || 0;
    if (wType === 'שחייה') {
        return distVal > 0 ? (Math.round(distVal * 1000) + ' מ׳') : '—';
    }
    if (wType === 'קרוספיט') {
        return distVal > 0 ? (distVal.toFixed(1) + ' ק״מ ריצה') : '—';
    }
    if (distVal <= 0 && (wType === 'אימון כח' || wType === 'יום מנוחה' || wType === 'ספורט אחר' || wType === 'אימון שבוטל')) {
        return '—';
    }
    return distVal.toFixed(1) + ' ק״מ';
}

function showStatisticsSection(target) {
    $('.statistics_mobile_tab').removeClass('active');
    $('.statistics_mobile_tab[data-target="' + target + '"]').addClass('active');
    $('.statistics_section').removeClass('mobile_active');
    $('#' + target).addClass('mobile_active');
}

function renderMobileTeamChart(rows) {
    var chart = $('#mobileTeamChart').empty();
    var values = (rows || []).slice(1).map(function (row) {
        return { name: row[0], distance: Number(row[1]) || 0 };
    }).filter(function (row) {
        return row.name;
    }).sort(function (a, b) {
        return b.distance - a.distance;
    });
    var maximum = values.length ? Math.max(values[0].distance, 1) : 1;

    if (!values.length) {
        chart.append('<p class="statistics_mobile_empty">אין נתונים להצגה בשבוע זה</p>');
        return;
    }

    values.forEach(function (row) {
        var percentage = Math.max(3, Math.round(row.distance / maximum * 100));
        var item = $('<div class="mobile_team_row"></div>');
        item.append($('<span class="mobile_team_name"></span>').text(row.name));
        var track = $('<span class="mobile_team_track"></span>');
        track.append($('<span class="mobile_team_bar"></span>').css('width', percentage + '%'));
        item.append(track);
        item.append($('<strong class="mobile_team_value"></strong>').text(row.distance + ' ק״מ'));
        chart.append(item);
    });
}

function renderMobileRunnerWeeks(rows) {
    var chart = $('#mobileRunnerWeeks').empty();
    var values = (rows || []).slice(1).map(function (row) {
        return { date: row[0], distance: Number(row[1]) || 0, sessions: Number(row[2]) || 0 };
    }).filter(function (row) {
        return row.date;
    });
    var maximum = values.reduce(function (max, row) {
        return Math.max(max, row.distance);
    }, 1);

    if (!values.length) {
        chart.append('<p class="statistics_mobile_empty">אין נתונים שבועיים להצגה בטווח זה</p>');
        return;
    }

    values.forEach(function (row) {
        var percentage = row.distance > 0 ? Math.max(3, Math.round(row.distance / maximum * 100)) : 0;
        var item = $('<div class="mobile_runner_week"></div>');
        item.append($('<span class="mobile_runner_week_date"></span>').text(row.date));
        var track = $('<span class="mobile_team_track"></span>');
        if (percentage > 0) {
            track.append($('<span class="mobile_team_bar"></span>').css('width', percentage + '%'));
        }
        if (row.sessions > 0) {
            track.append($('<span class="mobile_runner_sessions"></span>').text(row.sessions));
        }
        item.append(track);
        item.append($('<strong class="mobile_runner_week_value"></strong>').text(row.distance + ' ק״מ'));
        chart.append(item);
    });
}

function setupHistoryTypeFilter(rows) {
    var select = $('#historyTypeFilter');
    var currentValue = select.val() || '';
    var types = {};
    (rows || []).forEach(function (row) {
        if (row && row[2]) types[row[2]] = true;
    });
    select.empty().append('<option value="">כל סוגי האימונים</option>');
    Object.keys(types).sort().forEach(function (type) {
        select.append($('<option></option>').val(type).text(type));
    });
    select.val(types[currentValue] ? currentValue : '');
}

function getFilteredHistoryRows() {
    var rows = window.allRunnerReportRows || [];
    var typeFilter = $('#historyTypeFilter').val() || '';
    var minD = parseFloat($('#historyMinDistance').val());
    var maxD = parseFloat($('#historyMaxDistance').val());
    var q = $.trim($('#historySearchText').val() || '').toLowerCase();

    return rows.filter(function (row) {
        if (!row || !row[0]) return false;
        var dist = Number(row[3]) || 0;
        if (typeFilter && row[2] !== typeFilter) return false;
        if (!isNaN(minD) && dist < minD) return false;
        if (!isNaN(maxD) && dist > maxD) return false;
        if (q) {
            var hay = (String(row[0]) + ' ' + String(row[1] || '') + ' ' + String(row[2] || '')).toLowerCase();
            if (hay.indexOf(q) === -1) return false;
        }
        return true;
    });
}

function renderHistoryViews() {
    var filtered = getFilteredHistoryRows();
    var totalCount = filtered.length;
    var totalWorkoutKm = 0;

    filtered.forEach(function (r) {
        if (r[2] !== 'שחייה') {
            totalWorkoutKm += (Number(r[3]) || 0);
        }
    });

    $('#histSummaryCount').text(totalCount);
    $('#histSummaryKm').text(totalWorkoutKm.toFixed(1));

    var visibleRows = filtered.slice(0, window.historyVisibleLimit);

    // 1. טבלת דסקטופ מודרנית
    var $tbody = $('#historyTableBody').empty();
    if (!visibleRows.length) {
        $tbody.append('<tr><td colspan="11" style="text-align:center; padding:24px; color:#64748b; font-weight:700;">לא נמצאו אימונים התואמים לסינון בטווח התאריכים שנבחר</td></tr>');
    } else {
        visibleRows.forEach(function (row) {
            var wType = row[2] || 'אימון';
            var badgeCls = getTypeBadgeClass(wType);
            var distLabel = formatRowDistanceLabel(wType, row[3]);
            var durTxt = (row[4] && row[4] !== '00:00:00') ? row[4].replace(/^00:/, '') : '—';
            var paceTxt = (row[5] && row[5] !== '--' && row[5] !== '00:00') ? row[5] : '—';
            var pulseTxt = (row[6] && row[6] !== '0') ? row[6] : '—';
            var maxPulseTxt = (row[7] && row[7] !== '0') ? row[7] : '—';
            var elevTxt = (row[8] && row[8] !== '0') ? (row[8] + ' מ׳') : '—';
            var weightTxt = (Number(row[9]) > 0) ? Number(row[9]).toFixed(1) : '—';
            var rpeTxt = (Number(row[10]) > 0) ? row[10] : '—';
            var notesRaw = String(row[1] || '');

            var $tr = $('<tr></tr>');
            $tr.append($('<td class="hist_col_date"></td>').text(row[0]));
            $tr.append($('<td></td>').append($('<span class="hist_type_badge ' + badgeCls + '"></span>').text(wType)));
            $tr.append($('<td class="hist_col_dist"></td>').text(distLabel));
            $tr.append($('<td class="hist_col_num"></td>').text(durTxt));
            $tr.append($('<td class="hist_col_num"></td>').text(paceTxt));

            var $notesTd = $('<td class="hist_notes_cell"></td>');
            if (notesRaw.length > 115) {
                var $txtDiv = $('<div class="hist_notes_clamp"></div>').text(notesRaw);
                var $btn = $('<button type="button" class="hist_notes_toggle">הצג הכל</button>');
                $btn.on('click', function () {
                    var clamped = $txtDiv.hasClass('hist_notes_clamp');
                    $txtDiv.toggleClass('hist_notes_clamp', !clamped);
                    $btn.text(clamped ? 'צמצם' : 'הצג הכל');
                });
                $notesTd.append($txtDiv).append($btn);
            } else {
                $notesTd.text(notesRaw || '—');
            }
            $tr.append($notesTd);

            $tr.append($('<td class="hist_col_num"></td>').text(pulseTxt));
            $tr.append($('<td class="hist_col_num"></td>').text(maxPulseTxt));
            $tr.append($('<td class="hist_col_num"></td>').text(elevTxt));
            $tr.append($('<td class="hist_col_num"></td>').text(weightTxt));
            $tr.append($('<td class="hist_col_num"></td>').text(rpeTxt));
            $tbody.append($tr);
        });
    }

    // 2. כרטיסיות מובייל
    var $mobileReport = $('#mobileRunnerReport').empty();
    if (!visibleRows.length) {
        $mobileReport.append('<p class="statistics_mobile_empty">לא נמצאו אימונים להצגה בטווח זה</p>');
    } else {
        visibleRows.forEach(function (row) {
            var wType = row[2] || 'אימון';
            var badgeCls = getTypeBadgeClass(wType);
            var distLabel = formatRowDistanceLabel(wType, row[3]);
            var durTxt = (row[4] && row[4] !== '00:00:00') ? row[4].replace(/^00:/, '') : '';
            var paceTxt = (row[5] && row[5] !== '--' && row[5] !== '00:00') ? row[5] : '';
            var mainParts = [];

            if (distLabel !== '—') mainParts.push(distLabel);
            if (durTxt) mainParts.push(durTxt);
            if (paceTxt) mainParts.push(paceTxt);

            var card = $('<article class="mobile_runner_card"></article>');
            var header = $('<div class="mobile_runner_card_header"></div>');
            header.append($('<span class="hist_type_badge ' + badgeCls + '"></span>').text(wType));
            header.append($('<span class="mobile_runner_card_date"></span>').text(row[0]));
            card.append(header);

            if (mainParts.length) {
                card.append($('<div class="mobile_runner_card_main"></div>').text(mainParts.join('  ·  ')));
            }

            var details = [];
            if (row[6] && row[6] !== '0') details.push('דופק ' + row[6]);
            if (row[8] && row[8] !== '0') details.push('טיפוס ' + row[8] + ' מ׳');
            if (Number(row[10]) > 0) details.push('RPE ' + row[10]);
            if (row[1]) details.push(row[1]);
            if (details.length) {
                card.append($('<div class="mobile_runner_card_details"></div>').text(details.join(' · ')));
            }
            $mobileReport.append(card);
        });
    }

    // כפתור טעינת עוד שורות אם יש מעל המכסה הראשונית
    var $moreBar = $('#historyPaginationBar');
    if (totalCount > visibleRows.length) {
        $('#historyLoadMoreBtn').text('הצג עוד אימונים (' + visibleRows.length + ' מתוך ' + totalCount + ')');
        $moreBar.show();
    } else {
        $moreBar.hide();
    }
}

function drawRunnersWeek() {
    $.ajax({
        url: './php/get_team_week.php',
        dataType: "json",
        cache: false,
        data: {
            weekly_date: Time.hebDateToSqlDate($('#datepicker').val())
        },
        success: function (data) {
            drawRunnersWeekCallback(data);
        }
    });
}

function drawRunnersWeekCallback(jsonData) {
    renderMobileTeamChart((jsonData && jsonData.data) ? jsonData.data : []);
    if (!jsonData || !jsonData.data || jsonData.data === "") {
        var msg = (jsonData && jsonData.status && jsonData.status.ecode == STATUS_ERR)
            ? jsonData.status.emessage
            : "אין נתונים בשבוע שנבחר, נסה תאריך אחר";
        $("#errMsg").text(msg).show();
        $("#runnersweek").hide();
        return;
    }
    $("#errMsg").hide();
    $("#runnersweek").show();

    var data = new google.visualization.arrayToDataTable(jsonData.data, false);

    new google.visualization.ColumnChart(document.getElementById('runnersweek')).draw(data, {
        fontSize: 12,
        fontName: 'Assistant',
        backgroundColor: { fill: '#ffffff', stroke: 'transparent', strokeWidth: 0 },
        colors: ['#7c3aed'],
        legend: { position: 'none' },
        chartArea: { left: 60, right: 24, top: 24, bottom: 85 },
        width: statisticsChartWidth('runnersweek'),
        height: 370,
        hAxis: {
            textStyle: { fontSize: 11, color: '#334155', bold: true },
            showTextEvery: 1,
            slantedTextAngle: 45,
            direction: -1,
            slantedText: true
        },
        vAxis: {
            title: 'ק״מ שבועי',
            titleTextStyle: { color: '#4c1d95', bold: true, italic: false },
            minValue: 0,
            gridlines: { color: '#f3e8ff', count: 8 },
            minorGridlines: { count: 0 },
            textStyle: { color: '#475569' }
        },
        bar: { groupWidth: '62%' }
    });
}

function drawRunnerCharts() {
    drawRunnerData();
    drawRunnerTable();
}

function drawRunnerData() {
    var runner_id = $('#users').val();
    if (!runner_id) return;

    $.ajax({
        url: './php/get_runner_weeks.php',
        dataType: "json",
        cache: false,
        data: {
            runner_id: runner_id,
            start_date: Time.hebDateToSqlDate($('#datepicker1').val()),
            end_date: Time.hebDateToSqlDate($('#datepicker2').val())
        },
        success: function (data) {
            drawRunnerDataCallback(data);
        }
    });
}

function drawRunnerDataCallback(jsonData) {
    renderMobileRunnerWeeks((jsonData && jsonData.data) ? jsonData.data : []);

    if (!jsonData || !jsonData.data || jsonData.data === "") {
        var msg = (jsonData && jsonData.status && jsonData.status.ecode == STATUS_ERR)
            ? jsonData.status.emessage
            : "לא נמצאו אימונים בטווח התאריכים הזה — ניתן ללחוץ על 'שנה' או 'כל ההיסטוריה'";
        $("#errMsg1").text(msg).show();
        $("#runnerweeks").hide();
        return;
    }

    $("#errMsg1").hide();
    $("#runnerweeks").show();

    var data = new google.visualization.arrayToDataTable(jsonData.data, false);
    var rowCount = jsonData.data.length - 1;
    var showEvery = rowCount > 36 ? Math.ceil(rowCount / 24) : 1;

    new google.visualization.ComboChart(document.getElementById('runnerweeks')).draw(data, {
        fontSize: 12,
        fontName: 'Assistant',
        backgroundColor: { fill: '#ffffff', stroke: 'transparent', strokeWidth: 0 },
        colors: ['#8b5cf6', '#d91b82'],
        legend: { position: 'top', alignment: 'end', textStyle: { color: '#334155', fontSize: 12 } },
        chartArea: { left: 60, right: 60, top: 38, bottom: 75 },
        width: statisticsChartWidth('runnerweeks'),
        height: 370,
        hAxis: {
            textStyle: { fontSize: 11, color: '#334155' },
            showTextEvery: showEvery,
            slantedTextAngle: 45,
            direction: -1,
            slantedText: true
        },
        vAxes: {
            0: {
                title: 'ק״מ שבועי',
                titleTextStyle: { color: '#4c1d95', bold: true, italic: false },
                minValue: 0,
                gridlines: { color: '#f3e8ff', count: 7 },
                minorGridlines: { count: 0 },
                textStyle: { color: '#475569' }
            },
            1: {
                title: 'מספר אימוני ריצה בשבוע',
                titleTextStyle: { color: '#be185d', bold: true, italic: false },
                viewWindow: { min: 0, max: 12 },
                minValue: 0,
                maxValue: 12,
                gridlines: { count: 0 },
                textStyle: { color: '#be185d' }
            }
        },
        seriesType: "bars",
        bar: { groupWidth: '64%' },
        series: { 1: { type: "line", targetAxisIndex: 1, lineWidth: 3, pointSize: 5 } }
    });
}

function drawRunnerTable() {
    var runner_id = $('#users').val();
    if (!runner_id) return;

    $.ajax({
        url: './php/get_runner_report.php',
        dataType: "json",
        cache: false,
        data: {
            runner_id: runner_id,
            start_date: Time.hebDateToSqlDate($('#datepicker1').val()),
            end_date: Time.hebDateToSqlDate($('#datepicker2').val())
        },
        success: function (jsonData) {
            var rows = (jsonData && Array.isArray(jsonData.data)) ? jsonData.data : [];
            window.allRunnerReportRows = rows;
            setupHistoryTypeFilter(rows);
            renderHistoryViews();
        },
        error: function () {
            window.allRunnerReportRows = [];
            renderHistoryViews();
        }
    });
}

$(document).ready(function () {
    $("#datepicker").datepicker({
        changeYear: true,
        changeMonth: true,
        onSelect: function () {
            drawRunnersWeek();
        }
    });
    $("#datepicker1").datepicker({
        changeYear: true,
        changeMonth: true,
        onSelect: function () {
            $('.stats_range_btn').removeClass('is-active');
            drawRunnerCharts();
        }
    });
    $("#datepicker2").datepicker({
        changeYear: true,
        changeMonth: true,
        onSelect: function () {
            $('.stats_range_btn').removeClass('is-active');
            drawRunnerCharts();
        }
    });
    $.datepicker.regional['he'];

    var currentDate = new Date();
    var prevQuarterDate = new Date();
    prevQuarterDate.setMonth(currentDate.getMonth() - 3);

    $("#datepicker").val(formatDateHebSlash(currentDate));
    $("#datepicker2").val(formatDateHebSlash(currentDate));
    $("#datepicker1").val(formatDateHebSlash(prevQuarterDate));

    $('#historyTypeFilter, #historyMinDistance, #historyMaxDistance, #historySearchText').on('input change', function () {
        window.historyVisibleLimit = 100;
        renderHistoryViews();
    });

    $('#historyResetFilters').on('click', function () {
        $('#historyTypeFilter').val('');
        $('#historyMinDistance').val('');
        $('#historyMaxDistance').val('');
        $('#historySearchText').val('');
        window.historyVisibleLimit = 100;
        renderHistoryViews();
    });

    $('#historyLoadMoreBtn').on('click', function () {
        window.historyVisibleLimit += 150;
        renderHistoryViews();
    });

    google.charts.load('current', { packages: ['corechart'] });
    google.charts.setOnLoadCallback(function () {
        drawRunnersWeek();
        Functions.populateUsersSelect(drawRunnerCharts);
    });
});
</script>
</head>

<body>

<?php require 'widgets/header.php'; ?>

<div class="RunLog statistics_page ui-widget">

    <div class="statistics_mobile_nav" role="tablist" aria-label="תצוגת סטטיסטיקה">
        <button type="button" class="statistics_mobile_tab active" data-target="team_statistics_section" onclick="showStatisticsSection('team_statistics_section');">סיכום קבוצתי</button>
        <button type="button" class="statistics_mobile_tab" data-target="runner_statistics_section" onclick="showStatisticsSection('runner_statistics_section');">נתוני רץ והיסטוריה</button>
    </div>

    <!-- כרטיס 1: קילומטראז' שבועי קבוצתי -->
    <section id="team_statistics_section" class="statistics_section mobile_active stats_card">
        <div class="stats_card_header">
            <div class="stats_card_title_wrap">
                <h2 class="stats_card_title">קילומטראז׳ שבועי קבוצתי</h2>
                <span class="stats_card_subtitle">השוואת נפח הריצה השבועי בין רצי הקבוצה בשבוע הנבחר</span>
            </div>
        </div>

        <div class="stats_controls_bar">
            <div class="stats_field_group">
                <label for="datepicker">בחירת שבוע (לפי תאריך):</label>
                <input type="text" name="weekly_date" id="datepicker" autocomplete="off">
            </div>
        </div>

        <div id="errMsg" class="stats_msg_box"></div>
        <div id="runnersweek" class="stats_chart_box"></div>
        <div id="mobileTeamChart" aria-label="סיכום קילומטראז׳ קבוצתי"></div>
    </section>

    <!-- כרטיס 2: נתונים תקופתיים וכל היסטוריית האימונים של הרץ -->
    <section id="runner_statistics_section" class="statistics_section stats_card">
        <div class="stats_card_header">
            <div class="stats_card_title_wrap">
                <h2 class="stats_card_title">נתונים תקופתיים והיסטוריית אימונים לרץ</h2>
                <span class="stats_card_subtitle">מגמת קילומטראז׳ שבועית וטבלת אימונים היסטורית מלאה (עמודת המרחק בטבלה מציגה את מרחק האימון המרכזי ללא חימום/שחרור)</span>
            </div>
        </div>

        <div class="stats_controls_bar">
            <div class="stats_field_group">
                <label for="users">מתאמן:</label>
                <select id="users" onchange="drawRunnerCharts();"></select>
            </div>
            <div class="stats_field_group">
                <label for="datepicker1">מתאריך:</label>
                <input type="text" name="start_date" id="datepicker1" autocomplete="off">
            </div>
            <div class="stats_field_group">
                <label for="datepicker2">עד תאריך:</label>
                <input type="text" name="end_date" id="datepicker2" autocomplete="off">
            </div>

            <div class="stats_quick_ranges" aria-label="טווח תאריכים מהיר">
                <button type="button" class="stats_range_btn is-active" onclick="setQuickHistoryRange(3, this);">3 חודשים</button>
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(6, this);">חצי שנה</button>
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(12, this);">שנה</button>
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(0, this);">כל ההיסטוריה</button>
            </div>
        </div>

        <div id="errMsg1" class="stats_msg_box"></div>
        <div id="runnerweeks" class="stats_chart_box"></div>
        <div id="mobileRunnerWeeks" aria-label="סיכום שבועי לרץ"></div>

        <!-- טבלת היסטוריית האימונים המלאה -->
        <div class="history_section_wrap">
            <div class="history_header_row">
                <h3 class="history_title">היסטוריית אימונים מפורטת</h3>
                <div class="history_summary_pills">
                    <span class="history_pill">אימונים מוצגים: <strong id="histSummaryCount">0</strong></span>
                    <span class="history_pill">סה״כ מרחק אימון (ללא חימום/שחרור): <strong id="histSummaryKm">0.0</strong> ק״מ</span>
                </div>
            </div>

            <div class="history_filters_bar">
                <select id="historyTypeFilter" aria-label="סנן לפי סוג אימון">
                    <option value="">כל סוגי האימונים</option>
                </select>
                <div class="history_dist_pair">
                    <input type="number" id="historyMinDistance" min="0" step="0.1" placeholder="ממרחק (ק״מ)" aria-label="מרחק מינימלי">
                    <input type="number" id="historyMaxDistance" min="0" step="0.1" placeholder="עד מרחק" aria-label="מרחק מרבי">
                </div>
                <input type="search" id="historySearchText" placeholder="חיפוש חופשי בתיאור האימון או בתאריך..." aria-label="חיפוש בתיאור">
                <button type="button" id="historyResetFilters" class="history_reset_btn">ניקוי סינון</button>
            </div>

            <div id="desktopHistoryTableWrap" class="history_table_scroll">
                <table class="history_table">
                    <thead>
                        <tr>
                            <th>תאריך</th>
                            <th>סוג אימון</th>
                            <th>מרחק אימון</th>
                            <th>זמן</th>
                            <th>קצב</th>
                            <th>תיאור והערות</th>
                            <th>דופק</th>
                            <th>דופק מקס׳</th>
                            <th>טיפוס</th>
                            <th>משקל</th>
                            <th>RPE</th>
                        </tr>
                    </thead>
                    <tbody id="historyTableBody"></tbody>
                </table>
            </div>

            <div id="mobileRunnerReport" aria-label="אימוני הרץ"></div>

            <div id="historyPaginationBar" class="history_pagination_bar" style="display:none;">
                <button type="button" id="historyLoadMoreBtn" class="history_more_btn">הצג עוד אימונים</button>
            </div>
        </div>
    </section>

</div>
</body>
</html>
