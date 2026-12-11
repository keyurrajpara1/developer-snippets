<?php

namespace App\Services\Processors;

use App\Services\GeminiService;

class InvoiceProcessor
{
    public function __construct(
        protected GeminiService $geminiService
    ) {}

    public function process(string $extractedText): array
    {
        return $this->geminiService->extractInvoiceData($extractedText);
    }
}
