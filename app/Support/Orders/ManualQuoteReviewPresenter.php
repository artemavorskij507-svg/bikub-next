<?php

namespace App\Support\Orders;

use App\Models\Order;

class ManualQuoteReviewPresenter
{
    // NOTE ON UNIFICATION: this presenter's `recommended_next_action` is NOT a
    // duplicate of the order state-machine next-action. It is static, per
    // quote-type operator guidance ("Verify item/store → calculate manual
    // quote → contact customer.") and is deliberately kept here. Only the
    // shared *facts* (payment/quote status) are read through OrderTruth so
    // status rendering cannot drift from the rest of the system.

    public function present(Order $order): array
    {
        $intake = $order->metadata['intake'] ?? [];
        $context = $order->metadata['quote_context'] ?? [];
        $quote = $order->latestPriceQuote();
        $quoteType = $this->detectQuoteType($order, $intake, $context);
        $isManualQuote = $order->source === 'public_manual_quote'
            || filled($quoteType)
            || ($quote?->status === 'manual_review_required')
            || (bool) ($intake['manual_review_required'] ?? false);

        if (! $isManualQuote) {
            return ['is_manual_quote' => false];
        }

        $model = match ($quoteType) {
            'retail_pickup' => $this->retailPickup($intake),
            'bulky_delivery' => $this->bulkyDelivery($intake),
            'small_moving' => $this->smallMoving($intake),
            default => $this->personalErrand($intake),
        };

        return [
            'is_manual_quote' => true,
            'quote_type' => $quoteType ?: 'personal_errand',
            'title' => $model['title'],
            'customer_need_summary' => $model['customer_need_summary'],
            'pickup_address' => $this->value($intake, 'pickup_address') ?: $this->value($intake, 'task_location'),
            'dropoff_address' => $this->value($intake, 'dropoff_address'),
            'service_details' => $model['service_details'],
            'pricing_inputs' => $model['pricing_inputs'],
            'risk_flags' => $model['risk_flags'],
            'blocked_confirmations' => $this->blockedConfirmations($intake),
            'prepared_quote_summary' => $this->preparedQuoteSummary($quote),
            'payment_truth' => $this->paymentTruth($order, $quote),
            'recommended_next_action' => $model['recommended_next_action'],
        ];
    }

    private function detectQuoteType(Order $order, array $intake, array $context): string
    {
        $taskType = (string) ($intake['task_type'] ?? '');
        $quoteType = (string) ($intake['quote_type'] ?? $context['quote_type'] ?? '');

        if ($taskType === 'retail_pickup') {
            return 'retail_pickup';
        }

        if ($taskType === 'errand') {
            return 'personal_errand';
        }

        if ($taskType === 'bulky_delivery' || str_contains($quoteType, 'bulky') || $order->service_scenario_key === 'delivery.bulky') {
            return 'bulky_delivery';
        }

        if ($taskType === 'small_moving' || str_contains($quoteType, 'small_moving') || $order->service_scenario_key === 'moving.home') {
            return 'small_moving';
        }

        if (str_contains($quoteType, 'retail')) {
            return 'retail_pickup';
        }

        return 'personal_errand';
    }

    private function personalErrand(array $intake): array
    {
        return [
            'title' => 'Manual quote: Personal errand',
            'customer_need_summary' => $this->value($intake, 'task_description') ?: 'Personal errand details missing.',
            'service_details' => $this->lines([
                'Task location' => $this->value($intake, 'task_location'),
                'Preferred time' => $this->value($intake, 'preferred_time'),
                'Customer notes' => $this->value($intake, 'customer_notes'),
            ]),
            'pricing_inputs' => $this->lines([
                'Time/window' => $this->value($intake, 'preferred_time'),
                'Pickup' => $this->value($intake, 'pickup_address'),
                'Drop-off' => $this->value($intake, 'dropoff_address'),
            ]),
            'risk_flags' => $this->lines([
                'Cash/banking/legal' => 'Must be rejected or reviewed if present.',
                'Medical/personal care' => 'Not allowed in V1.',
                'Restricted goods' => 'Blocked categories must remain excluded.',
            ]),
            'recommended_next_action' => 'Review task → ask more info or prepare manual quote.',
        ];
    }

    private function retailPickup(array $intake): array
    {
        return [
            'title' => 'Manual quote: Store pickup by link/item number',
            'customer_need_summary' => $this->value($intake, 'task_description') ?: 'Store pickup request by link/item number.',
            'service_details' => $this->lines([
                'Store' => $this->value($intake, 'store_name'),
                'Product link / item number' => $this->value($intake, 'product_link_or_item_number'),
                'Estimated item price' => $this->value($intake, 'estimated_item_price'),
                'Preferred time' => $this->value($intake, 'preferred_time'),
            ]),
            'pricing_inputs' => $this->lines([
                'Goods cost' => $this->value($intake, 'estimated_item_price') ?: 'Needs receipt/store confirmation.',
                'Pickup' => $this->value($intake, 'pickup_address'),
                'Drop-off' => $this->value($intake, 'dropoff_address'),
                'Manual handling' => 'Store availability and item restrictions must be checked.',
            ]),
            'risk_flags' => $this->lines([
                'Official seller/API' => 'BiKuBe is not the official seller, manufacturer or store API partner.',
                'Warranty' => 'Store warranty/return terms apply.',
                'Restricted goods' => 'Reject blocked goods before quote/payment.',
            ]),
            'recommended_next_action' => 'Verify item/store → calculate manual quote → contact customer.',
        ];
    }

