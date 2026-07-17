<?php

namespace App\Services\Messaging;

use App\Services\Providers\ProviderCredentialResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsService
{
    public function __construct(private readonly ProviderCredentialResolver $resolver)
    {
    }

    public function configured(): bool
    {
        $sid = $this->resolver->resolvePublic('twilio', config('services.twilio.sid'), 'sms_twilio')
            ?? config('services.twilio.sid');
        $token = $this->resolver->resolveSecret('twilio', 'services.twilio.token', 'sms_twilio')
            ?? config('services.twilio.token');
        $from = $this->from() ?? config('services.twilio.from');

        return filled($sid) && filled($token) && filled($from);
    }

    public function send(string $to, string $message, array $metadata = []): void
    {
        if (! $this->configured()) {
            throw new RuntimeException('SMS provider is not configured.');
        }

        $sid = $this->resolver->resolvePublic('twilio', config('services.twilio.sid'), 'sms_twilio')
            ?? config('services.twilio.sid');
        $token = $this->resolver->resolveSecret('twilio', 'services.twilio.token', 'sms_twilio')
            ?? config('services.twilio.token');
        $from = $this->from() ?? config('services.twilio.from');

        $response = Http::asForm()->withBasicAuth($sid, $token)
            ->retry([200, 1000], throw: false)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from, 'To' => $to, 'Body' => $message,
            ]);
        $log = ['recipient' => $this->redact($to), 'provider' => 'twilio', 'event' => $metadata['event'] ?? null, 'idempotency_key' => $metadata['idempotency_key'] ?? null, 'status' => $response->status()];
        if (! $response->successful()) {
            Log::warning('transactional_sms_failed', $log);
            throw new RuntimeException('SMS provider rejected the message.');
        }
        Log::info('transactional_sms_accepted', $log + ['provider_message_id' => $response->json('sid')]);
    }

    private function from(): ?string
    {
        $meta = $this->resolver->resolveMetadata('twilio', 'sms_twilio');
        return $meta['from'] ?? null;
    }

    private function redact(string $phone): string
    {
        return str_repeat('*', max(0, strlen($phone) - 4)).substr($phone, -4);
    }
}
