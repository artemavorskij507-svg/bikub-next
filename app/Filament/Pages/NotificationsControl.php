<?php

namespace App\Filament\Pages;

use App\Models\NotificationDeliveryLog;
use App\Services\Notifications\NotificationDeliveryLogService;
use App\Settings\OperationsSettings;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

class NotificationsControl extends AdminOsModulePage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Notifications Control';

    protected static string|\UnitEnum|null $navigationGroup = 'Operations';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Notifications Control';

    protected string $view = 'filament.pages.notifications-control';

    private const TOGGLE_COOLDOWN_SECONDS = 10;

    public string $toggleReason = '';

    public ?int $previewLogId = null;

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

    /**
     * Strict kill-switch protection: gated by permission (abort 403), a
     * mandatory audit reason is required for every toggle, and repeated
     * toggles of the SAME setting are cooled down using the existing
     * activity log itself as the timestamp source (no separate throttle
     * table needed) - this mirrors the timestamp-cooldown convention already
     * used by ManualQuoteService::resendQuoteNotification().
     */
    private function toggle(string $property): void
    {
        abort_unless($this->canManage, 403);

        if (blank($this->toggleReason)) {
            Notification::make()->title('A reason is required to change a notification kill-switch.')->danger()->send();

            return;
        }

        $lastToggle = Activity::where('event', 'notifications_control.toggled')
            ->where('properties->setting', $property)
            ->latest('created_at')
            ->first();
        if ($lastToggle && $lastToggle->created_at->gt(now()->subSeconds(self::TOGGLE_COOLDOWN_SECONDS))) {
            Notification::make()->title('This switch was changed moments ago. Please wait a few seconds before toggling it again.')->danger()->send();

            return;
        }

        $settings = app(OperationsSettings::class);
        $settings->{$property} = ! $settings->{$property};
        $settings->save();

        activity()->causedBy(auth()->user())
            ->withProperties(['setting' => $property, 'value' => $settings->{$property}, 'reason' => $this->toggleReason])
            ->event('notifications_control.toggled')
            ->log('Notification channel kill-switch toggled: '.$property);

        $this->toggleReason = '';

        Notification::make()
            ->title($property.' is now '.($settings->{$property} ? 'enabled' : 'disabled'))
            ->success()
            ->send();
    }

    public function openPreview(int $logId): void
    {
        $this->previewLogId = $logId;
    }

    public function closePreview(): void
    {
        $this->previewLogId = null;
    }

    public function resendLog(int $logId): void
    {
        abort_unless($this->canManage, 403);

        $log = NotificationDeliveryLog::findOrFail($logId);

        try {
            app(NotificationDeliveryLogService::class)->resend($log, auth()->user());
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        }

        Notification::make()->title('Notification resent')->success()->send();
    }

    public function markLogReviewed(int $logId): void
    {
        abort_unless($this->canManage, 403);

        $log = NotificationDeliveryLog::findOrFail($logId);
        app(NotificationDeliveryLogService::class)->markReviewed($log, auth()->user());

        Notification::make()->title('Marked reviewed')->success()->send();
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

        $deliveryLogs = NotificationDeliveryLog::with(['order', 'reviewedBy'])
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $previewLog = $this->previewLogId ? $deliveryLogs->firstWhere('id', $this->previewLogId) : null;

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
                'notifications_queue_pending' => DB::table('jobs')->where('queue', 'notifications')->count(),
                'notifications_queue_oldest_seconds' => ($oldest = DB::table('jobs')->where('queue', 'notifications')->min('created_at'))
                    ? now()->diffInSeconds(\Illuminate\Support\Carbon::createFromTimestamp($oldest))
                    : null,
            ],
            'recent_notifications' => $recentNotifications,
            'failed_jobs' => $failedJobs,
            'delivery_logs' => $deliveryLogs->map(fn (NotificationDeliveryLog $l) => [
                'id' => $l->id,
                'event_key' => $l->event_key ?? class_basename($l->notification_class),
                'channel' => class_basename($l->channel),
                'recipient_type' => $l->recipient_type ? class_basename($l->recipient_type) : null,
                'recipient_id' => $l->recipient_id,
                'order_number' => $l->order?->order_number,
                'order_id' => $l->order_id,
                'action_url' => $l->action_url,
                'status' => $l->status,
                'retry_count' => $l->retry_count,
                'provider_error' => $l->provider_error,
                'idempotency_key' => $l->idempotency_key,
                'reviewed_at' => $l->reviewed_at,
                'reviewed_by' => $l->reviewedBy?->name,
                'resent_count' => $l->resent_count,
                'last_resent_at' => $l->last_resent_at,
                'resendable' => $l->notification_class === \App\Notifications\CustomerTransactionalNotification::class,
                'created_at' => $l->created_at,
            ])->all(),
            'preview_log' => $previewLog ? [
                'id' => $previewLog->id,
                'event_key' => $previewLog->event_key,
                'channel' => class_basename($previewLog->channel),
                'status' => $previewLog->status,
                'payload' => $previewLog->payload,
                'provider_error' => $previewLog->provider_error,
            ] : null,
        ];
    }
}
