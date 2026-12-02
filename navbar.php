
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($base)) {
    $base = "";
}

?>

<header class="fw-header">

    <div class="fw-navbar">

        <a href="<?= $base ?>index.php"
           class="fw-logo">
            find<span>wear.</span>
        </a>

        <button class="fw-menu-toggle"
                type="button"
                aria-label="Toggle navigation"
                aria-expanded="false"
                aria-controls="fw-nav">

            &#9776;

        </button>

        <nav class="fw-nav" id="fw-nav">

            <a href="<?= $base ?>index.php">
                Home
            </a>

            <a href="<?= $base ?>search.php">
                Explore
            </a>

            <a href="<?= $base ?>ai_search.php"
               class="fw-ai-link">
                ✦ AI Search
            </a>

            <a href="<?= $base ?>visual_search.php"
               class="fw-visual-link">
                Visual Search
            </a>

            <a href="<?= $base ?>nearby.php">
                Nearby Stores
            </a>

            <?php if (isset($_SESSION['id'])): ?>

                <?php if (
                    ($_SESSION['role'] ?? '') === 'customer'
                ): ?>

                    <a href="<?= $base ?>customer/dashboard.php">
                        Dashboard
                    </a>

                    <a href="<?= $base ?>search_history.php">
                        Recent Searches
                    </a>

                <?php elseif (
                    ($_SESSION['role'] ?? '') === 'shop_owner'
                ): ?>

                    <a href="<?= $base ?>owner/dashboard.php">
                        Dashboard
                    </a>

                <?php elseif (
                    ($_SESSION['role'] ?? '') === 'admin'
                ): ?>

                    <a href="<?= $base ?>admin/dashboard.php">
                        Dashboard
                    </a>

                <?php endif; ?>

                <a href="<?= $base ?>logout.php"
                   class="fw-login">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?= $base ?>login.php"
                   class="fw-login">
                    Login
                </a>

                <a href="<?= $base ?>register.php"
                   class="fw-register">
                    Register
                </a>

            <?php endif; ?>

        </nav>

    </div>

</header>

<script>

    const menuToggle =
        document.querySelector(".fw-menu-toggle");

    const navigation =
        document.querySelector(".fw-nav");

    if (menuToggle && navigation) {

        menuToggle.addEventListener(
            "click",
            function () {

                const isOpen =
                    navigation.classList.toggle("active");

                menuToggle.setAttribute(
                    "aria-expanded",
                    isOpen
                );
            }
        );
    }

</script>