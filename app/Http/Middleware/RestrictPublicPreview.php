<?php

namespace App\Http\Middleware;

use App\Models\GuestActor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictPublicPreview
{
    public static function passwordResetAvailable(): bool
    {
        return ! config('questions.public_preview') || (config('questions.preview_password_reset')
            && ! in_array(config('mail.default'), ['array', 'log'], true));
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('questions.public_preview')) {
            if (config('questions.preview_papers')) {
                // A sessão de visitante precisa sobreviver ao intervalo entre dois estudos.
                config([
                    'session.account_lifetime' => config('session.account_lifetime', config('session.lifetime')),
                    'session.account_expire_on_close' => config('session.account_expire_on_close', config('session.expire_on_close')),
                    'session.lifetime' => GuestActor::LIFETIME_MINUTES,
                    'session.expire_on_close' => false,
                ]);
                if ($request->routeIs('verification.notice')) {
                    return to_route('account');
                }
                if ($request->routeIs('exam.*', 'login', 'login.store', 'register', 'register.store', 'logout',
                    'password.confirm', 'password.confirm.store',
                    'two-factor.*', 'account', 'account.settings', 'security.index', 'privacy.index', 'privacy.erase',
                    'study.history', 'study.performance', 'study.bookmarks*', 'study.errors*', 'review.*')
                    || (self::passwordResetAvailable() && $request->routeIs('password.request', 'password.email', 'password.reset', 'password.update'))) {
                    return $next($request);
                }
            }

            abort_unless($request->routeIs('home', 'study.selection', 'study.activity', 'catalog.index', 'paper.index', 'paper.edition',
                'practice.*', 'study.media', 'livewire.update', 'default-livewire.update'), 404);
        }

        return $next($request);
    }
}
