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
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 120
        ];
        if ($payload !== null) {
            $jsonPayload = json_encode(
                $payload,
                JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE
            );
            if ($jsonPayload === false) {
                throw new Exception(
                    'Unable to encode ChromaDB request: '
                    . json_last_error_msg()
                );
            }
            $options[CURLOPT_POSTFIELDS] = $jsonPayload;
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
        /* if ($httpCode < 200 || $httpCode >= 300) {
            $message = $data['error'] ?? $response;
            throw new Exception(
                'ChromaDB API error: ' . $message
            );
        } */
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = $data['message']
                ?? $data['error']
                ?? $response;
            throw new Exception(
                "ChromaDB API error (HTTP {$httpCode}): "
                . (is_string($message) ? $message : json_encode($message))
                . " | Full response: {$response}"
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
            if (($collection['name'] ?? '') === CHROMA_COLLECTION) {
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
     * Get the number of records in a collection.
     */
    public static function count(string $collectionId): int
    {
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
     * Check whether a document has already been indexed.
     */
    public static function documentExists(
        string $collectionId,
        string $filename
    ): bool {
        $results = self::request(
            'POST',
            "/api/v2/tenants/default_tenant/databases/default_database/collections/{$collectionId}/get",
            [
                'where' => [
                    'filename' => $filename
                ],
                'include' => []
            ]
        );
        return !empty($results['ids']);
    }
    /**
     * Add PDF chunks, embeddings, and metadata.
     */
    public static function addDocuments(
        string $collectionId,
        array $ids,
        array $documents,
        array $embeddings,
        array $metadatas
    ): array {
        return self::request(
            'POST',
            "/api/v2/tenants/default_tenant/databases/default_database/collections/{$collectionId}/add",
            [
                'ids' => $ids,
                'documents' => $documents,
                'embeddings' => $embeddings,
                'metadatas' => $metadatas
            ]
        );
    }
    /**
     * Search for similar PDF chunks.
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
