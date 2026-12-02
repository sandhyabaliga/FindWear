
<?php

session_start();

require_once __DIR__ . "/db.php";

require_once __DIR__ .
    "/includes/visual_search_client.php";

require_once __DIR__ .
    "/includes/analytics.php";
require_once __DIR__ . "/includes/customer_history.php";

$base = "";
$error = "";
$products = [];
$searched = false;
$searchTime = 0;
$searchId = null;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

function escape($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Handle visual search
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $file = $_FILES['query_image'] ?? null;

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $token
        )
    ) {

        $error = "Invalid request. Please refresh.";

    } elseif (
        time() -
        ($_SESSION['last_visual_search'] ?? 0) < 5
    ) {

        $error =
            "Please allow a few seconds between searches.";

    } elseif (
        !is_array($file) ||
        ($file['error'] ?? null) !== UPLOAD_ERR_OK
    ) {

        $error = "Please select a valid photograph.";

    } elseif (
        !is_string($file['tmp_name'] ?? null) ||
        !is_uploaded_file($file['tmp_name'])
    ) {

        $error = "Invalid uploaded file.";

    } else {

        try {

            $tmpPath = $file['tmp_name'];

            $fileSize = filesize($tmpPath);

            if (
                $fileSize === false ||
                $fileSize <= 0 ||
                $fileSize > 5 * 1024 * 1024
            ) {

                throw new InvalidArgumentException(
                    "Image must not exceed 5 MB."
                );
            }

            // Validate actual file type
            $finfo = new finfo(FILEINFO_MIME_TYPE);

            $mime = $finfo->file($tmpPath);

            $allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (
                !in_array(
                    $mime,
                    $allowedTypes,
                    true
                )
            ) {

                throw new InvalidArgumentException(
                    "Only JPEG, PNG and WebP are allowed."
                );
            }

            // Validate image dimensions
            $imageInfo = @getimagesize($tmpPath);

            if (
                $imageInfo === false ||
                $imageInfo['mime'] !== $mime ||
                $imageInfo[0] <= 0 ||
                $imageInfo[1] <= 0 ||
                $imageInfo[0] > 4096 ||
                $imageInfo[1] > 4096
            ) {

                throw new InvalidArgumentException(
                    "Invalid image or image dimensions exceed 4096 pixels."
                );
            }

            $_SESSION['last_visual_search'] = time();

            $searched = true;

            // Measure PHP-to-Python response time
            $startTime = microtime(true);

            // Send temporary upload directly to Flask
            $result = visualSearchWithPython(
                $tmpPath,
                10
            );

            $responseTimeMs = (
                microtime(true) - $startTime
            ) * 1000;

            if (
                !($result['success'] ?? false) ||
                !is_array($result['results'] ?? null)
            ) {

                error_log(
                    $result['error'] ??
                    "Visual search failed."
                );

                throw new RuntimeException(
                    "Visual search is currently unavailable. "
                    . "Please try again."
                );
            }

            $products = $result['results'];

            $searchTime =
                (float)($result['search_time'] ?? 0);


            // ====================================
            // VISUAL SEARCH ANALYTICS
            // ====================================

            $searchId = trackSearch(

                $conn,

                'visual',

                [],

                count($products),

                $responseTimeMs
            );
            saveCustomerSearch(
    'visual',
    [],
    count($products)
);


            // ====================================
            // PRODUCT IMPRESSION TRACKING
            // ====================================

            trackProductImpressions(

                $conn,

                $products,

                'visual',

                $searchId
            );

        } catch (InvalidArgumentException $e) {

            $error = $e->getMessage();

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $error =
                "Unable to complete visual search. "
                . "Please try again.";

        } finally {

            // Remove temporary PHP upload
            if (
                isset($tmpPath) &&
                is_uploaded_file($tmpPath)
            ) {

                @unlink($tmpPath);
            }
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

    <title>Visual Search | FindWear</title>

    <link rel="stylesheet"
          href="css/style.css?v=25">
<?php require __DIR__ . "/includes/analytics_loader.php"; ?>
</head>

<body class="fw-home">

<?php include("navbar.php"); ?>

<main class="visual-search-page">

    <section class="visual-hero">

        <span class="section-label">

            ✦ AI-POWERED VISUAL DISCOVERY

        </span>

        <h1>See it. Love it.</h1>

        <h1 class="visual-accent">

            Find it nearby.

        </h1>

        <p>

            Found an outfit you love? Upload a photograph
            and discover visually similar fashion products
            available at local stores.

        </p>

    </section>

    <form method="POST"
          enctype="multipart/form-data"
          id="visual-search-form"
          class="visual-upload-form">

        <input type="hidden"
               name="csrf_token"
               value="<?= escape(
                   $_SESSION['csrf_token']
               ) ?>">

        <div class="visual-drop-zone"
             id="drop-zone">

            <div id="upload-prompt">

                <div class="visual-upload-icon">

                    📷

                </div>

                <h2>Upload your inspiration</h2>

                <p>

                    Drag and drop a clothing photograph
                    or browse your files.

                </p>

            </div>

            <img id="query-preview"
                 alt="Selected query image"
                 hidden>

            <p id="selected-filename"
               class="visual-filename"></p>

            <input type="file"
                   name="query_image"
                   id="query-image"
                   accept="image/jpeg,image/png,image/webp"
                   required>

            <label for="query-image"
                   class="visual-browse-btn">

                Choose photograph

            </label>

            <button type="button"
                    id="remove-image"
                    class="visual-remove-btn"
                    hidden>

                Remove image

            </button>

            <small>

                JPEG, PNG or WebP · Maximum 5 MB

            </small>

        </div>

        <div id="visual-file-error"
             class="shop-error"
             hidden>
        </div>

        <button type="submit"
                id="visual-submit-btn"
                class="visual-submit-btn">

            ✦ Find Similar Products

        </button>

        <div id="visual-loading"
             class="visual-loading"
             hidden>

            <span class="ai-spinner"></span>

            Analysing your image with Computer Vision...

        </div>

    </form>

    <div class="visual-technology">

        <span>✦ Computer Vision</span>

        <span>CLIP Model</span>

        <span>Local Inventory</span>

        <span>Cosine Similarity</span>

    </div>

    <p class="visual-privacy">

        Your photograph is processed by our visual
        search engine and is not intentionally retained
        after processing. Similarity scores represent
        visual feature similarity, not guaranteed matches.

    </p>

    <p class="visual-privacy">

        Search result statistics and processing times
        may be recorded for business analytics.
        Uploaded query photographs are not stored
        in the analytics database.

    </p>

    <?php if ($error !== ""): ?>

        <div class="shop-error">

            <?= escape($error) ?>

        </div>

    <?php endif; ?>

    <?php if ($searched && $error === ""): ?>

        <section class="visual-results">

            <div class="results-heading">

                <h2>Discover similar styles</h2>

                <p>

                    <?= count($products) ?>
                    matching products ·

                    API search time:

                    <?= number_format(
                        $searchTime,
                        2
                    ) ?> seconds

                </p>

            </div>

            <?php if (empty($products)): ?>

                <div class="explore-empty">

                    <h2>No indexed products available</h2>

                    <p>

                        Try again when more local
                        product photographs are available.

                    </p>

                </div>

            <?php else: ?>

                <div class="visual-results-grid">

                    <?php foreach (
                        $products as $rank => $item
                    ): ?>

                        <?php

                        $imagePath =
                            $item['image_path'] ?? '';

                        $similarity = (float)(
                            $item['similarity'] ?? 0
                        );

                        $hasImage =
                            is_string($imagePath)
                            && preg_match(
                                '~^uploads/products/[a-f0-9]{32}\.jpg$~D',
                                $imagePath
                            )
                            && is_file(
                                __DIR__ . "/" . $imagePath
                            );

                        ?>

                        <article class="product-card visual-result-card">

                            <div class="visual-rank">

                                #<?= $rank + 1 ?> Result

                            </div>

                            <div class="search-product-image">

                                <?php if ($hasImage): ?>

                                    <img
                                        src="<?= escape($imagePath) ?>"
                                        alt="<?= escape(
                                            $item['product_name']
                                        ) ?>"
                                        loading="lazy">

                                <?php else: ?>

                                    <div class="search-image-placeholder">

                                        <span>👕</span>

                                        <p>Image not available</p>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="visual-score">

                                Visual similarity:

                                <strong>

                                    <?= number_format(
                                        $similarity,
                                        3
                                    ) ?>

                                </strong>

                            </div>

                            <span class="product-stock">

                                In stock

                            </span>

                            <h2>

                                <?= escape(
                                    $item['product_name']
                                ) ?>

                            </h2>

                            <div class="product-price">

                                <?php if ($item['price'] !== null): ?>

                                    ₹<?= number_format(
                                        (float)$item['price'],
                                        2
                                    ) ?>

                                <?php else: ?>

                                    Contact store for price

                                <?php endif; ?>

                            </div>

                            <p class="product-shop">

                                <?= escape(
                                    $item['shop_name']
                                ) ?>

                            </p>

                            <hr>

                            <p>

                                <b>Category:</b>

                                <?= escape(
                                    $item['category_name']
                                ) ?>

                            </p>

                            <p>

                                <b>Colours:</b>

                                <?= escape($item['colors']) ?>

                            </p>

                            <p>

                                <b>Sizes:</b>

                                <?= escape($item['sizes']) ?>

                            </p>

                            <p>

                                <b>Available quantity:</b>

                                <?= (int)$item['quantity'] ?>

                            </p>

                            <p>

                                <b>Address:</b>

                                <?= escape($item['address']) ?>,

                                <?= escape($item['area']) ?>,

                                <?= escape($item['city']) ?>

                            </p>

                            <?php if (
                                !empty($item['phone'])
                            ): ?>

                                <p>

                                    <b>Phone:</b>

                                    <?= escape($item['phone']) ?>

                                </p>

                            <?php endif; ?>

                            <?php if (
                                is_numeric($item['latitude'] ?? null)
                                && is_numeric($item['longitude'] ?? null)
                                && abs((float)$item['latitude']) <= 90
                                && abs((float)$item['longitude']) <= 180
                            ): ?>

                                <a class="product-map-link"
                                   href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= urlencode(
                                       $item['latitude'] . ',' .
                                       $item['longitude']
                                   ) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer">

                                    Get Directions ↗

                                </a>

                            <?php endif; ?>


                            <!-- FIND SIMILAR PRODUCTS BUTTON -->

                            <a
                                href="recommendations.php?id=<?= (int)$item['inventory_id'] ?>"
                                class="find-similar-btn">

                                ✦ Find Similar Products →

                            </a>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

