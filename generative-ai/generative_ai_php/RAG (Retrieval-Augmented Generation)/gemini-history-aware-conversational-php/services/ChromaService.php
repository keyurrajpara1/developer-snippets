<?php
class ChromaService
{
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
            throw new Exception('ChromaDB connection failed: ' . $error);
        }
        curl_close($ch);
        $data = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                "ChromaDB HTTP Error: {$httpCode}\nResponse: {$response}"
            );
        }
        if (!is_array($data)) {
            throw new Exception(
                "Invalid ChromaDB JSON response.\n"
                . "URL: {$url}\n"
                . "HTTP Status: {$httpCode}\n"
                . "JSON Error: " . json_last_error_msg() . "\n"
                . "Raw Response: {$response}"
            );
        }
        return $data;
    }
    public static function getOrCreateCollection(): array
    {
        // Get existing collections
        $collections = self::request('GET', '/api/v2/tenants/default_tenant/databases/default_database/collections');
        foreach ($collections as $collection) {
            if ($collection['name'] === CHROMA_COLLECTION) {
                return $collection;
            }
        }
        // Create collection if it does not exist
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
            throw new Exception('ChromaDB count request failed: ' . $error);
        }
        curl_close($ch);
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                "ChromaDB count error: HTTP {$httpCode}. Response: {$response}"
            );
        }
        return (int) trim($response);
    }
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
    public static function query(
        string $collectionId,
        array $queryEmbedding,
        int $limit = 3
    ): array {
        return self::request(
            'POST',
            "/api/v2/tenants/default_tenant/databases/default_database/collections/{$collectionId}/query",
            [
                'query_embeddings' => [$queryEmbedding],
                'n_results' => $limit
            ]
        );
    }
}
