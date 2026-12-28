<?php

namespace App\Http\Middleware;

use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class LockFortifyAccount
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('questions.public_preview') && $request->routeIs('login.store', 'register.store')) {
            $request->merge(['remember' => false]);
        }

        if ($request->routeIs('login.store', 'password.email', 'password.update')) {
            return $this->byEmail($request, $next);
        }

        if ($request->routeIs('two-factor.login', 'two-factor.login.store')) {
            return DB::transaction(function () use ($request, $next): Response {
                $user = User::query()->whereKey($request->session()->get('login.id'))->lockForUpdate()->first();
                if (! $user?->canSignIn()) {
                    $request->session()->forget(['login.id', 'login.remember']);

                    return to_route('login');
                }

                return $next($request);
            });
        }

        $actor = $request->user();
        if (! $actor instanceof User || ! $request->routeIs('verification.verify', 'verification.send', 'two-factor.*', 'logout')) {
            return $next($request);
        }

        return DB::transaction(function () use ($actor, $request, $next): Response {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->first();
            abort_unless($user?->isActive(), 403);
            $actor->setRawAttributes($user->getAttributes(), true);

            return $next($request);
        });
    }

    /** @param Closure(Request): Response $next */
    private function byEmail(Request $request, Closure $next): Response
    {
        $email = $request->input('email');
        if (! is_string($email) || $email === '') {
            return $next($request);
        }

        return DB::transaction(function () use ($request, $next, $email): Response {
            $user = User::query()->where('email', $email)->lockForUpdate()->first();
            if ($request->routeIs('login.store') || $user?->canResetPassword()) {
                return $next($request);
            }

            if ($request->routeIs('password.email')) {
                $request->validate(['email' => ['required', 'email']]);

                return (new Timebox)->call(
                    fn () => (new PasswordResetLinkResponse)->toResponse($request),
                    (int) config('auth.timebox_duration', 200000),
                );
            }

            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        });
    }
}
