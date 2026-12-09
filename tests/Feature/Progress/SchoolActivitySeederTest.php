<?php

namespace Tests\Feature\Progress;

use App\Enums\ExerciseSource;
use App\Enums\SkillType;
use App\Enums\TopicStatus;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseQuestion;
use App\Models\RoleplayScenario;
use App\Models\SentencePattern;
use App\Models\SkillExercise;
use App\Models\Topic;
use App\Models\UnitVocabulary;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\SchoolActivitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * A term of practice history, shaped by each student's English mark in the school's score sheets.
 */
class SchoolActivitySeederTest extends TestCase
{
    use RefreshDatabase;

    private const UNTIL = '2026-12-07';

    private string $folder;

    private Classroom $classroom;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/activity-'.uniqid());
        File::ensureDirectoryExists($this->folder);

        config(['school.pilot_classes' => ['6A']]);

        $this->teacher = User::factory()->teacher()->create();
        $this->classroom = Classroom::factory()->taughtBy($this->teacher)->create(['name' => '6A', 'grade' => 6]);
        RoleplayScenario::factory()->create(['title_en' => 'Ordering at a noodle shop', 'topic_id' => Topic::factory()->create()->id]);

        foreach ([1, 2, 3] as $number) {
            $unit = CurriculumUnit::factory()->grade(6)->create(['number' => $number, 'term' => 1]);
            foreach (range(1, 8) as $w) {
                UnitVocabulary::factory()->create(['curriculum_unit_id' => $unit->id, 'meaning_vi' => "nghĩa {$number}-{$w}", 'sort_order' => $w]);
            }
            $exercise = SkillExercise::factory()->create(['curriculum_unit_id' => $unit->id]);
            ExerciseQuestion::factory()->count(6)->create(['skill_exercise_id' => $exercise->id]);
            ExerciseQuestion::factory()->gapFill()->count(2)->create(['skill_exercise_id' => $exercise->id]);
            SkillExercise::factory()->writing()->create(['curriculum_unit_id' => $unit->id]);
            $topic = Topic::factory()->create(['curriculum_unit_id' => $unit->id]);
            SentencePattern::factory()->count(5)->create(['topic_id' => $topic->id]);
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    /**
     * A class list with an English sheet giving each student's term average. Invented names only.
     *
     * @param  array<string, ?float>  $marks  name => term average
     */
    private function scoreSheet(array $marks): void
    {
        $esc = fn ($value) => htmlspecialchars((string) $value);
        $cell = fn (string $ref, $value) => $value === null ? '' : "<c r=\"{$ref}\" t=\"inlineStr\"><is><t>{$esc($value)}</t></is></c>";
        $sheet = fn (string $rows) => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$rows.'</sheetData></worksheet>';

        $list = '<row r="3">'.$cell('A3', 'Lớp: 6A').'</row><row r="5">'.$cell('A5', 'STT').$cell('C5', 'Họ và tên').'</row>';
        $english = '<row r="3">'.$cell('A3', 'Lớp: 6A').$cell('G3', 'Môn học: NGOẠI NGỮ 1 - GV: Cô Giáo').'</row>'
            .'<row r="5">'.$cell('A5', 'STT').$cell('C5', 'Họ và tên').$cell('F5', 'ĐĐGtx').$cell('K5', "ĐĐG\ngk").$cell('M5', 'ĐTBmhk1').'</row>';
        $r = 7;
        foreach ($marks as $name => $mark) {
            $list .= "<row r=\"{$r}\">".$cell("A{$r}", $r - 6).$cell("C{$r}", $name).'</row>';
            $english .= "<row r=\"{$r}\">".$cell("A{$r}", $r - 6).$cell("C{$r}", $name).$cell("F{$r}", '7').$cell("M{$r}", $mark).'</row>';
            $r++;
        }

        $zip = new ZipArchive;
        $zip->open($this->folder.'/6A.xlsx', ZipArchive::CREATE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Toán" sheetId="1" r:id="rId1"/><sheet name="Ngoạingữ1" sheetId="2" r:id="rId2"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Target="worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet($list));
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet($english));
        $zip->close();
    }

