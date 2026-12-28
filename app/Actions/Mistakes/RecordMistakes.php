<?php

namespace App\Actions\Mistakes;

use App\Enums\ExerciseSource;
use App\Models\ExerciseAttempt;
use App\Models\Mistake;
use App\Models\SkillExercise;

/**
 * Put the questions a student got wrong into their notebook. Only work a teacher set for the
 * student's class counts, and never AI-drafted practice: a doubtful answer key must not be drilled.
 */
class RecordMistakes
{
    /**
     * @return int how many questions went in, or went back to the start
     */
    public function handle(ExerciseAttempt $attempt, SkillExercise $exercise): int
    {
        if ($exercise->source === ExerciseSource::Generated || ! $this->isSetForStudent($attempt, $exercise)) {
            return 0;
        }

        $wrong = collect($attempt->answers)->reject(fn (array $answer) => $answer['correct']);

        foreach ($wrong as $questionId => $answer) {
            Mistake::updateOrCreate(
                ['user_id' => $attempt->user_id, 'exercise_question_id' => $questionId],
                ['last_given' => $answer['given'], 'step' => 0, 'due_on' => Mistake::today(Mistake::WAITS[0]), 'mastered_at' => null],
            );
        }

        return $wrong->count();
    }

    private function isSetForStudent(ExerciseAttempt $attempt, SkillExercise $exercise): bool
    {
        return $exercise->assignments()
            ->whereIn('classroom_id', $attempt->user->classrooms()->select('classrooms.id'))
            ->exists();
    }
}
