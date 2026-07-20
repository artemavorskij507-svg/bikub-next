<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Account\CustomerOwnershipService;
use App\Services\Finance\ManualQuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountManualQuoteController extends Controller
{
    public function accept(Request $request, Order $order, CustomerOwnershipService $ownership, ManualQuoteService $quotes): RedirectResponse
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 403);

        $quotes->accept($order, $request->user());

        return redirect()
            ->back(fallback: route('account.dashboard'))
            ->with('status', 'Manual quote accepted. Payment reservation is the next separate step.');
    }

    public function decline(Request $request, Order $order, CustomerOwnershipService $ownership, ManualQuoteService $quotes): RedirectResponse
    {
        abort_unless($ownership->canViewOrder($request->user(), $order), 403);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $quotes->decline($order, $request->user(), $data['reason'] ?? null);

        return redirect()
            ->back(fallback: route('account.dashboard'))
            ->with('status', 'Manual quote declined. Dispatcher may contact you or cancel the request manually.');
    }
}
