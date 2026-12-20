<?php
require_once 'php/html_page_init.php';
?>
<!DOCTYPE HTML>
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<html dir="RTL">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - הנעליים שלי</title>
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href='./css/runlog.css?v=<?php echo CSS_VERSION;?>' rel='stylesheet' type='text/css'/>

<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/jquery.maskedinput.js" type="text/javascript"></script>
<script src="./js/json2.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/jquery.ui.datepicker-he.js" type="text/javascript"></script>

<script type='text/javascript'>

var shoes = new Array();

// סוגי האימונים שרלוונטיים לשיוך אוטומטי לנעל ריצה
var ASSIGNABLE_RUN_TYPES = [
    { id: 1,  label: 'ריצה קלה' },
    { id: 2,  label: 'ריצת קצב בינוני' },
    { id: 6,  label: 'ריצה ארוכה' },
    { id: 3,  label: 'הפוגות' },
    { id: 4,  label: 'ריצת קצב' },
    { id: 7,  label: 'פארטלק' },
    { id: 5,  label: 'אימון עליות' },
    { id: 8,  label: 'תחרות' },
    { id: 12, label: 'ריצת שטח' }
];

function getRunTypeLabelById(typeId) {
    typeId = Number(typeId);
    if (typeof EVENT_TYPES_ATTRIBUTES !== 'undefined' && EVENT_TYPES_ATTRIBUTES[typeId]) {
        return EVENT_TYPES_ATTRIBUTES[typeId].getLabel();
    }
    for (var i = 0; i < ASSIGNABLE_RUN_TYPES.length; i++) {
        if (ASSIGNABLE_RUN_TYPES[i].id === typeId) return ASSIGNABLE_RUN_TYPES[i].label;
    }
    return '';
}

function renderAssignmentChipsInDialog() {
    var $box = $('#shoe_run_types_chips').empty();
    $.each(ASSIGNABLE_RUN_TYPES, function(_, rt) {
        var $lbl = $('<label class="shoe_rt_chip"></label>');
        var $cb = $('<input type="checkbox" class="shoe_rt_cb">').val(rt.id);
        $cb.on('change', function() {
            $lbl.toggleClass('is-checked', this.checked);
        });
        $lbl.append($cb).append($('<span></span>').text(rt.label));
        $box.append($lbl);
    });
}

function formatAssignmentsHtml(assignedStr, isWarmupDefault) {
    var badges = [];
    if (Number(isWarmupDefault) === 1) {
        badges.push('<span class="shoe_assign_badge is-warmup">חימום / שחרור</span>');
    }
    if (assignedStr) {
        var parts = String(assignedStr).split(',');
        $.each(parts, function(_, rawId) {
            var lbl = getRunTypeLabelById(rawId);
            if (lbl) {
                badges.push('<span class="shoe_assign_badge">' + Utils.htmlEscape(lbl) + '</span>');
            }
        });
    }
    if (!badges.length) {
        return '<span class="shoe_assign_empty">—</span>';
    }
    return '<div class="shoe_assign_list">' + badges.join('') + '</div>';
}

