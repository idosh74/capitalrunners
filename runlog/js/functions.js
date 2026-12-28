/* General functions.js */

// Global - Ajax error handler
$.ajaxSetup({
    "error":function (jqXHR, textStatus, errorThrown) {
        console.log("error " + textStatus);
        console.log("errorThrown " + errorThrown);
        console.log("incoming Text " + jqXHR.responseText);
    }
});

var TextLimit = {
    NOTES_MAX:20000,
    COMMENT_MAX:2000,

    attach:function ($textarea, max) {
        $textarea.data('textLimit', max);
        var $warning = $('<div class="text_limit_warning" style="display:none;color:#c62828;font-size:12px;margin-top:2px;"></div>');
        $textarea.after($warning);
        $textarea.on('input keyup paste change', function () {
            setTimeout(function () {
                var length = $textarea.val().length;
                if (length > max) {
                    $warning.text('הטקסט ארוך מדי (' + length + ' מתוך ' + max + ' תווים). יש לקצר לפני השמירה.').show();
                } else {
                    $warning.hide();
                }
            }, 0);
        });
    },

    exceeds:function (text, max) {
        return text != null && text.length > max;
    },

    alertTooLong:function (text, max) {
        alert('הטקסט ארוך מדי (' + text.length + ' תווים, המקסימום הוא ' + max + '). יש לקצר את הטקסט. הנתונים לא נשמרו.');
    }
};

var RichText = {
    TEXT_EMOJIS: ['🔥', '💪', '👏', '👑', '❤️', '🚀', '🙏🏻', '🫡', '🏆', '🥇', '🏃', '⚡', '🎉', '😂', '🙌', '🤩', '🥵', '🌧️', '☀️', '👟', '⏱️', '💯'],
    stylesInjected: false,

    injectStyles: function () {
        if (RichText.stylesInjected) return;
        RichText.stylesInjected = true;
        var css = '' +
            /* פופאובר מורחב ל-12 אימוג'י פרגון ב-2 שורות נוחות */
            '.rl_react_popover { display: none; grid-template-columns: repeat(7, 34px); gap: 4px; padding: 7px 9px !important; border-radius: 16px !important; background: #ffffff !important; border: 1px solid #e9d5ff !important; box-shadow: 0 10px 26px rgba(76, 29, 149, 0.18) !important; z-index: 60 !important; }' +
            '.rl_react_picker_wrap:hover .rl_react_popover, .rl_react_picker_wrap.is-open .rl_react_popover { display: grid !important; }' +
            '.rl_picker_emoji_btn { width: 34px !important; height: 34px !important; border-radius: 10px !important; display: inline-flex !important; align-items: center; justify-content: center; font-size: 18px !important; transition: transform 0.12s ease, background 0.12s ease; }' +
            '.rl_picker_emoji_btn:hover { transform: scale(1.18); background: #f3e8ff !important; }' +
            '.rl_picker_emoji_btn.is-active { background: #ede9fe !important; box-shadow: inset 0 0 0 1.5px #7c3aed; }' +

            /* מעטפת וסרגל Rich Text */
            '.rl_rt_wrap { position: relative; width: 100%; box-sizing: border-box; }' +
            '.rl_rt_toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: 3px; padding: 5px 7px; margin-bottom: 4px; background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 10px; direction: rtl; box-sizing: border-box; }' +
            '.rl_rt_wrap.is-collapsible .rl_rt_toolbar { display: none; }' +
            '.rl_rt_wrap.is-collapsible.is-focused .rl_rt_toolbar, .rl_rt_wrap.is-collapsible.has-content .rl_rt_toolbar { display: flex; }' +
            '.rl_rt_btn { min-width: 28px; height: 26px; padding: 0 6px; border-radius: 7px; border: 1px solid transparent; background: #ffffff; color: #3b0764; font-family: "Assistant", Arial, sans-serif; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1; box-shadow: 0 1px 2px rgba(76,29,149,0.06); transition: background 0.12s ease, border-color 0.12s ease; }' +
            '.rl_rt_btn:hover { background: #ede9fe; border-color: #c4b5fd; }' +
            '.rl_rt_btn.is-active { background: #6d28d9; color: #ffffff; border-color: #5b21b6; }' +
            '.rl_rt_sep { width: 1px; height: 16px; background: #e9d5ff; margin: 0 3px; }' +
            '.rl_rt_send_inline { margin-right: auto; padding: 0 11px; height: 26px; border-radius: 999px; border: none; background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%); color: #ffffff; font-family: "Rubik", "Assistant", sans-serif; font-size: 12px; font-weight: 700; cursor: pointer; }' +
            '.rl_rt_send_inline:hover { opacity: 0.93; }' +
            '.rl_rt_emoji_drawer { display: none; grid-template-columns: repeat(11, 1fr); gap: 3px; padding: 6px; margin-bottom: 5px; background: #ffffff; border: 1px solid #d8b4fe; border-radius: 10px; box-shadow: 0 6px 18px rgba(76, 29, 149, 0.12); direction: ltr; }' +
            '.rl_rt_emoji_drawer.is-open { display: grid; }' +
            '@media screen and (max-width: 520px) { .rl_rt_emoji_drawer { grid-template-columns: repeat(8, 1fr); } .rl_react_popover { grid-template-columns: repeat(7, 30px); } }' +
            '.rl_rt_emoji_item { height: 28px; border: none; border-radius: 6px; background: transparent; font-size: 16px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }' +
            '.rl_rt_emoji_item:hover { background: #f3e8ff; transform: scale(1.15); }' +
            '.rl_rt_preview_box { display: none; padding: 8px 11px; margin-bottom: 5px; border-radius: 10px; background: #fffef5; border: 1px dashed #c084fc; font-size: 13.5px; line-height: 1.5; color: #1e1b4b; text-align: right; direction: rtl; min-height: 34px; }' +
            '.rl_rt_preview_box.is-open { display: block; }' +

            /* עיצוב אלמנטי Rich Text בתצוגה (פיד, תגובות ויומן) */
            '.rl_rich_mark { background: linear-gradient(120deg, #fef08a 0%, #fde047 100%); color: #1e1b4b; padding: 0 4px; border-radius: 4px; }' +
            'a.rl_rich_link { color: #6d28d9; font-weight: 700; text-decoration: underline; word-break: break-all; }' +
            'a.rl_rich_link:hover { color: #be185d; }' +
            '.rl_rich_bullet { display: block; padding-right: 12px; position: relative; }' +
            '.rl_rich_bullet::before { content: "•"; position: absolute; right: 0; color: #7c3aed; font-weight: 800; }' +
            '.rl_rt_table_drawer { display: none; padding: 9px 11px; margin-bottom: 5px; background: #ffffff; border: 1px solid #d8b4fe; border-radius: 10px; box-shadow: 0 6px 18px rgba(76, 29, 149, 0.12); direction: rtl; text-align: right; font-family: "Assistant", Arial, sans-serif; }' +
            '.rl_rt_table_drawer.is-open { display: block; }' +
            '.rl_rt_tbl_presets { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 8px; }' +
            '.rl_rt_tbl_preset_btn { border: 1px solid #e9d5ff; background: #faf5ff; color: #4c1d95; font-family: "Assistant", Arial, sans-serif; font-size: 12px; font-weight: 700; padding: 4px 9px; border-radius: 999px; cursor: pointer; transition: background 0.12s ease; }' +
            '.rl_rt_tbl_preset_btn:hover { background: #ede9fe; border-color: #c084fc; }' +
            '.rl_rt_tbl_custom_row { display: flex; align-items: center; flex-wrap: wrap; gap: 7px; font-size: 12.5px; font-weight: 700; color: #3b0764; padding-top: 6px; border-top: 1px dashed #ede9fe; }' +
            '.rl_rt_tbl_num { width: 46px !important; height: 26px !important; padding: 0 4px !important; border: 1px solid #d8b4fe !important; border-radius: 7px !important; text-align: center; font-size: 13px !important; font-weight: 700; color: #1e1b4b; background: #faf8ff; }' +
            '.rl_rt_tbl_insert_btn { padding: 3px 12px; height: 27px; border-radius: 999px; border: none; background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%); color: #ffffff; font-size: 12px; font-weight: 700; cursor: pointer; }' +
            '.rl_rt_tbl_insert_btn:hover { opacity: 0.92; }' +
            '.rl_rich_table_wrap { width: 100%; overflow-x: auto; margin: 6px 0; border-radius: 10px; border: 1px solid #d8b4fe; background: #ffffff; box-sizing: border-box; }' +
            '.rl_rich_table { width: 100%; border-collapse: collapse; font-size: 13px; line-height: 1.4; direction: rtl; text-align: right; }' +
            '.rl_rich_table th { background: linear-gradient(135deg, #f3e8ff 0%, #fae8ff 100%); color: #3b0764; font-weight: 800; padding: 6px 10px; border-bottom: 1.5px solid #d8b4fe; border-left: 1px solid #ede9fe; white-space: nowrap; }' +
            '.rl_rich_table td { padding: 5px 10px; border-bottom: 1px solid #f3e8ff; border-left: 1px solid #f3e8ff; color: #1e1b4b; }' +
            '.rl_rich_table th:last-child, .rl_rich_table td:last-child { border-left: none; }' +
            '.rl_rich_table tbody tr:nth-child(even) td { background: #faf8ff; }' +
            '.rl_rich_table tbody tr:last-child td { border-bottom: none; }' +
            '#calendar .fc-event .rl_rich_table { font-size: 11px; }' +
            '#calendar .fc-event .rl_rich_table th, #calendar .fc-event .rl_rich_table td { padding: 2px 5px; }' +
            '.rl_edit_actions_row { display: flex; gap: 6px; justify-content: flex-end; margin-top: 5px; }';
        $('<style id="rl_richtext_styles"></style>').text(css).appendTo('head');
    },

    wrapSelection: function (ta, prefix, suffix, placeholder) {
        if (!ta) return;
        var start = ta.selectionStart || 0;
        var end = ta.selectionEnd || 0;
        var val = ta.value || '';
        var selected = val.substring(start, end);
        var inner = selected || (placeholder || '');
        var replacement = prefix + inner + suffix;

        ta.value = val.substring(0, start) + replacement + val.substring(end);
        ta.focus();
        var selStart = start + prefix.length;
        var selEnd = selStart + inner.length;
        if (ta.setSelectionRange) {
            ta.setSelectionRange(selStart, selEnd);
        }
        $(ta).trigger('input');
    },

    toggleBulletList: function (ta) {
        if (!ta) return;
        var start = ta.selectionStart || 0;
        var end = ta.selectionEnd || 0;
        var val = ta.value || '';

        var lineStart = val.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
        var nextNl = val.indexOf('\n', end);
        var lineEnd = (nextNl === -1) ? val.length : nextNl;

        var chunk = val.substring(lineStart, lineEnd);
        var lines = chunk.split('\n');
        var allBulleted = true;
        for (var i = 0; i < lines.length; i++) {
            if (!/^\s*[•\-]\s+/.test(lines[i])) {
                allBulleted = false;
                break;
            }
        }
        var updated = [];
        for (var j = 0; j < lines.length; j++) {
            if (allBulleted) {
                updated.push(lines[j].replace(/^\s*[•\-]\s+/, ''));
            } else {
                updated.push('• ' + lines[j].replace(/^\s*[•\-]\s+/, ''));
            }
        }
        var joined = updated.join('\n');
        ta.value = val.substring(0, lineStart) + joined + val.substring(lineEnd);
        ta.focus();
        if (ta.setSelectionRange) {
            ta.setSelectionRange(lineStart, lineStart + joined.length);
        }
        $(ta).trigger('input');
    },

    buildMarkdownTable: function (cols, rows, presetType) {
        if (presetType === 'intervals') {
            return [
                '| סט | מרחק | זמן | קצב |',
                '| --- | --- | --- | --- |',
                '| 1 | 1,000 מ׳ | 3:45 | 3:45 |',
                '| 2 | 1,000 מ׳ | 3:42 | 3:42 |',
                '| 3 | 1,000 מ׳ | 3:40 | 3:40 |'
            ].join('\n');
        }
        if (presetType === 'splits') {
            return [
                '| ק״מ | זמן מקטע | מצטבר | דופק |',
                '| --- | --- | --- | --- |',
                '| 5 | 22:30 | 22:30 | 152 |',
                '| 10 | 22:10 | 44:40 | 158 |'
            ].join('\n');
        }
        cols = Math.max(2, Math.min(8, parseInt(cols, 10) || 3));
        rows = Math.max(1, Math.min(20, parseInt(rows, 10) || 3));
        var hdr = [], sep = [];
        for (var c = 1; c <= cols; c++) {
            hdr.push('כותרת ' + c);
            sep.push('---');
        }
        var lines = [
            '| ' + hdr.join(' | ') + ' |',
            '| ' + sep.join(' | ') + ' |'
        ];
        for (var r = 1; r <= rows; r++) {
            var cells = [];
            for (var k = 1; k <= cols; k++) {
                cells.push('נתון');
            }
            lines.push('| ' + cells.join(' | ') + ' |');
        }
        return lines.join('\n');
    },

    insertTableSnippet: function (ta, tableMd) {
        if (!ta || !tableMd) return;
        var start = ta.selectionStart || 0;
        var end = ta.selectionEnd || 0;
        var val = ta.value || '';
        var lead = (start > 0 && val.charAt(start - 1) !== '\n') ? '\n' : '';
        var trail = (end < val.length && val.charAt(end) !== '\n') ? '\n' : '\n';
        var block = lead + tableMd + trail;
        ta.value = val.substring(0, start) + block + val.substring(end);
        ta.focus();
        var pos = start + block.length;
        if (ta.setSelectionRange) {
            ta.setSelectionRange(pos, pos);
        }
        $(ta).trigger('input');
    },

    insertLink: function (ta) {
        if (!ta) return;
        var start = ta.selectionStart || 0;
        var end = ta.selectionEnd || 0;
        var val = ta.value || '';
        var selected = $.trim(val.substring(start, end));

        var rawUrl = window.prompt('הדבק כתובת קישור (למשל שיר מיוטיוב או מסלול Strava/Garmin):', 'https://');
        if (!rawUrl) return;
        rawUrl = $.trim(rawUrl);
        if (rawUrl === '' || rawUrl === 'https://' || rawUrl === 'http://') return;
        if (!/^https?:\/\//i.test(rawUrl)) {
            rawUrl = 'https://' + rawUrl;
        }
        rawUrl = rawUrl.replace(/[\)\]\s]+$/g, '');

        var label = selected;
        if (!label) {
            var askLabel = window.prompt('טקסט לתצוגת הקישור (השאר ריק להצגת הקישור עצמו):', '');
            label = askLabel ? $.trim(askLabel) : '';
        }

        var snippet = label ? ('[' + label + '](' + rawUrl + ')') : rawUrl;
        ta.value = val.substring(0, start) + snippet + val.substring(end);
        ta.focus();
        var cursor = start + snippet.length;
        if (ta.setSelectionRange) {
            ta.setSelectionRange(cursor, cursor);
        }
        $(ta).trigger('input');
    },

    insertAtCursor: function (ta, text) {
        if (!ta) return;
        var start = ta.selectionStart || 0;
        var end = ta.selectionEnd || 0;
        var val = ta.value || '';
        ta.value = val.substring(0, start) + text + val.substring(end);
        ta.focus();
        var pos = start + text.length;
        if (ta.setSelectionRange) {
            ta.setSelectionRange(pos, pos);
        }
        $(ta).trigger('input');
    },

    attach: function ($textarea, options) {
        if (!$textarea || !$textarea.length) return;
        if ($textarea.data('rlRichTextAttached')) return;
        $textarea.data('rlRichTextAttached', true);

        RichText.injectStyles();
        options = options || {};
        var collapsible = !!options.collapsible;
        var onSend = options.onSend || null;

        var $wrap = $('<div class="rl_rt_wrap"></div>');
        if (collapsible) {
            $wrap.addClass('is-collapsible');
        }
        $textarea.before($wrap);

        var $toolbar = $('<div class="rl_rt_toolbar" role="toolbar" aria-label="עיצוב טקסט"></div>');
        var $tableDrawer = $('<div class="rl_rt_table_drawer"></div>');
        var $emojiDrawer = $('<div class="rl_rt_emoji_drawer"></div>');
        var $previewBox = $('<div class="rl_rt_preview_box"></div>');

        function addToolBtn(htmlLabel, titleTxt, handler) {
            var $b = $('<button type="button" class="rl_rt_btn" tabindex="-1"></button>')
                .html(htmlLabel)
                .attr('title', titleTxt);
            $b.on('mousedown', function (e) {
                // שמירה על הפוקוס והסימון בתוך ה-textarea ומניעת blur בעריכת תגובה
                e.preventDefault();
                $textarea.data('rtInteracting', true);
                setTimeout(function () { $textarea.data('rtInteracting', false); }, 150);
            });
            $b.on('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                handler($b);
            });
            $toolbar.append($b);
            return $b;
        }

        addToolBtn('<b>B</b>', 'מודגש (Ctrl+B)', function () {
            RichText.wrapSelection($textarea[0], '**', '**', 'טקסט מודגש');
        });
        addToolBtn('<i>I</i>', 'נטוי (Ctrl+I)', function () {
            RichText.wrapSelection($textarea[0], '*', '*', 'טקסט נטוי');
        });
        addToolBtn('<u>U</u>', 'קו תחתון (Ctrl+U)', function () {
            RichText.wrapSelection($textarea[0], '__', '__', 'קו תחתון');
        });
        addToolBtn('<del>S</del>', 'קו חוצה', function () {
            RichText.wrapSelection($textarea[0], '~~', '~~', 'קו חוצה');
        });
        addToolBtn('🖍️', 'הדגשת מרקר', function () {
            RichText.wrapSelection($textarea[0], '==', '==', 'מודגש במרקר');
        });
        $toolbar.append('<span class="rl_rt_sep"></span>');
        addToolBtn('• רשימה', 'רשימת נקודות (סטים / אינטרוולים)', function () {
            RichText.toggleBulletList($textarea[0]);
        });
        var $tableBtn = addToolBtn('⊞ טבלה', 'הוספת טבלה (אינטרוולים / ספליטים / מותאמת)', function ($btn) {
            $emojiDrawer.removeClass('is-open');
            if ($emojiBtn) $emojiBtn.removeClass('is-active');
            $tableDrawer.toggleClass('is-open');
            $btn.toggleClass('is-active', $tableDrawer.hasClass('is-open'));
        });
        addToolBtn('🔗', 'הוספת קישור לחיץ', function () {
            RichText.insertLink($textarea[0]);
        });
        var $emojiBtn = addToolBtn('😊', 'הוספת אימוג׳י לטקסט', function ($btn) {
            $tableDrawer.removeClass('is-open');
            $tableBtn.removeClass('is-active');
            $emojiDrawer.toggleClass('is-open');
            $btn.toggleClass('is-active', $emojiDrawer.hasClass('is-open'));
        });
        var $prevBtn = addToolBtn('👁', 'תצוגה מקדימה של העיצוב', function ($btn) {
            var openNow = !$previewBox.hasClass('is-open');
            $previewBox.toggleClass('is-open', openNow);
            $btn.toggleClass('is-active', openNow);
            if (openNow) {
                var raw = $textarea.val() || '';
                $previewBox.html(raw ? Utils.safeRichHtml(raw) : '<span style="color:#94a3b8;">הקלד טקסט כדי לראות תצוגה מקדימה...</span>');
            }
        });

        if (typeof onSend === 'function') {
            var $sendBtn = $('<button type="button" class="rl_rt_send_inline" tabindex="-1">שלח ↵</button>');
            $sendBtn.on('mousedown', function (e) {
                e.preventDefault();
                $textarea.data('rtInteracting', true);
                setTimeout(function () { $textarea.data('rtInteracting', false); }, 150);
            });
            $sendBtn.on('click', function (e) {
                e.preventDefault();
                onSend($textarea);
            });
            $toolbar.append($sendBtn);
        }

        for (var i = 0; i < RichText.TEXT_EMOJIS.length; i++) {
            (function (em) {
                var $emBtn = $('<button type="button" class="rl_rt_emoji_item" tabindex="-1"></button>').text(em);
                $emBtn.on('mousedown', function (e) {
                    e.preventDefault();
                    $textarea.data('rtInteracting', true);
                    setTimeout(function () { $textarea.data('rtInteracting', false); }, 150);
                });
                $emBtn.on('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    RichText.insertAtCursor($textarea[0], em);
                });
                $emojiDrawer.append($emBtn);
            })(RichText.TEXT_EMOJIS[i]);
        }

        // בניית מגירת הוספת טבלה מהירה (תבניות אימון מוכנות + בחירת עמודות ושורות)
        var $presetsRow = $('<div class="rl_rt_tbl_presets"></div>');
        function addPresetChip(label, presetKey) {
            var $p = $('<button type="button" class="rl_rt_tbl_preset_btn" tabindex="-1"></button>').text(label);
            $p.on('mousedown', function (e) { e.preventDefault(); });
            $p.on('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                RichText.insertTableSnippet($textarea[0], RichText.buildMarkdownTable(4, 3, presetKey));
                $tableDrawer.removeClass('is-open');
                $tableBtn.removeClass('is-active');
            });
            $presetsRow.append($p);
        }
        addPresetChip('🏃 תבנית אינטרוולים / סטים', 'intervals');
        addPresetChip('⏱️ תבנית ספליטים ודופק', 'splits');

        var $customRow = $('<div class="rl_rt_tbl_custom_row"></div>');
        var $colsInp = $('<input type="number" class="rl_rt_tbl_num" min="2" max="8" value="3" title="מספר עמודות">');
        var $rowsInp = $('<input type="number" class="rl_rt_tbl_num" min="1" max="20" value="3" title="מספר שורות">');
        var $insTblBtn = $('<button type="button" class="rl_rt_tbl_insert_btn" tabindex="-1">+ הוסף טבלה</button>');

        $tableDrawer.on('mousedown', function () {
            $textarea.data('rtInteracting', true);
            setTimeout(function () { $textarea.data('rtInteracting', false); }, 250);
        });
        $insTblBtn.on('mousedown', function (e) { e.preventDefault(); });
        $insTblBtn.on('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var c = parseInt($colsInp.val(), 10) || 3;
            var r = parseInt($rowsInp.val(), 10) || 3;
            RichText.insertTableSnippet($textarea[0], RichText.buildMarkdownTable(c, r, 'custom'));
            $tableDrawer.removeClass('is-open');
            $tableBtn.removeClass('is-active');
        });

        $customRow.append('<span>טבלה מותאמת:</span>')
            .append('<span>עמודות</span>').append($colsInp)
            .append('<span>× שורות</span>').append($rowsInp)
            .append($insTblBtn);
        $tableDrawer.append($presetsRow).append($customRow);

        $wrap.append($toolbar).append($tableDrawer).append($emojiDrawer).append($previewBox).append($textarea);

        $textarea.on('focus', function () {
            $wrap.addClass('is-focused');
        }).on('blur', function () {
            setTimeout(function () {
                if ($textarea.data('rtInteracting') || $tableDrawer.find(':focus').length) {
                    return;
                }
                if (!$textarea.is(':focus')) {
                    $wrap.removeClass('is-focused');
                    $emojiDrawer.removeClass('is-open');
                    $emojiBtn.removeClass('is-active');
                    $tableDrawer.removeClass('is-open');
                    $tableBtn.removeClass('is-active');
                }
            }, 160);
        }).on('input keyup change', function () {
            var v = $.trim($textarea.val() || '');
            $wrap.toggleClass('has-content', v.length > 0);
            if ($previewBox.hasClass('is-open')) {
                $previewBox.html(v ? Utils.safeRichHtml($textarea.val()) : '<span style="color:#94a3b8;">הקלד טקסט כדי לראות תצוגה מקדימה...</span>');
            }
        }).on('keydown', function (e) {
            if (e.ctrlKey || e.metaKey) {
                var k = String.fromCharCode(e.which || e.keyCode).toLowerCase();
                if (k === 'b') {
                    e.preventDefault();
                    RichText.wrapSelection(this, '**', '**', 'טקסט מודגש');
                } else if (k === 'i') {
                    e.preventDefault();
                    RichText.wrapSelection(this, '*', '*', 'טקסט נטוי');
                } else if (k === 'u') {
                    e.preventDefault();
                    RichText.wrapSelection(this, '__', '__', 'קו תחתון');
                }
            }
        });
    }
};

