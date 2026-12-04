<?php
require_once __DIR__ . '/classes/GeminiService.php';
// Create Gemini service object
$gemini = new GeminiService();
// Candidate information in plain text
$prompt = "
    My name is Rahul Patel.
    My email address is rahul@gmail.com.
    I have 5 years of experience.
    My technical skills are PHP, Laravel, MySQL, JavaScript and React.
    I completed MCA from LJ Institute of Computer Applications.
";
// Extract candidate information
$result = $gemini->extractInformation($prompt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Gemini Nested Structured Output - PHP</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 40px;
        }
        .container {
            max-width: 750px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }
        pre {
            background: #f1f5f9;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
        }
        .success {
            color: green;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Gemini Nested Structured Output using Core PHP</h2>
    <?php if ($result['success']): ?>
        <h3 class="success">Candidate Information</h3>
        <pre><?php
            echo htmlspecialchars(
                json_encode(
                    $result['data'],
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                ),
                ENT_QUOTES,
                'UTF-8'
            );
        ?></pre>
    <?php else: ?>
        <h3 class="error">Error</h3>
        <p>
            <?= htmlspecialchars(
                $result['message'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>
    <?php endif; ?>
</div>
</body>
</html>