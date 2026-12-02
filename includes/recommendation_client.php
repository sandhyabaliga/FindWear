
<?php

function getRecommendations(
    int $inventoryId,
    int $topK = 5
): array {

    // Validate inventory ID
    if ($inventoryId < 1) {

        return [
            "success" => false,
            "error" => "Invalid product selection."
        ];
    }

    // Check PHP cURL availability
    if (!function_exists('curl_init')) {

        error_log("PHP cURL is unavailable.");

        return [
            "success" => false,
            "error" => "Recommendation service unavailable."
        ];
    }

    // Limit number of recommendations
    $topK = max(1, min(20, $topK));

    // Build Flask API URL
    $apiUrl =
        "http://127.0.0.1:5000/recommendations/"
        . $inventoryId
        . "?top_k="
        . $topK;

    $ch = curl_init($apiUrl);

    if ($ch === false) {

        return [
            "success" => false,
            "error" => "Recommendation service unavailable."
        ];
    }

    try {

        curl_setopt_array($ch, [

            CURLOPT_RETURNTRANSFER => true,

            CURLOPT_HTTPGET => true,

            CURLOPT_CONNECTTIMEOUT => 3,

            CURLOPT_TIMEOUT => 60,

            CURLOPT_FOLLOWLOCATION => false,

            CURLOPT_HTTPHEADER => [
                "Accept: application/json"
            ]

        ]);

        $response = curl_exec($ch);

        // Handle Python API connection failure
        if ($response === false) {

            error_log(
                "Recommendation API: "
                . curl_error($ch)
            );

            return [
                "success" => false,
                "error" => "Recommendation service unavailable."
            ];
        }

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        // Decode JSON response
        $data = json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        // Handle unavailable product
        if ($httpCode === 404) {

            return [
                "success" => false,
                "error" => "Selected product is unavailable."
            ];
        }

        // Validate API response
        if (
            $httpCode !== 200 ||
            !is_array($data) ||
            ($data['success'] ?? false) !== true ||
            !is_array($data['results'] ?? null)
        ) {

            error_log(
                "Recommendation API returned HTTP "
                . $httpCode
            );

            return [
                "success" => false,
                "error" => "Unable to retrieve recommendations."
            ];
        }

        return $data;

    } catch (Throwable $e) {

        error_log(
            "Recommendation client: "
            . $e->getMessage()
        );

        return [
            "success" => false,
            "error" => "Unable to retrieve recommendations."
        ];

    } finally {

        curl_close($ch);
    }
}
