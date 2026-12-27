<!--[if IE]>
<style>
.tabrow li {
    margin: 0 -1px;
}
.tabrow li:before,
.tabrow li:after {
    border: none;
}
.tabrow:before {
    border-bottom: inherit;
}
</style>
<![endif]-->
<?php
    error_reporting(0);
    date_default_timezone_set('Asia/Jerusalem');
    $ts = strtotime(date('Y-m-d'));
    $start = (date('w', $ts) == 0) ? $ts : strtotime('last sunday', $ts);
    $start_date = date('Y-m-d', $start);
    $end_date = date('Y-m-d', strtotime('next saturday', $start));
    $runner_id = (int)$memberAuthentication->getMemberId();
    $member_display_name = method_exists($memberAuthentication, 'getMemberName') ? $memberAuthentication->getMemberName() : '';

    if (file_exists(dirname(__DIR__) . '/php/db_secure_connect.php')) {
        require_once dirname(__DIR__) . '/php/db_secure_connect.php';
    }
    $hdrPdo = function_exists('rlGetPdoConnection')
        ? rlGetPdoConnection()
        : (function_exists('getConnection') ? getConnection() : null);
    if (!$hdrPdo) {
        die("Database connection unavailable");
    }
    $hdrPdo->exec("SET NAMES utf8");

    try {
        $chkTbl = $hdrPdo->query("SHOW TABLES LIKE 'tl_run_types'");
        if ($chkTbl && $chkTbl->fetchColumn() !== false) {
            $chkRow = $hdrPdo->query("SELECT id FROM tl_run_types WHERE id = 16 LIMIT 1");
            if ($chkRow && $chkRow->fetchColumn() === false) {
                $colsRes = $hdrPdo->query("SHOW COLUMNS FROM tl_run_types");
                $labelCol = '';
                while ($colsRes && ($cRow = $colsRes->fetch(PDO::FETCH_ASSOC))) {
                    $fName = $cRow['Field'];
                    if (in_array($fName, array('type', 'name', 'run_type', 'type_name', 'description'), true)) {
                        $labelCol = $fName;
                        break;
                    }
                }
                if ($labelCol !== '') {
                    $hdrPdo->exec("INSERT IGNORE INTO tl_run_types (id, `" . $labelCol . "`) VALUES (16, 'פילאטיס מכשירים')");
                }
            }
        }
        $chkDecCol = $hdrPdo->query("SHOW COLUMNS FROM tl_runners LIKE 'm_two_decimal_distance'");
        if ($chkDecCol && $chkDecCol->fetchColumn() === false) {
            $hdrPdo->exec("ALTER TABLE tl_runners ADD COLUMN m_two_decimal_distance TINYINT(1) NOT NULL DEFAULT 0");
        }
    } catch (Throwable $e) {
        // Ignore schema differences safely without halting page render
    }

    $two_decimal_distance = 0;
    if ($runner_id > 0) {
        $stTdd = $hdrPdo->prepare("SELECT COALESCE(m_two_decimal_distance, 0) AS tdd FROM tl_runners WHERE id = :rid LIMIT 1");
        $stTdd->execute(array(':rid' => $runner_id));
        $row_tdd = $stTdd->fetch(PDO::FETCH_ASSOC);
        if ($row_tdd) {
            $two_decimal_distance = ((int)$row_tdd['tdd'] === 1) ? 1 : 0;
        }
    }

    $row_d = array('daily' => 0);
    $stDaily = $hdrPdo->prepare("SELECT (COALESCE(SUM(run_distance), 0) + COALESCE(SUM(warmup_distance), 0) + COALESCE(SUM(cooldown_distance), 0)) AS daily FROM tl_events WHERE run_type_id NOT IN (14) AND DATE(run_date) = :today");
    $stDaily->execute(array(':today' => date('Y-m-d')));
    $resDaily = $stDaily->fetch(PDO::FETCH_ASSOC);
    if ($resDaily && $resDaily['daily'] !== null) {
        $row_d['daily'] = (float)$resDaily['daily'];
    }

    $row_w = array('weekly' => 0);
    $stWeekly = $hdrPdo->prepare("SELECT (COALESCE(SUM(run_distance), 0) + COALESCE(SUM(warmup_distance), 0) + COALESCE(SUM(cooldown_distance), 0)) AS weekly FROM tl_events WHERE run_type_id NOT IN (14) AND DATE(run_date) >= :sdate AND DATE(run_date) <= :edate");
    $stWeekly->execute(array(':sdate' => $start_date, ':edate' => $end_date));
    $resWeekly = $stWeekly->fetch(PDO::FETCH_ASSOC);
    if ($resWeekly && $resWeekly['weekly'] !== null) {
        $row_w['weekly'] = (float)$resWeekly['weekly'];
    }

    $bd_names = array();
    $stBd = $hdrPdo->query("SELECT member_name AS runner_name FROM tl_runners WHERE m_show_profile = 1 AND DATE_FORMAT(birthday, '%d-%m') = DATE_FORMAT(CURDATE(), '%d-%m')");
    if ($stBd) {
        while ($row_bd = $stBd->fetch(PDO::FETCH_NUM)) {
            $bd_names[] = $row_bd[0];
        }
    }
    $counter = count($bd_names);

    $row_r_w = array('runner_weekly' => 0);
    if ($runner_id > 0) {
        $stRw = $hdrPdo->prepare("SELECT (COALESCE(SUM(run_distance), 0) + COALESCE(SUM(warmup_distance), 0) + COALESCE(SUM(cooldown_distance), 0)) AS runner_weekly FROM tl_events WHERE run_type_id NOT IN (14) AND DATE(run_date) >= :sdate AND DATE(run_date) <= :edate AND runner_id = :rid");
        $stRw->execute(array(':sdate' => $start_date, ':edate' => $end_date, ':rid' => $runner_id));
        $resRw = $stRw->fetch(PDO::FETCH_ASSOC);
        if ($resRw && $resRw['runner_weekly'] !== null) {
            $row_r_w['runner_weekly'] = (float)$resRw['runner_weekly'];
        }
    }

    $admin = $memberAuthentication->isAdmin();
    $coach = $memberAuthentication->isCoach();
?>

