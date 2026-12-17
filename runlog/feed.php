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

    function init() {
        $(window).scroll(onFeedScroll);
        feedQueue = [];
        myFeedQueue = [];
        feedQueueLock = false;
        feed = $('#feed');
        $('#show_more_my').hide();
        $('#show_more_just_my').hide();
        date = new Date();

        feedQueue.push(new Date(date));
        getDayEvents();
        getTeamCommentsStatus();
        $('#comment_menu').menu();
    }

    $(document).ready(function () {
        init();
    });
</script>
</head>
<body>
<?php require 'widgets/header.php'; ?>
<div class="content">
    <h2 id="team_events_header" class="page_header">מה עשו החבר'ה</h2>
    <div class="feed_jump">
        <label for="feedDatePicker">קפיצה לתאריך</label>
        <input type="date" id="feedDatePicker">
        <button type="button" onclick="jumpToFeedDate();">הצג</button>
    </div>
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
</div>
</body>
</html>
