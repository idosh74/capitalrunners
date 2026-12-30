<?php
require_once 'php/html_page_init.php';
$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isCoach = ($memberAuthentication->isCoach() == 1);
$isAdmin = ($memberAuthentication->isAdmin() == 1);
$isStaff = ($isCoach || $isAdmin);
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - תוכניות אימון קבוצתיות ואישיות</title>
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
.tp_page {
    font-family: "Assistant", sans-serif;
    color: #1e1035;
    padding-bottom: 50px;
}
.tp_plans_grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(285px, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}
.tp_plan_card {
    background: #ffffff;
    border: 2px solid #e9d5ff;
    border-radius: 18px;
    padding: 16px 18px;
    box-shadow: 0 6px 18px rgba(76, 29, 149, 0.05);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
    cursor: pointer;
    transition: transform 0.14s ease, box-shadow 0.14s ease, border-color 0.14s ease;
}
.tp_plan_card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(76, 29, 149, 0.11);
}
.tp_plan_card.is-selected {
    border-color: #6d28d9;
    box-shadow: 0 10px 26px rgba(109, 40, 217, 0.18);
    background: linear-gradient(180deg, #ffffff 0%, #faf5ff 100%);
}
.tp_plan_card.is-my-plan {
    border-color: #d91b82;
}
.tp_plan_badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 800;
    background: #f3e8ff;
    color: #5b21b6;
}
.tp_plan_badge.mine {
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #ffffff;
}
.tp_today_hero {
    background: linear-gradient(135deg, #2e1065 0%, #5b21b6 55%, #be185d 100%);
    color: #ffffff;
    border-radius: 20px;
    padding: 20px 24px;
    margin-bottom: 18px;
    box-shadow: 0 12px 30px rgba(91, 33, 182, 0.24);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}
.tp_btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 7px 15px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #ffffff;
    color: #4c1d95 !important;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    text-decoration: none !important;
    cursor: pointer;
    transition: all 0.14s ease;
}
.tp_btn:hover {
    background: #f3e8ff;
    border-color: #9333ea;
}
.tp_btn_primary {
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    border-color: transparent;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(109, 40, 217, 0.22);
}
.tp_btn_primary:hover {
    background: linear-gradient(135deg, #5b21b6, #be185d);
}
.tp_btn_garmin {
    background: #0284c7;
    border-color: #38bdf8;
    color: #ffffff !important;
}
.tp_btn_garmin:hover {
    background: #0369a1;
}

/* לוח שבועות התוכנית */
.tp_week_block {
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 18px;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(76, 29, 149, 0.04);
}
.tp_week_block.is-current-week {
    border: 2px solid #7c3aed;
    box-shadow: 0 8px 24px rgba(124, 58, 237, 0.14);
}
.tp_week_header {
    background: #faf5ff;
    padding: 11px 16px;
    border-bottom: 1px solid #e9d5ff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.tp_week_block.is-current-week .tp_week_header {
    background: linear-gradient(90deg, #ede9fe 0%, #fce7f3 100%);
}
.tp_days_grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(132px, 1fr));
    border-top: none;
}
@media screen and (max-width: 1024px) {
    .tp_days_grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media screen and (max-width: 560px) {
    .tp_days_grid {
        grid-template-columns: 1fr;
    }
}
.tp_day_cell {
    border-left: 1px solid #f3e8ff;
    border-bottom: 1px solid #f3e8ff;
    padding: 10px;
    min-height: 118px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    background: #ffffff;
}
.tp_day_cell:last-child {
    border-left: none;
}
.tp_day_cell.is-today {
    background: #fffbeb;
    box-shadow: inset 0 3px 0 #d91b82;
}
.tp_day_cell.is-outside-period {
    background: #f8fafc;
    opacity: 0.6;
}
.tp_day_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 800;
    color: #475569;
}
.tp_workout_chip {
    border-radius: 11px;
    padding: 8px 9px;
    border: 1px solid #d8b4fe;
    border-right-width: 4px;
    background: #faf5ff;
    display: flex;
    flex-direction: column;
    gap: 3px;
    cursor: pointer;
    transition: transform 0.12s ease, box-shadow 0.12s ease;
}
.tp_workout_chip:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(76, 29, 149, 0.1);
}
.tp_w_title {
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    color: #1e1035;
}
.tp_w_meta {
    font-size: 11.5px;
    font-weight: 800;
    color: #5b21b6;
}
.tp_w_desc {
    font-size: 11.5px;
    color: #334155;
    line-height: 1.35;
    white-space: pre-line;
}
.tp_add_day_btn {
    margin-top: auto;
    align-self: flex-start;
    border: 1px dashed #c4b5fd;
    background: transparent;
    color: #6d28d9;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    padding: 2px 8px;
    cursor: pointer;
}
.tp_add_day_btn:hover {
    background: #f3e8ff;
    border-style: solid;
}

/* מודאלים */
.tp_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.62);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 16px;
    box-sizing: border-box;
}
.tp_modal_box {
    width: 100%;
    max-width: 600px;
    max-height: 92vh;
    overflow-y: auto;
    background: #ffffff;
    border-radius: 20px;
    padding: 22px 24px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.34);
    direction: rtl;
    text-align: right;
    box-sizing: border-box;
}
.tp_form_grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 10px;
}
@media screen and (max-width: 560px) {
    .tp_form_grid {
        grid-template-columns: 1fr;
    }
}
.tp_field label {
    display: block;
    font-size: 12.5px;
    font-weight: 800;
    color: #3b0764;
    margin-bottom: 4px;
}
.tp_input {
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
.tp_textarea {
    width: 100%;
    padding: 8px 10px;
    border: 1.5px solid #d8b4fe;
    border-radius: 10px;
    background: #faf8ff;
    font-family: "Assistant", sans-serif;
    font-size: 14px;
    color: #1e1035;
    box-sizing: border-box;
}
.tp_interm_row {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 9px 10px;
    margin-bottom: 8px;
    display: flex;
    flex-direction: column;
    gap: 7px;
}
.tp_interm_top_grid {
    display: grid;
    grid-template-columns: 1.8fr 1.4fr auto;
    gap: 7px;
    align-items: center;
}
.tp_interm_sub_grid {
    display: grid;
    grid-template-columns: 1.4fr 0.9fr 1fr auto;
    gap: 7px;
    align-items: center;
}
@media screen and (max-width: 640px) {
    .tp_interm_top_grid,
    .tp_interm_sub_grid {
        grid-template-columns: 1fr;
    }
}
.tp_btn_danger {
    border-color: #fecdd3 !important;
    background: #fff1f2 !important;
    color: #be123c !important;
}
.tp_btn_danger:hover {
    background: #ffe4e6 !important;
    border-color: #fda4af !important;
}

/* סרגל דפדוף בשבועות התוכנית + קיפול אוטומטי של שבועות שחלפו */
.tp_weeks_nav_bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 10px 14px;
    margin-bottom: 14px;
    border-radius: 14px;
    background: linear-gradient(135deg, #faf5ff 0%, #fdf2f8 100%);
    border: 1px solid #e9d5ff;
}
.tp_weeks_pager_grp {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 7px;
}
.tp_week_jump_select {
    height: 34px;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1.5px solid #c084fc;
    background: #ffffff;
    color: #2e1065;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.tp_view_mode_pills {
    display: inline-flex;
    align-items: center;
    background: #ede9fe;
    padding: 3px;
    border-radius: 999px;
    gap: 3px;
}
.tp_view_mode_btn {
    border: none;
    background: transparent;
    color: #4c1d95;
    font-family: "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    padding: 5px 12px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.14s ease;
}
.tp_view_mode_btn.active {
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #ffffff;
    box-shadow: 0 2px 8px rgba(109, 40, 217, 0.22);
}
.tp_past_drawer_toggle {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 16px;
    margin-bottom: 12px;
    border-radius: 13px;
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    color: #475569;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.14s ease;
    text-align: right;
}
.tp_past_drawer_toggle:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    color: #1e293b;
}
.tp_week_block.is-past-week {
    border-color: #e2e8f0;
}
.tp_week_block.is-past-week .tp_week_header {
    background: #f8fafc;
    border-bottom-color: #e2e8f0;
}
.tp_week_block.is-collapsed .tp_week_header {
    border-bottom: none;
}
.tp_week_block.is-collapsed .tp_days_grid {
    display: none;
}
.tp_week_block.is-focused-week {
    box-shadow: 0 0 0 3px rgba(217, 27, 130, 0.24), 0 8px 24px rgba(109, 40, 217, 0.12);
}
.tp_week_toggle_btn {
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    border-radius: 999px;
    padding: 2px 10px;
    font-family: "Assistant", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
    cursor: pointer;
}
.tp_week_toggle_btn:hover {
    background: #f3e8ff;
    color: #4c1d95;
    border-color: #d8b4fe;
}

