<?php
require_once 'php/html_page_init.php';
$isAdmin = ($memberAuthentication->isAdmin() == 1);
?>
<!DOCTYPE HTML>
<html dir="RTL">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - אירועים קרובים</title>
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
<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>

<style>
.ue_wrap {
    width: 94%;
    max-width: 1080px;
    margin: 22px auto 52px;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    box-sizing: border-box;
}

.ue_top_alert {
    margin-bottom: 18px;
    padding: 14px 18px;
    border-radius: 16px;
    background: linear-gradient(135deg, #4c1d95 0%, #be185d 100%);
    color: #ffffff;
    box-shadow: 0 10px 24px rgba(109, 40, 217, 0.24);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

.ue_top_alert_badge {
    padding: 4px 11px;
    border-radius: 999px;
    background: rgba(253, 224, 71, 0.22);
    border: 1px solid #fde047;
    color: #fde047;
    font-family: "Rubik", sans-serif;
    font-size: 12px;
    font-weight: 800;
}

.ue_top_alert_text {
    flex: 1;
    font-size: 16px;
    font-weight: 700;
}

.ue_top_alert_text strong {
    color: #fde047;
    font-weight: 800;
}

.ue_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 20px;
    padding: 22px 24px;
    margin-bottom: 22px;
    box-shadow: 0 10px 26px rgba(76, 29, 149, 0.06);
}

.ue_header_bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
}

.ue_page_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 24px;
    font-weight: 800;
    color: #2e1065;
    margin: 0;
}

.ue_admin_toolbar {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.ue_btn_primary {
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
    box-shadow: 0 5px 14px rgba(109, 40, 217, 0.25);
}

.ue_btn_secondary {
    min-height: 36px;
    padding: 5px 15px;
    border-radius: 999px;
    border: 1px solid #d8b4fe;
    background: #faf5ff;
    color: #5b21b6;
    font-family: "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
}

.ue_btn_danger {
    min-height: 32px;
    padding: 3px 12px;
    border-radius: 999px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #b91c1c;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}

.ue_free_text_display {
    font-size: 15.5px;
    line-height: 1.65;
    color: #334155;
    white-space: pre-line;
    background: #faf5ff;
    border-right: 4px solid #7c3aed;
    padding: 14px 16px;
    border-radius: 12px;
}

.ue_editor_panel {
    display: none;
    margin-top: 14px;
    padding: 16px 18px;
    border-radius: 16px;
    background: #f8fafc;
    border: 1px solid #ddd6fe;
}

.ue_form_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
    margin-bottom: 12px;
}

.ue_field {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.ue_field label {
    font-size: 13px;
    font-weight: 700;
    color: #4c1d95;
}

.ue_field input,
.ue_field select,
.ue_field textarea {
    padding: 8px 12px;
    border: 1px solid #d8b4fe;
    border-radius: 12px;
    background: #ffffff;
    font-family: "Assistant", sans-serif;
    font-size: 14.5px;
    color: #1e1b4b;
    box-sizing: border-box;
}

.ue_field input[type="date"],
.ue_field input[type="time"] {
    direction: ltr;
    text-align: center;
}

/* כרטיסי האירועים הקרובים */
.ue_events_grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 16px;
}

.ue_event_card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 18px 18px 16px;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    box-shadow: 0 6px 18px rgba(76, 29, 149, 0.05);
    transition: transform 0.14s ease, box-shadow 0.14s ease;
}

.ue_event_card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(109, 40, 217, 0.11);
}

.ue_event_card.is-soon {
    border: 2px solid #d91b82;
    background: linear-gradient(180deg, #fffbfd 0%, #ffffff 100%);
}

.ue_event_top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}

.ue_cat_badge {
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
}

