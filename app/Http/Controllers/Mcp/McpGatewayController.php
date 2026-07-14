<?php

namespace App\Http\Controllers\Mcp;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Orders\OrderTruth;
use Illuminate\Http\Request;

/**
 * Read-only MCP gateway (Stage 5, TREK pattern adoption). Deliberately narrow:
 * one Resource (order lifecycle truth), no Tools (no write actions) this
 * phase - matches TREK's own confirmed Resources(read-only)/Tools(read-write)
 * separation and the master task's "read-only first, deny-by-default" rule.
 *
 * Every response is authorized twice: the Sanctum token must carry the
 * mcp:read ability, and the token owner must independently pass the same
 * OrderPolicy the admin UI already enforces - the gateway invents no new
 * authorization path.
 */
class McpGatewayController extends Controller
{
    public function manifest(Request $request): array
    {
        $this->authorizeMcpRead($request);

        return [
            'protocol' => 'bikube-mcp-read-only-v1',
            'resources' => [
                [
                    'name' => 'order',
                    'uri_template' => '/mcp/resources/orders/{order}',
                    'description' => 'Server-authoritative order lifecycle truth (OrderTruth). No PII.',
                ],
            ],
            'tools' => [],
        ];
    }

    public function showOrder(Request $request, Order $order): array
    {
        $this->authorizeMcpRead($request);
        abort_unless($request->user()->can('view', $order), 403);

        return [
            'resource' => 'order',
            'order_number' => $order->order_number,
            'data' => OrderTruth::for($order)->toArray(),
        ];
    }

    private function authorizeMcpRead(Request $request): void
    {
        abort_unless($request->user()?->tokenCan(config('bikube-next.mcp_read_token_ability')) ?? false, 403);
    }
}
