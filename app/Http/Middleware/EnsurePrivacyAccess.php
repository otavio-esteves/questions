<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePrivacyAccess
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // A conta de teste pode pedir a própria exclusão após confirmar a senha.
        if (config('questions.preview_papers') && $request->routeIs('privacy.index', 'privacy.erase')) {
            return $next($request);
        }

        return (new EnsureEmailIsVerified)->handle($request, $next);
    }
}
