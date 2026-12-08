<?php

namespace Tests\Feature\Classrooms;

use App\Actions\Classrooms\PromoteClassroom;
use App\Enums\Achievement;
use App\Livewire\Auth\Login;
use App\Livewire\Classrooms\Index;
use App\Livewire\Classrooms\Promote;
use App\Livewire\Classrooms\Show;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\User;
use App\Models\UserAchievement;
use App\Services\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * End of the school year (discovery Session 30): school leaders move classes up a grade, students
 * keep everything they earned, the old class is kept read-only, and students who leave school
 * after grade 9 are locked out and deleted a year later.
 */
class PromoteClassroomTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->teacher = User::factory()->teacher()->create();
    }

    private function classWith(int $grade, string $name, int $students = 2): Classroom
    {
        $classroom = Classroom::factory()->taughtBy($this->teacher)->create(['name' => $name, 'grade' => $grade]);
        $classroom->students()->attach(User::factory()->student()->count($students)->create());

        return $classroom;
    }

    public function test_the_school_year_turns_over_in_august(): void
    {
        $this->assertSame('2026-2027', SchoolYear::current(CarbonImmutable::parse('2026-12-07')));
        $this->assertSame('2025-2026', SchoolYear::current(CarbonImmutable::parse('2026-07-31')));
        $this->assertSame('2026-2027', SchoolYear::current(CarbonImmutable::parse('2026-08-01')));
        $this->assertSame('2027-2028', SchoolYear::next('2026-2027'));
    }

    public function test_a_leader_moves_a_class_up_and_the_students_keep_their_badges(): void
    {
        $old = $this->classWith(6, '6A');
        $student = $old->students()->first();
        UserAchievement::query()->create(['user_id' => $student->id, 'achievement' => Achievement::Streak7->value, 'earned_at' => now()]);
        $lastYear = Assignment::factory()->create(['classroom_id' => $old->id]);
        $lastYear->exercise->update(['title_vi' => 'Bài của năm ngoái']);
        $this->actingAs($student)->get(route('assignments.index'))->assertSee('Bài của năm ngoái');

        Livewire::actingAs($this->admin)->test(Promote::class, ['classroom' => $old])
            ->assertSet('newClassName', '7A')
            ->call('promote')
            ->assertRedirect(route('classrooms.index'));

        $new = Classroom::query()->where('name', '7A')->sole();
        $this->assertSame(7, $new->grade);
        $this->assertSame(SchoolYear::next($old->school_year), $new->school_year);
        $this->assertSame(2, $new->students()->count());
        $this->assertTrue($old->fresh()->isArchived());

        // The student now studies the grade 7 programme, keeps the badge and no longer sees last
        // year's class or its work.
        $this->assertSame(7, $student->currentGrade());
        $this->assertSame(1, $student->achievements()->count());
        $this->assertSame(['7A'], $student->classrooms()->pluck('name')->all());
        $this->actingAs($student)->get(route('assignments.index'))->assertOk()->assertDontSee($lastYear->exercise->title_vi);
    }

    public function test_the_old_class_stays_readable_but_nobody_works_in_it(): void
    {
        $old = $this->classWith(6, '6A');
        app(PromoteClassroom::class)->handle($old, $old->students()->pluck('users.id')->mapWithKeys(fn ($id) => [$id => 'new'])->all(), '7A');

        $this->actingAs($this->teacher)->get(route('classrooms.show', $old))->assertOk()->assertSee('6A · '.SchoolYear::label($old->school_year));
        $this->actingAs($this->teacher)->get(route('classrooms.progress', $old))->assertOk();
        $this->assertFalse($this->teacher->can('teach', $old->fresh()));
        $this->assertFalse($this->admin->can('promote', $old->fresh()));

        // Past classes are out of the class list until asked for.
        Livewire::actingAs($this->admin)->test(Index::class)->assertDontSee(route('classrooms.show', $old))
            ->assertSee('7A')
            ->set('archived', true)
            ->assertSee(route('classrooms.show', $old));
    }

    public function test_one_student_repeats_the_year_and_another_joins_a_different_class(): void
    {
        $old = $this->classWith(6, '6A', 3);
        $next = SchoolYear::next($old->school_year);
        $repeat = Classroom::factory()->create(['name' => '6A', 'grade' => 6, 'school_year' => $next]);
        $other = Classroom::factory()->create(['name' => '7B', 'grade' => 7, 'school_year' => $next]);
        [$a, $b, $c] = $old->students()->orderBy('users.id')->pluck('users.id')->all();

        Livewire::actingAs($this->admin)->test(Promote::class, ['classroom' => $old])
            ->set("placements.{$b}", (string) $repeat->id)
            ->set("placements.{$c}", (string) $other->id)
            ->call('promote');

        $this->assertSame([$a], Classroom::query()->where('name', '7A')->sole()->students()->pluck('users.id')->all());
        $this->assertSame([$b], $repeat->students()->pluck('users.id')->all());
        $this->assertSame([$c], $other->students()->pluck('users.id')->all());
    }

    public function test_a_class_cannot_be_moved_into_a_class_of_this_year(): void
    {
        $old = $this->classWith(6, '6A', 1);
        $sameYear = Classroom::factory()->create(['name' => '7C', 'grade' => 7]);

        Livewire::actingAs($this->admin)->test(Promote::class, ['classroom' => $old])
            ->set('placements.'.$old->students()->value('users.id'), (string) $sameYear->id)
            ->call('promote')
            ->assertHasErrors('placements');

        $this->assertFalse($old->fresh()->isArchived());
    }

    public function test_only_school_leaders_move_a_class_up(): void
    {
        $old = $this->classWith(6, '6A');

        $this->actingAs($this->teacher)->get(route('classrooms.promote', $old))->assertForbidden();
        Livewire::actingAs($this->teacher)->test(Show::class, ['classroom' => $old])->assertDontSee(route('classrooms.promote', $old));
        Livewire::actingAs($this->admin)->test(Show::class, ['classroom' => $old])->assertSee(route('classrooms.promote', $old));
    }

    public function test_grade_nine_students_leave_school_and_cannot_sign_in(): void
    {
        $old = $this->classWith(9, '9A', 1);
        $student = $old->students()->first();
        $student->update(['username' => 'hs.leaver', 'password' => 'secret-123']);

        Livewire::actingAs($this->admin)->test(Promote::class, ['classroom' => $old])
            ->assertSet('placements.'.$student->id, PromoteClassroom::GRADUATE)
            ->call('promote');

        $this->assertNotNull($student->fresh()->graduated_at);
        $this->assertFalse(Classroom::query()->where('name', '9A')->exists());

        auth()->logout();
        Livewire::test(Login::class)
            ->set('username', 'hs.leaver')->set('password', 'secret-123')
            ->call('login')
            ->assertHasErrors(['username' => __('auth.graduated')]);
        $this->assertGuest();

        // A session opened before leaving school is closed.
        $this->actingAs($student->fresh())->get(route('home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_accounts_of_students_who_left_are_deleted_a_year_later_or_earlier_by_a_leader(): void
    {
        $old = $this->classWith(9, '9A', 2);
        [$first, $second] = $old->students()->get()->all();
        app(PromoteClassroom::class)->handle($old, [$first->id => 'graduate', $second->id => 'graduate']);
        UserAchievement::query()->create(['user_id' => $first->id, 'achievement' => Achievement::Streak3->value, 'earned_at' => now()]);

        $this->artisan('students:delete-old-graduates')->expectsOutput('Accounts deleted: 0');

        // A year on, only the student who left first is due.
        $this->travel(366)->days();
        $second->forceFill(['graduated_at' => now()->subDays(10)])->save();
        $this->artisan('students:delete-old-graduates')->expectsOutput('Accounts deleted: 1');
        $this->assertNull(User::withTrashed()->find($first->id));
        $this->assertSame(0, UserAchievement::query()->where('user_id', $first->id)->count());

        Livewire::actingAs($this->admin)->test(Show::class, ['classroom' => $old->fresh()])
            ->call('deleteGraduates')
            ->assertDispatched('notify');
        $this->assertNull(User::withTrashed()->find($second->id));
    }

    public function test_a_class_name_is_reused_each_school_year(): void
    {
        Classroom::factory()->create(['name' => '7A']);
        $next = SchoolYear::next(SchoolYear::current());

        Livewire::actingAs($this->admin)->test(Index::class)
            ->set('name', '7A')->call('create')->assertHasErrors('name')
            ->set('schoolYear', $next)->call('create')->assertHasNoErrors();

        $this->assertSame(1, Classroom::query()->where('name', '7A')->where('school_year', $next)->count());
    }
}
