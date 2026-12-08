<?php

namespace App\Enums;

/**
 * The emoji a classmate can react to a badge with: one per classmate per badge.
 */
enum CheerReaction: string
{
    case Clap = 'clap';
    case Party = 'party';
    case Heart = 'heart';
    case Fire = 'fire';
    case Star = 'star';

    public function emoji(): string
    {
        return match ($this) {
            self::Clap => '👏',
            self::Party => '🎉',
            self::Heart => '❤️',
            self::Fire => '🔥',
            self::Star => '⭐',
        };
    }

    public function label(): string
    {
        return __("achievements.reaction.{$this->value}");
    }
}
