<?php

declare(strict_types=1);

/*
 * BiKuBe Rewards module feature flags.
 *
 * All rewards features are DISABLED by default. They are prepared behind
 * feature flags so the code can ship without mutating the database or
 * enabling any loyalty benefit until the owner approves the migration (R1B).
 *
 * IMPORTANT (no-fake): rewards are loyalty benefits only. They are NEVER
 * a payment, NEVER transferable, and NEVER mixed with worker rewards.
 */

return [
    // Master switches per sub-module
    'referrals_enabled' => true,
    'wallet_enabled' => false,
    'coupon_qr_enabled' => true,
    'bonus_enabled' => true,
    'loyalty_enabled' => true,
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
    'no_fake_disclaimer' => 'Referral rewards are BiKuBe loyalty benefits, not a payment, and may require admin review.',
    'loyalty_disclaimer' => 'BiKuBe loyalty points are not money and not a payment. They are not transferable and can only be used according to BiKuBe terms.',
    'coupon_disclaimer' => 'BiKuBe coupons can only be used at the store shown on the coupon and are subject to the displayed terms.',
];
