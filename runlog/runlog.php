<?php
require_once 'php/html_page_init.php';
?>
<!DOCTYPE HTML>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<html dir="RTL">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>רצי הבירה - יומן ריצה</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
    <link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet"
          type="text/css"/>
    <link href='./css/fullcalendar.css?v=<?php echo CSS_VERSION;?>' rel='stylesheet' type='text/css'/>
    <link href='./css/jquery.qtip.min.css' rel='stylesheet' type='text/css'/>
    <link href='./css/runlog.css?v=<?php echo CSS_VERSION;?>' rel='stylesheet' type='text/css'/>

    <script src="./js/jquery.min.js" type="text/javascript"></script>
    <script src="./js/jquery-ui.min.js" type="text/javascript"></script>
    <script src="./js/jquery.qtip.js" type="text/javascript"></script>
    <script src="./js/jquery.elastic.js" type="text/javascript"></script>
    <script src="./js/jquery.maskedinput.js" type="text/javascript"></script>
    <script src="./js/json2.js" type="text/javascript"></script>
    <script src="./js/fullcalendar.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
    <script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
    <script src="./js/json_sans_eval.js"></script>
    <script src="./js/jquery.ui.datepicker-he.js" type="text/javascript"></script>
    <script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>

    <script type="text/javascript">
        var memberId = <?php echo $memberId; ?>;
        if (jQuery.browser.msie && jQuery.browser.version.indexOf("8.") == 0) {
            if (typeof JSON !== 'undefined') {
                JSON.parse = null;
            }
        }

        $(document).ready(function () {
            Functions.initUsersAutoComplete();
            Functions.populateUsersSelect(Calendar.init);
        });
    </script>
    <style>
        /* === מעטפת כללית, גופנים והדר משותף לאתר ול-feed.php === */
        html, body {
            background: #faf8ff;
        }

        body, input, select, textarea, button, th, td, a,
        .ui-widget, .ui-widget-content, .ui-widget-content a,
        .ui-widget input, .ui-widget select, .ui-widget textarea, .ui-widget button {
            font-family: "Heebo", tahoma, sans-serif;
            color: #1e1035;
        }

        #header, #header_space {
            background: #1a0b2e;
        }

        #header_graphics {
            height: 150px;
            background-image: none;
        }

        #header:not(.dashboard_metrics) {
            height: 150px;
        }

        #header_graphics .home_link {
            position: absolute;
            top: 8px;
            right: 35px;
            z-index: 20;
        }

        .home_link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 12px 4px 4px;
            border-radius: 12px;
            background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82);
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .home_link:hover {
            background: linear-gradient(135deg, #5b21b6, #7c3aed 45%, #ec4899);
            color: #ffffff !important;
            text-decoration: none;
        }

        .home_link:focus-visible {
            outline: 2px solid #ffffff;
            outline-offset: 3px;
        }

        .home_link img {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 8px;
            background: #ffffff;
        }

        #title {
            top: 62px;
        }

        #tabs {
            top: 124px;
        }

        #title,
        .page_header,
        #calendar .fc-header-title h2,
        .mobileAgendaHeader h2,
        .ui-dialog .ui-dialog-title {
            font-family: "Rubik", "Heebo", sans-serif;
            font-weight: 700;
        }

        #title, #logout {
            color: #ffffff;
        }

        #logout:hover {
            background: #6d28d9;
            color: #ffffff;
        }

        .tabrow li {
            border-color: #c084fc;
            background: #3b1968;
            text-shadow: none;
        }

        .tabrow li:before, .tabrow li:after, .tabrow:before {
            display: none;
        }

        .tabrow a {
            color: #f3e8ff;
        }

        .tabrow li.selected {
            border-color: #c084fc;
            background: #f3e8ff;
        }

        .tabrow li.selected a {
            color: #4c1d95;
        }

        .mobile_metric {
            border-color: #e9d5ff;
            background: #ffffff;
            color: #4c1d95;
        }

        .mobile_metric_primary {
            border-color: #c084fc;
            background: #f3e8ff;
            color: #4c1d95;
        }

        /* === בורר רצים (מאמנים / צפייה בחברי קבוצה) === */
        #users {
            position: relative;
            top: 14px;
            display: none;
            min-width: 220px;
            padding: 7px 14px;
            border: 1px solid #d8b4fe;
            border-radius: 999px;
            background: #ffffff;
            color: #1e1035;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(76, 29, 149, 0.08);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        #users:focus {
            outline: none;
            border-color: #6d28d9;
            box-shadow: 0 0 0 3px rgba(192, 132, 252, 0.28);
        }

        /* === לוח השנה המרכזי בדסקטופ (FullCalendar) === */
        #calendar {
            width: 92%;
            max-width: 940px;
            margin: 26px auto 40px;
            padding: 18px;
            box-sizing: border-box;
            background: #ffffff;
            border: 1px solid #e9d5ff;
            border-radius: 16px;
            box-shadow: 0 8px 24px rgba(76, 29, 149, 0.07);
        }

        #calendar .fc-header {
            margin-bottom: 12px;
        }

        #calendar .fc-header-title h2 {
            margin-top: 4px;
            font-size: 20px;
            color: #1e1035;
        }

        #calendar .fc-button,
        #calendar .ui-state-default {
            background: #f3e8ff;
            border: 1px solid #d8b4fe;
            color: #4c1d95;
            border-radius: 999px;
            padding: 3px 12px;
            font-weight: 600;
            text-shadow: none;
            box-shadow: none;
        }

        #calendar .fc-button:hover,
        #calendar .ui-state-hover {
            background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82);
            border-color: #6d28d9;
            color: #ffffff;
        }

        #calendar .fc-button.ui-state-active,
        #calendar .fc-button.fc-state-active {
            background: #5b21b6;
            border-color: #5b21b6;
            color: #ffffff;
        }

        #calendar th.fc-widget-header,
        #calendar thead th {
            background: #f3e8ff;
            border-color: #e9d5ff;
            color: #4c1d95;
            padding: 8px 4px;
            font-weight: 700;
            font-size: 13px;
        }

        #calendar td.fc-widget-content,
        #calendar .fc-day {
            border-color: #ede9fe;
        }

        #calendar .fc-day-number {
            color: #49365c;
            font-weight: 600;
            padding: 4px 6px;
        }

        #calendar .fc-today,
        #calendar td.ui-state-highlight {
            background: #fdf4ff !important;
        }

        #calendar .fc-today .fc-day-number {
            color: #d91b82;
            font-weight: 800;
        }

        #calendar .fc-event {
            border-radius: 6px;
            padding: 2px 5px;
            font-size: 12px;
            box-shadow: 0 1px 3px rgba(26, 11, 46, 0.12);
        }

        /* === תצוגת מובייל (Mobile Agenda) === */
        #mobileAgenda {
            max-width: 920px;
            margin: 14px auto 32px;
            padding: 0 12px;
            box-sizing: border-box;
        }

        .mobileAgendaHeader {
            background: #ffffff;
            border: 1px solid #e9d5ff;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 4px 14px rgba(76, 29, 149, 0.06);
        }

        .mobileAgendaEyebrow {
            color: #7c3aed;
            font-weight: 700;
            font-size: 12px;
            margin-bottom: 2px;
        }

        .mobileAgendaHeader h2 {
            color: #1e1035;
        }

        .mobileAgendaActions input,
        .mobileAgendaMonthNav input {
            border: 1px solid #e9d5ff;
            border-radius: 999px;
            background: #faf8ff;
            color: #1e1035;
            padding: 5px 10px;
        }

        #mobileAgendaAdd {
            border: none;
            border-radius: 999px;
            padding: 7px 16px;
            background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82);
            color: #ffffff;
            font-weight: 700;
            cursor: pointer;
        }

        #mobileAgendaAdd:hover {
            background: linear-gradient(135deg, #5b21b6, #7c3aed 45%, #ec4899);
        }

        .mobileAgendaMonthNav button {
            border: 1px solid #e9d5ff;
            border-radius: 999px;
            background: #ffffff;
            color: #4c1d95;
            font-weight: 600;
            padding: 6px 14px;
            cursor: pointer;
        }

        .mobileAgendaMonthNav button:hover {
            background: #f3e8ff;
            border-color: #c084fc;
        }

        /* === חלונות הוספה/עדכון ומחיקת אימון (jQuery UI Dialogs) === */
        .ui-widget-overlay {
            background: #1a0b2e !important;
            opacity: 0.55 !important;
        }

        .ui-dialog {
            padding: 0;
            border: 1px solid #d8b4fe !important;
            border-radius: 16px !important;
            background: #ffffff !important;
            box-shadow: 0 20px 50px rgba(26, 11, 46, 0.28) !important;
            overflow: hidden;
        }

        .ui-dialog .ui-dialog-titlebar {
            background: linear-gradient(135deg, #1a0b2e, #4c1d95 62%, #6d28d9) !important;
            border: none !important;
            border-radius: 0 !important;
            padding: 12px 16px !important;
            color: #ffffff !important;
        }

        .ui-dialog .ui-dialog-title {
            color: #ffffff !important;
            font-size: 16px;
        }

        .ui-dialog .ui-dialog-content {
            background: #ffffff !important;
            color: #1e1035;
        }

        #create_update_event_dialog .label,
        #create_update_event_dialog th {
            color: #4c1d95;
            font-weight: 600;
            font-size: 12px;
        }

        #create_update_event_dialog input[type="text"],
        #create_update_event_dialog select,
        #create_update_event_dialog textarea {
            border: 1px solid #d8b4fe;
            border-radius: 8px;
            background: #faf8ff;
            color: #1e1035;
            padding: 5px 8px;
            box-sizing: border-box;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        #create_update_event_dialog input[type="text"]:focus,
        #create_update_event_dialog select:focus,
        #create_update_event_dialog textarea:focus {
            outline: none;
            border-color: #6d28d9;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(192, 132, 252, 0.25);
        }

        #create_update_event_dialog .pace {
            border-radius: 8px;
            background: #f3e8ff;
            color: #4c1d95;
            font-weight: 700;
        }

        .ui-dialog .ui-dialog-buttonpane {
            background: #faf8ff !important;
            border-top: 1px solid #e9d5ff !important;
            padding: 10px 14px !important;
        }

        .ui-dialog .ui-dialog-buttonpane button {
            border-radius: 999px !important;
            padding: 6px 18px !important;
            font-weight: 700 !important;
            border: 1px solid #d8b4fe !important;
            background: #ffffff !important;
            color: #4c1d95 !important;
            cursor: pointer;
        }

        .ui-dialog .ui-dialog-buttonpane button:first-child {
            border: none !important;
            background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82) !important;
            color: #ffffff !important;
        }

        .ui-dialog .ui-dialog-buttonpane button:first-child:hover {
            background: linear-gradient(135deg, #5b21b6, #7c3aed 45%, #ec4899) !important;
        }

        /* === חלוניות תצוגה במעבר עכבר (qTip) === */
        .qtip {
            border-color: #d8b4fe !important;
            border-radius: 10px !important;
            box-shadow: 0 8px 20px rgba(76, 29, 149, 0.16) !important;
        }

        @media screen and (max-width: 767px) {
            #header:not(.dashboard_metrics) {
                height: auto;
            }

            #header_graphics {
                height: auto;
                padding-top: 112px;
            }

            #header_graphics .home_link {
                right: 16px;
            }

            #title {
                top: 60px;
            }

            #logout {
                top: 63px;
            }

            #users {
                top: 6px;
                width: 92%;
                max-width: 360px;
                margin-bottom: 10px;
            }

            #calendar {
                padding: 10px;
                margin-top: 12px;
            }
        }
    </style>
