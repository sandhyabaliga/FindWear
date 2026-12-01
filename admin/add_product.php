
<?php
session_start();
require_once "../db.php";

// Allow only administrators
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'admin') {

    header("Location: ../login.php");
    exit();
}

$error = "";
$success = "";

// Generate security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

// Handle product submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product = trim($_POST['product'] ?? '');

    $category = filter_var(
        $_POST['category'] ?? '',
        FILTER_VALIDATE_INT
    );

    $gender = $_POST['gender'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh.";

    } elseif ($product === '' || strlen($product) > 150) {

        $error = "Enter a valid product name.";

    } elseif (!$category || $category < 1) {

        $error = "Select a valid category.";

    } elseif (!in_array(
        $gender,
        ['men', 'women', 'kids', 'unisex'],
        true
    )) {

        $error = "Select a valid gender.";

    } else {

        try {

            // Verify category exists

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM categories WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $category);
            mysqli_stmt_execute($stmt);

            $categoryExists = mysqli_num_rows(
                mysqli_stmt_get_result($stmt)
            ) === 1;

            mysqli_stmt_close($stmt);

            if (!$categoryExists) {

                $error = "Category does not exist.";

            } else {

                // Check for duplicate products

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM products
                     WHERE name = ?
                     AND category_id = ?
                     AND gender = ?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sis",
                    $product,
                    $category,
                    $gender
                );

                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $exists = mysqli_num_rows($result) > 0;

                mysqli_stmt_close($stmt);

                if ($exists) {

                    $error = "This product already exists.";

                } else {

                    // Add new product

                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO products
                         (name, category_id, gender)
                         VALUES (?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sis",
                        $product,
                        $category,
                        $gender
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        throw new RuntimeException(
                            "Insertion failed"
                        );
                    }

                    mysqli_stmt_close($stmt);

                    $_SESSION['add_product_success'] =
                        "Product added successfully.";

                    header("Location: add_product.php");
                    exit();

                }
            }

        } catch (Throwable $e) {

            $error = "Unable to add product.";
            error_log($e->getMessage());

        }
    }
}

// Display success message once
$success = $_SESSION['add_product_success'] ?? '';
unset($_SESSION['add_product_success']);

// Retrieve categories
$categories = mysqli_query(
    $conn,
    "SELECT id, name FROM categories ORDER BY name"
);

$base = "../";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Product | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=11">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="shop-registration">

    <a href="manage_products.php" class="admin-back">
        &larr; Back to Products
    </a>

    <span class="section-label">
        CATALOGUE MANAGEMENT
    </span>

    <h1>Add a new product</h1>

    <p class="shop-intro">
        Create products that shop owners can
        add to their inventory.
    </p>

    <?php if ($error !== ''): ?>

        <div class="shop-error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div class="auth-success">
            <?= htmlspecialchars($success) ?>
        </div>

    <?php endif; ?>

    <form method="POST" class="shop-form">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="search-field">

            <label for="product">Product name</label>

            <input type="text"
                   id="product"
                   name="product"
                   placeholder="e.g. Olive Green Shirt"
                   maxlength="150"
                   required>

        </div>

        <div class="search-field">

            <label for="category">Category</label>

            <select name="category" id="category" required>

                <option value="">Select category</option>

                <?php while ($row = mysqli_fetch_assoc($categories)): ?>

                    <option value="<?= (int) $row['id'] ?>">

                        <?= htmlspecialchars($row['name']) ?>

                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <div class="search-field">

            <label for="gender">Gender</label>

            <select name="gender" id="gender" required>

                <option value="men">Men</option>
                <option value="women">Women</option>
                <option value="kids">Kids</option>
                <option value="unisex">Unisex</option>

            </select>

        </div>

        <button type="submit" class="shop-save-btn">

            Add Product

        </button>

    </form>

</main>

</body>
</html>
