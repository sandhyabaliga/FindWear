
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

        <a href="<?php echo $base; ?>index.php"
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

            <a href="<?php echo $base; ?>index.php">
                Home
            </a>

            <a href="<?php echo $base; ?>search.php">
    Explore
</a>

<a href="<?php echo $base; ?>ai_search.php"
   class="fw-ai-link">
    ✦ AI Search
</a>
<a href="<?= $base ?>visual_search.php"
   class="fw-visual-link">

    Visual Search

</a>

<a href="<?php echo $base; ?>nearby.php">
    Nearby Stores
</a>

            <?php if (isset($_SESSION['id'])): ?>

                <?php if ($_SESSION['role'] == 'customer'): ?>

                    <a href="<?php echo $base; ?>customer/dashboard.php">
                        Dashboard
                    </a>

                <?php elseif ($_SESSION['role'] == 'shop_owner'): ?>

                    <a href="<?php echo $base; ?>owner/dashboard.php">
                        Dashboard
                    </a>

                <?php elseif ($_SESSION['role'] == 'admin'): ?>

                    <a href="<?php echo $base; ?>admin/dashboard.php">
                        Dashboard
                    </a>

                <?php endif; ?>

                <a href="<?php echo $base; ?>logout.php"
                   class="fw-login">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?php echo $base; ?>login.php"
                   class="fw-login">
                    Login
                </a>

                <a href="<?php echo $base; ?>register.php"
                   class="fw-register">
                    Register
                </a>

            <?php endif; ?>

        </nav>
    </div>
</header>

<script>
    const menuToggle = document.querySelector(".fw-menu-toggle");
    const navigation = document.querySelector(".fw-nav");

    menuToggle.addEventListener("click", function () {
        const isOpen = navigation.classList.toggle("active");
        menuToggle.setAttribute("aria-expanded", isOpen);
    });
</script>
