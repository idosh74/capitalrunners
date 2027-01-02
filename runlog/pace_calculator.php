<?php
require_once 'php/html_page_init.php';
$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isCoach = ($memberAuthentication->isCoach() == 1);
$isAdmin = ($memberAuthentication->isAdmin() == 1);
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - מחשבון קצב ריצה</title>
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
.rl_pace_page {
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    padding-bottom: 40px;
}
.rl_pace_hero_sub {
    font-size: 14.5px;
    color: #64748b;
    font-weight: 600;
}
.rl_pace_mode_tabs {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
    background: #f3e8ff;
    padding: 5px;
    border-radius: 999px;
    margin-bottom: 16px;
}
.rl_pace_mode_btn {
    border: none;
    background: transparent;
    color: #4c1d95;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    padding: 8px 18px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.16s ease;
}
.rl_pace_mode_btn.active {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(109, 40, 217, 0.25);
}

.rl_dist_chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.rl_dist_chip {
    border: 1px solid #e9d5ff;
    background: #faf5ff;
    color: #4c1d95;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    padding: 6px 14px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.rl_dist_chip:hover {
    border-color: #c084fc;
    background: #f3e8ff;
}
.rl_dist_chip.active {
    background: #4c1d95;
    border-color: #4c1d95;
    color: #ffffff;
}

.rl_calc_inputs_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(225px, 1fr));
    gap: 16px;
    align-items: stretch;
}
.rl_calc_field_box {
    background: #faf8ff;
    border: 1px solid #e9d5ff;
    border-radius: 16px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.rl_calc_field_box.is-target {
    background: linear-gradient(135deg, #fdf2f8 0%, #faf5ff 100%);
    border-color: #f472b6;
    box-shadow: 0 4px 16px rgba(217, 27, 130, 0.1);
}
.rl_calc_field_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.rl_calc_field_label {
    font-family: "Rubik", sans-serif;
    font-size: 14px;
    font-weight: 800;
    color: #2e1065;
}
.rl_calc_badge {
    font-size: 11px;
    font-weight: 800;
    padding: 2px 8px;
    border-radius: 999px;
    background: #ede9fe;
    color: #5b21b6;
}
.rl_calc_field_box.is-target .rl_calc_badge {
    background: #d91b82;
    color: #ffffff;
}

.rl_hms_row {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    direction: ltr;
}
.rl_hms_col {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
}
.rl_hms_input {
    width: 100%;
    box-sizing: border-box;
    text-align: center;
    font-family: "Rubik", sans-serif;
    font-size: 20px;
    font-weight: 700;
    color: #1e1b4b;
    background: #ffffff;
    border: 1px solid #d8b4fe;
    border-radius: 10px;
    padding: 7px 4px;
    outline: none;
}
.rl_hms_input:focus {
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14);
}
.rl_hms_sub {
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    margin-top: 3px;
    direction: rtl;
}
.rl_hms_sep {
    font-family: "Rubik", sans-serif;
    font-size: 20px;
    font-weight: 800;
    color: #7c3aed;
    padding-bottom: 16px;
}

.rl_slider_row {
    margin-top: 16px;
    padding: 12px 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.rl_slider_label {
    font-size: 13.5px;
    font-weight: 800;
    color: #334155;
    white-space: nowrap;
}
.rl_pace_slider {
    flex: 1;
    min-width: 180px;
    accent-color: #d91b82;
    cursor: pointer;
}
.rl_slider_val {
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #6d28d9;
    direction: ltr;
    min-width: 90px;
    text-align: center;
}

/* כרטיסי תוצאות עליונים */
.rl_pace_kpi_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 14px;
    margin-top: 18px;
}
.rl_track_laps_strip {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.rl_track_lap_pill {
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    border-radius: 8px;
    padding: 3px 8px;
    font-size: 12px;
    font-weight: 700;
    color: #4c1d95;
}

/* שתי עמודות: ספליטים + טווחי אימון וחיזוי */
.rl_pace_mid_grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 18px;
    margin-top: 18px;
}
@media screen and (max-width: 920px) {
    .rl_pace_mid_grid {
        grid-template-columns: 1fr;
    }
}

.rl_splits_toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 12px;
}
.rl_mini_pills {
    display: inline-flex;
    gap: 5px;
    background: #f1f5f9;
    padding: 3px;
    border-radius: 999px;
}
.rl_mini_pill {
    border: none;
    background: transparent;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    color: #475569;
    padding: 4px 11px;
    border-radius: 999px;
    cursor: pointer;
}
.rl_mini_pill.active {
    background: #ffffff;
    color: #5b21b6;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
}

.rl_table_scroll {
    max-height: 410px;
    overflow-y: auto;
    border: 1px solid #ede9fe;
    border-radius: 14px;
}
.rl_pace_table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
    text-align: right;
}
.rl_pace_table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #4c1d95;
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    padding: 10px 11px;
    white-space: nowrap;
}
.rl_pace_table tbody td {
    padding: 8px 11px;
    border-bottom: 1px solid #f3e8ff;
    color: #1e293b;
    font-weight: 600;
    white-space: nowrap;
}
.rl_pace_table tbody tr:nth-child(even) {
    background: #fcfaff;
}
.rl_pace_table tbody tr:hover {
    background: #f3e8ff;
}
.rl_pace_table tbody tr.is-highlighted {
    background: #fdf2f8 !important;
    box-shadow: inset 4px 0 0 #d91b82;
}
.rl_pace_table tbody tr.is-highlighted td {
    font-weight: 800;
    color: #831843;
}
.rl_ltr_num {
    direction: ltr;
    display: inline-block;
    font-variant-numeric: tabular-nums;
}

/* אזורי קצב אימון */
.rl_zone_cards_stack {
    display: flex;
    flex-direction: column;
    gap: 9px;
}
.rl_train_zone_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 13px;
    border-radius: 12px;
    background: #faf8ff;
    border-right: 4px solid #7c3aed;
}
.rl_tz_info strong {
    display: block;
    font-family: "Rubik", sans-serif;
    font-size: 13.5px;
    color: #2e1065;
}
.rl_tz_info span {
    font-size: 12px;
    color: #64748b;
}
.rl_tz_pace {
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #4c1d95;
    direction: ltr;
    white-space: nowrap;
}

/* חיזוי מרוצים שקולים */
.rl_equiv_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(115px, 1fr));
    gap: 8px;
    margin-top: 12px;
}
.rl_equiv_box {
    background: #fdf4ff;
    border: 1px solid #f0abfc;
    border-radius: 12px;
    padding: 9px 10px;
    text-align: center;
}
.rl_equiv_dist {
    font-size: 12px;
    font-weight: 800;
    color: #701a75;
}
.rl_equiv_time {
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #2e1065;
    margin-top: 3px;
    direction: ltr;
}
.rl_equiv_pace {
    font-size: 11.5px;
    color: #86198f;
    font-weight: 700;
    margin-top: 2px;
    direction: ltr;
}

/* טבלת קצבים מרכזית לכל המרחקים */
.rl_ref_chart_card {
    margin-top: 18px;
}
.rl_ref_controls {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 12px;
}
.rl_clickable_row {
    cursor: pointer;
}

/* === שדרוג צמיד קצב, שיתוף, העתקה, התאמת מסלול וטבלת מסילה === */
.rl_pace_top_actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.rl_pace_act_btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    min-height: 36px !important;
    padding: 7px 15px !important;
    border-radius: 999px !important;
    font-family: "Rubik", "Assistant", sans-serif !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    cursor: pointer !important;
    white-space: nowrap !important;
    text-decoration: none !important;
    transition: transform 0.14s ease, box-shadow 0.14s ease, background 0.14s ease !important;
}
.rl_pace_act_btn:hover {
    transform: translateY(-1px);
}
.rl_pace_act_band {
    border: none !important;
    background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 48%, #d91b82 100%) !important;
    color: #ffffff !important;
    box-shadow: 0 5px 14px rgba(109, 40, 217, 0.26) !important;
}
.rl_pace_act_wa {
    border: none !important;
    background: #059669 !important;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.22) !important;
}
.rl_pace_act_wa:hover {
    background: #047857 !important;
}
.rl_pace_act_copy {
    border: 1px solid #d8b4fe !important;
    background: #ffffff !important;
    color: #4c1d95 !important;
    box-shadow: 0 2px 8px rgba(76, 29, 149, 0.08) !important;
}
.rl_pace_act_copy:hover {
    background: #faf5ff !important;
}

