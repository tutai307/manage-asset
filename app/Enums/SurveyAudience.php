<?php

namespace App\Enums;

/**
 * Who a survey is for. School leaders write surveys and answer none.
 */
enum SurveyAudience: string
{
    case Students = 'students';
    case Teachers = 'teachers';

    public function label(): string
    {
        return __("surveys.audience.{$this->value}");
    }

    public static function for(UserRole $role): ?self
    {
        return match ($role) {
            UserRole::Student => self::Students,
            UserRole::Teacher => self::Teachers,
            UserRole::Admin => null,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
