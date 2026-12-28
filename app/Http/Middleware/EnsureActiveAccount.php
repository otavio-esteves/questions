<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureActiveAccount
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && ! $user->canSignIn()) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403);
        }

        $response = $next($request);
        if (config('questions.preview_papers') && $request->user() instanceof User) {
            config([
                'session.lifetime' => config('session.account_lifetime'),
                'session.expire_on_close' => config('session.account_expire_on_close'),
            ]);
        }

        return $response;
    }
}
