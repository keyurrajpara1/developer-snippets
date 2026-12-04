<?php
require_once __DIR__ . '/classes/GeminiService.php';
// Create Gemini service object
$gemini = new GeminiService();
// Customer support ticket
/* $prompt = "
    I was charged twice for my subscription this month. Please refund the extra payment.
"; */
/* $prompt = "
    I am unable to log in to my account.
    The application shows an internal server error
    whenever I try to sign in.
"; */
$prompt = "
    I want to know more about your subscription plans
    and the features included in each plan.
";
// Extract ticket category
$result = $gemini->classifyTicket($prompt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Gemini Ticket Classification - PHP</title>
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
    <h2>Gemini Ticket Classification using Core PHP</h2>
    <?php if ($result['success']): ?>
        <h3 class="success">Ticket Classification</h3>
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