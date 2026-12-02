
<?php
session_start();
require_once "../db.php";
require_once "../includes/image_upload.php";

// Allow only shop owners
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'shop_owner') {

    header("Location: ../login.php");
    exit();
}

$owner_id = (int) $_SESSION['id'];
$error = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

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

$canAdd = $shop &&
    (int)$shop['is_approved'] === 1;

$products = [];

if ($canAdd) {

    $shop_id = (int)$shop['id'];

    // Handle inventory submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $product = filter_var(
            $_POST['product'] ?? '',
            FILTER_VALIDATE_INT
        );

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

        } elseif (!$product || $product < 1) {

            $error = "Select a valid product.";

        } elseif ($quantity === false || $quantity < 0) {

            $error = "Enter a valid quantity.";

        } elseif ($price === false ||
                  !is_finite($price) ||
                  $price < 0) {

            $error = "Enter a valid price.";

        } else {

            // Automatically calculate stock availability
            $in_stock = $quantity > 0 ? 1 : 0;

            try {

                // Verify product exists
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM products WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "i",
                    $product
                );

                mysqli_stmt_execute($stmt);

                $exists = mysqli_num_rows(
                    mysqli_stmt_get_result($stmt)
                ) === 1;

                mysqli_stmt_close($stmt);

                if (!$exists) {

                    $error = "Selected product does not exist.";

                } else {

                    // Check duplicate inventory listing
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT id FROM inventory
                         WHERE shop_id = ?
                         AND product_id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ii",
                        $shop_id,
                        $product
                    );

                    mysqli_stmt_execute($stmt);

                    $duplicate = mysqli_num_rows(
                        mysqli_stmt_get_result($stmt)
                    ) > 0;

                    mysqli_stmt_close($stmt);

                    if ($duplicate) {

                        $error = "Product already exists in your inventory.";

                    } else {

                        // Insert inventory record
                       
// Upload and save product photograph
$imagePath = uploadProductImage(
    $_FILES['product_image'] ?? []
);

try {

    // Insert inventory record with image path
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO inventory
        (
            shop_id,
            product_id,
            quantity,
            price,
            sizes,
            colors,
            in_stock,
            image_path
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iiidssis",
        $shop_id,
        $product,
        $quantity,
        $price,
        $sizes,
        $colors,
        $in_stock,
        $imagePath
    );

    if (!mysqli_stmt_execute($stmt)) {

        throw new RuntimeException(
            "Inventory insertion failed."
        );

    }

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    // Remove uploaded image if database insertion fails
    if ($imagePath !== null) {

        $fullPath = dirname(__DIR__) . "/" . $imagePath;

        if (is_file($fullPath)) {
            unlink($fullPath);
        }

    }

    throw $e;
}

$_SESSION['inventory_success'] =
    "Inventory item added successfully.";

header("Location: add_inventory.php");
exit();

                    }
                }

            } catch (Throwable $e) {

                $error = "Unable to add inventory item.";
                error_log($e->getMessage());

            }
        }
    }

    // Retrieve products not already listed by this shop
    try {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.id, p.name, p.gender,
                    c.name AS category_name
             FROM products p
             JOIN categories c
                 ON p.category_id = c.id
             WHERE NOT EXISTS (
                 SELECT 1
                 FROM inventory i
                 WHERE i.product_id = p.id
                 AND i.shop_id = ?
             )
             ORDER BY p.name ASC"
        );

        mysqli_stmt_bind_param($stmt, "i", $shop_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {

            $products[] = $row;

        }

        mysqli_stmt_close($stmt);

    } catch (Throwable $e) {

        $error = "Unable to retrieve products.";
        error_log($e->getMessage());

    }
}

