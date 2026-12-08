<?php
require_once __DIR__ . '/../config/config.php';
class GeminiService
{
    private static function request(string $url, array $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . GEMINI_API_KEY
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 60
        ]);
        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('Gemini cURL error: ' . $error);
        }
        curl_close($ch);
        $data = json_decode($response, true);
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new Exception(
                'Gemini API error: ' . $response
            );
        }
        if (!is_array($data)) {
            throw new Exception('Invalid Gemini API response.');
        }
        return $data;
    }
    public static function createEmbedding(
        string $text,
        string $taskType = 'RETRIEVAL_QUERY'
    ): array {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:embedContent';
        $payload = [
            'model' => 'models/gemini-embedding-001',
            'content' => [
                'parts' => [
                    ['text' => $text]
                ]
            ],
            'taskType' => $taskType
        ];
        $response = self::request($url, $payload);
        return $response['embedding']['values'] ?? [];
    }
    public static function generateAnswer(string $prompt): string
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent';
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ]
        ];
        $response = self::request($url, $payload);
        return $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
    }
}