<?php

namespace App\Filament\Pages;

use App\Http\Controllers\Mcp\McpGatewayController;
use App\Models\McpCallLog;
use App\Settings\OperationsSettings;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class McpControlCenter extends AdminOsModulePage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationLabel = 'MCP Control Center';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'MCP Control Center';

    protected string $view = 'filament.pages.mcp-control-center';

    public function getModuleKey(): string
    {
        return 'system';
    }

    public function getCanManageProperty(): bool
    {
        return (bool) auth()->user()?->can('admin.mcp.manage');
    }

    public function toggleGatewayEnabled(): void
    {
        abort_unless($this->canManage, 403);

        $settings = app(OperationsSettings::class);
        $settings->mcp_gateway_enabled = ! $settings->mcp_gateway_enabled;
        $settings->save();

        activity()->causedBy(auth()->user())
            ->withProperties(['value' => $settings->mcp_gateway_enabled])
            ->event('mcp_control_center.gateway_toggled')
            ->log('MCP gateway runtime kill-switch toggled');

        Notification::make()
            ->title('MCP gateway is now '.($settings->mcp_gateway_enabled ? 'enabled' : 'disabled').' (runtime switch)')
            ->success()
            ->send();
    }

    public function revokeToken(int $tokenId): void
    {
        abort_unless($this->canManage, 403);

        $token = PersonalAccessToken::find($tokenId);
        if (! $token || ! in_array(config('bikube-next.mcp_read_token_ability'), $token->abilities ?? [], true)) {
            abort(404);
        }

        activity()->causedBy(auth()->user())
            ->withProperties(['token_id' => $token->id, 'token_name' => $token->name, 'tokenable_type' => $token->tokenable_type, 'tokenable_id' => $token->tokenable_id])
            ->event('mcp_control_center.token_revoked')
            ->log('MCP read token revoked');

        $token->delete();

        Notification::make()->title('Token revoked')->success()->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(OperationsSettings::class);
        $ability = config('bikube-next.mcp_read_token_ability');

        $tokens = PersonalAccessToken::query()
            ->whereJsonContains('abilities', $ability)
            ->with('tokenable')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PersonalAccessToken $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'owner' => $t->tokenable?->name ?? ('#'.$t->tokenable_id),
                'abilities' => $t->abilities,
                'created_at' => $t->created_at,
                'expires_at' => $t->expires_at,
                'last_used_at' => $t->last_used_at,
                'is_expired' => (bool) ($t->expires_at && $t->expires_at->isPast()),
            ])->all();

        $callLogs = McpCallLog::query()
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(fn (McpCallLog $l) => [
                'id' => $l->id,
                'token_name' => $l->token_name,
                'caller' => $l->caller?->name ?? ($l->caller_id ? '#'.$l->caller_id : '—'),
                'route_name' => $l->route_name,
                'resource' => $l->resource_type ? $l->resource_type.' #'.$l->resource_id : null,
                'status_code' => $l->status_code,
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at,
            ])->all();

        return [
            'can_manage' => $this->canManage,
            'config_enabled' => (bool) config('bikube-next.mcp_gateway_enabled'),
            'settings_enabled' => $settings->mcp_gateway_enabled,
            'effectively_enabled' => (bool) config('bikube-next.mcp_gateway_enabled') && $settings->mcp_gateway_enabled,
            'ability' => $ability,
            'manifest' => McpGatewayController::describe(),
            'tokens' => $tokens,
            'active_token_count' => count(array_filter($tokens, fn ($t) => ! $t['is_expired'])),
            'call_logs' => $callLogs,
            'metrics' => [
                'calls_total' => McpCallLog::count(),
                'calls_denied' => McpCallLog::where('status_code', '>=', 400)->count(),
                'calls_24h' => McpCallLog::where('created_at', '>=', now()->subDay())->count(),
            ],
        ];
    }
}
