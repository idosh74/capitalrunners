<?php
require_once 'php/html_page_init.php';
$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isCoach = ($memberAuthentication->isCoach() == 1);
$isAdmin = ($memberAuthentication->isAdmin() == 1);

if (!$isCoach && !$isAdmin) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - מכ״ם קבוצה למאמן</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href="./css/runlog.css?v=<?php echo CSS_VERSION;?>" rel="stylesheet" type="text/css"/>

<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/json2.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>

<style>
.cr_page {
    font-family: "Assistant", sans-serif;
    color: #1e1035;
    padding-bottom: 44px;
}

.cr_role_badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 13px;
    border-radius: 999px;
    background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 52%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    box-shadow: 0 4px 12px rgba(109, 40, 217, 0.22);
}

.cr_week_nav {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #ffffff;
    border: 1px solid #d8b4fe;
    border-radius: 999px;
    padding: 4px 8px;
    box-shadow: 0 2px 8px rgba(76, 29, 149, 0.06);
}

.cr_week_btn {
    border: none;
    background: #f3e8ff;
    color: #4c1d95;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    padding: 5px 12px;
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.14s ease, color 0.14s ease;
}

.cr_week_btn:hover:not(:disabled) {
    background: #6d28d9;
    color: #ffffff;
}

.cr_week_btn:disabled {
    opacity: 0.4;
    cursor: default;
}

.cr_week_label {
    font-family: "Rubik", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    color: #2e1065;
    padding: 0 6px;
    direction: ltr;
}

/* כרטיסי KPI עליונים */
.cr_kpi_grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

