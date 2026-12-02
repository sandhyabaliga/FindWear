
<?php

function askGemini(
    string $prompt,
    bool $jsonMode = false
): string
{
    // Load private configuration
    $config = require "C:/xampp/findwear_config/gemini.php";

    $apiKey = $config['gemini_api_key'] ?? '';

    if (empty($apiKey)) {
        throw new RuntimeException(
            "Gemini API key is missing."
        );
    }

    // Use our tested Gemini model
    $model = "gemini-3.5-flash-lite";

    $url =
        "https://generativelanguage.googleapis.com/v1beta/models/"
        . $model . ":generateContent";

    // Prepare request
    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ]
    ];

    // Enable JSON mode when required
    if ($jsonMode) {

        $data["generationConfig"] = [
            "responseMimeType" => "application/json"
        ];

    }

    $payload = json_encode(
        $data,
        JSON_THROW_ON_ERROR
    );

    // Maximum number of attempts
    $maxAttempts = 3;

    for (
        $attempt = 1;
        $attempt <= $maxAttempts;
        $attempt++
    ) {

        $ch = curl_init($url);

        curl_setopt_array($ch, [

            CURLOPT_RETURNTRANSFER => true,

            CURLOPT_POST => true,

            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "x-goog-api-key: " . $apiKey
            ],

            CURLOPT_POSTFIELDS => $payload,

            CURLOPT_CONNECTTIMEOUT => 5,

            CURLOPT_TIMEOUT => 8

        ]);

        $response = curl_exec($ch);

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $curlError = curl_errno($ch);

        curl_close($ch);

        // Successful API response
        if ($response !== false && $httpCode === 200) {

            $result = json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $answer = "";

            foreach (
                $result['candidates'][0]['content']['parts'] ?? []
                as $part
            ) {

                if (empty($part['thought'])) {
                    $answer .= $part['text'] ?? '';
                }

            }

            if (trim($answer) === '') {

                throw new RuntimeException(
                    "Gemini returned an empty response."
                );

            }

            return trim($answer);

        }

        // Check whether error is temporary
        $retryable =
            in_array(
                $httpCode,
                [500, 502, 503, 504],
                true
            )
            ||
            in_array(
                $curlError,
                [
                    CURLE_OPERATION_TIMEDOUT,
                    CURLE_COULDNT_CONNECT
                ],
                true
            );

        // Retry temporary errors
        if ($retryable && $attempt < $maxAttempts) {

            $delay = 2 ** ($attempt - 1);

            error_log(
                "Gemini attempt $attempt failed. Retrying."
            );

            // Exponential backoff with random jitter
            usleep(
                ($delay * 1000000)
                + random_int(0, 250000)
            );

            continue;

        }

        // Handle API quota errors
        if ($httpCode === 429) {

            throw new RuntimeException(
                "Gemini API usage limit reached."
            );

        }

        // Handle persistent failures
        throw new RuntimeException(
            "Gemini request failed. HTTP status: "
            . $httpCode
        );

    }

    throw new RuntimeException(
        "Gemini is temporarily unavailable."
    );
}
