<?php
require_once 'php/html_page_init.php';
?>
<!DOCTYPE HTML>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<html dir="RTL">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - מה עשו החבר'ה</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href='./css/runlog.css?v=<?php echo CSS_VERSION;?>' rel='stylesheet' type='text/css'/>

<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/jquery.elastic.js" type="text/javascript"></script>
<script src="./js/jquery.maskedinput.js" type="text/javascript"></script>
<script src="./js/json2.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>

<script type="text/javascript">
    var gMemberName = "<?php echo $memberAuthentication->getMemberName(); ?>";
    var gIsCoach = <?php echo $memberAuthentication->isCoach() == 1 ? 'true' : 'false'; ?>;
    var gTeamCommentsLastFetched = null;
    var gCountNewTeamComments = 0;
    var feedGeneration = 0;
    var runnerId = "<?php echo $memberAuthentication->getMemberId(); ?>";

    if (jQuery.browser.msie && jQuery.browser.version.indexOf("8.") == 0) {
        if (typeof JSON !== 'undefined') {
            JSON.parse = null;
        }
    }


    var gSelectedFeedRunnerId = 0;
    var gRunnerFeedNextOffset = 0;
    var gRunnerFeedLoading = false;
    var gRunnerFeedLastDayHeader = null;

    function loadFeedRunnersList() {
        $.ajax({
            url: 'php/get_runner_feed.php',
            dataType: 'json',
            data: { action: 'runners_list' },
            success: function (res) {
                if (!res || !res.status || res.status.ecode !== 0 || !res.data || !res.data.runners) {
                    return;
                }
                var $sel = $('#feedRunnerSelect');
                $sel.find('option:not(:first)').remove();
                $.each(res.data.runners, function (_, r) {
                    var label = r.member_name + ' (' + r.total_workouts + ' אימונים)';
                    $sel.append($('<option></option>').val(r.id).attr('data-name', r.member_name).text(label));
                });

                // תמיכה בקישור ישיר feed.php?runner_id=...
                var mRun = (window.location.search || '').match(/[?&]runner_id=(\d+)/);
                if (mRun && mRun[1] && $sel.find('option[value="' + mRun[1] + '"]').length) {
                    $sel.val(mRun[1]);
                    filterFeedByRunner(parseInt(mRun[1], 10));
                }
            }
        });
    }

    function onFeedRunnerSelectChange() {
        var chosen = parseInt($('#feedRunnerSelect').val(), 10) || 0;
        if (chosen <= 0) {
            clearRunnerFeedFilter();
        } else {
            filterFeedByRunner(chosen);
        }
    }

    function clearRunnerFeedFilter() {
        gSelectedFeedRunnerId = 0;
        gRunnerFeedNextOffset = 0;
        gRunnerFeedLastDayHeader = null;
        $('#feedRunnerSelect').val('0');
        $('#feedRunnerClearBtn').hide();
        $('#feedRunnerSummaryBanner').hide();
        $('#show_more_runner').hide();
        $('#team_events_header').text("מה עשו החבר'ה");
        showAllComments();
    }

    function filterFeedByRunner(targetRid) {
        targetRid = parseInt(targetRid, 10) || 0;
        if (targetRid <= 0) {
            clearRunnerFeedFilter();
            return;
        }
        gSelectedFeedRunnerId = targetRid;
        gRunnerFeedNextOffset = 0;
        gRunnerFeedLastDayHeader = null;
        feedGeneration++;
        $(window).off('scroll', onFeedScroll);
        feedQueue = [];
        myFeedQueue = [];
        feedQueueLock = false;

        $('#show_new_comments_action').hide();
        $('#no_new_comments_action').hide();
        $('#show_my_comments_action').show();
        $('#show_just_my_comments_action').show();
        $('#show_week_plan').show();
        $('#show_more').hide();
        $('#show_more_my').hide();
        $('#show_more_just_my').hide();
        $('#show_more_runner').hide();
        $('#new_comments_header').hide();
        $('#show_all_events_label').show();
        $('#team_events_header').show();
        $('#feedRunnerClearBtn').show();

        feed.empty().append('<div id="runner_feed_loading" class="event" style="text-align:center; font-weight:700; color:#5b21b6;">טוען את כל האימונים של המתאמן...</div>');
        fetchMoreRunnerEvents();
    }

    function fetchMoreRunnerEvents() {
        if (gRunnerFeedLoading || gSelectedFeedRunnerId <= 0) {
            return;
        }
        gRunnerFeedLoading = true;
        var requestGeneration = feedGeneration;

        $.ajax({
            url: 'php/get_runner_feed.php',
            dataType: 'json',
            data: {
                action: 'events',
                runner_id: gSelectedFeedRunnerId,
                offset: gRunnerFeedNextOffset,
                limit: 30
            },
            success: function (res) {
                gRunnerFeedLoading = false;
                if (requestGeneration !== feedGeneration) return;
                $('#runner_feed_loading').remove();

                if (!res || !res.status || res.status.ecode !== 0 || !res.data) {
                    alert('שגיאה בטעינת אימוני המתאמן: ' + (res && res.status ? res.status.emessage : ''));
                    return;
                }

                var rInfo = res.data.runner || {};
                $('#team_events_header').text('כל האימונים של ' + (rInfo.name || ''));
                $('#feedRunnerSummaryBanner').html(
                    '<div><strong style="font-family:Rubik,sans-serif; font-size:16px;">🏃 ' + Utils.htmlEscape(rInfo.name || '') + '</strong></div>' +
                    '<div class="feed_runner_summary_stats">' +
                        '<span class="feed_runner_stat_pill">' + Number(rInfo.total_events || 0).toLocaleString('en-US') + ' אימונים מתועדים</span>' +
                        '<span class="feed_runner_stat_pill">' + Number(rInfo.total_km || 0).toLocaleString('en-US', {maximumFractionDigits:1}) + ' ק״מ מצטברים</span>' +
                        '<a href="dashboard.php?runner_id=' + Number(rInfo.id || 0) + '" class="feed_runner_stat_pill" style="text-decoration:none; background:#6d28d9; color:#ffffff; border-color:#6d28d9;">📊 לדשבורד של ' + Utils.htmlEscape(rInfo.name || '') + ' ←</a>' +
                    '</div>'
                ).css('display', 'flex');

                var events = res.data.events || [];
                var comments = res.data.comments || [];

                if (gRunnerFeedNextOffset === 0 && events.length === 0) {
                    feed.append('<div class="event">לא נמצאו אימונים למתאמן זה.</div>');
                    $('#show_more_runner').hide();
                    return;
                }

                var $dayEvents = feed.children('.day_events').last();
                for (var i = 0; i < events.length; i++) {
                    var ev = events[i];
                    var dayKey = String(ev.run_date || '').split(' ')[0];
                    if (dayKey !== gRunnerFeedLastDayHeader) {
                        gRunnerFeedLastDayHeader = dayKey;
                        var jsDt = Time.sqlDateToJsDate(ev.run_date);
                        var hdrLabel = jsDt ? (Time.jsDateToHebString(jsDt) + ' (' + jsDt.getFullYear() + ')') : dayKey;
                        feed.append('<div class="day_header">' + hdrLabel + '</div>');
                        $dayEvents = $('<div class="day_events"></div>');
                        feed.append($dayEvents);
                    }
                    Comments.appendEvent($dayEvents, ev);
                }

                for (var c = 0; c < comments.length; c++) {
                    Comments.appendComment(comments[c]);
                }

                gRunnerFeedNextOffset = Number(res.data.next_offset || (gRunnerFeedNextOffset + events.length));
                if (res.data.has_more) {
                    $('#show_more_runner a').text('הצג עוד אימונים של ' + (rInfo.name || '') + ' (' + gRunnerFeedNextOffset + ' מתוך ' + rInfo.total_events + ')');
                    $('#show_more_runner').show();
                } else {
                    $('#show_more_runner').hide();
                }
            },
            error: function () {
                gRunnerFeedLoading = false;
                if (requestGeneration !== feedGeneration) return;
                $('#runner_feed_loading').remove();
                alert('שגיאת תקשורת בטעינת אימוני המתאמן');
            }
        });
    }

    function getDayEvents() {
        if (feedQueueLock) {
            return;
        }
        feedQueueLock = true;

        var day = feedQueue.shift();
        var requestGeneration = feedGeneration;
        $.ajax({
            url: 'php/get_daily_feed.php',
            dataType: 'text',
            data: {
                date: Time.hebDateToSqlDate(Time.jsDateToHebDate(day))
            },
            success: function (txt) {
                if (requestGeneration !== feedGeneration) return;
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch events failed - " + doc.status.emessage);
                } else {
                    feed.append('<div class="day_header">' + Time.jsDateToHebString(day) + '</div>');
                    var $dayEvents = $('<div class="day_events"></div>');
                    feed.append($dayEvents);
                    if (doc.data['events'].length == 0) {
                        $dayEvents.append('<div class="event">אין נתונים ליום זה</div>');
                    } else {
                        for (var i in doc.data['events']) {
                            var event = doc.data['events'][i];
                            Comments.appendEvent($dayEvents, event);
                        }
                        for (var i in doc.data['comments']) {
                            var comment = doc.data['comments'][i];
                            Comments.appendComment(comment);
                        }
                        focusTargetEventIfPresent();
                    }
                }

                feedQueueLock = false;
                if (feedQueue.length > 0) {
                    getDayEvents();
                } else {
                    onFeedScroll();
                }
            },
            error: function () {
                if (requestGeneration !== feedGeneration) return;
                feedQueueLock = false;
                alert("Fetch events failed - request failed");
            }
        });
    }

    function getNextDayEvents() {
        date.setDate(date.getDate() - 1);
        feedQueue.push(new Date(date));
        getDayEvents();
    }

    function onFeedScroll() {
        if (feedQueueLock) {
            return;
        }
        if ($(window).scrollTop() + $(window).height() > $(document).height() - 100) {
            getNextDayEvents();
        }
    }

    function getMyNextDayEvents() {
        myDate.setDate(myDate.getDate() - 30);
        myFeedQueue.push(new Date(myDate));
        feedQueueLock = false;
        getMyDayEvents();
    }

    function getJustMyNextDayEvents() {
        myDate.setDate(myDate.getDate() - 30);
        myFeedQueue.push(new Date(myDate));
        feedQueueLock = false;
        getJustMyDayEvents();
    }

    function jumpToFeedDate() {
        var selectedDate = $('#feedDatePicker').val();
        if (!selectedDate) {
            alert('יש לבחור תאריך');
            return;
        }
        var targetDate = new Date(selectedDate + 'T12:00:00');
        if (isNaN(targetDate.getTime())) {
            alert('תאריך לא תקין');
            return;
        }
        showAllComments(targetDate);
        window.scrollTo(0, 0);
    }

    function getTeamCommentsStatus() {
        $.ajax({
            url: 'php/get_team_comments_status.php',
            dataType: 'text',
            success: function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("get team comments status - " + doc.status.emessage);
                } else {
                    gTeamCommentsLastFetched = doc.data['last_fetched'];
                    gCountNewTeamComments = doc.data['count_new_comments'];
                    showActionLink();
                }
            }
        });
    }

    function showActionLink() {
        if (gCountNewTeamComments > 0) {
            $('#show_new_comments_action').show();
        } else {
            $('#no_new_comments_action').show();
        }
    }

    function hideActionLink() {
        $('#show_new_comments_action').hide();
        $('#no_new_comments_action').hide();
    }

    function showNewComments() {
        gSelectedFeedRunnerId = 0;
        $('#feedRunnerSelect').val('0');
        $('#feedRunnerClearBtn').hide();
        $('#feedRunnerSummaryBanner').hide();
        $('#show_more_runner').hide();
        $('#team_events_header').text("מה עשו החבר'ה");

        if (!gTeamCommentsLastFetched) {
            return;
        }
        var requestGeneration = ++feedGeneration;
        $('#team_events_header').hide();
        $('#show_new_comments_action').hide();
        hideActionLink();

        $('#new_comments_header').show();
        $('#show_all_events_label').show();
        $(window).unbind('scroll');
        $('#show_more').hide();

        feed.empty();
        $.ajax({
            url: 'php/get_team_new_comments.php',
            dataType: 'text',
            data: {
                timestamp: gTeamCommentsLastFetched
            },
            error: function () {
                if (requestGeneration !== feedGeneration) return;
                alert("get team new comments - request failed");
                showAllComments();
            },
            success: function (txt) {
                if (requestGeneration !== feedGeneration) return;
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("get team new comments - " + doc.status.emessage);
                } else {
                    var runDate = null;
                    if (!doc.data['events'] || doc.data['events'].length == 0) {
                        feed.append('<div class="event">אין פירגונים חדשים</div>');
                    }
                    for (var i in doc.data['events']) {
                        var event = doc.data['events'][i];
                        if (event['run_date'] != runDate) {
                            runDate = event['run_date'];
                            feed.append('<div class="day_header">' + Time.jsDateToHebString(Time.sqlDateToJsDate(runDate)) + '</div>');
                            var $dayEvents = $('<div class="day_events"></div>');
                            feed.append($dayEvents);
                        }
                        Comments.appendEvent($dayEvents, event);
                    }
                    for (var i in doc.data['comments']) {
                        var comment = doc.data['comments'][i];
                        Comments.appendComment(comment, gTeamCommentsLastFetched);
                    }
                    $.ajax({
                        url: 'php/update_team_comments_last_fetched.php',
                        dataType: 'text'
                    });
                }
            }
        });
    }

    function showAllComments(targetDate) {
        gSelectedFeedRunnerId = 0;
        $('#feedRunnerSelect').val('0');
        $('#feedRunnerClearBtn').hide();
        $('#feedRunnerSummaryBanner').hide();
        $('#show_more_runner').hide();
        $('#team_events_header').text("מה עשו החבר'ה");

        feedGeneration++;
        $('#team_events_header').show();
        $('#show_new_comments_action').hide();
        $('#show_my_comments_action').show();
        $('#show_just_my_comments_action').show();
        $('#show_week_plan').show();
        $('#show_more_my').hide();
        $('#show_more_just_my').hide();
        $('#no_new_comments_action').hide();

        showActionLink();

        $('#new_comments_header').hide();
        $('#show_all_events_label').hide();
        $(window).off('scroll', onFeedScroll).on('scroll', onFeedScroll);
        $('#show_more').show();

        feed.empty();
        feedQueue = [];
        myFeedQueue = [];
        feedQueueLock = false;
        date = targetDate instanceof Date ? new Date(targetDate) : new Date();
        feedQueue.push(new Date(date));
        getDayEvents();
    }

    function showMyComments() {
        gSelectedFeedRunnerId = 0;
        $('#feedRunnerSelect').val('0');
        $('#feedRunnerClearBtn').hide();
        $('#feedRunnerSummaryBanner').hide();
        $('#show_more_runner').hide();
        $('#team_events_header').text("מה עשו החבר'ה");

        feedGeneration++;
        $(window).off('scroll', onFeedScroll);
        feedQueue = [];
        myFeedQueue = [];

        $('#show_new_comments_action').hide();
        $('#show_my_comments_action').hide();
        $('#show_just_my_comments_action').hide();
        $('#show_week_plan').hide();
        $('#show_more').hide();
        $('#show_more_my').show();
        $('#show_more_just_my').hide();
        $('#team_events_header').show();

        hideActionLink();
        $('#new_comments_header').hide();
        $('#show_all_events_label').show();

        feed.empty();
        feedQueueLock = false;
        myDate = new Date();
        myDate.setDate(myDate.getDate() - 30);
        myFeedQueue.push(new Date(myDate));
        getMyDayEvents();
    }

    function showJustMyComments() {
        gSelectedFeedRunnerId = 0;
        $('#feedRunnerSelect').val('0');
        $('#feedRunnerClearBtn').hide();
        $('#feedRunnerSummaryBanner').hide();
        $('#show_more_runner').hide();
        $('#team_events_header').text("מה עשו החבר'ה");

        feedGeneration++;
        $(window).off('scroll', onFeedScroll);
        feedQueue = [];
        myFeedQueue = [];

        $('#show_new_comments_action').hide();
        $('#show_my_comments_action').hide();
        $('#show_just_my_comments_action').hide();
        $('#show_week_plan').hide();
        $('#show_more').hide();
        $('#show_more_my').hide();
        $('#team_events_header').show();
        $('#show_more_just_my').show();

        hideActionLink();
        $('#new_comments_header').hide();
        $('#show_all_events_label').show();

        feed.empty();
        feedQueueLock = false;
        myDate = new Date();
        myDate.setDate(myDate.getDate() - 30);
        myFeedQueue.push(new Date(myDate));
        getJustMyDayEvents();
    }

    function showWeekPlan() {
        gSelectedFeedRunnerId = 0;
        $('#feedRunnerSelect').val('0');
        $('#feedRunnerClearBtn').hide();
        $('#feedRunnerSummaryBanner').hide();
        $('#show_more_runner').hide();
        $('#team_events_header').text("מה עשו החבר'ה");

        feedGeneration++;
        $(window).off('scroll', onFeedScroll);
        feedQueue = [];
        myFeedQueue = [];

        $('#show_new_comments_action').hide();
        $('#show_my_comments_action').hide();
        $('#show_just_my_comments_action').hide();
        $('#show_more').hide();
        $('#show_week_plan').hide();
        $('#show_more_my').hide();
        $('#show_more_just_my').hide();
        $('#team_events_header').show();

        hideActionLink();
        $('#new_comments_header').hide();
        $('#show_all_events_label').show();

        feed.empty();
        feedQueueLock = false;
        myDate = new Date();
        myDate.setDate(myDate.getDate() - 30);
        myFeedQueue.push(new Date(myDate));
        getWeekPlan();
    }

    function getMyDayEvents() {
        if (feedQueueLock) {
            return;
        }
        feedQueueLock = true;

        var day = myFeedQueue.shift();
        var requestGeneration = feedGeneration;
        untilDate = new Date(day);
        untilDate.setDate(untilDate.getDate() + 30);
        $.ajax({
            url: 'php/get_my_comments.php',
            dataType: 'text',
            data: {
                date: Time.hebDateToSqlDate(Time.jsDateToHebDate(day)),
                untilDate: Time.hebDateToSqlDate(Time.jsDateToHebDate(untilDate)),
                runnerId: runnerId
            },
            success: function (txt) {
                if (requestGeneration !== feedGeneration) return;
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch events failed - " + doc.status.emessage);
                } else {
                    var runDate = null;
                    for (var i in doc.data['events']) {
                        var event = doc.data['events'][i];
                        if (event['run_date'] != runDate) {
                            runDate = event['run_date'];
                            feed.append('<div class="day_header">' + Time.jsDateToHebString(Time.sqlDateToJsDate(runDate)) + '</div>');
                            var $dayEvents = $('<div class="day_events"></div>');
                            feed.append($dayEvents);
                        }
                        Comments.appendEvent($dayEvents, event);
                    }
                    for (var i in doc.data['comments']) {
                        var comment = doc.data['comments'][i];
                        Comments.appendComment(comment);
                    }
                }
                feedQueueLock = true;
                if (feedQueue.length > 0) {
                    getMyNextDayEvents();
                }
            }
        });
    }

    function getJustMyDayEvents() {
        if (feedQueueLock) {
            return;
        }
        feedQueueLock = true;

        var day = myFeedQueue.shift();
        var requestGeneration = feedGeneration;
        untilDate = new Date(day);
        untilDate.setDate(untilDate.getDate() + 30);
        $.ajax({
            url: 'php/get_just_my_comments.php',
            dataType: 'text',
            data: {
                date: Time.hebDateToSqlDate(Time.jsDateToHebDate(day)),
                untilDate: Time.hebDateToSqlDate(Time.jsDateToHebDate(untilDate)),
                runnerId: runnerId
            },
            success: function (txt) {
                if (requestGeneration !== feedGeneration) return;
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch events failed - " + doc.status.emessage);
                } else {
                    var runDate = null;
                    for (var i in doc.data['events']) {
                        var event = doc.data['events'][i];
                        if (event['run_date'] != runDate) {
                            runDate = event['run_date'];
                            feed.append('<div class="day_header">' + Time.jsDateToHebString(Time.sqlDateToJsDate(runDate)) + '</div>');
                            var $dayEvents = $('<div class="day_events"></div>');
                            feed.append($dayEvents);
                        }
                        Comments.appendEvent($dayEvents, event);
                    }
                    for (var i in doc.data['comments']) {
                        var comment = doc.data['comments'][i];
                        Comments.appendComment(comment);
                    }
                }
                feedQueueLock = true;
                if (feedQueue.length > 0) {
                    getJustMyNextDayEvents();
                }
            }
        });
    }

    function getWeekPlan() {
        if (feedQueueLock) {
            return;
        }
        feedQueueLock = true;

        var day = myFeedQueue.shift();
        var requestGeneration = feedGeneration;
        untilDate = new Date(day);
        untilDate.setDate(untilDate.getDate() + 30);
        $.ajax({
            url: 'php/get_week_plan.php',
            dataType: 'text',
            data: {
                date: Time.hebDateToSqlDate(Time.jsDateToHebDate(day)),
                untilDate: Time.hebDateToSqlDate(Time.jsDateToHebDate(untilDate)),
                runnerId: runnerId
            },
            success: function (txt) {
                if (requestGeneration !== feedGeneration) return;
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch events failed - " + doc.status.emessage);
                } else {
                    var runDate = null;
                    for (var i in doc.data['events']) {
                        var event = doc.data['events'][i];
                        if (event['run_date'] != runDate) {
                            runDate = event['run_date'];
                            feed.append('<div class="day_header">' + Time.jsDateToHebString(Time.sqlDateToJsDate(runDate)) + '</div>');
                            var $dayEvents = $('<div class="day_events"></div>');
                            feed.append($dayEvents);
                        }
                        Comments.appendEvent($dayEvents, event);
                    }
                    for (var i in doc.data['comments']) {
                        var comment = doc.data['comments'][i];
                        Comments.appendComment(comment);
                    }
                }
                feedQueueLock = true;
            }
        });
    }

    var gPendingFocusEventId = 0;

    function focusTargetEventIfPresent() {
        if (!gPendingFocusEventId) return;
        var $ev = $('#feed .event[data-event-id="' + gPendingFocusEventId + '"]').first();
        if ($ev.length) {
            gPendingFocusEventId = 0;
            $('.rl_target_workout_focus').removeClass('rl_target_workout_focus');
            $ev.addClass('rl_target_workout_focus');
            setTimeout(function () {
                $('html, body').stop(true).animate({
                    scrollTop: Math.max(0, $ev.offset().top - 95)
                }, 320);
            }, 80);
        }
    }

    function init() {
        $(window).scroll(onFeedScroll);
        feedQueue = [];
        myFeedQueue = [];
        feedQueueLock = false;
        feed = $('#feed');
        $('#show_more_my').hide();
        $('#show_more_just_my').hide();
        date = new Date();

        var search = window.location.search || '';
        var mEv = search.match(/[?&]notifEvent=(\d+)/);
        if (mEv && mEv[1]) {
            gPendingFocusEventId = parseInt(mEv[1], 10) || 0;
        }
        var mDt = search.match(/[?&]notifDate=(\d{4}-\d{2}-\d{2})/);
        if (mDt && mDt[1]) {
            var jumpDt = new Date(mDt[1] + 'T12:00:00');
            if (!isNaN(jumpDt.getTime())) {
                date = jumpDt;
                $('#feedDatePicker').val(mDt[1]);
                var todayIso = (new Date()).toISOString().slice(0, 10);
                if (mDt[1] !== todayIso) {
                    $('#show_all_events_label').show();
                }
            }
        }

        feedQueue.push(new Date(date));
        getDayEvents();
        getTeamCommentsStatus();
        $('#show_more_runner').hide();
        loadFeedRunnersList();
        $('#comment_menu').menu();
    }

    $(document).ready(function () {
        init();
    });
