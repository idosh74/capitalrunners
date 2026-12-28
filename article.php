<?php
/**
 * עמוד מאמר בודד לשיתוף חברתי עשיר (Open Graph לוואטסאפ, פייסבוק, טלגרם וגוגל)
 * נתיב בשרת: public_html/article.php
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

$connectCandidates = array(
    __DIR__ . '/runlog/php/db_secure_connect.php',
    dirname(__DIR__) . '/runlog/php/db_secure_connect.php'
);
foreach ($connectCandidates as $cc) {
    if (@is_file($cc) && @is_readable($cc)) {
        require_once $cc;
        break;
    }
}
if (!function_exists('rlGetPdoConnection') && @is_readable(__DIR__ . '/runlog/php/utils.php')) {
    require_once __DIR__ . '/runlog/php/utils.php';
}

function singleArtDecode4Byte($val) {
    if (!is_string($val) || strpos($val, '[[U8:') === false) return (string)$val;
    return preg_replace_callback('/\[\[U8:([0-9a-fA-F]{8})\]\]/', function ($m) {
        $bin = @hex2bin($m[1]);
        return ($bin !== false) ? $bin : '';
    }, $val);
}

function singleArtEsc($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$articleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$slugParam = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
$article = null;
$moreArticles = array();

try {
    $pdo = function_exists('rlGetPdoConnection') ? rlGetPdoConnection() : (function_exists('getConnection') ? getConnection() : null);
    if ($pdo) {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec("SET NAMES utf8");

        if ($articleId > 0) {
            $st = $pdo->prepare("SELECT * FROM tl_articles WHERE id = :id AND is_published = 1 LIMIT 1");
            $st->execute(array(':id' => $articleId));
            $article = $st->fetch(PDO::FETCH_ASSOC);
        } elseif ($slugParam !== '') {
            $st = $pdo->prepare("SELECT * FROM tl_articles WHERE slug = :sl AND is_published = 1 LIMIT 1");
            $st->execute(array(':sl' => $slugParam));
            $article = $st->fetch(PDO::FETCH_ASSOC);
        }

        // שרת תמונה בינארית עבור סורקי פייסבוק/וואטסאפ (שאינם תומכים ב-data:image בתגית og:image)
        if ($article && isset($_GET['img'])) {
            $which = ($_GET['img'] === 'author') ? 'author_photo' : 'cover_image';
            $rawImg = trim((string)$article[$which]);
            if ($rawImg === '' && $which === 'cover_image') {
                $rawImg = trim((string)$article['author_photo']);
            }
            if (preg_match('#^data:image/(jpeg|jpg|png|webp|gif);base64,([A-Za-z0-9+/=]+)$#i', $rawImg, $m)) {
                $mime = 'image/' . (strtolower($m[1]) === 'jpg' ? 'jpeg' : strtolower($m[1]));
                $bin = base64_decode($m[2]);
                if ($bin !== false && strlen($bin) > 64) {
                    header('Content-Type: ' . $mime);
                    header('Cache-Control: public, max-age=86400');
                    header('Content-Length: ' . strlen($bin));
                    echo $bin;
                    exit;
                }
            }
            header('Location: https://cp-runners.com/hero.jpeg', true, 302);
            exit;
        }

        if ($article) {
            // אם מדובר בכרטיס שמפנה לעמוד חיצוני/ייעודי - נפנה אליו
            if (!empty($article['external_url']) && strpos((string)$article['external_url'], 'article.php') === false) {
                header('Location: ' . $article['external_url'], true, 302);
                exit;
            }
            $articleId = (int)$article['id'];
            $stMore = $pdo->prepare("SELECT id, slug, title, excerpt, author_name, badge_label, read_minutes, external_url FROM tl_articles WHERE is_published = 1 AND id <> :id ORDER BY sort_order ASC, id DESC LIMIT 3");
            $stMore->execute(array(':id' => $articleId));
            $moreArticles = $stMore->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Throwable $e) {
    $article = null;
}

if (!$article) {
    header('Location: ./articles.html', true, 302);
    exit;
}

$title       = singleArtDecode4Byte($article['title']);
$excerpt     = singleArtDecode4Byte($article['excerpt']);
$bodyContent = singleArtDecode4Byte($article['body_content']);
$authorName  = singleArtDecode4Byte($article['author_name']);
$authorRole  = singleArtDecode4Byte($article['author_role']);
$badgeLabel  = singleArtDecode4Byte($article['badge_label']);
$authorPhoto = trim((string)$article['author_photo']);
$coverImage  = trim((string)$article['cover_image']);
$readMin     = max(1, (int)$article['read_minutes']);
$createdTs   = strtotime((string)$article['created_at']);
$dateIso     = $createdTs ? date('Y-m-d', $createdTs) : date('Y-m-d');
$dateHeb     = $createdTs ? date('d/m/Y', $createdTs) : '';

if ($excerpt === '' && $bodyContent !== '') {
    $plain = trim(preg_replace('/\s+/u', ' ', preg_replace('/[#*_\[\]\(\)=~`>|•]+/u', ' ', $bodyContent)));
    $excerpt = function_exists('mb_substr') ? mb_substr($plain, 0, 180, 'UTF-8') : substr($plain, 0, 180);
}

$canonicalUrl = 'https://cp-runners.com/article.php?id=' . $articleId;
$ogTitle = $title . ($authorName !== '' ? (' | ' . $authorName) : '') . ' • רצי הבירה';

if ($coverImage !== '') {
    $ogImage = (strpos($coverImage, 'data:image/') === 0)
        ? ('https://cp-runners.com/article.php?id=' . $articleId . '&img=cover')
        : ((strpos($coverImage, 'http') === 0) ? $coverImage : ('https://cp-runners.com/' . ltrim($coverImage, './')));
} elseif ($authorPhoto !== '') {
    $ogImage = (strpos($authorPhoto, 'data:image/') === 0)
        ? ('https://cp-runners.com/article.php?id=' . $articleId . '&img=author')
        : ((strpos($authorPhoto, 'http') === 0) ? $authorPhoto : ('https://cp-runners.com/' . ltrim($authorPhoto, './')));
} else {
    $ogImage = 'https://cp-runners.com/hero.jpeg';
}

$schemaJson = json_encode(array(
    '@context'      => 'https://schema.org',
    '@type'         => 'BlogPosting',
    'headline'      => $title,
    'description'   => $excerpt,
    'datePublished' => $dateIso,
    'inLanguage'    => 'he',
    'url'           => $canonicalUrl,
    'image'         => $ogImage,
    'author'        => array(
        '@type' => 'Person',
        'name'  => ($authorName !== '' ? $authorName : 'מועדון רצי הבירה')
    ),
    'publisher'     => array(
        '@type' => 'SportsClub',
        'name'  => 'מועדון רצי הבירה - Capital Runners Jerusalem',
        'url'   => 'https://cp-runners.com/',
        'logo'  => array('@type' => 'ImageObject', 'url' => 'https://cp-runners.com/logo.jpeg')
    )
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="he" dir="rtl" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo singleArtEsc($ogTitle); ?></title>
<meta name="description" content="<?php echo singleArtEsc($excerpt); ?>">
<link rel="canonical" href="<?php echo singleArtEsc($canonicalUrl); ?>">

<!-- Open Graph לוואטסאפ, פייסבוק, לינקדאין וטלגרם -->
<meta property="og:type" content="article">
<meta property="og:locale" content="he_IL">
<meta property="og:site_name" content="מגזין מועדון רצי הבירה • Capital Runners">
<meta property="og:title" content="<?php echo singleArtEsc($ogTitle); ?>">
<meta property="og:description" content="<?php echo singleArtEsc($excerpt); ?>">
<meta property="og:url" content="<?php echo singleArtEsc($canonicalUrl); ?>">
<meta property="og:image" content="<?php echo singleArtEsc($ogImage); ?>">

<!-- Twitter / X Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo singleArtEsc($ogTitle); ?>">
<meta name="twitter:description" content="<?php echo singleArtEsc($excerpt); ?>">
<meta name="twitter:image" content="<?php echo singleArtEsc($ogImage); ?>">

<script type="application/ld+json"><?php echo $schemaJson; ?></script>

<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%231A0B2E'/%3E%3Ccircle cx='47' cy='16' r='6' fill='%23EC4899'/%3E%3Cpath d='M22 22 C30 16, 39 18, 44 26 L53 29 C55 30, 54 34, 51 33 L40 30 L34 39 L43 46 C45 48, 43 52, 40 50 L28 41 C26 39, 26 36, 28 33 L33 25 L23 26 C20 26, 19 23, 22 22 Z' fill='%237C3AED'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;600;700;800&family=Heebo:wght@400;500;700;800&family=Rubik:wght@500;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>

<style>
html,body{max-width:100%;overflow-x:clip}
body{font-family:"Assistant","Heebo",sans-serif;background:#faf8ff;color:#1e1b4b}
.bg-club-gradient{background:linear-gradient(135deg,#4C1D95 0%,#6D28D9 48%,#D91B82 100%)}
.bg-club-gradient-hover:hover{background:linear-gradient(135deg,#5B21B6 0%,#7C3AED 45%,#EC4899 100%)}
.art_card{background:#fff;border:1px solid #ede9fe;border-radius:26px;box-shadow:0 12px 34px rgba(76,29,149,.07);min-width:0;max-width:100%;box-sizing:border-box}
.art_react_chip{display:inline-flex;align-items:center;gap:5px;padding:5px 11px;border-radius:999px;border:1px solid #e9d5ff;background:#faf5ff;font-size:13.5px;font-weight:800;color:#3b0764;cursor:pointer;transition:all .14s ease}
.art_react_chip:hover{background:#f3e8ff;transform:translateY(-1px)}
.art_react_chip.is-mine{background:#fdf2f8;border-color:#f472b6;color:#9d174d;box-shadow:0 2px 8px rgba(217,27,130,.14)}
.art_picker_wrap{position:relative;display:inline-block}
.art_em_glyph,.art_pick_em,.art_cmt_em_btn{font-family:"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif!important;font-style:normal;font-weight:400;line-height:1.25!important;overflow:visible!important}
.art_picker_pop{display:none;position:absolute;bottom:calc(100% + 6px);right:0;grid-template-columns:repeat(7,36px);gap:4px;padding:8px;border-radius:16px;background:#fff;border:1px solid #d8b4fe;box-shadow:0 12px 28px rgba(76,29,149,.2);z-index:40;direction:ltr}
@media (max-width:480px){.art_picker_pop{grid-template-columns:repeat(7,33px);right:-8px}}
.art_picker_wrap.is-open .art_picker_pop{display:grid}
.art_pick_em{width:36px;height:36px;min-width:36px;padding:0;border-radius:10px;border:none;background:transparent;font-size:19px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.art_pick_em:hover{background:#f3e8ff}
.art_cmt_em_bar{display:flex;flex-wrap:wrap;align-items:center;gap:5px;direction:ltr}
.art_cmt_em_btn{width:34px;height:34px;min-width:34px;padding:0;border-radius:10px;border:1px solid #e9d5ff;background:#fff;font-size:18px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 1px 2px rgba(76,29,149,.05)}
.art_cmt_em_btn:hover{background:#f3e8ff;border-color:#c084fc}
.art_rich_mark{background:linear-gradient(120deg,#fef08a 0%,#fde047 100%);padding:0 4px;border-radius:4px}
.art_tbl_wrap{width:100%;overflow-x:auto;margin:10px 0;border-radius:14px;border:1px solid #d8b4fe}
.art_tbl{width:100%;border-collapse:collapse;font-size:14.5px;text-align:right}
.art_tbl th{background:#f3e8ff;color:#3b0764;font-weight:800;padding:8px 12px;border-bottom:1.5px solid #d8b4fe;border-left:1px solid #ede9fe}
.art_tbl td{padding:7px 12px;border-bottom:1px solid #f3e8ff;border-left:1px solid #f3e8ff}
.art_tbl th:last-child,.art_tbl td:last-child{border-left:none}
</style>
</head>
<body class="min-h-screen flex flex-col">

    <header class="sticky top-0 inset-x-0 z-50 bg-[#1A0B2E]/95 backdrop-blur-md border-b border-purple-400/20 shadow-lg">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <a href="./" class="flex items-center gap-3 shrink-0 whitespace-nowrap">
                <div class="bg-white rounded-2xl px-2.5 py-1 shadow-md flex items-center justify-center shrink-0">
                    <img src="logo.jpeg" alt="מועדון רצי הבירה" class="h-9 w-auto object-contain" onerror="this.style.display='none'">
                </div>
                <div class="hidden sm:flex flex-col">
                    <span class="font-['Rubik'] font-extrabold text-base sm:text-lg text-white leading-tight">רצי הבירה</span>
                    <span class="text-[10px] font-bold tracking-wider text-purple-300 uppercase">CAPITAL RUNNERS</span>
                </div>
            </a>

            <div id="singleHeaderActions" class="flex items-center gap-2 sm:gap-3 shrink-0 whitespace-nowrap">
                <a href="./articles.html" class="px-3.5 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs sm:text-sm font-extrabold transition">
                    <span class="sm:hidden">📚 כל המאמרים</span><span class="hidden sm:inline">📚 לכל המאמרים במגזין</span>
                </a>
                <a href="./" class="hidden sm:inline-flex px-3.5 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-bold transition">
                    לעמוד הבית
                </a>
                <a href="https://cp-runners.com/runlog/dashboard.php" class="inline-flex items-center gap-1.5 bg-club-gradient bg-club-gradient-hover text-white font-bold text-xs sm:text-sm px-4 py-2 rounded-full shadow-md transition">
                    <span>RunLog</span>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 min-w-0 max-w-4xl w-full mx-auto px-3.5 sm:px-6 py-6 sm:py-10 space-y-8">

        <article class="art_card p-6 sm:p-10 space-y-6 border-t-4 border-t-[#6D28D9]">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-purple-100">
                <div class="flex items-center gap-3.5">
                    <?php if ($authorPhoto !== '') { ?>
                        <img src="<?php echo singleArtEsc($authorPhoto); ?>" alt="<?php echo singleArtEsc($authorName); ?>" class="w-14 h-14 rounded-full object-cover border-2 border-purple-300 shadow-sm shrink-0">
                    <?php } else { ?>
                        <div class="w-14 h-14 rounded-full bg-club-gradient text-white font-['Rubik'] font-extrabold text-lg flex items-center justify-center shrink-0 shadow-sm">
                            <?php echo singleArtEsc(function_exists('mb_substr') ? mb_substr($authorName, 0, 2, 'UTF-8') : 'ר'); ?>
                        </div>
                    <?php } ?>
                    <div>
                        <div class="font-['Rubik'] font-extrabold text-base sm:text-lg text-[#1E1035]"><?php echo singleArtEsc($authorName !== '' ? $authorName : 'מועדון רצי הבירה'); ?></div>
                        <div class="text-xs sm:text-sm text-slate-500 font-semibold">
                            <?php if ($authorRole !== '') echo singleArtEsc($authorRole) . ' • '; ?>
                            <?php if ($dateHeb !== '') echo singleArtEsc($dateHeb) . ' • '; ?>
                            <?php echo $readMin; ?> דק׳ קריאה
                        </div>
                    </div>
                </div>

                <?php if ($badgeLabel !== '') { ?>
                    <span class="px-3.5 py-1.5 rounded-full bg-purple-100 text-purple-900 text-xs font-extrabold">
                        <?php echo singleArtEsc($badgeLabel); ?>
                    </span>
                <?php } ?>
            </div>

            <h1 class="font-['Rubik'] font-black text-2xl sm:text-4xl text-[#1E1035] leading-tight">
                <?php echo singleArtEsc($title); ?>
            </h1>

            <?php if ($coverImage !== '') { ?>
                <div class="rounded-2xl overflow-hidden border border-purple-100 max-h-[440px]">
                    <img src="<?php echo singleArtEsc($coverImage); ?>" alt="<?php echo singleArtEsc($title); ?>" class="w-full h-full object-cover">
                </div>
            <?php } ?>

            <!-- גוף המאמר המלא (מרונדר גם ב-HTML הראשוני עבור Googlebot ומעוצב ב-RichText) -->
            <div id="singleArticleBody" class="space-y-4 text-slate-800 text-base sm:text-lg leading-relaxed">
                <?php echo nl2br(singleArtEsc($bodyContent)); ?>
            </div>

            <!-- סרגל שיתוף חיצוני למדיה חברתית -->
            <div class="p-4 rounded-2xl bg-[#faf5ff] border border-purple-200/80 flex flex-wrap items-center justify-between gap-3">
                <span class="font-['Rubik'] font-bold text-sm text-[#3b0764]">אהבתם את המאמר? שתפו עם חברים לריצה:</span>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="SingleArt.shareWhatsApp()" class="px-3.5 py-2 rounded-full bg-[#25D366] hover:opacity-90 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                        וואטסאפ
                    </button>
                    <button type="button" onclick="SingleArt.shareFacebook()" class="px-3.5 py-2 rounded-full bg-[#1877F2] hover:opacity-90 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                        פייסבוק
                    </button>
                    <button type="button" onclick="SingleArt.copyLink()" id="btnCopyShareUrl" class="px-3.5 py-2 rounded-full bg-white hover:bg-purple-100 border border-purple-300 text-purple-900 text-xs sm:text-sm font-extrabold transition cursor-pointer">
                        🔗 העתקת קישור
                    </button>
                    <button type="button" onclick="SingleArt.nativeShare()" id="btnNativeShare" class="hidden px-3.5 py-2 rounded-full bg-club-gradient text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer">
                        📲 שיתוף מהיר
                    </button>
                </div>
            </div>

            <!-- פרגונים ותגובות -->
            <div id="singleReactionsMount"></div>
            <div id="singleCommentsMount"></div>
        </article>

        <?php if (!empty($moreArticles)) { ?>
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-['Rubik'] font-extrabold text-xl text-[#2e1065]">עוד במגזין רצי הבירה</h2>
                <a href="./articles.html" class="text-sm font-extrabold text-purple-700 hover:underline">לכל המאמרים &larr;</a>
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                <?php foreach ($moreArticles as $ma) {
                    $mTitle = singleArtDecode4Byte($ma['title']);
                    $mAuthor = singleArtDecode4Byte($ma['author_name']);
                    $mHref = !empty($ma['external_url']) ? $ma['external_url'] : ('./article.php?id=' . (int)$ma['id']);
                ?>
                <a href="<?php echo singleArtEsc($mHref); ?>" class="art_card p-5 hover:border-purple-400 transition flex flex-col justify-between gap-3">
                    <div class="font-['Rubik'] font-bold text-base text-[#1E1035] leading-snug"><?php echo singleArtEsc($mTitle); ?></div>
                    <div class="text-xs font-bold text-purple-700 flex items-center justify-between pt-2 border-t border-purple-100">
                        <span><?php echo singleArtEsc($mAuthor); ?></span>
                        <span>קריאה &larr;</span>
                    </div>
                </a>
                <?php } ?>
            </div>
        </section>
        <?php } ?>

    </main>

<script>
var ARTICLE_META = <?php echo json_encode(array(
    'id'        => $articleId,
    'title'     => $title,
    'author'    => $authorName,
    'raw_body'  => $bodyContent,
    'share_url' => $canonicalUrl
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

(function () {
    var REACTIONS = [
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
    ];

    var viewer = { is_logged_in: false, is_admin: false, member_name: '' };
    var reactions = {};
    var comments = [];
    var vtoken = 'vt_guest';
    try {
        vtoken = localStorage.getItem('cpr_art_vtoken') || ('vt_' + Math.random().toString(36).slice(2) + Date.now().toString(36));
        localStorage.setItem('cpr_art_vtoken', vtoken);
    } catch (_e) {}

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
    }

    function inlineMd(s) {
        return s
            .replace(/\*\*([^*]+)\*\*/g, '<strong class="text-[#1E1035] font-extrabold">$1</strong>')
            .replace(/(^|[^*])\*([^*]+)\*(?!\*)/g, '$1<em>$2</em>')
            .replace(/==([^=]+)==/g, '<mark class="art_rich_mark">$1</mark>');
    }

    function formatBody(raw) {
        if (!raw) return '';
        var links = [];
        var txt = String(raw).replace(/\r\n?/g, '\n');
        txt = txt.replace(/\[([^\]\n]{1,160})\]\(((?:https?:\/\/|\.\.?\/|\/)[^\s\)<>"']+)\)/gi, function (_m, lbl, url) {
            var idx = links.length;
            var ext = /^https?:\/\//i.test(url) ? ' target="_blank" rel="noopener noreferrer"' : '';
            links.push('<a href="' + esc(url) + '"' + ext + ' class="text-purple-700 font-extrabold underline hover:text-pink-700">' + esc(lbl) + '</a>');
            return '\u0000LNK' + idx + '\u0000';
        });

        var lines = txt.split('\n');
        var out = [];
        var paraBuf = [];

        function flushPara() {
            if (!paraBuf.length) return;
            out.push('<p class="text-slate-800 leading-relaxed">' + paraBuf.join('<br>') + '</p>');
            paraBuf = [];
        }

        for (var i = 0; i < lines.length; i++) {
            var ln = lines[i].trim();
            if (!ln) { flushPara(); continue; }

            if (i + 1 < lines.length && ln.indexOf('|') !== -1 && /^\s*\|?\s*:?-{2,}/.test(lines[i + 1])) {
                flushPara();
                var hCells = ln.replace(/^\|/, '').replace(/\|$/, '').split('|');
                var tbl = '<div class="art_tbl_wrap"><table class="art_tbl"><thead><tr>';
                hCells.forEach(function (c) { tbl += '<th>' + inlineMd(esc(c.trim())) + '</th>'; });
                tbl += '</tr></thead><tbody>';
                i += 2;
                while (i < lines.length && lines[i].indexOf('|') !== -1) {
                    var rCells = lines[i].trim().replace(/^\|/, '').replace(/\|$/, '').split('|');
                    tbl += '<tr>';
                    for (var k = 0; k < hCells.length; k++) {
                        tbl += '<td>' + inlineMd(esc((rCells[k] || '').trim())) + '</td>';
                    }
                    tbl += '</tr>';
                    i++;
                }
                i--;
                tbl += '</tbody></table></div>';
                out.push(tbl);
                continue;
            }

            if (/^##\s+/.test(ln)) {
                flushPara();
                out.push('<h2 class="font-[\'Rubik\'] font-extrabold text-xl text-[#4C1D95] pt-2">' + inlineMd(esc(ln.replace(/^##\s+/, ''))) + '</h2>');
            } else if (/^[•\-]\s+/.test(ln)) {
                flushPara();
                out.push('<div class="pr-4 text-slate-800">• ' + inlineMd(esc(ln.replace(/^[•\-]\s+/, ''))) + '</div>');
            } else if (/^\d+\.\s+/.test(ln)) {
                flushPara();
                out.push('<p class="text-slate-800 leading-relaxed">' + inlineMd(esc(ln)) + '</p>');
            } else {
                paraBuf.push(inlineMd(esc(ln)));
            }
        }
        flushPara();

        return out.join('').replace(/\u0000LNK(\d+)\u0000/g, function (_m, n) { return links[parseInt(n, 10)] || ''; });
    }

    function renderSocial() {
        var chips = '';
        REACTIONS.forEach(function (r) {
            var info = reactions[r.key];
            if (info && info.count > 0) {
                var t = (info.names && info.names.length) ? (r.label + ': ' + info.names.join(', ')) : r.label;
                chips += '<button type="button" class="art_react_chip' + (info.mine ? ' is-mine' : '') + '" title="' + esc(t) + '" onclick="SingleArt.toggleReaction(\'' + r.key + '\')"><span class="art_em_glyph">' + r.emoji + '</span><span>' + info.count + '</span></button>';
            }
        });
        var pop = '';
        REACTIONS.forEach(function (r) {
            pop += '<button type="button" class="art_pick_em" title="' + esc(r.label) + '" onclick="SingleArt.pickReaction(\'' + r.key + '\',event)">' + r.emoji + '</button>';
        });

        document.getElementById('singleReactionsMount').innerHTML =
            '<div class="pt-3 flex flex-wrap items-center justify-between gap-3">' +
                '<div class="flex flex-wrap items-center gap-2">' +
                    chips +
                    '<div class="art_picker_wrap" id="singlePickerWrap">' +
                        '<button type="button" class="art_react_chip" onclick="SingleArt.openPicker(event)"><span>☺+</span><span>פרגן למאמר</span></button>' +
                        '<div class="art_picker_pop" onclick="event.stopPropagation()">' + pop + '</div>' +
                    '</div>' +
                '</div>' +
                '<span class="text-sm font-extrabold text-purple-800">💬 תגובות (' + comments.length + ')</span>' +
            '</div>';

        var cHtml = '';
        comments.forEach(function (c) {
            var b = c.is_member ? '<span class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 text-[10.5px] font-extrabold mr-1.5">✓ חבר/ת מועדון</span>' : '';
            var d = viewer.is_admin ? '<button type="button" onclick="SingleArt.deleteComment(' + c.id + ')" class="text-xs font-bold text-rose-600 hover:underline mr-2 cursor-pointer">🗑️ מחק</button>' : '';
            cHtml += '<div class="p-3.5 rounded-2xl bg-[#faf8ff] border border-purple-100 text-sm">' +
                '<div class="flex items-center justify-between gap-2 mb-1"><div><strong class="font-[\'Rubik\'] text-[#2e1065]">' + esc(c.author_name) + '</strong>' + b + '</div><div class="text-xs text-slate-400 font-semibold">' + esc(c.date_label) + d + '</div></div>' +
                '<div class="text-slate-700 leading-relaxed whitespace-pre-line">' + esc(c.comment) + '</div></div>';
        });

        var nameInp = viewer.is_logged_in && viewer.member_name
            ? '<div class="text-xs font-extrabold text-purple-800">מגיב/ה בתור: ' + esc(viewer.member_name) + ' ✓</div>'
            : '<input type="text" id="sCmtName" required maxlength="70" placeholder="השם שלך *" class="w-full sm:w-56 px-3.5 py-2 rounded-xl bg-white border border-purple-200 text-sm font-semibold outline-none focus:border-purple-600">';

        document.getElementById('singleCommentsMount').innerHTML =
            '<div class="space-y-3">' +
                '<div class="space-y-2">' + cHtml + '</div>' +
                '<form onsubmit="return SingleArt.submitComment(event)" class="p-4 rounded-2xl bg-purple-50/60 border border-purple-100 space-y-2.5">' +
                    '<input type="text" id="sCmtHp" style="display:none" tabindex="-1" autocomplete="off">' +
                    '<div class="flex flex-wrap items-center justify-between gap-2">' + nameInp +
                        '<div class="art_cmt_em_bar">' +
                            '<button type="button" title="הצדעה" onclick="SingleArt.addEm(\'🫡\')" class="art_cmt_em_btn">🫡</button>' +
                            '<button type="button" title="תודה" onclick="SingleArt.addEm(\'🙏🏻\')" class="art_cmt_em_btn">🙏🏻</button>' +
                            '<button type="button" title="אש" onclick="SingleArt.addEm(\'🔥\')" class="art_cmt_em_btn">🔥</button>' +
                            '<button type="button" title="חזק" onclick="SingleArt.addEm(\'💪\')" class="art_cmt_em_btn">💪</button>' +
                            '<button type="button" title="שאפו" onclick="SingleArt.addEm(\'👏\')" class="art_cmt_em_btn">👏</button>' +
                            '<button type="button" title="אלוף/ה" onclick="SingleArt.addEm(\'👑\')" class="art_cmt_em_btn">👑</button>' +
                            '<button type="button" title="גביע" onclick="SingleArt.addEm(\'🏆\')" class="art_cmt_em_btn">🏆</button>' +
                            '<button type="button" title="אהבתי" onclick="SingleArt.addEm(\'❤️\')" class="art_cmt_em_btn">❤️</button>' +
                        '</div>' +
                    '</div>' +
                    '<div class="flex gap-2">' +
                        '<textarea id="sCmtText" rows="2" required maxlength="2000" placeholder="כתבו תגובה או פרגון למאמר..." class="flex-1 px-3.5 py-2 rounded-xl bg-white border border-purple-200 text-sm font-semibold outline-none focus:border-purple-600"></textarea>' +
                        '<button type="submit" class="px-4 py-2 rounded-xl bg-club-gradient text-white font-[\'Rubik\'] font-extrabold text-sm shadow self-end cursor-pointer">שלח ↵</button>' +
                    '</div>' +
                '</form>' +
            '</div>';
    }

    document.getElementById('singleArticleBody').innerHTML = formatBody(ARTICLE_META.raw_body);
    if (navigator.share) {
        document.getElementById('btnNativeShare').classList.remove('hidden');
    }

    fetch('./runlog/php/public_articles_api.php?action=list_public&vtoken=' + encodeURIComponent(vtoken), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.data) return;
            viewer = res.data.viewer || viewer;
            if (viewer.is_admin) {
                var act = document.getElementById('singleHeaderActions');
                if (act && !document.getElementById('dynAdmBtn')) {
                    var a = document.createElement('a');
                    a.id = 'dynAdmBtn';
                    a.href = './runlog/articles_admin.php';
                    a.className = 'px-3.5 py-2 rounded-full bg-amber-400 hover:bg-amber-300 text-[#1E1035] text-xs sm:text-sm font-extrabold transition shadow';
                    a.textContent = '⚙️ ניהול מאמרים';
                    act.insertBefore(a, act.firstChild);
                }
            }
            (res.data.articles || []).forEach(function (item) {
                if (Number(item.id) === Number(ARTICLE_META.id)) {
                    reactions = item.reactions || {};
                    comments = item.comments || [];
                }
            });
            renderSocial();
        })
        .catch(function () { renderSocial(); });

    window.SingleArt = {
        shareWhatsApp: function () {
            var txt = '📚 מתוך מגזין רצי הבירה: *' + ARTICLE_META.title + '*' + (ARTICLE_META.author ? (' (מאת ' + ARTICLE_META.author + ')') : '') + '\n' + ARTICLE_META.share_url;
            window.open('https://wa.me/?text=' + encodeURIComponent(txt), '_blank');
        },
        shareFacebook: function () {
            window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(ARTICLE_META.share_url), '_blank', 'width=620,height=480');
        },
        copyLink: function () {
            var btn = document.getElementById('btnCopyShareUrl');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(ARTICLE_META.share_url);
            }
            if (btn) {
                var orig = btn.textContent;
                btn.textContent = '✓ הקישור הועתק!';
                setTimeout(function () { btn.textContent = orig; }, 2200);
            }
        },
        nativeShare: function () {
            if (navigator.share) {
                navigator.share({
                    title: ARTICLE_META.title + ' • רצי הבירה',
                    text: ARTICLE_META.title + (ARTICLE_META.author ? (' — מאת ' + ARTICLE_META.author) : ''),
                    url: ARTICLE_META.share_url
                }).catch(function () {});
            }
        },
        openPicker: function (ev) {
            if (ev) ev.stopPropagation();
            var w = document.getElementById('singlePickerWrap');
            if (w) w.classList.toggle('is-open');
        },
        pickReaction: function (rk, ev) {
            if (ev) ev.stopPropagation();
            var w = document.getElementById('singlePickerWrap');
            if (w) w.classList.remove('is-open');
            SingleArt.toggleReaction(rk);
        },
        toggleReaction: function (rk) {
            var fd = new FormData();
            fd.append('action', 'toggle_reaction');
            fd.append('article_id', String(ARTICLE_META.id));
            fd.append('reaction_key', rk);
            fd.append('vtoken', vtoken);
            fetch('./runlog/php/public_articles_api.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.status.ecode === 0 && res.data) {
                        reactions = res.data.reactions || {};
                        renderSocial();
                    }
                });
        },
        addEm: function (em) {
            var ta = document.getElementById('sCmtText');
            if (ta) { ta.value += em; ta.focus(); }
        },
        submitComment: function (ev) {
            if (ev && ev.preventDefault) ev.preventDefault();
            var nEl = document.getElementById('sCmtName');
            var tEl = document.getElementById('sCmtText');
            var hEl = document.getElementById('sCmtHp');
            var fd = new FormData();
            fd.append('action', 'add_comment');
            fd.append('article_id', String(ARTICLE_META.id));
            fd.append('author_name', nEl ? nEl.value.trim() : viewer.member_name);
            fd.append('comment_text', tEl ? tEl.value.trim() : '');
            fd.append('website_url', hEl ? hEl.value : '');
            fetch('./runlog/php/public_articles_api.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || res.status.ecode !== 0) {
                        alert(res && res.status ? res.status.emessage : 'שגיאה');
                        return;
                    }
                    comments = res.data.comments || [];
                    renderSocial();
                });
            return false;
        },
        deleteComment: function (cid) {
            if (!confirm('למחוק תגובה זו?')) return;
            var fd = new FormData();
            fd.append('action', 'delete_comment');
            fd.append('comment_id', String(cid));
            fetch('./runlog/php/public_articles_api.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.status.ecode === 0) {
                        comments = comments.filter(function (c) { return c.id !== cid; });
                        renderSocial();
                    }
                });
        }
    };

    document.addEventListener('click', function () {
        var w = document.getElementById('singlePickerWrap');
        if (w) w.classList.remove('is-open');
    });
})();
</script>
</body>
</html>
