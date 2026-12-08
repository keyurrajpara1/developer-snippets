<?php
require_once __DIR__ . '/GeminiService.php';
require_once __DIR__ . '/ChromaService.php';
class RagService
{
    private static array $documents = [
        "FastAPI is a modern Python framework.",
        "FastAPI supports asynchronous programming.",
        "FastAPI automatically generates OpenAPI documentation.",
        "Django is a batteries included web framework.",
        "Redis is an in-memory database.",
        "Docker is used for containerization.",
        "PostgreSQL is a relational database."
    ];
    /**
     * Index static documents if the collection is empty.
     */
    public static function indexDocuments(): void
    {
        $collection = ChromaService::getOrCreateCollection();
        $collectionId = $collection['id'];
        $existingCount = ChromaService::count($collectionId);
        if ($existingCount > 0) {
            return;
        }
        $ids = [];
        $documents = [];
        $embeddings = [];
        foreach (self::$documents as $index => $document) {
            $embedding = GeminiService::createEmbedding(
                $document,
                'RETRIEVAL_DOCUMENT'
            );
            $ids[] = (string) $index;
            $documents[] = $document;
            $embeddings[] = $embedding;
        }
        ChromaService::add(
            $collectionId,
            $ids,
            $documents,
            $embeddings
        );
    }
    /**
     * Retrieve the three most similar documents.
     */
    private static function retrieve(string $question): array
    {
        $collection = ChromaService::getOrCreateCollection();
        $collectionId = $collection['id'];
        $queryEmbedding = GeminiService::createEmbedding(
            $question,
            'RETRIEVAL_QUERY'
        );
        $results = ChromaService::query(
            $collectionId,
            $queryEmbedding,
            3
        );
        return $results['documents'][0] ?? [];
    }
    /**
     * Generate an answer using retrieved context and chat history.
     */
    public static function ask(
        string $question,
        array $history = []
    ): string {
        $documents = self::retrieve($question);
        $context = implode("\n", $documents);
        $historyText = '';
        foreach ($history as $message) {
            $role = $message['role'];
            $content = $message['content'];
            $historyText .= "{$role}: {$content}\n";
        }
        $prompt = <<<PROMPT
You are a helpful AI assistant.
Use ONLY the given context.
If the answer is not available in the context,
reply with "I don't know."
Chat History
{$historyText}
Context
{$context}
Current Question
{$question}
PROMPT;
        return GeminiService::generateAnswer($prompt);
    }
}