<script type='text/javascript' src='https://www.google.com/jsapi'></script>
<script type='text/javascript'>
    google.load('visualization', '1', {packages:['gauge']});
    if (google.charts) {
        google.charts.load("current", {packages:["corechart"]});
    }
    window.gTwoDecimalDistance = <?php echo ($two_decimal_distance === 1) ? 'true' : 'false'; ?>;
    var dashboardMetrics = {
        daily: <?php echo json_encode(round((float)$row_d['daily'], 1)); ?>,
        weekly: <?php echo json_encode(round((float)$row_w['weekly'], 1)); ?>,
        runnerWeekly: <?php echo json_encode(round((float)$row_r_w['runner_weekly'], 1)); ?>
    };
    var dashboardChartsReady = false;
    google.setOnLoadCallback(drawChart);

    function drawChart() {
        if (!document.getElementById('chart_div_r_w')) {
            return;
        }
        dashboardChartsReady = true;
        var k_d = Number(dashboardMetrics.daily.toFixed(1));
        var k_w = Number(dashboardMetrics.weekly.toFixed(1));
        var k_r_w = Number(dashboardMetrics.runnerWeekly.toFixed(1));

        var data_d = google.visualization.arrayToDataTable([
            ['Label', 'Value'],
            ['TODAY', k_d]
        ]);
        var options_d = {
            width: 145, height: 128,
            max: 900,
            greenFrom: 0, greenTo: 600, greenColor: '#ede9fe',
            yellowFrom: 600, yellowTo: 800, yellowColor: '#a855f7',
            redFrom: 800, redTo: 900, redColor: '#d91b82',
            minorTicks: 5
        };

        var data_r_w = google.visualization.arrayToDataTable([
            ['Label', 'Value'],
            ['MY WEEK', k_r_w]
        ]);
        var options_r_w = {
            width: 165, height: 142,
            max: 180,
            greenFrom: 0, greenTo: 100, greenColor: '#ddd6fe',
            yellowFrom: 100, yellowTo: 140, yellowColor: '#7c3aed',
            redFrom: 140, redTo: 180, redColor: '#d91b82',
            minorTicks: 5
        };

        var data_w = google.visualization.arrayToDataTable([
            ['Label', 'Value'],
            ['WEEK', k_w]
        ]);
        var options_w = {
            width: 145, height: 128,
            max: 5000,
            greenFrom: 0, greenTo: 4000, greenColor: '#ede9fe',
            yellowFrom: 4000, yellowTo: 4500, yellowColor: '#a855f7',
            redFrom: 4500, redTo: 5000, redColor: '#d91b82',
            minorTicks: 5
        };

        var chartD = new google.visualization.Gauge(document.getElementById('chart_div_d'));
        chartD.draw(data_d, options_d);
        var chartRW = new google.visualization.Gauge(document.getElementById('chart_div_r_w'));
        chartRW.draw(data_r_w, options_r_w);
        var chartW = new google.visualization.Gauge(document.getElementById('chart_div_w'));
        chartW.draw(data_w, options_w);
    }

    function refreshDashboardMetrics() {
        $.ajax({
            url: 'php/get_dashboard_metrics.php',
            dataType: 'text',
            success: function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert('רענון הקילומטראז׳ נכשל: ' + doc.status.emessage);
                    return;
                }
                dashboardMetrics = {
                    daily: Number(doc.data.daily),
                    weekly: Number(doc.data.weekly),
                    runnerWeekly: Number(doc.data.runner_weekly)
                };
                var fmt = {minimumFractionDigits: 1, maximumFractionDigits: 1};
                var dailyTxt = dashboardMetrics.daily.toLocaleString('en-US', fmt);
                var myWeekTxt = dashboardMetrics.runnerWeekly.toLocaleString('en-US', fmt);
                var teamWeekTxt = dashboardMetrics.weekly.toLocaleString('en-US', fmt);

                $('#dashboard_metric_daily, #desktop_metric_daily').text(dailyTxt);
                $('#dashboard_metric_runner_weekly, #desktop_metric_runner_weekly').text(myWeekTxt);
                $('#dashboard_metric_weekly, #desktop_metric_weekly').text(teamWeekTxt);
                if (dashboardChartsReady) {
                    drawChart();
                }
            },
            error: function (xhr) {
                if (typeof SaveHelper !== 'undefined') {
                    alert(SaveHelper.failMessage('רענון הקילומטראז׳ נכשל', xhr));
                }
            }
        });
    }

    function triggerTodayOnCalendar() {
        if ($.fn.fullCalendar && $('#calendar').length && $('#calendar').is(':visible')) {
            $('#calendar').fullCalendar('today');
            var $cell = $('#calendar .fc-today').first();
            if ($cell.length) {
                var off = $cell.offset();
                var cx = Math.round(off.left + ($cell.outerWidth() / 2));
                var cy = Math.round(off.top + 14);
                $cell.trigger($.Event('mousedown', { which: 1, button: 0, pageX: cx, pageY: cy }));
                $cell.trigger($.Event('mouseup',   { which: 1, button: 0, pageX: cx, pageY: cy }));
                $cell.trigger($.Event('click',     { which: 1, button: 0, pageX: cx, pageY: cy }));
                return true;
            }
        }
        if ($('#mobileAgendaDatePicker').length && $('#mobileAgendaAdd').length) {
            var now = new Date();
            var iso = now.getFullYear() + '-' + ('0' + (now.getMonth() + 1)).slice(-2) + '-' + ('0' + now.getDate()).slice(-2);
            $('#mobileAgendaDatePicker').val(iso);
            $('#mobileAgendaAdd').trigger('click');
            return true;
        }
        return false;
    }

    function openTodayWorkoutDialog() {
        if ($('#calendar').length || $('#create_update_event_dialog').length) {
            triggerTodayOnCalendar();
        } else {
            window.location.href = 'runlog.php?addToday=1';
        }
    }
</script>

