<?php
require_once 'php/html_page_init.php';
$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isCoach = ($memberAuthentication->isCoach() == 1);
$isAdmin = ($memberAuthentication->isAdmin() == 1);
?>
<!DOCTYPE HTML>
<html dir="RTL">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - דשבורד אישי</title>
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
<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>

<style>
/* באנר התרעה שבוע לפני אירוע בראש הדשבורד */
.rl_club_event_alert_tray {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin: 0 0 16px;
}
.rl_club_event_alert {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 13px 18px;
    border-radius: 16px;
    background: linear-gradient(135deg, #4c1d95 0%, #be185d 100%);
    color: #ffffff;
    box-shadow: 0 8px 22px rgba(190, 24, 93, 0.25);
    border: 1px solid rgba(253, 224, 71, 0.45);
}
.rl_club_event_alert_pill {
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(253, 224, 71, 0.2);
    border: 1px solid #fde047;
    color: #fde047;
    font-family: "Rubik", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
}
.rl_club_event_alert_msg {
    flex: 1;
    font-size: 15.5px;
    font-weight: 700;
}
.rl_club_event_alert_msg strong {
    color: #fde047;
    font-weight: 800;
}
.rl_club_event_alert_link {
    padding: 5px 14px;
    border-radius: 999px;
    background: #ffffff;
    color: #4c1d95 !important;
    text-decoration: none;
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    white-space: nowrap;
}

/* קוביית גרף האירועים הקרובים בדשבורד */
.rl_upcoming_dash_card {
    margin-top: 18px;
}
.rl_upcoming_dash_layout {
    display: grid;
    grid-template-columns: minmax(260px, 38%) 1fr;
    gap: 18px;
    align-items: center;
}
.rl_upcoming_gchart {
    width: 100%;
    height: 215px;
}
.rl_upcoming_cards_col {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
    gap: 12px;
}
.rl_up_mini_card {
    padding: 14px 15px;
    border-radius: 15px;
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.rl_up_mini_card.is-soon {
    background: #fdf2f8;
    border-color: #f472b6;
}
.rl_up_mini_top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}
.rl_up_mini_cd {
    padding: 2px 9px;
    border-radius: 999px;
    background: #ede9fe;
    color: #5b21b6;
    font-size: 11.5px;
    font-weight: 800;
}
.rl_up_mini_cd.is-soon {
    background: #d91b82;
    color: #ffffff;
}
.rl_up_mini_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 15.5px;
    font-weight: 800;
    color: #2e1065;
}
.rl_up_mini_meta {
    font-size: 13px;
    font-weight: 700;
    color: #475569;
    line-height: 1.45;
}
.rl_up_mini_details {
    font-size: 12.5px;
    color: #64748b;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.rl_up_all_link {
    padding: 6px 14px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #faf5ff;
    color: #5b21b6 !important;
    text-decoration: none;
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

@media screen and (max-width: 820px) {
    .rl_upcoming_dash_layout {
        grid-template-columns: 1fr;
    }
}

/* === קוביית תוכנית האימונים האישית בדשבורד (אימון היום + השבוע + Garmin Push) === */
.rl_plan_dash_card {
    margin-bottom: 18px;
    border: 1.5px solid #d8b4fe;
    background: linear-gradient(180deg, #ffffff 0%, #faf7ff 100%);
}
.rl_plan_today_banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 15px;
    background: linear-gradient(135deg, #3b0764 0%, #6d28d9 52%, #be185d 100%);
    color: #ffffff;
    margin-bottom: 14px;
}
.rl_plan_week_strip {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 8px;
}
@media screen and (max-width: 920px) {
    .rl_plan_week_strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media screen and (max-width: 520px) {
    .rl_plan_week_strip {
        grid-template-columns: 1fr;
    }
}
.rl_plan_day_box {
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 12px;
    padding: 9px 10px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-height: 86px;
}
.rl_plan_day_box.is-today {
    border: 2px solid #d91b82;
    background: #fffdfd;
    box-shadow: 0 4px 14px rgba(217, 27, 130, 0.12);
}
.rl_plan_day_box.is-done {
    border-color: #86efac;
    background: #f0fdf4;
}
.rl_plan_garmin_btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 13px;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,0.45);
    background: rgba(255,255,255,0.16);
    color: #ffffff !important;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none !important;
}
.rl_plan_garmin_btn:hover {
    background: rgba(255,255,255,0.28);
}
.rl_save_pill_btn,
a.rl_save_pill_btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px;
    text-align: center !important;
    line-height: 1.2 !important;
    vertical-align: middle;
    box-sizing: border-box;
}


/* === מנגנון קיפול ופתיחה של נושאים בדשבורד במובייל (למסך נקי ומסודר) === */
.rl_mob_sec_bar,
.rl_mob_collapse_all_bar {
    display: none;
}

@media screen and (max-width: 767px) {
    .rl_dash_wrap {
        gap: 10px !important;
    }
    .rl_dash_title_row {
        gap: 8px;
    }
    .rl_dash_h1 {
        font-size: 19px;
        line-height: 1.25;
    }
    .rl_dash_kpi_grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 9px !important;
    }
    .rl_kpi_card {
        padding: 12px 13px !important;
    }
    .rl_kpi_value {
        font-size: 22px !important;
    }
    .rl_kpi_title {
        font-size: 12.5px !important;
    }
    .rl_kpi_sub, .rl_kpi_foot {
        font-size: 11.5px !important;
    }

    .rl_mob_collapse_all_bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 4px 2px 0;
    }
    .rl_mob_collapse_hint {
        font-size: 12.5px;
        font-weight: 700;
        color: #6b587b;
    }
    .rl_mob_toggle_all_btn {
        min-height: 28px !important;
        padding: 3px 12px !important;
        border-radius: 999px !important;
        border: 1px solid #d8b4fe !important;
        background: #ffffff !important;
        color: #5b21b6 !important;
        font-family: "Rubik", "Assistant", sans-serif !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        cursor: pointer;
    }

    .rl_mob_accordion {
        border-radius: 16px;
        background: #ffffff;
        border: 1px solid #e9d5ff;
        box-shadow: 0 4px 14px rgba(76, 29, 149, 0.05);
        overflow: hidden;
    }
    .rl_mob_sec_bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 100%;
        padding: 13px 15px;
        background: linear-gradient(180deg, #ffffff 0%, #faf7ff 100%);
        border: none;
        border-bottom: 1px solid transparent;
        text-align: right;
        direction: rtl;
        cursor: pointer;
        box-sizing: border-box;
    }
    .rl_mob_accordion.is-open > .rl_mob_sec_bar {
        border-bottom-color: #ede9fe;
        background: #faf5ff;
    }
    .rl_mob_sec_title_wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }
    .rl_mob_sec_icon {
        font-size: 17px;
        line-height: 1;
        flex-shrink: 0;
    }
    .rl_mob_sec_title {
        font-family: "Rubik", "Assistant", sans-serif;
        font-size: 15px;
        font-weight: 800;
        color: #1e1035;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rl_mob_sec_chevron {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #f3e8ff;
        color: #5b21b6;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 800;
        flex-shrink: 0;
        transition: transform 0.2s ease, background 0.2s ease;
    }
    .rl_mob_accordion.is-open > .rl_mob_sec_bar .rl_mob_sec_chevron {
        transform: rotate(180deg);
        background: #6d28d9;
        color: #ffffff;
    }
    .rl_mob_sec_body {
        display: none;
        padding: 12px;
        background: #fdfcff;
    }
    .rl_mob_accordion.is-open > .rl_mob_sec_body {
        display: block;
    }
    /* ביטול מסגרות כפולות של כרטיס בודד בתוך אקורדיון במובייל */
    .rl_mob_sec_body > .rl_dash_card {
        margin: 0 !important;
        border: none !important;
        box-shadow: none !important;
        padding: 4px 2px !important;
        background: transparent !important;
    }
    .rl_mob_sec_body > .rl_dash_row_charts,
    .rl_mob_sec_body > .rl_dash_row_two {
        gap: 12px !important;
    }
    .rl_mob_sec_body > .rl_dash_row_charts > .rl_dash_card,
    .rl_mob_sec_body > .rl_dash_row_two > .rl_dash_card {
        padding: 14px !important;
        margin: 0 !important;
    }
}


@media screen and (min-width: 768px) {
    .rl_mob_accordion,
    .rl_mob_sec_body {
        display: contents;
    }
}


.rl_coach_comments_list {
    max-height: 465px !important;
    padding-left: 4px;
    -webkit-overflow-scrolling: touch;
}
.rl_coach_more_wrap {
    margin-top: 8px;
    text-align: center;
}
.rl_coach_more_btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px;
    min-height: 32px !important;
    padding: 5px 16px !important;
    border-radius: 999px !important;
    border: 1px solid #fdba74 !important;
    background: #fffbeb !important;
    color: #9a3412 !important;
    font-family: "Rubik", "Assistant", sans-serif !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    cursor: pointer !important;
    box-shadow: none !important;
    transition: background 0.15s ease, transform 0.15s ease !important;
}
.rl_coach_more_btn:hover {
    background: #ffedd5 !important;
    transform: translateY(-1px);
}
.rl_coach_count_badge {
    display: inline-block;
    margin-right: 6px;
    padding: 1px 8px;
    border-radius: 999px;
    background: #ffedd5;
    border: 1px solid #fdba74;
    color: #9a3412;
    font-family: "Rubik", sans-serif;
    font-size: 12px;
    font-weight: 800;
    vertical-align: middle;
}


.rl_coach_comment_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 6px;
}
.rl_coach_head_info {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 4px;
    min-width: 0;
}
a.rl_coach_goto_btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 10px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #f59e0b;
    color: #9a3412 !important;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none !important;
    white-space: nowrap;
    box-shadow: 0 1px 4px rgba(217, 119, 6, 0.12);
    transition: background 0.14s ease, border-color 0.14s ease, transform 0.14s ease;
}
a.rl_coach_goto_btn:hover {
    background: #d97706;
    border-color: #d97706;
    color: #ffffff !important;
    text-decoration: none !important;
    transform: translateY(-1px);
}

</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>
<div id="garminFlashNotice" class="rl_garmin_flash" style="display:none;" role="status" aria-live="polite"></div>
<main class="rl_dash_wrap">

    <!-- התרעה בראש הדף שבוע לפני אירוע מועדון קרוב -->
    <div id="clubEventWeekAlertTray" class="rl_club_event_alert_tray" style="display:none;" role="alert" aria-live="polite"></div>

    <!-- שורת כותרת דינמית + ספירה לאחור למרוץ המטרה -->
    <header class="rl_dash_title_row">
        <div class="rl_dash_title_right">
            <h1 id="dashMainTitle" class="rl_dash_h1">דשבורד אישי</h1>
            <span id="dashCountdownBadge" class="rl_dash_countdown_pill" style="display:none;"></span>
        </div>
        <div class="rl_dash_header_left">
            <div id="garminConnectWidget" class="rl_garmin_connect_box">
                <button type="button" id="garminConnectBtn" class="rl_garmin_btn" onclick="handleGarminConnectClick();">⌚ חיבור שעון Garmin</button>
                <button type="button" id="appleConnectBtn" class="rl_garmin_btn" onclick="openAppleWatchModal();">🍎 חיבור Apple Watch</button>
                <button type="button" id="garminSimBtn" class="rl_garmin_sim_btn" style="display:none;" onclick="simulateGarminSync();" title="בדיקת בועת אימון ממתין מגרמין">⚡ בדיקת Garmin</button>
                <button type="button" id="appleSimBtn" class="rl_garmin_sim_btn" style="display:none;" onclick="simulateAppleSync();" title="בדיקת בועת אימון ממתין מ-Apple Watch">⚡ בדיקת Apple</button>
            </div>
            <div id="dashPeriodLabel" class="rl_dash_period_sub">ניתוח 30 ימים אחורה</div>
        </div>
    </header>

    <div class="rl_mob_collapse_all_bar">
        <span class="rl_mob_collapse_hint">📂 לחץ על כל נושא לפתיחה או קיפול:</span>
        <button type="button" id="mobToggleAllSecBtn" class="rl_mob_toggle_all_btn" onclick="toggleAllMobileDashSections();">פתח את כל הנושאים</button>
    </div>