.rl_course_presets_box {
    margin: 0 0 16px;
    padding: 11px 14px;
    border-radius: 15px;
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.rl_course_presets_row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
}
.rl_course_presets_lbl {
    font-size: 12.5px;
    font-weight: 800;
    color: #3b0764;
    margin-left: 4px;
}
.rl_course_preset_btn {
    border: 1px solid #e9d5ff !important;
    background: #ffffff !important;
    color: #3b0764 !important;
    font-family: "Assistant", sans-serif !important;
    font-size: 12.5px !important;
    font-weight: 800 !important;
    padding: 5px 12px !important;
    border-radius: 11px !important;
    cursor: pointer !important;
    box-shadow: none !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    min-height: 30px !important;
    transition: all 0.14s ease !important;
}
.rl_course_preset_btn:hover {
    background: #f3e8ff !important;
    border-color: #c084fc !important;
}
.rl_course_preset_btn.active {
    background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 55%, #d91b82 100%) !important;
    color: #ffffff !important;
    border-color: transparent !important;
    box-shadow: 0 4px 12px rgba(109, 40, 217, 0.22) !important;
}
.rl_course_topo_banner {
    display: none;
    font-size: 13px;
    font-weight: 600;
    color: #2e1065;
    background: #ffffff;
    border: 1px solid #d8b4fe;
    border-radius: 11px;
    padding: 9px 12px;
    line-height: 1.5;
}

.rl_section_badge {
    display: inline-block;
    font-size: 11.5px;
    font-weight: 800;
    padding: 2px 10px;
    border-radius: 999px;
    background: #f3e8ff;
    color: #5b21b6;
    margin-bottom: 4px;
}
.rl_section_badge.is-pink {
    background: #fce7f3;
    color: #9d174d;
}

/* מודאל צמיד קצב (Pace Band) */
.rl_band_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(18, 7, 33, 0.82);
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
    overflow-y: auto;
}
.rl_band_modal_backdrop.is-open {
    display: flex;
}
.rl_band_modal_card {
    width: 100%;
    max-width: 440px;
    background: #ffffff;
    border-radius: 22px;
    border: 1px solid #d8b4fe;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.36);
    overflow: hidden;
    direction: rtl;
    text-align: right;
    margin: auto;
}
.rl_band_modal_head {
    background: linear-gradient(135deg, #4c1d95 0%, #6d28d9 48%, #d91b82 100%);
    padding: 14px 18px;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.rl_band_modal_head h3 {
    margin: 0;
    font-family: "Rubik", sans-serif;
    font-size: 17px;
    font-weight: 800;
    color: #ffffff !important;
}
.rl_band_modal_head p {
    margin: 2px 0 0;
    font-size: 12px;
    color: #f3e8ff;
}
.rl_band_close_btn {
    width: 30px !important;
    height: 30px !important;
    min-height: 30px !important;
    padding: 0 !important;
    border-radius: 50% !important;
    border: none !important;
    background: rgba(255, 255, 255, 0.18) !important;
    color: #ffffff !important;
    font-size: 14px !important;
    font-weight: 800 !important;
    cursor: pointer !important;
    box-shadow: none !important;
}
.rl_band_close_btn:hover {
    background: rgba(255, 255, 255, 0.32) !important;
}
.rl_band_modal_body {
    padding: 16px 18px 18px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.rl_band_preview_scroll {
    max-height: 355px;
    overflow-y: auto;
    display: flex;
    justify-content: center;
    background: #f8fafc;
    padding: 12px;
    border-radius: 16px;
    border: 1px solid #ede9fe;
}
#printablePaceBandStrip {
    width: 242px;
    background: #ffffff;
    border: 2px dashed #4c1d95;
    border-radius: 12px;
    overflow: hidden;
    text-align: center;
    box-shadow: 0 3px 10px rgba(76, 29, 149, 0.08);
}
.rl_band_strip_hdr {
    background: #4c1d95;
    color: #ffffff;
    padding: 8px 10px;
}
.rl_band_strip_club {
    font-family: "Rubik", sans-serif;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.03em;
}
.rl_band_strip_dist {
    font-family: "Rubik", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    margin-top: 2px;
}
.rl_band_strip_pace {
    font-size: 11px;
    color: #e9d5ff;
    font-weight: 700;
    direction: ltr;
    margin-top: 1px;
}
.rl_band_strip_table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    direction: ltr;
}
.rl_band_strip_table thead tr {
    background: #f3e8ff;
    color: #2e1065;
    font-family: "Rubik", sans-serif;
    font-weight: 700;
    border-bottom: 1px solid #d8b4fe;
}
.rl_band_strip_table th,
.rl_band_strip_table td {
    padding: 4px 8px;
}
.rl_band_strip_table tbody tr {
    border-bottom: 1px solid #f3e8ff;
    font-weight: 600;
    color: #1e1b4b;
}
.rl_band_strip_table tbody tr.is-milestone {
    background: #fdf2f8;
    font-weight: 800;
    color: #831843;
}
.rl_band_strip_ftr {
    background: #faf5ff;
    padding: 4px 6px;
    font-size: 10px;
    font-weight: 700;
    color: #4c1d95;
    border-top: 1px solid #e9d5ff;
    direction: ltr;
}
.rl_band_actions_grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
@media screen and (max-width: 480px) {
    .rl_band_actions_grid {
        grid-template-columns: 1fr;
    }
}
@media print {
    body * {
        visibility: hidden !important;
    }
    #paceBandModal,
    #paceBandModal #printablePaceBandStrip,
    #paceBandModal #printablePaceBandStrip * {
        visibility: visible !important;
    }
    #paceBandModal {
        position: absolute !important;
        inset: 0 !important;
        background: #ffffff !important;
        padding: 0 !important;
        display: block !important;
    }
    .rl_band_modal_card {
        box-shadow: none !important;
        border: none !important;
        max-width: none !important;
    }
    .rl_band_preview_scroll {
        max-height: none !important;
        overflow: visible !important;
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
    }
    #printablePaceBandStrip {
        width: 62mm !important;
        margin: 0 auto !important;
        border: 1.5px dashed #1e1b4b !important;
        box-shadow: none !important;
    }
    .rl_no_print {
        display: none !important;
    }
}

