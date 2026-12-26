<?php

namespace App\Study;

use App\Models\GuestActor;
use App\Models\StudySession;
use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class StudyActor
{
    private function __construct(public ?int $userId, public ?int $guestId, public ?CarbonImmutable $guestExpiresAt = null) {}

    public static function forUser(User $user): self
    {
        abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);

        return new self($user->id, null);
    }

    public static function forGuest(GuestActor $guest): self
    {
        abort_unless($guest->expires_at->isFuture(), 404);

        return new self(null, $guest->id, $guest->expires_at);
    }

    public function lock(): ?CarbonImmutable
    {
        if ($this->userId !== null) {
            $user = User::query()->whereKey($this->userId)->lockForUpdate()->firstOrFail();
            abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);

            return null;
        }

        $guest = GuestActor::query()->whereKey($this->guestId)->lockForUpdate()->firstOrFail();
        abort_unless($guest->expires_at->isFuture(), 404);

        return $guest->expires_at;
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
