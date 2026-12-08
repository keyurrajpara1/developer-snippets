<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/services/RagService.php';
try {
    // Step 1: Index documents if ChromaDB collection is empty.
    RagService::indexDocuments();
    // Step 2: Initialize conversation history.
    $history = [];
    // ==========================================
    // First conversation
    // ==========================================
    $question1 = "What is FastAPI?";
    $answer1 = RagService::ask(
        $question1,
        $history
    );
    // Add first conversation to history.
    $history[] = [
        'role' => 'user',
        'content' => $question1
    ];
    $history[] = [
        'role' => 'assistant',
        'content' => $answer1
    ];
    // ==========================================
    // Second conversation
    // ==========================================
    $question2 = "Does it support asynchronous programming?";
    $answer2 = RagService::ask(
        $question2,
        $history
    );
    // Display results.
    echo "<h2>Question Rewriting Conversational RAG Testing</h2>";
    echo "<h3>First Question</h3>";
    echo htmlspecialchars($question1);
    echo "<h3>First Answer</h3>";
    echo htmlspecialchars($answer1);
    echo "<hr>";
    echo "<h3>Second Question</h3>";
    echo htmlspecialchars($question2);
    echo "<h3>Second Answer</h3>";
    echo htmlspecialchars($answer2);
    echo "<hr>";
    echo "<h3>Chat History Sent to Second Request</h3>";
    echo "<pre>";
    print_r($history);
    echo "</pre>";
}
catch (Throwable $e) {
    echo "<h3>Error</h3>";
    echo htmlspecialchars($e->getMessage());
}
?>