.ue_cat_badge.cat-race { background: #fce7f3; color: #be185d; border: 1px solid #fbcfe8; }
.ue_cat_badge.cat-meetup { background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe; }
.ue_cat_badge.cat-training { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
.ue_cat_badge.cat-social { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }

.ue_countdown_tag {
    padding: 3px 10px;
    border-radius: 999px;
    background: #f3e8ff;
    color: #6d28d9;
    font-size: 12px;
    font-weight: 800;
}

.ue_countdown_tag.is-urgent {
    background: #d91b82;
    color: #ffffff;
}

.ue_event_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 19px;
    font-weight: 800;
    color: #2e1065;
    margin: 0 0 10px;
    line-height: 1.3;
}

.ue_meta_list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 12px;
    padding: 10px 12px;
    border-radius: 12px;
    background: #faf5ff;
    font-size: 14px;
    font-weight: 700;
    color: #334155;
}

.ue_meta_row {
    display: flex;
    align-items: center;
    gap: 7px;
}

.ue_event_details {
    font-size: 14px;
    line-height: 1.55;
    color: #475569;
    white-space: pre-line;
    margin-bottom: 10px;
}

.ue_card_admin_actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 10px;
    border-top: 1px dashed #e2e8f0;
}

/* גרפים בדף האירועים */
.ue_charts_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
    gap: 18px;
}

.ue_chart_card {
    background: #ffffff;
    border: 1px solid #ede9fe;
    border-radius: 18px;
    padding: 18px;
}

.ue_chart_head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
}

.ue_chart_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 17px;
    font-weight: 800;
    color: #2e1065;
    margin: 0;
}

.ue_chart_sub {
    font-size: 12.5px;
    color: #64748b;
    margin-top: 2px;
}

.ue_chart_canvas {
    width: 100%;
    height: 270px;
}

.ue_points_rows {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 10px;
}

.ue_point_row {
    display: flex;
    gap: 8px;
    align-items: center;
}

.ue_point_row input {
    padding: 6px 10px;
    border: 1px solid #d8b4fe;
    border-radius: 10px;
}

