<?php

namespace App\Actions\Achievements;

use App\Models\UserAchievement;
use DomainException;

/**
 * Pin a badge to the top of the student's profile, or unpin it. At most three are pinned.
 */
class TogglePin
{
    /**
     * @throws DomainException when three badges are already pinned
     */
    public function handle(UserAchievement $achievement): void
    {
        if ($achievement->pinned_at !== null) {
            $achievement->update(['pinned_at' => null]);

            return;
        }

        $pinned = UserAchievement::query()
            ->where('user_id', $achievement->user_id)
            ->whereNotNull('pinned_at')
            ->count();

        if ($pinned >= UserAchievement::MAX_PINNED) {
            throw new DomainException('Too many pinned badges.');
        }

        $achievement->update(['pinned_at' => now()]);
    }
}