</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="rl_dash_wrap rl_pace_page">
    <header class="rl_dash_title_row">
        <div>
            <div class="rl_dash_title_right">
                <h1 class="rl_dash_h1">⏱️ מחשבון קצב ריצה, ספליטים וצמיד קצב</h1>
                <span class="rl_dash_countdown_pill">כלי עזר לתכנון אימונים ומרוצים</span>
            </div>
            <div class="rl_pace_hero_sub" style="margin-top:4px;">הזן שני נתונים לחישוב השלישי בזמן אמת — כולל הקפות אצטדיון (400 מ׳), Negative Split וצמיד קצב למרוץ</div>
        </div>
        <div class="rl_pace_top_actions">
            <button type="button" id="btnOpenPaceBand" class="rl_pace_act_btn rl_pace_act_band">
                <span>⌚</span><span>צמיד קצב להדפסה / לנייד</span>
            </button>
            <button type="button" id="btnShareWhatsapp" class="rl_pace_act_btn rl_pace_act_wa">
                <span>📲</span><span>שתף קצב בוואטסאפ</span>
            </button>
            <button type="button" id="btnCopyLink" class="rl_pace_act_btn rl_pace_act_copy">
                <span>🔗</span><span id="lblCopyLinkTxt">העתק קישור לחישוב</span>
            </button>
        </div>
    </header>

    <!-- אזור המחשבון האינטראקטיבי -->
    <section class="rl_dash_card" aria-label="מחשבון קצב ריצה אינטראקטיבי">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
            <div class="rl_pace_mode_tabs" role="tablist" aria-label="מה לחשב">
                <button type="button" class="rl_pace_mode_btn active" data-mode="time">חישוב זמן סיום</button>
                <button type="button" class="rl_pace_mode_btn" data-mode="pace">חישוב קצב ומהירות</button>
                <button type="button" class="rl_pace_mode_btn" data-mode="distance">חישוב מרחק</button>
            </div>
            <button type="button" id="resetDefaultBtn" class="rl_dist_chip" style="font-size:12.5px;">איפוס לדוגמה (מרתון 4:09)</button>
        </div>

        <!-- כפתורי מרחקים מהירים -->
        <div class="rl_dist_chips" aria-label="מרחקים נפוצים">
            <button type="button" class="rl_dist_chip" data-km="0.4">400 מ׳</button>
            <button type="button" class="rl_dist_chip" data-km="1">1 ק״מ</button>
            <button type="button" class="rl_dist_chip" data-km="2">2 ק״מ</button>
            <button type="button" class="rl_dist_chip" data-km="3">3 ק״מ</button>
            <button type="button" class="rl_dist_chip" data-km="5">5 ק״מ</button>
            <button type="button" class="rl_dist_chip" data-km="10">10 ק״מ</button>
            <button type="button" class="rl_dist_chip" data-km="15">15 ק״מ</button>
            <button type="button" class="rl_dist_chip" data-km="21.0975">חצי מרתון (21.1)</button>
            <button type="button" class="rl_dist_chip" data-km="30">30 ק״מ</button>
            <button type="button" class="rl_dist_chip active" data-km="42.195">מרתון (42.2)</button>
        </div>

        <div class="rl_course_presets_box">
            <div class="rl_course_presets_row">
                <span class="rl_course_presets_lbl">מסלול / מרוץ יעד בישראל:</span>
                <button type="button" class="rl_course_preset_btn active" data-course="flat">🏁 כביש שטוח (טבריה / ת״א)</button>
                <button type="button" class="rl_course_preset_btn" data-course="jerusalem_full">⛰️ מרתון ירושלים (~720 מ׳ טיפוס)</button>
                <button type="button" class="rl_course_preset_btn" data-course="jerusalem_half">⛰️ חצי מרתון ירושלים (~360 מ׳ טיפוס)</button>
                <button type="button" class="rl_course_preset_btn" data-course="givat_ram">🏟️ אימון אצטדיון גבעת רם</button>
            </div>
            <div id="courseTopographyBanner" class="rl_course_topo_banner"></div>
        </div>

        <div class="rl_calc_inputs_grid">
            <!-- קופסת מרחק -->
            <div id="boxDistance" class="rl_calc_field_box">
                <div class="rl_calc_field_head">
                    <span class="rl_calc_field_label">📏 מרחק</span>
                    <span class="rl_calc_badge" id="badgeDistance">הזנת נתון</span>
                </div>
                <div class="rl_hms_row">
                    <div class="rl_hms_col" style="flex:2;">
                        <input type="number" id="inpDistVal" class="rl_hms_input" min="0.05" max="500" step="0.001" value="42.195">
                        <span class="rl_hms_sub">מרחק</span>
                    </div>
                    <div class="rl_hms_col" style="flex:1.2;">
                        <select id="inpDistUnit" class="rl_hms_input" style="font-size:15px; height:42px;">
                            <option value="km" selected>ק״מ</option>
                            <option value="m">מטרים</option>
                        </select>
                        <span class="rl_hms_sub">יחידה</span>
                    </div>
                </div>
            </div>

            <!-- קופסת זמן -->
            <div id="boxTime" class="rl_calc_field_box is-target">
                <div class="rl_calc_field_head">
                    <span class="rl_calc_field_label">🏁 זמן כולל</span>
                    <span class="rl_calc_badge" id="badgeTime">תוצאה מחושבת</span>
                </div>
                <div class="rl_hms_row">
                    <div class="rl_hms_col">
                        <input type="number" id="inpTimeH" class="rl_hms_input" min="0" max="99" step="1" value="2">
                        <span class="rl_hms_sub">שעות</span>
                    </div>
                    <span class="rl_hms_sep">:</span>
                    <div class="rl_hms_col">
                        <input type="number" id="inpTimeM" class="rl_hms_input" min="0" max="59" step="1" value="55">
                        <span class="rl_hms_sub">דקות</span>
                    </div>
                    <span class="rl_hms_sep">:</span>
                    <div class="rl_hms_col">
                        <input type="number" id="inpTimeS" class="rl_hms_input" min="0" max="59" step="1" value="7">
                        <span class="rl_hms_sub">שניות</span>
                    </div>
                </div>
            </div>

            <!-- קופסת קצב -->
            <div id="boxPace" class="rl_calc_field_box">
                <div class="rl_calc_field_head">
                    <span class="rl_calc_field_label">⚡ קצב ריצה (דק׳/ק״מ)</span>
                    <span class="rl_calc_badge" id="badgePace">הזנת נתון</span>
                </div>
                <div class="rl_hms_row">
                    <div class="rl_hms_col">
                        <input type="number" id="inpPaceM" class="rl_hms_input" min="1" max="25" step="1" value="4">
                        <span class="rl_hms_sub">דקות</span>
                    </div>
                    <span class="rl_hms_sep">:</span>
                    <div class="rl_hms_col">
                        <input type="number" id="inpPaceS" class="rl_hms_input" min="0" max="59" step="1" value="9">
                        <span class="rl_hms_sub">שניות</span>
                    </div>
                </div>
            </div>

            <!-- קופסת מהירות קמ"ש -->
            <div id="boxSpeed" class="rl_calc_field_box">
                <div class="rl_calc_field_head">
                    <span class="rl_calc_field_label">🚀 מהירות (קמ״ש)</span>
                    <span class="rl_calc_badge">מסונכרן לקצב</span>
                </div>
                <div class="rl_hms_row">
                    <div class="rl_hms_col">
                        <input type="number" id="inpSpeedKmh" class="rl_hms_input" min="2" max="35" step="0.1" value="14.46">
                        <span class="rl_hms_sub">ק״מ לשעה (מסילה / כביש)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- סליידר אינטראקטיבי לכוונון מהיר של הקצב -->
        <div class="rl_slider_row">
            <span class="rl_slider_label">כוונון קצב מהיר:</span>
            <input type="range" id="paceRangeSlider" class="rl_pace_slider" min="165" max="480" step="1" value="249">
            <span id="paceSliderReadout" class="rl_slider_val">4:09 / ק״מ</span>
        </div>
    </section>

    <!-- 4 כרטיסי סיכום בולטים -->
    <section class="rl_pace_kpi_grid" aria-label="תוצאות חישוב מרכזיות">
        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">קצב ממוצע לקילומטר</div>
            <div class="rl_kpi_value" dir="ltr"><span id="resPaceStr">4:09</span> <small dir="rtl">דק׳/ק״מ</small></div>
            <div id="resMilePaceSub" class="rl_kpi_sub">קצב למייל: 6:41 דק׳/מייל</div>
        </article>

        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">זמן סיום למרחק שנבחר</div>
            <div class="rl_kpi_value" dir="ltr"><span id="resTotalTimeStr">02:55:07</span></div>
            <div id="resDistanceSub" class="rl_kpi_sub">עבור מרתון (42.195 ק״מ)</div>
        </article>

        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">מהירות ריצה ממוצעת</div>
            <div class="rl_kpi_value" dir="ltr"><span id="resSpeedStr">14.46</span> <small dir="rtl">קמ״ש</small></div>
            <div id="resMeterPerSecSub" class="rl_kpi_sub">4.02 מטרים לשנייה</div>
        </article>

        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">זמני הקפה באצטדיון (400 מ׳)</div>
            <div class="rl_kpi_value" dir="ltr"><span id="resLap400Str">1:39.6</span> <small dir="rtl">להקפה</small></div>
            <div class="rl_track_laps_strip">
                <span class="rl_track_lap_pill">100 מ׳: <strong id="resLap100" class="rl_ltr_num">24.9s</strong></span>
                <span class="rl_track_lap_pill">200 מ׳: <strong id="resLap200" class="rl_ltr_num">49.8s</strong></span>
                <span class="rl_track_lap_pill">800 מ׳: <strong id="resLap800" class="rl_ltr_num">3:19</strong></span>
            </div>
        </article>
    </section>

    <!-- שורת אמצע: טבלת ספליטים למרוץ + אזורי דופק/קצב וחיזוי למרחקים מקבילים -->
    <section class="rl_pace_mid_grid">
        <!-- פירוט ספליטים לפי ק"מ -->
        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 class="rl_card_title">פירוט זמני ביניים (Splits) וחלוקת מאמץ</h2>
                    <p class="rl_card_subtitle">זמן מצטבר לאורך המרחק לפי קצב קבוע או Negative Split</p>
                </div>
            </div>

            <div class="rl_splits_toolbar">
                <div class="rl_mini_pills" id="splitStepGroup" role="group" aria-label="מרווחי ספליט">
                    <button type="button" class="rl_mini_pill active" data-step="1">כל 1 ק״מ</button>
                    <button type="button" class="rl_mini_pill" data-step="5">כל 5 ק״מ</button>
                </div>

                <div class="rl_mini_pills" id="splitStrategyGroup" role="group" aria-label="אסטרטגיית קצב">
                    <button type="button" class="rl_mini_pill active" data-strat="0">קצב אחיד (Even)</button>
                    <button type="button" class="rl_mini_pill" data-strat="-2">נגטיב ספליט (2%-)</button>
                    <button type="button" class="rl_mini_pill" data-strat="2">פוזיטיב (2%+)</button>
                </div>
            </div>

            <div class="rl_table_scroll">
                <table class="rl_pace_table">
                    <thead>
                        <tr>
                            <th>נקודת מרחק</th>
                            <th>קצב מקטע</th>
                            <th>זמן מקטע</th>
                            <th>זמן מצטבר</th>
                        </tr>
                    </thead>
                    <tbody id="splitsTableBody"></tbody>
                </table>
            </div>
        </article>

        <!-- טווחי קצבי אימון משוערים + תוצאות שקולות במרחקים אחרים -->
        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 class="rl_card_title">טווחי קצבי אימון וזמני מרוץ מקבילים</h2>
                    <p class="rl_card_subtitle">הערכה משוערת על בסיס המרחק והזמן שהוזנו במחשבון</p>
                </div>
            </div>

            <div id="trainingZonesStack" class="rl_zone_cards_stack"></div>

            <div style="margin-top:16px; border-top:1px solid #f3e8ff; padding-top:12px;">
                <div style="font-family:'Rubik',sans-serif; font-size:14px; font-weight:800; color:#2e1065;">זמני יעד שקולים משוערים למרחקים נוספים (חיזוי Riegel):</div>
                <div id="equivRacesGrid" class="rl_equiv_grid"></div>
            </div>
        </article>
    </section>

    <!-- טבלת קצבים וזמני סיום מלאה לכל המרחקים -->
    <section class="rl_dash_card rl_ref_chart_card" aria-label="טבלת קצבי ריצה וזמני סיום">
        <div class="rl_ref_controls">
            <div>
                <h2 class="rl_card_title">טבלת קצבי ריצה, מהירויות וזמני סיום</h2>
                <p class="rl_card_subtitle">לחץ על כל שורה בטבלה כדי לטעון את הקצב שלה ישירות למחשבון למעלה (השורה הקרובה לקצב שלך מודגשת)</p>
            </div>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <label for="refTableStepSel" style="font-size:13px; font-weight:700; color:#475569;">מרווח קצבים בטבלה:</label>
                <select id="refTableStepSel" class="rl_dash_select rl_dash_select_compact">
                    <option value="5">כל 5 שניות</option>
                    <option value="10" selected>כל 10 שניות</option>
                    <option value="15">כל 15 שניות</option>
                </select>
            </div>
        </div>

        <div class="rl_table_scroll" style="max-height:540px;">
            <table class="rl_pace_table" id="referencePaceTable">
                <thead>
                    <tr>
                        <th>קצב (דק׳/ק״מ)</th>
                        <th>מהירות (קמ״ש)</th>
                        <th>400 מ׳</th>
                        <th>1,000 מ׳</th>
                        <th>5 ק״מ</th>
                        <th>10 ק״מ</th>
                        <th>15 ק״מ</th>
                        <th>חצי מרתון (21.1)</th>
                        <th>30 ק״מ</th>
                        <th>מרתון (42.2)</th>
                    </tr>
                </thead>
                <tbody id="referencePaceBody"></tbody>
            </table>
        </div>
    </section>

    <!-- טבלת יעדי מרוץ פופולריים (Sub-3, חצי מרתון, 10K, 5K) -->
    <section class="rl_dash_card rl_ref_chart_card" aria-label="טבלת יעדי מרוץ פופולריים">
        <div style="margin-bottom:12px;">
            <span class="rl_section_badge is-pink">טבלת יעדים מהירה</span>
            <h2 class="rl_card_title">איזה קצב צריך למרתון Sub-3, חצי מרתון או 10 ק״מ? (טבלת קצבי מטרה)</h2>
            <p class="rl_card_subtitle" style="margin-bottom:0;">לחץ על כל שורת יעד בטבלה כדי לטעון את המרחק והקצב שלה ישירות למחשבון ולצמיד הקצב למעלה:</p>
        </div>
        <div class="rl_table_scroll" style="max-height:460px;">
            <table class="rl_pace_table">
                <thead>
                    <tr>
                        <th>יעד מרוץ פופולרי</th>
                        <th>מרחק</th>
                        <th>זמן סיום</th>
                        <th>קצב נדרש</th>
                        <th>קמ״ש</th>
                        <th>400 מ׳</th>
                        <th>טעינה</th>
                    </tr>
                </thead>
                <tbody id="popularGoalsTbody"></tbody>
            </table>
        </div>
    </section>

    <!-- טבלת המרת מהירות מסילה (קמ"ש) לקצב ריצה (דק'/ק"מ) -->
    <section class="rl_dash_card rl_ref_chart_card" aria-label="טבלת המרת מהירות מסילה לקצב ריצה">
        <div style="margin-bottom:12px;">
            <span class="rl_section_badge">המרת מהירות הליכון / מסילה</span>
            <h2 class="rl_card_title">טבלת המרת מהירות מסילה (קמ״ש) לקצב ריצה (דק׳/ק״מ)</h2>
            <p class="rl_card_subtitle" style="margin-bottom:0;">רצים בחדר כושר ותוהים איזה קצב זה 12 קמ״ש או 14 קמ״ש? לחצו על כל שורה כדי לטעון את המהירות למחשבון:</p>
        </div>
        <div class="rl_table_scroll" style="max-height:520px;">
            <table class="rl_pace_table">
                <thead>
                    <tr>
                        <th>מהירות מסילה</th>
                        <th>קצב (/ק״מ)</th>
                        <th>5 ק״מ</th>
                        <th>10 ק״מ</th>
                        <th>חצי מרתון</th>
                        <th>מרתון</th>
                    </tr>
                </thead>
                <tbody id="treadmillTbody"></tbody>
            </table>
        </div>
    </section>
