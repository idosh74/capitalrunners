<?php
// קובץ הגדרות מסד נתונים מרכזי ומוגן
// מומלץ למקם עותק שלו מחוץ לתיקיית public_html (למשל ברמת הבית של האחסון: /home/<account>/runlog_db_secret.php)
// ואז למחוק את העותק מתוך תיקיית php/, או להגן על תיקיית php באמצעות חסימת גישה ישירה.

if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

return array(
    'host'    => 'localhost',
    'dbname'  => 'u574399506_tlog',
    'user'    => 'u574399506_tlog',
    'pass'    => 'REPLACE_WITH_NEW_DB_PASSWORD', // החלף בסיסמת ה-DB החדשה שיצרת בפאנל האחסון
    'charset' => 'utf8'
);
