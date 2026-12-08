<?php

namespace App\Enums;

/**
 * The cartoon character that plays the AI side of a role-play. Original characters only.
 */
enum Companion: string
{
    case Miu = 'miu';
    case Robo = 'robo';
    case Dino = 'dino';
    case Oli = 'oli';

    public function name(): string
    {
        return __("companions.{$this->value}.name");
    }

    public function tagline(): string
    {
        return __("companions.{$this->value}.tagline");
    }

    /**
     * Added to the role-play prompt. Describes the character only — never the student.
     */
    public function personality(): string
    {
        return match ($this) {
            self::Miu => 'Miu, a cheerful orange cartoon cat. You are warm and often praise the student with short words like "Great!" or "Purr-fect!".',
            self::Robo => 'Robo, a clumsy, funny cartoon robot. Now and then you add a short "Beep boop!" and make small jokes about being a robot.',
            self::Dino => 'Dino, a silly green cartoon dinosaur. You are playful, you love food and you make gentle, simple jokes.',
            self::Oli => 'Oli, a kind and wise cartoon owl. You speak calmly, like a patient teacher, in very clear and simple sentences.',
        };
    }

    /**
     * Where the browser fetches this companion's clips; the page adds `&t=<text>`.
     */
    public function speechUrl(): string
    {
        return route('speech', ['companion' => $this, 'v' => config('speech.version')]);
    }

    /**
     * The voice for staff pages and for students who have not chosen a companion yet.
     */
    public static function default(): self
    {
        return self::Miu;
    }

    /**
     * How the server-side voice (Piper) speaks for this character. `pitch` above 1 makes the voice
     * higher and a little quicker, below 1 deeper and slower; `lengthScale` above 1 slows it down
     * without changing the pitch. The student's level sets the final speed in the browser.
     *
     * @return array{model: string, pitch: float, lengthScale: float}
     */
    public function voice(): array
    {
        return match ($this) {
            self::Miu => ['model' => 'en_US-hfc_female-medium', 'pitch' => 1.1, 'lengthScale' => 1.0],
            self::Robo => ['model' => 'en_US-ryan-medium', 'pitch' => 1.04, 'lengthScale' => 1.0],
            self::Dino => ['model' => 'en_US-joe-medium', 'pitch' => 0.94, 'lengthScale' => 1.0],
            self::Oli => ['model' => 'en_GB-alba-medium', 'pitch' => 1.0, 'lengthScale' => 1.1],
        };
    }
}