<?php if (!empty($runner_id)) { ?>
<div id="header_metrics_bar" class="dashboard_metrics">
    <div class="dashboard_metrics_inner">
        <?php if ($counter > 0) { ?>
        <div class="bd_card" id="swbd_card">
            <div class="bd_card_header">
                <img src="./widgets/bd.gif" alt="יום הולדת שמח" class="bd_gif">
                <div>
                    <div id="swbdh" class="bd_title">מזל טוב ליום ההולדת!</div>
                    <div id="swbd" class="bd_names">
                        <?php foreach ($bd_names as $bd_name) { ?>
                            <span class="bd_name_chip"><?php echo htmlspecialchars($bd_name, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>

        <div class="gauges_strip">
            <div class="gauge_card">
                <div class="gauge_card_title">ק״מ קבוצתי היום</div>
                <div class="gauge_value_pill"><span id="desktop_metric_daily"><?php echo number_format((float)$row_d['daily'], 1); ?></span> ק״מ</div>
                <div id="chart_div_d" class="gauge_canvas"></div>
            </div>

            <div class="gauge_card gauge_card_featured">
                <div class="gauge_featured_badge">הכי חשוב • הסיכום שלי</div>
                <div class="gauge_card_title">סך ק״מ שבועי אישי</div>
                <div class="gauge_value_pill gauge_value_pill_featured"><span id="desktop_metric_runner_weekly"><?php echo number_format((float)$row_r_w['runner_weekly'], 1); ?></span> ק״מ</div>
                <div id="chart_div_r_w" class="gauge_canvas"></div>
            </div>

            <div class="gauge_card">
                <div class="gauge_card_title">ק״מ קבוצתי שבועי</div>
                <div class="gauge_value_pill"><span id="desktop_metric_weekly"><?php echo number_format((float)$row_w['weekly'], 1); ?></span> ק״מ</div>
                <div id="chart_div_w" class="gauge_canvas"></div>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<div id="header">
    <div id="header_graphics">
        <a id="shared_home_link" class="home_link" href="/" aria-label="מעבר לדף הבית של רצי הבירה">
            <img src="../logo.jpeg" alt="לוגו רצי הבירה" onerror="this.style.display='none'">
            <span>אתר רצי הבירה</span>
        </a>

        <div id="header_title_bar">
            <div id="title">מועדון רצי הבירה • מעקב אימונים</div>
            <?php if (!empty($runner_id)) { ?>
            <button type="button" id="add_today_workout_btn" class="add_today_workout_btn" onclick="openTodayWorkoutDialog();">
                <span class="add_today_plus">+</span>
                <span>הוספת אימון להיום</span>
                <span id="add_today_date_badge" class="add_today_date_badge"><?php echo date('d/m'); ?></span>
            </button>
            <?php } ?>
        </div>

        <div id="content" style="display:none;">
            <div class="user_top_controls">
                <?php if (!empty($member_display_name)) { ?>
                    <span class="logged_runner_name">שלום, <?php echo htmlspecialchars($member_display_name, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php } ?>
                <a id="logout" href="logout.php">התנתק</a>
            </div>
            <div id="tabs">
                <ul class="tabrow">
                    <li><a id="dashboard_tab" href="dashboard.php">דשבורד</a></li>
                    <li><a id="runlog" href="runlog.php">יומן ריצה</a></li>
                    <li><a id="fedd" href="feed.php">מה עשו החבר'ה</a></li>
                    <li><a id="upcoming_events_tab" href="upcoming_events.php">אירועים קרובים</a></li>
                    <li><a id="refreshments_tab" href="refreshments.php">מביאי כיבוד</a></li>
                    <li><a id="shoes" href="shoes.php">הנעליים שלי</a></li>
                    <li><a id="statistics" href="statistics.php">סטטיסטיקה</a></li>
                    <li><a id="pace_calculator" href="pace_calculator.php">מחשבון קצב</a></li>
                    <li><a id="results" href="results.php">תוצאות</a></li>
                    <?php if ($coach || $admin) { ?>
                        <li><a id="coach_radar_tab" href="coach_radar.php">מכ״ם מאמן</a></li>
                    <?php } ?>
                    <?php if ($admin) { ?>
                        <li><a id="races_tab" href="races.php">מרוצים</a></li>

                        <li><a id="admin" href="users.php">משתמשים</a></li>
                    <?php } else { ?>
                        <li><a id="user_settings_tab" href="user_settings.php">הגדרות משתמש</a></li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($runner_id)) { ?>
<section class="mobile_metrics" aria-label="סיכום קילומטרז׳">
    <div class="mobile_metric">
        <span class="mobile_metric_label">היום בקבוצה</span>
        <strong id="dashboard_metric_daily"><?php echo number_format((float)$row_d['daily'], 1); ?></strong>
        <span class="mobile_metric_unit">ק״מ</span>
    </div>
    <div class="mobile_metric mobile_metric_primary">
        <span class="mobile_metric_label">סך שבועי שלי</span>
        <strong id="dashboard_metric_runner_weekly"><?php echo number_format((float)$row_r_w['runner_weekly'], 1); ?></strong>
        <span class="mobile_metric_unit">ק״מ השבוע</span>
    </div>
    <div class="mobile_metric">
        <span class="mobile_metric_label">שבועי בקבוצה</span>
        <strong id="dashboard_metric_weekly"><?php echo number_format((float)$row_w['weekly'], 1); ?></strong>
        <span class="mobile_metric_unit">ק״מ</span>
    </div>
</section>
<?php } ?>

<?php if (!empty($runner_id)) { ?>
<style>
#rl_top_banners_stack {
    width: 94%;
    max-width: 1140px;
    margin: 14px auto 0;
    display: none;
    flex-direction: column;
    gap: 10px;
    box-sizing: border-box;
}
#rl_top_banners_stack.has-banners {
    display: flex;
    margin-bottom: 10px;
}

body.rl-has-top-banners .rl_dash_wrap,
body.rl-has-top-banners .ue_wrap,
body.rl-has-top-banners .rf_wrap,
body.rl-has-top-banners .statistics_page {
    margin-top: 0 !important;
    padding-top: 0 !important;
}
body.rl-has-top-banners .rl_club_event_alert_tray {
    margin-top: 0 !important;
    margin-bottom: 14px !important;
    gap: 10px !important;
}

.rl_garmin_tray,
.rl_refreshment_tray {
    width: 100% !important;
    max-width: none !important;
    margin: 0 !important;
    display: flex;
    flex-direction: column;
    gap: 10px;
    box-sizing: border-box !important;
}

.rl_garmin_flash {
    width: 94%;
    max-width: 1140px;
    margin: 10px auto 6px;
    padding: 13px 18px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-family: "Assistant", sans-serif;
    font-size: 15.5px;
    font-weight: 700;
    line-height: 1.4;
    box-sizing: border-box;
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
}

.rl_garmin_bubble,
.rl_refreshment_banner {
    width: 100%;
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 13px 18px;
    border-radius: 16px;
    color: #ffffff !important;
    box-sizing: border-box;
}

.rl_garmin_bubble {
    background: linear-gradient(135deg, #3b0764 0%, #6d28d9 50%, #d91b82 100%) !important;
    box-shadow: 0 8px 22px rgba(109, 40, 217, 0.26);
    border: 1px solid rgba(253, 224, 71, 0.42);
    cursor: pointer;
}

.rl_refreshment_banner {
    background: linear-gradient(135deg, #4c1d95 0%, #be185d 100%);
    box-shadow: 0 8px 22px rgba(190, 24, 93, 0.25);
    border: 1px solid rgba(253, 224, 71, 0.45);
}

.rl_refreshment_banner.is-swap-request {
    background: linear-gradient(135deg, #1e1b4b 0%, #5b21b6 52%, #0284c7 100%);
    border-color: rgba(125, 211, 252, 0.65);
}

.rl_garmin_badge,
.rl_refreshment_badge {
    flex-shrink: 0;
    padding: 3px 10px;
    border-radius: 999px;
    background: rgba(253, 224, 71, 0.2) !important;
    border: 1px solid #fde047;
    color: #fde047 !important;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
    letter-spacing: 0.03em;
}

.rl_garmin_text,
.rl_refreshment_msg {
    flex: 1;
    font-family: "Assistant", sans-serif;
    font-size: 15.5px;
    font-weight: 700;
    color: #ffffff !important;
    line-height: 1.4;
    text-align: right;
}

.rl_garmin_text strong,
.rl_refreshment_msg strong {
    color: #fde047 !important;
    font-weight: 800;
}

.rl_refreshment_link {
    flex-shrink: 0;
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

.rl_swap_banner_approve {
    flex-shrink: 0;
    padding: 5px 14px;
    border-radius: 999px;
    border: none;
    background: #22c55e;
    color: #ffffff !important;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
    white-space: nowrap;
}

.rl_swap_banner_reject {
    flex-shrink: 0;
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.55);
    background: rgba(15, 23, 42, 0.35);
    color: #ffffff !important;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.rl_garmin_dismiss {
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    padding: 0;
    border: 1px solid rgba(255, 255, 255, 0.4) !important;
    border-radius: 50% !important;
    background: rgba(26, 11, 46, 0.4) !important;
    color: #ffffff !important;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    line-height: 26px;
    text-align: center;
}

.rl_garmin_connect_box {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
}
.rl_garmin_btn,
.rl_garmin_sim_btn {
    min-height: 34px;
    padding: 5px 14px;
    border-radius: 999px !important;
    border: 1px solid #d8b4fe !important;
    background: #ffffff !important;
    color: #4c1d95 !important;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.rl_garmin_btn.connected {
    background: #ecfdf5 !important;
    border-color: #86efac !important;
    color: #166534 !important;
}
.rl_garmin_sim_btn {
    background: #fdf4ff !important;
    border-color: #f0abfc !important;
    color: #a21caf !important;
}

.rl_garmin_flash.is-success {
    background: #ecfdf5;
    border: 1px solid #6ee7b7;
    color: #065f46;
}
.rl_garmin_flash.is-warn {
    background: #fffbeb;
    border: 1px solid #fcd34d;
    color: #92400e;
}
.rl_garmin_flash.is-error {
    background: #fef2f2;
    border: 1px solid #fca5a5;
    color: #991b1b;
}
.rl_garmin_flash_close {
    flex-shrink: 0;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: 1px solid rgba(0, 0, 0, 0.15);
    background: rgba(255, 255, 255, 0.7);
    color: inherit;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    line-height: 24px;
    text-align: center;
    padding: 0;
}

/* הדגשה עדינה לקובייה האישית של המשתמש ב"מה עשו החבר'ה" + ליטוש צבעי סוגי אימון בפיד */
#feed .event .event_body {
    border-radius: 12px;
    transition: box-shadow 0.16s ease, transform 0.16s ease;
}
#feed .event.my_feed_event {
    border: 1.5px solid #a855f7 !important;
    box-shadow: 0 6px 18px rgba(124, 58, 237, 0.14) !important;
    background: linear-gradient(180deg, #ffffff 0%, #faf5ff 100%);
    position: relative;
}
#feed .event.my_feed_event .event_body {
    box-shadow: inset 0 0 0 1px rgba(168, 85, 247, 0.22);
}
#feed .event.my_feed_event .event_title > div:first-child::before {
    content: "האימון שלי";
    display: inline-block;
    margin-left: 8px;
    padding: 1px 8px;
    border-radius: 999px;
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 11px;
    font-weight: 700;
    vertical-align: middle;
}
</style>

<!-- מיכל אב מאוחד לבאנרים העליונים (Garmin + כיבוד קבוצתי + בקשות החלפת כיבוד) -->
<div id="rl_top_banners_stack">
    <div id="garmin_pending_tray" class="rl_garmin_tray" style="display:none;" aria-live="polite"></div>
    <div id="refreshment_alert_tray" class="rl_refreshment_tray" style="display:none;" role="status" aria-live="polite"></div>
</div>

<script>
window.syncTopBannersLayout = function () {
    var $stack = $('#rl_top_banners_stack');
    if (!$stack.length) return;

    var hasGarmin = $('#garmin_pending_tray').children().length > 0 && $('#garmin_pending_tray').css('display') !== 'none';
    var hasRefresh = $('#refreshment_alert_tray').children().length > 0 && $('#refreshment_alert_tray').css('display') !== 'none';
    var anyVisible = (hasGarmin || hasRefresh);

    $stack.toggleClass('has-banners', anyVisible);
    $('body').toggleClass('rl-has-top-banners', anyVisible);

    var $ref = $('#clubEventWeekAlertTray:visible, .rl_dash_wrap:visible, .ue_wrap:visible, .rf_wrap:visible, .adm_users_wrap:visible, .statistics_page:visible').first();
    if ($ref.length) {
        var refEl = $ref[0];
        var cs = window.getComputedStyle ? window.getComputedStyle(refEl) : null;
        var padL = cs ? (parseFloat(cs.paddingLeft) || 0) : 0;
        var padR = cs ? (parseFloat(cs.paddingRight) || 0) : 0;
        var innerWidth = Math.round(refEl.getBoundingClientRect().width - padL - padR);
        if (innerWidth > 260) {
            $stack.css({ width: innerWidth + 'px', maxWidth: innerWidth + 'px' });
            $('.rl_garmin_flash').css({ width: innerWidth + 'px', maxWidth: innerWidth + 'px' });
        }
    }
};

$(window).on('resize', function () {
    if (typeof window.syncTopBannersLayout === 'function') {
        window.syncTopBannersLayout();
    }
});

// 1. לוגיקת אימונים ממתינים משעון Garmin
(function () {
    window.gGarminPendingCache = { items: [], defaultShoeId: 0 };
    var autoApproveHandled = false;
    var mergeMode = false;
    var mergeSelection = {};

    function selectedMergeIds() {
        var ids = [];
        $.each(window.gGarminPendingCache.items, function (_, item) {
            if (mergeSelection[item.id]) ids.push(Number(item.id));
        });
        return ids;
    }

    function prepareGarminMerge(ids) {
        $.ajax({
            url: 'php/garmin_pending_api.php',
            type: 'POST',
            dataType: 'json',
            data: { action: 'prepare_merge', pending_ids: JSON.stringify(ids) },
            success: function (res) {
                if (!res || !res.status || Number(res.status.ecode) !== 1 || !res.data) {
                    alert(res && res.status ? res.status.emessage : 'לא ניתן להכין את האימונים למיזוג.');
                    return;
                }
                var tries = 0;
                var waitTimer = setInterval(function () {
                    tries++;
                    if (typeof Calendar !== 'undefined' && $('#run_types option').length > 0) {
                        clearInterval(waitTimer);
                        Calendar.openGarminPendingDialog(res.data, window.gGarminPendingCache.defaultShoeId);
                    } else if (tries >= 40) {
                        clearInterval(waitTimer);
                        alert('לא ניתן לפתוח את חלון האימון. יש לרענן ולנסות שוב.');
                    }
                }, 150);
            },
            error: function () { alert('לא ניתן להכין את האימונים למיזוג. יש לנסות שוב.'); }
        });
    }

    function fmtDurationHeb(sec) {
        sec = parseInt(sec, 10) || 0;
        if (sec <= 0) return '';
        var h = Math.floor(sec / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        var mm = (m < 10 ? '0' : '') + m;
        var ss = (s < 10 ? '0' : '') + s;
        return h > 0 ? (h + ':' + mm + ':' + ss) : (m + ':' + ss);
    }

    function fmtShortDate(isoDay) {
        if (!isoDay) return '';
        var p = String(isoDay).split('-');
        return p.length === 3 ? (p[2] + '/' + p[1]) : isoDay;
    }

    function openGarminDialogInline(pendingItem, defaultShoeId) {
        if (typeof Calendar !== 'undefined' && typeof Calendar.openGarminPendingDialog === 'function') {
            Calendar.openGarminPendingDialog(pendingItem, defaultShoeId);
            return;
        }

        if ($('#users').length && typeof memberId !== 'undefined' && $('#users').val() != memberId) {
            $('#users').val(memberId).trigger('change');
        }

        var parts = String(pendingItem.run_day || '').split('-');
        var jsDate = (parts.length === 3)
            ? new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10))
            : new Date();
        var the_date = Time.hebDateToSqlDate(Time.jsDateToHebDate(jsDate));
        var isSubmittingGarmin = false;

        EventDialog.reset();
        $('#create_update_event_dialog').dialog({
            height: 550,
            width: 500,
title: 'אישור והשלמת אימון מ-' + (String(pendingItem.garmin_activity_id || '').indexOf('apple_') === 0 ? 'Apple Watch' : 'שעון Garmin') + ' (' + Time.jsDateToHebDate(jsDate) + ')',
            dialogClass: 'mobileWorkoutDialog',
            open: (typeof Calendar !== 'undefined' && Calendar.openWorkoutDialog) ? Calendar.openWorkoutDialog : null,
            close: (typeof Calendar !== 'undefined' && Calendar.closeWorkoutDialog) ? Calendar.closeWorkoutDialog : null,
            show: { effect: 'drop', direction: 'rtl' },
            buttons: {
                "אשר": function () {
                    if (isSubmittingGarmin) return;
                    var event_fields_data = EventDialog.getData();
                    if (event_fields_data != null) {
                        isSubmittingGarmin = true;
                        var $eventDialog = $(this);
                        event_fields_data.date = the_date;
                        if (typeof memberId !== 'undefined') {
                            event_fields_data.runner_id = memberId;
                        }
                        $.ajax({
                            url: 'php/create_event.php',
                            type: 'POST',
                            dataType: 'text',
                            data: { event_fields: JSON.stringify(event_fields_data) },
                            success: function (txt) {
                                var doc = Utils.parseJSON(txt);
                                if (doc.status.ecode == STATUS_ERR) {
                                    isSubmittingGarmin = false;
                                    alert("Create failed: " + doc.status.emessage);
                                } else {
                                    if (window.gGarminPendingCache && window.gGarminPendingCache.items) {
                                        window.gGarminPendingCache.items = $.grep(window.gGarminPendingCache.items, function (it) {
                                            return Number(it.id) !== Number(pendingItem.id);
                                        });
                                    }
                                    $eventDialog.dialog("close");

                                    $.post('php/garmin_pending_api.php', {
                                        action: 'mark_approved',
                                        pending_id: pendingItem.id
                                    }).always(function () {
                                        window.refreshGarminPendingBanner();
                                    });

                                    if ($.fn.fullCalendar && $('#calendar').length) {
                                        $('#calendar').fullCalendar('gotoDate', jsDate.getFullYear(), jsDate.getMonth(), jsDate.getDate());
                                        $('#calendar').fullCalendar('refetchEvents');
                                    }
                                    if (typeof Calendar !== 'undefined' && Calendar.refreshWeeklyTotals) {
                                        Calendar.refreshWeeklyTotals();
                                    }
                                    if (typeof Calendar !== 'undefined' && Calendar.refreshMobileAgenda) {
                                        if (Calendar.mobileMonth) {
                                            Calendar.mobileMonth = new Date(jsDate.getFullYear(), jsDate.getMonth(), 1);
                                        }
                                        Calendar.refreshMobileAgenda();
                                    }
                                    if (typeof refreshDashboardMetrics === 'function') {
                                        refreshDashboardMetrics();
                                    }
                                }
                            },
                            error: function (xhr) {
                                isSubmittingGarmin = false;
                                var msg = (typeof SaveHelper !== 'undefined') ? SaveHelper.failMessage('היצירה נכשלה', xhr) : 'היצירה נכשלה';
                                alert(msg);
                            }
                        });
                    }
                },
                "סגור": function () {
                    $(this).dialog("close");
                }
            }
        });

        var suggestedType = pendingItem.suggested_run_type_id || EventTypes.RECOVERY_RUN;
        SelectUtils.makeSelection('run_types', suggestedType);
        $('#run_types').trigger('change');

        if (Number($('#shoeSelect').val()) === 0 && defaultShoeId && defaultShoeId > 0) {
            SelectUtils.makeSelection('shoeSelect', defaultShoeId);
            if (Number($('#extraShoeSelect').val()) === 0) {
                SelectUtils.makeSelection('extraShoeSelect', defaultShoeId);
            }
        }

        var distNum = parseFloat(pendingItem.distance_km) || 0;
        if (Number(suggestedType) === 14) {
            $('#run_distance').val(String(Math.round(distNum * 1000)));
        } else if (typeof EventDialog !== 'undefined' && typeof EventDialog.formatDistanceForInput === 'function') {
            $('#run_distance').val(EventDialog.formatDistanceForInput(distNum));
        } else {
            var decPlacesHdr = window.gTwoDecimalDistance ? 2 : 1;
            $('#run_distance').val(Time.paddWithZero(distNum.toFixed(decPlacesHdr)));
        }
        $('#run_time').val(Time.convertSecondsToHMMSS(parseInt(pendingItem.duration_sec, 10) || 0));
        $('#pulse').val(parseInt(pendingItem.avg_hr, 10) || 0);
        $('#max_pulse').val(parseInt(pendingItem.max_hr, 10) || 0);
        $('#elevation').val(parseInt(pendingItem.elevation_m, 10) || 0);

        var noteLines = [];
        if (pendingItem.activity_name) noteLines.push(pendingItem.activity_name);
        if (pendingItem.laps_summary) noteLines.push(pendingItem.laps_summary);
        $('#notes').val(noteLines.join('\n')).trigger('input');

        EventDialog.calculatePace();
        $('#create_update_event_dialog').css('background-color', '#feffe5');
        $("#create_update_event_dialog").dialog("open").parent('.ui-dialog').addClass('mobileWorkoutDialog');
    }

    window.openGarminPendingItem = function (pendingId) {
        var found = null;
        $.each(window.gGarminPendingCache.items, function (_, it) {
            if (Number(it.id) === Number(pendingId)) found = it;
        });
        if (!found) return;

        if ($('#create_update_event_dialog').length && typeof EventDialog !== 'undefined') {
            openGarminDialogInline(found, window.gGarminPendingCache.defaultShoeId);
            return;
        }

        var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1) || 'runlog.php';
        if (page === 'runlog.php') {
            return;
        }

        window.location.href = 'runlog.php?approveGarmin=' + encodeURIComponent(found.id);
    };

    window.dismissGarminPendingItem = function (pendingId, ev) {
        if (ev) {
            if (ev.stopPropagation) ev.stopPropagation();
            if (ev.preventDefault) ev.preventDefault();
        }
        if (!confirm('להתעלם מאימון זה מהשעון ולא להציג אותו שוב?')) return;
        $.post('php/garmin_pending_api.php', { action: 'dismiss', pending_id: pendingId }, function () {
            window.refreshGarminPendingBanner();
        });
    };

    window.refreshGarminPendingBanner = function (resetMerge) {
        if (resetMerge === true) {
            mergeMode = false;
            mergeSelection = {};
        }
        $.ajax({
            url: 'php/garmin_pending_api.php',
            dataType: 'json',
            cache: false,
            data: { action: 'list_pending' },
            success: function (res) {
                if (!res || !res.data) return;
                var list = res.data.pending || [];
                window.gGarminPendingCache.items = list;
                window.gGarminPendingCache.defaultShoeId = Number(res.data.default_shoe_id || 0);
                window.gGarminPendingCache.status = res.data;
                $(document).trigger('garminStatusLoaded', [res.data]);

                var $tray = $('#garmin_pending_tray').empty();
                if (!list.length) {
                    $tray.hide();
                    window.syncTopBannersLayout();
                    return;
                }

                var garminItems = $.grep(list, function (item) {
                    return String(item.garmin_activity_id || '').indexOf('apple_') !== 0;
                });
                var updateMergeActions = null;
                if (res.data.merge_enabled && garminItems.length) {
                    var $mergeActions = $('<div class="rl_garmin_merge_actions"></div>');
                    if (!mergeMode && garminItems.length >= 2) {
                        $('<button type="button">מיזוג אימונים</button>').on('click', function () {
                            mergeMode = true;
                            mergeSelection = {};
                            window.refreshGarminPendingBanner();
                        }).appendTo($mergeActions);
                    } else if (mergeMode) {
                        var $continue = $('<button type="button">המשך למיזוג</button>').appendTo($mergeActions);
                        var $message = $('<span class="rl_garmin_merge_message"></span>').appendTo($mergeActions);
                        updateMergeActions = function () {
                            var ids = selectedMergeIds();
                            var day = null;
                            var sameDay = true;
                            $.each(list, function (_, item) {
                                if (!mergeSelection[item.id]) return;
                                if (day === null) day = item.run_day;
                                else if (day !== item.run_day) sameDay = false;
                            });
                            $continue.prop('disabled', ids.length < 2 || !sameDay);
                            $continue.text('המשך למיזוג (' + ids.length + ')');
                            $message.text(sameDay ? 'בחרו לפחות שני אימוני Garmin מאותו יום.' : 'יש לבחור אימונים מאותו יום בלבד.');
                        };
                        $continue.on('click', function () {
                            var ids = selectedMergeIds();
                            var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1);
                            if (page === 'runlog.php') {
                                prepareGarminMerge(ids);
                            } else {
                                window.location.href = 'runlog.php?mergeGarmin=' + encodeURIComponent(ids.join(','));
                            }
                        });
                        $('<button type="button">ביטול</button>').on('click', function () {
                            mergeMode = false;
                            mergeSelection = {};
                            window.refreshGarminPendingBanner();
                        }).appendTo($mergeActions);
                    }
                    $tray.append($mergeActions);
                }

                $.each(list, function (_, item) {
                    var isSwimItem = (Number(item.suggested_run_type_id) === 14 || String(item.activity_type || '').indexOf('SWIM') !== -1);
                    var distVal = Number(item.distance_km || 0);
                    var bubbleDecs = window.gTwoDecimalDistance ? 2 : 1;
                    var distTxt = distVal > 0
                        ? (isSwimItem ? (Math.round(distVal * 1000) + ' מ׳ שחייה') : (distVal.toFixed(bubbleDecs) + ' ק״מ'))
                        : 'אימון';
                    var durTxt = fmtDurationHeb(item.duration_sec);
                    var dateTxt = fmtShortDate(item.run_day);
                    var summary = distTxt + (durTxt ? (' ב-' + durTxt) : '') + (dateTxt ? (' • ' + dateTxt) : '');
                    var noun = isSwimItem ? 'נמצאה שחייה חדשה מהשעון' : (distVal > 0 ? 'נמצאה ריצה חדשה מהשעון' : 'נמצא אימון חדש מהשעון');

                    var $pill = $('<div class="rl_garmin_bubble" role="button" tabindex="0"></div>');
                    var isGarmin = String(item.garmin_activity_id || '').indexOf('apple_') !== 0;
                    var isTestCopy = String(item.garmin_activity_id || '').indexOf('test_copy_') === 0;
                    var watchBrand = !isGarmin ? 'APPLE WATCH' : (isTestCopy ? 'GARMIN TEST' : 'GARMIN');
                    $pill.append($('<span class="rl_garmin_badge"></span>').text(watchBrand));
                    $pill.append(
                        $('<span class="rl_garmin_text"></span>').html(
                            noun + ' (<strong>' + summary + '</strong>) — לחץ להשלמת סוג אימון והערות'
                        )
                    );

                    if (mergeMode && isGarmin) {
                        var $check = $('<input type="checkbox" class="rl_garmin_merge_check" aria-label="בחירת אימון למיזוג">');
                        $check.prop('checked', !!mergeSelection[item.id]);
                        $check.on('click', function (e) { e.stopPropagation(); }).on('change', function () {
                            if (this.checked) mergeSelection[item.id] = true;
                            else delete mergeSelection[item.id];
                            updateMergeActions();
                        });
                        $pill.prepend($check);
                        $pill.on('click', function () { $check.prop('checked', !$check.prop('checked')).trigger('change'); });
                    } else {
                        var $dismiss = $('<button type="button" class="rl_garmin_dismiss" title="התעלם מאימון זה">✕</button>');
                        $dismiss.on('click', function (e) { window.dismissGarminPendingItem(item.id, e); });
                        $pill.append($dismiss);
                        $pill.on('click', function () { window.openGarminPendingItem(item.id); });
                    }
                    if (res.data.merge_test_enabled && isGarmin && !isTestCopy) {
                        $('<button type="button" class="rl_garmin_test_copy">עותק לבדיקה</button>').on('click', function (e) {
                            e.stopPropagation();
                            if (!confirm('ליצור עותק בדיקה של האימון הממתין?')) return;
                            $.ajax({
                                url: 'php/garmin_pending_api.php',
                                type: 'POST',
                                dataType: 'json',
                                data: { action: 'duplicate_for_merge_test', pending_id: item.id },
                                success: function (reply) {
                                    if (!reply || !reply.status || Number(reply.status.ecode) !== 1) {
                                        alert(reply && reply.status ? reply.status.emessage : 'יצירת עותק הבדיקה נכשלה.');
                                        return;
                                    }
                                    window.refreshGarminPendingBanner();
                                },
                                error: function () { alert('יצירת עותק הבדיקה נכשלה.'); }
                            });
                        }).appendTo($pill);
                    }
                    $tray.append($pill);
                });

                if (mergeMode && res.data.merge_enabled && garminItems.length) updateMergeActions();
                $tray.show();
                window.syncTopBannersLayout();

                if (!autoApproveHandled && res.data.merge_enabled && $('#create_update_event_dialog').length) {
                    var mergeQuery = GarminMerge.parseQuery(window.location.search);
                    if (mergeQuery) {
                        autoApproveHandled = true;
                        if (window.history && window.history.replaceState) {
                            window.history.replaceState({}, document.title, window.location.pathname + mergeQuery.cleanQuery);
                        }
                        if (!mergeQuery.ids) {
                            alert('בחירת האימונים למיזוג אינה תקינה. יש לבחור מחדש.');
                        } else {
                            prepareGarminMerge(mergeQuery.ids);
                        }
                    }
                }
                if (!autoApproveHandled && window.location.search.indexOf('approveGarmin=') !== -1) {
                    autoApproveHandled = true;
                    var m = window.location.search.match(/[?&]approveGarmin=(\d+)/);
                    if (window.history && window.history.replaceState) {
                        var cleanQuery = window.location.search
                            .replace(/([?&])approveGarmin=\d+&?/, '$1')
                            .replace(/[?&]$/, '');
                        window.history.replaceState({}, document.title, window.location.pathname + cleanQuery);
                    }
                    if (m && m[1] && $('#create_update_event_dialog').length) {
                        var targetId = parseInt(m[1], 10);
                        var tries = 0;
                        var waitTimer = setInterval(function () {
                            tries++;
                            if (typeof EventDialog !== 'undefined' && $('#run_types option').length > 0) {
                                clearInterval(waitTimer);
                                window.openGarminPendingItem(targetId);
                            } else if (tries >= 20) {
                                clearInterval(waitTimer);
                            }
                        }, 150);
                    }
                }
            }
        });
    };

    $(function () {
        var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1) || 'runlog.php';
        if (page === 'runlog.php' || page === 'dashboard.php' || page === 'feed.php') {
            window.refreshGarminPendingBanner();
        }
    });
})();

