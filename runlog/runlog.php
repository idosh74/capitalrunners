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
    <link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
    <link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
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
</head>
<body>
<?php require 'widgets/header.php'; ?>
<div style="display:none;">
    <label for="users1">Users: </label>
    <input id="users1"/>
</div>

<div class="mobileRunnerSelector" style="text-align:center;">
    <select id="users" onchange="Functions.userChanged();"></select>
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

<!-- Create/Update Event -->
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
                        <td><div id="run_pace" class="pace"></div></td>
                    </tr>
                </table>

                <div class="user_shoes">
                    <label id="shoesSelectLabel" class="label" for="shoeSelect">נעל אימון</label>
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

                <div class="user_shoes">
                    <label class="label" for="extraShoeSelect">נעל לחימום / שחרור</label>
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