<script>

const fileInput =
    document.getElementById("query-image");

const preview =
    document.getElementById("query-preview");

const uploadPrompt =
    document.getElementById("upload-prompt");

const dropZone =
    document.getElementById("drop-zone");

const removeButton =
    document.getElementById("remove-image");

const filename =
    document.getElementById("selected-filename");

const form =
    document.getElementById("visual-search-form");

const submitButton =
    document.getElementById("visual-submit-btn");

const fileError =
    document.getElementById("visual-file-error");

let previewUrl = null;


// Clear selected image
function clearImage() {

    if (previewUrl) {

        URL.revokeObjectURL(previewUrl);

        previewUrl = null;
    }

    fileInput.value = "";

    preview.removeAttribute("src");

    preview.hidden = true;

    uploadPrompt.hidden = false;

    removeButton.hidden = true;

    filename.textContent = "";

    fileError.hidden = true;
}


// Validate and preview image
function displayImage(file) {

    fileError.hidden = true;

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type)) {

        clearImage();

        fileError.textContent =
            "Only JPEG, PNG and WebP images are allowed.";

        fileError.hidden = false;

        return;
    }

    if (file.size > 5 * 1024 * 1024) {

        clearImage();

        fileError.textContent =
            "Image must not exceed 5 MB.";

        fileError.hidden = false;

        return;
    }

    if (previewUrl) {

        URL.revokeObjectURL(previewUrl);
    }

    previewUrl = URL.createObjectURL(file);

    preview.src = previewUrl;

    preview.hidden = false;

    uploadPrompt.hidden = true;

    removeButton.hidden = false;

    filename.textContent = file.name;
}


// File picker
fileInput.addEventListener("change", function () {

    if (this.files.length > 0) {

        displayImage(this.files[0]);

    } else {

        clearImage();
    }
});


// Remove image
removeButton.addEventListener(
    "click",
    clearImage
);


// Drag and drop
dropZone.addEventListener("dragover", function (event) {

    event.preventDefault();

    dropZone.classList.add("drag-active");
});


dropZone.addEventListener("dragleave", function () {

    dropZone.classList.remove("drag-active");
});


dropZone.addEventListener("drop", function (event) {

    event.preventDefault();

    dropZone.classList.remove("drag-active");

    const files = event.dataTransfer.files;

    if (files.length > 0) {

        const transfer = new DataTransfer();

        transfer.items.add(files[0]);

        fileInput.files = transfer.files;

        displayImage(files[0]);
    }
});


// Loading animation
form.addEventListener("submit", function (event) {

    if (fileInput.files.length === 0) {

        event.preventDefault();

        return;
    }

    submitButton.disabled = true;

    submitButton.textContent =
        "Finding similar products...";

    document.getElementById(
        "visual-loading"
    ).hidden = false;
});

</script>

</body>
</html>
