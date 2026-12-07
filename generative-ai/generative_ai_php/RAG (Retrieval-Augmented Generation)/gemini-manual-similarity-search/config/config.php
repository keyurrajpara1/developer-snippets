<?php
function loadEnv(string $file): void
{
    if (!file_exists($file)) {
        throw new Exception(".env file not found");
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim(trim($value), "\"'");
    }
}
loadEnv(__DIR__ . '/../.env');
define('GEMINI_API_KEY', $_ENV['GEMINI_API_KEY'] ?? '');
if (empty(GEMINI_API_KEY)) {
    throw new Exception("GEMINI_API_KEY is missing");
}
define(
    'GEMINI_EMBEDDING_URL',
    'https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:embedContent'
);