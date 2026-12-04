const promptForm = document.getElementById('promptForm');
const promptInput = document.getElementById('prompt');
const output = document.getElementById('output');
const status = document.getElementById('status');
const submitBtn = document.getElementById('submitBtn');
promptForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    const prompt = promptInput.value.trim();
    if (!prompt) {
        return;
    }
    // Reset previous output.
    output.textContent = '';
    status.textContent = 'Generating response...';
    status.className = 'status';
    submitBtn.disabled = true;
    submitBtn.textContent = 'Generating...';
    try {
        const response = await fetch('stream.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                prompt: prompt
            })
        });
        if (!response.ok || !response.body) {
            throw new Error('Unable to connect to the PHP streaming endpoint.');
        }
        const reader = response.body.getReader();
        const decoder = new TextDecoder();
        let buffer = '';
        let completed = false;
        while (true) {
            const { value, done } = await reader.read();
            if (done) {
                break;
            }
            // Convert incoming bytes into text.
            buffer += decoder.decode(value, {
                stream: true
            });
            // Process complete SSE messages.
            const events = buffer.split('\n\n');
            buffer = events.pop();
            for (const eventData of events) {
                const lines = eventData.split('\n');
                for (const line of lines) {
                    if (!line.startsWith('data:')) {
                        continue;
                    }
                    const json = line.substring(5).trim();
                    if (!json) {
                        continue;
                    }
                    const data = JSON.parse(json);
                    if (data.type === 'text') {
                        // Display each generated chunk immediately.
                        output.textContent += data.content;
                    } else if (data.type === 'done') {
                        completed = true;
                        status.textContent = 'Generation completed.';
                    } else if (data.type === 'error') {
                        throw new Error(data.message);
                    }
                }
            }
        }
        if (!completed) {
            status.textContent = 'Stream ended.';
        }
    } catch (error) {
        status.textContent = error.message;
        status.className = 'status error';
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Generate Response';
    }
});