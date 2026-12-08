<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's flashcard record for one unit: the words they marked as known, their best quiz
 * stars and their fastest matching game.
 */
class FlashcardProgress extends Model
{
    protected $table = 'flashcard_progress';

    protected $fillable = ['user_id', 'curriculum_unit_id', 'known', 'quiz_stars', 'best_match_ms'];

    protected function casts(): array
    {
        return [
            'known' => 'array',
            'quiz_stars' => 'integer',
            'best_match_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CurriculumUnit::class, 'curriculum_unit_id');
    }
}
