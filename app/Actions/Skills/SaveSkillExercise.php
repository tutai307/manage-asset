<?php

namespace App\Actions\Skills;

use App\Actions\Mistakes\ForgetUnfairMistakes;
use App\Enums\QuestionType;
use App\Models\SkillExercise;
use Illuminate\Support\Facades\DB;

class SaveSkillExercise
{
    public function __construct(
        private readonly ForgetUnfairMistakes $forgetUnfairMistakes,
        private readonly FindPassageQuote $findPassageQuote,
    ) {}

    /**
     * Apply a teacher's edits to an exercise and its questions.
     *
     * Questions are matched by id: those left out are removed, the rest are updated or created,
     * and the order on screen becomes the order students see. Saving is the teacher's check, so
     * any "needs check" mark left by reading an upload is cleared.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array{id: ?int, type: string, prompt: string, options: ?array<int, string>, answer: string, accepted_answers?: ?list<string>, explanation_vi: ?string, passage_quote?: ?string}>  $questions
     */
    public function handle(SkillExercise $exercise, array $attributes, array $questions): SkillExercise
    {
        return DB::transaction(function () use ($exercise, $attributes, $questions) {
            $exercise->update($attributes);

            $keptIds = [];

            foreach (array_values($questions) as $index => $question) {
                $payload = [
                    'type' => QuestionType::from($question['type']),
                    'prompt' => $question['prompt'],
                    'options' => $question['options'],
                    'answer' => $question['answer'],
                    'accepted_answers' => $question['accepted_answers'] ?? null,
                    'explanation_vi' => $question['explanation_vi'],
                    'passage_quote' => $this->findPassageQuote->handle($exercise->passage, $question['passage_quote'] ?? null),
                    'needs_check' => false,
                    'sort_order' => $index + 1,
                ];

                $row = $question['id']
                    ? tap($exercise->questions()->findOrFail($question['id']))->update($payload)
                    : $exercise->questions()->create($payload);

                $keptIds[] = $row->id;
            }

            $exercise->questions()->whereNotIn('id', $keptIds ?: [0])->delete();
            $this->forgetUnfairMistakes->handle($exercise);

            return $exercise->fresh('questions');
        });
    }
}
