<?php
require_once __DIR__ . '/GeminiEmbeddingService.php';
class SearchService
{
    // Our sample documents
    private static array $documents = [
        "FastAPI is a modern Python framework.",
        "Django is a batteries included web framework.",
        "Redis is an in-memory database.",
        "Docker is used for containerization.",
        "PostgreSQL is a relational database."
    ];
    // Store document embeddings
    private static array $documentEmbeddings = [];
    /**
     * Generate and load embeddings for all documents.
     */
    public static function loadEmbeddings(): void
    {
        self::$documentEmbeddings = [];
        foreach (self::$documents as $document) {
            $embedding = GeminiEmbeddingService::createEmbedding(
                $document,
                'RETRIEVAL_DOCUMENT'
            );
            self::$documentEmbeddings[] = [
                "text" => $document,
                "embedding" => $embedding
            ];
        }
    }
    /**
     * Calculate cosine similarity between two vectors.
     */
    public static function cosineSimilarity(
        array $vector1,
        array $vector2
    ): float {
        if (count($vector1) !== count($vector2)) {
            throw new InvalidArgumentException(
                "Vectors must have the same dimensions"
            );
        }
        $dotProduct = 0;
        $magnitude1 = 0;
        $magnitude2 = 0;
        foreach ($vector1 as $i => $value) {
            $dotProduct += $value * $vector2[$i];
            $magnitude1 += $value * $value;
            $magnitude2 += $vector2[$i] * $vector2[$i];
        }
        $magnitude1 = sqrt($magnitude1);
        $magnitude2 = sqrt($magnitude2);
        if ($magnitude1 == 0 || $magnitude2 == 0) {
            throw new InvalidArgumentException(
                "Cannot calculate similarity for a zero vector"
            );
        }
        return $dotProduct / ($magnitude1 * $magnitude2);
    }
    /**
     * Search for the most similar document.
     */
    public static function search(string $question): array
    {
        // Generate embedding for the user's question
        $questionEmbedding = GeminiEmbeddingService::createEmbedding(
            $question,
            'RETRIEVAL_QUERY'
        );
        $bestMatch = null;
        $highestScore = -INF;
        // Linear search through all document embeddings
        foreach (self::$documentEmbeddings as $item) {
            $score = self::cosineSimilarity(
                $questionEmbedding,
                $item['embedding']
            );
            if ($score > $highestScore) {
                $highestScore = $score;
                $bestMatch = $item['text'];
            }
        }
        return [
            "question" => $question,
            "match" => $bestMatch,
            "score" => round($highestScore, 4)
        ];
    }
}