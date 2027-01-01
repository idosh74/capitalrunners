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
    $hdr_is_staff = ((int)$admin === 1 || (int)$coach === 1);

    $hdr_assigned_plan = null;
    $hdr_plan_type_badge = '';
    if ($runner_id > 0) {
        try {
            $chkAssignTbl = $hdrPdo->query("SHOW TABLES LIKE 'tl_runner_plan_assignments'");
            if ($chkAssignTbl && $chkAssignTbl->fetchColumn() !== false) {
                $stHdrPlan = $hdrPdo->prepare("
                    SELECT p.id, p.plan_name, p.plan_color, p.target_race_name, p.target_race_distance
                    FROM tl_runner_plan_assignments a
                    INNER JOIN tl_training_plans p ON p.id = a.plan_id
                    WHERE a.runner_id = :rid AND p.is_active = 1
                    LIMIT 1
                ");
                $stHdrPlan->execute(array(':rid' => $runner_id));
                $rowHdrPlan = $stHdrPlan->fetch(PDO::FETCH_ASSOC);
                if ($rowHdrPlan && !empty($rowHdrPlan['id'])) {
                    $hdr_assigned_plan = $rowHdrPlan;
                    $pDist = (float)$rowHdrPlan['target_race_distance'];
                    $tRaceNm = trim((string)$rowHdrPlan['target_race_name']);
                    if ($tRaceNm !== '' || $pDist > 0) {
                        if (abs($pDist - 42.195) < 0.35) {
                            $hdr_plan_type_badge = 'מרתון';
                        } elseif (abs($pDist - 21.097) < 0.35) {
                            $hdr_plan_type_badge = 'חצי מרתון';
                        } elseif ($pDist > 0) {
                            $hdr_plan_type_badge = rtrim(rtrim(number_format($pDist, 1, '.', ''), '0'), '.') . ' ק״מ';
                        }
                    }
                }
            }
        } catch (Throwable $ignoreHdrPlan) {
            $hdr_assigned_plan = null;
        }
    }
?>

<?php
    $hdr_rl_signed_tok = '';
    if (!empty($runner_id) && (int)$runner_id > 0) {
        $authHelperPath = dirname(__DIR__) . '/php/nutrition_auth_helper.php';
        if (file_exists($authHelperPath)) {
            require_once $authHelperPath;
            if (function_exists('nutIssueSignedRunnerToken')) {
                $hdr_rl_signed_tok = nutIssueSignedRunnerToken((int)$runner_id);
            }
        }
    }
?>
<?php if ($hdr_rl_signed_tok !== '') { ?>
<script type="text/javascript">
(function () {
    try {
        var tok = <?php echo json_encode($hdr_rl_signed_tok); ?>;
        document.cookie = "cpr_rl_auth=" + encodeURIComponent(tok) + "; path=/; max-age=1209600; SameSite=Lax";
        document.addEventListener("DOMContentLoaded", function () {
            var lo = document.getElementById("logout");
            if (lo) {
                lo.addEventListener("click", function () {
                    document.cookie = "cpr_rl_auth=; path=/; max-age=0; SameSite=Lax";
                });
            }
        });
    } catch (_e) {}
})();
</script>
<?php } ?>
<?php
    $hdr_current_page_file = isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME']) : 'dashboard.php';
?>
<link rel="apple-touch-icon" sizes="180x180" href="php/app_icon.php?size=180&v=1">
<link rel="apple-touch-icon-precomposed" sizes="180x180" href="php/app_icon.php?size=180&v=1">
<link rel="icon" type="image/png" sizes="192x192" href="php/app_icon.php?size=192&v=1">
<link rel="manifest" href="php/app_manifest.php?page=<?php echo urlencode($hdr_current_page_file); ?>&v=1">
<meta name="apple-mobile-web-app-title" content="רצי הבירה">
<meta name="application-name" content="רצי הבירה">
<meta name="theme-color" content="#2e1065">
<script type="text/javascript">
(function () {
    var head = document.head || document.getElementsByTagName('head')[0];
    if (!head) return;
    var pageName = <?php echo json_encode($hdr_current_page_file); ?>;
    var defs = [
        { tag: 'link', sel: 'link[rel="apple-touch-icon"]', attrs: { rel: 'apple-touch-icon', sizes: '180x180', href: 'php/app_icon.php?size=180&v=1' } },
        { tag: 'link', sel: 'link[rel="apple-touch-icon-precomposed"]', attrs: { rel: 'apple-touch-icon-precomposed', sizes: '180x180', href: 'php/app_icon.php?size=180&v=1' } },
        { tag: 'link', sel: 'link[rel="icon"][sizes="192x192"]', attrs: { rel: 'icon', type: 'image/png', sizes: '192x192', href: 'php/app_icon.php?size=192&v=1' } },
        { tag: 'link', sel: 'link[rel="manifest"]', attrs: { rel: 'manifest', href: 'php/app_manifest.php?page=' + encodeURIComponent(pageName) + '&v=1' } },
        { tag: 'meta', sel: 'meta[name="apple-mobile-web-app-title"]', attrs: { name: 'apple-mobile-web-app-title', content: 'רצי הבירה' } },
        { tag: 'meta', sel: 'meta[name="application-name"]', attrs: { name: 'application-name', content: 'רצי הבירה' } },
        { tag: 'meta', sel: 'meta[name="theme-color"]', attrs: { name: 'theme-color', content: '#2e1065' } }
    ];
    for (var i = 0; i < defs.length; i++) {
        var d = defs[i];
        var el = head.querySelector ? head.querySelector(d.sel) : null;
        if (!el) {
            el = document.createElement(d.tag);
            for (var k in d.attrs) {
                if (d.attrs.hasOwnProperty(k)) el.setAttribute(k, d.attrs[k]);
            }
            head.appendChild(el);
        }
    }
})();
</script>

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
                $('#mob_gauge_fill_daily').css('width', Math.min(100, Math.max(4, Math.round((dashboardMetrics.daily / 900) * 100))) + '%');
                $('#mob_gauge_fill_runner').css('width', Math.min(100, Math.max(6, Math.round((dashboardMetrics.runnerWeekly / 150) * 100))) + '%');
                $('#mob_gauge_fill_weekly').css('width', Math.min(100, Math.max(4, Math.round((dashboardMetrics.weekly / 5000) * 100))) + '%');
                if (dashboardChartsReady) {
                    drawChart();
                }
                if (typeof window.refreshHeaderKingPodium === 'function') {
                    window.refreshHeaderKingPodium(true);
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
<div id="header_metrics_bar" class="dashboard_metrics<?php echo ($hdr_current_page_file === 'dashboard.php') ? ' is-dashboard-page' : ''; ?>">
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

        <!-- כרטיס פודיום מלך השבוע לצד השעונים (ללא דריסה של כרטיס ימי ההולדת) -->
        <div class="rl_hdr_podium_card" id="rl_hdr_podium_card" aria-label="פודיום מלך השבוע בקילומטראז׳">
            <div class="rl_hp_top_row">
                <div class="rl_hp_title_wrap">
                    <span class="rl_hp_trophy">🏆</span>
                    <span id="rl_hp_title_txt" class="rl_hp_title">מלך השבוע</span>
                </div>
                <div class="rl_hp_controls" role="tablist">
                    <button type="button" id="rl_hp_prev_wk" class="rl_hp_arrow_btn" title="שבוע קודם">&rarr;</button>
                    <button type="button" class="rl_hp_tab active" data-hp-mode="cur">השבוע</button>
                    <button type="button" class="rl_hp_tab" data-hp-mode="prev">חולף</button>
                    <button type="button" class="rl_hp_tab" data-hp-mode="quarter">רבעון</button>
                    <button type="button" id="rl_hp_next_wk" class="rl_hp_arrow_btn" title="השבוע הבא" disabled>&larr;</button>
                </div>
            </div>
            <div id="rl_hp_sub_range" class="rl_hp_subtitle">טוען נתונים...</div>

            <div id="rl_hp_bars_stage" class="rl_hp_stage">
                <!-- מקום 2 (כסף) -->
                <div id="rl_hp_slot_2" class="rl_hp_slot is-empty">
                    <div id="rl_hp_km_2" class="rl_hp_km">—</div>
                    <div id="rl_hp_bar_2" class="rl_hp_bar rl_hp_bar_2" style="height:54px;"><span>2</span></div>
                    <div id="rl_hp_name_2" class="rl_hp_name">—</div>
                </div>
                <!-- מקום 1 (מלך השבוע + כתר) -->
                <div id="rl_hp_slot_1" class="rl_hp_slot is-empty">
                    <div class="rl_hp_crown" aria-hidden="true">👑</div>
                    <div id="rl_hp_km_1" class="rl_hp_km rl_hp_km_1">—</div>
                    <div id="rl_hp_bar_1" class="rl_hp_bar rl_hp_bar_1" style="height:78px;"><span>1</span></div>
                    <div id="rl_hp_name_1" class="rl_hp_name rl_hp_name_1">—</div>
                </div>
                <!-- מקום 3 (ארד) -->
                <div id="rl_hp_slot_3" class="rl_hp_slot is-empty">
                    <div id="rl_hp_km_3" class="rl_hp_km">—</div>
                    <div id="rl_hp_bar_3" class="rl_hp_bar rl_hp_bar_3" style="height:40px;"><span>3</span></div>
                    <div id="rl_hp_name_3" class="rl_hp_name">—</div>
                </div>
            </div>
            <div id="rl_hp_empty_note" class="rl_hp_empty_note" style="display:none;">טרם הוזנו ריצות בשבוע זה</div>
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
            <div style="display:inline-flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <button type="button" id="add_today_workout_btn" class="add_today_workout_btn" onclick="openTodayWorkoutDialog();">
                    <span class="add_today_plus">+</span>
                    <span>הוספת אימון להיום</span>
                    <span id="add_today_date_badge" class="add_today_date_badge"><?php echo date('d/m'); ?></span>
                </button>
                <?php if ($hdr_is_staff || $hdr_assigned_plan !== null) {
                    $hpColor = ($hdr_assigned_plan && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$hdr_assigned_plan['plan_color']))
                        ? $hdr_assigned_plan['plan_color']
                        : '#c084fc';
                    $hpHref = ($hdr_assigned_plan && !$hdr_is_staff)
                        ? ('training_plans.php?plan_id=' . (int)$hdr_assigned_plan['id'])
                        : 'training_plans.php';
                    $hpNameRaw = $hdr_assigned_plan ? trim((string)$hdr_assigned_plan['plan_name']) : '';
                    $hpNameShort = (mb_strlen($hpNameRaw, 'UTF-8') > 24)
                        ? (mb_substr($hpNameRaw, 0, 23, 'UTF-8') . '…')
                        : $hpNameRaw;
                    $hpTooltip = $hdr_assigned_plan
                        ? ('תוכנית משויכת: ' . $hpNameRaw
                            . ($hdr_plan_type_badge !== '' ? ' (' . $hdr_plan_type_badge . ')' : '')
                            . (!empty($hdr_assigned_plan['target_race_name']) ? ' • יעד: ' . $hdr_assigned_plan['target_race_name'] : ''))
                        : 'ניהול תוכניות אימון ושיוך מתאמנים';
                ?>
                <a href="<?php echo htmlspecialchars($hpHref, ENT_QUOTES, 'UTF-8'); ?>"
                   id="hdr_training_plans_btn"
                   title="<?php echo htmlspecialchars($hpTooltip, ENT_QUOTES, 'UTF-8'); ?>"
                   style="display:inline-flex; align-items:center; gap:6px; padding:5px 13px; border-radius:999px; background:rgba(255,255,255,0.15); border:1px solid rgba(216,180,254,0.52); color:#ffffff; font-family:'Rubik','Assistant',sans-serif; font-size:12.8px; font-weight:700; text-decoration:none; white-space:nowrap; max-width:100%; box-sizing:border-box;">
                    <span>📋</span>
                    <?php if ($hdr_assigned_plan !== null) { ?>
                        <span style="width:8px; height:8px; border-radius:50%; background:<?php echo htmlspecialchars($hpColor, ENT_QUOTES, 'UTF-8'); ?>; box-shadow:0 0 0 2px rgba(255,255,255,0.55); flex-shrink:0;"></span>
                        <span><?php echo $hdr_is_staff ? 'ניהול תוכניות:' : 'התוכנית שלי:'; ?> <strong style="color:#fde047; font-weight:800;"><?php echo htmlspecialchars($hpNameShort, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        <?php if ($hdr_plan_type_badge !== '') { ?>
                            <span style="padding:1px 7px; border-radius:999px; background:rgba(255,255,255,0.18); font-size:11px; font-weight:800; color:#f3e8ff;"><?php echo htmlspecialchars($hdr_plan_type_badge, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    <?php } else { ?>
                        <span>ניהול תוכניות אימון</span>
                    <?php } ?>
                </a>
                <?php } ?>
            </div>
            <?php } ?>
        </div>

        <div id="content" style="display:none;">
            <div class="user_top_controls">
                <?php if (!empty($member_display_name)) { ?>
                    <span class="logged_runner_name">שלום, <?php echo htmlspecialchars($member_display_name, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php } ?>
                <?php if (!empty($runner_id)) { ?>
                    <a id="rl_notif_bell_btn" class="rl_admin_top_pill" href="#comment-notifs" aria-haspopup="true" aria-expanded="false" title="התראות על תגובות לאימונים" onclick="if(window.toggleCommentNotifMenu){window.toggleCommentNotifMenu(event);} return false;">
                        <span id="rl_notif_bell_icon">🔕</span>
                        <span>התראות</span>
                        <span id="rl_notif_badge" style="display:none; padding:1px 6px; border-radius:999px; background:#ec4899; color:#ffffff; font-size:11px; font-weight:800; line-height:1.25;">0</span>
                    </a>
                <?php } ?>
                <?php if ($admin) { ?>
                    <a id="admin_system_tab" class="rl_admin_top_pill" href="#admin-menu" aria-haspopup="true" aria-expanded="false" onclick="if(window.toggleAdminSysMenu){window.toggleAdminSysMenu(event);} return false;">⚙️ ניהול מערכת ▾</a>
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
                    <li><a id="nutrition_tab" href="nutrition.php<?php echo ($hdr_rl_signed_tok !== '') ? ('?rl_auth=' . urlencode($hdr_rl_signed_tok)) : ''; ?>">תזונה וקלוריות</a></li>
                    <li><a id="results" href="results.php">תוצאות</a></li>
                    <?php if ($coach || $admin) { ?>
                        <li><a id="coach_radar_tab" href="coach_radar.php">מכ״ם מאמן</a></li>
                    <?php } ?>
                    <?php if (!$admin) { ?>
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
        <div class="rl_mob_gauge_track"><div id="mob_gauge_fill_daily" class="rl_mob_gauge_fill" style="width:<?php echo min(100, max(4, (int)round(((float)$row_d['daily'] / 900) * 100))); ?>%;"></div></div>
    </div>
    <div class="mobile_metric mobile_metric_primary">
        <span class="mobile_metric_label">הסיכום שלי השבוע</span>
        <strong id="dashboard_metric_runner_weekly"><?php echo number_format((float)$row_r_w['runner_weekly'], 1); ?></strong>
        <span class="mobile_metric_unit">ק״מ השבוע</span>
        <div class="rl_mob_gauge_track"><div id="mob_gauge_fill_runner" class="rl_mob_gauge_fill" style="width:<?php echo min(100, max(6, (int)round(((float)$row_r_w['runner_weekly'] / 150) * 100))); ?>%;"></div></div>
    </div>
    <div class="mobile_metric">
        <span class="mobile_metric_label">שבועי בקבוצה</span>
        <strong id="dashboard_metric_weekly"><?php echo number_format((float)$row_w['weekly'], 1); ?></strong>
        <span class="mobile_metric_unit">ק״מ</span>
        <div class="rl_mob_gauge_track"><div id="mob_gauge_fill_weekly" class="rl_mob_gauge_fill" style="width:<?php echo min(100, max(4, (int)round(((float)$row_w['weekly'] / 5000) * 100))); ?>%;"></div></div>
    </div>
</section>
<div id="rl_mobile_podium_slot" class="<?php echo ($hdr_current_page_file === 'dashboard.php') ? 'is-active-mobile-podium' : ''; ?>"></div>
<div id="rl_mobile_king_strip" class="rl_mobile_king_strip<?php echo ($hdr_current_page_file === 'dashboard.php') ? ' is-dashboard-page' : ''; ?>" style="display:none;" aria-label="מלך השבוע במובייל"></div>
<?php } ?>

<?php if (!empty($runner_id)) { ?>
<style>
/* כרטיס מלך השבוע בכותרת העליונה לצד השעונים (ללא דריסת ימי הולדת) */
.dashboard_metrics_inner {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: stretch !important;
    justify-content: center !important;
    gap: 14px !important;
    max-width: 1360px !important;
    margin: 0 auto !important;
}
.rl_hdr_podium_card {
    min-width: 294px;
    max-width: 332px;
    background: rgba(255, 255, 255, 0.055);
    border: 1px solid rgba(192, 132, 252, 0.28);
    border-radius: 18px;
    padding: 11px 14px 10px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-sizing: border-box;
    box-shadow: 0 10px 26px rgba(10, 4, 22, 0.28);
    backdrop-filter: blur(6px);
    direction: rtl;
    overflow: hidden;
}
.rl_hp_top_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 5px;
    width: 100%;
}
.rl_hp_title_wrap {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    white-space: nowrap;
    flex-shrink: 0;
}
.rl_hp_trophy {
    font-size: 13px;
    line-height: 1;
}
.rl_hp_title {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    color: #ffffff;
}
.rl_hp_controls {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    background: rgba(15, 7, 30, 0.48);
    padding: 2px;
    border-radius: 999px;
    border: 1px solid rgba(192, 132, 252, 0.2);
    max-width: 100%;
}
button.rl_hp_tab,
button.rl_hp_arrow_btn {
    min-width: 0 !important;
    width: auto !important;
    min-height: 0 !important;
    height: 22px !important;
    margin: 0 !important;
    border: none !important;
    box-shadow: none !important;
    background: transparent !important;
    color: #e9d5ff !important;
    font-family: "Assistant", sans-serif !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    padding: 0 6px !important;
    border-radius: 999px !important;
    cursor: pointer;
    line-height: 22px !important;
    white-space: nowrap;
    transition: all 0.14s ease;
}
button.rl_hp_tab:hover,
button.rl_hp_arrow_btn:hover:not(:disabled) {
    background: rgba(255, 255, 255, 0.14) !important;
    color: #ffffff !important;
}
button.rl_hp_tab.active {
    background: linear-gradient(135deg, #7c3aed 0%, #d91b82 100%) !important;
    color: #ffffff !important;
    font-weight: 800 !important;
}

/* כפתור "ניהול מערכת ▾" בשורה העליונה ליד שם המשתמש והתנתק + מניעת חריגת שורת הטאבים */
.user_top_controls {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    flex-wrap: wrap;
}
a.rl_admin_top_pill {
    display: inline-flex !important;
    align-items: center;
    gap: 5px;
    padding: 4px 13px !important;
    border-radius: 999px !important;
    background: rgba(168, 85, 247, 0.22) !important;
    border: 1px solid rgba(216, 180, 254, 0.45) !important;
    color: #f3e8ff !important;
    font-family: "Rubik", "Assistant", sans-serif !important;
    font-size: 12.5px !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    line-height: 1.4 !important;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}
a.rl_admin_top_pill:hover,
a.rl_admin_top_pill[aria-expanded="true"] {
    background: rgba(168, 85, 247, 0.38) !important;
    border-color: #e9d5ff !important;
    color: #ffffff !important;
}
a.rl_admin_top_pill.is-active-admin-page {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%) !important;
    border-color: rgba(255, 255, 255, 0.5) !important;
    color: #ffffff !important;
    box-shadow: 0 4px 14px rgba(217, 27, 130, 0.38);
}
@media screen and (min-width: 768px) {
    #header #header_graphics {
        max-width: 1200px !important;
    }
    #header #tabs {
        max-width: 100% !important;
        right: 14px !important;
        left: 14px !important;
        box-sizing: border-box !important;
    }
    #header #tabs ul.tabrow {
        max-width: 100% !important;
        box-sizing: border-box !important;
        flex-wrap: nowrap !important;
        justify-content: space-between !important;
        gap: 4px !important;
    }
    #header #tabs ul.tabrow li {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        padding: 0 5px !important;
    }
    #header #tabs ul.tabrow li a {
        padding: 0 2px !important;
        font-size: 13.8px !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }
}
@media screen and (min-width: 768px) and (max-width: 1080px) {
    #header #tabs ul.tabrow {
        gap: 3px !important;
    }
    #header #tabs ul.tabrow li {
        padding: 0 3px !important;
    }
    #header #tabs ul.tabrow li a {
        font-size: 12px !important;
    }
}

