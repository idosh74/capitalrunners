<?php

require_once 'constants.php';
require_once 'utils.php';
require_once 'DBLogger.php';

function getShoe() {
    $shoeStr = isset($_POST['shoeStr']) ?$_POST['shoeStr'] : (isset($_GET['shoeStr']) ?$_GET['shoeStr'] : null);
    if ($shoeStr === null) {
        die(getErrorStatusWithDummyData("Mandatory input - shoeStr was not found."));
    }
    $shoe = json_decode($shoeStr);$json_decode_error = json_last_error();
    if ($json_decode_error != JSON_ERROR_NONE) {
        die(getErrorStatusWithDummyData("Failed to decode JSON - " . getJSONDEcodeErrDesc($json_decode_error)));
    }
    return $shoe;
}

/**
 * מוודא שעמודות השיוך לסוגי אימון ונעל חימום/שחרור קיימות בטבלת tl_shoes
 */
function ensureShoeMappingColumns($conn) {
    static $checked = false;
    if ($checked) { return; }$checked = true;
    try {
        $cols = array();
        $stmt =$conn->query("SHOW COLUMNS FROM tl_shoes");
        while ($row =$stmt->fetch(PDO::FETCH_ASSOC)) {
            $cols[strtolower($row['Field'])] = true;
        }
        if (!isset($cols['assigned_run_types'])) {$conn->exec("ALTER TABLE tl_shoes ADD COLUMN assigned_run_types VARCHAR(120) NOT NULL DEFAULT ''");
        }
        if (!isset($cols['is_warmup_default'])) {$conn->exec("ALTER TABLE tl_shoes ADD COLUMN is_warmup_default TINYINT(1) NOT NULL DEFAULT 0");
        }
    } catch (Exception $e) {
        // במקרה של הרשאות מוגבלות לא נפיל את הבקשה
    }
}

/**
 * מנקה ומנרמל רשימת מזהי סוגי אימון למחרוזת מופרדת בפסיקים (למשל "3,4,7")
 */
function sanitizeAssignedRunTypes($raw) {
    if (is_array($raw)) {
        $parts =$raw;
    } else {
        $parts = explode(',', (string)$raw);
    }
    $clean = array();
    foreach ($parts as$p) {
        $id = (int)trim((string)$p);
        if ($id > 0 &&$id <= 30 && !in_array($id,$clean, true)) {
            $clean[] =$id;
        }
    }
    return implode(',', $clean);
}
