<?php

namespace App\Actions\Progress;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Mark the day of a piece of practice as a learning day for the student. Recording the same day
 * twice changes nothing. The day is taken in the school's time zone, so practice at 23:30 counts
 * for that evening, not for the next day in UTC.
 */
class RecordLearningDay
{
    public function handle(?int $userId, ?CarbonInterface $at = null): void
    {
        if ($userId === null) {
            return;
        }

        $day = ($at ?? now())->copy()->setTimezone(config('app.display_timezone'))->toDateString();

        DB::table('learning_days')->insertOrIgnore(['user_id' => $userId, 'day' => $day]);
    }
}
