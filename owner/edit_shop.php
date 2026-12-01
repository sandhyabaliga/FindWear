
<?php
session_start();
require_once "../db.php";

// Allow only shop owners
if (!isset($_SESSION['id']) ||
    ($_SESSION['role'] ?? '') !== 'shop_owner') {

    header("Location: ../login.php");
    exit();
}

$owner_id = (int) $_SESSION['id'];
$error = "";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

// Retrieve owner's shop
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM shops WHERE owner_id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$shop = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

// Redirect if owner has no shop
if (!$shop) {
    header("Location: add_shop.php");
    exit();
}

// Handle shop update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $area = trim($_POST['area'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $latitude = filter_var(
        $_POST['latitude'] ?? '',
        FILTER_VALIDATE_FLOAT
    );

    $longitude = filter_var(
        $_POST['longitude'] ?? '',
        FILTER_VALIDATE_FLOAT
    );

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh.";

    } elseif (
        $name === '' ||
        $address === '' ||
        $area === '' ||
        $city === ''
    ) {

        $error = "Please complete all required fields.";

    } elseif (
        strlen($name) > 150 ||
        strlen($area) > 100 ||
        strlen($city) > 80 ||
        strlen($phone) > 20
    ) {

        $error = "One or more fields exceed the allowed length.";

    } elseif (
        $latitude === false ||
        $longitude === false ||
        abs($latitude) > 90 ||
        abs($longitude) > 180
    ) {

        $error = "Please select a valid store location.";

    } else {

        // Generate Google Maps link automatically
        $maps_link =
            "https://www.google.com/maps/search/?api=1&query=" .
            urlencode($latitude . "," . $longitude);

        // Check whether significant details changed
        $requiresReview =
            $name !== $shop['name'] ||
            $address !== $shop['address'] ||
            $area !== $shop['area'] ||
            $city !== $shop['city'] ||
            $shop['latitude'] === null ||
            $shop['longitude'] === null ||
            abs($latitude - (float)$shop['latitude']) > 0.0000001 ||
            abs($longitude - (float)$shop['longitude']) > 0.0000001;

        $is_approved = $requiresReview
            ? 0
            : (int) $shop['is_approved'];

        try {

            $shop_id = (int) $shop['id'];

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE shops SET
                    name = ?,
                    address = ?,
                    area = ?,
                    city = ?,
                    phone = ?,
                    maps_link = ?,
                    latitude = ?,
                    longitude = ?,
                    is_approved = ?
                 WHERE id = ?
                 AND owner_id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssddiii",
                $name,
                $address,
                $area,
                $city,
                $phone,
                $maps_link,
                $latitude,
                $longitude,
                $is_approved,
                $shop_id,
                $owner_id
            );

            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException("Update failed");
            }

            mysqli_stmt_close($stmt);

            $_SESSION['edit_shop_success'] =
                $requiresReview
                ? "Shop updated. Awaiting administrator reapproval."
                : "Shop updated successfully.";

            header("Location: edit_shop.php");
            exit();

        } catch (Throwable $e) {

            $error = "Unable to update shop.";
            error_log($e->getMessage());

        }
    }
}