</head>
<body>
<?php require 'widgets/header.php'; ?>
<a id="home_link" class="home_link" href="/" aria-label="מעבר לדף הבית של רצי הבירה">
    <img src="../logo.jpeg" alt="" onerror="this.style.display='none'">
    <span>אתר רצי הבירה</span>
</a>
<script>
    var headerGraphics = document.getElementById('header_graphics');
    if (headerGraphics) {
        headerGraphics.insertBefore(document.getElementById('home_link'), headerGraphics.firstChild);
    }
</script>
<div style="display:none;">
    <label for="users1">Users: </label>
    <input id="users1"/>
</div>

<div class="mobileRunnerSelector" style="text-align:center;">
    <select id="users" style="" onchange="Functions.userChanged();"></select>
</div>

<div id='calendar'></div>
<section id="mobileAgenda" aria-live="polite">
    <div class="mobileAgendaHeader">
        <div>
            <p class="mobileAgendaEyebrow">יומן אימונים</p>
            <h2>האימונים שלי</h2>
        </div>
        <div class="mobileAgendaActions">
            <label for="mobileAgendaDatePicker">תאריך</label>
            <input type="date" id="mobileAgendaDatePicker">
            <button type="button" id="mobileAgendaAdd">הוספה</button>
        </div>
    </div>
    <div class="mobileAgendaMonthNav">
        <button type="button" id="mobileAgendaPrev">&rsaquo; הקודם</button>
        <input type="month" id="mobileAgendaMonth" aria-label="חודש">
        <button type="button" id="mobileAgendaNext">הבא &lsaquo;</button>
    </div>
    <div id="mobileAgendaList"></div>
