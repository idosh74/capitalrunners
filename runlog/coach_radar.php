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
    padding: 6px 14px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.14s ease;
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

.cr_search_wrap {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.cr_search_input {
    min-width: 210px;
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
    font-size: 14.5px;
}

.cr_table thead th {
    background: #2e1065;
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 13px;
    font-weight: 700;
    padding: 12px 13px;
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
    padding: 11px 13px;
    vertical-align: middle;
}

.cr_runner_cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.cr_runner_name {
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #1e1035;
}

.cr_runner_race {
    font-size: 12px;
    font-weight: 700;
    color: #6d28d9;
}

/* עמודת ק"מ מול יעד */
.cr_km_cell {
    min-width: 155px;
}

.cr_km_top {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 5px;
    font-size: 13.5px;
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
    font-size: 12.5px;
}

.cr_km_pct {
    font-size: 12px;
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
    max-width: 225px;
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
    max-width: 200px;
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

/* חלונית פרגון / משוב מאמן מהיר */
.cr_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.58);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 16px;
}

.cr_modal_box {
    width: 100%;
    max-width: 480px;
    background: #ffffff;
    border-radius: 18px;
    padding: 22px 24px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3);
    direction: rtl;
    text-align: right;
}

/* פס התקדמות וסינון מהיר: משוב מאמן על האימון האחרון */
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
    max-width: 280px;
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
        <div class="rl_dash_header_left">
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

    <!-- בקרת משוב על האימון האחרון של כל מתאמן (מי כבר קיבל הערה ומי ממתין) -->
    <section class="cr_last_fb_strip" aria-label="סינון לפי הערת מאמן על האימון האחרון">
        <div class="cr_last_fb_left">
            <div class="cr_last_fb_title">✍️ משוב על האימון האחרון:</div>
            <div class="cr_last_fb_bar_wrap">
                <div class="cr_last_fb_bar_track">
                    <div id="crLastFbBarFill" class="cr_last_fb_bar_fill" style="width:0%;"></div>
                </div>
                <div id="crLastFbProgressTxt" class="cr_last_fb_counts">טוען סטטוס משובים...</div>
            </div>
        </div>
        <div class="cr_last_fb_pills" id="crLastWorkoutFbGroup" role="group" aria-label="סינון אימון אחרון">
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
            <button type="button" class="cr_lfb_pill is-done" data-lfb="mine" onclick="setLastWorkoutFbFilter('mine');" title="מתאמנים שאתה ספציפית כתבת להם הערה על האימון האחרון">
                <span>👤 הערה ממני</span>
                <span id="crLfbMineCnt" class="cr_lfb_count_badge">0</span>
            </button>
        </div>
    </section>

    <!-- טבלת המכ"ם הראשית -->
    <section class="rl_dash_card">
        <div class="cr_toolbar">
            <div class="cr_filter_pills" id="crFilterGroup" role="tablist">
                <button type="button" class="cr_filter_pill active" data-filter="all">כל המתאמנים הפעילים</button>
                <button type="button" class="cr_filter_pill" data-filter="attention">דורשים תשומת לב ⚡</button>
                <button type="button" class="cr_filter_pill" data-filter="inactive">לא כתבו מעל שבוע ⚠️</button>
                <button type="button" class="cr_filter_pill" data-filter="feedback">ללא הערת מאמן 21+ יום 💬</button>
                <button type="button" class="cr_filter_pill" data-filter="fatigue">עייפות חריגה 🚨</button>
            </div>

            <div class="cr_search_wrap">
                <input type="text" id="crSearchInput" class="cr_search_input" placeholder="חיפוש מתאמן לפי שם...">
                <label style="font-size:13px; font-weight:700; color:#64748b; display:inline-flex; align-items:center; gap:5px; cursor:pointer;">
                    <input type="checkbox" id="crShowDormantChk">
                    הצג גם רשומים לא פעילים (120+ יום)
                </label>
            </div>
        </div>

        <div class="cr_table_wrap">
            <table class="cr_table">
                <thead>
                    <tr>
                        <th data-sort="name">מתאמן ⇅</th>
                        <th data-sort="priority">סטטוס במכ״ם ⇅</th>
                        <th data-sort="km">ק״מ השבוע מול יעד ⇅</th>
                        <th data-sort="workouts">אימונים השבוע ⇅</th>
                        <th data-sort="last_workout">אימון אחרון ביומן ⇅</th>
                        <th data-sort="last_coach">הערת מאמן אחרונה ⇅</th>
                        <th data-sort="fatigue">בדיקת עומס / RPE ⇅</th>
                        <th>פעולות מהירות</th>
                    </tr>
                </thead>
                <tbody id="crTableBody">
                    <tr><td colspan="8" style="text-align:center; padding:26px; color:#64748b;">טוען נתוני מכ״ם קבוצה...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- מודאל שליחת הערת מאמן מהירה על האימון האחרון של המתאמן -->
    <div id="crCommentModal" class="cr_modal_backdrop" onclick="if(event.target===this) closeQuickCoachModal();">
        <div class="cr_modal_box">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:12px;">
                <h3 id="crModalTitle" style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">כתיבת משוב מאמן מהיר</h3>
                <button type="button" onclick="closeQuickCoachModal();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>
            <p id="crModalSub" style="font-size:13.5px; color:#475569; margin:0 0 8px;"></p>
            <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:10px;">
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('עבודה מצוינת! קצב יציב ושליטה יפה לאורך כל האימון 💪');">👏 פרגון על ביצוע</button>
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('שמתי לב לדירוג מאמץ גבוה יחסית — איך הרגליים מרגישות? תקפיד/י על התאוששות ושינה טובה.');">🩺 בדיקת עומס/עייפות</button>
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('היי! ראיתי שלא עודכנו אימונים השבוע, הכל בסדר? תעדכן/י אותי איך את/ה מרגיש/ה.');">👋 בדיקת שלום (לא עדכן)</button>
                <button type="button" class="cr_act_btn" style="font-size:12px; padding:3px 10px;" onclick="insertQuickCoachTemplate('שבוע מצוין של התמדה ונפח! שים/י לב לשמור את הריצות הקלות באמת קלות לקראת סוף השבוע.');">🎯 דגש להמשך השבוע</button>
            </div>
            <textarea id="crModalTextarea" rows="4" style="width:100%; box-sizing:border-box; padding:10px 12px; border:1.5px solid #d8b4fe; border-radius:12px; font-family:'Assistant',sans-serif; font-size:15px;" placeholder="כתוב מילת עידוד, דגש מקצועי או בדיקת שלום על האימון האחרון..."></textarea>
            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:12px;">
                <button type="button" class="cr_act_btn" onclick="closeQuickCoachModal();">ביטול</button>
                <button type="button" id="crModalSendBtn" class="rl_save_pill_btn" onclick="submitQuickCoachComment();">שלח הערת מאמן ✓</button>
            </div>
        </div>
    </div>
