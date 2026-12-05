<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Bounded, zero-dependency in-memory PDF text extractor supporting both plain
 * and FlateDecode (zlib) compressed content streams with strict zip-bomb caps.
 */
final class PdfTextExtractor
{
    private const MAX_STREAMS = 32;

    private const MAX_RAW_STREAM_BYTES = 262144;

    private const MAX_DECOMPRESSED_BYTES = 262144;

    private const MAX_OUTPUT_CHARS = 6000;

    public static function extract(string $binary): string
    {
        $chunks = [];
        $totalLength = 0;

        self::collectLiteralStrings($binary, $chunks, $totalLength);

        if ($totalLength < self::MAX_OUTPUT_CHARS) {
            self::collectCompressedStreams($binary, $chunks, $totalLength);
        }

        return mb_substr(implode(' ', $chunks), 0, self::MAX_OUTPUT_CHARS);
    }

    /**
     * @param  array<int, string>  $chunks
     */
    private static function collectCompressedStreams(string $binary, array &$chunks, int &$totalLength): void
    {
        $offset = 0;
        $processed = 0;

        while ($processed < self::MAX_STREAMS && $totalLength < self::MAX_OUTPUT_CHARS) {
            $streamPos = strpos($binary, 'stream', $offset);
            if ($streamPos === false) {
                break;
            }

            $dataStart = $streamPos + 6;
            if (substr($binary, $dataStart, 2) === "\r\n") {
                $dataStart += 2;
            } elseif (isset($binary[$dataStart]) && ($binary[$dataStart] === "\n" || $binary[$dataStart] === "\r")) {
                $dataStart++;
            }

            $endPos = strpos($binary, 'endstream', $dataStart);
            if ($endPos === false) {
                break;
            }

            $offset = $endPos + 9;
            $processed++;
            $rawStream = substr($binary, $dataStart, $endPos - $dataStart);
            $decoded = self::inflateBoundedStream(rtrim($rawStream, "\r\n"));

            if ($decoded !== '') {
                self::collectLiteralStrings($decoded, $chunks, $totalLength);
            }
        }
    }

    private static function inflateBoundedStream(string $rawStream): string
    {
        if ($rawStream === '' || strlen($rawStream) > self::MAX_RAW_STREAM_BYTES) {
            return '';
        }

        $inflated = @gzuncompress($rawStream, self::MAX_DECOMPRESSED_BYTES);
        if (! is_string($inflated)) {
            $inflated = @gzinflate($rawStream, self::MAX_DECOMPRESSED_BYTES);
        }

        return is_string($inflated) ? $inflated : '';
    }

    /**
     * @param  array<int, string>  $chunks
     */
    private static function collectLiteralStrings(string $source, array &$chunks, int &$totalLength): void
    {
        if (! preg_match_all('/\(([^()]{2,200})\)/', $source, $matches)) {
            return;
        }

        foreach (array_slice($matches[1], 0, 500) as $match) {
            $unescaped = str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], $match);
            $clean = trim((string) preg_replace('/[^\x20-\x7E]+/', ' ', $unescaped));

            if ($clean === '' || str_starts_with($clean, 'D:')) {
                continue;
            }

            $chunks[] = $clean;
            $totalLength += strlen($clean) + 1;
            if ($totalLength >= self::MAX_OUTPUT_CHARS) {
                break;
            }
        }
    }
}
