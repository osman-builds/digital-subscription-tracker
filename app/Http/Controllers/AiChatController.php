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
        $ip = (string) $request->ip();

        if ($botDefense->isIpJailed($ip)) {
            return response()->json([
                'ok' => false,
                'reply' => 'Access temporarily restricted due to suspicious automated activity.',
            ], 429);
        }

        if ($botDefense->isSuspiciousScript($request)) {
            $botDefense->recordViolation($ip);

            return response()->json([
                'ok' => false,
                'reply' => 'Automated script traffic is not permitted on this endpoint.',
            ], 403);
        }

        $actorKey = 'concierge:'.$ip;
        if ($botDefense->isAiAbuseCooledDown($actorKey)) {
            return response()->json([
                'ok' => false,
                'reply' => 'AI assistant temporarily paused due to repeated policy violations. Please try again later.',
                'flagged' => true,
            ], 429);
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
        $ip = (string) $request->ip();

        if ($botDefense->isIpJailed($ip)) {
            return response()->json([
                'ok' => false,
                'reply' => 'Access temporarily restricted due to suspicious automated activity.',
            ], 429);
        }

        if ($botDefense->isSuspiciousScript($request)) {
            $botDefense->recordViolation($ip);

            return response()->json([
                'ok' => false,
                'reply' => 'Automated script traffic is not permitted on this endpoint.',
            ], 403);
        }

        /** @var User $user */
        $user = $request->user();
        $userId = $user->id;
        $actorKey = $user->isSandbox()
            ? 'copilot:sandbox:'.$ip
            : 'copilot:user:'.$userId.'|'.$ip;

        if ($botDefense->isAiAbuseCooledDown($actorKey)) {
            return response()->json([
                'ok' => false,
                'reply' => 'AI Copilot temporarily paused due to repeated policy violations. Please try again later.',
                'flagged' => true,
            ], 429);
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
}
