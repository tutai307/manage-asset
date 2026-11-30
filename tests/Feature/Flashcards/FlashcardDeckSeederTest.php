<?php

namespace Tests\Feature\Flashcards;

use App\Enums\TopicStatus;
use App\Models\CurriculumUnit;
use App\Models\FlashcardDeck;
use Database\Seeders\CurriculumUnitSeeder;
use Database\Seeders\FlashcardDeckSeeder;
use Database\Seeders\UnitFocusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FlashcardDeckSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(CurriculumUnitSeeder::class);
        $this->seed(UnitFocusSeeder::class);
        $this->seed(FlashcardDeckSeeder::class);
    }

    public function test_every_unit_ships_with_a_published_deck(): void
    {
        $this->seedAll();

        $this->assertSame(48, FlashcardDeck::count());
        $this->assertSame(0, FlashcardDeck::where('status', TopicStatus::Draft->value)->count(), 'shipped decks are ready to use');
    }

    public function test_cards_belong_to_the_unit_words_and_every_unit_has_grammar(): void
    {
        $this->seedAll();

        CurriculumUnit::with(['vocabulary', 'flashcardDeck'])->get()->each(function (CurriculumUnit $unit) {
            $words = $unit->vocabulary->map(fn ($word) => Str::lower($word->word))->all();
            $key = "{$unit->grade}-{$unit->number}";

            $this->assertNotEmpty($unit->flashcardDeck->cards, "{$key} has no word cards");
            $this->assertEmpty(array_diff(array_keys($unit->flashcardDeck->cards), $words), "{$key} has cards for words not on its list");
            $this->assertNotEmpty($unit->flashcardDeck->grammar, "{$key} has no grammar cards");
        });
    }

    public function test_every_grammar_question_is_answerable(): void
    {
        $this->seedAll();

        FlashcardDeck::all()->each(function (FlashcardDeck $deck) {
            foreach ($deck->grammar as $point) {
                foreach ($point['quiz'] as $question) {
                    $this->assertArrayHasKey($question['answer'], $question['options'], "deck {$deck->id}: \"{$question['prompt']}\"");
                }
            }
        });
    }

    public function test_reseeding_never_replaces_a_teacher_redraft(): void
    {
        $this->seedAll();

        $deck = FlashcardDeck::first();
        $deck->update(['status' => TopicStatus::Draft, 'grammar' => []]);

        $this->seed(FlashcardDeckSeeder::class);

        $this->assertSame(48, FlashcardDeck::count());
        $this->assertSame([], $deck->fresh()->grammar);
        $this->assertSame(TopicStatus::Draft, $deck->fresh()->status);
    }
}
