<?php
require_once __DIR__ . '/GeminiService.php';
require_once __DIR__ . '/ChromaService.php';
class RagService
{
    private static ?string $collectionId = null;
    private static function extractPdfText(): string
    {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile(
            __DIR__ . '/../documents/employee-handbook.pdf'
        );
        return trim($pdf->getText());
    }
    /**
     * Split extracted text into overlapping word-based chunks.
     */
    private static function chunkText(
        string $text,
        int $chunkSize = 200,
        int $overlap = 40
    ): array {
        // Replace repeated whitespace and newlines with single spaces.
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        if ($text === '') {
            return [];
        }
        if ($overlap >= $chunkSize || $overlap < 0) {
            throw new Exception(
                'Overlap must be smaller than chunk size.'
            );
        }
        // Split text into individual words.
        $words = preg_split(
            '/\s+/u',
            $text,
            -1,
            PREG_SPLIT_NO_EMPTY
        );
        if (empty($words)) {
            return [];
        }
        $chunks = [];
        $totalWords = count($words);
        $step = $chunkSize - $overlap;
        for ($start = 0; $start < $totalWords; $start += $step) {
            $chunkWords = array_slice(
                $words,
                $start,
                $chunkSize
            );
            $chunks[] = implode(' ', $chunkWords);
            // Stop after creating the final chunk.
            if ($start + $chunkSize >= $totalWords) {
                break;
            }
        }
        return $chunks;
    }
    private static function getCollectionId(): string
    {
        if (self::$collectionId !== null) {
            return self::$collectionId;
        }
        $collection = ChromaService::getCollection();
        if (empty($collection['id'])) {
            throw new Exception(
                'Unable to get ChromaDB collection ID.'
            );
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
        // Extract text from PDF.
        $document = self::extractPdfText();
        if ($document === '') {
            throw new Exception('No text extracted from PDF.');
        }
        // Divide extracted text into smaller chunks.
        $chunks = self::chunkText($document);
        if (empty($chunks)) {
            throw new Exception('No text chunks generated.');
        }
        $ids = [];
        $embeddings = [];
        // Generate an embedding for each chunk.
        foreach ($chunks as $index => $chunk) {
            $embedding = GeminiService::createEmbedding(
                $chunk,
                'RETRIEVAL_DOCUMENT'
            );
            if (empty($embedding)) {
                throw new Exception(
                    'Failed to generate embedding for chunk '
                    . ($index + 1)
                );
            }
            $ids[] = 'employee-handbook-2026-chunk-' . ($index + 1);
            $embeddings[] = $embedding;
        }
        // Store all chunks and their embeddings in ChromaDB.
        ChromaService::add(
            $collectionId,
            $ids,
            $chunks,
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
            throw new Exception(
                'Failed to generate question embedding.'
            );
        }
        // Find the three most relevant chunks.
        $results = ChromaService::query(
            $collectionId,
            $embedding,
            3
        );
        return $results['documents'][0] ?? [];
    }
    public static function ask(string $question): array
    {
        // Retrieve relevant chunks.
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