var SaveHelper = {
    failMessage:function (prefix, xhr) {
        var reason = 'שגיאת תקשורת עם השרת';
        if (xhr && (xhr.status == 413 || xhr.status == 414)) {
            reason = 'הטקסט ארוך מדי';
        } else if (xhr && xhr.status) {
            reason = 'שגיאת שרת (' + xhr.status + ')';
        }
        return prefix + ': ' + reason + '. הנתונים לא נשמרו.';
    }
};

var GarminMerge = {
    parseQuery:function (query) {
        var match = String(query || '').match(/[?&]mergeGarmin=([^&]*)/);
        if (!match) return null;
        var value = match[1];
        return {
            ids:/^\d+(?:(?:,|%2c)\d+)*$/i.test(value) ? value.replace(/%2c/ig, ',').split(',') : null,
            cleanQuery:query.replace(/([?&])mergeGarmin=[^&]*&?/, '$1').replace(/[?&]$/, '')
        };
    },
    supportsExtraDistance:function (runType) {
        return $.inArray(Number(runType), [
            EventTypes.RECOVERY_RUN, EventTypes.OTHER_SPORT, EventTypes.EVENT_CANCELED,
            EventTypes.REST_DAY, EventTypes.POWER, EventTypes.SWIMMING,
            EventTypes.CROSSFIT, EventTypes.PILATES_REFORMER
        ]) === -1;
    },
    distanceKmFromMeters:function (meters) {
        return Math.round((Number(meters) + 1e-8) / 10) / 100;
    },
    summarizeActivities:function (activities, extraIds) {
        var result = { distance_km:0, extra_distance_km:0, duration_sec:0, avg_hr:0, max_hr:0, elevation_m:0 };
        var mainMeters = 0, extraMeters = 0, hrTotal = 0, hrSeconds = 0;
        $.each(activities, function (_, activity) {
            var meters = Number(activity.distance_meters);
            if ($.inArray(Number(activity.id), extraIds) !== -1) {
                extraMeters += meters;
                return;
            }
            mainMeters += meters;
            var duration = Number(activity.duration_sec);
            result.duration_sec += duration;
            if (Number(activity.avg_hr) > 0 && duration > 0) {
                hrTotal += Number(activity.avg_hr) * duration;
                hrSeconds += duration;
            }
            result.max_hr = Math.max(result.max_hr, Number(activity.max_hr));
            result.elevation_m += Number(activity.elevation_m);
        });
        result.distance_km = GarminMerge.distanceKmFromMeters(mainMeters);
        result.extra_distance_km = GarminMerge.distanceKmFromMeters(extraMeters);
        result.avg_hr = hrSeconds ? Math.round(hrTotal / hrSeconds) : 0;
        return result;
    }
};

