<?php
error_reporting(0);
date_default_timezone_set('Asia/Jerusalem');

if (file_exists(__DIR__ . '/ajax_page_init.php')) {
    require_once __DIR__ . '/ajax_page_init.php';
} elseif (file_exists(__DIR__ . '/html_page_init.php')) {
    require_once __DIR__ . '/html_page_init.php';
} else {
    if (file_exists(__DIR__ . '/constants.php')) require_once __DIR__ . '/constants.php';
    if (file_exists(__DIR__ . '/utils.php')) require_once __DIR__ . '/utils.php';
}

function ewTableExists($conn, $tableName) {
    try {
        $st = $conn->query("SHOW TABLES LIKE " . $conn->quote($tableName));
        return ($st && $st->fetchColumn() !== false);
    } catch (Exception $e) {
        return false;
    }
}

function ewGetColumns($conn, $tableName) {
    $map = array();
    try {
        $st = $conn->query("SHOW COLUMNS FROM `" . str_replace('`', '', $tableName) . "`");
        if ($st) {
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $map[$r['Field']] = $r;
            }
        }
    } catch (Exception $e) {}
    return $map;
}

function ewPickCol($colsMap, $candidates, $default = '') {
    foreach ($candidates as $c) {
        if (isset($colsMap[$c])) return $c;
    }
    return $default;
}

