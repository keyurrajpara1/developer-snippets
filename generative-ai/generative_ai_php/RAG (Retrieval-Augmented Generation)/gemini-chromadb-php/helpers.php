<?php
/**
 * Send JSON response.
 */
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}
/**
 * Get JSON request body.
 */
function getJsonInput(): array
{
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    if (!is_array($data)) {
        jsonResponse([
            'error' => 'Invalid JSON request body'
        ], 400);
    }
    return $data;
}