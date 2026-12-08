<?php

namespace App\Actions\Progress;

use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
use App\Models\SkillExercise;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Where a student is in the Global Success programme of their grade, and what to study today.
 *
 * The unit being studied is the one the teacher set for the class; without one, it is the first
 * unit the student has not finished. A unit is finished when the student knows most of its words
 * and has passed its vocabulary quiz (customer decision, discovery Session 24).
 */
class BuildStudentProgram
{
    /** Share of a unit's words the student must mark as known. */
    public const KNOWN_SHARE = 0.8;

    /** Stars the student must reach in the unit's vocabulary quiz. */
    public const MIN_QUIZ_STARS = 2;

    /** Tasks suggested for one day. */
    public const PLAN_SIZE = 3;

    /**
     * A unit is finished when most of its words are known and its vocabulary quiz is passed.
     */
    public static function isFinished(int $words, int $known, int $stars): bool
    {
        return $words > 0 && $known >= ceil($words * self::KNOWN_SHARE) && $stars >= self::MIN_QUIZ_STARS;
    }

    /**
     * @return array{
     *     grade: int,
     *     units: Collection<int, array{unit: CurriculumUnit, words: int, known: int, stars: int, done: bool}>,
     *     current: array{unit: CurriculumUnit, words: int, known: int, stars: int, done: bool}|null,
     *     setByTeacher: bool,
     *     doneCount: int,
     *     plan: list<array{kind: string, url: string, count?: int, stars?: int, exercise?: SkillExercise, topic?: Topic, unit?: CurriculumUnit}>,
     * }
     */
    public function handle(User $student): array
    {
        $teacherUnit = $student->classrooms()
            ->whereNotNull('current_unit_id')
            ->orderByDesc('classrooms.grade')
            ->with('currentUnit')
            ->first()
            ?->currentUnit;

        $grade = $teacherUnit?->grade ?? $student->currentGrade() ?? CurriculumUnit::GRADES[0];

        $progress = FlashcardProgress::query()
            ->where('user_id', $student->id)
            ->whereHas('unit', fn ($q) => $q->where('grade', $grade))
            ->get()
            ->keyBy('curriculum_unit_id');

        $units = CurriculumUnit::query()
            ->forGrade($grade)
            ->withCount('vocabulary as words_count')
            ->inOrder()
            ->get()
            ->map(function (CurriculumUnit $unit) use ($progress) {
                $record = $progress->get($unit->id);
                $words = (int) $unit->words_count;
                $known = min($words, count($record?->known ?? []));
                $stars = (int) ($record?->quiz_stars ?? 0);

                return [
                    'unit' => $unit,
                    'words' => $words,
                    'known' => $known,
                    'stars' => $stars,
                    'done' => self::isFinished($words, $known, $stars),
                ];
            });

        $current = $teacherUnit
            ? $units->first(fn ($row) => $row['unit']->is($teacherUnit))
            : ($units->first(fn ($row) => ! $row['done']) ?? $units->last());

        return [
            'grade' => $grade,
            'units' => $units,
            'current' => $current,
            'setByTeacher' => $teacherUnit !== null,
            'doneCount' => $units->where('done', true)->count(),
            'plan' => $current ? $this->plan($student, $current, $units) : [],
        ];
    }

    /**
     * Today's tasks in the unit being studied: words first, then the quiz, then the unit's
     * exercises, then speaking practice on the unit's topic.
     *
     * @param  array{unit: CurriculumUnit, words: int, known: int, stars: int, done: bool}  $current
     * @param  Collection<int, array{unit: CurriculumUnit, words: int, known: int, stars: int, done: bool}>  $units
     */
    private function plan(User $student, array $current, Collection $units): array
    {
        $unit = $current['unit'];
        $flashcards = route('flashcards.show', $unit);
        $plan = [];

        if ($current['words'] > 0 && $current['known'] < ceil($current['words'] * self::KNOWN_SHARE)) {
            $plan[] = ['kind' => 'words', 'count' => $current['words'] - $current['known'], 'url' => $flashcards];
        } elseif ($current['words'] > 0 && $current['stars'] < self::MIN_QUIZ_STARS) {
            $plan[] = ['kind' => 'quiz', 'stars' => self::MIN_QUIZ_STARS, 'url' => $flashcards];
        }

        // Open practice only: exercises a teacher assigned are listed with the assignments.
        $exercises = SkillExercise::query()
            ->visibleTo($student)
            ->whereNull('owner_id')
            ->where('curriculum_unit_id', $unit->id)
            ->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $student->id))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(self::PLAN_SIZE)
            ->get(['id', 'curriculum_unit_id', 'skill', 'title_en', 'title_vi']);

        $exerciseTasks = $exercises
            ->map(fn (SkillExercise $exercise) => ['kind' => 'exercise', 'exercise' => $exercise, 'url' => route('exercises.show', $exercise)])
            ->all();

        $topic = Topic::query()
            ->published()
            ->where('curriculum_unit_id', $unit->id)
            ->whereDoesntHave('roleplayScenarios.conversations', fn ($q) => $q->where('user_id', $student->id))
            ->orderBy('sort_order')
            ->first();

        // A mix of skills: one exercise, then speaking, then the other exercises.
        $plan = [
            ...$plan,
            ...array_slice($exerciseTasks, 0, 1),
            ...($topic ? [['kind' => 'speaking', 'topic' => $topic, 'url' => route('topics.show', $topic)]] : []),
            ...array_slice($exerciseTasks, 1),
        ];

        if ($current['done']) {
            $next = $units->first(fn ($row) => ! $row['done'] && $row['unit']->number > $unit->number);

            if ($next) {
                array_unshift($plan, ['kind' => 'next_unit', 'unit' => $next['unit'], 'url' => route('flashcards.show', $next['unit'])]);
            }
        }

        return array_slice($plan, 0, self::PLAN_SIZE);
    }
}
