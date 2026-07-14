<?php
namespace App\Http\Middleware;
use App\Models\CustomerSession; use Closure; use Illuminate\Http\Request; use Symfony\Component\HttpFoundation\Response;
class EnsureCustomerSessionIsActive { public function handle(Request $request, Closure $next): Response { if (!$request->user() || !$request->hasSession()) return $next($request); $row=CustomerSession::query()->where('user_id',$request->user()->id)->where('session_id_hash',hash('sha256',$request->session()->getId()))->first(); if ($row?->revoked_at) { $row->delete(); auth()->logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); abort(401,'This session has been revoked. Please sign in again.'); } return $next($request); } }
