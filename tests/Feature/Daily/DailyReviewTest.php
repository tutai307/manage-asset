<?php

namespace Tests\Feature\Daily;

use App\Actions\Daily\BuildDailyQuestions;
use App\Actions\Daily\ListDailyContent;
use App\Actions\Daily\StartDailySession;
use App\Enums\DailyReviewStatus;
use App\Enums\TopicStatus;
use App\Livewire\Daily\Index;
use App\Livewire\Daily\Practise;
use App\Livewire\Daily\Review;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\DailyReview;
use App\Models\FlashcardDeck;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * AM-067: nothing in daily practice reaches a student before an English teacher approves it.
 */
class DailyReviewTest extends TestCase
{
    use RefreshDatabase;

    private const FAULTY = 'My community ___ traditional crafts.';

    private const FINE = 'They ___ to school by bus.';

    private User $teacher;

    private User $student;

    private CurriculumUnit $unit;

    private FlashcardDeck $deck;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.daily_practice' => true]);

        $this->teacher = User::factory()->englishTeacher()->create(['name' => 'Trần Thị Hồng']);
        $this->student = User::factory()->student()->create();
        $classroom = Classroom::factory()->taughtBy($this->teacher)->create(['grade' => 9]);
        $classroom->students()->attach($this->student);

        $this->unit = CurriculumUnit::factory()->create(['grade' => 9, 'number' => 1, 'focus_approved' => true]);
        foreach (['craft' => 'nghề thủ công', 'village' => 'làng', 'drum' => 'trống', 'silk' => 'lụa', 'lantern' => 'đèn lồng', 'pottery' => 'đồ gốm', 'artisan' => 'nghệ nhân', 'basket' => 'cái giỏ'] as $word => $meaning) {
            UnitVocabulary::factory()->for($this->unit, 'unit')->create(['word' => $word, 'part_of_speech' => 'n', 'meaning_vi' => $meaning]);
        }

