<?php

// Service-specific required-proof rules for OrderCompletionProof photo evidence.
// 'text' is the existing customer-facing final completion proof and is never
// listed here - these are the supplementary, admin-reviewed evidence types.
return [
    'photo_types' => [
        'photo_pickup',
        'photo_receipt',
        'photo_substitution',
        'photo_delivery',
        'photo_damage',
        'photo_dispute',
    ],

    // Keyed by service_scenario_key prefix, checked with str_starts_with().
    // The first matching prefix wins; unmatched scenarios fall back to
    // 'default_required_types' below.
    'required_types' => [
        'delivery.groceries' => ['photo_pickup', 'photo_delivery'],
        'delivery.bulky' => ['photo_pickup', 'photo_delivery'],
        'delivery.parcel' => ['photo_delivery'],
    ],

    'default_required_types' => ['photo_delivery'],
];