</script>

<style>
.feed_top_filters_row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin: 8px 0 12px;
}
.feed_top_filters_row .feed_jump {
    margin: 0 !important;
}
.feed_runner_filter_box {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border: 1px solid #e9d5ff;
    border-radius: 999px;
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(76, 29, 149, 0.04);
}
.feed_runner_filter_box label {
    color: #5b21b6;
    font-size: 13.5px;
    font-weight: 700;
    white-space: nowrap;
}
.feed_runner_filter_box select {
    min-height: 32px !important;
    min-width: 175px;
    padding: 0 12px !important;
    border: 1px solid #d8b4fe !important;
    border-radius: 999px !important;
    background: #faf8ff !important;
    color: #1e1035 !important;
    font-size: 14px !important;
    font-weight: 700;
    cursor: pointer;
}
.feed_runner_clear_btn {
    min-height: 30px !important;
    padding: 0 12px !important;
    border-radius: 999px !important;
    background: #f3e8ff !important;
    color: #5b21b6 !important;
    border: 1px solid #d8b4fe !important;
    font-size: 12.5px !important;
    font-weight: 800 !important;
    box-shadow: none !important;
    cursor: pointer;
}
.feed_runner_clear_btn:hover {
    background: #ede9fe !important;
}
.feed_runner_summary_banner {
    display: none;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin: 6px 0 14px;
    padding: 12px 16px;
    border-radius: 14px;
    background: linear-gradient(135deg, #faf5ff 0%, #fdf2f8 100%);
    border: 1.5px solid #d8b4fe;
    color: #2e1065;
}
.feed_runner_summary_stats {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 13.5px;
    font-weight: 700;
}
.feed_runner_stat_pill {
    padding: 3px 11px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    color: #4c1d95;
    font-weight: 800;
}
#show_more_runner {
    margin: 22px 0 34px;
    text-align: center;
}
#show_more_runner a {
    display: inline-block;
    padding: 10px 22px;
    border-radius: 999px;
    background: linear-gradient(135deg, #4c1d95, #6d28d9 48%, #d91b82);
    color: #ffffff;
    font-weight: 700;
    text-decoration: none;
}
@media screen and (max-width: 767px) {
    .feed_top_filters_row {
        flex-direction: column;
        align-items: stretch;
    }
    .feed_runner_filter_box {
        width: 100%;
        box-sizing: border-box;
    }
    .feed_runner_filter_box select {
        flex: 1;
        min-width: 0;
    }
}

