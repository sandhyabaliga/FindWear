<?php

function visualSearchWithPython(string $imagePath, int $topK = 5): array
{
    $apiUrl = "http://127.0.0.1:5000/visual-search";

    if (!function_exists('curl_init')) {
        return [
            "success" => false,
            "error" => "PHP cURL extension is not enabled."
        ];
    }

    if (!is_file($imagePath)) {
        return [
            "success" => false,
            "error" => "Uploaded image file not found."
        ];
    }

    if ($topK < 1 || $topK > 20) {
        $topK = 5;
    }

    $curlFile = new CURLFile($imagePath);

    $postFields = [
        "image" => $curlFile,
        "top_k" => (string)$topK
    ];

    $ch = curl_init($apiUrl);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json"
        ]
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            "success" => false,
            "error" => "Could not connect to Python API: " . $error
        ];
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $data = json_decode($response, true);

    if (!is_array($data)) {
        return [
            "success" => false,
            "error" => "Invalid JSON response from Python API.",
            "raw_response" => $response,
            "http_code" => $httpCode
        ];
    }

    if ($httpCode !== 200) {
        return [
            "success" => false,
            "error" => $data['error'] ?? "Python API returned an error.",
            "http_code" => $httpCode
        ];
    }

    return $data;
}
?>