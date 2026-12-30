<?php
/**
 * Capital Runners Jerusalem (cp-runners.com)
 * API לניהול גלריית אלבומים ואירועים + המרה אוטומטית של תמונות ל-WebP (כולל המרת hero/team1/race באתר)
 * נתיב בשרת: public_html/runlog/php/public_gallery_api.php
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

function galSendJson($ecode, $emessage, $data = array()) {
    echo json_encode(array(
        'status' => array('ecode' => (int)$ecode, 'emessage' => (string)$emessage),
        'data'   => $data
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function galGetPdo() {
    if (file_exists(__DIR__ . '/db_secure_connect.php')) {
        require_once __DIR__ . '/db_secure_connect.php';
    }
    if (function_exists('rlGetPdoConnection')) {
        return rlGetPdoConnection();
    }
    if (function_exists('getConnection')) {
        return getConnection();
    }
    if (file_exists(__DIR__ . '/utils.php')) {
        require_once __DIR__ . '/utils.php';
        if (function_exists('getConnection')) {
            return getConnection();
        }
    }
    throw new Exception('חיבור למסד הנתונים אינו זמין.');
}

function galEncode4Byte($str) {
    if (!is_string($str) || $str === '') return (string)$str;
    return preg_replace_callback('/[\xF0-\xF7][\x80-\xBF]{3}/', function ($m) {
        return '[[U8:' . bin2hex($m[0]) . ']]';
    }, $str);
}

function galDecode4Byte($str) {
    if (!is_string($str) || strpos($str, '[[U8:') === false) return (string)$str;
    return preg_replace_callback('/\[\[U8:([0-9a-fA-F]{8})\]\]/', function ($m) {
        $b = @hex2bin($m[1]);
        return ($b !== false) ? $b : '';
    }, $str);
}

function galGetAuth($pdo) {
    global $memberAuthentication;
    $runnerId = 0;
    $isAdmin = false;
    $memberName = '';

    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        if (method_exists($memberAuthentication, 'getMemberId')) {
            $runnerId = (int)$memberAuthentication->getMemberId();
        }
        if (method_exists($memberAuthentication, 'isAdmin')) {
            $isAdmin = ((int)$memberAuthentication->isAdmin() === 1);
        }
        if (method_exists($memberAuthentication, 'getMemberName')) {
            $memberName = (string)$memberAuthentication->getMemberName();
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
    if ($runnerId > 0 && !$isAdmin) {
        try {
            $st = $pdo->prepare("SELECT * FROM tl_runners WHERE id = :id LIMIT 1");
            $st->execute(array(':id' => $runnerId));
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                foreach (array('m_is_admin', 'is_admin', 'admin') as $ac) {
                    if (!empty($r[$ac])) $isAdmin = true;
                }
            }
        } catch (Throwable $e) {}
    }
    return array(
        'runner_id'   => $runnerId,
        'is_logged'   => ($runnerId > 0),
        'is_admin'    => $isAdmin,
        'member_name' => $memberName
    );
}

function galPublicRootDir() {
    // __DIR__ is public_html/runlog/php -> dirname(dirname(__DIR__)) is public_html
    return dirname(dirname(__DIR__));
}

function galEnsureSchemaAndSeed($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tl_gallery_albums (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(120) NOT NULL DEFAULT '',
        category_key VARCHAR(40) NOT NULL DEFAULT 'races',
        category_label VARCHAR(120) NOT NULL DEFAULT '',
        category_label_en VARCHAR(120) NOT NULL DEFAULT '',
        title VARCHAR(200) NOT NULL,
        title_en VARCHAR(200) NOT NULL DEFAULT '',
        event_date DATE NULL,
        date_display VARCHAR(80) NOT NULL DEFAULT '',
        description TEXT NULL,
        cover_photo_id INT NOT NULL DEFAULT 0,
        cover_path VARCHAR(255) NOT NULL DEFAULT '',
        cover_thumb_path VARCHAR(255) NOT NULL DEFAULT '',
        cover_w INT NOT NULL DEFAULT 1200,
        cover_h INT NOT NULL DEFAULT 800,
        sort_order INT NOT NULL DEFAULT 100,
        show_on_home TINYINT(1) NOT NULL DEFAULT 1,
        is_published TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pub_sort (is_published, sort_order, event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tl_gallery_photos (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        album_id INT NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        thumb_path VARCHAR(255) NOT NULL DEFAULT '',
        caption VARCHAR(255) NOT NULL DEFAULT '',
        width INT NOT NULL DEFAULT 1200,
        height INT NOT NULL DEFAULT 800,
        file_bytes INT NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 100,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_album_sort (album_id, sort_order, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tl_gallery_photo_blobs (
        photo_id INT NOT NULL PRIMARY KEY,
        full_blob MEDIUMBLOB NULL,
        thumb_blob MEDIUMBLOB NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    // Seed initial 3 albums from existing site photos if table is completely empty
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM tl_gallery_albums")->fetchColumn();
    if ($cnt === 0) {
        $pubRoot = galPublicRootDir();
        $heroPath = is_file($pubRoot . '/hero.webp') ? 'hero.webp' : 'hero.jpeg';
        $teamPath = is_file($pubRoot . '/team1.webp') ? 'team1.webp' : 'team1.jpeg';
        $racePath = is_file($pubRoot . '/race.webp') ? 'race.webp' : 'race.jpeg';

        $seeds = array(
            array(
                'slug' => 'club-squad-jerusalem',
                'cat_k' => 'community',
                'cat_he' => 'הקבוצה בירושלים',
                'cat_en' => 'CAPITAL RUNNERS',
                'title' => 'נבחרת רצי הבירה על קו הזינוק',
                'title_en' => 'Full Squad on the Starting Line',
                'edate' => '2026-11-01',
                'ddisp' => 'ירושלים 2026',
                'desc' => 'רגעים של נבחרת מועדון רצי הבירה בגופיות המרוץ הסגולות.',
                'img' => $heroPath, 'w' => 1600, 'h' => 900, 'ord' => 10,
                'cap' => 'נבחרת מועדון רצי הבירה בגופיות המרוץ הסגולות'
            ),
            array(
                'slug' => 'team-spirit-workouts',
                'cat_k' => 'workouts',
                'cat_he' => 'אימונים והווי',
                'cat_en' => 'COMMUNITY & WORKOUTS',
                'title' => 'ביחד אחרי עוד אימון מוצלח',
                'title_en' => 'Together After Another Strong Session',
                'edate' => '2026-12-01',
                'ddisp' => 'חורף 2026',
                'desc' => 'אימוני אצטדיון בגבעת רם, ריצות שישי בהרי ירושלים וקפה משותף בסיום.',
                'img' => $teamPath, 'w' => 1200, 'h' => 900, 'ord' => 20,
                'cap' => 'חברי המועדון במדי החורף הסגולים-ורודים לאחר אימון קבוצתי'
            ),
            array(
                'slug' => 'amsterdam-marathon-2026',
                'cat_k' => 'world_marathons',
                'cat_he' => 'מרתונים בעולם',
                'cat_en' => 'MARATHONS ABROAD',
                'title' => 'מרתון אמסטרדם 2026',
                'title_en' => 'Amsterdam Marathon 2026',
                'edate' => '2026-10-18',
                'ddisp' => 'אוקטובר 2026',
                'desc' => 'משלחת מועדון רצי הבירה במרתון אמסטרדם.',
                'img' => $racePath, 'w' => 900, 'h' => 1200, 'ord' => 30,
                'cap' => 'רצי הבירה שועטים קדימה במרתון אמסטרדם בגופיות המועדון'
            )
        );

        $insAlb = $pdo->prepare("INSERT INTO tl_gallery_albums
            (slug, category_key, category_label, category_label_en, title, title_en, event_date, date_display, description, cover_path, cover_thumb_path, cover_w, cover_h, sort_order, show_on_home, is_published)
            VALUES (:sl, :ck, :cl, :cle, :ti, :tie, :ed, :dd, :ds, :cp, :ctp, :cw, :ch, :so, 1, 1)");
        $insPh = $pdo->prepare("INSERT INTO tl_gallery_photos
            (album_id, file_path, thumb_path, caption, width, height, sort_order)
            VALUES (:aid, :fp, :tp, :cap, :w, :h, 10)");
        $updCov = $pdo->prepare("UPDATE tl_gallery_albums SET cover_photo_id = :pid WHERE id = :aid");

        foreach ($seeds as $s) {
            $insAlb->execute(array(
                ':sl' => $s['slug'], ':ck' => $s['cat_k'], ':cl' => $s['cat_he'], ':cle' => $s['cat_en'],
                ':ti' => $s['title'], ':tie' => $s['title_en'], ':ed' => $s['edate'], ':dd' => $s['ddisp'],
                ':ds' => $s['desc'], ':cp' => $s['img'], ':ctp' => $s['img'],
                ':cw' => $s['w'], ':ch' => $s['h'], ':so' => $s['ord']
            ));
            $aid = (int)$pdo->lastInsertId();
            $insPh->execute(array(
                ':aid' => $aid, ':fp' => $s['img'], ':tp' => $s['img'],
                ':cap' => $s['cap'], ':w' => $s['w'], ':h' => $s['h']
            ));
            $pid = (int)$pdo->lastInsertId();
            $updCov->execute(array(':pid' => $pid, ':aid' => $aid));
        }
    }
}

/**
 * Loads an image resource from path (JPEG/PNG/WebP/GIF) and fixes EXIF orientation if JPEG.
 */
