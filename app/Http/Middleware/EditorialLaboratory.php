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

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::enabled(), 404);
        $actor = $request->user();
        $requiresMfa = ! app()->environment('testing') || config('questions.editorial_mfa_in_tests') === true;
        if ($requiresMfa && $actor instanceof User && $actor->editorial_identity !== null) {
            $proof = $actor->twoFactorProof();
            $confirmed = $request->session()->get(User::MFA_SESSION_KEY);
            if ($proof === null || ! is_string($confirmed) || ! hash_equals($proof, $confirmed)) {
                return redirect()->route('security.index')->with('editorial_access_notice', $proof === null
                    ? __('Ative a verificação em duas etapas para acessar o editorial.')
                    : __('Entre novamente com seu código de verificação para acessar o editorial.'));
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
