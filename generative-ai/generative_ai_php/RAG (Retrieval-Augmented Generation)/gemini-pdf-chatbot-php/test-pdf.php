<?php
require_once __DIR__ . '/vendor/autoload.php';
try {
    // Create PDF parser instance.
    $parser = new \Smalot\PdfParser\Parser();
    // Parse the PDF file.
    $pdf = $parser->parseFile(
        __DIR__ . '/documents/employee-handbook.pdf'
    );
    // Extract text from PDF.
    $text = $pdf->getText();
    // Display extracted text.
    echo "<pre>";
    echo htmlspecialchars($text);
    echo "</pre>";
}
catch (Throwable $e) {
    echo "PDF extraction error: " . $e->getMessage();
}
