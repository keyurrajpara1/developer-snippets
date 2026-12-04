<?php
require_once __DIR__ . '/../config/config.php';
class GeminiService
{
    /*
    |--------------------------------------------------------------------------
    | Call Gemini API
    |--------------------------------------------------------------------------
    */
    private function callGemini(array $contents): string
    {
        $payload = [
            'contents' => $contents,
            'systemInstruction' => [
                'parts' => [
                    [
                        'text' => 'You are a helpful writing assistant. '
                            . 'Provide clear, professional and relevant responses.'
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
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('cURL Error: ' . $error);
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $result = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                $result['error']['message']
                ?? 'Gemini API request failed.'
            );
        }
        $parts = $result['candidates'][0]['content']['parts'] ?? [];
        $text = '';
        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $text .= $part['text'];
            }
        }
        if ($text === '') {
            throw new Exception('Gemini returned an empty response.');
        }
        return $text;
    }
    /*
    |--------------------------------------------------------------------------
    | Zero-Shot Prompting
    |--------------------------------------------------------------------------
    */
    public function generateZeroShot(string $prompt): string
    {
        $contents = [
            [
                'role' => 'user',
                'parts' => [
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ];
        return $this->callGemini($contents);
    }
    /*
    |--------------------------------------------------------------------------
    | Few-Shot Prompting
    |--------------------------------------------------------------------------
    */
    public function generateFewShot(string $prompt): string
    {
        $contents = [
            // Example input
            [
                'role' => 'user',
                'parts' => [
                    [
                        'text' => 'Write a professional leave email.'
                    ]
                ]
            ],
            // Example output
            [
                'role' => 'model',
                'parts' => [
                    [
                        'text' => "Subject: Leave Request\n\n"
                            . "Dear Manager,\n\n"
                            . "I would like to request leave for personal reasons.\n\n"
                            . "Thank you for your consideration.\n\n"
                            . "Best regards"
                    ]
                ]
            ],
            // Actual user input
            [
                'role' => 'user',
                'parts' => [
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ];
        return $this->callGemini($contents);
    }
}