<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Messaging\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class CustomerPhoneVerificationController extends Controller
{
    public function request(Request $request, SmsService $sms): JsonResponse
    {
        $validated = Validator::make($request->all(), ['phone' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/']])->validate();
        $cooldownKey = $this->key($request).':cooldown';
        abort_unless(Cache::add($cooldownKey, true, now()->addSeconds(60)), 429, 'Please wait before requesting another code.');
        $code = (string) random_int(100000, 999999);
        $locale = in_array($request->user()->preferred_locale, ['ru', 'nb', 'en', 'uk'], true) ? $request->user()->preferred_locale : 'nb';
        $body = match ($locale) {
            'ru' => 'Код подтверждения BiKuBe: '.$code,
            'uk' => 'Код підтвердження BiKuBe: '.$code,
            'en' => 'BiKuBe verification code: '.$code,
            default => 'BiKuBe-bekreftelseskode: '.$code,
        };
        try {
            $sms->send($validated['phone'], $body, ['event' => 'phone_otp', 'idempotency_key' => 'phone-otp:'.$request->user()->id]);
        } catch (\Throwable $exception) {
            Cache::forget($cooldownKey);
            throw $exception;
        }
        Cache::put($this->key($request), ['phone' => $validated['phone'], 'hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(10));

        return response()->json(['data' => ['sent' => true, 'expiresIn' => 600, 'resendAfter' => 60]]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $validated = Validator::make($request->all(), ['code' => ['required', 'digits:6']])->validate();
        $state = Cache::get($this->key($request));
        abort_if(! is_array($state) || ($state['attempts'] ?? 5) >= 5, 422, 'Verification code expired.');
        if (! Hash::check($validated['code'], $state['hash'])) {
            $state['attempts']++;
            Cache::put($this->key($request), $state, now()->addMinutes(10));
            abort(422, 'Verification code is invalid.');
        }
        $user = $request->user();
        $oldPhone = $user->phone;
        $user->forceFill(['phone' => $state['phone'], 'phone_verified_at' => now()])->save();
        $event = filled($oldPhone) && $oldPhone !== $state['phone'] ? 'phone_changed' : 'phone_verified';
        app(\App\Services\Messaging\CustomerTransactionalMessaging::class)->dispatch(
            $user,
            $event,
            ['url' => '/account/profile'],
            true,
            false,
            'phone-verification:'.$user->id.':'.hash('sha256', $state['phone']),
        );
        Cache::forget($this->key($request));

        return response()->json(['data' => ['phoneVerified' => true]]);
    }

    private function key(Request $request): string
    {
        return 'customer-phone-otp:'.$request->user()->id;
    }
}