</section>
<div id="delete_dialog" title="מחיקת אימון">האם למחוק את האימון ?</div>

<!-- ~~~~~~~~~~~~~~~~~~~ -->
<!-- Create/Update Event -->
<!-- ~~~~~~~~~~~~~~~~~~~ -->

<div id="create_update_event_dialog" title="הוספת/עדכון אימון">
    <form>
		<div id="type_pulse">
			<table cellspacing="0" cellpadding="0" border="0" class="duration_distance_pace_table">
				<tr>
					<td>        
						<div style="margin-top:5px;">
							<label for="run_types" class="label">סוג אימון</label>
							<select id="run_types" class="run_types"></select>
						</div>
					</td>
					<td>
						<div id="pulse_c" style="margin-top:5px;">
							<label for="pulse" class="label">דופק</label>
							<input type="text" id="pulse" class="pulse">
						</div>
					</td>
					<td>
						<div id="max_pulse_c" style="margin-top:5px;">
							<label for="max_pulse" class="label">דופק מקס'</label>
							<input type="text" id="max_pulse" class="max_pulse">
						</div>
					</td>
					
				</tr>
			</table>
		</div>

        <div id="rpe_main">
			<table cellspacing="0" cellpadding="0" border="0" class="duration_distance_pace_table">
				<tr>
					<td>        
						<div style="margin-top:5px;">
							<label for="rpe" class="label">מדד מאמץ RPE</label>
							<select id="rpe" class="rpe"></select>
						</div>
					</td>	
                    <td>        
						<div id="race_main" style="margin-top:5px;">
							<label for="raceSelect" class="label">מירוץ</label>
							<select id="raceSelect" class="raceSelect"></select>
						</div>
					</td>
				</tr>
			</table>
		</div>

 		<div id="course_elev">
			<table cellspacing="0" cellpadding="0" border="0" class="duration_distance_pace_table">
				<tr>
					<td>        
					    <div style="margin-top:5px;">
							<label for="courseSelect" class="label">מסלול</label>
							<select id="courseSelect" class="courseSelect"></select>
						</div>
					</td>
					<td>
						<div id="elevation_c" style="margin-top:5px;">
							<label for="elevation" class="label">טיפוס</label>
							<input type="text" id="elevation" class="elevation">
						</div>
					</td>
					<!--18600062 חגי-->
					<?php
                    $showWeigth = $memberAuthentication->showWeigth();
					if ($showWeigth) {
					?>
					<td>
						<div id="weight_c" style="margin-top:5px;">
							<label for="weight" class="label">משקל</label>
							<input type="text" id="weight" class="weight">
						</div>
					</td>
					<?php } ?>
				</tr>
			</table>
		</div>

        <!-- Duration, Distance, Pace -->
        <div id="duration_distance_pace">
            <div id="main_run" style="float:right;">
                <table cellspacing="0" cellpadding="0" border="0" class="duration_distance_pace_table">
                    <tr>
                        <th>מרחק</th>
                        <th>זמן</th>
                        <th>קצב</th>
                    </tr>
                    <tr>
                        <td><input type="text" id="run_distance" inputmode="numeric" autocomplete="off"></td>
                        <td><input type="text" id="run_time" inputmode="numeric" autocomplete="off"></td>
                        <td>
                            <div id="run_pace" class="pace"></div>
                        </td>
                    </tr>
                </table>

                <!-- Shoe -->
                <div class="user_shoes">
                    <label id="shoesSelectLabel" class="label" for="shoesSelect">נעל</label>
                    <span id='inactive_shoe'></span>
                    <select id="shoeSelect"></select>
                </div>
            </div>

            <div class="separator" style="float:right;"></div>

            <div id="extra_run" style="float:right;">
                <table cellspacing="0" cellpadding="0" border="0" class="duration_distance_pace_table">
                    <tr>
                        <th>תוספת מרחק (חימום ושחרור)</th>
                    </tr>
                    <tr>
                        <td><input type="text" id="extra_run_distance" inputmode="numeric" autocomplete="off"></td>
                    </tr>
                </table>

                <!-- Extra shoe -->
                <div class="user_shoes">
                    <label class="label" for="extraShoeSelect">נעל</label>
                    <span id='inactive_extra_shoe'></span>
                    <select id="extraShoeSelect"></select>
                </div>
            </div>

            <div class="clear"></div>
        </div>

        <!-- Notes -->
        <div class="mobileWorkoutNotes" style="margin-top:20px;">
            <div class="label">פרטים</div>
            <div id="notesContainer" style="float:right;"></div>
        </div>

     
    </form>
</div>
</body>
</html>
