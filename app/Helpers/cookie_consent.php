<?php

declare(strict_types=1);

/*
 * Global privacy helpers for BiKuBe cookie consent.
 *
 * These only READ the stored consent. They never add tracking.
 * Future analytics/marketing scripts MUST be wrapped behind
 * cookieConsentAllows('analytics') / cookieConsentAllows('marketing').
 *
 * Today those categories are empty in config/bikube_cookies.php, so the
 * helpers return false and nothing is loaded.
 */

use App\Services\Privacy\CookieConsentService;

if (! function_exists('cookieConsentAllows')) {
    /**
     * Returns true only when the visitor has given consent for the category.
     * 'necessary' is always true. Unknown categories return false.
     */
    function cookieConsentAllows(string $category): bool
    {
        return app(CookieConsentService::class)->allows($category);
    }
}

if (! function_exists('hasCookieConsent')) {
    /**
     * True when the visitor has already recorded a consent choice.
     */
    function hasCookieConsent(): bool
    {
        return app(CookieConsentService::class)->hasConsent();
    }
}