<div class="rl_mob_accordion" data-mob-sec="controls">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">🎯</span><span class="rl_mob_sec_title">בחירת מתאמן, טווח תאריכים ויעדי מרוץ</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- סרגל שליטה: בחירת רץ, תאריכים לניתוח ויעדים ניתנים לעריכה -->
    <section class="rl_dash_card rl_dash_controls_card" aria-label="סינון תאריכים והגדרת יעדים">
        <div class="rl_dash_controls_top">
            <div class="rl_dash_control_group">
                <label for="users">מתאמן:</label>
                <select id="users" class="rl_dash_select"></select>
            </div>

            <div class="rl_dash_control_group">
                <label for="dashStartDate">מתאריך:</label>
                <input type="date" id="dashStartDate" class="rl_dash_input rl_dash_date">
                <label for="dashEndDate">עד:</label>
                <input type="date" id="dashEndDate" class="rl_dash_input rl_dash_date">
            </div>

            <div class="rl_dash_presets" role="group" aria-label="טווחי זמן מהירים">
                <button type="button" class="rl_preset_btn active" data-days="30">30 יום</button>
                <button type="button" class="rl_preset_btn" data-days="90">90 יום</button>
                <button type="button" class="rl_preset_btn" data-days="180">180 יום</button>
                <button type="button" class="rl_preset_btn" data-days="ytd">השנה</button>
            </div>
        </div>

        <div class="rl_dash_controls_goals">
            <div class="rl_dash_control_group">
                <label for="goalRaceSelect">מרוץ מטרה:</label>
                <select id="goalRaceSelect" class="rl_dash_select">
                    <option value="">-- בחירה מרשימה / הקלדה חופשית --</option>
                </select>
                <input type="text" id="goalRaceName" class="rl_dash_input" placeholder="שם מרוץ המטרה (למשל: מרתון סביליה)">
            </div>

            <div class="rl_dash_control_group">
                <label for="goalRaceDistance">מרחק:</label>
                <select id="goalRaceDistance" class="rl_dash_select rl_dash_select_compact">
                    <option value="42.195">מרתון (42.2)</option>
                    <option value="21.097">חצי מרתון (21.1)</option>
                    <option value="15">15 ק״מ</option>
                    <option value="10">10 ק״מ</option>
                    <option value="5">5 ק״מ</option>
                </select>
            </div>

            <div class="rl_dash_control_group">
                <label for="goalRaceDate">תאריך מרוץ:</label>
                <input type="date" id="goalRaceDate" class="rl_dash_input rl_dash_date">
            </div>

            <div class="rl_dash_control_group">
                <label for="goalWeeklyKm">יעד ק״מ שבועי:</label>
                <input type="number" id="goalWeeklyKm" class="rl_dash_input rl_dash_num" min="5" max="350" step="1" placeholder="120">
                <span class="rl_unit">ק״מ</span>
            </div>

            <div class="rl_dash_control_group">
                <label for="goalTargetPace">קצב מטרה:</label>
                <input type="text" id="goalTargetPace" class="rl_dash_input rl_dash_pace" maxlength="5" placeholder="4:09">
                <span class="rl_unit">דק׳/ק״מ</span>
            </div>

            <div class="rl_dash_control_group">
                <label for="goalTargetTime">זמן מטרה:</label>
                <input type="text" id="goalTargetTime" class="rl_dash_input rl_dash_time" maxlength="8" placeholder="02:55:00">
            </div>

            <button type="button" id="saveGoalsBtn" class="rl_save_pill_btn">שמירת יעדים ✓</button>
            <span id="goalsSaveMsg" class="rl_save_status"></span>
        </div>
    </section>
        </div>
    </div>

<div class="rl_mob_accordion is-open" data-mob-sec="plan" id="mobPlanAccordionWrap">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">📋</span><span class="rl_mob_sec_title">תוכנית האימונים שלי השבוע</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- תוכנית האימונים המשויכת למתאמן: אימון היום, השבוע, החלפת תוכנית ודחיפה לשעון Garmin -->
    <section id="dashTrainingPlanCard" class="rl_dash_card rl_plan_dash_card" style="display:none;" aria-label="תוכנית האימונים שלי">
        <div id="dashTrainingPlanMount"></div>
    </section>
        </div>
    </div>

<div class="rl_mob_accordion is-open" data-mob-sec="kpis">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">📊</span><span class="rl_mob_sec_title">סיכום מדדים שבועי והתמדה</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- שורה 1: 4 כרטיסי KPI -->
    <section class="rl_dash_kpi_grid">
        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">ק״מ שבועי (ראשון–שבת)</div>
            <div class="rl_kpi_value"><span id="kpiWeeklyKm">0.0</span> <small>ק״מ</small></div>
            <div id="kpiWeeklySub" class="rl_kpi_sub">השבוע הנוכחי</div>
            <div class="rl_progress_track">
                <div id="kpiWeeklyBar" class="rl_progress_fill" style="width:0%;"></div>
            </div>
            <div id="kpiWeeklyDelta" class="rl_kpi_foot"></div>
        </article>

        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">אימונים והתמדה בתקופה</div>
            <div class="rl_kpi_value"><span id="kpiWorkoutCount">0</span> <small>אימונים</small></div>
            <div id="kpiConsistencySub" class="rl_kpi_sub">0 אימונים לשבוע</div>
            <div id="kpiConsistencyDots" class="rl_dots_strip" aria-hidden="true"></div>
            <div id="kpiPeriodTotalFoot" class="rl_kpi_foot"></div>
        </article>

        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">קצב ממוצע ועומס (RPE)</div>
            <div class="rl_kpi_value" dir="ltr"><span id="kpiAvgPace">--:--</span> <small dir="rtl">דק׳/ק״מ</small></div>
            <div id="kpiRpeSub" class="rl_kpi_sub">עומס ממוצע: --</div>
            <div class="rl_rpe_spectrum">
                <span id="kpiRpeMarker" class="rl_rpe_marker" style="right:50%;"></span>
            </div>
            <div id="kpiPulseFoot" class="rl_kpi_foot"></div>
        </article>

        <article class="rl_dash_card rl_kpi_card">
            <div class="rl_kpi_title">ריצה ארוכה ומגמת טיפוס</div>
            <div class="rl_kpi_value"><span id="kpiLongestRun">0.0</span> <small>ק״מ</small></div>
            <div id="kpiElevSub" class="rl_kpi_sub">טיפוס מצטבר: 0 מ׳</div>
            <svg id="kpiElevSparkline" class="rl_sparkline" viewBox="0 0 220 38" preserveAspectRatio="none"></svg>
        </article>
    </section>
        </div>
    </div>

<div class="rl_mob_accordion" data-mob-sec="upcoming">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">📅</span><span class="rl_mob_sec_title">האירועים הקרובים במועדון</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- קוביית גרף חדשה: האירועים הקרובים במועדון -->
    <section class="rl_dash_card rl_upcoming_dash_card" aria-label="האירועים הקרובים במועדון">
        <div class="rl_card_head rl_card_head_flex">
            <div>
                <h2 class="rl_card_title">האירועים הקרובים במועדון</h2>
                <p class="rl_card_subtitle">ספירה לאחור למרוצים ולמפגשים הקרובים של רצי הבירה</p>
            </div>
            <a href="upcoming_events.php" class="rl_up_all_link"><?php echo $isAdmin ? 'ניהול וכל האירועים ←' : 'ללוח האירועים המלא ←'; ?></a>
        </div>
        <div id="dashUpcomingContent"></div>
    </section>
        </div>
    </div>

<div class="rl_mob_accordion" data-mob-sec="charts">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">📈</span><span class="rl_mob_sec_title">גרף נפח שבועי והתפלגות אימונים</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- שורה 2: נפח שבועי מול קו יעד + התפלגות סוגי אימונים -->
    <section class="rl_dash_row_charts">
        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 class="rl_card_title">נפח שבועי מול יעד</h2>
                    <p id="volChartSub" class="rl_card_subtitle">קילומטראז׳ שבועי מצטבר (קלות מול איכות) לעומת יעד הק״מ השבועי</p>
                </div>
            </div>
            <div id="weeklyVolumeChart" class="rl_gchart_box"></div>
        </article>

        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 class="rl_card_title">התפלגות סוגי אימונים</h2>
                    <p class="rl_card_subtitle">פילוח ק״מ ואחוזים בתקופה שנבחרה</p>
                </div>
            </div>
            <div id="workoutTypesChart" class="rl_gchart_donut"></div>
            <div id="workoutTypesLegend" class="rl_types_legend"></div>
        </article>
    </section>
        </div>
    </div>

<div class="rl_mob_accordion" data-mob-sec="profile">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">👟</span><span class="rl_mob_sec_title">מוכנות למטרה, פרופיל ושחיקת נעליים</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- שורה 3: עמידה ביעד וקצבי מטרה + הפרופיל של [שם המתאמן] -->
    <section class="rl_dash_row_two">
        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 id="readinessCardTitle" class="rl_card_title">עמידה ביעד וקצבי מטרה</h2>
                    <p id="readinessCardSub" class="rl_card_subtitle">ניתוח מוכנות והתפלגות אזורי קצב בתקופה</p>
                </div>
            </div>

            <div class="rl_readiness_block">
                <div class="rl_readiness_top">
                    <span>מדד מוכנות משוקלל (נפח ועמידה בקצבים)</span>
                    <strong id="readinessPctTxt">0%</strong>
                </div>
                <div class="rl_progress_track rl_progress_lg">
                    <div id="readinessBarFill" class="rl_progress_fill" style="width:0%;"></div>
                </div>
            </div>

            <div class="rl_zones_wrap">
                <div class="rl_zones_label">חלוקת קילומטראז׳ לפי אזורי קצב ביחס לקצב המטרה:</div>
                <div id="zonesStackedBar" class="rl_zones_stacked"></div>
                <div id="zonesLegendGrid" class="rl_zones_legend"></div>
            </div>
        </article>

        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 id="runnerProfileTitle" class="rl_card_title">הפרופיל של המתאמן</h2>
                    <p class="rl_card_subtitle">השוואה לממוצע הרצים הפעילים בקבוצה באותה תקופה</p>
                </div>
            </div>

            <div id="profileBarsContainer" class="rl_profile_bars"></div>

            <div class="rl_shoes_divider"></div>
            <div class="rl_shoes_section">
                <div class="rl_shoes_header">שחיקת נעליים פעילות</div>
                <div id="profileShoesList" class="rl_shoes_list"></div>
            </div>
        </article>
    </section>
        </div>
    </div>

