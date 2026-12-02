
<?php

// ========================================
// FINDWEAR ANALYTICS TRACKING SYSTEM
// ========================================


// Clean analytics text values
function analyticsText($value, int $maxLength): ?string
{
    if (!is_string($value)) {

        return null;
    }

    $value = trim($value);

    if ($value === '') {

        return null;
    }

    // Avoid storing obvious personal information
    if (
        preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}/i', $value)
        || preg_match('/(?:\+?\d[\s()-]*){10,}/', $value)
    ) {

        return null;
    }

    if (function_exists('mb_substr')) {

        return mb_substr(
            $value,
            0,
            $maxLength,
            'UTF-8'
        );
    }

    return substr($value, 0, $maxLength);
}


// ========================================
// RECORD SEARCH HISTORY
// ========================================

function trackSearch(
    mysqli $conn,
    string $searchType,
    array $filters,
    int $resultCount,
    ?float $responseTimeMs = null
): ?int {

    $allowedTypes = [

        'normal',

        'ai',

        'visual'
    ];

    if (
        !in_array(
            $searchType,
            $allowedTypes,
            true
        )
    ) {

        return null;
    }

    $stmt = null;

    try {

        // Avoid linking analytics to customer identity
        $userId = null;

        $productKeyword = analyticsText(
            $filters['product'] ?? null,
            150
        );

        $location = analyticsText(
            $filters['location'] ?? null,
            100
        );

        $category = analyticsText(
            $filters['category'] ?? null,
            100
        );

        $color = analyticsText(
            $filters['color'] ?? null,
            100
        );

        $maxPrice = null;

        if (
            isset($filters['max_price'])
            && is_numeric($filters['max_price'])
        ) {

            $price = (float)$filters['max_price'];

            if (
                is_finite($price)
                && $price >= 0
                && $price <= 99999999.99
            ) {

                $maxPrice = $price;
            }
        }

        $resultCount = max(0, $resultCount);

        if (
            $responseTimeMs !== null
            && (
                !is_finite($responseTimeMs)
                || $responseTimeMs < 0
                || $responseTimeMs > 999999999.999
            )
        ) {

            $responseTimeMs = null;
        }

        $stmt = $conn->prepare("

            INSERT INTO search_history (

                user_id,

                search_type,

                product_keyword,

                location,

                category,

                color,

                max_price,

                result_count,

                response_time_ms

            )

            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)

        ");

        if (!$stmt) {

            throw new RuntimeException(
                "Search analytics preparation failed."
            );
        }

        $stmt->bind_param(

            "isssss did" === "isssssdid"
                ? "isssssdid"
                : "isssssdid",

            $userId,

            $searchType,

            $productKeyword,

            $location,

            $category,

            $color,

            $maxPrice,

            $resultCount,

            $responseTimeMs
        );

        $stmt->execute();

        return (int)$conn->insert_id;

    } catch (Throwable $e) {

        error_log(
            "FindWear search analytics: "
            . $e->getMessage()
        );

        return null;

    } finally {

        if ($stmt instanceof mysqli_stmt) {

            $stmt->close();
        }
    }
}


// ========================================
// RECORD PRODUCT EVENTS
// ========================================

function trackProductEvent(
    mysqli $conn,
    int $inventoryId,
    string $eventType,
    string $source,
    ?int $searchId = null
): bool {

    $allowedEvents = [

        'impression',

        'recommendation_click',

        'recommendation_impression',

        'directions_click'
    ];

    $allowedSources = [

        'normal',

        'ai',

        'visual',

        'recommendation'
    ];

    if (
        $inventoryId < 1
        || !in_array(
            $eventType,
            $allowedEvents,
            true
        )
        || !in_array(
            $source,
            $allowedSources,
            true
        )
    ) {

        return false;
    }

    $stmt = null;

    try {

        $userId = null;

        // Retrieve product and shop IDs directly
        // from trusted database records

        $stmt = $conn->prepare("

            INSERT INTO product_events (

                user_id,

                search_id,

                inventory_id,

                product_id,

                shop_id,

                event_type,

                source

            )

            SELECT

                ?,

                ?,

                i.id,

                i.product_id,

                i.shop_id,

                ?,

                ?

            FROM inventory i

            INNER JOIN shops s

                ON i.shop_id = s.id

            WHERE i.id = ?

            AND i.in_stock = 1

            AND i.quantity > 0

            AND s.is_approved = 1

            AND (

                ? IS NULL

                OR EXISTS (

                    SELECT 1

                    FROM search_history h

                    WHERE h.id = ?

                )

            )

        ");

        if (!$stmt) {

            throw new RuntimeException(
                "Product event preparation failed."
            );
        }

        $stmt->bind_param(

            "iissiii",

            $userId,

            $searchId,

            $eventType,

            $source,

            $inventoryId,

            $searchId,

            $searchId
        );

        $stmt->execute();

        return $stmt->affected_rows === 1;

    } catch (Throwable $e) {

        error_log(
            "FindWear product analytics: "
            . $e->getMessage()
        );

        return false;

    } finally {

        if ($stmt instanceof mysqli_stmt) {

            $stmt->close();
        }
    }
}


// ========================================
// RECORD SEARCH RESULT IMPRESSIONS
// ========================================

function trackProductImpressions(
    mysqli $conn,
    array $products,
    string $source,
    ?int $searchId = null
): int {

    $eventType = (

        $source === 'recommendation'

        ? 'recommendation_impression'

        : 'impression'
    );

    $recorded = 0;

    $seen = [];

    foreach ($products as $product) {

        $inventoryId = (int)(
            $product['inventory_id'] ?? 0
        );

        // Ignore invalid or duplicate listings
        if (
            $inventoryId < 1
            || isset($seen[$inventoryId])
        ) {

            continue;
        }

        $seen[$inventoryId] = true;

        $success = trackProductEvent(

            $conn,

            $inventoryId,

            $eventType,

            $source,

            $searchId
        );

        if ($success) {

            $recorded++;
        }
    }

    return $recorded;
}
