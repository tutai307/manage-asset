<?php

namespace App\Enums;

/**
 * The preset reasons a teacher can give a student a badge for. Never free text.
 */
enum AwardReason: string
{
    case Effort = 'effort';
    case Progress = 'progress';
    case Speaking = 'speaking';
    case Helping = 'helping';
    case Creativity = 'creativity';
    case Homework = 'homework';

    public function label(): string
    {
        return __("achievements.reason.{$this->value}");
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Effort => '💪',
            self::Progress => '📈',
            self::Speaking => '🗣️',
            self::Helping => '🤝',
            self::Creativity => '🎨',
            self::Homework => '📝',
        };
    }
}
