<?php

namespace App\Actions\Achievements;

use App\Enums\CheerMessage;
use App\Enums\CheerReaction;
use App\Models\AchievementCheer;
use App\Models\User;
use App\Models\UserAchievement;

/**
 * A classmate reacts to a badge with an emoji, or sends one of the preset cheers. Each classmate
 * has one reaction and one cheer per badge: choosing another replaces it, choosing the same
 * reaction again takes it back.
 */
class CheerAchievement
{
    public function handle(User $classmate, UserAchievement $achievement, CheerReaction|CheerMessage $choice): void
    {
        $kind = $choice instanceof CheerReaction ? AchievementCheer::REACTION : AchievementCheer::CHEER;

        $existing = AchievementCheer::query()
            ->where('user_achievement_id', $achievement->id)
            ->where('user_id', $classmate->id)
            ->where('kind', $kind)
            ->first();

        if ($existing?->value === $choice->value && $kind === AchievementCheer::REACTION) {
            $existing->delete();

            return;
        }

        if ($existing) {
            $existing->update(['value' => $choice->value]);

            return;
        }

        AchievementCheer::query()->insertOrIgnore([
            'user_achievement_id' => $achievement->id,
            'user_id' => $classmate->id,
            'kind' => $kind,
            'value' => $choice->value,
            'created_at' => now(),
        ]);
    }
}
