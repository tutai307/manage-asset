<?php

namespace Database\Seeders;

use App\Enums\SkillType;
use App\Enums\TopicStatus;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\ExerciseQuestion;
use App\Models\SkillExercise;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * A term of practice history for the school's students, from 1 October to yesterday, shaped by each
 * student's first-term English mark in the school's score sheets (see SchoolRosterSeeder): stronger
 * students practise more often, keep longer streaks and answer more questions right; weaker ones
 * practise less and some stop for a while. It gives the dashboards, class progress and streak race
 * a realistic term to show.
 *
 * Written: reading and listening attempts (real questions, answers marked as the app marks them),
 * flashcard progress, sentence patterns opened and learning days, at evening and weekend times in
 * the school's time zone. Never written: writing tasks and role-play conversations, which would
 * need words the student did not write. The mark itself is not stored.
 *
 * A student who already has practice before today is left alone, so running it again changes
 * nothing.
 */
class SchoolActivitySeeder extends Seeder
{
    public const START = '2026-10-01';

    /** Where the score sheets are; a test points it elsewhere. */
    public ?string $path = null;

    /** The first day not filled; today when not set. */
    public ?string $until = null;

    private Randomizer $random;

    public function run(SchoolRosterSeeder $roster): void
    {
        $path = $this->path ?? base_path('docs/customer-data/rosters');
        $files = File::isDirectory($path) ? File::glob($path.'/*.xlsx') : [];
        $timezone = config('app.display_timezone');
        $start = CarbonImmutable::parse(self::START, $timezone);
        $end = CarbonImmutable::parse($this->until ?? 'today', $timezone)->startOfDay();

        if ($files === [] || $end <= $start) {
            $this->command?->info("No score sheets in {$path}: practice history skipped.");

            return;
        }

        $content = [];
        $totals = ['students' => 0, 'attempts' => 0, 'flashcards' => 0, 'reveals' => 0, 'days' => 0];

        foreach ($files as $file) {
            $class = $roster->readClassList($file)['class'];
            $classroom = Classroom::query()->where('name', $class)->first();

            if ($classroom === null) {
                continue;
            }

            $content[$classroom->grade] ??= $this->content($classroom->grade);
            $students = $this->match($classroom, $roster->readEnglishMarks($file), $end);

            if ($content[$classroom->grade]['units']->isEmpty() || $students === []) {
                continue;
            }

            $rows = ['exercise_attempts' => [], 'flashcard_progress' => [], 'pattern_reveals' => [], 'learning_days' => []];
            foreach ($students as $student) {
                $this->random = new Randomizer(new Mt19937(crc32('practice:'.$student['username'])));
                foreach ($this->history($student, $content[$classroom->grade], $start, $end) as $table => $tableRows) {
                    array_push($rows[$table], ...$tableRows);
                }
            }

            DB::transaction(function () use ($rows) {
                foreach ($rows as $table => $tableRows) {
                    foreach (array_chunk($tableRows, 500) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });

            $totals['students'] += count($students);
            $totals['attempts'] += count($rows['exercise_attempts']);
            $totals['flashcards'] += count($rows['flashcard_progress']);
            $totals['reveals'] += count($rows['pattern_reveals']);
            $totals['days'] += count($rows['learning_days']);
        }

        $this->command?->info(sprintf('Practice history for %d students: %d exercises, %d flashcard units, %d patterns opened, %d learning days.',
            $totals['students'], $totals['attempts'], $totals['flashcards'], $totals['reveals'], $totals['days']));
    }

    /**
     * The first-term units of a grade with what a student can practise in each.
     *
     * @return array{units: Collection<int, array{id: int, words: list<string>, exercises: Collection, patterns: list<int>}>}
     */
    private function content(int $grade): array
    {
        $units = CurriculumUnit::query()->where('grade', $grade)->where('term', 1)->orderBy('number')
            ->with(['vocabulary' => fn ($q) => $q->orderBy('sort_order')])
            ->get();

        $exercises = SkillExercise::query()
            ->whereIn('curriculum_unit_id', $units->pluck('id'))
            ->whereNull('owner_id')
            ->where('status', TopicStatus::Published->value)
            ->whereIn('skill', [SkillType::Reading->value, SkillType::Listening->value])
            ->with('questions')
            ->get()
            ->filter(fn (SkillExercise $exercise) => $exercise->questions->isNotEmpty())
            ->groupBy('curriculum_unit_id');

        $patterns = DB::table('sentence_patterns')
            ->join('topics', 'topics.id', '=', 'sentence_patterns.topic_id')
            ->whereIn('topics.curriculum_unit_id', $units->pluck('id'))
            ->where('topics.status', TopicStatus::Published->value)
            ->get(['sentence_patterns.id', 'topics.curriculum_unit_id'])
            ->groupBy('curriculum_unit_id');

        return ['units' => $units->map(fn (CurriculumUnit $unit) => [
            'id' => $unit->id,
            'words' => $unit->vocabulary->pluck('word')->all(),
            'exercises' => $exercises->get($unit->id, collect())->values(),
            'patterns' => $patterns->get($unit->id, collect())->pluck('id')->all(),
        ])->filter(fn ($unit) => $unit['words'] !== [] || $unit['exercises']->isNotEmpty())->values()];
    }

    /**
     * The class's students paired with their mark by name (two pupils with the same name in sheet
     * order), leaving out anyone who already practised before today.
     *
     * @param  list<array{name: string, mark: ?float}>  $marks
     * @return list<array{id: int, username: string, mark: float}>
     */
    private function match(Classroom $classroom, array $marks, CarbonImmutable $before): array
    {
        $students = $classroom->students()->orderBy('users.id')->get(['users.id', 'users.name', 'users.username']);
        $ids = $students->pluck('id');
        $practised = DB::table('learning_days')->whereIn('user_id', $ids)->where('day', '<', $before->toDateString())->pluck('user_id')
            ->merge(DB::table('exercise_attempts')->whereIn('user_id', $ids)->where('created_at', '<', $before->utc())->pluck('user_id'))
            ->flip();

        $byName = collect($marks)->groupBy('name')->map(fn (Collection $rows) => $rows->pluck('mark')->all())->all();
        $known = collect($marks)->pluck('mark')->filter(fn ($mark) => $mark !== null);
        $classMark = $known->isEmpty() ? 6.0 : $known->avg();

        $matched = [];
        foreach ($students as $student) {
            $mark = isset($byName[$student->name]) ? array_shift($byName[$student->name]) : null;

            if ($practised->has($student->id)) {
                continue;
            }

            $matched[] = ['id' => $student->id, 'username' => $student->username, 'mark' => $mark ?? $classMark];
        }

        return $matched;
    }

    /**
     * One student's term of practice, as rows for each table.
     *
     * @param  array{id: int, username: string, mark: float}  $student
     * @return array<string, list<array<string, mixed>>>
     */
    private function history(array $student, array $content, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $ability = $student['mark'] / 10;
        $units = $content['units'];
        $totalDays = (int) $start->diffInDays($end);

        // How often this student opens the app, and when they start, pause or keep a daily streak.
        // About one student in five rarely opens the app at all.
        $engagement = $this->chance(0.22 - ($ability - 0.5) * 0.3)
            ? $this->int(2, 7) / 100
            : $this->clamp(0.1 + ($ability - 0.5) * 0.6 + $this->gauss() * 0.1, 0.04, 0.6);
        $firstDay = $this->chance(0.12) ? $this->int(8, 45) : $this->int(0, 4);
        $pause = $this->chance(0.12 + (1 - $ability) * 0.25) ? [$this->int(30, 55), $this->int(6, 40)] : null;
        $streakFrom = $ability >= 0.7 && $this->chance(0.15 + ($ability - 0.7)) ? $totalDays - ($this->chance(0.25) ? $this->int(20, 62) : $this->int(4, 20)) : null;

        $rows = ['exercise_attempts' => [], 'flashcard_progress' => [], 'pattern_reveals' => [], 'learning_days' => []];
        $cards = [];
        $revealed = [];
        $done = [];

        for ($d = $firstDay; $d < $totalDays; $d++) {
            $day = $start->addDays($d);
            $paused = $pause !== null && $d >= $pause[0] && $d < $pause[0] + $pause[1];
            $weekly = match ($day->dayOfWeekIso) {
                6 => 0.75, 7 => 0.85, default => 1.0,
            };

            if ($streakFrom === null || $d < $streakFrom) {
                if ($paused || ! $this->chance($engagement * $weekly)) {
                    continue;
                }
            }

            $progress = $d / max(1, $totalDays);
            $current = min($units->count() - 1, (int) floor($progress * $units->count()));
            $time = $this->startTime($day);
            $rows['learning_days'][] = ['user_id' => $student['id'], 'day' => $day->toDateString()];

            $activities = 1 + ($this->chance(0.45) ? 1 : 0) + ($this->chance(0.15) ? 1 : 0);
            for ($a = 0; $a < $activities; $a++) {
                $unitIndex = $this->chance(0.7) ? $current : $this->int(0, $current);
                $unit = $units[$unitIndex];
                $kind = $this->pick(['exercise' => 0.55, 'flashcards' => 0.3, 'patterns' => 0.15]);

                if ($kind === 'exercise' && $unit['exercises']->isNotEmpty()) {
                    $exercise = $unit['exercises'][$this->int(0, $unit['exercises']->count() - 1)];
                    $retry = isset($done[$exercise->id]);
                    $done[$exercise->id] = true;
                    $rows['exercise_attempts'][] = $this->attempt($student['id'], $exercise, $ability, $progress, $retry, $time);
                } elseif ($kind === 'patterns' && $unit['patterns'] !== []) {
                    foreach (array_slice(array_diff($unit['patterns'], $revealed), 0, $this->int(2, 5)) as $pattern) {
                        $revealed[] = $pattern;
                        $time = $time->addSeconds($this->int(20, 90));
                        $rows['pattern_reveals'][] = ['user_id' => $student['id'], 'sentence_pattern_id' => $pattern, 'created_at' => $time->utc()->toDateTimeString()];
                    }
                } elseif ($unit['words'] !== []) {
                    $cards[$unit['id']] = $this->flashcards($cards[$unit['id']] ?? null, $unit['words'], $ability, $time);
                }

                $time = $time->addMinutes($this->int(4, 15));
            }
        }

        foreach ($cards as $unitId => $card) {
            $rows['flashcard_progress'][] = [
                'user_id' => $student['id'],
                'curriculum_unit_id' => $unitId,
                'known' => json_encode($card['known']),
                'quiz_stars' => $card['stars'],
                'best_match_ms' => $card['match'],
                'created_at' => $card['first']->utc()->toDateTimeString(),
                'updated_at' => $card['last']->utc()->toDateTimeString(),
            ];
        }

        return $rows;
    }

    /**
     * One attempt at an exercise, each question answered right or wrong by the student's ability
     * and marked exactly as the app marks it.
     *
     * @return array<string, mixed>
     */
    private function attempt(int $studentId, SkillExercise $exercise, float $ability, float $progress, bool $retry, CarbonImmutable $time): array
    {
        // A first try lands a little under the school mark; practice and retries close the gap.
        $chance = $this->clamp($ability - 0.13 + 0.07 * $progress + ($retry ? 0.04 : 0) + $this->gauss() * 0.08, 0.1, 0.97);
        $answers = [];
        $score = 0;

        foreach ($exercise->questions as $question) {
            $given = $this->chance($chance) ? $question->answer : $this->wrongAnswer($question);
            $correct = $question->isCorrect($given);
            $score += $correct ? 1 : 0;
            $answers[$question->id] = ['given' => $given, 'correct' => $correct];
        }

        return [
            'user_id' => $studentId,
            'skill_exercise_id' => $exercise->id,
            'score' => $score,
            'max_score' => $exercise->questions->count(),
            'answers' => json_encode($answers),
            'written_answer' => null,
            'feedback_vi' => null,
            'feedback_en' => null,
            'created_at' => $time->addMinutes($this->int(3, 9))->utc()->toDateTimeString(),
        ];
    }

    /**
     * A plausible wrong answer: another option, or a misspelling of a typed answer.
     */
    private function wrongAnswer(ExerciseQuestion $question): ?string
    {
        $options = array_values(array_filter((array) $question->options, fn ($option) => ! $question->isCorrect((string) $option)));

        if ($options !== []) {
            return (string) $options[$this->int(0, count($options) - 1)];
        }

        $answer = (string) $question->answer;
        if (mb_strlen($answer) > 3) {
            $at = $this->int(1, mb_strlen($answer) - 2);
            $typo = mb_substr($answer, 0, $at).mb_substr($answer, $at + 1);

            if (! $question->isCorrect($typo)) {
                return $typo;
            }
        }

        return null;
    }

    /**
     * A flashcard session on a unit: a few more words known, maybe a quiz or a matching game.
     *
     * @param  list<string>  $words
     */
    private function flashcards(?array $card, array $words, float $ability, CarbonImmutable $time): array
    {
        $card ??= ['known' => [], 'stars' => 0, 'match' => null, 'first' => $time];
        $learn = max(1, (int) round($this->int(2, 6) * (0.5 + $ability)));
        $card['known'] = array_values(array_intersect($words, array_unique([...$card['known'], ...array_slice(array_values(array_diff($words, $card['known'])), 0, $learn)])));
        $card['last'] = $time;

        if ($this->chance(0.5)) {
            $stars = $this->chance($ability ** 1.5) ? 3 : ($this->chance($ability) ? 2 : 1);
            $card['stars'] = max($card['stars'], $stars);
        }

        if ($this->chance(0.4)) {
            $match = (int) round(18000 + (1 - $ability) * 55000 + $this->gauss() * 6000);
            $card['match'] = $card['match'] === null ? max(9000, $match) : min($card['match'], max(9000, $match));
        }

        return $card;
    }

    /**
     * When the student sits down to practise: mostly after dinner on school days, morning or
     * afternoon at weekends.
     */
    private function startTime(CarbonImmutable $day): CarbonImmutable
    {
        $roll = $this->int(1, 100);
        $minutes = $day->isWeekend()
            ? match (true) {
                $roll <= 45 => $this->int(8 * 60 + 30, 11 * 60 + 30),
                $roll <= 85 => $this->int(14 * 60, 17 * 60 + 30),
                default => $this->int(19 * 60, 21 * 60 + 30),
            }
        : match (true) {
            $roll <= 72 => $this->int(19 * 60 + 15, 21 * 60 + 45),
            $roll <= 87 => $this->int(15 * 60 + 30, 17 * 60 + 30),
            $roll <= 95 => $this->int(11 * 60 + 15, 12 * 60 + 45),
            default => $this->int(6 * 60, 6 * 60 + 40),
        };

        return $day->addMinutes($minutes)->addSeconds($this->int(0, 59));
    }

    private function int(int $min, int $max): int
    {
        return $this->random->getInt($min, max($min, $max));
    }

    private function chance(float $probability): bool
    {
        return $this->random->getInt(0, 999_999) < $probability * 1_000_000;
    }

    private function gauss(): float
    {
        $u = ($this->random->getInt(1, 1_000_000)) / 1_000_001;
        $v = ($this->random->getInt(1, 1_000_000)) / 1_000_001;

        return sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }

    /**
     * @param  array<string, float>  $weights
     */
    private function pick(array $weights): string
    {
        $roll = $this->random->getInt(0, 999_999) / 1_000_000 * array_sum($weights);

        foreach ($weights as $key => $weight) {
            if (($roll -= $weight) < 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }

    private function clamp(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }
}
