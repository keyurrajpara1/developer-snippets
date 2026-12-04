<?php
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();
define(
    'GEMINI_API_KEY',
    $_ENV['GEMINI_API_KEY'] ?? ''
);
define(
    'GEMINI_MODEL',
    'gemini-3.5-flash-lite'
);
define(
    'GEMINI_API_URL',
    'https://generativelanguage.googleapis.com/v1beta/models/'
    . GEMINI_MODEL
    . ':generateContent'
);