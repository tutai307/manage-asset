<?php

namespace Tests\Feature;

use App\Actions\Flashcards\BuildFlashcardSet;
use App\Enums\TopicStatus;
use App\Models\CurriculumUnit;
use App\Models\FlashcardDeck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AM-068: AI-drafted questions nobody could review are out of students' reach.
 */
class SwitchedOffFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_practice_is_off_and_nothing_links_to_it(): void
    {
        foreach ([User::factory()->student()->create(), User::factory()->englishTeacher()->create()] as $user) {
            foreach (['daily.index', 'daily.review'] as $page) {
                $this->actingAs($user)->get(route($page))->assertNotFound();
            }
            $this->actingAs($user)->get(route('home'))->assertOk()->assertDontSee(route('daily.index'));
        }
    }

    public function test_grammar_cards_keep_their_theory_but_not_their_questions(): void
    {
        $deck = FlashcardDeck::create([
            'curriculum_unit_id' => CurriculumUnit::factory()->create()->id,
            'status' => TopicStatus::Published,
            'cards' => [],
            'grammar' => [['title' => 'Have', 'quiz' => [['prompt' => 'She ___ a pen.', 'options' => ['have', 'has'], 'answer' => 1]]]],
        ]);
        $grammar = fn () => app(BuildFlashcardSet::class)->handle($deck->unit->fresh(), User::factory()->student()->create())['grammar'];

        $this->assertSame([['title' => 'Have', 'quiz' => []]], $grammar());

        config(['features.flashcard_grammar_questions' => true]);
        $this->assertCount(1, $grammar()[0]['quiz']);
    }
}