var Calendar = {

    init:function () {
        var isMobileView = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
        var $cal = $('#calendar');

        if (isMobileView) {
            $cal.addClass('fc-mobile-measuring');
            $cal[0].style.setProperty('width', '1015px', 'important');
        }

        $cal.fullCalendar({
            header:{
                left:'next,prev today customDate',
                center:'',
                right:'title'
            },
            editable:false,
            lazyFetching:false,
            events:function (start, end, callback) {
                Calendar.fetchEvents(start, end, callback);
            },
            eventClick:function (calEvent, jsEvent, view) {
                Calendar.handleClickEvent(calEvent, jsEvent, view);
            },
            dayClick:function (date, allDay, jsEvent, view) {
                Calendar.handleClickDay(date, allDay, jsEvent, view);
            },
            viewDisplay:function () {
                Calendar.syncMobileGridLayout();
                Calendar.scrollMobileToToday();
                Calendar.normalizeWeeklyTotalBadges();
            },
            eventAfterAllRender:function () {
                Calendar.syncMobileGridLayout();
                Calendar.normalizeWeeklyTotalBadges();
            }
        });

        Calendar.attachWeeklyTotalsObserver();

        if (isMobileView) {
            $cal[0].style.removeProperty('width');
            $cal.removeClass('fc-mobile-measuring');
        }

        $(window).off('resize.fc');

        EventDialog.init();
    },

    syncMobileGridLayout:function () {
        if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches) {
            return;
        }
        $('#calendar .fc-border-separate th, #calendar .fc-border-separate td').css('width', '');
    },

    scrollMobileToToday:function () {
        if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches) {
            return;
        }
        setTimeout(function () {
            var $scroller = $('#calendar');
            var $today = $scroller.find('.fc-today').first();
            if ($scroller.length && $today.length) {
                var scrollerRect = $scroller[0].getBoundingClientRect();
                var todayRect = $today[0].getBoundingClientRect();
                var delta = (todayRect.left - scrollerRect.left) - ((scrollerRect.width - todayRect.width) / 2);
                $scroller[0].scrollLeft += delta;
            }
        }, 80);
    },

    formatWeeklyTotalBadge:function (rawVal) {
        if (rawVal == null) return '';
        var str = $.trim(String(rawVal));
        if (str === '') return '';
        // חילוץ המספר מתוך התווית (למשל "73.000" -> "73.0" או "73.00" בהתאם להגדרת הרץ, ללא אפס שלישי מיותר מ-DECIMAL(7,3))
        var m = str.match(/^(-?\d+(?:\.\d+)?)(.*)$/);
        if (!m) return str;
        var num = parseFloat(m[1]);
        if (isNaN(num)) return str;
        return EventFormatter.formatKmValue(num) + (m[2] || '');
    },

    normalizeWeeklyTotalBadges:function () {
        $('#calendar span.week-total-distance').each(function (_, el) {
            var cur = $.trim($(el).text());
            if (!cur) return;
            var formatted = Calendar.formatWeeklyTotalBadge(cur);
            if (formatted !== cur) {
                $(el).text(formatted);
            }
        });
    },

    attachWeeklyTotalsObserver:function () {
        if (Calendar._weeklyObserverAttached) return;
        Calendar._weeklyObserverAttached = true;

        $(document).ajaxComplete(function (_ev, _xhr, settings) {
            if (settings && settings.url && settings.url.indexOf('get_weekly_totals.php') !== -1) {
                Calendar.normalizeWeeklyTotalBadges();
                setTimeout(Calendar.normalizeWeeklyTotalBadges, 0);
            }
        });

        var calEl = document.getElementById('calendar');
        if (calEl && window.MutationObserver) {
            var obs = new MutationObserver(function () {
                Calendar.normalizeWeeklyTotalBadges();
            });
            obs.observe(calEl, { childList: true, subtree: true, characterData: true });
        }
    },

    refreshWeeklyTotals:function () {
        if (!$.fn.fullCalendar || !$('#calendar').length) {
            return;
        }
        var view = $('#calendar').fullCalendar('getView');
        if (!view || !view.visStart || !view.visEnd) {
            return;
        }
        var the_member_id = $('#users').val();
        if (!the_member_id) {
            return;
        }
        var weekends = [];
        var cursor = new Date(view.visStart.getTime());
        cursor.setHours(12, 0, 0, 0);
        var endLimit = new Date(view.visEnd.getTime());
        endLimit.setHours(12, 0, 0, 0);

        while (cursor < endLimit) {
            if (cursor.getDay() === 6) {
                weekends.push(cursor.getFullYear() + '-' + (cursor.getMonth() + 1) + '-' + cursor.getDate());
            }
            cursor.setDate(cursor.getDate() + 1);
        }
        if (!weekends.length) {
            return;
        }

        $.ajax({
            url: 'php/get_weekly_totals.php',
            dataType: 'text',
            cache: false,
            data: {
                request: JSON.stringify({
                    member_id: the_member_id,
                    weekends: weekends
                })
            },
            success: function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode != STATUS_ERR && doc.data) {
                    $('#calendar span.week-total-distance').each(function (i, el) {
                        el.innerHTML = (doc.data[i] == null) ? '' : Calendar.formatWeeklyTotalBadge(doc.data[i]);
                    });
                }
            }
        });
    },

    initMobileAgenda:function () {
        if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches) {
            return;
        }

        var today = new Date();
        $('#mobileAgendaDatePicker').val(Calendar.mobileDateValue(today));

        $('#mobileAgendaAdd').click(function () {
            var selectedDate = $('#mobileAgendaDatePicker').val();
            var date = selectedDate ? Calendar.mobileDateToDate(selectedDate) : today;
            Calendar.handleClickDay(date, true, null, null);
        });

        Calendar.mobileMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        $('#mobileAgendaPrev').click(function () {
            Calendar.shiftMobileMonth(-1);
        });
        $('#mobileAgendaNext').click(function () {
            Calendar.shiftMobileMonth(1);
        });
        $('#mobileAgendaMonth').change(function () {
            var parts = $(this).val().split('-');
            if (parts.length != 2) {
                return;
            }
            Calendar.mobileMonth = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
            Calendar.refreshMobileAgenda();
        });

        Calendar.refreshMobileAgenda();
    },

    shiftMobileMonth:function (delta) {
        var month = Calendar.mobileMonth;
        Calendar.mobileMonth = new Date(month.getFullYear(), month.getMonth() + delta, 1);
        Calendar.refreshMobileAgenda();
    },

    refreshMobileAgenda:function () {
        if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches || !Calendar.mobileMonth) {
            return;
        }

        var start = new Date(Calendar.mobileMonth.getTime());
        var end = new Date(start.getFullYear(), start.getMonth() + 1, 1);
        var monthValue = start.getFullYear() + '-' + (start.getMonth() < 9 ? '0' : '') + (start.getMonth() + 1);
        $('#mobileAgendaMonth').val(monthValue);

        Calendar.fetchMobileEvents(start, end);
    },

    fetchMobileEvents:function (start, end) {
        if (!Calendar.hasValidDateRange(start, end)) {
            $('#mobileAgendaList').html('<p class="mobileAgendaState">טעינת האימונים נכשלה</p>');
            return;
        }

        var memberIdForAgenda = $('#users').val();
        if (!memberIdForAgenda) {
            $('#mobileAgendaList').html('<p class="mobileAgendaState">טוען את האימונים...</p>');
            return;
        }

        $('#mobileAgendaList').html('<p class="mobileAgendaState">טוען את האימונים...</p>');
        $.ajax({
            url:'php/get_events.php',
            dataType:'text',
            data:{
                start:Math.round(start.getTime() / 1000),
                end:Math.round(end.getTime() / 1000),
                member_id:memberIdForAgenda
            },
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    $('#mobileAgendaList').html('<p class="mobileAgendaState">טעינת האימונים נכשלה</p>');
                    return;
                }
                Calendar.renderMobileAgenda(doc.data || []);
            },
            error:function () {
                $('#mobileAgendaList').html('<p class="mobileAgendaState">טעינת האימונים נכשלה</p>');
            }
        });
    },

    renderMobileAgenda:function (events) {
        var agenda = $('#mobileAgendaList');
        agenda.empty();

        if (!events.length) {
            agenda.html('<p class="mobileAgendaEmpty">אין אימונים להצגה</p>');
            return;
        }

        events = events.slice().sort(function (a, b) {
            var aStart = String(a.start || ''), bStart = String(b.start || '');
            return aStart < bStart ? 1 : (aStart > bStart ? -1 : (b.id - a.id));
        });

        var currentDate = '';
        var renderedEvents = 0;
        $.each(events, function (index, item) {
            if (!item.start) {
                return;
            }
            var eventDate = new Date(item.start.replace(' ', 'T'));
            if (isNaN(eventDate.getTime())) {
                return;
            }
            var dateKey = eventDate.getFullYear() + '-' + eventDate.getMonth() + '-' + eventDate.getDate();
            if (dateKey != currentDate) {
                currentDate = dateKey;
                var dateHeader = $('<div class="mobileAgendaDate"></div>');
                dateHeader.append($('<h3></h3>').text(Calendar.formatMobileDate(eventDate)));
                var addButton = $('<button type="button" class="mobileAgendaDateAdd">הוספה</button>');
                addButton.click(function () {
                    Calendar.handleClickDay(eventDate, true, null, null);
                });
                dateHeader.append(addButton);
                agenda.append(dateHeader);
            }

            var mobileEvent = {
                event_id:item.id,
                title:item.type,
                start:item.start,
                member_id:$('#users').val(),
                color:'#ffffff',
                borderColor:'#1f6f78'
            };
            if (EVENT_TYPES_ATTRIBUTES[item.run_type_id]) {
                mobileEvent.color = Calendar.getEventColor(item.run_type_id);
                mobileEvent.borderColor = Calendar.getEventBorderColor(item.run_type_id);
            }
            var mobileSummary = Calendar.getMobileEventSummary(item);
            var eventButton = $('<button type="button" class="mobileAgendaEvent"></button>');
            eventButton.css({'background-color': mobileEvent.color, 'border-right-color': mobileEvent.borderColor});
            eventButton.append($('<span class="mobileAgendaEventTitle"></span>').text(mobileSummary.title));
            if (mobileSummary.meta) {
                eventButton.append($('<span class="mobileAgendaEventMeta"></span>').text(mobileSummary.meta));
            }
            if (mobileSummary.notes) {
                RichText.injectStyles();
                var $mobNotes = $('<span class="mobileAgendaEventNotes"></span>').html(Utils.safeRichHtml(mobileSummary.notes));
                $mobNotes.find('a.rl_rich_link').on('click', function (ev) { ev.stopPropagation(); });
                eventButton.append($mobNotes);
            }
            eventButton.click(function () {
                Calendar.handleClickEvent(mobileEvent, null, null);
            });
            agenda.append(eventButton);
            renderedEvents++;
        });

        if (!renderedEvents) {
            agenda.html('<p class="mobileAgendaEmpty">אין אימונים להצגה</p>');
        }
    },

    formatMobileDate:function (date) {
        var days = ['ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת'];
        var day = date.getDate();
        var month = date.getMonth() + 1;
        return days[date.getDay()] + ', ' + day + '/' + month;
    },

    mobileDateToDate:function (value) {
        var parts = value.split('-');
        return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    },

    mobileDateValue:function (date) {
        var month = date.getMonth() + 1;
        var day = date.getDate();
        return date.getFullYear() + '-' + (month < 10 ? '0' : '') + month + '-' + (day < 10 ? '0' : '') + day;
    },

    getMobileEventSummary:function (event) {
        var distance = EventFormatter.getTotalDistance(event.warmup_distance, event.run_distance, event.cooldown_distance, event.run_type_id);
        var distanceAndPace = EventFormatter.getRunDistanceAndPace(event.warmup_distance, event.run_distance, event.cooldown_distance, event.run_time, event.run_type_id);
        var metaParts = [];

        if (distance != null) {
            metaParts.push(distance);
        }
        if (distanceAndPace != null && distanceAndPace !== '') {
            metaParts.push($.trim(distanceAndPace));
        }

        return {
            title:event.type,
            meta:metaParts.join(' '),
            notes:event.notes || ''
        };
    },

    init2:function () {
        $('#calendar').fullCalendar({
            header:{
                left:'next,prev today customDate',
                center:'',
                right:'title'
            },
            defaultView: 'basicWeek',
            editable:false,
            lazyFetching:false,
            events:function (start, end, callback) {
                Calendar.fetchEvents2(start, end, callback);
            }
        });
    },

    hasValidDateRange:function (start, end) {
        return !!start && !!end && start instanceof Date && end instanceof Date && !isNaN(start.getTime()) && !isNaN(end.getTime());
    },

    fetchEvents:function (start, end, callback) {
        if (!Calendar.hasValidDateRange(start, end)) {
            if (callback) {
                callback([]);
            }
            return;
        }

        var the_member_id = $("#users").val();
        $.ajax({
            url:'php/get_events.php',
            dataType:'text',
            data:{
                start:Math.round(start.getTime() / 1000),
                end:Math.round(end.getTime() / 1000),
                member_id:the_member_id
            },
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch event failed - " + doc.status.emessage);
                } else {
                    var events = [];
                    $.each(doc.data, function (index, item) {
                        events.push({
                            event_id:item.id,
                            title:Calendar.getEventTitle(item),
                            start:item.start,
                            member_id:the_member_id,
                            color:Calendar.getEventColor(item.run_type_id),
                            borderColor:Calendar.getEventBorderColor(item.run_type_id)
                        });
                    });
                    callback(events);
                }
            }
        });
    },

    fetchEvents2:function (start, end, callback) {
        if (!Calendar.hasValidDateRange(start, end)) {
            if (callback) {
                callback([]);
            }
            return;
        }

        $.ajax({
            url:'php/get_team_events.php',
            dataType:'text',
            data:{
                start:Math.round(start.getTime() / 1000),
                end:Math.round(end.getTime() / 1000)
            },
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch event failed - " + doc.status.emessage);
                } else {
                    var events = [];
                    $.each(doc.data, function (index, item) {
                        events.push({
                            event_id:item.id,
                            title:Calendar.getEventTitle(item),
                            start:item.start,
                            member_id:the_member_id,
                            color:Calendar.getEventColor(item.run_type_id),
                            borderColor:Calendar.getEventBorderColor(item.run_type_id)
                        });
                    });
                    callback(events);
                }
            }
        });
    },

    openWorkoutDialog:function () {
        $(this).parent('.ui-dialog').addClass('workoutDialogOpen');
    },

    closeWorkoutDialog:function () {
        $(this).parent('.ui-dialog').removeClass('workoutDialogOpen');
    },

    handleClickEvent:function (calEvent, jsEvent, view) {

        if ($('#users').val() != memberId) {
            return;
        }

        EventDialog.reset(true);
        $('#create_update_event_dialog').dialog({
            height:550,
            width:500,
            title:'הוספת/עדכון אימון',
            dialogClass:'mobileWorkoutDialog',
            open:Calendar.openWorkoutDialog,
            close:Calendar.closeWorkoutDialog,
            show:{
                effect:'drop',
                direction:'rtl'
            },
            buttons:{
                "אשר":function () {
                    var event_fields_data = EventDialog.getData();
                    if (event_fields_data != null) {
                        var $eventDialog = $(this);
                        event_fields_data = Calendar.appendIdentityFields(event_fields_data, calEvent);
                        var event_fields_str = JSON.stringify(event_fields_data);
                        $.ajax({
                            url:'php/update_event.php',
                            type:'POST',
                            dataType:'text',
                            data:{
                                event_fields:event_fields_str
                            },
                            success:function (txt) {
                                var doc = Utils.parseJSON(txt);
                                if (doc.status.ecode == STATUS_ERR) {
                                    alert("Update failed: "
                                        + doc.status.emessage);
                                } else {
                                    $eventDialog.dialog("close");
                                    $('#calendar').fullCalendar('refetchEvents');
                                    Calendar.refreshWeeklyTotals();
                                    Calendar.refreshMobileAgenda();
                                    if (typeof refreshDashboardMetrics === 'function') {
                                        refreshDashboardMetrics();
                                    }
                                }
                            },
                            error:function (xhr) {
                                alert(SaveHelper.failMessage('העדכון נכשל', xhr));
                            }
                        });
                    }
                },
                "מחק":function () {
                    $("#delete_dialog").dialog({
                        dialogClass:'modernDialog',
                        buttons:{
                            "אשר":function () {
                                $.ajax({
                                    url:'php/delete_event.php',
                                    dataType:'text',
                                    data:{
                                        event_id:calEvent.event_id,
                                        member_id:calEvent.member_id
                                    },
                                    success:function (txt) {
                                        var doc = Utils.parseJSON(txt);
                                        if (doc.status.ecode == STATUS_ERR) {
                                            alert("Deletion failed: "
                                                + doc.status.emessage);
                                        } else {
                                            $('#calendar').fullCalendar('refetchEvents');
                                            Calendar.refreshWeeklyTotals();
                                            Calendar.refreshMobileAgenda();
                                            if (typeof refreshDashboardMetrics === 'function') {
                                                refreshDashboardMetrics();
                                            }
                                        }
                                    },
                                    error:function (xhr) {
                                        alert(SaveHelper.failMessage('מחיקת האימון נכשלה', xhr));
                                    }
                                });
                                $('#create_update_event_dialog').dialog('close');
                                $(this).dialog("close");
                            },
                            "סגור":function () {
                                $(this).dialog("close");
                            }
                        }
                    });
                    $('#delete_dialog').css('background-color', '#feffe5');
                    $("#delete_dialog").dialog("open");
                },
                "סגור":function () {
                    $(this).dialog("close");
                }
            }
        });
        $('#create_update_event_dialog').css('background-color', '#feffe5');
        EventDialog.setData(calEvent);
        $("#create_update_event_dialog").dialog("open").parent('.ui-dialog').addClass('mobileWorkoutDialog');
    },

    openGarminPendingDialog:function (pendingItem, defaultShoeId) {
        if ($('#run_types option').length === 0) {
            EventDialog.init();
        }
        if ($('#users').length && $('#users').val() != memberId) {
            $('#users').val(memberId).trigger('change');
        }

        var parts = String(pendingItem.run_day || '').split('-');
        var jsDate = (parts.length === 3)
            ? new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10))
            : new Date();
        var the_date = Time.hebDateToSqlDate(Time.jsDateToHebDate(jsDate));
        var isSubmittingGarmin = false;

        EventDialog.reset();
        var pendingIds = pendingItem.pending_ids
            ? $.map(pendingItem.pending_ids, function (id) { return Number(id); })
            : [];
        if (pendingIds.length) {
            EventDialog.forceTwoDecimalDistance = true;
            EventDialog.configureDistanceInputForMode(false);
            if (!window.matchMedia || !window.matchMedia('(max-width: 767px)').matches) {
                $('#extra_run_distance').unmask().mask(EventDialog.getDistanceMaskPattern(), {placeholder:'0'});
            }
            $('#extra_run_distance').val(EventDialog.getZeroDistanceString());
        }
        $('#create_update_event_dialog').dialog({
            height: 550,
            width: 500,
            title: (pendingIds.length ? 'אישור אימונים ממוזגים' : 'אישור והשלמת אימון משעון Garmin') + ' (' + Time.jsDateToHebDate(jsDate) + ')',
            dialogClass: 'mobileWorkoutDialog',
            open: Calendar.openWorkoutDialog,
            close: Calendar.closeWorkoutDialog,
            show: { effect: 'drop', direction: 'rtl' },
            buttons: {
                "אשר": function () {
                    if (isSubmittingGarmin) {
                        return;
                    }
                    if ($('#garmin_merge_extra input:checked').length && !GarminMerge.supportsExtraDistance($('#run_types').val())) {
                        alert('יש לבחור סוג אימון התומך בתוספת מרחק או לבטל את סימון אימוני החימום והשחרור.');
                        return;
                    }
                    var event_fields_data = EventDialog.getData();
                    if (event_fields_data != null) {
                        isSubmittingGarmin = true;
                        var $eventDialog = $(this);
                        event_fields_data.date = the_date;
                        event_fields_data.runner_id = memberId;
                        var requestData = { event_fields: JSON.stringify(event_fields_data) };
                        if (pendingIds.length) requestData.garmin_merge_ids = JSON.stringify(pendingIds);
                        $.ajax({
                            url: 'php/create_event.php',
                            type: 'POST',
                            dataType: 'text',
                            data: requestData,
                            success: function (txt) {
                                var doc = Utils.parseJSON(txt);
                                if (doc.status.ecode == STATUS_ERR) {
                                    isSubmittingGarmin = false;
                                    alert("Create failed: " + doc.status.emessage);
                                } else {
                                    if (window.gGarminPendingCache && window.gGarminPendingCache.items) {
                                        window.gGarminPendingCache.items = $.grep(window.gGarminPendingCache.items, function (it) {
                                            return pendingIds.length
                                                ? $.inArray(Number(it.id), pendingIds) === -1
                                                : Number(it.id) !== Number(pendingItem.id);
                                        });
                                    }
                                    $eventDialog.dialog("close");

                                    var refreshPendingBanner = function () {
                                        if (typeof window.refreshGarminPendingBanner === 'function') {
                                            window.refreshGarminPendingBanner(pendingIds.length > 0);
                                        }
                                    };
                                    if (pendingIds.length) {
                                        refreshPendingBanner();
                                    } else {
                                        $.post('php/garmin_pending_api.php', {
                                            action: 'mark_approved',
                                            pending_id: pendingItem.id
                                        }).always(refreshPendingBanner);
                                    }

                                    if ($.fn.fullCalendar && $('#calendar').length) {
                                        $('#calendar').fullCalendar('gotoDate', jsDate.getFullYear(), jsDate.getMonth(), jsDate.getDate());
                                        $('#calendar').fullCalendar('refetchEvents');
                                    }
                                    Calendar.refreshWeeklyTotals();
                                    if (Calendar.mobileMonth) {
                                        Calendar.mobileMonth = new Date(jsDate.getFullYear(), jsDate.getMonth(), 1);
                                    }
                                    Calendar.refreshMobileAgenda();
                                    if (typeof refreshDashboardMetrics === 'function') {
                                        refreshDashboardMetrics();
                                    }
                                }
                            },
                            error: function (xhr) {
                                isSubmittingGarmin = false;
                                alert(SaveHelper.failMessage('היצירה נכשלה', xhr));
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

        // אם לא נמצאה נעל משויכת לסוג האימון המוצע, נשתמש בנעל ברירת המחדל מהשרת
        if (Number($('#shoeSelect').val()) === NOT_SELECTED && defaultShoeId && defaultShoeId > 0) {
            SelectUtils.makeSelection('shoeSelect', defaultShoeId);
            if (Number($('#extraShoeSelect').val()) === NOT_SELECTED) {
                SelectUtils.makeSelection('extraShoeSelect', defaultShoeId);
            }
        }

        var distNum = parseFloat(pendingItem.distance_km) || 0;
        if (Number(suggestedType) === EventTypes.SWIMMING) {
            $('#run_distance').val(String(Math.round(distNum * 1000)));
        } else {
            $('#run_distance').val(EventDialog.formatDistanceForInput(distNum));
        }
        $('#run_time').val(Time.convertSecondsToHMMSS(parseInt(pendingItem.duration_sec, 10) || 0));
        $('#pulse').val(parseInt(pendingItem.avg_hr, 10) || 0);
        $('#max_pulse').val(parseInt(pendingItem.max_hr, 10) || 0);
        $('#elevation').val(parseInt(pendingItem.elevation_m, 10) || 0);

        if (pendingIds.length && pendingItem.activities) {
            var $extraSessions = $('<fieldset id="garmin_merge_extra"></fieldset>');
            $extraSessions.append($('<legend></legend>').text('אימונים לתוספת מרחק (חימום ושחרור)'));
            $extraSessions.append($('<div class="rl_garmin_extra_help"></div>').text('סימון משנה את המרחקים, הזמן והמדדים לפי האימונים שנבחרו.'));
            var $extraHint = $('<div class="rl_garmin_extra_hint"></div>').appendTo($extraSessions);
            $.each(pendingItem.activities, function (_, activity) {
                var name = activity.activity_name || 'אימון Garmin';
                var time = String(activity.start_time_local || '').substr(11, 5);
                var distance = GarminMerge.distanceKmFromMeters(activity.distance_meters).toFixed(2) + ' ק״מ';
                var $label = $('<label class="rl_garmin_extra_item"></label>');
                var $check = $('<input type="checkbox">').val(activity.id);
                var $details = $('<span class="rl_garmin_extra_details"></span>');
                $details.append($('<bdi dir="auto"></bdi>').text(name));
                $details.append($('<span dir="ltr"></span>').text((time ? time + ' • ' : '') + distance));
                $label.append($check).append($details).appendTo($extraSessions);
            });
            $('#type_pulse').after($extraSessions);

            function selectedExtraIds() {
                return $('#garmin_merge_extra input:checked').map(function () { return Number(this.value); }).get();
            }
            function updateExtraAvailability() {
                var allowed = GarminMerge.supportsExtraDistance($('#run_types').val());
                $extraSessions.find('input').each(function () { this.disabled = !allowed && !this.checked; });
                $extraHint.text(allowed ? '' : 'בחרו סוג אימון התומך בתוספת מרחק. ניתן לבטל סימונים קיימים.');
            }
            $extraSessions.on('change', 'input', function () {
                var summary = GarminMerge.summarizeActivities(pendingItem.activities, selectedExtraIds());
                var isSwim = Number($('#run_types').val()) === EventTypes.SWIMMING;
                $('#run_distance').val(isSwim ? String(Math.round(summary.distance_km * 1000)) : EventDialog.formatDistanceForInput(summary.distance_km));
                $('#extra_run_distance').val(EventDialog.formatDistanceForInput(summary.extra_distance_km));
                $('#run_time').val(Time.convertSecondsToHMMSS(summary.duration_sec));
                $('#pulse').val(summary.avg_hr);
                $('#max_pulse').val(summary.max_hr);
                $('#elevation').val(summary.elevation_m);
                EventDialog.calculatePace();
                updateExtraAvailability();
            });
            $('#run_types').on('change.garminMerge', updateExtraAvailability);
            updateExtraAvailability();
        }

        var noteLines = [];
        if (pendingItem.activity_name) noteLines.push(pendingItem.activity_name);
        if (pendingItem.laps_summary) noteLines.push(pendingItem.laps_summary);
        $('#notes').val(noteLines.join('\n')).trigger('input');

        EventDialog.calculatePace();
        $('#create_update_event_dialog').css('background-color', '#feffe5');
        $("#create_update_event_dialog").dialog("open").parent('.ui-dialog').addClass('mobileWorkoutDialog');
    },

    handleClickDay:function (date, allDay, jsEvent, view) {

        if ($('#users').val() != memberId) {
            return;
        }

        var the_date = Time.hebDateToSqlDate(Time.jsDateToHebDate(date));

        EventDialog.reset();
        $('#create_update_event_dialog').dialog(
            {
                height:550,
                width:500,
                title:'הוספת/עדכון אימון',
                dialogClass:'mobileWorkoutDialog',
                open:Calendar.openWorkoutDialog,
                close:Calendar.closeWorkoutDialog,
                show:{
                    effect:'drop',
                    direction:'rtl'
                },
                buttons:{
                    "אשר":function () {
                        var event_fields_data = EventDialog.getData();
                        if (event_fields_data != null) {
                            var $eventDialog = $(this);
                            event_fields_data.date = the_date;
                            var event_fields_str = JSON.stringify(event_fields_data);
                            $.ajax({
                                url:'php/create_event.php',
                                type:'POST',
                                dataType:'text',
                                data:{
                                    event_fields:event_fields_str
                                },
                                success:function (txt) {
                                    var doc = Utils.parseJSON(txt);
                                    if (doc.status.ecode == STATUS_ERR) {
                                        alert("Create failed: "
                                            + doc.status.emessage);
                                    } else {
                                        $eventDialog.dialog("close");
                                        $('#calendar').fullCalendar('refetchEvents');
                                        Calendar.refreshWeeklyTotals();
                                        Calendar.refreshMobileAgenda();
                                        if (typeof refreshDashboardMetrics === 'function') {
                                            refreshDashboardMetrics();
                                        }
                                    }
                                },
                                error:function (xhr) {
                                    alert(SaveHelper.failMessage('היצירה נכשלה', xhr));
                                }
                            });
                        }
                    },
                    "סגור":function () {
                        $(this).dialog("close");
                    }
                }
            });
        $('#create_update_event_dialog').css('background-color', '#feffe5');
        $("#create_update_event_dialog").dialog("open").parent('.ui-dialog').addClass('mobileWorkoutDialog');
    },

    appendIdentityFields:function (eventFields, calEvent) {
        eventFields.event_id = calEvent.event_id;
        eventFields.member_id = calEvent.member_id;
        return eventFields;
    },

    getEventTitle:function (event) {
        var eventType = event.type;
        var eventTotalDistance = EventFormatter.getTotalDistance(event.warmup_distance, event.run_distance, event.cooldown_distance, event.run_type_id);
        var runDistanceAndPace = EventFormatter.getRunDistanceAndPace(event.warmup_distance, event.run_distance, event.cooldown_distance, event.run_time, event.run_type_id);
        var notes = event.notes;

        var eventTitle = '<span class="runlogEventTitle">' + Utils.attrEscape(eventType) + '</span>';
        if (eventTotalDistance != null) {
            eventTitle += '<br>' + eventTotalDistance;
            if (runDistanceAndPace != null) {
                eventTitle += ' ' + runDistanceAndPace;
            }
        } else if (runDistanceAndPace != null) {
            eventTitle += '<br>' + $.trim(runDistanceAndPace);
        }

        if (notes != null && notes != '') {
            RichText.injectStyles();
            if (eventTotalDistance != null || runDistanceAndPace != null) {
                eventTitle += '<div class="runlogEventSeparator"></div>';
            }
            else {
                eventTitle += '<br>';
            }
            eventTitle += Utils.safeRichHtml(notes);
        }

        return eventTitle;
    },

    getEventColor:function (eventType) {
        return EVENT_TYPES_ATTRIBUTES[eventType] ? EVENT_TYPES_ATTRIBUTES[eventType].getColor() : '#ffffff';
    },

    getEventBorderColor:function (eventType) {
        return EVENT_TYPES_ATTRIBUTES[eventType] ? EVENT_TYPES_ATTRIBUTES[eventType].getBorderColor() : '#e0e0e0';
    },

    getFeedEventHtml: function(event) {

        var runnerName = Utils.attrEscape(event.name || '');
        var pulse = parseInt(event.pulse, 10) || 0;
        var elevation = parseInt(event.elevation, 10) || 0;
        var rpe = event.rpe != null ? Utils.attrEscape(event.rpe) : null;
        var weightNum = parseFloat(event.weight) || 0;
        var weight = weightNum > 0 ? Utils.attrEscape(event.weight) : 0;
        var run_time = event.HourAndMinutes != null ? Utils.attrEscape(event.HourAndMinutes) : '00:00';
        var eventTypeName = Utils.attrEscape(event.type || '');
        var eventTotalDistance = EventFormatter.getTotalDistance(event.warmup_distance, event.run_distance, event.cooldown_distance, event.run_type_id);
        var runDistanceAndPace = EventFormatter.getRunDistanceAndPace(event.warmup_distance, event.run_distance, event.cooldown_distance, event.run_time, event.run_type_id);
        var notes = event.notes != null ? Utils.safeFeedHtml(event.notes) : '';

        var html = '';
        html += "<div style=\"font-weight:bold;\">";
        html += "<span>" + runnerName + ", </span>";
        html += "<span>" + eventTypeName + "</span>";
        if (eventTotalDistance != null)
        {
            html += ": <span>" + Utils.attrEscape(eventTotalDistance) + "</span>";
        }

        if (pulse !== 0)
        {
            html += " - דופק: <span>" + pulse + "</span>  ";
        }
        if (elevation !== 0)
        {
            html += " - טיפוס: <span>" + elevation + " מ'</span>  ";
        }
        if (rpe != null && rpe !== '' && Number(event.run_type_id) !== EventTypes.CROSSFIT && Number(event.run_type_id) !== EventTypes.SWIMMING && Number(event.run_type_id) !== EventTypes.PILATES_REFORMER)
        {
            html += " - מאמץ: <span>" + rpe + "</span>  ";
        }
        if (weight !== 0)
        {
            html += " - משקל: <span>" + weight + " קג'</span>  ";
        }

        html += "</div>";

        if (runDistanceAndPace != null)
        {
            html += "<div><span>" + Utils.attrEscape(runDistanceAndPace) + "</span></div>";
        }

        if (run_time && run_time !== "00:00")
        {
            html += "<div style=\"font-weight:bold;\">";
            html += "<div><span> שעה: <span>" + run_time + "</span></span></div>";
            html += "</div>";
        }

        html += "<div style=\"font-weight:normal;\">";
        if (notes !== '')
        {
            html += "<div><span>" + notes + "</span></div>";
        }

        html += "</div>";
        return html;
    }
};

var EventFormatter = {
    formatKmValue:function (val) {
        var num = parseFloat(val);
        if (isNaN(num)) return '0.0';
        var hasHundredths = (Math.round(num * 100) % 10) !== 0;
        var preferTwo = hasHundredths || (!!window.gTwoDecimalDistance && (!$('#users').length || typeof memberId === 'undefined' || String($('#users').val()) === String(memberId)) && !$('#feed').length);
        return num.toFixed(preferTwo ? 2 : 1);
    },

    getTotalDistance:function (warmupDistance, runDistance, cooldownDistance, runTypeId) {

        runTypeId = Number(runTypeId);
        var dist = parseFloat(runDistance);

        if (runTypeId == EventTypes.SWIMMING) {
            if (isNaN(dist) || dist <= 0) {
                return null;
            }
            return Math.round(dist * 1000) + ' מ׳';
        }

        if (runTypeId == EventTypes.CROSSFIT) {
            if (isNaN(dist) || dist < 0.01) {
                return null;
            }
            return EventFormatter.formatKmValue(dist) + ' ק"מ ריצה';
        }

        if (isNaN(dist) || dist < 0.01 || runTypeId == EventTypes.OTHER_SPORT || runTypeId == EventTypes.REST_DAY || runTypeId == EventTypes.EVENT_CANCELED || runTypeId == EventTypes.POWER || runTypeId == EventTypes.PILATES_REFORMER) {
            return null;
        }
        else {
            return EventFormatter.formatKmValue(dist) + ' ק"מ';
        }
    },

    getRunDistanceAndPace:function (warmupDistance, runDistance, cooldownDistance, runTime, runTypeId) {

        runTypeId = Number(runTypeId);
        runTime = parseInt(runTime, 10) || 0;

        if (runTypeId == EventTypes.OTHER_SPORT || runTypeId == EventTypes.REST_DAY || runTypeId == EventTypes.EVENT_CANCELED || runTypeId == EventTypes.POWER) {
            return null;
        }

        var runTimeFormatted = null;
        if (runTime >= 3600) {
            runTimeFormatted = Time.convertSecondsToHMMSS(runTime);
        }
        else if (runTime > 0) {
            runTimeFormatted = Time.convertSecondsToMMSS(runTime);
        }

        // קרוספיט ופילאטיס מכשירים: הצגת משך זמן האימון הכולל (ללא חישוב קצב ריצה)
        if (runTypeId == EventTypes.CROSSFIT || runTypeId == EventTypes.PILATES_REFORMER) {
            return runTimeFormatted != null ? (' ב- ' + runTimeFormatted) : null;
        }

        var dist = parseFloat(runDistance);

        // שחייה: זמן אימון + קצב ל-100 מטר
        if (runTypeId == EventTypes.SWIMMING) {
            if (runTimeFormatted == null) {
                return null;
            }
            var swimOut = ' ב- ' + runTimeFormatted;
            if (!isNaN(dist) && dist > 0) {
                var meters = dist * 1000;
                var secPer100 = Math.round(runTime / (meters / 100));
                if (secPer100 > 0 && secPer100 < 3600) {
                    var sm = Math.floor(secPer100 / 60);
                    var ss = Time.paddWithZero(secPer100 % 60);
                    swimOut += ' (' + sm + ':' + ss + '/100מ׳)';
                }
            }
            return swimOut;
        }

        if (isNaN(dist) || dist < 0.01) {
            return null;
        }

        var warmupDist = parseFloat(warmupDistance);
        if (isNaN(warmupDist)) {
            warmupDist = 0;
        }

        var cooldownDist = parseFloat(cooldownDistance);
        if (isNaN(cooldownDist)) {
            cooldownDist = 0;
        }

        var runPace = Time.calculatePace(dist, runTime);
        var warmupOrCooldown = (warmupDist > 0 || cooldownDist > 0);
        var totalRunDistanceFormatted = '';
        if (warmupOrCooldown) {
            totalRunDistanceFormatted = EventFormatter.formatKmValue(warmupDist + dist + cooldownDist) + ' ק"מ';
        }

        var runDistanceAndPace = '';
        if (runTimeFormatted != null) {
            runDistanceAndPace += ' ב- ' + runTimeFormatted;
            if (runPace != null) {
                runDistanceAndPace += ' (' + runPace + ')';
            }

            if (warmupOrCooldown) {
                runDistanceAndPace += ' מתוך סה״כ ' + totalRunDistanceFormatted;
            }
        }
        else if (warmupOrCooldown) {
            runDistanceAndPace += ' מתוך סה״כ ' + totalRunDistanceFormatted;
        }

        return runDistanceAndPace;
    }
};

var EventDialog = {

    userShoesMeta: [],
    isEditingExisting: false,
    isLoadingExistingData: false,
    forceTwoDecimalDistance: false,
    shoesDetached: false,

    init:function () {
        this.initRunTypes();
        this.initRPE();
        this.initShoesAndCourses();
        $('#rpe').change(this.RPEChanged);
        $('#courseSelect').change(this.courseChanged);
        $('#raceSelect').change(this.raceChanged);
        EventDialog.shoesDetached = false;
        $('#shoeSelect').change(this.shoeChanged);
        $('#extraShoeSelect').change(this.extraShoeChanged);

        EventDialog.initNumericInputs();

        $('#main_run input[type="text"]').on('blur keyup change', this.calculatePace);
        $('#pulse').val('0');
		$('#max_pulse').val('0');
		$('#elevation').val('0');
 		$('#weight').mask('99.9', {placeholder:"0"});    
    },

    findAssignedShoeForRunType:function (runType) {
        runType = Number(runType);
        var list = EventDialog.userShoesMeta || [];
        for (var i = 0; i < list.length; i++) {
            var assigned = String(list[i].assigned_run_types || '');
            if (!assigned) continue;
            var parts = assigned.split(',');
            for (var j = 0; j < parts.length; j++) {
                if (parseInt(parts[j], 10) === runType) {
                    return list[i].value;
                }
            }
        }
        return null;
    },

    findWarmupDefaultShoe:function () {
        var list = EventDialog.userShoesMeta || [];
        for (var i = 0; i < list.length; i++) {
            if (Number(list[i].is_warmup_default) === 1) {
                return list[i].value;
            }
        }
        return null;
    },

    applyAutoShoeForRunType:function (runType) {
        if (EventDialog.isLoadingExistingData) {
            return;
        }
        runType = Number(runType);
        var nonShoeTypes = [
            EventTypes.OTHER_SPORT,
            EventTypes.REST_DAY,
            EventTypes.EVENT_CANCELED,
            EventTypes.POWER,
            EventTypes.SWIMMING,
            EventTypes.CROSSFIT,
            EventTypes.PILATES_REFORMER
        ];
        if ($.inArray(runType, nonShoeTypes) !== -1) {
            return;
        }
        if ($('#shoeSelect option').length === 0) {
            return;
        }

        // במצב עריכת אימון קיים: לא נדרוס נעל שכבר נשמרה באימון, אלא אם לא נבחרה נעל כלל
        if (EventDialog.isEditingExisting && Number($('#shoeSelect').val()) > 0) {
            return;
        }

        var matchedShoeId = EventDialog.findAssignedShoeForRunType(runType);
        var warmupDefaultId = EventDialog.findWarmupDefaultShoe();

        if (matchedShoeId != null) {
            $('#shoeSelect').show();
            $('#inactive_shoe').hide();
            SelectUtils.makeSelection('shoeSelect', matchedShoeId);
        }

        // בחירת נעל לחימום/שחרור:
        // אם המשתמש הגדיר נעל ברירת מחדל לחימום/שחרור - נבחר אותה אוטומטית בתוספת מרחק;
        // אחרת נעקוב אחרי נעל האימון המרכזי (כל עוד המשתמש לא הפריד ידנית)
        if (warmupDefaultId != null && (!EventDialog.shoesDetached || Number($('#extraShoeSelect').val()) === NOT_SELECTED)) {
            $('#extraShoeSelect').show();
            $('#inactive_extra_shoe').hide();
            SelectUtils.makeSelection('extraShoeSelect', warmupDefaultId);
        } else if (!EventDialog.shoesDetached && matchedShoeId != null) {
            $('#extraShoeSelect').show();
            $('#inactive_extra_shoe').hide();
            SelectUtils.makeSelection('extraShoeSelect', matchedShoeId);
        }
    },

    getDistanceDecimals:function () {
        return (window.gTwoDecimalDistance || EventDialog.forceTwoDecimalDistance) ? 2 : 1;
    },

    getDistanceMaskPattern:function () {
        return EventDialog.getDistanceDecimals() === 2 ? '99.99' : '99.9';
    },

    getZeroDistanceString:function () {
        return EventDialog.getDistanceDecimals() === 2 ? '00.00' : '00.0';
    },

    formatDistanceForInput:function (val) {
        var num = parseFloat(val);
        if (isNaN(num) || num < 0) num = 0;
        var maxAllowed = EventDialog.getDistanceDecimals() === 2 ? 99.99 : 99.9;
        if (num > maxAllowed) num = maxAllowed;
        var decs = EventDialog.getDistanceDecimals();
        var mobileQuery = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;
        var isMobile = mobileQuery && mobileQuery.matches;
        if (isMobile) {
            return num.toFixed(decs);
        }
        var fixedStr = num.toFixed(decs);
        return num < 10 ? ('0' + fixedStr) : fixedStr;
    },

    configureDistanceInputForMode:function (isSwimMeters) {
        var $dist = $('#run_distance');
        var mobileQuery = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;
        var isMobile = mobileQuery && mobileQuery.matches;
        var decs = EventDialog.getDistanceDecimals();

        $dist.unmask().off('.mobileNumeric').off('.swimMeters');

        if (isSwimMeters) {
            $dist.attr('placeholder', 'מטרים');
            $dist.on('focus.swimMeters', function () {
                if (this.value === '0' || this.value === '00.0' || this.value === '00.00') {
                    this.value = '';
                } else {
                    this.select();
                }
            }).on('input.swimMeters', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 5);
            });
            return;
        }

        $dist.removeAttr('placeholder');
        if (isMobile) {
            $dist.on('focus.mobileNumeric', function () {
                this.select();
            }).on('input.mobileNumeric', function () {
                var dCount = EventDialog.getDistanceDecimals();
                var minDigits = dCount + 1;
                var digitsAfterCursor = this.value.slice(this.selectionStart).replace(/\D/g, '').length;
                var digits = this.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 2 + dCount);
                while (digits.length < minDigits) {
                    digits = '0' + digits;
                }
                this.value = parseInt(digits.slice(0, -dCount), 10) + '.' + digits.slice(-dCount);
                var cursor = this.value.length;
                while (cursor > 0 && digitsAfterCursor > 0) {
                    cursor--;
                    if (/\d/.test(this.value.charAt(cursor))) {
                        digitsAfterCursor--;
                    }
                }
                this.setSelectionRange(cursor, cursor);
            });
        } else {
            $.mask.definitions['5'] = '[0-5]';
            $dist.mask(EventDialog.getDistanceMaskPattern(), {placeholder:'0'});
        }
    },

    initNumericInputs:function () {
        var $extra = $('#extra_run_distance');
        var $time = $('#run_time');
        var mobileQuery = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;

        function configureInputs() {
            var isSwim = Number($('#run_types').val()) == EventTypes.SWIMMING;
            EventDialog.configureDistanceInputForMode(isSwim);

            $extra.add($time).unmask().off('.mobileNumeric');
            if (mobileQuery && mobileQuery.matches) {
                $extra.add($time).on('focus.mobileNumeric', function () {
                    this.select();
                }).on('input.mobileNumeric', function () {
                    var digitsAfterCursor = this.value.slice(this.selectionStart).replace(/\D/g, '').length;
                    var isTime = this.id === 'run_time';
                    var dCount = EventDialog.getDistanceDecimals();
                    var digits = this.value.replace(/\D/g, '').replace(/^0+/, '');
                    if (!isTime) {
                        digits = digits.slice(0, 2 + dCount);
                    }
                    var length = isTime ? 5 : (dCount + 1);
                    while (digits.length < length) {
                        digits = '0' + digits;
                    }
                    if (isTime) {
                        this.value = digits.slice(0, -4) + ':' + digits.slice(-4, -2) + ':' + digits.slice(-2);
                    } else {
                        this.value = parseInt(digits.slice(0, -dCount), 10) + '.' + digits.slice(-dCount);
                    }
                    var cursor = this.value.length;
                    while (cursor > 0 && digitsAfterCursor > 0) {
                        cursor--;
                        if (/\d/.test(this.value.charAt(cursor))) {
                            digitsAfterCursor--;
                        }
                    }
                    this.setSelectionRange(cursor, cursor);
                });
            } else {
                $.mask.definitions['5'] = '[0-5]';
                $extra.mask(EventDialog.getDistanceMaskPattern(), {placeholder:'0'});
                $time.mask('9:59:59', {placeholder:'0'});
            }
        }

        configureInputs();
        if (mobileQuery) {
            if (mobileQuery.addEventListener) {
                mobileQuery.addEventListener('change', configureInputs);
            } else if (mobileQuery.addListener) {
                mobileQuery.addListener(configureInputs);
            }
        }
    },

    reset:function (forEditExisting) {
        $('#garmin_merge_extra').remove();
        $('#run_types').off('change.garminMerge');
        EventDialog.isEditingExisting = !!forEditExisting;
        EventDialog.isLoadingExistingData = !!forEditExisting;
        EventDialog.forceTwoDecimalDistance = false;
        EventDialog.lastIsSwimMode = false;
        EventDialog.configureDistanceInputForMode(false);
        var $extraInit = $('#extra_run_distance');
        var mobileQ = window.matchMedia ? window.matchMedia('(max-width: 767px)') : null;
        if (!mobileQ || !mobileQ.matches) {
            $extraInit.unmask().mask(EventDialog.getDistanceMaskPattern(), {placeholder:'0'});
        }
        EventDialog.shoesDetached = false;

        SelectUtils.resetSelect('courseSelect');
        SelectUtils.resetSelect('raceSelect');
        SelectUtils.resetSelect('shoeSelect');
        $('#shoeSelect').show();
        $('#inactive_shoe').hide();
        SelectUtils.resetSelect('extraShoeSelect');
        $('#extraShoeSelect').show();
        $('#inactive_extra_shoe').hide();

        SelectUtils.makeSelection('run_types', EventTypes.RECOVERY_RUN);
        $('#run_types').trigger('change');
        SelectUtils.makeSelection('rpe', RPE.EASY1);

        var zeroDist = EventDialog.getZeroDistanceString();
        $('#run_distance').val(zeroDist);
        $('#run_time').val('0:00:00');
        $('#run_pace').text('');
        $('#extra_run_distance').val(zeroDist);

        $('#notesContainer').empty().append('<textarea id="notes" placeholder="תיאור האימון, תחושות, סטים, קישורים..."></textarea>');
        $('#notes').val('').elastic();
        TextLimit.attach($('#notes'), TextLimit.NOTES_MAX);
        RichText.attach($('#notes'), { collapsible: false });
		$('#pulse').val('0');
		$('#max_pulse').val('0');
		$('#elevation').val('0');
 		$('#weight').val('00.0');
    },

    initRunTypes:function () {
        var select = document.getElementById("run_types");
        select.options.length = 0;
        for (var key in EventTypes) {
            var value = EventTypes[key];
            var label = EVENT_TYPES_ATTRIBUTES[value].getLabel();
            var option = new Option(label, value);
            select.options[select.options.length] = option;
        }

        $('#run_types').off('change').on('change', this.runTypeChanged);
    },

    initRPE:function () {
        var select = document.getElementById("rpe");
        select.options.length = 0;
        for (var key in RPE) {
            var value = RPE[key];
            var label = RPE_ATTRIBUTES[value].getLabel();
            var option = new Option(label, value);
            select.options[select.options.length] = option;
        }

        $('#rpe').val();
    },

    initSelect:function (controlId, data, selectPrompt, controlContainer, extraDataFieldName) {

        SelectUtils.resetSelect(controlId, true);

        if (data.length > 0) {
            SelectUtils.addOptionAtTopAndSelectIt(controlId, selectPrompt, NOT_SELECTED, false);
            SelectUtils.populateSelect(controlId, data, extraDataFieldName);

            $(controlContainer).show();
        } else {
            $(controlContainer).hide();

        }
    },

    initShoesAndCourses:function () {
        var the_member_id = $("#users").val();
        $.ajax({
            url:'php/get_shoes_and_courses.php',
            dataType:'text',
            cache:false,
            data:{
                member_id:the_member_id
            },
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch shoes and courses failed: " + doc.status.emessage);
                } else {
                    EventDialog.userShoesMeta = doc.data.shoes || [];
                    EventDialog.initSelect('shoeSelect', doc.data.shoes, SELECT_SHOE_PROMPT, '.user_shoes');
                    EventDialog.initSelect('extraShoeSelect', doc.data.shoes, SELECT_SHOE_PROMPT, '.user_shoes');
                    EventDialog.initSelect('courseSelect', doc.data.courses, SELECT_COURSE_PROMPT, '#user_courses', 'length');
                    EventDialog.initSelect('raceSelect', doc.data.races, SELECT_RACE_PROMPT, '#races');
                }
            }
        });
    },

    setSelectedItemOrShowLabel:function (selectId, itemId, itemText, inactive) {
        SelectUtils.resetSelect(selectId);

        if (itemId == null) {
            return;
        }

        var itemSelected = SelectUtils.makeSelection(selectId, itemId);

        if (!itemSelected) {
            if (itemText != null) {
                $('#' + selectId).hide();
                $('#' + inactive).text(itemText).show();
            } else {
                $('#' + inactive).hide();
                $('#' + selectId).hide();
            }
        } else {
            $('#' + inactive).hide();
            $('#' + selectId).show();
        }
    },

    validateDistance:function (fieldName, fieldValue, minValue, maxValue) {
        if (fieldValue == null || parseFloat(fieldValue) != fieldValue) {
            alert("מרחק " + fieldName + " לא תקין");
            return false;
        }

        if (fieldValue < minValue) {
            alert("מרחק " + fieldName + " חייב להיות לפחות " + minValue);
            return false;
        }

        if (fieldValue > maxValue) {
            alert("מרחק " + fieldName + " חייב להיות עד " + maxValue);
            return false;
        }

        return true;
    },

    validateDuration:function (fieldName, fieldValue, minValue, maxValue, conversionFunction) {
        if (fieldValue == null) {
            alert("זמן " + fieldName + " לא תקין");
            return false;
        }

        if (fieldValue < minValue) {
            alert("זמן " + fieldName + " חייב להיות לפחות " + conversionFunction(minValue));
            return false;
        }

        if (fieldValue > maxValue) {
            alert("זמן " + fieldName + " חייב להיות עד " + conversionFunction(maxValue));
            return false;
        }

        return true;
    },

    getData:function () {
        var eventFields = new Object();
        var runType = Number($('#run_types').val());

        if (runType == EventTypes.OTHER_SPORT || runType == EventTypes.REST_DAY || runType == EventTypes.EVENT_CANCELED || runType == EventTypes.POWER) {
            eventFields.run_distance = 0;
            eventFields.run_time = 0;
            eventFields.extra_run_distance = 0;
            eventFields.course_id = NOT_SELECTED;
            eventFields.shoe_id = NOT_SELECTED;
            eventFields.extra_shoe_id = NOT_SELECTED;
        } else if (runType == EventTypes.CROSSFIT) {
            var maxRunAllowedCf = EventDialog.getDistanceDecimals() === 2 ? 99.99 : MAX_RUN_DISTANCE;
            var rawCfDist = $.trim($('#run_distance').val());
            var cfDistVal = (rawCfDist === '' || rawCfDist === '00.0' || rawCfDist === '00.00') ? 0 : parseFloat(rawCfDist);
            if (isNaN(cfDistVal) || cfDistVal < MIN_RUN_DISTANCE || cfDistVal > maxRunAllowedCf) {
                alert("מרחק ריצה בקרוספיט לא תקין (יש להזין 0 עד " + maxRunAllowedCf + " ק״מ)");
                return null;
            }
            eventFields.run_time = Time.convertHMMSSToSeconds($('#run_time').val());
            if (!this.validateDuration("אימון", eventFields.run_time, MIN_RUN_TIME, MAX_RUN_TIME, Time.convertSecondsToHMMSS)) {
                return null;
            }
            eventFields.run_distance = Number(cfDistVal.toFixed(EventDialog.getDistanceDecimals()));
            eventFields.extra_run_distance = 0;
            eventFields.course_id = NOT_SELECTED;
            eventFields.shoe_id = NOT_SELECTED;
            eventFields.extra_shoe_id = NOT_SELECTED;
        } else if (runType == EventTypes.PILATES_REFORMER) {
            eventFields.run_time = Time.convertHMMSSToSeconds($('#run_time').val());
            if (!this.validateDuration("אימון", eventFields.run_time, MIN_RUN_TIME, MAX_RUN_TIME, Time.convertSecondsToHMMSS)) {
                return null;
            }
            eventFields.run_distance = 0;
            eventFields.extra_run_distance = 0;
            eventFields.course_id = NOT_SELECTED;
            eventFields.shoe_id = NOT_SELECTED;
            eventFields.extra_shoe_id = NOT_SELECTED;
        } else if (runType == EventTypes.SWIMMING) {
            var rawMeters = $.trim($('#run_distance').val());
            var metersVal = rawMeters === '' ? 0 : parseInt(rawMeters, 10);
            if (isNaN(metersVal) || metersVal < 0 || metersVal > 99900) {
                alert("מרחק שחייה לא תקין (יש להזין מרחק במטרים, למשל 2000)");
                return null;
            }
            eventFields.run_time = Time.convertHMMSSToSeconds($('#run_time').val());
            if (!this.validateDuration("שחייה", eventFields.run_time, MIN_RUN_TIME, MAX_RUN_TIME, Time.convertSecondsToHMMSS)) {
                return null;
            }
            eventFields.run_distance = Number((metersVal / 1000).toFixed(3));
            eventFields.extra_run_distance = 0;
            eventFields.course_id = NOT_SELECTED;
            eventFields.shoe_id = NOT_SELECTED;
            eventFields.extra_shoe_id = NOT_SELECTED;
        } else {
            var maxRunAllowed = EventDialog.getDistanceDecimals() === 2 ? 99.99 : MAX_RUN_DISTANCE;
            var maxExtraAllowed = EventDialog.getDistanceDecimals() === 2 ? 99.99 : MAX_EXTRA_DISTANCE;
            eventFields.run_distance = $('#run_distance').val();
            if (!this.validateDistance("תרגיל", eventFields.run_distance, MIN_RUN_DISTANCE, maxRunAllowed)) {
                return null;
            }
            eventFields.run_time = Time.convertHMMSSToSeconds($('#run_time').val());
            if (!this.validateDuration("תרגיל", eventFields.run_time, MIN_RUN_TIME, MAX_RUN_TIME, Time.convertSecondsToHMMSS)) {
                return null;
            }
            eventFields.extra_run_distance = $('#extra_run_distance').val();
            if (!this.validateDistance("תוספת", eventFields.extra_run_distance, MIN_EXTRA_DISTANCE, maxExtraAllowed)) {
                return null;
            }
            eventFields.course_id = $('#courseSelect').val();
            eventFields.shoe_id = $('#shoeSelect').val();
            eventFields.extra_shoe_id = $('#extraShoeSelect').val();
            if (runType == EventTypes.RECOVERY_RUN) {
                eventFields.extra_run_distance = 0;
            }
            if (parseFloat(eventFields.extra_run_distance) == 0) {
                eventFields.extra_shoe_id = NOT_SELECTED;
            }
        }

        eventFields.run_type_id = runType;
        eventFields.notes = $('#notes').val();
        if (TextLimit.exceeds(eventFields.notes, TextLimit.NOTES_MAX)) {
            TextLimit.alertTooLong(eventFields.notes, TextLimit.NOTES_MAX);
            return null;
        }
        eventFields.runner_id = $('#users').val();

        if (runType == EventTypes.CROSSFIT) {
            eventFields.pulse = parseInt($('#pulse').val(), 10) || 0;
            eventFields.max_pulse = 0;
            eventFields.elevation = 0;
            eventFields.weight = 0;
        } else if (runType == EventTypes.SWIMMING || runType == EventTypes.PILATES_REFORMER) {
            eventFields.pulse = 0;
            eventFields.max_pulse = 0;
            eventFields.elevation = 0;
            eventFields.weight = 0;
        } else {
            eventFields.pulse = $('#pulse').val();
            eventFields.max_pulse = $('#max_pulse').val();
            eventFields.elevation = $('#elevation').val();
            eventFields.weight = $('#weight').val() || 0;
        }

        eventFields.rpe = $('#rpe').val();
        if (runType == EventTypes.RACE_RUN) {
            eventFields.race_id = $('#raceSelect').val();
        } else {
            eventFields.race_id = NOT_SELECTED;
        }

        return eventFields;
    },

    setData:function (calEvent) {
        EventDialog.isEditingExisting = true;
        EventDialog.isLoadingExistingData = true;
        $.ajax({
            url:'php/get_event_details.php',
            dataType:'text',
            data:{
                event_id:calEvent.event_id,
                member_id:calEvent.member_id
            },
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    EventDialog.isLoadingExistingData = false;
                    alert("Get event details failed: " + doc.status.emessage);
                } else {
                    var loadedRunTypeId = Number(doc.data.selected_run_type.id);
                    SelectUtils.makeSelection('run_types', loadedRunTypeId);
                    if (doc.data.selected_course == null) {
                        doc.data.selected_course = 0;
                    }
                    SelectUtils.makeSelection('rpe', doc.data.selected_rpe.id);
					EventDialog.setSelectedItemOrShowLabel('rpe', doc.data.selected_rpe.id, doc.data.selected_rpe.description, 'inactive_rpe');
                    EventDialog.setSelectedItemOrShowLabel('courseSelect', doc.data.selected_course.id, doc.data.selected_course.course_name, 'inactive_course');
                    EventDialog.setSelectedItemOrShowLabel('raceSelect', doc.data.selected_race.id, doc.data.selected_race.race_name, 'inactive_race');
                    EventDialog.setSelectedItemOrShowLabel('shoeSelect', doc.data.selected_shoe.id, doc.data.selected_shoe.name, 'inactive_shoe');
                    EventDialog.setSelectedItemOrShowLabel('extraShoeSelect', doc.data.selected_extra_shoe.id, doc.data.selected_extra_shoe.name, 'inactive_extra_shoe');
                    EventDialog.shoesDetached = ($('#shoeSelect').val() != $('#extraShoeSelect').val());
                    $('#run_types').trigger('change');

                    var fields = doc.data.event_fields;
                    if (loadedRunTypeId == EventTypes.SWIMMING) {
                        var swimMeters = Math.round((parseFloat(fields.run_distance) || 0) * 1000);
                        $('#run_distance').val(swimMeters > 0 ? String(swimMeters) : '0');
                    } else {
                        $('#run_distance').val(EventDialog.formatDistanceForInput(fields.run_distance));
                    }
                    $('#run_time').val(Time.convertSecondsToHMMSS(fields.run_time));
                    $('#extra_run_distance').val(EventDialog.formatDistanceForInput(fields.extra_distance));

                    // אם באימון הקיים לא היה מרחק חימום/שחרור אך הוגדרה נעל חימום ברירת מחדל, נציב אותה מראש לנוחות המשתמש אם יוסיף חימום בעריכה
                    if ((parseFloat(fields.extra_distance) || 0) === 0 && Number($('#extraShoeSelect').val()) === NOT_SELECTED) {
                        var warmupDef = EventDialog.findWarmupDefaultShoe();
                        if (warmupDef != null) {
                            SelectUtils.makeSelection('extraShoeSelect', warmupDef);
                        } else if (Number($('#shoeSelect').val()) > 0) {
                            SelectUtils.makeSelection('extraShoeSelect', $('#shoeSelect').val());
                        }
                    }

                    $('#notesContainer').empty().append('<textarea id="notes" placeholder="תיאור האימון, תחושות, סטים, קישורים..."></textarea>');
                    $('#notes').val(fields.notes).elastic();
                    TextLimit.attach($('#notes'), TextLimit.NOTES_MAX);
                    RichText.attach($('#notes'), { collapsible: false });
                    $('#notes').trigger('input');
					$('#pulse').val(fields.pulse);
					$('#max_pulse').val(fields.max_pulse);
					$('#elevation').val(fields.elevation);
				 	$('#weight').val(Time.paddWithZero(fields.weight));
                    EventDialog.isLoadingExistingData = false;
                    // במידה שהאימון נשמר בעבר ללא נעל כלל - נשלים לפי השיוך; אם המשתמש יחליף סוג אימון מעכשיו, השיוך האוטומטי יעבוד
                    EventDialog.isEditingExisting = false;
                    EventDialog.calculatePace();
                }
            },
            error:function () {
                EventDialog.isLoadingExistingData = false;
            }
        });
    },

    runTypeChanged:function () {
        var runType = Number($('#run_types').val());
        var $mainTable = $('#main_run table');
        var $distTh = $mainTable.find('tr:first th:eq(0)');
        var $paceTh = $mainTable.find('tr:first th:eq(2)');
        var $distTd = $('#run_distance').closest('td');
        var $paceTd = $('#run_pace').closest('td');
        var $pulseLabel = $('label[for="pulse"]');

        var isSwim = (runType == EventTypes.SWIMMING);
        if (EventDialog.lastIsSwimMode !== isSwim) {
            var prevVal = $('#run_distance').val();
            EventDialog.configureDistanceInputForMode(isSwim);
            if (isSwim) {
                var asKm = parseFloat(prevVal) || 0;
                $('#run_distance').val(asKm > 0 ? String(Math.round(asKm * 1000)) : '');
            } else {
                var asMeters = parseFloat(prevVal) || 0;
                var backKm = asMeters >= 100 ? (asMeters / 1000) : asMeters;
                $('#run_distance').val(EventDialog.formatDistanceForInput(backKm));
            }
            EventDialog.lastIsSwimMode = isSwim;
        }

        // החזרת ברירת מחדל לתאי טבלת מרחק/זמן/קצב ולתווית הדופק
        $pulseLabel.text('דופק');
        $distTh.text('מרחק').show();
        $distTd.show();
        $paceTh.text('קצב').show();
        $paceTd.show();

        if (runType == EventTypes.OTHER_SPORT || runType == EventTypes.REST_DAY || runType == EventTypes.EVENT_CANCELED || runType == EventTypes.POWER) {
            $('#user_courses').hide();
            $('#duration_distance_pace').hide();
			$('#pulse_c').hide();
			$('#max_pulse_c').hide();
			$('#course_elev').hide();
			$('#weight_c').hide();
            $('#rpe_main').hide();
            $('#race_main').hide();
        }
        else if (runType == EventTypes.CROSSFIT) {
            $('#user_courses').hide();
            $('#pulse_c').show();
            $pulseLabel.text('דופק ממוצע');
            $('#max_pulse_c').hide();
            $('#course_elev').hide();
            $('#weight_c').hide();
            $('#rpe_main').hide();
            $('#race_main').hide();

            $('#duration_distance_pace').show();
            $('#main_run .user_shoes').hide();
            $('#extra_run').hide();
            $('#duration_distance_pace .separator').hide();
            $distTh.text('ק״מ ריצה (אופציונלי)').show();
            $distTd.show();
            $paceTh.hide();
            $paceTd.hide();
            $('#run_pace').html('');
        }
        else if (runType == EventTypes.PILATES_REFORMER) {
            $('#user_courses').hide();
            $('#pulse_c').hide();
            $('#max_pulse_c').hide();
            $('#course_elev').hide();
            $('#weight_c').hide();
            $('#rpe_main').hide();
            $('#race_main').hide();

            $('#duration_distance_pace').show();
            $('#main_run .user_shoes').hide();
            $('#extra_run').hide();
            $('#duration_distance_pace .separator').hide();
            $distTh.hide();
            $distTd.hide();
            $paceTh.hide();
            $paceTd.hide();
            $('#run_pace').html('');
        }
        else if (runType == EventTypes.SWIMMING) {
            $('#user_courses').hide();
            $('#pulse_c').hide();
            $('#max_pulse_c').hide();
            $('#course_elev').hide();
            $('#weight_c').hide();
            $('#rpe_main').hide();
            $('#race_main').hide();

            $('#duration_distance_pace').show();
            $('#main_run .user_shoes').hide();
            $('#extra_run').hide();
            $('#duration_distance_pace .separator').hide();
            $distTh.text('מרחק (מ׳)');
            $paceTh.text('קצב /100מ׳');
            EventDialog.calculatePace();
        }
        else {
            if ($('#user_courses option').length > 1) {
                $('#user_courses').show();
            }
            $('#duration_distance_pace').show();
            if ($('#shoeSelect option').length > 0) {
                $('#main_run .user_shoes').show();
                $('#extra_run .user_shoes').show();
            }
			$('#pulse_c').show();
			$('#max_pulse_c').show();
			$('#course_elev').show();
			$('#weight_c').show();
            $('#rpe_main').show();

            if (runType == EventTypes.RECOVERY_RUN) {
                $('#extra_run').hide();
                $('#duration_distance_pace .separator').hide();
            } else {
                $('#extra_run').show();
                $('#duration_distance_pace .separator').show();
            }
            if (runType == EventTypes.RACE_RUN) {
                $('#race_main').show();
            } else {
                $('#race_main').hide();
            }

            // בחירה אוטומטית של נעל האימון + נעל החימום/שחרור לפי סוג האימון שנבחר
            EventDialog.applyAutoShoeForRunType(runType);
            EventDialog.calculatePace();
        }
    },

    courseChanged:function () {
        var courseLength = $('option:selected', $('#courseSelect')).attr('length');
        if (courseLength != null) {
            courseLength = parseFloat(courseLength);
            if (courseLength > 0 && parseFloat($('#run_distance').val()) == 0){
                $('#run_distance').val(EventDialog.formatDistanceForInput(courseLength));
            }
        }
    },

    shoeChanged:function () {
        // אם המשתמש לא בחר ידנית נעל חימום שונה ולא הוגדרה נעל חימום קבועה - נעל החימום תסתנכרן עם הנעל הראשית
        var warmupDef = EventDialog.findWarmupDefaultShoe();
        if (!EventDialog.shoesDetached && warmupDef == null) {
            $('#extraShoeSelect').val($('#shoeSelect').val());
        }
    },

    extraShoeChanged:function () {
        EventDialog.shoesDetached = true;
    },

    calculatePace:function () {
        var runType = Number($('#run_types').val());
        if (runType == EventTypes.CROSSFIT || runType == EventTypes.PILATES_REFORMER) {
            $('#run_pace').html('');
            return;
        }
        var secs = Time.convertHMMSSToSeconds($('#run_time').val());
        if (runType == EventTypes.SWIMMING) {
            var meters = parseInt($('#run_distance').val(), 10) || 0;
            if (meters > 0 && secs > 0) {
                var sec100 = Math.round(secs / (meters / 100));
                var m = Math.floor(sec100 / 60);
                var s = Time.paddWithZero(sec100 % 60);
                $('#run_pace').html(m + ':' + s);
            } else {
                $('#run_pace').html('');
            }
            return;
        }
        var run_pace = Time.calculatePace($('#run_distance').val(), secs);
        $('#run_pace').html(run_pace || '');
    }
};

