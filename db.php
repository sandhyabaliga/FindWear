
<?php

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "stocknear";

// Create Connection
$conn = mysqli_connect(
    $servername,
    $username,
    $password,
    $database
);

// Check Connection
if (!$conn) {
    die("Database connection failed.");
}

// Set character encoding
mysqli_set_charset($conn, "utf8mb4");

?>