</main>

<script type="text/javascript">
var gRadarState = {
    weekOffset: 0,
    filter: 'all',
    lastWorkoutFb: 'all', // 'all' | 'uncommented' | 'commented' | 'mine'
    search: '',
    showDormant: false,
    sortBy: 'priority',
    sortAsc: true,
    runners: [],
    modalEventId: 0,
    modalRunnerId: 0
};

function fmtHebShortDate(iso) {
    if (!iso) return '—';
    var p = String(iso).split('-');
    if (p.length !== 3) return iso;
    return p[2] + '/' + p[1] + '/' + p[0].slice(2);
}

function escH(s) {
    return $('<div>').text(String(s || '')).html();
}

function loadCoachRadar() {
    $('#crTableBody').html('<tr><td colspan="8" style="text-align:center; padding:26px; color:#64748b;">טוען נתוני מכ״ם קבוצה...</td></tr>');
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
                $('#crTableBody').html('<tr><td colspan="8" style="text-align:center; padding:26px; color:#b91c1c;">' + escH(msg) + '</td></tr>');
                return;
            }
            var d = res.data;
            gRadarState.runners = d.runners || [];

            $('#crWeekLabel').text(d.week.label_heb || '');
            $('#crNextWeekBtn').prop('disabled', gRadarState.weekOffset >= 0);
            $('#crCurrWeekBtn').toggle(gRadarState.weekOffset !== 0);

            $('#crKpiActiveCount').text(d.summary.active_count || 0);
            $('#crKpiTeamKmSub').text('סה״כ השבוע: ' + Number(d.summary.team_week_km || 0).toFixed(1) + ' ק״מ ב-' + (d.summary.team_workouts || 0) + ' אימונים');
            $('#crKpiInactive7d').text(d.summary.inactive_7d || 0);
            $('#crKpiNoFeedback').text(d.summary.no_feedback_21d || 0);
            $('#crKpiFatigue').text(d.summary.fatigue_alerts || 0);

            var doneCnt = Number(d.summary.last_workout_commented || 0);
            var pendCnt = Number(d.summary.last_workout_uncommented || 0);
            var mineCnt = Number(d.summary.last_workout_my_commented || 0);
            var totWithEv = doneCnt + pendCnt;
            var pctDone = totWithEv > 0 ? Math.round((doneCnt / totWithEv) * 100) : 0;

            $('#crLastFbBarFill').css('width', pctDone + '%');
            $('#crLastFbProgressTxt').text(doneCnt + ' מתוך ' + totWithEv + ' קיבלו משוב לאימון האחרון (' + pctDone + '%) • ' + pendCnt + ' ממתינים');
            $('#crLfbAllCnt').text(totWithEv);
            $('#crLfbPendingCnt').text(pendCnt);
            $('#crLfbDoneCnt').text(doneCnt);
            $('#crLfbMineCnt').text(mineCnt);

            renderInactiveAlertStrip(gRadarState.runners);
            renderRadarTable();
        },
        error: function (xhr) {
            $('#crTableBody').html('<tr><td colspan="8" style="text-align:center; padding:26px; color:#b91c1c;">שגיאת תקשורת בטעינת php/coach_radar_api.php (קוד ' + xhr.status + ')</td></tr>');
        }
    });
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
        if (gRadarState.filter === 'inactive') {
            return r.inactive_over_7d;
        }
        if (gRadarState.filter === 'feedback') {
            return r.needs_coach_attention;
        }
        if (gRadarState.filter === 'fatigue') {
            return r.fatigue_flag;
        }
        if (gRadarState.filter === 'attention') {
            if (!(r.fatigue_flag || r.inactive_over_7d || r.needs_coach_attention)) return false;
        }
        if (gRadarState.lastWorkoutFb === 'uncommented') {
            return r.last_event_id > 0 && !r.last_workout_commented;
        }
        if (gRadarState.lastWorkoutFb === 'commented') {
            return r.last_event_id > 0 && !!r.last_workout_commented;
        }
        if (gRadarState.lastWorkoutFb === 'mine') {
            return r.last_event_id > 0 && !!r.last_workout_my_comment;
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
        if (sKey === 'km') {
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
            // priority
            if (a.priority_rank !== b.priority_rank) {
                return (a.priority_rank - b.priority_rank) * dir;
            }
            return (b.week_km - a.week_km);
        }
        if (va === vb) return 0;
        return (va > vb ? 1 : -1) * dir;
    });

    var $tb = $('#crTableBody').empty();
    if (!filtered.length) {
        $tb.html('<tr><td colspan="8" style="text-align:center; padding:26px; color:#64748b;">אין מתאמנים התואמים לסינון הנוכחי.</td></tr>');
        return;
    }

    $.each(filtered, function (_, r) {
        var $tr = $('<tr></tr>').addClass('row-tone-' + r.status_tone);

        // 1. שם המתאמן + מרוץ מטרה
        var $nameCell = $('<div class="cr_runner_cell"></div>');
        $nameCell.append($('<span class="cr_runner_name"></span>').text(r.runner_name));
        if (r.target_race_name) {
            $nameCell.append($('<span class="cr_runner_race"></span>').text('🎯 ' + r.target_race_name));
        }
        $tr.append($('<td></td>').append($nameCell));

        // 2. תגית סטטוס מרכזית
        var badgeCls = 'cr_badge_' + r.status_tone;
        var badgeIcon = r.status_tone === 'fatigue' ? '🚨 ' : (r.status_tone === 'inactive' ? '⚠️ ' : (r.status_tone === 'feedback' ? '💬 ' : (r.status_tone === 'ok' ? '✓ ' : '')));
        $tr.append($('<td></td>').html('<span class="cr_badge ' + badgeCls + '">' + badgeIcon + escH(r.status_badge) + '</span>'));

        // 3. ק"מ השבוע מול יעד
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

        // 4. מספר אימונים השבוע
        var wkTxt = '<strong>' + r.workout_count + '</strong> אימונים';
        if (r.quality_count > 0) {
            wkTxt += ' <span style="font-size:12px; color:#be185d; font-weight:700;">(' + r.quality_count + ' איכות)</span>';
        }
        $tr.append($('<td></td>').html(wkTxt));

        // 5. אימון אחרון ביומן (והתרעת 7+ ימים)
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

        // 6. הערת מאמן אחרונה + חיווי מפורש על האימון האחרון
        var lcHtml = '<div class="cr_feedback_meta">';
        if (r.last_event_id > 0) {
            if (r.last_workout_commented) {
                var byLbl = r.last_workout_my_comment ? 'הגבת לאימון האחרון ✓' : ('הגיב לאימון האחרון: ' + (r.last_workout_coach_name || 'מאמן') + ' ✓');
                lcHtml += '<span class="cr_last_ev_tag is-done">' + escH(byLbl) + '</span>';
            } else {
                lcHtml += '<span class="cr_last_ev_tag is-pending">⏳ טרם הגבת לאימון האחרון</span>';
            }
        }
        if (r.last_coach_date) {
            var cAgo = r.days_since_coach;
            var cAgoTxt = (cAgo === 0) ? 'היום' : ((cAgo === 1) ? 'אתמול' : ('לפני ' + cAgo + ' ימים'));
            var cStyle = r.needs_coach_attention ? 'color:#7c3aed; font-weight:800;' : 'color:#334155; font-weight:700;';
            lcHtml += '<span style="font-size:12.5px; ' + cStyle + '">אחרונה: ' + escH(cAgoTxt) + ' (' + fmtHebShortDate(r.last_coach_date) + ')</span>';
            var snipToShow = r.last_workout_coach_snippet || r.last_coach_snippet;
            if (snipToShow) {
                lcHtml += '<span class="cr_feedback_snippet" title="' + escH(snipToShow) + '">"' + escH(snipToShow) + '"</span>';
            }
        } else {
            lcHtml += '<span style="font-size:12px; font-weight:700; color:#9333ea;">ללא היסטוריית הערות</span>';
        }
        lcHtml += '</div>';
        $tr.append($('<td></td>').html(lcHtml));

        // 7. עייפות חריגה / RPE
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

        // 8. פעולות מהירות למאמן
        var $actTd = $('<td></td>');
        var $actWrap = $('<div class="cr_actions_cell"></div>');

        if (r.last_event_id > 0) {
            var btnLbl = r.last_workout_commented ? '💬 הוסף הערה' : '✍️ הגב לאימון';
            var btnCls = r.last_workout_commented ? 'cr_act_btn' : 'cr_act_btn cr_act_btn_primary';
            var $msgBtn = $('<button type="button" class="' + btnCls + '" title="כתיבת הערת מאמן על האימון האחרון">' + btnLbl + '</button>');
            $msgBtn.on('click', function () {
                openQuickCoachModal(r);
            });
            $actWrap.append($msgBtn);
        }

        $actWrap.append(
            '<a class="cr_act_btn" href="dashboard.php?runner_id=' + encodeURIComponent(r.runner_id) + '" title="מעבר לדשבורד האישי של המתאמן">דשבורד ←</a>'
        );
        $actTd.append($actWrap);
        $tr.append($actTd);

        $tb.append($tr);
    });
}

function openQuickCoachModal(runnerObj) {
    gRadarState.modalEventId = runnerObj.last_event_id;
    gRadarState.modalRunnerId = runnerObj.runner_id;
    $('#crModalTitle').text('💬 משוב מאמן ל' + runnerObj.runner_name);
    var dtInfo = runnerObj.last_workout_date ? ('הערה תוצמד לאימון האחרון מתאריך ' + fmtHebShortDate(runnerObj.last_workout_date)) : '';
    $('#crModalSub').text(dtInfo);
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

$(document).ready(function () {
    loadCoachRadar();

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
            gRadarState.sortAsc = (key === 'name' || key === 'priority');
        }
        renderRadarTable();
    });
});
</script>
</body>
</html>
