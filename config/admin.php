<?php

declare(strict_types=1);

$rawPath = trim((string) env('ADMIN_PANEL_PATH', ''), "/ \t\n\r\0\x0B");
$normalized = strtolower($rawPath);

// Reject predictable or reserved route prefixes so the admin console can never be mounted on /admin.
$forbidden = [
    'admin',
    'administrator',
    'wp-admin',
    'login',
    'register',
    'dashboard',
    'demo',
    'api',
    'settings',
    'subscriptions',
    'categories',
    'expenditure',
    'analytics',
    'calendar',
];

$isValidSlug = $rawPath !== ''
    && ! in_array($normalized, $forbidden, true)
    && preg_match('/^[A-Za-z0-9][A-Za-z0-9\-_]{5,63}$/', $rawPath) === 1;

return [
    /*
    |--------------------------------------------------------------------------
    | Stealth Admin Console URL Prefix
    |--------------------------------------------------------------------------
    |
    | Must be configured privately in the server .env file (ADMIN_PANEL_PATH)
    | as a random, unguessable slug (6-64 alphanumeric/hyphen/underscore chars).
    | When unset or set to a predictable word like "admin", the web console
    | remains completely unmounted (404 everywhere).
    |
    */
    'path' => $isValidSlug ? $rawPath : '',
];
