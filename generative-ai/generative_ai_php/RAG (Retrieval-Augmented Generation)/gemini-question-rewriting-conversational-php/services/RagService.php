<?php
require_once __DIR__ . '/GeminiService.php';
require_once __DIR__ . '/ChromaService.php';
class RagService
{
    /**
     * Sample documents.
     */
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
     * Index documents into ChromaDB.
     */
    public static function indexDocuments(): void
    {
        $collection = ChromaService::getOrCreateCollection();
        $collectionId = $collection['id'];
        $existingCount = ChromaService::count($collectionId);
        // Avoid indexing the same documents again.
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
     * Retrieve relevant documents from ChromaDB.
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
     * Rewrite the user's question into a standalone question.
     */
    public static function rewriteQuestion(
        string $question,
        array $history
    ): string {
        $historyText = '';
        foreach ($history as $message) {
            $role = $message['role'];
            $content = $message['content'];
            $historyText .= "{$role}: {$content}\n";
        }
        $prompt = <<<PROMPT
You are an AI assistant.
Your task is to rewrite the user's
latest question into a standalone
question.
Use the chat history only to resolve
references like:
- it
- they
- this
- that
- he
- she
Do NOT answer the question.
Return ONLY the rewritten question.
Chat History
{$historyText}
Current Question
{$question}
PROMPT;
        return GeminiService::generateAnswer($prompt);
    }
    /**
     * Main RAG question-answering method.
     */
    public static function ask(
        string $question,
        array $history = []
    ): string {
        // Step 1: Rewrite the conversational question.
        $standaloneQuestion = self::rewriteQuestion(
            $question,
            $history
        );
        // Display original and rewritten questions.
        echo "<pre>";
        echo "==================================================\n";
        echo "Original Question:\n";
        echo htmlspecialchars($question) . "\n\n";
        echo "==================================================\n";
        echo "Rewritten Question:\n";
        echo htmlspecialchars($standaloneQuestion) . "\n";
        echo "</pre>";
        // Step 2: Retrieve relevant documents using rewritten question.
        $documents = self::retrieve($standaloneQuestion);
        $context = implode("\n", $documents);
        // Step 3: Prepare conversation history.
        $historyText = '';
        foreach ($history as $message) {
            $role = $message['role'];
            $content = $message['content'];
            $historyText .= "{$role}: {$content}\n";
        }
        // Step 4: Generate final answer using Gemini.
        $prompt = <<<PROMPT
You are a helpful AI assistant.
Use ONLY the given context.
If the answer is not available
in the context,
reply with
"I don't know."
Chat History
{$historyText}
Context
{$context}
Current Question
{$standaloneQuestion}
PROMPT;
        return GeminiService::generateAnswer($prompt);
    }
}
