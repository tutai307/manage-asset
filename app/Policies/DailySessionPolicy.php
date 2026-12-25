<?php

namespace App\Policies;

use App\Models\CurriculumUnit;
use App\Models\DailySession;
use App\Models\User;

class DailySessionPolicy
{
    /**
     * Students practise their own grade; staff may try any unit to see what students get.
     */
    public function create(User $user, CurriculumUnit $unit): bool
    {
        $grade = $user->currentGrade();

        return $user->role->canTeach() || $grade === null || $unit->grade === $grade;
    }

    public function view(User $user, DailySession $session): bool
    {
        return $session->user_id === $user->id;
    }

    public function answer(User $user, DailySession $session): bool
    {
        return $session->user_id === $user->id;
    }
}
