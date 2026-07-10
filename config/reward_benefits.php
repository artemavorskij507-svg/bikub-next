<?php

declare(strict_types=1);

return [
    'activation_enabled' => false,
    'referral' => [
        'key' => 'referral_first_order_3pct',
        'percentage_bps' => 300,
        'cap_ore' => 3000,
        'expires_days' => 30,
        'referrer_points' => 500,
    ],
    'catalog' => [
        'service_boost_5' => ['name' => '5% BiKuBe Service Boost', 'points_cost' => 500, 'kind' => 'percentage', 'percentage_bps' => 500, 'cap_ore' => 5000],
        'service_boost_10' => ['name' => '10% BiKuBe Service Boost', 'points_cost' => 900, 'kind' => 'percentage', 'percentage_bps' => 1000, 'cap_ore' => 8000],
        'standard_delivery' => ['name' => 'Standard Delivery Benefit', 'points_cost' => 1500, 'kind' => 'fixed', 'amount_ore' => 9900, 'cap_ore' => 9900],
    ],
];