@media screen and (max-width: 960px) {
    .cr_kpi_grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media screen and (max-width: 560px) {
    .cr_kpi_grid {
        grid-template-columns: 1fr;
    }
}

.cr_kpi_card {
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 16px;
    padding: 16px 18px;
    box-shadow: 0 6px 18px rgba(76, 29, 149, 0.06);
    cursor: pointer;
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.cr_kpi_card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(76, 29, 149, 0.11);
}

.cr_kpi_card.is-alert-red {
    border-right: 5px solid #e11d48;
    background: linear-gradient(180deg, #ffffff 0%, #fff1f2 100%);
}
.cr_kpi_card.is-alert-amber {
    border-right: 5px solid #d97706;
    background: linear-gradient(180deg, #ffffff 0%, #fffbeb 100%);
}
.cr_kpi_card.is-alert-purple {
    border-right: 5px solid #7c3aed;
    background: linear-gradient(180deg, #ffffff 0%, #faf5ff 100%);
}
.cr_kpi_card.is-ok-green {
    border-right: 5px solid #16a34a;
}

.cr_kpi_top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-family: "Rubik", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    color: #4c1d95;
}

.cr_kpi_num {
    font-family: "Rubik", sans-serif;
    font-size: 28px;
    font-weight: 800;
    color: #1e1035;
    line-height: 1.15;
}

.cr_kpi_sub {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

/* מגש התרעה מרוכז למתאמנים שלא כתבו מעל שבוע */
.cr_inactive_alert_box {
    background: linear-gradient(135deg, #fffbeb 0%, #fef2f2 100%);
    border: 1.5px solid #f59e0b;
    border-right: 6px solid #dc2626;
    border-radius: 16px;
    padding: 14px 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.cr_inactive_alert_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}

.cr_inactive_alert_title {
    font-family: "Rubik", sans-serif;
    font-size: 15.5px;
    font-weight: 800;
    color: #991b1b;
    display: flex;
    align-items: center;
    gap: 8px;
}

.cr_inactive_chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.cr_inactive_chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #fca5a5;
    color: #7f1d1d;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s ease;
}

.cr_inactive_chip:hover {
    background: #fee2e2;
    border-color: #ef4444;
}

.cr_inactive_days_tag {
    padding: 1px 7px;
    border-radius: 999px;
    background: #dc2626;
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 800;
}

/* סרגל סינון וחיפוש */
.cr_toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}

.cr_filter_pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.cr_filter_pill {
    border: 1px solid #e9d5ff;
    background: #faf5ff;
    color: #4c1d95;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    padding: 6px 13px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.14s ease;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.cr_filter_pill:hover {
    background: #f3e8ff;
}

.cr_filter_pill.active {
    background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 52%, #d91b82 100%);
    border-color: transparent;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(109, 40, 217, 0.22);
}

.cr_pill_cnt {
    padding: 0 6px;
    border-radius: 999px;
    font-family: "Rubik", sans-serif;
    font-size: 11px;
    font-weight: 800;
    background: rgba(109, 40, 217, 0.12);
    color: inherit;
}
.cr_filter_pill.active .cr_pill_cnt {
    background: rgba(255, 255, 255, 0.24);
    color: #ffffff;
}

.cr_search_wrap {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.cr_search_input {
    min-width: 200px;
    height: 36px;
    padding: 4px 14px;
    border: 1px solid #d8b4fe;
    border-radius: 999px !important;
    background: #faf8ff;
    font-size: 14px;
    font-weight: 600;
}

/* טבלת המכ"ם */
.cr_table_wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e9d5ff;
    border-radius: 14px;
    background: #ffffff;
}

.cr_table {
    width: 100%;
    border-collapse: collapse;
    text-align: right;
    font-size: 14px;
}

.cr_table thead th {
    background: #2e1065;
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    padding: 12px 11px;
    white-space: nowrap;
    cursor: pointer;
    user-select: none;
    border-bottom: 2px solid #4c1d95;
}

.cr_table thead th:hover {
    background: #3b0764;
}

.cr_table tbody tr {
    border-bottom: 1px solid #f3e8ff;
    transition: background 0.12s ease;
}

.cr_table tbody tr:nth-child(even) {
    background: #fcfaff;
}

.cr_table tbody tr:hover {
    background: #f5f0ff !important;
}

.cr_table tbody tr.row-tone-fatigue {
    background: #fff1f2;
    box-shadow: inset -4px 0 0 #e11d48;
}

.cr_table tbody tr.row-tone-inactive {
    background: #fffbeb;
    box-shadow: inset -4px 0 0 #d97706;
}

.cr_table tbody tr.row-tone-feedback {
    background: #faf5ff;
    box-shadow: inset -4px 0 0 #7c3aed;
}

.cr_table tbody td {
    padding: 10px 11px;
    vertical-align: middle;
}

.cr_runner_cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.cr_runner_name {
    font-family: "Rubik", sans-serif;
    font-size: 14.5px;
    font-weight: 800;
    color: #1e1035;
}

/* עמודות מרוץ מטרה ומרוצים קרובים */
.cr_race_col {
    min-width: 175px;
    max-width: 235px;
}

.cr_race_box {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.cr_race_title_line {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px;
}

.cr_race_name {
    font-family: "Rubik", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    color: #2e1065;
}

.cr_race_cd_badge {
    display: inline-block;
    padding: 1px 7px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    background: #ede9fe;
    color: #5b21b6;
    white-space: nowrap;
}
.cr_race_cd_badge.is-soon {
    background: #fce7f3;
    color: #be185d;
    border: 1px solid #f9a8d4;
}
.cr_race_cd_badge.is-past {
    background: #f1f5f9;
    color: #64748b;
}

.cr_race_meta_line {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
}

.cr_plan_snippet {
    font-size: 11.5px;
    font-weight: 700;
    color: #065f46;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 8px;
    padding: 3px 7px;
    max-width: 215px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.cr_mini_link_btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    width: fit-content;
    padding: 3px 9px;
    border-radius: 999px;
    border: 1px dashed #c084fc;
    background: #faf5ff;
    color: #5b21b6;
    font-family: "Assistant", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.13s ease;
}
.cr_mini_link_btn:hover {
    background: #ede9fe;
    border-style: solid;
    border-color: #7c3aed;
}
.cr_mini_link_btn.has-plan {
    border-style: solid;
    border-color: #c4b5fd;
    background: #ffffff;
}

.cr_sec_race_item {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 5px 8px;
    border-radius: 10px;
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    cursor: pointer;
    transition: background 0.12s ease, border-color 0.12s ease;
}
.cr_sec_race_item:hover {
    background: #f3e8ff;
    border-color: #c084fc;
}

/* עמודת ק"מ מול יעד */
.cr_km_cell {
    min-width: 140px;
}

.cr_km_top {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 5px;
    font-size: 13px;
}

.cr_km_nums {
    font-family: "Rubik", sans-serif;
    font-weight: 800;
    color: #1e1035;
}

.cr_km_nums small {
    font-family: "Assistant", sans-serif;
    font-weight: 600;
    color: #64748b;
    font-size: 12px;
}

.cr_km_pct {
    font-size: 11.5px;
    font-weight: 800;
    color: #5b21b6;
}

.cr_prog_track {
    width: 100%;
    height: 8px;
    background: #ede9fe;
    border-radius: 999px;
    overflow: hidden;
}

.cr_prog_fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #6d28d9, #d91b82);
}

.cr_prog_fill.is-done {
    background: linear-gradient(90deg, #16a34a, #22c55e);
}

/* תגיות סטטוס והתרעות */
.cr_badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.cr_badge_ok {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.cr_badge_fatigue {
    background: #ffe4e6;
    color: #9f1239;
    border: 1px solid #fda4af;
}

.cr_badge_inactive {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fcd34d;
}

.cr_badge_feedback {
    background: #f3e8ff;
    color: #5b21b6;
    border: 1px solid #d8b4fe;
}

.cr_badge_dormant {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #cbd5e1;
}

.cr_fatigue_detail {
    font-size: 12px;
    font-weight: 700;
    color: #be123c;
    margin-top: 3px;
    max-width: 210px;
    line-height: 1.35;
}

.cr_feedback_meta {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.cr_feedback_snippet {
    font-size: 12px;
    color: #64748b;
    max-width: 195px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* כפתורי פעולה מהירה בשורה */
.cr_actions_cell {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

.cr_act_btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 11px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #ffffff;
    color: #4c1d95 !important;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    text-decoration: none !important;
    cursor: pointer;
    transition: all 0.14s ease;
}

.cr_act_btn:hover {
    background: #f3e8ff;
    border-color: #9333ea;
}

.cr_act_btn_primary {
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    border-color: transparent;
    color: #ffffff !important;
}

.cr_act_btn_primary:hover {
    background: linear-gradient(135deg, #5b21b6, #be185d);
}

/* מודאלים */
.cr_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
}

.cr_modal_box {
    width: 100%;
    max-width: 500px;
    max-height: 92vh;
    overflow-y: auto;
    background: #ffffff;
    border-radius: 18px;
    padding: 22px 24px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.32);
    direction: rtl;
    text-align: right;
    box-sizing: border-box;
}

.cr_modal_box_wide {
    max-width: 580px;
}

.cr_modal_tabs {
    display: flex;
    gap: 6px;
    background: #f3e8ff;
    padding: 4px;
    border-radius: 12px;
    margin-bottom: 14px;
}

.cr_modal_tab {
    flex: 1;
    border: none;
    background: transparent;
    color: #4c1d95;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    padding: 8px 10px;
    border-radius: 9px;
    cursor: pointer;
    transition: all 0.14s ease;
}
.cr_modal_tab.active {
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(109, 40, 217, 0.22);
}

.cr_form_grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 10px;
}
@media screen and (max-width: 540px) {
    .cr_form_grid {
        grid-template-columns: 1fr;
    }
}

.cr_field_group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.cr_field_group label {
    font-size: 12.5px;
    font-weight: 800;
    color: #3b0764;
}

.cr_field_input {
    width: 100%;
    height: 36px;
    padding: 4px 10px;
    border: 1.5px solid #d8b4fe;
    border-radius: 10px;
    background: #faf8ff;
    font-family: "Assistant", sans-serif;
    font-size: 14px;
    font-weight: 600;
    color: #1e1035;
    box-sizing: border-box;
}

.cr_existing_sec_list {
    display: flex;
    flex-direction: column;
    gap: 7px;
    margin-bottom: 12px;
    max-height: 165px;
    overflow-y: auto;
}

.cr_existing_sec_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 11px;
    border-radius: 11px;
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    font-size: 13px;
}

/* פס התקדמות וסינון מהיר: משוב מאמן על אימון האיכות האחרון */
.cr_last_fb_strip {
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 16px;
    padding: 14px 18px;
    box-shadow: 0 4px 14px rgba(76, 29, 149, 0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
}

.cr_last_fb_left {
    display: flex;
    align-items: center;
    gap: 14px;
    flex: 1;
    min-width: 260px;
}

.cr_last_fb_title {
    font-family: "Rubik", sans-serif;
    font-size: 14.5px;
    font-weight: 800;
    color: #2e1065;
    white-space: nowrap;
}

.cr_last_fb_bar_wrap {
    flex: 1;
    max-width: 310px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.cr_last_fb_bar_track {
    width: 100%;
    height: 10px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
}

.cr_last_fb_bar_fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #16a34a, #22c55e);
    transition: width 0.25s ease;
}

.cr_last_fb_counts {
    font-size: 12.5px;
    font-weight: 700;
    color: #475569;
}

.cr_last_fb_pills {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.cr_lfb_pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 13px;
    border-radius: 999px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.14s ease;
}

.cr_lfb_pill:hover {
    border-color: #c084fc;
    background: #faf5ff;
}

.cr_lfb_pill.is-pending.active {
    background: #fef2f2;
    border-color: #f43f5e;
    color: #9f1239;
    box-shadow: 0 3px 10px rgba(244, 63, 94, 0.16);
}

.cr_lfb_pill.is-done.active {
    background: #ecfdf5;
    border-color: #10b981;
    color: #065f46;
    box-shadow: 0 3px 10px rgba(16, 185, 129, 0.16);
}

.cr_lfb_pill.is-all.active {
    background: #4c1d95;
    border-color: #4c1d95;
    color: #ffffff;
}

.cr_lfb_count_badge {
    padding: 1px 7px;
    border-radius: 999px;
    font-family: "Rubik", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
    background: rgba(15, 23, 42, 0.08);
}

.cr_lfb_pill.is-all.active .cr_lfb_count_badge {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

.cr_last_ev_tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
    margin-bottom: 3px;
    width: fit-content;
}

.cr_last_ev_tag.is-done {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.cr_last_ev_tag.is-pending {
    background: #fff1f2;
    color: #be123c;
    border: 1px solid #fecdd3;
}

/* === קבוצות מתאמנים מותאמות למאמן === */
.cr_groups_bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 11px 14px;
    margin-bottom: 12px;
    border-radius: 14px;
    background: linear-gradient(135deg, #faf5ff 0%, #fdf2f8 100%);
    border: 1px solid #e9d5ff;
}

.cr_groups_pills_wrap {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
}

.cr_groups_label {
    font-family: "Rubik", sans-serif;
    font-size: 13px;
    font-weight: 800;
    color: #3b0764;
    margin-left: 4px;
    white-space: nowrap;
}

.cr_group_pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 13px;
    border-radius: 999px;
    border: 1.5px solid #d8b4fe;
    background: #ffffff;
    color: #3b0764;
    font-family: "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.14s ease;
}
.cr_group_pill:hover {
    background: #f3e8ff;
    transform: translateY(-1px);
}
.cr_group_pill.active {
    color: #ffffff !important;
    border-color: transparent !important;
    box-shadow: 0 4px 12px rgba(76, 29, 149, 0.24);
}
.cr_group_dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
.cr_group_pill.active .cr_group_dot {
    background: #ffffff !important;
}

/* סרגל פעולה צף בעת סימון מספר מתאמנים בטבלה */
.cr_bulk_bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 16px;
    margin-bottom: 12px;
    border-radius: 14px;
    background: linear-gradient(135deg, #2e1065 0%, #5b21b6 55%, #be185d 100%);
    color: #ffffff;
    box-shadow: 0 8px 22px rgba(91, 33, 182, 0.25);
}
.cr_bulk_bar.is-open {
    display: flex;
}
.cr_bulk_left {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: "Rubik", sans-serif;
    font-size: 14px;
    font-weight: 800;
}
.cr_bulk_controls {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.cr_bulk_input, .cr_bulk_select {
    height: 34px;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.45);
    background: #ffffff;
    color: #1e1035;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    box-sizing: border-box;
}
.cr_bulk_input {
    min-width: 195px;
}
.cr_color_dots {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: rgba(255, 255, 255, 0.16);
    padding: 4px 8px;
    border-radius: 999px;
}
.cr_color_choice {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    border: 2px solid transparent;
    cursor: pointer;
    padding: 0;
}
.cr_color_choice.is-picked {
    border-color: #ffffff;
    transform: scale(1.18);
    box-shadow: 0 0 0 2px rgba(0, 0, 0, 0.25);
}

.cr_chk_th, .cr_chk_td {
    width: 34px;
    text-align: center !important;
    padding-left: 6px !important;
    padding-right: 10px !important;
}
.cr_row_chk, #crSelectAllChk {
    width: 16px;
    height: 16px;
    cursor: pointer;
    accent-color: #6d28d9;
}
.cr_table tbody tr.is-row-checked {
    background: #f3e8ff !important;
}

.cr_runner_groups_row {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 3px;
}
.cr_runner_grp_tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 7px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    background: #f3e8ff;
    color: #4c1d95;
    border: 1px solid #d8b4fe;
    cursor: pointer;
}
.cr_runner_grp_tag:hover {
    opacity: 0.85;
}

.cr_grp_members_checklist {
    max-height: 235px;
    overflow-y: auto;
    border: 1px solid #e9d5ff;
    border-radius: 12px;
    padding: 8px 10px;
    background: #faf8ff;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px;
}
@media screen and (max-width: 520px) {
    .cr_grp_members_checklist {
        grid-template-columns: 1fr;
    }
}
.cr_grp_member_item {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 5px 8px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #f3e8ff;
    font-size: 13px;
    font-weight: 700;
    color: #1e1035;
    cursor: pointer;
}
.cr_grp_member_item:hover {
    background: #f3e8ff;
}


/* === תגית תוכנית אימון משויכת וסינון לפי תוכנית במכ״ם === */
.cr_runner_plan_tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    background: #ede9fe;
    color: #4c1d95;
    border: 1px solid #c4b5fd;
    cursor: pointer;
    width: fit-content;
    margin-top: 2px;
}
.cr_runner_plan_tag:hover {
    background: #ddd6fe;
}
.cr_runner_plan_add {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 1px 7px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    background: transparent;
    color: #7c3aed;
    border: 1px dashed #c4b5fd;
    cursor: pointer;
    width: fit-content;
    margin-top: 2px;
}
.cr_runner_plan_add:hover {
    background: #faf5ff;
    border-style: solid;
}
.cr_bulk_action_btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 13px;
    border-radius: 999px;
    border: 1px solid #f9a8d4;
    background: linear-gradient(135deg, #be185d 0%, #6d28d9 100%);
    color: #ffffff !important;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(190, 24, 93, 0.22);
    transition: transform 0.13s ease, opacity 0.13s ease;
}
.cr_bulk_action_btn:hover {
    transform: translateY(-1px);
    opacity: 0.94;
}
.cr_garmin_push_btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid #7dd3fc;
    background: #0284c7;
    color: #ffffff !important;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
}
.cr_garmin_push_btn:hover {
    background: #0369a1;
}

</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="rl_dash_wrap cr_page">
    <header class="rl_dash_title_row">
        <div class="rl_dash_title_right">
            <h1 class="rl_dash_h1">📡 מכ״ם קבוצה למאמן</h1>
            <span class="cr_role_badge">🔒 תצוגת מאמן ואדמין בלבד</span>
        </div>
        <div class="rl_dash_header_left" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <a href="training_plans.php" class="cr_act_btn cr_act_btn_primary" style="padding:6px 14px; font-size:13px;">📋 בנייה וניהול תוכניות אימון ←</a>
            <div class="cr_week_nav" aria-label="בחירת שבוע לניתוח">
                <button type="button" id="crPrevWeekBtn" class="cr_week_btn">שבוע קודם →</button>
                <span id="crWeekLabel" class="cr_week_label">--/-- – --/--</span>
                <button type="button" id="crNextWeekBtn" class="cr_week_btn" disabled>← שבוע הבא</button>
                <button type="button" id="crCurrWeekBtn" class="cr_week_btn" style="display:none;">השבוע הנוכחי</button>
            </div>
        </div>
    </header>

    <!-- 4 כרטיסי סיכום והתרעות ללחיצה מהירה -->
    <section class="cr_kpi_grid" aria-label="סיכום מצב הקבוצה והתרעות">
        <article class="cr_kpi_card is-ok-green" onclick="setRadarFilter('all');">
            <div class="cr_kpi_top">
                <span>מתאמנים פעילים וק״מ שבועי</span>
                <span>🏃</span>
            </div>
            <div class="cr_kpi_num"><span id="crKpiActiveCount">0</span> <small style="font-size:15px; color:#64748b; font-weight:700;">רצים</small></div>
            <div class="cr_kpi_sub" id="crKpiTeamKmSub">סה״כ השבוע: 0.0 ק״מ ב-0 אימונים</div>
        </article>

        <article class="cr_kpi_card is-alert-amber" onclick="setRadarFilter('inactive');">
            <div class="cr_kpi_top">
                <span>לא כתבו ביומן מעל שבוע</span>
                <span>⚠️</span>
            </div>
            <div class="cr_kpi_num" id="crKpiInactive7d">0</div>
            <div class="cr_kpi_sub">מתאמנים עם פער של 8+ ימים מאימון אחרון</div>
        </article>

        <article class="cr_kpi_card is-alert-purple" onclick="setRadarFilter('feedback');">
            <div class="cr_kpi_top">
                <span>ללא הערת מאמן 21+ יום</span>
                <span>💬</span>
            </div>
            <div class="cr_kpi_num" id="crKpiNoFeedback">0</div>
            <div class="cr_kpi_sub">מתאמנים פעילים שכדאי לתת להם מילה/משוב</div>
        </article>

        <article class="cr_kpi_card is-alert-red" onclick="setRadarFilter('fatigue');">
            <div class="cr_kpi_top">
                <span>איתות עייפות / עומס חריג</span>
                <span>🚨</span>
            </div>
            <div class="cr_kpi_num" id="crKpiFatigue">0</div>
            <div class="cr_kpi_sub">RPE גבוה בריצה קלה או עומס מצטבר חריג</div>
        </article>
    </section>

    <!-- באנר התרעה ייעודי למתאמנים שלא הזינו אימונים מעל שבוע -->
    <section id="crInactiveAlertSection" class="cr_inactive_alert_box" style="display:none;" role="alert">
        <div class="cr_inactive_alert_head">
            <div class="cr_inactive_alert_title">
                <span>🔔 שים לב — מתאמנים שלא עדכנו יומן כבר יותר משבוע:</span>
            </div>
            <button type="button" class="cr_act_btn" onclick="setRadarFilter('inactive');">הצג רק אותם בטבלה ↓</button>
        </div>
        <div id="crInactiveChipsList" class="cr_inactive_chips"></div>
    </section>

    <!-- בקרת משוב על אימון האיכות האחרון בלבד (ארוכה, קצב, קצב בינוני, פארטלק, הפוגות, עליות, תחרות) -->
    <section class="cr_last_fb_strip" aria-label="סינון לפי הערת מאמן על אימון האיכות האחרון">
        <div class="cr_last_fb_left">
            <div>
                <div class="cr_last_fb_title">✍️ משוב על אימון האיכות האחרון:</div>
                <div style="font-size:11.5px; color:#64748b; font-weight:600;">ארוכה / קצב / קצב בינוני / פארטלק / הפוגות / עליות / תחרות (ללא קלות)</div>
            </div>
            <div class="cr_last_fb_bar_wrap">
                <div class="cr_last_fb_bar_track">
                    <div id="crLastFbBarFill" class="cr_last_fb_bar_fill" style="width:0%;"></div>
                </div>
                <div id="crLastFbProgressTxt" class="cr_last_fb_counts">טוען סטטוס משובים...</div>
            </div>
        </div>
        <div class="cr_last_fb_pills" id="crLastWorkoutFbGroup" role="group" aria-label="סינון אימון איכות אחרון">
            <button type="button" class="cr_lfb_pill is-all active" data-lfb="all" onclick="setLastWorkoutFbFilter('all');">
                <span>הכל</span>
                <span id="crLfbAllCnt" class="cr_lfb_count_badge">0</span>
            </button>
            <button type="button" class="cr_lfb_pill is-pending" data-lfb="uncommented" onclick="setLastWorkoutFbFilter('uncommented');">
                <span>⏳ טרם קיבלו הערה לאימון האחרון</span>
                <span id="crLfbPendingCnt" class="cr_lfb_count_badge">0</span>
            </button>
            <button type="button" class="cr_lfb_pill is-done" data-lfb="commented" onclick="setLastWorkoutFbFilter('commented');">
                <span>✅ קיבלו הערה לאימון האחרון</span>
                <span id="crLfbDoneCnt" class="cr_lfb_count_badge">0</span>
            </button>
            <button type="button" class="cr_lfb_pill is-done" data-lfb="mine" onclick="setLastWorkoutFbFilter('mine');" title="מתאמנים שאתה ספציפית כתבת להם הערה על אימון האיכות האחרון">
                <span>👤 הערה ממני</span>
                <span id="crLfbMineCnt" class="cr_lfb_count_badge">0</span>
            </button>
        </div>
    </section>

    <!-- טבלת המכ"ם הראשית -->
    <section class="rl_dash_card">
        <!-- סרגל סינון וניהול קבוצות מאמן + תוכניות אימון + שליחה מרוכזת בלחיצה אחת -->
        <div class="cr_groups_bar" aria-label="סינון לפי קבוצות מאמן ותוכניות אימון">
            <div class="cr_groups_pills_wrap">
                <span class="cr_groups_label">👥 קבוצות מאמן:</span>
                <div id="crCoachGroupsPills" style="display:flex; flex-wrap:wrap; gap:6px;"></div>
            </div>
            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                <select id="crPlanFilterSelect" class="cr_bulk_select" style="border-color:#d8b4fe; height:32px; font-size:12.5px;" onchange="setTrainingPlanFilter(this.value);" title="סינון לפי תוכנית אימון משויכת">
                    <option value="0">📋 כל תוכניות האימון</option>
                </select>
                <button type="button" id="crGroupBulkMsgBtn" class="cr_bulk_action_btn" style="display:none;" onclick="openBulkActionModal('group');">📣 עדכון מרוץ / תוכנית לכל הקבוצה</button>
                <button type="button" id="crGroupGarminPushBtn" class="cr_garmin_push_btn" style="display:none;" onclick="pushGarminWeekForTarget('group');" title="דחיפת אימוני השבוע הקרוב ב-Garmin לכל חברי הקבוצה המסוננת">⌚ דחוף השבוע ל-Garmin</button>
                <button type="button" id="crEditActiveGroupBtn" class="cr_act_btn" style="display:none;" onclick="openGroupsModalForCurrent();">✏️ ערוך קבוצה</button>
                <button type="button" class="cr_act_btn" onclick="openCoachGroupsModal(0);">⚙️ יצירה / ניהול קבוצות</button>
            </div>
        </div>

        <!-- סרגל פעולה מהיר שמופיע אוטומטית ברגע שמסמנים מתאמנים בטבלה -->
        <div id="crBulkSelectionBar" class="cr_bulk_bar" role="region" aria-label="שיוך מתאמנים מסומנים לקבוצה">
            <div class="cr_bulk_left">
                <span>☑️ נבחרו <span id="crSelectedRunnersCnt">0</span> מתאמנים</span>
                <button type="button" class="cr_act_btn" style="padding:3px 10px; font-size:12px;" onclick="clearSelectedRunners();">נקה סימון</button>
            </div>
            <div class="cr_bulk_controls">
                <input type="text" id="crQuickGroupNameInput" class="cr_bulk_input" placeholder="שם לקבוצה חדשה (למשל: דבוקת סביליה)...">
                <div class="cr_color_dots" id="crQuickColorPicker" title="צבע תגית הקבוצה">
                    <button type="button" class="cr_color_choice is-picked" data-col="#6d28d9" style="background:#6d28d9;"></button>
                    <button type="button" class="cr_color_choice" data-col="#d91b82" style="background:#d91b82;"></button>
                    <button type="button" class="cr_color_choice" data-col="#0284c7" style="background:#0284c7;"></button>
                    <button type="button" class="cr_color_choice" data-col="#059669" style="background:#059669;"></button>
                    <button type="button" class="cr_color_choice" data-col="#d97706" style="background:#d97706;"></button>
                </div>
                <button type="button" id="crBtnCreateFromSelected" class="rl_save_pill_btn" style="background:#ffffff; color:#3b0764 !important; font-weight:800;" onclick="createGroupFromSelectedRunners();">➕ צור קבוצה מהמסומנים ✓</button>

                <span id="crAppendExistingWrap" style="display:none; align-items:center; gap:6px;">
                    <span style="font-size:12.5px; opacity:0.85;">או צרף ל:</span>
                    <select id="crAppendGroupSelect" class="cr_bulk_select"></select>
                    <button type="button" class="cr_act_btn" onclick="appendSelectedToExistingGroup();">צרף +</button>
                </span>

                <button type="button" class="cr_act_btn" style="background:#fdf2f8; color:#9d174d !important; border-color:#f9a8d4;" onclick="openBulkActionModal('selected');">📣 שלח מרוץ / תוכנית למסומנים</button>
                <button type="button" class="cr_garmin_push_btn" onclick="pushGarminWeekForTarget('selected');" title="דחיפת אימוני השבוע הקרוב לשעוני Garmin של המתאמנים המסומנים">⌚ דחוף ל-Garmin</button>
                <button type="button" id="crRemoveFromCurrentGrpBtn" class="cr_act_btn" style="display:none; background:#fff1f2; color:#be123c !important; border-color:#fda4af;" onclick="removeSelectedFromActiveGroup();">הסר מהקבוצה הנוכחית ✕</button>
            </div>
        </div>

        <div class="cr_toolbar">
            <div class="cr_filter_pills" id="crFilterGroup" role="tablist">
                <button type="button" class="cr_filter_pill active" data-filter="all">כל המתאמנים הפעילים</button>
                <button type="button" class="cr_filter_pill" data-filter="target_race">
                    <span>🎯 מרוץ מטרה</span>
                    <span id="crCntTargetRace" class="cr_pill_cnt">0</span>
                </button>
                <button type="button" class="cr_filter_pill" data-filter="upcoming_races">
                    <span>🏁 מרוצים/תחרויות קרובים</span>
                    <span id="crCntUpcomingRaces" class="cr_pill_cnt">0</span>
                </button>
                <button type="button" class="cr_filter_pill" data-filter="attention">דורשים תשומת לב ⚡</button>
                <button type="button" class="cr_filter_pill" data-filter="inactive">לא כתבו מעל שבוע ⚠️</button>
                <button type="button" class="cr_filter_pill" data-filter="feedback">ללא הערת מאמן 21+ יום 💬</button>
                <button type="button" class="cr_filter_pill" data-filter="fatigue">עייפות חריגה 🚨</button>
            </div>

            <div class="cr_search_wrap">
                <button type="button" class="cr_act_btn cr_act_btn_primary" onclick="openRacePlanModal(0, 'target', 0);" title="הוספת מרוץ מטרה או תחרות קרובה ותוכנית מרוץ לכל מתאמן בקבוצה">
                    ➕ הוסף מרוץ / תוכנית למתאמן
                </button>
                <input type="text" id="crSearchInput" class="cr_search_input" placeholder="חיפוש מתאמן לפי שם...">
                <label style="font-size:13px; font-weight:700; color:#64748b; display:inline-flex; align-items:center; gap:5px; cursor:pointer;">
                    <input type="checkbox" id="crShowDormantChk">
                    הצג גם לא פעילים (120+ יום)
                </label>
            </div>
        </div>

        <div class="cr_table_wrap">
            <table class="cr_table">
                <thead>
                    <tr>
                        <th class="cr_chk_th" title="סמן / בטל סימון לכל המתאמנים המוצגים"><input type="checkbox" id="crSelectAllChk" aria-label="בחר את כל המוצגים"></th>
                        <th data-sort="name">מתאמן ⇅</th>
                        <th data-sort="priority">סטטוס במכ״ם ⇅</th>
                        <th data-sort="target_race">מרוץ מטרה ותוכנית ⇅</th>
                        <th data-sort="upcoming_races">מרוצים/תחרויות קרובים ⇅</th>
                        <th data-sort="km">ק״מ השבוע מול יעד ⇅</th>
                        <th data-sort="workouts">אימונים השבוע ⇅</th>
                        <th data-sort="last_workout">אימון אחרון ביומן ⇅</th>
                        <th data-sort="last_coach">משוב איכות והערות ⇅</th>
                        <th data-sort="fatigue">בדיקת עומס / RPE ⇅</th>
                        <th>פעולות מהירות</th>
                    </tr>
                </thead>
                <tbody id="crTableBody">
                    <tr><td colspan="11" style="text-align:center; padding:26px; color:#64748b;">טוען נתוני מכ״ם קבוצה...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- מודאל 1: שליחת הערת מאמן מהירה על אימון האיכות האחרון של המתאמן -->
    <div id="crCommentModal" class="cr_modal_backdrop" onclick="if(event.target===this) closeQuickCoachModal();">
        <div class="cr_modal_box">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:12px;">
                <h3 id="crModalTitle" style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">כתיבת משוב מאמן מהיר</h3>
                <button type="button" onclick="closeQuickCoachModal();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>
            <div id="crModalSub" style="font-size:13.5px; font-weight:700; color:#3b0764; margin:0 0 6px;"></div>
            <div id="crModalRunnerNotes" style="display:none; font-size:12.5px; color:#475569; background:#faf5ff; border:1px solid #e9d5ff; border-radius:10px; padding:7px 10px; margin-bottom:10px;"></div>
            <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px;">
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('אימון איכות מצוין! קצבים מדויקים ושליטה יפה לאורך כל הסטים 💪');">👏 פרגון על אימון איכות</button>
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('ארוכה חזקה וטובה מאוד! תקפיד/י על התאוששות, תזונה וריצה קלה רגועה מחר.');">🏃 פרגון על ריצה ארוכה</button>
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('שמתי לב לדירוג מאמץ גבוה יחסית — איך הרגליים מרגישות? תקפיד/י על התאוששות ושינה טובה.');">🩺 בדיקת עומס/עייפות</button>
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('עבודה יפה מאוד! שים/י לב לפתוח מבוקר יותר בסט הראשון כדי לסיים בנגטיב ספליט.');">🎯 דגש מקצועי לקצבים</button>
            </div>
            <textarea id="crModalTextarea" rows="4" style="width:100%; box-sizing:border-box; padding:10px 12px; border:1.5px solid #d8b4fe; border-radius:12px; font-family:'Assistant',sans-serif; font-size:15px;" placeholder="כתוב מילת עידוד או דגש מקצועי על אימון האיכות האחרון..."></textarea>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:12px;">
                <button type="button" class="cr_act_btn" onclick="closeQuickCoachModal();">ביטול</button>
                <button type="button" id="crModalSendBtn" class="rl_save_pill_btn" onclick="submitQuickCoachComment();">שלח הערת מאמן ✓</button>
            </div>
        </div>
    </div>

    <!-- מודאל 2: ניהול מרוץ מטרה, תחרויות קרובות ותוכנית/דגשי מרוץ (מסונכרן ישירות לדשבורד האישי של המתאמן!) -->
    <div id="crRacePlanModal" class="cr_modal_backdrop" onclick="if(event.target===this) closeRacePlanModal();">
        <div class="cr_modal_box cr_modal_box_wide">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:12px;">
                <div>
                    <h3 style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">🎯 הגדרת מרוץ, הערות ותוכנית מרוץ למתאמן</h3>
                    <div style="font-size:12.5px; color:#64748b; font-weight:600;">כל עדכון כאן נשמר ומופיע אוטומטית בדשבורד האישי של המתאמן</div>
                </div>
                <button type="button" onclick="closeRacePlanModal();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>

            <!-- בחירת מתאמן + שיוך לתוכנית אימון פעילה אחת -->
            <div class="cr_form_grid" style="margin-bottom:12px; align-items:end;">
                <div class="cr_field_group">
                    <label for="crRaceRunnerSelect">מתאמן:</label>
                    <select id="crRaceRunnerSelect" class="cr_field_input" onchange="onRaceModalRunnerChanged();"></select>
                </div>
                <div class="cr_field_group">
                    <label for="crSingleRunnerPlanSelect">📋 תוכנית אימון משויכת (תוכנית אחת בלבד):</label>
                    <div style="display:flex; gap:6px;">
                        <select id="crSingleRunnerPlanSelect" class="cr_field_input">
                            <option value="0">-- ללא תוכנית משויכת --</option>
                        </select>
                        <button type="button" id="crSaveSinglePlanAssignBtn" class="cr_act_btn cr_act_btn_primary" style="flex-shrink:0;" onclick="saveSingleRunnerTrainingPlan();">שייך ✓</button>
                    </div>
                </div>
            </div>

            <!-- טאבים: מרוץ מטרה מרכזי מול מרוצים ותחרויות קרובים -->
            <div class="cr_modal_tabs" role="tablist">
                <button type="button" id="crTabTargetBtn" class="cr_modal_tab active" onclick="switchRaceModalTab('target');">🎯 מרוץ מטרה ותוכנית מרוץ</button>
                <button type="button" id="crTabSecBtn" class="cr_modal_tab" onclick="switchRaceModalTab('secondary');">🏁 מרוצים ותחרויות קרובים</button>
            </div>

            <!-- פאנל 1: מרוץ מטרה + תוכנית מרוץ מהמאמן -->
            <div id="crPanelTargetRace">
                <div class="cr_form_grid">
                    <div class="cr_field_group">
                        <label for="crTargetOfficialSelect">בחירה מלוח מרוצים (אופציונלי):</label>
                        <select id="crTargetOfficialSelect" class="cr_field_input">
                            <option value="">-- בחר מרוץ או הקלד חופשי --</option>
                        </select>
                    </div>
                    <div class="cr_field_group">
                        <label for="crTargetRaceName">שם מרוץ המטרה *:</label>
                        <input type="text" id="crTargetRaceName" class="cr_field_input" placeholder="למשל: מרתון טבריה / מרתון סביליה">
                    </div>
                </div>

                <div class="cr_form_grid" style="grid-template-columns: repeat(4, 1fr);">
                    <div class="cr_field_group">
                        <label for="crTargetRaceDist">מרחק:</label>
                        <select id="crTargetRaceDist" class="cr_field_input">
                            <option value="42.195">מרתון (42.2)</option>
                            <option value="21.097">חצי מרתון (21.1)</option>
                            <option value="15">15 ק״מ</option>
                            <option value="10">10 ק״מ</option>
                            <option value="5">5 ק״מ</option>
                        </select>
                    </div>
                    <div class="cr_field_group">
                        <label for="crTargetRaceDate">תאריך מרוץ:</label>
                        <input type="date" id="crTargetRaceDate" class="cr_field_input">
                    </div>
                    <div class="cr_field_group">
                        <label for="crTargetPace">קצב מטרה:</label>
                        <input type="text" id="crTargetPace" class="cr_field_input" maxlength="5" placeholder="4:15" dir="ltr">
                    </div>
                    <div class="cr_field_group">
                        <label for="crTargetTime">זמן מטרה:</label>
                        <input type="text" id="crTargetTime" class="cr_field_input" maxlength="8" placeholder="02:59:20" dir="ltr">
                    </div>
                </div>

                <div class="cr_field_group" style="margin-top:8px;">
                    <label for="crCoachRacePlanTxt">📝 תוכנית מרוץ ודגשים מהמאמן (יופיע בדשבורד של המתאמן):</label>
                    <div style="display:flex; flex-wrap:wrap; gap:5px; margin:2px 0 6px;">
                        <button type="button" class="cr_act_btn" style="font-size:11.5px; padding:2px 9px;" onclick="insertRacePlanTemplate('#crCoachRacePlanTxt', 'פתיחה מבוקרת ב-5 ק״מ הראשונים (2–3 שניות לאט מקצב מטרה), כניסה לקצב שיוט יציב עד ק״מ 32 והגברה מדורגת בסיום.');">+ תבנית חלוקת קצב</button>
                        <button type="button" class="cr_act_btn" style="font-size:11.5px; padding:2px 9px;" onclick="insertRacePlanTemplate('#crCoachRacePlanTxt', 'תזונה ושתייה: ג׳ל כל 30–35 דקות עם מים (החל מדקה 30), הקפדה על מלחים וארוחת בוקר מתורגלת 3 שעות לפני הזינוק.');">+ תבנית ג׳לים ותזונה</button>
                    </div>
                    <textarea id="crCoachRacePlanTxt" rows="4" style="width:100%; box-sizing:border-box; padding:10px 12px; border:1.5px solid #d8b4fe; border-radius:12px; font-family:'Assistant',sans-serif; font-size:14.5px;" placeholder="כתוב כאן את תוכנית המרוץ, חלוקת הקצבים, תדלוק ג׳לים ודגשים אישיים למתאמן..."></textarea>
                </div>

                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-top:14px;">
                    <button type="button" id="crClearTargetRaceBtn" class="cr_act_btn" style="color:#be123c !important; border-color:#fecdd3; display:none;" onclick="clearRunnerTargetRace();">נקה מרוץ מטרה</button>
                    <div style="display:flex; gap:8px; margin-right:auto;">
                        <button type="button" class="cr_act_btn" onclick="closeRacePlanModal();">סגור</button>
                        <button type="button" id="crSaveTargetRaceBtn" class="rl_save_pill_btn" onclick="submitTargetRaceAndPlan();">שמור מרוץ מטרה ותוכנית ✓</button>
                    </div>
                </div>
            </div>

            <!-- פאנל 2: מרוצים ותחרויות קרובים (מרוצי ביניים / הכנה + דגשי מאמן לכל מרוץ) -->
            <div id="crPanelSecRaces" style="display:none;">
                <div id="crExistingSecRacesWrap" style="display:none;">
                    <div style="font-size:12.5px; font-weight:800; color:#4c1d95; margin-bottom:5px;">מרוצים קרובים ששמורים כעת למתאמן (לחץ לעריכת דגשי מאמן):</div>
                    <div id="crExistingSecRacesList" class="cr_existing_sec_list"></div>
                </div>

                <div style="background:#faf8ff; border:1px solid #e9d5ff; border-radius:14px; padding:12px 14px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                        <strong id="crSecFormHeading" style="font-family:'Rubik',sans-serif; font-size:14px; color:#2e1065;">➕ הוספת תחרות / מרוץ קרוב למתאמן</strong>
                        <button type="button" id="crSecResetNewBtn" class="cr_mini_link_btn" style="display:none;" onclick="resetSecRaceFormToNew();">+ מעבר להוספת מרוץ חדש</button>
                    </div>
                    <input type="hidden" id="crSecEditId" value="0">

                    <div class="cr_form_grid">
                        <div class="cr_field_group">
                            <label for="crSecOfficialSelect">בחירה מלוח מרוצים (אופציונלי):</label>
                            <select id="crSecOfficialSelect" class="cr_field_input">
                                <option value="">-- בחר מרוץ או הקלד חופשי --</option>
                            </select>
                        </div>
                        <div class="cr_field_group">
                            <label for="crSecRaceName">שם המרוץ / התחרות *:</label>
                            <input type="text" id="crSecRaceName" class="cr_field_input" placeholder="למשל: חצי מרתון ירושלים / מרוץ הרצליה">
                        </div>
                    </div>

                    <div class="cr_form_grid" style="grid-template-columns: repeat(4, 1fr);">
                        <div class="cr_field_group">
                            <label for="crSecRaceDist">מרחק:</label>
                            <select id="crSecRaceDist" class="cr_field_input">
                                <option value="21.097">חצי מרתון (21.1)</option>
                                <option value="15">15 ק״מ</option>
                                <option value="10">10 ק״מ</option>
                                <option value="5">5 ק״מ</option>
                                <option value="42.195">מרתון (42.2)</option>
                            </select>
                        </div>
                        <div class="cr_field_group">
                            <label for="crSecRaceDate">תאריך:</label>
                            <input type="date" id="crSecRaceDate" class="cr_field_input">
                        </div>
                        <div class="cr_field_group">
                            <label for="crSecTargetPace">קצב יעד:</label>
                            <input type="text" id="crSecTargetPace" class="cr_field_input" maxlength="5" placeholder="4:05" dir="ltr">
                        </div>
                        <div class="cr_field_group">
                            <label for="crSecTargetTime">זמן יעד:</label>
                            <input type="text" id="crSecTargetTime" class="cr_field_input" maxlength="8" placeholder="01:26:09" dir="ltr">
                        </div>
                    </div>

                    <div class="cr_field_group" style="margin-top:6px;">
                        <label for="crSecCoachNotesTxt">📝 דגשים והערות מאמן לתחרות זו (יופיע בדשבורד של המתאמן):</label>
                        <textarea id="crSecCoachNotesTxt" rows="3" style="width:100%; box-sizing:border-box; padding:9px 11px; border:1.5px solid #d8b4fe; border-radius:11px; font-family:'Assistant',sans-serif; font-size:14px; background:#ffffff;" placeholder="למשל: מרוץ הכנה כחלק מבלוק המרתון — לרוץ בקצב מרתון מבוקר בלי לסחוט עד הסוף..."></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:12px;">
                        <button type="button" class="cr_act_btn" onclick="closeRacePlanModal();">סגור</button>
                        <button type="button" id="crSaveSecRaceBtn" class="rl_save_pill_btn" onclick="submitSecondaryRaceAndNotes();">שמור תחרות והערת מאמן ✓</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- מודאל 3: יצירה, עריכה וניהול קבוצות מתאמנים מותאמות של המאמן -->
    <div id="crGroupsModal" class="cr_modal_backdrop" onclick="if(event.target===this) closeCoachGroupsModal();">
        <div class="cr_modal_box cr_modal_box_wide">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:12px;">
                <div>
                    <h3 style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">👥 ניהול קבוצות מתאמנים במכ״ם</h3>
                    <div style="font-size:12.5px; color:#64748b; font-weight:600;">צור דבוקות אימון או קבוצות מרוץ, סמן מתאמנים ופלטר את המכ״ם בלחיצה אחת</div>
                </div>
                <button type="button" onclick="closeCoachGroupsModal();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>

            <div class="cr_form_grid" style="align-items:end;">
                <div class="cr_field_group">
                    <label for="crModalGroupSelect">בחר קבוצה לעריכה או צור חדשה:</label>
                    <select id="crModalGroupSelect" class="cr_field_input" onchange="onModalGroupSelectChanged();">
                        <option value="0">➕ יצירת קבוצה חדשה...</option>
                    </select>
                </div>
                <div class="cr_field_group">
                    <label for="crModalGroupName">שם הקבוצה *:</label>
                    <input type="text" id="crModalGroupName" class="cr_field_input" placeholder="למשל: דבוקת סביליה / קבוצה א׳ / חצי מרתון">
                </div>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin:8px 0 10px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:12.5px; font-weight:800; color:#3b0764;">צבע הקבוצה:</span>
                    <div id="crModalColorPicker" style="display:inline-flex; gap:6px;">
                        <button type="button" class="cr_color_choice is-picked" data-col="#6d28d9" style="background:#6d28d9; border-color:#1e1035;"></button>
                        <button type="button" class="cr_color_choice" data-col="#d91b82" style="background:#d91b82;"></button>
                        <button type="button" class="cr_color_choice" data-col="#0284c7" style="background:#0284c7;"></button>
                        <button type="button" class="cr_color_choice" data-col="#059669" style="background:#059669;"></button>
                        <button type="button" class="cr_color_choice" data-col="#d97706" style="background:#d97706;"></button>
                    </div>
                </div>
                <div style="font-size:12.5px; font-weight:800; color:#5b21b6;">
                    מסומנים בקבוצה: <span id="crModalGrpCheckedCount">0</span> מתאמנים
                </div>
            </div>

            <div class="cr_field_group" style="margin-bottom:8px;">
                <input type="text" id="crModalRunnerFilterInput" class="cr_field_input" placeholder="סינון מהיר של רשימת המתאמנים לפי שם..." oninput="filterModalGroupMembersList();">
            </div>

            <div id="crModalMembersChecklist" class="cr_grp_members_checklist"></div>

            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-top:14px;">
                <button type="button" id="crDeleteCoachGroupBtn" class="cr_act_btn" style="color:#be123c !important; border-color:#fecdd3; display:none;" onclick="deleteCurrentModalCoachGroup();">🗑️ מחק קבוצה זו</button>
                <div style="display:flex; gap:8px; margin-right:auto;">
                    <button type="button" class="cr_act_btn" onclick="closeCoachGroupsModal();">ביטול</button>
                    <button type="button" id="crSaveModalGroupBtn" class="rl_save_pill_btn" onclick="saveCoachGroupFromModal();">שמור קבוצה ✓</button>
                </div>
            </div>
        </div>
    </div>


    <!-- מודאל 4: שליחה מרוכזת בלחיצה אחת לכל חברי קבוצה / מתאמנים מסומנים (שיוך לתוכנית אימון / הערת ותוכנית מרוץ / תחרות קרובה) -->
    <div id="crBulkActionModal" class="cr_modal_backdrop" onclick="if(event.target===this) closeBulkActionModal();">
        <div class="cr_modal_box cr_modal_box_wide">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:10px;">
                <div>
                    <h3 id="crBulkModalTitle" style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">📣 עדכון מרוכז לקבוצת מתאמנים</h3>
                    <div id="crBulkModalSub" style="font-size:12.5px; color:#6d28d9; font-weight:800; margin-top:2px;"></div>
                </div>
                <button type="button" onclick="closeBulkActionModal();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>

            <div class="cr_modal_tabs" role="tablist">
                <button type="button" id="crBulkTabPlanBtn" class="cr_modal_tab active" onclick="switchBulkModalTab('plan');">📋 שיוך לתוכנית אימון</button>
                <button type="button" id="crBulkTabTargetBtn" class="cr_modal_tab" onclick="switchBulkModalTab('target');">🎯 הערה / תוכנית מרוץ מטרה</button>
                <button type="button" id="crBulkTabSecBtn" class="cr_modal_tab" onclick="switchBulkModalTab('sec');">🏁 הוספת תחרות קרובה</button>
            </div>

            <!-- לשונית א: שיוך מרוכז של כל הקבוצה לתוכנית אימון אחת -->
            <div id="crBulkPanelPlan">
                <div style="background:#faf5ff; border:1px solid #e9d5ff; border-radius:13px; padding:12px 14px; margin-bottom:12px;">
                    <div class="cr_field_group" style="margin-bottom:10px;">
                        <label for="crBulkPlanSelect">בחר תוכנית אימון לשיוך לכל המתאמנים שנבחרו:</label>
                        <select id="crBulkPlanSelect" class="cr_field_input">
                            <option value="0">-- הסר שיוך מתוכנית אימון --</option>
                        </select>
                    </div>
                    <label style="display:inline-flex; align-items:center; gap:7px; font-size:13px; font-weight:700; color:#3b0764; cursor:pointer;">
                        <input type="checkbox" id="crBulkPlanSyncRacesChk" checked>
                        סנכרן אוטומטית את מרוץ המטרה, תוכנית המרוץ ומרוצי הביניים של התוכנית לדשבורד האישי של כל מתאמן (מבלי לדרוס יעד ק״מ שבועי אישי)
                    </label>
                    <div style="font-size:12px; color:#64748b; margin-top:8px;">
                        * כל מתאמן משויך בכל רגע נתון לתוכנית אחת בלבד — שיוך חדש יחליף אוטומטית תוכנית קודמת אם הייתה.
                    </div>
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                    <a href="training_plans.php" class="cr_act_btn">➕ בניית / עריכת תוכניות אימון ←</a>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="cr_act_btn" onclick="closeBulkActionModal();">ביטול</button>
                        <button type="button" id="crBulkSavePlanBtn" class="rl_save_pill_btn" onclick="submitBulkAssignPlan();">שייך את כל הקבוצה לתוכנית ✓</button>
                    </div>
                </div>
            </div>

            <!-- לשונית ב: שליחת מרוץ מטרה ו/או הערת ותוכנית מרוץ מרוכזת לכל חברי הקבוצה -->
            <div id="crBulkPanelTarget" style="display:none;">
                <div style="font-size:12.5px; color:#475569; margin-bottom:8px;">
                    ניתן לעדכן מרוץ מטרה משותף לכל הקבוצה, או להשאיר את שם המרוץ ריק כדי לשלוח <strong>הערת / תוכנית מרוץ מרוכזת</strong> למרוץ המטרה הקיים של כל מתאמן:
                </div>
                <div class="cr_form_grid">
                    <div class="cr_field_group">
                        <label for="crBulkTargetOfficial">בחירה מלוח מרוצים (אופציונלי):</label>
                        <select id="crBulkTargetOfficial" class="cr_field_input">
                            <option value="">-- השאר ללא שינוי או בחר מרוץ --</option>
                        </select>
                    </div>
                    <div class="cr_field_group">
                        <label for="crBulkTargetName">שם מרוץ מטרה (אופציונלי):</label>
                        <input type="text" id="crBulkTargetName" class="cr_field_input" placeholder="השאר ריק אם תרצה לעדכן רק דגש/תוכנית מרוץ">
                    </div>
                </div>
                <div class="cr_form_grid">
                    <div class="cr_field_group">
                        <label for="crBulkTargetDist">מרחק המרוץ:</label>
                        <select id="crBulkTargetDist" class="cr_field_input">
                            <option value="42.195">מרתון (42.2)</option>
                            <option value="21.097">חצי מרתון (21.1)</option>
                            <option value="15">15 ק״מ</option>
                            <option value="10">10 ק״מ</option>
                            <option value="5">5 ק״מ</option>
                        </select>
                    </div>
                    <div class="cr_field_group">
                        <label for="crBulkTargetDate">תאריך המרוץ:</label>
                        <input type="date" id="crBulkTargetDate" class="cr_field_input">
                    </div>
                </div>

                <div class="cr_field_group" style="margin-top:6px;">
                    <label for="crBulkTargetNoteTxt">📝 תוכנית מרוץ / דגש מרוכז מהמאמן (יופיע בדשבורד של כל חברי הקבוצה):</label>
                    <textarea id="crBulkTargetNoteTxt" rows="4" style="width:100%; box-sizing:border-box; padding:10px 12px; border:1.5px solid #d8b4fe; border-radius:12px; font-family:'Assistant',sans-serif; font-size:14.5px;" placeholder="כתוב כאן דגש מרוכז, חלוקת קצב או הנחיות תזונה וג׳לים לכל חברי הקבוצה..."></textarea>
                </div>
                <div style="display:flex; align-items:center; gap:14px; margin:8px 0 12px; font-size:13px; font-weight:700; color:#3b0764;">
                    <label style="cursor:pointer;"><input type="radio" name="crBulkNoteMode" value="replace" checked> החלף תוכנית מרוץ קיימת</label>
                    <label style="cursor:pointer;"><input type="radio" name="crBulkNoteMode" value="append"> הוסף שורה בסוף ההערה הקיימת של כל מתאמן</label>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="cr_act_btn" onclick="closeBulkActionModal();">ביטול</button>
                    <button type="button" id="crBulkSaveTargetBtn" class="rl_save_pill_btn" onclick="submitBulkTargetRaceNote();">שלח לכל חברי הקבוצה ✓</button>
                </div>
            </div>

            <!-- לשונית ג: הוספת תחרות ביניים / מרוץ קרוב + דגשי מאמן לכל חברי הקבוצה -->
            <div id="crBulkPanelSec" style="display:none;">
                <div class="cr_form_grid">
                    <div class="cr_field_group">
                        <label for="crBulkSecOfficial">בחירה מלוח מרוצים (אופציונלי):</label>
                        <select id="crBulkSecOfficial" class="cr_field_input">
                            <option value="">-- בחר מרוץ או הקלד חופשי --</option>
                        </select>
                    </div>
                    <div class="cr_field_group">
                        <label for="crBulkSecName">שם התחרות / מרוץ הביניים *:</label>
                        <input type="text" id="crBulkSecName" class="cr_field_input" placeholder="למשל: חצי מרתון ירושלים / מרוץ הכנה 15 ק״מ">
                    </div>
                </div>
                <div class="cr_form_grid">
                    <div class="cr_field_group">
                        <label for="crBulkSecDist">מרחק:</label>
                        <select id="crBulkSecDist" class="cr_field_input">
                            <option value="21.097">חצי מרתון (21.1)</option>
                            <option value="15">15 ק״מ</option>
                            <option value="10">10 ק״מ</option>
                            <option value="5">5 ק״מ</option>
                            <option value="42.195">מרתון (42.2)</option>
                        </select>
                    </div>
                    <div class="cr_field_group">
                        <label for="crBulkSecDate">תאריך:</label>
                        <input type="date" id="crBulkSecDate" class="cr_field_input">
                    </div>
                </div>
                <div class="cr_field_group" style="margin-top:6px; margin-bottom:12px;">
                    <label for="crBulkSecNotesTxt">📝 דגשי מאמן לתחרות זו (יופיע בדשבורד של כל חברי הקבוצה):</label>
                    <textarea id="crBulkSecNotesTxt" rows="3" style="width:100%; box-sizing:border-box; padding:9px 11px; border:1.5px solid #d8b4fe; border-radius:11px; font-family:'Assistant',sans-serif; font-size:14px;" placeholder="למשל: מרוץ הכנה קבוצתי כחלק מבלוק המרתון — לרוץ בקצב מבוקר..."></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="cr_act_btn" onclick="closeBulkActionModal();">ביטול</button>
                    <button type="button" id="crBulkSaveSecBtn" class="rl_save_pill_btn" onclick="submitBulkSecondaryRaceNote();">הוסף תחרות לכל הקבוצה ✓</button>
                </div>
            </div>
        </div>
    </div>

</main>

<script type="text/javascript">
var gRadarState = {
    weekOffset: 0,
    filter: 'all',
    groupIdFilter: 0, // 0 = כל הקבוצות, >0 = מזהה קבוצת מאמן מותאמת
    lastWorkoutFb: 'all', // 'all' | 'uncommented' | 'commented' | 'mine' (עבור אימון האיכות האחרון בלבד!)
    search: '',
    showDormant: false,
    sortBy: 'priority',
    sortAsc: true,
    runners: [],
    racesList: [],
    coachGroups: [],
    trainingPlans: [],
    planIdFilter: 0, // 0 = כל תוכניות האימון, >0 = סינון לפי תוכנית אימון משויכת
    bulkTargetRunnerIds: [],
    selectedRunners: {}, // map of runner_id -> true
    quickGroupColor: '#6d28d9',
    modalGroupColor: '#6d28d9',
    lastRenderedIds: [],
    modalEventId: 0,
    modalRunnerId: 0,
    raceModalTab: 'target'
};

function fmtHebShortDate(iso) {
    if (!iso) return '—';
    var p = String(iso).split('-');
    if (p.length !== 3) return iso;
    return p[2] + '/' + p[1] + '/' + p[0].slice(2);
}

function fmtDistShort(dist) {
    var n = Number(dist || 0);
    if (Math.abs(n - 42.195) < 0.25) return '42.2 ק״מ';
    if (Math.abs(n - 21.097) < 0.25) return '21.1 ק״מ';
    return (Math.round(n * 10) / 10) + ' ק״מ';
}

function fmtDaysUntilBadge(days) {
    if (days === null || typeof days === 'undefined') return null;
    var d = parseInt(days, 10);
    if (isNaN(d)) return null;
    if (d === 0) return { text: 'היום! 🔥', cls: 'is-soon' };
    if (d === 1) return { text: 'מחר! 🔥', cls: 'is-soon' };
    if (d > 1) return { text: 'עוד ' + d + ' ימים', cls: (d <= 14 ? 'is-soon' : '') };
    return { text: 'לפני ' + Math.abs(d) + ' ימים', cls: 'is-past' };
}

function escH(s) {
    return $('<div>').text(String(s || '')).html();
}

function findRunnerById(rid) {
    rid = parseInt(rid, 10);
    for (var i = 0; i < gRadarState.runners.length; i++) {
        if (parseInt(gRadarState.runners[i].runner_id, 10) === rid) {
            return gRadarState.runners[i];
        }
    }
    return null;
}

function loadCoachRadar() {
    $('#crTableBody').html('<tr><td colspan="11" style="text-align:center; padding:26px; color:#64748b;">טוען נתוני מכ״ם קבוצה...</td></tr>');
    $.ajax({
        url: 'php/coach_radar_api.php',
        dataType: 'json',
        cache: false,
        data: {
            action: 'load',
            week_offset: gRadarState.weekOffset
        },
        success: function (res) {
            if (!res || !res.status || res.status.ecode !== 1 || !res.data) {
                var msg = (res && res.status && res.status.emessage) ? res.status.emessage : 'שגיאה בטעינת נתוני המכ״ם';
                $('#crTableBody').html('<tr><td colspan="11" style="text-align:center; padding:26px; color:#b91c1c;">' + escH(msg) + '</td></tr>');
                return;
            }
            var d = res.data;
            gRadarState.runners = d.runners || [];
            gRadarState.racesList = d.races_list || [];
            gRadarState.coachGroups = d.coach_groups || [];
            gRadarState.trainingPlans = d.training_plans || [];
            syncRunnerGroupsFromList();
            populateTrainingPlansDropdowns();
            renderCoachGroupsBar();
            populateOfficialRaceDropdowns();

            $('#crWeekLabel').text(d.week.label_heb || '');
            $('#crNextWeekBtn').prop('disabled', gRadarState.weekOffset >= 0);
            $('#crCurrWeekBtn').toggle(gRadarState.weekOffset !== 0);

            $('#crKpiActiveCount').text(d.summary.active_count || 0);
            $('#crKpiTeamKmSub').text('סה״כ השבוע: ' + Number(d.summary.team_week_km || 0).toFixed(1) + ' ק״מ ב-' + (d.summary.team_workouts || 0) + ' אימונים');
            $('#crKpiInactive7d').text(d.summary.inactive_7d || 0);
            $('#crKpiNoFeedback').text(d.summary.no_feedback_21d || 0);
            $('#crKpiFatigue').text(d.summary.fatigue_alerts || 0);

            $('#crCntTargetRace').text(d.summary.with_target_race || 0);
            $('#crCntUpcomingRaces').text(d.summary.with_upcoming_races || 0);

            var doneCnt = Number(d.summary.last_workout_commented || 0);
            var pendCnt = Number(d.summary.last_workout_uncommented || 0);
            var mineCnt = Number(d.summary.last_workout_my_commented || 0);
            var totWithQualEv = doneCnt + pendCnt;
            var pctDone = totWithQualEv > 0 ? Math.round((doneCnt / totWithQualEv) * 100) : 0;

            $('#crLastFbBarFill').css('width', pctDone + '%');
            $('#crLastFbProgressTxt').text(doneCnt + ' מתוך ' + totWithQualEv + ' קיבלו משוב לאימון האיכות האחרון (' + pctDone + '%) • ' + pendCnt + ' ממתינים');
            $('#crLfbAllCnt').text(totWithQualEv);
            $('#crLfbPendingCnt').text(pendCnt);
            $('#crLfbDoneCnt').text(doneCnt);
            $('#crLfbMineCnt').text(mineCnt);

            renderInactiveAlertStrip(gRadarState.runners);
            renderRadarTable();
        },
        error: function (xhr) {
            $('#crTableBody').html('<tr><td colspan="11" style="text-align:center; padding:26px; color:#b91c1c;">שגיאת תקשורת בטעינת php/coach_radar_api.php (קוד ' + xhr.status + ')</td></tr>');
        }
    });
}

function populateOfficialRaceDropdowns() {
    var $sel1 = $('#crTargetOfficialSelect');
    var $sel2 = $('#crSecOfficialSelect');
    var $sel3 = $('#crBulkTargetOfficial');
    var $sel4 = $('#crBulkSecOfficial');
    $sel1.find('option:not(:first)').remove();
    $sel2.find('option:not(:first)').remove();
    $sel3.find('option:not(:first)').remove();
    $sel4.find('option:not(:first)').remove();

    $.each(gRadarState.racesList, function (_, r) {
        var lbl = r.race_name + (r.race_date ? (' (' + fmtHebShortDate(r.race_date) + ')') : '');
        var $opt = $('<option></option>').val(r.id).attr('data-name', r.race_name).attr('data-date', r.race_date || '').text(lbl);
        $sel1.append($opt);
        $sel2.append($opt.clone());
        $sel3.append($opt.clone());
        $sel4.append($opt.clone());
    });
}

function populateTrainingPlansDropdowns() {
    var $fSel = $('#crPlanFilterSelect');
    var $sSel = $('#crSingleRunnerPlanSelect');
    var $bSel = $('#crBulkPlanSelect');

    $fSel.find('option:not(:first)').remove();
    $fSel.append('<option value="-1">ללא תוכנית משויכת</option>');
    $sSel.find('option:not(:first)').remove();
    $bSel.find('option:not(:first)').remove();

    $.each(gRadarState.trainingPlans, function (_, p) {
        var lbl = p.plan_name + (p.target_race_name ? (' (' + p.target_race_name + ')') : '');
        $fSel.append($('<option></option>').val(p.id).text('📋 ' + lbl));
        $sSel.append($('<option></option>').val(p.id).text(lbl));
        $bSel.append($('<option></option>').val(p.id).text(lbl));
    });
    $fSel.val(String(gRadarState.planIdFilter || 0));
}

function setTrainingPlanFilter(val) {
    gRadarState.planIdFilter = parseInt(val, 10) || 0;
    renderRadarTable();
}

function renderInactiveAlertStrip(list) {
    var inactiveList = $.grep(list, function (r) {
        return !r.is_dormant_archive && r.inactive_over_7d;
    });
    inactiveList.sort(function (a, b) {
        return (a.days_since_workout || 999) - (b.days_since_workout || 999);
    });

    var $sec = $('#crInactiveAlertSection');
    var $chips = $('#crInactiveChipsList').empty();

    if (!inactiveList.length) {
        $sec.hide();
        return;
    }

    $.each(inactiveList, function (_, r) {
        var daysTxt = (r.days_since_workout !== null) ? (r.days_since_workout + ' ימים') : 'ללא רישום';
        var $chip = $('<button type="button" class="cr_inactive_chip"></button>');
        $chip.append($('<span></span>').text(r.runner_name));
        $chip.append($('<span class="cr_inactive_days_tag"></span>').text(daysTxt));
        $chip.on('click', function () {
            window.location.href = 'dashboard.php?runner_id=' + encodeURIComponent(r.runner_id);
        });
        $chips.append($chip);
    });

    $sec.show();
}

function setRadarFilter(f) {
    gRadarState.filter = f;
    $('#crFilterGroup .cr_filter_pill').each(function () {
        $(this).toggleClass('active', $(this).attr('data-filter') === f);
    });
    // כשבוחרים אחד מפילטרי המרוצים, נמיין אוטומטית לפי המרוץ הקרוב ביותר לנוחות המאמן
    if (f === 'target_race') {
        gRadarState.sortBy = 'target_race';
        gRadarState.sortAsc = true;
    } else if (f === 'upcoming_races') {
        gRadarState.sortBy = 'upcoming_races';
        gRadarState.sortAsc = true;
    } else if (gRadarState.sortBy === 'target_race' || gRadarState.sortBy === 'upcoming_races') {
        gRadarState.sortBy = 'priority';
        gRadarState.sortAsc = true;
    }
    renderRadarTable();
}

function setLastWorkoutFbFilter(lfb) {
    gRadarState.lastWorkoutFb = lfb;
    $('#crLastWorkoutFbGroup .cr_lfb_pill').each(function () {
        $(this).toggleClass('active', $(this).attr('data-lfb') === lfb);
    });
    renderRadarTable();
}

function renderRadarTable() {
    var q = $.trim(gRadarState.search).toLowerCase();
    var filtered = $.grep(gRadarState.runners, function (r) {
        if (r.is_dormant_archive && !gRadarState.showDormant) {
            return false;
        }
        if (q && String(r.runner_name || '').toLowerCase().indexOf(q) === -1) {
            return false;
        }
        if (gRadarState.groupIdFilter > 0) {
            var gids = r.group_ids || [];
            if ($.inArray(gRadarState.groupIdFilter, gids) === -1) {
                return false;
            }
        }
        if (gRadarState.planIdFilter > 0) {
            if (Number(r.assigned_plan_id || 0) !== gRadarState.planIdFilter) return false;
        } else if (gRadarState.planIdFilter === -1) {
            if (Number(r.assigned_plan_id || 0) > 0) return false;
        }
        // בשני פילטרי המרוצים — מוצגים רק מתאמנים שיש להם מרוץ מוגדר
        if (gRadarState.filter === 'target_race') {
            if (!r.has_target_race) return false;
        } else if (gRadarState.filter === 'upcoming_races') {
            if (!r.has_upcoming_races) return false;
        } else if (gRadarState.filter === 'inactive') {
            if (!r.inactive_over_7d) return false;
        } else if (gRadarState.filter === 'feedback') {
            if (!r.needs_coach_attention) return false;
        } else if (gRadarState.filter === 'fatigue') {
            if (!r.fatigue_flag) return false;
        } else if (gRadarState.filter === 'attention') {
            if (!(r.fatigue_flag || r.inactive_over_7d || r.needs_coach_attention)) return false;
        }

        // סינון משוב על אימון האיכות האחרון בלבד
        if (gRadarState.lastWorkoutFb === 'uncommented') {
            return r.last_quality_event_id > 0 && !r.last_workout_commented;
        }
        if (gRadarState.lastWorkoutFb === 'commented') {
            return r.last_quality_event_id > 0 && !!r.last_workout_commented;
        }
        if (gRadarState.lastWorkoutFb === 'mine') {
            return r.last_quality_event_id > 0 && !!r.last_workout_my_comment;
        }
        return true;
    });

    var sKey = gRadarState.sortBy;
    var dir = gRadarState.sortAsc ? 1 : -1;

    filtered.sort(function (a, b) {
        var va, vb;
        if (sKey === 'name') {
            return String(a.runner_name).localeCompare(String(b.runner_name), 'he') * dir;
        }
        if (sKey === 'target_race') {
            va = a.has_target_race ? (a.target_race_days !== null ? a.target_race_days : 9999) : 99999;
            vb = b.has_target_race ? (b.target_race_days !== null ? b.target_race_days : 9999) : 99999;
        } else if (sKey === 'upcoming_races') {
            va = a.has_upcoming_races ? a.nearest_race_days : 99999;
            vb = b.has_upcoming_races ? b.nearest_race_days : 99999;
        } else if (sKey === 'km') {
            va = a.week_km; vb = b.week_km;
        } else if (sKey === 'workouts') {
            va = a.workout_count; vb = b.workout_count;
        } else if (sKey === 'last_workout') {
            va = (a.days_since_workout === null) ? 9999 : a.days_since_workout;
            vb = (b.days_since_workout === null) ? 9999 : b.days_since_workout;
        } else if (sKey === 'last_coach') {
            va = (a.days_since_coach === null) ? 9999 : a.days_since_coach;
            vb = (b.days_since_coach === null) ? 9999 : b.days_since_coach;
        } else if (sKey === 'fatigue') {
            va = (a.fatigue_flag ? 100 : 0) + (a.avg_rpe_week || 0);
            vb = (b.fatigue_flag ? 100 : 0) + (b.avg_rpe_week || 0);
        } else {
            if (a.priority_rank !== b.priority_rank) {
                return (a.priority_rank - b.priority_rank) * dir;
            }
            return (b.week_km - a.week_km);
        }
        if (va === vb) return String(a.runner_name).localeCompare(String(b.runner_name), 'he');
        return (va > vb ? 1 : -1) * dir;
    });

    gRadarState.lastRenderedIds = $.map(filtered, function (item) { return Number(item.runner_id); });
    syncHeaderSelectAllCheckbox();

    var $tb = $('#crTableBody').empty();
    if (!filtered.length) {
        var emptyHint = (gRadarState.filter === 'target_race' || gRadarState.filter === 'upcoming_races')
            ? 'אין כרגע מתאמנים עם מרוצים מוגדרים בפילטר זה. ניתן ללחוץ על "➕ הוסף מרוץ / תוכנית למתאמן" למעלה כדי להוסיף מרוץ ותוכנית לכל מתאמן.'
            : 'אין מתאמנים התואמים לסינון הנוכחי.';
        $tb.html('<tr><td colspan="11" style="text-align:center; padding:26px; color:#64748b; font-weight:700;">' + escH(emptyHint) + '</td></tr>');
        return;
    }

    var groupsById = {};
    $.each(gRadarState.coachGroups, function (_, g) {
        groupsById[Number(g.id)] = g;
    });

    $.each(filtered, function (_, r) {
        var ridNum = Number(r.runner_id);
        var isChecked = !!gRadarState.selectedRunners[ridNum];
        var $tr = $('<tr></tr>').addClass('row-tone-' + r.status_tone).toggleClass('is-row-checked', isChecked);

        // 0. תיבת סימון מתאמן ליצירת / שיוך לקבוצה
        var $chk = $('<input type="checkbox" class="cr_row_chk">')
            .prop('checked', isChecked)
            .attr('aria-label', 'בחר את ' + r.runner_name);
        $chk.on('change', function () {
            toggleRunnerSelection(ridNum, $(this).is(':checked'));
            $tr.toggleClass('is-row-checked', $(this).is(':checked'));
        });
        $tr.append($('<td class="cr_chk_td"></td>').append($chk));

        // 1. שם המתאמן + תגיות קבוצות המשויכות אליו
        var $nameCell = $('<div class="cr_runner_cell"></div>');
        $nameCell.append($('<span class="cr_runner_name"></span>').text(r.runner_name));
        if (r.group_ids && r.group_ids.length) {
            var $gTags = $('<div class="cr_runner_groups_row"></div>');
            $.each(r.group_ids, function (_, gid) {
                var gObj = groupsById[Number(gid)];
                if (!gObj) return;
                var $tag = $('<span class="cr_runner_grp_tag" title="לחץ לסינון לפי קבוצה זו"></span>')
                    .css({ borderColor: gObj.group_color, color: gObj.group_color });
                $tag.append($('<span class="cr_group_dot"></span>').css('background', gObj.group_color));
                $tag.append($('<span></span>').text(gObj.group_name));
                $tag.on('click', function (ev) {
                    ev.stopPropagation();
                    setCoachGroupFilter(Number(gObj.id));
                });
                $gTags.append($tag);
            });
            $nameCell.append($gTags);
        }
        if (Number(r.assigned_plan_id || 0) > 0 && r.assigned_plan_name) {
            var pCol = r.assigned_plan_color || '#6d28d9';
            var $pTag = $('<span class="cr_runner_plan_tag" title="תוכנית אימון משויכת — לחץ להחלפת תוכנית"></span>')
                .css({ borderColor: pCol, color: pCol })
                .text('📋 ' + r.assigned_plan_name);
            $pTag.on('click', function (ev) {
                ev.stopPropagation();
                openRacePlanModal(r.runner_id, 'target', 0);
            });
            $nameCell.append($pTag);
        } else if (gRadarState.trainingPlans.length > 0) {
            var $pAdd = $('<button type="button" class="cr_runner_plan_add" title="שיוך המתאמן לתוכנית אימון">+ שייך תוכנית</button>');
            $pAdd.on('click', function (ev) {
                ev.stopPropagation();
                openRacePlanModal(r.runner_id, 'target', 0);
            });
            $nameCell.append($pAdd);
        }
        $tr.append($('<td></td>').append($nameCell));

        // 2. סטטוס במכ"ם
        var badgeCls = 'cr_badge_' + r.status_tone;
        var badgeIcon = r.status_tone === 'fatigue' ? '🚨 ' : (r.status_tone === 'inactive' ? '⚠️ ' : (r.status_tone === 'feedback' ? '💬 ' : (r.status_tone === 'ok' ? '✓ ' : '')));
        $tr.append($('<td></td>').html('<span class="cr_badge ' + badgeCls + '">' + badgeIcon + escH(r.status_badge) + '</span>'));

        // 3. עמודת מרוץ מטרה ותוכנית מרוץ מהמאמן
        var $targetTd = $('<td class="cr_race_col"></td>');
        var $tBox = $('<div class="cr_race_box"></div>');
        if (r.has_target_race) {
            var $tHead = $('<div class="cr_race_title_line"></div>');
            $tHead.append($('<span class="cr_race_name"></span>').text('🎯 ' + r.target_race_name));
            var cdInfo = fmtDaysUntilBadge(r.target_race_days);
            if (cdInfo) {
                $tHead.append($('<span class="cr_race_cd_badge"></span>').addClass(cdInfo.cls).text(cdInfo.text));
            }
            $tBox.append($tHead);

            var metaParts = [];
            if (r.target_race_date) metaParts.push(fmtHebShortDate(r.target_race_date));
            if (r.target_race_distance > 0) metaParts.push(fmtDistShort(r.target_race_distance));
            if (r.target_pace_str) metaParts.push(r.target_pace_str + '/ק״מ' + (r.target_time_str ? (' (' + r.target_time_str + ')') : ''));
            if (metaParts.length) {
                $tBox.append($('<div class="cr_race_meta_line"></div>').text(metaParts.join(' • ')));
            }

            if (r.coach_race_plan) {
                $tBox.append($('<div class="cr_plan_snippet"></div>').attr('title', r.coach_race_plan).text('📋 ' + r.coach_race_plan));
            }

            var planBtnTxt = r.coach_race_plan ? '📝 ערוך תוכנית / הערה' : '✍️ הוסף תוכנית מרוץ';
            var $planBtn = $('<button type="button" class="cr_mini_link_btn"></button>')
                .toggleClass('has-plan', !!r.coach_race_plan)
                .text(planBtnTxt);
            $planBtn.on('click', function () {
                openRacePlanModal(r.runner_id, 'target', 0);
            });
            $tBox.append($planBtn);
        } else {
            var $addTargetBtn = $('<button type="button" class="cr_mini_link_btn">+ הוסף מרוץ מטרה</button>');
            $addTargetBtn.on('click', function () {
                openRacePlanModal(r.runner_id, 'target', 0);
            });
            $tBox.append($addTargetBtn);
        }
        $targetTd.append($tBox);
        $tr.append($targetTd);

        // 4. עמודת מרוצים / תחרויות קרובים
        var $upTd = $('<td class="cr_race_col"></td>');
        var $uBox = $('<div class="cr_race_box"></div>');
        var secList = r.upcoming_secondary_races || [];

        if (secList.length) {
            $.each(secList, function (_, sr) {
                var $srCard = $('<div class="cr_sec_race_item" title="לחץ לעריכת התחרות או הוספת דגשי מאמן"></div>');
                var $srTop = $('<div class="cr_race_title_line"></div>');
                $srTop.append($('<strong style="font-size:12.5px; color:#2e1065;"></strong>').text('🏁 ' + sr.race_name));
                var srCd = fmtDaysUntilBadge(sr.days_until);
                if (srCd) {
                    $srTop.append($('<span class="cr_race_cd_badge"></span>').addClass(srCd.cls).text(srCd.text));
                }
                $srCard.append($srTop);

                var srMeta = [fmtDistShort(sr.race_distance)];
                if (sr.race_date) srMeta.push(fmtHebShortDate(sr.race_date));
                if (sr.target_pace_str) srMeta.push(sr.target_pace_str + '/ק״מ');
                $srCard.append($('<div style="font-size:11.5px; color:#475569; font-weight:600;"></div>').text(srMeta.join(' • ')));

                if (sr.coach_notes) {
                    $srCard.append($('<div style="font-size:11px; color:#065f46; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>').text('💬 ' + sr.coach_notes));
                } else {
                    $srCard.append($('<div style="font-size:11px; color:#7c3aed; font-weight:700;">+ הוסף דגשי מאמן</div>'));
                }
                $srCard.on('click', function () {
                    openRacePlanModal(r.runner_id, 'secondary', sr.id);
                });
                $uBox.append($srCard);
            });
        } else if (r.target_race_is_upcoming) {
            var tCd = fmtDaysUntilBadge(r.target_race_days);
            var $refLine = $('<div style="font-size:12px; color:#4c1d95; font-weight:700;"></div>')
                .text('🎯 מרוץ מטרה: ' + r.target_race_name + (tCd ? (' (' + tCd.text + ')') : ''));
            $uBox.append($refLine);
        }

        var $addSecBtn = $('<button type="button" class="cr_mini_link_btn">+ הוסף תחרות קרובה</button>');
        $addSecBtn.on('click', function () {
            openRacePlanModal(r.runner_id, 'secondary', 0);
        });
        $uBox.append($addSecBtn);
        $upTd.append($uBox);
        $tr.append($upTd);

        // 5. ק"מ השבוע מול יעד
        var goalTxt = r.goal_km > 0 ? (' / ' + r.goal_km + ' ק״מ' + (r.goal_is_estimated ? '*' : '')) : '';
        var pctTxt = r.goal_km > 0 ? (r.goal_pct + '%') : '';
        var barWidth = r.goal_km > 0 ? Math.min(100, r.goal_pct) : (r.week_km > 0 ? 60 : 0);
        var doneCls = (r.goal_pct >= 95) ? ' is-done' : '';
        var kmHtml =
            '<div class="cr_km_cell">' +
                '<div class="cr_km_top">' +
                    '<span class="cr_km_nums">' + Number(r.week_km).toFixed(1) + '<small>' + escH(goalTxt) + '</small></span>' +
                    '<span class="cr_km_pct">' + escH(pctTxt) + '</span>' +
                '</div>' +
                '<div class="cr_prog_track"><div class="cr_prog_fill' + doneCls + '" style="width:' + barWidth + '%;"></div></div>' +
            '</div>';
        $tr.append($('<td></td>').html(kmHtml));

        // 6. אימונים השבוע
        var wkTxt = '<strong>' + r.workout_count + '</strong> אימונים';
        if (r.quality_count > 0) {
            wkTxt += ' <span style="font-size:12px; color:#be185d; font-weight:700;">(' + r.quality_count + ' איכות)</span>';
        }
        $tr.append($('<td></td>').html(wkTxt));

        // 7. אימון אחרון ביומן (כללי, למעקב פעילות)
        var lwHtml = '';
        if (r.last_workout_date) {
            var dAgo = r.days_since_workout;
            var agoLbl = (dAgo === 0) ? 'היום' : ((dAgo === 1) ? 'אתמול' : ('לפני ' + dAgo + ' ימים'));
            var agoColor = r.inactive_over_7d ? 'color:#b45309; font-weight:800;' : 'color:#475569; font-weight:600;';
            lwHtml = '<div><strong>' + fmtHebShortDate(r.last_workout_date) + '</strong></div>' +
                     '<div style="font-size:12px; ' + agoColor + '">' + escH(agoLbl) + '</div>';
        } else {
            lwHtml = '<span style="color:#94a3b8;">אין אימונים</span>';
        }
        $tr.append($('<td></td>').html(lwHtml));

        // 8. משוב על אימון האיכות האחרון + היסטוריית הערת מאמן אחרונה
        var lcHtml = '<div class="cr_feedback_meta">';
        if (r.last_quality_event_id > 0) {
            var qShort = (r.last_quality_type || 'איכות') + ' (' + fmtHebShortDate(r.last_quality_date).slice(0, 5) + ')';
            if (r.last_workout_commented) {
                var byLbl = r.last_workout_my_comment
                    ? ('✓ הגבת ל' + qShort)
                    : ('✓ ' + (r.last_workout_coach_name || 'מאמן') + ': ' + qShort);
                lcHtml += '<span class="cr_last_ev_tag is-done">' + escH(byLbl) + '</span>';
            } else {
                lcHtml += '<span class="cr_last_ev_tag is-pending">⏳ טרם הגבת: ' + escH(qShort) + '</span>';
            }
        } else {
            lcHtml += '<span style="font-size:11.5px; color:#94a3b8; font-weight:600;">ללא אימון איכות אחרון</span>';
        }

        if (r.last_coach_date) {
            var cAgo = r.days_since_coach;
            var cAgoTxt = (cAgo === 0) ? 'היום' : ((cAgo === 1) ? 'אתמול' : ('לפני ' + cAgo + ' ימים'));
            var cStyle = r.needs_coach_attention ? 'color:#7c3aed; font-weight:800;' : 'color:#334155; font-weight:700;';
            lcHtml += '<span style="font-size:12px; ' + cStyle + '">אחרונה: ' + escH(cAgoTxt) + ' (' + fmtHebShortDate(r.last_coach_date) + ')</span>';
            var snipToShow = r.last_workout_coach_snippet || r.last_coach_snippet;
            if (snipToShow) {
                lcHtml += '<span class="cr_feedback_snippet" title="' + escH(snipToShow) + '">"' + escH(snipToShow) + '"</span>';
            }
        } else {
            lcHtml += '<span style="font-size:12px; font-weight:700; color:#9333ea;">ללא היסטוריית הערות</span>';
        }
        lcHtml += '</div>';
        $tr.append($('<td></td>').html(lcHtml));

        // 9. בדיקת עומס / RPE
        var fatHtml = '';
        if (r.fatigue_flag) {
            fatHtml = '<span class="cr_badge cr_badge_fatigue">🚨 עייפות חריגה</span>' +
                      '<div class="cr_fatigue_detail">' + escH(r.fatigue_reason) + '</div>';
        } else if (r.avg_rpe_week > 0) {
            fatHtml = '<span style="font-size:13px; font-weight:700; color:#334155;">RPE ממוצע: ' + r.avg_rpe_week + '</span>';
        } else {
            fatHtml = '<span style="font-size:12.5px; color:#94a3b8;">תקין / לא דורג</span>';
        }
        $tr.append($('<td></td>').html(fatHtml));

        // 10. פעולות מהירות למאמן
        var $actTd = $('<td></td>');
        var $actWrap = $('<div class="cr_actions_cell"></div>');

        if (r.last_quality_event_id > 0) {
            var btnLbl = r.last_workout_commented ? '💬 הוסף הערה' : '✍️ הגב לאיכות';
            var btnCls = r.last_workout_commented ? 'cr_act_btn' : 'cr_act_btn cr_act_btn_primary';
            var $msgBtn = $('<button type="button" class="' + btnCls + '" title="כתיבת הערת מאמן על אימון האיכות האחרון">' + btnLbl + '</button>');
            $msgBtn.on('click', function () {
                openQuickCoachModal(r, true);
            });
            $actWrap.append($msgBtn);
        } else if (r.last_general_event_id > 0) {
            var $genBtn = $('<button type="button" class="cr_act_btn" title="למתאמן אין אימון איכות אחרון — הוסף הערה לאימון האחרון שלו">💬 הערה</button>');
            $genBtn.on('click', function () {
                openQuickCoachModal(r, false);
            });
            $actWrap.append($genBtn);
        }

        $actWrap.append(
            '<a class="cr_act_btn" href="dashboard.php?runner_id=' + encodeURIComponent(r.runner_id) + '" title="מעבר לדשבורד האישי של המתאמן">דשבורד ←</a>'
        );
        $actTd.append($actWrap);
        $tr.append($actTd);

        $tb.append($tr);
    });
}

// === מודאל 1: תגובת מאמן מהירה על אימון האיכות האחרון ===
function openQuickCoachModal(runnerObj, isQualityWorkout) {
    var evId = isQualityWorkout ? runnerObj.last_quality_event_id : runnerObj.last_general_event_id;
    gRadarState.modalEventId = evId;
    gRadarState.modalRunnerId = runnerObj.runner_id;
    $('#crModalTitle').text('💬 משוב מאמן ל' + runnerObj.runner_name);

    if (isQualityWorkout && runnerObj.last_quality_event_id > 0) {
        var qParts = [runnerObj.last_quality_type || 'אימון איכות'];
        if (runnerObj.last_quality_km > 0) qParts.push(runnerObj.last_quality_km + ' ק״מ');
        if (runnerObj.last_quality_pace) qParts.push('קצב ' + runnerObj.last_quality_pace + '/ק״מ');
        if (runnerObj.last_quality_date) qParts.push(fmtHebShortDate(runnerObj.last_quality_date));
        $('#crModalSub').text('אימון איכות אחרון: ' + qParts.join(' • '));

        if (runnerObj.last_quality_notes) {
            $('#crModalRunnerNotes').text('תיאור המתאמן באימון: "' + runnerObj.last_quality_notes + '"').show();
        } else {
            $('#crModalRunnerNotes').hide();
        }
    } else {
        var dtInfo = runnerObj.last_workout_date ? ('ההערה תוצמד לאימון האחרון מתאריך ' + fmtHebShortDate(runnerObj.last_workout_date)) : '';
        $('#crModalSub').text(dtInfo);
        $('#crModalRunnerNotes').hide();
    }

    $('#crModalTextarea').val('');
    $('#crCommentModal').css('display', 'flex');
    setTimeout(function () { $('#crModalTextarea').focus(); }, 60);
}

function insertQuickCoachTemplate(text) {
    var $ta = $('#crModalTextarea');
    var cur = $.trim($ta.val());
    $ta.val(cur ? (cur + ' ' + text) : text).focus();
}

function closeQuickCoachModal() {
    $('#crCommentModal').hide();
}

function submitQuickCoachComment() {
    var txt = $.trim($('#crModalTextarea').val());
    if (!txt) {
        alert('נא לכתוב הערה לפני השליחה.');
        return;
    }
    $('#crModalSendBtn').prop('disabled', true).text('שולח...');
    $.ajax({
        url: 'php/coach_radar_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'quick_comment',
            event_id: gRadarState.modalEventId,
            comment: txt
        },
        success: function (res) {
            $('#crModalSendBtn').prop('disabled', false).text('שלח הערת מאמן ✓');
            if (!res || !res.status || res.status.ecode !== 1) {
                alert('שמירת ההערה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            closeQuickCoachModal();
            loadCoachRadar();
        },
        error: function () {
            $('#crModalSendBtn').prop('disabled', false).text('שלח הערת מאמן ✓');
            alert('שגיאת תקשורת בשליחת ההערה.');
        }
    });
}

// === חישוב וסנכרון דו-כיווני קצב <-> זמן מטרה במודאל המרוצים ===
function crParsePaceToSec(str) {
    var m = $.trim(str || '').match(/^(\d{1,2}):([0-5]\d)$/);
    if (!m) return 0;
    var s = (parseInt(m[1], 10) * 60) + parseInt(m[2], 10);
    return (s >= 130 && s <= 780) ? s : 0;
}

function crFormatSecToPace(sec) {
    sec = Math.round(sec);
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
}

function crFormatSecToTime(totalSec) {
    totalSec = Math.round(totalSec);
    var h = Math.floor(totalSec / 3600);
    var m = Math.floor((totalSec % 3600) / 60);
    var s = totalSec % 60;
    if (h > 0) {
        return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }
    return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
}

function crParseTimeToSec(str, distKm) {
    var clean = $.trim(str || '');
    var m3 = clean.match(/^(\d{1,2}):([0-5]\d):([0-5]\d)$/);
    if (m3) {
        return (parseInt(m3[1], 10) * 3600) + (parseInt(m3[2], 10) * 60) + parseInt(m3[3], 10);
    }
    var m2 = clean.match(/^(\d{1,3}):([0-5]\d)$/);
    if (m2) {
        var a = parseInt(m2[1], 10), b = parseInt(m2[2], 10);
        return (distKm > 15 && a <= 9) ? ((a * 3600) + (b * 60)) : ((a * 60) + b);
    }
    return 0;
}

function bindModalPaceTimeSync(paceSel, timeSel, distSel) {
    $(paceSel).on('input change', function () {
        var dist = parseFloat($(distSel).val()) || 42.195;
        var pSec = crParsePaceToSec($(paceSel).val());
        if (pSec > 0) $(timeSel).val(crFormatSecToTime(pSec * dist));
    });
    $(timeSel).on('input change', function () {
        var dist = parseFloat($(distSel).val()) || 42.195;
        var tSec = crParseTimeToSec($(timeSel).val(), dist);
        if (tSec > 0 && dist > 0) {
            var pSec = tSec / dist;
            if (pSec >= 130 && pSec <= 780) $(paceSel).val(crFormatSecToPace(pSec));
        }
    });
    $(distSel).on('change', function () {
        var dist = parseFloat($(distSel).val()) || 42.195;
        var pSec = crParsePaceToSec($(paceSel).val());
        if (pSec > 0) $(timeSel).val(crFormatSecToTime(pSec * dist));
    });
}

// === מודאל 2: ניהול מרוץ מטרה, מרוצים קרובים ותוכנית מרוץ ===
function openRacePlanModal(runnerId, initialTab, editSecRaceId) {
    var $rSel = $('#crRaceRunnerSelect').empty();
    var sortedRunners = gRadarState.runners.slice().sort(function (a, b) {
        return String(a.runner_name).localeCompare(String(b.runner_name), 'he');
    });
    $.each(sortedRunners, function (_, r) {
        if (r.is_dormant_archive && !gRadarState.showDormant && Number(r.runner_id) !== Number(runnerId)) {
            return;
        }
        $rSel.append($('<option></option>').val(r.runner_id).text(r.runner_name));
    });

    if (runnerId > 0 && $rSel.find('option[value="' + runnerId + '"]').length) {
        $rSel.val(String(runnerId));
    }

    switchRaceModalTab(initialTab === 'secondary' ? 'secondary' : 'target');
    populateRaceModalForSelectedRunner(editSecRaceId || 0);
    $('#crRacePlanModal').css('display', 'flex');
}

function closeRacePlanModal() {
    $('#crRacePlanModal').hide();
}

function switchRaceModalTab(tabName) {
    gRadarState.raceModalTab = tabName;
    $('#crTabTargetBtn').toggleClass('active', tabName === 'target');
    $('#crTabSecBtn').toggleClass('active', tabName === 'secondary');
    $('#crPanelTargetRace').toggle(tabName === 'target');
    $('#crPanelSecRaces').toggle(tabName === 'secondary');
}

function onRaceModalRunnerChanged() {
    populateRaceModalForSelectedRunner(0);
}

function populateRaceModalForSelectedRunner(editSecRaceId) {
    var rid = parseInt($('#crRaceRunnerSelect').val(), 10) || 0;
    var r = findRunnerById(rid);
    if (!r) return;

    $('#crSingleRunnerPlanSelect').val(String(r.assigned_plan_id || 0));

    // מילוי לשונית 1: מרוץ מטרה ותוכנית מרוץ
    $('#crTargetOfficialSelect').val(r.target_race_id ? String(r.target_race_id) : '');
    $('#crTargetRaceName').val(r.target_race_name || '');
    $('#crTargetRaceDate').val(r.target_race_date || '');
    $('#crTargetRaceDist').val(String(r.target_race_distance || 42.195));
    $('#crTargetPace').val(r.target_pace_str || '');
    $('#crTargetTime').val(r.target_time_str || '');
    $('#crCoachRacePlanTxt').val(r.coach_race_plan || '');
    $('#crClearTargetRaceBtn').toggle(!!r.has_target_race);

    // מילוי לשונית 2: רשימת מרוצים קרובים קיימים + טופס הוספה/עריכה
    var secAll = r.all_secondary_races || [];
    var $secList = $('#crExistingSecRacesList').empty();
    if (secAll.length) {
        $('#crExistingSecRacesWrap').show();
        $.each(secAll, function (_, sr) {
            var $row = $('<div class="cr_existing_sec_row"></div>');
            var infoTxt = sr.race_name + ' • ' + fmtDistShort(sr.race_distance) +
                (sr.race_date ? (' • ' + fmtHebShortDate(sr.race_date)) : '') +
                (sr.target_pace_str ? (' • ' + sr.target_pace_str + '/ק״מ') : '');
            var $left = $('<div></div>');
            $left.append($('<strong></strong>').text(infoTxt));
            if (sr.coach_notes) {
                $left.append($('<div style="font-size:11.5px; color:#065f46; font-weight:700;"></div>').text('דגשי מאמן: ' + sr.coach_notes));
            }
            var $btns = $('<div style="display:flex; gap:5px; flex-shrink:0;"></div>');
            var $edBtn = $('<button type="button" class="cr_act_btn" style="padding:3px 9px; font-size:12px;">עריכה</button>');
            $edBtn.on('click', function () { loadSecRaceIntoForm(sr); });
            var $dlBtn = $('<button type="button" class="cr_act_btn" style="padding:3px 9px; font-size:12px; color:#be123c !important; border-color:#fecdd3;">✕</button>');
            $dlBtn.on('click', function () { deleteSecRaceFromModal(sr.id, sr.race_name); });
            $btns.append($edBtn).append($dlBtn);
            $row.append($left).append($btns);
            $secList.append($row);
        });
    } else {
        $('#crExistingSecRacesWrap').hide();
    }

    if (editSecRaceId > 0) {
        var foundSr = null;
        $.each(secAll, function (_, sr) {
            if (Number(sr.id) === Number(editSecRaceId)) foundSr = sr;
        });
        if (foundSr) {
            loadSecRaceIntoForm(foundSr);
            return;
        }
    }
    resetSecRaceFormToNew();
}

function loadSecRaceIntoForm(sr) {
    $('#crSecEditId').val(sr.id);
    $('#crSecFormHeading').text('✏️ עריכת תחרות ודגשי מאמן: ' + sr.race_name);
    $('#crSecResetNewBtn').show();
    $('#crSecOfficialSelect').val('');
    $('#crSecRaceName').val(sr.race_name || '');
    $('#crSecRaceDist').val(String(sr.race_distance || 21.097));
    $('#crSecRaceDate').val(sr.race_date || '');
    $('#crSecTargetPace').val(sr.target_pace_str || '');
    $('#crSecTargetTime').val(sr.target_time_str || '');
    $('#crSecCoachNotesTxt').val(sr.coach_notes || '');
    $('#crSecCoachNotesTxt').focus();
}

function resetSecRaceFormToNew() {
    $('#crSecEditId').val('0');
    $('#crSecFormHeading').text('➕ הוספת תחרות / מרוץ קרוב למתאמן');
    $('#crSecResetNewBtn').hide();
    $('#crSecOfficialSelect').val('');
    $('#crSecRaceName, #crSecRaceDate, #crSecTargetPace, #crSecTargetTime, #crSecCoachNotesTxt').val('');
    $('#crSecRaceDist').val('21.097');
}

function insertRacePlanTemplate(textareaSel, tpl) {
    var $ta = $(textareaSel);
    var cur = $.trim($ta.val());
    $ta.val(cur ? (cur + '\n' + tpl) : tpl).focus();
}

function submitTargetRaceAndPlan() {
    var rid = parseInt($('#crRaceRunnerSelect').val(), 10) || 0;
    var rName = $.trim($('#crTargetRaceName').val());
    if (!rid || !rName) {
        alert('נא לבחור או להקליד את שם מרוץ המטרה.');
        return;
    }
    var paceVal = $.trim($('#crTargetPace').val());
    if (!paceVal && $.trim($('#crTargetTime').val())) {
        $('#crTargetTime').trigger('change');
        paceVal = $.trim($('#crTargetPace').val());
    }
    if (paceVal && !/^\d{1,2}:[0-5]\d$/.test(paceVal)) {
        alert('פורמט קצב המטרה אינו תקין (יש להזין למשל 4:15 או להשאיר ריק).');
        return;
    }

    $('#crSaveTargetRaceBtn').prop('disabled', true).text('שומר...');
    $.ajax({
        url: 'php/coach_radar_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_target_race_plan',
            runner_id: rid,
            target_race_id: $('#crTargetOfficialSelect').val(),
            target_race_name: rName,
            target_race_date: $('#crTargetRaceDate').val(),
            target_race_distance: $('#crTargetRaceDist').val(),
            target_pace: paceVal,
            coach_race_plan: $('#crCoachRacePlanTxt').val()
        },
        success: function (res) {
            $('#crSaveTargetRaceBtn').prop('disabled', false).text('שמור מרוץ מטרה ותוכנית ✓');
            if (!res || !res.status || res.status.ecode !== 1) {
                alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            closeRacePlanModal();
            loadCoachRadar();
        },
        error: function () {
            $('#crSaveTargetRaceBtn').prop('disabled', false).text('שמור מרוץ מטרה ותוכנית ✓');
            alert('שגיאת תקשורת בשמירת מרוץ המטרה.');
        }
    });
}

function clearRunnerTargetRace() {
    var rid = parseInt($('#crRaceRunnerSelect').val(), 10) || 0;
    if (!rid || !confirm('לנקות את מרוץ המטרה ותוכנית המרוץ של מתאמן זה?')) return;
    $.post('php/coach_radar_api.php', { action: 'clear_target_race', runner_id: rid }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            closeRacePlanModal();
            loadCoachRadar();
        }
    }, 'json');
}