</main>

<!-- מודאל צמיד קצב למרוץ (Pace Band להדפסה או לשמירה כתמונת PNG בנייד) -->
<div id="paceBandModal" class="rl_band_modal_backdrop">
    <div class="rl_band_modal_card" onclick="event.stopPropagation();">
        <div class="rl_band_modal_head rl_no_print">
            <div>
                <h3>⌚ צמיד קצב למרוץ (Pace Band)</h3>
                <p>להדפסה וענידה על היד או לשמירה כתמונה בנייד</p>
            </div>
            <button type="button" id="btnClosePaceBand" class="rl_band_close_btn" title="סגור">✕</button>
        </div>
        <div class="rl_band_modal_body">
            <div class="rl_no_print" style="display:flex; align-items:center; justify-content:center; gap:8px; flex-wrap:wrap;">
                <span style="font-size:12.5px; font-weight:800; color:#475569;">פירוט בצמיד:</span>
                <div class="rl_mini_pills" id="bandStepPills">
                    <button type="button" class="rl_mini_pill active" data-bstep="5">כל 5 ק״מ (קומפקטי)</button>
                    <button type="button" class="rl_mini_pill" data-bstep="1">כל 1 ק״מ (מלא)</button>
                </div>
            </div>

            <div class="rl_band_preview_scroll">
                <div id="printablePaceBandStrip">
                    <div class="rl_band_strip_hdr">
                        <div class="rl_band_strip_club">CAPITAL RUNNERS • רצי הבירה</div>
                        <div id="bandHeaderDist" class="rl_band_strip_dist">מרתון (42.195 ק״מ) • 02:55:07</div>
                        <div id="bandHeaderPace" class="rl_band_strip_pace">4:09 /km • Even Split</div>
                    </div>
                    <table class="rl_band_strip_table">
                        <thead>
                            <tr>
                                <th style="text-align:left;">KM</th>
                                <th style="text-align:center;">Pace</th>
                                <th style="text-align:right;">Elapsed</th>
                            </tr>
                        </thead>
                        <tbody id="bandSplitsBody"></tbody>
                    </table>
                    <div class="rl_band_strip_ftr">cp-runners.com/pace.html</div>
                </div>
            </div>

            <div class="rl_band_actions_grid rl_no_print">
                <button type="button" id="btnDownloadBandPng" class="rl_pace_act_btn rl_pace_act_band" style="width:100%; padding:10px 14px !important;">
                    <span>📱</span><span>שמור כתמונה לנייד (PNG)</span>
                </button>
                <button type="button" id="btnPrintBand" class="rl_pace_act_btn rl_pace_act_copy" style="width:100%; padding:10px 14px !important; background:#f3e8ff !important;">
                    <span>🖨️</span><span>הדפס צמיד ליד</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
var gPaceCalc = {
    mode: 'time',       // 'time' | 'pace' | 'distance'
    course: 'flat',     // 'flat' | 'jerusalem_full' | 'jerusalem_half' | 'givat_ram'
    bandStepKm: 5,      // 5 | 1
    splitStepKm: 1,     // 1 | 5
    splitStratPct: 0,   // 0 | -2 | 2
    refStepSec: 10
};

var POPULAR_GOALS = [
    { he: 'מרתון מתחת ל-3 שעות (Sub-3 בטוח)', distHe: '42.195 ק״מ', d: 42.195, p: 255, time: '02:59:20', pace: '4:15', kmh: '14.12', lap: '1:42', hi: true },
    { he: 'מרתון ב-3:15 שעות', distHe: '42.195 ק״מ', d: 42.195, p: 277, time: '03:15:00', pace: '4:37', kmh: '12.98', lap: '1:51' },
    { he: 'מרתון ב-3:30 שעות', distHe: '42.195 ק״מ', d: 42.195, p: 299, time: '03:30:00', pace: '4:59', kmh: '12.06', lap: '1:59' },
    { he: 'מרתון ב-4:00 שעות', distHe: '42.195 ק״מ', d: 42.195, p: 341, time: '04:00:00', pace: '5:41', kmh: '10.55', lap: '2:16' },
    { he: 'חצי מרתון ב-1:30 שעות', distHe: '21.1 ק״מ', d: 21.0975, p: 256, time: '01:30:00', pace: '4:16', kmh: '14.06', lap: '1:42', hi: true },
    { he: 'חצי מרתון ב-1:45 שעות', distHe: '21.1 ק״מ', d: 21.0975, p: 299, time: '01:45:00', pace: '4:59', kmh: '12.06', lap: '1:59' },
    { he: 'חצי מרתון ב-2:00 שעות', distHe: '21.1 ק״מ', d: 21.0975, p: 341, time: '02:00:00', pace: '5:41', kmh: '10.55', lap: '2:16' },
    { he: '10 ק״מ ב-40 דקות', distHe: '10 ק״מ', d: 10, p: 240, time: '40:00', pace: '4:00', kmh: '15.00', lap: '1:36', hi: true },
    { he: '10 ק״מ ב-45 דקות', distHe: '10 ק״מ', d: 10, p: 270, time: '45:00', pace: '4:30', kmh: '13.33', lap: '1:48' },
    { he: '10 ק״מ ב-50 דקות', distHe: '10 ק״מ', d: 10, p: 300, time: '50:00', pace: '5:00', kmh: '12.00', lap: '2:00' },
    { he: '5 ק״מ ב-20 דקות', distHe: '5 ק״מ', d: 5, p: 240, time: '20:00', pace: '4:00', kmh: '15.00', lap: '1:36' },
    { he: '5 ק״מ ב-25 דקות', distHe: '5 ק״מ', d: 5, p: 300, time: '25:00', pace: '5:00', kmh: '12.00', lap: '2:00' }
];

