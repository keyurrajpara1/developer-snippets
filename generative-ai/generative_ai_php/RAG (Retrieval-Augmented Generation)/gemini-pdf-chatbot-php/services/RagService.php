<?php
require_once __DIR__ . '/GeminiService.php';
require_once __DIR__ . '/ChromaService.php';
require_once __DIR__ . '/PdfService.php';
require_once __DIR__ . '/../helpers.php';
class RagService
{
    private const TOP_K_RESULTS = 3;
    /**
     * Upload and index a PDF document.
     */
    public static function indexDocument(array $file): int
    {
        // Get original filename.
        $filename = basename($file['name'] ?? '');
        if ($filename === '') {
            throw new Exception('Filename is missing.');
        }
        // Get or create ChromaDB collection.
        $collection = ChromaService::getOrCreateCollection();
        $collectionId = $collection['id'] ?? null;
        if (!$collectionId) {
            throw new Exception('Unable to get ChromaDB collection ID.');
        }
        // Check whether document is already indexed.
        if (
            ChromaService::documentExists(
                $collectionId,
                $filename
            )
        ) {
            return 0;
        }
        // Save uploaded PDF.
        $filePath = PdfService::saveUploadedFile($file);
        // Extract PDF text.
        $text = PdfService::extractTextFromPdf($filePath);
        if ($text === '') {
            throw new Exception('No text found in the uploaded PDF.');
        }
        // Split extracted text into chunks.
        $chunks = createChunks($text);
        if (empty($chunks)) {
            throw new Exception('Unable to create text chunks.');
        }
        $ids = [];
        $documents = [];
        $embeddings = [];
        $metadatas = [];
        // Generate embedding for every chunk.
        foreach ($chunks as $chunk) {
            $ids[] = self::generateUuid();
            $documents[] = $chunk;
            $embeddings[] = GeminiService::createEmbedding(
                $chunk,
                'RETRIEVAL_DOCUMENT'
            );
            $metadatas[] = [
                'filename' => $filename
            ];
        }
        // Store everything in ChromaDB.
        ChromaService::addDocuments(
            $collectionId,
            $ids,
            $documents,
            $embeddings,
            $metadatas
        );
        return count($chunks);
    }
    /**
     * Ask a question about indexed PDF documents.
     */
    public static function askQuestion(string $question): array
    {
        $question = trim($question);
        if ($question === '') {
            throw new Exception('Question cannot be empty.');
        }
        // Get ChromaDB collection.
        $collection = ChromaService::getOrCreateCollection();
        $collectionId = $collection['id'] ?? null;
        if (!$collectionId) {
            throw new Exception('Unable to get ChromaDB collection ID.');
        }
        // Generate embedding for the question.
        $queryEmbedding = GeminiService::createEmbedding(
            $question,
            'RETRIEVAL_QUERY'
        );
        // Retrieve the most relevant chunks.
        $results = ChromaService::query(
            $collectionId,
            $queryEmbedding,
            self::TOP_K_RESULTS
        );
        $documents = $results['documents'][0] ?? [];
        $metadatas = $results['metadatas'][0] ?? [];
        if (empty($documents)) {
            return [
                'answer' => "I don't know.",
                'sources' => []
            ];
        }
        // Combine retrieved chunks into context.
        $context = implode("\n\n", $documents);
        // Prepare prompt for Gemini.
        $prompt = "
You are a helpful PDF question-answering assistant.
Answer the user's question using ONLY the context provided below.
If the answer is not available in the context, respond exactly:
I don't know.
Context:
{$context}
Question:
{$question}
Answer:
";
        // Generate answer using Gemini.
        $answer = GeminiService::generateAnswer($prompt);
        return [
            'answer' => $answer,
            'sources' => $documents
        ];
    }
    /**
     * Generate UUID v4 for ChromaDB document IDs.
     */
    private static function generateUuid(): string
    {
        $data = random_bytes(16);
        // Set UUID version to 4.
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        // Set UUID variant.
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        $hex = bin2hex($data);
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20)
        );
    }
}