/* תפריט נפתח מאוחד לאדמין ("ניהול מערכת ▾") */
#rl_admin_sys_popover {
    position: absolute;
    z-index: 99999;
    min-width: 215px;
    background: #1a0b2e;
    border: 1px solid rgba(192, 132, 252, 0.4);
    border-radius: 16px;
    padding: 7px;
    box-shadow: 0 16px 38px rgba(10, 4, 24, 0.52);
    direction: rtl;
    text-align: right;
    display: none;
}
#rl_admin_sys_popover.is-open {
    display: block;
}
.rl_adm_pop_item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 11px;
    color: #f3e8ff !important;
    text-decoration: none !important;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    transition: background 0.13s ease, color 0.13s ease;
}
.rl_adm_pop_item:hover {
    background: rgba(168, 85, 247, 0.24);
    color: #ffffff !important;
}
.rl_adm_pop_item.is-active {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(217, 27, 130, 0.3);
}
.rl_adm_pop_sep {
    height: 1px;
    background: rgba(192, 132, 252, 0.2);
    margin: 5px 6px;
}

.rl_hp_arrow_btn:disabled {
    opacity: 0.28;
    cursor: default;
}
.rl_hp_subtitle {
    font-family: "Assistant", sans-serif;
    font-size: 11px;
    font-weight: 600;
    color: #d8b4fe;
    text-align: center;
    margin: 3px 0 4px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.rl_hp_stage {
    display: flex;
    align-items: flex-end;
    justify-content: center;
    gap: 8px;
    min-height: 132px;
    padding-top: 4px;
}
.rl_hp_slot {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    transition: opacity 0.2s ease;
}
.rl_hp_slot.is-empty {
    visibility: hidden;
}
.rl_hp_crown {
    font-size: 15px;
    line-height: 1;
    margin-bottom: 2px;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.35));
}
.rl_hp_km {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 11.5px;
    font-weight: 800;
    color: #e2e8f0;
    direction: ltr;
    margin-bottom: 3px;
    white-space: nowrap;
}
.rl_hp_km_1 {
    font-size: 13px;
    color: #fde047;
}
.rl_hp_bar {
    width: 100%;
    max-width: 66px;
    border-radius: 10px 10px 4px 4px;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding-top: 5px;
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 900;
    transition: height 0.35s ease;
}
.rl_hp_bar_1 {
    background: linear-gradient(180deg, #f97316 0%, #d91b82 100%);
    color: #ffffff;
    box-shadow: 0 6px 16px rgba(217, 27, 130, 0.4);
}
.rl_hp_bar_2 {
    background: linear-gradient(180deg, #e2e8f0 0%, #94a3b8 100%);
    color: #1e293b;
}
.rl_hp_bar_3 {
    background: linear-gradient(180deg, #b45309 0%, #78350f 100%);
    color: #fef3c7;
}
.rl_hp_name {
    margin-top: 4px;
    font-family: "Assistant", sans-serif;
    font-size: 12px;
    font-weight: 700;
    color: #f3e8ff;
    max-width: 82px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-align: center;
}
.rl_hp_name_1 {
    font-weight: 800;
    color: #ffffff;
}
.rl_hp_empty_note {
    font-family: "Assistant", sans-serif;
    font-size: 12px;
    font-weight: 700;
    color: #c4b5fd;
    text-align: center;
    padding: 36px 6px;
}
.rl_mobile_king_strip {
    display: none;
}
#rl_mobile_podium_slot {
    display: none;
}
@media screen and (max-width: 767px) {
    .dashboard_metrics_inner > .rl_hdr_podium_card {
        display: none !important;
    }
    #rl_mobile_podium_slot.is-active-mobile-podium {
        display: block;
        width: 94%;
        margin: 8px auto 4px;
        box-sizing: border-box;
    }
    #rl_mobile_podium_slot .rl_hdr_podium_card {
        display: flex !important;
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;
        background: linear-gradient(145deg, #1a0b2e 0%, #351561 60%, #4c1d95 100%) !important;
        border: 1.5px solid rgba(216, 180, 254, 0.45) !important;
        border-radius: 18px !important;
        padding: 12px 14px 11px !important;
        box-shadow: 0 10px 24px rgba(46, 16, 101, 0.22) !important;
    }
    #rl_mobile_podium_slot .rl_hp_stage {
        min-height: 118px;
        gap: 12px;
    }
    #rl_mobile_podium_slot .rl_hp_bar {
        max-width: 76px;
    }
    #rl_mobile_podium_slot .rl_hp_name {
        max-width: 96px;
        font-size: 12.5px;
    }
    .rl_mobile_king_strip {
        width: 94%;
        margin: 6px auto 2px;
        padding: 7px 12px;
        border-radius: 12px;
        background: linear-gradient(135deg, #261044 0%, #4c1d95 100%);
        color: #ffffff;
        font-family: "Assistant", sans-serif;
        font-size: 12.5px;
        font-weight: 700;
        text-align: center;
        box-sizing: border-box;
        box-shadow: 0 4px 12px rgba(76, 29, 149, 0.18);
    }
    .rl_mobile_king_strip.is-dashboard-page {
        display: none !important;
    }
    .rl_mobile_king_strip strong {
        color: #fde047;
    }
    /* הוספת פס התקדמות חזותי בכרטיסי המדדים העליונים במובייל (במקום השעונים של הדסקטופ) */
    .mobile_metric {
        position: relative;
        overflow: hidden;
    }
    .rl_mob_gauge_track {
        width: 82%;
        height: 5px;
        border-radius: 999px;
        background: #ede9fe;
        margin-top: 5px;
        overflow: hidden;
    }
    .rl_mob_gauge_fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #7c3aed, #d91b82);
        transition: width 0.35s ease;
    }
}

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

