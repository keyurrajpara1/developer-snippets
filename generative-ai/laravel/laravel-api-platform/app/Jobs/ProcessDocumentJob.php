<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\GeminiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;
use Throwable;

class ProcessDocumentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $documentId
    ) {}

    public function handle(GeminiService $geminiService): void
    {
        $document = Document::findOrFail($this->documentId);

        try {
            $document->update([
                'status' => 'processing',
                'error_message' => null,
            ]);

            // Step 1: Get uploaded PDF
            $media = $document->getFirstMedia('documents');

            if (!$media) {
                throw new \RuntimeException('Uploaded PDF file not found.');
            }

            $filePath = $media->getPath();

            if (!file_exists($filePath)) {
                throw new \RuntimeException('PDF file does not exist on storage.');
            }

            // Step 2: Extract PDF text
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            $text = trim($pdf->getText());

            if ($text === '') {
                throw new \RuntimeException(
                    'No readable text found in PDF. OCR may be required.'
                );
            }

            $document->update([
                'extracted_text' => $text,
            ]);

            Log::info('PDF text extracted successfully.', [
                'document_id' => $document->id,
                'text_length' => strlen($text),
            ]);

            // Step 3: Send extracted text to Gemini
            $invoiceData = $geminiService->extractInvoiceData($text);

            // Step 4: Save Gemini response and complete processing
            $document->update([
                'extracted_data' => $invoiceData,
                'status' => 'completed',
                'processed_at' => now(),
            ]);

            Log::info('Invoice data extracted successfully using Gemini.', [
                'document_id' => $document->id,
            ]);

        } catch (Throwable $e) {
            $document->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            Log::error('Document processing failed.', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
