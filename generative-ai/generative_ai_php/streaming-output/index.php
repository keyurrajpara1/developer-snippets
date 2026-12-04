<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gemini Streaming Output - PHP</title>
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
            height: 120px;
            padding: 12px;
            box-sizing: border-box;
            font-size: 15px;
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
        button:disabled {
            background: #999;
            cursor: not-allowed;
        }
        .output {
            margin-top: 25px;
            padding: 20px;
            background: #f1f5f9;
            border-radius: 8px;
            min-height: 150px;
            white-space: pre-wrap;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }
        .status {
            margin-top: 15px;
            color: #666;
            font-size: 14px;
        }
        .error {
            color: red;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Gemini Streaming Output using Core PHP</h2>
    <form id="promptForm">
        <label for="prompt">
            Enter your prompt:
        </label>
        <br><br>
        <textarea
            id="prompt"
            placeholder="Example: Explain what is PHP and Laravel."
            required
        ></textarea>
        <br>
        <button type="submit" id="submitBtn">
            Generate Response
        </button>
    </form>
    <h3>Generated Response</h3>
    <div id="output" class="output">
        Your response will appear here...
    </div>
    <div id="status" class="status"></div>
</div>
<script src="js/app.js"></script>
</body>
</html>