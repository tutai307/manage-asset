<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * A Vietnamese school year, written "2026-2027". It turns over on 1 August, before the new year
 * starts in September, so classes made for the coming year over the summer get the right label.
 */
class SchoolYear
{
    public const TURNOVER_MONTH = 8;

    public static function current(?CarbonImmutable $today = null): string
    {
        $today ??= CarbonImmutable::now(config('app.display_timezone'));
        $start = $today->month >= self::TURNOVER_MONTH ? $today->year : $today->year - 1;

        return $start.'-'.($start + 1);
    }

    public static function next(string $year): string
    {
        $start = (int) substr($year, 0, 4) + 1;

        return $start.'-'.($start + 1);
    }

    /**
     * "2026-2027" shown as "2026–2027".
     */
    public static function label(string $year): string
    {
        return str_replace('-', '–', $year);
    }
}
