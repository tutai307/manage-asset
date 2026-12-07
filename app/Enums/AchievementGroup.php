<?php

namespace App\Enums;

/**
 * The shelves of the badge collection, in the order they are shown.
 */
enum AchievementGroup: string
{
    case Streak = 'streak';
    case Words = 'words';
    case Speaking = 'speaking';
    case Skills = 'skills';
    case Effort = 'effort';
    case Friends = 'friends';
    case Companion = 'companion';
    case Secret = 'secret';
    case Teacher = 'teacher';

    public function label(): string
    {
        return __("achievements.group.{$this->value}");
    }
}
