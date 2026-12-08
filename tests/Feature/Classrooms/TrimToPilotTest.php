<?php

namespace Tests\Feature\Classrooms;

use App\Enums\Achievement;
use App\Enums\SkillType;
use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\CurriculumUnit;
use App\Models\ExerciseAttempt;
use App\Models\SkillExercise;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * AM-061: the school keeps only its trial classes, and the practice history written for them is
 * cleared so it can be written again over the trial's dates. A student who really used the app is
 * protected by username, with the day their own practice began.
 */
class TrimToPilotTest extends TestCase
{
    use RefreshDatabase;

    /** Before the protected student's first real day, and after it. */
    private const EARLIER = '2026-10-05 13:00:00';

    private const LATER = '2026-12-03 13:00:00';

    private User $teacher;

    private Classroom $trial;

    private Classroom $outside;

    protected function setUp(): void
    {
        parent::setUp();

        config(['school.pilot_classes' => ['9G']]);

        $this->teacher = User::factory()->teacher()->create();
        $this->trial = Classroom::factory()->taughtBy($this->teacher)->create(['name' => '9G', 'grade' => 9]);
        $this->outside = Classroom::factory()->taughtBy($this->teacher)->create(['name' => '6A', 'grade' => 6]);
    }

    private function student(string $username, Classroom ...$classrooms): User
    {
        $student = User::factory()->student()->create(['username' => $username]);

        foreach ($classrooms as $classroom) {
            $classroom->students()->attach($student);
        }

        return $student;
    }

