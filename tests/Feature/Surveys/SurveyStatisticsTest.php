<?php

namespace Tests\Feature\Surveys;

use App\Actions\Surveys\BuildSurveyResults;
use App\Actions\Surveys\CompareSurveyRounds;
use App\Livewire\Surveys\Results;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-065: the results page sums up the agreement questions and sets them beside the earlier round.
 */
class SurveyStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mean_falls_in_one_of_five_equal_bands(): void
    {
        $bands = [[1.00, 1], [1.80, 1], [1.81, 2], [2.60, 2], [2.61, 3], [3.40, 3], [3.41, 4], [4.20, 4], [4.21, 5], [5.00, 5]];

        foreach ($bands as [$mean, $level]) {
            $this->assertSame($level, BuildSurveyResults::level($mean), "mean {$mean}");
        }
    }

    public function test_a_scale_question_gets_the_share_who_agree_are_unsure_or_disagree(): void
    {
        $survey = Survey::factory()->open()->create();
        $scale = SurveyQuestion::factory()->for($survey)->create(['position' => 1]);

        foreach ([1, 3, 4, 5] as $value) {
            $this->answer($survey, User::factory()->student()->create(), [$scale->id => $value]);
        }

        $row = app(BuildSurveyResults::class)->handle($survey)['questions'][0];

        $this->assertSame(3.25, $row['mean']);
        $this->assertSame(3, $row['level']);
        $this->assertSame([50, 25, 25], [$row['agree'], $row['unsure'], $row['disagree']]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Results::class, ['survey' => $survey])
            ->assertSee(__('surveys.summary_title'))
            ->assertSee(__('surveys.scale_summary', ['agree' => 50, 'unsure' => 25, 'disagree' => 25]))
            ->assertSee(__('surveys.scale.3'))
            ->assertDontSee(__('surveys.compare_title'));
    }

    public function test_the_after_round_is_compared_with_the_before_round_on_the_shared_questions(): void
    {
        $before = Survey::factory()->closed()->create(['title' => 'Trước thử nghiệm', 'opened_at' => now()->subMonth()]);
        $shared = SurveyQuestion::factory()->for($before)->create(['position' => 1, 'prompt' => 'Em tự tin khi nói.']);

        $after = Survey::factory()->open()->create(['title' => 'Sau thử nghiệm']);
        $sharedAfter = SurveyQuestion::factory()->for($after)->create(['position' => 1, 'prompt' => 'Em tự tin khi nói.']);
        $onlyAfter = SurveyQuestion::factory()->for($after)->create(['position' => 2, 'prompt' => 'Phần mềm dễ sử dụng.']);

        // Neither a teacher survey nor a draft asking the same question is the earlier round.
        $teachers = Survey::factory()->forTeachers()->closed()->create(['opened_at' => now()->subWeek()]);
        SurveyQuestion::factory()->for($teachers)->create(['prompt' => 'Em tự tin khi nói.']);
        $draft = Survey::factory()->create();
        SurveyQuestion::factory()->for($draft)->create(['prompt' => 'Em tự tin khi nói.']);

        [$a, $b] = User::factory()->student()->count(2)->create();
        $this->answer($before, $a, [$shared->id => 2]);
        $this->answer($before, $b, [$shared->id => 3]);
        $this->answer($after, $a, [$sharedAfter->id => 4, $onlyAfter->id => 5]);
        $this->answer($after, $b, [$sharedAfter->id => 5, $onlyAfter->id => 4]);

        $results = app(BuildSurveyResults::class)->handle($after);
        $comparison = app(CompareSurveyRounds::class)->handle($after, $results);

        $this->assertTrue($comparison['baseline']->is($before));
        $this->assertCount(1, $comparison['rows']);
        $this->assertSame(2.0, $comparison['rows'][0]['change']);
        $this->assertSame([0, 100], [$comparison['rows'][0]['before']['agree'], $comparison['rows'][0]['after']['agree']]);

        $this->assertNull(app(CompareSurveyRounds::class)->handle($before, app(BuildSurveyResults::class)->handle($before)));

        Livewire::actingAs(User::factory()->admin()->create())->test(Results::class, ['survey' => $after])
            ->assertSee(__('surveys.compare_title'))
            ->assertSee(__('surveys.compare_hint', ['title' => 'Trước thử nghiệm']))
            ->assertSee('+2.00');
    }

    public function test_a_draft_has_no_earlier_round(): void
    {
        $before = Survey::factory()->closed()->create();
        SurveyQuestion::factory()->for($before)->create();
        $draft = Survey::factory()->create();
        SurveyQuestion::factory()->for($draft)->create();

        $this->assertNull(app(CompareSurveyRounds::class)->handle($draft, app(BuildSurveyResults::class)->handle($draft)));
    }

    /**
     * @param  array<int, mixed>  $answers
     */
    private function answer(Survey $survey, User $user, array $answers): void
    {
        $response = $survey->responses()->create(['user_id' => $user->id]);

        foreach ($answers as $questionId => $value) {
            $response->answers()->create(['survey_question_id' => $questionId, 'value' => $value]);
        }
    }
}
