<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/GeminiEmbeddingService.php';
try {
    // Static text for testing
    $text = "Laravel is a PHP framework used for web development.";
    $result = GeminiEmbeddingService::createEmbedding($text);
    jsonResponse($result);
}
catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
}
/* require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/GeminiEmbeddingService.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse([
            'error' => 'Only POST method is allowed'
        ], 405);
    }
    $request = getJsonInput();
    $text = trim($request['text'] ?? '');
    if ($text === '') {
        jsonResponse([
            'error' => 'Text is required'
        ], 422);
    }
    $result = GeminiEmbeddingService::createEmbedding($text);
    jsonResponse($result);
}
catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
} */