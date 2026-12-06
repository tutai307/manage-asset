<?php

namespace App\Actions\Classrooms;

use App\Enums\ClassDuty;
use App\Models\Classroom;
use App\Models\User;

class RemoveStaff
{
    /**
     * Take one duty in a class away from a teacher. Their past assignments and marks stay.
     */
    public function handle(Classroom $classroom, User $teacher, ClassDuty $duty): void
    {
        $classroom->staff()->newPivotStatement()
            ->where('classroom_id', $classroom->id)
            ->where('user_id', $teacher->id)
            ->where('duty', $duty->value)
            ->delete();
    }
}
