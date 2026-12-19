<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\User;
use App\Services\AiChatService;
use App\Services\BotDefenseService;
use App\Services\FinancialIntelligenceService;
use App\Services\SandboxSubscriptionStore;
use App\Services\SecurityBanService;
use App\Support\IpNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    /**
     * Handle public AI concierge inquiries from landing page and sandbox launchpad.
     */
    public function concierge(
        Request $request,
        AiChatService $aiChatService,
        BotDefenseService $botDefense
    ): JsonResponse {
        $ipBucket = IpNormalizer::securityBucket((string) $request->ip());
        $actorKey = 'concierge:'.$ipBucket;
        $blocked = $this->guardAiEndpoint(
            $request,
            $botDefense,
            $actorKey,
            'AI assistant temporarily paused due to repeated policy violations. Please try again later.',
            true
        );

        if ($blocked !== null) {
            return $blocked;
        }

        $validated = $request->validate([
            'query' => ['required', 'string', 'max:250'],
        ]);

        $result = $aiChatService->askConcierge($validated['query']);

        return $this->buildAiResponse($request, $botDefense, $actorKey, $result, true);
    }

    /**
     * Handle personal AI copilot inquiries from logged-in users and active sandbox sessions.
     */
    public function copilot(
        Request $request,
        AiChatService $aiChatService,
        BotDefenseService $botDefense,
        SandboxSubscriptionStore $sandboxSubscriptions,
        FinancialIntelligenceService $intelligenceService
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $userId = $user->id;
        $ipBucket = IpNormalizer::securityBucket((string) $request->ip());
        $actorKey = $user->isSandbox()
            ? 'copilot:sandbox:'.$ipBucket
            : 'copilot:user:'.$userId.'|'.$ipBucket;

        $blocked = $this->guardAiEndpoint(
            $request,
            $botDefense,
            $actorKey,
            'AI Copilot temporarily paused due to repeated policy violations. Please try again later.'
        );

        if ($blocked !== null) {
            return $blocked;
        }

        $validated = $request->validate([
            'query' => ['required', 'string', 'max:250'],
        ]);

        $settings = $user->getSettings();

        if ($user->isSandbox()) {
            $subscriptions = $sandboxSubscriptions->active($userId);
        } else {
            $subscriptions = Subscription::with('category')
                ->forUser($userId)
                ->active()
                ->get();
        }

        $intelligence = $intelligenceService->analyze($user, $subscriptions, $settings);

        $result = $aiChatService->askCopilot(
            $user,
            $validated['query'],
            $subscriptions,
            $settings,
            $intelligence
        );

        return $this->buildAiResponse($request, $botDefense, $actorKey, $result, false);
    }

    /**
     * @param  array{reply: string, cached?: bool, flagged: bool}  $result
     */
    private function buildAiResponse(
        Request $request,
        BotDefenseService $botDefense,
        string $actorKey,
        array $result,
        bool $includeCached
    ): JsonResponse {
        if ($result['flagged']) {
            $botDefense->recordAiAbuseStrike($actorKey);
            $banned = app(SecurityBanService::class)->recordMaliciousOffense(
                $request,
                'Repeated AI prompt-injection or exploitation attempts',
                1,
                SecurityBanService::PERMANENT_BAN_AI_STRIKE_THRESHOLD
            );

            if ($banned) {
                return response()->json([
                    'ok' => false,
                    'reply' => 'Access permanently restricted due to repeated exploitation attempts.',
                    'flagged' => true,
                ], 403);
            }
        }

        $payload = [
            'ok' => true,
            'reply' => $result['reply'],
            'flagged' => $result['flagged'],
        ];

        if ($includeCached) {
            $payload['cached'] = (bool) ($result['cached'] ?? false);
        }

        return response()->json($payload);
    }

    private function guardAiEndpoint(
        Request $request,
        BotDefenseService $botDefense,
        string $actorKey,
        string $cooldownMessage,
        bool $requireConciergeChallenge = false
    ): ?JsonResponse {
        $blocked = $botDefense->guardJsonRequest($request, 'reply', true);

        if ($blocked === null && $requireConciergeChallenge) {
            $challengeHeader = $request->header('X-Bot-Challenge');
            $rawChallenge = is_string($challengeHeader) ? $challengeHeader : null;
            if ($botDefense->failsSignedChallenge($request, $rawChallenge, 'ai-concierge', false)) {
                $botDefense->recordViolation((string) $request->ip());
                app(SecurityBanService::class)->recordMaliciousOffense($request, 'Missing or tampered signed challenge on public AI concierge');
                $blocked = response()->json([
                    'ok' => false,
                    'reply' => 'Please reload the page and use the chat widget from a standard browser session.',
                    'flagged' => true,
                ], 403);
            }
        }

        if ($blocked === null && $botDefense->isAiAbuseCooledDown($actorKey)) {
            $blocked = response()->json([
                'ok' => false,
                'reply' => $cooldownMessage,
                'flagged' => true,
            ], 429);
        }

        return $blocked;
    }
}
