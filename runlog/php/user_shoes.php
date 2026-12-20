<?php

require_once 'ajax_page_init.php';
require_once 'shoe_distances.php';
require_once 'shoe_common.php';

$runner_id =$memberAuthentication->getMemberId();
$validationResult = validatePositiveInt($runner_id);
if (!$validationResult->isValid()) {
    die(getErrorStatusWithDummyData("Invalid runner id: " . $validationResult->getMessage()));
}

try {
    $conn = getConnection();
    ensureShoeMappingColumns($conn);
    echo getUserShoesRecords($conn, $runner_id);$conn = null;
} catch (PDOException $e) {
    die(getErrorStatusWithDummyData($e->getMessage()));
}

function getUserShoesRecords($conn, $runner_id) {$sql = "SELECT tl_shoes.id AS id,
                   tl_shoes.start_using_date AS start_using_date,
                   tl_shoes.active AS active,
                   tl_shoes.shoe_name AS name,
                   COALESCE(tl_shoes.assigned_run_types, '') AS assigned_run_types,
                   COALESCE(tl_shoes.is_warmup_default, 0) AS is_warmup_default,
                   tl_shoe_types.id AS type_id,
                   tl_shoe_types.type AS type_name
            FROM tl_shoes, tl_shoe_types
            WHERE runner_id = :rid
              AND tl_shoes.type = tl_shoe_types.id
            ORDER BY tl_shoes.active DESC, tl_shoes.start_using_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(array(':rid' =>$runner_id));
    $result =$stmt->fetchAll(PDO::FETCH_ASSOC);

    $distances = getShoesDistances($conn, array_column($result, 'id'));
    for ($i = 0; $i < sizeof($result); ++$i) {$shoeId = $result[$i]['id'];
        $result[$i]['distance'] = isset($distances[$shoeId]) ? $distances[$shoeId] : 0.0;
    }
    return returnJSONsuccess($result);
}
