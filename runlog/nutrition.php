<?php
/**
 * מחשבון תזונה, קלוריות ומעקב משקל לרצים — מועדון רצי הבירה (cp-runners.com)
 * נתיב בשרת: public_html/runlog/nutrition.php
 *
 * עמוד חכם אחד שפתוח לכולם:
 * - לחבר מועדון מחובר ל-RunLog: טוען את הסרגל המלא של היומן (widgets/header.php), מסנכרן אוטומטית את הריצות מ-tl_events, ומאפשר עד 30 ניתוחי תמונה ביום ב-Gemini AI.
 * - לגולש חיצוני מהעמוד הראשי (ללא התחברות): נפתח מיד ללא חסימת סיסמה עם סרגל עליון ציבורי של רצי הבירה, שומר את הזהות והפרופיל שלו אוטומטית בשרת ובדפדפן, ומאפשר שימוש חופשי במנוע המהיר בעברית.
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (file_exists(__DIR__ . '/php/constants.php')) {
    require_once __DIR__ . '/php/constants.php';
}
if (!defined('CSS_VERSION')) define('CSS_VERSION', '20261231');
if (!defined('JS_VERSION'))  define('JS_VERSION', '20261231');

if (file_exists(__DIR__ . '/php/db_secure_connect.php')) {
    require_once __DIR__ . '/php/db_secure_connect.php';
}
if (!function_exists('rlGetPdoConnection') && file_exists(__DIR__ . '/php/utils.php')) {
    require_once __DIR__ . '/php/utils.php';
}

$isLoggedRunner = false;
$loggedRunnerId = 0;

if (file_exists(__DIR__ . '/php/authentication.php')) {
    try {
        require_once __DIR__ . '/php/authentication.php';
        if (!isset($memberAuthentication) && class_exists('MemberAuthentication')) {
            $memberAuthentication = new MemberAuthentication();
        }
        if (isset($memberAuthentication) && is_object($memberAuthentication)) {
            if (method_exists($memberAuthentication, 'isAuthenticated') && $memberAuthentication->isAuthenticated()) {
                $loggedRunnerId = method_exists($memberAuthentication, 'getMemberId') ? (int)$memberAuthentication->getMemberId() : 0;
            } elseif (method_exists($memberAuthentication, 'getMemberId')) {
                $loggedRunnerId = (int)$memberAuthentication->getMemberId();
            }
        }
    } catch (Throwable $ignore) {
    } catch (Exception $ignore) {}
}

if ($loggedRunnerId <= 0 && !empty($_SESSION)) {
    foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id', 'memberId') as $sk) {
        if (!empty($_SESSION[$sk]) && is_numeric($_SESSION[$sk]) && (int)$_SESSION[$sk] > 0) {
            $loggedRunnerId = (int)$_SESSION[$sk];
            break;
        }
    }
}

if ($loggedRunnerId > 0 && (!isset($memberAuthentication) || !is_object($memberAuthentication))) {
    // מעטפת תאימות קלה במקרה שסשן זוהה ישירות ללא אובייקט מלא
    class RlNutritionFallbackAuth {
        private $rid;
        public function __construct($id) { $this->rid = (int)$id; }
        public function getMemberId() { return $this->rid; }
        public function getMemberName() { return ''; }
        public function isAdmin() { return 0; }
        public function isCoach() { return 0; }
    }
    $memberAuthentication = new RlNutritionFallbackAuth($loggedRunnerId);
}

$isLoggedRunner = ($loggedRunnerId > 0 && isset($memberAuthentication) && is_object($memberAuthentication));
?>
<!DOCTYPE HTML>
<html dir="RTL" lang="he">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>מחשבון תזונה, קלוריות וחלבון לרצים | מועדון רצי הבירה</title>
<meta name="description" content="יומן תזונה ומחשבון קלוריות וחלבון חכם לרצים בעברית מבית מועדון רצי הבירה ירושלים: חישוב מהיר של מאות מאכלים ישראליים, סנכרון ריצות אוטומטי, מעקב משקל והמלצות התאוששות.">
<link rel="canonical" href="https://cp-runners.com/runlog/nutrition.php">
<link rel="apple-touch-icon" sizes="180x180" href="php/app_icon.php?size=180&v=1">
<meta name="theme-color" content="#2e1065">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;600;700;800&family=Heebo:wght@400;500;700;800;900&family=Rubik:wght@500;700;800;900&display=swap" rel="stylesheet">

<?php if ($isLoggedRunner) { ?>
<link rel="stylesheet" type="text/css" href="https://yui-s.yahooapis.com/3.5.1/build/cssreset/cssreset-min.css">
<link href="https://ajax.googleapis.com/ajax/libs/jqueryui/1.8/themes/base/jquery-ui.css" rel="stylesheet" type="text/css"/>
<link href="./css/runlog.css?v=<?php echo CSS_VERSION; ?>" rel="stylesheet" type="text/css"/>
<script src="./js/jquery.min.js" type="text/javascript"></script>
<script src="./js/jquery-ui.min.js" type="text/javascript"></script>
<script src="./js/json2.js" type="text/javascript"></script>
<script src="./js/constants.js?v=<?php echo JS_VERSION; ?>" type="text/javascript"></script>
<script src="./js/json_sans_eval.js"></script>
<script src="./js/functions.js?v=<?php echo JS_VERSION; ?>" type="text/javascript"></script>
<?php } ?>

<style>
:root {
    --nut-bg: #f6f3ff;
    --nut-surface: #ffffff;
    --nut-surface-alt: #f3e8ff;
    --nut-ink: #1e1035;
    --nut-dim: #5b5478;
    --nut-border: #e5d5ff;
    --nut-purple: #6d28d9;
    --nut-magenta: #d91b82;
    --nut-grad: linear-gradient(135deg, #4c1d95 0%, #6d28d9 52%, #d91b82 100%);
    --nut-good: #15803d;
    --nut-warn: #c2410c;
    --nut-danger: #dc2626;
    --nut-prot: #0284c7;
    --nut-carb: #d97706;
    --nut-fat: #db2777;
}
body {
    background: var(--nut-bg);
    color: var(--nut-ink);
    margin: 0;
    padding: 0;
    font-family: "Assistant", "Heebo", sans-serif;
}
.nut_pub_navbar {
    position: sticky;
    top: 0;
    z-index: 60;
    background: rgba(26, 11, 46, 0.96);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid rgba(192, 132, 252, 0.25);
    padding: 10px 16px;
    box-shadow: 0 6px 20px rgba(15, 7, 30, 0.25);
}
.nut_pub_navbar_in {
    max-width: 1060px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
}
.nut_pub_brand {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: #fff;
}
.nut_pub_logo_pill {
    background: #fff;
    border-radius: 12px;
    padding: 3px 8px;
    display: inline-flex;
    align-items: center;
}
.nut_pub_logo_pill img {
    height: 30px;
    width: auto;
    object-fit: contain;
}
.nut_pub_links {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.nut_pub_link {
    padding: 6px 13px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(216, 180, 254, 0.35);
    color: #f3e8ff !important;
    text-decoration: none !important;
    font-family: "Rubik", sans-serif;
    font-size: 12.5px;
    font-weight: 700;
    white-space: nowrap;
}
.nut_pub_link.is-cta {
    background: var(--nut-grad);
    border-color: transparent;
    color: #ffffff !important;
}

/* מעטפת האפליקציה — מבודדת מ-CSS ישן של RunLog */
.nut_wrap {
    width: 94%;
    max-width: 920px;
    margin: 16px auto 60px;
    direction: rtl;
    text-align: right;
    font-family: "Assistant", "Heebo", sans-serif;
    color: var(--nut-ink);
    box-sizing: border-box;
}
.nut_wrap *, .nut_modal_backdrop * {
    box-sizing: border-box;
}
.nut_num {
    font-variant-numeric: tabular-nums;
}
.nut_btn {
    min-width: 0 !important;
    width: auto;
    min-height: 36px;
    height: auto !important;
    margin: 0;
    padding: 8px 16px;
    border-radius: 14px;
    border: 1px solid var(--nut-border);
    background: var(--nut-surface);
    color: var(--nut-ink);
    font-family: "Rubik", "Assistant", sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: all 0.15s ease;
}
.nut_btn:hover:not(:disabled) {
    border-color: #a855f7;
    background: #faf5ff;
}
.nut_btn:disabled {
    opacity: 0.5;
    cursor: default;
}
.nut_btn_primary {
    background: var(--nut-grad) !important;
    color: #ffffff !important;
    border: none !important;
    box-shadow: 0 6px 18px rgba(109, 40, 217, 0.25) !important;
}
.nut_btn_primary:hover:not(:disabled) {
    filter: brightness(1.06);
}
.nut_btn_pill {
    border-radius: 999px !important;
    padding: 6px 13px;
    font-size: 13px;
}
.nut_chip {
    min-width: 0 !important;
    width: auto !important;
    min-height: 32px !important;
    height: auto !important;
    margin: 0 !important;
    padding: 5px 13px !important;
    border-radius: 999px !important;
    border: 1px solid var(--nut-border) !important;
    background: #f5f0ff !important;
    color: var(--nut-ink) !important;
    font-family: "Assistant", sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    cursor: pointer;
    box-shadow: none !important;
}
.nut_chip.is-active {
    background: var(--nut-purple) !important;
    border-color: var(--nut-purple) !important;
    color: #ffffff !important;
}
.nut_card {
    background: var(--nut-surface);
    border: 1px solid var(--nut-border);
    border-radius: 22px;
    padding: 18px 20px;
    box-shadow: 0 8px 24px rgba(76, 29, 149, 0.05);
    margin-top: 14px;
}
.nut_hero {
    background: linear-gradient(145deg, #1a0b2e 0%, #3b0764 48%, #6d28d9 85%, #be185d 100%);
    color: #ffffff;
    border-radius: 24px;
    padding: 20px 22px;
    box-shadow: 0 18px 42px rgba(46, 16, 101, 0.3);
    margin-top: 12px;
    position: relative;
    overflow: hidden;
}
.nut_date_bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: var(--nut-surface);
    border: 1px solid var(--nut-border);
    border-radius: 18px;
    padding: 10px 14px;
    box-shadow: 0 4px 12px rgba(76, 29, 149, 0.04);
}
.nut_top_actions {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 8px;
    margin-top: 12px;
}
@media (max-width: 600px) {
    .nut_top_actions {
        grid-template-columns: 1fr 1fr;
    }
    .nut_top_actions .nut_add_main_btn {
        grid-column: 1 / -1;
    }
}
.nut_hero_top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.nut_big_kcal {
    font-family: "Rubik", sans-serif;
    font-size: 44px;
    font-weight: 900;
    line-height: 1.05;
}
.nut_ring_box {
    position: relative;
    width: 98px;
    height: 98px;
    flex-shrink: 0;
}
.nut_ring_center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
}
.nut_burn_rows {
    list-style: none;
    padding: 0;
    margin: 12px 0 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.nut_burn_row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: rgba(255, 255, 255, 0.11);
    border-radius: 13px;
    padding: 7px 12px;
    font-size: 13.5px;
}
.nut_kpi_strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin-top: 12px;
}
.nut_kpi_box {
    background: rgba(15, 7, 30, 0.35);
    border-radius: 13px;
    padding: 8px 10px;
    text-align: center;
}
.nut_bar_track {
    width: 100%;
    height: 10px;
    background: #ede9fe;
    border-radius: 999px;
    overflow: hidden;
}
.nut_bar_fill {
    height: 100%;
    border-radius: 999px;
    transition: width 0.35s ease;
}
.nut_macros_grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-top: 12px;
}
@media (max-width: 560px) {
    .nut_macros_grid {
        grid-template-columns: 1fr;
    }
}
.nut_macro_card {
    background: #faf7ff;
    border: 1px solid #ede9fe;
    border-radius: 16px;
    padding: 12px;
    text-align: center;
}
.nut_meals_grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-top: 14px;
}
@media (max-width: 720px) {
    .nut_meals_grid {
        grid-template-columns: 1fr;
    }
}
.nut_meal_card {
    background: var(--nut-surface);
    border: 1.5px solid var(--nut-border);
    border-radius: 20px;
    padding: 15px 16px;
    box-shadow: 0 6px 18px rgba(76, 29, 149, 0.04);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.nut_meal_card.is-drop-target {
    border-color: #7c3aed;
    box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.2);
}
.nut_entry_list {
    list-style: none;
    padding: 0;
    margin: 10px 0 0;
}
.nut_entry_item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 0;
    border-top: 1px solid #f1eafe;
}
.nut_tip_card {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 11px 14px;
    border-radius: 15px;
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    margin-top: 8px;
    font-size: 13.5px;
    line-height: 1.45;
}
.nut_tip_card.tone-green { background: #f0fdf4; border-color: #bbf7d0; }
.nut_tip_card.tone-teal  { background: #f0f9ff; border-color: #bae6fd; }
.nut_tip_card.tone-blue  { background: #eff6ff; border-color: #bfdbfe; }

.nut_input {
    width: 100%;
    padding: 9px 12px;
    border-radius: 12px;
    border: 1.5px solid #d8b4fe;
    background: #fdfbff;
    color: var(--nut-ink);
    font-family: "Assistant", sans-serif;
    font-size: 15px;
    font-weight: 700;
    outline: none;
}
.nut_input:focus {
    border-color: #6d28d9;
    background: #ffffff;
}
.nut_label {
    display: block;
    font-size: 13px;
    font-weight: 800;
    color: var(--nut-dim);
    margin-bottom: 4px;
}

/* חלונות מודאליים (הוספת מאכל, צילום AI, פרופיל, שקילה, אימון) */
.nut_modal_backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 100050;
    background: rgba(15, 7, 30, 0.68);
    align-items: center;
    justify-content: center;
    padding: 14px;
    direction: rtl;
    text-align: right;
    font-family: "Assistant", "Heebo", sans-serif;
}
.nut_modal_backdrop.is-open {
    display: flex;
}
.nut_modal_sheet {
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    background: #ffffff;
    color: var(--nut-ink);
    border-radius: 24px;
    border: 1.5px solid #d8b4fe;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.4);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.nut_modal_hdr {
    background: var(--nut-grad);
    color: #ffffff;
    padding: 14px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.nut_modal_hdr h3 {
    margin: 0;
    font-family: "Rubik", sans-serif;
    font-size: 17px;
    font-weight: 800;
}
.nut_modal_body {
    padding: 16px 18px 20px;
    overflow-y: auto;
    flex: 1;
}
.nut_notice_toast {
    position: fixed;
    bottom: 18px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 100090;
    background: #1e1035;
    color: #ffffff;
    border: 1px solid #c084fc;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: 14px;
    font-weight: 700;
    box-shadow: 0 10px 28px rgba(15, 7, 30, 0.38);
    display: none;
    max-width: 92vw;
    text-align: center;
}
</style>
</head>
<body>

<?php if ($isLoggedRunner) {
    include __DIR__ . '/widgets/header.php';
} else { ?>
<header class="nut_pub_navbar">
    <div class="nut_pub_navbar_in">
        <a href="../" class="nut_pub_brand">
            <span class="nut_pub_logo_pill"><img src="../logo.jpeg" alt="רצי הבירה" onerror="this.style.display='none'"></span>
            <div>
                <div style="font-family:'Rubik',sans-serif; font-weight:800; font-size:16px; line-height:1.15;">מועדון רצי הבירה</div>
                <div style="font-size:11px; color:#d8b4fe; font-weight:700;">מחשבון תזונה, קלוריות וחלבון לרצים</div>
            </div>
        </a>
        <div class="nut_pub_links">
            <a class="nut_pub_link" href="../">🏠 דף הבית</a>
            <a class="nut_pub_link" href="../pace.html">⏱️ מחשבון קצב</a>
            <a class="nut_pub_link" href="../articles.html">📚 מאמרים</a>
            <a class="nut_pub_link is-cta" href="login.php">🔑 התחברות חברי מועדון (RunLog)</a>
        </div>
    </div>
</header>
<?php } ?>

<div class="nut_wrap" id="nutAppRoot">
    <div id="nutLoadingBox" class="nut_card" style="text-align:center; padding:38px 18px; font-weight:800; color:#5b21b6;">
        🥗 טוען את יומן התזונה והאימונים שלך...
    </div>

    <div id="nutMainView" style="display:none;">
        <!-- פס זהות אישי + קיצורי פרופיל ומשקל -->
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
            <div id="nutIdentityBadge" style="font-size:13.5px; font-weight:800; color:#5b21b6;"></div>
            <div style="display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap;">
                <button type="button" class="nut_btn nut_btn_pill" onclick="NutUI.openWeightModal();">⚖️ שקילה ומגמה</button>
                <button type="button" class="nut_btn nut_btn_pill" onclick="NutUI.openProfileModal();">⚙️ פרופיל ויעדים</button>
            </div>
        </div>

        <!-- ניווט תאריכים -->
        <div class="nut_date_bar">
            <button type="button" class="nut_btn nut_btn_pill" onclick="NutUI.shiftDay(-1);">&rarr; יום קודם</button>
            <div style="text-align:center;">
                <div id="nutDateTitle" style="font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">היום</div>
                <div id="nutDateSub" style="font-size:12.5px; color:var(--nut-dim); font-weight:700;"></div>
            </div>
            <div style="display:inline-flex; gap:6px;">
                <button type="button" id="nutTodayBtn" class="nut_btn nut_btn_pill" style="display:none;" onclick="NutUI.goToday();">היום</button>
                <button type="button" id="nutNextDayBtn" class="nut_btn nut_btn_pill" onclick="NutUI.shiftDay(1);">יום הבא &larr;</button>
            </div>
        </div>

        <!-- שורת פעולות מהירה בראש העמוד -->
        <div class="nut_top_actions">
            <button type="button" class="nut_btn nut_btn_primary nut_add_main_btn" style="padding:11px 18px; font-size:15.5px;" onclick="NutUI.openAddFoodModal(null, 'auto');">
                <span>➕ הוסף מאכל / תאר ארוחה בעברית</span>
            </button>
            <button type="button" id="nutPhotoTopBtn" class="nut_btn" onclick="NutUI.openAddFoodModal(null, 'photo');">
                <span>📸 צלם צלחת (AI)</span>
            </button>
            <button type="button" class="nut_btn" onclick="NutUI.openWorkoutModal(null);">
                <span>🏃 + אימון</span>
            </button>
        </div>

        <!-- דשבורד מאזן קלורי יומי -->
        <section class="nut_hero" aria-label="מאזן קלוריות יומי">
            <div class="nut_hero_top">
                <div style="flex:1; min-width:0;">
                    <div id="nutBalanceHeading" style="font-size:12.5px; font-weight:700; color:#e9d5ff;">המאזן הקלורי היום</div>
                    <div id="nutDeficitNumber" class="nut_big_kcal nut_num" style="color:#4ade80;">0</div>
                    <div id="nutDeficitSubtitle" style="font-size:14px; font-weight:800; color:#4ade80; margin-top:2px;">קלוריות בגירעון</div>
                    <div id="nutEatenVsBurnLine" class="nut_num" style="font-size:13px; color:#f3e8ff; margin-top:4px;"></div>
                </div>
                <div class="nut_ring_box">
                    <svg viewBox="0 0 120 120" style="width:100%; height:100%; transform:rotate(-90deg);">
                        <circle cx="60" cy="60" r="50" fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="11"/>
                        <circle id="nutHeroRingArc" cx="60" cy="60" r="50" fill="none" stroke="#4ade80" stroke-width="11" stroke-linecap="round" stroke-dasharray="314.16" stroke-dashoffset="314.16"/>
                    </svg>
                    <div class="nut_ring_center">
                        <strong id="nutHeroRingPct" class="nut_num" style="font-family:'Rubik',sans-serif; font-size:20px;">0%</strong>
                        <span style="font-size:10px; color:#e9d5ff; font-weight:700;">מההוצאה</span>
                    </div>
                </div>
            </div>

            <ul class="nut_burn_rows" id="nutBurnBreakdownList"></ul>

            <div class="nut_kpi_strip">
                <div class="nut_kpi_box">
                    <div style="font-size:11.5px; color:#d8b4fe; font-weight:700;">סך הוצאה</div>
                    <strong id="nutKpiTotalBurn" class="nut_num" style="font-family:'Rubik',sans-serif; font-size:18px;">0</strong>
                </div>
                <div class="nut_kpi_box">
                    <div style="font-size:11.5px; color:#d8b4fe; font-weight:700;">נאכל היום</div>
                    <strong id="nutKpiEaten" class="nut_num" style="font-family:'Rubik',sans-serif; font-size:18px;">0</strong>
                </div>
                <div class="nut_kpi_box">
                    <div id="nutKpiRemLabel" style="font-size:11.5px; color:#d8b4fe; font-weight:700;">נשאר ליעד</div>
                    <strong id="nutKpiRemaining" class="nut_num" style="font-family:'Rubik',sans-serif; font-size:18px;">0</strong>
                </div>
            </div>

            <div style="margin-top:14px; padding-top:12px; border-top:1px solid rgba(255,255,255,0.16);">
                <div style="display:flex; justify-content:space-between; align-items:center; font-size:13px; font-weight:700; margin-bottom:6px;">
                    <span id="nutTargetStatusLine"></span>
                    <span id="nutTargetRatioLine" class="nut_num" style="color:#e9d5ff;"></span>
                </div>
                <div class="nut_bar_track" style="background:rgba(255,255,255,0.2);">
                    <div id="nutTargetProgressBar" class="nut_bar_fill" style="width:0%; background:#38bdf8;"></div>
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:10px; flex-wrap:wrap;">
                    <span style="font-size:12.5px; font-weight:700; color:#e9d5ff;">יעד אכילה יומי:</span>
                    <div style="display:inline-flex; align-items:center; gap:5px;" dir="ltr">
                        <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.15); color:#fff; border:none; padding:4px 10px;" onclick="NutUI.nudgeTarget(-100);">-100</button>
                        <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.15); color:#fff; border:none; padding:4px 10px;" onclick="NutUI.nudgeTarget(-50);">-50</button>
                        <strong id="nutTargetInlineVal" class="nut_num" style="font-family:'Rubik',sans-serif; font-size:16px; padding:0 8px;">2200</strong>
                        <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.15); color:#fff; border:none; padding:4px 10px;" onclick="NutUI.nudgeTarget(50);">+50</button>
                        <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.15); color:#fff; border:none; padding:4px 10px;" onclick="NutUI.nudgeTarget(100);">+100</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- המלצות תזונה חכמות לרצים ומעקב עומס -->
        <section class="nut_card" id="nutRunnerRecsSection">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <h2 style="margin:0; font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">🎯 תובנות והמלצות תזונה לרצים</h2>
                <span id="nutWeeklyKmBadge" style="font-size:12px; font-weight:800; padding:3px 10px; border-radius:999px; background:#f3e8ff; color:#5b21b6;"></span>
            </div>
            <div id="nutRunnerTipsList" style="margin-top:6px;"></div>
        </section>

        <!-- סיכום מאקרו: חלבון, פחמימות ושומן מול יעדי רץ -->
        <section class="nut_card" aria-label="חלבון פחמימות ושומן">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                <h2 style="margin:0; font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">חלבון · פחמימות · שומן</h2>
                <span id="nutProteinPerKgBadge" class="nut_num" style="font-size:12.5px; font-weight:800; color:var(--nut-prot);"></span>
            </div>
            <div class="nut_macros_grid" id="nutMacrosGrid"></div>
        </section>

        <!-- הצעות חכמות לארוחה הבאה לפי התקציב הפנוי -->
        <section class="nut_card" id="nutSuggestionsCard">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <h2 style="margin:0; font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">💡 מה עוד אפשר לאכול היום?</h2>
                <button type="button" class="nut_btn nut_btn_pill" onclick="NutUI.nextSuggestSeed();">🔄 הצעות אחרות</button>
            </div>
            <div id="nutSuggestMealChips" style="display:flex; gap:6px; flex-wrap:wrap; margin-top:10px;"></div>
            <div id="nutSuggestionsList" style="margin-top:10px; display:grid; gap:8px;"></div>
        </section>

        <!-- 6 ארוחות היום -->
        <div class="nut_meals_grid" id="nutMealsGrid"></div>

        <!-- אימונים (מסונכרנים אוטומטית מ-RunLog + ידניים) וצעדים -->
        <section class="nut_card">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <div>
                    <h2 style="margin:0; font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">🏃 אימונים וצעדים ביום זה</h2>
                    <div id="nutWorkoutsSubNote" style="font-size:12.5px; color:var(--nut-dim); font-weight:600; margin-top:2px;"></div>
                </div>
                <button type="button" class="nut_btn nut_btn_pill" onclick="NutUI.openWorkoutModal(null);">+ הוסף אימון משלים</button>
            </div>
            <div id="nutWorkoutsList" style="margin-top:10px;"></div>

            <div style="margin-top:14px; padding-top:12px; border-top:1px dashed var(--nut-border); display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                <div>
                    <strong style="font-size:14px;">👣 צעדים יומיים (מחוץ לאימונים מחושבים בנפרד):</strong>
                    <div id="nutStepsExplain" style="font-size:12.5px; color:var(--nut-dim); font-weight:600;"></div>
                </div>
                <div style="display:inline-flex; align-items:center; gap:6px;">
                    <input type="number" id="nutStepsInput" class="nut_input nut_num" style="width:120px; padding:6px 10px;" placeholder="למשל 9500" min="0" max="200000">
                    <button type="button" class="nut_btn nut_btn_pill nut_btn_primary" onclick="NutUI.saveSteps();">שמור צעדים</button>
                </div>
            </div>
        </section>

        <!-- היסטוריית 14 ימים אחרונים -->
        <section class="nut_card">
            <h2 style="margin:0; font-family:'Rubik',sans-serif; font-size:17px; font-weight:800;">📅 14 הימים האחרונים</h2>
            <div style="font-size:12.5px; color:var(--nut-dim); font-weight:600; margin-top:2px;">לחיצה על כל יום פותחת את הפירוט המלא שלו</div>
            <div id="nutHistoryBars" style="display:flex; align-items:flex-end; gap:6px; height:128px; margin-top:16px; padding-bottom:4px; border-bottom:1px solid var(--nut-border);"></div>
            <div id="nutHistoryRows" style="margin-top:10px; display:flex; flex-direction:column; gap:5px;"></div>
        </section>
    </div>
