
<?php

session_start();
require_once "../db.php";

// Allow only shop owners

if (!isset($_SESSION['id']) ||
    $_SESSION['role'] !== 'shop_owner') {

    header("Location: ../login.php");
    exit();
}

$owner_id = (int) $_SESSION['id'];
$error = "";

// CSRF protection

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

// Check whether owner already has a shop

$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM shops WHERE owner_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$existing = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($existing) > 0) {

    header("Location: edit_shop.php");
    exit();
}

mysqli_stmt_close($stmt);


// SAVE SHOP DETAILS

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $shop_name = trim($_POST['shop_name'] ?? '');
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

    // Validate CSRF token

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $error = "Invalid request. Please refresh the page.";

    } elseif (
        $shop_name === '' ||
        $address === '' ||
        $area === '' ||
        $city === '' ||
        $phone === ''
    ) {

        $error = "Please complete all required fields.";

    } elseif (
        $latitude === false ||
        $longitude === false ||
        $latitude < -90 ||
        $latitude > 90 ||
        $longitude < -180 ||
        $longitude > 180
    ) {

        $error = "Please select a valid shop location.";

    } else {

        // Automatically generate Google Maps link

        $maps_link =
            "https://www.google.com/maps/search/?api=1&query=" .
            urlencode($latitude . "," . $longitude);

        try {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO shops
                (
                    owner_id,
                    name,
                    address,
                    area,
                    city,
                    phone,
                    maps_link,
                    latitude,
                    longitude,
                    is_approved
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issssssdd",
                $owner_id,
                $shop_name,
                $address,
                $area,
                $city,
                $phone,
                $maps_link,
                $latitude,
                $longitude
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header("Location: dashboard.php?shop_added=1");
            exit();

        } catch (Throwable $e) {

            $error = "Unable to save shop details.";
        }
    }
}

$base = "../";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register Your Store | FindWear</title>

    <link rel="stylesheet"
          href="../css/style.css?v=5">

    <!-- Leaflet CSS -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">

</head>

<body class="fw-home">

<?php include("../navbar.php"); ?>

<main class="shop-registration">

    <span class="section-label">
        GROW YOUR BUSINESS
    </span>

    <h1>Register your store.</h1>

    <p class="shop-intro">
        Add your store details and select its location
        to help nearby customers discover your products.
    </p>

    <?php if ($error !== ''): ?>

        <div class="shop-error">

            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>

        </div>

    <?php endif; ?>

    <form method="POST" class="shop-form">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <h2>Store information</h2>

        <div class="shop-form-grid">

            <div class="search-field">

                <label>Shop name</label>

                <input type="text"
                       name="shop_name"
                       maxlength="150"
                       placeholder="Enter shop name"
                       required>

            </div>

            <div class="search-field">

                <label>Phone number</label>

                <input type="tel"
                       name="phone"
                       maxlength="20"
                       placeholder="Enter phone number"
                       required>

            </div>

            <div class="search-field">

                <label>Area</label>

                <input type="text"
                       name="area"
                       maxlength="100"
                       placeholder="Enter locality"
                       required>

            </div>

            <div class="search-field">

                <label>City</label>

                <input type="text"
                       name="city"
                       maxlength="80"
                       placeholder="Enter city"
                       required>

            </div>

        </div>

        <div class="search-field">

            <label>Complete address</label>

            <input type="text"
                   name="address"
                   placeholder="Building, street and landmark"
                   required>

        </div>

        <hr>

        <h2>Pin your store location</h2>

        <p class="shop-intro">
            Click on the map or drag the marker
            to select your exact shop location.
        </p>

        <button type="button"
                id="shop-locate-btn">

            Use My Current Location

        </button>

        <div id="shop-picker-map"></div>

        <p id="shop-location-status" role="status">
            No location selected.
        </p>

        <div class="shop-form-grid">

            <div class="search-field">

                <label>Latitude</label>

                <input type="text"
                       id="latitude"
                       name="latitude"
                       readonly>

            </div>

            <div class="search-field">

                <label>Longitude</label>

                <input type="text"
                       id="longitude"
                       name="longitude"
                       readonly>

            </div>

        </div>

        <button type="submit"
                class="shop-save-btn"
                id="save-shop"
                disabled>

            Register Store

        </button>

        <p class="shop-intro">
            Your shop will appear publicly after
            administrator approval.
        </p>

    </form>

</main>

<!-- Leaflet JavaScript -->

<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const pickerMap = L.map("shop-picker-map")
    .setView([12.9141, 74.8560], 12);

L.tileLayer(
    "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        maxZoom: 19,
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }
).addTo(pickerMap);

let shopMarker = null;


// UPDATE COORDINATE FIELDS

function updateCoordinates(lat, lng) {

    document.getElementById("latitude").value =
        lat.toFixed(8);

    document.getElementById("longitude").value =
        lng.toFixed(8);

    document.getElementById(
        "shop-location-status"
    ).textContent = "Store location selected.";

    document.getElementById(
        "save-shop"
    ).disabled = false;
}


// PLACE OR UPDATE MARKER

function selectLocation(lat, lng) {

    if (shopMarker) {

        shopMarker.setLatLng([lat, lng]);

    } else {

        shopMarker = L.marker(
            [lat, lng],
            {
                draggable: true
            }
        ).addTo(pickerMap);

        shopMarker.bindPopup("Your store location");

        shopMarker.on("dragend", function () {

            const position = shopMarker.getLatLng();

            updateCoordinates(
                position.lat,
                position.lng
            );

        });
    }

    updateCoordinates(lat, lng);
}


// HANDLE MAP CLICK

pickerMap.on("click", function (event) {

    selectLocation(
        event.latlng.lat,
        event.latlng.lng
    );

});


// DETECT CURRENT LOCATION

document.getElementById("shop-locate-btn")
    .addEventListener("click", function () {

        const status = document.getElementById(
            "shop-location-status"
        );

        if (!navigator.geolocation) {

            status.textContent =
                "Location is not supported.";

            return;
        }

        status.textContent =
            "Detecting your location...";

        navigator.geolocation.getCurrentPosition(

            function (position) {

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                pickerMap.setView([lat, lng], 16);

                selectLocation(lat, lng);

            },

            function (error) {

                status.textContent =
                    "Location unavailable. Select manually.";

            },

            {
                enableHighAccuracy: true,
                timeout: 15000
            }

        );

    });

</script>

</body>
</html>
