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
        if (is_string($email) && User::query()->where('email', $email)->where('account_status', '<>', 'active')->exists()) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $next($request);
    }
}
