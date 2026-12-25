<?php

namespace App\Enums;

/**
 * The sounds Vietnamese learners most often miss, practised in turn. Words and tips are in
 * resources/data/daily/sounds.php.
 */
enum SoundGroup: string
{
    case FinalConsonant = 'final_consonant';
    case ThS = 'th_s';
    case ShortLongI = 'short_long_i';
    case SEdEnding = 's_ed_ending';

    public function label(): string
    {
        return __("daily.sound.{$this->value}");
    }

    /**
     * @return array{tip_vi: string, pairs?: list<array{string, string}>, words?: array<string, string>}
     */
    public function content(): array
    {
        static $sounds = null;
        $sounds ??= require resource_path('data/daily/sounds.php');

        return $sounds[$this->value];
    }

    /**
     * Every word of the group that is read aloud.
     *
     * @return list<string>
     */
    public function spokenWords(): array
    {
        $content = $this->content();

        return [...array_merge(...($content['pairs'] ?? [[]])), ...array_keys($content['words'] ?? [])];
    }
}
