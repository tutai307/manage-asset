<?php

namespace App\Actions\Classrooms;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemoveStudent
{
    /**
     * Take a student out of the class and close their account: they can no longer sign in and no
     * longer count in any class figure. The account is soft-deleted, so its username is never
     * handed to anyone else and the school can ask for it back.
     */
    public function handle(Classroom $classroom, User $student): void
    {
        abort_unless($student->role === UserRole::Student, 404);

        DB::transaction(function () use ($classroom, $student) {
            $classroom->students()->detach($student->id);

            // A student in no other class has no reason to keep an account.
            if (! $student->classrooms()->exists()) {
                $student->delete();
            }
        });
    }
}