function submitSecondaryRaceAndNotes() {
    var rid = parseInt($('#crRaceRunnerSelect').val(), 10) || 0;
    var rName = $.trim($('#crSecRaceName').val());
    if (!rid || !rName) {
        alert('נא לבחור או להקליד את שם התחרות.');
        return;
    }
    var paceVal = $.trim($('#crSecTargetPace').val());
    if (!paceVal && $.trim($('#crSecTargetTime').val())) {
        $('#crSecTargetTime').trigger('change');
        paceVal = $.trim($('#crSecTargetPace').val());
    }
    if (paceVal && !/^\d{1,2}:[0-5]\d$/.test(paceVal)) {
        alert('פורמט קצב היעד אינו תקין (יש להזין למשל 4:05 או להשאיר ריק).');
        return;
    }

    $('#crSaveSecRaceBtn').prop('disabled', true).text('שומר...');
    $.ajax({
        url: 'php/coach_radar_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_secondary_race',
            sec_race_id: $('#crSecEditId').val(),
            runner_id: rid,
            race_name: rName,
            race_date: $('#crSecRaceDate').val(),
            race_distance: $('#crSecRaceDist').val(),
            target_pace: paceVal,
            coach_notes: $('#crSecCoachNotesTxt').val()
        },
        success: function (res) {
            $('#crSaveSecRaceBtn').prop('disabled', false).text('שמור תחרות והערת מאמן ✓');
            if (!res || !res.status || res.status.ecode !== 1) {
                alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            closeRacePlanModal();
            loadCoachRadar();
        },
        error: function () {
            $('#crSaveSecRaceBtn').prop('disabled', false).text('שמור תחרות והערת מאמן ✓');
            alert('שגיאת תקשורת בשמירת התחרות.');
        }
    });
}

