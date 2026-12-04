<?php
require_once __DIR__ . '/config/config.php';
// Return Server-Sent Events to the browser.
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
// Disable PHP output buffering.
while (ob_get_level() > 0) {
    ob_end_flush();
}
function sendEvent(array $data): void
{
    echo 'data: ' . json_encode($data) . "\n\n";
    if (ob_get_level() > 0) {
        ob_flush();
    }
    flush();
}
// Get prompt from JavaScript.
$input = json_decode(file_get_contents('php://input'), true);
$prompt = trim($input['prompt'] ?? '');
if (empty(GEMINI_API_KEY)) {
    sendEvent([
        'type' => 'error',
        'message' => 'Gemini API key is missing.'
    ]);
    exit;
}
if ($prompt === '') {
    sendEvent([
        'type' => 'error',
        'message' => 'Prompt cannot be empty.'
    ]);
    exit;
}
// Prepare Gemini request.
$requestData = [
    'model' => GEMINI_MODEL,
    'input' => $prompt,
    'system_instruction' => '
        You are a helpful programming instructor.
        Explain concepts in simple language.
        Use examples wherever appropriate.
    ',
    'stream' => true
];
$jsonData = json_encode($requestData);
if ($jsonData === false) {
    sendEvent([
        'type' => 'error',
        'message' => 'JSON encoding error: ' . json_last_error_msg()
    ]);
    exit;
}
// Initialize cURL.
$ch = curl_init(GEMINI_API_URL);
$buffer = '';
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: text/event-stream',
        'x-goog-api-key: ' . GEMINI_API_KEY
    ],
    CURLOPT_POSTFIELDS => $jsonData,
    CURLOPT_CONNECTTIMEOUT => 15,
    // Allow the streaming connection to remain open.
    CURLOPT_TIMEOUT => 0,
    // Receive response chunks as they arrive.
    CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$buffer) {
        $buffer .= $chunk;
        // Process complete SSE messages.
        while (($position = strpos($buffer, "\n\n")) !== false) {
            $eventData = substr($buffer, 0, $position);
            $buffer = substr($buffer, $position + 2);
            $eventData = str_replace("\r", '', $eventData);
            foreach (explode("\n", $eventData) as $line) {
                if (!str_starts_with($line, 'data:')) {
                    continue;
                }
                $json = trim(substr($line, 5));
                if ($json === '' || $json === '[DONE]') {
                    continue;
                }
                $event = json_decode($json, true);
                if (!is_array($event)) {
                    continue;
                }
                // Handle Gemini API errors.
                if (($event['event_type'] ?? '') === 'error') {
                    sendEvent([
                        'type' => 'error',
                        'message' => $event['error']['message']
                            ?? 'Gemini streaming error.'
                    ]);
                    continue;
                }
                // Extract generated text chunks.
                if (($event['event_type'] ?? '') === 'step.delta') {
                    $delta = $event['delta'] ?? [];
                    if (($delta['type'] ?? '') === 'text') {
                        $text = $delta['text'] ?? '';
                        if ($text !== '') {
                            sendEvent([
                                'type' => 'text',
                                'content' => $text
                            ]);
                        }
                    }
                }
                // Notify the browser when generation is complete.
                if (($event['event_type'] ?? '') === 'interaction.completed') {
                    sendEvent([
                        'type' => 'done'
                    ]);
                }
            }
        }
        return strlen($chunk);
    }
]);
// Execute the streaming request.
$result = curl_exec($ch);
// Handle cURL errors.
if ($result === false) {
    sendEvent([
        'type' => 'error',
        'message' => 'cURL Error: ' . curl_error($ch)
    ]);
}
curl_close($ch);
// Handle any remaining response data.
if (trim($buffer) !== '') {
    $remaining = json_decode(trim($buffer), true);
    if (isset($remaining['error']['message'])) {
        sendEvent([
            'type' => 'error',
            'message' => $remaining['error']['message']
        ]);
    }
}
exit;