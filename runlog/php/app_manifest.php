<?php
/**
 * Web App Manifest דינמי עבור שמירת דפי יומן הריצות והאתר למסך הבית בנייד (אייפון ואנדרואיד)
 * נתיב בשרת: public_html/runlog/php/app_manifest.php
 */
error_reporting(0);
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=86400');

$allowedPages = array(
    'dashboard.php',
    'runlog.php',
    'feed.php',
    'training_plans.php',
    'upcoming_events.php',
    'refreshments.php',
    'shoes.php',
    'statistics.php',
    'pace_calculator.php',
    'nutrition.php',
    'results.php',
    'coach_radar.php',
    'user_settings.php'
);

$reqPage = isset($_GET['page']) ? basename(trim((string)$_GET['page'])) : 'dashboard.php';
$startUrl = in_array($reqPage, $allowedPages, true)
    ? ('/runlog/' . $reqPage)
    : '/runlog/dashboard.php';

$manifest = array(
    'name'             => 'מועדון רצי הבירה • יומן אימונים',
    'short_name'       => 'רצי הבירה',
    'description'      => 'מעקב אימונים, תוכניות אימון ויומן הקבוצה של מועדון רצי הבירה ירושלים',
    'lang'             => 'he',
    'dir'              => 'rtl',
    'start_url'        => $startUrl,
    'scope'            => '/',
    'display'          => 'standalone',
    'background_color' => '#ffffff',
    'theme_color'      => '#2e1065',
    'icons'            => array(
        array(
            'src'     => '/runlog/php/app_icon.php?size=180&v=1',
            'sizes'   => '180x180',
            'type'    => 'image/png',
            'purpose' => 'any'
        ),
        array(
            'src'     => '/runlog/php/app_icon.php?size=192&v=1',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'any'
        ),
        array(
            'src'     => '/runlog/php/app_icon.php?size=192&maskable=1&v=1',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'maskable'
        ),
        array(
            'src'     => '/runlog/php/app_icon.php?size=512&v=1',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'any'
        ),
        array(
            'src'     => '/runlog/php/app_icon.php?size=512&maskable=1&v=1',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'maskable'
        )
    )
);

echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
