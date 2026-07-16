<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetBikubeLocale::class,
            \App\Http\Middleware\TranslateAdminUi::class,
            \App\Http\Middleware\RegisterCustomerSession::class,
        ]);
        $middleware->alias([
            'approved.worker' => \App\Http\Middleware\EnsureApprovedWorker::class,
            'admin.operator' => \App\Http\Middleware\EnsureAdminOperator::class,
        ]);
        // Anyone hitting the private applicant portal without a session almost
        // always means "I have not applied yet" -- send them to the public
        // application form instead of a bare, unexplained login screen.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('worker/applicant') || $request->is('worker/applicant/*')) {
                return route('public.workers.apply');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('account/api/*') || $request->is('theme-palette/*'),
        );
    })->create();
