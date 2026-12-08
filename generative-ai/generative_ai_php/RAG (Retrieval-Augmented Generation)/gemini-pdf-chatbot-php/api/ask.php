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
    // Read JSON request body.
    $input = json_decode(
        file_get_contents('php://input'),
        true
    );
    if (!is_array($input)) {
        jsonResponse([
            'error' => 'Invalid JSON request.'
        ], 400);
    }
    // Get question.
    $question = trim($input['question'] ?? '');
    if ($question === '') {
        jsonResponse([
            'error' => 'Question is required.'
        ], 400);
    }
    // Generate answer using RAG service.
    $result = RagService::askQuestion($question);
    jsonResponse([
        'answer' => $result['answer'],
        'sources' => $result['sources']
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
}
