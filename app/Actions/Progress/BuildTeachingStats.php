<?php

namespace App\Actions\Progress;

use App\Enums\MessageRole;
use App\Enums\SkillType;
use App\Enums\TopicStatus;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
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

    /** Two-hour slots of the practice-time heat map, from 6:00 to midnight. */
    public const SLOTS = [6, 8, 10, 12, 14, 16, 18, 20, 22];

    /** Days drawn in the small trend line of a headline figure. */
    public const SPARK_DAYS = 14;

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

        $days = DB::table('learning_days')
            ->whereIn('user_id', $studentIds)
            ->where('day', '>=', $today->subDays(60)->toDateString())
            ->get(['user_id', 'day'])
            ->map(fn ($row) => ['user_id' => (int) $row->user_id, 'day' => substr((string) $row->day, 0, 10)]);
        $daysOf = $days->groupBy('user_id')->map(fn (Collection $rows) => $rows->pluck('day'));

        $weekStart = $today->subDays(self::IDLE_DAYS - 1)->toDateString();
        $prevStart = $today->subDays(2 * self::IDLE_DAYS - 1)->toDateString();
        $activeWeek = $days->where('day', '>=', $weekStart)->pluck('user_id')->unique()->flip();
        $activePrev = $days->where('day', '>=', $prevStart)->where('day', '<', $weekStart)->pluck('user_id')->unique()->count();
        $streaks = $studentIds->mapWithKeys(fn ($id) => [$id => CalculateLearningStreak::countStreak($daysOf->get($id, collect()), $today)]);

        $best = $this->bestAttempts($studentIds);
        $scoreOf = $best->groupBy('user_id')->map(fn (Collection $rows) => $this->percent($rows));
        $cards = $this->flashcardUnits($studentIds);
        $unitsOf = $this->unitsDone($cards);
        $recent = $this->recentAttempts($studentIds, $today);
        $windowStart = $today->subDays(self::DAYS)->toDateString();
        $daysPractised = $studentIds->mapWithKeys(fn ($id) => [$id => $daysOf->get($id, collect())->filter(fn ($day) => $day > $windowStart)->count()]);
        $bestOf = $best->groupBy('user_id');
        $scoreFor = fn (Collection $ids) => $this->percent($ids->flatMap(fn ($id) => $bestOf->get($id, collect())));
        $daily = $this->daily($days, $today);
        $handedIn = $recent->countBy(fn ($row) => $row->at->toDateString());
        $sparkDays = collect(range(self::SPARK_DAYS - 1, 0))->map(fn ($ago) => $today->subDays($ago)->toDateString());

        return [
            'classes' => $classes,
            'kpis' => [
                'students' => $studentIds->count(),
                'activeWeek' => $activeWeek->count(),
                'activeShare' => $studentIds->isEmpty() ? null : (int) round($activeWeek->count() / $studentIds->count() * 100),
                'averageScore' => $this->percent($best),
                'activePrev' => $activePrev,
                'activeSpark' => array_column(array_slice($daily, -self::SPARK_DAYS), 'active'),
                'submissionsWeek' => DB::table('exercise_attempts')->whereIn('user_id', $studentIds)->where('created_at', '>=', $today->subDays(self::IDLE_DAYS - 1)->utc())->count(),
                'submissionsPrev' => DB::table('exercise_attempts')->whereIn('user_id', $studentIds)
                    ->where('created_at', '>=', $today->subDays(2 * self::IDLE_DAYS - 1)->utc())
                    ->where('created_at', '<', $today->subDays(self::IDLE_DAYS - 1)->utc())
                    ->count(),
                'submissionsSpark' => $sparkDays->map(fn ($day) => (int) $handedIn->get($day, 0))->all(),
                'streakers' => $streaks->filter(fn ($streak) => $streak >= 3)->count(),
                'unitsDone' => $unitsOf->sum(),
            ],
            'daily' => $daily,
            'weekly' => $this->weekly($studentIds, $recent, $today),
            'scoreTrend' => $this->scoreTrend($recent, $today),
            'rhythm' => $this->rhythm($recent),
            'practiceVsScore' => $this->practiceVsScore($daysPractised, $scoreOf),
            'classBands' => $this->classBands($scope, $membership, $scoreOf, $scoreFor),
            'units' => $this->units($cards),
            'skills' => $this->skills($best, $studentIds),
            'bands' => $this->bands($scoreOf),
            'compare' => $scope->map(function (Classroom $classroom) use ($membership, $activeWeek, $unitsOf, $streaks, $scoreFor) {
                $ids = $membership->where('classroom_id', $classroom->id)->pluck('user_id');

                return [
                    'id' => $classroom->id,
                    'name' => $classroom->name,
                    'students' => $ids->count(),
                    'activeShare' => $ids->isEmpty() ? null : (int) round($ids->filter(fn ($id) => $activeWeek->has($id))->count() / $ids->count() * 100),
                    'averageScore' => $scoreFor($ids),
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
    private function unitsDone(Collection $cards): Collection
    {
        return $cards->groupBy('user_id')->map(fn (Collection $cards) => $cards->where('done', true)->count());
    }

    /**
     * Every unit each student has opened in flashcards, and whether they finished it.
     *
     * @return Collection<int, array{user_id: int, unit_id: int, done: bool}>
     */
    private function flashcardUnits(Collection $studentIds): Collection
    {
        $words = CurriculumUnit::query()->withCount('vocabulary as words_count')->get(['id'])->pluck('words_count', 'id');

        return FlashcardProgress::query()
            ->whereIn('user_id', $studentIds)
            ->get(['user_id', 'curriculum_unit_id', 'known', 'quiz_stars'])
            ->map(function (FlashcardProgress $card) use ($words) {
                $total = (int) $words->get($card->curriculum_unit_id, 0);

                return [
                    'user_id' => $card->user_id,
                    'unit_id' => $card->curriculum_unit_id,
                    'done' => BuildStudentProgram::isFinished($total, min($total, count($card->known ?? [])), $card->quiz_stars),
                ];
            });
    }

    /**
     * Every exercise handed in during the weeks shown, with its skill, mark and time in the school's
     * time zone.
     */
    private function recentAttempts(Collection $studentIds, CarbonImmutable $today): Collection
    {
        $timezone = config('app.display_timezone');

        return DB::table('exercise_attempts')
            ->join('skill_exercises', 'skill_exercises.id', '=', 'exercise_attempts.skill_exercise_id')
            ->whereIn('exercise_attempts.user_id', $studentIds)
            ->where('exercise_attempts.created_at', '>=', $today->startOfWeek()->subWeeks(self::WEEKS - 1)->utc())
            ->get(['skill_exercises.skill', 'exercise_attempts.score', 'exercise_attempts.max_score', 'exercise_attempts.created_at'])
            ->map(function ($row) use ($timezone) {
                $row->at = CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone($timezone);
                $row->week = $row->at->startOfWeek()->toDateString();

                return $row;
            });
    }

    /**
     * The average mark of everything handed in, week by week: is the class getting better?
     *
     * @return list<array{week: string, percent: ?int, attempts: int}>
     */
    private function scoreTrend(Collection $recent, CarbonImmutable $today): array
    {
        $firstWeek = $today->startOfWeek()->subWeeks(self::WEEKS - 1);
        $byWeek = $recent->where('max_score', '>', 0)->groupBy('week');

        return collect(range(0, self::WEEKS - 1))->map(function ($i) use ($firstWeek, $byWeek) {
            $week = $firstWeek->addWeeks($i)->toDateString();
            $rows = $byWeek->get($week, collect());

            return ['week' => $week, 'percent' => $this->percent($rows), 'attempts' => $rows->count()];
        })->all();
    }

    /**
     * Exercises handed in by day of the week (1 = Monday) and two-hour slot: when students practise.
     *
     * @return array<int, array<int, int>> weekday => slot start hour => count
     */
    private function rhythm(Collection $recent): array
    {
        $grid = array_fill_keys(range(1, 7), array_fill_keys(self::SLOTS, 0));

        foreach ($recent as $row) {
            $slot = max(6, intdiv($row->at->hour, 2) * 2);
            $grid[$row->at->dayOfWeekIso][$slot]++;
        }

        return $grid;
    }

    /**
     * Each student with a mark as a point: days practised against average mark, and how strongly
     * the two go together (Pearson's r, null with fewer than three students).
     *
     * @return array{points: list<array{days: int, score: int}>, r: ?float}
     */
    private function practiceVsScore(Collection $daysPractised, Collection $scoreOf): array
    {
        $points = $scoreOf->filter(fn ($score) => $score !== null)
            ->map(fn ($score, $id) => ['days' => (int) $daysPractised->get($id, 0), 'score' => $score])
            ->values();

        $r = null;
        if ($points->count() >= 3) {
            $mx = $points->avg('days');
            $my = $points->avg('score');
            $cov = $points->sum(fn ($p) => ($p['days'] - $mx) * ($p['score'] - $my));
            $sx = sqrt($points->sum(fn ($p) => ($p['days'] - $mx) ** 2));
            $sy = sqrt($points->sum(fn ($p) => ($p['score'] - $my) ** 2));
            $r = $sx > 0 && $sy > 0 ? round($cov / ($sx * $sy), 2) : null;
        }

        return ['points' => $points->all(), 'r' => $r];
    }

    /**
     * How the marks of each class spread over the score bands, plus one row per grade when the
     * classes span several grades. `none` counts students without a marked exercise yet.
     *
     * @return list<array{label: string, grade: ?int, isGrade: bool, values: array<string, int>, averageScore: ?int}>
     */
    private function classBands(Collection $scope, Collection $membership, Collection $scoreOf, \Closure $scoreFor): array
    {
        $row = function (Collection $ids, string $label, ?int $grade, bool $isGrade) use ($scoreOf, $scoreFor) {
            $values = array_fill_keys([...array_keys(self::BANDS), 'none'], 0);
            foreach ($ids->unique() as $id) {
                $values[$this->bandOf($scoreOf->get($id))]++;
            }

            return ['label' => $label, 'grade' => $grade, 'isGrade' => $isGrade, 'values' => $values, 'averageScore' => $scoreFor($ids->unique())];
        };
        $idsOf = fn (Collection $classes) => $membership->whereIn('classroom_id', $classes->pluck('id'))->pluck('user_id');
        $byGrade = $scope->sortBy(fn (Classroom $c) => [$c->grade ?? 99, $c->name])->groupBy(fn (Classroom $c) => $c->grade ?? '');
        $withGrades = $byGrade->filter(fn ($classes, $grade) => $grade !== '')->count() > 1;

        return $byGrade->flatMap(function (Collection $classes, $grade) use ($row, $idsOf, $withGrades) {
            $rows = $classes->map(fn (Classroom $c) => $row($idsOf(collect([$c])), $c->name, $c->grade, false))->all();

            return $withGrades && $grade !== ''
                ? [$row($idsOf($classes), __('dashboard.grade_label', ['grade' => $grade]), (int) $grade, true), ...$rows]
                : $rows;
        })->values()->all();
    }

    private function bandOf(?int $score): string
    {
        if ($score === null) {
            return 'none';
        }

        foreach (self::BANDS as $band => $below) {
            if ($score < $below) {
                return $band;
            }
        }

        return 'good';
    }

    /**
     * Unit by unit (by number, across grades), how many students finished its flashcards and how
     * many are still on it. Only units someone has opened.
     *
     * @return list<array{number: int, done: int, started: int}>
     */
    private function units(Collection $cards): array
    {
        $numbers = CurriculumUnit::query()->whereIn('id', $cards->pluck('unit_id')->unique())->pluck('number', 'id');

        return $cards->groupBy(fn ($card) => $numbers->get($card['unit_id']))
            ->sortKeys()
            ->map(fn (Collection $rows, $number) => [
                'number' => (int) $number,
                'done' => $rows->where('done', true)->count(),
                'started' => $rows->where('done', false)->count(),
            ])->values()->all();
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
     * Practice handed in per skill, week by week. Speaking is the role-play, so its count is the
     * AI conversations the student took part in, not exercise attempts (there are none).
     *
     * @return list<array{week: string, counts: array<string, int>}>
     */
    private function weekly(Collection $studentIds, Collection $recent, CarbonImmutable $today): array
    {
        $timezone = config('app.display_timezone');
        $firstWeek = $today->startOfWeek()->subWeeks(self::WEEKS - 1);
        $weekOf = fn ($time) => CarbonImmutable::parse($time, 'UTC')->setTimezone($timezone)->startOfWeek()->toDateString();
        $attempts = $recent->groupBy('week');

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
            $counts[SkillType::Speaking->value] = (int) $conversations->get($week, 0);

            return ['week' => $week, 'counts' => $counts];
        })->all();
    }

    /**
     * Average mark by skill. Speaking is the role-play, so its mark is the share of sentences the
     * AI review judged right (latest review of each conversation) and its count is conversations
     * reviewed. `available` says whether students have anything to practise in that skill at all.
     *
     * @return list<array{skill: SkillType, percent: ?int, attempts: int, available: bool}>
     */
    private function skills(Collection $best, Collection $studentIds): array
    {
        $reviews = DB::table('roleplay_reviews')
            ->whereIn('id', DB::table('roleplay_reviews')
                ->join('conversations', 'conversations.id', '=', 'roleplay_reviews.conversation_id')
                ->whereIn('conversations.user_id', $studentIds)
                ->groupBy('roleplay_reviews.conversation_id')
                ->selectRaw('max(roleplay_reviews.id)'))
            ->get(['good_count', 'reviewed_count']);

        $offered = DB::table('skill_exercises')
            ->where('status', TopicStatus::Published->value)
            ->where(fn ($q) => $q->whereNull('owner_id')->orWhereExists(fn ($a) => $a->from('assignments')->whereColumn('assignments.skill_exercise_id', 'skill_exercises.id')))
            ->distinct()
            ->pluck('skill')
            ->flip();

        return collect(SkillType::cases())->map(fn (SkillType $skill) => $skill === SkillType::Speaking
            ? [
                'skill' => $skill,
                'percent' => $reviews->sum('reviewed_count') > 0 ? (int) round($reviews->sum('good_count') / $reviews->sum('reviewed_count') * 100) : null,
                'attempts' => $reviews->count(),
                'available' => DB::table('roleplay_scenarios')->exists(),
            ]
            : [
                'skill' => $skill,
                'percent' => $this->percent($best->where('skill', $skill->value)),
                'attempts' => $best->where('skill', $skill->value)->count(),
                'available' => $offered->has($skill->value),
            ])->all();
    }

    /**
     * @return array<string, int> students per score band
     */
    private function bands(Collection $scoreOf): array
    {
        $bands = array_fill_keys(array_keys(self::BANDS), 0);

        foreach ($scoreOf->filter(fn ($score) => $score !== null) as $score) {
            $bands[$this->bandOf($score)]++;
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
