<?php
/**
 * הגדרות מחשבון תזונה וקלוריות לרצים + חיבור ל-Gemini API (למשתמשים מחוברים מהיומן בלבד)
 * נתיב בשרת: public_html/runlog/php/nutrition_config.php
 */

// חיפוש קובץ המפתח גם מחוץ ל-public_html (כדי ש-Git Deploy ב-Hostinger לעולם לא ימחק אותו!) וגם בתיקייה המקומית
$secretCandidates = array(
    dirname(__DIR__, 3) . '/nutrition_secret.php', // cp-runners.com/nutrition_secret.php (מחוץ ל-public_html - מומלץ!)
    dirname(__DIR__, 2) . '/nutrition_secret.php', // public_html/nutrition_secret.php
    __DIR__ . '/nutrition_secret.php'              // public_html/runlog/php/nutrition_secret.php
);
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    array_unshift($secretCandidates, dirname($_SERVER['DOCUMENT_ROOT']) . '/nutrition_secret.php');
}

foreach ($secretCandidates as $secretFile) {
    if (@is_file($secretFile) && @is_readable($secretFile)) {
        require_once $secretFile;
        if (defined('RL_NUTRITION_GEMINI_SECRET_KEY')) {
            break;
        }
    }
}

if (!defined('RL_NUTRITION_GEMINI_API_KEY')) {
    $resolvedKey = '';
    if (defined('RL_NUTRITION_GEMINI_SECRET_KEY') && trim((string)RL_NUTRITION_GEMINI_SECRET_KEY) !== '') {
        $resolvedKey = trim((string)RL_NUTRITION_GEMINI_SECRET_KEY);
    } else {
        $envGeminiKey = getenv('GEMINI_API_KEY');
        if ($envGeminiKey !== false && trim($envGeminiKey) !== '') {
            $resolvedKey = trim($envGeminiKey);
        }
    }
    define('RL_NUTRITION_GEMINI_API_KEY', $resolvedKey);
}

// המודל מהחשבון שלך ב-Google AI Studio (עם גיבוי אוטומטי בשרת אם נדרש)
if (!defined('RL_NUTRITION_GEMINI_MODEL')) {
    define('RL_NUTRITION_GEMINI_MODEL', 'gemini-4-hydrogen');
}

// מכסה יומית מקסימלית לכל מתאמן מחובר מהיומן (מתאפסת אוטומטית בחצות שעון ישראל)
if (!defined('RL_NUTRITION_DAILY_PHOTO_LIMIT')) {
    define('RL_NUTRITION_DAILY_PHOTO_LIMIT', 30);
}
