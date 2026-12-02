
<?php
session_start();
require_once "../db.php";

// Allow only shop owners
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'shop_owner') {

    header("Location: ../login.php");
    exit();
}

$owner_id = (int) $_SESSION['id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['inventory_message'] ?? '';
$error = $_SESSION['inventory_error'] ?? '';

unset($_SESSION['inventory_message']);
unset($_SESSION['inventory_error']);

// Retrieve owner's shop
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, is_approved
     FROM shops
     WHERE owner_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$shop = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

$inventory = [];
$totalQuantity = 0;
$outOfStock = 0;

if ($shop) {

    $shop_id = (int)$shop['id'];

    try {

        // Retrieve inventory with product details
        $stmt = mysqli_prepare(
            $conn,
            "SELECT
                i.id,
                p.name AS product_name,
                c.name AS category_name,
                i.quantity,
                i.price,
                i.sizes,
                i.colors,
                i.in_stock,
                i.image_path
             FROM inventory i
             JOIN products p
                 ON i.product_id = p.id
             JOIN categories c
                 ON p.category_id = c.id
             WHERE i.shop_id = ?
             ORDER BY p.name ASC"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $shop_id
        );

        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {

            $inventory[] = $row;

            $totalQuantity += (int)$row['quantity'];

            if ((int)$row['quantity'] === 0 ||
                (int)$row['in_stock'] === 0) {

                $outOfStock++;

            }
        }

        mysqli_stmt_close($stmt);

    } catch (Throwable $e) {

        $error = "Unable to retrieve inventory.";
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

$base = "../";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Inventory | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=19">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="admin-page">

    <a href="dashboard.php" class="admin-back">
        &larr; Back to Dashboard
    </a>

    <div class="admin-heading">

        <span class="section-label">
            INVENTORY MANAGEMENT
        </span>

        <h1>My inventory</h1>

        <p>
            Monitor and manage your store's products.
        </p>

    </div>

    <?php if (!$shop): ?>

        <div class="shop-error">

            Please register your store first.

        </div>

        <a href="add_shop.php"
           class="catalogue-add-btn">

            Register Store

        </a>

    <?php else: ?>

        <h3><?= escape($shop['name']) ?></h3>

        <?php if ((int)$shop['is_approved'] === 1): ?>

            <span class="catalogue-protected">
                Approved Store
            </span>

        <?php else: ?>

            <span class="pending-status">
                Pending Approval
            </span>

        <?php endif; ?>

        <?php if ($message !== ''): ?>

    <div class="auth-success">
        <?= escape($message) ?>
    </div>

<?php endif; ?>

        <?php if ($error !== ''): ?>

            <div class="shop-error">
                <?= escape($error) ?>
            </div>

        <?php else: ?>

            <div class="inventory-summary-grid">

                <div class="inventory-stat">

                    <p>Total products</p>

                    <h2><?= count($inventory) ?></h2>

                </div>

                <div class="inventory-stat">

                    <p>Total stock quantity</p>

                    <h2><?= $totalQuantity ?></h2>

                </div>

                <div class="inventory-stat">

                    <p>Out of stock</p>

                    <h2><?= $outOfStock ?></h2>

                </div>

            </div>

        <?php endif; ?>

        <section class="admin-panel">

            <div class="catalogue-toolbar">

                <h2>Inventory listings</h2>

                <?php if ((int)$shop['is_approved'] === 1): ?>

                    <a href="add_inventory.php"
                       class="catalogue-add-btn">

                        + Add Inventory

                    </a>

                <?php endif; ?>

            </div>

            <?php if (!empty($inventory)): ?>

                <div class="table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Image</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Sizes</th>
                                <th>Colours</th>
                                <th>Stock status</th>
                                <th>Action</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($inventory as $item): ?>

                            <tr>

<td>

    <?php if (
        !empty($item['image_path']) &&
        preg_match(
            '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
            $item['image_path']
        ) &&
        is_file(
            dirname(__DIR__) . "/" . $item['image_path']
        )
    ): ?>

        <img
            src="../<?= htmlspecialchars(
                $item['image_path'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            alt="Product photograph"
            class="inventory-product-image"
            loading="lazy">

    <?php else: ?>

        <div class="inventory-image-placeholder">

            <span>📷</span>
            <small>No image</small>

        </div>

    <?php endif; ?>

</td>


                                <td>

                                    <strong>
                                        <?= escape($item['product_name']) ?>
                                    </strong>

                                </td>

                                <td>
                                    <?= escape($item['category_name']) ?>
                                </td>

                                <td>
                                    <?= (int)$item['quantity'] ?>
                                </td>

                                <td>

                                    ₹<?= number_format(
                                        (float)$item['price'],
                                        2
                                    ) ?>

                                </td>

                                <td>
                                    <?= escape($item['sizes']) ?>
                                </td>

                                <td>
                                    <?= escape($item['colors']) ?>
                                </td>

                                <td>

                                    <?php if (
                                        (int)$item['quantity'] > 0 &&
                                        (int)$item['in_stock'] === 1
                                    ): ?>

                                        <span class="catalogue-protected">

                                            In Stock

                                        </span>

                                    <?php else: ?>

                                        <span class="inventory-out">

                                            Out of Stock

                                        </span>

                                    <?php endif; ?>

                                </td>

<td>
    <div class="inventory-actions">

        <a href="edit_inventory.php?id=<?= (int)$item['id'] ?>"
           class="inventory-edit-btn">
            Edit
        </a>

        <form method="POST"
              action="delete_inventory.php"
              onsubmit="return confirm('Remove this product from your inventory?');">

            <input type="hidden"
                   name="inventory_id"
                   value="<?= (int)$item['id'] ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">

            <button type="submit"
                    class="catalogue-delete-btn">
                Delete
            </button>

        </form>

    </div>
</td>

</tr>

<?php endforeach; ?>
                        </tbody>

                    </table>

                </div>

            <?php elseif ($error === ''): ?>

                <div class="admin-empty">

                    <h3>Your inventory is empty</h3>

                    <p>
                        Add products to start building
                        your store inventory.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
