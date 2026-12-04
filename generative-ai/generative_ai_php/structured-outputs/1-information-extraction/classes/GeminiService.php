<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../schemas/CandidateInfoSchema.php';
class GeminiService
{
    private string $apiKey;
    private string $apiUrl;
    private string $model;
    public function __construct()
    {
        $this->apiKey = GEMINI_API_KEY;
        $this->apiUrl = GEMINI_API_URL;
        $this->model = GEMINI_MODEL;
    }
    public function extractInformation(string $prompt): array
    {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'message' => 'Gemini API key is missing.'
            ];
        }
        if (trim($prompt) === '') {
            return [
                'success' => false,
                'message' => 'Prompt cannot be empty.'
            ];
        }
        // Prepare Gemini request
        $data = [
            'model' => $this->model,
            'input' => $prompt,
            'system_instruction' =>
                'Extract candidate information from the given text. ' .
                'Return name, email, experience, skills and education details. ' .
                'Education must contain degree and university. ' .
                'Skills must be an array of strings. ' .
                'If information is missing, use an empty string for text fields ' .
                'and an empty array for skills. ' .
                'Do not invent information.',
            // Structured JSON output
            'response_format' => [
                'type' => 'text',
                'mime_type' => 'application/json',
                'schema' => CandidateInfoSchema::get()
            ]
        ];
        $jsonData = json_encode($data);
        if ($jsonData === false) {
            return [
                'success' => false,
                'message' => 'JSON encoding error: ' . json_last_error_msg()
            ];
        }
        // Initialize cURL
        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey
            ],
            CURLOPT_POSTFIELDS => $jsonData,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60
        ]);
        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        // Handle cURL errors
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return [
                'success' => false,
                'message' => 'cURL Error: ' . $error
            ];
        }
        curl_close($ch);
        $responseData = json_decode($response, true);
        if (!is_array($responseData)) {
            return [
                'success' => false,
                'message' => 'Invalid JSON response from Gemini.'
            ];
        }
        // Handle API errors
        if ($httpCode < 200 || $httpCode >= 300) {
            return [
                'success' => false,
                'message' => $responseData['error']['message']
                    ?? 'Unknown Gemini API error.',
                'http_code' => $httpCode
            ];
        }
        // Check interaction status
        if (($responseData['status'] ?? '') !== 'completed') {
            return [
                'success' => false,
                'message' => 'Gemini response was not completed.',
                'status' => $responseData['status'] ?? 'unknown'
            ];
        }
        // Extract generated text
        $outputText = $this->extractOutputText($responseData);
        if ($outputText === null) {
            return [
                'success' => false,
                'message' => 'No output received from Gemini.'
            ];
        }
        // Convert JSON string into PHP array
        $candidateData = json_decode($outputText, true);
        if (!is_array($candidateData)) {
            return [
                'success' => false,
                'message' => 'Unable to decode candidate JSON.'
            ];
        }
        return [
            'success' => true,
            'message' => 'Candidate information extracted successfully.',
            'data' => $candidateData
        ];
    }
    /**
     * Extract text from Gemini interaction response.
     */
    private function extractOutputText(array $responseData): ?string
    {
        $texts = [];
        foreach ($responseData['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach ($step['content'] ?? [] as $content) {
                if (($content['type'] ?? '') === 'text') {
                    $texts[] = $content['text'] ?? '';
                }
            }
        }
        $output = trim(implode("\n", $texts));
        return $output !== '' ? $output : null;
    }
}
