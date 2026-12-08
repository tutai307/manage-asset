<?php

namespace Database\Seeders;

use App\Enums\TopicStatus;
use App\Models\CurriculumUnit;
use App\Models\FlashcardDeck;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Ship ready-made flashcard decks for every unit (AM-035).
 *
 * Non-destructive: a unit that already has a deck is left alone, so a teacher's redraft survives
 * re-seeding. Seeded decks are PUBLISHED, because they are reviewed content that ships with the
 * product rather than a fresh AI draft.
 */
class FlashcardDeckSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/flashcard_decks.php');

        if (! file_exists($path)) {
            $this->command?->warn('No flashcard seed file yet — run: php artisan curriculum:build-flashcard-seed');

            return;
        }

        $seed = require $path;
        $created = 0;

        DB::transaction(function () use ($seed, &$created) {
            $units = CurriculumUnit::query()->whereDoesntHave('flashcardDeck')->inOrder()->get();

            foreach ($units as $unit) {
                $deck = $seed["{$unit->grade}-{$unit->number}"] ?? null;

                if ($deck === null) {
                    continue;
                }

                FlashcardDeck::query()->create([
                    'curriculum_unit_id' => $unit->id,
                    'status' => TopicStatus::Published,
                    'cards' => $deck['cards'],
                    'grammar' => $deck['grammar'],
                ]);

                $created++;
            }
        });

        $this->command?->info("Flashcard decks seeded: {$created}.");
    }
}
