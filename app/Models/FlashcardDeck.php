<?php

namespace App\Models;

use App\Enums\TopicStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AI-drafted extras for a unit's flashcards: per-word emoji, IPA and example, plus grammar cards.
 * A draft until a teacher publishes it.
 *
 * @property array<string, array{emoji: string, ipa: string, example_en: string, example_vi: string}> $cards
 * @property list<array{title: string, formula: list<string>, explanation_vi: string, examples: list<string>, tip_vi: string, quiz: list<array{prompt: string, options: list<string>, answer: int, explanation_vi: string}>}> $grammar
 */
class FlashcardDeck extends Model
{
    protected $fillable = ['curriculum_unit_id', 'status', 'cards', 'grammar', 'model'];

    protected function casts(): array
    {
        return [
            'status' => TopicStatus::class,
            'cards' => 'array',
            'grammar' => 'array',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }

    /**
     * Teachers see drafts so they can review them; students see published decks only.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->role->canTeach()) {
            $query->where('status', TopicStatus::Published->value);
        }
    }
}
