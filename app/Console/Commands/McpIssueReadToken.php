<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Mints a Sanctum token scoped to mcp:read only. Deliberately CLI-only - no
 * HTTP endpoint exists to self-issue a token, so obtaining one always
 * requires shell access to the server (operator action), not a click in the
 * admin UI. Restricted to users holding a whitelisted admin role so a
 * customer/worker account can never be handed an MCP token by mistake.
 */
class McpIssueReadToken extends Command
{
    protected $signature = 'mcp:issue-read-token {user_id : ID of the admin user to issue the token for} {--days=90 : Expiry in days from now}';

    protected $description = 'Issue an mcp:read-scoped Sanctum token for the read-only MCP gateway.';

    public function handle(): int
    {
        $user = User::find($this->argument('user_id'));

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $allowedRoles = ['owner', 'admin', 'dispatcher', 'finance', 'support'];
        if (! $user->hasAnyRole($allowedRoles)) {
            $this->error('Refusing to issue an MCP token: user does not hold one of the whitelisted admin roles ('.implode(', ', $allowedRoles).').');

            return self::FAILURE;
        }

        $ability = config('bikube-next.mcp_read_token_ability');
        $expiresAt = now()->addDays((int) $this->option('days'));
        $token = $user->createToken('mcp-read-'.now()->toDateString(), [$ability], $expiresAt);

        $this->info("Token issued (shown once, not recoverable afterwards), expires {$expiresAt->toDateString()}:");
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