    /**
     * @param  list<string>  $names
     */
    private function students(array $names): void
    {
        foreach ($names as $name) {
            // Fixed usernames: each student's history is drawn from their username.
            $this->classroom->students()->attach(User::factory()->student()->create(['name' => $name, 'username' => 'hs.test'.crc32($name)]));
        }
    }

    private function seedActivity(): void
    {
        $seeder = app(SchoolActivitySeeder::class);
        $seeder->path = $this->folder;
        $seeder->until = self::UNTIL;
        app()->call([$seeder, 'run']);
    }

    /**
     * @param  list<int>  $ids
     * @return array{days: float, score: float}
     */
    private function averages(array $ids): array
    {
        $attempts = ExerciseAttempt::query()->whereIn('user_id', $ids)->get();

        return [
            'days' => DB::table('learning_days')->whereIn('user_id', $ids)->count() / count($ids),
            'score' => $attempts->sum('score') / max(1, $attempts->sum('max_score')),
        ];
    }

    public function test_stronger_students_practise_more_and_score_higher(): void
    {
        $strong = array_map(fn ($i) => "Học Sinh Giỏi {$i}", range(1, 12));
        $weak = array_map(fn ($i) => "Học Sinh Yếu {$i}", range(1, 12));
        $this->students([...$strong, ...$weak]);
        $this->scoreSheet([...array_fill_keys($strong, 9.4), ...array_fill_keys($weak, 3.2)]);

        $this->seedActivity();

        $ids = fn (array $names) => User::query()->whereIn('name', $names)->pluck('id')->all();
        $good = $this->averages($ids($strong));
        $poor = $this->averages($ids($weak));

        $this->assertGreaterThan($poor['days'] * 1.5, $good['days']);
        $this->assertGreaterThan($poor['score'] + 0.2, $good['score']);
        $this->assertGreaterThan(0, DB::table('flashcard_progress')->count());
        $this->assertGreaterThan(0, DB::table('pattern_reveals')->count());
    }

    public function test_every_record_is_consistent_and_inside_the_term(): void
    {
        $this->students(['Học Sinh Một', 'Học Sinh Hai', 'Học Sinh Ba']);
        $this->scoreSheet(['Học Sinh Một' => 8.0, 'Học Sinh Hai' => 6.0, 'Học Sinh Ba' => null]);

        $this->seedActivity();

        $timezone = config('app.display_timezone');
        $days = DB::table('learning_days')->get()->groupBy('user_id')->map(fn ($rows) => $rows->pluck('day')->map(fn ($d) => substr($d, 0, 10))->all());
        // A student without a mark is given the class average, so everyone practises.
        $this->assertCount(3, $days);

        foreach (ExerciseAttempt::query()->with('exercise.questions')->get() as $attempt) {
            $local = $attempt->created_at->setTimezone($timezone);
            $this->assertTrue($local->betweenIncluded(SchoolActivitySeeder::start(), '2026-12-06 23:59:59'));
            $this->assertContains($local->toDateString(), $days[$attempt->user_id]);
            $this->assertNotSame('writing', $attempt->exercise->skill->value);

            // The mark is what the app would give for the answers recorded.
            $right = $attempt->exercise->questions->filter(fn ($q) => $q->isCorrect($attempt->answers[$q->id]['given'] ?? null))->count();
            $this->assertSame($right, $attempt->score);
            $this->assertSame($attempt->exercise->questions->count(), $attempt->max_score);
        }

        $this->assertSame(0, DB::table('exercise_attempts')->whereNotNull('written_answer')->count());

        // Role-plays happen on learning days, and each review counts the sentences it marks.
        $conversations = DB::table('conversations')->get();
        $this->assertNotEmpty($conversations);
        foreach ($conversations as $conversation) {
            $day = CarbonImmutable::parse($conversation->created_at, 'UTC')->setTimezone($timezone)->toDateString();
            $this->assertContains($day, $days[$conversation->user_id]);
            $review = DB::table('roleplay_reviews')->where('conversation_id', $conversation->id)->first();
            $items = DB::table('roleplay_review_items')->where('roleplay_review_id', $review->id)->get();
            $this->assertSame(DB::table('conversation_messages')->where('conversation_id', $conversation->id)->where('role', 'student')->count(), $review->reviewed_count);
            $this->assertSame($items->where('is_good', true)->count(), $review->good_count);
            $this->assertTrue($items->every(fn ($item) => $item->is_good ? $item->better_en === null : $item->better_en !== null));
        }

        // The English teacher's vocabulary checks: built from the unit's words, assigned to the class.
        $checks = SkillExercise::query()->where('skill', 'language')->with('questions')->get();
        $this->assertCount(3, $checks);
        foreach ($checks as $check) {
            $this->assertSame($this->teacher->id, $check->owner_id);
            $this->assertCount(8, $check->questions);
            $this->assertTrue($check->questions->every(fn ($q) => in_array($q->answer, $q->options, true) && count(array_unique($q->options)) === 4));
            $opens = DB::table('assignments')->where('skill_exercise_id', $check->id)->where('classroom_id', $this->classroom->id)->value('created_at');
            $this->assertNotNull($opens);
            $this->assertTrue($check->attempts()->get()->every(fn ($attempt) => $attempt->created_at->gte(CarbonImmutable::parse($opens, 'UTC')->startOfDay())));
        }
        $this->assertGreaterThan(0, ExerciseAttempt::query()->whereIn('skill_exercise_id', $checks->pluck('id'))->count());
    }

