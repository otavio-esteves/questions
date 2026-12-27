<?php

namespace App\Study;

use App\Models\GuestActor;
use App\Models\QuestionRevision;
use App\Models\StudySession;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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

    /** @return Builder<StudySession> */
    public function sessions(): Builder
    {
        return StudySession::query()->where('user_id', $this->userId)->where('guest_actor_id', $this->guestId);
    }

    /** @return Collection<int, StudySession> */
    public function activeSessions(?string $mode = null): Collection
    {
        $current = QuestionRevision::query()->studyAccess()
            ->where('question_revisions.status', 'published')->where('question_revisions.validity', 'valid')
            ->where('question_revisions.access', 'readable')->whereRelation('question', 'visibility', 'active')
            ->join('session_items', 'session_items.revision_id', '=', 'question_revisions.id')
            ->whereColumn('session_items.session_id', 'study_sessions.id')
            ->whereColumn('session_items.position', 'study_sessions.cursor');
        $label = (clone $current)->selectRaw("coalesce(import_metadata->'source'->>'exam', taxonomy_snapshot->'topic'->>'label')");
        $number = $current->where('origin', 'official_exam')->selectRaw("import_metadata->'source'->>'number'");

        return $this->sessions()->where('status', 'active')
            ->when($this->userId === null && ! config('questions.preview_papers'), fn ($query) => $query->where('mode', 'practice'))
            ->when($mode !== null, fn ($query) => $query->where('mode', $mode))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->select('study_sessions.*')->selectSub($label, 'current_label')->selectSub($number, 'current_number')
            ->latest('id')->limit(11)->get();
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
