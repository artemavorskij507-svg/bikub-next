<?php

namespace App\Http\Controllers\Mcp;

use App\Http\Controllers\Controller;
use App\Models\McpCallLog;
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
 *
 * Stage J adds a per-call audit log (mcp_call_logs) for every call that
 * reaches a resolved token (403s and 200s - a missing/invalid bearer token
 * never reaches here at all, handled entirely by EnsureMcpGatewayEnabled
 * before any caller identity exists to log).
 */
class McpGatewayController extends Controller
{
    /**
     * Static, auth-free description of what this gateway exposes - shared
     * between the real manifest() endpoint and the admin Control Center page
     * so the two can never drift out of sync with each other.
     */
    public static function describe(): array
    {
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

    public function manifest(Request $request): array
    {
        $this->authorizeMcpRead($request);
        $this->logCall($request, 200, null, null);

        return self::describe();
    }

    public function showOrder(Request $request, Order $order): array
    {
        $this->authorizeMcpRead($request, $order->id);

        if (! $request->user()->can('view', $order)) {
            $this->logCall($request, 403, 'order', (string) $order->id);
            abort(403);
        }

        $this->logCall($request, 200, 'order', (string) $order->id);

        return [
            'resource' => 'order',
            'order_number' => $order->order_number,
            'data' => OrderTruth::for($order)->toArray(),
        ];
    }

    private function authorizeMcpRead(Request $request, ?string $resourceId = null): void
    {
        if (! ($request->user()?->tokenCan(config('bikube-next.mcp_read_token_ability')) ?? false)) {
            $this->logCall($request, 403, $resourceId ? 'order' : null, $resourceId);
            abort(403);
        }
    }

    private function logCall(Request $request, int $status, ?string $resourceType, ?string $resourceId): void
    {
        $accessToken = $request->user()?->currentAccessToken();
        $tokenable = $request->user();

        McpCallLog::create([
            'token_id' => $accessToken?->id,
            'token_name' => $accessToken?->name,
            'caller_type' => $tokenable ? get_class($tokenable) : null,
            'caller_id' => $tokenable?->getKey(),
            'route_name' => $request->route()?->getName() ?? $request->path(),
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'status_code' => $status,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
