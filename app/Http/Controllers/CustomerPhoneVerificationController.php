<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Messaging\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class CustomerPhoneVerificationController extends Controller
{
    public function request(Request $request, SmsService $sms): JsonResponse
    {
        $phone = $this->normalizeInternationalPhone((string) $request->input('phone'));

        if ($phone === null) {
            return $this->error($request, 422, 'phone_invalid', [
                'phone' => [$this->message($request, 'phone_invalid')],
            ]);
        }

        $cooldownKey = $this->key($request).':cooldown';
        if (! Cache::add($cooldownKey, true, now()->addSeconds(60))) {
            return $this->error($request, 429, 'phone_cooldown');
        }

        $code = (string) random_int(100000, 999999);
        $locale = $this->locale($request);
        $body = match ($locale) {
            'ru' => 'Код подтверждения BiKuBe: '.$code,
            'uk' => 'Код підтвердження BiKuBe: '.$code,
            'en' => 'BiKuBe verification code: '.$code,
            default => 'BiKuBe-bekreftelseskode: '.$code,
        };

        try {
            $sms->send($phone, $body, [
                'event' => 'phone_otp',
                'idempotency_key' => 'phone-otp:'.$request->user()->id.':'.hash('sha256', $phone),
            ]);
        } catch (Throwable) {
            Cache::forget($cooldownKey);

            return $this->error($request, 503, 'phone_provider');
        }

        $user = $request->user();
        $changed = $user->phone !== $phone;
        $user->forceFill([
            'phone' => $phone,
            'phone_verified_at' => $changed ? null : $user->phone_verified_at,
        ])->save();

        Cache::put($this->key($request), [
            'phone' => $phone,
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(10));

        return response()->json(['data' => [
            'sent' => true,
            'phone' => $phone,
            'pending' => is_null($user->phone_verified_at),
            'expiresIn' => 600,
            'resendAfter' => 60,
        ]]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), ['code' => ['required', 'digits:6']]);
        if ($validator->fails()) {
            return $this->error($request, 422, 'code_invalid', $validator->errors()->toArray());
        }

        $state = Cache::get($this->key($request));
        if (! is_array($state) || ($state['attempts'] ?? 5) >= 5) {
            return $this->error($request, 422, 'code_expired');
        }

        if (! Hash::check((string) $request->input('code'), $state['hash'])) {
            $state['attempts']++;
            Cache::put($this->key($request), $state, now()->addMinutes(10));

            return $this->error($request, 422, 'code_invalid');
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

        return response()->json(['data' => [
            'phone' => $user->phone,
            'phoneVerified' => true,
            'pending' => false,
        ]]);
    }

    private function normalizeInternationalPhone(string $input): ?string
    {
        $compact = preg_replace('/[\s().-]+/', '', trim($input)) ?? '';
        if (str_starts_with($compact, '00')) {
            $compact = '+'.substr($compact, 2);
        } elseif (preg_match('/^[0-9]{8}$/', $compact) === 1) {
            $compact = '+47'.$compact;
        }

        return preg_match('/^\+[1-9][0-9]{7,14}$/', $compact) === 1 ? $compact : null;
    }

    private function error(Request $request, int $status, string $key, array $errors = []): JsonResponse
    {
        return response()->json([
            'message' => $this->message($request, $key),
            'errors' => $errors,
        ], $status);
    }

    private function message(Request $request, string $key): string
    {
        $messages = [
            'nb' => [
                'phone_invalid' => 'Skriv inn landskode og nummer, eller et norsk nummer med 8 sifre.',
                'phone_cooldown' => 'Vent 60 sekunder før du ber om en ny kode.',
                'phone_provider' => 'SMS-tjenesten kunne ikke sende koden. Det gamle bekreftede nummeret er ikke endret.',
                'code_invalid' => 'Bekreftelseskoden er ugyldig.',
                'code_expired' => 'Bekreftelseskoden er utløpt. Be om en ny kode.',
            ],
            'en' => [
                'phone_invalid' => 'Enter a country code and phone number, or an 8-digit Norwegian number.',
                'phone_cooldown' => 'Wait 60 seconds before requesting another code.',
                'phone_provider' => 'The SMS service could not send the code. Your previous verified number was not changed.',
                'code_invalid' => 'The verification code is invalid.',
                'code_expired' => 'The verification code has expired. Request a new code.',
            ],
            'ru' => [
                'phone_invalid' => 'Введите код страны и номер или норвежский номер из 8 цифр.',
                'phone_cooldown' => 'Подождите 60 секунд перед повторной отправкой кода.',
                'phone_provider' => 'SMS-сервис не смог отправить код. Ранее подтверждённый номер не изменён.',
                'code_invalid' => 'Неверный код подтверждения.',
                'code_expired' => 'Срок действия кода истёк. Запросите новый код.',
            ],
            'uk' => [
                'phone_invalid' => 'Введіть код країни й номер або норвезький номер із 8 цифр.',
                'phone_cooldown' => 'Зачекайте 60 секунд перед повторним надсиланням коду.',
                'phone_provider' => 'SMS-сервіс не зміг надіслати код. Попередній підтверджений номер не змінено.',
                'code_invalid' => 'Неправильний код підтвердження.',
                'code_expired' => 'Термін дії коду минув. Запитайте новий код.',
            ],
        ];

        $locale = $this->locale($request);

        return $messages[$locale][$key] ?? $messages['nb'][$key];
    }

    private function locale(Request $request): string
    {
        $locale = $request->user()->preferred_locale
            ?? $request->session()->get('bikube_locale')
            ?? app()->getLocale();

        return in_array($locale, ['ru', 'nb', 'en', 'uk'], true) ? $locale : 'nb';
    }

    private function key(Request $request): string
    {
        return 'customer-phone-otp:'.$request->user()->id;
    }
}
