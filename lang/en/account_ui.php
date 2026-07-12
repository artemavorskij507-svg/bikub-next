<?php

return [
    'common' => ['account' => 'Account'],
    'dashboard' => [
        'tracking_title' => 'Tracking status',
        'tracking_text' => 'The worker location appears on the order only after a real assignment and a recent device signal.',
        'promise_title' => 'Your BiKuBe account',
    ],
    'orders' => [
        'quote_ready' => 'Quote ready: :amount :currency · payment has not been reserved',
        'quote_accepted' => 'Quote accepted · payment reservation has not started',
        'quote_declined' => 'Quote declined · no funds were reserved',
    ],
    'support' => [
        'eyebrow' => 'Customer help', 'title' => 'Support', 'subtitle' => 'Help with orders, payments and account access', 'new' => 'New request', 'summary' => 'Support overview',
        'active' => 'Active', 'finished' => 'Finished', 'safe_next' => 'If this concerns an order, open the order and contact support from its details.', 'open_orders' => 'Open orders', 'updated' => 'Updated',
        'empty_title' => 'No support requests yet', 'empty_text' => 'Create a request when you need help with an order, payment or account access.', 'first' => 'Create request',
        'status' => ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'],
    ],
];
