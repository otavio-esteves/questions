<?php

namespace App\Http;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Carbon;

final class ActiveAccountSessionHandler extends DatabaseSessionHandler
{
    protected function expired($session): bool
    {
        if (isset($session->user_id, $session->last_activity) && config('questions.preview_papers')) {
            return $session->last_activity < Carbon::now()->subMinutes((int) config('session.account_lifetime'))->getTimestamp();
        }

        return parent::expired($session);
    }

    public function write($sessionId, $data): bool
    {
        $owner = $this->container->make(Guard::class)->user();
        if ($owner === null) {
            return parent::write($sessionId, $data);
        }

        return $this->connection->transaction(function () use ($owner, $sessionId, $data): bool {
            // StartSession saves the response after the account action has released its lock.
            $user = $this->connection->table('users')->where('id', $owner->getAuthIdentifier())
                ->sharedLock()->first(['account_status', 'password']);
            if ($user?->account_status !== 'active' || $user->password !== $owner->getAuthPassword()) {
                return true;
            }

            return parent::write($sessionId, $data);
        });
    }
}