function deleteSecRaceFromModal(secId, raceName) {
    if (!confirm('להסיר את "' + raceName + '" מרשימת המרוצים של המתאמן?')) return;
    $.post('php/coach_radar_api.php', { action: 'delete_secondary_race', sec_race_id: secId }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            closeRacePlanModal();
            loadCoachRadar();
        }
    }, 'json');
}


// === לוגיקת קבוצות מתאמנים מותאמות למאמן ===
function syncRunnerGroupsFromList() {
    var byRunner = {};
    $.each(gRadarState.coachGroups, function (_, g) {
        var gid = Number(g.id);
        $.each(g.runner_ids || [], function (__, rid) {
            rid = Number(rid);
            if (!byRunner[rid]) byRunner[rid] = [];
            if ($.inArray(gid, byRunner[rid]) === -1) {
                byRunner[rid].push(gid);
            }
        });
    });
    $.each(gRadarState.runners, function (_, r) {
        r.group_ids = byRunner[Number(r.runner_id)] || [];
    });
    // אם הקבוצה המסוננת כרגע נמחקה — נחזור ל"כל הקבוצות"
    if (gRadarState.groupIdFilter > 0) {
        var exists = false;
        $.each(gRadarState.coachGroups, function (_, g) {
            if (Number(g.id) === gRadarState.groupIdFilter) exists = true;
        });
        if (!exists) gRadarState.groupIdFilter = 0;
    }
}

