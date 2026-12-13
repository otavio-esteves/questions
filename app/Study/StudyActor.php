<?php

namespace App\Study;

use App\Models\GuestActor;
use App\Models\StudySession;
use App\Models\User;
use Illuminate\Http\Request;

final readonly class StudyActor
{
    private const SESSION_KEY = 'study_guest_token';

    private function __construct(public ?int $userId, public ?int $guestId) {}

    public static function forUser(User $user): self
    {
        abort_unless($user->hasVerifiedEmail() && $user->isActive(), 403);

        return new self($user->id, null);
    }

    public static function fromRequest(Request $request, bool $create = false): self
    {
        $user = $request->user();
        if ($user instanceof User && $user->hasVerifiedEmail()) {
            return self::forUser($user);
        }

        $token = $request->session()->get(self::SESSION_KEY);
        $guest = is_string($token) ? GuestActor::query()->where('secret_hash', hash('sha256', $token))->first() : null;

        if ($guest === null || $guest->expires_at->isPast()) {
            abort_unless($create, 404);
            $token = bin2hex(random_bytes(32));
            $guest = new GuestActor;
            $guest->forceFill(['secret_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7)])->save();
            $request->session()->put(self::SESSION_KEY, $token);
        }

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