var TREADMILL_SPEEDS = [8.0, 9.0, 10.0, 10.5, 11.0, 11.5, 12.0, 12.5, 13.0, 13.5, 14.0, 14.5, 15.0, 16.0, 17.0, 18.0];

function pad2(n) {
    n = Math.max(0, Math.floor(n));
    return (n < 10 ? '0' : '') + n;
}

function formatPaceMMSS(secPerKm) {
    if (!isFinite(secPerKm) || secPerKm <= 0) return '--:--';
    var rounded = Math.round(secPerKm);
    var m = Math.floor(rounded / 60);
    var s = rounded % 60;
    return m + ':' + pad2(s);
}

function formatDurationHMS(totalSec, forceHours) {
    if (!isFinite(totalSec) || totalSec <= 0) return '00:00';
    var rounded = Math.round(totalSec);
    var h = Math.floor(rounded / 3600);
    var m = Math.floor((rounded % 3600) / 60);
    var s = rounded % 60;
    if (h > 0 || forceHours) {
        return pad2(h) + ':' + pad2(m) + ':' + pad2(s);
    }
    return pad2(m) + ':' + pad2(s);
}

function formatLapShort(sec) {
    if (!isFinite(sec) || sec <= 0) return '--';
    if (sec < 60) {
        return sec.toFixed(1) + 's';
    }
    var m = Math.floor(sec / 60);
    var rem = sec - (m * 60);
    var sTxt = rem < 9.95 ? ('0' + rem.toFixed(1)) : rem.toFixed(1);
    return m + ':' + sTxt.replace(/\.0$/, '');
}

function getDistanceKmFromInputs() {
    var raw = parseFloat($('#inpDistVal').val());
    if (!isFinite(raw) || raw <= 0) return 0;
    var unit = $('#inpDistUnit').val();
    return unit === 'm' ? (raw / 1000.0) : raw;
}

function setDistanceInputsFromKm(km) {
    var unit = $('#inpDistUnit').val();
    if (unit === 'm') {
        $('#inpDistVal').val(Math.round(km * 1000));
    } else {
        var rounded = Math.round(km * 1000) / 1000;
        $('#inpDistVal').val(rounded);
    }
}

function getTotalTimeSecFromInputs() {
    var h = parseInt($('#inpTimeH').val(), 10) || 0;
    var m = parseInt($('#inpTimeM').val(), 10) || 0;
    var s = parseInt($('#inpTimeS').val(), 10) || 0;
    return Math.max(0, (h * 3600) + (m * 60) + s);
}

function setTotalTimeInputsFromSec(totalSec) {
    totalSec = Math.max(0, Math.round(totalSec));
    var h = Math.floor(totalSec / 3600);
    var m = Math.floor((totalSec % 3600) / 60);
    var s = totalSec % 60;
    $('#inpTimeH').val(h);
    $('#inpTimeM').val(m);
    $('#inpTimeS').val(s);
}

function getPaceSecFromInputs() {
    var m = parseInt($('#inpPaceM').val(), 10) || 0;
    var s = parseInt($('#inpPaceS').val(), 10) || 0;
    return Math.max(0, (m * 60) + s);
}

function setPaceInputsFromSec(paceSec) {
    paceSec = Math.max(1, Math.round(paceSec));
    var m = Math.floor(paceSec / 60);
    var s = paceSec % 60;
    $('#inpPaceM').val(m);
    $('#inpPaceS').val(s);
}

function describeDistanceHeb(km) {
    if (Math.abs(km - 42.195) < 0.05) return 'מרתון (42.195 ק״מ)';
    if (Math.abs(km - 21.0975) < 0.05) return 'חצי מרתון (21.1 ק״מ)';
    if (km < 1) return Math.round(km * 1000) + ' מטרים';
    return (Math.round(km * 1000) / 1000) + ' ק״מ';
}

function syncDistanceChips(km) {
    $('.rl_dist_chip[data-km]').each(function () {
        var cKm = parseFloat($(this).attr('data-km'));
        var match = Math.abs(cKm - km) < 0.015;
        $(this).toggleClass('active', match);
    });
}

function updateModeUI() {
    var m = gPaceCalc.mode;
    $('.rl_pace_mode_btn').each(function () {
        $(this).toggleClass('active', $(this).attr('data-mode') === m);
    });

    $('#boxTime').toggleClass('is-target', m === 'time');
    $('#boxPace').toggleClass('is-target', m === 'pace');
    $('#boxDistance').toggleClass('is-target', m === 'distance');

    $('#badgeTime').text(m === 'time' ? 'תוצאה מחושבת' : 'הזנת נתון');
    $('#badgePace').text(m === 'pace' ? 'תוצאה מחושבת' : 'הזנת נתון');
    $('#badgeDistance').text(m === 'distance' ? 'תוצאה מחושבת' : 'הזנת נתון');
}

function recalculateAll(sourceField) {
    var distKm = getDistanceKmFromInputs();
    var timeSec = getTotalTimeSecFromInputs();
    var paceSec = getPaceSecFromInputs();

    if (sourceField === 'speed') {
        var sp = parseFloat($('#inpSpeedKmh').val());
        if (isFinite(sp) && sp > 0) {
            paceSec = 3600.0 / sp;
            setPaceInputsFromSec(paceSec);
        }
    }

    if (sourceField === 'slider') {
        paceSec = parseInt($('#paceRangeSlider').val(), 10) || 249;
        setPaceInputsFromSec(paceSec);
        if (gPaceCalc.mode === 'pace') {
            gPaceCalc.mode = 'time';
            updateModeUI();
        }
    }

    if (gPaceCalc.mode === 'time') {
        if (distKm > 0 && paceSec > 0) {
            timeSec = distKm * paceSec;
            setTotalTimeInputsFromSec(timeSec);
        }
    } else if (gPaceCalc.mode === 'pace') {
        if (distKm > 0 && timeSec > 0) {
            paceSec = timeSec / distKm;
            if (sourceField !== 'pace') {
                setPaceInputsFromSec(paceSec);
            }
        }
    } else if (gPaceCalc.mode === 'distance') {
        if (timeSec > 0 && paceSec > 0) {
            distKm = timeSec / paceSec;
            if (sourceField !== 'distance') {
                setDistanceInputsFromKm(distKm);
            }
        }
    }

    if (paceSec <= 0 || distKm <= 0) return;

    var speedKmh = 3600.0 / paceSec;
    if (sourceField !== 'speed') {
        $('#inpSpeedKmh').val(speedKmh.toFixed(2));
    }

    var clampedSlider = Math.min(480, Math.max(165, Math.round(paceSec)));
    $('#paceRangeSlider').val(clampedSlider);
    $('#paceSliderReadout').text(formatPaceMMSS(paceSec) + ' / ק״מ');

    syncDistanceChips(distKm);

    // עדכון 4 כרטיסי KPI
    $('#resPaceStr').text(formatPaceMMSS(paceSec));
    $('#resMilePaceSub').text('קצב למייל: ' + formatPaceMMSS(paceSec * 1.60934) + ' דק׳/מייל');
    $('#resTotalTimeStr').text(formatDurationHMS(timeSec, distKm >= 15));
    $('#resDistanceSub').text('עבור ' + describeDistanceHeb(distKm));
    $('#resSpeedStr').text(speedKmh.toFixed(2));
    $('#resMeterPerSecSub').text((1000.0 / paceSec).toFixed(2) + ' מטרים לשנייה');

    var lap400 = paceSec * 0.4;
    $('#resLap400Str').text(formatLapShort(lap400));
    $('#resLap100').text((paceSec * 0.1).toFixed(1) + 's');
    $('#resLap200').text((paceSec * 0.2).toFixed(1) + 's');
    $('#resLap800').text(formatPaceMMSS(paceSec * 0.8));

    renderSplitsTable(distKm, paceSec);
    renderZonesAndEquivalents(distKm, timeSec, paceSec);
    renderReferenceTable(paceSec);
    updateCourseTopographyBanner(distKm, timeSec, paceSec);
}

