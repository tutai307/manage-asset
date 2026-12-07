<?php

namespace App\Policies;

use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Models\Classroom;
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

    /**
     * A student's badge profile: the student, their classmates, and the staff of their classes.
     * It shows the companion, the learning streak and badges only, never marks.
     */
    public function viewProfile(User $user, User $target): bool
    {
        if ($target->role->canTeach()) {
            return false;
        }

        if ($user->is($target) || $user->role->seesEverything()) {
            return true;
        }

        if ($user->role->canTeach()) {
            return Classroom::query()->visibleTo($user)->whereHas('students', fn ($q) => $q->where('users.id', $target->id))->exists();
        }

        return $user->isClassmateOf($target);
    }

    /**
     * Give a student a badge: the English teachers of one of the student's classes, and school
     * leaders.
     */
    public function awardBadge(User $user, User $target): bool
    {
        if (! $user->role->canTeach() || $target->role->canTeach()) {
            return false;
        }

        return $user->role->seesEverything()
            || $user->staffedClassrooms()
                ->wherePivot('duty', ClassDuty::EnglishTeacher->value)
                ->whereHas('students', fn ($q) => $q->where('users.id', $target->id))
                ->exists();
    }
}