var FeedSocial = {
    REACTIONS: [
        { key: 'fire',   emoji: '🔥', label: 'אש' },
        { key: 'strong', emoji: '💪', label: 'חזק' },
        { key: 'clap',   emoji: '👏', label: 'שאפו' },
        { key: 'crown',  emoji: '👑', label: 'אלוף/ה' },
        { key: 'heart',  emoji: '❤️', label: 'אהבתי' },
        { key: 'rocket', emoji: '🚀', label: 'טיל' },
        { key: 'salute', emoji: '🫡', label: 'הצדעה' },
        { key: 'trophy', emoji: '🏆', label: 'גביע' },
        { key: 'medal',  emoji: '🥇', label: 'מדליה' },
        { key: 'runner', emoji: '🏃', label: 'קצב אש' },
        { key: 'bolt',   emoji: '⚡', label: 'חשמל' },
        { key: 'party',  emoji: '🎉', label: 'מברוק' },
        { key: 'laugh',  emoji: '😂', label: 'גדול' },
        { key: 'pray',   emoji: '🙏🏻', label: 'תודה' }
    ],

    pendingEventIds: {},
    pendingCommentIds: {},
    batchTimer: null,
    eventReactionsCache: {},
    commentReactionsCache: {},
    commentParentsMap: {},

    getReactionMeta: function (rKey) {
        for (var i = 0; i < FeedSocial.REACTIONS.length; i++) {
            if (FeedSocial.REACTIONS[i].key === rKey) {
                return FeedSocial.REACTIONS[i];
            }
        }
        return { key: rKey, emoji: '👍', label: '' };
    },

    getSummaryFromCache: function (targetType, targetId) {
        if (targetType === 'event') {
            return FeedSocial.eventReactionsCache[targetId] || {};
        }
        return FeedSocial.commentReactionsCache[targetId] || {};
    },

    buildReactionsBarHtml: function (targetType, targetId, eventId, isCompact) {
        RichText.injectStyles();
        var barId = 'rl_react_bar_' + targetType + '_' + targetId;
        var cls = 'rl_reactions_bar' + (isCompact ? ' rl_reactions_compact' : ' rl_reactions_event');
        var html = '<div id="' + barId + '" class="' + cls + '" data-target-type="' + targetType + '" data-target-id="' + targetId + '" data-event-id="' + eventId + '">';

        // 1. אימוג'ים שכבר קיבלו לחיצה אחת לפחות — לחיצה עליהם פותחת את רשימת "מי פירגן" (עם אפשרות להוסיף/להסיר סימון)
        for (var i = 0; i < FeedSocial.REACTIONS.length; i++) {
            var r = FeedSocial.REACTIONS[i];
            var titleTxt = r.emoji + ' ' + r.label;
            html += '<button type="button" class="rl_react_btn" data-rkey="' + r.key + '" title="' + titleTxt + '" onclick="FeedSocial.openWhoReactedPopover(this,\'' + targetType + '\',' + Number(targetId) + ',' + Number(eventId) + ',\'' + r.key + '\', event); return false;">';
            html += '<span class="rl_react_emoji">' + r.emoji + '</span>';
            html += '<span class="rl_react_cnt" style="display:none;">0</span>';
            html += '</button>';
        }

        // 2. כפתור עדין וקומפקטי להוספת פרגון — נפתח ב-Hover במחשב או בלחיצה במובייל
        var pickerTriggerTxt = isCompact ? '☺+' : '☺+ פרגן';
        html += '<div class="rl_react_picker_wrap">';
        html += '<button type="button" class="rl_react_add_trigger" title="הוסף פרגון מהיר" onclick="FeedSocial.togglePickerMenu(this, event); return false;">' + pickerTriggerTxt + '</button>';
        html += '<div class="rl_react_popover" role="toolbar" aria-label="בחירת אימוג׳י">';
        for (var j = 0; j < FeedSocial.REACTIONS.length; j++) {
            var rp = FeedSocial.REACTIONS[j];
            html += '<button type="button" class="rl_picker_emoji_btn" data-rkey="' + rp.key + '" title="' + rp.label + '" onclick="FeedSocial.pickFromPopover(this,\'' + targetType + '\',' + Number(targetId) + ',' + Number(eventId) + ',\'' + rp.key + '\', event); return false;">';
            html += '<span class="rl_picker_em">' + rp.emoji + '</span>';
            html += '</button>';
        }
        html += '</div>';
        html += '</div>';

        if (targetType === 'comment') {
            html += '<button type="button" class="rl_reply_trigger_btn" onclick="Comments.toggleReplyBox(' + Number(eventId) + ',' + Number(targetId) + '); return false;">↩ השב</button>';
        }

        // מיכל לבועת "מי פירגן" שנפתחת בלחיצה על אימוג'י קיים
        html += '<div class="rl_who_reacted_popover" style="display:none;" onclick="event.stopPropagation();"></div>';

        html += '</div>';
        return html;
    },

    closeAllPopovers: function () {
        $('.rl_react_picker_wrap.is-open').removeClass('is-open');
        $('.rl_who_reacted_popover').hide().removeData('activeKey');
    },

    togglePickerMenu: function (triggerBtn, ev) {
        if (ev) {
            if (ev.stopPropagation) ev.stopPropagation();
            if (ev.preventDefault) ev.preventDefault();
        }
        var $wrap = $(triggerBtn).closest('.rl_react_picker_wrap');
        var wasOpen = $wrap.hasClass('is-open');
        FeedSocial.closeAllPopovers();
        if (!wasOpen) {
            $wrap.addClass('is-open');
        }
    },

    pickFromPopover: function (btnEl, targetType, targetId, eventId, reactionKey, ev) {
        if (ev) {
            if (ev.stopPropagation) ev.stopPropagation();
            if (ev.preventDefault) ev.preventDefault();
        }
        FeedSocial.closeAllPopovers();
        FeedSocial.toggleReaction(targetType, targetId, eventId, reactionKey);
    },

    openWhoReactedPopover: function (btnEl, targetType, targetId, eventId, reactionKey, ev) {
        if (ev) {
            if (ev.stopPropagation) ev.stopPropagation();
            if (ev.preventDefault) ev.preventDefault();
        }
        var $bar = $('#rl_react_bar_' + targetType + '_' + targetId);
        var $pop = $bar.find('.rl_who_reacted_popover');
        if (!$pop.length) return;

        // אם אותה בועה כבר פתוחה על אותו אימוג'י — נסגור אותה בלחיצה חוזרת
        if ($pop.is(':visible') && $pop.data('activeKey') === reactionKey) {
            $pop.hide().removeData('activeKey');
            return;
        }

        FeedSocial.closeAllPopovers();
        FeedSocial.renderWhoReactedContent($pop, targetType, targetId, eventId, reactionKey);
        $pop.data('activeKey', reactionKey).show();
    },

    renderWhoReactedContent: function ($pop, targetType, targetId, eventId, selectedKey) {
        var summaryObj = FeedSocial.getSummaryFromCache(targetType, targetId);
        var activeKeys = [];
        var totalCount = 0;

        for (var i = 0; i < FeedSocial.REACTIONS.length; i++) {
            var rk = FeedSocial.REACTIONS[i].key;
            if (summaryObj[rk] && Number(summaryObj[rk].count) > 0) {
                activeKeys.push(rk);
                totalCount += Number(summaryObj[rk].count);
            }
        }

        if (!activeKeys.length) {
            $pop.hide().removeData('activeKey');
            return;
        }

        if (selectedKey !== 'all' && (!summaryObj[selectedKey] || !summaryObj[selectedKey].count)) {
            selectedKey = activeKeys[0];
        }

        var html = '<div class="rl_who_head">';
        html += '<div class="rl_who_tabs">';
        if (activeKeys.length > 1) {
            html += '<button type="button" class="rl_who_tab' + (selectedKey === 'all' ? ' is-active' : '') + '" data-tabkey="all">הכל ' + totalCount + '</button>';
        }
        for (var t = 0; t < activeKeys.length; t++) {
            var ak = activeKeys[t];
            var meta = FeedSocial.getReactionMeta(ak);
            var cnt = Number(summaryObj[ak].count || 0);
            html += '<button type="button" class="rl_who_tab' + (selectedKey === ak ? ' is-active' : '') + '" data-tabkey="' + ak + '">' + meta.emoji + ' ' + cnt + '</button>';
        }
        html += '</div>';
        html += '<button type="button" class="rl_who_close" title="סגור">✕</button>';
        html += '</div>';

        // רשימת השמות של מי שהגיב
        html += '<div class="rl_who_list">';
        var keysToList = (selectedKey === 'all') ? activeKeys : [selectedKey];
        for (var k = 0; k < keysToList.length; k++) {
            var curKey = keysToList[k];
            var curMeta = FeedSocial.getReactionMeta(curKey);
            var namesArr = (summaryObj[curKey] && summaryObj[curKey].names) ? summaryObj[curKey].names : [];
            for (var n = 0; n < namesArr.length; n++) {
                html += '<div class="rl_who_row">';
                html += '<span class="rl_who_em">' + curMeta.emoji + '</span>';
                html += '<span class="rl_who_name">' + Utils.htmlEscape(namesArr[n]) + '</span>';
                html += '</div>';
            }
        }
        html += '</div>';

        // כפתור מהיר בתחתית הבועה להוספה / הסרה של הסימון שלך על האימוג'י שנבחר
        var actionKey = (selectedKey === 'all') ? activeKeys[0] : selectedKey;
        var actionMeta = FeedSocial.getReactionMeta(actionKey);
        var isMine = !!(summaryObj[actionKey] && summaryObj[actionKey].mine);
        var actionTxt = isMine
            ? ('✓ סימנת ' + actionMeta.emoji + ' — לחץ להסרה')
            : ('+ פרגן גם ב-' + actionMeta.emoji + ' ' + actionMeta.label);

        html += '<div class="rl_who_foot">';
        html += '<button type="button" class="rl_who_toggle_btn' + (isMine ? ' is-mine' : '') + '" data-actkey="' + actionKey + '">' + actionTxt + '</button>';
        html += '</div>';

        $pop.html(html);

        $pop.find('.rl_who_close').on('click', function (e) {
            e.stopPropagation();
            $pop.hide().removeData('activeKey');
        });

        $pop.find('.rl_who_tab').on('click', function (e) {
            e.stopPropagation();
            var newKey = $(this).attr('data-tabkey');
            $pop.data('activeKey', newKey);
            FeedSocial.renderWhoReactedContent($pop, targetType, targetId, eventId, newKey);
        });

        $pop.find('.rl_who_toggle_btn').on('click', function (e) {
            e.stopPropagation();
            var rkToToggle = $(this).attr('data-actkey');
            FeedSocial.toggleReaction(targetType, targetId, eventId, rkToToggle, true);
        });
    },

    queueLoad: function (eventId, commentId) {
        if (eventId && Number(eventId) > 0) {
            FeedSocial.pendingEventIds[Number(eventId)] = true;
        }
        if (commentId && Number(commentId) > 0) {
            FeedSocial.pendingCommentIds[Number(commentId)] = true;
        }
        if (FeedSocial.batchTimer) {
            clearTimeout(FeedSocial.batchTimer);
        }
        FeedSocial.batchTimer = setTimeout(function () {
            FeedSocial.flushBatchLoad();
        }, 90);
    },

    flushBatchLoad: function () {
        FeedSocial.batchTimer = null;
        var evIds = [];
        var cmIds = [];
        for (var ek in FeedSocial.pendingEventIds) {
            if (FeedSocial.pendingEventIds.hasOwnProperty(ek)) evIds.push(ek);
        }
        for (var ck in FeedSocial.pendingCommentIds) {
            if (FeedSocial.pendingCommentIds.hasOwnProperty(ck)) cmIds.push(ck);
        }
        FeedSocial.pendingEventIds = {};
        FeedSocial.pendingCommentIds = {};

        if (!evIds.length && !cmIds.length) {
            return;
        }

        $.ajax({
            url: 'php/feed_social_api.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'load_batch',
                event_ids: evIds.join(','),
                comment_ids: cmIds.join(',')
            },
            success: function (res) {
                if (!res || !res.status || res.status.ecode != 1 || !res.data) {
                    return;
                }
                var evReact = res.data.event_reactions || {};
                var cmReact = res.data.comment_reactions || {};
                var parents = res.data.comment_parents || {};

                for (var eid in evReact) {
                    if (evReact.hasOwnProperty(eid)) {
                        FeedSocial.eventReactionsCache[eid] = evReact[eid];
                        FeedSocial.applyReactionsToBar('event', eid, evReact[eid]);
                    }
                }
                for (var cid in cmReact) {
                    if (cmReact.hasOwnProperty(cid)) {
                        FeedSocial.commentReactionsCache[cid] = cmReact[cid];
                        FeedSocial.applyReactionsToBar('comment', cid, cmReact[cid]);
                    }
                }
                for (var childId in parents) {
                    if (parents.hasOwnProperty(childId)) {
                        FeedSocial.commentParentsMap[childId] = Number(parents[childId]);
                    }
                }
                FeedSocial.organizeCommentThreads();
            }
        });
    },

    applyReactionsToBar: function (targetType, targetId, summaryObj) {
        summaryObj = summaryObj || {};
        var $bar = $('#rl_react_bar_' + targetType + '_' + targetId);
        if (!$bar.length) return;

        var totalOnTarget = 0;
        $bar.find('.rl_react_btn').each(function () {
            var $btn = $(this);
            var rKey = $btn.attr('data-rkey');
            var info = summaryObj[rKey];
            var cnt = info && info.count ? Number(info.count) : 0;
            var isMine = !!(info && info.mine);
            var names = (info && info.names && info.names.length) ? info.names.join(', ') : '';

            totalOnTarget += cnt;
            $btn.toggleClass('is-active', isMine);
            $btn.toggleClass('has-count', cnt > 0);
            var $cntEl = $btn.find('.rl_react_cnt');
            if (cnt > 0) {
                $cntEl.text(cnt).show();
                $btn.attr('title', names);
            } else {
                $cntEl.text('0').hide();
            }
        });

        $bar.toggleClass('has-any-reactions', totalOnTarget > 0);

        $bar.find('.rl_picker_emoji_btn').each(function () {
            var $pBtn = $(this);
            var rKey = $pBtn.attr('data-rkey');
            var info = summaryObj[rKey];
            $pBtn.toggleClass('is-active', !!(info && info.mine));
        });

        // אם בועת "מי פירגן" פתוחה כרגע על הבר הזה — נרענן אותה חי!
        var $pop = $bar.find('.rl_who_reacted_popover');
        if ($pop.length && $pop.is(':visible')) {
            var eventId = Number($bar.attr('data-event-id') || 0);
            var curActiveKey = $pop.data('activeKey') || 'all';
            FeedSocial.renderWhoReactedContent($pop, targetType, targetId, eventId, curActiveKey);
        }
    },

    toggleReaction: function (targetType, targetId, eventId, reactionKey) {
        var $bar = $('#rl_react_bar_' + targetType + '_' + targetId);
        var $btn = $bar.find('.rl_react_btn[data-rkey="' + reactionKey + '"]');
        $btn.prop('disabled', true);

        $.ajax({
            url: 'php/feed_social_api.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'toggle_reaction',
                target_type: targetType,
                target_id: targetId,
                event_id: eventId,
                reaction_key: reactionKey
            },
            success: function (res) {
                $btn.prop('disabled', false);
                if (!res || !res.status || res.status.ecode != 1 || !res.data) {
                    return;
                }
                if (targetType === 'event') {
                    FeedSocial.eventReactionsCache[targetId] = res.data.reactions || {};
                } else {
                    FeedSocial.commentReactionsCache[targetId] = res.data.reactions || {};
                }
                FeedSocial.applyReactionsToBar(targetType, targetId, res.data.reactions || {});
            },
            error: function () {
                $btn.prop('disabled', false);
            }
        });
    },

    organizeCommentThreads: function () {
        for (var childId in FeedSocial.commentParentsMap) {
            if (!FeedSocial.commentParentsMap.hasOwnProperty(childId)) continue;
            var parentId = FeedSocial.commentParentsMap[childId];
            var $child = $('#event_comment_' + childId);
            var $parent = $('#event_comment_' + parentId);
            if (!$child.length || !$parent.length) continue;

            var $repliesBox = $('#comment_replies_' + parentId);
            if (!$repliesBox.length) {
                $repliesBox = $('<div id="comment_replies_' + parentId + '" class="comment_replies_list"></div>');
                $parent.append($repliesBox);
            }
            if (!$child.parent().is($repliesBox)) {
                $child.addClass('is_reply_comment');
                $repliesBox.append($child);
            }
        }
    }
};

