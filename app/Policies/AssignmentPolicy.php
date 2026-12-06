<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AssignmentPolicy
{
    /**
     * Results are seen by everyone who may see the class's progress, homeroom teachers included.
     */
    public function view(User $user, Assignment $assignment): bool
    {
        return Gate::forUser($user)->allows('viewProgress', $assignment->classroom);
    }

    /**
     * Withdrawing an assignment is teaching the class.
     */
    public function delete(User $user, Assignment $assignment): bool
    {
        return Gate::forUser($user)->allows('teach', $assignment->classroom);
    }
}
