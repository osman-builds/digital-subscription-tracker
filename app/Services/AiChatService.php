<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Ai\PortfolioContextBuilder;
use App\Services\Ai\PromptGuardrailEvaluator;
use App\Support\AtomicCounter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiChatService
{
    public function __construct(
        private readonly AiProviderInterface $aiProvider,
        private readonly PromptGuardrailEvaluator $guardrails,
        private readonly PortfolioContextBuilder $contextBuilder,
    ) {}

    public function isPromptInjection(string $query): bool
    {
        return $this->guardrails->isPromptInjection($query);
    }

    public function isMalwareOrCodeRequest(string $query): bool
    {
        return $this->guardrails->isMalwareOrCodeRequest($query);
    }

    public function isAuthorityImpersonation(string $query): bool
    {
        return $this->guardrails->isAuthorityImpersonation($query);
    }

    public function sanitizeInput(string $query): string
    {
        return $this->guardrails->sanitizeInput($query);
    }

    /**
     * Ask public concierge on the landing/onboarding page.
     * Implements pre-LLM heuristic rejection and 24-hour exact-match caching.
     *
     * @return array{reply: string, cached: bool, flagged: bool}
     */
    public function askConcierge(string $query): array
    {
        $sanitized = $this->guardrails->sanitizeInput($query);
        $early = $this->evaluateConciergeGuardrails($query, $sanitized);

        if ($early !== null) {
            return $early;
        }

        return $this->processConciergeFaq($sanitized);
    }

    /**
     * Ask authenticated personal financial copilot on dashboard.
     * Context is strictly scoped to the user's sanitized portfolio.
     *
     * @param  Collection<int, Subscription>  $subscriptions
     * @param  array<string, mixed>  $intelligence
     * @return array{reply: string, flagged: bool}
     */
    public function askCopilot(
        User $user,
        string $query,
        Collection $subscriptions,
        UserSetting $settings,
        array $intelligence
    ): array {
        $sanitized = $this->guardrails->sanitizeInput($query);
        $early = $this->evaluateCopilotGuardrails($user, $query, $sanitized);

        if ($early !== null) {
            return $early;
        }

        return $this->processCopilotQuery($user, $sanitized, $subscriptions, $settings, $intelligence);
    }

    /**
     * @return array{reply: string, cached: bool, flagged: bool}|null
     */
    private function evaluateConciergeGuardrails(string $query, string $sanitized): ?array
    {
        if ($sanitized === '') {
            return [
                'reply' => 'Please ask a question about SubShield features, privacy, or subscription tracking.',
                'cached' => false,
                'flagged' => false,
            ];
        }

        $violation = $this->guardrails->matchViolation($query, $sanitized, PromptGuardrailEvaluator::SURFACE_CONCIERGE);
        if ($violation !== null) {
            Log::warning("Public AI Concierge {$violation['reason']} blocked", ['query' => $sanitized]);

            return [
                'reply' => $violation['reply'],
                'cached' => false,
                'flagged' => true,
            ];
        }

        return null;
    }

    /**
     * @return array{reply: string, cached: bool, flagged: bool}
     */
    private function processConciergeFaq(string $sanitized): array
    {
        $normalizedCacheInput = (string) preg_replace('/\b\d{3,}\b/', '', strtolower($sanitized));
        $cacheKey = 'ai_concierge_faq:'.hash('sha256', (string) preg_replace('/[^a-z0-9]/', '', $normalizedCacheInput));
        $cachedReply = Cache::get($cacheKey);

        if (is_string($cachedReply) && $cachedReply !== '') {
            return [
                'reply' => $cachedReply,
                'cached' => true,
                'flagged' => false,
            ];
        }

        $hourlyCap = max(1, (int) config('services.bot_defense.concierge_global_hourly_cap', 150));
        $hourlyCalls = AtomicCounter::increment('ai_concierge_global_hourly:'.now()->format('YmdH'), 1, 3600);
        if ($hourlyCalls > $hourlyCap) {
            return [
                'reply' => $this->deterministicConciergeFallback($sanitized),
                'cached' => false,
                'flagged' => false,
            ];
        }

        $systemPrompt = $this->contextBuilder->buildConciergeSystemPrompt();
        $fencedQuery = $this->contextBuilder->wrapUntrustedUserInput($sanitized, 'user_question');

        try {
            $reply = $this->aiProvider->chat($systemPrompt, $fencedQuery);
            $inspected = $this->guardrails->inspectAndSanitizeOutput($reply, PromptGuardrailEvaluator::SURFACE_CONCIERGE);

            if ($inspected['flagged']) {
                Log::warning("Public AI Concierge {$inspected['reason']} blocked", ['query' => $sanitized]);
            } else {
                $cacheWriteCap = max(1, (int) config('services.bot_defense.concierge_cache_writes_hourly_cap', 200));
                $cacheWrites = AtomicCounter::increment('ai_concierge_cache_writes:'.now()->format('YmdH'), 1, 3600);
                if ($cacheWrites <= $cacheWriteCap) {
                    Cache::put($cacheKey, $inspected['reply'], now()->addHours(24));
                }
            }

            $result = [
                'reply' => $inspected['reply'],
                'cached' => false,
                'flagged' => $inspected['flagged'],
            ];
        } catch (Throwable $e) {
            Log::error('AI Concierge error: '.$e->getMessage());

            $result = [
                'reply' => $this->deterministicConciergeFallback($sanitized),
                'cached' => false,
                'flagged' => false,
            ];
        }

        return $result;
    }

    private function deterministicConciergeFallback(string $sanitized): string
    {
        $lower = strtolower($sanitized);
        $reply = 'SubShield tracks subscriptions with live currency conversion, AI receipt image and PDF scanning, renewal alerts, and a 10-minute temporary demo sandbox. Create a free account anytime to get started.';

        if (str_contains($lower, 'privacy') || str_contains($lower, 'safe') || str_contains($lower, 'bank')) {
            $reply = 'SubShield never connects to your bank accounts or stores uploaded receipt files. Uploaded screenshots and PDFs are processed in memory and discarded immediately after extraction.';
        } elseif (str_contains($lower, 'scan') || str_contains($lower, 'receipt') || str_contains($lower, 'pdf')) {
            $reply = 'SubShield\'s AI Receipt Scanner extracts vendor name, price, currency, billing cycle, and next renewal date from uploaded JPG, PNG, WebP screenshots or PDF invoices without saving the file to disk.';
        } elseif (str_contains($lower, 'demo') || str_contains($lower, 'sandbox')) {
            $reply = 'The 10-Minute Demo Sandbox lets you explore SubShield with pre-loaded sample subscriptions purely in your session memory—no account needed and all temporary data clears automatically.';
        } elseif (str_contains($lower, 'currency') || str_contains($lower, 'fx') || str_contains($lower, 'exchange')) {
            $reply = 'SubShield supports 39+ world currencies with live foreign-exchange conversion so multi-currency subscriptions normalize cleanly into your preferred home currency.';
        }

        return $reply;
    }

    /**
     * @return array{reply: string, flagged: bool}|null
     */
    private function evaluateCopilotGuardrails(User $user, string $query, string $sanitized): ?array
    {
        if ($sanitized === '') {
            return [
                'reply' => 'Please ask a question about your subscriptions, spending trends, or optimization score.',
                'flagged' => false,
            ];
        }

        $violation = $this->guardrails->matchViolation($query, $sanitized, PromptGuardrailEvaluator::SURFACE_COPILOT);
        if ($violation !== null) {
            Log::warning("User AI Copilot {$violation['reason']} blocked", ['user_id' => $user->id, 'query' => $sanitized]);

            return [
                'reply' => $violation['reply'],
                'flagged' => true,
            ];
        }

        return null;
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     * @param  array<string, mixed>  $intelligence
     * @return array{reply: string, flagged: bool}
     */
    private function processCopilotQuery(
        User $user,
        string $sanitized,
        Collection $subscriptions,
        UserSetting $settings,
        array $intelligence
    ): array {
        $contextXml = $this->contextBuilder->buildUserContextXml($subscriptions, $settings, $intelligence);
        $systemPrompt = $this->contextBuilder->buildCopilotSystemPrompt($contextXml);
        $fencedQuery = $this->contextBuilder->wrapUntrustedUserInput($sanitized, 'user_query');

        try {
            $reply = $this->aiProvider->chat($systemPrompt, $fencedQuery);
            $inspected = $this->guardrails->inspectAndSanitizeOutput($reply, PromptGuardrailEvaluator::SURFACE_COPILOT);

            if ($inspected['flagged']) {
                Log::warning("User AI Copilot {$inspected['reason']} blocked", ['user_id' => $user->id, 'query' => $sanitized]);
            }

            return [
                'reply' => $inspected['reply'],
                'flagged' => $inspected['flagged'],
            ];
        } catch (Throwable $e) {
            Log::error('AI Copilot error: '.$e->getMessage(), ['user_id' => $user->id]);

            return [
                'reply' => 'Your financial copilot is temporarily unavailable. Your subscriptions and optimization score remain safe and fully visible on your dashboard.',
                'flagged' => false,
            ];
        }
    }
}
