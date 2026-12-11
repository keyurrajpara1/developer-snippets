<?php

namespace App\Services;

use App\Models\Document;
use App\Services\Processors\ContractProcessor;
use App\Services\Processors\InvoiceProcessor;
use App\Services\Processors\FormProcessor;
use RuntimeException;
use Smalot\PdfParser\Parser;

class DocumentProcessingService
{
    private const MIN_DOCUMENT_TYPE_CONFIDENCE = 0.80;

    public function __construct(
        protected InvoiceProcessor $invoiceProcessor,
        protected ContractProcessor $contractProcessor,
        protected FormProcessor $formProcessor,
        protected GeminiService $geminiService
    ) {}

    public function process(Document $document): array
    {
        // Step 1: Get uploaded PDF
        $media = $document->getFirstMedia('documents');

        if (!$media) {
            throw new RuntimeException('Uploaded PDF file not found.');
        }

        $filePath = $media->getPath();

        if (!file_exists($filePath)) {
            throw new RuntimeException('PDF file does not exist on storage.');
        }

        // Step 2: Extract PDF text
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $text = trim($pdf->getText());

        if ($text === '') {
            throw new RuntimeException(
                'No readable text found in PDF. OCR may be required.'
            );
        }

        // Step 3: Detect actual document type
        $classification = $this->geminiService->detectDocumentType($text);

        $detectedType = $classification['document_type'];
        $confidence = (float) $classification['confidence'];

        if ($confidence < self::MIN_DOCUMENT_TYPE_CONFIDENCE) {
            throw new RuntimeException(
                'Document type could not be identified confidently. Please review the document.'
            );
        }

        // Step 4: Verify requested type against detected type
        if ($detectedType !== $document->document_type) {
            throw new RuntimeException(
                "Document type mismatch. Expected {$document->document_type}, but detected {$detectedType}."
            );
        }

        // Step 5: Select processor based on document type
        $extractedData = match ($detectedType) {
            'invoice' => $this->invoiceProcessor->process($text),
            'contract' => $this->contractProcessor->process($text),
            'form' => $this->formProcessor->process($text),
            default => throw new RuntimeException(
                'This document type is not supported for extraction yet.'
            ),
        };

        return [
            'extracted_text' => $text,
            'extracted_data' => $extractedData,
        ];
    }
}
