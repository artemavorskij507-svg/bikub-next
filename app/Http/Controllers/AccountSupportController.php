<?php

namespace App\Http\Controllers;

use App\Models\{Order, SupportTicket};
use App\Services\Account\CustomerOwnershipService;
use App\Services\Support\SupportTicketService;
use Illuminate\Http\Request;

class AccountSupportController extends Controller
{
    private const CUSTOMER_REPLYABLE_STATUSES = [
        'open',
        'in_progress',
        'pending_customer',
        'pending_worker',
        'pending_internal',
        'escalated',
    ];

    public function index(Request $request)
    {
        $tickets = SupportTicket::query()
            ->where('customer_id', $request->user()->id)
            ->where('visibility', 'customer_visible')
            ->latest('updated_at')
            ->latest('id')
            ->get();

        return view('support.index', ['tickets' => $tickets, 'portal' => 'account']);
    }

    public function create(Request $request)
    {
        $order = $request->filled('order_id')
            ? Order::query()->where('customer_id', $request->user()->id)->findOrFail($request->integer('order_id'))
            : null;

        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->latest('created_at')
            ->limit(50)
            ->get(['id', 'order_number', 'status', 'created_at']);

        return view('support.create', ['order' => $order, 'orders' => $orders]);
    }

    public function store(Request $request, SupportTicketService $service)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:255',
            'summary' => 'required|string|max:5000',
            'order_id' => 'nullable|integer',
            'category' => 'required|string|in:order_issue,delivery_issue,payment_issue,customer_question,account_access,other',
        ]);
        $order = filled($data['order_id'] ?? null)
            ? Order::query()->where('customer_id', $request->user()->id)->findOrFail($data['order_id'])
            : null;
        $ticket = $service->createTicket([
            'subject' => $data['subject'],
            'summary' => $data['summary'],
            'customer_id' => $request->user()->id,
            'order_id' => $order?->id,
            'category' => $order ? 'order_issue' : $data['category'],
            'priority' => 'normal',
            'source' => 'account',
            'visibility' => 'customer_visible',
        ], $request->user());
        $service->addMessage($ticket, [
            'body' => $data['summary'],
            'message_type' => 'public_reply',
            'visibility' => 'customer_visible',
            'author_type' => 'customer',
        ], $request->user());

        if ($request->wantsJson()) {
            return response()->json(['data' => [
                'id' => $ticket->id,
                'number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'canReply' => true,
                'href' => route('account.app', ['customerOsPath' => 'support/'.$ticket->id]),
            ]], 201);
        }

        return redirect()->route('account.support.show', $ticket);
    }

    public function show(Request $request, SupportTicket $ticket, CustomerOwnershipService $ownership)
    {
        $this->authorizeCustomerTicket($request, $ticket, $ownership);
        $ticket->load([
            'messages' => fn ($query) => $query
                ->where('visibility', 'customer_visible')
                ->oldest('created_at')
                ->oldest('id'),
        ]);

        return view('support.show', ['ticket' => $ticket, 'portal' => 'account']);
    }

    public function reply(
        Request $request,
        SupportTicket $ticket,
        SupportTicketService $service,
        CustomerOwnershipService $ownership,
    ) {
        $this->authorizeCustomerTicket($request, $ticket, $ownership);
        abort_unless(
            self::customerCanReply($ticket),
            422,
            'This ticket is not accepting replies.',
        );
        $data = $request->validate(['body' => 'required|string|max:10000']);
        $message = $service->addMessage($ticket, [
            ...$data,
            'message_type' => 'public_reply',
            'visibility' => 'customer_visible',
            'author_type' => 'customer',
        ], $request->user());

        if ($request->wantsJson()) {
            return response()->json(['data' => [
                'id' => $message->id,
                'body' => $message->body,
                'author' => 'customer',
                'createdAt' => $message->created_at?->toIso8601String(),
                'canReply' => true,
                'href' => route('account.app', ['customerOsPath' => 'support/'.$ticket->id]),
            ]]);
        }

        return back();
    }

    public static function customerCanReply(SupportTicket $ticket): bool
    {
        return in_array($ticket->status, self::CUSTOMER_REPLYABLE_STATUSES, true);
    }

    private function authorizeCustomerTicket(
        Request $request,
        SupportTicket $ticket,
        CustomerOwnershipService $ownership,
    ): void {
        abort_unless(
            $ticket->visibility === 'customer_visible'
                && $ownership->canViewSupportTicket($request->user(), $ticket),
            404,
        );
    }
}
