@props([
    'mode' => 'concierge', // 'concierge' or 'copilot'
])

@php
    $isCopilot = $mode === 'copilot';
    $endpoint = $isCopilot ? route('ai.copilot') : route('ai.concierge');
    $title = $isCopilot ? 'SubShield Copilot' : 'SubShield AI Concierge';
    $subtitle = $isCopilot ? 'Your personal subscription advisor' : 'Instant product & security answers';
    $welcome = $isCopilot
        ? "Hello " . (auth()->user()->name ?? 'there') . "! 👋 I'm your SubShield Copilot. Ask me about your spending, upcoming renewals, or how to improve your Optimization Score!"
        : "Hi there! 👋 I'm the SubShield AI Concierge. Ask me anything about SubShield's features, our AI receipt image scanner, or how to try the 10-minute demo!";
    $chips = $isCopilot ? [
        ['label' => '📊 Spend summary', 'q' => 'Give me a quick summary of my monthly and yearly spend.'],
        ['label' => '🔔 Renewals in 7 days', 'q' => 'Which subscriptions are renewing in the next 7 days?'],
        ['label' => '📈 Price creep?', 'q' => 'Do I have any detected price increases or stealth creep?'],
        ['label' => '💡 Improve score', 'q' => 'How can I improve my Optimization Health Score?'],
    ] : [
        ['label' => '🛡️ Is my data safe?', 'q' => 'How does SubShield keep my subscription data private?'],
        ['label' => '📸 How does AI scan work?', 'q' => 'How does the AI receipt image scanner work?'],
        ['label' => '⚡ 10-Min Demo?', 'q' => 'How does the 10-minute temporary demo sandbox work?'],
        ['label' => '🌍 Supported currencies?', 'q' => 'Which foreign currencies and exchange rates are supported?'],
    ];
    $conciergeChallenge = ! $isCopilot ? \App\Support\BotChallengeToken::issue(request(), 'ai-concierge') : '';
@endphp

<div id="subshieldAiWidget" class="ss-ai-root ss-ai-mode-{{ $mode }}" data-endpoint="{{ $endpoint }}" data-mode="{{ $mode }}" data-csrf="{{ csrf_token() }}" data-bot-challenge="{{ $conciergeChallenge }}">
    {{-- Floating Action Bubble --}}
    <button type="button" id="ssAiToggleBtn" class="ss-ai-bubble-btn" aria-label="Open SubShield AI Chat" aria-expanded="false" aria-controls="ssAiWindow" title="{{ $title }}">
        <div class="ss-ai-bubble-pulse"></div>
        <div class="ss-ai-bubble-inner">
            <i class="bi bi-stars ss-ai-bubble-icon" id="ssAiBubbleIcon"></i>
            <span class="ss-ai-bubble-dot" id="ssAiBubbleDot"></span>
        </div>
    </button>

    {{-- Chat Window Pane --}}
    <dialog id="ssAiWindow" class="ss-ai-window" style="display: none;" aria-label="{{ $title }}">
        {{-- Header --}}
        <div class="ss-ai-header">
            <div class="flex items-center gap-2">
                <div class="ss-ai-avatar">
                    <img src="/favicon.svg?v=2" width="22" height="22" alt="SubShield AI">
                    <span class="ss-ai-status-dot"></span>
                </div>
                <div>
                    <div class="ss-ai-header-title">{{ $title }}</div>
                    <div class="ss-ai-header-sub">{{ $subtitle }}</div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" class="ss-ai-header-btn" id="ssAiResetBtn" title="Reset Conversation" aria-label="Reset chat">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <button type="button" class="ss-ai-header-btn" id="ssAiCloseBtn" title="Close Chat" aria-label="Close chat">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        {{-- Messages Container --}}
        <div class="ss-ai-body" id="ssAiMessages" role="log" aria-live="polite">
            <div class="ss-ai-msg ss-ai-msg-ai">
                <div class="ss-ai-bubble-ai">
                    {!! nl2br(e($welcome)) !!}
                </div>
            </div>

            {{-- Quick Suggestion Chips --}}
            <div class="ss-ai-chips-wrap" id="ssAiChips">
                <div class="ss-ai-chips-label">Suggested questions:</div>
                <div class="ss-ai-chips-list">
                    @foreach($chips as $chip)
                        <button type="button" class="ss-ai-chip-btn" data-query="{{ $chip['q'] }}">
                            {{ $chip['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Typing Indicator --}}
        <div class="ss-ai-typing" id="ssAiTyping" style="display: none;">
            <div class="ss-ai-typing-avatar">
                <img src="/favicon.svg?v=2" width="16" height="16" alt="AI">
            </div>
            <div class="ss-ai-typing-dots">
                <span></span><span></span><span></span>
            </div>
            <span class="ss-ai-typing-text">Thinking...</span>
        </div>

        {{-- Input Footer --}}
        <div class="ss-ai-footer">
            <form id="ssAiForm" class="ss-ai-input-form">
                <div class="ss-ai-input-wrap">
                    <label for="ssAiInput" class="sr-only">Ask SubShield AI</label>
                    <input type="text" id="ssAiInput" class="ss-ai-input" placeholder="Ask about subscriptions or privacy..." maxlength="250" autocomplete="off" aria-label="Ask SubShield AI">
                    <button type="submit" id="ssAiSendBtn" class="ss-ai-send-btn" aria-label="Send message" disabled>
                        <i class="bi bi-arrow-up-circle-fill"></i>
                    </button>
                </div>
                <div class="mt-1 flex items-center justify-between px-1">
                    <span class="ss-ai-disclaimer"><i class="bi bi-shield-check mr-1 text-emerald-400"></i>Privacy-guaranteed &bull; Zero bank scraping</span>
                    <span class="ss-ai-char-counter" id="ssAiCounter">0/250</span>
                </div>
            </form>
        </div>
    </dialog>
</div>
