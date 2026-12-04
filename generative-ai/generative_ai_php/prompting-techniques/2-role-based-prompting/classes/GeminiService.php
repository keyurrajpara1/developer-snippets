<?php
require_once __DIR__ . '/../config/config.php';
class GeminiService
{
    /*
    |--------------------------------------------------------------------------
    | Generate Role-Based Response
    |--------------------------------------------------------------------------
    */
    public function generateRoleBasedResponse(
        string $role,
        string $prompt
    ): string {
        $payload = [
            // Developer instructions / AI persona
            'systemInstruction' => [
                'parts' => [
                    [
                        'text' => "You are a {$role}. "
                            . "Respond according to this role. "
                            . "Provide clear and relevant answers."
                    ]
                ]
            ],
            // Actual user input
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ]
        ];
        $jsonData = json_encode($payload);
        if ($jsonData === false) {
            throw new Exception(
                'JSON encoding error: ' . json_last_error_msg()
            );
        }
        // Initialize cURL
        $ch = curl_init(GEMINI_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . GEMINI_API_KEY
            ],
            CURLOPT_POSTFIELDS => $jsonData,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90
        ]);
        // Execute Gemini API request
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('cURL Error: ' . $error);
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $result = json_decode($response, true);
        // Handle Gemini API errors
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                $result['error']['message']
                ?? 'Gemini API request failed.'
            );
        }
        // Extract generated response
        $parts = $result['candidates'][0]['content']['parts'] ?? [];
        $generatedText = '';
        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $generatedText .= $part['text'];
            }
        }
        if ($generatedText === '') {
            throw new Exception('Gemini returned an empty response.');
        }
        return $generatedText;
    }
}