<?php

namespace App\Services\Messaging;

use App\Models\User;
use App\Notifications\CustomerTransactionalNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class CustomerTransactionalMessaging
{
    public function dispatch(User $user, string $event, array $context = [], bool $essential = false, bool $smsEligible = false, ?string $idempotencyKey = null): void
    {
        $key = 'transactional-message:'.($idempotencyKey ?: hash('sha256', $user->id.'|'.$event.'|'.json_encode($context)));
        $send = function () use ($user, $event, $context, $essential, $smsEligible, $idempotencyKey, $key): void {
            if (! Cache::add($key, true, now()->addDays(7))) {
                return;
            }
            $user->notify(new CustomerTransactionalNotification($event, $context, $essential, $smsEligible, $idempotencyKey));
        };
        DB::afterCommit($send);
    }
}