    public function test_the_english_teacher_sets_the_school_s_own_papers_week_by_week(): void
    {
        // Three papers the school loaded in and gave the class all on one day.
        $uploader = User::factory()->admin()->create();
        $papers = collect(range(1, 3))->map(function (int $number) use ($uploader) {
            $paper = SkillExercise::factory()->draft()->create([
                'curriculum_unit_id' => null,
                'owner_id' => $uploader->id,
                'source' => ExerciseSource::Upload,
                'grade' => 6,
                'skill' => SkillType::Language,
                'title_vi' => "Đề thi giữa học kì 1 - Đề số {$number} - Tiếng Anh 6 Global Success",
            ]);
            ExerciseQuestion::factory()->count(5)->create(['skill_exercise_id' => $paper->id]);
            $assignment = Assignment::query()->create([
                'skill_exercise_id' => $paper->id,
                'classroom_id' => $this->classroom->id,
                'assigned_by' => $uploader->id,
                'due_at' => self::UNTIL.' 14:00:00',
            ]);
            DB::table('assignments')->where('id', $assignment->id)
                ->update(['created_at' => self::UNTIL.' 02:00:00', 'updated_at' => self::UNTIL.' 02:00:00']);

            return $paper;
        });

        $this->students(['Học Sinh Một', 'Học Sinh Hai', 'Học Sinh Ba']);
        $this->scoreSheet(['Học Sinh Một' => 9.0, 'Học Sinh Hai' => 7.0, 'Học Sinh Ba' => 5.0]);

        $this->seedActivity();

        $timezone = config('app.display_timezone');
        $start = CarbonImmutable::parse(SchoolActivitySeeder::start(), $timezone);
        $assignments = DB::table('assignments')->orderBy('created_at')->get();

        // One piece of homework a week at most, all from the class's English teacher.
        $this->assertTrue($assignments->every(fn ($row) => $row->assigned_by === $this->teacher->id));
        $this->assertTrue($assignments->every(fn ($row) => $row->classroom_id === $this->classroom->id));
        $weeks = $assignments->map(fn ($row) => (int) floor($start->diffInDays(CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone($timezone)) / 7));
        $this->assertSame($weeks->count(), $weeks->unique()->count());

        // Each paper the school gave the class is now dated to a week of the trial, set by the
        // class's English teacher, and published: a class cannot do a draft.
        $this->assertCount(3, $assignments->whereIn('skill_exercise_id', $papers->pluck('id')->all()));
        foreach ($papers as $paper) {
            $row = $assignments->firstWhere('skill_exercise_id', $paper->id);
            $set = CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone($timezone);
            $this->assertTrue($set->betweenIncluded($start, CarbonImmutable::parse(self::UNTIL, $timezone)));
            $this->assertTrue(CarbonImmutable::parse($row->due_at, 'UTC')->gt($set));
            $this->assertSame(TopicStatus::Published, $paper->refresh()->status);
        }

        // The papers are spread over the trial rather than all set in the same week.
        $paperWeeks = $papers->map(fn (SkillExercise $paper) => (int) floor($start->diffInDays(
            CarbonImmutable::parse($assignments->firstWhere('skill_exercise_id', $paper->id)->created_at, 'UTC')->setTimezone($timezone)) / 7));
        $this->assertGreaterThan(8, $paperWeeks->max() - $paperWeeks->min());

        // Every hand-in falls inside the week its homework was open, on a day the student practised.
        $days = DB::table('learning_days')->get()->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('day')->map(fn ($day) => substr((string) $day, 0, 10))->all());
        $handins = ExerciseAttempt::query()->whereIn('skill_exercise_id', $papers->pluck('id'))->get();
        $this->assertNotEmpty($handins);
        foreach ($handins as $handin) {
            $opens = CarbonImmutable::parse($assignments->firstWhere('skill_exercise_id', $handin->skill_exercise_id)->created_at, 'UTC')->setTimezone($timezone);
            $day = $handin->created_at->setTimezone($timezone);
            $this->assertTrue($day->betweenIncluded($opens->startOfDay(), $opens->addDays(7)));
            $this->assertContains($day->toDateString(), $days[$handin->user_id]);
        }
    }

    public function test_a_class_outside_the_trial_gets_no_history(): void
    {
        $this->students(['Học Sinh Một']);
        $this->scoreSheet(['Học Sinh Một' => 8.0]);
        config(['school.pilot_classes' => ['9G']]);

        $this->seedActivity();

        $this->assertSame(0, DB::table('learning_days')->count());
        $this->assertSame(0, DB::table('exercise_attempts')->count());
        $this->assertSame(0, DB::table('conversations')->count());
    }

    public function test_running_again_changes_nothing(): void
    {
        $this->students(['Học Sinh Một', 'Học Sinh Hai']);
        $this->scoreSheet(['Học Sinh Một' => 8.5, 'Học Sinh Hai' => 5.5]);

        $this->seedActivity();
        $counts = fn () => collect(['exercise_attempts', 'learning_days', 'flashcard_progress', 'pattern_reveals', 'conversations', 'conversation_messages', 'roleplay_reviews', 'skill_exercises', 'exercise_questions', 'assignments'])->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();
        $first = $counts();
        $this->seedActivity();

        $this->assertGreaterThan(0, $first['exercise_attempts']);
        $this->assertGreaterThan(0, $first['conversations']);
        $this->assertSame($first, $counts());
    }

    public function test_a_student_who_already_practised_gets_history_only_before_their_first_day(): void
    {
        $this->students(['Học Sinh Một']);
        $student = User::query()->where('name', 'Học Sinh Một')->first();
        DB::table('learning_days')->insert(['user_id' => $student->id, 'day' => '2026-11-20']);
        $unit = CurriculumUnit::query()->orderBy('number')->first();
        DB::table('flashcard_progress')->insert(['user_id' => $student->id, 'curriculum_unit_id' => $unit->id, 'known' => '["mine"]', 'quiz_stars' => 1, 'created_at' => '2026-11-20 13:00:00', 'updated_at' => '2026-11-20 13:00:00']);
        $this->scoreSheet(['Học Sinh Một' => 9.0]);

        $this->seedActivity();

        $days = DB::table('learning_days')->orderBy('day')->pluck('day')->map(fn ($d) => substr($d, 0, 10));
        $this->assertGreaterThan(1, $days->count());
        $this->assertSame('2026-11-20', $days->last());
        $this->assertTrue($days->slice(0, -1)->every(fn ($d) => $d < '2026-11-20'));
        $this->assertTrue(ExerciseAttempt::query()->whereHas('exercise', fn ($q) => $q->where('skill', '!=', 'language'))->get()->every(fn ($a) => $a->created_at->setTimezone(config('app.display_timezone'))->toDateString() < '2026-11-20'));
        // Their own flashcard record is kept as it was.
        $this->assertSame('["mine"]', DB::table('flashcard_progress')->where('curriculum_unit_id', $unit->id)->value('known'));

        $count = DB::table('learning_days')->count();
        $this->seedActivity();
        $this->assertSame($count, DB::table('learning_days')->count());
    }
}
