<?php
use App\Http\Controllers\Api\V1\{AuthController, DocumentController};
use Illuminate\Support\Facades\Route;
Route::prefix('v1')->group(function () {
    Route::middleware('guest')->group(function () { // Public routes
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });
    Route::middleware('auth:api')->group(function () { // Protected routes
        Route::post('documents', [DocumentController::class, 'store']); // Document upload
        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{uuid}', [DocumentController::class, 'show']);
        Route::get('documents/{uuid}/status', [DocumentController::class, 'status']); // Document processing status
        Route::get('documents/{uuid}/result', [DocumentController::class, 'result']); // Retrieve extracted document result
        Route::delete('documents/{uuid}', [DocumentController::class, 'destroy']);
    });
});
/* curl -X GET https://yourdomain.com/api/users \
-H "X-API-KEY: sk_your_api_key_here"
$response = Http::withToken('YOUR_API_KEY')
    ->attach('document', file_get_contents($filePath), 'invoice.pdf')
    ->post('https://your-ai-platform.com/api/v1/extract', [
        'document_type' => 'invoice'
    ]);
$result = $response->json();
 */