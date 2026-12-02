
<?php

session_start();

require_once __DIR__ .
    "/includes/customer_history.php";

$base = "";

// Allow only logged-in customers
if (
    empty($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'customer'
) {

    header("Location: login.php");
    exit;
}

header("Cache-Control: no-store");

$error = "";
$success = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

function escape($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// Handle clear history request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $token
        )
    ) {

        $error = "Invalid request. Please try again.";

    } elseif (
        ($_POST['action'] ?? '') === 'clear_history'
    ) {

        clearCustomerSearchHistory();

        header(
            "Location: search_history.php?cleared=1"
        );

        exit;
    }
}

if (($_GET['cleared'] ?? '') === '1') {

    $success = "Your search history has been cleared.";
}


// Retrieve history
$history = getCustomerSearchHistory();


// Search method labels
$methodLabels = [

    'normal' => 'Normal Search',

    'ai' => 'AI Search',

    'visual' => 'Visual Search'
];

$methodIcons = [

    'normal' => '⌕',

    'ai' => '✦',

    'visual' => '📷'
];


// Count searches by method
$normalCount = 0;

$aiCount = 0;

$visualCount = 0;

foreach ($history as $entry) {

    switch ($entry['search_type']) {

        case 'normal':
            $normalCount++;
            break;

        case 'ai':
            $aiCount++;
            break;

        case 'visual':
            $visualCount++;
            break;
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Recent Searches | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=26">

</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="history-page">

    <section class="history-hero">

        <span class="section-label">

            YOUR FASHION JOURNEY

        </span>

        <h1>Your Recent Searches</h1>

        <p>

            Rediscover the styles you were looking for
            and continue exploring local fashion.

        </p>

    </section>


    <?php if ($error): ?>

        <div class="shop-error">

            <?= escape($error) ?>

        </div>

    <?php endif; ?>


    <?php if ($success): ?>

        <div class="history-success">

            <?= escape($success) ?>

        </div>

    <?php endif; ?>


    <!-- Search statistics -->

    <section class="history-stats">

        <div class="history-stat-card">

            <span>Total Searches</span>

            <strong>

                <?= count($history) ?>

            </strong>

        </div>

        <div class="history-stat-card">

            <span>Normal Search</span>

            <strong>

                <?= $normalCount ?>

            </strong>

        </div>

        <div class="history-stat-card">

            <span>AI Search</span>

            <strong>

                <?= $aiCount ?>

            </strong>

        </div>

        <div class="history-stat-card">

            <span>Visual Search</span>

            <strong>

                <?= $visualCount ?>

            </strong>

        </div>

    </section>


    <section class="history-content">

        <div class="history-heading">

            <div>

                <h2>Search Activity</h2>

                <p>Your latest 20 searches</p>

            </div>

            <?php if (!empty($history)): ?>

                <form method="POST"
                      onsubmit="return confirm(
                          'Clear your recent search history?'
                      );">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= escape(
                               $_SESSION['csrf_token']
                           ) ?>">

                    <input type="hidden"
                           name="action"
                           value="clear_history">

                    <button type="submit"
                            class="history-clear-btn">

                        Clear History

                    </button>

                </form>

            <?php endif; ?>

        </div>


        <?php if (empty($history)): ?>

            <div class="history-empty">

                <div class="history-empty-icon">

                    ⌕

                </div>

                <h2>No recent searches yet</h2>

                <p>

                    Start exploring local fashion.
                    Your recent searches will appear here.

                </p>

                <a href="index.php"
                   class="history-search-btn">

                    Start Exploring →

                </a>

            </div>

        <?php else: ?>

            <div class="history-list">

                <?php foreach ($history as $entry): ?>

                    <?php

                    $type = $entry['search_type'];

                    $filters = $entry['filters'] ?? [];

                    $product =
                        $filters['product'] ?? '';

                    $location =
                        $filters['location'] ?? '';

                    $title = $product !== ''
                        ? $product
                        : 'Fashion Search';

                    if ($type === 'visual') {

                        $title =
                            'Visual Product Discovery';
                    }

                    if (
                        $type === 'ai' &&
                        $product === ''
                    ) {

                        $title =
                            'AI Fashion Discovery';
                    }


                    // Build search-again URL
                    if ($type === 'normal') {

                        $searchUrl = "search.php?"
    . http_build_query([
        'keyword' => $product,
        'area' => $location,
        'search' => 1
    ]);

                        $buttonLabel =
                            "Search Again";

                    } elseif ($type === 'ai') {

                        $searchUrl = "ai_search.php";

                        $buttonLabel =
                            "Open AI Search";

                    } else {

                        $searchUrl =
                            "visual_search.php";

                        $buttonLabel =
                            "Upload New Image";
                    }

                    ?>

                    <article class="history-card">

                        <div class="history-card-icon">

                            <?= escape(
                                $methodIcons[$type] ?? '⌕'
                            ) ?>

                        </div>

                        <div class="history-card-info">

                            <span class="history-method">

                                <?= escape(
                                    $methodLabels[$type]
                                    ?? 'Search'
                                ) ?>

                            </span>

                            <h3>

                                <?= escape($title) ?>

                            </h3>

                            <div class="history-filters">

                                <?php foreach (
                                    $filters as $key => $value
                                ): ?>

                                    <?php
                                    if ($key === 'product') {
                                        continue;
                                    }
                                    ?>

                                    <span>

                                        <?php if (
                                            $key === 'max_price'
                                        ): ?>

                                            Budget:

                                            ₹<?= escape($value) ?>

                                        <?php else: ?>

                                            <?= escape(
                                                ucfirst($key)
                                            ) ?>:

                                            <?= escape($value) ?>

                                        <?php endif; ?>

                                    </span>

                                <?php endforeach; ?>

                            </div>

                            <p class="history-meta">

                                <?= (int)$entry['result_count'] ?>

                                products found ·

                                <?= escape(
                                    $entry['searched_at']
                                ) ?>

                            </p>

                        </div>

                        <div class="history-actions">

                            <a href="<?= escape($searchUrl) ?>"
                               class="history-search-btn">

                                <?= escape($buttonLabel) ?> →

                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <p class="history-privacy">

        Your recent searches are stored temporarily
        in your current session. Original uploaded
        photographs and raw AI prompts are not
        retained by this history feature.

    </p>

</main>

</body>

</html>
