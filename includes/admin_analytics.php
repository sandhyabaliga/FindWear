
<?php

// ========================================
// FINDWEAR ADMIN ANALYTICS BACKEND
// ========================================

function getAdminAnalytics(mysqli $conn): array {

    // Verify administrator session
    if (
        empty($_SESSION['id']) ||
        ($_SESSION['role'] ?? '') !== 'admin'
    ) {
        throw new RuntimeException("Access denied.");
    }

    // Verify active administrator account
    $adminId = (int)$_SESSION['id'];

    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'admin'
        AND status = 'active'
        LIMIT 1
    ");

    $stmt->bind_param("i", $adminId);
    $stmt->execute();

    $account = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$account) {
        throw new RuntimeException("Access denied.");
    }

    $data = [

        'total_users' => 0,
        'customers' => 0,
        'shop_owners' => 0,
        'active_users' => 0,

        'total_shops' => 0,
        'approved_shops' => 0,
        'pending_shops' => 0,

        'total_products' => 0,
        'total_inventory' => 0,
        'in_stock' => 0,

        'total_searches' => 0,
        'zero_result_searches' => 0,
        'average_response_ms' => null,

        'impression' => 0,
        'recommendation_impression' => 0,
        'recommendation_click' => 0,
        'directions_click' => 0,

        'search_methods' => [],
        'popular_keywords' => [],
        'zero_result_keywords' => [],
        'top_shops' => [],
        'daily_activity' => []
    ];


    // ========================================
    // USER STATISTICS
    // ========================================

    $result = $conn->query("
        SELECT
            COUNT(*) AS total_users,

            COALESCE(SUM(
                CASE WHEN role = 'customer'
                THEN 1 ELSE 0 END
            ), 0) AS customers,

            COALESCE(SUM(
                CASE WHEN role = 'shop_owner'
                THEN 1 ELSE 0 END
            ), 0) AS shop_owners,

            COALESCE(SUM(
                CASE WHEN status = 'active'
                THEN 1 ELSE 0 END
            ), 0) AS active_users

        FROM users
    ");

    $row = $result->fetch_assoc();

    foreach ($row as $key => $value) {

        $data[$key] = (int)$value;
    }


    // ========================================
    // SHOP STATISTICS
    // ========================================

    $result = $conn->query("
        SELECT
            COUNT(*) AS total_shops,

            COALESCE(SUM(
                CASE WHEN is_approved = 1
                THEN 1 ELSE 0 END
            ), 0) AS approved_shops,

            COALESCE(SUM(
                CASE WHEN is_approved = 0
                THEN 1 ELSE 0 END
            ), 0) AS pending_shops

        FROM shops
    ");

    $row = $result->fetch_assoc();

    foreach ($row as $key => $value) {

        $data[$key] = (int)$value;
    }


    // ========================================
    // PRODUCT STATISTICS
    // ========================================

    $result = $conn->query("
        SELECT COUNT(*) AS total_products
        FROM products
    ");

    $data['total_products'] =
        (int)$result->fetch_assoc()['total_products'];


    // ========================================
    // INVENTORY STATISTICS
    // ========================================

    $result = $conn->query("
        SELECT
            COUNT(*) AS total_inventory,

            COALESCE(SUM(
                CASE
                    WHEN in_stock = 1
                    AND quantity > 0
                    THEN 1 ELSE 0
                END
            ), 0) AS in_stock

        FROM inventory
    ");

    $row = $result->fetch_assoc();

    $data['total_inventory'] =
        (int)$row['total_inventory'];

    $data['in_stock'] =
        (int)$row['in_stock'];


    // ========================================
    // OVERALL SEARCH STATISTICS
    // ========================================

    $result = $conn->query("
        SELECT

            COUNT(*) AS total_searches,

            COALESCE(SUM(
                CASE WHEN result_count = 0
                THEN 1 ELSE 0 END
            ), 0) AS zero_result_searches,

            ROUND(
                AVG(response_time_ms),
                2
            ) AS average_response_ms

        FROM search_history
    ");

    $row = $result->fetch_assoc();

    $data['total_searches'] =
        (int)$row['total_searches'];

    $data['zero_result_searches'] =
        (int)$row['zero_result_searches'];

    $data['average_response_ms'] =
        $row['average_response_ms'] !== null
            ? (float)$row['average_response_ms']
            : null;


    // ========================================
    // PRODUCT INTERACTION STATISTICS
    // ========================================

    $result = $conn->query("
        SELECT
            event_type,
            COUNT(*) AS total

        FROM product_events

        GROUP BY event_type
    ");

    while ($row = $result->fetch_assoc()) {

        $eventType = $row['event_type'];

        if (array_key_exists($eventType, $data)) {

            $data[$eventType] = (int)$row['total'];
        }
    }


    // ========================================
    // SEARCH METHOD COMPARISON
    // ========================================

    $result = $conn->query("
        SELECT
            search_type,

            COUNT(*) AS total_searches,

            COALESCE(SUM(result_count), 0)
                AS total_results,

            COALESCE(SUM(
                CASE WHEN result_count = 0
                THEN 1 ELSE 0 END
            ), 0) AS zero_results,

            ROUND(
                AVG(response_time_ms),
                2
            ) AS average_response_ms

        FROM search_history

        GROUP BY search_type

        ORDER BY total_searches DESC
    ");

    while ($row = $result->fetch_assoc()) {

        $data['search_methods'][] = $row;
    }


    // ========================================
    // TOP SEARCH KEYWORDS
    // ========================================

    $result = $conn->query("
        SELECT
            LOWER(TRIM(product_keyword))
                AS keyword,

            COUNT(*) AS total_searches

        FROM search_history

        WHERE product_keyword IS NOT NULL

        AND TRIM(product_keyword) <> ''

        GROUP BY LOWER(TRIM(product_keyword))

        ORDER BY total_searches DESC, keyword ASC

        LIMIT 10
    ");

    while ($row = $result->fetch_assoc()) {

        $data['popular_keywords'][] = $row;
    }


    // ========================================
    // ZERO-RESULT SEARCH KEYWORDS
    // ========================================

    $result = $conn->query("
        SELECT
            LOWER(TRIM(product_keyword))
                AS keyword,

            COUNT(*) AS total_searches

        FROM search_history

        WHERE result_count = 0

        AND product_keyword IS NOT NULL

        AND TRIM(product_keyword) <> ''

        GROUP BY LOWER(TRIM(product_keyword))

        ORDER BY total_searches DESC, keyword ASC

        LIMIT 10
    ");

    while ($row = $result->fetch_assoc()) {

        $data['zero_result_keywords'][] = $row;
    }


    // ========================================
    // TOP-PERFORMING SHOPS
    // ========================================

    $result = $conn->query("
        SELECT

            s.id AS shop_id,
            s.name AS shop_name,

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
                    WHEN e.event_type IN (
                        'recommendation_click',
                        'directions_click'
                    )
                    THEN 1 ELSE 0
                END
            ) AS total_clicks

        FROM product_events e

        INNER JOIN shops s
            ON e.shop_id = s.id

        GROUP BY s.id, s.name

        ORDER BY impressions DESC,
                 total_clicks DESC,
                 s.id ASC

        LIMIT 10
    ");

    while ($row = $result->fetch_assoc()) {

        $data['top_shops'][] = $row;
    }


    // ========================================
    // PLATFORM ACTIVITY: LAST SEVEN DAYS
    // ========================================

    $result = $conn->query("
        SELECT

            DATE(created_at) AS activity_date,

            COUNT(*) AS total_searches

        FROM search_history

        WHERE created_at >=
            CURDATE() - INTERVAL 6 DAY

        AND created_at <
            CURDATE() + INTERVAL 1 DAY

        GROUP BY DATE(created_at)

        ORDER BY activity_date ASC
    ");

    while ($row = $result->fetch_assoc()) {

        $data['daily_activity'][] = $row;
    }

    return $data;
}
