<?php

namespace App\Jobs;

use App\Exceptions\RetryableGeminiException;
use App\Models\Document;
use App\Services\DocumentProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;
use RuntimeException;

class ProcessDocumentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(
        public int $documentId
    ) {}

    public function backoff(): array
    {
        return [30, 60, 120];
    }

    public function handle(DocumentProcessingService $processingService): void
    {
        $document = Document::findOrFail($this->documentId);

        if (
            !in_array($document->document_type, ['invoice', 'contract'], true) ||
            $document->processing_type !== 'extraction'
        ) {
            $document->update([
                'status' => 'failed',
                'error_message' => 'This document type or processing option is not supported yet.',
            ]);

            Log::warning('Unsupported document processing combination.', [
                'document_id' => $document->id,
                'document_type' => $document->document_type,
                'processing_type' => $document->processing_type,
            ]);

            return;
        }

        try {
            $document->update([
                'status' => 'processing',
                'error_message' => null,
            ]);

            // Process document
            $result = $processingService->process($document);

            // Save extracted text
            $document->update([
                'extracted_text' => $result['extracted_text'],
            ]);

            Log::info('PDF text extracted successfully.', [
                'document_id' => $document->id,
                'text_length' => strlen($result['extracted_text']),
            ]);

            // Save extracted data and complete processing
            $document->update([
                'extracted_data' => $result['extracted_data'],
                'status' => 'completed',
                'processed_at' => now(),
            ]);

            Log::info('Document data extracted successfully using Gemini.', [
                'document_id' => $document->id,
                'document_type' => $document->document_type,
            ]);

        } catch (RetryableGeminiException $e) {
            // Let Laravel retry temporary Gemini failures.
            Log::warning('Temporary Gemini processing failure.', [
                'document_id' => $document->id,
                'exception' => $e,
            ]);

            throw $e;

        } catch (Throwable $e) {
            // Permanent failure: do not retry.
            $document->update([
                'status' => 'failed',
                'error_message' => $e instanceof RuntimeException ? $e->getMessage() : 'We could not process your document. Please check the file and try again.',
            ]);

            Log::error('Document processing failed.', [
                'document_id' => $document->id,
                'exception' => $e,
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        $document = Document::find($this->documentId);

        if (!$document) {
            Log::error('Document not found after processing retries failed.', [
                'document_id' => $this->documentId,
                'exception' => $exception,
            ]);

            return;
        }

        $document->update([
            'status' => 'failed',
            'error_message' => 'We could not process your document right now. Please try again later.',
        ]);

        Log::error('Document processing failed after all retry attempts.', [
            'document_id' => $document->id,
            'exception' => $exception,
        ]);
    }
}