<!-- מיכל אב מאוחד לבאנרים העליונים (Garmin + תגובות לאימונים + כיבוד קבוצתי + הצעה להוספה למסך הבית בנייד) -->
<div id="rl_top_banners_stack">
    <div id="comment_notif_tray" class="rl_garmin_tray" style="display:none;" aria-live="polite"></div>
    <div id="garmin_pending_tray" class="rl_garmin_tray" style="display:none;" aria-live="polite"></div>
    <div id="refreshment_alert_tray" class="rl_refreshment_tray" style="display:none;" role="status" aria-live="polite"></div>
    <div id="a2hs_install_tray" class="rl_garmin_tray" style="display:none;" role="region" aria-label="הוספת היומן למסך הבית"></div>
</div>

<script>
window.syncTopBannersLayout = function () {
    var $stack = $('#rl_top_banners_stack');
    if (!$stack.length) return;

    var hasComments = $('#comment_notif_tray').children().length > 0 && $('#comment_notif_tray').css('display') !== 'none';
    var hasGarmin = $('#garmin_pending_tray').children().length > 0 && $('#garmin_pending_tray').css('display') !== 'none';
    var hasRefresh = $('#refreshment_alert_tray').children().length > 0 && $('#refreshment_alert_tray').css('display') !== 'none';
    var hasA2hs = $('#a2hs_install_tray').children().length > 0 && $('#a2hs_install_tray').css('display') !== 'none';
    var anyVisible = (hasComments || hasGarmin || hasRefresh || hasA2hs);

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
                    if (typeof Calendar !== 'undefined' && typeof Calendar.openGarminPendingDialog === 'function' && $('#run_types option').length > 0) {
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
                if (garminItems.length) {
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
                    var watchBrand = isGarmin ? 'GARMIN' : 'APPLE WATCH';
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
                    $tray.append($pill);
                });

                if (updateMergeActions) updateMergeActions();
                $tray.show();
                window.syncTopBannersLayout();

                if (!autoApproveHandled && $('#create_update_event_dialog').length) {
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

// 3. פודיום מלך השבוע בכותרת העליונה לצד השעונים
(function () {
    var hpCache = null;
    var hpMode = 'cur'; // 'cur' | 'prev' | 'week_idx' | 'quarter'
    var hpWeekIdx = 0;

    function fmtKmShort(val) {
        var n = Number(val) || 0;
        return (n % 1 === 0 ? n.toFixed(0) : n.toFixed(1)) + ' ק״מ';
    }

    function renderHeaderPodium() {
        if (!hpCache) return;
        var weeks = hpCache.weeks_history || [];
        var leaders = [];
        var subTxt = '';
        var titleTxt = 'מלך השבוע';

        $('.rl_hp_tab').removeClass('active');
        if (hpMode === 'quarter') {
            $('.rl_hp_tab[data-hp-mode="quarter"]').addClass('active');
            titleTxt = 'מלך הרבעון';
            var qp = hpCache.quarter_podium || (hpCache.podium && hpCache.podium.quarter) || {};
            leaders = qp.leaders || [];
            subTxt = '90 ימים אחרונים';
            $('#rl_hp_prev_wk, #rl_hp_next_wk').prop('disabled', true);
        } else {
            if (hpWeekIdx === 0) $('.rl_hp_tab[data-hp-mode="cur"]').addClass('active');
            else if (hpWeekIdx === 1) $('.rl_hp_tab[data-hp-mode="prev"]').addClass('active');

            if (weeks.length && weeks[hpWeekIdx]) {
                var w = weeks[hpWeekIdx];
                leaders = w.leaders || [];
                subTxt = w.short_label + ' • ' + w.dates_short;
            } else if (hpCache.podium) {
                var pk = hpWeekIdx === 0 ? 'current_week' : 'previous_week';
                var po = hpCache.podium[pk] || {};
                leaders = po.leaders || [];
                subTxt = po.range_text || '';
            }
            $('#rl_hp_next_wk').prop('disabled', hpWeekIdx <= 0);
            $('#rl_hp_prev_wk').prop('disabled', !weeks.length || hpWeekIdx >= weeks.length - 1);
        }

        $('#rl_hp_title_txt').text(titleTxt);
        $('#rl_hp_sub_range').text(subTxt);

        if (!leaders.length) {
            $('#rl_hp_bars_stage').hide();
            $('#rl_hp_empty_note').show();
            return;
        }
        $('#rl_hp_empty_note').hide();
        $('#rl_hp_bars_stage').show();

        var topKm = Math.max(1, Number(leaders[0].km) || 1);
        var maxBarH = 78;

        $.each([1, 2, 3], function (_, rank) {
            var $slot = $('#rl_hp_slot_' + rank);
            var r = leaders[rank - 1];
            if (!r) {
                $slot.addClass('is-empty');
                return;
            }
            $slot.removeClass('is-empty');
            var kmNum = Number(r.km) || 0;
            $('#rl_hp_km_' + rank).text(fmtKmShort(kmNum));
            $('#rl_hp_name_' + rank).text(r.name || '').attr('title', (r.name || '') + ' • ' + fmtKmShort(kmNum));

            var h = (rank === 1) ? maxBarH : Math.round(maxBarH * Math.max(0.46, Math.min(0.86, kmNum / topKm)));
            $('#rl_hp_bar_' + rank).css('height', h + 'px');
        });

        // עדכון פס מובייל קומפקטי
        var $mob = $('#rl_mobile_king_strip');
        if ($mob.length && window.matchMedia && window.matchMedia('(max-width: 767px)').matches) {
            var parts = [];
            var medals = ['👑', '🥈', '🥉'];
            for (var i = 0; i < Math.min(3, leaders.length); i++) {
                parts.push(medals[i] + ' <strong>' + $('<div>').text(leaders[i].name).html() + '</strong> (' + fmtKmShort(leaders[i].km) + ')');
            }
            if (parts.length) {
                $mob.html('מלך השבוע: ' + parts.join(' • ')).show();
            }
        }
    }

    window.refreshHeaderKingPodium = function (bypassCache) {
        if (!$('#rl_hdr_podium_card').length) return;
        var apiUrl = 'php/public_club_stats_api.php' + (bypassCache ? '?nocache=1' : '');
        $.ajax({
            url: apiUrl,
            dataType: 'json',
            cache: !bypassCache,
            success: function (res) {
                if (!res || !res.status || Number(res.status.ecode) !== 0 || !res.data) return;
                var firstLoad = (hpCache === null);
                hpCache = res.data;
                if (firstLoad) {
                    hpWeekIdx = (typeof res.data.default_week_offset === 'number') ? res.data.default_week_offset : 0;
                    hpMode = 'cur';
                }
                renderHeaderPodium();
            }
        });
    };

    $(function () {
        if (!$('#rl_hdr_podium_card').length) return;
        $('.rl_hp_tab').on('click', function () {
            var m = $(this).attr('data-hp-mode');
            if (m === 'quarter') {
                hpMode = 'quarter';
            } else if (m === 'prev') {
                hpMode = 'cur';
                hpWeekIdx = 1;
            } else {
                hpMode = 'cur';
                hpWeekIdx = 0;
            }
            renderHeaderPodium();
        });
        $('#rl_hp_prev_wk').on('click', function () {
            var weeks = (hpCache && hpCache.weeks_history) ? hpCache.weeks_history : [];
            hpMode = 'cur';
            if (hpWeekIdx < weeks.length - 1) {
                hpWeekIdx++;
                renderHeaderPodium();
            }
        });
        $('#rl_hp_next_wk').on('click', function () {
            hpMode = 'cur';
            if (hpWeekIdx > 0) {
                hpWeekIdx--;
                renderHeaderPodium();
            }
        });

        var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1) || 'runlog.php';
        function syncMobilePodiumPlacement() {
            if (page !== 'dashboard.php') return;
            var $card = $('#rl_hdr_podium_card');
            var $mobSlot = $('#rl_mobile_podium_slot');
            var $deskWrap = $('#header_metrics_bar .dashboard_metrics_inner');
            if (!$card.length || !$mobSlot.length || !$deskWrap.length) return;
            var isMob = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
            if (isMob) {
                if (!$card.parent().is($mobSlot)) {
                    $mobSlot.append($card);
                }
            } else {
                if (!$card.parent().is($deskWrap)) {
                    $deskWrap.append($card);
                }
            }
        }
        syncMobilePodiumPlacement();
        $(window).on('resize', syncMobilePodiumPlacement);

        if (page !== 'login.php' && page !== 'reset_password.php') {
            window.refreshHeaderKingPodium(false);
        }
    });
})();
</script>
<?php } ?>

