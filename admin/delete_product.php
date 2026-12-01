
<?php
session_start();
require_once "../db.php";

// Allow only administrators
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'admin') {

    header("Location: ../login.php");
    exit();
}

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: manage_products.php");
    exit();
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {

    $_SESSION['product_error'] = "Invalid request.";

    header("Location: manage_products.php");
    exit();
}

// Validate product ID
$id = filter_var(
    $_POST['product_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    $_SESSION['product_error'] = "Invalid product ID.";

    header("Location: manage_products.php");
    exit();
}

try {

    // Delete only products not used in inventory
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM products
         WHERE id = ?
         AND NOT EXISTS (
             SELECT 1
             FROM inventory
             WHERE inventory.product_id = products.id
         )"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException("Deletion failed");
    }

    if (mysqli_stmt_affected_rows($stmt) > 0) {

        $_SESSION['product_message'] =
            "Product deleted successfully.";

    } else {

        $_SESSION['product_error'] =
            "Product does not exist or is being used in inventory.";

    }

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    $_SESSION['product_error'] =
        "Unable to delete product.";

    error_log($e->getMessage());

}

header("Location: manage_products.php");
exit();
