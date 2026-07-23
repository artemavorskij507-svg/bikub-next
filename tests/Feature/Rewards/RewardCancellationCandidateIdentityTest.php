<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\OrderEvent;
use App\Services\Rewards\RewardCancellationCandidateIdentity;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RewardCancellationCandidateIdentityTest extends TestCase
{
    #[Test]
    public function persisted_order_cancelled_event_has_deterministic_identity(): void
    {
        $event = new OrderEvent(['event_type' => 'order.cancelled']);
        $event->id = 77;
        $event->exists = true;

        $this->assertSame(
            'full-cancellation:order-event:77',
            RewardCancellationCandidateIdentity::fromOrderEvent($event),
        );
    }

    #[Test]
    public function non_cancellation_or_unpersisted_event_is_rejected(): void
    {
        foreach ([
            tap(new OrderEvent(['event_type' => 'order.completed']), fn (OrderEvent $event) => $event->id = 78),
            new OrderEvent(['event_type' => 'order.cancelled']),
        ] as $event) {
            try {
                RewardCancellationCandidateIdentity::fromOrderEvent($event);
                $this->fail('Expected a fail-closed cancellation identity rejection.');
            } catch (\DomainException $exception) {
                $this->assertSame('trusted_cancellation_event_missing', $exception->getMessage());
            }
        }
    }
}