</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="rl_dash_wrap tp_page">
    <header class="rl_dash_title_row">
        <div class="rl_dash_title_right">
            <h1 class="rl_dash_h1"><?php echo $isStaff ? '📋 ניהול תוכניות אימון • מועדון רצי הבירה' : '📋 תוכנית האימונים שלי • מועדון רצי הבירה'; ?></h1>
        </div>
        <div class="rl_dash_header_left" style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ($isStaff) { ?>
                <button type="button" class="tp_btn tp_btn_primary" onclick="openPlanMetaModal(0);">➕ בניית תוכנית אימון חדשה</button>
                <a href="coach_radar.php" class="tp_btn">📡 למכ״ם המאמן ←</a>
            <?php } ?>
            <a href="dashboard.php" class="tp_btn">לדשבורד האישי ←</a>
        </div>
    </header>

    <!-- באנר האימון שלי להיום והשבוע (כאשר המתאמן משויך לתוכנית) -->
    <section id="tpMyActiveHero" class="tp_today_hero" style="display:none;"></section>

    <?php if ($isStaff) { ?>
    <!-- גלריית ניהול תוכניות האימון ושיוך מתאמנים — למאמן ולאדמין בלבד -->
    <section id="tpPlansGallerySection" class="rl_dash_card" style="margin-bottom:18px;">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <div>
                <h2 class="rl_card_title" style="margin:0;">ניהול תוכניות אימון ושיוך מתאמנים</h2>
                <p class="rl_card_subtitle" style="margin:2px 0 0;">בניית תוכניות, עריכת אימונים ושיוך מתאמנים לתוכנית מתבצעים על ידי מאמן או אדמין בלבד. כל שינוי מתעדכן מיד בדשבורד של המתאמנים המשויכים.</p>
            </div>
        </div>
        <div id="tpPlansCardsGrid" class="tp_plans_grid">
            <div style="color:#64748b; padding:14px;">טוען תוכניות אימון...</div>
        </div>
    </section>
    <?php } else { ?>
    <!-- הודעה למתאמן שטרם שויך לתוכנית אימון ע"י המאמן -->
    <section id="tpRunnerUnassignedNotice" class="rl_dash_card" style="display:none; text-align:center; padding:28px 20px; margin-bottom:18px;">
        <div style="font-size:28px; margin-bottom:6px;">📋</div>
        <h2 class="rl_card_title" style="margin:0 0 6px;">טרם שויכה לך תוכנית אימונים פעילה</h2>
        <p class="rl_card_subtitle" style="margin:0 auto; max-width:520px; font-size:14.5px; line-height:1.55;">
            השיוך לתוכנית אימונים מתבצע על ידי צוות המאמנים. ברגע שהמאמן ישייך אותך לתוכנית, יופיעו כאן ובדשבורד האישי לוח האימונים השבועי שלך וכפתורי הדחיפה לשעון ה-Garmin.
        </p>
    </section>
    <?php } ?>

    <!-- תצוגת לוח התוכנית שנבחרה (פרטי מרוץ מטרה, מרוצי ביניים, דפדוף שבועות ולוח שבועי) -->
    <section id="tpSelectedPlanWorkspace" class="rl_dash_card" style="display:none;">
        <div id="tpPlanDetailHeader" style="border-bottom:1px solid #f3e8ff; padding-bottom:14px; margin-bottom:14px;"></div>
        <div id="tpWeeksNavBar" class="tp_weeks_nav_bar" style="display:none;"></div>
        <div id="tpPlanWeeksContainer"></div>
    </section>

    <?php if ($isStaff) { ?>
    <!-- מודאל 1 (מאמן/אדמין): יצירה ועריכת פרטי תוכנית, תקופה, מרוץ מטרה ומרוצי ביניים -->
    <div id="tpPlanMetaModal" class="tp_modal_backdrop" onclick="if(event.target===this) $('#tpPlanMetaModal').hide();">
        <div class="tp_modal_box" style="max-width:680px;">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:12px;">
                <h3 id="tpPlanMetaTitle" style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">➕ בניית תוכנית אימון</h3>
                <button type="button" onclick="$('#tpPlanMetaModal').hide();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>
            <input type="hidden" id="tpMetaPlanId" value="0">

            <div class="tp_form_grid">
                <div class="tp_field">
                    <label for="tpMetaName">שם התוכנית *:</label>
                    <input type="text" id="tpMetaName" class="tp_input" placeholder="למשל: מרתון סביליה / טבריה — קבוצה א׳">
                </div>
                <div class="tp_field">
                    <label for="tpMetaColor">צבע זיהוי התוכנית:</label>
                    <select id="tpMetaColor" class="tp_input">
                        <option value="#6d28d9">סגול מועדון</option>
                        <option value="#d91b82">מג׳נטה / ורוד</option>
                        <option value="#0284c7">כחול</option>
                        <option value="#059669">ירוק אמרלד</option>
                        <option value="#d97706">כתום / ענבר</option>
                    </select>
                </div>
            </div>

            <div class="tp_form_grid">
                <div class="tp_field">
                    <label for="tpMetaStart">תאריך התחלת התוכנית *:</label>
                    <input type="date" id="tpMetaStart" class="tp_input">
                </div>
                <div class="tp_field">
                    <label for="tpMetaEnd">תאריך סיום התוכנית *:</label>
                    <input type="date" id="tpMetaEnd" class="tp_input">
                </div>
            </div>

            <div class="tp_field" style="margin-bottom:10px;">
                <label for="tpMetaDesc">תיאור קצר למי מיועדת התוכנית:</label>
                <input type="text" id="tpMetaDesc" class="tp_input" placeholder="למשל: 5–6 ריצות בשבוע, יעד Sub-3 עד 3:15, אימוני איכות בשלישי וארוכה בשישי">
            </div>

            <div style="background:#faf5ff; border:1px solid #e9d5ff; border-radius:14px; padding:12px 14px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                    <strong style="font-family:'Rubik',sans-serif; font-size:14px; color:#3b0764;">🎯 מרוץ המטרה של התוכנית ותוכנית מרוץ</strong>
                    <span style="font-size:11.5px; color:#6d28d9; font-weight:700;">מוצגים מרוצים עתידיים בלבד מתוך לוח המרוצים</span>
                </div>
                <input type="hidden" id="tpMetaRaceId" value="0">

                <div class="tp_field" style="margin-bottom:8px;">
                    <label for="tpMetaRacePicker">בחירת מרוץ יעד עתידי או יצירת מרוץ חדש:</label>
                    <select id="tpMetaRacePicker" class="tp_input" onchange="onTargetRacePickerChange();">
                        <option value="">-- ללא מרוץ מטרה / בחר מרוץ עתידי מהרשימה --</option>
                    </select>
                </div>

                <div id="tpMetaRaceDetailsGrid" class="tp_form_grid" style="grid-template-columns: 1.5fr 0.9fr 1fr auto; align-items:end; display:none;">
                    <div class="tp_field">
                        <label for="tpMetaRaceName" id="tpMetaRaceNameLbl">שם מרוץ המטרה:</label>
                        <input type="text" id="tpMetaRaceName" class="tp_input" placeholder="למשל: מרתון סביליה 2027">
                    </div>
                    <div class="tp_field">
                        <label for="tpMetaRaceDist">מרחק:</label>
                        <select id="tpMetaRaceDist" class="tp_input">
                            <option value="42.195">מרתון (42.2)</option>
                            <option value="21.097">חצי מרתון (21.1)</option>
                            <option value="30">30 ק״מ</option>
                            <option value="15">15 ק״מ</option>
                            <option value="10">10 ק״מ</option>
                            <option value="5">5 ק״מ</option>
                        </select>
                    </div>
                    <div class="tp_field">
                        <label for="tpMetaRaceDate">תאריך עתידי:</label>
                        <input type="date" id="tpMetaRaceDate" class="tp_input">
                    </div>
                    <div id="tpMetaSaveNewRaceWrap" style="display:none; padding-bottom:1px;">
                        <button type="button" id="tpBtnQuickCreateTargetRace" class="tp_btn tp_btn_primary" style="height:36px; padding:0 12px; font-size:12.5px; white-space:nowrap;" onclick="quickCreateNewOfficialRaceForTarget();">➕ שמור מרוץ ברשימה</button>
                    </div>
                </div>

                <div class="tp_field" style="margin-top:6px;">
                    <label for="tpMetaCoachPlan">דגשים ותוכנית מרוץ כללית לתוכנית (תשמש כתבנית התחלתית — ניתן לערוך אישית לכל מתאמן בדשבורד או במכ״ם המאמן):</label>
                    <textarea id="tpMetaCoachPlan" rows="2" class="tp_textarea" placeholder="דגשי חלוקת קצב, תזונה וג׳לים כלליים למרוץ המטרה..."></textarea>
                </div>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:12px 14px; margin-bottom:12px;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                    <strong style="font-family:'Rubik',sans-serif; font-size:14px; color:#1e293b;">🏁 מרוצי ביניים / תחרויות הכנה בתקופת התוכנית</strong>
                    <button type="button" class="tp_btn" style="padding:3px 10px; font-size:12px;" onclick="addIntermRaceRow({});">+ הוסף מרוץ ביניים</button>
                </div>
                <div id="tpIntermRacesRows"></div>
            </div>

            <div style="display:flex; flex-direction:column; gap:5px; margin-bottom:10px;">
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:700; color:#3b0764; cursor:pointer;">
                    <input type="checkbox" id="tpMetaPropagateChk" checked onchange="$('#tpOverwritePersonalWrap').toggle(this.checked);">
                    סנכרן את מרוץ המטרה ומרוצי הביניים לדשבורד של המתאמנים המשויכים לתוכנית (שומר על הערות מרוץ אישיות שכבר נכתבו למתאמן)
                </label>
                <label id="tpOverwritePersonalWrap" style="display:inline-flex; align-items:center; gap:6px; font-size:12.5px; font-weight:600; color:#64748b; cursor:pointer; padding-right:22px;">
                    <input type="checkbox" id="tpMetaOverwritePersonalChk">
                    דרוס גם הערות ותוכניות מרוץ אישיות קיימות בדגש הכללי של התוכנית
                </label>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:8px;">
                <button type="button" id="tpDeletePlanBtn" class="tp_btn" style="color:#be123c !important; border-color:#fecdd3; display:none;" onclick="deleteCurrentPlan();">🗑️ מחק תוכנית</button>
                <div style="display:flex; gap:8px; margin-right:auto;">
                    <button type="button" class="tp_btn" onclick="$('#tpPlanMetaModal').hide();">ביטול</button>
                    <button type="button" id="tpSavePlanMetaBtn" class="tp_btn tp_btn_primary" onclick="savePlanMeta();">שמור תוכנית ✓</button>
                </div>
            </div>
        </div>
    </div>

    <!-- מודאל 2 (מאמן/אדמין): הוספת / עריכת אימון יומי בתוכנית + הגדרת צעדים מובנים לשעון Garmin -->
    <div id="tpWorkoutModal" class="tp_modal_backdrop" onclick="if(event.target===this) $('#tpWorkoutModal').hide();">
        <div class="tp_modal_box" style="max-width:660px;">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:12px;">
                <h3 id="tpWModalTitle" style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">עריכת אימון בתוכנית</h3>
                <button type="button" onclick="$('#tpWorkoutModal').hide();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>
            <input type="hidden" id="tpWId" value="0">
            <input type="hidden" id="tpWPlanId" value="0">

            <div class="tp_form_grid">
                <div class="tp_field">
                    <label for="tpWDate">תאריך האימון *:</label>
                    <input type="date" id="tpWDate" class="tp_input">
                </div>
                <div class="tp_field">
                    <label for="tpWType">סוג האימון:</label>
                    <select id="tpWType" class="tp_input">
                        <option value="1">ריצה קלה</option>
                        <option value="3">הפוגות (אינטרוולים)</option>
                        <option value="4">ריצת קצב (טמפו)</option>
                        <option value="2">ריצת קצב בינוני</option>
                        <option value="7">פארטלק</option>
                        <option value="6">ריצה ארוכה</option>
                        <option value="5">אימון עליות</option>
                        <option value="8">תחרות</option>
                        <option value="12">ריצת שטח</option>
                        <option value="13">אימון כח</option>
                        <option value="11">יום מנוחה</option>
                    </select>
                </div>
            </div>

            <div class="tp_form_grid" style="grid-template-columns: 1.5fr 0.8fr 1.1fr;">
                <div class="tp_field">
                    <label for="tpWTitle">כותרת האימון:</label>
                    <input type="text" id="tpWTitle" class="tp_input" placeholder="למשל: אצטדיון גבעת רם 6×1000">
                </div>
                <div class="tp_field">
                    <label for="tpWDist">סה״כ ק״מ מתוכנן:</label>
                    <input type="number" step="0.1" min="0" max="100" id="tpWDist" class="tp_input" placeholder="14">
                </div>
                <div class="tp_field">
                    <label for="tpWPaceHint">קצב יעד (אופציונלי):</label>
                    <input type="text" id="tpWPaceHint" class="tp_input" placeholder="3:55-4:00 או קצב 10K">
                </div>
            </div>

            <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:12px; padding:11px 13px; margin-bottom:10px;">
                <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                    <div style="font-size:12.5px; font-weight:800; color:#0369a1;">
                        ⌚ מבנה אימון לשעון Garmin (ללא חימום/שחרור • מנוחה עד לחיצה על Lap):
                    </div>
                    <div style="display:flex; gap:5px; flex-wrap:wrap;">
                        <button type="button" class="tp_btn" style="padding:3px 10px; font-size:12px; border-color:#7dd3fc; color:#0369a1 !important;" onclick="tpAddGarminRepeatBlock();">+ בלוק חזרות (Repeat)</button>
                        <button type="button" class="tp_btn" style="padding:3px 10px; font-size:12px; border-color:#7dd3fc; color:#0369a1 !important;" onclick="tpAddGarminTopRunStep();">+ מקטע ריצה בודד</button>
                        <button type="button" class="tp_btn" style="padding:3px 10px; font-size:12px; border-color:#7dd3fc; color:#0369a1 !important;" onclick="tpAddGarminTopRestLap();">+ מנוחה עד Lap</button>
                    </div>
                </div>
                <div id="tpGarminBlocksContainer" style="display:flex; flex-direction:column; gap:8px;"></div>
                <div id="tpGarminBlocksSummary" style="margin-top:7px; font-size:11.5px; font-weight:700; color:#0c4a6e; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;"></div>
            </div>

            <div class="tp_field" style="margin-bottom:12px;">
                <label for="tpWDetails">פירוט האימון ודגשי המאמן:</label>
                <textarea id="tpWDetails" rows="4" class="tp_textarea" placeholder="פירוט הסטים, קצבים, דגשי טכניקה או תזונה בריצה הארוכה..."></textarea>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                <button type="button" id="tpWDeleteBtn" class="tp_btn" style="color:#be123c !important; border-color:#fecdd3; display:none;" onclick="deleteWorkoutFromModal();">🗑️ מחק אימון</button>
                <div style="display:flex; gap:8px; margin-right:auto;">
                    <button type="button" class="tp_btn" onclick="$('#tpWorkoutModal').hide();">ביטול</button>
                    <button type="button" id="tpWSaveBtn" class="tp_btn tp_btn_primary" onclick="saveWorkoutFromModal();">שמור אימון ✓</button>
                </div>
            </div>
        </div>
    </div>

    <!-- מודאל 3 (מאמן/אדמין): שיוך מתאמנים לתוכנית + דחיפה מרוכזת ל-Garmin -->
    <div id="tpAssignMembersModal" class="tp_modal_backdrop" onclick="if(event.target===this) $('#tpAssignMembersModal').hide();">
        <div class="tp_modal_box">
            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #f3e8ff; padding-bottom:10px; margin-bottom:10px;">
                <div>
                    <h3 id="tpAssignTitle" style="margin:0; font-family:'Rubik',sans-serif; font-size:18px; font-weight:800; color:#2e1065;">👥 שיוך מתאמנים לתוכנית</h3>
                    <div style="font-size:12px; color:#64748b; font-weight:600;">כל מתאמן יכול להיות משויך לתוכנית אחת בלבד — סימון מתאמן יעביר אותו אוטומטית לתוכנית זו</div>
                </div>
                <button type="button" onclick="$('#tpAssignMembersModal').hide();" style="width:28px; height:28px; border-radius:50%; border:1px solid #e2e8f0; background:#f8fafc; cursor:pointer; font-weight:800;">✕</button>
            </div>

            <input type="text" id="tpAssignSearchInput" class="tp_input" style="margin-bottom:8px;" placeholder="חיפוש מהיר לפי שם מתאמן..." oninput="filterAssignChecklist();">
            <div id="tpAssignChecklist" style="max-height:270px; overflow-y:auto; border:1px solid #e9d5ff; border-radius:12px; padding:8px; display:grid; grid-template-columns:1fr 1fr; gap:6px; background:#faf8ff;"></div>

            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px;">
                <button type="button" class="tp_btn" onclick="$('#tpAssignMembersModal').hide();">סגור</button>
                <button type="button" class="tp_btn tp_btn_primary" onclick="saveAssignedMembersFromModal();">שמור שיוך מתאמנים ✓</button>
            </div>
        </div>
    </div>
    <?php } ?>
