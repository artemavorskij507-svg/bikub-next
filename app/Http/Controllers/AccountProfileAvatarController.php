<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccountProfileAvatarController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096'],
        ]);

        $user = $request->user();
        $user->addMedia($data['avatar'])
            ->usingFileName('avatar.'.$data['avatar']->extension())
            ->toMediaCollection('customer_avatar', 'local');

        return response()->json(['data' => $this->payload($user)]);
    }

    public function show(Request $request): BinaryFileResponse
    {
        $media = $request->user()->getFirstMedia('customer_avatar');
        abort_unless($media !== null, 404);

        return response()->file($media->getPath(), [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array{hasAvatar: bool, avatarUrl: ?string} */
    private function payload(object $user): array
    {
        return [
            'hasAvatar' => $user->hasMedia('customer_avatar'),
            'avatarUrl' => $user->hasMedia('customer_avatar') ? '/account/api/profile/avatar' : null,
        ];
    }
}
