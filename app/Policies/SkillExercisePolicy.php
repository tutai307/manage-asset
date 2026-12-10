<?php

namespace App\Policies;

use App\Enums\ClassDuty;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SkillExercisePolicy
{
    /**
     * Same rule as the lists (SkillExercise::scopeVisibleTo), plus any teacher of a class the
     * exercise is assigned to: they see the class's results, so they may open what was set.
     * Students must not learn that an exercise they cannot open exists.
     */
    public function view(User $user, SkillExercise $exercise): Response
    {
        return $this->visible($user, $exercise) || $this->assignedToClassOf($user, $exercise)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->teachesEnglish();
    }

    /**
     * Open unit practice is shared by all teachers; a teacher's own exercise is theirs to edit, and
     * so is one assigned to a class they teach English to.
     */
    public function update(User $user, SkillExercise $exercise): bool
    {
        if (! $user->teachesEnglish()) {
            return false;
        }

        return $user->role->seesEverything()
            || ! $exercise->isTeacherOwned()
            || $exercise->owner_id === $user->id
            || $this->assignedToClassOf($user, $exercise, ClassDuty::EnglishTeacher);
    }

    /**
     * A teacher deletes their own exercises, and unreviewed drafts that belong to nobody. The
     * shipped open practice is kept.
     */
    public function delete(User $user, SkillExercise $exercise): bool
    {
        if (! $user->teachesEnglish()) {
            return false;
        }

        return $user->role->seesEverything()
            || $exercise->owner_id === $user->id
            || (! $exercise->isTeacherOwned() && ! $exercise->status->isVisibleToStudents());
    }

    /**
     * Give the exercise to a class. Which classes is checked per class (ClassroomPolicy::teach).
     */
    public function assign(User $user, SkillExercise $exercise): bool
    {
        return $user->teachesEnglish() && $this->visible($user, $exercise);
    }

    /**
     * Only students hand in answers; a teacher opening an exercise is previewing it.
     */
    public function attempt(User $user, SkillExercise $exercise): bool
    {
        return ! $user->role->canTeach() && $this->visible($user, $exercise);
    }

    /**
     * Whether the exercise is assigned to a class where the user has the given duty (any duty when null).
     */
    private function assignedToClassOf(User $user, SkillExercise $exercise, ?ClassDuty $duty = null): bool
    {
        return $user->role->canTeach() && $exercise->assignments()
            ->whereHas('classroom.staff', fn ($staff) => $staff->where('users.id', $user->id)
                ->when($duty, fn ($q) => $q->where('classroom_staff.duty', $duty->value)))
            ->exists();
    }

    private function visible(User $user, SkillExercise $exercise): bool
    {
        return SkillExercise::query()->visibleTo($user)->whereKey($exercise->id)->exists();
    }
}
