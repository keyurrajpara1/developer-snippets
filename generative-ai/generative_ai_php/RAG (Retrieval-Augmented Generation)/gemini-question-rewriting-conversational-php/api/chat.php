<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../services/RagService.php';
header('Content-Type: application/json');
try {
    // Allow only POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode([
            'error' => 'Only POST method is allowed.'
        ]);
        exit;
    }
    // Read JSON request body
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Invalid JSON request.'
        ]);
        exit;
    }
    // Validate question
    $question = trim($input['question'] ?? '');
    if ($question === '') {
        http_response_code(422);
        echo json_encode([
            'error' => 'Question is required.'
        ]);
        exit;
    }
    // Validate chat history
    $history = $input['history'] ?? [];
    if (!is_array($history)) {
        http_response_code(422);
        echo json_encode([
            'error' => 'History must be an array.'
        ]);
        exit;
    }
    foreach ($history as $message) {
        if (
            !is_array($message) ||
            !isset($message['role'], $message['content']) ||
            !is_string($message['role']) ||
            !is_string($message['content'])
        ) {
            http_response_code(422);
            echo json_encode([
                'error' => 'Each history message must contain string role and content.'
            ]);
            exit;
        }
        if (!in_array($message['role'], ['user', 'assistant'], true)) {
            http_response_code(422);
            echo json_encode([
                'error' => 'History role must be user or assistant.'
            ]);
            exit;
        }
    }
    // Index documents if the collection is empty
    RagService::indexDocuments();
    // Generate answer
    $answer = RagService::ask($question, $history);
    echo json_encode([
        'answer' => $answer
    ]);
}
catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
