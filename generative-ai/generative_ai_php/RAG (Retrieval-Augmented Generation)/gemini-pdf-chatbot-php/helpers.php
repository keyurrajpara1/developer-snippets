<?php
/**
 * Split text into smaller chunks with overlap.
 *
 * @param string $text
 * @param int $chunkSize Maximum chunk size.
 * @param int $chunkOverlap Number of characters to overlap.
 * @return array
 */
function createChunks(
    string $text,
    int $chunkSize = 500,
    int $chunkOverlap = 100
): array {
    if ($chunkSize <= 0 || $chunkOverlap < 0 || $chunkOverlap >= $chunkSize) {
        throw new InvalidArgumentException('Invalid chunk size or overlap.');
    }
    // Normalize whitespace.
    $text = trim($text);
    if ($text === '') {
        return [];
    }
    // Split text into paragraphs.
    $paragraphs = preg_split('/\R\s*\R/', $text);
    $chunks = [];
    $currentChunk = '';
    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') {
            continue;
        }
        // Split paragraph into sentences.
        $sentences = preg_split(
            '/(?<=[.!?])\s+/u',
            $paragraph,
            -1,
            PREG_SPLIT_NO_EMPTY
        );
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            // Handle sentences larger than the chunk size.
            if (strlen($sentence) > $chunkSize) {
                if ($currentChunk !== '') {
                    $chunks[] = trim($currentChunk);
                    $currentChunk = '';
                }
                $position = 0;
                $length = strlen($sentence);
                while ($position < $length) {
                    $piece = substr($sentence, $position, $chunkSize);
                    if ($piece !== '') {
                        $chunks[] = trim($piece);
                    }
                    $position += ($chunkSize - $chunkOverlap);
                }
                continue;
            }
            // Add sentence to current chunk if it fits.
            $combinedText = $currentChunk === ''
                ? $sentence
                : $currentChunk . ' ' . $sentence;
            if (strlen($combinedText) <= $chunkSize) {
                $currentChunk = $combinedText;
            } else {
                // Save the current chunk.
                if ($currentChunk !== '') {
                    $chunks[] = trim($currentChunk);
                }
                // Carry the ending portion into the next chunk.
                $overlapText = substr($currentChunk, -$chunkOverlap);
                $currentChunk = trim(
                    $overlapText . ' ' . $sentence
                );
            }
        }
    }
    // Save the final remaining chunk.
    if ($currentChunk !== '') {
        $chunks[] = trim($currentChunk);
    }
    return array_values(
        array_filter($chunks, function ($chunk) {
            return $chunk !== '';
        })
    );
}
