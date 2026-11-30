<?php

namespace App\Actions\Flashcards;

use App\Models\CurriculumUnit;
use App\Models\FlashcardProgress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Record a student's flashcard result for a unit.
 *
 * The known-word list is replaced (a student may un-mark a word), keeping only words that are on
 * the unit's list. Quiz stars and match time are records: they only ever improve.
 */
class SaveFlashcardProgress
{
    /**
     * @param  ?list<string>  $known
     */
    public function handle(User $user, CurriculumUnit $unit, ?array $known = null, ?int $quizStars = null, ?int $matchMs = null): FlashcardProgress
    {
        $words = $unit->vocabulary()->pluck('word')->all();

        return DB::transaction(function () use ($user, $unit, $known, $quizStars, $matchMs, $words) {
            $progress = FlashcardProgress::query()
                ->lockForUpdate()
                ->firstOrNew(['user_id' => $user->id, 'curriculum_unit_id' => $unit->id], ['known' => [], 'quiz_stars' => 0]);

            if ($known !== null) {
                $progress->known = array_values(array_intersect($words, array_unique($known)));
            }

            if ($quizStars !== null) {
                $progress->quiz_stars = max($progress->quiz_stars ?? 0, $quizStars);
            }

            if ($matchMs !== null && ($progress->best_match_ms === null || $matchMs < $progress->best_match_ms)) {
                $progress->best_match_ms = $matchMs;
            }

            $progress->save();

            return $progress;
        });
    }
}
