<?php

namespace App\Actions\Progress;

use App\Enums\MessageRole;
use App\Enums\SkillType;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
use App\Models\LearningDay;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Learning statistics for the staff dashboard: the classes a teacher works in, or every class for a
 * school leader, optionally narrowed to one class.
 *
 * Every figure is an aggregate or a count over the students in scope; the few lists of students
 * (who needs attention, longest streaks) show names, classes and dates only — never what a
 * student wrote or said.
 */
class BuildTeachingStats
{
    /** Days shown in the daily activity chart. */
    public const DAYS = 30;

    /** Weeks shown in the weekly practice chart. */
    public const WEEKS = 8;

    /** A student who has not practised for this many days needs attention. */
    public const IDLE_DAYS = 7;

    /** Score bands, Vietnamese school grading: below 5, 5–6.4, 6.5–7.9, 8–10 out of 10. */
    public const BANDS = ['weak' => 50, 'average' => 65, 'fair' => 80, 'good' => 101];

    /**
     * @return array<string, mixed>
     */
    public function handle(User $viewer, ?int $classroomId = null): array
    {
        $timezone = config('app.display_timezone');
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $classes = Classroom::query()->visibleTo($viewer)->orderBy('name')->get(['id', 'name', 'grade']);
        $scope = $classroomId ? $classes->where('id', $classroomId)->values() : $classes;

        // Which class each student is in.
        $membership = DB::table('classroom_user')
            ->whereIn('classroom_id', $scope->pluck('id'))
            ->get(['classroom_id', 'user_id']);
        $studentIds = $membership->pluck('user_id')->unique()->values();
        $classesOf = $membership->groupBy('user_id')->map(fn (Collection $rows) => $rows->pluck('classroom_id')->all());

        $days = LearningDay::query()
            ->whereIn('user_id', $studentIds)
            ->where('day', '>=', $today->subDays(60)->toDateString())
            ->get(['user_id', 'day'])
            ->map(fn (LearningDay $row) => ['user_id' => $row->user_id, 'day' => $row->day->toDateString()]);
        $daysOf = $days->groupBy('user_id')->map(fn (Collection $rows) => $rows->pluck('day'));

        $weekStart = $today->subDays(self::IDLE_DAYS - 1)->toDateString();
        $activeWeek = $days->where('day', '>=', $weekStart)->pluck('user_id')->unique()->flip();
        $streaks = $studentIds->mapWithKeys(fn ($id) => [$id => CalculateLearningStreak::countStreak($daysOf->get($id, collect()), $today)]);

        $best = $this->bestAttempts($studentIds);
        $scoreOf = $best->groupBy('user_id')->map(fn (Collection $rows) => $this->percent($rows));
        $unitsOf = $this->unitsDone($studentIds);

        return [
            'classes' => $classes,
            'kpis' => [
                'students' => $studentIds->count(),
                'activeWeek' => $activeWeek->count(),
                'activeShare' => $studentIds->isEmpty() ? null : (int) round($activeWeek->count() / $studentIds->count() * 100),
                'averageScore' => $this->percent($best),
                'submissionsWeek' => DB::table('exercise_attempts')->whereIn('user_id', $studentIds)->where('created_at', '>=', $today->subDays(self::IDLE_DAYS - 1)->utc())->count(),
                'streakers' => $streaks->filter(fn ($streak) => $streak >= 3)->count(),
                'unitsDone' => $unitsOf->sum(),
            ],
            'daily' => $this->daily($days, $today),
            'weekly' => $this->weekly($studentIds, $today),
            'skills' => $this->skills($best),
            'bands' => $this->bands($scoreOf),
            'compare' => $scope->map(function (Classroom $classroom) use ($membership, $activeWeek, $unitsOf, $streaks, $best) {
                $ids = $membership->where('classroom_id', $classroom->id)->pluck('user_id');

                return [
                    'id' => $classroom->id,
                    'name' => $classroom->name,
                    'students' => $ids->count(),
                    'activeShare' => $ids->isEmpty() ? null : (int) round($ids->filter(fn ($id) => $activeWeek->has($id))->count() / $ids->count() * 100),
                    'averageScore' => $this->percent($best->whereIn('user_id', $ids)),
                    'unitsDone' => $ids->isEmpty() ? null : round($ids->sum(fn ($id) => $unitsOf->get($id, 0)) / $ids->count(), 1),
                    'averageStreak' => $ids->isEmpty() ? null : round($ids->sum(fn ($id) => $streaks->get($id, 0)) / $ids->count(), 1),
                ];
            })->values(),
            'attention' => $this->attention($studentIds, $daysOf, $classesOf, $classes, $scoreOf, $today),
            'topStreaks' => $this->topStreaks($streaks, $classesOf, $classes),
        ];
    }

    /**
     * The best mark of every student on every exercise they handed in (marked exercises only).
     */
    private function bestAttempts(Collection $studentIds): Collection
    {
        return DB::table('exercise_attempts')
            ->join('skill_exercises', 'skill_exercises.id', '=', 'exercise_attempts.skill_exercise_id')
            ->whereIn('exercise_attempts.user_id', $studentIds)
            ->whereNotNull('exercise_attempts.score')
            ->where('exercise_attempts.max_score', '>', 0)
            ->groupBy('exercise_attempts.user_id', 'exercise_attempts.skill_exercise_id', 'skill_exercises.skill')
            ->selectRaw('exercise_attempts.user_id, skill_exercises.skill, max(exercise_attempts.score) as score, max(exercise_attempts.max_score) as max_score')
            ->get();
    }

    private function percent(Collection $rows): ?int
    {
        $max = $rows->sum('max_score');

        return $max > 0 ? (int) round($rows->sum('score') / $max * 100) : null;
    }