        $this->deck = FlashcardDeck::create([
            'curriculum_unit_id' => $this->unit->id,
            'status' => TopicStatus::Published,
            'cards' => ['drum' => ['emoji' => '🥁', 'ipa' => '/drʌm/', 'example_en' => 'He plays the drum well.', 'example_vi' => 'Anh ấy chơi trống giỏi.']],
            'grammar' => [['title' => 'Present simple', 'quiz' => [
                ['prompt' => self::FAULTY, 'options' => ['preserve', 'preserves'], 'answer' => 0, 'explanation_vi' => 'Không thêm -s.'],
                ['prompt' => self::FINE, 'options' => ['go', 'goes'], 'answer' => 0, 'explanation_vi' => 'They đi với go.'],
            ]]],
        ]);
    }

    private function page(array $params = []): Testable
    {
        return Livewire::actingAs($this->teacher)->withQueryParams(['grade' => '9', ...$params])->test(Review::class);
    }

    private function idOf(string $text): string
    {
        return app(ListDailyContent::class)->handle($this->unit->fresh())
            ->search(fn (array $item) => in_array($text, $item['content'], true));
    }

    private function asked(): Collection
    {
        return collect(app(BuildDailyQuestions::class)->handle($this->student, $this->unit->fresh()));
    }

    public function test_content_reaches_students_only_once_approved(): void
    {
        $this->assertEmpty($this->asked()->whereNotNull('source'));

        $this->page()->call('approve', $this->idOf(self::FINE));

        $this->assertSame([self::FINE], $this->asked()->where('kind', 'grammar')->pluck('prompt')->all());
        $this->assertDatabaseHas('daily_reviews', ['reviewed_by' => $this->teacher->id, 'status' => 'approved']);
    }

    public function test_an_approved_example_and_sound_are_used(): void
    {
        $sound = app(ListDailyContent::class)->sounds()->keys()->first();
        $this->page(['kind' => 'example'])->assertSee('He plays the drum well.')->call('approve', $this->idOf('drum'));
        $this->page(['kind' => 'sound'])->call('approve', $sound);

        $asked = $this->asked();

        $this->assertTrue($asked->contains('prompt', 'Anh ấy chơi trống giỏi.'));
        $this->assertCount(2, $asked->where('ask', 'pair'));
    }

    public function test_a_correction_is_what_students_get_and_the_deck_is_left_alone(): void
    {
        $this->page()->call('edit', $this->idOf(self::FAULTY))
            ->set('form.answer', 'preserves')
            ->set('form.explanation_vi', 'My community là số ít nên thêm -s.')
            ->call('save')->assertHasNoErrors();

        $question = $this->asked()->firstWhere('prompt', self::FAULTY);
        $this->assertSame('preserves', $question['answer']);
        $this->assertSame('My community là số ít nên thêm -s.', $question['explanation_vi']);
        $this->assertSame(0, $this->deck->fresh()->grammar[0]['quiz'][0]['answer']);
    }

    public function test_an_answer_that_is_not_an_option_cannot_be_saved(): void
    {
        $this->page()->call('edit', $this->idOf(self::FAULTY))
            ->set('form.answer', 'preserved')->call('save')->assertHasErrors('form.answer')
            ->set('form.answer', '')->call('save')->assertHasErrors('form.answer')
            ->set('form.answer', ['x'])->call('save')->assertHasErrors('form.answer');

        $this->assertDatabaseCount('daily_reviews', 0);
    }

    public function test_doubtful_questions_are_marked_and_left_out_of_bulk_approval(): void
    {
        $page = $this->page()->assertSee(__('daily.review.doubtful'));

        $page->call('approveShown', [$this->idOf(self::FAULTY), $this->idOf(self::FINE), 'grammar:unknown', ['x']]);

        $this->assertSame([self::FINE], DailyReview::all()->pluck('content.prompt')->all());
    }

    public function test_a_rewritten_question_waits_for_review_again(): void
    {
        $id = $this->idOf(self::FINE);
        $this->page()->call('approve', $id);
        $grammar = $this->deck->grammar;
        $grammar[0]['quiz'][1]['answer'] = 1;
        $this->deck->update(['grammar' => $grammar]);

        $this->assertFalse($this->asked()->contains('kind', 'grammar'));
        // The old wording is no longer there to decide on.
        $this->page()->call('approve', $id)->assertNotFound();

        $this->page()->call('approve', $this->idOf(self::FINE));
        $this->assertDatabaseCount('daily_reviews', 1);
        $this->assertSame('goes', $this->asked()->firstWhere('prompt', self::FINE)['answer']);
    }

    public function test_an_open_round_is_not_resumed_once_a_question_in_it_is_rejected_or_corrected(): void
    {
        $start = app(StartDailySession::class);
        $this->page()->call('approve', $this->idOf(self::FINE));
        $first = $start->handle($this->student, $this->unit->fresh());
        $this->assertTrue($start->handle($this->student, $this->unit->fresh())->is($first));

        $this->page(['status' => 'approved'])->call('edit', $this->idOf(self::FINE))->set('form.explanation_vi', 'Sửa lại.')->call('save');
        $second = $start->handle($this->student, $this->unit->fresh());
        $this->assertFalse($second->is($first));

        $this->page(['status' => 'approved'])->call('reject', $this->idOf(self::FINE));
        Livewire::actingAs($this->student)->test(Practise::class, ['session' => $second])->assertRedirect(route('daily.index'));
        $this->assertFalse($this->asked()->contains('kind', 'grammar'));
    }

    public function test_a_round_from_before_reviews_existed_is_not_resumed(): void
    {
        $start = app(StartDailySession::class);
        $old = $start->handle($this->student, $this->unit->fresh());
        $old->update(['questions' => array_map(fn (array $question) => collect($question)->except('source')->all(), $old->questions)]);

        $this->assertFalse($start->handle($this->student, $this->unit->fresh())->is($old));
    }

    public function test_only_english_teachers_can_review(): void
    {
        $homeroom = User::factory()->teacher()->create();

        foreach ([$this->student, $homeroom] as $user) {
            $this->actingAs($user)->get(route('daily.review'))->assertForbidden();
            Livewire::actingAs($user)->test(Index::class)->assertDontSee(route('daily.review'));
        }
        $this->actingAs($this->teacher)->get(route('daily.review'))->assertOk();
        Livewire::actingAs($this->teacher)->test(Index::class)->assertSee(route('daily.review'));
        $this->assertSame(DailyReviewStatus::Pending, app(ListDailyContent::class)->handle($this->unit)->first()['status']);
    }

    public function test_the_list_filters_and_shows_who_decided(): void
    {
        $this->page()->call('reject', $this->idOf(self::FINE))
            ->assertDontSee(self::FINE)
            ->set('status', 'rejected')
            ->assertSee(self::FINE)->assertSee('Trần Thị Hồng')
            ->set('status', 'approved')->assertSee(__('daily.review.empty'));
    }
}