function renderCoachGroupsBar() {
    var $wrap = $('#crCoachGroupsPills').empty();
    var activeGid = gRadarState.groupIdFilter;

    var $allBtn = $('<button type="button" class="cr_group_pill"></button>')
        .toggleClass('active', activeGid === 0)
        .css(activeGid === 0 ? { background: '#4c1d95' } : {})
        .text('כל הקבוצות');
    $allBtn.on('click', function () { setCoachGroupFilter(0); });
    $wrap.append($allBtn);

    if (!gRadarState.coachGroups.length) {
        $wrap.append('<span style="font-size:12.5px; color:#64748b; font-weight:600; padding:4px 6px;">סמן מתאמנים בתיבות הסימון בטבלה למטה כדי ליצור קבוצה ראשונה</span>');
    } else {
        $.each(gRadarState.coachGroups, function (_, g) {
            var gid = Number(g.id);
            var isAct = (activeGid === gid);
            var cnt = (g.runner_ids || []).length;
            var col = g.group_color || '#6d28d9';

            var $pill = $('<button type="button" class="cr_group_pill"></button>')
                .toggleClass('active', isAct);
            if (isAct) {
                $pill.css({ background: col, borderColor: col });
            } else {
                $pill.css({ borderColor: col, color: '#2e1065' });
            }
            $pill.append($('<span class="cr_group_dot"></span>').css('background', col));
            $pill.append($('<span></span>').text(g.group_name));
            $pill.append($('<span class="cr_pill_cnt"></span>').text(cnt));
            $pill.on('click', function () {
                setCoachGroupFilter(isAct ? 0 : gid);
            });
            $wrap.append($pill);
        });
    }

    $('#crEditActiveGroupBtn, #crGroupBulkMsgBtn, #crGroupGarminPushBtn').toggle(activeGid > 0);
    updateBulkSelectionBar();
}