</div>

<!-- 1. מודאל הוספת אוכל (תיאור מהיר בעברית / צילום צלחת AI לחברי מועדון / חיפוש במאגר / הזנה ידנית) -->
<div class="nut_modal_backdrop" id="nutAddFoodModal" onclick="if(event.target===this) NutUI.closeModals();">
    <div class="nut_modal_sheet">
        <div class="nut_modal_hdr">
            <h3 id="nutAddFoodTitle">הוספת מאכל</h3>
            <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.2); color:#fff; border:none;" onclick="NutUI.closeModals();">✕</button>
        </div>
        <div class="nut_modal_body">
            <div style="margin-bottom:10px;">
                <span class="nut_label">לאיזו ארוחה להוסיף?</span>
                <div id="nutModalMealChips" style="display:flex; gap:5px; flex-wrap:wrap;"></div>
            </div>

            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px; padding-bottom:10px; border-bottom:1px solid var(--nut-border);">
                <button type="button" class="nut_chip is-active" data-nut-tab="auto" onclick="NutUI.switchAddTab('auto');">⚡ תיאור מהיר בעברית</button>
                <button type="button" class="nut_chip" data-nut-tab="photo" onclick="NutUI.switchAddTab('photo');">📸 צילום צלחת (AI)</button>
                <button type="button" class="nut_chip" data-nut-tab="search" onclick="NutUI.switchAddTab('search');">🔍 חיפוש במאגר (395)</button>
                <button type="button" class="nut_chip" data-nut-tab="custom" onclick="NutUI.switchAddTab('custom');">✍️ הזנה ידנית</button>
            </div>

            <!-- טאב 1: פענוח טקסט חופשי מהיר -->
            <div id="nutTabAuto" class="nut_add_tab_pane">
                <label class="nut_label" for="nutAutoText">כתוב חופשי בעברית מה אכלת (מחשב מיד ללא המתנה):</label>
                <textarea id="nutAutoText" class="nut_input" rows="2" placeholder="למשל: 2 פרוסות לחם מלא עם קוטג' 3% וסלט בלי שמן, או שניצל עם אורז 200 גרם"></textarea>
                <div style="display:flex; gap:5px; flex-wrap:wrap; margin-top:7px;">
                    <button type="button" class="nut_chip" onclick="NutUI.fillExample('2 פרוסות לחם מלא עם קוטג\' 3% וירקות');">לחם מלא וקוטג׳ 3%</button>
                    <button type="button" class="nut_chip" onclick="NutUI.fillExample('חזה עוף 180 גרם עם אורז וסלט');">חזה עוף עם אורז</button>
                    <button type="button" class="nut_chip" onclick="NutUI.fillExample('חביתה מ-2 ביצים עם אבוקדו ולחם קל');">חביתה ואבוקדו</button>
                    <button type="button" class="nut_chip" onclick="NutUI.fillExample('בננה ו-2 תמרים וג\'ל אנרגיה לריצה');">תדלוק לריצה</button>
                </div>
                <div style="display:flex; gap:8px; margin-top:10px;">
                    <button type="button" class="nut_btn nut_btn_primary" style="flex:1;" onclick="NutUI.runFastTextEstimate();">חשב קלוריות ומאקרו</button>
                    <button type="button" id="nutDeepTextAiBtn" class="nut_btn" style="display:none;" onclick="NutUI.runAiTextEstimate();">✨ פירוק ב-AI</button>
                </div>
                <div id="nutAutoFeedback" style="margin-top:8px; font-size:13px; font-weight:700; color:var(--nut-danger);"></div>
                <div id="nutEstimateResultBox" style="margin-top:12px;"></div>
            </div>

            <!-- טאב 2: צילום צלחת ב-Gemini AI (לחברי מועדון מחוברים בלבד, עד 30 ביום + נפילה רכה!) -->
            <div id="nutTabPhoto" class="nut_add_tab_pane" style="display:none;">
                <div id="nutPhotoQuotaBanner" style="padding:10px 12px; border-radius:14px; background:#faf5ff; border:1px solid #d8b4fe; font-size:13px; font-weight:700; margin-bottom:10px;"></div>
                <div id="nutPhotoControlsBox">
                    <label for="nutPhotoFileInput" class="nut_btn nut_btn_primary" style="width:100%; padding:12px; cursor:pointer;">
                        📸 צלם ארוחה או בחר תמונה מהגלריה
                    </label>
                    <input type="file" id="nutPhotoFileInput" accept="image/*" capture="environment" style="display:none;" onchange="NutUI.onPickPhoto(this);">
                    <img id="nutPhotoPreviewImg" src="" alt="תצוגה מקדימה" style="display:none; width:100%; max-height:210px; object-fit:cover; border-radius:16px; margin-top:10px; border:1px solid var(--nut-border);">
                    <div id="nutPhotoNoteWrap" style="display:none; margin-top:10px;">
                        <input type="text" id="nutPhotoNoteInput" class="nut_input" placeholder="הערה אופציונלית (למשל: חצי מנה, בלי רוטב)...">
                        <button type="button" id="nutRunPhotoAiBtn" class="nut_btn nut_btn_primary" style="width:100%; margin-top:8px;" onclick="NutUI.runPhotoAiAnalyze();">✨ נתח תמונה וחשב קלוריות</button>
                    </div>
                    <div style="margin-top:8px; font-size:11.5px; color:var(--nut-dim);">
                        התמונה מוקטנת מקומית ואינה נשמרת בשרת (מועברת לניתוח חד-פעמי ב-Google Gemini).
                    </div>
                </div>
                <div id="nutPhotoErrorBox" style="display:none; margin-top:10px; padding:11px 13px; border-radius:14px; background:#fff7ed; border:1px solid #fdba74; color:#9a3412; font-size:13.5px; font-weight:700;"></div>
                <div id="nutPhotoEstimateBox" style="margin-top:12px;"></div>
            </div>

            <!-- טאב 3: חיפוש במאגר המובנה + המאכלים שלי -->
            <div id="nutTabSearch" class="nut_add_tab_pane" style="display:none;">
                <input type="text" id="nutSearchQuery" class="nut_input" placeholder="חפש מאכל... (קוטג', חזה עוף, ג'ל, אורז, טונה)" oninput="NutUI.renderSearchList();">
                <div id="nutCategoryChips" style="display:flex; gap:5px; overflow-x:auto; padding:8px 0;"></div>
                <div id="nutPickedFoodBox" style="display:none;"></div>
                <div id="nutSearchResultsList" style="max-height:300px; overflow-y:auto; margin-top:6px;"></div>
            </div>

            <!-- טאב 4: הזנה ידנית + שמירה במאכלים שלי -->
            <div id="nutTabCustom" class="nut_add_tab_pane" style="display:none;">
                <div style="display:grid; gap:10px;">
                    <div>
                        <label class="nut_label">שם המאכל</label>
                        <input type="text" id="nutCustName" class="nut_input" placeholder="למשל: שייק חלבון ביתי">
                    </div>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="nut_chip is-active" id="nutCustMode100" onclick="NutUI.setCustomBasis('100g');">ערכים ל-100 גרם</button>
                        <button type="button" class="nut_chip" id="nutCustModeUnit" onclick="NutUI.setCustomBasis('unit');">ערכים ליחידה / מנה</button>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                        <div>
                            <label class="nut_label" id="nutCustKcalLbl">קק״ל ל-100 גרם</label>
                            <input type="number" step="0.1" id="nutCustKcal" class="nut_input nut_num" placeholder="165">
                        </div>
                        <div>
                            <label class="nut_label" id="nutCustQtyLbl">כמות שנאכלה (גרם)</label>
                            <input type="number" step="0.1" id="nutCustQty" class="nut_input nut_num" value="100">
                        </div>
                    </div>
                    <div id="nutCustUnitLblWrap" style="display:none;">
                        <label class="nut_label">שם היחידה (פרוסה / גביע / כף / מנה)</label>
                        <input type="text" id="nutCustUnitLabel" class="nut_input" value="יחידה">
                    </div>
                    <div>
                        <label class="nut_label">חלבון / פחמימות / שומן בגרמים (לא חובה)</label>
                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
                            <input type="number" step="0.1" id="nutCustP" class="nut_input nut_num" placeholder="חלבון (ג׳)">
                            <input type="number" step="0.1" id="nutCustC" class="nut_input nut_num" placeholder="פחמימה (ג׳)">
                            <input type="number" step="0.1" id="nutCustF" class="nut_input nut_num" placeholder="שומן (ג׳)">
                        </div>
                    </div>
                    <label style="display:inline-flex; align-items:center; gap:7px; font-size:13.5px; font-weight:700; cursor:pointer;">
                        <input type="checkbox" id="nutCustSaveReuse" checked> שמור ב"המאכלים שלי" לשימוש מהיר בפעמים הבאות
                    </label>
                    <button type="button" class="nut_btn nut_btn_primary" onclick="NutUI.submitCustomFood();">הוסף ליומן התזונה</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. מודאל פרופיל אישי, חישוב BMR אוטומטי ויעדים (נשמר קבוע למשתמש!) -->