function ewGetAuth($conn) {
    global $memberAuthentication;
    $runnerId = 0;
    $isCoach = false;
    $isAdmin = false;

    if (isset($memberAuthentication) && is_object($memberAuthentication)) {
        if (method_exists($memberAuthentication, 'getMemberId')) {
            $runnerId = (int)$memberAuthentication->getMemberId();
        }
        if (method_exists($memberAuthentication, 'isCoach')) {
            $isCoach = ((int)$memberAuthentication->isCoach() === 1);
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

    if ($runnerId > 0 && !$isCoach && !$isAdmin) {
        $rCols = ewGetColumns($conn, 'tl_runners');
        $sel = array('id');
        foreach (array('is_coach', 'coach', 'm_is_coach', 'is_admin', 'admin', 'm_is_admin') as $c) {
            if (isset($rCols[$c])) $sel[] = "`$c`";
        }
        if (count($sel) > 1) {
            $st = $conn->prepare("SELECT " . implode(',', $sel) . " FROM tl_runners WHERE id = :id LIMIT 1");
            $st->execute(array(':id' => $runnerId));
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                foreach (array('is_coach', 'coach', 'm_is_coach') as $cc) {
                    if (!empty($row[$cc])) $isCoach = true;
                }
                foreach (array('is_admin', 'admin', 'm_is_admin') as $ac) {
                    if (!empty($row[$ac])) $isAdmin = true;
                }
            }
        }
    }

    return array(
        'runner_id' => $runnerId,
        'is_coach'  => $isCoach,
        'is_admin'  => $isAdmin
    );
}

function ewDefaultRunTypeName($typeId) {
    $map = array(
        1  => 'ריצה קלה',
        2  => 'ריצת קצב בינוני',
        3  => 'הפוגות',
        4  => 'ריצת קצב',
        5  => 'אימון עליות',
        6  => 'ריצה ארוכה',
        7  => 'פארטלק',
        8  => 'תחרות',
        9  => 'ספורט אחר',
        10 => 'אימון שבוטל',
        11 => 'יום מנוחה',
        12 => 'ריצת שטח',
        13 => 'אימון כח',
        14 => 'שחייה',
        15 => 'קרוספיט',
        16 => 'פילאטיס מכשירים'
    );
    return isset($map[$typeId]) ? $map[$typeId] : ('אימון #' . $typeId);
}

function ewHebDayOfWeek($isoDate) {
    $days = array('ראשון', 'שני', 'שלישי', 'רביעי', 'חמישי', 'שישי', 'שבת');
    $ts = strtotime($isoDate . ' 12:00:00');
    if ($ts === false) return '';
    return $days[(int)date('w', $ts)];
}

function ewFormatDuration($sec) {
    $sec = max(0, (int)$sec);
    if ($sec === 0) return '00:00:00';
    $h = (int)floor($sec / 3600);
    $m = (int)floor(($sec % 3600) / 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function ewFormatPace($distKm, $sec, $runTypeId) {
    $distKm = (float)$distKm;
    $sec = (int)$sec;
    $runTypeId = (int)$runTypeId;
    if ($sec <= 0 || $distKm <= 0) return '';
    if (in_array($runTypeId, array(9, 10, 11, 13, 15, 16), true)) return '';

    if ($runTypeId === 14) {
        $meters = $distKm * 1000.0;
        if ($meters <= 0) return '';
        $sec100 = (int)round($sec / ($meters / 100.0));
        if ($sec100 <= 0 || $sec100 >= 3600) return '';
        return sprintf('%d:%02d /100מ׳', (int)floor($sec100 / 60), $sec100 % 60);
    }

    if ($distKm < 0.05) return '';
    $paceSec = (int)round($sec / $distKm);
    return sprintf('%d:%02d', (int)floor($paceSec / 60), $paceSec % 60);
}

function ewParsePaceSecParam($str) {
    $str = trim((string)$str);
    if (preg_match('/^(\d{1,2}):([0-5]\d)$/', $str, $m)) {
        return ((int)$m[1] * 60) + (int)$m[2];
    }
    return 0;
}

function ewXmlEscape($str) {
    $s = (string)$str;
    // Strip invalid XML 1.0 control chars
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function ewColLetter($idxZeroBased) {
    $n = (int)$idxZeroBased;
    $s = '';
    while ($n >= 0) {
        $s = chr(($n % 26) + 65) . $s;
        $n = (int)floor($n / 26) - 1;
    }
    return $s;
}

function ewBuildSheetXml($rows, $colWidths, $rtl = true) {
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    if ($rtl) {
        $xml .= '<sheetViews><sheetView rightToLeft="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
    }
    if (!empty($colWidths)) {
        $xml .= '<cols>';
        foreach ($colWidths as $i => $w) {
            $colNum = $i + 1;
            $xml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . (float)$w . '" customWidth="1"/>';
        }
        $xml .= '</cols>';
    }
    $xml .= '<sheetData>';
    foreach ($rows as $rIdx => $rowCells) {
        $rowNum = $rIdx + 1;
        $ht = ($rowNum === 1) ? ' ht="24" customHeight="1"' : '';
        $xml .= '<row r="' . $rowNum . '"' . $ht . '>';
        foreach ($rowCells as $cIdx => $cell) {
            $ref = ewColLetter($cIdx) . $rowNum;
            $val = isset($cell['v']) ? $cell['v'] : '';
            $type = isset($cell['t']) ? $cell['t'] : 's'; // 'n' | 's'
            $style = isset($cell['s']) ? (int)$cell['s'] : 0;
            $sAttr = $style > 0 ? (' s="' . $style . '"') : '';

            if ($type === 'n' && is_numeric($val)) {
                $xml .= '<c r="' . $ref . '"' . $sAttr . '><v>' . $val . '</v></c>';
            } else {
                $xml .= '<c r="' . $ref . '" t="inlineStr"' . $sAttr . '><is><t xml:space="preserve">' . ewXmlEscape($val) . '</t></is></c>';
            }
        }
        $xml .= '</row>';
    }
    $xml .= '</sheetData></worksheet>';
    return $xml;
}

function ewGenerateNativeXlsxBinary($sheet1Rows, $sheet1Widths, $sheet2Rows, $sheet2Widths) {
    if (!class_exists('ZipArchive')) {
        return false;
    }
    $tmpFile = tempnam(sys_get_temp_dir(), 'rl_xlsx_');
    if ($tmpFile === false) {
        return false;
    }
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
        @unlink($tmpFile);
        return false;
    }

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';

    $relsRoot = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>'
        . '<sheet name="היסטוריית אימונים" sheetId="1" r:id="rId1"/>'
        . '<sheet name="סיכום חודשי" sheetId="2" r:id="rId2"/>'
        . '</sheets>'
        . '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    // Styles:
    // 0 = normal text
    // 1 = purple header bold white
    // 2 = bold total row light purple
    // 3 = decimal 0.0
    // 4 = bold decimal 0.0 total row
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.0"/></numFmts>'
        . '<fonts count="3">'
        . '<font><sz val="11"/><color rgb="FF1E1B4B"/><name val="Arial"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF2E1065"/><name val="Arial"/></font>'
        . '</fonts>'
        . '<fills count="4">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF4C1D95"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3E8FF"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border>'
        . '<left style="thin"><color rgb="FFE2E8F0"/></left>'
        . '<right style="thin"><color rgb="FFE2E8F0"/></right>'
        . '<top style="thin"><color rgb="FFE2E8F0"/></top>'
        . '<bottom style="thin"><color rgb="FFE2E8F0"/></bottom>'
        . '<diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="5">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="top" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment vertical="top"/></xf>'
        . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
        . '</cellXfs>'
        . '</styleSheet>';

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $relsRoot);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', ewBuildSheetXml($sheet1Rows, $sheet1Widths, true));
    $zip->addFromString('xl/worksheets/sheet2.xml', ewBuildSheetXml($sheet2Rows, $sheet2Widths, true));
    $zip->close();

    $bin = file_get_contents($tmpFile);
    @unlink($tmpFile);
    return $bin;
}

try {
    if (file_exists(__DIR__ . '/db_secure_connect.php')) {
        require_once __DIR__ . '/db_secure_connect.php';
    }
    if (function_exists('rlGetPdoConnection')) {
        $conn = rlGetPdoConnection();
    } elseif (function_exists('getConnection')) {
        $conn = getConnection();
    } else {
        throw new Exception('חיבור למסד הנתונים אינו זמין.');
    }
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8");

    $auth = ewGetAuth($conn);
    if ($auth['runner_id'] <= 0) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'יש להתחבר למערכת כדי לייצא אימונים.';
        exit;
    }

    // בדיקת הרשאה: משתמש רגיל מייצא את האימונים של עצמו, ומאמן/אדמין יכול לייצא גם עבור מתאמן שנבחר ברשימה
    $reqRunnerId = isset($_REQUEST['runner_id']) ? (int)$_REQUEST['runner_id'] : $auth['runner_id'];
    if ($reqRunnerId <= 0 || (!$auth['is_coach'] && !$auth['is_admin'] && $reqRunnerId !== $auth['runner_id'])) {
        $targetRunnerId = $auth['runner_id'];
    } else {
        $targetRunnerId = $reqRunnerId;
    }

    $format = isset($_REQUEST['format']) ? strtolower(trim((string)$_REQUEST['format'])) : 'xlsx';
    if (!in_array($format, array('xlsx', 'csv', 'json', 'html', 'tcx'), true)) {
        $format = 'xlsx';
    }

    $startDate = isset($_REQUEST['start_date']) ? trim((string)$_REQUEST['start_date']) : '';
    $endDate   = isset($_REQUEST['end_date']) ? trim((string)$_REQUEST['end_date']) : '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        $startDate = '2010-01-01';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        $endDate = date('Y-m-d');
    }
    if ($startDate > $endDate) {
        $tmp = $startDate;
        $startDate = $endDate;
        $endDate = $tmp;
    }

    $includeCoachComments = !isset($_REQUEST['include_coach']) || ((string)$_REQUEST['include_coach'] !== '0');
    $applyActiveFilters   = isset($_REQUEST['apply_filters']) && ((string)$_REQUEST['apply_filters'] === '1');
    $sortBy               = isset($_REQUEST['sort_by']) ? trim((string)$_REQUEST['sort_by']) : 'date_desc';

    // שם הרץ
    $stRunner = $conn->prepare("SELECT member_name FROM tl_runners WHERE id = :id LIMIT 1");
    $stRunner->execute(array(':id' => $targetRunnerId));
    $runnerRow = $stRunner->fetch(PDO::FETCH_ASSOC);
    $runnerName = ($runnerRow && !empty($runnerRow['member_name'])) ? trim((string)$runnerRow['member_name']) : ('Runner_' . $targetRunnerId);

    // טבלאות עזר אופציונליות (סוגי אימון, נעליים, מסלולים, מרוצים)
    $runTypesMap = array();
    if (ewTableExists($conn, 'tl_run_types')) {
        $rtCols = ewGetColumns($conn, 'tl_run_types');
        $rtLbl = ewPickCol($rtCols, array('type', 'name', 'run_type', 'type_name', 'description'));
        if ($rtLbl !== '') {
            $stRt = $conn->query("SELECT id, `$rtLbl` AS lbl FROM tl_run_types");
            while ($stRt && ($r = $stRt->fetch(PDO::FETCH_ASSOC))) {
                $runTypesMap[(int)$r['id']] = trim((string)$r['lbl']);
            }
        }
    }

    $shoesMap = array();
    foreach (array('tl_shoes', 'tl_runner_shoes') as $sTbl) {
        if (ewTableExists($conn, $sTbl)) {
            $sCols = ewGetColumns($conn, $sTbl);
            $sLbl = ewPickCol($sCols, array('name', 'shoe_name', 'model'));
            if ($sLbl !== '') {
                $stS = $conn->query("SELECT id, `$sLbl` AS lbl FROM `$sTbl`");
                while ($stS && ($r = $stS->fetch(PDO::FETCH_ASSOC))) {
                    $shoesMap[(int)$r['id']] = trim((string)$r['lbl']);
                }
            }
            break;
        }
    }

    $coursesMap = array();
    foreach (array('tl_courses', 'tl_runner_courses') as $cTbl) {
        if (ewTableExists($conn, $cTbl)) {
            $cCols = ewGetColumns($conn, $cTbl);
            $cLbl = ewPickCol($cCols, array('course_name', 'name'));
            if ($cLbl !== '') {
                $stC = $conn->query("SELECT id, `$cLbl` AS lbl FROM `$cTbl`");
                while ($stC && ($r = $stC->fetch(PDO::FETCH_ASSOC))) {
                    $coursesMap[(int)$r['id']] = trim((string)$r['lbl']);
                }
            }
            break;
        }
    }

    $racesMap = array();
    $raceTypesByRaceId = array();
    if (ewTableExists($conn, 'tl_races')) {
        $rcCols = ewGetColumns($conn, 'tl_races');
        $rcLbl = ewPickCol($rcCols, array('race_name', 'name'));
        $rcTypeCol = ewPickCol($rcCols, array('race_type_id', 'type_id', 'race_type'));
        if ($rcLbl !== '') {
            $raceTypeNames = array();
            if (ewTableExists($conn, 'tl_race_types')) {
                $rt2Cols = ewGetColumns($conn, 'tl_race_types');
                $rt2Lbl = ewPickCol($rt2Cols, array('type', 'name', 'race_type', 'description'));
                if ($rt2Lbl !== '') {
                    $stRt2 = $conn->query("SELECT id, `$rt2Lbl` AS lbl FROM tl_race_types");
                    while ($stRt2 && ($r = $stRt2->fetch(PDO::FETCH_ASSOC))) {
                        $raceTypeNames[(int)$r['id']] = trim((string)$r['lbl']);
                    }
                }
            }
            $selRc = "SELECT id, `$rcLbl` AS lbl" . ($rcTypeCol !== '' ? ", `$rcTypeCol` AS rtype" : "") . " FROM tl_races";
            $stRc = $conn->query($selRc);
            while ($stRc && ($r = $stRc->fetch(PDO::FETCH_ASSOC))) {
                $rcId = (int)$r['id'];
                $racesMap[$rcId] = trim((string)$r['lbl']);
                if (isset($r['rtype'])) {
                    if (is_numeric($r['rtype']) && isset($raceTypeNames[(int)$r['rtype']])) {
                        $raceTypesByRaceId[$rcId] = $raceTypeNames[(int)$r['rtype']];
                    } elseif (!is_numeric($r['rtype'])) {
                        $raceTypesByRaceId[$rcId] = trim((string)$r['rtype']);
                    }
                }
            }
        }
    }

    // שליפת אימוני הרץ בטווח התאריכים
    $evCols = ewGetColumns($conn, 'tl_events');
    $rpeCol = ewPickCol($evCols, array('rpe', 'rpe_id'));
    $shoeCol = ewPickCol($evCols, array('shoe_id'));
    $extraShoeCol = ewPickCol($evCols, array('extra_shoe_id'));
    $courseCol = ewPickCol($evCols, array('course_id'));
    $raceCol = ewPickCol($evCols, array('race_id'));
    $maxPulseCol = ewPickCol($evCols, array('max_pulse'));
    $elevCol = ewPickCol($evCols, array('elevation'));
    $weightCol = ewPickCol($evCols, array('weight'));

    $selectFields = array(
        'e.id',
        'e.run_date',
        'DATE(e.run_date) AS run_day',
        'e.run_type_id',
        'COALESCE(e.run_distance, 0) AS run_distance',
        'COALESCE(e.warmup_distance, 0) AS warmup_distance',
        'COALESCE(e.cooldown_distance, 0) AS cooldown_distance',
        'COALESCE(e.run_time, 0) AS run_time',
        'COALESCE(e.pulse, 0) AS pulse',
        ($maxPulseCol !== '' ? "COALESCE(e.`$maxPulseCol`, 0)" : "0") . ' AS max_pulse',
        ($elevCol !== '' ? "COALESCE(e.`$elevCol`, 0)" : "0") . ' AS elevation',
        ($weightCol !== '' ? "COALESCE(e.`$weightCol`, 0)" : "0") . ' AS weight',
        ($rpeCol !== '' ? "COALESCE(e.`$rpeCol`, 0)" : "0") . ' AS rpe_val',
        ($shoeCol !== '' ? "COALESCE(e.`$shoeCol`, 0)" : "0") . ' AS shoe_id',
        ($extraShoeCol !== '' ? "COALESCE(e.`$extraShoeCol`, 0)" : "0") . ' AS extra_shoe_id',
        ($courseCol !== '' ? "COALESCE(e.`$courseCol`, 0)" : "0") . ' AS course_id',
        ($raceCol !== '' ? "COALESCE(e.`$raceCol`, 0)" : "0") . ' AS race_id',
        (isset($evCols['notes']) ? 'e.notes' : "'' AS notes")
    );

    $sqlEv = "
        SELECT " . implode(', ', $selectFields) . "
        FROM tl_events e
        WHERE e.runner_id = :rid
          AND DATE(e.run_date) >= :sd
          AND DATE(e.run_date) <= :ed
        ORDER BY e.run_date DESC, e.id DESC
    ";
    $stEv = $conn->prepare($sqlEv);
    $stEv->execute(array(':rid' => $targetRunnerId, ':sd' => $startDate, ':ed' => $endDate));
    $rawEvents = $stEv->fetchAll(PDO::FETCH_ASSOC);

    // שליפת הערות מאמן על האימונים שנשלפו (אם התבקש)
    $coachCommentsByEvent = array();
    if ($includeCoachComments && !empty($rawEvents)) {
        $evIds = array();
        foreach ($rawEvents as $re) {
            $evIds[] = (int)$re['id'];
        }
        $commentTbl = '';
        foreach (array('tl_event_comments', 'tl_comments') as $ct) {
            if (ewTableExists($conn, $ct)) {
                $commentTbl = $ct;
                break;
            }
        }
        if ($commentTbl !== '') {
            $cCols = ewGetColumns($conn, $commentTbl);
            $rCols = ewGetColumns($conn, 'tl_runners');
            $cEvCol = ewPickCol($cCols, array('event_id'));
            $cAuthCol = ewPickCol($cCols, array('commenter_id', 'runner_id', 'member_id', 'author_id', 'user_id'));
            $cTxtCol = ewPickCol($cCols, array('comment', 'comment_text', 'body', 'notes'));
            $cIsCoachCol = ewPickCol($cCols, array('is_coach'));
            $rCoachCol = ewPickCol($rCols, array('is_coach', 'coach', 'm_is_coach'));
            $rAdminCol = ewPickCol($rCols, array('is_admin', 'admin', 'm_is_admin'));

            if ($cEvCol !== '' && $cAuthCol !== '' && $cTxtCol !== '') {
                $conds = array();
                if ($cIsCoachCol !== '') $conds[] = "c.`$cIsCoachCol` = 1";
                if ($rCoachCol !== '') $conds[] = "rc.`$rCoachCol` = 1";
                if ($rAdminCol !== '') $conds[] = "rc.`$rAdminCol` = 1";
                $coachFilter = !empty($conds) ? (' AND (' . implode(' OR ', $conds) . ')') : '';

                $inStr = implode(',', $evIds);
                $sqlC = "
                    SELECT c.`$cEvCol` AS event_id, c.`$cTxtCol` AS txt, rc.member_name AS author_name
                    FROM `$commentTbl` c
                    LEFT JOIN tl_runners rc ON rc.id = c.`$cAuthCol`
                    WHERE c.`$cEvCol` IN ($inStr)
                      AND c.`$cAuthCol` <> :rid
                      $coachFilter
                ";
                $stC = $conn->prepare($sqlC);
                $stC->execute(array(':rid' => $targetRunnerId));
                while ($cr = $stC->fetch(PDO::FETCH_ASSOC)) {
                    $eid = (int)$cr['event_id'];
                    $cleanTxt = trim(preg_replace('/\s+/', ' ', strip_tags((string)$cr['txt'])));
                    if ($cleanTxt === '') continue;
                    $prefix = !empty($cr['author_name']) ? ($cr['author_name'] . ': ') : '';
                    $coachCommentsByEvent[$eid][] = $prefix . $cleanTxt;
                }
            }
        }
    }

    // פילטרים אופציונליים מהעמוד (אם המשתמש סימן "ייצא לפי הסינון הפעיל בטבלה")
    $fQuickCat   = $applyActiveFilters && isset($_REQUEST['quick_cat']) ? trim((string)$_REQUEST['quick_cat']) : 'all';
    $fType       = $applyActiveFilters && isset($_REQUEST['type_filter']) ? trim((string)$_REQUEST['type_filter']) : '';
    $fRace       = $applyActiveFilters && isset($_REQUEST['race_filter']) ? trim((string)$_REQUEST['race_filter']) : '';
    $fShoe       = $applyActiveFilters && isset($_REQUEST['shoe_filter']) ? trim((string)$_REQUEST['shoe_filter']) : '';
    $fCourse     = $applyActiveFilters && isset($_REQUEST['course_filter']) ? trim((string)$_REQUEST['course_filter']) : '';
    $fMinDist    = ($applyActiveFilters && isset($_REQUEST['min_dist']) && $_REQUEST['min_dist'] !== '') ? (float)$_REQUEST['min_dist'] : null;
    $fMaxDist    = ($applyActiveFilters && isset($_REQUEST['max_dist']) && $_REQUEST['max_dist'] !== '') ? (float)$_REQUEST['max_dist'] : null;
    $fFastPace   = $applyActiveFilters && isset($_REQUEST['pace_fast']) ? ewParsePaceSecParam($_REQUEST['pace_fast']) : 0;
    $fSlowPace   = $applyActiveFilters && isset($_REQUEST['pace_slow']) ? ewParsePaceSecParam($_REQUEST['pace_slow']) : 0;
    $fMinPulse   = ($applyActiveFilters && !empty($_REQUEST['min_pulse'])) ? (int)$_REQUEST['min_pulse'] : 0;
    $fMinElev    = ($applyActiveFilters && !empty($_REQUEST['min_elev'])) ? (int)$_REQUEST['min_elev'] : 0;
    $fMinRpe     = ($applyActiveFilters && !empty($_REQUEST['min_rpe'])) ? (int)$_REQUEST['min_rpe'] : 0;
    $fSearch     = $applyActiveFilters && isset($_REQUEST['search_q']) ? mb_strtolower(trim((string)$_REQUEST['search_q']), 'UTF-8') : '';

    $items = array();
    foreach ($rawEvents as $ev) {
        $eid = (int)$ev['id'];
        $rTypeId = (int)$ev['run_type_id'];
        $typeName = isset($runTypesMap[$rTypeId]) && $runTypesMap[$rTypeId] !== '' ? $runTypesMap[$rTypeId] : ewDefaultRunTypeName($rTypeId);

        $mainDist = round((float)$ev['run_distance'], 3);
        $warmupDist = round((float)$ev['warmup_distance'], 2);
        $cooldownDist = round((float)$ev['cooldown_distance'], 2);
        $extraDist = round($warmupDist + $cooldownDist, 2);
        $totalRunKm = ($rTypeId === 14) ? 0.0 : round($mainDist + $extraDist, 2);
        $swimMeters = ($rTypeId === 14 && $mainDist > 0) ? (int)round($mainDist * 1000) : 0;

        $runTimeSec = max(0, (int)$ev['run_time']);
        $paceStr = ewFormatPace($mainDist, $runTimeSec, $rTypeId);
        $paceSec = ($rTypeId !== 14 && $rTypeId !== 15 && $mainDist >= 0.05 && $runTimeSec > 0) ? (int)round($runTimeSec / $mainDist) : 0;

        $pulse = (int)$ev['pulse'];
        $maxPulse = (int)$ev['max_pulse'];
        $elev = (int)$ev['elevation'];
        $weight = round((float)$ev['weight'], 1);
        $rpe = (int)$ev['rpe_val'];

        $shoeId = (int)$ev['shoe_id'];
        $shoeName = ($shoeId > 0 && isset($shoesMap[$shoeId])) ? $shoesMap[$shoeId] : '';
        $courseId = (int)$ev['course_id'];
        $courseName = ($courseId > 0 && isset($coursesMap[$courseId])) ? $coursesMap[$courseId] : '';
        $raceId = (int)$ev['race_id'];
        $raceName = ($raceId > 0 && isset($racesMap[$raceId])) ? $racesMap[$raceId] : '';
        $raceTypeName = ($raceId > 0 && isset($raceTypesByRaceId[$raceId])) ? $raceTypesByRaceId[$raceId] : '';
        $notes = trim((string)$ev['notes']);
        $coachFeedback = isset($coachCommentsByEvent[$eid]) ? implode(' | ', $coachCommentsByEvent[$eid]) : '';
        $isRaceRow = ($rTypeId === 8 || $typeName === 'תחרות' || $raceName !== '');

        if ($applyActiveFilters) {
            if ($fQuickCat === 'races' && !$isRaceRow) continue;
            if ($fQuickCat === 'quality' && !in_array($rTypeId, array(3, 4, 5, 7), true)) continue;
            if ($fQuickCat === 'long' && $rTypeId !== 6 && $mainDist < 20) continue;
            if ($fQuickCat === 'easy' && !in_array($rTypeId, array(1, 2), true)) continue;
            if ($fQuickCat === 'cross' && !in_array($rTypeId, array(9, 13, 14, 15, 16), true)) continue;

            if ($fType !== '' && $typeName !== $fType) continue;

            if ($fRace === '__ALL_RACES__' && !$isRaceRow) continue;
            if ($fRace === '__RACE_5K__' && (!$isRaceRow || $mainDist < 4.5 || $mainDist > 5.6)) continue;
            if ($fRace === '__RACE_10K__' && (!$isRaceRow || $mainDist < 9.3 || $mainDist > 10.8)) continue;
            if ($fRace === '__RACE_HALF__' && (!$isRaceRow || $mainDist < 20.0 || $mainDist > 22.5)) continue;
            if ($fRace === '__RACE_FULL__' && (!$isRaceRow || $mainDist < 40.0 || $mainDist > 44.0)) continue;
            if (strpos($fRace, '__RTYPE__:') === 0 && (!$isRaceRow || $raceTypeName !== substr($fRace, 10))) continue;
            if (strpos($fRace, '__RNAME__:') === 0) {
                $trn = substr($fRace, 10);
                if ($raceName !== $trn && mb_strpos($notes, $trn, 0, 'UTF-8') === false) continue;
            }

            if ($fMinDist !== null && $fMinDist > 0 && $mainDist < $fMinDist) continue;
            if ($fMaxDist !== null && $fMaxDist > 0 && $mainDist > $fMaxDist) continue;
            if ($fShoe !== '' && $shoeName !== $fShoe) continue;
            if ($fCourse !== '' && $courseName !== $fCourse) continue;
            if ($fFastPace > 0 && ($paceSec <= 0 || $paceSec < $fFastPace)) continue;
            if ($fSlowPace > 0 && ($paceSec <= 0 || $paceSec > $fSlowPace)) continue;
            if ($fMinPulse > 0 && $pulse < $fMinPulse) continue;
            if ($fMinElev > 0 && $elev < $fMinElev) continue;
            if ($fMinRpe > 0 && $rpe < $fMinRpe) continue;

            if ($fSearch !== '') {
                $hay = mb_strtolower($ev['run_day'] . ' ' . $typeName . ' ' . $notes . ' ' . $raceName . ' ' . $shoeName . ' ' . $courseName, 'UTF-8');
                if (mb_strpos($hay, $fSearch, 0, 'UTF-8') === false) continue;
            }
        }

        $isoDay = (string)$ev['run_day'];
        $pDate = explode('-', $isoDay);
        $hebDate = (count($pDate) === 3) ? ($pDate[2] . '/' . $pDate[1] . '/' . $pDate[0]) : $isoDay;

        $items[] = array(
            'id'             => $eid,
            'iso_date'       => $isoDay,
            'raw_datetime'   => (string)$ev['run_date'],
            'heb_date'       => $hebDate,
            'day_name'       => ewHebDayOfWeek($isoDay),
            'run_type_id'    => $rTypeId,
            'type_name'      => $typeName,
            'race_name'      => $raceName,
            'main_dist_km'   => ($rTypeId === 14) ? 0.0 : round($mainDist, 2),
            'extra_dist_km'  => ($rTypeId === 14) ? 0.0 : $extraDist,
            'total_dist_km'  => $totalRunKm,
            'swim_meters'    => $swimMeters,
            'duration_sec'   => $runTimeSec,
            'duration_str'   => $runTimeSec > 0 ? ewFormatDuration($runTimeSec) : '',
            'pace_sec'       => $paceSec,
            'pace_str'       => $paceStr,
            'pulse'          => $pulse,
            'max_pulse'      => $maxPulse,
            'elevation'      => $elev,
            'weight'         => $weight,
            'rpe'            => $rpe,
            'shoe_name'      => $shoeName,
            'course_name'    => $courseName,
            'notes'          => $notes,
            'coach_comments' => $coachFeedback
        );
    }

    // מיון לפי בחירת המשתמש
    usort($items, function ($a, $b) use ($sortBy) {
        if ($sortBy === 'date_asc') return strcmp($a['iso_date'], $b['iso_date']);
        if ($sortBy === 'dist_desc') return ($b['main_dist_km'] <=> $a['main_dist_km']);
        if ($sortBy === 'dist_asc') return ($a['main_dist_km'] <=> $b['main_dist_km']);
        if ($sortBy === 'pace_fast') {
            $pa = $a['pace_sec'] > 0 ? $a['pace_sec'] : 999999;
            $pb = $b['pace_sec'] > 0 ? $b['pace_sec'] : 999999;
            return $pa <=> $pb;
        }
        if ($sortBy === 'elev_desc') return ($b['elevation'] <=> $a['elevation']);
        return strcmp($b['iso_date'], $a['iso_date']);
    });

    // חישוב סיכומים כלליים וסיכום חודשי
    $sumWorkouts = count($items);
    $sumMainKm = 0.0;
    $sumExtraKm = 0.0;
    $sumTotalKm = 0.0;
    $sumSwimM = 0;
    $sumSec = 0;
    $sumElev = 0;
    $timedKm = 0.0;
    $timedSec = 0;
    $monthly = array();

    foreach ($items as $it) {
        $sumMainKm += $it['main_dist_km'];
        $sumExtraKm += $it['extra_dist_km'];
        $sumTotalKm += $it['total_dist_km'];
        $sumSwimM += $it['swim_meters'];
        $sumSec += $it['duration_sec'];
        $sumElev += $it['elevation'];
        if ($it['pace_sec'] > 0 && $it['main_dist_km'] >= 1.0) {
            $timedKm += $it['main_dist_km'];
            $timedSec += $it['duration_sec'];
        }

        $ym = substr($it['iso_date'], 0, 7);
        if (!isset($monthly[$ym])) {
            $monthly[$ym] = array(
                'ym'       => $ym,
                'count'    => 0,
                'total_km' => 0.0,
                'main_km'  => 0.0,
                'sec'      => 0,
                'elev'     => 0,
                'races'    => 0
            );
        }
        $monthly[$ym]['count']++;
        $monthly[$ym]['total_km'] += $it['total_dist_km'];
        $monthly[$ym]['main_km'] += $it['main_dist_km'];
        $monthly[$ym]['sec'] += $it['duration_sec'];
        $monthly[$ym]['elev'] += $it['elevation'];
        if ($it['run_type_id'] === 8 || $it['race_name'] !== '') {
            $monthly[$ym]['races']++;
        }
    }
    krsort($monthly);

    $overallAvgPace = ($timedKm > 0) ? ewFormatPace($timedKm, $timedSec, 1) : '';
    $safeRunnerSlug = preg_replace('/[^\p{L}\p{N}_\-]+/u', '_', $runnerName);
    $fileBase = 'ratzei_habira_' . ($safeRunnerSlug !== '' ? $safeRunnerSlug : ('runner_' . $targetRunnerId)) . '_' . $startDate . '_to_' . $endDate;

    // =========================================================================
    // FORMAT 1: CSV (UTF-8 with BOM for direct Hebrew support in Excel)
    // =========================================================================
    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileBase . '.csv"');
        header('Cache-Control: no-store, no-cache');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM

        $headers = array(
            'תאריך', 'יום', 'סוג אימון', 'שם תחרות', 'מרחק אימון (ק״מ)',
            'חימום/שחרור (ק״מ)', 'סה״כ ריצה (ק״מ)', 'מרחק שחייה (מ׳)',
            'זמן', 'קצב', 'דופק ממוצע', 'דופק מקס׳', 'טיפוס (מ׳)',
            'משקל (ק״ג)', 'מאמץ (RPE)', 'נעל', 'מסלול', 'תיאור והערות'
        );
        if ($includeCoachComments) {
            $headers[] = 'הערות מאמן';
        }
        fputcsv($out, $headers);

        foreach ($items as $it) {
            $row = array(
                $it['heb_date'],
                $it['day_name'],
                $it['type_name'],
                $it['race_name'],
                $it['main_dist_km'] > 0 ? number_format($it['main_dist_km'], 1, '.', '') : '0',
                $it['extra_dist_km'] > 0 ? number_format($it['extra_dist_km'], 1, '.', '') : '0',
                $it['total_dist_km'] > 0 ? number_format($it['total_dist_km'], 1, '.', '') : '0',
                $it['swim_meters'] > 0 ? (string)$it['swim_meters'] : '',
                $it['duration_str'],
                $it['pace_str'],
                $it['pulse'] > 0 ? (string)$it['pulse'] : '',
                $it['max_pulse'] > 0 ? (string)$it['max_pulse'] : '',
                $it['elevation'] > 0 ? (string)$it['elevation'] : '',
                $it['weight'] > 0 ? number_format($it['weight'], 1, '.', '') : '',
                $it['rpe'] > 0 ? (string)$it['rpe'] : '',
                $it['shoe_name'],
                $it['course_name'],
                $it['notes']
            );
            if ($includeCoachComments) {
                $row[] = $it['coach_comments'];
            }
            fputcsv($out, $row);
        }

        // שורת סיכום בתחתית
        $totRow = array(
            'סה״כ (' . $sumWorkouts . ' אימונים)', '', '', '',
            number_format($sumMainKm, 1, '.', ''),
            number_format($sumExtraKm, 1, '.', ''),
            number_format($sumTotalKm, 1, '.', ''),
            $sumSwimM > 0 ? (string)$sumSwimM : '',
            ewFormatDuration($sumSec),
            $overallAvgPace,
            '', '',
            $sumElev > 0 ? (string)$sumElev : '',
            '', '', '', '', ''
        );
        if ($includeCoachComments) $totRow[] = '';
        fputcsv($out, $totRow);

        fclose($out);
        exit;
    }

    // =========================================================================
    // FORMAT 2: Native Excel (.xlsx) with RTL, Styling & 2 Worksheets
    // =========================================================================
    if ($format === 'xlsx') {
        $s1Rows = array();
        $hdrTitles = array(
            'תאריך', 'יום', 'סוג אימון', 'שם תחרות', 'מרחק אימון (ק״מ)',
            'חימום/שחרור (ק״מ)', 'סה״כ ריצה (ק״מ)', 'שחייה (מ׳)',
            'זמן', 'קצב', 'דופק ממוצע', 'דופק מקס׳', 'טיפוס (מ׳)',
            'משקל', 'RPE', 'נעל', 'מסלול', 'תיאור והערות'
        );
        $s1Widths = array(12, 8, 16, 20, 15, 16, 15, 11, 11, 11, 11, 11, 11, 9, 8, 18, 16, 44);
        if ($includeCoachComments) {
            $hdrTitles[] = 'הערות מאמן';
            $s1Widths[] = 36;
        }

        $hdrRow = array();
        foreach ($hdrTitles as $ht) {
            $hdrRow[] = array('v' => $ht, 't' => 's', 's' => 1);
        }
        $s1Rows[] = $hdrRow;

        foreach ($items as $it) {
            $rCells = array(
                array('v' => $it['heb_date'], 't' => 's', 's' => 0),
                array('v' => $it['day_name'], 't' => 's', 's' => 0),
                array('v' => $it['type_name'], 't' => 's', 's' => 0),
                array('v' => $it['race_name'], 't' => 's', 's' => 0),
                array('v' => round($it['main_dist_km'], 1), 't' => 'n', 's' => 3),
                array('v' => round($it['extra_dist_km'], 1), 't' => 'n', 's' => 3),
                array('v' => round($it['total_dist_km'], 1), 't' => 'n', 's' => 3),
                $it['swim_meters'] > 0 ? array('v' => $it['swim_meters'], 't' => 'n', 's' => 0) : array('v' => '', 't' => 's', 's' => 0),
                array('v' => $it['duration_str'], 't' => 's', 's' => 0),
                array('v' => $it['pace_str'], 't' => 's', 's' => 0),
                $it['pulse'] > 0 ? array('v' => $it['pulse'], 't' => 'n', 's' => 0) : array('v' => '', 't' => 's', 's' => 0),
                $it['max_pulse'] > 0 ? array('v' => $it['max_pulse'], 't' => 'n', 's' => 0) : array('v' => '', 't' => 's', 's' => 0),
                $it['elevation'] > 0 ? array('v' => $it['elevation'], 't' => 'n', 's' => 0) : array('v' => '', 't' => 's', 's' => 0),
                $it['weight'] > 0 ? array('v' => $it['weight'], 't' => 'n', 's' => 3) : array('v' => '', 't' => 's', 's' => 0),
                $it['rpe'] > 0 ? array('v' => $it['rpe'], 't' => 'n', 's' => 0) : array('v' => '', 't' => 's', 's' => 0),
                array('v' => $it['shoe_name'], 't' => 's', 's' => 0),
                array('v' => $it['course_name'], 't' => 's', 's' => 0),
                array('v' => $it['notes'], 't' => 's', 's' => 0)
            );
            if ($includeCoachComments) {
                $rCells[] = array('v' => $it['coach_comments'], 't' => 's', 's' => 0);
            }
            $s1Rows[] = $rCells;
        }

        // שורת סיכום באקסל
        $sumRow = array(
            array('v' => 'סה״כ (' . $sumWorkouts . ' אימונים)', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => round($sumMainKm, 1), 't' => 'n', 's' => 4),
            array('v' => round($sumExtraKm, 1), 't' => 'n', 's' => 4),
            array('v' => round($sumTotalKm, 1), 't' => 'n', 's' => 4),
            $sumSwimM > 0 ? array('v' => $sumSwimM, 't' => 'n', 's' => 2) : array('v' => '', 't' => 's', 's' => 2),
            array('v' => ewFormatDuration($sumSec), 't' => 's', 's' => 2),
            array('v' => $overallAvgPace, 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => $sumElev, 't' => 'n', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => '', 't' => 's', 's' => 2),
            array('v' => $runnerName . ' (' . $startDate . ' עד ' . $endDate . ')', 't' => 's', 's' => 2)
        );
        if ($includeCoachComments) {
            $sumRow[] = array('v' => '', 't' => 's', 's' => 2);
        }
        $s1Rows[] = $sumRow;

        // גיליון 2: סיכום חודשי
        $s2Rows = array();
        $s2Headers = array('חודש', 'מספר אימונים', 'מרחק אימון מרכזי (ק״מ)', 'סה״כ ק״מ כולל חימום/שחרור', 'זמן מצטבר', 'טיפוס מצטבר (מ׳)', 'תחרויות');
        $s2Widths = array(13, 15, 22, 24, 15, 18, 12);
        $s2HdrRow = array();
        foreach ($s2Headers as $h2) {
            $s2HdrRow[] = array('v' => $h2, 't' => 's', 's' => 1);
        }
        $s2Rows[] = $s2HdrRow;

        foreach ($monthly as $mRow) {
            $s2Rows[] = array(
                array('v' => $mRow['ym'], 't' => 's', 's' => 0),
                array('v' => $mRow['count'], 't' => 'n', 's' => 0),
                array('v' => round($mRow['main_km'], 1), 't' => 'n', 's' => 3),
                array('v' => round($mRow['total_km'], 1), 't' => 'n', 's' => 3),
                array('v' => ewFormatDuration($mRow['sec']), 't' => 's', 's' => 0),
                array('v' => $mRow['elev'], 't' => 'n', 's' => 0),
                array('v' => $mRow['races'], 't' => 'n', 's' => 0)
            );
        }

        $xlsxBin = ewGenerateNativeXlsxBinary($s1Rows, $s1Widths, $s2Rows, $s2Widths);
        if ($xlsxBin !== false) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $fileBase . '.xlsx"');
            header('Content-Length: ' . strlen($xlsxBin));
            header('Cache-Control: no-store, no-cache');
            echo $xlsxBin;
            exit;
        }
        // Fallback to Excel XML (.xls) only if ZipArchive extension is disabled on host
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileBase . '.xls"');
        echo "\xEF\xBB\xBF";
        echo '<html dir="rtl"><head><meta charset="utf-8"></head><body><table border="1">';
        echo '<tr>';
        foreach ($hdrTitles as $ht) echo '<th style="background:#4c1d95;color:#fff;">' . htmlspecialchars($ht, ENT_QUOTES, 'UTF-8') . '</th>';
        echo '</tr>';
        foreach ($items as $it) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($it['heb_date']) . '</td>';
            echo '<td>' . htmlspecialchars($it['day_name']) . '</td>';
            echo '<td>' . htmlspecialchars($it['type_name']) . '</td>';
            echo '<td>' . htmlspecialchars($it['race_name']) . '</td>';
            echo '<td>' . round($it['main_dist_km'], 1) . '</td>';
            echo '<td>' . round($it['extra_dist_km'], 1) . '</td>';
            echo '<td>' . round($it['total_dist_km'], 1) . '</td>';
            echo '<td>' . ($it['swim_meters'] ?: '') . '</td>';
            echo '<td>' . htmlspecialchars($it['duration_str']) . '</td>';
            echo '<td>' . htmlspecialchars($it['pace_str']) . '</td>';
            echo '<td>' . ($it['pulse'] ?: '') . '</td>';
            echo '<td>' . ($it['max_pulse'] ?: '') . '</td>';
            echo '<td>' . ($it['elevation'] ?: '') . '</td>';
            echo '<td>' . ($it['weight'] ?: '') . '</td>';
            echo '<td>' . ($it['rpe'] ?: '') . '</td>';
            echo '<td>' . htmlspecialchars($it['shoe_name']) . '</td>';
            echo '<td>' . htmlspecialchars($it['course_name']) . '</td>';
            echo '<td>' . htmlspecialchars($it['notes']) . '</td>';
            if ($includeCoachComments) echo '<td>' . htmlspecialchars($it['coach_comments']) . '</td>';
            echo '</tr>';
        }
        echo '</table></body></html>';
        exit;
    }

    // =========================================================================
    // FORMAT 3: JSON Backup (.json)
    // =========================================================================
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileBase . '.json"');
        header('Cache-Control: no-store, no-cache');

        $payload = array(
            'club'        => 'רצי הבירה',
            'exported_at' => date('Y-m-d H:i:s'),
            'runner'      => array(
                'id'   => $targetRunnerId,
                'name' => $runnerName
            ),
            'range'       => array(
                'start_date'      => $startDate,
                'end_date'        => $endDate,
                'filters_applied' => $applyActiveFilters
            ),
            'summary'     => array(
                'workouts_count'  => $sumWorkouts,
                'main_run_km'     => round($sumMainKm, 1),
                'warmup_cool_km'  => round($sumExtraKm, 1),
                'total_run_km'    => round($sumTotalKm, 1),
                'swim_meters'     => $sumSwimM,
                'total_duration'  => ewFormatDuration($sumSec),
                'avg_run_pace'    => $overallAvgPace,
                'total_elevation' => $sumElev
            ),
            'monthly_summary' => array_values($monthly),
            'workouts'        => $items
        );
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =========================================================================
    // FORMAT 4: Garmin Training Center XML (.tcx) for Fitness App Import
    // =========================================================================
    if ($format === 'tcx') {
        header('Content-Type: application/vnd.garmin.tcx+xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileBase . '.tcx"');
        header('Cache-Control: no-store, no-cache');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<TrainingCenterDatabase xmlns="http://www.garmin.com/xmlschemas/TrainingCenterDatabase/v2">' . "\n";
        echo '  <Activities>' . "\n";

        foreach ($items as $it) {
            if ($it['run_type_id'] === 10 || $it['run_type_id'] === 11) continue;
            $sportAttr = in_array($it['run_type_id'], array(9, 13, 14, 15, 16), true) ? 'Other' : 'Running';
            $tsStart = strtotime($it['raw_datetime']);
            if ($tsStart === false || date('H:i:s', $tsStart) === '00:00:00') {
                $tsStart = strtotime($it['iso_date'] . ' 06:30:00');
            }
            $isoId = gmdate('Y-m-d\TH:i:s\Z', $tsStart) . '_' . $it['id'];
            $isoStart = gmdate('Y-m-d\TH:i:s\Z', $tsStart);
            $distMeters = ($it['run_type_id'] === 14) ? (float)$it['swim_meters'] : round($it['total_dist_km'] * 1000.0, 1);
            $durSec = max(1, (int)$it['duration_sec']);

            $noteCombined = $it['type_name'];
            if ($it['race_name'] !== '') $noteCombined .= ' - ' . $it['race_name'];
            if ($it['notes'] !== '') $noteCombined .= ': ' . $it['notes'];

            echo '    <Activity Sport="' . $sportAttr . '">' . "\n";
            echo '      <Id>' . ewXmlEscape($isoId) . '</Id>' . "\n";
            echo '      <Lap StartTime="' . $isoStart . '">' . "\n";
            echo '        <TotalTimeSeconds>' . $durSec . '</TotalTimeSeconds>' . "\n";
            echo '        <DistanceMeters>' . $distMeters . '</DistanceMeters>' . "\n";
            if ($it['pulse'] > 0) {
                echo '        <AverageHeartRateBpm><Value>' . (int)$it['pulse'] . '</Value></AverageHeartRateBpm>' . "\n";
            }
            if ($it['max_pulse'] > 0) {
                echo '        <MaximumHeartRateBpm><Value>' . (int)$it['max_pulse'] . '</Value></MaximumHeartRateBpm>' . "\n";
            }
            echo '        <Intensity>Active</Intensity>' . "\n";
            echo '        <TriggerMethod>Manual</TriggerMethod>' . "\n";
            echo '      </Lap>' . "\n";
            echo '      <Notes>' . ewXmlEscape($noteCombined) . '</Notes>' . "\n";
            echo '    </Activity>' . "\n";
        }

        echo '  </Activities>' . "\n";
        echo '</TrainingCenterDatabase>';
        exit;
    }

    // =========================================================================
    // FORMAT 5: Printable / Save-as-PDF Styled Report (.html)
    // =========================================================================
    header('Content-Type: text/html; charset=utf-8');
    $autoPrint = isset($_REQUEST['print']) && $_REQUEST['print'] === '1';
    if (!$autoPrint) {
        header('Content-Disposition: inline; filename="' . $fileBase . '.html"');
    }
    ?>
<!DOCTYPE html>
<html dir="rtl" lang="he">
<head>
<meta charset="utf-8">
<title>דוח אימונים - <?php echo htmlspecialchars($runnerName, ENT_QUOTES, 'UTF-8'); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Assistant:wght@400;600;700;800&family=Rubik:wght@600;700;800&display=swap" rel="stylesheet">
<style>
body {
    font-family: "Assistant", Arial, sans-serif;
    color: #1e1b4b;
    background: #f8fafc;
    margin: 0;
    padding: 24px;
}
.rep_wrap {
    max-width: 1120px;
    margin: 0 auto;
    background: #ffffff;
    border: 1px solid #e9d5ff;
    border-radius: 18px;
    padding: 26px 28px;
    box-shadow: 0 8px 24px rgba(76, 29, 149, 0.06);
}
.rep_top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 2px solid #ede9fe;
}
.rep_h1 {
    font-family: "Rubik", sans-serif;
    font-size: 23px;
    font-weight: 800;
    color: #2e1065;
    margin: 0;
}
.rep_sub {
    font-size: 14px;
    color: #64748b;
    font-weight: 600;
    margin-top: 4px;
}
.rep_print_btn {
    padding: 8px 20px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #6d28d9, #d91b82);
    color: #fff;
    font-family: "Rubik", sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}