<div class="rl_mob_accordion" data-mob-sec="coach">
        <button type="button" class="rl_mob_sec_bar" onclick="toggleMobileDashSection(this);">
            <span class="rl_mob_sec_title_wrap"><span class="rl_mob_sec_icon">🏁</span><span class="rl_mob_sec_title">תוכנית מרוץ, מרוצי ביניים ומשוב מאמן</span></span>
            <span class="rl_mob_sec_chevron">▼</span>
        </button>
        <div class="rl_mob_sec_body">
    <!-- שורה 4: מרוץ מטרה + מרוצי ביניים נוספים + משוב והערות מאמן -->
    <section class="rl_dash_row_two">
        <article class="rl_dash_card">
            <div class="rl_card_head">
                <div>
                    <h2 id="racePlanCardTitle" class="rl_card_title">מרוץ מטרה ותוכנית מרוץ</h2>
                    <p id="predictedPaceLine" class="rl_predicted_highlight">קצב חזוי: --:-- דק׳/ק״מ</p>
                </div>
            </div>

            <div id="raceSplitsGrid" class="rl_splits_grid"></div>

            <div class="rl_coach_plan_box">
                <label for="coachRacePlanInput" class="rl_coach_plan_label">תוכנית מרוץ ודגשים מהמאמן:</label>
                <textarea id="coachRacePlanInput" class="rl_coach_plan_textarea" rows="4" placeholder="טרם הוזנה תוכנית מרוץ על ידי המאמן (קצבי פתיחה, חלוקת מאמץ, ג׳לים ושתייה)..."></textarea>
                <div id="coachPlanActions" class="rl_coach_plan_actions" style="display:none;">
                    <span id="coachPlanSaveMsg" class="rl_save_status"></span>
                    <button type="button" id="saveCoachPlanBtn" class="rl_save_pill_btn">שמירת תוכנית מאמן</button>
                </div>
            </div>

            <div class="rl_sec_races_divider"></div>
            <div class="rl_sec_races_section">
                <div class="rl_sec_races_head">
                    <div>
                        <h3 class="rl_sec_races_title">מרוצי ביניים ויעדים נוספים</h3>
                        <p class="rl_sec_races_sub">מרוצי הכנה או יעדים נוספים עם דגשים ייעודיים מהמאמן</p>
                    </div>
                    <button type="button" id="toggleAddSecRaceBtn" class="rl_sec_add_toggle_btn" style="display:none;">+ הוספת מרוץ נוסף</button>
                </div>

                <div id="addSecRaceForm" class="rl_sec_add_form" style="display:none;">
                    <div class="rl_sec_form_row">
                        <select id="secRaceSelect" class="rl_dash_select">
                            <option value="">-- בחירה מרשימת מרוצים / הקלדה חופשית --</option>
                        </select>
                        <input type="text" id="secRaceName" class="rl_dash_input" placeholder="שם המרוץ (למשל: חצי מרתון עמק המעיינות)">
                    </div>
                    <div class="rl_sec_form_row">
                        <label for="secRaceDistance">מרחק:</label>
                        <select id="secRaceDistance" class="rl_dash_select rl_dash_select_compact">
                            <option value="21.097">חצי מרתון (21.1)</option>
                            <option value="15">15 ק״מ</option>
                            <option value="10">10 ק״מ</option>
                            <option value="5">5 ק״מ</option>
                            <option value="42.195">מרתון (42.2)</option>
                        </select>

                        <label for="secRaceDate">תאריך:</label>
                        <input type="date" id="secRaceDate" class="rl_dash_input rl_dash_date">

                        <label for="secTargetPace">קצב יעד:</label>
                        <input type="text" id="secTargetPace" class="rl_dash_input rl_dash_pace" maxlength="5" placeholder="4:00">

                        <label for="secTargetTime">זמן יעד:</label>
                        <input type="text" id="secTargetTime" class="rl_dash_input rl_dash_time" maxlength="8" placeholder="01:24:23">
                    </div>
                    <div id="secCoachNotesInitWrap" class="rl_sec_form_row" style="display:none;">
                        <textarea id="secCoachNotesInit" class="rl_coach_plan_textarea" rows="2" placeholder="דגשים ראשוניים מהמאמן למרוץ זה (אופציונלי)..."></textarea>
                    </div>
                    <div class="rl_sec_form_actions">
                        <button type="button" id="cancelSecRaceBtn" class="rl_sec_cancel_btn">ביטול</button>
                        <button type="button" id="confirmAddSecRaceBtn" class="rl_save_pill_btn">הוספת מרוץ ✓</button>
                    </div>
                </div>

                <div id="secondaryRacesList" class="rl_sec_races_list"></div>
            </div>
        </article>

        <article class="rl_dash_card">
            <div class="rl_card_head rl_card_head_flex">
                <h2 class="rl_card_title">משוב והערות מאמן <span id="coachCommentsCountBadge" class="rl_coach_count_badge" style="display:none;"></span></h2>
                <div class="rl_comment_range_pills" role="group" aria-label="טווח הערות מאמן">
                    <button type="button" class="rl_c_pill" data-cdays="7">שבוע</button>
                    <button type="button" class="rl_c_pill active" data-cdays="30">חודש</button>
                    <button type="button" class="rl_c_pill" data-cdays="90">90 יום</button>
                    <button type="button" class="rl_c_pill" data-cdays="3650">כל ההערות</button>
                </div>
            </div>

            <div class="rl_insight_banner">
                <strong>סיכום ותובנות להמשך:</strong>
                <span id="coachInsightSummary">טוען ניתוח משובי מאמן...</span>
            </div>

            <div id="coachCommentsList" class="rl_coach_comments_list"></div>
            <div id="coachCommentsMoreWrap" class="rl_coach_more_wrap" style="display:none;"></div>
        </article>
    </section>
        </div>
    </div>

    <!-- חלון חיבור Apple Watch (Apple Fitness -> יומן רצי הבירה) -->
    <div id="appleWatchModalBackdrop" onclick="if(event.target===this) closeAppleWatchModal();" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.58); z-index:9999; align-items:center; justify-content:center; padding:16px; box-sizing:border-box;">
        <div style="width:100%; max-width:600px; max-height:90vh; overflow-y:auto; background:#ffffff; border-radius:20px; padding:24px 26px; box-shadow:0 24px 60px rgba(0,0,0,0.32); font-family:'Assistant',sans-serif; color:#1e1b4b; direction:rtl; text-align:right; box-sizing:border-box;">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; border-bottom:1px solid #f3e8ff; padding-bottom:12px; margin-bottom:14px;">
                <h2 style="margin:0; font-family:'Rubik',sans-serif; font-size:20px; font-weight:800; color:#2e1065;">🍎 חיבור Apple Watch (אפליקציית Fitness)</h2>
                <button type="button" onclick="closeAppleWatchModal();" style="width:30px; height:30px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; font-weight:800; cursor:pointer;">✕</button>
            </div>

            <p style="font-size:14.5px; line-height:1.55; color:#334155; margin:0 0 12px;">
                אימונים מ-<strong>Workout</strong> ב-Apple Watch נשמרים באפליקציית <strong>Fitness / Health</strong> באייפון שלך. העתק את הקישור האישי שלך והתקן את קיצור הדרך המוכן באייפון בלחיצה — ומאותו רגע כל אימון ימתין לך בראש היומן לאישור כמו בשעון Garmin.
            </p>

            <div style="background:#faf5ff; border:1px solid #d8b4fe; border-radius:14px; padding:12px 14px; margin-bottom:16px;">
                <label for="appleWebhookUrlInput" style="display:block; font-size:12.5px; font-weight:800; color:#4c1d95; margin-bottom:6px;">שלב 1 — העתק את כתובת הסנכרון האישית שלך (Webhook URL):</label>
                <div style="display:flex; gap:8px; align-items:center;">
                    <input type="text" id="appleWebhookUrlInput" readonly dir="ltr" style="flex:1; min-height:38px; padding:6px 10px; border:1px solid #c4b5fd; border-radius:10px; background:#ffffff; font-size:12.5px; font-family:monospace; color:#1e293b;">
                    <button type="button" id="copyAppleUrlBtn" onclick="copyAppleWebhookUrl();" class="rl_save_pill_btn" style="white-space:nowrap;">העתק קישור</button>
                </div>
                <div id="appleLastSyncNote" style="font-size:12px; color:#64748b; margin-top:6px;"></div>
            </div>

            <div style="background:#eff6ff; border:1px solid #93c5fd; border-radius:14px; padding:14px 16px; margin-bottom:12px; font-size:14px; line-height:1.6;">
                <strong style="color:#1e3a8a; display:block; margin-bottom:8px;">שלב 2 — התקנה מהירה באייפון בלחיצה אחת (מומלץ, חינם וללא אפליקציה חיצונית):</strong>
                <div style="margin-bottom:10px;">
                    <a href="https://www.icloud.com/shortcuts/cb66e5c6972b4c4c8ff59baa2081755b" target="_blank" rel="noopener noreferrer" onclick="copyAppleWebhookUrl();" style="display:inline-flex; align-items:center; justify-content:center; gap:8px; width:100%; box-sizing:border-box; padding:10px 16px; border-radius:12px; background:linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color:#ffffff !important; text-decoration:none; font-family:'Rubik',sans-serif; font-size:14.5px; font-weight:700; box-shadow:0 6px 16px rgba(37,99,235,0.24);">📲 התקן קיצור דרך מוכן לאייפון (Apple Shortcuts)</a>
                </div>
                <ol style="margin:0; padding-right:18px; color:#334155;">
                    <li>ודא שלחצת על <strong>העתק קישור</strong> בשלב 1 למעלה, ואז לחץ מהאייפון על הכפתור הכחול.</li>
                    <li>באפליקציית <strong>קיצורי דרך (Shortcuts)</strong> שתיפתח: לחץ <strong>הגדרת קיצור (Set Up Shortcut)</strong>, הדבק בתיבה את הקישור האישי שלך ולחץ <strong>הוספת קיצור (Add Shortcut)</strong>.</li>
                    <li>לחץ פעם אחת על הקיצור החדש להרצת בדיקה: אשר גישה ל-<strong>מרחק הליכה + ריצה</strong> בבריאות (Health), ובשליחה ל-<code>cp-runners.com</code> בחר <strong>אפשר תמיד (Always Allow)</strong>.</li>
                    <li><strong>לסנכרון אוטומטי בסיום כל אימון:</strong> בתחתית אפליקציית Shortcuts עבור ללשונית <strong>אוטומציה (Automation)</strong> ← לחץ <strong>+</strong> ← בחר <strong>יישום (App)</strong> ← סמן את <strong>כושר (Fitness)</strong> במצב <strong>נסגר (Is Closed)</strong> + <strong>הפעל באופן מיידי (Run Immediately)</strong> ← בחר בקיצור שהתקנת.</li>
                </ol>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:14px 16px; margin-bottom:16px; font-size:14px; line-height:1.55;">
                <strong style="color:#2e1065; display:block; margin-bottom:4px;">אפשרות חלופית (כולל דופק ממוצע/מקס׳ וטיפוס ברקע): Health Auto Export</strong>
                באפליקציית <strong>Health Auto Export</strong> באייפון: צור <em>New Automation → REST API</em>, הדבק את הקישור האישי משלב 1, סמן <strong>Workouts</strong> (פורמט JSON) והפעל סנכרון ברקע.
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding-top:8px; border-top:1px solid #f1f5f9;">
                <div style="display:flex; gap:8px;">
                    <button type="button" id="appleDisconnectBtn" onclick="disconnectAppleWatch();" style="padding:6px 13px; border-radius:999px; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c; font-size:12.5px; font-weight:700; cursor:pointer;">נתק שעון Apple</button>
                    <button type="button" onclick="regenerateAppleWatchToken();" style="padding:6px 13px; border-radius:999px; border:1px solid #cbd5e1; background:#ffffff; color:#475569; font-size:12.5px; font-weight:700; cursor:pointer;">החלף קישור סודי</button>
                </div>
                <button type="button" onclick="closeAppleWatchModal();" class="rl_save_pill_btn">סיום ✓</button>
            </div>
        </div>
    </div>
</main>

<script type="text/javascript">

var MOB_DASH_ACC_KEY = 'cpr_mob_dash_sections_v1';

function readMobDashPrefs() {
    try {
        var raw = localStorage.getItem(MOB_DASH_ACC_KEY);
        return raw ? (JSON.parse(raw) || {}) : {};
    } catch (_e) {
        return {};
    }
}

function saveMobDashPref(secKey, isOpen) {
    try {
        var prefs = readMobDashPrefs();
        prefs[secKey] = isOpen ? 1 : 0;
        localStorage.setItem(MOB_DASH_ACC_KEY, JSON.stringify(prefs));
    } catch (_e) {}
}

function syncMobToggleAllBtnLabel() {
    var $vis = $('.rl_mob_accordion').filter(function () { return $(this).css('display') !== 'none'; });
    var allOpen = true;
    $vis.each(function () {
        if (!$(this).hasClass('is-open')) allOpen = false;
    });
    $('#mobToggleAllSecBtn').text(allOpen ? 'כווץ את כל הנושאים' : 'פתח את כל הנושאים');
}

function redrawDashChartsIfVisible() {
    if (gDashState.chartsReady && gDashState.lastData) {
        setTimeout(function () {
            renderGoogleCharts(gDashState.lastData);
            renderUpcomingEventsCube(gDashState.lastData.upcoming_club_events || {});
        }, 40);
    }
}

function toggleMobileDashSection(btnEl) {
    var $acc = $(btnEl).closest('.rl_mob_accordion');
    if (!$acc.length) return;
    var willOpen = !$acc.hasClass('is-open');
    $acc.toggleClass('is-open', willOpen);
    var secKey = $acc.attr('data-mob-sec') || '';
    if (secKey) saveMobDashPref(secKey, willOpen);
    syncMobToggleAllBtnLabel();
    if (willOpen && (secKey === 'charts' || secKey === 'upcoming')) {
        redrawDashChartsIfVisible();
    }
}

function toggleAllMobileDashSections() {
    var $vis = $('.rl_mob_accordion').filter(function () { return $(this).css('display') !== 'none'; });
    var anyClosed = false;
    $vis.each(function () {
        if (!$(this).hasClass('is-open')) anyClosed = true;
    });
    $vis.each(function () {
        var $a = $(this);
        $a.toggleClass('is-open', anyClosed);
        var k = $a.attr('data-mob-sec') || '';
        if (k) saveMobDashPref(k, anyClosed);
    });
    syncMobToggleAllBtnLabel();
    if (anyClosed) {
        redrawDashChartsIfVisible();
    }
}

$(function () {
    var saved = readMobDashPrefs();
    $('.rl_mob_accordion').each(function () {
        var $a = $(this);
        var k = $a.attr('data-mob-sec') || '';
        if (k && saved.hasOwnProperty(k)) {
            $a.toggleClass('is-open', Number(saved[k]) === 1);
        }
    });
    syncMobToggleAllBtnLabel();
});

var memberId = <?php echo $loggedRunnerId; ?>;
var gDashState = {
    chartsReady: false,
    lastData: null,
    commentDays: 30,
    commentNextOffset: 0,
    permissions: { can_edit_goals: false, can_edit_coach_plan: false }
};

google.charts.load('current', { packages: ['corechart'] });
google.charts.setOnLoadCallback(function () {
    gDashState.chartsReady = true;
    if (gDashState.lastData) {
        renderGoogleCharts(gDashState.lastData);
        renderUpcomingEventsCube(gDashState.lastData.upcoming_club_events || {});
    }
});

function toIsoDate(d) {
    var m = ('0' + (d.getMonth() + 1)).slice(-2);
    var day = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + m + '-' + day;
}

