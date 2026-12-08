<?php

namespace App\Actions\Classrooms;

use App\Enums\ClassDuty;
use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AssignStaff
{
    /**
     * Give a teacher a duty in a class. A class has one homeroom teacher: choosing another one
     * replaces the old one. Assigning a duty the teacher already holds changes nothing.
     *
     * @throws InvalidArgumentException when the user is not a teacher
     */
    public function handle(Classroom $classroom, User $teacher, ClassDuty $duty): void
    {
        if ($teacher->role !== UserRole::Teacher) {
            throw new InvalidArgumentException('Only teacher accounts can be assigned to a class.');
        }

        DB::transaction(function () use ($classroom, $teacher, $duty) {
            if ($duty === ClassDuty::Homeroom) {
                $classroom->staff()->newPivotStatement()
                    ->where('classroom_id', $classroom->id)
                    ->where('duty', ClassDuty::Homeroom->value)
                    ->where('user_id', '!=', $teacher->id)
                    ->delete();
            }

            $exists = $classroom->staff()
                ->where('users.id', $teacher->id)
                ->wherePivot('duty', $duty->value)
                ->exists();

            if (! $exists) {
                $classroom->staff()->attach($teacher, ['duty' => $duty->value]);
            }
        });
    }
}
