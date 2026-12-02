
<?php
session_start();

require_once __DIR__ . "/../db.php";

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

    $_SESSION['inventory_error'] =
        "Invalid request.";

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

$transactionStarted = false;

try {

    // Start database transaction
    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException(
            "Unable to start transaction."
        );
    }

    $transactionStarted = true;

    // Retrieve image belonging to this owner's inventory
    $stmt = mysqli_prepare(
        $conn,
        "SELECT i.image_path
         FROM inventory i
         JOIN shops s
             ON i.shop_id = s.id
         WHERE i.id = ?
         AND s.owner_id = ?
         FOR UPDATE"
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

    if (!$item) {

        throw new RuntimeException(
            "Inventory item not found or access denied."
        );

    }

    $imagePath = $item['image_path'];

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

        throw new RuntimeException(
            "Inventory deletion failed."
        );

    }

    if (mysqli_stmt_affected_rows($stmt) !== 1) {

        throw new RuntimeException(
            "Inventory item could not be deleted."
        );

    }

    mysqli_stmt_close($stmt);

    // Confirm database deletion
    if (!mysqli_commit($conn)) {

        throw new RuntimeException(
            "Unable to commit deletion."
        );

    }

    $transactionStarted = false;

    // Delete the image only after database deletion succeeds
    if (
        !empty($imagePath) &&
        preg_match(
            '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
            $imagePath
        )
    ) {

        $fullPath = dirname(__DIR__) . "/" . $imagePath;

        if (is_file($fullPath)) {

            if (!@unlink($fullPath)) {

                error_log(
                    "Inventory deleted but image cleanup failed."
                );

            }
        }
    }

    $_SESSION['inventory_message'] =
        "Inventory item deleted successfully.";

} catch (Throwable $e) {

    if ($transactionStarted) {

        mysqli_rollback($conn);

    }

    $_SESSION['inventory_error'] =
        "Unable to delete inventory item.";

    error_log($e->getMessage());

}

header("Location: view_inventory.php");
exit();
?>
