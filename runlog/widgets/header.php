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
    $ts = strtotime(date('Y-m-d'));
    $start = (date('w', $ts) == 0) ? $ts : strtotime('last sunday', $ts);
    $start_date = date('Y-m-d', $start);
    $end_date = date('Y-m-d', strtotime('next saturday', $start));
    $runner_id = $memberAuthentication->getMemberId();
    $member_display_name = method_exists($memberAuthentication, 'getMemberName') ? $memberAuthentication->getMemberName() : '';

    $link = mysqli_connect("localhost", "u574399506_tlog", "LongMayURun20@#", "u574399506_tlog") or die("Could not connect");
    mysqli_set_charset($link, "utf8");
    mysqli_select_db($link, "u574399506_tlog") or die("Could not select database");

    $query_d = "SELECT (SUM(run_distance) + SUM(warmup_distance) + SUM(cooldown_distance)) as daily from tl_events where date(run_date) = '" . date('Y-m-d') . "'";
    $result_d = mysqli_query($link, $query_d) or die("Query failed");
    $row_d = mysqli_fetch_array($result_d, MYSQLI_ASSOC);
    if ($row_d['daily'] == "" or $row_d['daily'] == null) {
        $row_d['daily'] = 0;
    }

    $query_w = "SELECT (SUM(run_distance) + SUM(warmup_distance) + SUM(cooldown_distance)) as weekly from tl_events where date(run_date) >= '" . $start_date . "' and date(run_date) <= '" . $end_date . "'";
    $result_w = mysqli_query($link, $query_w) or die("Query failed");
    $row_w = mysqli_fetch_array($result_w, MYSQLI_ASSOC);
    if ($row_w['weekly'] == "" or $row_w['weekly'] == null) {
        $row_w['weekly'] = 0;
    }

    $query_bd = "SELECT member_name AS runner_name FROM tl_runners WHERE m_show_profile = true and DATE_FORMAT(birthday, '%d-%m') = DATE_FORMAT(CURDATE(), '%d-%m')";
    $result_bd = mysqli_query($link, $query_bd) or die("Query failed");
    $bd_names = array();
    while ($row_bd = mysqli_fetch_array($result_bd, MYSQLI_NUM)) {
        $bd_names[] = $row_bd[0];
    }
    $counter = count($bd_names);

    $row_r_w = array('runner_weekly' => 0);
    if (!empty($runner_id)) {
        $query_r_w = "SELECT (SUM(run_distance) + SUM(warmup_distance) + SUM(cooldown_distance)) as runner_weekly from tl_events where date(run_date) >= '" . $start_date . "' and date(run_date) <= '" . $end_date . "' and tl_events.runner_id = '" . $runner_id . "'";
        $result_r_w = mysqli_query($link, $query_r_w) or die("Query failed");
        $row_r_w = mysqli_fetch_array($result_r_w, MYSQLI_ASSOC);
        if ($row_r_w['runner_weekly'] == "" or $row_r_w['runner_weekly'] == null) {
            $row_r_w['runner_weekly'] = 0;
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
                    <li><a id="runlog" href="runlog.php">יומן ריצה</a></li>
                    <li><a id="fedd" href="feed.php">מה עשו החבר'ה</a></li>
                    <li><a id="shoes" href="shoes.php">הנעליים שלי</a></li>
                    <li><a id="courses" href="courses.php">המסלולים שלי</a></li>
                    <li><a id="statistics" href="statistics.php">סטטיסטיקה</a></li>
                    <li><a id="results" href="results.php">תוצאות</a></li>
                    <li><a id="admin" href="users.php">משתמשים</a></li>
                    <?php
                    $stravaId = $memberAuthentication->getStravaId();
                    if ($stravaId != null) { ?>
                        <li><a id="strava_tab" href="strava.php">Strava</a></li>
                    <?php } ?>
                    <?php if ($admin) { ?>
                        <li><a id="races_tab" href="races.php">מרוצים</a></li>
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

<script>
$(function() {
    var dupHome = document.getElementById('home_link');
    var sharedHome = document.getElementById('shared_home_link');
    if (dupHome && sharedHome && dupHome !== sharedHome) {
        dupHome.parentNode.removeChild(dupHome);
    }

    /* עדכון תאריך היום בכפתור לפי שעון הדפדפן המקומי */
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
        if (page !== 'login.php') {
            $('#content').show();
        }
    }

    /* פתיחה אוטומטית של חלון אימון להיום במעבר מלשונית אחרת */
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
});
    /* סימון אוטומטי של היום הנוכחי בראש הפיד (feed.php) */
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
</script>
