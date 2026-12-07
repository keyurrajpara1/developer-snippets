<?php
require_once __DIR__ . '/../config/config.php';
class GeminiEmbeddingService
{
    public static function createEmbedding(string $text)
    {
        $url = GEMINI_EMBEDDING_URL;
        $data = [
            "model" => "models/gemini-embedding-001",
            "content" => [
                "parts" => [
                    [
                        "text" => $text
                    ]
                ]
            ],
            "taskType" => "RETRIEVAL_QUERY"
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . GEMINI_API_KEY
            ],
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_TIMEOUT => 30
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("cURL Error: " . $error);
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $result = json_decode($response, true);
        if ($httpCode !== 200) {
            throw new Exception(
                $result['error']['message'] ?? 'Gemini API request failed'
            );
        }
        $embedding = $result['embedding']['values'] ?? null;
        if (!is_array($embedding)) {
            throw new Exception("Embedding not found in API response");
        }
        return [
            "embedding" => $embedding,
            "dimensions" => count($embedding)
        ];
    }
}