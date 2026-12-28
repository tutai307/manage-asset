<?php

namespace Tests\Feature\Daily;

use App\Actions\Daily\ListDailyContent;
use App\Actions\Daily\ReviewDailyContent;
use App\Actions\Daily\StartDailySession;
use App\Enums\DailyReviewStatus;
use App\Enums\TopicStatus;
use App\Livewire\Daily\Index;
use App\Livewire\Daily\Practise;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\DailyAnswer;
use App\Models\DailySession;
use App\Models\FlashcardDeck;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-066: a short daily round of grammar, vocabulary and pronunciation in a unit.
 */
class DailyPracticeTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Classroom $classroom;

    private CurriculumUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.daily_practice' => true]);

        $this->student = User::factory()->student()->create(['name' => 'Nguyễn Thị Ánh']);
        $this->classroom = Classroom::factory()->create(['grade' => 6]);
        $this->classroom->students()->attach($this->student);
        $this->unit = $this->readyUnit(6, 1);
    }

    private function readyUnit(int $grade, int $number): CurriculumUnit
    {
        $unit = CurriculumUnit::factory()->create(['grade' => $grade, 'number' => $number, 'focus_approved' => true]);
        foreach (['school' => 'trường học', 'book' => 'sách', 'desk' => 'bàn học', 'pen' => 'bút', 'chair' => 'ghế', 'teacher' => 'giáo viên', 'ruler' => 'thước kẻ', 'student' => 'học sinh'] as $word => $meaning) {
            UnitVocabulary::factory()->for($unit, 'unit')->create(['word' => $word, 'part_of_speech' => 'n', 'meaning_vi' => $meaning]);
        }

        return $unit;
    }

    private function deck(CurriculumUnit $unit, TopicStatus $status): FlashcardDeck
    {
        return FlashcardDeck::create([
            'curriculum_unit_id' => $unit->id,
            'status' => $status,
            'cards' => [],
            'grammar' => [['title' => 'Have', 'quiz' => [
                ['prompt' => 'She ___ a new pen.', 'options' => ['have', 'has'], 'answer' => 1, 'explanation_vi' => 'She đi với has.'],
                ['prompt' => 'She ___ not worry about exam pressure.', 'options' => ['should', "shouldn't"], 'answer' => 1, 'explanation_vi' => ''],
            ]]],
        ]);
    }

    private function approveAll(CurriculumUnit $unit): void
    {
        $list = app(ListDailyContent::class);
        foreach ($list->handle($unit->fresh())->concat($list->sounds()) as $item) {
            app(ReviewDailyContent::class)->handle(User::factory()->englishTeacher()->create(), $unit, $item, DailyReviewStatus::Approved);
        }
    }

    private function sessionFor(User $user): DailySession
    {
        return DailySession::factory()->for($user)->for($this->unit, 'unit')->create();
    }

    public function test_starting_a_unit_opens_a_round_of_ten_marked_questions_and_one_read_aloud(): void
    {
        Http::fake();
        $this->approveAll($this->unit);

        Livewire::actingAs($this->student)->test(Index::class)->call('start', $this->unit->id)
            ->assertRedirect(route('daily.show', DailySession::sole()));

        $formats = collect(DailySession::sole()->questions)->pluck('format');
        $this->assertCount(11, $formats);
        $this->assertSame('record', $formats->last());
        Http::assertNothingSent();
    }

    public function test_a_unit_without_approved_words_cannot_be_practised(): void
    {
        $empty = CurriculumUnit::factory()->create(['grade' => 6, 'number' => 2, 'focus_approved' => false]);

        Livewire::actingAs($this->student)->test(Index::class)->call('start', $empty->id)->assertNoRedirect();

        $this->assertDatabaseCount('daily_sessions', 0);
    }

    public function test_a_student_cannot_practise_or_list_another_grade(): void
    {
        $other = $this->readyUnit(8, 3);

        Livewire::actingAs($this->student)->withQueryParams(['grade' => '8'])->test(Index::class)
            ->assertViewHas('shownGrade', 6)
            ->call('start', $other->id)->assertForbidden();

        $this->assertDatabaseCount('daily_sessions', 0);
    }

    public function test_a_student_cannot_open_another_students_round(): void
    {
        $session = $this->sessionFor(User::factory()->student()->create());

        $this->actingAs($this->student)->get(route('daily.show', $session))->assertForbidden();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('daily.index'))->assertRedirect(route('login'));
    }

    public function test_only_a_published_deck_is_used_even_once_reviewed(): void
    {
        $deck = $this->deck($this->unit, TopicStatus::Published);
        $this->approveAll($this->unit);
        $start = app(StartDailySession::class);

        $published = collect($start->handle($this->student, $this->unit->fresh())->questions);
        $deck->update(['status' => TopicStatus::Draft]);
        $draft = collect($start->handle(User::factory()->student()->create(), $this->unit->fresh())->questions);

        $this->assertEqualsCanonicalizing(['She ___ a new pen.', 'She ___ not worry about exam pressure.'], $published->where('kind', 'grammar')->pluck('prompt')->all());
        $this->assertFalse($draft->contains('kind', 'grammar'));
    }

    public function test_words_that_could_replace_each_other_are_never_offered_together(): void
    {
        foreach (['ought to' => 'nên, phải', 'had better' => 'tốt hơn là nên'] as $word => $meaning) {
            UnitVocabulary::factory()->for($this->unit, 'unit')->create(['word' => $word, 'part_of_speech' => 'phrase', 'meaning_vi' => $meaning]);
        }

        // Which words are asked is random, so look at several students' rounds.
        foreach (range(1, 15) as $i) {
            foreach (app(StartDailySession::class)->handle(User::factory()->student()->create(), $this->unit)->questions as $question) {
                $this->assertNotCount(2, array_intersect(['ought to', 'had better'], $question['options']));
            }
        }
    }

    public function test_the_right_answer_reaches_the_page_only_after_answering(): void
    {
        $session = $this->sessionFor($this->student);

        Livewire::actingAs($this->student)->test(Practise::class, ['session' => $session])
            ->assertDontSee('Chủ ngữ she cần động từ thêm -es.')
            ->call('answer', 0, 'go')
            ->assertSee(__('daily.wrong'))
            ->assertSee('Chủ ngữ she cần động từ thêm -es.');
    }

    public function test_a_wrong_answer_comes_back_and_only_the_first_answer_is_recorded(): void
    {
        $session = $this->sessionFor($this->student);

        $page = Livewire::actingAs($this->student)->test(Practise::class, ['session' => $session])
            ->call('answer', 0, 'go');
        $this->assertSame([1, 2, 3, 0], $session->fresh()->queue);

        $page->call('next')->call('answer', 1, 'sheep')
            ->call('next')->call('answer', 2, 'i go to school by bike')
            ->call('next')->call('skip', 3)
            ->call('answer', 0, 'goes')
            ->assertSee(__('daily.correct'))
            ->call('next')
            ->assertSee(__('daily.result_score', ['score' => 2, 'total' => 3]));

        $this->assertTrue($session->fresh()->isCompleted());
        $this->assertDatabaseCount('daily_answers', 3);
        $this->assertDatabaseHas('daily_answers', ['question_key' => 'grammar:1', 'is_correct' => false]);
        $this->assertDatabaseHas('daily_answers', ['question_key' => 'order:1', 'is_correct' => true]);
    }

    public function test_a_second_click_does_not_answer_the_next_question(): void
    {
        $session = $this->sessionFor($this->student);

        Livewire::actingAs($this->student)->test(Practise::class, ['session' => $session])
            ->call('answer', 0, 'goes')->call('answer', 0, 'goes')
            ->call('next')->call('answer', 0, 'goes');

        $this->assertSame([1, 2, 3], $session->fresh()->queue);
        $this->assertDatabaseCount('daily_answers', 1);
    }

    public function test_only_sound_questions_can_be_skipped_and_a_skip_is_not_marked(): void
    {
        $session = $this->sessionFor($this->student);

        Livewire::actingAs($this->student)->test(Practise::class, ['session' => $session])
            ->call('skip', 0)
            ->call('answer', 0, ['goes'])
            ->call('answer', 0, 'goes')->call('next')
            ->call('skip', 1);

        $this->assertSame([2, 3], $session->fresh()->queue);
        $this->assertDatabaseCount('daily_answers', 1);
    }

    public function test_an_unfinished_round_is_resumed_the_same_day_and_replaced_the_next(): void
    {
        $start = app(StartDailySession::class);

        $first = $start->handle($this->student, $this->unit);
        $this->assertTrue($start->handle($this->student, $this->unit)->is($first));

        $this->travel(1)->days();
        $this->assertFalse($start->handle($this->student, $this->unit)->is($first));
    }

    public function test_questions_missed_last_time_come_back_first(): void
    {
        $this->approveAll($this->unit);
        $keys = ['pair:th_s:think', "meaning:{$this->unit->id}:ruler"];
        $session = DailySession::factory()->completed()->for($this->student)->for($this->unit, 'unit')->create();
        foreach ($keys as $key) {
            DailyAnswer::factory()->for($session, 'session')->wrong()->create(['question_key' => $key]);
        }

        $asked = array_column(app(StartDailySession::class)->handle($this->student, $this->unit)->questions, 'key');

        $this->assertEmpty(array_diff($keys, $asked));
    }

    public function test_an_answer_counts_as_a_learning_day(): void
    {
        $session = $this->sessionFor($this->student);

        Livewire::actingAs($this->student)->test(Practise::class, ['session' => $session])->call('answer', 0, 'goes');

        $this->assertDatabaseHas('learning_days', ['user_id' => $this->student->id]);
    }

    public function test_the_path_shows_finished_rounds_and_the_unit_set_by_the_teacher(): void
    {
        $second = $this->readyUnit(6, 2);
        $this->classroom->update(['current_unit_id' => $second->id]);
        DailySession::factory()->completed()->count(2)->for($this->student)->for($this->unit, 'unit')->create();

        Livewire::actingAs($this->student)->test(Index::class)
            ->assertViewHas('current', fn ($unit) => $unit->is($second))
            ->assertViewHas('today', 2)
            ->assertSee(__('daily.rounds', ['done' => 2, 'total' => 5]));
    }

    public function test_the_home_page_links_to_daily_practice(): void
    {
        $this->actingAs($this->student)->get(route('home'))->assertOk()->assertSee(route('daily.index'));
    }

    public function test_the_teacher_sees_what_the_class_misses_without_names_or_other_classes(): void
    {
        $teacher = User::factory()->englishTeacher()->create();
        $mine = Classroom::factory()->taughtBy($teacher)->create(['grade' => 6]);
        $pupil = User::factory()->student()->create();
        $mine->students()->attach($pupil);
        $session = DailySession::factory()->completed()->for($pupil)->for($this->unit, 'unit')->create();
        DailyAnswer::factory()->for($session, 'session')->count(2)->wrong()->create();
        DailyAnswer::factory()->for($session, 'session')->create();
        $elsewhere = DailySession::factory()->completed()->for($this->student)->for($this->unit, 'unit')->create();
        DailyAnswer::factory()->for($elsewhere, 'session')->count(3)->wrong()->create(['focus' => 'Past simple']);

        $this->actingAs($teacher)->get(route('classrooms.progress', $mine))
            ->assertOk()->assertSee('Present simple')->assertSee('2/3 (67%)')->assertDontSee('Past simple')
            ->assertDontSee(__('classrooms.never_active'));
        $this->actingAs($this->student)->get(route('classrooms.progress', $mine))->assertForbidden();
    }
}
