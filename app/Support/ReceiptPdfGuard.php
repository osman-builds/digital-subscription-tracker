<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Lightweight zero-parser PDF security screener that verifies authentic %PDF magic bytes
 * and rejects active scripting, auto-launch actions, embedded payloads, or polyglot attacks
 * before bytes are forwarded to Cloudflare's isolated edge toMarkdown converter.
 */
final class ReceiptPdfGuard
{
    private const FIELD_RECEIPT = 'receipt';

    private const FIELD_SECURITY = 'receipt_security';

    /** @var array<int, string> */
    private const BLOCKED_PDF_TOKENS = [
        '/javascript',
        '/js ',
        '/js(',
        '/js<',
        '/js/',
        '/openaction',
        '/launch',
        '/embeddedfile',
        '/richmedia',
        '/xfa',
        '/aa ',
        '/aa<',
        '/objstm',
        '/submitform',
        '/gotor',
        '/importdata',
        'javascript:',
        "\x3c?php",
        '<script',
    ];

    /**
     * Validate raw uploaded PDF bytes and reject dangerous active PDF payloads.
     */
    public static function validate(string $rawBytes): void
    {
        $header = substr($rawBytes, 0, 16);
        if (! str_contains($header, '%PDF-')) {
            throw ValidationException::withMessages([
                self::FIELD_RECEIPT => 'Uploaded file is not a valid PDF document.',
                self::FIELD_SECURITY => 'invalid_pdf_header',
            ]);
        }

        if (! str_contains($rawBytes, '%%EOF')) {
            throw ValidationException::withMessages([
                self::FIELD_RECEIPT => 'Uploaded PDF document is incomplete or missing a valid EOF trailer.',
                self::FIELD_SECURITY => 'invalid_pdf_trailer',
            ]);
        }

        $decoded = self::decodeHexEscapes($rawBytes);
        $normalized = strtolower((string) preg_replace('/[\x00\x09\x0A\x0C\x0D ]+/', ' ', $decoded));

        foreach (self::BLOCKED_PDF_TOKENS as $token) {
            if (str_contains($normalized, $token)) {
                throw ValidationException::withMessages([
                    self::FIELD_RECEIPT => 'PDF rejected because it contains active scripts, auto-launch actions, or embedded payloads.',
                    self::FIELD_SECURITY => 'malicious_pdf_payload',
                ]);
            }
        }
    }

    private static function decodeHexEscapes(string $rawBytes): string
    {
        return (string) preg_replace_callback(
            '/#([0-9a-fA-F]{2})/',
            static fn (array $matches): string => chr((int) hexdec($matches[1])),
            $rawBytes
        );
    }
}
