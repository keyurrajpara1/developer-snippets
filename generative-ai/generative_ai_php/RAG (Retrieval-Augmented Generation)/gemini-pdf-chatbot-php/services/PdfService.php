<?php
require_once __DIR__ . '/../vendor/autoload.php';
class PdfService
{
    private const UPLOAD_DIRECTORY = __DIR__ . '/../uploads/';
    /**
     * Validate and save uploaded PDF.
     */
    public static function saveUploadedFile(array $file): string
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new Exception('Invalid uploaded file.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('PDF upload failed. Error code: ' . $file['error']);
        }
        // Validate file extension.
        $filename = basename($file['name']);
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new Exception('Only PDF files are allowed.');
        }
        // Validate actual MIME type.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if ($mimeType !== 'application/pdf') {
            throw new Exception('Invalid PDF file.');
        }
        // Validate upload directory.
        if (!is_dir(self::UPLOAD_DIRECTORY)) {
            if (!mkdir(self::UPLOAD_DIRECTORY, 0755, true)) {
                throw new Exception('Unable to create uploads directory.');
            }
        }
        // Generate a unique stored filename to avoid overwriting files.
        $storedFilename = bin2hex(random_bytes(16)) . '.pdf';
        $filePath = self::UPLOAD_DIRECTORY . $storedFilename;
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Unable to save uploaded PDF.');
        }
        return $filePath;
    }
    /**
     * Extract text from PDF.
     */
    public static function extractTextFromPdf(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new Exception('PDF file not found.');
        }
        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();
            return trim($text);
        } catch (Throwable $e) {
            throw new Exception(
                'Unable to extract text from PDF: ' . $e->getMessage()
            );
        }
    }
}
