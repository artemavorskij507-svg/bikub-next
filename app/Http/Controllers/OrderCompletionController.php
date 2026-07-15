<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Services\Orders\OrderCompletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class OrderCompletionController extends Controller
{
    public function submit(Request $request, Order $order, OrderCompletionService $service): RedirectResponse
    {
        $isFinalProof = $request->input('proof_type', 'text') === 'text';

        $data = $request->validate([
            'worker_note' => $isFinalProof ? 'required|string|max:5000' : 'nullable|string|max:5000',
            'proof_type' => ['nullable', 'string', 'in:text,photo_pickup,photo_receipt,photo_substitution,photo_delivery,photo_damage,photo_dispute'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'idempotency_key' => ['nullable', 'string', 'max:191'],
        ]);

        $service->submitProof($order, $request->user(), $data);

        return back()->with('status', 'Completion proof submitted. Waiting for customer confirmation.');
    }

    public function accept(Request $request, OrderCompletionProof $proof, OrderCompletionService $service): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['note' => 'nullable|string|max:2000']);
        $accepted = $service->acceptByCustomer($proof, $request->user(), $data['note'] ?? null);

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $accepted->id, 'status' => $accepted->status]]);
        }

        return back()->with('status', 'Completion proof accepted. Payment and payout remain separate.');
    }

    public function dispute(Request $request, OrderCompletionProof $proof, OrderCompletionService $service): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:5000']);
        $disputed = $service->disputeByCustomer($proof, $request->user(), $data['reason']);
        $ticketId = $disputed->metadata['support_ticket_id'] ?? null;

        if ($request->expectsJson()) {
            return response()->json(['data' => [
                'id' => $disputed->id,
                'status' => $disputed->status,
                'supportTicketId' => $ticketId,
            ]]);
        }

        return redirect()->route('account.support.show', $ticketId)
            ->with('status', 'Completion dispute recorded and support ticket created.');
    }
}
