<?php

namespace App\Enums;

/**
 * The level a student picks for themselves. It shapes how the companion speaks and helps — speed,
 * difficulty, Vietnamese support and how errors are corrected — never what the student may open.
 */
enum StudentLevel: string
{
    case Basic = 'basic';
    case Average = 'average';
    case Good = 'good';
    case Excellent = 'excellent';

    public function label(): string
    {
        return __("levels.{$this->value}.name");
    }

    public function description(): string
    {
        return __("levels.{$this->value}.description");
    }

    /**
     * Playback speed of every sentence read aloud; the pitch is kept.
     */
    public function speechRate(): float
    {
        return match ($this) {
            self::Basic => 0.8,
            self::Average => 0.9,
            self::Good => 1.0,
            self::Excellent => 1.08,
        };
    }

    /**
     * How much Vietnamese a sentence-pattern page shows when it opens; the student can still switch.
     */
    public function supportLevel(): SupportLevel
    {
        return match ($this) {
            self::Basic => SupportLevel::Full,
            self::Average, self::Good => SupportLevel::Partial,
            self::Excellent => SupportLevel::EnglishOnly,
        };
    }

    /**
     * Whether hints, and the companion's lines as subtitles, come with their Vietnamese meaning.
     */
    public function showsVietnameseHints(): bool
    {
        return in_array($this, [self::Basic, self::Average], true);
    }

    /**
     * Added to the role-play prompt: how long and how hard the companion's English is, and how it
     * deals with the student's mistakes.
     */
    public function conversationGuidance(): string
    {
        return match ($this) {
            self::Basic => <<<'TEXT'
                - The student is a beginner: reply with ONE very short sentence (at most 8 words) and a yes/no or either/or question.
                - Use only the most common everyday words and the present simple tense.
                - Never correct mistakes. If you understood the student, simply carry on; repeat the correct form of what they meant in your own reply.
                TEXT,
            self::Average => <<<'TEXT'
                - The student knows the basics: reply in 1-2 short sentences (at most 12 words each) and ask a simple question.
                - Use common words and simple tenses.
                - Do not correct grammar explicitly; model the correct form naturally in your reply.
                TEXT,
            self::Good => <<<'TEXT'
                - The student is fairly confident: reply in 1-2 sentences and ask an open question (what, why, how).
                - You may use a few new topic words and the past or future when natural.
                - When the student makes a clear mistake, model the correct form in your reply, and now and then add a short friendly note such as "We say ... ".
                TEXT,
            self::Excellent => <<<'TEXT'
                - The student is strong for their age: reply in 2-3 natural sentences and ask an open question that makes them explain or give reasons.
                - Use richer vocabulary and linking words (because, so, but, when), still within A2-B1.
                - When the student makes a mistake, point it out briefly and kindly in one short sentence ("Small tip: we say ..."), then carry on.
                TEXT,
        };
    }

    /**
     * Added to the end-of-conversation review: how strictly sentences are marked.
     */
    public function reviewGuidance(): string
    {
        return match ($this) {
            self::Basic => 'The student is a beginner: be very gentle. Only mark a sentence as not good when a listener could not understand it, and keep every note to a few simple words.',
            self::Average => 'Be encouraging: small slips that a listener would still understand count as good.',
            self::Good => 'Mark grammar slips (verb forms, articles, plurals) as not good even when the meaning is clear, so the student can polish them.',
            self::Excellent => 'Mark every grammar or word-choice mistake as not good, and when a sentence is correct but too simple, keep it good. Notes may mention a more natural way to say it.',
        };
    }
}
