<?php
require_once __DIR__ . '/classes/GeminiService.php';
$response = '';
$error = '';
$role = '';
$task = '';
$context = '';
$constraints = '';
$outputFormat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = trim($_POST['role'] ?? '');
    $task = trim($_POST['task'] ?? '');
    $context = trim($_POST['context'] ?? '');
    $constraints = trim($_POST['constraints'] ?? '');
    $outputFormat = trim($_POST['output_format'] ?? '');
    if (
        $role === '' ||
        $task === '' ||
        $context === '' ||
        $constraints === '' ||
        $outputFormat === ''
    ) {
        $error = 'All fields are required.';
    } else {
        try {
            $gemini = new GeminiService();
            $response = $gemini->generateProductionResponse(
                role: $role,
                task: $task,
                context: $context,
                constraints: $constraints,
                outputFormat: $outputFormat
            );
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}
function e($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production-Grade Prompt - Gemini AI</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin: 8px 0 18px;
            box-sizing: border-box;
        }
        textarea {
            min-height: 80px;
        }
        button {
            padding: 12px 20px;
            cursor: pointer;
        }
        .result {
            margin-top: 25px;
            padding: 15px;
            background: #f2f2f2;
            white-space: pre-wrap;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
    <h2>Production-Grade Prompt Generator</h2>
    Example:
    <pre>
    {
        "role": "Senior Technical Recruiter",
        "task": "Review the resume",
        "context": "Candidate is applying for Python Backend Developer role", 
        "constraints": "Maximum 200 words",
        "output_format": "Bullet points"
    }
    </pre>
    <form method="POST">
        <label>Identity / Role</label>
        <input
            type="text"
            name="role"
            placeholder="e.g. Expert e-commerce copywriter"
            value="<?= e($role) ?>"
            required
        >
        <label>Task</label>
        <textarea
            name="task"
            placeholder="e.g. Write a compelling product description"
            required
        ><?= e($task) ?></textarea>
        <label>Context</label>
        <textarea
            name="context"
            placeholder="e.g. The product is a premium wireless headphone"
            required
        ><?= e($context) ?></textarea>
        <label>Constraints</label>
        <textarea
            name="constraints"
            placeholder="e.g. Maximum 150 words, highlight benefits, include CTA"
            required
        ><?= e($constraints) ?></textarea>
        <label>Output Format</label>
        <textarea
            name="output_format"
            placeholder="e.g. Plain text only"
            required
        ><?= e($outputFormat) ?></textarea>
        <button type="submit">
            Generate Response
        </button>
    </form>
    <?php if ($error): ?>
        <div class="error">
            <h3>Error</h3>
            <?= e($error) ?>
        </div>
    <?php endif; ?>
    <?php if ($response): ?>
        <div class="result">
            <h3>Generated Response</h3>
            <?= e($response) ?>
        </div>
    <?php endif; ?>
</body>
</html>
