<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

final class QuestionReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasVerifiedEmail() && $user->editorial_identity !== null
            && in_array($user->role, [UserRole::Reviewer, UserRole::Admin], true);
    }
}