function populateUserShoesRecords() {
    $.ajax({
        url : 'php/user_shoes.php',
        dataType : 'text',
        cache : false,
        success : function(txt) {
            var doc = Utils.parseJSON(txt);
            if (doc.status.ecode == STATUS_ERR) {
                alert("Failed to get shoes data - " + doc.status.emessage);
            } else {
                var html = "";
                shoes = new Array();
                $.each(doc.data, function(index, item) {
                    item.start_using_date = Time.jsDateToHebDate(Time.sqlDateToJsDate(item.start_using_date));
                    shoes[item.id] = item;

                    html += '<tr id="'+item.id+'" class="'+(item.active == 1 ? 'active' : 'inactive')+'">';
                    html += '<td class="active_col"><input type="checkbox" ' + (item.active == 1 ? 'checked' : '') + '></td>';
                    html += '<td><strong>' + Utils.htmlEscape(item.name || '') + '</strong></td>';
                    html += '<td>' + Utils.htmlEscape(item.type_name || '') + '</td>';
                    html += '<td>' + formatAssignmentsHtml(item.assigned_run_types, item.is_warmup_default) + '</td>';
                    html += '<td>' + (item.start_using_date || '') + '</td>';
                    html += '<td>' + item.distance + '</td>';
                    html += '</tr>';
                });
                $('#records').html(html);
                $('#user_shoes_table tbody tr').each(function(){
                    $(this).mouseenter(function(){$(this).addClass('hover');});
                    $(this).mouseleave(function(){$(this).removeClass('hover');});
                    $(this).click(function(){openUpdateShoeDialog($(this).attr('id'))});
                });
                $('#user_shoes_table td.active_col input[type="checkbox"]').each(function(){
                    $(this).click(function(event){
                        var itemId = $(this).closest('tr').attr('id');
                        var isChecked = $(this).is(':checked');
                        updateShoeIsActive(itemId, isChecked);
                        event.stopPropagation();
                    });
                });
            }
         }
    });
}

function openCreateShoeDialog() {
    openShoeDialog('', '', '1', '', '', 0);
}

function openUpdateShoeDialog(shoeId) {
    var shoe = shoes[shoeId];
    if (!shoe) return;
    openShoeDialog(
        shoe.name,
        shoe.start_using_date,
        shoe.type_id,
        shoe.id,
        shoe.assigned_run_types || '',
        Number(shoe.is_warmup_default) || 0
    );
}

function openShoeDialog(shoeName, shoeStartUsingDate, shoeType, shoeId, assignedRunTypes, isWarmupDefault) {
    var dialogTitle = isNaN(parseInt(shoeId, 10)) ? 'הוסף נעל' : 'ערוך פרטי נעל ושיוך לאימונים';

    if (shoeStartUsingDate == null || shoeStartUsingDate == '') {
        shoeStartUsingDate = Time.jsDateToHebDate(new Date());
    }

    $('#shoe_name').val(shoeName);
    $('#datepicker').val(shoeStartUsingDate);
    $('#type').val(shoeType);
    $('#shoe_id').val(shoeId);

    var selectedMap = {};
    if (assignedRunTypes) {
        $.each(String(assignedRunTypes).split(','), function(_, idStr) {
            var num = parseInt(idStr, 10);
            if (!isNaN(num)) selectedMap[num] = true;
        });
    }
    $('#shoe_run_types_chips .shoe_rt_cb').each(function() {
        var checked = !!selectedMap[parseInt(this.value, 10)];
        this.checked = checked;
        $(this).closest('.shoe_rt_chip').toggleClass('is-checked', checked);
    });

    $('#is_warmup_default').prop('checked', Number(isWarmupDefault) === 1);

    var dlgWidth = (window.innerWidth && window.innerWidth <= 500) ? Math.max(300, window.innerWidth - 24) : 460;
    $("#create_shoe_dialog").dialog("option", { title: dialogTitle, width: dlgWidth, height: 'auto' });
    $("#create_shoe_dialog").dialog("open");
}

function updateShoeIsActive(shoeId, isActive) {
    $.ajax({
        url : 'php/update_shoe_activation.php',
        dataType : 'text',
        data : {
            shoe_id : shoeId,
            active : isActive ? 1 : 0
        },
        success : function(txt) {
            var doc = Utils.parseJSON(txt);
            if (doc.status.ecode == STATUS_ERR) {
                alert(doc.status.emessage);
            } else {
                populateUserShoesRecords();
            }
        }
    });
}

function getShoe() {
    var nameVal = $.trim($('#shoe_name').val());
    if (!nameVal) {
        alert('יש להזין את שם הנעל');
        return null;
    }
    var startUsingDate = Time.hebDateToSqlDate($('#datepicker').val());
    if (startUsingDate == null || startUsingDate == '') {
        startUsingDate = Time.hebDateToSqlDate(Time.jsDateToHebDate(new Date()));
    }

    var selectedTypes = [];
    $('#shoe_run_types_chips .shoe_rt_cb:checked').each(function() {
        selectedTypes.push(parseInt(this.value, 10));
    });

    return {
        shoe_name : nameVal,
        start_using_date : startUsingDate,
        type : $('#type').val(),
        shoe_id : $('#shoe_id').val(),
        assigned_run_types : selectedTypes.join(','),
        is_warmup_default : $('#is_warmup_default').is(':checked') ? 1 : 0
    };
}

