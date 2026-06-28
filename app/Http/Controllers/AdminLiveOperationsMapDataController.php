<?php

namespace App\Http\Controllers;

use App\Models\WorkerLocationPing;
use App\Models\OperationZone;
use App\Models\Order;
use App\Settings\MapSettings;
use Illuminate\Http\JsonResponse;

class AdminLiveOperationsMapDataController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $latestIds = WorkerLocationPing::query()
            ->selectRaw('MAX(id) AS id')
            ->groupBy('user_id', 'order_id')
            ->pluck('id');

        $staleSeconds = rescue(fn () => app(MapSettings::class)->stale_gps_seconds, 120, report: false);
        $workers = WorkerLocationPing::with(['user.workerAvailability', 'user.workerProfile', 'order', 'assignment'])
            ->whereIn('id', $latestIds)
            ->latest('captured_at')
            ->get()
            ->map(fn (WorkerLocationPing $ping) => [
                'id' => $ping->id,
                'worker' => ['id' => $ping->user_id, 'name' => $ping->user?->name, 'email' => $ping->user?->email],
                'order_number' => $ping->order?->order_number,
                'order_status' => $ping->order?->status?->value,
                'assignment_id' => $ping->dispatch_assignment_id,
                'presence_status' => $ping->user?->workerAvailability?->status ?? 'offline',
                'latitude' => (float) $ping->latitude,
                'longitude' => (float) $ping->longitude,
                'accuracy_meters' => $ping->accuracy_meters !== null ? (float) $ping->accuracy_meters : null,
                'captured_at' => $ping->captured_at?->toIso8601String(),
                'created_at' => $ping->created_at?->toIso8601String(),
                'stale' => ($ping->captured_at ?? $ping->created_at)?->lt(now()->subSeconds($staleSeconds)) ?? true,
                'entity_type' => 'worker',
            ]);

        $zones = OperationZone::with('creator')
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->get()
            ->map(fn (OperationZone $zone) => [
                'id' => $zone->id,
                'name' => $zone->name,
                'type' => $zone->type,
                'status' => $zone->status,
                'geometry_type' => $zone->geometry_type,
                'coordinates' => $zone->coordinates,
                'radius_meters' => $zone->radius_meters,
                'color' => $zone->color,
                'creator' => $zone->creator?->name,
                'starts_at' => $zone->starts_at?->toIso8601String(),
                'ends_at' => $zone->ends_at?->toIso8601String(),
            ]);

        $orders = Order::with(['scenario', 'dispatchAssignments.assignedUser', 'supportTickets', 'paymentRecords'])
            ->whereIn('status', ['submitted', 'accepted', 'in_progress'])
            ->latest('updated_at')
            ->limit(50)
            ->get()
            ->map(function (Order $order) {
                $metadata = $order->metadata ?? [];
                $geo = is_array($metadata) ? ($metadata['delivery_geo'] ?? null) : null;
                $lat = is_array($geo) ? ($geo['latitude'] ?? $geo['lat'] ?? null) : null;
                $lng = is_array($geo) ? ($geo['longitude'] ?? $geo['lng'] ?? null) : null;
                $hasCoordinates = is_numeric($lat) && is_numeric($lng) && (float) $lat !== 0.0 && (float) $lng !== 0.0;
                $assignment = $order->dispatchAssignments->first();
                $openTickets = $order->supportTickets->whereNotIn('status', ['resolved', 'closed']);
                $payment = $order->paymentRecords->sortByDesc('created_at')->first();

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status?->value,
                    'payment_status' => $order->payment_status?->value,
                    'scenario' => $order->scenario?->slug ?? $order->service_scenario_key,
                    'customer_id' => $order->customer_id,
                    'delivery_address' => is_array($metadata) ? ($metadata['delivery_address'] ?? null) : null,
                    'latitude' => $hasCoordinates ? (float) $lat : null,
                    'longitude' => $hasCoordinates ? (float) $lng : null,
                    'has_coordinates' => $hasCoordinates,
                    'map_warning' => $hasCoordinates ? null : 'No real delivery coordinates stored — order is listed but no fake marker is drawn.',
                    'assignment' => $assignment ? [
                        'id' => $assignment->id,
                        'status' => $assignment->status,
                        'worker_id' => $assignment->assigned_user_id,
                        'worker_name' => $assignment->assignedUser?->name,
                    ] : null,
                    'open_support_tickets' => $openTickets->count(),
                    'latest_payment_record_status' => $payment?->status,
                    'entity_type' => 'order',
                ];
            });

        $orderMarkers = $orders
            ->where('has_coordinates', true)
            ->map(fn (array $order) => [
                'id' => 'order-'.$order['id'],
                'order_id' => $order['id'],
                'order_number' => $order['order_number'],
                'order_status' => $order['status'],
                'payment_status' => $order['payment_status'],
                'latitude' => $order['latitude'],
                'longitude' => $order['longitude'],
                'entity_type' => 'order',
                'stale' => false,
            ])
            ->values();

        return response()->json([
            'markers' => $workers->concat($orderMarkers)->values(),
            'workers' => $workers->values(),
            'orders' => $orders->values(),
            'zones' => $zones,
            'counts' => [
                'workers' => $workers->count(),
                'stale_gps' => $workers->where('stale', true)->count(),
                'orders' => $orders->count(),
                'orders_with_coordinates' => $orders->where('has_coordinates', true)->count(),
                'orders_without_coordinates' => $orders->where('has_coordinates', false)->count(),
                'customers' => $orders->whereNotNull('customer_id')->count(),
                'support' => $orders->sum('open_support_tickets'),
                'payment_issues' => $orders->whereIn('payment_status', ['failed', 'refunded'])->count(),
                'zones' => $zones->count(),
            ],
            'warnings' => [
                'orders_without_coordinates' => $orders->where('has_coordinates', false)->count(),
                'policy' => 'BiKuBe does not draw fake order markers. Orders without real coordinates stay in the list with a warning.',
            ],
            'count' => $workers->count() + $orderMarkers->count(),
            'refreshed_at' => now()->toIso8601String(),
        ]);
    }
}