<div class="nut_modal_backdrop" id="nutProfileModal" onclick="if(event.target===this) NutUI.closeModals();">
    <div class="nut_modal_sheet">
        <div class="nut_modal_hdr">
            <h3>⚙️ הפרופיל והיעדים האישיים שלי</h3>
            <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.2); color:#fff; border:none;" onclick="NutUI.closeModals();">✕</button>
        </div>
        <div class="nut_modal_body" style="display:grid; gap:11px;">
            <div style="padding:10px 12px; border-radius:14px; background:#faf5ff; border:1px solid #e9d5ff; font-size:13px; font-weight:700; color:#4c1d95;">
                הפרטים נשמרים אוטומטית לפרופיל שלך כך שלא תצטרך להזין אותם שוב, ומשמשים לחישוב שריפת הקלוריות בריצות ויעד החלבון היומי.
            </div>
            <div style="display:grid; grid-template-columns:1fr auto; gap:8px; align-items:end;">
                <div>
                    <label class="nut_label">שם תצוגה</label>
                    <input type="text" id="nutProfName" class="nut_input" placeholder="השם שלך">
                </div>
                <div style="display:flex; gap:5px;">
                    <button type="button" class="nut_chip is-active" id="nutSexMale" onclick="NutUI.setProfSex('male');">גבר</button>
                    <button type="button" class="nut_chip" id="nutSexFemale" onclick="NutUI.setProfSex('female');">אישה</button>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:8px;">
                <div>
                    <label class="nut_label">גיל</label>
                    <input type="number" id="nutProfAge" class="nut_input nut_num" oninput="NutUI.updateBmrHint();">
                </div>
                <div>
                    <label class="nut_label">משקל (ק״ג)</label>
                    <input type="number" step="0.1" id="nutProfWeight" class="nut_input nut_num" oninput="NutUI.updateBmrHint();">
                </div>
                <div>
                    <label class="nut_label">משקל יעד</label>
                    <input type="number" step="0.1" id="nutProfTargetWeight" class="nut_input nut_num" placeholder="אופציונלי">
                </div>
                <div>
                    <label class="nut_label">גובה (ס״מ)</label>
                    <input type="number" id="nutProfHeight" class="nut_input nut_num" oninput="NutUI.updateBmrHint();">
                </div>
            </div>

            <div>
                <label class="nut_label">מטרה תזונתית עיקרית</label>
                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                    <button type="button" class="nut_chip" data-goal-mode="lose" onclick="NutUI.setGoalMode('lose');">חיטוב / ירידה מתונה במשקל</button>
                    <button type="button" class="nut_chip is-active" data-goal-mode="maintain" onclick="NutUI.setGoalMode('maintain');">שמירה וביצועי ריצה</button>
                    <button type="button" class="nut_chip" data-goal-mode="gain" onclick="NutUI.setGoalMode('gain');">עלייה במסת שריר / נפח גבוה</button>
                </div>
            </div>

            <div style="padding:10px 12px; border-radius:14px; background:#f8fafc; border:1px solid #e2e8f0; font-size:13px;">
                <div id="nutBmrFormulaText" style="font-weight:700; color:#334155;"></div>
                <button type="button" class="nut_btn nut_btn_pill" style="margin-top:6px; font-size:12px;" onclick="NutUI.applyRecommendedNumbers();">✨ חשב ומלא עבורי שריפת בסיס ויעד מומלץ</button>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px;">
                <div>
                    <label class="nut_label">שריפת בסיס ללא אימון</label>
                    <input type="number" id="nutProfBaseBurn" class="nut_input nut_num">
                </div>
                <div>
                    <label class="nut_label">יעד אכילה יומי (קק״ל)</label>
                    <input type="number" id="nutProfDailyTarget" class="nut_input nut_num">
                </div>
                <div>
                    <label class="nut_label">יעד צעדים יומי</label>
                    <input type="number" id="nutProfStepsGoal" class="nut_input nut_num">
                </div>
            </div>

            <label style="display:inline-flex; align-items:center; gap:7px; font-size:13px; font-weight:700; cursor:pointer;">
                <input type="checkbox" id="nutProfAutoMeals" checked> חלק אוטומטית את תקציב 6 הארוחות לפי יעד האכילה היומי
            </label>

            <button type="button" class="nut_btn nut_btn_primary" style="padding:11px;" onclick="NutUI.saveProfileForm();">שמור פרופיל אישי</button>
        </div>
    </div>
