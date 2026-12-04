<?php
require_once __DIR__ . '/classes/GeminiService.php';
$response = '';
$error = '';
$prompt = '';
$technique = 'zero-shot';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prompt = trim($_POST['prompt'] ?? '');
    $technique = $_POST['technique'] ?? 'zero-shot';
    if ($prompt === '') {
        $error = 'Please enter a prompt.';
    } else {
        try {
            $gemini = new GeminiService();
            if ($technique === 'few-shot') {
                $response = $gemini->generateFewShot($prompt);
            } else {
                $response = $gemini->generateZeroShot($prompt);
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zero-Shot and Few-Shot Prompting - PHP Gemini</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 40px;
        }
        .container {
            max-width: 800px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
        }
        textarea {
            width: 100%;
            height: 130px;
            padding: 12px;
            box-sizing: border-box;
            font-size: 15px;
            resize: vertical;
        }
        select {
            padding: 10px;
            width: 100%;
            font-size: 15px;
        }
        button {
            margin-top: 15px;
            padding: 12px 25px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .output {
            margin-top: 25px;
            padding: 20px;
            background: #f1f5f9;
            border-radius: 8px;
            white-space: pre-wrap;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }
        .error {
            color: red;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Zero-Shot and Few-Shot Prompting using PHP + Gemini</h2>
    <form method="POST">
        <label for="technique">
            Select Prompting Technique:
        </label>
        <br><br>
        <select name="technique" id="technique">
            <option value="zero-shot"
                <?= $technique === 'zero-shot' ? 'selected' : '' ?>>
                Zero-Shot Prompting
            </option>
            <option value="few-shot"
                <?= $technique === 'few-shot' ? 'selected' : '' ?>>
                Few-Shot Prompting
            </option>
        </select>
        <br><br>
        <label for="prompt">
            Enter your prompt:
        </label>
        <br><br>
        <textarea
            name="prompt"
            id="prompt"
            placeholder="Example: Write a leave email for two days because I have a family function."
            required
        ><?= htmlspecialchars($prompt, ENT_QUOTES, 'UTF-8') ?></textarea>
        <br>
        <button type="submit">
            Generate Response
        </button>
    </form>
    <?php if ($response !== ''): ?>
        <h3>Generated Response</h3>
        <div class="output"><?=
            htmlspecialchars($response, ENT_QUOTES, 'UTF-8')
        ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>