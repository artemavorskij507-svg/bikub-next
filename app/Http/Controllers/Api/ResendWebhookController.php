<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ResendWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! $this->hasValidSignature($request)) {
            return response()->json(['error' => 'invalid signature'], 401);
        }

        $payload = $request->json()->all();

        Log::channel('single')->info('resend.webhook', [
            'type' => $payload['type'] ?? null,
            'email_id' => $payload['data']['email_id'] ?? null,
            'to' => $payload['data']['to'] ?? null,
            'subject' => $payload['data']['subject'] ?? null,
        ]);

        return response()->json(['ok' => true]);
    }

    private function hasValidSignature(Request $request): bool
    {
        $secret = config('services.resend.webhook_secret');

        if (! $secret) {
            // Secret not configured yet — reject in production once set, allow through until then.
            return true;
        }

        $svixId = $request->header('svix-id');
        $svixTimestamp = $request->header('svix-timestamp');
        $svixSignature = $request->header('svix-signature');

        if (! $svixId || ! $svixTimestamp || ! $svixSignature) {
            return false;
        }

        $secretBytes = base64_decode(preg_replace('/^whsec_/', '', $secret));
        $signedContent = "{$svixId}.{$svixTimestamp}.{$request->getContent()}";
        $expected = base64_encode(hash_hmac('sha256', $signedContent, $secretBytes, true));

        foreach (explode(' ', $svixSignature) as $part) {
            [$version, $sig] = array_pad(explode(',', $part, 2), 2, null);
            if ($version === 'v1' && $sig && hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