function renderSplitsTable(distKm, basePaceSec) {
    var $tbody = $('#splitsTableBody').empty();
    var step = gPaceCalc.splitStepKm;
    if (distKm <= 5 && step > 1) {
        step = 1;
    }

    var points = [];
    for (var km = step; km < distKm - 0.005; km += step) {
        points.push(km);
    }
    points.push(distKm);

    var stratDelta = (gPaceCalc.splitStratPct || 0) / 100.0; // -0.02 => מהיר יותר בחצי שני
    var totalElapsed = 0;
    var prevKm = 0;

    for (var i = 0; i < points.length; i++) {
        var curKm = points[i];
        var segDist = curKm - prevKm;
        var midProgress = ((prevKm + curKm) / 2.0) / Math.max(0.1, distKm); // 0..1
        // שיפוע ליניארי ששומר על אותו ממוצע בדיוק: (0.5 - midProgress) * (-2 * stratDelta)
        var factor = 1 + ((midProgress - 0.5) * 2 * stratDelta);
        var segPace = basePaceSec * factor;
        var segTime = segDist * segPace;
        totalElapsed += segTime;

        var isFinish = (i === points.length - 1);
        var labelTxt = isFinish && Math.abs(curKm - Math.round(curKm)) > 0.01
            ? (describeDistanceHeb(curKm) + ' (סיום)')
            : (Math.round(curKm * 100) / 100 + ' ק״מ' + (isFinish ? ' (סיום)' : ''));

        var $tr = $('<tr></tr>').toggleClass('is-highlighted', isFinish);
        $tr.append($('<td></td>').text(labelTxt));
        $tr.append($('<td></td>').html('<span class="rl_ltr_num">' + formatPaceMMSS(segPace) + '</span>'));
        $tr.append($('<td></td>').html('<span class="rl_ltr_num">' + formatDurationHMS(segTime, false) + '</span>'));
        $tr.append($('<td></td>').html('<strong class="rl_ltr_num">' + formatDurationHMS(totalElapsed, distKm >= 15) + '</strong>'));
        $tbody.append($tr);

        prevKm = curKm;
    }
}

function renderZonesAndEquivalents(distKm, timeSec, paceSec) {
    // חישוב קצב ייחוס של 10K לפי נוסחת Riegel: T2 = T1 * (D2 / D1)^1.06
    var refDist = Math.max(1.0, Math.min(42.195, distKm));
    var refTime = refDist * paceSec;
    var pred10kTime = refTime * Math.pow(10.0 / refDist, 1.06);
    var p10k = pred10kTime / 10.0;

    var zones = [
        {
            name: 'ריצה קלה / התאוששות (Easy)',
            desc: 'בניית בסיס אירובי ונפח שבועי נינוח',
            from: p10k * 1.22,
            to: p10k * 1.34,
            color: '#a855f7'
        },
        {
            name: 'קצב מרתון משוער (Marathon Pace)',
            desc: 'ריצות קצב ממושכות ואימוני סימולציה',
            from: p10k * 1.075,
            to: p10k * 1.11,
            color: '#7c3aed'
        },
        {
            name: 'קצב סף / טמפו (Threshold)',
            desc: 'שיפור סף חומצת חלב (ריצות טמפו 20–40 דק׳)',
            from: p10k * 1.015,
            to: p10k * 1.045,
            color: '#d91b82'
        },
        {
            name: 'אינטרוולים / צח״מ (VO2max)',
            desc: 'חזרות אצטדיון של 800–1,200 מ׳ (קצב 3K–5K)',
            from: p10k * 0.94,
            to: p10k * 0.975,
            color: '#be185d'
        },
        {
            name: 'מהירות ומתגברות (Repetitions)',
            desc: 'חזרות קצרות 200–400 מ׳ לשיפור יעילות וכלכלת ריצה',
            from: p10k * 0.87,
            to: p10k * 0.91,
            color: '#831843'
        }
    ];

    var $zStack = $('#trainingZonesStack').empty();
    $.each(zones, function (_, z) {
        $zStack.append(
            '<div class="rl_train_zone_row" style="border-right-color:' + z.color + ';">' +
                '<div class="rl_tz_info"><strong>' + z.name + '</strong><span>' + z.desc + '</span></div>' +
                '<div class="rl_tz_pace">' + formatPaceMMSS(z.from) + ' – ' + formatPaceMMSS(z.to) + '</div>' +
            '</div>'
        );
    });

    var targets = [
        { label: '5 ק״מ', km: 5 },
        { label: '10 ק״מ', km: 10 },
        { label: '15 ק״מ', km: 15 },
        { label: 'חצי מרתון', km: 21.0975 },
        { label: 'מרתון', km: 42.195 }
    ];

    var $eq = $('#equivRacesGrid').empty();
    $.each(targets, function (_, t) {
        var eqTime = refTime * Math.pow(t.km / refDist, 1.06);
        var eqPace = eqTime / t.km;
        $eq.append(
            '<div class="rl_equiv_box">' +
                '<div class="rl_equiv_dist">' + t.label + '</div>' +
                '<div class="rl_equiv_time">' + formatDurationHMS(eqTime, t.km >= 15) + '</div>' +
                '<div class="rl_equiv_pace">' + formatPaceMMSS(eqPace) + ' / ק״מ</div>' +
            '</div>'
        );
    });
}

function renderReferenceTable(currentPaceSec) {
    var step = gPaceCalc.refStepSec || 10;
    var $tbody = $('#referencePaceBody').empty();

    var minP = 180; // 3:00
    var maxP = 450; // 7:30
    var closestP = minP;
    var bestDiff = 99999;

    for (var p = minP; p <= maxP; p += step) {
        var diff = Math.abs(p - currentPaceSec);
        if (diff < bestDiff) {
            bestDiff = diff;
            closestP = p;
        }
    }

    for (var pace = minP; pace <= maxP; pace += step) {
        var kmh = (3600.0 / pace).toFixed(2);
        var isNear = (pace === closestP && bestDiff <= step);

        var $tr = $('<tr class="rl_clickable_row"></tr>')
            .attr('data-pace-sec', pace)
            .toggleClass('is-highlighted', isNear);

        $tr.append('<td><strong class="rl_ltr_num">' + formatPaceMMSS(pace) + '</strong></td>');
        $tr.append('<td><span class="rl_ltr_num">' + kmh + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatLapShort(pace * 0.4) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatPaceMMSS(pace) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pace * 5, false) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pace * 10, pace * 10 >= 3600) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pace * 15, true) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pace * 21.0975, true) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pace * 30, true) + '</span></td>');
        $tr.append('<td><strong class="rl_ltr_num">' + formatDurationHMS(pace * 42.195, true) + '</strong></td>');

        $tbody.append($tr);
    }
}


function updateCourseTopographyBanner(distKm, timeSec, paceSec) {
    $('.rl_course_preset_btn').each(function () {
        $(this).toggleClass('active', $(this).attr('data-course') === gPaceCalc.course);
    });
    var $banner = $('#courseTopographyBanner');
    if (gPaceCalc.course === 'flat') {
        $banner.hide();
        return;
    }
    if (gPaceCalc.course === 'jerusalem_full') {
        var jlmTime = timeSec * 1.055;
        var flatEqTime = timeSec / 1.055;
        var jlmPace = paceSec * 1.055;
        $banner.html(
            '⛰️ <strong>התאמת עליות למרתון ירושלים (~720 מ׳ טיפוס מצטבר):</strong> כושר של <strong>' +
            formatPaceMMSS(paceSec) + ' דק׳/ק״מ</strong> במרתון שטוח (טבריה/ת״א) מתורגם בירושלים לזמן משוער של <strong>' +
            formatDurationHMS(jlmTime, true) + '</strong> (קצב ממוצע ~' + formatPaceMMSS(jlmPace) + '). הפוך: יעד של <strong>' +
            formatDurationHMS(timeSec, true) + '</strong> בירושלים שקול לכושר של ~<strong>' + formatDurationHMS(flatEqTime, true) + '</strong> במרתון שטוח!'
        ).show();
    } else if (gPaceCalc.course === 'jerusalem_half') {
        var jlmHalfTime = timeSec * 1.045;
        var flatHalfEq = timeSec / 1.045;
        $banner.html(
            '⛰️ <strong>התאמת עליות לחצי מרתון ירושלים (~360 מ׳ טיפוס):</strong> כושר כביש שטוח של <strong>' +
            formatPaceMMSS(paceSec) + ' דק׳/ק״מ</strong> שווה בירושלים לכ-<strong>' +
            formatDurationHMS(jlmHalfTime, true) + '</strong> (ויעד של <strong>' +
            formatDurationHMS(timeSec, true) + '</strong> בירושלים שקול לכ-<strong>' + formatDurationHMS(flatHalfEq, true) + '</strong> בחצי מרתון שטוח).'
        ).show();
    } else if (gPaceCalc.course === 'givat_ram') {
        $banner.html(
            '🏟️ <strong>מצב מסלול אצטדיון גבעת רם (הקפת 400 מ׳):</strong> יעד של <strong>' +
            formatLapShort(paceSec * 0.4) + '</strong> לכל הקפה • מעבר 200 מ׳: <strong>' +
            (paceSec * 0.2).toFixed(1) + ' שנ׳</strong> • חזרת 1,000 מ׳: <strong>' + formatPaceMMSS(paceSec) + '</strong>.'
        ).show();
    }
}