function setCoachGroupFilter(gid) {
    gRadarState.groupIdFilter = Number(gid) || 0;
    renderCoachGroupsBar();
    renderRadarTable();
}

function getSelectedRunnerIdsArray() {
    var out = [];
    for (var k in gRadarState.selectedRunners) {
        if (gRadarState.selectedRunners.hasOwnProperty(k) && gRadarState.selectedRunners[k]) {
            out.push(Number(k));
        }
    }
    return out;
}

function toggleRunnerSelection(runnerId, checked) {
    if (checked) {
        gRadarState.selectedRunners[Number(runnerId)] = true;
    } else {
        delete gRadarState.selectedRunners[Number(runnerId)];
    }
    syncHeaderSelectAllCheckbox();
    updateBulkSelectionBar();
}

function syncHeaderSelectAllCheckbox() {
    var vis = gRadarState.lastRenderedIds || [];
    if (!vis.length) {
        $('#crSelectAllChk').prop('checked', false).prop('indeterminate', false);
        return;
    }
    var checkedVis = 0;
    for (var i = 0; i < vis.length; i++) {
        if (gRadarState.selectedRunners[vis[i]]) checkedVis++;
    }
    $('#crSelectAllChk')
        .prop('checked', checkedVis === vis.length)
        .prop('indeterminate', checkedVis > 0 && checkedVis < vis.length);
}

