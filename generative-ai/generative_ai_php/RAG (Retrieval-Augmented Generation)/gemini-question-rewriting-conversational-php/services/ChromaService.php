<?php
require_once __DIR__ . '/../config/config.php';
class ChromaService
{
    /**
     * Send HTTP request to ChromaDB.
     */
    private static function request(
        string $method,
        string $endpoint,
        ?array $payload = null
    ): array {
        $url = CHROMA_URL . $endpoint;
        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => 60
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload);
        }
        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception(
                'ChromaDB request failed: ' . $error
            );
        }
        curl_close($ch);
        $data = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = $data['error'] ?? $response;
            throw new Exception(
                'ChromaDB API error: ' . $message
            );
        }
        if (!is_array($data)) {
            throw new Exception(
                'Invalid response received from ChromaDB: ' . $response
            );
        }
        return $data;
    }
    /**
     * Get existing collection or create a new one.
     */
    public static function getOrCreateCollection(): array
    {
        $collections = self::request(
            'GET',
            '/api/v2/tenants/default_tenant/databases/default_database/collections'
        );
        foreach ($collections as $collection) {
            if ($collection['name'] === CHROMA_COLLECTION) {
                return $collection;
            }
        }
        return self::request(
            'POST',
            '/api/v2/tenants/default_tenant/databases/default_database/collections',
            [
                'name' => CHROMA_COLLECTION,
                'metadata' => [
                    'hnsw:space' => 'cosine'
                ]
            ]
        );
    }
    /**
     * Get number of documents in a collection.
     */
    public static function count(
        string $collectionId
    ): int {
        $url = CHROMA_URL
            . "/api/v2/tenants/default_tenant/databases/default_database/collections/{$collectionId}/count";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_TIMEOUT => 60
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception(
                'ChromaDB count request failed: ' . $error
            );
        }
        curl_close($ch);
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                "ChromaDB count error: HTTP {$httpCode}. Response: {$response}"
            );
        }
        return (int) trim($response);
    }
    /**
     * Add documents and their embeddings.
     */
    public static function add(
        string $collectionId,
        array $ids,
        array $documents,
        array $embeddings
    ): array {
        return self::request(
            'POST',
            "/api/v2/tenants/default_tenant/databases/default_database/collections/{$collectionId}/add",
            [
                'ids' => $ids,
                'documents' => $documents,
                'embeddings' => $embeddings
            ]
        );
    }
    /**
     * Search for similar documents.
     */
    public static function query(
        string $collectionId,
        array $queryEmbedding,
        int $limit = 3
    ): array {
        return self::request(
            'POST',
            "/api/v2/tenants/default_tenant/databases/default_database/collections/{$collectionId}/query",
            [
                'query_embeddings' => [
                    $queryEmbedding
                ],
                'n_results' => $limit
            ]
        );
    }
}