</main>

<script type="text/javascript">
var IS_STAFF = <?php echo $isStaff ? 'true' : 'false'; ?>;
var LOGGED_RUNNER_ID = <?php echo $loggedRunnerId; ?>;

var gTpState = {
    plans: [],
    officialRaces: [],
    myPlanId: 0,
    activeSnapshot: null,
    garminConnected: false,
    selectedPlanId: 0,
    planDetail: null,
    weekViewMode: 'timeline', // 'timeline' (רצף מהשבוע הנוכחי + שבועות עבר מקופלים) | 'single' (דפדוף שבוע-שבוע)
    focusedWeekNum: 0,
    currentWeekNum: 1,
    totalWeeksCount: 1,
    pastDrawerOpen: false,
    expandedWeeks: {}, // weekNum -> boolean
    lastInitPlanId: 0
};

function escTp(s) {
    return $('<div>').text(String(s || '')).html();
}

function fmtDateHeb(iso) {
    if (!iso) return '';
    var p = String(iso).split('-');
    return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : iso;
}

function fmtDateShort(iso) {
    if (!iso) return '';
    var p = String(iso).split('-');
    return p.length === 3 ? (p[2] + '/' + p[1]) : iso;
}

function getRunTypeColors(typeId) {
    typeId = Number(typeId) || 1;
    if (typeof EVENT_TYPES_ATTRIBUTES !== 'undefined' && EVENT_TYPES_ATTRIBUTES[typeId]) {
        return {
            bg: EVENT_TYPES_ATTRIBUTES[typeId].getColor(),
            border: EVENT_TYPES_ATTRIBUTES[typeId].getBorderColor(),
            label: EVENT_TYPES_ATTRIBUTES[typeId].getLabel()
        };
    }
    return { bg: '#faf5ff', border: '#c084fc', label: 'אימון' };
}

function loadPlansOverview(preferPlanId) {
    $.ajax({
        url: 'php/training_plans_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'list_plans' },
        success: function (res) {
            if (!res || !res.status || res.status.ecode !== 1 || !res.data) return;
            var d = res.data;
            gTpState.plans = d.plans || [];
            if (d.official_races) {
                gTpState.officialRaces = filterFutureRacesOnly(d.official_races);
            }
            gTpState.activeSnapshot = d.active_snapshot || null;
            gTpState.garminConnected = !!d.garmin_connected;
            gTpState.myPlanId = (d.active_snapshot && d.active_snapshot.plan) ? Number(d.active_snapshot.plan.id) : 0;

            renderMyActiveHero();

            if (!IS_STAFF) {
                var runnerPlanId = gTpState.myPlanId || 0;
                gTpState.selectedPlanId = runnerPlanId;
                if (runnerPlanId > 0) {
                    $('#tpRunnerUnassignedNotice').hide();
                    loadPlanFullDetail(runnerPlanId);
                } else {
                    $('#tpSelectedPlanWorkspace').hide();
                    $('#tpRunnerUnassignedNotice').show();
                }
                return;
            }

            var toOpen = preferPlanId || gTpState.selectedPlanId || gTpState.myPlanId || (gTpState.plans[0] ? Number(gTpState.plans[0].id) : 0);
            gTpState.selectedPlanId = toOpen;
            renderPlansCards();

            if (toOpen > 0) {
                loadPlanFullDetail(toOpen);
            } else {
                $('#tpSelectedPlanWorkspace').hide();
            }
        }
    });
}

function renderMyActiveHero() {
    var snap = gTpState.activeSnapshot;
    var $hero = $('#tpMyActiveHero');
    if (!snap || !snap.plan) {
        $hero.hide();
        return;
    }

    var p = snap.plan;
    var todayList = snap.today_workouts || [];
    var todaySummary = todayList.length
        ? $.map(todayList, function (w) {
            return w.title + (w.planned_distance_km > 0 ? (' (' + w.planned_distance_km + ' ק״מ)') : '') + (w.target_pace_hint ? (' • ' + w.target_pace_hint) : '');
        }).join(' | ')
        : 'אין אימון רשום להיום בתוכנית (מנוחה / התאוששות)';

    var html =
        '<div style="flex:1; min-width:260px;">' +
            '<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">' +
                '<span style="background:rgba(253,224,71,0.22); border:1px solid #fde047; color:#fde047; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:800;">✓ התוכנית הפעילה שלי</span>' +
                '<span style="font-size:13px; color:#e9d5ff; font-weight:700;">שבוע ' + p.current_week_num + ' מתוך ' + p.total_weeks + ' • סה״כ מתוכנן השבוע: ' + snap.planned_week_km + ' ק״מ</span>' +
            '</div>' +
            '<div style="font-family:\'Rubik\',sans-serif; font-size:21px; font-weight:800; margin-bottom:4px;">' + escTp(p.plan_name) + (p.target_race_name ? (' • 🎯 ' + escTp(p.target_race_name)) : '') + '</div>' +
            '<div style="font-size:15px; color:#fdf4ff; font-weight:700;">🏃 <strong>אימון היום (' + fmtDateShort(snap.today_date) + '):</strong> ' + escTp(todaySummary) + '</div>' +
        '</div>' +
        '<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">' +
            (todayList.length ? '<button type="button" class="tp_btn tp_btn_garmin" onclick="pushMyPlanToGarmin(\'day\', ' + todayList[0].id + ');">⌚ שלח אימון היום ל-Garmin</button>' : '') +
            '<button type="button" class="tp_btn tp_btn_garmin" onclick="pushMyPlanToGarmin(\'week\', 0);">⌚ שלח כל השבוע ל-Garmin</button>' +
            '<a class="tp_btn" href="php/training_plans_api.php?action=export_ics&scope=upcoming">📅 סנכרן ליומן (.ICS)</a>' +
        '</div>';

    $hero.html(html).show();
}

function renderPlansCards() {
    if (!IS_STAFF) return;
    var $grid = $('#tpPlansCardsGrid').empty();
    if (!gTpState.plans.length) {
        $grid.html('<div style="grid-column:1/-1; padding:18px; text-align:center; color:#64748b; font-weight:700;">טרם נוצרו תוכניות אימון. לחץ למעלה על "➕ בניית תוכנית אימון חדשה" כדי ליצור את התוכנית הראשונה!</div>');
        return;
    }

    $.each(gTpState.plans, function (_, p) {
        var pid = Number(p.id);
        var isMine = (pid === gTpState.myPlanId);
        var isSel  = (pid === gTpState.selectedPlanId);

        var $card = $('<article class="tp_plan_card"></article>')
            .toggleClass('is-selected', isSel)
            .toggleClass('is-my-plan', isMine);

        var $top = $('<div></div>');
        var $badges = $('<div style="display:flex; align-items:center; justify-content:space-between; gap:6px; margin-bottom:8px;"></div>');
        var $leftBadges = $('<div style="display:flex; align-items:center; gap:5px; flex-wrap:wrap;"></div>');
        $leftBadges.append($('<span class="tp_plan_badge"></span>').css({ borderRight: '4px solid ' + p.plan_color }).text('👥 ' + p.members_count + ' מתאמנים'));
        if (isMine) {
            $leftBadges.append('<span class="tp_plan_badge mine">✓ משויך גם אליי</span>');
        }
        $badges.append($leftBadges);
        $badges.append($('<span style="font-size:12px; color:#64748b; font-weight:700;"></span>').text(fmtDateShort(p.start_date) + ' – ' + fmtDateHeb(p.end_date)));
        $top.append($badges);

        $top.append($('<h3 style="margin:0 0 4px; font-family:\'Rubik\',sans-serif; font-size:17px; font-weight:800; color:#1e1035;"></h3>').text(p.plan_name));
        if (p.target_race_name) {
            $top.append($('<div style="font-size:13px; font-weight:800; color:#6d28d9; margin-bottom:4px;"></div>').text('🎯 מרוץ מטרה: ' + p.target_race_name + (p.target_race_date ? (' (' + fmtDateHeb(p.target_race_date) + ')') : '')));
        }
        if (p.description) {
            $top.append($('<div style="font-size:13px; color:#475569; line-height:1.4;"></div>').text(p.description));
        }
        $card.append($top);

        var $foot = $('<div style="display:flex; align-items:center; justify-content:space-between; gap:6px; padding-top:8px; border-top:1px solid #f3e8ff; flex-wrap:wrap;"></div>');
        $foot.append('<span style="font-size:12px; font-weight:800; color:#5b21b6;">עריכת לוח האימונים ↓</span>');

        var $footActions = $('<div style="display:flex; align-items:center; gap:6px;"></div>');
        var $cardAssignBtn = $('<button type="button" class="tp_btn" style="padding:4px 11px; font-size:12px;" title="שיוך מתאמנים לתוכנית זו">👥 שיוך מתאמנים</button>');
        $cardAssignBtn.on('click', function (e) {
            e.stopPropagation();
            gTpState.selectedPlanId = pid;
            renderPlansCards();
            loadPlanFullDetail(pid, true);
        });
        $footActions.append($cardAssignBtn);

        var $cardDelBtn = $('<button type="button" class="tp_btn tp_btn_danger" style="padding:4px 9px; font-size:12px;" title="מחיקת תוכנית האימון">🗑️</button>');
        $cardDelBtn.on('click', function (e) {
            e.stopPropagation();
            deletePlanById(pid, p.plan_name);
        });
        $footActions.append($cardDelBtn);
        $foot.append($footActions);

        $card.append($foot);
        $card.on('click', function () {
            gTpState.selectedPlanId = pid;
            renderPlansCards();
            loadPlanFullDetail(pid, false);
        });
        $grid.append($card);
    });
}

function pushMyPlanToGarmin(scope, workoutId) {
    $.post('php/training_plans_api.php', {
        action: 'push_to_garmin',
        scope: scope,
        plan_workout_id: workoutId || 0
    }, function (res) {
        if (!res || !res.status || res.status.ecode !== 1) {
            alert((res && res.status && res.status.emessage) ? res.status.emessage : 'דחיפת האימון ל-Garmin לא הושלמה.');
            return;
        }
        alert('✓ נשלחו בהצלחה ' + (res.data.pushed_count || 1) + ' אימונים מתוכננים ליומן Garmin Connect שלך! בסנכרון הקרוב של השעון האימון יופיע אוטומטית תחת האימונים המתוזמנים.');
        loadPlansOverview(gTpState.selectedPlanId);
    }, 'json');
}

function loadPlanFullDetail(planId, openAssignAfterLoad) {
    $.ajax({
        url: 'php/training_plans_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'get_plan_detail', plan_id: planId },
        success: function (res) {
            if (!res || !res.status || res.status.ecode !== 1 || !res.data) return;
            gTpState.planDetail = res.data;
            if (res.data.official_races) {
                gTpState.officialRaces = filterFutureRacesOnly(res.data.official_races);
            }
            $('#tpSelectedPlanWorkspace').show();
            renderSelectedPlanDetail();
            if (openAssignAfterLoad && IS_STAFF) {
                openAssignMembersModal();
            }
        }
    });
}

