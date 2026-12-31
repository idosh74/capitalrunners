<?php
/**
 * הגדרות מחשבון תזונה וקלוריות לרצים + חיבור ל-Gemini API (למשתמשים מחוברים מהיומן בלבד)
 * נתיב בשרת: public_html/runlog/php/nutrition_config.php
 */

// טעינת המפתח הסודי מקובץ מקומי בשרת (nutrition_secret.php) שאינו נחשף ב-Git ציבורי, או ממשתנה סביבה
if (file_exists(__DIR__ . '/nutrition_secret.php')) {
    require_once __DIR__ . '/nutrition_secret.php';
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
