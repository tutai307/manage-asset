<?php

namespace App\Enums;

/**
 * How a daily practice question is answered.
 */
enum DailyItemFormat: string
{
    // Pick one option.
    case Choice = 'choice';
    // Pick one option after hearing a word; can be left out when there is no sound.
    case Listen = 'listen';
    // Put the words of a sentence in order.
    case Order = 'order';
    // Read aloud and compare with the model. Never marked: nothing here can judge a voice fairly.
    case Record = 'record';

    public function isMarked(): bool
    {
        return $this !== self::Record;
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::Choice, self::Listen], true);
    }

    public function canBeSkipped(): bool
    {
        return in_array($this, [self::Listen, self::Record], true);
    }
}
