
<?php

session_start();

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/ai/search_intent.php";
require_once __DIR__ . "/ai/product_search.php";
require_once __DIR__ . "/includes/analytics.php";

$query = "";
$filters = [];
$products = [];
$error = "";
$searched = false;
$searchId = null;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

// Handle AI search
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedQuery = $_POST['query'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    $query = is_string($submittedQuery)
        ? trim($submittedQuery)
        : '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh.";

    } elseif ($query === '' || strlen($query) > 500) {

        $error = "Enter a valid fashion search.";

    } elseif (
        time() - ($_SESSION['last_ai_search'] ?? 0) < 5
    ) {

        $error = "Please allow a few seconds between searches.";

    } else {

        $_SESSION['last_ai_search'] = time();

        $searched = true;

        // Start measuring AI search time
        $startTime = microtime(true);

        try {

            // Extract search requirements using Gemini
            $filters = extractSearchIntent($query);

            // Retrieve matching database products
            $products = searchProducts($conn, $filters);


            // ====================================
            // AI SEARCH ANALYTICS
            // ====================================

            $responseTimeMs = (
                microtime(true) - $startTime
            ) * 1000;

            $searchId = trackSearch(

                $conn,

                'ai',

                $filters,

                count($products),

                $responseTimeMs
            );
            saveCustomerSearch(
    'ai',
    $filters,
    count($products)
);


            // ====================================
            // PRODUCT IMPRESSION TRACKING
            // ====================================

            trackProductImpressions(

                $conn,

                $products,

                'ai',

                $searchId
            );

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $error =
                "AI search could not process your request. "
                . "Try a different fashion query or use normal search.";
        }
    }
}