function renderSelectedPlanDetail() {
    var d = gTpState.planDetail;
    if (!d || !d.plan) return;
    var p = d.plan;
    var pid = Number(p.id);
    var irList = d.intermediate_races || [];
    var members = d.assigned_members || [];

    var $hdr = $('#tpPlanDetailHeader').empty();
    var $topRow = $('<div style="display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:12px;"></div>');

    var $info = $('<div></div>');
    $info.append($('<h2 style="margin:0 0 4px; font-family:\'Rubik\',sans-serif; font-size:21px; font-weight:800; color:#2e1065;"></h2>').text('📅 לוח אימונים: ' + p.plan_name));
    var subMeta = 'תקופת התוכנית: ' + fmtDateHeb(p.start_date) + ' עד ' + fmtDateHeb(p.end_date) + (IS_STAFF ? (' • ' + members.length + ' מתאמנים משויכים') : '');
    if (p.target_race_name) {
        subMeta += ' • 🎯 מרוץ מטרה: ' + p.target_race_name + (p.target_race_date && p.target_race_date !== '0000-00-00' ? (' (' + fmtDateHeb(p.target_race_date) + ')') : '');
    }
    $info.append($('<div style="font-size:13.5px; font-weight:700; color:#475569;"></div>').text(subMeta));

    if (irList.length) {
        var irTxts = $.map(irList, function (ir) {
            return '🏁 ' + ir.race_name + (ir.race_date ? (' (' + fmtDateShort(ir.race_date) + ')') : '');
        });
        $info.append($('<div style="font-size:13px; font-weight:800; color:#6d28d9; margin-top:4px;"></div>').text('מרוצי ביניים בתוכנית: ' + irTxts.join('  •  ')));
    }
    if (p.coach_race_plan) {
        $info.append($('<div style="margin-top:8px; padding:8px 12px; border-radius:11px; background:#ecfdf5; border:1px solid #a7f3d0; font-size:13px; font-weight:700; color:#065f46;"></div>').text('📋 תוכנית ודגשי מרוץ מהמאמן: ' + p.coach_race_plan));
    }
    $topRow.append($info);

    if (IS_STAFF) {
        var $staffBtns = $('<div style="display:flex; gap:7px; flex-wrap:wrap;"></div>');
        var $editBtn = $('<button type="button" class="tp_btn">✏️ ערוך תקופה ומרוצים</button>').on('click', function () { openPlanMetaModal(pid); });
        var $assignBtn = $('<button type="button" class="tp_btn">👥 שיוך מתאמנים (' + members.length + ')</button>').on('click', function () { openAssignMembersModal(); });
        var $dupBtn = $('<button type="button" class="tp_btn">📋 שכפל תוכנית</button>').on('click', function () { duplicateSelectedPlan(pid, p.plan_name); });
        var $garminAllBtn = $('<button type="button" class="tp_btn tp_btn_garmin">⌚ דחוף השבוע ל-Garmin של חברי התוכנית</button>').on('click', function () { pushWeekToAllPlanMembers(); });
        var $delDirectBtn = $('<button type="button" class="tp_btn tp_btn_danger">🗑️ מחק תוכנית</button>').on('click', function () { deletePlanById(pid, p.plan_name); });
        $staffBtns.append($editBtn, $assignBtn, $dupBtn, $garminAllBtn, $delDirectBtn);
        $topRow.append($staffBtns);
    }
    $hdr.append($topRow);

    // בניית נתוני השבועות מתחילת התוכנית ועד סיומה (ראשון–שבת) + קיפול אוטומטי של שבועות שחלפו ודפדוף שבועי
    var workoutsByDate = {};
    $.each(d.workouts || [], function (_, w) {
        if (!workoutsByDate[w.workout_date]) workoutsByDate[w.workout_date] = [];
        workoutsByDate[w.workout_date].push(w);
    });

    var startParts = p.start_date.split('-');
    var endParts   = p.end_date.split('-');
    var startDt = new Date(parseInt(startParts[0], 10), parseInt(startParts[1], 10) - 1, parseInt(startParts[2], 10), 12, 0, 0);
    var endDt   = new Date(parseInt(endParts[0], 10), parseInt(endParts[1], 10) - 1, parseInt(endParts[2], 10), 12, 0, 0);

    var firstSun = new Date(startDt.getTime() - (startDt.getDay() * 86400000));
    var lastSat  = new Date(endDt.getTime() + ((6 - endDt.getDay()) * 86400000));

    var todayNow = new Date();
    var todayIso = toIsoLocal(todayNow);
    var hebDays  = ['ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת'];

    var weeksMeta = [];
    var detectedCurrentWk = 0;
    var wIdx = 0;
    for (var cs = new Date(firstSun.getTime()); cs <= lastSat && wIdx < 45; cs = new Date(cs.getTime() + 7 * 86400000)) {
        wIdx++;
        var wsIso = toIsoLocal(cs);
        var ceDt  = new Date(cs.getTime() + 6 * 86400000);
        var weIso = toIsoLocal(ceDt);
        var isCur = (todayIso >= wsIso && todayIso <= weIso);
        var isPast = (weIso < todayIso);
        if (isCur) detectedCurrentWk = wIdx;

        var wkKm = 0, wkCnt = 0;
        for (var di = 0; di < 7; di++) {
            var dIso = toIsoLocal(new Date(cs.getTime() + di * 86400000));
            var dw = workoutsByDate[dIso] || [];
            wkCnt += dw.length;
            for (var k = 0; k < dw.length; k++) {
                wkKm += Number(dw[k].planned_distance_km || 0);
            }
        }
        weeksMeta.push({
            weekNum: wIdx,
            sunDate: new Date(cs.getTime()),
            weekStartIso: wsIso,
            weekEndIso: weIso,
            isCurrentWeek: isCur,
            isPastWeek: isPast,
            totalKm: Math.round(wkKm * 10) / 10,
            workoutsCount: wkCnt
        });
    }

    var totalWeeks = weeksMeta.length || 1;
    if (!detectedCurrentWk) {
        if (weeksMeta.length && todayIso < weeksMeta[0].weekStartIso) {
            detectedCurrentWk = 1;
        } else {
            detectedCurrentWk = totalWeeks;
        }
    }
    gTpState.currentWeekNum = detectedCurrentWk;
    gTpState.totalWeeksCount = totalWeeks;

    // אתחול ראשוני בעת פתיחת תוכנית: קיפול אוטומטי של כל השבועות שכבר חלפו ומיקוד ישיר על השבוע הנוכחי!
    if (gTpState.lastInitPlanId !== pid) {
        gTpState.lastInitPlanId = pid;
        gTpState.focusedWeekNum = detectedCurrentWk;
        gTpState.pastDrawerOpen = false;
        gTpState.expandedWeeks = {};
        $.each(weeksMeta, function (_, wm) {
            // שבועות שחלפו מקופלים אוטומטית; השבוע הנוכחי והבאים פתוחים
            gTpState.expandedWeeks[wm.weekNum] = !wm.isPastWeek;
        });
    } else {
        if (gTpState.focusedWeekNum < 1 || gTpState.focusedWeekNum > totalWeeks) {
            gTpState.focusedWeekNum = detectedCurrentWk;
        }
    }

    renderWeeksNavBar(weeksMeta);

    var $weeksWrap = $('#tpPlanWeeksContainer').empty();
    var pastMetaList = $.grep(weeksMeta, function (wm) { return wm.isPastWeek; });
    var activeAndFutureList = $.grep(weeksMeta, function (wm) { return !wm.isPastWeek; });

    function buildWeekBlockDom(wm) {
        var weekNum = wm.weekNum;
        var isExpanded = (gTpState.weekViewMode === 'single') ? true : !!gTpState.expandedWeeks[weekNum];
        var isFocused  = (gTpState.focusedWeekNum === weekNum);

        var $daysGrid = $('<div class="tp_days_grid"></div>');
        for (var dIdx = 0; dIdx < 7; dIdx++) {
            var dayDt = new Date(wm.sunDate.getTime() + dIdx * 86400000);
            var dayIso = toIsoLocal(dayDt);
            var outside = (dayIso < p.start_date || dayIso > p.end_date);
            var isToday = (dayIso === todayIso);

            var $cell = $('<div class="tp_day_cell"></div>')
                .toggleClass('is-today', isToday)
                .toggleClass('is-outside-period', outside);

            var $dHead = $('<div class="tp_day_head"></div>');
            $dHead.append($('<span></span>').text(hebDays[dIdx] + ' ' + fmtDateShort(dayIso)));
            if (isToday) {
                $dHead.append('<span style="background:#d91b82; color:#fff; padding:0 6px; border-radius:999px; font-size:10.5px;">היום</span>');
            }
            $cell.append($dHead);

            var dayWorkouts = workoutsByDate[dayIso] || [];
            $.each(dayWorkouts, function (_, w) {
                var tc = getRunTypeColors(w.run_type_id);
                var $chip = $('<div class="tp_workout_chip"></div>').css({
                    backgroundColor: tc.bg,
                    borderColor: tc.border,
                    borderRightColor: tc.border
                });
                $chip.append($('<div class="tp_w_title"></div>').text(w.title));

                var metaBits = [];
                if (w.planned_distance_km > 0) metaBits.push(w.planned_distance_km + ' ק״מ');
                if (w.garmin_summary) { metaBits.push('⌚ ' + w.garmin_summary); } else if (w.repeats_count > 0 && w.rep_distance_m > 0) { metaBits.push(w.repeats_count + '×' + w.rep_distance_m + 'מ׳'); }
                if (w.target_pace_hint) metaBits.push(w.target_pace_hint);
                if (metaBits.length) {
                    $chip.append($('<div class="tp_w_meta"></div>').text(metaBits.join(' • ')));
                }
                if (w.details) {
                    $chip.append($('<div class="tp_w_desc"></div>').text(w.details));
                }

                (function (capturedDayIso, capturedW, capturedMetaBits, capturedWkNum) {
                    $chip.on('click', function () {
                        gTpState.focusedWeekNum = capturedWkNum;
                        if (IS_STAFF) {
                            openWorkoutEditorModal(pid, capturedDayIso, capturedW);
                        } else {
                            alert(capturedW.title + (capturedMetaBits.length ? ('\n' + capturedMetaBits.join(' • ')) : '') + (capturedW.details ? ('\n\n' + capturedW.details) : ''));
                        }
                    });
                })(dayIso, w, metaBits, weekNum);
                $cell.append($chip);
            });

            if (IS_STAFF && !outside) {
                (function (capturedIso, capturedWkNum) {
                    var $addBtn = $('<button type="button" class="tp_add_day_btn">+ אימון</button>');
                    $addBtn.on('click', function () {
                        gTpState.focusedWeekNum = capturedWkNum;
                        openWorkoutEditorModal(pid, capturedIso, null);
                    });
                    $cell.append($addBtn);
                })(dayIso, weekNum);
            }

            $daysGrid.append($cell);
        }

        var $wBlock = $('<div class="tp_week_block" id="tpWeekBlock_' + weekNum + '"></div>')
            .toggleClass('is-current-week', wm.isCurrentWeek)
            .toggleClass('is-past-week', wm.isPastWeek)
            .toggleClass('is-collapsed', !isExpanded)
            .toggleClass('is-focused-week', isFocused && gTpState.weekViewMode === 'timeline');

        var $wHdr = $('<div class="tp_week_header"></div>');
        var statusBadge = wm.isCurrentWeek
            ? ' <span class="tp_plan_badge mine" style="margin-right:6px;">השבוע הנוכחי</span>'
            : (wm.isPastWeek ? ' <span class="tp_plan_badge" style="background:#e2e8f0; color:#475569; margin-right:6px;">שבוע שחלף</span>' : '');
        var wTitleHtml = '<strong style="font-family:Rubik,sans-serif; font-size:14.5px; color:#2e1065;">שבוע ' + weekNum + ' מתוך ' + totalWeeks + ' (' + fmtDateShort(wm.weekStartIso) + ' – ' + fmtDateShort(wm.weekEndIso) + ')</strong>' +
            statusBadge +
            ' <span style="font-size:13px; font-weight:800; color:#5b21b6; margin-right:10px;">סה״כ מתוכנן: ' + wm.totalKm + ' ק״מ (' + wm.workoutsCount + ' אימונים)</span>';
        var $titleLeft = $('<div style="cursor:pointer;"></div>').html(wTitleHtml);

        var $rightControls = $('<div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;"></div>');
        if (IS_STAFF && weekNum < totalWeeks) {
            (function (capturedWeekStart, capturedWkNum) {
                var $copyWkBtn = $('<button type="button" class="tp_btn" style="padding:3px 10px; font-size:12px;">📑 שכפל לשבוע ' + (capturedWkNum + 1) + '</button>');
                $copyWkBtn.on('click', function (ev) {
                    ev.stopPropagation();
                    gTpState.focusedWeekNum = capturedWkNum + 1;
                    copyWeekToNext(pid, capturedWeekStart, capturedWkNum);
                });
                $rightControls.append($copyWkBtn);
            })(wm.weekStartIso, weekNum);
        }

        if (gTpState.weekViewMode === 'timeline') {
            var $foldBtn = $('<button type="button" class="tp_week_toggle_btn"></button>')
                .text(isExpanded ? '▾ קפל שבוע' : '◀ פתח שבוע');
            var toggleFn = function () {
                var nowOpen = !$wBlock.hasClass('is-collapsed');
                var nextOpen = !nowOpen;
                gTpState.expandedWeeks[weekNum] = nextOpen;
                $wBlock.toggleClass('is-collapsed', !nextOpen);
                $foldBtn.text(nextOpen ? '▾ קפל שבוע' : '◀ פתח שבוע');
            };
            $foldBtn.on('click', function (ev) { ev.stopPropagation(); toggleFn(); });
            $titleLeft.on('click', toggleFn);
            $rightControls.append($foldBtn);
        }

        $wHdr.append($titleLeft).append($rightControls);
        $wBlock.append($wHdr).append($daysGrid);
        return $wBlock;
    }

    // מצב 1: דפדוף שבוע-שבוע (מציג רק את השבוע שבפוקוס)
    if (gTpState.weekViewMode === 'single') {
        var targetMeta = weeksMeta[gTpState.focusedWeekNum - 1] || weeksMeta[0];
        if (targetMeta) {
            $weeksWrap.append(buildWeekBlockDom(targetMeta));
        }
        return;
    }

    // מצב 2 (ברירת מחדל): רצף מהשבוע הנוכחי — כל השבועות שכבר חלפו מקופלים במגירה עליונה כך שהלוח נפתח ישר על השבוע הנוכחי!
    if (pastMetaList.length > 0 && activeAndFutureList.length > 0) {
        var pastKmSum = 0;
        $.each(pastMetaList, function (_, pm) { pastKmSum += pm.totalKm; });
        pastKmSum = Math.round(pastKmSum * 10) / 10;

        var $drawerBtn = $('<button type="button" class="tp_past_drawer_toggle"></button>');
        var $pastContainer = $('<div id="tpPastWeeksDrawer"></div>').toggle(!!gTpState.pastDrawerOpen);

        var updateDrawerBtnLabel = function () {
            var arrow = gTpState.pastDrawerOpen ? '▴ הסתר שבועות שחלפו' : '▾ הצג שבועות שחלפו';
            $drawerBtn.html(
                '<span>📂 <strong>' + pastMetaList.length + ' שבועות אימון שכבר חלפו</strong> מקופלים אוטומטית (סה״כ ' + pastKmSum + ' ק״מ מתוכננים)</span>' +
                '<span style="color:#6d28d9;">' + arrow + '</span>'
            );
        };
        updateDrawerBtnLabel();

        $drawerBtn.on('click', function () {
            gTpState.pastDrawerOpen = !gTpState.pastDrawerOpen;
            $pastContainer.slideToggle(160);
            updateDrawerBtnLabel();
        });

        $.each(pastMetaList, function (_, pm) {
            $pastContainer.append(buildWeekBlockDom(pm));
        });
        $weeksWrap.append($drawerBtn).append($pastContainer);

        $.each(activeAndFutureList, function (_, fm) {
            $weeksWrap.append(buildWeekBlockDom(fm));
        });
    } else {
        // אם כל השבועות עתידיים או שכל התוכנית כבר הסתיימה
        $.each(weeksMeta, function (_, wm) {
            $weeksWrap.append(buildWeekBlockDom(wm));
        });
    }
}

