<?php

namespace App\Console\Commands;

use App\Enums\Companion;
use App\Exceptions\SpeechUnavailableException;
use App\Services\Speech\PiperSynthesizer;
use App\Services\Speech\SpeakableTexts;
use Illuminate\Console\Command;

/**
 * AM-038: make the clips for all lesson text ahead of time, so speaker buttons play instantly.
 * Safe to run again: only missing clips are made. Run after a deploy and after big content changes.
 */
class WarmSpeech extends Command
{
    protected $signature = 'speech:warm
        {--companion=* : Only these companions (default: all four)}';

    protected $description = 'Make the spoken clips for every word and sentence in the lessons';

    public function handle(PiperSynthesizer $speech, SpeakableTexts $texts): int
    {
        $companions = $this->option('companion')
            ? array_map(fn (string $value) => Companion::from($value), $this->option('companion'))
            : Companion::cases();

        $status = self::SUCCESS;

        foreach ($companions as $companion) {
            $this->components->info("{$companion->value}: making the missing clips…");

            try {
                $made = $speech->warm($companion, $texts->all());
                $this->components->twoColumnDetail($companion->value, "{$made} new clip(s)");
            } catch (SpeechUnavailableException $e) {
                $this->components->error($e->getMessage());
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