function clearSelectedRunners() {
    gRadarState.selectedRunners = {};
    renderRadarTable();
    updateBulkSelectionBar();
}

function updateBulkSelectionBar() {
    var selIds = getSelectedRunnerIdsArray();
    var cnt = selIds.length;
    $('#crSelectedRunnersCnt').text(cnt);
    $('#crBulkSelectionBar').toggleClass('is-open', cnt > 0);

    var $appWrap = $('#crAppendExistingWrap');
    var $appSel = $('#crAppendGroupSelect').empty();
    if (gRadarState.coachGroups.length > 0) {
        $.each(gRadarState.coachGroups, function (_, g) {
            $appSel.append($('<option></option>').val(g.id).text(g.group_name + ' (' + (g.runner_ids || []).length + ')'));
        });
        if (gRadarState.groupIdFilter > 0) {
            $appSel.val(String(gRadarState.groupIdFilter));
        }
        $appWrap.css('display', 'inline-flex');
    } else {
        $appWrap.hide();
    }

    $('#crRemoveFromCurrentGrpBtn').toggle(cnt > 0 && gRadarState.groupIdFilter > 0);
}

function createGroupFromSelectedRunners() {
    var selIds = getSelectedRunnerIdsArray();
    if (!selIds.length) {
        alert('נא לסמן לפחות מתאמן אחד בטבלה.');
        return;
    }
    var name = $.trim($('#crQuickGroupNameInput').val());
    if (!name) {
        alert('נא להקליד שם לקבוצה החדשה (למשל: דבוקת סביליה או קבוצה א׳).');
        $('#crQuickGroupNameInput').focus();
        return;
    }

    $('#crBtnCreateFromSelected').prop('disabled', true).text('יוצר קבוצה...');
    $.ajax({
        url: 'php/coach_radar_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_coach_group',
            group_id: 0,
            mode: 'replace',
            group_name: name,
            group_color: gRadarState.quickGroupColor,
            runner_ids: selIds.join(',')
        },
        success: function (res) {
            $('#crBtnCreateFromSelected').prop('disabled', false).text('➕ צור קבוצה מהמסומנים ✓');
            if (!res || !res.status || res.status.ecode !== 1) {
                alert('יצירת הקבוצה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            $('#crQuickGroupNameInput').val('');
            gRadarState.selectedRunners = {};
            gRadarState.coachGroups = res.data.coach_groups || [];
            gRadarState.groupIdFilter = Number(res.data.saved_group_id) || 0;
            syncRunnerGroupsFromList();
            renderCoachGroupsBar();
            renderRadarTable();
        },
        error: function () {
            $('#crBtnCreateFromSelected').prop('disabled', false).text('➕ צור קבוצה מהמסומנים ✓');
            alert('שגיאת תקשורת בשמירת הקבוצה.');
        }
    });
}

function appendSelectedToExistingGroup() {
    var selIds = getSelectedRunnerIdsArray();
    var gid = parseInt($('#crAppendGroupSelect').val(), 10) || 0;
    if (!selIds.length || !gid) return;

    $.post('php/coach_radar_api.php', {
        action: 'save_coach_group',
        group_id: gid,
        mode: 'append',
        runner_ids: selIds.join(',')
    }, function (res) {
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('הצירוף לקבוצה נכשל: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        gRadarState.selectedRunners = {};
        gRadarState.coachGroups = res.data.coach_groups || [];
        syncRunnerGroupsFromList();
        renderCoachGroupsBar();
        renderRadarTable();
    }, 'json');
}

function removeSelectedFromActiveGroup() {
    var selIds = getSelectedRunnerIdsArray();
    var gid = gRadarState.groupIdFilter;
    if (!selIds.length || !gid) return;

    $.post('php/coach_radar_api.php', {
        action: 'remove_from_coach_group',
        group_id: gid,
        runner_ids: selIds.join(',')
    }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            gRadarState.selectedRunners = {};
            gRadarState.coachGroups = res.data.coach_groups || [];
            syncRunnerGroupsFromList();
            renderCoachGroupsBar();
            renderRadarTable();
        }
    }, 'json');
}

function openGroupsModalForCurrent() {
    openCoachGroupsModal(gRadarState.groupIdFilter || 0);
}

function openCoachGroupsModal(editGroupId) {
    var $sel = $('#crModalGroupSelect').empty();
    $sel.append('<option value="0">➕ יצירת קבוצה חדשה...</option>');
    $.each(gRadarState.coachGroups, function (_, g) {
        $sel.append($('<option></option>').val(g.id).text('👥 ' + g.group_name + ' (' + (g.runner_ids || []).length + ')'));
    });

    if (editGroupId > 0 && $sel.find('option[value="' + editGroupId + '"]').length) {
        $sel.val(String(editGroupId));
    } else {
        $sel.val('0');
    }
    $('#crModalRunnerFilterInput').val('');
    onModalGroupSelectChanged();
    $('#crGroupsModal').css('display', 'flex');
}

function closeCoachGroupsModal() {
    $('#crGroupsModal').hide();
}

function setModalGroupColor(hex) {
    gRadarState.modalGroupColor = hex || '#6d28d9';
    $('#crModalColorPicker .cr_color_choice').each(function () {
        var isM = ($(this).attr('data-col') === gRadarState.modalGroupColor);
        $(this).toggleClass('is-picked', isM).css('border-color', isM ? '#1e1035' : 'transparent');
    });
}

