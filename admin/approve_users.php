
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

// Generate CSRF token

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}

// Handle approval request

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_id = filter_var(
        $_POST['user_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $error = "Invalid request.";

    } elseif (!$user_id || $user_id < 1) {

        $error = "Invalid user ID.";

    } else {

        try {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET status = 'active'
                 WHERE id = ?
                 AND role = 'shop_owner'
                 AND status = 'pending'"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $user_id
            );

            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) > 0) {

                $_SESSION['approval_message'] =
                    "Shop owner approved successfully.";

            } else {

                $_SESSION['approval_message'] =
                    "No pending account was updated.";

            }

            mysqli_stmt_close($stmt);

            header("Location: approve_users.php");
            exit();

        } catch (Throwable $e) {

            $error = "Unable to approve account.";

            error_log($e->getMessage());

        }
    }
}

// Retrieve flash message

$message = $_SESSION['approval_message'] ?? '';

unset($_SESSION['approval_message']);

// Retrieve pending shop owners

$result = mysqli_query(
    $conn,
    "SELECT id, name, email, created_at
     FROM users
     WHERE role = 'shop_owner'
     AND status = 'pending'
     ORDER BY created_at DESC"
);

$pendingUsers = [];

if ($result) {

    while ($row = mysqli_fetch_assoc($result)) {

        $pendingUsers[] = $row;

    }

} else {

    $error = "Unable to retrieve pending accounts.";

}

$base = "../";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Owner Approvals | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=8">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="admin-page">

    <a href="dashboard.php" class="admin-back">
        &larr; Back to Dashboard
    </a>

    <div class="admin-heading">

        <span class="section-label">
            ADMINISTRATION
        </span>

        <h1>Shop owner approvals</h1>

        <p>
            Review and approve new shop owner accounts.
        </p>

    </div>

    <div class="admin-summary">

        <span>Pending applications</span>

        <h2><?= count($pendingUsers) ?></h2>

    </div>

    <?php if ($message !== ''): ?>

        <div class="auth-success">

            <?= htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="shop-error">

            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <section class="admin-panel">

        <h2>Pending shop owners</h2>

        <?php if (count($pendingUsers) > 0): ?>

            <div class="table-wrap">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($pendingUsers as $row): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $row['name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['email'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>

                                <span class="pending-status">
                                    Pending
                                </span>

                            </td>

                            <td>

                                <form method="POST"
                                      onsubmit="return confirm('Approve this shop owner?');">

                                    <input type="hidden"
                                           name="user_id"
                                           value="<?= (int) $row['id'] ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= htmlspecialchars(
                                               $_SESSION['csrf_token'],
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ) ?>">

                                    <button type="submit"
                                            class="approve-btn">

                                        Approve

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="admin-empty">

                <h3>No pending applications</h3>

                <p>
                    All shop owner applications
                    have been reviewed.
                </p>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
