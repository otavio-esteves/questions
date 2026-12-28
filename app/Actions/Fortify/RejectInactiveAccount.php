<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class RejectInactiveAccount
{
    public function handle(Request $request, Closure $next): mixed
    {
        $email = $request->input('email');
        $user = is_string($email) ? User::query()->where('email', $email)->first(['account_status', 'role']) : null;
        if ($user !== null && ! $user->canSignIn()) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $next($request);
    }
}
