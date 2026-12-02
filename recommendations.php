
<?php

session_start();

require_once __DIR__ . "/db.php";

require_once __DIR__ .
    "/includes/recommendation_client.php";
require_once __DIR__ . "/includes/analytics.php";

$base = "";

$error = "";

$recommendationError = "";

$source = null;

$recommendations = [];

$executionTime = 0;


function escape($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// Validate product image path
function validProductImage($path) {

    return is_string($path)

        && preg_match(
            '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
            $path
        )

        && is_file(__DIR__ . "/" . $path);
}


// Generate safe directions URL
function directionsUrl($product) {

    $latitude = $product['latitude'] ?? null;

    $longitude = $product['longitude'] ?? null;

    if (
        !is_numeric($latitude) ||
        !is_numeric($longitude) ||
        abs((float)$latitude) > 90 ||
        abs((float)$longitude) > 180
    ) {

        return null;
    }

    return
        "https://www.google.com/maps/dir/?api=1&destination="
        . urlencode($latitude . "," . $longitude);
}


// Validate selected inventory ID
$inventoryId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 2147483647
        ]
    ]
);


if (!$inventoryId) {

    http_response_code(400);

    $error = "Invalid product selection.";

} else {

    try {

        // Retrieve selected product
        $stmt = $conn->prepare("
            SELECT
                i.id AS inventory_id,
                p.name AS product_name,
                p.gender,
                c.name AS category_name,
                i.image_path,
                i.price,
                i.quantity,
                i.colors,
                i.sizes,
                s.name AS shop_name,
                s.address,
                s.area,
                s.city,
                s.phone,
                s.latitude,
                s.longitude

            FROM inventory i

            JOIN products p
                ON i.product_id = p.id

            JOIN categories c
                ON p.category_id = c.id

            JOIN shops s
                ON i.shop_id = s.id

            WHERE i.id = ?

            AND i.in_stock = 1

            AND i.quantity > 0

            AND s.is_approved = 1

            LIMIT 1
        ");

        $stmt->bind_param(
            "i",
            $inventoryId
        );

        $stmt->execute();

        $source = $stmt
            ->get_result()
            ->fetch_assoc();

        $stmt->close();

        if (!$source) {

            http_response_code(404);

            $error =
                "This product is no longer available.";

        } else {

            // Call Python recommendation API
            $response = getRecommendations(
                $inventoryId,
                6
            );

            if (
                ($response['success'] ?? false)
                === true
            ) {

                $recommendations =
                    $response['results'];
                // Record recommendation impressions
trackProductImpressions(
    $conn,
    $recommendations,
    'recommendation',
    null
);

                $executionTime = (float)(
                    $response['execution_time']
                    ?? 0
                );

            } else {

                $recommendationError =
                    $response['error']
                    ?? "Recommendations are unavailable.";
            }
        }

    } catch (Throwable $e) {

        error_log($e->getMessage());

        http_response_code(500);

        $error =
            "Unable to load this product. Please try again.";
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Product Recommendations | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=24">
<?php require __DIR__ . "/includes/analytics_loader.php"; ?>
</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="recommendation-page">

    <a href="search.php"
       class="recommendation-back">

        ← Back to Explore

    </a>


    <?php if ($error !== ""): ?>

        <div class="shop-error">

            <?= escape($error) ?>

        </div>

    <?php elseif ($source): ?>


        <!-- Selected product -->

        <section class="recommendation-source">

            <div class="recommendation-source-image">

                <?php if (
                    validProductImage(
                        $source['image_path']
                    )
                ): ?>

                    <img
                        src="<?= escape(
                            $source['image_path']
                        ) ?>"
                        alt="<?= escape(
                            $source['product_name']
                        ) ?>">

                <?php else: ?>

                    <div class="search-image-placeholder">

                        <span>👕</span>

                        <p>Image not available</p>

                    </div>

                <?php endif; ?>

            </div>

            <div class="recommendation-source-info">

                <span class="section-label">

                    YOUR SELECTED PRODUCT

                </span>

                <h1>

                    <?= escape(
                        $source['product_name']
                    ) ?>

                </h1>

                <span class="product-stock">

                    In stock

                </span>

                <div class="recommendation-source-price">

                    <?php if ($source['price'] !== null): ?>

                        ₹<?= number_format(
                            (float)$source['price'],
                            2
                        ) ?>

                    <?php else: ?>

                        Contact store for price

                    <?php endif; ?>

                </div>

                <h3>

                    <?= escape(
                        $source['shop_name']
                    ) ?>

                </h3>

                <p>

                    <?= escape($source['area']) ?>,

                    <?= escape($source['city']) ?>

                </p>

                <div class="recommendation-source-details">

                    <p>

                        <strong>Category:</strong>

                        <?= escape(
                            $source['category_name']
                        ) ?>

                    </p>

                    <p>

                        <strong>Colours:</strong>

                        <?= escape($source['colors']) ?>

                    </p>

                    <p>

                        <strong>Sizes:</strong>

                        <?= escape($source['sizes']) ?>

                    </p>

                    <p>

                        <strong>Available quantity:</strong>

                        <?= (int)$source['quantity'] ?>

                    </p>

                </div>

                <?php
                $sourceDirections =
                    directionsUrl($source);
                ?>

                <?php if ($sourceDirections): ?>

                    <a class="product-map-link"
                       href="<?= escape(
                           $sourceDirections
                       ) ?>"
                       target="_blank"
                       rel="noopener noreferrer">

                        Get Directions ↗

                    </a>

                <?php endif; ?>

            </div>

        </section>


        <!-- Recommendation heading -->

        <section class="recommendation-heading">

            <span class="section-label">

                ✦ INTELLIGENT PRODUCT DISCOVERY

            </span>

            <h2>You May Also Like</h2>

            <p>

                Discover related styles selected using
                visual features, category, colour,
                price and product attributes.

            </p>

            <?php if (!$recommendationError): ?>

                <small>

                    <?= count($recommendations) ?>

                    recommendations · Generated in

                    <?= number_format(
                        $executionTime * 1000,
                        1
                    ) ?> ms

                </small>

            <?php endif; ?>

        </section>


        <?php if ($recommendationError): ?>

            <div class="shop-error">

                <?= escape(
                    $recommendationError
                ) ?>

            </div>

        <?php elseif (empty($recommendations)): ?>

            <div class="explore-empty">

                <h2>No recommendations available</h2>

                <p>

                    Check again when more products
                    are available.

                </p>

            </div>

        <?php else: ?>


            <div class="recommendation-grid">

                <?php foreach (
                    $recommendations as $rank => $item
                ): ?>

                    <?php

                    $score = max(
                        0,
                        min(
                            1,
                            (float)(
                                $item['recommendation_score']
                                ?? 0
                            )
                        )
                    );

                    $directions =
                        directionsUrl($item);

                    ?>

                    <article class="product-card recommendation-card">

                        <div class="recommendation-rank">

                            Recommendation #<?= $rank + 1 ?>

                        </div>

                        <div class="search-product-image">

                            <?php if (
                                validProductImage(
                                    $item['image_path']
                                    ?? null
                                )
                            ): ?>

                                <img
                                    src="<?= escape(
                                        $item['image_path']
                                    ) ?>"
                                    alt="<?= escape(
                                        $item['product_name']
                                    ) ?>"
                                    loading="lazy">

                            <?php else: ?>

                                <div class="search-image-placeholder">

                                    <span>👕</span>

                                    <p>Image not available</p>

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- Recommendation score -->

                        <div class="recommendation-score">

                            <div class="recommendation-score-heading">

                                <span>

                                    Relevance score

                                </span>

                                <strong>

                                    <?= number_format(
                                        $score * 100,
                                        1
                                    ) ?>/100

                                </strong>

                            </div>

                            <div class="recommendation-score-track">

                                <div
                                    class="recommendation-score-fill"
                                    style="width: <?= $score * 100 ?>%">

                                </div>

                            </div>

                        </div>


                        <span class="product-stock">

                            In stock

                        </span>

                        <h2>

                            <?= escape(
                                $item['product_name']
                            ) ?>

                        </h2>

                        <div class="product-price">

                            <?php if ($item['price'] !== null): ?>

                                ₹<?= number_format(
                                    (float)$item['price'],
                                    2
                                ) ?>

                            <?php else: ?>

                                Contact store

                            <?php endif; ?>

                        </div>

                        <p class="product-shop">

                            <?= escape(
                                $item['shop_name']
                            ) ?>

                        </p>


                        <!-- Explainable recommendations -->

                        <div class="recommendation-reasons">

                            <strong>

                                Why recommended?

                            </strong>

                            <div class="recommendation-tags">

                                <?php foreach (
                                    ($item['reasons'] ?? [])
                                    as $reason
                                ): ?>

                                    <span>

                                        ✓ <?= escape(
                                            $reason
                                        ) ?>

                                    </span>

                                <?php endforeach; ?>

                            </div>

                        </div>


                        <hr>

                        <p>

                            <b>Colours:</b>

                            <?= escape(
                                $item['colors']
                            ) ?>

                        </p>

                        <p>

                            <b>Sizes:</b>

                            <?= escape(
                                $item['sizes']
                            ) ?>

                        </p>

                        <p>

                            <b>Available:</b>

                            <?= (int)$item['quantity'] ?>

                        </p>

                        <p>

                            <b>Location:</b>

                            <?= escape($item['area']) ?>,

                            <?= escape($item['city']) ?>

                        </p>

                        <div class="recommendation-actions">

                            <?php if ($directions): ?>

                                <a class="product-map-link"
                                   href="<?= escape(
                                       $directions
                                   ) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer">

                                    Get Directions ↗

                                </a>

                            <?php endif; ?>

                            <a
                                class="recommendation-more-btn"
                                href="recommendations.php?id=<?= (int)$item['inventory_id'] ?>">

                                Find Similar Products →

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <p class="recommendation-disclaimer">

                Relevance scores are calculated using
                weighted product similarities.
                They are not accuracy percentages or
                guarantees of customer preference.
                Products without photographs are evaluated
                using available product attributes.

            </p>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>

</html>
