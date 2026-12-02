
<?php

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

?>

<meta
    name="analytics-csrf"
    content="<?= htmlspecialchars(
        $_SESSION['csrf_token'],
        ENT_QUOTES,
        'UTF-8'
    ) ?>">

<meta
    name="analytics-endpoint"
    content="api/track_event.php">

<script src="js/analytics.js?v=2" defer></script>