function escape($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$filterLabels = [
    'product' => 'Product',
    'color' => 'Colour',
    'max_price' => 'Budget',
    'location' => 'Location',
    'size' => 'Size',
    'gender' => 'Gender'
];

$base = "";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>AI Search | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=25">
<?php 
require __DIR__ . "/includes/analytics_loader.php";
require_once __DIR__ . "/includes/customer_history.php";
?>
</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="ai-search-page">

    <section class="ai-search-hero">

        <span class="section-label">

            ✦ INTELLIGENT FASHION DISCOVERY

        </span>

        <h1>Find your style.</h1>

        <h1 class="ai-accent">

            Just ask.

        </h1>

        <p>

            Describe what you are looking for in your
            own words. Our AI will find matching fashion
            products from local stores.

        </p>

        <form method="POST"
              id="ai-search-form"
              class="ai-search-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">

            <textarea
                name="query"
                id="ai-query"
                maxlength="500"
                placeholder="Find me black T-shirts under ₹500 near Manipal..."
                required><?= escape($query) ?></textarea>

            <div class="ai-form-bottom">

                <span id="character-count">

                    <?= strlen($query) ?>/500

                </span>

                <button type="submit"
                        id="ai-submit-btn">

                    ✦ Search with AI

                </button>

            </div>

        </form>

        <div class="ai-examples">

            <span>Try searching:</span>

            <button type="button"
                    class="ai-example">

                Black T-shirts under ₹500

            </button>

            <button type="button"
                    class="ai-example">

                Women's dresses in Udupi

            </button>

            <button type="button"
                    class="ai-example">

                Blue jeans in size M

            </button>

        </div>

        <p class="ai-disclaimer">

            Powered by Gemini AI · Results from local
            store inventory

        </p>

        <p class="ai-disclaimer">

            Search queries are processed by Google Gemini.
            Avoid entering personal information.

        </p>

        <p class="ai-disclaimer">

            Extracted fashion search filters and result
            statistics may be recorded for business analytics.

        </p>

        <div id="ai-loading"
             class="ai-loading"
             hidden>

            <span class="ai-spinner"></span>

            Understanding your search...

        </div>

    </section>

    <?php if ($error !== ''): ?>

        <div class="shop-error">

            <?= escape($error) ?>

            <a href="index.php">

                Use normal search

            </a>

        </div>

    <?php endif; ?>

    <?php if ($searched && $error === ''): ?>

        <section class="ai-results">

            <div class="ai-filter-panel">

                <h3>✦ AI understood your search</h3>

                <div class="ai-filter-list">

                    <?php foreach ($filters as $key => $value): ?>

                        <?php if ($value !== null): ?>

                            <span class="ai-filter-chip">

                                <?= escape(
                                    $filterLabels[$key] ?? $key
                                ) ?>:

                                <?php if ($key === 'max_price'): ?>

                                    Up to ₹<?= escape($value) ?>

                                <?php else: ?>

                                    <?= escape(ucfirst((string)$value)) ?>

                                <?php endif; ?>

                            </span>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>

            </div>

            <h2>Search results</h2>

            <p class="ai-result-count">

                <?= count($products) ?> matching listings found

            </p>

            <?php if (empty($products)): ?>

                <div class="admin-panel ai-empty">

                    <h2>No matching products found</h2>

                    <p>

                        Try increasing your budget,
                        removing a filter or searching
                        in another location.

                    </p>

                </div>

            <?php else: ?>

                <div class="ai-product-grid">

                    <?php foreach ($products as $item): ?>

                        <article class="product-card ai-product-card">

                            <!-- PRODUCT PHOTOGRAPH -->

                            <div class="search-product-image">

                                <?php if (
                                    !empty($item['image_path']) &&
                                    preg_match(
                                        '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
                                        $item['image_path']
                                    ) &&
                                    is_file(
                                        __DIR__ . "/" . $item['image_path']
                                    )
                                ): ?>

                                    <img
                                        src="<?= escape($item['image_path']) ?>"
                                        alt="<?= escape($item['product_name']) ?>"
                                        loading="lazy">

                                <?php else: ?>

                                    <div class="search-image-placeholder">

                                        <span>👕</span>

                                        <p>Image not available</p>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- PRODUCT INFORMATION -->

                            <span class="catalogue-protected">

                                In Stock

                            </span>

                            <h2>

                                <?= escape($item['product_name']) ?>

                            </h2>

                            <div class="ai-product-price">

                                <?php if ($item['price'] !== null): ?>

                                    ₹<?= number_format(
                                        (float)$item['price'], 2
                                    ) ?>

                                <?php else: ?>

                                    Contact store for price

                                <?php endif; ?>

                            </div>

                            <h3>

                                <?= escape($item['shop_name']) ?>

                            </h3>

                            <p>

                                <?= escape($item['area']) ?>,
                                <?= escape($item['city']) ?>

                            </p>

                            <hr>

                            <p>

                                <strong>Colours:</strong>

                                <?= escape($item['colors']) ?>

                            </p>

                            <p>

                                <strong>Sizes:</strong>

                                <?= escape($item['sizes']) ?>

                            </p>

                            <p>

                                <strong>Available quantity:</strong>

                                <?= (int)$item['quantity'] ?>

                            </p>

                            <p>

                                <strong>Address:</strong>

                                <?= escape($item['address']) ?>

                            </p>

                            <?php if (!empty($item['phone'])): ?>

                                <p>

                                    <strong>Phone:</strong>

                                    <?= escape($item['phone']) ?>

                                </p>

                            <?php endif; ?>

                            <?php if (
                                is_numeric($item['latitude'] ?? null) &&
                                is_numeric($item['longitude'] ?? null) &&
                                abs((float)$item['latitude']) <= 90 &&
                                abs((float)$item['longitude']) <= 180
                            ): ?>

                                <a class="catalogue-add-btn"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= urlencode(
                                       $item['latitude'] . ',' .
                                       $item['longitude']
                                   ) ?>">

                                    Get Directions ↗

                                </a>

                            <?php endif; ?>


                            <!-- FIND SIMILAR PRODUCTS BUTTON -->

                            <a
                                href="recommendations.php?id=<?= (int)$item['inventory_id'] ?>"
                                class="find-similar-btn">

                                ✦ Find Similar Products →

                            </a>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

<script>

const queryInput =
    document.getElementById("ai-query");

const characterCount =
    document.getElementById("character-count");

const searchForm =
    document.getElementById("ai-search-form");

const submitButton =
    document.getElementById("ai-submit-btn");

function updateCount() {

    characterCount.textContent =
        queryInput.value.length + "/500";
}

queryInput.addEventListener(
    "input",
    updateCount
);

updateCount();

document.querySelectorAll(".ai-example")
    .forEach(function (button) {

        button.addEventListener(
            "click",
            function () {

                queryInput.value =
                    this.textContent.trim();

                updateCount();

                queryInput.focus();
            }
        );
    });

searchForm.addEventListener(
    "submit",
    function () {

        submitButton.disabled = true;

        submitButton.textContent =
            "Searching...";

        document.getElementById(
            "ai-loading"
        ).hidden = false;
    }
);

</script>

</body>
</html>
