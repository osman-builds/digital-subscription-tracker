<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Exceptions\AiChatException;
use App\Exceptions\ReceiptScanException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Dual-provider AI orchestrator: prefers Cloudflare Workers AI (high-accuracy Gemma 4 / Llama 4 Scout + edge PDF conversion)
 * and automatically fails over to Groq Cloud AI for chat and image scans if Cloudflare is unavailable or unconfigured.
 */
class ResilientAiProvider implements AiProviderInterface
{
    private const PDF_MIME = 'application/pdf';

    public function __construct(
        private readonly CloudflareAiProvider $cloudflare,
        private readonly GroqProvider $groq,
    ) {}

    public static function hasAnyConfiguredProvider(): bool
    {
        $cfAccount = trim((string) config('services.cloudflare_ai.account_id', ''));
        $cfToken = trim((string) config('services.cloudflare_ai.api_token', ''));
        $groqKey = trim((string) config('services.groq.key', ''));

        return ($cfAccount !== '' && $cfToken !== '') || $groqKey !== '';
    }

    public static function isCloudflareConfigured(): bool
    {
        return trim((string) config('services.cloudflare_ai.account_id', '')) !== ''
            && trim((string) config('services.cloudflare_ai.api_token', '')) !== '';
    }

    public function chat(string $systemPrompt, string $userMessage): string
    {
        if (! $this->cloudflare->isConfigured()) {
            return $this->groq->chat($systemPrompt, $userMessage);
        }

        try {
            return $this->cloudflare->chat($systemPrompt, $userMessage);
        } catch (Throwable $e) {
            if (! $this->isGroqConfigured()) {
                throw $e instanceof AiChatException ? $e : new AiChatException($e->getMessage(), (int) $e->getCode(), $e);
            }

            Log::warning('Cloudflare Workers AI chat failed; falling back to Groq', ['error' => $e->getMessage()]);

            return $this->groq->chat($systemPrompt, $userMessage);
        }
    }

    /**
     * @return array{model: string, data: array<string, mixed>}
     */
    public function extractReceipt(string $mime, string $base64, string $prompt): array
    {
        if ($mime === self::PDF_MIME) {
            return $this->extractPdfReceipt($base64, $prompt);
        }

        if (! $this->cloudflare->isConfigured()) {
            return $this->groq->extractReceipt($mime, $base64, $prompt);
        }

        return $this->extractImageWithFailover($mime, $base64, $prompt);
    }

    /**
     * @return array{model: string, data: array<string, mixed>}
     */
    private function extractPdfReceipt(string $base64, string $prompt): array
    {
        if (! $this->cloudflare->isConfigured()) {
            throw ValidationException::withMessages([
                'receipt' => 'PDF invoice scanning requires Cloudflare Workers AI to be configured. Please upload a JPG, PNG, or WebP screenshot instead.',
            ]);
        }

        return $this->cloudflare->extractReceipt(self::PDF_MIME, $base64, $prompt);
    }

    /**
     * @return array{model: string, data: array<string, mixed>}
     */
    private function extractImageWithFailover(string $mime, string $base64, string $prompt): array
    {
        try {
            return $this->cloudflare->extractReceipt($mime, $base64, $prompt);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            if (! $this->isGroqConfigured()) {
                throw $e instanceof ReceiptScanException ? $e : new ReceiptScanException($e->getMessage(), (int) $e->getCode(), $e);
            }

            Log::warning('Cloudflare Workers AI vision scan failed; falling back to Groq', ['error' => $e->getMessage()]);

            return $this->groq->extractReceipt($mime, $base64, $prompt);
        }
    }

    private function isGroqConfigured(): bool
    {
        return trim((string) config('services.groq.key', '')) !== '';
    }
}
