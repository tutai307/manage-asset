<?php

namespace App\Policies;

use App\Enums\ClassDuty;
use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canTeach();
    }

    /**
     * Any duty in the class lets a teacher open it; a school leader opens every class.
     */
    public function view(User $user, Classroom $classroom): bool
    {
        return $user->role->seesEverything() || ($user->role->canTeach() && $classroom->dutiesOf($user) !== []);
    }

    /**
     * Students' programme progress and assignment scores: the same people who may open the class.
     */
    public function viewProgress(User $user, Classroom $classroom): bool
    {
        return $this->view($user, $classroom);
    }

    /**
     * Only school leaders create classes and assign teachers to them.
     */
    public function create(User $user): bool
    {
        return $user->role->seesEverything();
    }

    public function assignStaff(User $user, Classroom $classroom): bool
    {
        return $user->role->seesEverything() && ! $classroom->isArchived();
    }

    /**
     * Move the class's students up a grade at the end of the year: school leaders, on a class of
     * the current school year (discovery Session 30).
     */
    public function promote(User $user, Classroom $classroom): bool
    {
        return $user->role->seesEverything() && ! $classroom->isArchived();
    }

    /**
     * Delete the accounts of students who left school from the class, before the year is up.
     */
    public function deleteGraduates(User $user, Classroom $classroom): bool
    {
        return $user->role->seesEverything() && $classroom->isArchived();
    }

    /**
     * Set the current unit, assign exercises, mark: the class's English teachers.
     */
    public function teach(User $user, Classroom $classroom): bool
    {
        return $this->isEnglishTeacher($user, $classroom);
    }

    /**
     * Add student accounts to the class or reset their passwords: English teachers and school
     * leaders, never a homeroom teacher who does not teach English (discovery Session 25).
     */
    public function manageStudents(User $user, Classroom $classroom): bool
    {
        return $this->isEnglishTeacher($user, $classroom);
    }

    /**
     * Remove a student from the class and close their account: school leaders only.
     */
    public function removeStudents(User $user, Classroom $classroom): bool
    {
        return $user->role->seesEverything() && ! $classroom->isArchived();
    }

    /**
     * An archived class is kept for looking back only: nobody teaches in it or changes it.
     */
    private function isEnglishTeacher(User $user, Classroom $classroom): bool
    {
        if (! $user->role->canTeach() || $classroom->isArchived()) {
            return false;
        }

        return $user->role->seesEverything() || $classroom->hasDuty($user, ClassDuty::EnglishTeacher);
    }
}
