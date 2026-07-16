<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Notifications\CustomerWebPushNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AccountPushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'endpoint' => ['required', 'url', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'in:aesgcm,aes128gcm'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => __('validation.failed'), 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $data['content_encoding'] ?? null,
        );
        $this->setPushPreference($request, true);

        return response()->json(['data' => ['subscribed' => true]], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), ['endpoint' => ['nullable', 'url', 'max:500']]);
        if ($validator->fails()) {
            return response()->json(['message' => __('validation.failed'), 'errors' => $validator->errors()], 422);
        }

        $endpoint = $validator->validated()['endpoint'] ?? null;
        if ($endpoint) {
            $request->user()->deletePushSubscription($endpoint);
        } else {
            $request->user()->pushSubscriptions()->delete();
        }
        $this->setPushPreference($request, false);

        return response()->json(['data' => ['subscribed' => false]]);
    }

    public function test(Request $request): JsonResponse
    {
        abort_unless(
            (bool) (config('webpush.vapid.subject') && config('webpush.vapid.public_key') && config('webpush.vapid.private_key'))
            && (($request->user()->communication_preferences ?? [])['push'] ?? false)
            && $request->user()->pushSubscriptions()->exists(),
            422,
        );

        $request->user()->notify(new CustomerWebPushNotification(
            'BiKuBe',
            'This is a test notification from your account.',
            '/account/notifications',
        ));

        return response()->json(['data' => ['queued' => true]], 202);
    }

    private function setPushPreference(Request $request, bool $enabled): void
    {
        $preferences = $request->user()->communication_preferences ?? [
            'email' => true,
            'sms' => false,
            'push' => false,
            'marketing' => false,
        ];
        $preferences['push'] = $enabled;
        $request->user()->forceFill(['communication_preferences' => $preferences])->save();
    }
}
