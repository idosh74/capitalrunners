<?php
require_once 'php/html_page_init.php';
$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isAdmin = ($memberAuthentication->isAdmin() == 1);
if (!$isAdmin) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<title>רצי הבירה - ניהול מאמרים ומגזין</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;500;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href="./css/runlog.css?v=<?php echo CSS_VERSION;?>" rel="stylesheet" type="text/css"/>

<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/json2.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION;?>" type="text/javascript"></script>

<style>
.art_adm_wrap {
    width: 94%;
    max-width: 1180px;
    margin: 18px auto 50px;
    font-family: "Assistant", sans-serif;
    color: #1e1b4b;
    direction: rtl;
    text-align: right;
}
.art_adm_hero {
    background: linear-gradient(135deg, #1a0b2e 0%, #4c1d95 55%, #be185d 100%);
    color: #ffffff;
    border-radius: 22px;
    padding: 22px 26px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    box-shadow: 0 12px 28px rgba(76, 29, 149, 0.2);
    margin-bottom: 18px;
}
.art_adm_hero h1 {
    font-family: "Rubik", sans-serif;
    font-size: 24px;
    font-weight: 800;
    margin: 0 0 4px;
}
.art_adm_hero p {
    font-size: 14.5px;
    color: #e9d5ff;
    margin: 0;
}
.art_adm_hero_btns {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.art_btn {
    border: none;
    border-radius: 999px;
    padding: 9px 18px;
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.art_btn_primary {
    background: linear-gradient(135deg, #6d28d9 0%, #d91b82 100%);
    color: #ffffff !important;
    box-shadow: 0 6px 16px rgba(217, 27, 130, 0.3);
}
.art_btn_primary:hover { opacity: 0.94; transform: translateY(-1px); }
.art_btn_white {
    background: #ffffff;
    color: #3b0764 !important;
}
.art_btn_ghost {
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff !important;
    border: 1px solid rgba(255, 255, 255, 0.3);
}
.art_btn_soft {
    background: #f3e8ff;
    color: #4c1d95 !important;
    border: 1px solid #d8b4fe;
}
.art_card {
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 20px;
    padding: 20px 22px;
    box-shadow: 0 8px 24px rgba(76, 29, 149, 0.06);
    margin-bottom: 18px;
}
.art_card_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f3e8ff;
}
.art_card_title {
    font-family: "Rubik", sans-serif;
    font-size: 18px;
    font-weight: 800;
    color: #2e1065;
}
.art_toast {
    display: none;
    padding: 8px 16px;
    border-radius: 999px;
    background: #ecfdf5;
    border: 1px solid #6ee7b7;
    color: #065f46;
    font-size: 13px;
    font-weight: 800;
}
.art_order_list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 9px;
}
.art_order_row {
    background: #faf8ff;
    border: 1px solid #e9d5ff;
    border-radius: 14px;
    padding: 11px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    transition: box-shadow 0.14s ease, border-color 0.14s ease;
}
.art_order_row:hover {
    border-color: #c084fc;
    background: #ffffff;
    box-shadow: 0 4px 14px rgba(109, 40, 217, 0.08);
}
.art_order_row.is-draft {
    opacity: 0.68;
    border-style: dashed;
}
.art_drag_handle {
    cursor: grab;
    font-size: 18px;
    color: #9333ea;
    padding: 0 4px;
    user-select: none;
}
.art_pos_num {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    background: #4c1d95;
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.art_author_mini {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #d8b4fe;
    flex-shrink: 0;
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 13px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.art_row_main {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 230px;
}
.art_row_info strong {
    display: block;
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 700;
    color: #1e1035;
}
.art_row_meta {
    font-size: 12.5px;
    color: #64748b;
    font-weight: 600;
    margin-top: 2px;
}
.art_row_actions {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-wrap: wrap;
}
.art_icon_btn {
    border: 1px solid #e9d5ff;
    background: #ffffff;
    color: #3b0764;
    border-radius: 9px;
    padding: 5px 9px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}
.art_icon_btn:hover { background: #f3e8ff; border-color: #c084fc; }
.art_icon_btn.is-danger { color: #be123c; border-color: #fecdd3; }
.art_icon_btn.is-danger:hover { background: #fff1f2; }

/* טופס עריכת / העלאת מאמר */
.art_form_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 14px;
    margin-bottom: 14px;
}
.art_field label {
    display: block;
    font-size: 13.5px;
    font-weight: 800;
    color: #3b0764;
    margin-bottom: 5px;
}
.art_input, .art_select, .art_textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #d8b4fe;
    background: #faf8ff;
    border-radius: 12px;
    padding: 9px 12px;
    font-family: "Assistant", sans-serif;
    font-size: 15px;
    font-weight: 600;
    color: #1e1b4b;
    outline: none;
}
.art_input:focus, .art_select:focus, .art_textarea:focus {
    background: #ffffff;
    border-color: #7c3aed;
    box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.13);
}
.art_photo_uploader {
    display: flex;
    align-items: center;
    gap: 12px;
    background: #faf5ff;
    border: 1px dashed #c084fc;
    border-radius: 14px;
    padding: 10px 14px;
}
.art_photo_preview {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #a855f7;
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 18px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}
.art_photo_preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.art_md_bar {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    padding: 7px 9px;
    background: #f3e8ff;
    border: 1px solid #d8b4fe;
    border-bottom: none;
    border-radius: 12px 12px 0 0;
}
.art_md_btn {
    border: 1px solid #e9d5ff;
    background: #ffffff;
    color: #3b0764;
    border-radius: 8px;
    padding: 4px 10px;
    font-size: 12.5px;
    font-weight: 800;
    cursor: pointer;
}
.art_md_btn:hover { background: #ede9fe; }
#artBodyInput {
    border-radius: 0 0 12px 12px;
    min-height: 220px;
    line-height: 1.65;
}
.art_checks_row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin: 12px 0 16px;
    font-size: 14.5px;
    font-weight: 700;
}
.art_checks_row label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    cursor: pointer;
}
.art_comments_box {
    margin-top: 10px;
    padding: 10px 14px;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 12px;
}
.art_cmt_item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 6px 0;
    border-bottom: 1px solid #f3e8ff;
    font-size: 13.5px;
}
.art_cmt_item:last-child { border-bottom: none; }
</style>
</head>
<body>
<div class="content">
    <?php include 'widgets/header.php'; ?>

    <div class="art_adm_wrap">
        <div class="art_adm_hero">
            <div>
                <h1>📚 ניהול מאמרים ומגזין רצי הבירה</h1>
                <p>העלאת מאמרים של חברי הקבוצה ומדריכי ריצה, תמונת כותב אופציונלית, שליטה מלאה בסדר התצוגה וניהול תגובות</p>
            </div>
            <div class="art_adm_hero_btns">
                <button type="button" class="art_btn art_btn_white" onclick="ArtAdmin.openNewForm()">+ כתיבת מאמר חדש</button>
                <a href="../articles.html" target="_blank" class="art_btn art_btn_ghost">👁 צפייה במגזין החי באתר &larr;</a>
            </div>
        </div>

        <!-- טופס הוספת / עריכת מאמר -->
        <div class="art_card" id="artEditorCard">
            <div class="art_card_head">
                <div class="art_card_title" id="artFormHeading">✍️ הוספת מאמר חדש</div>
                <button type="button" class="art_btn art_btn_soft" onclick="ArtAdmin.openNewForm()">איפוס טופס למאמר חדש</button>
            </div>

            <form id="artAdminForm" onsubmit="return ArtAdmin.saveArticle(event);">
                <input type="hidden" id="artId" value="0">
                <input type="hidden" id="artAuthorPhotoData" value="">
                <input type="hidden" id="artCoverPhotoData" value="">

                <div class="art_form_grid">
                    <div class="art_field" style="grid-column: span 2;">
                        <label for="artTitleInput">כותרת המאמר *</label>
                        <input type="text" id="artTitleInput" class="art_input" required placeholder="לדוגמה: הדרך שלי למרתון הראשון עם רצי הבירה">
                    </div>

                    <div class="art_field">
                        <label for="artCategorySelect">קטגוריה ראשית</label>
                        <select id="artCategorySelect" class="art_select">
                            <option value="members">💜 מאמרי חברי הקבוצה וסיכומי מרוץ</option>
                            <option value="jerusalem">⛰️ מסלולי ריצה בירושלים</option>
                            <option value="guides">🎯 מדריכי אימון, תזונה ונעליים</option>
                        </select>
                    </div>
                </div>

                <div class="art_form_grid">
                    <div class="art_field">
                        <label for="artAuthorInput">שם כותב/ת המאמר (ניתן לבחור מהרשימה או להקליד)</label>
                        <input type="text" id="artAuthorInput" list="clubRunnersDatalist" class="art_input" placeholder="לדוגמה: איל אורן">
                        <datalist id="clubRunnersDatalist"></datalist>
                    </div>

                    <div class="art_field">
                        <label for="artAuthorRoleInput">תיאור קצר ליד שם הכותב (לא חובה)</label>
                        <input type="text" id="artAuthorRoleInput" class="art_input" placeholder="לדוגמה: מרתוניסט • רצי הבירה">
                    </div>

                    <div class="art_field">
                        <label for="artBadgeInput">תגית מעל הכותרת (לא חובה — מתמלא אוטומטית)</label>
                        <input type="text" id="artBadgeInput" class="art_input" placeholder="לדוגמה: 💜 סיכום מרתון אישי">
                    </div>

                    <div class="art_field">
                        <label for="artReadMinInput">זמן קריאה משוער (דקות)</label>
                        <input type="number" id="artReadMinInput" class="art_input" min="1" max="45" value="4">
                    </div>
                </div>

                <!-- תמונת כותב אופציונלית + תמונת נושא אופציונלית -->
                <div class="art_form_grid">
                    <div class="art_field">
                        <label>תמונה של כותב/ת המאמר (אופציונלי — לא חובה)</label>
                        <div class="art_photo_uploader">
                            <div class="art_photo_preview" id="authorAvatarPreview"><span>👤</span></div>
                            <div style="flex:1;">
                                <input type="file" id="authorPhotoFile" accept="image/*" style="font-size:12.5px; max-width:220px;">
                                <div style="font-size:11.5px; color:#64748b; margin-top:3px;">אם לא תיבחר תמונה, יוצג אוטומטית עיגול מעוצב עם ראשי התיבות של הכותב.</div>
                            </div>
                            <button type="button" id="btnClearAuthorPhoto" class="art_icon_btn is-danger" style="display:none;" onclick="ArtAdmin.clearAuthorPhoto()">✕ הסר</button>
                        </div>
                    </div>

                    <div class="art_field">
                        <label>תמונה מתוך המרוץ / האימון בגוף המאמר (אופציונלי — לא חובה)</label>
                        <div class="art_photo_uploader">
                            <div class="art_photo_preview" id="coverImagePreview" style="border-radius:12px;"><span>🖼️</span></div>
                            <div style="flex:1;">
                                <input type="file" id="coverPhotoFile" accept="image/*" style="font-size:12.5px; max-width:220px;">
                                <div style="font-size:11.5px; color:#64748b; margin-top:3px;">תמונה רחבה אופציונלית שתוצג בראש המאמר.</div>
                            </div>
                            <button type="button" id="btnClearCoverPhoto" class="art_icon_btn is-danger" style="display:none;" onclick="ArtAdmin.clearCoverPhoto()">✕ הסר</button>
                        </div>
                    </div>
                </div>

                <!-- תוכן המאמר עם סרגל עיצוב נוח -->
                <div class="art_field" style="margin-bottom:14px;">
                    <label for="artBodyInput">תוכן המאמר המלא *</label>
                    <div class="art_md_bar">
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertWrap('## ', '', 'כותרת משנה')">H2 כותרת פסקה</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertWrap('**', '**', 'טקסט מודגש')"><b>B מודגש</b></button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertWrap('*', '*', 'טקסט נטוי')"><i>I נטוי</i></button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertWrap('==', '==', 'הדגשת מרקר')">🖍️ מרקר</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertWrap('\n• ', '', 'נקודה ברשימה')">• נקודה ברשימה</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertLink()">🔗 קישור</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertText('🫡')">🫡</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertText('🙏🏻')">🙏🏻</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertText('🔥')">🔥</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertText('👑')">👑</button>
                        <button type="button" class="art_md_btn" onclick="ArtAdmin.insertText('🏃')">🏃</button>
                    </div>
                    <textarea id="artBodyInput" class="art_textarea" placeholder="הדבק או כתוב כאן את המאמר... הפרד פסקאות בשורה ריקה."></textarea>
                </div>

                <div class="art_form_grid">
                    <div class="art_field">
                        <label for="artExcerptInput">תקציר קצר לכרטיס בעמוד הבית (אופציונלי — נוצר אוטומטית אם ריק)</label>
                        <textarea id="artExcerptInput" class="art_textarea" rows="2" placeholder="2 משפטים קצרים שיופיעו בכרטיס התצוגה המקדימה בעמוד הראשי..."></textarea>
                    </div>
                    <div class="art_field">
                        <label for="artExternalUrlInput">קישור לעמוד חיצוני/ייעודי במקום מאמר רגיל (השאר ריק למאמר רגיל)</label>
                        <input type="text" id="artExternalUrlInput" class="art_input" dir="ltr" placeholder="למשל ./jerusalem-marathon-pace.html (השאר ריק למאמר רגיל)">
                    </div>
                </div>

                <div class="art_checks_row">
                    <label><input type="checkbox" id="artIsPublished" checked> פורסם וגלוי באתר</label>
                    <label><input type="checkbox" id="artShowOnHome" checked> הצג גם באזור המאמרים בעמוד הראשי</label>
                </div>

                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <button type="submit" id="artSaveSubmitBtn" class="art_btn art_btn_primary">💾 שמור ופרסם מאמר</button>
                    <span id="artSaveStatus" class="art_toast"></span>
                </div>
            </form>
        </div>

        <!-- רשימת המאמרים + שליטה בסדר התצוגה -->
        <div class="art_card">
            <div class="art_card_head">
                <div>
                    <div class="art_card_title">↕️ סדר התצוגה של המאמרים באתר (גרור שורות או השתמש בחצים)</div>
                    <div style="font-size:13px; color:#64748b; font-weight:600; margin-top:2px;">הסדר שמופיע כאן קובע אוטומטית את סדר המאמרים גם בעמוד המאמרים וגם בעמוד הראשי של האתר.</div>
                </div>
                <span id="artOrderToast" class="art_toast">✓ סדר התצוגה נשמר!</span>
            </div>

            <ul id="artSortableList" class="art_order_list">
                <li style="padding:20px; text-align:center; color:#64748b; font-weight:700;">טוען מאמרים...</li>
            </ul>
        </div>
    </div>
</div>

<script>
var ArtAdmin = {
    articles: [],

    init: function () {
        ArtAdmin.loadAll();

        $('#authorPhotoFile').on('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (!file) return;
            ArtAdmin.compressImageFile(file, 168, 168, true, function (dataUrl) {
                $('#artAuthorPhotoData').val(dataUrl);
                $('#authorAvatarPreview').html('<img src="' + dataUrl + '" alt="כותב">');
                $('#btnClearAuthorPhoto').show();
            });
        });

        $('#coverPhotoFile').on('change', function (e) {
            var file = e.target.files && e.target.files[0];
            if (!file) return;
            ArtAdmin.compressImageFile(file, 880, 520, false, function (dataUrl) {
                $('#artCoverPhotoData').val(dataUrl);
                $('#coverImagePreview').html('<img src="' + dataUrl + '" alt="תמונת מאמר">');
                $('#btnClearCoverPhoto').show();
            });
        });
    },

    compressImageFile: function (file, maxW, maxH, squareCrop, callback) {
        var reader = new FileReader();
        reader.onload = function (ev) {
            var img = new Image();
            img.onload = function () {
                var canvas = document.createElement('canvas');
                var ctx = canvas.getContext('2d');
                if (squareCrop) {
                    canvas.width = maxW;
                    canvas.height = maxH;
                    var side = Math.min(img.width, img.height);
                    var sx = Math.round((img.width - side) / 2);
                    var sy = Math.round((img.height - side) / 2);
                    ctx.drawImage(img, sx, sy, side, side, 0, 0, maxW, maxH);
                } else {
                    var ratio = Math.min(1, maxW / img.width, maxH / img.height);
                    canvas.width = Math.max(1, Math.round(img.width * ratio));
                    canvas.height = Math.max(1, Math.round(img.height * ratio));
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                }
                var out = canvas.toDataURL('image/jpeg', 0.82);
                callback(out);
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    },

    clearAuthorPhoto: function () {
        $('#artAuthorPhotoData').val('');
        $('#authorPhotoFile').val('');
        $('#authorAvatarPreview').html('<span>👤</span>');
        $('#btnClearAuthorPhoto').hide();
    },

    clearCoverPhoto: function () {
        $('#artCoverPhotoData').val('');
        $('#coverPhotoFile').val('');
        $('#coverImagePreview').html('<span>🖼️</span>');
        $('#btnClearCoverPhoto').hide();
    },

    getInitials: function (name) {
        var parts = $.trim(String(name || 'ר')).split(/\s+/);
        if (parts.length >= 2) {
            return parts[0].charAt(0) + parts[parts.length - 1].charAt(0);
        }
        return parts[0].slice(0, 2);
    },

    loadAll: function () {
        $.ajax({
            url: 'php/public_articles_api.php',
            dataType: 'json',
            cache: false,
            data: { action: 'admin_list' },
            success: function (res) {
                if (!res || res.status.ecode !== 0 || !res.data) return;
                ArtAdmin.articles = res.data.articles || [];

                var $dl = $('#clubRunnersDatalist').empty();
                $.each(res.data.runners || [], function (_, nm) {
                    $dl.append($('<option></option>').attr('value', nm));
                });

                ArtAdmin.renderList();
            }
        });
    },

    renderList: function () {
        var $ul = $('#artSortableList').empty();
        if (!ArtAdmin.articles.length) {
            $ul.append('<li style="padding:20px;text-align:center;">אין עדיין מאמרים במערכת.</li>');
            return;
        }

        var catNames = {
            members: '💜 חברי הקבוצה',
            jerusalem: '⛰️ מסלולים בירושלים',
            guides: '🎯 מדריך מקצועי'
        };

        $.each(ArtAdmin.articles, function (idx, a) {
            var $li = $('<li class="art_order_row"></li>').attr('data-id', a.id);
            if (!Number(a.is_published)) $li.addClass('is-draft');

            var $main = $('<div class="art_row_main"></div>');
            $main.append('<span class="art_drag_handle" title="גרור לשינוי סדר">☰</span>');
            $main.append($('<span class="art_pos_num"></span>').text(idx + 1));

            if (a.author_photo) {
                $main.append($('<img class="art_author_mini" alt="">').attr('src', a.author_photo));
            } else {
                $main.append($('<span class="art_author_mini"></span>').text(ArtAdmin.getInitials(a.author_name)));
            }

            var statusPill = Number(a.is_published) ? 'פורסם' : 'טיוטה מוסתרת';
            var homePill = Number(a.show_on_home) ? ' • בעמוד הבית' : '';
            var metaTxt = (a.author_name || '') + ' • ' + (catNames[a.category] || a.category) + ' • ' + statusPill + homePill +
                          ' • 🔥 ' + (a.reactions_total || 0) + ' פרגונים • 💬 ' + (a.comments_count || 0) + ' תגובות';

            var $info = $('<div class="art_row_info"></div>');
            $info.append($('<strong></strong>').text(a.title));
            $info.append($('<div class="art_row_meta"></div>').text(metaTxt));
            $main.append($info);

            var $acts = $('<div class="art_row_actions"></div>');
            var $topBtn = $('<button type="button" class="art_icon_btn" title="נעץ ראשון בראש">📌 לראש</button>');
            $topBtn.on('click', function () { ArtAdmin.moveItem(idx, 0); });

            var $upBtn = $('<button type="button" class="art_icon_btn" title="הזז למעלה">⬆️</button>');
            $upBtn.prop('disabled', idx === 0).on('click', function () { ArtAdmin.moveItem(idx, idx - 1); });

            var $dnBtn = $('<button type="button" class="art_icon_btn" title="הזז למטה">⬇️</button>');
            $dnBtn.prop('disabled', idx === ArtAdmin.articles.length - 1).on('click', function () { ArtAdmin.moveItem(idx, idx + 1); });

            var shareHref = a.external_url
                ? (a.external_url.indexOf('http') === 0 ? a.external_url : ('https://cp-runners.com/' + String(a.external_url).replace(/^\.\/?/, '')))
                : ('https://cp-runners.com/article.php?id=' + a.id);
            var $shareBtn = $('<button type="button" class="art_icon_btn" title="העתק קישור ישיר לשיתוף בפייסבוק / וואטסאפ">🔗 שתף</button>');
            $shareBtn.on('click', function () {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(shareHref);
                    $shareBtn.text('✓ הועתק!');
                    setTimeout(function () { $shareBtn.text('🔗 שתף'); }, 1800);
                } else {
                    window.prompt('העתק קישור ישיר למאמר:', shareHref);
                }
            });

            var $editBtn = $('<button type="button" class="art_icon_btn">✏️ עריכה</button>');
            $editBtn.on('click', function () { ArtAdmin.editArticle(a.id); });

            var $cmtBtn = $('<button type="button" class="art_icon_btn">💬 תגובות (' + (a.comments_count || 0) + ')</button>');
            var $cmtDrawer = $('<div class="art_comments_box" style="display:none; width:100%;"></div>');
            $cmtBtn.on('click', function () {
                if ($cmtDrawer.is(':visible')) {
                    $cmtDrawer.slideUp(120);
                    return;
                }
                ArtAdmin.fillCommentsDrawer($cmtDrawer, a);
                $cmtDrawer.slideDown(120);
            });

            var $delBtn = $('<button type="button" class="art_icon_btn is-danger">🗑️</button>');
            $delBtn.on('click', function () { ArtAdmin.deleteArticle(a.id, a.title); });

            if (idx > 0) $acts.append($topBtn);
            $acts.append($upBtn, $dnBtn, $shareBtn, $editBtn, $cmtBtn, $delBtn);

            $li.append($main, $acts, $cmtDrawer);
            $ul.append($li);
        });

        if ($.fn.sortable) {
            $ul.sortable({
                handle: '.art_drag_handle',
                update: function () {
                    ArtAdmin.persistCurrentDomOrder();
                }
            });
        }
    },

    fillCommentsDrawer: function ($box, article) {
        $box.empty();
        var list = article.comments || [];
        if (!list.length) {
            $box.html('<div style="font-size:13px; color:#64748b;">אין תגובות על מאמר זה עדיין.</div>');
            return;
        }
        $.each(list, function (_, c) {
            var $row = $('<div class="art_cmt_item"></div>');
            var $txt = $('<div></div>');
            $txt.append($('<strong></strong>').text(c.author_name + ' (' + c.date_label + '): '));
            $txt.append($('<span></span>').text(c.comment));
            var $del = $('<button type="button" class="art_icon_btn is-danger">מחק תגובה ✕</button>');
            $del.on('click', function () {
                if (!confirm('למחוק תגובה זו?')) return;
                $.post('php/public_articles_api.php', { action: 'delete_comment', comment_id: c.id }, function () {
                    ArtAdmin.loadAll();
                }, 'json');
            });
            $row.append($txt, $del);
            $box.append($row);
        });
    },

    moveItem: function (fromIdx, toIdx) {
        if (toIdx < 0 || toIdx >= ArtAdmin.articles.length || fromIdx === toIdx) return;
        var item = ArtAdmin.articles.splice(fromIdx, 1)[0];
        ArtAdmin.articles.splice(toIdx, 0, item);
        ArtAdmin.renderList();
        ArtAdmin.persistCurrentDomOrder();
    },

    persistCurrentDomOrder: function () {
        var ids = [];
        $('#artSortableList .art_order_row').each(function (i) {
            $(this).find('.art_pos_num').text(i + 1);
            ids.push($(this).attr('data-id'));
        });
        $.post('php/public_articles_api.php', {
            action: 'reorder_articles',
            ordered_ids: ids.join(',')
        }, function (res) {
            if (res && res.status.ecode === 0) {
                $('#artOrderToast').stop(true, true).fadeIn(150).delay(1800).fadeOut(400);
                ArtAdmin.loadAll();
            }
        }, 'json');
    },

    openNewForm: function () {
        $('#artId').val('0');
        $('#artFormHeading').text('✍️ הוספת מאמר חדש (יתווסף בראש הרשימה)');
        $('#artTitleInput').val('');
        $('#artCategorySelect').val('members');
        $('#artAuthorInput').val('');
        $('#artAuthorRoleInput').val('');
        $('#artBadgeInput').val('');
        $('#artReadMinInput').val('4');
        $('#artBodyInput').val('');
        $('#artExcerptInput').val('');
        $('#artExternalUrlInput').val('');
        $('#artIsPublished').prop('checked', true);
        $('#artShowOnHome').prop('checked', true);
        ArtAdmin.clearAuthorPhoto();
        ArtAdmin.clearCoverPhoto();
        $('html, body').animate({ scrollTop: $('#artEditorCard').offset().top - 70 }, 250);
        $('#artTitleInput').focus();
    },

    editArticle: function (id) {
        var found = null;
        $.each(ArtAdmin.articles, function (_, a) {
            if (Number(a.id) === Number(id)) found = a;
        });
        if (!found) return;

        $('#artId').val(found.id);
        $('#artFormHeading').text('✏️ עריכת מאמר: ' + found.title);
        $('#artTitleInput').val(found.title);
        $('#artCategorySelect').val(found.category || 'members');
        $('#artAuthorInput').val(found.author_name || '');
        $('#artAuthorRoleInput').val(found.author_role || '');
        $('#artBadgeInput').val(found.badge_label || '');
        $('#artReadMinInput').val(found.read_minutes || 4);
        $('#artBodyInput').val(found.body_content || '');
        $('#artExcerptInput').val(found.excerpt || '');
        $('#artExternalUrlInput').val(found.external_url || '');
        $('#artIsPublished').prop('checked', Number(found.is_published) === 1);
        $('#artShowOnHome').prop('checked', Number(found.show_on_home) === 1);

        if (found.author_photo) {
            $('#artAuthorPhotoData').val(found.author_photo);
            $('#authorAvatarPreview').html('<img src="' + found.author_photo + '" alt="">');
            $('#btnClearAuthorPhoto').show();
        } else {
            ArtAdmin.clearAuthorPhoto();
        }

        if (found.cover_image) {
            $('#artCoverPhotoData').val(found.cover_image);
            $('#coverImagePreview').html('<img src="' + found.cover_image + '" alt="">');
            $('#btnClearCoverPhoto').show();
        } else {
            ArtAdmin.clearCoverPhoto();
        }

        $('html, body').animate({ scrollTop: $('#artEditorCard').offset().top - 70 }, 250);
    },

    saveArticle: function (ev) {
        if (ev && ev.preventDefault) ev.preventDefault();
        var $btn = $('#artSaveSubmitBtn').prop('disabled', true);

        var payload = {
            action: 'save_article',
            id: $('#artId').val(),
            title: $.trim($('#artTitleInput').val()),
            category: $('#artCategorySelect').val(),
            author_name: $.trim($('#artAuthorInput').val()),
            author_role: $.trim($('#artAuthorRoleInput').val()),
            badge_label: $.trim($('#artBadgeInput').val()),
            read_minutes: $('#artReadMinInput').val(),
            body_content: $('#artBodyInput').val(),
            excerpt: $.trim($('#artExcerptInput').val()),
            external_url: $.trim($('#artExternalUrlInput').val()),
            author_photo: $('#artAuthorPhotoData').val(),
            cover_image: $('#artCoverPhotoData').val(),
            is_published: $('#artIsPublished').is(':checked') ? 1 : 0,
            show_on_home: $('#artShowOnHome').is(':checked') ? 1 : 0
        };

        $.ajax({
            url: 'php/public_articles_api.php',
            type: 'POST',
            dataType: 'json',
            data: payload,
            success: function (res) {
                $btn.prop('disabled', false);
                if (!res || res.status.ecode !== 0) {
                    alert('השמירה נכשלה: ' + (res && res.status ? res.status.emessage : ''));
                    return;
                }
                $('#artSaveStatus').text('✓ המאמר נשמר ופורסם בהצלחה!').stop(true, true).fadeIn(150).delay(2500).fadeOut(400);
                ArtAdmin.openNewForm();
                ArtAdmin.loadAll();
            },
            error: function () {
                $btn.prop('disabled', false);
                alert('שגיאת תקשורת בשמירת המאמר');
            }
        });
        return false;
    },

    deleteArticle: function (id, title) {
        if (!confirm('למחוק לצמיתות את המאמר "' + title + '"?')) return;
        $.post('php/public_articles_api.php', { action: 'delete_article', id: id }, function (res) {
            if (res && res.status.ecode === 0) {
                ArtAdmin.loadAll();
            }
        }, 'json');
    },

    insertWrap: function (prefix, suffix, placeholder) {
        var ta = document.getElementById('artBodyInput');
        if (!ta) return;
        var s = ta.selectionStart || 0, e = ta.selectionEnd || 0, v = ta.value || '';
        var inner = v.substring(s, e) || placeholder;
        ta.value = v.substring(0, s) + prefix + inner + suffix + v.substring(e);
        ta.focus();
        if (ta.setSelectionRange) ta.setSelectionRange(s + prefix.length, s + prefix.length + inner.length);
    },

    insertText: function (txt) {
        var ta = document.getElementById('artBodyInput');
        if (!ta) return;
        var s = ta.selectionStart || 0, e = ta.selectionEnd || 0, v = ta.value || '';
        ta.value = v.substring(0, s) + txt + v.substring(e);
        ta.focus();
        if (ta.setSelectionRange) ta.setSelectionRange(s + txt.length, s + txt.length);
    },

    insertLink: function () {
        var url = window.prompt('הדבק כתובת קישור:', 'https://');
        if (!url || url === 'https://') return;
        var lbl = window.prompt('טקסט הקישור:', 'לחצו כאן') || url;
        ArtAdmin.insertText('[' + lbl + '](' + $.trim(url) + ')');
    }
};

$(function () {
    ArtAdmin.init();
});
</script>
</body>
</html>