</div>

<!-- 3. מודאל מעקב שקילות ומגמת משקל -->
<div class="nut_modal_backdrop" id="nutWeightModal" onclick="if(event.target===this) NutUI.closeModals();">
    <div class="nut_modal_sheet">
        <div class="nut_modal_hdr">
            <h3>⚖️ מעקב משקל וממוצע נע (7 ימים)</h3>
            <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.2); color:#fff; border:none;" onclick="NutUI.closeModals();">✕</button>
        </div>
        <div class="nut_modal_body">
            <div style="display:grid; grid-template-columns:1fr 1fr auto; gap:8px; align-items:end;">
                <div>
                    <label class="nut_label">תאריך שקילה</label>
                    <input type="date" id="nutWtDate" class="nut_input nut_num">
                </div>
                <div>
                    <label class="nut_label">משקל (ק״ג)</label>
                    <input type="number" step="0.1" id="nutWtVal" class="nut_input nut_num" placeholder="72.4">
                </div>
                <button type="button" class="nut_btn nut_btn_primary" onclick="NutUI.submitWeightLog();">שמור</button>
            </div>
            <div id="nutWeightTrendBox" style="margin-top:16px;"></div>
        </div>
    </div>
</div>

<!-- 4. מודאל הוספת/עריכת אימון משלים ידני -->
<div class="nut_modal_backdrop" id="nutWorkoutModal" onclick="if(event.target===this) NutUI.closeModals();">
    <div class="nut_modal_sheet">
        <div class="nut_modal_hdr">
            <h3 id="nutWoModalTitle">🏃 הוספת אימון</h3>
            <button type="button" class="nut_btn nut_btn_pill" style="background:rgba(255,255,255,0.2); color:#fff; border:none;" onclick="NutUI.closeModals();">✕</button>
        </div>
        <div class="nut_modal_body" style="display:grid; gap:10px;">
            <div>
                <span class="nut_label">סוג פעילות</span>
                <div id="nutWoTypeChips" style="display:flex; gap:6px; flex-wrap:wrap;"></div>
            </div>
            <div id="nutWoCustomNameWrap" style="display:none;">
                <label class="nut_label">שם הפעילות</label>
                <input type="text" id="nutWoCustomName" class="nut_input" placeholder="למשל: טיפוס, הליכון, כדורסל">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <div>
                    <label class="nut_label">משך (דקות)</label>
                    <input type="number" id="nutWoDuration" class="nut_input nut_num" value="45" oninput="NutUI.updateWoPreview();">
                </div>
                <div>
                    <label class="nut_label">מרחק בק״מ (לריצה/הליכה)</label>
                    <input type="number" step="0.1" id="nutWoDistance" class="nut_input nut_num" placeholder="למשל 12" oninput="NutUI.updateWoPreview();">
                </div>
            </div>
            <div>
                <span class="nut_label">עצימות</span>
                <div id="nutWoIntensityChips" style="display:flex; gap:6px;"></div>
            </div>
            <div>
                <label class="nut_label">קלוריות מהשעון (אופציונלי — השאר ריק לחישוב אוטומטי לפי משקל)</label>
                <input type="number" id="nutWoManualKcal" class="nut_input nut_num" placeholder="חישוב אוטומטי" oninput="NutUI.updateWoPreview();">
            </div>
            <div id="nutWoPreviewBox" style="padding:12px; border-radius:14px; background:#faf5ff; text-align:center; font-weight:800; color:#4c1d95;"></div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="nut_btn nut_btn_primary" style="flex:1;" onclick="NutUI.submitWorkoutForm();">שמור אימון</button>
                <button type="button" id="nutWoDeleteBtn" class="nut_btn" style="display:none; color:var(--nut-danger); border-color:#fca5a5;" onclick="NutUI.deleteCurrentWorkout();">מחק</button>
            </div>
        </div>
    </div>
</div>

<div id="nutToast" class="nut_notice_toast"></div>

<script src="./js/nutrition_engine.js?v=<?php echo JS_VERSION; ?>"></script>
<script src="./js/nutrition_app.js?v=<?php echo JS_VERSION; ?>"></script>
</body>
</html>
