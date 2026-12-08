<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gemini PDF Chatbot</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #222;
        }
        .container {
            max-width: 850px;
            margin: auto;
        }
        h1 {
            text-align: center;
            margin-bottom: 30px;
        }
        .card {
            background: #fff;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }
        h2 {
            margin-top: 0;
            font-size: 20px;
        }
        input[type="file"],
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 12px;
        }
        button {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            cursor: pointer;
            font-size: 15px;
        }
        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .message {
            margin-top: 12px;
            padding: 12px;
            border-radius: 6px;
            display: none;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .success {
            display: block;
            background: #dcfce7;
            color: #166534;
        }
        .error {
            display: block;
            background: #fee2e2;
            color: #991b1b;
        }
        .chat-box {
            min-height: 200px;
            max-height: 450px;
            overflow-y: auto;
            border: 1px solid #eee;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .chat-message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.5;
        }
        .user-message {
            background: #dbeafe;
            margin-left: 40px;
        }
        .ai-message {
            background: #f1f5f9;
            margin-right: 40px;
        }
        .sources {
            margin-top: 12px;
            font-size: 13px;
            color: #555;
        }
        .sources li {
            margin-bottom: 8px;
        }
        .chat-form {
            display: flex;
            gap: 10px;
        }
        .chat-form input {
            margin-bottom: 0;
            flex: 1;
        }
        @media (max-width: 600px) {
            .chat-form {
                flex-direction: column;
            }
            .user-message {
                margin-left: 10px;
            }
            .ai-message {
                margin-right: 10px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Gemini PDF AI Chatbot</h1>
    <!-- PDF Upload Section -->
    <div class="card">
        <h2>Upload PDF Document</h2>
        <form id="uploadForm">
            <input
                type="file"
                name="file"
                id="pdfFile"
                accept=".pdf,application/pdf"
                required
            >
            <button type="submit" id="uploadButton">
                Upload PDF
            </button>
        </form>
        <div id="uploadMessage" class="message"></div>
    </div>
    <!-- Chat Section -->
    <div class="card">
        <h2>Ask Questions About Your PDFs</h2>
        <div id="chatBox" class="chat-box">
            <p>Upload a PDF and start asking questions!</p>
        </div>
        <form id="chatForm" class="chat-form">
            <input
                type="text"
                id="question"
                placeholder="Ask something about your PDF..."
                required
            >
            <button type="submit" id="askButton">
                Ask
            </button>
        </form>
    </div>
</div>
<script>
    const uploadForm = document.getElementById('uploadForm');
    const uploadButton = document.getElementById('uploadButton');
    const uploadMessage = document.getElementById('uploadMessage');
    const chatForm = document.getElementById('chatForm');
    const chatBox = document.getElementById('chatBox');
    const questionInput = document.getElementById('question');
    const askButton = document.getElementById('askButton');
    /**
     * Display upload message.
     */
    function showUploadMessage(message, type) {
        uploadMessage.textContent = message;
        uploadMessage.className = 'message ' + type;
    }
    /**
     * Add a chat message.
     */
    function addMessage(message, type, sources = []) {
        const messageDiv = document.createElement('div');
        messageDiv.className = 'chat-message ' + type;
        messageDiv.textContent = message;
        chatBox.appendChild(messageDiv);
        // Display retrieved source chunks.
        if (type === 'ai-message' && sources.length > 0) {
            const sourceDiv = document.createElement('div');
            sourceDiv.className = 'sources';
            const heading = document.createElement('strong');
            heading.textContent = 'Sources:';
            sourceDiv.appendChild(heading);
            const list = document.createElement('ul');
            sources.forEach(source => {
                const item = document.createElement('li');
                item.textContent = source;
                list.appendChild(item);
            });
            sourceDiv.appendChild(list);
            messageDiv.appendChild(sourceDiv);
        }
        chatBox.scrollTop = chatBox.scrollHeight;
    }
    /**
     * Upload PDF.
     */
    uploadForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const fileInput = document.getElementById('pdfFile');
        if (!fileInput.files.length) {
            showUploadMessage('Please select a PDF file.', 'error');
            return;
        }
        const formData = new FormData();
        formData.append('file', fileInput.files[0]);
        uploadButton.disabled = true;
        uploadButton.textContent = 'Uploading...';
        showUploadMessage('Uploading and indexing PDF...', 'success');
        try {
            const response = await fetch('api/upload.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || 'PDF upload failed.');
            }
            showUploadMessage(
                result.message +
                (result.chunks !== undefined
                    ? ' Total chunks: ' + result.chunks
                    : ''),
                'success'
            );
            fileInput.value = '';
        } catch (error) {
            showUploadMessage(error.message, 'error');
        } finally {
            uploadButton.disabled = false;
            uploadButton.textContent = 'Upload PDF';
        }
    });
    /**
     * Ask question.
     */
    chatForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const question = questionInput.value.trim();
        if (!question) {
            return;
        }
        addMessage(question, 'user-message');
        questionInput.value = '';
        askButton.disabled = true;
        askButton.textContent = 'Thinking...';
        try {
            const response = await fetch('api/ask.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    question: question
                })
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || 'Unable to get answer.');
            }
            addMessage(
                result.answer,
                'ai-message',
                result.sources || []
            );
        } catch (error) {
            addMessage(
                'Error: ' + error.message,
                'ai-message'
            );
        } finally {
            askButton.disabled = false;
            askButton.textContent = 'Ask';
        }
    });
</script>
</body>
</html>