function renderPopularAndTreadmillTables() {
    var $pop = $('#popularGoalsTbody').empty();
    $.each(POPULAR_GOALS, function (_, g) {
        var hiStyle = g.hi ? ' style="color:#be185d; font-weight:800;"' : '';
        var $tr = $('<tr class="rl_clickable_row"></tr>')
            .attr('data-load-dist', g.d)
            .attr('data-load-pace', g.p);
        $tr.append('<td><strong>' + g.he + '</strong></td>');
        $tr.append('<td>' + g.distHe + '</td>');
        $tr.append('<td><span class="rl_ltr_num"' + hiStyle + '>' + g.time + '</span></td>');
        $tr.append('<td><strong class="rl_ltr_num">' + g.pace + '</strong></td>');
        $tr.append('<td><span class="rl_ltr_num">' + g.kmh + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + g.lap + '</span></td>');
        $tr.append('<td><span style="font-size:12px; font-weight:800; color:#6d28d9; text-decoration:underline;">טען יעד ←</span></td>');
        $pop.append($tr);
    });

    var $tm = $('#treadmillTbody').empty();
    $.each(TREADMILL_SPEEDS, function (_, sp) {
        var pSec = 3600.0 / sp;
        var $tr = $('<tr class="rl_clickable_row"></tr>').attr('data-load-pace', Math.round(pSec));
        $tr.append('<td><strong class="rl_ltr_num">' + sp.toFixed(1) + ' קמ״ש</strong></td>');
        $tr.append('<td><strong class="rl_ltr_num">' + formatPaceMMSS(pSec) + '</strong></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pSec * 5, false) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pSec * 10, pSec * 10 >= 3600) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pSec * 21.0975, true) + '</span></td>');
        $tr.append('<td><span class="rl_ltr_num">' + formatDurationHMS(pSec * 42.195, true) + '</span></td>');
        $tm.append($tr);
    });
}

function buildPublicShareUrl() {
    // מייצר קישור ציבורי ל-pace.html באתר הראשי כך שגם חברים שאינם מחוברים ליומן יוכלו לפתוח את החישוב המדויק
    var dist = getDistanceKmFromInputs();
    var pace = Math.round(getPaceSecFromInputs());
    var origin = window.location.origin || 'https://cp-runners.com';
    var basePath = window.location.pathname.replace(/\/runlog\/[^\/]*$/, '/pace.html');
    if (basePath.indexOf('pace.html') === -1) {
        basePath = '/pace.html';
    }
    var url = origin + basePath + '?dist=' + encodeURIComponent(dist) + '&pace=' + encodeURIComponent(pace);
    if (gPaceCalc.course && gPaceCalc.course !== 'flat') {
        url += '&course=' + encodeURIComponent(gPaceCalc.course);
    }
    if (gPaceCalc.splitStratPct) {
        url += '&strat=' + encodeURIComponent(gPaceCalc.splitStratPct);
    }
    return url;
}

function computeBandSplits(distKm, basePaceSec, stepKm) {
    var step = (distKm <= 5) ? 1 : stepKm;
    var pts = [], halfAdded = false;
    for (var km = step; km < distKm - 0.05; km += step) {
        if (distKm > 22 && !halfAdded && km > 21.0975) {
            pts.push({ km: 21.0975, label: 'Half (21.1)' });
            halfAdded = true;
        }
        pts.push({ km: km, label: String(Math.round(km)) + 'K' });
    }
    if (distKm > 22 && !halfAdded && Math.abs(distKm - 42.195) < 0.2) {
        pts.push({ km: 21.0975, label: 'Half (21.1)' });
    }
    var endLbl = Math.abs(distKm - 42.195) < 0.05
        ? '42.2K 🏁'
        : (Math.abs(distKm - 21.0975) < 0.05 ? '21.1K 🏁' : ((Math.round(distKm * 100) / 100) + 'K 🏁'));
    pts.push({ km: distKm, label: endLbl });

    var stratDelta = (gPaceCalc.splitStratPct || 0) / 100.0;
    var elapsed = 0, prevKm = 0, rows = [];
    for (var i = 0; i < pts.length; i++) {
        var curKm = pts[i].km;
        var segDist = curKm - prevKm;
        var mid = ((prevKm + curKm) / 2.0) / Math.max(0.1, distKm);
        var segPace = basePaceSec * (1 + ((mid - 0.5) * 2 * stratDelta));
        elapsed += segDist * segPace;
        rows.push({
            label: pts[i].label,
            pace: formatPaceMMSS(segPace),
            elapsed: formatDurationHMS(elapsed, distKm >= 15),
            isMilestone: pts[i].label.indexOf('Half') !== -1 || pts[i].label.indexOf('🏁') !== -1
        });
        prevKm = curKm;
    }
    return rows;
}

function renderPaceBandModal() {
    var distKm = getDistanceKmFromInputs(), paceSec = getPaceSecFromInputs();
    if (distKm <= 0 || paceSec <= 0) return;
    var timeSec = distKm * paceSec;
    var stratName = gPaceCalc.splitStratPct < 0 ? 'Negative Split (-2%)' : (gPaceCalc.splitStratPct > 0 ? 'Positive (+2%)' : 'Even Split');
    $('#bandHeaderDist').text(describeDistanceHeb(distKm) + ' • ' + formatDurationHMS(timeSec, distKm >= 15));
    $('#bandHeaderPace').text(formatPaceMMSS(paceSec) + ' /km • ' + stratName);

    var rows = computeBandSplits(distKm, paceSec, gPaceCalc.bandStepKm);
    var $tbody = $('#bandSplitsBody').empty();
    $.each(rows, function (_, r) {
        var $tr = $('<tr></tr>').toggleClass('is-milestone', !!r.isMilestone);
        $tr.append('<td style="text-align:left;">' + r.label + '</td>');
        $tr.append('<td style="text-align:center;">' + r.pace + '</td>');
        $tr.append('<td style="text-align:right; font-weight:800;">' + r.elapsed + '</td>');
        $tbody.append($tr);
    });
}

function downloadPaceBandPng() {
    var distKm = getDistanceKmFromInputs(), paceSec = getPaceSecFromInputs();
    if (distKm <= 0 || paceSec <= 0) return;
    var rows = computeBandSplits(distKm, paceSec, gPaceCalc.bandStepKm);
    var timeStr = formatDurationHMS(distKm * paceSec, distKm >= 15);
    var stratName = gPaceCalc.splitStratPct < 0 ? 'Negative Split (-2%)' : (gPaceCalc.splitStratPct > 0 ? 'Positive (+2%)' : 'Even Split');

    var width = 720, rowH = 38, headerH = 175, footerH = 58;
    var height = headerH + 42 + (rows.length * rowH) + footerH;
    var canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    var ctx = canvas.getContext('2d');

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, width, height);

    var grad = ctx.createLinearGradient(0, 0, width, headerH);
    grad.addColorStop(0, '#4C1D95');
    grad.addColorStop(0.5, '#6D28D9');
    grad.addColorStop(1, '#D91B82');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, width, headerH);

    ctx.fillStyle = '#E9D5FF';
    ctx.font = 'bold 20px Rubik, Assistant, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('CAPITAL RUNNERS JERUSALEM • מועדון רצי הבירה', width / 2, 44);

    ctx.fillStyle = '#ffffff';
    ctx.font = '900 40px Rubik, Assistant, sans-serif';
    ctx.fillText(describeDistanceHeb(distKm) + '  |  ' + timeStr, width / 2, 102);

    ctx.fillStyle = '#FCE7F3';
    ctx.font = 'bold 24px Rubik, Assistant, sans-serif';
    ctx.fillText('Target Pace: ' + formatPaceMMSS(paceSec) + ' /km  •  ' + stratName, width / 2, 145);

    var y = headerH;
    ctx.fillStyle = '#F3E8FF';
    ctx.fillRect(0, y, width, 42);
    ctx.fillStyle = '#3B0764';
    ctx.font = 'bold 21px Rubik, sans-serif';
    ctx.textAlign = 'left';   ctx.fillText('SPLIT (KM)', 44, y + 28);
    ctx.textAlign = 'center'; ctx.fillText('PACE (/KM)', width / 2, y + 28);
    ctx.textAlign = 'right';  ctx.fillText('ELAPSED TIME', width - 44, y + 28);
    y += 42;

    $.each(rows, function (idx, r) {
        ctx.fillStyle = r.isMilestone ? '#FDF2F8' : (idx % 2 === 0 ? '#FFFFFF' : '#FAF8FF');
        ctx.fillRect(0, y, width, rowH);
        ctx.strokeStyle = '#EDE9FE';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(0, y + rowH);
        ctx.lineTo(width, y + rowH);
        ctx.stroke();

        ctx.fillStyle = r.isMilestone ? '#9D174D' : '#1E1B4B';
        ctx.font = (r.isMilestone ? 'bold ' : '600 ') + '21px Rubik, sans-serif';
        ctx.textAlign = 'left';   ctx.fillText(r.label, 44, y + 26);
        ctx.textAlign = 'center'; ctx.fillText(r.pace, width / 2, y + 26);
        ctx.textAlign = 'right';  ctx.font = 'bold 22px Rubik, sans-serif';
        ctx.fillText(r.elapsed, width - 44, y + 26);
        y += rowH;
    });

    ctx.fillStyle = '#1A0B2E';
    ctx.fillRect(0, y, width, footerH);
    ctx.fillStyle = '#E9D5FF';
    ctx.font = 'bold 19px Rubik, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('cp-runners.com/pace.html  •  Run Together, Conquer Every Goal', width / 2, y + 36);

    var link = document.createElement('a');
    link.download = 'capital-runners-pace-band-' + Math.round(distKm) + 'k.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
}

