<?php
require_once __DIR__ . '/classes/GeminiService.php';
$response = '';
$error = '';
$role = '';
$prompt = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = trim($_POST['role'] ?? '');
    $prompt = trim($_POST['prompt'] ?? '');
    if ($role === '') {
        $error = 'Please enter an AI role.';
    } elseif ($prompt === '') {
        $error = 'Please enter a prompt.';
    } else {
        try {
            $gemini = new GeminiService();
            $response = $gemini->generateRoleBasedResponse(
                $role,
                $prompt
            );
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
    <title>Role-Based Prompting - PHP Gemini</title>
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
        input,
        textarea {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            font-size: 15px;
        }
        textarea {
            height: 130px;
            resize: vertical;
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
    <h2>Role-Based Prompting using PHP + Gemini</h2>
    <form method="POST">
        <label for="role">
            Enter AI Role:
        </label>
        <br><br>
        <input
            type="text"
            name="role"
            id="role"
            placeholder="Example: Senior PHP Developer"
            value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>"
            required
        >
        <br><br>
        <label for="prompt">
            Enter your prompt:
        </label>
        <br><br>
        <textarea
            name="prompt"
            id="prompt"
            placeholder="Example: Explain Laravel middleware in simple English."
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