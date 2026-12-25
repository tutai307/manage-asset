<?php

namespace App\Enums;

/**
 * The pieces of daily practice content a teacher reviews.
 */
enum DailyContentKind: string
{
    // A grammar question of the unit's deck.
    case Grammar = 'grammar';
    // A word's example sentence, its translation and IPA: the source of the word-order, gap,
    // word-ending and read-aloud questions.
    case Example = 'example';
    // A sound's word pairs and tip, shared by every unit.
    case Sound = 'sound';

    public function label(): string
    {
        return __("daily.review.kind.{$this->value}");
    }

    public function canBeEdited(): bool
    {
        return $this !== self::Sound;
    }
}