function renderWeeksNavBar(weeksMeta) {
    var $nav = $('#tpWeeksNavBar').empty();
    if (!weeksMeta || !weeksMeta.length) {
        $nav.hide();
        return;
    }
    var total = weeksMeta.length;
    var curFocus = gTpState.focusedWeekNum || gTpState.currentWeekNum || 1;

    var $leftGrp = $('<div class="tp_weeks_pager_grp"></div>');
    var $prevBtn = $('<button type="button" class="tp_btn" style="padding:5px 12px; font-size:12.5px;">שבוע קודם →</button>')
        .prop('disabled', curFocus <= 1)
        .css('opacity', curFocus <= 1 ? 0.45 : 1)
        .on('click', function () { navigateToPlanWeek(curFocus - 1, true); });

    var $sel = $('<select id="tpWeekJumpSelect" class="tp_week_jump_select" aria-label="קפיצה לשבוע בתוכנית"></select>');
    $.each(weeksMeta, function (_, wm) {
        var tag = wm.isCurrentWeek ? ' • השבוע הנוכחי ⭐' : (wm.isPastWeek ? ' (חלף)' : '');
        $sel.append(
            $('<option></option>')
                .val(wm.weekNum)
                .text('שבוע ' + wm.weekNum + ' מתוך ' + total + ' (' + fmtDateShort(wm.weekStartIso) + ' – ' + fmtDateShort(wm.weekEndIso) + ')' + tag)
        );
    });
    $sel.val(String(curFocus));
    $sel.on('change', function () {
        navigateToPlanWeek(parseInt($(this).val(), 10) || 1, true);
    });

    var $nextBtn = $('<button type="button" class="tp_btn" style="padding:5px 12px; font-size:12.5px;">← שבוע הבא</button>')
        .prop('disabled', curFocus >= total)
        .css('opacity', curFocus >= total ? 0.45 : 1)
        .on('click', function () { navigateToPlanWeek(curFocus + 1, true); });

    $leftGrp.append($prevBtn, $sel, $nextBtn);

    if (curFocus !== gTpState.currentWeekNum) {
        var $goCurBtn = $('<button type="button" class="tp_btn tp_btn_primary" style="padding:5px 12px; font-size:12.5px;">🎯 קפוץ לשבוע הנוכחי</button>')
            .on('click', function () { navigateToPlanWeek(gTpState.currentWeekNum, true); });
        $leftGrp.append($goCurBtn);
    }

    var $rightGrp = $('<div class="tp_view_mode_pills" role="tablist" aria-label="מצב תצוגת שבועות"></div>');
    var $modeTimeline = $('<button type="button" class="tp_view_mode_btn"></button>')
        .toggleClass('active', gTpState.weekViewMode === 'timeline')
        .text('📚 רצף מהשבוע הנוכחי')
        .on('click', function () {
            if (gTpState.weekViewMode === 'timeline') return;
            gTpState.weekViewMode = 'timeline';
            renderSelectedPlanDetail();
        });
    var $modeSingle = $('<button type="button" class="tp_view_mode_btn"></button>')
        .toggleClass('active', gTpState.weekViewMode === 'single')
        .text('📄 דפדוף שבוע-שבוע')
        .on('click', function () {
            if (gTpState.weekViewMode === 'single') return;
            gTpState.weekViewMode = 'single';
            renderSelectedPlanDetail();
        });
    $rightGrp.append($modeTimeline, $modeSingle);

    $nav.append($leftGrp, $rightGrp).show();
}

function navigateToPlanWeek(targetWeekNum, shouldScroll) {
    if (!gTpState.planDetail) return;
    var total = gTpState.totalWeeksCount || 1;
    targetWeekNum = Math.max(1, Math.min(total, targetWeekNum));
    gTpState.focusedWeekNum = targetWeekNum;

    // אם מדפדפים במצב רצף לשבוע שחלף — נפתח אוטומטית את מגירת שבועות העבר ואת אותו שבוע!
    if (gTpState.weekViewMode === 'timeline') {
        if (targetWeekNum < gTpState.currentWeekNum) {
            gTpState.pastDrawerOpen = true;
        }
        gTpState.expandedWeeks[targetWeekNum] = true;
    }

    renderSelectedPlanDetail();

    if (shouldScroll && gTpState.weekViewMode === 'timeline') {
        var $el = $('#tpWeekBlock_' + targetWeekNum);
        if ($el.length) {
            $('html, body').animate({ scrollTop: Math.max(0, $el.offset().top - 90) }, 220);
        }
    }
}

function toIsoLocal(dt) {
    return dt.getFullYear() + '-' + ('0' + (dt.getMonth() + 1)).slice(-2) + '-' + ('0' + dt.getDate()).slice(-2);
}

// === סינון מרוצים עתידיים ובניית בורר מרוץ יעד / מרוץ ביניים ===
function getTodayIsoStr() {
    return toIsoLocal(new Date());
}

function filterFutureRacesOnly(list) {
    var todayIso = getTodayIsoStr();
    var out = [];
    $.each(list || [], function (_, r) {
        var dt = String(r.race_date || '');
        if (dt && dt >= todayIso) {
            out.push(r);
        }
    });
    out.sort(function (a, b) {
        return String(a.race_date || '').localeCompare(String(b.race_date || ''));
    });
    return out;
}

function snapDistanceOptionVal(distNum, defaultVal) {
    var d = parseFloat(distNum);
    if (!isFinite(d) || d <= 0) return defaultVal || '42.195';
    var known = [42.195, 30, 21.097, 15, 10, 5];
    var best = known[0], minDiff = 999;
    for (var i = 0; i < known.length; i++) {
        var df = Math.abs(d - known[i]);
        if (df < minDiff) { minDiff = df; best = known[i]; }
    }
    return String(best);
}

function buildFutureRaceSelectOptionsHtml($selectEl, emptyPrompt) {
    $selectEl.empty();
    $selectEl.append($('<option value=""></option>').text(emptyPrompt || '-- בחר מרוץ עתידי מהרשימה --'));
    $selectEl.append('<option value="__new__" style="font-weight:800; color:#6d28d9;">➕ יצירת מרוץ חדש (יוסף לרשימת המרוצים)...</option>');

    var futureList = filterFutureRacesOnly(gTpState.officialRaces || []);
    $.each(futureList, function (_, r) {
        var label = r.race_name + (r.race_date ? (' (' + fmtDateHeb(r.race_date) + ')') : '');
        var $opt = $('<option></option>')
            .val(String(r.id))
            .attr('data-rname', r.base_name || r.race_name)
            .attr('data-fullname', r.race_name)
            .attr('data-rdate', r.race_date || '')
            .attr('data-rdist', r.race_distance || '')
            .text('🏁 ' + label);
        $selectEl.append($opt);
    });
}

function populateTargetRacePickerDropdown(selectedRaceId, existingName, existingDate, existingDist) {
    var $picker = $('#tpMetaRacePicker');
    buildFutureRaceSelectOptionsHtml($picker, '-- ללא מרוץ מטרה / בחר מרוץ עתידי מהרשימה --');
    $('#tpMetaRaceDate').attr('min', getTodayIsoStr());

    var matchedVal = '';
    if (selectedRaceId && Number(selectedRaceId) > 0 && $picker.find('option[value="' + selectedRaceId + '"]').length) {
        matchedVal = String(selectedRaceId);
    } else if (existingName) {
        // ניסיון להתאים לפי שם ותאריך ברשימת המרוצים העתידיים
        $picker.find('option').each(function () {
            var v = $(this).val();
            if (!v || v === '__new__') return;
            var fn = $(this).attr('data-fullname') || '';
            var bn = $(this).attr('data-rname') || '';
            var dt = $(this).attr('data-rdate') || '';
            if ((fn === existingName || bn === existingName) && (!existingDate || dt === existingDate)) {
                matchedVal = v;
                return false;
            }
        });
        // אם התוכנית נערכה עם מרוץ מותאם או מרוץ שלא ברשימה — נשמר אותו גלוי לעריכה
        if (!matchedVal) {
            matchedVal = '__custom_existing__';
            $picker.append($('<option value="__custom_existing__"></option>').text('🎯 ' + existingName + (existingDate ? (' (' + fmtDateHeb(existingDate) + ')') : '')));
        }
    }

    $picker.val(matchedVal);
    $('#tpMetaRaceId').val(selectedRaceId && Number(selectedRaceId) > 0 ? selectedRaceId : '0');
    $('#tpMetaRaceName').val(existingName || '');
    $('#tpMetaRaceDist').val(snapDistanceOptionVal(existingDist, '42.195'));
    $('#tpMetaRaceDate').val(existingDate || '');
    syncTargetRaceFieldsVisibility();
}

function syncTargetRaceFieldsVisibility() {
    var val = $('#tpMetaRacePicker').val();
    if (!val) {
        $('#tpMetaRaceDetailsGrid').hide();
        $('#tpMetaSaveNewRaceWrap').hide();
        $('#tpMetaRaceId').val('0');
        $('#tpMetaRaceName, #tpMetaRaceDate').val('');
        return;
    }
    $('#tpMetaRaceDetailsGrid').css('display', 'grid');
    if (val === '__new__') {
        $('#tpMetaRaceNameLbl').text('שם מרוץ היעד החדש *:');
        $('#tpMetaRaceName').prop('readonly', false);
        $('#tpMetaSaveNewRaceWrap').show();
    } else if (val === '__custom_existing__') {
        $('#tpMetaRaceNameLbl').text('שם מרוץ המטרה:');
        $('#tpMetaRaceName').prop('readonly', false);
        $('#tpMetaSaveNewRaceWrap').hide();
    } else {
        $('#tpMetaRaceNameLbl').text('מרוץ נבחר מהרשימה:');
        $('#tpMetaRaceName').prop('readonly', false);
        $('#tpMetaSaveNewRaceWrap').hide();
    }
}