$success = $_SESSION['edit_shop_success'] ?? '';
unset($_SESSION['edit_shop_success']);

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

    <title>Edit Shop | FindWear</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">

    <link rel="stylesheet"
          href="../css/style.css?v=12">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="shop-registration">

    <a href="dashboard.php" class="admin-back">
        &larr; Back to Dashboard
    </a>

    <span class="section-label">
        STORE MANAGEMENT
    </span>

    <h1>Edit your store</h1>

    <p class="shop-intro">
        Update your store information and location.
    </p>

    <?php if ((int)$shop['is_approved'] === 1): ?>

        <span class="catalogue-protected">
            Approved Store
        </span>

    <?php else: ?>

        <span class="pending-status">
            Pending Approval
        </span>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="shop-error">
            <?= escape($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success !== ''): ?>

        <div class="auth-success">
            <?= escape($success) ?>
        </div>

    <?php endif; ?>

    <form method="POST"
          class="shop-form"
          style="margin-top:20px;">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape($_SESSION['csrf_token']) ?>">

        <div class="shop-form-grid">

            <div class="search-field">

                <label>Store name</label>

                <input type="text"
                       name="name"
                       maxlength="150"
                       value="<?= escape($shop['name']) ?>"
                       required>

            </div>

            <div class="search-field">

                <label>Phone number</label>

                <input type="tel"
                       name="phone"
                       maxlength="20"
                       value="<?= escape($shop['phone']) ?>">

            </div>

            <div class="search-field">

                <label>Area</label>

                <input type="text"
                       name="area"
                       maxlength="100"
                       value="<?= escape($shop['area']) ?>"
                       required>

            </div>

            <div class="search-field">

                <label>City</label>

                <input type="text"
                       name="city"
                       maxlength="80"
                       value="<?= escape($shop['city']) ?>"
                       required>

            </div>

        </div>

        <div class="search-field">

            <label>Complete address</label>

            <input type="text"
                   name="address"
                   value="<?= escape($shop['address']) ?>"
                   required>

        </div>

        <h2>Store location</h2>

        <p>
            Click on the map or drag the marker
            to update your store location.
        </p>

        <button type="button"
                id="locate-btn"
                class="approve-btn">

            Use My Current Location

        </button>

        <p id="location-status"
           aria-live="polite"></p>

        <div id="shop-picker-map"></div>

        <div class="shop-form-grid">

            <div class="search-field">

                <label>Latitude</label>

                <input type="text"
                       id="latitude"
                       name="latitude"
                       value="<?= escape($shop['latitude']) ?>"
                       readonly
                       required>

            </div>

            <div class="search-field">

                <label>Longitude</label>

                <input type="text"
                       id="longitude"
                       name="longitude"
                       value="<?= escape($shop['longitude']) ?>"
                       readonly
                       required>

            </div>

        </div>

        <p class="shop-intro">
            Changes to your store name, address or
            location require administrator reapproval.
        </p>

        <button type="submit"
                id="save-shop-btn"
                class="shop-save-btn">

            Update Store

        </button>

    </form>

</main>

<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js">
</script>

<script>

const latitudeInput =
    document.getElementById("latitude");

const longitudeInput =
    document.getElementById("longitude");

const saveButton =
    document.getElementById("save-shop-btn");

const locationStatus =
    document.getElementById("location-status");

const existingLat = parseFloat(latitudeInput.value);
const existingLng = parseFloat(longitudeInput.value);

const hasLocation =
    Number.isFinite(existingLat) &&
    Number.isFinite(existingLng) &&
    Math.abs(existingLat) <= 90 &&
    Math.abs(existingLng) <= 180;

// Default map view: coastal Karnataka
const map = L.map("shop-picker-map").setView(
    hasLocation
        ? [existingLat, existingLng]
        : [13.3409, 74.7421],
    hasLocation ? 16 : 12
);

L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        attribution: "&copy; OpenStreetMap contributors",
        maxZoom: 19
    }
).addTo(map);

let marker = null;

function setLocation(lat, lng) {

    latitudeInput.value = lat.toFixed(8);
    longitudeInput.value = lng.toFixed(8);

    if (marker) {

        marker.setLatLng([lat, lng]);

    } else {

        marker = L.marker(
            [lat, lng],
            { draggable: true }
        ).addTo(map);

        marker.on("dragend", function () {

            const position = marker.getLatLng();

            setLocation(position.lat, position.lng);

        });
    }

    saveButton.disabled = false;

    locationStatus.textContent =
        "Store location selected.";

}

// Show existing shop location
if (hasLocation) {

    setLocation(existingLat, existingLng);

} else {

    saveButton.disabled = true;

}

// Select new location by clicking
map.on("click", function (event) {

    setLocation(
        event.latlng.lat,
        event.latlng.lng
    );

});

// Use browser geolocation
document.getElementById("locate-btn")
    .addEventListener("click", function () {

        if (!navigator.geolocation) {

            locationStatus.textContent =
                "Geolocation is not supported.";

            return;
        }

        locationStatus.textContent =
            "Finding your location...";

        navigator.geolocation.getCurrentPosition(

            function (position) {

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                setLocation(lat, lng);

                map.setView([lat, lng], 17);

            },

            function () {

                locationStatus.textContent =
                    "Unable to access location. Select it manually on the map.";

            },

            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }

        );

    });

</script>

</body>
</html>
