<?php

namespace App\Support;

/**
 * Validates hostname syntax label-by-label so callers avoid one oversized regular expression.
 */
class HostnameSyntax
{
    private const LABEL_PATTERN = '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/';

    private const TLD_PATTERN = '/^(?:[a-z]{2,}|xn--[a-z0-9-]{2,})$/';

    /**
     * Determine whether a lowercase host is a syntactically valid multi-label domain with an alphabetic TLD.
     */
    public static function isValid(string $host): bool
    {
        $labels = explode('.', $host);
        $topLevelDomain = (string) array_pop($labels);
        $isValid = $labels !== [] && preg_match(self::TLD_PATTERN, $topLevelDomain) === 1;

        foreach ($labels as $label) {
            $isValid = $isValid && preg_match(self::LABEL_PATTERN, $label) === 1;
        }

        return $isValid;
    }
}
