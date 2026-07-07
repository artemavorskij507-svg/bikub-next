<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsService
{
    public function configured(): bool
    {
        return filled(config('services.twilio.sid'))
            && filled(config('services.twilio.token'))
            && filled(config('services.twilio.from'));
    }

    public function send(string $to, string $message): void
    {
        if (! $this->configured()) {
            throw new RuntimeException('SMS provider is not configured.');
        }

        $sid = config('services.twilio.sid');
        $response = Http::asForm()
            ->withBasicAuth($sid, config('services.twilio.token'))
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => config('services.twilio.from'),
                'To' => $to,
                'Body' => $message,
            ]);

        if (! $response->successful()) {
            Log::warning('worker_sms_failed', [
                'to_last4' => substr($to, -4),
                'status' => $response->status(),
                'body' => $response->json('message') ?: $response->body(),
            ]);

            throw new RuntimeException('SMS provider rejected the message.');
        }

        Log::info('worker_sms_sent', [
            'to_last4' => substr($to, -4),
            'provider' => 'twilio',
            'sid' => $response->json('sid'),
        ]);
    }
}
