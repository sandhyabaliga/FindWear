
<?php

function searchProducts($conn, array $filters): array
{
    // Base query: approved stores and available products only
    $sql = "
        SELECT
            i.id AS inventory_id,
            p.id AS product_id,
            p.name AS product_name,
            p.gender,
            c.name AS category_name,
            i.image_path,
            i.price,
            i.quantity,
            i.sizes,
            i.colors,
            s.name AS shop_name,
            s.address,
            s.area,
            s.city,
            s.phone,
            s.maps_link,
            s.latitude,
            s.longitude

        FROM inventory i

        JOIN products p
            ON i.product_id = p.id

        JOIN categories c
            ON p.category_id = c.id

        JOIN shops s
            ON i.shop_id = s.id

        WHERE s.is_approved = 1
        AND i.in_stock = 1
        AND i.quantity > 0
    ";

    $params = [];
    $types = "";

    // Product filter
    if (!empty($filters['product'])) {

        $sql .= "
            AND (
                LOWER(p.name) LIKE ?
                OR LOWER(c.name) LIKE ?
            )
        ";

        $product = "%" .
            strtolower($filters['product']) . "%";

        $params[] = $product;
        $params[] = $product;

        $types .= "ss";
    }

    // Colour filter
    if (!empty($filters['color'])) {

        $sql .= "
            AND (
                FIND_IN_SET(
                    LOWER(?),
                    LOWER(REPLACE(i.colors, ', ', ','))
                ) > 0
            )
        ";

        $params[] = $filters['color'];
        $types .= "s";
    }

    // Maximum price filter
    if (($filters['max_price'] ?? null) !== null) {

        $sql .= " AND i.price <= ?";

        $params[] = (float)$filters['max_price'];
        $types .= "d";
    }

    // Location filter
    if (!empty($filters['location'])) {

        $sql .= "
            AND (
                LOWER(s.area) LIKE ?
                OR LOWER(s.city) LIKE ?
                OR LOWER(s.address) LIKE ?
            )
        ";

        $location = "%" .
            strtolower($filters['location']) . "%";

        $params[] = $location;
        $params[] = $location;
        $params[] = $location;

        $types .= "sss";
    }

    // Size filter
    if (!empty($filters['size'])) {

        $sql .= "
            AND FIND_IN_SET(
                UPPER(?),
                UPPER(REPLACE(i.sizes, ' ', ''))
            ) > 0
        ";

        $params[] = $filters['size'];
        $types .= "s";
    }

    // Gender filter
    if (!empty($filters['gender'])) {

        $sql .= "
            AND (
                LOWER(p.gender) = ?
                OR LOWER(p.gender) = 'unisex'
            )
        ";

        $params[] = strtolower($filters['gender']);
        $types .= "s";
    }

    // Sort affordable products first
    $sql .= " ORDER BY i.price ASC, i.id ASC LIMIT 50";

    // Prepare SQL statement
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {

        throw new RuntimeException(
            "Unable to prepare product search."
        );

    }

    // Bind dynamic parameters
    if (!empty($params)) {

        mysqli_stmt_bind_param(
            $stmt,
            $types,
            ...$params
        );

    }

    // Execute search
    if (!mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        throw new RuntimeException(
            "Product search failed."
        );

    }

    $result = mysqli_stmt_get_result($stmt);

    $products = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $products[] = $row;

    }

    mysqli_stmt_close($stmt);

    return $products;
}