    /**
     * @return Collection<int, int> units finished, by student
     */
    private function unitsDone(Collection $studentIds): Collection
    {
        $words = CurriculumUnit::query()->withCount('vocabulary as words_count')->get(['id'])->pluck('words_count', 'id');

        return FlashcardProgress::query()
            ->whereIn('user_id', $studentIds)
            ->get(['user_id', 'curriculum_unit_id', 'known', 'quiz_stars'])
            ->groupBy('user_id')
            ->map(fn (Collection $cards) => $cards->filter(function (FlashcardProgress $card) use ($words) {
                $total = (int) $words->get($card->curriculum_unit_id, 0);

                return BuildStudentProgram::isFinished($total, min($total, count($card->known ?? [])), $card->quiz_stars);
            })->count());
    }

    /**
     * @return list<array{date: string, active: int}>
     */
    private function daily(Collection $days, CarbonImmutable $today): array
    {
        $counts = $days->groupBy('day')->map->count();

        return collect(range(self::DAYS - 1, 0))
            ->map(fn ($ago) => $today->subDays($ago)->toDateString())
            ->map(fn ($date) => ['date' => $date, 'active' => (int) $counts->get($date, 0)])
            ->all();
    }

    /**
     * Exercises handed in per skill and AI conversations started, week by week.
     *
     * @return list<array{week: string, counts: array<string, int>}>
     */
    private function weekly(Collection $studentIds, CarbonImmutable $today): array
    {
        $timezone = config('app.display_timezone');
        $firstWeek = $today->startOfWeek()->subWeeks(self::WEEKS - 1);
        $weekOf = fn ($time) => CarbonImmutable::parse($time, 'UTC')->setTimezone($timezone)->startOfWeek()->toDateString();

        $attempts = DB::table('exercise_attempts')
            ->join('skill_exercises', 'skill_exercises.id', '=', 'exercise_attempts.skill_exercise_id')
            ->whereIn('exercise_attempts.user_id', $studentIds)
            ->where('exercise_attempts.created_at', '>=', $firstWeek->utc())
            ->get(['skill_exercises.skill', 'exercise_attempts.created_at'])
            ->groupBy(fn ($row) => $weekOf($row->created_at));

        $conversations = DB::table('conversations')
            ->whereIn('user_id', $studentIds)
            ->where('created_at', '>=', $firstWeek->utc())
            ->whereExists(fn ($q) => $q->from('conversation_messages')
                ->whereColumn('conversation_messages.conversation_id', 'conversations.id')
                ->where('conversation_messages.role', MessageRole::Student->value))
            ->pluck('created_at')
            ->countBy(fn ($time) => $weekOf($time));

        return collect(range(0, self::WEEKS - 1))->map(function ($i) use ($firstWeek, $attempts, $conversations) {
            $week = $firstWeek->addWeeks($i)->toDateString();
            $rows = $attempts->get($week, collect());
            $counts = collect(SkillType::cases())->mapWithKeys(fn (SkillType $skill) => [$skill->value => $rows->where('skill', $skill->value)->count()])->all();
            $counts['roleplay'] = (int) $conversations->get($week, 0);

            return ['week' => $week, 'counts' => $counts];
        })->all();
    }

    /**
     * @return list<array{skill: SkillType, percent: ?int, attempts: int}>
     */
    private function skills(Collection $best): array
    {
        return collect(SkillType::cases())->map(fn (SkillType $skill) => [
            'skill' => $skill,
            'percent' => $this->percent($best->where('skill', $skill->value)),
            'attempts' => $best->where('skill', $skill->value)->count(),
        ])->all();
    }

    /**
     * @return array<string, int> students per score band
     */
    private function bands(Collection $scoreOf): array
    {
        $bands = array_fill_keys(array_keys(self::BANDS), 0);

        foreach ($scoreOf->filter(fn ($score) => $score !== null) as $score) {
            foreach (self::BANDS as $band => $below) {
                if ($score < $below) {
                    $bands[$band]++;
                    break;
                }
            }
        }

        return $bands;
    }

    /**
     * Students who have not practised for a week, longest gap first.
     */
    private function attention(Collection $studentIds, Collection $daysOf, Collection $classesOf, Collection $classes, Collection $scoreOf, CarbonImmutable $today): Collection
    {
        $since = $today->subDays(self::IDLE_DAYS - 1)->toDateString();
        $idle = $studentIds->filter(fn ($id) => ($daysOf->get($id, collect())->max() ?? '') < $since);
        $names = User::query()->whereIn('id', $idle)->pluck('name', 'id');
        $classNames = $classes->pluck('name', 'id');

        return $idle->map(fn ($id) => [
            'id' => $id,
            'name' => $names->get($id),
            'classroom' => $classNames->get($classesOf->get($id, [null])[0]),
            'classroomId' => $classesOf->get($id, [null])[0],
            'lastDay' => $daysOf->get($id, collect())->max(),
            'score' => $scoreOf->get($id),
        ])
            ->filter(fn ($row) => $row['name'] !== null)
            ->sortBy(fn ($row) => [$row['lastDay'] ?? '', $row['name']])
            ->values();
    }

    private function topStreaks(Collection $streaks, Collection $classesOf, Collection $classes): Collection
    {
        $top = $streaks->filter(fn ($streak) => $streak > 0)->sortDesc()->take(5);
        $names = User::query()->whereIn('id', $top->keys())->pluck('name', 'id');
        $classNames = $classes->pluck('name', 'id');

        return $top->map(fn ($streak, $id) => [
            'id' => $id,
            'name' => $names->get($id),
            'classroom' => $classNames->get($classesOf->get($id, [null])[0]),
            'streak' => $streak,
        ])->values();
    }
}
