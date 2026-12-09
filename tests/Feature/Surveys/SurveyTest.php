<?php

namespace Tests\Feature\Surveys;

use App\Enums\SurveyAudience;
use App\Enums\SurveyStatus;
use App\Livewire\Surveys\Edit;
use App\Livewire\Surveys\Index;
use App\Livewire\Surveys\Prompt;
use App\Livewire\Surveys\Results;
use App\Livewire\Surveys\Take;
use App\Models\Classroom;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\User;
use Database\Seeders\ResearchSurveySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-064: the administrator writes surveys; students and teachers answer the ones meant for them.
 */
class SurveyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_administrator_writes_a_draft_survey_with_every_question_type(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(Edit::class)
            ->set('title', 'Phiếu thử')
            ->set('audience', 'teachers')
            ->set('questions.0.prompt', 'Phần mềm dễ dùng.')
            ->call('addQuestion', 'single_choice')
            ->set('questions.1.prompt', 'Dùng ở đâu?')
            ->set('questions.1.options', "Ở trường\nỞ nhà\n\n")
            ->call('addQuestion', 'multiple_choice')
            ->set('questions.2.prompt', 'Khó gì?')
            ->set('questions.2.options', "A\nB")
            ->set('questions.2.allows_other', true)
            ->call('addQuestion', 'text')
            ->set('questions.3.prompt', 'Góp ý')
            ->call('save')
            ->assertHasNoErrors();

        $survey = Survey::query()->sole();
        $this->assertSame(SurveyStatus::Draft, $survey->status);
        $this->assertSame(SurveyAudience::Teachers, $survey->audience);
        $this->assertSame(['scale', 'single_choice', 'multiple_choice', 'text'], $survey->questions->map(fn ($q) => $q->type->value)->all());
        $this->assertSame(['Ở trường', 'Ở nhà'], $survey->questions[1]->choices());
        $this->assertTrue($survey->questions[2]->allows_other);
        $this->assertSame($admin->id, $survey->created_by);
    }

    public function test_a_choice_question_needs_two_choices(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())->test(Edit::class)
            ->set('title', 'Phiếu')
            ->set('questions.0.type', 'single_choice')
            ->set('questions.0.prompt', 'Chọn một')
            ->set('questions.0.options', 'Chỉ một')
            ->call('save')
            ->assertHasErrors(['questions.0.options']);

        $this->assertDatabaseCount('surveys', 0);
    }

    public function test_only_the_administrator_manages_surveys(): void
    {
        $survey = Survey::factory()->closed()->create();

        foreach ([User::factory()->teacher()->create(), User::factory()->student()->create()] as $user) {
            $this->actingAs($user)->get(route('surveys.create'))->assertForbidden();
            $this->actingAs($user)->get(route('surveys.results', $survey))->assertForbidden();
            $this->actingAs($user)->get(route('surveys.export', $survey))->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('surveys.create'))->assertOk();
    }

    public function test_an_opened_survey_keeps_its_questions(): void
    {
        $admin = User::factory()->admin()->create();
        $survey = Survey::factory()->create();
        SurveyQuestion::factory()->for($survey)->create();

        Livewire::actingAs($admin)->test(Index::class)->call('changeStatus', $survey->id, 'open');

        $this->assertSame(SurveyStatus::Open, $survey->fresh()->status);
        $this->assertNotNull($survey->fresh()->opened_at);
        $this->actingAs($admin)->get(route('surveys.edit', $survey))->assertForbidden();

        Livewire::actingAs($admin)->test(Index::class)->call('delete', $survey->id)->assertForbidden();
    }

    public function test_a_survey_without_questions_cannot_open(): void
    {
        $survey = Survey::factory()->create();

        Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)
            ->call('changeStatus', $survey->id, 'open')
            ->assertHasErrors('status');

        $this->assertSame(SurveyStatus::Draft, $survey->fresh()->status);
    }

    public function test_duplicating_makes_a_draft_copy_without_answers(): void
    {
        $survey = Survey::factory()->open()->create(['title' => 'Trước thử nghiệm']);
        SurveyQuestion::factory()->for($survey)->count(3)->sequence(fn ($s) => ['position' => $s->index + 1])->create();
        $this->answer($survey, User::factory()->student()->create());

        Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)->call('duplicate', $survey->id);

        $copy = Survey::query()->whereKeyNot($survey->id)->sole();
        $this->assertSame(SurveyStatus::Draft, $copy->status);
        $this->assertCount(3, $copy->questions);
        $this->assertSame(0, $copy->responses()->count());
    }

    public function test_a_student_answers_an_open_student_survey_once(): void
    {
        $student = User::factory()->student()->create();
        $survey = Survey::factory()->open()->create();
        $scale = SurveyQuestion::factory()->for($survey)->create(['position' => 1]);
        $choice = SurveyQuestion::factory()->for($survey)->singleChoice()->create(['position' => 2]);
        $several = SurveyQuestion::factory()->for($survey)->multipleChoice(allowsOther: true)->create(['position' => 3]);
        $text = SurveyQuestion::factory()->for($survey)->text()->create(['position' => 4]);

        Livewire::actingAs($student)->test(Take::class, ['survey' => $survey])
            ->set("answers.{$scale->id}", '4')
            ->set("answers.{$choice->id}", 'Ở nhà')
            ->set("answers.{$several->id}", ['Ngại, sợ sai'])
            ->set("others.{$several->id}", 'Không có thời gian')
            ->set("answers.{$text->id}", 'Em thích bạn Miu.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('surveys.index'));

        $response = $survey->responses()->sole();
        $this->assertSame($student->id, $response->user_id);
        $answers = $response->answers->keyBy('survey_question_id');
        $this->assertSame(4, $answers[$scale->id]->value);
        $this->assertSame('Ở nhà', $answers[$choice->id]->value);
        $this->assertSame(['Ngại, sợ sai'], $answers[$several->id]->value);
        $this->assertSame('Không có thời gian', $answers[$several->id]->other);
        $this->assertSame('Em thích bạn Miu.', $answers[$text->id]->value);

        Livewire::actingAs($student)->test(Take::class, ['survey' => $survey])
            ->set("answers.{$scale->id}", '5')
            ->call('submit')
            ->assertForbidden();

        $this->assertSame(1, $survey->responses()->count());
    }

    public function test_required_questions_and_invalid_answers_are_refused(): void
    {
        $survey = Survey::factory()->open()->create();
        $scale = SurveyQuestion::factory()->for($survey)->create(['position' => 1]);
        $choice = SurveyQuestion::factory()->for($survey)->singleChoice()->create(['position' => 2]);

        Livewire::actingAs(User::factory()->student()->create())->test(Take::class, ['survey' => $survey])
            ->set("answers.{$choice->id}", 'Không có trong danh sách')
            ->call('submit')
            ->assertHasErrors(["answers.{$scale->id}", "answers.{$choice->id}"]);

        $this->assertDatabaseCount('survey_responses', 0);
    }

    public function test_each_role_sees_only_its_own_surveys(): void
    {
        $forStudents = Survey::factory()->open()->create(['title' => 'Phiếu học sinh']);
        $forTeachers = Survey::factory()->open()->forTeachers()->create(['title' => 'Phiếu giáo viên']);
        Survey::factory()->create(['title' => 'Bản nháp chưa mở']);
        $student = User::factory()->student()->create();
        $teacher = User::factory()->teacher()->create();

        Livewire::actingAs($student)->test(Index::class)
            ->assertSee('Phiếu học sinh')->assertDontSee('Phiếu giáo viên')->assertDontSee('Bản nháp chưa mở');
        Livewire::actingAs($teacher)->test(Index::class)
            ->assertSee('Phiếu giáo viên')->assertDontSee('Phiếu học sinh');

        $this->actingAs($student)->get(route('surveys.show', $forTeachers))->assertForbidden();
        $this->actingAs($teacher)->get(route('surveys.show', $forStudents))->assertForbidden();
    }

    public function test_a_closed_survey_takes_no_answers(): void
    {
        $survey = Survey::factory()->closed()->create();
        $question = SurveyQuestion::factory()->for($survey)->create();

        Livewire::actingAs(User::factory()->student()->create())->test(Take::class, ['survey' => $survey])
            ->assertSee(__('surveys.not_available'))
            ->set("answers.{$question->id}", '3')
            ->call('submit')
            ->assertForbidden();
    }

    public function test_the_pop_up_asks_until_answered_and_later_waits_for_the_next_sign_in(): void
    {
        $student = User::factory()->student()->create();
        $survey = Survey::factory()->open()->create(['title' => 'Phiếu trước thử nghiệm']);
        SurveyQuestion::factory()->for($survey)->create();

        $this->actingAs($student)->get(route('home'))->assertSee('data-survey-prompt', false)->assertSee('Phiếu trước thử nghiệm');

        Livewire::actingAs($student)->test(Prompt::class)
            ->assertSee(__('surveys.prompt_later'))
            ->call('later', $survey->id)
            ->assertDontSee('Phiếu trước thử nghiệm');

        $this->actingAs($student)->get(route('home'))->assertDontSee('Phiếu trước thử nghiệm');

        // A new sign-in starts a new session: the reminder comes back.
        $this->flushSession();
        $this->actingAs($student)->get(route('home'))->assertSee('Phiếu trước thử nghiệm');

        $this->answer($survey, $student);
        $this->actingAs($student)->get(route('home'))->assertDontSee('Phiếu trước thử nghiệm');
    }

    public function test_the_pop_up_shows_no_survey_meant_for_another_role(): void
    {
        $survey = Survey::factory()->open()->forTeachers()->create(['title' => 'Phiếu giáo viên']);
        SurveyQuestion::factory()->for($survey)->create();

        $this->actingAs(User::factory()->student()->create())->get(route('home'))->assertDontSee('Phiếu giáo viên');
        $this->actingAs(User::factory()->admin()->create())->get(route('home'))->assertDontSee('data-survey-prompt', false);
    }

    public function test_results_count_each_answer_and_the_csv_has_one_row_per_person(): void
    {
        $survey = Survey::factory()->open()->create();
        $scale = SurveyQuestion::factory()->for($survey)->create(['position' => 1, 'prompt' => 'Em tự tin']);
        $classroom = Classroom::factory()->create(['name' => '7C']);
        [$a, $b] = User::factory()->student()->count(2)->create();
        $classroom->students()->attach([$a->id, $b->id]);

        $this->answer($survey, $a, [$scale->id => 4]);
        $this->answer($survey, $b, [$scale->id => 5]);

        Livewire::actingAs(User::factory()->admin()->create())->test(Results::class, ['survey' => $survey])
            ->assertSee(__('surveys.answered_of', ['answered' => 2, 'audience' => 2]))
            ->assertSee('4.50');

        $csv = $this->actingAs(User::factory()->admin()->create())->get(route('surveys.export', $survey))->assertOk()->streamedContent();
        $lines = array_values(array_filter(explode("\n", trim($csv))));

        $this->assertCount(3, $lines);
        $this->assertStringContainsString('1. Em tự tin', $lines[0]);
        $this->assertStringContainsString($a->username.',7C,', $csv);
    }

    public function test_the_research_questionnaires_are_seeded_as_drafts_and_never_overwritten(): void
    {
        $this->seed(ResearchSurveySeeder::class);

        $this->assertSame(3, Survey::query()->where('status', SurveyStatus::Draft->value)->count());
        $this->assertSame(8, Survey::query()->where('title', 'like', '%Trước thử nghiệm')->sole()->questions()->count());
        $this->assertSame(19, Survey::query()->where('title', 'like', '%học sinh – Sau thử nghiệm')->sole()->questions()->count());
        $this->assertDatabaseCount('survey_responses', 0);

        $edited = Survey::query()->where('audience', 'teachers')->sole();
        $edited->update(['description' => 'Cô đã sửa']);

        $this->seed(ResearchSurveySeeder::class);

        $this->assertSame(3, Survey::query()->count());
        $this->assertSame('Cô đã sửa', $edited->fresh()->description);
    }

    /**
     * @param  array<int, mixed>  $answers
     */
    private function answer(Survey $survey, User $user, array $answers = []): void
    {
        $response = $survey->responses()->create(['user_id' => $user->id]);

        foreach ($answers as $questionId => $value) {
            $response->answers()->create(['survey_question_id' => $questionId, 'value' => $value]);
        }
    }
}
