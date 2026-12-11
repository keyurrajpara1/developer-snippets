<?php

use App\Exceptions\RetryableGeminiException;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('handles a temporary Gemini failure followed by a successful response', function () {
    $responseSequence = Http::sequence()
        ->push([
            'error' => [
                'message' => 'Service temporarily unavailable.',
            ],
        ], 503)
        ->push([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'invoice_number' => 'INV-100',
                                    'invoice_date' => '11/15/2019',
                                    'vendor_name' => 'CONTOSO LTD.',
                                    'subtotal' => 100,
                                    'tax' => 10,
                                    'total' => 110,
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ], 200);

    Http::fake([
        'generativelanguage.googleapis.com/*' => $responseSequence,
    ]);

    $geminiService = app(GeminiService::class);

    // First request should throw a retryable exception.
    expect(fn () => $geminiService->extractInvoiceData('Test invoice text'))
        ->toThrow(RetryableGeminiException::class);

    // Second request should succeed.
    $result = $geminiService->extractInvoiceData('Test invoice text');

    expect($result)
        ->toMatchArray([
            'invoice_number' => 'INV-100',
            'vendor_name' => 'CONTOSO LTD.',
            'subtotal' => 100,
            'tax' => 10,
            'total' => 110,
        ]);

    Http::assertSentCount(2);
});

it('marks the document as failed after all retry attempts are exhausted', function () {
    $user = \App\Models\User::factory()->create();

    $document = \App\Models\Document::create([
        'user_id' => $user->id,
        'document_type' => 'invoice',
        'processing_type' => 'extraction',
        'status' => 'processing',
    ]);

    $job = new \App\Jobs\ProcessDocumentJob($document->id);

    $job->failed(
        new \App\Exceptions\RetryableGeminiException(
            'Gemini temporarily unavailable.'
        )
    );

    $document->refresh();

    expect($document->status)->toBe('failed')
        ->and($document->error_message)
        ->toBe('We could not process your document right now. Please try again later.');
});

it('rethrows temporary Gemini exceptions so the queue can retry the job', function () {
    $user = \App\Models\User::factory()->create();

    $document = \App\Models\Document::create([
        'user_id' => $user->id,
        'document_type' => 'invoice',
        'processing_type' => 'extraction',
        'status' => 'pending',
    ]);

    $processingService = \Mockery::mock(
        \App\Services\DocumentProcessingService::class
    );

    $processingService->shouldReceive('process')
        ->once()
        ->with(\Mockery::on(
            fn ($value) => $value->id === $document->id
        ))
        ->andThrow(
            new \App\Exceptions\RetryableGeminiException(
                'Gemini temporarily unavailable.'
            )
        );

    $job = new \App\Jobs\ProcessDocumentJob($document->id);

    expect(fn () => $job->handle($processingService))
        ->toThrow(\App\Exceptions\RetryableGeminiException::class);

    expect($document->fresh()->status)->toBe('processing');
});

it('marks the document as failed without retrying permanent processing errors', function () {
    $user = \App\Models\User::factory()->create();

    $document = \App\Models\Document::create([
        'user_id' => $user->id,
        'document_type' => 'invoice',
        'processing_type' => 'extraction',
        'status' => 'pending',
    ]);

    $processingService = \Mockery::mock(
        \App\Services\DocumentProcessingService::class
    );

    $processingService->shouldReceive('process')
        ->once()
        ->andThrow(new \RuntimeException(
            'No readable text found in PDF. OCR may be required.'
        ));

    $job = new \App\Jobs\ProcessDocumentJob($document->id);

    $job->handle($processingService);

    $document->refresh();

    expect($document->status)->toBe('failed')
        ->and($document->error_message)
        ->toBe('We could not process your document. Please check the file and try again.');
});
