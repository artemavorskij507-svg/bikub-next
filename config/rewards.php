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
 * a payment, NEVER transferable, and NEVER mixed with worker rewards.
 */

return [
    // Master switches per sub-module
    'referrals_enabled' => true,
    'wallet_enabled' => false,
    'coupon_qr_enabled' => true,
    'bonus_enabled' => false,
    'loyalty_enabled' => false,
    'store_catalog_enabled' => false,

    // R3F-B: automatic loyalty point trigger flags (all disabled by default).
    // No trigger runs until auto_triggers_enabled AND the specific flag are true.
    'auto_triggers_enabled' => false,
    'referral_points_enabled' => false,
    'coupon_points_enabled' => false,
    'order_points_enabled' => false,

    // Referral code generation
    'referral_code_prefix' => 'BIK-',
    'referral_code_length' => 8,

    // No-fake disclaimers shown on every rewards surface
    'no_fake_disclaimer' => 'Referral rewards are pilot benefits, not a payment, and may require admin review.',
    'loyalty_disclaimer' => 'Loyalty points are pilot benefits, not a payment and not transferable. They may be changed or revoked during the pilot according to the terms.',
];
