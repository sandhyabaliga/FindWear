
<?php

header("Content-Type: application/json; charset=UTF-8");

try {

    require_once __DIR__ . "/../db.php";

    $sql = "SELECT id, name, address, area, city,
                   latitude, longitude
            FROM shops
            WHERE is_approved = 1
            AND latitude IS NOT NULL
            AND longitude IS NOT NULL
            AND latitude BETWEEN -90 AND 90
            AND longitude BETWEEN -180 AND 180";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new RuntimeException("Query failed");
    }

    $shops = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $row["latitude"] = (float) $row["latitude"];
        $row["longitude"] = (float) $row["longitude"];

        $shops[] = $row;
    }

    echo json_encode($shops, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "error" => "Unable to retrieve shops"
    ]);

}
