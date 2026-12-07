<?php

namespace App\Actions\Classrooms;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Delete the accounts of students who left school, with everything they did in the app: their
 * data is not kept longer than needed (discovery Session 30). Runs a year after they left, or
 * earlier when a school leader asks.
 */
class DeleteGraduates
{
    /** Days an account of a student who left school is kept before it is deleted. */
    public const KEEP_DAYS = 365;

    /**
     * @param  Builder<User>  $students
     * @return int accounts deleted
     */
    public function handle(Builder $students): int
    {
        $deleted = 0;

        $students->withTrashed()
            ->where('role', UserRole::Student->value)
            ->whereNotNull('graduated_at')
            ->chunkById(100, function ($chunk) use (&$deleted) {
                DB::transaction(function () use ($chunk, &$deleted) {
                    foreach ($chunk as $student) {
                        // Practice, badges and conversations go with the account (cascading keys).
                        $student->forceDelete();
                        $deleted++;
                    }
                });
            });

        return $deleted;
    }
}
