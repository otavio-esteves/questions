<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    /** @param array<string, mixed> $input */
    public function reset(User $user, array $input): void
    {
        $data = Validator::make($input, [
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ])->validate();

        DB::transaction(function () use ($user, $data): void {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->first();
            if (! $locked?->canResetPassword() || $locked->email !== $user->email) {
                throw ValidationException::withMessages(['email' => __('passwords.token')]);
            }

            $user->setRawAttributes($locked->getAttributes(), true);
            $user->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }, 3);
    }
}
