<?php

namespace App\Study;

use App\Models\GuestActor;
use App\Models\StudySession;
use App\Models\User;

final readonly class StudyActor
{
    private function __construct(public ?int $userId, public ?int $guestId) {}

    public static function forUser(User $user): self
    {
        abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);

        return new self($user->id, null);
    }

    public static function forGuest(GuestActor $guest): self
    {
        abort_if($guest->expires_at->isPast(), 404);

        return new self(null, $guest->id);
    }

    public function lock(): void
    {
        if ($this->userId !== null) {
            $user = User::query()->whereKey($this->userId)->lockForUpdate()->firstOrFail();
            abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);

            return;
        }

        $guest = GuestActor::query()->whereKey($this->guestId)->lockForUpdate()->firstOrFail();
        abort_if($guest->expires_at->isPast(), 404);
    }

    public function owns(StudySession $session): bool
    {
        return $session->user_id === $this->userId && $session->guest_actor_id === $this->guestId;
    }

    public function key(): string
    {
        return $this->userId === null ? 'guest:'.$this->guestId : 'user:'.$this->userId;
    }
}
