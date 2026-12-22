<?php

use App\Http\Middleware\AuthenticateHubToken;
use App\Http\Middleware\AuthenticateHubWebSession;
use App\Http\Middleware\RequireHubRole;
use App\Http\Middleware\RequireHubWebRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'hub.auth' => AuthenticateHubToken::class,
            'hub.role' => RequireHubRole::class,
            'hub.web' => AuthenticateHubWebSession::class,
            'hub.web.role' => RequireHubWebRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
