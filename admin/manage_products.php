
<?php
session_start();
require_once "../db.php";

// Allow only administrators
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'admin') {

    header("Location: ../login.php");
    exit();
}

$products = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['product_message'] ?? '';
$error = $_SESSION['product_error'] ?? '';

unset($_SESSION['product_message']);
unset($_SESSION['product_error']);

// Retrieve products with inventory counts
$sql = "
    SELECT
        p.id,
        p.name AS product_name,
        c.name AS category_name,
        p.gender,
        (
            SELECT COUNT(*)
            FROM inventory i
            WHERE i.product_id = p.id
        ) AS inventory_count
    FROM products p
    JOIN categories c
        ON p.category_id = c.id
    ORDER BY p.id DESC
";

try {

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new RuntimeException("Query failed");
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }

} catch (Throwable $e) {

    $error = "Unable to retrieve products.";
    error_log($e->getMessage());

}

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$base = "../";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Products | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=10">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="admin-page">

    <a href="dashboard.php" class="admin-back">
        &larr; Back to Dashboard
    </a>

    <div class="admin-heading">

        <span class="section-label">
            CATALOGUE MANAGEMENT
        </span>

        <h1>Manage products</h1>

        <p>
            Manage the central FindWear product catalogue.
        </p>

    </div>

    <div class="catalogue-toolbar">

        <div class="admin-summary">

            <span>Total products</span>

            <h2><?= count($products) ?></h2>

        </div>

        <a href="add_product.php"
           class="catalogue-add-btn">

            + Add Product

        </a>

    </div>

    <?php if ($message !== ''): ?>

    <div class="auth-success">
        <?= escape($message) ?>
    </div>

<?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="shop-error">
            <?= escape($error) ?>
        </div>

    <?php endif; ?>

    <section class="admin-panel">

        <h2>Product catalogue</h2>

        <div class="table-wrap">

            <table class="admin-table">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Gender</th>
                        <th>Inventory Listings</th>
                        <th>Status</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($products as $row): ?>

                    <tr>

                        <td>
                            #<?= (int) $row['id'] ?>
                        </td>

                        <td>
                            <strong>
                                <?= escape($row['product_name']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= escape($row['category_name']) ?>
                        </td>

                        <td>
                            <?= escape(ucfirst($row['gender'])) ?>
                        </td>

                        <td>
                            <?= (int) $row['inventory_count'] ?>
                        </td>

                        <td>

                            <?php if ($row['inventory_count'] > 0): ?>

                                <span class="catalogue-protected">
                                    In use
                                </span>

                            <?php else: ?>

    <form method="POST"
          action="delete_product.php"
          onsubmit="return confirm('Delete this product permanently?');">

        <input type="hidden"
               name="product_id"
               value="<?= (int) $row['id'] ?>">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape($_SESSION['csrf_token']) ?>">

        <button type="submit"
                class="catalogue-delete-btn">
            Delete
        </button>

    </form>

<?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
