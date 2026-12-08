<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/RagService.php';
$result = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $startTime = microtime(true);
        // Get question from textbox.
        $question = trim($_POST['question'] ?? '');
        if ($question === '') {
            throw new Exception('Please enter a question.');
        }
        // Index documents if the collection is empty.
        RagService::indexDocuments();
        // Retrieve relevant documents and generate answer.
        $result = RagService::ask($question);
        // Calculate execution time.
        $result['execution_time'] = round(
            microtime(true) - $startTime,
            2
        );
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP RAG Application</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 40px 15px;
        }
        .container {
            max-width: 750px;
            margin: auto;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        h2 {
            margin-top: 0;
        }
        input {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
            margin-bottom: 12px;
        }
        button {
            padding: 11px 22px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
        }
        button:hover {
            background: #1d4ed8;
        }
        .result, .error {
            margin-top: 25px;
            padding: 15px;
            border-radius: 5px;
        }
        .result {
            background: #f0fdf4;
        }
        .error {
            background: #fef2f2;
            color: #b91c1c;
        }
        pre {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Ask a Question</h2>
    <form method="POST">
        <input
            type="text"
            name="question"
            placeholder="Ask something about the employee handbook..."
            value="<?= htmlspecialchars($_POST['question'] ?? '') ?>"
            required
        >
        <button type="submit">Submit</button>
    </form>
    <?php
    if ($error !== null) {
    ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php
    }
    if ($result !== null) {
    ?>
        <div class="result">
            <h3>Answer</h3>
            <p>
                <?= nl2br(htmlspecialchars($result['answer'])) ?>
            </p>
            <h3>Retrieved Documents</h3>
            <?php
            foreach ($result['retrieved_documents'] as $document) {
            ?>
                <pre><?= htmlspecialchars($document) ?></pre>
            <?php
            }
            ?>
            <p>
                <strong>Execution Time:</strong>
                <?= htmlspecialchars((string) $result['execution_time']) ?> seconds
            </p>
        </div>
    <?php
    }
    ?>
</div>
</body>
</html>
<?php
/* require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/services/RagService.php';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        jsonResponse([
            'error' => 'Only GET method is allowed.'
        ], 405);
    }
    // Start execution timer.
    $startTime = microtime(true);
    // Static question for testing.
    $question = "Where is ABC Technologies headquartered?";
    // Index documents if the collection is empty.
    RagService::indexDocuments();
    // Retrieve relevant documents and generate answer.
    $result = RagService::ask($question);
    // Calculate execution time.
    $endTime = microtime(true);
    $executionTime = round($endTime - $startTime, 2);
    // Add execution time to response.
    $result['execution_time'] = $executionTime;
    jsonResponse($result);
}
catch (Throwable $e) {
    jsonResponse([
        'error' => $e->getMessage()
    ], 500);
} */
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