<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AccountProfileController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.profile.index', ['user' => $request->user()]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120'],
        ]);

        if ($validator->fails()) {
            if ($this->isCustomerProfileApiRequest($request)) {
                return response()->json([
                    'message' => __('validation.failed'),
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $request->user()->update($validator->validated());

        if ($this->isCustomerProfileApiRequest($request)) {
            return response()->json(['data' => $this->profilePayload($request)]);
        }

        return back()->with('status', __('account_utility.save_name'));
    }

    private function isCustomerProfileApiRequest(Request $request): bool
    {
        return $request->routeIs('account.api.profile.update');
    }

    /** @return array<string, mixed> */
    private function profilePayload(Request $request): array
    {
        $user = $request->user()->fresh();

        return [
            'name' => $user->name,
            'email' => $user->email,
            'emailVerified' => ! is_null($user->email_verified_at),
            'phone' => null,
            'phoneVerified' => false,
            'locale' => $request->session()->get('bikube_locale', app()->getLocale()),
            'memberSince' => optional($user->created_at)->toIso8601String(),
            'initial' => mb_strtoupper(mb_substr($user->name ?: 'B', 0, 1)),
            'hasAvatar' => $user->hasMedia('customer_avatar'),
            'avatarUrl' => $user->hasMedia('customer_avatar') ? '/account/api/profile/avatar' : null,
            'editable' => ['name' => true, 'email' => false, 'phone' => false],
            'unavailable' => ['avatar_upload', 'phone_verification', 'data_export', 'account_deletion'],
        ];
    }
}
