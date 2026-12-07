<?php
require_once __DIR__ . '/../config/config.php';
class ChromaService
{
    private static function request(
        string $endpoint,
        string $method = 'GET',
        ?array $payload = null
    ): mixed {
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
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('ChromaDB cURL error: ' . $error);
        }
        curl_close($ch);
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new Exception('ChromaDB API error: ' . $response);
        }
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid ChromaDB response: ' . json_last_error_msg());
        }
        return $data;
    }
    public static function getCollection(): array
    {
        $endpoint = '/api/v2/tenants/default_tenant'
            . '/databases/default_database/collections';
        $data = self::request($endpoint, 'POST', [
            'name' => CHROMA_COLLECTION,
            'metadata' => [
                'hnsw:space' => 'cosine'
            ],
            'get_or_create' => true
        ]);
        if (!is_array($data)) {
            throw new Exception('Expected collection object from ChromaDB.');
        }
        return $data;
    }
    public static function count(string $collectionId): int
    {
        $endpoint = '/api/v2/tenants/default_tenant'
            . '/databases/default_database/collections/'
            . $collectionId . '/count';
        $result = self::request($endpoint);
        if (!is_numeric($result)) {
            throw new Exception('Expected numeric count from ChromaDB.');
        }
        return (int) $result;
    }
    public static function add(
        string $collectionId,
        array $ids,
        array $documents,
        array $embeddings
    ): mixed {
        $endpoint = '/api/v2/tenants/default_tenant'
            . '/databases/default_database/collections/'
            . $collectionId . '/add';
        return self::request($endpoint, 'POST', [
            'ids' => $ids,
            'documents' => $documents,
            'embeddings' => $embeddings
        ]);
    }
    public static function query(
        string $collectionId,
        array $embedding,
        int $limit = 3
    ): array {
        $endpoint = '/api/v2/tenants/default_tenant'
            . '/databases/default_database/collections/'
            . $collectionId . '/query';
        $data = self::request($endpoint, 'POST', [
            'query_embeddings' => [$embedding],
            'n_results' => $limit,
            'include' => ['documents', 'distances']
        ]);
        if (!is_array($data)) {
            throw new Exception('Expected query results array from ChromaDB.');
        }
        return $data;
    }
}