var Comments = {

    isCurrentUserFeedEvent: function (event) {
        if (!event) return false;
        if (typeof memberId !== 'undefined' && memberId != null) {
            var evRunnerId = (event.runner_id != null) ? event.runner_id : event.member_id;
            if (evRunnerId != null && Number(evRunnerId) === Number(memberId)) {
                return true;
            }
        }
        if (typeof gMemberName !== 'undefined' && gMemberName && event.name) {
            if ($.trim(String(event.name)) === $.trim(String(gMemberName))) {
                return true;
            }
        }
        return false;
    },

    appendEvent: function ($container, event) {
        var isMine = Comments.isCurrentUserFeedEvent(event);
        var myClass = isMine ? ' my_feed_event' : '';
        var rTypeId = parseInt(event.run_type_id, 10) || 1;
        var safeEvId = parseInt(event.id, 10) || 0;
        event.id = safeEvId;
        var evColor = Calendar.getEventColor(rTypeId);
        var evBorder = Calendar.getEventBorderColor(rTypeId);
        var eventHtml =
            '<div class="event run_type_' + rTypeId + myClass + '" data-run-type="' + rTypeId + '" data-event-id="' + event.id + '">' +
                '   <div class="event_body" style="background-color:' + evColor + '; border:1px solid ' + evBorder + '; border-right:4px solid ' + evBorder + ';">' +
                '       <div class="event_avatar" aria-hidden="true"></div>' +
                '       <div class="event_type" style="background-color:' + evColor + '; border:solid 1px ' + evBorder + ';"></div>' +
                '       <div class="event_title">' + Calendar.getFeedEventHtml(event) + '</div>' +
                '   </div>' +
                FeedSocial.buildReactionsBarHtml('event', event.id, event.id, false) +
                '   <div class="comments">' +
                '       <div id="event_comments_' + event.id + '" class="list"></div>' +
                '       <div><textarea id="event_new_comment_' + event.id + '" class="event_new_comment" placeholder="הוספת פרגון..."></textarea></div>' +
                '   </div>' +
                '</div>';

        var $newEvent = $(eventHtml);

        if (isMine) {
            if ($container.hasClass('day_events') || $container.hasClass('events')) {
                var $lastMineInBox = $container.children('.event.my_feed_event').last();
                if ($lastMineInBox.length) {
                    $lastMineInBox.after($newEvent);
                } else {
                    $container.prepend($newEvent);
                }
            } else {
                var $lastDayHeader = $container.children('.day_header').last();
                if ($lastDayHeader.length) {
                    var $existingMineAfterHdr = $lastDayHeader.nextUntil('.day_header', '.event.my_feed_event');
                    if ($existingMineAfterHdr.length) {
                        $existingMineAfterHdr.last().after($newEvent);
                    } else {
                        $lastDayHeader.after($newEvent);
                    }
                } else {
                    var $topMine = $container.children('.event.my_feed_event').last();
                    if ($topMine.length) {
                        $topMine.after($newEvent);
                    } else {
                        $container.prepend($newEvent);
                    }
                }
            }
        } else {
            $container.append($newEvent);
        }

        var $commentInput = $('#event_new_comment_'+event.id);
        $commentInput.elastic().keypress(Comments.onNewCommentKeyPress);
        TextLimit.attach($commentInput, TextLimit.COMMENT_MAX);
        RichText.attach($commentInput, {
            collapsible: true,
            onSend: function ($ta) { Comments.createComment($ta); }
        });

        if (FeedSocial.eventReactionsCache[event.id]) {
            FeedSocial.applyReactionsToBar('event', event.id, FeedSocial.eventReactionsCache[event.id]);
        }
        FeedSocial.queueLoad(event.id, null);
    },

    appendComment: function (comment, lastFetchedTimestamp, parentCommentIdOverride) {
        var $eventComments = $('#event_comments_' + comment.event_id);
        if (!$eventComments.is(':empty')) {
            $eventComments.append('<div class="separator"></div>');
        }
        $eventComments.parent().addClass('comments_on');

        var parentId = parentCommentIdOverride || comment.parent_comment_id || FeedSocial.commentParentsMap[comment.comment_id] || 0;
        if (parentId > 0) {
            FeedSocial.commentParentsMap[comment.comment_id] = Number(parentId);
        }

        var commentCssClass = 'comment';
        if (parentId > 0) {
            commentCssClass += ' is_reply_comment';
        }
        if (lastFetchedTimestamp &&
            comment.timestamp &&
            (Time.sqlDateToJsDateTime(comment.timestamp).getTime() >=  Time.sqlDateToJsDateTime(lastFetchedTimestamp).getTime())){
            commentCssClass += ' new_comment';
        }
        else if ($eventComments.find('.comment:last').hasClass('new_comment')){
            commentCssClass += ' new_comment';
        }

        if (comment.is_coach == 1) {
            commentCssClass += ' coach_comment';
        }

        if (comment.commenter_name == gMemberName) {
            commentCssClass += ' my_comment';
        }

        var safeCid = parseInt(comment.comment_id, 10) || 0;
        var safeEid = parseInt(comment.event_id, 10) || 0;
        var commentHtml =
            '<div class="' + commentCssClass + '" id="event_comment_' + safeCid + '" data-event-id="' + safeEid + '" data-commenter="' + Utils.attrEscape(comment.commenter_name || '') + '">' +
                '<div class="comment_main_line">' +
                    Comments.getCommentHtml(comment.event_id, comment.comment_id, comment.commenter_name, comment.comment) +
                '</div>' +
                FeedSocial.buildReactionsBarHtml('comment', comment.comment_id, comment.event_id, true) +
                '<div id="comment_reply_box_' + comment.comment_id + '" class="comment_reply_box" style="display:none;"></div>' +
                '<div id="comment_replies_' + comment.comment_id + '" class="comment_replies_list"></div>' +
            '</div>';

        if (parentId > 0 && $('#event_comment_' + parentId).length) {
            var $parentReplies = $('#comment_replies_' + parentId);
            if (!$parentReplies.length) {
                $parentReplies = $('<div id="comment_replies_' + parentId + '" class="comment_replies_list"></div>');
                $('#event_comment_' + parentId).append($parentReplies);
            }
            $parentReplies.append(commentHtml);
        } else {
            $eventComments.append(commentHtml);
        }

        if (FeedSocial.commentReactionsCache[comment.comment_id]) {
            FeedSocial.applyReactionsToBar('comment', comment.comment_id, FeedSocial.commentReactionsCache[comment.comment_id]);
        }
        FeedSocial.organizeCommentThreads();
        FeedSocial.queueLoad(comment.event_id, comment.comment_id);
    },

    getCommentHtml: function(eventId, commentId, commenterName, comment) {
        var safeEventId = parseInt(eventId, 10) || 0;
        var safeCommentId = parseInt(commentId, 10) || 0;
        var safeAuthor = Utils.attrEscape(commenterName || '');
        var rawComment = comment != null ? String(comment) : '';
        var encodedRaw = encodeURIComponent(rawComment);
        var safeBody = Utils.safeFeedHtml(rawComment);
        var commentHtml =
            '<span class="comment_html"><b>' + safeAuthor + '</b>: <span id="event_comment_inner_' + safeCommentId + '" data-raw-comment="' + encodedRaw + '">' + safeBody + '</span>' +
                (commenterName == gMemberName ?
                    ' <a class="menu_btn" href="#" onclick="Comments.showMenu(\'' + safeEventId + '\', \'' + safeCommentId + '\'); return false;">&or;</a>' :
                    '') +
                '</span>';

        return commentHtml;
    },

    toggleReplyBox: function (eventId, parentCommentId) {
        var $box = $('#comment_reply_box_' + parentCommentId);
        if (!$box.length) return;

        if ($box.is(':visible')) {
            $box.slideUp(120);
            return;
        }

        var parentAuthor = $('#event_comment_' + parentCommentId).attr('data-commenter') || '';
        var placeholderTxt = parentAuthor ? ('השב ל' + parentAuthor + '... (Enter לשליחה)') : 'הוספת תשובה לתגובה...';

        if ($box.is(':empty')) {
            var $ta = $('<textarea class="event_reply_textarea"></textarea>')
                .attr('id', 'comment_reply_ta_' + eventId + '_' + parentCommentId)
                .attr('data-event-id', eventId)
                .attr('data-parent-id', parentCommentId)
                .attr('placeholder', placeholderTxt);

            var $actions = $('<div class="comment_reply_actions"></div>');
            var $sendBtn = $('<button type="button" class="rl_reply_send_btn">שלח תשובה</button>');
            var $cancelBtn = $('<button type="button" class="rl_reply_cancel_btn">ביטול</button>');

            $sendBtn.on('click', function () {
                Comments.submitReplyComment($ta);
            });
            $cancelBtn.on('click', function () {
                $box.slideUp(120);
            });

            $ta.on('keypress', function (e) {
                if (e.keyCode == 13 && !e.shiftKey) {
                    Comments.submitReplyComment($ta);
                    return false;
                }
            }).on('keydown', function (e) {
                if (e.keyCode == 27) {
                    $box.slideUp(120);
                }
            });

            $actions.append($cancelBtn).append($sendBtn);
            $box.append($ta).append($actions);
            if ($ta.elastic) {
                $ta.elastic();
            }
            TextLimit.attach($ta, TextLimit.COMMENT_MAX);
            RichText.attach($ta, { collapsible: false });
        }

        $box.slideDown(130, function () {
            $box.find('textarea').focus();
        });
    },

    submitReplyComment: function ($replyTextarea) {
        if ($replyTextarea.data('sendingReply')) return;
        var eventId = Number($replyTextarea.attr('data-event-id'));
        var parentCommentId = Number($replyTextarea.attr('data-parent-id'));
        var comment = $.trim($replyTextarea.val());

        if (!comment) return;
        if (TextLimit.exceeds(comment, TextLimit.COMMENT_MAX)) {
            TextLimit.alertTooLong(comment, TextLimit.COMMENT_MAX);
            return;
        }

        $replyTextarea.data('sendingReply', true).prop('readonly', true);
        $.ajax({
            url: 'php/create_event_comment.php',
            type: 'POST',
            dataType: 'text',
            data: {
                event_comment: JSON.stringify({
                    event_id: eventId,
                    comment: comment
                })
            },
            success: function (txt) {
                $replyTextarea.data('sendingReply', false).prop('readonly', false);
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Create failed: " + doc.status.emessage);
                    return;
                }
                var newCommentId = doc.data.comment_id;
                FeedSocial.commentParentsMap[newCommentId] = parentCommentId;

                $.post('php/feed_social_api.php', {
                    action: 'link_reply',
                    comment_id: newCommentId,
                    parent_comment_id: parentCommentId,
                    event_id: eventId
                });

                Comments.appendComment({
                    event_id: eventId,
                    comment_id: newCommentId,
                    parent_comment_id: parentCommentId,
                    commenter_name: gMemberName,
                    is_coach: (typeof gIsCoach !== 'undefined' && gIsCoach) ? 1 : 0,
                    comment: comment
                }, null, parentCommentId);

                $replyTextarea.val('').trigger('input');
                $('#comment_reply_box_' + parentCommentId).slideUp(120);
            },
            error: function (xhr) {
                $replyTextarea.data('sendingReply', false).prop('readonly', false);
                alert(SaveHelper.failMessage('הוספת התשובה נכשלה', xhr));
            }
        });
    },

    onNewCommentKeyPress: function (e) {
        if (e.keyCode == 13 && !e.shiftKey) {
            Comments.createComment($(e.target));
            return false;
        }
    },

    createComment: function ($commentTextarea) {
        var eventId = $commentTextarea.attr('id').replace('event_new_comment_', '');
        var comment = $commentTextarea.val();

        if (TextLimit.exceeds(comment, TextLimit.COMMENT_MAX)) {
            TextLimit.alertTooLong(comment, TextLimit.COMMENT_MAX);
            return;
        }
        if (comment) {
            var eventComment = {
                event_id: eventId,
                comment: comment
            };
            $.ajax({
                url: 'php/create_event_comment.php',
                type: 'POST',
                dataType: 'text',
                data: {
                    event_comment: JSON.stringify(eventComment)
                },
                success: function (txt) {
                    var doc = Utils.parseJSON(txt);
                    if (doc.status.ecode == STATUS_ERR) {
                        alert("Create failed: " + doc.status.emessage);
                    }
                    else {
                        Comments.appendComment({
                            event_id: eventId,
                            comment_id: doc.data.comment_id,
                            commenter_name: gMemberName,
                            is_coach: (typeof gIsCoach !== 'undefined' && gIsCoach) ? 1 : 0,
                            comment: comment
                        });
                        $commentTextarea.val('').trigger('input');
                    }
                },
                error: function (xhr) {
                    alert(SaveHelper.failMessage('הוספת התגובה נכשלה', xhr));
                }
            });
        }
    },

    showMenu: function(eventId, commentId) {

        var commentMenu = $('#comment_menu');
        var $eventComments = $('#event_comments_' + eventId);
        var $comment = $eventComments.find('#event_comment_' + commentId);

        if ($comment.find('> .comment_main_line #comment_menu, > #comment_menu').length == 0) {
            Comments.hideMenu();
            commentMenu.html(
                '<ul>' +
                    '	<li><a href="#" onclick="Comments.editComment(' + eventId + ', ' + commentId + '); return false;">עריכה</a></li>' +
                    '	<li><a href="#" onclick="Comments.removeComment(' + eventId + ', ' + commentId + '); return false;">מחיקה</a></li>' +
                    '</ul>');

            $comment.find('> .comment_main_line').first().append(commentMenu);
            commentMenu.show();
        } else {
            Comments.hideMenu();
        }
    },

    hideMenu: function() {
        var commentMenu = $('#comment_menu');
        commentMenu.hide();
        $('.content').append(commentMenu);
    },

    onEditCommentKeyDowm: function (e) {
        if ($(e.target).data('saving')) {
            return false;
        }
        if (e.keyCode == 13 && !e.shiftKey) {
            Comments.updateComment($(e.target));
            return false;
        } else if (e.keyCode == 27){
            Comments.undoUpdateComment($(e.target));
        }
    },

    removeComment: function(eventId, commentId) {
        $.ajax({
            url: 'php/delete_event_comment.php',
            dataType: 'text',
            data: {
                event_comment_id: commentId
            },
            success: function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Delete failed: " + doc.status.emessage);
                }
                else {
                    var $eventComments = $('#event_comments_' + eventId);
                    var $comment = $eventComments.find('#event_comment_' + commentId);
                    var $separator = $comment.prev('.separator');
                    if ($separator.length == 0) {
                        $separator = $comment.next('.separator');
                    }
                    Comments.hideMenu();
                    $comment.remove();
                    $separator.remove();
                    if ($eventComments.is(':empty')) {
                        $eventComments.parent().removeClass('comments_on');
                    }
                }
            }
        });
    },

    editComment: function (eventId, commentId) {
        Comments.hideMenu();

        var $eventComments = $('#event_comments_' + eventId);
        var $comment = $eventComments.find('#event_comment_' + commentId);
        var $mainLine = $comment.find('> .comment_main_line').first();
        var $innerSpan = $mainLine.find('#event_comment_inner_' + commentId);
        var encodedRaw = $innerSpan.attr('data-raw-comment');
        var commentText = encodedRaw != null ? decodeURIComponent(encodedRaw) : $innerSpan.text();

        var $editCommentTextarea = $('<textarea class="event_edit_comment"></textarea>')
            .attr('id', 'event_edit_comment_' + eventId + '_' + commentId)
            .attr('data-original-comment', commentText)
            .val(commentText);

        var $editActions = $('<div class="rl_edit_actions_row"></div>');
        var $cancelEditBtn = $('<button type="button" class="rl_reply_cancel_btn">ביטול</button>');
        var $saveEditBtn = $('<button type="button" class="rl_reply_send_btn">שמור שינויים</button>');

        $cancelEditBtn.on('mousedown', function (e) { e.preventDefault(); }).on('click', function () {
            Comments.undoUpdateComment($editCommentTextarea);
        });
        $saveEditBtn.on('mousedown', function (e) { e.preventDefault(); }).on('click', function () {
            Comments.updateComment($editCommentTextarea);
        });
        $editActions.append($cancelEditBtn).append($saveEditBtn);

        $mainLine.empty().append($editCommentTextarea).append($editActions);
        $editCommentTextarea.elastic().keydown(Comments.onEditCommentKeyDowm);
        TextLimit.attach($editCommentTextarea, TextLimit.COMMENT_MAX);
        RichText.attach($editCommentTextarea, { collapsible: false });
        $editCommentTextarea.focus().trigger('input');
        var commentLength = $editCommentTextarea.val().length;
        if ($editCommentTextarea[0].setSelectionRange) {
            $editCommentTextarea[0].setSelectionRange(commentLength, commentLength);
        }
    },

    updateComment: function($commentTextarea) {
        if ($commentTextarea.data('saving')) {
            return;
        }
        var eventAndCommentIds = $commentTextarea.attr('id').replace('event_edit_comment_', '').split('_');
        var eventId = eventAndCommentIds[0];
        var commentId = eventAndCommentIds[1];
        var comment = $commentTextarea.val();

        if (TextLimit.exceeds(comment, TextLimit.COMMENT_MAX)) {
            $commentTextarea.trigger('input');
            return;
        }
        if (comment) {
            $commentTextarea.data('saving', true).prop('readonly', true);
            $.ajax({
                url: 'php/update_event_comment.php',
                type: 'POST',
                dataType: 'text',
                data: {
                    event_comment_id: commentId,
                    event_comment: JSON.stringify(comment)
                },
                success: function (txt) {
                    var doc = Utils.parseJSON(txt);
                    if (doc.status.ecode == STATUS_ERR) {
                        alert("Update failed: " + doc.status.emessage);
                        $commentTextarea.data('saving', false).prop('readonly', false);
                    }
                    else {
                        Comments.closeCommentEdit(eventId, commentId, comment);
                    }
                },
                error: function (xhr) {
                    alert(SaveHelper.failMessage('עדכון התגובה נכשל', xhr));
                    $commentTextarea.data('saving', false).prop('readonly', false);
                }
            });
        } else {
            Comments.removeComment(eventId, commentId);
        }
    },

    closeCommentEdit: function(eventId, commentId, comment) {
        var commentHtml = Comments.getCommentHtml(eventId, commentId, gMemberName, comment);

        var $eventComments = $('#event_comments_' + eventId);
        var $comment = $eventComments.find('#event_comment_' + commentId);
        $comment.find('> .comment_main_line').first().html(commentHtml);
    },

    undoUpdateComment: function($commentTextarea) {
        var eventAndCommentIds = $commentTextarea.attr('id').replace('event_edit_comment_', '').split('_');
        var eventId = eventAndCommentIds[0];
        var commentId = eventAndCommentIds[1];
        var comment = $commentTextarea.attr('data-original-comment');
        Comments.closeCommentEdit(eventId, commentId, comment);
    }
};

