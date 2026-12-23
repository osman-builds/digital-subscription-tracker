<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Free ExchangeRate-API (https://www.exchangerate-api.com — free tier: 1500 req/month)
    'exchangerate' => [
        'key' => env('EXCHANGERATE_API_KEY', ''),
        'base_url' => 'https://v6.exchangerate-api.com/v6',
    ],

    // Optional Cloudflare Turnstile CAPTCHA (enforced only when both keys are non-empty)
    'turnstile' => [
        'site_key' => trim((string) env('TURNSTILE_SITE_KEY', '')),
        'secret_key' => trim((string) env('TURNSTILE_SECRET_KEY', '')),
        'hostnames' => array_values(array_filter(array_map('trim', explode(',', (string) env('TURNSTILE_HOSTNAMES', ''))))),
    ],

    // Signed proof-of-render challenge & AI Concierge global quota guardrails
    'bot_defense' => [
        'require_challenge' => env('BOT_DEFENSE_REQUIRE_CHALLENGE', env('APP_ENV', 'production') !== 'testing'),
        'min_dwell_ms' => (int) env('BOT_DEFENSE_MIN_DWELL_MS', env('APP_ENV', 'production') === 'production' ? 600 : 0),
        'concierge_global_hourly_cap' => (int) env('AI_CONCIERGE_GLOBAL_HOURLY_CAP', 150),
        'concierge_cache_writes_hourly_cap' => (int) env('AI_CONCIERGE_CACHE_WRITES_HOURLY_CAP', 200),
    ],

    // Cloudflare Workers AI (Primary High-Accuracy Vision + Edge PDF-to-Markdown + Chat — 10,000 free Neurons/day)
    'cloudflare_ai' => [
        'account_id' => trim((string) env('CLOUDFLARE_ACCOUNT_ID', '')),
        'api_token' => trim((string) env('CLOUDFLARE_AI_API_TOKEN', '')),
        'chat_model' => env('CLOUDFLARE_AI_CHAT_MODEL', '@cf/meta/llama-4-scout-17b-16e-instruct'),
        'chat_fallback_model' => env('CLOUDFLARE_AI_CHAT_FALLBACK_MODEL', '@cf/google/gemma-4-26b-a4b-it'),
        'vision_model' => env('CLOUDFLARE_AI_VISION_MODEL', '@cf/meta/llama-4-scout-17b-16e-instruct'),
        'vision_fallback_model' => env('CLOUDFLARE_AI_VISION_FALLBACK_MODEL', '@cf/google/gemma-4-26b-a4b-it'),
        'base_url' => rtrim((string) env('CLOUDFLARE_AI_BASE_URL', 'https://api.cloudflare.com/client/v4/accounts'), '/'),
        'timeout' => (int) env('CLOUDFLARE_AI_TIMEOUT', 30),
    ],

    // Groq Cloud AI (OpenAI-compatible fast inference — automatic fallback when Cloudflare AI is primary)
    'groq' => [
        'key' => env('GROQ_API_KEY', ''),
        'chat_model' => env('GROQ_CHAT_MODEL', 'openai/gpt-oss-20b'),
        'chat_fallback_model' => env('GROQ_CHAT_FALLBACK_MODEL', 'openai/gpt-oss-120b'),
        'vision_model' => env('GROQ_VISION_MODEL', 'qwen/qwen3.8-27b'),
        'vision_fallback_model' => env('GROQ_VISION_FALLBACK_MODEL', ''),
        'base_url' => rtrim((string) env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'), '/'),
        'timeout' => (int) env('GROQ_TIMEOUT', 25),
    ],

    // Optional asymmetric X25519 public key (base64) for offline-only backup decryption via sodium_crypto_box_seal
    'backup' => [
        'public_key' => trim((string) env('BACKUP_PUBLIC_KEY', '')),
    ],

];
