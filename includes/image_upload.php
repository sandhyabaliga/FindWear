
<?php

function uploadProductImage(array $file): ?string
{
    // Image upload is optional
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE)
        === UPLOAD_ERR_NO_FILE) {

        return null;

    }

    // Check upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {

        throw new RuntimeException(
            "Image upload failed."
        );

    }

    // Check required PHP extensions
    if (!extension_loaded('gd') ||
        !extension_loaded('fileinfo')) {

        throw new RuntimeException(
            "Required image processing extensions are unavailable."
        );

    }

    $tmpPath = $file['tmp_name'];

    // Verify that this is an actual HTTP upload
    if (!is_uploaded_file($tmpPath)) {

        throw new RuntimeException(
            "Invalid uploaded file."
        );

    }

    // Maximum file size: 5 MB
    $maxSize = 5 * 1024 * 1024;

    $fileSize = filesize($tmpPath);

    if ($fileSize === false ||
        $fileSize <= 0 ||
        $fileSize > $maxSize) {

        throw new RuntimeException(
            "Image must be smaller than 5 MB."
        );

    }

    // Detect actual file MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mime = $finfo->file($tmpPath);

    $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!in_array($mime, $allowedTypes, true)) {

        throw new RuntimeException(
            "Only JPEG, PNG and WebP images are allowed."
        );

    }

    // Verify actual image dimensions
    $imageInfo = @getimagesize($tmpPath);

    if ($imageInfo === false ||
        $imageInfo['mime'] !== $mime) {

        throw new RuntimeException(
            "Invalid image file."
        );

    }

    $width = $imageInfo[0];
    $height = $imageInfo[1];

    if ($width <= 0 ||
        $height <= 0 ||
        $width > 4096 ||
        $height > 4096) {

        throw new RuntimeException(
            "Image dimensions must not exceed 4096 x 4096."
        );

    }

    // Decode uploaded image
    switch ($mime) {

        case 'image/jpeg':

            $source = @imagecreatefromjpeg($tmpPath);
            break;

        case 'image/png':

            $source = @imagecreatefrompng($tmpPath);
            break;

        case 'image/webp':

            $source = @imagecreatefromwebp($tmpPath);
            break;

        default:

            throw new RuntimeException(
                "Unsupported image format."
            );

    }

    if ($source === false) {

        throw new RuntimeException(
            "Unable to decode image."
        );

    }

    $canvas = null;

    try {

        // Resize without changing aspect ratio
        $maxDimension = 1024;

        $scale = min(
            $maxDimension / $width,
            $maxDimension / $height,
            1
        );

        $newWidth = max(
            1,
            (int)round($width * $scale)
        );

        $newHeight = max(
            1,
            (int)round($height * $scale)
        );

        $canvas = imagecreatetruecolor(
            $newWidth,
            $newHeight
        );

        if ($canvas === false) {

            throw new RuntimeException(
                "Unable to process image."
            );

        }

        // White background for transparent images
        $white = imagecolorallocate(
            $canvas,
            255,
            255,
            255
        );

        imagefill($canvas, 0, 0, $white);

        // Resize image
        $resized = imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $newWidth,
            $newHeight,
            $width,
            $height
        );

        if (!$resized) {

            throw new RuntimeException(
                "Unable to resize image."
            );

        }

        // Generate secure random filename
        $filename =
            bin2hex(random_bytes(16)) . ".jpg";

        // Determine upload directory
        $uploadDirectory =
            dirname(__DIR__) . "/uploads/products/";

        if (!is_dir($uploadDirectory) ||
            !is_writable($uploadDirectory)) {

            throw new RuntimeException(
                "Upload directory is unavailable."
            );

        }

        $destination =
            $uploadDirectory . $filename;

        // Re-encode as a clean JPEG image
        if (!imagejpeg($canvas, $destination, 85) ||
            !is_file($destination) ||
            filesize($destination) <= 0) {

            if (is_file($destination)) {
                unlink($destination);
            }

            throw new RuntimeException(
                "Unable to save product image."
            );

        }

        // Return path for MySQL database
        return "uploads/products/" . $filename;

    } finally {

        // Release image memory
        imagedestroy($source);

        if ($canvas instanceof GdImage) {
            imagedestroy($canvas);
        }

    }
}