var Functions = {

    initUsersAutoComplete:function () {
        $("#users1").autocomplete(
            {
                source:Functions.fetchUsersWithFilter,
                minLength:2,
                select:function (event, ui) {}
            });
    },

    populateUsersSelect:function (onSuccessCallback) {
        $.ajax({
            url:'php/get_users.php',
            dataType:'text',
            data:{},
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Deletion failed: "
                        + doc.status.emessage);
                } else {
                    $.each(doc.data, function (index, item) {
                        $('#users')
                            .append($("<option></option>")
                                .attr("value", item.id)
                                .text(item.member_name));
                    });
                    $('#users').val(memberId);
                    $('#users').show();

                    if (typeof onSuccessCallback == 'function') {
                        onSuccessCallback();
                    }
                }
            }
        });
    },

    fetchUsersWithFilter:function (request, responseCallback) {
        $.ajax({
            url:'php/get_users.php',
            dataType:'text',
            data:{
                search_term:request.term
            },
            success:function (txt) {
                var doc = Utils.parseJSON(txt);
                if (doc.status.ecode == STATUS_ERR) {
                    alert("Fetch users failed - " + doc.status.emessage);
                    responseCallback(new Array());
                } else {
                    responseCallback(doc.data);
                }
            }
        });
    },

    userChanged:function () {
        $('#calendar').fullCalendar('refetchEvents');
        Calendar.refreshWeeklyTotals();
        EventDialog.initShoesAndCourses();
    }
};

