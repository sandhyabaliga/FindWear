
<?php

session_start();

require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../includes/shop_analytics.php";

$base = "../";

// Allow only logged-in shop owners
if (
    empty($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'shop_owner'
) {
    header("Location: ../login.php");
    exit;
}

header("Cache-Control: no-store");

$ownerId = (int)$_SESSION['id'];
$error = "";
$data = [];

function escape($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

try {

    // Verify current account status
    $stmt = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND role = 'shop_owner'
        AND status = 'active'
        LIMIT 1
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $account = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$account) {
        http_response_code(403);
        exit("Access denied. Your account is not active.");
    }

    // Retrieve owner's shop information
    $stmt = $conn->prepare("
        SELECT name
        FROM shops
        WHERE owner_id = ?
        ORDER BY id ASC
    ");

    $stmt->bind_param("i", $ownerId);
    $stmt->execute();

    $result = $stmt->get_result();
    $shopNames = [];

    while ($row = $result->fetch_assoc()) {
        $shopNames[] = $row['name'];
    }

    $stmt->close();

    $shopName = !empty($shopNames)
        ? implode(", ", $shopNames)
        : "Your Store";

    // Fetch analytics
    $data = getShopAnalytics(
        $conn,
        $ownerId
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    $error = "Unable to load analytics. Please try again.";
}


// Prepare seven-day chart
$dailyCounts = [];

foreach (($data['daily_activity'] ?? []) as $row) {

    $dailyCounts[$row['activity_date']] =
        (int)$row['total_events'];
}

$chartDays = [];

// Use the database date to match SQL aggregation
if (!$error) {

    try {

        $dateResult = $conn->query(
            "SELECT CURDATE() AS today"
        );

        $today = new DateTimeImmutable(
            $dateResult->fetch_assoc()['today']
        );

        for ($i = 6; $i >= 0; $i--) {

            $day = $today->modify("-$i days");

            $date = $day->format("Y-m-d");

            $chartDays[] = [
                'label' => $day->format("D"),
                'date' => $day->format("d M"),
                'total' => $dailyCounts[$date] ?? 0
            ];
        }

    } catch (Throwable $e) {

        error_log($e->getMessage());

        $error = "Unable to prepare analytics chart.";
    }
}

$maxDaily = max(
    1,
    ...array_column($chartDays, 'total')
);


// Prepare discovery source statistics
$sourceLabels = [
    'normal' => 'Normal Search',
    'ai' => 'AI Search',
    'visual' => 'Visual Search',
    'recommendation' => 'Recommendations'
];

$sourceCounts = [
    'normal' => 0,
    'ai' => 0,
    'visual' => 0,
    'recommendation' => 0
];

foreach (($data['search_sources'] ?? []) as $row) {

    if (isset($sourceCounts[$row['source']])) {

        $sourceCounts[$row['source']] =
            (int)$row['total'];
    }
}

$totalDiscovery = array_sum($sourceCounts);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Shop Analytics | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=27">

</head>

<body class="fw-home">

<?php include __DIR__ . "/../navbar.php"; ?>

<main class="business-analytics-page">

    <a href="dashboard.php"
       class="analytics-back">

        ← Back to Dashboard

    </a>

    <section class="analytics-hero">

        <span class="section-label">

            FINDWEAR BUSINESS INTELLIGENCE

        </span>

        <h1>Shop Analytics</h1>

        <p>
            Understand how customers discover
            and interact with your products.
        </p>

        <div class="analytics-store-name">

            <?= escape($shopName ?? "Your Store") ?>

        </div>

    </section>

    <?php if ($error): ?>

        <div class="shop-error">
            <?= escape($error) ?>
        </div>

    <?php else: ?>

        <div class="analytics-period">
            Overview · All-time statistics
        </div>

        <!-- KPI CARDS -->

        <section class="analytics-kpi-grid">

            <div class="analytics-kpi">

                <span class="analytics-kpi-icon">◎</span>

                <span>Search Impressions</span>

                <strong>
                    <?= number_format($data['impression']) ?>
                </strong>

                <small>Products returned in searches</small>

            </div>

            <div class="analytics-kpi">

                <span class="analytics-kpi-icon">✦</span>

                <span>Recommendation Impressions</span>

                <strong>
                    <?= number_format(
                        $data['recommendation_impression']
                    ) ?>
                </strong>

                <small>Products returned in recommendations</small>

            </div>

            <div class="analytics-kpi">

                <span class="analytics-kpi-icon">↗</span>

                <span>Recommendation Clicks</span>

                <strong>
                    <?= number_format(
                        $data['recommendation_click']
                    ) ?>
                </strong>

                <small>Similar product exploration</small>

            </div>

            <div class="analytics-kpi">

                <span class="analytics-kpi-icon">⌖</span>

                <span>Directions Clicks</span>

                <strong>
                    <?= number_format(
                        $data['directions_click']
                    ) ?>
                </strong>

                <small>Store location interest</small>

            </div>

        </section>


        <!-- INVENTORY OVERVIEW -->

        <section class="analytics-inventory-grid">

            <div class="analytics-inventory-card">

                <span>Total Inventory Listings</span>

                <strong>
                    <?= $data['total_products'] ?>
                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>In Stock</span>

                <strong class="analytics-positive">
                    <?= $data['in_stock'] ?>
                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Out of Stock</span>

                <strong class="analytics-negative">
                    <?= $data['out_of_stock'] ?>
                </strong>

            </div>

        </section>


        <!-- CHARTS -->

        <section class="analytics-chart-grid">

            <article class="analytics-panel">

                <h2>Customer Activity</h2>

                <p>All recorded events · Last 7 days</p>

                <div class="analytics-bar-chart">

                    <?php foreach ($chartDays as $day): ?>

                        <?php

                        $height =
                            ($day['total'] / $maxDaily)
                            * 100;

                        ?>

                        <div class="analytics-bar-column">

                            <strong>
                                <?= $day['total'] ?>
                            </strong>

                            <div class="analytics-bar-track">

                                <div
                                    class="analytics-bar-fill"
                                    style="height: <?= $height ?>%">
                                </div>

                            </div>

                            <span>
                                <?= escape($day['label']) ?>
                            </span>

                            <small>
                                <?= escape($day['date']) ?>
                            </small>

                        </div>

                    <?php endforeach; ?>

                </div>

            </article>


            <article class="analytics-panel">

                <h2>Discovery Sources</h2>

                <p>How your products are discovered</p>

                <?php foreach ($sourceCounts as $key => $total): ?>

                    <?php

                    $percentage = $totalDiscovery > 0

                        ? ($total / $totalDiscovery) * 100

                        : 0;

                    ?>

                    <div class="analytics-source">

                        <div class="analytics-source-label">

                            <span>
                                <?= escape($sourceLabels[$key]) ?>
                            </span>

                            <strong>
                                <?= $total ?>

                                (<?= number_format(
                                    $percentage,
                                    1
                                ) ?>%)
                            </strong>

                        </div>

                        <div class="analytics-progress-track">

                            <div
                                class="analytics-progress-fill"
                                style="width: <?= $percentage ?>%">
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </article>

        </section>


        <!-- TOP PRODUCTS -->

        <section class="analytics-panel">

            <h2>Top-performing Products</h2>

            <p>
                Top 5 products ranked by search impressions
            </p>

            <?php if (empty($data['top_products'])): ?>

                <div class="analytics-empty">

                    No product activity recorded yet.

                    Analytics will appear when customers
                    discover your products.

                </div>

            <?php else: ?>

                <div class="analytics-table-wrapper">

                    <table class="analytics-table">

                        <thead>

                            <tr>
                                <th>Rank</th>
                                <th>Product</th>
                                <th>Search Impressions</th>
                                <th>Recommendation Impressions</th>
                                <th>Similar Clicks</th>
                                <th>Directions Clicks</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $data['top_products']
                                as $rank => $product
                            ): ?>

                                <tr>

                                    <td>
                                        <?= $rank + 1 ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= escape(
                                                $product['product_name']
                                            ) ?>
                                        </strong>

                                    </td>

                                    <td>
                                        <?= (int)$product['impressions'] ?>
                                    </td>

                                    <td>
                                        <?= (int)$product[
                                            'recommendation_impressions'
                                        ] ?>
                                    </td>

                                    <td>
                                        <?= (int)$product[
                                            'recommendation_clicks'
                                        ] ?>
                                    </td>

                                    <td>
                                        <?= (int)$product[
                                            'directions_clicks'
                                        ] ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <p class="analytics-disclaimer">

            Analytics are based on recorded product
            impressions and customer interactions.
            These statistics do not represent unique
            visitors, confirmed store visits,
            purchases or sales revenue.

        </p>

    <?php endif; ?>

</main>

</body>
</html>
