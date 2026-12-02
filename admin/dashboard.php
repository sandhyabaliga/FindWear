
<?php

session_start();

if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'admin') {

    header("Location: ../login.php");
    exit();
}

$base = "../";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=27">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<div class="dashboard-hero">

    <span class="section-label">
        ADMINISTRATION
    </span>

    <h2 style="margin-top:15px;">
        Admin Dashboard
    </h2>

    <p>
        Welcome,
        <?= htmlspecialchars(
            $_SESSION['name'],
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>

</div>

<div class="dashboard-grid">

    <a class="dash-card" href="approve_users.php">

        <span class="dash-icon">✅</span>

        <h3>Approve Shop Owners</h3>

        <p>
            Review and approve new owner accounts.
        </p>

    </a>

    <a class="dash-card" href="approve_shops.php">

        <span class="dash-icon">🏪</span>

        <h3>Approve Shops</h3>

        <p>
            Review registered stores and their locations.
        </p>

    </a>

    <a class="dash-card" href="manage_products.php">

        <span class="dash-icon">👕</span>

        <h3>Manage Products</h3>

        <p>
            Manage the FindWear product catalogue.
        </p>

    </a>

    <!-- BUSINESS ANALYTICS -->

    <a class="dash-card" href="analytics.php">

        <span class="dash-icon">📊</span>

        <h3>Business Analytics</h3>

        <p>
            Monitor search trends, product discovery,
            customer engagement and platform performance.
        </p>

    </a>

</div>

</body>
</html>
