<?php

namespace App\Actions\Achievements;

use App\Enums\Achievement;
use App\Enums\AwardReason;
use App\Models\User;
use App\Models\UserAchievement;

/**
 * A teacher gives a student the teacher badge for one of the preset reasons. A student holds it at
 * most once per reason; giving it again changes nothing and returns null.
 */
class GiveTeacherBadge
{
    public function handle(User $teacher, User $student, AwardReason $reason): ?UserAchievement
    {
        $badge = UserAchievement::query()->firstOrCreate(
            ['user_id' => $student->id, 'achievement' => Achievement::TeacherAward->value, 'reason' => $reason->value],
            ['awarded_by' => $teacher->id, 'in_feed' => true, 'earned_at' => now()],
        );

        return $badge->wasRecentlyCreated ? $badge : null;
    }
}