// 2. לוגיקת התראות כיבוד + בקשות החלפה דו-צדדיות בראש כל דפי האתר
(function () {
    function fmtHebDateShort(iso) {
        var p = String(iso || '').split('-');
        return p.length === 3 ? (p[2] + '/' + p[1] + '/' + p[0]) : iso;
    }

    function escHtml(s) {
        return $('<div>').text(String(s || '')).html();
    }

    function todayKeyStr() {
        var n = new Date();
        return n.getFullYear() + '-' + (n.getMonth() + 1) + '-' + n.getDate();
    }

    function handleBannerSwapDecision(swapId, decision) {
        if (decision === 'reject' && !confirm('לדחות את בקשת ההחלפה?')) {
            return;
        }
        $.post('php/refreshments_api.php', {
            action: 'respond_swap',
            swap_id: swapId,
            decision: decision
        }, function (res) {
            if (!res || res.status.ecode !== 0) {
                alert('הפעולה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                return;
            }
            window.refreshRefreshmentAlertBanner();
            if (typeof window.loadRefreshmentsSchedule === 'function') {
                window.loadRefreshmentsSchedule();
            }
        }, 'json');
    }

    window.refreshRefreshmentAlertBanner = function () {
        $.ajax({
            url: 'php/refreshments_api.php',
            dataType: 'json',
            cache: false,
            data: { action: 'my_alerts' },
            success: function (res) {
                var $tray = $('#refreshment_alert_tray').empty();
                var alertsList = (res && res.data && res.data.alerts) ? res.data.alerts : [];
                var swapsList = (res && res.data && res.data.pending_swaps) ? res.data.pending_swaps : [];

                var todayKey = todayKeyStr();
                var shownCount = 0;

                // א. בקשות החלפה שממתינות לאישור המשתמש המחובר
                $.each(swapsList, function (_, sw) {
                    var myDt = fmtHebDateShort(sw.target_date);
                    var theirDt = fmtHebDateShort(sw.requester_date);
                    var noteTxt = sw.note ? (' ("' + escHtml(sw.note) + '")') : '';

                    var swapHtml = 'בקשת החלפת כיבוד: <strong>' + escHtml(sw.requester_name) + '</strong> מבקש/ת להחליף איתך תורנות ' +
                                   '(שלך ב-<strong>' + myDt + '</strong> ↔ תמורת <strong>' + theirDt + '</strong>)' + noteTxt;

                    var $bar = $('<div class="rl_refreshment_banner is-swap-request"></div>');
                    $bar.append('<span class="rl_refreshment_badge">🔄 בקשת החלפה</span>');
                    $bar.append($('<span class="rl_refreshment_msg"></span>').html(swapHtml));

                    var $approveBtn = $('<button type="button" class="rl_swap_banner_approve">אשר החלפה ✓</button>');
                    $approveBtn.on('click', function () { handleBannerSwapDecision(sw.id, 'approve'); });

                    var $rejectBtn = $('<button type="button" class="rl_swap_banner_reject">דחה ✕</button>');
                    $rejectBtn.on('click', function () { handleBannerSwapDecision(sw.id, 'reject'); });

                    $bar.append($approveBtn).append($rejectBtn);
                    $tray.append($bar);
                    shownCount++;
                });

                // ב. תזכורות כיבוד שבועיות (מיום שני שבוע קודם) ל-2 מביאי הכיבוד ולאדמין
                $.each(alertsList, function (_, item) {
                    var dismissKey = 'rl_ref_ack_' + item.id + '_' + todayKey;
                    try {
                        if (window.localStorage && localStorage.getItem(dismissKey) === '1') {
                            return;
                        }
                    } catch (e) {}

                    var dateTxt = fmtHebDateShort(item.event_date);
                    var pairTxt = (item.runner1_name || '') + ' ו-' + (item.runner2_name || '');
                    var whenTxt = (item.days_until === 0) ? 'היום' : ((item.days_until === 1) ? 'מחר' : ('בעוד ' + item.days_until + ' ימים'));
                    var notesPart = item.notes ? (' (' + escHtml(item.notes) + ')') : '';
                    var htmlText = '';

                    if (item.is_assigned_to_me) {
                        htmlText = 'תזכורת כיבוד: את/ה משובץ/ת להבאת כיבוד ב-<strong>' + dateTxt + '</strong> (' + whenTxt + ') יחד עם <strong>' +
                                   escHtml(pairTxt) + '</strong>' + notesPart;
                    } else {
                        htmlText = 'תזכורת מנהל — מביאי הכיבוד ל-<strong>' + dateTxt + '</strong> (' + whenTxt + '): <strong>' +
                                   escHtml(pairTxt) + '</strong>' + notesPart;
                    }

                    var $bar = $('<div class="rl_refreshment_banner"></div>');
                    $bar.append('<span class="rl_refreshment_badge">🥐 כיבוד קבוצתי</span>');
                    $bar.append($('<span class="rl_refreshment_msg"></span>').html(htmlText));
                    $bar.append('<a class="rl_refreshment_link" href="refreshments.php">ללוח הכיבוד</a>');

                    var $close = $('<button type="button" class="rl_garmin_dismiss" title="הסתר להיום">✕</button>');
                    $close.on('click', function () {
                        try {
                            if (window.localStorage) localStorage.setItem(dismissKey, '1');
                        } catch (e) {}
                        $bar.slideUp(150, function () {
                            $bar.remove();
                            if (!$tray.children().length) {
                                $tray.hide();
                            }
                            window.syncTopBannersLayout();
                        });
                    });
                    $bar.append($close);

                    $tray.append($bar);
                    shownCount++;
                });

                if (shownCount > 0) {
                    $tray.show();
                } else {
                    $tray.hide();
                }
                window.syncTopBannersLayout();
            }
        });
    };

    $(function () {
        var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1) || 'runlog.php';
        if (page !== 'login.php' && page !== 'reset_password.php') {
            window.refreshRefreshmentAlertBanner();
            setTimeout(window.syncTopBannersLayout, 250);
        }
    });
})();
</script>
<?php } ?>

