<?php

namespace App\Actions\Progress;

use App\Models\LearningDay;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CalculateLearningStreak
{
    /**
     * Number of consecutive days, ending today or yesterday, on which the student practised
     * anything: flashcards, a quiz, an exercise, a role-play message or a sentence meaning.
     */
    public function handle(User $student, ?CarbonImmutable $today = null): int
    {
        $timezone = config('app.display_timezone');
        $today = ($today ?? CarbonImmutable::now($timezone))->startOfDay();
        $since = $today->subDays(60);

        $activeDays = $this->activeDays($student, $since);

        return self::countStreak($activeDays, $today);
    }

    /**
     * @param  Collection<int, string>  $activeDays  Y-m-d dates
     */
    public static function countStreak(Collection $activeDays, CarbonImmutable $today): int
    {
        $days = $activeDays->flip();
        $cursor = $days->has($today->toDateString()) ? $today : $today->subDay();
        $streak = 0;

        while ($days->has($cursor->toDateString())) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /**
     * @return Collection<int, string>
     */
    private function activeDays(User $student, CarbonImmutable $since): Collection
    {
        return LearningDay::query()
            ->where('user_id', $student->id)
            ->where('day', '>=', $since->toDateString())
            ->pluck('day')
            ->map(fn ($day) => $day->toDateString());
    }
}
