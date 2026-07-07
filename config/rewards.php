<?php

declare(strict_types=1);

/*
 * BiKuBe Rewards module feature flags.
 *
 * All rewards features are DISABLED by default. They are prepared behind
 * feature flags so the code can ship without mutating the database or
 * enabling any pilot benefit until the owner approves the migration (R1B).
 *
 * IMPORTANT (no-fake): rewards are loyalty benefits only. They are NEVER
 * cash, NEVER a NOK balance, NEVER withdrawable, and NEVER a payout.
 */

return [
    // Master switches per sub-module
    'referrals_enabled' => false,
    'wallet_enabled' => false,
    'coupon_qr_enabled' => false,
    'bonus_enabled' => false,
    'store_catalog_enabled' => false,

    // Referral code generation
    'referral_code_prefix' => 'BIK-',
    'referral_code_length' => 8,

    // No-fake disclaimer shown on every rewards surface
    'no_fake_disclaimer' => 'Referral rewards are pilot benefits, not cash, not payout, and may require admin review.',
];
