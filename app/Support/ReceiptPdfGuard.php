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
                'receipt' => 'Uploaded file is not a valid PDF document.',
                'receipt_security' => 'invalid_pdf_header',
            ]);
        }

        $lower = strtolower($rawBytes);
        foreach (self::BLOCKED_PDF_TOKENS as $token) {
            if (str_contains($lower, $token)) {
                throw ValidationException::withMessages([
                    'receipt' => 'PDF rejected because it contains active scripts, auto-launch actions, or embedded payloads.',
                    'receipt_security' => 'malicious_pdf_payload',
                ]);
            }
        }
    }
}
