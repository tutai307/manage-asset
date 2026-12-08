<?php

namespace App\Actions\Progress;

use App\Models\LearningDay;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The streak race of a student's class: classmates ranked by their current learning streak.
 * Only names and streak lengths are shown — nothing a student wrote or scored.
 */
class BuildStreakRace
{
    /** Leaders shown; the student is added below them when not among them. */
    public const LEADERS = 5;

    /**
     * @return array{
     *     classroom: string,
     *     leaders: Collection<int, array{id: int, name: string, streak: int, rank: int}>,
     *     me: array{id: int, name: string, streak: int, rank: int},
     *     total: int,
     * }|null null when the student is in no class
     */
    public function handle(User $student): ?array
    {
        $classroom = $student->classrooms()->orderBy('classrooms.id')->first(['classrooms.id', 'classrooms.name']);

        if ($classroom === null) {
            return null;
        }

        $classmates = $classroom->students()->get(['users.id', 'users.name']);
        $today = CarbonImmutable::now(config('app.display_timezone'))->startOfDay();

        $days = LearningDay::query()
            ->whereIn('user_id', $classmates->pluck('id'))
            ->where('day', '>=', $today->subDays(60)->toDateString())
            ->get(['user_id', 'day'])
            ->groupBy('user_id');

        $ranked = $classmates
            ->map(fn (User $classmate) => [
                'id' => $classmate->id,
                'name' => $classmate->name,
                'streak' => CalculateLearningStreak::countStreak(
                    $days->get($classmate->id, collect())->map(fn (LearningDay $day) => $day->day->toDateString()),
                    $today,
                ),
            ])
            ->sort(fn ($a, $b) => [$b['streak'], $a['name']] <=> [$a['streak'], $b['name']])
            ->values();

        // Equal streaks share a rank: 1, 2, 2, 4.
        $ranked = $ranked->map(fn ($row) => $row + [
            'rank' => $ranked->search(fn ($other) => $other['streak'] === $row['streak']) + 1,
        ]);

        return [
            'classroom' => $classroom->name,
            'leaders' => $ranked->filter(fn ($row) => $row['streak'] > 0)->take(self::LEADERS)->values(),
            'me' => $ranked->firstWhere('id', $student->id),
            'total' => $ranked->count(),
        ];
    }
}
