<?php

namespace App\Services;

use App\Exceptions\RetryableGeminiException;
use Illuminate\Http\Client\ConnectionException;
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

        try {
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
        } catch (ConnectionException $e) {
            throw new RetryableGeminiException(
                'Gemini connection failed.',
                0,
                $e
            );
        }

        // Retry temporary server and rate-limit errors.
        if (
            $response->status() === 429 ||
            $response->serverError()
        ) {
            throw new RetryableGeminiException(
                "Gemini temporarily unavailable. HTTP status: {$response->status()}."
            );
        }

        // Other unsuccessful responses are not automatically retried.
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
    public function extractContractData(string $extractedText): array
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $prompt = "
            Extract important information from the following contract.

            Rules:
            - Extract only information available in the contract.
            - Do not invent or assume missing values.
            - Return null for missing information.
            - Return dates in their original format.
            - Provide a concise summary of the contract.
            - Return the response as valid JSON.

            Contract text:
            {$extractedText}
        ";

        try {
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
                                'contract_title' => [
                                    'type' => 'STRING',
                                    'nullable' => true,
                                ],
                                'parties' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'STRING',
                                    ],
                                ],
                                'effective_date' => [
                                    'type' => 'STRING',
                                    'nullable' => true,
                                ],
                                'expiry_date' => [
                                    'type' => 'STRING',
                                    'nullable' => true,
                                ],
                                'contract_value' => [
                                    'type' => 'NUMBER',
                                    'nullable' => true,
                                ],
                                'key_obligations' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'STRING',
                                    ],
                                ],
                                'termination_conditions' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'STRING',
                                    ],
                                ],
                                'summary' => [
                                    'type' => 'STRING',
                                    'nullable' => true,
                                ],
                            ],
                            'required' => [
                                'contract_title',
                                'parties',
                                'effective_date',
                                'expiry_date',
                                'contract_value',
                                'key_obligations',
                                'termination_conditions',
                                'summary',
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new RetryableGeminiException(
                'Gemini connection failed.',
                0,
                $e
            );
        }

        if (
            $response->status() === 429 ||
            $response->serverError()
        ) {
            throw new RetryableGeminiException(
                "Gemini temporarily unavailable. HTTP status: {$response->status()}."
            );
        }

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
    public function extractFormData(string $extractedText): array
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $prompt = "
            Extract all available information from the following form.

            Rules:
            - Extract field names and their corresponding values.
            - Include filled and unfilled fields.
            - Return null for fields that have no value.
            - Do not invent or assume missing information.
            - Preserve the original field names where possible.
            - Return the extracted fields as a JSON object.
            
            Form text:
            {$extractedText}
        ";

        try {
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
                                'form_title' => [
                                    'type' => 'STRING',
                                    'nullable' => true,
                                ],
                                'fields' => [
                                    'type' => 'ARRAY',
                                    'items' => [
                                        'type' => 'OBJECT',
                                        'properties' => [
                                            'field_name' => [
                                                'type' => 'STRING',
                                            ],
                                            'field_value' => [
                                                'type' => 'STRING',
                                                'nullable' => true,
                                            ],
                                        ],
                                        'required' => [
                                            'field_name',
                                            'field_value',
                                        ],
                                    ],
                                ],
                            ],
                            'required' => [
                                'form_title',
                                'fields',
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new RetryableGeminiException(
                'Gemini connection failed.',
                0,
                $e
            );
        }

        if (
            $response->status() === 429 ||
            $response->serverError()
        ) {
            throw new RetryableGeminiException(
                "Gemini temporarily unavailable. HTTP status: {$response->status()}."
            );
        }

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
    public function detectDocumentType(string $extractedText): array
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $prompt = "
            Identify the actual document type from the following document text.

            Available document types:
            - invoice: Bills, purchase invoices, sales invoices.
            - contract: Agreements, employment contracts, service agreements.
            - form: Application forms, registration forms, filled forms.
            - general: Other documents that do not fit the above categories.
            - unknown: Insufficient information to identify the document.

            Rules:
            - Classify based on the actual document content, not its filename.
            - Do not assume a document type.
            - If the document contains multiple document types or is ambiguous, use unknown.
            - Return a confidence score between 0 and 1.
            - Return a short reason for your classification.

            Document text:
            {$extractedText}
        ";

        try {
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
                                'document_type' => [
                                    'type' => 'STRING',
                                    'enum' => [
                                        'invoice',
                                        'contract',
                                        'form',
                                        'general',
                                        'unknown',
                                    ],
                                ],
                                'confidence' => [
                                    'type' => 'NUMBER',
                                ],
                                'reason' => [
                                    'type' => 'STRING',
                                ],
                            ],
                            'required' => [
                                'document_type',
                                'confidence',
                                'reason',
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new RetryableGeminiException(
                'Gemini connection failed.',
                0,
                $e
            );
        }

        if (
            $response->status() === 429 ||
            $response->serverError()
        ) {
            throw new RetryableGeminiException(
                "Gemini temporarily unavailable. HTTP status: {$response->status()}."
            );
        }

        $response->throw();

        $generatedText = data_get(
            $response->json(),
            'candidates.0.content.parts.0.text'
        );

        if (!$generatedText) {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        $result = json_decode(
            $generatedText,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $allowedTypes = [
            'invoice',
            'contract',
            'form',
            'general',
            'unknown',
        ];

        if (
            !isset($result['document_type']) ||
            !in_array($result['document_type'], $allowedTypes, true) ||
            !isset($result['confidence']) ||
            !is_numeric($result['confidence']) ||
            $result['confidence'] < 0 ||
            $result['confidence'] > 1 ||
            !isset($result['reason'])
        ) {
            throw new RuntimeException(
                'Gemini returned an invalid document classification.'
            );
        }

        return $result;
    }
}
