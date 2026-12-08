<?php

namespace Tests\Feature\Classrooms;

use App\Livewire\Classrooms\Show;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A school leader adds students to a class and removes them again.
 */
class RemoveStudentTest extends TestCase
{
    use RefreshDatabase;

    private Classroom $classroom;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->classroom = Classroom::factory()->create(['name' => '6A', 'grade' => 6]);
        $this->student = User::factory()->student()->create(['name' => 'Học Sinh Một']);
        $this->classroom->students()->attach($this->student);
    }

    public function test_a_school_leader_adds_and_removes_a_student(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(Show::class, ['classroom' => $this->classroom])
            ->set('studentNames', 'Học Sinh Hai')
            ->call('addStudents')
            ->assertHasNoErrors()
            ->call('removeStudent', $this->student->id)
            ->assertDispatched('notify')
            ->assertDontSee('Học Sinh Một');

        $this->assertSame(['Học Sinh Hai'], $this->classroom->students()->pluck('name')->all());
        $this->assertSoftDeleted($this->student);
        // The username stays taken, so it is never given to anyone else.
        $this->assertTrue(User::withTrashed()->where('username', $this->student->username)->exists());
    }

    public function test_a_removed_student_can_no_longer_sign_in(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(Show::class, ['classroom' => $this->classroom])
            ->call('removeStudent', $this->student->id);

        $this->assertFalse(auth()->guard('web')->validate(['username' => $this->student->username, 'password' => 'password']));
    }

    public function test_a_student_in_another_class_keeps_their_account(): void
    {
        Classroom::factory()->create(['name' => '6B', 'grade' => 6])->students()->attach($this->student);

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(Show::class, ['classroom' => $this->classroom])
            ->call('removeStudent', $this->student->id);

        $this->assertNotSoftDeleted($this->student);
        $this->assertSame(['6B'], $this->student->classrooms()->pluck('name')->all());
    }

    public function test_only_a_school_leader_removes_students(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->classroom->staff()->attach($teacher, ['duty' => 'english_teacher']);

        Livewire::actingAs($teacher)
            ->test(Show::class, ['classroom' => $this->classroom])
            ->assertDontSee(__('classrooms.remove_student_confirm', ['name' => 'Học Sinh Một']))
            ->call('removeStudent', $this->student->id)
            ->assertForbidden();

        $this->assertNotSoftDeleted($this->student);
    }

    public function test_a_student_of_another_class_cannot_be_removed_from_here(): void
    {
        $other = User::factory()->student()->create();
        Classroom::factory()->create(['name' => '7A', 'grade' => 7])->students()->attach($other);

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(Show::class, ['classroom' => $this->classroom])
            ->call('removeStudent', $other->id);
    }
}
