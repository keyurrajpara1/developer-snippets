<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/SearchService.php';
try {
    // Static question for testing
    $question = "Which framework is used to build Python APIs?";
    // Generate embeddings for documents
    SearchService::loadEmbeddings();
    // Find the most similar document
    $result = SearchService::search($question);
    jsonResponse($result);
}
catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
}
/* require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/SearchService.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse([
            'error' => 'Only POST method is allowed'
        ], 405);
    }
    $request = getJsonInput();
    $question = trim($request['question'] ?? '');
    if ($question === '') {
        jsonResponse([
            'error' => 'Question is required'
        ], 422);
    }
    // Generate embeddings for documents
    SearchService::loadEmbeddings();
    // Find the most similar document
    $result = SearchService::search($question);
    jsonResponse($result);
}
catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
} */