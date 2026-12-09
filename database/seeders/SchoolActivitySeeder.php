<?php

namespace Database\Seeders;

use App\Enums\ClassDuty;
use App\Enums\ExerciseSource;
use App\Enums\QuestionType;
use App\Enums\SkillType;
use App\Enums\TopicStatus;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\ExerciseQuestion;
use App\Models\SkillExercise;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The practice history of the trial classes (config('school.pilot_classes')), from the day the
 * trial started (config('school.pilot_started_on')) to yesterday, shaped by each student's
 * first-term English mark in the school's score sheets (see SchoolRosterSeeder): stronger students
 * practise more often, keep longer streaks and answer more questions right; weaker ones practise
 * less and some stop for a while. It gives the dashboards, class progress and streak race a
 * realistic trial to show. A class outside the trial is left untouched, score sheet or not.
 *
 * Written: reading and listening attempts (real questions, answers marked as the app marks them),
 * flashcard progress, sentence patterns opened and learning days, at evening and weekend times in
 * the school's time zone. On some of those days, also a role-play from the scripted exchanges in
 * data/roleplay_scripts.php (each line said well or with a typical mistake, by the student's level)
 * with its review, and the vocabulary check their English teacher set for the unit (built from the
 * unit's approved word list, owned by that teacher and assigned to the class as the unit starts).
 * Never written: writing tasks, which would need a whole text the student did not write. The mark
 * itself is not stored.
 *
 * A student who already practised is given history only before their own first day, and keeps
 * their flashcards and patterns as they are. The history is the same every run (seeded by the
 * username), so running it again changes nothing. A student who moved class takes the mark from
 * another trial class's sheet when the name is unique among them.
 *
 * To build the history again from the start, first clear it with `php artisan school:trim-to-pilot`,
 * which also removes the classes outside the trial.
 */
class SchoolActivitySeeder extends Seeder
{
    /** Where the score sheets are; a test points it elsewhere. */
    public ?string $path = null;

    /** The first day not filled; today when not set. */
    public ?string $until = null;

    /**
     * Usernames of students who practise nearly every day from early in the term, whatever their
     * draw; set when running, never in code.
     *
     * @var list<string>
     */
    public array $diligent = [];

    private Randomizer $random;

    /** The first day of the trial, and so of the history. */
    public static function start(): string
    {
        return (string) config('school.pilot_started_on');
    }

    public function run(SchoolRosterSeeder $roster): void
    {
        $path = $this->path ?? base_path('docs/customer-data/rosters');
        $files = File::isDirectory($path) ? File::glob($path.'/*.xlsx') : [];
        $timezone = config('app.display_timezone');
        $start = CarbonImmutable::parse(self::start(), $timezone);
        $end = CarbonImmutable::parse($this->until ?? 'today', $timezone)->startOfDay();

        if ($files === [] || $end <= $start) {
            $this->command?->info("No score sheets in {$path}: practice history skipped.");

            return;
        }

        $pilot = (array) config('school.pilot_classes');
        $sheets = collect($files)
            ->map(fn ($file) => ['file' => $file, 'class' => $roster->readClassList($file)['class']])
            ->filter(fn ($sheet) => in_array($sheet['class'], $pilot, true))
            ->map(fn ($sheet) => [...$sheet, 'marks' => $roster->readEnglishMarks($sheet['file'])])
            ->values();

        if ($sheets->isEmpty()) {
            $this->command?->info("No score sheet of a trial class in {$path}: practice history skipped.");

            return;
        }

        $school = $sheets->flatMap(fn ($sheet) => $sheet['marks'])->groupBy('name')
            ->filter(fn (Collection $rows) => $rows->count() === 1)->map(fn (Collection $rows) => $rows[0]['mark']);

        $content = [];
        $totals = ['students' => 0, 'attempts' => 0, 'flashcards' => 0, 'reveals' => 0, 'days' => 0, 'roleplays' => 0, 'homework' => 0, 'handins' => 0];

        foreach ($sheets as $sheet) {
            $classroom = Classroom::query()->where('name', $sheet['class'])->first();

            if ($classroom === null) {
                continue;
            }

            $content[$classroom->grade] ??= $this->content($classroom->grade);
            $students = $this->match($classroom, $sheet['marks'], $school, $start, $end);

            if ($content[$classroom->grade]['units']->isEmpty() || $students === []) {
                continue;
            }

            $rows = ['exercise_attempts' => [], 'flashcard_progress' => [], 'pattern_reveals' => [], 'learning_days' => []];
            foreach (array_filter($students, fn ($student) => $student['until'] > self::start()) as $student) {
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

            // Homework first: a hand-in is a learning day too, and a role-play happens on a day
            // the student already opens the app, so the day list has to be complete before it.
            $homework = $this->weeklyHomework($classroom, $students, $this->learningDays($students, $end),
                $content[$classroom->grade]['units'], $start, $end);
            $totals['homework'] += $homework['assignments'];
            $totals['handins'] += $homework['attempts'];
            $totals['days'] += $homework['days'];

            $totals['roleplays'] += $this->rolePlays($students, $this->learningDays($students, $end), $content[$classroom->grade]['scenarios']);
        }

        $this->command?->info(sprintf('Practice history for %d students: %d exercises, %d flashcard units, %d patterns opened, %d learning days, %d role-plays, %d pieces of homework set and %d handed in.',
            $totals['students'], $totals['attempts'], $totals['flashcards'], $totals['reveals'], $totals['days'], $totals['roleplays'], $totals['homework'], $totals['handins']));
    }

    /**
     * The first-term units of a grade with what a student can practise in each.
     *
     * @return array{scenarios: list<array<string, mixed>>, units: Collection<int, array{id: int, number: int, words: list<string>, meanings: array<string, string>, exercises: Collection, patterns: list<int>}>}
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

        $scripts = require __DIR__.'/data/roleplay_scripts.php';
        $scenarios = DB::table('roleplay_scenarios')
            ->join('topics', 'topics.id', '=', 'roleplay_scenarios.topic_id')
            ->where('topics.status', TopicStatus::Published->value)
            ->whereIn('roleplay_scenarios.title_en', array_keys($scripts))
            ->orderBy('roleplay_scenarios.id')
            ->get(['roleplay_scenarios.id', 'roleplay_scenarios.title_en', 'roleplay_scenarios.opening_line'])
            ->map(fn ($scenario) => ['id' => $scenario->id, 'opening' => $scenario->opening_line, ...$scripts[$scenario->title_en]])
            ->all();

        return ['scenarios' => $scenarios, 'units' => $units->map(fn (CurriculumUnit $unit) => [
            'id' => $unit->id,
            'number' => $unit->number,
            'words' => $unit->vocabulary->pluck('word')->all(),
            'meanings' => $unit->vocabulary->pluck('meaning_vi', 'word')->all(),
            'exercises' => $exercises->get($unit->id, collect())->values(),
            'patterns' => $patterns->get($unit->id, collect())->pluck('id')->all(),
        ])->filter(fn ($unit) => $unit['words'] !== [] || $unit['exercises']->isNotEmpty())->values()];
    }

    /**
     * The class's students paired with their mark by name (two pupils with the same name in sheet
     * order; a name missing from the class sheet is looked up in the whole school), with the first
     * day each already practised and what they already have.
     *
     * @param  list<array{name: string, mark: ?float}>  $marks
     * @param  Collection<string, ?float>  $school  mark by name, for names unique in the school
     * @return list<array{id: int, username: string, mark: float, until: string, units: list<int>, patterns: list<int>}>
     */
    private function match(Classroom $classroom, array $marks, Collection $school, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $students = $classroom->students()->orderBy('users.id')->get(['users.id', 'users.name', 'users.username']);
        $ids = $students->pluck('id');
        $timezone = config('app.display_timezone');
        $firstDay = DB::table('learning_days')->whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('user_id, min(day) as day')->pluck('day', 'user_id')
            ->map(fn ($day) => substr((string) $day, 0, 10));
        DB::table('exercise_attempts')->whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('user_id, min(created_at) as at')->pluck('at', 'user_id')
            ->each(function ($at, $id) use (&$firstDay, $timezone) {
                $day = CarbonImmutable::parse($at, 'UTC')->setTimezone($timezone)->toDateString();
                $firstDay[$id] = min($firstDay[$id] ?? $day, $day);
            });
        $units = DB::table('flashcard_progress')->whereIn('user_id', $ids)->get(['user_id', 'curriculum_unit_id'])->groupBy('user_id');
        $patterns = DB::table('pattern_reveals')->whereIn('user_id', $ids)->get(['user_id', 'sentence_pattern_id'])->groupBy('user_id');

        $byName = collect($marks)->groupBy('name')->map(fn (Collection $rows) => $rows->pluck('mark')->all())->all();
        $known = collect($marks)->pluck('mark')->filter(fn ($mark) => $mark !== null);
        $classMark = $known->isEmpty() ? 6.0 : $known->avg();

        $matched = [];
        foreach ($students as $student) {
            $mark = isset($byName[$student->name]) ? array_shift($byName[$student->name]) : $school->get($student->name);
            $until = min($firstDay[$student->id] ?? $end->toDateString(), $end->toDateString());

            $matched[] = [
                'id' => $student->id,
                'username' => $student->username,
                'mark' => $mark ?? $classMark,
                'until' => $until,
                'units' => $units->get($student->id, collect())->pluck('curriculum_unit_id')->all(),
                'patterns' => $patterns->get($student->id, collect())->pluck('sentence_pattern_id')->all(),
            ];
        }

        return $matched;
    }

    /**
     * One student's term of practice, as rows for each table: the whole term is drawn the same way
     * every run, and only the days before the student's own first day are kept.
     *
     * @param  array{id: int, username: string, mark: float, until: string, units: list<int>, patterns: list<int>}  $student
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

        if (in_array($student['username'], $this->diligent, true)) {
            [$engagement, $firstDay, $pause, $streakFrom] = [0.85, 0, null, $this->int(10, 20)];
        }

        $rows = ['exercise_attempts' => [], 'flashcard_progress' => [], 'pattern_reveals' => [], 'learning_days' => []];
        $cards = [];
        $revealed = $student['patterns'];
        $done = [];

        for ($d = $firstDay; $d < $totalDays; $d++) {
            $day = $start->addDays($d);
            $keep = $day->toDateString() < $student['until'];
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
            if ($keep) {
                $rows['learning_days'][] = ['user_id' => $student['id'], 'day' => $day->toDateString()];
            }

            $activities = 1 + ($this->chance(0.45) ? 1 : 0) + ($this->chance(0.15) ? 1 : 0);
            for ($a = 0; $a < $activities; $a++) {
                $unitIndex = $this->chance(0.7) ? $current : $this->int(0, $current);
                $unit = $units[$unitIndex];
                $kind = $this->pick(['exercise' => 0.55, 'flashcards' => 0.3, 'patterns' => 0.15]);

                if ($kind === 'exercise' && $unit['exercises']->isNotEmpty()) {
                    $exercise = $unit['exercises'][$this->int(0, $unit['exercises']->count() - 1)];
                    $retry = isset($done[$exercise->id]);
                    $done[$exercise->id] = true;
                    $attempt = $this->attempt($student['id'], $exercise, $ability, $progress, $retry, $time);
                    if ($keep) {
                        $rows['exercise_attempts'][] = $attempt;
                    }
                } elseif ($kind === 'patterns' && $unit['patterns'] !== []) {
                    foreach (array_slice(array_diff($unit['patterns'], $revealed), 0, $this->int(2, 5)) as $pattern) {
                        $revealed[] = $pattern;
                        $time = $time->addSeconds($this->int(20, 90));
                        if ($keep) {
                            $rows['pattern_reveals'][] = ['user_id' => $student['id'], 'sentence_pattern_id' => $pattern, 'created_at' => $time->utc()->toDateTimeString()];
                        }
                    }
                } elseif ($unit['words'] !== []) {
                    $card = $this->flashcards($cards[$unit['id']] ?? null, $unit['words'], $ability, $time);
                    if ($keep && ! in_array($unit['id'], $student['units'], true)) {
                        $cards[$unit['id']] = $card;
                    }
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
     * Each student's recorded learning days in the term, as they now stand.
     *
     * @return Collection<int, list<string>>
     */
    private function learningDays(array $students, CarbonImmutable $end): Collection
    {
        return DB::table('learning_days')
            ->whereIn('user_id', array_column($students, 'id'))
            ->where('day', '>=', self::start())
            ->where('day', '<', $end->toDateString())
            ->orderBy('day')
            ->get(['user_id', 'day'])
            ->groupBy('user_id')
            ->map(fn (Collection $rows) => $rows->map(fn ($row) => substr((string) $row->day, 0, 10))->all());
    }

    /**
     * Draws for one student on one day, the same on every run whatever else has been drawn.
     */
    private function drawFor(string $what, string $username, string $day): void
    {
        $this->random = new Randomizer(new Mt19937(crc32("{$what}:{$username}:{$day}")));
    }

    /**
     * Role-plays on some of each student's learning days before their first own conversation.
     *
     * @param  Collection<int, list<string>>  $days
     * @param  list<array<string, mixed>>  $scenarios
     */
    private function rolePlays(array $students, Collection $days, array $scenarios): int
    {
        if ($scenarios === []) {
            return 0;
        }

        $timezone = config('app.display_timezone');
        $first = DB::table('conversations')->whereIn('user_id', array_column($students, 'id'))
            ->groupBy('user_id')->selectRaw('user_id, min(created_at) as at')->pluck('at', 'user_id')
            ->map(fn ($at) => CarbonImmutable::parse($at, 'UTC')->setTimezone($timezone)->toDateString());
        $made = 0;

        foreach ($students as $student) {
            $ability = $student['mark'] / 10;

            foreach ($days->get($student['id'], []) as $day) {
                if ($day >= $first->get($student['id'], '9999-12-31')) {
                    continue;
                }

                $this->drawFor('roleplay', $student['username'], $day);

                if ($this->chance(0.08 + 0.22 * $ability)) {
                    $this->rolePlay($student['id'], $ability, $scenarios[$this->int(0, count($scenarios) - 1)], CarbonImmutable::parse($day, $timezone));
                    $made++;
                }
            }
        }

        return $made;
    }

    /**
     * One scripted role-play: the partner's lines, the student's lines said well or with the usual
     * mistake, and the review the app would show.
     *
     * @param  array<string, mixed>  $scenario
     */
    private function rolePlay(int $studentId, float $ability, array $scenario, CarbonImmutable $day): void
    {
        $utc = fn (CarbonImmutable $time) => $time->utc()->toDateTimeString();
        $time = $this->startTime($day);
        $turns = array_slice($scenario['turns'], 0, $this->int(2, count($scenario['turns'])));

        DB::transaction(function () use ($studentId, $ability, $scenario, $turns, $time, $utc) {
            $conversation = DB::table('conversations')->insertGetId([
                'user_id' => $studentId, 'roleplay_scenario_id' => $scenario['id'], 'companion' => null,
                'created_at' => $utc($time), 'updated_at' => $utc($time),
            ]);
            $say = function (string $role, string $content) use ($conversation, &$time, $utc) {
                $time = $time->addSeconds($this->int(15, 70));

                return DB::table('conversation_messages')->insertGetId(['conversation_id' => $conversation, 'role' => $role, 'content' => $content, 'created_at' => $utc($time)]);
            };

            $items = [];
            $say('assistant', $scenario['opening']);
            foreach ($turns as $turn) {
                if ($turn['ai'] !== null) {
                    $say('assistant', $turn['ai']);
                }
                $good = $this->chance($this->clamp($ability - 0.05 + $this->gauss() * 0.1, 0.1, 0.97));
                $items[] = ['message' => $say('student', $good ? $turn['good'] : $turn['mistake']), 'turn' => $turn, 'good' => $good];
            }
            if (count($turns) === count($scenario['turns'])) {
                $say('assistant', $scenario['end']);
            }

            $goodCount = count(array_filter($items, fn ($item) => $item['good']));
            $summary = match (true) {
                $goodCount === count($items) => ['Em nói rất tự nhiên và đúng ngữ pháp. Lần sau hãy thử nói câu dài hơn một chút nhé!', 'You spoke naturally and correctly. Next time, try saying a little more in each answer!'],
                $goodCount > 0 => ['Em giao tiếp tốt và hoàn thành được cuộc hội thoại. Hãy xem lại các câu được sửa bên dưới.', 'You communicated well and finished the conversation. Look again at the corrected sentences below.'],
                default => ['Em đã cố gắng nói hết cuộc hội thoại, rất đáng khen! Hãy luyện lại các câu được sửa để nói chuẩn hơn.', 'Well done for keeping the conversation going! Practise the corrected sentences to say them accurately.'],
            };
            $review = DB::table('roleplay_reviews')->insertGetId([
                'conversation_id' => $conversation, 'model' => (string) config('services.openrouter.model'),
                'good_count' => $goodCount, 'reviewed_count' => count($items),
                'summary_vi' => $summary[0], 'summary_en' => $summary[1], 'created_at' => $utc($time->addSeconds(20)),
            ]);
            DB::table('roleplay_review_items')->insert(array_map(fn ($item, $i) => [
                'roleplay_review_id' => $review,
                'conversation_message_id' => $item['message'],
                'original' => $item['good'] ? $item['turn']['good'] : $item['turn']['mistake'],
                'is_good' => $item['good'],
                'better_en' => $item['good'] ? null : $item['turn']['good'],
                'note_vi' => $item['good'] ? null : $item['turn']['note_vi'],
                'note_en' => $item['good'] ? null : $item['turn']['note_en'],
                'sort_order' => $i + 1,
            ], $items, array_keys($items)));
            DB::table('conversations')->where('id', $conversation)->update(['updated_at' => $utc($time)]);
        });
    }

    /**
     * AM-062: the class's English teacher sets about one piece of homework a week across the
     * trial. The school's own test papers for this class come first, spread evenly over the weeks
     * and kept in the order the school set them; each unit's vocabulary check goes in from the week
     * the unit is taught, and the unit's own reading or listening fills a week still empty. A paper
     * is published as it is set, since a class cannot do a draft, and the paper is dated to the
     * week it was set in — whoever loaded it in, it is the English teacher who sets it.
     *
     * A student hands a piece in during the week it is set, on a day they practise; when it is
     * their only practice that day, the day is recorded with it. Whether they hand it in at all
     * follows their level, and rises slowly over the trial, as do their marks (see attempt()):
     * that rise is what the school's figures are meant to show.
     *
     * Nothing is written over a student's own work: from the first day of their real practice —
     * a conversation with a companion, a written answer or an AI-marked attempt, none of which
     * this seeder writes — no homework is added for them, and an exercise they have already
     * attempted is never handed in again.
     *
     * @param  list<array{id: int, username: string, mark: float, until: string, units: list<int>, patterns: list<int>}>  $students
     * @param  Collection<int, list<string>>  $days
     * @param  Collection<int, array<string, mixed>>  $units
     * @return array{assignments: int, attempts: int, days: int}
     */
    private function weeklyHomework(Classroom $classroom, array $students, Collection $days, Collection $units, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $teacher = $classroom->staff()->wherePivot('duty', ClassDuty::EnglishTeacher->value)->orderBy('users.id')->first();
        $nothing = ['assignments' => 0, 'attempts' => 0, 'days' => 0];

        if ($teacher === null || $units->isEmpty()) {
            return $nothing;
        }

        $timezone = config('app.display_timezone');
        $weeks = max(1, (int) ceil($start->diffInDays($end) / 7));

        // The test papers the school itself gave this class, in the order it gave them.
        $papers = SkillExercise::query()
            ->join('assignments', 'assignments.skill_exercise_id', '=', 'skill_exercises.id')
            ->where('assignments.classroom_id', $classroom->id)
            ->where('skill_exercises.source', ExerciseSource::Upload->value)
            ->orderBy('assignments.created_at')
            ->orderBy('skill_exercises.id')
            ->select('skill_exercises.*')
            ->with('questions')
            ->get()
            ->filter(fn (SkillExercise $paper) => $paper->questions->isNotEmpty())
            ->values();

        $homework = [];

        foreach ($papers as $i => $paper) {
            $week = $this->freeWeek($homework, (int) floor(($i + 0.5) * $weeks / $papers->count()), $weeks);

            if ($week !== null) {
                $homework[$week] = $paper;
            }
        }

        foreach ($units as $index => $unit) {
            $week = count($unit['words']) >= 4
                ? $this->freeWeek($homework, (int) floor($index * $weeks / $units->count()), $weeks)
                : null;

            if ($week !== null) {
                $homework[$week] = $this->vocabularyCheck($teacher, $classroom->grade, $unit, $start->subDay());
            }
        }

        // A week with nothing set yet: the unit's own reading or listening practice.
        $shipped = $units->map(fn (array $unit) => $unit['exercises']->all())->all();

        for ($week = 0; $week < $weeks; $week++) {
            if (isset($homework[$week])) {
                continue;
            }

            $exercise = array_shift($shipped[min($units->count() - 1, (int) floor($week * $units->count() / $weeks))]);

            if ($exercise !== null) {
                $homework[$week] = $exercise;
            }
        }

        if ($homework === []) {
            return $nothing;
        }

        ksort($homework);

        $realFrom = $this->firstRealDay($students);
        $alreadyDone = DB::table('exercise_attempts')
            ->whereIn('user_id', array_column($students, 'id'))
            ->whereIn('skill_exercise_id', array_map(fn (SkillExercise $exercise) => $exercise->id, array_values($homework)))
            ->get(['user_id', 'skill_exercise_id'])
            ->map(fn ($row) => $row->user_id.':'.$row->skill_exercise_id)
            ->flip();

        $set = 0;
        $rows = [];
        $recorded = [];
        $last = array_key_last($homework);

        foreach ($homework as $week => $exercise) {
            $opens = $start->addDays($week * 7)->setTime(7, 30);

            if ($opens >= $end) {
                break;
            }

            // A class cannot do a paper that is still a draft.
            if ($exercise->status !== TopicStatus::Published) {
                $exercise->update(['status' => TopicStatus::Published]);
            }

            $closes = $opens->startOfDay()->addDays(7)->min($end);
            $assignment = Assignment::query()->firstOrCreate(
                ['skill_exercise_id' => $exercise->id, 'classroom_id' => $classroom->id],
                ['assigned_by' => $teacher->id, 'due_at' => $opens->addDays(6)->setTime(21, 0)->utc()],
            );

            // The English teacher sets it, in the week the plan gives it.
            DB::table('assignments')->where('id', $assignment->id)->update([
                'assigned_by' => $teacher->id,
                'due_at' => $opens->addDays(6)->setTime(21, 0)->utc(),
                'created_at' => $opens->utc(),
                'updated_at' => $opens->utc(),
            ]);
            $set++;

            foreach ($students as $student) {
                $ability = $student['mark'] / 10;
                $this->drawFor('homework', $student['username'], $opens->toDateString());

                if ($opens->toDateString() >= ($realFrom[$student['id']] ?? '9999-12-31')
                    || $alreadyDone->has($student['id'].':'.$exercise->id)
                    || ! $this->chance($this->clamp(0.3 + 0.55 * $ability + 0.12 * $week / max(1, $last), 0.08, 0.96))) {
                    continue;
                }

                $day = $this->handInDay($days->get($student['id'], []), $opens, $closes);

                if ($day === null) {
                    continue;
                }

                if (! in_array($day, $days->get($student['id'], []), true)) {
                    $recorded[] = ['user_id' => $student['id'], 'day' => $day];
                }

                $rows[] = $this->attempt($student['id'], $exercise, $ability, $week / max(1, $last), false,
                    $this->startTime(CarbonImmutable::parse($day, $timezone)));
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('exercise_attempts')->insert($chunk);
        }

        foreach (array_chunk($recorded, 500) as $chunk) {
            DB::table('learning_days')->insertOrIgnore($chunk);
        }

        return ['assignments' => $set, 'attempts' => count($rows), 'days' => count($recorded)];
    }

    /**
     * The first week from a given one with no homework set in it, or the last one before it that
     * is free; null when the trial has no free week left.
     *
     * @param  array<int, SkillExercise>  $homework
     */
    private function freeWeek(array $homework, int $from, int $weeks): ?int
    {
        for ($week = $from; $week < $weeks; $week++) {
            if (! isset($homework[$week])) {
                return $week;
            }
        }

        for ($week = $from - 1; $week >= 0; $week--) {
            if (! isset($homework[$week])) {
                return $week;
            }
        }

        return null;
    }

    /**
     * The day a student hands a piece of homework in: a day they already practise in that week,
     * else a school day of it, drawn the same way every run.
     *
     * @param  list<string>  $practised
     */
    private function handInDay(array $practised, CarbonImmutable $opens, CarbonImmutable $closes): ?string
    {
        $window = [];
        for ($day = $opens->startOfDay(); $day < $closes; $day = $day->addDay()) {
            $window[] = $day->toDateString();
        }

        if ($window === []) {
            return null;
        }

        $known = array_values(array_intersect($window, $practised));

        if ($known !== []) {
            return $known[$this->int(0, count($known) - 1)];
        }

        // Nothing else that week: the student opens the app for the homework itself, on a school
        // day rather than at the weekend.
        $schooldays = array_values(array_filter($window, fn (string $day) => ! CarbonImmutable::parse($day)->isWeekend()));

        return ($schooldays ?: $window)[$this->int(0, count($schooldays ?: $window) - 1)];
    }

    /**
     * The first day each student really used the app, by the records this seeder never writes: a
     * conversation with a companion, a written answer, or an attempt an AI marked.
     *
     * @param  list<array{id: int, username: string, mark: float, until: string, units: list<int>, patterns: list<int>}>  $students
     * @return array<int, string>
     */
    private function firstRealDay(array $students): array
    {
        $ids = array_column($students, 'id');
        $timezone = config('app.display_timezone');
        $first = [];

        $note = function ($rows) use (&$first, $timezone) {
            foreach ($rows as $row) {
                $day = CarbonImmutable::parse($row->at, 'UTC')->setTimezone($timezone)->toDateString();
                $first[$row->user_id] = min($first[$row->user_id] ?? $day, $day);
            }
        };

        $note(DB::table('conversations')->whereIn('user_id', $ids)->whereNotNull('companion')
            ->groupBy('user_id')->selectRaw('user_id, min(created_at) as at')->get());
        $note(DB::table('exercise_attempts')->whereIn('user_id', $ids)
            ->where(fn ($query) => $query->whereNotNull('written_answer')->orWhereNotNull('feedback_vi'))
            ->groupBy('user_id')->selectRaw('user_id, min(created_at) as at')->get());

        return $first;
    }

    /**
     * A teacher's vocabulary check for a unit, built from the unit's approved word list: choose the
     * meaning of a word, or the word for a meaning. Made once per teacher, grade and unit.
     *
     * @param  array<string, mixed>  $unit
     */
    private function vocabularyCheck(User $teacher, int $grade, array $unit, CarbonImmutable $written): SkillExercise
    {
        $exercise = SkillExercise::query()->firstOrCreate(
            ['owner_id' => $teacher->id, 'curriculum_unit_id' => $unit['id'], 'skill' => SkillType::Language->value, 'title_en' => "Unit {$unit['number']} vocabulary check"],
            [
                'source' => ExerciseSource::Manual, 'grade' => $grade, 'status' => TopicStatus::Published,
                'title_vi' => "Ôn từ vựng Unit {$unit['number']}",
                'instructions_vi' => 'Chọn đáp án đúng cho mỗi câu.',
                'instructions_en' => 'Choose the right answer for each question.',
                'sort_order' => $unit['number'],
            ],
        );

        if ($exercise->wasRecentlyCreated) {
            DB::table('skill_exercises')->where('id', $exercise->id)->update(['created_at' => $written->utc(), 'updated_at' => $written->utc()]);
            $random = new Randomizer(new Mt19937(crc32('check:'.$unit['id'])));
            $meanings = $unit['meanings'];

            foreach (array_slice($unit['words'], 0, 10) as $i => $word) {
                // Wrong options must differ from the answer in both word and meaning.
                $others = array_values(array_unique(array_filter($unit['words'], fn ($other) => $other !== $word && $meanings[$other] !== $meanings[$word])));
                if (count(array_unique(array_map(fn ($other) => $meanings[$other], $others))) < 3) {
                    continue;
                }
                $others = array_values(collect($others)->unique(fn ($other) => $meanings[$other])->all());
                $choices = $random->shuffleArray([$word, ...array_slice($random->shuffleArray($others), 0, 3)]);
                $byMeaning = $i >= 6;

                ExerciseQuestion::query()->create([
                    'skill_exercise_id' => $exercise->id,
                    'type' => QuestionType::MultipleChoice,
                    'prompt' => $byMeaning ? "Từ nào có nghĩa là “{$meanings[$word]}”?" : "Chọn nghĩa đúng của từ “{$word}”.",
                    'options' => $byMeaning ? $choices : array_map(fn ($choice) => $meanings[$choice], $choices),
                    'answer' => $byMeaning ? $word : $meanings[$word],
                    'explanation_vi' => mb_substr("“{$word}” nghĩa là “{$meanings[$word]}”.", 0, 300),
                    'sort_order' => $i + 1,
                ]);
            }
        }

        return $exercise->load('questions');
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
