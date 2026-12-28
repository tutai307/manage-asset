<?php

namespace Tests\Feature\Mistakes;

use App\Actions\Skills\SaveSkillExercise;
use App\Actions\Skills\SubmitExerciseAttempt;
use App\Enums\ExerciseSource;
use App\Enums\SkillType;
use App\Livewire\Mistakes\Notebook;
use App\Livewire\Skills\ExercisePage;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\ExerciseQuestion;
use App\Models\Mistake;
use App\Models\SkillExercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-068: questions a student got wrong in work their teacher set come back until they are right.
 */
class MistakeNotebookTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Classroom $classroom;

    private SkillExercise $exercise;

    private ExerciseQuestion $question;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();

        $this->travelTo('2027-01-04 08:00:00');
        $this->student = User::factory()->student()->create(['name' => 'Nguyễn Thị Ánh']);
        $this->classroom = Classroom::factory()->create(['grade' => 6]);
        $this->classroom->students()->attach($this->student);
        [$this->exercise, $this->question] = $this->assigned(['source' => ExerciseSource::Upload]);
    }

    /**
     * @return array{SkillExercise, ExerciseQuestion}
     */
    private function assigned(array $attributes): array
    {
        $exercise = SkillExercise::factory()->create(['skill' => SkillType::Language, 'owner_id' => User::factory()->englishTeacher(), 'passage' => null, ...$attributes]);
        $question = ExerciseQuestion::factory()->for($exercise, 'exercise')->create();
        Assignment::factory()->for($exercise, 'exercise')->for($this->classroom)->create();

        return [$exercise, $question];
    }

    private function handIn(string $answer, ?SkillExercise $exercise = null): void
    {
        $exercise = ($exercise ?? $this->exercise)->fresh('questions');
        app(SubmitExerciseAttempt::class)->handle($this->student, $exercise, $exercise->questions->mapWithKeys(fn ($q) => [$q->id => $answer])->all());
    }

    private function answer(string $answer)
    {
        return Livewire::actingAs($this->student)->test(Notebook::class)->set('answer', $answer)->call('submit', Mistake::sole()->id);
    }

    public function test_a_wrong_answer_goes_in_and_can_be_fixed_at_once(): void
    {
        $this->handIn('On Monday');

        $mistake = Mistake::sole();
        $this->assertSame('On Monday', $mistake->last_given);
        $this->assertSame('2027-01-04', $mistake->due_on->toDateString());
        Livewire::actingAs($this->student)->test(Notebook::class)
            ->assertViewHas('current', fn ($current) => $current->is($mistake))
            ->assertSee(__('mistakes.due_now'));
    }

    public function test_only_teachers_work_set_for_the_class_goes_in(): void
    {
        $this->handIn('On Sunday');
        [$generated] = $this->assigned(['source' => ExerciseSource::Generated, 'owner_id' => null]);
        $this->handIn('On Monday', $generated);
        $this->exercise->assignments()->delete();
        $this->handIn('On Monday');

        $this->assertDatabaseCount('mistakes', 0);
        $this->assertDatabaseCount('exercise_attempts', 3);
    }

    public function test_right_at_once_then_after_three_and_seven_days_leaves_the_notebook(): void
    {
        $this->handIn('On Monday');

        foreach (['2027-01-04' => '2027-01-07', '2027-01-07' => '2027-01-14'] as $day => $next) {
            $this->travelTo("{$day} 08:00:00");
            $this->answer('On Sunday')->assertSee(__('mistakes.correct'));
            $this->assertSame($next, Mistake::sole()->due_on->toDateString());
        }

        $this->travelTo('2027-01-14 08:00:00');
        $this->answer('On Sunday')->assertSee(__('mistakes.mastered'))
            ->call('next')->assertViewHas('open', 0)->assertViewHas('mastered', 1);
        $this->assertDatabaseHas('learning_days', ['user_id' => $this->student->id, 'day' => '2027-01-14']);
    }

    public function test_wrong_again_starts_over_and_shows_the_explanation(): void
    {
        $this->handIn('On Monday');
        Mistake::sole()->update(['step' => 2, 'due_on' => Mistake::today()]);

        $this->answer('On Friday')->assertSee(__('mistakes.wrong'))->assertSee('Đoạn văn nói Lan đi chợ vào Chủ nhật.')
            ->assertSee(__('mistakes.again_soon'))->assertViewHas('doneToday', 0)
            ->call('next')->assertViewHas('current', fn ($current) => $current->is(Mistake::sole()));

        $mistake = Mistake::sole();
        $this->assertSame([0, 'On Friday', '2027-01-04'], [$mistake->step, $mistake->last_given, $mistake->due_on->toDateString()]);
    }

    public function test_getting_it_wrong_in_another_hand_in_reopens_a_fixed_mistake(): void
    {
        $this->handIn('On Monday');
        Mistake::sole()->update(['step' => 3, 'mastered_at' => now()]);

        $this->handIn('On Friday');

        $this->assertNull(Mistake::sole()->mastered_at);
        $this->assertSame(0, Mistake::sole()->step);
    }

    public function test_a_day_starts_at_midnight_at_school(): void
    {
        $this->travelTo('2027-01-04 16:59:00'); // 23:59 in Vietnam
        $this->handIn('On Monday');
        Mistake::sole()->update(['due_on' => Mistake::today(1)]);
        $this->assertSame(0, Mistake::query()->due()->count());

        $this->travelTo('2027-01-04 17:01:00');
        $this->assertSame(1, Mistake::query()->due()->count());
    }

    public function test_a_question_that_is_not_due_or_left_blank_is_not_marked(): void
    {
        $this->handIn('On Monday');
        Mistake::sole()->update(['due_on' => Mistake::today(1)]);
        $this->answer('On Sunday')->assertSet('feedback', null);
        $this->assertSame(0, Mistake::sole()->step);

        Mistake::sole()->update(['due_on' => Mistake::today()]);
        $this->answer('')->assertHasErrors('answer');
        // A second click on the same question changes nothing more.
        $this->answer('On Sunday')->set('answer', 'On Friday')->call('submit', Mistake::sole()->id);
        $this->assertSame(1, Mistake::sole()->step);
    }

    public function test_after_ten_questions_a_day_going_on_is_a_choice(): void
    {
        Mistake::factory()->for($this->student)->count(Notebook::A_DAY)->create(['reviewed_at' => now(), 'due_on' => Mistake::today(3)]);
        $due = Mistake::factory()->for($this->student)->create();

        Livewire::actingAs($this->student)->test(Notebook::class)
            ->assertViewHas('current', null)->assertSee(__('mistakes.go_on'))
            ->call('goOn')->assertViewHas('current', fn ($current) => $current->is($due));
    }

    public function test_a_student_sees_and_answers_only_their_own_mistakes(): void
    {
        $other = Mistake::factory()->create();

        Livewire::actingAs($this->student)->test(Notebook::class)
            ->assertSee(__('mistakes.empty_title'))
            ->set('answer', 'On Sunday')->call('submit', $other->id)->assertForbidden();
        Livewire::actingAs($this->student)->test(Notebook::class)->call('toggleUnclear', $other->id)->assertForbidden();
        $this->actingAs(User::factory()->englishTeacher()->create())->get(route('mistakes.index'))->assertForbidden();
    }

    public function test_correcting_the_answer_key_clears_mistakes_that_were_right_all_along(): void
    {
        $this->handIn('On Monday');
        $save = fn (string $answer) => app(SaveSkillExercise::class)->handle($this->exercise->fresh(), [], [[
            'id' => $this->question->id, 'type' => 'multiple_choice', 'prompt' => $this->question->prompt,
            'options' => $this->question->options, 'answer' => $answer, 'explanation_vi' => null,
        ]]);

        $save('On Friday');
        $this->assertDatabaseCount('mistakes', 1);

        $save('On Monday');
        $this->assertDatabaseCount('mistakes', 0);
    }

    public function test_options_change_places_but_stay_the_same_and_keep_their_order_when_they_refer_to_each_other(): void
    {
        $mistake = Mistake::factory()->create();
        $this->assertEqualsCanonicalizing($mistake->question->options, $mistake->shuffledOptions());

        $mistake->question->options = ['A', 'B', 'All of the above'];
        $this->assertSame(['A', 'B', 'All of the above'], $mistake->shuffledOptions());
    }

    public function test_a_question_answered_wrong_goes_behind_the_others(): void
    {
        [$first, $second] = Mistake::factory()->for($this->student)->count(2)->create();

        Livewire::actingAs($this->student)->test(Notebook::class)
            ->assertViewHas('current', fn ($current) => $current->is($first))
            ->set('answer', 'On Friday')->call('submit', $first->id)->call('next')
            ->assertViewHas('current', fn ($current) => $current->is($second));
    }

    public function test_the_part_of_the_text_a_question_is_about_is_quoted_and_marked_after_answering(): void
    {
        $this->exercise->update(['passage' => "Text one is about sport.\nLan is a student. She shops on Sunday."]);
        $this->question->update(['passage_quote' => 'She shops on Sunday.']);
        $this->handIn('On Monday');

        $page = Livewire::actingAs($this->student)->test(Notebook::class)
            ->assertViewHas('current', fn ($current) => $current->question->passageExcerpt() === 'Lan is a student. She shops on Sunday.')
            ->assertSee(__('skills.quote_from_passage'))
            ->assertDontSeeHtml('<mark');
        $page->set('answer', 'On Friday')->call('submit', Mistake::sole()->id)
            ->assertSeeHtml('She shops on Sunday.</mark>');

        // The teacher rewrote the text: no wrong quote is shown.
        $this->exercise->update(['passage' => 'Another text.']);
        $this->assertNull($this->question->fresh()->passageExcerpt());
    }

    public function test_a_listening_script_is_quoted_only_after_answering(): void
    {
        $this->exercise->update(['skill' => SkillType::Listening, 'passage' => 'She shops on Sunday.']);
        $this->question->update(['passage_quote' => 'She shops on Sunday.']);
        $this->handIn('On Monday');

        Livewire::actingAs($this->student)->test(Notebook::class)
            ->assertDontSee(__('skills.quote_from_passage'))
            ->set('answer', 'On Friday')->call('submit', Mistake::sole()->id)
            ->assertSee(__('skills.quote_from_passage'));
    }

    public function test_the_text_of_a_test_is_shown_with_its_questions(): void
    {
        $this->exercise->update(['passage' => 'Lan goes to the market on Sunday.']);

        Livewire::actingAs($this->student)->test(ExercisePage::class, ['exercise' => $this->exercise])
            ->assertSee('Lan goes to the market on Sunday.')
            ->set("answers.{$this->question->id}", 'On Monday')->call('submit')
            ->assertSee(__('mistakes.from_exercise'));

        $this->actingAs($this->student)->get(route('mistakes.index'))->assertSee('Lan goes to the market on Sunday.');
        $this->actingAs($this->student)->get(route('home'))->assertSee(__('mistakes.due_today', ['count' => 1]));
    }
}
