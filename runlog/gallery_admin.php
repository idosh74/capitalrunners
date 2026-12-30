<?php
require_once 'php/html_page_init.php';
$loggedRunnerId = (int)$memberAuthentication->getMemberId();
$isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
if (!$isAdmin) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>רצי הבירה - ניהול גלריית אירועים ותמונות WebP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;600;700;800&family=Rubik:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="./css/runlog.css?v=<?php echo CSS_VERSION;?>" rel="stylesheet" type="text/css"/>
<script src="./js/jquery.min.js" type="text/javascript"></script>
<style>
.ga_wrap {
    max-width: 1180px;
    margin: 22px auto 60px;
    padding: 0 16px;
    font-family: "Assistant", sans-serif;
    color: #1e1035;
    box-sizing: border-box;
}
.ga_card {
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 20px;
    padding: 20px 22px;
    box-shadow: 0 10px 28px rgba(76, 29, 149, 0.06);
    margin-bottom: 18px;
}
.ga_head_row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.ga_h1 {
    font-family: "Rubik", sans-serif;
    font-size: 24px;
    font-weight: 800;
    color: #1e1035;
}
.ga_sub {
    font-size: 14.5px;
    color: #64748b;
    font-weight: 600;
    margin-top: 3px;
}
.ga_btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 16px;
    border-radius: 999px;
    border: 1px solid transparent;
    font-family: "Rubik", sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
}
.ga_btn_primary {
    background: linear-gradient(135deg, #4c1d95, #6d28d9 50%, #d91b82);
    color: #ffffff;
    box-shadow: 0 5px 15px rgba(109, 40, 217, 0.24);
}
.ga_btn_primary:hover { opacity: 0.94; }
.ga_btn_soft {
    background: #f3e8ff;
    color: #4c1d95;
    border-color: #d8b4fe;
}
.ga_btn_soft:hover { background: #e9d5ff; }
.ga_btn_green {
    background: #059669;
    color: #ffffff;
}
.ga_btn_green:hover { background: #047857; }
.ga_btn_danger {
    background: #fef2f2;
    color: #b91c1c;
    border-color: #fecaca;
}
.ga_btn_danger:hover { background: #fee2e2; }

.ga_core_grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 10px;
    margin-top: 12px;
}
.ga_core_chip {
    padding: 10px 13px;
    border-radius: 13px;
    background: #faf8ff;
    border: 1px solid #e9d5ff;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.ga_badge_ok {
    background: #d1fae5;
    color: #065f46;
    font-weight: 800;
    font-size: 11.5px;
    padding: 2px 8px;
    border-radius: 999px;
}
.ga_badge_wait {
    background: #fef3c7;
    color: #92400e;
    font-weight: 800;
    font-size: 11.5px;
    padding: 2px 8px;
    border-radius: 999px;
}

.ga_layout {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 18px;
    align-items: start;
}
@media (max-width: 900px) {
    .ga_layout { grid-template-columns: 1fr; }
}

.ga_album_list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 12px;
}
.ga_album_row {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px;
    border-radius: 15px;
    border: 2px solid #f3e8ff;
    background: #faf8ff;
    cursor: pointer;
    transition: all 0.14s ease;
}
.ga_album_row:hover { border-color: #c084fc; background: #ffffff; }
.ga_album_row.is-active {
    border-color: #d91b82;
    background: #fdf2f8;
    box-shadow: 0 6px 18px rgba(217, 27, 130, 0.10);
}
.ga_album_thumb {
    width: 62px;
    height: 62px;
    border-radius: 11px;
    object-fit: cover;
    background: #1a0b2e;
    flex-shrink: 0;
    border: 1px solid #e9d5ff;
}
.ga_album_meta { flex: 1; min-width: 0; }
.ga_album_cat {
    font-size: 11.5px;
    font-weight: 800;
    color: #7c3aed;
}
.ga_album_title {
    font-family: "Rubik", sans-serif;
    font-size: 15px;
    font-weight: 800;
    color: #1e1035;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ga_album_sub {
    font-size: 12px;
    color: #64748b;
    font-weight: 700;
}
.ga_ord_btns {
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.ga_ord_btn {
    border: 1px solid #e9d5ff;
    background: #ffffff;
    border-radius: 7px;
    font-size: 11px;
    padding: 2px 6px;
    cursor: pointer;
    font-weight: 800;
    color: #4c1d95;
}
.ga_ord_btn:hover { background: #f3e8ff; }

.ga_form_grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-top: 12px;
}
@media (max-width: 640px) {
    .ga_form_grid { grid-template-columns: 1fr; }
}
.ga_field { display: flex; flex-direction: column; gap: 5px; }
.ga_field.is-full { grid-column: 1 / -1; }
.ga_field label {
    font-size: 13px;
    font-weight: 800;
    color: #4c1d95;
}
.ga_field input[type="text"],
.ga_field input[type="date"],
.ga_field input[type="number"],
.ga_field select,
.ga_field textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 9px 12px;
    border-radius: 11px;
    border: 1px solid #d8b4fe;
    background: #faf8ff;
    font-family: "Assistant", sans-serif;
    font-size: 14.5px;
    font-weight: 600;
    color: #1e1035;
    outline: none;
}
.ga_field input:focus, .ga_field select:focus, .ga_field textarea:focus {
    background: #ffffff;
    border-color: #7c3aed;
}

.ga_dropzone {
    margin-top: 16px;
    padding: 22px 18px;
    border: 2px dashed #c084fc;
    border-radius: 18px;
    background: linear-gradient(135deg, #faf5ff 0%, #fdf2f8 100%);
    text-align: center;
}
.ga_dropzone.is-dragover {
    border-color: #d91b82;
    background: #fce7f3;
}
.ga_prog_wrap {
    display: none;
    margin-top: 14px;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 12px;
    padding: 10px 14px;
}
.ga_prog_bar_bg {
    width: 100%;
    height: 10px;
    background: #f3e8ff;
    border-radius: 999px;
    overflow: hidden;
    margin-top: 6px;
}
.ga_prog_bar_fill {
    height: 100%;
    width: 0%;
    background: linear-gradient(90deg, #6d28d9, #d91b82);
    transition: width 0.18s ease;
}

.ga_photos_grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 13px;
    margin-top: 16px;
}
.ga_photo_card {
    border: 2px solid #ede9fe;
    border-radius: 16px;
    overflow: hidden;
    background: #ffffff;
    display: flex;
    flex-direction: column;
}
.ga_photo_card.is-cover {
    border-color: #d91b82;
    box-shadow: 0 6px 18px rgba(217, 27, 130, 0.14);
}
.ga_photo_img_wrap {
    position: relative;
    height: 148px;
    background: #120721;
}
.ga_photo_img_wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ga_cover_ribbon {
    position: absolute;
    top: 8px;
    right: 8px;
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #ffffff;
    font-size: 11px;
    font-weight: 800;
    padding: 3px 9px;
    border-radius: 999px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
}
.ga_size_pill {
    position: absolute;
    bottom: 7px;
    left: 7px;
    background: rgba(18, 7, 33, 0.78);
    color: #e9d5ff;
    font-size: 10.5px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 8px;
    direction: ltr;
}
.ga_photo_body {
    padding: 9px 10px;
    display: flex;
    flex-direction: column;
    gap: 7px;
}
.ga_photo_cap_inp {
    width: 100%;
    box-sizing: border-box;
    padding: 6px 8px;
    border: 1px solid #e9d5ff;
    border-radius: 8px;
    font-size: 12.5px;
    font-family: "Assistant", sans-serif;
}
.ga_photo_actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}
.ga_mini_btn {
    border: 1px solid #e9d5ff;
    background: #faf8ff;
    color: #4c1d95;
    font-size: 11.5px;
    font-weight: 800;
    padding: 4px 8px;
    border-radius: 8px;
    cursor: pointer;
}
.ga_mini_btn:hover { background: #f3e8ff; }
.ga_mini_btn.is-del {
    color: #b91c1c;
    border-color: #fecaca;
    background: #fef2f2;
}
.ga_mini_btn.is-del:hover { background: #fee2e2; }
.ga_toast {
    position: fixed;
    top: 22px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 99999;
    background: linear-gradient(135deg, #059669, #047857);
    color: #ffffff;
    padding: 12px 24px;
    border-radius: 999px;
    border: 2px solid #a7f3d0;
    font-family: "Rubik", sans-serif;
    font-weight: 800;
    font-size: 14.5px;
    box-shadow: 0 14px 34px rgba(5, 150, 105, 0.35);
    display: none;
    white-space: nowrap;
}
</style>
</head>
<body>
<?php require 'widgets/header.php'; ?>

<div class="ga_wrap">
    <!-- כרטיס עליון: המרת תמונות האתר ל-WebP בלחיצה אחת (סעיף 16ב) -->
    <div class="ga_card">
        <div class="ga_head_row">
            <div>
                <div class="ga_h1">📸 ניהול גלריית אירועים ואופטימיזציית תמונות (WebP)</div>
                <div class="ga_sub">העלאת תיקיות אירועים לפי נושא ותאריך (מרתונים בעולם, תחרויות בישראל, אימונים), בחירת תמונה ראשית והמרה אוטומטית ל-WebP מהיר.</div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="../#gallery" target="_blank" class="ga_btn ga_btn_soft">👁️ צפייה בגלריה בדף הבית ↗</a>
                <button type="button" class="ga_btn ga_btn_primary" onclick="GalAdm.newAlbum()">+ יצירת תיקיית אירוע חדשה</button>
            </div>
        </div>

        <div style="margin-top:16px; padding-top:14px; border-top:1px solid #f3e8ff;">
            <div class="ga_head_row">
                <div>
                    <strong style="font-family:'Rubik',sans-serif; font-size:15px; color:#2e1065;">⚡ מהירות האתר (סעיף 16ב): המרת תמונות דף הבית ל-WebP</strong>
                    <span style="font-size:13px; color:#64748b; margin-right:8px;">יוצר עותקי WebP קלים ומהירים ל-hero, team1, race ו-logo מבלי למחוק את קבצי ה-JPEG המקוריים.</span>
                </div>
                <button type="button" id="btnOptimizeCore" class="ga_btn ga_btn_green" onclick="GalAdm.optimizeCoreImages()">⚡ המר תמונות ליבה ל-WebP</button>
            </div>
            <div id="coreImagesStatusGrid" class="ga_core_grid"></div>
        </div>
    </div>

    <div class="ga_layout">
        <!-- עמודה ימנית: רשימת תיקיות / אירועים -->
        <div class="ga_card">
            <div class="ga_head_row">
                <strong style="font-family:'Rubik',sans-serif; font-size:17px;">🗂️ תיקיות אירועים (<span id="albumsCountLbl">0</span>)</strong>
                <button type="button" class="ga_btn ga_btn_soft" style="padding:5px 12px; font-size:12.5px;" onclick="GalAdm.newAlbum()">+ חדש</button>
            </div>
            <div id="albumsListContainer" class="ga_album_list"></div>
        </div>

        <!-- עמודה שמאלית: עריכת פרטי האירוע + העלאת תיקיית תמונות / עריכת תמונות -->
        <div class="ga_card" id="albumEditorCard">
            <div class="ga_head_row">
                <strong id="editorHeaderTitle" style="font-family:'Rubik',sans-serif; font-size:19px; color:#2e1035;">יצירת תיקיית אירוע חדשה</strong>
                <button type="button" id="btnDeleteAlbum" class="ga_btn ga_btn_danger" style="display:none; padding:6px 13px; font-size:12.5px;" onclick="GalAdm.deleteCurrentAlbum()">🗑️ מחיקת תיקייה</button>
            </div>

            <form id="albumMetaForm" onsubmit="return GalAdm.saveAlbumMeta(event);">
                <input type="hidden" id="albId" value="0">
                <div class="ga_form_grid">
                    <div class="ga_field">
                        <label for="albCatKey">נושא / קטגוריה ראשית</label>
                        <select id="albCatKey" onchange="GalAdm.onCatPresetChange()">
                            <option value="world_marathons">🌍 מרתונים בעולם</option>
                            <option value="races">🏁 תחרויות בישראל</option>
                            <option value="workouts">🏟️ אימונים בירושלים</option>
                            <option value="community">💜 הווי וקהילה</option>
                        </select>
                    </div>
                    <div class="ga_field">
                        <label for="albCatLabel">תווית נושא בעברית (למשל: מרתונים בעולם / תחרויות)</label>
                        <input type="text" id="albCatLabel" placeholder="מרתונים בעולם" required>
                    </div>
                    <div class="ga_field">
                        <label for="albTitle">שם האירוע בעברית * (למשל: ולנסיה 2026 / טבריה 2027)</label>
                        <input type="text" id="albTitle" placeholder="לדוגמה: ולנסיה 2026" required>
                    </div>
                    <div class="ga_field">
                        <label for="albTitleEn">שם האירוע באנגלית (לדף /en/ — אופציונלי)</label>
                        <input type="text" id="albTitleEn" dir="ltr" placeholder="e.g. Valencia Marathon 2026">
                    </div>
                    <div class="ga_field">
                        <label for="albEventDate">תאריך האירוע (למיון כרונולוגי)</label>
                        <input type="date" id="albEventDate" dir="ltr">
                    </div>
                    <div class="ga_field">
                        <label for="albDateDisplay">תצוגת תאריך בכרטיס (למשל: דצמבר 2026 / ינואר 2027)</label>
                        <input type="text" id="albDateDisplay" placeholder="דצמבר 2026">
                    </div>
                    <div class="ga_field is-full">
                        <label for="albDesc">תיאור קצר של האירוע (יופיע בראש האלבום כשנכנסים אליו)</label>
                        <textarea id="albDesc" rows="2" placeholder="כמה מילים על המשלחת, המרוץ או האימון..."></textarea>
                    </div>
                    <div class="ga_field" style="flex-direction:row; align-items:center; gap:18px; grid-column:1 / -1; padding-top:4px;">
                        <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer; font-size:14px;">
                            <input type="checkbox" id="albShowHome" checked> הצג כרטיס בעמוד הראשי
                        </label>
                        <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer; font-size:14px;">
                            <input type="checkbox" id="albPublished" checked> מפורסם וגלוי באתר
                        </label>
                        <input type="hidden" id="albCatLabelEn" value="MARATHONS ABROAD">
                        <input type="hidden" id="albSortOrder" value="100">
                    </div>
                </div>

                <div style="margin-top:14px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <button type="submit" class="ga_btn ga_btn_primary" id="btnSaveAlbumMeta">💾 שמירת פרטי האירוע</button>
                    <span id="albSavedHint" style="font-size:13px; font-weight:800; color:#059669;"></span>
                </div>
            </form>

            <!-- אזור העלאת תיקיית תמונות / קבצים מרובים -->
            <div id="photosSectionWrap" style="display:none; margin-top:22px; padding-top:18px; border-top:2px solid #f3e8ff;">
                <div class="ga_head_row">
                    <div>
                        <strong style="font-family:'Rubik',sans-serif; font-size:17px; color:#1e1035;">🖼️ תמונות בתיקייה זו (<span id="albumPhotosCount">0</span>) • 🛡️ מוגנות בכספת נגד מחיקה ב-Git Deploy</strong>
                        <div style="font-size:13px; color:#64748b; font-weight:600;">כל תמונה נשמרת גם בכספת גיבוי מחוץ ל-public_html ובמסד הנתונים, כך שדיפלוי מ-GitHub לעולם לא ימחק אותה שוב.</div>
                    </div>
                    <button type="button" id="btnClearMissingPhotos" class="ga_btn ga_btn_danger" style="display:none;" onclick="GalAdm.clearMissingPhotos()">🧹 נקה תמונות חסרות להעלאה מחדש</button>
                </div>

                <div id="uploadDropzone" class="ga_dropzone">
                    <div style="font-family:'Rubik',sans-serif; font-size:16px; font-weight:800; color:#3b0764; margin-bottom:6px;">
                        גררו לכאן תמונות או תיקייה שלמה מהמחשב
                    </div>
                    <div style="font-size:13px; color:#64748b; margin-bottom:14px;">
                        תומך ב-JPG, PNG, WebP, HEIC — כיווץ והמרה אוטומטית ל-WebP מהיר
                    </div>
                    <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:10px;">
                        <button type="button" class="ga_btn ga_btn_primary" onclick="document.getElementById('inpFolderUpload').click()">
                            📁 העלאת תיקיית תמונות שלמה
                        </button>
                        <button type="button" class="ga_btn ga_btn_soft" onclick="document.getElementById('inpFilesUpload').click()">
                            🖼️ בחירת תמונות מרובות
                        </button>
                    </div>
                    <input type="file" id="inpFolderUpload" webkitdirectory directory multiple accept="image/*" style="display:none" onchange="GalAdm.handleFilesSelected(this.files); this.value='';">
                    <input type="file" id="inpFilesUpload" multiple accept="image/*" style="display:none" onchange="GalAdm.handleFilesSelected(this.files); this.value='';">

                    <div id="uploadProgressBox" class="ga_prog_wrap">
                        <div style="display:flex; justify-content:space-between; font-size:13px; font-weight:800; color:#4c1d95;">
                            <span id="uploadProgressText">מכווץ ומעלה תמונות...</span>
                            <span id="uploadProgressPct">0%</span>
                        </div>
                        <div class="ga_prog_bar_bg">
                            <div id="uploadProgressFill" class="ga_prog_bar_fill"></div>
                        </div>
                    </div>
                </div>

                <div id="albumPhotosGrid" class="ga_photos_grid"></div>
            </div>
        </div>
    </div>
</div>

<div id="gaToast" class="ga_toast"></div>

<script>
var GalAdm = (function () {
    var API_URL = 'php/public_gallery_api.php';
    var albums = [];
    var currentAlbum = null;

    var CAT_PRESETS = {
        world_marathons: { he: 'מרתונים בעולם', en: 'MARATHONS ABROAD' },
        races:           { he: 'תחרויות בישראל', en: 'RACES IN ISRAEL' },
        workouts:        { he: 'אימונים בירושלים', en: 'JERUSALEM WORKOUTS' },
        community:       { he: 'הווי וקהילה', en: 'CLUB COMMUNITY' }
    };

    function toast(msg) {
        var $t = $('#gaToast');
        $t.text(msg).fadeIn(160);
        clearTimeout(window.__gaToastT);
        window.__gaToastT = setTimeout(function () { $t.fadeOut(240); }, 2800);
    }

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function imgUrl(relPath) {
        if (!relPath) return '../hero.jpeg';
        if (/^https?:\/\//i.test(relPath)) return relPath;
        return '../' + String(relPath).replace(/^\.?\//, '');
    }

    function renderCoreStatus(coreList) {
        var html = '';
        (coreList || []).forEach(function (c) {
            var origKb = c.jpeg_bytes ? Math.round(c.jpeg_bytes / 1024) + 'KB' : '—';
            var badge = c.webp_ready
                ? '<span class="ga_badge_ok">✓ WebP (' + Math.round(c.webp_bytes / 1024) + 'KB)</span>'
                : '<span class="ga_badge_wait">ממתין להמרה (' + origKb + ')</span>';
            html += '<div class="ga_core_chip"><strong dir="ltr">' + esc(c.jpeg) + '</strong>' + badge + '</div>';
        });
        $('#coreImagesStatusGrid').html(html);
    }

    function renderAlbumsList() {
        $('#albumsCountLbl').text(albums.length);
        if (!albums.length) {
            $('#albumsListContainer').html('<div style="padding:18px; text-align:center; color:#64748b; font-weight:700;">עדיין אין אלבומים. לחצו על "+ חדש" ליצירת האירוע הראשון!</div>');
            return;
        }
        var curId = currentAlbum ? Number(currentAlbum.id) : 0;
        var html = '';
        albums.forEach(function (a, idx) {
            var activeCls = (Number(a.id) === curId) ? ' is-active' : '';
            var visBadge = a.is_published ? '' : ' <span style="color:#b91c1c;">(מוסתר)</span>';
            var datePart = a.date_display ? (' • ' + esc(a.date_display)) : '';
            html += '<div class="ga_album_row' + activeCls + '" onclick="GalAdm.selectAlbum(' + a.id + ')">' +
                '<img class="ga_album_thumb" src="' + esc(imgUrl(a.cover_thumb_path || a.cover_path)) + '" alt="">' +
                '<div class="ga_album_meta">' +
                    '<div class="ga_album_cat">' + esc(a.category_label) + datePart + visBadge + '</div>' +
                    '<div class="ga_album_title">' + esc(a.title) + '</div>' +
                    '<div class="ga_album_sub">' + a.photo_count + ' תמונות' + (a.show_on_home ? ' • בדף הראשי' : '') + '</div>' +
                '</div>' +
                '<div class="ga_ord_btns" onclick="event.stopPropagation();">' +
                    (idx > 0 ? '<button type="button" class="ga_ord_btn" title="הזז למעלה" onclick="GalAdm.moveAlbum(' + idx + ',-1)">▲</button>' : '') +
                    (idx < albums.length - 1 ? '<button type="button" class="ga_ord_btn" title="הזז למטה" onclick="GalAdm.moveAlbum(' + idx + ',1)">▼</button>' : '') +
                '</div>' +
            '</div>';
        });
        $('#albumsListContainer').html(html);
    }

    function loadAll(autoSelectId) {
        $.getJSON(API_URL, { action: 'list_admin', _t: Date.now() }, function (res) {
            if (!res || res.status.ecode !== 0) return;
            renderCoreStatus(res.data.core_images || []);
            albums = res.data.albums || [];
            renderAlbumsList();
            if (autoSelectId) {
                selectAlbum(autoSelectId);
            } else if (!currentAlbum && albums.length) {
                selectAlbum(albums[0].id);
            }
        });
    }

    function selectAlbum(albumId) {
        $.getJSON(API_URL, { action: 'get_album', album_id: albumId, _t: Date.now() }, function (res) {
            if (!res || res.status.ecode !== 0 || !res.data.album) return;
            currentAlbum = res.data.album;
            $('#editorHeaderTitle').text('עריכת תיקיית אירוע: ' + currentAlbum.title);
            $('#btnDeleteAlbum').show();
            $('#albId').val(currentAlbum.id);
            $('#albCatKey').val(currentAlbum.category_key || 'races');
            $('#albCatLabel').val(currentAlbum.category_label || '');
            $('#albCatLabelEn').val(currentAlbum.category_label_en || '');
            $('#albTitle').val(currentAlbum.title || '');
            $('#albTitleEn').val(currentAlbum.title_en || '');
            $('#albEventDate').val(currentAlbum.event_date || '');
            $('#albDateDisplay').val(currentAlbum.date_display || '');
            $('#albDesc').val(currentAlbum.description || '');
            $('#albSortOrder').val(currentAlbum.sort_order || 100);
            $('#albShowHome').prop('checked', !!currentAlbum.show_on_home);
            $('#albPublished').prop('checked', !!currentAlbum.is_published);
            $('#photosSectionWrap').show();
            renderPhotosGrid();
            renderAlbumsList();
        });
    }

    function newAlbum() {
        currentAlbum = null;
        $('#editorHeaderTitle').text('➕ יצירת תיקיית אירוע חדשה');
        $('#btnDeleteAlbum').hide();
        $('#albId').val(0);
        $('#albCatKey').val('world_marathons');
        $('#albCatLabel').val('מרתונים בעולם');
        $('#albCatLabelEn').val('MARATHONS ABROAD');
        $('#albTitle').val('');
        $('#albTitleEn').val('');
        $('#albEventDate').val('');
        $('#albDateDisplay').val('');
        $('#albDesc').val('');
        $('#albSortOrder').val(10);
        $('#albShowHome').prop('checked', true);
        $('#albPublished').prop('checked', true);
        $('#photosSectionWrap').hide();
        renderAlbumsList();
        $('#albTitle').focus();
    }

    function onCatPresetChange() {
        var k = $('#albCatKey').val();
        if (CAT_PRESETS[k]) {
            $('#albCatLabel').val(CAT_PRESETS[k].he);
            $('#albCatLabelEn').val(CAT_PRESETS[k].en);
        }
    }

    function saveAlbumMeta(ev) {
        if (ev && ev.preventDefault) ev.preventDefault();
        var payload = {
            action: 'save_album',
            id: $('#albId').val(),
            category_key: $('#albCatKey').val(),
            category_label: $('#albCatLabel').val(),
            category_label_en: $('#albCatLabelEn').val(),
            title: $('#albTitle').val(),
            title_en: $('#albTitleEn').val(),
            event_date: $('#albEventDate').val(),
            date_display: $('#albDateDisplay').val(),
            description: $('#albDesc').val(),
            sort_order: $('#albSortOrder').val(),
            show_on_home: $('#albShowHome').is(':checked') ? 1 : 0,
            is_published: $('#albPublished').is(':checked') ? 1 : 0
        };
        var $btn = $('#btnSaveAlbumMeta').prop('disabled', true).text('⏳ שומר...');
        $('#albSavedHint').text('');
        $.ajax({
            url: API_URL,
            type: 'POST',
            data: payload,
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false);
                if (!res || !res.status || res.status.ecode !== 0) {
                    $btn.text('💾 שמירת פרטי האירוע');
                    alert(res && res.status ? res.status.emessage : 'שגיאה בשמירה');
                    return;
                }
                var nowStr = new Date().toLocaleTimeString('he-IL', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                $btn.text('✓ נשמר בהצלחה!');
                $('#albSavedHint').html('✓ נשמר ומפורסם בדף הבית (' + nowStr + ')');
                setTimeout(function () { $btn.text('💾 שמירת פרטי האירוע'); }, 2400);
                toast('✓ השינויים נשמרו בתיקיית האירוע!');
                loadAll(res.data.album_id);
            },
            error: function (xhr) {
                $btn.prop('disabled', false).text('💾 שמירת פרטי האירוע');
                alert('שגיאת תקשורת בשמירה (HTTP ' + (xhr ? xhr.status : '?') + ')');
            }
        });
        return false;
    }

    function renderPhotosGrid() {
        var list = (currentAlbum && currentAlbum.photos) ? currentAlbum.photos : [];
        $('#albumPhotosCount').text(list.length);
        var missingCnt = 0;
        list.forEach(function (p) { if (p.missing_on_disk) missingCnt++; });
        if (missingCnt > 0) {
            $('#btnClearMissingPhotos').show().text('🧹 נקה ' + missingCnt + ' תמונות חסרות בשרת (לפני העלאה מחדש)');
        } else {
            $('#btnClearMissingPhotos').hide();
        }
        if (!list.length) {
            $('#albumPhotosGrid').html('<div style="grid-column:1/-1; padding:18px; text-align:center; color:#64748b; font-weight:700;">התיקייה ריקה — העלו תיקיית תמונות או בחרו תמונות למעלה.</div>');
            return;
        }
        var covId = Number(currentAlbum.cover_photo_id || 0);
        var html = '';
        list.forEach(function (p) {
            var isCov = (Number(p.id) === covId);
            var kbTxt = p.missing_on_disk ? '⚠️ חסר בשרת' : (p.file_bytes ? (Math.round(p.file_bytes / 1024) + ' KB') : 'WebP');
            html += '<div class="ga_photo_card' + (isCov ? ' is-cover' : '') + '">' +
                '<div class="ga_photo_img_wrap">' +
                    '<img src="' + esc(imgUrl(p.thumb_path || p.file_path)) + '" alt="" loading="lazy">' +
                    (isCov ? '<span class="ga_cover_ribbon">⭐ תמונה ראשית</span>' : '') +
                    '<span class="ga_size_pill">' + esc(kbTxt) + '</span>' +
                '</div>' +
                '<div class="ga_photo_body">' +
                    '<input type="text" class="ga_photo_cap_inp" placeholder="כיתוב לתמונה (אופציונלי)..." value="' + esc(p.caption) + '" onchange="GalAdm.saveCaption(' + p.id + ', this.value)">' +
                    '<div class="ga_photo_actions">' +
                        (isCov
                            ? '<span style="font-size:11.5px; font-weight:800; color:#be185d;">מוצגת בשער</span>'
                            : '<button type="button" class="ga_mini_btn" onclick="GalAdm.setCover(' + p.id + ')">⭐ קבע כראשית</button>') +
                        '<button type="button" class="ga_mini_btn is-del" onclick="GalAdm.deletePhoto(' + p.id + ')">🗑️ הסר</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
        });
        $('#albumPhotosGrid').html(html);
    }

    /**
     * Client-side Canvas WebP compressor (produces full 1600px blob + 680px thumb blob)
     * Falls back to original file if browser cannot decode (e.g., some raw HEIC on desktop).
     */
    function compressImageInBrowser(file, maxDim, quality) {
        return new Promise(function (resolve) {
            if (!window.HTMLCanvasElement || !window.FileReader) {
                resolve(null);
                return;
            }
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                URL.revokeObjectURL(url);
                var sw = img.naturalWidth || img.width;
                var sh = img.naturalHeight || img.height;
                if (!sw || !sh) { resolve(null); return; }
                var scale = (sw > maxDim || sh > maxDim) ? Math.min(maxDim / sw, maxDim / sh) : 1;
                var dw = Math.max(1, Math.round(sw * scale));
                var dh = Math.max(1, Math.round(sh * scale));
                var cv = document.createElement('canvas');
                cv.width = dw; cv.height = dh;
                var ctx = cv.getContext('2d');
                ctx.drawImage(img, 0, 0, dw, dh);
                cv.toBlob(function (blob) {
                    if (blob && blob.size > 0) {
                        resolve(blob);
                    } else {
                        cv.toBlob(function (jpgBlob) { resolve(jpgBlob); }, 'image/jpeg', quality);
                    }
                }, 'image/webp', quality);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                resolve(null);
            };
            img.src = url;
        });
    }

    async function handleFilesSelected(fileList) {
        if (!currentAlbum || !currentAlbum.id) {
            alert('נא לשמור תחילה את פרטי תיקיית האירוע ורק אז להעלות תמונות.');
            return;
        }
        var validFiles = [];
        for (var i = 0; i < fileList.length; i++) {
            var f = fileList[i];
            if (!f || !f.name || f.name.charAt(0) === '.') continue;
            if ((f.type && f.type.indexOf('image/') === 0) || /\.(jpe?g|png|webp|gif|heic)$/i.test(f.name)) {
                validFiles.push(f);
            }
        }
        if (!validFiles.length) {
            alert('לא נמצאו קבצי תמונה בבחירה זו.');
            return;
        }

        // Sort alphabetically by filename so race/event sequences keep natural order
        validFiles.sort(function (a, b) { return a.name.localeCompare(b.name); });

        var $box = $('#uploadProgressBox').show();
        var $txt = $('#uploadProgressText');
        var $pct = $('#uploadProgressPct');
        var $fill = $('#uploadProgressFill');
        var uploadedOk = 0;

        for (var idx = 0; idx < validFiles.length; idx++) {
            var file = validFiles[idx];
            var pctNum = Math.round(((idx) / validFiles.length) * 100);
            $txt.text('ממיר ל-WebP ומעלה תמונה ' + (idx + 1) + ' מתוך ' + validFiles.length + ' (' + file.name + ')...');
            $pct.text(pctNum + '%');
            $fill.css('width', pctNum + '%');

            var fullBlob = await compressImageInBrowser(file, 1600, 0.83);
            var thumbBlob = await compressImageInBrowser(file, 680, 0.80);

            var fd = new FormData();
            fd.append('action', 'upload_photo');
            fd.append('album_id', String(currentAlbum.id));
            if (fullBlob) {
                var ext = (fullBlob.type === 'image/webp') ? '.webp' : '.jpg';
                fd.append('photo', fullBlob, 'photo' + ext);
                if (thumbBlob) fd.append('thumb', thumbBlob, 'thumb' + ext);
            } else {
                fd.append('photo', file, file.name);
            }

            await new Promise(function (resPromise) {
                $.ajax({
                    url: API_URL,
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function (r) {
                        if (r && r.status && r.status.ecode === 0) uploadedOk++;
                        resPromise();
                    },
                    error: function () { resPromise(); }
                });
            });
        }

        $fill.css('width', '100%');
        $pct.text('100%');
        $txt.text('✓ הועלו והומרו ל-WebP בהצלחה ' + uploadedOk + ' מתוך ' + validFiles.length + ' תמונות!');
        toast('✓ נוספו ' + uploadedOk + ' תמונות לאלבום!');
        setTimeout(function () { $box.fadeOut(300); }, 2000);
        loadAll(currentAlbum.id);
    }

    function setCover(photoId) {
        if (!currentAlbum) return;
        $.post(API_URL, { action: 'set_cover', album_id: currentAlbum.id, photo_id: photoId }, function (res) {
            if (res && res.status.ecode === 0) {
                toast('⭐ התמונה הראשית עודכנה!');
                loadAll(currentAlbum.id);
            }
        }, 'json');
    }

    function saveCaption(photoId, caption) {
        $.post(API_URL, { action: 'update_photo', photo_id: photoId, caption: caption }, function (res) {
            if (res && res.status.ecode === 0) toast('✓ הכיתוב נשמר');
        }, 'json');
    }

    function deletePhoto(photoId) {
        if (!confirm('להסיר תמונה זו מהאלבום?')) return;
        $.post(API_URL, { action: 'delete_photo', photo_id: photoId }, function (res) {
            if (res && res.status.ecode === 0) {
                toast('התמונה הוסרה');
                loadAll(currentAlbum.id);
            }
        }, 'json');
    }

    function clearMissingPhotos() {
        if (!currentAlbum) return;
        $.post(API_URL, { action: 'clear_missing_photos', album_id: currentAlbum.id }, function (res) {
            if (res && res.status && res.status.ecode === 0) {
                toast('✓ נוקו ' + (res.data.removed || 0) + ' רשומות חסרות — כעת ניתן להעלות את התיקייה מחדש!');
                loadAll(currentAlbum.id);
            }
        }, 'json');
    }

    function deleteCurrentAlbum() {
        if (!currentAlbum) return;
        if (!confirm('למחוק לחלוטין את תיקיית האירוע "' + currentAlbum.title + '" ואת כל התמונות שהועלו אליה?')) return;
        $.post(API_URL, { action: 'delete_album', album_id: currentAlbum.id }, function (res) {
            if (res && res.status.ecode === 0) {
                toast('התיקייה נמחקה');
                currentAlbum = null;
                newAlbum();
                loadAll();
            }
        }, 'json');
    }

    function moveAlbum(idx, dir) {
        var target = idx + dir;
        if (target < 0 || target >= albums.length) return;
        var tmp = albums[idx];
        albums[idx] = albums[target];
        albums[target] = tmp;
        renderAlbumsList();
        var ids = albums.map(function (a) { return a.id; }).join(',');
        $.post(API_URL, { action: 'reorder_albums', ordered_ids: ids }, function () {
            toast('✓ סדר האירועים עודכן');
        }, 'json');
    }

    function optimizeCoreImages() {
        var $btn = $('#btnOptimizeCore').prop('disabled', true).text('ממיר תמונות ל-WebP...');
        $.post(API_URL, { action: 'optimize_core_images' }, function (res) {
            $btn.prop('disabled', false).text('⚡ המר תמונות ליבה ל-WebP');
            if (!res || res.status.ecode !== 0) {
                alert('שגיאה בהמרת תמונות הליבה');
                return;
            }
            var lines = [];
            (res.data.results || []).forEach(function (r) {
                if (r.ok) lines.push('✓ ' + r.file + ' -> ' + r.webp + ' (' + r.orig_kb + 'KB -> ' + r.webp_kb + 'KB, חיסכון ' + r.saved_pct + '%)');
                else lines.push('✗ ' + r.file + ': ' + r.msg);
            });
            toast('✓ המרת תמונות האתר ל-WebP הושלמה!');
            alert(lines.join('\n'));
            loadAll(currentAlbum ? currentAlbum.id : 0);
        }, 'json');
    }

    $(function () {
        loadAll();
        var dz = document.getElementById('uploadDropzone');
        if (dz) {
            ['dragenter', 'dragover'].forEach(function (ev) {
                dz.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dz.classList.add('is-dragover'); });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                dz.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); dz.classList.remove('is-dragover'); });
            });
            dz.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                    handleFilesSelected(e.dataTransfer.files);
                }
            });
        }
    });

    return {
        newAlbum: newAlbum,
        selectAlbum: selectAlbum,
        onCatPresetChange: onCatPresetChange,
        saveAlbumMeta: saveAlbumMeta,
        handleFilesSelected: handleFilesSelected,
        setCover: setCover,
        saveCaption: saveCaption,
        deletePhoto: deletePhoto,
        clearMissingPhotos: clearMissingPhotos,
        deleteCurrentAlbum: deleteCurrentAlbum,
        moveAlbum: moveAlbum,
        optimizeCoreImages: optimizeCoreImages
    };
})();
</script>
</body>
</html>