function formatHebDayMonthYear(iso) {
    if (!iso) return '';
    var p = iso.split('-');
    if (p.length !== 3) return iso;
    return p[2] + '/' + p[1] + '/' + p[0];
}

function formatDistanceLabel(dist) {
    var n = Number(dist || 0);
    if (Math.abs(n - 42.195) < 0.2) return 'מרתון (42.2 ק״מ)';
    if (Math.abs(n - 21.097) < 0.2) return 'חצי מרתון (21.1 ק״מ)';
    return n + ' ק״מ';
}

function computeCountdownText(raceDateIso) {
    if (!raceDateIso) return '';
    var todayMid = new Date();
    todayMid.setHours(0, 0, 0, 0);
    var rParts = raceDateIso.split('-');
    if (rParts.length !== 3) return '';
    var raceMid = new Date(parseInt(rParts[0], 10), parseInt(rParts[1], 10) - 1, parseInt(rParts[2], 10));
    var diffDays = Math.round((raceMid.getTime() - todayMid.getTime()) / 86400000);
    if (diffDays > 0) {
        var weeks = (diffDays / 7).toFixed(1).replace('.0', '');
        return 'עוד ' + diffDays + ' ימים • ' + weeks + ' שבועות לזינוק';
    } else if (diffDays === 0) {
        return 'היום!';
    }
    return 'לפני ' + Math.abs(diffDays) + ' ימים';
}

function applyDatePreset(preset) {
    var end = new Date();
    var start = new Date();
    if (preset === 'ytd') {
        start = new Date(end.getFullYear(), 0, 1);
    } else {
        var days = parseInt(preset, 10) || 30;
        start.setDate(end.getDate() - (days - 1));
    }
    $('#dashStartDate').val(toIsoDate(start));
    $('#dashEndDate').val(toIsoDate(end));
}

