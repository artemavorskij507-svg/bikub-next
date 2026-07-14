<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Auth\Notifications\VerifyEmail;

final class CustomerVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;
    public array $backoff = [30, 120, 600];

    public function __construct()
    {
        $this->afterCommit();
        $this->onQueue('notifications');
    }
}
