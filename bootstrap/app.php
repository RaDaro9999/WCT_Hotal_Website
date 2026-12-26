<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    // Configure application routes (web, console, and health check endpoint)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Register custom middleware aliases
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            // Allows using 'role:admin', 'role:admin,owner', etc. in routes
            'role' => RoleMiddleware::class,
        ]);
    })
    // Configure exception handling (return JSON for API routes or JSON requests)
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
