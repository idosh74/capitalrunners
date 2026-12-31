<?php
/**
 * הגדרות מחשבון תזונה וקלוריות לרצים + חיבור אופציונלי ל-Gemini API (למשתמשים מחוברים מהיומן בלבד)
 * נתיב בשרת: public_html/runlog/php/nutrition_config.php
 *
 * הוראות הפעלה לניתוח תמונת ארוחה ב-AI (מסלול חינמי ב-Google AI Studio):
 * 1. היכנס ל-https://aistudio.google.com/apikey והנפק API Key בחינם (ללא צורך בכרטיס אשראי במסלול Free Tier).
 * 2. הדבק את המפתח בשורה למטה בתוך RL_NUTRITION_GEMINI_API_KEY (או הגדר משתנה סביבה GEMINI_API_KEY).
 */

if (!defined('RL_NUTRITION_GEMINI_API_KEY')) {
    $envGeminiKey = getenv('GEMINI_API_KEY');
    define('RL_NUTRITION_GEMINI_API_KEY', $envGeminiKey !== false && trim($envGeminiKey) !== '' ? trim($envGeminiKey) : '');
}

// מודל מהיר וחסכוני שתומך בראייה ממוחשבת ובעברית (מתאים למכסה היומית הרחבה של ה-Free Tier)
if (!defined('RL_NUTRITION_GEMINI_MODEL')) {
    define('RL_NUTRITION_GEMINI_MODEL', 'gemini-2.5-flash-lite');
}

// מכסה יומית מקסימלית לכל מתאמן מחובר מהיומן (מתאפסת אוטומטית בחצות שעון ישראל)
if (!defined('RL_NUTRITION_DAILY_PHOTO_LIMIT')) {
    define('RL_NUTRITION_DAILY_PHOTO_LIMIT', 30);
}
