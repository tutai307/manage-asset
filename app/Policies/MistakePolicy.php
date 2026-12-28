<?php

namespace App\Policies;

use App\Models\Mistake;
use App\Models\User;

class MistakePolicy
{
    /**
     * Only students keep a notebook. Teachers see their class's mistakes as counts
     * (ClassroomPolicy::viewProgress), never a student's own notebook.
     */
    public function viewAny(User $user): bool
    {
        return ! $user->role->canTeach();
    }

    public function review(User $user, Mistake $mistake): bool
    {
        return $mistake->user_id === $user->id;
    }
}
