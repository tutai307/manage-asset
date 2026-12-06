<?php

namespace Tests\Feature\Flashcards;

use App\Enums\TopicStatus;
use App\Livewire\Flashcards\Index;
use App\Livewire\Flashcards\Study;
use App\Models\Classroom;
use App\Models\CurriculumUnit;
use App\Models\FlashcardDeck;
use App\Models\FlashcardProgress;
use App\Models\UnitVocabulary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class FlashcardTest extends TestCase
{
    use RefreshDatabase;

    private function unit(array $words = ['shop', 'price', 'cheap', 'expensive', 'buy']): CurriculumUnit
    {
        $unit = CurriculumUnit::factory()->create([
            'grade' => 8, 'number' => 8, 'grammar_en' => 'Comparative adjectives', 'focus_approved' => true,
        ]);

        foreach ($words as $i => $word) {
            UnitVocabulary::factory()->for($unit, 'unit')->create(['word' => $word, 'meaning_vi' => "nghĩa {$word}", 'sort_order' => $i + 1]);
        }

        return $unit;
    }

    private function deck(CurriculumUnit $unit, TopicStatus $status): FlashcardDeck
    {
        return FlashcardDeck::create([
            'curriculum_unit_id' => $unit->id,
            'status' => $status,
            'cards' => ['shop' => ['emoji' => '🏪', 'ipa' => '/ʃɒp/', 'example_en' => 'The shop opens at eight.', 'example_vi' => 'Cửa hàng mở lúc tám giờ.']],
            'grammar' => [[
                'title' => 'So sánh hơn (Comparatives)',
                'formula' => ['S + be + **adj-er** + than + O'],
                'explanation_vi' => 'Dùng để so sánh hai vật.',
                'examples' => ['This bag is **cheaper** than that one.'],
                'tip_vi' => 'Tính từ ngắn thêm -er.',
                'quiz' => [['prompt' => 'This pen is ___ than that pen.', 'options' => ['cheap', 'cheaper'], 'answer' => 1, 'explanation_vi' => 'Có than nên dùng so sánh hơn.']],
            ]],
        ]);
    }

    private function fakeDeck(): void
    {
        $payload = json_encode([
            'cards' => [
                ['word' => 'shop', 'emoji' => '🏪', 'ipa' => '/ʃɒp/', 'example_en' => 'The shop is small.', 'example_vi' => 'Cửa hàng nhỏ.'],
                ['word' => 'Price', 'emoji' => '💰', 'ipa' => '/praɪs/', 'example_en' => 'What is the price?', 'example_vi' => 'Giá bao nhiêu?'],
                ['word' => 'invented', 'emoji' => '❓', 'ipa' => '', 'example_en' => 'Not on the list.', 'example_vi' => ''],
            ],
            'grammar' => [[
                'title' => 'So sánh hơn',
                'formula' => ['S + be + adj-er + than'],
                'explanation_vi' => 'So sánh hai vật.',
                'examples' => ['A is cheaper than B.'],
                'tip_vi' => '',
                'quiz' => [
                    ['prompt' => 'A is ___ than B.', 'options' => ['cheap', 'cheaper', 'cheapest'], 'answer' => 1, 'explanation_vi' => 'than'],
                    ['prompt' => 'Broken question', 'options' => ['a', 'b'], 'answer' => 5],
                ],
            ]],
        ]);

        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => $payload]]]])]);
    }

    private function student(int $grade = 8): User
    {
        $student = User::factory()->student()->create(['name' => 'Nguyễn Văn An', 'username' => 'hs.an']);
        $classroom = Classroom::factory()->create(['grade' => $grade]);
        $classroom->students()->attach($student);

        return $student;
    }

    public function test_student_studies_the_approved_word_list_without_any_deck(): void
    {
        $unit = $this->unit();

        Livewire::actingAs($this->student())
            ->test(Study::class, ['unit' => $unit])
            ->assertOk()
            ->assertViewHas('set', fn (array $set) => array_column($set['vocab'], 'word') === ['shop', 'price', 'cheap', 'expensive', 'buy']
                && $set['vocab'][2]['meaning'] === 'nghĩa cheap'
                && $set['grammar'] === []);
    }

    /**
     * The cards reach the page as Alpine data, so the test reads what the view was given.
     */
    private function seesDeck(bool $expected): \Closure
    {
        return fn (array $set) => ($set['vocab'][0]['example'] === 'The shop opens at eight.') === $expected
            && (($set['grammar'][0]['title'] ?? null) === 'So sánh hơn (Comparatives)') === $expected;
    }

    public function test_students_do_not_see_a_draft_deck_but_teachers_do(): void
    {
        $unit = $this->unit();
        $this->deck($unit, TopicStatus::Draft);

        Livewire::actingAs($this->student())
            ->test(Study::class, ['unit' => $unit])
            ->assertViewHas('set', $this->seesDeck(false));

        Livewire::actingAs(User::factory()->englishTeacher()->create())
            ->test(Study::class, ['unit' => $unit])
            ->assertViewHas('set', $this->seesDeck(true));
    }

    public function test_students_see_a_published_deck(): void
    {
        $unit = $this->unit();
        $this->deck($unit, TopicStatus::Published);

        Livewire::actingAs($this->student())
            ->test(Study::class, ['unit' => $unit])
            ->assertViewHas('set', $this->seesDeck(true));
    }

    public function test_teacher_drafts_a_deck_limited_to_the_unit_words_without_personal_data(): void
    {
        $teacher = User::factory()->englishTeacher()->create(['name' => 'Trần Thị Hoa', 'username' => 'gv.hoa']);
        $unit = $this->unit();
        $this->fakeDeck();

        Livewire::actingAs($teacher)
            ->test(Study::class, ['unit' => $unit])
            ->call('generate')
            ->assertDispatched('notify');

        $deck = FlashcardDeck::sole();
        $this->assertSame(TopicStatus::Draft, $deck->status, 'AI content must not reach students unreviewed');
        $this->assertSame(['shop', 'price'], array_keys($deck->cards), 'only words on the unit list are kept');
        $this->assertCount(1, $deck->grammar[0]['quiz'], 'an unanswerable question is dropped');

        Http::assertSent(function (Request $request) {
            $body = $request->body();

            return str_contains($body, 'expensive')
                && ! str_contains($body, 'Trần Thị Hoa')
                && ! str_contains($body, 'gv.hoa');
        });
    }

    public function test_drafting_is_refused_until_the_vocabulary_is_approved(): void
    {
        Http::fake();
        $unit = $this->unit();
        $unit->update(['focus_approved' => false]);

        Livewire::actingAs(User::factory()->englishTeacher()->create())
            ->test(Study::class, ['unit' => $unit])
            ->call('generate')
            ->assertSet('error', __('curriculum.focus_required'));

        Http::assertNothingSent();
        $this->assertSame(0, FlashcardDeck::count());
    }

    public function test_an_ai_failure_is_shown_as_a_friendly_error(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => 'not json']]]])]);

        Livewire::actingAs(User::factory()->englishTeacher()->create())
            ->test(Study::class, ['unit' => $this->unit()])
            ->call('generate')
            ->assertSet('error', __('flashcards.generate_failed'));
    }

    public function test_teacher_publishes_and_withdraws_a_deck_but_students_cannot(): void
    {
        $unit = $this->unit();
        $deck = $this->deck($unit, TopicStatus::Draft);

        Livewire::actingAs($this->student())
            ->test(Study::class, ['unit' => $unit])
            ->call('publish')
            ->assertForbidden();

        $component = Livewire::actingAs(User::factory()->englishTeacher()->create())->test(Study::class, ['unit' => $unit]);

        $component->call('publish');
        $this->assertSame(TopicStatus::Published, $deck->fresh()->status);

        $component->call('unpublish');
        $this->assertSame(TopicStatus::Draft, $deck->fresh()->status);

        $component->call('deleteDeck');
        $this->assertSame(0, FlashcardDeck::count());
    }

    public function test_student_progress_keeps_only_unit_words_and_best_records(): void
    {
        $student = $this->student();
        $unit = $this->unit();

        $component = Livewire::actingAs($student)->test(Study::class, ['unit' => $unit]);
        $component->call('saveProgress', ['known' => ['shop', 'price', 'not-a-word']]);
        $component->call('saveProgress', ['quizStars' => 2]);
        $component->call('saveProgress', ['quizStars' => 1]);
        $component->call('saveProgress', ['matchMs' => 9000]);
        $component->call('saveProgress', ['matchMs' => 12000]);

        $progress = FlashcardProgress::sole();
        $this->assertSame(['shop', 'price'], $progress->known);
        $this->assertSame(2, $progress->quiz_stars, 'stars only improve');
        $this->assertSame(9000, $progress->best_match_ms, 'the fastest time is kept');

        $component->call('saveProgress', ['known' => ['price']]);
        $this->assertSame(['price'], $progress->fresh()->known, 'a word can be un-marked');
    }

    public function test_invalid_progress_is_rejected(): void
    {
        Livewire::actingAs($this->student())
            ->test(Study::class, ['unit' => $this->unit()])
            ->call('saveProgress', ['quizStars' => 9])
            ->assertHasErrors('quizStars');

        $this->assertSame(0, FlashcardProgress::count());
    }

    public function test_a_teacher_preview_saves_no_progress(): void
    {
        Livewire::actingAs(User::factory()->englishTeacher()->create())
            ->test(Study::class, ['unit' => $this->unit()])
            ->call('saveProgress', ['known' => ['shop']]);

        $this->assertSame(0, FlashcardProgress::count());
    }

    public function test_progress_survives_a_redraft_of_the_deck(): void
    {
        $student = $this->student();
        $unit = $this->unit();
        $this->deck($unit, TopicStatus::Published);
        FlashcardProgress::create(['user_id' => $student->id, 'curriculum_unit_id' => $unit->id, 'known' => ['shop'], 'quiz_stars' => 3]);
        $this->fakeDeck();

        Livewire::actingAs(User::factory()->englishTeacher()->create())->test(Study::class, ['unit' => $unit])->call('generate');

        $this->assertSame(['shop'], FlashcardProgress::sole()->known);
    }

    public function test_index_lists_the_student_grade_with_their_progress(): void
    {
        $student = $this->student(8);
        $unit = $this->unit();
        CurriculumUnit::factory()->grade(6)->create(['title_en' => 'My New School', 'title_vi' => 'Trường mới của em']);
        FlashcardProgress::create(['user_id' => $student->id, 'curriculum_unit_id' => $unit->id, 'known' => ['shop', 'buy'], 'quiz_stars' => 0]);

        Livewire::actingAs($student)
            ->test(Index::class)
            ->assertSet('grade', '8')
            ->assertSee(__('flashcards.known_of', ['known' => 2, 'total' => 5]))
            ->assertDontSee('Trường mới của em')
            ->call('setGrade', 6)
            ->assertSet('grade', '8');
    }

    public function test_flashcard_pages_need_sign_in(): void
    {
        $this->get(route('flashcards.index'))->assertRedirect();
        $this->get(route('flashcards.show', $this->unit()))->assertRedirect();
    }
}