    /**
     * A day of practice of every kind an account holds.
     */
    private function practice(User $student, string $at, Achievement $badge = Achievement::Streak3): void
    {
        DB::table('learning_days')->insert(['user_id' => $student->id, 'day' => substr($at, 0, 10)]);
        ExerciseAttempt::factory()->create(['user_id' => $student->id, 'created_at' => $at]);
        Conversation::factory()->create(['user_id' => $student->id, 'created_at' => $at, 'updated_at' => $at]);
        DB::table('flashcard_progress')->insert([
            'user_id' => $student->id,
            'curriculum_unit_id' => CurriculumUnit::factory()->create()->id,
            'known' => '["market"]',
            'quiz_stars' => 2,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
        UserAchievement::query()->create([
            'user_id' => $student->id,
            'achievement' => $badge->value,
            'earned_at' => $at,
        ]);
    }

    private function vocabularyCheck(string $title, Classroom $classroom): SkillExercise
    {
        $exercise = SkillExercise::factory()->create([
            'owner_id' => $this->teacher->id,
            'skill' => SkillType::Language,
            'title_en' => $title,
        ]);

        DB::table('assignments')->insert([
            'skill_exercise_id' => $exercise->id,
            'classroom_id' => $classroom->id,
            'assigned_by' => $this->teacher->id,
        ]);

        return $exercise;
    }

    /**
     * @return array<string, int>
     */
    private function rowCounts(): array
    {
        return collect(['classrooms', 'users', 'learning_days', 'exercise_attempts', 'conversations',
            'flashcard_progress', 'user_achievements', 'assignments', 'skill_exercises'])
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }

    public function test_a_class_outside_the_trial_goes_with_the_accounts_only_it_holds(): void
    {
        $leaving = $this->student('hs.roi', $this->outside);
        $moved = $this->student('hs.chuyenlop', $this->outside, $this->trial);
        $this->practice($leaving, self::EARLIER);

        $this->artisan('school:trim-to-pilot', ['--force' => true])->assertSuccessful();

        $this->assertSame(['9G'], Classroom::query()->withArchived()->withTrashed()->pluck('name')->all());
        $this->assertFalse(User::query()->withTrashed()->whereKey($leaving->id)->exists());
        $this->assertSame(0, DB::table('learning_days')->where('user_id', $leaving->id)->count());
        $this->assertTrue(User::query()->whereKey($moved->id)->exists());
        $this->assertTrue(User::query()->whereKey($this->teacher->id)->exists());
    }

    public function test_the_trial_classes_practice_is_cleared_but_real_practice_is_kept(): void
    {
        $generated = $this->student('hs.sinhra', $this->trial);
        $real = $this->student('hs.phuong', $this->trial);
        $this->practice($generated, self::EARLIER);
        $this->practice($real, self::EARLIER);
        $this->practice($real, self::LATER, Achievement::Streak7);

        $this->artisan('school:trim-to-pilot', ['--keep' => ['hs.phuong:2026-12-01'], '--force' => true])->assertSuccessful();

        foreach (['learning_days', 'exercise_attempts', 'conversations', 'flashcard_progress', 'user_achievements'] as $table) {
            $this->assertSame(0, DB::table($table)->where('user_id', $generated->id)->count(), $table);
            $this->assertSame(1, DB::table($table)->where('user_id', $real->id)->count(), $table);
        }

        $this->assertSame('2026-12-03', substr((string) DB::table('learning_days')->where('user_id', $real->id)->value('day'), 0, 10));
    }

    public function test_a_protected_student_keeps_everything_when_no_day_is_given(): void
    {
        $real = $this->student('hs.phuong', $this->trial);
        $this->practice($real, self::EARLIER);

        $this->artisan('school:trim-to-pilot', ['--keep' => ['hs.phuong'], '--force' => true])->assertSuccessful();

        $this->assertSame(1, DB::table('learning_days')->where('user_id', $real->id)->count());
        $this->assertSame(1, DB::table('exercise_attempts')->where('user_id', $real->id)->count());
    }

    public function test_vocabulary_checks_lose_their_assignment_and_go_when_nothing_points_at_them(): void
    {
        $real = $this->student('hs.phuong', $this->trial);
        $gone = $this->student('hs.roi', $this->outside);

        $attempted = $this->vocabularyCheck('Unit 1 vocabulary check', $this->trial);
        $untouched = $this->vocabularyCheck('Unit 3 vocabulary check', $this->trial);
        $ofRemovedClass = $this->vocabularyCheck('Unit 2 vocabulary check', $this->outside);
        $written = SkillExercise::factory()->create(['owner_id' => $this->teacher->id, 'title_en' => 'My own reading test']);

        ExerciseAttempt::factory()->create(['user_id' => $real->id, 'skill_exercise_id' => $attempted->id, 'created_at' => self::LATER]);
        ExerciseAttempt::factory()->create(['user_id' => $gone->id, 'skill_exercise_id' => $ofRemovedClass->id, 'created_at' => self::EARLIER]);

        $this->artisan('school:trim-to-pilot', ['--keep' => ['hs.phuong:2026-12-01'], '--force' => true])->assertSuccessful();

        $this->assertSame(0, DB::table('assignments')->count());
        $this->assertTrue(SkillExercise::query()->whereKey($attempted->id)->exists());
        $this->assertSame(1, DB::table('exercise_attempts')->where('skill_exercise_id', $attempted->id)->count());
        $this->assertFalse(SkillExercise::query()->whereKey($untouched->id)->exists());
        $this->assertFalse(SkillExercise::query()->whereKey($ofRemovedClass->id)->exists());
        $this->assertTrue(SkillExercise::query()->whereKey($written->id)->exists(), 'A teacher’s own exercise is never removed.');
    }

    public function test_a_dry_run_changes_nothing(): void
    {
        $this->practice($this->student('hs.sinhra', $this->trial), self::EARLIER);
        $this->practice($this->student('hs.roi', $this->outside), self::EARLIER);
        $this->vocabularyCheck('Unit 1 vocabulary check', $this->trial);
        $before = $this->rowCounts();

        $this->artisan('school:trim-to-pilot', ['--dry-run' => true])
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        $this->assertSame($before, $this->rowCounts());
    }

    public function test_an_unknown_username_is_reported(): void
    {
        $this->student('hs.sinhra', $this->trial);

        $this->artisan('school:trim-to-pilot', ['--keep' => ['hs.khongco'], '--force' => true])
            ->expectsOutputToContain('hs.khongco')
            ->assertSuccessful();
    }
}
