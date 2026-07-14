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
        $code = (string) random_int(100000, 999999);
        Cache::put($this->key($request), ['phone' => $validated['phone'], 'hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(10));
        $sms->send($validated['phone'], 'BiKuBe verification code: '.$code);

        return response()->json(['data' => ['sent' => true, 'expiresIn' => 600]]);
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
        $request->user()->forceFill(['phone' => $state['phone'], 'phone_verified_at' => now()])->save();
        Cache::forget($this->key($request));

        return response()->json(['data' => ['phoneVerified' => true]]);
    }

    private function key(Request $request): string
    {
        return 'customer-phone-otp:'.$request->user()->id;
    }
}
