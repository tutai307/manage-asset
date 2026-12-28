<?php

namespace App\Actions\Mistakes;

use App\Models\Mistake;
use App\Models\SkillExercise;

/**
 * After a teacher corrects an answer key, take out of the notebooks what was right all along.
 */
class ForgetUnfairMistakes
{
    public function handle(SkillExercise $exercise): void
    {
        Mistake::query()
            ->open()
            ->whereIn('exercise_question_id', $exercise->questions()->select('id'))
            ->with('question')
            ->lazyById(200)
            ->filter(fn (Mistake $mistake) => $mistake->question->isCorrect($mistake->last_given))
            ->each(fn (Mistake $mistake) => $mistake->delete());
    }
}
