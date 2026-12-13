<?php

namespace App\Http;

use Illuminate\Session\DatabaseSessionHandler;

final class ActiveAccountSessionHandler extends DatabaseSessionHandler
{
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