<script>
$(function() {
    var dupHome = document.getElementById('home_link');
    var sharedHome = document.getElementById('shared_home_link');
    if (dupHome && sharedHome && dupHome !== sharedHome) {
        dupHome.parentNode.removeChild(dupHome);
    }

    var nowLocal = new Date();
    var localBadge = ('0' + nowLocal.getDate()).slice(-2) + '/' + ('0' + (nowLocal.getMonth() + 1)).slice(-2);
    $('#add_today_date_badge').text(localBadge);

    var path = window.location.pathname;
    var page = path.substr(path.lastIndexOf('/') + 1);
    if (!page || page === '') {
        page = 'runlog.php';
    }

    var matched = false;
    $('.tabrow li').each(function() {
        if ($(this).children('a').attr('href') === page) {
            $(this).addClass('selected');
            matched = true;
        }
    });

    if (matched || <?php echo !empty($runner_id) ? 'true' : 'false'; ?>) {
        if (page !== 'login.php' && page !== 'reset_password.php') {
            $('#content').show();
        }
    }

    if (window.location.search.indexOf('addToday=1') !== -1 && $('#calendar').length) {
        if (window.history && window.history.replaceState) {
            var cleanUrl = window.location.pathname + window.location.search.replace(/[?&]addToday=1/, '').replace(/^&/, '?');
            window.history.replaceState({}, document.title, cleanUrl);
        }
        var attempts = 0;
        var waitTimer = setInterval(function() {
            attempts++;
            if ($('#calendar .fc-today').length) {
                clearInterval(waitTimer);
                setTimeout(triggerTodayOnCalendar, 80);
            } else if (attempts >= 50) {
                clearInterval(waitTimer);
            }
        }, 100);
    }

    function highlightTodayInFeed() {
        if (typeof Time === 'undefined' || !Time.jsDateToHebString) return;
        var todayHeb = $.trim(Time.jsDateToHebString(new Date()));
        $('#feed .day_header').each(function() {
            var $hdr = $(this);
            if ($hdr.hasClass('is_today_header')) return;
            if ($.trim($hdr.text()) === todayHeb) {
                $hdr.addClass('is_today_header');
                $hdr.prepend('<span class="today_pill_badge">היום</span>');
            }
        });
    }

    if ($('#feed').length && window.MutationObserver) {
        var feedObserver = new MutationObserver(highlightTodayInFeed);
        feedObserver.observe(document.getElementById('feed'), { childList: true });
    }
});
</script>
