
<?php

session_start();

if (
    !isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'shop_owner'
) {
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

    <title>Owner Dashboard | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=27">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<div class="dashboard-hero">

    <span class="section-label">
        SHOP MANAGEMENT
    </span>

    <h2 style="margin-top:15px;">
        Owner Dashboard
    </h2>

    <p>
        Welcome,
        <?= htmlspecialchars(
            $_SESSION['name'] ?? 'Shop Owner',
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>

</div>

<div class="dashboard-grid">

    <!-- MY SHOP -->

    <a class="dash-card" href="add_shop.php">

        <span class="dash-icon">🏬</span>

        <h3>My Shop</h3>

        <p>
            Add or update your shop details.
        </p>

    </a>


    <!-- ADD INVENTORY -->

    <a class="dash-card" href="add_inventory.php">

        <span class="dash-icon">➕</span>

        <h3>Add Inventory</h3>

        <p>
            List a new product in your shop.
        </p>

    </a>


    <!-- VIEW INVENTORY -->

    <a class="dash-card" href="view_inventory.php">

        <span class="dash-icon">📦</span>

        <h3>View Inventory</h3>

        <p>
            See and manage everything you've listed.
        </p>

    </a>


    <!-- SHOP ANALYTICS -->

    <a class="dash-card" href="analytics.php">

        <span class="dash-icon">📊</span>

        <h3>Shop Analytics</h3>

        <p>
            Track product popularity, search impressions,
            customer interactions and store engagement.
        </p>

    </a>

</div>

</body>

</html>
