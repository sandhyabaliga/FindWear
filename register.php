
<?php

session_start();
require_once "db.php";

$error = "";
$fullname = "";
$email = "";
$role = "customer";

// Generate CSRF token

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Validate submitted details

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $error = "Invalid request. Please refresh.";

    } elseif ($fullname === '' ||
              strlen($fullname) > 120) {

        $error = "Please enter a valid name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
              || strlen($email) > 180) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8 ||
              strlen($password) > 72) {

        $error = "Password must contain 8 to 72 bytes.";

    } elseif (!in_array(
        $role,
        ['customer', 'shop_owner'],
        true
    )) {

        $error = "Invalid account type.";

    } else {

        // Determine account status

        $status = ($role === 'customer')
            ? 'active'
            : 'pending';

        // Securely hash password

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {

            // Check duplicate email

            $checkStmt = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE email = ?"
            );

            mysqli_stmt_bind_param(
                $checkStmt,
                "s",
                $email
            );

            mysqli_stmt_execute($checkStmt);

            $check = mysqli_stmt_get_result($checkStmt);

            $emailExists =
                mysqli_num_rows($check) > 0;

            mysqli_stmt_close($checkStmt);

            if ($emailExists) {

                $error = "Email already registered.";

            } else {

                // Insert new user

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO users
                    (name, email, password, role, status)
                    VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssss",
                    $fullname,
                    $email,
                    $hashedPassword,
                    $role,
                    $status
                );

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    $_SESSION['registration_message'] =
                        $role === 'shop_owner'
                        ? "Registration successful. Your account is awaiting admin approval."
                        : "Registration successful. You can now log in.";

                    header("Location: login.php");
                    exit();

                } else {

                    $error = mysqli_stmt_errno($stmt) === 1062
                        ? "Email already registered."
                        : "Registration failed. Please try again.";

                }
            }

        } catch (Throwable $e) {

            $error = $e->getCode() === 1062
                ? "Email already registered."
                : "Unable to create account. Please try again.";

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

    <title>Create Account | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=6">

</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="auth-page">

    <div class="auth-card">

        <span class="section-label">
            JOIN THE COMMUNITY
        </span>

        <h1>Create your account.</h1>

        <p class="auth-intro">
            Discover local fashion or grow your business
            with FindWear.
        </p>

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

                <label for="fullname">Full name</label>

                <input type="text"
                       id="fullname"
                       name="fullname"
                       placeholder="Enter your full name"
                       maxlength="120"
                       value="<?= htmlspecialchars(
                           $fullname,
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>"
                       required>

            </div>

            <div class="search-field">

                <label for="email">Email address</label>

                <input type="email"
                       id="email"
                       name="email"
                       placeholder="Enter your email"
                       maxlength="180"
                       value="<?= htmlspecialchars(
                           $email,
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>"
                       required>

            </div>

            <div class="search-field">

                <label for="password">Password</label>

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Minimum 8 characters"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required>

            </div>

            <div class="search-field">

                <label for="role">Account type</label>

                <select name="role" id="role">

                    <option value="customer"
                        <?= $role === 'customer'
                            ? 'selected' : '' ?>>

                        Customer

                    </option>

                    <option value="shop_owner"
                        <?= $role === 'shop_owner'
                            ? 'selected' : '' ?>>

                        Shop Owner

                    </option>

                </select>

            </div>

            <button type="submit" class="auth-btn">

                Create Account

            </button>

        </form>

        <p class="auth-bottom">

            Already have an account?

            <a href="login.php">Login</a>

        </p>

    </div>

</main>

</body>
</html>