function galLoadImageResource($srcFile) {
    $info = @getimagesize($srcFile);
    if (!$info || empty($info[2])) return null;
    $type = $info[2];
    $im = null;
    if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $im = @imagecreatefromjpeg($srcFile);
        if ($im && function_exists('exif_read_data')) {
            $exif = @exif_read_data($srcFile);
            if (!empty($exif['Orientation'])) {
                $ort = (int)$exif['Orientation'];
                if ($ort === 3) $im = imagerotate($im, 180, 0);
                elseif ($ort === 6) $im = imagerotate($im, -90, 0);
                elseif ($ort === 8) $im = imagerotate($im, 90, 0);
            }
        }
    } elseif ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $im = @imagecreatefrompng($srcFile);
        if ($im) {
            @imagepalettetotruecolor($im);
            @imagealphablending($im, true);
            @imagesavealpha($im, true);
        }
    } elseif (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
        $im = @imagecreatefromwebp($srcFile);
    } elseif ($type === IMAGETYPE_GIF && function_exists('imagecreatefromgif')) {
        $im = @imagecreatefromgif($srcFile);
    }
    return $im;
}

/**
 * Resizes (preserving aspect ratio, never upscaling) and saves as WebP (or high-efficiency JPEG fallback if GD lacks WebP).
 */
