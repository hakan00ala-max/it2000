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
        // view-only rule while an admin is signed in as someone else, then the "we are updating" page
        $middleware->appendToGroup('web', \App\Http\Middleware\GuardImpersonation::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\CheckMaintenance::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
