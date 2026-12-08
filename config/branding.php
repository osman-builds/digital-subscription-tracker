<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | White-Label Branding Configuration
    |--------------------------------------------------------------------------
    |
    | Centralizes brand identity fields so commercial licensees or buyers can
    | rebrand the platform via environment variables without editing Blade views.
    |
    */
    'name' => env('BRAND_NAME', env('APP_NAME', 'SubShield')),
    'domain' => env('BRAND_DOMAIN', 'mysubshield.me'),
    'support_email' => env('BRAND_SUPPORT_EMAIL', 'support@mysubshield.me'),
    'tagline' => env('BRAND_TAGLINE', 'Privacy-first digital subscription tracker & financial intelligence.'),
    'version' => env('BRAND_VERSION', '1.0.0'),
];