function galSaveResizedWebp($srcIm, $destBaseNoExt, $maxDim, $quality = 82) {
    $sw = imagesx($srcIm);
    $sh = imagesy($srcIm);
    if ($sw <= 0 || $sh <= 0) return null;

    $scale = 1.0;
    if ($sw > $maxDim || $sh > $maxDim) {
        $scale = min($maxDim / $sw, $maxDim / $sh);
    }
    $dw = max(1, (int)round($sw * $scale));
    $dh = max(1, (int)round($sh * $scale));

    $dst = imagecreatetruecolor($dw, $dh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $trans = imagecolorallocatealpha($dst, 255, 255, 255, 127);
    imagefilledrectangle($dst, 0, 0, $dw, $dh, $trans);
    imagecopyresampled($dst, $srcIm, 0, 0, 0, 0, $dw, $dh, $sw, $sh);

    $canWebp = function_exists('imagewebp');
    $ext = $canWebp ? '.webp' : '.jpg';
    $outPath = $destBaseNoExt . $ext;
    $ok = false;
    if ($canWebp) {
        $ok = @imagewebp($dst, $outPath, $quality);
    }
    if (!$ok) {
        $ext = '.jpg';
        $outPath = $destBaseNoExt . '.jpg';
        $ok = @imagejpeg($dst, $outPath, $quality);
    }
    imagedestroy($dst);
    if (!$ok || !is_file($outPath) || (int)@filesize($outPath) <= 128) return null;
    @chmod($outPath, 0644);
    return array(
        'abs_path' => $outPath,
        'ext'      => $ext,
        'width'    => $dw,
        'height'   => $dh,
        'bytes'    => (int)@filesize($outPath)
    );
}


function galVaultRootDir() {
    // Outside public_html so Hostinger Git Deploy (git clean -fdx) never touches it
    return dirname(galPublicRootDir()) . '/cpr_gallery_vault';
}

function galBackupPhotoToVaultAndDb($pdo, $photoId, $fullRel, $thumbRel, $pubRoot) {
    $photoId = (int)$photoId;
    $fp = ltrim(trim((string)$fullRel), './');
    $tp = ltrim(trim((string)$thumbRel), './');
    $fAbs = ($fp !== '') ? ($pubRoot . '/' . $fp) : '';
    $tAbs = ($tp !== '') ? ($pubRoot . '/' . $tp) : '';

    // Layer 1: Outside-public_html filesystem vault
    $vaultRoot = galVaultRootDir();
    if ($fAbs !== '' && is_file($fAbs) && strpos($fp, 'uploads/gallery/') === 0) {
        $vf = $vaultRoot . '/' . $fp;
        @mkdir(dirname($vf), 0755, true);
        if (is_dir(dirname($vf))) {
            @copy($fAbs, $vf);
            @chmod($vf, 0644);
        }
    }
    if ($tAbs !== '' && $tAbs !== $fAbs && is_file($tAbs) && strpos($tp, 'uploads/gallery/') === 0) {
        $vt = $vaultRoot . '/' . $tp;
        @mkdir(dirname($vt), 0755, true);
        if (is_dir(dirname($vt))) {
            @copy($tAbs, $vt);
            @chmod($vt, 0644);
        }
    }

    // Layer 2: MySQL MEDIUMBLOB backup (immune even if open_basedir restricts outside public_html)
    if ($pdo && $photoId > 0) {
        try {
            $fBin = ($fAbs !== '' && is_file($fAbs) && (int)@filesize($fAbs) <= 4500000) ? @file_get_contents($fAbs) : null;
            $tBin = ($tAbs !== '' && $tAbs !== $fAbs && is_file($tAbs) && (int)@filesize($tAbs) <= 2000000) ? @file_get_contents($tAbs) : null;
            if ($fBin || $tBin) {
                $stB = $pdo->prepare("REPLACE INTO tl_gallery_photo_blobs (photo_id, full_blob, thumb_blob) VALUES (:pid, :fb, :tb)");
                $stB->execute(array(':pid' => $photoId, ':fb' => $fBin, ':tb' => $tBin));
            }
        } catch (Throwable $e) {}
    }
}

function galPurgePhotoFromVaultAndDb($pdo, $photoId, $fullRel, $thumbRel) {
    $vaultRoot = galVaultRootDir();
    foreach (array($fullRel, $thumbRel) as $rel) {
        $rel = ltrim(trim((string)$rel), './');
        if ($rel !== '' && strpos($rel, 'uploads/gallery/') === 0) {
            $vAbs = $vaultRoot . '/' . $rel;
            if (is_file($vAbs)) @unlink($vAbs);
        }
    }
    if ($pdo && (int)$photoId > 0) {
        try {
            $pdo->prepare("DELETE FROM tl_gallery_photo_blobs WHERE photo_id = :pid")->execute(array(':pid' => (int)$photoId));
        } catch (Throwable $e) {}
    }
}

function galResolveAndHealPhotoPaths($pubRoot, $filePath, $thumbPath, $pdo = null, $photoId = 0) {
    $fp = ltrim(trim((string)$filePath), './');
    $tp = ltrim(trim((string)$thumbPath), './');
    if ($tp === '') $tp = $fp;
    if ($fp === '') $fp = $tp;

    $fAbs = ($fp !== '' && strpos($fp, 'http') !== 0) ? ($pubRoot . '/' . $fp) : '';
    $tAbs = ($tp !== '' && strpos($tp, 'http') !== 0) ? ($pubRoot . '/' . $tp) : '';

    $fOk = (strpos($fp, 'http') === 0) || ($fAbs !== '' && is_file($fAbs) && (int)@filesize($fAbs) > 128);
    $tOk = (strpos($tp, 'http') === 0) || ($tAbs !== '' && is_file($tAbs) && (int)@filesize($tAbs) > 128);

    // Auto-restore from Layer 1 (cpr_gallery_vault outside public_html) if Git Deploy wiped public_html/uploads!
    if ((!$fOk || !$tOk) && (strpos($fp, 'uploads/gallery/') === 0 || strpos($tp, 'uploads/gallery/') === 0)) {
        $vaultRoot = galVaultRootDir();
        if (!$fOk && $fAbs !== '') {
            $vf = $vaultRoot . '/' . $fp;
            if (is_file($vf) && (int)@filesize($vf) > 128) {
                @mkdir(dirname($fAbs), 0755, true);
                if (@copy($vf, $fAbs)) {
                    @chmod($fAbs, 0644);
                    $fOk = true;
                }
            }
        }
        if (!$tOk && $tAbs !== '') {
            $vt = $vaultRoot . '/' . $tp;
            if (is_file($vt) && (int)@filesize($vt) > 128) {
                @mkdir(dirname($tAbs), 0755, true);
                if (@copy($vt, $tAbs)) {
                    @chmod($tAbs, 0644);
                    $tOk = true;
                }
            }
        }
    }

    // Auto-restore from Layer 2 (MySQL tl_gallery_photo_blobs) if still missing on disk!
    if ((!$fOk || !$tOk) && $pdo && (int)$photoId > 0) {
        try {
            $stB = $pdo->prepare("SELECT full_blob, thumb_blob FROM tl_gallery_photo_blobs WHERE photo_id = :pid LIMIT 1");
            $stB->execute(array(':pid' => (int)$photoId));
            $bRow = $stB->fetch(PDO::FETCH_ASSOC);
            if ($bRow) {
                if (!$fOk && $fAbs !== '' && !empty($bRow['full_blob']) && strlen($bRow['full_blob']) > 128) {
                    @mkdir(dirname($fAbs), 0755, true);
                    if (@file_put_contents($fAbs, $bRow['full_blob']) > 128) {
                        @chmod($fAbs, 0644);
                        $fOk = true;
                    }
                }
                if (!$tOk && $tAbs !== '') {
                    $binToUse = (!empty($bRow['thumb_blob']) && strlen($bRow['thumb_blob']) > 128)
                        ? $bRow['thumb_blob']
                        : ((!empty($bRow['full_blob']) && strlen($bRow['full_blob']) > 128) ? $bRow['full_blob'] : null);
                    if ($binToUse) {
                        @mkdir(dirname($tAbs), 0755, true);
                        if (@file_put_contents($tAbs, $binToUse) > 128) {
                            @chmod($tAbs, 0644);
                            $tOk = true;
                        }
                    }
                }
            }
        } catch (Throwable $e) {}
    }

    if ($fAbs !== '' && is_file($fAbs)) {
        @chmod(dirname($fAbs), 0755);
        @chmod($fAbs, 0644);
    }
    if ($tAbs !== '' && $tAbs !== $fAbs && is_file($tAbs)) {
        @chmod(dirname($tAbs), 0755);
        @chmod($tAbs, 0644);
    }

    if (!$fOk && $tOk) {
        $fp = $tp;
        $fOk = true;
    } elseif (!$tOk && $fOk) {
        $tp = $fp;
        $tOk = true;
    }

    return array(
        'file_path'  => $fp,
        'thumb_path' => $tp,
        'exists'     => ($fOk || $tOk)
    );
}

function galRefreshAlbumCover($pdo, $albumId) {
    $albumId = (int)$albumId;
    $st = $pdo->prepare("SELECT cover_photo_id FROM tl_gallery_albums WHERE id = :id LIMIT 1");
    $st->execute(array(':id' => $albumId));
    $alb = $st->fetch(PDO::FETCH_ASSOC);
    if (!$alb) return;

    $pubRoot = galPublicRootDir();
    $covId = (int)$alb['cover_photo_id'];
    $spAll = $pdo->prepare("SELECT * FROM tl_gallery_photos WHERE album_id = :aid ORDER BY sort_order ASC, id ASC");
    $spAll->execute(array(':aid' => $albumId));
    $allPhotos = $spAll->fetchAll(PDO::FETCH_ASSOC);

    $chosen = null;
    $fallbackAny = null;
    foreach ($allPhotos as $cand) {
        if (!$fallbackAny) $fallbackAny = $cand;
        $healed = galResolveAndHealPhotoPaths($pubRoot, $cand['file_path'], $cand['thumb_path'], $pdo, (int)$cand['id']);
        if ($healed['exists']) {
            $cand['file_path'] = $healed['file_path'];
            $cand['thumb_path'] = $healed['thumb_path'];
            if ((int)$cand['id'] === $covId) {
                $chosen = $cand;
                break;
            }
            if (!$chosen) $chosen = $cand;
        }
    }
    if (!$chosen) $chosen = $fallbackAny;

    if ($chosen) {
        $up = $pdo->prepare("UPDATE tl_gallery_albums
            SET cover_photo_id = :pid, cover_path = :cp, cover_thumb_path = :ctp, cover_w = :cw, cover_h = :ch
            WHERE id = :aid");
        $up->execute(array(
            ':pid' => (int)$chosen['id'],
            ':cp'  => $chosen['file_path'],
            ':ctp' => ($chosen['thumb_path'] !== '' ? $chosen['thumb_path'] : $chosen['file_path']),
            ':cw'  => (int)$chosen['width'],
            ':ch'  => (int)$chosen['height'],
            ':aid' => $albumId
        ));
    }
}

function galSlugify($text) {
    $s = trim(mb_strtolower((string)$text, 'UTF-8'));
    $s = preg_replace('/[^a-z0-9\p{Hebrew}]+/u', '-', $s);
    $s = trim($s, '-');
    if ($s === '') $s = 'album-' . date('YmdHis');
    return mb_substr($s, 0, 100, 'UTF-8');
}

function galDefaultCategoryLabels($catKey) {
    $map = array(
        'world_marathons' => array('he' => 'מרתונים בעולם', 'en' => 'MARATHONS ABROAD'),
        'races'           => array('he' => 'תחרויות בישראל', 'en' => 'RACES IN ISRAEL'),
        'workouts'        => array('he' => 'אימונים בירושלים', 'en' => 'JERUSALEM WORKOUTS'),
        'community'       => array('he' => 'הווי וקהילה', 'en' => 'CLUB COMMUNITY')
    );
    return isset($map[$catKey]) ? $map[$catKey] : array('he' => 'אירועי המועדון', 'en' => 'CLUB EVENTS');
}


function galAutoEnsureCoreWebpOnce($pdo) {
    if (!function_exists('imagewebp')) return;
    $pubRoot = galPublicRootDir();
    if (is_file($pubRoot . '/hero.webp') && is_file($pubRoot . '/team1.webp') && is_file($pubRoot . '/race.webp')) {
        return;
    }
    $targets = array(
        array('src' => 'hero.jpeg',  'base' => 'hero',  'max' => 1600, 'q' => 82),
        array('src' => 'team1.jpeg', 'base' => 'team1', 'max' => 1200, 'q' => 82),
        array('src' => 'race.jpeg',  'base' => 'race',  'max' => 1200, 'q' => 82),
        array('src' => 'logo.jpeg',  'base' => 'logo',  'max' => 480,  'q' => 86)
    );
    foreach ($targets as $t) {
        $srcAbs = $pubRoot . '/' . $t['src'];
        $dstWebp = $pubRoot . '/' . $t['base'] . '.webp';
        if (!is_file($dstWebp) && is_file($srcAbs)) {
            $im = galLoadImageResource($srcAbs);
            if ($im) {
                $saved = galSaveResizedWebp($im, $pubRoot . '/' . $t['base'], $t['max'], $t['q']);
                imagedestroy($im);
                if ($saved && $saved['ext'] === '.webp') {
                    $oldRel = $t['src'];
                    $newRel = $t['base'] . '.webp';
                    try {
                        $pdo->prepare("UPDATE tl_gallery_albums SET cover_path = :n WHERE cover_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
                        $pdo->prepare("UPDATE tl_gallery_albums SET cover_thumb_path = :n WHERE cover_thumb_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
                        $pdo->prepare("UPDATE tl_gallery_photos SET file_path = :n WHERE file_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
                        $pdo->prepare("UPDATE tl_gallery_photos SET thumb_path = :n WHERE thumb_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
                    } catch (Throwable $e) {}
                }
            }
        }
    }
}

try {
    $pdo = galGetPdo();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8");
    galEnsureSchemaAndSeed($pdo);
    galAutoEnsureCoreWebpOnce($pdo);
    $auth = galGetAuth($pdo);
} catch (Throwable $e) {
    galSendJson(500, 'שגיאת חיבור למסד הנתונים: ' . $e->getMessage());
}

$action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : 'list_public';

// ============================================================================
// PUBLIC ENDPOINTS
// ============================================================================
if ($action === 'list_public') {
    $pubRoot = galPublicRootDir();
    @chmod($pubRoot . '/uploads', 0755);
    @chmod($pubRoot . '/uploads/gallery', 0755);

    $includePhotos = !empty($_GET['include_photos']);
    $st = $pdo->query("
        SELECT a.*,
               (SELECT COUNT(*) FROM tl_gallery_photos p WHERE p.album_id = a.id) AS photo_count
        FROM tl_gallery_albums a
        WHERE a.is_published = 1
        ORDER BY a.sort_order ASC, COALESCE(a.event_date, '2000-01-01') DESC, a.id DESC
    ");
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    $photosByAlbum = array();
    $sp = $pdo->query("SELECT * FROM tl_gallery_photos ORDER BY album_id ASC, sort_order ASC, id ASC");
    foreach ($sp->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $aid = (int)$pr['album_id'];
        $healed = galResolveAndHealPhotoPaths($pubRoot, $pr['file_path'], $pr['thumb_path'], $pdo, (int)$pr['id']);
        if (!$healed['exists']) {
            continue;
        }
        if (!isset($photosByAlbum[$aid])) $photosByAlbum[$aid] = array();
        $photosByAlbum[$aid][] = array(
            'id'         => (int)$pr['id'],
            'file_path'  => $healed['file_path'],
            'thumb_path' => $healed['thumb_path'],
            'caption'    => galDecode4Byte($pr['caption']),
            'width'      => (int)$pr['width'],
            'height'     => (int)$pr['height']
        );
    }

    $defaultFallbackImg = is_file($pubRoot . '/hero.webp') ? 'hero.webp' : 'hero.jpeg';
    $albums = array();
    foreach ($rows as $r) {
        $aid = (int)$r['id'];
        $validPhotos = isset($photosByAlbum[$aid]) ? $photosByAlbum[$aid] : array();
        $covHeal = galResolveAndHealPhotoPaths($pubRoot, $r['cover_path'], $r['cover_thumb_path'], $pdo, (int)$r['cover_photo_id']);
        if ($covHeal['exists']) {
            $cPath = $covHeal['file_path'];
            $ctPath = $covHeal['thumb_path'];
        } elseif (!empty($validPhotos)) {
            $cPath = $validPhotos[0]['file_path'];
            $ctPath = $validPhotos[0]['thumb_path'];
        } else {
            $cPath = $defaultFallbackImg;
            $ctPath = $defaultFallbackImg;
        }

        $item = array(
            'id'                => $aid,
            'slug'              => $r['slug'],
            'category_key'      => $r['category_key'],
            'category_label'    => galDecode4Byte($r['category_label']),
            'category_label_en' => galDecode4Byte($r['category_label_en']),
            'title'             => galDecode4Byte($r['title']),
            'title_en'          => galDecode4Byte($r['title_en']),
            'event_date'        => (string)$r['event_date'],
            'date_display'      => galDecode4Byte($r['date_display']),
            'description'       => galDecode4Byte($r['description']),
            'cover_photo_id'    => (int)$r['cover_photo_id'],
            'cover_path'        => $cPath,
            'cover_thumb_path'  => $ctPath,
            'cover_w'           => max(400, (int)$r['cover_w']),
            'cover_h'           => max(300, (int)$r['cover_h']),
            'photo_count'       => (!empty($validPhotos) ? count($validPhotos) : (int)$r['photo_count']),
            'show_on_home'      => ((int)$r['show_on_home'] === 1)
        );
        if ($includePhotos) {
            $item['photos'] = $validPhotos;
        }
        $albums[] = $item;
    }

    $pubRoot = galPublicRootDir();
    $coreWebp = array(
        'hero'  => is_file($pubRoot . '/hero.webp'),
        'team1' => is_file($pubRoot . '/team1.webp'),
        'race'  => is_file($pubRoot . '/race.webp'),
        'logo'  => is_file($pubRoot . '/logo.webp')
    );

    galSendJson(0, 'OK', array(
        'viewer'    => array('is_admin' => $auth['is_admin'], 'is_logged' => $auth['is_logged']),
        'core_webp' => $coreWebp,
        'albums'    => $albums
    ));
}

if ($action === 'get_album') {
    $aid = isset($_GET['album_id']) ? (int)$_GET['album_id'] : 0;
    $slug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
    if ($aid > 0) {
        $st = $pdo->prepare("SELECT * FROM tl_gallery_albums WHERE id = :id AND (is_published = 1 OR :adm = 1) LIMIT 1");
        $st->execute(array(':id' => $aid, ':adm' => ($auth['is_admin'] ? 1 : 0)));
    } else {
        $st = $pdo->prepare("SELECT * FROM tl_gallery_albums WHERE slug = :sl AND (is_published = 1 OR :adm = 1) LIMIT 1");
        $st->execute(array(':sl' => $slug, ':adm' => ($auth['is_admin'] ? 1 : 0)));
    }
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (!$r) galSendJson(404, 'האלבום לא נמצא.');

    $aid = (int)$r['id'];
    $sp = $pdo->prepare("SELECT * FROM tl_gallery_photos WHERE album_id = :aid ORDER BY sort_order ASC, id ASC");
    $sp->execute(array(':aid' => $aid));
    $photos = array();
    $pubRoot = galPublicRootDir();
    foreach ($sp->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $healed = galResolveAndHealPhotoPaths($pubRoot, $pr['file_path'], $pr['thumb_path'], $pdo, (int)$pr['id']);
        $photos[] = array(
            'id'              => (int)$pr['id'],
            'file_path'       => $healed['file_path'],
            'thumb_path'      => $healed['thumb_path'],
            'missing_on_disk' => (!$healed['exists']),
            'caption'         => galDecode4Byte($pr['caption']),
            'width'           => (int)$pr['width'],
            'height'          => (int)$pr['height'],
            'file_bytes'      => (int)$pr['file_bytes'],
            'sort_order'      => (int)$pr['sort_order']
        );
    }

    galSendJson(0, 'OK', array(
        'album' => array(
            'id'                => $aid,
            'slug'              => $r['slug'],
            'category_key'      => $r['category_key'],
            'category_label'    => galDecode4Byte($r['category_label']),
            'category_label_en' => galDecode4Byte($r['category_label_en']),
            'title'             => galDecode4Byte($r['title']),
            'title_en'          => galDecode4Byte($r['title_en']),
            'event_date'        => (string)$r['event_date'],
            'date_display'      => galDecode4Byte($r['date_display']),
            'description'       => galDecode4Byte($r['description']),
            'cover_photo_id'    => (int)$r['cover_photo_id'],
            'cover_path'        => $r['cover_path'],
            'cover_thumb_path'  => $r['cover_thumb_path'],
            'sort_order'        => (int)$r['sort_order'],
            'show_on_home'      => ((int)$r['show_on_home'] === 1),
            'is_published'      => ((int)$r['is_published'] === 1),
            'photos'            => $photos
        )
    ));
}

// ============================================================================
// ADMIN-ONLY ENDPOINTS
// ============================================================================
if (!$auth['is_admin']) {
    galSendJson(403, 'גישה למנהלי מערכת בלבד.');
}

if ($action === 'list_admin') {
    $st = $pdo->query("
        SELECT a.*,
               (SELECT COUNT(*) FROM tl_gallery_photos p WHERE p.album_id = a.id) AS photo_count
        FROM tl_gallery_albums a
        ORDER BY a.sort_order ASC, COALESCE(a.event_date, '2000-01-01') DESC, a.id DESC
    ");
    $albums = array();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $albums[] = array(
            'id'                => (int)$r['id'],
            'slug'              => $r['slug'],
            'category_key'      => $r['category_key'],
            'category_label'    => galDecode4Byte($r['category_label']),
            'category_label_en' => galDecode4Byte($r['category_label_en']),
            'title'             => galDecode4Byte($r['title']),
            'title_en'          => galDecode4Byte($r['title_en']),
            'event_date'        => (string)$r['event_date'],
            'date_display'      => galDecode4Byte($r['date_display']),
            'description'       => galDecode4Byte($r['description']),
            'cover_photo_id'    => (int)$r['cover_photo_id'],
            'cover_path'        => $r['cover_path'],
            'cover_thumb_path'  => ($r['cover_thumb_path'] !== '' ? $r['cover_thumb_path'] : $r['cover_path']),
            'photo_count'       => (int)$r['photo_count'],
            'sort_order'        => (int)$r['sort_order'],
            'show_on_home'      => ((int)$r['show_on_home'] === 1),
            'is_published'      => ((int)$r['is_published'] === 1)
        );
    }

    $pubRoot = galPublicRootDir();
    $coreStatus = array();
    foreach (array('hero.jpeg' => 'hero.webp', 'team1.jpeg' => 'team1.webp', 'race.jpeg' => 'race.webp', 'logo.jpeg' => 'logo.webp') as $jpg => $webp) {
        $coreStatus[] = array(
            'jpeg'       => $jpg,
            'jpeg_bytes' => is_file($pubRoot . '/' . $jpg) ? (int)@filesize($pubRoot . '/' . $jpg) : 0,
            'webp'       => $webp,
            'webp_ready' => is_file($pubRoot . '/' . $webp),
            'webp_bytes' => is_file($pubRoot . '/' . $webp) ? (int)@filesize($pubRoot . '/' . $webp) : 0
        );
    }

    galSendJson(0, 'OK', array(
        'gd_webp_supported' => function_exists('imagewebp'),
        'core_images'       => $coreStatus,
        'albums'            => $albums
    ));
}

if ($action === 'optimize_core_images') {
    $pubRoot = galPublicRootDir();
    $targets = array(
        array('src' => 'hero.jpeg',  'base' => 'hero',  'max' => 1600, 'q' => 82),
        array('src' => 'team1.jpeg', 'base' => 'team1', 'max' => 1200, 'q' => 82),
        array('src' => 'race.jpeg',  'base' => 'race',  'max' => 1200, 'q' => 82),
        array('src' => 'logo.jpeg',  'base' => 'logo',  'max' => 480,  'q' => 86)
    );
    $results = array();
    foreach ($targets as $t) {
        $srcAbs = $pubRoot . '/' . $t['src'];
        if (!is_file($srcAbs)) {
            $results[] = array('file' => $t['src'], 'ok' => false, 'msg' => 'קובץ מקור לא נמצא');
            continue;
        }
        $origBytes = (int)@filesize($srcAbs);
        $im = galLoadImageResource($srcAbs);
        if (!$im) {
            $results[] = array('file' => $t['src'], 'ok' => false, 'msg' => 'לא ניתן לקרוא תמונה');
            continue;
        }
        $saved = galSaveResizedWebp($im, $pubRoot . '/' . $t['base'], $t['max'], $t['q']);
        imagedestroy($im);
        if ($saved && $saved['ext'] === '.webp') {
            // Update seeded gallery paths if they pointed to .jpeg
            $oldRel = $t['src'];
            $newRel = $t['base'] . '.webp';
            $pdo->prepare("UPDATE tl_gallery_albums SET cover_path = :n WHERE cover_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
            $pdo->prepare("UPDATE tl_gallery_albums SET cover_thumb_path = :n WHERE cover_thumb_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
            $pdo->prepare("UPDATE tl_gallery_photos SET file_path = :n WHERE file_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));
            $pdo->prepare("UPDATE tl_gallery_photos SET thumb_path = :n WHERE thumb_path = :o")->execute(array(':n' => $newRel, ':o' => $oldRel));

            $results[] = array(
                'file'       => $t['src'],
                'webp'       => $newRel,
                'ok'         => true,
                'orig_kb'    => round($origBytes / 1024, 1),
                'webp_kb'    => round($saved['bytes'] / 1024, 1),
                'saved_pct'  => ($origBytes > 0 ? round((1 - ($saved['bytes'] / $origBytes)) * 100) : 0)
            );
        } else {
            $results[] = array('file' => $t['src'], 'ok' => false, 'msg' => 'שרת ה-PHP אינו תומך ב-imagewebp');
        }
    }
    galSendJson(0, 'המרת תמונות הליבה הסתיימה', array('results' => $results));
}

if ($action === 'save_album') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title = isset($_POST['title']) ? trim((string)$_POST['title']) : '';
    if ($title === '') galSendJson(400, 'נא להזין שם אירוע / תיקייה (למשל: ולנסיה 2026 או טבריה 2027).');

    $catKey = isset($_POST['category_key']) ? trim((string)$_POST['category_key']) : 'races';
    $defaults = galDefaultCategoryLabels($catKey);
    $catLabel = isset($_POST['category_label']) && trim((string)$_POST['category_label']) !== ''
        ? trim((string)$_POST['category_label'])
        : $defaults['he'];
    $catLabelEn = isset($_POST['category_label_en']) && trim((string)$_POST['category_label_en']) !== ''
        ? trim((string)$_POST['category_label_en'])
        : $defaults['en'];
    $titleEn = isset($_POST['title_en']) ? trim((string)$_POST['title_en']) : '';
    $eventDate = isset($_POST['event_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$_POST['event_date']))
        ? trim((string)$_POST['event_date'])
        : null;
    $dateDisplay = isset($_POST['date_display']) ? trim((string)$_POST['date_display']) : '';
    if ($dateDisplay === '' && $eventDate) {
        $ts = strtotime($eventDate);
        if ($ts) $dateDisplay = date('m/Y', $ts);
    }
    $description = isset($_POST['description']) ? trim((string)$_POST['description']) : '';
    $sortOrder = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 100;
    $showOnHome = !empty($_POST['show_on_home']) ? 1 : 0;
    $isPublished = isset($_POST['is_published']) ? ((int)$_POST['is_published'] ? 1 : 0) : 1;

    if ($id > 0) {
        $st = $pdo->prepare("UPDATE tl_gallery_albums
            SET category_key = :ck, category_label = :cl, category_label_en = :cle,
                title = :ti, title_en = :tie, event_date = :ed, date_display = :dd,
                description = :ds, sort_order = :so, show_on_home = :sh, is_published = :ip
            WHERE id = :id");
        $st->execute(array(
            ':ck'  => $catKey,
            ':cl'  => galEncode4Byte($catLabel),
            ':cle' => galEncode4Byte($catLabelEn),
            ':ti'  => galEncode4Byte($title),
            ':tie' => galEncode4Byte($titleEn),
            ':ed'  => $eventDate,
            ':dd'  => galEncode4Byte($dateDisplay),
            ':ds'  => galEncode4Byte($description),
            ':so'  => $sortOrder,
            ':sh'  => $showOnHome,
            ':ip'  => $isPublished,
            ':id'  => $id
        ));
    } else {
        $slug = galSlugify($title . ($eventDate ? '-' . substr($eventDate, 0, 4) : ''));
        $st = $pdo->prepare("INSERT INTO tl_gallery_albums
            (slug, category_key, category_label, category_label_en, title, title_en, event_date, date_display, description, sort_order, show_on_home, is_published)
            VALUES (:sl, :ck, :cl, :cle, :ti, :tie, :ed, :dd, :ds, :so, :sh, :ip)");
        $st->execute(array(
            ':sl'  => $slug,
            ':ck'  => $catKey,
            ':cl'  => galEncode4Byte($catLabel),
            ':cle' => galEncode4Byte($catLabelEn),
            ':ti'  => galEncode4Byte($title),
            ':tie' => galEncode4Byte($titleEn),
            ':ed'  => $eventDate,
            ':dd'  => galEncode4Byte($dateDisplay),
            ':ds'  => galEncode4Byte($description),
            ':so'  => $sortOrder,
            ':sh'  => $showOnHome,
            ':ip'  => $isPublished
        ));
        $id = (int)$pdo->lastInsertId();
    }

    galSendJson(0, 'האלבום נשמר בהצלחה', array('album_id' => $id));
}

if ($action === 'upload_photo') {
    $albumId = isset($_POST['album_id']) ? (int)$_POST['album_id'] : 0;
    if ($albumId <= 0) galSendJson(400, 'חסר מזהה אלבום.');

    $chk = $pdo->prepare("SELECT id FROM tl_gallery_albums WHERE id = :id LIMIT 1");
    $chk->execute(array(':id' => $albumId));
    if (!$chk->fetchColumn()) galSendJson(404, 'האלבום לא נמצא.');

    $pubRoot = galPublicRootDir();
    $relDir = 'uploads/gallery/album_' . $albumId;
    $absDir = $pubRoot . '/' . $relDir;
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0755, true);
    }
    if (!is_dir($absDir) || !is_writable($absDir)) {
        galSendJson(500, 'אין הרשאת כתיבה לתיקיית התמונות: ' . $relDir);
    }

    $caption = isset($_POST['caption']) ? trim((string)$_POST['caption']) : '';
    $setAsCover = !empty($_POST['set_as_cover']);
    $token = date('Ymd_His') . '_' . substr(md5(uniqid((string)mt_rand(), true)), 0, 7);

    @ini_set('memory_limit', '256M');
    @chmod($pubRoot . '/uploads', 0755);
    @chmod($pubRoot . '/uploads/gallery', 0755);
    @chmod($absDir, 0755);

    if (!empty($_FILES['photo']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
        $tmpFile = $_FILES['photo']['tmp_name'];
        $info = @getimagesize($tmpFile);
        if (!$info || empty($info[0]) || empty($info[1])) {
            galSendJson(400, 'הקובץ שהועלה אינו תמונה תקינה.');
        }

        $hasPrebuiltThumb = (!empty($_FILES['thumb']) && is_uploaded_file($_FILES['thumb']['tmp_name']));
        $isWebpOrJpgPrebuilt = ($hasPrebuiltThumb && (int)$info[0] <= 1650 && (int)$info[1] <= 1650 && (
            (defined('IMAGETYPE_WEBP') && $info[2] === IMAGETYPE_WEBP) || $info[2] === IMAGETYPE_JPEG
        ));

        if ($isWebpOrJpgPrebuilt) {
            // Browser Canvas already resized & encoded clean WebP/JPEG — store directly without lossy/buggy double GD re-encode!
            $ext = (defined('IMAGETYPE_WEBP') && $info[2] === IMAGETYPE_WEBP) ? '.webp' : '.jpg';
            $fullAbs = $absDir . '/img_' . $token . $ext;
            if (!@move_uploaded_file($tmpFile, $fullAbs) || !is_file($fullAbs) || (int)@filesize($fullAbs) <= 128) {
                galSendJson(500, 'שמירת התמונה המלאה בשרת נכשלה.');
            }
            @chmod($fullAbs, 0644);
            $fullRel = $relDir . '/img_' . $token . $ext;
            $thumbRel = $fullRel;

            $tInfo = @getimagesize($_FILES['thumb']['tmp_name']);
            if ($tInfo && !empty($tInfo[0])) {
                $tExt = (defined('IMAGETYPE_WEBP') && $tInfo[2] === IMAGETYPE_WEBP) ? '.webp' : '.jpg';
                $tAbs = $absDir . '/thumb_' . $token . $tExt;
                if (@move_uploaded_file($_FILES['thumb']['tmp_name'], $tAbs) && is_file($tAbs) && (int)@filesize($tAbs) > 128) {
                    @chmod($tAbs, 0644);
                    $thumbRel = $relDir . '/thumb_' . $token . $tExt;
                }
            }
            $w = (int)$info[0];
            $h = (int)$info[1];
            $bytes = (int)@filesize($fullAbs);
        } else {
            // Raw image upload fallback -> resize & convert via PHP GD
            $im = galLoadImageResource($tmpFile);
            if ($im) {
                $fullRes = galSaveResizedWebp($im, $absDir . '/img_' . $token, 1600, 83);
                $thumbRes = galSaveResizedWebp($im, $absDir . '/thumb_' . $token, 680, 80);
                imagedestroy($im);
                if (!$fullRes) galSendJson(500, 'שמירת התמונה נכשלה.');
                $fullRel = $relDir . '/' . basename($fullRes['abs_path']);
                $thumbRel = $thumbRes ? ($relDir . '/' . basename($thumbRes['abs_path'])) : $fullRel;
                $w = $fullRes['width'];
                $h = $fullRes['height'];
                $bytes = $fullRes['bytes'];
            } elseif (defined('IMAGETYPE_WEBP') && $info[2] === IMAGETYPE_WEBP) {
                $fullAbs = $absDir . '/img_' . $token . '.webp';
                if (!@move_uploaded_file($tmpFile, $fullAbs)) {
                    galSendJson(500, 'שמירת קובץ ה-WebP נכשלה.');
                }
                @chmod($fullAbs, 0644);
                $fullRel = $relDir . '/img_' . $token . '.webp';
                $thumbRel = $fullRel;
                $w = (int)$info[0];
                $h = (int)$info[1];
                $bytes = (int)@filesize($fullAbs);
            } else {
                galSendJson(400, 'פורמט התמונה אינו נתמך בשרת.');
            }
        }
    } else {
        galSendJson(400, 'לא התקבל קובץ תמונה להעלאה.');
    }

    $maxOrdSt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM tl_gallery_photos WHERE album_id = :aid");
    $maxOrdSt->execute(array(':aid' => $albumId));
    $nextOrd = (int)$maxOrdSt->fetchColumn() + 10;

    $ins = $pdo->prepare("INSERT INTO tl_gallery_photos
        (album_id, file_path, thumb_path, caption, width, height, file_bytes, sort_order)
        VALUES (:aid, :fp, :tp, :cap, :w, :h, :fb, :so)");
    $ins->execute(array(
        ':aid' => $albumId,
        ':fp'  => $fullRel,
        ':tp'  => $thumbRel,
        ':cap' => galEncode4Byte($caption),
        ':w'   => $w,
        ':h'   => $h,
        ':fb'  => $bytes,
        ':so'  => $nextOrd
    ));
    $photoId = (int)$pdo->lastInsertId();
    galBackupPhotoToVaultAndDb($pdo, $photoId, $fullRel, $thumbRel, $pubRoot);

    if ($setAsCover) {
        $pdo->prepare("UPDATE tl_gallery_albums SET cover_photo_id = :pid WHERE id = :aid")
            ->execute(array(':pid' => $photoId, ':aid' => $albumId));
    }
    galRefreshAlbumCover($pdo, $albumId);

    galSendJson(0, 'התמונה נוספה והומרה ל-WebP בהצלחה', array(
        'photo' => array(
            'id'         => $photoId,
            'file_path'  => $fullRel,
            'thumb_path' => $thumbRel,
            'caption'    => $caption,
            'width'      => $w,
            'height'     => $h,
            'file_bytes' => $bytes
        )
    ));
}

if ($action === 'set_cover') {
    $albumId = isset($_POST['album_id']) ? (int)$_POST['album_id'] : 0;
    $photoId = isset($_POST['photo_id']) ? (int)$_POST['photo_id'] : 0;
    $st = $pdo->prepare("SELECT id FROM tl_gallery_photos WHERE id = :pid AND album_id = :aid LIMIT 1");
    $st->execute(array(':pid' => $photoId, ':aid' => $albumId));
    if (!$st->fetchColumn()) galSendJson(404, 'התמונה לא נמצאה באלבום.');

    $pdo->prepare("UPDATE tl_gallery_albums SET cover_photo_id = :pid WHERE id = :aid")
        ->execute(array(':pid' => $photoId, ':aid' => $albumId));
    galRefreshAlbumCover($pdo, $albumId);
    galSendJson(0, 'התמונה הראשית של האלבום עודכנה');
}

if ($action === 'update_photo') {
    $photoId = isset($_POST['photo_id']) ? (int)$_POST['photo_id'] : 0;
    $caption = isset($_POST['caption']) ? trim((string)$_POST['caption']) : '';
    $pdo->prepare("UPDATE tl_gallery_photos SET caption = :cap WHERE id = :pid")
        ->execute(array(':cap' => galEncode4Byte($caption), ':pid' => $photoId));
    galSendJson(0, 'כיתוב התמונה נשמר');
}

if ($action === 'delete_photo') {
    $photoId = isset($_POST['photo_id']) ? (int)$_POST['photo_id'] : 0;
    $st = $pdo->prepare("SELECT * FROM tl_gallery_photos WHERE id = :pid LIMIT 1");
    $st->execute(array(':pid' => $photoId));
    $ph = $st->fetch(PDO::FETCH_ASSOC);
    if (!$ph) galSendJson(404, 'התמונה לא נמצאה.');

    $albumId = (int)$ph['album_id'];
    $pubRoot = galPublicRootDir();
    // Delete physical files ONLY inside uploads/gallery/ (never touch core root hero/team1/race!)
    foreach (array($ph['file_path'], $ph['thumb_path']) as $rel) {
        $rel = trim((string)$rel);
        if ($rel !== '' && strpos($rel, 'uploads/gallery/') === 0) {
            $abs = $pubRoot . '/' . $rel;
            if (is_file($abs)) @unlink($abs);
        }
    }
    galPurgePhotoFromVaultAndDb($pdo, $photoId, $ph['file_path'], $ph['thumb_path']);
    $pdo->prepare("DELETE FROM tl_gallery_photos WHERE id = :pid")->execute(array(':pid' => $photoId));
    galRefreshAlbumCover($pdo, $albumId);
    galSendJson(0, 'התמונה הוסרה מהאלבום');
}

if ($action === 'delete_album') {
    $albumId = isset($_POST['album_id']) ? (int)$_POST['album_id'] : 0;
    if ($albumId <= 0) galSendJson(400, 'חסר מזהה אלבום.');

    $sp = $pdo->prepare("SELECT id, file_path, thumb_path FROM tl_gallery_photos WHERE album_id = :aid");
    $sp->execute(array(':aid' => $albumId));
    $pubRoot = galPublicRootDir();
    foreach ($sp->fetchAll(PDO::FETCH_ASSOC) as $ph) {
        galPurgePhotoFromVaultAndDb($pdo, (int)$ph['id'], $ph['file_path'], $ph['thumb_path']);
        foreach (array($ph['file_path'], $ph['thumb_path']) as $rel) {
            $rel = trim((string)$rel);
            if ($rel !== '' && strpos($rel, 'uploads/gallery/') === 0) {
                $abs = $pubRoot . '/' . $rel;
                if (is_file($abs)) @unlink($abs);
            }
        }
    }
    $albDir = $pubRoot . '/uploads/gallery/album_' . $albumId;
    if (is_dir($albDir)) @rmdir($albDir);

    $pdo->prepare("DELETE FROM tl_gallery_photos WHERE album_id = :aid")->execute(array(':aid' => $albumId));
    $pdo->prepare("DELETE FROM tl_gallery_albums WHERE id = :aid")->execute(array(':aid' => $albumId));
    galSendJson(0, 'האלבום וכל תמונותיו נמחקו');
}

if ($action === 'reorder_albums') {
    $idsRaw = isset($_POST['ordered_ids']) ? trim((string)$_POST['ordered_ids']) : '';
    $ids = array_filter(array_map('intval', explode(',', $idsRaw)));
    $ord = 10;
    $up = $pdo->prepare("UPDATE tl_gallery_albums SET sort_order = :so WHERE id = :id");
    foreach ($ids as $id) {
        $up->execute(array(':so' => $ord, ':id' => $id));
        $ord += 10;
    }
    galSendJson(0, 'סדר האלבומים נשמר');
}


if ($action === 'clear_missing_photos') {
    $albumId = isset($_POST['album_id']) ? (int)$_POST['album_id'] : 0;
    if ($albumId <= 0) galSendJson(400, 'חסר מזהה אלבום.');

    $pubRoot = galPublicRootDir();
    $sp = $pdo->prepare("SELECT id, file_path, thumb_path FROM tl_gallery_photos WHERE album_id = :aid");
    $sp->execute(array(':aid' => $albumId));
    $removed = 0;
    foreach ($sp->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $healed = galResolveAndHealPhotoPaths($pubRoot, $pr['file_path'], $pr['thumb_path'], $pdo, (int)$pr['id']);
        if (!$healed['exists']) {
            $pdo->prepare("DELETE FROM tl_gallery_photos WHERE id = :pid")->execute(array(':pid' => (int)$pr['id']));
            $removed++;
        }
    }
    galRefreshAlbumCover($pdo, $albumId);
    galSendJson(0, 'נוקו רשומות חסרות', array('removed' => $removed));
}

galSendJson(400, 'פעולה לא מוכרת.');
