
<?php

session_start();
require_once "db.php";

$error = "";
$email = "";

// Retrieve registration success message

$message = $_SESSION['registration_message'] ?? '';

unset($_SESSION['registration_message']);


// Generate CSRF token

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}


// Handle login request

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate CSRF token

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $error = "Invalid request. Please refresh the page.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === ''
    ) {

        $error = "Please enter a valid email and password.";

    } else {

        try {

            // Retrieve user from database

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id, name, email, password, role, status
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "s",
                $email
            );

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            $user = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);


            // Verify login credentials

            if (!$user ||
                !password_verify(
                    $password,
                    $user['password']
                )) {

                $error = "Invalid email or password.";

            } elseif ($user['status'] === 'pending') {

                $error =
                    "Your account is awaiting administrator approval.";

            } elseif ($user['status'] === 'suspended') {

                $error =
                    "Your account has been suspended.";

            } elseif ($user['status'] !== 'active') {

                $error = "Your account is not active.";

            } else {

                // Role-based dashboard routes

                $routes = [

                    "customer" => "customer/dashboard.php",

                    "shop_owner" => "owner/dashboard.php",

                    "admin" => "admin/dashboard.php"

                ];

                if (!isset($routes[$user['role']])) {

                    $error = "Invalid account role.";

                } else {

                    // Prevent session fixation

                    session_regenerate_id(true);

                    // Store authenticated user details

                    $_SESSION['id'] = $user['id'];

                    $_SESSION['name'] = $user['name'];

                    $_SESSION['role'] = $user['role'];

                    $_SESSION['csrf_token'] =
                        bin2hex(random_bytes(32));

                    // Redirect to correct dashboard

                    header(
                        "Location: " .
                        $routes[$user['role']]
                    );

                    exit();

                }
            }

        } catch (Throwable $e) {

            $error = "Unable to log in. Please try again.";

            error_log($e->getMessage());

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=7">

</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="auth-page">

    <div class="auth-card">

        <span class="section-label">
            WELCOME BACK
        </span>

        <h1>Sign in to FindWear.</h1>

        <p class="auth-intro">

            Discover your favourite fashion
            and connect with local stores.

        </p>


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


        <form method="POST" class="auth-form">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars(
                       $_SESSION['csrf_token'],
                       ENT_QUOTES,
                       'UTF-8'
                   ) ?>">

            <div class="search-field">

                <label for="email">
                    Email address
                </label>

                <input type="email"
                       id="email"
                       name="email"
                       placeholder="Enter your email"
                       autocomplete="email"
                       value="<?= htmlspecialchars(
                           $email,
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>"
                       required>

            </div>

            <div class="search-field">

                <label for="password">
                    Password
                </label>

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Enter your password"
                       autocomplete="current-password"
                       required>

            </div>

            <button type="submit"
                    class="auth-btn">

                Sign In

            </button>

        </form>

        <p class="auth-bottom">

            Don't have an account?

            <a href="register.php">
                Create Account
            </a>

        </p>

    </div>

</main>

</body>
</html>
