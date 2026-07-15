<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationDeliveryLog extends Model
{
    public const STATUSES = ['queued', 'sent', 'delivered', 'failed'];

    protected $fillable = [
        'notification_uuid', 'channel', 'notification_class', 'event_key',
        'recipient_type', 'recipient_id', 'order_id', 'action_url',
        'status', 'retry_count', 'provider_error', 'idempotency_key', 'payload',
        'reviewed_at', 'reviewed_by_id', 'last_resent_at', 'resent_count',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'reviewed_at' => 'datetime',
            'last_resent_at' => 'datetime',
        ];
    }

    public function recipient()
    {
        return $this->morphTo();
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }
}