var Utils = {
    isArray:function (a) {
        if (arguments.length != 1) {
            return false;
        }
        return Object.prototype.toString.apply(a) === '[object Array]';
    },

    parseJSON:function (jsonStr) {
        return ($.browser && $.browser.msie) ? jsonParse($.trim(jsonStr)) : JSON.parse($.trim(jsonStr));
    },

    htmlEscape:function (s) {
        if (s == null) return '';
        return String(s).replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/'/g, '&#039;')
            .replace(/"/g, '&quot;')
            .replace(/\n/g, '<br />');
    },

    attrEscape:function (s) {
        if (s == null) return '';
        return String(s).replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/'/g, '&#039;')
            .replace(/"/g, '&quot;')
            .replace(/[\r\n]+/g, ' ');
    },

    safeRichHtml:function (s) {
        if (s == null || s === '') return '';
        RichText.injectStyles();

        // 1. נרמול ישויות בסיסיות ותגיות עיצוב ישנות פשונות (<b>, <i>, <u>) לסימני Rich Text לפני קידוד XSS מלא
        var normalized = String(s)
            .replace(/\r\n?/g, '\n')
            .replace(/<br\s*\/?\s*>/gi, '\n')
            .replace(/&lt;/g, '<')
            .replace(/&gt;/g, '>')
            .replace(/&quot;/g, '"')
            .replace(/&#0*39;/g, "'")
            .replace(/&amp;/g, '&')
            .replace(/<(?:b|strong)>([\s\S]*?)<\/(?:b|strong)>/gi, '**$1**')
            .replace(/<(?:i|em)>([\s\S]*?)<\/(?:i|em)>/gi, '*$1*')
            .replace(/<u>([\s\S]*?)<\/u>/gi, '__$1__');

        // 2. חילוץ קישורים בטוחים בלבד (http:// או https://) למילון זמני לפני קידוד HTML כדי ש-& בפרמטרים ב-URL לא יישבר ושום javascript: לא יעבור
        var linkTokens = [];
        function stashLink(labelRaw, urlRaw) {
            var cleanUrl = $.trim(String(urlRaw || ''));
            if (!/^https?:\/\/[^\s<>"']+$/i.test(cleanUrl)) {
                return labelRaw ? (labelRaw + ' (' + urlRaw + ')') : urlRaw;
            }
            var safeHref = Utils.attrEscape(cleanUrl);
            var safeLabel = Utils.attrEscape(labelRaw || cleanUrl);
            var idx = linkTokens.length;
            linkTokens.push('<a class="rl_rich_link" href="' + safeHref + '" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation();">' + safeLabel + '</a>');
            return '\u0000RLLINK' + idx + '\u0000';
        }

        // קישורי [טקסט](https://...)
        normalized = normalized.replace(/\[([^\]\n]{1,160})\]\((https?:\/\/[^\s\)<>"']+)\)/gi, function (_m, lbl, url) {
            return stashLink(lbl, url);
        });

        // קישורים חשופים https://... בטקסט
        normalized = normalized.replace(/(^|[\s\(])(https?:\/\/[^\s<>"']+)/gi, function (_m, lead, url) {
            var trailing = '';
            var clean = url;
            var trailMatch = clean.match(/([.,!?;:\)]+)$/);
            if (trailMatch) {
                trailing = trailMatch[1];
                clean = clean.slice(0, -trailing.length);
            }
            return lead + stashLink(clean, clean) + trailing;
        });

        // 3. קידוד XSS מלא של כל תווי ה-HTML (<, >, &, ", ')
        var escaped = String(normalized)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/'/g, '&#039;')
            .replace(/"/g, '&quot;');

        // 4. המרת סימני Rich Text לתגיות עיצוב בטוחות (ללא שום attributes או קלט חופשי בתגית)
        escaped = escaped
            .replace(/\*\*([^\n*]+?)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[^*])\*([^\n*]+?)\*(?!\*)/g, '$1<em>$2</em>')
            .replace(/__([^\n_]+?)__/g, '<u>$1</u>')
            .replace(/~~([^\n~]+?)~~/g, '<del>$1</del>')
            .replace(/==([^\n=]+?)==/g, '<mark class="rl_rich_mark">$1</mark>');

        // 5. טבלאות (| עמודה | עמודה |), שורות רשימה (• פריט) וירידות שורה
        function isTableSepLine(str) {
            var t = $.trim(str);
            return t.indexOf('|') !== -1 && /^\|?\s*:?-{2,}:?(?:\s*\|\s*:?-{2,}:?)+\s*\|?$/.test(t);
        }
        function isTablePipeLine(str) {
            var t = $.trim(str);
            if (t.indexOf('|') === -1) return false;
            return /^\|.*\|$/.test(t) || t.split('|').length >= 2;
        }
        function splitPipeCells(str) {
            var t = $.trim(str);
            if (t.charAt(0) === '|') t = t.slice(1);
            if (t.charAt(t.length - 1) === '|') t = t.slice(0, -1);
            var rawCells = t.split('|');
            var cleanCells = [];
            for (var c = 0; c < rawCells.length; c++) {
                cleanCells.push($.trim(rawCells[c]));
            }
            return cleanCells;
        }

        var lines = escaped.split('\n');
        var outLines = [];
        for (var i = 0; i < lines.length; i++) {
            var ln = lines[i];
            var hasSepNext = (i + 1 < lines.length) && isTablePipeLine(ln) && isTableSepLine(lines[i + 1]);
            var hasTwoFramedRows = (i + 1 < lines.length) && /^\s*\|.*\|\s*$/.test(ln) && /^\s*\|.*\|\s*$/.test(lines[i + 1]);

            if (hasSepNext || hasTwoFramedRows) {
                var headerCells = splitPipeCells(ln);
                var colCount = headerCells.length;
                var tblHtml = '<div class="rl_rich_table_wrap"><table class="rl_rich_table"><thead><tr>';
                for (var hc = 0; hc < colCount; hc++) {
                    tblHtml += '<th>' + headerCells[hc] + '</th>';
                }
                tblHtml += '</tr></thead><tbody>';

                var rIdx = hasSepNext ? (i + 2) : (i + 1);
                while (rIdx < lines.length && isTablePipeLine(lines[rIdx])) {
                    if (!isTableSepLine(lines[rIdx])) {
                        var rowCells = splitPipeCells(lines[rIdx]);
                        tblHtml += '<tr>';
                        for (var rc = 0; rc < colCount; rc++) {
                            tblHtml += '<td>' + (rc < rowCells.length ? rowCells[rc] : '') + '</td>';
                        }
                        tblHtml += '</tr>';
                    }
                    rIdx++;
                }
                tblHtml += '</tbody></table></div>';
                outLines.push(tblHtml);
                i = rIdx - 1;
            } else if (/^\s*•\s+/.test(ln)) {
                outLines.push('<span class="rl_rich_bullet">' + ln.replace(/^\s*•\s+/, '') + '</span>');
            } else {
                outLines.push(ln);
            }
        }
        var htmlOut = outLines.join('<br />')
            .replace(/<\/span><br \/>/g, '</span>')
            .replace(/<\/div><br \/>/g, '</div>');

        // 6. החזרת הקישורים הבטוחים מתוך המילון
        htmlOut = htmlOut.replace(/\u0000RLLINK(\d+)\u0000/g, function (_m, n) {
            return linkTokens[parseInt(n, 10)] || '';
        });

        return htmlOut;
    },

    safeFeedHtml:function (s) {
        return Utils.safeRichHtml(s);
    }
};

var SelectUtils = {

    addOptionAtTopAndSelectIt:function (selectId, label, value, selected) {
        if (arguments.length != 4) {
            throw "Invalid number of arguments.";
        }
        if (typeof selectId != "string") {
            throw "Invalid input type.";
        }
        var select = document.getElementById(selectId);
        if (select == null) {
            throw "Can not find element with id " + selectId;
        }
        if (select.type.indexOf("select-") != 0) {
            throw "Invalid input type.";
        }
        select.options[0] = new Option(label, value, selected);
    },

    populateSelect:function (selectId, data, extraDataFieldName) {
        if (arguments.length < 2) {
            throw "Invalid number of arguments.";
        }
        if (typeof selectId != "string") {
            throw "Invalid input type.";
        }
        if (!Utils.isArray(data)) {
            throw "Invalid input type.";
        }
        var select = document.getElementById(selectId);
        if (select == null) {
            throw "Can not find element with id " + selectId;
        }
        if (select.type.indexOf("select-") != 0) {
            throw "Invalid input type.";
        }
        $.each(data, function (index, item) {
            var option = new Option(item.label, item.value);
            if (typeof item.title != 'undefined') {
                option.title = item.title;
            }
            if (typeof extraDataFieldName != 'undefined' && typeof item[extraDataFieldName] != 'undefined') {
                option.setAttribute(extraDataFieldName, item[extraDataFieldName]);
            }
            select.options[select.options.length] = option;
        });
    },

    resetSelect:function (selectId, deleteOptions) {
        if (arguments.length < 1) {
            throw "Invalid number of arguments.";
        }
        if (typeof selectId != "string") {
            throw "Invalid input type.";
        }
        var select = document.getElementById(selectId);
        if (select == null) {
            throw "Can not find element with id " + selectId;
        }
        if (select.type.indexOf("select-") != 0) {
            throw "Invalid input type.";
        }

        if (deleteOptions) {
            select.options.length = 0;
        }
        else {
            select.selectedIndex = 0;
        }
    },

    makeSelection:function (selectId, value) {
        if (arguments.length != 2) {
            throw "Invalid number of arguments.";
        }
        if (typeof selectId != "string") {
            throw "Invalid input type.";
        }
        var select = document.getElementById(selectId);
        if (select == null) {
            throw "Can not find element with id " + selectId;
        }
        if (select.type.indexOf("select-") != 0) {
            throw "Invalid input type.";
        }
        for (var i = 0; i < select.length; i++) {
            if (select.options[i].value == value) {
                select.selectedIndex = i;
                return true;
            }
        }
        return false;
    },

    getSelectedValue:function (selectId) {
        if (arguments.length != 1) {
            throw "Invalid number of arguments.";
        }
        if (typeof selectId != "string") {
            throw "Invalid input type.";
        }
        var select = document.getElementById(selectId);
        if (select == null) {
            throw "Can not find element with id " + selectId;
        }
        if (select.type.indexOf("select-") != 0) {
            throw "Invalid input type.";
        }
        return select.options.length > 0 ? select.options[select.selectedIndex].value
            : null;
    }
};

var Time = {

    monthNamesH: ['ינואר','פברואר','מרץ','אפריל','מאי','יוני','יולי','אוגוסט','ספטמבר','אוקטובר','נובמבר','דצמבר'],
    dayNamesH: ['ראשון','שני','שלישי','רביעי','חמישי','שישי','שבת'],

    jsDateToHebString: function(date) {
        if (typeof date == 'undefined') {
            return null;
        }

        var hebString = [];
        hebString[hebString.length] = 'יום ';
        hebString[hebString.length] = Time.dayNamesH[date.getDay()];
        hebString[hebString.length] = ', ';
        hebString[hebString.length] = date.getDate();
        hebString[hebString.length] = ' ב';
        hebString[hebString.length] = Time.monthNamesH[date.getMonth()];

        return hebString.join('');
    },

    validateDistance:function (distanceStr) {
        if (arguments.length != 1) {
            return false;
        }
        if (typeof distanceStr != "string") {
            return false;
        }
        distanceStr = distanceStr.replace(/^\s+|\s+$/g, '');
        var match = /^[-+]?[0-9]+(\.[0-9]+)?$/.test(distanceStr);
        if (!match) {
            return false;
        }
        var distance = parseFloat(distanceStr);
        if (isNaN(distance)) {
            return false;
        }
        return distance >= 0 && distance <= 99.99;
    },

    calculatePace:function (distanceInKM, timeInSeconds) {
        if (arguments.length != 2) {
            return null;
        }
        if (typeof distanceInKM == "string") {
            distanceInKM = parseFloat(distanceInKM);
        }
        if (typeof timeInSeconds == "string") {
            timeInSeconds = parseInt(timeInSeconds, 10);
        }
        if (distanceInKM <= 0 || timeInSeconds <= 0) {
            return null;
        }
        var tmp = (timeInSeconds / 60) / distanceInKM;
        var minutes = Math.floor(tmp);
        var seconds = Math.round((tmp - minutes) * 60);
        if (seconds == 60) {
            minutes++;
            seconds = 0;
        }
        return minutes + ":" + Time.paddWithZero(seconds);
    },

    convertSecondsToMMSS:function (seconds) {
        if (arguments.length != 1) {
            return null;
        }
        if (isNaN(parseInt(seconds, 10))) {
            return null;
        }

        var _minutes = Math.floor(seconds / 60);
        var _seconds = seconds % 60;
        return Time.paddWithZero(_minutes) + ":" + Time.paddWithZero(_seconds);
    },

    convertSecondsToHMMSS:function (seconds) {
        if (arguments.length != 1) {
            return null;
        }
        if (isNaN(parseInt(seconds, 10))) {
            return null;
        }

        var _hours = Math.floor(seconds / 3600);
        seconds = seconds - (_hours * 3600);
        var tmp = Time.convertSecondsToMMSS(seconds);
        return _hours + ":" + tmp;
    },

    paddWithZero:function paddWithZero(input) {
        return input < 10 ? "0" + input : input;
    },

    validateMMSS:function validateMMSS(timeValue) {
        if (arguments.length != 1) {
            return false;
        }

        var mmssRegExp = /^\d{2}:\d{2}$/;
        var fragments = timeValue.match(mmssRegExp);
        if (fragments != null) {
            var value = fragments[0];
            var minutesToSecondsColonIndex = 2;
            var minutesStr = value.substring(0, minutesToSecondsColonIndex);
            var secStr = value.substring(minutesToSecondsColonIndex + 1, value.length);

            var minutes = parseInt(minutesStr, 10);
            var seconds = parseInt(secStr, 10);

            if (minutes < 0 || minutes > 59) {
                return false;
            }
            if (seconds < 0 || seconds > 59) {
                return false;
            }
        } else {
            return false;
        }

        return true;
    },

    validateHMMSS:function (timeValue) {
        if (arguments.length != 1) {
            return false;
        }

        var hmmssRegExp = /^\d{1}:\d{2}:\d{2}$/;
        var fragments = timeValue.match(hmmssRegExp);
        if (fragments != null) {
            var value = fragments[0];
            var hoursToMinutesColonIndex = 1;
            var minutesToSecondsColonIndex = 4;

            var hourStr = value.substring(0, hoursToMinutesColonIndex);
            var minutesStr = value.substring(hoursToMinutesColonIndex + 1, minutesToSecondsColonIndex);
            var secStr = value.substring(minutesToSecondsColonIndex + 1, value.length);

            var hour = parseInt(hourStr, 10);
            var minutes = parseInt(minutesStr, 10);
            var seconds = parseInt(secStr, 10);

            if (hour < 0 || hour > 9) {
                return false;
            }
            if (minutes < 0 || minutes > 59) {
                return false;
            }
            if (seconds < 0 || seconds > 59) {
                return false;
            }
        } else {
            return false;
        }
        return true;
    },

    convertHMMSSToSeconds:function (timeValue) {
        var valid = Time.validateHMMSS(timeValue);
        if (!valid) {
            return null;
        }

        var timeValueArray = timeValue.split(':');
        if (timeValueArray.length < 3) {
            return null;
        }

        var hour = parseInt(timeValueArray[0], 10);
        var minutes = parseInt(timeValueArray[1], 10);
        var seconds = parseInt(timeValueArray[2], 10);

        return hour * 3600 + minutes * 60 + seconds;
    },

    convertMMSSToSeconds:function (timeValue) {
        var valid = Time.validateMMSS(timeValue);
        if (!valid) {
            return null;
        }
        var timeValueArray = timeValue.split(':');
        if (timeValueArray.length < 2) {
            return null;
        }

        var minutes = parseInt(timeValueArray[0], 10);
        var seconds = parseInt(timeValueArray[1], 10);
        return minutes * 60 + seconds;
    },

    sqlDateToJsDate:function (sqlDate) {
        if (typeof sqlDate != 'string') {
            return null;
        }

        var sqlDateArray = sqlDate.split(' ');
        if (sqlDateArray.length < 2) {
            return null;
        }

        sqlDateArray = sqlDateArray[0].split('-');
        if (sqlDateArray.length < 3) {
            return null;
        }

        var year = sqlDateArray[0];
        var month = sqlDateArray[1];
        var day = sqlDateArray[2];
        if (isNaN(parseInt(year, 10)) || isNaN(parseInt(month, 10)) || isNaN(parseInt(day, 10))) {
            return null;
        }

        return new Date(year, month - 1, day);
    },

    sqlDateToJsDateTime: function (sqlDate) {
        var sqlDateTime = Time.sqlDateToJsDate(sqlDate);

        if (sqlDateTime == null){
            return null;
        }

        var sqlTimeArray = sqlDate.split(' ');
        if (sqlTimeArray.length < 2) {
            return null;
        }

        sqlTimeArray = sqlTimeArray[1].split(':');
        if (sqlTimeArray.length < 3) {
            return null;
        }

        var hour = sqlTimeArray[0];
        var minute = sqlTimeArray[1];
        var second = sqlTimeArray[2];
        if (isNaN(parseInt(hour, 10)) || isNaN(parseInt(minute, 10)) || isNaN(parseInt(second, 10))) {
            return null;
        }

        sqlDateTime.setHours(hour);
        sqlDateTime.setMinutes(minute);
        sqlDateTime.setSeconds(second);

        return sqlDateTime;
    },

    jsDateToHebDate:function (date) {
        if (typeof date != 'object') {
            return null;
        }

        var day = date.getDate();
        var month = date.getMonth() + 1;
        var year = date.getFullYear();

        return day + '/' + month + '/' + year;
    },

    hebDateToSqlDate:function (hebDate) {
        if (typeof hebDate != 'string') {
            return null;
        }

        var hebDateArray = hebDate.split('/');
        if (hebDateArray.length < 3) {
            return null;
        }

        var year = hebDateArray[2];
        var month = hebDateArray[1];
        var day = hebDateArray[0];
        if (isNaN(parseInt(year, 10)) || isNaN(parseInt(month, 10)) || isNaN(parseInt(day, 10))) {
            return null;
        }

        return year + '-' + month + '-' + day + ' 00:00:00';
    }
};

$(document).on('click touchstart', function (e) {
    if (!$(e.target).closest('.rl_react_picker_wrap').length) {
        $('.rl_react_picker_wrap.is-open').removeClass('is-open');
    }
    if (!$(e.target).closest('.rl_who_reacted_popover, .rl_react_btn').length) {
        $('.rl_who_reacted_popover').hide().removeData('activeKey');
    }
});
