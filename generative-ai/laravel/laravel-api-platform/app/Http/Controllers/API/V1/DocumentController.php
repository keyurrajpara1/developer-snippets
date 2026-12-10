<?php
namespace App\Http\Controllers\API\V1;
use App\Http\Controllers\ApiController;
use App\Http\Requests\Api\UploadDocumentRequest;
use App\Http\Responses\Api\ApiResponse;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Jobs\ProcessDocumentJob;
class DocumentController extends ApiController
{
    // Upload document
    public function store(UploadDocumentRequest $request)
    {
        $document = DB::transaction(function () use ($request) {
            $document = Document::create([
                'user_id' => $request->user()->id,
                'status' => 'pending',
            ]);
            $document->addMediaFromRequest('file')
                ->toMediaCollection('documents');
            return $document;
        });
        ProcessDocumentJob::dispatch($document->id);
        return ApiResponse::success([
            'document_id' => $document->uuid,
            'status' => $document->status,
        ], 'Document uploaded successfully.', 201);
    }
    // Check document processing status
    public function status(Request $request, string $uuid)
    {
        $document = Document::where('user_id', $request->user()->id)
            ->where('uuid', $uuid)
            ->firstOrFail();
        return ApiResponse::success([
            'document_id' => $document->uuid,
            'status' => $document->status,
        ], 'Document status retrieved successfully.');
    }
    // Retrieve extracted document result
    public function result(Request $request, string $uuid)
    {
        $document = Document::where('user_id', $request->user()->id)
            ->where('uuid', $uuid)
            ->firstOrFail();
        // Processing is not completed yet
        if ($document->status !== 'completed') {
            return ApiResponse::success([
                'document_id' => $document->uuid,
                'status' => $document->status,
            ], 'Document processing is not completed yet.', 202);
        }
        return ApiResponse::success([
            'document_id' => $document->uuid,
            'status' => $document->status,
            'extracted_text' => $document->extracted_text,
            'extracted_data' => $document->extracted_data,
            'processed_at' => $document->processed_at,
        ], 'Document result retrieved successfully.');
    }
}
