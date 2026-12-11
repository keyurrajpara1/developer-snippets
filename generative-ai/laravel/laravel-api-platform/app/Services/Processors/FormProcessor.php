<?php

namespace App\Services\Processors;

use App\Services\GeminiService;

class FormProcessor
{
    public function __construct(
        protected GeminiService $geminiService
    ) {}

    public function process(string $extractedText): array
    {
        return $this->geminiService->extractFormData($extractedText);
    }
}
