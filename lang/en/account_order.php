<?php

return [
    'kicker' => 'BiKuBe order centre',
    'steps' => [
        'aria' => 'Order lifecycle', 'created' => 'Created', 'dispatcher' => 'Review',
        'courier' => 'Assignment', 'en_route' => 'In progress', 'proof' => 'Proof', 'completed' => 'Completed',
        'state_done' => 'Completed', 'state_current' => 'Current step', 'state_pending' => 'Pending',
    ],
    'now' => [
        'label' => 'What is happening now',
        'submitted_title' => 'Order awaiting review', 'submitted_text' => 'BiKuBe is reviewing the request. A worker is not assigned yet.',
        'accepted_title' => 'Order accepted for handling', 'accepted_text' => 'Check assignment status below. A map appears only with an active assignment and real GPS data.',
        'in_progress_title' => 'Order in progress', 'in_progress_text' => 'Work has started. BiKuBe does not invent a route or arrival time.',
        'completed_title' => 'Operational work completed', 'completed_text' => 'Review the completion proof and separately confirm the result or open a dispute.',
        'cancelled_title' => 'Order cancelled', 'cancelled_text' => 'Active work has stopped. Check the reason and payment consequence in the order or Support.',
        'default_title' => 'Status is being updated', 'default_text' => 'BiKuBe shows only verified order states.',
    ],
    'map' => [
        'label' => 'Order tracking status', 'checking_gps' => 'Checking real GPS data from the assigned worker…',
        'awaiting_real_ping' => 'Waiting for a real GPS signal.', 'no_estimate' => 'The exact assignment and arrival time is not known yet.',
        'inactive' => 'Tracking is not active', 'not_live' => 'NOT LIVE', 'real_gps' => '● REAL GPS', 'gps_check' => 'GPS CHECK',
        'no_fake_marker' => 'No real GPS data — no marker is shown.',
        'city_anchor' => 'Narvik municipality reference area. This is not the worker position.',
        'courier_popup' => 'Latest real position from the assigned worker.',
        'updated_now' => '📍 Updated just now', 'updated_seconds' => '📍 Updated :seconds seconds ago',
        'updated_minutes' => '📍 Updated :minutes minutes ago', 'stale' => '⚠ Position is stale — only the last real signal is shown',
    ],
    'metrics' => [
        'aria' => 'Order summary', 'payment' => 'Payment', 'courier' => 'Worker', 'tracking' => 'Tracking',
        'proof' => 'Completion proof', 'confirmation' => 'Customer decision', 'payment_reserved' => 'Funds reserved, not captured', 'pending' => 'Pending',
    ],
    'next' => [
        'title' => 'Next safe action', 'active' => 'Follow the verified status. Open Support from this order if the information does not change.',
        'closed' => 'Tracking is closed. Open Support if the result or money status is unclear.',
        'proof_review' => 'Review the result and completion proof: accept it or open a dispute.', 'support' => 'Open Support',
    ],
    'cancellation' => ['title'=>'Cancellation and money consequence','reason'=>'Cancellation reason','reason_missing'=>'Reason not recorded','cancelled_at'=>'Cancelled at','payment_consequence'=>'Payment consequence','provider_note'=>'Payment status is factual; any provider release or refund requires separate confirmation.'],
    'support_resolution' => ['title'=>'Support resolution','summary'=>'Resolution summary','missing'=>'No customer-visible resolution summary was recorded.'],
];