<?php if ($admin) { ?>
<div id="rl_admin_sys_popover" role="menu" aria-label="תפריט ניהול מערכת">
    <a class="rl_adm_pop_item" data-adm-href="articles_admin.php" href="articles_admin.php" role="menuitem">
        <span>📚 ניהול מאמרים ומגזין</span>
    </a>
    <a class="rl_adm_pop_item" data-adm-href="gallery_admin.php" href="gallery_admin.php" role="menuitem">
        <span>📸 ניהול גלריה ואלבומים</span>
    </a>
    <a class="rl_adm_pop_item" data-adm-href="training_plans.php" href="training_plans.php" role="menuitem">
        <span>📋 תוכניות אימון קבוצתיות</span>
    </a>
    <a class="rl_adm_pop_item" data-adm-href="races.php" href="races.php" role="menuitem">
        <span>🏁 ניהול מרוצים</span>
    </a>
    <a class="rl_adm_pop_item" data-adm-href="users.php" href="users.php" role="menuitem">
        <span>👥 ניהול משתמשים</span>
    </a>
    <a class="rl_adm_pop_item" href="#admin-notifs" role="menuitem" onclick="if(window.openAdminNotifsModal){window.openAdminNotifsModal(event);} return false;">
        <span>🔔 ניהול התראות למשתמשים</span>
    </a>
    <a class="rl_adm_pop_item" data-adm-href="security_dashboard.php" href="security_dashboard.php" role="menuitem">
        <span>🛡️ דשבורד אבטחה</span>
    </a>
    <div class="rl_adm_pop_sep"></div>
    <a class="rl_adm_pop_item" data-adm-href="user_settings.php" href="user_settings.php" role="menuitem">
        <span>⚙️ הגדרות משתמש אישיות</span>
    </a>
</div>
<script>
(function () {
    function positionAdminPopover() {
        var $btn = $('#admin_system_tab');
        var $pop = $('#rl_admin_sys_popover');
        if (!$btn.length || !$pop.length) return;
        var off = $btn.offset();
        var btnH = $btn.outerHeight() || 36;
        var popW = $pop.outerWidth() || 220;
        var winW = $(window).width();
        var leftPos = Math.round(off.left);
        if (leftPos + popW > winW - 10) {
            leftPos = Math.max(10, winW - popW - 10);
        }
        if (leftPos < 10) leftPos = 10;
        $pop.css({
            top: Math.round(off.top + btnH + 6) + 'px',
            left: leftPos + 'px'
        });
    }

    window.toggleAdminSysMenu = function (ev) {
        if (ev) {
            if (ev.preventDefault) ev.preventDefault();
            if (ev.stopPropagation) ev.stopPropagation();
        }
        var $pop = $('#rl_admin_sys_popover');
        var $btn = $('#admin_system_tab');
        if (!$pop.length) return;
        if ($pop.parent()[0] !== document.body) {
            $('body').append($pop);
        }
        var willOpen = !$pop.hasClass('is-open');
        if (willOpen) {
            $pop.addClass('is-open');
            positionAdminPopover();
            $btn.attr('aria-expanded', 'true');
        } else {
            $pop.removeClass('is-open');
            $btn.attr('aria-expanded', 'false');
        }
    };

    $(document).on('click', function (e) {
        if (!$(e.target).closest('#rl_admin_sys_popover, #admin_system_tab').length) {
            $('#rl_admin_sys_popover').removeClass('is-open');
            $('#admin_system_tab').attr('aria-expanded', 'false');
        }
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            $('#rl_admin_sys_popover').removeClass('is-open');
            $('#admin_system_tab').attr('aria-expanded', 'false');
        }
    });
    $(window).on('resize', function () {
        if ($('#rl_admin_sys_popover').hasClass('is-open')) {
            positionAdminPopover();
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
    var adminSubPages = {
        'articles_admin.php': 'מאמרים',
        'gallery_admin.php': 'גלריה',
        'races.php': 'מרוצים',
        'users.php': 'משתמשים',
        'security_dashboard.php': 'אבטחה',
        'user_settings.php': 'הגדרות'
    };
    $('.tabrow li').each(function() {
        if (String($(this).children('a').attr('href') || '').split('?')[0] === page) {
            $(this).addClass('selected');
            matched = true;
        }
    });
    if (!matched && $('#admin_system_tab').length && adminSubPages.hasOwnProperty(page)) {
        $('#admin_system_tab').addClass('is-active-admin-page').text('⚙️ ניהול מערכת • ' + adminSubPages[page] + ' ▾');
        matched = true;
    }
    $('#rl_admin_sys_popover .rl_adm_pop_item').each(function () {
        if ($(this).attr('data-adm-href') === page) {
            $(this).addClass('is-active');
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

<?php if (!empty($runner_id)) { ?>
<style>
#rl_notif_popover {
    position: absolute;
    z-index: 100000;
    width: 365px;
    max-width: calc(100vw - 20px);
    background: #ffffff;
    color: #1e1035;
    border: 1.5px solid #d8b4fe;
    border-radius: 18px;
    box-shadow: 0 20px 50px rgba(26, 11, 46, 0.35);
    direction: rtl;
    text-align: right;
    font-family: "Assistant", sans-serif;
    overflow: hidden;
    display: none;
}
#rl_notif_popover.is-open {
    display: block;
}
button.rl_np_pill_btn {
    min-width: 0 !important;
    width: auto !important;
    min-height: 0 !important;
    height: auto !important;
    margin: 0 !important;
    box-shadow: none !important;
    padding: 3px 10px !important;
    border-radius: 999px !important;
    border: 1px solid #d8b4fe !important;
    background: #ffffff !important;
    color: #4c1d95 !important;
    font-family: "Assistant", sans-serif !important;
    font-size: 11.5px !important;
    font-weight: 800 !important;
    line-height: 1.35 !important;
    cursor: pointer;
    transition: all 0.14s ease;
}
button.rl_np_pill_btn:hover {
    background: #f3e8ff !important;
    border-color: #9333ea !important;
}
button.rl_np_pill_btn.is-header-btn {
    border-color: rgba(255, 255, 255, 0.42) !important;
    background: rgba(255, 255, 255, 0.16) !important;
    color: #ffffff !important;
}
button.rl_np_pill_btn.is-header-btn:hover {
    background: rgba(255, 255, 255, 0.28) !important;
}
button.rl_np_pill_btn.is-unmute {
    border-color: transparent !important;
    background: #be185d !important;
    color: #ffffff !important;
}
.rl_comment_top_banner {
    background: linear-gradient(135deg, #2e1065 0%, #6d28d9 52%, #0284c7 100%) !important;
    border: 1px solid rgba(125, 211, 252, 0.55) !important;
    cursor: pointer;
}
</style>

<div id="rl_notif_popover" role="dialog" aria-label="הגדרות והתראות תגובות לאימונים">
    <div style="background:linear-gradient(135deg,#2e1065 0%,#6d28d9 58%,#d91b82 100%); color:#ffffff; padding:12px 15px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
        <strong style="font-family:'Rubik',sans-serif; font-size:14.5px; font-weight:800;">🔔 התראות תגובות לאימונים</strong>
        <div style="display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap;">
            <?php if ($admin) { ?>
                <a id="rl_np_open_adm_btn" href="#admin-notifs" class="rl_np_pill_btn is-header-btn" style="display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:999px; border:1px solid rgba(255,255,255,0.45); background:rgba(255,255,255,0.18); color:#ffffff; font-size:11.5px; font-weight:800; text-decoration:none; line-height:1.35;" onclick="if(window.openAdminNotifsModal){window.openAdminNotifsModal(event);} return false;">🔔 ניהול התראות למשתמשים</a>
            <?php } ?>
            <button type="button" id="rl_np_mark_all_btn" class="rl_np_pill_btn is-header-btn" style="display:none;" onclick="window.markAllCommentNotifsRead();">סמן הכל כנקרא ✓</button>
        </div>
    </div>

    <div style="padding:11px 14px; background:#faf5ff; border-bottom:1px solid #ede9fe; font-size:13px;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:6px; margin-bottom:7px;">
            <label style="display:inline-flex; align-items:center; gap:7px; font-weight:800; color:#2e1065; cursor:pointer;">
                <input type="checkbox" id="rl_np_master" onchange="window.onToggleMasterNotifPref(this);">
                <span>הפעל התראות על תגובות חדשות</span>
            </label>
            <span id="rl_np_status_pill" style="font-size:11px; font-weight:800; padding:1px 8px; border-radius:999px; background:#e2e8f0; color:#475569;">כבוי</span>
        </div>

        <div id="rl_np_channels_box" style="display:flex; flex-direction:column; gap:6px; padding-right:4px; margin-bottom:8px;">
            <label style="display:inline-flex; align-items:center; gap:7px; font-weight:700; color:#334155; cursor:pointer;">
                <input type="checkbox" id="rl_np_inapp" onchange="window.onToggleInAppNotifPref(this);">
                <span>🖥️ התראה בראש העמוד באתר (באנר ופעמון)</span>
            </label>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                <label style="display:inline-flex; align-items:center; gap:7px; font-weight:700; color:#334155; cursor:pointer;">
                    <input type="checkbox" id="rl_np_push" onchange="window.onToggleMobilePushPref(this);">
                    <span>📱 התראת Push לטלפון / למחשב</span>
                </label>
                <button type="button" id="rl_np_test_btn" class="rl_np_pill_btn" style="display:none;" onclick="window.sendTestPushNotif();">בדיקת Push</button>
            </div>
            <label style="display:inline-flex; align-items:center; gap:7px; font-weight:700; color:#5b21b6; cursor:pointer; padding-top:4px; border-top:1px dotted #e9d5ff;">
                <input type="checkbox" id="rl_np_coach_only" onchange="window.onToggleCoachOnlyNotifPref(this);">
                <span>📋 התראות על הערות מהמאמן בלבד</span>
            </label>
        </div>

        <div id="rl_np_mute_bar" style="display:none; align-items:center; gap:5px; flex-wrap:wrap; padding-top:7px; border-top:1px dashed #d8b4fe;">
            <span style="font-size:11.5px; font-weight:800; color:#475569;">🔕 השתק זמנית:</span>
            <button type="button" class="rl_np_pill_btn" onclick="window.setCommentNotifMute('1h');">שעה</button>
            <button type="button" class="rl_np_pill_btn" onclick="window.setCommentNotifMute('1w');">שבוע</button>
            <button type="button" class="rl_np_pill_btn" onclick="window.setCommentNotifMute('1m');">חודש</button>
            <button type="button" id="rl_np_unmute_btn" class="rl_np_pill_btn is-unmute" style="display:none;" onclick="window.setCommentNotifMute('off');">בטל השתקה</button>
        </div>
        <div id="rl_np_mute_detail" style="display:none; margin-top:5px; font-size:11.5px; font-weight:800; color:#be185d;"></div>
    </div>

    <div id="rl_notif_list_box" style="max-height:285px; overflow-y:auto; padding:9px 11px; display:flex; flex-direction:column; gap:6px;"></div>
</div>

<script>
(function () {
    var notifState = {
        vapidKey: 'BHzKrfUAQbVZRxZLS69EF3IvlZhKLh_BTTo6eNOJ6-_F_oZXGcHe4cQzs0ekhOnVSMY92jUvmtUTiV2XMI5DhZw',
        prefs: { master_enabled: 0, in_app_enabled: 0, push_enabled: 0, coach_only: 0, is_muted_now: false, muted_label: '' },
        items: []
    };

    function urlB64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - base64String.length % 4) % 4);
        var base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
        var rawData = window.atob(base64);
        var outputArray = new Uint8Array(rawData.length);
        for (var i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function escN(s) {
        return $('<div>').text(String(s || '')).html();
    }

    function positionNotifPopover() {
        var $btn = $('#rl_notif_bell_btn');
        var $pop = $('#rl_notif_popover');
        if (!$btn.length || !$pop.length) return;
        var off = $btn.offset();
        var btnH = $btn.outerHeight() || 34;
        var popW = $pop.outerWidth() || 360;
        var winW = $(window).width();
        var leftPos = Math.round(off.left);
        if (leftPos + popW > winW - 10) {
            leftPos = Math.max(10, winW - popW - 10);
        }
        if (leftPos < 10) leftPos = 10;
        $pop.css({
            top: Math.round(off.top + btnH + 6) + 'px',
            left: leftPos + 'px'
        });
    }

    function renderNotifUI() {
        var p = notifState.prefs || { master_enabled: 0, in_app_enabled: 0, push_enabled: 0, coach_only: 0, is_muted_now: false, muted_label: '' };
        var masterOn  = (Number(p.master_enabled) === 1 && (Number(p.in_app_enabled) === 1 || Number(p.push_enabled) === 1));
        var coachOnly = (Number(p.coach_only) === 1);
        var isMuted   = !!p.is_muted_now;
        var isActive  = (masterOn && !isMuted);

        $('#rl_np_master').prop('checked', masterOn);
        $('#rl_np_inapp').prop('checked', masterOn && Number(p.in_app_enabled) === 1);
        $('#rl_np_push').prop('checked', masterOn && Number(p.push_enabled) === 1);
        $('#rl_np_coach_only').prop('checked', coachOnly);

        $('#rl_np_channels_box').css('opacity', masterOn ? 1 : 0.65);
        $('#rl_np_test_btn').toggle(masterOn && Number(p.push_enabled) === 1);
        $('#rl_np_mute_bar').css('display', masterOn ? 'flex' : 'none');
        $('#rl_np_unmute_btn').toggle(masterOn && isMuted);

        if (!masterOn) {
            $('#rl_np_status_pill').text('כבוי').css({ background: '#e2e8f0', color: '#475569' });
            $('#rl_np_mute_detail').hide().text('');
            $('#rl_notif_bell_icon').text('🔕');
        } else if (isMuted) {
            $('#rl_np_status_pill').text('מושתק').css({ background: '#fce7f3', color: '#be185d' });
            $('#rl_np_mute_detail').text('⏳ ' + (p.muted_label || 'מושתק זמנית')).show();
            $('#rl_notif_bell_icon').text('🔕');
        } else {
            $('#rl_np_status_pill').text(coachOnly ? 'מאמן בלבד ✓' : 'פעיל ✓').css({ background: '#dcfce7', color: '#166534' });
            $('#rl_np_mute_detail').hide().text('');
            $('#rl_notif_bell_icon').text('🔔');
        }

        var unread = $.grep(notifState.items, function (it) { return !it.is_read; });
        var showInApp = (isActive && Number(p.in_app_enabled) === 1);

        if (showInApp && unread.length > 0) {
            $('#rl_notif_badge').text(unread.length).show();
            $('#rl_np_mark_all_btn').show();
        } else {
            $('#rl_notif_badge').hide();
            $('#rl_np_mark_all_btn').toggle(masterOn && unread.length > 0);
        }

        // א. באנר התראה בראש העמוד (מוצג אך ורק אם המשתמש הדליק התראות + באנר באתר ואינו בהשתקה)
        var $tray = $('#comment_notif_tray').empty();
        if (showInApp) {
            var bannerItems = $.grep(unread, function (it) { return !it.banner_dismissed; }).slice(0, 2);
            $.each(bannerItems, function (_, it) {
                var badgeLbl = it.is_coach_comment ? '📋 תגובת מאמן' : '💬 תגובה לאימון';
                var msgHtml = '<strong>' + escN(it.commenter_name) + '</strong> הגיב/ה על <strong>' + escN(it.workout_label) + '</strong>: "' + escN(it.comment_preview) + '"';

                var $bar = $('<div class="rl_refreshment_banner rl_comment_top_banner"></div>');
                $bar.append($('<span class="rl_refreshment_badge"></span>').text(badgeLbl));
                $bar.append($('<span class="rl_refreshment_msg"></span>').html(msgHtml));

                var $openLink = $('<a class="rl_refreshment_link">לצפייה בתגובה</a>').attr('href', it.url);
                $openLink.on('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $.post('php/notifications_api.php', { action: 'mark_read', notification_id: it.id }).always(function () {
                        window.location.href = it.url;
                    });
                });
                $bar.append($openLink);

                var $close = $('<button type="button" class="rl_garmin_dismiss" title="הסתר באנר זה">✕</button>');
                $close.on('click', function (e) {
                    e.stopPropagation();
                    $.post('php/notifications_api.php', { action: 'mark_read', notification_id: it.id, dismiss_banner_only: 1 }, function () {
                        window.pollCommentNotifications();
                    });
                });
                $bar.append($close);

                $bar.on('click', function () {
                    $.post('php/notifications_api.php', { action: 'mark_read', notification_id: it.id }).always(function () {
                        window.location.href = it.url;
                    });
                });
                $tray.append($bar);
            });
        }
        if ($tray.children().length > 0) {
            $tray.show();
        } else {
            $tray.hide();
        }
        if (typeof window.syncTopBannersLayout === 'function') {
            window.syncTopBannersLayout();
        }

        // ב. תוכן רשימת ההתראות בתפריט הפעמון
        var $list = $('#rl_notif_list_box').empty();
        if (!masterOn) {
            $list.html(
                '<div style="padding:16px 10px; text-align:center; color:#475569; font-size:13px; line-height:1.5;">' +
                    '<div style="font-size:22px; margin-bottom:4px;">🔕</div>' +
                    '<strong>ההתראות כבויות כברירת מחדל.</strong><br>' +
                    'סמן למעלה את הפלטפורמה המועדפת עליך (בראש העמוד באתר או התראת Push לנייד) כדי להתחיל לקבל עדכון כשמגיבים לך על אימון.' +
                '</div>'
            );
            return;
        }

        if (!notifState.items.length) {
            var emptyModeTxt = coachOnly
                ? 'ההתראות מופעלות (הערות מאמן בלבד) ✓<br>הערות חדשות מהמאמן על האימונים שלך יופיעו כאן.'
                : 'ההתראות מופעלות ✓<br>תגובות חדשות שייכתבו מעכשיו על האימונים שלך יופיעו כאן.';
            $list.html(
                '<div style="padding:16px 10px; text-align:center; color:#64748b; font-size:13px; font-weight:700;">' +
                    emptyModeTxt +
                '</div>'
            );
            return;
        }

        $.each(notifState.items, function (_, it) {
            var bg = it.is_read ? '#ffffff' : '#fdf4ff';
            var bdr = it.is_read ? '#e2e8f0' : '#e879f9';
            var $card = $('<div style="padding:9px 11px; border-radius:12px; background:' + bg + '; border:1px solid ' + bdr + '; cursor:pointer;"></div>');
            var topLine =
                '<div style="display:flex; align-items:center; justify-content:space-between; gap:6px; font-size:12px; font-weight:800; color:#5b21b6; margin-bottom:3px;">' +
                    '<span>' + (it.is_coach_comment ? '📋 ' : '💬 ') + escN(it.commenter_name) + ' • ' + escN(it.workout_label) + '</span>' +
                    '<span style="color:#94a3b8; font-weight:700; white-space:nowrap;">' + escN(it.created_short) + '</span>' +
                '</div>';
            var bodyLine =
                '<div style="font-size:13px; color:#1e293b; line-height:1.4; font-weight:' + (it.is_read ? '600' : '800') + ';">"' + escN(it.comment_preview) + '"</div>';
            $card.html(topLine + bodyLine);
            $card.on('click', function () {
                $.post('php/notifications_api.php', { action: 'mark_read', notification_id: it.id }).always(function () {
                    window.location.href = it.url;
                });
            });
            $list.append($card);
        });
    }

    function sendPrefsToServer(masterVal, inAppVal, pushVal, coachOnlyVal) {
        var co = (typeof coachOnlyVal !== 'undefined')
            ? (coachOnlyVal ? 1 : 0)
            : ($('#rl_np_coach_only').is(':checked') ? 1 : 0);
        $.post('php/notifications_api.php', {
            action: 'save_prefs',
            master_enabled: masterVal ? 1 : 0,
            in_app_enabled: inAppVal ? 1 : 0,
            push_enabled: pushVal ? 1 : 0,
            coach_only: co
        }, function (res) {
            if (res && res.data && res.data.prefs) {
                notifState.prefs = res.data.prefs;
                window.pollCommentNotifications();
            }
        }, 'json');
    }

    window.onToggleMasterNotifPref = function (chk) {
        var co = $('#rl_np_coach_only').is(':checked') ? 1 : 0;
        if (chk.checked) {
            var inApp = $('#rl_np_inapp').is(':checked');
            var push  = $('#rl_np_push').is(':checked');
            if (!inApp && !push) {
                inApp = true;
                $('#rl_np_inapp').prop('checked', true);
            }
            sendPrefsToServer(1, inApp ? 1 : 0, push ? 1 : 0, co);
        } else {
            sendPrefsToServer(0, 0, 0, co);
        }
    };

    window.onToggleInAppNotifPref = function (chk) {
        var inApp = chk.checked ? 1 : 0;
        var push  = $('#rl_np_push').is(':checked') ? 1 : 0;
        var co    = $('#rl_np_coach_only').is(':checked') ? 1 : 0;
        var master = (inApp || push) ? 1 : 0;
        $('#rl_np_master').prop('checked', master === 1);
        sendPrefsToServer(master, inApp, push, co);
    };

    window.onToggleCoachOnlyNotifPref = function (chk) {
        var co    = chk.checked ? 1 : 0;
        var inApp = $('#rl_np_inapp').is(':checked') ? 1 : 0;
        var push  = $('#rl_np_push').is(':checked') ? 1 : 0;
        if (co === 1 && !inApp && !push) {
            inApp = 1;
            $('#rl_np_inapp').prop('checked', true);
        }
        var master = (inApp || push) ? 1 : 0;
        $('#rl_np_master').prop('checked', master === 1);
        sendPrefsToServer(master, inApp, push, co);
    };

    window.onToggleMobilePushPref = function (chk) {
        var inApp = $('#rl_np_inapp').is(':checked') ? 1 : 0;

        if (!chk.checked) {
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.getRegistration('./sw_push.js').then(function (reg) {
                    if (reg && reg.pushManager) {
                        reg.pushManager.getSubscription().then(function (sub) {
                            if (sub) {
                                $.post('php/notifications_api.php', { action: 'remove_push_sub', endpoint: sub.endpoint });
                                sub.unsubscribe();
                            }
                        });
                    }
                });
            }
            var nextMaster = inApp ? 1 : 0;
            $('#rl_np_master').prop('checked', nextMaster === 1);
            sendPrefsToServer(nextMaster, inApp, 0);
            return;
        }

        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            chk.checked = false;
            alert('הדפדפן הנוכחי אינו תומך בהתראות Web Push.\nטיפ למשתמשי אייפון (iOS): בצעו פעם אחת ב-Safari "שיתוף -> הוסף למסך הבית" (Add to Home Screen) כדי לקבל התראות Push לנייד.');
            return;
        }
        if (!notifState.vapidKey) {
            chk.checked = false;
            alert('מפתח ההתראות עדיין נטען — נסה שוב בעוד שנייה.');
            return;
        }

        Notification.requestPermission().then(function (perm) {
            if (perm !== 'granted') {
                chk.checked = false;
                alert('כדי לקבל התראות Push לטלפון/מחשב יש לאשר הרשאת התראות בדפדפן.');
                return;
            }
            navigator.serviceWorker.register('./sw_push.js')
                .then(function (reg) {
                    return navigator.serviceWorker.ready.then(function () {
                        return reg.pushManager.getSubscription().then(function (existingSub) {
                            if (existingSub) return existingSub;
                            return reg.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlB64ToUint8Array(notifState.vapidKey)
                            });
                        });
                    });
                })
                .then(function (sub) {
                    var subObj = (sub && typeof sub.toJSON === 'function') ? sub.toJSON() : sub;
                    $.post('php/notifications_api.php', {
                        action: 'save_push_sub',
                        subscription: JSON.stringify(subObj)
                    }, function (res) {
                        if (res && res.status && Number(res.status.ecode) === 1 && res.data) {
                            notifState.prefs = res.data.prefs;
                            window.pollCommentNotifications();
                        } else {
                            chk.checked = false;
                            alert('שמירת רישום ה-Push נכשלה.');
                        }
                    }, 'json');
                })
                .catch(function (err) {
                    chk.checked = false;
                    alert('רישום התראות Push נכשל: ' + (err && err.message ? err.message : err));
                });
        });
    };

    window.setCommentNotifMute = function (dur) {
        $.post('php/notifications_api.php', { action: 'set_mute', duration: dur }, function (res) {
            if (res && res.data && res.data.prefs) {
                notifState.prefs = res.data.prefs;
                renderNotifUI();
            }
        }, 'json');
    };

    window.markAllCommentNotifsRead = function () {
        $.post('php/notifications_api.php', { action: 'mark_read', all: 1 }, function () {
            window.pollCommentNotifications();
        }, 'json');
    };

    window.sendTestPushNotif = function () {
        $.post('php/notifications_api.php', { action: 'send_test' }, function (res) {
            if (res && res.data && Number(res.data.push_sent_devices) > 0) {
                alert('✓ נשלחה התראת בדיקה למכשיר שלך!');
            } else {
                alert('לא נמצא מכשיר Push פעיל — נסה לכבות ולהדליק מחדש את תיבת ה-Push למעלה.');
            }
        }, 'json');
    };

    window.pollCommentNotifications = function () {
        $.ajax({
            url: 'php/notifications_api.php',
            dataType: 'json',
            cache: false,
            data: { action: 'poll' },
            success: function (res) {
                if (!res || !res.status || Number(res.status.ecode) !== 1 || !res.data) return;
                notifState.vapidKey = res.data.vapid_public_key || '';
                notifState.prefs = res.data.prefs || notifState.prefs;
                notifState.items = res.data.notifications || [];
                renderNotifUI();
            }
        });
    };

    window.toggleCommentNotifMenu = function (ev) {
        if (ev) {
            if (ev.preventDefault) ev.preventDefault();
            if (ev.stopPropagation) ev.stopPropagation();
        }
        var $pop = $('#rl_notif_popover');
        var $btn = $('#rl_notif_bell_btn');
        if (!$pop.length) return;
        if ($pop.parent()[0] !== document.body) {
            $('body').append($pop);
        }
        var willOpen = !$pop.hasClass('is-open');
        if (willOpen) {
            $('#rl_admin_sys_popover').removeClass('is-open');
            $('#admin_system_tab').attr('aria-expanded', 'false');
            $pop.addClass('is-open');
            positionNotifPopover();
            $btn.attr('aria-expanded', 'true');
        } else {
            $pop.removeClass('is-open');
            $btn.attr('aria-expanded', 'false');
        }
    };

    $(document).on('click', function (e) {
        if (!$(e.target).closest('#rl_notif_popover, #rl_notif_bell_btn').length) {
            $('#rl_notif_popover').removeClass('is-open');
            $('#rl_notif_bell_btn').attr('aria-expanded', 'false');
        }
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            $('#rl_notif_popover').removeClass('is-open');
            $('#rl_notif_bell_btn').attr('aria-expanded', 'false');
        }
    });
    $(window).on('resize', function () {
        if ($('#rl_notif_popover').hasClass('is-open')) {
            positionNotifPopover();
        }
    });

    // קפיצה אוטומטית לתאריך האימון ביומן או הדגשת האימון בפיד בלחיצה על התראה
    function handleNotifDeepLink() {
        var search = window.location.search || '';
        if (search.indexOf('notifDate=') === -1 && search.indexOf('notifEvent=') === -1) return;
        var mDt = search.match(/[?&]notifDate=(\d{4}-\d{2}-\d{2})/);
        var isoDt = (mDt && mDt[1]) ? mDt[1] : '';

        if (isoDt && $('#calendar').length && $.fn.fullCalendar) {
            var p = isoDt.split('-');
            var y = parseInt(p[0], 10), m = parseInt(p[1], 10) - 1, d = parseInt(p[2], 10);
            var tries = 0;
            var calWait = setInterval(function () {
                tries++;
                if ($('#calendar .fc-content').length || tries >= 25) {
                    clearInterval(calWait);
                    try { $('#calendar').fullCalendar('gotoDate', y, m, d); } catch (_e) {}
                }
            }, 120);
        }
        if (isoDt && $('#mobileAgendaDatePicker').length) {
            $('#mobileAgendaDatePicker').val(isoDt).trigger('change');
        }
        if ($('#feed').length) {
            var fTries = 0;
            var feedWait = setInterval(function () {
                fTries++;
                var $mine = $('#feed .event.my_feed_event').first();
                if ($mine.length) {
                    clearInterval(feedWait);
                    $('html, body').animate({ scrollTop: Math.max(0, $mine.offset().top - 90) }, 280);
                } else if (fTries >= 25) {
                    clearInterval(feedWait);
                }
            }, 150);
        }
    }

    $(function () {
        var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1) || 'runlog.php';
        if (page !== 'login.php' && page !== 'reset_password.php') {
            window.pollCommentNotifications();
            handleNotifDeepLink();
            setInterval(function () {
                if (!document.hidden) {
                    window.pollCommentNotifications();
                }
            }, 90000);
        }
    });
})();
</script>
<?php } ?>
<style>
/* 1. תיקון דריסת הכפתורים בסרגל העליון במובייל */
@media screen and (max-width: 860px) {
    #header #header_graphics {
        padding-top: 96px !important;
    }
    #header #shared_home_link.home_link {
        top: 10px !important;
        right: 12px !important;
        left: auto !important;
    }
    #header .user_top_controls {
        position: absolute !important;
        top: 54px !important;
        left: 10px !important;
        right: 10px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-wrap: nowrap !important;
        gap: 6px !important;
        z-index: 25;
    }
    #header .user_top_controls .logged_runner_name {
        display: none !important;
    }
    #header a.rl_admin_top_pill,
    #header #logout {
        padding: 4px 10px !important;
        font-size: 12px !important;
        white-space: nowrap !important;
    }
}

