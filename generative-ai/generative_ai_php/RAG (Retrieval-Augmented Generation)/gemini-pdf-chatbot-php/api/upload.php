<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../services/RagService.php';
/**
 * Return JSON response.
 */
function jsonResponse(
    array $data,
    int $statusCode = 200
): void {
    http_response_code($statusCode);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
    exit;
}
try {
    // Only allow POST requests.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse([
            'error' => 'Only POST requests are allowed.'
        ], 405);
    }
    // Check whether a PDF was uploaded.
    if (!isset($_FILES['file'])) {
        jsonResponse([
            'error' => 'Please upload a PDF file.'
        ], 400);
    }
    $file = $_FILES['file'];
    // Index the uploaded PDF.
    $chunks = RagService::indexDocument($file);
    $filename = basename($file['name']);
    // Check whether the document was already indexed.
    if ($chunks === 0) {
        jsonResponse([
            'filename' => $filename,
            'message' => 'Document already indexed.'
        ]);
    }
    jsonResponse([
        'filename' => $filename,
        'message' => 'PDF uploaded and indexed successfully.',
        'chunks' => $chunks
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
}