function loadDashboard() {
    var runnerId = $('#users').val() || memberId;
    var startDate = $('#dashStartDate').val();
    var endDate = $('#dashEndDate').val();

    $.ajax({
        url: 'php/dashboard_api.php',
        dataType: 'json',
        data: {
            action: 'load',
            runner_id: runnerId,
            start_date: startDate,
            end_date: endDate,
            comment_days: gDashState.commentDays
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('שגיאה בטעינת הדשבורד: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            gDashState.lastData = res.data;
            gDashState.permissions = res.data.permissions || {};
            renderDashboard(res.data);
            loadDashboardTrainingPlan(runnerId);
        }
    });
}

function renderClubEventsAlertsAndCube(clubEventsData) {
    clubEventsData = clubEventsData || {};
    var alerts = clubEventsData.week_alerts || [];
    var $tray = $('#clubEventWeekAlertTray').empty();

    if (alerts.length) {
        $.each(alerts, function (_, ev) {
            var days = parseInt(ev.days_until, 10);
            var titleSafe = Utils.htmlEscape(ev.title || '');
            var locSafe = ev.location ? (' ב-<strong>' + Utils.htmlEscape(ev.location) + '</strong>') : '';
            var timeSafe = ev.event_time ? (' (בשעה ' + Utils.htmlEscape(ev.event_time) + ')') : '';
            var htmlMsg = '';

            if (days === 0) {
                htmlMsg = 'היום מתקיים האירוע <strong>' + titleSafe + '</strong>' + locSafe + timeSafe + '!';
            } else if (days === 1) {
                htmlMsg = 'מחר! עוד יום אחד לאירוע <strong>' + titleSafe + '</strong>' + locSafe + timeSafe;
            } else {
                htmlMsg = 'עוד <strong>' + days + '</strong> ימים לאירוע <strong>' + titleSafe + '</strong>' + locSafe + timeSafe;
            }

            var $alert = $('<div class="rl_club_event_alert"></div>');
            $alert.append('<span class="rl_club_event_alert_pill">🔔 אירוע מתקרב</span>');
            $alert.append($('<div class="rl_club_event_alert_msg"></div>').html(htmlMsg));
            $alert.append('<a class="rl_club_event_alert_link" href="upcoming_events.php">לפרטי האירוע ←</a>');
            $tray.append($alert);
        });
        $tray.show();
    } else {
        $tray.hide();
    }

    renderUpcomingEventsCube(clubEventsData);
    if (typeof window.syncTopBannersLayout === 'function') {
        window.syncTopBannersLayout();
    }
}

function renderUpcomingEventsCube(clubEventsData) {
    var topThree = (clubEventsData && clubEventsData.top_three) ? clubEventsData.top_three : [];
    var $wrap = $('#dashUpcomingContent').empty();

    if (!topThree.length) {
        $wrap.html('<div class="rl_empty_note">טרם נוספו אירועים קרובים בלוח המועדון. מנהל יכול להוסיף אירועים בטאב "אירועים קרובים".</div>');
        return;
    }

    var $layout = $('<div class="rl_upcoming_dash_layout"></div>');
    var $chartBox = $('<div id="dashUpcomingBarChart" class="rl_upcoming_gchart"></div>');
    var $cardsCol = $('<div class="rl_upcoming_cards_col"></div>');

    var catIcons = { race: '🏆', meetup: '🤝', training: '⚡', social: '🎉' };

    $.each(topThree, function (_, ev) {
        var days = parseInt(ev.days_until, 10);
        var isSoon = (days >= 0 && days <= 7);
        var cdLabel = (days === 0) ? 'היום!' : ((days === 1) ? 'מחר!' : ('עוד ' + days + ' ימים'));
        var icon = catIcons[ev.event_category] || '📅';

        var $mc = $('<div class="rl_up_mini_card"></div>').toggleClass('is-soon', isSoon);
        var $top = $('<div class="rl_up_mini_top"></div>');
        $top.append($('<span style="font-size:16px;"></span>').text(icon));
        $top.append($('<span class="rl_up_mini_cd"></span>').toggleClass('is-soon', isSoon).text(cdLabel));
        $mc.append($top);

        $mc.append($('<div class="rl_up_mini_title"></div>').text(ev.title));

        var metaLines = ['📅 ' + formatHebDayMonthYear(ev.event_date) + (ev.event_time ? (' • ' + ev.event_time) : '')];
        if (ev.location) {
            metaLines.push('📍 ' + ev.location);
        }
        $mc.append($('<div class="rl_up_mini_meta"></div>').html(Utils.htmlEscape(metaLines.join('\n')).replace(/\n/g, '<br>')));

        if (ev.details) {
            $mc.append($('<div class="rl_up_mini_details"></div>').text(ev.details));
        }
        $cardsCol.append($mc);
    });

    $layout.append($chartBox).append($cardsCol);
    $wrap.append($layout);

    if (gDashState.chartsReady && window.google && google.visualization) {
        var rows = [['אירוע', 'ימים עד האירוע', { role: 'style' }, { role: 'annotation' }]];
        $.each(topThree, function (_, ev) {
            var dVal = Math.max(0, parseInt(ev.days_until, 10) || 0);
            var barColor = (dVal <= 7) ? '#d91b82' : '#7c3aed';
            var ann = (dVal === 0) ? 'היום!' : (dVal + ' ימים');
            var shortTitle = String(ev.title || '').length > 22 ? (String(ev.title).slice(0, 21) + '…') : String(ev.title);
            rows.push([shortTitle, dVal, barColor, ann]);
        });
        var dt = google.visualization.arrayToDataTable(rows);
        new google.visualization.BarChart($chartBox[0]).draw(dt, {
            fontName: 'Assistant',
            fontSize: 12,
            backgroundColor: 'transparent',
            legend: 'none',
            chartArea: { left: 32, right: 115, top: 14, bottom: 28, width: '60%', height: '78%' },
            hAxis: { minValue: 0, title: 'ימים עד האירוע', titleTextStyle: { italic: false, color: '#6b21a8', fontSize: 11 }, gridlines: { color: '#f3e8ff', count: 5 } },
            vAxis: { textStyle: { color: '#2e1065', bold: true, fontSize: 12 } },
            bar: { groupWidth: '56%' },
            annotations: { alwaysOutside: true, textStyle: { fontSize: 11, bold: true, color: '#4c1d95' } }
        });
    }
}


var gDashPlanWeekOffset = 0;

function loadDashboardTrainingPlan(runnerId) {
    runnerId = runnerId || ($('#users').val() || memberId);
    $.ajax({
        url: 'php/training_plans_api.php',
        dataType: 'json',
        cache: false,
        data: {
            action: 'list_plans',
            runner_id: runnerId,
            week_offset: gDashPlanWeekOffset
        },
        success: function (res) {
            if (!res || !res.status || res.status.ecode !== 1 || !res.data) {
                $('#dashTrainingPlanCard').hide(); $('#mobPlanAccordionWrap').hide();
                return;
            }
            renderDashboardTrainingPlan(res.data, runnerId);
        },
        error: function () {
            $('#dashTrainingPlanCard').hide(); $('#mobPlanAccordionWrap').hide();
        }
    });
}

function renderDashboardTrainingPlan(tpData, runnerId) {
    var plans = tpData.plans || [];
    var snap = tpData.active_snapshot || null;
    var isStaff = !!tpData.is_staff; // רק מאמן ואדמין רשאים לשייך או להחליף תוכנית אימון!
    var canPushGarmin = (Number(runnerId) === Number(memberId)) || isStaff; // המתאמן עצמו (או מאמן/אדמין) יכול לדחוף את אימוני התוכנית המשויכת לשעון ה-Garmin שלו
    var $card = $('#dashTrainingPlanCard');
    var $mount = $('#dashTrainingPlanMount').empty();

    // אם למתאמן אין תוכנית משויכת כרגע:
    // - מתאמן רגיל: לא מוצגת קוביית בחירת תוכנית כלל (השיוך נעשה ע"י המאמן/אדמין בלבד)
    // - מאמן / אדמין: מוצג סרגל מהיר לשיוך המתאמן לתוכנית או מעבר לבניית תוכנית
    if (!snap || !snap.plan) {
        if (!isStaff) {
            $card.hide(); $('#mobPlanAccordionWrap').hide();
            return;
        }
        if (!plans.length) {
            $mount.html(
                '<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">' +
                    '<div><strong style="font-family:Rubik,sans-serif; color:#2e1065; font-size:16px;">📋 תוכניות אימון קבוצתיות</strong>' +
                    '<div style="font-size:13px; color:#64748b;">טרם נוצרו תוכניות אימון פעילות. בנה תוכנית אימון עם מרוץ מטרה ואימונים יומיים לשיוך למתאמנים.</div></div>' +
                    '<button type="button" class="rl_save_pill_btn" onclick="window.location.href=\'training_plans.php\';">+ בניית תוכנית אימון ←</button>' +
                '</div>'
            );
            $card.show(); $('#mobPlanAccordionWrap').show();
            return;
        }

        var $selEmpty = $('<select id="dashQuickPlanSelect" class="rl_dash_select" style="min-width:210px;"></select>');
        $selEmpty.append('<option value="0">-- בחר תוכנית לשיוך למתאמן --</option>');
        $.each(plans, function (_, pl) {
            $selEmpty.append($('<option></option>').val(pl.id).text(pl.plan_name + (pl.target_race_name ? (' (' + pl.target_race_name + ')') : '')));
        });

        var $emptyWrap = $('<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;"></div>');
        $emptyWrap.append(
            '<div>' +
                '<strong style="font-family:Rubik,sans-serif; font-size:16.5px; color:#2e1065;">📋 שיוך מתאמן לתוכנית אימון (מאמן / אדמין)</strong>' +
                '<div style="font-size:13.5px; color:#64748b; margin-top:2px;">למתאמן זה טרם שויכה תוכנית אימון. בחר תוכנית מהרשימה כדי לשייך אותו:</div>' +
            '</div>'
        );
        var $pickRow = $('<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;"></div>');
        var $applyBtn = $('<button type="button" class="rl_save_pill_btn">שייך לתוכנית ✓</button>');
        $applyBtn.on('click', function () {
            var chosen = parseInt($('#dashQuickPlanSelect').val(), 10) || 0;
            if (!chosen) { alert('נא לבחור תוכנית מהרשימה.'); return; }
            assignPlanFromDashboard(runnerId, chosen);
        });
        $pickRow.append($selEmpty, $applyBtn, '<a href="training_plans.php" class="rl_up_all_link">ניהול כל התוכניות ←</a>');
        $emptyWrap.append($pickRow);
        $mount.append($emptyWrap);
        $card.show(); $('#mobPlanAccordionWrap').show();
        return;
    }

    $card.show(); $('#mobPlanAccordionWrap').show();

    var p = snap.plan;
    var curPlanId = Number(p.id) || 0;
    var $topHead = $('<div class="rl_card_head rl_card_head_flex" style="margin-bottom:12px;"></div>');
    var $leftInfo = $('<div></div>');
    $leftInfo.append($('<h2 class="rl_card_title" style="margin:0;"></h2>').text('📋 תוכנית האימונים: ' + p.plan_name + ' (שבוע ' + p.current_week_num + ' מתוך ' + p.total_weeks + ')'));
    $leftInfo.append($('<p class="rl_card_subtitle" style="margin:2px 0 0;"></p>').text('שבוע ' + snap.week_label + ' • סה״כ מתוכנן השבוע: ' + snap.planned_week_km + ' ק״מ'));
    $topHead.append($leftInfo);

    var $rightControls = $('<div style="display:flex; align-items:center; gap:7px; flex-wrap:wrap;"></div>');
    var $prevW = $('<button type="button" class="rl_preset_btn" title="שבוע קודם בתוכנית">שבוע קודם →</button>').on('click', function () { gDashPlanWeekOffset--; loadDashboardTrainingPlan(runnerId); });
    var $currW = $('<button type="button" class="rl_preset_btn' + (gDashPlanWeekOffset === 0 ? ' active' : '') + '">השבוע</button>').on('click', function () { gDashPlanWeekOffset = 0; loadDashboardTrainingPlan(runnerId); });
    var $nextW = $('<button type="button" class="rl_preset_btn" title="שבוע הבא בתוכנית">← שבוע הבא</button>').on('click', function () { gDashPlanWeekOffset++; loadDashboardTrainingPlan(runnerId); });
    $rightControls.append($prevW, $currW, $nextW);

    // רק מאמן ואדמין רואים את בורר החלפת / הסרת השיוך של התוכנית
    if (isStaff && plans.length > 0) {
        var $selHtml = $('<select id="dashQuickPlanSelect" class="rl_dash_select" style="min-width:210px;" title="שינוי שיוך תוכנית (מאמן/אדמין בלבד)"></select>');
        $selHtml.append('<option value="0">-- הסר שיוך מתוכנית --</option>');
        $.each(plans, function (_, pl) {
            $selHtml.append($('<option></option>').val(pl.id).text(pl.plan_name + (pl.target_race_name ? (' (' + pl.target_race_name + ')') : '')));
        });
        $selHtml.val(String(curPlanId));
        $selHtml.on('change', function () {
            var nextPid = parseInt($(this).val(), 10) || 0;
            if (nextPid === curPlanId) return;
            var msg = nextPid > 0 ? 'להעביר את המתאמן לתוכנית האימון שנבחרה? (התוכנית הקודמת תוחלף ומרוץ המטרה יעודכן בדשבורד)' : 'להסיר את שיוך המתאמן מתוכנית האימון הנוכחית?';
            if (!confirm(msg)) {
                $(this).val(String(curPlanId));
                return;
            }
            assignPlanFromDashboard(runnerId, nextPid);
        });
        $rightControls.append($selHtml);
    }
    $rightControls.append('<a href="training_plans.php?plan_id=' + p.id + '" class="rl_up_all_link">לוח התוכנית המלא ←</a>');
    $topHead.append($rightControls);
    $mount.append($topHead);

    // באנר אימון היום + כפתורי Garmin Push
    var todayW = snap.today_workouts || [];
    var $todayBar = $('<div class="rl_plan_today_banner"></div>');
    if (todayW.length) {
        var tw0 = todayW[0];
        var tDesc = tw0.title + (tw0.planned_distance_km > 0 ? (' • ' + tw0.planned_distance_km + ' ק״מ') : '') + (tw0.target_pace_hint ? (' • ' + tw0.target_pace_hint) : '');
        var $tLeft = $('<div style="flex:1; min-width:220px;"></div>');
        $tLeft.append('<div style="font-size:12px; font-weight:800; color:#fde047;">🏃 האימון המתוכנן להיום (' + formatHebDayMonthYear(snap.today_date) + ')' + (tw0.logged_done ? ' — ✓ בוצע והוזן ביומן!' : '') + '</div>');
        $tLeft.append($('<div style="font-family:Rubik,sans-serif; font-size:17px; font-weight:800; margin-top:2px;"></div>').text(tDesc));
        if (tw0.details) {
            $tLeft.append($('<div style="font-size:13.5px; color:#f3e8ff; margin-top:3px;"></div>').text(tw0.details));
        }
        $todayBar.append($tLeft);
    } else {
        $todayBar.append('<div style="font-size:15px; font-weight:700;">🧘 היום (' + formatHebDayMonthYear(snap.today_date) + '): יום מנוחה / ללא אימון רשום בתוכנית</div>');
    }

    if (canPushGarmin) {
        var $gBtns = $('<div style="display:flex; gap:7px; flex-wrap:wrap;"></div>');
        if (todayW.length) {
            var $pDay = $('<button type="button" class="rl_plan_garmin_btn">⌚ שלח אימון היום ל-Garmin</button>');
            $pDay.on('click', function () { pushDashboardPlanToGarmin(runnerId, 'day', todayW[0].id); });
            $gBtns.append($pDay);
        }
        var $pWk = $('<button type="button" class="rl_plan_garmin_btn">⌚ שלח כל השבוע ל-Garmin</button>');
        $pWk.on('click', function () { pushDashboardPlanToGarmin(runnerId, 'week', 0); });
        $gBtns.append($pWk);
        $todayBar.append($gBtns);
    }
    $mount.append($todayBar);

    // פס 7 הימים של השבוע בתוכנית
    var $strip = $('<div class="rl_plan_week_strip"></div>');
    $.each(snap.week_days || [], function (_, dayObj) {
        var $dBox = $('<div class="rl_plan_day_box"></div>')
            .toggleClass('is-today', !!dayObj.is_today)
            .toggleClass('is-done', !!dayObj.logged_done);

        var headBadge = dayObj.logged_done
            ? ('<span style="color:#15803d; font-size:11px; font-weight:800;">✓ ' + dayObj.logged_km + ' ק״מ</span>')
            : (dayObj.is_today ? '<span style="color:#be185d; font-size:11px; font-weight:800;">היום</span>' : '');
        $dBox.append('<div style="display:flex; justify-content:space-between; font-size:12px; font-weight:800; color:#475569;"><span>' + dayObj.day_name + ' ' + dayObj.date_short + '</span>' + headBadge + '</div>');

        if (!dayObj.workouts || !dayObj.workouts.length) {
            $dBox.append('<div style="font-size:12px; color:#94a3b8; margin-top:6px;">מנוחה</div>');
        } else {
            $.each(dayObj.workouts, function (__, w) {
                $dBox.append($('<div style="font-family:Rubik,sans-serif; font-size:13px; font-weight:800; color:#2e1065; margin-top:3px;"></div>').text(w.title));
                var mBits = [];
                if (w.planned_distance_km > 0) mBits.push(w.planned_distance_km + ' ק״מ');
                if (w.target_pace_hint) mBits.push(w.target_pace_hint);
                if (mBits.length) {
                    $dBox.append($('<div style="font-size:11.5px; font-weight:800; color:#6d28d9;"></div>').text(mBits.join(' • ')));
                }
                if (w.details) {
                    $dBox.append($('<div style="font-size:11.5px; color:#475569; line-height:1.35;"></div>').text(w.details));
                }
            });
        }
        $strip.append($dBox);
    });
    $mount.append($strip);
}

function assignPlanFromDashboard(runnerId, planId) {
    $.post('php/training_plans_api.php', {
        action: 'assign_plan',
        runner_id: runnerId,
        plan_id: planId,
        sync_races: 1
    }, function (res) {
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('השיוך נכשל: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        gDashPlanWeekOffset = 0;
        loadDashboard();
    }, 'json');
}

function pushDashboardPlanToGarmin(runnerId, scope, workoutId) {
    $.post('php/training_plans_api.php', {
        action: 'push_to_garmin',
        runner_id: runnerId,
        scope: scope,
        plan_workout_id: workoutId || 0
    }, function (res) {
        if (!res || !res.status || res.status.ecode !== 1) {
            alert((res && res.status && res.status.emessage) ? res.status.emessage : 'דחיפת האימון ל-Garmin לא הושלמה.');
            return;
        }
        alert('✓ נשלחו בהצלחה ' + (res.data.pushed_count || 1) + ' אימונים מתוכננים לשעון ה-Garmin! הם יופיעו בלוח השנה של השעון בסנכרון הקרוב.');
        loadDashboardTrainingPlan(runnerId);
    }, 'json');
}

function renderDashboard(d) {
    renderClubEventsAlertsAndCube(d.upcoming_club_events || {});

    var $raceSel = $('#goalRaceSelect');
    var $secSel = $('#secRaceSelect');
    $raceSel.find('option:not(:first)').remove();
    $secSel.find('option:not(:first)').remove();

    $.each(d.races_list || [], function (_, r) {
        var label = r.race_name + (r.race_date ? ' (' + formatHebDayMonthYear(r.race_date) + ')' : '');
        var $opt1 = $('<option></option>').val(r.id).attr('data-name', r.race_name).attr('data-date', r.race_date || '').text(label);
        var $opt2 = $opt1.clone();
        $raceSel.append($opt1);
        $secSel.append($opt2);
    });

    if (d.goals.target_race_id) {
        $raceSel.val(String(d.goals.target_race_id));
    } else {
        $raceSel.val('');
    }

    $('#goalRaceName').val(d.goals.target_race_name || '');
    $('#goalRaceDate').val(d.goals.target_race_date || '');
    $('#goalRaceDistance').val(String(d.goals.target_race_distance || 42.195));
    $('#goalWeeklyKm').val(d.goals.weekly_km_goal);
    $('#goalTargetPace').val(d.goals.target_pace_str);
    $('#goalTargetTime').val(d.goals.target_time_str);

    var canEditGoals = d.permissions.can_edit_goals;
    var canEditPlan = d.permissions.can_edit_coach_plan;

    $('#goalRaceSelect, #goalRaceName, #goalRaceDate, #goalRaceDistance, #goalWeeklyKm, #goalTargetPace, #goalTargetTime').prop('disabled', !canEditGoals);
    $('#saveGoalsBtn').toggle(!!canEditGoals);
    $('#toggleAddSecRaceBtn').toggle(!!canEditGoals);
    $('#secCoachNotesInitWrap').toggle(!!canEditPlan);
    if (!canEditGoals) {
        $('#addSecRaceForm').hide();
    }

    var raceTitle = $.trim(d.goals.target_race_name || '');
    var raceDateIso = d.goals.target_race_date || '';
    var titleText = 'דשבורד אישי';
    if (raceTitle) {
        titleText += ' • לקראת ' + raceTitle + (raceDateIso ? ' (' + formatHebDayMonthYear(raceDateIso) + ')' : '');
    }
    $('#dashMainTitle').text(titleText);

    var $cd = $('#dashCountdownBadge');
    var cdTxt = computeCountdownText(raceDateIso);
    if (cdTxt) {
        $cd.text(cdTxt).show();
    } else {
        $cd.hide();
    }

    $('#dashPeriodLabel').text(
        'טווח ניתוח: ' + formatHebDayMonthYear(d.period.start_date) + ' עד ' + formatHebDayMonthYear(d.period.end_date) +
        ' (' + d.period.days + ' ימים)'
    );

    var wkKm = Number(d.kpis.curr_week_km || 0);
    var wkGoal = Math.max(1, Number(d.goals.weekly_km_goal || 80));
    var wkPct = Math.round((wkKm / wkGoal) * 100);
    $('#kpiWeeklyKm').text(wkKm.toFixed(1));
    $('#kpiWeeklySub').text(wkPct + '% מיעד שבועי (' + wkGoal + ' ק״מ) • השבוע הנוכחי');
    $('#kpiWeeklyBar').css('width', Math.min(100, wkPct) + '%');
    var prevWk = Number(d.kpis.prev_week_km || 0);
    if (prevWk > 0) {
        var deltaWk = Math.round(((wkKm - prevWk) / prevWk) * 100);
        $('#kpiWeeklyDelta').text((deltaWk >= 0 ? '+' : '') + deltaWk + '% לעומת שבוע קודם (' + prevWk.toFixed(1) + ' ק״מ)');
    } else {
        $('#kpiWeeklyDelta').text('שבוע קודם: 0.0 ק״מ');
    }

    $('#kpiWorkoutCount').text(d.kpis.workout_count);
    $('#kpiConsistencySub').text(d.kpis.workouts_per_week + ' אימונים לשבוע בממוצע • ' + d.kpis.active_days_count + ' ימים פעילים');
    $('#kpiPeriodTotalFoot').text('סה״כ בתקופה שנבחרה: ' + Number(d.kpis.period_total_km).toFixed(1) + ' ק״מ');
    renderConsistencyDots(d.period.start_date, d.period.end_date, d.kpis.active_days_map || {});

    $('#kpiAvgPace').text(d.kpis.avg_pace_str || '--:--');
    var rpeVal = Number(d.kpis.avg_rpe || 0);
    if (rpeVal > 0) {
        var rpeLabel = d.kpis.avg_rpe_label || (rpeVal < 3.5 ? 'קל' : (rpeVal < 6.5 ? 'בינוני' : (rpeVal < 9.5 ? 'קשה' : 'מאמץ מקסימלי')));
        $('#kpiRpeSub').text('מאמץ ממוצע: ' + rpeVal + ' - ' + rpeLabel + ' (' + d.kpis.rpe_rated_count + ' אימונים מדורגים)');
        var rpePos = Math.min(96, Math.max(4, ((rpeVal - 1) / 9) * 100));
        $('#kpiRpeMarker').css('right', rpePos + '%').show();
    } else if (d.kpis.rpe_default_only) {
        $('#kpiRpeSub').text('מאמץ: לא דורג ידנית בתקופה (ברירת מחדל 1)');
        $('#kpiRpeMarker').hide();
    } else {
        $('#kpiRpeSub').text('לא הוזן דירוג מאמץ בתקופה');
        $('#kpiRpeMarker').hide();
    }
    $('#kpiPulseFoot').text(d.kpis.avg_pulse > 0 ? ('דופק ממוצע בתקופה: ' + d.kpis.avg_pulse + ' bpm') : 'אין נתוני דופק בתקופה');

    $('#kpiLongestRun').text(Number(d.kpis.longest_run_km || 0).toFixed(1));
    $('#kpiElevSub').text('טיפוס מצטבר בתקופה: +' + Number(d.kpis.elevation_total || 0).toLocaleString('en-US') + ' מ׳');
    renderElevationSparkline(d.kpis.elevation_points || []);

    var raceSuffix = raceTitle ? (' • ' + raceTitle) : '';
    $('#readinessCardTitle').text('עמידה ביעד וקצבי מטרה' + raceSuffix);
    $('#readinessCardSub').text('יעד קצב מטרה: ' + d.goals.target_pace_str + ' דק׳/ק״מ (זמן יעד למרחק: ' + d.goals.target_time_str + ')');
    $('#readinessPctTxt').text(d.charts.readiness_pct + '%');
    $('#readinessBarFill').css('width', Math.min(100, d.charts.readiness_pct) + '%');
    renderPaceZones(d.charts.zones_pct);

    $('#runnerProfileTitle').text('הפרופיל של ' + d.runner.name);
    renderProfileComparison(d.profile_comparison, d.period.days);
    renderActiveShoes(d.profile_comparison.shoes || []);

    $('#racePlanCardTitle').text('מרוץ מטרה ותוכנית מרוץ' + raceSuffix);
    if (d.race_prediction.predicted_pace_sec > 0) {
        $('#predictedPaceLine').text(
            'קצב חזוי לפי אימוני התקופה: ' + d.race_prediction.predicted_pace_str +
            ' דק׳/ק״מ (זמן חזוי: ' + d.race_prediction.predicted_time_str + ')'
        );
    } else {
        $('#predictedPaceLine').text('קצב חזוי: יחושב אוטומטית לאחר הזנת ריצות מדודות של 5 ק״מ ומעלה');
    }
    renderRaceSplits(d.race_prediction.splits || []);

    $('#coachRacePlanInput')
        .val(d.goals.coach_race_plan || '')
        .prop('readonly', !canEditPlan);
    $('#coachPlanActions').toggle(!!canEditPlan);

    renderSecondaryRaces(d.secondary_races || [], canEditGoals, canEditPlan);
    renderCoachFeedback(d.coach_feedback);

    if (gDashState.chartsReady) {
        renderGoogleCharts(d);
    }
}

function renderSecondaryRaces(list, canEditGoals, canEditPlan) {
    var $c = $('#secondaryRacesList').empty();
    if (!list.length) {
        $c.append('<div class="rl_empty_note">טרם נוספו מרוצי ביניים או מרוצי מטרה נוספים.</div>');
        return;
    }

    $.each(list, function (_, r) {
        var cd = computeCountdownText(r.race_date);
        var metaParts = [formatDistanceLabel(r.race_distance)];
        if (r.race_date) metaParts.push(formatHebDayMonthYear(r.race_date));
        if (r.target_pace_str) metaParts.push('קצב יעד: ' + r.target_pace_str + ' דק׳/ק״מ' + (r.target_time_str ? ' (' + r.target_time_str + ')' : ''));

        var $item = $('<div class="rl_sec_race_card"></div>');
        var $top = $('<div class="rl_sec_race_top"></div>');
        var $titleWrap = $('<div class="rl_sec_race_title_wrap"></div>');
        $titleWrap.append($('<strong class="rl_sec_race_name"></strong>').text(r.race_name));
        if (cd) {
            $titleWrap.append($('<span class="rl_sec_race_cd"></span>').text(cd));
        }
        $top.append($titleWrap);

        if (canEditGoals) {
            var $delBtn = $('<button type="button" class="rl_sec_del_btn" title="הסרת מרוץ">הסר ✕</button>');
            $delBtn.on('click', function () {
                deleteSecondaryRace(r.id, r.race_name);
            });
            $top.append($delBtn);
        }
        $item.append($top);
        $item.append($('<div class="rl_sec_race_meta"></div>').text(metaParts.join(' • ')));

        var $notesWrap = $('<div class="rl_sec_notes_wrap"></div>');
        $notesWrap.append('<label class="rl_sec_notes_label">דגשים והערות מאמן למרוץ זה:</label>');
        var $ta = $('<textarea class="rl_coach_plan_textarea rl_sec_textarea" rows="2" placeholder="טרם הוזנו דגשי מאמן למרוץ זה..."></textarea>')
            .val(r.coach_notes || '')
            .prop('readonly', !canEditPlan);
        $notesWrap.append($ta);

        if (canEditPlan) {
            var $act = $('<div class="rl_coach_plan_actions"></div>');
            var $status = $('<span class="rl_save_status"></span>');
            var $saveBtn = $('<button type="button" class="rl_save_pill_btn rl_btn_sm">שמירת הערת מאמן</button>');
            $saveBtn.on('click', function () {
                saveSecondaryCoachNotes(r.id, $ta.val(), $status);
            });
            $act.append($status).append($saveBtn);
            $notesWrap.append($act);
        }

        $item.append($notesWrap);
        $c.append($item);
    });
}

function addSecondaryRace() {
    var name = $.trim($('#secRaceName').val());
    if (!name) {
        alert('יש להזין שם מרוץ');
        return;
    }
    syncPaceAndTimePair('#secTargetPace', '#secTargetTime', '#secRaceDistance', 'ifPaceInvalid');
    var paceVal = $.trim($('#secTargetPace').val());
    if (paceVal && !/^\d{1,2}:[0-5]\d$/.test(paceVal)) {
        alert('פורמט קצב היעד אינו תקין (יש להזין למשל 4:00, או להשאיר ריק)');
        return;
    }

    $.ajax({
        url: 'php/dashboard_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'add_secondary_race',
            runner_id: $('#users').val() || memberId,
            race_name: name,
            race_date: $('#secRaceDate').val(),
            race_distance: $('#secRaceDistance').val(),
            target_pace: paceVal,
            coach_notes: $('#secCoachNotesInit').val()
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('הוספת המרוץ נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            $('#secRaceSelect').val('');
            $('#secRaceName, #secRaceDate, #secTargetPace, #secTargetTime, #secCoachNotesInit').val('');
            $('#addSecRaceForm').slideUp(150);
            renderSecondaryRaces(res.data.secondary_races || [], gDashState.permissions.can_edit_goals, gDashState.permissions.can_edit_coach_plan);
        }
    });
}

function deleteSecondaryRace(secId, raceName) {
    if (!confirm('להסיר את "' + raceName + '" מרשימת המרוצים הנוספים?')) {
        return;
    }
    $.ajax({
        url: 'php/dashboard_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'delete_secondary_race',
            sec_race_id: secId
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('המחיקה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            renderSecondaryRaces(res.data.secondary_races || [], gDashState.permissions.can_edit_goals, gDashState.permissions.can_edit_coach_plan);
        }
    });
}

function saveSecondaryCoachNotes(secId, notes, $statusEl) {
    $statusEl.text('שומר...');
    $.ajax({
        url: 'php/dashboard_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_secondary_coach_notes',
            sec_race_id: secId,
            coach_notes: notes
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                $statusEl.text('');
                alert('שמירת ההערה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            $statusEl.text('נשמר ✓');
            setTimeout(function () { $statusEl.text(''); }, 2500);
        }
    });
}

function renderConsistencyDots(startIso, endIso, activeMap) {
    var $box = $('#kpiConsistencyDots').empty();
    var end = new Date(endIso + 'T12:00:00');
    var start = new Date(end);
    start.setDate(end.getDate() - 27);
    for (var d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
        var key = toIsoDate(d);
        var km = activeMap[key] || 0;
        var cls = 'rl_dot' + (km > 0 ? (km >= 18 ? ' rl_dot_strong' : ' rl_dot_on') : '');
        $box.append($('<span></span>').addClass(cls).attr('title', formatHebDayMonthYear(key) + (km ? ': ' + km + ' ק״מ' : ': מנוחה')));
    }
}

function renderElevationSparkline(points) {
    var svg = document.getElementById('kpiElevSparkline');
    if (!svg) return;
    while (svg.firstChild) svg.removeChild(svg.firstChild);
    if (!points || points.length < 2) return;

    var vals = $.map(points, function (p) { return Number(p.elev || p.km || 0); });
    var maxV = Math.max.apply(null, vals.concat([10]));
    var coords = [];
    for (var i = 0; i < vals.length; i++) {
        var x = Math.round((i / (vals.length - 1)) * 216) + 2;
        var y = Math.round(34 - ((vals[i] / maxV) * 28));
        coords.push(x + ',' + y);
    }
    var ns = 'http://www.w3.org/2000/svg';
    var poly = document.createElementNS(ns, 'polyline');
    poly.setAttribute('fill', 'none');
    poly.setAttribute('stroke', '#d91b82');
    poly.setAttribute('stroke-width', '2.5');
    poly.setAttribute('points', coords.join(' '));
    svg.appendChild(poly);
}

function renderPaceZones(z) {
    var $bar = $('#zonesStackedBar').empty();
    var $leg = $('#zonesLegendGrid').empty();
    var items = [
        { key: 'z12', label: 'אירובי / ריצה קלה', pct: z.z12 || 0, color: '#a855f7' },
        { key: 'z3',  label: 'סביב קצב מטרה',     pct: z.z3  || 0, color: '#6d28d9' },
        { key: 'z4',  label: 'קצב סף / טמפו',     pct: z.z4  || 0, color: '#d91b82' },
        { key: 'z5',  label: 'אינטרוולים / מהירות', pct: z.z5 || 0, color: '#be185d' }
    ];
    $.each(items, function (_, it) {
        if (it.pct > 0) {
            $bar.append($('<span></span>').css({ width: it.pct + '%', background: it.color }).attr('title', it.label + ': ' + it.pct + '%'));
        }
        $leg.append(
            '<div class="rl_zone_item">' +
                '<span class="rl_zone_dot" style="background:' + it.color + ';"></span>' +
                '<span class="rl_zone_name">' + it.label + ':</span> ' +
                '<strong>' + it.pct + '%</strong>' +
            '</div>'
        );
    });
}

function renderProfileComparison(pc, periodDays) {
    var $c = $('#profileBarsContainer').empty();
    var periodLabel = (periodDays >= 28 && periodDays <= 32) ? 'ק״מ חודשי' : ('ק״מ בתקופה (' + periodDays + ' יום)');

    function addCompRow(label, runnerValTxt, teamValTxt, pctFill, diffBadgeTxt) {
        $c.append(
            '<div class="rl_prof_row">' +
                '<div class="rl_prof_label">' + label + '</div>' +
                '<div class="rl_prof_runner_val">' + runnerValTxt + '</div>' +
                '<div class="rl_prof_track"><div class="rl_prof_fill" style="width:' + Math.min(100, Math.max(6, pctFill)) + '%;"></div></div>' +
                '<div class="rl_prof_team_val" title="ממוצע הקבוצה">' + teamValTxt + '</div>' +
                '<div class="rl_prof_diff">' + diffBadgeTxt + '</div>' +
            '</div>'
        );
    }

    var maxPeriod = Math.max(pc.runner_period_km, pc.team_period_km, 1);
    var pDiff = pc.team_period_km > 0 ? Math.round(((pc.runner_period_km - pc.team_period_km) / pc.team_period_km) * 100) : 0;
    addCompRow(periodLabel, pc.runner_period_km + ' ק״מ', 'קבוצה: ' + pc.team_period_km, Math.round((pc.runner_period_km / maxPeriod) * 100), (pDiff >= 0 ? '+' : '') + pDiff + '%');

    var maxWeek = Math.max(pc.runner_week_km, pc.team_week_km, 1);
    var wDiff = pc.team_week_km > 0 ? Math.round(((pc.runner_week_km - pc.team_week_km) / pc.team_week_km) * 100) : 0;
    addCompRow('ק״מ שבועי', pc.runner_week_km + ' ק״מ', 'קבוצה: ' + pc.team_week_km, Math.round((pc.runner_week_km / maxWeek) * 100), (wDiff >= 0 ? '+' : '') + wDiff + '%');

    var paceFill = (pc.runner_pace_sec > 0 && pc.team_pace_sec > 0) ? Math.min(100, Math.round((pc.team_pace_sec / pc.runner_pace_sec) * 75)) : 50;
    addCompRow('קצב ממוצע', pc.runner_pace_str, 'קבוצה: ' + pc.team_pace_str, paceFill, '');

    var rpeFill = pc.runner_rpe > 0 ? Math.round((pc.runner_rpe / 10) * 100) : 8;
    addCompRow('עומס אימונים', pc.runner_rpe || '--', 'קבוצה: ' + (pc.team_rpe || '--'), rpeFill, '');
}

function renderActiveShoes(shoes) {
    var $list = $('#profileShoesList').empty();
    if (!shoes.length) {
        $list.append('<div class="rl_empty_note">אין נעליים פעילות מוגדרות למתאמן זה.</div>');
        return;
    }
    var maxShoeKm = 800;
    $.each(shoes, function (_, s) {
        var km = Number(s.distance || 0);
        var pct = Math.min(100, Math.round((km / maxShoeKm) * 100));
        $list.append(
            '<div class="rl_shoe_item">' +
                '<div class="rl_shoe_meta"><strong>' + Utils.htmlEscape(s.name) + '</strong><span>' + km.toFixed(0) + ' / ' + maxShoeKm + ' ק״מ (' + pct + '%)</span></div>' +
                '<div class="rl_progress_track"><div class="rl_progress_fill" style="width:' + pct + '%;"></div></div>' +
            '</div>'
        );
    });
}

function renderRaceSplits(splits) {
    var $g = $('#raceSplitsGrid').empty();
    $.each(splits, function (_, sp) {
        $g.append(
            '<div class="rl_split_chip">' +
                '<span class="rl_split_seg">' + sp.segment + '</span>' +
                '<strong class="rl_split_pace">' + sp.pace + ' דק׳/ק״מ</strong>' +
            '</div>'
        );
    });
}

function renderCoachFeedback(cf, appendMode) {
    cf = cf || {};
    if (!appendMode) {
        $('#coachInsightSummary').text(cf.summary || '');
    }
    var $list = $('#coachCommentsList');
    if (!appendMode) {
        $list.empty();
    }
    var items = cf.items || [];
    var totalInRange = (typeof cf.total_count === 'number') ? cf.total_count : items.length;
    gDashState.commentNextOffset = Number(cf.next_offset || items.length);

    if (totalInRange > 0) {
        $('#coachCommentsCountBadge').text(totalInRange).show();
    } else if (!appendMode) {
        $('#coachCommentsCountBadge').hide();
    }

    if (!appendMode && !items.length) {
        $list.append('<div class="rl_empty_note">לא נמצאו הערות מאמן בטווח הזמן הזה.</div>');
    } else {
        $.each(items, function (_, it) {
            var kmVal = (typeof it.main_km !== 'undefined') ? Number(it.main_km) : Number(it.total_km || 0);
            var meta = it.workout_type + ' ' + (kmVal > 0 ? (kmVal + ' ק״מ ') : '') + '(' + it.date_heb + ')' + (it.pace_str ? ' • קצב ' + it.pace_str : '');
            var gotoHtml = '';
            if (it.event_id && Number(it.event_id) > 0) {
                var feedUrl = 'feed.php?notifDate=' + encodeURIComponent(it.run_day || '') + '&notifEvent=' + encodeURIComponent(it.event_id);
                gotoHtml = '<a class="rl_coach_goto_btn" href="' + Utils.attrEscape(feedUrl) + '" title="מעבר לאימון ולכל ההערות עליו">מעבר לאימון ←</a>';
            }
            $list.append(
                '<div class="rl_coach_comment_card">' +
                    '<div class="rl_coach_comment_head">' +
                        '<span class="rl_coach_head_info">✓ <strong>' + Utils.htmlEscape(meta) + '</strong> <span class="rl_coach_by">' + Utils.htmlEscape(it.coach_name) + '</span></span>' +
                        gotoHtml +
                    '</div>' +
                    '<div class="rl_coach_comment_body">' + Utils.htmlEscape(it.comment) + '</div>' +
                '</div>'
            );
        });
    }

    var $moreWrap = $('#coachCommentsMoreWrap').empty();
    if (cf.has_more) {
        var rem = Math.max(1, totalInRange - gDashState.commentNextOffset);
        var $btnMore = $('<button type="button" class="rl_coach_more_btn"></button>')
            .text('טען עוד הערות מאמן אחורה (' + rem + ' נוספות בטווח) ↓')
            .on('click', function () {
                loadCoachCommentsRange(gDashState.commentDays, gDashState.commentNextOffset, true);
            });
        $moreWrap.append($btnMore).show();
    } else if (gDashState.commentDays < 3650) {
        var nextDays = (gDashState.commentDays <= 7) ? 30 : ((gDashState.commentDays <= 30) ? 90 : 3650);
        var nextLbl  = (nextDays === 30) ? 'חודש אחרון' : ((nextDays === 90) ? '90 יום אחרונים' : 'כל ההערות מאז ומעולם');
        var $btnExpand = $('<button type="button" class="rl_coach_more_btn"></button>')
            .text('הצג הערות מאמן ישנות יותר (' + nextLbl + ') ↓')
            .on('click', function () {
                $('.rl_c_pill').removeClass('active');
                $('.rl_c_pill[data-cdays="' + nextDays + '"]').addClass('active');
                loadCoachCommentsRange(nextDays, 0, false);
            });
        $moreWrap.append($btnExpand).show();
    } else {
        $moreWrap.hide();
    }
}

function renderGoogleCharts(d) {
    var volBox = document.getElementById('weeklyVolumeChart');
    if (volBox) {
        var series = d.charts.weekly_series || [];
        if (!series.length) {
            $(volBox).html('<div class="rl_empty_note">אין אימונים בטווח התאריכים שנבחר.</div>');
        } else {
            var goalVal = Number(d.goals.weekly_km_goal || 80);
            var rows = [['שבוע', 'ריצות קלות / נפח', 'אימוני איכות / תחרות', 'יעד ק״מ שבועי']];
            $.each(series, function (_, w) {
                rows.push([w.label, Number(w.easy_km), Number(w.quality_km), goalVal]);
            });
            var dt = google.visualization.arrayToDataTable(rows);
            var chart = new google.visualization.ComboChart(volBox);
            chart.draw(dt, {
                fontName: 'Assistant',
                fontSize: 13,
                backgroundColor: 'transparent',
                chartArea: { left: 48, right: 18, top: 24, bottom: 38, width: '88%', height: '76%' },
                isStacked: true,
                colors: ['#7c3aed', '#d91b82', '#4c1d95'],
                legend: { position: 'top', alignment: 'end', textStyle: { color: '#49365c', fontSize: 13 } },
                vAxis: { minValue: 0, gridlines: { color: '#f3e8ff' }, textStyle: { color: '#49365c' } },
                hAxis: { direction: -1, textStyle: { color: '#49365c' } },
                seriesType: 'bars',
                bar: { groupWidth: '56%' },
                series: {
                    2: { type: 'line', lineDashStyle: [6, 4], lineWidth: 2, pointSize: 0, visibleInLegend: true }
                }
            });
        }
    }

    var donutBox = document.getElementById('workoutTypesChart');
    var $legend = $('#workoutTypesLegend').empty();
    if (donutBox) {
        var types = d.charts.type_breakdown || [];
        if (!types.length) {
            $(donutBox).html('<div class="rl_empty_note">אין נתוני אימונים להצגה.</div>');
        } else {
            var palette = ['#6d28d9', '#d91b82', '#9333ea', '#ec4899', '#4c1d95', '#c084fc', '#f472b6'];
            var tRows = [['סוג אימון', 'ק״מ']];
            $.each(types, function (idx, t) {
                tRows.push([t.type, Number(t.km)]);
                var col = palette[idx % palette.length];
                $legend.append(
                    '<div class="rl_type_leg_item">' +
                        '<span class="rl_zone_dot" style="background:' + col + ';"></span>' +
                        '<span>' + Utils.htmlEscape(t.type) + ': <strong>' + t.pct + '%</strong> (' + t.km + ' ק״מ)</span>' +
                    '</div>'
                );
            });
            var dtDonut = google.visualization.arrayToDataTable(tRows);
            var donut = new google.visualization.PieChart(donutBox);
            donut.draw(dtDonut, {
                fontName: 'Assistant',
                pieHole: 0.58,
                backgroundColor: 'transparent',
                colors: palette,
                legend: 'none',
                pieSliceText: 'none',
                chartArea: { left: 10, right: 10, top: 8, bottom: 8, width: '92%', height: '90%' }
            });
        }
    }
}

function saveRunnerGoals() {
    syncPaceAndTimePair('#goalTargetPace', '#goalTargetTime', '#goalRaceDistance', 'ifPaceInvalid');
    var paceVal = $.trim($('#goalTargetPace').val());
    if (!/^\d{1,2}:[0-5]\d$/.test(paceVal)) {
        alert('נא להזין קצב מטרה תקין (למשל 4:09) או זמן מטרה תקין (למשל 02:55:00)');
        return;
    }
    $('#goalsSaveMsg').text('שומר...');
    $.ajax({
        url: 'php/dashboard_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_goals',
            runner_id: $('#users').val() || memberId,
            weekly_km_goal: $('#goalWeeklyKm').val(),
            target_pace: paceVal,
            target_race_id: $('#goalRaceSelect').val(),
            target_race_name: $('#goalRaceName').val(),
            target_race_date: $('#goalRaceDate').val(),
            target_race_distance: $('#goalRaceDistance').val()
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                $('#goalsSaveMsg').text('');
                alert('שמירת היעדים נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            $('#goalsSaveMsg').text('היעדים נשמרו ✓');
            setTimeout(function () { $('#goalsSaveMsg').text(''); }, 2500);
            loadDashboard();
        }
    });
}

function saveCoachRacePlan() {
    $('#coachPlanSaveMsg').text('שומר...');
    $.ajax({
        url: 'php/dashboard_api.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'save_coach_plan',
            runner_id: $('#users').val() || memberId,
            coach_race_plan: $('#coachRacePlanInput').val()
        },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                $('#coachPlanSaveMsg').text('');
                alert('שמירת התוכנית נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            $('#coachPlanSaveMsg').text('תוכנית המרוץ נשמרה ✓');
            setTimeout(function () { $('#coachPlanSaveMsg').text(''); }, 2500);
        }
    });
}

function loadCoachCommentsRange(days, offset, appendMode) {
    gDashState.commentDays = days;
    offset = offset || 0;
    $.ajax({
        url: 'php/dashboard_api.php',
        dataType: 'json',
        data: {
            action: 'coach_comments',
            runner_id: $('#users').val() || memberId,
            days: days,
            offset: offset,
            limit: 40
        },
        success: function (res) {
            if (res && res.status.ecode === 0) {
                renderCoachFeedback(res.data, !!appendMode);
            }
        }
    });
}

function parsePaceInputToSec(str) {
    var m = $.trim(str || '').match(/^(\d{1,2}):([0-5]\d)$/);
    if (!m) return 0;
    var sec = (parseInt(m[1], 10) * 60) + parseInt(m[2], 10);
    return (sec >= 140 && sec <= 720) ? sec : 0;
}

function formatSecToPaceStr(sec) {
    sec = Math.round(sec);
    var m = Math.floor(sec / 60);
    var s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
}

function formatSecToTimeStr(totalSec) {
    totalSec = Math.round(totalSec);
    var h = Math.floor(totalSec / 3600);
    var m = Math.floor((totalSec % 3600) / 60);
    var s = totalSec % 60;
    if (h > 0) {
        return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }
    return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
}

function parseTimeInputToSec(str, distKm) {
    var clean = $.trim(str || '');
    var m3 = clean.match(/^(\d{1,2}):([0-5]\d):([0-5]\d)$/);
    if (m3) {
        return (parseInt(m3[1], 10) * 3600) + (parseInt(m3[2], 10) * 60) + parseInt(m3[3], 10);
    }
    var m2 = clean.match(/^(\d{1,3}):([0-5]\d)$/);
    if (m2) {
        var a = parseInt(m2[1], 10);
        var b = parseInt(m2[2], 10);
        if (distKm > 15 && a <= 9) {
            return (a * 3600) + (b * 60);
        }
        return (a * 60) + b;
    }
    return 0;
}

function syncPaceAndTimePair(paceSel, timeSel, distSel, mode) {
    var dist = parseFloat($(distSel).val()) || 42.195;
    if (mode === 'fromPace') {
        var paceSec = parsePaceInputToSec($(paceSel).val());
        if (paceSec > 0) {
            $(timeSel).val(formatSecToTimeStr(paceSec * dist));
        }
    } else if (mode === 'fromTime') {
        var totalSec = parseTimeInputToSec($(timeSel).val(), dist);
        if (totalSec > 0 && dist > 0) {
            var pSec = totalSec / dist;
            if (pSec >= 140 && pSec <= 720) {
                $(paceSel).val(formatSecToPaceStr(pSec));
            }
        }
    } else if (mode === 'ifPaceInvalid') {
        if (!parsePaceInputToSec($(paceSel).val()) && $.trim($(timeSel).val())) {
            syncPaceAndTimePair(paceSel, timeSel, distSel, 'fromTime');
        }
    }
}

function bindPaceTimeSync(paceSel, timeSel, distSel) {
    $(paceSel).on('input change', function () {
        syncPaceAndTimePair(paceSel, timeSel, distSel, 'fromPace');
    });
    $(timeSel).on('input change', function () {
        syncPaceAndTimePair(paceSel, timeSel, distSel, 'fromTime');
    });
    $(distSel).on('change', function () {
        syncPaceAndTimePair(paceSel, timeSel, distSel, 'fromPace');
    });
    $(timeSel).on('blur', function () {
        var dist = parseFloat($(distSel).val()) || 42.195;
        var totalSec = parseTimeInputToSec($(this).val(), dist);
        if (totalSec > 0) {
            $(this).val(formatSecToTimeStr(totalSec));
        }
    });
}

$(document).ready(function () {
    applyDatePreset(30);

    Functions.populateUsersSelect(function () {
        var mRunner = (window.location.search || '').match(/[?&]runner_id=(\d+)/);
        if (mRunner && mRunner[1] && $('#users option[value="' + mRunner[1] + '"]').length) {
            $('#users').val(mRunner[1]);
        }
        loadDashboard();
    });

    $('#users').on('change', function () {
        loadDashboard();
    });

    $('#dashStartDate, #dashEndDate').on('change', function () {
        $('.rl_preset_btn').removeClass('active');
        loadDashboard();
    });

    $('.rl_preset_btn').on('click', function () {
        $('.rl_preset_btn').removeClass('active');
        $(this).addClass('active');
        applyDatePreset($(this).attr('data-days'));
        loadDashboard();
    });

    $('#goalRaceSelect').on('change', function () {
        var $opt = $(this).find('option:selected');
        var rName = $opt.attr('data-name') || '';
        var rDate = $opt.attr('data-date') || '';
        if (rName) $('#goalRaceName').val(rName);
        if (rDate) $('#goalRaceDate').val(rDate);
    });

    $('#secRaceSelect').on('change', function () {
        var $opt = $(this).find('option:selected');
        var rName = $opt.attr('data-name') || '';
        var rDate = $opt.attr('data-date') || '';
        if (rName) $('#secRaceName').val(rName);
        if (rDate) $('#secRaceDate').val(rDate);
    });

    bindPaceTimeSync('#goalTargetPace', '#goalTargetTime', '#goalRaceDistance');
    bindPaceTimeSync('#secTargetPace', '#secTargetTime', '#secRaceDistance');

    $('#toggleAddSecRaceBtn').on('click', function () {
        $('#addSecRaceForm').slideToggle(150);
    });

    $('#cancelSecRaceBtn').on('click', function () {
        $('#addSecRaceForm').slideUp(150);
    });

    $('#confirmAddSecRaceBtn').on('click', addSecondaryRace);

    $('#saveGoalsBtn').on('click', saveRunnerGoals);
    $('#saveCoachPlanBtn').on('click', saveCoachRacePlan);

    $('.rl_c_pill').on('click', function () {
        $('.rl_c_pill').removeClass('active');
        $(this).addClass('active');
        loadCoachCommentsRange(parseInt($(this).attr('data-cdays'), 10) || 7);
    });

    $(window).on('resize', function () {
        if (gDashState.chartsReady && gDashState.lastData) {
            renderGoogleCharts(gDashState.lastData);
            renderUpcomingEventsCube(gDashState.lastData.upcoming_club_events || {});
        }
    });
});

// סנכרון סטטוס שעוני Garmin ו-Apple Watch בראש הדשבורד
function applyWatchButtonsStatus(gStatus) {
    if (!gStatus) return;
    if (gStatus.is_connected) {
        $('#garminConnectBtn').text('⌚ Garmin מחובר ✓ (ניתוק)').addClass('connected').attr('data-connected', '1');
    } else {
        $('#garminConnectBtn').text('⌚ חיבור שעון Garmin').removeClass('connected').attr('data-connected', '0');
    }

    if (gStatus.apple_is_connected) {
        $('#appleConnectBtn').text('🍎 Apple Watch מחובר ✓').addClass('connected').attr('data-connected', '1');
    } else {
        $('#appleConnectBtn').text('🍎 חיבור Apple Watch').removeClass('connected').attr('data-connected', '0');
    }

    if (gStatus.is_admin) {
        $('#garminSimBtn, #appleSimBtn').show();
    }
}

$(document).on('garminStatusLoaded', function (_, gStatus) {
    applyWatchButtonsStatus(gStatus);
});

$(document).ready(function () {
    // אם header.php כבר טען את הסטטוס לפני שהדשבורד נרשם לאירוע - נעדכן מיד מהזיכרון, אחרת נשלוף ישירות
    if (window.gGarminPendingCache && window.gGarminPendingCache.status) {
        applyWatchButtonsStatus(window.gGarminPendingCache.status);
    } else {
        $.ajax({
            url: 'php/garmin_pending_api.php',
            dataType: 'json',
            cache: false,
            data: { action: 'list_pending' },
            success: function (res) {
                if (res && res.data) {
                    applyWatchButtonsStatus(res.data);
                }
            }
        });
    }
});

function handleGarminConnectClick() {
    if ($('#garminConnectBtn').attr('data-connected') === '1') {
        if (!confirm('לנתק את הסנכרון האוטומטי משעון Garmin?')) return;
        $.post('php/garmin_pending_api.php', { action: 'disconnect' }, function () {
            if (typeof window.refreshGarminPendingBanner === 'function') {
                window.refreshGarminPendingBanner();
            } else {
                location.reload();
            }
        });
        return;
    }
    $.ajax({
        url: 'php/garmin_pending_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'start_oauth' },
        success: function (res) {
            if (!res || res.status.ecode === 0 || !res.data || !res.data.auth_url) {
                alert((res && res.status && res.status.emessage) ? res.status.emessage : 'חיבור Garmin יופעל ברגע שיוזנו מפתחות ה-API מגרמין.');
                return;
            }
            window.location.href = res.data.auth_url;
        },
        error: function (xhr) {
            alert('שגיאה בפנייה ל-php/garmin_pending_api.php (קוד ' + xhr.status + '). ודא שהקובץ המעודכן הועלה לתיקיית runlog/php/.');
        }
    });
}

function simulateGarminSync() {
    $.post('php/garmin_pending_api.php', { action: 'simulate_workout' }, function () {
        if (typeof window.refreshGarminPendingBanner === 'function') {
            window.refreshGarminPendingBanner();
        }
    });
}

function openAppleWatchModal() {
    $.ajax({
        url: 'php/garmin_pending_api.php',
        type: 'POST',
        dataType: 'json',
        data: { action: 'apple_setup' },
        success: function (res) {
            if (!res || res.status.ecode !== 1 || !res.data) {
                alert('שגיאה בפתיחת הגדרות Apple Watch: ' + (res && res.status && res.status.emessage ? res.status.emessage : 'ודא ש-garmin_pending_api.php המעודכן הועלה לתיקיית runlog/php/.'));
                return;
            }
            $('#appleWebhookUrlInput').val(res.data.webhook_url || '');
            if (res.data.last_sync) {
                $('#appleLastSyncNote').text('סנכרון אחרון התקבל: ' + res.data.last_sync);
            } else {
                $('#appleLastSyncNote').text('ממתין לאימון הראשון שישודר מהאייפון...');
            }
            $('#appleWatchModalBackdrop').css('display', 'flex');
            if (typeof window.refreshGarminPendingBanner === 'function') {
                window.refreshGarminPendingBanner();
            }
        },
        error: function (xhr) {
            alert('שגיאה בפנייה ל-php/garmin_pending_api.php (קוד ' + xhr.status + '). ודא ש-garmin_pending_api.php המעודכן הועלה לתיקיית runlog/php/.');
        }
    });
}

function closeAppleWatchModal() {
    $('#appleWatchModalBackdrop').hide();
}

function copyAppleWebhookUrl() {
    var el = document.getElementById('appleWebhookUrlInput');
    if (!el) return;
    el.select();
    el.setSelectionRange(0, 99999);
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(el.value);
    } else {
        document.execCommand('copy');
    }
    $('#copyAppleUrlBtn').text('הועתק ✓');
    setTimeout(function () { $('#copyAppleUrlBtn').text('העתק קישור'); }, 2200);
}

