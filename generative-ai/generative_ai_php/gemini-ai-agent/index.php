<?php
require_once __DIR__ . '/services/services.php';
header('Content-Type: application/json');
try {
    // Test 1: Basic question
    $prompt = "Hello, who are you?";
    // Test 2: Single city weather
    // $prompt = "What is the weather in Mumbai?";
    // Test 3: Another city weather
    // $prompt = "What is the weather in Delhi?";
    // Test 4: Multiple city weather
    // $prompt = "Tell me the weather in Delhi and Kolkata.";
    // Test 5: Unsupported city
    // $prompt = "What is the weather in London?";
    // Test 6: General question (no tool required)
    // $prompt = "What is an AI Agent? Explain in simple English.";
    // Test 7: Ask for weather and general information
    // $prompt = "What is the weather in Mumbai? Also, explain what humidity means.";
    // Test 8: Ask for multiple cities and comparison
    // $prompt = "Compare the weather in Mumbai, Delhi and Patna.";
    // Ask AI Agent
    $result = ask_question($prompt);
    echo json_encode([
        "prompt" => $prompt,
        "response" => $result
    ], JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "error" => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
/* require_once __DIR__ . '/services/services.php';
header('Content-Type: application/json');
try {
    // Accept JSON request.
    $input = json_decode(
        file_get_contents('php://input'),
        true
    );
    // Validate prompt.
    if (
        !is_array($input) ||
        empty($input['prompt']) ||
        !is_string($input['prompt'])
    ) {
        http_response_code(422);
        echo json_encode([
            "error" => "Prompt is required."
        ]);
        exit;
    }
    // Ask AI Agent.
    $result = ask_question($input['prompt']);
    echo json_encode([
        "response" => $result
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "error" => $e->getMessage()
    ]);
} */
