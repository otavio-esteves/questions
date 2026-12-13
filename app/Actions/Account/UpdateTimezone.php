<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class UpdateTimezone
{
    public function handle(User $actor, string $timezone): void
    {
        Validator::validate(['timezone' => $timezone], ['timezone' => ['required', 'string', 'timezone']]);

        DB::transaction(function () use ($actor, $timezone): void {
            $user = User::query()->whereKey($actor->id)->lockForUpdate()->first();
            abort_unless($user?->isActive() && $user->hasVerifiedEmail(), 403);

            $user->forceFill(['timezone' => $timezone])->save();
        }, 3);
    }
}
