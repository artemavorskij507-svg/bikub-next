<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsService
{
    public function configured(): bool
    {
        return filled(config('services.twilio.sid')) && filled(config('services.twilio.token')) && filled(config('services.twilio.from'));
    }

    public function send(string $to, string $message, array $metadata = []): void
    {
        if (! $this->configured()) {
            throw new RuntimeException('SMS provider is not configured.');
        }
        $sid = config('services.twilio.sid');
        $response = Http::asForm()->withBasicAuth($sid, config('services.twilio.token'))
            ->retry([200, 1000], throw: false)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => config('services.twilio.from'), 'To' => $to, 'Body' => $message,
            ]);
        $log = ['recipient' => $this->redact($to), 'provider' => 'twilio', 'event' => $metadata['event'] ?? null, 'idempotency_key' => $metadata['idempotency_key'] ?? null, 'status' => $response->status()];
        if (! $response->successful()) {
            Log::warning('transactional_sms_failed', $log);
            throw new RuntimeException('SMS provider rejected the message.');
        }
        Log::info('transactional_sms_accepted', $log + ['provider_message_id' => $response->json('sid')]);
    }

    private function redact(string $phone): string
    {
        return str_repeat('*', max(0, strlen($phone) - 4)).substr($phone, -4);
    }
}
