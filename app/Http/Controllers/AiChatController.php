<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\User;
use App\Services\AiChatService;
use App\Services\BotDefenseService;
use App\Services\FinancialIntelligenceService;
use App\Services\SandboxSubscriptionStore;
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
        $actorKey = 'concierge:'.(string) $request->ip();
        $blocked = $this->guardAiEndpoint(
            $request,
            $botDefense,
            $actorKey,
            'AI assistant temporarily paused due to repeated policy violations. Please try again later.'
        );

        if ($blocked !== null) {
            return $blocked;
        }

        $validated = $request->validate([
            'query' => ['required', 'string', 'max:250'],
        ]);

        $result = $aiChatService->askConcierge($validated['query']);

        if ($result['flagged']) {
            $botDefense->recordAiAbuseStrike($actorKey);
        }

        return response()->json([
            'ok' => true,
            'reply' => $result['reply'],
            'cached' => $result['cached'],
            'flagged' => $result['flagged'],
        ]);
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
        $ip = (string) $request->ip();
        $actorKey = $user->isSandbox()
            ? 'copilot:sandbox:'.$ip
            : 'copilot:user:'.$userId.'|'.$ip;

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

        if ($result['flagged']) {
            $botDefense->recordAiAbuseStrike($actorKey);
        }

        return response()->json([
            'ok' => true,
            'reply' => $result['reply'],
            'flagged' => $result['flagged'],
        ]);
    }

    private function guardAiEndpoint(
        Request $request,
        BotDefenseService $botDefense,
        string $actorKey,
        string $cooldownMessage
    ): ?JsonResponse {
        $blocked = $botDefense->guardJsonRequest($request, 'reply', true);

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
