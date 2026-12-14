<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EditorialLaboratory
{
    public static function enabled(): bool
    {
        return app()->environment(['local', 'testing']) || config('questions.editorial_enabled') === true;
    }

    public static function hasMfaProof(Request $request, User $actor): bool
    {
        if (app()->environment('testing') && config('questions.editorial_mfa_in_tests') !== true) {
            return true;
        }

        $proof = $actor->twoFactorProof();
        $confirmed = $request->session()->get(User::MFA_SESSION_KEY);

        return $proof !== null && is_string($confirmed) && hash_equals($proof, $confirmed);
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::enabled(), 404);
        $actor = $request->user();
        if ($actor instanceof User && $actor->editorial_identity !== null && ! self::hasMfaProof($request, $actor)) {
            return redirect()->route('security.index')->with('editorial_access_notice', $actor->twoFactorProof() === null
                ? __('Ative a verificação em duas etapas para acessar o editorial.')
                : __('Entre novamente com seu código de verificação para acessar o editorial.'));
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
