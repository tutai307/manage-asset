<?php

namespace App\Enums;

/**
 * What a daily practice question trains.
 */
enum DailyItemKind: string
{
    case Grammar = 'grammar';
    case Vocabulary = 'vocabulary';
    case Pronunciation = 'pronunciation';

    public function label(): string
    {
        return __("daily.kind.{$this->value}");
    }

    /**
     * The skill colour it wears in the student interface.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Grammar => 'reading',
            self::Vocabulary => 'language',
            self::Pronunciation => 'speaking',
        };
    }
}
