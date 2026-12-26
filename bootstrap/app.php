<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RestrictPublicPreview;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(prepend: [RestrictPublicPreview::class], append: [EnsureActiveAccount::class, ContentSecurityPolicy::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (QueryException $exception): ?bool {
            if (! app()->isProduction()) {
                return null;
            }

            Log::error('Falha ao consultar o PostgreSQL', [
                'sqlstate' => (string) $exception->getCode(),
                'route' => app()->runningInConsole() ? null : request()->route()?->getName(),
            ]);

            return false;
        });
    })
    ->create();
