<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nearby Stores | FindWear</title>

    <!-- FindWear CSS -->
    <link rel="stylesheet" href="css/style.css?v=4">

    <!-- Leaflet CSS -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">

</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<section class="map-section">

    <span class="section-label">
        EXPLORE YOUR NEIGHBOURHOOD
    </span>

    <h1>Discover nearby fashion stores</h1>

    <p>
        Explore local stores and discover fashion
        closer to you.
    </p>

    <button id="locate-btn" type="button">
        Use My Location
    </button>
    <div class="radius-control">

    <label for="radius">Search radius</label>

    <select id="radius" disabled>
        <option value="2">Within 2 km</option>
        <option value="5">Within 5 km</option>
        <option value="10" selected>Within 10 km</option>
        <option value="25">Within 25 km</option>
        <option value="50">Within 50 km</option>
        <option value="100">Within 100 km</option>
    </select>

</div>
    <p id="location-status" role="status"></p>

    <div id="store-map" style="height:500px; width:100%;"></div>
</section>

<!-- Leaflet JavaScript -->

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>


<script>

const map = L.map("store-map")
    .setView([13.3409, 74.7421], 13);

L.tileLayer(
    "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        maxZoom: 19,
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }
).addTo(map);

// Store application data

let allShops = [];
let userLocation = null;
let userMarker = null;
let radiusCircle = null;

const shopLayer = L.layerGroup().addTo(map);

const statusText =
    document.getElementById("location-status");

const radiusSelect =
    document.getElementById("radius");


// HAVERSINE DISTANCE ALGORITHM

function calculateDistance(lat1, lon1, lat2, lon2) {

    const R = 6371;

    const toRadians = degree =>
        degree * Math.PI / 180;

    const dLat = toRadians(lat2 - lat1);
    const dLon = toRadians(lon2 - lon1);

    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRadians(lat1)) *
        Math.cos(toRadians(lat2)) *
        Math.sin(dLon / 2) ** 2;

    const c = 2 * Math.asin(
        Math.sqrt(Math.min(1, Math.max(0, a)))
    );

    return R * c;
}


// DISPLAY SHOPS

function displayShops() {

    shopLayer.clearLayers();

    const radius = Number(radiusSelect.value);

    let visibleShops = [...allShops];

    if (userLocation !== null) {

        visibleShops = allShops.map(shop => ({

            ...shop,

            distance: calculateDistance(
                userLocation.lat,
                userLocation.lng,
                Number(shop.latitude),
                Number(shop.longitude)
            )

        }))
        .filter(shop => shop.distance <= radius)
        .sort((a, b) => a.distance - b.distance);

    }

    const bounds = [];

    visibleShops.forEach(function (shop) {

        const popup = document.createElement("div");

        const heading = document.createElement("h3");
        heading.textContent = shop.name;

        const address = document.createElement("p");
        address.textContent =
            shop.address + ", " +
            shop.area + ", " +
            shop.city;

        popup.appendChild(heading);
        popup.appendChild(address);

        // Display distance

        if (userLocation !== null) {

            const distance =
                document.createElement("p");

            distance.textContent =
                "Distance: " +
                shop.distance.toFixed(2) +
                " km";

            popup.appendChild(distance);

        }

        // Google Maps directions

        const directions =
            document.createElement("a");

        directions.textContent = "Get Directions";

        directions.href =
            "https://www.google.com/maps/dir/?api=1" +
            "&destination=" +
            encodeURIComponent(
                shop.latitude + "," + shop.longitude
            );

        directions.target = "_blank";
        directions.rel = "noopener noreferrer";

        popup.appendChild(directions);

        L.marker([
            Number(shop.latitude),
            Number(shop.longitude)
        ])
        .addTo(shopLayer)
        .bindPopup(popup);

        bounds.push([
            Number(shop.latitude),
            Number(shop.longitude)
        ]);

    });

    if (userLocation !== null) {

        statusText.textContent =
            visibleShops.length +
            " stores found within " +
            radius + " km.";

        // Remove previous radius circle

        if (radiusCircle) {
            map.removeLayer(radiusCircle);
        }

        // Draw selected radius

        radiusCircle = L.circle(
            [userLocation.lat, userLocation.lng],
            {
                radius: radius * 1000,
                color: "#596B46",
                fillColor: "#596B46",
                fillOpacity: 0.08
            }
        ).addTo(map);

        map.fitBounds(
            radiusCircle.getBounds(),
            {
                padding: [20, 20],
                maxZoom: 15
            }
        );

    } else {

        statusText.textContent =
            visibleShops.length +
            " registered stores found.";

        if (bounds.length > 0) {

            map.fitBounds(bounds, {
                padding: [40, 40],
                maxZoom: 15
            });

        }

    }

}


// RETRIEVE SHOPS FROM API

async function loadShops() {

    try {

        const response =
            await fetch("api/shops.php");

        if (!response.ok) {
            throw new Error("API request failed");
        }

        allShops = await response.json();

        if (!Array.isArray(allShops)) {
            throw new Error("Invalid API response");
        }

        displayShops();

    } catch (error) {

        statusText.textContent =
            "Unable to load store locations.";

        console.error(error);

    }

}


// DETECT CUSTOMER LOCATION

document.getElementById("locate-btn")
    .addEventListener("click", function () {

        if (!navigator.geolocation) {

            statusText.textContent =
                "Location is not supported.";

            return;
        }

        statusText.textContent =
            "Detecting your location...";

        navigator.geolocation.getCurrentPosition(

            function (position) {

                userLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };

                if (userMarker) {
                    map.removeLayer(userMarker);
                }

                userMarker = L.circleMarker(
                    [userLocation.lat, userLocation.lng],
                    {
                        radius: 9,
                        color: "#2563eb",
                        fillColor: "#2563eb",
                        fillOpacity: 1
                    }
                )
                .addTo(map)
                .bindPopup("Your current location");

                radiusSelect.disabled = false;

                displayShops();

            },

            function (error) {

                statusText.textContent =
                    "Unable to detect location: " +
                    error.message;

            },

            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }

        );

    });


// HANDLE RADIUS CHANGES

radiusSelect.addEventListener(
    "change",
    displayShops
);


// INITIAL PAGE LOAD

loadShops();

</script>


</body>
</html>
