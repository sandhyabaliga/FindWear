
<?php
session_start();
require_once "../db.php";

// Allow only shop owners
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'shop_owner') {

    header("Location: ../login.php");
    exit();
}

// Accept only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: view_inventory.php");
    exit();
}

$owner_id = (int) $_SESSION['id'];

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {

    $_SESSION['inventory_error'] = "Invalid request.";

    header("Location: view_inventory.php");
    exit();
}

// Validate inventory ID
$id = filter_var(
    $_POST['inventory_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {

    $_SESSION['inventory_error'] =
        "Invalid inventory ID.";

    header("Location: view_inventory.php");
    exit();
}

try {

    // Delete only inventory belonging to this owner
    $stmt = mysqli_prepare(
        $conn,
        "DELETE i
         FROM inventory i
         JOIN shops s
             ON i.shop_id = s.id
         WHERE i.id = ?
         AND s.owner_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $id,
        $owner_id
    );

    if (!mysqli_stmt_execute($stmt)) {

        throw new RuntimeException("Deletion failed");

    }

    if (mysqli_stmt_affected_rows($stmt) > 0) {

        $_SESSION['inventory_message'] =
            "Inventory item deleted successfully.";

    } else {

        $_SESSION['inventory_error'] =
            "Item not found or access denied.";

    }

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    $_SESSION['inventory_error'] =
        "Unable to delete inventory item.";

    error_log($e->getMessage());

}

header("Location: view_inventory.php");
exit();
