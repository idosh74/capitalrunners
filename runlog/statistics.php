<?php
require_once 'php/html_page_init.php';

$defaultTodayIso    = date('Y-m-d');
$defaultYearAgoIso  = date('Y-m-d', strtotime('-1 year'));
$defaultTodaySlash  = date('j/n/Y');
$isCoachOrAdmin     = (($memberAuthentication->isCoach() == 1) || ($memberAuthentication->isAdmin() == 1));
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
    max-width: 1120px !important;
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

.stats_field_group label {
    font-size: 13.5px;
    font-weight: 700;
    color: #4c1d95;
    white-space: nowrap;
}

.statistics_page input[type="text"],
.statistics_page input[type="number"],
.statistics_page input[type="search"],
.statistics_page input[type="date"],
.statistics_page select {
    min-height: 38px;
    padding: 5px 12px;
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

/* הצגה מלאה וברורה של כל ספרות התאריך ללא חיתוך */
.statistics_page input[type="date"] {
    min-width: 158px;
    direction: ltr;
    text-align: center;
    padding: 5px 10px;
    font-variant-numeric: tabular-nums;
}

.statistics_page input:focus,
.statistics_page select:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14);
}

.statistics_page #datepicker {
    width: 132px;
    text-align: center;
}

.statistics_page #users {
    min-width: 175px;
}

.stats_quick_ranges {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-right: auto;
}

.stats_range_btn {
    min-height: 34px;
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

.stats_search_btn {
    min-height: 38px;
    padding: 6px 22px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 5px 14px rgba(109, 40, 217, 0.28);
    transition: transform 0.12s ease, box-shadow 0.12s ease;
    white-space: nowrap;
}

.stats_search_btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 7px 18px rgba(109, 40, 217, 0.35);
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

/* אזור היסטוריית האימונים והסינון המתקדם */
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
    padding: 5px 12px;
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

.history_quick_chips_row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 10px;
}

.history_chip_group_label {
    font-size: 12.5px;
    font-weight: 800;
    color: #6b21a8;
    margin-left: 4px;
}

.hist_quick_chip {
    min-height: 30px;
    padding: 3px 11px;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s ease;
}

.hist_quick_chip:hover {
    border-color: #c084fc;
    background: #faf5ff;
}

.hist_quick_chip.is-active {
    background: #5b21b6;
    border-color: #5b21b6;
    color: #ffffff;
}

.hist_quick_chip.is-dist.is-active {
    background: #be185d;
    border-color: #be185d;
    color: #ffffff;
}

/* תיבת הסינון המרכזית - עמודות מרווחות כך שכל תאריך מוצג במלואו */
.history_filters_panel {
    margin-bottom: 16px;
    padding: 16px 18px;
    border-radius: 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.history_filters_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
    gap: 12px;
    align-items: end;
}

.hist_filter_item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.hist_filter_item.is-wide {
    grid-column: span 2;
}

.hist_filter_item label {
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    padding-right: 4px;
}

.hist_filter_item select,
.hist_filter_item input {
    width: 100%;
}

.hist_inline_pair {
    display: flex;
    gap: 8px;
}

.hist_inline_pair input {
    width: 50%;
    min-width: 0;
    padding: 5px 10px;
}

.history_filters_bottom_bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding-top: 10px;
    border-top: 1px dashed #cbd5e1;
}

