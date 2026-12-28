<?php
/**
 * הגדרות שליחת מייל מאומתת (Gmail SMTP) עבור איפוס סיסמה ב-RunLog
 * נתיב בשרת: runlog/php/smtp_config.php
 *
 * איך להפיק סיסמת אפליקציה (App Password) של 16 אותיות בחשבון capitalrunners8@gmail.com:
 * 1. היכנס לחשבון Google של capitalrunners8@gmail.com -> ניהול חשבון Google -> אבטחה (Security).
 * 2. ודא שאימות דו-שלבי (2-Step Verification) מופעל.
 * 3. חפש למעלה "סיסמאות לאפליקציות" (App passwords) או היכנס ל: https://myaccount.google.com/apppasswords
 * 4. צור סיסמה חדשה בשם "RunLog" והדבק את 16 האותיות בשדה RL_SMTP_PASS למטה.
 */
define('RL_SMTP_HOST', 'smtp.gmail.com');
define('RL_SMTP_PORT', 465);
define('RL_SMTP_USER', 'capitalrunners8@gmail.com');
define('RL_SMTP_PASS', 'PASTE_16_CHAR_GMAIL_APP_PASSWORD_HERE');
define('RL_SMTP_FROM', 'capitalrunners8@gmail.com');
