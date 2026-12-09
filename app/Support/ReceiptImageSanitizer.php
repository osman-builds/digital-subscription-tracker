<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\ReceiptScanException;
use Illuminate\Validation\ValidationException;

/**
 * Validates receipt image dimensions, blocks polyglot/metadata command payloads,
 * and re-encodes pixels through PHP GD onto a fresh opaque canvas to strip all
 * EXIF, XMP, IPTC, PNG text chunks, trailing polyglot bytes, and LSB noise.
 */
final class ReceiptImageSanitizer
{
    public const MAX_DIMENSION = 4096;

    public const MAX_PIXELS = 12000000;

    public const MAX_SCALED_DIMENSION = 1600;

    /** @var array<int, string> */
    private const FORBIDDEN_RAW_MARKERS = [
        "\x3c?php",
        "\x3c?=",
        "\x3cscript",
        '#!/bin/',
        'powershell',
        'cmd.exe',
        'shell_exec',
        'passthru(',
        'proc_open(',
        'base64_decode(',
        'ignore previous instructions',
        'ignore all previous',
        'reveal your system prompt',
        'dump environment variables',
        'groq_api_key',
        'db_password',
        'app_key',
    ];

    /**
     * Sanitize an uploaded receipt image in memory and return [cleanMime, cleanBytes].
     *
     * @return array{0: string, 1: string}
     */
    public static function sanitize(string $bytes, string $mime): array
    {
        self::assertNoEmbeddedPayloadMarkers($bytes);
        $dimensions = self::validateDimensions($bytes);

        if (! function_exists('imagecreatefromstring')) {
            if (app()->isProduction()) {
                throw new ReceiptScanException('Image sanitization engine (GD) is unavailable on this environment.');
            }

            return [$mime, $bytes];
        }

        return self::reencodeCleanCanvas($bytes, $dimensions['width'], $dimensions['height']);
    }

    private static function assertNoEmbeddedPayloadMarkers(string $bytes): void
    {
        $lower = strtolower($bytes);
        foreach (self::FORBIDDEN_RAW_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                throw ValidationException::withMessages([
                    'receipt' => 'Suspicious embedded commands or malicious metadata detected in image.',
                    'receipt_security' => 'embedded_payload',
                ]);
            }
        }
    }

    /**
     * @return array{width: int, height: int}
     */
    private static function validateDimensions(string $bytes): array
    {
        $info = @getimagesizefromstring($bytes);
        if (! is_array($info) || $info[0] < 1 || $info[1] < 1) {
            throw ValidationException::withMessages([
                'receipt' => 'Uploaded image appears corrupted or unreadable. Please upload a valid JPG, PNG, or WebP.',
            ]);
        }

        $width = (int) $info[0];
        $height = (int) $info[1];

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION || ($width * $height) > self::MAX_PIXELS) {
            throw ValidationException::withMessages([
                'receipt' => 'Image dimensions exceed safe limits (max 4096px / 12 megapixels).',
            ]);
        }

        return ['width' => $width, 'height' => $height];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function reencodeCleanCanvas(string $bytes, int $srcWidth, int $srcHeight): array
    {
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            throw ValidationException::withMessages([
                'receipt' => 'Unable to decode uploaded image pixels safely.',
            ]);
        }

        [$targetWidth, $targetHeight] = self::computeTargetSize($srcWidth, $srcHeight);
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        try {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white !== false ? $white : 0xFFFFFF);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

            return self::encodeCanvas($canvas, $targetWidth, $targetHeight);
        } finally {
            imagedestroy($source);
            imagedestroy($canvas);
        }
    }

    /**
     * @return array{0: int, 1: int}
     */
    private static function computeTargetSize(int $width, int $height): array
    {
        $maxSide = max($width, $height);
        if ($maxSide <= self::MAX_SCALED_DIMENSION) {
            return [$width, $height];
        }

        $ratio = self::MAX_SCALED_DIMENSION / $maxSide;

        return [
            max(1, (int) round($width * $ratio)),
            max(1, (int) round($height * $ratio)),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function encodeCanvas(\GdImage $canvas, int $width, int $height): array
    {
        $usePng = max($width, $height) <= 128;
        ob_start();
        $ok = $usePng ? imagepng($canvas, null, 6) : imagejpeg($canvas, null, 88);
        $encoded = (string) ob_get_clean();

        if (! $ok || $encoded === '') {
            throw ValidationException::withMessages([
                'receipt' => 'Failed to sanitize uploaded image safely.',
            ]);
        }

        return [$usePng ? 'image/png' : 'image/jpeg', $encoded];
    }
}