function onTargetRacePickerChange() {
    var $picker = $('#tpMetaRacePicker');
    var val = $picker.val();
    if (!val) {
        syncTargetRaceFieldsVisibility();
        return;
    }
    if (val === '__new__') {
        $('#tpMetaRaceId').val('0');
        $('#tpMetaRaceName').val('').focus();
        $('#tpMetaRaceDate').val('');
        $('#tpMetaRaceDist').val('42.195');
        syncTargetRaceFieldsVisibility();
        return;
    }
    if (val !== '__custom_existing__') {
        var $opt = $picker.find('option:selected');
        $('#tpMetaRaceId').val(val);
        $('#tpMetaRaceName').val($opt.attr('data-rname') || $opt.attr('data-fullname') || '');
        if ($opt.attr('data-rdate')) {
            $('#tpMetaRaceDate').val($opt.attr('data-rdate'));
        }
        if ($opt.attr('data-rdist')) {
            $('#tpMetaRaceDist').val(snapDistanceOptionVal($opt.attr('data-rdist'), '42.195'));
        }
    }
    syncTargetRaceFieldsVisibility();
}

function quickCreateNewOfficialRaceForTarget() {
    var rName = $.trim($('#tpMetaRaceName').val());
    var rDate = $('#tpMetaRaceDate').val();
    var rDist = $('#tpMetaRaceDist').val();
    if (!rName || !rDate) {
        alert('נא להזין שם מרוץ ותאריך עתידי למרוץ החדש.');
        return;
    }
    if (rDate < getTodayIsoStr()) {
        alert('נא לבחור תאריך עתידי למרוץ.');
        return;
    }
    $('#tpBtnQuickCreateTargetRace').prop('disabled', true).text('יוצר...');
    $.post('php/training_plans_api.php', {
        action: 'create_official_race',
        race_name: rName,
        race_date: rDate,
        race_distance: rDist
    }, function (res) {
        $('#tpBtnQuickCreateTargetRace').prop('disabled', false).text('➕ שמור מרוץ ברשימה');
        if (!res || !res.status || res.status.ecode !== 1 || !res.data) {
            alert((res && res.status && res.status.emessage) ? res.status.emessage : 'יצירת המרוץ נכשלה.');
            return;
        }
        if (res.data.official_races) {
            gTpState.officialRaces = filterFutureRacesOnly(res.data.official_races);
        }
        var newId = Number(res.data.race_id) || 0;
        populateTargetRacePickerDropdown(newId, rName, rDate, rDist);
        refreshAllIntermRowDropdowns();
    }, 'json');
}

function refreshAllIntermRowDropdowns() {
    $('#tpIntermRacesRows .tp_interm_row').each(function () {
        var $row = $(this);
        var $sel = $row.find('.ir_picker');
        var curVal = $sel.val();
        var curName = $.trim($row.find('.ir_name').val());
        var curDate = $row.find('.ir_date').val();
        buildFutureRaceSelectOptionsHtml($sel, '-- בחר מרוץ ביניים עתידי מהרשימה --');
        if (curVal && $sel.find('option[value="' + curVal + '"]').length) {
            $sel.val(curVal);
        } else if (curName) {
            var foundVal = '';
            $sel.find('option').each(function () {
                var v = $(this).val();
                if (!v || v === '__new__') return;
                if (($(this).attr('data-rname') === curName || $(this).attr('data-fullname') === curName) && (!curDate || $(this).attr('data-rdate') === curDate)) {
                    foundVal = v;
                    return false;
                }
            });
            if (foundVal) {
                $sel.val(foundVal);
            } else {
                $sel.append($('<option value="__custom__"></option>').text('🏁 ' + curName));
                $sel.val('__custom__');
            }
        }
    });
}

// === עריכת / יצירת תוכנית אימון (מאמן ואדמין) ===
function openPlanMetaModal(planId) {
    $('#tpIntermRacesRows').empty();
    if (planId > 0 && gTpState.planDetail && Number(gTpState.planDetail.plan.id) === Number(planId)) {
        var p = gTpState.planDetail.plan;
        $('#tpPlanMetaTitle').text('✏️ עריכת תוכנית: ' + p.plan_name);
        $('#tpMetaPlanId').val(p.id);
        $('#tpMetaName').val(p.plan_name || '');
        $('#tpMetaColor').val(p.plan_color || '#6d28d9');
        $('#tpMetaStart').val(p.start_date || '');
        $('#tpMetaEnd').val(p.end_date || '');
        $('#tpMetaDesc').val(p.description || '');
        var exDate = (p.target_race_date && p.target_race_date !== '0000-00-00') ? p.target_race_date : '';
        populateTargetRacePickerDropdown(p.target_race_id || 0, p.target_race_name || '', exDate, p.target_race_distance || 42.195);
        $('#tpMetaCoachPlan').val(p.coach_race_plan || '');
        $.each(gTpState.planDetail.intermediate_races || [], function (_, ir) {
            addIntermRaceRow(ir);
        });
        $('#tpDeletePlanBtn').show();
    } else {
        var today = new Date();
        var in8Weeks = new Date(today.getTime() + 56 * 86400000);
        $('#tpPlanMetaTitle').text('➕ בניית תוכנית אימון חדשה');
        $('#tpMetaPlanId').val('0');
        $('#tpMetaName, #tpMetaDesc, #tpMetaCoachPlan').val('');
        $('#tpMetaColor').val('#6d28d9');
        $('#tpMetaStart').val(toIsoLocal(today));
        $('#tpMetaEnd').val(toIsoLocal(in8Weeks));
        populateTargetRacePickerDropdown(0, '', '', 42.195);
        $('#tpDeletePlanBtn').hide();
    }
    $('#tpMetaPropagateChk').prop('checked', true);
    $('#tpMetaOverwritePersonalChk').prop('checked', false);
    $('#tpOverwritePersonalWrap').show();
    $('#tpPlanMetaModal').css('display', 'flex');
}

function addIntermRaceRow(ir) {
    ir = ir || {};
    var $row = $('<div class="tp_interm_row"></div>');
    var $topGrid = $('<div class="tp_interm_top_grid"></div>');
    var $subGrid = $('<div class="tp_interm_sub_grid"></div>');

    var $picker = $('<select class="tp_input ir_picker"></select>');
    buildFutureRaceSelectOptionsHtml($picker, '-- בחר מרוץ ביניים עתידי מהרשימה --');

    var $nt = $('<input type="text" class="tp_input ir_notes" placeholder="דגשי מאמן לתחרות זו...">').val(ir.coach_notes || '');
    var $del = $('<button type="button" class="tp_btn tp_btn_danger" style="padding:4px 10px;" title="הסר מרוץ ביניים">✕</button>').on('click', function () { $row.remove(); });
    $topGrid.append($picker, $nt, $del);

    var $nm = $('<input type="text" class="tp_input ir_name" placeholder="שם המרוץ החדש *">').val(ir.race_name || '');
    var $ds = $('<select class="tp_input ir_dist"><option value="21.097">חצי מרתון (21.1)</option><option value="15">15 ק״מ</option><option value="10">10 ק״מ</option><option value="5">5 ק״מ</option><option value="30">30 ק״מ</option><option value="42.195">מרתון (42.2)</option></select>');
    $ds.val(snapDistanceOptionVal(ir.race_distance, '21.097'));
    var $dt = $('<input type="date" class="tp_input ir_date">').attr('min', getTodayIsoStr()).val(ir.race_date || '');
    var $saveNewIrBtn = $('<button type="button" class="tp_btn tp_btn_primary ir_save_new_btn" style="height:36px; padding:0 11px; font-size:12px; white-space:nowrap; display:none;">➕ שמור ברשימה</button>');

    $subGrid.append($nm, $ds, $dt, $saveNewIrBtn);
    $row.append($topGrid, $subGrid);

    function syncIrRowUI() {
        var pv = $picker.val();
        if (!pv) {
            $subGrid.hide();
            $saveNewIrBtn.hide();
        } else if (pv === '__new__') {
            $subGrid.css('display', 'grid');
            $saveNewIrBtn.show();
        } else {
            $subGrid.css('display', 'grid');
            $saveNewIrBtn.hide();
        }
    }

    $picker.on('change', function () {
        var pv = $picker.val();
        if (!pv) {
            $nm.val('');
            $dt.val('');
            syncIrRowUI();
            return;
        }
        if (pv === '__new__') {
            $nm.val('').focus();
            $dt.val('');
            $ds.val('21.097');
            syncIrRowUI();
            return;
        }
        if (pv !== '__custom__') {
            var $opt = $picker.find('option:selected');
            $nm.val($opt.attr('data-rname') || $opt.attr('data-fullname') || '');
            if ($opt.attr('data-rdate')) $dt.val($opt.attr('data-rdate'));
            if ($opt.attr('data-rdist')) $ds.val(snapDistanceOptionVal($opt.attr('data-rdist'), '21.097'));
        }
        syncIrRowUI();
    });

    $saveNewIrBtn.on('click', function () {
        var rName = $.trim($nm.val());
        var rDate = $dt.val();
        var rDist = $ds.val();
        if (!rName || !rDate) {
            alert('נא להזין שם מרוץ ותאריך עתידי.');
            return;
        }
        if (rDate < getTodayIsoStr()) {
            alert('נא לבחור תאריך עתידי למרוץ.');
            return;
        }
        $saveNewIrBtn.prop('disabled', true).text('יוצר...');
        $.post('php/training_plans_api.php', {
            action: 'create_official_race',
            race_name: rName,
            race_date: rDate,
            race_distance: rDist
        }, function (res) {
            $saveNewIrBtn.prop('disabled', false).text('➕ שמור ברשימה');
            if (!res || !res.status || res.status.ecode !== 1 || !res.data) {
                alert((res && res.status && res.status.emessage) ? res.status.emessage : 'יצירת המרוץ נכשלה.');
                return;
            }
            if (res.data.official_races) {
                gTpState.officialRaces = filterFutureRacesOnly(res.data.official_races);
            }
            var createdId = Number(res.data.race_id) || 0;
            buildFutureRaceSelectOptionsHtml($picker, '-- בחר מרוץ ביניים עתידי מהרשימה --');
            if (createdId > 0 && $picker.find('option[value="' + createdId + '"]').length) {
                $picker.val(String(createdId));
            }
            syncIrRowUI();
            // נעדכן גם את בורר מרוץ המטרה ושאר השורות כך שיכירו מיד את המרוץ החדש
            var curTargetPick = $('#tpMetaRacePicker').val();
            populateTargetRacePickerDropdown(
                (curTargetPick && curTargetPick !== '__new__' && curTargetPick !== '__custom_existing__') ? curTargetPick : $('#tpMetaRaceId').val(),
                $('#tpMetaRaceName').val(),
                $('#tpMetaRaceDate').val(),
                $('#tpMetaRaceDist').val()
            );
            refreshAllIntermRowDropdowns();
        }, 'json');
    });

    // אתחול מצב השורה (קיים או חדש)
    if (ir.race_name) {
        var matchedIrVal = '';
        $picker.find('option').each(function () {
            var v = $(this).val();
            if (!v || v === '__new__') return;
            if (($(this).attr('data-rname') === ir.race_name || $(this).attr('data-fullname') === ir.race_name) && (!ir.race_date || $(this).attr('data-rdate') === ir.race_date)) {
                matchedIrVal = v;
                return false;
            }
        });
        if (matchedIrVal) {
            $picker.val(matchedIrVal);
        } else {
            $picker.append($('<option value="__custom__"></option>').text('🏁 ' + ir.race_name));
            $picker.val('__custom__');
        }
        syncIrRowUI();
    } else {
        syncIrRowUI();
    }

    $('#tpIntermRacesRows').append($row);
}

