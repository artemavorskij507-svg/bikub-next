<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deny-by-default gate for the MCP read-only gateway.
 *
 * Deliberately does NOT use the standard 'auth:sanctum' guard: Sanctum's
 * default Guard (vendor/laravel/sanctum/src/Guard.php) checks config(
 * 'sanctum.guard', 'web') FIRST and, if the caller already has an
 * authenticated web session (eg. an admin with the Filament panel open in
 * another tab), silently swaps in an unlimited-ability TransientToken -
 * completely bypassing any mcp:read ability restriction on a manually issued
 * token. For a gateway that must stay deny-by-default even to an
 * already-logged-in admin, that fallback is a real authorization bypass, so
 * this middleware performs its own explicit bearer-token-only lookup instead
 * and never consults the web session guard at all.
 */
class EnsureMcpGatewayEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('bikube-next.mcp_gateway_enabled'), 404);

        $plainTextToken = $request->bearerToken();
        abort_if(blank($plainTextToken), 401);

        $accessToken = PersonalAccessToken::findToken($plainTextToken);
        abort_unless(
            $accessToken && (! $accessToken->expires_at || ! $accessToken->expires_at->isPast()) && $accessToken->tokenable,
            401
        );

        // Sanctum's own guard stamps last_used_at on every authenticated
        // request; our manual lookup bypasses that guard entirely, so we
        // replicate the stamp here - otherwise a CLI-issued token would have
        // no audit trail of whether/when it's actually being used.
        $accessToken->forceFill(['last_used_at' => now()])->save();

        $request->setUserResolver(fn () => $accessToken->tokenable->withAccessToken($accessToken));

        return $next($request);
    }
}
