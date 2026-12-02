
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Allow: POST");

    respond(405, [
        "success" => false,
        "error" => "Method not allowed."
    ]);
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    respond(403, [
        "success" => false,
        "error" => "Invalid request token."
    ]);
}

// Validate inventory ID
$inventoryId = filter_input(
    INPUT_POST,
    'inventory_id',
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 2147483647
        ]
    ]
);

$eventType = $_POST['event_type'] ?? '';
$source = $_POST['source'] ?? '';

$allowedEvents = [
    'recommendation_click',
    'directions_click'
];

$allowedSources = [
    'normal',
    'ai',
    'visual',
    'recommendation'
];

if (
    !$inventoryId ||
    !in_array($eventType, $allowedEvents, true) ||
    !in_array($source, $allowedSources, true)
) {

    respond(400, [
        "success" => false,
        "error" => "Invalid event data."
    ]);
}

// Session-based rate limiting
$currentTime = time();

if (
    !isset($_SESSION['analytics_rate_start']) ||
    $currentTime - $_SESSION['analytics_rate_start'] >= 60
) {

    $_SESSION['analytics_rate_start'] = $currentTime;
    $_SESSION['analytics_rate_count'] = 0;
}

if (
    ($_SESSION['analytics_rate_count'] ?? 0) >= 60
) {

    respond(429, [
        "success" => false,
        "error" => "Too many tracking requests."
    ]);
}

$_SESSION['analytics_rate_count'] =
    ($_SESSION['analytics_rate_count'] ?? 0) + 1;

// Duplicate click protection
if (
    !isset($_SESSION['analytics_clicks']) ||
    !is_array($_SESSION['analytics_clicks'])
) {

    $_SESSION['analytics_clicks'] = [];
}

// Remove expired entries
foreach (
    $_SESSION['analytics_clicks']
    as $key => $timestamp
) {

    if ($currentTime - $timestamp >= 10) {

        unset($_SESSION['analytics_clicks'][$key]);
    }
}

$eventKey =
    $inventoryId . ":" .
    $eventType . ":" .
    $source;

// Ignore repeated clicks within ten seconds
if (isset($_SESSION['analytics_clicks'][$eventKey])) {

    respond(200, [
        "success" => true,
        "duplicate" => true
    ]);
}

// Load database and analytics backend
require_once __DIR__ . "/../db.php";

require_once __DIR__ .
    "/../includes/analytics.php";

// Record customer interaction
$success = trackProductEvent(
    $conn,
    $inventoryId,
    $eventType,
    $source,
    null
);

if (!$success) {

    respond(422, [
        "success" => false,
        "error" => "Unable to record event."
    ]);
}

$_SESSION['analytics_clicks'][$eventKey] =
    $currentTime;

respond(200, [
    "success" => true,
    "duplicate" => false
]);
