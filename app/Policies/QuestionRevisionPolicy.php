<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\QuestionRevision;
use App\Models\User;

class QuestionRevisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasVerifiedEmail() && $user->editorial_identity !== null && $user->role !== UserRole::Student;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->role === UserRole::Author;
    }

    public function import(User $user): bool
    {
        return $user->role === UserRole::Admin && $this->viewAny($user);
    }

    public function view(User $user, QuestionRevision $revision): bool
    {
        if (! $this->viewAny($user) || $revision->access !== 'readable' || $revision->question?->visibility !== 'active') {
            return false;
        }

        return match ($user->role) {
            UserRole::Author => $this->owns($user, $revision),
            UserRole::Reviewer => in_array($revision->status, ['in_review', 'approved', 'published'], true),
            UserRole::Admin => $this->owns($user, $revision) || in_array($revision->status, ['approved', 'published'], true),
            UserRole::Student => false,
        };
    }

    public function update(User $user, QuestionRevision $revision): bool
    {
        return ($this->create($user) || $this->import($user)) && $this->owns($user, $revision) && $this->view($user, $revision);
    }

    public function review(User $user, QuestionRevision $revision): bool
    {
        return $user->role === UserRole::Reviewer
            && $this->view($user, $revision)
            && $revision->author_id !== $user->id
            && $revision->author_identity !== $user->editorial_identity;
    }

    public function publish(User $user, QuestionRevision $revision): bool
    {
        return $user->role === UserRole::Admin && $this->view($user, $revision);
    }

    public function revise(User $user, QuestionRevision $revision): bool
    {
        return ($this->update($user, $revision) || $this->publish($user, $revision)) && $revision->status === 'published';
    }

    public function restrict(User $user, QuestionRevision $revision): bool
    {
        return $this->import($user) && $revision->status === 'published';
    }

    private function owns(User $user, QuestionRevision $revision): bool
    {
        return $revision->author_id === $user->id && $revision->author_identity === $user->editorial_identity;
    }
}
