
<?php

session_start();

$base = "../";

// Only administrators are allowed
if (
    empty($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

header("Cache-Control: no-store");

require_once __DIR__ . "/../db.php";

require_once __DIR__ .
    "/../includes/admin_analytics.php";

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

    $data = getAdminAnalytics($conn);

} catch (Throwable $e) {

    error_log($e->getMessage());

    if ($e->getMessage() === "Access denied.") {

        http_response_code(403);
        exit("Access denied.");
    }

    $error = "Unable to load platform analytics.";
}


// ========================================
// PREPARE SEARCH METHOD STATISTICS
// ========================================

$methodLabels = [
    'normal' => 'Normal Search',
    'ai' => 'AI Search',
    'visual' => 'Visual Search'
];

$methods = [];

foreach ($methodLabels as $key => $label) {

    $methods[$key] = [
        'total_searches' => 0,
        'total_results' => 0,
        'zero_results' => 0,
        'average_response_ms' => null
    ];
}

foreach (($data['search_methods'] ?? []) as $row) {

    if (isset($methods[$row['search_type']])) {

        $methods[$row['search_type']] = $row;
    }
}

$totalSearches = (int)(
    $data['total_searches'] ?? 0
);

$zeroResultSearches = (int)(
    $data['zero_result_searches'] ?? 0
);

$zeroResultRate = $totalSearches > 0
    ? ($zeroResultSearches / $totalSearches) * 100
    : 0;

$totalClicks =
    ($data['recommendation_click'] ?? 0) +
    ($data['directions_click'] ?? 0);


// ========================================
// PREPARE SEVEN-DAY ACTIVITY CHART
// ========================================

$dailyCounts = [];

foreach (($data['daily_activity'] ?? []) as $row) {

    $dailyCounts[$row['activity_date']] =
        (int)$row['total_searches'];
}

$chartDays = [];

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


// ========================================
// DASHBOARD KPI CARDS
// ========================================

$kpis = [

    [
        'label' => 'Total Users',
        'value' => $data['total_users'] ?? 0,
        'icon' => '♙',
        'description' => 'Registered platform accounts'
    ],

    [
        'label' => 'Registered Shops',
        'value' => $data['total_shops'] ?? 0,
        'icon' => '⌂',
        'description' => 'All registered retail shops'
    ],

    [
        'label' => 'Inventory Listings',
        'value' => $data['total_inventory'] ?? 0,
        'icon' => '▦',
        'description' => 'Products listed across stores'
    ],

    [
        'label' => 'Total Searches',
        'value' => $totalSearches,
        'icon' => '⌕',
        'description' => 'All recorded search methods'
    ],

    [
        'label' => 'Search Impressions',
        'value' => $data['impression'] ?? 0,
        'icon' => '◎',
        'description' => 'Products returned in searches'
    ],

    [
        'label' => 'Recommendation Impressions',
        'value' =>
            $data['recommendation_impression'] ?? 0,
        'icon' => '✦',
        'description' => 'Recommended products returned'
    ],

    [
        'label' => 'Customer Clicks',
        'value' => $totalClicks,
        'icon' => '↗',
        'description' => 'Recommendation and location clicks'
    ],

    [
        'label' => 'Zero-result Searches',
        'value' => $zeroResultSearches,
        'icon' => '!',
        'description' =>
            number_format($zeroResultRate, 1)
            . '% of recorded searches'
    ]
];

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Analytics | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=27">

</head>

<body class="fw-home">

<?php include __DIR__ . "/../navbar.php"; ?>

<main class="business-analytics-page">

    <a href="dashboard.php"
       class="analytics-back">

        ← Back to Admin Dashboard

    </a>

    <section class="analytics-hero">

        <span class="section-label">

            FINDWEAR PLATFORM INTELLIGENCE

        </span>

        <h1>Admin Analytics</h1>

        <p>
            Monitor platform performance,
            customer discovery trends and
            retail engagement.
        </p>

        <div class="analytics-store-name">

            Administrator Overview

        </div>

    </section>


    <?php if ($error): ?>

        <div class="shop-error">

            <?= escape($error) ?>

        </div>

    <?php else: ?>


        <div class="analytics-period">

            Platform overview · All-time statistics

        </div>


        <!-- KPI CARDS -->

        <section class="analytics-kpi-grid">

            <?php foreach ($kpis as $kpi): ?>

                <div class="analytics-kpi">

                    <span class="analytics-kpi-icon">

                        <?= escape($kpi['icon']) ?>

                    </span>

                    <span>

                        <?= escape($kpi['label']) ?>

                    </span>

                    <strong>

                        <?= number_format(
                            (int)$kpi['value']
                        ) ?>

                    </strong>

                    <small>

                        <?= escape(
                            $kpi['description']
                        ) ?>

                    </small>

                </div>

            <?php endforeach; ?>

        </section>


        <!-- PLATFORM STATISTICS -->

        <section class="analytics-inventory-grid">

            <div class="analytics-inventory-card">

                <span>Registered Customers</span>

                <strong>

                    <?= $data['customers'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Shop Owner Accounts</span>

                <strong>

                    <?= $data['shop_owners'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Active Accounts</span>

                <strong class="analytics-positive">

                    <?= $data['active_users'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Approved Shops</span>

                <strong class="analytics-positive">

                    <?= $data['approved_shops'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Pending Shops</span>

                <strong>

                    <?= $data['pending_shops'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Product Catalogue</span>

                <strong>

                    <?= $data['total_products'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>In-stock Listings</span>

                <strong class="analytics-positive">

                    <?= $data['in_stock'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Recommendation Clicks</span>

                <strong>

                    <?= $data['recommendation_click'] ?>

                </strong>

            </div>

            <div class="analytics-inventory-card">

                <span>Directions Clicks</span>

                <strong>

                    <?= $data['directions_click'] ?>

                </strong>

            </div>

        </section>


        <!-- PLATFORM ACTIVITY CHARTS -->

        <section class="analytics-chart-grid">

            <article class="analytics-panel">

                <h2>Platform Search Activity</h2>

                <p>Recorded searches · Last 7 days</p>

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

                <h2>Search Method Usage</h2>

                <p>Distribution of recorded searches</p>

                <?php foreach ($methods as $key => $method): ?>

                    <?php

                    $count = (int)$method['total_searches'];

                    $percentage = $totalSearches > 0

                        ? ($count / $totalSearches) * 100

                        : 0;

                    ?>

                    <div class="analytics-source">

                        <div class="analytics-source-label">

                            <span>

                                <?= escape(
                                    $methodLabels[$key]
                                ) ?>

                            </span>

                            <strong>

                                <?= $count ?>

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


        <!-- SEARCH METHOD PERFORMANCE -->

        <section class="analytics-panel"
                 style="margin-bottom: 26px;">

            <h2>Search Method Performance</h2>

            <p>
                Search volume, returned results
                and measured processing time
            </p>

            <div class="analytics-table-wrapper">

                <table class="analytics-table">

                    <thead>

                        <tr>

                            <th>Search Method</th>

                            <th>Total Searches</th>

                            <th>Returned Results</th>

                            <th>Zero Results</th>

                            <th>Average Response Time</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($methods as $key => $method): ?>

                            <tr>

                                <td>

                                    <strong>

                                        <?= escape(
                                            $methodLabels[$key]
                                        ) ?>

                                    </strong>

                                </td>

                                <td>

                                    <?= (int)$method['total_searches'] ?>

                                </td>

                                <td>

                                    <?= (int)$method['total_results'] ?>

                                </td>

                                <td>

                                    <?= (int)$method['zero_results'] ?>

                                </td>

                                <td>

                                    <?php if (
                                        $method['average_response_ms']
                                        !== null
                                    ): ?>

                                        <?= number_format(
                                            (float)$method[
                                                'average_response_ms'
                                            ],
                                            2
                                        ) ?> ms

                                    <?php else: ?>

                                        Not available

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- SEARCH DEMAND ANALYSIS -->

        <section class="analytics-chart-grid">

            <article class="analytics-panel">

                <h2>Popular Search Keywords</h2>

                <p>Most frequently recorded product keywords</p>

                <?php if (
                    empty($data['popular_keywords'])
                ): ?>

                    <div class="analytics-empty">

                        No search keywords recorded yet.

                    </div>

                <?php else: ?>

                    <?php

                    $maxKeyword = max(
                        1,
                        (int)$data[
                            'popular_keywords'
                        ][0]['total_searches']
                    );

                    ?>

                    <?php foreach (
                        $data['popular_keywords'] as $item
                    ): ?>

                        <?php

                        $count = (int)$item['total_searches'];

                        $width =
                            ($count / $maxKeyword) * 100;

                        ?>

                        <div class="analytics-source">

                            <div class="analytics-source-label">

                                <span>

                                    <?= escape(
                                        ucfirst($item['keyword'])
                                    ) ?>

                                </span>

                                <strong>

                                    <?= $count ?>

                                </strong>

                            </div>

                            <div class="analytics-progress-track">

                                <div
                                    class="analytics-progress-fill"
                                    style="width: <?= $width ?>%">
                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </article>


            <article class="analytics-panel">

                <h2>Potential Inventory Gaps</h2>

                <p>
                    Product keywords associated
                    with zero-result searches
                </p>

                <?php if (
                    empty($data['zero_result_keywords'])
                ): ?>

                    <div class="analytics-empty">

                        No zero-result keywords recorded.

                    </div>

                <?php else: ?>

                    <?php foreach (
                        $data['zero_result_keywords'] as $item
                    ): ?>

                        <div class="analytics-source">

                            <div class="analytics-source-label">

                                <span>

                                    <?= escape(
                                        ucfirst($item['keyword'])
                                    ) ?>

                                </span>

                                <strong
                                    class="analytics-negative">

                                    <?= (int)$item['total_searches'] ?>

                                    searches

                                </strong>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

                <small class="analytics-disclaimer">

                    Zero results may indicate unavailable
                    inventory, restrictive filters or
                    search matching limitations.

                </small>

            </article>

        </section>


        <!-- TOP PERFORMING SHOPS -->

        <section class="analytics-panel">

            <h2>Top-performing Shops</h2>

            <p>Retailers ranked by search impressions</p>

            <?php if (empty($data['top_shops'])): ?>

                <div class="analytics-empty">

                    No shop interactions recorded yet.

                </div>

            <?php else: ?>

                <div class="analytics-table-wrapper">

                    <table class="analytics-table">

                        <thead>

                            <tr>

                                <th>Rank</th>

                                <th>Shop Name</th>

                                <th>Search Impressions</th>

                                <th>Recommendation Impressions</th>

                                <th>Total Clicks</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $data['top_shops'] as $rank => $shop
                            ): ?>

                                <tr>

                                    <td>

                                        <?= $rank + 1 ?>

                                    </td>

                                    <td>

                                        <strong>

                                            <?= escape(
                                                $shop['shop_name']
                                            ) ?>

                                        </strong>

                                    </td>

                                    <td>

                                        <?= (int)$shop['impressions'] ?>

                                    </td>

                                    <td>

                                        <?= (int)$shop[
                                            'recommendation_impressions'
                                        ] ?>

                                    </td>

                                    <td>

                                        <?= (int)$shop['total_clicks'] ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <p class="analytics-disclaimer">

            FindWear analytics represent recorded
            searches, product impressions and
            customer interactions.

            They do not represent unique visitors,
            confirmed purchases or sales revenue.

            Response times reflect measured backend
            processing and may differ across
            search methods.

        </p>

    <?php endif; ?>

</main>

</body>

</html>
