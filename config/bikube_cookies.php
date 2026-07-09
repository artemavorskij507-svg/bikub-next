<?php

declare(strict_types=1);

/*
 * BiKuBe cookie registry.
 *
 * No-fake / privacy-first: BiKuBe currently sets ONLY strictly necessary
 * cookies (bikube-session, XSRF-TOKEN, optional remember_web_*).
 * Analytics / marketing categories are declared EMPTY and DISABLED by
 * default so future scripts can be gated behind real consent.
 *
 * See audit node platform-cookie-audit (AUDIT_ONLY_DONE).
 */

return [

    /*
     * Consent cookie name. First-party only, no PII.
     */
    'consent_cookie_name' => 'bikube_cookie_consent',

    /*
     * Consent cookie lifetime in minutes (180 days).
     */
    'consent_cookie_lifetime' => 60 * 24 * 180,

    /*
     * Current registry version. Bump when categories/cookies change so
     * stored consent is re-prompted.
     */
    'version' => 1,

    'categories' => [

        'necessary' => [
            'label' => 'Necessary',
            'label_no' => 'Nødvendige',
            'always_on' => true,
            'consent_required' => false,
            'description' => 'Required for the site to work: login, security, CSRF protection and remembering your session.',
            'description_no' => 'Påkrevd for at siden skal fungere: innlogging, sikkerhet, CSRF-beskyttelse og lagring av økten din.',
            'cookies' => [
                [
                    'name' => 'bikube-session',
                    'provider' => 'bikube.cloud',
                    'first_party' => true,
                    'purpose' => 'Encrypted session identifier (auth/state).',
                    'retention' => '2 hours (session lifetime).',
                    'consent_required' => false,
                ],
                [
                    'name' => 'XSRF-TOKEN',
                    'provider' => 'bikube.cloud',
                    'first_party' => true,
                    'purpose' => 'Cross-site request forgery protection for forms/ajax.',
                    'retention' => '2 hours (session lifetime).',
                    'consent_required' => false,
                ],
                [
                    'name' => 'remember_web_*',
                    'provider' => 'bikube.cloud',
                    'first_party' => true,
                    'purpose' => 'Persistent login only if you choose "Keep me signed in".',
                    'retention' => 'Until logout or expiry.',
                    'consent_required' => false,
                ],
            ],
        ],

        'functional' => [
            'label' => 'Functional',
            'label_no' => 'Funksjonelle',
            'always_on' => false,
            'consent_required' => true,
            'description' => 'Improves your experience (UI preferences). Currently only first-party local UI preferences; no tracking.',
            'description_no' => 'Forbedrer opplevelsen (grensesnittvalg). Foreløpig kun lokale førsteparts preferanser; ingen sporing.',
            'cookies' => [],
        ],

        'analytics' => [
            'label' => 'Analytics',
            'label_no' => 'Analyse',
            'always_on' => false,
            'consent_required' => true,
            'description' => 'Currently EMPTY. No analytics scripts are loaded. Reserved for future opt-in analytics.',
            'description_no' => 'Foreløpig TOM. Ingen analyseskript lastes. Reservert for fremtidig analyse med samtykke.',
            'cookies' => [],
        ],

        'marketing' => [
            'label' => 'Marketing',
            'label_no' => 'Markedsføring',
            'always_on' => false,
            'consent_required' => true,
            'description' => 'Currently EMPTY. No marketing pixels are loaded. Reserved for future opt-in marketing.',
            'description_no' => 'Foreløpig TOM. Ingen markedsføringspixels lastes. Reservert for fremtidig markedsføring med samtykke.',
            'cookies' => [],
        ],

    ],

];
