
<?php
session_start();

require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../includes/image_upload.php";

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

    $sizes = is_string($_POST['sizes'] ?? null)
        ? trim($_POST['sizes'])
        : '';

    $colors = is_string($_POST['colors'] ?? null)
        ? trim($_POST['colors'])
        : '';

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh.";

    } elseif (
        $quantity === false ||
        $quantity < 0 ||
        $quantity > 2147483647
    ) {

        $error = "Enter a valid quantity.";

    } elseif (
        $price === false ||
        !is_finite($price) ||
        $price < 0 ||
        $price > 999999.99
    ) {

        $error = "Enter a valid price.";

    } elseif (
        strlen($sizes) > 100 ||
        strlen($colors) > 200
    ) {

        $error = "Sizes or colours exceed the allowed length.";

    } else {

        // Automatically determine stock availability
        $in_stock = $quantity > 0 ? 1 : 0;

        $oldImage = $item['image_path'];
        $newImage = null;

        try {

            // Upload new image if selected
            $newImage = uploadProductImage(
                $_FILES['product_image'] ?? []
            );

        } catch (Throwable $e) {

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : "Unable to upload image.";

            error_log($e->getMessage());
        }

        // Proceed only if image upload succeeded
        if ($error === "") {

            // Keep old image if no new image is selected
            $imagePath = $newImage ?? $oldImage;

            try {

                // Update inventory belonging to this owner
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
                         i.in_stock = ?,
                         i.image_path = ?
                     WHERE i.id = ?
                     AND s.owner_id = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "idssisii",
                    $quantity,
                    $price,
                    $sizes,
                    $colors,
                    $in_stock,
                    $imagePath,
                    $id,
                    $owner_id
                );

                if (!mysqli_stmt_execute($stmt)) {

                    throw new RuntimeException(
                        "Inventory update failed."
                    );
                }

                // New image should always change the record
                if ($newImage !== null &&
                    mysqli_stmt_affected_rows($stmt) !== 1) {

                    throw new RuntimeException(
                        "Inventory item could not be updated."
                    );
                }

                mysqli_stmt_close($stmt);

            } catch (Throwable $e) {

                // Remove newly uploaded file if update fails
                if (
                    $newImage !== null &&
                    preg_match(
                        '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
                        $newImage
                    )
                ) {

                    $newPath =
                        dirname(__DIR__) . "/" . $newImage;

                    if (is_file($newPath)) {
                        @unlink($newPath);
                    }
                }

                $error = "Unable to update inventory.";

                error_log($e->getMessage());
            }

            // Continue only if database update succeeded
            if ($error === "") {

                // Remove old photograph after replacement
                if (
                    $newImage !== null &&
                    !empty($oldImage) &&
                    $oldImage !== $newImage &&
                    preg_match(
                        '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
                        $oldImage
                    )
                ) {

                    $oldPath =
                        dirname(__DIR__) . "/" . $oldImage;

                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $_SESSION['edit_inventory_success'] =
                    "Inventory updated successfully.";

                header(
                    "Location: edit_inventory.php?id=" . $id
                );

                exit();
            }
        }
    }
}

// Display success message once
$success = $_SESSION['edit_inventory_success'] ?? '';

unset($_SESSION['edit_inventory_success']);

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
          href="../css/style.css?v=18">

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
        sizes, colours and photograph.

    </p>

    <span class="catalogue-protected">

        <?= escape($item['shop_name']) ?>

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

    <form method="POST"
          enctype="multipart/form-data"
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
                       max="2147483647"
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
                       max="999999.99"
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
                       maxlength="100"
                       value="<?= escape($item['sizes']) ?>">

            </div>

            <div class="search-field">

                <label for="colors">
                    Available colours
                </label>

                <input type="text"
                       name="colors"
                       id="colors"
                       maxlength="200"
                       value="<?= escape($item['colors']) ?>">

            </div>

        </div>

        <!-- PRODUCT IMAGE UPLOAD -->

        <div class="search-field">

            <label for="product-image">
                Product photograph
            </label>

            <div class="product-upload-box">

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

                    <img id="image-preview"
                         src="../<?= escape($item['image_path']) ?>"
                         alt="Current product photograph">

                <?php else: ?>

                    <img id="image-preview"
                         alt="Product image preview"
                         hidden>

                <?php endif; ?>

                <span class="upload-icon">📷</span>

                <h3>Upload or replace product image</h3>

                <p>
                    Leave this field empty to keep
                    your existing photograph.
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

        <!-- AUTOMATIC STOCK STATUS -->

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

// Automatic stock status

const quantityInput =
    document.getElementById("quantity");

const stockStatus =
    document.getElementById("stock-status");

function updateStockStatus() {

    const quantity = Number(quantityInput.value);

    if (
        quantityInput.value === "" ||
        !Number.isInteger(quantity) ||
        quantity < 0
    ) {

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


// Product image preview

const imageInput =
    document.getElementById("product-image");

const imagePreview =
    document.getElementById("image-preview");

const originalImage =
    imagePreview.getAttribute("src");

let previewUrl = null;

function restoreOriginalImage() {

    if (originalImage) {

        imagePreview.src = originalImage;
        imagePreview.hidden = false;

    } else {

        imagePreview.removeAttribute("src");
        imagePreview.hidden = true;

    }
}

imageInput.addEventListener("change", function () {

    if (previewUrl) {

        URL.revokeObjectURL(previewUrl);
        previewUrl = null;

    }

    const file = this.files[0];

    if (!file) {

        restoreOriginalImage();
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

        restoreOriginalImage();

        return;

    }

    if (file.size > 5 * 1024 * 1024) {

        alert("Image must be smaller than 5 MB.");

        this.value = "";

        restoreOriginalImage();

        return;

    }

    previewUrl = URL.createObjectURL(file);

    imagePreview.src = previewUrl;

    imagePreview.hidden = false;

});

</script>

</body>
</html>
