<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\OrderEvent;

final class RewardCancellationCandidateIdentity
{
    public static function fromOrderEvent(OrderEvent $event): string
    {
        if (! $event->exists || $event->getKey() === null || $event->event_type !== 'order.cancelled') {
            throw new \DomainException('trusted_cancellation_event_missing');
        }

        return 'full-cancellation:order-event:'.$event->getKey();
    }
}
