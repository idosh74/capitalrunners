<?php
/**
 * Capital Runners Articles CMS, Ordering, Reactions & Comments API
 * נתיב בשרת: runlog/php/public_articles_api.php
 */
error_reporting(0);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/ajax_page_init.php')) {
    require_once __DIR__ . '/ajax_page_init.php';
} elseif (file_exists(__DIR__ . '/html_page_init.php')) {
    require_once __DIR__ . '/html_page_init.php';
}

header('Content-Type: application/json; charset=utf-8');

if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $orig = strtolower(trim((string)$_SERVER['HTTP_ORIGIN']));
    $allowedOrigins = array(
        'https://cp-runners.com',
        'https://www.cp-runners.com',
        'http://cp-runners.com',
        'http://www.cp-runners.com'
    );
    if (in_array($orig, $allowedOrigins, true)) {
        header('Access-Control-Allow-Origin: ' . $orig);
        header('Access-Control-Allow-Credentials: true');
    }
}

$connectCandidates = array(
    __DIR__ . '/db_secure_connect.php',
    dirname(__DIR__) . '/php/db_secure_connect.php'
);
foreach ($connectCandidates as $cc) {
    if (@is_file($cc) && @is_readable($cc)) {
        require_once $cc;
        break;
    }
}
if (!function_exists('rlGetPdoConnection') && @is_readable(__DIR__ . '/utils.php')) {
    require_once __DIR__ . '/utils.php';
}

/**
 * קידוד ופיענוח שקוף של אימוג'ים בני 4 בתים (כמו 🫡 ו-🙏🏻) למקרה שטבלת MySQL מוגדרת utf8 רגיל במקום utf8mb4
 */
function artEncode4Byte($str) {
    if (!is_string($str) || $str === '') return '';
    return preg_replace_callback('/[\xF0-\xF7][\x80-\xBF]{3}/', function ($m) {
        return '[[U8:' . bin2hex($m[0]) . ']]';
    }, $str);
}

function artDecode4Byte($val) {
    if (is_array($val)) {
        $out = array();
        foreach ($val as $k => $v) {
            $out[$k] = artDecode4Byte($v);
        }
        return $out;
    }
    if (!is_string($val) || strpos($val, '[[U8:') === false) return $val;
    return preg_replace_callback('/\[\[U8:([0-9a-fA-F]{8})\]\]/', function ($m) {
        $bin = @hex2bin($m[1]);
        return ($bin !== false) ? $bin : '';
    }, $val);
}

function artGetViewerInfo() {
    global $memberAuthentication;
    $runnerId = 0;
    $memberName = '';
    $isAdmin = false;

    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        if (method_exists($memberAuthentication, 'getMemberId')) {
            $runnerId = (int)$memberAuthentication->getMemberId();
        }
        if (method_exists($memberAuthentication, 'getMemberName')) {
            $memberName = trim((string)$memberAuthentication->getMemberName());
        }
        if (method_exists($memberAuthentication, 'isAdmin')) {
            $isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
        }
    }
    if ($runnerId <= 0) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        foreach (array('member_id', 'runner_id', 'user_id', 'logged_runner_id') as $k) {
            if (!empty($_SESSION[$k]) && (int)$_SESSION[$k] > 0) {
                $runnerId = (int)$_SESSION[$k];
                break;
            }
        }
    }
    return array(
        'runner_id'   => $runnerId,
        'member_name' => $memberName,
        'is_admin'    => $isAdmin
    );
}

function artMakeSlug($title) {
    $s = trim((string)$title);
    $s = preg_replace('/[^\p{L}\p{N}\s\-]+/u', '', $s);
    $s = preg_replace('/[\s\-]+/u', '-', $s);
    $s = trim($s, '-');
    if ($s === '') {
        $s = 'article-' . date('Ymd-His');
    }
    if (function_exists('mb_substr')) {
        $s = mb_substr($s, 0, 80, 'UTF-8');
    } else {
        $s = substr($s, 0, 80);
    }
    return $s;
}

function artSanitizeImageField($raw, $maxBytes = 350000) {
    $s = trim((string)$raw);
    if ($s === '') return '';
    if (strpos($s, 'data:image/') === 0) {
        if (!preg_match('#^data:image/(jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+/=\s]+$#i', $s)) {
            return '';
        }
        $clean = preg_replace('/\s+/', '', $s);
        if (strlen($clean) > $maxBytes) {
            return '';
        }
        return $clean;
    }
    if (preg_match('#^(https?://|\./|\.\./|/)[^\s<>"\']+$#i', $s)) {
        return substr($s, 0, 500);
    }
    return '';
}

