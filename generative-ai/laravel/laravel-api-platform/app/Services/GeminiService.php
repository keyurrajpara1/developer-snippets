<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    public function extractInvoiceData(string $extractedText): array
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $prompt = "
            Extract invoice information from the following text.

            Rules:
            - Extract only information available in the invoice.
            - Do not invent or assume missing values.
            - Return null for missing information.
            - Return monetary values as numbers.

            Invoice text:
            {$extractedText}
        ";

        $response = Http::timeout(60)
            ->post($url . '?key=' . urlencode($apiKey), [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'invoice_number' => [
                                'type' => 'STRING',
                                'nullable' => true,
                            ],
                            'invoice_date' => [
                                'type' => 'STRING',
                                'nullable' => true,
                            ],
                            'vendor_name' => [
                                'type' => 'STRING',
                                'nullable' => true,
                            ],
                            'subtotal' => [
                                'type' => 'NUMBER',
                                'nullable' => true,
                            ],
                            'tax' => [
                                'type' => 'NUMBER',
                                'nullable' => true,
                            ],
                            'total' => [
                                'type' => 'NUMBER',
                                'nullable' => true,
                            ],
                        ],
                        'required' => [
                            'invoice_number',
                            'invoice_date',
                            'vendor_name',
                            'subtotal',
                            'tax',
                            'total',
                        ],
                    ],
                ],
            ]);

        $response->throw();

        $generatedText = data_get(
            $response->json(),
            'candidates.0.content.parts.0.text'
        );

        if (!$generatedText) {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return json_decode(
            $generatedText,
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
