<?php

namespace App\Filament\Pages;

use App\Settings\OperationsSettings;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class NotificationsControl extends AdminOsModulePage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Notifications Control';

    protected static string|\UnitEnum|null $navigationGroup = 'Operations';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Notifications Control';

    protected string $view = 'filament.pages.notifications-control';

    public function getModuleKey(): string
    {
        return 'operations';
    }

    public function getCanManageProperty(): bool
    {
        return (bool) auth()->user()?->can('admin.notifications.manage');
    }

    public function toggleEmailEnabled(): void
    {
        $this->toggle('email_notifications_enabled');
    }

    public function toggleSmsEnabled(): void
    {
        $this->toggle('sms_notifications_enabled');
    }

    public function togglePushEnabled(): void
    {
        $this->toggle('push_notifications_enabled');
    }

    private function toggle(string $property): void
    {
        abort_unless($this->canManage, 403);

        $settings = app(OperationsSettings::class);
        $settings->{$property} = ! $settings->{$property};
        $settings->save();

        activity()->causedBy(auth()->user())
            ->withProperties(['setting' => $property, 'value' => $settings->{$property}])
            ->event('notifications_control.toggled')
            ->log('Notification channel kill-switch toggled: '.$property);

        Notification::make()
            ->title($property.' is now '.($settings->{$property} ? 'enabled' : 'disabled'))
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(OperationsSettings::class);

        $recentNotifications = DB::table('notifications')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => class_basename($n->type),
                'notifiable_type' => class_basename($n->notifiable_type),
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ])->all();

        $failedJobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit(50)
            ->get()
            ->map(function ($j) {
                $payload = json_decode($j->payload ?? '{}', true);

                return [
                    'id' => $j->id,
                    'queue' => $j->queue,
                    'job_name' => class_basename($payload['displayName'] ?? 'Unknown'),
                    'exception_summary' => str($j->exception ?? '')->limit(160)->toString(),
                    'failed_at' => $j->failed_at,
                ];
            })->all();

        $isNotificationJob = fn (array $j) => str_contains(strtolower($j['job_name']), 'notif');

        return [
            'can_manage' => $this->canManage,
            'kill_switches' => [
                'email' => $settings->email_notifications_enabled,
                'sms' => $settings->sms_notifications_enabled,
                'push' => $settings->push_notifications_enabled,
            ],
            'metrics' => [
                'total_recent' => count($recentNotifications),
                'unread_recent' => count(array_filter($recentNotifications, fn ($n) => $n['read_at'] === null)),
                'failed_jobs_total' => DB::table('failed_jobs')->count(),
                'failed_notification_jobs' => count(array_filter($failedJobs, $isNotificationJob)),
            ],
            'recent_notifications' => $recentNotifications,
            'failed_jobs' => $failedJobs,
        ];
    }
}
