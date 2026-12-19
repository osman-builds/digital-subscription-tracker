<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\Ai\PromptGuardrailEvaluator;
use Illuminate\Validation\ValidationException;

/**
 * Lightweight zero-parser PDF security screener that verifies authentic %PDF headers/EOF,
 * enforces page/stream bounds, rejects high-risk filters and active PDF action tokens,
 * and safely inflates FlateDecode streams with a strict memory cap to catch compressed
 * payloads, prompt-injection text, and PDF decompression bombs before calling edge AI.
 */
final class ReceiptPdfGuard
{
    private const FIELD_RECEIPT = 'receipt';

    private const FIELD_SECURITY = 'receipt_security';

    public const MAX_PAGES = 5;

    public const MAX_STREAMS = 64;

    public const MAX_STREAM_INFLATED_BYTES = 524288;

    public const MAX_TOTAL_INFLATED_BYTES = 2097152;

    /**
     * Regex matching PDF name tokens regardless of trailing PDF delimiter (whitespace, /, <, (, [, ]).
     */
    private const BLOCKED_PDF_NAME_REGEX = '~/(?:javascript|js|openaction|aa|launch|embeddedfile|richmedia|xfa|objstm|submitform|gotor|importdata|sound|movie|rendition|ascii85decode|lzwdecode|crypt|jbig2decode|jpxdecode)(?=[\s/<(\[\]])~i';

    /** @var array<int, string> */
    private const BLOCKED_INLINE_SIGNATURES = [
        'javascript:',
        "\x3c?php",
        '<script',
    ];

    /**
     * Validate raw uploaded PDF bytes and reject dangerous active PDF payloads or bombs.
     */
    public static function validate(string $rawBytes): void
    {
        self::assertStructure($rawBytes);

        $decoded = self::decodeHexEscapes($rawBytes);
        self::assertNoDangerousTokens($decoded);
        self::inspectCompressedStreams($rawBytes);
    }

    private static function assertStructure(string $rawBytes): void
    {
        if (! str_contains(substr($rawBytes, 0, 16), '%PDF-')) {
            self::reject('Uploaded file is not a valid PDF document.', 'invalid_pdf_header');
        }

        if (! str_contains($rawBytes, '%%EOF')) {
            self::reject('Uploaded PDF document is incomplete or missing a valid EOF trailer.', 'invalid_pdf_trailer');
        }

        $pageCount = (int) preg_match_all('~/Type\s*/Page\b(?!s)~i', $rawBytes);
        if ($pageCount > self::MAX_PAGES) {
            self::reject('Uploaded PDF exceeds the maximum allowed 5 pages for a subscription receipt.', 'pdf_page_limit');
        }

        $streamCount = (int) preg_match_all('~\bstream\r?\n~', $rawBytes);
        if ($streamCount > self::MAX_STREAMS) {
            self::reject('Uploaded PDF exceeds the maximum structural complexity allowed for a receipt.', 'pdf_stream_limit');
        }
    }

    private static function assertNoDangerousTokens(string $content): void
    {
        $normalized = strtolower((string) preg_replace('/[\x00\x09\x0A\x0C\x0D ]+/', ' ', $content));

        if (preg_match(self::BLOCKED_PDF_NAME_REGEX, $normalized) === 1) {
            self::reject('PDF rejected because it contains active scripts, auto-launch actions, or embedded payloads.', 'malicious_pdf_payload');
        }

        foreach (self::BLOCKED_INLINE_SIGNATURES as $signature) {
            if (str_contains($normalized, $signature)) {
                self::reject('PDF rejected because it contains active scripts, auto-launch actions, or embedded payloads.', 'malicious_pdf_payload');
            }
        }
    }

    private static function inspectCompressedStreams(string $rawBytes): void
    {
        if (! preg_match_all('/stream\r?\n(.*?)\r?\n?endstream/s', $rawBytes, $matches)) {
            return;
        }

        $totalInflated = 0;
        $guardrails = app(PromptGuardrailEvaluator::class);

        foreach ($matches[1] as $rawStream) {
            $inflated = self::tryInflateBoundedStream($rawStream);
            if ($inflated === null) {
                continue;
            }

            $totalInflated += strlen($inflated);
            if ($totalInflated > self::MAX_TOTAL_INFLATED_BYTES) {
                self::reject('PDF rejected because compressed stream expansion exceeds safe memory limits.', 'pdf_decompression_bomb');
            }

            $decoded = self::decodeHexEscapes($inflated);
            self::assertNoDangerousTokens($decoded);

            if ($guardrails->isPromptInjection($decoded)
                || $guardrails->isAuthorityImpersonation($decoded)
                || $guardrails->isMalwareOrCodeRequest($decoded)) {
                self::reject('Suspicious prompt-injection instructions detected inside compressed PDF stream.', 'pdf_injection');
            }
        }
    }

    private static function tryInflateBoundedStream(string $rawStream): ?string
    {
        $stream = trim($rawStream, "\r\n");
        $context = ($stream !== '' && ord($stream[0]) === 0x78)
            ? inflate_init(ZLIB_ENCODING_DEFLATE)
            : false;

        if ($context === false) {
            return null;
        }

        $output = '';
        $length = strlen($stream);
        $chunkSize = 4096;

        for ($offset = 0; $offset < $length; $offset += $chunkSize) {
            $chunk = substr($stream, $offset, $chunkSize);
            $flushMode = ($offset + $chunkSize >= $length) ? ZLIB_FINISH : ZLIB_NO_FLUSH;
            $piece = @inflate_add($context, $chunk, $flushMode);

            if ($piece === false) {
                $output = null;
                break;
            }

            $output .= $piece;
            if (strlen($output) > self::MAX_STREAM_INFLATED_BYTES) {
                self::reject('PDF rejected because a compressed stream exceeds safe decompression bounds.', 'pdf_decompression_bomb');
            }
        }

        return $output;
    }

    private static function decodeHexEscapes(string $rawBytes): string
    {
        return (string) preg_replace_callback(
            '/#([0-9a-fA-F]{2})/',
            static fn (array $matches): string => chr((int) hexdec($matches[1])),
            $rawBytes
        );
    }

    private static function reject(string $message, string $securityCode): never
    {
        throw ValidationException::withMessages([
            self::FIELD_RECEIPT => $message,
            self::FIELD_SECURITY => $securityCode,
        ]);
    }
}
