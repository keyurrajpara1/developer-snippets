<?php
$apiKey = "";
$url = "https://generativelanguage.googleapis.com/v1beta/interactions";
// Request data
$data = [
    // "model" => "gemini-3.8-flash",
    // "model" => "gemini-2.5-flash",
    "model" => "gemini-3.5-flash-lite",
    "input" => "Explain how AI works in a few words"
];
// Initialize cURL
$ch = curl_init($url);
// Set cURL options
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "x-goog-api-key: " . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($data)
]);
// Execute API request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if (curl_errno($ch)) {
    echo "cURL Error: " . curl_error($ch);
} else {
    $responseData = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300) {
        // Extract AI-generated text
        foreach ($responseData['steps'] ?? [] as $step) {
            if ($step['type'] === 'model_output') {
                foreach ($step['content'] ?? [] as $content) {
                    if ($content['type'] === 'text') {
                        echo "<h3>Gemini Response:</h3>";
                        echo htmlspecialchars($content['text']);
                    }
                }
            }
        }
    } else {
        echo "<h3>API Error:</h3>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }
}
curl_close($ch);
?>