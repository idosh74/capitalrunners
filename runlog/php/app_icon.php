<?php
/**
 * מחולל אייקון אפליקציה מרובע (PNG) למסך הבית באייפון ובאנדרואיד מתוך לוגו הקבוצה (logo.jpeg)
 * נתיב בשרת: public_html/runlog/php/app_icon.php
 */
error_reporting(0);

$reqSize = isset($_GET['size']) ? (int)$_GET['size'] : 180;
$allowedSizes = array(120, 152, 167, 180, 192, 256, 512);
if (!in_array($reqSize, $allowedSizes, true)) {
    $reqSize = 180;
}

$isMaskable = !empty($_GET['maskable']);
$rootDir = dirname(dirname(__DIR__)); // public_html
$logoCandidates = array(
    $rootDir . '/logo.jpeg',
    $rootDir . '/logo.jpg',
    $rootDir . '/logo.png',
    dirname(__DIR__) . '/logo.jpeg'
);

$logoPath = '';
foreach ($logoCandidates as $cand) {
    if (is_file($cand) && is_readable($cand)) {
        $logoPath = $cand;
        break;
    }
}

$cacheDir = dirname(__DIR__) . '/icons_cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$logoMtime = ($logoPath !== '') ? (int)@filemtime($logoPath) : 0;
$cacheFile = $cacheDir . '/club_icon_' . $reqSize . ($isMaskable ? '_m' : '') . '_' . $logoMtime . '.png';

if (is_file($cacheFile) && filesize($cacheFile) > 200) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=2592000');
    readfile($cacheFile);
    exit;
}

if ($logoPath !== '' && function_exists('imagecreatetruecolor') && function_exists('imagecreatefromstring')) {
    $rawBytes = @file_get_contents($logoPath);
    $srcImg = ($rawBytes !== false) ? @imagecreatefromstring($rawBytes) : false;

    if ($srcImg !== false) {
        $srcW = imagesx($srcImg);
        $srcH = imagesy($srcImg);

        // חיתוך שוליים לבנים עודפים מסביב ללוגו (אם קיימים) כדי שהלוגו ייראה גדול, חד ובולט באייקון!
        $minX = 0; $minY = 0; $maxX = $srcW - 1; $maxY = $srcH - 1;
        if ($srcW > 20 && $srcH > 20 && $srcW <= 2400 && $srcH <= 2400) {
            $foundContent = false;
            $bMinX = $srcW; $bMinY = $srcH; $bMaxX = 0; $bMaxY = 0;
            $step = ($srcW > 600 || $srcH > 600) ? 2 : 1;
            for ($y = 0; $y < $srcH; $y += $step) {
                for ($x = 0; $x < $srcW; $x += $step) {
                    $rgb = imagecolorat($srcImg, $x, $y);
                    $alpha = ($rgb >> 24) & 0x7F;
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    if ($alpha < 120 && ($r < 245 || $g < 245 || $b < 245)) {
                        $foundContent = true;
                        if ($x < $bMinX) $bMinX = $x;
                        if ($y < $bMinY) $bMinY = $y;
                        if ($x > $bMaxX) $bMaxX = $x;
                        if ($y > $bMaxY) $bMaxY = $y;
                    }
                }
            }
            if ($foundContent && $bMaxX > $bMinX && $bMaxY > $bMinY) {
                $minX = max(0, $bMinX - 2);
                $minY = max(0, $bMinY - 2);
                $maxX = min($srcW - 1, $bMaxX + 2);
                $maxY = min($srcH - 1, $bMaxY + 2);
            }
        }

        $cropW = max(1, $maxX - $minX + 1);
        $cropH = max(1, $maxY - $minY + 1);

        $dst = imagecreatetruecolor($reqSize, $reqSize);
        imagealphablending($dst, true);
        imagesavealpha($dst, false);

        // רקע לבן נקי שמשתלב עם צבעי לוגו רצי הבירה
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $reqSize, $reqSize, $white);

        // שוליים בטוחים: 12% באייקון רגיל לאייפון/אנדרואיד, 18% ב-maskable כדי שלא ייחתך בעיגול של אנדרואיד
        $padRatio = $isMaskable ? 0.18 : 0.12;
        $avail = $reqSize * (1.0 - 2.0 * $padRatio);
        $scale = min($avail / $cropW, $avail / $cropH);

        $drawW = max(1, (int)round($cropW * $scale));
        $drawH = max(1, (int)round($cropH * $scale));
        $dstX  = (int)round(($reqSize - $drawW) / 2);
        $dstY  = (int)round(($reqSize - $drawH) / 2);

        imagecopyresampled($dst, $srcImg, $dstX, $dstY, $minX, $minY, $drawW, $drawH, $cropW, $cropH);

        ob_start();
        imagepng($dst, null, 6);
        $pngBytes = ob_get_clean();

        imagedestroy($srcImg);
        imagedestroy($dst);

        if (!empty($pngBytes)) {
            @file_put_contents($cacheFile, $pngBytes);

            // שמירה אוטומטית גם בשורש האתר (apple-touch-icon.png) עבור Safari באייפון/אייפד
            if ($reqSize === 180 && !$isMaskable) {
                $rootAppleIcon = $rootDir . '/apple-touch-icon.png';
                if (!is_file($rootAppleIcon) || @filemtime($rootAppleIcon) < $logoMtime) {
                    @file_put_contents($rootAppleIcon, $pngBytes);
                    @file_put_contents($rootDir . '/apple-touch-icon-precomposed.png', $pngBytes);
                }
            }

            header('Content-Type: image/png');
            header('Cache-Control: public, max-age=2592000');
            echo $pngBytes;
            exit;
        }
    }
}

// גיבוי במקרה שספריית GD אינה פעילה בשרת
if ($logoPath !== '') {
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=86400');
    readfile($logoPath);
    exit;
}

http_response_code(404);
