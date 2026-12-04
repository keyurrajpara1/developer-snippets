<?php
require_once __DIR__ . '/../config/config.php';
class GeminiService
{
    public function buildProductionPrompt(
        string $role,
        string $task,
        string $context,
        string $constraints,
        string $outputFormat
    ): string {
        return "
Role: {$role}
Task: {$task}
Context: {$context}
Constraints: {$constraints}
Output Format: {$outputFormat}
        ";
    }
    public function generateProductionResponse(
        string $role,
        string $task,
        string $context,
        string $constraints,
        string $outputFormat
    ): string {
        $prompt = $this->buildProductionPrompt(
            $role,
            $task,
            $context,
            $constraints,
            $outputFormat
        );
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ]
        ];
        $ch = curl_init(GEMINI_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . GEMINI_API_KEY
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 60
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception('cURL Error: ' . $error);
        }
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $result = json_decode($response, true);
        if ($httpCode !== 200) {
            $errorMessage = $result['error']['message'] ?? 'Gemini API request failed.';
            throw new Exception($errorMessage);
        }
        return $result['candidates'][0]['content']['parts'][0]['text']
            ?? 'No response generated.';
    }
}
