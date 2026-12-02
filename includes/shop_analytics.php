
<?php

// Retrieve analytics for shops belonging
// to the currently authenticated owner.

function getShopAnalytics(
    mysqli $conn,
    int $ownerId
): array {

    if (
        ($_SESSION['role'] ?? '') !== 'shop_owner' ||
        (int)($_SESSION['id'] ?? 0) !== $ownerId ||
        $ownerId <= 0
    ) {
        throw new RuntimeException("Access denied.");
    }

    $data = [
        'impression' => 0,
        'recommendation_impression' => 0,
        'recommendation_click' => 0,
        'directions_click' => 0,
        'total_products' => 0,
        'in_stock' => 0,
        'out_of_stock' => 0,
        'top_products' => [],
        'daily_activity' => [],
        'search_sources' => []
    ];


    // =====================================
    // CUSTOMER INTERACTION COUNTS
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            e.event_type,
            COUNT(*) AS total
        FROM product_events e
        INNER JOIN shops s
            ON e.shop_id = s.id
        WHERE s.owner_id = ?
        GROUP BY e.event_type
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $eventType = $row['event_type'];

        if (array_key_exists($eventType, $data)) {
            $data[$eventType] = (int)$row['total'];
        }
    }

    $stmt->close();


    // =====================================
    // CURRENT INVENTORY STATISTICS
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_products,
            COALESCE(SUM(
                CASE
                    WHEN i.in_stock = 1
                    AND i.quantity > 0
                    THEN 1 ELSE 0
                END
            ), 0) AS in_stock,
            COALESCE(SUM(
                CASE
                    WHEN i.in_stock = 0
                    OR i.quantity <= 0
                    THEN 1 ELSE 0
                END
            ), 0) AS out_of_stock
        FROM inventory i
        INNER JOIN shops s
            ON i.shop_id = s.id
        WHERE s.owner_id = ?
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $data['total_products'] =
        (int)$row['total_products'];

    $data['in_stock'] =
        (int)$row['in_stock'];

    $data['out_of_stock'] =
        (int)$row['out_of_stock'];

    $stmt->close();


    // =====================================
    // TOP FIVE PRODUCTS BY IMPRESSIONS
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            p.id AS product_id,
            p.name AS product_name,

            SUM(
                CASE
                    WHEN e.event_type = 'impression'
                    THEN 1 ELSE 0
                END
            ) AS impressions,

            SUM(
                CASE
                    WHEN e.event_type =
                         'recommendation_impression'
                    THEN 1 ELSE 0
                END
            ) AS recommendation_impressions,

            SUM(
                CASE
                    WHEN e.event_type =
                         'recommendation_click'
                    THEN 1 ELSE 0
                END
            ) AS recommendation_clicks,

            SUM(
                CASE
                    WHEN e.event_type =
                         'directions_click'
                    THEN 1 ELSE 0
                END
            ) AS directions_clicks

        FROM product_events e

        INNER JOIN shops s
            ON e.shop_id = s.id

        INNER JOIN products p
            ON e.product_id = p.id

        WHERE s.owner_id = ?

        GROUP BY p.id, p.name

        ORDER BY
            impressions DESC,
            recommendation_impressions DESC,
            p.id ASC

        LIMIT 5
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $data['top_products'][] = $row;
    }

    $stmt->close();


    // =====================================
    // CUSTOMER ACTIVITY: LAST SEVEN DAYS
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            DATE(e.created_at) AS activity_date,
            COUNT(*) AS total_events
        FROM product_events e

        INNER JOIN shops s
            ON e.shop_id = s.id

        WHERE s.owner_id = ?

        AND e.created_at >=
            CURDATE() - INTERVAL 6 DAY

        AND e.created_at <
            CURDATE() + INTERVAL 1 DAY

        GROUP BY DATE(e.created_at)

        ORDER BY activity_date ASC
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $data['daily_activity'][] = $row;
    }

    $stmt->close();


    // =====================================
    // PRODUCT DISCOVERY SOURCES
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            e.source,
            COUNT(*) AS total
        FROM product_events e

        INNER JOIN shops s
            ON e.shop_id = s.id

        WHERE s.owner_id = ?

        AND e.event_type IN (
            'impression',
            'recommendation_impression'
        )

        GROUP BY e.source

        ORDER BY total DESC
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $data['search_sources'][] = $row;
    }

    $stmt->close();

    return $data;
}
