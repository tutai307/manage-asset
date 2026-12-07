<?php

namespace Tests\Feature\Progress;

use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\ExerciseAttempt;
use App\Models\ExerciseQuestion;
use App\Models\SentencePattern;
use App\Models\SkillExercise;
use App\Models\Topic;
use App\Models\UnitVocabulary;
use App\Models\User;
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = storage_path('framework/testing/activity-'.uniqid());
        File::ensureDirectoryExists($this->folder);

        $this->classroom = Classroom::factory()->create(['name' => '6A', 'grade' => 6]);

        foreach ([1, 2, 3] as $number) {
            $unit = CurriculumUnit::factory()->grade(6)->create(['number' => $number, 'term' => 1]);
            UnitVocabulary::factory()->count(8)->create(['curriculum_unit_id' => $unit->id]);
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
            $this->classroom->students()->attach(User::factory()->student()->create(['name' => $name]));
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
            $this->assertTrue($local->betweenIncluded(SchoolActivitySeeder::START, '2026-12-06 23:59:59'));
            $this->assertContains($local->toDateString(), $days[$attempt->user_id]);
            $this->assertNotSame('writing', $attempt->exercise->skill->value);

            // The mark is what the app would give for the answers recorded.
            $right = $attempt->exercise->questions->filter(fn ($q) => $q->isCorrect($attempt->answers[$q->id]['given'] ?? null))->count();
            $this->assertSame($right, $attempt->score);
            $this->assertSame($attempt->exercise->questions->count(), $attempt->max_score);
        }

        $this->assertSame(0, DB::table('conversations')->count());
        $this->assertSame(0, DB::table('exercise_attempts')->whereNotNull('written_answer')->count());
    }

    public function test_running_again_changes_nothing(): void
    {
        $this->students(['Học Sinh Một', 'Học Sinh Hai']);
        $this->scoreSheet(['Học Sinh Một' => 8.5, 'Học Sinh Hai' => 5.5]);

        $this->seedActivity();
        $counts = fn () => [DB::table('exercise_attempts')->count(), DB::table('learning_days')->count(), DB::table('flashcard_progress')->count(), DB::table('pattern_reveals')->count()];
        $first = $counts();
        $this->seedActivity();

        $this->assertGreaterThan(0, $first[0]);
        $this->assertSame($first, $counts());
    }

    public function test_a_student_who_already_practised_is_left_alone(): void
    {
        $this->students(['Học Sinh Một']);
        $student = User::query()->where('name', 'Học Sinh Một')->first();
        DB::table('learning_days')->insert(['user_id' => $student->id, 'day' => '2026-11-20']);
        $this->scoreSheet(['Học Sinh Một' => 9.0]);

        $this->seedActivity();

        $this->assertSame(1, DB::table('learning_days')->count());
        $this->assertSame(0, ExerciseAttempt::query()->count());
    }
}