function savePlanMeta() {
    var name = $.trim($('#tpMetaName').val());
    var sd = $('#tpMetaStart').val();
    var ed = $('#tpMetaEnd').val();
    if (!name || !sd || !ed) {
        alert('נא למלא שם תוכנית, תאריך התחלה ותאריך סיום.');
        return;
    }

    var targetPickerVal = $('#tpMetaRacePicker').val();
    var isNewTargetRace = (targetPickerVal === '__new__') ? 1 : 0;
    var tRaceName = targetPickerVal ? $.trim($('#tpMetaRaceName').val()) : '';
    var tRaceDate = targetPickerVal ? $('#tpMetaRaceDate').val() : '';
    var tRaceDist = $('#tpMetaRaceDist').val();
    var tRaceId   = (!isNewTargetRace && targetPickerVal && targetPickerVal !== '__custom_existing__') ? targetPickerVal : $('#tpMetaRaceId').val();

    if (isNewTargetRace && (!tRaceName || !tRaceDate)) {
        alert('בחרת ליצור מרוץ יעד חדש — נא להזין שם מרוץ ותאריך עתידי (או לבחור מרוץ קיים מהרשימה).');
        return;
    }
    if (isNewTargetRace && tRaceDate < getTodayIsoStr()) {
        alert('תאריך מרוץ יעד חדש חייב להיות עתידי.');
        return;
    }

    var interm = [];
    var invalidIr = false;
    $('#tpIntermRacesRows .tp_interm_row').each(function () {
        var pv = $(this).find('.ir_picker').val();
        if (!pv) return;
        var rn = $.trim($(this).find('.ir_name').val());
        var rd = $(this).find('.ir_date').val();
        if (pv === '__new__' && (!rn || !rd || rd < getTodayIsoStr())) {
            invalidIr = true;
            return false;
        }
        if (!rn) return;
        interm.push({
            race_name: rn,
            race_date: rd,
            race_distance: $(this).find('.ir_dist').val(),
            coach_notes: $.trim($(this).find('.ir_notes').val()),
            is_new_race: (pv === '__new__') ? 1 : 0
        });
    });
    if (invalidIr) {
        alert('אחד ממרוצי הביניים החדשים חסר שם או תאריך עתידי תקין.');
        return;
    }

    $('#tpSavePlanMetaBtn').prop('disabled', true).text('שומר...');
    $.post('php/training_plans_api.php', {
        action: 'save_plan',
        plan_id: $('#tpMetaPlanId').val(),
        plan_name: name,
        plan_color: $('#tpMetaColor').val(),
        start_date: sd,
        end_date: ed,
        description: $('#tpMetaDesc').val(),
        target_race_id: tRaceId,
        target_race_name: tRaceName,
        target_race_distance: tRaceDist,
        target_race_date: tRaceDate,
        create_new_target_race: isNewTargetRace,
        coach_race_plan: $('#tpMetaCoachPlan').val(),
        intermediate_races_json: JSON.stringify(interm),
        propagate_races_to_members: $('#tpMetaPropagateChk').is(':checked') ? 1 : 0,
        overwrite_personal_notes: ($('#tpMetaPropagateChk').is(':checked') && $('#tpMetaOverwritePersonalChk').is(':checked')) ? 1 : 0
    }, function (res) {
        $('#tpSavePlanMetaBtn').prop('disabled', false).text('שמור תוכנית ✓');
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#tpPlanMetaModal').hide();
        loadPlansOverview(Number(res.data.plan_id));
    }, 'json');
}

function deletePlanById(pid, planName) {
    pid = parseInt(pid, 10) || 0;
    if (!pid) return;
    var titleTxt = planName ? ('"' + planName + '"') : 'זו';
    if (!confirm('למחוק לצמיתות את תוכנית האימון ' + titleTxt + ' ואת כל האימונים שבתוכה?')) return;
    $.post('php/training_plans_api.php', { action: 'delete_plan', plan_id: pid }, function (res) {
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('מחיקת התוכנית נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#tpPlanMetaModal').hide();
        if (Number(gTpState.selectedPlanId) === pid) {
            gTpState.selectedPlanId = 0;
        }
        loadPlansOverview(0);
    }, 'json');
}

function deleteCurrentPlan() {
    var pid = parseInt($('#tpMetaPlanId').val(), 10) || 0;
    var pName = $.trim($('#tpMetaName').val());
    deletePlanById(pid, pName);
}

function duplicateSelectedPlan(planId, oldName) {
    var newName = prompt('בחר שם לתוכנית המשוכפלת (כל האימונים ומרוצי הביניים יועתקו אליה):', oldName + ' - קבוצה ב׳');
    if (!newName) return;
    $.post('php/training_plans_api.php', {
        action: 'duplicate_plan',
        plan_id: planId,
        new_name: newName
    }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            loadPlansOverview(Number(res.data.plan_id));
        }
    }, 'json');
}

// === עריכת אימון יומי בתוך התוכנית + בונה בלוקים גמיש ל-Garmin (ללא חימום/שחרור, מנוחות עד לחיצה על Lap) ===
var gWorkoutGarminBlocks = [];

function tpDefaultRunStep(distVal, unitStr) {
    return { kind: 'run', dist_val: (distVal !== undefined && distVal !== null ? distVal : ''), unit: unitStr || 'm', pace_hint: '' };
}

function tpAddGarminRepeatBlock() {
    gWorkoutGarminBlocks.push({
        kind: 'repeat',
        repeats: 3,
        steps: [ tpDefaultRunStep(800, 'm'), tpDefaultRunStep(1600, 'm') ]
    });
    tpRenderGarminBlocksEditor();
}

function tpAddGarminTopRunStep() {
    gWorkoutGarminBlocks.push(tpDefaultRunStep('', 'km'));
    tpRenderGarminBlocksEditor();
}

function tpAddGarminTopRestLap() {
    gWorkoutGarminBlocks.push({ kind: 'rest_lap' });
    tpRenderGarminBlocksEditor();
}

function tpStepToMeters(st) {
    var v = parseFloat(st.dist_val);
    if (!isFinite(v) || v <= 0) return 0;
    return Math.round(st.unit === 'km' ? (v * 1000) : v);
}

function tpSerializeGarminBlocks() {
    var out = [];
    $.each(gWorkoutGarminBlocks, function (_, blk) {
        if (blk.kind === 'repeat') {
            var reps = Math.max(1, parseInt(blk.repeats, 10) || 1);
            var cleanInner = [];
            $.each(blk.steps || [], function (__, st) {
                if (st.kind === 'rest_lap') {
                    cleanInner.push({ kind: 'rest_lap' });
                } else {
                    var dm = tpStepToMeters(st);
                    if (dm > 0) {
                        cleanInner.push({ kind: 'run', distance_m: dm, unit: st.unit || 'm', pace_hint: $.trim(st.pace_hint || '') });
                    }
                }
            });
            if (cleanInner.length) {
                out.push({ kind: 'repeat', repeats: reps, steps: cleanInner });
            }
        } else if (blk.kind === 'rest_lap') {
            out.push({ kind: 'rest_lap' });
        } else if (blk.kind === 'run') {
            var topDm = tpStepToMeters(blk);
            if (topDm > 0) {
                out.push({ kind: 'run', distance_m: topDm, unit: blk.unit || 'km', pace_hint: $.trim(blk.pace_hint || '') });
            }
        }
    });
    return out;
}

function tpBuildStepRowDom(st, onRemove, moveUpFn, moveDownFn) {
    var $row = $('<div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; background:#ffffff; border:1px solid #e0f2fe; border-radius:9px; padding:6px 8px;"></div>');

    var $typeSel = $('<select class="tp_input" style="width:170px; height:32px; font-size:13px; padding:2px 8px;">' +
        '<option value="run">🏃 מקטע ריצה</option>' +
        '<option value="rest_lap">⏸️ מנוחה (עד לחיצה על Lap)</option>' +
    '</select>').val(st.kind === 'rest_lap' ? 'rest_lap' : 'run');

    var $runWrap = $('<div style="display:flex; align-items:center; gap:5px; flex:1; flex-wrap:wrap;"></div>');
    var $distInp = $('<input type="number" step="any" min="0" class="tp_input" style="width:92px; height:32px; font-size:13px;" placeholder="מרחק">')
        .val(st.dist_val !== undefined ? st.dist_val : '');
    var $unitSel = $('<select class="tp_input" style="width:72px; height:32px; font-size:13px; padding:2px 6px;">' +
        '<option value="m">מטר</option>' +
        '<option value="km">ק״מ</option>' +
    '</select>').val(st.unit === 'km' ? 'km' : 'm');
    var $paceInp = $('<input type="text" class="tp_input" style="flex:1; min-width:115px; height:32px; font-size:12.5px;" placeholder="קצב יעד (אופציונלי)">')
        .val(st.pace_hint || '');

    $runWrap.append($distInp, $unitSel, $paceInp);

    var $lapBadge = $('<span style="flex:1; font-size:12.5px; font-weight:700; color:#0369a1;">⌚ מסתיים בלחיצה על כפתור ה-Lap בשעון</span>');

    function syncStepVis() {
        var isRest = ($typeSel.val() === 'rest_lap');
        st.kind = isRest ? 'rest_lap' : 'run';
        $runWrap.toggle(!isRest);
        $lapBadge.toggle(isRest);
        tpUpdateGarminSummaryPreview();
    }

    $typeSel.on('change', syncStepVis);
    $distInp.on('input change', function () { st.dist_val = $(this).val(); tpUpdateGarminSummaryPreview(); });
    $unitSel.on('change', function () { st.unit = $(this).val(); tpUpdateGarminSummaryPreview(); });
    $paceInp.on('input change', function () { st.pace_hint = $(this).val(); });

    var $ctrls = $('<div style="display:flex; align-items:center; gap:3px;"></div>');
    if (moveUpFn) {
        $ctrls.append($('<button type="button" class="tp_btn" style="padding:2px 7px; height:28px; font-size:11px;" title="הזז למעלה">↑</button>').on('click', moveUpFn));
    }
    if (moveDownFn) {
        $ctrls.append($('<button type="button" class="tp_btn" style="padding:2px 7px; height:28px; font-size:11px;" title="הזז למטה">↓</button>').on('click', moveDownFn));
    }
    $ctrls.append(
        $('<button type="button" class="tp_btn tp_btn_danger" style="padding:2px 8px; height:28px; font-size:12px;" title="הסר שלב">✕</button>').on('click', onRemove)
    );

    $row.append($typeSel, $runWrap, $lapBadge, $ctrls);
    syncStepVis();
    return $row;
}

function tpUpdateGarminSummaryPreview() {
    var clean = tpSerializeGarminBlocks();
    var $sum = $('#tpGarminBlocksSummary').empty();
    if (!clean.length) {
        $sum.text('לא הוגדרו בלוקים מובנים — האימון יישלח לשעון כריצה רציפה לפי סה״כ הק״מ המתוכנן.');
        return;
    }
    var totalM = 0;
    var parts = [];
    $.each(clean, function (_, blk) {
        if (blk.kind === 'repeat') {
            var innerTxt = [];
            var blockM = 0;
            $.each(blk.steps, function (__, st) {
                if (st.kind === 'rest_lap') {
                    innerTxt.push('מנוחה עד Lap');
                } else {
                    blockM += st.distance_m;
                    innerTxt.push(st.unit === 'km' ? ((Math.round((st.distance_m / 1000) * 100) / 100) + 'ק״מ') : (st.distance_m + 'מ׳'));
                }
            });
            totalM += (blockM * blk.repeats);
            parts.push(blk.repeats + '×(' + innerTxt.join(' + ') + ')');
        } else if (blk.kind === 'rest_lap') {
            parts.push('מנוחה עד Lap');
        } else {
            totalM += blk.distance_m;
            parts.push(blk.unit === 'km' ? ((Math.round((blk.distance_m / 1000) * 100) / 100) + 'ק״מ') : (blk.distance_m + 'מ׳'));
        }
    });
    var kmTotal = Math.round((totalM / 1000) * 100) / 100;
    $sum.append($('<span></span>').text('יישלח לשעון: ' + parts.join('  +  ') + (kmTotal > 0 ? ('  •  סה״כ מרחק בבלוקים: ' + kmTotal + ' ק״מ') : '')));
    if (kmTotal > 0) {
        var $applyKmBtn = $('<button type="button" class="tp_btn" style="padding:1px 9px; font-size:11px; border-color:#7dd3fc; color:#0369a1 !important;">עדכן בשדה סה״כ ק״מ (' + kmTotal + ')</button>')
            .on('click', function () { $('#tpWDist').val(kmTotal); });
        $sum.append($applyKmBtn);
    }
}

