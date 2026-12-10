<?php

namespace App\Console\Commands;

use App\Services\GeminiService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:test-gemini-invoice')]
#[Description('Test Gemini invoice information extraction')]

// php artisan app:test-gemini-invoice

class TestGeminiInvoice extends Command
{
    public function handle(GeminiService $geminiService): int
    {
        $invoiceText = "
            TAX INVOICE

            Invoice Number: INV-1001
            Invoice Date: 10-12-2026

            Vendor Name: ABC Technologies

            Subtotal: 10000
            GST: 1800
            Grand Total: 11800
        ";

        try {
            $result = $geminiService->extractInvoiceData($invoiceText);

            $this->info('Gemini response:');

            $this->line(json_encode(
                $result,
                JSON_PRETTY_PRINT
            ));

            return self::SUCCESS;

        } catch (\Throwable $e) {

            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