    private function bulkyDelivery(array $intake): array
    {
        return [
            'title' => 'Manual quote: Bulky delivery',
            'customer_need_summary' => $this->value($intake, 'item_description') ?: 'Bulky item details missing.',
            'service_details' => $this->lines([
                'Item' => $this->value($intake, 'item_description'),
                'Dimensions' => $this->value($intake, 'item_dimensions'),
                'Weight estimate' => $this->value($intake, 'item_weight_estimate'),
                'Number of items' => $this->value($intake, 'number_of_items'),
                'Helpers needed' => $this->value($intake, 'helpers_needed'),
                'Floor/elevator' => $this->value($intake, 'stairs_elevator_notes'),
                'Fragile/disassembly' => $this->value($intake, 'fragile_disassembly_notes'),
            ]),
            'pricing_inputs' => $this->lines([
                'Distance' => 'Use pickup/dropoff distance.',
                'Item size/weight' => trim(($this->value($intake, 'item_dimensions') ?: '').' '.($this->value($intake, 'item_weight_estimate') ?: '')),
                'Helpers' => $this->value($intake, 'helpers_needed'),
                'Stairs/elevator' => $this->value($intake, 'stairs_elevator_notes'),
            ]),
            'risk_flags' => $this->lines([
                'Vehicle fit' => 'Manual feasibility check required.',
                'Heavy/unsafe job' => 'Reject or partner review if unsafe.',
                '>3.5t operation' => 'Not allowed in V1.',
                'Fragile/disassembly' => $this->value($intake, 'fragile_disassembly_notes') ?: 'Ask if unclear.',
            ]),
            'recommended_next_action' => 'Check feasibility → quote helper/time/distance → approve or reject.',
        ];
    }

    private function smallMoving(array $intake): array
    {
        return [
            'title' => 'Manual quote: Small moving help',
            'customer_need_summary' => $this->value($intake, 'inventory_notes') ?: 'Small moving inventory missing.',
            'service_details' => $this->lines([
                'Inventory' => $this->value($intake, 'inventory_notes'),
                'Rooms/items summary' => $this->value($intake, 'rooms_count'),
                'Helpers needed' => $this->value($intake, 'helpers_needed'),
                'Preferred date' => $this->value($intake, 'preferred_date'),
                'Floor/elevator' => $this->value($intake, 'stairs_elevator_notes'),
                'Fragile/disassembly' => $this->value($intake, 'fragile_disassembly_notes'),
            ]),
            'pricing_inputs' => $this->lines([
                'Move size' => $this->value($intake, 'rooms_count'),
                'Inventory' => $this->value($intake, 'inventory_notes'),
                'Helpers' => $this->value($intake, 'helpers_needed'),
                'Stairs/elevator' => $this->value($intake, 'stairs_elevator_notes'),
            ]),
            'risk_flags' => $this->lines([
                'Small move confirmation' => $this->truth($intake['small_move_confirm'] ?? null),
                'Large moving company claim' => 'Not allowed in V1.',
                'Truck >3.5t' => 'Not allowed in V1.',
                'Full commercial move' => 'Not allowed in V1.',
            ]),
            'recommended_next_action' => 'Confirm small-move fit → manual quote → only then dispatch/payment.',
        ];
    }

    private function blockedConfirmations(array $intake): array
    {
        return $this->lines([
            'Blocked goods confirmed' => $this->truth($intake['blocked_goods_confirm'] ?? null),
            'Manual quote confirmed' => $this->truth($intake['manual_quote_confirm'] ?? null),
            'Manual review required' => $this->truth($intake['manual_review_required'] ?? null),
        ]);
    }

    private function paymentTruth(Order $order, mixed $quote): array
    {
        return $this->lines([
            'Payment status' => str(OrderTruth::for($order)->paymentStatusValue())->replace('_', ' ')->title()->toString(),
            'Payment not reserved' => 'Manual quote required before payment.',
            'Latest quote' => $quote ? str($quote->status)->replace('_', ' ')->title()->toString().' / '.number_format((float) $quote->total, 2).' '.$quote->currency : 'Missing',
            'Capture/payout readiness' => 'No capture/payout readiness from this manual quote card.',
        ]);
    }

    private function preparedQuoteSummary(mixed $quote): array
    {
        if (! $quote || $quote->status !== 'quote_prepared') {
            return [];
        }

        $inputs = $quote->calculation_inputs ?? [];

        return $this->lines([
            'Quote status' => 'Quote Prepared',
            'Quote number' => $quote->quote_number,
            'Total' => number_format((float) $quote->total, 2).' '.$quote->currency,
            'Customer note' => $inputs['customer_note'] ?? null,
            'Included' => $inputs['included'] ?? null,
            'Excluded' => $inputs['excluded'] ?? null,
            'Expires at' => $quote->expires_at?->format('Y-m-d H:i'),
            'Acceptance/payment' => 'Not accepted yet. Payment is not reserved.',
        ]);
    }

    private function lines(array $items): array
    {
        return collect($items)
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value, $key) => ['label' => (string) $key, 'value' => (string) $value])
            ->values()
            ->all();
    }

    private function value(array $intake, string $key): ?string
    {
        $value = $intake[$key] ?? null;

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        return filled($value) ? (string) $value : null;
    }

    private function truth(mixed $value): string
    {
        return in_array($value, [true, 1, '1', 'yes', 'on'], true) ? 'Yes' : 'No / missing';
    }
}
