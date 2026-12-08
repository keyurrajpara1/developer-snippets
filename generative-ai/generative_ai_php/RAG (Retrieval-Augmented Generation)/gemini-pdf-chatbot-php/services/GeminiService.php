<?php
require_once __DIR__ . '/../config/config.php';
class GeminiService
{
    private const EMBEDDING_MODEL = 'gemini-embedding-001';
    private const GENERATION_MODEL = 'gemini-3.5-flash-lite';
    /**
     * Send HTTP request to Gemini API.
     */
    private static function request(
        string $url,
        array $payload
    ): array {
        $jsonPayload = json_encode(
            $payload,
            JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE
        );
        if ($jsonPayload === false) {
            throw new Exception(
                'Unable to encode Gemini request: ' . json_last_error_msg()
            );
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . GEMINI_API_KEY
            ],
            CURLOPT_POSTFIELDS => $jsonPayload,
            CURLOPT_TIMEOUT => 120
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception(
                'Gemini API request failed: ' . $error
            );
        }
        curl_close($ch);
        $data = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = $data['error']['message'] ?? $response;
            throw new Exception(
                'Gemini API error: ' . $message
            );
        }
        if (!is_array($data)) {
            throw new Exception(
                'Invalid response received from Gemini API.'
            );
        }
        return $data;
    }
    /**
     * Generate embedding for text.
     */
    public static function createEmbedding(
        string $text,
        string $taskType = 'RETRIEVAL_QUERY'
    ): array {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . self::EMBEDDING_MODEL
            . ':embedContent';
        $payload = [
            'model' => 'models/' . self::EMBEDDING_MODEL,
            'content' => [
                'parts' => [
                    [
                        'text' => $text
                    ]
                ]
            ],
            'taskType' => $taskType
        ];
        $response = self::request($url, $payload);
        $embedding = $response['embedding']['values'] ?? [];
        if (empty($embedding)) {
            throw new Exception(
                'Embedding not found in Gemini response.'
            );
        }
        return $embedding;
    }
    /**
     * Generate AI answer using Gemini.
     */
    public static function generateAnswer(
        string $prompt
    ): string {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . self::GENERATION_MODEL
            . ':generateContent';
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ]
        ];
        $response = self::request($url, $payload);
        $answer = $response['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if ($answer === '') {
            throw new Exception(
                'No text response received from Gemini.'
            );
        }
        return trim($answer);
    }
}
