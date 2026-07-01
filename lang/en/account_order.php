<?php

return array (
  'kicker' => 'BiKuBe Order Command Panel',
  'steps' =>
  array (
    'aria' => 'Order lifecycle',
    'created' => 'Created',
    'dispatcher' => 'Dispatcher',
    'courier' => 'Courier',
    'en_route' => 'En route',
    'proof' => 'Proof',
    'completed' => 'Completed',
  ),
  'now' =>
  array (
    'label' => 'Current stage',
    'submitted_title' => 'Waiting for dispatcher',
    'submitted_text' => 'We are looking for an available worker near Narvik. Status changes only from real order events.',
    'accepted_title' => 'Courier assigned',
    'accepted_text' => 'A worker is assigned. The map shows only a real GPS ping when available.',
    'in_progress_title' => 'Order in progress',
    'in_progress_text' => 'The courier is working on the order. Movement and ETA are not fabricated.',
    'completed_title' => 'Order completed',
    'completed_text' => 'The work is closed. Proof and confirmation are shown below when available.',
    'cancelled_title' => 'Order cancelled',
    'cancelled_text' => 'Active execution has stopped.',
    'default_title' => 'Status updating',
    'default_text' => 'BiKuBe shows only real order states.',
  ),
  'map' =>
  array (
    'label' => 'Live order map',
    'checking_gps' => 'Checking real GPS from the assigned courier...',
    'waiting_dispatcher' => 'Waiting for dispatcher — map shows the Narvik service area without a fake courier marker.',
    'awaiting_real_ping' => 'Waiting for a real GPS ping...',
    'dispatcher_estimate' => 'Average assignment time: 2–5 min',
    'no_fake_marker' => 'No real GPS ping — no fake marker is drawn.',
    'city_anchor' => 'Narvik service area. This is not the courier position.',
    'courier_popup' => 'BiKuBe courier — real GPS ping. No fake ETA, route or movement.',
    'updated_now' => '📍 Updated just now',
    'updated_seconds' => '📍 Updated :seconds seconds ago',
    'updated_minutes' => '📍 Updated :minutes min ago',
    'stale' => '⚠ Last location is stale — showing only the last real ping',
  ),
  'metrics' =>
  array (
    'aria' => 'Order summary',
    'payment' => 'Payment',
    'courier' => 'Courier',
    'tracking' => 'Tracking',
    'proof' => 'Proof',
    'confirmation' => 'Confirmation',
    'payment_reserved' => 'Reserved · manual capture',
    'pending' => 'pending',
  ),
  'next' =>
  array (
    'title' => 'Next action',
    'active' => 'Follow the order status in real time. We will notify you when a courier is assigned.',
    'closed' => 'Live tracking is closed; support is available if there is a problem.',
    'proof_review' => 'Review the proof and confirm delivery or open a dispute.',
    'support' => 'Support',
  ),
);