.history_actions_group {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.history_toggle_more_filters {
    background: none;
    border: none;
    color: #6d28d9;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
    padding: 4px 2px;
}

.history_extra_filters {
    display: none;
    padding-top: 6px;
}

.history_extra_filters.is-open {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
    gap: 12px;
    align-items: end;
}

.history_reset_btn {
    min-height: 38px;
    padding: 5px 16px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
}

.history_reset_btn:hover {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #991b1b;
}

/* טבלת ההיסטוריה בדסקטופ */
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
    padding: 11px 10px;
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
    padding: 10px 10px;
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

.hist_race_subtag {
    display: inline-block;
    margin-top: 4px;
    padding: 2px 8px;
    border-radius: 999px;
    background: #fdf2f8;
    border: 1px solid #fbcfe8;
    color: #9d174d;
    font-size: 11px;
    font-weight: 700;
}

.hist_meta_sub {
    display: block;
    margin-top: 3px;
    font-size: 11.5px;
    color: #64748b;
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
    max-width: 330px;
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

/* כרטיס ייצוא אימונים לקובץ */
.stats_export_trigger_btn {
    min-height: 38px;
    padding: 6px 16px;
    border-radius: 999px;
    border: 1.5px solid #c084fc;
    background: linear-gradient(135deg, #faf5ff 0%, #fdf2f8 100%);
    color: #5b21b6;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.stats_export_trigger_btn:hover {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    border-color: transparent;
    color: #ffffff;
    box-shadow: 0 5px 14px rgba(109, 40, 217, 0.25);
}

.stats_export_box {
    margin: 14px 0 18px;
    padding: 18px 20px;
    border-radius: 18px;
    background: linear-gradient(135deg, #faf5ff 0%, #fdf2f8 52%, #f8fafc 100%);
    border: 1.5px solid #d8b4fe;
    box-shadow: 0 6px 20px rgba(109, 40, 217, 0.08);
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.stats_export_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.stats_export_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 16.5px;
    font-weight: 800;
    color: #2e1065;
    display: flex;
    align-items: center;
    gap: 8px;
}

.stats_export_sub {
    font-size: 13px;
    color: #64748b;
    font-weight: 600;
}

.stats_export_formats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 9px;
}

.stats_fmt_card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 10px 13px;
    border-radius: 13px;
    border: 1.5px solid #e2e8f0;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.14s ease;
    text-align: right;
}

.stats_fmt_card:hover {
    border-color: #c084fc;
    background: #fcfaff;
}

.stats_fmt_card.is-selected {
    border-color: #7c3aed;
    background: #faf5ff;
    box-shadow: 0 4px 12px rgba(124, 58, 237, 0.14);
}

.stats_fmt_card strong {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    color: #2e1065;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.stats_fmt_ext {
    font-size: 11px;
    font-weight: 800;
    padding: 1px 7px;
    border-radius: 999px;
    background: #ede9fe;
    color: #5b21b6;
    direction: ltr;
}

.stats_fmt_card.is-selected .stats_fmt_ext {
    background: #6d28d9;
    color: #ffffff;
}

.stats_fmt_card span.fmt_desc {
    font-size: 12px;
    color: #64748b;
    font-weight: 600;
    line-height: 1.35;
}

.stats_export_controls_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 10px;
    border-top: 1px dashed #d8b4fe;
}

.stats_export_dates_group {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.stats_export_preset_chip {
    min-height: 30px;
    padding: 3px 10px;
    border-radius: 999px;
    border: 1px solid #ddd6fe;
    background: #ffffff;
    color: #4c1d95;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s ease;
}

.stats_export_preset_chip:hover {
    background: #f3e8ff;
    border-color: #a855f7;
}

.stats_export_preset_chip.is-active {
    background: #4c1d95;
    border-color: #4c1d95;
    color: #ffffff;
}

.stats_export_checks {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    font-size: 13px;
    font-weight: 700;
    color: #334155;
}

.stats_export_checks label {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
}

.stats_export_download_btn {
    min-height: 40px;
    padding: 7px 24px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 48%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 14.5px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(109, 40, 217, 0.28);
    transition: transform 0.12s ease, box-shadow 0.12s ease;
    white-space: nowrap;
}

.stats_export_download_btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(217, 27, 130, 0.34);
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

    .hist_filter_item.is-wide {
        grid-column: span 1;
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
    .statistics_page #users,
    .statistics_page input[type="date"] {
        width: 100%;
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
var memberId = <?php echo (int)$memberId; ?>;
window.allRunnerReportRows = [];
window.loadedServerRange = { start: '', end: '', runnerId: '' };
window.historyVisibleLimit = 200;
window.activeQuickCategory = 'all';

function statisticsChartWidth(containerId) {
    var el = document.getElementById(containerId);
    if (el && el.clientWidth > 260) {
        return el.clientWidth;
    }
    return window.innerWidth <= 767 ? Math.max(300, window.innerWidth - 48) : 1040;
}

function toIsoDateStr(d) {
    var m = d.getMonth() + 1;
    var day = d.getDate();
    return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
}

function parsePaceInputToSec(str) {
    str = $.trim(String(str || ''));
    var m = str.match(/^(\d{1,2}):([0-5]\d)$/);
    if (!m) return 0;
    return (parseInt(m[1], 10) * 60) + parseInt(m[2], 10);
}

function formatSecToPace(sec) {
    sec = Math.round(Number(sec) || 0);
    if (sec <= 0) return '—';
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
}

// אתחול מיידי של רשימת סוגי האימונים וסוגי התחרויות כדי שהפילטרים לעולם לא יהיו ריקים
function initStaticFilterOptions() {
    var $typeSel = $('#historyTypeFilter');
    if ($typeSel.find('option').length <= 1) {
        var fallbackTypes = [
            'ריצה קלה', 'ריצת קצב בינוני', 'ריצה ארוכה', 'הפוגות',
            'ריצת קצב', 'פארטלק', 'אימון עליות', 'תחרות',
            'ריצת שטח', 'שחייה', 'קרוספיט', 'אימון כח', 'ספורט אחר', 'יום מנוחה'
        ];
        if (typeof EVENT_TYPES_ATTRIBUTES !== 'undefined') {
            var seen = {};
            for (var k in EVENT_TYPES_ATTRIBUTES) {
                if (EVENT_TYPES_ATTRIBUTES[k] && typeof EVENT_TYPES_ATTRIBUTES[k].getLabel === 'function') {
                    var lbl = EVENT_TYPES_ATTRIBUTES[k].getLabel();
                    if (lbl && !seen[lbl]) {
                        seen[lbl] = true;
                        $typeSel.append($('<option></option>').val(lbl).text(lbl));
                    }
                }
            }
        } else {
            $.each(fallbackTypes, function (_, t) {
                $typeSel.append($('<option></option>').val(t).text(t));
            });
        }
    }

    buildRaceFilterDropdown([], []);
}

function buildRaceFilterDropdown(metaRaceTypes, metaRaces) {
    var $raceSel = $('#historyRaceFilter');
    var prevVal = $raceSel.val() || '';
    $raceSel.empty();
    $raceSel.append('<option value="">כל האימונים והתחרויות</option>');
    $raceSel.append('<option value="__ALL_RACES__">🏆 כל התחרויות בלבד</option>');

    var $grpDist = $('<optgroup label="סינון לפי מרחק / סוג תחרות"></optgroup>');
    $grpDist.append('<option value="__RACE_5K__">תחרות 5 ק״מ</option>');
    $grpDist.append('<option value="__RACE_10K__">תחרות 10 ק״מ</option>');
    $grpDist.append('<option value="__RACE_HALF__">תחרות חצי מרתון (21.1 ק״מ)</option>');
    $grpDist.append('<option value="__RACE_FULL__">תחרות מרתון (42.2 ק״מ)</option>');
    $.each(metaRaceTypes || [], function (_, rtName) {
        if (rtName) {
            $grpDist.append($('<option></option>').val('__RTYPE__:' + rtName).text('סוג תחרות: ' + rtName));
        }
    });
    $raceSel.append($grpDist);

    if (metaRaces && metaRaces.length) {
        var $grpSpecific = $('<optgroup label="תחרויות ספציפיות מהרשימה"></optgroup>');
        $.each(metaRaces, function (_, rName) {
            $grpSpecific.append($('<option></option>').val('__RNAME__:' + rName).text(rName));
        });
        $raceSel.append($grpSpecific);
    }

    if (prevVal && $raceSel.find('option[value="' + prevVal.replace(/"/g, '\\"') + '"]').length) {
        $raceSel.val(prevVal);
    }
}

function populateDynamicDropdowns(rows, meta) {
    meta = meta || {};

    // 1. סוגי אימון
    var $typeSel = $('#historyTypeFilter');
    var prevType = $typeSel.val() || '';
    var typeNames = {};
    if (meta.run_types && meta.run_types.length) {
        $.each(meta.run_types, function (_, obj) {
            if (obj && obj.label) typeNames[obj.label] = true;
        });
    }
    if (typeof EVENT_TYPES_ATTRIBUTES !== 'undefined') {
        for (var k in EVENT_TYPES_ATTRIBUTES) {
            if (EVENT_TYPES_ATTRIBUTES[k] && EVENT_TYPES_ATTRIBUTES[k].getLabel) {
                typeNames[EVENT_TYPES_ATTRIBUTES[k].getLabel()] = true;
            }
        }
    }
    $.each(rows || [], function (_, r) {
        if (r && r[2]) typeNames[r[2]] = true;
    });

    $typeSel.empty().append('<option value="">כל סוגי האימונים</option>');
    Object.keys(typeNames).forEach(function (tName) {
        $typeSel.append($('<option></option>').val(tName).text(tName));
    });
    if (prevType && typeNames[prevType]) {
        $typeSel.val(prevType);
    }

    // 2. תחרויות וסוגי תחרויות
    var raceNamesMap = {};
    $.each(meta.races || [], function (_, nm) { if (nm) raceNamesMap[nm] = true; });
    $.each(rows || [], function (_, r) { if (r && r[14]) raceNamesMap[r[14]] = true; });
    buildRaceFilterDropdown(meta.race_types || [], Object.keys(raceNamesMap));

    // 3. נעליים
    var shoesMap = {};
    $.each(meta.shoes || [], function (_, nm) { if (nm) shoesMap[nm] = true; });
    $.each(rows || [], function (_, r) { if (r && r[15]) shoesMap[r[15]] = true; });
    var $shoeSel = $('#historyShoeFilter');
    var prevShoe = $shoeSel.val() || '';
    $shoeSel.empty().append('<option value="">כל הנעליים</option>');
    Object.keys(shoesMap).forEach(function (sName) {
        $shoeSel.append($('<option></option>').val(sName).text(sName));
    });
    if (prevShoe && shoesMap[prevShoe]) $shoeSel.val(prevShoe);

    // 4. מסלולים
    var coursesMap = {};
    $.each(meta.courses || [], function (_, nm) { if (nm) coursesMap[nm] = true; });
    $.each(rows || [], function (_, r) { if (r && r[16]) coursesMap[r[16]] = true; });
    var $crsSel = $('#historyCourseFilter');
    var prevCrs = $crsSel.val() || '';
    $crsSel.empty().append('<option value="">כל המסלולים</option>');
    Object.keys(coursesMap).forEach(function (cName) {
        $crsSel.append($('<option></option>').val(cName).text(cName));
    });
    if (prevCrs && coursesMap[prevCrs]) $crsSel.val(prevCrs);
}


window.selectedExportFormat = 'xlsx';
window.isCoachOrAdminUser = <?php echo $isCoachOrAdmin ? 'true' : 'false'; ?>;

function toggleExportPanel() {
    var $box = $('#statsExportPanel');
    if ($box.is(':visible')) {
        $box.slideUp(160);
    } else {
        // סנכרון תאריכי ברירת מחדל לטווח שמוצג כרגע אם טרם שונו
        if (!$('#exportDateFrom').val()) {
            $('#exportDateFrom').val($('#historySubDateFrom').val() || $('#periodStartDate').val());
        }
        if (!$('#exportDateTo').val()) {
            $('#exportDateTo').val($('#historySubDateTo').val() || $('#periodEndDate').val());
        }
        updateExportTargetHint();
        $box.slideDown(180);
    }
}

function selectExportFormat(fmt, cardEl) {
    window.selectedExportFormat = fmt;
    $('.stats_fmt_card').removeClass('is-selected');
    $(cardEl).addClass('is-selected');
    var labels = {
        xlsx: '⬇️ הורד קובץ Excel (.xlsx)',
        csv:  '⬇️ הורד קובץ CSV (.csv)',
        html: '🖨️ פתח דוח להדפסה / PDF',
        json: '⬇️ הורד גיבוי JSON (.json)',
        tcx:  '⬇️ הורד קובץ אימונים (.tcx)'
    };
    $('#executeExportBtn').text(labels[fmt] || '⬇️ הורד קובץ אימונים');
}

function setExportQuickRange(mode, chipEl) {
    $('.stats_export_preset_chip').removeClass('is-active');
    if (chipEl) $(chipEl).addClass('is-active');

    var now = new Date();
    var start = new Date();
    if (mode === '30d') {
        start.setDate(now.getDate() - 30);
    } else if (mode === '90d') {
        start.setDate(now.getDate() - 90);
    } else if (mode === '6m') {
        start.setMonth(now.getMonth() - 6);
    } else if (mode === '1y') {
        start.setFullYear(now.getFullYear() - 1);
    } else if (mode === 'ytd') {
        start = new Date(now.getFullYear(), 0, 1);
    } else if (mode === 'all') {
        start = new Date(2011, 0, 1);
    } else if (mode === 'sync') {
        $('#exportDateFrom').val($('#historySubDateFrom').val() || $('#periodStartDate').val());
        $('#exportDateTo').val($('#historySubDateTo').val() || $('#periodEndDate').val());
        return;
    }

    $('#exportDateFrom').val(toIsoDateStr(start));
    $('#exportDateTo').val(toIsoDateStr(now));
}

function updateExportTargetHint() {
    var selRunnerId = $('#users').val() || String(memberId);
    var selRunnerName = $('#users option:selected').text() || 'האימונים שלי';
    if (!window.isCoachOrAdminUser && String(selRunnerId) !== String(memberId)) {
        $('#exportRunnerNotice').text('הייצוא יופק עבור האימונים האישיים שלך בלבד.');
    } else if (selRunnerName) {
        $('#exportRunnerNotice').text('מייצא נתונים עבור: ' + selRunnerName);
    }
}

function triggerWorkoutsExport() {
    var fmt = window.selectedExportFormat || 'xlsx';
    var startDate = $('#exportDateFrom').val() || $('#periodStartDate').val();
    var endDate = $('#exportDateTo').val() || $('#periodEndDate').val();

    if (!startDate || !endDate) {
        alert('נא לבחור תאריך התחלה ותאריך סיום לייצוא.');
        return;
    }
    if (startDate > endDate) {
        alert('תאריך ההתחלה אינו יכול להיות מאוחר מתאריך הסיום.');
        return;
    }

    var selectedRunner = $('#users').val() || String(memberId);
    var exportRunnerId = (!window.isCoachOrAdminUser) ? String(memberId) : String(selectedRunner);

    var params = {
        format: fmt,
        runner_id: exportRunnerId,
        start_date: startDate,
        end_date: endDate,
        include_coach: $('#exportIncludeCoachChk').is(':checked') ? '1' : '0',
        apply_filters: $('#exportUseTableFiltersChk').is(':checked') ? '1' : '0',
        sort_by: $('#historySortBy').val() || 'date_desc'
    };

    if (params.apply_filters === '1') {
        params.quick_cat     = window.activeQuickCategory || 'all';
        params.type_filter   = $('#historyTypeFilter').val() || '';
        params.race_filter   = $('#historyRaceFilter').val() || '';
        params.shoe_filter   = $('#historyShoeFilter').val() || '';
        params.course_filter = $('#historyCourseFilter').val() || '';
        params.min_dist      = $.trim($('#historyMinDistance').val() || '');
        params.max_dist      = $.trim($('#historyMaxDistance').val() || '');
        params.pace_fast     = $.trim($('#historyPaceFastest').val() || '');
        params.pace_slow     = $.trim($('#historyPaceSlowest').val() || '');
        params.min_pulse     = $.trim($('#historyMinPulse').val() || '');
        params.min_elev      = $.trim($('#historyMinElevation').val() || '');
        params.min_rpe       = $('#historyMinRpe').val() || '';
        params.search_q      = $.trim($('#historySearchText').val() || '');
    }

    if (fmt === 'html') {
        params.print = '1';
        var printUrl = './php/export_workouts.php?' + $.param(params);
        window.open(printUrl, '_blank');
        return;
    }

    var downloadUrl = './php/export_workouts.php?' + $.param(params);
    window.location.href = downloadUrl;
}

function setQuickHistoryRange(monthsBack, btnEl) {
    $('.stats_range_btn').removeClass('is-active');
    if (btnEl) {
        $(btnEl).addClass('is-active');
    }
    var now = new Date();
    var start = new Date();
    if (monthsBack === 0) {
        start = new Date(2011, 0, 1);
    } else {
        start.setMonth(now.getMonth() - monthsBack);
    }
    var startIso = toIsoDateStr(start);
    var endIso = toIsoDateStr(now);

    $('#periodStartDate, #historySubDateFrom').val(startIso);
    $('#periodEndDate, #historySubDateTo').val(endIso);
    window.historyVisibleLimit = 200;
    drawRunnerCharts();
}

// לחיצה על כפתור "חפש" בפאנל הסינון
function executeHistorySearch() {
    var subFrom = $('#historySubDateFrom').val();
    var subTo = $('#historySubDateTo').val();
    var runnerId = $('#users').val() || String(memberId);

    // אם המשתמש הרחיב או שינה את התאריכים בפאנל הסינון מעבר למה שכבר נטען מהשרת - נסנכרן ונשלוף מהשרת!
    if (subFrom && subTo) {
        $('#periodStartDate').val(subFrom);
        $('#periodEndDate').val(subTo);
    }

    var needServerReload = (
        String(window.loadedServerRange.runnerId) !== String(runnerId) ||
        (subFrom && subFrom !== window.loadedServerRange.start) ||
        (subTo && subTo !== window.loadedServerRange.end)
    );

    window.historyVisibleLimit = 200;
    if (needServerReload) {
        $('.stats_range_btn').removeClass('is-active');
        drawRunnerCharts();
    } else {
        renderHistoryViews();
    }
}

function setQuickCategoryChip(cat, btnEl) {
    window.activeQuickCategory = cat;
    $('.hist_quick_chip.is-cat').removeClass('is-active');
    if (btnEl) $(btnEl).addClass('is-active');
    if (cat !== 'all') {
        $('#historyTypeFilter').val('');
    }
    window.historyVisibleLimit = 200;
    renderHistoryViews();
}

function setQuickDistancePreset(minKm, maxKm, btnEl) {
    var $btn = $(btnEl);
    if ($btn.hasClass('is-active')) {
        $btn.removeClass('is-active');
        $('#historyMinDistance').val('');
        $('#historyMaxDistance').val('');
    } else {
        $('.hist_quick_chip.is-dist').removeClass('is-active');
        $btn.addClass('is-active');
        $('#historyMinDistance').val(minKm !== null ? minKm : '');
        $('#historyMaxDistance').val(maxKm !== null ? maxKm : '');
    }
    window.historyVisibleLimit = 200;
    renderHistoryViews();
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

function getFilteredAndSortedHistoryRows() {
    var rows = (window.allRunnerReportRows || []).slice();

    var typeFilter   = $('#historyTypeFilter').val() || '';
    var raceFilter   = $('#historyRaceFilter').val() || '';
    var shoeFilter   = $('#historyShoeFilter').val() || '';
    var courseFilter = $('#historyCourseFilter').val() || '';
    var rpeMin       = parseInt($('#historyMinRpe').val(), 10) || 0;

    var rawMinD = $.trim($('#historyMinDistance').val());
    var rawMaxD = $.trim($('#historyMaxDistance').val());
    var minD = (rawMinD !== '') ? parseFloat(rawMinD) : NaN;
    var maxD = (rawMaxD !== '') ? parseFloat(rawMaxD) : NaN;
    if (!isNaN(maxD) && maxD <= 0 && (isNaN(minD) || minD <= 0)) {
        maxD = NaN;
    }

    var subDateFrom = $('#historySubDateFrom').val() || '';
    var subDateTo   = $('#historySubDateTo').val() || '';

    var fastestPaceSec = parsePaceInputToSec($('#historyPaceFastest').val());
    var slowestPaceSec = parsePaceInputToSec($('#historyPaceSlowest').val());
    var minPulse       = parseInt($('#historyMinPulse').val(), 10) || 0;
    var minElev        = parseInt($('#historyMinElevation').val(), 10) || 0;

    var q = $.trim($('#historySearchText').val() || '').toLowerCase();
    var quickCat = window.activeQuickCategory || 'all';

    var filtered = rows.filter(function (row) {
        if (!row || !row[0]) return false;

        var wType      = String(row[2] || '');
        var dist       = Number(row[3]) || 0;
        var pulse      = parseInt(row[6], 10) || 0;
        var elev       = parseInt(row[8], 10) || 0;
        var rpe        = parseInt(row[10], 10) || 0;
        var isoDate    = String(row[11] || '');
        var rTypeId    = Number(row[12]) || 0;
        var paceSec    = Number(row[13]) || 0;
        var raceNm     = String(row[14] || '');
        var shoeNm     = String(row[15] || '');
        var crsNm      = String(row[16] || '');
        var raceTypeNm = String(row[18] || '');
        var isRaceRow  = (rTypeId === 8 || wType === 'תחרות' || raceNm !== '');

        // 1. צ'יפ קטגוריה מהירה
        if (quickCat === 'races') {
            if (!isRaceRow) return false;
        } else if (quickCat === 'quality') {
            if ($.inArray(rTypeId, [3, 4, 5, 7]) === -1 &&
                $.inArray(wType, ['הפוגות', 'ריצת קצב', 'פארטלק', 'אימון עליות']) === -1) return false;
        } else if (quickCat === 'long') {
            if (rTypeId !== 6 && wType !== 'ריצה ארוכה' && dist < 20) return false;
        } else if (quickCat === 'easy') {
            if ($.inArray(rTypeId, [1, 2]) === -1 && $.inArray(wType, ['ריצה קלה', 'ריצת קצב בינוני']) === -1) return false;
        } else if (quickCat === 'cross') {
            if ($.inArray(rTypeId, [13, 14, 15, 9]) === -1 &&
                $.inArray(wType, ['שחייה', 'קרוספיט', 'אימון כח', 'ספורט אחר']) === -1) return false;
        }

        // 2. סוג אימון ספציפי
        if (typeFilter && wType !== typeFilter) return false;

        // 3. סינון תחרויות / סוג תחרות
        if (raceFilter === '__ALL_RACES__') {
            if (!isRaceRow) return false;
        } else if (raceFilter === '__RACE_5K__') {
            if (!isRaceRow || dist < 4.5 || dist > 5.6) return false;
        } else if (raceFilter === '__RACE_10K__') {
            if (!isRaceRow || dist < 9.3 || dist > 10.8) return false;
        } else if (raceFilter === '__RACE_HALF__') {
            if (!isRaceRow || dist < 20.0 || dist > 22.5) return false;
        } else if (raceFilter === '__RACE_FULL__') {
            if (!isRaceRow || dist < 40.0 || dist > 44.0) return false;
        } else if (raceFilter.indexOf('__RTYPE__:') === 0) {
            var targetRT = raceFilter.substring(10);
            if (!isRaceRow || raceTypeNm !== targetRT) return false;
        } else if (raceFilter.indexOf('__RNAME__:') === 0) {
            var targetRN = raceFilter.substring(10);
            if (raceNm !== targetRN && String(row[1] || '').indexOf(targetRN) === -1) return false;
        }

        // 4. סינון מרחק
        if (!isNaN(minD) && minD > 0 && dist < minD) return false;
        if (!isNaN(maxD) && maxD > 0 && dist > maxD) return false;

        // 5. תאריכים
        if (subDateFrom && isoDate && isoDate < subDateFrom) return false;
        if (subDateTo && isoDate && isoDate > subDateTo) return false;

        // 6. נעל ומסלול
        if (shoeFilter && shoeNm !== shoeFilter) return false;
        if (courseFilter && crsNm !== courseFilter) return false;

        // 7. טווח קצב
        if (fastestPaceSec > 0 && (paceSec <= 0 || paceSec < fastestPaceSec)) return false;
        if (slowestPaceSec > 0 && (paceSec <= 0 || paceSec > slowestPaceSec)) return false;

        // 8. דופק, טיפוס ו-RPE
        if (minPulse > 0 && pulse < minPulse) return false;
        if (minElev > 0 && elev < minElev) return false;
        if (rpeMin > 0 && rpe < rpeMin) return false;

        // 9. חיפוש חופשי
        if (q) {
            var hay = (row[0] + ' ' + (row[1] || '') + ' ' + wType + ' ' + raceNm + ' ' + raceTypeNm + ' ' + shoeNm + ' ' + crsNm).toLowerCase();
            if (hay.indexOf(q) === -1) return false;
        }

        return true;
    });

    var sortBy = $('#historySortBy').val() || 'date_desc';
    filtered.sort(function (a, b) {
        if (sortBy === 'date_asc') {
            return String(a[11]).localeCompare(String(b[11]));
        }
        if (sortBy === 'dist_desc') {
            return (Number(b[3]) || 0) - (Number(a[3]) || 0);
        }
        if (sortBy === 'dist_asc') {
            return (Number(a[3]) || 0) - (Number(b[3]) || 0);
        }
        if (sortBy === 'pace_fast') {
            var pa = Number(a[13]) || 99999;
            var pb = Number(b[13]) || 99999;
            return pa - pb;
        }
        if (sortBy === 'elev_desc') {
            return (parseInt(b[8], 10) || 0) - (parseInt(a[8], 10) || 0);
        }
        return String(b[11]).localeCompare(String(a[11]));
    });

    return filtered;
}

function renderHistoryViews() {
    var filtered = getFilteredAndSortedHistoryRows();
    var totalCount = filtered.length;
    var totalWorkoutKm = 0;
    var timedKm = 0;
    var timedSec = 0;
    var racesCount = 0;

    filtered.forEach(function (r) {
        var rTypeId = Number(r[12]) || 0;
        var dist = Number(r[3]) || 0;
        var sec = Number(r[17]) || 0;
        if (r[2] !== 'שחייה' && rTypeId !== 14) {
            totalWorkoutKm += dist;
        }
        if (rTypeId !== 14 && rTypeId !== 15 && dist >= 1 && sec > 0) {
            timedKm += dist;
            timedSec += sec;
        }
        if (rTypeId === 8 || r[2] === 'תחרות' || r[14]) {
            racesCount++;
        }
    });

    var avgPaceTxt = (timedKm > 0) ? formatSecToPace(timedSec / timedKm) : '—';

    $('#histSummaryCount').text(totalCount);
    $('#histSummaryKm').text(totalWorkoutKm.toFixed(1));
    $('#histSummaryAvgPace').text(avgPaceTxt);
    $('#histSummaryRaces').text(racesCount);

    var visibleRows = filtered.slice(0, window.historyVisibleLimit);

    // 1. טבלת דסקטופ
    var $tbody = $('#historyTableBody').empty();
    if (!visibleRows.length) {
        var emptyHint = (window.allRunnerReportRows && window.allRunnerReportRows.length > 0)
            ? 'לא נמצאו אימונים התואמים למסננים הפעילים — לחץ על "ניקוי כל הסינונים" כדי להציג שוב את כל ' + window.allRunnerReportRows.length + ' האימונים בטווח'
            : 'לא נמצאו אימונים בטווח התאריכים שנבחר — ניתן לבחור תאריכים מוקדמים יותר או ללחוץ למעלה על "כל ההיסטוריה"';
        $tbody.append('<tr><td colspan="11" style="text-align:center; padding:26px; color:#64748b; font-weight:700;">' + Utils.htmlEscape(emptyHint) + '</td></tr>');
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
            var raceName = String(row[14] || '');
            var shoeName = String(row[15] || '');
            var courseName = String(row[16] || '');

            var $tr = $('<tr></tr>');
            $tr.append($('<td class="hist_col_date"></td>').text(row[0]));

            var $typeTd = $('<td></td>');
            $typeTd.append($('<span class="hist_type_badge ' + badgeCls + '"></span>').text(wType));
            if (raceName) {
                $typeTd.append($('<div></div>').append($('<span class="hist_race_subtag"></span>').text('🏆 ' + raceName)));
            }
            if (shoeName) {
                $typeTd.append($('<span class="hist_meta_sub"></span>').text('👟 ' + shoeName));
            }
            if (courseName) {
                $typeTd.append($('<span class="hist_meta_sub"></span>').text('📍 ' + courseName));
            }
            $tr.append($typeTd);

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
        $mobileReport.append('<p class="statistics_mobile_empty">לא נמצאו אימונים התואמים לסינון בטווח זה</p>');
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

            if (row[14]) {
                card.append($('<div></div>').append($('<span class="hist_race_subtag"></span>').text('🏆 ' + row[14])));
            }
            if (mainParts.length) {
                card.append($('<div class="mobile_runner_card_main"></div>').text(mainParts.join('  ·  ')));
            }

            var details = [];
            if (row[15]) details.push('👟 ' + row[15]);
            if (row[16]) details.push('📍 ' + row[16]);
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

    var $moreBar = $('#historyPaginationBar');
    if (totalCount > visibleRows.length) {
        $('#historyLoadMoreBtn').text('הצג עוד אימונים (' + visibleRows.length + ' מתוך ' + totalCount + ')');
        $moreBar.show();
    } else {
        $moreBar.hide();
    }
}

function resetAllHistoryFilters() {
    window.activeQuickCategory = 'all';
    $('.hist_quick_chip').removeClass('is-active');
    $('.hist_quick_chip.is-cat[data-cat="all"]').addClass('is-active');

    $('#historyTypeFilter').val('');
    $('#historyRaceFilter').val('');
    $('#historyShoeFilter').val('');
    $('#historyCourseFilter').val('');
    $('#historyMinDistance').val('');
    $('#historyMaxDistance').val('');
    $('#historyPaceFastest').val('');
    $('#historyPaceSlowest').val('');
    $('#historyMinPulse').val('');
    $('#historyMinElevation').val('');
    $('#historyMinRpe').val('');
    $('#historySearchText').val('');
    $('#historySortBy').val('date_desc');

    // החזרת תאריכי הטבלה לטווח הראשי (שנה אחרונה כברירת מחדל)
    $('#historySubDateFrom').val($('#periodStartDate').val());
    $('#historySubDateTo').val($('#periodEndDate').val());

    window.historyVisibleLimit = 200;
    renderHistoryViews();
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

    if (!window.google || !google.visualization || !google.visualization.ColumnChart) {
        return;
    }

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
    var startIso = $('#periodStartDate').val();
    var endIso   = $('#periodEndDate').val();
    $('#historySubDateFrom').val(startIso);
    $('#historySubDateTo').val(endIso);
    $('#exportDateFrom').val(startIso);
    $('#exportDateTo').val(endIso);
    if (typeof updateExportTargetHint === 'function') {
        updateExportTargetHint();
    }

    drawRunnerData();
    drawRunnerTable();
}

function drawRunnerData() {
    var runner_id = $('#users').val() || memberId;
    if (!runner_id) return;

    var startIso = $('#periodStartDate').val();
    var endIso   = $('#periodEndDate').val();

    $.ajax({
        url: './php/get_runner_weeks.php',
        dataType: "json",
        cache: false,
        data: {
            runner_id: runner_id,
            start_date: startIso,
            end_date: endIso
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
            : "לא נמצאו אימונים בטווח התאריכים הזה — ניתן ללחוץ על 'כל ההיסטוריה'";
        $("#errMsg1").text(msg).show();
        $("#runnerweeks").hide();
        return;
    }

    $("#errMsg1").hide();
    $("#runnerweeks").show();

    if (!window.google || !google.visualization || !google.visualization.ComboChart) {
        return;
    }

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
    var runner_id = $('#users').val() || memberId;
    if (!runner_id) return;

    var startIso = $('#periodStartDate').val();
    var endIso   = $('#periodEndDate').val();

    $('#historyTableBody').html('<tr><td colspan="11" style="text-align:center; padding:24px; color:#6d28d9; font-weight:700;">טוען היסטוריית אימונים...</td></tr>');

    $.ajax({
        url: './php/get_runner_report.php',
        dataType: "text",
        cache: false,
        data: {
            runner_id: runner_id,
            start_date: startIso,
            end_date: endIso
        },
        success: function (rawTxt) {
            var jsonData = null;
            try {
                jsonData = JSON.parse($.trim(rawTxt));
            } catch (e) {
                try { jsonData = Utils.parseJSON(rawTxt); } catch (e2) {}
            }
            var rows = (jsonData && Array.isArray(jsonData.data)) ? jsonData.data : [];
            var meta = (jsonData && jsonData.meta) ? jsonData.meta : {};
            window.allRunnerReportRows = rows;
            window.loadedServerRange = { start: startIso, end: endIso, runnerId: String(runner_id) };
            populateDynamicDropdowns(rows, meta);
            renderHistoryViews();
        },
        error: function () {
            window.allRunnerReportRows = [];
            renderHistoryViews();
        }
    });
}

$(document).ready(function () {
    // 1. מילוי מיידי של פילטרי סוג האימון והתחרות כבר ברגע פתיחת הדף
    initStaticFilterOptions();

    $("#datepicker").datepicker({
        changeYear: true,
        changeMonth: true,
        onSelect: function () {
            drawRunnersWeek();
        }
    });
    $.datepicker.regional['he'];

    // 2. שליפה מיידית של טבלת השנה האחרונה עבור הרץ המחובר (עוד לפני ש-Google Charts מסיים להיטען!)
    Functions.populateUsersSelect(function () {
        drawRunnerTable();
        drawRunnerData();
    });

    // שינוי באחד הפילטרים גם מסנן חי וגם נתמך על ידי כפתור "חפש" ו-Enter
    $(document).on('change', 'select.js-hist-filter', function () {
        if (this.id === 'historyTypeFilter' && $(this).val() !== '') {
            window.activeQuickCategory = 'all';
            $('.hist_quick_chip.is-cat').removeClass('is-active');
            $('.hist_quick_chip.is-cat[data-cat="all"]').addClass('is-active');
        }
        window.historyVisibleLimit = 200;
        renderHistoryViews();
    });

    $(document).on('keydown', '.history_filters_panel input', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            executeHistorySearch();
        }
    });

    $('#periodSearchBtn').on('click', function () {
        $('.stats_range_btn').removeClass('is-active');
        drawRunnerCharts();
    });

    $('#historySearchBtn').on('click', function () {
        executeHistorySearch();
    });

    $('#historyToggleMoreBtn').on('click', function () {
        var $extra = $('#historyExtraFilters');
        var open = !$extra.hasClass('is-open');
        $extra.toggleClass('is-open', open);
        $(this).text(open ? '▲ הסתר מסננים נוספים (נעל, מסלול, קצב, דופק, מאמץ)' : '▼ עוד מסננים (נעל, מסלול, קצב, דופק, טיפוס, RPE)');
    });

    $('#historyResetFilters').on('click', resetAllHistoryFilters);

    $('#historyLoadMoreBtn').on('click', function () {
        window.historyVisibleLimit += 200;
        renderHistoryViews();
    });

    google.charts.load('current', { packages: ['corechart'] });
    google.charts.setOnLoadCallback(function () {
        drawRunnersWeek();
        drawRunnerData();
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
                <input type="text" name="weekly_date" id="datepicker" value="<?php echo $defaultTodaySlash; ?>" autocomplete="off">
            </div>
            <button type="button" class="stats_search_btn" onclick="drawRunnersWeek();">הצג שבוע</button>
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
                <span class="stats_card_subtitle">מוגדר אוטומטית לשנה האחרונה • עמודת המרחק בטבלה מציגה את מרחק האימון המרכזי בלבד (ללא חימום ושחרור)</span>
            </div>
            <button type="button" class="stats_export_trigger_btn" onclick="toggleExportPanel();">
                <span>📥 ייצוא אימונים לקובץ</span>
            </button>
        </div>

        <div class="stats_controls_bar">
            <div class="stats_field_group">
                <label for="users">מתאמן:</label>
                <select id="users" onchange="drawRunnerCharts();"></select>
            </div>
            <div class="stats_field_group">
                <label for="periodStartDate">מתאריך:</label>
                <input type="date" id="periodStartDate" value="<?php echo $defaultYearAgoIso; ?>">
            </div>
            <div class="stats_field_group">
                <label for="periodEndDate">עד תאריך:</label>
                <input type="date" id="periodEndDate" value="<?php echo $defaultTodayIso; ?>">
            </div>
            <button type="button" id="periodSearchBtn" class="stats_search_btn">🔍 הצג טווח</button>

            <div class="stats_quick_ranges" aria-label="טווח תאריכים מהיר">
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(3, this);">3 חודשים</button>
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(6, this);">חצי שנה</button>
                <button type="button" class="stats_range_btn is-active" onclick="setQuickHistoryRange(12, this);">שנה אחרונה</button>
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(24, this);">שנתיים</button>
                <button type="button" class="stats_range_btn" onclick="setQuickHistoryRange(0, this);">כל ההיסטוריה</button>
            </div>
        </div>


        <!-- פאנל ייצוא אימונים לקובץ (Excel / CSV / PDF / JSON / TCX) עם סינון מתאריך עד תאריך -->
        <div id="statsExportPanel" class="stats_export_box" style="display:none;" aria-label="ייצוא היסטוריית אימונים לקובץ">
            <div class="stats_export_head">
                <div>
                    <div class="stats_export_title">📥 ייצוא היסטוריית אימונים לקובץ</div>
                    <div class="stats_export_sub">בחר פורמט קובץ וטווח תאריכים לייצוא (כולל מרחק מרכזי, חימום/שחרור, קצב, דופק, נעליים, הערות וסיכומים)</div>
                </div>
                <span id="exportRunnerNotice" style="font-size:12.5px; font-weight:800; color:#5b21b6; background:#ffffff; padding:4px 12px; border-radius:999px; border:1px solid #d8b4fe;"></span>
            </div>

            <!-- בחירת פורמט הקובץ -->
            <div class="stats_export_formats" role="radiogroup" aria-label="בחירת סוג קובץ">
                <div class="stats_fmt_card is-selected" onclick="selectExportFormat('xlsx', this);">
                    <strong><span>📊 Excel מעוצב</span><span class="stats_fmt_ext">.xlsx</span></strong>
                    <span class="fmt_desc">קובץ אקסל בעברית (RTL) + גיליון סיכום חודשי ושורת סה״כ</span>
                </div>
                <div class="stats_fmt_card" onclick="selectExportFormat('csv', this);">
                    <strong><span>📄 קובץ CSV</span><span class="stats_fmt_ext">.csv</span></strong>
                    <span class="fmt_desc">טבלה אוניברסלית לאקסל, Google Sheets וכלי ניתוח נתונים</span>
                </div>
                <div class="stats_fmt_card" onclick="selectExportFormat('html', this);">
                    <strong><span>🖨️ דוח להדפסה / PDF</span><span class="stats_fmt_ext">PDF</span></strong>
                    <span class="fmt_desc">דוח מסכם מעוצב עם מדדי תקופה לשמירה כ-PDF או הדפסה</span>
                </div>
                <div class="stats_fmt_card" onclick="selectExportFormat('json', this);">
                    <strong><span>🧩 גיבוי JSON מלא</span><span class="stats_fmt_ext">.json</span></strong>
                    <span class="fmt_desc">מבנה נתונים מלא לגיבוי אישי, סקריפטים ואוטומציות</span>
                </div>
                <div class="stats_fmt_card" onclick="selectExportFormat('tcx', this);">
                    <strong><span>⌚ קובץ ספורט TCX</span><span class="stats_fmt_ext">.tcx</span></strong>
                    <span class="fmt_desc">פורמט אימוני ספורט לייבוא סיכומי ריצות ודופק לאפליקציות</span>
                </div>
            </div>

            <!-- סינון תאריכים לייצוא + אפשרויות -->
            <div class="stats_export_controls_row">
                <div class="stats_export_dates_group">
                    <div class="stats_field_group">
                        <label for="exportDateFrom">מתאריך:</label>
                        <input type="date" id="exportDateFrom" value="<?php echo $defaultYearAgoIso; ?>" onchange="$('.stats_export_preset_chip').removeClass('is-active');">
                    </div>
                    <div class="stats_field_group">
                        <label for="exportDateTo">עד תאריך:</label>
                        <input type="date" id="exportDateTo" value="<?php echo $defaultTodayIso; ?>" onchange="$('.stats_export_preset_chip').removeClass('is-active');">
                    </div>

                    <button type="button" class="stats_export_preset_chip" onclick="setExportQuickRange('30d', this);">30 יום</button>
                    <button type="button" class="stats_export_preset_chip" onclick="setExportQuickRange('90d', this);">90 יום</button>
                    <button type="button" class="stats_export_preset_chip" onclick="setExportQuickRange('6m', this);">חצי שנה</button>
                    <button type="button" class="stats_export_preset_chip is-active" onclick="setExportQuickRange('1y', this);">שנה אחרונה</button>
                    <button type="button" class="stats_export_preset_chip" onclick="setExportQuickRange('ytd', this);">מתחילת השנה</button>
                    <button type="button" class="stats_export_preset_chip" onclick="setExportQuickRange('all', this);">כל ההיסטוריה</button>
                </div>
            </div>

            <div class="stats_export_controls_row" style="padding-top:6px; border-top:none;">
                <div class="stats_export_checks">
                    <label>
                        <input type="checkbox" id="exportIncludeCoachChk" checked>
                        <span>כלול עמודת הערות ומשובי מאמן</span>
                    </label>
                    <label>
                        <input type="checkbox" id="exportUseTableFiltersChk">
                        <span>סנן גם לפי המסננים הפעילים בטבלה למטה (סוג אימון / מרחק / תחרות / חיפוש)</span>
                    </label>
                </div>

                <button type="button" id="executeExportBtn" class="stats_export_download_btn" onclick="triggerWorkoutsExport();">⬇️ הורד קובץ Excel (.xlsx)</button>
            </div>
        </div>

        <div id="errMsg1" class="stats_msg_box"></div>
        <div id="runnerweeks" class="stats_chart_box"></div>
        <div id="mobileRunnerWeeks" aria-label="סיכום שבועי לרץ"></div>

        <!-- טבלת היסטוריית האימונים המלאה עם סינון רב-ממדי -->
        <div class="history_section_wrap">
            <div class="history_header_row">
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <h3 class="history_title" style="margin:0;">היסטוריית אימונים מפורטת</h3>
                    <button type="button" class="hist_quick_chip" style="border-color:#c084fc; color:#5b21b6; background:#faf5ff;" onclick="$('#exportUseTableFiltersChk').prop('checked', true); if(!$('#statsExportPanel').is(':visible')) toggleExportPanel(); $('html,body').animate({scrollTop: $('#statsExportPanel').offset().top - 24}, 220);">📥 ייצוא התוצאות לקובץ</button>
                </div>
                <div class="history_summary_pills">
                    <span class="history_pill">אימונים מוצגים: <strong id="histSummaryCount">0</strong></span>
                    <span class="history_pill">סה״כ מרחק אימון: <strong id="histSummaryKm">0.0</strong> ק״מ</span>
                    <span class="history_pill">קצב אימון ממוצע: <strong id="histSummaryAvgPace">—</strong></span>
                    <span class="history_pill">תחרויות: <strong id="histSummaryRaces">0</strong></span>
                </div>
            </div>

            <!-- שורת צ'יפים מהירים: קטגוריות + מרחקים נפוצים -->
            <div class="history_quick_chips_row">
                <span class="history_chip_group_label">סוג מהיר:</span>
                <button type="button" class="hist_quick_chip is-cat is-active" data-cat="all" onclick="setQuickCategoryChip('all', this);">הכל</button>
                <button type="button" class="hist_quick_chip is-cat" data-cat="races" onclick="setQuickCategoryChip('races', this);">🏆 תחרויות</button>
                <button type="button" class="hist_quick_chip is-cat" data-cat="quality" onclick="setQuickCategoryChip('quality', this);">⚡ אימוני איכות</button>
                <button type="button" class="hist_quick_chip is-cat" data-cat="long" onclick="setQuickCategoryChip('long', this);">🏃 ריצות ארוכות</button>
                <button type="button" class="hist_quick_chip is-cat" data-cat="easy" onclick="setQuickCategoryChip('easy', this);">ריצות קלות</button>
                <button type="button" class="hist_quick_chip is-cat" data-cat="cross" onclick="setQuickCategoryChip('cross', this);">🏊 שחייה / קרוספיט / כח</button>
            </div>

            <div class="history_quick_chips_row" style="margin-bottom:14px;">
                <span class="history_chip_group_label">מרחק מהיר:</span>
                <button type="button" class="hist_quick_chip is-dist" onclick="setQuickDistancePreset(5, null, this);">5+ ק״מ</button>
                <button type="button" class="hist_quick_chip is-dist" onclick="setQuickDistancePreset(10, null, this);">10+ ק״מ</button>
                <button type="button" class="hist_quick_chip is-dist" onclick="setQuickDistancePreset(15, null, this);">15+ ק״מ</button>
                <button type="button" class="hist_quick_chip is-dist" onclick="setQuickDistancePreset(20, 23, this);">חצי מרתון (20–23)</button>
                <button type="button" class="hist_quick_chip is-dist" onclick="setQuickDistancePreset(30, null, this);">30+ ק״מ</button>
                <button type="button" class="hist_quick_chip is-dist" onclick="setQuickDistancePreset(40, null, this);">מרתון (40+)</button>
            </div>

            <!-- פאנל סינון ראשי + מסננים מתקדמים -->
            <div class="history_filters_panel">
                <div class="history_filters_grid">
                    <div class="hist_filter_item">
                        <label for="historyTypeFilter">סוג אימון</label>
                        <select id="historyTypeFilter" class="js-hist-filter">
                            <option value="">כל סוגי האימונים</option>
                        </select>
                    </div>

                    <div class="hist_filter_item">
                        <label for="historyRaceFilter">תחרות / סוג תחרות</label>
                        <select id="historyRaceFilter" class="js-hist-filter">
                            <option value="">כל האימונים והתחרויות</option>
                        </select>
                    </div>

                    <div class="hist_filter_item">
                        <label for="historySubDateFrom">מתאריך</label>
                        <input type="date" id="historySubDateFrom" value="<?php echo $defaultYearAgoIso; ?>">
                    </div>

                    <div class="hist_filter_item">
                        <label for="historySubDateTo">עד תאריך</label>
                        <input type="date" id="historySubDateTo" value="<?php echo $defaultTodayIso; ?>">
                    </div>

                    <div class="hist_filter_item">
                        <label>טווח מרחק אימון (ק״מ)</label>
                        <div class="hist_inline_pair">
                            <input type="number" id="historyMinDistance" min="0" step="0.1" placeholder="ממרחק" autocomplete="off">
                            <input type="number" id="historyMaxDistance" min="0" step="0.1" placeholder="עד מרחק" autocomplete="off">
                        </div>
                    </div>

                    <div class="hist_filter_item">
                        <label for="historySortBy">מיון תוצאות</label>
                        <select id="historySortBy" class="js-hist-filter">
                            <option value="date_desc">תאריך (מהחדש לישן)</option>
                            <option value="date_asc">תאריך (מהישן לחדש)</option>
                            <option value="dist_desc">מרחק (מהארוך לקצר)</option>
                            <option value="dist_asc">מרחק (מהקצר לארוך)</option>
                            <option value="pace_fast">קצב (מהמהיר לאיטי)</option>
                            <option value="elev_desc">טיפוס (מהגבוה לנמוך)</option>
                        </select>
                    </div>

                    <div class="hist_filter_item is-wide">
                        <label for="historySearchText">חיפוש חופשי בתיאור / הערות / תחרות</label>
                        <input type="search" id="historySearchText" placeholder="למשל: גבעת רם, סביליה, פארטלק, אדידס..." autocomplete="off">
                    </div>
                </div>

                <!-- מסננים נוספים (נעל, מסלול, קצב, דופק, טיפוס, מאמץ) -->
                <div id="historyExtraFilters" class="history_extra_filters">
                    <div class="hist_filter_item">
                        <label for="historyShoeFilter">נעל אימון</label>
                        <select id="historyShoeFilter" class="js-hist-filter">
                            <option value="">כל הנעליים</option>
                        </select>
                    </div>

                    <div class="hist_filter_item">
                        <label for="historyCourseFilter">מסלול</label>
                        <select id="historyCourseFilter" class="js-hist-filter">
                            <option value="">כל המסלולים</option>
                        </select>
                    </div>

                    <div class="hist_filter_item">
                        <label>טווח קצב (דק׳:שנ׳ לק״מ)</label>
                        <div class="hist_inline_pair">
                            <input type="text" id="historyPaceFastest" placeholder="מהיר מ- (3:45)" autocomplete="off">
                            <input type="text" id="historyPaceSlowest" placeholder="איטי עד (4:30)" autocomplete="off">
                        </div>
                    </div>

                    <div class="hist_filter_item">
                        <label>דופק / טיפוס מינימלי</label>
                        <div class="hist_inline_pair">
                            <input type="number" id="historyMinPulse" min="0" placeholder="דופק מ-" autocomplete="off">
                            <input type="number" id="historyMinElevation" min="0" placeholder="טיפוס מ- (מ׳)" autocomplete="off">
                        </div>
                    </div>

                    <div class="hist_filter_item">
                        <label for="historyMinRpe">רמת מאמץ מינימלית (RPE)</label>
                        <select id="historyMinRpe" class="js-hist-filter">
                            <option value="">כל רמות המאמץ</option>
                            <option value="4">בינוני ומעלה (4+)</option>
                            <option value="7">קשה ומעלה (7+)</option>
                            <option value="9">קצה / תחרות (9–10)</option>
                        </select>
                    </div>
                </div>

                <div class="history_filters_bottom_bar">
                    <button type="button" id="historyToggleMoreBtn" class="history_toggle_more_filters">▼ עוד מסננים (נעל, מסלול, קצב, דופק, טיפוס, RPE)</button>
                    <div class="history_actions_group">
                        <button type="button" id="historyResetFilters" class="history_reset_btn">ניקוי כל הסינונים</button>
                        <button type="button" id="historySearchBtn" class="stats_search_btn">🔍 חפש</button>
                    </div>
                </div>
            </div>

            <div id="desktopHistoryTableWrap" class="history_table_scroll">
                <table class="history_table">
                    <thead>
                        <tr>
                            <th>תאריך</th>
                            <th>סוג אימון / תחרות</th>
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