#feed .day_events .event.rl_target_workout_focus {
    border: 2px solid #d97706 !important;
    box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.22), 0 10px 26px rgba(109, 40, 217, 0.16) !important;
    transition: box-shadow 0.3s ease, border-color 0.3s ease;
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>
<div class="content">
    <h2 id="team_events_header" class="page_header">מה עשו החבר'ה</h2>
    <div class="feed_top_filters_row">
        <div class="feed_runner_filter_box">
            <label for="feedRunnerSelect">🏃 סינון לפי רץ:</label>
            <select id="feedRunnerSelect" onchange="onFeedRunnerSelectChange();">
                <option value="0">כל חברי הקבוצה</option>
            </select>
            <button type="button" id="feedRunnerClearBtn" class="feed_runner_clear_btn" style="display:none;" onclick="clearRunnerFeedFilter();">הצג את כולם ✕</button>
        </div>
        <div class="feed_jump">
            <label for="feedDatePicker">קפיצה לתאריך</label>
            <input type="date" id="feedDatePicker">
            <button type="button" onclick="jumpToFeedDate();">הצג</button>
        </div>
    </div>
    <div id="feedRunnerSummaryBanner" class="feed_runner_summary_banner"></div>
    <h2 id="new_comments_header" class="page_header" style="display:none;">פירגונים חדשים</h2>
    <div id="feed_actions" class="feed_actions">
        <a id="show_new_comments_action" href="#" onclick="showNewComments(); return false;" style="display:none;">הצג פירגונים חדשים</a>
        <span id="no_new_comments_action" style="display:none;">אין פירגונים חדשים</span>
        <a id="show_all_events_label" href="#" onclick="showAllComments(); return false;" style="display:none;">הצג את כל האימונים</a>
        <a id="show_my_comments_action" href="#" onclick="showMyComments(); return false;" title="הצג אימונים שלי עם הערות מאמנים בלבד">הצג אימונים שלי עם הערות מאמנים</a>
        <a id="show_just_my_comments_action" href="#" onclick="showJustMyComments(); return false;" title="הצג רק אימונים שלי עם הערות">הצג רק אימונים שלי</a>
        <a id="show_week_plan" href="#" onclick="showWeekPlan(); return false;" title="הצג תוכנית אימונים לשבוע זה">הצג תוכנית אימונים לשבוע זה</a>
    </div>
    <div id="comment_menu"></div>
    <div id="feed"></div>
    <div id="show_more">
        <a href="#" onclick="getNextDayEvents(); return false;">הצג עוד</a>
    </div>
    <div id="show_more_my">
        <a href="#" onclick="getMyNextDayEvents(); return false;">הצג עוד אימונים שלי עם הערות מאמנים</a>
    </div>
    <div id="show_more_just_my">
        <a href="#" onclick="getJustMyNextDayEvents(); return false;">הצג עוד אימונים רק שלי</a>
    </div>
    <div id="show_more_runner" style="display:none;">
        <a href="#" onclick="fetchMoreRunnerEvents(); return false;">הצג עוד אימונים של המתאמן</a>
    </div>
</div>
</body>
</html>
