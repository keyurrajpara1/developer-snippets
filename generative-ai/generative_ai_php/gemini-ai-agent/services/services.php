<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../tools/tools.php';
/*
|--------------------------------------------------------------------------
| Available PHP Functions
|--------------------------------------------------------------------------
*/
$AVAILABLE_TOOLS = [
    "get_weather" => "get_weather"
];
/*
|--------------------------------------------------------------------------
| Gemini Function Declarations
|--------------------------------------------------------------------------
*/
$TOOLS = [
    [
        "functionDeclarations" => [
            [
                "name" => "get_weather",
                "description" => "Get current weather information for a city.",
                "parameters" => [
                    "type" => "OBJECT",
                    "properties" => [
                        "city" => [
                            "type" => "STRING",
                            "description" => "Name of the city"
                        ]
                    ],
                    "required" => ["city"]
                ]
            ]
        ]
    ]
];
/*
|--------------------------------------------------------------------------
| Call Gemini API
|--------------------------------------------------------------------------
*/
function call_gemini(array $contents): array
{
    $url = GEMINI_API_URL;
    $payload = [
        "contents" => $contents,
        "tools" => $GLOBALS['TOOLS'],
        "toolConfig" => [
            "functionCallingConfig" => [
                "mode" => "AUTO"
            ]
        ]
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "x-goog-api-key: " . GEMINI_API_KEY
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 60
    ]);
    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception("cURL Error: " . $error);
    }
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $result = json_decode($response, true);
    if ($http_code < 200 || $http_code >= 300) {
        throw new Exception(
            $result['error']['message'] ?? "Gemini API request failed."
        );
    }
    return $result;
}
/*
|--------------------------------------------------------------------------
| Execute PHP Tool
|--------------------------------------------------------------------------
*/
function execute_tool(array $function_call): array
{
    $tool_name = $function_call['name'] ?? '';
    $arguments = $function_call['args'] ?? [];
    $available_tools = $GLOBALS['AVAILABLE_TOOLS'];
    if (!isset($available_tools[$tool_name])) {
        throw new Exception("Unknown tool: " . $tool_name);
    }
    $function_to_call = $available_tools[$tool_name];
    // Execute the actual PHP function.
    $tool_result = call_user_func_array(
        $function_to_call,
        $arguments
    );
    return [
        "functionResponse" => [
            "name" => $tool_name,
            "response" => [
                "result" => $tool_result
            ]
        ]
    ];
}
/*
|--------------------------------------------------------------------------
| Ask Question - AI Agent
|--------------------------------------------------------------------------
*/
function ask_question(string $prompt): string
{
    $contents = [
        [
            "role" => "user",
            "parts" => [
                [
                    "text" => $prompt
                ]
            ]
        ]
    ];
    while (true) {
        // Step 1: Send prompt or tool result to Gemini.
        $response = call_gemini($contents);
        $candidate = $response['candidates'][0] ?? null;
        if (!$candidate) {
            throw new Exception("Gemini returned no response.");
        }
        $model_content = $candidate['content'] ?? [];
        $parts = $model_content['parts'] ?? [];
        // Step 2: Save Gemini's response in conversation history.
        $contents[] = $model_content;
        $function_responses = [];
        // Step 3: Check whether Gemini requested any function calls.
        foreach ($parts as $part) {
            if (!isset($part['functionCall'])) {
                continue;
            }
            $function_call = $part['functionCall'];
            // Step 4: Execute the requested PHP function.
            $tool_result = execute_tool($function_call);
            $function_responses[] = $tool_result;
        }
        // Step 5: If no function was requested, return final response.
        if (empty($function_responses)) {
            $final_response = "";
            foreach ($parts as $part) {
                if (isset($part['text'])) {
                    $final_response .= $part['text'];
                }
            }
            return $final_response;
        }
        // Step 6: Send PHP function results back to Gemini.
        $contents[] = [
            "role" => "user",
            "parts" => $function_responses
        ];
        // The loop continues so Gemini can generate its final answer.
    }
}