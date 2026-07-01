<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Catalog\KassalCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WorkerShoppingController extends Controller
{
    public function __construct(private KassalCatalogService $catalog) {}

    /**
     * Shopping session screen — full-page grocery checklist.
     */
    public function session(Request $request, Order $order)
    {
        $this->assertGroceryOrder($order, $request);

        $order->load(['items', 'scenario', 'priceQuotes', 'events']);
        $quote = $order->latestPriceQuote();

        $allowedSpend  = $order->estimated_total ?? $quote?->total ?? 0;
        $spentSoFar    = $this->spentSoFar($order);
        $remainingBudget = max(0, $allowedSpend - $spentSoFar);

        $meta       = $order->metadata ?? [];
        $recipient  = $meta['delivery_recipient'] ?? [];
        $geo        = $meta['delivery_geo'] ?? null;
        $deliveryAddress = $meta['delivery_address'] ?? null;

        $storeNames = $order->items->pluck('metadata.store_name')->filter()->unique()->values()->all();

        $city = null;
        if ($deliveryAddress) {
            $parts = array_map('trim', explode(',', $deliveryAddress));
            $city  = end($parts) ?: null;
        }

        return view('worker.shopping.session', [
            'order'             => $order,
            'items'             => $order->items,
            'allowedSpend'      => $allowedSpend,
            'spentSoFar'        => $spentSoFar,
            'remainingBudget'   => $remainingBudget,
            'allFound'          => $this->allFound($order),
            'scanRouteBase'     => route('worker.shopping.scan', $order),
            'timeline'          => $this->buildTimeline($order),
            'statusLabel'       => $this->statusLabel($order->status),
            'scenarioLabel'     => $this->scenarioLabel($order),
            'locationLabel'     => ($city ?: 'Narvik') . ', Norway',
            'recipientName'     => $recipient['name'] ?? $order->customer_name,
            'recipientPhone'    => $recipient['phone'] ?? $order->customer_phone,
            'deliveryAddress'   => $deliveryAddress,
            'deliveryNotes'     => $meta['delivery_notes'] ?? null,
            'mapsUrl'           => $this->mapsUrl($geo, $deliveryAddress),
            'storeLabel'        => $storeNames ? implode(', ', $storeNames) : '—',
            'paymentLabel'      => $this->paymentLabel($order->payment_status),
            'unreadNotifications' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * EAN lookup — called when worker types/scans a barcode.
     * Returns JSON: product name, price, match status vs expected item.
     *
     * If no item_id is given, the matching order item is resolved
     * automatically by comparing the scanned EAN against every item's
     * expected EAN (matches the "scan first, item auto-confirms" flow).
     */
    public function scan(Request $request, Order $order)
    {
        $this->assertGroceryOrder($order, $request);

        $data = $request->validate([
            'ean'     => 'required|string|max:30',
            'item_id' => 'nullable|integer|exists:order_items,id',
        ]);

        $ean     = trim($data['ean']);
        $product = $this->catalog->cheapestByEan($ean);

        if (!$product) {
            return response()->json([
                'found'   => false,
                'message' => 'Штрихкод не найден в базе Kassal: ' . $ean,
                'ean'     => $ean,
            ], 404);
        }

        $itemId = $data['item_id'] ?? null;

        if (!$itemId) {
            $order->loadMissing('items');
            $match = $order->items->first(
                fn ($candidate) => trim((string) ($candidate->metadata['ean'] ?? '')) !== ''
                    && hash_equals(trim((string) $candidate->metadata['ean']), $ean)
            );
            $itemId = $match?->id;
        }

        if ($itemId) {
            $item = OrderItem::where('id', $itemId)
                ->where('order_id', $order->id)
                ->firstOrFail();

            $meta = $item->metadata ?? [];
            $expectedEan = trim((string) ($meta['ean'] ?? ''));
            $eanMatch    = $expectedEan !== '' && hash_equals($expectedEan, $ean);

            if (!$eanMatch) {
                return response()->json([
                    'found'        => true,
                    'ean'          => $ean,
                    'name'         => $product['name'] ?? 'Unknown',
                    'price'        => $this->extractPrice($product['current_price'] ?? null),
                    'image'        => $product['image'] ?? null,
                    'store'        => $product['store']['name'] ?? null,
                    'ean_match'    => false,
                    'expected_ean' => $expectedEan ?: null,
                    'message'      => $expectedEan === ''
                        ? 'Для этого товара не указан штрихкод. Уточните у поддержки.'
                        : 'Штрихкод не соответствует ни одному товару в заказе.',
                ], 422);
            }

            $item->update([
                'metadata' => array_merge($meta, [
                    'scan_status'   => 'found',
                    'scanned_ean'   => $ean,
                    'scanned_price' => $this->extractPrice($product['current_price'] ?? null),
                    'scanned_name'  => $product['name'] ?? null,
                    'ean_match'     => true,
                    'scan_source'   => $request->input('scan_source', 'camera'),
                    'scanned_at'    => now()->toIso8601String(),
                ]),
            ]);

            Log::info('D1 shopping scan', [
                'order_id' => $order->id,
                'item_id'  => $item->id,
                'ean'      => $ean,
                'match'    => $eanMatch,
            ]);

            return response()->json([
                'found'     => true,
                'ean'       => $ean,
                'item_id'   => $item->id,
                'name'      => $product['name'] ?? 'Unknown',
                'price'     => $this->extractPrice($product['current_price'] ?? null),
                'image'     => $product['image'] ?? null,
                'store'     => $product['store']['name'] ?? null,
                'ean_match' => true,
                'message'   => 'Товар подтверждён.',
            ]);
        }

        return response()->json([
            'found'      => true,
            'ean'        => $ean,
            'name'       => $product['name'] ?? 'Unknown',
            'price'      => $this->extractPrice($product['current_price'] ?? null),
            'image'      => $product['image'] ?? null,
            'store'      => $product['store']['name'] ?? null,
            'ean_match'  => false,
            'message'    => 'Штрихкод не соответствует ни одному товару в этом заказе.',
        ], 422);
    }

    /**
     * Kassal's `current_price` field is documented as an object
     * ({price, unit_price, date}), not a flat number — normalize it here so
     * stored metadata and JSON responses always carry a plain numeric price.
     */
    private function extractPrice(mixed $currentPrice): ?float
    {
        if (is_array($currentPrice)) {
            return isset($currentPrice['price']) ? (float) $currentPrice['price'] : null;
        }

        return is_numeric($currentPrice) ? (float) $currentPrice : null;
    }

    /**
     * Update item status manually: found / missing / substituted.
     */
    public function updateItem(Request $request, Order $order, OrderItem $item)
    {
        $this->assertGroceryOrder($order, $request);
        abort_unless($item->order_id === $order->id, 403);

        $data = $request->validate([
            'status'            => 'required|in:found,missing,substituted,pending',
            'scanned_price'     => 'nullable|numeric|min:0',
            'substitute_note'   => 'nullable|string|max:200',
        ]);

        if ($data['status'] === 'found' && ($item->metadata['ean_match'] ?? false) !== true) {
            return response()->json([
                'ok' => false,
                'message' => 'Товар можно отметить найденным только после совпавшего сканирования штрихкода.',
            ], 422);
        }

        if ($data['status'] === 'substituted' && trim((string) ($data['substitute_note'] ?? '')) === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Укажите, чем заменили товар, перед сохранением.',
            ], 422);
        }

        $item->update([
            'metadata' => array_merge($item->metadata ?? [], [
                'scan_status'     => $data['status'],
                'scanned_price'   => $data['scanned_price'] ?? ($item->metadata['scanned_price'] ?? null),
                'substitute_note' => $data['substitute_note'] ?? ($data['status'] === 'substituted' ? ($item->metadata['substitute_note'] ?? null) : null),
                'updated_at'      => now()->toIso8601String(),
            ]),
        ]);

        return response()->json([
            'ok'     => true,
            'status' => $data['status'],
        ]);
    }


    /**
     * W1.2 — server-side shopping completion gate. Records shopping checklist
     * completion only; no delivery completion, proof, capture, refund or payout.
     */
    public function complete(Request $request, Order $order)
    {
        $this->assertGroceryOrder($order, $request);
        $order->load('items');

        if ($order->items->isEmpty()) {
            return back()->withErrors(['shopping' => 'No order items exist for this shopping session.']);
        }

        $incomplete = $order->items->first(fn ($item) => ! in_array($item->metadata['scan_status'] ?? 'pending', ['found', 'missing', 'substituted'], true));
        if ($incomplete) {
            return back()->withErrors(['shopping' => 'Handle every item before completing the shopping checklist.']);
        }

        $missingSubNote = $order->items->first(fn ($item) => ($item->metadata['scan_status'] ?? null) === 'substituted'
            && trim((string) ($item->metadata['substitute_note'] ?? '')) === '');
        if ($missingSubNote) {
            return back()->withErrors(['shopping' => 'Substituted items require a substitute note before completion.']);
        }

        if (! $order->events()->where('event_type', 'worker.shopping_completed')->exists()) {
            $status = $order->status?->value ?? (string) $order->status;
            $order->events()->create([
                'actor_type' => get_class($request->user()),
                'actor_id' => $request->user()->id,
                'event_type' => 'worker.shopping_completed',
                'from_status' => $status,
                'to_status' => $status,
                'payload' => ['items_count' => $order->items->count()],
                'created_at' => now(),
            ]);

            $order->dispatchEvents()->create([
                'dispatch_assignment_id' => $order->activeDispatchAssignment()?->id,
                'actor_type' => get_class($request->user()),
                'actor_id' => $request->user()->id,
                'event_type' => 'worker.shopping_completed',
                'payload' => ['items_count' => $order->items->count()],
            ]);
        }

        return redirect()->route('worker.orders.show', $order)->with('status', 'Shopping checklist completed. Submit proof only after delivery handoff.');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function assertGroceryOrder(Order $order, Request $request): void
    {
        // Grocery orders have scenario_key starting with 'delivery.groceries'
        // or items with EAN metadata. In Phase 1 we allow any order with items.
        // Worker must own the order via active dispatch assignment.
        $user = $request->user();
        $owns = $order->dispatchAssignments()
            ->where('assigned_user_id', $user->id)
            ->whereIn('status', ['assigned', 'accepted'])
            ->exists();

        abort_unless($owns, 403, 'Not your order.');
    }

    private function spentSoFar(Order $order): float
    {
        return $order->items->sum(function ($item) {
            $price = $this->extractPrice($item->metadata['scanned_price'] ?? null) ?? (float) ($item->unit_price ?? 0);
            return $price * (float) $item->quantity;
        });
    }

    private function allFound(Order $order): bool
    {
        if ($order->items->isEmpty()) return false;
        return $order->items->every(fn($i) =>
            in_array($i->metadata['scan_status'] ?? 'pending', ['found', 'missing', 'substituted'])
        );
    }

    /**
     * Five-stage worker timeline derived from real order timestamps and
     * lifecycle events — not a static mock. The first stage without a
     * timestamp is "current"; earlier stages are "done"; later ones "pending".
     */
    private function buildTimeline(Order $order): array
    {
        $eventTimes = $order->events
            ->sortBy('created_at')
            ->groupBy('event_type')
            ->map(fn ($group) => $group->first()->created_at);

        $steps = [
            ['key' => 'accepted',    'icon' => '📝', 'label' => 'Принят',            'time' => $order->accepted_at],
            ['key' => 'to_store',    'icon' => '🏬', 'label' => 'В пути в магазин',  'time' => $eventTimes['worker.started'] ?? null],
            ['key' => 'shopping',    'icon' => '🛒', 'label' => 'Покупки',           'time' => $eventTimes['worker.shopping_completed'] ?? null],
            ['key' => 'to_customer', 'icon' => '🚚', 'label' => 'В пути к вам',      'time' => $eventTimes['worker.picked_up'] ?? $eventTimes['worker.arrived_dropoff'] ?? null],
            ['key' => 'delivered',   'icon' => '📦', 'label' => 'Доставлен',         'time' => $order->completed_at],
        ];

        $currentAssigned = false;

        foreach ($steps as &$step) {
            if ($order->status === OrderStatus::Cancelled) {
                $step['state'] = 'cancelled';
                continue;
            }
            if ($step['time']) {
                $step['state'] = 'done';
            } elseif (!$currentAssigned) {
                $step['state'] = 'current';
                $currentAssigned = true;
            } else {
                $step['state'] = 'pending';
            }
        }

        return $steps;
    }

    private function statusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Draft => 'Черновик',
            OrderStatus::Submitted => 'Отправлен',
            OrderStatus::Accepted => 'Принят',
            OrderStatus::InProgress => 'В работе',
            OrderStatus::Completed => 'Завершён',
            OrderStatus::Cancelled => 'Отменён',
        };
    }

    private function scenarioLabel(Order $order): string
    {
        return match ($order->service_scenario_key) {
            'delivery.groceries' => 'Доставка продуктов из магазинов',
            default => $order->scenario?->title ?? 'Доставка',
        };
    }

    private function paymentLabel(\App\Enums\PaymentStatus $status): string
    {
        return match ($status) {
            \App\Enums\PaymentStatus::NotRequired => 'Не требуется',
            \App\Enums\PaymentStatus::Pending => 'Ожидание оплаты',
            \App\Enums\PaymentStatus::Reserved => 'Онлайн (средства зарезервированы)',
            \App\Enums\PaymentStatus::Paid => 'Онлайн (оплачено)',
            \App\Enums\PaymentStatus::Failed => 'Ошибка оплаты',
            \App\Enums\PaymentStatus::Refunded => 'Возврат средств',
        };
    }

    private function mapsUrl(?array $geo, ?string $address): ?string
    {
        if ($geo && isset($geo['lat'], $geo['lng'])) {
            return "https://www.google.com/maps/search/?api=1&query={$geo['lat']},{$geo['lng']}";
        }

        if ($address) {
            return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
        }

        return null;
    }
}
