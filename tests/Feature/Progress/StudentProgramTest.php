<?php

namespace Tests\Feature\Progress;

use App\Actions\Progress\BuildStudentProgram;
use App\Livewire\Classrooms\Show as ClassroomPage;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
use App\Models\SkillExercise;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentProgramTest extends TestCase
{
    use RefreshDatabase;

    private Classroom $classroom;

    private User $student;

    /** @var list<CurriculumUnit> */
    private array $units = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([1, 2, 3] as $number) {
            $unit = CurriculumUnit::factory()->create(['grade' => 6, 'number' => $number, 'title_vi' => "Bài số {$number}"]);
            foreach (range(1, 10) as $i) {
                UnitVocabulary::factory()->for($unit, 'unit')->create(['word' => "word{$number}x{$i}"]);
            }
            $this->units[] = $unit;
        }

        $this->classroom = Classroom::factory()->taughtBy()->create(['grade' => 6]);
        $this->student = User::factory()->student()->create();
        $this->classroom->students()->attach($this->student);
    }

    private function study(CurriculumUnit $unit, int $known, int $stars): void
    {
        FlashcardProgress::create([
            'user_id' => $this->student->id,
            'curriculum_unit_id' => $unit->id,
            'known' => array_map(fn ($i) => "word{$unit->number}x{$i}", range(1, $known) ?: []),
            'quiz_stars' => $stars,
        ]);
    }

    public function test_a_unit_is_finished_with_most_words_known_and_the_quiz_passed(): void
    {
        $this->study($this->units[0], 8, 2);   // finished
        $this->study($this->units[1], 10, 1);  // quiz not passed

        $program = app(BuildStudentProgram::class)->handle($this->student);

        $this->assertSame([true, false, false], $program['units']->pluck('done')->all());
        $this->assertSame(1, $program['doneCount']);
        // No unit set by the teacher: the first unfinished one.
        $this->assertTrue($program['current']['unit']->is($this->units[1]));
        $this->assertFalse($program['setByTeacher']);
        $this->assertSame('quiz', $program['plan'][0]['kind']);
    }

    public function test_the_teachers_unit_drives_the_students_day(): void
    {
        $this->classroom->update(['current_unit_id' => $this->units[2]->id]);
        $exercise = SkillExercise::factory()->for($this->units[2], 'unit')->create(['title_vi' => 'Nghe về thời tiết']);

        $program = app(BuildStudentProgram::class)->handle($this->student);

        $this->assertTrue($program['setByTeacher']);
        $this->assertTrue($program['current']['unit']->is($this->units[2]));
        $this->assertSame(['words', 'exercise'], array_column($program['plan'], 'kind'));
        $this->assertSame(10, $program['plan'][0]['count']);

        $this->actingAs($this->student)->get(route('home'))
            ->assertOk()
            ->assertSee(__('dashboard.today_unit', ['unit' => 'Unit 3', 'title' => 'Bài số 3']))
            ->assertSee(__('dashboard.task_words', ['count' => 10]))
            ->assertSee('Nghe về thời tiết')
            ->assertSee(__('dashboard.program_set_by_teacher', ['unit' => 'Unit 3']));
    }

    public function test_the_teacher_sets_and_clears_the_unit_of_their_own_class_only(): void
    {
        Livewire::actingAs($this->classroom->englishTeachers()->first())
            ->test(ClassroomPage::class, ['classroom' => $this->classroom])
            ->call('setCurrentUnit', (string) $this->units[1]->id)
            ->assertDispatched('notify');

        $this->assertSame($this->units[1]->id, $this->classroom->fresh()->current_unit_id);

        Livewire::actingAs($this->classroom->englishTeachers()->first())
            ->test(ClassroomPage::class, ['classroom' => $this->classroom])
            ->call('setCurrentUnit', '');

        $this->assertNull($this->classroom->fresh()->current_unit_id);

        Livewire::actingAs(User::factory()->teacher()->create())
            ->test(ClassroomPage::class, ['classroom' => $this->classroom])
            ->assertForbidden();
    }

    public function test_a_unit_of_another_grade_is_refused(): void
    {
        $grade9 = CurriculumUnit::factory()->create(['grade' => 9, 'number' => 5]);

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($this->classroom->englishTeachers()->first())
            ->test(ClassroomPage::class, ['classroom' => $this->classroom])
            ->call('setCurrentUnit', (string) $grade9->id);
    }
}
