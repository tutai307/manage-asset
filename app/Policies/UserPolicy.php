<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function manageTeachers(User $user): bool
    {
        return $user->role->seesEverything();
    }

    /**
     * Only students have a learning companion and a level; staff hear the default voice.
     */
    public function chooseCompanion(User $user, User $target): bool
    {
        return $user->is($target) && ! $user->role->canTeach();
    }

    public function resetTeacherPassword(User $user, User $target): bool
    {
        return $user->role->seesEverything() && $target->role === UserRole::Teacher;
    }
}
