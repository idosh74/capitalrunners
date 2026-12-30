<?php
$header = file_get_contents(__DIR__ . '/../widgets/header.php');
$start = strpos($header, '// 1. לוגיקת אימונים ממתינים משעון Garmin');
$end = strpos($header, '// 2. לוגיקת התראות כיבוד', $start);
if ($start === false || $end === false) {
    http_response_code(500);
    exit('Garmin pending-workout script not found.');
}
?>
<!doctype html>
<html lang="he" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>Garmin merge UI test</title>
    <script src="../js/jquery.min.js"></script>
    <script src="../js/constants.js"></script>
    <script src="../js/functions.js"></script>
</head>
<body>
    <div id="garmin_pending_tray"></div>
    <div id="create_update_event_dialog"></div>
    <select id="run_types"><option value="1">ריצה קלה</option></select>
    <pre id="result">Running...</pre>
    <script>
        window.history.replaceState({}, '', 'runlog.php');
        var pending = [
            {id: 1, garmin_activity_id: 'garmin_1', run_day: '2026-12-28', distance_km: 10, duration_sec: 3000},
            {id: 3, garmin_activity_id: 'garmin_3', run_day: '2026-12-29', distance_km: 5, duration_sec: 1500},
            {id: 4, garmin_activity_id: 'apple_4', run_day: '2026-12-28', distance_km: 3, duration_sec: 900},
            {id: 2, garmin_activity_id: 'garmin_2', run_day: '2026-12-28', distance_km: 2, duration_sec: 600}
        ];
        var openedMerge = null;
        var preparedIds = null;
        window.confirm = function () { return true; };
        window.syncTopBannersLayout = function () {};
        Calendar.openGarminPendingDialog = function (data, shoeId) {
            openedMerge = {data: data, shoeId: shoeId};
        };
        $.ajax = function (options) {
            if (options.data.action === 'list_pending') {
                options.success({status: {ecode: 1}, data: {
                    pending: pending, default_shoe_id: 7
                }});
            } else if (options.data.action === 'prepare_merge') {
                preparedIds = JSON.parse(options.data.pending_ids);
                options.success({status: {ecode: 1}, data: {pending_ids: preparedIds}});
            } else {
                throw new Error('Unexpected request: ' + options.data.action);
            }
        };
    </script>
    <script><?php echo substr($header, $start, $end - $start); ?></script>
    <script>
        $(function () {
            function check(condition, message) {
                if (!condition) throw new Error(message);
            }
            function button(text) {
                return $('#garmin_pending_tray button').filter(function () {
                    return $(this).text().indexOf(text) === 0;
                });
            }
            function fail(error) {
                $('#result').text('FAIL: ' + error.message);
                throw error;
            }
            try {
                var allPending = pending;
                pending = [allPending[0], allPending[2]];
                window.refreshGarminPendingBanner();
                check(button('מיזוג אימונים').length === 0, 'One Garmin activity must not offer merging.');
                pending = allPending;
                window.refreshGarminPendingBanner();
                check(button('מיזוג אימונים').length === 1, 'Merge button is missing.');
                check(button('עותק לבדיקה').length === 0, 'Test-copy buttons must not appear.');

                button('מיזוג אימונים').trigger('click');
                button('ביטול').trigger('click');
                check($('#garmin_pending_tray .rl_garmin_merge_check').length === 0, 'Cancel must exit merge mode.');
                button('מיזוג אימונים').trigger('click');
                var checks = $('#garmin_pending_tray .rl_garmin_merge_check');
                check(checks.length === 3, 'Only Garmin activities should be selectable.');
                checks.eq(0).prop('checked', true).trigger('change');
                checks.eq(1).prop('checked', true).trigger('change');
                check(button('המשך למיזוג').prop('disabled'), 'Different days must not be mergeable.');
                checks.eq(1).prop('checked', false).trigger('change');
                checks.eq(2).prop('checked', true).trigger('change');
                check(!button('המשך למיזוג').prop('disabled'), 'Same-day selection should be mergeable.');
                button('המשך למיזוג').trigger('click');
                setTimeout(function () {
                    try {
                        check(JSON.stringify(preparedIds) === '[1,2]', 'Wrong activities sent for merge.');
                        check(openedMerge && openedMerge.shoeId === 7, 'Merge dialog was not opened.');
                        window.refreshGarminPendingBanner(true);
                        check(button('מיזוג אימונים').length === 1, 'Merge controls should be available after reset.');
                        check($('#garmin_pending_tray .rl_garmin_merge_check').length === 0, 'Merge selection must be cleared.');
                        openedMerge = null;
                        preparedIds = null;
                        window.history.replaceState({}, '', 'runlog.php?other=1&mergeGarmin=1%2C2');
                        window.refreshGarminPendingBanner();
                        setTimeout(function () {
                            try {
                                check(JSON.stringify(preparedIds) === '["1","2"]', 'Redirected selection must be prepared.');
                                check(openedMerge && openedMerge.shoeId === 7, 'Redirected merge dialog was not opened.');
                                check(window.location.search === '?other=1', 'Merge query must be cleared without removing other parameters.');
                                $('#result').text('Garmin merge UI tests passed.');
                            } catch (error) {
                                fail(error);
                            }
                        }, 300);
                    } catch (error) {
                        fail(error);
                    }
                }, 300);
            } catch (error) {
                fail(error);
            }
        });
    </script>
</body>
</html>
