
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
$error = "";

// Validate inventory ID
$id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    header("Location: view_inventory.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}

// Retrieve inventory belonging to this owner
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        i.*,
        p.name AS product_name,
        s.name AS shop_name
     FROM inventory i
     JOIN shops s
         ON i.shop_id = s.id
     JOIN products p
         ON i.product_id = p.id
     WHERE i.id = ?
     AND s.owner_id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $id,
    $owner_id
);

mysqli_stmt_execute($stmt);

$item = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

// Prevent unauthorized access
if (!$item) {

    http_response_code(404);
    exit("Inventory item not found or access denied.");

}

// Handle inventory update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $quantity = filter_var(
        $_POST['quantity'] ?? '',
        FILTER_VALIDATE_INT
    );

    $price = filter_var(
        $_POST['price'] ?? '',
        FILTER_VALIDATE_FLOAT
    );

    $sizes = trim($_POST['sizes'] ?? '');
    $colors = trim($_POST['colors'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh.";

    } elseif ($quantity === false || $quantity < 0) {

        $error = "Enter a valid quantity.";

    } elseif ($price === false ||
              !is_finite($price) ||
              $price < 0) {

        $error = "Enter a valid price.";

    } else {

        // Automatically determine stock availability
        $in_stock = $quantity > 0 ? 1 : 0;

        try {

            // Update only inventory belonging to this owner
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE inventory i
                 JOIN shops s
                     ON i.shop_id = s.id
                 SET
                     i.quantity = ?,
                     i.price = ?,
                     i.sizes = ?,
                     i.colors = ?,
                     i.in_stock = ?
                 WHERE i.id = ?
                 AND s.owner_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "idssiii",
                $quantity,
                $price,
                $sizes,
                $colors,
                $in_stock,
                $id,
                $owner_id
            );

            if (!mysqli_stmt_execute($stmt)) {

                throw new RuntimeException("Update failed");

            }

            mysqli_stmt_close($stmt);

            header("Location: edit_inventory.php?id=" . $id . "&updated=1");
            exit();

        } catch (Throwable $e) {

            $error = "Unable to update inventory.";
            error_log($e->getMessage());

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

$base = "../";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Inventory | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=15">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="shop-registration">

    <div>

        <a href="view_inventory.php" class="admin-back">

            &larr; Back to Inventory

        </a>

    </div>

    <span class="section-label">

        INVENTORY MANAGEMENT

    </span>

    <h1>Edit inventory</h1>

    <p class="shop-intro">

        Update your product price, availability,
        sizes and colours.

    </p>

    <span class="catalogue-protected">

        <?= escape($item['shop_name']) ?>

    </span>

    <?php if ($error !== ''): ?>

        <div class="shop-error">

            <?= escape($error) ?>

        </div>

    <?php endif; ?>

    <?php if (($_GET['updated'] ?? '') === '1'): ?>

        <div class="auth-success">

            Inventory updated successfully.

        </div>

    <?php endif; ?>

    <form method="POST"
          action="edit_inventory.php?id=<?= (int)$id ?>"
          class="shop-form"
          style="margin-top:20px;">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape($_SESSION['csrf_token']) ?>">

        <div class="search-field">

            <label>Product name</label>

            <input type="text"
                   value="<?= escape($item['product_name']) ?>"
                   readonly>

        </div>

        <div class="shop-form-grid">

            <div class="search-field">

                <label for="quantity">
                    Available quantity
                </label>

                <input type="number"
                       name="quantity"
                       id="quantity"
                       min="0"
                       value="<?= (int)$item['quantity'] ?>"
                       required>

            </div>

            <div class="search-field">

                <label for="price">
                    Price (₹)
                </label>

                <input type="number"
                       name="price"
                       id="price"
                       min="0"
                       step="0.01"
                       value="<?= escape($item['price']) ?>"
                       required>

            </div>

            <div class="search-field">

                <label for="sizes">
                    Available sizes
                </label>

                <input type="text"
                       name="sizes"
                       id="sizes"
                       value="<?= escape($item['sizes']) ?>">

            </div>

            <div class="search-field">

                <label for="colors">
                    Available colours
                </label>

                <input type="text"
                       name="colors"
                       id="colors"
                       value="<?= escape($item['colors']) ?>">

            </div>

        </div>

        <div class="inventory-stock-preview">

            <strong>Stock status:</strong>

            <span id="stock-status"></span>

        </div>

        <button type="submit"
                class="shop-save-btn">

            Update Inventory

        </button>

        <div style="margin-top:20px;">

            <a href="view_inventory.php"
               class="admin-back">

                Cancel and return to inventory

            </a>

        </div>

    </form>

</main>

<script>

const quantityInput =
    document.getElementById("quantity");

const stockStatus =
    document.getElementById("stock-status");

function updateStockStatus() {

    const quantity = Number(quantityInput.value);

    if (quantityInput.value === "" || quantity < 0) {

        stockStatus.textContent = "Enter valid quantity";
        stockStatus.style.color = "#666";

    } else if (quantity > 0) {

        stockStatus.textContent = "In Stock";
        stockStatus.style.color = "#38643A";

    } else {

        stockStatus.textContent = "Out of Stock";
        stockStatus.style.color = "#B83A3A";

    }
}

quantityInput.addEventListener(
    "input",
    updateStockStatus
);

updateStockStatus();

</script>

</body>
</html>
