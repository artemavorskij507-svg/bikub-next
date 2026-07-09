<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use Illuminate\Support\Facades\Cookie;

/**
 * BiKuBe cookie consent service.
 *
 * Stores the visitor's privacy choice in a SINGLE first-party cookie
 * (bikube_cookie_consent). It contains NO personal data, NO user id,
 * NO order id. It only records which categories are allowed.
 *
 * This consent cookie is purely a memory of the privacy choice. It does
 * NOT enable any tracking by itself. Future analytics/marketing scripts
 * MUST check CookieConsentService::allows('analytics'|'marketing') before
 * loading. Today those categories are empty, so nothing is loaded.
 */
final class CookieConsentService
{
    public const COOKIE_NAME = 'bikube_cookie_consent';

    public const VERSION = 1;

    private const CATEGORIES = ['necessary', 'functional', 'analytics', 'marketing'];

    /**
     * Read and decode the stored consent, or return null when absent/expired.
     *
     * @return array{version:int,necessary:bool,functional:bool,analytics:bool,marketing:bool,ts:int}|null
     */
    public function getConsent(): ?array
    {
        $raw = request()->cookie(self::COOKIE_NAME);
        if (! is_string($raw) || $raw === '') {
            // Fallback: some SAPIs (e.g. built-in PHP server under certain
            // curl harnesses) do not populate $_COOKIE. Parse HTTP_COOKIE raw.
            $raw = self::rawCookieFromServer(self::COOKIE_NAME);
        }
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        // Browser may send the value URL-encoded (e.g. JS used encodeURIComponent).
        // Decode before parsing JSON so stored consent is read correctly.
        $decoded = urldecode($raw);
        $data = json_decode($decoded, true);
        if (! is_array($data) || ! isset($data['version'])) {
            return null;
        }

        // Re-prompt when registry version changed.
        if ((int) ($data['version'] ?? 0) !== self::VERSION) {
            return null;
        }

        return [
            'version' => self::VERSION,
            'necessary' => true, // always
            'functional' => (bool) ($data['functional'] ?? false),
            'analytics' => (bool) ($data['analytics'] ?? false),
            'marketing' => (bool) ($data['marketing'] ?? false),
            'ts' => (int) ($data['ts'] ?? time()),
        ];
    }

    /**
     * Read a cookie value directly from the raw HTTP_COOKIE server header.
     * Used as a fallback when the SAPI does not populate $_COOKIE.
     */
    private static function rawCookieFromServer(string $name): ?string
    {
        $header = $_SERVER['HTTP_COOKIE'] ?? '';
        if ($header === '') {
            return null;
        }
        foreach (explode(';', $header) as $pair) {
            $pair = trim($pair);
            if ($pair === '') {
                continue;
            }
            $eq = strpos($pair, '=');
            if ($eq === false) {
                continue;
            }
            if (urldecode(substr($pair, 0, $eq)) === $name) {
                return urldecode(substr($pair, $eq + 1));
            }
        }
        return null;
    }

    /**
     * True when the user has already recorded a consent choice.
     */
    public function hasConsent(): bool
    {
        return $this->getConsent() !== null;
    }

    /**
     * Build the consent payload (minimal, no PII).
     */
    public function buildConsent(bool $functional, bool $analytics, bool $marketing): array
    {
        return [
            'version' => self::VERSION,
            'necessary' => true,
            'functional' => $functional,
            'analytics' => $analytics,
            'marketing' => $marketing,
            'ts' => time(),
        ];
    }

    /**
     * Return the queued cookie that stores consent. Safe: first-party,
     * Secure in production, SameSite=Lax, path=/, no PII.
     */
    public function makeConsentCookie(array $consent): \Symfony\Component\HttpFoundation\Cookie
    {
        $lifetime = (int) (config('bikube_cookies.consent_cookie_lifetime', 60 * 24 * 180));

        return Cookie::make(
            self::COOKIE_NAME,
            json_encode($consent),
            $lifetime,
            '/',
            config('session.domain'),       // null -> current host
            (bool) config('session.secure', true),
            true,                           // httpOnly: JS never reads consent
            false,
            \Symfony\Component\HttpFoundation\Cookie::SAMESITE_LAX
        );
    }

    /**
     * Does consent allow a given non-necessary category?
     * Necessary is always allowed. Unknown categories default to false.
     */
    public function allows(string $category): bool
    {
        if ($category === 'necessary') {
            return true;
        }
        if (! in_array($category, self::CATEGORIES, true)) {
            return false;
        }

        $consent = $this->getConsent();
        if ($consent === null) {
            return false; // no consent recorded = no optional category allowed
        }

        return (bool) ($consent[$category] ?? false);
    }

    /**
     * Convenience static accessor for blade/service use:
     *   app(CookieConsentService::class)->allows('analytics')
     */
    public static function allowed(string $category): bool
    {
        return app(self::class)->allows($category);
    }
}