/* 2. תיקון כיווץ הטקסט בבאנרים העליונים (כיבוד / Garmin / תגובות) במובייל */
@media screen and (max-width: 640px) {
    .rl_garmin_bubble,
    .rl_refreshment_banner {
        padding: 12px 14px !important;
        gap: 8px !important;
    }
    .rl_garmin_badge,
    .rl_refreshment_badge,
    .rl_garmin_merge_check {
        order: 1;
    }
    .rl_garmin_dismiss {
        order: 1;
        margin-right: auto;
    }
    .rl_garmin_text,
    .rl_refreshment_msg {
        order: 2;
        flex: 1 1 100% !important;
        width: 100% !important;
        font-size: 14.5px !important;
    }
    .rl_refreshment_link,
    .rl_swap_banner_approve,
    .rl_swap_banner_reject {
        order: 3;
    }
    #rl_notif_popover {
        position: fixed !important;
        top: 94px !important;
        left: 10px !important;
        right: 10px !important;
        width: auto !important;
        max-width: none !important;
    }
}
</style>

<?php if ($admin) { ?>
<div id="rl_admin_notifs_modal" style="display:none; position:fixed; inset:0; z-index:100020; background:rgba(15,7,30,0.72); align-items:center; justify-content:center; padding:14px; box-sizing:border-box; direction:rtl; text-align:right; font-family:'Assistant',sans-serif;" onclick="if(event.target===this) $(this).hide();">
    <div style="width:100%; max-width:680px; max-height:90vh; background:#ffffff; color:#1e1035; border-radius:20px; border:1.5px solid #d8b4fe; box-shadow:0 24px 60px rgba(0,0,0,0.4); display:flex; flex-direction:column; overflow:hidden;">
        <div style="background:linear-gradient(135deg,#1a0b2e 0%,#5b21b6 55%,#d91b82 100%); color:#fff; padding:14px 18px; display:flex; align-items:center; justify-content:space-between; gap:10px;">
            <div>
                <strong style="font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">🔔 ניהול התראות תגובות למשתמשים</strong>
                <div style="font-size:12px; color:#e9d5ff; font-weight:600;">הדלקה וכיבוי של התראות בראש העמוד ו-Push לנייד עבור חברי הקבוצה</div>
            </div>
            <button type="button" onclick="$('#rl_admin_notifs_modal').hide();" style="width:30px; height:30px; border-radius:50%; border:1px solid rgba(255,255,255,0.35); background:rgba(255,255,255,0.15); color:#fff; font-weight:800; cursor:pointer;">✕</button>
        </div>

        <div style="padding:12px 16px; background:#faf5ff; border-bottom:1px solid #ede9fe; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
            <input type="text" id="rl_adm_notif_search" placeholder="חיפוש מתאמן לפי שם..." oninput="window.filterAdminNotifUsers();" style="flex:1; min-width:170px; height:34px; padding:4px 11px; border-radius:10px; border:1.5px solid #d8b4fe; background:#fff; font-family:'Assistant',sans-serif; font-size:13.5px; font-weight:700;">
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <button type="button" class="rl_np_pill_btn" onclick="window.adminBulkNotifs('enable_inapp_all');">🔔 הדלק הכל לכולם</button>
                <button type="button" class="rl_np_pill_btn" onclick="window.adminBulkNotifs('enable_coach_only_all');">📋 מאמן בלבד לכולם</button>
                <button type="button" class="rl_np_pill_btn is-unmute" onclick="window.adminBulkNotifs('disable_all');">🔕 כבה לכולם</button>
            </div>
        </div>

        <div id="rl_adm_notif_users_list" style="padding:10px 14px; overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:7px;">
            <div style="padding:20px; text-align:center; color:#64748b; font-weight:700;">טוען רשימת משתמשים...</div>
        </div>
    </div>
</div>

<script>
(function () {
    var admUsersCache = [];

    function escAdm(s) { return $('<div>').text(String(s || '')).html(); }

    function renderAdminNotifUsers() {
        var q = $.trim($('#rl_adm_notif_search').val() || '').toLowerCase();
        var $box = $('#rl_adm_notif_users_list').empty();
        var shown = 0;

        $.each(admUsersCache, function (_, u) {
            var nm = String(u.member_name || '');
            if (q && nm.toLowerCase().indexOf(q) === -1) return;
            shown++;

            var isOn = Number(u.master_enabled) === 1;
            var isCoachOnly = Number(u.coach_only) === 1;
            var statusHtml = !isOn
                ? '<span style="padding:1px 8px; border-radius:999px; background:#f1f5f9; color:#64748b; font-size:11px; font-weight:800;">כבוי</span>'
                : (u.is_muted_now
                    ? '<span style="padding:1px 8px; border-radius:999px; background:#fce7f3; color:#be185d; font-size:11px; font-weight:800;">מושתק עד ' + escAdm(u.muted_short) + '</span>'
                    : '<span style="padding:1px 8px; border-radius:999px; background:#dcfce7; color:#166534; font-size:11px; font-weight:800;">' + (isCoachOnly ? 'מאמן בלבד ✓' : 'פעיל ✓') + '</span>');

            var devBadge = Number(u.push_devices) > 0
                ? '<span style="font-size:11px; font-weight:700; color:#0284c7;">📱 ' + u.push_devices + ' מכשיר מחובר</span>'
                : '<span style="font-size:11px; font-weight:600; color:#94a3b8;">ללא מכשיר Push רשום</span>';

            var $row = $('<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; padding:9px 12px; border-radius:12px; border:1px solid ' + (isOn ? '#d8b4fe' : '#e2e8f0') + '; background:' + (isOn ? '#fdfaff' : '#ffffff') + ';"></div>');

            var $leftInfo = $('<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; min-width:170px;"></div>');
            $leftInfo.append('<strong style="font-size:14px; color:#1e1035;">' + escAdm(nm) + '</strong>');
            $leftInfo.append(statusHtml);
            $leftInfo.append(devBadge);

            var $controls = $('<div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;"></div>');

            var $chkMaster    = $('<input type="checkbox">').prop('checked', isOn);
            var $chkInApp     = $('<input type="checkbox">').prop('checked', isOn && Number(u.in_app_enabled) === 1);
            var $chkPush      = $('<input type="checkbox">').prop('checked', isOn && Number(u.push_enabled) === 1);
            var $chkCoachOnly = $('<input type="checkbox">').prop('checked', isCoachOnly);

            function saveRow(mVal, iaVal, pVal, coVal, clrMute) {
                $.post('php/notifications_api.php', {
                    action: 'admin_set_user_prefs',
                    target_runner_id: u.runner_id,
                    master_enabled: mVal ? 1 : 0,
                    in_app_enabled: iaVal ? 1 : 0,
                    push_enabled: pVal ? 1 : 0,
                    coach_only: coVal ? 1 : 0,
                    clear_mute: clrMute ? 1 : 0
                }, function (res) {
                    if (res && res.status && Number(res.status.ecode) === 1 && res.data && res.data.user) {
                        $.extend(u, res.data.user);
                        renderAdminNotifUsers();
                        if (typeof window.pollCommentNotifications === 'function') window.pollCommentNotifications();
                    }
                }, 'json');
            }

            $chkMaster.on('change', function () {
                var co = $chkCoachOnly.is(':checked') ? 1 : 0;
                if (this.checked) {
                    var ia = $chkInApp.is(':checked') || !$chkPush.is(':checked');
                    saveRow(1, ia ? 1 : 0, $chkPush.is(':checked') ? 1 : 0, co, 1);
                } else {
                    saveRow(0, 0, 0, co, 1);
                }
            });
            $chkInApp.on('change', function () {
                var ia = this.checked ? 1 : 0;
                var p  = $chkPush.is(':checked') ? 1 : 0;
                var co = $chkCoachOnly.is(':checked') ? 1 : 0;
                saveRow((ia || p) ? 1 : 0, ia, p, co, 0);
            });
            $chkPush.on('change', function () {
                var p  = this.checked ? 1 : 0;
                var ia = $chkInApp.is(':checked') ? 1 : 0;
                var co = $chkCoachOnly.is(':checked') ? 1 : 0;
                saveRow((ia || p) ? 1 : 0, ia, p, co, 0);
            });
            $chkCoachOnly.on('change', function () {
                var co = this.checked ? 1 : 0;
                var ia = $chkInApp.is(':checked') ? 1 : 0;
                var p  = $chkPush.is(':checked') ? 1 : 0;
                if (co === 1 && !ia && !p) { ia = 1; }
                saveRow((ia || p) ? 1 : 0, ia, p, co, 0);
            });

            $controls.append($('<label style="display:inline-flex; align-items:center; gap:4px; font-size:12.5px; font-weight:800; color:#2e1065; cursor:pointer;"></label>').append($chkMaster, '<span>פעיל</span>'));
            $controls.append($('<label style="display:inline-flex; align-items:center; gap:4px; font-size:12.5px; font-weight:700; color:#334155; cursor:pointer;"></label>').append($chkInApp, '<span>🖥️ באתר</span>'));
            $controls.append($('<label style="display:inline-flex; align-items:center; gap:4px; font-size:12.5px; font-weight:700; color:#334155; cursor:pointer;"></label>').append($chkPush, '<span>📱 Push</span>'));
            $controls.append($('<label style="display:inline-flex; align-items:center; gap:4px; font-size:12.5px; font-weight:700; color:#5b21b6; cursor:pointer;"></label>').append($chkCoachOnly, '<span>📋 מאמן בלבד</span>'));

            if (u.is_muted_now) {
                var $unmute = $('<button type="button" class="rl_np_pill_btn is-unmute">בטל השתקה</button>').on('click', function () {
                    saveRow(u.master_enabled, u.in_app_enabled, u.push_enabled, u.coach_only, 1);
                });
                $controls.append($unmute);
            }

            $row.append($leftInfo, $controls);
            $box.append($row);
        });

        if (!shown) {
            $box.html('<div style="padding:18px; text-align:center; color:#64748b; font-weight:700;">לא נמצאו מתאמנים התואמים לחיפוש.</div>');
        }
    }

    window.filterAdminNotifUsers = renderAdminNotifUsers;

    window.loadAdminNotifUsers = function () {
        $.getJSON('php/notifications_api.php', { action: 'admin_list_users', _: Date.now() }, function (res) {
            if (!res || !res.status || Number(res.status.ecode) !== 1 || !res.data) return;
            admUsersCache = res.data.users || [];
            renderAdminNotifUsers();
        });
    };

    window.openAdminNotifsModal = function (ev) {
        if (ev) { if (ev.preventDefault) ev.preventDefault(); if (ev.stopPropagation) ev.stopPropagation(); }
        $('#rl_admin_sys_popover, #rl_notif_popover').removeClass('is-open');
        var $m = $('#rl_admin_notifs_modal');
        if ($m.parent()[0] !== document.body) $('body').append($m);
        $m.css('display', 'flex');
        window.loadAdminNotifUsers();
    };

    window.adminBulkNotifs = function (mode) {
        var confirmTxt = (mode === 'enable_inapp_all')
            ? 'להדליק את ההתראות בראש העמוד (כל התגובות) לכל חברי המועדון?'
            : ((mode === 'enable_coach_only_all')
                ? 'להדליק התראות על הערות מהמאמן בלבד לכל חברי המועדון?'
                : 'לכבות את כל ההתראות לכל חברי המועדון?');
        if (!confirm(confirmTxt)) return;
        $.post('php/notifications_api.php', { action: 'admin_bulk_set', mode: mode }, function (res) {
            if (res && res.status && Number(res.status.ecode) === 1) {
                window.loadAdminNotifUsers();
                if (typeof window.pollCommentNotifications === 'function') window.pollCommentNotifications();
            }
        }, 'json');
    };


})();
</script>
<?php } ?>

