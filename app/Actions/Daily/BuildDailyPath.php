<?php

namespace App\Actions\Daily;

use App\Models\CurriculumUnit;
use App\Models\DailySession;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The daily practice path of a grade: its units, how many rounds the student has finished in each,
 * and which one to practise today.
 */
class BuildDailyPath
{
    /** Rounds that fill a unit's step on the path. Practising on afterwards is always possible. */
    public const ROUNDS_PER_UNIT = 5;

    /**
     * @return array{units: Collection<int, array{unit: CurriculumUnit, rounds: int, ready: bool}>, current: ?CurriculumUnit, today: int}
     */
    public function handle(User $user, int $grade): array
    {
        $rounds = DailySession::query()
            ->completed()
            ->where('user_id', $user->id)
            ->groupBy('curriculum_unit_id')
            ->selectRaw('curriculum_unit_id, count(*) as rounds')
            ->pluck('rounds', 'curriculum_unit_id');

        // A grade has a fixed twelve units, so the list is complete rather than paginated.
        $units = CurriculumUnit::query()
            ->forGrade($grade)
            ->withCount('vocabulary')
            ->inOrder()
            ->get()
            ->map(fn (CurriculumUnit $unit) => [
                'unit' => $unit,
                'rounds' => (int) ($rounds[$unit->id] ?? 0),
                'ready' => $unit->focus_approved && $unit->vocabulary_count > 0,
            ]);

        return [
            'units' => $units,
            'current' => $this->currentUnit($user, $grade, $units),
            'today' => $this->finishedToday($user),
        ];
    }

    public function finishedToday(User $user): int
    {
        return DailySession::query()
            ->where('user_id', $user->id)
            ->where('completed_at', '>=', now(config('app.display_timezone'))->startOfDay()->utc())
            ->count();
    }

    /**
     * The unit the teacher set for the class; without one, the first the student has not filled.
     */
    private function currentUnit(User $user, int $grade, Collection $units): ?CurriculumUnit
    {
        $ready = $units->where('ready', true);
        $setByTeacher = $user->classrooms()->where('classrooms.grade', $grade)->whereNotNull('current_unit_id')->value('current_unit_id');

        return ($ready->first(fn (array $row) => $row['unit']->id === $setByTeacher)
            ?? $ready->first(fn (array $row) => $row['rounds'] < self::ROUNDS_PER_UNIT)
            ?? $ready->last())['unit'] ?? null;
    }
}
