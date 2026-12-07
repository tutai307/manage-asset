<?php

namespace App\Enums;

/**
 * How hard a badge is to earn. The tier sets the medal's colour.
 */
enum AchievementTier: string
{
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';
    case Diamond = 'diamond';

    public function label(): string
    {
        return __("achievements.tier.{$this->value}");
    }
}