$(document).ready(function() {
    renderAssignmentChipsInDialog();

    $('#create_shoe_dialog').dialog({
        height : 'auto',
        width : 460,
        show : {
            effect : 'drop',
            direction : 'rtl'
        },
        autoOpen: false,
        dialogClass: 'modernDialog',
        buttons : {
            "אשר" : function() {
                var shoe = getShoe();
                if (shoe != null) {
                    var $dlg = $(this);
                    var shoe_str = JSON.stringify(shoe);
                    var url = (shoe.shoe_id == '') ? 'php/create_shoe.php' : 'php/update_shoe.php';
                    $.ajax({
                        url : url,
                        type : 'POST',
                        dataType : 'text',
                        data : {
                            shoeStr : shoe_str
                        },
                        success : function(txt) {
                            var doc = Utils.parseJSON(txt);
                            if (doc.status.ecode == STATUS_ERR) {
                                alert(doc.status.emessage);
                            } else {
                                $dlg.dialog("close");
                                populateUserShoesRecords();
                            }
                        }
                    });
                }
            },
            "סגור" : function() {
                $(this).dialog("close");
            }
        }
    });

    $("#datepicker").datepicker({ changeYear: true, changeMonth: true });
    $.datepicker.regional['he'];

    populateUserShoesRecords();
});

</script>

<style>
#create_shoe_dialog {
    padding: 14px 20px;
}
#create_shoe_dialog .shoe_field_row {
    margin-top: 10px;
}
#create_shoe_dialog .label {
    width: 95px;
    font-size: 12.5px;
    font-weight: bold;
    display: inline-block;
}
#create_shoe_dialog input[type="text"],
#create_shoe_dialog input:not([type]) {
    width: 210px;
    padding: 5px 8px;
}
#create_shoe_dialog select {
    width: 224px;
    padding: 5px 6px;
}
.shoe_assign_section {
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid #e5e7eb;
}
.shoe_assign_title {
    display: block;
    font-size: 12.5px;
    font-weight: bold;
    margin-bottom: 4px;
    color: #1f2937;
}
.shoe_assign_hint {
    font-size: 11.5px;
    color: #6b7280;
    margin-bottom: 8px;
    line-height: 1.35;
}
.shoe_rt_chips_wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.shoe_rt_chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 11px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    user-select: none;
    transition: all 0.15s ease;
}
.shoe_rt_chip input.shoe_rt_cb {
    width: auto !important;
    min-height: 0 !important;
    margin: 0;
}
.shoe_rt_chip.is-checked {
    background: #ede9fe;
    border-color: #7c3aed;
    color: #4c1d95;
    font-weight: 700;
}
.shoe_warmup_box {
    margin-top: 12px;
    padding: 8px 10px;
    border-radius: 10px;
    background: #fdf4ff;
    border: 1px solid #f0abfc;
}
.shoe_warmup_label {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12.5px;
    font-weight: 700;
    color: #701a75;
    cursor: pointer;
}
.shoe_warmup_label input[type="checkbox"] {
    width: auto !important;
    min-height: 0 !important;
    margin: 0;
}
.shoe_assign_list {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.shoe_assign_badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    background: #ede9fe;
    color: #5b21b6;
    border: 1px solid #ddd6fe;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.shoe_assign_badge.is-warmup {
    background: #fdf4ff;
    color: #a21caf;
    border-color: #f5d0fe;
}
.shoe_assign_empty {
    color: #9ca3af;
}
#user_shoes_table tbody tr {
    cursor: pointer;
}

