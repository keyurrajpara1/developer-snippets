<?php
$envFile = dirname(__DIR__) . '/.env';
if (!file_exists($envFile)) {
    throw new Exception('.env file not found.');
}
$env = parse_ini_file($envFile, false, INI_SCANNER_RAW);
if ($env === false) {
    throw new Exception('Unable to read .env file.');
}
define(
    'GEMINI_API_KEY',
    trim($env['GEMINI_API_KEY'] ?? '')
);
define(
    'CHROMA_URL',
    rtrim(
        $env['CHROMA_URL'] ?? 'http://127.0.0.1:8001',
        '/'
    )
);
define(
    'CHROMA_COLLECTION',
    $env['CHROMA_COLLECTION'] ?? 'question_rewriting_documents'
);
if (GEMINI_API_KEY === '') {
    throw new Exception('GEMINI_API_KEY is missing.');
}
