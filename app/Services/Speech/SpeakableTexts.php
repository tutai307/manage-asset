<?php

namespace App\Services\Speech;

use App\Enums\SkillType;
use App\Enums\SoundGroup;
use App\Models\FlashcardDeck;
use App\Models\RoleplayScenario;
use App\Models\SentencePattern;
use App\Models\SkillExercise;
use App\Models\UnitVocabulary;
use Generator;

/**
 * Every piece of lesson text that has a speaker button, so its clips can be made before any
 * student presses one. Student writing and AI replies are not here: they are made when spoken.
 */
class SpeakableTexts
{
    /**
     * @return Generator<int, string>
     */
    public function all(): Generator
    {
        foreach (UnitVocabulary::query()->select('id', 'word')->lazyById(500) as $word) {
            yield $word->word;
        }

        // The word pairs and endings of the daily practice.
        foreach (SoundGroup::cases() as $sound) {
            yield from $sound->spokenWords();
        }

        foreach (FlashcardDeck::query()->select('id', 'cards', 'grammar')->lazyById(20) as $deck) {
            foreach ($deck->cards ?? [] as $card) {
                yield (string) ($card['example_en'] ?? '');
            }

            foreach ($deck->grammar ?? [] as $point) {
                foreach ($point['examples'] ?? [] as $example) {
                    yield (string) $example;
                }
            }
        }

        foreach (SentencePattern::query()->select('id', 'english')->lazyById(500) as $pattern) {
            yield $pattern->english;
        }

        foreach (RoleplayScenario::query()->select('id', 'opening_line')->lazyById(500) as $scenario) {
            yield $scenario->opening_line;
        }

        $passages = SkillExercise::query()
            ->select('id', 'passage')
            ->whereIn('skill', [SkillType::Listening->value, SkillType::Reading->value])
            ->whereNotNull('passage');

        foreach ($passages->lazyById(50) as $exercise) {
            yield $exercise->passage;
        }
    }
}
