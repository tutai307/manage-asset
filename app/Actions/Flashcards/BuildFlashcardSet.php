<?php

namespace App\Actions\Flashcards;

use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * What the flashcard screen shows for a unit and a user.
 *
 * The cards are the unit's approved vocabulary, so they work before any deck exists. When the
 * user may see the unit's deck (published, or any deck for a teacher), its emoji, IPA, examples
 * and grammar cards are added on top.
 */
class BuildFlashcardSet
{
    /**
     * @return array{
     *     vocab: list<array{word: string, pos: string, meaning: string, emoji: string, ipa: string, example: string, exampleVi: string}>,
     *     grammar: list<array<string, mixed>>,
     *     progress: array{known: list<string>, quizStars: int, bestMatchMs: ?int},
     * }
     */
    public function handle(CurriculumUnit $unit, User $user): array
    {
        $unit->loadMissing('vocabulary');

        $deck = $unit->flashcardDeck()->visibleTo($user)->first();
        $extras = $deck?->cards ?? [];

        $vocab = $unit->vocabulary->map(function ($word) use ($extras) {
            $extra = $extras[Str::lower($word->word)] ?? [];

            return [
                'word' => $word->word,
                'pos' => (string) $word->part_of_speech,
                'meaning' => $word->meaning_vi,
                'emoji' => $extra['emoji'] ?? '',
                'ipa' => $extra['ipa'] ?? '',
                'example' => $extra['example_en'] ?? '',
                'exampleVi' => $extra['example_vi'] ?? '',
            ];
        })->values()->all();

        $progress = FlashcardProgress::query()
            ->where('user_id', $user->id)
            ->where('curriculum_unit_id', $unit->id)
            ->first();

        return [
            'vocab' => $vocab,
            'grammar' => $this->grammar($deck?->grammar ?? []),
            'progress' => [
                'known' => $progress?->known ?? [],
                'quizStars' => $progress?->quiz_stars ?? 0,
                'bestMatchMs' => $progress?->best_match_ms,
            ],
        ];
    }

    /**
     * The grammar cards, without their practice questions while those are switched off.
     *
     * @param  list<array<string, mixed>>  $points
     * @return list<array<string, mixed>>
     */
    private function grammar(array $points): array
    {
        return config('features.flashcard_grammar_questions')
            ? $points
            : array_map(fn (array $point) => [...$point, 'quiz' => []], $points);
    }
}
