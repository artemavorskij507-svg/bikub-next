<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Account\CustomerOwnershipService;
use Illuminate\Http\Request;

class AccountOrderController extends Controller
{
    public function index(Request $request)
    {
        return view('account.orders.index', [
            'orders' => $request->user()
                ->customerOrders()
                ->with([
                    'scenario', 'priceQuotes', 'paymentRecords', 'dispatchAssignments', 'dispatchEvents', 'completionProofs',
                    'supportTickets' => fn ($query) => $query
                        ->where('customer_id', $request->user()->id)
                        ->where('visibility', 'customer_visible'),
                ])
                ->orderByRaw("CASE WHEN status IN ('completed', 'cancelled') THEN 1 ELSE 0 END")
                ->latest('created_at')
                ->get(),
        ]);
    }

    public function show(Request $request, Order $order, CustomerOwnershipService $ownership)
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 404);

        return view('account.orders.show', [
            'order' => $order->load([
                'scenario',
                'priceQuotes',
                'paymentRecords',
                'dispatchAssignments',
                'dispatchEvents',
                'items',
                'completionProofs.events',
                'supportTickets' => fn ($query) => $query
                    ->where('customer_id', $request->user()->id)
                    ->where('visibility', 'customer_visible'),
                'billingDocuments' => fn ($query) => $query->whereIn('status', ['issued', 'paid', 'refunded']),
            ]),
        ]);
    }

    public function location(Request $request, Order $order, CustomerOwnershipService $ownership)
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 404);

        $activeStatuses = ['accepted', 'in_progress'];

        if (! in_array($order->status?->value, $activeStatuses, true)) {
            return response()->json([
                'available' => false,
                'state' => 'not_live',
                'reason' => 'Live worker location is only shown while an accepted or in-progress order is active.',
            ]);
        }

        $assignment = $order->activeDispatchAssignment();

        if (! $assignment || ! $assignment->assigned_user_id) {
            return response()->json([
                'available' => false,
                'state' => 'no_active_assignment',
                'reason' => 'No active assigned worker for this order.',
            ]);
        }

        $ping = $order->workerLocationPings()
            ->where('user_id', $assignment->assigned_user_id)
            ->latest('created_at')
            ->first();

        if (! $ping) {
            return response()->json([
                'available' => false,
                'state' => 'no_worker_gps',
                'reason' => 'Assigned worker has not sent a real GPS ping for this order yet.',
            ]);
        }

        $ageSeconds = $ping->created_at ? now()->diffInSeconds($ping->created_at) : null;
        $fresh = $ageSeconds !== null && $ageSeconds < 120;

        return response()->json([
            'available' => true,
            'state' => $fresh ? 'fresh' : 'stale',
            'latitude' => (float) $ping->latitude,
            'longitude' => (float) $ping->longitude,
            'accuracy' => (float) ($ping->accuracy_meters ?? 50),
            'heading' => $ping->heading ? (float) $ping->heading : null,
            'speed_mps' => $ping->speed_mps ? (float) $ping->speed_mps : null,
            'age_seconds' => $ageSeconds,
            'fresh' => $fresh,
            'stale_after_seconds' => 120,
            'captured_at' => $ping->captured_at?->toIso8601String(),
            'source' => 'worker_location_pings',
            'assignment_id' => $assignment->id,
        ]);
    }
}