function tpRenderGarminBlocksEditor() {
    var $wrap = $('#tpGarminBlocksContainer').empty();
    var topLen = gWorkoutGarminBlocks.length;

    $.each(gWorkoutGarminBlocks, function (bIdx, blk) {
        var moveBlkUp = (bIdx > 0) ? function () {
            var tmp = gWorkoutGarminBlocks[bIdx - 1];
            gWorkoutGarminBlocks[bIdx - 1] = gWorkoutGarminBlocks[bIdx];
            gWorkoutGarminBlocks[bIdx] = tmp;
            tpRenderGarminBlocksEditor();
        } : null;
        var moveBlkDown = (bIdx < topLen - 1) ? function () {
            var tmp = gWorkoutGarminBlocks[bIdx + 1];
            gWorkoutGarminBlocks[bIdx + 1] = gWorkoutGarminBlocks[bIdx];
            gWorkoutGarminBlocks[bIdx] = tmp;
            tpRenderGarminBlocksEditor();
        } : null;

        if (blk.kind === 'repeat') {
            var $box = $('<div style="background:#e0f2fe; border:1.5px solid #7dd3fc; border-radius:11px; padding:9px 10px; display:flex; flex-direction:column; gap:6px;"></div>');
            var $head = $('<div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;"></div>');
            var $left = $('<div style="display:flex; align-items:center; gap:6px; font-size:13px; font-weight:800; color:#0c4a6e;"></div>');
            $left.append('<span>🔁 חזור</span>');
            var $repInp = $('<input type="number" min="1" max="99" step="1" class="tp_input" style="width:64px; height:31px; text-align:center; font-weight:800;">')
                .val(blk.repeats || 3)
                .on('input change', function () {
                    blk.repeats = Math.max(1, parseInt($(this).val(), 10) || 1);
                    tpUpdateGarminSummaryPreview();
                });
            $left.append($repInp, '<span>פעמים על:</span>');

            var $right = $('<div style="display:flex; gap:4px; flex-wrap:wrap; align-items:center;"></div>');
            $right.append(
                $('<button type="button" class="tp_btn" style="padding:2px 9px; font-size:11.5px;">+ מרחק ריצה</button>').on('click', function () {
                    blk.steps.push(tpDefaultRunStep('', 'm'));
                    tpRenderGarminBlocksEditor();
                }),
                $('<button type="button" class="tp_btn" style="padding:2px 9px; font-size:11.5px;">+ מנוחה עד Lap</button>').on('click', function () {
                    blk.steps.push({ kind: 'rest_lap' });
                    tpRenderGarminBlocksEditor();
                }),
                $('<button type="button" class="tp_btn" style="padding:2px 9px; font-size:11.5px;" title="שכפל בלוק חזרות">📋 שכפל</button>').on('click', function () {
                    gWorkoutGarminBlocks.splice(bIdx + 1, 0, JSON.parse(JSON.stringify(blk)));
                    tpRenderGarminBlocksEditor();
                })
            );
            if (moveBlkUp) {
                $right.append($('<button type="button" class="tp_btn" style="padding:2px 7px; font-size:11px;" title="הזז בלוק למעלה">↑</button>').on('click', moveBlkUp));
            }
            if (moveBlkDown) {
                $right.append($('<button type="button" class="tp_btn" style="padding:2px 7px; font-size:11px;" title="הזז בלוק למטה">↓</button>').on('click', moveBlkDown));
            }
            $right.append(
                $('<button type="button" class="tp_btn tp_btn_danger" style="padding:2px 9px; font-size:11.5px;">✕ הסר בלוק</button>').on('click', function () {
                    gWorkoutGarminBlocks.splice(bIdx, 1);
                    tpRenderGarminBlocksEditor();
                })
            );
            $head.append($left, $right);
            $box.append($head);

            var innerLen = (blk.steps || []).length;
            $.each(blk.steps || [], function (sIdx, st) {
                var moveStepUp = (sIdx > 0) ? function () {
                    var t = blk.steps[sIdx - 1]; blk.steps[sIdx - 1] = blk.steps[sIdx]; blk.steps[sIdx] = t;
                    tpRenderGarminBlocksEditor();
                } : null;
                var moveStepDown = (sIdx < innerLen - 1) ? function () {
                    var t = blk.steps[sIdx + 1]; blk.steps[sIdx + 1] = blk.steps[sIdx]; blk.steps[sIdx] = t;
                    tpRenderGarminBlocksEditor();
                } : null;
                $box.append(tpBuildStepRowDom(st, function () {
                    blk.steps.splice(sIdx, 1);
                    if (!blk.steps.length) gWorkoutGarminBlocks.splice(bIdx, 1);
                    tpRenderGarminBlocksEditor();
                }, moveStepUp, moveStepDown));
            });
            $wrap.append($box);
        } else {
            $wrap.append(tpBuildStepRowDom(blk, function () {
                gWorkoutGarminBlocks.splice(bIdx, 1);
                tpRenderGarminBlocksEditor();
            }, moveBlkUp, moveBlkDown));
        }
    });
    tpUpdateGarminSummaryPreview();
}

function openWorkoutEditorModal(planId, dateIso, wObj) {
    $('#tpWPlanId').val(planId);
    $('#tpWDate').val(dateIso);
    gWorkoutGarminBlocks = [];

    if (wObj) {
        $('#tpWModalTitle').text('✏️ עריכת אימון (' + fmtDateHeb(dateIso) + ')');
        $('#tpWId').val(wObj.id);
        $('#tpWType').val(String(wObj.run_type_id || 1));
        $('#tpWTitle').val(wObj.title || '');
        $('#tpWDist').val(wObj.planned_distance_km > 0 ? wObj.planned_distance_km : '');
        $('#tpWPaceHint').val(wObj.target_pace_hint || '');
        $('#tpWDetails').val(wObj.details || '');

        if (wObj.garmin_steps && wObj.garmin_steps.length) {
            $.each(wObj.garmin_steps, function (_, b) {
                if (b.kind === 'repeat') {
                    var mappedInner = $.map(b.steps || [], function (st) {
                        if (st.kind === 'rest_lap') return { kind: 'rest_lap' };
                        var u = st.unit === 'km' ? 'km' : 'm';
                        var dv = (u === 'km') ? (Math.round((st.distance_m / 1000) * 1000) / 1000) : st.distance_m;
                        return { kind: 'run', dist_val: dv, unit: u, pace_hint: st.pace_hint || '' };
                    });
                    gWorkoutGarminBlocks.push({ kind: 'repeat', repeats: b.repeats || 1, steps: mappedInner });
                } else if (b.kind === 'rest_lap') {
                    gWorkoutGarminBlocks.push({ kind: 'rest_lap' });
                } else if (b.kind === 'run') {
                    var tu = b.unit === 'km' ? 'km' : 'm';
                    var tdv = (tu === 'km') ? (Math.round((b.distance_m / 1000) * 1000) / 1000) : b.distance_m;
                    gWorkoutGarminBlocks.push({ kind: 'run', dist_val: tdv, unit: tu, pace_hint: b.pace_hint || '' });
                }
            });
        } else if (wObj.repeats_count > 0 && wObj.rep_distance_m > 0) {
            var legacySteps = [{ kind: 'run', dist_val: wObj.rep_distance_m, unit: 'm', pace_hint: '' }];
            if (wObj.rest_sec > 0) legacySteps.push({ kind: 'rest_lap' });
            gWorkoutGarminBlocks.push({ kind: 'repeat', repeats: wObj.repeats_count, steps: legacySteps });
        }
        $('#tpWDeleteBtn').show();
    } else {
        $('#tpWModalTitle').text('➕ הוספת אימון לתאריך ' + fmtDateHeb(dateIso));
        $('#tpWId').val('0');
        $('#tpWType').val('1');
        $('#tpWTitle, #tpWDist, #tpWPaceHint, #tpWDetails').val('');
        $('#tpWDeleteBtn').hide();
    }

    tpRenderGarminBlocksEditor();
    $('#tpWorkoutModal').css('display', 'flex');
}

function saveWorkoutFromModal() {
    var pid = parseInt($('#tpWPlanId').val(), 10) || 0;
    var cleanGarminBlocks = tpSerializeGarminBlocks();
    $('#tpWSaveBtn').prop('disabled', true).text('שומר...');
    $.post('php/training_plans_api.php', {
        action: 'save_plan_workout',
        workout_id: $('#tpWId').val(),
        plan_id: pid,
        workout_date: $('#tpWDate').val(),
        run_type_id: $('#tpWType').val(),
        title: $('#tpWTitle').val(),
        planned_distance_km: $('#tpWDist').val(),
        target_pace_hint: $('#tpWPaceHint').val(),
        garmin_steps_json: cleanGarminBlocks.length ? JSON.stringify(cleanGarminBlocks) : '',
        details: $('#tpWDetails').val()
    }, function (res) {
        $('#tpWSaveBtn').prop('disabled', false).text('שמור אימון ✓');
        if (!res || !res.status || res.status.ecode !== 1) {
            alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#tpWorkoutModal').hide();
        loadPlansOverview(pid);
    }, 'json');
}

function deleteWorkoutFromModal() {
    var wid = parseInt($('#tpWId').val(), 10) || 0;
    var pid = parseInt($('#tpWPlanId').val(), 10) || 0;
    if (!wid || !confirm('למחוק אימון זה מהתוכנית?')) return;
    $.post('php/training_plans_api.php', { action: 'delete_plan_workout', workout_id: wid }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            $('#tpWorkoutModal').hide();
            loadPlansOverview(pid);
        }
    }, 'json');
}

function copyWeekToNext(planId, weekStartIso, wkNum) {
    if (!confirm('לשכפל את כל האימונים של שבוע ' + wkNum + ' אל שבוע ' + (wkNum + 1) + '? (אימונים קיימים בשבוע הבא יוחלפו)')) return;
    $.post('php/training_plans_api.php', {
        action: 'copy_plan_week',
        plan_id: planId,
        week_start: weekStartIso,
        overwrite_target: 1
    }, function (res) {
        if (res && res.status && res.status.ecode === 1) {
            loadPlansOverview(planId);
        }
    }, 'json');
}

// === שיוך מרוכז של מתאמנים לתוכנית + דחיפה לשעוני Garmin ===
function openAssignMembersModal() {
    var d = gTpState.planDetail;
    if (!d || !d.plan) return;
    $('#tpAssignTitle').text('👥 שיוך מתאמנים לתוכנית: ' + d.plan.plan_name);
    $('#tpAssignSearchInput').val('');

    var assignedSet = {};
    $.each(d.assigned_members || [], function (_, m) {
        assignedSet[Number(m.runner_id)] = true;
    });

    var $box = $('#tpAssignChecklist').empty();
    $.each(d.all_runners || [], function (_, r) {
        var rid = Number(r.id);
        var $lbl = $('<label style="display:flex; align-items:center; gap:7px; padding:5px 8px; background:#fff; border:1px solid #f3e8ff; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer;"></label>')
            .attr('data-nm', String(r.member_name || '').toLowerCase());
        var $chk = $('<input type="checkbox" class="tp_assign_runner_chk">').val(rid).prop('checked', !!assignedSet[rid]);
        $lbl.append($chk).append($('<span></span>').text(r.member_name));
        $box.append($lbl);
    });
    $('#tpAssignMembersModal').css('display', 'flex');
}

function filterAssignChecklist() {
    var q = $.trim($('#tpAssignSearchInput').val() || '').toLowerCase();
    $('#tpAssignChecklist label').each(function () {
        var nm = $(this).attr('data-nm') || '';
        $(this).toggle(!q || nm.indexOf(q) !== -1);
    });
}

function saveAssignedMembersFromModal() {
    var d = gTpState.planDetail;
    if (!d || !d.plan) return;
    var pid = Number(d.plan.id);

    var previouslyAssigned = {};
    $.each(d.assigned_members || [], function (_, m) { previouslyAssigned[Number(m.runner_id)] = true; });

    var toAssign = [];
    var toUnassign = [];
    $('#tpAssignChecklist .tp_assign_runner_chk').each(function () {
        var rid = Number($(this).val());
        if ($(this).is(':checked')) {
            toAssign.push(rid);
        } else if (previouslyAssigned[rid]) {
            toUnassign.push(rid);
        }
    });

    var doneStep1 = function () {
        if (!toAssign.length) {
            $('#tpAssignMembersModal').hide();
            loadPlansOverview(pid);
            return;
        }
        $.post('php/training_plans_api.php', {
            action: 'assign_plan',
            plan_id: pid,
            runner_ids: toAssign.join(','),
            sync_races: 1
        }, function () {
            $('#tpAssignMembersModal').hide();
            loadPlansOverview(pid);
        }, 'json');
    };

    if (toUnassign.length) {
        $.post('php/training_plans_api.php', {
            action: 'assign_plan',
            plan_id: 0,
            runner_ids: toUnassign.join(',')
        }, doneStep1, 'json');
    } else {
        doneStep1();
    }
}

function pushWeekToAllPlanMembers() {
    var d = gTpState.planDetail;
    if (!d || !d.plan) return;
    var members = d.assigned_members || [];
    if (!members.length) {
        alert('אין כרגע מתאמנים המשויכים לתוכנית זו.');
        return;
    }
    if (!confirm('לדחוף את אימוני 7 הימים הקרובים בתוכנית לשעוני ה-Garmin המחוברים של ' + members.length + ' חברי התוכנית?')) return;
    var ids = $.map(members, function (m) { return m.runner_id; });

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
            msg += '\n(' + res.data.skipped_no_garmin + ' מתאמנים בתוכנית טרם חיברו שעון Garmin).';
        }
        alert(msg);
    }, 'json');
}

$(document).ready(function () {
    var mPlan = (window.location.search || '').match(/[?&]plan_id=(\d+)/);
    var initPid = (mPlan && mPlan[1]) ? parseInt(mPlan[1], 10) : 0;
    loadPlansOverview(initPid);
});
</script>
</body>
</html>