<?php if (!empty($runner_id)) { ?>
<style>
.rl_a2hs_card {
    width: 100%;
    background: linear-gradient(135deg, #fdfbff 0%, #f5f0ff 100%);
    border: 1px solid #d8b4fe;
    border-radius: 15px;
    padding: 10px 14px;
    box-shadow: 0 4px 14px rgba(91, 33, 182, 0.08);
    color: #2e1065;
    font-family: "Assistant", sans-serif;
    direction: rtl;
    text-align: right;
    box-sizing: border-box;
}
.rl_a2hs_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.rl_a2hs_icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    box-shadow: 0 2px 6px rgba(46, 16, 101, 0.1);
    object-fit: contain;
    flex-shrink: 0;
    padding: 2px;
    box-sizing: border-box;
}
.rl_a2hs_body {
    flex: 1;
    min-width: 0;
    font-size: 13.5px;
    line-height: 1.35;
    color: #3b0764;
    font-weight: 600;
}
.rl_a2hs_body strong {
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 800;
    color: #2e1065;
}
.rl_a2hs_actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
button.rl_a2hs_cta {
    min-width: 0 !important;
    width: auto !important;
    min-height: 0 !important;
    height: auto !important;
    margin: 0 !important;
    padding: 5px 12px !important;
    border-radius: 999px !important;
    border: none !important;
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%) !important;
    color: #ffffff !important;
    font-family: "Rubik", "Assistant", sans-serif !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    line-height: 1.3 !important;
    cursor: pointer;
    white-space: nowrap;
    box-shadow: 0 3px 10px rgba(109, 40, 217, 0.22) !important;
}
button.rl_a2hs_close {
    min-width: 0 !important;
    width: 26px !important;
    height: 26px !important;
    min-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border-radius: 50% !important;
    border: 1px solid #d8b4fe !important;
    background: rgba(255, 255, 255, 0.85) !important;
    color: #6b21a8 !important;
    font-size: 12px !important;
    font-weight: 800 !important;
    line-height: 24px !important;
    text-align: center;
    cursor: pointer;
    box-shadow: none !important;
    flex-shrink: 0;
}
.rl_a2hs_steps {
    display: none;
    margin-top: 9px;
    padding-top: 9px;
    border-top: 1px dashed #d8b4fe;
    font-size: 13px;
    line-height: 1.5;
    color: #334155;
    font-weight: 700;
}
.rl_a2hs_step_chip {
    display: inline-block;
    padding: 1px 7px;
    margin: 0 2px;
    border-radius: 6px;
    background: #ede9fe;
    color: #5b21b6;
    font-weight: 800;
    font-size: 12px;
}
@media screen and (max-width: 480px) {
    .rl_a2hs_card {
        padding: 9px 11px;
    }
    .rl_a2hs_body {
        font-size: 12.8px;
    }
    .rl_a2hs_body strong {
        display: block;
        font-size: 13px;
    }
}
</style>

