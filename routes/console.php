<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('security:expire-reviewer-access')->daily()->withoutOverlapping();
Schedule::command('security:reviewer-access-expiring-soon --days=7')->daily()->withoutOverlapping();
Schedule::command('security:governance-escalate-overdue --notify')->daily()->withoutOverlapping();
Schedule::command('security:governance-sla-check --only-critical')->daily()->withoutOverlapping();
Schedule::command('rewards:dispatch-due-lifecycle --limit=500')
    ->everyMinute()
    ->onOneServer()
    ->withoutOverlapping(5);
Schedule::command('rewards:reconcile-missing-completed-order-grants --limit=500')
    ->hourly()
    ->onOneServer()
    ->withoutOverlapping(10);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