.rep_kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 12px;
    margin: 18px 0 22px;
}
.rep_kpi {
    background: #faf5ff;
    border: 1px solid #e9d5ff;
    border-radius: 12px;
    padding: 10px 14px;
}
.rep_kpi span {
    display: block;
    font-size: 12.5px;
    font-weight: 700;
    color: #6b21a8;
}
.rep_kpi strong {
    font-family: "Rubik", sans-serif;
    font-size: 20px;
    color: #1e1035;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
thead th {
    background: #4c1d95;
    color: #ffffff;
    font-family: "Rubik", sans-serif;
    font-size: 12px;
    text-align: right;
    padding: 9px 8px;
    white-space: nowrap;
}
tbody td {
    padding: 8px 8px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: top;
}
tbody tr:nth-child(even) {
    background: #fcfaff;
}
@media print {
    body { background: #ffffff; padding: 0; }
    .rep_wrap { border: none; box-shadow: none; padding: 0; max-width: none; }
    .rep_print_btn { display: none; }
}
</style>
</head>
<body>
<div class="rep_wrap">
    <div class="rep_top">
        <div>
            <h1 class="rep_h1">מועדון רצי הבירה • דוח היסטוריית אימונים — <?php echo htmlspecialchars($runnerName, ENT_QUOTES, 'UTF-8'); ?></h1>
            <div class="rep_sub">טווח תאריכים: <?php echo htmlspecialchars($startDate . ' עד ' . $endDate, ENT_QUOTES, 'UTF-8'); ?> • הופק בתאריך <?php echo date('d/m/Y H:i'); ?></div>
        </div>
        <button type="button" class="rep_print_btn" onclick="window.print();">🖨️ הדפס / שמור כ-PDF</button>
    </div>

    <div class="rep_kpis">
        <div class="rep_kpi"><span>סה״כ אימונים</span><strong><?php echo (int)$sumWorkouts; ?></strong></div>
        <div class="rep_kpi"><span>סה״כ ק״מ ריצה (כולל חימום)</span><strong><?php echo number_format($sumTotalKm, 1); ?> ק״מ</strong></div>
        <div class="rep_kpi"><span>מרחק אימון מרכזי</span><strong><?php echo number_format($sumMainKm, 1); ?> ק״מ</strong></div>
        <div class="rep_kpi"><span>זמן אימון מצטבר</span><strong><?php echo ewFormatDuration($sumSec); ?></strong></div>
        <div class="rep_kpi"><span>קצב ריצה ממוצע</span><strong><?php echo $overallAvgPace ?: '—'; ?></strong></div>
        <div class="rep_kpi"><span>טיפוס מצטבר</span><strong><?php echo number_format($sumElev); ?> מ׳</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>תאריך</th>
                <th>סוג אימון</th>
                <th>מרחק מרכזי</th>
                <th>סה״כ ק״מ</th>
                <th>זמן</th>
                <th>קצב</th>
                <th>דופק</th>
                <th>טיפוס</th>
                <th>RPE</th>
                <th>נעל / מסלול</th>
                <th>תיאור והערות</th>
                <?php if ($includeCoachComments) { ?><th>הערות מאמן</th><?php } ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it) {
                $distTxt = ($it['run_type_id'] === 14)
                    ? ($it['swim_meters'] > 0 ? ($it['swim_meters'] . ' מ׳') : '—')
                    : ($it['main_dist_km'] > 0 ? (number_format($it['main_dist_km'], 1) . ' ק״מ') : '—');
                $totTxt = ($it['total_dist_km'] > 0) ? (number_format($it['total_dist_km'], 1) . ' ק״מ') : '—';
                $gearParts = array();
                if ($it['shoe_name']) $gearParts[] = $it['shoe_name'];
                if ($it['course_name']) $gearParts[] = $it['course_name'];
                $typeCell = $it['type_name'] . ($it['race_name'] ? (' (' . $it['race_name'] . ')') : '');
            ?>
            <tr>
                <td style="white-space:nowrap; font-weight:700;"><?php echo htmlspecialchars($it['heb_date']); ?></td>
                <td><?php echo htmlspecialchars($typeCell); ?></td>
                <td style="white-space:nowrap; font-weight:700;"><?php echo htmlspecialchars($distTxt); ?></td>
                <td style="white-space:nowrap;"><?php echo htmlspecialchars($totTxt); ?></td>
                <td style="white-space:nowrap;"><?php echo htmlspecialchars($it['duration_str'] ?: '—'); ?></td>
                <td style="white-space:nowrap;"><?php echo htmlspecialchars($it['pace_str'] ?: '—'); ?></td>
                <td style="white-space:nowrap;"><?php echo $it['pulse'] > 0 ? ((int)$it['pulse'] . ($it['max_pulse'] > 0 ? '/' . (int)$it['max_pulse'] : '')) : '—'; ?></td>
                <td style="white-space:nowrap;"><?php echo $it['elevation'] > 0 ? ((int)$it['elevation'] . ' מ׳') : '—'; ?></td>
                <td><?php echo $it['rpe'] > 0 ? (int)$it['rpe'] : '—'; ?></td>
                <td><?php echo htmlspecialchars(implode(' • ', $gearParts) ?: '—'); ?></td>
                <td><?php echo nl2br(htmlspecialchars($it['notes'] ?: '—')); ?></td>
                <?php if ($includeCoachComments) { ?>
                <td><?php echo nl2br(htmlspecialchars($it['coach_comments'] ?: '—')); ?></td>
                <?php } ?>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<?php if ($autoPrint) { ?>
<script>window.onload = function() { setTimeout(function(){ window.print(); }, 250); };</script>
<?php } ?>
</body>
</html>
<?php
    exit;
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'שגיאה בייצוא הנתונים: ' . $e->getMessage();
}
