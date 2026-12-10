<?php

namespace Tests\Feature\Progress;

use App\Actions\Progress\BuildTeachingStats;
use App\Livewire\Dashboard;
use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ExerciseAttempt;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The staff dashboard's learning statistics and charts.
 */
class TeachingStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Classroom $mine;

    private Classroom $other;

    private User $an;

    private User $binh;

    private User $chi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->teacher()->create();
        $this->mine = Classroom::factory()->taughtBy($this->teacher)->create(['name' => '6A', 'grade' => 6]);
        $this->other = Classroom::factory()->create(['name' => '7B', 'grade' => 7]);

        $this->an = User::factory()->student()->create(['name' => 'An']);
        $this->binh = User::factory()->student()->create(['name' => 'Bình']);
        $this->chi = User::factory()->student()->create(['name' => 'Chi']);
        $this->mine->students()->attach([$this->an->id, $this->binh->id]);
        $this->other->students()->attach($this->chi);

        $reading = SkillExercise::factory()->create(['skill' => 'reading']);
        $writing = SkillExercise::factory()->create(['skill' => 'writing']);

        // An: reading 8/10 (best of two tries) today and yesterday; Bình: writing 3/10 ten days ago.
        ExerciseAttempt::factory()->create(['user_id' => $this->an->id, 'skill_exercise_id' => $reading->id, 'score' => 5, 'max_score' => 10, 'created_at' => now()->subDay()]);
        ExerciseAttempt::factory()->create(['user_id' => $this->an->id, 'skill_exercise_id' => $reading->id, 'score' => 8, 'max_score' => 10, 'written_answer' => 'Bí mật của An']);
        ExerciseAttempt::factory()->create(['user_id' => $this->binh->id, 'skill_exercise_id' => $writing->id, 'score' => 3, 'max_score' => 10, 'created_at' => now()->subDays(10)]);
        ExerciseAttempt::factory()->create(['user_id' => $this->chi->id, 'skill_exercise_id' => $reading->id, 'score' => 10, 'max_score' => 10]);
    }

    public function test_a_teacher_sees_only_their_classes(): void
    {
        $stats = app(BuildTeachingStats::class)->handle($this->teacher);

        $this->assertSame(['6A'], $stats['classes']->pluck('name')->all());
        $this->assertSame(2, $stats['kpis']['students']);
        $this->assertSame(1, $stats['kpis']['activeWeek']);
        $this->assertSame(50, $stats['kpis']['activeShare']);
        $this->assertSame(55, $stats['kpis']['averageScore']); // (8 + 3) / 20
        $this->assertSame(2, $stats['kpis']['submissionsWeek']);

        // Against the 7 days before: Bình practised and handed in once ten days ago.
        $this->assertSame(1, $stats['kpis']['activePrev']);
        $this->assertSame(1, $stats['kpis']['submissionsPrev']);
        $this->assertCount(BuildTeachingStats::SPARK_DAYS, $stats['kpis']['activeSpark']);
        $this->assertSame(3, array_sum($stats['kpis']['submissionsSpark']));
        $this->assertSame(2, end($stats['kpis']['submissionsSpark']) + prev($stats['kpis']['submissionsSpark']));
    }

    public function test_the_weekly_chart_counts_speaking_as_ai_conversations(): void
    {
        // Speaking is the role-play: a conversation the student spoke in counts, an empty one does not.
        ConversationMessage::factory()->create(['conversation_id' => Conversation::factory()->create(['user_id' => $this->an->id])->id]);
        Conversation::factory()->create(['user_id' => $this->binh->id]);

        $stats = app(BuildTeachingStats::class)->handle($this->teacher);

        $this->assertSame(1, collect($stats['weekly'])->sum(fn ($week) => $week['counts']['speaking']));
        $this->assertArrayNotHasKey('roleplay', $stats['weekly'][0]['counts']);
    }

    public function test_the_charts_add_up(): void
    {
        $stats = app(BuildTeachingStats::class)->handle($this->teacher);

        $this->assertCount(BuildTeachingStats::DAYS, $stats['daily']);
        $this->assertSame(1, end($stats['daily'])['active']);
        $this->assertSame(['weak' => 1, 'average' => 0, 'fair' => 0, 'good' => 1], $stats['bands']);
        $this->assertSame(3, collect($stats['weekly'])->sum(fn ($week) => $week['counts']['reading'] + $week['counts']['writing']));

        $skills = collect($stats['skills'])->keyBy(fn ($row) => $row['skill']->value);
        $this->assertSame(80, $skills['reading']['percent']);
        $this->assertSame(30, $skills['writing']['percent']);
        $this->assertNull($skills['listening']['percent']);

        $this->assertSame(['Bình'], $stats['attention']->pluck('name')->all());
        $this->assertSame([['An', 2]], $stats['topStreaks']->map(fn ($row) => [$row['name'], $row['streak']])->all());
    }

    public function test_the_further_charts_add_up(): void
    {
        $stats = app(BuildTeachingStats::class)->handle($this->teacher);

        // Three exercises handed in by the teacher's students, all inside the weeks shown.
        $this->assertCount(BuildTeachingStats::WEEKS, $stats['scoreTrend']);
        $this->assertSame(3, collect($stats['scoreTrend'])->sum('attempts'));
        $this->assertSame(3, collect($stats['rhythm'])->flatten()->sum());

        $points = collect($stats['practiceVsScore']['points'])->sortBy('days')->values()->all();
        $this->assertSame([['days' => 1, 'score' => 30], ['days' => 2, 'score' => 80]], $points);
        $this->assertNull($stats['practiceVsScore']['r']);

        // One class, so no grade summary row: An is good (80%), Bình weak (30%).
        $this->assertCount(1, $stats['classBands']);
        $this->assertSame(['weak' => 1, 'average' => 0, 'fair' => 0, 'good' => 1, 'none' => 0], $stats['classBands'][0]['values']);
        $this->assertSame(55, $stats['classBands'][0]['averageScore']);
        $this->assertSame([], $stats['units']);

        $this->actingAs($this->teacher)->get(route('home'))
            ->assertOk()
            ->assertSee(__('dashboard.chart_trend'))
            ->assertSee(__('dashboard.chart_scatter'))
            ->assertSee(__('dashboard.chart_rhythm'));
    }

    public function test_a_school_leader_compares_every_class(): void
    {
        $stats = app(BuildTeachingStats::class)->handle(User::factory()->admin()->create());

        $this->assertSame(['6A', '7B'], $stats['compare']->pluck('name')->all());
        $this->assertSame([55, 100], $stats['compare']->pluck('averageScore')->all());
        $this->assertSame([50, 100], $stats['compare']->pluck('activeShare')->all());

        // Two grades: each grade's summary row comes before its classes.
        $this->assertSame(['Khối 6', '6A', 'Khối 7', '7B'], array_column($stats['classBands'], 'label'));
        $this->assertSame([true, false, true, false], array_column($stats['classBands'], 'isGrade'));
        $this->assertSame(1, $stats['classBands'][3]['values']['good']);
    }

    public function test_the_class_filter_never_reaches_a_class_the_teacher_is_not_in(): void
    {
        $this->assertSame(['6A'], app(BuildTeachingStats::class)->handle($this->teacher, $this->mine->id)['compare']->pluck('name')->all());
        $this->assertSame(0, app(BuildTeachingStats::class)->handle($this->teacher, $this->other->id)['kpis']['students']);

        Livewire::actingAs($this->teacher)->test(Dashboard::class)
            ->set('classroom', $this->other->id)
            ->assertDontSee('Chi');
    }

    public function test_the_dashboard_shows_figures_and_never_what_a_student_wrote(): void
    {
        $this->actingAs($this->teacher)->get(route('home'))
            ->assertOk()
            ->assertSee(__('dashboard.compare_title'))
            ->assertSee(__('dashboard.chart_weekly'))
            ->assertSee('55%')
            ->assertDontSee('Bí mật của An')
            ->assertDontSee('7B');
    }
}
