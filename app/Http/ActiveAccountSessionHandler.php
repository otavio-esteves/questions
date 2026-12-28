<?php

namespace App\Http;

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
        $owner = $this->userId();
        if ($owner === null) {
            return parent::write($sessionId, $data);
        }

        return $this->connection->transaction(function () use ($owner, $sessionId, $data): bool {
            // StartSession saves the response after the account action has released its lock.
            $user = $this->connection->table('users')->where('id', $owner)->sharedLock()->first(['account_status']);
            if ($user?->account_status !== 'active') {
                return true;
            }

            return parent::write($sessionId, $data);
        });
    }
}