@media screen and (max-width: 767px) {
    .ue_wrap {
        width: auto;
        margin: 12px 12px 36px;
    }
    .ue_card {
        padding: 16px 14px;
    }
    .ue_events_grid,
    .ue_charts_grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<main class="ue_wrap">
    <!-- באנר התרעה אוטומטי אם יש אירוע ב-7 הימים הקרובים -->
    <div id="ueSoonBanner" style="display:none;"></div>

    <!-- כרטיס פתיחה + מלל חופשי לעריכת אדמין -->
    <section class="ue_card">
        <div class="ue_header_bar">
            <h1 id="uePageTitle" class="ue_page_title">אירועים קרובים • רצי הבירה</h1>
            <?php if ($isAdmin) { ?>
            <div class="ue_admin_toolbar">
                <button type="button" class="ue_btn_secondary" onclick="togglePageTextEditor();">✏️ עריכת מלל חופשי והגדרות</button>
                <button type="button" class="ue_btn_secondary" onclick="openChartEditor();">📊 + הוספת גרף לדף</button>
                <button type="button" class="ue_btn_primary" onclick="openEventEditor();">+ הוספת אירוע חדש</button>
            </div>
            <?php } ?>
        </div>

        <div id="ueFreeTextBox" class="ue_free_text_display" style="display:none;"></div>

        <?php if ($isAdmin) { ?>
        <!-- עורך מלל חופשי בראש הדף (אדמין בלבד) -->
        <div id="uePageTextEditor" class="ue_editor_panel">
            <div class="ue_form_grid">
                <div class="ue_field">
                    <label for="editIntroTitle">כותרת הדף:</label>
                    <input type="text" id="editIntroTitle" placeholder="לוח אירועים ומרוצים • רצי הבירה">
                </div>
                <div class="ue_field" style="justify-content:flex-end;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" id="editShowAutoChart" checked>
                        <span>הצג גרף אוטומטי של התפלגות האירועים הקרובים לפי חודשים</span>
                    </label>
                </div>
            </div>
            <div class="ue_field" style="margin-bottom:12px;">
                <label for="editFreeText">מלל חופשי / הודעות מועדון (יוצג לכל המתאמנים בראש הדף):</label>
                <textarea id="editFreeText" rows="4" placeholder="עדכונים שוטפים לקבוצה, הרשמות קבוצתיות למרוצים, קודי קופון, שעות הסעה או דגשים למפגשים הקרובים..."></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="ue_btn_secondary" onclick="$('#uePageTextEditor').slideUp(150);">סגור</button>
                <button type="button" class="ue_btn_primary" onclick="savePageContent();">שמירת מלל והגדרות ✓</button>
            </div>
        </div>

        <!-- טופס הוספת / עריכת אירוע (אדמין בלבד) -->
        <div id="ueEventEditor" class="ue_editor_panel">
            <h3 id="ueEventEditorHeading" style="font-family:'Rubik',sans-serif; font-size:17px; font-weight:800; color:#4c1d95; margin:0 0 12px;">הוספת אירוע חדש</h3>
            <input type="hidden" id="evId" value="0">
            <div class="ue_form_grid">
                <div class="ue_field">
                    <label for="evTitle">שם האירוע / המרוץ *</label>
                    <input type="text" id="evTitle" placeholder="למשל: מרתון ירושלים / מפגש הרמת כוסית">
                </div>
                <div class="ue_field">
                    <label for="evCategory">סוג אירוע</label>
                    <select id="evCategory">
                        <option value="race">🏆 מרוץ / תחרות</option>
                        <option value="meetup">🤝 מפגש קבוצתי</option>
                        <option value="training">⚡ אימון מיוחד / מסכמת</option>
                        <option value="social">🎉 אירוע חברתי / הרצאה</option>
                    </select>
                </div>
                <div class="ue_field">
                    <label for="evDate">תאריך האירוע *</label>
                    <input type="date" id="evDate">
                </div>
                <div class="ue_field">
                    <label for="evTime">שעה</label>
                    <input type="time" id="evTime">
                </div>
                <div class="ue_field">
                    <label for="evLocation">מיקום / נקודת מפגש</label>
                    <input type="text" id="evLocation" placeholder="למשל: אצטדיון גבעת רם / גן סאקר">
                </div>
            </div>
            <div class="ue_field" style="margin-bottom:12px;">
                <label for="evDetails">מלל חופשי ופרטים נוספים (מרחקים, לו״ז, ציוד, קישורים, חניה וכו׳)</label>
                <textarea id="evDetails" rows="4" placeholder="כל הפרטים הנוספים לחברי הקבוצה..."></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="ue_btn_secondary" onclick="$('#ueEventEditor').slideUp(150);">ביטול</button>
                <button type="button" class="ue_btn_primary" onclick="saveClubEvent();">שמירת אירוע ✓</button>
            </div>
        </div>

        <!-- טופס הוספת / עריכת גרף מותאם אישית (אדמין בלבד) -->
        <div id="ueChartEditor" class="ue_editor_panel">
            <h3 style="font-family:'Rubik',sans-serif; font-size:17px; font-weight:800; color:#4c1d95; margin:0 0 12px;">הוספת גרף מותאם לדף האירועים</h3>
            <input type="hidden" id="chId" value="0">
            <div class="ue_form_grid">
                <div class="ue_field">
                    <label for="chTitle">כותרת הגרף *</label>
                    <input type="text" id="chTitle" placeholder="למשל: נרשמים לפי מקצה במרתון סביליה">
                </div>
                <div class="ue_field">
                    <label for="chSubtitle">תת-כותרת / הסבר קצר</label>
                    <input type="text" id="chSubtitle" placeholder="התפלגות רצי המועדון">
                </div>
                <div class="ue_field">
                    <label for="chType">סוג תצוגה</label>
                    <select id="chType">
                        <option value="column">גרף עמודות אנכי</option>
                        <option value="bar">גרף עמודות אופקי</option>
                        <option value="pie">גרף עוגה / דונאט</option>
                        <option value="line">גרף קו מגמה</option>
                    </select>
                </div>
                <div class="ue_field">
                    <label for="chUnit">יחידת מידה (למשל: רצים / ק״מ)</label>
                    <input type="text" id="chUnit" placeholder="רצים">
                </div>
            </div>
            <div class="ue_field" style="margin-bottom:10px;">
                <label>נתוני הגרף (תווית וערך מספרי):</label>
                <div id="chPointsContainer" class="ue_points_rows"></div>
                <div>
                    <button type="button" class="ue_btn_secondary" onclick="addChartPointRow('', '');">+ הוספת שורת נתון</button>
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="ue_btn_secondary" onclick="$('#ueChartEditor').slideUp(150);">ביטול</button>
                <button type="button" class="ue_btn_primary" onclick="saveCustomChart();">שמירת גרף ✓</button>
            </div>
        </div>
        <?php } ?>
    </section>

    <!-- רשימת האירועים הקרובים -->
    <section class="ue_card">
        <div class="ue_header_bar">
            <h2 class="ue_page_title" style="font-size:20px;">לוח האירועים והמפגשים הקרובים</h2>
            <span id="ueEventsCountLabel" style="font-size:13.5px; font-weight:700; color:#6d28d9;"></span>
        </div>
        <div id="ueEventsContainer" class="ue_events_grid"></div>
    </section>

    <!-- אזור גרפים (גרף אוטומטי + גרפים שהאדמין הוסיף) -->
    <section id="ueChartsSection" class="ue_card" style="display:none;">
        <div class="ue_header_bar">
            <h2 class="ue_page_title" style="font-size:20px;">תמונת מצב ונתוני אירועים</h2>
        </div>
        <div id="ueChartsGrid" class="ue_charts_grid"></div>
    </section>
</main>

<script type="text/javascript">
var gUeState = {
    chartsReady: false,
    data: null,
    eventsById: {},
    chartsById: {}
};

google.charts.load('current', { packages: ['corechart'] });
google.charts.setOnLoadCallback(function () {
    gUeState.chartsReady = true;
    if (gUeState.data) {
        renderAllCharts(gUeState.data);
    }
});

function formatHebDateFull(iso) {
    if (!iso) return '';
    var p = String(iso).split('-');
    if (p.length !== 3) return iso;
    var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    var days = ['יום ראשון', 'יום שני', 'יום שלישי', 'יום רביעי', 'יום חמישי', 'יום שישי', 'יום שבת'];
    var dayName = !isNaN(d.getTime()) ? (days[d.getDay()] + ', ') : '';
    return dayName + p[2] + '/' + p[1] + '/' + p[0];
}

function getCategoryMeta(cat) {
    var map = {
        race:     { label: '🏆 מרוץ / תחרות', cls: 'cat-race' },
        meetup:   { label: '🤝 מפגש קבוצתי',  cls: 'cat-meetup' },
        training: { label: '⚡ אימון מיוחד',   cls: 'cat-training' },
        social:   { label: '🎉 אירוע חברתי',   cls: 'cat-social' }
    };
    return map[cat] || map.race;
}

function formatCountdownBadge(days) {
    days = parseInt(days, 10);
    if (days === 0) return 'היום!';
    if (days === 1) return 'מחר!';
    if (days > 1) return 'עוד ' + days + ' ימים';
    return 'הסתיים';
}

function loadUpcomingEventsPage() {
    $.ajax({
        url: 'php/upcoming_events_api.php',
        dataType: 'json',
        cache: false,
        data: { action: 'load' },
        success: function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('שגיאה בטעינת האירועים: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            gUeState.data = res.data;
            renderUpcomingPage(res.data);
        }
    });
}

function renderUpcomingPage(d) {
    $('#uePageTitle').text(d.page.intro_title || 'אירועים קרובים • רצי הבירה');

    var freeTxt = $.trim(d.page.free_text || '');
    if (freeTxt !== '') {
        $('#ueFreeTextBox').text(freeTxt).show();
    } else {
        $('#ueFreeTextBox').hide();
    }

    if ($('#editIntroTitle').length) {
        $('#editIntroTitle').val(d.page.intro_title || '');
        $('#editFreeText').val(d.page.free_text || '');
        $('#editShowAutoChart').prop('checked', !!d.page.show_auto_chart);
    }

    // באנר התרעה בראש הדף אם יש אירוע ב-7 הימים הקרובים
    var $banner = $('#ueSoonBanner').empty().hide();
    var soonAlerts = $.grep(d.events || [], function (ev) {
        return ev.days_until >= 0 && ev.days_until <= 7;
    });
    if (soonAlerts.length) {
        $.each(soonAlerts, function (_, ev) {
            var locPart = ev.location ? (' ב-<strong>' + Utils.htmlEscape(ev.location) + '</strong>') : '';
            var timePart = ev.event_time ? (' (שעה ' + Utils.htmlEscape(ev.event_time) + ')') : '';
            var msgHtml = '';
            if (ev.days_until === 0) {
                msgHtml = 'היום מתקיים האירוע <strong>' + Utils.htmlEscape(ev.title) + '</strong>' + locPart + timePart + '!';
            } else if (ev.days_until === 1) {
                msgHtml = 'מחר! עוד יום אחד לאירוע <strong>' + Utils.htmlEscape(ev.title) + '</strong>' + locPart + timePart;
            } else {
                msgHtml = 'עוד <strong>' + ev.days_until + '</strong> ימים לאירוע <strong>' + Utils.htmlEscape(ev.title) + '</strong>' + locPart + timePart;
            }
            var $row = $('<div class="ue_top_alert"></div>');
            $row.append('<span class="ue_top_alert_badge">🔔 תזכורת קרובה</span>');
            $row.append($('<div class="ue_top_alert_text"></div>').html(msgHtml));
            $banner.append($row);
        });
        $banner.show();
    }

    // כרטיסי האירועים
    var events = d.events || [];
    gUeState.eventsById = {};
    $('#ueEventsCountLabel').text(events.length ? (events.length + ' אירועים בלוח') : '');

    var $grid = $('#ueEventsContainer').empty();
    if (!events.length) {
        $grid.html('<div style="grid-column:1/-1; text-align:center; padding:28px; color:#64748b; font-weight:700;">טרם הוזנו אירועים קרובים בלוח המועדון.</div>');
    } else {
        $.each(events, function (_, ev) {
            gUeState.eventsById[ev.id] = ev;
            var catMeta = getCategoryMeta(ev.event_category);
            var isUrgent = (ev.days_until >= 0 && ev.days_until <= 7);

            var $card = $('<article class="ue_event_card"></article>').toggleClass('is-soon', isUrgent);
            var $body = $('<div></div>');

            var $top = $('<div class="ue_event_top"></div>');
            $top.append($('<span class="ue_cat_badge ' + catMeta.cls + '"></span>').text(catMeta.label));
            $top.append($('<span class="ue_countdown_tag"></span>').toggleClass('is-urgent', isUrgent).text(formatCountdownBadge(ev.days_until)));
            $body.append($top);

            $body.append($('<h3 class="ue_event_title"></h3>').text(ev.title));

            var $meta = $('<div class="ue_meta_list"></div>');
            $meta.append($('<div class="ue_meta_row"></div>').text('📅 ' + formatHebDateFull(ev.event_date)));
            if (ev.event_time) {
                $meta.append($('<div class="ue_meta_row"></div>').text('⏰ שעה: ' + ev.event_time));
            }
            if (ev.location) {
                $meta.append($('<div class="ue_meta_row"></div>').text('📍 מיקום: ' + ev.location));
            }
            $body.append($meta);

            if (ev.details) {
                $body.append($('<div class="ue_event_details"></div>').text(ev.details));
            }
            $card.append($body);

            if (d.is_admin) {
                var $adm = $('<div class="ue_card_admin_actions"></div>');
                var $editB = $('<button type="button" class="ue_btn_secondary" style="min-height:32px; padding:3px 12px; font-size:12.5px;">עריכה</button>');
                $editB.on('click', function () { openEventEditor(ev.id); });
                var $delB = $('<button type="button" class="ue_btn_danger">מחיקה</button>');
                $delB.on('click', function () { deleteClubEvent(ev.id, ev.title); });
                $adm.append($editB).append($delB);
                $card.append($adm);
            }

            $grid.append($card);
        });
    }

    if (gUeState.chartsReady) {
        renderAllCharts(d);
    }
}

function renderAllCharts(d) {
    var $sec = $('#ueChartsSection');
    var $grid = $('#ueChartsGrid').empty();
    gUeState.chartsById = {};

    var events = d.events || [];
    var customCharts = d.custom_charts || [];
    var hasAutoChart = (d.page.show_auto_chart && events.length > 0);

    if (!hasAutoChart && !customCharts.length) {
        $sec.hide();
        return;
    }
    $sec.show();

    // 1. גרף אוטומטי של התפלגות האירועים הקרובים לפי חודשים
    if (hasAutoChart) {
        var $autoCard = $('<div class="ue_chart_card"></div>');
        $autoCard.append('<div class="ue_chart_head"><div><h3 class="ue_chart_title">פריסת אירועי המועדון לפי חודשים</h3><div class="ue_chart_sub">סיכום אוטומטי של המרוצים והמפגשים הקרובים</div></div></div>');
        var $autoCanvas = $('<div id="ueAutoMonthlyChart" class="ue_chart_canvas"></div>');
        $autoCard.append($autoCanvas);
        $grid.append($autoCard);

        var monthBuckets = {};
        var monthOrder = [];
        var hebMonths = ['ינו׳','פבר׳','מרץ','אפר׳','מאי','יוני','יולי','אוג׳','ספט׳','אוק׳','נוב׳','דצמ׳'];
        $.each(events, function (_, ev) {
            var p = String(ev.event_date).split('-');
            if (p.length !== 3) return;
            var key = p[0] + '-' + p[1];
            var mIdx = parseInt(p[1], 10) - 1;
            var lbl = (hebMonths[mIdx] || p[1]) + ' ' + p[0].slice(2);
            if (!monthBuckets[key]) {
                monthBuckets[key] = { label: lbl, races: 0, others: 0 };
                monthOrder.push(key);
            }
            if (ev.event_category === 'race') {
                monthBuckets[key].races++;
            } else {
                monthBuckets[key].others++;
            }
        });

        var autoRows = [['חודש', 'מרוצים ותחרויות', 'מפגשים ואימונים']];
        $.each(monthOrder, function (_, k) {
            autoRows.push([monthBuckets[k].label, monthBuckets[k].races, monthBuckets[k].others]);
        });
        var dtAuto = google.visualization.arrayToDataTable(autoRows);
        new google.visualization.ColumnChart($autoCanvas[0]).draw(dtAuto, {
            fontName: 'Assistant',
            isStacked: true,
            colors: ['#d91b82', '#7c3aed'],
            backgroundColor: 'transparent',
            legend: { position: 'top', textStyle: { color: '#334155', fontSize: 12 } },
            chartArea: { left: 36, right: 16, top: 36, bottom: 38 },
            vAxis: { minValue: 0, format: '0', gridlines: { color: '#f3e8ff' } },
            hAxis: { direction: -1 },
            bar: { groupWidth: '52%' }
        });
    }

    // 2. גרפים מותאמים אישית שהוסיף האדמין
    var palette = ['#6d28d9', '#d91b82', '#9333ea', '#ec4899', '#0284c7', '#16a34a', '#ea580c'];
    $.each(customCharts, function (_, ch) {
        gUeState.chartsById[ch.id] = ch;
        var $cCard = $('<div class="ue_chart_card"></div>');
        var $cHead = $('<div class="ue_chart_head"></div>');
        var $titles = $('<div></div>');
        $titles.append($('<h3 class="ue_chart_title"></h3>').text(ch.chart_title));
        if (ch.chart_subtitle) {
            $titles.append($('<div class="ue_chart_sub"></div>').text(ch.chart_subtitle));
        }
        $cHead.append($titles);

        if (d.is_admin) {
            var $btns = $('<div style="display:flex; gap:6px;"></div>');
            var $eb = $('<button type="button" class="ue_btn_secondary" style="min-height:28px; padding:2px 10px; font-size:12px;">ערוך</button>');
            $eb.on('click', function () { openChartEditor(ch.id); });
            var $db = $('<button type="button" class="ue_btn_danger" style="min-height:28px; padding:2px 10px; font-size:12px;">מחק</button>');
            $db.on('click', function () { deleteCustomChart(ch.id, ch.chart_title); });
            $btns.append($eb).append($db);
            $cHead.append($btns);
        }
        $cCard.append($cHead);

        var canvasId = 'ueCustomChart_' + ch.id;
        var $canvas = $('<div class="ue_chart_canvas"></div>').attr('id', canvasId);
        $cCard.append($canvas);
        $grid.append($cCard);

        var rows = [['קטגוריה', ch.unit_label || 'ערך']];
        $.each(ch.points || [], function (_, pt) {
            rows.push([String(pt.label), Number(pt.value) || 0]);
        });
        if (rows.length <= 1) return;

        var dt = google.visualization.arrayToDataTable(rows);
        var commonOpts = {
            fontName: 'Assistant',
            colors: palette,
            backgroundColor: 'transparent',
            chartArea: { left: 45, right: 18, top: 24, bottom: 42 },
            legend: { position: 'none' },
            vAxis: { minValue: 0, gridlines: { color: '#f3e8ff' } }
        };

        if (ch.chart_type === 'pie') {
            new google.visualization.PieChart($canvas[0]).draw(dt, {
                fontName: 'Assistant',
                pieHole: 0.5,
                colors: palette,
                backgroundColor: 'transparent',
                legend: { position: 'right', textStyle: { color: '#334155', fontSize: 12 } },
                chartArea: { left: 12, right: 12, top: 14, bottom: 14, width: '92%', height: '88%' }
            });
        } else if (ch.chart_type === 'bar') {
            new google.visualization.BarChart($canvas[0]).draw(dt, $.extend({}, commonOpts, {
                chartArea: { left: 36, right: 90, top: 20, bottom: 34 }
            }));
        } else if (ch.chart_type === 'line') {
            new google.visualization.LineChart($canvas[0]).draw(dt, $.extend({}, commonOpts, {
                lineWidth: 3,
                pointSize: 6
            }));
        } else {
            new google.visualization.ColumnChart($canvas[0]).draw(dt, $.extend({}, commonOpts, {
                hAxis: { direction: -1 },
                bar: { groupWidth: '54%' }
            }));
        }
    });
}

// פונקציות ניהול לאדמין
function togglePageTextEditor() {
    $('#ueEventEditor, #ueChartEditor').hide();
    $('#uePageTextEditor').slideToggle(160);
}

function savePageContent() {
    $.post('php/upcoming_events_api.php', {
        action: 'save_page_content',
        intro_title: $('#editIntroTitle').val(),
        free_text: $('#editFreeText').val(),
        show_auto_chart: $('#editShowAutoChart').is(':checked') ? 1 : 0
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('שמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#uePageTextEditor').slideUp(150);
        loadUpcomingEventsPage();
    }, 'json');
}

function openEventEditor(eventId) {
    $('#uePageTextEditor, #ueChartEditor').hide();
    if (eventId && gUeState.eventsById[eventId]) {
        var ev = gUeState.eventsById[eventId];
        $('#ueEventEditorHeading').text('עריכת אירוע: ' + ev.title);
        $('#evId').val(ev.id);
        $('#evTitle').val(ev.title);
        $('#evCategory').val(ev.event_category || 'race');
        $('#evDate').val(ev.event_date);
        $('#evTime').val(ev.event_time || '');
        $('#evLocation').val(ev.location || '');
        $('#evDetails').val(ev.details || '');
    } else {
        $('#ueEventEditorHeading').text('הוספת אירוע קרוב חדש');
        $('#evId').val(0);
        $('#evTitle, #evTime, #evLocation, #evDetails').val('');
        $('#evCategory').val('race');
        $('#evDate').val('');
    }
    $('#ueEventEditor').slideDown(160);
}

function saveClubEvent() {
    var title = $.trim($('#evTitle').val());
    var evDate = $('#evDate').val();
    if (!title || !evDate) {
        alert('נא למלא שם אירוע ותאריך');
        return;
    }
    $.post('php/upcoming_events_api.php', {
        action: 'save_event',
        id: $('#evId').val(),
        title: title,
        event_category: $('#evCategory').val(),
        event_date: evDate,
        event_time: $('#evTime').val(),
        location: $('#evLocation').val(),
        details: $('#evDetails').val()
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('שמירת האירוע נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#ueEventEditor').slideUp(150);
        loadUpcomingEventsPage();
    }, 'json');
}

function deleteClubEvent(eventId, title) {
    if (!confirm('למחוק את האירוע "' + title + '"?')) return;
    $.post('php/upcoming_events_api.php', { action: 'delete_event', id: eventId }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('מחיקה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        loadUpcomingEventsPage();
    }, 'json');
}

function addChartPointRow(lbl, val) {
    var $row = $('<div class="ue_point_row"></div>');
    var $inLbl = $('<input type="text" class="js-pt-lbl" placeholder="תווית (למשל: מרתון מלא)" style="flex:2;">').val(lbl || '');
    var $inVal = $('<input type="number" step="0.1" class="js-pt-val" placeholder="ערך (למשל: 18)" style="flex:1;">').val(val !== '' ? val : '');
    var $rm = $('<button type="button" class="ue_btn_danger">✕</button>');
    $rm.on('click', function () { $row.remove(); });
    $row.append($inLbl).append($inVal).append($rm);
    $('#chPointsContainer').append($row);
}

function openChartEditor(chartId) {
    $('#uePageTextEditor, #ueEventEditor').hide();
    $('#chPointsContainer').empty();
    if (chartId && gUeState.chartsById[chartId]) {
        var ch = gUeState.chartsById[chartId];
        $('#chId').val(ch.id);
        $('#chTitle').val(ch.chart_title);
        $('#chSubtitle').val(ch.chart_subtitle || '');
        $('#chType').val(ch.chart_type || 'column');
        $('#chUnit').val(ch.unit_label || '');
        $.each(ch.points || [], function (_, pt) {
            addChartPointRow(pt.label, pt.value);
        });
    } else {
        $('#chId').val(0);
        $('#chTitle, #chSubtitle, #chUnit').val('');
        $('#chType').val('column');
        addChartPointRow('', '');
        addChartPointRow('', '');
        addChartPointRow('', '');
    }
    $('#ueChartEditor').slideDown(160);
}

function saveCustomChart() {
    var pts = [];
    $('#chPointsContainer .ue_point_row').each(function () {
        var l = $.trim($(this).find('.js-pt-lbl').val());
        var v = $(this).find('.js-pt-val').val();
        if (l !== '' && v !== '') {
            pts.push({ label: l, value: parseFloat(v) || 0 });
        }
    });
    if (!$.trim($('#chTitle').val()) || !pts.length) {
        alert('נא להזין כותרת לגרף ולפחות שורת נתון אחת (תווית ומספר)');
        return;
    }
    $.post('php/upcoming_events_api.php', {
        action: 'save_chart',
        id: $('#chId').val(),
        chart_title: $('#chTitle').val(),
        chart_subtitle: $('#chSubtitle').val(),
        chart_type: $('#chType').val(),
        unit_label: $('#chUnit').val(),
        points_json: JSON.stringify(pts)
    }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('שמירת הגרף נכשלה: ' + (res && res.status ? res.status.emessage : ''));
            return;
        }
        $('#ueChartEditor').slideUp(150);
        loadUpcomingEventsPage();
    }, 'json');
}

function deleteCustomChart(chartId, title) {
    if (!confirm('למחוק את הגרף "' + title + '"?')) return;
    $.post('php/upcoming_events_api.php', { action: 'delete_chart', id: chartId }, function (res) {
        if (!res || res.status.ecode !== 0) {
            alert('מחיקת הגרף נכשלה');
            return;
        }
        loadUpcomingEventsPage();
    }, 'json');
}

$(document).ready(function () {
    loadUpcomingEventsPage();
    $(window).on('resize', function () {
        if (gUeState.chartsReady && gUeState.data) {
            renderAllCharts(gUeState.data);
        }
    });
});
</script>
</body>
</html>
