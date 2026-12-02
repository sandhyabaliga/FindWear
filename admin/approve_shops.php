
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

// Verify that the administrator is still active
$admin_id = (int) $_SESSION['id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users
     WHERE id = ?
     AND role = 'admin'
     AND status = 'active'"
);

mysqli_stmt_bind_param($stmt, "i", $admin_id);
mysqli_stmt_execute($stmt);

$admin = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($admin) !== 1) {
    header("Location: ../logout.php");
    exit();
}

mysqli_stmt_close($stmt);


// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}


// HANDLE SHOP APPROVAL

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $shop_id = filter_var(
        $_POST['shop_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request.";

    } elseif (!$shop_id || $shop_id < 1) {

        $error = "Invalid shop ID.";

    } else {

        try {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE shops s
                 INNER JOIN users u
                 ON s.owner_id = u.id
                 SET s.is_approved = 1
                 WHERE s.id = ?
                 AND s.is_approved = 0
                 AND u.role = 'shop_owner'
                 AND u.status = 'active'
                 AND s.latitude BETWEEN -90 AND 90
                 AND s.longitude BETWEEN -180 AND 180"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $shop_id
            );

            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {

                $_SESSION['shop_approval_message'] =
                    "Shop approved successfully.";

                mysqli_stmt_close($stmt);

                header("Location: approve_shops.php");
                exit();

            } else {

                $error =
                    "Shop could not be approved. Check owner status and coordinates.";

            }

            mysqli_stmt_close($stmt);

        } catch (Throwable $e) {

            $error = "Unable to approve shop.";
            error_log($e->getMessage());

        }
    }
}


// SUCCESS MESSAGE

$message = $_SESSION['shop_approval_message'] ?? '';

unset($_SESSION['shop_approval_message']);


// RETRIEVE PENDING SHOPS

$sql = "
    SELECT
        s.id,
        s.name AS shop_name,
        s.address,
        s.area,
        s.city,
        s.phone,
        s.latitude,
        s.longitude,
        u.name AS owner_name,
        u.email,
        u.status AS owner_status

    FROM shops s

    INNER JOIN users u
        ON s.owner_id = u.id

    WHERE s.is_approved = 0

    ORDER BY s.created_at DESC
";

$pendingShops = [];

try {

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new RuntimeException("Query failed");
    }

    while ($row = mysqli_fetch_assoc($result)) {

        $pendingShops[] = $row;

    }

} catch (Throwable $e) {

    $error = "Unable to retrieve pending shops.";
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

    <title>Shop Approvals | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=9">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="admin-page">

    <a href="dashboard.php" class="admin-back">
        &larr; Back to Dashboard
    </a>

    <div class="admin-heading">

        <span class="section-label">
            STORE MANAGEMENT
        </span>

        <h1>Shop approvals</h1>

        <p>
            Review registered stores before making
            them visible to customers.
        </p>

    </div>

    <div class="admin-summary">

        <span>Pending stores</span>

        <h2><?= count($pendingShops) ?></h2>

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

        <h2>Registered stores awaiting approval</h2>

        <?php if (count($pendingShops) > 0): ?>

            <div class="shop-approval-grid">

                <?php foreach ($pendingShops as $shop): ?>

                    <?php

                    $validLocation =
                        is_numeric($shop['latitude']) &&
                        is_numeric($shop['longitude']) &&
                        abs((float) $shop['latitude']) <= 90 &&
                        abs((float) $shop['longitude']) <= 180;

                    $canApprove =
                        $validLocation &&
                        $shop['owner_status'] === 'active';

                    ?>

                    <article class="product-card">

                        <span class="pending-status">
                            Pending approval
                        </span>

                        <h2 style="margin-top:20px;">
                            <?= escape($shop['shop_name']) ?>
                        </h2>

                        <p>
                            <b>Owner:</b>
                            <?= escape($shop['owner_name']) ?>
                        </p>

                        <p>
                            <b>Email:</b>
                            <?= escape($shop['email']) ?>
                        </p>

                        <p>
                            <b>Phone:</b>
                            <?= escape($shop['phone']) ?>
                        </p>

                        <p>
                            <b>Owner status:</b>
                            <?= escape($shop['owner_status']) ?>
                        </p>

                        <hr>

                        <p>
                            <b>Address:</b>
                            <?= escape($shop['address']) ?>,
                            <?= escape($shop['area']) ?>,
                            <?= escape($shop['city']) ?>
                        </p>

                        <p>
                            <b>Latitude:</b>
                            <?= escape($shop['latitude']) ?>
                        </p>

                        <p>
                            <b>Longitude:</b>
                            <?= escape($shop['longitude']) ?>
                        </p>

                        <?php if ($validLocation): ?>

                            <a class="review-location"
                               href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode($shop['latitude'] . ',' . $shop['longitude']) ?>"
                               target="_blank"
                               rel="noopener noreferrer">

                                Review Store Location &nearr;

                            </a>

                        <?php else: ?>

                            <p>Valid location not provided.</p>

                        <?php endif; ?>

                        <?php if ($canApprove): ?>

                            <form method="POST"
                                  onsubmit="return confirm('Approve this store?');">

                                <input type="hidden"
                                       name="shop_id"
                                       value="<?= (int) $shop['id'] ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= escape($_SESSION['csrf_token']) ?>">

                                <button type="submit"
                                        class="approve-btn shop-approve-btn">

                                    Approve Store

                                </button>

                            </form>

                        <?php else: ?>

                            <p>
                                An active owner and valid coordinates
                                are required for approval.
                            </p>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php elseif ($error === ''): ?>

            <div class="admin-empty">

                <h3>No pending stores</h3>

                <p>
                    All registered stores have been reviewed.
                </p>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
