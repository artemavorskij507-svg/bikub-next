<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CustomerDiscountCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Customer LK — personal store discount-card vault.
 *
 * Read-only to the owner; create/delete only for the owner. Uploaded images
 * live on the private "local" disk and are served through an authenticated
 * endpoint (mirrors the avatar flow). BiKuBe never applies third-party store
 * discounts to its own quotes.
 */
final class AccountDiscountCardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cards = CustomerDiscountCard::ownedBy($request->user()->id)
            ->latest()->get()
            ->map(fn (CustomerDiscountCard $card) => $this->present($card));

        return response()->json(['data' => ['cards' => $cards]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'card_label' => ['nullable', 'string', 'max:120'],
            'card_number' => ['nullable', 'string', 'max:120'],
            'barcode' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $card = CustomerDiscountCard::create([
            'user_id' => $request->user()->id,
            'store_name' => $data['store_name'],
            'card_label' => $data['card_label'] ?? null,
            'card_number' => $data['card_number'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'note' => $data['note'] ?? null,
            'is_test_fixture' => false,
        ]);

        if ($request->hasFile('image')) {
            $card->addMediaFromRequest('image')->toMediaCollection('discount_card', 'local');
        }

        return response()->json(['data' => $this->present($card)], 201);
    }

    public function destroy(Request $request, int $card): JsonResponse
    {
        $model = CustomerDiscountCard::ownedBy($request->user()->id)->findOrFail($card);
        $model->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function image(Request $request, int $card)
    {
        $model = CustomerDiscountCard::ownedBy($request->user()->id)->findOrFail($card);
        $media = $model->getFirstMedia('discount_card');
        if (! $media) {
            abort(404);
        }

        $path = $media->getPath();
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-cache, max-age=0, must-revalidate',
        ]);
    }

    private function present(CustomerDiscountCard $card): array
    {
        return [
            'id' => $card->id,
            'storeName' => $card->store_name,
            'cardLabel' => $card->card_label,
            'cardNumber' => $card->card_number,
            'barcode' => $card->barcode,
            'note' => $card->note,
            'hasImage' => $card->hasMedia('discount_card'),
            'imageUrl' => $card->hasMedia('discount_card') ? '/account/api/discount-cards/'.$card->id.'/image' : null,
            'createdAt' => $card->created_at?->toIso8601String(),
        ];
    }
}
