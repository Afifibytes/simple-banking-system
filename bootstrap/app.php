<?php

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
        // Enable stateful API authentication for same-domain requests
        $middleware->statefulApi();

        // Register global middleware
        $middleware->append(\App\Http\Middleware\AssignRequestId::class);

        // Register admin middleware alias
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);
    })
    ->withProviders([
        \App\Providers\RepositoryServiceProvider::class,
    ])
    ->withExceptions(function (Exceptions $exceptions) {
        // Register custom exception reporting
        $exceptions->reportable(function (\Throwable $e) {
            $request = request();

            $context = [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ];

            if (auth()->check()) {
                $context['user_id'] = auth()->id();
                $context['user_email'] = auth()->user()->email;
            }

            if ($request->attributes->has('request_id')) {
                $context['request_id'] = $request->attributes->get('request_id');
            }

            \Illuminate\Support\Facades\Log::withContext($context)->error('Exception occurred', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
        });
    })->create();