$(document).ready(function () {
    // תמיכה בטעינת פרמטרים מ-URL במידה שהגיעו מקישור משותף
    try {
        var params = new URLSearchParams(window.location.search || '');
        var qDist = parseFloat(params.get('dist'));
        var qPace = parseInt(params.get('pace'), 10);
        if (isFinite(qDist) && qDist >= 0.1 && qDist <= 500) {
            $('#inpDistUnit').val('km');
            $('#inpDistVal').val(qDist);
        }
        if (isFinite(qPace) && qPace >= 120 && qPace <= 900) {
            setPaceInputsFromSec(qPace);
        }
        var qCourse = params.get('course');
        if (qCourse && $.inArray(qCourse, ['flat', 'jerusalem_full', 'jerusalem_half', 'givat_ram']) !== -1) {
            gPaceCalc.course = qCourse;
        }
        var qStrat = parseFloat(params.get('strat'));
        if (isFinite(qStrat) && $.inArray(qStrat, [0, -2, 2]) !== -1) {
            gPaceCalc.splitStratPct = qStrat;
            $('#splitStrategyGroup .rl_mini_pill').each(function () {
                $(this).toggleClass('active', parseFloat($(this).attr('data-strat')) === qStrat);
            });
        }
    } catch (_e) {}

    renderPopularAndTreadmillTables();
    updateModeUI();
    recalculateAll('init');

    $('.rl_pace_mode_btn').on('click', function () {
        gPaceCalc.mode = $(this).attr('data-mode');
        updateModeUI();
        recalculateAll('mode');
    });

    $('.rl_dist_chip[data-km]').on('click', function () {
        var km = parseFloat($(this).attr('data-km'));
        $('#inpDistUnit').val('km');
        $('#inpDistVal').val(km);
        if (gPaceCalc.mode === 'distance') {
            gPaceCalc.mode = 'time';
            updateModeUI();
        }
        recalculateAll('distance_chip');
    });

    $('#resetDefaultBtn').on('click', function () {
        gPaceCalc.mode = 'time';
        gPaceCalc.course = 'flat';
        $('#inpDistUnit').val('km');
        $('#inpDistVal').val(42.195);
        setPaceInputsFromSec(249); // 4:09
        updateModeUI();
        recalculateAll('reset');
    });

    $('#inpDistUnit').on('change', function () {
        var curVal = parseFloat($('#inpDistVal').val()) || 0;
        if ($(this).val() === 'm') {
            $('#inpDistVal').val(Math.round(curVal * 1000));
        } else {
            $('#inpDistVal').val(Math.round((curVal / 1000.0) * 1000) / 1000);
        }
        recalculateAll('distance');
    });

    $('#inpDistVal').on('input change', function () {
        if (gPaceCalc.mode === 'distance') {
            gPaceCalc.mode = 'time';
            updateModeUI();
        }
        recalculateAll('distance');
    });

    $('#inpTimeH, #inpTimeM, #inpTimeS').on('input change', function () {
        if (gPaceCalc.mode === 'time') {
            gPaceCalc.mode = 'pace';
            updateModeUI();
        }
        recalculateAll('time');
    });

    $('#inpPaceM, #inpPaceS').on('input change', function () {
        if (gPaceCalc.mode === 'pace') {
            gPaceCalc.mode = 'time';
            updateModeUI();
        }
        recalculateAll('pace');
    });

    $('#inpSpeedKmh').on('input change', function () {
        if (gPaceCalc.mode === 'pace') {
            gPaceCalc.mode = 'time';
            updateModeUI();
        }
        recalculateAll('speed');
    });

    $('#paceRangeSlider').on('input change', function () {
        recalculateAll('slider');
    });

    $('#splitStepGroup .rl_mini_pill').on('click', function () {
        $('#splitStepGroup .rl_mini_pill').removeClass('active');
        $(this).addClass('active');
        gPaceCalc.splitStepKm = parseInt($(this).attr('data-step'), 10) || 1;
        recalculateAll('splits');
    });

    $('#splitStrategyGroup .rl_mini_pill').on('click', function () {
        $('#splitStrategyGroup .rl_mini_pill').removeClass('active');
        $(this).addClass('active');
        gPaceCalc.splitStratPct = parseFloat($(this).attr('data-strat')) || 0;
        recalculateAll('splits');
    });

    $('#refTableStepSel').on('change', function () {
        gPaceCalc.refStepSec = parseInt($(this).val(), 10) || 10;
        recalculateAll('ref_step');
    });

    $('#referencePaceBody').on('click', 'tr.rl_clickable_row', function () {
        var pSec = parseInt($(this).attr('data-pace-sec'), 10);
        if (pSec > 0) {
            setPaceInputsFromSec(pSec);
            if (gPaceCalc.mode === 'pace') {
                gPaceCalc.mode = 'time';
                updateModeUI();
            }
            recalculateAll('table_pick');
            $('html, body').animate({ scrollTop: 0 }, 240);
        }
    });

    $('.rl_course_preset_btn').on('click', function () {
        var c = $(this).attr('data-course') || 'flat';
        gPaceCalc.course = c;
        $('#inpDistUnit').val('km');
        if (c === 'jerusalem_full') $('#inpDistVal').val(42.195);
        else if (c === 'jerusalem_half') $('#inpDistVal').val(21.0975);
        else if (c === 'givat_ram' && getDistanceKmFromInputs() > 5) $('#inpDistVal').val(1);
        if (gPaceCalc.mode === 'distance') {
            gPaceCalc.mode = 'time';
            updateModeUI();
        }
        recalculateAll('preset');
    });

    $('#popularGoalsTbody, #treadmillTbody').on('click', 'tr.rl_clickable_row', function () {
        var lp = parseInt($(this).attr('data-load-pace'), 10);
        var ld = parseFloat($(this).attr('data-load-dist'));
        if (isFinite(ld) && ld > 0) {
            $('#inpDistUnit').val('km');
            $('#inpDistVal').val(ld);
        }
        if (lp > 0) {
            setPaceInputsFromSec(lp);
            gPaceCalc.mode = 'time';
            updateModeUI();
            recalculateAll('static_table');
            $('html, body').animate({ scrollTop: 0 }, 240);
        }
    });

    $('#btnShareWhatsapp').on('click', function () {
        var url = buildPublicShareUrl();
        var distKm = getDistanceKmFromInputs();
        var paceSec = getPaceSecFromInputs();
        var distDesc = describeDistanceHeb(distKm);
        var paceTxt = $('#resPaceStr').text();
        var timeTxt = $('#resTotalTimeStr').text();
        var halfSplit = distKm >= 21 ? (' | חצי: ' + formatDurationHMS(21.0975 * paceSec, true)) : '';
        var msg = '🏃 תכנון קצב ריצה (' + distDesc + '): זמן סיום ' + timeTxt + ' בקצב ' + paceTxt + ' דק׳/ק״מ' + halfSplit + ' — מחשבון הקצב של רצי הבירה:\n' + url;
        window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank');
    });

    $('#btnCopyLink').on('click', function () {
        var url = buildPublicShareUrl();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url);
        } else {
            var ta = document.createElement('textarea');
            ta.value = url;
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (_e) {}
            document.body.removeChild(ta);
        }
        $('#lblCopyLinkTxt').text('✓ הקישור הועתק!');
        setTimeout(function () {
            $('#lblCopyLinkTxt').text('העתק קישור לחישוב');
        }, 2000);
    });

    $('#btnOpenPaceBand').on('click', function () {
        if (getDistanceKmFromInputs() <= 5) {
            gPaceCalc.bandStepKm = 1;
        }
        $('#bandStepPills .rl_mini_pill').each(function () {
            $(this).toggleClass('active', parseInt($(this).attr('data-bstep'), 10) === gPaceCalc.bandStepKm);
        });
        renderPaceBandModal();
        $('#paceBandModal').addClass('is-open');
    });

    $('#btnClosePaceBand, #paceBandModal').on('click', function () {
        $('#paceBandModal').removeClass('is-open');
    });

    $('#bandStepPills .rl_mini_pill').on('click', function () {
        gPaceCalc.bandStepKm = parseInt($(this).attr('data-bstep'), 10) || 5;
        $('#bandStepPills .rl_mini_pill').removeClass('active');
        $(this).addClass('active');
        renderPaceBandModal();
    });

    $('#btnPrintBand').on('click', function () {
        window.print();
    });

    $('#btnDownloadBandPng').on('click', function () {
        downloadPaceBandPng();
    });

});
</script>
</body>
</html>
