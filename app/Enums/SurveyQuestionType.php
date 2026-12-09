<?php

namespace App\Enums;

enum SurveyQuestionType: string
{
    /** Agreement from 1 (strongly disagree) to 5 (strongly agree). */
    case Scale = 'scale';
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case Text = 'text';

    public const SCALE_POINTS = [1, 2, 3, 4, 5];

    public function label(): string
    {
        return __("surveys.type.{$this->value}");
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::SingleChoice, self::MultipleChoice], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