function artEnsureTablesAndSeed(PDO $conn) {
    $conn->exec("CREATE TABLE IF NOT EXISTS tl_articles (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(120) NOT NULL,
        title VARCHAR(255) NOT NULL,
        excerpt TEXT,
        body_content MEDIUMTEXT,
        category VARCHAR(32) NOT NULL DEFAULT 'members',
        badge_label VARCHAR(80) NOT NULL DEFAULT '',
        author_name VARCHAR(120) NOT NULL DEFAULT 'מועדון רצי הבירה',
        author_role VARCHAR(120) NOT NULL DEFAULT '',
        author_photo MEDIUMTEXT,
        cover_image MEDIUMTEXT,
        external_url VARCHAR(500) NOT NULL DEFAULT '',
        read_minutes INT NOT NULL DEFAULT 4,
        sort_order INT NOT NULL DEFAULT 100,
        is_published TINYINT(1) NOT NULL DEFAULT 1,
        show_on_home TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        INDEX idx_art_order (is_published, sort_order, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_article_reactions (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        runner_id INT NOT NULL DEFAULT 0,
        visitor_key VARCHAR(64) NOT NULL DEFAULT '',
        reaction_key VARCHAR(16) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_art_react (article_id, visitor_key, reaction_key),
        INDEX idx_ar_article (article_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $conn->exec("CREATE TABLE IF NOT EXISTS tl_article_comments (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        runner_id INT NOT NULL DEFAULT 0,
        author_name VARCHAR(100) NOT NULL,
        comment_text TEXT NOT NULL,
        ip_hash VARCHAR(64) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL,
        INDEX idx_ac_article (article_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $cnt = (int)$conn->query("SELECT COUNT(*) FROM tl_articles")->fetchColumn();
    if ($cnt > 0) {
        return;
    }

    $now = date('Y-m-d H:i:s');
    $seeds = array(
        array(
            'slug'         => 'member-marathon-journey',
            'title'        => 'מבקרי החורף בגבעת רם לקו הסיום באמסטרדם, טבריה וסביליה: הכוח של דבוקה',
            'excerpt'      => 'איך דבוקה ירושלמית תומכת, משמעת קצב באצטדיון ותיעוד משותף ב-RunLog הופכים 16 שבועות של הכנה למרתון לחוויה בלתי נשכחת.',
            'category'     => 'members',
            'badge_label'  => '💜 מאמרי חברי הקבוצה • סיכומי משלחות',
            'author_name'  => 'נבחרת המרתון',
            'author_role'  => 'חברי מועדון רצי הבירה',
            'read_minutes' => 4,
            'sort_order'   => 10,
            'external_url' => '',
            'body_content' => "מי שניסה פעם להכין מרתון לבד באמצע החורף הירושלמי מכיר את הרגע הזה: השעון מצלצל ב-05:15, בחוץ 5 מעלות וערפל, ובתוכנית כתובים 34 ק״מ עם מקטע בקצב מרתון. לבד — קל מאוד לוותר לעצמך בחמש שניות לקילומטר. בקבוצה — מחכים לך חברים בגופיות הסגולות שכבר שמו מים באוטו ויוצאים לדרך בדיוק על השנייה.\n\nבמחזורי האימון האחרונים של הקבוצה — בין אם לקראת הכנרת בטבריה ובין אם למשלחות שלנו באירופה כמו אמסטרדם וסביליה — גילינו שוב ששלושה דברים עושים את ההבדל בין מרתון הישרדותי למרתון שבו פוגעים ביעד בחיוך:\n\n• **משמעת קצב באימוני יום שני:** לדעת לרוץ באצטדיון את הקצב של תכנית האימון של עמנואל — לא מהר מדי בהקפה הראשונה ולא להישבר באחרונה — מתרגם אחר כך לשליטה בקילומטר ה-35 של המרוץ.\n• **שקיפות ופרגון ביומן הריצות (RunLog):** כשכל אימון עולה ליומן הקבוצתי והחבר׳ה מגיבים ומעודדים, נוצרת אחריות הדדית חיובית שמחזיקה את הרצף השבועי במשך 16 שבועות.\n• **הנסיעה המשותפת לקו הזינוק:** מארוחת הפסטה המשותפת בערב שלפני ועד הצעקה בעברית בנקודת העידוד בקילומטר ה-38 באצטדיון האולימפי באמסטרדם — הרגליים מקבלות עוד דחיפה ששווה דקות שלמות על השעון."
        ),
        array(
            'slug'         => 'jerusalem-routes',
            'title'        => 'מסלולי הריצה הטובים ביותר בירושלים: מפארק המסילה וגבעת רם ועד הרי ירושלים',
            'excerpt'      => 'איפה רצים טמפו שטוח בירושלים, איך משלבים את אצטדיון גבעת רם וגן סאקר, והמסלולים הכי יפים לארוכות סוף שבוע בהרים.',
            'category'     => 'jerusalem',
            'badge_label'  => '⛰️ מדריך מקומי • ריצה בירושלים',
            'author_name'  => 'צוות רצי הבירה',
            'author_role'  => 'מדריך מסלולים ירושלמי',
            'read_minutes' => 4,
            'sort_order'   => 20,
            'external_url' => '',
            'body_content' => "מי שרץ בירושלים יודע שאין לה תחרות באוויר הפסגות הקריר (אפילו בשיא אוגוסט) ובמגוון המסלולים. בין אם אתם ירושלמים שמחפשים מסלול חדש לריצת בוקר ובין אם עליתם לבירה לסוף שבוע ורוצים להשלים ארוכה איכותית — אלו **ארבעת מסלולי הבית** שעליהם נבנו הקילומטרים של מועדון רצי הבירה:\n\n## 1. פארק המסילה (מתחם התחנה – מלחה)\nהמישור הכי אהוב בירושלים. כ-7 ק״מ לכל כיוון (14 ק״מ הלוך-חזור) בשיפוע מתון מאוד של כ-1% על תוואי הרכבת הישן, מואר ומוצל בחלקו עם ברזיות מים ואווירת רצים תוססת בכל בוקר וערב. אידיאלי לריצות טמפו וקצב מרתון.\n\n## 2. אצטדיון גבעת רם וגן סאקר\nהלב המקצועי של אימוני האיכות שלנו בימי שני. מסלול רקורטן תקני של 400 מטר לעבודת אינטרוולים וספליטים מדויקים, כשצמוד אליו הקפת גן סאקר ועמק המצלבה (כ-2.5–4 ק״מ) שמתאימה לחימום, שחרור ואימוני עליות קצרות לכיוון רחביה.\n\n## 3. טיילת ארמון הנציב – יער השלום – הר חומה\nריצה מול קו הרקיע עוצר הנשימה של העיר העתיקה ומדבר יהודה. מסלול מעגלי או הלוך-חזור עם עליות וירידות מתגלגלות שבונה רגליים חזקות להפליא לקראת מרתון ירושלים.\n\n## 4. ארוכות סוף שבוע בהרי ירושלים (צובה / סטף / הר איתן)\nשבילי היערות והמעיינות שמסביב לעיר — ובראשם הר איתן (סיבוב מדוד של 8 ק״מ בשבילי כורכר רחבים ונוחים) או ציר נחל שורק ורפאים. כשמתאמנים בעליות של הרי ירושלים בדבוקה, כל מרתון שטוח מרגיש אחר כך כמו טיסה."
        ),
        array(
            'slug'         => 'sub3-marathon-principles',
            'title'        => 'לרדת מ-3 שעות במרתון (Sub-3) או לנפץ שיא בחצי: 4 כללי ברזל שעובדים בשטח',
            'excerpt'      => 'חוק ה-80/20 בריצות קלות, שילוב אימוני כוח בחדר הכושר, שליטה בספליטים מההקפה הראשונה וטייפר חכם לפני הזינוק.',
            'category'     => 'members',
            'badge_label'  => '👑 מניסיון חברי הקבוצה • אימונים ושיאים',
            'author_name'  => 'הדבוקה המהירה',
            'author_role'  => 'מרתוניסטים • רצי הבירה',
            'read_minutes' => 4,
            'sort_order'   => 30,
            'external_url' => '',
            'body_content' => "שבירת מחסום ה-3:00 שעות במרתון (קצב ממוצע של **4:15 דק׳/ק״מ**) — ובאותה מידה שבירת מחסום ה-3:30 או ה-4:00 עבור כל רץ לפי יעדו — אינה תלויה באימון \"גיבור\" אחד, אלא בעקביות מצטברת לאורך חודשים:\n\n• **80% מהקילומטרים בקצב קל באמת:** הטעות הנפוצה ביותר היא לרוץ את ריצות ההתאוששות מהר מדי. ריצה קלה שבה אפשר לדבר במשפטים שלמים בונה צפיפות נימים ומיטוכנדריה ומשאירה אתכם טריים לאימון האיכות באצטדיון ולמסכמת בסוף השבוע.\n• **נפח שבועי יציב ואימוני כוח:** ליעדי Sub-3 רוב הרצים פורחים סביב נפח שיא של 90–120 ק״מ שבועיים ב-6 ריצות, בשילוב שני אימוני כוח קבועים בשבוע (סקוואטים, לאנג׳ים, המסטרינג וליבה) ששומרים על כלכלת הריצה בקילומטרים האחרונים.\n• **שליטה בקצב המטרה מראש:** בדקו את הספליטים שלכם ב[מחשבון הקצב של רצי הבירה](https://cp-runners.com/pace.html?dist=42.195&pace=255) והדפיסו צמיד קצב. מי שפותח מרתון של 2:59 בקצב 4:02 ב-10 הק״מ הראשונים משלם על כך בריבית דריבית בקילומטר ה-36.\n• **טייפר (Taper) עם ביטחון:** בשבועיים שלפני המרוץ מורידים נפח ב-30%–50% אבל שומרים על נגיעות קצרות בקצב המרוץ כדי לשמור על טונוס שרירי חד ביום הזינוק."
        ),
        array(
            'slug'         => 'jerusalem-marathon-guide-link',
            'title'        => 'מדריך קצבים ועליות למרתון ירושלים וחצי מרתון ירושלים',
            'excerpt'      => 'טבלת המרת זמנים ממרתון שטוח (טבריה / ת״א) ל-720 מטרי הטיפוס של ירושלים וניתוח טקטי של 4 מקטעי המסלול בעיר.',
            'category'     => 'jerusalem',
            'badge_label'  => '🏁 מרתון ירושלים • טופוגרפיה וקצב',
            'author_name'  => 'מועדון רצי הבירה',
            'author_role'  => 'כולל מחולל צמיד קצב',
            'read_minutes' => 5,
            'sort_order'   => 40,
            'external_url' => './jerusalem-marathon-pace.html',
            'body_content' => "מסלול מרתון ירושלים כולל כ-720 מטרים של טיפוס מצטבר במרתון המלא וכ-360 מטרים בחצי המרתון. פתחו את המדריך המלא לטבלאות המרת הזמנים ממרתון שטוח ולפירוק הטקטי של כל עליות המסלול."
        ),
        array(
            'slug'         => 'marathon-fueling-gels',
            'title'        => 'תזונה וג׳לים במרתון ובריצות ארוכות: כמה פחמימות צריך לשעה ואיך מונעים "קיר"?',
            'excerpt'      => 'איך מתזמנים ג׳לים של 25–40 גרם פחמימה החל מהדקה ה-30, תרגול מערכת העיכול בריצות סוף שבוע ושילוב מלחים ומים.',
            'category'     => 'guides',
            'badge_label'  => '⚡ מדריך תזונה • מרתון וארוכות',
            'author_name'  => 'מועדון רצי הבירה',
            'author_role'  => 'פרוטוקול תדלוק מעשי',
            'read_minutes' => 4,
            'sort_order'   => 50,
            'external_url' => '',
            'body_content' => "מאגרי הגליקוגן בשרירים ובכבד מספיקים בממוצע ל-90 עד 110 דקות של ריצה בעצימות מרתון. ה\"קיר\" המפורסם בקילומטר ה-32 אינו גזירת גורל מנטלית — ברוב המקרים מדובר בהתרוקנות דלק שניתן למנוע באמצעות פרוטוקול תדלוק מתורגל מראש:\n\n• **60–90 גרם פחמימה לשעה:** יעד הפחמימות המקובל במרתון מודרני. ג׳ל סטנדרטי מכיל כ-22–25 גרם פחמימה, בעוד ג׳לים עתירי פחמימה (Dual-Source מלטודקסטרין + פרוקטוז) מכילים כ-40 גרם ליחידה ומאפשרים ספיגה גבוהה יותר.\n• **הג׳ל הראשון כבר ב-30–35 דקות:** אל תחכו לתחושת עייפות או רעב. לוקח לפחמימה כ-15–20 דקות להיספג למחזור הדם, ולכן מתחילים לתדלק מוקדם וממשיכים במרווחים קבועים של 30–35 דקות לאורך כל המרוץ.\n• **אימון מערכת העיכול בארוכות:** הקיבה היא איבר שמתאמן בדיוק כמו השרירים. בכל ריצת סוף שבוע ארוכה מעל 20 ק״מ מתרגלים את אותם ג׳לים בדיוק (יחד עם לגימות מים בתחנות) שתיקחו ביום המרוץ."
        ),
        array(
            'slug'         => 'running-shoe-rotation',
            'title'        => 'רוטציית נעלי ריצה: למה החזקת 2–3 זוגות במקביל מפחיתה פציעות ומשפרת ביצועים?',
            'excerpt'      => 'ההבדל בין נעל נפח יומיומית, נעל טמפו לאצטדיון ונעל קרבון ליום המרוץ — ואיך עוקבים אחרי בלאי הקילומטרים ב-RunLog.',
            'category'     => 'guides',
            'badge_label'  => '👟 ציוד ומניעת פציעות',
            'author_name'  => 'מועדון רצי הבירה',
            'author_role'  => 'ביומכניקה וציוד',
            'read_minutes' => 3,
            'sort_order'   => 60,
            'external_url' => '',
            'body_content' => "מחקרים בביומכניקה של ריצה מראים שרצים שמחליפים בין שני דגמי נעליים שונים במהלך השבוע סובלים מפחות פציעות עומס חוזר, משום שכל נעל משנה במעט את זוויות העומס על גיד אכילס, השוק והברך ומאפשרת לסוליה להתאושש 48 שעות בין ריצות.\n\n• **1. נעל נפח וריצות קלות (Daily Trainer):** שיכוך גבוה ועמידות ל-650–800 ק״מ. סוס העבודה של כ-70% מהקילומטראז׳ השבועי וריצות ההתאוששות.\n• **2. נעל אימוני איכות וטמפו (Speed / Tempo):** קלה ותגובתית יותר, מתאימה לאינטרוולים בגבעת רם ולארוכות שכוללות מקטעי קצב מרתון.\n• **3. נעל מרוץ (Carbon Super-Shoe):** שמורה למרוצי יעד ול-1–2 ריצות סימולציה מסכמות לפני המרתון כדי לוודא התאמה מלאה.\n\nטיפ לחברי המועדון: בלשונית **\"הנעליים שלי\"** בתוך מערכת ה-[RunLog](https://cp-runners.com/runlog/dashboard.php) ניתן לעקוב אוטומטית אחרי הקילומטראז׳ המדויק שהצטבר על כל זוג ברוטציה שלכם."
        )
    );

    $stIns = $conn->prepare("
        INSERT INTO tl_articles
            (slug, title, excerpt, body_content, category, badge_label, author_name, author_role, author_photo, cover_image, external_url, read_minutes, sort_order, is_published, show_on_home, created_at, updated_at)
        VALUES
            (:slug, :title, :excerpt, :body, :cat, :badge, :aname, :arole, '', '', :ext, :rm, :so, 1, 1, :ca, :ua)
    ");
    foreach ($seeds as $s) {
        $stIns->execute(array(
            ':slug'    => $s['slug'],
            ':title'   => artEncode4Byte($s['title']),
            ':excerpt' => artEncode4Byte($s['excerpt']),
            ':body'    => artEncode4Byte($s['body_content']),
            ':cat'     => $s['category'],
            ':badge'   => artEncode4Byte($s['badge_label']),
            ':aname'   => artEncode4Byte($s['author_name']),
            ':arole'   => artEncode4Byte($s['author_role']),
            ':ext'     => $s['external_url'],
            ':rm'      => $s['read_minutes'],
            ':so'      => $s['sort_order'],
            ':ca'      => $now,
            ':ua'      => $now
        ));
    }
}

function artGetVisitorKey($loggedRunnerId, $clientToken) {
    if ($loggedRunnerId > 0) {
        return 'r_' . (int)$loggedRunnerId;
    }
    $tok = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$clientToken);
    if (strlen($tok) >= 12) {
        return 'v_' . substr($tok, 0, 40);
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
    return 'ip_' . substr(hash('sha256', 'cpr_art_' . $ip . '_' . $ua), 0, 28);
}

function artLoadReactionsMap(PDO $conn, array $articleIds, $myVisitorKey) {
    $map = array();
    if (empty($articleIds)) return $map;
    $inList = implode(',', array_map('intval', $articleIds));
    $sql = "
        SELECT ar.article_id, ar.runner_id, ar.visitor_key, ar.reaction_key, r.member_name
        FROM tl_article_reactions ar
        LEFT JOIN tl_runners r ON r.id = ar.runner_id
        WHERE ar.article_id IN ($inList)
        ORDER BY ar.id ASC
    ";
    $st = $conn->query($sql);
    while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
        $aid = (int)$row['article_id'];
        $rk  = (string)$row['reaction_key'];
        if (!isset($map[$aid])) $map[$aid] = array();
        if (!isset($map[$aid][$rk])) {
            $map[$aid][$rk] = array('count' => 0, 'mine' => false, 'names' => array());
        }
        $map[$aid][$rk]['count']++;
        if ($myVisitorKey !== '' && (string)$row['visitor_key'] === $myVisitorKey) {
            $map[$aid][$rk]['mine'] = true;
        }
        if (!empty($row['member_name'])) {
            $map[$aid][$rk]['names'][] = (string)$row['member_name'];
        }
    }
    return $map;
}

function artLoadCommentsMap(PDO $conn, array $articleIds) {
    $map = array();
    if (empty($articleIds)) return $map;
    $inList = implode(',', array_map('intval', $articleIds));
    $sql = "
        SELECT id, article_id, runner_id, author_name, comment_text, created_at
        FROM tl_article_comments
        WHERE article_id IN ($inList)
        ORDER BY id ASC
    ";
    $st = $conn->query($sql);
    while ($st && ($row = $st->fetch(PDO::FETCH_ASSOC))) {
        $aid = (int)$row['article_id'];
        if (!isset($map[$aid])) $map[$aid] = array();
        $ts = strtotime((string)$row['created_at']);
        $map[$aid][] = array(
            'id'          => (int)$row['id'],
            'article_id'  => $aid,
            'is_member'   => ((int)$row['runner_id'] > 0),
            'author_name' => artDecode4Byte((string)$row['author_name']),
            'comment'     => artDecode4Byte((string)$row['comment_text']),
            'date_label'  => $ts ? date('d/m/Y H:i', $ts) : (string)$row['created_at']
        );
    }
    return $map;
}

try {
    $conn = function_exists('rlGetPdoConnection') ? rlGetPdoConnection() : getConnection();
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");
    artEnsureTablesAndSeed($conn);

    $viewer = artGetViewerInfo();
    $action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'list_public';
    $allowedReactions = array('fire', 'strong', 'clap', 'crown', 'heart', 'rocket', 'salute', 'trophy', 'medal', 'runner', 'bolt', 'party', 'laugh', 'pray');

    // 1. רשימת מאמרים ציבורית (לעמוד המאמרים ולעמוד הראשי)
    if ($action === 'list_public') {
        $clientToken = isset($_REQUEST['vtoken']) ? (string)$_REQUEST['vtoken'] : '';
        $myKey = artGetVisitorKey($viewer['runner_id'], $clientToken);
        $homeOnly = !empty($_REQUEST['home_only']);

        $sql = "SELECT * FROM tl_articles WHERE is_published = 1"
             . ($homeOnly ? " AND show_on_home = 1" : "")
             . " ORDER BY sort_order ASC, id DESC";
        $rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $ids = array();
        foreach ($rows as $r) $ids[] = (int)$r['id'];

        $reactionsMap = artLoadReactionsMap($conn, $ids, $myKey);
        $commentsMap  = $homeOnly ? array() : artLoadCommentsMap($conn, $ids);

        $articles = array();
        foreach ($rows as $r) {
            $aid = (int)$r['id'];
            $ts  = strtotime((string)$r['created_at']);
            $articles[] = array(
                'id'           => $aid,
                'slug'         => (string)$r['slug'],
                'title'        => artDecode4Byte((string)$r['title']),
                'excerpt'      => artDecode4Byte((string)$r['excerpt']),
                'body_content' => $homeOnly ? '' : artDecode4Byte((string)$r['body_content']),
                'category'     => (string)$r['category'],
                'badge_label'  => artDecode4Byte((string)$r['badge_label']),
                'author_name'  => artDecode4Byte((string)$r['author_name']),
                'author_role'  => artDecode4Byte((string)$r['author_role']),
                'author_photo' => (string)$r['author_photo'],
                'cover_image'  => (string)$r['cover_image'],
                'external_url' => (string)$r['external_url'],
                'read_minutes' => max(1, (int)$r['read_minutes']),
                'sort_order'   => (int)$r['sort_order'],
                'date_label'   => $ts ? date('d/m/Y', $ts) : '',
                'reactions'    => isset($reactionsMap[$aid]) ? $reactionsMap[$aid] : new stdClass(),
                'comments'     => isset($commentsMap[$aid]) ? $commentsMap[$aid] : array()
            );
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data'   => array(
                'viewer'   => array(
                    'is_logged_in' => ($viewer['runner_id'] > 0),
                    'is_admin'     => $viewer['is_admin'],
                    'member_name'  => $viewer['member_name']
                ),
                'articles' => $articles
            )
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. הוספה/הסרה של ריאקשן (פרגון) על מאמר
    if ($action === 'toggle_reaction') {
        $articleId   = isset($_POST['article_id']) ? (int)$_POST['article_id'] : 0;
        $reactionKey = isset($_POST['reaction_key']) ? trim((string)$_POST['reaction_key']) : '';
        $clientToken = isset($_POST['vtoken']) ? (string)$_POST['vtoken'] : '';

        if ($articleId <= 0 || !in_array($reactionKey, $allowedReactions, true)) {
            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'פרמטרים לא תקינים'), 'data' => null), JSON_UNESCAPED_UNICODE);
            exit;
        }

        $myKey = artGetVisitorKey($viewer['runner_id'], $clientToken);
        $stChk = $conn->prepare("SELECT id FROM tl_article_reactions WHERE article_id = :aid AND visitor_key = :vk AND reaction_key = :rk LIMIT 1");
        $stChk->execute(array(':aid' => $articleId, ':vk' => $myKey, ':rk' => $reactionKey));
        $existing = $stChk->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $conn->prepare("DELETE FROM tl_article_reactions WHERE id = :id")->execute(array(':id' => (int)$existing['id']));
        } else {
            $conn->prepare("
                INSERT IGNORE INTO tl_article_reactions (article_id, runner_id, visitor_key, reaction_key)
                VALUES (:aid, :rid, :vk, :rk)
            ")->execute(array(
                ':aid' => $articleId,
                ':rid' => (int)$viewer['runner_id'],
                ':vk'  => $myKey,
                ':rk'  => $reactionKey
            ));
        }

        $updatedMap = artLoadReactionsMap($conn, array($articleId), $myKey);
        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data'   => array(
                'article_id' => $articleId,
                'reactions'  => isset($updatedMap[$articleId]) ? $updatedMap[$articleId] : new stdClass()
            )
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. הוספת תגובה למאמר
    if ($action === 'add_comment') {
        $articleId = isset($_POST['article_id']) ? (int)$_POST['article_id'] : 0;
        $honeypot  = isset($_POST['website_url']) ? trim((string)$_POST['website_url']) : '';
        if ($honeypot !== '') {
            echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => null));
            exit;
        }

        $authorName = ($viewer['runner_id'] > 0 && $viewer['member_name'] !== '')
            ? $viewer['member_name']
            : trim((string)(isset($_POST['author_name']) ? $_POST['author_name'] : ''));
        $commentTxt = trim((string)(isset($_POST['comment_text']) ? $_POST['comment_text'] : ''));

        if ($articleId <= 0 || $authorName === '' || $commentTxt === '') {
            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'נא למלא שם ותוכן תגובה'), 'data' => null), JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (strlen($commentTxt) > 2500) {
            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'התגובה ארוכה מדי (עד 2,500 תווים)'), 'data' => null), JSON_UNESCAPED_UNICODE);
            exit;
        }
        $authorName = function_exists('mb_substr') ? mb_substr($authorName, 0, 70, 'UTF-8') : substr($authorName, 0, 70);

        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        $ipHash = substr(hash('sha256', 'cpr_cmt_' . $ip), 0, 32);

        // הגבלת הצפה לאורחים (תגובה אחת ל-15 שניות מאותו IP)
        if ($viewer['runner_id'] <= 0) {
            $stRate = $conn->prepare("SELECT COUNT(*) FROM tl_article_comments WHERE ip_hash = :iph AND created_at >= :since");
            $stRate->execute(array(':iph' => $ipHash, ':since' => date('Y-m-d H:i:s', time() - 15)));
            if ((int)$stRate->fetchColumn() > 0) {
                echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'נא להמתין מספר שניות לפני שליחת תגובה נוספת'), 'data' => null), JSON_UNESCAPED_UNICODE);
                exit;
            }
        }

        $now = date('Y-m-d H:i:s');
        $stIns = $conn->prepare("
            INSERT INTO tl_article_comments (article_id, runner_id, author_name, comment_text, ip_hash, created_at)
            VALUES (:aid, :rid, :an, :ct, :iph, :ca)
        ");
        $stIns->execute(array(
            ':aid' => $articleId,
            ':rid' => (int)$viewer['runner_id'],
            ':an'  => artEncode4Byte($authorName),
            ':ct'  => artEncode4Byte($commentTxt),
            ':iph' => $ipHash,
            ':ca'  => $now
        ));

        $commentsMap = artLoadCommentsMap($conn, array($articleId));
        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data'   => array(
                'article_id' => $articleId,
                'comments'   => isset($commentsMap[$articleId]) ? $commentsMap[$articleId] : array()
            )
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // --- מכאן והלאה: פעולות מנהל בלבד (Admin Only) ---
    if (!$viewer['is_admin']) {
        http_response_code(403);
        echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'הרשאת מנהל נדרשת לביצוע פעולה זו'), 'data' => null), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'admin_list') {
        $rows = $conn->query("SELECT * FROM tl_articles ORDER BY sort_order ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $ids = array();
        foreach ($rows as $r) $ids[] = (int)$r['id'];
        $commentsMap = artLoadCommentsMap($conn, $ids);
        $reactionsMap = artLoadReactionsMap($conn, $ids, '');

        $articles = array();
        foreach ($rows as $r) {
            $aid = (int)$r['id'];
            $reactTotal = 0;
            if (isset($reactionsMap[$aid])) {
                foreach ($reactionsMap[$aid] as $ri) $reactTotal += (int)$ri['count'];
            }
            $articles[] = array(
                'id'              => $aid,
                'slug'            => (string)$r['slug'],
                'title'           => artDecode4Byte((string)$r['title']),
                'excerpt'         => artDecode4Byte((string)$r['excerpt']),
                'body_content'    => artDecode4Byte((string)$r['body_content']),
                'category'        => (string)$r['category'],
                'badge_label'     => artDecode4Byte((string)$r['badge_label']),
                'author_name'     => artDecode4Byte((string)$r['author_name']),
                'author_role'     => artDecode4Byte((string)$r['author_role']),
                'author_photo'    => (string)$r['author_photo'],
                'cover_image'     => (string)$r['cover_image'],
                'external_url'    => (string)$r['external_url'],
                'read_minutes'    => (int)$r['read_minutes'],
                'sort_order'      => (int)$r['sort_order'],
                'is_published'    => (int)$r['is_published'],
                'show_on_home'    => (int)$r['show_on_home'],
                'created_at'      => (string)$r['created_at'],
                'reactions_total' => $reactTotal,
                'comments_count'  => isset($commentsMap[$aid]) ? count($commentsMap[$aid]) : 0,
                'comments'        => isset($commentsMap[$aid]) ? $commentsMap[$aid] : array()
            );
        }

        $runners = array();
        $stRun = $conn->query("SELECT member_name FROM tl_runners WHERE COALESCE(m_show_profile, 1) = 1 AND id <> 18600162 ORDER BY member_name ASC");
        while ($stRun && ($rr = $stRun->fetch(PDO::FETCH_ASSOC))) {
            $nm = trim((string)$rr['member_name']);
            if ($nm !== '') $runners[] = $nm;
        }

        echo json_encode(array(
            'status' => array('ecode' => 0, 'emessage' => ''),
            'data'   => array('articles' => $articles, 'runners' => $runners)
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_article') {
        $id          = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $title       = trim((string)(isset($_POST['title']) ? $_POST['title'] : ''));
        $excerpt     = trim((string)(isset($_POST['excerpt']) ? $_POST['excerpt'] : ''));
        $body        = trim((string)(isset($_POST['body_content']) ? $_POST['body_content'] : ''));
        $category    = isset($_POST['category']) ? trim((string)$_POST['category']) : 'members';
        $badgeLabel  = trim((string)(isset($_POST['badge_label']) ? $_POST['badge_label'] : ''));
        $authorName  = trim((string)(isset($_POST['author_name']) ? $_POST['author_name'] : 'מועדון רצי הבירה'));
        $authorRole  = trim((string)(isset($_POST['author_role']) ? $_POST['author_role'] : ''));
        $authorPhoto = artSanitizeImageField(isset($_POST['author_photo']) ? $_POST['author_photo'] : '', 220000);
        $coverImage  = artSanitizeImageField(isset($_POST['cover_image']) ? $_POST['cover_image'] : '', 450000);
        $externalUrl = trim((string)(isset($_POST['external_url']) ? $_POST['external_url'] : ''));
        $readMin     = isset($_POST['read_minutes']) ? max(1, min(60, (int)$_POST['read_minutes'])) : 4;
        $isPublished = !empty($_POST['is_published']) ? 1 : 0;
        $showOnHome  = !empty($_POST['show_on_home']) ? 1 : 0;

        if ($title === '') {
            echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'חובה להזין כותרת למאמר'), 'data' => null), JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!in_array($category, array('members', 'jerusalem', 'guides'), true)) {
            $category = 'members';
        }
        if ($badgeLabel === '') {
            $badgeMap = array(
                'members'   => '💜 מאמרי חברי הקבוצה',
                'jerusalem' => '⛰️ מסלולים בירושלים',
                'guides'    => '🎯 מדריך מקצועי'
            );
            $badgeLabel = $badgeMap[$category];
        }
        if ($excerpt === '' && $body !== '') {
            $plain = preg_replace('/[#*_\[\]\(\)=~`>•]+/u', ' ', $body);
            $plain = trim(preg_replace('/\s+/u', ' ', $plain));
            $excerpt = function_exists('mb_substr') ? (mb_substr($plain, 0, 175, 'UTF-8') . (mb_strlen($plain, 'UTF-8') > 175 ? '...' : '')) : substr($plain, 0, 175);
        }
        if ($externalUrl !== '' && !preg_match('#^(https?://|\./|\.\./|/)[^\s<>"\']+$#i', $externalUrl)) {
            $externalUrl = '';
        }

        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            $stUp = $conn->prepare("
                UPDATE tl_articles
                SET title = :title,
                    excerpt = :excerpt,
                    body_content = :body,
                    category = :cat,
                    badge_label = :badge,
                    author_name = :aname,
                    author_role = :arole,
                    author_photo = :aphoto,
                    cover_image = :cimg,
                    external_url = :ext,
                    read_minutes = :rm,
                    is_published = :pub,
                    show_on_home = :home,
                    updated_at = :ua
                WHERE id = :id
            ");
            $stUp->execute(array(
                ':title'   => artEncode4Byte($title),
                ':excerpt' => artEncode4Byte($excerpt),
                ':body'    => artEncode4Byte($body),
                ':cat'     => $category,
                ':badge'   => artEncode4Byte($badgeLabel),
                ':aname'   => artEncode4Byte($authorName !== '' ? $authorName : 'מועדון רצי הבירה'),
                ':arole'   => artEncode4Byte($authorRole),
                ':aphoto'  => $authorPhoto,
                ':cimg'    => $coverImage,
                ':ext'     => $externalUrl,
                ':rm'      => $readMin,
                ':pub'     => $isPublished,
                ':home'    => $showOnHome,
                ':ua'      => $now,
                ':id'      => $id
            ));
        } else {
            // מאמר חדש מקבל ברירת מחדל להיות ראשון בראש הרשימה!
            $minOrder = (int)$conn->query("SELECT COALESCE(MIN(sort_order), 20) FROM tl_articles")->fetchColumn();
            $newOrder = $minOrder - 10;
            $slug = artMakeSlug($title);

            $stIn = $conn->prepare("
                INSERT INTO tl_articles
                    (slug, title, excerpt, body_content, category, badge_label, author_name, author_role, author_photo, cover_image, external_url, read_minutes, sort_order, is_published, show_on_home, created_at, updated_at)
                VALUES
                    (:slug, :title, :excerpt, :body, :cat, :badge, :aname, :arole, :aphoto, :cimg, :ext, :rm, :so, :pub, :home, :ca, :ua)
            ");
            $stIn->execute(array(
                ':slug'    => $slug,
                ':title'   => artEncode4Byte($title),
                ':excerpt' => artEncode4Byte($excerpt),
                ':body'    => artEncode4Byte($body),
                ':cat'     => $category,
                ':badge'   => artEncode4Byte($badgeLabel),
                ':aname'   => artEncode4Byte($authorName !== '' ? $authorName : 'מועדון רצי הבירה'),
                ':arole'   => artEncode4Byte($authorRole),
                ':aphoto'  => $authorPhoto,
                ':cimg'    => $coverImage,
                ':ext'     => $externalUrl,
                ':rm'      => $readMin,
                ':so'      => $newOrder,
                ':pub'     => $isPublished,
                ':home'    => $showOnHome,
                ':ca'      => $now,
                ':ua'      => $now
            ));
            $id = (int)$conn->lastInsertId();
        }

        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('id' => $id)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reorder_articles') {
        $rawOrder = isset($_POST['ordered_ids']) ? (string)$_POST['ordered_ids'] : '';
        $parts = explode(',', $rawOrder);
        $pos = 10;
        $stOrd = $conn->prepare("UPDATE tl_articles SET sort_order = :so WHERE id = :id");
        foreach ($parts as $p) {
            $aid = (int)trim($p);
            if ($aid > 0) {
                $stOrd->execute(array(':so' => $pos, ':id' => $aid));
                $pos += 10;
            }
        }
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('saved' => true)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_article') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0) {
            $conn->prepare("DELETE FROM tl_articles WHERE id = :id")->execute(array(':id' => $id));
            $conn->prepare("DELETE FROM tl_article_reactions WHERE article_id = :id")->execute(array(':id' => $id));
            $conn->prepare("DELETE FROM tl_article_comments WHERE article_id = :id")->execute(array(':id' => $id));
        }
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('deleted' => $id)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_comment') {
        $cid = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
        if ($cid > 0) {
            $conn->prepare("DELETE FROM tl_article_comments WHERE id = :id")->execute(array(':id' => $cid));
        }
        echo json_encode(array('status' => array('ecode' => 0, 'emessage' => ''), 'data' => array('deleted' => $cid)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(array('status' => array('ecode' => 1, 'emessage' => 'פעולה לא מוכרת'), 'data' => null), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array(
        'status' => array('ecode' => 1, 'emessage' => 'שגיאת שרת: ' . $e->getMessage()),
        'data'   => null
    ), JSON_UNESCAPED_UNICODE);
}