$success = $_SESSION['inventory_success'] ?? '';
unset($_SESSION['inventory_success']);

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

    <title>Add Inventory | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=13">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="shop-registration">

    <div>

        <a href="dashboard.php" class="admin-back">
            &larr; Back to Dashboard
        </a>

    </div>

    <span class="section-label">
        INVENTORY MANAGEMENT
    </span>

    <h1>Add inventory</h1>

    <p class="shop-intro">
        List products available at your store.
    </p>

    <?php if (!$canAdd): ?>

        <div class="shop-error">

            Your store must be registered and
            approved before adding inventory.

        </div>

        <a href="add_shop.php"
           class="catalogue-add-btn">

            My Shop

        </a>

    <?php else: ?>

        <span class="catalogue-protected">

            <?= escape($shop['name']) ?>

        </span>

        <?php if ($error !== ''): ?>

            <div class="shop-error">
                <?= escape($error) ?>
            </div>

        <?php endif; ?>

        <?php if ($success !== ''): ?>

            <div class="auth-success">
                <?= escape($success) ?>
            </div>

        <?php endif; ?>

        <?php if (empty($products)): ?>

            <div class="admin-empty">

                <h3>No additional products available</h3>

                <p>
                    Manage your existing inventory
                    or contact the administrator.
                </p>

            </div>

        <?php else: ?>

            <form method="POST"
                enctype="multipart/form-data"
                class="shop-form"
                style="margin-top:20px;">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= escape($_SESSION['csrf_token']) ?>">

                <div class="search-field">

                    <label for="product">
                        Select product
                    </label>

                    <select name="product"
                            id="product"
                            required>

                        <option value="">
                            Choose a product
                        </option>

                        <?php foreach ($products as $row): ?>

                            <option value="<?= (int)$row['id'] ?>">

                                <?= escape($row['name']) ?>
                                -
                                <?= escape($row['category_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="shop-form-grid">

                    <div class="search-field">

                        <label for="quantity">
                            Available quantity
                        </label>

                        <input type="number"
                               name="quantity"
                               id="quantity"
                               placeholder="e.g. 20"
                               min="0"
                               required>

                    </div>

                    <div class="search-field">

                        <label for="price">
                            Price (₹)
                        </label>

                        <input type="number"
                               name="price"
                               id="price"
                               placeholder="e.g. 499"
                               min="0"
                               step="0.01"
                               required>

                    </div>

                    <div class="search-field">

                        <label for="sizes">
                            Available sizes
                        </label>

                        <input type="text"
                               name="sizes"
                               id="sizes"
                               placeholder="S, M, L, XL">

                    </div>

                    <div class="search-field">

                        <label for="colors">
                            Available colours
                        </label>

                        <input type="text"
                               name="colors"
                               id="colors"
                               placeholder="Black, White">

                    </div>

                </div>


<div class="search-field">

    <label for="product-image">
        Product photograph
    </label>

    <div class="product-upload-box">

        <img id="image-preview"
             alt="Product image preview"
             hidden>

        <span class="upload-icon">📷</span>

        <h3>Upload a product image</h3>

        <p>
            Add a clear photograph of your product
            to enable visual fashion search.
        </p>

        <input type="file"
               name="product_image"
               id="product-image"
               accept="image/jpeg,image/png,image/webp">

        <small>
            JPEG, PNG or WebP. Maximum 5 MB.
        </small>

    </div>

</div>



                <div class="inventory-stock-preview">

                    <strong>Stock status:</strong>

                    <span id="stock-status">
                        Enter quantity
                    </span>

                </div>

                <button type="submit"
                        class="shop-save-btn">

                    Add to Inventory

                </button>

            </form>

        <?php endif; ?>

        <div style="margin-top:25px;">

            <a href="view_inventory.php"
               class="catalogue-add-btn">

                View My Inventory

            </a>

        </div>

    <?php endif; ?>

</main>

<script>

const quantityInput =
    document.getElementById("quantity");

const stockStatus =
    document.getElementById("stock-status");

if (quantityInput && stockStatus) {

    quantityInput.addEventListener(
        "input",
        function () {

            const quantity = Number(this.value);

            if (this.value === "" || quantity < 0) {

                stockStatus.textContent =
                    "Enter valid quantity";

                stockStatus.style.color = "#666";

            } else if (quantity > 0) {

                stockStatus.textContent = "In Stock";

                stockStatus.style.color = "#38643A";

            } else {

                stockStatus.textContent = "Out of Stock";

                stockStatus.style.color = "#B83A3A";

            }

        }
    );

}
const imageInput =
    document.getElementById("product-image");

const imagePreview =
    document.getElementById("image-preview");

let previewUrl = null;

if (imageInput && imagePreview) {

    imageInput.addEventListener("change", function () {

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        const file = this.files[0];

        if (!file) {
            imagePreview.hidden = true;
            imagePreview.removeAttribute("src");
            return;
        }

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {
            alert("Please select a JPEG, PNG or WebP image.");
            this.value = "";
            imagePreview.hidden = true;
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert("Image must be smaller than 5 MB.");
            this.value = "";
            imagePreview.hidden = true;
            return;
        }

        previewUrl = URL.createObjectURL(file);

        imagePreview.src = previewUrl;
        imagePreview.hidden = false;

    });

}
</script>

</body>
</html>
