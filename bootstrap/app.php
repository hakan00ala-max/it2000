<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // bank gateways POST back to us without a CSRF token
        $middleware->validateCsrfTokens(except: ['payment/callback/*']);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // suspended / deleted customers lose their session at once
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureCustomerActive::class);
        // "closed for an update" page for visitors, switched from the admin dashboard
        $middleware->appendToGroup('web', \App\Http\Middleware\MaintenanceGate::class);
        // ...before route-model binding, so a missing product shows the same page instead of a 404
        $middleware->prependToPriorityList(before: \Illuminate\Routing\Middleware\SubstituteBindings::class, prepend: \App\Http\Middleware\MaintenanceGate::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
