
<?php

session_start();

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/includes/analytics.php";
require_once __DIR__ . "/includes/customer_history.php";

$results = [];

$keyword = is_string($_GET['keyword'] ?? null)
    ? trim($_GET['keyword'])
    : '';

$area = is_string($_GET['area'] ?? null)
    ? trim($_GET['area'])
    : '';

$searched = isset($_GET['search']);

$error = "";

$searchId = null;

$base = "";

if ($searched && $keyword !== "") {

    // Start measuring search execution time
    $startTime = microtime(true);

    $sql = "
        SELECT
            i.id AS inventory_id,
            s.id AS shop_id,
            s.name AS shop_name,
            s.address,
            s.area,
            s.city,
            s.phone,
            s.maps_link,
            p.name AS product_name,
            i.image_path,
            i.price,
            i.quantity,
            i.colors,
            i.sizes

        FROM inventory i

        INNER JOIN shops s
            ON i.shop_id = s.id

        INNER JOIN products p
            ON i.product_id = p.id

        WHERE p.name LIKE ?
        AND s.area LIKE ?
        AND i.in_stock = 1
        AND i.quantity > 0
        AND s.is_approved = 1

        ORDER BY i.price ASC
    ";

    try {

        $stmt = mysqli_prepare($conn, $sql);

        $keywordParam = "%" . $keyword . "%";
        $areaParam = "%" . $area . "%";

        mysqli_stmt_bind_param(
            $stmt,
            "ss",
            $keywordParam,
            $areaParam
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {

            $results[] = $row;
        }

        mysqli_stmt_close($stmt);


        // ====================================
        // SEARCH ANALYTICS
        // ====================================

        $responseTimeMs = (
            microtime(true) - $startTime
        ) * 1000;

        $searchId = trackSearch(

            $conn,

            'normal',

            [
                'product' => $keyword,
                'location' => $area
            ],

            count($results),

            $responseTimeMs
        );
        saveCustomerSearch(
    'normal',
    [
        'product' => $keyword,
        'location' => $area
    ],
    count($results)
);


        // ====================================
        // PRODUCT IMPRESSION TRACKING
        // ====================================

        trackProductImpressions(

            $conn,

            $results,

            'normal',

            $searchId
        );

    } catch (Throwable $e) {

        $error =
            "Unable to retrieve products. Please try again.";

        error_log($e->getMessage());
    }
}

function escape($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Explore Fashion | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=25">
<?php require __DIR__ . "/includes/analytics_loader.php"; ?>
</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="explore-page">

    <div class="explore-heading">

        <span class="section-label">

            DISCOVER LOCAL FASHION

        </span>

        <h1>Find your next look.</h1>

        <p>

            Explore products available at local
            fashion stores.

        </p>

    </div>

    <form class="explore-search" method="GET">

        <div class="search-field">

            <label for="keyword">Product</label>

            <input type="text"
                   id="keyword"
                   name="keyword"
                   placeholder="e.g. Black T-Shirt"
                   value="<?= escape($keyword) ?>"
                   required>

        </div>

        <div class="search-field">

            <label for="area">Location</label>

            <input type="text"
                   id="area"
                   name="area"
                   placeholder="Enter your area"
                   value="<?= escape($area) ?>">

        </div>

        <button type="submit"
                name="search"
                value="1">

            Search Products

        </button>

    </form>

    <?php if ($error !== ""): ?>

        <div class="explore-empty">

            <h3><?= escape($error) ?></h3>

        </div>

    <?php elseif ($searched): ?>

        <div class="results-heading">

            <h2>Search results</h2>

            <p>

                <?= count($results) ?>
                matching products found

            </p>

        </div>

        <?php if (count($results) > 0): ?>

            <div class="product-grid">

                <?php foreach ($results as $row): ?>

                    <article class="product-card">

                        <!-- PRODUCT PHOTOGRAPH -->

                        <div class="search-product-image">

                            <?php if (
                                !empty($row['image_path']) &&
                                preg_match(
                                    '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
                                    $row['image_path']
                                ) &&
                                is_file(
                                    __DIR__ . "/" .
                                    $row['image_path']
                                )
                            ): ?>

                                <img
                                    src="<?= escape(
                                        $row['image_path']
                                    ) ?>"
                                    alt="<?= escape(
                                        $row['product_name']
                                    ) ?>"
                                    loading="lazy">

                            <?php else: ?>

                                <div class="search-image-placeholder">

                                    <span>👕</span>

                                    <p>Image not available</p>

                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- PRODUCT INFORMATION -->

                        <span class="product-stock">

                            In stock

                        </span>

                        <h2>

                            <?= escape(
                                $row['product_name']
                            ) ?>

                        </h2>

                        <div class="product-price">

                            <?php if ($row['price'] !== null): ?>

                                ₹<?= number_format(
                                    (float)$row['price'],
                                    2
                                ) ?>

                            <?php else: ?>

                                Contact store for price

                            <?php endif; ?>

                        </div>

                        <p class="product-shop">

                            <?= escape(
                                $row['shop_name']
                            ) ?>

                        </p>

                        <hr>

                        <p>

                            <b>Colours:</b>

                            <?= escape($row['colors']) ?>

                        </p>

                        <p>

                            <b>Sizes:</b>

                            <?= escape($row['sizes']) ?>

                        </p>

                        <p>

                            <b>Available quantity:</b>

                            <?= escape($row['quantity']) ?>

                        </p>

                        <p>

                            <b>Address:</b>

                            <?= escape($row['address']) ?>,

                            <?= escape($row['area']) ?>,

                            <?= escape($row['city']) ?>

                        </p>

                        <p>

                            <b>Phone:</b>

                            <?= escape($row['phone'] ?? '') ?>

                        </p>

                        <?php

                        $mapsLink =
                            $row['maps_link'] ?? '';

                        $scheme = parse_url(
                            $mapsLink,
                            PHP_URL_SCHEME
                        );

                        ?>

                        <?php if (
                            filter_var(
                                $mapsLink,
                                FILTER_VALIDATE_URL
                            )
                            && in_array(
                                strtolower((string)$scheme),
                                ['http', 'https'],
                                true
                            )
                        ): ?>

                            <a class="product-map-link"
                               href="<?= escape($mapsLink) ?>"
                               target="_blank"
                               rel="noopener noreferrer">

                                View Store Location ↗

                            </a>

                        <?php endif; ?>


                        <!-- FIND SIMILAR PRODUCTS BUTTON -->

                        <a
                            href="recommendations.php?id=<?= (int)$row['inventory_id'] ?>"
                            class="find-similar-btn">

                            ✦ Find Similar Products →

                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="explore-empty">

                <h2>No matching products found</h2>

                <p>

                    Try a different product name
                    or search without specifying an area.

                </p>

            </div>

        <?php endif; ?>

    <?php else: ?>

        <div class="explore-empty">

            <h2>Discover something new</h2>

            <p>

                Enter a product name to start exploring
                local fashion stores.

            </p>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