<script>
(function () {
    var DISMISS_KEY = 'rl_a2hs_dismissed_v1';
    var INSTALLED_KEY = 'rl_a2hs_installed_v1';
    var deferredInstallPrompt = null;

    function isStandaloneMode() {
        if (window.navigator && window.navigator.standalone === true) return true;
        if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) return true;
        return false;
    }

    function isMobileOrTabletDevice() {
        var ua = navigator.userAgent || '';
        if (/Android|iPhone|iPad|iPod|Mobile|CriOS|FxiOS/i.test(ua)) return true;
        if (navigator.platform === 'MacIntel' && navigator.maxTouchPoints && navigator.maxTouchPoints > 1) return true;
        return false;
    }

    function isIosDevice() {
        var ua = navigator.userAgent || '';
        if (/iPhone|iPad|iPod/i.test(ua)) return true;
        if (navigator.platform === 'MacIntel' && navigator.maxTouchPoints && navigator.maxTouchPoints > 1) return true;
        return false;
    }

    function hasDismissedBanner() {
        try {
            if (!window.localStorage) return false;
            if (localStorage.getItem(INSTALLED_KEY) === '1') return true;
            var ts = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
            if (!ts) return false;
            // אם נסגר — לא מציקים שוב במשך 45 ימים
            return (Date.now() - ts) < (45 * 86400 * 1000);
        } catch (_e) {
            return false;
        }
    }

    function dismissA2hsBanner(markInstalled) {
        try {
            if (window.localStorage) {
                if (markInstalled) {
                    localStorage.setItem(INSTALLED_KEY, '1');
                } else {
                    localStorage.setItem(DISMISS_KEY, String(Date.now()));
                }
            }
        } catch (_e) {}
        var $tray = $('#a2hs_install_tray');
        $tray.slideUp(160, function () {
            $tray.empty().hide();
            if (typeof window.syncTopBannersLayout === 'function') {
                window.syncTopBannersLayout();
            }
        });
    }

    function buildStepsHtml() {
        var ua = navigator.userAgent || '';
        if (isIosDevice()) {
            var isCriOS = /CriOS/i.test(ua);
            var shareLoc = isCriOS ? 'בפינה העליונה של שורת הכתובת' : 'בסרגל הדפדפן';
            return (
                '<div>1. לחצו על כפתור השיתוף <span class="rl_a2hs_step_chip">⬆️ Share</span> ' + shareLoc + '.</div>' +
                '<div style="margin-top:3px;">2. גללו ובחרו <span class="rl_a2hs_step_chip">➕ הוסף למסך הבית / Add to Home Screen</span> ולחצו <strong>הוסף</strong>.</div>' +
                '<div style="margin-top:4px; font-size:11.5px; color:#6d28d9;">💡 שמירה למסך הבית באייפון מציגה את לוגו הקבוצה ומאפשרת גם קבלת התראות Push על תגובות והערות מאמן.</div>'
            );
        }
        return (
            '<div>1. לחצו על תפריט הדפדפן <span class="rl_a2hs_step_chip">⋮</span> בפינה העליונה.</div>' +
            '<div style="margin-top:3px;">2. בחרו <span class="rl_a2hs_step_chip">📲 הוספה למסך הבית / התקנת אפליקציה</span> ואשרו.</div>'
        );
    }

    function renderA2hsBanner() {
        var page = window.location.pathname.substr(window.location.pathname.lastIndexOf('/') + 1) || 'runlog.php';
        if (page === 'login.php' || page === 'reset_password.php') return;
        if (isStandaloneMode() || !isMobileOrTabletDevice() || hasDismissedBanner()) return;

        var $tray = $('#a2hs_install_tray');
        if (!$tray.length) return;
        $tray.empty();

        var canDirectPrompt = (deferredInstallPrompt !== null);
        var ctaText = canDirectPrompt ? '+ הוסף למסך הבית' : 'איך מוסיפים?';

        var $card = $('<div class="rl_a2hs_card"></div>');
        var $row = $('<div class="rl_a2hs_row"></div>');
        var $icon = $('<img class="rl_a2hs_icon" src="php/app_icon.php?size=180&v=1" alt="רצי הבירה">').on('error', function () {
            $(this).attr('src', '../logo.jpeg');
        });
        var $body = $('<div class="rl_a2hs_body"><strong>📱 יומן רצי הבירה במסך הבית</strong> <span>גישה מהירה מהנייד כמו אפליקציה עם לוגו הקבוצה.</span></div>');
        var $actions = $('<div class="rl_a2hs_actions"></div>');
        var $cta = $('<button type="button" class="rl_a2hs_cta"></button>').text(ctaText);
        var $close = $('<button type="button" class="rl_a2hs_close" title="סגור ולא להציג שוב" aria-label="סגור באנר">✕</button>');
        var $steps = $('<div class="rl_a2hs_steps"></div>').html(buildStepsHtml());

        $cta.on('click', function () {
            if (deferredInstallPrompt) {
                var promptEvent = deferredInstallPrompt;
                deferredInstallPrompt = null;
                promptEvent.prompt();
                if (promptEvent.userChoice) {
                    promptEvent.userChoice.then(function (choice) {
                        if (choice && choice.outcome === 'accepted') {
                            dismissA2hsBanner(true);
                        } else {
                            $cta.text('איך מוסיפים?');
                        }
                    });
                }
            } else {
                $steps.slideToggle(150);
            }
        });

        $close.on('click', function () {
            dismissA2hsBanner(false);
        });

        $actions.append($cta, $close);
        $row.append($icon, $body, $actions);
        $card.append($row, $steps);
        $tray.append($card).show();

        if (typeof window.syncTopBannersLayout === 'function') {
            window.syncTopBannersLayout();
        }
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredInstallPrompt = e;
        renderA2hsBanner();
    });

    window.addEventListener('appinstalled', function () {
        deferredInstallPrompt = null;
        dismissA2hsBanner(true);
    });

    $(function () {
        renderA2hsBanner();
    });
})();
</script>
<?php } ?>