@media screen and (max-width: 767px) {
    .shoes_page {
        width: auto !important;
        margin: 0 14px !important;
    }

    .shoes_page .page_header {
        display: block;
        margin: 18px 0 12px;
        color: #263238;
        font-size: 22px;
    }

    .shoes_add_button {
        min-height: 40px;
        padding: 0 16px;
        border: 1px solid #1f6f78;
        border-radius: 999px !important;
        background: #1f6f78;
        color: #ffffff;
        font: inherit;
        font-weight: bold;
    }

    #data {
        margin-top: 18px !important;
        overflow-x: auto;
        direction: ltr;
    }

    #user_shoes_table {
        width: 100%;
        min-width: 600px;
        table-layout: fixed;
        direction: rtl;
    }

    #user_shoes_table th,
    #user_shoes_table td {
        padding: 10px 8px;
        font-size: 12px;
        white-space: normal;
        word-break: break-word;
    }

    #user_shoes_table th:first-child,
    #user_shoes_table td:first-child {
        width: 52px;
        text-align: center;
    }

    #create_shoe_dialog {
        box-sizing: border-box;
        padding: 14px !important;
    }

    #create_shoe_dialog .label {
        display: block;
        width: auto;
        margin-bottom: 5px;
        font-size: 12px;
    }

    #create_shoe_dialog input[type="text"],
    #create_shoe_dialog input#shoe_name,
    #create_shoe_dialog select {
        width: 100%;
        min-height: 38px;
        box-sizing: border-box;
        font-size: 15px;
    }
}
</style>
</head>

<body>
    <?php require 'widgets/header.php'; ?>

    <div class="RunLog ui-widget shoes_page" style="width:920px; margin-left:auto; margin-right:auto; padding-bottom:36px;">
        <div id="create_shoe_dialog">
            <form onsubmit="return false;">
                <div class="shoe_field_row">
                    <span class="label">שם הנעל:</span>
                    <input type="text" id="shoe_name">
                </div>

                <div class="shoe_field_row">
                    <span class="label">תחילת שימוש:</span>
                    <input type="text" name="start_using_date" id="datepicker">
                </div>

                <div class="shoe_field_row">
                    <label class="label" for="type">סוג נעל:</label>
                    <select id="type">
                      <option value="1">כביש</option>
                      <option value="2">שטח</option>
                      <option value="3">אימון קלה</option>
                      <option value="4">תחרות</option>
                    </select>
                </div>

                <div class="shoe_assign_section">
                    <span class="shoe_assign_title">שיוך אוטומטי לסוגי אימון:</span>
                    <div class="shoe_assign_hint">בבחירת סוג האימון ביומן, נעל זו תיבחר אוטומטית כנעל האימון (ניתן לסמן מספר סוגים):</div>
                    <div id="shoe_run_types_chips" class="shoe_rt_chips_wrap"></div>

                    <div class="shoe_warmup_box">
                        <label class="shoe_warmup_label" for="is_warmup_default">
                            <input type="checkbox" id="is_warmup_default">
                            <span>הגדר כנעל ברירת מחדל לחימום / שחרור (תתמלא אוטומטית בתוספת מרחק)</span>
                        </label>
                    </div>
                </div>

                <input type="hidden" id="shoe_id" name="shoe_id">
            </form>
        </div>

        <h2 class="page_header">הנעליים שלי</h2>
        <p style="margin-top:8px; color:#64748b; font-size:13.5px;">לחץ על שורת נעל כדי לערוך את שמה או לשייך אותה אוטומטית לסוגי אימון ולחימום/שחרור.</p>
        <input class="shoes_add_button" type="button" onclick="openCreateShoeDialog()" value="הוסף נעל" style="margin-top:14px;">
        <div id="data" style="margin-top:20px;">
            <table id="user_shoes_table" class="tablesorter">
                <thead>
                    <th>בשימוש</th>
                    <th>שם</th>
                    <th>סוג</th>
                    <th>שיוך אוטומטי לאימונים</th>
                    <th>תחילת שימוש</th>
                    <th>סך קילומטרים</th>
                </thead>
                <tbody id="records"></tbody>
            </table>
        </div>

    </div>
</body>
</html>
