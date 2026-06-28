<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdminOperator
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user?->can('admin.dispatch.view')) {
            return $next($request);
        }

        abort_if($user?->workerProfile?->status === 'approved', 403, 'Worker accounts cannot access Admin Operations data.');

        return $next($request);
    }
}