function regenerateAppleWatchToken() {
    if (!confirm('לייצר קישור סנכרון חדש? (תצטרך לעדכן את הקישור החדש באייפון)')) return;
    $.post('php/garmin_pending_api.php', { action: 'apple_regenerate' }, function (res) {
        if (res && res.data && res.data.webhook_url) {
            $('#appleWebhookUrlInput').val(res.data.webhook_url);
            alert('נוצר קישור חדש. העתק והדבק אותו באייפון.');
        }
    }, 'json');
}

function disconnectAppleWatch() {
    if (!confirm('לנתק את הסנכרון מ-Apple Watch?')) return;
    $.post('php/garmin_pending_api.php', { action: 'apple_disconnect' }, function () {
        closeAppleWatchModal();
        if (typeof window.refreshGarminPendingBanner === 'function') {
            window.refreshGarminPendingBanner();
        }
    }, 'json');
}

function simulateAppleSync() {
    $.post('php/garmin_pending_api.php', { action: 'simulate_apple_workout' }, function () {
        if (typeof window.refreshGarminPendingBanner === 'function') {
            window.refreshGarminPendingBanner();
        }
    });
}

$(function () {
    var search = window.location.search || '';
    var match = search.match(/[?&]garmin=([a-zA-Z0-9_]+)/);
    if (!match || !match[1]) {
        return;
    }

    var code = match[1];
    var messages = {
        connected: {
            type: 'is-success',
            text: '✓ שעון ה-Garmin חובר בהצלחה! מעכשיו כל ריצה חדשה שתסתנכרן לשעון תמתין לך בראש היומן לאישור בלחיצה.'
        },
        cancelled: {
            type: 'is-warn',
            text: 'חיבור השעון בוטל במסך של Garmin. ניתן ללחוץ שוב על "⌚ חיבור שעון Garmin" בכל עת.'
        },
        state_expired: {
            type: 'is-warn',
            text: 'פג תוקף בקשת האימות (או שבוצעה לחיצה כפולה). לחץ שוב על "⌚ חיבור שעון Garmin" ונסה שנית.'
        },
        token_failed: {
            type: 'is-error',
            text: 'לא התקבל אישור גישה משרתי Garmin. מומלץ לפתוח את הדשבורד בדפדפן רגיל (Safari / Chrome ולא מתוך וואטסאפ) ולנסות שוב.'
        },
        userid_failed: {
            type: 'is-error',
            text: 'החיבור ל-Garmin אושר אך לא התקבל מזהה משתמש. נסה ללחוץ שוב על "⌚ חיבור שעון Garmin".'
        },
        missing_params: {
            type: 'is-warn',
            text: 'החזרה מ-Garmin הייתה חסרה פרטי אימות. נסה לחבר את השעון מתוך דפדפן רגיל.'
        },
        server_error: {
            type: 'is-error',
            text: 'אירעה שגיאה זמנית בשמירת החיבור מול השרת. נסה שוב בעוד דקה.'
        },
        error: {
            type: 'is-error',
            text: 'החיבור ל-Garmin לא הושלם. ודא שאתה מחובר לחשבון שלך באתר ונסה שוב.'
        }
    };

    var cfg = messages[code] || messages.error;
    var $box = $('#garminFlashNotice');
    if ($box.length) {
        $box.removeClass('is-success is-warn is-error').addClass(cfg.type).empty();
        $box.append($('<span></span>').text(cfg.text));
        var $closeBtn = $('<button type="button" class="rl_garmin_flash_close" title="סגור הודעה">✕</button>');
        $closeBtn.on('click', function () {
            $box.slideUp(180);
        });
        $box.append($closeBtn).slideDown(200);

        if (cfg.type === 'is-success') {
            setTimeout(function () { $box.slideUp(250); }, 10000);
        }
    }

    if (window.history && window.history.replaceState) {
        var cleanSearch = search
            .replace(/([?&])garmin=[a-zA-Z0-9_]+&?/, '$1')
            .replace(/[?&]$/, '');
        window.history.replaceState({}, document.title, window.location.pathname + cleanSearch + window.location.hash);
    }
});
</script>
</body>
</html>
