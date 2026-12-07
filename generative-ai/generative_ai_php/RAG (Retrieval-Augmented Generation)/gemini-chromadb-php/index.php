<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/RagService.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse([
            'error' => 'Only GET method is allowed.'
        ], 405);
    }
    // Static question for testing.
    $question = "Which framework is used to build Python APIs?";
    // Index documents if the collection is empty.
    RagService::indexDocuments();
    // Retrieve relevant documents and generate answer.
    $result = RagService::ask($question);
    jsonResponse($result);
}
catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
}
/* require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/RagService.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse([
            'error' => 'Only POST method is allowed.'
        ], 405);
    }
    $input = getJsonInput();
    $question = trim($input['question'] ?? '');
    if ($question === '') {
        jsonResponse([
            'error' => 'Question is required.'
        ], 422);
    }
    // Index documents if the collection is empty.
    RagService::indexDocuments();
    // Retrieve relevant documents and generate answer.
    $result = RagService::ask($question);
    jsonResponse($result);
} catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
} */