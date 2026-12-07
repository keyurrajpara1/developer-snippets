<?php
require_once __DIR__ . '/GeminiService.php';
require_once __DIR__ . '/ChromaService.php';
class RagService
{
    private static array $documents = [
        "FastAPI is a modern Python framework.",
        "Django is a batteries included web framework.",
        "Redis is an in-memory database.",
        "Docker is used for containerization.",
        "PostgreSQL is a relational database."
    ];
    private static ?string $collectionId = null;
    private static function getCollectionId(): string
    {
        if (self::$collectionId !== null) {
            return self::$collectionId;
        }
        $collection = ChromaService::getCollection();
        if (empty($collection['id'])) {
            throw new Exception('Unable to get ChromaDB collection ID.');
        }
        self::$collectionId = $collection['id'];
        return self::$collectionId;
    }
    public static function indexDocuments(): void
    {
        $collectionId = self::getCollectionId();
        // Check whether documents are already indexed.
        $existingCount = ChromaService::count($collectionId);
        if ($existingCount > 0) {
            return;
        }
        $ids = [];
        $texts = [];
        $embeddings = [];
        foreach (self::$documents as $index => $document) {
            // Generate document embedding using Gemini.
            $embedding = GeminiService::createEmbedding(
                $document,
                'RETRIEVAL_DOCUMENT'
            );
            if (empty($embedding)) {
                throw new Exception(
                    'Failed to generate embedding for document: ' . $index
                );
            }
            $ids[] = 'document-' . $index;
            $texts[] = $document;
            $embeddings[] = $embedding;
        }
        // Store documents and embeddings in ChromaDB.
        ChromaService::add(
            $collectionId,
            $ids,
            $texts,
            $embeddings
        );
    }
    public static function retrieve(string $question): array
    {
        $collectionId = self::getCollectionId();
        // Generate question embedding using Gemini.
        $embedding = GeminiService::createEmbedding(
            $question,
            'RETRIEVAL_QUERY'
        );
        if (empty($embedding)) {
            throw new Exception('Failed to generate question embedding.');
        }
        // Find the three most relevant documents.
        $results = ChromaService::query(
            $collectionId,
            $embedding,
            3
        );
        return $results['documents'][0] ?? [];
    }
    public static function ask(string $question): array
    {
        // Retrieve relevant documents.
        $documents = self::retrieve($question);
        if (empty($documents)) {
            throw new Exception('No relevant documents found.');
        }
        $context = implode("\n", $documents);
        $prompt = "
            Context:
            $context
            Question:
            $question
            Answer only using the context.
            If the answer is not available in the context,
            say that you don't have enough information.
        ";
        // Generate final answer using Gemini.
        $answer = GeminiService::generateAnswer($prompt);
        return [
            'question' => $question,
            'retrieved_documents' => $documents,
            'answer' => $answer
        ];
    }
}