function onModalGroupSelectChanged() {
    var gid = parseInt($('#crModalGroupSelect').val(), 10) || 0;
    var precheckedMap = {};

    if (gid > 0) {
        var found = null;
        $.each(gRadarState.coachGroups, function (_, g) {
            if (Number(g.id) === gid) found = g;
        });
        if (found) {
            $('#crModalGroupName').val(found.group_name || '');
            setModalGroupColor(found.group_color || '#6d28d9');
            $.each(found.runner_ids || [], function (_, rid) {
                precheckedMap[Number(rid)] = true;
            });
        }
        $('#crDeleteCoachGroupBtn').show();
    } else {
        $('#crModalGroupName').val('');
        setModalGroupColor(gRadarState.quickGroupColor || '#6d28d9');
        // אם כבר סומנו מתאמנים בטבלה, נסמן אותם מראש לנוחות המאמן!
        $.each(getSelectedRunnerIdsArray(), function (_, rid) {
            precheckedMap[Number(rid)] = true;
        });
        $('#crDeleteCoachGroupBtn').hide();
    }

    var $box = $('#crModalMembersChecklist').empty();
    var sortedRunners = gRadarState.runners.slice().sort(function (a, b) {
        return String(a.runner_name).localeCompare(String(b.runner_name), 'he');
    });

    $.each(sortedRunners, function (_, r) {
        var rid = Number(r.runner_id);
        if (r.is_dormant_archive && !gRadarState.showDormant && !precheckedMap[rid]) {
            return;
        }
        var $lbl = $('<label class="cr_grp_member_item"></label>').attr('data-rname', String(r.runner_name || '').toLowerCase());
        var $c = $('<input type="checkbox" class="cr_modal_grp_member_chk">').val(rid).prop('checked', !!precheckedMap[rid]);
        $c.on('change', updateModalGroupCheckedCounter);
        $lbl.append($c).append($('<span></span>').text(r.runner_name));
        $box.append($lbl);
    });

    updateModalGroupCheckedCounter();
    filterModalGroupMembersList();
}

function updateModalGroupCheckedCounter() {
    var c = $('#crModalMembersChecklist .cr_modal_grp_member_chk:checked').length;
    $('#crModalGrpCheckedCount').text(c);
}

function filterModalGroupMembersList() {
    var q = $.trim($('#crModalRunnerFilterInput').val() || '').toLowerCase();
    $('#crModalMembersChecklist .cr_grp_member_item').each(function () {
        var nm = $(this).attr('data-rname') || '';
        $(this).toggle(!q || nm.indexOf(q) !== -1);
    });
}

function saveCoachGroupFromModal() {
    var gid = parseInt($('#crModalGroupSelect').val(), 10) || 0;
    var name = $.trim($('#crModalGroupName').val());
    if (!name) {
        alert('נא להזין שם לקבוצה.');
        $('#crModalGroupName').focus();
        return;
    }
    var ids = [];
    $('#crModalMembersChecklist .cr_modal_grp_member_chk:checked').each(function () {
        ids.push($(this).val());
    });
    if (!ids.length) {
        alert('נא לסמן לפחות מתאמן אחד לקבוצה.');
        return;
    }

    $('#crSaveModalGroupBtn').prop('disabled', true).text('שומר...');
    $.ajax({
        url: 'php/coach_radar_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_coach_group',
            group_id: gid,
            mode: 'replace',
            group_name: name,
            group_color: gRadarState.modalGroupColor,
            runner_ids: ids.join(',')
        },
        success: function (res) {
            $('#crSaveModalGroupBtn').prop('disabled', false).text('שמור קבוצה ✓');
            if (!res || !res.status || res.status.ecode !== 1) {
                alert('שמירת הקבוצה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            gRadarState.selectedRunners = {};
            gRadarState.coachGroups = res.data.coach_groups || [];
            gRadarState.groupIdFilter = Number(res.data.saved_group_id) || gid;
            syncRunnerGroupsFromList();
            closeCoachGroupsModal();
            renderCoachGroupsBar();
            renderRadarTable();
        },
        error: function () {
            $('#crSaveModalGroupBtn').prop('disabled', false).text('שמור קבוצה ✓');
            alert('שגיאת תקשורת בשמירת הקבוצה.');
        }
    });
}

function deleteCurrentModalCoachGroup() {
    var gid = parseInt($('#crModalGroupSelect').val(), 10) || 0;
    if (!gid) return;
    var gName = $('#crModalGroupName').val() || 'קבוצה זו';
    if (!confirm('למחוק את הקבוצה "' + gName + '"? (המתאמנים עצמם לא יימחקו מהמערכת)')) return;

    $.post('php/coach_radar_api.php', {
        action: 'delete_coach_group',
        group_id: gid
    }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            if (gRadarState.groupIdFilter === gid) {
                gRadarState.groupIdFilter = 0;
            }
            gRadarState.coachGroups = res.data.coach_groups || [];
            syncRunnerGroupsFromList();
            closeCoachGroupsModal();
            renderCoachGroupsBar();
            renderRadarTable();
        }
    }, 'json');
}


function saveSingleRunnerTrainingPlan() {
    var rid = parseInt($('#crRaceRunnerSelect').val(), 10) || 0;
    var pid = parseInt($('#crSingleRunnerPlanSelect').val(), 10) || 0;
    if (!rid) return;

    $('#crSaveSinglePlanAssignBtn').prop('disabled', true).text('שומר...');
    $.post('php/coach_radar_api.php', {
        action: 'bulk_group_action',
        sub_action: 'assign_training_plan',
        runner_ids: String(rid),
        plan_id: pid,
        sync_races: 1
    }, function (res) {
        $('#crSaveSinglePlanAssignBtn').prop('disabled', false).text('שייך ✓');
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('השיוך לתוכנית נכשל: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        closeRacePlanModal();
        loadCoachRadar();
    }, 'json');
}

// === פעולות מרוכזות לקבוצת מאמן או למתאמנים מסומנים (שיוך תוכנית / הערת מרוץ / תחרות קרובה / Garmin Push) ===
function resolveTargetRunnerIdsForBulk(sourceMode) {
    if (sourceMode === 'selected') {
        return getSelectedRunnerIdsArray();
    }
    if (gRadarState.groupIdFilter > 0) {
        for (var i = 0; i < gRadarState.coachGroups.length; i++) {
            if (Number(gRadarState.coachGroups[i].id) === gRadarState.groupIdFilter) {
                return $.map(gRadarState.coachGroups[i].runner_ids || [], function (x) { return Number(x); });
            }
        }
    }
    return [];
}

function openBulkActionModal(sourceMode) {
    var ids = resolveTargetRunnerIdsForBulk(sourceMode);
    if (!ids.length) {
        alert('אין מתאמנים בקבוצה זו או בבחירה הנוכחית.');
        return;
    }
    gRadarState.bulkTargetRunnerIds = ids;

    var labelDesc = '';
    if (sourceMode === 'group' && gRadarState.groupIdFilter > 0) {
        $.each(gRadarState.coachGroups, function (_, g) {
            if (Number(g.id) === gRadarState.groupIdFilter) {
                labelDesc = 'קבוצה נבחרת: "' + g.group_name + '" (' + ids.length + ' מתאמנים)';
            }
        });
    } else {
        labelDesc = 'מתאמנים מסומנים בטבלה: ' + ids.length + ' מתאמנים';
    }
    $('#crBulkModalSub').text(labelDesc);

    $('#crBulkTargetOfficial, #crBulkSecOfficial').val('');
    $('#crBulkTargetName, #crBulkTargetDate, #crBulkTargetNoteTxt, #crBulkSecName, #crBulkSecDate, #crBulkSecNotesTxt').val('');
    switchBulkModalTab(gRadarState.trainingPlans.length > 0 ? 'plan' : 'target');
    $('#crBulkActionModal').css('display', 'flex');
}

function closeBulkActionModal() {
    $('#crBulkActionModal').hide();
}

function switchBulkModalTab(tab) {
    $('#crBulkTabPlanBtn').toggleClass('active', tab === 'plan');
    $('#crBulkTabTargetBtn').toggleClass('active', tab === 'target');
    $('#crBulkTabSecBtn').toggleClass('active', tab === 'sec');
    $('#crBulkPanelPlan').toggle(tab === 'plan');
    $('#crBulkPanelTarget').toggle(tab === 'target');
    $('#crBulkPanelSec').toggle(tab === 'sec');
}

function submitBulkAssignPlan() {
    var ids = gRadarState.bulkTargetRunnerIds || [];
    if (!ids.length) return;
    var pid = parseInt($('#crBulkPlanSelect').val(), 10) || 0;
    var syncRaces = $('#crBulkPlanSyncRacesChk').is(':checked') ? 1 : 0;

    $('#crBulkSavePlanBtn').prop('disabled', true).text('משייך קבוצה...');
    $.post('php/coach_radar_api.php', {
        action: 'bulk_group_action',
        sub_action: 'assign_training_plan',
        runner_ids: ids.join(','),
        plan_id: pid,
        sync_races: syncRaces
    }, function (res) {
        $('#crBulkSavePlanBtn').prop('disabled', false).text('שייך את כל הקבוצה לתוכנית ✓');
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('השיוך המרוכז נכשל: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        gRadarState.selectedRunners = {};
        closeBulkActionModal();
        loadCoachRadar();
    }, 'json');
}

function submitBulkTargetRaceNote() {
    var ids = gRadarState.bulkTargetRunnerIds || [];
    if (!ids.length) return;
    var rName = $.trim($('#crBulkTargetName').val());
    var note  = $.trim($('#crBulkTargetNoteTxt').val());
    if (!rName && !note) {
        alert('נא להזין שם מרוץ מטרה או תוכנית/הערת מרוץ לשליחה לקבוצה.');
        return;
    }
    var mode = $('input[name="crBulkNoteMode"]:checked').val() || 'replace';

    $('#crBulkSaveTargetBtn').prop('disabled', true).text('שולח לקבוצה...');
    $.post('php/coach_radar_api.php', {
        action: 'bulk_group_action',
        sub_action: 'bulk_target_race_note',
        runner_ids: ids.join(','),
        target_race_id: $('#crBulkTargetOfficial').val(),
        target_race_name: rName,
        target_race_date: $('#crBulkTargetDate').val(),
        target_race_distance: $('#crBulkTargetDist').val(),
        coach_race_plan: note,
        note_mode: mode
    }, function (res) {
        $('#crBulkSaveTargetBtn').prop('disabled', false).text('שלח לכל חברי הקבוצה ✓');
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('העדכון המרוכז נכשל: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        gRadarState.selectedRunners = {};
        closeBulkActionModal();
        loadCoachRadar();
    }, 'json');
}

function submitBulkSecondaryRaceNote() {
    var ids = gRadarState.bulkTargetRunnerIds || [];
    if (!ids.length) return;
    var rName = $.trim($('#crBulkSecName').val());
    if (!rName) {
        alert('נא להזין את שם התחרות הקרובה.');
        return;
    }

    $('#crBulkSaveSecBtn').prop('disabled', true).text('מוסיף לקבוצה...');
    $.post('php/coach_radar_api.php', {
        action: 'bulk_group_action',
        sub_action: 'bulk_secondary_race_note',
        runner_ids: ids.join(','),
        race_name: rName,
        race_date: $('#crBulkSecDate').val(),
        race_distance: $('#crBulkSecDist').val(),
        coach_notes: $('#crBulkSecNotesTxt').val()
    }, function (res) {
        $('#crBulkSaveSecBtn').prop('disabled', false).text('הוסף תחרות לכל הקבוצה ✓');
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('הוספת התחרות נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        gRadarState.selectedRunners = {};
        closeBulkActionModal();
        loadCoachRadar();
    }, 'json');
}

function pushGarminWeekForTarget(sourceMode) {
    var ids = resolveTargetRunnerIdsForBulk(sourceMode);
    if (!ids.length) {
        alert('לא נבחרו מתאמנים לדחיפת אימונים.');
        return;
    }
    if (!confirm('לדחוף את אימוני 7 הימים הקרובים (לפי תוכנית האימון המשויכת לכל מתאמן) ישירות לשעוני ה-Garmin המחוברים של ' + ids.length + ' המתאמנים?')) {
        return;
    }
    $.post('php/training_plans_api.php', {
        action: 'push_to_garmin',
        scope: 'week',
        runner_ids: ids.join(',')
    }, function (res) {
        if (!res || !res.status || res.status.ecode !== 1) {
            alert((res && res.status && res.status.emessage) ? res.status.emessage : 'לא נשלחו אימונים ל-Garmin.');
            return;
        }
        var msg = '✓ נדחפו בהצלחה ' + (res.data.pushed_count || 0) + ' אימונים מתוכננים לשעוני Garmin!';
        if (res.data.skipped_no_garmin > 0) {
            msg += '\n(' + res.data.skipped_no_garmin + ' מהמתאמנים טרם חיברו שעון Garmin).';
        }
        alert(msg);
    }, 'json');
}

$(document).ready(function () {
    loadCoachRadar();

    $('#crSelectAllChk').on('change', function () {
        var checkAll = $(this).is(':checked');
        var vis = gRadarState.lastRenderedIds || [];
        for (var i = 0; i < vis.length; i++) {
            if (checkAll) {
                gRadarState.selectedRunners[vis[i]] = true;
            } else {
                delete gRadarState.selectedRunners[vis[i]];
            }
        }
        renderRadarTable();
        updateBulkSelectionBar();
    });

    $('#crQuickColorPicker .cr_color_choice').on('click', function () {
        gRadarState.quickGroupColor = $(this).attr('data-col') || '#6d28d9';
        $('#crQuickColorPicker .cr_color_choice').removeClass('is-picked');
        $(this).addClass('is-picked');
    });

    $('#crModalColorPicker .cr_color_choice').on('click', function () {
        setModalGroupColor($(this).attr('data-col') || '#6d28d9');
    });

    $('#crQuickGroupNameInput').on('keydown', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            createGroupFromSelectedRunners();
        }
    });

    $('#crPrevWeekBtn').on('click', function () {
        gRadarState.weekOffset -= 1;
        loadCoachRadar();
    });

    $('#crNextWeekBtn').on('click', function () {
        if (gRadarState.weekOffset < 0) {
            gRadarState.weekOffset += 1;
            loadCoachRadar();
        }
    });

    $('#crCurrWeekBtn').on('click', function () {
        gRadarState.weekOffset = 0;
        loadCoachRadar();
    });

    $('#crFilterGroup .cr_filter_pill').on('click', function () {
        setRadarFilter($(this).attr('data-filter'));
    });

    $('#crSearchInput').on('input keyup', function () {
        gRadarState.search = $(this).val();
        renderRadarTable();
    });

    $('#crShowDormantChk').on('change', function () {
        gRadarState.showDormant = $(this).is(':checked');
        renderRadarTable();
    });

    $('.cr_table thead th[data-sort]').on('click', function () {
        var key = $(this).attr('data-sort');
        if (gRadarState.sortBy === key) {
            gRadarState.sortAsc = !gRadarState.sortAsc;
        } else {
            gRadarState.sortBy = key;
            gRadarState.sortAsc = (key === 'name' || key === 'priority' || key === 'target_race' || key === 'upcoming_races');
        }
        renderRadarTable();
    });

    $('#crTargetOfficialSelect').on('change', function () {
        var $opt = $(this).find('option:selected');
        var nm = $opt.attr('data-name') || '';
        var dt = $opt.attr('data-date') || '';
        if (nm) $('#crTargetRaceName').val(nm);
        if (dt) $('#crTargetRaceDate').val(dt);
    });

    $('#crSecOfficialSelect').on('change', function () {
        var $opt = $(this).find('option:selected');
        var nm = $opt.attr('data-name') || '';
        var dt = $opt.attr('data-date') || '';
        if (nm) $('#crSecRaceName').val(nm);
        if (dt) $('#crSecRaceDate').val(dt);
    });

    $('#crBulkTargetOfficial').on('change', function () {
        var $opt = $(this).find('option:selected');
        var nm = $opt.attr('data-name') || '';
        var dt = $opt.attr('data-date') || '';
        if (nm) $('#crBulkTargetName').val(nm);
        if (dt) $('#crBulkTargetDate').val(dt);
    });

    $('#crBulkSecOfficial').on('change', function () {
        var $opt = $(this).find('option:selected');
        var nm = $opt.attr('data-name') || '';
        var dt = $opt.attr('data-date') || '';
        if (nm) $('#crBulkSecName').val(nm);
        if (dt) $('#crBulkSecDate').val(dt);
    });

    bindModalPaceTimeSync('#crTargetPace', '#crTargetTime', '#crTargetRaceDist');
    bindModalPaceTimeSync('#crSecTargetPace', '#crSecTargetTime', '#crSecRaceDist');
});
</script>
</body>
</html>
