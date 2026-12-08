<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/services/RagService.php';
try {
    // Step 1: Index documents if the ChromaDB collection is empty
    RagService::indexDocuments();
    // Step 2: Initialize chat history
    $history = [];
    // ==========================================
    // First conversation
    // ==========================================
    $question1 = "What is FastAPI?";
    $answer1 = RagService::ask($question1, $history);
    // Add first conversation to history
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
    $answer2 = RagService::ask($question2, $history);

    // Display results
    echo "<h2>Gemini History-Aware RAG Testing</h2>";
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
<?php
//require_once __DIR__ . '/config/config.php';
?>
<?php
if(0){
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gemini RAG API</title>
</head>
<body>
    <h2>Gemini RAG API</h2>
    <p>Your PHP + Gemini + ChromaDB application is ready.</p>
    <p>
        API Endpoint:
        <strong>POST /api/chat.php</strong>
    </p>
</body>
</html>

<?php
}
?>