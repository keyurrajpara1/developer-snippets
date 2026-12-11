<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\ApiController;
use App\Http\Requests\Api\UploadDocumentRequest;
use App\Http\Responses\Api\ApiResponse;
use App\Models\Document;
use App\Jobs\ProcessDocumentJob;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
class DocumentController extends ApiController
{
    /**
     * List authenticated developer's documents.
     */
    public function index(Request $request)
    {
        try {
            $perPage = min(
                max($request->integer('per_page', 10), 1),
                100
            );
            $documents = Document::with('media')
                ->where('user_id', $request->user()->id)
                ->latest()
                ->paginate($perPage);
            $documents->getCollection()->transform(function ($document) {
                $media = $document->getFirstMedia('documents');
                return [
                    'document_id' => $document->uuid,
                    'document_type' => $document->document_type,
                    'processing_type' => $document->processing_type,
                    'status' => $document->status,
                    'original_filename' => $media?->file_name ?? '',
                    'created_at' => $document->created_at,
                ];
            });
            return ApiResponse::formatResponse(
                $documents,
                $documents->lastPage()
            );
        } catch (Throwable $e) {
            Log::error('Failed to retrieve documents.', [
                'user_id' => $request->user()?->id,
                'exception' => $e,
            ]);
            return ApiResponse::error(
                'Unable to retrieve documents. Please try again later.',
                null,
                500
            );
        }
    }
    /**
     * Retrieve individual document details.
     */
    public function show(Request $request, string $uuid)
    {
        try {
            $document = Document::with('media')
                ->where('user_id', $request->user()->id)
                ->where('uuid', $uuid)
                ->firstOrFail();
            $media = $document->getFirstMedia('documents');
            return ApiResponse::success([
                'document_id' => $document->uuid,
                "document_type" => $document->document_type,
                "processing_type" => $document->processing_type,
                'original_filename' => $media?->file_name ?? '',
                'status' => $document->status,
                'error_message' => $document->error_message,
                'created_at' => $document->created_at,
                'processed_at' => $document->processed_at,
            ], 'Document details retrieved successfully.');
        } catch (ModelNotFoundException $e) {
            return ApiResponse::error(
                'Document not found.',
                null,
                404
            );
        } catch (Throwable $e) {
            Log::error('Failed to retrieve document details.', [
                'user_id' => $request->user()?->id,
                'document_uuid' => $uuid,
                'exception' => $e,
            ]);
            return ApiResponse::error(
                'Unable to retrieve document details. Please try again later.',
                null,
                500
            );
        }
    }
    /**
     * Upload document and schedule background processing.
     */
    public function store(UploadDocumentRequest $request)
    {
        try {
            // Create document and store uploaded file.
            $document = DB::transaction(function () use ($request) {
                $document = Document::create([
                    'user_id' => $request->user()->id,
                    'document_type' => $request->validated('document_type'),
                    'processing_type' => $request->validated('processing_type'),
                    'status' => 'pending',
                ]);
                $document->addMediaFromRequest('file')
                    ->toMediaCollection('documents');
                return $document;
            });
        } catch (Throwable $e) {
            Log::error('Document upload failed.', [
                'user_id' => $request->user()?->id,
                'exception' => $e,
            ]);
            return ApiResponse::error(
                'Document upload failed. Please try again later.',
                null,
                500
            );
        }
        // Schedule the job only after the database transaction commits.
        try {
            ProcessDocumentJob::dispatch($document->id);
        } catch (Throwable $e) {
            Log::error('Document processing job dispatch failed.', [
                'document_id' => $document->id,
                'document_uuid' => $document->uuid,
                'exception' => $e,
            ]);
            // Keep the uploaded document, but mark processing as failed.
            try {
                $document->update([
                    'status' => 'failed',
                    'error_message' => 'Unable to schedule document processing.',
                ]);
            } catch (Throwable $updateException) {
                Log::critical('Failed to update document after job dispatch failure.', [
                    'document_id' => $document->id,
                    'exception' => $updateException,
                ]);
            }
            return ApiResponse::error(
                'Document was uploaded, but processing could not be scheduled.',
                [
                    'document_id' => $document->uuid,
                    'status' => 'failed',
                ],
                503
            );
        }
        return ApiResponse::success([
            'document_id' => $document->uuid,
            'document_type' => $document->document_type,
            'processing_type' => $document->processing_type,
            'status' => $document->status,
        ], 'Document uploaded successfully.', 201);
    }
    /**
     * Check document processing status.
     */
    public function status(Request $request, string $uuid)
    {
        try {
            $document = Document::where('user_id', $request->user()->id)
                ->where('uuid', $uuid)
                ->firstOrFail();

            return ApiResponse::success([
                'document_id' => $document->uuid,
                'document_type' => $document->document_type,
                'processing_type' => $document->processing_type,
                'status' => $document->status,
                'error_message' => $document->status === 'failed'
                    ? $document->error_message
                    : null,
            ], 'Document status retrieved successfully.');

        } catch (ModelNotFoundException $e) {
            return ApiResponse::error(
                'Document not found.',
                null,
                404
            );
        } catch (Throwable $e) {
            Log::error('Failed to retrieve document status.', [
                'user_id' => $request->user()?->id,
                'document_uuid' => $uuid,
                'exception' => $e,
            ]);

            return ApiResponse::error(
                'Unable to retrieve document status. Please try again later.',
                null,
                500
            );
        }
    }
    /**
     * Retrieve extracted document result.
     */
    public function result(Request $request, string $uuid)
    {
        try {
            $document = Document::where('user_id', $request->user()->id)
                ->where('uuid', $uuid)
                ->firstOrFail();
            // Processing is still in progress.
            if (in_array($document->status, ['pending', 'processing'], true)) {
                return ApiResponse::success([
                    'document_id' => $document->uuid,
                    'document_type' => $document->document_type,
                    'processing_type' => $document->processing_type,
                    'status' => $document->status,
                ], 'Document processing is not completed yet.', 202);
            }
            // Processing failed.
            if ($document->status === 'failed') {
                return ApiResponse::success([
                    'document_id' => $document->uuid,
                    'document_type' => $document->document_type,
                    'processing_type' => $document->processing_type,
                    'status' => $document->status,
                    'error_message' => $document->error_message,
                ], 'Document processing failed.');
            }
            // Unexpected or unsupported status.
            if ($document->status !== 'completed') {
                Log::warning('Document has an unexpected processing status.', [
                    'document_id' => $document->id,
                    'status' => $document->status,
                ]);
                return ApiResponse::error(
                    'Document has an invalid processing status.',
                    null,
                    500
                );
            }
            return ApiResponse::success([
                'document_id' => $document->uuid,
                'document_type' => $document->document_type,
                'processing_type' => $document->processing_type,
                'status' => $document->status,
                'extracted_text' => $document->extracted_text,
                'extracted_data' => $document->extracted_data,
                'processed_at' => $document->processed_at,
            ], 'Document result retrieved successfully.');
        } catch (ModelNotFoundException $e) {
            return ApiResponse::error(
                'Document not found.',
                null,
                404
            );
        } catch (Throwable $e) {
            Log::error('Failed to retrieve document result.', [
                'user_id' => $request->user()?->id,
                'document_uuid' => $uuid,
                'exception' => $e,
            ]);
            return ApiResponse::error(
                'Unable to retrieve document result. Please try again later.',
                null,
                500
            );
        }
    }
    /**
     * Delete uploaded document.
     */
    public function destroy(Request $request, string $uuid)
    {
        try {
            $result = DB::transaction(function () use ($request, $uuid) {
                $document = Document::where('user_id', $request->user()->id)
                    ->where('uuid', $uuid)
                    ->lockForUpdate()
                    ->firstOrFail();
                // Prevent deletion while processing.
                if (in_array($document->status, ['pending', 'processing'], true)) {
                    return [
                        'conflict' => true,
                        'deleted' => false,
                    ];
                }
                // Spatie Media Library handles associated media cleanup
                // through the model's deletion lifecycle.
                return [
                    'conflict' => false,
                    'deleted' => (bool) $document->delete(),
                ];
            });
            if ($result['conflict']) {
                return ApiResponse::error(
                    'Document cannot be deleted while processing.',
                    null,
                    409
                );
            }
            if (!$result['deleted']) {
                Log::error('Document deletion operation returned false.', [
                    'user_id' => $request->user()?->id,
                    'document_uuid' => $uuid,
                ]);
                return ApiResponse::error(
                    'Unable to delete document. Please try again later.',
                    null,
                    500
                );
            }
            return ApiResponse::success(
                null,
                'Document deleted successfully.'
            );
        } catch (ModelNotFoundException $e) {
            return ApiResponse::error(
                'Document not found.',
                null,
                404
            );
        } catch (Throwable $e) {
            Log::error('Document deletion failed.', [
                'user_id' => $request->user()?->id,
                'document_uuid' => $uuid,
                'exception' => $e,
            ]);
            return ApiResponse::error(
                'Unable to delete document. Please try again later.',
                null,
                500
            );
        }
    }
}
